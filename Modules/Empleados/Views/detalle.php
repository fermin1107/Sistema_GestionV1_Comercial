<?php
declare(strict_types=1);

use App\Core\Security\Csrf;

/** @var \App\Modules\Empleados\Domain\Empleado $empleado */
/** @var array{adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int} $metricas */
/** @var float $saldo */
/** @var array<int, \App\Modules\Empleados\Domain\EmpleadoMovimiento> $movimientos */
/** @var string $mesActual */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */

$adelantos = (float)$metricas['adelantos_mes'];
$tardanzas = (int)$metricas['tardanzas_mes'];
$minutosTardanza = (int)$metricas['minutos_tardanzas_mes'];
$canVerAdelantos = \App\Core\Auth\Auth::isAdmin() || \App\Core\Auth\Auth::role() === 'ventas' || \App\Core\Auth\Auth::username() === 'ventas';
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/empleados') ?>">Empleados</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($empleado->nombre, ENT_QUOTES) ?></span>
</div>

<!-- MENSAJES FLASH -->
<?php if (!empty($flashSuccess)): ?>
    <div class="empleados-alert-success">
        <svg style="width: 18px; height: 18px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="empleados-alert-error">
        <svg style="width: 18px; height: 18px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        <span><?= htmlspecialchars($flashError, ENT_QUOTES) ?></span>
    </div>
<?php endif; ?>

