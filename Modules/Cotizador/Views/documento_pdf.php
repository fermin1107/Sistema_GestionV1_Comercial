<?php

declare(strict_types=1);

/**
 * Plantilla Documental Comercial Oficial para Exportación a PDF vía mPDF (Cotizador MuranoV2).
 * 
 * Diseñada exclusivamente para renderizado determinista en A4 por mPDF.
 * Replica fielmente la estética delicada, equilibrada y moderna de documento.php
 * mediante tablas y bloques 100% compatibles con el motor mPDF.
 * 
 * @var array $cotizacion Datos completos de la cotización y sus ítems
 */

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

// Íconos vectoriales SVG limpios y compatibles con mPDF
$svgIcons = [
    'ventana' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="5" y="5" width="110" height="80" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><rect x="12" y="12" width="46" height="66" rx="2" fill="#e0f2fe" stroke="#0284c7" stroke-width="3"/><rect x="62" y="12" width="46" height="66" rx="2" fill="#bae6fd" stroke="#0284c7" stroke-width="3"/><line x1="53" y1="40" x2="53" y2="50" stroke="#0369a1" stroke-width="4"/><line x1="67" y1="40" x2="67" y2="50" stroke="#0369a1" stroke-width="4"/></svg>',
    'vidrio' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="15" y="10" width="90" height="70" rx="4" fill="#ecfeff" stroke="#0891b2" stroke-width="4"/><line x1="30" y1="20" x2="50" y2="40" stroke="#ffffff" stroke-width="3"/><line x1="65" y1="20" x2="95" y2="50" stroke="#ffffff" stroke-width="3"/><line x1="30" y1="50" x2="55" y2="75" stroke="#a5f3fc" stroke-width="2"/></svg>',
    'espejo' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="10" y="8" width="100" height="74" rx="6" fill="#f8fafc" stroke="#475569" stroke-width="4"/><rect x="18" y="16" width="84" height="58" rx="3" fill="#f1f5f9" stroke="#94a3b8" stroke-width="2"/><line x1="30" y1="25" x2="80" y2="65" stroke="#38bdf8" stroke-width="3"/><line x1="45" y1="25" x2="90" y2="60" stroke="#bae6fd" stroke-width="2"/></svg>',
    'mosquitero' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="8" y="8" width="104" height="74" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><path d="M 18,18 L 102,18 M 18,36 L 102,36 M 18,54 L 102,54 M 18,72 L 102,72" stroke="#94a3b8" stroke-width="1.5"/><path d="M 30,18 L 30,72 M 50,18 L 50,72 M 70,18 L 70,72 M 90,18 L 90,72" stroke="#94a3b8" stroke-width="1.5"/></svg>',
    'mampara' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="10" y="5" width="100" height="80" rx="3" fill="#f8fafc" stroke="#334155" stroke-width="4"/><rect x="16" y="10" width="40" height="70" fill="#e0f2fe" stroke="#0284c7" stroke-width="2"/><rect x="62" y="10" width="42" height="70" fill="#bae6fd" stroke="#0284c7" stroke-width="2"/><circle cx="50" cy="45" r="3" fill="#0369a1"/></svg>',
    'servicio' => '<svg viewBox="0 0 120 90" width="38" height="30"><rect x="10" y="25" width="60" height="45" rx="3" fill="#f1f5f9" stroke="#475569" stroke-width="4"/><path d="M 70,40 L 95,40 L 105,52 L 105,70 L 70,70 Z" fill="#e2e8f0" stroke="#475569" stroke-width="4"/><circle cx="32" cy="72" r="9" fill="#334155"/><circle cx="88" cy="72" r="9" fill="#334155"/></svg>',
    'puerta' => '<svg viewBox="0 0 90 120" width="30" height="30"><rect x="10" y="5" width="70" height="110" rx="2" fill="#f8fafc" stroke="#334155" stroke-width="3"/><rect x="18" y="13" width="54" height="48" rx="2" fill="#e0f2fe" stroke="#0284c7" stroke-width="2"/><rect x="18" y="67" width="54" height="40" rx="2" fill="#e2e8f0" stroke="#64748b" stroke-width="2"/><circle cx="25" cy="62" r="3" fill="#0f172a"/><line x1="22" y1="62" x2="33" y2="62" stroke="#0f172a" stroke-width="2.5"/><line x1="25" y1="20" x2="45" y2="38" stroke="#ffffff" stroke-width="1.5"/></svg>',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotización <?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 8.5pt;
            line-height: 1.4;
        }

        .mono {
            font-family: 'DejaVu Sans Mono', Courier, monospace;
        }

        /* ENCABEZADO INSTITUCIONAL */
        .doc-header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2pt solid <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;
            margin-bottom: 11pt;
            padding-bottom: 9pt;
        }

        .doc-header-table td {
            vertical-align: top;
            border: none;
            padding: 0;
        }

        .logo-img {
            max-height: 48px;
            max-width: 220px;
        }

        .brand-contact {
            font-size: 8pt;
            color: #475569;
            line-height: 1.38;
            margin-top: 4pt;
        }

        .brand-contact strong {
            color: #0f172a;
            font-size: 8.5pt;
        }

        .doc-tag {
            font-size: 7.5pt;
            font-weight: bold;
            color: <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;
            background-color: #fffbeb;
            border: 0.6pt solid #fde68a;
            padding: 2.5pt 7pt;
            border-radius: 3pt;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
        }

        .doc-number {
            font-size: 16.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3pt;
            margin-bottom: 3pt;
            font-family: 'DejaVu Sans Mono', Courier, monospace;
            letter-spacing: -0.3pt;
        }

        .doc-meta-text {
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.4;
        }

        /* BLOQUE CLIENTE Y PROYECTO */
        .client-box-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border: 0.6pt solid #e2e8f0;
            border-left: 3pt solid <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>;
            border-radius: 4pt;
            margin-bottom: 12pt;
        }

        .client-box-table td.col-client {
            width: 54%;
            padding: 8pt 11pt;
            vertical-align: top;
            border: none;
        }

        .client-box-table td.col-validity {
            width: 46%;
            padding: 8pt 11pt;
            vertical-align: top;
            border: none;
            border-left: 0.5pt solid #e2e8f0;
        }

        .box-title {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            color: #64748b;
            margin-bottom: 3pt;
        }

        .box-name {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.3;
            margin-bottom: 4pt;
            letter-spacing: -0.2pt;
        }

        .box-data {
            font-size: 8pt;
            color: #475569;
            line-height: 1.45;
        }

        .box-data strong {
            color: #0f172a;
        }

        /* TABLA DE PRODUCTOS */
        .table-heading-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4pt;
        }

        .table-heading-table td {
            border: none;
            padding: 0;
        }

        .table-heading-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            color: #0f172a;
        }

        .table-heading-count {
            text-align: right;
            font-size: 7.5pt;
            font-weight: normal;
            color: #64748b;
        }

        table.doc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12pt;
        }

        table.doc-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5pt;
            letter-spacing: 0.3pt;
            padding: 6pt 5pt;
            border-top: 0.6pt solid #cbd5e1;
            border-bottom: 1pt solid #cbd5e1;
        }

        table.doc-table td {
            padding: 6pt 5pt;
            border-bottom: 0.5pt solid #e2e8f0;
            vertical-align: middle;
            font-size: 8.5pt;
        }

        table.doc-table tr {
            page-break-inside: avoid;
        }

        table.doc-table tr:last-child td {
            border-bottom: 0.8pt solid #cbd5e1;
        }

        .col-icon {
            width: 44px;
            text-align: center;
        }

        .col-desc {
            width: 43%;
            text-align: left;
        }

        .col-dims {
            width: 17%;
            text-align: center;
        }

        .col-cant {
            width: 8%;
            text-align: center;
        }

        .col-unit {
            width: 16%;
            text-align: right;
        }

        .col-sub {
            width: 16%;
            text-align: right;
        }

        .item-icon-box {
            width: 38px;
            height: 30px;
            background-color: #f8fafc;
            border: 0.5pt solid #e2e8f0;
            border-radius: 3pt;
            text-align: center;
            vertical-align: middle;
            margin: 0 auto;
            padding-top: 1pt;
        }

        .item-title {
            font-weight: bold;
            font-size: 9pt;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 1.5pt;
        }

        .item-subtitle {
            font-size: 7.5pt;
            color: #64748b;
            line-height: 1.35;
        }

        .item-dim-badge {
            font-family: 'DejaVu Sans Mono', Courier, monospace;
            font-weight: bold;
            font-size: 7.5pt;
            color: #0f172a;
            background-color: #f1f5f9;
            padding: 1.5pt 5pt;
            border-radius: 2pt;
            border: 0.5pt solid #e2e8f0;
            white-space: nowrap;
        }

        /* SECCIÓN INFERIOR: CONDICIONES Y TOTALES */
        .bottom-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            margin-top: 8pt;
        }

        .bottom-table td {
            vertical-align: top;
            border: none;
            padding: 0;
        }

        .conditions-card {
            background-color: #f8fafc;
            border: 0.6pt solid #e2e8f0;
            border-radius: 4pt;
            padding: 8pt 10pt;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.45;
        }

        .conditions-card-title {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            color: #0f172a;
            margin-bottom: 4pt;
        }

        .conditions-card ul {
            padding-left: 11pt;
            margin: 0;
        }

        .conditions-card li {
            margin-bottom: 2pt;
        }

        .totals-card {
            background-color: #ffffff;
            border: 0.7pt solid #cbd5e1;
            border-top: 2.5pt solid <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;
            border-radius: 4pt;
            padding: 8pt 10pt;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .totals-table td {
            padding: 2.5pt 0;
            border: none;
        }

        .totals-label {
            color: #475569;
            text-align: left;
        }

        .totals-value {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
            font-family: 'DejaVu Sans Mono', Courier, monospace;
        }

        .totals-grand td {
            border-top: 1.2pt solid #cbd5e1;
            padding-top: 6pt;
            margin-top: 3pt;
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
        }

        .totals-grand .grand-price {
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            font-family: 'DejaVu Sans Mono', Courier, monospace;
        }

        /* PIE INSTITUCIONAL Y FIRMA */
        .doc-footer-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 0.6pt solid #e2e8f0;
            margin-top: 14pt;
            padding-top: 8pt;
            page-break-inside: avoid;
        }

        .doc-footer-table td {
            vertical-align: bottom;
            border: none;
            padding: 0;
            font-size: 7.5pt;
            color: #64748b;
        }

        .signature-box {
            width: 160px;
            border-top: 0.75pt solid #94a3b8;
            text-align: center;
            padding-top: 3pt;
            font-size: 7.5pt;
            color: #334155;
            margin-left: auto;
        }
    </style>
