<?php
declare(strict_types=1);

/** @var array<int, string> $proveedores */
?>

<!-- BREADCRUMB -->
<div class="precios-breadcrumb">
    <a href="<?= url('/') ?>">Inicio</a>
    <span class="separator">/</span>
    <a href="<?= url('/precios') ?>">Lista de Precios</a>
    <span class="separator">/</span>
    <span class="current">Importar Lista</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="precios-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Importar Lista de Precios
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Actualización masiva de artículos y precios de referencia desde planilla CSV, TXT o Excel.
        </p>
    </div>
    <div class="precios-header-actions">
        <a href="<?= url('/precios') ?>" class="btn btn-secondary">← Volver a Lista de Precios</a>
    </div>
</div>

<!-- PASO 1: PARÁMETROS Y CARGA DE ARCHIVO -->
<div id="seccionCarga">
    <form id="formImportarPreview" method="POST" enctype="multipart/form-data" action="<?= url('/precios/importar/preview') ?>">
        <?= \App\Core\Security\Csrf::field() ?>
        <div class="card" style="max-width: 760px; margin: 0 auto;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0;">
                1. Configuración de la Importación
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <!-- PROVEEDOR -->
                <div class="field-group">
                    <label class="field-label" for="impProveedor">Proveedor</label>
                    <select id="impProveedor" name="proveedor" class="field-input">
                        <option value="">[ Seleccionar proveedor ▼ ]</option>
                        <option value="__sin_proveedor__">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?= htmlspecialchars($prov, ENT_QUOTES) ?>"><?= htmlspecialchars($prov, ENT_QUOTES) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- LISTA ORIGEN -->
                <div class="field-group">
                    <label class="field-label" for="impListaOrigen">Lista Origen (opcional)</label>
                    <input type="text" id="impListaOrigen" name="lista_origen" class="field-input" placeholder="Ej: P.Lista 4">
                </div>
            </div>

            <!-- CONDICIÓN DE PRECIOS (IVA) -->
            <div style="margin-bottom: 24px; background: var(--surface-secondary); padding: 14px 18px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                <div class="field-label" style="margin-bottom: 8px;">Condición de Precios:</div>
                <div style="display: flex; gap: 24px;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #0f172a; cursor: pointer;">
                        <input type="radio" name="condicion_iva" value="sin_iva" checked style="accent-color: var(--brand-primary);">
                        Precios sin IVA (Estándar Murano)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #64748b; cursor: pointer;">
                        <input type="radio" name="condicion_iva" value="con_iva" style="accent-color: var(--brand-primary);">
                        Precios con IVA
                    </label>
                </div>
            </div>

            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0 0 14px 0;">
                2. Selección del Archivo
            </h3>

            <!-- DROPZONE -->
            <div class="dropzone" id="dropzoneBox" onclick="document.getElementById('inputArchivo').click()">
                <div class="dropzone-icon-box">
                    <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div>
                    <div class="dropzone-title">Arrastra el archivo de precios aquí o haz clic para examinar</div>
                    <div class="dropzone-subtitle">Acepta archivos CSV, TXT o Excel (.xlsx) estructurados en columnas: Código, Detalle / Descripción, Precio.</div>
                </div>
                <div class="dropzone-footer">
                    <span class="dropzone-format-badge">.CSV</span>
                    <span class="dropzone-format-badge">.TXT</span>
                    <span class="dropzone-format-badge">.XLSX</span>
                </div>
                <input type="file" id="inputArchivo" name="archivo" accept=".csv,.txt,.xlsx" style="display: none;" required>
            </div>

            <div id="fileSelectedInfo" style="display: none; margin-top: 14px; padding: 12px 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; font-size: 13px; color: #065f46; font-weight: 600;">
                Archivo seleccionado: <span id="fileNameSpan"></span>
            </div>

            <div style="margin-top: 24px; display: flex; justify-content: flex-end; gap: 10px;">
                <a href="<?= url('/precios') ?>" class="btn btn-secondary">Cancelar</a>
                <button type="submit" id="btnAnalizar" class="btn btn-primary" style="padding: 10px 20px;">
                    Analizar archivo y ver resumen →
                </button>
            </div>
        </div>
    </form>
