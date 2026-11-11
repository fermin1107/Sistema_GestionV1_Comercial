/**
 * Interacciones del Módulo Etiquetas
 */
document.addEventListener('DOMContentLoaded', function () {
    const checkTodos = document.getElementById('checkSeleccionarTodos');
    const checksItems = document.querySelectorAll('.check-item-etiqueta');
    const inputsCantidad = document.querySelectorAll('.input-cant-etiquetas');
    const spanTotalEtiquetas = document.getElementById('spanTotalEtiquetas');
    const spanTotalHojas = document.getElementById('spanTotalHojas');
    const formImpresion = document.getElementById('formGenerarEtiquetas');

    function recalcularTotales() {
        let total = 0;
        checksItems.forEach(ch => {
            if (ch.checked) {
                const idx = ch.dataset.idx;
                const inputQty = document.getElementById('cant_' + idx);
                const qty = inputQty ? parseInt(inputQty.value, 10) || 1 : 1;
                total += qty;
            }
        });

        if (spanTotalEtiquetas) {
            spanTotalEtiquetas.textContent = total;
        }

        if (spanTotalHojas) {
            const hojas = Math.ceil(total / 65);
            spanTotalHojas.textContent = hojas;
        }
    }

    if (checkTodos) {
        checkTodos.addEventListener('change', function () {
            checksItems.forEach(ch => {
                ch.checked = checkTodos.checked;
            });
            recalcularTotales();
        });
    }

    checksItems.forEach(ch => {
        ch.addEventListener('change', function () {
            if (!ch.checked && checkTodos) {
                checkTodos.checked = false;
            }
            recalcularTotales();
        });
    });

    inputsCantidad.forEach(inp => {
        inp.addEventListener('input', recalcularTotales);
    });

    recalcularTotales();
});
