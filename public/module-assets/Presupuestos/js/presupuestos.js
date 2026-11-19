/**
 * MuranoV2 - Presupuestos Module JavaScript
 */

/**
 * Utilidades de Formato Monetario Argentino (White-Label)
 * Sin decimales innecesarios (ej. 53455 -> $ 53.455; 1250500.5 -> $ 1.250.500,50)
 */
function formatMoney(num) {
    if (num === null || num === undefined || num === '') return '$ 0';
    const n = typeof num === 'number' ? num : parseMoney(num);
    if (isNaN(n)) return '$ 0';

    const isInt = Math.abs(n - Math.round(n)) < 0.001;
    const decimals = isInt ? 0 : 2;

    return '$ ' + n.toLocaleString('es-AR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function parseMoney(val) {
    if (typeof val === 'number') return isNaN(val) ? 0 : val;
    if (val === null || val === undefined) return 0;
    let s = String(val).trim();
    if (s === '') return 0;

    // Eliminar signo $, espacios comunes, no-breaking spaces y cualquier carácter no numérico salvo punto, coma y guión
    s = s.replace(/[^\d,\.-]/g, '');
    if (s === '') return 0;

    // Si contiene punto y coma: puntos son miles, coma es decimal (ej. "1.250.500,50")
    if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) {
        s = s.replace(/\./g, '').replace(',', '.');
    } else if (s.indexOf(',') !== -1) {
        // Solo coma: es decimal (ej. "1250500,50" o "53455,5")
        s = s.replace(',', '.');
    } else if (s.indexOf('.') !== -1) {
        // Solo punto: si tiene más de un punto ("1.000.000") son miles
        if ((s.match(/\./g) || []).length > 1) {
            s = s.replace(/\./g, '');
        } else if (/^\d{1,3}\.\d{3}$/.test(s)) {
            // Formato miles argentino con un solo punto (ej. "53.455")
            s = s.replace(/\./g, '');
        }
    }

    const num = parseFloat(s);
    return isNaN(num) ? 0 : num;
}

// Exponer en window para interoperabilidad global
window.formatMoney = formatMoney;
window.parseMoney = parseMoney;

// Manejo de UX de edición cómoda para inputs monetarios:
// En focus: muestra el número limpio sin $ ni puntos de miles para tipeo ágil
// En blur: muestra el formato monetario completo ($ 53.455 / $ 1.250.500,50)
document.addEventListener('focusin', function (e) {
    const target = e.target;
    if (!target || !target.matches) return;
    if (target.matches('.money-editable, .comp-pu, #tot_subtotal, [id^="pu_base_"], #m_precio_unitario, [id^="pu_"]:not([readonly])')) {
        if (target.readOnly) return;
        const raw = parseMoney(target.value);
        if (raw === 0 && (target.value.trim() === '$ 0' || target.value.trim() === '0')) {
            target.value = '';
        } else {
            target.value = (Math.abs(raw - Math.round(raw)) < 0.001) ? String(Math.round(raw)) : String(raw);
        }
        target.select();
    }
});

document.addEventListener('focusout', function (e) {
    const target = e.target;
    if (!target || !target.matches) return;
    if (target.matches('.money-editable, .comp-pu, #tot_subtotal, [id^="pu_base_"], #m_precio_unitario, [id^="pu_"]:not([readonly])')) {
        if (target.readOnly) return;
        const raw = parseMoney(target.value);
        target.value = formatMoney(raw);
    }
});

function showToast(msg, isError = false) {
    const toast = document.getElementById('toast');
    const toastText = document.getElementById('toast-text');
    toastText.textContent = msg;
    toast.style.background = isError ? '#f43f5e' : '#10b981';
    toast.style.display = 'flex';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 3500);
}

function agregarAccesorio(tipologiaIdx) {
    const list = document.getElementById('acc_list_' + tipologiaIdx);
    const chip = document.createElement('div');
    chip.className = 'acc-chip';
    chip.innerHTML = `
        <input type="text" name="tipologia[${tipologiaIdx}][accesorios][]" value="" placeholder="Nuevo accesorio" autofocus>
        <button type="button" class="btn-del-acc" onclick="eliminarAccesorio(this)">&times;</button>
    `;
    // Insert before the "+ Agregar" button
    list.insertBefore(chip, list.lastElementChild);
    const input = chip.querySelector('input');
    if (input) input.focus();
}

function eliminarAccesorio(btn) {
    const chip = btn.closest('.acc-chip');
    if (chip) chip.remove();
}

function agregarCampoCustom(tIdx) {
    if (typeof IS_CONFIRMADO !== 'undefined' && IS_CONFIRMADO) return;
    const container = document.getElementById('custom_fields_container_' + tIdx);
    if (!container) return;

    const cfIdx = 'cf_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
    const row = document.createElement('div');
    row.className = 'campo-custom-row';
    row.id = `cf_row_${tIdx}_${cfIdx}`;
    row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr auto; gap:8px; align-items:center;';
    row.innerHTML = `
        <input type="text" class="field-input campo-custom-nom" placeholder="Nombre (ej. Terminación)" value="" style="font-size:11.5px; height:28px;" autofocus>
        <input type="text" class="field-input campo-custom-val" placeholder="Valor (ej. Pulido brillante)" value="" style="font-size:11.5px; height:28px;">
        <button type="button" onclick="eliminarCampoCustom(this)" title="Eliminar campo" style="background:none; border:none; color:#ef4444; font-size:16px; font-weight:bold; cursor:pointer; padding:0 4px; line-height:1;">&times;</button>
    `;
    container.appendChild(row);
    const input = row.querySelector('input');
    if (input) input.focus();
}

function eliminarCampoCustom(btn) {
    if (typeof IS_CONFIRMADO !== 'undefined' && IS_CONFIRMADO) return;
    const row = btn.closest('.campo-custom-row');
    if (row) row.remove();
}

function recalcularComponentes(tIdx) {
    const card = document.querySelector(`.tipologia-card[data-idx="${tIdx}"]`);
    if (!card) return;
    const catInput = card.querySelector(`input[name="tipologia[${tIdx}][categoria_item]"]`);
    const cat = catInput ? catInput.value : 'abertura';
    const cantInput = document.getElementById('cant_' + tIdx);
    const cantTip = cantInput ? (parseFloat(cantInput.value) || 1) : 1;

    let sumAccPU = 0;
    const rows = card.querySelectorAll('tr.comp-row');
    rows.forEach(row => {
        const delInput = row.querySelector('input[id^="comp_del_"]');
        const isDel = delInput && delInput.value === '1';
        const cantItem = parseFloat(row.querySelector('.comp-cant')?.value) || 0;
        const pu = parseMoney(row.querySelector('.comp-pu')?.value) || 0;
        const impUnitario = cantItem * pu;
        const subtotal = isDel ? 0 : (impUnitario * cantTip);

        const subSpan = row.querySelector('.comp-subtotal');
        if (subSpan) {
            subSpan.textContent = formatMoney(subtotal);
        }
        const subHidden = row.querySelector('input[id^="comp_sub_val_"]');
        if (subHidden) {
            subHidden.value = subtotal.toFixed(2);
        }

        if (!isDel) {
            sumAccPU += impUnitario;
        }
    });

    const hasBaseRows = card.querySelectorAll('#base_body_' + tIdx + ' tr.comp-row').length > 0;
    const usaPrecioBaseDirecto = (cat !== 'abertura' || !hasBaseRows);
    const puBaseInput = document.getElementById('pu_base_' + tIdx);
    let basePU = 0;
    if (usaPrecioBaseDirecto) {
        basePU = puBaseInput ? (parseMoney(puBaseInput.value) || 0) : 0;
    }

    const totalPU = usaPrecioBaseDirecto ? (basePU + sumAccPU) : sumAccPU;

    const puInput = document.getElementById('pu_' + tIdx);
    const ptInput = document.getElementById('pt_' + tIdx);
    if (puInput) {
        if (puInput.readOnly || document.activeElement !== puInput) {
            puInput.value = formatMoney(totalPU);
        }
    }
    if (ptInput) {
        ptInput.value = formatMoney(totalPU * cantTip);
    }

    recalcularSubtotalDesdeTipologias();
}

