<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Integrations\WinProject;

use App\Modules\Presupuestos\Domain\Componente;
use App\Modules\Presupuestos\Domain\CondicionesComerciales;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;

/**
 * WinProjectParser
 *
 * Interpreta la estructura semántica de presupuestos exportados por WinProject
 * a partir de la información leída por WinProjectReader y genera el modelo de
 * dominio oficial de MuranoV2.
 *
 * Registra para cada campo su procedencia:
 * - 'leido': dato textual leído tal cual de la celda de Excel.
 * - 'normalizado': dato transformado/corregido a unidades estándar (ej: fechas seriales o mm a m).
 * - 'inferido': dato deducido semánticamente mediante expresiones regulares o contexto.
 * - 'calculado': dato aritméticamente computado (ej: monto de IVA, totales).
 */
class WinProjectParser
{
    private float $ivaDefault;

    public function __construct(float $ivaDefault = 0.21)
    {
        $this->ivaDefault = $ivaDefault;
    }

    /**
     * Parsea el resultado analizado por WinProjectReader en un modelo Presupuesto de MuranoV2.
     *
     * @param array<string, mixed> $diagnosticData Resultado devuelto por WinProjectReader::analyze()
     */
    public function parse(array $diagnosticData): Presupuesto
    {
        if (empty($diagnosticData['success'])) {
            throw new \InvalidArgumentException('No se puede parsear un diagnóstico no exitoso o vacío.');
        }

        $activeSheetName = $diagnosticData['summary']['active_sheet'] ?? '';
        $sheetData = null;
        foreach ($diagnosticData['sheets'] as $sheet) {
            if ($sheet['name'] === $activeSheetName) {
                $sheetData = $sheet;
                break;
            }
        }
        if ($sheetData === null && !empty($diagnosticData['sheets'])) {
            $sheetData = $diagnosticData['sheets'][0];
        }

        if ($sheetData === null) {
            throw new \RuntimeException('No se encontró ninguna hoja con datos para parsear.');
        }

        $cells = $sheetData['cells'] ?? [];
        $drawings = $sheetData['drawings'] ?? [];

        // 1. Cabecera (Número, Fecha, Cliente, Obra, Emisor, Logo)
        $headerData = $this->parseHeader($cells, $drawings);

        // 2. Totales económicos
        $totalesData = $this->parseTotales($cells);

        // 3. Condiciones comerciales
        $condiciones = $this->parseCondiciones($cells);

        // 4. Tipologías e Ítems
        $tipologias = $this->parseTipologias($cells, $drawings);

        // Fallback: Si no se detectó un subtotal explícito en cabecera/pie pero las tipologías tienen subtotales
        if (($totalesData['subtotal'] ?? 0.0) <= 0.0) {
            $sumTipologias = 0.0;
            $hasPrecios = false;
            foreach ($tipologias as $tip) {
                if ($tip->precioTotal !== null && $tip->precioTotal > 0) {
                    $sumTipologias += $tip->precioTotal;
                    $hasPrecios = true;
                }
            }
            if ($hasPrecios) {
                $totalesData['subtotal'] = (float)ceil($sumTipologias);
                $ivaAmount = round($totalesData['subtotal'] * $this->ivaDefault, 2);
                $totalesData['iva_calculado'] = $ivaAmount;
                $totalesData['total_calculado'] = (float)ceil($totalesData['subtotal'] + $ivaAmount);
                $totalesData['provenance']['subtotal'] = 'calculado';
            }
        }

        return new Presupuesto(
            numero: $headerData['numero'],
            fechaOriginal: $headerData['fecha_original'],
            fechaNormalizada: $headerData['fecha_normalizada'],
            cliente: $headerData['cliente'],
            obra: $headerData['obra'],
            emisor: $headerData['emisor'],
            tipologias: $tipologias,
            totales: $totalesData,
            condiciones: $condiciones,
            provenance: $headerData['provenance']
        );
    }

