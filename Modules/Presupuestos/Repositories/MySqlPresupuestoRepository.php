<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Repositories;

use App\Core\Database\Connection;
use App\Modules\Presupuestos\Domain\CampoEditable;
use App\Modules\Presupuestos\Domain\Cobro;
use App\Modules\Presupuestos\Domain\Componente;
use App\Modules\Presupuestos\Domain\CondicionesComerciales;
use App\Modules\Presupuestos\Domain\GestionOperativa;
use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Domain\Tipologia;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Repositorio MySQL para el módulo Presupuestos en MuranoV2.
 * Implementa PresupuestoRepositoryInterface operando contra las tablas relacionales:
 * - presupuestos
 * - presupuesto_tipologias
 * - presupuesto_componentes
 * - presupuesto_cobros
 * - presupuestos_numerador
 */
class MySqlPresupuestoRepository implements PresupuestoRepositoryInterface
{
    private PDO $pdo;
    private ?bool $hasCobrosExtendidos = null;
    private ?bool $hasCotizadorTrace = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function supportsCobrosExtendidos(): bool
    {
        if ($this->hasCobrosExtendidos !== null) {
            return $this->hasCobrosExtendidos;
        }
        try {
            $this->hasCobrosExtendidos = (bool)$this->pdo->query("SHOW COLUMNS FROM `presupuesto_cobros` LIKE 'caja_movimiento_id'")->fetch();
        } catch (\Throwable) {
            $this->hasCobrosExtendidos = false;
        }
        return $this->hasCobrosExtendidos;
    }

    public function supportsCotizadorTraceColumns(): bool
    {
        if ($this->hasCotizadorTrace !== null) {
            return $this->hasCotizadorTrace;
        }
        try {
            $this->hasCotizadorTrace = (bool)$this->pdo->query("SHOW COLUMNS FROM `presupuestos` LIKE 'cotizacion_id'")->fetch();
        } catch (\Throwable) {
            $this->hasCotizadorTrace = false;
        }
        return $this->hasCotizadorTrace;
    }

