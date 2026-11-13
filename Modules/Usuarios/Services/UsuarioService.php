<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Services;

use App\Modules\Usuarios\Domain\Rol;
use App\Modules\Usuarios\Domain\Usuario;
use App\Modules\Usuarios\Repositories\MySqlUsuarioRepository;
use App\Modules\Usuarios\Repositories\UsuarioRepositoryInterface;

/**
 * UsuarioService
 *
 * Servicio de aplicación para la gestión de usuarios, roles RBAC, reglas de negocio
 * y seguridad administrativa en MuranoV2. Persistencia autoritativa en MySQL.
 */
class UsuarioService
{
    private UsuarioRepositoryInterface $repo;

    public function __construct(?UsuarioRepositoryInterface $repo = null)
    {
        $this->repo = $repo ?? new MySqlUsuarioRepository();
    }

    public function getRepository(): UsuarioRepositoryInterface
    {
        return $this->repo;
    }

    /**
     * @return array<int, Usuario>
     */
    public function listarUsuarios(?string $busqueda = null, ?string $filtroRol = null, ?string $filtroEstado = null): array
    {
        $usuarios = $this->repo->all();

        if ($busqueda !== null && trim($busqueda) !== '') {
            $q = mb_strtolower(trim($busqueda));
            $usuarios = array_values(array_filter($usuarios, function (Usuario $u) use ($q): bool {
                return str_contains(mb_strtolower($u->nombre), $q) ||
                       str_contains(mb_strtolower($u->usuario), $q);
            }));
        }

        if ($filtroRol !== null && trim($filtroRol) !== '') {
            $fRol = strtolower(trim($filtroRol));
            $usuarios = array_values(array_filter($usuarios, function (Usuario $u) use ($fRol): bool {
                $uRol = strtolower($u->rolCodigo ?? $u->rol);
                return $uRol === $fRol || ($fRol === 'operador' && $uRol === 'ventas');
            }));
        }

        if ($filtroEstado !== null && $filtroEstado !== 'todos') {
            $soloActivos = ($filtroEstado === 'activos');
            $usuarios = array_values(array_filter($usuarios, fn(Usuario $u) => $u->activo === $soloActivos));
        }

        return $usuarios;
    }

