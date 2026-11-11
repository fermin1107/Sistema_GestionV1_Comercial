/**
 * MuranoV2 - Caja Cierre & Arqueo (Frontend Calculation & Preview)
 */
document.addEventListener('DOMContentLoaded', function () {
    var inputContado = document.getElementById('cierre_efectivo_contado');
    var spanTeorico = document.getElementById('cierre_efectivo_teorico_display');
    var spanDiferencia = document.getElementById('cierre_diferencia_display');
    var boxDiferencia = document.getElementById('cierre_diferencia_box');
    var groupObservaciones = document.getElementById('group_observaciones_cierre');

    if (inputContado && spanTeorico && spanDiferencia) {
        var teorico = parseFloat(inputContado.getAttribute('data-teorico') || '0');

        inputContado.addEventListener('input', function () {
            var contadoVal = parseFloat(this.value);
            if (isNaN(contadoVal)) {
                spanDiferencia.textContent = '—';
                if (boxDiferencia) {
                    boxDiferencia.className = 'caja-kpi-card';
                }
                return;
            }

            var diferencia = contadoVal - teorico;
            var difFormateada = new Intl.NumberFormat('es-AR', {
                style: 'currency',
                currency: 'ARS',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(Math.abs(diferencia));

            if (Math.abs(diferencia) < 0.009) {
                spanDiferencia.textContent = '$ 0,00 (Exacto)';
                spanDiferencia.className = 'arqueo-dif-exacto';
            } else if (diferencia > 0) {
                spanDiferencia.textContent = '+ ' + difFormateada + ' (Sobrante)';
                spanDiferencia.className = 'arqueo-dif-sobrante';
            } else {
                spanDiferencia.textContent = '- ' + difFormateada + ' (Faltante)';
                spanDiferencia.className = 'arqueo-dif-faltante';
            }
        });
    }

    window.prepararCierreModal = function () {
        if (inputContado) {
            inputContado.value = '';
            if (spanDiferencia) {
                spanDiferencia.textContent = 'Ingrese el monto contado';
                spanDiferencia.className = '';
            }
        }
        if (typeof window.abrirModal === 'function') {
            window.abrirModal('modal_cierre');
        }
    };
});
