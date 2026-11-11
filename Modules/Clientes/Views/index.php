<?php
declare(strict_types=1);

/** @var array<int, \App\Modules\Clientes\Domain\Cliente> $clientes */
/** @var array{total: int, activos: int, inactivos: int} $metricas */
/** @var string $busqueda */
/** @var string $filtroEstado */
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Clientes</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="clientes-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Clientes
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Directorio unificado de clientes y cuentas comerciales de <?= htmlspecialchars((string)company('nombre_comercial', 'la empresa'), ENT_QUOTES) ?>
        </p>
    </div>
    <div>
        <a href="<?= url('/clientes/nuevo') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 9px 18px; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25);">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Nuevo Cliente</span>
        </a>
    </div>
</div>

<!-- KPI CARDS -->
<div class="clientes-kpi-grid">
    <div class="cliente-kpi-card">
        <div class="cliente-kpi-icon">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
            <div class="cliente-kpi-label">Total Clientes</div>
            <div class="cliente-kpi-value" style="color: #0f172a;"><?= $metricas['total'] ?></div>
        </div>
    </div>

    <div class="cliente-kpi-card">
        <div class="cliente-kpi-icon icon-active">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="cliente-kpi-label">Activos</div>
            <div class="cliente-kpi-value" style="color: #059669;"><?= $metricas['activos'] ?></div>
        </div>
    </div>

    <div class="cliente-kpi-card">
        <div class="cliente-kpi-icon icon-inactive">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        </div>
        <div>
            <div class="cliente-kpi-label">Inactivos</div>
            <div class="cliente-kpi-value" style="color: #64748b;"><?= $metricas['inactivos'] ?></div>
        </div>
    </div>
</div>

<!-- BARRA DE BÚSQUEDA Y FILTROS -->
<div class="clientes-filter-bar">
    <!-- PESTAÑAS / TABS -->
    <div class="clientes-filter-tabs">
        <a href="<?= url('/' . 'clientes?estado=todos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>" class="clientes-tab-btn <?= $filtroEstado === 'todos' ? 'active' : '' ?>">
            <span>Todos</span>
            <span class="clientes-tab-count"><?= $metricas['total'] ?></span>
        </a>
        <a href="<?= url('/' . 'clientes?estado=activos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>" class="clientes-tab-btn <?= $filtroEstado === 'activos' ? 'active' : '' ?>">
            <span>Activos</span>
            <span class="clientes-tab-count"><?= $metricas['activos'] ?></span>
        </a>
        <a href="<?= url('/' . 'clientes?estado=inactivos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>" class="clientes-tab-btn <?= $filtroEstado === 'inactivos' ? 'active' : '' ?>">
            <span>Inactivos</span>
            <span class="clientes-tab-count"><?= $metricas['inactivos'] ?></span>
        </a>
    </div>

    <!-- FORMULARIO DE BÚSQUEDA -->
    <form method="GET" action="<?= url('/clientes') ?>" class="clientes-search-form">
        <?php if ($filtroEstado !== 'todos'): ?>
            <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES) ?>">
        <?php endif; ?>
        <div class="clientes-search-input-box">
            <svg style="width: 15px; height: 15px; min-width: 15px; min-height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" class="clientes-search-input" placeholder="Buscar por Razón Social, CUIT, DNI, Email...">
        </div>
        <button type="submit" class="btn btn-secondary" style="padding: 8px 14px; font-size: 13px; font-weight: 600;">Buscar</button>
        <?php if ($busqueda !== ''): ?>
            <a href="<?= url('/' . 'clientes' . ($filtroEstado !== 'todos' ? '?estado=' . urlencode($filtroEstado) : '')) ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 13px;" title="Limpiar búsqueda">✕</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLA DE CLIENTES (BLANCA / FILAS ALTERNAS CLARAS) -->
