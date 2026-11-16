/**
 * MuranoV2 - Cotizador de Mostrador
 * cotizador-ui.js
 *
 * Controlador interactivo de la interfaz de mostrador (Sectores A, B y C).
 */

(function () {
    'use strict';

    const data = window.COTIZADOR_DATA || {};
    const mapaTarifas = data.mapaTarifas || {};
    const cotEditando = data.cotizacionEditando || null;
    const esAdmin = Boolean(data.esAdmin);

    let previewDebounceTimer = null;
    let currentPreviewRequestId = 0;

    // Estado en memoria de la cotización actual
    const state = {
        familiaActiva: 'ventana',
        items: [],
        descuentoPorc: 0,
        ivaCondicion: 'Consumidor final',
        alicuotaIva: 0.21,
        cliente: {
            id: null,
            nombre: 'Consumidor Final',
            telefono: '',
            email: '',
            cuit_dni: '',
            direccion: ''
        },
        cotizacionId: null,
        cotizacionNumero: null,
        isDirty: false,
        validezDias: 7,
        observaciones: ''
    };

    // Referencias al DOM
    const dom = {
        familyBtns: document.querySelectorAll('.family-btn'),
        sectorBTitle: document.getElementById('sectorBTitle'),
        panels: {
            ventana: document.getElementById('panel-ventana'),
            vidrio: document.getElementById('panel-vidrio'),
            espejo: document.getElementById('panel-espejo'),
            mosquitero: document.getElementById('panel-mosquitero'),
            mampara: document.getElementById('panel-mampara'),
            servicio: document.getElementById('panel-servicio')
        },
        btnAgregarItem: document.getElementById('btnAgregarItem'),
        preview: {
            box: document.getElementById('calcPreviewBox'),
            lblDim: document.getElementById('lblDim'),
            chipDim: document.getElementById('chipDim'),
            lblSuperficie: document.getElementById('lblSuperficie'),
            chipSuperficie: document.getElementById('chipSuperficie'),
            lblPerimetro: document.getElementById('lblPerimetro'),
            chipPerimetro: document.getElementById('chipPerimetro'),
            lblKg: document.getElementById('lblKg'),
            chipKg: document.getElementById('chipKg'),
            breakdown: document.getElementById('pricingBreakdown'),
            lblSubAlum: document.getElementById('lblSubAlum'),
            lblSubVidrio: document.getElementById('lblSubVidrio'),
            lblPrecioUnitario: document.getElementById('lblPrecioUnitario'),
            lblSubtotalItem: document.getElementById('lblSubtotalItem'),
            error: document.getElementById('previewError')
        },
        summary: {
            badgeCount: document.getElementById('badgeItemCount'),
            tbody: document.getElementById('tbodyItemsCotizacion'),
            emptyNotice: document.getElementById('emptyItemsNotice'),
            selectCondicion: document.getElementById('resumenCondicionIva'),
            containerAlicuota: document.getElementById('containerAlicuotaIva'),
            selectAlicuota: document.getElementById('resumenAlicuotaIva'),
            lblSubtotal: document.getElementById('lblResumenSubtotal'),
            inputDescuento: document.getElementById('inputDescuentoPorc'),
            lblDescuento: document.getElementById('lblResumenDescuento'),
            rowBaseImponible: document.getElementById('rowResumenBaseImponible'),
            lblBaseImponible: document.getElementById('lblResumenBaseImponible'),
            rowIva: document.getElementById('rowResumenIva'),
            lblAlicuotaPorc: document.getElementById('lblResumenAlicuotaPorc'),
            lblIva: document.getElementById('lblResumenIva'),
            lblTotal: document.getElementById('lblResumenTotal'),
            inputObs: document.getElementById('inputObservaciones'),
            inputValidez: document.getElementById('inputValidezDias'),
            btnBorrador: document.getElementById('btnGuardarBorrador'),
            btnFinal: document.getElementById('btnGuardarFinal'),
            btnWhatsApp: document.getElementById('btnEnviarWhatsAppMostrador'),
            btnReiniciar: document.getElementById('btnReiniciar')
        },
        modalWa: {
            modal: document.getElementById('modalWhatsApp'),
            btnCerrar: document.getElementById('btnCerrarModalWa'),
            btnCancelar: document.getElementById('btnCancelarModalWa'),
            btnConfirmar: document.getElementById('btnConfirmarEnviarWa'),
            btnCopiar: document.getElementById('btnCopiarTextoWa'),
            lblPdfNombre: document.getElementById('wa_pdf_nombre'),
            btnDescargarPdf: document.getElementById('btnDescargarPdfModal'),
            inputTel: document.getElementById('wa_telefono'),
            inputMsg: document.getElementById('wa_mensaje'),
            chkDescargar: document.getElementById('wa_descargar_pdf_auto'),
            chkMarcar: document.getElementById('wa_marcar_enviada')
        },
        cliente: {
            inputBuscar: document.getElementById('inputBuscarCliente'),
            dropdown: document.getElementById('clientesDropdown'),
            id: document.getElementById('cli_id'),
            nombre: document.getElementById('cli_nombre'),
            telefono: document.getElementById('cli_telefono'),
            email: document.getElementById('cli_email'),
            cuit_dni: document.getElementById('cli_cuit_dni'),
            direccion: document.getElementById('cli_direccion'),
            badgeRegistrado: document.getElementById('clienteRegistradoBadge'),
            badgeNombre: document.getElementById('badgeClienteRegistradoNombre'),
            btnDesvincular: document.getElementById('btnDesvincularCliente')
        }
    };

    // Objeto temporal para el cálculo actual del Sector B
    let calculoActual = null;

    /**
     * Inicialización
     */
    function init() {
        bindFamilyTabs();
        bindSectorBInputs();
        bindSummaryEvents();
        bindClientSearch();
        bindWhatsAppEvents();

        // Cargar ítems previos si estamos en modo edición
        if (cotEditando) {
            cargarEdicion(cotEditando);
        } else {
            actualizarPreview();
            renderResumen();
        }
    }

    /**
     * Carga cotización en modo edición
     */
    function cargarEdicion(cot) {
        state.cotizacionId = cot.id || null;
        state.cotizacionNumero = cot.numero || null;
        state.isDirty = false;
        state.descuentoPorc = parseFloat(cot.descuento_porcentaje) || 0;
        state.ivaCondicion = cot.iva_condicion || 'Consumidor final';
        state.alicuotaIva = cot.alicuota_iva !== undefined && cot.alicuota_iva !== null ? parseFloat(cot.alicuota_iva) : 0.21;

        if (dom.summary.inputDescuento) dom.summary.inputDescuento.value = state.descuentoPorc;
        if (dom.summary.selectCondicion) dom.summary.selectCondicion.value = state.ivaCondicion;
        if (dom.summary.selectAlicuota) dom.summary.selectAlicuota.value = state.alicuotaIva.toString();
        if (dom.summary.containerAlicuota) {
            dom.summary.containerAlicuota.style.display = (state.ivaCondicion === '+ IVA') ? 'block' : 'none';
        }
        if (dom.summary.inputObs) dom.summary.inputObs.value = cot.observaciones || '';
        if (dom.summary.inputValidez) dom.summary.inputValidez.value = cot.validez_dias || 7;

        if (dom.cliente.id) dom.cliente.id.value = cot.cliente_id || '';
        if (dom.cliente.nombre) dom.cliente.nombre.value = cot.cliente_nombre || '';
        if (dom.cliente.telefono) dom.cliente.telefono.value = cot.cliente_telefono || '';
        if (dom.cliente.email) dom.cliente.email.value = cot.cliente_email || '';
        if (dom.cliente.cuit_dni) dom.cliente.cuit_dni.value = cot.cliente_cuit_dni || '';
        if (dom.cliente.direccion) dom.cliente.direccion.value = cot.cliente_direccion || '';
        if (cot.cliente_id && dom.cliente.badgeRegistrado) {
            dom.cliente.badgeRegistrado.style.display = 'flex';
            if (dom.cliente.badgeNombre) {
                dom.cliente.badgeNombre.textContent = 'Cliente registrado: ' + (cot.cliente_nombre || '');
            }
        }

        if (Array.isArray(cot.items)) {
            state.items = cot.items.map(it => {
                let params = {};
                if (typeof it.parametros_calculo_json === 'string') {
                    try { params = JSON.parse(it.parametros_calculo_json); } catch (e) { }
                }
                return {
                    tipo_producto: it.tipo_producto,
                    descripcion: it.descripcion,
                    cantidad: parseInt(it.cantidad, 10) || 1,
                    ancho_mm: parseInt(it.ancho_mm, 10) || 0,
                    alto_mm: parseInt(it.alto_mm, 10) || 0,
                    ancho_m: parseFloat(it.ancho_m) || 0,
                    alto_m: parseFloat(it.alto_m) || 0,
                    precio_unitario: parseFloat(it.precio_unitario) || 0,
                    subtotal: parseFloat(it.subtotal) || 0,
                    desglose: params
                };
            });
        }

        renderResumen();
        actualizarPreview();
    }

    /**
     * Eventos de cambio de familia (Sector A)
     */
    function bindFamilyTabs() {
        dom.familyBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                dom.familyBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const fam = this.getAttribute('data-family');
                state.familiaActiva = fam;

                // Ocultar todos los paneles y mostrar el activo
                Object.keys(dom.panels).forEach(k => {
                    if (dom.panels[k]) {
                        dom.panels[k].style.display = (k === fam) ? 'block' : 'none';
                    }
                });

                // Título del Sector B
                const titulos = {
                    ventana: 'Configuración de Ventana',
                    vidrio: 'Configuración de Vidrio',
                    espejo: 'Configuración de Espejo',
                    mosquitero: 'Configuración de Mosquitero',
                    mampara: 'Configuración de Mampara',
                    servicio: 'Configuración de Servicios'
                };
                if (dom.sectorBTitle) dom.sectorBTitle.textContent = titulos[fam] || 'Configuración del Producto';

                // Recalcular preview reactivamente
                actualizarPreview();
            });
        });
    }

    /**
     * Escucha cambios en inputs del Sector B para recálculo en tiempo real
     */
    function bindSectorBInputs() {
        const ids = [
            'v_linea', 'v_tipologia', 'v_vidrio', 'v_ancho', 'v_alto', 'v_cantidad',
            'vd_tipo', 'vd_ancho', 'vd_alto', 'vd_cantidad',
            'esp_espesor', 'esp_pulido', 'esp_biselado', 'esp_marco', 'esp_ancho', 'esp_alto', 'esp_cantidad',
            'mosq_perfil', 'mosq_tela', 'mosq_linea', 'mosq_ancho', 'mosq_alto', 'mosq_cantidad',
            'mam_modelo', 'mam_cantidad',
            'serv_tipo', 'serv_precio', 'serv_cantidad'
        ];

        ids.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', () => {
                    actualizarHintsMetros();
                    actualizarPreview();
                });
                el.addEventListener('change', () => {
                    actualizarHintsMetros();
                    actualizarPreview();
                });
            }
        });

        // Autocompletar precio de servicio al cambiar select
        const servTipo = document.getElementById('serv_tipo');
        if (servTipo) {
            servTipo.addEventListener('change', function () {
                const cod = this.value;
                const t = CotizadorCalc.buscarTarifa(mapaTarifas, 'servicio', cod);
                const precioInput = document.getElementById('serv_precio');
                if (t && precioInput) {
                    precioInput.value = parseFloat(t.precio_unitario) || 0;
                    actualizarPreview();
                }
            });
            // Precargar el primero
            const t0 = CotizadorCalc.buscarTarifa(mapaTarifas, 'servicio', servTipo.value);
            const p0 = document.getElementById('serv_precio');
            if (t0 && p0 && !p0.value) {
                p0.value = parseFloat(t0.precio_unitario) || 0;
            }
        }

        // Preview interactivo de tipología de mamparas
        const mamModelo = document.getElementById('mam_modelo');
        if (mamModelo) {
            const actualizarMamImg = () => {
                const opt = mamModelo.options[mamModelo.selectedIndex];
                const img = opt ? opt.getAttribute('data-img') : '';
                const prevBox = document.getElementById('mam_preview_tipologia');
                const prevImg = document.getElementById('mam_img_preview');
                if (prevBox && prevImg) {
                    if (img && img.trim() !== '') {
                        prevImg.src = img;
                        prevBox.style.display = 'block';
                    } else {
                        prevBox.style.display = 'none';
                    }
                }
            };
            mamModelo.addEventListener('change', actualizarMamImg);
            actualizarMamImg();
        }

        // Botón Agregar Ítem
        if (dom.btnAgregarItem) {
            dom.btnAgregarItem.addEventListener('click', agregarItemActual);
        }
    }

    /**
     * Actualiza leyendas de milímetros convertidos a metros
     */
    function actualizarHintsMetros() {
        const updateHint = (mmId, mId) => {
            const mmEl = document.getElementById(mmId);
            const mEl = document.getElementById(mId);
            if (mmEl && mEl) {
                const mm = parseInt(mmEl.value, 10) || 0;
                mEl.textContent = (mm / 1000).toFixed(2);
            }
        };

        updateHint('v_ancho', 'v_ancho_m');
        updateHint('v_alto', 'v_alto_m');
        updateHint('vd_ancho', 'vd_ancho_m');
        updateHint('vd_alto', 'vd_alto_m');
        updateHint('esp_ancho', 'esp_ancho_m');
        updateHint('esp_alto', 'esp_alto_m');
        updateHint('mosq_ancho', 'mosq_ancho_m');
        updateHint('mosq_alto', 'mosq_alto_m');
    }

    /**
     * Construye el objeto payload del ítem actual según los inputs del Sector B
     */
    function recolectarItemInputs() {
        const fam = state.familiaActiva;
        const item = { tipo_producto: fam };

        switch (fam) {
            case 'ventana':
                item.linea = (document.getElementById('v_linea')?.value || '').trim();
                item.linea_codigo = item.linea;
                item.tipologia = (document.getElementById('v_tipologia')?.value || '').trim();
                item.tipologia_codigo = item.tipologia;
                item.vidrio = (document.getElementById('v_vidrio')?.value || '').trim();
                item.vidrio_codigo = item.vidrio;
                item.ancho_mm = parseInt(document.getElementById('v_ancho')?.value, 10) || 0;
                item.alto_mm = parseInt(document.getElementById('v_alto')?.value, 10) || 0;
                item.cantidad = parseInt(document.getElementById('v_cantidad')?.value, 10) || 1;
                break;

            case 'vidrio':
                item.vidrio_tipo = (document.getElementById('vd_tipo')?.value || '').trim();
                item.vidrio_codigo = item.vidrio_tipo;
                item.vidrio = item.vidrio_tipo;
                item.ancho_mm = parseInt(document.getElementById('vd_ancho')?.value, 10) || 0;
                item.alto_mm = parseInt(document.getElementById('vd_alto')?.value, 10) || 0;
                item.cantidad = parseInt(document.getElementById('vd_cantidad')?.value, 10) || 1;
                break;

            case 'espejo':
                item.espesor = (document.getElementById('esp_espesor')?.value || '').trim();
                item.espejo_codigo = item.espesor;
                item.espejo = item.espesor;
                item.ancho_mm = parseInt(document.getElementById('esp_ancho')?.value, 10) || 0;
                item.alto_mm = parseInt(document.getElementById('esp_alto')?.value, 10) || 0;
                item.pulido_perimetral = Boolean(document.getElementById('esp_pulido')?.checked);
                item.biselado = Boolean(document.getElementById('esp_biselado')?.checked);
                item.marco_perimetral = Boolean(document.getElementById('esp_marco')?.checked);
                item.cantidad = parseInt(document.getElementById('esp_cantidad')?.value, 10) || 1;
                break;

            case 'mosquitero':
                item.perfil_codigo = (document.getElementById('mosq_perfil')?.value || document.getElementById('mosq_linea')?.value || 'perfil_mosquitero').trim();
                item.tela_codigo = (document.getElementById('mosq_tela')?.value || 'tela_mosquitera').trim();
                item.ancho_mm = parseInt(document.getElementById('mosq_ancho')?.value, 10) || 0;
                item.alto_mm = parseInt(document.getElementById('mosq_alto')?.value, 10) || 0;
                item.cantidad = parseInt(document.getElementById('mosq_cantidad')?.value, 10) || 1;
                break;

            case 'mampara':
                item.mampara_codigo = (document.getElementById('mam_modelo')?.value || 'mampara_rebatible').trim();
                item.cantidad = parseInt(document.getElementById('mam_cantidad')?.value, 10) || 1;
                break;

            case 'servicio':
                item.servicio_codigo = (document.getElementById('serv_tipo')?.value || 'flete').trim();
                item.precio_unitario = parseFloat(document.getElementById('serv_precio')?.value) || 0;
                item.cantidad = parseInt(document.getElementById('serv_cantidad')?.value, 10) || 1;
                break;
        }

        return item;
    }

    /**
     * Renderiza el resultado visual del preview del Sector B
     */
    function renderizarPreview(calc) {
        if (!calc) return;
        dom.preview.error.style.display = 'none';
        dom.btnAgregarItem.disabled = false;

        // Dimensiones
        if (calc.ancho_m > 0 && calc.alto_m > 0) {
            dom.preview.chipDim.style.display = 'inline-flex';
            dom.preview.lblDim.textContent = `${Number(calc.ancho_m).toFixed(2)} × ${Number(calc.alto_m).toFixed(2)} m`;
        } else {
            dom.preview.chipDim.style.display = 'none';
        }

        // Superficie
        const sup = calc.desglose?.superficie_m2 || calc.desglose?.superficie_vidrio || calc.desglose?.superficie;
        if (sup) {
            dom.preview.chipSuperficie.style.display = 'inline-flex';
            dom.preview.lblSuperficie.textContent = `${Number(sup).toFixed(2)} m²`;
        } else {
            dom.preview.chipSuperficie.style.display = 'none';
        }

        // Perímetro
        const per = calc.desglose?.perimetro_m || calc.desglose?.perimetro_ml;
        if (per) {
            dom.preview.chipPerimetro.style.display = 'inline-flex';
            dom.preview.lblPerimetro.textContent = `${Number(per).toFixed(2)} m`;
        } else {
            dom.preview.chipPerimetro.style.display = 'none';
        }

        // Kg aluminio (visible exclusivamente para Admin)
        if (esAdmin && calc.desglose?.kg_estimados && dom.preview.chipKg) {
            dom.preview.chipKg.style.display = 'inline-flex';
            dom.preview.lblKg.textContent = `${Number(calc.desglose.kg_estimados).toFixed(2)} kg`;
        } else if (dom.preview.chipKg) {
            dom.preview.chipKg.style.display = 'none';
        }

        // Desglose de costos de aluminio y vidrio (visible exclusivamente para Admin)
        if (esAdmin && state.familiaActiva === 'ventana' && dom.preview.breakdown && calc.desglose?.precio_aluminio !== undefined) {
            dom.preview.breakdown.style.display = 'flex';
            dom.preview.lblSubAlum.textContent = CotizadorCalc.formatMoney(calc.desglose.precio_aluminio);
            dom.preview.lblSubVidrio.textContent = CotizadorCalc.formatMoney(calc.desglose.precio_vidrio);
        } else if (dom.preview.breakdown) {
            dom.preview.breakdown.style.display = 'none';
        }

        // Desglose comercial dinámico de Espejo
        const boxEsp = document.getElementById('espejoBreakdown');
        if (boxEsp) {
            if (state.familiaActiva === 'espejo' && calc.desglose) {
                boxEsp.style.display = 'block';

                const sup = Number(calc.desglose.superficie_m2 || calc.desglose.superficie || 0);
                const pBase = Number(calc.desglose.precio_base || 0);
                const pM2 = Number(calc.desglose.precio_m2 || (sup > 0 ? (pBase / sup) : 0));

                const perim = Number(calc.desglose.perimetro_m || calc.desglose.perimetro_ml || 0);

                const fmtMonto = (num) => '$ ' + Number(num).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                const fmtDim = (num) => Number(num).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                // 1. Espejo base
                const rowBase = document.getElementById('rowEspBase');
                const lblBaseFormula = document.getElementById('lblEspBaseFormula');
                const lblBaseTotal = document.getElementById('lblEspBaseTotal');
                if (rowBase && lblBaseFormula && lblBaseTotal) {
                    lblBaseFormula.textContent = `${fmtDim(sup)} m² × ${fmtMonto(pM2)}`;
                    lblBaseTotal.textContent = fmtMonto(pBase);
                }

                // 2. Pulido perimetral
                const rowPulido = document.getElementById('rowEspPulido');
                const lblPulidoFormula = document.getElementById('lblEspPulidoFormula');
                const lblPulidoTotal = document.getElementById('lblEspPulidoTotal');
                if (rowPulido && lblPulidoFormula && lblPulidoTotal) {
                    if (calc.desglose.pulido && calc.desglose.precio_pulido > 0) {
                        rowPulido.style.display = 'flex';
                        const tPul = Number(calc.desglose.tarifa_pulido_ml || (perim > 0 ? (calc.desglose.precio_pulido / perim) : 0));
                        lblPulidoFormula.textContent = `${fmtDim(perim)} ml × ${fmtMonto(tPul)}`;
                        lblPulidoTotal.textContent = fmtMonto(calc.desglose.precio_pulido);
                    } else {
                        rowPulido.style.display = 'none';
                    }
                }

                // 3. Biselado
                const rowBiselado = document.getElementById('rowEspBiselado');
                const lblBiseladoFormula = document.getElementById('lblEspBiseladoFormula');
                const lblBiseladoTotal = document.getElementById('lblEspBiseladoTotal');
                if (rowBiselado && lblBiseladoFormula && lblBiseladoTotal) {
                    if (calc.desglose.biselado && calc.desglose.precio_biselado > 0) {
                        rowBiselado.style.display = 'flex';
                        const tBis = Number(calc.desglose.tarifa_bisel_ml || (perim > 0 ? (calc.desglose.precio_biselado / perim) : 0));
                        lblBiseladoFormula.textContent = `${fmtDim(perim)} ml × ${fmtMonto(tBis)}`;
                        lblBiseladoTotal.textContent = fmtMonto(calc.desglose.precio_biselado);
                    } else {
                        rowBiselado.style.display = 'none';
                    }
                }

                // 4. Marco perimetral
                const rowMarco = document.getElementById('rowEspMarco');
                const lblMarcoFormula = document.getElementById('lblEspMarcoFormula');
                const lblMarcoTotal = document.getElementById('lblEspMarcoTotal');
                if (rowMarco && lblMarcoFormula && lblMarcoTotal) {
                    if (calc.desglose.marco && calc.desglose.precio_marco > 0) {
                        rowMarco.style.display = 'flex';
                        const tMarco = Number(calc.desglose.tarifa_marco_ml || (perim > 0 ? (calc.desglose.precio_marco / perim) : 0));
                        lblMarcoFormula.textContent = `${fmtDim(perim)} ml × ${fmtMonto(tMarco)}`;
                        lblMarcoTotal.textContent = fmtMonto(calc.desglose.precio_marco);
                    } else {
                        rowMarco.style.display = 'none';
                    }
                }
            } else {
                boxEsp.style.display = 'none';
            }
        }

        const lblSubTitle = document.getElementById('lblSubtotalTitle');
        if (lblSubTitle) {
            lblSubTitle.textContent = (calc.cantidad > 1) ? `Subtotal Ítem (${calc.cantidad} u):` : 'Subtotal Ítem:';
        }

        dom.preview.lblPrecioUnitario.textContent = CotizadorCalc.formatMoney(calc.precio_unitario);
        dom.preview.lblSubtotalItem.textContent = CotizadorCalc.formatMoney(calc.subtotal);
    }

    /**
     * Muestra error de validación o recálculo en el Sector B
     */
    function manejarErrorPreview(msg) {
        calculoActual = null;
        dom.preview.error.style.display = 'block';
        dom.preview.error.textContent = msg || 'Error en los datos ingresados.';
        dom.btnAgregarItem.disabled = true;

        if (dom.preview.chipDim) dom.preview.chipDim.style.display = 'none';
        if (dom.preview.chipSuperficie) dom.preview.chipSuperficie.style.display = 'none';
        if (dom.preview.chipPerimetro) dom.preview.chipPerimetro.style.display = 'none';
        if (dom.preview.chipKg) dom.preview.chipKg.style.display = 'none';
        if (dom.preview.breakdown) dom.preview.breakdown.style.display = 'none';
        const boxEsp = document.getElementById('espejoBreakdown');
        if (boxEsp) boxEsp.style.display = 'none';
        dom.preview.lblPrecioUnitario.textContent = '$0';
        dom.preview.lblSubtotalItem.textContent = '$0';
    }

    /**
     * Recalcula y renderiza el preview reactivo del Sector B
     */
    function actualizarPreview() {
        const itemInput = recolectarItemInputs();
        dom.preview.error.style.display = 'none';

        if (esAdmin) {
            try {
                calculoActual = CotizadorCalc.calcularItem(itemInput, mapaTarifas);
                renderizarPreview(calculoActual);
            } catch (err) {
                manejarErrorPreview(err.message);
            }
        } else {
            // Seguridad: En usuarios no-admin, el cálculo se delega determinísticamente al backend
            // sin exponer coeficientes, fórmulas ni precio base de aluminio al navegador.
            if (dom.preview.chipKg) dom.preview.chipKg.style.display = 'none';
            if (dom.preview.breakdown) dom.preview.breakdown.style.display = 'none';
        const boxEsp = document.getElementById('espejoBreakdown');
        if (boxEsp) boxEsp.style.display = 'none';

            if (previewDebounceTimer) {
                clearTimeout(previewDebounceTimer);
            }
            const reqId = ++currentPreviewRequestId;
            previewDebounceTimer = setTimeout(() => {
                fetch(data.urls.calcularApi, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': data.csrfToken || ''
                    },
                    body: JSON.stringify(itemInput)
                })
                .then(r => r.json())
                .then(res => {
                    if (reqId !== currentPreviewRequestId) return;
                    if (res.success && res.calculo) {
                        calculoActual = res.calculo;
                        renderizarPreview(calculoActual);
                    } else {
                        manejarErrorPreview(res.error || 'Error al calcular ítem');
                    }
                })
                .catch(err => {
                    if (reqId !== currentPreviewRequestId) return;
                    manejarErrorPreview('No se pudo conectar con el motor de cálculo.');
                });
            }, 100);
        }
    }

    /**
     * Agrega el ítem calculado actual a la lista de cotización
     */
    function agregarItemActual() {
        if (!calculoActual || calculoActual.precio_unitario <= 0) {
            alert('Por favor revise las medidas y tarifas del ítem antes de agregarlo.');
            return;
        }

        // Crear copia independiente para el array
        const nuevoItem = JSON.parse(JSON.stringify(calculoActual));
        state.items.push(nuevoItem);
        state.isDirty = true;

        renderResumen();

        // Feedback visual
        dom.btnAgregarItem.textContent = '✓ ¡Ítem Agregado!';
        dom.btnAgregarItem.style.background = '#10b981';
        setTimeout(() => {
            dom.btnAgregarItem.innerHTML = `<svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg> Agregar Ítem a la Cotización`;
            dom.btnAgregarItem.style.background = '';
        }, 900);
    }

    /**
     * Renderiza tabla de ítems y totales en el Sector C
     */
    function renderResumen() {
        dom.summary.tbody.innerHTML = '';
        const count = state.items.length;

        if (dom.summary.badgeCount) {
            dom.summary.badgeCount.textContent = `${count} ${count === 1 ? 'producto' : 'productos'}`;
        }

        if (count === 0) {
            dom.summary.emptyNotice.style.display = 'flex';
            dom.summary.lblSubtotal.textContent = '$0';
            dom.summary.lblDescuento.textContent = '-$0';
            if (dom.summary.rowBaseImponible) dom.summary.rowBaseImponible.style.display = 'none';
            if (dom.summary.rowIva) dom.summary.rowIva.style.display = 'none';
            dom.summary.lblTotal.textContent = '$0';
            return;
        }

        dom.summary.emptyNotice.style.display = 'none';

        let subtotalGeneral = 0;

        state.items.forEach((it, idx) => {
            subtotalGeneral += it.subtotal;

            const tr = document.createElement('tr');
            tr.className = 'item-summary-row';

            let descExtra = '';
            if (it.ancho_mm && it.alto_mm) {
                descExtra = `<small style="color:#94a3b8; display:block;">${it.ancho_mm}×${it.alto_mm} mm (${it.ancho_m}×${it.alto_m} m)</small>`;
            }

            tr.innerHTML = `
                <td style="color:#64748b; font-weight:700;">${idx + 1}</td>
                <td>
                    <strong style="color:#f8fafc; font-size:13px; display:block;">${it.descripcion}</strong>
                    ${descExtra}
                </td>
                <td style="text-align:center;">
                    <select class="form-control form-control-sm select-item-qty" data-index="${idx}" style="width:58px; height:28px; padding:2px 6px; font-size:12px; font-weight:700; text-align:center; display:inline-block;">
                        ${Array.from({length: 25}, (_, q) => `<option value="${q+1}" ${it.cantidad === (q+1) ? 'selected' : ''}>${q+1}</option>`).join('')}
                    </select>
                </td>
                <td style="text-align:right; font-size:13px; color:#cbd5e1; font-weight:600;">${CotizadorCalc.formatMoney(it.precio_unitario)}</td>
                <td style="text-align:right; font-weight:800; color:#10b981; font-size:13.5px;">${CotizadorCalc.formatMoney(it.subtotal)}</td>
                <td style="text-align:center; white-space:nowrap;">
                    <button type="button" class="btn-del-item" data-index="${idx}" title="Eliminar ítem" style="color:#f87171; background:none; border:none; cursor:pointer; padding:3px;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </td>
            `;

            dom.summary.tbody.appendChild(tr);
        });

        // Eventos de cambio de cantidad y eliminación
        dom.summary.tbody.querySelectorAll('.select-item-qty').forEach(sel => {
            sel.addEventListener('change', function () {
                const i = parseInt(this.getAttribute('data-index'), 10);
                const q = parseInt(this.value, 10) || 1;
                state.items[i].cantidad = q;
                state.items[i].subtotal = CotizadorCalc.round2(state.items[i].precio_unitario * q);
                state.isDirty = true;
                renderResumen();
            });
        });

        dom.summary.tbody.querySelectorAll('.btn-del-item').forEach(btn => {
            btn.addEventListener('click', function () {
                const i = parseInt(this.getAttribute('data-index'), 10);
                state.items.splice(i, 1);
                state.isDirty = true;
                renderResumen();
            });
        });

        // Calcular descuentos, base imponible, IVA y total general con CotizadorCalc
        const porcDesc = Math.max(0, Math.min(100, parseFloat(dom.summary.inputDescuento?.value) || 0));
        const condIva = dom.summary.selectCondicion?.value || state.ivaCondicion || 'Consumidor final';
        const alicIva = parseFloat(dom.summary.selectAlicuota?.value ?? state.alicuotaIva) || 0.21;

        const tot = CotizadorCalc.calcularTotales(state.items, porcDesc, condIva, alicIva);

        dom.summary.lblSubtotal.textContent = CotizadorCalc.formatMoney(tot.subtotal);
        dom.summary.lblDescuento.textContent = '-' + CotizadorCalc.formatMoney(tot.descuentoMonto);

        // Mostrar u ocultar fila de base imponible si hay descuento o es + IVA
        if (dom.summary.rowBaseImponible) {
            if (tot.descuentoMonto > 0 || tot.esPlusIva) {
                dom.summary.rowBaseImponible.style.display = 'flex';
                if (dom.summary.lblBaseImponible) {
                    dom.summary.lblBaseImponible.textContent = CotizadorCalc.formatMoney(tot.baseImponible);
                }
            } else {
                dom.summary.rowBaseImponible.style.display = 'none';
            }
        }

        // Mostrar u ocultar fila de IVA
        if (dom.summary.rowIva) {
            if (tot.esPlusIva) {
                dom.summary.rowIva.style.display = 'flex';
                if (dom.summary.lblAlicuotaPorc) {
                    dom.summary.lblAlicuotaPorc.textContent = (tot.alicuotaIva * 100).toString();
                }
                if (dom.summary.lblIva) {
                    dom.summary.lblIva.textContent = CotizadorCalc.formatMoney(tot.ivaMonto);
                }
            } else {
                dom.summary.rowIva.style.display = 'none';
            }
        }

        dom.summary.lblTotal.textContent = CotizadorCalc.formatMoney(tot.total);
    }

    /**
     * Búsqueda de clientes con debounce y soporte para clientes de mostrador
     */
    function bindClientSearch() {
        let debounceTimer = null;

        if (dom.cliente.btnDesvincular) {
            dom.cliente.btnDesvincular.addEventListener('click', function () {
                if (dom.cliente.id) dom.cliente.id.value = '';
                if (dom.cliente.badgeRegistrado) dom.cliente.badgeRegistrado.style.display = 'none';
                state.isDirty = true;
            });
        }

        // Listener en campos de cliente para marcar dirty
        ['nombre', 'telefono', 'email', 'cuit_dni', 'direccion'].forEach(campo => {
            if (dom.cliente[campo]) {
                dom.cliente[campo].addEventListener('input', () => { state.isDirty = true; });
            }
        });

        // Si el usuario edita manualmente el nombre, desvincular el ID de cliente registrado
        if (dom.cliente.nombre) {
            dom.cliente.nombre.addEventListener('input', function () {
                if (dom.cliente.id && dom.cliente.id.value !== '') {
                    dom.cliente.id.value = '';
                    if (dom.cliente.badgeRegistrado) dom.cliente.badgeRegistrado.style.display = 'none';
                }
            });
        }

        if (dom.cliente.inputBuscar) {
            dom.cliente.inputBuscar.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                const q = this.value.trim();

                if (q.length < 2) {
                    dom.cliente.dropdown.style.display = 'none';
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetch(`${data.urls.buscarClientes}?q=${encodeURIComponent(q)}`)
                        .then(res => res.json())
                        .then(resData => {
                            if (resData.success && Array.isArray(resData.clientes)) {
                                renderClientesDropdown(resData.clientes, q);
                            }
                        })
                        .catch(() => { });
                }, 200);
            });

            // Al presionar Enter en el buscador, permitir usar el texto como cliente de mostrador
            dom.cliente.inputBuscar.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const q = this.value.trim();
                    if (q) {
                        dom.cliente.nombre.value = q;
                        if (dom.cliente.id) dom.cliente.id.value = '';
                        if (dom.cliente.badgeRegistrado) dom.cliente.badgeRegistrado.style.display = 'none';
                        dom.cliente.dropdown.style.display = 'none';
                        if (dom.cliente.telefono) dom.cliente.telefono.focus();
                    }
                }
            });
        }

        // Cerrar dropdown al hacer click fuera
        document.addEventListener('click', (e) => {
            if (dom.cliente.dropdown && !dom.cliente.dropdown.contains(e.target) && e.target !== dom.cliente.inputBuscar) {
                dom.cliente.dropdown.style.display = 'none';
            }
        });
    }

    /**
     * Renderiza opciones en el dropdown de autocompletado de clientes
     */
    function renderClientesDropdown(clientes, query) {
        dom.cliente.dropdown.innerHTML = '';

        if (clientes.length === 0) {
            const noMatch = document.createElement('div');
            noMatch.className = 'cliente-dropdown-item';
            noMatch.style.cursor = 'pointer';
            noMatch.innerHTML = `
                <div class="cliente-dropdown-info">Sin coincidencias en clientes registrados.</div>
                <div class="cliente-dropdown-hint">↵ Usar "${query}" como cliente de mostrador</div>
            `;
            noMatch.addEventListener('click', () => {
                dom.cliente.nombre.value = query;
                if (dom.cliente.id) dom.cliente.id.value = '';
                if (dom.cliente.badgeRegistrado) dom.cliente.badgeRegistrado.style.display = 'none';
                dom.cliente.inputBuscar.value = '';
                dom.cliente.dropdown.style.display = 'none';
                state.isDirty = true;
                if (dom.cliente.telefono) dom.cliente.telefono.focus();
            });
            dom.cliente.dropdown.appendChild(noMatch);
            dom.cliente.dropdown.style.display = 'block';
            return;
        }

        clientes.forEach(c => {
            const item = document.createElement('div');
            item.className = 'cliente-dropdown-item';
            const nom = c.nombre_o_razon_social || c.nombre || '';
            const cuit = c.cuit_dni || c.cuit_o_dni || '';
            const tel = c.telefono || '';
            const dir = c.direccion || '';

            item.innerHTML = `
                <div class="cliente-dropdown-nombre">${nom}</div>
                <div class="cliente-dropdown-info">${tel ? tel : ''} ${cuit ? '• CUIT/DNI: ' + cuit : ''} ${dir ? '• ' + dir : ''}</div>
            `;

            item.addEventListener('click', () => {
                if (dom.cliente.id) dom.cliente.id.value = c.id || '';
                dom.cliente.nombre.value = nom;
                dom.cliente.telefono.value = tel;
                dom.cliente.email.value = c.email || '';
                dom.cliente.cuit_dni.value = cuit;
                if (dom.cliente.direccion) dom.cliente.direccion.value = dir;

                if (dom.cliente.badgeRegistrado) {
                    dom.cliente.badgeRegistrado.style.display = 'flex';
                    if (dom.cliente.badgeNombre) {
                        dom.cliente.badgeNombre.textContent = 'Cliente registrado: ' + nom;
                    }
                }

                dom.cliente.inputBuscar.value = '';
                dom.cliente.dropdown.style.display = 'none';
                state.isDirty = true;
            });

            dom.cliente.dropdown.appendChild(item);
        });

        dom.cliente.dropdown.style.display = 'block';
    }

    /**
     * Enlaza eventos de botones de guardado, condición fiscal y descuento
     */
    function bindSummaryEvents() {
        if (dom.summary.selectCondicion) {
            dom.summary.selectCondicion.addEventListener('change', function () {
                state.ivaCondicion = this.value;
                state.isDirty = true;
                const esPlusIva = (state.ivaCondicion === '+ IVA');
                if (dom.summary.containerAlicuota) {
                    dom.summary.containerAlicuota.style.display = esPlusIva ? 'block' : 'none';
                }
                renderResumen();
            });
        }

        if (dom.summary.selectAlicuota) {
            dom.summary.selectAlicuota.addEventListener('change', function () {
                state.alicuotaIva = parseFloat(this.value) || 0.21;
                state.isDirty = true;
                renderResumen();
            });
        }

        if (dom.summary.inputDescuento) {
            dom.summary.inputDescuento.addEventListener('input', () => {
                state.isDirty = true;
                renderResumen();
            });
        }

        if (dom.summary.inputObs) {
            dom.summary.inputObs.addEventListener('input', () => { state.isDirty = true; });
        }

        if (dom.summary.inputValidez) {
            dom.summary.inputValidez.addEventListener('input', () => { state.isDirty = true; });
        }

        if (dom.summary.btnBorrador) {
            dom.summary.btnBorrador.addEventListener('click', () => guardarCotizacion('borrador'));
        }

        if (dom.summary.btnFinal) {
            dom.summary.btnFinal.addEventListener('click', () => guardarCotizacion('guardada'));
        }

        if (dom.summary.btnReiniciar) {
            dom.summary.btnReiniciar.addEventListener('click', () => {
                if (state.items.length > 0 && !confirm('¿Desea limpiar la cotización actual y comenzar una nueva?')) {
                    return;
                }
                state.items = [];
                state.cotizacionId = null;
                state.cotizacionNumero = null;
                state.isDirty = false;
                const inputHiddenId = document.getElementById('cotizacion_id');
                if (inputHiddenId) inputHiddenId.value = '';
                state.ivaCondicion = 'Consumidor final';
                state.alicuotaIva = 0.21;
                if (dom.cliente.id) dom.cliente.id.value = '';
                if (dom.cliente.nombre) dom.cliente.nombre.value = '';
                if (dom.cliente.telefono) dom.cliente.telefono.value = '';
                if (dom.cliente.email) dom.cliente.email.value = '';
                if (dom.cliente.cuit_dni) dom.cliente.cuit_dni.value = '';
                if (dom.cliente.direccion) dom.cliente.direccion.value = '';
                if (dom.cliente.badgeRegistrado) dom.cliente.badgeRegistrado.style.display = 'none';
                if (dom.summary.inputObs) dom.summary.inputObs.value = '';
                if (dom.summary.inputDescuento) dom.summary.inputDescuento.value = '0';
                if (dom.summary.selectCondicion) dom.summary.selectCondicion.value = 'Consumidor final';
                if (dom.summary.selectAlicuota) dom.summary.selectAlicuota.value = '0.21';
                if (dom.summary.containerAlicuota) dom.summary.containerAlicuota.style.display = 'none';
                renderResumen();
            });
        }
    }

    /**
     * Envía la cotización al backend para su almacenamiento transaccional y validación autoritativa
     */
    function guardarCotizacion(estadoDestino) {
        if (state.items.length === 0) {
            alert('Debe agregar al menos un producto a la cotización.');
            return;
        }

        const rawNombre = (dom.cliente.nombre?.value || '').trim();
        const nombreCliente = rawNombre !== '' ? rawNombre : 'Consumidor Final';

        const payload = {
            id: document.getElementById('cotizacion_id')?.value || state.cotizacionId || null,
            csrf_token: data.csrfToken,
            estado: estadoDestino,
            cliente_id: dom.cliente.id?.value || null,
            cliente_nombre: nombreCliente,
            cliente_telefono: (dom.cliente.telefono?.value || '').trim(),
            cliente_email: (dom.cliente.email?.value || '').trim(),
            cliente_cuit_dni: (dom.cliente.cuit_dni?.value || '').trim(),
            cliente_direccion: (dom.cliente.direccion?.value || '').trim(),
            iva_condicion: dom.summary.selectCondicion?.value || state.ivaCondicion || 'Consumidor final',
            alicuota_iva: parseFloat(dom.summary.selectAlicuota?.value ?? state.alicuotaIva) || 0.21,
            observaciones: (dom.summary.inputObs?.value || '').trim(),
            validez_dias: parseInt(dom.summary.inputValidez?.value, 10) || 7,
            descuento_porcentaje: parseFloat(dom.summary.inputDescuento?.value) || 0,
            items: state.items
        };

        const btnActivo = estadoDestino === 'borrador' ? dom.summary.btnBorrador : dom.summary.btnFinal;
        const textoOriginal = btnActivo.textContent;
        btnActivo.disabled = true;
        btnActivo.textContent = 'Guardando...';

        fetch(data.urls.guardar, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    state.isDirty = false;
                    window.location.href = res.redirect || data.urls.historial;
                } else {
                    alert('Error al guardar la cotización: ' + (res.message || 'Error desconocido'));
                    btnActivo.disabled = false;
                    btnActivo.textContent = textoOriginal;
                }
            })
            .catch(err => {
                alert('Ocurrió un error de red al guardar la cotización.');
                btnActivo.disabled = false;
                btnActivo.textContent = textoOriginal;
            });
    }

    let isSavingWhatsApp = false;

    /**
     * Vincula eventos de la modal y el botón de WhatsApp
     */
    function bindWhatsAppEvents() {
        if (dom.summary.btnWhatsApp) {
            dom.summary.btnWhatsApp.addEventListener('click', procesarEnvioWhatsAppMostrador);
        }

        if (dom.modalWa.btnCerrar) {
            dom.modalWa.btnCerrar.addEventListener('click', cerrarModalWhatsApp);
        }
        if (dom.modalWa.btnCancelar) {
            dom.modalWa.btnCancelar.addEventListener('click', cerrarModalWhatsApp);
        }

        if (dom.modalWa.btnCopiar && dom.modalWa.inputMsg) {
            dom.modalWa.btnCopiar.addEventListener('click', async () => {
                const originalText = dom.modalWa.btnCopiar.innerHTML;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(dom.modalWa.inputMsg.value);
                    } else {
                        dom.modalWa.inputMsg.select();
                        document.execCommand('copy');
                    }
                    dom.modalWa.btnCopiar.innerHTML = '✓ ¡Copiado!';
                    dom.modalWa.btnCopiar.style.color = '#10b981';
                    setTimeout(() => {
                        dom.modalWa.btnCopiar.innerHTML = originalText;
                        dom.modalWa.btnCopiar.style.color = '#60a5fa';
                    }, 2000);
                } catch (err) {
                    dom.modalWa.inputMsg.select();
                    document.execCommand('copy');
                }
            });
        }

        if (dom.modalWa.btnConfirmar) {
            dom.modalWa.btnConfirmar.addEventListener('click', confirmarAbrirWhatsApp);
        }
    }

    /**
     * Procesa el envío por WhatsApp desde el mostrador:
     * - Si la cotización está guardada y sin cambios, reutiliza su número e ID existentes.
     * - Si es nueva, valida cliente, productos, tarifas, descuentos e IVA y guarda antes de preparar el envío.
     * - Si tiene cambios pendientes sin guardar, pide confirmación para guardar antes del envío.
     * - Si el guardado falla, no abre WhatsApp.
     * - No genera cotizaciones duplicadas por pulsaciones repetidas.
     */
    async function procesarEnvioWhatsAppMostrador() {
        if (state.items.length === 0) {
            alert('Debe agregar al menos un producto a la cotización para poder enviarla por WhatsApp.');
            return;
        }

        if (isSavingWhatsApp) return; // Protección anti doble clic

        const cotId = document.getElementById('cotizacion_id')?.value || state.cotizacionId || null;

        // 1. Cotización ya guardada y sin cambios pendientes
        if (cotId && !state.isDirty) {
            abrirModalWhatsApp(cotId, state.cotizacionNumero);
            return;
        }

        // 2. Cotización existente con cambios pendientes sin guardar
        if (cotId && state.isDirty) {
            const deseaGuardar = confirm('La cotización tiene cambios sin guardar. ¿Desea guardar los cambios antes de preparar el envío por WhatsApp?');
            if (!deseaGuardar) {
                return; // Si cancela, no guarda y no abre WhatsApp
            }
        }

        // 3. Guardar en backend (nueva o con cambios pendientes)
        await ejecutarGuardadoParaWhatsApp(cotId);
    }

    /**
     * Guarda la cotización vía AJAX antes de abrir la modal de WhatsApp
     */
    async function ejecutarGuardadoParaWhatsApp(cotId) {
        if (isSavingWhatsApp) return;
        isSavingWhatsApp = true;

        const btnWa = dom.summary.btnWhatsApp;
        const btnBorrador = dom.summary.btnBorrador;
        const btnFinal = dom.summary.btnFinal;

        const originalWaHtml = btnWa ? btnWa.innerHTML : '';
        if (btnWa) {
            btnWa.disabled = true;
            btnWa.innerHTML = `
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:cotSpin 1s linear infinite;">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                    <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
                </svg>
                <span>Guardando cotización...</span>
            `;
        }
        if (btnBorrador) btnBorrador.disabled = true;
        if (btnFinal) btnFinal.disabled = true;

        const rawNombre = (dom.cliente.nombre?.value || '').trim();
        const nombreCliente = rawNombre !== '' ? rawNombre : 'Consumidor Final';

        const payload = {
            id: cotId || null,
            csrf_token: data.csrfToken,
            estado: 'guardada',
            cliente_id: dom.cliente.id?.value || null,
            cliente_nombre: nombreCliente,
            cliente_telefono: (dom.cliente.telefono?.value || '').trim(),
            cliente_email: (dom.cliente.email?.value || '').trim(),
            cliente_cuit_dni: (dom.cliente.cuit_dni?.value || '').trim(),
            cliente_direccion: (dom.cliente.direccion?.value || '').trim(),
            iva_condicion: dom.summary.selectCondicion?.value || state.ivaCondicion || 'Consumidor final',
            alicuota_iva: parseFloat(dom.summary.selectAlicuota?.value ?? state.alicuotaIva) || 0.21,
            observaciones: (dom.summary.inputObs?.value || '').trim(),
            validez_dias: parseInt(dom.summary.inputValidez?.value, 10) || 7,
            descuento_porcentaje: parseFloat(dom.summary.inputDescuento?.value) || 0,
            items: state.items
        };

        try {
            const response = await fetch(data.urls.guardar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const res = await response.json();

            if (!res.success) {
                alert('Error al guardar la cotización antes de enviar por WhatsApp: ' + (res.message || 'Error desconocido'));
                // Si el guardado falla, NO abrir WhatsApp
                return;
            }

            // Éxito: guardar id y número para reutilizar sin duplicar
            const savedId = res.cotizacion_id;
            const savedNumero = res.numero;

            state.cotizacionId = savedId;
            state.cotizacionNumero = savedNumero;
            state.isDirty = false;

            const inputHiddenId = document.getElementById('cotizacion_id');
            if (inputHiddenId) {
                inputHiddenId.value = savedId;
            }

            // Abrir modal de WhatsApp con la cotización guardada
            abrirModalWhatsApp(savedId, savedNumero);

        } catch (err) {
            alert('Ocurrió un error de red al guardar la cotización antes de enviar por WhatsApp.');
        } finally {
            if (btnWa) {
                btnWa.disabled = false;
                btnWa.innerHTML = originalWaHtml;
            }
            if (btnBorrador) btnBorrador.disabled = false;
            if (btnFinal) btnFinal.disabled = false;
            isSavingWhatsApp = false;
        }
    }

    /**
     * Prepara y muestra la modal unificada de WhatsApp
     */
    function abrirModalWhatsApp(cotId, cotNumero) {
        const modal = dom.modalWa.modal;
        if (!modal) return;

        const porcDesc = parseFloat(dom.summary.inputDescuento?.value) || 0;
        const condIva = dom.summary.selectCondicion?.value || state.ivaCondicion || 'Consumidor final';
        const alicIva = parseFloat(dom.summary.selectAlicuota?.value ?? state.alicuotaIva) || 0.21;
        const tot = CotizadorCalc.calcularTotales(state.items, porcDesc, condIva, alicIva);

        const empresaSlug = (data.empresaSlug || 'Murano');
        const numeroLimpio = cotNumero || ('COT-' + String(cotId).padStart(5, '0'));
        const pdfFileName = 'Cotizacion_' + empresaSlug + '_' + numeroLimpio + '.pdf';
        const pdfDownloadUrl = (data.baseUrl || '') + '/cotizador/' + cotId + '/pdf?download=1';

        if (dom.modalWa.lblPdfNombre) {
            dom.modalWa.lblPdfNombre.textContent = pdfFileName;
        }
        if (dom.modalWa.btnDescargarPdf) {
            dom.modalWa.btnDescargarPdf.href = pdfDownloadUrl;
        }
        if (dom.modalWa.inputTel) {
            dom.modalWa.inputTel.value = (dom.cliente.telefono?.value || '').trim();
        }

        const rawNombre = (dom.cliente.nombre?.value || '').trim();
        const nombreCliente = rawNombre !== '' ? rawNombre : 'Consumidor Final';

        if (dom.modalWa.inputMsg) {
            dom.modalWa.inputMsg.value = construirMensajeWhatsApp(numeroLimpio, nombreCliente, state.items, condIva, alicIva, tot.total);
        }

        if (dom.modalWa.chkDescargar) {
            dom.modalWa.chkDescargar.checked = true;
        }
        // "No marcar la cotización como enviada por el simple hecho de abrir WhatsApp"
        if (dom.modalWa.chkMarcar) {
            dom.modalWa.chkMarcar.checked = false;
        }

        modal.dataset.cotizacionId = cotId;
        modal.style.display = 'flex';
    }

    function cerrarModalWhatsApp() {
        if (dom.modalWa.modal) {
            dom.modalWa.modal.style.display = 'none';
        }
    }

    /**
     * Acción de apertura de WhatsApp Web y descarga automática del PDF comercial
     */
    function confirmarAbrirWhatsApp() {
        const modal = dom.modalWa.modal;
        const cotId = modal ? modal.dataset.cotizacionId : state.cotizacionId;

        let tel = (dom.modalWa.inputTel ? dom.modalWa.inputTel.value : '').replace(/[^0-9]/g, '');
        if (tel.length === 10 && !tel.startsWith('54')) {
            tel = '549' + tel;
        } else if (tel.length === 11 && tel.startsWith('0')) {
            tel = '549' + tel.substring(1);
        }
        const msg = dom.modalWa.inputMsg ? dom.modalWa.inputMsg.value : '';

        // Descarga automática del PDF comercial si la opción está activa
        if (dom.modalWa.chkDescargar && dom.modalWa.chkDescargar.checked && dom.modalWa.btnDescargarPdf) {
            const enlaceDescarga = document.createElement('a');
            enlaceDescarga.href = dom.modalWa.btnDescargarPdf.href;
            enlaceDescarga.setAttribute('download', '');
            document.body.appendChild(enlaceDescarga);
            enlaceDescarga.click();
            document.body.removeChild(enlaceDescarga);
        }

        // Marcar como enviada solo si el usuario lo tildó explícitamente
        if (dom.modalWa.chkMarcar && dom.modalWa.chkMarcar.checked && cotId) {
            fetch((data.baseUrl || '') + '/cotizador/' + cotId + '/marcar-enviada', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': data.csrfToken || ''
                }
            }).catch(() => {});
        }

        // Construir URL de WhatsApp y abrir en ventana nueva
        let waUrl = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(msg);
        if (tel) {
            waUrl += '&phone=' + encodeURIComponent(tel);
        }

        window.open(waUrl, '_blank');
        cerrarModalWhatsApp();
    }

    /**
     * Construye el texto formal del mensaje de WhatsApp
     */
    function construirMensajeWhatsApp(numero, clienteNombre, items, condicionIva, alicuotaIva, total) {
        const empresaNombre = data.empresaNombre || 'Murano Proyectos';
        const empresaRubro = data.empresaRubro || 'Aberturas de Aluminio y Vidrios';
        const nombre = (clienteNombre && clienteNombre !== 'Consumidor Final') ? clienteNombre.trim() : '';
        const saludoWa = nombre !== '' ? `Hola *${nombre}*,` : 'Hola,';

        const alicPorc = (parseFloat(alicuotaIva) * 100).toFixed(1).replace(/\.0$/, '');
        const condFiscalTexto = condicionIva === '+ IVA'
            ? `+ IVA (${alicPorc}%)`
            : 'Consumidor final (IVA incluido)';

        const totalItems = items.length;
        const maxItems = 4;
        const lineas = [];
        const sliceItems = items.slice(0, maxItems);

        sliceItems.forEach(it => {
            const cant = parseInt(it.cantidad, 10) || 1;
            let desc = (it.descripcion || '').replace(/Línea Línea|Espejo Espejo|Mampara de Baño Mampara/g, m => m.split(' ')[0]);
            lineas.push(`• ${cant > 1 ? cant + 'x ' : ''}${desc}`);
        });

        if (totalItems > maxItems) {
            const rest = totalItems - maxItems;
            lineas.push(`• ... y ${rest} ${rest === 1 ? 'producto más.' : 'productos más.'}\n  (Ver detalle completo en el PDF adjunto)`);
        }

        const resumenItemsTxt = lineas.join('\n');
        const totalFormateado = CotizadorCalc.formatMoney(total);

        return `*${empresaNombre}*\n\n`
            + `${saludoWa}\n`
            + `te compartimos la cotización N.º *${numero}* solicitada.\n\n`
            + `*Resumen:*\n`
            + `${resumenItemsTxt}\n\n`
            + `*Condición:* ${condFiscalTexto}\n`
            + `*Total:* $ ${totalFormateado}\n\n`
            + `Adjuntamos el PDF formal de la cotización para su revisión.\n\n`
            + `Ante cualquier consulta, quedamos a disposición.\n`
            + `Muchas gracias.\n\n`
            + `*${empresaNombre}*\n`
            + `_${empresaRubro}_`;
    }

    // Inicializar al cargar el DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
