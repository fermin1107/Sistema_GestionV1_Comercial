<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Domain;

/**
 * FacturaAdjunta
 *
 * Modelo de dominio para facturas adjuntas en MuranoV2.
 * En la versión V1 se vincula una única factura PDF por presupuesto confirmado.
 *
 * Compatible tanto con registros históricos tolerantes (metadatos fiscales nulos)
 * como con nuevas cargas estrictas.
 */
class FacturaAdjunta
{
    public function __construct(
        public string $id,
        public string $presupuestoId,
        public string $archivo,
        public string $nombreOriginal,
        public string $fechaAdjuntado,
        public ?string $observacion = null,
        public string $creadoEn = '',
        public string $actualizadoEn = '',
        public ?string $numeroFactura = null,
        public ?string $fechaFactura = null,
        public ?float $montoFacturado = null,
        public ?string $nombreArchivoOriginal = null,
        public ?string $nombreArchivoGuardado = null,
        public ?int $tamanioBytes = null,
        public ?string $observaciones = null,
        public ?string $fechaAlta = null,
        public ?string $usuarioAlta = null
    ) {
        if ($this->creadoEn === '') {
            $this->creadoEn = date('c');
        }
        if ($this->actualizadoEn === '') {
            $this->actualizadoEn = date('c');
        }

        // Sincronización canónica de propiedades y alias
        $this->nombreArchivoOriginal = $this->nombreArchivoOriginal ?? $this->nombreOriginal;
        $this->nombreArchivoGuardado = $this->nombreArchivoGuardado ?? $this->archivo;
        $this->observaciones = $this->observaciones ?? $this->observacion;
        $this->observacion = $this->observaciones;
        $this->fechaAlta = $this->fechaAlta ?? $this->fechaAdjuntado;
    }

    /**
     * Factoría estática para crear un registro de Factura Adjunta.
     *
     * @param bool $validarFiscales Si es true, exige validación estricta de numero, fecha y monto (nuevas cargas).
     */
    public static function crear(
        string $presupuestoId,
        string $archivo,
        string $nombreOriginal,
        ?string $observacion = null,
        ?string $id = null,
        ?string $numeroFactura = null,
        ?string $fechaFactura = null,
        ?float $montoFacturado = null,
        ?int $tamanioBytes = null,
        ?string $usuarioAlta = null,
        bool $validarFiscales = false
    ): self {
        $cleanPresupuestoId = trim($presupuestoId);
        if ($cleanPresupuestoId === '') {
            throw new \InvalidArgumentException('El identificador de presupuesto es obligatorio.');
        }

        $cleanArchivo = trim($archivo);
        if ($cleanArchivo === '') {
            throw new \InvalidArgumentException('El nombre de archivo es obligatorio.');
        }

        // Validación estricta solo para nuevas cargas cuando se exige validación fiscal
        if ($validarFiscales) {
            if ($numeroFactura === null || trim($numeroFactura) === '') {
                throw new \InvalidArgumentException('El número de factura es obligatorio para nuevas cargas.');
            }
            if ($fechaFactura === null || trim($fechaFactura) === '') {
                throw new \InvalidArgumentException('La fecha de factura es obligatoria para nuevas cargas.');
            }
            if ($montoFacturado === null || $montoFacturado < 0) {
                throw new \InvalidArgumentException('El monto facturado debe ser un valor numérico mayor o igual a cero.');
            }
        }

        $facturaId = $id !== null && trim($id) !== ''
            ? trim($id)
            : 'fac_' . bin2hex(random_bytes(5));

        $ahora = date('c');
        $nombreOrigLimpio = trim($nombreOriginal) !== '' ? trim($nombreOriginal) : $cleanArchivo;
        $obsLimpia = $observacion !== null && trim($observacion) !== '' ? trim($observacion) : null;

        return new self(
            id: $facturaId,
            presupuestoId: $cleanPresupuestoId,
            archivo: $cleanArchivo,
            nombreOriginal: $nombreOrigLimpio,
            fechaAdjuntado: $ahora,
            observacion: $obsLimpia,
            creadoEn: $ahora,
            actualizadoEn: $ahora,
            numeroFactura: $numeroFactura !== null && trim($numeroFactura) !== '' ? trim($numeroFactura) : null,
            fechaFactura: $fechaFactura !== null && trim($fechaFactura) !== '' ? trim($fechaFactura) : null,
            montoFacturado: $montoFacturado,
            nombreArchivoOriginal: $nombreOrigLimpio,
            nombreArchivoGuardado: $cleanArchivo,
            tamanioBytes: $tamanioBytes,
            observaciones: $obsLimpia,
            fechaAlta: $ahora,
            usuarioAlta: $usuarioAlta
        );
    }

    /**
     * Actualiza el archivo asociado a la factura (reemplazo).
     */
    public function actualizarArchivo(
        string $nuevoArchivo,
        string $nuevoNombreOriginal,
        ?string $observacion = null,
        ?int $nuevoTamanioBytes = null
    ): void {
        $this->archivo = trim($nuevoArchivo);
        $this->nombreArchivoGuardado = $this->archivo;
        $this->nombreOriginal = trim($nuevoNombreOriginal) !== '' ? trim($nuevoNombreOriginal) : trim($nuevoArchivo);
        $this->nombreArchivoOriginal = $this->nombreOriginal;
        if ($observacion !== null) {
            $this->observacion = trim($observacion) !== '' ? trim($observacion) : null;
            $this->observaciones = $this->observacion;
        }
        if ($nuevoTamanioBytes !== null) {
            $this->tamanioBytes = $nuevoTamanioBytes;
        }
        $this->actualizadoEn = date('c');
    }

