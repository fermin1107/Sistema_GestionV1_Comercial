<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Repositories;

use App\Core\Database\Connection;
use App\Modules\Facturacion\Domain\ComprobanteFiscal;
use App\Modules\Facturacion\Domain\ComprobanteItem;
use App\Modules\Facturacion\Domain\FacturaAdjunta;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * MySqlFacturaRepository
 *
 * Implementación de persistencia MySQL para comprobantes fiscales y adjuntos.
 * Opera como fuente de verdad sobre las tablas normalizadas:
 *   - `comprobantes_fiscales`
 *   - `comprobante_items`
 * y coordina con el filesystem local en `storage/facturacion/{numero_presupuesto}/`.
 *
 * Cumple rigurosamente el contrato `FacturaRepositoryInterface` para retrocompatibilidad
 * y provee soporte para la entidad central de dominio `ComprobanteFiscal`.
 */
class MySqlFacturaRepository implements FacturaRepositoryInterface
{
    private PDO $pdo;
    private string $storageBaseDir;

    public function __construct(?PDO $pdo = null, ?string $storageBaseDir = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->storageBaseDir = $storageBaseDir ?? (function_exists('storage_path')
            ? storage_path('facturacion')
            : (defined('BASE_PATH') ? BASE_PATH . '/storage/facturacion' : dirname(__DIR__, 3) . '/storage/facturacion'));

        if (!is_dir($this->storageBaseDir)) {
            @mkdir($this->storageBaseDir, 0775, true);
        }
    }

