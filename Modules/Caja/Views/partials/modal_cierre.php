<?php declare(strict_types=1); ?>
<!-- MODAL CIERRE DE CAJA Y ARQUEO -->
<div id="modal_cierre" class="caja-modal-backdrop">
    <div class="caja-modal-dialog">
        <div class="caja-modal-header" style="background:#1e293b; color:#ffffff;">
            <h3 style="color:#ffffff;">Arqueo y Cierre de Caja</h3>
            <button type="button" class="caja-modal-close" style="color:#94a3b8;" onclick="cerrarModal('modal_cierre')">&times;</button>
        </div>
        <form method="POST" action="<?= url('/caja/cerrar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="sesion_id" value="<?= htmlspecialchars((string)($sesion?->id ?? 0), ENT_QUOTES) ?>">
            
            <div class="caja-modal-body">
                <!-- RESUMEN EN VIVO DE VALORES TEÓRICOS -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                        <span style="color:#64748b;">Saldo Inicial en Efectivo:</span>
                        <strong class="monto-nowrap" style="font-family:var(--font-mono, monospace); color:#0f172a;">$&nbsp;<?= number_format($saldoInicial, 2, ',', '.') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                        <span style="color:#64748b;">(+) Ingresos en Efectivo:</span>
                        <strong class="monto-nowrap" style="font-family:var(--font-mono, monospace); color:#059669;">$&nbsp;<?= number_format($ingresosEfectivo, 2, ',', '.') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:12px; font-size:13px;">
                        <span style="color:#64748b;">(-) Egresos en Efectivo:</span>
                        <strong class="monto-nowrap" style="font-family:var(--font-mono, monospace); color:#dc2626;">$&nbsp;<?= number_format($egresosEfectivo, 2, ',', '.') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:2px solid #e2e8f0; font-size:15px;">
                        <span style="font-weight:700; color:#0f172a;">EFECTIVO TEÓRICO ESPERADO:</span>
                        <strong id="cierre_efectivo_teorico_display" class="monto-nowrap" style="font-family:var(--font-mono, monospace); font-size:17px; color:#0284c7;">
                            $&nbsp;<?= number_format($efectivoTeorico, 2, ',', '.') ?>
                        </strong>
                    </div>
                </div>

                <!-- ENTRADA DE EFECTIVO CONTADO -->
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:13px; font-weight:800; color:#0f172a; margin-bottom:6px;">
                        Efectivo Físico Contado en Cajón *
                    </label>
                    <div style="position:relative;">
                        <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); font-weight:800; color:#475569; font-size:16px;">$</span>
                        <input type="number" step="0.01" min="0" name="efectivo_contado" id="cierre_efectivo_contado" required
                            data-teorico="<?= (float)$efectivoTeorico ?>"
                            placeholder="0.00"
                            style="width:100%; padding:12px 14px 12px 32px; font-size:18px; font-weight:800; font-family:var(--font-mono, monospace); border:2px solid #94a3b8; border-radius:8px; background:#ffffff; color:#0f172a;">
                    </div>
                    <p style="font-size:11.5px; color:#64748b; margin:4px 0 0 0;">
                        Cuente el dinero físico real del cajón e ingrese el total aquí.
                    </p>
                </div>

                <!-- DIFERENCIA EN VIVO -->
                <div id="cierre_diferencia_box" style="background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; padding:12px 16px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-size:13px; font-weight:700; color:#475569;">Diferencia de Arqueo:</span>
                    <span id="cierre_diferencia_display" style="font-family:var(--font-mono, monospace); font-size:15px; font-weight:800;">
                        Ingrese el monto contado
                    </span>
                </div>

                <div id="group_observaciones_cierre">
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">
                        Observaciones del Cierre
                    </label>
                    <textarea name="observaciones" rows="2" placeholder="Explicación de sobrantes, faltantes o notas de cierre de jornada..."
                        style="width:100%; padding:8px 10px; font-size:12.5px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; resize:vertical;"></textarea>
                </div>
            </div>

            <div class="caja-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal_cierre')">Volver</button>
                <button type="submit" class="btn btn-primary" style="background:#0f172a; border-color:#0f172a; font-weight:700;">
                    Confirmar y Cerrar Caja
                </button>
            </div>
        </form>
    </div>
</div>
