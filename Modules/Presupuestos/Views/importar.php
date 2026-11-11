<?php
declare(strict_types=1);

use App\Modules\Presupuestos\Domain\Presupuesto;

/** @var array<string, mixed> $company */
/** @var array<string, mixed>|null $result */
/** @var string|null $error */
/** @var int $maxFileSize */
/** @var array<string> $allowedExtensions */

$maxMb = round($maxFileSize / (1024 * 1024));
?>

<!-- ENCABEZADO DEL MÓDULO CON BREADCRUMB -->
<div class="module-header">
    <div class="module-header-title">
        <div class="breadcrumb-trail">
            <a href="<?= url('/presupuestos') ?>">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Presupuestos
            </a>
            <span class="breadcrumb-separator">&rsaquo;</span>
            <span class="breadcrumb-current">Importar</span>
        </div>
        <div class="module-title-row">
            <h1 class="module-title">Importar presupuesto</h1>
            <span class="badge badge-subtle">WinProject</span>
        </div>
        <p class="module-subtitle">
            Importar presupuesto generado desde el software WinProject (.xls o .xlsx).
        </p>
    </div>

    <div class="module-actions">
        <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            Listado de presupuestos
        </a>
    </div>
</div>

<!-- CONTENIDO PRINCIPAL -->
<div style="padding: 10px 0 40px 0;">

    <?php if (!empty($result) && ($result['status'] ?? '') === 'success'): ?>
        <?php
            /** @var Presupuesto $p */
            $p = $result['presupuesto'];
            $num = $result['numero'] ?? $p->numero;
            $cli = $p->cliente['nombre'] ?? 'Sin especificar';
            $obr = $p->obra['nombre'] ?? 'Sin especificar';
            $cantItems = count($p->tipologias);
            $totalCalc = $p->totales['total_calculado'] ?? null;
            $wasReimport = !empty($result['was_reimport']);
        ?>
        <!-- RESULTADO: IMPORTACIÓN EXITOSA -->
        <div class="import-success-card">
            <div class="import-success-header">
                <div class="import-success-icon">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <div class="import-success-title">Presupuesto importado correctamente</div>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                        <?= $wasReimport ? 'La planilla fue reimportada con éxito y se actualizó el borrador en el sistema.' : 'La planilla fue procesada e incorporada como borrador listo para revisión y edición.' ?>
                    </div>
                </div>
            </div>

            <?php if ($wasReimport): ?>
                <div class="alert alert-info" style="margin-bottom: 20px; font-size: 12.5px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Se generó una copia de respaldo del estado previo para preservar total trazabilidad histórica.</span>
                </div>
            <?php endif; ?>

            <div class="import-details-grid">
                <div class="import-detail-item">
                    <span class="import-detail-label">Presupuesto</span>
                    <span class="import-detail-value" style="color:var(--brand-primary); font-family:var(--font-mono); font-size:16px;">
                        #<?= htmlspecialchars($num, ENT_QUOTES) ?>
                        <?php if (!empty($result['legacy_id'])): ?>
                            <span style="font-size:11.5px; color:var(--text-muted); font-weight:normal;">(WinProject #<?= htmlspecialchars($result['legacy_id'], ENT_QUOTES) ?>)</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="import-detail-item">
                    <span class="import-detail-label">Estado inicial</span>
                    <span class="import-detail-value">
                        <span class="badge badge-status-borrador">BORRADOR</span>
                    </span>
                </div>
                <div class="import-detail-item">
                    <span class="import-detail-label">Cliente</span>
                    <span class="import-detail-value"><?= htmlspecialchars($cli, ENT_QUOTES) ?></span>
                </div>
                <div class="import-detail-item">
                    <span class="import-detail-label">Obra</span>
                    <span class="import-detail-value"><?= htmlspecialchars($obr, ENT_QUOTES) ?></span>
                </div>
                <div class="import-detail-item">
                    <span class="import-detail-label">Tipologías detectadas</span>
                    <span class="import-detail-value"><?= $cantItems ?> <?= $cantItems === 1 ? 'abertura' : 'aberturas' ?></span>
                </div>
                <?php if ($totalCalc !== null): ?>
                    <div class="import-detail-item">
                        <span class="import-detail-label">Total calculado</span>
                        <span class="import-detail-value" style="color:#047857; font-family:var(--font-mono);">
                            $ <?= number_format((float)$totalCalc, 2, ',', '.') ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding-top:16px; border-top:1px solid var(--border);">
                <div style="display:flex; align-items:center; gap:10px;">
                    <a href="<?= url('/' . 'presupuestos/' . (urlencode($num))) ?>" class="btn btn-primary" style="font-size:14px; padding:10px 20px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Abrir en Editor
                    </a>
                    <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary">
                        Volver a presupuestos
                    </a>
                </div>
                <a href="<?= url('/presupuestos/importar') ?>" class="btn btn-outline" style="font-size:12px;">
                    Importar otro presupuesto
                </a>
            </div>
        </div>

    <?php elseif (!empty($result) && ($result['status'] ?? '') === 'duplicate'): ?>
        <?php
            /** @var Presupuesto $nuevo */
            $nuevo = $result['presupuesto_nuevo'];
            /** @var Presupuesto $existente */
            $existente = $result['presupuesto_existente'];
            $num = $result['numero'];
            $token = $result['token'];
            $filename = $result['filename'] ?? 'planilla.xls';
            $estadoExistente = strtolower($existente->estado ?? 'borrador');
        ?>
        <!-- AVISO: PRESUPUESTO DUPLICADO / YA EXISTENTE -->
        <div class="duplicate-warning-card">
            <div class="duplicate-warning-header">
                <div class="duplicate-warning-icon">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <div style="font-size: 18px; font-weight: 800; color: var(--text-primary);">
                        El presupuesto #<?= htmlspecialchars($num, ENT_QUOTES) ?> ya existe
                        <?php if (!empty($result['legacy_id'])): ?>
                            <span style="font-size:13px; color:var(--text-muted); font-weight:normal;">(WinProject #<?= htmlspecialchars($result['legacy_id'], ENT_QUOTES) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                        Ya existe un presupuesto cargado en el sistema con el número detectado en esta planilla.
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom: 20px;">
                <!-- EXISTENTE EN EL SISTEMA -->
                <div style="background-color: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 16px;">
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--text-muted); margin-bottom: 10px;">
                        Presupuesto actual en sistema
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px; font-size: 13px;">
                        <div>Cliente: <strong style="color:var(--text-primary);"><?= htmlspecialchars($existente->cliente['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></strong></div>
                        <div>Obra: <strong style="color:var(--text-primary);"><?= htmlspecialchars($existente->obra['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></strong></div>
                        <div>Estado: <span class="badge <?= $estadoExistente === 'confirmado' ? 'badge-status-confirmado' : 'badge-status-borrador' ?>"><?= htmlspecialchars(strtoupper($estadoExistente), ENT_QUOTES) ?></span></div>
                        <?php if (!empty($existente->totales['total_calculado'])): ?>
                            <div>Total: <strong style="color:var(--text-primary); font-family:var(--font-mono);">$ <?= number_format((float)($existente->totales['total_calculado']), 2, ',', '.') ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- NUEVO ARCHIVO SUBIDO -->
                <div style="background-color: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 16px;">
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--brand-primary); margin-bottom: 10px;">
                        Planilla a importar
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px; font-size: 13px;">
                        <div>Archivo: <strong style="color:var(--text-primary);"><?= htmlspecialchars($filename, ENT_QUOTES) ?></strong></div>
                        <div>Cliente: <strong style="color:var(--text-primary);"><?= htmlspecialchars($nuevo->cliente['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></strong></div>
                        <div>Obra: <strong style="color:var(--text-primary);"><?= htmlspecialchars($nuevo->obra['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></strong></div>
                        <div>Tipologías: <strong style="color:var(--text-primary);"><?= count($nuevo->tipologias) ?> ítems</strong></div>
                    </div>
                </div>
            </div>

            <p style="font-size: 12.5px; color: var(--text-muted); line-height: 1.5; margin-bottom: 22px;">
                Si decide <strong>Reimportar</strong>, la información del presupuesto se actualizará desde la nueva planilla y volverá al estado borrador para su revisión. Se creará automáticamente una <strong>copia de seguridad</strong> del estado actual para preservar total trazabilidad.
            </p>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding-top: 16px; border-top: 1px solid var(--border);">
                <a href="<?= url('/' . 'presupuestos/importar?cancel_token=' . (urlencode($token))) ?>" class="btn btn-secondary">
                    Cancelar
                </a>
                <form action="<?= url('/presupuestos/importar') ?>" method="POST" style="margin: 0;">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <input type="hidden" name="action" value="confirm_reimport">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
                    <button type="submit" class="btn btn-primary">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Reimportar presupuesto
                    </button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- FORMULARIO DE CARGA DE ARCHIVO -->
        <div class="dropzone-container">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" style="margin-bottom: 24px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <strong style="display:block; margin-bottom:2px;">No se pudo procesar la planilla</strong>
                        <?= htmlspecialchars($error, ENT_QUOTES) ?>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= url('/presupuestos/importar') ?>" method="POST" enctype="multipart/form-data" id="import-form">
                <?= \App\Core\Security\Csrf::field() ?>
                <input type="hidden" name="action" value="upload">
                <input type="file" name="archivo" id="file-input" accept=".xls,.xlsx" style="display: none;">

                <!-- DROPZONE INTERACTIVO -->
                <div class="dropzone" id="dropzone" tabindex="0" role="button" aria-label="Zona para arrastrar o seleccionar planilla Excel">
                    <div class="dropzone-icon-box">
                        <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    </div>
                    <div>
                        <div class="dropzone-title">Arrastre su archivo Excel aquí</div>
                        <div class="dropzone-subtitle">o haga clic para seleccionarlo desde su equipo</div>
                    </div>
                    <div class="dropzone-footer">
                        <span class="dropzone-format-badge">.XLS</span>
                        <span class="dropzone-format-badge">.XLSX</span>
                        <span style="font-size: 11px; color: var(--text-dim);">&bull;</span>
                        <span style="font-size: 11px; color: var(--text-muted);">Hasta <?= (int)$maxMb ?> MB</span>
                    </div>
                </div>

                <!-- PREVIEW DEL ARCHIVO SELECCIONADO (Oculto inicialmente) -->
                <div class="file-preview-box" id="file-preview" style="display: none;">
                    <div class="file-preview-info">
                        <div class="file-preview-icon">
                            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="file-preview-meta">
                            <div class="file-preview-name" id="preview-filename">—</div>
                            <div class="file-preview-size" id="preview-filesize">—</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline" id="btn-remove-file" style="padding: 6px 12px; font-size: 12px;" title="Cambiar por otro archivo">
                        Cambiar
                    </button>
                </div>

                <!-- BOTONES DE ACCIÓN -->
                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary">
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary" id="btn-submit" disabled>
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Importar presupuesto
                    </button>
                </div>
            </form>
        </div>

        <script>
            (function() {
                var dropzone = document.getElementById('dropzone');
                var fileInput = document.getElementById('file-input');
                var filePreview = document.getElementById('file-preview');
                var previewFilename = document.getElementById('preview-filename');
                var previewFilesize = document.getElementById('preview-filesize');
                var btnRemove = document.getElementById('btn-remove-file');
                var btnSubmit = document.getElementById('btn-submit');
                var form = document.getElementById('import-form');

                function formatBytes(bytes) {
                    if (bytes === 0) return '0 Bytes';
                    var k = 1024;
                    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    var i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                }

                function handleFileSelection(file) {
                    if (!file) return;

                    var name = file.name;
                    var ext = name.split('.').pop().toLowerCase();
                    if (ext !== 'xls' && ext !== 'xlsx') {
                        alert('Formato no permitido. Por favor seleccione un archivo .xls o .xlsx.');
                        resetFile();
                        return;
                    }

                    previewFilename.textContent = file.name;
                    previewFilesize.textContent = formatBytes(file.size);
                    filePreview.style.display = 'flex';
                    dropzone.style.display = 'none';
                    btnSubmit.disabled = false;
                }

                function resetFile() {
                    fileInput.value = '';
                    filePreview.style.display = 'none';
                    dropzone.style.display = 'flex';
                    btnSubmit.disabled = true;
                }

                // Clic en dropzone abre el selector nativo
                dropzone.addEventListener('click', function() {
                    fileInput.click();
                });

                dropzone.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        fileInput.click();
                    }
                });

                fileInput.addEventListener('change', function() {
                    if (fileInput.files && fileInput.files[0]) {
                        handleFileSelection(fileInput.files[0]);
                    }
                });

                btnRemove.addEventListener('click', function(e) {
                    e.stopPropagation();
                    resetFile();
                });

                // Drag & Drop
                ['dragenter', 'dragover'].forEach(function(eventName) {
                    dropzone.addEventListener(eventName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('dragover');
                    }, false);
                });

                ['dragleave', 'drop'].forEach(function(eventName) {
                    dropzone.addEventListener(eventName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.remove('dragover');
                    }, false);
                });

                dropzone.addEventListener('drop', function(e) {
                    var dt = e.dataTransfer;
                    if (dt && dt.files && dt.files[0]) {
                        fileInput.files = dt.files;
                        handleFileSelection(dt.files[0]);
                    }
                }, false);

                // Estado de procesamiento al enviar
                form.addEventListener('submit', function() {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" class="spin"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M4 12a8 8 0 018-8"></path></svg> Procesando planilla...';
                });
            })();
        </script>
    <?php endif; ?>

</div>
