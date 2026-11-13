/**
 * MuranoV2 - Cotizador de Mostrador
 * cotizador-calc.js
 *
 * Motor de cálculo determinista para el cliente JavaScript.
 * Replica fielmente las fórmulas autoritativas de CotizadorCalculoService.php.
 */

(function (window) {
    'use strict';

    const CotizadorCalc = {
        /**
         * Formatea números a moneda argentina ($ 1.234,56).
         */
        formatMoney: function (amount) {
            const num = parseFloat(amount) || 0;
            return '$' + num.toLocaleString('es-AR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        /**
         * Redondea a 2 decimales.
         */
        round2: function (val) {
            return Math.round((parseFloat(val) || 0) * 100) / 100;
        },

        /**
         * Busca tarifa de forma flexible por código o nombre en la categoría.
         */
        buscarTarifa: function (mapa, categoria, busqueda) {
            if (!mapa || !mapa[categoria]) return null;
            const cat = mapa[categoria];
            const q = String(busqueda || '').toLowerCase().trim();

            if (cat[q]) return cat[q];

            for (const cod in cat) {
                if (cat.hasOwnProperty(cod)) {
                    const t = cat[cod];
                    if (cod.toLowerCase() === q ||
                        String(t.codigo || '').toLowerCase() === q ||
                        String(t.nombre || '').toLowerCase() === q) {
                        return t;
                    }
                }
            }
            return null;
        },

        /**
         * Valida y calcula un ítem según su familia de producto.
         *
         * @param {Object} item Datos del ítem
         * @param {Object} tarifas Mapa completo de tarifas
         * @returns {Object} Resultado del cálculo con desglose
         */
        calcularItem: function (item, tarifas) {
            const tipo = (item.tipo_producto || '').toLowerCase();
            const cantidad = Math.max(1, parseInt(item.cantidad, 10) || 1);

            let anchoMm = parseInt(item.ancho_mm, 10) || 0;
            let altoMm = parseInt(item.alto_mm, 10) || 0;
            let anchoM = Math.round((anchoMm / 1000) * 10000) / 10000;
            let altoM = Math.round((altoMm / 1000) * 10000) / 10000;

            let precioUnitario = 0;
            let desglose = {};
            let descripcion = '';
            let itemAttrs = {};

            switch (tipo) {
                case 'ventana': {
                    if (anchoMm <= 0 || altoMm <= 0) {
                        throw new Error('Debe ingresar ancho y alto válidos en milímetros.');
                    }

                    const lineaRaw = (item.linea_codigo || item.linea || 'modena').toLowerCase();
                    const tarifaAlum = this.buscarTarifa(tarifas, 'aluminio', lineaRaw);
                    if (!tarifaAlum) {
                        throw new Error(`La línea de aluminio '${lineaRaw}' no está configurada.`);
                    }

                    // Tipología de abertura (catálogo oficial de 11 opciones)
                    const tipologiaRaw = (item.tipologia_codigo || item.tipologia || 'corrediza').toLowerCase();
                    const catalogo = tarifas.catalogo_tipologias || {
                        banderola: { nombre: 'Banderola' },
                        corrediza: { nombre: 'Corrediza' },
                        guillotina: { nombre: 'Guillotina' },
                        oscilobatiente: { nombre: 'Oscilobatiente' },
                        pano_fijo: { nombre: 'Paño Fijo' },
                        postigon: { nombre: 'Postigón' },
                        proyectante: { nombre: 'Proyectante' },
                        puerta_1_hoja: { nombre: 'Puerta 1 hoja' },
                        puerta_2_hojas: { nombre: 'Puerta 2 hojas' },
                        rebatible_1_hoja: { nombre: 'Rebatible 1 hoja' },
                        rebatible_2_hojas: { nombre: 'Rebatible 2 hojas' }
                    };
                    const tipologiaData = catalogo[tipologiaRaw] || catalogo['corrediza'] || { nombre: 'Corrediza' };
                    const tipologiaCodigo = catalogo[tipologiaRaw] ? tipologiaRaw : 'corrediza';
                    const tipologiaNombre = tipologiaData.nombre || tipologiaCodigo;

                    // Precio final de aluminio único para todas las líneas
                    const configAlum = tarifas.config_aluminio || {};
                    let precioBase = parseFloat(configAlum.precio_base) || 0;
                    let indiceAumento = parseFloat(configAlum.indice_aumento) || 0;
                    let precioKg = 0;

                    if (precioBase > 0) {
                        precioKg = this.round2(precioBase * (1 + (indiceAumento / 100)));
                    } else {
                        precioKg = parseFloat(tarifaAlum.precio_unitario) || 0;
                        precioBase = precioKg;
                    }

                    if (precioKg <= 0) {
                        throw new Error(`El precio por kg de aluminio no está configurado.`);
                    }

                    // Recuperación de coeficientes Base (B) y Altura (A) desde matriz por tipología y línea
                    const matriz = tarifas.coeficientes_tipologia || {};
                    const tipCoefs = matriz[tipologiaCodigo] || {};
                    const lineaCoefs = tipCoefs[lineaRaw] || {};

                    const coefB = parseFloat(lineaCoefs.coeficiente_base !== undefined && lineaCoefs.coeficiente_base !== null ? lineaCoefs.coeficiente_base : (lineaCoefs.coef_b || 0));
                    const coefA = parseFloat(lineaCoefs.coeficiente_altura !== undefined && lineaCoefs.coeficiente_altura !== null ? lineaCoefs.coeficiente_altura : (lineaCoefs.coef_a || 0));
                    const activo = lineaCoefs.activo !== undefined ? Boolean(parseInt(lineaCoefs.activo, 10)) : true;

                    if (coefB <= 0 || coefA <= 0 || !activo) {
                        throw new Error('Esta tipología todavía no tiene coeficientes configurados para la línea seleccionada.');
                    }

                    // FÓRMULA CANÓNICA VENTANA:
                    // KG = (Base * Coef_B) + (Altura * Coef_A)
                    const kgBase = Math.round((anchoM * coefB) * 10000) / 10000;
                    const kgAlto = Math.round((altoM * coefA) * 10000) / 10000;
                    const kgEstimados = Math.round((kgBase + kgAlto) * 10000) / 10000;
                    const precioAluminio = this.round2(kgEstimados * precioKg);

                    // Vidrio por m²
                    const vidrioRaw = item.vidrio_codigo || item.vidrio || 'float_4';
                    const tarifaVidrio = this.buscarTarifa(tarifas, 'vidrio', vidrioRaw);
                    if (!tarifaVidrio) {
                        throw new Error(`El vidrio '${vidrioRaw}' no está configurado.`);
                    }

                    const precioVidrioM2 = parseFloat(tarifaVidrio.precio_unitario) || 0;
                    if (precioVidrioM2 <= 0) {
                        throw new Error(`El vidrio '${tarifaVidrio.nombre}' no tiene configurado un precio por m² válido.`);
                    }

                    const supM2 = Math.round((anchoM * altoM) * 10000) / 10000;
                    const precioVidrio = this.round2(supM2 * precioVidrioM2);

                    precioUnitario = this.round2(precioAluminio + precioVidrio);
                    const prefijoAlum = /^línea\b/i.test(tarifaAlum.nombre) ? 'Ventana' : 'Ventana Línea';
                    descripcion = `${prefijoAlum} ${tarifaAlum.nombre} — ${tipologiaNombre} — ${tarifaVidrio.nombre}`;

                    itemAttrs = {
                        linea_codigo: tarifaAlum.codigo,
                        linea: tarifaAlum.nombre,
                        tipologia_codigo: tipologiaCodigo,
                        tipologia: tipologiaNombre,
                        vidrio_codigo: tarifaVidrio.codigo,
                        vidrio: tarifaVidrio.nombre
                    };

                    desglose = {
                        linea: tarifaAlum.nombre,
                        linea_codigo: tarifaAlum.codigo,
                        tipologia: tipologiaNombre,
                        tipologia_codigo: tipologiaCodigo,
                        vidrio: tarifaVidrio.nombre,
                        vidrio_codigo: tarifaVidrio.codigo,
                        coef_b: coefB,
                        coef_a: coefA,
                        coeficiente_b: coefB,
                        coeficiente_altura: coefA,
                        kg_aluminio: kgEstimados,
                        kg_estimados: kgEstimados,
                        precio_base_aluminio: precioBase,
                        indice_aumento_aluminio: indiceAumento,
                        precio_final_aluminio_kg: precioKg,
                        precio_kg: precioKg,
                        precio_aluminio: precioAluminio,
                        superficie_m2: supM2,
                        superficie_vidrio: supM2,
                        precio_vidrio_m2: precioVidrioM2,
                        precio_m2_vidrio: precioVidrioM2,
                        precio_vidrio: precioVidrio
                    };
                    break;
                }

                case 'vidrio': {
                    if (anchoMm <= 0 || altoMm <= 0) {
                        throw new Error('Debe ingresar ancho y alto válidos en milímetros.');
                    }

                    const vidrioRaw = item.vidrio_codigo || item.vidrio_tipo || item.vidrio || 'float_4';
                    const tarifaVidrio = this.buscarTarifa(tarifas, 'vidrio', vidrioRaw);
                    if (!tarifaVidrio) {
                        throw new Error(`El vidrio no está configurado.`);
                    }

                    const precioM2 = parseFloat(tarifaVidrio.precio_unitario) || 0;
                    if (precioM2 <= 0) {
                        throw new Error(`El vidrio '${tarifaVidrio.nombre}' no tiene configurado un precio por m² válido.`);
                    }

                    const supM2 = this.round2(anchoM * altoM);
                    precioUnitario = this.round2(supM2 * precioM2);
                    descripcion = `Vidrio ${tarifaVidrio.nombre} ${anchoMm}×${altoMm} mm`;

                    desglose = {
                        vidrio: tarifaVidrio.nombre,
                        vidrio_codigo: tarifaVidrio.codigo,
                        superficie_m2: supM2,
                        precio_m2: precioM2
                    };

                    itemAttrs = {
                        vidrio_codigo: tarifaVidrio.codigo,
                        vidrio: tarifaVidrio.nombre
                    };
                    break;
                }

                case 'espejo': {
                    if (anchoMm <= 0 || altoMm <= 0) {
                        throw new Error('Debe ingresar ancho y alto válidos en milímetros.');
                    }

                    const espRaw = item.espejo_codigo || item.espesor || 'espejo_4';
                    const tarifaEsp = this.buscarTarifa(tarifas, 'espejo', espRaw);
                    if (!tarifaEsp) {
                        throw new Error(`El espejo no está configurado.`);
                    }

                    const precioM2 = parseFloat(tarifaEsp.precio_unitario) || 0;
                    if (precioM2 <= 0) {
                        throw new Error(`El espejo '${tarifaEsp.nombre}' no tiene precio configurado.`);
                    }

                    const supM2 = this.round2(anchoM * altoM);
                    const perimetroM = this.round2((anchoM + altoM) * 2);

                    let precioBase = this.round2(supM2 * precioM2);
                    let precioPulido = 0;
                    let precioBiselado = 0;

                    const llevaPulido = Boolean(item.pulido_perimetral || item.con_pulido);
                    const llevaBiselado = Boolean(item.biselado || item.con_biselado);
                    const llevaMarco = Boolean(item.marco_perimetral || item.con_marco || item.marco);

                    if (llevaPulido) {
                        const tPul = tarifas.espejo?.espejo_pulido;
                        const pMl = tPul ? parseFloat(tPul.precio_unitario) || 0 : 0;
                        precioPulido = this.round2(perimetroM * pMl);
                    }

                    if (llevaBiselado) {
                        const tBis = tarifas.espejo?.espejo_biselado;
                        const pMl = tBis ? parseFloat(tBis.precio_unitario) || 0 : 0;
                        precioBiselado = this.round2(perimetroM * pMl);
                    }

                    let precioMarco = 0;
                    let tarifaMarco = null;
                    if (llevaMarco) {
                        tarifaMarco = tarifas.espejo?.espejo_marco;
                        const pMl = tarifaMarco ? parseFloat(tarifaMarco.precio_unitario) || 0 : 0;
                        if (!tarifaMarco || !Boolean(Number(tarifaMarco.activo)) || pMl <= 0) {
                            throw new Error('La tarifa para Marco perimetral no está configurada o se encuentra inactiva.');
                        }
                        precioMarco = this.round2(perimetroM * pMl);
                    }

                    precioUnitario = this.round2(precioBase + precioPulido + precioBiselado + precioMarco);

                    let acabados = [];
                    if (llevaPulido) acabados.push('Pulido');
                    if (llevaBiselado) acabados.push('Biselado');
                    if (llevaMarco) acabados.push('Marco perimetral');
                    const strAcabados = acabados.length ? ` (${acabados.join(' + ')})` : '';

                    const nomEsp = tarifaEsp.nombre.replace(/^espejo\s+/i, '');
                    descripcion = `Espejo ${nomEsp} ${anchoMm}×${altoMm} mm${strAcabados}`;

                    desglose = {
                        espejo: tarifaEsp.nombre,
                        espejo_codigo: tarifaEsp.codigo,
                        superficie_m2: supM2,
                        superficie: supM2,
                        precio_m2: precioM2,
                        perimetro_m: perimetroM,
                        perimetro_ml: perimetroM,
                        precio_base: precioBase,
                        pulido: llevaPulido,
                        tarifa_pulido_ml: llevaPulido ? (parseFloat(tarifas.espejo?.espejo_pulido?.precio_unitario) || 0) : 0,
                        precio_pulido: precioPulido,
                        biselado: llevaBiselado,
                        tarifa_bisel_ml: llevaBiselado ? (parseFloat(tarifas.espejo?.espejo_biselado?.precio_unitario) || 0) : 0,
                        precio_biselado: precioBiselado,
                        marco: llevaMarco,
                        marco_perimetral: llevaMarco,
                        marco_codigo: tarifaMarco ? tarifaMarco.codigo : null,
                        marco_nombre: tarifaMarco ? tarifaMarco.nombre : null,
                        tarifa_marco_ml: tarifaMarco ? (parseFloat(tarifaMarco.precio_unitario) || 0) : 0,
                        precio_marco: precioMarco
                    };

                    itemAttrs = {
                        espejo_codigo: tarifaEsp.codigo,
                        espejo: tarifaEsp.nombre,
                        espesor: tarifaEsp.codigo,
                        pulido_perimetral: llevaPulido,
                        biselado: llevaBiselado,
                        marco_perimetral: llevaMarco
                    };
                    break;
                }

                case 'mosquitero': {
                    if (anchoMm <= 0 || altoMm <= 0) {
                        throw new Error('Debe ingresar ancho y alto válidos en milímetros.');
                    }

                    const perfilRaw = item.perfil_codigo || item.mosq_perfil || item.linea || 'perfil_mosquitero';
                    const tPerfil = this.buscarTarifa(tarifas, 'mosquitero', perfilRaw) || tarifas.mosquitero?.perfil_mosquitero;

                    const telaRaw = item.tela_codigo || item.mosq_tela || 'tela_mosquitera';
                    const tTela = this.buscarTarifa(tarifas, 'mosquitero', telaRaw) || tarifas.mosquitero?.tela_mosquitera;

                    if (!tPerfil || !tTela) {
                        throw new Error('Falta configuración de perfil o tela de mosquitero.');
                    }

                    const precioPerfilMl = parseFloat(tPerfil.precio_unitario) || 0;
                    const precioTelaM2 = parseFloat(tTela.precio_unitario) || 0;

                    if (precioPerfilMl <= 0 || precioTelaM2 <= 0) {
                        throw new Error('El perfil o la tela de mosquitero no tienen tarifas configuradas.');
                    }

                    // FÓRMULA CANÓNICA MOSQUITERO:
                    // ML = (Base * 2) + (Altura * 2)
                    // M2 = Base * Altura
                    const perimetroMl = this.round2((anchoM * 2) + (altoM * 2));
                    const supM2 = this.round2(anchoM * altoM);

                    const precioPerfil = this.round2(perimetroMl * precioPerfilMl);
                    const precioTela = this.round2(supM2 * precioTelaM2);

                    precioUnitario = this.round2(precioPerfil + precioTela);
                    descripcion = `Mosquitero ${tPerfil.nombre} con ${tTela.nombre} ${anchoMm}×${altoMm} mm`;

                    desglose = {
                        perfil: tPerfil.nombre,
                        perfil_codigo: tPerfil.codigo,
                        perimetro_ml: perimetroMl,
                        precio_perfil: precioPerfil,
                        tela: tTela.nombre,
                        tela_codigo: tTela.codigo,
                        superficie_m2: supM2,
                        precio_tela: precioTela
                    };

                    itemAttrs = {
                        perfil_codigo: tPerfil.codigo,
                        perfil: tPerfil.nombre,
                        tela_codigo: tTela.codigo,
                        tela: tTela.nombre
                    };
                    break;
                }

                case 'mampara': {
                    const mamRaw = item.mampara_codigo || item.modelo || 'mampara_rebatible';
                    const tMampara = this.buscarTarifa(tarifas, 'mampara', mamRaw);
                    if (!tMampara) {
                        throw new Error(`El modelo de mampara '${mamRaw}' no existe.`);
                    }

                    const precioFijo = parseFloat(tMampara.precio_unitario) || 0;
                    if (precioFijo <= 0) {
                        throw new Error(`La mampara '${tMampara.nombre}' no tiene configurado un precio válido.`);
                    }

                    // FÓRMULA CANÓNICA MAMPARAS: Precio fijo directo
                    precioUnitario = this.round2(precioFijo);
                    const nomMam = tMampara.nombre.replace(/^mampara\s+(de\s+baño\s+)?/i, '');
                    descripcion = `Mampara de Baño ${nomMam}`;

                    desglose = {
                        modelo: tMampara.nombre,
                        mampara_codigo: tMampara.codigo,
                        precio_fijo: precioFijo
                    };

                    itemAttrs = {
                        mampara_codigo: tMampara.codigo,
                        modelo: tMampara.nombre
                    };
                    break;
                }

                case 'servicio': {
                    const servRaw = item.servicio_codigo || item.servicio || 'flete';
                    const tServ = this.buscarTarifa(tarifas, 'servicio', servRaw);
                    if (!tServ) {
                        throw new Error(`El servicio '${servRaw}' no es válido.`);
                    }

                    let pu = parseFloat(item.precio_unitario);
                    if (isNaN(pu) || pu < 0) {
                        pu = parseFloat(tServ.precio_unitario) || 0;
                    }

                    precioUnitario = this.round2(pu);
                    descripcion = tServ.nombre;

                    desglose = {
                        servicio: tServ.nombre,
                        servicio_codigo: tServ.codigo
                    };

                    itemAttrs = {
                        servicio_codigo: tServ.codigo,
                        servicio: tServ.nombre
                    };
                    break;
                }

                default:
                    throw new Error(`Familia de producto desconocida: '${tipo}'`);
            }

            const subtotal = this.round2(precioUnitario * cantidad);

            return Object.assign({
                tipo_producto: tipo,
                descripcion: descripcion,
                cantidad: cantidad,
                ancho_mm: anchoMm,
                alto_mm: altoMm,
                ancho_m: anchoM,
                alto_m: altoM,
                precio_unitario: precioUnitario,
                subtotal: subtotal
            }, itemAttrs, {
                desglose: desglose
            });
        },

        /**
         * Calcula totales generales de la cotización respetando las condiciones fiscales de Presupuestos.
         *
         * @param {Array} items Lista de ítems
         * @param {number} porcDescuento Porcentaje de descuento (0 a 100)
         * @param {string} condicionIva 'Consumidor final' o '+ IVA'
         * @param {number} alicuotaIva 0.21, 0.105, 0.00
         * @returns {Object} { subtotal, descuentoPorc, descuentoMonto, baseImponible, esPlusIva, alicuotaIva, ivaMonto, total }
         */
        calcularTotales: function (items, porcDescuento, condicionIva, alicuotaIva) {
            let subtotal = 0;
            if (Array.isArray(items)) {
                items.forEach(it => {
                    subtotal += (parseFloat(it.subtotal) || 0);
                });
            }
            subtotal = this.round2(subtotal);

            const porcDesc = Math.max(0, Math.min(100, parseFloat(porcDescuento) || 0));
            const descuentoMonto = this.round2(subtotal * (porcDesc / 100));
            const baseImponible = this.round2(subtotal - descuentoMonto);

            const esPlusIva = (condicionIva === '+ IVA' ||
                String(condicionIva || '').toLowerCase().includes('+ iva') ||
                String(condicionIva || '').toLowerCase().includes('+iva'));

            let alic = parseFloat(alicuotaIva);
            if (isNaN(alic) || alic < 0) alic = 0.21;

            let ivaMonto = 0;
            let total = 0;

            if (esPlusIva) {
                ivaMonto = this.round2(baseImponible * alic);
                total = this.round2(baseImponible + ivaMonto);
            } else {
                ivaMonto = 0;
                total = baseImponible;
            }

            return {
                subtotal: subtotal,
                descuentoPorc: porcDesc,
                descuentoMonto: descuentoMonto,
                baseImponible: baseImponible,
                esPlusIva: esPlusIva,
                alicuotaIva: alic,
                ivaMonto: ivaMonto,
                total: total
            };
        }
    };

    window.CotizadorCalc = CotizadorCalc;
})(window);
