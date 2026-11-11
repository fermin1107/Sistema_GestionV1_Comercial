/**
 * MuranoV2 - Scripts interactivos para Pañol / Stock
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Manejo genérico de modales
    window.abrirModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    };

    window.cerrarModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    };

    // Cerrar modal al hacer clic en el backdrop fuera de la tarjeta
    document.querySelectorAll('.stock-modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });

    // 2. Disparar Movimiento Rápido desde la tabla o Kardex
    window.abrirMovimientoParaItem = function (itemStockId, codigo, descripcion, stockActual, unidad, tipoDefault = 'INGRESO') {
        const modal = document.getElementById('modalMovimientoStock');
        if (!modal) return;

        const inputItemId = document.getElementById('mov_item_stock_id');
        const displayItem = document.getElementById('mov_item_display');
        const displayStock = document.getElementById('mov_stock_actual_display');
        const tipoSel = document.getElementById('mov_tipo');
        const cantInput = document.getElementById('mov_cantidad');

        if (inputItemId) inputItemId.value = itemStockId;
        if (displayItem) displayItem.innerText = codigo + ' — ' + descripcion;
        const numStock = Number(stockActual);
        const stockTexto = !isNaN(numStock)
            ? (Math.abs(numStock - Math.round(numStock)) < 0.0001 ? Math.round(numStock) : numStock)
            : stockActual;
        if (displayStock) displayStock.innerText = stockTexto + ' ' + unidad;
        if (tipoSel) tipoSel.value = tipoDefault;
        if (cantInput) {
            cantInput.value = '';
            cantInput.focus();
        }

        actualizarTipoMovimiento();
        abrirModal('modalMovimientoStock');
    };

    // 3. Configurar Stock para un Artículo específico
    window.abrirConfigurarParaArticulo = function (artId, codigo, desc, unidad = 'unidad', min = 0, ubicacion = '', stockActual = 0) {
        const modal = document.getElementById('modalConfigurarStock');
        if (!modal) return;

        document.getElementById('cfg_articulo_id').value = artId;
        document.getElementById('cfg_articulo_search').value = codigo + ' — ' + desc;
        document.getElementById('cfg_unidad_stock').value = unidad;
        const numMin = Number(min);
        document.getElementById('cfg_stock_minimo').value = !isNaN(numMin) ? Math.round(numMin) : '0';
        document.getElementById('cfg_ubicacion').value = ubicacion;

        const inputActual = document.getElementById('cfg_stock_actual') || document.getElementById('cfg_stock_inicial');
        if (inputActual) {
            const numActual = Number(stockActual);
            inputActual.value = !isNaN(numActual) ? Math.round(numActual) : '0';
        }

        abrirModal('modalConfigurarStock');
    };

    window.abrirNuevoConfigurar = function () {
        const modal = document.getElementById('modalConfigurarStock');
        if (!modal) return;

        document.getElementById('cfg_articulo_id').value = '';
        document.getElementById('cfg_articulo_search').value = '';
        document.getElementById('cfg_unidad_stock').value = 'unidad';
        document.getElementById('cfg_stock_minimo').value = '0';
        document.getElementById('cfg_ubicacion').value = '';

        const inputActual = document.getElementById('cfg_stock_actual') || document.getElementById('cfg_stock_inicial');
        if (inputActual) {
            inputActual.value = '0';
        }

        abrirModal('modalConfigurarStock');
    };

    // 4. Cambios visuales según Tipo de Movimiento
    window.actualizarTipoMovimiento = function () {
        const tipoSel = document.getElementById('mov_tipo');
        const btnSubmit = document.getElementById('mov_btn_submit');
        if (!tipoSel || !btnSubmit) return;

        const val = tipoSel.value;
        if (val === 'INGRESO') {
            btnSubmit.style.background = '#059669';
            btnSubmit.innerText = 'Registrar Ingreso (+)';
        } else if (val === 'EGRESO') {
            btnSubmit.style.background = '#dc2626';
            btnSubmit.innerText = 'Registrar Egreso (-)';
        } else if (val === 'AJUSTE_POSITIVO') {
            btnSubmit.style.background = '#047857';
            btnSubmit.innerText = 'Registrar Ajuste Positivo (+)';
        } else if (val === 'AJUSTE_NEGATIVO') {
            btnSubmit.style.background = '#d97706';
            btnSubmit.innerText = 'Registrar Ajuste Negativo (-)';
        }
    };

    // 5. Buscador de artículos con autocompletado en modal de configuración
    const inputSearchArt = document.getElementById('cfg_articulo_search');
    const dropResults = document.getElementById('cfg_articulos_dropdown');

    if (inputSearchArt && dropResults) {
        let debounceTimer = null;

        inputSearchArt.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            const query = inputSearchArt.value.trim();

            if (query.length < 2) {
                dropResults.style.display = 'none';
                dropResults.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(function () {
                const apiUrl = window.STOCK_API_ARTICULOS_URL || '/stock/api/articulos';
                const url = apiUrl + '?q=' + encodeURIComponent(query);

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.ok || !data.resultados || data.resultados.length === 0) {
                            dropResults.innerHTML = '<div style="padding:10px 14px; color:#94a3b8; font-size:12.5px;">No se encontraron artículos</div>';
                            dropResults.style.display = 'block';
                            return;
                        }

                        let html = '';
                        data.resultados.forEach(function (art) {
                            const badgeStock = art.tiene_stock
                                ? `<span style="font-size:10px; background:#e2e8f0; color:#475569; padding:2px 6px; border-radius:3px;">Stock: ${art.stock_actual}</span>`
                                : `<span style="font-size:10px; background:rgba(16,185,129,0.15); color:#059669; padding:2px 6px; border-radius:3px;">+ Nuevo en Pañol</span>`;

                            html += `
                                <div class="articulo-dropdown-item" data-id="${art.id}" data-codigo="${art.codigo}" data-desc="${art.descripcion}" data-precio="${art.precio}">
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <span class="mono" style="font-weight:700; color:#0f172a; font-size:13px;">${art.codigo}</span>
                                        ${badgeStock}
                                    </div>
                                    <div style="font-size:12px; color:#64748b; margin-top:2px;">${art.descripcion}</div>
                                </div>
                            `;
                        });

                        dropResults.innerHTML = html;
                        dropResults.style.display = 'block';

                        // Click en un ítem de la lista
                        dropResults.querySelectorAll('.articulo-dropdown-item').forEach(function (el) {
                            el.addEventListener('click', function () {
                                const id = el.getAttribute('data-id');
                                const codigo = el.getAttribute('data-codigo');
                                const desc = el.getAttribute('data-desc');

                                document.getElementById('cfg_articulo_id').value = id;
                                inputSearchArt.value = codigo + ' — ' + desc;
                                dropResults.style.display = 'none';
                            });
                        });
                    })
                    .catch(() => {
                        dropResults.style.display = 'none';
                    });
            }, 250);
        });

        // Ocultar si se hace click fuera
        document.addEventListener('click', function (e) {
            if (!inputSearchArt.contains(e.target) && !dropResults.contains(e.target)) {
                dropResults.style.display = 'none';
            }
        });
    }
});
