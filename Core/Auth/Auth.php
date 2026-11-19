<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Modules\Usuarios\Repositories\MySqlUsuarioRepository;
use App\Modules\Usuarios\Repositories\UsuarioRepositoryInterface;

/**
 * Auth
 *
 * Capa central de autenticación, control de sesiones y autorización RBAC en MuranoV2.
 * Conectada autoritativamente a MySQL con soporte de roles y permisos granulares.
 */
class Auth
{
    private static ?UsuarioRepositoryInterface $userRepo = null;
    private static ?array $mockUser = null;
    private static bool $hasMockUser = false;
    private static ?bool $checkedResult = null;
    private static ?string $checkedUserId = null;
    /** @var array<string, array<string>> */
    private static array $permissionsCache = [];

    public static function clearRuntimeCache(): void
    {
        self::$checkedResult = null;
        self::$checkedUserId = null;
        self::$permissionsCache = [];
    }

    public static function setRepository(UsuarioRepositoryInterface $repo): void
    {
        self::$userRepo = $repo;
        self::clearRuntimeCache();
    }

    public static function getRepository(): UsuarioRepositoryInterface
    {
        if (self::$userRepo === null) {
            self::$userRepo = new MySqlUsuarioRepository();
        }
        return self::$userRepo;
    }

    public static function setMockUser(?array $user): void
    {
        self::setUser($user);
    }

    /**
     * Inicia de forma segura la sesión HTTP.
     */
    public static function startSession(bool $force = false): void
    {
        SessionManager::start($force);
    }

    /**
     * Intenta autenticar un usuario por nombre de usuario y contraseña.
     * Si las credenciales son válidas y el usuario está activo, regenera
     * el identificador de sesión y persiste sus datos en sesión.
     */
    public static function login(string $usuario, string $password): bool
    {
        self::startSession(true);

        $cleanUsuario = strtolower(trim($usuario));
        if ($cleanUsuario === '' || $password === '') {
            return false;
        }

        $repo = self::getRepository();
        $user = $repo->getByUsuario($cleanUsuario);

        if ($user === null || !$user->activo) {
            return false;
        }

        if (!$user->verificarPassword($password)) {
            return false;
        }

        // Regenerar ID de sesión para prevenir fijación de sesión
        SessionManager::regenerate();

        SessionManager::set('auth_user', [
            'id'         => $user->id,
            'nombre'     => $user->nombre,
            'usuario'    => $user->usuario,
            'rol'        => $user->rolCodigo ?? $user->rol,
            'rol_id'     => $user->rolId,
            'rol_codigo' => $user->rolCodigo ?? $user->rol,
            'roles'      => $user->roles,
            'permisos'   => $user->permisos,
            'empresa_id' => $user->empresaId ?? 1,
            'activo'     => $user->activo,
        ]);
        self::clearRuntimeCache();

        return true;
    }

    /**
     * Cierra la sesión activa y destruye las cookies asociadas.
     */
    public static function logout(): void
    {
        self::$mockUser = null;
        self::$hasMockUser = false;
        self::clearRuntimeCache();
        SessionManager::destroy();
    }

    /**
     * Verifica si existe un usuario autenticado en la sesión actual.
     * Verifica en tiempo real contra MySQL que el usuario continúe existiendo y activo.
     */
    public static function check(): bool
    {
        if (self::$hasMockUser) {
            return self::$mockUser !== null && !empty(self::$mockUser['id']) && (!isset(self::$mockUser['activo']) || self::$mockUser['activo']);
        }

        self::startSession();
        $user = SessionManager::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            self::clearRuntimeCache();
            return false;
        }

        $sessionUserId = (string)$user['id'];
        if (self::$checkedResult !== null && self::$checkedUserId === $sessionUserId) {
            return self::$checkedResult;
        }

        // VALIDACIÓN EN TIEMPO REAL: comprobar que el usuario siga activo en base de datos
        $repo = self::getRepository();
        $dbUser = $repo->getById($sessionUserId);