</div>

<!-- PASO 2: VISTA PREVIA Y RESUMEN ANTES DE CONFIRMAR -->
<div id="seccionResumen" style="display: none; max-width: 820px; margin: 0 auto;">
    <div class="card" style="margin-bottom: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 14px; margin-bottom: 18px;">
            <div>
                <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0;">
                    Resumen del Análisis de Importación
                </h3>
                <p style="font-size: 13px; color: #64748b; margin: 0;">
                    Verifica el impacto en la base antes de aplicar los cambios en el catálogo.
                </p>
            </div>
            <span class="badge badge-active" id="badgeTotalItems">0 artículos encontrados</span>
        </div>

        <!-- GRID DE ESTADÍSTICAS -->
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px;">
            <div style="background: var(--surface-secondary); padding: 14px; border-radius: 8px; border: 1px solid var(--border); text-align: center;">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Sin Cambios</div>
                <div style="font-size: 22px; font-weight: 800; color: #64748b; font-family: var(--font-mono);" id="valSinCambios">0</div>
            </div>
            <div style="background: #fffbeb; padding: 14px; border-radius: 8px; border: 1px solid #fde68a; text-align: center;">
                <div style="font-size: 11px; font-weight: 700; color: #b45309; text-transform: uppercase;">Precios Modificados</div>
                <div style="font-size: 22px; font-weight: 800; color: #b45309; font-family: var(--font-mono);" id="valModificados">0</div>
            </div>
            <div style="background: #ecfdf5; padding: 14px; border-radius: 8px; border: 1px solid #a7f3d0; text-align: center;">
                <div style="font-size: 11px; font-weight: 700; color: #065f46; text-transform: uppercase;">Artículos Nuevos</div>
                <div style="font-size: 22px; font-weight: 800; color: #065f46; font-family: var(--font-mono);" id="valNuevos">0</div>
            </div>
            <div style="background: #fef2f2; padding: 14px; border-radius: 8px; border: 1px solid #fecaca; text-align: center;">
                <div style="font-size: 11px; font-weight: 700; color: #b91c1c; text-transform: uppercase;">Errores</div>
                <div style="font-size: 22px; font-weight: 800; color: #b91c1c; font-family: var(--font-mono);" id="valErrores">0</div>
            </div>
        </div>

        <!-- REGLA AUDITORÍA RECORDATORIO -->
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; font-size: 12.5px; color: #1e40af; display: flex; align-items: flex-start; gap: 10px;">
            <svg style="width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>
                <strong>Criterio de Auditoría:</strong> Los artículos existentes que no figuran en esta planilla se conservarán intactos sin eliminarse ni desactivarse. Los precios actualizados quedarán asentados en el historial de precios con fecha y responsable.
            </div>
        </div>

        <!-- MUESTRA DE ITEMS -->
        <h4 style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 10px 0;">Muestra previa de conceptos analizados</h4>
        <div style="max-height: 280px; overflow-y: auto; border: 1px solid var(--border); border-radius: 6px; margin-bottom: 24px;">
            <table class="data-table" style="font-size: 12px; margin: 0;">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Concepto / Tipo</th>
                        <th style="text-align: right;">Precio Público</th>
                        <th style="text-align: right;">Precio Empresa</th>
                        <th style="text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody id="previewTbody">
                </tbody>
            </table>
        </div>

        <!-- ACCIONES FINALES -->
        <div style="display: flex; justify-content: flex-end; gap: 12px;">
            <button type="button" id="btnCancelarImportacion" class="btn btn-secondary">Cancelar</button>
            <button type="button" id="btnConfirmarImportacion" class="btn btn-confirm" style="padding: 10px 22px;">
                ✓ Confirmar actualización
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formImportarPreview');
    const inputArchivo = document.getElementById('inputArchivo');
    const fileSelectedInfo = document.getElementById('fileSelectedInfo');
    const fileNameSpan = document.getElementById('fileNameSpan');
    const seccionCarga = document.getElementById('seccionCarga');
    const seccionResumen = document.getElementById('seccionResumen');
    let currentPayloadKey = '';

    inputArchivo.addEventListener('change', function () {
        if (inputArchivo.files && inputArchivo.files[0]) {
            fileNameSpan.textContent = inputArchivo.files[0].name + ' (' + (inputArchivo.files[0].size / 1024).toFixed(1) + ' KB)';
            fileSelectedInfo.style.display = 'block';
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('btnAnalizar');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Analizando archivo...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = origText;
            if (data.ok && data.resumen) {
                mostrarResumen(data.resumen);
            } else {
                alert(data.mensaje || 'Error al analizar el archivo.');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = origText;
            alert('Error de conexión al analizar el archivo.');
        });
    });

    function mostrarResumen(resumen) {
        currentPayloadKey = resumen.payloadKey;
        document.getElementById('badgeTotalItems').textContent = resumen.totalEncontrados + ' artículos encontrados';
        document.getElementById('valSinCambios').textContent = resumen.sinCambios;
        document.getElementById('valModificados').textContent = resumen.preciosModificados;
        document.getElementById('valNuevos').textContent = resumen.articulosNuevos;
        document.getElementById('valErrores').textContent = resumen.errores;

        const tbody = document.getElementById('previewTbody');
        tbody.innerHTML = '';

        (resumen.itemsPreview || []).forEach(it => {
            const tr = document.createElement('tr');
            let badgeClass = 'badge-subtle';
            let badgeText = 'Sin cambio';

            const accion = it.tipo_accion || it.tipo;
            if (accion === 'NUEVO' || accion === 'nuevo') {
                badgeClass = 'badge-aprobado';
                badgeText = 'Nuevo';
            } else if (accion === 'MODIFICADO' || accion === 'precio_modificado') {
                badgeClass = 'badge-borrador';
                badgeText = 'Modifica';
            }

            const pubAnt = (it.precio_publico_anterior !== null && it.precio_publico_anterior !== undefined) ? it.precio_publico_anterior : it.precio_anterior;
            const pubNuevo = it.precio_publico_nuevo !== undefined ? it.precio_publico_nuevo : it.precio_nuevo;
            const empNuevo = it.precio_empresa_nuevo !== undefined ? it.precio_empresa_nuevo : pubNuevo;

            const pubFormateado = '$ ' + Number(pubNuevo).toLocaleString('es-AR', {minimumFractionDigits: 2});
            const empFormateado = '$ ' + Number(empNuevo).toLocaleString('es-AR', {minimumFractionDigits: 2});

            let detalleTipo = '';
            if (it.tipo_item) {
                detalleTipo = `<span style="font-size:10.5px; color:#64748b; margin-left:6px; text-transform:uppercase;">[${escapeHtml(it.tipo_item)}]</span>`;
            }

            tr.innerHTML = `
                <td style="font-family: var(--font-mono); font-weight:700; color: #d97706;">${escapeHtml(it.codigo)}</td>
                <td style="font-weight:600;">${escapeHtml(it.descripcion)} ${detalleTipo}</td>
                <td style="text-align:right; font-family:var(--font-mono); font-weight:700; color:#0f172a;">${pubFormateado}</td>
                <td style="text-align:right; font-family:var(--font-mono); font-weight:700; color:#059669;">${empFormateado}</td>
                <td style="text-align:center;"><span class="badge ${badgeClass}">${badgeText}</span></td>
            `;
            tbody.appendChild(tr);
        });

        seccionCarga.style.display = 'none';
        seccionResumen.style.display = 'block';
    }

    document.getElementById('btnCancelarImportacion').addEventListener('click', function () {
        seccionResumen.style.display = 'none';
        seccionCarga.style.display = 'block';
    });

    document.getElementById('btnConfirmarImportacion').addEventListener('click', function () {
        const btn = this;
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Aplicando cambios...';

        fetch('<?= url('/precios/importar/confirmar') ?>', {
            method: 'POST',
            body: JSON.stringify({ payload_key: currentPayloadKey }),
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = origText;
            if (data.ok) {
                alert(data.mensaje);
                window.location.href = '<?= url('/precios') ?>';
            } else {
                alert(data.mensaje || 'Error al aplicar importación.');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = origText;
            alert('Error de conexión al confirmar la importación.');
        });
    });

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
});
</script>