<div class="table-card" style="margin-bottom: 30px;">
    <?php if (empty($clientes)): ?>
        <div style="text-align: center; padding: 56px 20px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--surface-secondary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #64748b;">
                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">No se encontraron clientes</h3>
            <p style="font-size: 13.5px; color: #64748b; margin: 0 0 20px 0;">
                <?= $busqueda !== '' ? 'No hay registros que coincidan con la búsqueda solicitada.' : 'Aún no hay clientes registrados en el sistema.' ?>
            </p>
            <a href="<?= url('/clientes/nuevo') ?>" class="btn btn-primary" style="font-size: 13px; font-weight: 700;">Registrar Primer Cliente</a>
        </div>
    <?php else: ?>
        <table class="data-table" style="margin: 0; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 120px;">ID</th>
                    <th>Razón Social / Nombre</th>
                    <th>CUIT / DNI</th>
                    <th>Contacto</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th style="text-align: center; width: 110px;">Estado</th>
                    <th style="text-align: right; width: 140px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td style="font-family: var(--font-mono, monospace); font-size: 12.5px; color: #d97706; font-weight: 700;">
                            <a href="<?= url('/' . 'clientes/' . (htmlspecialchars($c->id, ENT_QUOTES))) ?>" style="color: inherit; text-decoration: none;">
                                <?= htmlspecialchars($c->id, ENT_QUOTES) ?>
                            </a>
                        </td>
                        <td>
                            <div style="font-weight: 700; font-size: 14px; color: #0f172a;">
                                <a href="<?= url('/' . 'clientes/' . (htmlspecialchars($c->id, ENT_QUOTES))) ?>" style="color: inherit; text-decoration: none;">
                                    <?= htmlspecialchars($c->nombreRazonSocial, ENT_QUOTES) ?>
                                </a>
                            </div>
                            <?php if ($c->direccion): ?>
                                <div style="font-size: 12px; color: #64748b; margin-top: 3px; display: flex; align-items: center; gap: 4px;">
                                    <svg style="width: 12px; height: 12px; flex-shrink: 0; color: #94a3b8;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span><?= htmlspecialchars($c->direccion, ENT_QUOTES) ?></span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-family: var(--font-mono, monospace); font-size: 12.5px; color: #334155; font-weight: 600;">
                            <?= $c->cuitDni ? htmlspecialchars($c->cuitDni, ENT_QUOTES) : '<span style="color:#94a3b8;">—</span>' ?>
                        </td>
                        <td style="font-size: 13px; color: #334155;">
                            <?= $c->contacto ? htmlspecialchars($c->contacto, ENT_QUOTES) : '<span style="color:#94a3b8;">—</span>' ?>
                        </td>
                        <td style="font-size: 13px; color: #0284c7;">
                            <?php if ($c->telefono): ?>
                                <a href="tel:<?= htmlspecialchars($c->telefono, ENT_QUOTES) ?>" style="color: inherit; text-decoration: none; font-weight: 500;">
                                    <?= htmlspecialchars($c->telefono, ENT_QUOTES) ?>
                                </a>
                            <?php else: ?>
                                <span style="color: #94a3b8;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 13px; color: #0284c7;">
                            <?php if ($c->email): ?>
                                <a href="mailto:<?= htmlspecialchars($c->email, ENT_QUOTES) ?>" style="color: inherit; text-decoration: none; font-weight: 500;">
                                    <?= htmlspecialchars($c->email, ENT_QUOTES) ?>
                                </a>
                            <?php else: ?>
                                <span style="color: #94a3b8;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($c->activo): ?>
                                <span class="badge-cliente-activo">Activo</span>
                            <?php else: ?>
                                <span class="badge-cliente-inactivo">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 8px;">
                                <a href="<?= url('/' . 'clientes/' . (htmlspecialchars($c->id, ENT_QUOTES))) ?>" class="btn btn-outline" style="padding: 5px 12px; font-size: 12px; font-weight: 600;">
                                    Ver
                                </a>
                                <a href="<?= url('/' . 'clientes/' . (htmlspecialchars($c->id, ENT_QUOTES)) . '/editar') ?>" class="btn btn-secondary" style="padding: 5px 12px; font-size: 12px; font-weight: 600;">
                                    Editar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
