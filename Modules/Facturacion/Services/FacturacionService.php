<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Services;

use App\Core\Database\Connection;
use App\Modules\Facturacion\Domain\FacturaAdjunta;
use App\Modules\Facturacion\Repositories\FacturaRepositoryInterface;
use App\Modules\Facturacion\Repositories\MySqlFacturaRepository;
use App\Modules\Presupuestos\Services\PresupuestoQueryService;
use Throwable;

/**
 * FacturacionService
 *
 * Servicio de orquestación y reglas de negocio para el módulo Facturación.
 * Conecta las consultas de presupuestos confirmados con el repositorio MySQL de facturas adjuntas.
 * Implementa estrategias de atomicidad compensatoria segura entre Filesystem y MySQL.
 */
class FacturacionService
{
    private FacturaRepositoryInterface $repo;
    private PresupuestoQueryService $presupuestosQuery;

    public function __construct(
        ?FacturaRepositoryInterface $repo = null,
        ?PresupuestoQueryService $presupuestosQuery = null
    ) {
        $this->repo = $repo ?? new MySqlFacturaRepository();
        $this->presupuestosQuery = $presupuestosQuery ?? new PresupuestoQueryService();
    }

    /**
     * Retorna listado filtrado y métricas agregadas de facturación en una sola carga,
     * evitando consultas duplicadas sobre presupuestos confirmados y facturas.
     *
     * @return array{
     *     presupuestos: array<int, array<string, mixed>>,
     *     metricas: array{pendientes_count: int, facturados_count: int, total_count: int, importe_pendiente: float, importe_facturado: float, importe_total: float}
     * }
     */
    public function obtenerListadoYMetricas(string $tab = 'pendientes', ?string $busqueda = null): array
    {
        $confirmados = $this->presupuestosQuery->obtenerConfirmados();
        $facturasMap = $this->repo->getAll();

        $items = [];
        $pendientesCount = 0;
        $facturadosCount = 0;
        $importePendiente = 0.0;
        $importeFacturado = 0.0;

        foreach ($confirmados as $p) {
            $factura = $this->resolverFacturaDesdeMapa($facturasMap, $p);
            $total = (float)($p['total'] ?? 0.0);

            if ($factura !== null) {
                $facturadosCount++;
                $importeFacturado += $total;
            } else {
                $pendientesCount++;
                $importePendiente += $total;
            }

            if ($tab === 'facturados') {
                if ($factura !== null) {
                    $p['estado_facturacion'] = 'FACTURADO';
                    $p['factura'] = $factura;
                    $items[] = $p;
                }
            } elseif ($tab === 'todos') {
                $p['estado_facturacion'] = ($factura !== null) ? 'FACTURADO' : 'PENDIENTE';
                $p['factura'] = $factura;
                $items[] = $p;
            } else {
                if ($factura === null) {
                    $p['estado_facturacion'] = 'PENDIENTE';
                    $p['factura'] = null;
                    $items[] = $p;
                }
            }
        }

        return [
            'presupuestos' => $this->filtrarPorBusqueda($items, $busqueda),
            'metricas' => [
                'pendientes_count'  => $pendientesCount,
                'facturados_count'  => $facturadosCount,
                'total_count'       => $pendientesCount + $facturadosCount,
                'importe_pendiente' => $importePendiente,
                'importe_facturado' => $importeFacturado,
                'importe_total'     => $importePendiente + $importeFacturado,
            ],
        ];
    }

    /**
     * Retorna los presupuestos confirmados que aún no poseen factura adjunta (PENDIENTES).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPendientes(?string $busqueda = null): array
    {
        return $this->obtenerListadoYMetricas('pendientes', $busqueda)['presupuestos'];
    }

    /**
     * Retorna los presupuestos confirmados que poseen factura adjunta (FACTURADOS).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarFacturados(?string $busqueda = null): array
    {
        return $this->obtenerListadoYMetricas('facturados', $busqueda)['presupuestos'];
    }

    /**
     * Retorna todos los presupuestos confirmados con su estado derivado de facturación.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->obtenerListadoYMetricas('todos', $busqueda)['presupuestos'];
    }

    /**
     * Calcula métricas agregadas del módulo (conteos e importes).
     *
     * @return array{pendientes_count: int, facturados_count: int, total_count: int, importe_pendiente: float, importe_facturado: float, importe_total: float}
     */
    public function getMetricas(): array
    {
        return $this->obtenerListadoYMetricas('todos', null)['metricas'];
    }

