<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Domain;

/**
 * Cliente V1
 *
 * Modelo de dominio para clientes de MuranoV2.
 * Completamente autocontenido en Modules/Clientes.
 */
class Cliente
{
    public function __construct(
        public string $id,
        public string $nombreRazonSocial,
        public ?string $cuitDni = null,
        public ?string $telefono = null,
        public ?string $email = null,
        public ?string $direccion = null,
        public ?string $contacto = null,
        public ?string $observaciones = null,
        public bool $activo = true,
        public string $creadoEn = '',
        public string $actualizadoEn = '',
        public ?string $condicionFiscal = null,
        public ?string $nombreFantasia = null,
        public ?string $localidad = null,
        public ?string $provincia = null,
        public ?string $codigoPostal = null,
        public ?string $paisCodigo = null,
        public ?string $legacySource = null,
        public ?string $legacyId = null
    ) {
        if ($this->creadoEn === '') {
            $this->creadoEn = date('c');
        }
        if ($this->actualizadoEn === '') {
            $this->actualizadoEn = date('c');
        }
    }

    /**
     * Factoría estática para crear un nuevo Cliente con normalización y validación.
     */
    public static function crear(
        string $nombreRazonSocial,
        ?string $cuitDni = null,
        ?string $telefono = null,
        ?string $email = null,
        ?string $direccion = null,
        ?string $contacto = null,
        ?string $observaciones = null,
        ?string $id = null,
        ?string $condicionFiscal = null,
        ?string $nombreFantasia = null,
        ?string $localidad = null,
        ?string $provincia = null,
        ?string $codigoPostal = null,
        ?string $paisCodigo = null,
        ?string $legacySource = null,
        ?string $legacyId = null
    ): self {
        $nombre = trim($nombreRazonSocial);
        if ($nombre === '') {
            throw new \InvalidArgumentException('El nombre o razón social es obligatorio.');
        }

        $cuitLimpio = self::normalizarOpcional($cuitDni);
        $telLimpio = self::normalizarOpcional($telefono);
        $emailLimpio = self::normalizarOpcional($email);
        $dirLimpia = self::normalizarOpcional($direccion);
        $contLimpio = self::normalizarOpcional($contacto);
        $obsLimpia = self::normalizarOpcional($observaciones);
        $condFiscalLimpia = self::normalizarOpcional($condicionFiscal);
        $nomFantasiaLimpio = self::normalizarOpcional($nombreFantasia);
        $localidadLimpia = self::normalizarOpcional($localidad);
        $provinciaLimpia = self::normalizarOpcional($provincia);
        $cpLimpio = self::normalizarOpcional($codigoPostal);
        $paisLimpio = self::normalizarOpcional($paisCodigo);

        $clienteId = $id !== null && trim($id) !== ''
            ? trim($id)
            : '';

        $ahora = date('c');

        return new self(
            id: $clienteId,
            nombreRazonSocial: $nombre,
            cuitDni: $cuitLimpio,
            telefono: $telLimpio,
            email: $emailLimpio,
            direccion: $dirLimpia,
            contacto: $contLimpio,
            observaciones: $obsLimpia,
            activo: true,
            creadoEn: $ahora,
            actualizadoEn: $ahora,
            condicionFiscal: $condFiscalLimpia,
            nombreFantasia: $nomFantasiaLimpio,
            localidad: $localidadLimpia,
            provincia: $provinciaLimpia,
            codigoPostal: $cpLimpio,
            paisCodigo: $paisLimpio,
            legacySource: $legacySource,
            legacyId: $legacyId
        );
    }

