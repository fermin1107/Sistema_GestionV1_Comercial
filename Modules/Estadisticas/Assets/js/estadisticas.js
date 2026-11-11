// MÓDULO ESTADÍSTICAS (MURANOV2)
// Funcionalidad de sólo lectura e interacción de interfaz

document.addEventListener('DOMContentLoaded', function () {
    // Interacción suave con filtros de período
    var periodLinks = document.querySelectorAll('.estadisticas-container a[href*="periodo="]');
    periodLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            document.body.style.cursor = 'wait';
        });
    });
});
