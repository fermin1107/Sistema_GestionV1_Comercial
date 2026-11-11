<?php
declare(strict_types=1);

/** @var array<string, mixed> $kpis */
/** @var array<int, array{id: string, nombre: string, cuit: ?string}> $clientesRecientes */
/** @var array<string, string> $formasPago */
/** @var array<string, string> $estadosPago */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<!-- HEADER DEL MÓDULO -->
<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.4px;">
            Ventas
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Venta directa de mostrador &bull; descuento automático de stock público al confirmar.
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 10px;">
        <a href="<?= url('/ventas') ?>" class="btn btn-primary" style="height: 40px; padding: 0 18px;">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>+ Nueva venta</span>
        </a>
        <a href="<?= url('/ventas/historial') ?>" class="btn btn-secondary" style="height: 40px; padding: 0 16px;">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Historial de ventas</span>
        </a>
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
<div class="ventas-kpi-grid">
    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <!-- VENTAS DEL DÍA -->
    <div class="ventas-kpi-card">
        <div class="ventas-kpi-icon icon-amber">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <div>
            <div class="ventas-kpi-label">Ventas del día</div>
            <div style="display: flex; align-items: baseline;">
                <span class="ventas-kpi-val"><?= htmlspecialchars($kpis['ventas_hoy_formateado'] ?? '$ 0', ENT_QUOTES) ?></span>
                <?php if (!empty($kpis['variacion_monto_ayer'])): ?>
                    <span class="ventas-kpi-badge">&#8599; <?= (float)$kpis['variacion_monto_ayer'] ?>%</span>
                <?php endif; ?>
            </div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">vs. día anterior</div>
        </div>
    </div>

    <!-- TICKETS -->
    <div class="ventas-kpi-card">
        <div class="ventas-kpi-icon icon-orange">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
            <div class="ventas-kpi-label">Tickets</div>
            <div style="display: flex; align-items: baseline;">
                <span class="ventas-kpi-val"><?= (int)($kpis['ventas_hoy_tickets'] ?? 0) ?></span>
                <?php if (!empty($kpis['variacion_tickets_ayer'])): ?>
                    <span class="ventas-kpi-badge">&#8599; <?= (float)$kpis['variacion_tickets_ayer'] ?>%</span>
                <?php endif; ?>
            </div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">vs. día anterior</div>
        </div>
    </div>

    <!-- PENDIENTES DE COBRO -->
    <div class="ventas-kpi-card">
        <div class="ventas-kpi-icon icon-clock">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <div class="ventas-kpi-label">Pendientes de cobro</div>
            <span class="ventas-kpi-val" style="color: #d97706;"><?= htmlspecialchars($kpis['pendientes_formateado'] ?? '$ 0', ENT_QUOTES) ?></span>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;"><?= (int)($kpis['pendientes_tickets'] ?? 0) ?> tickets</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- STOCK CRÍTICO -->
    <a href="<?= url('/stock?estado=critico') ?>" class="ventas-kpi-card" style="text-decoration:none; cursor:pointer;" title="Ver artículos críticos en Pañol / Stock">
        <div class="ventas-kpi-icon icon-danger">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <div class="ventas-kpi-label">Stock crítico</div>
            <span class="ventas-kpi-val" style="color: #dc2626;"><?= (int)($kpis['stock_critico_total'] ?? 0) ?></span>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">productos</div>
        </div>
    </a>
</div>

