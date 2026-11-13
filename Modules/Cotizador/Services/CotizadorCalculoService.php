<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use App\Core\Database\Connection;
use PDO;
use RuntimeException;

/**
 * CotizadorCalculoService
 *
 * Motor autoritativo y determinista de cálculo de carpinterías, vidrios, espejos,
 * mosquiteros, mamparas y adicionales para mostrador.
 * Es la fuente de la verdad para el backend PHP (JavaScript solo provee preview).
 */
class CotizadorCalculoService
{
    private PDO $pdo;
    private CotizadorCoeficientesService $coeficientesService;

    public function __construct(?PDO $pdo = null, ?CotizadorCoeficientesService $coefService = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->coeficientesService = $coefService ?? new CotizadorCoeficientesService($this->pdo);
    }

    /**
     * Obtiene el mapa indexado de tarifas activas por categoría y código.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public function getMapaTarifas(int $empresaId = 1): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `cotizador_tarifas` WHERE `empresa_id` = ? AND `activo` = 1");
        $stmt->execute([$empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $mapa = [];
        foreach ($rows as $r) {
            $cat = strtolower((string)$r['categoria']);
            $cod = strtolower((string)$r['codigo']);
            $mapa[$cat][$cod] = $r;
        }

        // Configuración comercial general de aluminio
        $stmtCfg = $this->pdo->prepare("SELECT `clave`, `valor` FROM `cotizador_config` WHERE `empresa_id` = ?");
        $stmtCfg->execute([$empresaId]);
        $cfg = $stmtCfg->fetchAll(PDO::FETCH_KEY_PAIR);

        $precioBase = isset($cfg['aluminio_precio_base']) ? (float)$cfg['aluminio_precio_base'] : 0.0;
        $indiceAum = isset($cfg['aluminio_indice_aumento']) ? (float)$cfg['aluminio_indice_aumento'] : 0.0;
        $precioFinal = round($precioBase * (1.0 + ($indiceAum / 100.0)), 2);

        $mapa['config_aluminio'] = [
            'precio_base'    => $precioBase,
            'indice_aumento' => $indiceAum,
            'precio_final'   => $precioFinal,
        ];

        // Matriz de coeficientes por tipología y catálogo oficial
        $mapa['coeficientes_tipologia'] = $this->coeficientesService->getMatrizCoeficientes($empresaId);
        $mapa['catalogo_tipologias']    = $this->coeficientesService->getCatalogoTipologias();

        return $mapa;
    }

    /**
     * Resuelve una tarifa de forma flexible buscando por código normalizado o nombre.
     */
    private function buscarTarifa(array $tarifasCat, string $busqueda): ?array
    {
        $key = strtolower(trim($busqueda));
        if (isset($tarifasCat[$key])) {
            return $tarifasCat[$key];
        }

        // Buscar por código o nombre si difiere
        foreach ($tarifasCat as $cod => $t) {
            if ($cod === $key || strtolower((string)$t['codigo']) === $key || strtolower((string)$t['nombre']) === $key) {
                return $t;
            }
        }

        return null;
    }

