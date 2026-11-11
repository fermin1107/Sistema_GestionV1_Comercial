<?php

declare(strict_types=1);

/**
 * Vista de Alta Manual de Presupuesto
 *
 * Primera pantalla: Datos Generales (Cliente, Obra, Etapa, Fecha, Observaciones).
 * Integrada desacopladamente con el módulo Clientes.
 */
?>
<div class="module-container" style="max-width: 900px; margin: 0 auto; padding: 24px 20px;">
    <!-- BREADCRUMB & VOLVER -->
    <div style="margin-bottom: 16px;">
        <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 13px;">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Volver a Presupuestos
        </a>
    </div>

    <!-- ENCABEZADO -->
    <div class="module-header" style="margin-bottom: 24px;">
        <div class="module-title-badge">
            <span class="module-tag" style="background: rgba(14, 165, 233, 0.15); color: #0284c7; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px;">ALTA MANUAL</span>
            <h1 class="module-title" style="font-size: 26px; font-weight: 800; color: var(--text-primary); margin: 6px 0 2px 0;">Nuevo Presupuesto</h1>
        </div>
        <p class="module-subtitle" style="color: var(--text-muted); font-size: 14px; margin: 0;">
            Configure los datos iniciales de la obra y el cliente antes de ingresar al editor de ítems.
        </p>
    </div>

    <!-- FORMULARIO PRINCIPAL -->
    <form id="formNuevoPresupuesto" method="POST" action="<?= url('/presupuestos/nuevo') ?>">
        <?= \App\Core\Security\Csrf::field() ?>
        <div style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 10px; padding: 28px; box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.05)); margin-bottom: 24px;">

            <!-- SECCIÓN 1: CLIENTE -->
            <div style="margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <label class="field-label" style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Cliente <span style="color: #ef4444;">*</span>
                    </label>
                    <button type="button" class="btn btn-secondary" onclick="abrirModalClienteRapido()" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; padding: 4px 10px; font-weight: 600; color: var(--accent-blue, #0284c7);">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Crear cliente rápido
                    </button>
                </div>

                <!-- Buscador con Autocomplete de Clientes -->
                <div id="contenedorBuscadorCliente" style="position: relative;">
                    <div style="position: relative;">
                        <input type="text" id="inputBuscarCliente" class="field-input" placeholder="Escriba para buscar por nombre, CUIT o contacto..." autocomplete="off" oninput="buscarClientes(this.value)" style="width: 100%; padding-left: 36px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <!-- Dropdown de resultados -->
                    <div id="dropdownClientes" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #cbd5e1); border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 240px; overflow-y: auto; z-index: 50;">
                        <!-- Resultados inyectados por JS -->
                    </div>
                </div>

                <!-- Card del Cliente Seleccionado (Snapshot activo) -->
                <div id="cardClienteSeleccionado" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px 16px; margin-top: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <strong id="lblClienteNombre" style="font-size: 15px; color: var(--text-primary);"></strong>
                                <span id="badgeClienteId" style="font-family: monospace; font-size: 11px; background: #e2e8f0; color: #475569; padding: 1px 6px; border-radius: 4px;"></span>
                            </div>
                            <div id="lblClienteDetalles" style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px; display: flex; flex-wrap: wrap; gap: 14px;">
                                <!-- CUIT, Tel, Email, Dirección -->
                            </div>
                        </div>
                        <button type="button" onclick="deseleccionarCliente()" style="background: none; border: none; color: #ef4444; font-size: 12px; cursor: pointer; text-decoration: underline; padding: 0;">
                            Cambiar
                        </button>
                    </div>
                </div>

                <!-- Campos Ocultos de Snapshot del Cliente -->
                <input type="hidden" name="cliente_id" id="val_cliente_id" value="">
                <input type="hidden" name="cliente_nombre" id="val_cliente_nombre" value="">
                <input type="hidden" name="cliente_cuit_dni" id="val_cliente_cuit_dni" value="">
                <input type="hidden" name="cliente_telefono" id="val_cliente_telefono" value="">
                <input type="hidden" name="cliente_email" id="val_cliente_email" value="">
                <input type="hidden" name="cliente_direccion" id="val_cliente_direccion" value="">
                <input type="hidden" name="cliente_contacto" id="val_cliente_contacto" value="">
            </div>

            <!-- SECCIÓN 2: OBRA Y ETAPA -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <div class="field-group">
                    <label class="field-label" for="obra_nombre" style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; display: block;">
                        Obra / Proyecto <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="obra_nombre" id="obra_nombre" class="field-input" placeholder="ej. Residencia Belgrano R, Edificio Lumina" required style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" for="obra_etapa" style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; display: block;">
                        Etapa / Referencia
                    </label>
                    <input type="text" name="obra_etapa" id="obra_etapa" class="field-input" placeholder="ej. Planta Baja y 1° Piso, Etapa 1" style="width: 100%;">
                </div>
            </div>

            <!-- SECCIÓN 3: FECHA Y CONDICIONES INICIALES -->
            <div style="display: grid; grid-template-columns: 220px 1fr; gap: 16px; margin-bottom: 20px;">
                <div class="field-group">
                    <label class="field-label" for="fecha" style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; display: block;">
                        Fecha de Emisión <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="date" name="fecha" id="fecha" class="field-input mono" value="<?= date('Y-m-d') ?>" required style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" for="observaciones" style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; display: block;">
                        Observaciones / Condiciones Iniciales
                    </label>
                    <textarea name="observaciones" id="observaciones" class="field-input" rows="2" placeholder="Observaciones generales o especificaciones que figurarán en el presupuesto..." style="width: 100%; resize: vertical;"></textarea>
                </div>
            </div>

        </div>

        <!-- ACCIONES INFERIORES -->
        <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
            <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary" style="padding: 10px 18px; font-size: 14px;">
                Cancelar
            </a>
            <button type="submit" class="btn btn-primary" id="btnCrearPresupuesto" style="padding: 10px 24px; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                Crear presupuesto y continuar al editor
            </button>
        </div>
    </form>
</div>

<!-- MODAL ALTA RÁPIDA DE CLIENTE -->
<div id="modalClienteRapido" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(2px); z-index: 100; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: var(--bg-surface, #ffffff); border-radius: 12px; width: 100%; max-width: 560px; box-shadow: 0 20px 40px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid var(--border-color, #cbd5e1);">
        <div style="padding: 18px 22px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: var(--text-primary);">+ Crear Cliente Rápido</h3>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">El cliente se registrará en el módulo Clientes y se seleccionará automáticamente.</div>
            </div>
            <button type="button" onclick="cerrarModalClienteRapido()" style="background: none; border: none; font-size: 22px; color: #64748b; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form id="formClienteRapido" onsubmit="event.preventDefault(); guardarClienteRapido();" style="padding: 22px;">
            <div id="errorModalCliente" style="display: none; padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 6px; font-size: 12.5px; margin-bottom: 16px;"></div>

            <div class="field-group" style="margin-bottom: 14px;">
                <label class="field-label" for="rapido_nombre" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">
                    Nombre o Razón Social <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" id="rapido_nombre" class="field-input" placeholder="ej. Constructora del Plata S.A. o Juan Pérez" required style="width: 100%;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div class="field-group">
                    <label class="field-label" for="rapido_cuit" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">CUIT / DNI</label>
                    <input type="text" id="rapido_cuit" class="field-input mono" placeholder="ej. 30-71234567-8" style="width: 100%;">
                </div>
                <div class="field-group">
                    <label class="field-label" for="rapido_telefono" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">Teléfono</label>
                    <input type="text" id="rapido_telefono" class="field-input" placeholder="ej. 11 4455-6677" style="width: 100%;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div class="field-group">
                    <label class="field-label" for="rapido_email" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">Email</label>
                    <input type="email" id="rapido_email" class="field-input" placeholder="ej. contacto@constructora.com" style="width: 100%;">
                </div>
                <div class="field-group">
                    <label class="field-label" for="rapido_contacto" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">Persona de Contacto</label>
                    <input type="text" id="rapido_contacto" class="field-input" placeholder="ej. Arq. Marcelo Linares" style="width: 100%;">
                </div>
            </div>

            <div class="field-group" style="margin-bottom: 20px;">
                <label class="field-label" for="rapido_direccion" style="font-size: 13px; font-weight: 700; margin-bottom: 4px; display: block;">Dirección / Localidad</label>
                <input type="text" id="rapido_direccion" class="field-input" placeholder="ej. Av. Corrientes 1500, CABA" style="width: 100%;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalClienteRapido()" style="padding: 8px 16px; font-size: 13px;">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarRapido" style="padding: 8px 18px; font-size: 13px; font-weight: 700;">
                    Guardar y Seleccionar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let debounceTimer = null;
const clientesCache = <?= json_encode($clientes ?? [], JSON_UNESCAPED_UNICODE) ?>;

function buscarClientes(texto) {
    clearTimeout(debounceTimer);
    const drop = document.getElementById('dropdownClientes');
    const term = (texto || '').trim().toLowerCase();

    if (term.length === 0) {
        renderDropdown(clientesCache.slice(0, 10));
        return;
    }

    debounceTimer = setTimeout(() => {
        fetch(<?= json_encode(url('/presupuestos/api/clientes?q=')) ?> + encodeURIComponent(term))
            .then(res => res.json())
            .then(data => {
                if (data.success && Array.isArray(data.clientes)) {
                    renderDropdown(data.clientes);
                }
            })
            .catch(() => {
                const filtrados = clientesCache.filter(c =>
                    (c.nombre_razon_social && c.nombre_razon_social.toLowerCase().includes(term)) ||
                    (c.cuit_dni && c.cuit_dni.includes(term)) ||
                    (c.contacto && c.contacto.toLowerCase().includes(term))
                );
                renderDropdown(filtrados);
            });
    }, 200);
}

function renderDropdown(lista) {
    const drop = document.getElementById('dropdownClientes');
    if (!lista || lista.length === 0) {
        drop.innerHTML = '<div style="padding: 12px 16px; font-size: 12.5px; color: var(--text-muted); text-align: center;">No se encontraron clientes coincidentes.<br><button type="button" onclick="abrirModalClienteRapido()" class="btn btn-secondary" style="margin-top: 6px; font-size: 12px; padding: 3px 8px;">+ Crear cliente rápido</button></div>';
        drop.style.display = 'block';
        return;
    }

    let html = '';
    lista.forEach(c => {
        const cuit = c.cuit_dni ? `CUIT: ${c.cuit_dni}` : 'Sin CUIT';
        const contacto = c.contacto ? ` &bull; Contacto: ${c.contacto}` : '';
        const email = c.email ? ` &bull; ${c.email}` : '';
        html += `
            <div onclick="seleccionarCliente(${JSON.stringify(c).replace(/"/g, '&quot;')})"
                 style="padding: 10px 14px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background 0.15s;"
                 onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                <div style="font-weight: 700; font-size: 13.5px; color: var(--text-primary);">${c.nombre_razon_social}</div>
                <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 2px;">
                    ${cuit}${contacto}${email}
                </div>
            </div>
        `;
    });

    drop.innerHTML = html;
    drop.style.display = 'block';
}

function seleccionarCliente(c) {
    document.getElementById('val_cliente_id').value = c.id || '';
    document.getElementById('val_cliente_nombre').value = c.nombre_razon_social || '';
    document.getElementById('val_cliente_cuit_dni').value = c.cuit_dni || '';
    document.getElementById('val_cliente_telefono').value = c.telefono || '';
    document.getElementById('val_cliente_email').value = c.email || '';
    document.getElementById('val_cliente_direccion').value = c.direccion || '';
    document.getElementById('val_cliente_contacto').value = c.contacto || '';

    document.getElementById('lblClienteNombre').textContent = c.nombre_razon_social || 'Sin nombre';
    document.getElementById('badgeClienteId').textContent = '#' + (c.id || 'NUEVO');

    let detalles = [];
    if (c.cuit_dni) detalles.push(`<strong>CUIT:</strong> ${c.cuit_dni}`);
    if (c.telefono) detalles.push(`<strong>Tel:</strong> ${c.telefono}`);
    if (c.email) detalles.push(`<strong>Email:</strong> ${c.email}`);
    if (c.direccion) detalles.push(`<strong>Dir:</strong> ${c.direccion}`);
    if (c.contacto) detalles.push(`<strong>Contacto:</strong> ${c.contacto}`);

    document.getElementById('lblClienteDetalles').innerHTML = detalles.join(' &bull; ');

    document.getElementById('contenedorBuscadorCliente').style.display = 'none';
    document.getElementById('cardClienteSeleccionado').style.display = 'block';
    document.getElementById('dropdownClientes').style.display = 'none';
}

function deseleccionarCliente() {
    document.getElementById('val_cliente_id').value = '';
    document.getElementById('val_cliente_nombre').value = '';
    document.getElementById('val_cliente_cuit_dni').value = '';
    document.getElementById('val_cliente_telefono').value = '';
    document.getElementById('val_cliente_email').value = '';
    document.getElementById('val_cliente_direccion').value = '';
    document.getElementById('val_cliente_contacto').value = '';

    document.getElementById('cardClienteSeleccionado').style.display = 'none';
    document.getElementById('contenedorBuscadorCliente').style.display = 'block';
    document.getElementById('inputBuscarCliente').value = '';
    document.getElementById('inputBuscarCliente').focus();
}

function abrirModalClienteRapido() {
    document.getElementById('errorModalCliente').style.display = 'none';
    document.getElementById('errorModalCliente').textContent = '';
    document.getElementById('formClienteRapido').reset();
    document.getElementById('modalClienteRapido').style.display = 'flex';
    document.getElementById('rapido_nombre').focus();
}

function cerrarModalClienteRapido() {
    document.getElementById('modalClienteRapido').style.display = 'none';
}

function guardarClienteRapido() {
    const btn = document.getElementById('btnGuardarRapido');
    const errBox = document.getElementById('errorModalCliente');
    btn.disabled = true;
    btn.textContent = 'Guardando...';
    errBox.style.display = 'none';

    const payload = {
        nombre_razon_social: document.getElementById('rapido_nombre').value,
        cuit_dni: document.getElementById('rapido_cuit').value,
        telefono: document.getElementById('rapido_telefono').value,
        email: document.getElementById('rapido_email').value,
        direccion: document.getElementById('rapido_direccion').value,
        contacto: document.getElementById('rapido_contacto').value,
    };

    const csrfToken = document.querySelector('input[name="_csrf_token"]')?.value || '';
    payload._csrf_token = csrfToken;

    fetch(<?= json_encode(url('/presupuestos/api/clientes/rapido')) ?>, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'Error al registrar cliente.');
        }
        return data.cliente;
    })
    .then(cliente => {
        cerrarModalClienteRapido();
        seleccionarCliente(cliente);
    })
    .catch(err => {
        errBox.textContent = err.message;
        errBox.style.display = 'block';
    })
    .finally(() => {
        btn.disabled = false;
        btn.textContent = 'Guardar y Seleccionar';
    });
}

// Cerrar dropdown al hacer click fuera
document.addEventListener('click', function(e) {
    const drop = document.getElementById('dropdownClientes');
    const cont = document.getElementById('contenedorBuscadorCliente');
    if (cont && !cont.contains(e.target)) {
        drop.style.display = 'none';
    }
});
</script>