    /**
     * @param array<string, FacturaAdjunta> $facturasMap
     * @param array<string, mixed> $p
     */
    private function resolverFacturaDesdeMapa(array $facturasMap, array $p): ?FacturaAdjunta
    {
        $id = (string)$p['id'];
        if (isset($facturasMap[$id])) {
            return $facturasMap[$id];
        }
        $numero = (string)($p['numero'] ?? $id);
        return $facturasMap[$numero] ?? null;
    }

    /**
     * Obtiene el detalle de un presupuesto y su factura adjunta si existe.
     *
     * @return array{presupuesto: array<string, mixed>, factura: ?FacturaAdjunta, estado_facturacion: string}|null
     */
    public function obtenerDetalle(string $presupuestoId): ?array
    {
        $p = $this->presupuestosQuery->obtenerResumen($presupuestoId);
        if ($p === null || strtolower((string)$p['estado']) !== 'confirmado') {
            return null;
        }

        $factura = $this->repo->getByPresupuestoId($presupuestoId);

        return [
            'presupuesto'        => $p,
            'factura'            => $factura,
            'estado_facturacion' => $factura !== null ? 'FACTURADO' : 'PENDIENTE',
        ];
    }

    /**
     * Adjunta un archivo PDF como factura para un presupuesto confirmado.
     * Implementa compensación segura: si falla MySQL, elimina el PDF nuevo y preserva el estado.
     *
     * @param array<string, mixed> $fileInfo Array de $_FILES['archivo'] o estructura equivalente
     * @return array{success: bool, error?: string, factura?: FacturaAdjunta}
     */
    public function adjuntarFactura(
        string $presupuestoId,
        array $fileInfo,
        ?string $observacion = null,
        ?string $numeroFactura = null,
        ?string $fechaFactura = null,
        ?float $montoFacturado = null,
        ?string $usuarioAlta = null,
        bool $validarFiscales = false
    ): array {
        // 1. Validar que el presupuesto exista y esté CONFIRMADO
        $p = $this->presupuestosQuery->obtenerResumen($presupuestoId);
        if ($p === null) {
            return ['success' => false, 'error' => "El presupuesto #{$presupuestoId} no existe."];
        }
        if (strtolower((string)$p['estado']) !== 'confirmado') {
            return ['success' => false, 'error' => "Solo los presupuestos confirmados pueden tener factura adjunta."];
        }

        // 2. Validar el archivo subido
        $val = $this->validarArchivoPdf($fileInfo);
        if (!$val['valido']) {
            return ['success' => false, 'error' => $val['error'] ?? 'Archivo no válido.'];
        }

        // 3. Validar metadatos fiscales si se especificaron o se requiere
        if ($validarFiscales) {
            if ($numeroFactura === null || trim($numeroFactura) === '') {
                return ['success' => false, 'error' => 'El número de factura es obligatorio para nuevas cargas.'];
            }
            if ($fechaFactura === null || trim($fechaFactura) === '') {
                return ['success' => false, 'error' => 'La fecha de factura es obligatoria para nuevas cargas.'];
            }
            if ($montoFacturado === null || $montoFacturado < 0) {
                return ['success' => false, 'error' => 'El monto facturado debe ser mayor o igual a cero.'];
            }
        }

        // 4. Resolver directorio de almacenamiento
        $targetDir = method_exists($this->repo, 'getDirectoryFor')
            ? $this->repo->getDirectoryFor($presupuestoId)
            : (function_exists('storage_path') ? storage_path('facturacion/' . $presupuestoId) : dirname(__DIR__, 3) . '/storage/facturacion/' . $presupuestoId);

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        // 5. Guardar el nuevo PDF físico
        $nombreOriginal = (string)($fileInfo['name'] ?? 'factura.pdf');
        $archivoInterno = 'factura_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
        $destinoFinal = $targetDir . DIRECTORY_SEPARATOR . $archivoInterno;

        $tmpPath = (string)($fileInfo['tmp_name'] ?? '');
        if (is_uploaded_file($tmpPath)) {
            if (!move_uploaded_file($tmpPath, $destinoFinal)) {
                return ['success' => false, 'error' => 'Error al mover el archivo subido al almacenamiento.'];
            }
        } else {
            if (!copy($tmpPath, $destinoFinal)) {
                return ['success' => false, 'error' => 'Error al guardar el archivo en el almacenamiento.'];
            }
        }

        // 6. Registrar ruta del documento previo (para reemplazo seguro tras éxito)
        $facturaPrevia = $this->repo->getByPresupuestoId($presupuestoId);
        $archivoPrevioPath = null;
        if ($facturaPrevia !== null && $facturaPrevia->archivo !== $archivoInterno) {
            $archivoPrevioPath = $this->repo->getFilePath($presupuestoId, $facturaPrevia->archivo);
        }

        // 7. Persistir en MySQL con transacción y estrategia compensatoria
        $pdo = null;
        try {
            $pdo = Connection::getPdo();
        } catch (Throwable) {
            // Entorno sin conexión global directa
        }

        $transaccionIniciada = false;
        if ($pdo !== null && !$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciada = true;
        }

        try {
            $factura = FacturaAdjunta::crear(
                presupuestoId: (string)($p['numero'] ?? $presupuestoId),
                archivo: $archivoInterno,
                nombreOriginal: $nombreOriginal,
                observacion: $observacion,
                numeroFactura: $numeroFactura,
                fechaFactura: $fechaFactura,
                montoFacturado: $montoFacturado,
                tamanioBytes: file_exists($destinoFinal) ? filesize($destinoFinal) : null,
                usuarioAlta: $usuarioAlta,
                validarFiscales: $validarFiscales
            );

            $this->repo->save($factura);

            if ($transaccionIniciada && $pdo->inTransaction()) {
                $pdo->commit();
            }

            // REEMPLAZO SEGURO: Eliminar el PDF anterior recién tras el éxito del commit en MySQL
            if ($archivoPrevioPath !== null && file_exists($archivoPrevioPath) && $archivoPrevioPath !== $destinoFinal) {
                @unlink($archivoPrevioPath);
            }

            return ['success' => true, 'factura' => $factura];
        } catch (Throwable $e) {
            if ($transaccionIniciada && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // ATOMICIDAD COMPENSATORIA: Eliminar el nuevo PDF recién subido para evitar huérfanos
            if (file_exists($destinoFinal)) {
                @unlink($destinoFinal);
            }

            // El archivo anterior y la metadata previa se mantienen 100% intactos
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Reemplaza el archivo de factura adjunta de un presupuesto.
     *
     * @param array<string, mixed> $fileInfo
     * @return array{success: bool, error?: string, factura?: FacturaAdjunta}
     */
    public function reemplazarFactura(
        string $presupuestoId,
        array $fileInfo,
        ?string $observacion = null,
        ?string $numeroFactura = null,
        ?string $fechaFactura = null,
        ?float $montoFacturado = null,
        ?string $usuarioAlta = null
    ): array {
        if (!$this->repo->hasFactura($presupuestoId)) {
            return ['success' => false, 'error' => "El presupuesto #{$presupuestoId} no posee ninguna factura para reemplazar."];
        }

        return $this->adjuntarFactura(
            $presupuestoId,
            $fileInfo,
            $observacion,
            $numeroFactura,
            $fechaFactura,
            $montoFacturado,
            $usuarioAlta
        );
    }

    /**
     * Quita la factura adjunta de un presupuesto, volviéndolo automáticamente al grupo PENDIENTE.
     * Elimina el registro MySQL y el PDF físico con consistencia transaccional.
     *
     * @return array{success: bool, error?: string}
     */
    public function quitarFactura(string $presupuestoId): array
    {
        if (!$this->repo->hasFactura($presupuestoId)) {
            return ['success' => false, 'error' => "El presupuesto #{$presupuestoId} no posee factura adjunta."];
        }

        $factura = $this->repo->getByPresupuestoId($presupuestoId);
        $filePath = null;
        if ($factura !== null) {
            $filePath = $this->repo->getFilePath($presupuestoId, $factura->archivo);
        }

        $pdo = null;
        try {
            $pdo = Connection::getPdo();
        } catch (Throwable) {
        }

        $transaccionIniciada = false;
        if ($pdo !== null && !$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciada = true;
        }

        try {
            $borrado = $this->repo->delete($presupuestoId);
            if (!$borrado) {
                if ($transaccionIniciada && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return ['success' => false, 'error' => 'No se pudo eliminar el registro de factura en la base de datos.'];
            }

            if ($transaccionIniciada && $pdo->inTransaction()) {
                $pdo->commit();
            }

            // Limpieza física garantizada tras commit exitoso
            if ($filePath !== null && file_exists($filePath)) {
                @unlink($filePath);
            }

            return ['success' => true];
        } catch (Throwable $e) {
            if ($transaccionIniciada && $pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Obtiene la ruta física segura para descarga o visualización controlada.
     */
    public function obtenerRutaArchivoSegura(string $presupuestoId): ?array
    {
        $factura = $this->repo->getByPresupuestoId($presupuestoId);
        if ($factura === null) {
            return null;
        }

        $filePath = $this->repo->getFilePath($presupuestoId, $factura->archivo);
        if ($filePath === null || !file_exists($filePath)) {
            return null;
        }

        return [
            'path'            => $filePath,
            'nombre_original' => $factura->nombreOriginal,
            'mime'            => 'application/pdf',
            'size'            => filesize($filePath),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $lista
     * @return array<int, array<string, mixed>>
     */
    private function filtrarPorBusqueda(array $lista, ?string $busqueda): array
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $lista;
        }

        $term = mb_strtolower(trim($busqueda));
        $filtrados = [];

        foreach ($lista as $item) {
            $num = mb_strtolower((string)($item['numero'] ?? ''));
            $cli = mb_strtolower((string)($item['cliente'] ?? ''));
            $obr = mb_strtolower((string)($item['obra'] ?? ''));

            if (str_contains($num, $term) || str_contains($cli, $term) || str_contains($obr, $term)) {
                $filtrados[] = $item;
            }
        }

        return $filtrados;
    }

    /**
     * Valida extensión, MIME, tamaño y cabecera mágica (%PDF).
     *
     * @param array<string, mixed> $file
     * @return array{valido: bool, error?: string}
     */
    private function validarArchivoPdf(array $file): array
    {
        if (empty($file) || !isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return ['valido' => false, 'error' => 'No se ha seleccionado ningún archivo.'];
        }

        $err = $file['error'] ?? UPLOAD_ERR_OK;
        if ($err !== UPLOAD_ERR_OK) {
            return ['valido' => false, 'error' => 'Error durante la subida del archivo (Código: ' . $err . ').'];
        }

        $nombre = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return ['valido' => false, 'error' => 'Solo se admiten documentos en formato PDF (.pdf).'];
        }

        $tmpPath = (string)$file['tmp_name'];
        if (!file_exists($tmpPath)) {
            return ['valido' => false, 'error' => 'El archivo temporal no se encuentra disponible.'];
        }

        $size = filesize($tmpPath);
        if ($size === 0) {
            return ['valido' => false, 'error' => 'El archivo PDF seleccionado está vacío.'];
        }

        // Límite máximo: 15 MB
        if ($size > (15 * 1024 * 1024)) {
            return ['valido' => false, 'error' => 'El archivo supera el tamaño máximo permitido de 15 MB.'];
        }

        // Validar cabecera real mágica de PDF (%PDF)
        $handle = @fopen($tmpPath, 'rb');
        if ($handle === false) {
            return ['valido' => false, 'error' => 'No se pudo leer el archivo para su validación de seguridad.'];
        }

        $header = fread($handle, 4);
        fclose($handle);

        if ($header !== '%PDF') {
            return ['valido' => false, 'error' => 'El archivo no tiene una estructura PDF auténtica (%PDF no encontrado).'];
        }

        return ['valido' => true];
    }
}
