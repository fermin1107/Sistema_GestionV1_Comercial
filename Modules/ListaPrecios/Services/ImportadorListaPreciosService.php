<?php

declare(strict_types=1);

namespace App\Modules\ListaPrecios\Services;

use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Services\ArticulosService;
use App\Modules\ListaPrecios\Domain\HistorialPrecio;

/**
 * ImportadorListaPreciosService
 *
 * Procesa la importación de planillas de listas de precios (CSV / TXT / Excel).
 * Soporta dos fases:
 * 1. Simulación / Vista previa (analiza cantidades, detecta altas, modificaciones de precio y sin cambios).
 * 2. Confirmación definitiva (aplica cambios, crea nuevos conceptos, actualiza históricos sin borrar ausentes).
 *
 * Reconoce columnas comerciales (Precio Público, Precio Empresa) y datos técnicos
 * (Tipo de Ítem, Unidad, Línea, Largo, Peso), preservando compatibilidad retroactiva
 * con formatos clásicos (Código, Descripción, Precio).
 */
class ImportadorListaPreciosService
{
    private ArticulosService $articulosService;

    public function __construct(?ArticulosService $articulosService = null)
    {
        $this->articulosService = $articulosService ?? new ArticulosService();
    }

    /**
     * Parsea un archivo subido o string y analiza el impacto sin modificar datos.
     *
     * @param array<string, mixed> $opciones [proveedor => ?string, incluyeIva => bool, listaOrigen => ?string]
     * @return array{
     *     totalEncontrados: int,
     *     sinCambios: int,
     *     preciosModificados: int,
     *     articulosNuevos: int,
     *     errores: int,
     *     detalleErrores: array<int, string>,
     *     itemsPreview: array<int, array<string, mixed>>,
     *     payloadKey: string
     * }
     */
    public function previsualizar(string $filePath, array $opciones = []): array
    {
        $filas = $this->leerFilasArchivo($filePath);
        if (empty($filas)) {
            return [
                'totalEncontrados'   => 0,
                'sinCambios'         => 0,
                'preciosModificados' => 0,
                'articulosNuevos'    => 0,
                'errores'            => 1,
                'detalleErrores'     => ['El archivo está vacío o no contiene filas con datos válidos.'],
                'itemsPreview'       => [],
                'payloadKey'         => '',
            ];
        }

        $itemsExistentesPorCodigo = [];
        foreach ($this->articulosService->listar() as $it) {
            $k = mb_strtolower(trim($it->codigo));
            $itemsExistentesPorCodigo[$k][] = $it;
        }

        $totalEncontrados = 0;
        $sinCambios = 0;
        $preciosModificados = 0;
        $articulosNuevos = 0;
        $errores = 0;
        $detalleErrores = [];
        $itemsPreview = [];
        $itemsParaAplicar = [];

        $proveedorPorDefecto = !empty($opciones['proveedor']) ? trim((string)$opciones['proveedor']) : null;
        $multiplicadorIva = !empty($opciones['incluyeIva']) ? 1.21 : 1.0;

        foreach ($filas as $numFila => $fila) {
            $totalEncontrados++;

            $codigo = trim((string)($fila['codigo'] ?? ''));
            $descripcion = trim((string)($fila['descripcion'] ?? ''));

            $precioPubRaw = $fila['precio_publico'] ?? ($fila['precio'] ?? null);
            $precioEmpRaw = $fila['precio_empresa'] ?? null;

            $tipoItemRaw = !empty($fila['tipo_item']) ? trim((string)$fila['tipo_item']) : null;
            if ($tipoItemRaw !== null) {
                $tipoLower = mb_strtolower($tipoItemRaw);
                if (in_array($tipoLower, ['material / insumo', 'material_insumo'], true)) {
                    $tipoItemRaw = 'material';
                } elseif (in_array($tipoLower, ['producto terminado', 'producto_terminado'], true)) {
                    $tipoItemRaw = 'producto';
                } elseif ($tipoLower === 'servicio') {
                    $tipoItemRaw = 'servicio';
                }
            }
            $unidadRaw = !empty($fila['unidad']) ? trim((string)$fila['unidad']) : null;
            $lineaRaw = !empty($fila['linea']) ? trim((string)$fila['linea']) : null;
            $largoRaw = isset($fila['largo']) && $fila['largo'] !== '' ? $this->parsearNumero($fila['largo']) : null;
            $pesoRaw = isset($fila['peso']) && $fila['peso'] !== '' ? $this->parsearNumero($fila['peso']) : null;

            $categoria = !empty($fila['categoria']) ? trim((string)$fila['categoria']) : null;
            if ($categoria === '—') {
                $categoria = null;
            }
            $codigoCategoria = !empty($fila['codigo_categoria']) ? trim((string)$fila['codigo_categoria']) : null;
            if ($codigoCategoria === null && $categoria !== null && preg_match('/^([^\s—]+)\s+—\s+(.+)$/u', $categoria, $mCat) === 1) {
                $codigoCategoria = trim($mCat[1]);
                $categoria = trim($mCat[2]);
            }
            $proveedorFila = !empty($fila['proveedor']) ? trim((string)$fila['proveedor']) : $proveedorPorDefecto;
            if ($proveedorFila !== null && mb_strtolower($proveedorFila) === 'sin proveedor') {
                $proveedorFila = $proveedorPorDefecto;
            }

            if ($codigo === '') {
                $errores++;
                $detalleErrores[] = "Línea {$numFila}: El código del concepto es obligatorio.";
                continue;
            }

            if ($descripcion === '') {
                $errores++;
                $detalleErrores[] = "Línea {$numFila} ({$codigo}): La descripción es obligatoria.";
                continue;
            }

            $precioPubFloat = $this->parsearPrecio($precioPubRaw);
            if ($precioPubFloat === null || $precioPubFloat < 0) {
                $errores++;
                $detalleErrores[] = "Línea {$numFila} ({$codigo}): Precio público inválido ('" . ($precioPubRaw ?? '') . "').";
                continue;
            }

            // Si no viene precio empresa explícito, mantener compatiblemente la misma tarifa que público
            $precioEmpFloat = $precioEmpRaw !== null ? $this->parsearPrecio($precioEmpRaw) : null;
            if ($precioEmpFloat === null || $precioEmpFloat < 0) {
                $precioEmpFloat = $precioPubFloat;
            }

            $precioPubFinal = round($precioPubFloat * $multiplicadorIva, 2);
            $precioEmpFinal = round($precioEmpFloat * $multiplicadorIva, 2);

            $key = mb_strtolower($codigo);
            $coincidencias = $itemsExistentesPorCodigo[$key] ?? [];

            if (count($coincidencias) > 1) {
                $errores++;
                $detalleErrores[] = "Línea {$numFila} ({$codigo}): Código ambiguo. Existen " . count($coincidencias) . " artículos registrados con este mismo código comercial. Se omite la fila para evitar actualizaciones erróneas.";
                continue;
            }

            $existente = count($coincidencias) === 1 ? $coincidencias[0] : null;

            if ($existente === null) {
                $articulosNuevos++;
                $tipoAccion = 'NUEVO';
                $precioPubAnt = null;
                $precioEmpAnt = null;
                $difPub = null;
                $porcentaje = null;
            } else {
                $precioPubAnt = $existente->precioPublico;
                $precioEmpAnt = $existente->precioEmpresa;
                $difPub = round($precioPubFinal - $precioPubAnt, 2);
                $difEmp = round($precioEmpFinal - $precioEmpAnt, 2);

                if (abs($difPub) < 0.001 && abs($difEmp) < 0.001) {
                    $sinCambios++;
                    $tipoAccion = 'SIN_CAMBIOS';
                    $porcentaje = 0.0;
                } else {
                    $preciosModificados++;
                    $tipoAccion = 'MODIFICADO';
                    $porcentaje = $precioPubAnt > 0 ? round(($difPub / $precioPubAnt) * 100, 1) : 100.0;
                }
            }

            $itemPreview = [
                'fila'                    => $numFila,
                'codigo'                  => $codigo,
                'descripcion'             => $descripcion,
                'tipo_item'               => $tipoItemRaw ?? ($existente?->tipoItem ?? Articulo::TIPO_MATERIAL_INSUMO),
                'unidad'                  => $unidadRaw ?? ($existente?->unidad ?? 'u'),
                'linea'                   => $lineaRaw ?? ($existente?->linea),
                'largo'                   => $largoRaw ?? ($existente?->largo),
                'peso'                    => $pesoRaw ?? ($existente?->peso),
                'categoria'               => $categoria ?? ($existente?->categoria),
                'codigo_categoria'        => $codigoCategoria ?? ($existente?->codigoCategoria),
                'proveedor'               => $proveedorFila ?? ($existente?->proveedor),
                // Tarifas
                'precio_anterior'         => $precioPubAnt,
                'precio_nuevo'            => $precioPubFinal,
                'precio_publico_anterior' => $precioPubAnt,
                'precio_publico_nuevo'    => $precioPubFinal,
                'precio_empresa_anterior' => $precioEmpAnt,
                'precio_empresa_nuevo'    => $precioEmpFinal,
                'diferencia'              => $difPub,
                'porcentaje'              => $porcentaje,
                'tipo_accion'             => $tipoAccion,
                'existente_id'            => $existente?->id,
            ];

            $itemsPreview[] = $itemPreview;
            $itemsParaAplicar[] = $itemPreview;
        }

        // Almacenar el payload en almacenamiento temporal
        $payloadKey = 'imp_' . bin2hex(random_bytes(8));
        $this->guardarPayloadTemporal($payloadKey, [
            'opciones'         => $opciones,
            'itemsParaAplicar' => $itemsParaAplicar,
            'creado_el'        => time(),
        ]);

        return [
            'totalEncontrados'   => $totalEncontrados,
            'sinCambios'         => $sinCambios,
            'preciosModificados' => $preciosModificados,
            'articulosNuevos'    => $articulosNuevos,
            'errores'            => $errores,
            'detalleErrores'     => array_slice($detalleErrores, 0, 15),
            'itemsPreview'       => array_slice($itemsPreview, 0, 50),
            'payloadKey'         => $payloadKey,
        ];
    }

