<?php
declare(strict_types=1);

/** @var array<int, array{empleado: \App\Modules\Empleados\Domain\Empleado, adelantos_mes: float, tardanzas_mes: int, minutos_tardanzas_mes: int, saldo: float}> $items */
/** @var array{total_empleados: int, total_activos: int, adelantos_mes: float, tardanzas_mes: int} $metricas */
/** @var string $busqueda */
/** @var string $filtroEstado */
/** @var string $mesActual */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
$canVerAdelantos = \App\Core\Auth\Auth::isAdmin() || \App\Core\Auth\Auth::role() === 'ventas' || \App\Core\Auth\Auth::username() === 'ventas';
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Empleados</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="empleados-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Empleados
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Personal, adelantos y llegadas tarde
        </p>
    </div>
    <?php if (\App\Core\Auth\Auth::can('empleados.crear')): ?>
    <div>
        <button type="button" class="btn btn-primary" onclick="abrirModalNuevoEmpleado()" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 9px 18px; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25);">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Nuevo empleado</span>
        </button>
    </div>
    <?php endif; ?>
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

<!-- CARDS SUPERIORES DE KPI -->
<div class="empleados-kpi-grid">
    <div class="empleado-kpi-card">
        <div class="empleado-kpi-icon">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <div class="empleado-kpi-label">Total empleados</div>
            <div class="empleado-kpi-value" style="color: #0f172a;"><?= $metricas['total_empleados'] ?> <span style="font-size:12px; font-weight:500; color:#64748b;">(<?= $metricas['total_activos'] ?> activos)</span></div>
        </div>
    </div>

    <?php if ($canVerAdelantos): ?>
    <div class="empleado-kpi-card">
        <div class="empleado-kpi-icon icon-adelanto">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="empleado-kpi-label">Adelantos del mes</div>
            <div class="empleado-kpi-value mono" style="color: #d97706;">$ <?= number_format($metricas['adelantos_mes'], 2, ',', '.') ?></div>
        </div>
    </div>
    <?php endif; ?>

    <div class="empleado-kpi-card">
        <div class="empleado-kpi-icon icon-tardanza">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="empleado-kpi-label">Llegadas tarde del mes</div>
            <div class="empleado-kpi-value" style="color: #2563eb;"><?= $metricas['tardanzas_mes'] ?></div>
        </div>
    </div>
</div>

<!-- BARRA DE FILTROS Y BÚSQUEDA -->
<div class="empleados-filter-bar">
    <div class="empleados-filter-tabs">
        <a href="<?= url('/empleados?estado=todos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($mesActual !== date('Y-m') ? '&mes=' . urlencode($mesActual) : '')) ?>" class="empleados-tab-btn <?= $filtroEstado === 'todos' ? 'active' : '' ?>">
            <span>Todos</span>
            <span class="empleados-tab-count"><?= $metricas['total_empleados'] ?></span>
        </a>
        <a href="<?= url('/empleados?estado=activos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($mesActual !== date('Y-m') ? '&mes=' . urlencode($mesActual) : '')) ?>" class="empleados-tab-btn <?= $filtroEstado === 'activos' ? 'active' : '' ?>">
            <span>Activos</span>
            <span class="empleados-tab-count"><?= $metricas['total_activos'] ?></span>
        </a>
        <a href="<?= url('/empleados?estado=inactivos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($mesActual !== date('Y-m') ? '&mes=' . urlencode($mesActual) : '')) ?>" class="empleados-tab-btn <?= $filtroEstado === 'inactivos' ? 'active' : '' ?>">
            <span>Inactivos</span>
            <span class="empleados-tab-count"><?= max(0, $metricas['total_empleados'] - $metricas['total_activos']) ?></span>
        </a>
    </div>

    <form method="GET" action="<?= url('/empleados') ?>" class="empleados-search-form">
        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES) ?>">
        <div style="display:flex; align-items:center; gap:8px;">
            <input type="month" name="mes" value="<?= htmlspecialchars($mesActual, ENT_QUOTES) ?>" onchange="this.form.submit()" title="Filtrar métricas y adelantos por mes" style="height:36px; border:1px solid #cbd5e1; border-radius:6px; padding:0 8px; font-size:12.5px; color:#475569;">
            <div class="empleados-search-wrapper">
                <svg class="empleados-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" placeholder="Buscar por nombre, puesto, teléfono o dirección..." class="empleados-search-input">
            </div>
            <button type="submit" class="btn btn-secondary" style="height:36px; padding:0 12px; font-size:12.5px;">Buscar</button>
            <?php if ($busqueda !== '' || $mesActual !== date('Y-m')): ?>
                <a href="<?= url('/empleados?estado=' . urlencode($filtroEstado)) ?>" class="btn btn-secondary" style="height:36px; padding:0 10px; font-size:12px; color:#64748b;" title="Limpiar filtros">&times;</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- TABLA PRINCIPAL DE EMPLEADOS -->
