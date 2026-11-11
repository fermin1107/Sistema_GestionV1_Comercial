<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;
use Throwable;

/**
 * PresupuestoImporter
 *
 * Importa los presupuestos comerciales y técnicos desde storage/procesados/ hacia MySQL:
 * - `presupuestos` (cabeceras, condiciones comerciales y snapshots)
 * - `presupuesto_tipologias` (ítems y carpinterías con orden estricto)
 * - `presupuesto_componentes` (desglose analítico de costos por tipología)
 * - `presupuesto_cobros` (registro de anticipos, refuerzos y saldos)
 * - `presupuestos_numerador` (contador correlativo de presupuestos manuales M-xxxx)
 *
 * Tratamiento especial 95288:
 * - Se descarta el archivo contaminado storage/procesados/presupuesto_95288.json (sobrescrito con #173 / Varios).
 * - Se utiliza como fuente autoritativa storage/procesados/presupuesto_95288_importado.json y su XLS original
 *   storage/originales/95288  UCES Hospital Vet- Amp 4 ETAPA.xls.
 */
class PresupuestoImporter
{
    private PDO $pdo;
    private string $procesadosDir;
    private string $originalesDir;

    public function __construct(
        PDO $pdo,
        ?string $procesadosDir = null,
        ?string $originalesDir = null
    ) {
        $this->pdo = $pdo;
        $this->procesadosDir = $procesadosDir ?? (dirname(__DIR__, 2) . '/storage/procesados');
        $this->originalesDir = $originalesDir ?? (dirname(__DIR__, 2) . '/storage/originales');
    }