function recalcularSubtotalDesdeTipologias() {
    let sumTotal = 0;
    let hasAny = false;
    document.querySelectorAll('.tipologia-card[data-idx]').forEach(card => {
        if (card.classList.contains('tipologia-card-deleted')) {
            return;
        }
        const idx = card.dataset.idx;
        const ptInput = document.getElementById('pt_' + idx);
        if (ptInput) {
            const val = parseMoney(ptInput.value);
            if (!isNaN(val) && val > 0) {
                sumTotal += val;
                hasAny = true;
            }
        }
    });

    if (hasAny && sumTotal > 0) {
        const subInput = document.getElementById('tot_subtotal');
        if (subInput) {
            const currentSub = parseMoney(subInput.value);
            // Cuando exista un precio manual (> 0), no reemplazarlo automáticamente por la suma de artículos.
            // Solamente se calcula desde los ítems si el subtotal está en 0 o vacío, o cuando el usuario pulse explícitamente «Sumar desde ítems».
            if (isNaN(currentSub) || currentSub <= 0) {
                const esOrigenCotizador = (window.PresupuestoApp?.origen === 'cotizador');
                const subFinal = esOrigenCotizador ? (Math.round(sumTotal * 100) / 100) : Math.ceil(sumTotal);
                subInput.value = formatMoney(subFinal);
                recalcularTotalesGlobal();
            }
        }
    }
    return { sumTotal, hasAny };
}

function toggleEliminarComponente(tIdx, cIdx) {
    if (IS_CONFIRMADO) {
        showToast('No se puede modificar un presupuesto confirmado.', true);
        return;
    }
    const delInput = document.getElementById(`comp_del_${tIdx}_${cIdx}`);
    const row = document.getElementById(`comp_row_${tIdx}_${cIdx}`);
    const btn = document.getElementById(`btn_toggle_comp_${tIdx}_${cIdx}`);
    if (!delInput || !row) return;

    if (String(cIdx).startsWith('m_')) {
        row.remove();
        recalcularComponentes(tIdx);
        return;
    }

    if (delInput.value === '1') {
        // Restaurar
        delInput.value = '0';
        row.style.opacity = '1';
        row.style.textDecoration = 'none';
        row.classList.remove('comp-row-deleted');
        if (btn) {
            btn.innerHTML = '&times; Eliminar';
            btn.style.color = '#ef4444';
            btn.title = 'Eliminar accesorio';
        }
    } else {
        // Eliminar
        delInput.value = '1';
        row.style.opacity = '0.45';
        row.style.textDecoration = 'line-through';
        row.classList.add('comp-row-deleted');
        if (btn) {
            btn.innerHTML = '&#8617; Restaurar';
            btn.style.color = 'var(--accent-green)';
            btn.title = 'Restaurar accesorio';
        }
    }

    recalcularComponentes(tIdx);
}

function agregarFilaAccesorio(tIdx) {
    if (IS_CONFIRMADO) {
        showToast('No se puede modificar un presupuesto confirmado.', true);
        return;
    }
    const body = document.getElementById('acc_body_' + tIdx);
    if (!body) return;

    const cIdx = 'm_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
    const tr = document.createElement('tr');
    tr.className = 'comp-row';
    tr.id = `comp_row_${tIdx}_${cIdx}`;
    tr.dataset.tidx = tIdx;
    tr.dataset.cidx = cIdx;
    tr.innerHTML = `
        <td style="padding:5px 6px;">
            <input type="hidden" name="tipologia[${tIdx}][componentes][${cIdx}][origen]" value="manual">
            <input type="hidden" name="tipologia[${tIdx}][componentes][${cIdx}][subtotal_original]" value="">
            <input type="hidden" name="tipologia[${tIdx}][componentes][${cIdx}][eliminado]" id="comp_del_${tIdx}_${cIdx}" value="0">
            <div style="display:flex; flex-direction:column; gap:2px;">
                <input type="text" name="tipologia[${tIdx}][componentes][${cIdx}][nombre]" value="" class="field-input" style="padding:4px 8px; font-size:12px;" placeholder="Nombre accesorio (ej. Manija, Premarco)" oninput="recalcularComponentes(${tIdx})">
                <input type="text" name="tipologia[${tIdx}][componentes][${cIdx}][descripcion]" value="" class="field-input" style="padding:2px 8px; font-size:11px; color:var(--text-dim);" placeholder="Descripción / Detalle opcional">
            </div>
        </td>
        <td style="padding:5px 6px; text-align:center;">
            <input type="number" step="0.1" min="0.1" name="tipologia[${tIdx}][componentes][${cIdx}][cantidad_por_item]" value="1" class="field-input mono comp-cant" style="padding:4px 6px; font-size:12px; text-align:center;" oninput="recalcularComponentes(${tIdx})">
        </td>
        <td style="padding:5px 6px; text-align:right;">
            <input type="text" inputmode="decimal" name="tipologia[${tIdx}][componentes][${cIdx}][precio_unitario]" value="$ 0" class="field-input mono comp-pu money-editable" style="padding:4px 6px; font-size:12px; text-align:right;" oninput="recalcularComponentes(${tIdx})">
        </td>
        <td style="padding:5px 6px; text-align:right; font-family:'JetBrains Mono',monospace;">
            <span class="comp-subtotal" id="comp_sub_${tIdx}_${cIdx}" style="font-weight:600; color:var(--text-primary);">$ 0</span>
            <input type="hidden" name="tipologia[${tIdx}][componentes][${cIdx}][subtotal]" id="comp_sub_val_${tIdx}_${cIdx}" value="0">
        </td>
        <td style="padding:5px 6px; text-align:center;">
            <button type="button" class="btn-toggle-comp" id="btn_toggle_comp_${tIdx}_${cIdx}" onclick="toggleEliminarComponente(${tIdx}, '${cIdx}')" title="Eliminar accesorio" style="background:none; border:none; cursor:pointer; color:#ef4444; font-size:12px; font-weight:600; padding:3px 6px;">
                &times; Eliminar
            </button>
        </td>
    `;
    body.appendChild(tr);

    const firstInput = tr.querySelector('input[type="text"]');
    if (firstInput) firstInput.focus();

    recalcularComponentes(tIdx);
}
const agregarFilaComponente = agregarFilaAccesorio;

function recalcularFila(idx) {
    const card = document.querySelector(`.tipologia-card[data-idx="${idx}"]`);
    if (card) {
        const catInput = card.querySelector(`input[name="tipologia[${idx}][categoria_item]"]`);
        const cat = catInput ? catInput.value : 'abertura';
        const hasRows = card.querySelectorAll('tr.comp-row').length > 0;
        if (hasRows || cat !== 'abertura') {
            recalcularComponentes(idx);
            return;
        }
    }
    const cantInput = document.getElementById('cant_' + idx);
    const puInput = document.getElementById('pu_' + idx);
    const ptInput = document.getElementById('pt_' + idx);

    if (cantInput && puInput && ptInput) {
        const cant = parseFloat(cantInput.value) || 0;
        const pu = parseMoney(puInput.value) || 0;
        ptInput.value = formatMoney(cant * pu);
        recalcularSubtotalDesdeTipologias();
    }
}

function sumarDesdeItems() {
    let sumTotal = 0;
    let hasAnyPrice = false;
    document.querySelectorAll('.tipologia-card[data-idx]').forEach(card => {
        if (card.classList.contains('tipologia-card-deleted')) {
            return;
        }
        const idx = card.dataset.idx;
        const ptInput = document.getElementById('pt_' + idx);
        if (ptInput) {
            const val = parseMoney(ptInput.value);
            if (!isNaN(val) && val > 0) {
                sumTotal += val;
                hasAnyPrice = true;
            }
        }
    });

    if (!hasAnyPrice || sumTotal <= 0) {
        showToast('Ningún ítem tiene precio asignado todavía. Se conserva el subtotal vigente.', true);
        return;
    }

    const subInput = document.getElementById('tot_subtotal');
    if (subInput) {
        const esOrigenCotizador = (window.PresupuestoApp?.origen === 'cotizador');
        const subCalc = esOrigenCotizador ? (Math.round(sumTotal * 100) / 100) : Math.ceil(sumTotal);
        subInput.value = formatMoney(subCalc);
        recalcularTotalesGlobal();
        showToast('Subtotal sustituido por la suma de ítems: ' + formatMoney(subCalc));
    }
}

