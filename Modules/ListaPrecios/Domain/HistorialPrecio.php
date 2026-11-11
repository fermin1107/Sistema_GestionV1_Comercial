<?php

declare(strict_types=1);

namespace App\Modules\ListaPrecios\Domain;

/**
 * Entidad HistorialPrecio
 *
 * Registra cada cambio de precio individual de un concepto de forma desacoplada
 * del registro principal, garantizando trazabilidad y auditoría histórica
 * tanto para Precio Público como para Precio Empresa.
 */
class HistorialPrecio implements \JsonSerializable
{
    public function __construct(
        public string $id,
        public string $articuloId,
        public ?float $precioAnterior,
        public float $precioNuevo,
        public string $fecha,
        public string $usuario = 'sistema',
        public ?string $motivo = null,
        public string $tarifa = 'general', // 'general', 'publico', 'empresa', 'ambos'
        public ?float $precioEmpresaAnterior = null,
        public ?float $precioEmpresaNuevo = null
    ) {}

    public static function crear(
        string $articuloId,
        ?float $precioAnterior,
        float $precioNuevo,
        string $usuario = 'usuario',
        ?string $motivo = null,
        string $tarifa = 'general',
        ?float $precioEmpresaAnterior = null,
        ?float $precioEmpresaNuevo = null
    ): self {
        return new self(
            id: 'hp_' . bin2hex(random_bytes(6)),
            articuloId: $articuloId,
            precioAnterior: $precioAnterior !== null ? round($precioAnterior, 2) : null,
            precioNuevo: round($precioNuevo, 2),
            fecha: date('Y-m-d H:i:s'),
            usuario: trim($usuario) !== '' ? trim($usuario) : 'sistema',
            motivo: $motivo,
            tarifa: $tarifa,
            precioEmpresaAnterior: $precioEmpresaAnterior !== null ? round($precioEmpresaAnterior, 2) : null,
            precioEmpresaNuevo: $precioEmpresaNuevo !== null ? round($precioEmpresaNuevo, 2) : null
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ('hp_' . bin2hex(random_bytes(6)))),
            articuloId: (string)($data['articulo_id'] ?? ''),
            precioAnterior: isset($data['precio_anterior']) && $data['precio_anterior'] !== null ? (float)$data['precio_anterior'] : null,
            precioNuevo: (float)($data['precio_nuevo'] ?? 0.0),
            fecha: (string)($data['fecha'] ?? date('Y-m-d H:i:s')),
            usuario: (string)($data['usuario'] ?? 'sistema'),
            motivo: isset($data['motivo']) && is_string($data['motivo']) ? $data['motivo'] : null,
            tarifa: (string)($data['tarifa'] ?? 'general'),
            precioEmpresaAnterior: isset($data['precio_empresa_anterior']) && $data['precio_empresa_anterior'] !== null ? (float)$data['precio_empresa_anterior'] : null,
            precioEmpresaNuevo: isset($data['precio_empresa_nuevo']) && $data['precio_empresa_nuevo'] !== null ? (float)$data['precio_empresa_nuevo'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                      => $this->id,
            'articulo_id'             => $this->articuloId,
            'precio_anterior'         => $this->precioAnterior,
            'precio_nuevo'            => $this->precioNuevo,
            'tarifa'                  => $this->tarifa,
            'precio_empresa_anterior' => $this->precioEmpresaAnterior,
            'precio_empresa_nuevo'    => $this->precioEmpresaNuevo,
            'fecha'                   => $this->fecha,
            'usuario'                 => $this->usuario,
            'motivo'                  => $this->motivo,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
