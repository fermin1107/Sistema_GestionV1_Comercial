<?php

declare(strict_types=1);

namespace App\Modules\Actualizaciones\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database\DatabaseBackupService;
use App\Core\Database\DatabaseRestoreService;
use App\Core\Database\MigrationRunner;
use App\Core\Security\Csrf;
use Throwable;

/**
 * ActualizacionesController
 *
 * Controlador del módulo independiente Actualizaciones.
 * Gestiona el ciclo de vida de esquema, creación y restauración de respaldos SQL,
 * descargas protegidas y logs de auditoría.
 *
 * Requiere estrictamente rol 'admin'.
 */
class ActualizacionesController
{
    private MigrationRunner $runner;
    private DatabaseBackupService $backupService;
    private DatabaseRestoreService $restoreService;

    public function __construct(
        ?MigrationRunner $runner = null,
        ?DatabaseBackupService $backupService = null,
        ?DatabaseRestoreService $restoreService = null
    ) {
        $this->runner = $runner ?? new MigrationRunner();
        $this->backupService = $backupService ?? new DatabaseBackupService();
        $this->restoreService = $restoreService ?? new DatabaseRestoreService(null, null, $this->backupService);
    }

    /**
     * GET /actualizaciones
     */
    public function index(): void
    {
        Auth::requireRole('admin');

        $appConfig = file_exists(dirname(__DIR__, 3) . '/config/app.php')
            ? (require dirname(__DIR__, 3) . '/config/app.php')
            : [];
        $appVersion = (string)($appConfig['app']['version'] ?? '1.0.0');

        $databaseName = '';
        try {
            $databaseName = (string)\App\Core\Database\Connection::getPdo()->query('SELECT DATABASE()')->fetchColumn();
        } catch (Throwable) {
            $databaseName = (string)($appConfig['database']['name'] ?? 'sistema_gestion_v1');
        }

        $statusList = [];
        $appliedList = [];
        $pendingList = [];
        $pendingCount = 0;
        $integrityError = null;

        try {
            $statusList = $this->runner->status();
            $migrationsPath = dirname(__DIR__, 3) . '/database/migrations';

            foreach ($statusList as $item) {
                if ($item['status'] === 'Aplicada') {
                    $appliedList[] = $item;
                } else {
                    $filePath = $migrationsPath . '/' . $item['name'] . '.php';
                    $item['metadata'] = \App\Core\Database\MigrationMetadataReader::read($filePath, (string)$item['name']);
                    $pendingList[] = $item;
                    $pendingCount++;
                }

                if ($item['integrity'] !== 'OK' && $integrityError === null) {
                    $integrityError = "Se detectó divergencia en la migración {$item['name']} ({$item['integrity']}).";
                }
            }
        } catch (Throwable) {
            $integrityError = "Error al consultar estado de migraciones.";
        }

        // Última migración aplicada
        $lastApplied = !empty($appliedList) ? end($appliedList) : null;

        $backups = [];
        try {
            $backups = $this->backupService->listBackups();
        } catch (Throwable) {
            // No bloquear la vista si falla lectura de disco
        }

        // Último respaldo generado
        $latestBackup = !empty($backups) ? $backups[0] : null;

        $logs = [];
        try {
            $logs = $this->restoreService->getLogEntries(8);
        } catch (Throwable) {
            // Ignorar lectura de log
        }

        $mensajeExito = $_SESSION['flash_update_success'] ?? null;
        $mensajeError = $_SESSION['flash_update_error'] ?? null;
        unset($_SESSION['flash_update_success'], $_SESSION['flash_update_error']);

        $this->renderView('index', [
            'appVersion'     => $appVersion,
            'databaseName'   => $databaseName,
            'statusList'     => $statusList,
            'appliedCount'   => count($appliedList),
            'totalCount'     => count($statusList),
            'pendingCount'   => $pendingCount,
            'pendingList'    => $pendingList,
            'lastApplied'    => $lastApplied,
            'latestBackup'   => $latestBackup,
            'integrityError' => $integrityError,
            'backups'        => $backups,
            'logs'           => $logs,
            'mensajeExito'   => $mensajeExito,
            'mensajeError'   => $mensajeError,
        ], 'Actualizaciones y Respaldos &bull; ' . company('nombre_comercial', 'Sistema'));
    }

