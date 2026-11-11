<?php
declare(strict_types=1);

/** @var array<int, array<string, mixed>> $presupuestos */
/** @var array{pendientes_count: int, facturados_count: int, total_count: int, importe_pendiente: float, importe_facturado: float, importe_total: float} $metricas */
/** @var string $tab */
/** @var string $busqueda */
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Facturación</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="facturacion-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Facturación
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Control documental y seguimiento de facturas de presupuestos confirmados
        </p>
    </div>
</div>

<?php if (\App\Core\Auth\Auth::isAdmin()): ?>
<!-- KPI CARDS -->
<div class="facturacion-kpi-grid">
    <!-- PENDIENTES DE FACTURAR -->
    <div class="facturacion-kpi-card">
        <div class="facturacion-kpi-icon icon-pending">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="facturacion-kpi-label">Pendientes de Facturar</div>
            <div class="facturacion-kpi-value" style="color: #d97706;"><?= $metricas['pendientes_count'] ?></div>
            <div class="facturacion-kpi-sub">$ <?= number_format($metricas['importe_pendiente'], 2, ',', '.') ?></div>
        </div>
    </div>

    <!-- FACTURADOS -->
    <div class="facturacion-kpi-card">
        <div class="facturacion-kpi-icon icon-invoiced">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="facturacion-kpi-label">Facturados</div>
            <div class="facturacion-kpi-value" style="color: #059669;"><?= $metricas['facturados_count'] ?></div>
            <div class="facturacion-kpi-sub">$ <?= number_format($metricas['importe_facturado'], 2, ',', '.') ?></div>
        </div>
    </div>

    <!-- TOTAL CONFIRMADOS -->
    <div class="facturacion-kpi-card">
        <div class="facturacion-kpi-icon icon-total">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <div>
            <div class="facturacion-kpi-label">Total en Cartera</div>
            <div class="facturacion-kpi-value" style="color: #0284c7;"><?= $metricas['total_count'] ?></div>
            <div class="facturacion-kpi-sub">$ <?= number_format($metricas['importe_total'], 2, ',', '.') ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- BARRA DE FILTROS Y TABS -->
