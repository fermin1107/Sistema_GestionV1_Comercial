<?php
declare(strict_types=1);

/** @var array<string, mixed> $kpis */
/** @var array<int, array{id: string, nombre: string, cuit: ?string}> $clientesRecientes */
/** @var array<string, string> $formasPago */
/** @var array<string, string> $estadosPago */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<div class="ventas-pos-container" id="ventasPosApp">
    <!-- ENCABEZADO SUPERIOR ESTILO COTIZADOR -->
    <div class="ventas-header-bar">
        <div class="ventas-header-left">
            <div class="brand-block">
                <div class="brand-title-row">
                    <span class="brand-main"><?= htmlspecialchars((string)company('nombre_comercial', 'Murano'), ENT_QUOTES) ?><span class="brand-accent">V2</span></span>
                </div>
                <span class="brand-subtitle"><?= htmlspecialchars((string)company('rubro_o_lema', 'SISTEMA PARA CARPINTERÍA DE ALUMINIO Y VIDRIOS'), ENT_QUOTES) ?></span>
            </div>

            <div class="header-divider"></div>

            <div class="page-title-block">
                <div class="page-title-row">
                    <h1 class="page-title">Ventas &bull; Mostrador</h1>
                    <span class="pill-badge pill-badge-orange">NUEVA VENTA</span>
                </div>
                <p class="page-subtitle">
                    Venta directa de mostrador &bull; descuento automático de stock público al confirmar.
                </p>
            </div>
        </div>

        <div class="ventas-header-actions">
            <a href="<?= url('/ventas') ?>" class="btn btn-primary">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Nueva venta</span>
            </a>
            <a href="<?= url('/ventas/historial') ?>" class="btn-pill-light">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Historial de ventas</span>
            </a>
        </div>
    </div>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($flashSuccess)): ?>
        <div class="ventas-flash-alert ventas-flash-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="ventas-flash-alert ventas-flash-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span><?= htmlspecialchars($flashError, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <!-- KPIS SUPERIORES -->
    <div class="ventas-kpi-grid">
        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
        <!-- VENTAS DEL DÍA -->
        <div class="ventas-kpi-card">
            <div class="ventas-kpi-icon icon-amber">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div>
                <div class="ventas-kpi-label">Ventas del día</div>
                <div class="ventas-kpi-val-row">
                    <span class="ventas-kpi-val"><?= htmlspecialchars($kpis['ventas_hoy_formateado'] ?? '$ 0', ENT_QUOTES) ?></span>
                    <?php if (!empty($kpis['variacion_monto_ayer'])): ?>
                        <span class="ventas-kpi-badge">&#8599; <?= (float)$kpis['variacion_monto_ayer'] ?>%</span>
                    <?php endif; ?>
                </div>
                <div class="ventas-kpi-sub">vs. día anterior</div>
            </div>
        </div>

        <!-- TICKETS -->
        <div class="ventas-kpi-card">
            <div class="ventas-kpi-icon icon-orange">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <div class="ventas-kpi-label">Tickets</div>
                <div class="ventas-kpi-val-row">
                    <span class="ventas-kpi-val"><?= (int)($kpis['ventas_hoy_tickets'] ?? 0) ?></span>
                    <?php if (!empty($kpis['variacion_tickets_ayer'])): ?>
                        <span class="ventas-kpi-badge">&#8599; <?= (float)$kpis['variacion_tickets_ayer'] ?>%</span>
                    <?php endif; ?>
                </div>
                <div class="ventas-kpi-sub">vs. día anterior</div>
            </div>
        </div>

        <!-- PENDIENTES DE COBRO -->
        <div class="ventas-kpi-card">
            <div class="ventas-kpi-icon icon-clock">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="ventas-kpi-label">Pendientes de cobro</div>
                <span class="ventas-kpi-val is-warning"><?= htmlspecialchars($kpis['pendientes_formateado'] ?? '$ 0', ENT_QUOTES) ?></span>
                <div class="ventas-kpi-sub"><?= (int)($kpis['pendientes_tickets'] ?? 0) ?> tickets</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- STOCK CRÍTICO -->
        <a href="<?= url('/stock?estado=critico') ?>" class="ventas-kpi-card" style="text-decoration:none; cursor:pointer;" title="Ver artículos críticos en Pañol / Stock">
            <div class="ventas-kpi-icon icon-danger">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <div class="ventas-kpi-label">Stock crítico</div>
                <span class="ventas-kpi-val is-danger"><?= (int)($kpis['stock_critico_total'] ?? 0) ?></span>
                <div class="ventas-kpi-sub">productos</div>
            </div>
        </a>
    </div>

    <!-- TPV GRID: COLUMNA OPERATIVA (SECTOR A + B) + RESUMEN Y COBRO (SECTOR C + D) -->
    <div class="tpv-grid-container">

        <!-- COLUMNA IZQUIERDA: SECTOR A (CLIENTE) + SECTOR B (PRODUCTOS Y CARRITO) -->
        <div class="tpv-left-col">

            <!-- SECTOR A: CLIENTE & CONDICIÓN DE IVA -->
            <div class="tpv-card">
                <div class="tpv-card-header">
                    <div class="tpv-card-header-left">
                        <span class="sector-badge">SECTOR A</span>
                        <h2 class="tpv-card-title">Cliente &amp; Condición de IVA</h2>
                    </div>
                    <a href="<?= url('/clientes/nuevo') ?>" target="_blank" class="btn-pill-light tpv-btn-header-sm">
                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span>Nuevo cliente</span>
                    </a>
                </div>

                <div class="tpv-client-grid">
                    <!-- BUSCADOR AUTOCOMPLETE CLIENTE -->
                    <div class="tpv-field-rel">
                        <label class="tpv-label-dark" for="tpv_cliente_search">Cliente</label>
                        <div class="tpv-input-icon-wrap">
                            <input type="text" id="tpv_cliente_search" class="tpv-search-input tpv-input-compact" value="Consumidor final" autocomplete="off" placeholder="Buscar cliente por nombre o CUIT...">
                            <svg class="tpv-input-icon-left" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <button type="button" id="tpv_btn_clear_cliente" class="tpv-clear-btn" onclick="limpiarCliente()" title="Restablecer a Consumidor final">
                                &times;
                            </button>
                        </div>
                        <div id="tpv_cliente_dropdown" class="tpv-dropdown-results" style="max-height: 280px;"></div>
                    </div>

                    <!-- CONDICIÓN DE IVA -->
                    <div>
                        <label class="tpv-label-dark" for="tpv_cliente_condicion_iva">Condición de IVA</label>
                        <select id="tpv_cliente_condicion_iva" class="tpv-select-dark">
                            <option value="Consumidor Final" selected>Consumidor Final</option>
                            <option value="Responsable Inscripto">Resp. Inscripto</option>
                            <option value="Monotributo">Monotributo</option>
                            <option value="Exento">Exento</option>
                            <option value="No Responsable">No Responsable</option>
                        </select>
                    </div>

                    <!-- ALÍCUOTA IVA -->
                    <div>
                        <label class="tpv-label-dark" for="tpv_iva_porcentaje">Alícuota IVA</label>
                        <select id="tpv_iva_porcentaje" class="tpv-select-dark">
                            <option value="21" selected>IVA 21%</option>
                            <option value="10.5">IVA 10.5%</option>
                            <option value="0">IVA 0% (Exento)</option>
                        </select>
                    </div>
                </div>

                <!-- CHIP / DETALLE DE CLIENTE REGISTRADO SELECCIONADO -->
                <div id="tpv_cliente_badge_info" class="tpv-cliente-badge-info" style="display: none;">
                    <div class="tpv-cliente-badge-left">
                        <span id="tpv_badge_nombre" class="tpv-cliente-badge-name">Cliente</span>
                        <span id="tpv_badge_cuit" class="mono tpv-cliente-badge-cuit">CUIT: —</span>
                    </div>
                    <span id="tpv_badge_condicion" class="tpv-cliente-badge-cond">Consumidor Final</span>
                </div>
            </div>

            <!-- SECTOR B: AGREGAR PRODUCTOS & CARRITO -->
            <div class="tpv-card">
                <div class="tpv-card-header">
                    <div class="tpv-card-header-left">
                        <span class="sector-badge">SECTOR B</span>
                        <h2 class="tpv-card-title">Agregar Productos &amp; Carrito</h2>
                    </div>
                </div>

                <!-- BUSCADOR CON SCANNER -->
                <div class="tpv-search-box">
                    <svg class="tpv-search-icon-left" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="tpv_search_input" class="tpv-search-input" placeholder="Buscar producto, código o categoría... (soporta lector de código de barras)" autocomplete="off">
                    <svg class="tpv-search-icon-right" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <div id="tpv_dropdown_results" class="tpv-dropdown-results"></div>
                </div>

                <!-- TABLA DE ITEMS EN CARRITO -->
                <div class="tpv-items-list-container">
                    <table class="tpv-cart-table">
                        <thead>
                            <tr>
                                <th>Artículo</th>
                                <th style="text-align: center; width: 74px;">Stock</th>
                                <th style="text-align: center; width: 96px;">Cant.</th>
                                <th style="text-align: right; width: 92px;">Precio</th>
                                <th style="text-align: right; width: 100px;">Subtotal</th>
                                <th style="width: 34px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tpv_cart_tbody">
                            <tr id="tpv_cart_empty">
                                <td colspan="6" class="tpv-cart-empty-cell">
                                    <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    <span>No hay productos cargados en el carrito de venta. Busque un artículo arriba para comenzar.</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER DE CARRITO -->
                <div class="tpv-cart-footer">
                    <button type="button" id="tpv_btn_vaciar" class="btn tpv-btn-vaciar" disabled>
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Vaciar lista</span>
                    </button>
                    <button type="button" onclick="abrirModalProductoManual()" class="btn-pill-light">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Agregar producto manualmente</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: SECTOR C (RESUMEN) + SECTOR D (COBRO Y CONFIRMACIÓN) -->
        <div class="tpv-right-col">

            <!-- SECTOR C: RESUMEN DE VENTA -->
            <div class="tpv-card">
                <div class="tpv-card-header">
                    <div class="tpv-card-header-left">
                        <span class="sector-badge">SECTOR C</span>
                        <h2 class="tpv-card-title">Resumen de Venta</h2>
                    </div>
                </div>

                <div class="tpv-fiscal-box">
                    <!-- SUBTOTAL -->
                    <div class="tpv-summary-row">
                        <span>Subtotal <span id="tpv_resumen_items_count" class="tpv-summary-muted">(0 ítems)</span></span>
                        <strong id="tpv_resumen_subtotal" class="mono tpv-summary-val">$ 0,00</strong>
                    </div>

                    <!-- DESCUENTO EN EFECTIVO (CONSUMIDOR FINAL) -->
                    <div class="tpv-summary-row">
                        <span id="tpv_descuento_label" title="Descuento aplicable únicamente para pago en efectivo a Consumidor Final">Descuento efectivo</span>
                        <div class="tpv-discount-ctrl">
                            <div class="tpv-discount-input-wrap">
                                <span class="tpv-discount-prefix">%</span>
                                <input type="number" id="tpv_descuento_valor" class="mono tpv-discount-input" min="0" max="100" step="1" value="0" title="Porcentaje de descuento en efectivo para Consumidor Final">
                            </div>
                            <strong id="tpv_resumen_descuento_monto" class="mono tpv-discount-amount">$ 0,00</strong>
                        </div>
                    </div>

                    <!-- DISCRIMINACIÓN IVA -->
                    <div class="tpv-summary-row is-sub">
                        <span>Neto gravado:</span>
                        <span id="tpv_resumen_neto" class="mono tpv-summary-subval">$ 0,00</span>
                    </div>
                    <div class="tpv-summary-row is-sub" style="margin-bottom: 0;">
                        <span id="tpv_resumen_iva_label">IVA (21%):</span>
                        <span id="tpv_resumen_iva_monto" class="mono tpv-summary-subval">$ 0,00</span>
                    </div>
                </div>

                <!-- TOTAL DESTACADO -->
                <div class="total-highlight-banner">
                    <span class="total-label">TOTAL VENTA</span>
                    <span id="tpv_resumen_total" class="mono total-amount">$ 0,00</span>
                </div>
            </div>

            <!-- SECTOR D: COBRO Y CONFIRMACIÓN -->
            <div class="tpv-card">
                <div class="tpv-card-header">
                    <div class="tpv-card-header-left">
                        <span class="sector-badge">SECTOR D</span>
                        <h2 class="tpv-card-title">Cobro y Confirmación</h2>
                    </div>
                </div>

                <!-- FORMA DE PAGO -->
                <div class="tpv-pay-block">
                    <label class="tpv-label-dark tpv-label-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Forma de pago</span>
                    </label>
                    <div class="tpv-payment-grid">
                        <button type="button" class="tpv-payment-btn active" data-forma="efectivo">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Efectivo</span>
                        </button>
                        <button type="button" class="tpv-payment-btn" data-forma="transferencia">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                            <span>Transferencia</span>
                        </button>
                        <button type="button" class="tpv-payment-btn" data-forma="debito">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            <span>Débito</span>
                        </button>
                        <button type="button" class="tpv-payment-btn" data-forma="credito">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            <span>Crédito</span>
                        </button>
                        <button type="button" class="tpv-payment-btn full-width is-mercadopago" data-forma="mercadopago">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v5.5z"/></svg>
                            <span>Mercado Pago</span>
                        </button>
                    </div>
                </div>

                <!-- ESTADO DE PAGO -->
                <div class="tpv-pay-block">
                    <label class="tpv-label-dark tpv-label-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Estado de pago</span>
                    </label>
                    <div class="tpv-status-toggle">
                        <button type="button" class="tpv-status-btn active-pagado" data-estado="pagado">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Pagado</span>
                        </button>
                        <button type="button" class="tpv-status-btn" data-estado="pendiente">
                            <span class="tpv-status-dot"></span>
                            <span>Pendiente</span>
                        </button>
                    </div>
                </div>

                <!-- BOTÓN CONFIRMAR VENTA -->
                <button type="button" id="tpv_btn_confirmar" class="tpv-btn-confirm" disabled>
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Confirmar venta</span>
                </button>

                <!-- LEYENDA INFORMATIVA -->
                <div class="tpv-confirm-hint">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>El stock público se descuenta al confirmar la venta.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: AGREGAR PRODUCTO MANUALMENTE -->
<div id="modalItemManual" class="stock-modal-backdrop" style="display: none;">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: #F28C00;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Agregar Producto Manual</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModalProductoManual()">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="stock-modal-body">
            <div class="stock-field-group">
                <label class="stock-field-label" for="manual_desc">Descripción del producto / servicio *</label>
                <input type="text" id="manual_desc" class="stock-field-input" placeholder="Ej: Flete especial taller, Pegado de espejo..." required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div class="stock-field-group">
                    <label class="stock-field-label" for="manual_precio">Precio Unitario ($) *</label>
                    <input type="number" step="0.01" min="0.01" id="manual_precio" class="stock-field-input mono" placeholder="0.00" required>
                </div>
                <div class="stock-field-group">
                    <label class="stock-field-label" for="manual_cant">Cantidad *</label>
                    <input type="number" step="1" min="1" id="manual_cant" class="stock-field-input mono" value="1" required>
                </div>
            </div>
            <div style="font-size: 11.5px; color: #64748b;">
                ℹ Los productos manuales se registran en el ticket pero no descuentan stock del taller.
            </div>
        </div>
        <div class="stock-modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModalProductoManual()">Cancelar</button>
            <button type="button" class="btn btn-primary" onclick="guardarItemManual()">Agregar al carrito</button>
        </div>
    </div>
</div>

<script>
    window.VENTAS_API_PRODUCTOS_URL = '<?= url('/ventas/api/productos') ?>';
    window.VENTAS_API_CLIENTES_URL = '<?= url('/ventas/api/clientes') ?>';
    window.VENTAS_CONFIRMAR_URL = '<?= url('/ventas/confirmar') ?>';
    window.VENTAS_BASE_URL = '<?= url('/ventas') ?>';
    window.VENTAS_DESCUENTO_EFECTIVO_DEFAULT = <?= json_encode((float)($descuentoEfectivoDefault ?? company('ventas.descuento_efectivo_consumidor_final', 0.0))) ?>;
    window.CSRF_TOKEN = '<?= \App\Core\Security\Csrf::token() ?>';
</script>
