<?php

declare(strict_types=1);

/** @var \App\Modules\Presupuestos\Domain\Presupuesto $presupuesto */
/** @var string $returnUrl */

$config = require __DIR__ . '/../../../config/app.php';
$company = $config['company'] ?? [];
$emisor = $presupuesto->emisor;
$cliente = $presupuesto->cliente;
$obra = $presupuesto->obra;
$presupuesto->sincronizarDesdeCampos();
$totales = $presupuesto->totales;
$condiciones = $presupuesto->condiciones;

// Datos institucionales del emisor: prioridad al snapshot del presupuesto, fallback a company()
$emisorNombre = !empty($emisor['nombre_comercial']) 
    ? (string)$emisor['nombre_comercial'] 
    : (!empty($emisor['razon_social']) 
        ? (string)$emisor['razon_social'] 
        : (!empty($emisor['empresa']) 
            ? (string)$emisor['empresa'] 
            : (string)company('nombre_comercial', 'Sistema de Gestión')));

$emisorDireccion = !empty($emisor['direccion']) 
    ? (string)$emisor['direccion'] 
    : (string)company('direccion', '');

if (!empty($emisor['localidad']) && !str_contains($emisorDireccion, $emisor['localidad'])) {
    $emisorDireccion .= ' ' . $emisor['localidad'];
}

$emisorTelefono = !empty($emisor['telefono']) ? (string)$emisor['telefono'] : (string)company('telefono', '');
$emisorEmail = !empty($emisor['email']) ? (string)$emisor['email'] : (string)company('email', '');
$emisorWeb = !empty($emisor['web']) 
    ? (string)$emisor['web'] 
    : (!empty($emisor['website']) ? (string)$emisor['website'] : (string)company('web', ''));

// Logo oficial del documento (prioridad a logo del emisor/snapshot, luego company)
if (!empty($emisor['logo'])) {
    $logoUrl = asset((string)$emisor['logo']);
} elseif (!empty($emisor['logo_path'])) {
    $logoUrl = asset((string)$emisor['logo_path']);
} elseif (!empty($emisor['logo_drawing']['archivo'])) {
    $logoUrl = '?img=' . urlencode((string)$emisor['logo_drawing']['archivo']);
} else {
    $companyLogo = (string)company('logo', '');
    $logoUrl = $companyLogo !== '' ? asset($companyLogo) : '';
}

// Colores de tema desde company()
$colorPrimario = (string)company('theme.color_primario', '#d97706');
$colorPrimarioHover = (string)company('theme.color_primario_hover', '#b45309');
$colorAccent = (string)company('theme.color_accent', '#f59e0b');

// Formato de fecha
$fechaDoc = '—';
$rawFec = $presupuesto->fechaNormalizada ?? $presupuesto->fechaOriginal ?? '';
if ($rawFec !== '') {
    $ts = strtotime($rawFec);
    $fechaDoc = ($ts !== false) ? date('d/m/Y', $ts) : $rawFec;
}

