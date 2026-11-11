<?php
declare(strict_types=1);

use App\Modules\Stock\Domain\ItemStock;

/** @var array<int, array{item: \App\Modules\Stock\Domain\ItemStock, articulo: ?\App\Modules\Articulos\Domain\Articulo, valor_estimado: float}> $inventario */
/** @var array{total_items: int, stock_bajo: int, sin_stock: int, valor_total_inventario: float} $metricas */
/** @var array<int, string> $categorias */
/** @var array<int, string> $proveedores */
/** @var string $busqueda */
/** @var string $catFiltro */
/** @var string $provFiltro */
/** @var string $estadoFiltro */
/** @var array<int, string> $unidades */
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
    <span class="current">Pañol / Stock</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="stock-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Pañol / Stock
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Control de materiales, accesorios e insumos del taller
        </p>
    </div>
    <div class="stock-header-actions">
        <button type="button" onclick="abrirModal('modalEntregarMaterial')" class="btn btn-secondary" style="color: #ea580c; border-color: #fed7aa;" title="Retiro de material por parte de un empleado">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <span>Retira Empleado</span>
        </button>
        <button type="button" onclick="abrirNuevoConfigurar()" class="btn btn-secondary" title="Vincular un artículo del catálogo al pañol">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span>Configurar stock</span>
        </button>
        <button type="button" onclick="abrirModal('modalMovimientoStock'); document.getElementById('mov_tipo').value='EGRESO'; actualizarTipoMovimiento();" class="btn btn-secondary" style="color:#dc2626; border-color:#fca5a5;" title="Registrar una salida directa del pañol">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
            <span>- Egreso</span>
        </button>
        <button type="button" onclick="abrirModal('modalMovimientoStock'); document.getElementById('mov_tipo').value='INGRESO'; actualizarTipoMovimiento();" class="btn btn-primary" title="Registrar un ingreso de material al pañol">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>+ Ingreso</span>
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

