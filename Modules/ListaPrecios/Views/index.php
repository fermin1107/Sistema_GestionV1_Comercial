<?php
declare(strict_types=1);

/** @var array<int, \App\Modules\Articulos\Domain\Articulo> $articulos */
/** @var array{total: int, activos: int, inactivos: int, materiales_insumos?: int, productos_terminados?: int, servicios?: int} $metricas */
/** @var array<int, string> $proveedores */
/** @var array<int, string> $categorias */
/** @var string $busqueda */
/** @var string $filtroProveedor */
/** @var string $filtroCategoria */
/** @var string $filtroEstado */
/** @var string $filtroTipo */
?>

<!-- BREADCRUMB -->
<div class="breadcrumb-murano">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Lista de Precios</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="precios-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Lista de Precios
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Tarifas comerciales (Público y Empresa) sobre el catálogo de artículos de <?= htmlspecialchars((string)company('nombre_comercial', 'Murano'), ENT_QUOTES) ?>.
        </p>
    </div>
    <div class="precios-header-actions">
        <a href="<?= url('/precios/exportar' . (!empty($_SERVER['QUERY_STRING']) ? '?' . htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES) : '')) ?>" class="btn btn-secondary" title="Descargar planilla CSV con los filtros actuales">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <span>Exportar CSV</span>
        </a>
        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
        <a href="<?= url('/precios/importar') ?>" class="btn btn-secondary" title="Actualización masiva de tarifas">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            <span>Importar lista</span>
        </a>
        <?php endif; ?>
        <a href="<?= url('/articulos') ?>" class="btn btn-primary" title="Administrar catálogo maestro en Artículos">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <span>Gestionar en Artículos</span>
        </a>
    </div>
</div>

<?php if (!empty($_SESSION['flash_precios_success'])): ?>
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
        <?= htmlspecialchars($_SESSION['flash_precios_success'], ENT_QUOTES) ?>
        <?php unset($_SESSION['flash_precios_success']); ?>
    </div>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_precios_error'])): ?>
    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
        <?= htmlspecialchars($_SESSION['flash_precios_error'], ENT_QUOTES) ?>
        <?php unset($_SESSION['flash_precios_error']); ?>
    </div>
<?php endif; ?>

