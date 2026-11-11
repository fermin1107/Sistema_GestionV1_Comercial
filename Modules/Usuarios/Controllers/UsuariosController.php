<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Usuarios\Domain\Usuario;
use App\Modules\Usuarios\Services\UsuarioService;

/**
 * UsuariosController
 *
 * Controlador principal del módulo Usuarios en MuranoV2.
 * Todas las acciones administrativas requieren estrictamente rol 'admin'.
 */
class UsuariosController
{
    private UsuarioService $service;
    /** @var array<string, mixed> */
    private array $company;

    public function __construct(?UsuarioService $service = null)
    {
        $this->service = $service ?? new UsuarioService();
        $this->company = company();
    }

    /**
     * GET /usuarios
     */
    public function index(): void
    {
        Auth::requirePermission('usuarios.administrar');

        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $filtroRol = isset($_GET['rol']) && is_string($_GET['rol']) ? trim($_GET['rol']) : null;
        $filtroEstado = isset($_GET['estado']) && is_string($_GET['estado']) ? trim($_GET['estado']) : 'todos';

        $usuarios = $this->service->listarUsuarios(
            busqueda: $busqueda !== '' ? $busqueda : null,
            filtroRol: $filtroRol !== '' ? $filtroRol : null,
            filtroEstado: $filtroEstado
        );

        $metricas = $this->service->getMetricas();

        $this->renderView('index', [
            'usuarios'     => $usuarios,
            'metricas'     => $metricas,
            'busqueda'     => $busqueda,
            'filtroRol'    => $filtroRol,
            'filtroEstado' => $filtroEstado,
            'currentUserId'=> Auth::id(),
        ], 'Usuarios &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * GET /usuarios/nuevo
     */
    public function nuevo(): void
    {
        Auth::requirePermission('usuarios.administrar');

        $rbac = $this->service->obtenerMatrizRolesYPermisos(Auth::empresaId());

        $this->renderView('formulario', [
            'esEdicion'         => false,
            'usuario'           => null,
            'error'             => null,
            'datos'             => [],
            'rolesDisponibles'  => $rbac['roles'],
            'rolePermsMap'      => $rbac['rolePermissionsMap'],
            'permisosCatalogo'  => $rbac['permisosCatalogo'],
        ], 'Nuevo Usuario &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
    }

    /**
     * POST /usuarios/nuevo
     */
    public function guardarNuevo(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('usuarios.administrar');

        $input = $this->obtenerDatosPeticion();
        // Seguridad White-Label: nunca aceptar empresa_id arbitrario desde el formulario
        unset($input['empresa_id']);

        try {
            $empresaId = Auth::empresaId();
            $resultado = $this->service->crearUsuario($input, $empresaId);
        } catch (\Throwable $e) {
            error_log(sprintf("[Usuarios] Fallo al crear usuario: %s en %s:%d\n%s", $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()));
            $resultado = [
                'success' => false,
                'error'   => 'No se pudo crear el usuario debido a un error interno del sistema. Por favor, reintente o contacte al administrador.',
            ];
        }

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error de validación.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $rbac = $this->service->obtenerMatrizRolesYPermisos(Auth::empresaId());

            $this->renderView('formulario', [
                'esEdicion'         => false,
                'usuario'           => null,
                'error'             => $resultado['error'] ?? 'Error de validación.',
                'datos'             => $input,
                'rolesDisponibles'  => $rbac['roles'],
                'rolePermsMap'      => $rbac['rolePermissionsMap'],
                'permisosCatalogo'  => $rbac['permisosCatalogo'],
            ], 'Nuevo Usuario &bull; ' . company('nombre_comercial', 'Sistema de Gestión'));
            return;
        }

        if ($this->esperaRespuestaJson()) {
            http_response_code(201);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'usuario' => $resultado['usuario']->toSafeArray(),
                'redirect'=> url('/usuarios'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/usuarios');
    }

    /**
     * GET /usuarios/{id}/editar
     */
    public function editar(string $id): void
    {
        Auth::requirePermission('usuarios.administrar');

        $usuario = $this->service->obtenerUsuario($id);
        if ($usuario === null) {
            $this->renderNotFound($id);
            return;
        }

        $rbac = $this->service->obtenerMatrizRolesYPermisos(Auth::empresaId());

        $this->renderView('formulario', [
            'esEdicion'         => true,
            'usuario'           => $usuario,
            'error'             => null,
            'datos'             => $usuario->toArray(),
            'rolesDisponibles'  => $rbac['roles'],
            'rolePermsMap'      => $rbac['rolePermissionsMap'],
            'permisosCatalogo'  => $rbac['permisosCatalogo'],
        ], 'Editar Usuario: ' . htmlspecialchars($usuario->nombre, ENT_QUOTES) . ' &bull; Usuarios');
    }

    /**
     * POST /usuarios/{id}/editar
     */
    public function guardarEdicion(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('usuarios.administrar');

        $usuario = $this->service->obtenerUsuario($id);
        if ($usuario === null) {
            $this->renderNotFound($id);
            return;
        }

        $input = $this->obtenerDatosPeticion();
        unset($input['empresa_id']);

        try {
            $resultado = $this->service->actualizarUsuario($id, $input);
        } catch (\Throwable $e) {
            error_log(sprintf("[Usuarios] Fallo al actualizar usuario #%s: %s en %s:%d\n%s", $id, $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()));
            $resultado = [
                'success' => false,
                'error'   => 'No se pudo actualizar el usuario debido a un error interno del sistema. Por favor, reintente o contacte al administrador.',
            ];
        }

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al actualizar.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $rbac = $this->service->obtenerMatrizRolesYPermisos(Auth::empresaId());

            $this->renderView('formulario', [
                'esEdicion'         => true,
                'usuario'           => $usuario,
                'error'             => $resultado['error'] ?? 'Error al actualizar.',
                'datos'             => $input,
                'rolesDisponibles'  => $rbac['roles'],
                'rolePermsMap'      => $rbac['rolePermissionsMap'],
                'permisosCatalogo'  => $rbac['permisosCatalogo'],
            ], 'Editar Usuario: ' . htmlspecialchars($usuario->nombre, ENT_QUOTES) . ' &bull; Usuarios');
            return;
        }

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'usuario' => $resultado['usuario']->toSafeArray(),
                'redirect'=> url('/usuarios'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/usuarios');
    }

    /**
     * POST /usuarios/{id}/estado
     */
    public function cambiarEstado(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('usuarios.administrar');

        $usuario = $this->service->obtenerUsuario($id);
        if ($usuario === null) {
            $this->renderNotFound($id);
            return;
        }

        $input = $this->obtenerDatosPeticion();
        $nuevoEstado = null;
        if (isset($input['activo']) && $input['activo'] !== '') {
            $nuevoEstado = filter_var($input['activo'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $nuevoEstado = !$usuario->activo;
        }

        $resultado = $this->service->cambiarEstado($id, $nuevoEstado);

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al cambiar estado.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/usuarios');
        }

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'activo'  => $resultado['usuario']->activo,
                'usuario' => $resultado['usuario']->toSafeArray(),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/usuarios');
    }

    /**
     * POST /usuarios/{id}/eliminar
     */
    public function eliminar(string $id): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('usuarios.administrar');

        $usuario = $this->service->obtenerUsuario($id);
        if ($usuario === null) {
            $this->renderNotFound($id);
            return;
        }

        $resultado = $this->service->eliminarUsuario($id, Auth::id());

        if (!$resultado['success']) {
            if ($this->esperaRespuestaJson()) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $resultado['error'] ?? 'Error al eliminar usuario.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            redirect('/usuarios');
        }

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'  => true,
                'message'  => 'Usuario eliminado correctamente.',
                'redirect' => url('/usuarios'),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        redirect('/usuarios');
    }

    /**
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = $this->company;
        $pageTitle = $title;
        $activeNav = 'usuarios';
        $extraCss = [];
        $extraJs = [];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Usuarios.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    private function renderNotFound(string $id): void
    {
        http_response_code(404);
        $company = $this->company;
        $pageTitle = 'Usuario no encontrado &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'usuarios';

        $content = '<div style="padding:48px 24px; text-align:center;">'
            . '<h2 style="font-size:24px; color:#ef4444; margin-bottom:12px;">Usuario no encontrado</h2>'
            . '<a href="' . htmlspecialchars(url('/usuarios'), ENT_QUOTES) . '" class="btn btn-secondary">Volver al listado de Usuarios</a>'
            . '</div>';

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerDatosPeticion(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $_POST;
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
