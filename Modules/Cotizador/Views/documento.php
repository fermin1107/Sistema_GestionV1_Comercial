<?php

declare(strict_types=1);

/**
 * Plantilla Documental Comercial Oficial para Cotizaciones de Mostrador (Cotizador MuranoV2).
 * 
 * Diseñada exclusivamente para presentación a clientes finales, impresión formal y generación de PDF.
 * Totalmente desacoplada del layout administrativo (sin app.php, sin sidebar, sin topbar).
 * 
 * @var array $cotizacion Datos completos de la cotización y sus ítems
 * @var bool  $isPdfMode   Indica si se está renderizando para headless Chrome PDF (sin barra de acciones)
 */

$isPdfMode = $isPdfMode ?? false;

// Configuración corporativa desde company()
$emisorNombre    = (string)company('nombre_comercial', 'Murano Proyectos');
$emisorDireccion = (string)company('direccion', 'Sarmiento 1846');
$emisorTelefono  = (string)company('telefono', '1162513735');
$emisorEmail     = (string)company('email', 'proyectosmurano@hotmail.com');
$emisorWeb       = (string)company('web', 'www.muranoproyectos.com.ar');

$colorPrimario      = (string)company('theme.color_primario', '#d97706');
$colorPrimarioHover = (string)company('theme.color_primario_hover', '#b45309');
$colorAccent        = (string)company('theme.color_accent', '#f59e0b');

// Obtener logo: ruta física o base64 para máxima fidelidad
$logoRelPath = (string)company('logo', 'assets/img/logo-murano.png');
$logoFullPath = dirname(__DIR__, 3) . '/public/' . ltrim($logoRelPath, '/');
if (!file_exists($logoFullPath)) {
    $logoFullPath = dirname(__DIR__, 3) . '/public/assets/img/logo-murano.png';
}

$logoSrc = '';
if (file_exists($logoFullPath)) {
    $mime = mime_content_type($logoFullPath) ?: 'image/png';
    $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoFullPath));
} else {
    $logoSrc = '/assets/img/logo-murano.png';
}

// Formateo de fecha de emisión
$fechaRaw = $cotizacion['created_at'] ?? date('Y-m-d');
$fechaEmision = date('d/m/Y', strtotime($fechaRaw));
$diasValidez = max(1, (int)($cotizacion['validez_dias'] ?? 15));
$fechaValidez = date('d/m/Y', strtotime($fechaRaw . " + {$diasValidez} days"));