<!-- FICHA DEL EMPLEADO: ENCABEZADO -->
<div class="empleado-profile-card">
    <div class="empleado-profile-main">
        <div class="empleado-avatar">
            <?= mb_strtoupper(mb_substr($empleado->nombre, 0, 1)) ?>
        </div>
        <div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <h1 style="font-size:24px; font-weight:800; color:#0f172a; margin:0; letter-spacing:-0.3px;">
                    <?= htmlspecialchars($empleado->nombre, ENT_QUOTES) ?>
                </h1>
                <span class="badge-puesto" style="font-size:12.5px; padding:3px 10px;"><?= htmlspecialchars($empleado->puesto, ENT_QUOTES) ?></span>
                <?php if ($empleado->activo): ?>
                    <span class="badge-estado badge-activo" style="font-size:12px;">Activo</span>
                <?php else: ?>
                    <span class="badge-estado badge-inactivo" style="font-size:12px;">Inactivo</span>
                <?php endif; ?>
            </div>
            <div style="display:flex; align-items:center; gap:16px; margin-top:6px; font-size:12.5px; color:#64748b; flex-wrap:wrap;">
                <?php if (!empty($empleado->telefono)): ?>
                    <span><strong>Tel:</strong> <?= htmlspecialchars($empleado->telefono, ENT_QUOTES) ?></span>
                <?php endif; ?>
                <?php if (!empty($empleado->fechaIngreso)): ?>
                    <span><strong>Ingreso:</strong> <?= date('d/m/Y', strtotime($empleado->fechaIngreso)) ?></span>
                <?php endif; ?>
                <?php if (!empty($empleado->direccion)): ?>
                    <span><strong>Dirección:</strong> <?= htmlspecialchars($empleado->direccion, ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>
            <?php if (!empty($empleado->observaciones)): ?>
                <div style="margin-top:10px; font-size:12.5px; color:#475569; background:#f8fafc; border-left:3px solid #cbd5e1; padding:6px 12px; border-radius:4px; line-height:1.4;">
                    <strong style="color:#334155;">Observaciones:</strong> <?= nl2br(htmlspecialchars($empleado->observaciones, ENT_QUOTES)) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- BOTONES DE ACCIÓN DE LA FICHA -->
    <div class="empleado-profile-actions">
        <?php if (\App\Core\Auth\Auth::can('empleados.movimientos')): ?>
        <button type="button" class="btn btn-primary" onclick="abrirModalAdelanto(<?= $empleado->id ?>, '<?= htmlspecialchars(addslashes($empleado->nombre), ENT_QUOTES) ?>')" style="background:#d97706; border-color:#d97706; font-weight:700;">
            <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>+ Adelanto</span>
        </button>

        <button type="button" class="btn btn-primary" onclick="abrirModalTardanza(<?= $empleado->id ?>, '<?= htmlspecialchars(addslashes($empleado->nombre), ENT_QUOTES) ?>')" style="background:#2563eb; border-color:#2563eb; font-weight:700;">
            <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>+ Llegada tarde</span>
        </button>
        <?php endif; ?>

        <?php if (\App\Core\Auth\Auth::can('empleados.editar')): ?>
        <?php
        $empPayload = $empleado->toArray();
        if (!\App\Core\Auth\Auth::isAdmin()) {
            $empPayload['sueldo_referencia'] = 0;
        }
        ?>
        <button type="button" class="btn btn-secondary" onclick="abrirModalEditarEmpleado(<?= htmlspecialchars(json_encode($empPayload), ENT_QUOTES) ?>)" title="Editar datos del empleado">
            <svg style="width:14px; height:14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <span>Editar</span>
        </button>

        <form method="POST" action="<?= url('/empleados/' . $empleado->id . '/estado') ?>" style="display:inline;">
            <?= Csrf::field() ?>
            <input type="hidden" name="activo" value="<?= $empleado->activo ? '0' : '1' ?>">
            <button type="submit" class="btn btn-secondary" style="color:<?= $empleado->activo ? '#64748b' : '#059669' ?>;" title="<?= $empleado->activo ? 'Desactivar empleado' : 'Reactivar empleado' ?>">
                <?= $empleado->activo ? 'Desactivar' : 'Activar' ?>
            </button>
        </form>
        <?php endif; ?>

        <?php if (\App\Core\Auth\Auth::can('empleados.eliminar')): ?>
        <button type="button" class="btn btn-secondary" onclick="abrirModalEliminar(<?= $empleado->id ?>, '<?= htmlspecialchars(addslashes($empleado->nombre), ENT_QUOTES) ?>')" style="color:#dc2626;" title="Eliminar definitivamente al empleado">
            <svg style="width:14px; height:14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            <span>Eliminar</span>
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- CARDS DE RESUMEN DEL EMPLEADO -->
<?php
$gridCols = \App\Core\Auth\Auth::isAdmin() ? 'repeat(4, 1fr)' : ($canVerAdelantos ? 'repeat(2, minmax(200px, 320px))' : 'repeat(1, minmax(200px, 320px))');
?>
<div class="empleados-kpi-grid" style="grid-template-columns: <?= $gridCols ?>; margin-top:20px;">
    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <div class="empleado-kpi-card">
        <div>
            <div class="empleado-kpi-label">Sueldo referencia</div>
            <div class="empleado-kpi-value mono" style="color:#0f172a; font-size:20px;">
                $ <?= number_format($empleado->sueldoReferencia, 2, ',', '.') ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($canVerAdelantos): ?>
    <div class="empleado-kpi-card">
        <div>
            <div class="empleado-kpi-label">Adelantos mes</div>
            <div class="empleado-kpi-value mono" style="color:#d97706; font-size:20px;">
                $ <?= number_format($adelantos, 2, ',', '.') ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="empleado-kpi-card">
        <div>
            <div class="empleado-kpi-label">Llegadas tarde</div>
            <div class="empleado-kpi-value" style="color:#2563eb; font-size:20px;">
                <?= $tardanzas ?>
                <?php if ($minutosTardanza > 0): ?>
                    <span style="font-size:13px; font-weight:500; color:#64748b;">(<?= $minutosTardanza ?> min)</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <div class="empleado-kpi-card" style="border-left: 3px solid <?= $saldo >= 0 ? '#059669' : '#dc2626' ?>;">
        <div>
            <div class="empleado-kpi-label">Saldo informativo</div>
            <div class="empleado-kpi-value mono" style="color:<?= $saldo >= 0 ? '#059669' : '#dc2626' ?>; font-size:20px;">
                <?= $saldo < 0 ? '-' : '' ?>$ <?= number_format(abs($saldo), 2, ',', '.') ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- SECCIÓN HISTORIAL DE MOVIMIENTOS -->
<div style="margin-top:28px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h2 style="font-size:17px; font-weight:800; color:#0f172a; margin:0;">
            Historial de Movimientos
        </h2>
        <span style="font-size:12.5px; color:#64748b;">
            Total registros: <strong><?= count($movimientos) ?></strong>
        </span>
    </div>

    <div class="empleados-table-card">
        <table class="empleados-table">
            <thead>
                <tr>
                    <th style="min-width:110px;">Fecha</th>
                    <th style="min-width:110px;">Tipo</th>
                    <th>Detalle</th>
                    <th style="text-align:right; min-width:150px;"><?= \App\Core\Auth\Auth::isAdmin() ? 'Importe / Minutos' : 'Registro / Minutos' ?></th>
                    <th style="min-width:130px;">Registrado por</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimientos)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:36px 20px; color:#64748b;">
                            <div style="font-size:14px; font-weight:700; color:#334155; margin-bottom:4px;">Sin movimientos registrados</div>
                            <div style="font-size:12.5px;">Cargá un adelanto o una llegada tarde utilizando los botones superiores.</div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimientos as $mov): ?>
                        <tr>
                            <td class="mono font-semibold" style="color:#334155;">
                                <?= date('d/m/Y', strtotime($mov->fecha)) ?>
                            </td>
                            <td>
                                <?php if ($mov->tipo === 'adelanto'): ?>
                                    <span class="badge-tipo-adelanto">Vale / Adelanto</span>
                                    <span style="display:inline-block; font-size:11px; padding:1px 6px; border-radius:4px; font-weight:600; margin-left:4px; <?= $mov->medioPago === 'transferencia' ? 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;' : 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;' ?>">
                                        <?= $mov->medioPago === 'transferencia' ? 'Transferencia' : 'Efectivo' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge-tipo-tardanza">Tardanza</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:#1e293b; font-weight:500;">
                                <?= htmlspecialchars($mov->observacion ?? ($mov->tipo === 'adelanto' ? 'Adelanto de sueldo' : 'Llegada tarde'), ENT_QUOTES) ?>
                            </td>
                            <td style="text-align:right;">
                                <?php if ($mov->tipo === 'adelanto'): ?>
                                    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                                        <span class="mono font-semibold" style="color:#d97706; font-size:13.5px;">
                                            -$ <?= number_format($mov->importe, 2, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#fef3c7; color:#92400e; font-weight:600; font-size:11.5px;">
                                            Vale asentado
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="mono font-semibold" style="color:#2563eb; font-size:13.5px;">
                                        <?= $mov->minutos ?> min
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="color:#64748b; font-size:12.5px;">
                                <?= htmlspecialchars($mov->createdBy ?? 'Sistema', ENT_QUOTES) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- INCLUSIÓN DE MODALES -->
<?php if (\App\Core\Auth\Auth::can('empleados.editar')): ?>
    <?php require __DIR__ . '/partials/modal_empleado.php'; ?>
<?php endif; ?>
<?php if (\App\Core\Auth\Auth::can('empleados.movimientos')): ?>
    <?php require __DIR__ . '/partials/modal_movimiento.php'; ?>
<?php endif; ?>
