<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Database\Connection;
use App\Core\Database\MigrationRunner;
use App\Core\Security\Csrf;
use App\Modules\Usuarios\Domain\Usuario;
use App\Modules\Usuarios\Services\UsuarioService;
use PDO;
use RuntimeException;
use Throwable;

/**
 * InstallController
 *
 * Controlador minimalista para la instalación inicial de MuranoV2 desde la Web sin SSH.
 * Reutiliza estrictamente el MigrationRunner existente, UsuarioService y Connection::getPdo().
 */
class InstallController
{
    /**
     * Comprueba si la aplicación ya se encuentra completamente instalada y operativa.
     *
     * Reglas de integridad:
     * 1. Una instalación existente debe continuar funcionando aunque tenga actualizaciones (migraciones) pendientes.
     * 2. Si falla MySQL, no debe silenciarse como "no instalado" ni habilitar reinstalación; debe lanzar
     *    la excepción para que el Front Controller muestre el error de conexión.
     * 3. El instalador permanece permanentemente bloqueado cuando existan datos de una instalación previa.
     */
    public static function isInstalled(): bool
    {
        // 0. Si existe el cerrojo persistente en disco para la base de datos configurada, está instalada
        if (self::hasDiskLock()) {
            return true;
        }

        // Si MySQL no responde o las credenciales fallan, Connection::getPdo() lanza RuntimeException.
        // NO capturamos ni silenciamos errores de conexión como false para evitar que una caída de MySQL
        // habilite el asistente de instalación o redirija erróneamente.
        $pdo = Connection::getPdo();

        // 1. Señal persistente en base de datos (empresas.condiciones_comerciales_default_json)
        if (self::hasCompletionSignal($pdo)) {
            return true;
        }

        // 2. Reconocimiento de datos existentes: si la tabla usuarios ya cuenta con usuarios registrados,
        // la instalación se considera completada y permanece permanentemente bloqueada.
        try {
            $stmtUsr = $pdo->query("SHOW TABLES LIKE 'usuarios'");
            if ($stmtUsr && $stmtUsr->fetch()) {
                $userCount = (int)$pdo->query("SELECT COUNT(*) FROM `usuarios`")->fetchColumn();
                if ($userCount > 0) {
                    return true;
                }
            }
        } catch (Throwable) {}

        // 3. Reconocimiento de empresa y roles existentes en la base
        try {
            $stmtEmp = $pdo->query("SHOW TABLES LIKE 'empresas'");
            if ($stmtEmp && $stmtEmp->fetch()) {
                $empCount = (int)$pdo->query("SELECT COUNT(*) FROM `empresas`")->fetchColumn();
                if ($empCount > 0) {
                    $stmtRoles = $pdo->query("SHOW TABLES LIKE 'roles'");
                    if ($stmtRoles && $stmtRoles->fetch()) {
                        $adminRolCount = (int)$pdo->query("SELECT COUNT(*) FROM `roles` WHERE `codigo` = 'admin'")->fetchColumn();
                        if ($adminRolCount > 0) {
                            return true;
                        }
                    }
                }
            }
        } catch (Throwable) {}

        // 4. Si la tabla técnica de migraciones no existe o no tiene migraciones aplicadas,
        // la base de datos está completamente virgen / no instalada.
        try {
            $stmtMig = $pdo->query("SHOW TABLES LIKE 'schema_migrations'");
            if (!$stmtMig || !$stmtMig->fetch()) {
                return false;
            }
            $migCount = (int)$pdo->query("SELECT COUNT(*) FROM `schema_migrations`")->fetchColumn();
            if ($migCount <= 0) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        // Si existen tablas estructurales pero no hay usuarios ni empresa, la instalación
        // fue interrumpida antes de crear el primer administrador.
        return false;
    }

    /**
     * Comprueba si existe el cerrojo en disco storage/installed.lock para la base de datos actual.
     */
    public static function hasDiskLock(): bool
    {
        try {
            $lockFile = dirname(__DIR__, 2) . '/storage/installed.lock';
            if (file_exists($lockFile)) {
                $lockContent = @file_get_contents($lockFile);
                if ($lockContent !== false) {
                    $lockData = json_decode($lockContent, true);
                    if (is_array($lockData) && !empty($lockData['instalacion_completada'])) {
                        // Si el archivo lock asocia una base de datos específica, verificar con la base configurada
                        if (!empty($lockData['database'])) {
                            try {
                                $config = Connection::loadConfig();
                                $configuredDb = (string)($config['database'] ?? '');
                                if ($configuredDb !== '' && $configuredDb !== $lockData['database']) {
                                    return false;
                                }
                            } catch (Throwable) {}
                        }
                        return true;
                    }
                }
            }
        } catch (Throwable) {}

        return false;
    }

    /**
     * GET /instalar
     */
    public function index(): void
    {
        if (self::isInstalled()) {
            $this->renderAlreadyInstalled();
            return;
        }

        $configuredKey = $this->getConfiguredInstallKey();
        if ($configuredKey === '') {
            $this->renderView([
                'status' => 'key_missing',
                'error'  => null,
            ]);
            return;
        }

        $this->renderView([
            'status' => 'ready',
            'error'  => null,
        ]);
    }

    /**
     * POST /instalar
     */
    public function install(): void
    {
        if (self::isInstalled()) {
            http_response_code(403);
            $this->renderAlreadyInstalled();
            return;
        }

        // 1. Validación CSRF
        Csrf::validateRequest();

        // 2. Verificación de la clave de instalación privada
        $configuredKey = $this->getConfiguredInstallKey();
        if ($configuredKey === '') {
            $this->renderView([
                'status' => 'key_missing',
                'error'  => 'No se ha configurado la clave de instalación INSTALL_KEY en config/database_local.php.',
            ]);
            return;
        }

        $inputKey = trim((string)($_POST['install_key'] ?? ''));
        if (!hash_equals($configuredKey, $inputKey)) {
            $this->renderView([
                'status' => 'ready',
                'error'  => 'La clave de instalación privada ingresada no es válida.',
                'old'    => $_POST,
            ]);
            return;
        }

        // 3. Validación de campos obligatorios
        $nombreEmpresa = trim((string)($_POST['nombre_empresa'] ?? ''));
        $adminUsuario  = strtolower(trim((string)($_POST['admin_usuario'] ?? 'admin')));
        $adminNombre   = trim((string)($_POST['admin_nombre'] ?? 'Administrador'));
        $adminPassword = (string)($_POST['admin_password'] ?? '');
        $adminConfirm  = (string)($_POST['admin_password_confirm'] ?? '');

        if ($nombreEmpresa === '') {
            $this->renderView([
                'status' => 'ready',
                'error'  => 'El nombre de la empresa o taller es obligatorio.',
                'old'    => $_POST,
            ]);
            return;
        }

        if ($adminUsuario === '') {
            $this->renderView([
                'status' => 'ready',
                'error'  => 'El nombre de usuario administrador es obligatorio.',
                'old'    => $_POST,
            ]);
            return;
        }

        if (mb_strlen($adminPassword) < 8) {
            $this->renderView([
                'status' => 'ready',
                'error'  => 'La contraseña del administrador debe tener al menos 8 caracteres.',
                'old'    => $_POST,
            ]);
            return;
        }

        if ($adminPassword !== $adminConfirm) {
            $this->renderView([
                'status' => 'ready',
                'error'  => 'La contraseña y su confirmación no coinciden.',
                'old'    => $_POST,
            ]);
            return;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $this->log("Iniciando instalación limpia web para empresa: '{$nombreEmpresa}' | Admin: '{$adminUsuario}'");

        try {
            $pdo = Connection::getPdo();
            $runner = new MigrationRunner($pdo);

            // Hook: cuando se aplica la migración 001_create_empresas, creamos la empresa antes de la migración 025
            $onMigration = function (string $migrationName, PDO $db) use ($nombreEmpresa): void {
                if ($migrationName === '001_create_empresas') {
                    self::seedEmpresa($db, $nombreEmpresa);
                }
            };

            // Ejecutar migraciones
            $migradas = $runner->migrate($onMigration);
            $this->log("Migraciones aplicadas con éxito: " . count($migradas));

            // Asegurar existencia de empresa (por si 001 ya había sido corrida previamente)
            $empresaId = self::seedEmpresa($pdo, $nombreEmpresa);

            // Asegurar catálogo de 5 roles y matriz de 37 permisos RBAC completa
            self::ensureRolesAndPermissions($pdo, $empresaId);
            $this->log("Catálogo de roles y permisos asegurados para empresa ID {$empresaId}.");

            // Crear el administrador inicial mediante UsuarioService
            $usuarioService = new UsuarioService();
            $adminExistente = $usuarioService->obtenerPorUsuario($adminUsuario);

            if ($adminExistente === null) {
                $crearRes = $usuarioService->crearUsuario([
                    'nombre'     => $adminNombre,
                    'usuario'    => $adminUsuario,
                    'password'   => $adminPassword,
                    'rol'        => Usuario::ROL_ADMIN,
                    'empresa_id' => $empresaId,
                    'activo'     => true,
                ]);

                if (!($crearRes['success'] ?? false)) {
                    throw new RuntimeException((string)($crearRes['error'] ?? 'No se pudo crear el usuario administrador.'));
                }
                $this->log("Administrador inicial '{$adminUsuario}' creado con éxito con empresa ID {$empresaId}.");
            } else {
                // Si el usuario ya existía, asegurar que esté vinculado al ID real de la empresa y activo
                $pdo->prepare("UPDATE `usuarios` SET `empresa_id` = :empresa_id, `activo` = 1 WHERE `usuario` = :usuario")
                    ->execute([':empresa_id' => $empresaId, ':usuario' => $adminUsuario]);
                $this->log("Usuario '{$adminUsuario}' ya existía en la base; empresa_id asegurado a {$empresaId}.");
            }

            // Verificación estricta en la base de datos: comprobar que el administrador existe, está activo y vinculado a la empresa
            $stmtVerify = $pdo->prepare("SELECT id, activo, rol, empresa_id FROM `usuarios` WHERE `usuario` = :usuario LIMIT 1");
            $stmtVerify->execute([':usuario' => $adminUsuario]);
            $adminRow = $stmtVerify->fetch(PDO::FETCH_ASSOC);

            if (!$adminRow || (int)$adminRow['activo'] !== 1 || (int)$adminRow['empresa_id'] !== $empresaId) {
                throw new RuntimeException("Error crítico: el usuario administrador '{$adminUsuario}' no pudo ser verificado en la base de datos.");
            }

            // CREACIÓN DE LA SEÑAL PERSISTENTE DE INSTALACIÓN COMPLETADA
            // Creada única y exclusivamente después de verificar fehacientemente al administrador
            self::marcarInstalacionCompletada($pdo, $empresaId, $adminUsuario);
            $this->log("Señal persistente de instalación completada registrada correctamente.");

            $this->log("INSTALACIÓN WEB COMPLETADA SATISFACTORIAMENTE.");

            $this->renderView([
                'status'            => 'success',
                'empresa'           => $nombreEmpresa,
                'admin_usuario'     => $adminUsuario,
                'migraciones_count' => count($migradas),
            ]);
        } catch (Throwable $e) {
            $this->log("ERROR EN INSTALACIÓN: " . $e->getMessage());
            $sanitized = $this->sanitizeError($e->getMessage());
            $this->renderView([
                'status' => 'ready',
                'error'  => "Error durante la instalación: {$sanitized}",
                'old'    => $_POST,
            ]);
        }
    }

    /**
     * Siembra o actualiza la empresa inicial con los datos ingresados por el instalador.
     */
    public static function seedEmpresa(PDO $pdo, string $nombreEmpresa): int
    {
        $stmt = $pdo->query("SELECT id FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1");
        $existingId = $stmt->fetchColumn();
        if ($existingId !== false && (int)$existingId > 0) {
            $realId = (int)$existingId;
            if (trim($nombreEmpresa) !== '') {
                $nombreCorto = mb_substr(trim($nombreEmpresa), 0, 30);
                $stmtUpd = $pdo->prepare("UPDATE `empresas` SET `nombre_fantasia` = :nom, `nombre_corto` = :cor, `razon_social` = :razon WHERE `id` = :id");
                $stmtUpd->execute([
                    ':nom'   => trim($nombreEmpresa),
                    ':cor'   => $nombreCorto,
                    ':razon' => trim($nombreEmpresa),
                    ':id'    => $realId,
                ]);
            }
            self::syncEmpresaConfiguracion($pdo, $realId);
            \App\Core\Company\CompanyManager::loadData();
            return $realId;
        }

        $nombreCorto = mb_substr($nombreEmpresa, 0, 30);
        $condicionesDefault = [
            'anticipo' => '60%',
            'saldo' => '40%',
            'plazo_entrega' => '45/60 DIAS',
            'validez_oferta' => '15 días',
            'clausula_ajuste' => 'Índice C.A.C.',
            'observaciones_default' => [
                'Los precios incluyen IVA según condición seleccionada.',
                'Forma de pago según condiciones comerciales acordadas.',
            ],
        ];

        $defaultSlogan = company('slogan') ?: 'Sistema Integral de Gestión Comercial';

        $stmtInsert = $pdo->prepare("INSERT INTO `empresas` (
            `nombre_fantasia`, `nombre_corto`, `razon_social`, `slogan`, `logo_path`,
            `moneda`, `simbolo_moneda`, `condiciones_comerciales_default_json`, `activo`
        ) VALUES (
            :nombre_fantasia, :nombre_corto, :razon_social, :slogan, NULL,
            'ARS', '$', :condiciones, 1
        )");

        $stmtInsert->execute([
            ':nombre_fantasia' => $nombreEmpresa,
            ':nombre_corto'    => $nombreCorto,
            ':razon_social'    => $nombreEmpresa,
            ':slogan'          => $defaultSlogan,
            ':condiciones'     => json_encode($condicionesDefault, JSON_UNESCAPED_UNICODE),
        ]);

        $empresaId = (int)$pdo->lastInsertId();

        self::syncEmpresaConfiguracion($pdo, $empresaId);
        \App\Core\Company\CompanyManager::loadData();

        return $empresaId;
    }

    /**
     * Sincroniza la configuración visual básica en empresa_configuracion si la tabla existe.
     */
    public static function syncEmpresaConfiguracion(PDO $pdo, int $empresaId): void
    {
        try {
            $hasTable = (bool)$pdo->query("SHOW TABLES LIKE 'empresa_configuracion'")->fetch();
            if (!$hasTable) {
                return;
            }

            $primary   = company('theme.color_primario') ?: '#d97706';
            $secondary = company('theme.color_primario_hover') ?: '#334155';
            $accent    = company('theme.color_accent') ?: '#f59e0b';
            $gold      = company('theme.color_gold') ?: '#fbbf24';
            $sidebar   = company('theme.sidebar_bg') ?: '#14171a';

            $stmtCfg = $pdo->prepare("INSERT INTO `empresa_configuracion` (
                `empresa_id`, `color_primario`, `color_secundario`, `color_accent`, `color_gold`, `sidebar_bg`
            ) VALUES (
                :empresa_id, :primario, :secundario, :accent, :gold, :sidebar
            ) ON DUPLICATE KEY UPDATE `color_primario` = VALUES(`color_primario`)");

            $stmtCfg->execute([
                ':empresa_id'  => $empresaId,
                ':primario'    => $primary,
                ':secundario'  => $secondary,
                ':accent'      => $accent,
                ':gold'        => $gold,
                ':sidebar'     => $sidebar,
            ]);
        } catch (Throwable) {
            // Silenciar si la tabla aún no fue creada
        }
    }

    /**
     * Garantiza de manera idempotente que los 5 roles y los 37 permisos del sistema estén presentes y vinculados.
     */
    public static function ensureRolesAndPermissions(PDO $pdo, int $empresaId): void
    {
        // 1. Roles del sistema
        $rolesData = [
            ['codigo' => 'admin',    'nombre' => 'Administrador',          'desc' => 'Control total del sistema y configuración', 'sistema' => 1],
            ['codigo' => 'ventas',   'nombre' => 'Ventas / Recepción',     'desc' => 'Atención comercial, presupuestos y ventas de mostrador', 'sistema' => 1],
            ['codigo' => 'taller',   'nombre' => 'Taller / Producción',    'desc' => 'Operarios de taller, planos, cómputos y etiquetas', 'sistema' => 1],
            ['codigo' => 'deposito', 'nombre' => 'Depósito / Pañol',       'desc' => 'Control de stock físico, inventario y movimientos', 'sistema' => 1],
            ['codigo' => 'consulta', 'nombre' => 'Consulta / Solo Lectura', 'desc' => 'Acceso de solo lectura a catálogos y reportes', 'sistema' => 1],
        ];

        $stmtRol = $pdo->prepare("INSERT IGNORE INTO `roles` (`empresa_id`, `codigo`, `nombre`, `descripcion`, `es_sistema`, `activo`) VALUES (?, ?, ?, ?, ?, 1)");
        foreach ($rolesData as $r) {
            $stmtRol->execute([$empresaId, $r['codigo'], $r['nombre'], $r['desc'], $r['sistema']]);
        }

        // Obtener mapa de roles
        $rolesMap = [];
        $stmtGetRoles = $pdo->prepare("SELECT id, codigo FROM `roles` WHERE `empresa_id` = ?");
        $stmtGetRoles->execute([$empresaId]);
        while ($row = $stmtGetRoles->fetch(PDO::FETCH_ASSOC)) {
            $rolesMap[$row['codigo']] = (int)$row['id'];
        }

        // Obtener mapa de permisos
        $permisosMap = [];
        $stmtGetPerms = $pdo->query("SELECT id, codigo FROM `permisos`");
        while ($row = $stmtGetPerms->fetch(PDO::FETCH_ASSOC)) {
            $permisosMap[$row['codigo']] = (int)$row['id'];
        }

        $stmtInsertRolPerm = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`) VALUES (?, ?)");

        // Admin: todos los permisos existentes en el catálogo
        if (isset($rolesMap['admin'])) {
            $adminId = $rolesMap['admin'];
            foreach ($permisosMap as $pId) {
                $stmtInsertRolPerm->execute([$adminId, $pId]);
            }
        }

        // Ventas: permisos comerciales + caja operativa
        if (isset($rolesMap['ventas'])) {
            $ventasId = $rolesMap['ventas'];
            $ventasPerms = [
                'clientes.ver', 'clientes.crear', 'clientes.editar',
                'presupuestos.ver', 'presupuestos.crear', 'presupuestos.editar', 'presupuestos.confirmar',
                'ventas.ver', 'ventas.crear',
                'facturacion.ver', 'facturacion.adjuntar',
                'articulos.ver',
                'caja.ver', 'caja.abrir', 'caja.movimientos.crear', 'caja.cerrar', 'caja.historial.ver',
            ];
            foreach ($ventasPerms as $cod) {
                if (isset($permisosMap[$cod])) {
                    $stmtInsertRolPerm->execute([$ventasId, $permisosMap[$cod]]);
                }
            }
        }

        // Taller, Depósito, Consulta
        $matrices = [
            'taller'   => ['presupuestos.ver', 'stock.ver', 'articulos.ver'],
            'deposito' => ['stock.ver', 'stock.movimientos', 'stock.ajustar', 'articulos.ver'],
            'consulta' => ['clientes.ver', 'presupuestos.ver', 'ventas.ver', 'stock.ver', 'facturacion.ver', 'articulos.ver', 'configuracion.ver'],
        ];

        foreach ($matrices as $rolCod => $codigos) {
            if (isset($rolesMap[$rolCod])) {
                $rId = $rolesMap[$rolCod];
                foreach ($codigos as $cod) {
                    if (isset($permisosMap[$cod])) {
                        $stmtInsertRolPerm->execute([$rId, $permisosMap[$cod]]);
                    }
                }
            }
        }
    }

    /**
     * Comprueba la presencia de la señal persistente de instalación completada.
     */
    public static function hasCompletionSignal(PDO $pdo): bool
    {
        // 1. Señal en base de datos (empresas.condiciones_comerciales_default_json)
        try {
            $stmt = $pdo->query("SELECT `condiciones_comerciales_default_json` FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1");
            $jsonStr = $stmt ? $stmt->fetchColumn() : null;
            if ($jsonStr) {
                $data = json_decode((string)$jsonStr, true);
                if (is_array($data) && !empty($data['instalacion_completada'])) {
                    return true;
                }
            }
        } catch (Throwable) {}

        // 2. Archivo de bloqueo en disco (storage/installed.lock)
        try {
            $lockFile = dirname(__DIR__, 2) . '/storage/installed.lock';
            if (file_exists($lockFile)) {
                $lockContent = @file_get_contents($lockFile);
                if ($lockContent !== false) {
                    $lockData = json_decode($lockContent, true);
                    if (is_array($lockData) && !empty($lockData['instalacion_completada'])) {
                        // Si el archivo lock asocia una base de datos específica, verificar coincidencia
                        $currentDb = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
                        if (empty($lockData['database']) || $lockData['database'] === $currentDb) {
                            return true;
                        }
                    }
                }
            }
        } catch (Throwable) {}

        return false;
    }

    /**
     * Registra la señal persistente de instalación completada.
     * Esta señal sólo se crea tras verificar fehacientemente la existencia del administrador en la base.
     */
    public static function marcarInstalacionCompletada(PDO $pdo, int $empresaId, string $adminUsuario): void
    {
        $fecha = date('Y-m-d H:i:s');
        $currentDb = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

        // 1. Persistir señal en base de datos: empresas.condiciones_comerciales_default_json
        try {
            $stmt = $pdo->prepare("SELECT `condiciones_comerciales_default_json` FROM `empresas` WHERE `id` = :id LIMIT 1");
            $stmt->execute([':id' => $empresaId]);
            $rawJson = $stmt->fetchColumn();
            $data = $rawJson ? json_decode((string)$rawJson, true) : [];
            if (!is_array($data)) {
                $data = [];
            }
            $data['instalacion_completada'] = true;
            $data['instalacion_fecha'] = $fecha;
            $data['instalacion_admin'] = $adminUsuario;

            $stmtUpd = $pdo->prepare("UPDATE `empresas` SET `condiciones_comerciales_default_json` = :json WHERE `id` = :id");
            $stmtUpd->execute([
                ':json' => json_encode($data, JSON_UNESCAPED_UNICODE),
                ':id'   => $empresaId,
            ]);
        } catch (Throwable) {}

        // 2. Persistir archivo lock en disco: storage/installed.lock
        try {
            $lockFile = dirname(__DIR__, 2) . '/storage/installed.lock';
            $lockDir = dirname($lockFile);
            if (!is_dir($lockDir)) {
                @mkdir($lockDir, 0755, true);
            }
            $lockData = [
                'instalacion_completada' => true,
                'database'               => $currentDb,
                'fecha'                  => $fecha,
                'empresa_id'             => $empresaId,
                'admin_usuario'          => $adminUsuario,
            ];
            @file_put_contents($lockFile, json_encode($lockData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        } catch (Throwable) {}
    }

    private function getConfiguredInstallKey(): string
    {
        $envKey = getenv('INSTALL_KEY');
        if ($envKey !== false && trim((string)$envKey) !== '') {
            return trim((string)$envKey);
        }
        if (!empty($_ENV['INSTALL_KEY']) && trim((string)$_ENV['INSTALL_KEY']) !== '') {
            return trim((string)$_ENV['INSTALL_KEY']);
        }

        $dbConfig = file_exists(dirname(__DIR__, 2) . '/config/database.php')
            ? (require dirname(__DIR__, 2) . '/config/database.php')
            : [];

        return trim((string)($dbConfig['install_key'] ?? ''));
    }

    private function renderAlreadyInstalled(): void
    {
        $this->renderView([
            'status' => 'already_installed',
            'error'  => null,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(array $data): void
    {
        extract($data);
        require dirname(__DIR__) . '/UI/Install/index.php';
    }

    private function sanitizeError(string $msg): string
    {
        $msg = preg_replace('/[a-zA-Z]:\\\\[^:\s]+/', '[ruta]', $msg);
        $msg = preg_replace('/\/(?:var|tmp|home|xampp|etc)\/[^\s:]+/', '[ruta]', $msg);
        $msg = preg_replace('/password=[^\s;&]+/i', 'password=***', $msg);
        return htmlspecialchars((string)$msg, ENT_QUOTES, 'UTF-8');
    }

    private function log(string $msg): void
    {
        try {
            $logFile = dirname(__DIR__, 2) . '/storage/logs/instalacion.log';
            $dir = dirname($logFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $line = sprintf("[%s] IP: %s | %s%s", date('Y-m-d H:i:s'), $ip, $msg, PHP_EOL);
            @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {}
    }
}
