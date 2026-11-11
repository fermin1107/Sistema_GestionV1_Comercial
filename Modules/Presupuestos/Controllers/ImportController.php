<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Presupuestos\Services\WinProjectImportService;

/**
 * ImportController
 *
 * Controlador de importación de planillas de cálculo exportadas de WinProject.
 * Maneja la subida, validación, staging, confirmación de reimportación y cancelación.
 */
class ImportController
{
    private WinProjectImportService $importer;
    /** @var array<string, mixed> */
    private array $company;
    private int $maxFileSize;
    /** @var array<string> */
    private array $allowedExtensions;

    public function __construct(?WinProjectImportService $importer = null)
    {
        $config = require dirname(__DIR__, 3) . '/config/app.php';
        $this->company = $config['company'] ?? [];
        $this->maxFileSize = (int)($config['import']['max_file_size'] ?? 26214400); // 25 MB
        $this->allowedExtensions = (array)($config['import']['allowed_extensions'] ?? ['xls', 'xlsx']);

        $this->importer = $importer ?? new WinProjectImportService(null, null, $this->maxFileSize, $this->allowedExtensions);
    }

    public function handle(): void
    {
        Auth::requirePermission('presupuestos.crear');

        $result = null;
        $error = null;

        // 1. Manejar cancelación de staging
        if (isset($_GET['cancel_token']) && is_string($_GET['cancel_token'])) {
            $this->importer->cancelStaged($_GET['cancel_token']);
            redirect('/presupuestos');
        }

        // 2. Procesar formulario por método POST
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Csrf::validateRequest();
            $action = (string)($_POST['action'] ?? '');

            if ($action === 'upload') {
                if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
                    $error = 'No se recibió ningún archivo para procesar.';
                } else {
                    $validation = $this->importer->validateUpload($_FILES['archivo']);
                    if (!$validation['valid']) {
                        $error = $validation['error'];
                    } else {
                        try {
                            $staged = $this->importer->stageFile(
                                (string)$_FILES['archivo']['tmp_name'],
                                (string)$validation['sanitized_name'],
                                (string)$validation['extension']
                            );

                            $processResult = $this->importer->processFile(
                                $staged['staged_path'],
                                (string)$validation['sanitized_name'],
                                $staged['token'],
                                false // no forzar sobrescritura en primera instancia
                            );

                            if (($processResult['status'] ?? '') === 'error') {
                                $error = (string)$processResult['message'];
                                $this->importer->cancelStaged($staged['token']);
                            } else {
                                $result = $processResult;
                            }
                        } catch (\Throwable $e) {
                            $error = 'Ocurrió un error al preparar el archivo para su análisis.';
                        }
                    }
                }
            } elseif ($action === 'confirm_reimport') {
                $token = (string)($_POST['token'] ?? '');
                $stagedInfo = $this->importer->getStagedFileByToken($token);

                if ($stagedInfo === null) {
                    $error = 'La sesión de importación expiró o el archivo temporal ya no está disponible. Por favor vuelva a seleccionarlo.';
                } else {
                    try {
                        $processResult = $this->importer->processFile(
                            $stagedInfo['staged_path'],
                            $stagedInfo['original_name'],
                            $token,
                            true // forzar reimportación resguardando copia previa
                        );

                        if (($processResult['status'] ?? '') === 'error') {
                            $error = (string)$processResult['message'];
                            $this->importer->cancelStaged($token);
                        } else {
                            $result = $processResult;
                        }
                    } catch (\Throwable $e) {
                        $error = 'No fue posible completar la reimportación del archivo.';
                        $this->importer->cancelStaged($token);
                    }
                }
            }
        }

        // 3. Parámetros del layout maestro y vista
        $company = $this->company;
        $maxFileSize = $this->maxFileSize;
        $allowedExtensions = $this->allowedExtensions;
        $pageTitle = 'Importar Presupuesto &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'presupuestos';

        // 4. Renderizar vista dentro del layout maestro
        ob_start();
        require dirname(__DIR__) . '/Views/importar.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }
}
