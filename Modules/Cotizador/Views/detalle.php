<?php

declare(strict_types=1);

/** @var array<string, mixed> $cotizacion */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */
/** @var bool $puedeEditar */
/** @var bool $puedeConvertir */
/** @var bool $puedePrecios */

$estado = (string)$cotizacion['estado'];
$badgeColor = match ($estado) {
    'borrador'   => 'background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);',
    'guardada'   => 'background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);',
    'enviada'    => 'background:rgba(139,92,246,0.15); color:#a78bfa; border:1px solid rgba(139,92,246,0.3);',
    'convertida' => 'background:rgba(59,130,246,0.15); color:#60a5fa; border:1px solid rgba(59,130,246,0.3);',
    default      => 'background:rgba(148,163,184,0.15); color:#94a3b8;',
};
$items = (array)($cotizacion['items'] ?? []);
$fechaRaw = (string)($cotizacion['created_at'] ?? $cotizacion['creado_en'] ?? 'now');
$fecha = date('d/m/Y H:i', strtotime($fechaRaw));
?>

<div class="cotizador-container">
    <!-- ENCABEZADO -->
    <div class="module-header" style="margin-bottom: 24px;">
        <div class="module-header-title">
            <div class="module-title-row" style="display:flex; align-items:center; gap:12px;">
                <h1 class="module-title" style="margin:0;">
                    Cotización <?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?>
                </h1>
                <span style="display:inline-block; padding:4px 12px; border-radius:6px; font-size:12px; font-weight:800; text-transform:uppercase; <?= $badgeColor ?>">
                    <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES) ?>
                </span>
            </div>
            <p class="module-subtitle" style="margin:4px 0 0 0; color:#94a3b8; font-size:14px;">
                Registrada el <?= htmlspecialchars($fecha, ENT_QUOTES) ?> &bull; Atendido por <?= htmlspecialchars((string)($cotizacion['usuario_nombre'] ?? 'Mostrador'), ENT_QUOTES) ?>
            </p>
        </div>

        <div class="module-actions" style="display:flex; gap:10px;">
            <a href="<?= url('/cotizador/historial') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Historial
            </a>
            <?php if ($puedeEditar && $estado !== 'convertida'): ?>
                <a href="<?= url('/cotizador/' . $cotizacion['id'] . '/editar') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px; border-color:#f59e0b; color:#f59e0b;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Modificar en Mostrador
                </a>
            <?php endif; ?>
            <a href="<?= url('/cotizador') ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Nueva Cotización
            </a>
        </div>
    </div>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #6ee7b7; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;">
            <strong>¡Éxito!</strong> <?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;">
            <strong>Error:</strong> <?= htmlspecialchars($flashError, ENT_QUOTES) ?>
        </div>
    <?php endif; ?>

    <?php
    $presupuestoVinculado = !empty($cotizacion['presupuesto_id']) ? (string)$cotizacion['presupuesto_id'] : null;
    $esConvertida = ($estado === 'convertida' || $presupuestoVinculado !== null);
    $presupuestoVinculadoUrl = $presupuestoVinculado !== null ? url('/presupuestos/' . rawurlencode($presupuestoVinculado)) : null;
    ?>
    <?php if ($esConvertida): ?>
        <div class="cotizador-card-white" style="padding: 16px 20px; margin-bottom: 20px; border: 1px solid rgba(59, 130, 246, 0.35); background: rgba(59, 130, 246, 0.08); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <div style="font-size: 13px; font-weight: 800; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.4px;">
                    Cotización Convertida a Presupuesto Formal
                </div>
                <div style="font-size: 13.5px; color: var(--murano-text); margin-top: 3px;">
                    <?php if ($presupuestoVinculado !== null): ?>
                        Presupuesto generado: <strong>#<?= htmlspecialchars($presupuestoVinculado, ENT_QUOTES) ?></strong>
                    <?php endif; ?>
                    <?php if (!empty($cotizacion['convertido_el'])): ?>
                        &bull; Convertida el <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$cotizacion['convertido_el'])), ENT_QUOTES) ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($presupuestoVinculadoUrl !== null): ?>
                <a href="<?= htmlspecialchars($presupuestoVinculadoUrl, ENT_QUOTES) ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Ver Presupuesto #<?= htmlspecialchars($presupuestoVinculado, ENT_QUOTES) ?>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- TARJETAS DE DATOS DE CLIENTE Y CONDICIONES -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:20px; margin-bottom:24px;">
        
        <div class="cotizador-card-white" style="padding:18px 22px;">
            <h3 style="font-size:13px; text-transform:uppercase; letter-spacing:0.5px; color:var(--murano-text-secondary); margin:0 0 12px 0;">Datos del Cliente</h3>
            <div style="font-size:16px; font-weight:800; color:var(--murano-text); margin-bottom:6px;">
                <?= htmlspecialchars((string)$cotizacion['cliente_nombre'], ENT_QUOTES) ?>
            </div>
            <?php if (!empty($cotizacion['cliente_telefono'])): ?>
                <div style="font-size:13px; color:var(--murano-text); margin-bottom:3px;">
                    📞 Teléfono / WA: <strong><?= htmlspecialchars((string)$cotizacion['cliente_telefono'], ENT_QUOTES) ?></strong>
                </div>
            <?php endif; ?>
            <?php if (!empty($cotizacion['cliente_email'])): ?>
                <div style="font-size:13px; color:var(--murano-text-secondary); margin-bottom:3px;">
                    ✉️ Email: <?= htmlspecialchars((string)$cotizacion['cliente_email'], ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($cotizacion['cliente_direccion'])): ?>
                <div style="font-size:13px; color:var(--murano-text-secondary); margin-bottom:3px;">
                    📍 Dirección: <?= htmlspecialchars((string)$cotizacion['cliente_direccion'], ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($cotizacion['cliente_cuit_dni'])): ?>
                <div style="font-size:13px; color:var(--murano-text-secondary);">
                    🆔 CUIT / DNI: <?= htmlspecialchars((string)$cotizacion['cliente_cuit_dni'], ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="cotizador-card-white" style="padding:18px 22px;">
            <h3 style="font-size:13px; text-transform:uppercase; letter-spacing:0.5px; color:var(--murano-text-secondary); margin:0 0 12px 0;">Condiciones Comerciales</h3>
            <div style="display:flex; flex-direction:column; gap:6px; font-size:13px; color:var(--murano-text);">
                <div>Condición Fiscal: <strong><?= htmlspecialchars((string)($cotizacion['iva_condicion'] ?? 'Consumidor final'), ENT_QUOTES) ?></strong> <?= (!empty($cotizacion['iva_condicion']) && $cotizacion['iva_condicion'] === '+ IVA') ? ' (' . ((float)($cotizacion['alicuota_iva'] ?? 0.21) * 100) . '%)' : '' ?></div>
                <div>Vigencia de precios: <strong><?= (int)$cotizacion['validez_dias'] ?> días</strong> (hasta el <?= date('d/m/Y', strtotime($fechaRaw . " + {$cotizacion['validez_dias']} days")) ?>)</div>
                <div>Tarifas aplicadas: <span class="badge" style="background:rgba(0,140,97,0.12); color:var(--murano-success); font-weight:700; border:1px solid rgba(0,140,97,0.3);">Snapshot Inmutable Verificado</span></div>
                <div>Observaciones: <em><?= !empty($cotizacion['observaciones']) ? htmlspecialchars((string)$cotizacion['observaciones'], ENT_QUOTES) : 'Sin observaciones adicionales.' ?></em></div>
            </div>
        </div>

    </div>

    <!-- TABLA DE PRODUCTOS DETALLADA -->
    <div class="cotizador-card-white" style="padding:0; overflow:hidden; margin-bottom:24px;">
        <div class="cotizador-card-header" style="padding:16px 20px; border-bottom:1px solid var(--murano-border);">
            <h2 class="cotizador-card-title" style="margin:0; font-size:16px; color:var(--murano-text);">Detalle de Productos Cotizados</h2>
            <span class="badge" style="background:var(--murano-surface-muted); color:var(--murano-text); border:1px solid var(--murano-border); font-weight:700;"><?= count($items) ?> ítems</span>
        </div>

        <div style="overflow-x:auto;">
            <table class="table-cotizador-historial">
                <thead>
                    <tr>
                        <th style="padding:12px 16px; width:40px;">#</th>
                        <th style="padding:12px 16px;">Familia</th>
                        <th style="padding:12px 16px;">Descripción y Especificaciones</th>
                        <th style="padding:12px 16px; text-align:center;">Medidas</th>
                        <th style="padding:12px 16px; text-align:center;">Cant</th>
                        <th style="padding:12px 16px; text-align:right;">P. Unitario</th>
                        <th style="padding:12px 16px; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($items as $it): ?>
                        <?php
                        $params = [];
                        if (!empty($it['parametros_calculo_json'])) {
                            $params = json_decode((string)$it['parametros_calculo_json'], true) ?: [];
                        }
                        ?>
                        <tr class="historial-row">
                            <td style="padding:14px 16px; font-weight:700; color:var(--murano-text-secondary);"><?= $i++ ?></td>
                            <td style="padding:14px 16px;">
                                <span class="badge" style="background:var(--murano-surface-muted); color:var(--murano-text); border:1px solid var(--murano-border); font-size:11px; text-transform:uppercase; font-weight:700;">
                                    <?= htmlspecialchars((string)$it['tipo_producto'], ENT_QUOTES) ?>
                                </span>
                            </td>
                            <td style="padding:14px 16px;">
                                <strong style="color:var(--murano-text); display:block; font-size:14px;"><?= htmlspecialchars((string)$it['descripcion'], ENT_QUOTES) ?></strong>
                                <?php if (!empty($params)): ?>
                                    <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:4px; font-size:11px; color:var(--murano-text-secondary);">
                                        <?php if (!empty($params['tipologia'])): ?>
                                            <span>Tipología: <strong><?= htmlspecialchars((string)$params['tipologia'], ENT_QUOTES) ?></strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['kg_estimados']) && !empty($esAdmin)): ?>
                                            <span>Kg: <strong><?= number_format((float)$params['kg_estimados'], 2) ?> kg</strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['superficie_m2']) || !empty($params['superficie'])): ?>
                                            <span>Sup: <strong><?= number_format((float)($params['superficie_m2'] ?? $params['superficie']), 2) ?> m²</strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['perimetro_m']) || !empty($params['perimetro_ml'])): ?>
                                            <span>Perímetro: <strong><?= number_format((float)($params['perimetro_m'] ?? $params['perimetro_ml']), 2) ?> m</strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['marco']) || !empty($params['marco_perimetral'])): ?>
                                            <span style="color:#047857; font-weight:700;">✓ Marco perimetral<?php if (!empty($params['precio_marco'])): ?> ($<?= number_format((float)$params['precio_marco'], 2, ',', '.') ?>)<?php endif; ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['pulido']) || (!empty($params['precio_pulido']) && (float)$params['precio_pulido'] > 0)): ?>
                                            <span>Pulido: $<?= number_format((float)$params['precio_pulido'], 2, ',', '.') ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($params['biselado']) || (!empty($params['precio_biselado']) && (float)$params['precio_biselado'] > 0)): ?>
                                            <span>Biselado: $<?= number_format((float)$params['precio_biselado'], 2, ',', '.') ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px 16px; text-align:center; color:var(--murano-text); font-size:13px;">
                                <?php if (!empty($it['ancho_mm']) && !empty($it['alto_mm'])): ?>
                                    <?= (int)$it['ancho_mm'] ?> × <?= (int)$it['alto_mm'] ?> mm
                                    <small style="color:var(--murano-text-secondary); display:block;"><?= number_format((float)$it['ancho_m'], 2) ?> × <?= number_format((float)$it['alto_m'], 2) ?> m</small>
                                <?php else: ?>
                                    <span style="color:var(--murano-text-secondary);">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px 16px; text-align:center; font-weight:800; color:var(--murano-text); font-size:14px;">
                                <?= (int)$it['cantidad'] ?>
                            </td>
                            <td style="padding:14px 16px; text-align:right; font-weight:700; color:var(--murano-text);">
                                $<?= number_format((float)$it['precio_unitario'], 2, ',', '.') ?>
                            </td>
                            <td style="padding:14px 16px; text-align:right; font-weight:800; color:var(--murano-success); font-size:15px;">
                                $<?= number_format((float)$it['subtotal'], 2, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- TOTALES -->
        <?php
        $condFiscal = (string)($cotizacion['iva_condicion'] ?? 'Consumidor final');
        $esPlus = ($condFiscal === '+ IVA');
        $alicPorc = (float)($cotizacion['alicuota_iva'] ?? 0.21) * 100;
        $condFiscalTexto = $esPlus ? "+ IVA ({$alicPorc}%)" : "Consumidor final";
        ?>
        <div style="background:#2D2D2D; padding:20px 24px; border-top:1px solid var(--murano-border); display:flex; justify-content:flex-end; color:#FFFFFF;">
            <div style="width:340px; display:flex; flex-direction:column; gap:8px;">
                <div style="display:flex; justify-content:space-between; font-size:14px; color:#A0AAB8;">
                    <span>Subtotal General:</span>
                    <strong style="color:#FFFFFF;">$<?= number_format((float)$cotizacion['subtotal'], 2, ',', '.') ?></strong>
                </div>

                <div style="display:flex; justify-content:space-between; font-size:13px; color:#A0AAB8;">
                    <span>Condición Fiscal:</span>
                    <strong style="color:#FFFFFF;"><?= htmlspecialchars($condFiscalTexto, ENT_QUOTES) ?></strong>
                </div>

                <?php if ((float)$cotizacion['descuento_porcentaje'] > 0 || (float)$cotizacion['descuento_monto'] > 0): ?>
                    <div style="display:flex; justify-content:space-between; font-size:14px; color:#f87171;">
                        <span>Descuento (<?= number_format((float)$cotizacion['descuento_porcentaje'], 1) ?>%):</span>
                        <strong>-$<?= number_format((float)$cotizacion['descuento_monto'], 2, ',', '.') ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($esPlus): ?>
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:#A0AAB8;">
                        <span>Base Imponible:</span>
                        <strong class="mono" style="color:#FFFFFF;">$<?= number_format((float)($cotizacion['base_imponible'] ?? ($cotizacion['subtotal'] - ($cotizacion['descuento_monto'] ?? 0))), 2, ',', '.') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--murano-orange);">
                        <span>IVA Calculado (<?= (float)$alicPorc ?>%):</span>
                        <strong class="mono" style="color:var(--murano-orange);">$<?= number_format((float)($cotizacion['iva_monto'] ?? 0), 2, ',', '.') ?></strong>
                    </div>
                <?php endif; ?>

                <div style="display:flex; justify-content:space-between; align-items:center; font-size:18px; font-weight:800; padding-top:8px; border-top:1px solid rgba(255,255,255,0.15); color:var(--murano-orange);">
                    <span style="color:#FFFFFF; font-size:14px; letter-spacing:0.5px;">TOTAL GENERAL:</span>
                    <span style="font-size:22px; color:var(--murano-orange);">$<?= number_format((float)$cotizacion['total'], 2, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ACCIONES COMERCIALES Y SALIDAS -->
    <?php
    $empresaNombre = (string)company('nombre_comercial', 'Murano Proyectos');
    $empresaRubro  = (string)company('rubro', 'Carpintería de Aluminio y Vidrios');

    $nombreGuardado = trim((string)($cotizacion['cliente_nombre'] ?? ''));
    if ($nombreGuardado !== '' && $nombreGuardado !== 'Consumidor Final') {
        $saludoWa = "Hola {$nombreGuardado},";
    } else {
        $saludoWa = "Hola,";
    }

    // Regla de resumen comercial de ítems
    $lineasItems = [];
    $maxItemsResumen = 5;
    $totalItems = count($items);

    foreach (array_slice($items, 0, $maxItemsResumen) as $it) {
        $cant = (int)($it['cantidad'] ?? 1);
        $desc = (string)($it['descripcion'] ?? '');
        $desc = str_replace(['Línea Línea', 'Espejo Espejo', 'Mampara de Baño Mampara'], ['Línea', 'Espejo', 'Mampara'], $desc);
        $lineasItems[] = "• " . ($cant > 1 ? "{$cant}x " : "") . $desc;
    }

    if ($totalItems > $maxItemsResumen) {
        $restantes = $totalItems - $maxItemsResumen;
        $lineasItems[] = "• ... y {$restantes} " . ($restantes === 1 ? "producto más." : "productos más.") . "\n  (Ver detalle completo en el PDF adjunto)";
    }

    $resumenItemsTxt = implode("\n", $lineasItems);
    $totalFormateado = number_format((float)$cotizacion['total'], 2, ',', '.');

    // Mensaje comercial WhatsApp sin URLs internas ni técnicas
    $mensajeWaDefault = "*{$empresaNombre}*\n\n"
        . "{$saludoWa}\n"
        . "te compartimos la cotización N.º *{$cotizacion['numero']}* solicitada.\n\n"
        . "*Resumen:*\n"
        . $resumenItemsTxt . "\n\n"
        . "*Condición:* {$condFiscalTexto}\n"
        . "*Total:* $ {$totalFormateado}\n\n"
        . "Adjuntamos el PDF formal de la cotización para su revisión.\n\n"
        . "Ante cualquier consulta, quedamos a disposición.\n"
        . "Muchas gracias.\n\n"
        . "*{$empresaNombre}*\n"
        . "_{$empresaRubro}_";

    $empresaSlug = (string)company('alias', (string)company('nombre_comercial', 'Murano'));
    $empresaNombreLimpio = preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $empresaSlug)[0] ?: 'Murano');
    $pdfFileName = 'Cotizacion_' . $empresaNombreLimpio . '_' . $cotizacion['numero'] . '.pdf';
    $pdfDownloadUrl = url('/cotizador/' . $cotizacion['id'] . '/pdf?download=1');
    ?>
    <div class="cotizador-card-white" style="padding:20px 24px;">
        <h3 style="font-size:13px; text-transform:uppercase; letter-spacing:0.5px; color:var(--murano-text-secondary); margin:0 0 12px 0;">Salidas y Acciones Comerciales</h3>
        <div style="display:flex; flex-wrap:wrap; gap:12px;">
            <a href="<?= url('/cotizador/' . $cotizacion['id'] . '/imprimir') ?>" target="_blank" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Imprimir Cotización
            </a>
            <a href="<?= $pdfDownloadUrl ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:8px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Descargar PDF (<?= htmlspecialchars($pdfFileName, ENT_QUOTES) ?>)
            </a>
            <button type="button" id="btnAbrirModalWa" class="btn btn-action-whatsapp" style="display:inline-flex; align-items:center; gap:8px;">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                Compartir por WhatsApp
            </button>
            <?php if ($esConvertida && $presupuestoVinculadoUrl !== null): ?>
                <a href="<?= htmlspecialchars($presupuestoVinculadoUrl, ENT_QUOTES) ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px; background:#1d4ed8; border-color:#1e40af;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Ver Presupuesto Formal (#<?= htmlspecialchars((string)$presupuestoVinculado, ENT_QUOTES) ?>)
                </a>
            <?php elseif (!empty($puedeConvertir)): ?>
                <form id="formConvertirPresupuesto" method="POST" action="<?= url('/cotizador/' . (int)$cotizacion['id'] . '/convertir-presupuesto') ?>" style="display:inline;" onsubmit="return confirmarConversionPresupuesto(this);">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <button type="submit" id="btnConvertirPresupuesto" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px; background:#059669; border-color:#047857;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Convertir a Presupuesto Formal
                    </button>
                </form>
                <script>
                function confirmarConversionPresupuesto(form) {
                    if (!window.confirm('¿Convertir esta cotización en un Presupuesto formal del sistema?\n\nSe conservarán exactamente sus precios, descuentos, condición fiscal y snapshot original, y la cotización quedará bloqueada contra ediciones.')) {
                        return false;
                    }
                    const btn = form.querySelector('#btnConvertirPresupuesto');
                    if (btn) {
                        btn.disabled = true;
                        btn.style.opacity = '0.7';
                        btn.textContent = 'Convirtiendo a Presupuesto...';
                    }
                    return true;
                }
                </script>
            <?php else: ?>
                <button type="button" class="btn btn-secondary" disabled title="<?= $estado === 'anulada' ? 'Cotización anulada' : 'No autorizado o ya procesada' ?>" style="opacity:0.6; cursor:not-allowed; display:inline-flex; align-items:center; gap:8px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <?= $estado === 'anulada' ? 'Cotización Anulada' : 'Convertir a Presupuesto Formal' ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL WHATSAPP INTERACTIVO -->