function recalcularTotalesGlobal() {
    const esOrigenCotizador = (window.PresupuestoApp?.origen === 'cotizador');
    const rawSubtotal = parseMoney(document.getElementById('tot_subtotal')?.value) || 0;
    // En Cotizador se preservan 2 decimales exactos; en WinProject/Manual aplica CEIL al peso entero
    const subtotal = esOrigenCotizador ? (Math.round(rawSubtotal * 100) / 100) : Math.ceil(rawSubtotal);
    const condSelect = document.getElementById('tot_iva_condicion');
    const condIva = condSelect ? condSelect.value : 'Consumidor final';

    // Parseo explícito de alícuota distinguiendo 0 de vacío / inválido
    const alicuotaEl = document.getElementById('tot_alicuota');
    let alicuota = 0.21;
    if (alicuotaEl) {
        const val = alicuotaEl.value;
        if (val !== '' && val !== null && !isNaN(Number(val))) {
            alicuota = parseFloat(val);
        }
    }

    const colAlicuota = document.getElementById('col_alicuota');
    const colCondicion = document.getElementById('col_condicion');
    const colDescuento = document.getElementById('col_descuento_efectivo');
    const totDescuentoInput = document.getElementById('tot_descuento_efectivo');
    const rowIva = document.getElementById('row_iva_calculado');
    const rowDescuento = document.getElementById('row_descuento_calculado');
    const totAlicuotaInput = document.getElementById('tot_alicuota');

    const esPlusIva = (condIva === '+ IVA');
    const esConsumidorFinal = (condIva === 'Consumidor final');

    let iva = 0;
    let descuentoMonto = 0;
    let total = subtotal;

    let descPorc = 0;
    if (totDescuentoInput) {
        const rawDesc = totDescuentoInput.value;
        if (rawDesc !== '' && rawDesc !== null && !isNaN(Number(rawDesc))) {
            descPorc = Math.max(0, Math.min(100, parseFloat(rawDesc)));
        }
    }

    if (esOrigenCotizador) {
        if (colCondicion) colCondicion.style.gridColumn = '';
        if (colDescuento) colDescuento.style.display = '';
        if (totDescuentoInput) totDescuentoInput.disabled = false;
        if (rowDescuento) rowDescuento.style.display = 'flex';

        descuentoMonto = (descPorc > 0) ? (Math.round(subtotal * (descPorc / 100) * 100) / 100) : 0;
        const baseImponible = Math.max(0, Math.round((subtotal - descuentoMonto) * 100) / 100);

        if (esPlusIva) {
            if (colAlicuota) colAlicuota.style.display = '';
            if (rowIva) rowIva.style.display = 'flex';
            if (totAlicuotaInput) totAlicuotaInput.disabled = false;

            iva = Math.round(baseImponible * alicuota * 100) / 100;
            total = Math.round((baseImponible + iva) * 100) / 100;
        } else {
            if (colAlicuota) colAlicuota.style.display = 'none';
            if (rowIva) rowIva.style.display = 'none';
            if (totAlicuotaInput) totAlicuotaInput.disabled = true;

            iva = 0;
            total = baseImponible;
        }
    } else if (esPlusIva) {
        if (colAlicuota) colAlicuota.style.display = '';
        if (colDescuento) {
            colDescuento.style.display = 'none';
            if (totDescuentoInput) {
                totDescuentoInput.value = '0';
                totDescuentoInput.disabled = true;
            }
        }
        if (colCondicion) colCondicion.style.gridColumn = '';
        if (rowIva) rowIva.style.display = 'flex';
        if (rowDescuento) rowDescuento.style.display = 'none';
        if (totAlicuotaInput) totAlicuotaInput.disabled = false;

        iva = Math.round(subtotal * alicuota * 100) / 100;
        total = Math.ceil(subtotal + iva);
    } else if (esConsumidorFinal) {
        if (colAlicuota) colAlicuota.style.display = 'none';
        if (colDescuento) colDescuento.style.display = '';
        if (colCondicion) colCondicion.style.gridColumn = '';
        if (rowIva) rowIva.style.display = 'none';
        if (rowDescuento) rowDescuento.style.display = 'flex';
        if (totAlicuotaInput) totAlicuotaInput.disabled = true;
        if (totDescuentoInput) totDescuentoInput.disabled = false;

        iva = 0;
        const baseCf = Math.ceil(subtotal * 1.21);

        if (descPorc > 0) {
            descuentoMonto = Math.round(baseCf * (descPorc / 100) * 100) / 100;
            total = Math.ceil(baseCf - descuentoMonto);
        } else {
            descuentoMonto = 0;
            total = baseCf;
        }
    } else {
        if (colAlicuota) colAlicuota.style.display = 'none';
        if (colDescuento) {
            colDescuento.style.display = 'none';
            if (totDescuentoInput) {
                totDescuentoInput.value = '0';
                totDescuentoInput.disabled = true;
            }
        }
        if (colCondicion) colCondicion.style.gridColumn = '1 / -1';
        if (rowIva) rowIva.style.display = 'none';
        if (rowDescuento) rowDescuento.style.display = 'none';
        if (totAlicuotaInput) totAlicuotaInput.disabled = true;

        iva = 0;
        total = subtotal;
    }

    const dispIva = document.getElementById('disp_iva');
    if (dispIva) {
        dispIva.textContent = formatMoney(iva);
    }

    const dispDescuento = document.getElementById('disp_descuento');
    if (dispDescuento) {
        dispDescuento.textContent = (descuentoMonto > 0 ? '-' : '') + formatMoney(descuentoMonto);
    }

    const dispTotal = document.getElementById('disp_total');
    if (dispTotal) {
        dispTotal.textContent = formatMoney(total);
    }
}

