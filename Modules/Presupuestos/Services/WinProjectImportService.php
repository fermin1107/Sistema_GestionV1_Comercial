<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Services;

use App\Modules\Clientes\Services\ClienteService;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Integrations\WinProject\WinProjectImageExtractor;
use App\Modules\Presupuestos\Integrations\WinProject\WinProjectParser;
use App\Modules\Presupuestos\Integrations\WinProject\WinProjectReader;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

/**
 * WinProjectImportService
 *
 * Orquestador desacoplado de importación para el usuario final.
 * Reutiliza íntegramente la infraestructura existente:
 * - WinProjectReader (análisis y lectura de planillas)
 * - WinProjectParser (interpretación semántica al modelo de dominio)
 * - WinProjectImageExtractor (extracción física de planos, esquemas y logos)
 * - PresupuestoRepositoryInterface (persistencia desacoplada)
 *
 * Aplica validaciones de seguridad, control de duplicados, trazabilidad
 * y respaldo de versiones previas ante reimportaciones.
 */
class WinProjectImportService
{
    private PresupuestoRepositoryInterface $repo;
    private string $storageOriginales;
    private string $storageProcesados;
    private string $storageTemp;
    private int $maxFileSize;
    /** @var array<string> */
    private array $allowedExtensions;
    private bool $generarArchivosDiagnostico;

    public function __construct(
        ?string $storageOriginales = null,
        ?string $storageProcesados = null,
        int $maxFileSize = 26214400, // 25 MB
        array $allowedExtensions = ['xls', 'xlsx'],
        ?PresupuestoRepositoryInterface $repo = null,
        bool $generarArchivosDiagnostico = false
    ) {
        $this->storageOriginales = $storageOriginales ?? storage_path('originales');
        $this->storageProcesados = $storageProcesados ?? storage_path('procesados');
        $this->storageTemp = $this->storageOriginales . DIRECTORY_SEPARATOR . 'temp';
        $this->maxFileSize = $maxFileSize;
        $this->allowedExtensions = array_map('strtolower', $allowedExtensions);
        $this->repo = $repo ?? new MySqlPresupuestoRepository();
        $this->generarArchivosDiagnostico = $generarArchivosDiagnostico;

        $this->ensureDirectories();
    }

    public function setGenerarArchivosDiagnostico(bool $generar): void
    {
        $this->generarArchivosDiagnostico = $generar;
    }

    public function getGenerarArchivosDiagnostico(): bool
    {
        return $this->generarArchivosDiagnostico;
    }

    public function getRepository(): PresupuestoRepositoryInterface
    {
        return $this->repo;
    }

    public function setRepository(PresupuestoRepositoryInterface $repo): void
    {
        $this->repo = $repo;
    }

    /**
     * Valida el archivo subido mediante el array $_FILES.
     *
     * @param array<string, mixed> $fileInfo Elemento de $_FILES
     * @return array{valid: bool, error: ?string, sanitized_name: ?string, extension: ?string}
     */
    public function validateUpload(array $fileInfo): array
    {
        // 1. Validar error nativo de PHP
        $error = $fileInfo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            $msg = match ($error) {
                UPLOAD_ERR_NO_FILE => 'Por favor seleccione una planilla Excel para importar.',
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño máximo permitido por el servidor.',
                UPLOAD_ERR_PARTIAL => 'La carga del archivo se interrumpió. Por favor intente nuevamente.',
                default => 'Ocurrió un error al subir el archivo al servidor.',
            };
            return ['valid' => false, 'error' => $msg, 'sanitized_name' => null, 'extension' => null];
        }

