<?php
declare(strict_types=1);

/** @var \App\Modules\Ventas\Domain\Venta $venta */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<!-- BREADCRUMB -->
<div class="stock-breadcrumb no-print">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/ventas') ?>">Ventas</a>
    <span class="separator">/</span>
    <a href="<?= url('/ventas/historial') ?>">Historial</a>
    <span class="separator">/</span>
    <span class="current">Ticket <?= htmlspecialchars($venta->getCodigoTicket(), ENT_QUOTES) ?></span>
</div>

<!-- ACTIONS SUPERIORES (NO PRINT) -->
<div class="no-print" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 24px;">
    <div style="display: flex; align-items: center; gap: 10px;">
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0;">
            Comprobante de Venta <?= htmlspecialchars($venta->getCodigoTicket(), ENT_QUOTES) ?>
        </h1>
        <?php if ($venta->esConfirmada()): ?>
            <span class="badge-stock-normal" style="font-size: 11px;">Confirmada</span>
        <?php else: ?>
            <span class="badge-stock-agotado" style="font-size: 11px;">Anulada</span>
        <?php endif; ?>
    </div>
    <div style="display: flex; align-items: center; gap: 10px;">
        <button type="button" onclick="window.print()" class="btn btn-secondary">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span>Imprimir ticket</span>
        </button>
        <a href="<?= url('/ventas') ?>" class="btn btn-primary">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>+ Nueva venta</span>
        </a>
    </div>
</div>

<!-- MENSAJES FLASH -->
<?php if (!empty($flashSuccess)): ?>
    <div class="no-print" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #047857; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
        <?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?>
    </div>
<?php endif; ?>