function getFormData() {
    const form = document.getElementById('editorForm');
    const tipologias = {};

    // Recolectar tipologías activas
    document.querySelectorAll('.tipologia-card[data-idx]').forEach(card => {
        const idx = card.dataset.idx;
        const codigo = card.querySelector(`input[name="tipologia[${idx}][codigo]"]`)?.value ?? null;
        const cant = parseInt(card.querySelector(`input[name="tipologia[${idx}][cantidad]"]`)?.value ?? '1', 10);
        const tipo = card.querySelector(`input[name="tipologia[${idx}][tipo_abertura]"]`)?.value ?? null;
        const hojas = card.querySelector(`input[name="tipologia[${idx}][cantidad_hojas]"]`)?.value ?? null;
        const ancho = card.querySelector(`input[name="tipologia[${idx}][ancho]"]`)?.value ?? null;
        const alto = card.querySelector(`input[name="tipologia[${idx}][alto]"]`)?.value ?? null;
        const linea = card.querySelector(`input[name="tipologia[${idx}][linea]"]`)?.value ?? null;
        const color = card.querySelector(`input[name="tipologia[${idx}][color]"]`)?.value ?? null;
        const vidrio = card.querySelector(`input[name="tipologia[${idx}][vidrio]"]`)?.value ?? null;
        const pu = card.querySelector(`input[name="tipologia[${idx}][precio_unitario]"]`)?.value ?? null;
        const pt = card.querySelector(`input[name="tipologia[${idx}][precio_total]"]`)?.value ?? null;
        const categoriaItem = card.querySelector(`input[name="tipologia[${idx}][categoria_item]"]`)?.value ?? 'abertura';
        const tipoItem = card.querySelector(`input[name="tipologia[${idx}][tipo_item]"]`)?.value ?? null;
        const espesor = card.querySelector(`input[name="tipologia[${idx}][espesor]"]`)?.value ?? null;
        const terminacion = card.querySelector(`input[name="tipologia[${idx}][terminacion]"]`)?.value ?? null;
        const puBaseInput = card.querySelector(`input[name="tipologia[${idx}][precio_unitario_base]"]`);
        const puBase = puBaseInput ? (parseMoney(puBaseInput.value) || 0) : null;
        const obsItem = card.querySelector(`textarea[name="tipologia[${idx}][observaciones]"]`)?.value ?? null;

        const camposCustom = [];
        card.querySelectorAll('.campo-custom-row').forEach(cRow => {
            const nom = cRow.querySelector('input.campo-custom-nom')?.value.trim();
            const val = cRow.querySelector('input.campo-custom-val')?.value.trim();
            if (nom || val) {
                camposCustom.push({ nombre: nom || '', valor: val || '' });
            }
        });

        // Recolectar componentes
        const componentes = [];
        card.querySelectorAll('tr.comp-row').forEach(row => {
            const nomInput = row.querySelector(`input[name^="tipologia[${idx}][componentes]"][name$="[nombre]"]`);
            const nombre = nomInput ? nomInput.value.trim() : '';
            if (nombre === '') return;

            const descInput = row.querySelector(`input[name^="tipologia[${idx}][componentes]"][name$="[descripcion]"]`);
            const cantInput = row.querySelector('.comp-cant');
            const puInput = row.querySelector('.comp-pu');
            const origInput = row.querySelector(`input[name^="tipologia[${idx}][componentes]"][name$="[subtotal_original]"]`);
            const subInput = row.querySelector(`input[id^="comp_sub_val_"]`);
            const origenInput = row.querySelector(`input[name^="tipologia[${idx}][componentes]"][name$="[origen]"]`);
            const delInput = row.querySelector(`input[id^="comp_del_"]`);

            const cantItem = cantInput ? (parseFloat(cantInput.value) || 1) : 1;
            const puVal = puInput ? (parseMoney(puInput.value) || 0) : 0;
            const subOrigVal = origInput ? origInput.value : '';
            const subOrig = (subOrigVal !== '' && subOrigVal !== null && !isNaN(parseFloat(subOrigVal))) ? parseFloat(subOrigVal) : null;
            const subVal = subInput ? (parseMoney(subInput.value) || 0) : (cantItem * puVal * cant);
            const origen = origenInput ? origenInput.value : 'manual';
            const del = delInput ? (delInput.value === '1') : false;

            componentes.push({
                nombre: nombre,
                descripcion: (descInput && descInput.value.trim() !== '') ? descInput.value.trim() : null,
                cantidad_por_item: cantItem,
                precio_unitario: puVal,
                subtotal_original: subOrig,
                subtotal: subVal,
                origen: origen,
                eliminado: del
            });
        });

        const accesorios = [];
        card.querySelectorAll(`input[name="tipologia[${idx}][accesorios][]"]`).forEach(accInput => {
            const v = accInput.value.trim();
            if (v !== '') accesorios.push(v);
        });

        tipologias[idx] = {
            codigo: codigo,
            cantidad: cant,
            tipo_abertura: tipo,
            cantidad_hojas: hojas ? parseInt(hojas, 10) : null,
            ancho: ancho,
            alto: alto,
            linea: linea,
            color: color,
            vidrio: vidrio,
            categoria_item: categoriaItem,
            tipo_item: (categoriaItem === 'servicio' && (tipoItem === null || tipoItem === '')) ? tipo : tipoItem,
            espesor: espesor,
            terminacion: terminacion,
            observaciones: obsItem,
            campos_custom: camposCustom,
            precio_unitario_base: puBase,
            precio_unitario: (pu && pu !== '') ? parseMoney(pu) : null,
            precio_total: (pt && pt !== '') ? parseMoney(pt) : null,
            componentes: componentes,
            accesorios: accesorios,
            eliminado: false
        };
    });

    // Recolectar tipologías eliminadas
    document.querySelectorAll('.deleted-item-row[data-idx]').forEach(row => {
        const idx = row.dataset.idx;
        tipologias[idx] = {
            eliminado: true
        };
    });

    const obsText = document.getElementById('cond_observaciones').value;
    const observaciones = obsText.split('\n').map(s => s.trim()).filter(s => s !== '');

    return {
        cliente_nombre: document.getElementById('cliente_nombre').value,
        obra_nombre: document.getElementById('obra_nombre').value,
        obra_etapa: document.getElementById('obra_etapa').value,
        fecha: document.getElementById('presupuesto_fecha').value,
        tipologias: tipologias,
        totales: (function() {
            const condVal = document.getElementById('tot_iva_condicion')?.value || 'Consumidor final';
            const alicEl = document.getElementById('tot_alicuota');
            let alicVal = 0.21;
            if (alicEl && alicEl.value !== '' && alicEl.value !== null && !isNaN(Number(alicEl.value))) {
                alicVal = parseFloat(alicEl.value);
            }
            const descEl = document.getElementById('tot_descuento_efectivo');
            let descVal = 0;
            if (descEl && descEl.value !== '' && descEl.value !== null && !isNaN(Number(descEl.value))) {
                descVal = Math.max(0, Math.min(100, parseFloat(descEl.value)));
            }
            const esOrigenCotizador = (window.PresupuestoApp?.origen === 'cotizador');
            const rawSub = parseMoney(document.getElementById('tot_subtotal')?.value) || 0;
            return {
                subtotal: esOrigenCotizador ? (Math.round(rawSub * 100) / 100) : Math.ceil(rawSub),
                iva_condicion: condVal,
                alicuota_iva: alicVal,
                descuento_efectivo_porcentaje: (condVal === 'Consumidor final' || esOrigenCotizador) ? descVal : 0
            };
        })(),
        condiciones: {
            anticipo: document.getElementById('cond_anticipo').value,
            saldo: document.getElementById('cond_saldo').value,
            plazo_entrega: document.getElementById('cond_plazo_entrega').value,
            validez: document.getElementById('cond_validez').value,
            clausula_ajuste: document.getElementById('cond_clausula_ajuste').value,
            observaciones: observaciones
        }
    };
}

async function requestJson(url, options = {}) {
    options = options || {};
    options.headers = options.headers || {};

    const csrfToken = window.CSRF_TOKEN
        || window.PresupuestoApp?.csrfToken
        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_csrf_token"]')?.value
        || '';

    const hasCsrfHeader = Object.keys(options.headers).some(k => k.toLowerCase() === 'x-csrf-token');
    if (csrfToken && !hasCsrfHeader) {
        options.headers['X-CSRF-TOKEN'] = csrfToken;
    }
    const methodUpper = String(options.method || 'GET').toUpperCase();
    if (csrfToken && methodUpper !== 'GET' && methodUpper !== 'HEAD') {
        if (typeof FormData !== 'undefined' && options.body instanceof FormData) {
            if (!options.body.has('_csrf_token')) {
                options.body.append('_csrf_token', csrfToken);
            }
        } else if (typeof options.body === 'string') {
            const ct = String(options.headers['Content-Type'] || options.headers['content-type'] || '');
            if (ct.toLowerCase().includes('application/json') || options.body.trim().startsWith('{')) {
                try {
                    const parsedBody = JSON.parse(options.body);
                    if (parsedBody && typeof parsedBody === 'object' && !Array.isArray(parsedBody)) {
                        if (!parsedBody._csrf_token) parsedBody._csrf_token = csrfToken;
                        if (!parsedBody.csrf_token) parsedBody.csrf_token = csrfToken;
                        options.body = JSON.stringify(parsedBody);
                    }
                } catch (_) {
                    // Mantener body original si no es JSON válido
                }
            }
        } else if (options.body === undefined || options.body === null) {
            if (!options.headers['Content-Type'] && !options.headers['content-type']) {
                options.headers['Content-Type'] = 'application/json';
            }
            options.body = JSON.stringify({
                _csrf_token: csrfToken,
                csrf_token: csrfToken
            });
        }
    }
    if (!options.headers['X-Requested-With']) {
        options.headers['X-Requested-With'] = 'XMLHttpRequest';
    }
    if (!options.headers['Accept']) {
        options.headers['Accept'] = 'application/json';
    }

    let res;
    try {
        res = await fetch(url, options);
    } catch (networkErr) {
        // Fallo real de conexión a la red
        showToast('Error de comunicación con el servidor', true);
        throw networkErr;
    }

    let data;
    try {
        data = await res.json();
    } catch (parseErr) {
        showToast('Error de respuesta del servidor (HTTP ' + res.status + ')', true);
        throw parseErr;
    }

    if (!data.ok || !res.ok) {
        const errorMsg = data.error || ('Error del servidor (HTTP ' + res.status + ')');
        showToast(errorMsg, true);
        const err = new Error(errorMsg);
        err.data = data;
        err.status = res.status;
        throw err;
    }

    return data;
}

async function guardarPresupuesto() {
    if (IS_CONFIRMADO) {
        showToast('Presupuesto confirmado. El documento se encuentra cerrado para edición.', true);
        return;
    }

    const data = getFormData();
    const saveBtn = document.getElementById('btn-save-sticky');
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = 'Guardando...';
    }

    try {
        const json = await requestJson(SAVE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        });

        showToast(json.message || '¡Cambios guardados con éxito!');
        setTimeout(() => {
            window.location.reload();
        }, 600);
    } catch (err) {
        // Error toast already displayed by requestJson
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Guardar cambios';
        }
    }
}

let modalResolveHandler = null;

function solicitarConfirmacion({ titulo, mensaje, detalle = '', textoConfirmar = 'Confirmar', tipo = 'danger' }) {
    return new Promise((resolve) => {
        modalResolveHandler = resolve;
        const overlay = document.getElementById('confirmModalOverlay');
        const titleEl = document.getElementById('confirmModalTitle');
        const msgEl = document.getElementById('confirmModalMessage');
        const detailEl = document.getElementById('confirmModalDetail');
        const okBtn = document.getElementById('btnConfirmOk');
        const iconEl = document.getElementById('confirmModalIcon');

        titleEl.textContent = titulo;
        msgEl.textContent = mensaje;
        if (detalle && detalle.trim() !== '') {
            detailEl.textContent = detalle;
            detailEl.style.display = 'block';
        } else {
            detailEl.style.display = 'none';
        }

        okBtn.textContent = textoConfirmar;
        okBtn.className = 'btn-modal-confirm ' + tipo;
        iconEl.className = 'confirm-modal-icon ' + tipo;

        if (tipo === 'danger') {
            iconEl.innerHTML = '<svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
        } else if (tipo === 'success') {
            iconEl.innerHTML = '<svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        } else {
            iconEl.innerHTML = '<svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
        }

        overlay.style.display = 'flex';
        okBtn.focus();
    });
}