<!-- TPV GRID: COLUMNA OPERATIVA + RESUMEN DE CIERRE -->
<div class="tpv-grid-container">

    <!-- COLUMNA IZQUIERDA: CLIENTE Y CARRITO -->
    <div>
        <!-- CARD CLIENTE & CONDICION FISCAL -->
        <div class="tpv-card">
            <div class="tpv-card-header">
                <h3 class="tpv-card-title">
                    <svg style="width: 17px; height: 17px; color: #64748b;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Cliente & Condición de IVA</span>
                </h3>
                <a href="<?= url('/clientes/nuevo') ?>" target="_blank" class="btn btn-secondary" style="font-size: 12px; padding: 4px 10px; height: 30px;">
                    <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    <span>Nuevo cliente</span>
                </a>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 180px 130px; gap: 12px; align-items: start;">
                <!-- BUSCADOR AUTOCOMPLETE CLIENTE -->
                <div style="position: relative;">
                    <label class="stock-field-label" for="tpv_cliente_search" style="margin-bottom: 4px; font-size: 11.5px; font-weight: 700; color: #64748b;">
                        Cliente
                    </label>
                    <div style="position: relative;">
                        <input type="text" id="tpv_cliente_search" class="tpv-search-input" style="height: 38px; padding-left: 36px; padding-right: 32px;" value="Consumidor final" autocomplete="off" placeholder="Buscar cliente por nombre o CUIT...">
                        <svg style="position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8; pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <button type="button" id="tpv_btn_clear_cliente" onclick="limpiarCliente()" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 4px; font-size: 16px; line-height: 1;" title="Restablecer a Consumidor final">
                            &times;
                        </button>
                    </div>
                    <div id="tpv_cliente_dropdown" class="tpv-dropdown-results" style="max-height: 280px;"></div>
                </div>

                <!-- CONDICIÓN DE IVA -->
                <div>
                    <label class="stock-field-label" for="tpv_cliente_condicion_iva" style="margin-bottom: 4px; font-size: 11.5px; font-weight: 700; color: #64748b;">
                        Condición de IVA
                    </label>
                    <select id="tpv_cliente_condicion_iva" class="stock-field-input" style="height: 38px; padding: 0 10px; font-weight: 600; font-size: 13px;">
                        <option value="Consumidor Final" selected>Consumidor Final</option>
                        <option value="Responsable Inscripto">Resp. Inscripto</option>
                        <option value="Monotributo">Monotributo</option>
                        <option value="Exento">Exento</option>
                        <option value="No Responsable">No Responsable</option>
                    </select>
                </div>

                <!-- ALÍCUOTA IVA -->
                <div>
                    <label class="stock-field-label" for="tpv_iva_porcentaje" style="margin-bottom: 4px; font-size: 11.5px; font-weight: 700; color: #64748b;">
                        Alícuota IVA
                    </label>
                    <select id="tpv_iva_porcentaje" class="stock-field-input" style="height: 38px; padding: 0 10px; font-weight: 600; font-size: 13px;">
                        <option value="21" selected>IVA 21%</option>
                        <option value="10.5">IVA 10.5%</option>
                        <option value="0">IVA 0% (Exento)</option>
                    </select>
                </div>
            </div>

            <!-- CHIP / DETALLE DE CLIENTE REGISTRADO SELECCIONADO -->
            <div id="tpv_cliente_badge_info" style="display: none; margin-top: 10px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12.5px; color: #334155; justify-content: space-between; align-items: center;">
                <div style="display: flex; gap: 8px; align-items: center;">
                    <span style="font-weight: 700; color: #0f172a;" id="tpv_badge_nombre">Cliente</span>
                    <span id="tpv_badge_cuit" class="mono" style="font-size: 11.5px; background: #e2e8f0; padding: 1px 6px; border-radius: 4px; color: #475569;">CUIT: —</span>
                </div>
                <span id="tpv_badge_condicion" style="font-size: 11.5px; font-weight: 700; color: var(--brand-primary, #d97706);">Consumidor Final</span>
            </div>
        </div>

        <!-- CARD AGREGAR PRODUCTOS & CARRITO -->
        <div class="tpv-card">
            <div class="tpv-card-header">
                <h3 class="tpv-card-title">
                    <svg style="width: 17px; height: 17px; color: #64748b;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Agregar productos</span>
                </h3>
            </div>

            <!-- BUSCADOR CON SCANNER -->
            <div class="tpv-search-box">
                <svg class="tpv-search-icon-left" style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" id="tpv_search_input" class="tpv-search-input" placeholder="Buscar producto, código o categoría... (soporta lector de código de barras)" autocomplete="off">
                <svg class="tpv-search-icon-right" style="width: 20px; height: 20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                <div id="tpv_dropdown_results" class="tpv-dropdown-results"></div>
            </div>

            <!-- TABLA DE ITEMS EN CARRITO -->
            <div style="overflow-x: auto;">
                <table class="tpv-cart-table">
                    <thead>
                        <tr>
                            <th>Artículo</th>
                            <th style="text-align: center; width: 100px;">Stock</th>
                            <th style="text-align: center; width: 120px;">Cant.</th>
                            <th style="text-align: right; width: 110px;">Precio</th>
                            <th style="text-align: right; width: 120px;">Subtotal</th>
                            <th style="width: 40px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tpv_cart_tbody">
                        <tr id="tpv_cart_empty">
                            <td colspan="6" style="text-align: center; padding: 40px 10px; color: #94a3b8;">
                                <svg style="width: 32px; height: 32px; margin: 0 auto 8px auto; opacity: 0.6; display: block;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>No hay productos cargados en el carrito de venta. Busque un artículo arriba para comenzar.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER DE CARRITO -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border, #e2e8f0);">
                <button type="button" id="tpv_btn_vaciar" class="btn btn-secondary" style="color: #dc2626; border-color: #fca5a5;" disabled>
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Vaciar lista</span>
                </button>
                <button type="button" onclick="abrirModalProductoManual()" class="btn btn-secondary">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>+ Agregar producto manualmente</span>
                </button>
            </div>
        </div>
    </div>

    <!-- COLUMNA DERECHA: RESUMEN Y COBRO -->
    <div>
        <div class="tpv-card">
            <!-- HEADER RESUMEN -->
            <div class="tpv-card-header">
                <h3 class="tpv-card-title">
                    <svg style="width: 17px; height: 17px; color: #64748b;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Resumen de venta</span>
                </h3>
            </div>

            <!-- SUBTOTAL -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 14px; color: #475569;">
                <span>Subtotal <span id="tpv_resumen_items_count" style="font-size: 12px; color: #94a3b8;">(0 ítems)</span></span>
                <strong id="tpv_resumen_subtotal" class="mono" style="font-size: 15px; color: #0f172a;">$ 0,00</strong>
            </div>

            <!-- DESCUENTO EN EFECTIVO (CONSUMIDOR FINAL) -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; font-size: 14px; color: #475569;">
                <span id="tpv_descuento_label" title="Descuento aplicable únicamente para pago en efectivo a Consumidor Final">Descuento efectivo</span>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="display: flex; align-items: center; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; height: 32px;">
                        <span style="background: #f8fafc; padding: 0 8px; font-size: 12px; font-weight: 700; color: #64748b;">%</span>
                        <input type="number" id="tpv_descuento_valor" class="mono" min="0" max="100" step="1" value="0" style="width: 50px; border: none; text-align: center; font-weight: 700; font-size: 13px; outline: none;" title="Porcentaje de descuento en efectivo para Consumidor Final">
                    </div>
                    <strong id="tpv_resumen_descuento_monto" class="mono" style="font-size: 14px; color: #64748b; min-width: 60px; text-align: right;">$ 0,00</strong>
                </div>
            </div>

            <!-- DISCRIMINACIÓN IVA -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 13px; color: #64748b;">
                <span>Neto gravado:</span>
                <span id="tpv_resumen_neto" class="mono" style="font-weight: 600; color: #334155;">$ 0,00</span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; font-size: 13px; color: #64748b;">
                <span id="tpv_resumen_iva_label">IVA (21%):</span>
                <span id="tpv_resumen_iva_monto" class="mono" style="font-weight: 600; color: #334155;">$ 0,00</span>
            </div>

            <!-- TOTAL DESTACADO -->
            <div style="display: flex; justify-content: space-between; align-items: baseline; padding-top: 14px; border-top: 2px dashed #e2e8f0; margin-bottom: 22px;">
                <span style="font-size: 20px; font-weight: 800; color: #0f172a;">Total</span>
                <span id="tpv_resumen_total" class="mono" style="font-size: 28px; font-weight: 900; color: #0f172a; letter-spacing: -0.5px;">
                    $ 0,00
                </span>
            </div>

            <!-- FORMA DE PAGO -->
            <div style="margin-bottom: 20px;">
                <label style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; display: flex; align-items: center; gap: 6px;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Forma de pago</span>
                </label>
                <div class="tpv-payment-grid">
                    <button type="button" class="tpv-payment-btn active" data-forma="efectivo">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Efectivo</span>
                    </button>
                    <button type="button" class="tpv-payment-btn" data-forma="transferencia">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                        <span>Transferencia</span>
                    </button>
                    <button type="button" class="tpv-payment-btn" data-forma="debito">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Débito</span>
                    </button>
                    <button type="button" class="tpv-payment-btn" data-forma="credito">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Crédito</span>
                    </button>
                    <button type="button" class="tpv-payment-btn full-width" data-forma="mercadopago" style="background: #f8fafc; border-color: #cbd5e1; color: #0284c7;">
                        <svg style="width: 18px; height: 18px;" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v5.5z"/></svg>
                        <span>Mercado Pago</span>
                    </button>
                </div>
            </div>

            <!-- ESTADO DE PAGO -->
            <div style="margin-bottom: 22px;">
                <label style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; display: flex; align-items: center; gap: 6px;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Estado de pago</span>
                </label>
                <div class="tpv-status-toggle">
                    <button type="button" class="tpv-status-btn active-pagado" data-estado="pagado">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Pagado</span>
                    </button>
                    <button type="button" class="tpv-status-btn" data-estado="pendiente">
                        <span style="width: 8px; height: 8px; border-radius: 50%; border: 1.5px solid #64748b; display: inline-block;"></span>
                        <span>Pendiente</span>
                    </button>
                </div>
            </div>

            <!-- BOTÓN CONFIRMAR VENTA -->
            <button type="button" id="tpv_btn_confirmar" class="tpv-btn-confirm" disabled>
                <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Confirmar venta</span>
            </button>

            <!-- LEYENDA INFORMATIVA -->
            <div style="font-size: 11.5px; color: #64748b; text-align: center; margin-top: 12px; display: flex; align-items: center; justify-content: center; gap: 5px;">
                <svg style="width: 14px; height: 14px; color: var(--brand-primary, #d97706); flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>El stock público se descuenta al confirmar la venta.</span>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: AGREGAR PRODUCTO MANUALMENTE -->
<div id="modalItemManual" class="stock-modal-backdrop" style="display: none;">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: var(--brand-primary);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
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