    /**
     * POST /actualizaciones/ejecutar
     */
    public function ejecutar(): void
    {
        $logFile = dirname(__DIR__, 3) . '/storage/logs/actualizaciones.log';
        $logStep = static function (string $step) use ($logFile): void {
            try {
                $dir = dirname($logFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $user = $_SESSION['user_username'] ?? ($_SESSION['user']['usuario'] ?? 'admin');
                $line = sprintf("[%s] IP: %s | User: %s | %s%s", date('Y-m-d H:i:s'), $ip, $user, $step, PHP_EOL);
                @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
            } catch (Throwable) {
                // Silenciar fallo de log
            }
        };

        $logStep('POST recibido en /actualizaciones/ejecutar');

        Csrf::validateRequest();
        $logStep('CSRF validado exitosamente');

        Auth::requireRole('admin');
        $logStep('Auth admin verificado');

        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        try {
            // 1. Verificación previa de integridad criptográfica
            $this->runner->validateIntegrity();
            $logStep('validateIntegrity OK');

            // 2. Respaldo previo garantizado (si falla, aborta antes de migrar)
            $logStep('backup iniciado');
            $backupPath = $this->backupService->createBackup();
            $backupName = basename($backupPath);
            $logStep("backup completado: {$backupName}");

            // 3. Ejecución de migraciones pendientes y registro en schema_migrations
            $logStep('migrate iniciado');
            $migradas = $this->runner->migrate();
            $count = count($migradas);
            $logStep("migrate completado: {$count} migración(es) aplicadas");

            if ($count === 0) {
                $_SESSION['flash_update_success'] = "La base de datos ya se encontraba al día. Se generó respaldo de seguridad preventivo ({$backupName}).";
            } else {
                $_SESSION['flash_update_success'] = "¡Actualización completada exitosamente! Se aplicaron {$count} migración(es) tras crear el respaldo de seguridad ({$backupName}).";
            }

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'  => true,
                    'message'  => $_SESSION['flash_update_success'],
                    'backup'   => $backupName,
                    'migradas' => $migradas,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        } catch (Throwable $e) {
            $logStep("ERROR: " . $e->getMessage());
            $_SESSION['flash_update_error'] = "Error al ejecutar actualización: " . $e->getMessage();

            if ($this->esperaRespuestaJson()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => $_SESSION['flash_update_error'],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        }
    }

    /**
     * POST /actualizaciones/backup
     */
    public function backup(): void
    {
        Csrf::validateRequest();
        Auth::requireRole('admin');

        try {
            $backupPath = $this->backupService->createBackup();
            $backupName = basename($backupPath);

            $_SESSION['flash_update_success'] = "Respaldo SQL creado con éxito: {$backupName}";

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => $_SESSION['flash_update_success'],
                    'backup'  => $backupName,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        } catch (Throwable $e) {
            $_SESSION['flash_update_error'] = "Error al crear respaldo: " . $e->getMessage();

            if ($this->esperaRespuestaJson()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => $_SESSION['flash_update_error'],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        }
    }

    /**
     * POST /actualizaciones/restaurar
     *
     * Restauración de emergencia con confirmación obligatoria ('RESTAURAR')
     * y backup preventivo previo forzado.
     */
    public function restaurar(): void
    {
        Csrf::validateRequest();
        Auth::requireRole('admin');

        $backup = trim((string)($_POST['backup'] ?? ''));
        $confirmacion = trim((string)($_POST['confirmacion'] ?? ''));

        // 1. Confirmación de seguridad estricta
        if ($confirmacion !== 'RESTAURAR') {
            $msg = "Operación cancelada: Debe escribir exactamente la palabra 'RESTAURAR' para autorizar el procedimiento.";
            $_SESSION['flash_update_error'] = $msg;

            if ($this->esperaRespuestaJson()) {
                http_response_code(400);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
            return;
        }

        try {
            $adminUser = Auth::username() ?? 'admin';
            $res = $this->restoreService->restore($backup, $adminUser);

            $msg = sprintf(
                "¡Restauración completada con éxito! La base de datos fue restablecida a partir de '%s'. Respaldo de emergencia previo resguardado: '%s' (Duración: %.2fs).",
                $res['restored_file'],
                $res['emergency_backup'],
                $res['duration_seconds']
            );
            $_SESSION['flash_update_success'] = $msg;

            if ($this->esperaRespuestaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'          => true,
                    'message'          => $msg,
                    'restored_file'    => $res['restored_file'],
                    'emergency_backup' => $res['emergency_backup'],
                    'duration'         => $res['duration_seconds'],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        } catch (Throwable $e) {
            $msg = "Error crítico durante la restauración: " . $e->getMessage();
            $_SESSION['flash_update_error'] = $msg;

            if ($this->esperaRespuestaJson()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/actualizaciones');
        }
    }

    /**
     * GET /actualizaciones/backups/descargar?file=...
     *
     * Servir descarga de respaldo SQL protegido sin exponer storage/backups/ directamente.
     */
    public function descargar(): void
    {
        Auth::requireRole('admin');

        $filename = trim((string)($_GET['file'] ?? ''));

        try {
            $safePath = $this->restoreService->validateBackupFilename($filename);
            $cleanName = basename($safePath);

            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $cleanName . '"');
            header('Content-Length: ' . (string)filesize($safePath));
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            readfile($safePath);
            exit;
        } catch (Throwable $e) {
            $_SESSION['flash_update_error'] = "No se pudo descargar el archivo: " . $e->getMessage();
            redirect('/actualizaciones');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(string $view, array $data = [], string $pageTitle = 'Actualizaciones'): void
    {
        extract($data);
        $company = company();
        $activeNav = 'actualizaciones';

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $view . '.php';
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    private function esperaRespuestaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json') ||
               str_contains($contentType, 'application/json') ||
               strtolower($xReq) === 'xmlhttprequest';
    }
}
