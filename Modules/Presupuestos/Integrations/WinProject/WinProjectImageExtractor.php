<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Integrations\WinProject;

use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;

/**
 * WinProjectImageExtractor
 *
 * Extrae físicamente los drawings/imágenes incrustados en archivos de Excel
 * exportados por WinProject (tanto MemoryDrawing como Drawing de PhpSpreadsheet),
 * guardándolos en el almacenamiento de MuranoV2 y vinculándolos al modelo de dominio.
 */
class WinProjectImageExtractor
{
    private string $outputBaseDir;

    public function __construct(?string $outputBaseDir = null)
    {
        $this->outputBaseDir = $outputBaseDir ?? storage_path('procesados');
    }

    /**
     * Extrae las imágenes de la planilla y actualiza el modelo Presupuesto con las rutas relativas.
     *
     * @param string $filePath Ruta al archivo Excel (.xls o .xlsx)
     * @param Presupuesto $presupuesto Modelo parseado previamente
     * @return array<string, mixed> Resumen del proceso de extracción
     */
    public function extractFromSpreadsheet(string $filePath, Presupuesto $presupuesto): array
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("El archivo Excel no existe: {$filePath}");
        }

        $presupuestoNumero = !empty($presupuesto->numero) ? preg_replace('/[^\w\-]/', '', $presupuesto->numero) : 'sin_numero';
        $targetFolder = $this->outputBaseDir . DIRECTORY_SEPARATOR . $presupuestoNumero;

        if (!is_dir($targetFolder)) {
            @mkdir($targetFolder, 0777, true);
        }

        // Cargar spreadsheet con soporte de dibujos
        $fileType = IOFactory::identify($filePath);
        $reader = IOFactory::createReader($fileType);
        $spreadsheet = $reader->load($filePath);

        // Usar la hoja activa
        $sheet = $spreadsheet->getActiveSheet();
        $drawings = $sheet->getDrawingCollection();

        $extractedFiles = [];
        $warnings = [];

        // Indexar drawings por coordenada para fácil búsqueda
        $drawingsByCoord = [];
        $logoDrawing = null;

        foreach ($drawings as $d) {
            $coord = method_exists($d, 'getCoordinates') ? $d->getCoordinates() : '';
            if ($coord === '') {
                continue;
            }

            $drawingsByCoord[$coord] = $d;

            // Identificar Logo (drawing en fila <= 5)
            $row = (int)preg_replace('/\D/', '', $coord);
            if ($row <= 5 && $row > 0 && $logoDrawing === null) {
                $logoDrawing = $d;
            }
        }

        // 1. Extraer Logo si existe
        if ($logoDrawing !== null) {
            $logoFilename = 'logo.png';
            $logoFullPath = $targetFolder . DIRECTORY_SEPARATOR . $logoFilename;
            $logoRelPath = $presupuestoNumero . '/' . $logoFilename;

            $saveResult = $this->saveDrawingToFile($logoDrawing, $logoFullPath);
            if ($saveResult['success']) {
                $extractedFiles[] = $logoRelPath;
                $presupuesto->emisor['logo_drawing'] = [
                    'coordenada' => $logoDrawing->getCoordinates(),
                    'archivo' => $logoRelPath,
                    'ancho' => method_exists($logoDrawing, 'getWidth') ? $logoDrawing->getWidth() : null,
                    'alto' => method_exists($logoDrawing, 'getHeight') ? $logoDrawing->getHeight() : null,
                    'tipo' => $saveResult['extension'],
                    'procedencia' => 'excel',
                ];
            } else {
                $warnings[] = "No se pudo extraer el logo en {$logoDrawing->getCoordinates()}: {$saveResult['error']}";
            }
        }

        // 2. Extraer imágenes asociadas a cada tipología
        foreach ($presupuesto->tipologias as $index => $tipologia) {
            // Solo procesar si la tipología tiene un drawing asignado
            if (empty($tipologia->drawing) || empty($tipologia->drawing['coordenada'])) {
                continue;
            }

            $coord = (string)$tipologia->drawing['coordenada'];
            $drawing = $drawingsByCoord[$coord] ?? null;

            if ($drawing === null) {
                $warnings[] = "Drawing en coordenada {$coord} para tipología " . ($tipologia->codigo ?? '#' . ($index + 1)) . " no se encontró en la colección.";
                continue;
            }

            // Determinar nombre previsible de archivo
            if (!empty($tipologia->codigo)) {
                $safeCode = strtolower(preg_replace('/[^\w]/', '', $tipologia->codigo));
                $imageFilename = "tipologia_{$safeCode}.png";
            } else {
                $imageFilename = sprintf("item_%02d.png", $index + 1);
            }

            $imageFullPath = $targetFolder . DIRECTORY_SEPARATOR . $imageFilename;
            $imageRelPath = $presupuestoNumero . '/' . $imageFilename;

            $saveResult = $this->saveDrawingToFile($drawing, $imageFullPath);
            if ($saveResult['success']) {
                $extractedFiles[] = $imageRelPath;

                // Actualizar el modelo Tipologia con el archivo físico y datos completos
                $tipologia->drawing = [
                    'coordenada' => $coord,
                    'archivo' => $imageRelPath,
                    'ancho' => method_exists($drawing, 'getWidth') ? $drawing->getWidth() : ($tipologia->drawing['ancho'] ?? null),
                    'alto' => method_exists($drawing, 'getHeight') ? $drawing->getHeight() : ($tipologia->drawing['alto'] ?? null),
                    'tipo' => $saveResult['extension'],
                    'procedencia' => 'excel',
                ];
            } else {
                $warnings[] = "Error al extraer imagen de tipología {$tipologia->codigo} en {$coord}: {$saveResult['error']}";
            }
        }

        return [
            'success' => true,
            'presupuesto_numero' => $presupuestoNumero,
            'folder' => $targetFolder,
            'extracted_count' => count($extractedFiles),
            'files' => $extractedFiles,
            'warnings' => $warnings,
        ];
    }

    /**
     * Guarda físicamente un dibujo (MemoryDrawing o Drawing) en la ruta destino con la mejor calidad disponible.
     *
     * @return array{success: bool, extension: string, error?: string}
     */
    private function saveDrawingToFile(BaseDrawing $drawing, string $targetPath): array
    {
        try {
            // Caso 1: MemoryDrawing (común en .xls BIFF8)
            if ($drawing instanceof MemoryDrawing) {
                $resource = $drawing->getImageResource();
                if ($resource instanceof \GdImage || is_resource($resource)) {
                    // Guardar como PNG sin compresión con pérdida (nivel 9 de compresión zlib)
                    $saved = imagepng($resource, $targetPath, 9);
                    if ($saved) {
                        return ['success' => true, 'extension' => 'png'];
                    }
                    return ['success' => false, 'extension' => 'png', 'error' => 'Fallo al ejecutar imagepng.'];
                }
                return ['success' => false, 'extension' => 'png', 'error' => 'El recurso GD no es válido.'];
            }

            // Caso 2: Drawing estándar (común en .xlsx)
            if ($drawing instanceof Drawing) {
                $sourcePath = $drawing->getPath();
                if (file_exists($sourcePath)) {
                    $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)) ?: 'png';
                    // Si el destino tiene extensión fija .png pero el original es jpg, ajustar o copiar
                    $actualTarget = (pathinfo($targetPath, PATHINFO_EXTENSION) === $ext)
                        ? $targetPath
                        : preg_replace('/\.[a-zA-Z0-9]+$/', '.' . $ext, $targetPath);

                    if (copy($sourcePath, $actualTarget)) {
                        return ['success' => true, 'extension' => $ext];
                    }
                    return ['success' => false, 'extension' => $ext, 'error' => "No se pudo copiar el archivo desde {$sourcePath}."];
                }
                return ['success' => false, 'extension' => 'png', 'error' => "La ruta de origen {$sourcePath} no existe."];
            }

            return ['success' => false, 'extension' => 'png', 'error' => 'Tipo de drawing no soportado: ' . get_class($drawing)];
        } catch (\Throwable $e) {
            return ['success' => false, 'extension' => 'png', 'error' => $e->getMessage()];
        }
    }
}
