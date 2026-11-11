<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas\Services;

use App\Modules\Etiquetas\Domain\FormatoEtiqueta;
use App\Modules\Etiquetas\Domain\ItemEtiqueta;

/**
 * GeneradorGrillaService
 *
 * Expande las cantidades de etiquetas solicitadas y organiza la distribución
 * en páginas de hojas A4 según las especificaciones del formato Húsares H34165.
 */
class GeneradorGrillaService
{
    /**
     * Expande los ítems según la cantidad seleccionada y los agrupa en pliegos de páginas A4.
     *
     * @param array<int, array{item: ItemEtiqueta, cantidad: int}> $seleccion
     * @return array{
     *     paginas: array<int, array<int, ItemEtiqueta|null>>,
     *     totalEtiquetas: int,
     *     totalHojas: int,
     *     formato: FormatoEtiqueta
     * }
     */
    public function armarGrillaA4(array $seleccion, ?FormatoEtiqueta $formato = null): array
    {
        $formato ??= FormatoEtiqueta::crearH34165();
        $capacidadPorHoja = $formato->getTotalPorHoja(); // 65 para H34165

        // 1. Expandir lista lineal de etiquetas individuales
        $listaPlana = [];
        foreach ($seleccion as $entry) {
            /** @var ItemEtiqueta $it */
            $it = $entry['item'];
            $cantidad = max(0, (int)$entry['cantidad']);

            for ($i = 0; $i < $cantidad; $i++) {
                $listaPlana[] = $it;
            }
        }

        $totalEtiquetas = count($listaPlana);
        if ($totalEtiquetas === 0) {
            return [
                'paginas'        => [],
                'totalEtiquetas' => 0,
                'totalHojas'     => 0,
                'formato'        => $formato,
            ];
        }

        // 2. Fragmentar en pliegos/hojas de exactamente $capacidadPorHoja celdas
        $paginas = [];
        $chunks = array_chunk($listaPlana, $capacidadPorHoja);

        foreach ($chunks as $chunk) {
            // Rellenar con null las posiciones vacías de la última hoja para mantener la grilla estable
            $celdas = $chunk;
            $faltantes = $capacidadPorHoja - count($celdas);
            for ($f = 0; $f < $faltantes; $f++) {
                $celdas[] = null;
            }
            $paginas[] = $celdas;
        }

        return [
            'paginas'        => $paginas,
            'totalEtiquetas' => $totalEtiquetas,
            'totalHojas'     => count($paginas),
            'formato'        => $formato,
        ];
    }

    /**
     * Expande los ítems según la cantidad seleccionada para impresión continua en rollo.
     * Genera una entrada por cada unidad física seleccionada, permitiendo avanzar automáticamente
     * de una a otra en la impresora térmica o de rollo.
     *
     * @param array<int, array{item: ItemEtiqueta, cantidad: int}> $seleccion
     * @return array{
     *     etiquetas: array<int, array{item: ItemEtiqueta, copia: int, totalCopias: int}>,
     *     totalEtiquetas: int
     * }
     */
    public function armarListaRollo(array $seleccion): array
    {
        $etiquetas = [];
        foreach ($seleccion as $entry) {
            /** @var ItemEtiqueta $it */
            $it = $entry['item'];
            $cantidad = max(0, (int)$entry['cantidad']);

            for ($i = 1; $i <= $cantidad; $i++) {
                $etiquetas[] = [
                    'item'        => $it,
                    'copia'       => $i,
                    'totalCopias' => $cantidad,
                ];
            }
        }

        return [
            'etiquetas'      => $etiquetas,
            'totalEtiquetas' => count($etiquetas),
        ];
    }
}

