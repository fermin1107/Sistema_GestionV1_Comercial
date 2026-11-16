<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Presupuesto Modelo de Dominio en MuranoV2.
 * Completamente desacoplado de PhpSpreadsheet y con soporte de doble estado
 * para edición, guardado y restauración.
 */
class Presupuesto implements JsonSerializable
{
    /** @var array<string, CampoEditable> */
    public array $camposEditables = [];

    /**
     * @param array<string, mixed> $cliente
     * @param array<string, mixed> $obra
     * @param array<string, mixed> $emisor
     * @param array<Tipologia> $tipologias
     * @param array<string, mixed> $totales
     * @param array<string, string> $provenance
     * @param array<string, mixed>|null $camposEditablesData
     */
    public function __construct(
        public string $numero = '',
        public ?string $fechaOriginal = null,
        public ?string $fechaNormalizada = null,
        public array $cliente = [],
        public array $obra = [],
        public array $emisor = [],
        public array $tipologias = [],
        public array $totales = [],
        public ?CondicionesComerciales $condiciones = null,
        public array $provenance = [],
        ?array $camposEditablesData = null,
        public string $estado = 'borrador',
        public ?string $fechaAlta = null,
        public string $origen = 'winproject',
        public ?GestionOperativa $gestionOperativa = null,
        public ?string $clienteId = null,
        public array $mail = ['estado' => 'no_enviado', 'fecha' => null],
        public bool $anulado = false,
        public ?string $anuladoEn = null,
        public ?string $anuladoPor = null,
        public ?string $legacySource = null,
        public ?string $legacyId = null,
        public ?int $cotizacionId = null,
        public ?int $ventaId = null,
        public ?string $convertidoEl = null
    ) {
        if ($this->clienteId !== null && !isset($this->cliente['id'])) {
            $this->cliente['id'] = $this->clienteId;
        } elseif (isset($this->cliente['id']) && $this->clienteId === null) {
            $this->clienteId = (string)$this->cliente['id'];
        }
        $this->inicializarCamposEditables($camposEditablesData);
        $this->gestionOperativa ??= GestionOperativa::crearDefecto();
    }

    public function getGestionOperativa(): GestionOperativa
    {
        if ($this->gestionOperativa === null) {
            $this->gestionOperativa = GestionOperativa::crearDefecto();
        }
        return $this->gestionOperativa;
    }

    public function getTotalPresupuesto(): float
    {
        return (float)($this->totales['total_calculado'] ?? ($this->totales['total'] ?? ($this->totales['subtotal'] ?? 0.0)));
    }