<!-- KPIS SUPERIORES -->
<div class="stock-kpi-grid">
    <div class="stock-kpi-card">
        <div class="stock-kpi-icon">
            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <div>
            <div class="stock-kpi-label">Artículos en Pañol</div>
            <div class="stock-kpi-value" style="color: #0f172a;"><?= number_format((float)($metricas['total_items'] ?? $metricas['total_articulos'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>

    <a href="<?= url('/stock?estado=bajo') ?>" class="stock-kpi-card" style="text-decoration:none; cursor:pointer;" title="Ver artículos con stock bajo">
        <div class="stock-kpi-icon icon-warning">
            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <div class="stock-kpi-label">Stock Bajo</div>
            <div class="stock-kpi-value" style="color: #d97706;"><?= number_format((float)($metricas['stock_bajo'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </a>

    <a href="<?= url('/stock?estado=agotado') ?>" class="stock-kpi-card" style="text-decoration:none; cursor:pointer;" title="Ver artículos sin stock">
        <div class="stock-kpi-icon icon-danger">
            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
        </div>
        <div>
            <div class="stock-kpi-label">Sin Stock (Agotado)</div>
            <div class="stock-kpi-value" style="color: #dc2626;"><?= number_format((float)($metricas['sin_stock'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </a>

    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <div class="stock-kpi-card" title="La valorización económica del pañol requiere costo de adquisición (pendiente del circuito de Compras)">
        <div class="stock-kpi-icon icon-val" style="background: #f1f5f9; color: #64748b;">
            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="stock-kpi-label">Valoración Pañol</div>
            <div class="stock-kpi-value" style="color: #64748b; font-size: 14px; font-weight: 700;">
                Pendiente (Costo compras)
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- BARRA DE FILTROS Y BÚSQUEDA -->
<form method="GET" action="<?= url('/stock') ?>" class="homo-filter-bar">
    <div class="homo-filter-controls">
        <!-- BUSCADOR -->
        <div class="homo-search-box">
            <svg class="homo-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" class="homo-search-input" placeholder="Buscar por código, SKU o descripción...">
        </div>

        <!-- CATEGORÍA -->
        <select name="categoria" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
                <?php $catNombre = is_array($cat) ? (string)($cat['nombre'] ?? $cat['etiqueta'] ?? '') : (string)$cat; ?>
                <option value="<?= htmlspecialchars($catNombre, ENT_QUOTES) ?>" <?= $catFiltro === $catNombre ? 'selected' : '' ?>>
                    <?= htmlspecialchars($catNombre, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- PROVEEDOR -->
        <select name="proveedor" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los proveedores</option>
            <?php foreach ($proveedores as $prov): ?>
                <option value="<?= htmlspecialchars($prov, ENT_QUOTES) ?>" <?= $provFiltro === $prov ? 'selected' : '' ?>>
                    <?= htmlspecialchars($prov, ENT_QUOTES) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- ESTADO -->
        <select name="estado" class="homo-filter-select" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <option value="normal" <?= $estadoFiltro === 'normal' ? 'selected' : '' ?>>Normal</option>
            <option value="bajo" <?= $estadoFiltro === 'bajo' ? 'selected' : '' ?>>Bajo</option>
            <option value="agotado" <?= $estadoFiltro === 'agotado' ? 'selected' : '' ?>>Agotado</option>
            <option value="critico" <?= $estadoFiltro === 'critico' ? 'selected' : '' ?>>⚠️ Críticos (Bajo + Agotado)</option>
        </select>

        <button type="submit" class="homo-btn-filtrar">
            Filtrar
        </button>

        <!-- ACCESO RÁPIDO CRÍTICOS -->
        <a href="<?= url('/stock?estado=critico') ?>" class="btn <?= $estadoFiltro === 'critico' ? 'btn-primary' : 'btn-secondary' ?>" style="height: 38px; display: inline-flex; align-items: center; border-radius: 7px; <?= $estadoFiltro === 'critico' ? '' : 'color:#d97706; border-color:#fcd34d;' ?>" title="Filtrar artículos que requieren reposición urgente">
            <span>⚠️ Reposición Crítica</span>
        </a>

        <?php if ($busqueda !== '' || $catFiltro !== '' || $provFiltro !== '' || $estadoFiltro !== ''): ?>
            <a href="<?= url('/stock') ?>" class="homo-btn-limpiar" title="Quitar todos los filtros">
                ✕ Limpiar
            </a>
        <?php endif; ?>
    </div>
</form>

<!-- TABLA DE INVENTARIO AGRUPADA POR CATEGORÍA -->
<?php if (empty($inventario)): ?>
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <tbody>
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 48px 20px; color: #64748b;">
                            <div style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">
                                No se encontraron artículos en el pañol
                            </div>
                            <p style="font-size: 13px; margin: 0 0 16px 0;">
                                <?php if ($busqueda !== '' || $catFiltro !== '' || $provFiltro !== '' || $estadoFiltro !== ''): ?>
                                    No hay resultados que coincidan con los filtros aplicados.
                                <?php else: ?>
                                    Todavía no hay artículos configurados en el módulo de stock.
                                <?php endif; ?>
                            </p>
                            <button type="button" onclick="abrirNuevoConfigurar()" class="btn btn-primary">
                                + Configurar primer artículo
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <?php
        $gruposPorCategoria = [];
        foreach ($inventario as $fila) {
            $art = $fila['articulo'];
            $catNombre = '';
            if ($art !== null && method_exists($art, 'getEtiquetaCategoria')) {
                $catNombre = trim($art->getEtiquetaCategoria());
            } elseif ($art !== null && !empty($art->categoria)) {
                $catNombre = trim((string)$art->categoria);
            }
            if ($catNombre === '' || strcasecmp($catNombre, 'Sin categoría') === 0 || (strcasecmp($catNombre, 'General') === 0 && empty($art?->categoriaId))) {
                $catNombre = 'Sin categoría';
            }
            if (!isset($gruposPorCategoria[$catNombre])) {
                $gruposPorCategoria[$catNombre] = [];
            }
            $gruposPorCategoria[$catNombre][] = $fila;
        }

        uksort($gruposPorCategoria, function ($a, $b) {
            if ($a === 'Sin categoría') return 1;
            if ($b === 'Sin categoría') return -1;
            return strcasecmp($a, $b);
        });

        foreach ($gruposPorCategoria as $catNombre => &$filasCat) {
            usort($filasCat, function ($a, $b) {
                $codA = $a['articulo']?->codigo ?? $a['item']->articuloId;
                $codB = $b['articulo']?->codigo ?? $b['item']->articuloId;
                return strnatcasecmp($codA, $codB);
            });
        }
        unset($filasCat);
    ?>

    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 12px;">
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasStock(true)">Expandir todas</button>
        <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 4px 10px;" onclick="expandirTodasCategoriasStock(false)">Colapsar todas</button>
    </div>

    <?php foreach ($gruposPorCategoria as $catNombre => $filasCat): ?>
        <?php $catHash = md5($catNombre); ?>
        <div class="table-card" style="margin-bottom: 16px; overflow: hidden; border: 1px solid #D0D5DA; border-radius: 10px; background: #ffffff;" id="stock-card-cat-<?= $catHash ?>">
            <div class="categoria-accordion-header" onclick="toggleCategoriaStock('<?= $catHash ?>')">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg id="stock-cat-arrow-<?= $catHash ?>" class="cat-header-arrow" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    <span class="cat-header-title">
                        <?= htmlspecialchars($catNombre, ENT_QUOTES) ?>
                    </span>
                </div>
                <span class="cat-header-count">
                    <?= count($filasCat) ?> <?= count($filasCat) === 1 ? 'artículo' : 'artículos' ?>
                </span>
            </div>

            <div id="stock-cat-content-<?= $catHash ?>" class="stock-cat-content-box" style="overflow-x: auto;">
                <table class="data-table" style="margin: 0; width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">Foto</th>
                            <th style="width: 100px; white-space: nowrap;">Código</th>
                            <th>Artículo / Descripción</th>
                            <th style="width: 85px; text-align: right; white-space: nowrap;">Stock Actual</th>
                            <th style="width: 75px; text-align: right; white-space: nowrap;">Reservado</th>
                            <th style="width: 85px; text-align: right; white-space: nowrap;">Disponible</th>
                            <th style="width: 75px; text-align: right; white-space: nowrap;">Mínimo</th>
                            <th style="width: 55px; text-align: center; white-space: nowrap;">Unidad</th>
                            <th style="width: 80px; white-space: nowrap;">Ubicación</th>
                            <th style="width: 80px; text-align: center; white-space: nowrap;">Estado</th>
                            <th style="width: 105px; text-align: right; white-space: nowrap;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filasCat as $fila): ?>
                            <?php
                                $item = $fila['item'];
                                $art = $fila['articulo'];
                                $codigo = $art?->codigo ?? $item->articuloId;
                                $descripcion = $art?->descripcion ?? 'Artículo sin ficha en catálogo';
                                $categoria = $art?->categoria ?? '—';
                                $proveedor = $art?->proveedor;
                                $estado = $item->getEstado();
                                $disponible = $item->getStockDisponible();
                            ?>
                            <tr>
                                <!-- FOTO -->
                                <td style="text-align: center; vertical-align: middle; padding: 4px; width: 44px;">
                                    <?php
                                        $imgSrc = null;
                                        if (!empty($art?->imagenPrincipal)) {
                                            $imgSrc = url($art->imagenPrincipal);
                                        } elseif (!empty($item->articuloId)) {
                                            static $artSvcStock = null;
                                            if ($artSvcStock === null && class_exists('\App\Modules\Articulos\Services\ArticulosService')) {
                                                $artSvcStock = new \App\Modules\Articulos\Services\ArticulosService();
                                            }
                                            if ($artSvcStock !== null) {
                                                $artObj = $artSvcStock->obtenerPorId($item->articuloId);
                                                if (!empty($artObj?->imagenPrincipal)) {
                                                    $imgSrc = url($artObj->imagenPrincipal);
                                                }
                                            }
                                        }
                                    ?>
                                    <?php if (!empty($imgSrc)): ?>
                                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES) ?>" alt="" style="width: 34px; height: 34px; object-fit: cover; border-radius: 4px; border: 1px solid #e2e8f0; display: block; margin: 0 auto;">
                                    <?php else: ?>
                                        <div style="width: 34px; height: 34px; border-radius: 4px; background: #f8fafc; border: 1px solid #e2e8f0; color: #94a3b8; display: inline-flex; align-items: center; justify-content: center; margin: 0 auto;" title="Sin imagen">
                                            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- CÓDIGO -->
                                <td style="white-space: nowrap;">
                                    <a href="<?= url('/stock/item/' . rawurlencode($item->id)) ?>" class="mono" style="font-weight: 700; font-size: 12.5px; color: var(--brand-primary); text-decoration: none;">
                                        <?= htmlspecialchars($codigo, ENT_QUOTES) ?>
                                    </a>
                                </td>

                                <!-- ARTÍCULO / DESCRIPCIÓN -->
                                <td style="min-width: 0;">
                                    <div style="font-weight: 600; color: #0f172a; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;" title="<?= htmlspecialchars($descripcion, ENT_QUOTES) ?>">
                                        <a href="<?= url('/stock/item/' . rawurlencode($item->id)) ?>" style="color: inherit; text-decoration: none;">
                                            <?= htmlspecialchars($descripcion, ENT_QUOTES) ?>
                                        </a>
                                    </div>
                                    <?php if (!empty($proveedor)): ?>
                                        <div style="font-size: 11px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; margin-top: 1px;">
                                            <?= htmlspecialchars($proveedor, ENT_QUOTES) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- STOCK ACTUAL -->
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 700; font-size: 13.5px; color: #0f172a; white-space: nowrap;">
                                    <?= ItemStock::formatearCantidad($item->stockActual) ?>
                                </td>

                                <!-- RESERVADO -->
                                <td style="text-align: right; font-family: var(--font-mono); font-size: 12.5px; color: #64748b; white-space: nowrap;">
                                    <?= ItemStock::formatearCantidad($item->stockReservado) ?>
                                </td>

                                <!-- DISPONIBLE -->
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; font-size: 13.5px; color: <?= $disponible <= 0 ? '#dc2626' : ($item->esBajoStock() ? '#d97706' : '#059669') ?>; white-space: nowrap;">
                                    <?= ItemStock::formatearCantidad($disponible) ?>
                                </td>

                                <!-- MÍNIMO -->
                                <td style="text-align: right; font-family: var(--font-mono); font-size: 12.5px; color: #64748b; white-space: nowrap;">
                                    <?= ItemStock::formatearCantidad($item->stockMinimo) ?>
                                </td>

                                <!-- UNIDAD -->
                                <td style="text-align: center; font-size: 11.5px; color: #475569; white-space: nowrap;">
                                    <span style="background: #f1f5f9; padding: 1px 6px; border-radius: 4px; font-weight: 600;">
                                        <?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?>
                                    </span>
                                </td>

                                <!-- UBICACIÓN -->
                                <td style="white-space: nowrap;">
                                    <?php if (!empty($item->ubicacion)): ?>
                                        <span class="mono" style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 1px 5px; border-radius: 4px; font-size: 11px; font-weight: 600; color: #334155;">
                                            <?= htmlspecialchars((string)$item->ubicacion, ENT_QUOTES) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #cbd5e1;">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- ESTADO -->
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($estado === 'NORMAL'): ?>
                                        <span class="badge-stock-normal">
                                            <span class="stock-dot"></span> Normal
                                        </span>
                                    <?php elseif ($estado === 'BAJO'): ?>
                                        <span class="badge-stock-bajo">
                                            <span class="stock-dot"></span> Bajo
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-stock-agotado">
                                            <span class="stock-dot"></span> Agotado
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- ACCIONES -->
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 3px;">
                                        <!-- INGRESO (+) -->
                                        <button type="button"
                                            onclick="abrirMovimientoParaItem('<?= htmlspecialchars((string)$item->id, ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$codigo, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)$descripcion), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>, '<?= htmlspecialchars((string)$item->unidadStock, ENT_QUOTES) ?>', 'INGRESO')"
                                            class="stock-btn-action action-inbound"
                                            title="Registrar Ingreso (+)">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        </button>

                                        <!-- EGRESO (-) -->
                                        <button type="button"
                                            onclick="abrirMovimientoParaItem('<?= htmlspecialchars((string)$item->id, ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$codigo, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)$descripcion), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>, '<?= htmlspecialchars((string)$item->unidadStock, ENT_QUOTES) ?>', 'EGRESO')"
                                            class="stock-btn-action action-outbound"
                                            title="Registrar Egreso (-)">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                                        </button>

                                        <!-- CONFIGURAR -->
                                        <button type="button"
                                            onclick="abrirConfigurarParaArticulo('<?= htmlspecialchars((string)($item->articuloId ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$codigo, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)$descripcion), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$item->unidadStock, ENT_QUOTES) ?>', <?= (float)$item->stockMinimo ?>, '<?= htmlspecialchars(addslashes((string)($item->ubicacion ?? '')), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>)"
                                            class="stock-btn-action"
                                            title="Configurar existencias, ubicación o stock mínimo">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        <!-- KARDEX -->
                                        <a href="<?= url('/stock/item/' . rawurlencode($item->id)) ?>"
                                            class="stock-btn-action"
                                            style="text-decoration: none;"
                                            title="Ver Kardex completo e historial">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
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

<!-- MODAL: REGISTRAR MOVIMIENTO DE STOCK -->
<div id="modalMovimientoStock" class="stock-modal-backdrop">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: var(--brand-primary);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Registrar Movimiento de Stock</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModal('modalMovimientoStock')">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="<?= url('/stock/movimiento') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="item_stock_id" id="mov_item_stock_id" value="">

            <div class="stock-modal-body">
                <!-- Ítem seleccionado -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Artículo</div>
                    <div id="mov_item_display" style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                        Seleccione un ítem
                    </div>
                    <div style="display: flex; gap: 6px; font-size: 12px; color: #475569; margin-top: 4px;">
                        <span>Saldo actual:</span>
                        <strong id="mov_stock_actual_display" class="mono" style="color: #0f172a;">—</strong>
                    </div>
                </div>

                <!-- Tipo de Movimiento -->
                <div class="stock-field-group">
                    <label class="stock-field-label" for="mov_tipo">Tipo de Operación *</label>
                    <select name="tipo" id="mov_tipo" class="stock-field-select" onchange="actualizarTipoMovimiento()" required>
                        <option value="INGRESO">INGRESO (+ Suma existencias)</option>
                        <option value="EGRESO">EGRESO (- Resta existencias)</option>
                        <option value="AJUSTE_POSITIVO">AJUSTE POSITIVO (+ Suma existencias)</option>
                        <option value="AJUSTE_NEGATIVO">AJUSTE NEGATIVO (- Resta existencias)</option>
                    </select>
                </div>

                <!-- Cantidad -->
                <div class="stock-field-group">
                    <label class="stock-field-label" for="mov_cantidad">Cantidad *</label>
                    <input type="number" step="1" min="1" name="cantidad" id="mov_cantidad" class="stock-field-input mono" placeholder="1" required>
                    <span class="stock-field-hint">Ingrese una cantidad entera positiva; el tipo de movimiento determinará la suma o resta.</span>
                </div>

                <!-- Motivo -->
                <div class="stock-field-group">
                    <label class="stock-field-label" for="mov_motivo">Motivo de la operación *</label>
                    <input type="text" name="motivo" id="mov_motivo" class="stock-field-input" placeholder="Ej: Recepción de proveedor, Entrega a taller, Inventario inicial..." required>
                </div>

                <!-- Referencia Arquitectónica Opcional (Presupuestos, Ventas, Remito) -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="mov_ref_tipo">Tipo Referencia</label>
                        <select name="referencia_tipo" id="mov_ref_tipo" class="stock-field-select">
                            <option value="">Sin referencia</option>
                            <option value="presupuesto">Presupuesto</option>
                            <option value="orden_trabajo">Orden de Trabajo</option>
                            <option value="remito">Remito</option>
                            <option value="factura">Factura</option>
                            <option value="taller">Taller / Interno</option>
                        </select>
                    </div>
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="mov_ref_id">Nº / ID Referencia</label>
                        <input type="text" name="referencia_id" id="mov_ref_id" class="stock-field-input mono" placeholder="Ej: 95288">
                    </div>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="mov_ref_texto">Detalle / Cliente / Obra (opcional)</label>
                    <input type="text" name="referencia_texto" id="mov_ref_texto" class="stock-field-input" placeholder="Ej: Obra UCES Centro">
                </div>
            </div>

            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalMovimientoStock')">Cancelar</button>
                <button type="submit" id="mov_btn_submit" class="btn btn-primary">Registrar Movimiento</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CONFIGURAR STOCK DE UN ARTÍCULO -->
<div id="modalConfigurarStock" class="stock-modal-backdrop">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: var(--brand-primary);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                <span>Configurar Stock de Artículo</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModal('modalConfigurarStock')">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="<?= url('/stock/configurar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="articulo_id" id="cfg_articulo_id" value="">

            <div class="stock-modal-body">
                <!-- Buscador de Artículo Maestro -->
                <div class="stock-field-group" style="position: relative;">
                    <label class="stock-field-label" for="cfg_articulo_search">Artículo del Catálogo Maestro *</label>
                    <input type="text" id="cfg_articulo_search" class="stock-field-input" placeholder="Escriba código o nombre para buscar..." autocomplete="off" required>
                    <div id="cfg_articulos_dropdown" class="articulos-dropdown-results"></div>
                    <span class="stock-field-hint">Seleccione un artículo existente de la Lista de Precios. El catálogo maestro no se duplicará.</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <!-- Unidad de Medida -->
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="cfg_unidad_stock">Unidad de Stock *</label>
                        <select name="unidad_stock" id="cfg_unidad_stock" class="stock-field-select" required>
                            <?php foreach ($unidades as $clave => $etiqueta): ?>
                                <option value="<?= htmlspecialchars((string)$clave, ENT_QUOTES) ?>"><?= htmlspecialchars((string)$etiqueta, ENT_QUOTES) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Stock Mínimo -->
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="cfg_stock_minimo">Stock Mínimo *</label>
                        <input type="number" step="1" min="0" name="stock_minimo" id="cfg_stock_minimo" class="stock-field-input mono" value="0" required>
                    </div>
                </div>

                <!-- Ubicación Física en Taller -->
                <div class="stock-field-group">
                    <label class="stock-field-label" for="cfg_ubicacion">Ubicación Física en Taller</label>
                    <input type="text" name="ubicacion" id="cfg_ubicacion" class="stock-field-input" placeholder="Ej: A-03, Estante 2, Caballete Central...">
                </div>

                <!-- Stock Actual / Existencias en Pañol -->
                <div id="cfg_fila_stock_actual" class="stock-field-group">
                    <label class="stock-field-label" for="cfg_stock_actual">Stock Actual / Existencias Físicas *</label>
                    <input type="number" step="1" min="0" name="stock_actual" id="cfg_stock_actual" class="stock-field-input mono" value="0" required>
                    <span class="stock-field-hint">Cantidad física real en taller. Al guardar o modificar se registra automáticamente el movimiento auditable en el Kardex.</span>
                </div>
            </div>

            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalConfigurarStock')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Configuración</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: ENTREGAR MATERIAL A EMPLEADO / OBRA -->
<div id="modalEntregarMaterial" class="stock-modal-backdrop">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: #ea580c;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                <span>Entregar Material a Empleado / Obra</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModal('modalEntregarMaterial')">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="<?= url('/stock/entregar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <div class="stock-modal-body">
                <div style="background: #fff7ed; border: 1px solid #ffedd5; border-radius: 8px; padding: 10px 14px; font-size: 12.5px; color: #9a3412;">
                    Registra egreso de Pañol con imputación directa al empleado y a la obra para control de consumo.
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="ent_empleado">Empleado que retira *</label>
                        <input type="text" name="empleado" id="ent_empleado" class="stock-field-input" placeholder="Ej: Juan Gómez" required>
                    </div>

                    <div class="stock-field-group">
                        <label class="stock-field-label" for="ent_obra">Obra / Trabajo destino</label>
                        <input type="text" name="obra" id="ent_obra" class="stock-field-input" placeholder="Ej: Hotel República">
                    </div>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="ent_item_stock_id">Material / Insumo *</label>
                    <select name="item_stock_id" id="ent_item_stock_id" class="stock-field-select" required>
                        <option value="">Seleccione un material del pañol...</option>
                        <?php foreach ($inventario as $inv): ?>
                            <option value="<?= htmlspecialchars($inv['item']->id, ENT_QUOTES) ?>">
                                <?= htmlspecialchars($inv['codigo'], ENT_QUOTES) ?> &bull; <?= htmlspecialchars($inv['descripcion'], ENT_QUOTES) ?> (Disp: <?= ItemStock::formatearCantidad($inv['stock_disponible']) ?> <?= htmlspecialchars($inv['item']->unidadStock, ENT_QUOTES) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="ent_cantidad">Cantidad a entregar *</label>
                    <input type="number" step="1" min="1" name="cantidad" id="ent_cantidad" class="stock-field-input mono" placeholder="1" required>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="ent_observacion">Observaciones (opcional)</label>
                    <input type="text" name="observacion" id="ent_observacion" class="stock-field-input" placeholder="Detalle de retiro o lote...">
                </div>
            </div>

            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalEntregarMaterial')">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="background:#ea580c; border-color:#ea580c;">Confirmar Entrega</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: DEVOLVER MATERIAL SOBRANTE DE OBRA -->
<div id="modalDevolverMaterial" class="stock-modal-backdrop">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: #0284c7;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                <span>Devolución de Sobrante de Obra al Pañol</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModal('modalDevolverMaterial')">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="<?= url('/stock/devolver') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <div class="stock-modal-body">
                <div style="background: #f0f9ff; border: 1px solid #e0f2fe; border-radius: 8px; padding: 10px 14px; font-size: 12.5px; color: #0369a1;">
                    Reintegra sobrantes al stock disponible del pañol y reduce el consumo neto registrado para la obra.
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="dev_empleado">Empleado que devuelve *</label>
                        <input type="text" name="empleado" id="dev_empleado" class="stock-field-input" placeholder="Ej: Juan Gómez" required>
                    </div>

                    <div class="stock-field-group">
                        <label class="stock-field-label" for="dev_obra">Obra de procedencia</label>
                        <input type="text" name="obra" id="dev_obra" class="stock-field-input" placeholder="Ej: Hotel República">
                    </div>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="dev_item_stock_id">Material devuelto *</label>
                    <select name="item_stock_id" id="dev_item_stock_id" class="stock-field-select" required>
                        <option value="">Seleccione el material devuelto...</option>
                        <?php foreach ($inventario as $inv): ?>
                            <option value="<?= htmlspecialchars($inv['item']->id, ENT_QUOTES) ?>">
                                <?= htmlspecialchars($inv['codigo'], ENT_QUOTES) ?> &bull; <?= htmlspecialchars($inv['descripcion'], ENT_QUOTES) ?> (Actual: <?= ItemStock::formatearCantidad($inv['stock_actual']) ?> <?= htmlspecialchars($inv['item']->unidadStock, ENT_QUOTES) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="dev_cantidad">Cantidad devuelta *</label>
                    <input type="number" step="1" min="1" name="cantidad" id="dev_cantidad" class="stock-field-input mono" placeholder="1" required>
                </div>

                <div class="stock-field-group">
                    <label class="stock-field-label" for="dev_observacion">Motivo / Estado del sobrante</label>
                    <input type="text" name="observacion" id="dev_observacion" class="stock-field-input" placeholder="Ej: Sobrante sin usar, material intacto...">
                </div>
            </div>

            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalDevolverMaterial')">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="background:#0284c7; border-color:#0284c7;">Registrar Devolución</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.STOCK_API_ARTICULOS_URL = '<?= url('/stock/api/articulos') ?>';

    window.toggleCategoriaStock = function (catHash) {
        const box = document.getElementById('stock-cat-content-' + catHash);
        const arrow = document.getElementById('stock-cat-arrow-' + catHash);
        if (!box) return;
        const isHidden = box.style.display === 'none';
        box.style.display = isHidden ? 'block' : 'none';
        if (arrow) {
            arrow.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
        }
    };

    window.expandirTodasCategoriasStock = function (expandir) {
        document.querySelectorAll('.stock-cat-content-box').forEach(function (box) {
            box.style.display = expandir ? 'block' : 'none';
        });
        document.querySelectorAll('[id^="stock-cat-arrow-"]').forEach(function (arrow) {
            arrow.style.transform = expandir ? 'rotate(0deg)' : 'rotate(-90deg)';
        });
    };
</script>