    public function getNumericId(string $idOrNumero): ?int
    {
        $clean = $this->sanitizeId($idOrNumero);
        if ($clean === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT `id` FROM `presupuestos` WHERE `numero` = :num LIMIT 1");
        $stmt->execute(['num' => $clean]);
        $found = $stmt->fetchColumn();
        if ($found !== false) {
            return (int)$found;
        }

        if (ctype_digit($clean)) {
            $stmt = $this->pdo->prepare("SELECT `id` FROM `presupuestos` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => (int)$clean]);
            $found = $stmt->fetchColumn();
            if ($found !== false) {
                return (int)$found;
            }
        }

        return null;
    }

    /**
     * Obtiene un presupuesto por su identificador (soporta ID MySQL o número de presupuesto).
     */
    public function getById(string $id): ?Presupuesto
    {
        $cleanId = $this->sanitizeId($id);
        if ($cleanId === '') {
            return null;
        }

        // 1. Buscar primero exactamente por número visible o legacy_id
        $stmt = $this->pdo->prepare("
            SELECT * FROM `presupuestos`
            WHERE `numero` = :num OR `legacy_id` = :legacy
            LIMIT 1
        ");
        $stmt->execute([
            'num' => $cleanId,
            'legacy' => $cleanId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. SOLO si no existe resultado y el identificador es numérico: buscar por PK id
        if (!$row && is_numeric($cleanId)) {
            $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => (int)$cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row) {
            return null;
        }

        return $this->hydratePresupuesto($row);
    }

    /**
     * Retorna todos los presupuestos ordenados de forma descendente.
     *
     * @return array<int, Presupuesto>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM `presupuestos` ORDER BY `id` DESC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $presupuestos = $this->hydratePresupuestosBatch($rows);

        $this->sortPresupuestos($presupuestos);
        return $presupuestos;
    }

    /**
     * Búsqueda y filtrado de presupuestos en MySQL.
     *
     * @return array<int, Presupuesto>
     */
    public function search(?string $search = null, string $filtro = 'todos'): array
    {
        $sql = "SELECT * FROM `presupuestos` WHERE 1=1";
        $params = [];

        if ($filtro === 'borradores') {
            $sql .= " AND `estado` = 'borrador'";
        } elseif ($filtro === 'confirmados') {
            $sql .= " AND `estado` = 'confirmado' AND (`condiciones_comerciales_json` IS NULL OR `condiciones_comerciales_json` NOT LIKE '%\"anulado\":true%')";
        } elseif ($filtro === 'anulados') {
            $sql .= " AND (`estado` = 'anulado' OR `condiciones_comerciales_json` LIKE '%\"anulado\":true%')";
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $sql .= " AND (`numero` LIKE :t1 OR `cliente_nombre` LIKE :t2 OR `obra_nombre` LIKE :t3)";
            $params['t1'] = $term;
            $params['t2'] = $term;
            $params['t3'] = $term;
        }

        $sql .= " ORDER BY `id` DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $presupuestos = $this->hydratePresupuestosBatch($rows);

        $this->sortPresupuestos($presupuestos);
        return $presupuestos;
    }

    /**
     * Obtiene únicamente el presupuesto más reciente aplicando exactamente el mismo
     * criterio de ordenamiento numérico/lexicográfico que sortPresupuestos(),
     * sin hidratar el historial completo en memoria.
     */
    public function getLatest(): ?Presupuesto
    {
        $stmt = $this->pdo->query("SELECT `id`, `numero` FROM `presupuestos`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            return null;
        }

        $bestId = null;
        $bestNumInt = null;
        $bestNumStr = '';

        foreach ($rows as $r) {
            $numStr = (string)($r['numero'] ?? '');
            $numInt = is_numeric($numStr) ? (int)$numStr : (int)preg_replace('/[^0-9]/', '', $numStr);

            if (
                $bestId === null ||
                $numInt > $bestNumInt ||
                ($numInt === $bestNumInt && strcmp($numStr, $bestNumStr) > 0)
            ) {
                $bestId = (int)$r['id'];
                $bestNumInt = $numInt;
                $bestNumStr = $numStr;
            }
        }

        if ($bestId === null) {
            return null;
        }

        $stmtFull = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `id` = :id LIMIT 1");
        $stmtFull->execute(['id' => $bestId]);
        $row = $stmtFull->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydratePresupuesto($row) : null;
    }

    /**
     * Guarda el estado actual del presupuesto completo de forma atómica en MySQL.
     */
    public function save(Presupuesto $presupuesto): bool
    {
        $presupuesto->recalcularTotales();

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            $numero = trim($presupuesto->numero);
            if ($numero === '') {
                $numero = '95288';
                $presupuesto->numero = $numero;
            }

            // 1. Determinar si el registro de cabecera ya existe en MySQL
            $stmtExiste = $this->pdo->prepare("SELECT `id`, `import_snapshot_json` FROM `presupuestos` WHERE `numero` = :num LIMIT 1");
            $stmtExiste->execute(['num' => $numero]);
            $existingHeader = $stmtExiste->fetch(PDO::FETCH_ASSOC);

            // 2. Resolver empresa_id válida
            $empresaId = (int)company('id', 1);
            $empCheck = $this->pdo->prepare("SELECT `id` FROM `empresas` WHERE `id` = :eid LIMIT 1");
            $empCheck->execute(['eid' => $empresaId]);
            if (!$empCheck->fetchColumn()) {
                $empresaId = (int)$this->pdo->query("SELECT `id` FROM `empresas` ORDER BY `id` ASC LIMIT 1")->fetchColumn();
            }

            // 3. Resolver cliente_id válido
            $clienteId = $this->resolveClienteId($presupuesto->clienteId, $presupuesto->cliente);

            // 4. Preparar snapshots JSON
            $clienteSnapshotJson = json_encode($presupuesto->cliente, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $empresaSnapshotJson = json_encode($presupuesto->emisor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $obraSnapshotJson = json_encode($presupuesto->obra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $condicionesData = $presupuesto->condiciones !== null
                ? $presupuesto->condiciones->toArray()
                : [];
            if ($presupuesto->anulado) {
                $condicionesData['anulado'] = true;
                $condicionesData['anulado_en'] = $presupuesto->anuladoEn;
                $condicionesData['anulado_por'] = $presupuesto->anuladoPor;
            } else {
                unset($condicionesData['anulado'], $condicionesData['anulado_en'], $condicionesData['anulado_por']);
            }
            if (isset($presupuesto->totales['descuento_efectivo_porcentaje'])) {
                $condicionesData['descuento_efectivo_porcentaje'] = (float)$presupuesto->totales['descuento_efectivo_porcentaje'];
                $condicionesData['descuento_efectivo_monto'] = (float)($presupuesto->totales['descuento_efectivo_monto'] ?? 0.0);
            }
            $condicionesJson = json_encode($condicionesData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            // Conservar import_snapshot_json existente si no se provee uno nuevo
            $importSnapshotJson = $existingHeader['import_snapshot_json'] ?? null;
            if ($importSnapshotJson === null && ($presupuesto->origen === 'winproject' || $presupuesto->origen === 'cotizador')) {
                $importSnapshotJson = json_encode($presupuesto->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            // 5. Normalizar campos numéricos y monetarios
            $subtotal = (float)($presupuesto->totales['subtotal'] ?? 0.0);
            $subtotalOriginal = isset($presupuesto->totales['subtotal_original']) && (float)$presupuesto->totales['subtotal_original'] > 0
                ? (float)$presupuesto->totales['subtotal_original']
                : $subtotal;
            $ivaCondicion = (string)($presupuesto->totales['iva_condicion'] ?? 'Consumidor final');
            $alicuotaIva = (float)($presupuesto->totales['alicuota_iva'] ?? 0.21);
            $ivaCalculado = (float)($presupuesto->totales['iva_calculado'] ?? 0.0);
            $totalCalculado = (float)($presupuesto->totales['total_calculado'] ?? ($presupuesto->totales['total'] ?? $subtotal));

            $fechaPresupuesto = $presupuesto->fechaNormalizada;
            if (empty($fechaPresupuesto) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPresupuesto)) {
                $fechaPresupuesto = date('Y-m-d');
            }

            $fechaAlta = $this->normalizarDateTime($presupuesto->fechaAlta);
            $mailEstado = ($presupuesto->mail['estado'] ?? '') === 'enviado' ? 'enviado' : 'no_enviado';
            $mailFecha = $this->normalizarDateTime(!empty($presupuesto->mail['fecha']) ? (string)$presupuesto->mail['fecha'] : null);

            $clienteNombre = !empty($presupuesto->cliente['nombre']) ? (string)$presupuesto->cliente['nombre'] : null;
            $clienteRazon = !empty($presupuesto->cliente['razon_social']) ? (string)$presupuesto->cliente['razon_social'] : $clienteNombre;
            $clienteCuit = !empty($presupuesto->cliente['cuit_dni']) ? (string)$presupuesto->cliente['cuit_dni'] : (!empty($presupuesto->cliente['cuit']) ? (string)$presupuesto->cliente['cuit'] : null);
            $clienteTel = !empty($presupuesto->cliente['telefono']) ? (string)$presupuesto->cliente['telefono'] : null;
            $clienteEmail = !empty($presupuesto->cliente['email']) ? (string)$presupuesto->cliente['email'] : null;
            $clienteDir = !empty($presupuesto->cliente['direccion']) ? (string)$presupuesto->cliente['direccion'] : null;

            $obraNombre = !empty($presupuesto->obra['nombre']) ? (string)$presupuesto->obra['nombre'] : null;
            $obraEtapa = !empty($presupuesto->obra['etapa']) ? (string)$presupuesto->obra['etapa'] : null;
            $obraDir = !empty($presupuesto->obra['direccion_completa']) ? (string)$presupuesto->obra['direccion_completa'] : (!empty($presupuesto->obra['direccion']) ? (string)$presupuesto->obra['direccion'] : null);

            $condAnticipo = $presupuesto->condiciones?->anticipo;
            $condSaldo = $presupuesto->condiciones?->saldo;
            $condPlazo = $presupuesto->condiciones?->plazoEntrega;
            $condValidez = $presupuesto->condiciones?->validez;
            $condClausula = $presupuesto->condiciones?->clausulaAjuste;
            $condObs = !empty($presupuesto->condiciones?->observaciones)
                ? (is_array($presupuesto->condiciones->observaciones) ? implode("\n", $presupuesto->condiciones->observaciones) : (string)$presupuesto->condiciones->observaciones)
                : null;

            $presupuestoId = null;

            $hasTraceCols = $this->supportsCotizadorTraceColumns();

            if ($existingHeader) {
                $presupuestoId = (int)$existingHeader['id'];
                $sqlUpd = "
                    UPDATE `presupuestos` SET
                        `legacy_source` = COALESCE(:legacy_source, `legacy_source`),
                        `legacy_id` = COALESCE(:legacy_id, `legacy_id`),
                        `empresa_id` = :empresa_id,
                        `cliente_id` = :cliente_id,
                        `origen` = :origen,
                        `estado` = :estado,
                        `fecha_original` = :fecha_original,
                        `fecha_presupuesto` = :fecha_presupuesto,
                        `fecha_alta` = :fecha_alta,
                        `subtotal` = :subtotal,
                        `subtotal_original` = :subtotal_original,
                        `iva_condicion` = :iva_condicion,
                        `alicuota_iva` = :alicuota_iva,
                        `iva_calculado` = :iva_calculado,
                        `total_calculado` = :total_calculado,
                        `mail_estado` = :mail_estado,
                        `mail_fecha` = :mail_fecha,
                        `cliente_snapshot_json` = :cliente_snapshot_json,
                        `cliente_nombre` = :cliente_nombre,
                        `cliente_razon_social` = :cliente_razon_social,
                        `cliente_cuit` = :cliente_cuit,
                        `cliente_telefono` = :cliente_telefono,
                        `cliente_email` = :cliente_email,
                        `cliente_direccion` = :cliente_direccion,
                        `empresa_snapshot_json` = :empresa_snapshot_json,
                        `obra_snapshot_json` = :obra_snapshot_json,
                        `obra_nombre` = :obra_nombre,
                        `obra_etapa` = :obra_etapa,
                        `obra_direccion` = :obra_direccion,
                        `condiciones_comerciales_json` = :condiciones_comerciales_json,
                        `condicion_anticipo` = :condicion_anticipo,
                        `condicion_saldo` = :condicion_saldo,
                        `condicion_plazo_entrega` = :condicion_plazo_entrega,
                        `condicion_validez` = :condicion_validez,
                        `condicion_clausula_ajuste` = :condicion_clausula_ajuste,
                        `condicion_observaciones` = :condicion_observaciones,
                        `import_snapshot_json` = :import_snapshot_json,"
                        . ($hasTraceCols ? "
                        `cotizacion_id` = COALESCE(:cotizacion_id, `cotizacion_id`),
                        `venta_id` = COALESCE(:venta_id, `venta_id`),
                        `convertido_el` = COALESCE(:convertido_el, `convertido_el`)," : "") . "
                        `updated_at` = NOW()
                    WHERE `id` = :id
                ";
                $paramsUpd = [
                    'legacy_source' => $presupuesto->legacySource,
                    'legacy_id' => $presupuesto->legacyId,
                    'empresa_id' => $empresaId,
                    'cliente_id' => $clienteId,
                    'origen' => $presupuesto->origen ?: 'winproject',
                    'estado' => $presupuesto->estado ?: 'borrador',
                    'fecha_original' => $presupuesto->fechaOriginal,
                    'fecha_presupuesto' => $fechaPresupuesto,
                    'fecha_alta' => $fechaAlta,
                    'subtotal' => $subtotal,
                    'subtotal_original' => $subtotalOriginal,
                    'iva_condicion' => $ivaCondicion,
                    'alicuota_iva' => $alicuotaIva,
                    'iva_calculado' => $ivaCalculado,
                    'total_calculado' => $totalCalculado,
                    'mail_estado' => $mailEstado,
                    'mail_fecha' => $mailFecha,
                    'cliente_snapshot_json' => $clienteSnapshotJson,
                    'cliente_nombre' => $clienteNombre,
                    'cliente_razon_social' => $clienteRazon,
                    'cliente_cuit' => $clienteCuit,
                    'cliente_telefono' => $clienteTel,
                    'cliente_email' => $clienteEmail,
                    'cliente_direccion' => $clienteDir,
                    'empresa_snapshot_json' => $empresaSnapshotJson,
                    'obra_snapshot_json' => $obraSnapshotJson,
                    'obra_nombre' => $obraNombre,
                    'obra_etapa' => $obraEtapa,
                    'obra_direccion' => $obraDir,
                    'condiciones_comerciales_json' => $condicionesJson,
                    'condicion_anticipo' => $condAnticipo,
                    'condicion_saldo' => $condSaldo,
                    'condicion_plazo_entrega' => $condPlazo,
                    'condicion_validez' => $condValidez,
                    'condicion_clausula_ajuste' => $condClausula,
                    'condicion_observaciones' => $condObs,
                    'import_snapshot_json' => $importSnapshotJson,
                    'id' => $presupuestoId,
                ];
                if ($hasTraceCols) {
                    $paramsUpd['cotizacion_id'] = $presupuesto->cotizacionId;
                    $paramsUpd['venta_id'] = $presupuesto->ventaId;
                    $paramsUpd['convertido_el'] = $this->normalizarDateTime($presupuesto->convertidoEl);
                }
                $stmtUpd = $this->pdo->prepare($sqlUpd);
                $stmtUpd->execute($paramsUpd);
            } else {
                $sqlIns = "
                    INSERT INTO `presupuestos` (
                        `legacy_source`, `legacy_id`, `numero`, `empresa_id`, `cliente_id`,
                        `origen`, `estado`, `fecha_original`, `fecha_presupuesto`, `fecha_alta`,
                        `subtotal`, `subtotal_original`, `iva_condicion`, `alicuota_iva`,
                        `iva_calculado`, `total_calculado`, `mail_estado`, `mail_fecha`,
                        `cliente_snapshot_json`, `cliente_nombre`, `cliente_razon_social`, `cliente_cuit`,
                        `cliente_telefono`, `cliente_email`, `cliente_direccion`,
                        `empresa_snapshot_json`, `obra_snapshot_json`, `obra_nombre`, `obra_etapa`, `obra_direccion`,
                        `condiciones_comerciales_json`, `condicion_anticipo`, `condicion_saldo`,
                        `condicion_plazo_entrega`, `condicion_validez`, `condicion_clausula_ajuste`,
                        `condicion_observaciones`, `import_snapshot_json`"
                        . ($hasTraceCols ? ", `cotizacion_id`, `venta_id`, `convertido_el`" : "") . ", `created_at`, `updated_at`
                    ) VALUES (
                        :legacy_source, :legacy_id, :numero, :empresa_id, :cliente_id,
                        :origen, :estado, :fecha_original, :fecha_presupuesto, :fecha_alta,
                        :subtotal, :subtotal_original, :iva_condicion, :alicuota_iva,
                        :iva_calculado, :total_calculado, :mail_estado, :mail_fecha,
                        :cliente_snapshot_json, :cliente_nombre, :cliente_razon_social, :cliente_cuit,
                        :cliente_telefono, :cliente_email, :cliente_direccion,
                        :empresa_snapshot_json, :obra_snapshot_json, :obra_nombre, :obra_etapa, :obra_direccion,
                        :condiciones_comerciales_json, :condicion_anticipo, :condicion_saldo,
                        :condicion_plazo_entrega, :condicion_validez, :condicion_clausula_ajuste,
                        :condicion_observaciones, :import_snapshot_json"
                        . ($hasTraceCols ? ", :cotizacion_id, :venta_id, :convertido_el" : "") . ", NOW(), NOW()
                    )
                ";
                $paramsIns = [
                    'legacy_source' => $presupuesto->legacySource ?? ($presupuesto->origen ?: 'winproject'),
                    'legacy_id' => $presupuesto->legacyId ?? $numero,
                    'numero' => $numero,
                    'empresa_id' => $empresaId,
                    'cliente_id' => $clienteId,
                    'origen' => $presupuesto->origen ?: 'winproject',
                    'estado' => $presupuesto->estado ?: 'borrador',
                    'fecha_original' => $presupuesto->fechaOriginal,
                    'fecha_presupuesto' => $fechaPresupuesto,
                    'fecha_alta' => $fechaAlta,
                    'subtotal' => $subtotal,
                    'subtotal_original' => $subtotalOriginal,
                    'iva_condicion' => $ivaCondicion,
                    'alicuota_iva' => $alicuotaIva,
                    'iva_calculado' => $ivaCalculado,
                    'total_calculado' => $totalCalculado,
                    'mail_estado' => $mailEstado,
                    'mail_fecha' => $mailFecha,
                    'cliente_snapshot_json' => $clienteSnapshotJson,
                    'cliente_nombre' => $clienteNombre,
                    'cliente_razon_social' => $clienteRazon,
                    'cliente_cuit' => $clienteCuit,
                    'cliente_telefono' => $clienteTel,
                    'cliente_email' => $clienteEmail,
                    'cliente_direccion' => $clienteDir,
                    'empresa_snapshot_json' => $empresaSnapshotJson,
                    'obra_snapshot_json' => $obraSnapshotJson,
                    'obra_nombre' => $obraNombre,
                    'obra_etapa' => $obraEtapa,
                    'obra_direccion' => $obraDir,
                    'condiciones_comerciales_json' => $condicionesJson,
                    'condicion_anticipo' => $condAnticipo,
                    'condicion_saldo' => $condSaldo,
                    'condicion_plazo_entrega' => $condPlazo,
                    'condicion_validez' => $condValidez,
                    'condicion_clausula_ajuste' => $condClausula,
                    'condicion_observaciones' => $condObs,
                    'import_snapshot_json' => $importSnapshotJson,
                ];
                if ($hasTraceCols) {
                    $paramsIns['cotizacion_id'] = $presupuesto->cotizacionId;
                    $paramsIns['venta_id'] = $presupuesto->ventaId;
                    $paramsIns['convertido_el'] = $this->normalizarDateTime($presupuesto->convertidoEl);
                }
                $stmtIns = $this->pdo->prepare($sqlIns);
                $stmtIns->execute($paramsIns);
                $presupuestoId = (int)$this->pdo->lastInsertId();
            }

            // 6. Sincronizar Tipologías y Componentes
            $this->syncTipologiasYComponentes($presupuestoId, $presupuesto->tipologias);

            // 7. Sincronizar Cobros (Gestión Operativa)
            if ($presupuesto->gestionOperativa !== null) {
                $this->syncCobros($presupuestoId, $presupuesto->gestionOperativa->cobros);
            }

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Restaura los valores originales importados desde Excel utilizando import_snapshot_json.
     */
    public function restoreImported(string $id): ?Presupuesto
    {
        $cleanId = $this->sanitizeId($id);
        $stmt = $this->pdo->prepare("SELECT * FROM `presupuestos` WHERE `numero` = :num OR `id` = :id LIMIT 1");
        $stmt->execute([
            'num' => $cleanId,
            'id' => is_numeric($cleanId) ? (int)$cleanId : 0,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        // Si ya está confirmado, no se permite restaurar
        if ($row['estado'] === 'confirmado') {
            return null;
        }

        if (!empty($row['import_snapshot_json'])) {
            $data = json_decode((string)$row['import_snapshot_json'], true);
            if (is_array($data)) {
                $presupuesto = Presupuesto::fromArray($data);
                $presupuesto->restaurarOriginales();
                $this->save($presupuesto);
                return $presupuesto;
            }
        }

        // Si no poseía snapshot JSON externo, hidratar y restaurar desde memoria
        $actual = $this->hydratePresupuesto($row);
        $actual->restaurarOriginales();
        $this->save($actual);
        return $actual;
    }

    /**
     * Genera el siguiente número oficial Murano correlativo.
     * Regla: max(numero_inicial, ultimo_numero + 1)
     * Configurable desde config/company.php: 'presupuestos' => ['numero_inicial' => 95307].
     *
     * Concurrencia segura: serialización mediante bloqueo pesimista
     * SELECT ... FROM `presupuestos_numerador` WHERE `id` = 1 FOR UPDATE dentro de transacción.
     */
    public function generarSiguienteNumero(): string
    {
        $inTx = $this->pdo->inTransaction();
        if (!$inTx) {
            $this->pdo->beginTransaction();
        }

        try {
            // 1. Bloqueo exclusivo pesimista en presupuestos_numerador para serializar asignaciones
            $stmt = $this->pdo->prepare('SELECT * FROM `presupuestos_numerador` WHERE `id` = 1 FOR UPDATE');
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $this->pdo->exec("INSERT INTO `presupuestos_numerador` (`id`, `ultimo_numero_manual`) VALUES (1, 1000) ON DUPLICATE KEY UPDATE `id` = 1");
                $stmt->execute();
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            // 2. Base mínima configurable desde config/company.php (White-Label)
            $numeroInicial = (int)company('presupuestos.numero_inicial', 95292);
            if ($numeroInicial <= 0) {
                $numeroInicial = 95292;
            }

            // 3. Buscar el mayor `numero` numérico Murano existente en la base de datos
            $stmtMax = $this->pdo->query("
                SELECT COALESCE(MAX(CAST(`numero` AS UNSIGNED)), 0) AS max_num
                FROM `presupuestos`
                WHERE `numero` REGEXP '^[0-9]+$'
            ");
            $maxDb = $stmtMax ? (int)$stmtMax->fetchColumn() : 0;

            // 4. Si la tabla presupuestos_numerador cuenta con columna `ultimo_numero`
            $currentNum = isset($row['ultimo_numero']) ? (int)$row['ultimo_numero'] : 0;
            $maxAlcanzado = max($currentNum, $maxDb);

            $siguiente = ($maxAlcanzado === 0) ? $numeroInicial : max($numeroInicial, $maxAlcanzado + 1);

            // 5. Actualizar numerador si la columna existe
            if (is_array($row) && array_key_exists('ultimo_numero', $row)) {
                $stmtUp = $this->pdo->prepare("UPDATE `presupuestos_numerador` SET `ultimo_numero` = :next WHERE `id` = 1");
                $stmtUp->execute(['next' => $siguiente]);
            }

            if (!$inTx) {
                $this->pdo->commit();
            }

            return (string)$siguiente;
        } catch (\Throwable $e) {
            if (!$inTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Genera el siguiente número/ID correlativo sin colisiones para alta manual (M-1003...).
     * Concurrencia segura: SELECT `ultimo_numero_manual` FROM `presupuestos_numerador` WHERE `id` = 1 FOR UPDATE.
     */
    public function generarSiguienteNumeroManual(): string
    {
        $inTx = $this->pdo->inTransaction();
        if (!$inTx) {
            $this->pdo->beginTransaction();
        }

        try {
            // 1. Bloqueo exclusivo pesimista en presupuestos_numerador
            $stmt = $this->pdo->prepare('SELECT `ultimo_numero_manual` FROM `presupuestos_numerador` WHERE `id` = 1 FOR UPDATE');
            $stmt->execute();
            $val = $stmt->fetchColumn();

            if ($val === false) {
                $this->pdo->exec("INSERT INTO `presupuestos_numerador` (`id`, `ultimo_numero_manual`) VALUES (1, 1000) ON DUPLICATE KEY UPDATE `id` = 1");
                $stmt->execute();
                $val = $stmt->fetchColumn();
            }

            $currentManual = (int)$val;

            // Máximo manual real existente en presupuestos (M-XXXX)
            $stmtMax = $this->pdo->query("
                SELECT COALESCE(MAX(CAST(SUBSTRING(`numero`, 3) AS UNSIGNED)), 0)
                FROM `presupuestos`
                WHERE `numero` LIKE 'M-%' AND SUBSTRING(`numero`, 3) REGEXP '^[0-9]+$'
            ");
            $maxDbManual = $stmtMax ? (int)$stmtMax->fetchColumn() : 0;

            $maxAlcanzado = max($currentManual, $maxDbManual);
            $next = ($maxAlcanzado === 0) ? 1001 : $maxAlcanzado + 1;

            $stmtUp = $this->pdo->prepare("UPDATE `presupuestos_numerador` SET `ultimo_numero_manual` = :next WHERE `id` = 1");
            $stmtUp->execute(['next' => $next]);

            if (!$inTx) {
                $this->pdo->commit();
            }

            return 'M-' . $next;
        } catch (\Throwable $e) {
            if (!$inTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Busca un presupuesto por su origen y clave externa legacy (ej. winproject / 335).
     */
    public function findByLegacy(string $source, string $id): ?Presupuesto
    {
        $cleanId = $this->sanitizeId($id);
        if ($cleanId === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT * FROM `presupuestos`
            WHERE `legacy_source` = :source AND `legacy_id` = :id
            LIMIT 1
        ");
        $stmt->execute([
            'source' => $source,
            'id' => $cleanId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydratePresupuesto($row);
    }

    /**
     * Elimina físicamente un presupuesto borrador y todos sus registros dependientes.
     * Si el presupuesto se encuentra confirmado, la eliminación es rechazada.
     */
    public function delete(string $id): bool
    {
        $cleanId = $this->sanitizeId($id);
        if ($cleanId === '') {
            return false;
        }

        // 1. Buscar por numero
        $stmt = $this->pdo->prepare("SELECT `id`, `estado`, `numero`, `condiciones_comerciales_json` FROM `presupuestos` WHERE `numero` = :num LIMIT 1");
        $stmt->execute(['num' => $cleanId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Si no existe y es numérico, fallback por id
        if (!$row && is_numeric($cleanId)) {
            $stmt = $this->pdo->prepare("SELECT `id`, `estado`, `numero`, `condiciones_comerciales_json` FROM `presupuestos` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => (int)$cleanId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row) {
            return false;
        }

        // Regla estricta: Solo presupuestos en estado borrador pueden eliminarse físicamente
        if ($row['estado'] !== 'borrador' || str_contains((string)($row['condiciones_comerciales_json'] ?? ''), '"anulado":true')) {
            return false;
        }

        $presupuestoId = (int)$row['id'];
        $numero = (string)$row['numero'];

        // Regla estricta: no eliminar físicamente presupuestos con cobros financieros registrados
        $stmtCob = $this->pdo->prepare("SELECT COUNT(*) FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid");
        $stmtCob->execute(['pid' => $presupuestoId]);
        if ((int)$stmtCob->fetchColumn() > 0) {
            return false;
        }

        $iniciarTx = !$this->pdo->inTransaction();
        if ($iniciarTx) {
            $this->pdo->beginTransaction();
        }

        try {
            // 1. Eliminar cobros
            $this->pdo->prepare("DELETE FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid")->execute(['pid' => $presupuestoId]);

            // 2. Eliminar componentes
            $this->pdo->prepare("
                DELETE FROM `presupuesto_componentes`
                WHERE `presupuesto_tipologia_id` IN (
                    SELECT `id` FROM `presupuesto_tipologias` WHERE `presupuesto_id` = :pid
                )
            ")->execute(['pid' => $presupuestoId]);

            // 3. Eliminar tipologías
            $this->pdo->prepare("DELETE FROM `presupuesto_tipologias` WHERE `presupuesto_id` = :pid")->execute(['pid' => $presupuestoId]);

            // 4. Eliminar cabecera
            $this->pdo->prepare("DELETE FROM `presupuestos` WHERE `id` = :pid")->execute(['pid' => $presupuestoId]);

            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            // Opcional: limpiar directorio físico de imágenes si existiese
            $cleanNum = preg_replace('/[^a-zA-Z0-9_\-]/', '', $numero);
            $imgDir = storage_path('procesados/' . $cleanNum);
            if (is_dir($imgDir)) {
                $files = glob($imgDir . '/*') ?: [];
                foreach ($files as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
                @rmdir($imgDir);
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // -------------------------------------------------------------------------
    // MÉTODOS AUXILIARES DE HIDRATACIÓN Y SINCRONIZACIÓN
    // -------------------------------------------------------------------------

    /**
     * Hidrata un conjunto de presupuestos en lote para evitar consultas N+1
     * en cobros, tipologías y componentes, manteniendo equivalencia exacta con hydratePresupuesto().
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, Presupuesto>
     */
    private function hydratePresupuestosBatch(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $presupuestoIds = [];
        foreach ($rows as $r) {
            $pid = (int)$r['id'];
            $presupuestoIds[$pid] = $pid;
        }
        $pidList = array_values($presupuestoIds);

        // Precargar cobros por presupuesto_id en lotes de hasta 500 IDs
        $cobrosByPid = [];
        foreach (array_chunk($pidList, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmtCob = $this->pdo->prepare(
                "SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` IN ({$placeholders}) ORDER BY `presupuesto_id` ASC, `fecha` ASC, `id` ASC"
            );
            $stmtCob->execute($chunk);
            foreach ($stmtCob->fetchAll(PDO::FETCH_ASSOC) as $rc) {
                $cobrosByPid[(int)$rc['presupuesto_id']][] = $rc;
            }
        }

        // Precargar tipologías por presupuesto_id en lotes de hasta 500 IDs
        $tipsByPid = [];
        $tipIds = [];
        foreach (array_chunk($pidList, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmtTip = $this->pdo->prepare(
                "SELECT * FROM `presupuesto_tipologias` WHERE `presupuesto_id` IN ({$placeholders}) ORDER BY `presupuesto_id` ASC, `orden` ASC, `id` ASC"
            );
            $stmtTip->execute($chunk);
            foreach ($stmtTip->fetchAll(PDO::FETCH_ASSOC) as $rt) {
                $pid = (int)$rt['presupuesto_id'];
                $tid = (int)$rt['id'];
                $tipsByPid[$pid][] = $rt;
                $tipIds[$tid] = $tid;
            }
        }

        // Precargar componentes por presupuesto_tipologia_id en lotes de hasta 500 IDs
        $compsByTipId = [];
        if (!empty($tipIds)) {
            foreach (array_chunk(array_values($tipIds), 500) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $stmtComp = $this->pdo->prepare(
                    "SELECT * FROM `presupuesto_componentes` WHERE `presupuesto_tipologia_id` IN ({$placeholders}) ORDER BY `presupuesto_tipologia_id` ASC, `orden` ASC, `id` ASC"
                );
                $stmtComp->execute($chunk);
                foreach ($stmtComp->fetchAll(PDO::FETCH_ASSOC) as $rcm) {
                    $compsByTipId[(int)$rcm['presupuesto_tipologia_id']][] = $rcm;
                }
            }
        }

        // Calentar detección de columnas extendidas una sola vez antes del bucle
        $this->supportsCobrosExtendidos();

        $presupuestos = [];
        foreach ($rows as $row) {
            $pid = (int)$row['id'];
            $presupuestos[] = $this->hydratePresupuesto(
                $row,
                $cobrosByPid[$pid] ?? [],
                $tipsByPid[$pid] ?? [],
                $compsByTipId
            );
        }

        return $presupuestos;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>>|null $preloadedCobros
     * @param array<int, array<string, mixed>>|null $preloadedTipologias
     * @param array<int, array<int, array<string, mixed>>>|null $preloadedComponentesByTipId
     */
    private function hydratePresupuesto(
        array $row,
        ?array $preloadedCobros = null,
        ?array $preloadedTipologias = null,
        ?array $preloadedComponentesByTipId = null
    ): Presupuesto
    {
        $presupuestoId = (int)$row['id'];

        // 1. Hidratar Snapshots
        $cliente = json_decode((string)($row['cliente_snapshot_json'] ?? '[]'), true) ?: [];
        if (!empty($row['cliente_id'])) {
            $cliente['id'] = (string)$row['cliente_id'];
        }

        $obra = json_decode((string)($row['obra_snapshot_json'] ?? '[]'), true) ?: [];
        if (!empty($row['obra_nombre'])) {
            $obra['nombre'] = $row['obra_nombre'];
        }
        if (!empty($row['obra_etapa'])) {
            $obra['etapa'] = $row['obra_etapa'];
        }
        if (!empty($row['obra_direccion'])) {
            $obra['direccion_completa'] = $row['obra_direccion'];
        }

        $emisor = json_decode((string)($row['empresa_snapshot_json'] ?? '[]'), true) ?: [];

        // 3. Hidratar Condiciones Comerciales
        $condicionesData = !empty($row['condiciones_comerciales_json'])
            ? json_decode((string)$row['condiciones_comerciales_json'], true)
            : null;
        $condiciones = is_array($condicionesData) ? CondicionesComerciales::fromArray($condicionesData) : null;

        // 2. Hidratar Totales
        $rawAlicHydrate = $row['alicuota_iva'] ?? null;
        $totales = [
            'subtotal' => (float)$row['subtotal'],
            'subtotal_original' => (float)($row['subtotal_original'] ?? $row['subtotal']),
            'iva_condicion' => (string)($row['iva_condicion'] ?? 'Consumidor final'),
            'alicuota_iva' => ($rawAlicHydrate !== null && $rawAlicHydrate !== '' && is_numeric($rawAlicHydrate)) ? (float)$rawAlicHydrate : 0.21,
            'iva_calculado' => (float)($row['iva_calculado'] ?? 0.0),
            'total_calculado' => (float)($row['total_calculado'] ?? $row['subtotal']),
            'descuento_efectivo_porcentaje' => (float)($condicionesData['descuento_efectivo_porcentaje'] ?? 0.0),
            'descuento_efectivo_monto' => (float)($condicionesData['descuento_efectivo_monto'] ?? 0.0),
            'moneda' => (string)($row['moneda'] ?? 'ARS'),
            'simbolo' => (string)($row['simbolo'] ?? '$'),
        ];

        // 4. Hidratar Cobros / Gestión Operativa
        if ($preloadedCobros !== null) {
            $rowsCobros = $preloadedCobros;
        } else {
            $stmtCobros = $this->pdo->prepare("SELECT * FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid ORDER BY `fecha` ASC, `id` ASC");
            $stmtCobros->execute(['pid' => $presupuestoId]);
            $rowsCobros = $stmtCobros->fetchAll(PDO::FETCH_ASSOC);
        }

        $ext = $this->supportsCobrosExtendidos();
        $cobros = [];
        foreach ($rowsCobros as $rc) {
            $cobros[] = new Cobro(
                id: (string)($rc['legacy_id'] ?: ('cob_' . $rc['id'])),
                concepto: (string)$rc['concepto'],
                importe: round((float)$rc['importe'], 2),
                fecha: (string)$rc['fecha'],
                medioPago: (string)$rc['medio_pago'],
                referencia: $rc['referencia'] !== null ? (string)$rc['referencia'] : null,
                observacion: $rc['observacion'] !== null ? (string)$rc['observacion'] : null,
                creadoEn: (string)$rc['created_at'],
                dbId: (int)$rc['id'],
                presupuestoId: (int)$rc['presupuesto_id'],
                cajaMovimientoId: $ext && isset($rc['caja_movimiento_id']) ? (int)$rc['caja_movimiento_id'] : null,
                cajaMovimientoReversoId: $ext && isset($rc['caja_movimiento_reverso_id']) ? (int)$rc['caja_movimiento_reverso_id'] : null,
                estado: $ext && !empty($rc['estado']) ? (string)$rc['estado'] : Cobro::ESTADO_VALIDO,
                idempotencyKey: $ext && !empty($rc['idempotency_key']) ? (string)$rc['idempotency_key'] : null,
                usuarioId: $ext && isset($rc['usuario_id']) ? (int)$rc['usuario_id'] : null,
                usuario: $ext && !empty($rc['usuario']) ? (string)$rc['usuario'] : null,
                anuladoEl: $ext && !empty($rc['anulado_el']) ? (string)$rc['anulado_el'] : null,
                anuladoPor: $ext && !empty($rc['anulado_por']) ? (string)$rc['anulado_por'] : null,
                motivoAnulacion: $ext && !empty($rc['motivo_anulacion']) ? (string)$rc['motivo_anulacion'] : null
            );
        }
        $gestionOperativa = new GestionOperativa(cobros: $cobros);

        // 5. Hidratar Tipologías y Componentes
        if ($preloadedTipologias !== null) {
            $rowsTips = $preloadedTipologias;
        } else {
            $stmtTips = $this->pdo->prepare("SELECT * FROM `presupuesto_tipologias` WHERE `presupuesto_id` = :pid ORDER BY `orden` ASC");
            $stmtTips->execute(['pid' => $presupuestoId]);
            $rowsTips = $stmtTips->fetchAll(PDO::FETCH_ASSOC);
        }

        $tipologias = [];
        foreach ($rowsTips as $rt) {
            $tipologiaId = (int)$rt['id'];

            // Hidratar Componentes
            if ($preloadedComponentesByTipId !== null) {
                $rowsComps = $preloadedComponentesByTipId[$tipologiaId] ?? [];
            } else {
                $stmtComps = $this->pdo->prepare("SELECT * FROM `presupuesto_componentes` WHERE `presupuesto_tipologia_id` = :tid ORDER BY `orden` ASC");
                $stmtComps->execute(['tid' => $tipologiaId]);
                $rowsComps = $stmtComps->fetchAll(PDO::FETCH_ASSOC);
            }

            $componentes = [];
            foreach ($rowsComps as $rcm) {
                $componentes[] = new Componente(
                    nombre: (string)$rcm['nombre'],
                    descripcion: $rcm['descripcion'] !== null ? (string)$rcm['descripcion'] : null,
                    cantidadPorItem: (float)$rcm['cantidad_por_item'],
                    precioUnitario: (float)$rcm['precio_unitario'],
                    subtotalOriginal: $rcm['subtotal_original'] !== null ? (float)$rcm['subtotal_original'] : null,
                    subtotal: (float)$rcm['subtotal'],
                    origen: (string)($rcm['origen'] ?? 'importado'),
                    eliminado: (bool)$rcm['eliminado']
                );
            }

            // Desempaquetar campos_custom_json
            $customData = !empty($rt['campos_custom_json'])
                ? json_decode((string)$rt['campos_custom_json'], true)
                : [];
            if (!is_array($customData)) {
                $customData = [];
            }

            $drawing = $customData['drawing'] ?? null;
            if ($drawing === null && !empty($rt['imagen_path'])) {
                $drawing = [
                    'archivo' => (string)$rt['imagen_path'],
                    'coordenada' => 'A1',
                    'ancho' => 200,
                    'alto' => 150,
                ];
            }

            $camposCustom = $customData['campos_custom'] ?? [];
            $provenance = $customData['provenance'] ?? [];
            $camposEditablesData = $customData['campos_editables'] ?? null;
            $componentesOriginalesData = $customData['componentes_originales'] ?? null;
            $accesoriosOriginales = $customData['accesorios_originales'] ?? null;
            $accesoriosModificados = (bool)($customData['accesorios_modificados'] ?? false);

            $cantTip = max(1, (int)$rt['cantidad']);
            $componentesOriginales = [];
            if (is_array($componentesOriginalesData)) {
                foreach ($componentesOriginalesData as $coData) {
                    if (is_array($coData)) {
                        $componentesOriginales[] = Componente::fromArray($coData, $cantTip);
                    }
                }
            } else {
                $componentesOriginales = $componentes;
            }

            $anchoNorm = $rt['ancho_normalizado_m'] !== null ? (float)$rt['ancho_normalizado_m'] : null;
            $altoNorm = $rt['alto_normalizado_m'] !== null ? (float)$rt['alto_normalizado_m'] : null;
            $anchoMm = (array_key_exists('ancho_mm', $rt) && $rt['ancho_mm'] !== null && $rt['ancho_mm'] !== '')
                ? (int)$rt['ancho_mm']
                : (isset($customData['ancho_mm']) && $customData['ancho_mm'] !== null && $customData['ancho_mm'] !== '' ? (int)$customData['ancho_mm'] : null);
            $altoMm = (array_key_exists('alto_mm', $rt) && $rt['alto_mm'] !== null && $rt['alto_mm'] !== '')
                ? (int)$rt['alto_mm']
                : (isset($customData['alto_mm']) && $customData['alto_mm'] !== null && $customData['alto_mm'] !== '' ? (int)$customData['alto_mm'] : null);
            $pu = $rt['precio_unitario'] !== null ? (float)$rt['precio_unitario'] : null;
            $pt = $rt['precio_total'] !== null ? (float)$rt['precio_total'] : null;
            $puBase = $rt['precio_unitario_base'] !== null ? (float)$rt['precio_unitario_base'] : $pu;

            $tipologias[] = new Tipologia(
                codigo: $rt['codigo'] !== null ? (string)$rt['codigo'] : null,
                cantidad: $cantTip,
                descripcionOriginal: (string)($rt['descripcion_original'] ?? ''),
                tipoAbertura: $rt['tipo_abertura'] !== null ? (string)$rt['tipo_abertura'] : null,
                cantidadHojas: $rt['cantidad_hojas'] !== null ? (int)$rt['cantidad_hojas'] : null,
                anchoOriginal: $rt['ancho_original'] !== null ? (string)$rt['ancho_original'] : null,
                altoOriginal: $rt['alto_original'] !== null ? (string)$rt['alto_original'] : null,
                anchoNormalizado: $anchoNorm,
                altoNormalizado: $altoNorm,
                medidasNormalizadas: (bool)$rt['medidas_normalizadas'],
                linea: $rt['linea'] !== null ? (string)$rt['linea'] : null,
                color: $rt['color'] !== null ? (string)$rt['color'] : null,
                vidrio: $rt['vidrio'] !== null ? (string)$rt['vidrio'] : null,
                accesorios: [],
                drawing: $drawing,
                lineasCeldasOriginales: [],
                provenance: $provenance,
                precioUnitario: $pu,
                precioTotal: $pt,
                camposEditablesData: $camposEditablesData,
                accesoriosOriginales: $accesoriosOriginales,
                accesoriosModificados: $accesoriosModificados,
                eliminado: (bool)$rt['eliminado'],
                precioUnitarioOriginal: $pu,
                precioTotalOriginal: $pt,
                componentes: $componentes,
                componentesOriginales: $componentesOriginales,
                categoriaItem: (string)($rt['categoria_item'] ?? 'abertura'),
                tipoItem: $rt['tipo_abertura'] !== null ? (string)$rt['tipo_abertura'] : null,
                espesor: $rt['espesor'] !== null ? (string)$rt['espesor'] : null,
                terminacion: $rt['terminacion'] !== null ? (string)$rt['terminacion'] : null,
                observaciones: $rt['observaciones'] !== null ? (string)$rt['observaciones'] : null,
                camposCustom: $camposCustom,
                precioUnitarioBase: $puBase,
                anchoMm: $anchoMm,
                altoMm: $altoMm
            );
        }

        // 6. Reconstruir campos editables de Presupuesto
        $camposEditablesPresupuesto = $this->buildPresupuestoCamposEditables($row);

        $mail = [
            'estado' => (string)($row['mail_estado'] ?? 'no_enviado'),
            'fecha' => $row['mail_fecha'] !== null ? (string)$row['mail_fecha'] : null,
        ];

        $rawEstado = (string)($row['estado'] ?? 'borrador');
        $isAnulado = !empty($condicionesData['anulado']) || $rawEstado === 'anulado';
        $estado = $isAnulado ? 'anulado' : $rawEstado;

        return new Presupuesto(
            numero: (string)$row['numero'],
            fechaOriginal: $row['fecha_original'] !== null ? (string)$row['fecha_original'] : null,
            fechaNormalizada: $row['fecha_presupuesto'] !== null ? (string)$row['fecha_presupuesto'] : null,
            cliente: $cliente,
            obra: $obra,
            emisor: $emisor,
            tipologias: $tipologias,
            totales: $totales,
            condiciones: $condiciones,
            provenance: [],
            camposEditablesData: $camposEditablesPresupuesto,
            estado: $estado,
            fechaAlta: $row['fecha_alta'] !== null ? (string)$row['fecha_alta'] : null,
            origen: (string)($row['origen'] ?? 'winproject'),
            gestionOperativa: $gestionOperativa,
            clienteId: !empty($row['cliente_id']) ? (string)$row['cliente_id'] : null,
            mail: $mail,
            anulado: $isAnulado,
            anuladoEn: $condicionesData['anulado_en'] ?? null,
            anuladoPor: $condicionesData['anulado_por'] ?? null,
            legacySource: !empty($row['legacy_source']) ? (string)$row['legacy_source'] : null,
            legacyId: !empty($row['legacy_id']) ? (string)$row['legacy_id'] : null,
            cotizacionId: !empty($row['cotizacion_id']) ? (int)$row['cotizacion_id'] : null,
            ventaId: !empty($row['venta_id']) ? (int)$row['venta_id'] : null,
            convertidoEl: !empty($row['convertido_el']) ? (string)$row['convertido_el'] : null
        );
    }

    private function buildPresupuestoCamposEditables(array $row): array
    {
        $importSnap = !empty($row['import_snapshot_json'])
            ? json_decode((string)$row['import_snapshot_json'], true)
            : [];

        $orig = is_array($importSnap) ? ($importSnap['campos_editables'] ?? []) : [];

        $origCli = $orig['cliente_nombre']['valor_original'] ?? ($row['cliente_nombre'] ?? '');
        $origObra = $orig['obra_nombre']['valor_original'] ?? ($row['obra_nombre'] ?? '');
        $origEtapa = $orig['obra_etapa']['valor_original'] ?? ($row['obra_etapa'] ?? '');
        $origFecha = $orig['fecha']['valor_original'] ?? ($row['fecha_presupuesto'] ?? '');
        $origSubtotal = (float)($orig['subtotal']['valor_original'] ?? ($row['subtotal_original'] ?? $row['subtotal']));
        $origIva = $orig['iva_condicion']['valor_original'] ?? ($row['iva_condicion'] ?? 'Consumidor final');
        $origAlicuota = (float)($orig['alicuota_iva']['valor_original'] ?? ($row['alicuota_iva'] ?? 0.21));

        $actCli = (string)($row['cliente_nombre'] ?? '');
        $actObra = (string)($row['obra_nombre'] ?? '');
        $actEtapa = (string)($row['obra_etapa'] ?? '');
        $actFecha = (string)($row['fecha_presupuesto'] ?? '');
        $actSubtotal = (float)$row['subtotal'];
        $actIva = (string)($row['iva_condicion'] ?? 'Consumidor final');
        $actAlicuota = (float)($row['alicuota_iva'] ?? 0.21);

        return [
            'cliente_nombre' => [
                'valor_original' => $origCli,
                'valor_actual' => $actCli,
                'modificado' => ($origCli !== $actCli),
            ],
            'obra_nombre' => [
                'valor_original' => $origObra,
                'valor_actual' => $actObra,
                'modificado' => ($origObra !== $actObra),
            ],
            'obra_etapa' => [
                'valor_original' => $origEtapa,
                'valor_actual' => $actEtapa,
                'modificado' => ($origEtapa !== $actEtapa),
            ],
            'fecha' => [
                'valor_original' => $origFecha,
                'valor_actual' => $actFecha,
                'modificado' => ($origFecha !== $actFecha),
            ],
            'subtotal' => [
                'valor_original' => $origSubtotal,
                'valor_actual' => $actSubtotal,
                'modificado' => (abs($actSubtotal - $origSubtotal) > 0.01),
            ],
            'iva_condicion' => [
                'valor_original' => $origIva,
                'valor_actual' => $actIva,
                'modificado' => ($origIva !== $actIva),
            ],
            'alicuota_iva' => [
                'valor_original' => $origAlicuota,
                'valor_actual' => $actAlicuota,
                'modificado' => (abs($actAlicuota - $origAlicuota) > 0.0001),
            ],
        ];
    }

    private function syncTipologiasYComponentes(int $presupuestoId, array $tipologias): void
    {
        // 1. Obtener tipologías existentes en MySQL indexadas por su columna orden
        $stmtOldTips = $this->pdo->prepare("SELECT `id`, `orden` FROM `presupuesto_tipologias` WHERE `presupuesto_id` = :pid ORDER BY `orden` ASC");
        $stmtOldTips->execute(['pid' => $presupuestoId]);
        $existingTips = [];
        while ($r = $stmtOldTips->fetch(PDO::FETCH_ASSOC)) {
            $existingTips[(int)$r['orden']] = (int)$r['id'];
        }

        $nuevoOrden = 1;
        $usadosTipIds = [];

        foreach ($tipologias as $t) {
            /** @var Tipologia $t */
            $orden = $nuevoOrden++;

            // Extraer metadata custom
            $camposEditablesArray = [];
            foreach ($t->camposEditables as $k => $c) {
                $camposEditablesArray[$k] = $c->toArray();
            }

            $customData = [
                'campos_custom' => $t->camposCustom,
                'drawing' => $t->drawing,
                'provenance' => $t->provenance,
                'campos_editables' => $camposEditablesArray,
                'componentes_originales' => array_values(array_map(fn(Componente $c) => $c->toArray(), $t->componentesOriginales)),
                'accesorios_originales' => $t->accesoriosOriginales,
                'accesorios_modificados' => $t->accesoriosModificados,
                'ancho_mm' => $t->anchoMm,
                'alto_mm' => $t->altoMm,
            ];
            $camposCustomJson = json_encode(array_filter($customData, fn($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $categoriaItem = in_array($t->categoriaItem, ['abertura', 'vidrio', 'espejo', 'mosquitero', 'mampara', 'premarco', 'accesorio', 'servicio', 'otro'], true)
                ? $t->categoriaItem
                : 'abertura';

            $puBase = $t->precioUnitarioBase ?? $t->precioUnitario;
            $img = !empty($t->drawing['archivo']) ? (string)$t->drawing['archivo'] : null;

            $hasMm = $this->hasDimensionesMmColumns();
            $anchoNormM = $t->anchoMm !== null ? round($t->anchoMm / 1000.0, 4) : $t->anchoNormalizado;
            $altoNormM = $t->altoMm !== null ? round($t->altoMm / 1000.0, 4) : $t->altoNormalizado;

            $tipId = $existingTips[$orden] ?? null;

            if ($tipId !== null) {
                // Actualizar tipología existente
                $sqlUpd = "
                    UPDATE `presupuesto_tipologias` SET
                        `codigo` = :codigo,
                        `categoria_item` = :categoria_item,
                        `tipo_abertura` = :tipo_abertura,
                        `descripcion_original` = :descripcion_original,
                        `cantidad` = :cantidad,
                        `cantidad_hojas` = :cantidad_hojas,
                        `ancho_original` = :ancho_original,
                        `alto_original` = :alto_original,
                        `ancho_normalizado_m` = :ancho_normalizado_m,
                        `alto_normalizado_m` = :alto_normalizado_m,
                        " . ($hasMm ? "`ancho_mm` = :ancho_mm, `alto_mm` = :alto_mm," : "") . "
                        `medidas_normalizadas` = :medidas_normalizadas,
                        `linea` = :linea,
                        `color` = :color,
                        `vidrio` = :vidrio,
                        `espesor` = :espesor,
                        `terminacion` = :terminacion,
                        `observaciones` = :observaciones,
                        `precio_unitario_base` = :precio_unitario_base,
                        `precio_unitario` = :precio_unitario,
                        `precio_total` = :precio_total,
                        `imagen_path` = :imagen_path,
                        `campos_custom_json` = :campos_custom_json,
                        `eliminado` = :eliminado,
                        `updated_at` = NOW()
                    WHERE `id` = :id
                ";
                $stmtUpd = $this->pdo->prepare($sqlUpd);
                $paramsUpd = [
                    'codigo' => $t->codigo,
                    'categoria_item' => $categoriaItem,
                    'tipo_abertura' => $t->tipoAbertura,
                    'descripcion_original' => $t->descripcionOriginal,
                    'cantidad' => max(1, $t->cantidad),
                    'cantidad_hojas' => $t->cantidadHojas,
                    'ancho_original' => $t->anchoOriginal,
                    'alto_original' => $t->altoOriginal,
                    'ancho_normalizado_m' => $anchoNormM,
                    'alto_normalizado_m' => $altoNormM,
                    'medidas_normalizadas' => $t->medidasNormalizadas ? 1 : 0,
                    'linea' => $t->linea,
                    'color' => $t->color,
                    'vidrio' => $t->vidrio,
                    'espesor' => $t->espesor,
                    'terminacion' => $t->terminacion,
                    'observaciones' => $t->observaciones,
                    'precio_unitario_base' => $puBase,
                    'precio_unitario' => $t->precioUnitario,
                    'precio_total' => $t->precioTotal,
                    'imagen_path' => $img,
                    'campos_custom_json' => $camposCustomJson,
                    'eliminado' => $t->eliminado ? 1 : 0,
                    'id' => $tipId,
                ];
                if ($hasMm) {
                    $paramsUpd['ancho_mm'] = $t->anchoMm;
                    $paramsUpd['alto_mm'] = $t->altoMm;
                }
                $stmtUpd->execute($paramsUpd);
            } else {
                // Insertar nueva tipología
                $sqlIns = "
                    INSERT INTO `presupuesto_tipologias` (
                        `presupuesto_id`, `orden`, `codigo`, `categoria_item`, `tipo_abertura`,
                        `descripcion_original`, `cantidad`, `cantidad_hojas`, `ancho_original`,
                        `alto_original`, `ancho_normalizado_m`, `alto_normalizado_m`,
                        " . ($hasMm ? "`ancho_mm`, `alto_mm`," : "") . "
                        `medidas_normalizadas`, `linea`, `color`, `vidrio`, `espesor`,
                        `terminacion`, `observaciones`, `precio_unitario_base`, `precio_unitario`,
                        `precio_total`, `imagen_path`, `campos_custom_json`, `eliminado`,
                        `created_at`, `updated_at`
                    ) VALUES (
                        :presupuesto_id, :orden, :codigo, :categoria_item, :tipo_abertura,
                        :descripcion_original, :cantidad, :cantidad_hojas, :ancho_original,
                        :alto_original, :ancho_normalizado_m, :alto_normalizado_m,
                        " . ($hasMm ? ":ancho_mm, :alto_mm," : "") . "
                        :medidas_normalizadas, :linea, :color, :vidrio, :espesor,
                        :terminacion, :observaciones, :precio_unitario_base, :precio_unitario,
                        :precio_total, :imagen_path, :campos_custom_json, :eliminado,
                        NOW(), NOW()
                    )
                ";
                $stmtIns = $this->pdo->prepare($sqlIns);
                $paramsIns = [
                    'presupuesto_id' => $presupuestoId,
                    'orden' => $orden,
                    'codigo' => $t->codigo,
                    'categoria_item' => $categoriaItem,
                    'tipo_abertura' => $t->tipoAbertura,
                    'descripcion_original' => $t->descripcionOriginal,
                    'cantidad' => max(1, $t->cantidad),
                    'cantidad_hojas' => $t->cantidadHojas,
                    'ancho_original' => $t->anchoOriginal,
                    'alto_original' => $t->altoOriginal,
                    'ancho_normalizado_m' => $anchoNormM,
                    'alto_normalizado_m' => $altoNormM,
                    'medidas_normalizadas' => $t->medidasNormalizadas ? 1 : 0,
                    'linea' => $t->linea,
                    'color' => $t->color,
                    'vidrio' => $t->vidrio,
                    'espesor' => $t->espesor,
                    'terminacion' => $t->terminacion,
                    'observaciones' => $t->observaciones,
                    'precio_unitario_base' => $puBase,
                    'precio_unitario' => $t->precioUnitario,
                    'precio_total' => $t->precioTotal,
                    'imagen_path' => $img,
                    'campos_custom_json' => $camposCustomJson,
                    'eliminado' => $t->eliminado ? 1 : 0,
                ];
                if ($hasMm) {
                    $paramsIns['ancho_mm'] = $t->anchoMm;
                    $paramsIns['alto_mm'] = $t->altoMm;
                }
                $stmtIns->execute($paramsIns);
                $tipId = (int)$this->pdo->lastInsertId();
            }

            $usadosTipIds[] = $tipId;

            // Sincronizar Componentes de esta Tipología
            $this->syncComponentesDeTipologia($tipId, $t->componentes);
        }

        // Eliminar tipologías sobrantes que ya no existen en el presupuesto
        foreach ($existingTips as $oldOrden => $oldTipId) {
            if (!in_array($oldTipId, $usadosTipIds, true)) {
                $this->pdo->prepare("DELETE FROM `presupuesto_componentes` WHERE `presupuesto_tipologia_id` = :tid")->execute(['tid' => $oldTipId]);
                $this->pdo->prepare("DELETE FROM `presupuesto_tipologias` WHERE `id` = :tid")->execute(['tid' => $oldTipId]);
            }
        }
    }

    private function syncComponentesDeTipologia(int $tipologiaId, array $componentes): void
    {
        $stmtOld = $this->pdo->prepare("SELECT `id`, `orden` FROM `presupuesto_componentes` WHERE `presupuesto_tipologia_id` = :tid ORDER BY `orden` ASC");
        $stmtOld->execute(['tid' => $tipologiaId]);
        $existingComps = [];
        while ($rc = $stmtOld->fetch(PDO::FETCH_ASSOC)) {
            $existingComps[(int)$rc['orden']] = (int)$rc['id'];
        }

        $ordenComp = 1;
        $usadosCompIds = [];

        foreach ($componentes as $c) {
            /** @var Componente $c */
            $cOrden = $ordenComp++;
            $compId = $existingComps[$cOrden] ?? null;

            if ($compId !== null) {
                $stmtUpd = $this->pdo->prepare("
                    UPDATE `presupuesto_componentes` SET
                        `nombre` = :nombre,
                        `descripcion` = :descripcion,
                        `origen` = :origen,
                        `cantidad_por_item` = :cantidad_por_item,
                        `precio_unitario` = :precio_unitario,
                        `subtotal_original` = :subtotal_original,
                        `subtotal` = :subtotal,
                        `eliminado` = :eliminado,
                        `updated_at` = NOW()
                    WHERE `id` = :id
                ");
                $stmtUpd->execute([
                    'nombre' => $c->nombre,
                    'descripcion' => $c->descripcion,
                    'origen' => $c->origen ?: 'importado',
                    'cantidad_por_item' => $c->cantidadPorItem,
                    'precio_unitario' => $c->precioUnitario,
                    'subtotal_original' => $c->subtotalOriginal,
                    'subtotal' => $c->subtotal,
                    'eliminado' => $c->eliminado ? 1 : 0,
                    'id' => $compId,
                ]);
            } else {
                $stmtIns = $this->pdo->prepare("
                    INSERT INTO `presupuesto_componentes` (
                        `presupuesto_tipologia_id`, `orden`, `nombre`, `descripcion`,
                        `origen`, `cantidad_por_item`, `precio_unitario`,
                        `subtotal_original`, `subtotal`, `eliminado`,
                        `created_at`, `updated_at`
                    ) VALUES (
                        :presupuesto_tipologia_id, :orden, :nombre, :descripcion,
                        :origen, :cantidad_por_item, :precio_unitario,
                        :subtotal_original, :subtotal, :eliminado,
                        NOW(), NOW()
                    )
                ");
                $stmtIns->execute([
                    'presupuesto_tipologia_id' => $tipologiaId,
                    'orden' => $cOrden,
                    'nombre' => $c->nombre,
                    'descripcion' => $c->descripcion,
                    'origen' => $c->origen ?: 'importado',
                    'cantidad_por_item' => $c->cantidadPorItem,
                    'precio_unitario' => $c->precioUnitario,
                    'subtotal_original' => $c->subtotalOriginal,
                    'subtotal' => $c->subtotal,
                    'eliminado' => $c->eliminado ? 1 : 0,
                ]);
                $compId = (int)$this->pdo->lastInsertId();
            }

            $usadosCompIds[] = $compId;
        }

        // Eliminar componentes sobrantes
        foreach ($existingComps as $oldOrden => $oldCompId) {
            if (!in_array($oldCompId, $usadosCompIds, true)) {
                $this->pdo->prepare("DELETE FROM `presupuesto_componentes` WHERE `id` = :cid")->execute(['cid' => $oldCompId]);
            }
        }
    }

    private function syncCobros(int $presupuestoId, array $cobros): void
    {
        $stmtOld = $this->pdo->prepare("SELECT `id`, `legacy_id` FROM `presupuesto_cobros` WHERE `presupuesto_id` = :pid");
        $stmtOld->execute(['pid' => $presupuestoId]);
        $existing = [];
        while ($rc = $stmtOld->fetch(PDO::FETCH_ASSOC)) {
            $dbId = (int)$rc['id'];
            if (!empty($rc['legacy_id'])) {
                $existing[(string)$rc['legacy_id']] = $dbId;
            }
            $existing['cob_' . $dbId] = $dbId;
        }

        $mediosPermitidos = $this->supportsCobrosExtendidos()
            ? ['transferencia', 'efectivo', 'cheque', 'tarjeta', 'mercadopago', 'debito', 'credito', 'otro']
            : ['transferencia', 'efectivo', 'cheque', 'tarjeta', 'otro'];

        foreach ($cobros as $cob) {
            /** @var Cobro $cob */
            $cid = $cob->id;
            $dbId = $cob->dbId ?? ($existing[$cid] ?? null);

            $concepto = in_array($cob->concepto, ['anticipo', 'refuerzo', 'saldo', 'otro'], true) ? $cob->concepto : 'anticipo';
            $medio = in_array($cob->medioPago, $mediosPermitidos, true) ? $cob->medioPago : 'transferencia';
            $fecha = !empty($cob->fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $cob->fecha) ? $cob->fecha : date('Y-m-d');

            if ($dbId !== null) {
                $stmtUpd = $this->pdo->prepare("
                    UPDATE `presupuesto_cobros` SET
                        `concepto` = :concepto,
                        `importe` = :importe,
                        `fecha` = :fecha,
                        `medio_pago` = :medio_pago,
                        `referencia` = :referencia,
                        `observacion` = :observacion
                    WHERE `id` = :id
                ");
                $stmtUpd->execute([
                    'concepto' => $concepto,
                    'importe' => $cob->importe,
                    'fecha' => $fecha,
                    'medio_pago' => $medio,
                    'referencia' => $cob->referencia,
                    'observacion' => $cob->observacion,
                    'id' => $dbId,
                ]);
            } else {
                $stmtIns = $this->pdo->prepare("
                    INSERT INTO `presupuesto_cobros` (
                        `legacy_source`, `legacy_id`, `presupuesto_id`,
                        `concepto`, `importe`, `fecha`, `medio_pago`,
                        `referencia`, `observacion`, `created_at`
                    ) VALUES (
                        'json', :legacy_id, :presupuesto_id,
                        :concepto, :importe, :fecha, :medio_pago,
                        :referencia, :observacion, NOW()
                    )
                ");
                $stmtIns->execute([
                    'legacy_id' => $cid,
                    'presupuesto_id' => $presupuestoId,
                    'concepto' => $concepto,
                    'importe' => $cob->importe,
                    'fecha' => $fecha,
                    'medio_pago' => $medio,
                    'referencia' => $cob->referencia,
                    'observacion' => $cob->observacion,
                ]);
            }
        }
        // Historial financiero inmutable: syncCobros nunca elimina filas físicas existentes.
    }

    private function resolveClienteId(?string $clienteId, array $clienteData): ?int
    {
        $idCandidate = $clienteId ?? ($clienteData['id'] ?? null);
        if ($idCandidate === null || trim((string)$idCandidate) === '') {
            return null;
        }

        $idStr = trim((string)$idCandidate);

        // Si es numérico
        if (is_numeric($idStr)) {
            $stmt = $this->pdo->prepare("SELECT `id` FROM `clientes` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => (int)$idStr]);
            $found = $stmt->fetchColumn();
            if ($found !== false) {
                return (int)$found;
            }
        }

        // Si es legacy cli_...
        $stmt = $this->pdo->prepare("SELECT `id` FROM `clientes` WHERE `legacy_id` = :lid LIMIT 1");
        $stmt->execute(['lid' => $idStr]);
        $found = $stmt->fetchColumn();
        if ($found !== false) {
            return (int)$found;
        }

        return null;
    }

    private function sanitizeId(string $id): string
    {
        $id = str_ireplace('presupuesto_', '', $id);
        return preg_replace('/[^a-zA-Z0-9_\-]/', '', $id) ?? '';
    }

    /**
     * Ordena una lista de presupuestos con el más reciente primero:
     * 1. Número numérico descendente (e.g. 95298 > 95291)
     * 2. Cadena alfanumérica descendente
     */
    private function sortPresupuestos(array &$presupuestos): void
    {
        usort($presupuestos, function (Presupuesto $a, Presupuesto $b): int {
            $numA = is_numeric($a->numero) ? (int)$a->numero : (int)preg_replace('/[^0-9]/', '', (string)$a->numero);
            $numB = is_numeric($b->numero) ? (int)$b->numero : (int)preg_replace('/[^0-9]/', '', (string)$b->numero);

            if ($numA !== $numB) {
                return $numB <=> $numA;
            }

            return strcmp((string)$b->numero, (string)$a->numero);
        });
    }

    private function hasDimensionesMmColumns(): bool
    {
        static $has = null;
        if ($has === null) {
            try {
                $cols = $this->pdo->query("SHOW COLUMNS FROM `presupuesto_tipologias` LIKE 'ancho_mm'")->fetchAll();
                $has = !empty($cols);
            } catch (\Throwable) {
                $has = false;
            }
        }
        return $has;
    }

    private function normalizarDateTime(?string $fecha): ?string
    {
        if ($fecha === null) {
            return null;
        }
        $clean = trim($fecha);
        if ($clean === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}$/', $clean)) {
            return $clean;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)) {
            return $clean . ' 00:00:00';
        }
        $ts = strtotime($clean);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }
}