    /**
     * Parsea la cabecera semánticamente sin depender rígidamente de posiciones fijas.
     *
     * @param array<array<string, mixed>> $cells
     * @param array<array<string, mixed>> $drawings
     * @return array<string, mixed>
     */
    private function parseHeader(array $cells, array $drawings): array
    {
        $numero = '';
        $fechaOriginal = null;
        $fechaNormalizada = null;
        $cliente = ['nombre' => '', 'raw' => ''];
        $obra = ['nombre' => '', 'etapa' => null, 'direccion_completa' => '', 'raw' => ''];
        $emisor = [
            'razon_social' => '',
            'direccion' => null,
            'localidad' => null,
            'telefono' => null,
            'email' => null,
            'logo_drawing' => null,
        ];
        $provenance = [];

        // Buscar Logo (drawing en fila <= 5)
        foreach ($drawings as $d) {
            $coord = $d['coordinates'] ?? '';
            $row = (int)preg_replace('/\D/', '', $coord);
            if ($row <= 5 && $row > 0) {
                $emisor['logo_drawing'] = [
                    'coordenada' => $coord,
                    'ancho' => $d['width'] ?? null,
                    'alto' => $d['height'] ?? null,
                ];
                $provenance['logo'] = 'inferido';
                break;
            }
        }

        // Analizar celdas de la zona superior (filas 1 a 16)
        $clientRow = null;
        $companyLines = [];

        foreach ($cells as $cell) {
            $coord = (string)($cell['coordinate'] ?? '');
            $col = preg_replace('/\d/', '', $coord);
            $row = (int)preg_replace('/\D/', '', $coord);
            $rawVal = trim((string)$cell['raw_value']);

            if ($row > 16) {
                continue;
            }

            // A. Número de presupuesto: "Presupuesto Nº95288"
            if (preg_match('/Presupuesto[^\d]*(\d+)/ui', $rawVal, $m)) {
                $numero = $m[1];
                $provenance['numero'] = 'inferido';
                continue;
            }

            // B. Fecha (serial de Excel entre 35000 y 65000 o formato de fecha estándar)
            if ($row <= 5 && is_numeric($rawVal) && (int)$rawVal > 30000 && (int)$rawVal < 65000) {
                $fechaOriginal = (string)$rawVal;
                $fechaNormalizada = $this->convertExcelSerialDate((int)$rawVal);
                $provenance['fecha'] = 'normalizado';
                continue;
            } elseif ($row <= 5 && preg_match('/\b\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4}\b/', $rawVal)) {
                $fechaOriginal = $rawVal;
                $fechaNormalizada = date('Y-m-d', strtotime(str_replace('/', '-', $rawVal)));
                $provenance['fecha'] = 'normalizado';
                continue;
            }

            // C. Cliente, Obra y Etapa: Fuente principal por coordenadas estándar WinProject (B7, B8, B9)
            $coordUpper = strtoupper($coord);
            if ($coordUpper === 'B7' && $rawVal !== '') {
                $cliente['raw'] = $rawVal;
                $cliente['nombre'] = trim(preg_replace('/^(?:Sr\.?:?|Señor:?|Cliente:?)\s*/i', '', $rawVal));
                $provenance['cliente'] = 'inferido';
                $clientRow = 7;
                continue;
            }

            if ($coordUpper === 'B8' && $rawVal !== '') {
                $obra['nombre'] = $rawVal;
                $obra['raw'] = $rawVal;
                $provenance['obra'] = 'inferido';
                continue;
            }

            if ($coordUpper === 'B9' && $rawVal !== '') {
                $obra['etapa'] = $rawVal;
                $obra['direccion_completa'] = trim(($obra['nombre'] ?? '') . ' - ' . $rawVal, ' -');
                $obra['raw'] = trim(($obra['raw'] ?? '') . ' ' . $rawVal);
                $provenance['obra_etapa'] = 'inferido';
                continue;
            }

            // D. Fallback semántico si B7/B8/B9 no se detectaron en coordenadas fijas:
            // Cliente: "Sr: UCES" o similar en otra fila
            if (empty($cliente['nombre']) && preg_match('/^(?:Sr\.?:?|Señor:?|Cliente:?)\s*(.+)$/i', $rawVal, $m)) {
                $cliente['raw'] = $rawVal;
                $cliente['nombre'] = trim($m[1]);
                $provenance['cliente'] = 'inferido';
                $clientRow = $row;
                continue;
            }

            // Obra y Etapa como renglones inmediatamente posteriores a Cliente en columna B (fallback)
            if ($clientRow !== null && $col === 'B') {
                if (empty($obra['nombre']) && $row === $clientRow + 1) {
                    $obra['nombre'] = $rawVal;
                    $obra['raw'] = $rawVal;
                    $provenance['obra'] = 'inferido';
                    continue;
                }
                if (empty($obra['etapa']) && $row === $clientRow + 2) {
                    $obra['etapa'] = $rawVal;
                    $obra['direccion_completa'] = trim(($obra['nombre'] ?? '') . ' - ' . $rawVal, ' -');
                    $obra['raw'] .= ' ' . $rawVal;
                    $provenance['obra_etapa'] = 'inferido';
                    continue;
                }
            }

            // E. Datos del Emisor (Murano Proyectos en columna E)
            if ($col === 'E' && $row >= 6 && $row <= 12) {
                $companyLines[] = $rawVal;

                // Teléfono y Email
                $hasContact = false;
                if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $rawVal, $em)) {
                    $emisor['email'] = $em[0];
                    $provenance['emisor_email'] = 'inferido';
                    $hasContact = true;
                }
                if (preg_match('/\b(0?\d{2,4}\s*\d{3,4}\s*\d{4})\b/', $rawVal, $tm)) {
                    $emisor['telefono'] = $tm[1];
                    $provenance['emisor_telefono'] = 'inferido';
                    $hasContact = true;
                }

                if (!$hasContact) {
                    if (stripos($rawVal, 'MURANO') !== false) {
                        $emisor['razon_social'] = $rawVal;
                        $provenance['emisor_razon_social'] = 'leido';
                    } elseif (preg_match('/\d{4}/', $rawVal) && $emisor['direccion'] === null) {
                        $emisor['direccion'] = $rawVal;
                        $provenance['emisor_direccion'] = 'leido';
                    } elseif ($emisor['localidad'] === null && stripos($rawVal, 'BUENOS AIRES') !== false) {
                        $emisor['localidad'] = $rawVal;
                        $provenance['emisor_localidad'] = 'leido';
                    }
                }
            }
        }

        if (empty($emisor['razon_social']) && !empty($companyLines)) {
            $emisor['razon_social'] = $companyLines[0];
            $provenance['emisor_razon_social'] = 'leido';
        }

        if (!empty($obra['nombre'])) {
            $obra['direccion_completa'] = trim($obra['nombre'] . (!empty($obra['etapa']) ? ' - ' . $obra['etapa'] : ''), ' -');
        }

        return [
            'numero' => $numero,
            'fecha_original' => $fechaOriginal,
            'fecha_normalizada' => $fechaNormalizada,
            'cliente' => $cliente,
            'obra' => $obra,
            'emisor' => $emisor,
            'provenance' => $provenance,
        ];
    }

    /**
     * Parsea los totales económicos y condiciones impositivas.
     *
     * @param array<array<string, mixed>> $cells
     * @return array<string, mixed>
     */
    private function parseTotales(array $cells): array
    {
        $totales = [
            'moneda' => 'ARS',
            'simbolo' => '$',
            'subtotal' => 0.0,
            'iva_condicion' => '+ IVA',
            'alicuota_iva' => $this->ivaDefault,
            'iva_es_inferido_default' => true,
            'iva_calculado' => 0.0,
            'total_calculado' => 0.0,
            'raw' => '',
            'provenance' => [
                'subtotal' => 'leido',
                'moneda' => 'inferido',
                'iva_condicion' => 'leido',
                'alicuota_iva' => 'inferido',
                'iva_calculado' => 'calculado',
                'total_calculado' => 'calculado',
            ],
        ];

        foreach ($cells as $cell) {
            $rawVal = trim((string)$cell['raw_value']);

            // Buscar patrón: "total $  15.690.000 + IVA"
            if (preg_match('/total\s*(\$|USD)?\s*([0-9.,]+)\s*(\+\s*IVA)?/i', $rawVal, $m)) {
                $totales['raw'] = $rawVal;
                $symbol = trim($m[1] ?? '$');
                $totales['simbolo'] = $symbol ?: '$';
                $totales['moneda'] = ($symbol === 'USD') ? 'USD' : 'ARS';

                // Limpiar importe numérico
                $amountStr = $m[2];
                $amountClean = $this->parseNumericAmount($amountStr);
                $totales['subtotal'] = $amountClean;

                if (!empty($m[3])) {
                    $totales['iva_condicion'] = '+ IVA';
                }

                // Calcular IVA y total
                $ivaAmount = round($amountClean * $this->ivaDefault, 2);
                $totalAmount = round($amountClean + $ivaAmount, 2);

                $totales['iva_calculado'] = $ivaAmount;
                $totales['total_calculado'] = $totalAmount;
                return $totales;
            }
        }

        // Buscar patrón alternativo: "Precio:" en columna D y su monto en columna E o en la misma celda
        foreach ($cells as $cell) {
            $rawVal = trim((string)$cell['raw_value']);

            if (preg_match('/^Precio\s*:\s*(.*)$/i', $rawVal, $m)) {
                $totales['raw'] = $rawVal;
                $totales['simbolo'] = '$';
                $totales['moneda'] = 'ARS';

                $amount = null;
                $inlineAmount = trim($m[1] ?? '');
                if ($inlineAmount !== '' && preg_match('/[0-9]/', $inlineAmount)) {
                    $amount = $this->parseNumericAmount($inlineAmount);
                } else {
                    $coord = (string)($cell['coordinate'] ?? '');
                    $row = (int)preg_replace('/\D/', '', $coord);
                    // Buscar celda en la misma fila en columna E
                    foreach ($cells as $otherCell) {
                        $otherCoord = (string)($otherCell['coordinate'] ?? '');
                        $otherRow = (int)preg_replace('/\D/', '', $otherCoord);
                        $otherCol = preg_replace('/[0-9]/', '', $otherCoord);
                        if ($otherRow === $row && $otherCol === 'E') {
                            $otherVal = trim((string)$otherCell['raw_value']);
                            if ($otherVal !== '') {
                                $amount = $this->parseNumericAmount($otherVal);
                                $totales['raw'] = $rawVal . ' ' . $otherVal;
                                break;
                            }
                        }
                    }
                }

                if ($amount !== null && $amount > 0) {
                    $totales['subtotal'] = $amount;
                    $totales['iva_condicion'] = '+ IVA';
                    $ivaAmount = round($amount * $this->ivaDefault, 2);
                    $totalAmount = round($amount + $ivaAmount, 2);

                    $totales['iva_calculado'] = $ivaAmount;
                    $totales['total_calculado'] = $totalAmount;
                    return $totales;
                }
            }
        }

        return $totales;
    }

    /**
     * Parsea las condiciones comerciales, anticipo, saldo y plazos.
     *
     * @param array<array<string, mixed>> $cells
     */
    private function parseCondiciones(array $cells): ?CondicionesComerciales
    {
        $rawTexts = [];
        $anticipo = null;
        $saldo = null;
        $plazoEntrega = null;
        $validez = null;
        $clausulaAjuste = null;
        $observaciones = [];
        $provenance = [];

        foreach ($cells as $cell) {
            $rawVal = trim((string)$cell['raw_value']);

            if (stripos($rawVal, 'CONDICIONES DE VENTA') !== false || stripos($rawVal, 'TIEMPOS DE ENTREGA') !== false) {
                $rawTexts[] = $rawVal;

                // Anticipo (soporta "ANTICIPO 50%" y redacción libre ej. "EL ANTICIPO AL CONCRETAR LA PROPUESTA DEBE SER DEL 60%")
                if (preg_match('/ANTICIPO\s*(\d+%)/i', $rawVal, $m)) {
                    $anticipo = $m[1];
                    $provenance['anticipo'] = 'inferido';
                } elseif (preg_match('/ANTICIPO[^\d\n%]{1,60}?(\d+)\s*%/i', $rawVal, $m)) {
                    $anticipo = $m[1] . '%';
                    $provenance['anticipo'] = 'inferido';
                }

                // Saldo (soporta formato antiguo "50% FINAL DE OBRA", palabras clave SALDO/RESTANTE o porcentaje restante "EL 40% QUEDARA SUJETO")
                if (preg_match('/(\d+%\s*FINAL\s*(?:DE\s*)?OBRA)/i', $rawVal, $m)) {
                    $saldo = trim($m[1]);
                    $provenance['saldo'] = 'inferido';
                } elseif (preg_match('/(?:SALDO|RESTANTE|RESTO)[^\d\n%]{0,40}?(\d+)\s*%/i', $rawVal, $m)) {
                    $saldo = $m[1] . '%';
                    $provenance['saldo'] = 'inferido';
                } elseif (preg_match('/(?:EL|Y\s*EL)\s*(\d+)\s*%\s*(?:QUEDAR[AÁ]\s*SUJETO|DE\s*SALDO|CONTRA\s*ENTREGA)/i', $rawVal, $m)) {
                    $saldo = $m[1] . '%';
                    $provenance['saldo'] = 'inferido';
                } elseif ($anticipo !== null && preg_match('/(?:ANTICIPO[^\n%]+%\s*[.,;y-]?\s*(?:EL|Y\s*EL)?\s*)(\d+)\s*%/i', $rawVal, $m)) {
                    $saldo = $m[1] . '%';
                    $provenance['saldo'] = 'inferido';
                }

                // Cláusula de ajuste (ej. índice C.A.C. formato estricto o redacción libre con ACTUALIZACION / CAC)
                if (preg_match('/(EL\s*PRESUPUESTO\s*SE\s*AJUSTARA[^\n.]+)/i', $rawVal, $m)) {
                    $clausulaAjuste = trim($m[1]);
                    $provenance['clausula_ajuste'] = 'inferido';
                } elseif (preg_match('/(?:ACTUALIZACI[OÓ]N|AJUSTE|SUJETO\s+A)[^\n.]*(?:[IÍ]NDICE|CAC|C\.?A\.?C|CONSTRUCCI[OÓ]N)/i', $rawVal)
                    || (stripos($rawVal, 'ACTUALIZACION') !== false && (stripos($rawVal, 'C.A.C') !== false || stripos($rawVal, 'CAC') !== false))) {
                    $clausulaAjuste = 'Actualización mediante índice C.A.C.';
                    $provenance['clausula_ajuste'] = 'inferido';
                }

                // Tiempos / Plazos de entrega
                if (preg_match('/(?:ENTREGA\s*DE\s*ABERTURAS|TIEMPOS\s*DE\s*ENTREGA)\s*:?\s*([^\n.]+)/i', $rawVal, $m)) {
                    $plazoEntrega = trim($m[1]);
                    $provenance['plazo_entrega'] = 'inferido';
                }

                // Separar observaciones útiles por línea
                $lines = explode("\n", $rawVal);
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed !== '' && stripos($trimmed, 'CONDICIONES DE VENTA') === false) {
                        $observaciones[] = $trimmed;
                    }
                }
            }
        }

        if (empty($rawTexts)) {
            return null;
        }

        $provenance['texto_original'] = 'leido';

        return new CondicionesComerciales(
            textoOriginal: implode("\n", $rawTexts),
            anticipo: $anticipo,
            saldo: $saldo,
            plazoEntrega: $plazoEntrega,
            validez: $validez,
            clausulaAjuste: $clausulaAjuste,
            observaciones: array_values(array_unique($observaciones)),
            provenance: $provenance
        );
    }

    /**
     * Parsea dinámicamente los bloques de tipologías e ítems especiales.
     *
     * @param array<array<string, mixed>> $cells
     * @param array<array<string, mixed>> $drawings
     * @return array<Tipologia>
     */
    private function parseTipologias(array $cells, array $drawings): array
    {
        // 1. Filtrar drawings de tipologías (excluyendo el logo de cabecera en fila <= 5)
        $itemDrawings = [];
        foreach ($drawings as $d) {
            $coord = $d['coordinates'] ?? '';
            $row = (int)preg_replace('/\D/', '', $coord);
            if ($row > 5) {
                $itemDrawings[] = [
                    'row' => $row,
                    'coordenada' => $coord,
                    'ancho' => $d['width'] ?? null,
                    'alto' => $d['height'] ?? null,
                    'tipo' => $d['type'] ?? 'Drawing',
                ];
            }
        }

        // Ordenar drawings por fila ascendente
        usort($itemDrawings, fn ($a, $b) => $a['row'] <=> $b['row']);

        // 2. Aislar celdas del catálogo (después de fila 15 y antes del Total/Condiciones)
        $catalogCells = [];
        foreach ($cells as $cell) {
            $coord = (string)($cell['coordinate'] ?? '');
            $row = (int)preg_replace('/\D/', '', $coord);
            $rawVal = trim((string)$cell['raw_value']);

            // El catálogo comienza después de la fila 15
            if ($row <= 15) {
                continue;
            }

            // Fin del catálogo de tipologías: totales finales, resumen de componentes o condiciones comerciales
            if (
                stripos($rawVal, 'total $') !== false ||
                stripos($rawVal, 'CONDICIONES DE VENTA') !== false ||
                stripos($rawVal, 'Total Carpinter') !== false ||
                stripos($rawVal, 'Total Vidrio') !== false ||
                stripos($rawVal, 'Total Premarco') !== false ||
                stripos($rawVal, 'Total Tapajunta') !== false ||
                preg_match('/^Precio\s*:/i', $rawVal)
            ) {
                break;
            }

            $catalogCells[] = $cell;
        }

        // 3. Segmentar celdas en bloques de tipología
        $blocks = $this->segmentItemBlocks($catalogCells);

        // 4. Procesar cada bloque en un objeto Tipologia
        $tipologias = [];
        $totalBlocks = count($blocks);

        for ($i = 0; $i < $totalBlocks; $i++) {
            $block = $blocks[$i];
            $startRow = $block['start_row'];
            $nextBlockRow = ($i + 1 < $totalBlocks) ? $blocks[$i + 1]['start_row'] : 99999;

            // Asociar drawing que caiga verticalmente dentro del rango de este bloque
            $matchedDrawing = null;
            foreach ($itemDrawings as $d) {
                if ($d['row'] >= $startRow && $d['row'] < $nextBlockRow) {
                    $matchedDrawing = $d;
                    break;
                }
            }

            $tipologia = $this->interpretBlock($block, $matchedDrawing);
            $tipologias[] = $tipologia;
        }

        return $tipologias;
    }

    /**
     * Segmenta celdas continuas en bloques individuales de tipología.
     *
     * @param array<array<string, mixed>> $cells
     * @return array<array<string, mixed>>
     */
    private function segmentItemBlocks(array $cells): array
    {
        $blocks = [];
        $currentBlock = null;
        $totalCells = count($cells);

        for ($i = 0; $i < $totalCells; $i++) {
            $cell = $cells[$i];
            $coord = (string)($cell['coordinate'] ?? '');
            $col = preg_replace('/[0-9]/', '', $coord);
            $row = (int)preg_replace('/\D/', '', $coord);
            $rawVal = trim((string)$cell['raw_value']);

            // ¿Inicia una nueva tipología?
            // Condición 1: Código de tipología en Columna B (letra única o alfanumérico/compuesto, ej: 'A', 'P AGREGADO', 'P10 P12')
            // Condición 2: Indicador de cantidad (ej. 'Cantidad:', 'CANT:') si no venimos de un código o si es ítem sin código
            $isCode = false;
            if ($col === 'B' && $this->isTipologiaCodeCandidate($rawVal, $cells, $i, $totalCells)) {
                $isCode = true;
            }

            $isQuantity = (bool)preg_match('/^(?:Cantidad|CANT|Cant):\s*\d+/i', $rawVal);

            $startsNewBlock = false;
            if ($isCode) {
                $startsNewBlock = true;
            } elseif ($isQuantity && ($currentBlock === null || !empty($currentBlock['has_quantity']))) {
                // Si ya había una cantidad en el bloque anterior o es un ítem nuevo sin código
                $startsNewBlock = true;
            }

            if ($startsNewBlock) {
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                }
                $currentBlock = [
                    'start_row' => $row,
                    'code' => $isCode ? $rawVal : null,
                    'has_quantity' => $isQuantity,
                    'cells' => [$cell],
                ];
            } else {
                if ($currentBlock === null) {
                    $currentBlock = [
                        'start_row' => $row,
                        'code' => null,
                        'has_quantity' => $isQuantity,
                        'cells' => [$cell],
                    ];
                } else {
                    if ($isQuantity) {
                        $currentBlock['has_quantity'] = true;
                    }
                    $currentBlock['cells'][] = $cell;
                }
            }
        }

        if ($currentBlock !== null) {
            $blocks[] = $currentBlock;
        }

        return $blocks;
    }

    /**
     * Determina si una celda de la Columna B representa un código de tipología.
     * Soporta códigos de letra simple ('A', 'B') y alfanuméricos/compuestos
     * ('P AGREGADO', 'P10 P12', 'A1', 'PB 02', etc.) preservando su formato original.
     *
     * @param array<array<string, mixed>> $cells
     */
    private function isTipologiaCodeCandidate(string $rawVal, array $cells, int $currentIndex, int $totalCells): bool
    {
        $trimmed = trim($rawVal);
        if ($trimmed === '') {
            return false;
        }

        // Caso 1: Código tradicional de letra única (ej. 'A', 'b', 'C')
        if (preg_match('/^[a-zA-Z]$/', $trimmed)) {
            return true;
        }

        // Descartar si es fila de cantidad o excede longitud razonable de código
        if (preg_match('/^(?:Cantidad|CANT|Cant):\s*\d+/i', $trimmed) || mb_strlen($trimmed, 'UTF-8') > 50) {
            return false;
        }

        // Debe contener caracteres alfanuméricos y sólo símbolos válidos para identificador
        if (!preg_match('/[A-Za-z0-9]/', $trimmed) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9\s\-_.\/]*$/u', $trimmed)) {
            return false;
        }

        // Descartar palabras clave de componentes, aberturas o dimensiones
        if ($this->isExcludedKeywordOrDimension($trimmed)) {
            return false;
        }

        // Regla de certeza: En WinProject, el código siempre precede inmediatamente en la Columna B
        // a la fila con 'Cantidad: N' o 'CANT: N'.
        for ($j = $currentIndex + 1; $j < min($currentIndex + 6, $totalCells); $j++) {
            $nextCell = $cells[$j];
            $nextCoord = (string)($nextCell['coordinate'] ?? '');
            $nextCol = preg_replace('/[0-9]/', '', $nextCoord);
            $nextRaw = trim((string)$nextCell['raw_value']);

            if ($nextCol === 'B' && $nextRaw !== '') {
                if (preg_match('/^(?:Cantidad|CANT|Cant):\s*\d+/i', $nextRaw)) {
                    return true;
                }
                break;
            }
        }

        return false;
    }

    /**
     * Identifica si un texto corresponde a componentes, medidas o totales que no son códigos de tipología.
     */
    private function isExcludedKeywordOrDimension(string $text): bool
    {
        $t = mb_strtolower(trim($text), 'UTF-8');

        // Palabras clave de componentes / accesorios
        $excluded = [
            'valor carpintería', 'valor carpinteria',
            'vidrio', 'vidrios', 'vidrios:',
            'premarco', 'premarcos',
            'tapajunta', 'tapajuntas',
            'mosquitero', 'mosquiteros',
        ];
        if (in_array($t, $excluded, true)) {
            return true;
        }
        if (str_starts_with($t, 'vidrios:') || str_starts_with($t, 'color ')) {
            return true;
        }

        // Medidas (ej: 1.50 x 2.10 mts)
        if (preg_match('/\d+(?:[.,]\d+)?\s*[xX*×]\s*\d+(?:[.,]\d+)?/u', $text)) {
            return true;
        }

        // Tipos de aberturas descriptivas al inicio
        if (preg_match('/^(?:corrediza|banderola|paño fijo|pano fijo|puerta|ventana|abrir|proyectante|guillotina)\b/i', $text)) {
            return true;
        }

        // Totales o condiciones
        if (stripos($text, 'total $') !== false || stripos($text, 'condiciones de venta') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Interpreta semánticamente un bloque de celdas para armar la Tipologia.
     *
     * @param array<string, mixed> $block
     * @param array<string, mixed>|null $drawing
     */
    private function interpretBlock(array $block, ?array $drawing): Tipologia
    {
        $codigo = $block['code'];
        $cantidad = 1;
        $descripcionOriginal = '';
        $tipoAbertura = null;
        $cantidadHojas = null;
        $anchoOriginal = null;
        $altoOriginal = null;
        $anchoMm = null;
        $altoMm = null;
        $anchoNormalizado = null;
        $altoNormalizado = null;
        $medidasNormalizadas = false;
        $linea = null;
        $color = null;
        $vidrio = null;
        $vidrio = null;
        $accesorios = [];
        $lineasOriginales = [];
        $provenance = [];
        $colD = [];
        $colE = [];
        $rowsByNum = [];

        if ($codigo !== null) {
            $provenance['codigo'] = 'leido';
        }

        // 1. Organizar celdas por fila y columna
        foreach ($block['cells'] as $cell) {
            $coord = (string)($cell['coordinate'] ?? '');
            $col = preg_replace('/[0-9]/', '', $coord);
            $row = (int)preg_replace('/\D/', '', $coord);
            $raw = trim((string)$cell['raw_value']);

            if ($raw === '' || ($codigo !== null && $raw === $codigo)) {
                continue;
            }

            $rowsByNum[$row][$col] = $raw;

            // Extraer precios directos en columnas D ($ Unitario) y E ($ Total)
            $isNumeric = is_numeric($raw) || preg_match('/^\$?\s*[0-9.,]+$/', $raw);
            if ($col === 'D' && $isNumeric) {
                $colD[$row] = is_numeric($raw) ? (float)$raw : $this->parseNumericAmount($raw);
            } elseif ($col === 'E' && $isNumeric) {
                $colE[$row] = is_numeric($raw) ? (float)$raw : $this->parseNumericAmount($raw);
            }
        }

        // 2. Extraer atributos principales del bloque
        foreach ($rowsByNum as $r => $cols) {
            $bVal = trim($cols['B'] ?? '');
            if ($bVal === '') {
                continue;
            }

            $lineasOriginales[] = $bVal;

            // Cantidad
            if (preg_match('/^(?:Cantidad|CANT|Cant):\s*(\d+)/i', $bVal, $m)) {
                $cantidad = (int)$m[1];
                $provenance['cantidad'] = 'inferido';
                continue;
            }

            // Color
            if (preg_match('/^COLOR\s+(.+)/i', $bVal, $m)) {
                $color = trim($m[1]);
                $provenance['color'] = 'inferido';
                continue;
            }

            // Vidrios
            if (preg_match('/^Vidrios?:\s*(.+)/i', $bVal, $m)) {
                $vidrio = trim($m[1]);
                $provenance['vidrio'] = 'inferido';
                continue;
            }

            // Medidas aisladas (ej. "1.60 x 1.50mts")
            if (preg_match('/^(\d+(?:[.,]\d+)?)\s*[xX*×]\s*(\d+(?:[.,]\d+)?)\s*(?:mts?|mm|cm|m)?$/i', $bVal, $m)) {
                $meas = $this->normalizeDimensions($m[1], $m[2], $bVal);
                $anchoOriginal = $meas['ancho_orig'];
                $altoOriginal = $meas['alto_orig'];
                $anchoMm = $meas['ancho_mm'];
                $altoMm = $meas['alto_mm'];
                $anchoNormalizado = $meas['ancho_m'];
                $altoNormalizado = $meas['alto_m'];
                $medidasNormalizadas = $meas['normalizado'];
                $provenance['medidas'] = $meas['normalizado'] ? 'normalizado' : 'leido';
                if (!empty($meas['requiere_revision'])) {
                    $provenance['medidas_estado'] = 'revisar';
                }
                continue;
            }

            // Línea descriptiva principal de la abertura
            if ($descripcionOriginal === '' && (
                preg_match('/\b(Corrediza|Banderola|Paño Fijo|Abrir|Ventana|Puerta|Premarcos?)\b/i', $bVal) ||
                preg_match('/\d+(?:[.,]\d+)?\s*[xX*×]\s*\d+(?:[.,]\d+)?/i', $bVal)
            )) {
                $descripcionOriginal = $bVal;
                $provenance['descripcion_original'] = 'leido';

                $tipoAbertura = $this->detectTipoAbertura($bVal);
                if ($tipoAbertura !== null) {
                    $provenance['tipo_abertura'] = 'inferido';
                }

                if (preg_match('/(\d+)\s*Hojas/i', $bVal, $hm)) {
                    $cantidadHojas = (int)$hm[1];
                    $provenance['cantidad_hojas'] = 'inferido';
                } elseif (stripos($bVal, 'PAÑO FIJO') !== false && stripos($bVal, 'CON PAÑO FIJO') === false) {
                    $cantidadHojas = 1;
                    $provenance['cantidad_hojas'] = 'inferido';
                }

                if (preg_match('/Línea\s+([A-Za-z0-9_+-]+)/i', $bVal, $lm)) {
                    $linea = trim($lm[1]);
                    $provenance['linea'] = 'inferido';
                } elseif (preg_match('/\b(MODENA|A30|A40|HERMETICA|ROTONDA|HERRERO|ACTUAL)\b/i', $bVal, $lm)) {
                    $linea = strtoupper($lm[1]);
                    $provenance['linea'] = 'inferido';
                }

                if ($linea !== null) {
                    $lineaNorm = mb_strtoupper(trim($linea), 'UTF-8');

                    if ($lineaNorm === 'ACTUAL') {
                        $linea = 'MODENA';
                    } elseif ($lineaNorm === 'CLASICA' || $lineaNorm === 'CLÁSICA') {
                        $linea = 'HERRERO';
                    } elseif ($lineaNorm === 'MASS-R60') {
                        $linea = 'A30';
                    }
                }

                if (preg_match('/(\d+(?:[.,]\d+)?)\s*[xX*×]\s*(\d+(?:[.,]\d+)?)\s*(mts?|mm|cm|m)?/i', $bVal, $mm)) {
                    $meas = $this->normalizeDimensions($mm[1], $mm[2], $mm[0]);
                    $anchoOriginal = $meas['ancho_orig'];
                    $altoOriginal = $meas['alto_orig'];
                    $anchoMm = $meas['ancho_mm'];
                    $altoMm = $meas['alto_mm'];
                    $anchoNormalizado = $meas['ancho_m'];
                    $altoNormalizado = $meas['alto_m'];
                    $medidasNormalizadas = $meas['normalizado'];
                    $provenance['medidas'] = $meas['normalizado'] ? 'normalizado' : 'leido';
                    if (!empty($meas['requiere_revision'])) {
                        $provenance['medidas_estado'] = 'revisar';
                    }
                }
                continue;
            }

            // Accesorios textuales clásicos (ej. Premarco, Tapajuntas, Mosquitero)
            if (stripos($bVal, 'Valor Carpinter') === false && !is_numeric($bVal)) {
                $accesorios[] = $bVal;
                $provenance['accesorios'] = 'leido';
            }
        }

        // 3. Crear componentes a partir de las filas económicas del bloque
        $componentes = [];
        $finalTotalE = null;

        foreach ($rowsByNum as $r => $cols) {
            $bVal = trim($cols['B'] ?? '');
            $dVal = $cols['D'] ?? null;
            $eVal = $cols['E'] ?? null;

            // Fila final con subtotal del ítem en columna E (sin texto en B ni D)
            if ($bVal === '' && $dVal === null && $eVal !== null) {
                $finalTotalE = is_numeric($eVal) ? (float)$eVal : $this->parseNumericAmount((string)$eVal);
                continue;
            }

            // Filas económicas que definen componentes
            if ($bVal !== '' && ($dVal !== null || $eVal !== null)) {
                $nombre = $bVal;
                $desc = null;

                if (stripos($bVal, 'Valor Carpinter') !== false) {
                    $nombre = 'Carpintería';
                } elseif (preg_match('/^Vidrios?:\s*(.+)/i', $bVal, $vm)) {
                    $nombre = 'Vidrio';
                    $desc = null; // No duplicar la especificación técnica en el desglose económico
                } elseif (stripos($bVal, 'Premarco') !== false) {
                    $nombre = 'Premarco';
                } elseif (stripos($bVal, 'Tapajunta') !== false) {
                    $nombre = 'Tapajuntas';
                } elseif (stripos($bVal, 'Mosquitero') !== false) {
                    $nombre = 'Mosquitero';
                }

                $pu = 0.0;
                if ($dVal !== null) {
                    $pu = is_numeric($dVal) ? (float)$dVal : $this->parseNumericAmount((string)$dVal);
                }
                $subOrig = null;
                if ($eVal !== null) {
                    $subOrig = is_numeric($eVal) ? (float)$eVal : $this->parseNumericAmount((string)$eVal);
                }

                $comp = new Componente(
                    nombre: $nombre,
                    descripcion: $desc,
                    cantidadPorItem: 1.0,
                    precioUnitario: $pu,
                    subtotalOriginal: $subOrig,
                    subtotal: round(1.0 * $pu * $cantidad, 2),
                    origen: 'importado',
                    eliminado: false
                );
                $componentes[] = $comp;
            }
        }

        // Fallback para presupuestos antiguos sin precios en columnas D/E (ej. #95288):
        if (empty($componentes)) {
            $componentes[] = new Componente(
                nombre: 'Carpintería',
                descripcion: null,
                cantidadPorItem: 1.0,
                precioUnitario: 0.0,
                subtotalOriginal: null,
                subtotal: 0.0,
                origen: 'importado',
                eliminado: false
            );
            $componentes[] = new Componente(
                nombre: 'Vidrio',
                descripcion: null,
                cantidadPorItem: 1.0,
                precioUnitario: 0.0,
                subtotalOriginal: null,
                subtotal: 0.0,
                origen: 'importado',
                eliminado: false
            );

            if (!empty($accesorios)) {
                foreach ($accesorios as $acc) {
                    $cantAcc = 1.0;
                    $nomAcc = $acc;
                    if (preg_match('/^(.*?)\s*[xX]\s*(\d+)$/i', $acc, $xm)) {
                        $nomAcc = trim($xm[1]);
                        $cantAcc = (float)$xm[2];
                    }
                    $componentes[] = new Componente(
                        nombre: $nomAcc,
                        descripcion: null,
                        cantidadPorItem: $cantAcc,
                        precioUnitario: 0.0,
                        subtotalOriginal: null,
                        subtotal: 0.0,
                        origen: 'importado',
                        eliminado: false
                    );
                }
            }
        }

        // Orden estricto garantizado: 1. Carpintería, 2. Vidrio, 3. Accesorios
        $carp = null;
        $vid = null;
        $otros = [];
        foreach ($componentes as $c) {
            $nom = mb_strtolower(trim($c->nombre), 'UTF-8');
            if (in_array($nom, ['carpintería', 'carpinteria'], true) && $carp === null) {
                $carp = $c;
            } elseif ($nom === 'vidrio' && $vid === null) {
                $vid = $c;
            } else {
                $otros[] = $c;
            }
        }
        $componentes = array_values(array_filter([$carp, $vid, ...$otros]));

        // 4. Precios originales y vigentes calculados
        $precioUnitarioOriginal = !empty($colD) ? round(array_sum($colD), 2) : null;
        $precioTotalOriginal = $finalTotalE ?? (!empty($colE) ? round(end($colE), 2) : null);

        $precioUnitario = null;
        $precioTotal = null;

        if (!empty($colD) || !empty($colE)) {
            $puAcumulado = 0.0;
            foreach ($componentes as $c) {
                if ($c->isActivo()) {
                    $puAcumulado += $c->getImporteUnitario();
                }
            }
            $precioUnitario = round($puAcumulado, 2);
            $precioTotal = round($precioUnitario * $cantidad, 2);

            if ($precioUnitario > 0) {
                $provenance['precio_unitario'] = 'calculado';
                $provenance['precio_total'] = 'calculado';
            }
        }

        if ($descripcionOriginal === '' && !empty($lineasOriginales)) {
            $descripcionOriginal = $lineasOriginales[0];
            $provenance['descripcion_original'] = 'leido';
        }

        if ($tipoAbertura === null && stripos($descripcionOriginal, 'PREMARCO') !== false) {
            $tipoAbertura = 'Premarcos Sueltos';
            $provenance['tipo_abertura'] = 'inferido';
        }

        if ($drawing !== null) {
            $provenance['drawing'] = 'inferido';
        }

        return new Tipologia(
            codigo: $codigo,
            cantidad: $cantidad,
            descripcionOriginal: $descripcionOriginal,
            tipoAbertura: $tipoAbertura,
            cantidadHojas: $cantidadHojas,
            anchoOriginal: $anchoOriginal,
            altoOriginal: $altoOriginal,
            anchoNormalizado: $anchoNormalizado,
            altoNormalizado: $altoNormalizado,
            medidasNormalizadas: $medidasNormalizadas,
            linea: $linea,
            color: $color,
            vidrio: $vidrio,
            accesorios: $accesorios,
            drawing: $drawing,
            lineasCeldasOriginales: $lineasOriginales,
            provenance: $provenance,
            precioUnitario: $precioUnitario,
            precioTotal: $precioTotal,
            precioUnitarioOriginal: $precioUnitarioOriginal,
            precioTotalOriginal: $precioTotalOriginal,
            componentes: $componentes,
            componentesOriginales: $componentes,
            anchoMm: $anchoMm,
            altoMm: $altoMm
        );
    }

    /**
     * Normaliza medidas considerando formatos de WinProject interpretando cada dimensión individualmente.
     * Ejemplo: "1.70 X 700 mts" => ancho: 1700 mm (1.70 m), alto: 700 mm (0.70 m).
     * Sin umbrales numéricos > 10 o > 50. Si una medida no puede interpretarse inequívocamente, se conserva el texto original
     * y se deja ancho_mm/alto_mm en null marcando revisión.
     *
     * @return array{ancho_orig: string, alto_orig: string, ancho_mm: ?int, alto_mm: ?int, ancho_m: ?float, alto_m: ?float, normalizado: bool, requiere_revision: bool}
     */
    private function normalizeDimensions(string $wStr, string $hStr, string $fullMatch): array
    {
        $wOrig = trim($wStr);
        $hOrig = trim($hStr);
        $fullLower = strtolower($fullMatch);

        // Detectar si hay sufijo de unidad explícito en el texto
        $hasMm = str_contains($fullLower, 'mm');
        $hasMts = str_contains($fullLower, 'mts') || str_contains($fullLower, ' m');

        $wParsed = $this->parseIndividualDimension($wOrig, $hasMm, $hasMts);
        $hParsed = $this->parseIndividualDimension($hOrig, $hasMm, $hasMts);

        $requiereRevision = ($wParsed['mm'] === null || $hParsed['mm'] === null);
        $normalizado = !$requiereRevision && ($wParsed['mm'] !== null && $hParsed['mm'] !== null);

        $anchoM = $wParsed['mm'] !== null ? round($wParsed['mm'] / 1000.0, 4) : $wParsed['m'];
        $altoM = $hParsed['mm'] !== null ? round($hParsed['mm'] / 1000.0, 4) : $hParsed['m'];

        return [
            'ancho_orig' => $wOrig,
            'alto_orig' => $hOrig,
            'ancho_mm' => $wParsed['mm'],
            'alto_mm' => $hParsed['mm'],
            'ancho_m' => $anchoM,
            'alto_m' => $altoM,
            'normalizado' => $normalizado,
            'requiere_revision' => $requiereRevision,
        ];
    }

    /**
     * Interpreta una dimensión individualmente sin umbrales arbitrarios.
     * @return array{mm: ?int, m: ?float}
     */
    private function parseIndividualDimension(string $dimStr, bool $hasExplicitMm, bool $hasExplicitMts): array
    {
        $clean = trim($dimStr);
        $hasDecimal = str_contains($clean, '.') || str_contains($clean, ',');
        $numericVal = (float)str_replace(',', '.', $clean);

        if ($numericVal <= 0) {
            return ['mm' => null, 'm' => null];
        }

        // 1. Si la cadena o contexto indica explícitamente milímetros:
        if ($hasExplicitMm) {
            $mm = (int)round($numericVal);
            return ['mm' => $mm, 'm' => round($mm / 1000.0, 4)];
        }

        // 2. Si la cota tiene punto o coma decimal (ej: 1.70, 3.00, 0.85, 2.30, 0.46, etc.):
        // En carpintería y en la plantilla WinProject representa metros explícitos.
        if ($hasDecimal) {
            $mm = (int)round($numericVal * 1000.0);
            return ['mm' => $mm, 'm' => round($numericVal, 4)];
        }

        // 3. Si es un entero sin decimal:
        // Caso A: Si el contexto tiene 'mts', pero es un entero de 3 o 4 dígitos (ej: 700 en '1.70 X 700 mts' o 2000 en '1.80 X 2000 mts')
        // El operario cargó milímetros directos en WinProject.
        if ($hasExplicitMts && preg_match('/^\d{3,4}$/', $clean)) {
            $mm = (int)$numericVal;
            return ['mm' => $mm, 'm' => round($mm / 1000.0, 4)];
        }

        // Caso B: Si tiene 'mts' y es un dígito pequeño entero (ej: '2 mts', '3 mts'):
        if ($hasExplicitMts && preg_match('/^[1-9]$/', $clean)) {
            $mm = (int)($numericVal * 1000);
            return ['mm' => $mm, 'm' => round($numericVal, 4)];
        }

        // Caso C: Entero sin sufijo de unidad y sin formato inequívoco (ej: '120', '129'):
        // Según las directrices: NO inventar dimensiones ni utilizar umbrales adivinatorios.
        // Se deja en null para que requiera revisión explícita humana.
        return ['mm' => null, 'm' => null];
    }

    /**
     * Detecta el tipo semántico de abertura.
     */
    private function detectTipoAbertura(string $text): ?string
    {
        $upper = strtoupper($text);

        if (str_contains($upper, 'BANDEROLA') && str_contains($upper, 'PAÑO FIJO')) {
            return 'Banderola con Paño Fijo';
        }
        if (str_contains($upper, 'BANDEROLA')) {
            return 'Banderola';
        }
        if (str_contains($upper, 'CORREDIZA')) {
            return 'Corrediza';
        }
        if (str_contains($upper, 'PAÑO FIJO')) {
            return 'Paño Fijo';
        }
        if (str_contains($upper, 'OSCILOBATIENTE')) {
            return 'Oscilobatiente';
        }
        if (str_contains($upper, 'DE ABRIR') || str_contains($upper, 'ABRIR')) {
            return 'De Abrir';
        }
        if (str_contains($upper, 'GUILLOTINA')) {
            return 'Guillotina';
        }
        if (str_contains($upper, 'PUERTA')) {
            return 'Puerta';
        }
        if (str_contains($upper, 'PREMARCO')) {
            return 'Premarcos Sueltos';
        }

        return null;
    }

    /**
     * Convierte número serial de fecha de Excel al formato Y-m-d.
     */
    private function convertExcelSerialDate(int $serial): string
    {
        // En el calendario Excel 1900, el día 1 es 1900-01-01 con el bug del año bisiesto 1900.
        // Unix epoch (1970-01-01) corresponde al serial 25569.
        $timestamp = ($serial - 25569) * 86400;
        return gmdate('Y-m-d', $timestamp);
    }

    /**
     * Limpia un string numérico con puntos/comas a float estándar.
     */
    private function parseNumericAmount(string $amount): float
    {
        $clean = preg_replace('/[^\d.,]/', '', $amount);
        // Si tiene punto de mil (ej: 15.690.000)
        if (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        } elseif (substr_count($clean, ',') > 1) {
            $clean = str_replace(',', '', $clean);
        } elseif (str_contains($clean, '.') && str_contains($clean, ',')) {
            // ej 15.690,00 o 15,690.00
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } else {
            // solo un separador
            if (str_contains($clean, '.')) {
                // si después del punto hay 3 dígitos y es monto grande, es separador de mil
                $parts = explode('.', $clean);
                if (count($parts) === 2 && strlen($parts[1]) === 3 && (int)$parts[0] > 100) {
                    $clean = str_replace('.', '', $clean);
                }
            }
            $clean = str_replace(',', '.', $clean);
        }

        return (float)$clean;
    }
}
