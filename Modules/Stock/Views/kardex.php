<?php
declare(strict_types=1);

use App\Modules\Stock\Domain\ItemStock;

/** @var \App\Modules\Stock\Domain\ItemStock $item */
/** @var ?\App\Modules\Articulos\Domain\Articulo $articulo */
/** @var array<int, \App\Modules\Stock\Domain\MovimientoStock> $movimientos */
/** @var float $valorEstimado */
/** @var array<int, string> $unidades */
/** @var array<int, string> $tiposMov */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */

$codigo = (string)($item->codigo ?? $articulo?->codigo ?? $item->articuloId ?? 'STK');
$descripcion = (string)($item->descripcion ?? $articulo?->descripcion ?? 'Material / Insumo de Pañol');
$categoria = (string)($item->categoria ?? $articulo?->categoria ?? '—');
$proveedor = $articulo?->proveedor;
$precio = $articulo?->precio ?? 0.0;
$estado = $item->getEstado();
$disponible = $item->getStockDisponible();
?>

<!-- BREADCRUMB -->
<div class="stock-breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/stock') ?>">Pañol / Stock</a>
    <span class="separator">/</span>
    <span class="current">Kardex: <?= htmlspecialchars($codigo, ENT_QUOTES) ?></span>
</div>

<!-- HEADER DE LA FICHA -->
<div class="stock-header-row">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.3px;">
                <?= htmlspecialchars($codigo, ENT_QUOTES) ?>
            </h1>
            <?php if ($estado === 'NORMAL'): ?>
                <span class="badge-stock-normal"><span class="stock-dot"></span> Normal</span>
            <?php elseif ($estado === 'BAJO'): ?>
                <span class="badge-stock-bajo"><span class="stock-dot"></span> Bajo</span>
            <?php else: ?>
                <span class="badge-stock-agotado"><span class="stock-dot"></span> Agotado</span>
            <?php endif; ?>
        </div>
        <p style="font-size: 14px; color: #475569; margin: 0; font-weight: 500;">
            <?= htmlspecialchars($descripcion, ENT_QUOTES) ?>
        </p>
    </div>
    <div class="stock-header-actions">
        <a href="<?= url('/stock') ?>" class="btn btn-secondary">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Volver a Stock</span>
        </a>
        <button type="button"
            onclick="abrirConfigurarParaArticulo('<?= htmlspecialchars((string)($item->articuloId ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($codigo ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)($descripcion ?? '')), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($item->unidadStock ?? 'unidad'), ENT_QUOTES) ?>', <?= (float)$item->stockMinimo ?>, '<?= htmlspecialchars(addslashes((string)($item->ubicacion ?? '')), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>)"
            class="btn btn-secondary"
            title="Configurar existencias, ubicación o stock mínimo">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
            <span>Configuración</span>
        </button>
        <button type="button"
            onclick="abrirMovimientoParaItem('<?= htmlspecialchars((string)$item->id, ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($codigo ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)($descripcion ?? '')), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>, '<?= htmlspecialchars((string)($item->unidadStock ?? 'unidad'), ENT_QUOTES) ?>', 'EGRESO')"
            class="btn btn-secondary"
            style="color:#dc2626; border-color:#fca5a5;">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
            <span>- Egreso</span>
        </button>
        <button type="button"
            onclick="abrirMovimientoParaItem('<?= htmlspecialchars((string)$item->id, ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($codigo ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes((string)($descripcion ?? '')), ENT_QUOTES) ?>', <?= (float)$item->stockActual ?>, '<?= htmlspecialchars((string)($item->unidadStock ?? 'unidad'), ENT_QUOTES) ?>', 'INGRESO')"
            class="btn btn-primary">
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