    /**
     * Calcula rigurosamente un ítem individual en base a las reglas de negocio canónicas.
     *
     * @param array<string, mixed> $itemInput
     * @param array<string, array<string, array<string, mixed>>> $tarifas
     * @return array<string, mixed>
     */
    public function calcularItem(array $itemInput, array $tarifas): array
    {
        $tipo = strtolower(trim((string)($itemInput['tipo_producto'] ?? $itemInput['familia'] ?? '')));
        $cantidad = max(1, (int)($itemInput['cantidad'] ?? 1));

        $anchoMm = isset($itemInput['ancho_mm']) ? (int)$itemInput['ancho_mm'] : 0;
        $altoMm = isset($itemInput['alto_mm']) ? (int)$itemInput['alto_mm'] : 0;

        $anchoM = round($anchoMm / 1000.0, 4);
        $altoM = round($altoMm / 1000.0, 4);

        $precioUnitario = 0.0;
        $descripcion = '';
        $desglose = [];
        $itemAttrs = [];

        switch ($tipo) {
            case 'ventana':
                if ($anchoMm <= 0 || $altoMm <= 0) {
                    throw new RuntimeException("Las medidas de ancho y alto de la ventana deben ser mayores a 0 mm.");
                }

                $lineaRaw = strtolower(trim((string)($itemInput['linea_codigo'] ?? $itemInput['linea'] ?? $itemInput['desglose']['linea_codigo'] ?? $itemInput['desglose']['linea'] ?? '')));
                if ($lineaRaw === '') {
                    throw new RuntimeException("Debe especificar la línea de aluminio de la ventana.");
                }

                $tarifaAluminio = $this->buscarTarifa($tarifas['aluminio'] ?? [], $lineaRaw);
                if ($tarifaAluminio === null) {
                    throw new RuntimeException("La línea de aluminio '{$lineaRaw}' no existe o no está activa.");
                }

                // Tipología de abertura (11 tipologías oficiales)
                $tipologiaRaw = strtolower(trim((string)($itemInput['tipologia_codigo'] ?? $itemInput['tipologia'] ?? $itemInput['desglose']['tipologia_codigo'] ?? $itemInput['desglose']['tipologia'] ?? '')));
                if ($tipologiaRaw === '') {
                    throw new RuntimeException("Debe especificar la tipología de la ventana.");
                }

                $catalogoTip = CotizadorCoeficientesService::CATALOGO_TIPOLOGIAS;
                if (!array_key_exists($tipologiaRaw, $catalogoTip)) {
                    throw new RuntimeException("La tipología '{$tipologiaRaw}' no es válida en el catálogo.");
                }
                $tipologiaCodigo = $tipologiaRaw;
                $tipologiaNombre = $catalogoTip[$tipologiaCodigo]['nombre'] ?? ucfirst($tipologiaCodigo);

                // Determinación del precio final por kg: único para todas las líneas
                $configAlum = $tarifas['config_aluminio'] ?? [];
                $precioBaseAlum = (float)($configAlum['precio_base'] ?? 0.0);
                $indiceAumentoAlum = (float)($configAlum['indice_aumento'] ?? 0.0);

                if ($precioBaseAlum > 0.0) {
                    $precioKg = round($precioBaseAlum * (1.0 + ($indiceAumentoAlum / 100.0)), 2);
                } else {
                    $precioKg = (float)$tarifaAluminio['precio_unitario'];
                    $precioBaseAlum = $precioKg;
                }

                if ($precioKg <= 0.0) {
                    throw new RuntimeException("El precio por kg de aluminio no está configurado en las tarifas.");
                }

                // Coeficientes Base (B) y Altura (A) procedentes de cotizador_coeficientes_tipologia
                $coefData = $tarifas['coeficientes_tipologia'][$tipologiaCodigo][$lineaRaw] ?? null;
                $coefB = (float)($coefData['coeficiente_base'] ?? $coefData['coef_b'] ?? 0.0);
                $coefA = (float)($coefData['coeficiente_altura'] ?? $coefData['coef_a'] ?? 0.0);
                $activo = (int)($coefData['activo'] ?? 1);

                // Si no se encuentra en el array de tarifas, consultar directamente a la base de datos
                if (($coefB <= 0.0 || $coefA <= 0.0 || $activo !== 1) && isset($tarifaAluminio['empresa_id'])) {
                    $dbCoef = $this->coeficientesService->obtenerCoeficientes($tipologiaCodigo, $lineaRaw, (int)$tarifaAluminio['empresa_id']);
                    if ($dbCoef) {
                        $coefB = (float)($dbCoef['coef_b'] ?? 0.0);
                        $coefA = (float)($dbCoef['coef_a'] ?? 0.0);
                        $activo = (int)($dbCoef['activo'] ?? 1);
                    }
                }

                // Validación estricta: configuración pendiente o incompleta bloquea el cálculo
                if ($coefB <= 0.0 || $coefA <= 0.0 || $activo !== 1) {
                    throw new RuntimeException("Esta tipología todavía no tiene coeficientes configurados para la línea seleccionada.");
                }

                // FÓRMULA CANÓNICA VENTANAS:
                // KG = (Base en metros × Coeficiente B) + (Altura en metros × Coeficiente A)
                $kgBase = round($anchoM * $coefB, 4);
                $kgAlto = round($altoM * $coefA, 4);
                $kgTotalAluminio = round($kgBase + $kgAlto, 4);

                $precioAluminio = round($kgTotalAluminio * $precioKg, 2);

                // Cálculo del vidrio incorporado
                $vidrioRaw = trim((string)($itemInput['vidrio_codigo'] ?? $itemInput['vidrio'] ?? $itemInput['desglose']['vidrio_codigo'] ?? $itemInput['desglose']['vidrio'] ?? ''));
                if ($vidrioRaw === '') {
                    throw new RuntimeException("Debe especificar el tipo de vidrio de la ventana.");
                }

                $tarifaVidrio = $this->buscarTarifa($tarifas['vidrio'] ?? [], $vidrioRaw);
                if ($tarifaVidrio === null) {
                    throw new RuntimeException("El tipo de vidrio '{$vidrioRaw}' no existe o no está activo.");
                }

                if (!CotizadorTarifasService::tieneUso($tarifaVidrio['parametros_json'] ?? null, 'ventana')) {
                    throw new RuntimeException("La variante de vidrio '{$tarifaVidrio['nombre']}' no está habilitada para ventanas.");
                }

                $precioM2Vidrio = (float)$tarifaVidrio['precio_unitario'];
                if ($precioM2Vidrio <= 0.0) {
                    throw new RuntimeException("El vidrio '{$tarifaVidrio['nombre']}' no tiene un precio/m² configurado en las tarifas.");
                }

                $superficieVidrio = round($anchoM * $altoM, 4);
                $precioVidrio = round($superficieVidrio * $precioM2Vidrio, 2);

                // Total unitario ventana = Precio aluminio + Precio vidrio
                $precioUnitario = round($precioAluminio + $precioVidrio, 2);
                $prefijoAlum = preg_match('/^línea\b/i', $tarifaAluminio['nombre']) ? 'Ventana' : 'Ventana Línea';
                $descripcion = sprintf("%s %s — %s — %s", $prefijoAlum, $tarifaAluminio['nombre'], $tipologiaNombre, $tarifaVidrio['nombre']);

                $desglose = [
                    'linea'                     => $tarifaAluminio['nombre'],
                    'linea_codigo'              => $tarifaAluminio['codigo'],
                    'tipologia'                 => $tipologiaNombre,
                    'tipologia_codigo'          => $tipologiaCodigo,
                    'coeficiente_b'             => $coefB,
                    'coeficiente_a'             => $coefA,
                    'coef_b'                    => $coefB,
                    'coef_a'                    => $coefA,
                    'kg_aluminio'               => $kgTotalAluminio,
                    'kg_estimados'              => $kgTotalAluminio,
                    'precio_base_aluminio'      => $precioBaseAlum,
                    'indice_aumento_aluminio'   => $indiceAumentoAlum,
                    'precio_final_aluminio_kg'  => $precioKg,
                    'precio_kg'                 => $precioKg,
                    'precio_aluminio'           => $precioAluminio,
                    'vidrio'                    => $tarifaVidrio['nombre'],
                    'vidrio_codigo'             => $tarifaVidrio['codigo'],
                    'superficie_vidrio'         => $superficieVidrio,
                    'precio_m2_vidrio'          => $precioM2Vidrio,
                    'precio_vidrio'             => $precioVidrio,
                ];

                $itemAttrs = [
                    'linea_codigo'     => $tarifaAluminio['codigo'],
                    'linea'            => $tarifaAluminio['nombre'],
                    'tipologia_codigo' => $tipologiaCodigo,
                    'tipologia'        => $tipologiaNombre,
                    'vidrio_codigo'    => $tarifaVidrio['codigo'],
                    'vidrio'           => $tarifaVidrio['nombre'],
                ];
                break;

            case 'vidrio':
                if ($anchoMm <= 0 || $altoMm <= 0) {
                    throw new RuntimeException("Las medidas del vidrio deben ser mayores a 0 mm.");
                }

                $vidrioRaw = trim((string)($itemInput['vidrio_codigo'] ?? $itemInput['vidrio_tipo'] ?? $itemInput['vidrio'] ?? $itemInput['desglose']['vidrio_codigo'] ?? $itemInput['desglose']['vidrio'] ?? ''));
                if ($vidrioRaw === '') {
                    throw new RuntimeException("Debe especificar la variante de vidrio.");
                }

                $tarifaVidrio = $this->buscarTarifa($tarifas['vidrio'] ?? [], $vidrioRaw);
                if ($tarifaVidrio === null) {
                    throw new RuntimeException("El tipo de vidrio no existe o no está activo.");
                }

                if (!CotizadorTarifasService::tieneUso($tarifaVidrio['parametros_json'] ?? null, 'individual')) {
                    throw new RuntimeException("La variante de vidrio '{$tarifaVidrio['nombre']}' no está habilitada para venta directa.");
                }

                $precioM2 = (float)$tarifaVidrio['precio_unitario'];
                if ($precioM2 <= 0.0) {
                    throw new RuntimeException("El vidrio '{$tarifaVidrio['nombre']}' no tiene precio/m² configurado.");
                }

                $superficie = round($anchoM * $altoM, 4);
                $precioUnitario = round($superficie * $precioM2, 2);
                $descripcion = sprintf("Vidrio %s %d×%d mm (%.2f m²)", $tarifaVidrio['nombre'], $anchoMm, $altoMm, $superficie);

                $desglose = [
                    'vidrio'        => $tarifaVidrio['nombre'],
                    'vidrio_codigo' => $tarifaVidrio['codigo'],
                    'superficie'    => $superficie,
                    'precio_m2'     => $precioM2,
                ];

                $itemAttrs = [
                    'vidrio_codigo' => $tarifaVidrio['codigo'],
                    'vidrio'        => $tarifaVidrio['nombre'],
                ];
                break;

            case 'espejo':
                if ($anchoMm <= 0 || $altoMm <= 0) {
                    throw new RuntimeException("Las medidas del espejo deben ser mayores a 0 mm.");
                }

                $espejoRaw = trim((string)($itemInput['espejo_codigo'] ?? $itemInput['espesor'] ?? $itemInput['desglose']['espejo_codigo'] ?? $itemInput['desglose']['espejo'] ?? ''));
                if ($espejoRaw === '') {
                    throw new RuntimeException("Debe especificar la variante de espejo.");
                }

                $tarifaEspejo = $this->buscarTarifa($tarifas['espejo'] ?? [], $espejoRaw);
                if ($tarifaEspejo === null) {
                    throw new RuntimeException("El tipo de espejo no existe o no está activo.");
                }

                $precioM2 = (float)$tarifaEspejo['precio_unitario'];
                if ($precioM2 <= 0.0) {
                    throw new RuntimeException("El espejo '{$tarifaEspejo['nombre']}' no tiene precio/m² configurado.");
                }

                $superficie = round($anchoM * $altoM, 4);
                $precioBaseEspejo = round($superficie * $precioM2, 2);

                // Perímetro para terminaciones: (Base + Altura) * 2
                $perimetroMl = round(($anchoM + $altoM) * 2, 4);
                $precioPulido = 0.0;
                $precioBiselado = 0.0;
                $precioMarco = 0.0;

                $tarifaPulido = null;
                $tarifaBisel = null;
                $tarifaMarco = null;

                $adicionalesDesc = [];
                $llevaPulido = !empty($itemInput['con_pulido']) || !empty($itemInput['pulido_perimetral']) || !empty($itemInput['desglose']['pulido']);
                if ($llevaPulido) {
                    $tarifaPulido = $tarifas['espejo']['espejo_pulido'] ?? null;
                    $pPulidoMl = (float)($tarifaPulido['precio_unitario'] ?? 0.0);
                    $precioPulido = round($perimetroMl * $pPulidoMl, 2);
                    $adicionalesDesc[] = "Pulido de bordes";
                }

                $llevaBiselado = !empty($itemInput['con_biselado']) || !empty($itemInput['biselado']) || !empty($itemInput['desglose']['biselado']);
                if ($llevaBiselado) {
                    $tarifaBisel = $tarifas['espejo']['espejo_biselado'] ?? null;
                    $pBiselMl = (float)($tarifaBisel['precio_unitario'] ?? 0.0);
                    $precioBiselado = round($perimetroMl * $pBiselMl, 2);
                    $adicionalesDesc[] = "Biselado perimetral";
                }

                $tarifaMarco = null;
                $llevaMarco = !empty($itemInput['con_marco']) || !empty($itemInput['marco_perimetral']) || !empty($itemInput['marco']) || !empty($itemInput['desglose']['marco']) || !empty($itemInput['desglose']['marco_perimetral']);
                if ($llevaMarco) {
                    $tarifaMarco = $tarifas['espejo']['espejo_marco'] ?? null;
                    if ($tarifaMarco === null || empty($tarifaMarco['activo'])) {
                        throw new RuntimeException("La tarifa para Marco perimetral no está configurada o se encuentra inactiva.");
                    }
                    $pMarcoMl = (float)($tarifaMarco['precio_unitario'] ?? 0.0);
                    if ($pMarcoMl <= 0.0) {
                        throw new RuntimeException("La tarifa para Marco perimetral no tiene un precio válido asignado.");
                    }
                    $precioMarco = round($perimetroMl * $pMarcoMl, 2);
                    $adicionalesDesc[] = "Marco perimetral";
                }

                $precioUnitario = round($precioBaseEspejo + $precioPulido + $precioBiselado + $precioMarco, 2);
                $extraTxt = !empty($adicionalesDesc) ? " con " . implode(' y ', $adicionalesDesc) : "";
                $nomEsp = preg_replace('/^espejo\s+/i', '', (string)$tarifaEspejo['nombre']);
                $descripcion = sprintf("Espejo %s %d×%d mm (%.2f m²)%s", $nomEsp, $anchoMm, $altoMm, $superficie, $extraTxt);

                $desglose = [
                    'espejo'           => $tarifaEspejo['nombre'],
                    'espejo_codigo'    => $tarifaEspejo['codigo'],
                    'superficie'       => $superficie,
                    'superficie_m2'    => $superficie,
                    'precio_m2'        => $precioM2,
                    'precio_base'      => $precioBaseEspejo,
                    'perimetro_ml'     => $perimetroMl,
                    'perimetro_m'      => $perimetroMl,
                    'pulido'           => $llevaPulido,
                    'tarifa_pulido_ml' => $tarifaPulido ? (float)$tarifaPulido['precio_unitario'] : 0.0,
                    'precio_pulido'    => $precioPulido,
                    'biselado'         => $llevaBiselado,
                    'tarifa_bisel_ml'  => $tarifaBisel ? (float)$tarifaBisel['precio_unitario'] : 0.0,
                    'precio_biselado'  => $precioBiselado,
                    'marco'            => $llevaMarco,
                    'marco_perimetral' => $llevaMarco,
                    'marco_codigo'     => $tarifaMarco ? (string)$tarifaMarco['codigo'] : null,
                    'marco_nombre'     => $tarifaMarco ? (string)$tarifaMarco['nombre'] : null,
                    'tarifa_marco_ml'  => $tarifaMarco ? (float)$tarifaMarco['precio_unitario'] : 0.0,
                    'precio_marco'     => $precioMarco,
                ];

                $itemAttrs = [
                    'espejo_codigo'     => $tarifaEspejo['codigo'],
                    'espejo'            => $tarifaEspejo['nombre'],
                    'espesor'           => $tarifaEspejo['codigo'],
                    'pulido_perimetral' => $llevaPulido,
                    'biselado'          => $llevaBiselado,
                    'marco_perimetral'  => $llevaMarco,
                ];
                break;

            case 'mosquitero':
                if ($anchoMm <= 0 || $altoMm <= 0) {
                    throw new RuntimeException("Las medidas del mosquitero deben ser mayores a 0 mm.");
                }

                $perfilCod = trim((string)($itemInput['perfil_codigo'] ?? $itemInput['mosq_linea'] ?? $itemInput['perfil'] ?? $itemInput['desglose']['perfil_codigo'] ?? $itemInput['desglose']['perfil'] ?? ''));
                if ($perfilCod === '') {
                    $perfilCod = 'perfil_mosquitero';
                }
                $tarifaPerfil = $this->buscarTarifa($tarifas['mosquitero'] ?? [], $perfilCod) ?? ($tarifas['mosquitero']['perfil_mosquitero'] ?? null);

                $telaCod = trim((string)($itemInput['tela_codigo'] ?? $itemInput['tela'] ?? $itemInput['desglose']['tela_codigo'] ?? $itemInput['desglose']['tela'] ?? ''));
                if ($telaCod === '') {
                    $telaCod = 'tela_mosquitera';
                }
                $tarifaTela = $this->buscarTarifa($tarifas['mosquitero'] ?? [], $telaCod) ?? ($tarifas['mosquitero']['tela_mosquitera'] ?? null);

                if ($tarifaPerfil === null || $tarifaTela === null) {
                    throw new RuntimeException("Falta la configuración de tarifas para mosquitero (perfil o tela).");
                }

                $precioMlPerfil = (float)$tarifaPerfil['precio_unitario'];
                $precioM2Tela = (float)$tarifaTela['precio_unitario'];

                if ($precioMlPerfil <= 0.0 || $precioM2Tela <= 0.0) {
                    throw new RuntimeException("Debe configurar precios válidos mayores a cero para perfil y tela de mosquitero.");
                }

                // FÓRMULA CANÓNICA MOSQUITEROS:
                // ML = (Base × 2) + (Altura × 2)
                $mlPerfil = round(($anchoM * 2) + ($altoM * 2), 4);
                $precioPerfil = round($mlPerfil * $precioMlPerfil, 2);

                // Tela = Base × Altura × Precio/m²
                $m2Tela = round($anchoM * $altoM, 4);
                $precioTela = round($m2Tela * $precioM2Tela, 2);

                $precioUnitario = round($precioPerfil + $precioTela, 2);
                $descripcion = sprintf("Mosquitero %s con %s %d×%d mm", $tarifaPerfil['nombre'], $tarifaTela['nombre'], $anchoMm, $altoMm);

                $desglose = [
                    'perfil'           => $tarifaPerfil['nombre'],
                    'perfil_codigo'    => $tarifaPerfil['codigo'],
                    'ml_perfil'        => $mlPerfil,
                    'precio_ml_perfil' => $precioMlPerfil,
                    'precio_perfil'    => $precioPerfil,
                    'tela'             => $tarifaTela['nombre'],
                    'tela_codigo'      => $tarifaTela['codigo'],
                    'm2_tela'          => $m2Tela,
                    'precio_m2_tela'   => $precioM2Tela,
                    'precio_tela'      => $precioTela,
                ];

                $itemAttrs = [
                    'perfil_codigo' => $tarifaPerfil['codigo'],
                    'perfil'        => $tarifaPerfil['nombre'],
                    'tela_codigo'   => $tarifaTela['codigo'],
                    'tela'          => $tarifaTela['nombre'],
                ];
                break;

            case 'mampara':
                $modeloRaw = trim((string)($itemInput['mampara_codigo'] ?? $itemInput['modelo'] ?? $itemInput['desglose']['mampara_codigo'] ?? $itemInput['desglose']['modelo'] ?? ''));
                if ($modeloRaw === '') {
                    throw new RuntimeException("Debe especificar el modelo de mampara.");
                }
                $tarifaMampara = $this->buscarTarifa($tarifas['mampara'] ?? [], $modeloRaw);
                if ($tarifaMampara === null) {
                    throw new RuntimeException("El modelo de mampara seleccionado no existe o no está activo.");
                }

                $precioFijo = (float)$tarifaMampara['precio_unitario'];
                if ($precioFijo <= 0.0) {
                    throw new RuntimeException("La mampara '{$tarifaMampara['nombre']}' no tiene configurada una tarifa fija válida.");
                }

                // FÓRMULA CANÓNICA MAMPARAS: Precio fijo directo
                $precioUnitario = round($precioFijo, 2);
                $nomMam = preg_replace('/^mampara\s+(de\s+baño\s+)?/i', '', (string)$tarifaMampara['nombre']);
                $descripcion = sprintf("Mampara de Baño %s", $nomMam);

                $desglose = [
                    'modelo'         => $tarifaMampara['nombre'],
                    'mampara_codigo' => $tarifaMampara['codigo'],
                    'precio_fijo'    => $precioFijo,
                ];

                $itemAttrs = [
                    'mampara_codigo' => $tarifaMampara['codigo'],
                    'modelo'         => $tarifaMampara['nombre'],
                ];
                break;

            case 'servicio':
                $servRaw = trim((string)($itemInput['servicio_codigo'] ?? $itemInput['servicio'] ?? $itemInput['desglose']['servicio_codigo'] ?? $itemInput['desglose']['servicio'] ?? ''));
                if ($servRaw === '') {
                    throw new RuntimeException("Debe especificar el tipo de servicio.");
                }
                $tarifaServ = $this->buscarTarifa($tarifas['servicio'] ?? [], $servRaw);
                if ($tarifaServ === null) {
                    throw new RuntimeException("El servicio '{$servRaw}' no es válido.");
                }

                if (isset($itemInput['precio_unitario']) && is_numeric($itemInput['precio_unitario']) && (float)$itemInput['precio_unitario'] > 0) {
                    $precioUnitario = round((float)$itemInput['precio_unitario'], 2);
                } else {
                    $precioUnitario = (float)$tarifaServ['precio_unitario'];
                }

                $descripcion = (string)$tarifaServ['nombre'];
                $desglose = [
                    'servicio'        => $tarifaServ['nombre'],
                    'servicio_codigo' => $tarifaServ['codigo'],
                ];

                $itemAttrs = [
                    'servicio_codigo' => $tarifaServ['codigo'],
                    'servicio'        => $tarifaServ['nombre'],
                ];
                break;

            default:
                throw new RuntimeException("Familia de producto desconocida: '{$tipo}'.");
        }

        $subtotal = round($precioUnitario * $cantidad, 2);

        return array_merge([
            'tipo_producto'   => $tipo,
            'descripcion'     => $descripcion,
            'cantidad'        => $cantidad,
            'ancho_mm'        => $anchoMm,
            'alto_mm'         => $altoMm,
            'ancho_m'         => $anchoM,
            'alto_m'          => $altoM,
            'precio_unitario' => $precioUnitario,
            'subtotal'        => $subtotal,
        ], $itemAttrs, [
            'desglose'        => $desglose,
        ]);
    }
}