function cerrarModalConfirmacion(resultado) {
    const overlay = document.getElementById('confirmModalOverlay');
    if (overlay) overlay.style.display = 'none';
    if (typeof modalResolveHandler === 'function') {
        const handler = modalResolveHandler;
        modalResolveHandler = null;
        handler(resultado);
    }
}

document.getElementById('btnConfirmCancel')?.addEventListener('click', () => cerrarModalConfirmacion(false));
document.getElementById('btnConfirmOk')?.addEventListener('click', () => cerrarModalConfirmacion(true));
document.getElementById('confirmModalOverlay')?.addEventListener('click', (e) => {
    if (e.target.id === 'confirmModalOverlay') {
        cerrarModalConfirmacion(false);
    }
});
window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const overlay = document.getElementById('confirmModalOverlay');
        if (overlay && overlay.style.display === 'flex') {
            cerrarModalConfirmacion(false);
        }
    }
});

async function restaurarImportado() {
    const confirmado = await solicitarConfirmacion({
        titulo: 'Restaurar datos importados',
        mensaje: '¿Estás seguro de que deseas restaurar todos los valores originales importados desde el Excel?',
        detalle: 'Se perderán las modificaciones manuales que no hayan sido respaldadas y se restablecerán los ítems, dimensiones y condiciones originales del archivo.',
        textoConfirmar: 'Restaurar datos',
        tipo: 'warning'
    });

    if (!confirmado) {
        return;
    }

    try {
        const json = await requestJson(RESTORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        showToast(json.message || 'Presupuesto restaurado a valores originales de Excel.');
        setTimeout(() => {
            window.location.reload();
        }, 600);
    } catch (e) {
        // Handled by requestJson
    }
}

async function restaurarTipologia(idx) {
    const card = document.querySelector(`.tipologia-card[data-idx="${idx}"]`);
    const codigo = card?.querySelector('.tipologia-code-badge')?.textContent?.trim() || `Ítem #${idx + 1}`;
    const confirmado = await solicitarConfirmacion({
        titulo: 'Revertir ítem a valores originales',
        mensaje: `¿Revertir ${codigo} a sus valores originales importados?`,
        detalle: 'Se restablecerán las medidas, cantidad, accesorios y precios importados originalmente para esta tipología.',
        textoConfirmar: 'Revertir ítem',
        tipo: 'warning'
    });

    if (!confirmado) {
        return;
    }

    try {
        const json = await requestJson(SAVE_URL + '&revert_idx=' + idx, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        showToast(json.message || 'Ítem revertido a sus valores originales.');
        setTimeout(() => {
            window.location.reload();
        }, 500);
    } catch (e) {
        // Handled by requestJson
    }
}

async function eliminarTipologia(idx) {
    if (IS_CONFIRMADO) {
        showToast('No se puede modificar un presupuesto confirmado.', true);
        return;
    }

    const card = document.querySelector(`.tipologia-card[data-idx="${idx}"]`);
    const codigo = card?.querySelector('.tipologia-code-badge')?.textContent?.trim() || `Ítem #${idx + 1}`;
    const tipoNombre = card?.querySelector('strong[id^="title-tipo-"]')?.textContent?.trim() || 'este ítem';
    const confirmado = await solicitarConfirmacion({
        titulo: 'Eliminar ítem del presupuesto',
        mensaje: `¿Eliminar ${codigo} (${tipoNombre}) del presupuesto activo?`,
        detalle: 'El ítem dejará de computarse en las cantidades, totales y vistas de impresión, pero sus datos se conservarán y podrá ser restaurado posteriormente.',
        textoConfirmar: 'Eliminar ítem',
        tipo: 'danger'
    });

    if (!confirmado) {
        return;
    }

    try {
        const json = await requestJson(SAVE_URL + '&delete_idx=' + idx, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        showToast(json.message || 'Ítem eliminado con éxito.');
        setTimeout(() => {
            window.location.reload();
        }, 400);
    } catch (e) {
        // Handled by requestJson
    }
}

async function restaurarTipologiaEliminada(idx) {
    if (IS_CONFIRMADO) {
        showToast('No se puede modificar un presupuesto confirmado.', true);
        return;
    }

    const confirmado = await solicitarConfirmacion({
        titulo: 'Restaurar ítem',
        mensaje: '¿Restaurar este ítem al presupuesto activo?',
        detalle: 'El ítem volverá a computarse normalmente en el presupuesto y vistas de impresión.',
        textoConfirmar: 'Restaurar ítem',
        tipo: 'warning'
    });

    if (!confirmado) {
        return;
    }

    try {
        const json = await requestJson(SAVE_URL + '&restore_idx=' + idx, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        showToast(json.message || 'Ítem restaurado con éxito.');
        setTimeout(() => {
            window.location.reload();
        }, 400);
    } catch (e) {
        // Handled by requestJson
    }
}

async function confirmarAlta() {
    if (IS_CONFIRMADO) {
        showToast('El presupuesto ya está confirmado.', true);
        return;
    }

    const confirmado = await solicitarConfirmacion({
        titulo: 'Confirmar alta definitiva',
        mensaje: '¿Confirmar el alta definitiva de este presupuesto en el sistema?',
        detalle: '• El presupuesto se incorporará formalmente al sistema con su fecha y hora oficial de alta.\n• Se dará por concluida la etapa de revisión de importación y quedará cerrado para edición.',
        textoConfirmar: 'Confirmar alta',
        tipo: 'success'
    });

    if (!confirmado) {
        return;
    }

    const btns = [document.getElementById('btn-confirm-top'), document.getElementById('btn-confirm-sticky')].filter(Boolean);
    btns.forEach(b => {
        b.disabled = true;
        b.textContent = 'Confirmando...';
    });

    try {
        const json = await requestJson(CONFIRM_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        showToast(json.message || '¡Alta confirmada con éxito!');
        setTimeout(() => {
            window.location.reload();
        }, 700);
    } catch (err) {
        btns.forEach(b => {
            b.disabled = false;
            b.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Confirmar alta';
        });
    }
}



// GESTIÓN OPERATIVA Y COBRANZA (CONFIRMADOS)
function formatearImporteCobroEsAr(raw) {
    let clean = String(raw || '').replace(/[^\d,]/g, '');
    if (clean === '') return '';

    const commaIdx = clean.indexOf(',');
    let intPart = commaIdx !== -1 ? clean.slice(0, commaIdx) : clean;
    let decPart = commaIdx !== -1 ? clean.slice(commaIdx + 1).replace(/,/g, '').slice(0, 2) : null;

    intPart = intPart.replace(/^0+(?=\d)/, '');
    if (intPart === '' && decPart !== null) {
        intPart = '0';
    }

    const intFormatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return decPart !== null ? (intFormatted + ',' + decPart) : intFormatted;
}

function parsearImporteCobroEsAr(val) {
    const raw = String(val || '').trim();
    if (raw === '' || raw.includes('-')) return 0;

    // Eliminar símbolo $, espacios y separadores de miles (.) y normalizar coma decimal a punto
    const cleaned = raw.replace(/[\$\s\.]/g, '').replace(',', '.');
    if (!/^\d+(?:\.\d{1,2})?$/.test(cleaned)) {
        return 0;
    }

    const num = Number(cleaned);
    return Number.isFinite(num) ? Math.round(num * 100) / 100 : 0;
}

(function initCobroImporteMask() {
    const setup = () => {
        const impInput = document.getElementById('cobro_importe');
        if (!impInput || impInput.dataset.maskBound === '1') return;
        impInput.dataset.maskBound = '1';

        impInput.addEventListener('paste', function (e) {
            const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            // Si pegan un número con punto decimal tipo "1250.50" (sin coma y exactamente 1-2 decimales tras un único punto)
            if (pasted && !pasted.includes(',') && /^\s*\$?\s*\d+\.\d{1,2}\s*$/.test(pasted)) {
                e.preventDefault();
                const normalized = pasted.replace(/[^\d.]/g, '').replace('.', ',');
                impInput.value = formatearImporteCobroEsAr(normalized);
            }
        });

        impInput.addEventListener('input', function () {
            const prevVal = impInput.value;
            const prevPos = impInput.selectionStart ?? prevVal.length;

            // Contar dígitos y comas válidos antes del cursor actual
            let tokensBeforeCursor = 0;
            for (let i = 0; i < prevPos; i++) {
                if (/[\d,]/.test(prevVal[i])) {
                    tokensBeforeCursor++;
                }
            }

            const formatted = formatearImporteCobroEsAr(prevVal);
            if (formatted !== prevVal) {
                impInput.value = formatted;
            }

            // Reposicionar cursor manteniendo la posición lógica relativa
            let newPos = 0;
            let seen = 0;
            while (newPos < formatted.length && seen < tokensBeforeCursor) {
                if (/[\d,]/.test(formatted[newPos])) {
                    seen++;
                }
                newPos++;
            }
            if (typeof impInput.setSelectionRange === 'function') {
                impInput.setSelectionRange(newPos, newPos);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup);
    } else {
        setup();
    }
})();

function prepararCobroSaldo(saldo) {
    const conceptoSelect = document.getElementById('cobro_concepto');
    const importeInput = document.getElementById('cobro_importe');
    const form = document.getElementById('form-nuevo-cobro');

    if (conceptoSelect) conceptoSelect.value = 'saldo';
    if (importeInput) {
        const n = Math.round((Number(saldo) || 0) * 100) / 100;
        const isInt = Math.abs(n - Math.round(n)) < 0.001;
        importeInput.value = n > 0
            ? n.toLocaleString('es-AR', { minimumFractionDigits: isInt ? 0 : 2, maximumFractionDigits: 2 })
            : '';
    }

    if (form) {
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.style.transition = 'all 0.3s ease';
        form.style.borderColor = '#10b981';
        form.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.2)';
        setTimeout(() => {
            form.style.borderColor = '#e2e8f0';
            form.style.boxShadow = 'none';
        }, 1500);
    }
    const medioSelect = document.getElementById('cobro_medio');
    if (medioSelect) medioSelect.focus();
}

async function registrarCobro(e) {
    e.preventDefault();
    const impInput = document.getElementById('cobro_importe');
    const importe = parsearImporteCobroEsAr(impInput ? impInput.value : '');

    if (!Number.isFinite(importe) || importe <= 0) {
        showToast('El importe debe ser mayor a cero.', true);
        return;
    }

    if (importe > (saldoPendienteActual + 0.01)) {
        showToast('El importe excede el saldo pendiente ($ ' + saldoPendienteActual.toLocaleString('es-AR', {minimumFractionDigits: 2}) + '). No se permite sobrepago.', true);
        return;
    }

    const csrfToken = window.CSRF_TOKEN
        || window.PresupuestoApp?.csrfToken
        || document.querySelector('#form-nuevo-cobro input[name="_csrf_token"]')?.value
        || document.querySelector('input[name="_csrf_token"]')?.value
        || '';

    const payload = {
        _csrf_token: csrfToken,
        csrf_token: csrfToken,
        concepto: document.getElementById('cobro_concepto').value,
        importe: importe,
        fecha: document.getElementById('cobro_fecha').value,
        medio_pago: document.getElementById('cobro_medio').value,
        referencia: document.getElementById('cobro_referencia').value.trim() || null,
        observacion: document.getElementById('cobro_observacion').value.trim() || null
    };

    const btn = document.getElementById('btn-registrar-cobro');
    if (btn) { btn.disabled = true; btn.textContent = 'Registrando...'; }

    try {
        const json = await requestJson(OPERATIVA_COBRO_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        showToast(json.message || 'Cobro registrado exitosamente.');
        setTimeout(() => { window.location.reload(); }, 600);
    } catch (err) {
        if (btn) { btn.disabled = false; btn.textContent = 'Registrar Cobro'; }
    }
}

async function eliminarCobro(idCobro) {
    const confirmado = await solicitarConfirmacion({
        titulo: 'Eliminar cobro',
        mensaje: '¿Deseas eliminar este registro de cobro?',
        detalle: 'El importe será restituido inmediatamente al saldo pendiente del presupuesto.',
        textoConfirmar: 'Eliminar cobro',
        tipo: 'danger'
    });

    if (!confirmado) return;

    const csrfToken = window.CSRF_TOKEN
        || window.PresupuestoApp?.csrfToken
        || document.querySelector('#form-nuevo-cobro input[name="_csrf_token"]')?.value
        || document.querySelector('input[name="_csrf_token"]')?.value
        || '';

    try {
        const json = await requestJson(OPERATIVA_ELIMINAR_COBRO_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_cobro: idCobro, _csrf_token: csrfToken, csrf_token: csrfToken })
        });
        showToast(json.message || 'Cobro eliminado exitosamente.');
        setTimeout(() => { window.location.reload(); }, 600);
    } catch (e) {
        // Handled by requestJson
    }
}

/* ==========================================================================
   MODAL AGREGAR ÍTEM MANUAL
   ========================================================================== */
const TIPOLOGIAS_ABERTURAS = [
    'Banderola', 'Corrediza', 'Guillotina', 'Oscilobatiente',
    'Paño Fijo', 'Postigón', 'Proyectante', 'Puerta Curva',
    'Puerta Recta', 'Rebatible Curva', 'Rebatible Recta'
];

function abrirModalAgregarItem() {
    const modal = document.getElementById('modalAgregarItem');
    if (!modal) return;
    const form = document.getElementById('formAgregarItem');
    if (form) {
        form.reset();
    }
    const puInput = document.getElementById('m_precio_unitario');
    if (puInput) puInput.value = '';
    const ptInput = document.getElementById('m_precio_total');
    if (ptInput) ptInput.value = '$ 0';

    modal.style.display = 'flex';
    cambiarCategoriaItem('Banderola');
    const cantInput = document.getElementById('m_cantidad');
    if (cantInput) cantInput.value = '1';
    recalcularModalItem();
}

function cerrarModalAgregarItem() {
    const modal = document.getElementById('modalAgregarItem');
    if (!modal) return;
    modal.style.display = 'none';
}

function cambiarCategoriaItem(cat) {
    const selector = document.getElementById('m_categoria_item');
    if (selector && selector.value !== cat) {
        selector.value = cat;
    }

    const esAbertura = TIPOLOGIAS_ABERTURAS.includes(cat) || cat === 'abertura';

    const fieldGroups = {
        'abertura': ['grp_m_tipo', 'grp_m_linea', 'grp_m_color', 'grp_m_vidrio', 'grp_m_hojas', 'grp_m_medidas'],
        'mosquitero': ['grp_m_tipo', 'grp_m_color', 'grp_m_medidas'],
        'vidrio': ['grp_m_tipo', 'grp_m_espesor', 'grp_m_medidas'],
        'espejo': ['grp_m_tipo', 'grp_m_espesor', 'grp_m_terminacion', 'grp_m_medidas'],
        'mampara': ['grp_m_tipo', 'grp_m_terminacion'],
        'premarco': ['grp_m_tipo', 'grp_m_linea', 'grp_m_color', 'grp_m_medidas'],
        'accesorio': ['grp_m_descripcion'],
        'servicio': ['grp_m_descripcion']
    };

    const allGroups = ['grp_m_tipo', 'grp_m_linea', 'grp_m_color', 'grp_m_vidrio', 'grp_m_hojas', 'grp_m_medidas', 'grp_m_espesor', 'grp_m_terminacion', 'grp_m_descripcion'];
    const active = esAbertura ? fieldGroups['abertura'] : (fieldGroups[cat] || fieldGroups['abertura']);

    allGroups.forEach(grpId => {
        const el = document.getElementById(grpId);
        if (el) {
            el.style.display = active.includes(grpId) ? 'block' : 'none';
        }
    });

    const lblTipo = document.getElementById('lbl_m_tipo');
    if (lblTipo) {
        if (esAbertura) lblTipo.textContent = 'Tipo de Abertura / Detalle *';
        else if (cat === 'mosquitero') lblTipo.textContent = 'Tipo de Mosquitero *';
        else if (cat === 'vidrio') lblTipo.textContent = 'Tipo de Vidrio *';
        else if (cat === 'espejo') lblTipo.textContent = 'Tipo de Espejo / Descripción *';
        else if (cat === 'mampara') lblTipo.textContent = 'Modelo de Mampara / Descripción *';
        else if (cat === 'premarco') lblTipo.textContent = 'Tipo de Premarco / Descripción *';
        else lblTipo.textContent = 'Tipo de Ítem *';
    }

    const tipoInput = document.getElementById('m_tipo');
    if (tipoInput) {
        if (TIPOLOGIAS_ABERTURAS.includes(cat)) {
            if (!tipoInput.value.trim() || TIPOLOGIAS_ABERTURAS.includes(tipoInput.value.trim())) {
                tipoInput.value = cat;
            }
        }
    }

    const lblLinea = document.getElementById('lbl_m_linea');
    if (lblLinea) {
        if (cat === 'premarco') lblLinea.textContent = 'Material / Línea';
        else lblLinea.textContent = 'Línea';
    }

    const lblDesc = document.getElementById('lbl_m_descripcion');
    if (lblDesc) {
        if (cat === 'servicio') lblDesc.textContent = 'Descripción del Servicio *';
        else lblDesc.textContent = 'Descripción del Accesorio *';
    }

    const esquemaImg = document.getElementById('m_esquema_preview');
    const esquemaBox = document.getElementById('m_esquema_preview_box');
    const tipMap = window.PresupuestoApp?.tipologiasImgMap || {};
    const svgMap = window.PresupuestoApp?.svgImgMap || {};

    if (esquemaImg) {
        if (TIPOLOGIAS_ABERTURAS.includes(cat)) {
            esquemaImg.src = tipMap[cat] || ('/assets/img/tipologias/' + encodeURIComponent(cat) + '.png');
            esquemaImg.alt = cat;
            esquemaImg.style.display = 'block';
            if (esquemaBox) esquemaBox.style.display = 'flex';
        } else if (['mosquitero', 'vidrio', 'espejo', 'premarco'].includes(cat)) {
            esquemaImg.src = svgMap[cat] || ('?img=' + encodeURIComponent('Assets/img/' + cat + '.svg'));
            esquemaImg.alt = cat;
            esquemaImg.style.display = 'block';
            if (esquemaBox) esquemaBox.style.display = 'flex';
        } else {
            esquemaImg.style.display = 'none';
            if (esquemaBox) esquemaBox.style.display = 'none';
        }
    }
}

function actualizarTituloTipologia(idx, valor, fallback = '') {
    const titleEl = document.getElementById('title-tipo-' + idx);
    if (!titleEl) return;
    const texto = String(valor || '').trim();
    titleEl.textContent = texto !== '' ? texto : (fallback || 'Ítem');
}

function recalcularModalItem() {
    const cant = parseFloat(document.getElementById('m_cantidad')?.value) || 0;
    const pu = parseMoney(document.getElementById('m_precio_unitario')?.value) || 0;
    const ptInput = document.getElementById('m_precio_total');
    if (ptInput) {
        ptInput.value = formatMoney(cant * pu);
    }
}

async function guardarNuevoItem(e) {
    if (e && e.preventDefault) e.preventDefault();

    const rawCat = document.getElementById('m_categoria_item')?.value || 'Banderola';
    const isAbertura = TIPOLOGIAS_ABERTURAS.includes(rawCat) || rawCat === 'abertura';
    const cat = isAbertura ? 'abertura' : rawCat;
    const tipologiaSeleccionada = TIPOLOGIAS_ABERTURAS.includes(rawCat) ? rawCat : null;

    const cant = parseInt(document.getElementById('m_cantidad')?.value ?? '1', 10);
    const pu = parseMoney(document.getElementById('m_precio_unitario')?.value) || 0;
    const pt = parseMoney(document.getElementById('m_precio_total')?.value) || (cant * pu);

    let tipoItem = '';
    let descripcion = '';

    if (cat === 'accesorio' || cat === 'servicio') {
        descripcion = document.getElementById('m_descripcion')?.value.trim() || '';
        tipoItem = descripcion;
        if (!descripcion) {
            showToast('Debe ingresar la descripción del ' + (cat === 'servicio' ? 'servicio' : 'accesorio'), true);
            return;
        }
    } else {
        tipoItem = document.getElementById('m_tipo')?.value.trim() || '';
        if (!tipoItem && tipologiaSeleccionada) {
            tipoItem = tipologiaSeleccionada;
        }
        descripcion = tipoItem;
        if (!tipoItem) {
            showToast('Debe ingresar el tipo de ítem', true);
            return;
        }
    }

    const ancho = document.getElementById('m_ancho')?.value.trim() || null;
    const alto = document.getElementById('m_alto')?.value.trim() || null;

    if (['abertura', 'mosquitero', 'vidrio', 'espejo', 'premarco'].includes(cat)) {
        if (!ancho || !alto) {
            showToast('Debe ingresar ancho y alto en milímetros', true);
            return;
        }
    }

    const obs = document.getElementById('m_observaciones')?.value.trim() || null;

    let esquema = null;
    if (tipologiaSeleccionada) {
        esquema = 'assets/img/tipologias/' + tipologiaSeleccionada + '.png';
    } else if (['mosquitero', 'vidrio', 'espejo', 'premarco'].includes(cat)) {
        esquema = 'Assets/img/' + cat + '.svg';
    }

    const payload = {
        categoria_item: cat,
        tipo_item: tipoItem,
        tipo_abertura: tipoItem,
        tipologia_nombre: tipologiaSeleccionada,
        esquema: esquema,
        descripcion: descripcion,
        cantidad: cant,
        ancho: ['abertura', 'mosquitero', 'vidrio', 'espejo', 'premarco'].includes(cat) ? ancho : null,
        alto: ['abertura', 'mosquitero', 'vidrio', 'espejo', 'premarco'].includes(cat) ? alto : null,
        linea: document.getElementById('m_linea')?.value.trim() || null,
        color: document.getElementById('m_color')?.value.trim() || null,
        vidrio: document.getElementById('m_vidrio')?.value.trim() || null,
        cantidad_hojas: document.getElementById('m_hojas')?.value ? parseInt(document.getElementById('m_hojas')?.value, 10) : null,
        espesor: document.getElementById('m_espesor')?.value.trim() || null,
        terminacion: document.getElementById('m_terminacion')?.value.trim() || null,
        observaciones: obs,
        precio_unitario: pu,
        precio_total: pt
    };

    const btn = document.getElementById('btn_guardar_nuevo_item');
    if (btn) { btn.disabled = true; btn.textContent = 'Agregando...'; }

    const targetUrl = (typeof ADD_ITEM_URL !== 'undefined' && ADD_ITEM_URL)
        ? ADD_ITEM_URL
        : (window.location.pathname + '?action=add_item');

    try {
        const json = await requestJson(targetUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        showToast(json.message || 'Ítem agregado exitosamente.');
        setTimeout(() => { window.location.reload(); }, 500);
    } catch (err) {
        if (btn) { btn.disabled = false; btn.textContent = '+ Agregar Ítem'; }
    }
}

// Exponer funciones en window para invocaciones inline y compatibilidad global
window.abrirModalAgregarItem = abrirModalAgregarItem;
window.cerrarModalAgregarItem = cerrarModalAgregarItem;
window.cambiarCategoriaItem = cambiarCategoriaItem;
window.recalcularModalItem = recalcularModalItem;
window.guardarNuevoItem = guardarNuevoItem;
window.guardarPresupuesto = guardarPresupuesto;
window.confirmarAlta = confirmarAlta;
window.restaurarImportado = restaurarImportado;
window.restaurarTipologia = restaurarTipologia;
window.eliminarTipologia = eliminarTipologia;
window.restaurarTipologiaEliminada = restaurarTipologiaEliminada;
window.agregarCampoCustom = agregarCampoCustom;
window.eliminarCampoCustom = eliminarCampoCustom;
window.prepararCobroSaldo = prepararCobroSaldo;
window.registrarCobro = registrarCobro;
window.eliminarCobro = eliminarCobro;
window.recalcularTotalesGlobal = recalcularTotalesGlobal;
window.showToast = showToast;

// Inicialización de listeners no obstructivos para los botones de apertura de modal
function initModalAgregarItemEvents() {
    const attachBtns = () => {
        document.querySelectorAll('.btn-abrir-modal-item, #btn-abrir-modal-item-top, #btn-abrir-modal-item-section, #btn-abrir-modal-item-empty').forEach(btn => {
            if (!btn.dataset.hasModalListener) {
                btn.dataset.hasModalListener = 'true';
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    abrirModalAgregarItem();
                });
            }
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachBtns);
    } else {
        attachBtns();
    }
}
initModalAgregarItemEvents();

// Inicialización de eventos y formateo económico para subtotales y condición
function initTotalesEvents() {
    const init = () => {
        const subInput = document.getElementById('tot_subtotal');
        if (subInput) {
            subInput.addEventListener('blur', () => {
                const val = parseMoney(subInput.value);
                if (!isNaN(val)) {
                    const esOrigenCotizador = (window.PresupuestoApp?.origen === 'cotizador');
                    subInput.value = formatMoney(esOrigenCotizador ? (Math.round(val * 100) / 100) : Math.ceil(val));
                    recalcularTotalesGlobal();
                }
            });
        }
        if (document.getElementById('tot_iva_condicion')) {
            recalcularTotalesGlobal();
        }
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
initTotalesEvents();

async function eliminarPresupuestoBorrador(id) {
    if (!id) return;
    const confirmacion = confirm("Esta acción eliminará el presupuesto borrador.\n¿Desea continuar?");
    if (!confirmacion) {
        return;
    }

    try {
        const targetUrl = (typeof ELIMINAR_URL !== 'undefined' && ELIMINAR_URL)
            ? ELIMINAR_URL
            : (window.PresupuestoApp?.eliminarUrl || ((window.BASE_URL || '') + '/presupuestos/' + encodeURIComponent(id) + '/eliminar'));

        const csrfToken = window.CSRF_TOKEN
            || window.PresupuestoApp?.csrfToken
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_csrf_token"]')?.value
            || '';

        const response = await fetch(targetUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                _csrf_token: csrfToken,
                csrf_token: csrfToken
            })
        });
        const data = await response.json();
        if (data.ok || data.success) {
            window.location.href = data.redirect || ((window.BASE_URL || '') + '/presupuestos');
        } else {
            alert(data.error || 'No se pudo eliminar el presupuesto.');
        }
    } catch (err) {
        alert('Error de conexión al eliminar el presupuesto.');
    }
}

async function reabrirPresupuesto(id) {
    if (!id) return;
    const confirmacion = confirm("¿Desea reabrir este presupuesto confirmado a borrador?\nEl presupuesto volverá al estado borrador para permitir su edición y se conservarán todos sus datos.");
    if (!confirmacion) {
        return;
    }

    try {
        const targetUrl = (typeof REABRIR_URL !== 'undefined' && REABRIR_URL)
            ? REABRIR_URL
            : (window.PresupuestoApp?.reabrirUrl || '/presupuestos/' + encodeURIComponent(id) + '/reabrir');

        const csrfToken = window.CSRF_TOKEN
            || window.PresupuestoApp?.csrfToken
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_csrf_token"]')?.value
            || '';

        const response = await fetch(targetUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                _csrf_token: csrfToken,
                csrf_token: csrfToken
            })
        });
        const data = await response.json();
        if (data.ok || data.success) {
            showToast(data.message || 'Presupuesto reabierto a borrador exitosamente.');
            setTimeout(() => {
                window.location.reload();
            }, 350);
        } else {
            alert(data.error || 'No se pudo reabrir el presupuesto.');
        }
    } catch (err) {
        alert('Error de conexión al reabrir el presupuesto.');
    }
}

