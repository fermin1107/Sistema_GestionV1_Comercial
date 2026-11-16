/**
 * JavaScript del Módulo Empleados (Murano V2)
 */

function getEmpleadosBaseUrl() {
    if (window.EMPLEADOS_BASE_URL) {
        return window.EMPLEADOS_BASE_URL;
    }
    if (window.BASE_URL) {
        return window.BASE_URL + '/empleados';
    }
    // Fallback: detectar si la URL actual incluye /empleados
    const idx = window.location.pathname.indexOf('/empleados');
    if (idx !== -1) {
        return window.location.pathname.substring(0, idx + '/empleados'.length);
    }
    return '/empleados';
}

// MODAL EMPLEADO (ALTA Y EDICIÓN)
function abrirModalNuevoEmpleado() {
    const backdrop = document.getElementById('modalEmpleadoBackdrop');
    const form = document.getElementById('formEmpleado');
    const titulo = document.getElementById('modalEmpleadoTitulo');
    const subtitulo = document.getElementById('modalEmpleadoSubtitulo');
    const grupoActivo = document.getElementById('grupoActivo');

    if (!backdrop || !form) return;

    form.reset();
    form.action = getEmpleadosBaseUrl();
    document.getElementById('empleadoId').value = '';
    const empDirNuevo = document.getElementById('empDireccion');
    if (empDirNuevo) empDirNuevo.value = '';
    const empObsNuevo = document.getElementById('empObservaciones');
    if (empObsNuevo) empObsNuevo.value = '';
    titulo.textContent = 'Nuevo Empleado';
    subtitulo.textContent = 'Completá los datos del personal de la empresa';
    if (grupoActivo) grupoActivo.style.display = 'none';

    backdrop.style.display = 'flex';
    document.getElementById('empNombre')?.focus();
}

function abrirModalEditarEmpleado(data) {
    const backdrop = document.getElementById('modalEmpleadoBackdrop');
    const form = document.getElementById('formEmpleado');
    const titulo = document.getElementById('modalEmpleadoTitulo');
    const subtitulo = document.getElementById('modalEmpleadoSubtitulo');
    const grupoActivo = document.getElementById('grupoActivo');

    if (!backdrop || !form) return;

    form.reset();
    form.action = getEmpleadosBaseUrl() + '/' + data.id + '/editar';
    document.getElementById('empleadoId').value = data.id || '';
    document.getElementById('empNombre').value = data.nombre || '';
    document.getElementById('empPuesto').value = data.puesto || '';
    const empSueldo = document.getElementById('empSueldo');
    if (empSueldo) {
        empSueldo.value = data.sueldo_referencia || '';
    }
    document.getElementById('empTelefono').value = data.telefono || '';
    document.getElementById('empFechaIngreso').value = data.fecha_ingreso || '';

    const empDirEdit = document.getElementById('empDireccion');
    if (empDirEdit) empDirEdit.value = data.direccion || '';
    const empObsEdit = document.getElementById('empObservaciones');
    if (empObsEdit) empObsEdit.value = data.observaciones || '';

    const empActivo = document.getElementById('empActivo');
    if (empActivo) {
        empActivo.checked = Boolean(data.activo);
    }
    if (grupoActivo) {
        grupoActivo.style.display = 'block';
    }

    titulo.textContent = 'Editar Empleado';
    subtitulo.textContent = 'Modificar datos de ' + (data.nombre || 'empleado');

    backdrop.style.display = 'flex';
    document.getElementById('empNombre')?.focus();
}

function cerrarModalEmpleado() {
    const backdrop = document.getElementById('modalEmpleadoBackdrop');
    if (backdrop) backdrop.style.display = 'none';
}

// MODAL ADELANTO
function abrirModalAdelanto(empleadoId, empleadoNombre) {
    const backdrop = document.getElementById('modalAdelantoBackdrop');
    const form = document.getElementById('formAdelanto');
    const subtitulo = document.getElementById('subtituloAdelanto');

    if (!backdrop || !form) return;

    form.reset();
    form.action = getEmpleadosBaseUrl() + '/' + empleadoId + '/adelanto';
    if (subtitulo) {
        subtitulo.textContent = 'Registrar anticipo para ' + (empleadoNombre || 'el empleado');
    }

    // Set today's date
    const fechaInput = document.getElementById('adelantoFecha');
    if (fechaInput && !fechaInput.value) {
        fechaInput.value = new Date().toISOString().split('T')[0];
    }

    const medioPagoInput = document.getElementById('adelantoMedioPago');
    if (medioPagoInput) {
        medioPagoInput.value = 'efectivo';
    }

    backdrop.style.display = 'flex';
    document.getElementById('adelantoImporte')?.focus();
}

function cerrarModalAdelanto() {
    const backdrop = document.getElementById('modalAdelantoBackdrop');
    if (backdrop) backdrop.style.display = 'none';
}

// MODAL TARDANZA
function abrirModalTardanza(empleadoId, empleadoNombre) {
    const backdrop = document.getElementById('modalTardanzaBackdrop');
    const form = document.getElementById('formTardanza');
    const subtitulo = document.getElementById('subtituloTardanza');

    if (!backdrop || !form) return;

    form.reset();
    form.action = getEmpleadosBaseUrl() + '/' + empleadoId + '/tardanza';
    if (subtitulo) {
        subtitulo.textContent = 'Registrar llegada tarde para ' + (empleadoNombre || 'el empleado');
    }

    // Set today's date
    const fechaInput = document.getElementById('tardanzaFecha');
    if (fechaInput && !fechaInput.value) {
        fechaInput.value = new Date().toISOString().split('T')[0];
    }

    backdrop.style.display = 'flex';
    document.getElementById('tardanzaMinutos')?.focus();
}

function cerrarModalTardanza() {
    const backdrop = document.getElementById('modalTardanzaBackdrop');
    if (backdrop) backdrop.style.display = 'none';
}

// MODAL ELIMINAR
function abrirModalEliminar(empleadoId, empleadoNombre) {
    const backdrop = document.getElementById('modalEliminarBackdrop');
    const form = document.getElementById('formEliminar');
    const spanNombre = document.getElementById('eliminarNombreEmpleado');

    if (!backdrop || !form) return;

    form.action = getEmpleadosBaseUrl() + '/' + empleadoId + '/eliminar';
    if (spanNombre) {
        spanNombre.textContent = empleadoNombre || 'este empleado';
    }

    backdrop.style.display = 'flex';
}

function cerrarModalEliminar() {
    const backdrop = document.getElementById('modalEliminarBackdrop');
    if (backdrop) backdrop.style.display = 'none';
}

// CIERRE CON ESCAPE O CLICK AFUERA
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalEmpleado();
        cerrarModalAdelanto();
        cerrarModalTardanza();
        cerrarModalEliminar();
    }
});

document.addEventListener('click', function (e) {
    if (e.target.classList.contains('empleados-modal-backdrop')) {
        e.target.style.display = 'none';
    }
});