<div class="facturacion-filter-bar">
    <!-- PESTAÑAS / TABS -->
    <div class="facturacion-tabs">
        <a href="<?= url('/' . 'facturacion?tab=pendientes' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>"
           class="facturacion-tab-btn <?= $tab === 'pendientes' ? 'active' : '' ?>">
            <span>Pendientes</span>
            <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                <span class="facturacion-tab-count"><?= $metricas['pendientes_count'] ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= url('/' . 'facturacion?tab=facturados' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>"
           class="facturacion-tab-btn <?= $tab === 'facturados' ? 'active' : '' ?>">
            <span>Facturados</span>
            <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                <span class="facturacion-tab-count"><?= $metricas['facturados_count'] ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= url('/' . 'facturacion?tab=todos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '')) ?>"
           class="facturacion-tab-btn <?= $tab === 'todos' ? 'active' : '' ?>">
            <span>Todos</span>
            <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                <span class="facturacion-tab-count"><?= $metricas['total_count'] ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- BUSCADOR -->
    <form method="GET" action="<?= url('/facturacion') ?>" class="facturacion-search-form">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($tab, ENT_QUOTES) ?>">
        <div class="facturacion-search-input-box">
            <svg style="width: 15px; height: 15px; min-width: 15px; min-height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>"
                   placeholder="Buscar por número, cliente, obra..."
                   class="facturacion-search-input">
        </div>
        <button type="submit" class="btn btn-secondary" style="padding: 8px 14px; font-size: 13px; font-weight: 600;">Buscar</button>
        <?php if ($busqueda !== ''): ?>
            <a href="<?= url('/' . 'facturacion?tab=' . (urlencode($tab))) ?>" class="btn btn-outline" style="padding: 8px 12px; font-size: 13px;" title="Limpiar búsqueda">✕</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLA DE RESULTADOS (BLANCA / FILAS ALTERNAS CLARAS) -->
<div class="table-card" style="margin-bottom: 30px;">
    <?php if (empty($presupuestos)): ?>
        <div style="text-align: center; padding: 56px 20px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--surface-secondary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #64748b;">
                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">No hay presupuestos en esta sección</h3>
            <p style="font-size: 13.5px; color: #64748b; margin: 0;">
                <?= $busqueda !== '' ? 'No se encontraron presupuestos que coincidan con la búsqueda.' : ($tab === 'pendientes' ? '¡Excelente! Todos los presupuestos confirmados tienen factura adjunta.' : 'No hay registros en este grupo.') ?>
            </p>
        </div>
    <?php else: ?>
        <table class="data-table" style="margin: 0; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 130px;">Presupuesto</th>
                    <th>Cliente</th>
                    <th>Obra</th>
                    <th style="width: 110px;">Fecha</th>
                    <th style="text-align: right; width: 150px;">Total</th>
                    <th style="text-align: center; width: 130px;">Facturación</th>
                    <?php if ($tab === 'facturados'): ?>
                        <th>Archivo Adjunto</th>
                    <?php endif; ?>
                    <th style="text-align: right; width: 190px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($presupuestos as $p): ?>
                    <?php
                    $estaFacturado = ($p['estado_facturacion'] ?? '') === 'FACTURADO';
                    /** @var \App\Modules\Facturacion\Domain\FacturaAdjunta|null $factura */
                    $factura = $p['factura'] ?? null;
                    ?>
                    <tr>
                        <td style="font-family: var(--font-mono, monospace); font-weight: 700; font-size: 13px;">
                            <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES))) ?>" style="color: #d97706; text-decoration: none;">
                                #<?= htmlspecialchars((string)$p['numero'], ENT_QUOTES) ?>
                            </a>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                <?= htmlspecialchars((string)$p['cliente'], ENT_QUOTES) ?>
                            </div>
                        </td>
                        <td style="font-size: 13px; color: #334155;">
                            <?= htmlspecialchars((string)$p['obra'], ENT_QUOTES) ?>
                        </td>
                        <td style="font-size: 12.5px; color: #475569; font-family: var(--font-mono, monospace);">
                            <?= htmlspecialchars((string)$p['fecha'], ENT_QUOTES) ?>
                        </td>
                        <td style="text-align: right; font-family: var(--font-mono, monospace); font-weight: 700; font-size: 13.5px; color: #0f172a;">
                            $ <?= number_format((float)$p['total'], 2, ',', '.') ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($estaFacturado): ?>
                                <span class="badge-factura-facturado">Facturado</span>
                            <?php else: ?>
                                <span class="badge-factura-pendiente">Pendiente</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($tab === 'facturados'): ?>
                            <td style="font-size: 12.5px; color: #0284c7;">
                                <?php if ($factura): ?>
                                    <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES)) . '/archivo') ?>" target="_blank" style="color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
                                        <svg style="width: 14px; height: 14px; color: #ef4444;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span><?= htmlspecialchars($factura->nombreOriginal, ENT_QUOTES) ?></span>
                                    </a>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">—</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                <?php if ($estaFacturado): ?>
                                    <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES)) . '/archivo') ?>" target="_blank"
                                       class="btn btn-outline" style="padding: 4px 8px; font-size: 11.5px; font-weight: 600;" title="Ver PDF en navegador">
                                        Ver
                                    </a>
                                    <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES)) . '/archivo?download=1') ?>"
                                       class="btn btn-secondary" style="padding: 4px 8px; font-size: 11.5px; font-weight: 600;" title="Descargar archivo">
                                        Descargar
                                    </a>
                                    <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES))) ?>"
                                       class="btn btn-outline" style="padding: 4px 8px; font-size: 11.5px; font-weight: 600;" title="Detalles o reemplazar">
                                        Gestionar
                                    </a>
                                <?php else: ?>
                                    <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars((string)$p['id'], ENT_QUOTES))) ?>"
                                       class="btn btn-primary" style="padding: 6px 14px; font-size: 12px; font-weight: 700; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px;">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        <span>Adjuntar factura</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