async function anularPresupuesto(id) {
    if (!id) return;
    const confirmacion = confirm("¿Desea anular este presupuesto confirmado?\nEl presupuesto pasará al estado ANULADO en modo consulta y se conservarán todos sus datos.");
    if (!confirmacion) {
        return;
    }

    try {
        const targetUrl = (typeof ANULAR_URL !== 'undefined' && ANULAR_URL)
            ? ANULAR_URL
            : (window.PresupuestoApp?.anularUrl || '/presupuestos/' + encodeURIComponent(id) + '/anular');

        const csrfToken = window.CSRF_TOKEN
            || window.PresupuestoApp?.csrfToken
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_csrf_token"]')?.value
            || '';

        const response = await fetch(targetUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                _csrf_token: csrfToken,
                csrf_token: csrfToken
            })
        });
        const data = await response.json();
        if (data.ok || data.success) {
            showToast(data.message || 'Presupuesto anulado exitosamente.');
            setTimeout(() => {
                window.location.reload();
            }, 350);
        } else {
            alert(data.error || 'No se pudo anular el presupuesto.');
        }
    } catch (err) {
        alert('Error de conexión al anular el presupuesto.');
    }
}

window.eliminarPresupuestoBorrador = eliminarPresupuestoBorrador;
window.reabrirPresupuesto = reabrirPresupuesto;
window.anularPresupuesto = anularPresupuesto;

