<?php
declare(strict_types=1);

use App\Core\Auth\Auth;
use App\Modules\Caja\Domain\CajaMovimiento;

/** @var ?\App\Modules\Caja\Domain\Caja $caja */
/** @var ?\App\Modules\Caja\Domain\CajaSesion $sesion */
/** @var bool $estaAbierta */
/** @var float $saldoInicial */
/** @var float $ingresosEfectivo */
/** @var float $egresosEfectivo */
/** @var float $efectivoTeorico */
/** @var array<string, float> $otrosMedios */
/** @var float $totalOtrosMedios */
/** @var array<int, \App\Modules\Caja\Domain\CajaMovimiento> $movimientos */
/** @var array<int, \App\Modules\Caja\Domain\CajaCategoria> $categoriasIngreso */
/** @var array<int, \App\Modules\Caja\Domain\CajaCategoria> $categoriasEgreso */
/** @var array<string, string> $mediosPago */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $usuarioActual */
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
        <span class="current">Caja &bull; Control Diario</span>
    </div>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($flashSuccess)): ?>
        <div style="background:rgba(16, 185, 129, 0.1); border:1px solid rgba(16, 185, 129, 0.3); color:#047857; padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:13.5px; font-weight:600;">
            <svg style="width:18px; height:18px; flex-shrink:0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div style="background:rgba(239, 68, 68, 0.1); border:1px solid rgba(239, 68, 68, 0.3); color:#b91c1c; padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:13.5px; font-weight:600;">
            <svg style="width:18px; height:18px; flex-shrink:0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span><?= htmlspecialchars($flashError, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <!-- SUBNAV TABS -->
    <div class="caja-subnav-tabs">
        <a href="<?= url('/caja') ?>" class="caja-tab-item active">Control Diario</a>
        <a href="<?= url('/caja/movimientos') ?>" class="caja-tab-item"><?= Auth::isAdmin() ? 'Movimientos' : 'Movimientos de Hoy' ?></a>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= url('/caja/cierres') ?>" class="caja-tab-item">Cierres</a>
        <?php endif; ?>
    </div>

    <?php if (!$estaAbierta): ?>
        <!-- ESTADO CAJA CERRADA (HERO BANNER) -->
        <div class="caja-closed-hero">
            <div class="caja-closed-icon">
                <svg style="width:32px; height:32px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h2>La Caja se encuentra CERRADA</h2>
            <p>
                No hay una sesión operativa de caja abierta para <strong><?= htmlspecialchars($caja?->nombre ?? 'Caja Principal', ENT_QUOTES) ?></strong>.<br>
                Declare el saldo inicial en efectivo físico para iniciar la jornada y habilitar el registro de movimientos y cobros en el TPV.
            </p>
            <?php if (Auth::can('caja.abrir')): ?>
                <button type="button" onclick="abrirModal('modal_apertura')" class="btn btn-primary" style="padding:12px 28px; font-size:15px; font-weight:700; box-shadow:0 4px 12px rgba(217, 119, 6, 0.35);">
                    <svg style="width:18px; height:18px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>ABRIR CAJA</span>
                </button>
            <?php else: ?>
                <span style="display:inline-block; padding:8px 14px; background:#f1f5f9; color:#64748b; border-radius:6px; font-size:13px; font-weight:600;">
                    No tiene permisos para abrir caja. Solicítelo a un administrador.
                </span>
            <?php endif; ?>
        </div>

        <?php require __DIR__ . '/partials/modal_apertura.php'; ?>

    <?php else: ?>
        <!-- HEADER DE CAJA ABIERTA -->
        <div class="caja-header-row">
            <div>
                <div class="caja-header-title">
                    <span><?= htmlspecialchars($caja->nombre, ENT_QUOTES) ?></span>
                    <span class="badge-caja-abierta">Abierta</span>
                </div>
                <p class="caja-header-sub">
                    Sesión #<?= $sesion->id ?> &bull; Responsable: <strong><?= htmlspecialchars($sesion->usuarioApertura, ENT_QUOTES) ?></strong> &bull; Abierta hoy <?= date('d/m/Y H:i', strtotime($sesion->fechaApertura)) ?> hs
                </p>
            </div>

            <div class="caja-actions-bar">
                <?php if (Auth::can('caja.movimientos.crear')): ?>
                    <button type="button" onclick="prepararMovimiento('INGRESO')" class="btn btn-primary" style="background:#059669; border-color:#047857; font-weight:700;">
                        <svg style="width:16px; height:16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>+ INGRESO</span>
                    </button>
                    <button type="button" onclick="prepararMovimiento('EGRESO')" class="btn btn-secondary" style="color:#dc2626; border-color:#fca5a5; background:#fff1f2; font-weight:700;">
                        <svg style="width:16px; height:16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                        <span>- EGRESO</span>
                    </button>
                <?php endif; ?>

                <?php if (Auth::can('caja.cerrar')): ?>
                    <button type="button" onclick="prepararCierreModal()" class="btn btn-secondary" style="background:#0f172a; border-color:#0f172a; color:#ffffff; font-weight:700;">
                        <svg style="width:16px; height:16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>CERRAR CAJA</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- KPI CARDS RESUMEN SUPERIOR -->
        <div class="caja-kpis-grid">
            <div class="caja-kpi-card">
                <div class="caja-kpi-label">Saldo Inicial</div>
                <div class="caja-kpi-value"><span class="monto-nowrap">$&nbsp;<?= number_format($saldoInicial, 2, ',', '.') ?></span></div>
            </div>

            <div class="caja-kpi-card caja-kpi-ingreso">
                <div class="caja-kpi-label">Ingresos Efectivo</div>
                <div class="caja-kpi-value"><span class="monto-nowrap">+&nbsp;$&nbsp;<?= number_format($ingresosEfectivo, 2, ',', '.') ?></span></div>
            </div>

            <div class="caja-kpi-card caja-kpi-egreso">
                <div class="caja-kpi-label">Egresos Efectivo</div>
                <div class="caja-kpi-value"><span class="monto-nowrap">-&nbsp;$&nbsp;<?= number_format($egresosEfectivo, 2, ',', '.') ?></span></div>
            </div>

            <div class="caja-kpi-card caja-kpi-hero">
                <div class="caja-kpi-label">Efectivo Teórico (Físico)</div>
                <div class="caja-kpi-value"><span class="monto-nowrap">$&nbsp;<?= number_format($efectivoTeorico, 2, ',', '.') ?></span></div>
            </div>
        </div>

        <!-- RESUMEN DE OTROS MEDIOS DE PAGO -->
        <div class="caja-otros-medios-bar">
            <div class="caja-otros-title">
                <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <span>Otros Medios (No Efectivo):</span>
            </div>
            <div class="caja-otros-pills">
                <div class="caja-medio-pill">
                    <span class="name">Transferencia:</span>
                    <span class="val monto-nowrap">$&nbsp;<?= number_format($otrosMedios['transferencia'] ?? 0.0, 2, ',', '.') ?></span>
                </div>
                <div class="caja-medio-pill">
                    <span class="name">Mercado Pago:</span>
                    <span class="val monto-nowrap">$&nbsp;<?= number_format($otrosMedios['mercadopago'] ?? 0.0, 2, ',', '.') ?></span>
                </div>
                <div class="caja-medio-pill">
                    <span class="name">Débito:</span>
                    <span class="val monto-nowrap">$&nbsp;<?= number_format($otrosMedios['debito'] ?? 0.0, 2, ',', '.') ?></span>
                </div>
                <div class="caja-medio-pill">
                    <span class="name">Crédito:</span>
                    <span class="val monto-nowrap">$&nbsp;<?= number_format($otrosMedios['credito'] ?? 0.0, 2, ',', '.') ?></span>
                </div>
                <div class="caja-medio-pill">
                    <span class="name">Cheques:</span>
                    <span class="val monto-nowrap">$&nbsp;<?= number_format($otrosMedios['cheque'] ?? 0.0, 2, ',', '.') ?></span>
                </div>
                <div class="caja-medio-pill" style="background:#f1f5f9; border-color:#94a3b8;">
                    <span class="name" style="color:#0f172a; font-weight:700;">Total Bancarizado:</span>
                    <span class="val monto-nowrap" style="color:#0284c7; font-weight:800;">$&nbsp;<?= number_format($totalOtrosMedios, 2, ',', '.') ?></span>
                </div>
            </div>
        </div>

        <!-- GRILLA DE CONTROL DIARIO -->
        <div class="caja-table-card">
            <div class="caja-table-header-box">
                <h3 class="caja-table-title">
                    <svg style="width:16px; height:16px; color:#d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span>Planilla de Control Diario</span>
                </h3>
                <span class="caja-table-count"><?= count($movimientos) + 1 ?> registros en la jornada</span>
            </div>

            <div class="caja-planilla-wrapper" style="overflow-x:auto;">
                <table class="caja-table">
                    <thead>
                        <tr>
                            <th class="col-hora" style="width:65px;">Hora</th>
                            <th class="col-entrada" style="width:115px; text-align:right;">Entrada</th>
                            <th class="col-egreso" style="width:115px; text-align:right;">Egreso</th>
                            <th class="col-detalle">Detalle</th>
                            <th class="col-medio" style="width:110px;">Medio</th>
                            <th class="col-origen" style="width:90px;">Origen</th>
                            <th class="col-usuario" style="width:100px;">Usuario</th>
                            <th style="width:80px; text-align:center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- MOVIMIENTOS REALES DEL DÍA (ORDENADOS MÁS RECIENTES PRIMERO) -->
                        <?php if (empty($movimientos)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:24px 16px; color:#94a3b8; font-size:13px;">
                                    No se registraron movimientos posteriores al saldo inicial en esta sesión de caja.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimientos as $m): ?>
                                <?php
                                $esIngreso = $m->esIngreso();
                                $esReversado = $m->esReversado();
                                $claseFila = $esReversado ? 'row-reversado' : '';
                                ?>
                                <tr class="<?= $claseFila ?>">
                                    <td class="col-hora"><?= date('H:i', strtotime($m->fechaHora)) ?></td>
                                    
                                    <!-- ENTRADA -->
                                    <td class="col-entrada" style="text-align:right;">
                                        <?= $esIngreso ? '<span class="monto-nowrap">$&nbsp;' . number_format($m->importe, 2, ',', '.') . '</span>' : '<span style="color:#cbd5e1;">—</span>' ?>
                                    </td>

                                    <!-- EGRESO -->
                                    <td class="col-egreso" style="text-align:right;">
                                        <?= !$esIngreso ? '<span class="monto-nowrap">$&nbsp;' . number_format($m->importe, 2, ',', '.') . '</span>' : '<span style="color:#cbd5e1;">—</span>' ?>
                                    </td>

                                    <!-- DETALLE (AMPLIO Y CENTRAL) -->
                                    <td class="col-detalle">
                                        <div class="detalle-titulo">
                                            <?= htmlspecialchars($m->getDetalleTitulo(), ENT_QUOTES) ?>
                                        </div>
                                        <?php if ($m->getDetalleSubtitulo() !== null): ?>
                                            <div class="detalle-subtitulo">
                                                <?= htmlspecialchars($m->getDetalleSubtitulo(), ENT_QUOTES) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($m->categoriaNombre)): ?>
                                            <span style="display:inline-block; font-size:11px; background:#f1f5f9; color:#475569; padding:1px 6px; border-radius:4px; margin-top:3px;">
                                                <?= htmlspecialchars($m->categoriaNombre, ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($esReversado): ?>
                                            <span style="display:inline-block; font-size:10.5px; background:#fee2e2; color:#b91c1c; font-weight:700; padding:1px 6px; border-radius:4px; margin-left:4px;">REVERSADO</span>
                                        <?php endif; ?>
                                        <?php if ($m->movimientoReversadoId !== null): ?>
                                            <span style="display:inline-block; font-size:10.5px; background:#fef3c7; color:#92400e; font-weight:700; padding:1px 6px; border-radius:4px; margin-left:4px;">REVERSO</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- MEDIO DE PAGO -->
                                    <td class="col-medio">
                                        <?php
                                        $claseMedio = match($m->medioPago) {
                                            'efectivo'      => 'badge-medio-efectivo',
                                            'transferencia' => 'badge-medio-transferencia',
                                            default         => '',
                                        };
                                        ?>
                                        <span class="badge-medio <?= $claseMedio ?>">
                                            <?= htmlspecialchars($m->getMedioPagoEtiqueta(), ENT_QUOTES) ?>
                                        </span>
                                    </td>

                                    <!-- ORIGEN -->
                                    <td class="col-origen">
                                        <span style="font-size:11.5px; font-weight:600; text-transform:capitalize;">
                                            <?= htmlspecialchars($m->origenTipo, ENT_QUOTES) ?>
                                        </span>
                                    </td>

                                    <!-- USUARIO -->
                                    <td class="col-usuario"><?= htmlspecialchars($m->usuario, ENT_QUOTES) ?></td>

                                    <!-- ACCIONES -->
                                    <td style="text-align:center;">
                                        <?php if (Auth::can('caja.movimientos.reversar') && !$esReversado && $m->movimientoReversadoId === null && $m->origenTipo !== 'empleado_adelanto'): ?>
                                            <?php $detalleEscapado = htmlspecialchars(addslashes(str_replace(["\r", "\n"], ' - ', $m->detalle)), ENT_QUOTES); ?>
                                            <button type="button" 
                                                onclick="prepararReverso(<?= $m->id ?>, '<?= $detalleEscapado ?>', '$ <?= number_format($m->importe, 2, ',', '.') ?>')"
                                                class="btn btn-secondary" 
                                                style="padding:4px 8px; font-size:11px; border-color:#cbd5e1; color:#64748b;"
                                                title="Reversar este movimiento">
                                                Reversar
                                            </button>
                                        <?php else: ?>
                                            <span style="color:#cbd5e1;" <?= $m->origenTipo === 'empleado_adelanto' ? 'title="Gestionado desde legajo de Empleados"' : '' ?>>—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- FILA BASE: SALDO INICIAL SINTÉTICO (APERTURA DE JORNADA) -->
                        <tr class="row-saldo-inicial">
                            <td class="col-hora"><?= date('H:i', strtotime($sesion->fechaApertura)) ?></td>
                            <td class="col-entrada" style="text-align:right;"><span class="monto-nowrap">$&nbsp;<?= number_format($saldoInicial, 2, ',', '.') ?></span></td>
                            <td class="col-egreso" style="text-align:right; color:#94a3b8;">—</td>
                            <td class="col-detalle">
                                <span style="display:inline-flex; align-items:center; gap:6px;">
                                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#d97706;"></span>
                                    <strong class="detalle-titulo">Saldo inicial</strong>
                                </span>
                                <?php if (!empty($sesion->observacionesApertura)): ?>
                                    <div class="detalle-subtitulo"><?= htmlspecialchars($sesion->observacionesApertura, ENT_QUOTES) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="col-medio">
                                <span class="badge-medio badge-medio-efectivo">Efectivo</span>
                            </td>
                            <td class="col-origen">
                                <span style="font-size:11px; font-weight:700; color:#b45309; background:#fef3c7; padding:2px 6px; border-radius:4px;">Apertura</span>
                            </td>
                            <td class="col-usuario"><?= htmlspecialchars($sesion->usuarioApertura, ENT_QUOTES) ?></td>
                            <td style="text-align:center; color:#cbd5e1;">—</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODALES DE OPERACIÓN -->
        <?php require __DIR__ . '/partials/modal_movimiento.php'; ?>
        <?php require __DIR__ . '/partials/modal_cierre.php'; ?>
        <?php require __DIR__ . '/partials/modal_reverso.php'; ?>

    <?php endif; ?>
</div>