        if ($dbUser === null || !$dbUser->activo) {
            // Usuario desactivado o eliminado por un administrador: invalidar sesión de inmediato
            self::logout();
            return false;
        }

        // VALIDACIÓN MULTI-INSTALACIÓN: si la sesión proviene de otra instalación o base de datos, invalidarla
        $currentCompanyId = (int)company('id', 0);
        if ($currentCompanyId > 0 && isset($dbUser->empresaId) && (int)$dbUser->empresaId !== $currentCompanyId) {
            self::logout();
            return false;
        }

        // Sincronizar empresa_id autoritativo en sesión
        $needsSync = false;
        if (isset($dbUser->empresaId) && (int)($user['empresa_id'] ?? 0) !== (int)$dbUser->empresaId) {
            $user['empresa_id'] = (int)$dbUser->empresaId;
            $needsSync = true;
        }

        // Actualizar datos de rol en sesión si fueron modificados concurrentemente por un administrador
        // (sin ejecutar escrituras en usuario_roles ni limpiar usuario_permisos durante peticiones de lectura)
        if ($user['rol_id'] !== $dbUser->rolId || $user['rol'] !== ($dbUser->rolCodigo ?? $dbUser->rol)) {
            $user['rol_id'] = $dbUser->rolId;
            $user['rol'] = $dbUser->rolCodigo ?? $dbUser->rol;
            $user['rol_codigo'] = $dbUser->rolCodigo ?? $dbUser->rol;
            $user['roles'] = $dbUser->roles;
            $user['permisos'] = $dbUser->permisos;
            $needsSync = true;
        }

        if ($needsSync) {
            SessionManager::set('auth_user', $user);
            self::$permissionsCache = [];
        }

        self::$checkedUserId = $sessionUserId;
        self::$checkedResult = true;

