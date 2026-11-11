<?php
declare(strict_types=1);

/** @var array<int, \App\Modules\Ventas\Domain\Venta> $ventas */
/** @var array<string, mixed> $kpis */
/** @var string $termino */
/** @var string $estado */
/** @var string $estadoPago */
/** @var string $fecha */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<!-- BREADCRUMB -->
<div class="stock-breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/ventas') ?>">Ventas</a>
    <span class="separator">/</span>
    <span class="current">Historial de Ventas</span>
</div>

<!-- HEADER -->
<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Historial de Ventas
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Registro histórico de tickets emitidos, cobros y auditoría comercial.
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 10px;">
        <a href="<?= url('/ventas') ?>" class="btn btn-primary" style="height: 40px; padding: 0 18px;">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>+ Nueva venta (TPV)</span>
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

<!-- FILTROS -->
<form method="GET" action="<?= url('/ventas/historial') ?>" class="stock-filter-bar">
    <div class="stock-filter-controls">
        <div class="stock-search-input-box">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="<?= htmlspecialchars($termino, ENT_QUOTES) ?>" class="stock-search-input" placeholder="Buscar por ticket, cliente o artículo...">
        </div>

        <select name="estado" class="stock-filter-select" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <option value="confirmada" <?= $estado === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
            <option value="anulada" <?= $estado === 'anulada' ? 'selected' : '' ?>>Anulada</option>
        </select>

        <select name="estado_pago" class="stock-filter-select" onchange="this.form.submit()">
            <option value="">Todos los pagos</option>
            <option value="pagado" <?= $estadoPago === 'pagado' ? 'selected' : '' ?>>Pagado</option>
            <option value="pendiente" <?= $estadoPago === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filtrar</button>

        <?php if ($termino !== '' || $estado !== '' || $estadoPago !== '' || $fecha !== ''): ?>
            <a href="<?= url('/ventas/historial') ?>" class="btn btn-secondary" style="color: #64748b;">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<!-- TABLA DE HISTORIAL -->
<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 120px;">Ticket</th>
                    <th style="width: 140px;">Fecha / Hora</th>
                    <th>Cliente</th>
                    <th>Detalle de Productos</th>
                    <th style="text-align: center; width: 110px;">Forma Pago</th>
                    <th style="text-align: center; width: 100px;">Pago</th>
                    <th style="text-align: center; width: 100px;">Estado</th>
                    <th style="text-align: right; width: 120px;">Total</th>
                    <th style="text-align: right; width: 120px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ventas)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 48px 20px; color: #64748b;">
                            <div style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">
                                No se encontraron ventas registradas
                            </div>
                            <p style="font-size: 13px; margin: 0 0 16px 0;">
                                <?php if ($termino !== '' || $estado !== '' || $estadoPago !== ''): ?>
                                    No hay resultados que coincidan con los filtros aplicados.
                                <?php else: ?>
                                    Aún no se realizaron ventas de mostrador en el sistema.
                                <?php endif; ?>
                            </p>
                            <a href="<?= url('/ventas') ?>" class="btn btn-primary">+ Ir al TPV de mostrador</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ventas as $v): ?>
                        <tr style="<?= $v->esAnulada() ? 'opacity: 0.65; background: #fef2f2;' : '' ?>">
                            <!-- TICKET -->
                            <td>
                                <a href="<?= url('/ventas/' . rawurlencode($v->id)) ?>" class="mono" style="font-weight: 800; color: var(--brand-primary, #d97706); text-decoration: none; font-size: 14px;">
                                    <?= htmlspecialchars($v->getCodigoTicket(), ENT_QUOTES) ?>
                                </a>
                            </td>

                            <!-- FECHA -->
                            <td class="mono" style="font-size: 12px; color: #475569;">
                                <?= htmlspecialchars($v->fecha, ENT_QUOTES) ?>
                            </td>

                            <!-- CLIENTE -->
                            <td>
                                <div style="font-weight: 700; color: #0f172a;">
                                    <?= htmlspecialchars($v->clienteNombre, ENT_QUOTES) ?>
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    <?= htmlspecialchars($v->clienteCondicionIva ?? 'Consumidor Final', ENT_QUOTES) ?>
                                    <?= !empty($v->clienteCuit) ? ' &bull; CUIT: ' . htmlspecialchars($v->clienteCuit, ENT_QUOTES) : '' ?>
                                </div>
                            </td>

                            <!-- PRODUCTOS -->
                            <td>
                                <div style="font-size: 12.5px; color: #334155;">
                                    <?php
                                        $descItems = array_map(fn($it) => $it->cantidad . 'x ' . $it->descripcion, array_slice($v->items, 0, 2));
                                        $strItems = implode(', ', $descItems);
                                        if (count($v->items) > 2) {
                                            $strItems .= ' (+' . (count($v->items) - 2) . ' más)';
                                        }
                                    ?>
                                    <?= htmlspecialchars($strItems, ENT_QUOTES) ?>
                                </div>
                            </td>

                            <!-- FORMA DE PAGO -->
                            <td style="text-align: center; font-size: 12px;">
                                <span style="background: #f1f5f9; padding: 3px 8px; border-radius: 4px; font-weight: 600; color: #475569;">
                                    <?= htmlspecialchars($v->getFormaPagoEtiqueta(), ENT_QUOTES) ?>
                                </span>
                            </td>

                            <!-- ESTADO DE PAGO -->
                            <td style="text-align: center;">
                                <?php if ($v->estaPagado()): ?>
                                    <span class="badge-stock-normal" style="font-size: 10.5px;">Pagado</span>
                                <?php else: ?>
                                    <span class="badge-stock-bajo" style="font-size: 10.5px;">Pendiente</span>
                                <?php endif; ?>
                            </td>

                            <!-- ESTADO DE VENTA -->
                            <td style="text-align: center;">
                                <?php if ($v->esConfirmada()): ?>
                                    <span class="badge-stock-normal" style="font-size: 10.5px;">Confirmada</span>
                                <?php else: ?>
                                    <span class="badge-stock-agotado" style="font-size: 10.5px;">Anulada</span>
                                <?php endif; ?>
                            </td>

                            <!-- TOTAL -->
                            <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; font-size: 14.5px; color: #0f172a;">
                                $ <?= number_format($v->total, 2, ',', '.') ?>
                            </td>

                            <!-- ACCIONES -->
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <a href="<?= url('/ventas/' . rawurlencode($v->id)) ?>" class="stock-btn-action" title="Ver detalle e imprimir">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <?php if ($v->esConfirmada()): ?>
                                        <button type="button" onclick="abrirModalAnular('<?= htmlspecialchars($v->id, ENT_QUOTES) ?>', '<?= htmlspecialchars($v->getCodigoTicket(), ENT_QUOTES) ?>')" class="stock-btn-action action-outbound" title="Anular venta y reintegrar existencias">
                                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL ANULAR VENTA -->
