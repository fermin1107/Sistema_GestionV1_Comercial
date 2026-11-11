<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Integrations\WinProject;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * WinProjectReader
 *
 * Diagnóstico y análisis de estructura interna de archivos .xls y .xlsx
 * generados por el software WinProject.
 */
class WinProjectReader
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? storage_path('originales');
    }

    /**
     * Localiza automáticamente el primer archivo .xls o .xlsx dentro del directorio configurado.
     */
    public function findFirstFile(): ?string
    {
        if (!is_dir($this->storageDir)) {
            return null;
        }

        $files = scandir($this->storageDir);
        if ($files === false) {
            return null;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($extension, ['xls', 'xlsx'], true)) {
                $fullPath = $this->storageDir . DIRECTORY_SEPARATOR . $file;
                if (is_file($fullPath)) {
                    return $fullPath;
                }
            }
        }

        return null;
    }

    /**
     * Obtiene todos los archivos .xls y .xlsx disponibles en storage/originales.
     *
     * @return array<string>
     */
    public function listAvailableFiles(): array
    {
        if (!is_dir($this->storageDir)) {
            return [];
        }

        $files = scandir($this->storageDir);
        if ($files === false) {
            return [];
        }

        $found = [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($extension, ['xls', 'xlsx'], true)) {
                $fullPath = $this->storageDir . DIRECTORY_SEPARATOR . $file;
                if (is_file($fullPath)) {
                    $found[] = $fullPath;
                }
            }
        }

        return $found;
    }

    /**
     * Ejecuta el diagnóstico del archivo especificado o del primero encontrado.
     *
     * @return array<string, mixed>
     */
    public function analyze(?string $filePath = null): array
    {
        $targetFile = $filePath ?? $this->findFirstFile();

        if ($targetFile === null) {
            return [
                'success' => false,
                'error_type' => 'FILE_NOT_FOUND',
                'message' => 'No se encontró ningún archivo .xls o .xlsx en el directorio storage/originales.',
                'storage_dir' => $this->storageDir,
            ];
        }

        if (!file_exists($targetFile)) {
            return [
                'success' => false,
                'error_type' => 'FILE_MISSING',
                'message' => "El archivo especificado no existe: {$targetFile}",
                'file_path' => $targetFile,
            ];
        }

        if (!is_readable($targetFile)) {
            return [
                'success' => false,
                'error_type' => 'FILE_UNREADABLE',
                'message' => "El archivo existe pero no tiene permisos de lectura: {$targetFile}",
                'file_path' => $targetFile,
            ];
        }

        $fileSize = filesize($targetFile) ?: 0;
        $fileName = basename($targetFile);
        $modifiedAt = filemtime($targetFile) ? date('Y-m-d H:i:s', filemtime($targetFile)) : null;

        // Detectar tipo mediante IOFactory
        try {
            $detectedType = IOFactory::identify($targetFile);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error_type' => 'IDENTIFY_ERROR',
                'message' => "No se pudo identificar el tipo de archivo de {$fileName}: " . $e->getMessage(),
                'file' => [
                    'name' => $fileName,
                    'path' => $targetFile,
                    'size' => $fileSize,
                    'size_formatted' => $this->formatBytes($fileSize),
                    'modified_at' => $modifiedAt,
                ],
                'trace' => $e->getTraceAsString(),
            ];
        }

        // Cargar archivo
        try {
            $reader = IOFactory::createReader($detectedType);
            // IMPORTANTE: NO usamos setReadDataOnly(true) para no omitir dibujos/imágenes ni estilos
            $spreadsheet = $reader->load($targetFile);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error_type' => 'LOAD_ERROR',
                'message' => "Error al abrir y cargar la planilla con PhpSpreadsheet: " . $e->getMessage(),
                'file' => [
                    'name' => $fileName,
                    'path' => $targetFile,
                    'size' => $fileSize,
                    'size_formatted' => $this->formatBytes($fileSize),
                    'type' => $detectedType,
                    'modified_at' => $modifiedAt,
                ],
                'trace' => $e->getTraceAsString(),
            ];
        }

        // Inspeccionar estructura general
        $sheetNames = $spreadsheet->getSheetNames();
        $activeSheet = $spreadsheet->getActiveSheet();
        $activeSheetName = $activeSheet->getTitle();
        $activeSheetIndex = $spreadsheet->getActiveSheetIndex();

        $sheetsData = [];
        $totalDrawingsAllSheets = 0;
        $totalCellsAllSheets = 0;

        foreach ($sheetNames as $sheetIndex => $sheetName) {
            $worksheet = $spreadsheet->getSheetByName($sheetName);
            if ($worksheet === null) {
                continue;
            }

            $sheetAnalysis = $this->analyzeWorksheet($worksheet, $sheetName, $sheetIndex, $sheetName === $activeSheetName);
            $totalDrawingsAllSheets += count($sheetAnalysis['drawings']);
            $totalCellsAllSheets += count($sheetAnalysis['cells']);
            $sheetsData[] = $sheetAnalysis;
        }

        return [
            'success' => true,
            'file' => [
                'name' => $fileName,
                'path' => $targetFile,
                'size' => $fileSize,
                'size_formatted' => $this->formatBytes($fileSize),
                'type' => $detectedType,
                'modified_at' => $modifiedAt,
            ],
            'summary' => [
                'total_sheets' => count($sheetNames),
                'active_sheet' => $activeSheetName,
                'active_sheet_index' => $activeSheetIndex,
                'sheet_names' => $sheetNames,
                'total_drawings' => $totalDrawingsAllSheets,
                'total_cells_with_content' => $totalCellsAllSheets,
            ],
            'sheets' => $sheetsData,
        ];
    }

    /**
     * Analiza en detalle una hoja de cálculo individual.
     *
     * @return array<string, mixed>
     */
    private function analyzeWorksheet(Worksheet $worksheet, string $sheetName, int $sheetIndex, bool $isActive): array
    {
        $dimension = $worksheet->calculateWorksheetDimension();
        $highestRow = $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();
        $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);

        // 1. Celdas combinadas
        $mergedCells = $worksheet->getMergeCells();

        // 2. Imágenes / Drawings (Detectar sin extraer)
        $drawingsData = [];
        try {
            $drawingCollection = $worksheet->getDrawingCollection();
            foreach ($drawingCollection as $idx => $drawing) {
                $className = (new \ReflectionClass($drawing))->getShortName();
                $coordinates = method_exists($drawing, 'getCoordinates') ? $drawing->getCoordinates() : 'N/D';
                $name = method_exists($drawing, 'getName') ? (string)$drawing->getName() : '';
                $description = method_exists($drawing, 'getDescription') ? (string)$drawing->getDescription() : '';
                $width = method_exists($drawing, 'getWidth') ? $drawing->getWidth() : null;
                $height = method_exists($drawing, 'getHeight') ? $drawing->getHeight() : null;

                $drawingsData[] = [
                    'index' => $idx + 1,
                    'coordinates' => $coordinates ?: 'N/D',
                    'name' => $name !== '' ? $name : '(Sin nombre)',
                    'description' => $description,
                    'width' => $width,
                    'height' => $height,
                    'type' => $className,
                    'full_class' => get_class($drawing),
                ];
            }
        } catch (\Throwable $e) {
            $drawingsData[] = [
                'error' => 'Error al leer colección de dibujos: ' . $e->getMessage(),
            ];
        }

        // 3. Filas con altura personalizada
        $customRows = [];
        foreach ($worksheet->getRowDimensions() as $rowDim) {
            $height = $rowDim->getRowHeight();
            // Altura personalizada si es > 0 y no es el valor por defecto -1
            if ($height > 0) {
                $customRows[] = [
                    'row' => $rowDim->getRowIndex(),
                    'height' => $height,
                ];
            }
        }

        // 4. Columnas con ancho personalizado
        $customColumns = [];
        foreach ($worksheet->getColumnDimensions() as $colDim) {
            $width = $colDim->getWidth();
            if ($width > 0) {
                $customColumns[] = [
                    'column' => $colDim->getColumnIndex(),
                    'width' => round((float)$width, 3),
                    'auto_size' => (bool)$colDim->getAutoSize(),
                ];
            }
        }

        // 5. Celdas con contenido
        $rawCoordinates = $worksheet->getCoordinates();
        $cellsWithContent = [];

        // Para ordenar de manera natural: fila asc, columna asc
        $parsedCoords = [];
        foreach ($rawCoordinates as $coord) {
            $cell = $worksheet->getCell($coord);
            $val = $cell->getValue();

            // Descartar celdas sin valor o cadenas vacías
            if ($val === null || $val === '') {
                continue;
            }

            $row = $cell->getRow();
            $colString = $cell->getColumn();
            $colIndex = Coordinate::columnIndexFromString($colString);

            $parsedCoords[] = [
                'coord' => $coord,
                'row' => $row,
                'col_index' => $colIndex,
                'cell' => $cell,
            ];
        }

        // Ordenar por fila y luego por columna
        usort($parsedCoords, function ($a, $b) {
            if ($a['row'] === $b['row']) {
                return $a['col_index'] <=> $b['col_index'];
            }
            return $a['row'] <=> $b['row'];
        });

        foreach ($parsedCoords as $item) {
            $coord = $item['coord'];
            $cell = $item['cell'];
            $rawValue = $cell->getValue();

            // Extraer representación string de rawValue de forma segura (e.g. RichText)
            $rawString = $this->stringifyValue($rawValue);

            $isFormula = false;
            $calculatedValue = null;
            $calculationError = null;

            try {
                $isFormula = $cell->isFormula();
                if ($isFormula) {
                    $calc = $cell->getCalculatedValue();
                    $calculatedValue = $this->stringifyValue($calc);
                } else {
                    $calculatedValue = $rawString;
                }
            } catch (\Throwable $e) {
                $calculationError = $e->getMessage();
                $calculatedValue = '(Error de cálculo)';
            }

            $formattedValue = null;
            try {
                $formatted = $cell->getFormattedValue();
                $formattedValue = $this->stringifyValue($formatted);
            } catch (\Throwable) {
                $formattedValue = $calculatedValue;
            }

            $cellsWithContent[] = [
                'coordinate' => $coord,
                'row' => $cell->getRow(),
                'column' => $cell->getColumn(),
                'data_type' => $cell->getDataType(),
                'is_formula' => $isFormula,
                'raw_value' => $rawString,
                'calculated_value' => $calculatedValue,
                'formatted_value' => $formattedValue,
                'calculation_error' => $calculationError,
            ];
        }

        return [
            'name' => $sheetName,
            'index' => $sheetIndex,
            'is_active' => $isActive,
            'dimension' => $dimension,
            'highest_row' => $highestRow,
            'highest_column' => $highestColumn,
            'total_rows_used' => $highestRow,
            'total_columns_used' => $highestColumnIndex,
            'merged_cells' => array_values($mergedCells),
            'drawings' => $drawingsData,
            'custom_rows' => $customRows,
            'custom_columns' => $customColumns,
            'cells' => $cellsWithContent,
        ];
    }

    /**
     * Convierte de manera segura cualquier tipo de dato devuelto por PhpSpreadsheet a string.
     */
    private function stringifyValue(mixed $val): string
    {
        if ($val === null) {
            return '';
        }
        if (is_bool($val)) {
            return $val ? 'TRUE' : 'FALSE';
        }
        if (is_scalar($val)) {
            return (string)$val;
        }
        if ($val instanceof RichText) {
            return $val->getPlainText();
        }
        if (is_object($val) && method_exists($val, '__toString')) {
            return (string)$val;
        }
        if (is_array($val)) {
            return json_encode($val, JSON_UNESCAPED_UNICODE) ?: '[Array]';
        }

        return '[Objeto ' . get_class($val) . ']';
    }

    /**
     * Formatea bytes a una representación legible (KB, MB, etc.).
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int)floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);
        return round($bytes / (1024 ** $i), 2) . ' ' . $units[$i];
    }
}