        // 2. Validar nombre y extensión
        $originalName = (string)($fileInfo['name'] ?? '');
        if ($originalName === '') {
            return ['valid' => false, 'error' => 'Nombre de archivo no válido.', 'sanitized_name' => null, 'extension' => null];
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedExtensions, true)) {
            return [
                'valid' => false,
                'error' => 'Formato de archivo no permitido. Solo se admiten planillas generadas en formatos .xls o .xlsx.',
                'sanitized_name' => null,
                'extension' => null,
            ];
        }

        // 3. Validar tamaño
        $size = (int)($fileInfo['size'] ?? 0);
        if ($size <= 0) {
            return ['valid' => false, 'error' => 'El archivo seleccionado está vacío.', 'sanitized_name' => null, 'extension' => null];
        }
        if ($size > $this->maxFileSize) {
            $maxMb = round($this->maxFileSize / (1024 * 1024));
            return [
                'valid' => false,
                'error' => "El archivo supera el tamaño máximo permitido de {$maxMb} MB.",
                'sanitized_name' => null,
                'extension' => null,
            ];
        }

        // 4. Sanear nombre de archivo
        $sanitized = preg_replace('/[^\w\-\. ]+/u', '_', pathinfo($originalName, PATHINFO_FILENAME));
        $sanitized = trim((string)$sanitized, '._ ');
        if ($sanitized === '') {
            $sanitized = 'presupuesto_winproject_' . date('Ymd_His');
        }
        $finalFilename = $sanitized . '.' . $extension;

        return [
            'valid' => true,
            'error' => null,
            'sanitized_name' => $finalFilename,
            'extension' => $extension,
        ];
    }

    /**
     * Mueve el archivo subido a la zona de aislamiento temporal (fuera del webroot).
     *
     * @param string $sourcePath Ruta temporal de origen (tmp_name)
     * @param string $sanitizedName Nombre original saneado
     * @param string $extension Extensión del archivo
     * @return array{token: string, staged_path: string}
     */
    public function stageFile(string $sourcePath, string $sanitizedName, string $extension): array
    {
        $this->cleanupOldTempFiles();

        $token = bin2hex(random_bytes(16));
        $stagedPath = $this->storageTemp . DIRECTORY_SEPARATOR . 'tmp_' . $token . '.' . $extension;

        // Si es subida por HTTP move_uploaded_file, de lo contrario copy (útil para tests)
        if (is_uploaded_file($sourcePath)) {
            if (!move_uploaded_file($sourcePath, $stagedPath)) {
                throw new \RuntimeException('No se pudo resguardar temporalmente el archivo subido.');
            }
        } else {
            if (!copy($sourcePath, $stagedPath)) {
                throw new \RuntimeException('No se pudo copiar el archivo a la zona de resguardo temporal.');
            }
        }

        // Guardar metadatos del staging
        $metaPath = $this->storageTemp . DIRECTORY_SEPARATOR . 'tmp_' . $token . '.meta.json';
        file_put_contents($metaPath, json_encode([
            'token' => $token,
            'original_name' => $sanitizedName,
            'extension' => $extension,
            'created_at' => time(),
        ]));

        return [
            'token' => $token,
            'staged_path' => $stagedPath,
        ];
    }

    /**
     * Recupera la ruta de un archivo temporal previamente resguardado mediante su token.
     *
     * @return array{staged_path: string, original_name: string, extension: string}|null
     */
    public function getStagedFileByToken(string $token): ?array
    {
        $cleanToken = preg_replace('/[^a-zA-Z0-9]/', '', $token);
        if ($cleanToken === '') {
            return null;
        }

        $metaPath = $this->storageTemp . DIRECTORY_SEPARATOR . 'tmp_' . $cleanToken . '.meta.json';
        if (!file_exists($metaPath)) {
            return null;
        }

        $meta = json_decode((string)file_get_contents($metaPath), true);
        if (!is_array($meta)) {
            return null;
        }

        $ext = (string)($meta['extension'] ?? 'xls');
        $stagedPath = $this->storageTemp . DIRECTORY_SEPARATOR . 'tmp_' . $cleanToken . '.' . $ext;
        if (!file_exists($stagedPath)) {
            return null;
        }

        return [
            'staged_path' => $stagedPath,
            'original_name' => (string)($meta['original_name'] ?? 'presupuesto.' . $ext),
            'extension' => $ext,
        ];
    }

    /**
     * Elimina el archivo resguardado temporalmente.
     */
    public function cancelStaged(string $token): void
    {
        $cleanToken = preg_replace('/[^a-zA-Z0-9]/', '', $token);
        if ($cleanToken === '') {
            return;
        }

        $files = glob($this->storageTemp . DIRECTORY_SEPARATOR . 'tmp_' . $cleanToken . '.*') ?: [];
        foreach ($files as $f) {
            @unlink($f);
        }
    }

    /**
     * Ejecuta el análisis y parseo sobre el archivo indicado,
     * detectando duplicados o completando la persistencia.
     *
     * @param string $filePath Ruta física al archivo Excel a procesar
     * @param string $originalFilename Nombre que tendrá el archivo original al archivarse
     * @param string $token Token temporal de sesión/staging
     * @param bool $forceReimport Si es true, sobrescribe el presupuesto existente resguardando copia previa
     * @return array<string, mixed>
     */
    public function processFile(string $filePath, string $originalFilename, string $token, bool $forceReimport = false): array
    {
        // 1. Ejecutar WinProjectReader existente
        $reader = new WinProjectReader($this->storageOriginales);
        $diagnostic = $reader->analyze($filePath);

        if (empty($diagnostic['success'])) {
            $errorType = $diagnostic['error_type'] ?? '';
            $friendlyMsg = match ($errorType) {
                'IDENTIFY_ERROR' => 'El formato del archivo no corresponde a una planilla Excel válida o está dañado.',
                'LOAD_ERROR' => 'No fue posible abrir el archivo. Compruebe que no esté protegido por contraseña ni dañado.',
                'FILE_MISSING', 'FILE_NOT_FOUND' => 'El archivo seleccionado no se encuentra disponible.',
                default => 'No se pudo leer la estructura del archivo Excel subido.',
            };
            return [
                'status' => 'error',
                'message' => $friendlyMsg,
                'detail' => $diagnostic['message'] ?? null,
            ];
        }

        // 2. Ejecutar WinProjectParser existente
        $parser = new WinProjectParser(0.21);
        try {
            $presupuesto = $parser->parse($diagnostic);
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'El archivo no corresponde a un presupuesto WinProject válido o su estructura no pudo ser reconocida.',
                'detail' => $e->getMessage(),
            ];
        }

        // 3. Validar presencia del número de presupuesto en WinProject
        $winprojectNumero = trim((string)$presupuesto->numero);
        if ($winprojectNumero === '') {
            return [
                'status' => 'error',
                'message' => 'No se pudo detectar el número de presupuesto en la planilla Excel. Verifique que contenga el encabezado oficial de WinProject.',
                'detail' => 'Número no encontrado en celdas de cabecera.',
            ];
        }

        // 4. Buscar si ya existe por legacy_source + legacy_id (ej. winproject / 335)
        $existente = $this->repo->findByLegacy('winproject', $winprojectNumero);
        if ($existente === null) {
            // Retrocompatibilidad con importaciones previas guardadas con getById
            $candidato = $this->repo->getById($winprojectNumero);
            if ($candidato !== null && $candidato->origen === 'winproject') {
                $existente = $candidato;
            }
        }

        if ($existente !== null) {
            // Si ya existe, mantener el mismo número oficial Murano ya asignado
            $numeroOficial = (string)$existente->numero;
        } else {
            // Si es nuevo, generar el siguiente correlativo oficial Murano
            $numeroOficial = $this->repo->generarSiguienteNumero();
        }

        $presupuesto->numero = $numeroOficial;
        $presupuesto->legacySource = 'winproject';
        $presupuesto->legacyId = $winprojectNumero;
        $presupuesto->origen = 'winproject';

        if ($existente !== null && !$forceReimport) {
            return [
                'status' => 'duplicate',
                'numero' => $numeroOficial,
                'legacy_id' => $winprojectNumero,
                'presupuesto_nuevo' => $presupuesto,
                'presupuesto_existente' => $existente,
                'token' => $token,
                'filename' => $originalFilename,
            ];
        }

        // 5. Proceder a la importación definitiva
        // Si es reimportación y ya existía, resguardar copia de seguridad previa para trazabilidad
        if ($existente !== null && $forceReimport) {
            $this->backupExistingBudget($numeroOficial);
        }

        // A. Guardar original de forma segura en storage/originales
        $finalOriginalPath = $this->storageOriginales . DIRECTORY_SEPARATOR . $originalFilename;
        // Si ya existía un original con ese nombre, asegurar que el archivo físico se guarde
        @copy($filePath, $finalOriginalPath);

        // B. Extraer imágenes y planos mediante WinProjectImageExtractor existente
        $extractionWarnings = [];
        try {
            $imageExtractor = new WinProjectImageExtractor($this->storageProcesados);
            $extResult = $imageExtractor->extractFromSpreadsheet($finalOriginalPath, $presupuesto);
            if (!empty($extResult['warnings'])) {
                $extractionWarnings = $extResult['warnings'];
            }
        } catch (\Throwable $imgEx) {
            $extractionWarnings[] = "Aviso en extracción de planos/imágenes: " . $imgEx->getMessage();
        }

        // C. Configurar estado y metadatos iniciales
        $presupuesto->estado = 'borrador';
        $presupuesto->origen = 'winproject';
        $presupuesto->fechaAlta = null; // Queda en borrador hasta su confirmación por el usuario

        // Sincronizar cliente de la planilla con el módulo Clientes
        $nombreCliente = trim((string)($presupuesto->cliente['nombre'] ?? ''));
        if ($nombreCliente !== '') {
            try {
                $clienteService = new ClienteService();
                $clienteObj = $clienteService->asegurarCliente([
                    'nombre_razon_social' => $nombreCliente,
                ]);
                if ($clienteObj !== null) {
                    $presupuesto->asignarCliente($clienteObj->id, $clienteObj->nombreRazonSocial);
                }
            } catch (\Throwable $e) {
                // No abortar la importación del presupuesto ante inconsistencias en cliente
            }
        }

        // D. Persistir presupuesto en el repositorio runtime
        $saved = $this->repo->save($presupuesto);
        if (!$saved) {
            return [
                'status' => 'error',
                'message' => 'No se pudo guardar la información del presupuesto en el almacenamiento del sistema.',
                'detail' => 'Error de escritura en repositorio.',
            ];
        }

        // E. Opcional: Snapshot y diagnóstico técnico solo si se solicita explícitamente (no como persistencia canónica)
        if ($this->generarArchivosDiagnostico) {
            $cleanId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $numeroOficial);
            $importedSnapshotPath = $this->storageProcesados . DIRECTORY_SEPARATOR . 'presupuesto_' . $cleanId . '_importado.json';
            $jsonSnapshot = json_encode($presupuesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($jsonSnapshot !== false) {
                @file_put_contents($importedSnapshotPath, $jsonSnapshot);
            }
            $this->saveDiagnosticSnapshot($cleanId, $diagnostic);
        }

        // F. Limpiar archivo temporal de staging
        $this->cancelStaged($token);

        return [
            'status' => 'success',
            'numero' => $numeroOficial,
            'legacy_id' => $winprojectNumero,
            'presupuesto' => $presupuesto,
            'warnings' => $extractionWarnings,
            'was_reimport' => ($existente !== null),
        ];
    }

    /**
     * Resguarda una copia de seguridad timestamped del presupuesto actual antes de sobrescribirlo.
     */
    private function backupExistingBudget(string $numero): void
    {
        $cleanId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $numero);
        $currentPath = $this->storageProcesados . DIRECTORY_SEPARATOR . 'presupuesto_' . $cleanId . '.json';
        if (!file_exists($currentPath)) {
            return;
        }

        $folder = $this->storageProcesados . DIRECTORY_SEPARATOR . $cleanId;
        if (!is_dir($folder)) {
            @mkdir($folder, 0777, true);
        }

        $timestamp = date('Ymd_His');
        $backupPath = $folder . DIRECTORY_SEPARATOR . "backup_pre_reimport_{$timestamp}.json";
        @copy($currentPath, $backupPath);
    }

    /**
     * Guarda el archivo JSON de diagnóstico técnico para mantener trazabilidad histórica.
     *
     * @param array<string, mixed> $diagnostic
     */
    private function saveDiagnosticSnapshot(string $cleanId, array $diagnostic): void
    {
        $exportPath = $this->storageProcesados . DIRECTORY_SEPARATOR . 'diagnostico_' . $cleanId . '.json';
        $activeSheetName = $diagnostic['summary']['active_sheet'] ?? '';
        $activeSheetData = null;

        if (!empty($diagnostic['sheets'])) {
            foreach ($diagnostic['sheets'] as $sheet) {
                if (($sheet['name'] ?? '') === $activeSheetName) {
                    $activeSheetData = $sheet;
                    break;
                }
            }
            if ($activeSheetData === null) {
                $activeSheetData = $diagnostic['sheets'][0];
            }
        }

        $celdas = [];
        if ($activeSheetData && !empty($activeSheetData['cells'])) {
            foreach ($activeSheetData['cells'] as $cell) {
                $celdas[] = [
                    'coordenada' => $cell['coordinate'],
                    'valor_raw' => $cell['raw_value'],
                    'valor_formateado' => $cell['formatted_value'],
                ];
            }
        }

        $drawings = [];
        if ($activeSheetData && !empty($activeSheetData['drawings'])) {
            foreach ($activeSheetData['drawings'] as $drawing) {
                $drawings[] = [
                    'coordenada' => $drawing['coordinates'] ?? 'N/D',
                    'ancho' => $drawing['width'] ?? null,
                    'alto' => $drawing['height'] ?? null,
                ];
            }
        }

        $exportData = [
            'metadatos_archivo' => [
                'nombre' => $diagnostic['file']['name'] ?? '',
                'ruta' => $diagnostic['file']['path'] ?? '',
                'tamano_bytes' => $diagnostic['file']['size'] ?? 0,
                'tamano_formateado' => $diagnostic['file']['size_formatted'] ?? '',
                'tipo' => $diagnostic['file']['type'] ?? '',
                'fecha_modificacion' => $diagnostic['file']['modified_at'] ?? '',
            ],
            'hoja_activa' => $activeSheetName,
            'celdas' => $celdas,
            'drawings' => $drawings,
        ];

        $jsonOutput = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonOutput !== false) {
            @file_put_contents($exportPath, $jsonOutput);
        }
    }

    /**
     * Limpia archivos huérfanos en la carpeta temporal con más de 1 hora de antigüedad.
     */
    private function cleanupOldTempFiles(int $maxAge = 3600): void
    {
        if (!is_dir($this->storageTemp)) {
            return;
        }

        $now = time();
        $files = scandir($this->storageTemp) ?: [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitignore' || $file === '.htaccess') {
                continue;
            }
            $fullPath = $this->storageTemp . DIRECTORY_SEPARATOR . $file;
            if (is_file($fullPath) && ($now - (filemtime($fullPath) ?: $now)) > $maxAge) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Asegura la existencia de directorios de almacenamiento y protección básica.
     */
    private function ensureDirectories(): void
    {
        if (!is_dir($this->storageOriginales)) {
            @mkdir($this->storageOriginales, 0777, true);
        }
        if (!is_dir($this->storageTemp)) {
            @mkdir($this->storageTemp, 0777, true);
        }
        if (!is_dir($this->storageProcesados)) {
            @mkdir($this->storageProcesados, 0777, true);
        }

        // Crear archivo de protección en la carpeta temporal si no existe
        $htaccessTemp = $this->storageTemp . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccessTemp)) {
            @file_put_contents($htaccessTemp, "Deny from all\n");
        }
    }
}