// ==========================================
// ADJUNTOS PDF POR PRESUPUESTO
// ==========================================
document.addEventListener('DOMContentLoaded', function () {
    const btnSubir = document.getElementById('btn-subir-ficha-pdf');
    const inputPdf = document.getElementById('input_adjunto_pdf');
    if (!btnSubir || !inputPdf) return;

    btnSubir.addEventListener('click', function () {
        inputPdf.value = '';
        inputPdf.click();
    });

    inputPdf.addEventListener('change', async function () {
        const files = Array.from(inputPdf.files || []);
        if (files.length === 0) return;

        const uploadUrl = window.PresupuestoApp?.uploadAdjuntoUrl;
        if (!uploadUrl) return;

        btnSubir.disabled = true;
        try {
            for (const file of files) {
                const fd = new FormData();
                fd.append('archivo', file);
                fd.append('_csrf_token', window.CSRF_TOKEN || window.PresupuestoApp?.csrfToken || '');

                const resp = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': window.CSRF_TOKEN || window.PresupuestoApp?.csrfToken || ''
                    },
                    body: fd
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok || !data.adjunto) {
                    throw new Error(data.error || data.message || 'No se pudo adjuntar la ficha PDF.');
                }
                agregarFilaAdjuntoDom(data.adjunto);
            }
            showToast(files.length > 1 ? 'Fichas PDF adjuntadas con éxito.' : 'Ficha PDF adjuntada con éxito.');
        } catch (err) {
            showToast(err.message || 'Error al subir la ficha PDF.', true);
        } finally {
            btnSubir.disabled = false;
            inputPdf.value = '';
        }
    });
});

