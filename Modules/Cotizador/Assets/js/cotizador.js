/**
 * Cotizador de Mostrador MuranoV2 - Gestión de Pestañas
 */
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.cotizador-tab-btn');
    const tabPanes = document.querySelectorAll('.cotizador-tab-pane');

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-tab');

            tabButtons.forEach(b => b.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            const targetPane = document.getElementById(targetId);
            if (targetPane) {
                targetPane.classList.add('active');
            }

            // Persistir pestaña activa en sessionStorage
            sessionStorage.setItem('cotizador_active_tab', targetId);
        });
    });

    // Restaurar pestaña activa guardada
    const savedTab = sessionStorage.getItem('cotizador_active_tab');
    if (savedTab) {
        const btn = document.querySelector(`.cotizador-tab-btn[data-tab="${savedTab}"]`);
        if (btn) {
            btn.click();
        }
    }

    // ========================================================
    // GESTIÓN DE COEFICIENTES POR TIPOLOGÍA (PESTAÑA 1)
    // ========================================================
    const selectTipologia = document.getElementById('selectTipologiaAdmin');
    if (selectTipologia) {
        selectTipologia.addEventListener('change', function () {
            if (typeof window.cambiarTipologiaAdmin === 'function') {
                window.cambiarTipologiaAdmin(this.value);
            } else {
                const chosen = this.value;
                document.querySelectorAll('.tipologia-card-group').forEach(g => g.style.display = 'none');
                const activeGroup = document.getElementById(`tip-group-${chosen}`);
                if (activeGroup) activeGroup.style.display = 'block';
                try { sessionStorage.setItem('cotizador_active_tipologia', chosen); } catch(e) {}
            }
        });

        // Restaurar tipología seleccionada si existe en sessionStorage
        try {
            const savedTip = sessionStorage.getItem('cotizador_active_tipologia');
            if (savedTip && selectTipologia.querySelector(`option[value="${savedTip}"]`)) {
                if (typeof window.cambiarTipologiaAdmin === 'function') {
                    window.cambiarTipologiaAdmin(savedTip);
                } else {
                    selectTipologia.value = savedTip;
                    selectTipologia.dispatchEvent(new Event('change'));
                }
            }
        } catch(e) {}
    }

    // Botones de Guardar Coeficientes
    const saveButtons = document.querySelectorAll('.btn-guardar-coef-tipologia');
    saveButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const tipologiaCodigo = this.getAttribute('data-tipologia');
            if (typeof window.guardarCoeficientesTipologiaBtn === 'function') {
                window.guardarCoeficientesTipologiaBtn(this, tipologiaCodigo);
            }
        });
    });
});
