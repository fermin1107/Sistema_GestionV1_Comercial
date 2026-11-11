/**
 * Módulo Lista de Precios - Scripts de interacción
 * Toggle de estado activo / inactivo.
 * La apertura y edición del modal se unifica a través de modal_articulo.php
 */
document.addEventListener('DOMContentLoaded', function () {
    // Cambio de estado activo / inactivo
    document.querySelectorAll('.btn-toggle-estado').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.id;
            const codigo = btn.dataset.codigo;
            if (!confirm('¿Deseas cambiar el estado activo/inactivo del concepto ' + codigo + '?')) {
                return;
            }

            fetch(window.location.origin + '/MuranoV2_Hosting/public/precios/' + encodeURIComponent(id) + '/estado', {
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
                // Fallback con post directo
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.origin + '/MuranoV2_Hosting/public/precios/' + encodeURIComponent(id) + '/estado';
                document.body.appendChild(form);
                form.submit();
            });
        });
    });
});
