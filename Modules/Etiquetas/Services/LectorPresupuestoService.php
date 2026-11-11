<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas\Services;

use App\Modules\Etiquetas\Domain\ItemEtiqueta;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

/**
 * LectorPresupuestoService
 *
 * Consume datos existentes de Presupuestos de forma estrictamente de solo lectura,
 * abstrayendo al módulo Etiquetas de la persistencia subyacente.
 */
class LectorPresupuestoService
{
    private PresupuestoRepositoryInterface $presupuestoRepository;

    public function __construct(?PresupuestoRepositoryInterface $repo = null)
    {
        $this->presupuestoRepository = $repo ?? new MySqlPresupuestoRepository();
    }

    /**
     * Obtiene el presupuesto por su número / ID.
     */
    public function obtenerPresupuesto(string $numeroOId): ?Presupuesto
    {
        return $this->presupuestoRepository->getById(trim($numeroOId));
    }

    /**
     * Mapea y normaliza las tipologías activas del presupuesto a DTOs de ItemEtiqueta.
     *
     * @return array<int, ItemEtiqueta>
     */
    public function obtenerItemsParaEtiquetas(Presupuesto $presupuesto): array
    {
        $items = [];
        $clienteNombre = $this->resolverNombreCliente($presupuesto);
        $obraNombre = trim((string)($presupuesto->obra['nombre'] ?? ($presupuesto->obra['direccion'] ?? '—')));
        $numeroPresupuesto = $presupuesto->numero;

        $tipologias = $presupuesto->getTipologiasActivas();
        $posicionIndex = 1;

        foreach ($tipologias as $idx => $tipologia) {
            // Resolver código de posición: si viene un código como V01 o P02 se usa, si no, se genera correlativo
            $codigoPosicion = $this->resolverCodigoPosicion($tipologia, $posicionIndex);
            $tipoResumido = $this->resolverTipoResumido($tipologia);
            $medidas = $this->resolverMedidas($tipologia);
            $linea = trim((string)($tipologia->linea ?? 'Módena'));
            $color = trim((string)($tipologia->color ?? 'Blanco'));
            $vidrio = trim((string)($tipologia->vidrio ?? '—'));
            $cantidad = max(1, (int)$tipologia->cantidad);
            $observaciones = trim((string)($tipologia->observaciones ?? ''));

            $items[] = new ItemEtiqueta(
                indice: (int)$idx,
                codigoPosicion: $codigoPosicion,
                tipoResumido: $tipoResumido,
                medidas: $medidas,
                linea: $linea,
                color: $color,
                vidrio: $vidrio,
                cliente: $clienteNombre,
                obra: $obraNombre,
                numeroPresupuesto: $numeroPresupuesto,
                cantidadPresupuesto: $cantidad,
                cantidadEtiquetas: $cantidad,
                observaciones: $observaciones !== '' ? $observaciones : null
            );

            $posicionIndex++;
        }

        return $items;
    }

    private function resolverNombreCliente(Presupuesto $p): string
    {
        $c = $p->cliente;
        if (!empty($c['nombre'])) {
            return trim((string)$c['nombre']);
        }
        if (!empty($c['razon_social'])) {
            return trim((string)$c['razon_social']);
        }
        if (!empty($c['nombre_o_razon_social'])) {
            return trim((string)$c['nombre_o_razon_social']);
        }
        return 'Cliente';
    }

    /**
     * Resuelve el código original de tipología / posición.
     *
     * Regla obligatoria:
     * El identificador principal debe ser el código original proveniente del presupuesto / WinProject
     * (ej: A, B, C, D, #07, etc.).
     * Prohibido generar códigos sintéticos como V01, V02, P01 ni recalcular letras.
     */
    private function resolverCodigoPosicion(Tipologia $t, int $secuencia): string
    {
        // 1. Campos de codificación original / WinProject
        $candidatos = [
            $t->camposCustom['codigo_tipologia'] ?? null,
            $t->camposCustom['posicion_original'] ?? null,
            $t->camposCustom['codigo_winproject'] ?? null,
            $t->camposCustom['tipologia'] ?? null,
            $t->campo('codigo')?->getActual(),
            $t->codigo,
            $t->campo('posicion')?->getActual(),
            $t->camposCustom['posicion'] ?? null,
        ];

        foreach ($candidatos as $c) {
            $val = trim((string)($c ?? ''));
            if ($val !== '') {
                return strtoupper($val);
            }
        }

        // Si no vino código explícito en la tipología importada, usar el número ordinal con prefijo '#' (ej. #07)
        return sprintf('#%02d', $secuencia);
    }

    private function resolverTipoResumido(Tipologia $t): string
    {
        $tipo = trim((string)($t->tipoAbertura ?? ''));
        if ($tipo !== '') {
            return $tipo;
        }
        $desc = trim($t->descripcionOriginal);
        if ($desc !== '') {
            $primeraLinea = explode("\n", $desc)[0] ?? $desc;
            return mb_substr($primeraLinea, 0, 32);
        }
        return 'Abertura Estándar';
    }

    private function resolverMedidas(Tipologia $t): string
    {
        if ($t->anchoMm !== null && $t->altoMm !== null) {
            return sprintf('%d × %d mm', $t->anchoMm, $t->altoMm);
        }

        $ancho = $t->anchoNormalizado ?? $t->anchoOriginal;
        $alto = $t->altoNormalizado ?? $t->altoOriginal;

        if ($ancho !== null && $alto !== null) {
            $anchoStr = is_numeric($ancho) ? (string)(float)$ancho : trim((string)$ancho);
            $altoStr = is_numeric($alto) ? (string)(float)$alto : trim((string)$alto);
            return sprintf('%s × %s', $anchoStr, $altoStr);
        }

        return '—';
    }
}
