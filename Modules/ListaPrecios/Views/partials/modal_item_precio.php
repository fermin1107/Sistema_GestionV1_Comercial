<?php
declare(strict_types=1);

/**
 * Modal Comercial: Actualización Rápida de Tarifas Comerciales
 *
 * Exclusivo de /precios:
 * Modifica directamente precioPublico y precioEmpresa en el Artículo maestro
 * y genera automáticamente el registro en HistorialPrecio.
 */
$redirectActualPrecios = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/precios', ENT_QUOTES);
?>

<style>
.precios-modal-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}
.precios-modal-backdrop.active {
    display: flex !important;
}
.precios-modal-card {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 520px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    border: 1px solid #e2e8f0;
}
.precios-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 22px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}
.precios-modal-header h3 {
    margin: 0;
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
}
.precios-modal-close {
    background: none;
    border: none;
    font-size: 18px;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
    padding: 4px;
    border-radius: 6px;
    transition: all 0.15s;
}
.precios-modal-close:hover {
    color: #0f172a;
    background-color: #f1f5f9;
}
.precios-modal-body {
    padding: 20px 22px;
    box-sizing: border-box;
}
.precios-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}
</style>

<div id="modalItemPrecio" class="precios-modal-backdrop">
    <div class="precios-modal-card">
        <div class="precios-modal-header">
            <h3 id="modalPrecioTitulo">ACTUALIZAR PRECIOS</h3>
            <button type="button" class="precios-modal-close" onclick="cerrarModalPrecio()">✕</button>
        </div>

        <form id="formItemPrecio" method="POST" action="<?= url('/precios/guardar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" id="precioArtId" name="id" value="">
            <input type="hidden" id="precioRedirectTo" name="redirect_to" value="<?= $redirectActualPrecios ?>">

            <div class="precios-modal-body">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Artículo</div>
                    <div id="precioArtCodigo" style="font-weight: 800; color: #0f172a; font-size: 14px; font-family: monospace;"></div>
                    <div id="precioArtNombre" style="font-size: 13px; color: #334155; margin-top: 2px;"></div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label for="inputPrecioPublico" style="font-size: 12.5px; font-weight: 700; color: #0f172a;">
                            Precio Público *
                        </label>
                        <input type="text" inputmode="decimal" id="inputPrecioPublico" name="precio_publico" class="field-input mono money-editable-precio" placeholder="$ 0" required style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; font-weight: 700; color: #0f172a;">
                        <span style="font-size: 11px; color: #64748b;">Consumidor final / Mostrador</span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label for="inputPrecioEmpresa" style="font-size: 12.5px; font-weight: 700; color: #059669;">
                            Precio Empresa *
                        </label>
                        <input type="text" inputmode="decimal" id="inputPrecioEmpresa" name="precio_empresa" class="field-input mono money-editable-precio" placeholder="$ 0" required style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; font-weight: 700; color: #059669;">
                        <span style="font-size: 11px; color: #64748b;">Gremio / Constructoras</span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label for="inputMotivoCambio" style="font-size: 12.5px; font-weight: 700; color: #334155;">
                        Motivo del Cambio (Auditoría)
                    </label>
                    <input type="text" id="inputMotivoCambio" name="motivo_cambio" class="field-input" placeholder="Ej: Actualización de tarifas mensual, cambio de proveedor" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13.5px;">
                </div>
            </div>

            <div class="precios-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalPrecio()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarPrecios">Guardar precios</button>
            </div>
        </form>
    </div>
</div>

<script>
// Utilidades de formato monetario argentino (White-Label)
function formatMoneyPrecio(num) {
    if (num === null || num === undefined || num === '') return '$ 0';
    const n = typeof num === 'number' ? num : parseMoneyPrecio(num);
    if (isNaN(n)) return '$ 0';
    const isInt = Math.abs(n - Math.round(n)) < 0.001;
    const decimals = isInt ? 0 : 2;
    return '$ ' + n.toLocaleString('es-AR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function parseMoneyPrecio(val) {
    if (typeof val === 'number') return isNaN(val) ? 0 : val;
    if (val === null || val === undefined) return 0;
    let s = String(val).trim();
    if (s === '') return 0;

    // Eliminar todo salvo dígitos, coma, punto y guión
    s = s.replace(/[^\d,\.-]/g, '');
    if (s === '') return 0;

    if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) {
        s = s.replace(/\./g, '').replace(',', '.');
    } else if (s.indexOf(',') !== -1) {
        s = s.replace(',', '.');
    } else if (s.indexOf('.') !== -1) {
        if ((s.match(/\./g) || []).length > 1) {
            s = s.replace(/\./g, '');
        } else if (/^\d{1,3}\.\d{3}$/.test(s)) {
            s = s.replace(/\./g, '');
        }
    }

    const num = parseFloat(s);
    return isNaN(num) ? 0 : num;
}

