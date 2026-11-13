<?php
/**
 * Modal Unificada de WhatsApp del Cotizador MuranoV2
 * Reutilizada en Mostrador (/cotizador), Detalle (/cotizador/{id}) e Historial.
 */
$pdfFileName = $pdfFileName ?? 'Cotizacion.pdf';
$pdfDownloadUrl = $pdfDownloadUrl ?? '#';
$clienteTelefonoWa = $clienteTelefonoWa ?? '';
$mensajeWaDefault = $mensajeWaDefault ?? '';
$cotizacionIdWa = $cotizacionIdWa ?? 0;
?>
<!-- MODAL WHATSAPP INTERACTIVO UNIFICADO -->
<div id="modalWhatsApp" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(23, 28, 38, 0.75); z-index:99999; align-items:center; justify-content:center; padding:16px; backdrop-filter:blur(4px);">
    <div style="background:var(--murano-primary-dark, #494949); border:1px solid rgba(255, 255, 255, 0.15); border-radius:12px; width:100%; max-width:580px; box-shadow:0 20px 40px rgba(0,0,0,0.3); overflow:hidden; color:#FFFFFF;">
        <div style="padding:16px 20px; background:#383838; border-bottom:1px solid rgba(255, 255, 255, 0.12); display:flex; justify-content:space-between; align-items:center;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="color:#25d366; display:flex;">
                    <svg width="22" height="22" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                </span>
                <h3 style="margin:0; font-size:15px; color:#FFFFFF; font-weight:700;">Enviar Cotización por WhatsApp</h3>
            </div>
            <button type="button" id="btnCerrarModalWa" style="background:none; border:none; color:#D5D9DF; font-size:22px; cursor:pointer; line-height:1; padding:2px 6px; border-radius:4px;">&times;</button>
        </div>
        <div style="padding:20px; display:flex; flex-direction:column; gap:14px;">
            <!-- CARD DE DOCUMENTO PRINCIPAL -->
            <div style="background:#383838; border:1px solid rgba(255,255,255,0.12); border-radius:8px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="font-size:24px;">📄</span>
                    <div>
                        <div id="wa_pdf_nombre" style="font-weight:700; color:#FFFFFF; font-size:13px; font-family:'JetBrains Mono',monospace;">
                            <?= htmlspecialchars($pdfFileName, ENT_QUOTES) ?>
                        </div>
                        <div style="font-size:11px; color:#D5D9DF;">Documento PDF comercial formal para adjuntar</div>
                    </div>
                </div>
                <a href="<?= $pdfDownloadUrl ?>" id="btnDescargarPdfModal" class="btn btn-secondary btn-sm" style="display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; height:34px; padding:0 12px; border-color:var(--murano-success, #008C61); color:var(--murano-success, #008C61); background:#FFFFFF; text-decoration:none;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Descargar
                </a>
            </div>

            <div>
                <label class="form-label" style="font-size:11.5px; font-weight:600; margin-bottom:4px; color:#FFFFFF; text-transform:uppercase;">Número de WhatsApp del Destinatario:</label>
                <input type="text" id="wa_telefono" class="form-control" placeholder="Ej: 11 5555-1234 o 5491155551234" value="<?= htmlspecialchars((string)$clienteTelefonoWa, ENT_QUOTES) ?>" style="background:#FFFFFF !important; color:#171C26 !important; border:1px solid #D5D9DF !important; border-radius:8px !important; height:38px; font-size:13px; font-weight:600;">
                <small style="color:#D5D9DF; font-size:11px;">El sistema adaptará el prefijo internacional automáticamente al abrir WhatsApp.</small>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                    <label class="form-label" style="font-size:11.5px; font-weight:600; margin:0; color:#FFFFFF; text-transform:uppercase;">Mensaje Comercial:</label>
                    <button type="button" id="btnCopiarTextoWa" style="background:none; border:none; color:var(--murano-orange, #F28C00); font-size:11.5px; font-weight:700; cursor:pointer; padding:0;">
                        📋 Copiar mensaje
                    </button>
                </div>
                <textarea id="wa_mensaje" class="form-control" rows="8" style="background:#FFFFFF !important; color:#171C26 !important; border:1px solid #D5D9DF !important; border-radius:8px !important; font-size:12.5px; font-family:var(--font-sans); resize:vertical; line-height:1.45; padding:8px 12px;"><?= htmlspecialchars($mensajeWaDefault, ENT_QUOTES) ?></textarea>
            </div>

            <div style="display:flex; flex-direction:column; gap:8px; background:#383838; padding:10px 12px; border-radius:8px; border:1px solid rgba(255,255,255,0.1);">
                <label class="custom-checkbox" style="font-size:12.5px; color:#FFFFFF; cursor:pointer; display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" id="wa_descargar_pdf_auto" checked>
                    <span>Descargar PDF comercial automáticamente al presionar "Abrir WhatsApp"</span>
                </label>
                <label class="custom-checkbox" style="font-size:12.5px; color:#FFFFFF; cursor:pointer; display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" id="wa_marcar_enviada">
                    <span>Marcar cotización como <strong>Enviada</strong></span>
                </label>
            </div>
        </div>
        <div style="padding:14px 20px; background:#383838; border-top:1px solid rgba(255, 255, 255, 0.12); display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <button type="button" id="btnCancelarModalWa" class="btn btn-secondary">Cancelar</button>
            <button type="button" id="btnConfirmarEnviarWa" class="btn btn-action-whatsapp" style="background:#25d366 !important; border:1px solid #25d366 !important; color:#FFFFFF !important; font-weight:700;">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                Abrir WhatsApp
            </button>
        </div>
    </div>
</div>