<!-- TICKET CARD PRINTABLE -->
<div class="printable-ticket" style="background: #ffffff; border: 1px solid var(--border, #e2e8f0); border-radius: 14px; max-width: 680px; margin: 0 auto; padding: 32px; box-shadow: var(--shadow-sm);">
    <!-- CABECERA DE EMPRESA -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 20px; margin-bottom: 20px;">
        <div>
            <h2 style="font-size: 20px; font-weight: 900; color: #0f172a; margin: 0 0 4px 0; letter-spacing: -0.3px;">
                <?= htmlspecialchars((string)company('nombre_comercial', 'MURANO PROYECTOS'), ENT_QUOTES) ?>
            </h2>
            <div style="font-size: 12px; color: #64748b; line-height: 1.4;">
                <?= htmlspecialchars((string)company('razon_social', 'Murano Proyectos SRL'), ENT_QUOTES) ?><br>
                <?= htmlspecialchars((string)company('cuit', '30-71000000-0'), ENT_QUOTES) ?><br>
                <?= htmlspecialchars((string)company('direccion', 'Taller Central'), ENT_QUOTES) ?>
            </div>
        </div>
        <div style="text-align: right;">
            <div class="mono" style="font-size: 22px; font-weight: 900; color: var(--brand-primary, #d97706);">
                <?= htmlspecialchars($venta->getCodigoTicket(), ENT_QUOTES) ?>
            </div>
            <div style="font-size: 12px; color: #475569; margin-top: 4px;">
                Fecha: <strong><?= htmlspecialchars($venta->fecha, ENT_QUOTES) ?></strong>
            </div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                Operador: <strong><?= htmlspecialchars($venta->usuario, ENT_QUOTES) ?></strong>
            </div>
        </div>
    </div>

    <!-- DATOS DEL CLIENTE -->
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 24px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div>
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b;">Cliente</div>
            <div style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                <?= htmlspecialchars($venta->clienteNombre, ENT_QUOTES) ?>
            </div>
            <div style="font-size: 12px; color: #64748b; margin-top: 3px;">
                <?php if (!empty($venta->clienteCuit)): ?>
                    <span>CUIT/DNI: <strong class="mono" style="color: #334155;"><?= htmlspecialchars($venta->clienteCuit, ENT_QUOTES) ?></strong></span> &bull;
                <?php endif; ?>
                <span>Condición IVA: <strong><?= htmlspecialchars($venta->clienteCondicionIva ?? 'Consumidor Final', ENT_QUOTES) ?></strong></span>
            </div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b;">Forma de Pago / Estado</div>
            <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                <?= htmlspecialchars($venta->getFormaPagoEtiqueta(), ENT_QUOTES) ?> &bull;
                <span style="color: <?= $venta->estaPagado() ? '#059669' : '#d97706' ?>;"><?= htmlspecialchars($venta->getEstadoPagoEtiqueta(), ENT_QUOTES) ?></span>
            </div>
        </div>
    </div>

    <!-- TABLA DE ARTÍCULOS -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 13px;">
        <thead>
            <tr style="border-bottom: 1px solid #cbd5e1; background: #f8fafc;">
                <th style="text-align: left; padding: 10px 8px; font-weight: 700; color: #475569;">Cód.</th>
                <th style="text-align: left; padding: 10px 8px; font-weight: 700; color: #475569;">Descripción</th>
                <th style="text-align: center; padding: 10px 8px; font-weight: 700; color: #475569;">Cant.</th>
                <th style="text-align: right; padding: 10px 8px; font-weight: 700; color: #475569;">P. Unit.</th>
                <th style="text-align: right; padding: 10px 8px; font-weight: 700; color: #475569;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($venta->items as $it): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td class="mono" style="padding: 10px 8px; font-weight: 600; color: var(--brand-primary, #d97706);">
                        <?= htmlspecialchars($it->codigo, ENT_QUOTES) ?>
                    </td>
                    <td style="padding: 10px 8px; color: #0f172a; font-weight: 600;">
                        <?= htmlspecialchars($it->descripcion, ENT_QUOTES) ?>
                        <?php if ($it->esManual): ?>
                            <span style="font-size: 10.5px; color: #64748b;">(manual)</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 10px 8px; text-align: center; font-family: var(--font-mono); font-weight: 700;">
                        <?= number_format($it->cantidad, 2, ',', '.') ?>
                    </td>
                    <td style="padding: 10px 8px; text-align: right; font-family: var(--font-mono); color: #475569;">
                        $ <?= number_format($it->precioUnitario, 2, ',', '.') ?>
                    </td>
                    <td style="padding: 10px 8px; text-align: right; font-family: var(--font-mono); font-weight: 800; color: #0f172a;">
                        $ <?= number_format($it->subtotal, 2, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- TOTALES Y LIQUIDACIÓN -->
    <div style="border-top: 1px solid #cbd5e1; padding-top: 14px; margin-bottom: 24px;">
        <div style="display: flex; justify-content: flex-end; margin-bottom: 6px; font-size: 13.5px; color: #475569;">
            <div style="width: 160px; text-align: right;">Subtotal:</div>
            <div class="mono" style="width: 120px; text-align: right; font-weight: 700; color: #0f172a;">
                $ <?= number_format($venta->subtotal, 2, ',', '.') ?>
            </div>
        </div>
        <?php if ($venta->descuentoMonto > 0): ?>
            <div style="display: flex; justify-content: flex-end; margin-bottom: 6px; font-size: 13.5px; color: #dc2626;">
                <div style="width: 220px; text-align: right;">Descuento<?= $venta->formaPago === 'efectivo' ? ' en efectivo' : '' ?> (<?= $venta->descuentoValor ?><?= $venta->descuentoTipo === 'porcentaje' ? '%' : '$' ?>):</div>
                <div class="mono" style="width: 120px; text-align: right; font-weight: 700;">
                    -$ <?= number_format($venta->descuentoMonto, 2, ',', '.') ?>
                </div>
            </div>
        <?php endif; ?>
        <div style="display: flex; justify-content: flex-end; margin-bottom: 6px; font-size: 13px; color: #64748b;">
            <div style="width: 160px; text-align: right;">Neto Gravado:</div>
            <div class="mono" style="width: 120px; text-align: right; font-weight: 600; color: #334155;">
                $ <?= number_format($venta->subtotalNeto, 2, ',', '.') ?>
            </div>
        </div>
        <div style="display: flex; justify-content: flex-end; margin-bottom: 6px; font-size: 13px; color: #64748b;">
            <div style="width: 160px; text-align: right;">IVA (<?= $venta->ivaPorcentaje ?>%):</div>
            <div class="mono" style="width: 120px; text-align: right; font-weight: 600; color: #334155;">
                $ <?= number_format($venta->ivaMonto, 2, ',', '.') ?>
            </div>
        </div>
        <div style="display: flex; justify-content: flex-end; padding-top: 10px; border-top: 2px solid #0f172a; font-size: 18px; font-weight: 900; color: #0f172a;">
            <div style="width: 160px; text-align: right;">TOTAL:</div>
            <div class="mono" style="width: 140px; text-align: right; font-size: 22px; color: #0f172a;">
                $ <?= number_format($venta->total, 2, ',', '.') ?>
            </div>
        </div>
    </div>

    <!-- ANULACIÓN AUDITORÍA SI APLICA -->
    <?php if ($venta->esAnulada()): ?>
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px; margin-top: 20px;">
            <div style="font-weight: 800; color: #b91c1c; font-size: 13px;">VENTA ANULADA</div>
            <div style="font-size: 12px; color: #7f1d1d; margin-top: 3px;">
                Fecha anulación: <strong><?= htmlspecialchars($venta->anuladaEl ?? '', ENT_QUOTES) ?></strong> &bull;
                Operador: <strong><?= htmlspecialchars($venta->anuladaPor ?? '', ENT_QUOTES) ?></strong><br>
                Motivo: <?= htmlspecialchars($venta->motivoAnulacion ?? 'Sin motivo especificado', ENT_QUOTES) ?>
            </div>
        </div>
    <?php endif; ?>
</div>