</head>
<body>

    <!-- CABECERA INSTITUCIONAL CON MEMBRETE OFICIAL -->
    <table class="doc-header-table">
        <tr>
            <td style="width: 58%;">
                <?php if (!empty($logoSrc)): ?>
                    <img src="<?= $logoSrc ?>" alt="<?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?>" class="logo-img">
                <?php else: ?>
                    <div style="font-size:15pt; font-weight:bold; color:#0f172a; margin-bottom:3pt;"><?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></div>
                <?php endif; ?>
                <div class="brand-contact">
                    <div><strong><?= htmlspecialchars($emisorNombre, ENT_QUOTES) ?></strong></div>
                    <div><?= htmlspecialchars($emisorDireccion, ENT_QUOTES) ?></div>
                    <div>Tel: <?= htmlspecialchars($emisorTelefono, ENT_QUOTES) ?> &bull; Email: <?= htmlspecialchars($emisorEmail, ENT_QUOTES) ?></div>
                    <div style="color:<?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>; font-weight:bold;"><?= htmlspecialchars($emisorWeb, ENT_QUOTES) ?></div>
                </div>
            </td>
            <td style="width: 42%; text-align: right;">
                <span class="doc-tag">COTIZACIÓN</span>
                <div class="doc-number"><?= htmlspecialchars((string)$cotizacion['numero'], ENT_QUOTES) ?></div>
                <div class="doc-meta-text">Fecha de Emisión: <strong style="color:#0f172a;"><?= htmlspecialchars($fechaEmision, ENT_QUOTES) ?></strong></div>
                <div class="doc-meta-text" style="color:#64748b;">Asesor Comercial: <?= htmlspecialchars((string)($cotizacion['usuario_nombre'] ?? 'Mostrador'), ENT_QUOTES) ?></div>
            </td>
        </tr>
    </table>

    <!-- BANNER DE CLIENTE Y REFERENCIA -->
    <table class="client-box-table">
        <tr>
            <td class="col-client">
                <div class="box-title">Datos del Cliente</div>
                <div class="box-name">
                    <?= htmlspecialchars((string)($cotizacion['cliente_nombre'] !== '' ? $cotizacion['cliente_nombre'] : 'Consumidor Final'), ENT_QUOTES) ?>
                </div>
                <div class="box-data">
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
            </td>
            <td class="col-validity">
                <div class="box-title">Referencia y Validez</div>
                <div class="box-data" style="margin-top: 2pt;">
                    <?php if (!empty($cotizacion['proyecto_referencia'])): ?>
                        <div>Obra / Referencia: <strong><?= htmlspecialchars((string)$cotizacion['proyecto_referencia'], ENT_QUOTES) ?></strong></div>
                    <?php else: ?>
                        <div style="color:#64748b;">Cotización de Mostrador</div>
                    <?php endif; ?>
                    <div style="margin-top: 3pt;">Validez de la oferta: <strong><?= $diasValidez ?> días corridos</strong> (hasta el <?= $fechaValidez ?>)</div>
                    <div>Condición de pago: <strong>Contado / Según acuerdo comercial</strong></div>
                </div>
            </td>
        </tr>
    </table>

    <!-- TABLA COMERCIAL DE ÍTEMS -->
    <table class="table-heading-table">
        <tr>
            <td class="table-heading-title">Detalle de Aberturas y Productos Cotizados</td>
            <td class="table-heading-count">
                <?= count($cotizacion['items']) ?> <?= count($cotizacion['items']) === 1 ? 'ítem' : 'ítems' ?>
            </td>
        </tr>
    </table>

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
                
                $ancho = (int)($it['ancho_mm'] ?? 0);
                $alto  = (int)($it['alto_mm'] ?? 0);
                $textoMedidas = '—';
                if ($ancho > 0 && $alto > 0) {
                    $textoMedidas = number_format($ancho, 0, '', '.') . ' × ' . number_format($alto, 0, '', '.') . ' mm';
                } elseif ($tipo === 'mampara') {
                    $textoMedidas = 'Estándar';
                }

                $iconHtml = $svgIcons[$tipo] ?? $svgIcons['ventana'];
                if ($tipo === 'mampara' && !empty($info['params']['imagen_tipologia'])) {
                    $imgUrl = htmlspecialchars((string)$info['params']['imagen_tipologia'], ENT_QUOTES);
                    $iconHtml = "<img src=\"{$imgUrl}\" alt=\"Mampara\" style=\"max-width:36px; max-height:28px;\">";
                } elseif ($tipo === 'ventana' && !empty($info['params']['tipologia_codigo'])) {
                    $tipCod = strtolower((string)$info['params']['tipologia_codigo']);
                    $catTips = \App\Modules\Cotizador\Services\CotizadorCoeficientesService::CATALOGO_TIPOLOGIAS;
                    $imgRel = $catTips[$tipCod]['imagen'] ?? null;
                    if ($imgRel) {
                        $fullImg = dirname(__DIR__, 3) . '/public/' . ltrim($imgRel, '/');
                        if (file_exists($fullImg)) {
                            $mime = 'image/png';
                            $base64Data = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullImg));
                            $iconHtml = "<img src=\"{$base64Data}\" alt=\"{$tipCod}\" style=\"max-width:36px; max-height:28px;\">";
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
                            <span style="color:#64748b;"><?= htmlspecialchars($textoMedidas, ENT_QUOTES) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="col-cant mono" style="font-weight:bold; color:#0f172a;">
                        <?= (int)$it['cantidad'] ?> u.
                    </td>
                    <td class="col-unit mono" style="color:#475569;">
                        $ <?= number_format((float)$it['precio_unitario'], 2, ',', '.') ?>
                    </td>
                    <td class="col-sub mono" style="font-weight:bold; color:#0f172a;">
                        $ <?= number_format((float)$it['subtotal'], 2, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- SECCIÓN INFERIOR: CONDICIONES Y TOTALES -->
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

    $subtotalVal = (float)($cotizacion['subtotal'] ?? $cotizacion['subtotal_neto'] ?? $cotizacion['subtotal_bruto'] ?? 0);
    $descPorc = (float)($cotizacion['descuento_porcentaje'] ?? $cotizacion['descuento_general_porcentaje'] ?? 0);
    $descMonto = (float)($cotizacion['descuento_monto'] ?? $cotizacion['descuento_general_monto'] ?? 0);
    $baseImponibleVal = isset($cotizacion['base_imponible']) ? (float)$cotizacion['base_imponible'] : round($subtotalVal - $descMonto, 2);
    $ivaMontoVal = isset($cotizacion['iva_monto']) ? (float)$cotizacion['iva_monto'] : ($esPlusIva ? round($baseImponibleVal * $alicuotaVal, 2) : 0.0);
    $totalVal = (float)$cotizacion['total'];
    ?>
    <table class="bottom-table">
        <tr>
            <td style="width: 53%; padding-right: 11pt;">
                <div class="conditions-card">
                    <div class="conditions-card-title">Condiciones Comerciales y Notas</div>
                    <ul>
                        <li>Los importes consignados están expresados en <strong>Pesos Argentinos ($ ARS)</strong>.</li>
                        <li>Precios válidos por <?= $diasValidez ?> días corridos a partir de la fecha de emisión.</li>
                        <li>Las aberturas de aluminio incluyen perfiles de aleación certificada, kit de armado y herrajes según línea cotizada.</li>
                        <li>Plazos de entrega a coordinar al momento de la confirmación formal del pedido o seña.</li>
                        <li>La cotización no reserva materiales ni congela precios sin anticipo comercial pactado.</li>
                    </ul>
                </div>
            </td>
            <td style="width: 47%;">
                <div class="totals-card">
                    <table class="totals-table">
                        <tr>
                            <td class="totals-label">Subtotal:</td>
                            <td class="totals-value">$ <?= number_format($subtotalVal, 2, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td class="totals-label">Condición Fiscal:</td>
                            <td class="totals-value" style="font-family:'DejaVu Sans',sans-serif;"><?= htmlspecialchars($esPlusIva ? '+ IVA' : 'Consumidor final', ENT_QUOTES) ?></td>
                        </tr>
                        <?php if ($descPorc > 0 || $descMonto > 0): ?>
                            <tr>
                                <td class="totals-label" style="color:#dc2626; font-weight:bold;">Descuento Comercial (<?= number_format($descPorc, 1) ?>%):</td>
                                <td class="totals-value" style="color:#dc2626;">-$ <?= number_format($descMonto, 2, ',', '.') ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($esPlusIva): ?>
                            <tr>
                                <td class="totals-label">Base Imponible:</td>
                                <td class="totals-value">$ <?= number_format($baseImponibleVal, 2, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <td class="totals-label">Alícuota IVA:</td>
                                <td class="totals-value"><?= (float)$alicuotaPorc ?>%</td>
                            </tr>
                            <tr>
                                <td class="totals-label" style="color:<?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>; font-weight:bold;">IVA Calculado:</td>
                                <td class="totals-value" style="color:<?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>;">$ <?= number_format($ivaMontoVal, 2, ',', '.') ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="totals-grand">
                            <td>TOTAL GENERAL:</td>
                            <td class="totals-value grand-price">$ <?= number_format($totalVal, 2, ',', '.') ?></td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- PIE INSTITUCIONAL Y FIRMA -->
    <table class="doc-footer-table">
        <tr>
            <td style="width: 58%;">
                <div style="font-size:7.5pt; font-weight:bold; color:#334155;">Murano Cristal y Aluminio &bull; Fábrica de Aberturas y Vidrios</div>
                <div style="font-size:7pt; color:#64748b; line-height:1.35; margin-top:1pt;">Documento generado por el Cotizador Comercial &bull; Fecha y hora: <?= date('d/m/Y H:i') ?></div>
            </td>
            <td style="width: 42%; text-align: right;">
                <div class="signature-box">
                    <div style="height: 22pt;"></div>
                    <div style="font-size:7.5pt; font-weight:bold; color:#334155;">Conformidad del Cliente</div>
                    <div style="font-size:6.5pt; color:#64748b;">Firma y Aclaración</div>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