function agregarFilaAdjuntoDom(adj) {
    const lista = document.getElementById('adjuntos-lista');
    if (!lista) return;
    const empty = document.getElementById('adjuntos-empty');
    if (empty) empty.remove();

    const baseUrl = window.PresupuestoApp?.adjuntoBaseUrl || window.location.pathname;
    const sep = baseUrl.includes('?') ? '&' : '?';
    const verUrl = baseUrl + sep + 'adjunto=' + encodeURIComponent(adj.id);
    const descUrl = verUrl + '&download=1';

    const row = document.createElement('div');
    row.className = 'adjunto-item-row';
    row.id = 'adjunto-row-' + adj.id;
    row.dataset.id = String(adj.id);
    row.style.cssText = 'display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;';

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const metaParts = [esc(adj.tamanio_formateado || '')];
    if (adj.created_at) metaParts.push(esc(adj.created_at));
    if (adj.subido_por) metaParts.push(esc(adj.subido_por));

    const canDelete = !window.PresupuestoApp?.isAnulado;
    const delBtnHtml = canDelete
        ? `<button type="button" class="btn btn-outline-danger" data-del-id="${adj.id}" style="padding: 5px 10px; font-size: 12px; color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.35); background: rgba(239, 68, 68, 0.06); border-radius: 6px; cursor: pointer;">Eliminar</button>`
        : '';

    row.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 6px; background: #fee2e2; color: #dc2626; font-size: 10px; font-weight: 800; flex-shrink: 0;">PDF</span>
            <div style="min-width: 0;">
                <div style="font-size: 13px; font-weight: 700; color: #0f172a; word-break: break-word;">${esc(adj.nombre_original)}</div>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">${metaParts.filter(Boolean).join(' &bull; ')}</div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
            <a href="${esc(verUrl)}" target="_blank" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">Ver</a>
            <a href="${esc(descUrl)}" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">Descargar</a>
            ${delBtnHtml}
        </div>
    `;

    const delBtn = row.querySelector('[data-del-id]');
    if (delBtn) {
        delBtn.addEventListener('click', () => eliminarAdjuntoPdf(adj.id, adj.nombre_original));
    }

    lista.prepend(row);
}

async function eliminarAdjuntoPdf(adjuntoId, nombre) {
    if (!window.confirm('¿Desea eliminar la ficha PDF "' + (nombre || 'adjunto') + '"?')) {
        return;
    }
    const delUrl = window.PresupuestoApp?.deleteAdjuntoUrl;
    if (!delUrl) return;

    try {
        const resp = await fetch(delUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.CSRF_TOKEN || window.PresupuestoApp?.csrfToken || ''
            },
            body: JSON.stringify({
                adjunto_id: adjuntoId,
                _csrf_token: window.CSRF_TOKEN || window.PresupuestoApp?.csrfToken || ''
            })
        });
        const data = await resp.json();
        if (!resp.ok || !data.ok) {
            throw new Error(data.error || data.message || 'No se pudo eliminar el adjunto.');
        }
        const row = document.getElementById('adjunto-row-' + adjuntoId);
        if (row) row.remove();

        const lista = document.getElementById('adjuntos-lista');
        if (lista && lista.querySelectorAll('.adjunto-item-row').length === 0) {
            lista.innerHTML = '<div id="adjuntos-empty" style="padding: 18px; text-align: center; color: #64748b; font-size: 12.5px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">No hay fichas PDF adjuntas en este presupuesto.</div>';
        }
        showToast('Archivo adjunto eliminado.');
    } catch (err) {
        showToast(err.message || 'Error al eliminar el archivo adjunto.', true);
    }
}

window.eliminarAdjuntoPdf = eliminarAdjuntoPdf;




