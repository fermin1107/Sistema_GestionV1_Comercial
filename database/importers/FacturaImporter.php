<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;
use Throwable;

/**
 * FacturaImporter
 *
 * Importa los comprobantes y metadatos de facturación adjunta desde:
 * `storage/facturacion/{presupuesto_numero}/factura.json`
 * hacia la tabla MySQL `comprobantes_fiscales`.
 *
 * Valida:
 * - Resolución relacional de presupuesto_id legacy contra presupuestos.numero en MySQL.
 * - Existencia física del archivo PDF comprobante en disco (sin almacenar binarios en MySQL).
 * - Idempotencia absoluta y unicidad (1:1 presupuesto - factura).
 */
class FacturaImporter
{
    private PDO $pdo;
    private string $facturacionDir;
    private string $baseDir;

    public function __construct(
        PDO $pdo,
        ?string $facturacionDir = null,
        ?string $baseDir = null
    ) {
        $this->pdo = $pdo;
        $this->baseDir = $baseDir ?? dirname(__DIR__, 2);
        $this->facturacionDir = $facturacionDir ?? ($this->baseDir . '/storage/facturacion');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        if (!is_dir($this->facturacionDir)) {
            throw new RuntimeException("Directorio de facturación no encontrado: {$this->facturacionDir}");
        }

        $subdirs = scandir($this->facturacionDir) ?: [];
        $facturasItems = [];

        foreach ($subdirs as $sd) {
            if ($sd === '.' || $sd === '..') {
                continue;
            }
            $dirPath = $this->facturacionDir . '/' . $sd;
            if (is_dir($dirPath)) {
                $metaFile = $dirPath . '/factura.json';
                if (file_exists($metaFile)) {
                    $facturasItems[] = [
                        'folder' => $sd,
                        'meta_file' => $metaFile,
                    ];
                }
            }
        }

        $stats = [
            'fuente' => count($facturasItems),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución relacional de presupuesto_id legacy contra presupuestos.numero en MySQL',
                'Verificación física de existencia de cada archivo PDF en filesystem',
                'Almacenamiento exclusivo de metadatos y path (sin persistir binarios PDF en MySQL)',
                'Trazabilidad legacy_source=\'json\' y legacy_id (fac_xxx)',
            ],
        ];

        // Mapear presupuestos en MySQL (numero -> id)
        $stmtPres = $this->pdo->query("SELECT id, numero FROM presupuestos");
        $presupuestosMap = [];
        while ($row = $stmtPres->fetch(PDO::FETCH_ASSOC)) {
            $presupuestosMap[(string)$row['numero']] = (int)$row['id'];
        }

        foreach ($facturasItems as $item) {
            $folder = $item['folder'];
            $metaFile = $item['meta_file'];

            $content = file_get_contents($metaFile);
            if ($content === false) {
                throw new RuntimeException("No se pudo leer metadatos de factura: {$metaFile}");
            }

            $d = json_decode($content, true);
            if (!is_array($d)) {
                throw new RuntimeException("JSON inválido en metadatos de factura: {$metaFile}");
            }

            $legacyId = (string)($d['id'] ?? ('fac_' . $folder));
            $legacyPresupuestoId = (string)($d['presupuesto_id'] ?? $folder);

            // 1. Resolver FK a presupuestos
            if (!isset($presupuestosMap[$legacyPresupuestoId])) {
                throw new RuntimeException("No se encontró presupuesto en MySQL para la factura {$legacyId} (presupuesto_id legacy: '{$legacyPresupuestoId}').");
            }
            $presupuestoId = $presupuestosMap[$legacyPresupuestoId];

            // 2. Resolver archivo PDF físico
            $archivoPdf = (string)($d['archivo'] ?? '');
            if ($archivoPdf === '') {
                throw new RuntimeException("Nombre de archivo PDF vacío en factura {$legacyId} ({$metaFile}).");
            }

            $relativePdfPath = "storage/facturacion/{$folder}/{$archivoPdf}";
            $fullPdfPath = $this->baseDir . '/' . $relativePdfPath;

            if (!file_exists($fullPdfPath)) {
                throw new RuntimeException("Archivo PDF físico de factura no existe en el disco: {$fullPdfPath}");
            }

            $nombreOriginal = (string)($d['nombre_original'] ?? $archivoPdf);
            $fechaAdjuntado = !empty($d['fecha_adjuntado'])
                ? date('Y-m-d H:i:s', strtotime((string)$d['fecha_adjuntado']))
                : date('Y-m-d H:i:s', filemtime($fullPdfPath));
            $observacion = !empty($d['observacion']) ? (string)$d['observacion'] : null;
            $createdAt = !empty($d['creado_en'])
                ? date('Y-m-d H:i:s', strtotime((string)$d['creado_en']))
                : $fechaAdjuntado;
            $updatedAt = !empty($d['actualizado_en'])
                ? date('Y-m-d H:i:s', strtotime((string)$d['actualizado_en']))
                : $fechaAdjuntado;

            // 3. Comprobar existencia previa en comprobantes_fiscales
            $stmtCheck = $this->pdo->prepare("
                SELECT id FROM comprobantes_fiscales
                WHERE legacy_id = ? OR (origen_tipo = 'presupuesto' AND presupuesto_id = ?)
            ");
            $stmtCheck->execute([$legacyId, $presupuestoId]);
            $existenteId = $stmtCheck->fetchColumn();

            $fullPdfPath = $this->baseDir . '/' . $relativePdfPath;
            $tamanioBytes = file_exists($fullPdfPath) ? (int)filesize($fullPdfPath) : 0;
            $fechaEmision = substr($fechaAdjuntado, 0, 10);

            if ($existenteId !== false) {
                $facturaId = (int)$existenteId;
                $stmtUpd = $this->pdo->prepare("
                    UPDATE comprobantes_fiscales SET
                        presupuesto_id = ?,
                        legacy_source = 'json',
                        legacy_id = ?,
                        archivo_path = ?,
                        nombre_original = ?,
                        fecha_emision = ?,
                        tamanio_bytes = ?,
                        observacion = ?,
                        updated_at = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([
                    $presupuestoId,
                    $legacyId,
                    $relativePdfPath,
                    $nombreOriginal,
                    $fechaEmision,
                    $tamanioBytes,
                    $observacion,
                    $updatedAt,
                    $facturaId
                ]);

                $stats['coincidencias']++;
            } else {
                $stmtIns = $this->pdo->prepare("
                    INSERT INTO comprobantes_fiscales (
                        empresa_id,
                        presupuesto_id,
                        legacy_source,
                        legacy_id,
                        origen_tipo,
                        tipo_comprobante,
                        codigo_afip,
                        archivo_path,
                        nombre_original,
                        fecha_emision,
                        tamanio_bytes,
                        observacion,
                        estado_comercial,
                        estado_fiscal,
                        created_at,
                        updated_at
                    ) VALUES (
                        1, ?, 'json', ?, 'presupuesto', 'comprobante_adjunto', 999, ?, ?, ?, ?, ?, 'emitido', 'no_aplica', ?, ?
                    )
                ");
                $stmtIns->execute([
                    $presupuestoId,
                    $legacyId,
                    $relativePdfPath,
                    $nombreOriginal,
                    $fechaEmision,
                    $tamanioBytes,
                    $observacion,
                    $createdAt,
                    $updatedAt
                ]);

                $stats['importados']++;
            }
        }

        return $stats;
    }
}