        return true;
    }

    /**
     * Retorna los datos del usuario autenticado actual o null si no hay sesión.
     *
     * @return array{id: string, nombre: string, usuario: string, rol: string, rol_id?: int|null, rol_codigo?: string, empresa_id?: int, activo: bool}|null
     */
    public static function user(): ?array
    {
        if (self::$hasMockUser) {
            return self::$mockUser;
        }
        if (!self::check()) {
            return null;
        }
        $user = SessionManager::get('auth_user');
        return is_array($user) ? $user : null;
    }

    public static function id(): ?string
    {
        $u = self::user();
        return isset($u['id']) ? (string)$u['id'] : null;
    }

    public static function name(): ?string
    {
        $u = self::user();
        return $u['nombre'] ?? null;
    }

    public static function username(): ?string
    {
        $u = self::user();
        return $u['usuario'] ?? null;
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u['rol_codigo'] ?? ($u['rol'] ?? null);
    }

    public static function roleId(): ?int
    {
        $u = self::user();
        return isset($u['rol_id']) ? (int)$u['rol_id'] : null;
    }

    public static function empresaId(): int
    {
        // 1. Empresa autoritativa configurada/cargada de la base de datos de esta instalación
        $companyId = (int)company('id', 0);
        if ($companyId > 0) {
            return $companyId;
        }

        // 2. Empresa del usuario autenticado actual
        $u = self::user();
        if (isset($u['empresa_id']) && (int)$u['empresa_id'] > 0) {
            return (int)$u['empresa_id'];
        }

        // 3. Fallback dinámico consultando la primera empresa activa en MySQL
        try {
            $pdo = \App\Core\Database\Connection::getPdo();
            $stmt = $pdo->query("SELECT `id` FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1");
            $foundId = $stmt->fetchColumn();
            if ($foundId !== false && (int)$foundId > 0) {
                return (int)$foundId;
            }
        } catch (\Throwable) {
            // Conexión no disponible
        }

        return 1;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        if ($u !== null && isset($u['roles']) && is_array($u['roles']) && in_array('admin', $u['roles'], true)) {
            return true;
        }
        return self::role() === 'admin';
    }

    public static function isOperador(): bool
    {
        $r = self::role();
        return $r === 'operador' || $r === 'ventas';
    }

    /**
     * Comprueba si el usuario autenticado dispone del permiso especificado.
     * El Administrador activo dispone de bypass total (siempre true).
     */
    public static function can(string $permission): bool
    {
        if (self::$hasMockUser) {
            if (isset(self::$mockUser['rol']) && self::$mockUser['rol'] === 'admin') {
                return true;
            }
            $perms = self::permissions();
            return in_array($permission, $perms, true);
        }

        if (!self::check()) {
            return false;
        }

        if (self::isAdmin()) {
            return true;
        }

        $permisos = self::permissions();
        return in_array($permission, $permisos, true);
    }

    /**
     * Retorna la lista de permisos activos para el usuario en sesión.
     *
     * @return array<string>
     */
    public static function permissions(): array
    {
        if (self::$hasMockUser) {
            if (isset(self::$mockUser['permisos']) && is_array(self::$mockUser['permisos'])) {
                return self::$mockUser['permisos'];
            }
            if (!empty(self::$mockUser['rol_id'])) {
                $mockKey = 'mock_role:' . (int)self::$mockUser['rol_id'];
                if (array_key_exists($mockKey, self::$permissionsCache)) {
                    return self::$permissionsCache[$mockKey];
                }
                $repo = self::getRepository();
                if ($repo instanceof MySqlUsuarioRepository) {
                    $resolved = $repo->getPermisosPorRol((int)self::$mockUser['rol_id']);
                    self::$permissionsCache[$mockKey] = $resolved;
                    return $resolved;
                }
            }
            return [];
        }

        $u = self::user();
        if ($u === null) {
            return [];
        }

        $cacheKey = 'u:' . (string)($u['id'] ?? '') . ':r:' . (string)($u['rol_id'] ?? '') . ':rc:' . (string)($u['rol_codigo'] ?? ($u['rol'] ?? ''));
        if (array_key_exists($cacheKey, self::$permissionsCache)) {
            return self::$permissionsCache[$cacheKey];
        }

        $resolvedPerms = [];
        $repo = self::getRepository();
        if ($repo instanceof MySqlUsuarioRepository && !empty($u['id']) && is_numeric($u['id'])) {
            $userPerms = $repo->getPermisosPorUsuario((int)$u['id']);
            if (!empty($userPerms)) {
                self::$permissionsCache[$cacheKey] = $userPerms;
                return $userPerms;
            }
        }

        $rolId = $u['rol_id'] ?? null;
        if ($rolId !== null && $repo instanceof MySqlUsuarioRepository) {
            $resolvedPerms = $repo->getPermisosPorRol((int)$rolId);
        }

        self::$permissionsCache[$cacheKey] = $resolvedPerms;
        return $resolvedPerms;
    }

    /**
     * Permite fijar directamente un usuario en sesión (útil para tests unitarios).
     *
     * @param array<string, mixed>|null $user
     */
    public static function setUser(?array $user): void
    {
        self::$mockUser = $user;
        self::$hasMockUser = ($user !== null);
        self::clearRuntimeCache();
        self::startSession(true);
        if ($user === null) {
            SessionManager::remove('auth_user');
        } else {
            SessionManager::set('auth_user', $user);
        }
    }

    /**
     * Exige usuario autenticado. Si no lo está, redirige a /login o retorna HTTP 401 si es JSON.
     */
    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        if (self::isJsonRequest()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'No autenticado. Por favor inicie sesión.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/login');
    }

    /**
     * Exige un permiso específico (e.g. 'ventas.anular', 'stock.ajustar').
     * Si no dispone de él, retorna HTTP 403 Forbidden.
     */
    public static function requirePermission(string $permission): void
    {
        self::requireLogin();

        if (self::can($permission)) {
            return;
        }

        http_response_code(403);

        if (self::isJsonRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => "Acceso denegado. Se requiere el permiso '{$permission}'.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        self::renderForbiddenPermission($permission);
        exit;
    }

    /**
     * Exige un rol específico (e.g. 'admin').
     * Mantenido por retrocompatibilidad funcional.
     */
    public static function requireRole(string $role): void
    {
        self::requireLogin();

        if (self::role() === $role || self::isAdmin()) {
            return;
        }

        http_response_code(403);

        if (self::isJsonRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => "Acceso denegado. Se requiere rol {$role}.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        self::renderForbidden($role);
        exit;
    }

    private static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json') ||
               str_contains($contentType, 'application/json') ||
               strtolower($xReq) === 'xmlhttprequest';
    }

    private static function renderForbiddenPermission(string $permission): void
    {
        $userName = htmlspecialchars(self::name() ?? 'Usuario', ENT_QUOTES);
        $userRole = htmlspecialchars(self::role() ?? 'desconocido', ENT_QUOTES);
        $reqPerm = htmlspecialchars($permission, ENT_QUOTES);

        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>403 - Permiso Denegado &bull; MuranoV2</title>';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">';
        echo '<style>body{font-family:"Plus Jakarta Sans",sans-serif; background:#0f172a; color:#f8fafc; display:flex; align-items:center; justify-content:center; height:100vh; margin:0;} .box{text-align:center; max-width:500px; padding:36px; background:#1e293b; border-radius:14px; border:1px solid #334155; box-shadow:0 20px 40px rgba(0,0,0,0.4);} h1{font-size:48px; font-weight:800; margin:0 0 8px 0; color:#ef4444;} h2{font-size:20px; margin:0 0 12px 0; color:#f1f5f9;} p{color:#94a3b8; font-size:14px; line-height:1.5; margin-bottom:24px;} .badge{display:inline-block; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:700; background:#334155; color:#fbbf24; font-family:monospace;} a{display:inline-block; padding:10px 22px; background:#f59e0b; color:#0f172a; font-weight:700; border-radius:8px; text-decoration:none; font-size:13px; transition:opacity 0.2s;} a:hover{opacity:0.9;}</style></head>';
        echo "<body><div class=\"box\"><h1>403</h1><h2>Acceso Restringido</h2><p>La cuenta <strong>{$userName}</strong> (rol {$userRole}) no dispone del permiso requerido: <br><br><span class=\"badge\">{$reqPerm}</span></p><a href=\"/\">Volver al Inicio</a></div></body></html>";
    }

    private static function renderForbidden(string $role): void
    {
        $userName = htmlspecialchars(self::name() ?? 'Usuario', ENT_QUOTES);
        $userRole = htmlspecialchars(self::role() ?? 'desconocido', ENT_QUOTES);
        $reqRole = htmlspecialchars($role, ENT_QUOTES);

        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>403 - Acceso Denegado &bull; MuranoV2</title>';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">';
        echo '<style>body{font-family:"Plus Jakarta Sans",sans-serif; background:#0f172a; color:#f8fafc; display:flex; align-items:center; justify-content:center; height:100vh; margin:0;} .box{text-align:center; max-width:480px; padding:36px; background:#1e293b; border-radius:14px; border:1px solid #334155; box-shadow:0 20px 40px rgba(0,0,0,0.4);} h1{font-size:48px; font-weight:800; margin:0 0 8px 0; color:#ef4444;} h2{font-size:20px; margin:0 0 12px 0; color:#f1f5f9;} p{color:#94a3b8; font-size:14px; line-height:1.5; margin-bottom:24px;} .badge{display:inline-block; padding:3px 8px; border-radius:6px; font-size:12px; font-weight:700; background:#334155; color:#cbd5e1;} a{display:inline-block; padding:10px 22px; background:#f59e0b; color:#0f172a; font-weight:700; border-radius:8px; text-decoration:none; font-size:13px; transition:opacity 0.2s;} a:hover{opacity:0.9;}</style></head>';
        echo "<body><div class=\"box\"><h1>403</h1><h2>Acceso Denegado</h2><p>La cuenta <strong>{$userName}</strong> tiene rol <span class=\"badge\">{$userRole}</span> y no dispone de permisos para esta acción administrativa (se requiere <span class=\"badge\">{$reqRole}</span>).</p><a href=\"/\">Volver al Inicio</a></div></body></html>";
    }
}
