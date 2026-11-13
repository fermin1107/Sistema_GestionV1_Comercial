<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use App\Core\Database\Connection;
use PDO;
use RuntimeException;

/**
 * CotizacionesService
 *
 * Servicio de persistencia y ciclo de vida de cotizaciones de mostrador.
 * Gestiona borradores, finalizaciones, numeración exclusiva y snapshots inmutables.
 */
class CotizacionesService
{
    private PDO $pdo;
    private CotizadorCalculoService $calculoService;

    public function __construct(?PDO $pdo = null, ?CotizadorCalculoService $calculoService = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->calculoService = $calculoService ?? new CotizadorCalculoService($this->pdo);
    }

    /**
     * Genera el siguiente número atómico de cotización (COT-00001).
     */
    public function generarSiguienteNumero(int $empresaId = 1): string
    {
        $stmt = $this->pdo->prepare("SELECT `ultimo_numero` FROM `cotizador_numerador` WHERE `empresa_id` = ? FOR UPDATE");
        $stmt->execute([$empresaId]);
        $actual = $stmt->fetchColumn();

        if ($actual === false) {
            $this->pdo->prepare("INSERT INTO `cotizador_numerador` (`empresa_id`, `ultimo_numero`) VALUES (?, 1)")->execute([$empresaId]);
            $num = 1;
        } else {
            $num = (int)$actual + 1;
            $this->pdo->prepare("UPDATE `cotizador_numerador` SET `ultimo_numero` = ? WHERE `empresa_id` = ?")->execute([$num, $empresaId]);
        }

        return sprintf("COT-%05d", $num);
    }