    /**
     * Aplica la importación definitiva a partir de la clave temporal validada.
     *
     * @return array{ok: bool, mensaje: string, creados: int, actualizados: int, sinCambios: int}
     */
    public function aplicarImportacion(string $payloadKey, string $usuario = 'sistema'): array
    {
        $data = $this->obtenerPayloadTemporal($payloadKey);
        if ($data === null) {
            return [
                'ok'          => false,
                'mensaje'     => 'La sesión de importación ha expirado o es inválida. Por favor, vuelva a cargar el archivo.',
                'creados'     => 0,
                'actualizados'=> 0,
                'sinCambios'  => 0,
            ];
        }

        $items = $data['itemsParaAplicar'] ?? [];
        $creados = 0;
        $actualizados = 0;
        $sinCambios = 0;

        foreach ($items as $it) {
            $tipoAccion = $it['tipo_accion'] ?? 'SIN_CAMBIOS';

            if ($tipoAccion === 'NUEVO') {
                $res = $this->articulosService->crear([
                    'codigo'           => (string)$it['codigo'],
                    'descripcion'      => (string)$it['descripcion'],
                    'nombre'           => (string)$it['descripcion'],
                    'precio_publico'   => (float)$it['precio_publico_nuevo'],
                    'precio_empresa'   => (float)$it['precio_empresa_nuevo'],
                    'tipo_articulo'    => (string)($it['tipo_item'] ?? Articulo::TIPO_MATERIAL_INSUMO),
                    'unidad'           => (string)($it['unidad'] ?? 'u'),
                    'linea'            => isset($it['linea']) && trim((string)$it['linea']) !== '' ? trim((string)$it['linea']) : null,
                    'largo'            => isset($it['largo']) && $it['largo'] !== null ? (float)$it['largo'] : null,
                    'peso'             => isset($it['peso']) && $it['peso'] !== null ? (float)$it['peso'] : null,
                    'categoria'        => $it['categoria'] ?? null,
                    'codigo_categoria' => $it['codigo_categoria'] ?? null,
                    'proveedor'        => $it['proveedor'] ?? null,
                    'activo'           => true,
                ], $usuario);

                if ($res['ok']) {
                    $creados++;
                }
            } elseif ($tipoAccion === 'MODIFICADO') {
                $id = (string)($it['existente_id'] ?? '');
                $datosMod = [
                    'descripcion'    => (string)$it['descripcion'],
                    'precio_publico' => (float)$it['precio_publico_nuevo'],
                    'precio_empresa' => (float)$it['precio_empresa_nuevo'],
                    'motivo_cambio'  => 'Actualización masiva de lista de precios',
                ];

                if (!empty($it['tipo_item'])) {
                    $datosMod['tipo_articulo'] = (string)$it['tipo_item'];
                }
                if (!empty($it['unidad'])) {
                    $datosMod['unidad'] = (string)$it['unidad'];
                }
                if (array_key_exists('linea', $it) && $it['linea'] !== null) {
                    $datosMod['linea'] = trim((string)$it['linea']) !== '' ? trim((string)$it['linea']) : null;
                }
                if (array_key_exists('largo', $it) && $it['largo'] !== null) {
                    $datosMod['largo'] = (float)$it['largo'];
                }
                if (array_key_exists('peso', $it) && $it['peso'] !== null) {
                    $datosMod['peso'] = (float)$it['peso'];
                }
                if (!empty($it['categoria'])) {
                    $datosMod['categoria'] = (string)$it['categoria'];
                }
                if (!empty($it['codigo_categoria'])) {
                    $datosMod['codigo_categoria'] = (string)$it['codigo_categoria'];
                }
                if (!empty($it['proveedor'])) {
                    $datosMod['proveedor'] = (string)$it['proveedor'];
                }

                $res = $this->articulosService->actualizar($id, $datosMod, $usuario);
                if ($res['ok']) {
                    $actualizados++;
                }
            } else {
                $sinCambios++;
            }
        }

        $this->borrarPayloadTemporal($payloadKey);

        return [
            'ok'           => true,
            'mensaje'      => "Importación completada: {$creados} nuevos conceptos creados, {$actualizados} precios actualizados, {$sinCambios} sin cambios.",
            'creados'      => $creados,
            'actualizados' => $actualizados,
            'sinCambios'   => $sinCambios,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function leerFilasArchivo(string $filePath): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return [];
        }

        $ext = mb_strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (in_array($ext, ['xlsx', 'xls', 'ods'], true)) {
            return $this->parsearExcel($filePath);
        }

        return $this->parsearDelimitado($filePath);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parsearDelimitado(string $filePath): array
    {
        $lineas = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false || empty($lineas)) {
            return [];
        }

        // Detección de delimitador ignorando contenido entre comillas dobles
        $primera = $lineas[0];
        $primeraSinComillas = preg_replace('/"(?:""|[^"])*"/', '', $primera) ?? $primera;
        $delimitadores = [';', ',', "\t", '|'];
        $delimitadorElegido = ';';
        $maxOcurrencias = 0;

        foreach ($delimitadores as $d) {
            $cant = substr_count($primeraSinComillas, $d);
            if ($cant > $maxOcurrencias) {
                $maxOcurrencias = $cant;
                $delimitadorElegido = $d;
            }
        }

        $fp = fopen($filePath, 'r');
        if ($fp === false) {
            return [];
        }

        // Remover BOM UTF-8 si existe
        $bom = fread($fp, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fp);
        }