<div class="empleados-table-card">
    <table class="empleados-table">
        <thead>
            <tr>
                <th style="min-width: 180px;">Empleado</th>
                <th style="min-width: 120px;">Puesto</th>
                <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                    <th style="text-align: right; min-width: 130px;">Sueldo referencia</th>
                <?php endif; ?>
                <?php if ($canVerAdelantos): ?>
                    <th style="text-align: right; min-width: 120px;">Adelantos mes</th>
                <?php endif; ?>
                <th style="text-align: center; min-width: 100px;">Tardanzas</th>
                <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                    <th style="text-align: right; min-width: 130px;">Saldo</th>
                <?php endif; ?>
                <th style="text-align: center; min-width: 90px;">Estado</th>
                <th style="text-align: right; min-width: 180px;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="<?= \App\Core\Auth\Auth::isAdmin() ? 8 : ($canVerAdelantos ? 6 : 5) ?>" style="text-align: center; padding: 48px 20px; color: #64748b;">
                        <div style="font-size: 15px; font-weight: 700; color: #334155; margin-bottom: 4px;">No se encontraron empleados</div>
                        <div style="font-size: 13px;">Registrá personal con el botón "+ Nuevo empleado" o ajustá los filtros de búsqueda.</div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <?php
                    $emp = $item['empleado'];
                    $adelantos = $item['adelantos_mes'];
                    $tardanzas = $item['tardanzas_mes'];
                    $minutos = $item['minutos_tardanzas_mes'];
                    $saldo = $item['saldo'];
                    ?>
                    <tr class="<?= !$emp->activo ? 'row-inactivo' : '' ?>">
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                <a href="<?= url('/empleados/' . $emp->id) ?>" style="color: inherit; text-decoration: none;">
                                    <?= htmlspecialchars($emp->nombre, ENT_QUOTES) ?>
                                </a>
                            </div>
                            <?php if (!empty($emp->telefono)): ?>
                                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                    <?= htmlspecialchars($emp->telefono, ENT_QUOTES) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($emp->direccion)): ?>
                                <div style="font-size: 11.5px; color: #94a3b8; margin-top: 1px;" title="Dirección">
                                    📍 <?= htmlspecialchars($emp->direccion, ENT_QUOTES) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-puesto"><?= htmlspecialchars($emp->puesto, ENT_QUOTES) ?></span>
                        </td>
                        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                        <td style="text-align: right;">
                            <span class="mono font-semibold" style="color: #0f172a;">$ <?= number_format($emp->sueldoReferencia, 2, ',', '.') ?></span>
                        </td>
                        <?php endif; ?>
                        <?php if ($canVerAdelantos): ?>
                        <td style="text-align: right;">
                            <?php if ($adelantos > 0): ?>
                                <span class="mono font-semibold" style="color: #d97706;">-$ <?= number_format($adelantos, 2, ',', '.') ?></span>
                            <?php else: ?>
                                <span class="mono" style="color: #94a3b8;">$ 0,00</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td style="text-align: center;">
                            <?php if ($tardanzas > 0): ?>
                                <span class="badge-tardanza" title="<?= $minutos ?> minutos acumulados en el mes">
                                    <?= $tardanzas ?> <span style="font-size:11px; font-weight:normal;">(<?= $minutos ?>m)</span>
                                </span>
                            <?php else: ?>
                                <span style="color: #94a3b8; font-size: 13px;">0</span>
                            <?php endif; ?>
                        </td>
                        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                        <td style="text-align: right;">
                            <strong class="mono" style="color: <?= $saldo >= 0 ? '#059669' : '#dc2626' ?>; font-size: 14px;">
                                <?= $saldo < 0 ? '-' : '' ?>$ <?= number_format(abs($saldo), 2, ',', '.') ?>
                            </strong>
                        </td>
                        <?php endif; ?>
                        <td style="text-align: center;">
                            <?php if ($emp->activo): ?>
                                <span class="badge-estado badge-activo">Activo</span>
                            <?php else: ?>
                                <span class="badge-estado badge-inactivo">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                <?php if (\App\Core\Auth\Auth::can('empleados.movimientos')): ?>
                                <button type="button" class="btn-action-small btn-action-adelanto" title="Cargar adelanto de sueldo" onclick="abrirModalAdelanto(<?= $emp->id ?>, '<?= htmlspecialchars(addslashes($emp->nombre), ENT_QUOTES) ?>')">
                                    +$
                                </button>
                                <button type="button" class="btn-action-small btn-action-tardanza" title="Cargar llegada tarde" onclick="abrirModalTardanza(<?= $emp->id ?>, '<?= htmlspecialchars(addslashes($emp->nombre), ENT_QUOTES) ?>')">
                                    +Min
                                </button>
                                <?php endif; ?>
                                <a href="<?= url('/empleados/' . $emp->id) ?>" class="btn-action-small btn-action-ver" title="Ver ficha completa e historial">
                                    Ficha &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- INCLUSIÓN DE MODALES -->
<?php if (\App\Core\Auth\Auth::can('empleados.crear') || \App\Core\Auth\Auth::can('empleados.editar')): ?>
    <?php require __DIR__ . '/partials/modal_empleado.php'; ?>
<?php endif; ?>
<?php if (\App\Core\Auth\Auth::can('empleados.movimientos')): ?>
    <?php require __DIR__ . '/partials/modal_movimiento.php'; ?>
<?php endif; ?>