    /**
     * Actualiza los datos de un cliente existente.
     */
    public function actualizar(
        string $nombreRazonSocial,
        ?string $cuitDni = null,
        ?string $telefono = null,
        ?string $email = null,
        ?string $direccion = null,
        ?string $contacto = null,
        ?string $observaciones = null,
        ?string $condicionFiscal = null,
        ?string $nombreFantasia = null,
        ?string $localidad = null,
        ?string $provincia = null,
        ?string $codigoPostal = null,
        ?string $paisCodigo = null
    ): void {
        $nombre = trim($nombreRazonSocial);
        if ($nombre === '') {
            throw new \InvalidArgumentException('El nombre o razón social es obligatorio.');
        }

        $this->nombreRazonSocial = $nombre;
        $this->cuitDni = self::normalizarOpcional($cuitDni);
        $this->telefono = self::normalizarOpcional($telefono);
        $this->email = self::normalizarOpcional($email);
        $this->direccion = self::normalizarOpcional($direccion);
        $this->contacto = self::normalizarOpcional($contacto);
        $this->observaciones = self::normalizarOpcional($observaciones);
        if ($condicionFiscal !== null) {
            $this->condicionFiscal = self::normalizarOpcional($condicionFiscal);
        }
        if ($nombreFantasia !== null) {
            $this->nombreFantasia = self::normalizarOpcional($nombreFantasia);
        }
        if ($localidad !== null) {
            $this->localidad = self::normalizarOpcional($localidad);
        }
        if ($provincia !== null) {
            $this->provincia = self::normalizarOpcional($provincia);
        }
        if ($codigoPostal !== null) {
            $this->codigoPostal = self::normalizarOpcional($codigoPostal);
        }
        if ($paisCodigo !== null) {
            $this->paisCodigo = self::normalizarOpcional($paisCodigo);
        }
        $this->actualizadoEn = date('c');
    }

    /**
     * Modifica el estado activo/inactivo del cliente.
     */
    public function setActivo(bool $activo): void
    {
        $this->activo = $activo;
        $this->actualizadoEn = date('c');
    }

    /**
     * Serializa el modelo a array plano asociativo para persistencia JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                  => $this->id,
            'nombre_razon_social' => $this->nombreRazonSocial,
            'cuit_dni'            => $this->cuitDni,
            'telefono'            => $this->telefono,
            'email'               => $this->email,
            'direccion'           => $this->direccion,
            'contacto'            => $this->contacto,
            'observaciones'       => $this->observaciones,
            'activo'              => $this->activo,
            'creado_en'           => $this->creadoEn,
            'actualizado_en'      => $this->actualizadoEn,
            'condicion_fiscal'    => $this->condicionFiscal,
            'nombre_fantasia'     => $this->nombreFantasia,
            'localidad'           => $this->localidad,
            'provincia'           => $this->provincia,
            'codigo_postal'       => $this->codigoPostal,
            'pais_codigo'         => $this->paisCodigo,
            'legacy_source'       => $this->legacySource,
            'legacy_id'           => $this->legacyId,
        ];
    }

    /**
     * Reconstruye un Cliente a partir de un array asociativo.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            nombreRazonSocial: (string)($data['nombre_razon_social'] ?? 'Sin Nombre'),
            cuitDni: isset($data['cuit_dni']) && $data['cuit_dni'] !== '' ? (string)$data['cuit_dni'] : null,
            telefono: isset($data['telefono']) && $data['telefono'] !== '' ? (string)$data['telefono'] : null,
            email: isset($data['email']) && $data['email'] !== '' ? (string)$data['email'] : null,
            direccion: isset($data['direccion']) && $data['direccion'] !== '' ? (string)$data['direccion'] : null,
            contacto: isset($data['contacto']) && $data['contacto'] !== '' ? (string)$data['contacto'] : null,
            observaciones: isset($data['observaciones']) && $data['observaciones'] !== '' ? (string)$data['observaciones'] : null,
            activo: (bool)($data['activo'] ?? true),
            creadoEn: (string)($data['creado_en'] ?? date('c')),
            actualizadoEn: (string)($data['actualizado_en'] ?? date('c')),
            condicionFiscal: isset($data['condicion_fiscal']) && $data['condicion_fiscal'] !== '' ? (string)$data['condicion_fiscal'] : null,
            nombreFantasia: isset($data['nombre_fantasia']) && $data['nombre_fantasia'] !== '' ? (string)$data['nombre_fantasia'] : null,
            localidad: isset($data['localidad']) && $data['localidad'] !== '' ? (string)$data['localidad'] : null,
            provincia: isset($data['provincia']) && $data['provincia'] !== '' ? (string)$data['provincia'] : null,
            codigoPostal: isset($data['codigo_postal']) && $data['codigo_postal'] !== '' ? (string)$data['codigo_postal'] : null,
            paisCodigo: isset($data['pais_codigo']) && $data['pais_codigo'] !== '' ? (string)$data['pais_codigo'] : null,
            legacySource: isset($data['legacy_source']) && $data['legacy_source'] !== '' ? (string)$data['legacy_source'] : null,
            legacyId: isset($data['legacy_id']) && $data['legacy_id'] !== '' ? (string)$data['legacy_id'] : null,
        );
    }

    private static function normalizarOpcional(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $trimmed = trim($valor);
        return $trimmed === '' ? null : $trimmed;
    }
}
