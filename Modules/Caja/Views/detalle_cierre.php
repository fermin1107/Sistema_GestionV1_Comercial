<?php
declare(strict_types=1);

/** @var \App\Modules\Caja\Domain\CajaSesion $sesion */
/** @var ?\App\Modules\Caja\Domain\Caja $caja */
/** @var array<int, \App\Modules\Caja\Domain\CajaMovimiento> $movimientos */
/** @var array<string, mixed> $totales */
?>

<div class="caja-container">
    <!-- BREADCRUMB -->
    <div class="caja-breadcrumb">
        <a href="<?= url('/') ?>">
            <svg style="width:14px; height:14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Inicio</span>
        </a>
        <span class="separator">/</span>
        <span>Finanzas</span>
        <span class="separator">/</span>
        <a href="<?= url('/caja') ?>">Caja</a>
        <span class="separator">/</span>
        <a href="<?= url('/caja/cierres') ?>">Cierres</a>
        <span class="separator">/</span>
        <span class="current">Sesión #<?= $sesion->id ?></span>
    </div>

    <!-- HEADER DE AUDITORÍA -->
    <div class="caja-header-row">
        <div>
            <div class="caja-header-title">
                <span>Auditoría de Cierre &bull; Sesión #<?= $sesion->id ?></span>
                <?php if ($sesion->estaCerrada()): ?>
                    <span class="badge-caja-cerrada">Cerrada &bull; Inmutable</span>
                <?php else: ?>
                    <span class="badge-caja-abierta">Abierta en curso</span>
                <?php endif; ?>
            </div>
            <p class="caja-header-sub">
                <?= htmlspecialchars($caja?->nombre ?? 'Caja Principal', ENT_QUOTES) ?> &bull; 
                Abierta: <strong><?= date('d/m/Y H:i', strtotime($sesion->fechaApertura)) ?> hs</strong> por <strong><?= htmlspecialchars($sesion->usuarioApertura, ENT_QUOTES) ?></strong>
                <?php if ($sesion->fechaCierre): ?>
                    &bull; Cerrada: <strong><?= date('d/m/Y H:i', strtotime($sesion->fechaCierre)) ?> hs</strong> por <strong><?= htmlspecialchars((string)$sesion->usuarioCierre, ENT_QUOTES) ?></strong>
                <?php endif; ?>
            </p>
        </div>
        <div>
            <a href="<?= url('/caja/cierres') ?>" class="btn btn-secondary">
                <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Volver a Cierres</span>
            </a>
        </div>
    </div>

    <!-- TARJETAS DE ARQUEO -->
    <div class="caja-kpis-grid" style="grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));">
        <div class="caja-kpi-card">
            <div class="caja-kpi-label">Saldo Inicial</div>
            <div class="caja-kpi-value"><span class="monto-nowrap">$&nbsp;<?= number_format($sesion->saldoInicial, 2, ',', '.') ?></span></div>
        </div>

        <div class="caja-kpi-card caja-kpi-ingreso">
            <div class="caja-kpi-label">Ingresos Efectivo</div>
            <div class="caja-kpi-value"><span class="monto-nowrap">+&nbsp;$&nbsp;<?= number_format($sesion->totalIngresosEfectivo, 2, ',', '.') ?></span></div>
        </div>

        <div class="caja-kpi-card caja-kpi-egreso">
            <div class="caja-kpi-label">Egresos Efectivo</div>
            <div class="caja-kpi-value"><span class="monto-nowrap">-&nbsp;$&nbsp;<?= number_format($sesion->totalEgresosEfectivo, 2, ',', '.') ?></span></div>
        </div>

        <div class="caja-kpi-card" style="background:#f8fafc; border-color:#cbd5e1;">
            <div class="caja-kpi-label" style="color:#0f172a;">Efectivo Teórico</div>
            <div class="caja-kpi-value" style="color:#0284c7;">
                <span class="monto-nowrap">$&nbsp;<?= number_format($sesion->efectivoTeorico ?? 0.0, 2, ',', '.') ?></span>
            </div>
        </div>

        <div class="caja-kpi-card" style="background:#f8fafc; border-color:#cbd5e1;">
            <div class="caja-kpi-label" style="color:#0f172a;">Efectivo Contado</div>
            <div class="caja-kpi-value">
                <span class="monto-nowrap">$&nbsp;<?= number_format($sesion->efectivoContado ?? 0.0, 2, ',', '.') ?></span>
            </div>
        </div>

        <?php
        $dif = $sesion->diferencia ?? 0.0;
        $colorDif = abs($dif) < 0.009 ? '#059669' : ($dif > 0 ? '#0284c7' : '#dc2626');
        ?>
        <div class="caja-kpi-card" style="border-left:4px solid <?= $colorDif ?>;">
            <div class="caja-kpi-label" style="color:#0f172a;">Diferencia de Arqueo</div>
            <div class="caja-kpi-value" style="color:<?= $colorDif ?>;">
                <?php if (abs($dif) < 0.009): ?>
                    <span class="monto-nowrap">$&nbsp;0,00</span> <span style="font-size:12px; font-weight:600; color:#059669;">(Exacto)</span>
                <?php elseif ($dif > 0): ?>
                    <span class="monto-nowrap">+&nbsp;$&nbsp;<?= number_format($dif, 2, ',', '.') ?></span> <span style="font-size:12px; font-weight:600; color:#0284c7;">(Sobrante)</span>
                <?php else: ?>
                    <span class="monto-nowrap">-&nbsp;$&nbsp;<?= number_format(abs($dif), 2, ',', '.') ?></span> <span style="font-size:12px; font-weight:600; color:#dc2626;">(Faltante)</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- OTROS MEDIOS BANCARIZADOS -->
    <div class="caja-otros-medios-bar">
        <div class="caja-otros-title">Otros medios registrados en el turno:</div>
        <div class="caja-otros-pills">
            <?php foreach (($totales['por_medio'] ?? []) as $mCod => $mTot): ?>
                <?php if ($mCod !== 'efectivo' && $mTot > 0): ?>
                    <div class="caja-medio-pill">
                        <span class="name"><?= htmlspecialchars(ucfirst($mCod), ENT_QUOTES) ?>:</span>
                        <span class="val">$ <?= number_format($mTot, 2, ',', '.') ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="caja-medio-pill" style="background:#f1f5f9; border-color:#94a3b8;">
                <span class="name" style="font-weight:700;">Total No Efectivo:</span>
                <span class="val" style="color:#0284c7; font-weight:800;">$ <?= number_format($sesion->totalOtrosMedios, 2, ',', '.') ?></span>
            </div>
        </div>
    </div>

    <!-- OBSERVACIONES -->
    <?php if (!empty($sesion->observacionesApertura) || !empty($sesion->observacionesCierre)): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-bottom:24px;">
            <?php if (!empty($sesion->observacionesApertura)): ?>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 18px;">
                    <strong style="display:block; font-size:12px; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Observaciones de Apertura</strong>
                    <p style="font-size:13.5px; color:#334155; margin:0;"><?= nl2br(htmlspecialchars($sesion->observacionesApertura, ENT_QUOTES)) ?></p>
                </div>
            <?php endif; ?>
            <?php if (!empty($sesion->observacionesCierre)): ?>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 18px;">
                    <strong style="display:block; font-size:12px; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Observaciones de Cierre</strong>
                    <p style="font-size:13.5px; color:#334155; margin:0;"><?= nl2br(htmlspecialchars($sesion->observacionesCierre, ENT_QUOTES)) ?></p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- GRILLA COMPLETA DE MOVIMIENTOS HISTÓRICOS (SOLO LECTURA) -->
    <div class="caja-table-card">
        <div class="caja-table-header-box">
            <h3 class="caja-table-title">Asientos Registrados en la Sesión #<?= $sesion->id ?></h3>
            <span class="caja-table-count"><?= count($movimientos) + 1 ?> movimientos (solo lectura)</span>
        </div>

        <div class="caja-movimientos-wrapper">
            <table class="caja-table">
                <thead>
                    <tr>
                        <th class="col-hora" style="width:70px;">Hora</th>
                        <th class="col-entrada" style="width:130px; text-align:right;">Entrada</th>
                        <th class="col-egreso" style="width:130px; text-align:right;">Egreso</th>
                        <th class="col-detalle">Detalle</th>
                        <th class="col-medio" style="width:130px;">Medio</th>
                        <th class="col-origen" style="width:110px;">Origen</th>
                        <th class="col-usuario" style="width:110px;">Usuario</th>
                        <th class="col-estado" style="width:90px; text-align:center;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                        <?php $esIngreso = $m->esIngreso(); ?>
                        <tr class="<?= $m->esReversado() ? 'row-reversado' : '' ?>">
                            <td class="col-hora"><?= date('H:i', strtotime($m->fechaHora)) ?></td>
                            <td class="col-entrada" style="text-align:right;">
                                <?= $esIngreso ? '<span class="monto-nowrap">$&nbsp;' . number_format($m->importe, 2, ',', '.') . '</span>' : '<span style="color:#cbd5e1;">—</span>' ?>
                            </td>
                            <td class="col-egreso" style="text-align:right;">
                                <?= !$esIngreso ? '<span class="monto-nowrap">$&nbsp;' . number_format($m->importe, 2, ',', '.') . '</span>' : '<span style="color:#cbd5e1;">—</span>' ?>
                            </td>
                            <td class="col-detalle">
                                <div class="detalle-titulo"><?= htmlspecialchars($m->getDetalleTitulo(), ENT_QUOTES) ?></div>
                                <?php if ($m->getDetalleSubtitulo() !== null): ?>
                                    <div class="detalle-subtitulo"><?= htmlspecialchars($m->getDetalleSubtitulo(), ENT_QUOTES) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($m->categoriaNombre)): ?>
                                    <span style="display:inline-block; font-size:11px; background:#f1f5f9; color:#475569; padding:1px 6px; border-radius:4px; margin-top:2px;">
                                        <?= htmlspecialchars($m->categoriaNombre, ENT_QUOTES) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="col-medio"><span class="badge-medio"><?= htmlspecialchars($m->getMedioPagoEtiqueta(), ENT_QUOTES) ?></span></td>
                            <td class="col-origen"><?= htmlspecialchars($m->origenTipo, ENT_QUOTES) ?></td>
                            <td class="col-usuario"><?= htmlspecialchars($m->usuario, ENT_QUOTES) ?></td>
                            <td style="text-align:center;">
                                <?php if ($m->esReversado()): ?>
                                    <span style="font-size:10.5px; font-weight:700; color:#dc2626; background:#fee2e2; padding:2px 6px; border-radius:4px;">REVERSADO</span>
                                <?php else: ?>
                                    <span style="font-size:10.5px; font-weight:700; color:#059669; background:#ecfdf5; padding:2px 6px; border-radius:4px;">VÁLIDO</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- SALDO INICIAL (BASE DE APERTURA) -->
                    <tr class="row-saldo-inicial">
                        <td class="col-hora"><?= date('H:i', strtotime($sesion->fechaApertura)) ?></td>
                        <td class="col-entrada" style="text-align:right;"><span class="monto-nowrap">$&nbsp;<?= number_format($sesion->saldoInicial, 2, ',', '.') ?></span></td>
                        <td class="col-egreso" style="text-align:right; color:#94a3b8;">—</td>
                        <td class="col-detalle">
                            <strong class="detalle-titulo">Saldo inicial declarado</strong>
                        </td>
                        <td class="col-medio"><span class="badge-medio badge-medio-efectivo">Efectivo</span></td>
                        <td><span style="font-size:11px; font-weight:700; color:#b45309; background:#fef3c7; padding:2px 6px; border-radius:4px;">Apertura</span></td>
                        <td><?= htmlspecialchars($sesion->usuarioApertura, ENT_QUOTES) ?></td>
                        <td style="text-align:center;"><span style="font-size:10.5px; font-weight:700; color:#059669; background:#ecfdf5; padding:2px 6px; border-radius:4px;">VÁLIDO</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
