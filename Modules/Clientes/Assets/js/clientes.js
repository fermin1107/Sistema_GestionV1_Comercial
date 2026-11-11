/**
 * Módulo Clientes - Scripts cliente MuranoV2
 */
document.addEventListener('DOMContentLoaded', () => {
    // Manejo de búsqueda en tiempo real opcional o foco rápido
    const searchInput = document.querySelector('.clientes-search-input');
    if (searchInput) {
        // Atajo teclado '/' para buscar
        window.addEventListener('keydown', (e) => {
            if (e.key === '/' && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        });
    }

    // Auto-formato visual sutil para CUIT/DNI mientras se escribe
    const cuitInput = document.getElementById('cuit_dni');
    if (cuitInput) {
        cuitInput.addEventListener('blur', () => {
            const raw = cuitInput.value.replace(/[^0-9]/g, '');
            if (raw.length === 11) {
                // Formato CUIT 20-12345678-9
                cuitInput.value = `${raw.slice(0, 2)}-${raw.slice(2, 10)}-${raw.slice(10)}`;
            }
        });
    }
});