// Helper para limpiar descripciones y extraer subtítulos comerciales
$formatItemComercial = function(array $item): array {
    $tipo = strtolower((string)($item['tipo_producto'] ?? 'producto'));
    $desc = (string)($item['descripcion'] ?? '');
    
    // Limpieza de duplicaciones sintácticas
    $descLimpia = str_replace(
        ['Línea Línea', 'Espejo Espejo', 'Mampara de Baño Mampara'],
        ['Línea', 'Espejo', 'Mampara'],
        $desc
    );

    $params = [];
    if (!empty($item['parametros_calculo_json'])) {
        $decoded = is_array($item['parametros_calculo_json']) 
            ? $item['parametros_calculo_json'] 
            : json_decode((string)$item['parametros_calculo_json'], true);
        if (is_array($decoded)) {
            $params = $decoded;
        }
    }

    $titulo = $descLimpia;
    $detalles = [];

    switch ($tipo) {
        case 'ventana':
            $linea = $params['linea'] ?? 'Aluminio';
            $tipologia = $params['tipologia'] ?? '';
            $vidrio = $params['vidrio'] ?? '';
            $lineaLimpia = trim((string)preg_replace('/^l[ií\x{00ed}]nea\s+/iu', '', trim((string)$linea)));
            if (!empty($tipologia)) {
                $titulo = "Ventana Línea {$lineaLimpia} — {$tipologia}";
            } else {
                $titulo = "Ventana de Aluminio Línea {$lineaLimpia}";
            }
            if (!empty($vidrio)) {
                $detalles[] = "Vidriado: {$vidrio}";
            }
            $detalles[] = "Incluye perfiles de aluminio de alta prestación, kit de armado y accesorios";
            break;

        case 'vidrio':
            $vidrio = $params['vidrio'] ?? 'Vidrio a medida';
            $vidrioLimpio = preg_replace('/^vidrio\s+/i', '', trim((string)$vidrio));
            $titulo = "Vidrio {$vidrioLimpio}";
            if (!empty($params['superficie'])) {
                $sup = number_format((float)$params['superficie'], 2, ',', '.');
                $detalles[] = "Superficie: {$sup} m² · Corte a medida con aristas matadas";
            }
            break;

        case 'espejo':
            $espejo = $params['espejo'] ?? 'Espejo';
            $espejoLimpio = preg_replace('/^espejo\s+/i', '', trim((string)$espejo));
            $titulo = "Espejo {$espejoLimpio}";
            $proc = [];
            if (!empty($params['precio_pulido']) && (float)$params['precio_pulido'] > 0) {
                $proc[] = "Pulido perimetral";
            }
            if (!empty($params['precio_biselado']) && (float)$params['precio_biselado'] > 0) {
                $proc[] = "Biselado perimetral";
            }
            if (!empty($params['marco']) || !empty($params['marco_perimetral']) || (!empty($params['precio_marco']) && (float)$params['precio_marco'] > 0)) {
                $proc[] = "Marco perimetral";
            }
            if (!empty($proc)) {
                $detalles[] = "Terminaciones: " . implode(' · ', $proc);
            }
            if (!empty($params['superficie'])) {
                $sup = number_format((float)$params['superficie'], 2, ',', '.');
                $detalles[] = "Superficie: {$sup} m²";
            }
            break;

        case 'mosquitero':
            $titulo = "Mosquitero de Aluminio";
            $detalles[] = "Bastidor perimetral en aluminio con tela mosquitera de fibra reforzada";
            break;

        case 'mampara':
            $modelo = $params['modelo'] ?? 'Mampara de Baño';
            $modeloLimpio = preg_replace('/^mampara\s+(de\s+baño\s+)?/i', '', trim((string)$modelo));
            $titulo = "Mampara de Baño {$modeloLimpio}";
            $detalles[] = "Modelo estándar de cristal templado / perfilería y accesorios de fijación";
            break;

        case 'servicio':
            $servicio = $params['servicio'] ?? 'Servicio Adicional';
            $servicioLimpio = preg_replace('/^servicio\s*:\s*/i', '', trim((string)$servicio));
            $titulo = "Servicio: {$servicioLimpio}";
            $detalles[] = "Logística, entrega o mano de obra técnica según especificación";
            break;
    }

    return [
        'titulo'   => $titulo,
        'detalles' => $detalles,
        'tipo'     => $tipo,
        'params'   => $params,
    ];
};

