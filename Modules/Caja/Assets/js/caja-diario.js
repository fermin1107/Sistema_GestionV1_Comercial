/**
 * MuranoV2 - Caja Diario (Frontend Logic)
 */
document.addEventListener('DOMContentLoaded', function () {
    // MODALES GENERALES
    window.abrirModal = function (idModal) {
        var el = document.getElementById(idModal);
        if (el) {
            el.classList.add('active');
            var firstInput = el.querySelector('input:not([type=hidden]):not([readonly]), select');
            if (firstInput) {
                setTimeout(function () { firstInput.focus(); }, 150);
            }
        }
    };

    window.cerrarModal = function (idModal) {
        var el = document.getElementById(idModal);
        if (el) {
            el.classList.remove('active');
        }
    };

    // Cerrar con Escape o click en backdrop
    document.querySelectorAll('.caja-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('active');
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.caja-modal-backdrop.active').forEach(function (modal) {
                modal.classList.remove('active');
            });
        }
    });

    // APERTURA DE MODAL DE MOVIMIENTO CON TIPO
    window.prepararMovimiento = function (tipo) {
        var selTipo = document.getElementById('mov_tipo');
        var title = document.getElementById('modal_movimiento_title');
        var btnSubmit = document.getElementById('btn_submit_movimiento');

        if (selTipo) {
            selTipo.value = tipo;
        }

        if (title) {
            title.textContent = tipo === 'INGRESO' ? '+ Nuevo Ingreso de Caja' : '- Nuevo Egreso de Caja';
            title.style.color = tipo === 'INGRESO' ? '#059669' : '#dc2626';
        }

        if (btnSubmit) {
            btnSubmit.className = tipo === 'INGRESO' ? 'btn btn-primary' : 'btn btn-secondary';
            if (tipo === 'EGRESO') {
                btnSubmit.style.background = '#dc2626';
                btnSubmit.style.borderColor = '#b91c1c';
                btnSubmit.style.color = '#ffffff';
            } else {
                btnSubmit.style.background = '';
                btnSubmit.style.borderColor = '';
                btnSubmit.style.color = '';
            }
        }

        filtrarCategoriasPorTipo(tipo);
        abrirModal('modal_movimiento');
    };

    // FILTRO DINÁMICO DE CATEGORÍAS SEGÚN TIPO
    function filtrarCategoriasPorTipo(tipo) {
        var select = document.getElementById('mov_categoria_id');
        if (!select) return;

        var options = select.querySelectorAll('option');
        var firstVisible = null;

        options.forEach(function (opt) {
            if (!opt.value) return; // Opción 'Sin categoría'
            var catTipo = opt.getAttribute('data-tipo');
            if (!catTipo || catTipo === tipo) {
                opt.style.display = '';
                opt.disabled = false;
                if (!firstVisible) firstVisible = opt;
            } else {
                opt.style.display = 'none';
                opt.disabled = true;
            }
        });

        // Resetear selección
        select.value = '';
    }

    var selTipoEl = document.getElementById('mov_tipo');
    if (selTipoEl) {
        selTipoEl.addEventListener('change', function () {
            filtrarCategoriasPorTipo(this.value);
            var title = document.getElementById('modal_movimiento_title');
            if (title) {
                title.textContent = this.value === 'INGRESO' ? '+ Nuevo Ingreso de Caja' : '- Nuevo Egreso de Caja';
                title.style.color = this.value === 'INGRESO' ? '#059669' : '#dc2626';
            }
        });
    }

    // MODAL DE REVERSO
    window.prepararReverso = function (movimientoId, detalle, importeFormateado) {
        var form = document.getElementById('form_reverso');
        var lblInfo = document.getElementById('reverso_mov_info');
        if (form) {
            form.action = form.getAttribute('data-base-url').replace('{id}', movimientoId);
        }
        if (lblInfo) {
            lblInfo.textContent = '#' + movimientoId + ' - ' + detalle + ' (' + importeFormateado + ')';
        }
        abrirModal('modal_reverso');
    };
});