    /**
     * Actualiza únicamente las observaciones de la factura.
     */
    public function actualizarObservacion(?string $observacion): void
    {
        $this->observacion = $observacion !== null && trim($observacion) !== '' ? trim($observacion) : null;
        $this->observaciones = $this->observacion;
        $this->actualizadoEn = date('c');
    }

    /**
     * Actualiza metadatos fiscales.
     */
    public function actualizarDatosFiscales(
        ?string $numeroFactura,
        ?string $fechaFactura,
        ?float $montoFacturado
    ): void {
        $this->numeroFactura = $numeroFactura !== null && trim($numeroFactura) !== '' ? trim($numeroFactura) : null;
        $this->fechaFactura = $fechaFactura !== null && trim($fechaFactura) !== '' ? trim($fechaFactura) : null;
        $this->montoFacturado = $montoFacturado;
        $this->actualizadoEn = date('c');
    }

    /**
     * Serializa la entidad a array asociativo para almacenamiento.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                       => $this->id,
            'presupuesto_id'           => $this->presupuestoId,
            'archivo'                  => $this->archivo,
            'nombre_original'          => $this->nombreOriginal,
            'fecha_adjuntado'          => $this->fechaAdjuntado,
            'observacion'              => $this->observacion,
            'creado_en'                => $this->creadoEn,
            'actualizado_en'           => $this->actualizadoEn,
            'numero_factura'           => $this->numeroFactura,
            'fecha_factura'            => $this->fechaFactura,
            'monto_facturado'          => $this->montoFacturado,
            'nombre_archivo_original'  => $this->nombreArchivoOriginal,
            'nombre_archivo_guardado'  => $this->nombreArchivoGuardado,
            'tamanio_bytes'            => $this->tamanioBytes,
            'observaciones'            => $this->observaciones,
            'fecha_alta'               => $this->fechaAlta,
            'usuario_alta'             => $this->usuarioAlta,
        ];
    }

    /**
     * Hidrata la entidad a partir de un array asociativo.
     * Tolerante con registros históricos (numero_factura, fecha_factura y monto_facturado nulos).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $archivo = (string)($data['archivo'] ?? ($data['nombre_archivo_guardado'] ?? ($data['archivo_path'] ?? '')));
        $nombreOriginal = (string)($data['nombre_original'] ?? ($data['nombre_archivo_original'] ?? $archivo));
        $observacion = isset($data['observacion']) && $data['observacion'] !== ''
            ? (string)$data['observacion']
            : (isset($data['observaciones']) && $data['observaciones'] !== '' ? (string)$data['observaciones'] : null);

        $numeroFactura = isset($data['numero_factura']) && trim((string)$data['numero_factura']) !== ''
            ? trim((string)$data['numero_factura'])
            : (isset($data['numeroFactura']) && trim((string)$data['numeroFactura']) !== '' ? trim((string)$data['numeroFactura']) : null);

        $fechaFactura = isset($data['fecha_factura']) && trim((string)$data['fecha_factura']) !== ''
            ? trim((string)$data['fecha_factura'])
            : (isset($data['fechaFactura']) && trim((string)$data['fechaFactura']) !== '' ? trim((string)$data['fechaFactura']) : null);

        $montoFacturado = isset($data['monto_facturado']) && $data['monto_facturado'] !== null && $data['monto_facturado'] !== ''
            ? (float)$data['monto_facturado']
            : (isset($data['montoFacturado']) && $data['montoFacturado'] !== null && $data['montoFacturado'] !== '' ? (float)$data['montoFacturado'] : null);

        $tamanioBytes = isset($data['tamanio_bytes']) && $data['tamanio_bytes'] !== null
            ? (int)$data['tamanio_bytes']
            : (isset($data['tamanioBytes']) && $data['tamanioBytes'] !== null ? (int)$data['tamanioBytes'] : null);

        $usuarioAlta = isset($data['usuario_alta']) && trim((string)$data['usuario_alta']) !== ''
            ? (string)$data['usuario_alta']
            : (isset($data['usuarioAlta']) && trim((string)$data['usuarioAlta']) !== '' ? (string)$data['usuarioAlta'] : null);

        return new self(
            id: (string)($data['id'] ?? ''),
            presupuestoId: (string)($data['presupuesto_id'] ?? ($data['presupuestoId'] ?? '')),
            archivo: $archivo,
            nombreOriginal: $nombreOriginal,
            fechaAdjuntado: (string)($data['fecha_adjuntado'] ?? ($data['fecha_alta'] ?? date('c'))),
            observacion: $observacion,
            creadoEn: (string)($data['creado_en'] ?? ($data['created_at'] ?? date('c'))),
            actualizadoEn: (string)($data['actualizado_en'] ?? ($data['updated_at'] ?? date('c'))),
            numeroFactura: $numeroFactura,
            fechaFactura: $fechaFactura,
            montoFacturado: $montoFacturado,
            nombreArchivoOriginal: $nombreOriginal,
            nombreArchivoGuardado: $archivo,
            tamanioBytes: $tamanioBytes,
            observaciones: $observacion,
            fechaAlta: (string)($data['fecha_alta'] ?? ($data['fecha_adjuntado'] ?? date('c'))),
            usuarioAlta: $usuarioAlta
        );
    }
}