$formatCodigoPos = static function (?string $codigo): string {
    if ($codigo === null || trim($codigo) === '') {
        return '';
    }
    $c = trim($codigo);
    if (preg_match('/[\r\n]/', $c)) {
        return (string)preg_replace('/\s*[\r\n]+\s*/u', ' · ', $c);
    }
    if (preg_match('/\s{2,}/', $c)) {
        return (string)preg_replace('/\s{2,}/u', ' · ', $c);
    }
    $tokens = preg_split('/\s+/u', $c);
    if (count($tokens) > 1) {
        $allPosTokens = true;
        foreach ($tokens as $tok) {
            if (!preg_match('/^[A-Za-z]+\d+$/u', $tok)) {
                $allPosTokens = false;
                break;
            }
        }
        if ($allPosTokens) {
            return implode(' · ', $tokens);
        }
    }
    return $c;
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presupuesto #<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?> &mdash; <?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Identidad de Marca Configurable */
            --brand-primary: <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;
            --brand-primary-hover: <?= htmlspecialchars($colorPrimarioHover, ENT_QUOTES) ?>;
            --brand-accent: <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>;
            --brand-soft: rgba(217, 119, 6, 0.08);

            /* Escala de grises técnicos */
            --text-dark: #0f172a;
            --text-body: #1e293b;
            --text-muted: #475569;
            --text-light: #64748b;
            --border: #cbd5e1;
            --border-light: #e2e8f0;
            --border-subtle: #f1f5f9;
            --bg-table-header: #f8fafc;
            --bg-surface: #ffffff;
            --bg-surface-alt: #f8fafc;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #e2e8f0;
            color: var(--text-body);
            font-size: 12.5px;
            line-height: 1.45;
            padding: 24px;
            -webkit-font-smoothing: antialiased;
        }

        /* Tipografía monoespaciada para datos técnicos y cifras */
        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        /* REGLA PRIORITARIA: IMPORTES EN UNA SOLA LÍNEA */
        .money {
            white-space: nowrap !important;
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            font-family: 'JetBrains Mono', monospace;
        }

        /* BARRA SUPERIOR DE ACCIONES (Pantalla únicamente) */
        .preview-controls {
            max-width: 980px;
            margin: 0 auto 20px auto;
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 12px;
            background: #0f172a;
            color: #ffffff;
            padding: 8px 12px;
            border-radius: 8px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
        }

        .btn-action,
        .preview-control-checkbox {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            height: 44px;
            white-space: nowrap;
            box-sizing: border-box;
            border-radius: 6px;
            font-size: 13px;
            font-family: inherit;
            line-height: 1;
            transition: all 0.15s ease;
        }

        .btn-action {
            gap: 8px;
            padding: 0 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            user-select: none;
        }

        .btn-back {
            background: #334155;
            color: #f1f5f9;
            min-width: 250px;
            white-space: nowrap;
        }
        .btn-back:hover {
            background: #475569;
            color: #ffffff;
        }

        .btn-print {
            background: var(--brand-primary);
            color: #ffffff;
            font-weight: 700;
            min-width: 230px;
            white-space: nowrap;
        }
        .btn-print:hover {
            background: var(--brand-primary-hover);
            transform: translateY(-1px);
        }

        .preview-control-checkbox {
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 500;
            color: #e2e8f0;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 0 14px;
            user-select: none;
            gap: 9px;
            white-space: nowrap;
            width: 100%;
        }
        .preview-control-checkbox:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.24);
        }

        @media (max-width: 880px) {
            .preview-controls {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .btn-action,
            .preview-control-checkbox {
                width: 100%;
                min-width: 0;
            }
        }

        /* HOJA DE PAPEL A4 SIMULADA EN PANTALLA */
        .paper-sheet {
            max-width: 980px;
            margin: 0 auto;
            background: #ffffff;
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            padding: 44px 48px;
            position: relative;
        }

        /* CABECERA PRINCIPAL */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            border-bottom: 2.5px solid var(--brand-primary);
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .header-brand-block {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }

        /* Logo oficial con proporción preservada */
        .logo-container {
            margin-bottom: 2px;
        }

        .logo-container img {
            max-width:340px;
            max-height: 75px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .company-contact {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.45;
        }

        .company-website-link {
            display: inline-block;
            color: var(--brand-primary);
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }

        .company-website-link:hover {
            text-decoration: underline;
        }

        .footer-qr-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            padding: 3px;
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 5px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            flex-shrink: 0;
        }

        .footer-qr-container img {
            width: 48px;
            height: 48px;
            display: block;
        }

        .footer-qr-label {
            font-size: 7.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
        }

        .doc-meta {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 3px;
        }

        .doc-tag {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--brand-primary);
            background: var(--brand-soft);
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #fde68a;
            display: inline-block;
            margin-bottom: 1px;
        }

        .doc-meta-number {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .doc-meta-date {
            font-size: 11.5px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .doc-meta-sub {
            font-size: 10px;
            color: var(--text-light);
            margin-top: 1px;
        }

        /* BANNER DE CLIENTE Y OBRA (COMPACTO Y ELEGANTE) */
        .client-project-box {
            display: grid;
            grid-template-columns: 1.1fr 1.3fr;
            gap: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid var(--brand-accent);
            border-radius: 5px;
            padding: 8px 14px;
            margin-bottom: 14px;
        }

        .info-group-title {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-light);
            margin-bottom: 2px;
        }

        .info-group-main {
            font-size: 13px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.25;
        }

        .info-group-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        /* TABLA DE ABERTURAS Y CARPINTERÍAS */
        .table-title {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border-light);
            padding-bottom: 6px;
        }

        table.items-table {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 12px;
            box-sizing: border-box;
        }

        table.items-table th {
            background: var(--bg-table-header);
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10.5px;
            letter-spacing: 0.5px;
            padding: 9px 8px;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            text-align: left;
            box-sizing: border-box;
        }

        table.items-table td {
            padding: 10px 8px;
            border-bottom: 1px solid var(--border-light);
            vertical-align: top;
            box-sizing: border-box;
        }

        table.items-table tr:last-child td {
            border-bottom: 1px solid var(--border);
        }

        .item-code-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            background: #f1f5f9;
            color: var(--text-dark);
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid var(--border);
            font-family: 'JetBrains Mono', monospace;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.2;
            box-sizing: border-box;
        }

        .item-code-badge.additional {
            background: #f8fafc;
            color: var(--text-light);
        }

        .item-drawing-thumb {
            width: auto;
            max-width: 125px;
            max-height: 85px;
            height: auto;
            object-fit: contain;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            background: #ffffff;
            padding: 4px;
            display: block;
            margin: 0 auto;
            box-sizing: border-box;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .no-drawing-placeholder {
            width: 145px;
            max-width: 100%;
            height: 75px;
            border: 1px dashed var(--border);
            border-radius: 5px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
            font-size: 10px;
            text-align: center;
            padding: 4px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .item-price-unit {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            white-space: nowrap !important;
            letter-spacing: -0.2px;
        }

        .item-price-total {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-dark);
            white-space: nowrap !important;
            letter-spacing: -0.2px;
        }

        .item-title {
            font-weight: 700;
            font-size: 13px;
            color: var(--text-dark);
            margin-bottom: 4px;
            line-height: 1.35;
        }

        /* Dimensiones que nunca se parten */
        .item-dimension {
            white-space: nowrap !important;
            font-family: 'JetBrains Mono', monospace;
            color: var(--brand-primary);
            font-weight: 700;
        }

        .item-specs {
            color: var(--text-muted);
            font-size: 11px;
            line-height: 1.45;
        }

        .item-specs strong {
            color: var(--text-dark);
        }

        .item-accessories-list {
            margin-top: 6px;
            font-size: 11px;
            color: var(--text-light);
        }

        .item-accessory-tag {
            display: inline-block;
            background: var(--bg-surface-alt);
            border: 1px solid var(--border-light);
            border-radius: 3px;
            padding: 1px 6px;
            margin-right: 4px;
            margin-top: 2px;
            font-size: 10px;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* Desglose económico compacto en Preview / PDF */
        .item-desglose-box {
            display: none;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            background: transparent;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        body.show-desglose .item-desglose-box {
            display: block !important;
        }

        body.show-desglose .item-accessories-list {
            display: none !important;
        }

        .desglose-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 4px;
        }

        .desglose-preview-table {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 10px;
            line-height: 1.35;
            margin: 0;
        }

        .desglose-preview-table th {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            border-bottom: 1px solid #cbd5e1;
            padding: 3px 4px 4px 4px;
            background: transparent;
            box-sizing: border-box;
        }

        .desglose-preview-table td {
            padding: 3px 4px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            box-sizing: border-box;
        }

        .desglose-preview-table tr:last-child td {
            border-bottom: none;
        }

        .desglose-col-nombre {
            overflow-wrap: break-word;
            word-break: break-word;
            padding-right: 6px;
            font-size: 10px;
        }

        .desglose-comp-nombre.is-base {
            font-weight: 500;
            color: var(--text-dark, #0f172a);
        }

        .desglose-comp-nombre.is-acc {
            font-weight: 400;
            color: #475569;
        }

        .desglose-comp-desc {
            font-size: 9px;
            color: #64748b;
            font-weight: normal;
        }

        .desglose-cell-cant {
            text-align: center;
            font-size: 9px;
            color: #64748b;
            white-space: nowrap !important;
        }

        .desglose-cell-money {
            text-align: right;
            font-size: 9px;
            letter-spacing: -0.3px;
            color: #475569;
            white-space: nowrap !important;
            font-family: 'JetBrains Mono', monospace;
            padding-right: 16px;
        }

        .desglose-cell-sub {
            text-align: right;
            font-size: 9px;
            letter-spacing: -0.3px;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap !important;
            font-family: 'JetBrains Mono', monospace;
        }

        /* SECCIÓN INFERIOR: CONDICIONES COMERCIALES Y TOTALES */
        .bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 280px;
            gap: 20px;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            page-break-inside: avoid;
            break-inside: avoid;
            align-items: start;
        }

        .conditions-box {
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
            background: var(--bg-surface-alt);
            border: 1px solid var(--border-light);
            border-radius: 6px;
            padding: 14px 16px;
            font-size: 11.5px;
        }

        .conditions-title {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 10.5px;
            letter-spacing: 0.6px;
            color: var(--text-muted);
            margin-bottom: 10px;
            border-bottom: 1px solid var(--border-light);
            padding-bottom: 6px;
        }

        .condition-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 4px 0;
            border-bottom: 1px dashed #f1f5f9;
        }

        .condition-label {
            font-weight: 600;
            color: var(--text-muted);
            min-width: 110px;
            flex-shrink: 0;
        }

        .condition-value {
            font-weight: 700;
            color: var(--text-dark);
            text-align: right;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        /* CAJA FUERTE DE TOTALES MURANO */
        .totals-box {
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
            background: #ffffff;
            border: 1px solid var(--border);
            border-top: 3px solid var(--brand-primary);
            border-radius: 6px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 4px 0;
            font-size: 11.5px;
        }

        .total-row-descuento,
        .resumen-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 4px 0;
            font-size: 11.5px;
        }

        .total-row-descuento .condition-label,
        .resumen-row .label {
            min-width: 0;
            line-height: 1.25;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .total-row-descuento .condition-value,
        .resumen-row .amount {
            white-space: nowrap !important;
            text-align: right;
            color: #059669 !important;
            font-weight: 700;
            font-size: 11.5px;
            font-family: 'JetBrains Mono', monospace;
        }

        .total-row-grand {
            border-top: 2px solid var(--border);
            padding-top: 10px;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            flex-wrap: nowrap !important;
        }

        .total-grand-label {
            font-size: 11.5px;
            font-weight: 800;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap !important;
            flex-shrink: 0;
        }

        .total-grand-value {
            font-size: 16px;
            font-weight: 800;
            color: var(--text-dark);
            white-space: nowrap !important;
            text-align: right;
            letter-spacing: -0.3px;
        }

        /* PIE DEL DOCUMENTO */
        .doc-footer {
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 11px;
            color: var(--text-light);
            page-break-inside: avoid;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }

        .doc-footer-legal {
            line-height: 1.5;
        }

        .doc-footer-legal strong {
            color: var(--text-muted);
        }

        .signature-box {
            width: 220px;
            border-top: 1px solid var(--border);
            text-align: center;
            padding-top: 6px;
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.35;
        }

        .signature-box strong {
            color: var(--text-dark);
            display: block;
        }

        /* ==========================================================================
           REGLAS DE IMPRESIÓN Y PDF (@media print)
           ========================================================================== */
        @page {
            size: A4 portrait;
            margin: 8mm 8mm 8mm 8mm;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 10.5px;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }

            .preview-controls {
                display: none !important;
            }

            .paper-sheet {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .doc-header {
                break-inside: avoid;
                page-break-inside: avoid;
                padding-bottom: 8px;
                margin-bottom: 8px;
            }

            .logo-container img {
                max-width: 320px !important;
                max-height: 75px !important;
                width: auto !important;
                height: auto !important;
                object-fit: contain !important;
                display: block !important;
            }

            .client-project-box {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 8px;
                padding: 6px 10px;
            }

            table.items-table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            table.items-table thead {
                display: table-header-group;
            }

            table.items-table td,
            table.items-table th {
                padding: 4px 6px;
            }

            .item-drawing-thumb {
                max-width: 110px !important;
                max-height: 78px !important;
                width: auto !important;
                height: auto !important;
                border: 1px solid #cbd5e1 !important;
                padding: 2px !important;
            }

            .bottom-grid {
                margin-top: 8px;
                grid-template-columns: minmax(0, 1fr) 250px;
                gap: 10px;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                break-inside: auto !important;
                page-break-inside: auto !important;
            }

            .conditions-box {
                min-width: 0 !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                padding: 6px 10px !important;
                font-size: 10.5px !important;
            }

            .condition-row {
                padding: 2px 0 !important;
            }

            .totals-box {
                min-width: 0 !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                border-top: 3px solid var(--brand-primary) !important;
                padding: 6px 8px !important;
            }

            .total-row,
            .total-row-descuento,
            .resumen-row {
                padding: 2px 0 !important;
                font-size: 10.5px !important;
            }

            .total-row-descuento,
            .resumen-row {
                display: grid !important;
                grid-template-columns: minmax(0, 1fr) auto !important;
                gap: 10px !important;
                align-items: center !important;
            }

            .total-row-descuento .condition-label,
            .resumen-row .label {
                min-width: 0 !important;
                line-height: 1.25 !important;
                font-size: 10px !important;
                font-weight: 600 !important;
                color: #475569 !important;
            }

            .total-row-descuento .condition-value,
            .resumen-row .amount {
                white-space: nowrap !important;
                text-align: right !important;
                color: #059669 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                font-weight: 700 !important;
                font-size: 10.5px !important;
                font-family: 'JetBrains Mono', monospace !important;
            }

            .doc-footer {
                break-inside: avoid;
                page-break-inside: avoid;
                margin-top: 10px;
                padding-top: 6px !important;
            }
        }
    </style>
</head>
<body>

    <!-- BARRA SUPERIOR DE ACCIONES (No imprimible) -->
    <div class="preview-controls">
        <a href="<?= htmlspecialchars($returnUrl, ENT_QUOTES) ?>" class="btn-action btn-back" title="Volver a la edición del presupuesto">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Volver al Editor de Presupuesto</span>
        </a>

        <label class="preview-control-checkbox" title="Alternar visualización detallada de componentes y accesorios">
            <input type="checkbox" id="toggle-desglose" onchange="toggleDesglosePreview(this.checked)" style="accent-color:var(--brand-primary); width:15px; height:15px; cursor:pointer;">
            <span>Mostrar desglose de componentes y accesorios</span>
        </label>

        <button type="button" onclick="window.print()" class="btn-action btn-print" title="Imprimir documento formal o guardar como archivo PDF">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span>Imprimir / Guardar como PDF</span>
        </button>
    </div>

    <!-- DOCUMENTO A4 -->
    <div class="paper-sheet">

        <!-- CABECERA -->
        <header class="doc-header">
            <div class="header-brand-block">
                <!-- LOGO OFICIAL DEL EMISOR -->
                <div class="logo-container">
                    <?php if ($logoUrl !== ''): ?>
                        <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?>" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                    <?php endif; ?>
                    <span class="logo-initial-fallback" style="<?= $logoUrl !== '' ? 'display:none;' : 'display:inline-flex;' ?> width:48px; height:48px; border-radius:10px; background:linear-gradient(135deg, <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>, <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>); color:#ffffff; font-weight:800; font-size:24px; align-items:center; justify-content:center;"><?= htmlspecialchars((string)company('inicial', 'M'), ENT_QUOTES) ?></span>
                </div>
                <div class="company-contact">
                    <?php if ($emisorDireccion !== ''): ?>
                        <?= htmlspecialchars($emisorDireccion, ENT_QUOTES) ?><br>
                    <?php endif; ?>
                    <?php
                    $contactParts = [];
                    if ($emisorTelefono !== '') {
                        $contactParts[] = 'Tel: ' . htmlspecialchars($emisorTelefono, ENT_QUOTES);
                    }
                    if ($emisorEmail !== '') {
                        $contactParts[] = 'Email: ' . htmlspecialchars($emisorEmail, ENT_QUOTES);
                    }
                    if (!empty($contactParts)) {
                        echo implode(' &bull; ', $contactParts) . '<br>';
                    }
                    ?>
                    <?php if ($emisorWeb !== ''): ?>
                        <a href="https://<?= htmlspecialchars($emisorWeb, ENT_QUOTES) ?>" target="_blank" class="company-website-link">
                            <?= htmlspecialchars($emisorWeb, ENT_QUOTES) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="doc-meta">
                <span class="doc-tag">Presupuesto Oficial</span>
                <div class="doc-meta-number mono">Nº <?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></div>
                <div class="doc-meta-date">Fecha: <strong><?= htmlspecialchars($fechaDoc, ENT_QUOTES) ?></strong></div>
                <div class="doc-meta-sub">Carpintería de Aluminio &bull; Alta Prestación</div>
            </div>
        </header>

        <!-- DATOS CLIENTE Y OBRA (COMPACTO) -->
        <section class="client-project-box">
            <div>
                <div class="info-group-title">Cliente</div>
                <div class="info-group-main"><?= htmlspecialchars($cliente['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></div>
                <?php if (!empty($cliente['contacto'])): ?>
                    <div class="info-group-sub"><?= htmlspecialchars($cliente['contacto'], ENT_QUOTES) ?></div>
                <?php endif; ?>
            </div>
            <div>
                <div class="info-group-title">Obra / Proyecto</div>
                <div class="info-group-main"><?= htmlspecialchars($obra['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></div>
                <div class="info-group-sub">
                    Etapa: <strong><?= htmlspecialchars($obra['etapa'] ?? 'Etapa única', ENT_QUOTES) ?></strong>
                    <?php if (!empty($obra['direccion_completa']) && $obra['direccion_completa'] !== $obra['nombre']): ?>
                        &bull; <?= htmlspecialchars($obra['direccion_completa'], ENT_QUOTES) ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- TABLA DE TIPOLOGÍAS E ÍTEMS -->
        <section>
            <div class="table-title">
                <span>Detalle de Aberturas y Carpinterías (<?= $presupuesto->contarTipologiasActivas() ?> posiciones)</span>
                <span style="font-size:11px; font-weight:normal; color:var(--text-light);">Dimensiones (Ancho × Alto)</span>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width:85px; min-width:80px; text-align:center; white-space:nowrap;">Pos</th>
                        <th style="width:130px; text-align:center;">Plano</th>
                        <th style="width:42px; text-align:center;">Cant</th>
                        <th>Descripción y Especificaciones Técnicas</th>
                        <th style="width:105px; text-align:right;">P. Unitario</th>
                        <th style="width:115px; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $activas = $presupuesto->getTipologiasActivas();
                    if (empty($activas)): 
                    ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding:24px; color:var(--text-muted); font-style:italic;">
                                No hay posiciones de carpintería activas en este presupuesto.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activas as $idx => $t): ?>
                        <tr>
                            <!-- Código Posición -->
                            <td style="text-align:center; white-space:nowrap;">
                                <?php if ($t->codigo): ?>
                                    <span class="item-code-badge"><?= htmlspecialchars($formatCodigoPos($t->codigo), ENT_QUOTES) ?></span>
                                <?php else: ?>
                                    <span class="item-code-badge additional"><?= sprintf('#%02d', $idx + 1) ?></span>
                                <?php endif; ?>
                            </td>

                            <!-- Plano Gráfico / Drawing / Esquema -->
                            <td style="text-align:center;">
                                <?php 
                                    $cat = $t->categoriaItem ?? 'abertura';
                                    if (!empty($t->drawing['archivo'])): 
                                ?>
                                    <img src="<?= url('/presupuestos/' . urlencode($presupuesto->numero) . '?img=' . urlencode($t->drawing['archivo'])) ?>"
                                         alt="Esquema <?= htmlspecialchars($t->codigo ?? 'Item', ENT_QUOTES) ?>"
                                         class="item-drawing-thumb" style="max-height:85px; max-width:125px; width:auto; object-fit:contain;" />
                                <?php else: ?>
                                    <?php if ($cat === 'accesorio' || $cat === 'servicio' || $cat === 'mampara'): ?>
                                        <div style="font-size:11px; color:#94a3b8; font-weight:600;">
                                            —
                                        </div>
                                    <?php elseif (in_array($cat, ['abertura', 'mosquitero', 'vidrio', 'espejo', 'premarco'])): ?>
                                        <?php
                                            $tipologiaPng = 'assets/img/tipologias/' . ($t->tipoAbertura ?? '') . '.png';
                                            $hasTipologiaPng = $cat === 'abertura' && !empty($t->tipoAbertura) && file_exists(dirname(__DIR__, 3) . '/public/' . $tipologiaPng);
                                        ?>
                                        <?php if ($hasTipologiaPng): ?>
                                            <img src="<?= asset($tipologiaPng) ?>" alt="<?= htmlspecialchars($t->tipoAbertura, ENT_QUOTES) ?>" class="item-drawing-thumb" style="max-height:85px; max-width:125px; width:auto; object-fit:contain;" />
                                        <?php else: ?>
                                            <?php
                                                $isPuerta = str_contains(mb_strtolower((string)($t->tipoAbertura ?? $t->descripcionOriginal)), 'puerta');
                                                $svgFile = match($cat) {
                                                    'abertura'   => $isPuerta ? 'img/puerta.svg' : 'img/ventana.svg',
                                                    'mosquitero' => 'img/mosquitero.svg',
                                                    'vidrio'     => 'img/vidrio.svg',
                                                    'espejo'     => 'img/espejo.svg',
                                                    'premarco'   => 'img/premarco.svg',
                                                    default      => 'img/ventana.svg',
                                                };
                                                $svgUrl = \App\Core\Http\ModuleAssetHandler::url('Presupuestos', $svgFile);
                                            ?>
                                            <div class="no-drawing-placeholder" style="border:none; background:transparent; padding:0; height:auto;">
                                                <img src="<?= htmlspecialchars($svgUrl, ENT_QUOTES) ?>" alt="Esquema <?= htmlspecialchars($cat, ENT_QUOTES) ?>" style="max-height:45px; width:auto; opacity:0.8;" />
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="no-drawing-placeholder">
                                            Sin plano gráfico
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>

                            <!-- Cantidad -->
                            <td style="text-align:center; font-weight:800; font-size:13.5px;" class="mono">
                                <?= (int)$t->cantidad ?>
                            </td>

                            <!-- Descripción / Materiales / Medidas -->
                            <td>
                                <?php if ($cat === 'accesorio' || $cat === 'servicio' || $cat === 'mampara'): ?>
                                    <?php
                                        $tituloLibre = trim((string)($t->tipoAbertura ?? $t->tipoItem ?? ''));
                                        if ($tituloLibre === '') {
                                            $tituloLibre = $t->descripcionOriginal !== '' ? $t->descripcionOriginal : ucfirst($cat);
                                        }
                                    ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($tituloLibre, ENT_QUOTES) ?>
                                    </div>
                                    <div class="item-specs" style="color:var(--text-muted); font-size:11.5px;">
                                        <strong>Categoría:</strong> <?= ucfirst($cat) ?>
                                    </div>

                                <?php elseif ($cat === 'vidrio'): ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($t->tipoItem ?? ($t->vidrio ?? 'Vidrio'), ENT_QUOTES) ?>
                                        <?php if ($t->getTextoDimensiones() !== ''): ?>
                                            &bull;
                                            <span class="item-dimension">
                                                <?= htmlspecialchars($t->getTextoDimensiones(), ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($t->espesor) || (!empty($t->descripcionOriginal) && $t->descripcionOriginal !== $t->tipoItem)): ?>
                                        <div class="item-specs">
                                            <?php if (!empty($t->espesor)): ?>
                                                <strong>Espesor / Composición:</strong> <?= htmlspecialchars($t->espesor, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($t->descripcionOriginal) && $t->descripcionOriginal !== $t->tipoItem): ?>
                                                <?= !empty($t->espesor) ? '&bull;' : '' ?> <?= htmlspecialchars($t->descripcionOriginal, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php elseif ($cat === 'espejo'): ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($t->tipoItem ?? ($t->descripcionOriginal !== '' ? $t->descripcionOriginal : 'Espejo'), ENT_QUOTES) ?>
                                        <?php if ($t->getTextoDimensiones() !== ''): ?>
                                            &bull;
                                            <span class="item-dimension">
                                                <?= htmlspecialchars($t->getTextoDimensiones(), ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($t->espesor) || !empty($t->terminacion)): ?>
                                        <div class="item-specs">
                                            <?php if (!empty($t->espesor)): ?>
                                                <strong>Espesor:</strong> <?= htmlspecialchars($t->espesor, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($t->terminacion)): ?>
                                                <?= !empty($t->espesor) ? '&bull;' : '' ?> <strong>Terminación:</strong> <?= htmlspecialchars($t->terminacion, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php elseif ($cat === 'mosquitero'): ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($t->tipoItem ?? 'Mosquitero', ENT_QUOTES) ?>
                                        <?php if ($t->getTextoDimensiones() !== ''): ?>
                                            &bull;
                                            <span class="item-dimension">
                                                <?= htmlspecialchars($t->getTextoDimensiones(), ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($t->color)): ?>
                                        <div class="item-specs">
                                            <strong>Color:</strong> <?= htmlspecialchars($t->color, ENT_QUOTES) ?>
                                        </div>
                                    <?php endif; ?>

                                <?php elseif ($cat === 'premarco'): ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($t->tipoItem ?? ($t->tipoAbertura ?? 'Premarco'), ENT_QUOTES) ?>
                                        <?php if ($t->getTextoDimensiones() !== ''): ?>
                                            &bull;
                                            <span class="item-dimension">
                                                <?= htmlspecialchars($t->getTextoDimensiones(), ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($t->linea) || !empty($t->color)): ?>
                                        <div class="item-specs">
                                            <?php if (!empty($t->linea)): ?>
                                                <strong>Material / Línea:</strong> <?= htmlspecialchars($t->linea, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($t->color)): ?>
                                                <?= !empty($t->linea) ? '&bull;' : '' ?> <strong>Color:</strong> <?= htmlspecialchars($t->color, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php else: /* ABERTURA (Default WinProject y manual) */ ?>
                                    <div class="item-title">
                                        <?= htmlspecialchars($t->tipoAbertura ?? ($t->tipoItem ?? 'Abertura'), ENT_QUOTES) ?>
                                        <?php if ($t->cantidadHojas): ?>
                                            &bull; <?= (int)$t->cantidadHojas ?> Hojas
                                        <?php endif; ?>
                                        <?php if ($t->getTextoDimensiones() !== ''): ?>
                                            &bull;
                                            <span class="item-dimension">
                                                <?= htmlspecialchars($t->getTextoDimensiones(), ENT_QUOTES) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($t->linea) || !empty($t->color) || !empty($t->vidrio)): ?>
                                        <div class="item-specs">
                                            <?php if (!empty($t->linea)): ?>
                                                <strong>Línea:</strong> <?= htmlspecialchars($t->linea, ENT_QUOTES) ?> &bull;
                                            <?php endif; ?>
                                            <?php if (!empty($t->color)): ?>
                                                <strong>Color:</strong> <?= htmlspecialchars($t->color, ENT_QUOTES) ?> &bull;
                                            <?php endif; ?>
                                            <?php if (!empty($t->vidrio)): ?>
                                                <strong>Vidrio:</strong> <?= htmlspecialchars($t->vidrio, ENT_QUOTES) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if (!empty(trim((string)($t->observaciones ?? '')))): ?>
                                    <div style="margin-top:6px; font-size:11px; color:#475569; font-style:italic; line-height:1.35; background:#f8fafc; border-left:2.5px solid #cbd5e1; padding:3px 8px; border-radius:2px;">
                                        <strong style="font-style:normal; color:var(--text-dark);">Observaciones:</strong> <?= nl2br(htmlspecialchars($t->observaciones, ENT_QUOTES)) ?>
                                    </div>
                                <?php endif; ?>

                                <?php 
                                $validCustom = !empty($t->camposCustom) ? array_filter($t->camposCustom, fn($c) => !empty(trim((string)($c['nombre'] ?? ''))) && !empty(trim((string)($c['valor'] ?? '')))) : [];
                                ?>
                                <?php if (!empty($validCustom)): ?>
                                    <div style="margin-top:5px; display:flex; flex-wrap:wrap; gap:4px;">
                                        <?php foreach ($validCustom as $cField): ?>
                                            <span class="item-accessory-tag" style="background:#f1f5f9; border-color:#cbd5e1; color:#334155; font-size:10.5px;">
                                                <strong><?= htmlspecialchars(trim((string)$cField['nombre']), ENT_QUOTES) ?>:</strong> <?= htmlspecialchars(trim((string)$cField['valor']), ENT_QUOTES) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php 
                                $permiteAccPreview = in_array($cat, ['abertura', 'vidrio', 'espejo', 'mosquitero', 'premarco'], true);
                                $compsAcc = [];
                                if ($permiteAccPreview && !empty($t->componentes)) {
                                    foreach ($t->getComponentesActivos() as $comp) {
                                        if ($comp->isAccesorio()) {
                                            $lbl = $comp->nombre;
                                            if ($comp->cantidadPorItem > 1) {
                                                $lbl .= ' (x' . (float)$comp->cantidadPorItem . ')';
                                            }
                                            if (!empty($comp->descripcion)) {
                                                $lbl .= ': ' . $comp->descripcion;
                                            }
                                            $compsAcc[] = $lbl;
                                        }
                                    }
                                }
                                $listaAcc = $permiteAccPreview ? (!empty($compsAcc) ? $compsAcc : ($t->accesorios ?? [])) : [];
                                ?>
                                <?php if (!empty($listaAcc)): ?>
                                    <div class="item-accessories-list">
                                        <strong style="color:var(--text-dark);">Accesorios:</strong>
                                        <?php foreach ($listaAcc as $acc): ?>
                                            <span class="item-accessory-tag"><?= htmlspecialchars($acc, ENT_QUOTES) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- DESGLOSE OPCIONAL DE COMPONENTES (Solo para aberturas o WinProject histórico) -->
                                <?php 
                                $mostrarDesglosePreview = ($cat === 'abertura' || $presupuesto->origen === 'winproject');
                                $activos = $t->getComponentesActivos();
                                if ($mostrarDesglosePreview && !empty($activos)): 
                                ?>
                                    <div class="item-desglose-box">
                                        <div class="desglose-title">Desglose económico</div>
                                        <table class="desglose-preview-table">
                                            <colgroup>
                                                <col style="width: 34%;">
                                                <col style="width: 6%;">
                                                <col style="width: 30%;">
                                                <col style="width: 30%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th style="text-align:left;">Componente</th>
                                                    <th style="text-align:center;">Cant.</th>
                                                    <th style="text-align:right; padding-right:16px;">P. Unit.</th>
                                                    <th style="text-align:right;">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($activos as $comp): 
                                                    $subComp = $comp->calcularSubtotal((float)$t->cantidad);
                                                    $isBase = $comp->isBase();
                                                ?>
                                                <tr>
                                                    <td class="desglose-col-nombre">
                                                        <span class="desglose-comp-nombre <?= $isBase ? 'is-base' : 'is-acc' ?>">
                                                            <?= htmlspecialchars($comp->nombre, ENT_QUOTES) ?>
                                                        </span>
                                                        <?php if (!empty($comp->descripcion)): ?>
                                                            <span class="desglose-comp-desc">&bull; <?= htmlspecialchars($comp->descripcion, ENT_QUOTES) ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="desglose-cell-cant mono">
                                                        <?= (float)$comp->cantidadPorItem > 1 ? (float)$comp->cantidadPorItem : '1' ?>
                                                    </td>
                                                    <td class="desglose-cell-money">
                                                        <?= $comp->precioUnitario > 0 ? '$ ' . number_format((float)$comp->precioUnitario, 2, ',', '.') : '—' ?>
                                                    </td>
                                                    <td class="desglose-cell-sub">
                                                        <?= $subComp > 0 ? '$ ' . number_format($subComp, 2, ',', '.') : '—' ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Precio Unitario (Discreto y proporcional) -->
                            <td style="text-align:right;" class="money mono">
                                <?php if ($t->precioUnitario !== null && $t->precioUnitario > 0): ?>
                                    <span class="item-price-unit">$ <?= number_format((float)$t->precioUnitario, 2, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="item-price-unit">&mdash;</span>
                                <?php endif; ?>
                            </td>

                            <!-- Subtotal Línea (Discreto y elegante) -->
                            <td style="text-align:right;" class="money mono">
                                <?php if ($t->precioTotal !== null && $t->precioTotal > 0): ?>
                                    <span class="item-price-total">$ <?= number_format((float)$t->precioTotal, 2, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="item-price-total">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- SECCIÓN INFERIOR: CONDICIONES COMERCIALES Y TOTALES -->
        <section class="bottom-grid">
            <!-- CONDICIONES COMERCIALES -->
            <div class="conditions-box">
                <div class="conditions-title">Condiciones Comerciales y Plazos</div>
                <div class="condition-row">
                    <span class="condition-label">Anticipo:</span>
                    <span class="condition-value"><?= ($condiciones?->anticipo !== null && trim((string)$condiciones->anticipo) !== '') ? htmlspecialchars($condiciones->anticipo, ENT_QUOTES) : '—' ?></span>
                </div>
                <div class="condition-row">
                    <span class="condition-label">Saldo:</span>
                    <span class="condition-value"><?= ($condiciones?->saldo !== null && trim((string)$condiciones->saldo) !== '') ? htmlspecialchars($condiciones->saldo, ENT_QUOTES) : '—' ?></span>
                </div>
                <div class="condition-row">
                    <span class="condition-label">Plazo de Entrega:</span>
                    <span class="condition-value"><?= ($condiciones?->plazoEntrega !== null && trim((string)$condiciones->plazoEntrega) !== '') ? htmlspecialchars($condiciones->plazoEntrega, ENT_QUOTES) : '—' ?></span>
                </div>
                <div class="condition-row">
                    <span class="condition-label">Validez de Oferta:</span>
                    <span class="condition-value"><?= ($condiciones?->validez !== null && trim((string)$condiciones->validez) !== '') ? htmlspecialchars($condiciones->validez, ENT_QUOTES) : '—' ?></span>
                </div>
                <div class="condition-row">
                    <span class="condition-label">Cláusula de Ajuste:</span>
                    <span class="condition-value"><?= ($condiciones?->clausulaAjuste !== null && trim((string)$condiciones->clausulaAjuste) !== '') ? htmlspecialchars($condiciones->clausulaAjuste, ENT_QUOTES) : '—' ?></span>
                </div>

                <?php if (!empty($condiciones?->observaciones)): ?>
                    <div style="margin-top:12px; padding-top:8px; border-top:1px dashed var(--border-light); font-size:11px; color:var(--text-muted);">
                        <strong style="color:var(--text-dark);">Observaciones:</strong>
                        <ul style="padding-left:16px; margin-top:4px; line-height:1.45;">
                            <?php foreach ($condiciones->observaciones as $obs): ?>
                                <li><?= htmlspecialchars($obs, ENT_QUOTES) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- BLOQUE DE TOTALES MURANO -->
            <div class="totals-box">
                <?php
                // Fuente de verdad: condición vigente en el presupuesto
                $condicionVigente = trim((string)($presupuesto->campo('iva_condicion')->getActual() 
                    ?? ($totales['iva_condicion'] ?? 'Consumidor final')));

                $esPlusIva = ($condicionVigente === '+ IVA' 
                    || str_contains($condicionVigente, '+ IVA') 
                    || str_contains($condicionVigente, '+IVA')
                    || str_contains($condicionVigente, '+ iva')
                    || str_contains($condicionVigente, '+iva'));

                $esConsumidorFinal = ($condicionVigente === 'Consumidor final'
                    || stripos($condicionVigente, 'consumidor') !== false);

                $rawSubtotal = $presupuesto->campo('subtotal')->getActual() ?? ($totales['subtotal'] ?? 0);
                $esOrigenCotizador = ($presupuesto->origen === 'cotizador');

                $descuentoMonto = 0.0;
                $descPorc = 0.0;

                if ($esOrigenCotizador) {
                    $subtotalCeil = round((float)$rawSubtotal, 2);
                    $descPorc = (float)($totales['descuento_efectivo_porcentaje'] ?? 0);
                    $descuentoMonto = $descPorc > 0
                        ? round($subtotalCeil * ($descPorc / 100.0), 2)
                        : round((float)($totales['descuento_efectivo_monto'] ?? 0), 2);
                    $baseImponibleCot = max(0.0, round($subtotalCeil - $descuentoMonto, 2));

                    if ($esPlusIva) {
                        $rawAlic = $presupuesto->campo('alicuota_iva')->getActual() ?? ($totales['alicuota_iva'] ?? null);
                        $alicuota = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
                        $ivaCalculado = round($baseImponibleCot * $alicuota, 2);
                        $totalCeil = round($baseImponibleCot + $ivaCalculado, 2);
                        $condicionDisplay = '+ IVA';
                        $alicuotaPorc = $alicuota * 100;
                        $mostrarLineasIva = true;
                    } else {
                        $ivaCalculado = 0.0;
                        $totalCeil = $baseImponibleCot;
                        $condicionDisplay = $condicionVigente !== '' ? $condicionVigente : 'Consumidor final';
                        $alicuotaPorc = 0.0;
                        $mostrarLineasIva = false;
                    }
                } else {
                    $subtotalCeil = (float)ceil((float)$rawSubtotal);

                    if ($esPlusIva) {
                        $rawAlic = $presupuesto->campo('alicuota_iva')->getActual() ?? ($totales['alicuota_iva'] ?? null);
                        $alicuota = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
                        $ivaCalculado = round($subtotalCeil * $alicuota, 2);
                        $totalCeil = (float)ceil($subtotalCeil + $ivaCalculado);
                        $condicionDisplay = '+ IVA';
                        $alicuotaPorc = $alicuota * 100;
                        $mostrarLineasIva = true;
                    } elseif ($esConsumidorFinal) {
                        $ivaCalculado = 0.0;
                        $baseCf = (float)ceil($subtotalCeil * 1.21);
                        $descPorc = (float)($totales['descuento_efectivo_porcentaje'] ?? 0);
                        if ($descPorc > 0) {
                            $descuentoMonto = round($baseCf * ($descPorc / 100.0), 2);
                            $totalCeil = (float)ceil($baseCf - $descuentoMonto);
                        } else {
                            $descuentoMonto = 0.0;
                            $totalCeil = $baseCf;
                        }
                        $condicionDisplay = 'Consumidor final';
                        $alicuotaPorc = 0.0;
                        $mostrarLineasIva = false;
                    } else {
                        $ivaCalculado = 0.0;
                        $totalCeil = $subtotalCeil;
                        $condicionDisplay = ($condicionVigente === 'IVA Incluido' || $condicionVigente === 'Exento') ? $condicionVigente : 'Consumidor final';
                        $alicuotaPorc = 0.0;
                        $mostrarLineasIva = false;
                    }
                }
                ?>
                <div class="total-row">
                    <span class="condition-label">Subtotal:</span>
                    <span class="condition-value money">
                        <?= htmlspecialchars($totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)$subtotalCeil, 2, ',', '.') ?>
                    </span>
                </div>
                <div class="total-row">
                    <span class="condition-label">Condición:</span>
                    <span class="condition-value"><?= htmlspecialchars($condicionDisplay, ENT_QUOTES) ?></span>
                </div>
                <?php if (($esConsumidorFinal || $esOrigenCotizador) && $descuentoMonto > 0): ?>
                    <div class="total-row-descuento resumen-row">
                        <span class="condition-label label"><?= $esOrigenCotizador ? 'Descuento comercial' : 'Descuento pago en efectivo' ?> (<?= (float)$descPorc ?>%):</span>
                        <span class="condition-value money amount">-<?= htmlspecialchars($totales['simbolo'] ?? '$', ENT_QUOTES) ?>&nbsp;<?= number_format((float)$descuentoMonto, 2, ',', '.') ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($mostrarLineasIva): ?>
                    <div class="total-row">
                        <span class="condition-label">Alícuota IVA:</span>
                        <span class="condition-value"><?= (float)$alicuotaPorc ?>%</span>
                    </div>
                    <div class="total-row">
                        <span class="condition-label">IVA Calculado:</span>
                        <span class="condition-value money">
                            <?= htmlspecialchars($totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)$ivaCalculado, 2, ',', '.') ?>
                        </span>
                    </div>
                <?php endif; ?>

                <!-- TOTAL ESTIMADO (Siempre en una sola línea) -->
                <div class="total-row total-row-grand">
                    <span class="total-grand-label">TOTAL:</span>
                    <span class="total-grand-value money">
                        <?= htmlspecialchars($totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)$totalCeil, 2, ',', '.') ?>
                    </span>
                </div>
            </div>
        </section>

        <!-- PIE DEL DOCUMENTO INSTITUCIONAL -->
        <footer class="doc-footer">
            <div class="doc-footer-legal">
                <strong><?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></strong> &bull; Presupuesto #<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?><br>
                Documento emitido electrónicamente sin tachaduras ni enmiendas.<br>
                <span style="font-size:10px; color:var(--text-light);">Validez legal sujeta a las condiciones comerciales estipuladas.</span>
            </div>

            <!-- QR AL SITIO WEB EN EL PIE -->
            <?php if ($emisorWeb !== ''): ?>
                <div class="footer-qr-container" title="Escanear para visitar <?= htmlspecialchars($emisorWeb, ENT_QUOTES) ?>">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&amp;margin=2&amp;data=<?= urlencode('https://' . $emisorWeb) ?>" alt="QR <?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?>">
                    <span class="footer-qr-label">Sitio Web</span>
                </div>
            <?php endif; ?>

            <div class="signature-box">
                <strong>Firma y Aclaración</strong>
                Conformidad del Cliente / Obra
            </div>
        </footer>

    </div>

    <script>
    function toggleDesglosePreview(show) {
        if (show) {
            document.body.classList.add('show-desglose');
        } else {
            document.body.classList.remove('show-desglose');
        }
    }
    </script>
</body>
</html>