<!-- FICHA TÉCNICA E INVENTARIO -->
<div class="kardex-profile-card">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
        <div>
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">
                Identificador de Pañol: <code class="mono" style="color: #0f172a; font-weight: 700;"><?= htmlspecialchars($item->id, ENT_QUOTES) ?></code>
            </div>
            <div style="font-size: 13px; color: #475569; margin-top: 4px;">
                Categoría: <strong><?= htmlspecialchars($categoria, ENT_QUOTES) ?></strong> &bull;
                Proveedor: <strong><?= htmlspecialchars($proveedor ?? 'Sin proveedor', ENT_QUOTES) ?></strong> &bull;
                Ubicación: <strong class="mono"><?= htmlspecialchars(!empty($item->ubicacion) ? (string)$item->ubicacion : 'Sin asignar', ENT_QUOTES) ?></strong>
            </div>
        </div>

        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
        <div style="text-align: right;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Precio Lista (Unidad)</div>
            <div class="mono" style="font-size: 15px; font-weight: 700; color: #0f172a;">
                $ <?= number_format($precio, 2, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                Valoración Total: <strong style="color: #059669;">$ <?= number_format($valorEstimado, 2, ',', '.') ?></strong>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- BALANCE DE EXISTENCIAS -->
    <div class="kardex-profile-grid">
        <div class="kardex-stat-block">
            <span class="kardex-stat-label">Stock Actual Físico</span>
            <span class="kardex-stat-val"><?= ItemStock::formatearCantidad($item->stockActual) ?> <span style="font-size: 13px; font-weight: 600; color: #64748b;"><?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?></span></span>
        </div>

        <div class="kardex-stat-block">
            <span class="kardex-stat-label">Stock Reservado</span>
            <span class="kardex-stat-val" style="color: #64748b;"><?= ItemStock::formatearCantidad($item->stockReservado) ?> <span style="font-size: 13px; font-weight: 600; color: #94a3b8;"><?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?></span></span>
        </div>

        <div class="kardex-stat-block">
            <span class="kardex-stat-label">Stock Disponible Neto</span>
            <span class="kardex-stat-val" style="color: <?= $disponible <= 0 ? '#dc2626' : ($item->esBajoStock() ? '#d97706' : '#059669') ?>;">
                <?= ItemStock::formatearCantidad($disponible) ?> <span style="font-size: 13px; font-weight: 600; color: #64748b;"><?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?></span>
            </span>
        </div>

        <div class="kardex-stat-block">
            <span class="kardex-stat-label">Stock Mínimo (Alerta)</span>
            <span class="kardex-stat-val" style="color: #64748b;"><?= ItemStock::formatearCantidad($item->stockMinimo) ?> <span style="font-size: 13px; font-weight: 600; color: #94a3b8;"><?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?></span></span>
        </div>
    </div>
</div>

<!-- HISTORIAL DE MOVIMIENTOS (KARDEX) -->
<div class="table-card">
    <div style="padding: 18px 24px; border-bottom: 1px solid var(--border, #e2e8f0); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                Libro de Movimientos (Kardex)
            </h3>
            <p style="font-size: 12px; color: #64748b; margin: 2px 0 0 0;">
                Historial cronológico de entradas, salidas y ajustes auditados.
            </p>
        </div>
        <div>
            <span style="font-size: 12px; font-weight: 700; color: #64748b; background: #f8fafc; border: 1px solid #e2e8f0; padding: 4px 10px; border-radius: 6px;">
                Total Movimientos: <?= count($movimientos) ?>
            </span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 140px;">Fecha / Hora</th>
                    <th style="text-align: center; width: 140px;">Tipo</th>
                    <th style="text-align: right; width: 110px;">Cantidad</th>
                    <th style="text-align: right; width: 110px;">Stock Anterior</th>
                    <th style="text-align: right; width: 110px;">Stock Resultante</th>
                    <th>Motivo</th>
                    <th>Referencia</th>
                    <th style="text-align: center; width: 100px;">Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimientos)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px 20px; color: #64748b;">
                            No hay movimientos registrados para este artículo todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimientos as $mov): ?>
                        <?php
                            $esIngreso = $mov->esIngreso();
                            $badgeClass = match ($mov->tipo) {
                                'INGRESO', 'COMPRA'           => 'badge-mov-ingreso',
                                'EGRESO', 'VENTA'             => 'badge-mov-egreso',
                                'ENTREGA_INTERNA'             => 'badge-mov-egreso',
                                'DEVOLUCION_INTERNA'          => 'badge-mov-ingreso',
                                'AJUSTE_POSITIVO'             => 'badge-mov-ajuste-pos',
                                'AJUSTE_NEGATIVO'             => 'badge-mov-ajuste-neg',
                                default                       => 'badge-subtle',
                            };
                            $signoColor = $esIngreso ? '#059669' : '#dc2626';
                        ?>
                        <tr>
                            <!-- FECHA -->
                            <td class="mono" style="font-size: 12px; color: #475569;">
                                <?= htmlspecialchars($mov->fecha, ENT_QUOTES) ?>
                            </td>

                            <!-- TIPO -->
                            <td style="text-align: center;">
                                <span class="<?= $badgeClass ?>" title="<?= htmlspecialchars($mov->getTipoLegible(), ENT_QUOTES) ?>">
                                    <?= htmlspecialchars($mov->getTipoLegible(), ENT_QUOTES) ?>
                                </span>
                            </td>

                            <!-- CANTIDAD -->
                            <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; font-size: 13.5px; color: <?= $signoColor ?>;">
                                <?= $esIngreso ? '+' : '-' ?><?= ItemStock::formatearCantidad($mov->cantidad) ?>
                            </td>

                            <!-- STOCK ANTERIOR -->
                            <td style="text-align: right; font-family: var(--font-mono); font-size: 12.5px; color: #64748b;">
                                <?= ItemStock::formatearCantidad($mov->stockAnterior) ?>
                            </td>

                            <!-- STOCK RESULTANTE -->
                            <td style="text-align: right; font-family: var(--font-mono); font-weight: 700; font-size: 13.5px; color: #0f172a;">
                                <?= ItemStock::formatearCantidad($mov->stockResultante) ?>
                            </td>

                            <!-- MOTIVO / OBSERVACIÓN -->
                            <td style="font-size: 13px; color: #1e293b;">
                                <div><?= htmlspecialchars($mov->motivo, ENT_QUOTES) ?></div>
                                <?php if (!empty($mov->observacion) && $mov->observacion !== $mov->motivo): ?>
                                    <div style="font-size: 11.5px; color: #64748b;"><?= htmlspecialchars($mov->observacion, ENT_QUOTES) ?></div>
                                <?php endif; ?>
                            </td>

                            <!-- REFERENCIA / EMPLEADO / OBRA -->
                            <td style="font-size: 12px; color: #475569;">
                                <?php if (!empty($mov->empleado) || !empty($mov->obra) || !empty($mov->cliente) || !empty($mov->referenciaTipo) || !empty($mov->referenciaId)): ?>
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <?php if (!empty($mov->empleado)): ?>
                                            <span><strong>Empleado:</strong> <?= htmlspecialchars($mov->empleado, ENT_QUOTES) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($mov->obra)): ?>
                                            <span style="color: #ea580c; font-weight: 600;"><strong>Obra:</strong> <?= htmlspecialchars($mov->obra, ENT_QUOTES) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($mov->cliente)): ?>
                                            <span><strong>Cliente:</strong> <?= htmlspecialchars($mov->cliente, ENT_QUOTES) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($mov->referenciaTipo)): ?>
                                            <span style="font-weight: 700; text-transform: uppercase; font-size: 10px; color: #64748b;">
                                                <?= htmlspecialchars($mov->referenciaTipo, ENT_QUOTES) ?>
                                                <?php if (!empty($mov->referenciaId)): ?>
                                                    #<?= htmlspecialchars($mov->referenciaId, ENT_QUOTES) ?>
                                                <?php endif; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- USUARIO -->
                            <td style="text-align: center; font-size: 12px; color: #64748b;">
                                <span style="background: #f1f5f9; padding: 2px 7px; border-radius: 4px; font-weight: 600;">
                                    <?= htmlspecialchars($mov->usuario, ENT_QUOTES) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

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
            <input type="hidden" name="item_stock_id" id="mov_item_stock_id" value="<?= htmlspecialchars($item->id, ENT_QUOTES) ?>">
            <input type="hidden" name="redirect_kardex" value="1">

            <div class="stock-modal-body">
                <!-- Ítem seleccionado -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Artículo</div>
                    <div id="mov_item_display" style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                        <?= htmlspecialchars($codigo, ENT_QUOTES) ?> — <?= htmlspecialchars($descripcion, ENT_QUOTES) ?>
                    </div>
                    <div style="display: flex; gap: 6px; font-size: 12px; color: #475569; margin-top: 4px;">
                        <span>Saldo actual:</span>
                        <strong id="mov_stock_actual_display" class="mono" style="color: #0f172a;"><?= ItemStock::formatearCantidad($item->stockActual) ?> <?= htmlspecialchars($item->unidadStock, ENT_QUOTES) ?></strong>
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
                    <input type="text" name="motivo" id="mov_motivo" class="stock-field-input" placeholder="Ej: Entrega a taller, Recepción de proveedor..." required>
                </div>

                <!-- Referencia Arquitectónica Opcional -->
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

