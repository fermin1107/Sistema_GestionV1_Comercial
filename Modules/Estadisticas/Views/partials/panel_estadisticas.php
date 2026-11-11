<?php

declare(strict_types=1);

/** @var array<string, mixed> $kpis */
/** @var array<string, mixed> $desglose */
/** @var array<int, array<string, mixed>> $evolucion */
/** @var string|null $baseUrl */

$baseUrl = $baseUrl ?? url('/estadisticas');

$periodoActual = $kpis['periodo']['clave'] ?? 'todo';
$periodoLabel = $kpis['periodo']['label'] ?? 'Historial Completo';

$pStats = $kpis['presupuestos'] ?? [];
$vStats = $kpis['ventas'] ?? [];
$fStats = $kpis['facturacion'] ?? [];
$cStats = $kpis['caja'] ?? [];
$pcStats = $kpis['pendiente_cobro'] ?? [];
$pfStats = $kpis['pendiente_facturar'] ?? [];

$formatMoney = static function (float $n): string {
    return '$ ' . number_format($n, 0, ',', '.');
};

$formatDecimal = static function (float $n): string {
    return '$ ' . number_format($n, 2, ',', '.');
};
?>

<div class="estadisticas-container" style="max-width: 1440px; margin: 0 auto; padding-bottom: 24px;">

    <!-- CABECERA DEL PANEL -->
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                <span style="font-size: 11px; font-weight: 700; color: var(--brand-primary, #d97706); text-transform: uppercase; letter-spacing: 0.8px;">Panel de Control Consolidado</span>
                <span style="color: var(--text-dim, #94a3b8);">&bull;</span>
                <span style="font-size: 12px; color: var(--text-muted, #64748b);">Solo Lectura &bull; Administrador</span>
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary, #0f172a); letter-spacing: -0.5px; margin: 0;">
                Estadísticas y Métricas del Sistema
            </h1>
            <p style="font-size: 13px; color: var(--text-muted, #64748b); margin: 4px 0 0 0;">
                Indicadores consolidados en tiempo real de Presupuestos, Ventas, Facturación y Caja.
            </p>
        </div>

        <!-- FILTROS POR PERÍODO -->
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; background: #ffffff; padding: 6px; border: 1px solid var(--border, #e2e8f0); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <?php
            $periodosNav = [
                'todo'         => 'Historial',
                'hoy'          => 'Hoy',
                '7dias'        => '7 días',
                'mes'          => 'Este Mes',
                'mes_anterior' => 'Mes Ant.',
                'anio'         => 'Este Año',
            ];
            foreach ($periodosNav as $key => $lbl):
                $isActive = ($periodoActual === $key);
            ?>
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>?periodo=<?= $key ?>" 
                   style="padding: 6px 12px; font-size: 12px; font-weight: <?= $isActive ? '700' : '600' ?>; border-radius: 6px; text-decoration: none; transition: all 0.15s ease; color: <?= $isActive ? '#ffffff' : 'var(--text-muted, #475569)' ?>; background: <?= $isActive ? 'var(--brand-primary, #d97706)' : 'transparent' ?>;">
                    <?= htmlspecialchars($lbl, ENT_QUOTES) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- BADGE DE PERÍODO ACTIVO -->
    <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.2); border-radius: 20px; padding: 4px 12px; margin-bottom: 20px; font-size: 12px; color: var(--brand-primary, #d97706); font-weight: 600;">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <span>Período seleccionado: <strong><?= htmlspecialchars($periodoLabel, ENT_QUOTES) ?></strong></span>
    </div>

    <!-- ======================================================== -->
    <!-- 1. SEIS TARJETAS KPI CONSOLIDADAS PRINCIPALES            -->
    <!-- ======================================================== -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 24px;">

        <!-- 1. Presupuestos -->
        <a href="<?= url('/presupuestos') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Presupuestos</span>
                    <span style="font-size: 20px; font-weight: 800; color: #2563eb; line-height: 1;"><?= (int)($pStats['cantidad'] ?? 0) ?></span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: var(--text-primary, #0f172a); margin-top: 3px;">
                    <?= $formatMoney((float)($pStats['monto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    <?= (int)($pStats['borradores_cantidad'] ?? 0) ?> borradores (<?= $formatMoney((float)($pStats['borradores_monto'] ?? 0.0)) ?>)
                </div>
            </div>
        </a>

        <!-- 2. Ventas (TPV) -->
        <a href="<?= url('/ventas/historial') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Ventas Mostrador</span>
                    <span style="font-size: 20px; font-weight: 800; color: #059669; line-height: 1;"><?= (int)($vStats['cantidad'] ?? 0) ?></span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: var(--text-primary, #0f172a); margin-top: 3px;">
                    <?= $formatMoney((float)($vStats['monto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    <?= (int)($vStats['anuladas_cantidad'] ?? 0) ?> tickets anulados
                </div>
            </div>
        </a>

        <!-- 3. Facturación -->
        <a href="<?= url('/facturacion') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #f5f3ff; color: #7c3aed; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Facturación</span>
                    <span style="font-size: 20px; font-weight: 800; color: #7c3aed; line-height: 1;"><?= (int)($fStats['cantidad'] ?? 0) ?></span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: var(--text-primary, #0f172a); margin-top: 3px;">
                    <?= $formatMoney((float)($fStats['monto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    Comprobantes emitidos
                </div>
            </div>
        </a>

        <!-- 4. Caja -->
        <a href="<?= url('/caja') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: rgba(217, 119, 6, 0.1); color: var(--brand-primary, #d97706); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Saldo Caja</span>
                    <span style="font-size: 20px; font-weight: 800; color: <?= (float)($cStats['saldo_neto'] ?? 0) >= 0 ? '#059669' : '#dc2626' ?>; line-height: 1;">
                        <?= (int)($cStats['movimientos_validos'] ?? 0) ?>
                    </span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: <?= (float)($cStats['saldo_neto'] ?? 0) >= 0 ? 'var(--text-primary, #0f172a)' : '#dc2626' ?>; margin-top: 3px;">
                    <?= $formatMoney((float)($cStats['saldo_neto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    Ingr: <?= $formatMoney((float)($cStats['ingresos'] ?? 0.0)) ?> | Egr: <?= $formatMoney((float)($cStats['egresos'] ?? 0.0)) ?>
                </div>
            </div>
        </a>

        <!-- 5. Pendiente de Cobro -->
        <a href="<?= url('/presupuestos?filtro=confirmados') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #fffbeb; color: #b45309; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Por Cobrar</span>
                    <span style="font-size: 20px; font-weight: 800; color: #b45309; line-height: 1;"><?= (int)($pcStats['cantidad'] ?? 0) ?></span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: #b45309; margin-top: 3px;">
                    <?= $formatMoney((float)($pcStats['monto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    Presupuestos confirmados con saldo
                </div>
            </div>
        </a>

        <!-- 6. Pendiente de Facturar -->
        <a href="<?= url('/facturacion') ?>" class="card estadisticas-kpi-card" style="padding: 12px 14px; min-height: 82px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0); display: flex; align-items: center; gap: 12px; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.04); text-decoration: none; color: inherit;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #fff1f2; color: #e11d48; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase;">Por Facturar</span>
                    <span style="font-size: 20px; font-weight: 800; color: #e11d48; line-height: 1;"><?= (int)($pfStats['cantidad'] ?? 0) ?></span>
                </div>
                <div style="font-size: 13px; font-weight: 700; color: #e11d48; margin-top: 3px;">
                    <?= $formatMoney((float)($pfStats['monto'] ?? 0.0)) ?>
                </div>
                <div style="font-size: 11px; color: var(--text-dim, #94a3b8); margin-top: 2px;">
                    Confirmados sin comprobante fiscal
                </div>
            </div>
        </a>

    </div>

    <!-- ======================================================== -->
    <!-- 2. GRÁFICOS VISUALES SENCILLOS (TENDENCIA Y DISTRIBUCIÓN) -->
    <!-- ======================================================== -->
    <div class="estadisticas-charts-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 24px;">

        <!-- GRÁFICO 1: EVOLUCIÓN MENSUAL (SVG BARRAS COMPONENTES) -->
        <div class="card" style="padding: 20px; border-radius: 12px; background: #ffffff; border: 1px solid var(--border, #e2e8f0); box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary, #0f172a); margin: 0;">Evolución de Ingresos y Operaciones</h3>
                    <span style="font-size: 12px; color: var(--text-muted, #64748b);">Últimos 6 meses (Presupuestos, Ventas Mostrador y Caja)</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px; font-size: 11px; font-weight: 600;">
                    <span style="display: flex; align-items: center; gap: 4px; color: #2563eb;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #2563eb; display: inline-block;"></span> Presupuestos</span>
                    <span style="display: flex; align-items: center; gap: 4px; color: #059669;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #059669; display: inline-block;"></span> Ventas</span>
                    <span style="display: flex; align-items: center; gap: 4px; color: var(--brand-primary, #d97706);"><span style="width: 10px; height: 10px; border-radius: 2px; background: var(--brand-primary, #d97706); display: inline-block;"></span> Caja</span>
                </div>
            </div>

            <!-- RENDERIZADOR SVG DE BARRAS -->
            <?php
            $maxMonto = 1.0;
            foreach ($evolucion as $mesItem) {
                $maxMonto = max($maxMonto, (float)$mesItem['presupuestos_monto'], (float)$mesItem['ventas_monto'], (float)$mesItem['caja_ingresos']);
            }
            ?>
            <div style="overflow-x: auto; padding-top: 10px;">
                <div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; min-width: 480px; height: 160px; border-bottom: 2px solid var(--border, #e2e8f0); padding-bottom: 8px;">
                    <?php foreach ($evolucion as $mesItem): 
                        $pVal = (float)$mesItem['presupuestos_monto'];
                        $vVal = (float)$mesItem['ventas_monto'];
                        $cVal = (float)$mesItem['caja_ingresos'];

                        $pHeight = round(($pVal / $maxMonto) * 130);
                        $vHeight = round(($vVal / $maxMonto) * 130);
                        $cHeight = round(($cVal / $maxMonto) * 130);
                    ?>
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px;">
                            <div style="display: flex; align-items: flex-end; gap: 4px; height: 140px;">
                                <!-- Barra Presupuestos -->
                                <div title="Presupuestos <?= $mesItem['mes_label'] ?>: <?= $formatMoney($pVal) ?>" 
                                     style="width: 14px; height: <?= max(4, $pHeight) ?>px; background: #2563eb; border-radius: 3px 3px 0 0; transition: height 0.3s ease;"></div>
                                <!-- Barra Ventas -->
                                <div title="Ventas <?= $mesItem['mes_label'] ?>: <?= $formatMoney($vVal) ?>" 
                                     style="width: 14px; height: <?= max(4, $vHeight) ?>px; background: #059669; border-radius: 3px 3px 0 0; transition: height 0.3s ease;"></div>
                                <!-- Barra Caja -->
                                <div title="Caja <?= $mesItem['mes_label'] ?>: <?= $formatMoney($cVal) ?>" 
                                     style="width: 14px; height: <?= max(4, $cHeight) ?>px; background: var(--brand-primary, #d97706); border-radius: 3px 3px 0 0; transition: height 0.3s ease;"></div>
                            </div>
                            <span style="font-size: 11px; font-weight: 700; color: var(--text-muted, #64748b);"><?= htmlspecialchars((string)$mesItem['mes_label'], ENT_QUOTES) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- GRÁFICO 2: DISTRIBUCIÓN DE MEDIOS DE PAGO EN VENTAS -->
        <div class="card" style="padding: 20px; border-radius: 12px; background: #ffffff; border: 1px solid var(--border, #e2e8f0); box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h3 style="font-size: 15px; font-weight: 700; color: var(--text-primary, #0f172a); margin: 0 0 4px 0;">Distribución de Cobros</h3>
                <span style="font-size: 12px; color: var(--text-muted, #64748b);">Participación por forma de pago</span>
            </div>

            <div style="margin: 16px 0; display: flex; flex-direction: column; gap: 12px;">
                <?php
                $ventasFP = $desglose['ventas_por_forma_pago'] ?? [];
                $totalMontoVentasFP = array_sum(array_column($ventasFP, 'monto')) ?: 1.0;
                $coloresFP = [
                    'efectivo'      => '#059669',
                    'transferencia' => '#2563eb',
                    'mercadopago'   => '#0284c7',
                    'debito'        => '#7c3aed',
                    'credito'       => '#d97706',
                    'cheque'        => '#e11d48',
                ];
                if (empty($ventasFP)):
                ?>
                    <div style="font-size: 12px; color: var(--text-dim, #94a3b8); text-align: center; padding: 20px 0;">Sin ventas en el período</div>
                <?php else: ?>
                    <?php foreach ($ventasFP as $fp): 
                        $porc = round(((float)$fp['monto'] / $totalMontoVentasFP) * 100, 1);
                        $formaKey = strtolower((string)$fp['forma_pago']);
                        $color = $coloresFP[$formaKey] ?? '#64748b';
                    ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 4px;">
                                <span style="text-transform: capitalize; color: var(--text-primary, #0f172a);"><?= htmlspecialchars((string)$fp['forma_pago'], ENT_QUOTES) ?> (<?= (int)$fp['cantidad'] ?>)</span>
                                <span style="color: <?= $color ?>;"><?= $porc ?>% &bull; <?= $formatMoney((float)$fp['monto']) ?></span>
                            </div>
                            <div style="height: 6px; width: 100%; background: #f1f5f9; border-radius: 3px; overflow: hidden;">
                                <div style="height: 100%; width: <?= $porc ?>%; background: <?= $color ?>; border-radius: 3px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="font-size: 11px; color: var(--text-dim, #94a3b8); text-align: right; border-top: 1px solid var(--border, #e2e8f0); padding-top: 8px;">
                Total recaudado en ventas: <strong><?= $formatMoney((float)$totalMontoVentasFP) ?></strong>
            </div>
        </div>

    </div>

    <!-- ======================================================== -->
    <!-- 3. DESGLOSE DETALLADO POR MÓDULOS DEL SISTEMA           -->
    <!-- ======================================================== -->
    <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
        <h2 style="font-size: 16px; font-weight: 800; color: var(--text-primary, #0f172a); letter-spacing: -0.3px; margin: 0; display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            Desglose Operativo por Módulo
        </h2>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">

        <!-- DESGLOSE 1: PRESUPUESTOS -->
        <div class="card" style="padding: 18px; border-radius: 12px; background: #ffffff; border: 1px solid var(--border, #e2e8f0); box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border, #e2e8f0); padding-bottom: 12px; margin-bottom: 14px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <span style="font-size: 14px; font-weight: 700; color: var(--text-primary, #0f172a);">Presupuestos</span>
                </div>
                <a href="<?= url('/presupuestos') ?>" style="font-size: 11px; font-weight: 700; color: var(--brand-primary, #d97706); text-decoration: none;">Ir al módulo &rarr;</a>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px; font-size: 12px;">
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Confirmados / Aprobados:</span>
                    <strong style="color: #059669;"><?= (int)($pStats['cantidad'] ?? 0) ?> (<?= $formatMoney((float)($pStats['monto'] ?? 0.0)) ?>)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Borradores en curso:</span>
                    <strong style="color: #475569;"><?= (int)($pStats['borradores_cantidad'] ?? 0) ?> (<?= $formatMoney((float)($pStats['borradores_monto'] ?? 0.0)) ?>)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Anulados / Desestimados:</span>
                    <strong style="color: #dc2626;"><?= (int)($pStats['anulados_cantidad'] ?? 0) ?> (<?= $formatMoney((float)($pStats['anulados_monto'] ?? 0.0)) ?>)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: rgba(217,119,6,0.06); border-radius: 6px; font-weight: 700;">
                    <span style="color: var(--text-primary, #0f172a);">Total General Proyectado:</span>
                    <strong style="color: var(--brand-primary, #d97706);"><?= $formatMoney((float)($pStats['total_general_monto'] ?? 0.0)) ?></strong>
                </div>
            </div>
        </div>

        <!-- DESGLOSE 2: CAJA Y TESORERÍA -->
        <div class="card" style="padding: 18px; border-radius: 12px; background: #ffffff; border: 1px solid var(--border, #e2e8f0); box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border, #e2e8f0); padding-bottom: 12px; margin-bottom: 14px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(217, 119, 6, 0.1); color: var(--brand-primary, #d97706); display: flex; align-items: center; justify-content: center;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span style="font-size: 14px; font-weight: 700; color: var(--text-primary, #0f172a);">Caja y Tesorería</span>
                </div>
                <a href="<?= url('/caja') ?>" style="font-size: 11px; font-weight: 700; color: var(--brand-primary, #d97706); text-decoration: none;">Ir al módulo &rarr;</a>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px; font-size: 12px;">
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Ingresos Válidos:</span>
                    <strong style="color: #059669;"><?= $formatMoney((float)($cStats['ingresos'] ?? 0.0)) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Egresos Válidos:</span>
                    <strong style="color: #dc2626;"><?= $formatMoney((float)($cStats['egresos'] ?? 0.0)) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Movimientos Reversados:</span>
                    <strong style="color: #64748b;"><?= (int)($cStats['movimientos_reversados'] ?? 0) ?> (sin impacto)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: rgba(217,119,6,0.06); border-radius: 6px; font-weight: 700;">
                    <span style="color: var(--text-primary, #0f172a);">Saldo Neto Consolidado:</span>
                    <strong style="color: <?= (float)($cStats['saldo_neto'] ?? 0) >= 0 ? '#059669' : '#dc2626' ?>;"><?= $formatMoney((float)($cStats['saldo_neto'] ?? 0.0)) ?></strong>
                </div>
            </div>
        </div>

        <!-- DESGLOSE 3: FACTURACIÓN FISCAL -->
        <div class="card" style="padding: 18px; border-radius: 12px; background: #ffffff; border: 1px solid var(--border, #e2e8f0); box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border, #e2e8f0); padding-bottom: 12px; margin-bottom: 14px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: #f5f3ff; color: #7c3aed; display: flex; align-items: center; justify-content: center;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                    </div>
                    <span style="font-size: 14px; font-weight: 700; color: var(--text-primary, #0f172a);">Facturación</span>
                </div>
                <a href="<?= url('/facturacion') ?>" style="font-size: 11px; font-weight: 700; color: var(--brand-primary, #d97706); text-decoration: none;">Ir al módulo &rarr;</a>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px; font-size: 12px;">
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Comprobantes Emitidos:</span>
                    <strong style="color: #059669;"><?= (int)($fStats['cantidad'] ?? 0) ?> (<?= $formatMoney((float)($fStats['monto'] ?? 0.0)) ?>)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Presupuestos por Facturar:</span>
                    <strong style="color: #e11d48;"><?= (int)($pfStats['cantidad'] ?? 0) ?> (<?= $formatMoney((float)($pfStats['monto'] ?? 0.0)) ?>)</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: #f8fafc; border-radius: 6px;">
                    <span style="color: var(--text-muted, #64748b);">Comprobantes Anulados:</span>
                    <strong style="color: #64748b;"><?= (int)($fStats['anulado_cantidad'] ?? 0) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; background: rgba(124,58,237,0.06); border-radius: 6px; font-weight: 700;">
                    <span style="color: var(--text-primary, #0f172a);">Total Facturado:</span>
                    <strong style="color: #7c3aed;"><?= $formatMoney((float)($fStats['monto'] ?? 0.0)) ?></strong>
                </div>
            </div>
        </div>

    </div>

</div>
