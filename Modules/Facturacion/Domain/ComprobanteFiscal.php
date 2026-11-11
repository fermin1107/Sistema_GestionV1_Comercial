<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Domain;

use InvalidArgumentException;

/**
 * ComprobanteFiscal
 *
 * Entidad de dominio raíz para el módulo central de Facturación.
 * Representa cualquier comprobante fiscal o documental del sistema,
 * con origen polimórfico (Presupuesto, Venta, Manual) y preparado para
 * facturación electrónica AFIP / ARCA (Factura A/B/C, NC, ND).
 */
class ComprobanteFiscal
{
    /** @var array<ComprobanteItem> */
    public array $items = [];

    public function __construct(
        public ?int $id = null,
        public int $empresaId = 1,
        public ?string $legacySource = null,
        public ?string $legacyId = null,
        public string $origenTipo = 'manual', // 'presupuesto', 'venta', 'manual'
        public ?int $presupuestoId = null,
        public ?int $ventaId = null,
        public ?int $clienteId = null,
        public ?string $clienteNombre = null,
        public ?string $clienteCuit = null,
        public ?string $clienteCondicionIva = null,
        public string $tipoComprobante = 'comprobante_adjunto', // 'factura_a', 'factura_b', 'factura_c', 'nota_credito_a', etc.
        public ?string $letra = null,
        public ?int $codigoAfip = null,
        public ?int $puntoVenta = null,
        public ?int $numeroComprobante = null,
        public ?string $fechaEmision = null,
        public int $concepto = 1, // 1: Productos, 2: Servicios, 3: Productos y Servicios
        public string $moneda = 'ARS',
        public float $cotizacion = 1.0,
        public float $subtotalNeto = 0.0,
        public float $ivaTotal = 0.0,
        public float $otrosTributos = 0.0,
        public float $total = 0.0,
        public string $estadoComercial = 'emitido', // 'borrador', 'emitido', 'anulado'
        public string $estadoFiscal = 'no_aplica',  // 'no_aplica', 'pendiente', 'autorizado', 'rechazado'
        public ?int $comprobanteAsociadoId = null,
        public ?string $cae = null,
        public ?string $caeVencimiento = null,
        public ?string $codigoBarras = null,
        public ?string $qrData = null,
        public ?string $arcaResultado = null,
        public ?string $arcaMotivosRechazo = null,
        public string $archivoPath = '',
        public ?string $xmlPath = null,
        public string $nombreOriginal = '',
        public int $tamanioBytes = 0,
        public ?string $observacion = null,
        public ?string $clienteSnapshotJson = null,
        public ?string $empresaSnapshotJson = null,
        public ?string $totalesSnapshotJson = null,
        public ?string $detalleSnapshotJson = null,
        public ?int $usuarioId = null,
        public ?string $usuarioNombre = null,
        public ?string $anuladoEl = null,
        public ?string $anuladoPor = null,
        public ?string $motivoAnulacion = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
        array $items = []
    ) {
        $this->items = $items;
        $this->validarReglasOrigen();
    }

    /**
     * Valida la coherencia relacional según el origen.
     */
    public function validarReglasOrigen(): void
    {
        $origen = strtolower($this->origenTipo);
        if ($origen === 'presupuesto') {
            if ($this->presupuestoId === null) {
                throw new InvalidArgumentException('Un comprobante con origen presupuesto debe indicar presupuesto_id.');
            }
            if ($this->ventaId !== null) {
                throw new InvalidArgumentException('Un comprobante con origen presupuesto no puede poseer venta_id.');
            }
        } elseif ($origen === 'venta') {
            if ($this->ventaId === null) {
                throw new InvalidArgumentException('Un comprobante con origen venta debe indicar venta_id.');
            }
            if ($this->presupuestoId !== null) {
                throw new InvalidArgumentException('Un comprobante con origen venta no puede poseer presupuesto_id.');
            }
        } elseif ($origen === 'manual') {
            if ($this->presupuestoId !== null || $this->ventaId !== null) {
                throw new InvalidArgumentException('Un comprobante manual no debe poseer presupuesto_id ni venta_id.');
            }
        } else {
            throw new InvalidArgumentException("Origen desconocido: {$this->origenTipo}");
        }
    }

    /**
     * Agrega un ítem al comprobante y recalcula totales si no están fijados.
     */
    public function agregarItem(ComprobanteItem $item): void
    {
        $this->items[] = $item;
    }

    /**
     * Recalcula totales a partir de la lista de ítems.
     */
    public function recalcularTotalesDesdeItems(): void
    {
        $neto = 0.0;
        $iva = 0.0;
        foreach ($this->items as $item) {
            $neto += $item->subtotalNeto;
            $iva += $item->importeIva;
        }
        $this->subtotalNeto = round($neto, 2);
        $this->ivaTotal = round($iva, 2);
        $this->total = round($this->subtotalNeto + $this->ivaTotal + $this->otrosTributos, 2);
    }

    /**
     * Anula el comprobante registrando auditoría.
     */
    public function anular(string $usuario, string $motivo): void
    {
        $this->estadoComercial = 'anulado';
        $this->anuladoEl = date('Y-m-d H:i:s');
        $this->anuladoPor = $usuario;
        $this->motivoAnulacion = $motivo;
    }

    public function esPresupuesto(): bool
    {
        return $this->origenTipo === 'presupuesto';
    }

