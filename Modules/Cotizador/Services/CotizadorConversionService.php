<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use App\Core\Auth\Auth;
use App\Core\Database\Connection;
use App\Modules\Presupuestos\Domain\CondicionesComerciales;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use PDO;
use RuntimeException;
use Throwable;

/**
 * CotizadorConversionService
 *
 * Convierte formalmente una cotización de mostrador guardada en un Presupuesto
 * del sistema dentro de una transacción atómica, conservando exactamente todos
 * los precios, descuentos, condición fiscal/IVA, ítems y snapshots originales.
 */
class CotizadorConversionService
{
    private PDO $pdo;
    private MySqlPresupuestoRepository $presupuestoRepo;
    private ?bool $hasConvertidoPorCols = null;

    public function __construct(
        ?PDO $pdo = null,
        ?PresupuestoRepositoryInterface $presupuestoRepo = null
    ) {
        $this->pdo = $pdo ?? Connection::getPdo();
        if ($presupuestoRepo instanceof MySqlPresupuestoRepository) {
            $this->presupuestoRepo = $presupuestoRepo;
        } else {
            $this->presupuestoRepo = new MySqlPresupuestoRepository($this->pdo);
        }
    }

    /**
     * Convierte una cotización existente a un Presupuesto formal en estado confirmado.
     *
     * @return array{
     *   success: bool,
     *   presupuesto_id: int|null,
     *   presupuesto_numero: string|null,
     *   cotizacion_id: int,
     *   cotizacion_numero: string|null,
     *   already_converted: bool,
     *   message: string
     * }
     */
    public function convertirAPresupuesto(
        int $cotizacionId,
        int $empresaId = 1,
        ?int $usuarioId = null,
        string $usuarioNombre = 'sistema'
    ): array {
        if ($cotizacionId <= 0) {
            return $this->errorResult($cotizacionId, 'Identificador de cotización inválido.');
        }

        if (Auth::user() !== null && !Auth::can('cotizador.convertir')) {
            return $this->errorResult(
                $cotizacionId,
                'No posee el permiso cotizador.convertir para convertir cotizaciones a presupuesto.'
            );
        }

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $stmtCot = $this->pdo->prepare("
                SELECT *
                FROM `cotizaciones`
                WHERE `id` = :id AND `empresa_id` = :empresa_id
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCot->execute([
                'id' => $cotizacionId,
                'empresa_id' => $empresaId,
            ]);
            $cot = $stmtCot->fetch(PDO::FETCH_ASSOC);

            if (!$cot) {
                throw new RuntimeException('La cotización solicitada no existe o no pertenece a la empresa activa.');
            }

            $cotNumero = (string)$cot['numero'];
            $estadoCot = (string)$cot['estado'];

            if ($estadoCot === 'anulada') {
                throw new RuntimeException("La cotización {$cotNumero} está anulada y no puede convertirse a presupuesto.");
            }

            if ($estadoCot === 'convertida' || !empty($cot['presupuesto_id'])) {
                $existingNum = !empty($cot['presupuesto_id']) ? (string)$cot['presupuesto_id'] : null;
                $existingPid = $existingNum !== null ? $this->presupuestoRepo->getNumericId($existingNum) : null;
                if ($iniciarTx && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                return [
                    'success' => false,
                    'presupuesto_id' => $existingPid,
                    'presupuesto_numero' => $existingNum,
                    'cotizacion_id' => $cotizacionId,
                    'cotizacion_numero' => $cotNumero,
                    'already_converted' => true,
                    'message' => $existingNum !== null
                        ? "La cotización {$cotNumero} ya fue convertida previamente al presupuesto #{$existingNum}."
                        : "La cotización {$cotNumero} ya se encuentra en estado convertida.",
                ];
            }

            if (!empty($cot['venta_id'])) {
                throw new RuntimeException("La cotización {$cotNumero} ya tiene una venta asociada (#{$cot['venta_id']}).");
            }

            if ($this->presupuestoRepo->supportsCotizadorTraceColumns()) {
                $stmtDup = $this->pdo->prepare("
                    SELECT `id`, `numero`
                    FROM `presupuestos`
                    WHERE `cotizacion_id` = :cid
                    LIMIT 1
                ");
                $stmtDup->execute(['cid' => $cotizacionId]);
                $dupPres = $stmtDup->fetch(PDO::FETCH_ASSOC);
                if ($dupPres) {
                    if ($iniciarTx && $this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    return [
                        'success' => false,
                        'presupuesto_id' => (int)$dupPres['id'],
                        'presupuesto_numero' => (string)$dupPres['numero'],
                        'cotizacion_id' => $cotizacionId,
                        'cotizacion_numero' => $cotNumero,
                        'already_converted' => true,
                        'message' => "Ya existe el presupuesto #{$dupPres['numero']} vinculado a la cotización {$cotNumero}.",
                    ];
                }
            }

            $stmtItems = $this->pdo->prepare("
                SELECT *
                FROM `cotizacion_items`
                WHERE `cotizacion_id` = :cid
                ORDER BY `orden` ASC, `id` ASC
            ");
            $stmtItems->execute(['cid' => $cotizacionId]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                throw new RuntimeException("La cotización {$cotNumero} no posee ítems para convertir.");
            }

            $tipologias = [];
            foreach ($items as $idx => $item) {
                $tipologias[] = $this->mapearItemATipologia($item, (int)$idx);
            }

            $numeroPresupuesto = $this->presupuestoRepo->generarSiguienteNumero();
            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');

            $condiciones = $this->construirCondicionesComerciales($cot);
            $totales = $this->construirTotales($cot);
            $clienteSnapshot = $this->construirClienteSnapshot($cot);
            $obraSnapshot = $this->construirObraSnapshot($cot);

            $emisor = is_array(company()) ? company() : [];
            $snapshotTarifas = json_decode((string)($cot['snapshot_tarifas_json'] ?? 'null'), true);

            $presupuesto = new Presupuesto(
                numero: $numeroPresupuesto,
                fechaOriginal: $today,
                fechaNormalizada: $today,
                cliente: $clienteSnapshot,
                obra: $obraSnapshot,
                emisor: $emisor,
                tipologias: $tipologias,
                totales: $totales,
                condiciones: $condiciones,
                provenance: [
                    'origen' => 'cotizador',
                    'cotizacion_id' => (string)$cotizacionId,
                    'cotizacion_numero' => $cotNumero,
                    'convertido_el' => $now,
                    'convertido_por_id' => $usuarioId !== null ? (string)$usuarioId : '',
                    'convertido_por' => $usuarioNombre,
                ],
                camposEditablesData: null,
                estado: 'confirmado',
                fechaAlta: $now,
                origen: 'cotizador',
                gestionOperativa: null,
                clienteId: !empty($cot['cliente_id']) ? (string)$cot['cliente_id'] : null,
                mail: ['estado' => 'no_enviado', 'fecha' => null],
                anulado: false,
                anuladoEn: null,
                anuladoPor: null,
                legacySource: 'cotizador',
                legacyId: $cotNumero,
                cotizacionId: $cotizacionId,
                ventaId: null,
                convertidoEl: $now
            );

            $saved = $this->presupuestoRepo->save($presupuesto);
            if (!$saved) {
                throw new RuntimeException('No se pudo persistir el presupuesto generado en la base de datos.');
            }

            $presupuestoNumericId = $this->presupuestoRepo->getNumericId($numeroPresupuesto);
            if ($presupuestoNumericId === null) {
                throw new RuntimeException("No se pudo recuperar el identificador numérico del presupuesto #{$numeroPresupuesto}.");
            }

            // Preservar snapshot integral de cotización + tarifas + ítems manteniendo compatibilidad con Presupuesto::fromArray()
            $snapshotData = $presupuesto->toArray();
            $snapshotData['cotizador_origen_snapshot'] = [
                'cotizacion' => [
                    'id' => (int)$cot['id'],
                    'empresa_id' => (int)$cot['empresa_id'],
                    'numero' => $cotNumero,
                    'estado_previo' => $estadoCot,
                    'cliente_id' => $cot['cliente_id'] !== null ? (int)$cot['cliente_id'] : null,
                    'cliente_nombre' => (string)$cot['cliente_nombre'],
                    'cliente_telefono' => $cot['cliente_telefono'],
                    'cliente_email' => $cot['cliente_email'],
                    'cliente_direccion' => $cot['cliente_direccion'],
                    'cliente_cuit_dni' => $cot['cliente_cuit_dni'],
                    'usuario_id' => $cot['usuario_id'] !== null ? (int)$cot['usuario_id'] : null,
                    'usuario_nombre' => (string)$cot['usuario_nombre'],
                    'subtotal' => round((float)$cot['subtotal'], 2),
                    'iva_condicion' => (string)$cot['iva_condicion'],
                    'alicuota_iva' => (float)$cot['alicuota_iva'],
                    'base_imponible' => round((float)$cot['base_imponible'], 2),
                    'descuento_porcentaje' => round((float)$cot['descuento_porcentaje'], 2),
                    'descuento_monto' => round((float)$cot['descuento_monto'], 2),
                    'iva_monto' => round((float)$cot['iva_monto'], 2),
                    'total' => round((float)$cot['total'], 2),
                    'observaciones' => $cot['observaciones'],
                    'validez_dias' => (int)$cot['validez_dias'],
                    'token_publico' => (string)$cot['token_publico'],
                    'created_at' => $cot['created_at'],
                ],
                'items' => array_map(static function (array $it): array {
                    $it['parametros_calculo'] = json_decode((string)($it['parametros_calculo_json'] ?? 'null'), true);
                    return $it;
                }, $items),
                'snapshot_tarifas' => is_array($snapshotTarifas) ? $snapshotTarifas : null,
                'convertido_el' => $now,
                'convertido_por_id' => $usuarioId,
                'convertido_por' => $usuarioNombre,
            ];

            $snapshotJson = json_encode($snapshotData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($snapshotJson !== false) {
                $stmtSnap = $this->pdo->prepare("
                    UPDATE `presupuestos`
                    SET `import_snapshot_json` = :snap
                    WHERE `id` = :id
                ");
                $stmtSnap->execute([
                    'snap' => $snapshotJson,
                    'id' => $presupuestoNumericId,
                ]);
            }

            if ($this->supportsCotizadorConvertColumns()) {
                $stmtUpdCot = $this->pdo->prepare("
                    UPDATE `cotizaciones`
                    SET `estado` = 'convertida',
                        `presupuesto_id` = :presupuesto_numero,
                        `convertido_el` = :convertido_el,
                        `convertido_por_id` = :convertido_por_id,
                        `convertido_por` = :convertido_por
                    WHERE `id` = :id AND `empresa_id` = :empresa_id
                ");
                $stmtUpdCot->execute([
                    'presupuesto_numero' => $numeroPresupuesto,
                    'convertido_el' => $now,
                    'convertido_por_id' => $usuarioId,
                    'convertido_por' => $usuarioNombre,
                    'id' => $cotizacionId,
                    'empresa_id' => $empresaId,
                ]);
            } else {
                $stmtUpdCot = $this->pdo->prepare("
                    UPDATE `cotizaciones`
                    SET `estado` = 'convertida',
                        `presupuesto_id` = :presupuesto_numero,
                        `convertido_el` = :convertido_el
                    WHERE `id` = :id AND `empresa_id` = :empresa_id
                ");
                $stmtUpdCot->execute([
                    'presupuesto_numero' => $numeroPresupuesto,
                    'convertido_el' => $now,
                    'id' => $cotizacionId,
                    'empresa_id' => $empresaId,
                ]);
            }

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return [
                'success' => true,
                'presupuesto_id' => $presupuestoNumericId,
                'presupuesto_numero' => $numeroPresupuesto,
                'cotizacion_id' => $cotizacionId,
                'cotizacion_numero' => $cotNumero,
                'already_converted' => false,
                'message' => "Cotización {$cotNumero} convertida correctamente al Presupuesto #{$numeroPresupuesto}.",
            ];
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return $this->errorResult($cotizacionId, $e->getMessage(), $cot['numero'] ?? null);
        }
    }

    /**
     * Transforma un ítem de `cotizacion_items` en una `Tipologia` del dominio Presupuestos.
     *
     * @param array<string, mixed> $item
     */
    private function mapearItemATipologia(array $item, int $index): Tipologia
    {
        $tipo = (string)($item['tipo_producto'] ?? 'servicio');
        $descripcion = trim((string)($item['descripcion'] ?? 'Ítem cotizado'));
        $cantidad = max(1, (int)($item['cantidad'] ?? 1));

        $paramsRaw = json_decode((string)($item['parametros_calculo_json'] ?? 'null'), true);
        $params = is_array($paramsRaw) ? $paramsRaw : [];

        $anchoMm = isset($item['ancho_mm']) && (int)$item['ancho_mm'] > 0 ? (int)$item['ancho_mm'] : null;
        $altoMm = isset($item['alto_mm']) && (int)$item['alto_mm'] > 0 ? (int)$item['alto_mm'] : null;
        $tieneMedidas = $anchoMm !== null && $altoMm !== null;

        $anchoOriginal = $tieneMedidas ? (string)$anchoMm : null;
        $altoOriginal = $tieneMedidas ? (string)$altoMm : null;
        $anchoNormalizado = $tieneMedidas
            ? (isset($item['ancho_m']) && (float)$item['ancho_m'] > 0 ? (float)$item['ancho_m'] : round($anchoMm / 1000.0, 4))
            : null;
        $altoNormalizado = $tieneMedidas
            ? (isset($item['alto_m']) && (float)$item['alto_m'] > 0 ? (float)$item['alto_m'] : round($altoMm / 1000.0, 4))
            : null;

        $precioUnitario = round((float)($item['precio_unitario'] ?? 0.0), 2);
        $precioTotal = round((float)($item['subtotal'] ?? ($precioUnitario * $cantidad)), 2);

        $categoriaItem = 'servicio';
        $codigo = null;
        $tipoAbertura = $descripcion;
        $linea = null;
        $vidrio = null;
        $terminacion = null;

        switch ($tipo) {
            case 'ventana':
                $categoriaItem = 'abertura';
                $linea = !empty($params['linea']) ? (string)$params['linea'] : null;
                $vidrio = !empty($params['vidrio']) ? (string)$params['vidrio'] : null;
                $tipoAbertura = !empty($params['tipologia']) ? (string)$params['tipologia'] : $descripcion;
                $codigo = !empty($params['tipologia_codigo'])
                    ? (string)$params['tipologia_codigo']
                    : ('POS-' . ($index + 1));
                break;

            case 'mosquitero':
                $categoriaItem = 'mosquitero';
                $linea = !empty($params['perfil']) ? (string)$params['perfil'] : null;
                $terminacion = !empty($params['tela']) ? (string)$params['tela'] : null;
                $tipoAbertura = $descripcion;
                $codigo = !empty($params['perfil_codigo'])
                    ? (string)$params['perfil_codigo']
                    : ('MOS-' . ($index + 1));
                break;

            case 'vidrio':
                $categoriaItem = 'vidrio';
                $vidrio = !empty($params['vidrio']) ? (string)$params['vidrio'] : $descripcion;
                $tipoAbertura = $vidrio;
                $codigo = !empty($params['vidrio_codigo'])
                    ? (string)$params['vidrio_codigo']
                    : ('VID-' . ($index + 1));
                break;

            case 'espejo':
                $categoriaItem = 'espejo';
                $vidrio = !empty($params['espejo']) ? (string)$params['espejo'] : $descripcion;
                $tipoAbertura = $vidrio;
                $termParts = [];
                if (!empty($params['pulido'])) {
                    $termParts[] = 'Pulido';
                }
                if (!empty($params['biselado'])) {
                    $termParts[] = 'Biselado';
                }
                if (!empty($params['marco_perimetral'])) {
                    $termParts[] = 'Marco perimetral';
                }
                $terminacion = !empty($termParts) ? implode(' + ', $termParts) : 'Estándar';
                $codigo = !empty($params['espejo_codigo'])
                    ? (string)$params['espejo_codigo']
                    : ('ESP-' . ($index + 1));
                break;

            case 'mampara':
                $categoriaItem = 'mampara';
                $tipoAbertura = !empty($params['modelo']) ? (string)$params['modelo'] : $descripcion;
                $terminacion = 'Precio fijo catálogo';
                $codigo = !empty($params['mampara_codigo'])
                    ? (string)$params['mampara_codigo']
                    : ('MAM-' . ($index + 1));
                break;

            case 'servicio':
            default:
                $categoriaItem = 'servicio';
                $tipoAbertura = !empty($params['servicio']) ? (string)$params['servicio'] : $descripcion;
                $codigo = !empty($params['servicio_codigo'])
                    ? (string)$params['servicio_codigo']
                    : ('SRV-' . ($index + 1));
                break;
        }

        $camposCustom = $this->construirCamposCustom($tipo, $item, $params);

        $provenance = [
            'origen' => 'cotizador',
            'cotizacion_item_id' => (string)($item['id'] ?? ''),
            'tipo_producto' => $tipo,
            'parametros_calculo_json' => (string)($item['parametros_calculo_json'] ?? '{}'),
        ];

        return new Tipologia(
            codigo: $codigo,
            cantidad: $cantidad,
            descripcionOriginal: $descripcion,
            tipoAbertura: $tipoAbertura,
            cantidadHojas: null,
            anchoOriginal: $anchoOriginal,
            altoOriginal: $altoOriginal,
            anchoNormalizado: $anchoNormalizado,
            altoNormalizado: $altoNormalizado,
            medidasNormalizadas: $tieneMedidas,
            linea: $linea,
            color: null,
            vidrio: $vidrio,
            accesorios: [],
            drawing: null,
            lineasCeldasOriginales: [$descripcion],
            provenance: $provenance,
            precioUnitario: $precioUnitario,
            precioTotal: $precioTotal,
            camposEditablesData: null,
            accesoriosOriginales: null,
            accesoriosModificados: false,
            eliminado: false,
            precioUnitarioOriginal: $precioUnitario,
            precioTotalOriginal: $precioTotal,
            componentes: [],
            componentesOriginales: [],
            categoriaItem: $categoriaItem,
            tipoItem: $tipoAbertura,
            espesor: null,
            terminacion: $terminacion,
            observaciones: null,
            camposCustom: $camposCustom,
            precioUnitarioBase: $precioUnitario,
            anchoMm: $anchoMm,
            altoMm: $altoMm
        );
    }

    /**
     * Genera pares legibles {nombre, valor} para visualización en Editor/Preview de Presupuestos.
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $params
     * @return array<int, array{nombre: string, valor: string}>
     */
    private function construirCamposCustom(string $tipo, array $item, array $params): array
    {
        $rows = [
            ['nombre' => 'Origen Cotizador', 'valor' => ucfirst($tipo)],
        ];

        if ($tipo === 'ventana') {
            if (!empty($params['linea'])) {
                $rows[] = ['nombre' => 'Línea', 'valor' => (string)$params['linea']];
            }
            if (!empty($params['tipologia'])) {
                $rows[] = ['nombre' => 'Tipología', 'valor' => (string)$params['tipologia']];
            }
            if (isset($params['kg_estimados']) || isset($params['kg_aluminio'])) {
                $kg = (float)($params['kg_estimados'] ?? $params['kg_aluminio']);
                $rows[] = ['nombre' => 'Aluminio estimado', 'valor' => number_format($kg, 3, ',', '.') . ' kg'];
            }
            if (!empty($params['vidrio'])) {
                $sup = isset($params['superficie_vidrio']) ? ' (' . number_format((float)$params['superficie_vidrio'], 3, ',', '.') . ' m²)' : '';
                $rows[] = ['nombre' => 'Vidrio', 'valor' => (string)$params['vidrio'] . $sup];
            }
            if (isset($params['precio_aluminio']) && isset($params['precio_vidrio'])) {
                $rows[] = [
                    'nombre' => 'Desglose unitario',
                    'valor' => 'Alum: $' . number_format((float)$params['precio_aluminio'], 2, ',', '.')
                        . ' | Vidrio: $' . number_format((float)$params['precio_vidrio'], 2, ',', '.'),
                ];
            }
        } elseif ($tipo === 'vidrio') {
            if (isset($params['superficie'])) {
                $rows[] = ['nombre' => 'Superficie', 'valor' => number_format((float)$params['superficie'], 3, ',', '.') . ' m²'];
            }
            if (isset($params['precio_m2'])) {
                $rows[] = ['nombre' => 'Tarifa m²', 'valor' => '$' . number_format((float)$params['precio_m2'], 2, ',', '.')];
            }
        } elseif ($tipo === 'espejo') {
            if (isset($params['superficie'])) {
                $rows[] = ['nombre' => 'Superficie', 'valor' => number_format((float)$params['superficie'], 3, ',', '.') . ' m²'];
            }
            if (isset($params['perimetro_ml'])) {
                $rows[] = ['nombre' => 'Perímetro', 'valor' => number_format((float)$params['perimetro_ml'], 3, ',', '.') . ' ml'];
            }
            if (!empty($params['pulido']) && isset($params['precio_pulido'])) {
                $rows[] = ['nombre' => 'Adicional Pulido', 'valor' => '$' . number_format((float)$params['precio_pulido'], 2, ',', '.')];
            }
            if (!empty($params['biselado']) && isset($params['precio_biselado'])) {
                $rows[] = ['nombre' => 'Adicional Biselado', 'valor' => '$' . number_format((float)$params['precio_biselado'], 2, ',', '.')];
            }
            if (!empty($params['marco_perimetral']) && isset($params['precio_marco'])) {
                $rows[] = ['nombre' => 'Adicional Marco Perimetral', 'valor' => '$' . number_format((float)$params['precio_marco'], 2, ',', '.')];
            }
        } elseif ($tipo === 'mosquitero') {
            if (!empty($params['perfil'])) {
                $ml = isset($params['ml_perfil']) ? ' (' . number_format((float)$params['ml_perfil'], 3, ',', '.') . ' ml)' : '';
                $rows[] = ['nombre' => 'Perfil', 'valor' => (string)$params['perfil'] . $ml];
            }
            if (!empty($params['tela'])) {
                $m2 = isset($params['m2_tela']) ? ' (' . number_format((float)$params['m2_tela'], 3, ',', '.') . ' m²)' : '';
                $rows[] = ['nombre' => 'Tela', 'valor' => (string)$params['tela'] . $m2];
            }
        } elseif ($tipo === 'mampara') {
            if (!empty($params['modelo'])) {
                $rows[] = ['nombre' => 'Modelo', 'valor' => (string)$params['modelo']];
            }
            if (isset($params['precio_fijo'])) {
                $rows[] = ['nombre' => 'Tarifa fija', 'valor' => '$' . number_format((float)$params['precio_fijo'], 2, ',', '.')];
            }
        } elseif ($tipo === 'servicio') {
            if (!empty($params['servicio'])) {
                $rows[] = ['nombre' => 'Servicio', 'valor' => (string)$params['servicio']];
            }
        }

        if (!empty($item['ancho_mm']) && !empty($item['alto_mm'])) {
            $rows[] = [
                'nombre' => 'Medidas',
                'valor' => (int)$item['ancho_mm'] . ' × ' . (int)$item['alto_mm'] . ' mm',
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $cot
     */
    private function construirCondicionesComerciales(array $cot): CondicionesComerciales
    {
        $condsDefault = company('condiciones_comerciales') ?? [];
        $validezDias = max(1, (int)($cot['validez_dias'] ?? 7));
        $validezTexto = $validezDias . ($validezDias === 1 ? ' día' : ' días');

        $obsTexto = trim((string)($cot['observaciones'] ?? ''));
        $obsList = [];
        if ($obsTexto !== '') {
            $obsList = array_values(array_filter(
                array_map('trim', explode("\n", $obsTexto)),
                static fn (string $v): bool => $v !== ''
            ));
        } elseif (!empty($condsDefault['observaciones_default']) && is_array($condsDefault['observaciones_default'])) {
            $obsList = $condsDefault['observaciones_default'];
        }

        return new CondicionesComerciales(
            textoOriginal: $obsTexto,
            anticipo: isset($condsDefault['anticipo']) ? (string)$condsDefault['anticipo'] : null,
            saldo: isset($condsDefault['saldo']) ? (string)$condsDefault['saldo'] : null,
            plazoEntrega: isset($condsDefault['plazo_entrega']) ? (string)$condsDefault['plazo_entrega'] : null,
            validez: $validezTexto,
            clausulaAjuste: isset($condsDefault['clausula_ajuste']) ? (string)$condsDefault['clausula_ajuste'] : null,
            observaciones: $obsList
        );
    }

    /**
     * @param array<string, mixed> $cot
     * @return array<string, mixed>
     */
    private function construirTotales(array $cot): array
    {
        $subtotal = round((float)($cot['subtotal'] ?? 0.0), 2);
        $ivaCondicion = trim((string)($cot['iva_condicion'] ?? 'Consumidor final'));
        if ($ivaCondicion === '') {
            $ivaCondicion = 'Consumidor final';
        }
        $alicuota = isset($cot['alicuota_iva']) && is_numeric($cot['alicuota_iva'])
            ? (float)$cot['alicuota_iva']
            : 0.21;
        $descPorc = round((float)($cot['descuento_porcentaje'] ?? 0.0), 2);
        $descMonto = round((float)($cot['descuento_monto'] ?? 0.0), 2);
        $baseImponible = round((float)($cot['base_imponible'] ?? max(0.0, $subtotal - $descMonto)), 2);
        $ivaCalculado = round((float)($cot['iva_monto'] ?? 0.0), 2);
        $totalCalculado = round((float)($cot['total'] ?? ($baseImponible + $ivaCalculado)), 2);

        return [
            'subtotal' => $subtotal,
            'subtotal_original' => $subtotal,
            'iva_condicion' => $ivaCondicion,
            'alicuota_iva' => $alicuota,
            'base_imponible' => $baseImponible,
            'descuento_efectivo_porcentaje' => $descPorc,
            'descuento_efectivo_monto' => $descMonto,
            'iva_calculado' => $ivaCalculado,
            'total_calculado' => $totalCalculado,
            'simbolo' => '$',
            'moneda' => 'ARS',
        ];
    }

    /**
     * @param array<string, mixed> $cot
     * @return array<string, mixed>
     */
    private function construirClienteSnapshot(array $cot): array
    {
        $nombre = trim((string)($cot['cliente_nombre'] ?? 'Consumidor Final'));
        if ($nombre === '') {
            $nombre = 'Consumidor Final';
        }

        return [
            'id' => !empty($cot['cliente_id']) ? (string)$cot['cliente_id'] : null,
            'nombre' => $nombre,
            'razon_social' => $nombre,
            'cuit_dni' => !empty($cot['cliente_cuit_dni']) ? (string)$cot['cliente_cuit_dni'] : null,
            'telefono' => !empty($cot['cliente_telefono']) ? (string)$cot['cliente_telefono'] : null,
            'email' => !empty($cot['cliente_email']) ? (string)$cot['cliente_email'] : null,
            'direccion' => !empty($cot['cliente_direccion']) ? (string)$cot['cliente_direccion'] : null,
            'contacto' => $nombre,
        ];
    }

    /**
     * @param array<string, mixed> $cot
     * @return array<string, mixed>
     */
    private function construirObraSnapshot(array $cot): array
    {
        $dir = trim((string)($cot['cliente_direccion'] ?? ''));

        return [
            'nombre' => $dir !== '' ? $dir : ('Cotización ' . (string)$cot['numero']),
            'etapa' => 'Mostrador',
            'direccion_completa' => $dir,
        ];
    }

    private function supportsCotizadorConvertColumns(): bool
    {
        if ($this->hasConvertidoPorCols !== null) {
            return $this->hasConvertidoPorCols;
        }
        try {
            $this->hasConvertidoPorCols = (bool)$this->pdo->query("SHOW COLUMNS FROM `cotizaciones` LIKE 'convertido_por_id'")->fetch();
        } catch (Throwable) {
            $this->hasConvertidoPorCols = false;
        }
        return $this->hasConvertidoPorCols;
    }

    /**
     * @return array{
     *   success: bool,
     *   presupuesto_id: null,
     *   presupuesto_numero: null,
     *   cotizacion_id: int,
     *   cotizacion_numero: string|null,
     *   already_converted: bool,
     *   message: string
     * }
     */
    private function errorResult(int $cotizacionId, string $message, ?string $cotNumero = null): array
    {
        return [
            'success' => false,
            'presupuesto_id' => null,
            'presupuesto_numero' => null,
            'cotizacion_id' => $cotizacionId,
            'cotizacion_numero' => $cotNumero,
            'already_converted' => false,
            'message' => $message,
        ];
    }
}
