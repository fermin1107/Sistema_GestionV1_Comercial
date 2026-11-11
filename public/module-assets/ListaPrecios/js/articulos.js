/**
 * Módulo Lista de Precios - Scripts de interacción
 * Control de modales, edición comercial y técnica (Público/Empresa),
 * confirmación de estado y AJAX.
 */
document.addEventListener('DOMContentLoaded', function () {
    const modalBackdrop = document.getElementById('modalArticulo');
    const modalForm = document.getElementById('formArticulo');
    const modalTitulo = document.getElementById('modalArticuloTitulo');
    const btnNuevo = document.getElementById('btnNuevoArticulo');
    const btnCerrar = document.getElementById('btnCerrarModal');
    const btnCancelar = document.getElementById('btnCancelarModal');
    const boxMotivo = document.getElementById('boxMotivoCambio');

    // Función para abrir modal en modo Alta
    function abrirModalNuevo() {
        if (!modalForm) return;
        modalForm.reset();
        document.getElementById('artId').value = '';
        document.getElementById('artActivo').checked = true;
        if (boxMotivo) boxMotivo.style.display = 'none';

        const tipoSelect = document.getElementById('artTipoItem');
        if (tipoSelect) tipoSelect.value = 'material';

        const unidadInput = document.getElementById('artUnidad');
        if (unidadInput) unidadInput.value = 'u';

        if (modalTitulo) modalTitulo.textContent = 'Nuevo Concepto';
        if (modalBackdrop) modalBackdrop.classList.add('open');
        document.getElementById('artCodigo').focus();
    }

    // Función para abrir modal en modo Edición
    function abrirModalEdicion(btn) {
        if (!modalForm) return;
        modalForm.reset();

        const id = btn.dataset.id || '';
        const codigo = btn.dataset.codigo || '';
        const descripcion = btn.dataset.descripcion || '';
        const tipoItem = btn.dataset.tipoItem || 'material';
        const precioPublico = btn.dataset.precioPublico || btn.dataset.precio || '';
        const precioEmpresa = btn.dataset.precioEmpresa || precioPublico;
        const unidad = btn.dataset.unidad || 'u';
        const linea = btn.dataset.linea || '';
        const largo = btn.dataset.largo || '';
        const peso = btn.dataset.peso || '';
        const categoria = btn.dataset.categoria || '';
        const codigoCategoria = btn.dataset.codigoCategoria || '';
        const proveedor = btn.dataset.proveedor || '';
        const activo = btn.dataset.activo === '1';

        document.getElementById('artId').value = id;
        document.getElementById('artCodigo').value = codigo;
        document.getElementById('artDescripcion').value = descripcion;

        const tipoSelect = document.getElementById('artTipoItem');
        if (tipoSelect) tipoSelect.value = tipoItem;

        const pubInput = document.getElementById('artPrecioPublico');
        if (pubInput) pubInput.value = precioPublico;

        const empInput = document.getElementById('artPrecioEmpresa');
        if (empInput) empInput.value = precioEmpresa;

        const unidadInput = document.getElementById('artUnidad');
        if (unidadInput) unidadInput.value = unidad;

        const lineaInput = document.getElementById('artLinea');
        if (lineaInput) lineaInput.value = linea;

        const largoInput = document.getElementById('artLargo');
        if (largoInput) largoInput.value = largo;

        const pesoInput = document.getElementById('artPeso');
        if (pesoInput) pesoInput.value = peso;

        const catInput = document.getElementById('artCategoria');
        if (catInput) catInput.value = categoria;

        const codCatInput = document.getElementById('artCodigoCategoria');
        if (codCatInput) codCatInput.value = codigoCategoria;

        const provInput = document.getElementById('artProveedor');
        if (provInput) provInput.value = proveedor;

        const activoInput = document.getElementById('artActivo');
        if (activoInput) activoInput.checked = activo;

        if (boxMotivo) boxMotivo.style.display = 'block';

        if (modalTitulo) modalTitulo.textContent = 'Editar Concepto #' + codigo;
        if (modalBackdrop) modalBackdrop.classList.add('open');
    }

    function cerrarModal() {
        if (modalBackdrop) modalBackdrop.classList.remove('open');
    }

    if (btnNuevo) {
        btnNuevo.addEventListener('click', abrirModalNuevo);
    }
    if (btnCerrar) {
        btnCerrar.addEventListener('click', cerrarModal);
    }
    if (btnCancelar) {
        btnCancelar.addEventListener('click', cerrarModal);
    }

    // Cerrar al clickear fuera del contenedor blanco
    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', function (e) {
            if (e.target === modalBackdrop) {
                cerrarModal();
            }
        });
    }

    // Botones de edición en la tabla
    document.querySelectorAll('.btn-editar-articulo').forEach(function (btn) {
        btn.addEventListener('click', function () {
            abrirModalEdicion(btn);
        });
    });

    // Envío del formulario de artículo
    if (modalForm) {
        modalForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(modalForm);
            const btnSubmit = modalForm.querySelector('button[type="submit"]');
            const originalText = btnSubmit.innerHTML;

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = 'Guardando...';

            fetch(modalForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
                if (data.ok) {
                    cerrarModal();
                    window.location.reload();
                } else {
                    alert(data.mensaje || 'Error al guardar el concepto.');
                }
            })
            .catch(err => {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
                alert('Ocurrió un error inesperado al procesar la solicitud.');
            });
        });
    }

    // Cambio de estado activo / inactivo
    document.querySelectorAll('.btn-toggle-estado').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.id;
            const codigo = btn.dataset.codigo;
            if (!confirm('¿Deseas cambiar el estado activo/inactivo del concepto ' + codigo + '?')) {
                return;
            }

            fetch('/precios/' + encodeURIComponent(id) + '/estado', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    window.location.reload();
                } else {
                    alert(data.mensaje || 'Error al modificar estado.');
                }
            })
            .catch(err => {
                alert('Ocurrió un error inesperado al modificar el estado.');
            });
        });
    });
});