    public function esVenta(): bool
    {
        return $this->origenTipo === 'venta';
    }

    public function esManual(): bool
    {
        return $this->origenTipo === 'manual';
    }

    public function esNotaCredito(): bool
    {
        return str_contains($this->tipoComprobante, 'nota_credito');
    }

    public function esNotaDebito(): bool
    {
        return str_contains($this->tipoComprobante, 'nota_debito');
    }

    /**
     * Convierte la entidad a un objeto compatible FacturaAdjunta para mantener
     * compatibilidad 100% con los controladores, vistas y contratos previos.
     */
    public function toFacturaAdjunta(): FacturaAdjunta
    {
        return new FacturaAdjunta(
            id: $this->legacyId ?? (string)$this->id,
            presupuestoId: (string)($this->presupuestoId ?? ''),
            archivo: $this->archivoPath,
            nombreOriginal: $this->nombreOriginal,
            fechaAdjuntado: $this->fechaEmision ?? $this->createdAt ?? date('Y-m-d H:i:s'),
            observacion: $this->observacion,
            creadoEn: $this->createdAt ?? date('c'),
            actualizadoEn: $this->updatedAt ?? date('c'),
            numeroFactura: $this->numeroComprobante !== null ? (string)$this->numeroComprobante : null,
            fechaFactura: $this->fechaEmision,
            montoFacturado: $this->total,
            nombreArchivoOriginal: $this->nombreOriginal,
            nombreArchivoGuardado: $this->archivoPath,
            tamanioBytes: $this->tamanioBytes,
            observaciones: $this->observacion,
            fechaAlta: $this->createdAt,
            usuarioAlta: $this->usuarioNombre
        );
    }

    public static function fromArray(array $data, array $items = []): self
    {
        return new self(
            id: isset($data['id']) ? (int)$data['id'] : null,
            empresaId: (int)($data['empresa_id'] ?? 1),
            legacySource: $data['legacy_source'] ?? null,
            legacyId: $data['legacy_id'] ?? null,
            origenTipo: (string)($data['origen_tipo'] ?? 'manual'),
            presupuestoId: !empty($data['presupuesto_id']) ? (int)$data['presupuesto_id'] : null,
            ventaId: !empty($data['venta_id']) ? (int)$data['venta_id'] : null,
            clienteId: !empty($data['cliente_id']) ? (int)$data['cliente_id'] : null,
            clienteNombre: $data['cliente_nombre'] ?? null,
            clienteCuit: $data['cliente_cuit'] ?? null,
            clienteCondicionIva: $data['cliente_condicion_iva'] ?? null,
            tipoComprobante: (string)($data['tipo_comprobante'] ?? 'comprobante_adjunto'),
            letra: $data['letra'] ?? null,
            codigoAfip: isset($data['codigo_afip']) ? (int)$data['codigo_afip'] : null,
            puntoVenta: isset($data['punto_venta']) ? (int)$data['punto_venta'] : null,
            numeroComprobante: isset($data['numero_comprobante']) ? (int)$data['numero_comprobante'] : null,
            fechaEmision: $data['fecha_emision'] ?? null,
            concepto: (int)($data['concepto'] ?? 1),
            moneda: (string)($data['moneda'] ?? 'ARS'),
            cotizacion: (float)($data['cotizacion'] ?? 1.0),
            subtotalNeto: (float)($data['subtotal_neto'] ?? 0.0),
            ivaTotal: (float)($data['iva_total'] ?? 0.0),
            otrosTributos: (float)($data['otros_tributos'] ?? 0.0),
            total: (float)($data['total'] ?? 0.0),
            estadoComercial: (string)($data['estado_comercial'] ?? 'emitido'),
            estadoFiscal: (string)($data['estado_fiscal'] ?? 'no_aplica'),
            comprobanteAsociadoId: !empty($data['comprobante_asociado_id']) ? (int)$data['comprobante_asociado_id'] : null,
            cae: $data['cae'] ?? null,
            caeVencimiento: $data['cae_vencimiento'] ?? null,
            codigoBarras: $data['codigo_barras'] ?? null,
            qrData: $data['qr_data'] ?? null,
            arcaResultado: $data['arca_resultado'] ?? null,
            arcaMotivosRechazo: $data['arca_motivos_rechazo'] ?? null,
            archivoPath: (string)($data['archivo_path'] ?? ''),
            xmlPath: $data['xml_path'] ?? null,
            nombreOriginal: (string)($data['nombre_original'] ?? ''),
            tamanioBytes: (int)($data['tamanio_bytes'] ?? 0),
            observacion: $data['observacion'] ?? null,
            clienteSnapshotJson: $data['cliente_snapshot_json'] ?? null,
            empresaSnapshotJson: $data['empresa_snapshot_json'] ?? null,
            totalesSnapshotJson: $data['totales_snapshot_json'] ?? null,
            detalleSnapshotJson: $data['detalle_snapshot_json'] ?? null,
            usuarioId: !empty($data['usuario_id']) ? (int)$data['usuario_id'] : null,
            usuarioNombre: $data['usuario_nombre'] ?? null,
            anuladoEl: $data['anulado_el'] ?? null,
            anuladoPor: $data['anulado_por'] ?? null,
            motivoAnulacion: $data['motivo_anulacion'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
            items: $items
        );
    }
}
