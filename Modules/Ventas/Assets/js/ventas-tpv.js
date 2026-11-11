/**
 * MuranoV2 - Lógica interactiva del TPV Mostrador (Ventas)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Estado del Carrito
    let carrito = [];
    let cartToken = 'pos_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
    function regenerarCartToken() {
        cartToken = 'pos_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
    }
    let clienteSeleccionado = { id: null, nombre: 'Consumidor final' };
    let formaPagoSeleccionada = 'efectivo';
    let estadoPagoSeleccionado = 'pagado';
    let descuentoTipo = 'porcentaje';
    let descuentoValor = 0.0;

    // Elementos DOM
    const inputSearch = document.getElementById('tpv_search_input');
    const dropdownResults = document.getElementById('tpv_dropdown_results');
    const tbodyCart = document.getElementById('tpv_cart_tbody');
    const emptyRow = document.getElementById('tpv_cart_empty');

    const txtSubtotal = document.getElementById('tpv_resumen_subtotal');
    const txtItemsCount = document.getElementById('tpv_resumen_items_count');
    const txtDescuentoMonto = document.getElementById('tpv_resumen_descuento_monto');
    const inputDescuentoValor = document.getElementById('tpv_descuento_valor');
    const txtNeto = document.getElementById('tpv_resumen_neto');
    const txtIvaLabel = document.getElementById('tpv_resumen_iva_label');
    const txtIvaMonto = document.getElementById('tpv_resumen_iva_monto');
    const selectAlicuotaIva = document.getElementById('tpv_iva_porcentaje');
    const selectCondicionIva = document.getElementById('tpv_cliente_condicion_iva');
    const badgeClienteInfo = document.getElementById('tpv_cliente_badge_info');
    const badgeNombre = document.getElementById('tpv_badge_nombre');
    const badgeCuit = document.getElementById('tpv_badge_cuit');
    const badgeCondicion = document.getElementById('tpv_badge_condicion');
    const txtTotal = document.getElementById('tpv_resumen_total');

    const btnConfirmar = document.getElementById('tpv_btn_confirmar');
    const btnVaciar = document.getElementById('tpv_btn_vaciar');

    // 1. Formateador de moneda argentina
    function formatearDinero(num) {
        return '$ ' + Number(num).toLocaleString('es-AR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    // Formateador de cantidades limpias sin decimales innecesarios (ej: 24 en vez de 24.002000000000002)
    function formatearCantidad(cant) {
        if (cant === null || cant === undefined) return '0';
        const num = Number(cant);
        if (isNaN(num)) return '0';
        const redondeado = Math.round(num * 100) / 100;
        if (Math.abs(redondeado - Math.round(redondeado)) < 0.0001) {
            return Math.round(redondeado).toLocaleString('es-AR');
        }
        return redondeado.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    // 2. Renderizado del Carrito
    function renderizarCarrito() {
        if (!tbodyCart) return;

        // Limpiar filas excepto la vacía
        const filas = tbodyCart.querySelectorAll('tr:not(#tpv_cart_empty)');
        filas.forEach(f => f.remove());

        if (carrito.length === 0) {
            if (emptyRow) emptyRow.style.display = '';
            if (btnConfirmar) btnConfirmar.disabled = true;
            if (btnVaciar) btnVaciar.disabled = true;
            actualizarTotales();
            return;
        }

        if (emptyRow) emptyRow.style.display = 'none';
        if (btnConfirmar) btnConfirmar.disabled = false;
        if (btnVaciar) btnVaciar.disabled = false;

        carrito.forEach((item, index) => {
            const tr = document.createElement('tr');

            const stockBadge = item.es_manual
                ? '<span style="font-size:11.5px; color:#64748b;">Manual</span>'
                : (!item.controla_stock
                    ? '<span style="font-size:11px; font-weight:700; color:#475569; background:#f1f5f9; padding:2px 7px; border-radius:4px; border:1px solid #e2e8f0;">Servicio</span>'
                    : `<span style="font-weight:700; color:${item.stock_disponible <= 2 ? '#dc2626' : '#0f172a'}; font-size:12.5px;">${formatearCantidad(item.stock_disponible)} <span style="font-size:11px; font-weight:normal; color:#64748b;">disp.</span></span>`
                );

            tr.innerHTML = `
                <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div class="tpv-item-thumb">
                            <svg style="width:20px; height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <div>
                            <div style="font-weight:700; color:#0f172a; font-size:13.5px;">${escapeHtml(item.descripcion)}</div>
                            <div style="display:flex; gap:6px; font-size:11.5px; color:#64748b; margin-top:2px;">
                                <span class="mono" style="font-weight:600; color:var(--brand-primary,#d97706);">${escapeHtml(item.codigo)}</span>
                                <span>&bull;</span>
                                <span>${escapeHtml(item.categoria || 'General')}</span>
                            </div>
                        </div>
                    </div>
                </td>
                <td style="text-align:center;">${stockBadge}</td>
                <td style="text-align:center;">
                    <div class="tpv-stepper">
                        <button type="button" class="tpv-stepper-btn btn-dec" data-idx="${index}">-</button>
                        <input type="number" min="1" step="1" class="tpv-stepper-input input-cant" data-idx="${index}" value="${item.cantidad}">
                        <button type="button" class="tpv-stepper-btn btn-inc" data-idx="${index}">+</button>
                    </div>
                </td>
                <td style="text-align:right; font-family:var(--font-mono); font-weight:600; color:#0f172a;">
                    ${formatearDinero(item.precio)}
                </td>
                <td style="text-align:right; font-family:var(--font-mono); font-weight:800; font-size:14px; color:#0f172a;">
                    ${formatearDinero(item.subtotal)}
                </td>
                <td style="text-align:center;">
                    <button type="button" class="btn-del" data-idx="${index}" style="background:transparent; border:none; color:#ef4444; cursor:pointer; padding:4px;" title="Quitar ítem">
                        <svg style="width:16px; height:16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </td>
            `;

            tbodyCart.appendChild(tr);
        });

        // Eventos en los controles de la tabla
        tbodyCart.querySelectorAll('.btn-dec').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.getAttribute('data-idx'));
                modificarCantidad(idx, -1);
            });
        });

        tbodyCart.querySelectorAll('.btn-inc').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.getAttribute('data-idx'));
                modificarCantidad(idx, 1);
            });
        });

        tbodyCart.querySelectorAll('.input-cant').forEach(inp => {
            inp.addEventListener('change', function () {
                const idx = parseInt(this.getAttribute('data-idx'));
                const val = parseFloat(this.value) || 1;
                establecerCantidad(idx, val);
            });
        });

        tbodyCart.querySelectorAll('.btn-del').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.getAttribute('data-idx'));
                eliminarItem(idx);
            });
        });

        actualizarTotales();
    }

    // 3. Modificar Cantidad en Carrito
    function modificarCantidad(index, delta) {
        if (!carrito[index]) return;
        const item = carrito[index];
        const nuevaCant = item.cantidad + delta;

        if (nuevaCant <= 0) {
            eliminarItem(index);
            return;
        }

        if (!item.es_manual && item.controla_stock && item.stock_disponible !== null && nuevaCant > item.stock_disponible) {
            mostrarToastAlerta(`Stock disponible insuficiente (${item.stock_disponible} unidades).`);
            return;
        }

        item.cantidad = nuevaCant;
        item.subtotal = Math.round(item.cantidad * item.precio * 100) / 100;
        renderizarCarrito();
    }

    function establecerCantidad(index, cantidad) {
        if (!carrito[index]) return;
        const item = carrito[index];
        if (cantidad <= 0) {
            eliminarItem(index);
            return;
        }

        if (!item.es_manual && item.controla_stock && item.stock_disponible !== null && cantidad > item.stock_disponible) {
            mostrarToastAlerta(`Stock disponible insuficiente (${item.stock_disponible} unidades).`);
            item.cantidad = Math.max(1, item.stock_disponible);
        } else {
            item.cantidad = cantidad;
        }

        item.subtotal = Math.round(item.cantidad * item.precio * 100) / 100;
        renderizarCarrito();
    }

    function eliminarItem(index) {
        carrito.splice(index, 1);
        renderizarCarrito();
    }

    // 4. Actualizar Totales del Resumen
    function actualizarTotales() {
        let subtotal = 0.0;
        let count = 0;

        carrito.forEach(it => {
            subtotal += it.subtotal;
            count += it.cantidad;
        });

        // Validar que el descuento en efectivo se aplique únicamente para Consumidor Final
        const condicionActual = selectCondicionIva ? selectCondicionIva.value : 'Consumidor Final';
        const esConsumidorFinal = (condicionActual === 'Consumidor Final');
        const esEfectivo = (formaPagoSeleccionada === 'efectivo');
        const permiteDescuento = esConsumidorFinal && esEfectivo;

        if (inputDescuentoValor) {
            if (!permiteDescuento) {
                inputDescuentoValor.disabled = true;
                inputDescuentoValor.style.backgroundColor = '#f1f5f9';
                inputDescuentoValor.style.color = '#94a3b8';
                inputDescuentoValor.title = 'Descuento aplicable únicamente para pago en efectivo a Consumidor Final';
            } else {
                inputDescuentoValor.disabled = false;
                inputDescuentoValor.style.backgroundColor = '';
                inputDescuentoValor.style.color = '';
                inputDescuentoValor.title = 'Porcentaje de descuento en efectivo para Consumidor Final';
            }
        }

        descuentoValor = permiteDescuento ? (parseFloat(inputDescuentoValor?.value) || 0.0) : 0.0;
        let montoDesc = 0.0;

        if (permiteDescuento && descuentoValor > 0) {
            if (descuentoTipo === 'porcentaje') {
                descuentoValor = Math.min(100, Math.max(0, descuentoValor));
                montoDesc = Math.round((subtotal * (descuentoValor / 100)) * 100) / 100;
            } else {
                montoDesc = Math.min(subtotal, Math.max(0, descuentoValor));
            }
        } else {
            montoDesc = 0.0;
        }

        const total = Math.max(0, Math.round((subtotal - montoDesc) * 100) / 100);
        const alicuota = parseFloat(selectAlicuotaIva?.value) || 21.0;
        let neto = 0.0;
        let ivaMonto = 0.0;

        if (alicuota > 0) {
            neto = Math.round((total / (1 + (alicuota / 100.0))) * 100) / 100;
            ivaMonto = Math.max(0, Math.round((total - neto) * 100) / 100);
        } else {
            neto = total;
            ivaMonto = 0.0;
        }

        if (txtSubtotal) txtSubtotal.innerText = formatearDinero(subtotal);
        if (txtItemsCount) txtItemsCount.innerText = `(${carrito.length} ítems)`;
        if (txtDescuentoMonto) txtDescuentoMonto.innerText = (montoDesc > 0 ? '- ' : '') + formatearDinero(montoDesc);
        if (txtNeto) txtNeto.innerText = formatearDinero(neto);
        if (txtIvaLabel) txtIvaLabel.innerText = `IVA (${alicuota}%):`;
        if (txtIvaMonto) txtIvaMonto.innerText = formatearDinero(ivaMonto);
        if (txtTotal) txtTotal.innerText = formatearDinero(total);
    }

    // 5. Agregar Producto al Carrito desde Búsqueda
    function agregarProductoAlCarrito(prod) {
        const existeIdx = carrito.findIndex(i => !i.es_manual && i.articulo_id === prod.id);

        if (existeIdx >= 0) {
            modificarCantidad(existeIdx, 1);
        } else {
            if (prod.controla_stock && (prod.stock_disponible === null || prod.stock_disponible <= 0)) {
                mostrarToastAlerta(`El artículo '${prod.descripcion}' controla stock pero no tiene existencias disponibles en Pañol.`);
                return;
            }

            carrito.push({
                articulo_id: prod.id,
                codigo: prod.codigo,
                descripcion: prod.descripcion,
                categoria: prod.categoria,
                controla_stock: !!prod.controla_stock,
                stock_disponible: prod.stock_disponible,
                cantidad: 1,
                precio: prod.precio,
                subtotal: prod.precio,
                es_manual: false,
                unidad: prod.unidad || 'u'
            });
            renderizarCarrito();
        }

        if (inputSearch) {
            inputSearch.value = '';
            inputSearch.focus();
        }
        if (dropdownResults) dropdownResults.style.display = 'none';
    }

    // 6. Buscador Instantáneo de Productos con Debouncing
    if (inputSearch && dropdownResults) {
        let timer = null;

        inputSearch.addEventListener('input', function () {
            clearTimeout(timer);
            const q = inputSearch.value.trim();

            if (q.length < 1) {
                dropdownResults.style.display = 'none';
                dropdownResults.innerHTML = '';
                return;
            }

            timer = setTimeout(function () {
                const url = (window.VENTAS_API_PRODUCTOS_URL || '/ventas/api/productos') + '?q=' + encodeURIComponent(q);
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.ok || !data.resultados || data.resultados.length === 0) {
                            dropdownResults.innerHTML = '<div style="padding:12px 16px; color:#94a3b8; font-size:13px;">No se encontraron artículos que coincidan.</div>';
                            dropdownResults.style.display = 'block';
                            return;
                        }

                        let html = '';
                        data.resultados.forEach(prod => {
                            let badgeDisp = '';
                            if (!prod.controla_stock) {
                                badgeDisp = `<span style="font-size:11px; font-weight:700; color:#475569; background:#f1f5f9; padding:2px 7px; border-radius:4px; border:1px solid #e2e8f0;">Servicio / Ilimitado</span>`;
                            } else if (prod.stock_disponible > 0) {
                                badgeDisp = `<span style="font-size:11.5px; font-weight:700; color:#059669; background:rgba(16,185,129,0.12); padding:2px 8px; border-radius:4px; border:1px solid #a7f3d0;">${formatearCantidad(prod.stock_disponible)} disp.</span>`;
                            } else {
                                badgeDisp = `<span style="font-size:11.5px; font-weight:700; color:#dc2626; background:rgba(239,68,68,0.12); padding:2px 8px; border-radius:4px; border:1px solid #fecaca;">Sin stock (0)</span>`;
                            }

                            html += `
                                <div class="tpv-dropdown-item" data-json="${escapeHtml(JSON.stringify(prod))}">
                                    <div style="display:flex; flex-direction:column; gap:2px;">
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <span class="mono" style="font-weight:800; color:var(--brand-primary,#d97706); font-size:13px;">${escapeHtml(prod.codigo)}</span>
                                            <span style="font-weight:700; color:#0f172a; font-size:13.5px;">${escapeHtml(prod.descripcion)}</span>
                                        </div>
                                        <div style="font-size:11.5px; color:#64748b;">${escapeHtml(prod.categoria)}</div>
                                    </div>
                                    <div style="text-align:right; display:flex; flex-direction:column; align-items:flex-end; gap:3px;">
                                        <span class="mono" style="font-weight:800; font-size:14px; color:#0f172a;">${formatearDinero(prod.precio)}</span>
                                        ${badgeDisp}
                                    </div>
                                </div>
                            `;
                        });

                        dropdownResults.innerHTML = html;
                        dropdownResults.style.display = 'block';

                        dropdownResults.querySelectorAll('.tpv-dropdown-item').forEach(el => {
                            el.addEventListener('click', function () {
                                const prodData = JSON.parse(this.getAttribute('data-json'));
                                agregarProductoAlCarrito(prodData);
                            });
                        });
                    })
                    .catch(() => {
                        dropdownResults.style.display = 'none';
                    });
            }, 200);
        });

        // Soporte de Enter para lector de código de barras
        inputSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const primerItem = dropdownResults.querySelector('.tpv-dropdown-item');
                if (primerItem) {
                    primerItem.click();
                }
            }
        });

        // Cerrar dropdown si se hace click fuera
        document.addEventListener('click', function (e) {
            if (!inputSearch.contains(e.target) && !dropdownResults.contains(e.target)) {
                dropdownResults.style.display = 'none';
            }
        });
    }

    // 7. Vaciar Lista
    if (btnVaciar) {
        btnVaciar.addEventListener('click', function () {
            if (carrito.length > 0 && confirm('¿Desea vaciar todos los artículos del carrito?')) {
                carrito = [];
                regenerarCartToken();
                renderizarCarrito();
            }
        });
    }

    // 8. Descuento
    if (inputDescuentoValor) {
        if (typeof window.VENTAS_DESCUENTO_EFECTIVO_DEFAULT !== 'undefined') {
            const defDesc = parseFloat(window.VENTAS_DESCUENTO_EFECTIVO_DEFAULT) || 0.0;
            if (defDesc > 0 && parseFloat(inputDescuentoValor.value || '0') === 0) {
                inputDescuentoValor.value = defDesc;
            }
        }
        inputDescuentoValor.addEventListener('input', actualizarTotales);
    }

    // 9. Selector Forma de Pago
    document.querySelectorAll('.tpv-payment-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tpv-payment-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            formaPagoSeleccionada = this.getAttribute('data-forma') || 'efectivo';
            actualizarTotales();
        });
    });

    // 10. Selector Estado de Pago
    document.querySelectorAll('.tpv-status-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tpv-status-btn').forEach(b => {
                b.classList.remove('active-pagado', 'active-pendiente');
            });
            const st = this.getAttribute('data-estado');
            estadoPagoSeleccionado = st;
            if (st === 'pagado') {
                this.classList.add('active-pagado');
            } else {
                this.classList.add('active-pendiente');
            }
        });
    });

    // 11. Modal Agregar Producto Manualmente
    window.abrirModalProductoManual = function () {
        const modal = document.getElementById('modalItemManual');
        if (modal) {
            document.getElementById('manual_desc').value = '';
            document.getElementById('manual_precio').value = '';
            document.getElementById('manual_cant').value = '1';
            modal.style.display = 'flex';
            document.getElementById('manual_desc').focus();
        }
    };

    window.cerrarModalProductoManual = function () {
        const modal = document.getElementById('modalItemManual');
        if (modal) modal.style.display = 'none';
    };

    window.guardarItemManual = function () {
        const desc = document.getElementById('manual_desc').value.trim();
        const precio = parseFloat(document.getElementById('manual_precio').value) || 0;
        const cant = parseFloat(document.getElementById('manual_cant').value) || 1;

        if (desc === '') {
            alert('Ingrese una descripción para el ítem.');
            return;
        }
        if (precio <= 0) {
            alert('Ingrese un precio mayor a 0.');
            return;
        }

        carrito.push({
            articulo_id: null,
            codigo: 'MANUAL',
            descripcion: desc,
            categoria: 'Varios',
            stock_disponible: 9999,
            cantidad: cant,
            precio: precio,
            subtotal: Math.round(cant * precio * 100) / 100,
            es_manual: true,
            unidad: 'u'
        });

        renderizarCarrito();
        cerrarModalProductoManual();
    };

    // 12. Modal Selección y Autocomplete de Clientes
    const inputClienteSearch = document.getElementById('tpv_cliente_search');
    const clienteDropdown = document.getElementById('tpv_cliente_dropdown');

    function buscarClientesApi(termino) {
        if (!clienteDropdown) return;
        const q = (termino || '').trim();
        const url = (window.VENTAS_API_CLIENTES_URL || '/ventas/api/clientes') + '?q=' + encodeURIComponent(q === 'Consumidor final' ? '' : q);

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(data => {
                let html = `
                    <div class="tpv-dropdown-item" data-id="" data-nombre="Consumidor final" data-cuit="" data-condicion="Consumidor Final">
                        <div>
                            <div style="font-weight:700; color:#0f172a; font-size:13px;">Consumidor final</div>
                            <div style="font-size:11.5px; color:#64748b;">Venta general a mostrador &bull; Sin CUIT</div>
                        </div>
                        <span style="font-size:11px; font-weight:700; color:#475569; background:#f1f5f9; padding:2px 8px; border-radius:4px; border:1px solid #e2e8f0;">Por defecto</span>
                    </div>
                `;

                if (data.ok && Array.isArray(data.resultados)) {
                    data.resultados.forEach(c => {
                        const cuitTxt = c.cuit ? escapeHtml(c.cuit) : 'Sin CUIT';
                        const telTxt = c.telefono ? (' &bull; ' + escapeHtml(c.telefono)) : '';
                        html += `
                            <div class="tpv-dropdown-item" data-id="${c.id}" data-nombre="${escapeHtml(c.nombre)}" data-cuit="${escapeHtml(c.cuit || '')}" data-condicion="${c.cuit ? 'Responsable Inscripto' : 'Consumidor Final'}">
                                <div>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">${escapeHtml(c.nombre)}</div>
                                    <div style="font-size:11.5px; color:#64748b;">CUIT: <span class="mono">${cuitTxt}</span>${telTxt}</div>
                                </div>
                                <span style="font-size:11px; font-weight:700; color:var(--brand-primary,#d97706); background:rgba(217,119,6,0.1); padding:2px 8px; border-radius:4px;">Registrado</span>
                            </div>
                        `;
                    });
                }

                clienteDropdown.innerHTML = html;
                clienteDropdown.style.display = 'block';

                clienteDropdown.querySelectorAll('.tpv-dropdown-item').forEach(el => {
                    el.addEventListener('click', function () {
                        const cid = this.getAttribute('data-id') || null;
                        const cnom = this.getAttribute('data-nombre') || 'Consumidor final';
                        const ccuit = this.getAttribute('data-cuit') || null;
                        const ccond = this.getAttribute('data-condicion') || 'Consumidor Final';

                        seleccionarCliente({ id: cid, nombre: cnom, cuit: ccuit, condicionIva: ccond });
                        clienteDropdown.style.display = 'none';
                    });
                });
            })
            .catch(() => {
                if (clienteDropdown) clienteDropdown.style.display = 'none';
            });
    }

    function seleccionarCliente(cliente) {
        clienteSeleccionado = {
            id: cliente.id || null,
            nombre: cliente.nombre || 'Consumidor final',
            cuit: cliente.cuit || null,
        };

        if (inputClienteSearch) {
            inputClienteSearch.value = clienteSeleccionado.nombre;
        }

        if (clienteSeleccionado.id) {
            if (badgeClienteInfo) badgeClienteInfo.style.display = 'flex';
            if (badgeNombre) badgeNombre.innerText = clienteSeleccionado.nombre;
            if (badgeCuit) badgeCuit.innerText = clienteSeleccionado.cuit ? ('CUIT: ' + clienteSeleccionado.cuit) : 'Sin CUIT registrado';
            if (selectCondicionIva && cliente.condicionIva) {
                selectCondicionIva.value = cliente.condicionIva;
            }
            if (badgeCondicion) badgeCondicion.innerText = selectCondicionIva ? selectCondicionIva.value : 'Consumidor Final';
        } else {
            if (badgeClienteInfo) badgeClienteInfo.style.display = 'none';
            if (selectCondicionIva) selectCondicionIva.value = 'Consumidor Final';
        }

        actualizarTotales();
    }

    if (inputClienteSearch && clienteDropdown) {
        let timerCli = null;

        inputClienteSearch.addEventListener('focus', function () {
            buscarClientesApi(inputClienteSearch.value);
        });

        inputClienteSearch.addEventListener('input', function () {
            clearTimeout(timerCli);
            timerCli = setTimeout(() => {
                buscarClientesApi(inputClienteSearch.value);
            }, 180);
        });

        document.addEventListener('click', function (e) {
            if (!inputClienteSearch.contains(e.target) && !clienteDropdown.contains(e.target)) {
                clienteDropdown.style.display = 'none';
            }
        });
    }

    if (selectCondicionIva) {
        selectCondicionIva.addEventListener('change', function () {
            if (badgeCondicion) badgeCondicion.innerText = this.value;
            if (this.value === 'Exento') {
                if (selectAlicuotaIva) selectAlicuotaIva.value = '0';
            } else if (selectAlicuotaIva && selectAlicuotaIva.value === '0') {
                selectAlicuotaIva.value = '21';
            }
            actualizarTotales();
        });
    }

    if (selectAlicuotaIva) {
        selectAlicuotaIva.addEventListener('change', actualizarTotales);
    }

    window.limpiarCliente = function () {
        seleccionarCliente({ id: null, nombre: 'Consumidor final', cuit: null, condicionIva: 'Consumidor Final' });
    };

    // 13. Confirmación de Venta al Servidor
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', function () {
            if (carrito.length === 0) {
                mostrarToastAlerta('El carrito está vacío.');
                return;
            }

            btnConfirmar.disabled = true;
            btnConfirmar.innerText = 'Procesando venta...';

            const csrfToken = window.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const payload = {
                idempotency_key: cartToken,
                _csrf_token: csrfToken,
                cliente_id: clienteSeleccionado.id,
                cliente_nombre: clienteSeleccionado.nombre,
                cliente_cuit: clienteSeleccionado.cuit || null,
                cliente_condicion_iva: selectCondicionIva?.value || 'Consumidor Final',
                iva_porcentaje: parseFloat(selectAlicuotaIva?.value) || 21.0,
                forma_pago: formaPagoSeleccionada,
                estado_pago: estadoPagoSeleccionado,
                descuento_tipo: descuentoTipo,
                descuento_valor: ((selectCondicionIva?.value || 'Consumidor Final') === 'Consumidor Final' && formaPagoSeleccionada === 'efectivo') ? descuentoValor : 0.0,
                items: carrito.map(it => ({
                    articulo_id: it.articulo_id,
                    codigo: it.codigo,
                    descripcion: it.descripcion,
                    cantidad: it.cantidad,
                    precio_unitario: it.precio,
                    es_manual: it.es_manual,
                    unidad: it.unidad
                }))
            };

            const url = window.VENTAS_CONFIRMAR_URL || '/ventas/confirmar';

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok && data.venta) {
                    regenerarCartToken();
                    window.location.href = (window.VENTAS_BASE_URL || '/ventas') + '/' + encodeURIComponent(data.venta.id);
                } else {
                    btnConfirmar.disabled = false;
                    btnConfirmar.innerHTML = `
                        <svg style="width:20px; height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Confirmar venta</span>
                    `;
                    mostrarToastAlerta(data.error || 'Ocurrió un error al procesar la venta.');
                }
            })
            .catch(err => {
                btnConfirmar.disabled = false;
                btnConfirmar.innerHTML = `
                    <svg style="width:20px; height:20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Confirmar venta</span>
                `;
                mostrarToastAlerta('Error de conexión al procesar la venta.');
            });
        });
    }

    // Alerta / Toast
    function mostrarToastAlerta(msj) {
        alert(msj);
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