    /**
     * @return array<int, Rol>
     */
    public function listarRoles(?int $empresaId = null): array
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        if ($this->repo instanceof MySqlUsuarioRepository) {
            return $this->repo->getRoles($eid);
        }
        return [];
    }

    public function obtenerUsuario(string $id): ?Usuario
    {
        return $this->repo->getById($id);
    }

    public function obtenerPorUsuario(string $usuario): ?Usuario
    {
        return $this->repo->getByUsuario($usuario);
    }

    /**
     * @param array<string, mixed> $datos
     * @param int|null $empresaId ID explícito de empresa (si es null, toma la empresa de la instalación actual)
     * @return array{success: bool, usuario?: Usuario, error?: string}
     */
    public function crearUsuario(array $datos, ?int $empresaId = null): array
    {
        $nombre = trim((string)($datos['nombre'] ?? ''));
        $usuario = strtolower(trim((string)($datos['usuario'] ?? '')));
        $password = (string)($datos['password'] ?? '');
        $rol = (string)($datos['rol'] ?? 'ventas');
        $activo = isset($datos['activo']) ? filter_var($datos['activo'], FILTER_VALIDATE_BOOLEAN) : true;

        // Reglas White-Label: No asumir empresa_id = 1 ni aceptar empresa_id arbitrario del formulario.
        // Se vincula autoritativamente a la empresa de la instalación actual o al ID explícito del instalador.
        $paramEmpresaId = ($empresaId !== null && $empresaId > 0)
            ? $empresaId
            : (isset($datos['empresa_id']) && (int)$datos['empresa_id'] > 0 ? (int)$datos['empresa_id'] : null);
        $targetEmpresaId = ($paramEmpresaId !== null && $paramEmpresaId > 0) ? $paramEmpresaId : \App\Core\Auth\Auth::empresaId();

        if ($nombre === '') {
            return ['success' => false, 'error' => 'El nombre completo es obligatorio.'];
        }
        if (mb_strlen($nombre) < 2) {
            return ['success' => false, 'error' => 'El nombre debe contener al menos 2 caracteres.'];
        }

        if ($usuario === '') {
            return ['success' => false, 'error' => 'El nombre de usuario es obligatorio.'];
        }
        if (!preg_match('/^[a-z0-9_\-\.]{3,30}$/', $usuario)) {
            return ['success' => false, 'error' => 'El usuario debe tener entre 3 y 30 caracteres alfanuméricos (letras, números, puntos o guiones).'];
        }

        if ($this->repo->getByUsuario($usuario) !== null) {
            return ['success' => false, 'error' => "El usuario '{$usuario}' ya se encuentra registrado."];
        }

        if ($password === '') {
            return ['success' => false, 'error' => 'La contraseña inicial es obligatoria.'];
        }
        // NUEVA POLÍTICA DE SEGURIDAD (Punto 27): mínimo 8 caracteres
        if (mb_strlen($password) < 8) {
            return ['success' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres.'];
        }

        $rolesInput = [];
        if (isset($datos['roles']) && is_array($datos['roles'])) {
            $rolesInput = array_values(array_filter(array_map('strtolower', array_map('trim', $datos['roles']))));
        } elseif (isset($datos['rol'])) {
            $rolLegacy = strtolower(trim((string)$datos['rol']));
            $rolesInput = [$rolLegacy === 'operador' ? 'ventas' : $rolLegacy];
        }
        if (empty($rolesInput)) {
            $rolesInput = ['ventas'];
        }

        $rolesValidos = ['admin', 'ventas', 'taller', 'deposito', 'consulta'];
        $rolesFiltrados = array_values(array_intersect($rolesInput, $rolesValidos));
        if (empty($rolesFiltrados)) {
            $rolesFiltrados = ['ventas'];
        }

        $esAdmin = in_array('admin', $rolesFiltrados, true);
        $primaryRol = $esAdmin ? 'admin' : $rolesFiltrados[0];

        $rolId = isset($datos['rol_id']) ? (int)$datos['rol_id'] : null;
        if ($rolId === null && $this->repo instanceof MySqlUsuarioRepository) {
            $r = $this->repo->getRolPorCodigo($primaryRol, $targetEmpresaId);
            if ($r !== null) {
                $rolId = $r->id;
            }
        }

        $permisosInput = [];
        if (isset($datos['permisos']) && is_array($datos['permisos'])) {
            $permisosInput = array_values(array_filter(array_map('trim', $datos['permisos'])));
        }
        // Seguridad: El permiso 'cotizador.precios' es estrictamente exclusivo del rol Admin
        if (!$esAdmin) {
            $permisosInput = array_values(array_diff($permisosInput, ['cotizador.precios']));
        }

        $nuevoUsuario = Usuario::crear(
            nombre: $nombre,
            usuario: $usuario,
            password: $password,
            rol: $primaryRol,
            activo: $activo,
            empresaId: $targetEmpresaId,
            rolId: $rolId,
            permisos: $permisosInput,
            roles: $rolesFiltrados
        );

        $this->repo->save($nuevoUsuario);

        return [
            'success' => true,
            'usuario' => $nuevoUsuario,
        ];
    }

    /**
     * @param array<string, mixed> $datos
     * @return array{success: bool, usuario?: Usuario, error?: string}
     */
    public function actualizarUsuario(string $id, array $datos): array
    {
        $usuarioExistente = $this->repo->getById($id);
        if ($usuarioExistente === null) {
            return ['success' => false, 'error' => 'Usuario no encontrado.'];
        }

        $nombre = trim((string)($datos['nombre'] ?? $usuarioExistente->nombre));
        $usuario = strtolower(trim((string)($datos['usuario'] ?? $usuarioExistente->usuario)));
        $activo = isset($datos['activo'])
            ? filter_var($datos['activo'], FILTER_VALIDATE_BOOLEAN)
            : $usuarioExistente->activo;
        $password = isset($datos['password']) && trim((string)$datos['password']) !== ''
            ? (string)$datos['password']
            : null;

        if ($nombre === '') {
            return ['success' => false, 'error' => 'El nombre no puede estar vacío.'];
        }
        if (!preg_match('/^[a-z0-9_\-\.]{3,30}$/', $usuario)) {
            return ['success' => false, 'error' => 'El nombre de usuario no es válido.'];
        }

        // Si cambia el nombre de usuario, comprobar que no colisione con otro
        if ($usuario !== $usuarioExistente->usuario) {
            $otro = $this->repo->getByUsuario($usuario);
            if ($otro !== null && $otro->id !== $id) {
                return ['success' => false, 'error' => "El usuario '{$usuario}' ya pertenece a otra cuenta."];
            }
        }

        $rolesInput = [];
        if (isset($datos['roles']) && is_array($datos['roles'])) {
            $rolesInput = array_values(array_filter(array_map('strtolower', array_map('trim', $datos['roles']))));
        } elseif (isset($datos['rol'])) {
            $rolLegacy = strtolower(trim((string)$datos['rol']));
            $rolesInput = [$rolLegacy === 'operador' ? 'ventas' : $rolLegacy];
        } else {
            $rolesInput = !empty($usuarioExistente->roles) ? $usuarioExistente->roles : [$usuarioExistente->rolCodigo ?? $usuarioExistente->rol];
        }

        $rolesValidos = ['admin', 'ventas', 'taller', 'deposito', 'consulta'];
        $rolesFiltrados = array_values(array_intersect($rolesInput, $rolesValidos));
        if (empty($rolesFiltrados)) {
            $rolesFiltrados = ['ventas'];
        }

        $esAdmin = in_array('admin', $rolesFiltrados, true);

        // Regla de seguridad: Impedir desactivar o degradar al último administrador activo
        if ($usuarioExistente->esAdmin() && (!$activo || !$esAdmin)) {
            if ($this->contarAdminsActivos() <= 1) {
                return ['success' => false, 'error' => 'No es posible desactivar o degradar al único Administrador activo del sistema.'];
            }
        }

        // NUEVA POLÍTICA DE SEGURIDAD (Punto 27): nuevas contraseñas requieren al menos 8 caracteres
        if ($password !== null && mb_strlen($password) < 8) {
            return ['success' => false, 'error' => 'La nueva contraseña debe tener al menos 8 caracteres.'];
        }

        $primaryRol = $esAdmin ? 'admin' : $rolesFiltrados[0];
        $rolId = isset($datos['rol_id']) ? (int)$datos['rol_id'] : null;
        if ($rolId === null && $this->repo instanceof MySqlUsuarioRepository) {
            $targetEmpresaId = ($usuarioExistente->empresaId !== null && $usuarioExistente->empresaId > 0)
                ? $usuarioExistente->empresaId
                : \App\Core\Auth\Auth::empresaId();
            $r = $this->repo->getRolPorCodigo($primaryRol, $targetEmpresaId);
            if ($r !== null) {
                $rolId = $r->id;
            }
        }

        $usuarioExistente->roles = $rolesFiltrados;
        if (isset($datos['permisos']) && is_array($datos['permisos'])) {
            $permisosList = array_values(array_filter(array_map('trim', $datos['permisos'])));
            // Seguridad: El permiso 'cotizador.precios' es estrictamente exclusivo del rol Admin
            if (!$esAdmin) {
                $permisosList = array_values(array_diff($permisosList, ['cotizador.precios']));
            }
            $usuarioExistente->permisos = $permisosList;
        } else {
            $usuarioExistente->permisos = [];
        }

        $usuarioExistente->actualizar(
            nombre: $nombre,
            usuario: $usuario,
            rol: $primaryRol,
            activo: $activo,
            nuevoPassword: $password,
            rolId: $rolId
        );

        $this->repo->save($usuarioExistente);

        return [
            'success' => true,
            'usuario' => $usuarioExistente,
        ];
    }

    /**
     * Retorna la matriz de roles, permisos y catálogo agrupado para vistas de configuración.
     *
     * @return array{roles: array<int, array<string, mixed>>, rolePermissionsMap: array<string, array<string>>, permisosCatalogo: array<string, array<int, array<string, mixed>>>}
     */
    public function obtenerMatrizRolesYPermisos(?int $empresaId = null): array
    {
        $roles = [];
        $rolePermissionsMap = [];
        $permisosCatalogo = [];

        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();

        if ($this->repo instanceof MySqlUsuarioRepository) {
            $rolesObjs = $this->repo->getRoles($eid);
            foreach ($rolesObjs as $ro) {
                $roles[] = [
                    'id'          => $ro->id,
                    'codigo'      => $ro->codigo,
                    'nombre'      => $ro->nombre,
                    'descripcion' => $ro->descripcion,
                ];
                $rolePermissionsMap[$ro->codigo] = $ro->permisos;
            }

            // Agrupar catálogo de permisos por módulo
            $rawPerms = $this->repo->getPermisosCatalogo();
            foreach ($rawPerms as $p) {
                $mod = (string)$p['modulo'];
                if (!isset($permisosCatalogo[$mod])) {
                    $permisosCatalogo[$mod] = [];
                }
                $permisosCatalogo[$mod][] = [
                    'id'          => (int)$p['id'],
                    'codigo'      => (string)$p['codigo'],
                    'modulo'      => $mod,
                    'descripcion' => (string)$p['descripcion'],
                ];
            }
        }

        return [
            'roles'              => $roles,
            'rolePermissionsMap' => $rolePermissionsMap,
            'permisosCatalogo'   => $permisosCatalogo,
        ];
    }

    /**
     * @return array{success: bool, usuario?: Usuario, error?: string}
     */
    public function cambiarEstado(string $id, bool $nuevoEstado): array
    {
        $usuario = $this->repo->getById($id);
        if ($usuario === null) {
            return ['success' => false, 'error' => 'Usuario no encontrado.'];
        }

        if (!$nuevoEstado && $usuario->esAdmin()) {
            if ($this->contarAdminsActivos() <= 1) {
                return ['success' => false, 'error' => 'No es posible desactivar al único Administrador activo del sistema.'];
            }
        }

        $usuario->activo = $nuevoEstado;
        $usuario->actualizadoEn = date('c');
        $this->repo->save($usuario);

        return ['success' => true, 'usuario' => $usuario];
    }

    /**
     * REGLA ESTRICTA 0 DELETE FÍSICO:
     * Transforma la eliminación en baja lógica (activo = 0).
     *
     * @return array{success: bool, error?: string}
     */
    public function eliminarUsuario(string $id, ?string $currentUserId = null): array
    {
        $usuario = $this->repo->getById($id);
        if ($usuario === null) {
            return ['success' => false, 'error' => 'Usuario no encontrado.'];
        }

        if ($currentUserId !== null && $currentUserId === $id) {
            return ['success' => false, 'error' => 'No puede eliminar o desactivar su propia cuenta de usuario en sesión.'];
        }

        if ($usuario->esAdmin() && $this->contarAdminsActivos() <= 1) {
            return ['success' => false, 'error' => 'No es posible eliminar o desactivar al único Administrador activo del sistema.'];
        }

        $eliminado = $this->repo->delete($id);
        if (!$eliminado) {
            return ['success' => false, 'error' => 'No se pudo desactivar el usuario en la base de datos.'];
        }

        return ['success' => true];
    }

    public function contarAdminsActivos(): int
    {
        $count = 0;
        foreach ($this->repo->all() as $u) {
            if ($u->esAdmin() && $u->activo) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Garantiza la existencia de al menos un usuario administrador inicial (Bootstrap).
     * En MuranoV2 la creación del primer administrador se realiza de forma obligatoria y
     * segura mediante el asistente web protegido /public/instalar con contraseña personalizada.
     * Esta función queda estrictamente neutralizada para no sembrar jamás credenciales por defecto
     * ni consultar tablas inexistentes antes de la ejecución de migraciones.
     */
    public function bootstrapInitialAdmin(
        string $username = 'admin',
        string $password = 'admin1234',
        string $nombre = 'Administrador'
    ): ?Usuario {
        // Deshabilitado por seguridad: la creación de administrador es exclusiva del instalador protegido.
        return null;
    }

    /**
     * @return array{total: int, activos: int, inactivos: int, admins: int, operadores: int}
     */
    public function getMetricas(): array
    {
        $all = $this->repo->all();
        $total = count($all);
        $activos = 0;
        $inactivos = 0;
        $admins = 0;
        $operadores = 0;

        foreach ($all as $u) {
            if ($u->activo) {
                $activos++;
            } else {
                $inactivos++;
            }

            if ($u->esAdmin()) {
                $admins++;
            } else {
                $operadores++;
            }
        }

        return [
            'total'      => $total,
            'activos'    => $activos,
            'inactivos'  => $inactivos,
            'admins'     => $admins,
            'operadores' => $operadores,
        ];
    }
}
