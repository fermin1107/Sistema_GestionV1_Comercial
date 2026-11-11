<?php

declare(strict_types=1);

namespace App\Modules\Usuarios\Domain;

use JsonSerializable;

/**
 * Usuario - Entidad de Dominio en MuranoV2
 *
 * Administra el perfil, credenciales con hash criptográfico, rol RBAC y estado de activación.
 * Nunca almacena contraseñas en texto plano.
 */
class Usuario implements JsonSerializable
{
    public const ROL_ADMIN = 'admin';
    public const ROL_OPERADOR = 'operador';
    public const ROL_VENTAS = 'ventas';
    public const ROL_TALLER = 'taller';
    public const ROL_DEPOSITO = 'deposito';
    public const ROL_CONSULTA = 'consulta';

    /**
     * @param array<string> $permisos Lista de códigos de permisos activos para el usuario
     */
    public function __construct(
        public string $id,
        public string $nombre,
        public string $usuario,
        public string $passwordHash,
        public string $rol = self::ROL_OPERADOR,
        public bool $activo = true,
        public ?string $creadoEn = null,
        public ?string $actualizadoEn = null,
        public ?int $empresaId = null,
        public ?int $rolId = null,
        public ?string $rolCodigo = null,
        public array $permisos = [],
        public array $roles = []
    ) {
        $now = date('c');
        $this->creadoEn ??= $now;
        $this->actualizadoEn ??= $now;
        $this->rolCodigo ??= $this->rol;
        if (empty($this->roles) && $this->rolCodigo !== null) {
            $this->roles = [$this->rolCodigo];
        }
    }

    /**
     * Fábrica de creación de nuevo usuario con hashing seguro de contraseña.
     */
    public static function crear(
        string $nombre,
        string $usuario,
        string $password,
        string $rol = self::ROL_OPERADOR,
        bool $activo = true,
        ?string $id = null,
        ?int $empresaId = null,
        ?int $rolId = null,
        array $permisos = [],
        array $roles = []
    ): self {
        $generatedId = $id ?? ('usr_' . bin2hex(random_bytes(6)));
        $cleanUsuario = strtolower(trim($usuario));
        $cleanNombre = trim($nombre);
        $rolValido = $rol;

        $hash = password_hash($password, PASSWORD_DEFAULT);

        return new self(
            id: $generatedId,
            nombre: $cleanNombre,
            usuario: $cleanUsuario,
            passwordHash: $hash,
            rol: $rolValido,
            activo: $activo,
            empresaId: $empresaId,
            rolId: $rolId,
            rolCodigo: $rolValido,
            permisos: $permisos,
            roles: $roles
        );
    }

    /**
     * Valida si una contraseña candidata coincide con el hash almacenado.
     */
    public function verificarPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    /**
     * Asigna una nueva contraseña con hashing criptográfico.
     */
    public function cambiarPassword(string $nuevoPassword): void
    {
        $this->passwordHash = password_hash($nuevoPassword, PASSWORD_DEFAULT);
        $this->actualizadoEn = date('c');
    }

    /**
     * Actualiza los datos de perfil y rol.
     */
    public function actualizar(
        string $nombre,
        string $usuario,
        string $rol,
        bool $activo,
        ?string $nuevoPassword = null,
        ?int $rolId = null,
        ?int $empresaId = null
    ): void {
        $this->nombre = trim($nombre);
        $this->usuario = strtolower(trim($usuario));
        $this->rol = $rol;
        $this->rolCodigo = $rol;
        if ($rolId !== null) {
            $this->rolId = $rolId;
        }
        if ($empresaId !== null) {
            $this->empresaId = $empresaId;
        }
        $this->activo = $activo;

        if ($nuevoPassword !== null && trim($nuevoPassword) !== '') {
            $this->cambiarPassword(trim($nuevoPassword));
        } else {
            $this->actualizadoEn = date('c');
        }
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN 
            || $this->rolCodigo === self::ROL_ADMIN 
            || in_array(self::ROL_ADMIN, $this->roles, true);
    }

    public function tieneRol(string $codigoRol): bool
    {
        if ($this->rolCodigo === $codigoRol || $this->rol === $codigoRol) {
            return true;
        }
        return in_array($codigoRol, $this->roles, true);
    }

    public function esOperador(): bool
    {
        return $this->rol === self::ROL_OPERADOR || $this->rolCodigo === self::ROL_VENTAS || in_array(self::ROL_VENTAS, $this->roles, true);
    }

    public function tienePermiso(string $permisoCodigo): bool
    {
        if ($this->esAdmin()) {
            return true;
        }
        return in_array($permisoCodigo, $this->permisos, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'nombre'         => $this->nombre,
            'usuario'        => $this->usuario,
            'password_hash'  => $this->passwordHash,
            'rol'            => $this->rol,
            'rol_id'         => $this->rolId,
            'rol_codigo'     => $this->rolCodigo ?? $this->rol,
            'empresa_id'     => $this->empresaId,
            'activo'         => $this->activo,
            'permisos'       => $this->permisos,
            'roles'          => $this->roles,
            'creado_en'      => $this->creadoEn,
            'actualizado_en' => $this->actualizadoEn,
        ];
    }

    /**
     * Retorna datos seguros para visualización (sin incluir el password_hash).
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        $data = $this->toArray();
        unset($data['password_hash']);
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            nombre: (string)($data['nombre'] ?? ''),
            usuario: strtolower(trim((string)($data['usuario'] ?? ''))),
            passwordHash: (string)($data['password_hash'] ?? ''),
            rol: (string)($data['rol'] ?? self::ROL_OPERADOR),
            activo: (bool)($data['activo'] ?? true),
            creadoEn: isset($data['creado_en']) ? (string)$data['creado_en'] : null,
            actualizadoEn: isset($data['actualizado_en']) ? (string)$data['actualizado_en'] : null,
            empresaId: isset($data['empresa_id']) ? (int)$data['empresa_id'] : null,
            rolId: isset($data['rol_id']) ? (int)$data['rol_id'] : null,
            rolCodigo: isset($data['rol_codigo']) ? (string)$data['rol_codigo'] : (string)($data['rol'] ?? self::ROL_OPERADOR),
            permisos: isset($data['permisos']) && is_array($data['permisos']) ? $data['permisos'] : [],
            roles: isset($data['roles']) && is_array($data['roles']) ? $data['roles'] : []
        );
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