    /**
     * Guarda o actualiza una cotización completa con sus ítems calculados.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, cotizacion_id: int|null, numero: string|null, message: string}
     */
    public function guardarCotizacion(array $data, int $empresaId = 1, ?int $usuarioId = null, string $usuarioNombre = 'admin'): array
    {
        $itemsInput = $data['items'] ?? [];
        if (!is_array($itemsInput) || empty($itemsInput)) {
            return ['success' => false, 'cotizacion_id' => null, 'numero' => null, 'message' => 'La cotización debe contener al menos un producto o servicio.'];
        }

        // Obtener mapa de tarifas vigentes
        $tarifasVigentes = $this->calculoService->getMapaTarifas($empresaId);

        // Validar y recalcular todos los ítems en el servidor
        $itemsCalculados = [];
        $subtotalGeneral = 0.0;

        try {
            foreach ($itemsInput as $it) {
                // Normalizar datos de entrada: si faltan claves en la raíz pero están en desglose, propagarlas
                $itNormalizado = is_array($it) ? $it : [];
                if (!empty($itNormalizado['desglose']) && is_array($itNormalizado['desglose'])) {
                    foreach ($itNormalizado['desglose'] as $dk => $dv) {
                        if (!array_key_exists($dk, $itNormalizado) || $itNormalizado[$dk] === null || $itNormalizado[$dk] === '') {
                            $itNormalizado[$dk] = $dv;
                        }
                    }
                }
                $calc = $this->calculoService->calcularItem($itNormalizado, $tarifasVigentes);
                $itemsCalculados[] = $calc;
                $subtotalGeneral += $calc['subtotal'];
            }
        } catch (\Throwable $e) {
            return ['success' => false, 'cotizacion_id' => null, 'numero' => null, 'message' => $e->getMessage()];
        }

        // Condiciones fiscales compatibles con Presupuestos
        $ivaCondicion = trim((string)($data['iva_condicion'] ?? 'Consumidor final'));
        if (!in_array($ivaCondicion, ['Consumidor final', '+ IVA'], true)) {
            $ivaCondicion = 'Consumidor final';
        }

        $rawAlic = $data['alicuota_iva'] ?? 0.21;
        $alicuotaIva = is_numeric($rawAlic) ? (float)$rawAlic : 0.21;
        if (!in_array(round($alicuotaIva, 4), [0.21, 0.105, 0.0], true)) {
            $alicuotaIva = 0.21;
        }

        $descuentoPorcentaje = max(0.0, min(100.0, (float)($data['descuento_porcentaje'] ?? 0.0)));
        $descuentoMonto = round($subtotalGeneral * ($descuentoPorcentaje / 100.0), 2);
        $baseImponible = round($subtotalGeneral - $descuentoMonto, 2);

        if ($ivaCondicion === '+ IVA') {
            $ivaMonto = round($baseImponible * $alicuotaIva, 2);
            $totalGeneral = round($baseImponible + $ivaMonto, 2);
        } else {
            $ivaMonto = 0.0;
            $totalGeneral = $baseImponible;
        }

        $clienteId = !empty($data['cliente_id']) ? (int)$data['cliente_id'] : null;
        $clienteNombre = trim((string)($data['cliente_nombre'] ?? 'Consumidor Final'));
        if ($clienteNombre === '') $clienteNombre = 'Consumidor Final';

        $clienteTelefono = trim((string)($data['cliente_telefono'] ?? '')) ?: null;
        $clienteEmail = trim((string)($data['cliente_email'] ?? '')) ?: null;
        $clienteDireccion = trim((string)($data['cliente_direccion'] ?? '')) ?: null;
        $clienteCuitDni = trim((string)($data['cliente_cuit_dni'] ?? '')) ?: null;

        $estado = in_array($data['estado'] ?? '', ['borrador', 'guardada', 'enviada'], true)
            ? (string)$data['estado']
            : 'guardada';

        $observaciones = trim((string)($data['observaciones'] ?? '')) ?: null;
        $validezDias = max(1, (int)($data['validez_dias'] ?? 7));

        // Snapshot inmutable de las tarifas utilizadas
        $snapshotTarifas = json_encode($tarifasVigentes, JSON_UNESCAPED_UNICODE);

        $this->pdo->beginTransaction();

        try {
            $cotizacionId = !empty($data['id']) ? (int)$data['id'] : null;
            $numero = null;

            if ($cotizacionId !== null && $cotizacionId > 0) {
                // Modificación de cotización existente (solo si es borrador o guardada)
                $stmtCheck = $this->pdo->prepare("SELECT numero, estado FROM `cotizaciones` WHERE id = ? AND empresa_id = ?");
                $stmtCheck->execute([$cotizacionId, $empresaId]);
                $cotExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if (!$cotExistente) {
                    throw new RuntimeException("La cotización a editar no existe.");
                }
                if ($cotExistente['estado'] === 'convertida') {
                    throw new RuntimeException("No se puede modificar una cotización que ya fue convertida a Presupuesto.");
                }

                $numero = (string)$cotExistente['numero'];

                $stmtUpd = $this->pdo->prepare("UPDATE `cotizaciones` SET 
                    `cliente_id` = :cliente_id,
                    `cliente_nombre` = :cliente_nombre,
                    `cliente_telefono` = :cliente_telefono,
                    `cliente_email` = :cliente_email,
                    `cliente_direccion` = :cliente_direccion,
                    `cliente_cuit_dni` = :cliente_cuit_dni,
                    `estado` = :estado,
                    `iva_condicion` = :iva_condicion,
                    `alicuota_iva` = :alicuota_iva,
                    `subtotal` = :subtotal,
                    `descuento_porcentaje` = :descuento_porcentaje,
                    `descuento_monto` = :descuento_monto,
                    `base_imponible` = :base_imponible,
                    `iva_monto` = :iva_monto,
                    `total` = :total,
                    `observaciones` = :observaciones,
                    `validez_dias` = :validez_dias,
                    `snapshot_tarifas_json` = :snapshot
                    WHERE `id` = :id AND `empresa_id` = :empresa_id");

                $stmtUpd->execute([
                    ':cliente_id'           => $clienteId,
                    ':cliente_nombre'       => $clienteNombre,
                    ':cliente_telefono'     => $clienteTelefono,
                    ':cliente_email'        => $clienteEmail,
                    ':cliente_direccion'    => $clienteDireccion,
                    ':cliente_cuit_dni'     => $clienteCuitDni,
                    ':estado'               => $estado,
                    ':iva_condicion'        => $ivaCondicion,
                    ':alicuota_iva'         => $alicuotaIva,
                    ':subtotal'             => $subtotalGeneral,
                    ':descuento_porcentaje' => $descuentoPorcentaje,
                    ':descuento_monto'      => $descuentoMonto,
                    ':base_imponible'       => $baseImponible,
                    ':iva_monto'            => $ivaMonto,
                    ':total'                => $totalGeneral,
                    ':observaciones'        => $observaciones,
                    ':validez_dias'         => $validezDias,
                    ':snapshot'             => $snapshotTarifas,
                    ':id'                   => $cotizacionId,
                    ':empresa_id'           => $empresaId,
                ]);

                // Eliminar ítems previos para reinsertar ordenadamente
                $this->pdo->prepare("DELETE FROM `cotizacion_items` WHERE `cotizacion_id` = ?")->execute([$cotizacionId]);
            } else {
                // Nueva cotización con numeración correlativa atómica
                $numero = $this->generarSiguienteNumero($empresaId);
                $tokenPublico = bin2hex(random_bytes(24));

                $stmtIns = $this->pdo->prepare("INSERT INTO `cotizaciones` (
                    `empresa_id`, `numero`, `cliente_id`, `cliente_nombre`, `cliente_telefono`,
                    `cliente_email`, `cliente_direccion`, `cliente_cuit_dni`, `usuario_id`,
                    `usuario_nombre`, `estado`, `iva_condicion`, `alicuota_iva`, `subtotal`, `descuento_porcentaje`,
                    `descuento_monto`, `base_imponible`, `iva_monto`, `total`, `observaciones`, `validez_dias`,
                    `token_publico`, `snapshot_tarifas_json`
                ) VALUES (
                    :empresa_id, :numero, :cliente_id, :cliente_nombre, :cliente_telefono,
                    :cliente_email, :cliente_direccion, :cliente_cuit_dni, :usuario_id,
                    :usuario_nombre, :estado, :iva_condicion, :alicuota_iva, :subtotal, :descuento_porcentaje,
                    :descuento_monto, :base_imponible, :iva_monto, :total, :observaciones, :validez_dias,
                    :token_publico, :snapshot
                )");

                $stmtIns->execute([
                    ':empresa_id'           => $empresaId,
                    ':numero'               => $numero,
                    ':cliente_id'           => $clienteId,
                    ':cliente_nombre'       => $clienteNombre,
                    ':cliente_telefono'     => $clienteTelefono,
                    ':cliente_email'        => $clienteEmail,
                    ':cliente_direccion'    => $clienteDireccion,
                    ':cliente_cuit_dni'     => $clienteCuitDni,
                    ':usuario_id'           => $usuarioId,
                    ':usuario_nombre'       => $usuarioNombre,
                    ':estado'               => $estado,
                    ':iva_condicion'        => $ivaCondicion,
                    ':alicuota_iva'         => $alicuotaIva,
                    ':subtotal'             => $subtotalGeneral,
                    ':descuento_porcentaje' => $descuentoPorcentaje,
                    ':descuento_monto'      => $descuentoMonto,
                    ':base_imponible'       => $baseImponible,
                    ':iva_monto'            => $ivaMonto,
                    ':total'                => $totalGeneral,
                    ':observaciones'        => $observaciones,
                    ':validez_dias'         => $validezDias,
                    ':token_publico'        => $tokenPublico,
                    ':snapshot'             => $snapshotTarifas,
                ]);

                $cotizacionId = (int)$this->pdo->lastInsertId();
            }

            // Inserción de los ítems calculados
            $stmtItem = $this->pdo->prepare("INSERT INTO `cotizacion_items` (
                `cotizacion_id`, `tipo_producto`, `descripcion`, `cantidad`,
                `ancho_mm`, `alto_mm`, `ancho_m`, `alto_m`, `precio_unitario`,
                `subtotal`, `parametros_calculo_json`, `orden`
            ) VALUES (
                :cotizacion_id, :tipo, :desc, :cant, :ancho_mm, :alto_mm,
                :ancho_m, :alto_m, :pu, :sub, :params, :orden
            )");

            $orden = 1;
            foreach ($itemsCalculados as $it) {
                $stmtItem->execute([
                    ':cotizacion_id' => $cotizacionId,
                    ':tipo'          => $it['tipo_producto'],
                    ':desc'          => $it['descripcion'],
                    ':cant'          => $it['cantidad'],
                    ':ancho_mm'      => $it['ancho_mm'] > 0 ? $it['ancho_mm'] : null,
                    ':alto_mm'       => $it['alto_mm'] > 0 ? $it['alto_mm'] : null,
                    ':ancho_m'       => $it['ancho_m'] > 0 ? $it['ancho_m'] : null,
                    ':alto_m'        => $it['alto_m'] > 0 ? $it['alto_m'] : null,
                    ':pu'            => $it['precio_unitario'],
                    ':sub'           => $it['subtotal'],
                    ':params'        => json_encode($it['desglose'], JSON_UNESCAPED_UNICODE),
                    ':orden'         => $orden++,
                ]);
            }

            $this->pdo->commit();

            return [
                'success'       => true,
                'cotizacion_id' => $cotizacionId,
                'numero'        => $numero,
                'message'       => "Cotización {$numero} guardada exitosamente.",
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['success' => false, 'cotizacion_id' => null, 'numero' => null, 'message' => $e->getMessage()];
        }
    }

    /**
     * Obtiene una cotización completa por ID con sus ítems.
     */
    public function obtenerPorId(int $id, int $empresaId = 1): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `cotizaciones` WHERE `id` = ? AND `empresa_id` = ?");
        $stmt->execute([$id, $empresaId]);
        $cot = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cot) {
            return null;
        }

        $stmtItems = $this->pdo->prepare("SELECT * FROM `cotizacion_items` WHERE `cotizacion_id` = ? ORDER BY `orden` ASC, `id` ASC");
        $stmtItems->execute([$id]);
        $cot['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        return $cot;
    }

    /**
     * Obtiene el listado de cotizaciones con filtros para el historial de mostrador.
     */
    public function listarHistorial(int $empresaId = 1, ?string $busqueda = null, ?string $estado = null): array
    {
        $sql = "SELECT c.*, COUNT(ci.id) AS cant_items 
                FROM `cotizaciones` c 
                LEFT JOIN `cotizacion_items` ci ON c.id = ci.cotizacion_id 
                WHERE c.empresa_id = :empresa_id";
        $params = [':empresa_id' => $empresaId];

        if ($busqueda !== null && trim($busqueda) !== '') {
            $term = '%' . trim($busqueda) . '%';
            $sql .= " AND (c.numero LIKE :q1 OR c.cliente_nombre LIKE :q2 OR c.cliente_telefono LIKE :q3)";
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
        }

        if ($estado !== null && $estado !== 'todos' && trim($estado) !== '') {
            $sql .= " AND c.estado = :estado";
            $params[':estado'] = $estado;
        }

        $sql .= " GROUP BY c.id ORDER BY c.id DESC LIMIT 100";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene una cotización completa mediante su token público único (para enlaces de WhatsApp / clientes).
     */
    public function obtenerPorToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM `cotizaciones` WHERE `token_publico` = ? LIMIT 1");
        $stmt->execute([$token]);
        $cot = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cot) {
            return null;
        }

        $stmtItems = $this->pdo->prepare("SELECT * FROM `cotizacion_items` WHERE `cotizacion_id` = ? ORDER BY `orden` ASC, `id` ASC");
        $stmtItems->execute([(int)$cot['id']]);
        $cot['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        return $cot;
    }

    /**
     * Marca una cotización como 'enviada' si se encuentra en estado borrador o guardada.
     */
    public function marcarEnviada(int $id, int $empresaId = 1): bool
    {
        $stmt = $this->pdo->prepare("UPDATE `cotizaciones` SET `estado` = 'enviada' WHERE `id` = ? AND `empresa_id` = ? AND `estado` IN ('borrador', 'guardada')");
        return $stmt->execute([$id, $empresaId]);
    }
}