<div id="modalAnularVenta" class="stock-modal-backdrop" style="display: none;">
    <div class="stock-modal-card">
        <div class="stock-modal-header">
            <h3 class="stock-modal-title" style="color: #dc2626;">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Anular Venta de Mostrador</span>
            </h3>
            <button type="button" class="stock-modal-close" onclick="cerrarModalAnular()">
                <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="<?= url('/ventas/anular') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="venta_id" id="anular_venta_id" value="">
            <div class="stock-modal-body">
                <p style="font-size: 13.5px; color: #475569; margin: 0;">
                    ¿Está seguro de anular el ticket <strong id="anular_ticket_label" class="mono" style="color: #0f172a;"></strong>?
                </p>
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px; font-size: 12.5px; color: #b91c1c; line-height: 1.4;">
                    ⚠️ Al confirmar la anulación, las cantidades vendidas se reintegrarán automáticamente al Stock mediante movimientos de INGRESO auditados en el Kardex. La venta no se borrará.
                </div>
                <div class="stock-field-group">
                    <label class="stock-field-label" for="anular_motivo">Motivo de la anulación *</label>
                    <input type="text" name="motivo" id="anular_motivo" class="stock-field-input" placeholder="Ej: Devolución por cliente, Error de tipeo..." required>
                </div>
            </div>
            <div class="stock-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalAnular()">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="background: #dc2626; border-color: #dc2626;">Confirmar anulación</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalAnular(id, ticket) {
        document.getElementById('anular_venta_id').value = id;
        document.getElementById('anular_ticket_label').innerText = ticket;
        document.getElementById('anular_motivo').value = '';
        const modal = document.getElementById('modalAnularVenta');
        modal.style.display = 'flex';
        modal.classList.add('active');
        document.getElementById('anular_motivo').focus();
    }
    function cerrarModalAnular() {
        const modal = document.getElementById('modalAnularVenta');
        modal.style.display = 'none';
        modal.classList.remove('active');
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') cerrarModalAnular();
    });
    document.getElementById('modalAnularVenta')?.addEventListener('click', function(e) {
        if (e.target === this) cerrarModalAnular();
    });
</script>
