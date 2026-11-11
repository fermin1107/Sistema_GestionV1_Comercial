<?php declare(strict_types=1); ?>
<!-- MODAL NUEVO MOVIMIENTO MANUAL -->
<div id="modal_movimiento" class="caja-modal-backdrop">
    <div class="caja-modal-dialog">
        <div class="caja-modal-header">
            <h3 id="modal_movimiento_title">Nuevo Movimiento de Caja</h3>
            <button type="button" class="caja-modal-close" onclick="cerrarModal('modal_movimiento')">&times;</button>
        </div>
        <form method="POST" action="<?= url('/caja/movimientos') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="caja_id" value="<?= htmlspecialchars((string)($caja?->id ?? 1), ENT_QUOTES) ?>">
            
            <div class="caja-modal-body">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Tipo de Movimiento *</label>
                        <select name="tipo" id="mov_tipo" required style="width:100%; padding:8px 10px; border-radius:6px; border:1px solid #cbd5e1; font-weight:700; font-size:13px; background:#ffffff;">
                            <option value="INGRESO">INGRESO (+)</option>
                            <option value="EGRESO">EGRESO (-)</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Importe *</label>
                        <div style="position:relative;">
                            <span style="position:absolute; left:10px; top:50%; transform:translateY(-50%); font-weight:700; color:#64748b;">$</span>
                            <input type="number" step="0.01" min="0.01" name="importe" required placeholder="0.00"
                                style="width:100%; padding:8px 10px 8px 24px; font-size:14px; font-weight:700; font-family:var(--font-mono, monospace); border:1px solid #cbd5e1; border-radius:6px; background:#ffffff;">
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">
                        Detalle / Concepto *
                    </label>
                    <input type="text" name="detalle" required placeholder="Ej: Flete Virginia, Cinta Scotch, Vale Jesús, Taxi chicos..."
                        style="width:100%; padding:9px 12px; font-size:13.5px; font-weight:600; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; color:#0f172a;">
                    <p style="font-size:11px; color:#64748b; margin:4px 0 0 0;">Descripción clara y obligatoria para la planilla diaria.</p>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Medio de Pago *</label>
                        <select name="medio_pago" required style="width:100%; padding:8px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px; background:#ffffff;">
                            <?php foreach ($mediosPago as $codMedio => $nomMedio): ?>
                                <option value="<?= htmlspecialchars($codMedio, ENT_QUOTES) ?>" <?= $codMedio === 'efectivo' ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($nomMedio, ENT_QUOTES) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Categoría</label>
                        <select name="categoria_id" id="mov_categoria_id" style="width:100%; padding:8px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px; background:#ffffff;">
                            <option value="">-- Sin categoría --</option>
                            <?php foreach ($categoriasIngreso as $ci): ?>
                                <option value="<?= $ci->id ?>" data-tipo="INGRESO"><?= htmlspecialchars($ci->nombre, ENT_QUOTES) ?></option>
                            <?php endforeach; ?>
                            <?php foreach ($categoriasEgreso as $ce): ?>
                                <option value="<?= $ce->id ?>" data-tipo="EGRESO"><?= htmlspecialchars($ce->nombre, ENT_QUOTES) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Observaciones adicionales</label>
                    <textarea name="observaciones" rows="2" placeholder="Notas, número de comprobante o aclaraciones..."
                        style="width:100%; padding:8px 10px; font-size:12.5px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; resize:vertical;"></textarea>
                </div>
            </div>

            <div class="caja-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal_movimiento')">Cancelar</button>
                <button type="submit" id="btn_submit_movimiento" class="btn btn-primary" style="font-weight:700;">Guardar Movimiento</button>
            </div>
        </form>
    </div>
</div>