    /**
     * @return array{
     *   presupuestos: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   tipologias: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   componentes: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   cobros: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *   numerador: array{valor_inicial: int, max_manual_importado: int, valor_final: int}
     * }
     */
    public function import(): array
    {
        // 1. Obtener empresa activa (default White-Label id=1)
        $stmtEmpresa = $this->pdo->query("SELECT id FROM empresas ORDER BY id ASC LIMIT 1");
        $empresaId = $stmtEmpresa->fetchColumn();
        if ($empresaId === false) {
            throw new RuntimeException("No se encontró ninguna empresa en la tabla empresas. Debe correr Fase A primero.");
        }
        $empresaId = (int)$empresaId;

        // 2. Mapear clientes por legacy_id ('json', legacy_id)
        $stmtClientes = $this->pdo->query("SELECT id, legacy_id FROM clientes WHERE legacy_source = 'json'");
        $clientesMap = [];
        while ($row = $stmtClientes->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['legacy_id'])) {
                $clientesMap[$row['legacy_id']] = (int)$row['id'];
            }
        }

        // 3. Descubrir presupuestos activos a procesar
        $presupuestosArchivos = $this->descubrirPresupuestos();

        $statsPresupuestos = [
            'fuente' => count($presupuestosArchivos),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Resolución de empresa_id contra empresas existentes (Fase A)',
                'Resolución de cliente_id relacional (legacy_source=\'json\', legacy_id) con fallback a NULL preservando snapshot',
                'Caso especial 95288: fuente autoritativa presupuesto_95288_importado.json y XLS original (aislado de #173/Varios)',
                'Preservación integral de import_snapshot_json sin reconstrucciones parciales',
                'Preservación de snapshots cliente, emisor, obra y condiciones comerciales',
            ],
        ];

        $statsTipologias = [
            'fuente' => 0,
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Preservación estricta del orden secuencial orden = índice JSON + 1',
                'Código original preservado tal cual (A, B, #01, libre, null) sin reasignaciones',
                'Verificación física de existencia de croquis imagen_path en storage/procesados/',
                'Campos custom y metadatos de drawing persistidos en campos_custom_json'
            ],
        ];

        $statsComponentes = [
            'fuente' => 0,
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Vincular componentes por presupuesto_tipologia_id relacional',
                'Preservar orden relativo por tipología',
                'Exclusión de banderas derivadas es_base y es_accesorio'
            ],
        ];

        $statsCobros = [
            'fuente' => 0,
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Migración desde gestion_operativa.cobros hacia presupuesto_cobros',
                'Trazabilidad legacy_source=\'json\' y legacy_id (cob_xxx)',
                'Preservación de medio_pago, concepto, fechas y auditoría'
            ],
        ];

        $manualesNumeros = [];

        // 4. Importar cada presupuesto de manera atómica (Transacción por presupuesto)
        foreach ($presupuestosArchivos as $item) {
            $numero = $item['numero'];
            $dataFile = $item['archivo_datos'];
            $importadoFile = $item['archivo_importado'];
            $fuenteNota = $item['fuente_nota'];

            $content = file_get_contents($dataFile);
            if ($content === false) {
                throw new RuntimeException("No se pudo leer el archivo de presupuesto: {$dataFile}");
            }

            $d = json_decode($content, true);
            if (!is_array($d)) {
                throw new RuntimeException("JSON inválido en presupuesto: {$dataFile}");
            }

            // Para 95288 asegurar que numero sea 95288 y no el 173 contaminado
            if ($numero === '95288') {
                $d['numero'] = '95288';
            }

            $this->pdo->beginTransaction();
            try {
                // Resolver cliente_id
                $legacyCliId = $d['cliente_id'] ?? ($d['cliente']['id'] ?? null);
                $clienteId = ($legacyCliId && isset($clientesMap[$legacyCliId])) ? $clientesMap[$legacyCliId] : null;

                // Resolver archivo_excel_path
                $excelPath = $this->resolverExcelPath($numero, $d['archivo_excel_path'] ?? null);

                // Resolver snapshot de importación
                $importSnapshotJson = null;
                if ($importadoFile && file_exists($importadoFile)) {
                    $importSnapshotJson = file_get_contents($importadoFile);
                } elseif (!empty($d['import_snapshot_json'])) {
                    $importSnapshotJson = is_string($d['import_snapshot_json'])
                        ? $d['import_snapshot_json']
                        : json_encode($d['import_snapshot_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                // Snapshots requeridos
                $clienteSnapshotJson = json_encode($d['cliente'] ?? $d['cliente_snapshot'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $empresaSnapshotJson = json_encode($d['emisor'] ?? $d['empresa_snapshot'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $obraSnapshotJson = json_encode($d['obra'] ?? $d['obra_snapshot'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $condicionesJson = !empty($d['condiciones'])
                    ? json_encode($d['condiciones'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null;

                // Fechas
                $fechaOriginal = $d['fecha']['original'] ?? (is_string($d['fecha'] ?? null) ? $d['fecha'] : null) ?? ($d['fecha_original'] ?? null);
                $fechaPresupuesto = $d['fecha']['normalizada'] ?? (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($d['fecha'] ?? '')) ? $d['fecha'] : null) ?? ($d['fecha_presupuesto'] ?? null);
                $fechaAlta = !empty($d['fecha_alta']) ? date('Y-m-d H:i:s', strtotime($d['fecha_alta'])) : null;

                // Totales
                $totales = $d['totales'] ?? [];
                $subtotal = (float)($totales['subtotal'] ?? 0.0);
                $subtotalOriginal = isset($totales['subtotal_original']) ? (float)$totales['subtotal_original'] : null;
                $ivaCondicion = $totales['iva_condicion'] ?? '+ IVA';
                $alicuotaIva = (float)($totales['alicuota_iva'] ?? 0.21);
                $ivaCalculado = (float)($totales['iva_calculado'] ?? 0.0);
                $totalCalculado = (float)($totales['total_calculado'] ?? 0.0);
                $moneda = $totales['moneda'] ?? 'ARS';
                $simbolo = $totales['simbolo'] ?? '$';

                // Mail
                $mail = $d['mail'] ?? [];
                $mailEstado = $mail['estado'] ?? 'no_enviado';
                $mailFecha = !empty($mail['fecha']) ? date('Y-m-d H:i:s', strtotime($mail['fecha'])) : null;

                $origen = $d['origen'] ?? (str_starts_with($numero, 'M-') ? 'manual' : 'winproject');
                $estado = $d['estado'] ?? 'borrador';
                $importToken = $d['import_token'] ?? null;

                $fileMtime = filemtime($dataFile);
                $createdAt = $fechaAlta ?? date('Y-m-d H:i:s', $fileMtime);
                $updatedAt = date('Y-m-d H:i:s', $fileMtime);

                // Comprobar existencia previa de cabecera en presupuestos
                $stmtCheck = $this->pdo->prepare("SELECT id FROM presupuestos WHERE numero = ?");
                $stmtCheck->execute([$numero]);
                $existenteId = $stmtCheck->fetchColumn();

                if ($existenteId !== false) {
                    $presupuestoId = (int)$existenteId;

                    // Actualizar cabecera
                    $stmtUpd = $this->pdo->prepare("
                        UPDATE presupuestos SET
                            legacy_source = 'json',
                            legacy_id = ?,
                            empresa_id = ?,
                            cliente_id = ?,
                            origen = ?,
                            estado = ?,
                            fecha_original = ?,
                            fecha_presupuesto = ?,
                            fecha_alta = ?,
                            archivo_excel_path = ?,
                            import_token = ?,
                            subtotal = ?,
                            subtotal_original = ?,
                            iva_condicion = ?,
                            alicuota_iva = ?,
                            iva_calculado = ?,
                            total_calculado = ?,
                            moneda = ?,
                            simbolo = ?,
                            mail_estado = ?,
                            mail_fecha = ?,
                            cliente_snapshot_json = ?,
                            empresa_snapshot_json = ?,
                            obra_snapshot_json = ?,
                            condiciones_comerciales_json = ?,
                            import_snapshot_json = ?,
                            updated_at = ?
                        WHERE id = ?
                    ");
                    $stmtUpd->execute([
                        $numero,
                        $empresaId,
                        $clienteId,
                        $origen,
                        $estado,
                        $fechaOriginal,
                        $fechaPresupuesto,
                        $fechaAlta,
                        $excelPath,
                        $importToken,
                        $subtotal,
                        $subtotalOriginal,
                        $ivaCondicion,
                        $alicuotaIva,
                        $ivaCalculado,
                        $totalCalculado,
                        $moneda,
                        $simbolo,
                        $mailEstado,
                        $mailFecha,
                        $clienteSnapshotJson,
                        $empresaSnapshotJson,
                        $obraSnapshotJson,
                        $condicionesJson,
                        $importSnapshotJson,
                        $updatedAt,
                        $presupuestoId
                    ]);

                    // Limpiar hijos existentes de forma segura para reimportar orden exacto
                    $this->pdo->prepare("
                        DELETE c FROM presupuesto_componentes c
                        INNER JOIN presupuesto_tipologias t ON c.presupuesto_tipologia_id = t.id
                        WHERE t.presupuesto_id = ?
                    ")->execute([$presupuestoId]);

                    $this->pdo->prepare("DELETE FROM presupuesto_tipologias WHERE presupuesto_id = ?")->execute([$presupuestoId]);
                    $this->pdo->prepare("DELETE FROM presupuesto_cobros WHERE presupuesto_id = ?")->execute([$presupuestoId]);

                    $statsPresupuestos['coincidencias']++;
                } else {
                    // Insertar cabecera
                    $stmtIns = $this->pdo->prepare("
                        INSERT INTO presupuestos (
                            legacy_source,
                            legacy_id,
                            numero,
                            empresa_id,
                            cliente_id,
                            origen,
                            estado,
                            fecha_original,
                            fecha_presupuesto,
                            fecha_alta,
                            archivo_excel_path,
                            import_token,
                            subtotal,
                            subtotal_original,
                            iva_condicion,
                            alicuota_iva,
                            iva_calculado,
                            total_calculado,
                            moneda,
                            simbolo,
                            mail_estado,
                            mail_fecha,
                            cliente_snapshot_json,
                            empresa_snapshot_json,
                            obra_snapshot_json,
                            condiciones_comerciales_json,
                            import_snapshot_json,
                            created_at,
                            updated_at
                        ) VALUES (
                            'json', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                        )
                    ");
                    $stmtIns->execute([
                        $numero,
                        $numero,
                        $empresaId,
                        $clienteId,
                        $origen,
                        $estado,
                        $fechaOriginal,
                        $fechaPresupuesto,
                        $fechaAlta,
                        $excelPath,
                        $importToken,
                        $subtotal,
                        $subtotalOriginal,
                        $ivaCondicion,
                        $alicuotaIva,
                        $ivaCalculado,
                        $totalCalculado,
                        $moneda,
                        $simbolo,
                        $mailEstado,
                        $mailFecha,
                        $clienteSnapshotJson,
                        $empresaSnapshotJson,
                        $obraSnapshotJson,
                        $condicionesJson,
                        $importSnapshotJson,
                        $createdAt,
                        $updatedAt
                    ]);

                    $presupuestoId = (int)$this->pdo->lastInsertId();
                    $statsPresupuestos['importados']++;
                }

                if (preg_match('/^M-(\d+)$/i', $numero, $mManual)) {
                    $manualesNumeros[] = (int)$mManual[1];
                }

                // 5. Tipologías y Componentes
                $tipologias = $d['tipologias'] ?? [];
                $statsTipologias['fuente'] += count($tipologias);

                foreach ($tipologias as $idx => $t) {
                    $ordenTip = $idx + 1;
                    $codigoTip = isset($t['codigo']) && trim((string)$t['codigo']) !== '' ? (string)$t['codigo'] : null;
                    $categoriaItem = !empty($t['categoria_item']) ? (string)$t['categoria_item'] : 'abertura';
                    $tipoAbertura = $t['tipo_abertura'] ?? null;
                    $descOriginal = (string)($t['descripcion_original'] ?? $t['descripcion'] ?? 'Ítem ' . $ordenTip);
                    $cantidad = max(1, (int)($t['cantidad'] ?? 1));
                    $cantidadHojas = isset($t['cantidad_hojas']) && $t['cantidad_hojas'] !== '' ? max(1, (int)$t['cantidad_hojas']) : null;

                    $medidas = $t['medidas'] ?? [];
                    $anchoOrig = $medidas['ancho_original'] ?? $t['ancho_original'] ?? null;
                    $altoOrig = $medidas['alto_original'] ?? $t['alto_original'] ?? null;
                    $anchoNormM = isset($medidas['ancho_normalizado_m']) && $medidas['ancho_normalizado_m'] !== '' ? (float)$medidas['ancho_normalizado_m'] : null;
                    $altoNormM = isset($medidas['alto_normalizado_m']) && $medidas['alto_normalizado_m'] !== '' ? (float)$medidas['alto_normalizado_m'] : null;
                    $medidasNorm = !empty($medidas['normalizadas']) ? 1 : 0;

                    $linea = $t['linea'] ?? null;
                    $color = $t['color'] ?? null;
                    $vidrio = $t['vidrio'] ?? null;
                    $espesor = $t['espesor'] ?? null;
                    $terminacion = $t['terminacion'] ?? null;

                    $observaciones = $t['observaciones'] ?? null;
                    if (is_array($observaciones)) {
                        $observaciones = implode("\n", array_filter($observaciones));
                    }

                    $puBase = isset($t['precio_unitario_base']) && $t['precio_unitario_base'] !== '' ? (float)$t['precio_unitario_base'] : null;
                    $pu = isset($t['precio_unitario']) && $t['precio_unitario'] !== '' ? (float)$t['precio_unitario'] : null;
                    $pt = isset($t['precio_total']) && $t['precio_total'] !== '' ? (float)$t['precio_total'] : null;

                    // Croquis / imagen_path
                    $imagenPath = $this->resolverImagenPath($t['drawing'] ?? null);

                    // Campos custom y metadata de drawing
                    $customData = [
                        'campos_custom' => $t['campos_custom'] ?? null,
                        'drawing' => $t['drawing'] ?? null,
                        'campos_editables' => $t['campos_editables'] ?? null,
                        'provenance' => $t['provenance'] ?? null,
                    ];
                    $camposCustomJson = json_encode(array_filter($customData, fn($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    $eliminado = !empty($t['eliminado']) ? 1 : 0;

                    $stmtTip = $this->pdo->prepare("
                        INSERT INTO presupuesto_tipologias (
                            presupuesto_id,
                            orden,
                            codigo,
                            categoria_item,
                            tipo_abertura,
                            descripcion_original,
                            cantidad,
                            cantidad_hojas,
                            ancho_original,
                            alto_original,
                            ancho_normalizado_m,
                            alto_normalizado_m,
                            medidas_normalizadas,
                            linea,
                            color,
                            vidrio,
                            espesor,
                            terminacion,
                            observaciones,
                            precio_unitario_base,
                            precio_unitario,
                            precio_total,
                            imagen_path,
                            campos_custom_json,
                            eliminado,
                            created_at,
                            updated_at
                        ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                        )
                    ");
                    $stmtTip->execute([
                        $presupuestoId,
                        $ordenTip,
                        $codigoTip,
                        $categoriaItem,
                        $tipoAbertura,
                        $descOriginal,
                        $cantidad,
                        $cantidadHojas,
                        $anchoOrig,
                        $altoOrig,
                        $anchoNormM,
                        $altoNormM,
                        $medidasNorm,
                        $linea,
                        $color,
                        $vidrio,
                        $espesor,
                        $terminacion,
                        $observaciones,
                        $puBase,
                        $pu,
                        $pt,
                        $imagenPath,
                        $camposCustomJson,
                        $eliminado,
                        $createdAt,
                        $updatedAt
                    ]);

                    $tipologiaId = (int)$this->pdo->lastInsertId();
                    $statsTipologias['importados']++;

                    // Componentes de la tipología
                    $componentes = $t['componentes'] ?? [];
                    $statsComponentes['fuente'] += count($componentes);

                    foreach ($componentes as $cIdx => $c) {
                        $ordenComp = $cIdx + 1;
                        $nombreComp = (string)($c['nombre'] ?? 'Componente ' . $ordenComp);
                        $descComp = !empty($c['descripcion']) ? (string)$c['descripcion'] : null;
                        $origenComp = in_array($c['origen'] ?? '', ['importado', 'manual'], true) ? $c['origen'] : 'importado';
                        $cantItem = max(0.0001, (float)($c['cantidad_por_item'] ?? 1.0));
                        $puComp = (float)($c['precio_unitario'] ?? $c['importe_unitario'] ?? 0.0);
                        $subOrigComp = isset($c['subtotal_original']) && $c['subtotal_original'] !== '' ? (float)$c['subtotal_original'] : null;
                        $subComp = (float)($c['subtotal'] ?? ($cantItem * $puComp));
                        $elimComp = !empty($c['eliminado']) ? 1 : 0;

                        $stmtComp = $this->pdo->prepare("
                            INSERT INTO presupuesto_componentes (
                                presupuesto_tipologia_id,
                                orden,
                                nombre,
                                descripcion,
                                origen,
                                cantidad_por_item,
                                precio_unitario,
                                subtotal_original,
                                subtotal,
                                eliminado,
                                created_at,
                                updated_at
                            ) VALUES (
                                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                            )
                        ");
                        $stmtComp->execute([
                            $tipologiaId,
                            $ordenComp,
                            $nombreComp,
                            $descComp,
                            $origenComp,
                            $cantItem,
                            $puComp,
                            $subOrigComp,
                            $subComp,
                            $elimComp,
                            $createdAt,
                            $updatedAt
                        ]);

                        $statsComponentes['importados']++;
                    }
                }

                // 6. Cobros
                $cobros = $d['gestion_operativa']['cobros'] ?? ($d['cobros'] ?? []);
                $statsCobros['fuente'] += count($cobros);

                foreach ($cobros as $cob) {
                    $legacyCobId = (string)($cob['id'] ?? ('cob_' . bin2hex(random_bytes(6))));
                    $concepto = in_array($cob['concepto'] ?? '', ['anticipo', 'refuerzo', 'saldo', 'otro'], true)
                        ? $cob['concepto']
                        : 'saldo';
                    $importe = (float)($cob['importe'] ?? 0.0);
                    $fechaCob = !empty($cob['fecha']) ? (string)$cob['fecha'] : date('Y-m-d');
                    $medioPago = in_array($cob['medio_pago'] ?? '', ['transferencia', 'efectivo', 'cheque', 'tarjeta', 'otro'], true)
                        ? $cob['medio_pago']
                        : 'transferencia';
                    $refCob = !empty($cob['referencia']) ? (string)$cob['referencia'] : null;
                    $obsCob = !empty($cob['observacion']) ? (string)$cob['observacion'] : null;
                    $creadoEnCob = !empty($cob['creado_en']) ? date('Y-m-d H:i:s', strtotime($cob['creado_en'])) : $createdAt;

                    $stmtCob = $this->pdo->prepare("
                        INSERT INTO presupuesto_cobros (
                            legacy_source,
                            legacy_id,
                            presupuesto_id,
                            concepto,
                            importe,
                            fecha,
                            medio_pago,
                            referencia,
                            observacion,
                            created_at
                        ) VALUES (
                            'json', ?, ?, ?, ?, ?, ?, ?, ?, ?
                        )
                    ");
                    $stmtCob->execute([
                        $legacyCobId,
                        $presupuestoId,
                        $concepto,
                        $importe,
                        $fechaCob,
                        $medioPago,
                        $refCob,
                        $obsCob,
                        $creadoEnCob
                    ]);

                    $statsCobros['importados']++;
                }

                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw new RuntimeException("Fallo en transacción atómica de presupuesto {$numero} [{$fuenteNota}]: " . $e->getMessage(), 0, $e);
            }
        }

        // 7. Numerador de presupuestos manuales
        $stmtNum = $this->pdo->query("SELECT ultimo_numero_manual FROM presupuestos_numerador WHERE id = 1");
        $valInicial = (int)($stmtNum->fetchColumn() ?: 1000);
        $maxManual = !empty($manualesNumeros) ? max($manualesNumeros) : $valInicial;
        $valFinal = max($valInicial, $maxManual);

        if ($valFinal > $valInicial) {
            $stmtUpdNum = $this->pdo->prepare("UPDATE presupuestos_numerador SET ultimo_numero_manual = ? WHERE id = 1");
            $stmtUpdNum->execute([$valFinal]);
        }

        $statsNumerador = [
            'valor_inicial' => $valInicial,
            'max_manual_importado' => $maxManual,
            'valor_final' => $valFinal,
        ];

        return [
            'presupuestos' => $statsPresupuestos,
            'tipologias' => $statsTipologias,
            'componentes' => $statsComponentes,
            'cobros' => $statsCobros,
            'numerador' => $statsNumerador,
        ];
    }

    /**
     * Descubre la lista de presupuestos a migrar asegurando el caso especial 95288.
     *
     * @return array<int, array{numero: string, archivo_datos: string, archivo_importado: ?string, fuente_nota: string}>
     */
    private function descubrirPresupuestos(): array
    {
        $items = [];
        $files = glob($this->procesadosDir . '/presupuesto_*.json') ?: [];

        $activos = [];
        foreach ($files as $f) {
            $base = basename($f);
            if (str_contains($base, '_importado.json')) {
                continue;
            }
            if (preg_match('/^presupuesto_(.+)\.json$/', $base, $m)) {
                $activos[$m[1]] = $f;
            }
        }

        // Ordenar con prioridad numérica / código
        ksort($activos, SORT_NATURAL);

        foreach ($activos as $num => $path) {
            $importadoPath = $this->procesadosDir . "/presupuesto_{$num}_importado.json";
            $hasImportado = file_exists($importadoPath) ? $importadoPath : null;

            if ((string)$num === '95288') {
                // Caso especial 95288: Usar explícitamente el snapshot original e XLS original,
                // descartando el archivo activo presupuesto_95288.json contaminado con #173/Varios.
                $items[] = [
                    'numero' => '95288',
                    'archivo_datos' => $importadoPath,
                    'archivo_importado' => $importadoPath,
                    'fuente_nota' => 'Caso especial 95288: fuente autoritativa presupuesto_95288_importado.json (activo descartado por contaminación con #173)',
                ];
            } else {
                $items[] = [
                    'numero' => (string)$num,
                    'archivo_datos' => $path,
                    'archivo_importado' => $hasImportado,
                    'fuente_nota' => "Activo: " . basename($path),
                ];
            }
        }

        return $items;
    }

    /**
     * Resuelve y valida el path físico del archivo Excel original si existe.
     */
    private function resolverExcelPath(string $numero, ?string $explicitPath): ?string
    {
        if (!empty($explicitPath) && file_exists(dirname(__DIR__, 2) . '/' . $explicitPath)) {
            return $explicitPath;
        }

        // Caso especial 95288: XLS original explícito
        if ($numero === '95288') {
            $xlsPath = 'storage/originales/95288  UCES Hospital Vet- Amp 4 ETAPA.xls';
            if (file_exists(dirname(__DIR__, 2) . '/' . $xlsPath)) {
                return $xlsPath;
            }
        }

        // Búsqueda en storage/originales/ por prefijo de número
        $candidatos = glob($this->originalesDir . "/{$numero}*.xls") ?: [];
        if (!empty($candidatos)) {
            $relative = 'storage/originales/' . basename($candidatos[0]);
            return $relative;
        }

        return null;
    }

    /**
     * Resuelve y valida la existencia física del plano / croquis.
     */
    private function resolverImagenPath(?array $drawing): ?string
    {
        if (empty($drawing['archivo'])) {
            return null;
        }

        $archivo = (string)$drawing['archivo'];
        $fullPath = $this->procesadosDir . '/' . $archivo;

        if (file_exists($fullPath)) {
            return $archivo;
        }

        return null;
    }
}
