<?php declare(strict_types=1); ?>
<!-- MODAL REVERSAR MOVIMIENTO -->
<div id="modal_reverso" class="caja-modal-backdrop">
    <div class="caja-modal-dialog">
        <div class="caja-modal-header" style="background:#fee2e2;">
            <h3 style="color:#b91c1c;">Reversar Movimiento</h3>
            <button type="button" class="caja-modal-close" onclick="cerrarModal('modal_reverso')">&times;</button>
        </div>
        <form method="POST" id="form_reverso" data-base-url="<?= url('/caja/movimientos/{id}/reversar') ?>" action="#">
            <?= \App\Core\Security\Csrf::field() ?>
            
            <div class="caja-modal-body">
                <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:12px 14px; margin-bottom:16px;">
                    <div style="font-size:12px; color:#991b1b; font-weight:700;">Movimiento a compensar:</div>
                    <div id="reverso_mov_info" style="font-size:13.5px; font-weight:600; color:#7f1d1d; margin-top:2px;">—</div>
                </div>

                <p style="font-size:12.5px; color:#64748b; line-height:1.4; margin:0 0 16px 0;">
                    Esta acción <strong>no borrará</strong> el movimiento original. Generará un contra-asiento compensatorio con signo opuesto y trazabilidad inmutable.
                </p>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">
                        Motivo obligatorio del Reverso *
                    </label>
                    <input type="text" name="motivo" required placeholder="Ej: Error de tipeo, Ticket duplicado, Devolución..."
                        style="width:100%; padding:9px 12px; font-size:13.5px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; color:#0f172a;">
                </div>
            </div>

            <div class="caja-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal_reverso')">Cancelar</button>
                <button type="submit" class="btn btn-secondary" style="background:#dc2626; border-color:#b91c1c; color:#ffffff; font-weight:700;">
                    Confirmar Reverso
                </button>
            </div>
        </form>
    </div>
</div>
