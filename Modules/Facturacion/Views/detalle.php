<?php
declare(strict_types=1);

/** @var array<string, mixed> $presupuesto */
/** @var \App\Modules\Facturacion\Domain\FacturaAdjunta|null $factura */
/** @var string $estadoFacturacion */
/** @var string|null $error */
/** @var string|null $success */

$id = (string)$presupuesto['id'];
$estaFacturado = ($estadoFacturacion === 'FACTURADO' && $factura !== null);
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/facturacion') ?>">Facturación</a>
    <span class="separator">/</span>
    <span class="current">Presupuesto #<?= htmlspecialchars((string)$presupuesto['numero'], ENT_QUOTES) ?></span>
</div>

<div style="max-width: 880px; margin: 0 auto;">
    <!-- BARRA SUPERIOR DE ACCIONES -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
        <a href="<?= url('/facturacion') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 7px; font-weight: 600; padding: 7px 14px; font-size: 13px;">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Volver a Facturación</span>
        </a>

        <?php if ($estaFacturado): ?>
            <span class="badge-factura-facturado">Comprobante Adjunto</span>
        <?php else: ?>
            <span class="badge-factura-pendiente">Facturación Pendiente</span>
        <?php endif; ?>
    </div>

    <!-- MENSAJES DE ESTADO / ERROR -->
    <?php if (!empty($error)): ?>
        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; color: #fca5a5; font-size: 13.5px; font-weight: 600;">
            <svg style="width: 20px; height: 20px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; color: #6ee7b7; font-size: 13.5px; font-weight: 600;">
            <svg style="width: 20px; height: 20px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <div><?= htmlspecialchars($success, ENT_QUOTES) ?></div>
        </div>
    <?php endif; ?>

    <!-- TARJETA RESUMEN DEL PRESUPUESTO (JERARQUÍA CLARA) -->
    <div class="facturacion-detail-header-card">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px; flex-wrap: wrap;">
                    <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; font-family: var(--font-mono, monospace); letter-spacing: -0.3px;">
                        Presupuesto #<?= htmlspecialchars((string)$presupuesto['numero'], ENT_QUOTES) ?>
                    </h1>
                    <?php if ($estaFacturado): ?>
                        <span class="badge-factura-facturado">Facturado</span>
                    <?php else: ?>
                        <span class="badge-factura-pendiente">Pendiente</span>
                    <?php endif; ?>
                </div>
                <div style="font-size: 13px; color: #64748b;">
                    Documento CONFIRMADO &bull; <?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?>
                </div>
            </div>

            <div style="text-align: right; background: var(--surface-secondary, #f8fafc); padding: 10px 18px; border-radius: 10px; border: 1px solid var(--border, #e2e8f0);">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 2px;">
                    Importe Total
                </div>
                <div style="font-size: 22px; font-weight: 800; color: #0f172a; font-family: var(--font-mono, monospace);">
                    $ <?= number_format((float)$presupuesto['total'], 2, ',', '.') ?>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; border-top: 1px solid var(--border, #e2e8f0); padding-top: 16px;">
            <div>
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 3px;">Cliente</div>
                <div style="font-size: 14.5px; font-weight: 700; color: #0f172a;"><?= htmlspecialchars((string)$presupuesto['cliente'], ENT_QUOTES) ?></div>
            </div>
            <div>
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 3px;">Obra</div>
                <div style="font-size: 13.5px; color: #334155;"><?= htmlspecialchars((string)$presupuesto['obra'], ENT_QUOTES) ?></div>
            </div>
            <div>
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin-bottom: 3px;">Fecha Documento</div>
                <div style="font-size: 13px; color: #475569; font-family: var(--font-mono, monospace); font-weight: 600;"><?= htmlspecialchars((string)$presupuesto['fecha'], ENT_QUOTES) ?></div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN DE FACTURACIÓN -->
    <?php if ($estaFacturado): ?>
        <!-- ESTADO FACTURADO: INFORMACIÓN DEL ARCHIVO Y ACCIONES -->
        <div class="facturacion-upload-card">
            <div class="facturacion-upload-header">
                <div style="font-size: 15px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <svg style="width: 18px; height: 18px; color: #059669;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Factura Adjunta Actual</span>
                </div>
                <div style="font-size: 12.5px; color: #64748b;">
                    Adjuntado el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($factura->fechaAdjuntado)), ENT_QUOTES) ?>
                </div>
            </div>

            <div class="facturacion-upload-body">
                <!-- TARJETA DEL ARCHIVO PDF -->
                <div class="factura-file-preview-card">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div class="factura-file-icon">
                            <svg style="width: 24px; height: 24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <div style="font-size: 14.5px; font-weight: 700; color: #0f172a; margin-bottom: 2px;">
                                <?= htmlspecialchars($factura->nombreOriginal, ENT_QUOTES) ?>
                            </div>
                            <div style="font-size: 12px; color: #64748b;">
                                Documento PDF &bull; Almacenamiento Seguro Privado
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px;">
                        <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars($id, ENT_QUOTES)) . '/archivo') ?>" target="_blank" class="btn btn-primary" style="padding: 8px 16px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Ver Factura</span>
                        </a>
                        <a href="<?= url('/' . 'facturacion/' . (htmlspecialchars($id, ENT_QUOTES)) . '/archivo?download=1') ?>" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Descargar</span>
                        </a>
                    </div>
                </div>

                <?php if ($factura->observacion): ?>
                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-left: 3px solid #0284c7; padding: 12px 16px; border-radius: 6px; font-size: 13px; color: #0369a1; margin-bottom: 22px;">
                        <strong style="color: #0c4a6e;">Observación / Comprobante:</strong> <?= htmlspecialchars($factura->observacion, ENT_QUOTES) ?>
                    </div>
                <?php endif; ?>

                <!-- REEMPLAZAR FACTURA -->
                <div style="border-top: 1px solid var(--border, #e2e8f0); padding-top: 22px; margin-top: 20px;">
                    <h3 style="font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">
                        Reemplazar Documento de Factura
                    </h3>
                    <p style="font-size: 12.5px; color: #64748b; margin: 0 0 14px 0;">
                        Seleccione un nuevo comprobante PDF en caso de rectificación o reemplazo de la factura emitida.
                    </p>

                    <form method="POST" action="<?= url('/' . 'facturacion/' . (htmlspecialchars($id, ENT_QUOTES)) . '/reemplazar') ?>" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                        <?= \App\Core\Security\Csrf::field() ?>
                        <div>
                            <input type="file" name="archivo" accept=".pdf,application/pdf" required class="form-control" style="padding: 8px 12px;">
                        </div>
                        <div>
                            <input type="text" name="observacion" value="<?= htmlspecialchars((string)($factura->observacion ?? ''), ENT_QUOTES) ?>" placeholder="Actualizar observación o número de factura (opcional)" class="form-control">
                        </div>
                        <div>
                            <button type="submit" class="btn btn-secondary" style="font-size: 12.5px; font-weight: 600; padding: 8px 16px;">
                                Reemplazar Factura
                            </button>
                        </div>
                    </form>
                </div>

                <!-- QUITAR FACTURA -->
                <div class="facturacion-danger-card">
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #b91c1c; margin-bottom: 2px;">
                            Quitar Factura Adjunta
                        </div>
                        <div style="font-size: 12px; color: #64748b;">
                            El presupuesto volverá automáticamente al grupo de <strong>PENDIENTES</strong> de facturar.
                        </div>
                    </div>
                    <form method="POST" action="<?= url('/' . 'facturacion/' . (htmlspecialchars($id, ENT_QUOTES)) . '/quitar') ?>" onsubmit="return confirm('¿Está seguro de que desea quitar la factura adjunta de este presupuesto? Volverá al estado PENDIENTE.');">
                        <?= \App\Core\Security\Csrf::field() ?>
                        <button type="submit" class="btn btn-outline" style="color: #dc2626; border-color: #fca5a5; font-size: 12px; font-weight: 600; padding: 7px 14px;">
                            Quitar Factura
                        </button>
                    </form>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- ESTADO PENDIENTE: FORMULARIO DE ALTA / ADJUNTAR -->
        <div class="facturacion-upload-card">
            <div class="facturacion-upload-header">
                <div style="font-size: 15px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <svg style="width: 18px; height: 18px; color: #d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Adjuntar Factura PDF</span>
                </div>
                <div style="font-size: 12px; color: #b45309; font-weight: 700;">
                    Estado actual: PENDIENTE
                </div>
            </div>

            <form method="POST" action="<?= url('/' . 'facturacion/' . (htmlspecialchars($id, ENT_QUOTES)) . '/adjuntar') ?>" enctype="multipart/form-data">
                <?= \App\Core\Security\Csrf::field() ?>
                <div class="facturacion-upload-body">
                    <div class="cliente-form-group" style="margin-bottom: 20px;">
                        <label for="archivo_pdf">Archivo de Factura (PDF) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="file" id="archivo_pdf" name="archivo" accept=".pdf,application/pdf" required class="cliente-input" style="padding: 10px;">
                        <span class="form-help">Únicamente archivos PDF originales (máx. 15 MB). Se validará la autenticidad del documento.</span>
                        <div id="selected-file-name" style="display: none; font-size: 12px; color: #34d399; font-weight: 600; margin-top: 6px;"></div>
                    </div>

                    <div class="cliente-form-group">
                        <label for="observacion">Observaciones / Número de Comprobante Interno</label>
                        <input type="text" id="observacion" name="observacion" placeholder="Ej: Factura A Nro 0001-00045892 (opcional)" class="cliente-input">
                        <span class="form-help">Texto libre para registrar número de factura o anotaciones contables.</span>
                    </div>
                </div>

                <div class="cliente-form-footer">
                    <a href="<?= url('/facturacion') ?>" class="btn btn-secondary">
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary" style="font-weight: 700; padding: 9px 20px;">
                        Guardar Factura
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>