<?php
$cotizacionIdWa = (int)$cotizacion['id'];
$clienteTelefonoWa = (string)($cotizacion['cliente_telefono'] ?? '');
require __DIR__ . '/partials/modal_whatsapp.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalWhatsApp');
    const btnAbrir = document.getElementById('btnAbrirModalWa');
    const btnCerrar = document.getElementById('btnCerrarModalWa');
    const btnCancelar = document.getElementById('btnCancelarModalWa');
    const btnConfirmar = document.getElementById('btnConfirmarEnviarWa');
    const btnCopiar = document.getElementById('btnCopiarTextoWa');
    const inputTel = document.getElementById('wa_telefono');
    const inputMsg = document.getElementById('wa_mensaje');
    const chkMarcar = document.getElementById('wa_marcar_enviada');
    const chkDescargar = document.getElementById('wa_descargar_pdf_auto');
    const btnDescargar = document.getElementById('btnDescargarPdfModal');

    if (btnAbrir && modal) {
        btnAbrir.addEventListener('click', () => {
            modal.style.display = 'flex';
        });

        // Si viene con parámetro ?abrir_wa=1, abrir modal automáticamente
        if (new URLSearchParams(window.location.search).get('abrir_wa') === '1') {
            modal.style.display = 'flex';
        }
    }

    const cerrarModal = () => {
        if (modal) modal.style.display = 'none';
    };

    if (btnCerrar) btnCerrar.addEventListener('click', cerrarModal);
    if (btnCancelar) btnCancelar.addEventListener('click', cerrarModal);

    if (btnCopiar && inputMsg) {
        btnCopiar.addEventListener('click', async () => {
            const originalText = btnCopiar.innerHTML;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(inputMsg.value);
                } else {
                    inputMsg.select();
                    document.execCommand('copy');
                }
                btnCopiar.innerHTML = '✓ ¡Copiado!';
                btnCopiar.style.color = '#10b981';
                setTimeout(() => {
                    btnCopiar.innerHTML = originalText;
                    btnCopiar.style.color = '#60a5fa';
                }, 2000);
            } catch (err) {
                inputMsg.select();
                document.execCommand('copy');
            }
        });
    }

    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', function () {
            let tel = (inputTel ? inputTel.value : '').replace(/[^0-9]/g, '');
            if (tel.length === 10 && !tel.startsWith('54')) {
                tel = '549' + tel;
            } else if (tel.length === 11 && tel.startsWith('0')) {
                tel = '549' + tel.substring(1);
            }
            const msg = inputMsg ? inputMsg.value : '';

            // Descargar PDF automáticamente si está tildado
            if (chkDescargar && chkDescargar.checked && btnDescargar) {
                // Disparo de descarga directa
                const enlaceDescarga = document.createElement('a');
                enlaceDescarga.href = btnDescargar.href;
                enlaceDescarga.setAttribute('download', '');
                document.body.appendChild(enlaceDescarga);
                enlaceDescarga.click();
                document.body.removeChild(enlaceDescarga);
            }

            if (chkMarcar && chkMarcar.checked) {
                // Marcar como enviada en el servidor
                fetch('<?= url('/cotizador/' . $cotizacion['id'] . '/marcar-enviada') ?>', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': <?= json_encode(\App\Core\Security\Csrf::token()) ?>
                    }
                }).then(() => {
                    // Actualizar badge visual si existe
                    const badge = document.querySelector('.module-title-row .badge');
                    if (badge) {
                        badge.textContent = 'Enviada';
                        badge.style.background = 'rgba(139,92,246,0.15)';
                        badge.style.color = '#a78bfa';
                        badge.style.border = '1px solid rgba(139,92,246,0.3)';
                    }
                }).catch(() => {});
            }

            // Construir URL de WhatsApp
            let waUrl = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(msg);
            if (tel) {
                waUrl += '&phone=' + encodeURIComponent(tel);
            }

            window.open(waUrl, '_blank');
            cerrarModal();
        });
    }
});
</script>