    /**
     * Determina si el presupuesto importado contiene precios económicos por tipología o componentes.
     */
    public function tienePreciosOriginalesEnTipologias(): bool
    {
        if ($this->origen === 'manual') {
            return true;
        }
        foreach ($this->tipologias as $tipologia) {
            if (($tipologia->precioUnitarioOriginal !== null && $tipologia->precioUnitarioOriginal > 0)
                || ($tipologia->precioTotalOriginal !== null && $tipologia->precioTotalOriginal > 0)
                || ($tipologia->precioUnitario !== null && $tipologia->precioUnitario > 0)
                || ($tipologia->precioTotal !== null && $tipologia->precioTotal > 0)
            ) {
                return true;
            }
            foreach ($tipologia->componentesOriginales as $comp) {
                if ($comp->precioUnitario > 0 || ($comp->subtotalOriginal !== null && $comp->subtotalOriginal > 0)) {
                    return true;
                }
            }
            foreach ($tipologia->componentes as $comp) {
                if ($comp->precioUnitario > 0 || ($comp->subtotalOriginal !== null && $comp->subtotalOriginal > 0)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function inicializarCamposEditables(?array $data = null): void
    {
        // 1. Preservar subtotal original importado de WinProject para trazabilidad
        if (!isset($this->totales['subtotal_original']) && isset($this->totales['subtotal']) && (float)$this->totales['subtotal'] > 0) {
            $this->totales['subtotal_original'] = (float)$this->totales['subtotal'];
        }

        $tienePreciosTipologias = $this->tienePreciosOriginalesEnTipologias();
        $subtotalOrig = (float)($this->totales['subtotal_original'] ?? 0);

        // Si es un presupuesto sin precios por tipología pero con subtotal global, asegurar que el subtotal inicial sea el global
        if (!$tienePreciosTipologias && $subtotalOrig > 0) {
            if (!isset($this->totales['subtotal']) || (float)$this->totales['subtotal'] <= 0) {
                $this->totales['subtotal'] = $subtotalOrig;
            }
        }

        $subtotalRaw = isset($this->totales['subtotal']) ? (float)$this->totales['subtotal'] : 0.0;
        $subtotal = $this->origen === 'cotizador' ? round($subtotalRaw, 2) : (float)ceil($subtotalRaw);
        $ivaCond = $this->totales['iva_condicion'] ?? 'Consumidor final';
        $rawAlic = $this->totales['alicuota_iva'] ?? null;
        $alicuota = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
        $descPorc = (float)($this->totales['descuento_efectivo_porcentaje'] ?? 0.0);

        $definiciones = [
            'cliente_nombre' => $this->cliente['nombre'] ?? '',
            'obra_nombre' => $this->obra['nombre'] ?? '',
            'obra_etapa' => $this->obra['etapa'] ?? '',
            'fecha' => $this->fechaNormalizada ?? '',
            'subtotal' => $subtotal,
            'iva_condicion' => $ivaCond,
            'alicuota_iva' => $alicuota,
            'descuento_efectivo_porcentaje' => $descPorc,
        ];

        foreach ($definiciones as $clave => $valorDefecto) {
            if ($data !== null && isset($data[$clave])) {
                $this->camposEditables[$clave] = CampoEditable::fromData($data[$clave], $valorDefecto);
            } else {
                $this->camposEditables[$clave] = CampoEditable::create($valorDefecto, $valorDefecto, false);
            }
        }

        // Si no tiene precios en tipologías pero sí un subtotal global importado:
        // Si el campo editable subtotal vino en 0 o coincide con el original,
        // aseguramos que su actual sea el subtotal global importado y que no aparezca como modificado.
        if (!$tienePreciosTipologias && $subtotalOrig > 0 && isset($this->camposEditables['subtotal'])) {
            $campoSub = $this->camposEditables['subtotal'];
            if ((float)$campoSub->getActual() <= 0.0 || (abs((float)$campoSub->getActual() - $subtotalOrig) < 0.001)) {
                $campoSub->setOriginal($subtotalOrig);
                $campoSub->setActual($subtotalOrig);
                $campoSub->modificado = false;
            }
        }

        $this->sincronizarDesdeCampos();
    }

    public function campo(string $nombre): CampoEditable
    {
        if (!isset($this->camposEditables[$nombre])) {
            $this->camposEditables[$nombre] = CampoEditable::create(null, null, false);
        }
        return $this->camposEditables[$nombre];
    }

    public function actualizarCampo(string $nombre, mixed $nuevoValor): void
    {
        $this->campo($nombre)->setActual($nuevoValor);
        $this->sincronizarDesdeCampos();
    }

    public function sincronizarDesdeCampos(): void
    {
        $cliNom = (string)($this->campo('cliente_nombre')->getActual() ?? '');
        $this->cliente['nombre'] = $cliNom;

        $obrNom = (string)($this->campo('obra_nombre')->getActual() ?? '');
        $obrEta = (string)($this->campo('obra_etapa')->getActual() ?? '');
        $this->obra['nombre'] = $obrNom;
        $this->obra['etapa'] = $obrEta;
        $this->obra['direccion_completa'] = trim($obrNom . ($obrEta !== '' ? ' - ' . $obrEta : ''));

        $fec = (string)($this->campo('fecha')->getActual() ?? '');
        if ($fec !== '') {
            $this->fechaNormalizada = $fec;
        }

        $subRaw = (float)($this->campo('subtotal')->getActual() ?? 0);
        $sub = $this->origen === 'cotizador' ? round($subRaw, 2) : (float)ceil($subRaw);
        $condIva = (string)($this->campo('iva_condicion')->getActual() ?? 'Consumidor final');
        $rawAlic = $this->campo('alicuota_iva')->getActual() ?? ($this->totales['alicuota_iva'] ?? null);
        $ali = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
        $rawDesc = $this->campo('descuento_efectivo_porcentaje')?->getActual() ?? ($this->totales['descuento_efectivo_porcentaje'] ?? 0.0);
        $desc = is_numeric($rawDesc) ? max(0.0, min(100.0, (float)$rawDesc)) : 0.0;

        $this->totales['subtotal'] = $sub;
        $this->totales['iva_condicion'] = $condIva;
        $this->totales['alicuota_iva'] = $ali;
        $this->totales['descuento_efectivo_porcentaje'] = $desc;

        $this->recalcularTotales();
    }

    public function recalcularTotales(): void
    {
        // Preservar subtotal original leído de WinProject / cabecera para trazabilidad
        if (!isset($this->totales['subtotal_original']) && isset($this->totales['subtotal']) && (float)$this->totales['subtotal'] > 0) {
            $this->totales['subtotal_original'] = (float)$this->totales['subtotal'];
        }

        $subtotalOriginal = (float)($this->totales['subtotal_original'] ?? 0);

        // Subtotal actual: si ya tiene un valor cargado (> 0), se preserva como precio fijo manual
        $subtotalActual = 0.0;
        if (isset($this->camposEditables['subtotal'])) {
            $subtotalActual = (float)$this->camposEditables['subtotal']->getActual();
        }
        if ($subtotalActual <= 0.0 && isset($this->totales['subtotal'])) {
            $subtotalActual = (float)$this->totales['subtotal'];
        }

        // Presupuestos originados en Cotizador conservan importes exactos en 2 decimales (sin ceil() ni +21% extra sobre Consumidor final)
        if ($this->origen === 'cotizador') {
            $subtotalCot = 0.0;
            if ($subtotalActual > 0.0) {
                $subtotalCot = round($subtotalActual, 2);
            } else {
                $sumTips = 0.0;
                foreach ($this->tipologias as $tipologia) {
                    if (!$tipologia->isEliminado() && $tipologia->precioTotal !== null && $tipologia->precioTotal > 0) {
                        $sumTips += (float)$tipologia->precioTotal;
                    }
                }
                if ($sumTips > 0.0) {
                    $subtotalCot = round($sumTips, 2);
                } elseif (isset($this->totales['subtotal'])) {
                    $subtotalCot = round((float)$this->totales['subtotal'], 2);
                }
            }

            $this->totales['subtotal'] = $subtotalCot;
            if (isset($this->camposEditables['subtotal'])) {
                $this->camposEditables['subtotal']->setActual($subtotalCot);
            }

            $rawAlic = $this->totales['alicuota_iva'] ?? null;
            $alicuota = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
            $ivaCondicion = (string)($this->totales['iva_condicion'] ?? 'Consumidor final');
            $esPlusIva = ($ivaCondicion === '+ IVA' || stripos($ivaCondicion, '+ iva') !== false || stripos($ivaCondicion, '+iva') !== false);

            $rawDescPorc = $this->campo('descuento_efectivo_porcentaje')?->getActual() ?? ($this->totales['descuento_efectivo_porcentaje'] ?? 0.0);
            $descuentoPorc = is_numeric($rawDescPorc) ? max(0.0, min(100.0, (float)$rawDescPorc)) : 0.0;
            $descCampoModificado = isset($this->camposEditables['descuento_efectivo_porcentaje']) && $this->camposEditables['descuento_efectivo_porcentaje']->isModificado();
            $subNoModificado = !isset($this->camposEditables['subtotal']) || !$this->camposEditables['subtotal']->isModificado();
            if ($descuentoPorc > 0.0) {
                $descuentoMonto = round($subtotalCot * ($descuentoPorc / 100.0), 2);
            } elseif (!$descCampoModificado && $subNoModificado && isset($this->totales['descuento_efectivo_monto']) && (float)$this->totales['descuento_efectivo_monto'] > 0.0) {
                $descuentoMonto = round((float)$this->totales['descuento_efectivo_monto'], 2);
            } else {
                $descuentoMonto = 0.0;
            }

            $baseImponible = max(0.0, round($subtotalCot - $descuentoMonto, 2));
            if ($esPlusIva) {
                $iva = round($baseImponible * $alicuota, 2);
                $total = round($baseImponible + $iva, 2);
            } else {
                $iva = 0.0;
                $total = $baseImponible;
            }

            $this->totales['base_imponible'] = $baseImponible;
            $this->totales['iva_calculado'] = $iva;
            $this->totales['descuento_efectivo_porcentaje'] = $descuentoPorc;
            $this->totales['descuento_efectivo_monto'] = $descuentoMonto;
            $this->totales['total_calculado'] = $total;
            if (!isset($this->totales['simbolo'])) {
                $this->totales['simbolo'] = '$';
            }
            if (!isset($this->totales['moneda'])) {
                $this->totales['moneda'] = 'ARS';
            }
            return;
        }

        if ($subtotalActual > 0.0) {
            // Modalidad Precio Manual Fijo: se conserva el subtotal definido por el usuario
            $subtotal = (float)ceil($subtotalActual);
            $this->totales['subtotal'] = $subtotal;
            if (isset($this->camposEditables['subtotal'])) {
                $this->camposEditables['subtotal']->setActual($subtotal);
            }
        } else {
            // Solo si no existe un subtotal cargado (> 0), calcularlo desde los ítems activos
            $subtotalCalculado = 0.0;
            foreach ($this->tipologias as $tipologia) {
                if (!$tipologia->isEliminado() && $tipologia->precioTotal !== null && $tipologia->precioTotal > 0) {
                    $subtotalCalculado += $tipologia->precioTotal;
                }
            }

            if ($subtotalCalculado > 0.0) {
                $subtotal = (float)ceil($subtotalCalculado);
            } elseif ($subtotalOriginal > 0.0) {
                $subtotal = (float)ceil($subtotalOriginal);
            } else {
                $subtotal = 0.0;
            }

            $this->totales['subtotal'] = $subtotal;
            if (isset($this->camposEditables['subtotal'])) {
                $this->camposEditables['subtotal']->setActual($subtotal);
            }
        }

        $rawAlic = $this->totales['alicuota_iva'] ?? null;
        $alicuota = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
        $ivaCondicion = (string)($this->totales['iva_condicion'] ?? 'Consumidor final');

        $esPlusIva = ($ivaCondicion === '+ IVA' || stripos($ivaCondicion, '+ iva') !== false || stripos($ivaCondicion, '+iva') !== false);
        $esConsumidorFinal = ($ivaCondicion === 'Consumidor final' || stripos($ivaCondicion, 'consumidor') !== false);

        $descuentoPorc = 0.0;
        $descuentoMonto = 0.0;

        if ($esPlusIva) {
            $iva = round($subtotal * $alicuota, 2);
            $total = (float)ceil($subtotal + $iva);
        } elseif ($esConsumidorFinal) {
            // Regla explícita Consumidor final: 21% sumado internamente al total estimado.
            // NO desglosar IVA, alícuota ni impuesto en la vista.
            $iva = 0.0;
            $baseCf = (float)ceil($subtotal * 1.21);

            $rawDesc = $this->campo('descuento_efectivo_porcentaje')?->getActual() ?? ($this->totales['descuento_efectivo_porcentaje'] ?? 0.0);
            $descuentoPorc = is_numeric($rawDesc) ? max(0.0, min(100.0, (float)$rawDesc)) : 0.0;

            if ($descuentoPorc > 0.0) {
                $descuentoMonto = round($baseCf * ($descuentoPorc / 100.0), 2);
                $total = (float)ceil($baseCf - $descuentoMonto);
            } else {
                $descuentoMonto = 0.0;
                $total = $baseCf;
            }
        } else {
            // Histórico IVA Incluido / Exento: precio final sin adición
            $iva = 0.0;
            $total = $subtotal;
        }

        $this->totales['iva_calculado'] = $iva;
        $this->totales['descuento_efectivo_porcentaje'] = $descuentoPorc;
        $this->totales['descuento_efectivo_monto'] = $descuentoMonto;
        $this->totales['total_calculado'] = $total;
        if (!isset($this->totales['simbolo'])) {
            $this->totales['simbolo'] = '$';
        }
        if (!isset($this->totales['moneda'])) {
            $this->totales['moneda'] = 'ARS';
        }
    }

    public function restaurarOriginales(): void
    {
        foreach ($this->camposEditables as $campo) {
            $campo->restore();
        }

        foreach ($this->tipologias as $tipologia) {
            $tipologia->restaurarOriginales();
        }

        $this->condiciones?->restaurarOriginales();

        $this->sincronizarDesdeCampos();
    }

    public function asignarCliente(string $clienteId, ?string $nombre = null): void
    {
        $this->clienteId = trim($clienteId);
        $this->cliente['id'] = $this->clienteId;
        if ($nombre !== null && trim($nombre) !== '') {
            $this->cliente['nombre'] = trim($nombre);
            if (isset($this->camposEditables['cliente_nombre'])) {
                $this->camposEditables['cliente_nombre']->setActual(trim($nombre));
            }
        }
    }

    public function confirmarAlta(): void
    {
        $this->estado = 'confirmado';
        $this->anulado = false;
        $this->anuladoEn = null;
        $this->anuladoPor = null;
        $this->fechaAlta = date('Y-m-d H:i:s');
    }

    public function reabrir(): void
    {
        $this->estado = 'borrador';
        $this->anulado = false;
        $this->anuladoEn = null;
        $this->anuladoPor = null;
    }

    public function anular(?string $usuario = null): void
    {
        $this->estado = 'anulado';
        $this->anulado = true;
        $this->anuladoEn = date('Y-m-d H:i:s');
        $this->anuladoPor = $usuario;
    }

    public function isConfirmado(): bool
    {
        return $this->estado === 'confirmado';
    }

    public function isBorrador(): bool
    {
        return $this->estado === 'borrador';
    }

    public function isAnulado(): bool
    {
        return $this->anulado === true;
    }

    /**
     * @return array<int, Tipologia> Tipologías activas (no eliminadas) preservando sus índices originales
     */
    public function getTipologiasActivas(): array
    {
        return array_filter($this->tipologias, fn(Tipologia $t): bool => !$t->eliminado);
    }

    /**
     * @return array<int, Tipologia> Tipologías eliminadas lógicamente preservando sus índices originales
     */
    public function getTipologiasEliminadas(): array
    {
        return array_filter($this->tipologias, fn(Tipologia $t): bool => $t->eliminado);
    }

    public function contarTipologiasActivas(): int
    {
        return count($this->getTipologiasActivas());
    }

    public function contarTipologiasEliminadas(): int
    {
        return count($this->getTipologiasEliminadas());
    }

    /**
     * Evalúa el estado de validación general del presupuesto y de cada ítem activo.
     * Centraliza las reglas de negocio para no depender exclusivamente de la vista.
     * Las tipologías eliminadas lógicamente quedan excluidas de esta evaluación.
     *
     * @return array{
     *     correcto: int,
     *     revisar: int,
     *     incompleto: int,
     *     total: int,
     *     items: array<int, array{estado: string, texto: string, clase: string}>,
     *     apto_confirmar: bool,
     *     mensaje_global: string,
     *     estado_global_clase: string
     * }
     */
    public function evaluarValidacion(): array
    {
        $resumen = [
            'correcto' => 0,
            'revisar' => 0,
            'incompleto' => 0,
            'total' => 0,
            'items' => [],
            'apto_confirmar' => true,
            'mensaje_global' => '',
            'estado_global_clase' => '',
        ];

        foreach ($this->tipologias as $idx => $t) {
            if ($t->eliminado) {
                continue;
            }
            $resumen['total']++;
            $eval = $t->evaluarEstado($this->origen);
            $resumen['items'][$idx] = $eval;
            $resumen[$eval['estado']]++;
        }

        if ($resumen['incompleto'] > 0) {
            $resumen['apto_confirmar'] = false;
            $resumen['mensaje_global'] = 'Faltan datos obligatorios para completar el presupuesto.';
            $resumen['estado_global_clase'] = 'validation-global-incompleto';
        } elseif ($resumen['revisar'] > 0) {
            $resumen['apto_confirmar'] = true;
            $resumen['mensaje_global'] = 'El presupuesto puede continuar, pero hay datos que conviene revisar.';
            $resumen['estado_global_clase'] = 'validation-global-revisar';
        } else {
            $resumen['apto_confirmar'] = true;
            $resumen['mensaje_global'] = 'El presupuesto está listo para continuar.';
            $resumen['estado_global_clase'] = 'validation-global-correcto';
        }

        return $resumen;
    }

    public function tieneItemsIncompletos(): bool
    {
        $validacion = $this->evaluarValidacion();
        return $validacion['incompleto'] > 0;
    }

    public function addTipologia(Tipologia $tipologia): void
    {
        $this->tipologias[] = $tipologia;
    }

    /**
     * @return array<Tipologia>
     */
    public function getTipologias(): array
    {
        return $this->tipologias;
    }

    public function getSubtotal(): float
    {
        return (float)($this->totales['subtotal'] ?? 0.0);
    }

    public function getTotal(): float
    {
        return $this->getTotalPresupuesto();
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    public function marcarMailEnviado(?string $isoFecha = null): void
    {
        if ($isoFecha === null) {
            $tzName = 'America/Argentina/Buenos_Aires';
            $configPath = dirname(__DIR__, 3) . '/config/app.php';
            if (file_exists($configPath)) {
                $config = require $configPath;
                if (!empty($config['app']['timezone'])) {
                    $tzName = (string)$config['app']['timezone'];
                }
            } elseif (date_default_timezone_get() !== '') {
                $tzName = date_default_timezone_get();
            }

            $timezone = new \DateTimeZone($tzName);
            $fecha = new \DateTimeImmutable('now', $timezone);
            $isoFecha = $fecha->format('Y-m-d H:i:s');
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}(?:\s+\d{2}:\d{2}:\d{2})?$/', $isoFecha)) {
            $ts = strtotime($isoFecha);
            if ($ts !== false) {
                $isoFecha = date('Y-m-d H:i:s', $ts);
            }
        }

        $this->mail = [
            'estado' => 'enviado',
            'fecha' => $isoFecha,
        ];
    }

    public function isMailEnviado(): bool
    {
        return ($this->mail['estado'] ?? '') === 'enviado';
    }

    public function getMailFecha(): ?string
    {
        return $this->mail['fecha'] ?? null;
    }

    public static function fromArray(array $data): self
    {
        $tipologias = [];
        if (!empty($data['tipologias']) && is_array($data['tipologias'])) {
            foreach ($data['tipologias'] as $tData) {
                $tipologias[] = Tipologia::fromArray($tData);
            }
        }

        $condiciones = null;
        if (!empty($data['condiciones']) && is_array($data['condiciones'])) {
            $condiciones = CondicionesComerciales::fromArray($data['condiciones']);
        }

        $fechaOrig = $data['fecha']['original'] ?? ($data['fecha_original'] ?? null);
        $fechaNorm = $data['fecha']['normalizada'] ?? ($data['fecha_normalizada'] ?? null);

        $gestionOperativa = null;
        if (!empty($data['gestion_operativa']) && is_array($data['gestion_operativa'])) {
            $gestionOperativa = GestionOperativa::fromArray($data['gestion_operativa']);
        }

        $clienteId = $data['cliente_id'] ?? ($data['cliente']['id'] ?? null);
        if ($clienteId !== null) {
            $clienteId = (string)$clienteId;
        }

        $mail = [
            'estado' => 'no_enviado',
            'fecha' => null,
        ];
        if (!empty($data['mail']) && is_array($data['mail'])) {
            $mail['estado'] = ($data['mail']['estado'] ?? '') === 'enviado' ? 'enviado' : 'no_enviado';
            $mail['fecha'] = !empty($data['mail']['fecha']) ? (string)$data['mail']['fecha'] : null;
        }

        return new self(
            numero: (string)($data['numero'] ?? ''),
            fechaOriginal: $fechaOrig,
            fechaNormalizada: $fechaNorm,
            cliente: $data['cliente'] ?? [],
            obra: $data['obra'] ?? [],
            emisor: $data['emisor'] ?? [],
            tipologias: $tipologias,
            totales: $data['totales'] ?? [],
            condiciones: $condiciones,
            provenance: $data['provenance'] ?? [],
            camposEditablesData: $data['campos_editables'] ?? null,
            estado: (string)($data['estado'] ?? 'borrador'),
            fechaAlta: $data['fecha_alta'] ?? ($data['fechaAlta'] ?? null),
            origen: (string)($data['origen'] ?? 'winproject'),
            gestionOperativa: $gestionOperativa,
            clienteId: $clienteId,
            mail: $mail,
            anulado: !empty($data['anulado']),
            anuladoEn: $data['anulado_en'] ?? ($data['anuladoEn'] ?? null),
            anuladoPor: $data['anulado_por'] ?? ($data['anuladoPor'] ?? null),
            legacySource: $data['legacy_source'] ?? null,
            legacyId: $data['legacy_id'] ?? null,
            cotizacionId: isset($data['cotizacion_id']) && $data['cotizacion_id'] !== '' ? (int)$data['cotizacion_id'] : null,
            ventaId: isset($data['venta_id']) && $data['venta_id'] !== '' ? (int)$data['venta_id'] : null,
            convertidoEl: $data['convertido_el'] ?? null
        );
    }

    public function toArray(): array
    {
        $camposArray = [];
        foreach ($this->camposEditables as $k => $campo) {
            $camposArray[$k] = $campo->toArray();
        }

        return [
            'numero' => $this->numero,
            'estado' => $this->estado,
            'anulado' => $this->anulado,
            'anulado_en' => $this->anuladoEn,
            'anulado_por' => $this->anuladoPor,
            'fecha_alta' => $this->fechaAlta,
            'origen' => $this->origen,
            'legacy_source' => $this->legacySource,
            'legacy_id' => $this->legacyId,
            'cotizacion_id' => $this->cotizacionId,
            'venta_id' => $this->ventaId,
            'convertido_el' => $this->convertidoEl,
            'cliente_id' => $this->clienteId,
            'fecha' => [
                'original' => $this->fechaOriginal,
                'normalizada' => $this->fechaNormalizada,
            ],
            'cliente' => $this->cliente,
            'obra' => $this->obra,
            'emisor' => $this->emisor,
            'tipologias' => array_map(fn(Tipologia $t) => $t->toArray(), $this->tipologias),
            'totales' => $this->totales,
            'condiciones' => $this->condiciones?->toArray(),
            'provenance' => $this->provenance,
            'campos_editables' => $camposArray,
            'gestion_operativa' => $this->getGestionOperativa()->toArray(),
            'mail' => [
                'estado' => $this->mail['estado'] ?? 'no_enviado',
                'fecha' => $this->mail['fecha'] ?? null,
            ],
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
