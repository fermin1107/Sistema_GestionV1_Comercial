<?php
declare(strict_types=1);

/** @var array<int, array{articulo: \App\Modules\Articulos\Domain\Articulo, precio_publico: float, precio_empresa: float, precio_formateado_publico: string, precio_formateado_empresa: string, stock_actual: ?float}> $items */
/** @var array{total: int, activos: int, inactivos: int, materiales_insumos: int, productos_terminados: int, servicios: int} $metricas */
/** @var array<int, string> $proveedores */
/** @var array<int, string> $categorias */
/** @var string $busqueda */
/** @var string $filtroTipo */
/** @var string $filtroProveedor */
/** @var string $filtroCategoria */
/** @var string $filtroEstado */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<!-- BREADCRUMB -->
<div class="breadcrumb-murano">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Artículos</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="articulos-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Artículos
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Maestro único de catálogo: materiales de taller, productos terminados y servicios de <?= htmlspecialchars((string)company('nombre_comercial', 'Murano'), ENT_QUOTES) ?>.
        </p>
    </div>
    <div class="articulos-header-actions">
        <a href="<?= url('/articulos/categorias') ?>" class="btn btn-secondary" title="Administrar Categorías del Catálogo">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <span>Categorías</span>
        </a>
        <a href="<?= url('/precios') ?>" class="btn btn-secondary" title="Ver tarifas comerciales completas">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            <span>Lista de Precios</span>
        </a>
        <a href="<?= url('/stock') ?>" class="btn btn-secondary" title="Ir al Pañol / Stock">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <span>Pañol / Stock</span>
        </a>
        <button type="button" id="btnNuevoArticulo" class="btn btn-primary" onclick="abrirModalNuevoArticulo()">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Nuevo artículo</span>
        </button>
    </div>
</div>

<!-- MENSAJES FLASH -->
<?php if (!empty($flashSuccess)): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #047857; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600;">
        <svg style="width: 18px; height: 18px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: #b91c1c; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600;">
        <svg style="width: 18px; height: 18px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= htmlspecialchars($flashError, ENT_QUOTES) ?></span>
    </div>
<?php endif; ?>