    /**
     * Obtiene la factura adjunta asociada a un presupuesto (por PK o número visible).
     */
    public function getByPresupuestoId(string $presupuestoId): ?FacturaAdjunta
    {
        $cleanId = trim($presupuestoId);
        if ($cleanId === '') {
            return null;
        }

        // 1. Resolver el presupuesto en MySQL
        $presupuestoInfo = $this->resolverPresupuesto($cleanId);
        if ($presupuestoInfo === null) {
            return null;
        }

        $dbPresupuestoId = $presupuestoInfo['id'];
        $numeroPresupuesto = $presupuestoInfo['numero'];

        // 2. Consultar comprobantes_fiscales por la FK resuelta
        $stmt = $this->pdo->prepare('
            SELECT cf.*, p.numero AS presupuesto_numero
            FROM comprobantes_fiscales cf
            JOIN presupuestos p ON cf.presupuesto_id = p.id
            WHERE cf.presupuesto_id = ? AND cf.estado_comercial != "anulado"
            ORDER BY cf.id DESC
            LIMIT 1
        ');
        $stmt->execute([$dbPresupuestoId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return $this->hidratarFactura($row, $numeroPresupuesto);
    }

    /**
     * Alias en español: obtenerPorPresupuestoId
     */
    public function obtenerPorPresupuestoId(string|int $presupuestoId): ?FacturaAdjunta
    {
        return $this->getByPresupuestoId((string)$presupuestoId);
    }

    /**
     * Comprueba si un presupuesto posee una factura asociada activa.
     */
    public function hasFactura(string $presupuestoId): bool
    {
        $cleanId = trim($presupuestoId);
        if ($cleanId === '') {
            return false;
        }

        $presupuestoInfo = $this->resolverPresupuesto($cleanId);
        if ($presupuestoInfo === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) FROM comprobantes_fiscales 
            WHERE presupuesto_id = ? AND estado_comercial != "anulado"
        ');
        $stmt->execute([$presupuestoInfo['id']]);

        return ((int)$stmt->fetchColumn()) > 0;
    }

    /**
     * Alias en español: existe
     */
    public function existe(string|int $presupuestoId): bool
    {
        return $this->hasFactura((string)$presupuestoId);
    }

    /**
     * Retorna todas las facturas persistidas indexadas por número/identificador de presupuesto.
     *
     * @return array<string, FacturaAdjunta>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query('
            SELECT cf.*, p.numero AS presupuesto_numero
            FROM comprobantes_fiscales cf
            JOIN presupuestos p ON cf.presupuesto_id = p.id
            WHERE cf.origen_tipo = "presupuesto" AND cf.presupuesto_id IS NOT NULL AND cf.estado_comercial != "anulado"
            ORDER BY cf.id ASC
        ');

        $facturas = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $numero = (string)$row['presupuesto_numero'];
            $factura = $this->hidratarFactura($row, $numero);
            $facturas[$numero] = $factura;
            $facturas[(string)$row['presupuesto_id']] = $factura;
        }

        return $facturas;
    }

    /**
     * Alias en español: obtenerTodas
     *
     * @return array<string, FacturaAdjunta>
     */
    public function obtenerTodas(): array
    {
        return $this->getAll();
    }

    /**
     * Guarda o actualiza una factura adjunta en MySQL operando sobre `comprobantes_fiscales`.
     */
    public function save(FacturaAdjunta $factura): void
    {
        $cleanId = trim($factura->presupuestoId);
        if ($cleanId === '') {
            throw new InvalidArgumentException('El identificador de presupuesto es obligatorio.');
        }

        // 1. Resolver el presupuesto en MySQL con datos fiscales y snapshots
        $presupuestoInfo = $this->resolverPresupuestoCompleto($cleanId);
        if ($presupuestoInfo === null) {
            throw new RuntimeException("No existe presupuesto registrado con identificador '{$cleanId}'.");
        }

        $dbPresupuestoId = $presupuestoInfo['id'];
        $numeroPresupuesto = $presupuestoInfo['numero'];

        // 2. Resolver path relativo al directorio base
        $archivo = basename($factura->archivo);
        $relativePdfPath = "storage/facturacion/{$numeroPresupuesto}/{$archivo}";

        // Calcular tamaño del archivo físico si existe
        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3);
        $fullPath = $basePath . '/' . ltrim($relativePdfPath, '/\\');
        $tamanioBytes = file_exists($fullPath) && is_file($fullPath) ? (int)filesize($fullPath) : ($factura->tamanioBytes ?? 0);

        // 3. Serializar metadatos y observaciones
        $observacionFinal = $this->empaquetarObservacion($factura);

        $legacyId = $factura->id !== '' ? $factura->id : 'fac_' . bin2hex(random_bytes(5));
        $fechaAdj = !empty($factura->fechaAdjuntado) ? date('Y-m-d H:i:s', strtotime($factura->fechaAdjuntado)) : date('Y-m-d H:i:s');
        $creadoEn = !empty($factura->creadoEn) ? date('Y-m-d H:i:s', strtotime($factura->creadoEn)) : $fechaAdj;
        $actualizadoEn = date('Y-m-d H:i:s');

        $numeroComprobante = null;
        if ($factura->numeroFactura !== null && trim($factura->numeroFactura) !== '') {
            $numClean = preg_replace('/[^0-9]/', '', $factura->numeroFactura);
            if ($numClean !== '') {
                $numeroComprobante = (int)$numClean;
            }
        }

        $fechaEmision = null;
        if ($factura->fechaFactura !== null && trim($factura->fechaFactura) !== '') {
            $fechaEmision = date('Y-m-d', strtotime($factura->fechaFactura));
        } else {
            $fechaEmision = date('Y-m-d', strtotime($fechaAdj));
        }

        $montoTotal = $factura->montoFacturado ?? (float)($presupuestoInfo['total_calculado'] ?? 0.0);

        // 4. Verificar si ya existe comprobante registrado para este presupuesto o legacy_id
        $checkStmt = $this->pdo->prepare('
            SELECT id FROM comprobantes_fiscales 
            WHERE legacy_id = ? OR (origen_tipo = "presupuesto" AND presupuesto_id = ?)
            LIMIT 1
        ');
        $checkStmt->execute([$legacyId, $dbPresupuestoId]);
        $existingId = $checkStmt->fetchColumn();

        if ($existingId !== false && $existingId !== null) {
            // UPDATE
            $updateSql = '
                UPDATE comprobantes_fiscales SET
                    archivo_path = :archivo_path,
                    nombre_original = :nombre_original,
                    tamanio_bytes = :tamanio_bytes,
                    observacion = :observacion,
                    numero_comprobante = :numero_comprobante,
                    fecha_emision = :fecha_emision,
                    total = :total,
                    subtotal_neto = :subtotal_neto,
                    usuario_nombre = :usuario_nombre,
                    estado_comercial = "emitido",
                    updated_at = :updated_at
                WHERE id = :id
            ';
            $stmtUpdate = $this->pdo->prepare($updateSql);
            $stmtUpdate->execute([
                ':id'                 => (int)$existingId,
                ':archivo_path'       => $relativePdfPath,
                ':nombre_original'    => $factura->nombreOriginal,
                ':tamanio_bytes'      => $tamanioBytes,
                ':observacion'        => $observacionFinal,
                ':numero_comprobante' => $numeroComprobante,
                ':fecha_emision'      => $fechaEmision,
                ':total'              => $montoTotal,
                ':subtotal_neto'      => $montoTotal,
                ':usuario_nombre'     => $factura->usuarioAlta,
                ':updated_at'         => $actualizadoEn,
            ]);
        } else {
            // INSERT
            $insertSql = '
                INSERT INTO comprobantes_fiscales (
                    empresa_id,
                    legacy_source,
                    legacy_id,
                    origen_tipo,
                    presupuesto_id,
                    venta_id,
                    cliente_id,
                    cliente_nombre,
                    cliente_cuit,
                    cliente_condicion_iva,
                    tipo_comprobante,
                    letra,
                    codigo_afip,
                    punto_venta,
                    numero_comprobante,
                    fecha_emision,
                    concepto,
                    moneda,
                    cotizacion,
                    subtotal_neto,
                    iva_total,
                    otros_tributos,
                    total,
                    estado_comercial,
                    estado_fiscal,
                    comprobante_asociado_id,
                    cae,
                    cae_vencimiento,
                    codigo_barras,
                    qr_data,
                    arca_resultado,
                    arca_motivos_rechazo,
                    archivo_path,
                    xml_path,
                    nombre_original,
                    tamanio_bytes,
                    observacion,
                    cliente_snapshot_json,
                    empresa_snapshot_json,
                    usuario_nombre,
                    created_at,
                    updated_at
                ) VALUES (
                    :empresa_id,
                    "mysql_runtime",
                    :legacy_id,
                    "presupuesto",
                    :presupuesto_id,
                    NULL,
                    :cliente_id,
                    :cliente_nombre,
                    :cliente_cuit,
                    :cliente_condicion_iva,
                    "comprobante_adjunto",
                    NULL,
                    999,
                    NULL,
                    :numero_comprobante,
                    :fecha_emision,
                    1,
                    "ARS",
                    1.0000,
                    :subtotal_neto,
                    0.00,
                    0.00,
                    :total,
                    "emitido",
                    "no_aplica",
                    NULL,
                    NULL,
                    NULL,
                    NULL,
                    NULL,
                    NULL,
                    NULL,
                    :archivo_path,
                    NULL,
                    :nombre_original,
                    :tamanio_bytes,
                    :observacion,
                    :cliente_snapshot_json,
                    :empresa_snapshot_json,
                    :usuario_nombre,
                    :created_at,
                    :updated_at
                )
            ';
            $stmtInsert = $this->pdo->prepare($insertSql);
            $stmtInsert->execute([
                ':empresa_id'            => $presupuestoInfo['empresa_id'] ?? 1,
                ':legacy_id'             => $legacyId,
                ':presupuesto_id'        => $dbPresupuestoId,
                ':cliente_id'            => $presupuestoInfo['cliente_id'] ?? null,
                ':cliente_nombre'        => $presupuestoInfo['cliente_nombre'] ?? null,
                ':cliente_cuit'          => $presupuestoInfo['cliente_cuit'] ?? null,
                ':cliente_condicion_iva' => $presupuestoInfo['cliente_condicion_iva'] ?? null,
                ':numero_comprobante'    => $numeroComprobante,
                ':fecha_emision'         => $fechaEmision,
                ':subtotal_neto'         => $montoTotal,
                ':total'                 => $montoTotal,
                ':archivo_path'          => $relativePdfPath,
                ':nombre_original'       => $factura->nombreOriginal,
                ':tamanio_bytes'         => $tamanioBytes,
                ':observacion'           => $observacionFinal,
                ':cliente_snapshot_json' => $presupuestoInfo['cliente_snapshot_json'] ?? null,
                ':empresa_snapshot_json' => $presupuestoInfo['empresa_snapshot_json'] ?? null,
                ':usuario_nombre'        => $factura->usuarioAlta,
                ':created_at'            => $creadoEn,
                ':updated_at'            => $actualizadoEn,
            ]);
        }
    }

    /**
     * Alias en español: guardar
     */
    public function guardar(FacturaAdjunta $factura): void
    {
        $this->save($factura);
    }

    /**
     * Elimina el registro de comprobante en `comprobantes_fiscales` y sus archivos en disco.
     */
    public function delete(string $presupuestoId): bool
    {
        $cleanId = trim($presupuestoId);
        if ($cleanId === '') {
            return false;
        }

        $presupuestoInfo = $this->resolverPresupuesto($cleanId);
        if ($presupuestoInfo === null) {
            return false;
        }

        $dbPresupuestoId = $presupuestoInfo['id'];
        $numeroPresupuesto = $presupuestoInfo['numero'];

        // 1. Obtener todas las rutas de archivo antes de borrar
        $stmt = $this->pdo->prepare('SELECT archivo_path FROM comprobantes_fiscales WHERE presupuesto_id = ?');
        $stmt->execute([$dbPresupuestoId]);
        $archivos = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Eliminar de comprobantes_fiscales (los comprobante_items se borran por CASCADE)
        $stmtDel = $this->pdo->prepare('DELETE FROM comprobantes_fiscales WHERE presupuesto_id = ?');
        $stmtDel->execute([$dbPresupuestoId]);
        $filasBorradas = $stmtDel->rowCount();

        // 3. Eliminar archivos físicos en disco
        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3);
        foreach ($archivos as $archivoPath) {
            if (is_string($archivoPath) && $archivoPath !== '') {
                $fullPath = $basePath . '/' . ltrim($archivoPath, '/\\');
                if (file_exists($fullPath) && is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }

        // Limpiar directorio si quedó vacío (sin tocar factura.json si existe)
        $targetDir = $this->storageBaseDir . DIRECTORY_SEPARATOR . $numeroPresupuesto;
        if (is_dir($targetDir)) {
            $pdfs = glob($targetDir . DIRECTORY_SEPARATOR . '*.pdf') ?: [];
            foreach ($pdfs as $pdf) {
                if (is_file($pdf)) {
                    @unlink($pdf);
                }
            }
        }

        return $filasBorradas > 0;
    }

    /**
     * Alias en español: eliminar
     */
    public function eliminar(string|int $presupuestoId): bool
    {
        return $this->delete((string)$presupuestoId);
    }

    /**
     * Obtiene la ruta física absoluta y canónica del archivo PDF de una factura.
     */
    public function getFilePath(string $presupuestoId, string $archivo): ?string
    {
        $cleanId = trim($presupuestoId);
        $cleanArchivo = basename($archivo);

        if ($cleanId === '' || $cleanArchivo === '') {
            return null;
        }

        $presupuestoInfo = $this->resolverPresupuesto($cleanId);
        $numeroFolder = $presupuestoInfo !== null ? $presupuestoInfo['numero'] : $cleanId;

        $targetDir = realpath($this->storageBaseDir . DIRECTORY_SEPARATOR . $numeroFolder);
        if ($targetDir === false || !is_dir($targetDir)) {
            $targetDir = realpath($this->storageBaseDir . DIRECTORY_SEPARATOR . $cleanId);
            if ($targetDir === false || !is_dir($targetDir)) {
                return null;
            }
        }

        $targetFile = realpath($targetDir . DIRECTORY_SEPARATOR . $cleanArchivo);
        if ($targetFile === false || !file_exists($targetFile)) {
            return null;
        }

        $baseCanon = realpath($this->storageBaseDir);
        if ($baseCanon === false || !str_starts_with($targetFile, $baseCanon)) {
            return null;
        }

        return $targetFile;
    }

    /**
     * Retorna el directorio físico en storage para el presupuesto.
     */
    public function getDirectoryFor(string $presupuestoId): string
    {
        $cleanId = trim($presupuestoId);
        $presupuestoInfo = $this->resolverPresupuesto($cleanId);
        $numeroFolder = $presupuestoInfo !== null ? $presupuestoInfo['numero'] : $cleanId;

        $dir = $this->storageBaseDir . DIRECTORY_SEPARATOR . $numeroFolder;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * Resuelve un identificador polimórfico contra la tabla `presupuestos`.
     *
     * @return array{id: int, numero: string}|null
     */
    public function resolverPresupuesto(string|int $idOrNumero): ?array
    {
        $val = trim((string)$idOrNumero);
        if ($val === '') {
            return null;
        }

        if (ctype_digit($val)) {
            $stmt = $this->pdo->prepare('SELECT id, numero FROM presupuestos WHERE id = ? LIMIT 1');
            $stmt->execute([(int)$val]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($res !== false) {
                return ['id' => (int)$res['id'], 'numero' => (string)$res['numero']];
            }
        }

        $stmt = $this->pdo->prepare('SELECT id, numero FROM presupuestos WHERE numero = ? LIMIT 1');
        $stmt->execute([$val]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($res !== false) {
            return ['id' => (int)$res['id'], 'numero' => (string)$res['numero']];
        }

        $stmt = $this->pdo->prepare('SELECT id, numero FROM presupuestos WHERE legacy_id = ? LIMIT 1');
        $stmt->execute([$val]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($res !== false) {
            return ['id' => (int)$res['id'], 'numero' => (string)$res['numero']];
        }

        return null;
    }

    /**
     * Resuelve presupuesto completo para snapshots.
     */
    private function resolverPresupuestoCompleto(string|int $idOrNumero): ?array
    {
        $basic = $this->resolverPresupuesto($idOrNumero);
        if ($basic === null) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT p.*, c.nombre_razon_social as cliente_nombre, c.documento_numero as cliente_cuit,
                   COALESCE(c.condicion_fiscal, p.iva_condicion) as cliente_condicion_iva
            FROM presupuestos p
            LEFT JOIN clientes c ON p.cliente_id = c.id
            WHERE p.id = ?
            LIMIT 1
        ');
        $stmt->execute([$basic['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    /**
     * Hidrata una entidad FacturaAdjunta a partir de una fila de `comprobantes_fiscales`.
     */
    private function hidratarFactura(array $row, string $numeroPresupuesto): FacturaAdjunta
    {
        $archivo = basename((string)$row['archivo_path']);
        $nombreOriginal = (string)$row['nombre_original'];
        $fechaAdj = (string)($row['fecha_emision'] ?? $row['created_at']);
        $rawObs = $row['observacion'] !== null ? (string)$row['observacion'] : null;

        $desempaquetado = $this->desempaquetarObservacion($rawObs);

        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3);
        $fullPath = $basePath . '/' . ltrim((string)$row['archivo_path'], '/\\');
        $tamanioBytes = file_exists($fullPath) && is_file($fullPath) ? (int)filesize($fullPath) : ((int)($row['tamanio_bytes'] ?? 0));

        $legacyId = !empty($row['legacy_id']) ? (string)$row['legacy_id'] : 'fac_' . $row['id'];

        $numeroFactura = $desempaquetado['numero_factura'] ?? ($row['numero_comprobante'] !== null ? (string)$row['numero_comprobante'] : null);
        $fechaFactura = $desempaquetado['fecha_factura'] ?? ($row['fecha_emision'] !== null ? (string)$row['fecha_emision'] : null);
        $montoFacturado = $desempaquetado['monto_facturado'] ?? (isset($row['total']) ? (float)$row['total'] : null);
        $usuarioAlta = $desempaquetado['usuario_alta'] ?? ($row['usuario_nombre'] ?? null);

        return new FacturaAdjunta(
            id: $legacyId,
            presupuestoId: $numeroPresupuesto,
            archivo: $archivo,
            nombreOriginal: $nombreOriginal,
            fechaAdjuntado: $fechaAdj,
            observacion: $desempaquetado['observacion'],
            creadoEn: (string)$row['created_at'],
            actualizadoEn: (string)$row['updated_at'],
            numeroFactura: $numeroFactura,
            fechaFactura: $fechaFactura,
            montoFacturado: $montoFacturado,
            nombreArchivoOriginal: $nombreOriginal,
            nombreArchivoGuardado: $archivo,
            tamanioBytes: $tamanioBytes > 0 ? $tamanioBytes : null,
            observaciones: $desempaquetado['observacion'],
            fechaAlta: $fechaAdj,
            usuarioAlta: $usuarioAlta
        );
    }

    /**
     * Métodos nativos de ComprobanteFiscal (entidad raíz moderna)
     */

    public function obtenerComprobantePorId(int $id): ?ComprobanteFiscal
    {
        $stmt = $this->pdo->prepare('SELECT * FROM comprobantes_fiscales WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare('SELECT * FROM comprobante_items WHERE comprobante_id = ? ORDER BY orden ASC');
        $itemsStmt->execute([$id]);
        $items = array_map(fn($r) => ComprobanteItem::fromArray($r), $itemsStmt->fetchAll(PDO::FETCH_ASSOC));

        return ComprobanteFiscal::fromArray($row, $items);
    }

    /**
     * @return array<ComprobanteFiscal>
     */
    public function obtenerComprobantesPorPresupuesto(string|int $presupuestoId): array
    {
        $info = $this->resolverPresupuesto($presupuestoId);
        if ($info === null) {
            return [];
        }

        $stmt = $this->pdo->prepare('SELECT * FROM comprobantes_fiscales WHERE presupuesto_id = ? ORDER BY id ASC');
        $stmt->execute([$info['id']]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $itemsStmt = $this->pdo->prepare('SELECT * FROM comprobante_items WHERE comprobante_id = ? ORDER BY orden ASC');
            $itemsStmt->execute([$row['id']]);
            $items = array_map(fn($r) => ComprobanteItem::fromArray($r), $itemsStmt->fetchAll(PDO::FETCH_ASSOC));
            $result[] = ComprobanteFiscal::fromArray($row, $items);
        }

        return $result;
    }

    /**
     * @return array<ComprobanteFiscal>
     */
    public function obtenerComprobantesPorVenta(string|int $ventaId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM comprobantes_fiscales WHERE venta_id = ? ORDER BY id ASC');
        $stmt->execute([(int)$ventaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $itemsStmt = $this->pdo->prepare('SELECT * FROM comprobante_items WHERE comprobante_id = ? ORDER BY orden ASC');
            $itemsStmt->execute([$row['id']]);
            $items = array_map(fn($r) => ComprobanteItem::fromArray($r), $itemsStmt->fetchAll(PDO::FETCH_ASSOC));
            $result[] = ComprobanteFiscal::fromArray($row, $items);
        }

        return $result;
    }

    /**
     * Guarda una entidad de dominio completa ComprobanteFiscal junto con sus ítems.
     */
    public function guardarComprobante(ComprobanteFiscal $cf): void
    {
        $sql = '
            INSERT INTO comprobantes_fiscales (
                empresa_id, legacy_source, legacy_id, origen_tipo, presupuesto_id, venta_id,
                cliente_id, cliente_nombre, cliente_cuit, cliente_condicion_iva,
                tipo_comprobante, letra, codigo_afip, punto_venta, numero_comprobante,
                fecha_emision, concepto, moneda, cotizacion, subtotal_neto, iva_total,
                otros_tributos, total, estado_comercial, estado_fiscal, comprobante_asociado_id,
                cae, cae_vencimiento, codigo_barras, qr_data, arca_resultado, arca_motivos_rechazo,
                archivo_path, xml_path, nombre_original, tamanio_bytes, observacion,
                cliente_snapshot_json, empresa_snapshot_json, totales_snapshot_json, detalle_snapshot_json,
                usuario_id, usuario_nombre, anulado_el, anulado_por, motivo_anulacion,
                created_at, updated_at
            ) VALUES (
                :empresa_id, :legacy_source, :legacy_id, :origen_tipo, :presupuesto_id, :venta_id,
                :cliente_id, :cliente_nombre, :cliente_cuit, :cliente_condicion_iva,
                :tipo_comprobante, :letra, :codigo_afip, :punto_venta, :numero_comprobante,
                :fecha_emision, :concepto, :moneda, :cotizacion, :subtotal_neto, :iva_total,
                :otros_tributos, :total, :estado_comercial, :estado_fiscal, :comprobante_asociado_id,
                :cae, :cae_vencimiento, :codigo_barras, :qr_data, :arca_resultado, :arca_motivos_rechazo,
                :archivo_path, :xml_path, :nombre_original, :tamanio_bytes, :observacion,
                :cliente_snapshot_json, :empresa_snapshot_json, :totales_snapshot_json, :detalle_snapshot_json,
                :usuario_id, :usuario_nombre, :anulado_el, :anulado_por, :motivo_anulacion,
                NOW(), NOW()
            )
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':empresa_id'               => $cf->empresaId,
            ':legacy_source'            => $cf->legacySource,
            ':legacy_id'                => $cf->legacyId,
            ':origen_tipo'              => $cf->origenTipo,
            ':presupuesto_id'           => $cf->presupuestoId,
            ':venta_id'                 => $cf->ventaId,
            ':cliente_id'               => $cf->clienteId,
            ':cliente_nombre'           => $cf->clienteNombre,
            ':cliente_cuit'             => $cf->clienteCuit,
            ':cliente_condicion_iva'    => $cf->clienteCondicionIva,
            ':tipo_comprobante'         => $cf->tipoComprobante,
            ':letra'                    => $cf->letra,
            ':codigo_afip'              => $cf->codigoAfip,
            ':punto_venta'              => $cf->puntoVenta,
            ':numero_comprobante'       => $cf->numeroComprobante,
            ':fecha_emision'            => $cf->fechaEmision,
            ':concepto'                 => $cf->concepto,
            ':moneda'                   => $cf->moneda,
            ':cotizacion'               => $cf->cotizacion,
            ':subtotal_neto'            => $cf->subtotalNeto,
            ':iva_total'                => $cf->ivaTotal,
            ':otros_tributos'           => $cf->otrosTributos,
            ':total'                    => $cf->total,
            ':estado_comercial'         => $cf->estadoComercial,
            ':estado_fiscal'            => $cf->estadoFiscal,
            ':comprobante_asociado_id'  => $cf->comprobanteAsociadoId,
            ':cae'                      => $cf->cae,
            ':cae_vencimiento'          => $cf->caeVencimiento,
            ':codigo_barras'            => $cf->codigoBarras,
            ':qr_data'                  => $cf->qrData,
            ':arca_resultado'           => $cf->arcaResultado,
            ':arca_motivos_rechazo'     => $cf->arcaMotivosRechazo,
            ':archivo_path'             => $cf->archivoPath,
            ':xml_path'                 => $cf->xmlPath,
            ':nombre_original'          => $cf->nombreOriginal,
            ':tamanio_bytes'            => $cf->tamanioBytes,
            ':observacion'              => $cf->observacion,
            ':cliente_snapshot_json'    => $cf->clienteSnapshotJson,
            ':empresa_snapshot_json'    => $cf->empresaSnapshotJson,
            ':totales_snapshot_json'    => $cf->totalesSnapshotJson,
            ':detalle_snapshot_json'    => $cf->detalleSnapshotJson,
            ':usuario_id'               => $cf->usuarioId,
            ':usuario_nombre'           => $cf->usuarioNombre,
            ':anulado_el'               => $cf->anuladoEl,
            ':anulado_por'              => $cf->anuladoPor,
            ':motivo_anulacion'         => $cf->motivoAnulacion,
        ]);

        $comprobanteId = (int)$this->pdo->lastInsertId();
        $cf->id = $comprobanteId;

        // Guardar ítems si los tiene
        if (!empty($cf->items)) {
            $itemSql = '
                INSERT INTO comprobante_items (
                    comprobante_id, articulo_id, orden, codigo, descripcion,
                    cantidad, unidad_medida, precio_unitario, bonificacion_porcentaje,
                    subtotal_neto, alicuota_iva, importe_iva, total, created_at, updated_at
                ) VALUES (
                    :comprobante_id, :articulo_id, :orden, :codigo, :descripcion,
                    :cantidad, :unidad_medida, :precio_unitario, :bonificacion_porcentaje,
                    :subtotal_neto, :alicuota_iva, :importe_iva, :total, NOW(), NOW()
                )
            ';
            $stmtItem = $this->pdo->prepare($itemSql);
            foreach ($cf->items as $idx => $it) {
                $it->comprobanteId = $comprobanteId;
                $stmtItem->execute([
                    ':comprobante_id'         => $comprobanteId,
                    ':articulo_id'            => $it->articuloId,
                    ':orden'                  => $it->orden ?? ($idx + 1),
                    ':codigo'                 => $it->codigo,
                    ':descripcion'            => $it->descripcion,
                    ':cantidad'               => $it->cantidad,
                    ':unidad_medida'          => $it->unidadMedida,
                    ':precio_unitario'        => $it->precioUnitario,
                    ':bonificacion_porcentaje'=> $it->bonificacionPorcentaje,
                    ':subtotal_neto'          => $it->subtotalNeto,
                    ':alicuota_iva'           => $it->alicuotaIva,
                    ':importe_iva'            => $it->importeIva,
                    ':total'                  => $it->total,
                ]);
                $it->id = (int)$this->pdo->lastInsertId();
            }
        }
    }

    /**
     * Empaqueta observaciones y metadatos fiscales.
     */
    private function empaquetarObservacion(FacturaAdjunta $factura): ?string
    {
        $tieneDatosFiscales = ($factura->numeroFactura !== null && trim($factura->numeroFactura) !== '')
            || ($factura->fechaFactura !== null && trim($factura->fechaFactura) !== '')
            || ($factura->montoFacturado !== null)
            || ($factura->usuarioAlta !== null);

        if (!$tieneDatosFiscales) {
            return $factura->observaciones ?? $factura->observacion;
        }

        $payload = [
            '__fiscal'       => true,
            'numero_factura' => $factura->numeroFactura,
            'fecha_factura'  => $factura->fechaFactura,
            'monto_facturado'=> $factura->montoFacturado,
            'usuario_alta'   => $factura->usuarioAlta,
            'observacion'    => $factura->observaciones ?? $factura->observacion,
        ];

        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Desempaqueta observaciones y metadatos fiscales.
     *
     * @return array{numero_factura: ?string, fecha_factura: ?string, monto_facturado: ?float, usuario_alta: ?string, observacion: ?string}
     */
    private function desempaquetarObservacion(?string $rawObs): array
    {
        if ($rawObs === null || trim($rawObs) === '') {
            return [
                'numero_factura' => null,
                'fecha_factura'  => null,
                'monto_facturado'=> null,
                'usuario_alta'   => null,
                'observacion'    => null,
            ];
        }

        if (str_starts_with(trim($rawObs), '{')) {
            $data = json_decode($rawObs, true);
            if (is_array($data) && !empty($data['__fiscal'])) {
                return [
                    'numero_factura' => !empty($data['numero_factura']) ? (string)$data['numero_factura'] : null,
                    'fecha_factura'  => !empty($data['fecha_factura']) ? (string)$data['fecha_factura'] : null,
                    'monto_facturado'=> isset($data['monto_facturado']) && $data['monto_facturado'] !== null ? (float)$data['monto_facturado'] : null,
                    'usuario_alta'   => !empty($data['usuario_alta']) ? (string)$data['usuario_alta'] : null,
                    'observacion'    => !empty($data['observacion']) ? (string)$data['observacion'] : null,
                ];
            }
        }

        return [
            'numero_factura' => null,
            'fecha_factura'  => null,
            'monto_facturado'=> null,
            'usuario_alta'   => null,
            'observacion'    => trim($rawObs) !== '' ? trim($rawObs) : null,
        ];
    }
}
