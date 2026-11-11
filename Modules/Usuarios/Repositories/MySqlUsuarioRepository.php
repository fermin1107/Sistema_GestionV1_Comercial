<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Repositories;

use App\Core\Database\Connection;
use App\Modules\Usuarios\Domain\Rol;
use App\Modules\Usuarios\Domain\Usuario;
use PDO;
use RuntimeException;

/**
 * MySqlUsuarioRepository
 *
 * Persistencia autoritativa en MySQL para el módulo de Usuarios y RBAC.
 * Implementa estrictamente la regla de 0 DELETE FÍSICO (baja lógica activo = 0).
 */
class MySqlUsuarioRepository implements UsuarioRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    public function getById(string $id): ?Usuario
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT u.*, r.codigo as rol_codigo, r.nombre as rol_nombre
            FROM `usuarios` u
            LEFT JOIN `roles` r ON u.rol_id = r.id
            WHERE u.id = :id OR u.legacy_id = :legacy_id
            LIMIT 1
        ");
        $stmt->execute([':id' => $cleanId, ':legacy_id' => $cleanId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateUsuario($row);
    }

    public function getByUsuario(string $usuario): ?Usuario
    {
        $target = strtolower(trim($usuario));
        if ($target === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT u.*, r.codigo as rol_codigo, r.nombre as rol_nombre
            FROM `usuarios` u
            LEFT JOIN `roles` r ON u.rol_id = r.id
            WHERE LOWER(TRIM(u.usuario)) = :usuario
            LIMIT 1
        ");
        $stmt->execute([':usuario' => $target]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateUsuario($row);
    }

    /**
     * @return array<int, Usuario>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query("
            SELECT u.*, r.codigo as rol_codigo, r.nombre as rol_nombre
            FROM `usuarios` u
            LEFT JOIN `roles` r ON u.rol_id = r.id
            ORDER BY u.nombre ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $usuarios = [];
        foreach ($rows as $row) {
            $usuarios[] = $this->hydrateUsuario($row);
        }

        return $usuarios;
    }

    public function save(Usuario $usuario): void
    {
        // 1. Normalizar y verificar consistencia de roles y empresa
        $empresaId = ($usuario->empresaId !== null && $usuario->empresaId > 0)
            ? $usuario->empresaId
            : \App\Core\Auth\Auth::empresaId();
        $usuario->empresaId = $empresaId;

        $roles = $usuario->roles;
        if (empty($roles)) {
            $roles = [$usuario->rolCodigo ?? $usuario->rol ?? 'ventas'];
        }
        $roles = array_values(array_unique(array_filter(array_map('trim', $roles))));
        if (empty($roles)) {
            $roles = ['ventas'];
        }
        $usuario->roles = $roles;

        $esAdmin = in_array('admin', $roles, true) || $usuario->rol === 'admin' || $usuario->rolCodigo === 'admin';

        // 2. Resolver rol_id y legacy rol
        $primaryRolCodigo = $esAdmin ? 'admin' : ($roles[0] ?? 'ventas');
        $rolDb = $this->getRolPorCodigo($primaryRolCodigo, $empresaId);
        if ($rolDb !== null) {
            $rolId = $rolDb->id;
        } else {
            $rolFallback = $this->getRolPorCodigo($esAdmin ? 'admin' : 'ventas', $empresaId);
            if ($rolFallback !== null) {
                $rolId = $rolFallback->id;
            } else {
                $stmtFirst = $this->pdo->prepare("SELECT id FROM `roles` WHERE empresa_id = ? AND activo = 1 ORDER BY id ASC LIMIT 1");
                $stmtFirst->execute([$empresaId]);
                $firstId = $stmtFirst->fetchColumn();
                $rolId = ($firstId !== false) ? (int)$firstId : 1;
            }
        }
        $usuario->rolId = $rolId;
        $usuario->rolCodigo = $primaryRolCodigo;

        // Columna legacy 'rol' debe respetar chk_usuarios_rol ('admin', 'operador')
        $legacyRolVal = $esAdmin ? 'admin' : 'operador';
        $usuario->rol = $legacyRolVal;

        // 3. Comprobar si ya existe en la base de datos por ID o legacy_id o username
        $existingId = null;
        if (is_numeric($usuario->id) && (int)$usuario->id > 0) {
            $stmtCheck = $this->pdo->prepare("SELECT id FROM `usuarios` WHERE id = ?");
            $stmtCheck->execute([(int)$usuario->id]);
            $existingId = $stmtCheck->fetchColumn();
        }

        if ($existingId === false || $existingId === null) {
            $stmtCheckLegacy = $this->pdo->prepare("SELECT id FROM `usuarios` WHERE legacy_id = ? OR usuario = ?");
            $stmtCheckLegacy->execute([$usuario->id, $usuario->usuario]);
            $found = $stmtCheckLegacy->fetchColumn();
            if ($found !== false) {
                $existingId = (int)$found;
            }
        }

        if ($existingId !== null && $existingId !== false) {
            // UPDATE
            $stmtUpd = $this->pdo->prepare("
                UPDATE `usuarios` SET
                    nombre = :nombre,
                    usuario = :usuario,
                    password_hash = :password_hash,
                    rol = :rol,
                    rol_id = :rol_id,
                    empresa_id = :empresa_id,
                    activo = :activo,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':nombre'        => $usuario->nombre,
                ':usuario'       => $usuario->usuario,
                ':password_hash' => $usuario->passwordHash,
                ':rol'           => $legacyRolVal,
                ':rol_id'        => $rolId,
                ':empresa_id'    => $empresaId,
                ':activo'        => $usuario->activo ? 1 : 0,
                ':id'            => $existingId,
            ]);
            $usuario->id = (string)$existingId;
        } else {
            // INSERT
            $legacySource = str_starts_with($usuario->id, 'usr_') ? 'json' : null;
            $legacyId = $legacySource !== null ? $usuario->id : null;

            $stmtIns = $this->pdo->prepare("
                INSERT INTO `usuarios` (
                    legacy_source,
                    legacy_id,
                    empresa_id,
                    nombre,
                    usuario,
                    password_hash,
                    rol,
                    rol_id,
                    activo,
                    created_at,
                    updated_at
                ) VALUES (
                    :legacy_source,
                    :legacy_id,
                    :empresa_id,
                    :nombre,
                    :usuario,
                    :password_hash,
                    :rol,
                    :rol_id,
                    :activo,
                    NOW(),
                    NOW()
                )
            ");
            $stmtIns->execute([
                ':legacy_source' => $legacySource,
                ':legacy_id'     => $legacyId,
                ':empresa_id'    => $empresaId,
                ':nombre'        => $usuario->nombre,
                ':usuario'       => $usuario->usuario,
                ':password_hash' => $usuario->passwordHash,
                ':rol'           => $legacyRolVal,
                ':rol_id'        => $rolId,
                ':activo'        => $usuario->activo ? 1 : 0,
            ]);
            $insertedId = (int)$this->pdo->lastInsertId();
            $usuario->id = (string)$insertedId;
        }

        $targetId = (int)$usuario->id;
        // 4. Sincronizar roles en usuario_roles
        $this->syncRolesUsuario($targetId, $usuario->roles, $empresaId);

        // 5. Sincronizar ÚNICAMENTE excepciones en usuario_permisos:
        // Los permisos normales se derivan siempre de usuario_roles -> roles -> rol_permisos.
        // usuario_permisos solo almacena los permisos extras/excepciones que superan lo provisto por los roles.
        $baseRolePerms = $this->getUnionPermisosDeRoles($usuario->roles, $empresaId);

        $excepciones = [];
        if (!empty($usuario->permisos)) {
            // Guardar únicamente los permisos que NO forman parte de la unión de sus roles base
            $excepciones = array_values(array_diff($usuario->permisos, $baseRolePerms));
        }

        $this->syncPermisosUsuario($targetId, $excepciones);

        // Los permisos efectivos del objeto Usuario son la unión de la base de sus roles + excepciones
        $usuario->permisos = array_values(array_unique(array_merge($baseRolePerms, $excepciones)));
    }

    /**
     * REGLA ESTRICTA 0 DELETE FÍSICO:
     * Nunca ejecuta DELETE en MySQL para proteger integridad referencial de auditoría.
     * Transforma la operación en baja lógica: activo = 0.
     */
    public function delete(string $id): bool
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return false;
        }

        $stmt = $this->pdo->prepare("
            UPDATE `usuarios`
            SET activo = 0, updated_at = NOW()
            WHERE id = :id OR legacy_id = :legacy_id
        ");
        $stmt->execute([':id' => $cleanId, ':legacy_id' => $cleanId]);

        return $stmt->rowCount() > 0;
    }

    public function count(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM `usuarios`")->fetchColumn();
    }

    /**
     * @return array<int, Rol>
     */
    public function getRoles(?int $empresaId = null): array
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $stmt = $this->pdo->prepare("
            SELECT r.*
            FROM `roles` r
            WHERE r.empresa_id = :empresa_id AND r.activo = 1
            ORDER BY r.id ASC
        ");
        $stmt->execute([':empresa_id' => $eid]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $roles = [];
        foreach ($rows as $row) {
            $permisos = $this->getPermisosPorRol((int)$row['id']);
            $roles[] = new Rol(
                id: (int)$row['id'],
                empresaId: (int)$row['empresa_id'],
                codigo: (string)$row['codigo'],
                nombre: (string)$row['nombre'],
                descripcion: $row['descripcion'] ? (string)$row['descripcion'] : null,
                esSistema: (bool)$row['es_sistema'],
                activo: (bool)$row['activo'],
                permisos: $permisos,
                createdAt: (string)$row['created_at'],
                updatedAt: (string)$row['updated_at']
            );
        }

        return $roles;
    }

    public function getRolPorCodigo(string $codigo, ?int $empresaId = null): ?Rol
    {
        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $stmt = $this->pdo->prepare("
            SELECT r.*
            FROM `roles` r
            WHERE r.empresa_id = :empresa_id AND r.codigo = :codigo
            LIMIT 1
        ");
        $stmt->execute([':empresa_id' => $eid, ':codigo' => strtolower(trim($codigo))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $permisos = $this->getPermisosPorRol((int)$row['id']);

        return new Rol(
            id: (int)$row['id'],
            empresaId: (int)$row['empresa_id'],
            codigo: (string)$row['codigo'],
            nombre: (string)$row['nombre'],
            descripcion: $row['descripcion'] ? (string)$row['descripcion'] : null,
            esSistema: (bool)$row['es_sistema'],
            activo: (bool)$row['activo'],
            permisos: $permisos,
            createdAt: (string)$row['created_at'],
            updatedAt: (string)$row['updated_at']
        );
    }

    /**
     * @return array<string>
     */
    public function getPermisosPorRol(int $rolId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT p.codigo
            FROM `rol_permisos` rp
            JOIN `permisos` p ON rp.permiso_id = p.id
            WHERE rp.rol_id = :rol_id
            ORDER BY p.codigo ASC
        ");
        $stmt->execute([':rol_id' => $rolId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * @return array<string>
     */
    public function getRolesPorUsuario(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.codigo
            FROM `usuario_roles` ur
            JOIN `roles` r ON ur.rol_id = r.id
            WHERE ur.usuario_id = :uid
            ORDER BY r.id ASC
        ");
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retorna los permisos efectivos totales del usuario:
     * Derivados dinámicamente de sus roles base (usuario_roles -> roles -> rol_permisos)
     * + excepciones específicas en usuario_permisos.
     *
     * @return array<string>
     */
    public function getPermisosEfectivosPorUsuario(int $usuarioId): array
    {
        // 1. Roles asignados al usuario
        $roles = $this->getRolesPorUsuario($usuarioId);
        if (in_array('admin', $roles, true)) {
            return $this->pdo->query("SELECT codigo FROM `permisos` ORDER BY codigo ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        // 2. Permisos derivados dinámicamente de los roles
        $baseRolePerms = [];
        if (!empty($roles)) {
            $baseRolePerms = $this->getUnionPermisosDeRoles($roles);
        } else {
            // Fallback por si no tuviera entradas en usuario_roles: buscar por usuarios.rol_id
            $stmtUser = $this->pdo->prepare("SELECT rol_id FROM `usuarios` WHERE id = ?");
            $stmtUser->execute([$usuarioId]);
            $rId = $stmtUser->fetchColumn();
            if ($rId) {
                $baseRolePerms = $this->getPermisosPorRol((int)$rId);
            }
        }

        // 3. Excepciones directas en usuario_permisos
        $directPerms = $this->getPermisosExcepcionesPorUsuario($usuarioId);

        return array_values(array_unique(array_merge($baseRolePerms, $directPerms)));
    }

    /**
     * Retorna únicamente las excepciones directas guardadas en usuario_permisos.
     *
     * @return array<string>
     */
    public function getPermisosExcepcionesPorUsuario(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT p.codigo
            FROM `usuario_permisos` up
            JOIN `permisos` p ON up.permiso_id = p.id
            WHERE up.usuario_id = :uid
            ORDER BY p.codigo ASC
        ");
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retorna los permisos efectivos totales del usuario.
     *
     * @return array<string>
     */
    public function getPermisosPorUsuario(int $usuarioId): array
    {
        return $this->getPermisosEfectivosPorUsuario($usuarioId);
    }

    /**
     * @return array<int, array{id: int, codigo: string, modulo: string, descripcion: string}>
     */
    public function getPermisosCatalogo(): array
    {
        $stmt = $this->pdo->query("
            SELECT id, codigo, modulo, descripcion
            FROM `permisos`
            ORDER BY FIELD(modulo, 'clientes', 'presupuestos', 'ventas', 'caja', 'stock', 'facturacion', 'articulos', 'empleados', 'configuracion', 'usuarios'), id ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Calcula la unión de permisos para un conjunto de códigos de rol.
     * Si 'admin' está incluido, devuelve la totalidad de los permisos del catálogo (37).
     *
     * @param array<string> $rolesCodigos
     * @return array<string>
     */
    public function getUnionPermisosDeRoles(array $rolesCodigos, ?int $empresaId = null): array
    {
        if (empty($rolesCodigos)) {
            return [];
        }

        $cleanCodes = array_map('strtolower', array_map('trim', $rolesCodigos));
        if (in_array('admin', $cleanCodes, true)) {
            $stmtAll = $this->pdo->query("SELECT codigo FROM `permisos` ORDER BY codigo ASC");
            return $stmtAll->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $inPlaceholders = implode(',', array_fill(0, count($cleanCodes), '?'));
        $params = array_merge([$eid], $cleanCodes);

        $stmt = $this->pdo->prepare("
            SELECT DISTINCT p.codigo
            FROM `rol_permisos` rp
            JOIN `roles` r ON rp.rol_id = r.id
            JOIN `permisos` p ON rp.permiso_id = p.id
            WHERE r.empresa_id = ? AND r.codigo IN ($inPlaceholders)
            ORDER BY p.codigo ASC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * @param array<string> $rolesCodigos
     */
    public function syncRolesUsuario(int $usuarioId, array $rolesCodigos, ?int $empresaId = null): void
    {
        $del = $this->pdo->prepare("DELETE FROM `usuario_roles` WHERE `usuario_id` = ?");
        $del->execute([$usuarioId]);

        if (empty($rolesCodigos)) {
            return;
        }

        $cleanCodes = array_values(array_unique(array_filter(array_map('strtolower', array_map('trim', $rolesCodigos)))));
        if (empty($cleanCodes)) {
            return;
        }

        $eid = ($empresaId !== null && $empresaId > 0) ? $empresaId : \App\Core\Auth\Auth::empresaId();
        $inPlaceholders = implode(',', array_fill(0, count($cleanCodes), '?'));
        $params = array_merge([$eid], $cleanCodes);

        $stmtRoles = $this->pdo->prepare("
            SELECT id, codigo FROM `roles`
            WHERE `empresa_id` = ? AND `codigo` IN ($inPlaceholders)
        ");
        $stmtRoles->execute($params);
        $rolesRows = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);

        $ins = $this->pdo->prepare("INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`, `created_at`) VALUES (?, ?, NOW())");
        foreach ($rolesRows as $r) {
            $ins->execute([$usuarioId, (int)$r['id']]);
        }
    }

    /**
     * @param array<string> $permisosCodigos
     */
    public function syncPermisosUsuario(int $usuarioId, array $permisosCodigos): void
    {
        $del = $this->pdo->prepare("DELETE FROM `usuario_permisos` WHERE `usuario_id` = ?");
        $del->execute([$usuarioId]);

        if (empty($permisosCodigos)) {
            return;
        }

        $cleanCodes = array_values(array_unique(array_filter(array_map('trim', $permisosCodigos))));
        if (empty($cleanCodes)) {
            return;
        }

        $inPlaceholders = implode(',', array_fill(0, count($cleanCodes), '?'));
        $stmtPerms = $this->pdo->prepare("
            SELECT id FROM `permisos` WHERE `codigo` IN ($inPlaceholders)
        ");
        $stmtPerms->execute($cleanCodes);
        $permIds = $stmtPerms->fetchAll(PDO::FETCH_COLUMN);

        $ins = $this->pdo->prepare("INSERT IGNORE INTO `usuario_permisos` (`usuario_id`, `permiso_id`, `created_at`) VALUES (?, ?, NOW())");
        foreach ($permIds as $pId) {
            $ins->execute([$usuarioId, (int)$pId]);
        }
    }

    /**
     * Hidrata una entidad Usuario inyectando sus roles N:M y permisos frescos desde MySQL.
     *
     * @param array<string, mixed> $row
     */
    private function hydrateUsuario(array $row): Usuario
    {
        $usuarioId = (int)$row['id'];
        $rolId = isset($row['rol_id']) ? (int)$row['rol_id'] : null;
        $rolCodigo = (string)($row['rol_codigo'] ?? $row['rol'] ?? 'operador');

        // Roles asignados en usuario_roles
        $roles = $this->getRolesPorUsuario($usuarioId);
        // Si rol_id en tabla usuarios fue modificado directamente y no coincide con usuario_roles:
        if (!empty($roles) && $rolCodigo !== '' && !in_array($rolCodigo, $roles, true)) {
            $this->syncRolesUsuario($usuarioId, [$rolCodigo]);
            $roles = [$rolCodigo];
        } elseif (empty($roles)) {
            $roles = [($rolCodigo === 'admin') ? 'admin' : (($rolCodigo === 'operador') ? 'ventas' : $rolCodigo)];
        }

        // Permisos efectivos derivados de roles + excepciones
        $permisos = $this->getPermisosEfectivosPorUsuario($usuarioId);

        return new Usuario(
            id: (string)$row['id'],
            nombre: (string)$row['nombre'],
            usuario: (string)$row['usuario'],
            passwordHash: (string)$row['password_hash'],
            rol: (string)$row['rol'],
            activo: (bool)$row['activo'],
            creadoEn: (string)$row['created_at'],
            actualizadoEn: (string)$row['updated_at'],
            empresaId: isset($row['empresa_id']) ? (int)$row['empresa_id'] : \App\Core\Auth\Auth::empresaId(),
            rolId: $rolId,
            rolCodigo: $rolCodigo,
            permisos: $permisos,
            roles: $roles
        );
    }
}

