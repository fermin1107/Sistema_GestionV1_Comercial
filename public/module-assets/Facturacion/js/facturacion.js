/**
 * Módulo Facturación - Scripts cliente MuranoV2
 */
document.addEventListener('DOMContentLoaded', () => {
    // Actualizar nombre de archivo seleccionado en dropzone
    const fileInputs = document.querySelectorAll('input[type="file"][accept*="pdf"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', () => {
            const fileNameDisplay = document.getElementById('selected-file-name');
            if (fileNameDisplay && input.files && input.files.length > 0) {
                const file = input.files[0];
                fileNameDisplay.textContent = `Archivo seleccionado: ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                fileNameDisplay.style.display = 'block';
            }
        });
    });
});
