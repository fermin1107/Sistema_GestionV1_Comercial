<?php
declare(strict_types=1);

use App\Core\Security\Csrf;
?>
<script>
window.EMPLEADOS_BASE_URL = '<?= url('/empleados') ?>';
</script>

<!-- MODAL CREACIÓN / EDICIÓN EMPLEADO -->
<div id="modalEmpleadoBackdrop" class="empleados-modal-backdrop" style="display:none;">
    <div class="empleados-modal-card">
        <div class="empleados-modal-header">
            <div>
                <h3 id="modalEmpleadoTitulo" style="margin:0; font-size:18px; font-weight:800; color:#0f172a;">Nuevo Empleado</h3>
                <p id="modalEmpleadoSubtitulo" style="margin:4px 0 0 0; font-size:12.5px; color:#64748b;">Completá los datos del personal de la empresa</p>
            </div>
            <button type="button" class="empleados-modal-close" onclick="cerrarModalEmpleado()">&times;</button>
        </div>

        <form id="formEmpleado" method="POST" action="<?= url('/empleados') ?>">
            <?= Csrf::field() ?>
            <input type="hidden" id="empleadoId" name="id" value="">

            <div class="empleados-modal-body">
                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="empNombre" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Nombre Completo *
                    </label>
                    <input type="text" id="empNombre" name="nombre" class="form-control" placeholder="Ej: Mario Gómez" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>

                <div style="display:grid; grid-template-columns: <?= \App\Core\Auth\Auth::isAdmin() ? '1fr 1fr' : '1fr' ?>; gap:12px; margin-bottom:14px;">
                    <div class="form-group">
                        <label class="form-label" for="empPuesto" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                            Puesto / Área *
                        </label>
                        <input type="text" id="empPuesto" name="puesto" class="form-control" placeholder="Ej: Taller, Montaje, Ventas" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                    </div>

                    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                    <div class="form-group">
                        <label class="form-label" for="empSueldo" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                            Sueldo Referencia ($) *
                        </label>
                        <input type="number" step="0.01" min="0" id="empSueldo" name="sueldo_referencia" class="form-control mono" placeholder="0.00" required style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; font-family:'JetBrains Mono', monospace; font-weight:700; box-sizing:border-box;">
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:14px;">
                    <div class="form-group">
                        <label class="form-label" for="empTelefono" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                            Teléfono / Contacto
                        </label>
                        <input type="text" id="empTelefono" name="telefono" class="form-control" placeholder="Ej: 11 2345-6789" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="empFechaIngreso" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                            Fecha de Ingreso
                        </label>
                        <input type="date" id="empFechaIngreso" name="fecha_ingreso" class="form-control" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="empDireccion" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Dirección / Domicilio
                    </label>
                    <input type="text" id="empDireccion" name="direccion" class="form-control" placeholder="Ej: Av. San Martín 1234, San Isidro" style="width:100%; height:38px; border:1px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; box-sizing:border-box;">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label class="form-label" for="empObservaciones" style="font-weight:700; font-size:13px; color:#1e293b; display:block; margin-bottom:6px;">
                        Observaciones / Notas
                    </label>
                    <textarea id="empObservaciones" name="observaciones" class="form-control" rows="2" placeholder="Notas sobre legajo, disponibilidad, etc." style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px 12px; font-size:13px; box-sizing:border-box; resize:vertical; font-family:inherit;"></textarea>
                </div>

                <div id="grupoActivo" class="form-group" style="display:none; margin-top:6px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:#334155; cursor:pointer;">
                        <input type="checkbox" id="empActivo" name="activo" value="1" checked style="width:16px; height:16px; accent-color:var(--brand-primary, #059669);">
                        <span>Empleado activo en la empresa</span>
                    </label>
                </div>
            </div>

            <div class="empleados-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalEmpleado()">Cancelar</button>
                <button type="submit" id="btnGuardarEmpleado" class="btn btn-primary" style="font-weight:700;">Guardar Empleado</button>
            </div>
        </form>
    </div>
</div>
