<?php
declare(strict_types=1);

use App\Core\Security\Csrf;
?>

<!-- MODAL REGISTRO DE ADELANTO -->
<div id="modalAdelantoBackdrop" class="empleados-modal-backdrop" style="display:none;">
    <div class="empleados-modal-card" style="max-width:440px;">
        <div class="empleados-modal-header">
            <div>
                <h3 style="margin:0; font-size:18px; font-weight:800; color:#0f172a;">Nuevo Adelanto de Sueldo</h3>
                <p id="subtituloAdelanto" style="margin:4px 0 0 0; font-size:12.5px; color:#64748b;">Registrar pago anticipado a cuenta de sueldo</p>
            </div>
            <button type="button" class="empleados-modal-close" onclick="cerrarModalAdelanto()">&times;</button>
        </div>

        <form id="formAdelanto" method="POST" action="">
            <?= Csrf::field() ?>

            <div class="empleados-modal-body">
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="adelantoFecha" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Fecha *
                    </label>
                    <input type="date" id="adelantoFecha" name="fecha" value="<?= date('Y-m-d') ?>" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="adelantoImporte" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Importe ($) *
                    </label>
                    <input type="number" step="0.01" min="0.01" id="adelantoImporte" name="importe" placeholder="0.00" required class="mono" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:15px; font-family:'JetBrains Mono', monospace; font-weight:800; color:#0f172a; box-sizing:border-box;">
                    <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">Solo importes positivos. El sistema lo computa como descuento informativo.</span>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="adelantoMedioPago" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Medio de pago *
                    </label>
                    <select id="adelantoMedioPago" name="medio_pago" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box; background-color:#ffffff; color:#0f172a;">
                        <option value="efectivo" selected>Efectivo</option>
                        <option value="transferencia">Transferencia bancaria</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="adelantoObservacion" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Detalle / Observación
                    </label>
                    <input type="text" id="adelantoObservacion" name="observacion" placeholder="Ej: Adelanto en efectivo quincena" value="Adelanto de sueldo" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>
            </div>

            <div class="empleados-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalAdelanto()">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="font-weight:700; background:#d97706; border-color:#d97706;">Registrar Adelanto</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL REGISTRO DE LLEGADA TARDE -->
<div id="modalTardanzaBackdrop" class="empleados-modal-backdrop" style="display:none;">
    <div class="empleados-modal-card" style="max-width:440px;">
        <div class="empleados-modal-header">
            <div>
                <h3 style="margin:0; font-size:18px; font-weight:800; color:#0f172a;">Nueva Llegada Tarde</h3>
                <p id="subtituloTardanza" style="margin:4px 0 0 0; font-size:12.5px; color:#64748b;">Registrar incidencia horaria de ingreso</p>
            </div>
            <button type="button" class="empleados-modal-close" onclick="cerrarModalTardanza()">&times;</button>
        </div>

        <form id="formTardanza" method="POST" action="">
            <?= Csrf::field() ?>

            <div class="empleados-modal-body">
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="tardanzaFecha" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Fecha *
                    </label>
                    <input type="date" id="tardanzaFecha" name="fecha" value="<?= date('Y-m-d') ?>" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="tardanzaMinutos" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Minutos de Demora *
                    </label>
                    <input type="number" step="1" min="1" id="tardanzaMinutos" name="minutos" placeholder="30" required class="mono" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:15px; font-family:'JetBrains Mono', monospace; font-weight:800; color:#0f172a; box-sizing:border-box;">
                    <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">Informativo. Las tardanzas no descuentan automáticamente dinero.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tardanzaObservacion" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Detalle / Motivo
                    </label>
                    <input type="text" id="tardanzaObservacion" name="observacion" placeholder="Ej: Demora en transporte público" value="Llegada tarde" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>
            </div>

            <div class="empleados-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalTardanza()">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="font-weight:700; background:#2563eb; border-color:#2563eb;">Registrar Tardanza</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CONFIRMACIÓN DE BORRADO DEFINITIVO -->
<div id="modalEliminarBackdrop" class="empleados-modal-backdrop" style="display:none;">
    <div class="empleados-modal-card" style="max-width:440px;">
        <div class="empleados-modal-header" style="border-bottom-color:#fee2e2;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg style="width:20px; height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:17px; font-weight:800; color:#991b1b;">Eliminar Empleado</h3>
                    <p style="margin:2px 0 0 0; font-size:12px; color:#64748b;">Confirmación de borrado permanente</p>
                </div>
            </div>
            <button type="button" class="empleados-modal-close" onclick="cerrarModalEliminar()">&times;</button>
        </div>

        <form id="formEliminar" method="POST" action="">
            <?= Csrf::field() ?>
            <div class="empleados-modal-body" style="font-size:13.5px; color:#334155; line-height:1.5;">
                <p style="margin:0 0 10px 0;">
                    ¿Estás seguro de que deseás eliminar a <strong id="eliminarNombreEmpleado">este empleado</strong>?
                </p>
                <div style="background:#fff1f2; border:1px solid #fecdd3; border-radius:6px; padding:10px 12px; font-size:12.5px; color:#9f1239;">
                    <strong>Atención:</strong> Esta acción no se puede deshacer. Se eliminarán permanentemente todos sus adelantos de sueldo y registros de tardanzas asociados.
                </div>
            </div>

            <div class="empleados-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalEliminar()">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="font-weight:700; background:#dc2626; border-color:#dc2626;">Sí, Eliminar Definitivamente</button>
            </div>
        </form>
    </div>
</div>