window.abrirModalEditarPrecios = function (art) {
    const modal = document.getElementById('modalItemPrecio');
    if (!modal) return;

    document.getElementById('precioArtId').value = art.id || '';
    document.getElementById('precioArtCodigo').innerText = art.codigo || '';
    document.getElementById('precioArtNombre').innerText = art.nombre || art.descripcion || '';
    
    const rawPub = art.precioPublico !== undefined ? art.precioPublico : (art.precio_publico !== undefined ? art.precio_publico : 0);
    const rawEmp = art.precioEmpresa !== undefined ? art.precioEmpresa : (art.precio_empresa !== undefined ? art.precio_empresa : 0);
    
    document.getElementById('inputPrecioPublico').value = formatMoneyPrecio(parseMoneyPrecio(rawPub));
    document.getElementById('inputPrecioEmpresa').value = formatMoneyPrecio(parseMoneyPrecio(rawEmp));
    document.getElementById('inputMotivoCambio').value = '';

    modal.classList.add('active');
    setTimeout(() => {
        const inp = document.getElementById('inputPrecioPublico');
        if (inp) inp.focus();
    }, 100);
};

window.cerrarModalPrecio = function () {
    const modal = document.getElementById('modalItemPrecio');
    if (modal) modal.classList.remove('active');
};

// UX de edición cómoda: focus muestra valor numérico editable, blur recupera formato $
document.addEventListener('focusin', function (e) {
    const target = e.target;
    if (!target || !target.matches) return;
    if (target.matches('#inputPrecioPublico, #inputPrecioEmpresa, .money-editable-precio')) {
        const raw = parseMoneyPrecio(target.value);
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
    if (target.matches('#inputPrecioPublico, #inputPrecioEmpresa, .money-editable-precio')) {
        const raw = parseMoneyPrecio(target.value);
        target.value = formatMoneyPrecio(raw);
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalPrecio();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formItemPrecio');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const inputPub = document.getElementById('inputPrecioPublico');
        const inputEmp = document.getElementById('inputPrecioEmpresa');
        const numPub = parseMoneyPrecio(inputPub ? inputPub.value : 0);
        const numEmp = parseMoneyPrecio(inputEmp ? inputEmp.value : 0);

        if (isNaN(numPub) || numPub < 0) {
            alert('Por favor ingrese un Precio Público válido.');
            if (inputPub) inputPub.focus();
            return;
        }
        if (isNaN(numEmp) || numEmp < 0) {
            alert('Por favor ingrese un Precio Empresa válido.');
            if (inputEmp) inputEmp.focus();
            return;
        }

        const btn = document.getElementById('btnGuardarPrecios');
        const origText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Guardando...';

        const fd = new FormData(this);
        // Asegurar que viajen los valores numéricos limpios sin formatos de miles ni signos
        fd.set('precio_publico', String(numPub));
        fd.set('precio_empresa', String(numEmp));

        const artId = fd.get('id');

        fetch(this.action, {
            method: 'POST',
            body: fd,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async function (res) {
            btn.disabled = false;
            btn.textContent = origText;
            let data = null;
            try { data = await res.json(); } catch(err) {}

            if (res.ok && data && data.ok) {
                cerrarModalPrecio();
                // Actualizar visualmente la fila en la tabla
                const cellPub = document.getElementById('precio-pub-' + artId);
                const cellEmp = document.getElementById('precio-emp-' + artId);
                if (cellPub && data.precio_publico_formateado) cellPub.innerText = data.precio_publico_formateado;
                if (cellEmp && data.precio_empresa_formateado) cellEmp.innerText = data.precio_empresa_formateado;

                // Actualizar botón de edición en la fila con los nuevos valores numéricos
                const row = document.getElementById('row-precio-' + artId);
                if (row) {
                    const btnEdit = row.querySelector('button[onclick*="abrirModalEditarPrecios"]');
                    if (btnEdit) {
                        const payload = {
                            id: artId,
                            codigo: document.getElementById('precioArtCodigo').innerText,
                            nombre: document.getElementById('precioArtNombre').innerText,
                            precioPublico: numPub,
                            precioEmpresa: numEmp
                        };
                        btnEdit.setAttribute('onclick', 'abrirModalEditarPrecios(' + JSON.stringify(payload) + ')');
                    }
                }
                alert('Precios actualizados exitosamente.\nPúblico: ' + (data.precio_publico_formateado || formatMoneyPrecio(numPub)) + '\nEmpresa: ' + (data.precio_empresa_formateado || formatMoneyPrecio(numEmp)));
            } else {
                alert((data && data.mensaje) ? data.mensaje : 'Error al actualizar precios.');
            }
        })
        .catch(function () {
            btn.disabled = false;
            btn.textContent = origText;
            // Fallback con post directo enviando valores limpios
            inputPub.value = String(numPub);
            inputEmp.value = String(numEmp);
            form.submit();
        });
    });
});
</script>