// Cargar íconos vectoriales SVG en línea para no depender de peticiones HTTP
$svgIcons = [
    'ventana' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="5" y="5" width="110" height="80" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><rect x="12" y="12" width="46" height="66" rx="2" fill="#e0f2fe" stroke="#0284c7" stroke-width="3"/><rect x="62" y="12" width="46" height="66" rx="2" fill="#bae6fd" stroke="#0284c7" stroke-width="3"/><line x1="53" y1="40" x2="53" y2="50" stroke="#0369a1" stroke-width="4" stroke-linecap="round"/><line x1="67" y1="40" x2="67" y2="50" stroke="#0369a1" stroke-width="4" stroke-linecap="round"/><line x1="18" y1="20" x2="35" y2="35" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.8"/></svg>',
    'vidrio' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="15" y="10" width="90" height="70" rx="4" fill="#ecfeff" stroke="#0891b2" stroke-width="4"/><line x1="30" y1="20" x2="50" y2="40" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/><line x1="65" y1="20" x2="95" y2="50" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/><line x1="30" y1="50" x2="55" y2="75" stroke="#a5f3fc" stroke-width="2" stroke-linecap="round"/></svg>',
    'espejo' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="10" y="8" width="100" height="74" rx="6" fill="#f8fafc" stroke="#475569" stroke-width="4"/><rect x="18" y="16" width="84" height="58" rx="3" fill="#f1f5f9" stroke="#94a3b8" stroke-width="2"/><line x1="30" y1="25" x2="80" y2="65" stroke="#38bdf8" stroke-width="3" stroke-linecap="round" opacity="0.7"/><line x1="45" y1="25" x2="90" y2="60" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/></svg>',
    'mosquitero' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="8" y="8" width="104" height="74" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><path d="M 18,18 L 102,18 M 18,30 L 102,30 M 18,42 L 102,42 M 18,54 L 102,54 M 18,66 L 102,66 M 18,74 L 102,74" stroke="#94a3b8" stroke-width="1.2"/><path d="M 28,18 L 28,74 M 42,18 L 42,74 M 56,18 L 56,74 M 70,18 L 70,74 M 84,18 L 84,74 M 98,18 L 98,74" stroke="#94a3b8" stroke-width="1.2"/></svg>',
    'mampara' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="10" y="5" width="100" height="80" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><rect x="16" y="10" width="40" height="70" fill="#e0f2fe" stroke="#0284c7" stroke-width="2"/><rect x="62" y="10" width="42" height="70" fill="#bae6fd" stroke="#0284c7" stroke-width="2"/><circle cx="50" cy="45" r="3" fill="#0369a1"/></svg>',
    'servicio' => '<svg viewBox="0 0 120 90" width="44" height="34"><rect x="10" y="25" width="60" height="45" rx="3" fill="#f1f5f9" stroke="#475569" stroke-width="4"/><path d="M 70,40 L 95,40 L 105,52 L 105,70 L 70,70 Z" fill="#e2e8f0" stroke="#475569" stroke-width="4"/><circle cx="32" cy="72" r="9" fill="#334155"/><circle cx="88" cy="72" r="9" fill="#334155"/></svg>',
    'puerta' => '<svg viewBox="0 0 90 120" width="34" height="34"><rect x="10" y="5" width="70" height="110" rx="2" fill="#f8fafc" stroke="#334155" stroke-width="3"/><rect x="18" y="13" width="54" height="48" rx="2" fill="#e0f2fe" stroke="#0284c7" stroke-width="2"/><rect x="18" y="67" width="54" height="40" rx="2" fill="#e2e8f0" stroke="#64748b" stroke-width="2"/><circle cx="25" cy="62" r="3" fill="#0f172a"/><line x1="22" y1="62" x2="33" y2="62" stroke="#0f172a" stroke-width="2.5" stroke-linecap="round"/><line x1="25" y1="20" x2="45" y2="38" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" opacity="0.8"/></svg>',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotización <?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?> &bull; <?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --brand-primary: <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;
            --brand-primary-hover: <?= htmlspecialchars($colorPrimarioHover, ENT_QUOTES) ?>;
            --brand-accent: <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>;
            --brand-soft: rgba(217, 119, 6, 0.08);

            --text-dark: #0f172a;
            --text-body: #1e293b;
            --text-muted: #475569;
            --text-light: #64748b;
            --border: #cbd5e1;
            --border-light: #e2e8f0;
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
            background: <?= $isPdfMode ? '#ffffff' : '#f1f5f9' ?>;
            color: var(--text-body);
            font-size: 12px;
            line-height: 1.45;
            padding: <?= $isPdfMode ? '0' : '24px 16px' ?>;
            -webkit-font-smoothing: antialiased;
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }

        .money {
            white-space: nowrap !important;
            font-variant-numeric: tabular-nums;
            font-family: 'JetBrains Mono', monospace;
        }

        /* BARRA SUPERIOR DE ACCIONES (Sólo en vista web) */
        .documento-topbar {
            max-width: 920px;
            margin: 0 auto 18px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }

        .documento-topbar-title {
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #f8fafc;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-doc {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
            border: none;
            line-height: 1;
        }

        .btn-doc-back {
            background: #334155;
            color: #f1f5f9;
        }
        .btn-doc-back:hover {
            background: #475569;
            color: #ffffff;
        }

        .btn-doc-print {
            background: var(--brand-primary);
            color: #ffffff;
        }
        .btn-doc-print:hover {
            background: var(--brand-primary-hover);
        }

        .btn-doc-pdf {
            background: #10b981;
            color: #ffffff;
        }
        .btn-doc-pdf:hover {
            background: #059669;
        }

        /* HOJA A4 COMERCIAL */
        .paper-sheet {
            max-width: 920px;
            margin: 0 auto;
            background: #ffffff;
            border: <?= $isPdfMode ? 'none' : '1px solid #e2e8f0' ?>;
            box-shadow: <?= $isPdfMode ? 'none' : '0 6px 20px rgba(0, 0, 0, 0.08)' ?>;
            border-radius: <?= $isPdfMode ? '0' : '6px' ?>;
            padding: <?= $isPdfMode ? '0' : '36px 42px' ?>;
            box-sizing: border-box;
        }

        /* ENCABEZADO INSTITUCIONAL */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            border-bottom: 2.5px solid var(--brand-primary);
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .header-brand {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .logo-img {
            max-width: 280px;
            max-height: 70px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
            margin-bottom: 4px;
        }

        .brand-contact {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .brand-contact strong {
            color: var(--text-dark);
        }

        .doc-meta {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 3px;
        }

        .doc-tag {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--brand-primary);
            background: var(--brand-soft);
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #fde68a;
            display: inline-block;
        }

        .doc-number {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.5px;
            line-height: 1.1;
            margin-top: 2px;
        }

        .doc-date {
            font-size: 11.5px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .doc-agent {
            font-size: 10.5px;
            color: var(--text-light);
        }

        /* BLOQUE CLIENTE Y PROYECTO */
        .client-box {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid var(--brand-accent);
            border-radius: 5px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        .box-title {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-light);
            margin-bottom: 3px;
        }

        .box-name {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.25;
            margin-bottom: 2px;
        }

        .box-data {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* TABLA COMERCIAL DE ÍTEMS */
        .table-heading {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        table.doc-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        table.doc-table th {
            background: var(--bg-table-header);
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            padding: 8px 6px;
            border-top: 1px solid var(--border);
            border-bottom: 1.5px solid var(--border);
            box-sizing: border-box;
        }

        table.doc-table td {
            padding: 8px 6px;
            border-bottom: 1px solid var(--border-light);
            vertical-align: middle;
            box-sizing: border-box;
            font-size: 11.5px;
        }

        table.doc-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        table.doc-table tr:last-child td {
            border-bottom: 1px solid var(--border);
        }

        .col-icon {
            width: 65px;
            text-align: center;
        }

        .col-desc {
            width: 44%;
            text-align: left;
        }

        .col-dims {
            width: 17%;
            text-align: center;
        }

        .col-cant {
            width: 9%;
            text-align: center;
        }

        .col-unit {
            width: 14%;
            text-align: right;
        }

        .col-sub {
            width: 16%;
            text-align: right;
        }

        .item-icon-box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 38px;
            background: #f8fafc;
            border: 1px solid var(--border-light);
            border-radius: 4px;
            margin: 0 auto;
            overflow: hidden;
        }

        .item-icon-box img {
            max-width: 42px;
            max-height: 34px;
            object-fit: contain;
        }

        .item-title {
            font-weight: 700;
            font-size: 12.5px;
            color: var(--text-dark);
            margin-bottom: 2px;
            line-height: 1.3;
        }

        .item-subtitle {
            font-size: 10.5px;
            color: var(--text-light);
            line-height: 1.35;
        }

        .item-dim-badge {
            display: inline-block;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 11px;
            color: var(--text-dark);
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 3px;
            border: 1px solid var(--border-light);
            white-space: nowrap;
        }

        /* BLOQUE INFERIOR: CONDICIONES Y TOTALES */
        .bottom-section {
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
            margin-top: 10px;
        }

        .conditions-card {
            background: #f8fafc;
            border: 1px solid var(--border-light);
            border-radius: 5px;
            padding: 10px 12px;
            font-size: 10.5px;
            color: var(--text-muted);
            line-height: 1.45;
        }

        .conditions-card-title {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .conditions-card ul {
            padding-left: 14px;
            margin: 0;
        }

        .conditions-card li {
            margin-bottom: 2px;
        }

        .totals-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-top: 3px solid var(--brand-primary);
            border-radius: 5px;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .totals-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .totals-line.discount {
            color: #dc2626;
            font-weight: 600;
        }

        .totals-line.grand {
            border-top: 2px solid var(--border);
            padding-top: 8px;
            margin-top: 4px;
            font-size: 14px;
            font-weight: 800;
            color: var(--text-dark);
        }

        .totals-line.grand .grand-price {
            font-size: 17px;
            color: #0f172a;
            letter-spacing: -0.3px;
        }

        /* PIE INSTITUCIONAL Y FIRMA */
        .doc-footer {
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 10px;
            color: var(--text-light);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signature-area {
            width: 200px;
            border-top: 1px solid var(--border);
            text-align: center;
            padding-top: 4px;
            font-size: 10px;
            color: var(--text-muted);
        }

        /* ==========================================================
           REGLAS DE IMPRESIÓN Y PDF (@media print)
           ========================================================== */
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 12mm 12mm;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 11px;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .documento-topbar {
                display: none !important;
            }

            .paper-sheet {
                border: none !important;
                box-shadow: none !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .doc-header {
                padding-bottom: 8px;
                margin-bottom: 10px;
            }

            .logo-img {
                max-width: 260px !important;
                max-height: 65px !important;
            }

            .client-box {
                padding: 8px 12px;
                margin-bottom: 12px;
            }

            table.doc-table th {
                padding: 6px 4px;
                font-size: 9.5px;
            }

            table.doc-table td {
                padding: 6px 4px;
                font-size: 10.5px;
            }

            .item-icon-box {
                width: 38px;
                height: 30px;
            }

            .bottom-section {
                margin-top: 8px;
                gap: 12px;
            }

            .totals-card {
                padding: 8px 12px;
            }

            .totals-line.grand .grand-price {
                font-size: 15px;
            }

            .doc-footer {
                margin-top: 16px;
                padding-top: 8px;
            }
        }
    </style>
</head>
<body>

    <?php 
    $isPublicView = !empty($isPublicView);
    $tokenPublico = (string)($cotizacion['token_publico'] ?? '');
    $pdfUrl = $isPublicView && $tokenPublico !== ''
        ? url('/cotizador/publico/' . $tokenPublico . '/pdf?download=1')
        : url('/cotizador/' . $cotizacion['id'] . '/pdf?download=1');
    ?>

    <?php if (!$isPdfMode): ?>
        <!-- BARRA SUPERIOR DE ACCIONES EN PANTALLA -->
        <div class="documento-topbar">
            <div class="documento-topbar-title">
                <span>Cotización Comercial</span>
                <span style="color:#94a3b8;">&bull;</span>
                <span class="mono" style="color:#fbbf24;"><?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?></span>
            </div>
            <div class="topbar-actions">
                <?php if (!$isPublicView): ?>
                    <a href="<?= url('/cotizador/' . $cotizacion['id']) ?>" class="btn-doc btn-doc-back">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        Volver al Detalle
                    </a>
                <?php endif; ?>
                <button type="button" onclick="window.print()" class="btn-doc btn-doc-print">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Imprimir Cotización
                </button>
                <a href="<?= $pdfUrl ?>" class="btn-doc btn-doc-pdf" target="_blank">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Descargar PDF
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- HOJA COMERCIAL -->
    <div class="paper-sheet">
        
        <!-- CABECERA INSTITUCIONAL CON MEMBRETE OFICIAL -->
        <header class="doc-header">
            <div class="header-brand">
                <?php if (!empty($logoSrc)): ?>
                    <img src="<?= $logoSrc ?>" alt="<?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?>" class="logo-img">
                <?php else: ?>
                    <h2 style="font-size:20px; font-weight:800; color:var(--text-dark);"><?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></h2>
                <?php endif; ?>
                <div class="brand-contact">
                    <div><strong><?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></strong></div>
                    <div><?= htmlspecialchars($emisorDireccion, ENT_QUOTES) ?></div>
                    <div>Tel: <?= htmlspecialchars($emisorTelefono, ENT_QUOTES) ?> &bull; Email: <?= htmlspecialchars($emisorEmail, ENT_QUOTES) ?></div>
                    <div style="color:var(--brand-primary); font-weight:600;"><?= htmlspecialchars($emisorWeb, ENT_QUOTES) ?></div>
                </div>
            </div>

            <div class="doc-meta">
                <span class="doc-tag">COTIZACIÓN</span>
                <div class="doc-number mono"><?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?></div>
                <div class="doc-date">Fecha: <strong><?= htmlspecialchars($fechaEmision, ENT_QUOTES) ?></strong></div>
                <div class="doc-agent">Atendido por: <?= htmlspecialchars((string)($cotizacion['usuario_nombre'] ?? 'Mostrador'), ENT_QUOTES) ?></div>
            </div>
        </header>

        <!-- BANNER DE CLIENTE Y REFERENCIA -->
        <section class="client-box">
            <div>
                <div class="box-title">Datos del Cliente</div>
                <div class="box-name" style="font-size:15px; font-weight:800; color:var(--text-dark); margin-bottom:5px; letter-spacing:-0.2px;">
                    <?= htmlspecialchars((string)($cotizacion['cliente_nombre'] !== '' ? $cotizacion['cliente_nombre'] : 'Consumidor Final'), ENT_QUOTES) ?>
                </div>
                <div class="box-data" style="display:flex; flex-direction:column; gap:2px;">
                    <?php if (!empty($cotizacion['cliente_telefono'])): ?>
                        <div>Teléfono: <strong><?= htmlspecialchars((string)$cotizacion['cliente_telefono'], ENT_QUOTES) ?></strong></div>
                    <?php endif; ?>
                    <?php if (!empty($cotizacion['cliente_email'])): ?>
                        <div>Email: <?= htmlspecialchars((string)$cotizacion['cliente_email'], ENT_QUOTES) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($cotizacion['cliente_cuit_dni'])): ?>
                        <div>CUIT / DNI: <?= htmlspecialchars((string)$cotizacion['cliente_cuit_dni'], ENT_QUOTES) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($cotizacion['cliente_direccion'])): ?>
                        <div>Dirección: <?= htmlspecialchars((string)$cotizacion['cliente_direccion'], ENT_QUOTES) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="box-title">Referencia y Validez</div>
                <div class="box-data" style="margin-top: 4px;">
                    <?php if (!empty($cotizacion['proyecto_referencia'])): ?>
                        <div>Obra / Referencia: <strong><?= htmlspecialchars((string)$cotizacion['proyecto_referencia'], ENT_QUOTES) ?></strong></div>
                    <?php else: ?>
                        <div>Cotización de Mostrador</div>
                    <?php endif; ?>
                    <div style="margin-top: 3px;">Validez de la oferta: <strong><?= $diasValidez ?> días corridos</strong> (hasta el <?= $fechaValidez ?>)</div>
                    <div>Condición de pago: <strong>Contado / Según acuerdo comercial</strong></div>
                </div>
            </div>
        </section>

        <!-- TABLA COMERCIAL DE ÍTEMS -->
        <div class="table-heading">
            <span>Detalle de Aberturas y Productos Cotizados</span>
            <span style="font-size:10.5px; font-weight:600; color:var(--text-light); text-transform:none;">
                <?= count($cotizacion['items']) ?> <?= count($cotizacion['items']) === 1 ? 'ítem' : 'ítems' ?>
            </span>
        </div>

        <table class="doc-table">
            <thead>
                <tr>
                    <th class="col-icon">Tipología</th>
                    <th class="col-desc">Descripción Comercial</th>
                    <th class="col-dims">Medidas</th>
                    <th class="col-cant">Cant.</th>
                    <th class="col-unit">Precio Unit.</th>
                    <th class="col-sub">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cotizacion['items'] as $it): 
                    $info = $formatItemComercial($it);
                    $tipo = $info['tipo'];
                    
                    // Medidas
                    $ancho = (int)($it['ancho_mm'] ?? 0);
                    $alto  = (int)($it['alto_mm'] ?? 0);
                    $textoMedidas = '—';
                    if ($ancho > 0 && $alto > 0) {
                        $textoMedidas = number_format($ancho, 0, '', '.') . ' × ' . number_format($alto, 0, '', '.') . ' mm';
                    } elseif ($tipo === 'mampara') {
                        $textoMedidas = 'Estándar';
                    }

                    // Ícono o miniatura
                    $iconHtml = $svgIcons[$tipo] ?? $svgIcons['ventana'];
                    if ($tipo === 'mampara' && !empty($info['params']['imagen_tipologia'])) {
                        $imgUrl = htmlspecialchars((string)$info['params']['imagen_tipologia'], ENT_QUOTES);
                        $iconHtml = "<img src=\"{$imgUrl}\" alt=\"Mampara\">";
                    } elseif ($tipo === 'ventana' && !empty($info['params']['tipologia_codigo'])) {
                        $tipCod = strtolower((string)$info['params']['tipologia_codigo']);
                        $catTips = \App\Modules\Cotizador\Services\CotizadorCoeficientesService::CATALOGO_TIPOLOGIAS;
                        $imgRel = $catTips[$tipCod]['imagen'] ?? null;
                        if ($imgRel) {
                            $fullImg = dirname(__DIR__, 3) . '/public/' . ltrim($imgRel, '/');
                            if (file_exists($fullImg)) {
                                $imgSrc = asset($imgRel);
                                $iconHtml = "<img src=\"{$imgSrc}\" alt=\"{$tipCod}\" style=\"max-height:34px; max-width:44px; object-fit:contain;\">";
                            }
                        } elseif (($catTips[$tipCod]['icono'] ?? '') === 'puerta') {
                            $iconHtml = $svgIcons['puerta'] ?? $svgIcons['ventana'];
                        }
                    }
                ?>
                    <tr>
                        <td class="col-icon">
                            <div class="item-icon-box">
                                <?= $iconHtml ?>
                            </div>
                        </td>
                        <td class="col-desc">
                            <div class="item-title"><?= htmlspecialchars($info['titulo'], ENT_QUOTES) ?></div>
                            <?php foreach ($info['detalles'] as $det): ?>
                                <div class="item-subtitle">&bull; <?= htmlspecialchars($det, ENT_QUOTES) ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td class="col-dims">
                            <?php if ($textoMedidas !== '—'): ?>
                                <span class="item-dim-badge"><?= htmlspecialchars($textoMedidas, ENT_QUOTES) ?></span>
                            <?php else: ?>
                                <span style="color:var(--text-light);"><?= htmlspecialchars($textoMedidas, ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="col-cant mono" style="font-weight:700;">
                            <?= (int)$it['cantidad'] ?> u.
                        </td>
                        <td class="col-unit money" style="color:var(--text-muted);">
                            $ <?= number_format((float)$it['precio_unitario'], 2, ',', '.') ?>
                        </td>
                        <td class="col-sub money" style="font-weight:700; color:var(--text-dark);">
                            $ <?= number_format((float)$it['subtotal'], 2, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- SECCIÓN INFERIOR: CONDICIONES Y TOTALES -->
        <section class="bottom-section">
            <div class="conditions-card">
                <div class="conditions-card-title">Condiciones Comerciales y Notas</div>
                <ul>
                    <li>Los importes consignados están expresados en <strong>Pesos Argentinos ($ ARS)</strong>.</li>
                    <li>Precios válidos por 15 días corridos a partir de la fecha de emisión de esta cotización.</li>
                    <li>Las aberturas de aluminio incluyen perfiles de aleación certificada, kit de armado y herrajes según línea cotizada.</li>
                    <li>Plazos de entrega a coordinar al momento de la confirmación formal del pedido o seña.</li>
                    <li>La cotización no reserva materiales ni congela precios sin anticipo comercial pactado.</li>
                </ul>
            </div>

            <?php
            $condicionVigente = trim((string)($cotizacion['iva_condicion'] ?? 'Consumidor final'));
            $esPlusIva = ($condicionVigente === '+ IVA' 
                || str_contains($condicionVigente, '+ IVA') 
                || str_contains($condicionVigente, '+IVA')
                || str_contains($condicionVigente, '+ iva')
                || str_contains($condicionVigente, '+iva'));

            $rawAlic = $cotizacion['alicuota_iva'] ?? 0.21;
            $alicuotaVal = (is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
            $alicuotaPorc = $alicuotaVal * 100;

            $subtotalVal = (float)$cotizacion['subtotal'];
            $descPorc = (float)$cotizacion['descuento_porcentaje'];
            $descMonto = (float)$cotizacion['descuento_monto'];
            $baseImponibleVal = isset($cotizacion['base_imponible']) ? (float)$cotizacion['base_imponible'] : round($subtotalVal - $descMonto, 2);
            $ivaMontoVal = isset($cotizacion['iva_monto']) ? (float)$cotizacion['iva_monto'] : ($esPlusIva ? round($baseImponibleVal * $alicuotaVal, 2) : 0.0);
            $totalVal = (float)$cotizacion['total'];
            ?>
            <div class="totals-card">
                <div class="totals-line">
                    <span>Subtotal:</span>
                    <strong class="money">$ <?= number_format($subtotalVal, 2, ',', '.') ?></strong>
                </div>

                <div class="totals-line">
                    <span>Condición:</span>
                    <strong><?= htmlspecialchars($esPlusIva ? '+ IVA' : 'Consumidor final', ENT_QUOTES) ?></strong>
                </div>

                <?php if ($descPorc > 0 || $descMonto > 0): ?>
                    <div class="totals-line discount">
                        <span>Descuento Comercial (<?= number_format($descPorc, 1) ?>%):</span>
                        <strong class="money">-$ <?= number_format($descMonto, 2, ',', '.') ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($esPlusIva): ?>
                    <div class="totals-line">
                        <span>Base Imponible:</span>
                        <strong class="money">$ <?= number_format($baseImponibleVal, 2, ',', '.') ?></strong>
                    </div>
                    <div class="totals-line">
                        <span>Alícuota IVA:</span>
                        <strong><?= (float)$alicuotaPorc ?>%</strong>
                    </div>
                    <div class="totals-line" style="color:var(--brand-primary, #d97706); font-weight:700;">
                        <span>IVA Calculado:</span>
                        <strong class="money">$ <?= number_format($ivaMontoVal, 2, ',', '.') ?></strong>
                    </div>
                <?php endif; ?>

                <div class="totals-line grand">
                    <span>TOTAL GENERAL:</span>
                    <span class="grand-price money">$ <?= number_format($totalVal, 2, ',', '.') ?></span>
                </div>
            </div>
        </section>

        <!-- PIE INSTITUCIONAL Y FIRMA -->
        <footer class="doc-footer">
            <div style="max-width: 55%;">
                <div><strong>Murano Cristal y Aluminio &bull; Fábrica de Aberturas y Vidrios</strong></div>
                <div>Documento generado por el Cotizador Comercial &bull; Fecha y hora: <?= date('d/m/Y H:i') ?></div>
            </div>

            <div class="signature-area">
                <div style="height: 32px;"></div>
                <div><strong>Conformidad del Cliente</strong></div>
                <div style="font-size:9px; color:var(--text-light);">Firma y Aclaración</div>
            </div>
        </footer>

    </div>

</body>
</html>