        $cabeceras = null;
        $filasNormalizadas = [];
        $num = 0;

        while (($fila = fgetcsv($fp, 0, $delimitadorElegido, '"', '')) !== false) {
            $num++;
            if (empty($fila) || (count($fila) === 1 && trim((string)$fila[0]) === '')) {
                continue;
            }

            // Normalizar codificación hacia UTF-8 evitando dobles conversiones
            $fila = array_map(function ($col): string {
                return trim($this->normalizarCodificacionUtf8((string)$col));
            }, $fila);

            if ($cabeceras === null) {
                $cabeceras = $this->mapearEncabezados($fila);
                continue;
            }

            $item = $this->extraerValoresPorCabecera($fila, $cabeceras);
            if ($item !== null) {
                $filasNormalizadas[$num] = $item;
            }
        }

        fclose($fp);
        return $filasNormalizadas;
    }

    /**
     * Normaliza una cadena hacia UTF-8 soportando UTF-8, UTF-8 con BOM, Windows-1252 e ISO-8859-1.
     * Comprueba la codificación de origen antes de convertir para evitar dobles conversiones o pérdida de caracteres.
     */
    private function normalizarCodificacionUtf8(string $texto): string
    {
        if (str_starts_with($texto, "\xEF\xBB\xBF")) {
            $texto = substr($texto, 3);
        }

        if ($texto === '') {
            return '';
        }

        // Si ya es UTF-8 válido, no reconvertir para evitar doble codificación
        if (mb_check_encoding($texto, 'UTF-8')) {
            return $texto;
        }

        // Si contiene bytes en el rango 0x80-0x9F propios de CP1252 (€, “, ”, –, —, •, etc.), priorizar Windows-1252
        if (preg_match('/[\x80-\x9F]/', $texto) === 1 && mb_check_encoding($texto, 'Windows-1252')) {
            return mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }

        $codificacionDetectada = mb_detect_encoding(
            $texto,
            ['UTF-8', 'Windows-1252', 'ISO-8859-1'],
            true
        );

        if ($codificacionDetectada !== false && $codificacionDetectada !== 'UTF-8') {
            return mb_convert_encoding($texto, 'UTF-8', $codificacionDetectada);
        }

        return mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }

    /**
     * Parser Excel mediante PhpSpreadsheet si está disponible.
     *
     * @return array<int, array<string, mixed>>
     */
    private function parsearExcel(string $filePath): array
    {
        if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return [];
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);

            if (empty($rows)) {
                return [];
            }

            $cabeceras = null;
            $filasNormalizadas = [];
            $num = 0;

            foreach ($rows as $fila) {
                $num++;
                if (empty($fila) || (count($fila) === 1 && trim((string)$fila[0]) === '')) {
                    continue;
                }

                $fila = array_map(function ($col) {
                    return trim((string)$col);
                }, $fila);

                if ($cabeceras === null) {
                    $cabeceras = $this->mapearEncabezados($fila);
                    continue;
                }

                $item = $this->extraerValoresPorCabecera($fila, $cabeceras);
                if ($item !== null) {
                    $filasNormalizadas[$num] = $item;
                }
            }

            return $filasNormalizadas;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<int, string> $fila
     * @return array<string, int>
     */
    private function mapearEncabezados(array $fila): array
    {
        $mapa = [];
        foreach ($fila as $idx => $header) {
            $sinAcentos = strtr($header, [
                'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
                'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
            ]);
            $norm = mb_strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $sinAcentos) ?? '');

            if (in_array($norm, ['codigo', 'cod', 'articulo', 'art', 'clave', 'referencia'], true)) {
                $mapa['codigo'] = $idx;
            } elseif (in_array($norm, ['descripcion', 'desc', 'detalle', 'nombre', 'denominacion'], true)) {
                $mapa['descripcion'] = $idx;
            } elseif (in_array($norm, ['preciopublico', 'publico', 'pvppublico', 'precioventapublico', 'precioventa'], true)) {
                $mapa['precio_publico'] = $idx;
            } elseif (in_array($norm, ['precioempresa', 'empresa', 'pvpempresa', 'precioempresas', 'gremio', 'distribuidor', 'mayorista'], true)) {
                $mapa['precio_empresa'] = $idx;
            } elseif (in_array($norm, ['precio', 'importe', 'valor', 'pvp', 'costo'], true)) {
                $mapa['precio'] = $idx;
            } elseif (in_array($norm, ['tipoitem', 'tipoconcepto', 'tipo'], true)) {
                $mapa['tipo_item'] = $idx;
            } elseif (in_array($norm, ['unidad', 'un', 'u', 'medida'], true)) {
                $mapa['unidad'] = $idx;
            } elseif (in_array($norm, ['linea', 'serie', 'modelo', 'lineaperfil'], true)) {
                $mapa['linea'] = $idx;
            } elseif (in_array($norm, ['largo', 'longitud', 'largom', 'metros'], true)) {
                $mapa['largo'] = $idx;
            } elseif (in_array($norm, ['peso', 'pesom', 'pesokg', 'pesokgm', 'kgm', 'pesoxmetro'], true)) {
                $mapa['peso'] = $idx;
            } elseif (in_array($norm, ['categoria', 'rubro', 'grupo', 'familia'], true)) {
                $mapa['categoria'] = $idx;
            } elseif (in_array($norm, ['codcategoria', 'codigocategoria', 'idcategoria', 'rubroid'], true)) {
                $mapa['codigo_categoria'] = $idx;
            } elseif (in_array($norm, ['proveedor', 'fabricante', 'marca'], true)) {
                $mapa['proveedor'] = $idx;
            }
        }

        // Si no detectó encabezados estándar, asumir orden posicional por defecto:
        // Col 0: Código, Col 1: Descripción, Col 2: Precio...
        if (!isset($mapa['codigo']) && count($fila) >= 3) {
            $mapa['codigo'] = 0;
            $mapa['descripcion'] = 1;
            $mapa['precio'] = 2;
            if (isset($fila[3])) {
                $mapa['categoria'] = 3;
            }
            if (isset($fila[4])) {
                $mapa['proveedor'] = 4;
            }
        }

        return $mapa;
    }

    /**
     * @param array<int, string> $fila
     * @param array<string, int> $cabeceras
     * @return array<string, mixed>|null
     */
    private function extraerValoresPorCabecera(array $fila, array $cabeceras): ?array
    {
        $codIdx = $cabeceras['codigo'] ?? null;
        $descIdx = $cabeceras['descripcion'] ?? null;
        $precPubIdx = $cabeceras['precio_publico'] ?? ($cabeceras['precio'] ?? null);
        $precEmpIdx = $cabeceras['precio_empresa'] ?? null;

        if ($codIdx === null || $descIdx === null || $precPubIdx === null) {
            return null;
        }

        $codigo = $fila[$codIdx] ?? '';
        $descripcion = $fila[$descIdx] ?? '';
        $precioPub = $fila[$precPubIdx] ?? '';
        $precioEmp = $precEmpIdx !== null ? ($fila[$precEmpIdx] ?? null) : null;

        if ($codigo === '' && $descripcion === '') {
            return null;
        }

        return [
            'codigo'           => $codigo,
            'descripcion'      => $descripcion,
            'precio'           => $precioPub, // compatibilidad
            'precio_publico'   => $precioPub,
            'precio_empresa'   => $precioEmp ?? $precioPub,
            'tipo_item'        => isset($cabeceras['tipo_item']) ? ($fila[$cabeceras['tipo_item']] ?? null) : null,
            'unidad'           => isset($cabeceras['unidad']) ? ($fila[$cabeceras['unidad']] ?? null) : null,
            'linea'            => isset($cabeceras['linea']) ? ($fila[$cabeceras['linea']] ?? null) : null,
            'largo'            => isset($cabeceras['largo']) ? ($fila[$cabeceras['largo']] ?? null) : null,
            'peso'             => isset($cabeceras['peso']) ? ($fila[$cabeceras['peso']] ?? null) : null,
            'categoria'        => isset($cabeceras['categoria']) ? ($fila[$cabeceras['categoria']] ?? null) : null,
            'codigo_categoria' => isset($cabeceras['codigo_categoria']) ? ($fila[$cabeceras['codigo_categoria']] ?? null) : null,
            'proveedor'        => isset($cabeceras['proveedor']) ? ($fila[$cabeceras['proveedor']] ?? null) : null,
        ];
    }

    /**
     * Limpia y castea cadenas con formato numérico decimal.
     */
    private function parsearNumero(mixed $valor): ?float
    {
        if ($valor === null) {
            return null;
        }
        if (is_numeric($valor)) {
            return (float)$valor;
        }
        $cadena = trim((string)$valor);
        if ($cadena === '') {
            return null;
        }
        $cadena = str_replace(',', '.', $cadena);
        return is_numeric($cadena) ? (float)$cadena : null;
    }

    /**
     * Limpia y castea cadenas con formato monetario ($ 204.869,93 o 204,869.93 o 204869.93).
     */
    private function parsearPrecio(mixed $valor): ?float
    {
        if ($valor === null) {
            return null;
        }

        if (is_numeric($valor)) {
            return (float)$valor;
        }

        $cadena = trim((string)$valor);
        if ($cadena === '') {
            return null;
        }

        // Quitar símbolos de moneda y espacios
        $cadena = preg_replace('/[$\s]/u', '', $cadena) ?? '';

        // Detección de formato argentino/europeo (1.234,56) vs anglosajón (1,234.56)
        if (str_contains($cadena, ',') && str_contains($cadena, '.')) {
            $posComa = strrpos($cadena, ',');
            $posPunto = strrpos($cadena, '.');
            if ($posComa !== false && $posPunto !== false && $posComa > $posPunto) {
                // Formato 1.234,56 -> quitar puntos y cambiar coma por punto
                $cadena = str_replace('.', '', $cadena);
                $cadena = str_replace(',', '.', $cadena);
            } else {
                // Formato 1,234.56 -> quitar comas
                $cadena = str_replace(',', '', $cadena);
            }
        } elseif (str_contains($cadena, ',')) {
            // Solo coma decimal (204869,93)
            $cadena = str_replace(',', '.', $cadena);
        }

        if (!is_numeric($cadena)) {
            return null;
        }

        return (float)$cadena;
    }

    private function getTempDir(): string
    {
        $dir = storage_path('lista_precios/temp');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function guardarPayloadTemporal(string $key, array $payload): void
    {
        $file = $this->getTempDir() . DIRECTORY_SEPARATOR . $key . '.json';
        file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function obtenerPayloadTemporal(string $key): ?array
    {
        $file = $this->getTempDir() . DIRECTORY_SEPARATOR . $key . '.json';
        if (!file_exists($file)) {
            return null;
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);
        return is_array($data) ? $data : null;
    }

    private function borrarPayloadTemporal(string $key): void
    {
        $file = $this->getTempDir() . DIRECTORY_SEPARATOR . $key . '.json';
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
