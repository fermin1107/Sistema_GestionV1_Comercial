<?php declare(strict_types=1); ?>
<!-- MODAL APERTURA DE CAJA -->
<div id="modal_apertura" class="caja-modal-backdrop">
    <div class="caja-modal-dialog">
        <div class="caja-modal-header">
            <h3>Apertura de Caja</h3>
            <button type="button" class="caja-modal-close" onclick="cerrarModal('modal_apertura')">&times;</button>
        </div>
        <form method="POST" action="<?= url('/caja/abrir') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="caja_id" value="<?= htmlspecialchars((string)($caja?->id ?? 0), ENT_QUOTES) ?>">
            
            <div class="caja-modal-body">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin-bottom:18px;">
                    <div style="font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase;">Responsable de apertura</div>
                    <div style="font-size:14px; color:#0f172a; font-weight:700; margin-top:2px;">
                        <?= htmlspecialchars($usuarioActual, ENT_QUOTES) ?>
                    </div>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">
                        Saldo Inicial en Efectivo *
                    </label>
                    <div style="position:relative;">
                        <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); font-weight:700; color:#64748b;">$</span>
                        <input type="number" step="0.01" min="0" name="saldo_inicial" required value="0.00"
                            style="width:100%; padding:10px 12px 10px 28px; font-size:16px; font-weight:700; font-family:var(--font-mono, monospace); border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; color:#0f172a;">
                    </div>
                    <p style="font-size:11.5px; color:#64748b; margin:5px 0 0 0;">
                        Dinero físico de cambio disponible en el cajón al momento de abrir la jornada. No suma como ingreso de ventas.
                    </p>
                </div>

                <div>
                    <label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">
                        Observaciones de Apertura (opcional)
                    </label>
                    <textarea name="observaciones" rows="2" placeholder="Notas sobre billetes, cambio o turno..."
                        style="width:100%; padding:8px 12px; font-size:13px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; color:#0f172a; resize:vertical;"></textarea>
                </div>
            </div>

            <div class="caja-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal_apertura')">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="font-weight:700;">Confirmar Apertura</button>
            </div>
        </form>
    </div>
</div>