<!-- MODAL: EDITAR CONFIGURACIÓN DE STOCK -->
<div id="modalConfigurarStock" class="stock-modal-backdrop">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title">
                <svg style="width: 18px; height: 18px; color: var(--brand-primary);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                <span>Configurar Stock del Artículo</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModal('modalConfigurarStock')">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="<?= url('/stock/configurar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="articulo_id" id="cfg_articulo_id" value="<?= htmlspecialchars((string)($item->articuloId ?? ''), ENT_QUOTES) ?>">

            <div class="stock-modal-body">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Artículo</div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                        <?= htmlspecialchars($codigo, ENT_QUOTES) ?> — <?= htmlspecialchars($descripcion, ENT_QUOTES) ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <!-- Unidad de Medida -->
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="cfg_unidad_stock">Unidad de Stock *</label>
                        <select name="unidad_stock" id="cfg_unidad_stock" class="stock-field-select" required>
                            <?php foreach ($unidades as $clave => $etiqueta): ?>
                                <option value="<?= htmlspecialchars((string)$clave, ENT_QUOTES) ?>" <?= $item->unidadStock === $clave ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$etiqueta, ENT_QUOTES) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Stock Mínimo -->
                    <div class="stock-field-group">
                        <label class="stock-field-label" for="cfg_stock_minimo">Stock Mínimo *</label>
                        <input type="number" step="1" min="0" name="stock_minimo" id="cfg_stock_minimo" class="stock-field-input mono" value="<?= (int)round((float)$item->stockMinimo) ?>" required>
                    </div>
                </div>

                <!-- Ubicación Física en Taller -->
                <div class="stock-field-group">
                    <label class="stock-field-label" for="cfg_ubicacion">Ubicación Física en Taller</label>
                    <input type="text" name="ubicacion" id="cfg_ubicacion" class="stock-field-input" value="<?= htmlspecialchars($item->ubicacion ?? '', ENT_QUOTES) ?>" placeholder="Ej: A-03, Estante 2, Caballete Central...">
                </div>

                <!-- Stock Actual / Existencias Físicas -->
                <div id="cfg_fila_stock_actual" class="stock-field-group">
                    <label class="stock-field-label" for="cfg_stock_actual">Stock Actual / Existencias Físicas *</label>
                    <input type="number" step="1" min="0" name="stock_actual" id="cfg_stock_actual" class="stock-field-input mono" value="<?= (int)round((float)$item->stockActual) ?>" required>
                    <span class="stock-field-hint">Cantidad física real en taller. Al modificar se registra automáticamente el movimiento auditable en Kardex.</span>
                </div>
            </div>

            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalConfigurarStock')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.STOCK_API_ARTICULOS_URL = '<?= url('/stock/api/articulos') ?>';
</script>