<!-- KPI CARDS -->
<div class="precios-kpi-grid">
    <div class="precios-kpi-card">
        <div class="precios-kpi-icon">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
        </div>
        <div>
            <div class="precios-kpi-label">Total Artículos</div>
            <div class="precios-kpi-value" style="color: #0f172a;"><?= number_format($metricas['total'] ?? 0, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="precios-kpi-card">
        <div class="precios-kpi-icon icon-active">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="precios-kpi-label">Activos</div>
            <div class="precios-kpi-value" style="color: #059669;"><?= number_format($metricas['activos'] ?? 0, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="precios-kpi-card">
        <div class="precios-kpi-icon" style="background: #eff6ff; color: #2563eb;">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div>
            <div class="precios-kpi-label">Materiales / Insumos</div>
            <div class="precios-kpi-value" style="color: #2563eb;"><?= number_format($metricas['materiales_insumos'] ?? 0, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="precios-kpi-card">
        <div class="precios-kpi-icon" style="background: #fdf2f8; color: #db2777;">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
        </div>
        <div>
            <div class="precios-kpi-label">Productos Terminados</div>
            <div class="precios-kpi-value" style="color: #db2777;"><?= number_format($metricas['productos_terminados'] ?? 0, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- BARRA DE FILTROS Y BÚSQUEDA -->
<form method="GET" action="<?= url('/precios') ?>" class="homo-filter-bar">
    <div class="homo-filter-controls">
        <div class="homo-search-box">
            <svg class="homo-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" placeholder="Buscar por código, SKU o descripción..." class="homo-search-input">
        </div>

        <select name="tipo" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <option value="material_insumo" <?= $filtroTipo === 'material_insumo' ? 'selected' : '' ?>>Materiales / Insumos</option>
            <option value="producto_terminado" <?= $filtroTipo === 'producto_terminado' ? 'selected' : '' ?>>Productos Terminados</option>
            <option value="servicio" <?= $filtroTipo === 'servicio' ? 'selected' : '' ?>>Servicios</option>
        </select>

        <select name="categoria" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
                <?php $nombreCat = is_array($cat) ? ($cat['nombre'] ?? $cat['etiqueta'] ?? '') : (string)$cat; ?>
                <option value="<?= htmlspecialchars($nombreCat, ENT_QUOTES) ?>" <?= $filtroCategoria === $nombreCat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($nombreCat, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="proveedor" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los proveedores</option>
            <?php foreach ($proveedores as $prov): ?>
                <option value="<?= htmlspecialchars($prov, ENT_QUOTES) ?>" <?= $filtroProveedor === $prov ? 'selected' : '' ?>>
                    <?= htmlspecialchars($prov, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="estado" class="homo-filter-select" onchange="this.form.submit()">
            <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
            <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Solo Activos</option>
            <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
        </select>

        <button type="submit" class="homo-btn-filtrar">Filtrar</button>
        <?php if ($busqueda !== '' || $filtroProveedor !== '' || $filtroCategoria !== '' || $filtroTipo !== '' || $filtroEstado !== 'todos'): ?>
            <a href="<?= url('/precios') ?>" class="homo-btn-limpiar" title="Limpiar filtros">✕ Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<!-- TABLA PRINCIPAL DE TARIFAS AGRUPADA POR CATEGORÍA -->
<?php if (empty($articulos)): ?>
    <div class="table-card" style="margin-bottom: 30px;">
        <div style="text-align: center; padding: 56px 20px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--surface-secondary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #64748b;">
                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            </div>
            <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">No se encontraron artículos</h3>
            <p style="font-size: 13.5px; color: #64748b; margin: 0 0 20px 0;">
                No hay artículos que coincidan con los filtros aplicados.
            </p>
            <a href="<?= url('/articulos') ?>" class="btn btn-primary">+ Ir a Artículos</a>
        </div>
    </div>
<?php else: ?>
    <?php
        $gruposPorCategoria = [];
        foreach ($articulos as $art) {
            $catNombre = trim($art->getEtiquetaCategoria());
            if ($catNombre === '' || strcasecmp($catNombre, 'Sin categoría') === 0 || (strcasecmp($catNombre, 'General') === 0 && empty($art->categoriaId))) {
                $catNombre = 'Sin categoría';
            }
            if (!isset($gruposPorCategoria[$catNombre])) {
                $gruposPorCategoria[$catNombre] = [];
            }
            $gruposPorCategoria[$catNombre][] = $art;
        }

        uksort($gruposPorCategoria, function ($a, $b) {
            if ($a === 'Sin categoría') return 1;
            if ($b === 'Sin categoría') return -1;
            return strcasecmp($a, $b);
        });

        foreach ($gruposPorCategoria as $catNombre => &$artsCat) {
            usort($artsCat, function ($a, $b) {
                return strnatcasecmp($a->codigo, $b->codigo);
            });
        }
        unset($artsCat);
    ?>

    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 12px;">
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasPrecios(true)">Expandir todas</button>
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasPrecios(false)">Colapsar todas</button>
    </div>

    <?php foreach ($gruposPorCategoria as $catNombre => $artsCat): ?>
        <?php $catHash = md5($catNombre); ?>
        <div class="table-card" style="margin-bottom: 16px; overflow: hidden; border: 1px solid #D0D5DA; border-radius: 10px; background: #ffffff;" id="precios-card-cat-<?= $catHash ?>">
            <div class="categoria-accordion-header" onclick="toggleCategoriaPrecios('<?= $catHash ?>')">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg id="precios-cat-arrow-<?= $catHash ?>" class="cat-header-arrow" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    <span class="cat-header-title">
                        <?= htmlspecialchars($catNombre, ENT_QUOTES) ?>
                    </span>
                </div>
                <span class="cat-header-count">
                    <?= count($artsCat) ?> <?= count($artsCat) === 1 ? 'artículo' : 'artículos' ?>
                </span>
            </div>

            <div id="precios-cat-content-<?= $catHash ?>" class="precios-cat-content-box" style="overflow-x: auto;">
                <table class="data-table" style="margin: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">Foto</th>
                            <th style="width: 100px;">Código</th>
                            <th>Artículo / Descripción</th>
                            <th style="width: 90px;">SKU</th>
                            <th style="width: 55px; text-align: center;">Unidad</th>
                            <th style="width: 100px; text-align: right;" title="Consumidor final / Venta directa">Público</th>
                            <th style="width: 100px; text-align: right;" title="Gremio / Constructoras">Empresa</th>
                            <th style="width: 75px; text-align: center;">Estado</th>
                            <th style="width: 85px; text-align: center;">Actualizado</th>
                            <th style="width: 80px; text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($artsCat as $art): ?>
                            <tr id="row-precio-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>">
                                <!-- FOTO -->
                                <td style="text-align: center; vertical-align: middle; padding: 4px; width: 44px;">
                                    <?php if (!empty($art->imagenPrincipal)): ?>
                                        <img src="<?= htmlspecialchars(url($art->imagenPrincipal), ENT_QUOTES) ?>" alt="" style="width: 34px; height: 34px; object-fit: cover; border-radius: 4px; border: 1px solid #e2e8f0; display: block; margin: 0 auto;">
                                    <?php else: ?>
                                        <div style="width: 34px; height: 34px; border-radius: 4px; background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8; display: inline-flex; align-items: center; justify-content: center; margin: 0 auto;" title="Sin imagen">
                                            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- CÓDIGO -->
                                <td style="font-family: var(--font-mono, monospace); font-size: 12.5px; font-weight: 700; color: #d97706; white-space: nowrap;">
                                    <a href="<?= url('/precios/' . htmlspecialchars($art->id, ENT_QUOTES)) ?>" style="color: inherit; text-decoration: none;" title="Ver ficha de trazabilidad">
                                        <?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>
                                    </a>
                                </td>

                                <!-- ARTÍCULO / DESCRIPCIÓN -->
                                <td style="min-width: 0;">
                                    <div style="font-weight: 600; font-size: 13px; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;" title="<?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>">
                                        <a href="<?= url('/precios/' . htmlspecialchars($art->id, ENT_QUOTES)) ?>" style="color: inherit; text-decoration: none;">
                                            <?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>
                                        </a>
                                    </div>
                                    <?php if (!empty($art->proveedor)): ?>
                                        <div style="font-size: 11px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; margin-top: 1px;">
                                            <?= htmlspecialchars($art->proveedor, ENT_QUOTES) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- SKU -->
                                <td style="font-family: var(--font-mono, monospace); font-size: 11.5px; color: #64748b; white-space: nowrap;">
                                    <?= htmlspecialchars($art->sku ?? '—', ENT_QUOTES) ?>
                                </td>

                                <!-- UNIDAD -->
                                <td style="text-align: center; font-size: 12px; color: #64748b; white-space: nowrap;">
                                    <?= htmlspecialchars($art->unidad, ENT_QUOTES) ?>
                                </td>

                                <!-- PÚBLICO -->
                                <td id="precio-pub-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="text-align: right; font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                    $ <?= number_format($art->precioPublico, 2, ',', '.') ?>
                                </td>

                                <!-- EMPRESA -->
                                <td id="precio-emp-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="text-align: right; font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 800; color: #059669; white-space: nowrap;">
                                    $ <?= number_format($art->precioEmpresa, 2, ',', '.') ?>
                                </td>

                                <!-- ESTADO -->
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($art->activo): ?>
                                        <span class="badge-art-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="badge-art-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <!-- ACTUALIZADO -->
                                <td style="text-align: center; font-size: 11px; color: #64748b; font-family: var(--font-mono, monospace); white-space: nowrap;">
                                    <?= !empty($art->actualizadoEl) ? date('d/m/Y', strtotime($art->actualizadoEl)) : '—' ?>
                                </td>

                                <!-- ACCIONES -->
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 3px;">
                                        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                                        <button type="button"
                                                class="btn btn-outline"
                                                style="padding: 3px 6px; font-size: 11px; font-weight: 600;"
                                                title="Modificar tarifas comerciales"
                                                onclick="abrirModalEditarPrecios(<?= htmlspecialchars(json_encode([
                                                    'id'            => $art->id,
                                                    'codigo'        => $art->codigo,
                                                    'nombre'        => $art->nombre ?: $art->descripcion,
                                                    'precioPublico' => $art->precioPublico,
                                                    'precioEmpresa' => $art->precioEmpresa,
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES) ?>)">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            <span>Precios</span>
                                        </button>
                                        <?php endif; ?>
                                        <a href="<?= url('/precios/' . htmlspecialchars($art->id, ENT_QUOTES)) ?>"
                                           class="btn btn-outline"
                                           style="padding: 3px 6px; font-size: 11px;"
                                           title="Ver ficha de trazabilidad">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<script>
window.toggleCategoriaPrecios = function (catHash) {
    const box = document.getElementById('precios-cat-content-' + catHash);
    const arrow = document.getElementById('precios-cat-arrow-' + catHash);
    if (!box) return;
    const isHidden = box.style.display === 'none';
    box.style.display = isHidden ? 'block' : 'none';
    if (arrow) {
        arrow.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
    }
};

window.expandirTodasCategoriasPrecios = function (expandir) {
    document.querySelectorAll('.precios-cat-content-box').forEach(function (box) {
        box.style.display = expandir ? 'block' : 'none';
    });
    document.querySelectorAll('[id^="precios-cat-arrow-"]').forEach(function (arrow) {
        arrow.style.transform = expandir ? 'rotate(0deg)' : 'rotate(-90deg)';
    });
};
</script>

<!-- MODAL COMERCIAL EXCLUSIVO DE ACTUALIZACIÓN DE TARIFAS -->
<?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <?php require __DIR__ . '/partials/modal_item_precio.php'; ?>
<?php endif; ?>