<!-- KPI CARDS -->
<div class="articulos-kpi-grid">
    <div class="articulos-kpi-card">
        <div class="articulos-kpi-icon">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div>
            <div class="articulos-kpi-label">Total Artículos</div>
            <div class="articulos-kpi-value" style="color: #0f172a;"><?= number_format($metricas['total'], 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="articulos-kpi-card">
        <div class="articulos-kpi-icon" style="background: #eff6ff; color: #2563eb;">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
        </div>
        <div>
            <div class="articulos-kpi-label">Materiales / Insumos</div>
            <div class="articulos-kpi-value" style="color: #2563eb;"><?= number_format($metricas['materiales_insumos'], 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="articulos-kpi-card">
        <div class="articulos-kpi-icon" style="background: #fdf2f8; color: #db2777;">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
        </div>
        <div>
            <div class="articulos-kpi-label">Productos Terminados</div>
            <div class="articulos-kpi-value" style="color: #db2777;"><?= number_format($metricas['productos_terminados'], 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="articulos-kpi-card">
        <div class="articulos-kpi-icon" style="background: #fef3c7; color: #d97706;">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div>
            <div class="articulos-kpi-label">Servicios</div>
            <div class="articulos-kpi-value" style="color: #d97706;"><?= number_format($metricas['servicios'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- BARRA DE BÚSQUEDA Y FILTROS -->
<form method="GET" action="<?= url('/articulos') ?>" class="homo-filter-bar">
    <div class="homo-filter-controls">
        <!-- BUSCADOR -->
        <div class="homo-search-box">
            <svg class="homo-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" class="homo-search-input" placeholder="Buscar por código, SKU o descripción...">
        </div>

        <!-- FILTRO TIPO DE ARTÍCULO -->
        <select name="tipo" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            <option value="material_insumo" <?= $filtroTipo === 'material_insumo' ? 'selected' : '' ?>>Materiales / Insumos</option>
            <option value="producto_terminado" <?= $filtroTipo === 'producto_terminado' ? 'selected' : '' ?>>Productos Terminados</option>
            <option value="servicio" <?= $filtroTipo === 'servicio' ? 'selected' : '' ?>>Servicios</option>
        </select>

        <!-- FILTRO CATEGORÍA -->
        <select name="categoria" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
                <option value="<?= htmlspecialchars($cat, ENT_QUOTES) ?>" <?= $filtroCategoria === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- FILTRO PROVEEDOR -->
        <select name="proveedor" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los proveedores</option>
            <?php foreach ($proveedores as $prov): ?>
                <option value="<?= htmlspecialchars($prov, ENT_QUOTES) ?>" <?= $filtroProveedor === $prov ? 'selected' : '' ?>>
                    <?= htmlspecialchars($prov, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- FILTRO ESTADO -->
        <select name="estado" class="homo-filter-select" onchange="this.form.submit()">
            <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
            <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Solo Activos</option>
            <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
        </select>

        <button type="submit" class="homo-btn-filtrar">Filtrar</button>
        <?php if ($busqueda !== '' || $filtroTipo !== '' || $filtroCategoria !== '' || $filtroProveedor !== '' || $filtroEstado !== 'todos'): ?>
            <a href="<?= url('/articulos') ?>" class="homo-btn-limpiar" title="Limpiar filtros">✕ Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<!-- TABLA MAESTRA DE ARTÍCULOS -->
<!-- TABLA MAESTRA DE ARTÍCULOS AGRUPADA POR CATEGORÍA -->
<?php if (empty($items)): ?>
<div class="articulos-table-card">
    <div class="articulos-empty-state">
        <svg style="width: 48px; height: 48px; color: #94a3b8; margin-bottom: 12px;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">No se encontraron artículos</h3>
        <p style="font-size: 13.5px; color: #64748b; margin: 0 0 16px 0;">
            No hay artículos que coincidan con los criterios de búsqueda aplicados.
        </p>
        <button type="button" onclick="document.getElementById('btnNuevoArticulo').click();" class="btn btn-primary">
            + Crear nuevo artículo
        </button>
    </div>
</div>
<?php else: ?>
    <?php
        $gruposPorCategoria = [];
        foreach ($items as $row) {
            $art = $row['articulo'];
            $catNombre = trim($art->getEtiquetaCategoria());
            if ($catNombre === '' || strcasecmp($catNombre, 'Sin categoría') === 0 || (strcasecmp($catNombre, 'General') === 0 && empty($art->categoriaId))) {
                $catNombre = 'Sin categoría';
            }
            if (!isset($gruposPorCategoria[$catNombre])) {
                $gruposPorCategoria[$catNombre] = [];
            }
            $gruposPorCategoria[$catNombre][] = $row;
        }

        uksort($gruposPorCategoria, function ($a, $b) {
            if ($a === 'Sin categoría') return 1;
            if ($b === 'Sin categoría') return -1;
            return strcasecmp($a, $b);
        });

        foreach ($gruposPorCategoria as $catNombre => &$rowsCat) {
            usort($rowsCat, function ($a, $b) {
                return strnatcasecmp($a['articulo']->codigo, $b['articulo']->codigo);
            });
        }
        unset($rowsCat);
    ?>

    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 12px;">
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasArticulos(true)">Expandir todas</button>
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasArticulos(false)">Colapsar todas</button>
    </div>

    <?php foreach ($gruposPorCategoria as $catNombre => $rowsCat): ?>
        <?php $catHash = md5($catNombre); ?>
        <div class="articulos-table-card" style="margin-bottom: 16px; overflow: hidden; border: 1px solid #D0D5DA; border-radius: 10px; background: #ffffff;" id="card-cat-<?= $catHash ?>">
            <div class="categoria-accordion-header" onclick="toggleCategoriaArticulos('<?= $catHash ?>')">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg id="cat-arrow-<?= $catHash ?>" class="cat-header-arrow" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    <span class="cat-header-title">
                        <?= htmlspecialchars($catNombre, ENT_QUOTES) ?>
                    </span>
                </div>
                <span class="cat-header-count">
                    <?= count($rowsCat) ?> <?= count($rowsCat) === 1 ? 'artículo' : 'artículos' ?>
                </span>
            </div>

            <div id="cat-content-<?= $catHash ?>" class="cat-content-box" style="overflow-x: auto;">
                <table class="articulos-table" style="margin: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">Foto</th>
                            <th style="width: 100px;">Código</th>
                            <th>Artículo / Descripción</th>
                            <th style="width: 125px; text-align: center;">Tipo</th>
                            <th style="width: 110px; text-align: center;">Capacidades</th>
                            <th style="width: 85px; text-align: right;">Stock</th>
                            <th style="width: 95px; text-align: right;">Público</th>
                            <th style="width: 95px; text-align: right;">Empresa</th>
                            <th style="width: 75px; text-align: center;">Estado</th>
                            <th style="width: 95px; text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rowsCat as $row): ?>
                            <?php
                                $art = $row['articulo'];
                                $tipo = $art->tipoArticulo;
                            ?>
                            <tr id="row-art-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>">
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
                                <td style="white-space: nowrap;">
                                    <span class="art-code-badge" title="ID: <?= htmlspecialchars($art->id, ENT_QUOTES) ?>">
                                        <?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>
                                    </span>
                                </td>

                                <!-- ARTÍCULO / DESCRIPCIÓN -->
                                <td style="min-width: 0;">
                                    <div style="font-weight: 600; color: #0f172a; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;" title="<?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>">
                                        <?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>
                                    </div>
                                    <?php $prov = $art->getProveedorLegible(); if ($prov && $prov !== '—'): ?>
                                        <div style="font-size: 11px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; margin-top: 1px;">
                                            <?= htmlspecialchars($prov, ENT_QUOTES) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- TIPO DE ARTÍCULO -->
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($tipo === \App\Modules\Articulos\Domain\Articulo::TIPO_MATERIAL_INSUMO): ?>
                                        <span class="badge-tipo-material">Material / Insumo</span>
                                    <?php elseif ($tipo === \App\Modules\Articulos\Domain\Articulo::TIPO_PRODUCTO_TERMINADO): ?>
                                        <span class="badge-tipo-producto">Producto Terminado</span>
                                    <?php elseif ($tipo === \App\Modules\Articulos\Domain\Articulo::TIPO_SERVICIO): ?>
                                        <span class="badge-tipo-servicio">Servicio</span>
                                    <?php else: ?>
                                        <span class="badge-tipo-material"><?= htmlspecialchars($art->getTipoArticuloLegible(), ENT_QUOTES) ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- CAPACIDADES COMPACTAS -->
                                <td style="text-align: center; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: nowrap;">
                                        <?php if ($art->vendible): ?>
                                            <span class="badge-cap-compact badge-cap-vendible" title="Habilitado para comercialización">Vendible</span>
                                        <?php else: ?>
                                            <span class="badge-cap-compact badge-cap-gris" title="No comercializable directamente">Interno</span>
                                        <?php endif; ?>

                                        <?php if ($art->controlaStock): ?>
                                            <span class="badge-cap-compact badge-cap-stock" title="Controla existencias en Pañol">Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- STOCK -->
                                <td style="text-align: right; white-space: nowrap; font-family: var(--font-mono, monospace); font-size: 12.5px;">
                                    <?php if ($art->controlaStock): ?>
                                        <?php if ($row['stock_actual'] !== null): ?>
                                            <?php if ($row['stock_actual'] > 0): ?>
                                                <span data-stock-art-id="<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="font-weight: 700; color: #059669;" title="Existencias físicas en Pañol">
                                                    <?= \App\Modules\Stock\Domain\ItemStock::formatearCantidad((float)$row['stock_actual']) ?> <?= htmlspecialchars($art->unidad, ENT_QUOTES) ?>
                                                </span>
                                            <?php else: ?>
                                                <span data-stock-art-id="<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="font-weight: 700; color: #dc2626;" title="Agotado en Pañol">
                                                    0 <?= htmlspecialchars($art->unidad, ENT_QUOTES) ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;">—</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #cbd5e1;">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- PRECIO PÚBLICO -->
                                <td id="art-precio-pub-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="text-align: right; font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                    <?= htmlspecialchars($row['precio_formateado_publico'], ENT_QUOTES) ?>
                                </td>

                                <!-- PRECIO EMPRESA -->
                                <td id="art-precio-emp-<?= htmlspecialchars($art->id, ENT_QUOTES) ?>" style="text-align: right; font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 800; color: #059669; white-space: nowrap;">
                                    <?= htmlspecialchars($row['precio_formateado_empresa'], ENT_QUOTES) ?>
                                </td>

                                <!-- ESTADO -->
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($art->activo): ?>
                                        <span class="badge-art-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="badge-art-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <!-- ACCIONES -->
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 3px;">
                                        <button type="button"
                                                class="btn btn-outline btn-editar-articulo"
                                                style="padding: 3px 6px; font-size: 11px;"
                                                title="Editar artículo"
                                                data-id="<?= htmlspecialchars($art->id, ENT_QUOTES) ?>"
                                                data-codigo="<?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>"
                                                data-nombre="<?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>"
                                                data-descripcion="<?= htmlspecialchars($art->descripcion, ENT_QUOTES) ?>"
                                                data-tipo-articulo="<?= htmlspecialchars($art->tipoArticulo, ENT_QUOTES) ?>"
                                                data-costo="<?= \App\Core\Auth\Auth::isAdmin() ? htmlspecialchars((string)$art->costo, ENT_QUOTES) : '0' ?>"
                                                data-precio-publico="<?= htmlspecialchars((string)$row['precio_publico'], ENT_QUOTES) ?>"
                                                data-precio-empresa="<?= htmlspecialchars((string)$row['precio_empresa'], ENT_QUOTES) ?>"
                                                data-sku="<?= htmlspecialchars($art->sku ?? '', ENT_QUOTES) ?>"
                                                data-codigo-barras="<?= htmlspecialchars($art->codigoBarras ?? '', ENT_QUOTES) ?>"
                                                data-imagen-principal="<?= htmlspecialchars($art->imagenPrincipal ?? '', ENT_QUOTES) ?>"
                                                data-unidad="<?= htmlspecialchars($art->unidad, ENT_QUOTES) ?>"
                                                data-linea="<?= htmlspecialchars($art->linea ?? '', ENT_QUOTES) ?>"
                                                data-largo="<?= htmlspecialchars($art->largo !== null ? (string)(floor($art->largo * 1000) == $art->largo * 1000 ? (int)($art->largo * 1000) : round($art->largo * 1000, 2)) : '', ENT_QUOTES) ?>"
                                                data-ancho="<?= htmlspecialchars($art->ancho !== null ? (string)(floor($art->ancho * 1000) == $art->ancho * 1000 ? (int)($art->ancho * 1000) : round($art->ancho * 1000, 2)) : '', ENT_QUOTES) ?>"
                                                data-peso="<?= htmlspecialchars($art->peso !== null ? (string)$art->peso : '', ENT_QUOTES) ?>"
                                                data-detalle-tecnico="<?= htmlspecialchars($art->detalleTecnico ?? '', ENT_QUOTES) ?>"
                                                data-categoria-id="<?= htmlspecialchars($art->categoriaId ?? '', ENT_QUOTES) ?>"
                                                data-categoria="<?= htmlspecialchars($art->categoria ?? '', ENT_QUOTES) ?>"
                                                data-proveedor="<?= htmlspecialchars($art->proveedor ?? '', ENT_QUOTES) ?>"
                                                data-vendible="<?= $art->vendible ? '1' : '0' ?>"
                                                data-controla-stock="<?= $art->controlaStock ? '1' : '0' ?>"
                                                data-stock-actual="<?= $row['stock_actual'] !== null ? htmlspecialchars((string)$row['stock_actual'], ENT_QUOTES) : '0' ?>"
                                                data-stock-minimo="<?= $row['stock_minimo'] !== null ? htmlspecialchars((string)$row['stock_minimo'], ENT_QUOTES) : '0' ?>"
                                                data-ubicacion="<?= htmlspecialchars($row['ubicacion'] ?? '', ENT_QUOTES) ?>"
                                                data-activo="<?= $art->activo ? '1' : '0' ?>"
                                                onclick="abrirEditarArticuloDesdeBoton(this)">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline btn-toggle-estado"
                                                style="padding: 3px 6px; font-size: 11px; color: <?= $art->activo ? '#64748b' : '#059669' ?>;"
                                                title="<?= $art->activo ? 'Pausar artículo' : 'Activar artículo' ?>"
                                                data-id="<?= htmlspecialchars($art->id, ENT_QUOTES) ?>"
                                                data-codigo="<?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>"
                                                data-activo="<?= $art->activo ? '1' : '0' ?>"
                                                onclick="toggleEstadoArticulo(event, '<?= htmlspecialchars($art->id, ENT_QUOTES) ?>', '<?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>', <?= $art->activo ? 'true' : 'false' ?>)">
                                            <?php if ($art->activo): ?>
                                                <svg style="width: 13px; height: 13px; vertical-align: middle; pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6"/></svg>
                                            <?php else: ?>
                                                <svg style="width: 13px; height: 13px; vertical-align: middle; pointer-events: none;" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                            <?php endif; ?>
                                        </button>
                                        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                                            <button type="button"
                                                    class="btn btn-outline btn-eliminar-articulo"
                                                    style="padding: 3px 6px; font-size: 11px; color: #dc2626; border-color: #fecaca;"
                                                    title="Eliminar artículo definitivamente"
                                                    data-id="<?= htmlspecialchars($art->id, ENT_QUOTES) ?>"
                                                    data-codigo="<?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>"
                                                    data-nombre="<?= htmlspecialchars($art->nombre ?: $art->descripcion, ENT_QUOTES) ?>"
                                                    onclick="eliminarArticulo(event, '<?= htmlspecialchars($art->id, ENT_QUOTES) ?>', '<?= htmlspecialchars($art->codigo, ENT_QUOTES) ?>')">
                                                <svg style="width: 13px; height: 13px; pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        <?php endif; ?>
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

<!-- MODAL UNIFICADO DE ALTA / EDICIÓN -->
<?php require __DIR__ . '/partials/modal_articulo.php'; ?>

<!-- MODAL DE CONFIRMACIÓN DE ELIMINACIÓN DE ARTÍCULO -->
<div id="modalEliminarArticulo" class="articulos-modal-backdrop" style="z-index: 100005;">
    <div class="articulos-modal-card" style="max-width: 480px;">
        <div class="articulos-modal-header" style="border-bottom: 1px solid #fee2e2; background: #fff5f5;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; color: #dc2626;">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <h3 style="color: #991b1b; font-size: 16px; margin: 0;">Eliminar Artículo</h3>
            </div>
            <button type="button" class="articulos-modal-close" onclick="cerrarModalEliminarArticulo()">✕</button>
        </div>
        <div class="articulos-modal-body" style="padding: 20px;">
            <div id="boxMsgBloqueoEliminacion" style="display: none; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; font-size: 13px; line-height: 1.4;">
                <strong style="display: block; margin-bottom: 4px;">Acción no permitida:</strong>
                <span id="txtMsgBloqueoEliminacion">Este artículo posee movimientos o referencias históricas. Podés desactivarlo, pero no eliminarlo.</span>
            </div>

            <p id="txtPreguntaEliminar" style="font-size: 14px; color: #334155; margin: 0 0 12px 0;">
                ¿Deseás eliminar definitivamente el siguiente artículo del catálogo?
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Código de Artículo</div>
                <div id="txtEliminarCodigo" style="font-size: 16px; font-weight: 800; color: #0f172a; font-family: monospace;"></div>
                <div id="txtEliminarNombre" style="font-size: 13px; color: #475569; margin-top: 2px;"></div>
            </div>
            <p id="txtAvisoEliminar" style="font-size: 12px; color: #64748b; margin: 0;">
                Esta acción borrará de forma permanente el artículo y su configuración en el sistema.
            </p>
        </div>
        <div class="articulos-modal-footer" style="background: #f8fafc; display: flex; justify-content: flex-end; gap: 10px;">
            <button type="button" class="btn btn-secondary" onclick="cerrarModalEliminarArticulo()">Cancelar</button>
            <button type="button" id="btnAccionPausarDesdeModal" class="btn btn-outline" style="display: none;" onclick="ejecutarPausarDesdeModalEliminar()">Pausar Artículo</button>
            <button type="button" id="btnConfirmarEliminacionDefinitiva" class="btn" style="background: #dc2626; color: #ffffff; border: none; font-weight: 700; padding: 7px 16px;" onclick="ejecutarConfirmarEliminarArticulo()">Eliminar Definitivamente</button>
        </div>
    </div>
</div>

<style>
/* ESTILOS ESPECÍFICOS DE ARTÍCULOS */
.breadcrumb-murano {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 34px;
    padding: 7px 12px;
    background: #fff;
    border: 1px solid #D9E0E7;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(16, 24, 32, .04);
    font-size: 13px;
    color: #526173;
    margin-bottom: 24px;
}

.breadcrumb-murano a {
    color: #526173;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: color 0.15s ease;
}

.breadcrumb-murano a:hover {
    color: #101820;
}

.breadcrumb-murano .separator {
    color: #B1BAC5;
}

.breadcrumb-murano .current {
    color: #101820;
    font-weight: 600;
}
.articulos-header-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 22px;
}
.articulos-header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.articulos-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .articulos-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
.articulos-kpi-card {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px 18px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.articulos-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #f1f5f9;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.articulos-kpi-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 2px;
}
.articulos-kpi-value {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.5px;
}
.homo-filter-bar {
    background: #ffffff;
    border: 1px solid #D6DDE5;
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 20px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
.homo-filter-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.homo-search-box {
    position: relative;
    flex: 1 1 240px;
    min-width: 200px;
    max-width: 360px;
}
.homo-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    width: 15px;
    height: 15px;
    color: #94a3b8;
    pointer-events: none;
}
.homo-search-input {
    width: 100%;
    height: 38px;
    border: 1px solid #D6DDE5;
    border-radius: 7px;
    padding: 0 12px 0 36px;
    background: #ffffff;
    font-size: 13px;
    color: #0f172a;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.homo-search-input::placeholder {
    color: #94a3b8;
}
.homo-search-input:focus {
    border-color: #d97706;
    box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.12);
}
.homo-filter-select {
    height: 38px;
    border: 1px solid #D6DDE5;
    border-radius: 7px;
    background: #ffffff;
    padding: 0 34px 0 12px;
    font-size: 13px;
    color: #0f172a;
    outline: none;
    cursor: pointer;
    box-sizing: border-box;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 14px 14px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.homo-filter-select:focus {
    border-color: #d97706;
    box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.12);
}
.homo-btn-filtrar {
    height: 38px;
    padding: 0 14px;
    background: #f8fafc;
    border: 1px solid #D6DDE5;
    border-radius: 7px;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.homo-btn-filtrar:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #cbd5e1;
}
.homo-btn-limpiar {
    height: 38px;
    padding: 0 12px;
    background: #ffffff;
    border: 1px solid #D6DDE5;
    border-radius: 7px;
    color: #64748b;
    font-size: 12.5px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.homo-btn-limpiar:hover {
    background: #f8fafc;
    color: #0f172a;
}
.articulos-table-card {
    background: #ffffff;
    border: 1px solid #D0D5DA;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.categoria-accordion-header {
    background: #E3E6E9;
    border-bottom: 1px solid #D0D5DA;
    color: #101820;
    padding: 8px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    user-select: none;
    transition: background 0.15s ease;
}
.categoria-accordion-header:hover {
    background: #D9DDE1;
}
.categoria-accordion-header .cat-header-title {
    font-weight: 700;
    font-size: 13px;
    color: #101820;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.categoria-accordion-header .cat-header-arrow {
    width: 14px;
    height: 14px;
    color: #101820;
    transition: transform 0.2s ease;
    flex-shrink: 0;
}
.categoria-accordion-header .cat-header-count {
    font-size: 11px;
    font-weight: 600;
    color: #101820;
    background: rgba(0, 0, 0, 0.05);
    border: 1px solid #D0D5DA;
    padding: 1px 8px;
    border-radius: 999px;
}
.articulos-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.articulos-table th {
    background: #f8fafc;
    border-bottom: 1px solid var(--border);
    padding: 7px 10px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.articulos-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    line-height: 1.35;
    background: #ffffff;
}
.articulos-table tr:last-child td {
    border-bottom: none;
}
.articulos-table tr:hover td {
    background: #fafaf9;
}
.art-code-badge {
    display: inline-block;
    font-family: var(--font-mono, monospace);
    font-size: 11.5px;
    font-weight: 700;
    color: #0f172a;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 4px;
    border: 1px solid #e2e8f0;
}
.badge-tipo-material {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1.3;
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #bfdbfe;
}
.badge-tipo-producto {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1.3;
    background: #fdf2f8;
    color: #db2777;
    border: 1px solid #fbcfe8;
}
.badge-tipo-servicio {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1.3;
    background: #fef3c7;
    color: #d97706;
    border: 1px solid #fde68a;
}
.badge-cap-compact {
    display: inline-flex;
    align-items: center;
    padding: 1px 5px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 600;
    line-height: 1.3;
}
.badge-cap-vendible {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.badge-cap-stock {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #bfdbfe;
}
.badge-cap-gris {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
}
.badge-art-activo {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1.3;
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.badge-art-inactivo {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    line-height: 1.3;
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #cbd5e1;
}
.articulos-empty-state {
    padding: 50px 20px;
    text-align: center;
}

/* MODAL */
.articulos-modal-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.articulos-modal-card {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 680px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.05);
}
#formArticulo {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.articulos-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
    background: #ffffff;
}
.articulos-modal-header h3 {
    margin: 0;
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
}
.articulos-modal-close {
    background: none;
    border: none;
    font-size: 18px;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
    padding: 4px;
}
.articulos-modal-close:hover {
    color: #0f172a;
}
.articulos-modal-body {
    padding: 22px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
    -webkit-overflow-scrolling: touch;
}
.articulos-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    border-top: 1px solid var(--border);
    background: #f8fafc;
    border-radius: 0 0 14px 14px;
    flex-shrink: 0;
}
.field-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.field-label {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}
.field-input {
    height: 38px;
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 13.5px;
    outline: none;
    transition: border-color 0.15s;
}
.field-input:focus {
    border-color: var(--brand-primary);
}
.field-input.mono {
    font-family: var(--font-mono, monospace);
}
</style>

<script>
window.toggleCategoriaArticulos = function (catHash) {
    const box = document.getElementById('cat-content-' + catHash);
    const arrow = document.getElementById('cat-arrow-' + catHash);
    if (!box) return;
    const isHidden = box.style.display === 'none';
    box.style.display = isHidden ? 'block' : 'none';
    if (arrow) {
        arrow.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
    }
};

window.expandirTodasCategoriasArticulos = function (expandir) {
    document.querySelectorAll('.cat-content-box').forEach(function (box) {
        box.style.display = expandir ? 'block' : 'none';
    });
    document.querySelectorAll('[id^="cat-arrow-"]').forEach(function (arrow) {
        arrow.style.transform = expandir ? 'rotate(0deg)' : 'rotate(-90deg)';
    });
};

window.abrirEditarArticuloDesdeBoton = function (btn) {
    if (!btn) return;
    const ds = btn.dataset;
    const art = {
        id: ds.id || '',
        codigo: ds.codigo || '',
        sku: ds.sku || '',
        codigoBarras: ds.codigoBarras || '',
        nombre: ds.nombre || ds.descripcion || '',
        descripcion: ds.descripcion || ds.nombre || '',
        tipoArticulo: ds.tipoArticulo || 'material_insumo',
        costo: parseFloat(ds.costo || 0),
        precioPublico: parseFloat(ds.precioPublico || 0),
        precioEmpresa: parseFloat(ds.precioEmpresa || 0),
        imagenPrincipal: ds.imagenPrincipal || '',
        unidad: ds.unidad || 'u',
        linea: ds.linea || '',
        largo: ds.largo !== '' && ds.largo !== undefined ? ds.largo : null,
        ancho: ds.ancho !== '' && ds.ancho !== undefined ? ds.ancho : null,
        peso: ds.peso !== '' && ds.peso !== undefined ? ds.peso : null,
        detalleTecnico: ds.detalleTecnico || '',
        categoriaId: ds.categoriaId || '',
        categoria: ds.categoria || '',
        proveedor: ds.proveedor || '',
        vendible: ds.vendible === '1',
        controlaStock: ds.controlaStock === '1',
        ubicacion: ds.ubicacion || '',
        activo: ds.activo === '1'
    };
    if (typeof abrirModalEditarArticulo === 'function') {
        abrirModalEditarArticulo(art, parseFloat(ds.stockActual || 0), parseFloat(ds.stockMinimo || 0));
    }
};

let _articuloAEliminar = { id: '', codigo: '', nombre: '' };

window.abrirModalEliminarArticulo = function (id, codigo, nombre) {
    _articuloAEliminar = {
        id: String(id || '').trim(),
        codigo: String(codigo || id || '').trim(),
        nombre: String(nombre || '').trim()
    };
    if (!_articuloAEliminar.id) {
        alert('Identificador de artículo inválido.');
        return;
    }
    const modal = document.getElementById('modalEliminarArticulo');
    if (!modal) return;

    document.getElementById('txtEliminarCodigo').innerText = _articuloAEliminar.codigo;
    document.getElementById('txtEliminarNombre').innerText = _articuloAEliminar.nombre;
    document.getElementById('boxMsgBloqueoEliminacion').style.display = 'none';
    document.getElementById('btnAccionPausarDesdeModal').style.display = 'none';
    const btnConfirm = document.getElementById('btnConfirmarEliminacionDefinitiva');
    btnConfirm.style.display = 'inline-flex';
    btnConfirm.disabled = false;
    btnConfirm.innerText = 'Eliminar Definitivamente';
    document.getElementById('txtPreguntaEliminar').style.display = 'block';
    document.getElementById('txtAvisoEliminar').style.display = 'block';

    modal.classList.add('active');
};

window.cerrarModalEliminarArticulo = function () {
    const modal = document.getElementById('modalEliminarArticulo');
    if (modal) modal.classList.remove('active');
};

window.ejecutarConfirmarEliminarArticulo = async function () {
    const cleanId = _articuloAEliminar.id;
    if (!cleanId) return;

    const btn = document.getElementById('btnConfirmarEliminacionDefinitiva');
    btn.disabled = true;
    btn.innerText = 'Eliminando...';

    const deleteUrl = '<?= url('/articulos/') ?>' + encodeURIComponent(cleanId) + '/eliminar';
    const fd = new FormData();
    fd.append('id', cleanId);

    try {
        const res = await fetch(deleteUrl, {
            method: 'POST',
            body: fd,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        const data = await res.json().catch(() => null);

        if (res.ok && data && data.ok) {
            const row = document.getElementById('row-art-' + cleanId);
            if (row) {
                row.style.transition = 'opacity 0.25s ease';
                row.style.opacity = '0';
                setTimeout(() => row.remove(), 250);
            }
            cerrarModalEliminarArticulo();
            setTimeout(() => window.location.reload(), 300);
        } else {
            const box = document.getElementById('boxMsgBloqueoEliminacion');
            const txt = document.getElementById('txtMsgBloqueoEliminacion');
            const mensaje = (data && data.mensaje) ? data.mensaje : 'No se pudo eliminar el artículo.';
            txt.innerText = mensaje;
            box.style.display = 'block';
            btn.style.display = 'none';

            const msgLower = mensaje.toLowerCase();
            if (msgLower.includes('desactivar') || msgLower.includes('movimiento') || msgLower.includes('histórica') || msgLower.includes('historica')) {
                document.getElementById('btnAccionPausarDesdeModal').style.display = 'inline-flex';
            }
        }
    } catch (e) {
        alert('Error de conexión al procesar la eliminación: ' + e.message);
        btn.disabled = false;
        btn.innerText = 'Eliminar Definitivamente';
    }
};

window.ejecutarPausarDesdeModalEliminar = function () {
    const cleanId = _articuloAEliminar.id;
    const cod = _articuloAEliminar.codigo;
    cerrarModalEliminarArticulo();
    window.toggleEstadoArticulo(null, cleanId, cod, true);
};

window.eliminarArticulo = function (event, id, codigo) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    const cleanId = String(id || '').trim();
    const cod = String(codigo || cleanId).trim();
    let nombre = '';
    const row = document.getElementById('row-art-' + cleanId);
    if (row) {
        const btn = row.querySelector('.btn-eliminar-articulo');
        if (btn && btn.dataset.nombre) {
            nombre = btn.dataset.nombre;
        }
    }
    window.abrirModalEliminarArticulo(cleanId, cod, nombre);
};

window.toggleEstadoArticulo = function (event, id, codigo, esActivo) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    const cleanId = String(id || '').trim();
    const cod = String(codigo || cleanId).trim();
    const accion = esActivo ? 'pausar (desactivar)' : 'activar';
    if (!confirm('¿Deseás ' + accion + ' el artículo "' + cod + '"?')) {
        return;
    }

    const toggleUrl = '<?= url('/articulos/') ?>' + encodeURIComponent(cleanId) + '/estado';
    const fd = new FormData();
    fd.append('id', cleanId);

    fetch(toggleUrl, {
        method: 'POST',
        body: fd,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(async function (res) {
        let data = null;
        try {
            data = await res.json();
        } catch (e) {}

        if (res.ok && (!data || data.ok)) {
            window.location.reload();
        } else if (data && data.mensaje) {
            alert(data.mensaje);
        } else {
            window.location.reload();
        }
    })
    .catch(function () {
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = toggleUrl;
        document.body.appendChild(f);
        f.submit();
    });
};

// Delegación universal de eventos para botones
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        const btnEdit = e.target.closest('.btn-editar-articulo');
        if (btnEdit) {
            e.preventDefault();
            e.stopPropagation();
            window.abrirEditarArticuloDesdeBoton(btnEdit);
            return;
        }

        const btnDel = e.target.closest('.btn-eliminar-articulo');
        if (btnDel) {
            e.preventDefault();
            e.stopPropagation();
            window.abrirModalEliminarArticulo(btnDel.dataset.id, btnDel.dataset.codigo, btnDel.dataset.nombre);
            return;
        }

        const btnTog = e.target.closest('.btn-toggle-estado');
        if (btnTog) {
            e.preventDefault();
            e.stopPropagation();
            window.toggleEstadoArticulo(e, btnTog.dataset.id, btnTog.dataset.codigo, btnTog.dataset.activo === '1');
            return;
        }
    });
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modalDel = document.getElementById('modalEliminarArticulo');
        if (modalDel && modalDel.classList.contains('active')) {
            cerrarModalEliminarArticulo();
        }
    }
});
</script>
