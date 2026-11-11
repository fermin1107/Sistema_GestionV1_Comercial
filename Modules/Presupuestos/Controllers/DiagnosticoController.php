<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Controllers;

use App\Modules\Presupuestos\Integrations\WinProject\WinProjectImageExtractor;
use App\Modules\Presupuestos\Integrations\WinProject\WinProjectParser;
use App\Modules\Presupuestos\Integrations\WinProject\WinProjectReader;

class DiagnosticoController
{
    public function handle(): void
    {
        if (!\App\Core\Auth\Auth::isAdmin()) {
            redirect('/');
        }

// Servir imágenes extraídas desde storage/procesados
if (isset($_GET['img']) && is_string($_GET['img'])) {
    $cleanImg = str_replace(['..', '\\'], ['', '/'], $_GET['img']);
    $cleanImg = ltrim($cleanImg, '/');
    $fullImgPath = realpath(storage_path('procesados/' . $cleanImg));
    $allowedBase = realpath(storage_path('procesados'));
    if ($fullImgPath && $allowedBase && str_starts_with($fullImgPath, $allowedBase) && file_exists($fullImgPath)) {
        $ext = strtolower(pathinfo($fullImgPath, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($ext === 'png' ? 'image/png' : 'image/jpeg'));
        header('Content-Length: ' . filesize($fullImgPath));
        header('Cache-Control: public, max-age=86400');
        readfile($fullImgPath);
        exit;
    }
    http_response_code(404);
    exit('Imagen no encontrada.');
}

$reader = new WinProjectReader();
$availableFiles = $reader->listAvailableFiles();

// Permite seleccionar un archivo específico vía parámetro GET si hay varios,
// o por defecto toma automáticamente el primero encontrado.
$selectedFile = null;
if (isset($_GET['file']) && is_string($_GET['file'])) {
    $requestedPath = realpath($_GET['file']);
    $storageOriginales = realpath(storage_path('originales'));
    if ($requestedPath && $storageOriginales && str_starts_with($requestedPath, $storageOriginales) && file_exists($requestedPath)) {
        $selectedFile = $requestedPath;
    }
}

$diagnostic = $reader->analyze($selectedFile);

// 1. Generar estructura JSON de diagnóstico simplificado y guardar automáticamente
$exportPath = storage_path('procesados/diagnostico_95288.json');
$jsonSaved = false;

// 2. Parser semántico MuranoV2 y guardado de presupuesto_95288.json
$parser = new WinProjectParser(0.21);
$imageExtractor = new WinProjectImageExtractor();
$presupuesto = null;
$presupuestoJsonSaved = false;
$parserError = null;
$extractionWarnings = [];
$presupuestoExportPath = storage_path('procesados/presupuesto_95288.json');

if ($diagnostic['success']) {
    $activeSheetName = $diagnostic['summary']['active_sheet'] ?? '';
    $activeSheetData = null;
    foreach ($diagnostic['sheets'] as $sheet) {
        if ($sheet['name'] === $activeSheetName) {
            $activeSheetData = $sheet;
            break;
        }
    }
    if (!$activeSheetData && !empty($diagnostic['sheets'])) {
        $activeSheetData = $diagnostic['sheets'][0];
    }

    $celdas = [];
    if ($activeSheetData) {
        foreach ($activeSheetData['cells'] as $cell) {
            $celdas[] = [
                'coordenada' => $cell['coordinate'],
                'valor_raw' => $cell['raw_value'],
                'valor_formateado' => $cell['formatted_value'],
            ];
        }
    }

    $drawings = [];
    if ($activeSheetData) {
        foreach ($activeSheetData['drawings'] as $drawing) {
            $drawings[] = [
                'coordenada' => $drawing['coordinates'] ?? 'N/D',
                'ancho' => $drawing['width'] ?? null,
                'alto' => $drawing['height'] ?? null,
            ];
        }
    }

    $exportData = [
        'metadatos_archivo' => [
            'nombre' => $diagnostic['file']['name'] ?? '',
            'ruta' => $diagnostic['file']['path'] ?? '',
            'tamano_bytes' => $diagnostic['file']['size'] ?? 0,
            'tamano_formateado' => $diagnostic['file']['size_formatted'] ?? '',
            'tipo' => $diagnostic['file']['type'] ?? '',
            'fecha_modificacion' => $diagnostic['file']['modified_at'] ?? '',
        ],
        'hoja_activa' => $activeSheetName,
        'celdas' => $celdas,
        'drawings' => $drawings,
    ];

    $jsonOutput = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    // Guardado automático en storage/procesados/diagnostico_95288.json
    if (!is_dir(dirname($exportPath))) {
        @mkdir(dirname($exportPath), 0777, true);
    }
    $jsonSaved = (file_put_contents($exportPath, $jsonOutput) !== false);

    // Parser semántico MuranoV2 y extracción de imágenes
    try {
        $presupuesto = $parser->parse($diagnostic);

        // Extracción física de drawings/imágenes
        if (!empty($diagnostic['file']['path'])) {
            try {
                $extResult = $imageExtractor->extractFromSpreadsheet($diagnostic['file']['path'], $presupuesto);
                if (!empty($extResult['warnings'])) {
                    $extractionWarnings = $extResult['warnings'];
                }
            } catch (\Throwable $imgEx) {
                $extractionWarnings[] = "Advertencia en extracción de imágenes: " . $imgEx->getMessage();
            }
        }

        $presupuestoJson = json_encode($presupuesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Guardado automático en storage/procesados/presupuesto_95288.json
        if (!is_dir(dirname($presupuestoExportPath))) {
            @mkdir(dirname($presupuestoExportPath), 0777, true);
        }
        $presupuestoJsonSaved = (file_put_contents($presupuestoExportPath, $presupuestoJson) !== false);

        // Descarga directa cuando se hace clic en "Exportar Presupuesto MuranoV2 (JSON)"
        if (isset($_GET['export']) && $_GET['export'] === 'presupuesto_json') {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="presupuesto_95288.json"');
            header('Content-Length: ' . strlen($presupuestoJson));
            echo $presupuestoJson;
            exit;
        }
    } catch (\Throwable $e) {
        $parserError = $e->getMessage();
    }

    // Descarga directa cuando se hace clic en "Exportar diagnóstico JSON"
    if (isset($_GET['export']) && $_GET['export'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="diagnostico_95288.json"');
        header('Content-Length: ' . strlen($jsonOutput));
        echo $jsonOutput;
        exit;
    }
}

/**
 * Renderiza visualmente la procedencia de un dato.
 */
$renderProvBadge = function(string $type, ?string $extraNote = null): string {
    $classes = [
        'leido' => ['label' => 'Leído', 'cls' => 'badge-prov-leido', 'title' => 'Dato leído tal cual de la celda de Excel'],
        'normalizado' => ['label' => 'Normalizado', 'cls' => 'badge-prov-normalizado', 'title' => 'Dato corregido o transformado a unidad estándar'],
        'inferido' => ['label' => 'Inferido', 'cls' => 'badge-prov-inferido', 'title' => 'Deducido semánticamente mediante regex o contexto'],
        'calculado' => ['label' => 'Calculado', 'cls' => 'badge-prov-calculado', 'title' => 'Computado matemáticamente en MuranoV2'],
    ];
    $info = $classes[strtolower($type)] ?? ['label' => $type, 'cls' => 'badge-prov-leido', 'title' => ''];
    $title = htmlspecialchars($info['title'] . ($extraNote ? " ($extraNote)" : ''), ENT_QUOTES);
    return sprintf('<span class="badge-prov %s" title="%s">%s</span>', htmlspecialchars($info['cls'], ENT_QUOTES), $title, htmlspecialchars($info['label'], ENT_QUOTES));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MuranoV2 - Diagnóstico WinProject Reader</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #0b0f19;
            --bg-card: #111827;
            --bg-card-subtle: #182234;
            --bg-card-hover: #1f2d45;
            --border-color: #27354f;
            --border-light: #374768;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --text-dim: #64748b;
            --accent-blue: #38bdf8;
            --accent-indigo: #818cf8;
            --accent-green: #34d399;
            --accent-amber: #fbbf24;
            --accent-purple: #c084fc;
            --accent-rose: #fb7185;
            --badge-bg: #1e293b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            line-height: 1.5;
            padding: 24px;
        }

        .container {
            max-width: 1440px;
            margin: 0 auto;
        }

        /* HEADER */
        .app-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #0284c7, #6366f1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 20px;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.35);
        }

        .brand-title {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
        }

        .brand-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .badge-prototype {
            background: rgba(56, 189, 248, 0.15);
            color: var(--accent-blue);
            border: 1px solid rgba(56, 189, 248, 0.3);
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        /* FILE PICKER / BANNER */
        .file-selector-bar {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 14px 20px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .file-selector-label {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .file-select {
            background: var(--bg-card-subtle);
            border: 1px solid var(--border-light);
            color: var(--text-main);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
            cursor: pointer;
        }

        /* CARDS & METRICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 18px 20px;
            position: relative;
            overflow: hidden;
            transition: border-color 0.2s;
        }

        .stat-card:hover {
            border-color: var(--border-light);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--card-accent, var(--accent-blue));
        }

        .stat-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
            color: var(--text-dim);
            margin-bottom: 6px;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            font-family: 'JetBrains Mono', monospace;
            word-break: break-all;
        }

        .stat-desc {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* ALERT / ERROR PANEL */
        .alert-card {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.35);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .alert-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--accent-rose);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .alert-body {
            color: #fecdd3;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .trace-box {
            background: #050810;
            border: 1px solid #3b161f;
            border-radius: 8px;
            padding: 14px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: #fda4af;
            overflow-x: auto;
            max-height: 280px;
        }

        /* SHEET TABS */
        .sheet-nav {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            overflow-x: auto;
            padding-bottom: 4px;
        }

        .sheet-tab {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            text-decoration: none;
        }

        .sheet-tab:hover {
            color: var(--text-main);
            border-color: var(--border-light);
            background: var(--bg-card-hover);
        }

        .sheet-tab.active {
            background: linear-gradient(135deg, rgba(2, 132, 199, 0.25), rgba(99, 102, 241, 0.25));
            border-color: var(--accent-blue);
            color: #ffffff;
        }

        .badge-active-sheet {
            background: rgba(52, 211, 153, 0.2);
            color: var(--accent-green);
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        /* SHEET VIEW */
        .sheet-view {
            display: none;
        }

        .sheet-view.active {
            display: block;
        }

        /* SECTIONS / PANELS */
        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            margin-bottom: 24px;
            overflow: hidden;
        }

        .panel-header {
            padding: 18px 22px;
            background: var(--bg-card-subtle);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .panel-title {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .panel-body {
            padding: 22px;
        }

        /* BADGES */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            font-family: 'JetBrains Mono', monospace;
        }

        .badge-blue { background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); }
        .badge-green { background: rgba(52, 211, 153, 0.15); color: var(--accent-green); border: 1px solid rgba(52, 211, 153, 0.3); }
        .badge-amber { background: rgba(251, 191, 36, 0.15); color: var(--accent-amber); border: 1px solid rgba(251, 191, 36, 0.3); }
        .badge-purple { background: rgba(192, 132, 252, 0.15); color: var(--accent-purple); border: 1px solid rgba(192, 132, 252, 0.3); }
        .badge-neutral { background: var(--badge-bg); color: var(--text-muted); border: 1px solid var(--border-color); }

        /* TABLES */
        .table-responsive {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }

        th {
            background: #141c2e;
            color: var(--text-muted);
            font-weight: 700;
            padding: 12px 16px;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.6px;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .val-calc {
            color: var(--accent-green);
            font-weight: 600;
        }

        .val-raw {
            color: #e2e8f0;
        }

        .val-formula {
            color: var(--accent-amber);
            font-weight: 600;
        }

        /* SEARCH / FILTER */
        .filter-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 240px;
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            color: #ffffff;
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
        }

        .search-input:focus {
            border-color: var(--accent-blue);
        }

        .counter-pill {
            font-size: 12px;
            color: var(--text-dim);
            font-weight: 600;
        }

        /* COLLAPSIBLE DETAILS */
        details.dimension-details {
            background: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 12px;
        }

        details.dimension-details summary {
            cursor: pointer;
            font-weight: 700;
            color: var(--text-main);
            font-size: 13px;
            user-select: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        details.dimension-details[open] summary {
            margin-bottom: 14px;
            color: var(--accent-blue);
        }

        .dim-chips-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            max-height: 220px;
            overflow-y: auto;
            padding: 8px;
            background: var(--bg-body);
            border-radius: 6px;
        }

        .dim-chip {
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-family: 'JetBrains Mono', monospace;
            color: var(--text-muted);
        }

        .dim-chip strong {
            color: var(--accent-blue);
        }

        /* BOTONES DE ACCIÓN */
        .btn-export {
            background: linear-gradient(135deg, #0284c7, #6366f1);
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
        }

        .btn-export:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.45);
            color: #ffffff;
        }

        .btn-export-murano {
            background: linear-gradient(135deg, #10b981, #0284c7);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }

        .btn-export-murano:hover {
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.45);
            color: #ffffff;
        }

        .export-status-badge {
            font-size: 12px;
            color: var(--accent-green);
            background: rgba(52, 211, 153, 0.1);
            border: 1px solid rgba(52, 211, 153, 0.25);
            padding: 4px 10px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* BADGES DE PROCEDENCIA (LEÍDO / NORMALIZADO / INFERIDO / CALCULADO) */
        .badge-prov {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'JetBrains Mono', monospace;
            vertical-align: middle;
            user-select: none;
        }

        .badge-prov-leido {
            background: #1e293b;
            color: #94a3b8;
            border: 1px solid #334155;
        }

        .badge-prov-normalizado {
            background: rgba(251, 191, 36, 0.18);
            color: #fde047;
            border: 1px solid rgba(251, 191, 36, 0.4);
        }

        .badge-prov-inferido {
            background: rgba(129, 140, 248, 0.18);
            color: #a5b4fc;
            border: 1px solid rgba(129, 140, 248, 0.4);
        }

        .badge-prov-calculado {
            background: rgba(52, 211, 153, 0.18);
            color: #6ee7b7;
            border: 1px solid rgba(52, 211, 153, 0.4);
        }

        /* LEYENDA DE PROCEDENCIA */
        .legend-card {
            background: var(--bg-card-subtle);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 12px 18px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .legend-title {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .legend-items {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 12px;
            color: var(--text-muted);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* CARDS Y TABLAS DE MURANO V2 */
        .murano-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .murano-info-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 18px 20px;
        }

        .murano-info-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-main);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .murano-field-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            font-size: 13px;
        }

        .murano-field-label {
            color: var(--text-dim);
            font-weight: 600;
            min-width: 90px;
        }

        .murano-field-value {
            color: var(--text-main);
            text-align: right;
            font-weight: 500;
            word-break: break-word;
        }

        .tipologia-item-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            margin-bottom: 16px;
            overflow: hidden;
            transition: border-color 0.2s;
        }

        .tipologia-item-card:hover {
            border-color: var(--border-light);
        }

        .tipologia-item-header {
            padding: 14px 20px;
            background: var(--bg-card-subtle);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .tipologia-item-body {
            padding: 18px 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }

        .spec-box {
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px 16px;
        }

        .spec-box-normalized {
            background: rgba(251, 191, 36, 0.06);
            border: 1px solid rgba(251, 191, 36, 0.3);
        }

        .spec-title {
            font-size: 11px;
            color: var(--text-dim);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 6px;
        }

        .chip-accessory {
            background: var(--badge-bg);
            border: 1px solid var(--border-color);
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            color: var(--text-muted);
        }

        /* EMPTY STATE */
        .empty-placeholder {
            text-align: center;
            padding: 36px 20px;
            color: var(--text-dim);
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- HEADER -->
    <header class="app-header">
        <div class="header-brand">
            <div class="brand-logo">M</div>
            <div>
                <h1 class="brand-title">MuranoV2 &mdash; Diagnóstico WinProject</h1>
                <div class="brand-subtitle">PHP 8.2 &bull; PhpSpreadsheet 5.10 &bull; Análisis de estructura interna</div>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <?php if ($diagnostic['success']): ?>
                <a href="<?= url('/' . 'presupuestos/' . (urlencode($presupuesto ? $presupuesto->numero : '95288'))) ?>" class="btn-export" style="background: linear-gradient(135deg, #0284c7, #38bdf8); color: #041226; font-weight: 800; box-shadow: 0 4px 14px rgba(56, 189, 248, 0.4);" title="Abrir Editor interactivo de Presupuesto">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Abrir en Editor
                </a>
                <a href="?export=presupuesto_json<?= $selectedFile ? '&file=' . urlencode($selectedFile) : '' ?>" class="btn-export btn-export-murano" title="Descargar y exportar archivo JSON oficial del modelo MuranoV2">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Exportar Presupuesto MuranoV2 (JSON)
                </a>
                <a href="?export=json<?= $selectedFile ? '&file=' . urlencode($selectedFile) : '' ?>" class="btn-export" title="Descargar y exportar archivo JSON de diagnóstico">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Exportar diagnóstico JSON
                </a>
            <?php endif; ?>
            <div class="badge-prototype">
                Prototipo de Diagnóstico #1
            </div>
        </div>
    </header>

    <!-- SELECTOR DE ARCHIVO EN storage/originales Y ESTADO DE GUARDADO -->
    <div class="file-selector-bar">
        <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
            <div class="file-selector-label">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                </svg>
                Directorio: <code>storage/originales/</code>
            </div>
            <?php if (!empty($presupuestoJsonSaved)): ?>
                <div class="export-status-badge" style="background:rgba(56, 189, 248, 0.1); border-color:rgba(56, 189, 248, 0.3); color:var(--accent-blue);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Modelo MuranoV2: <code>storage/procesados/presupuesto_95288.json</code>
                </div>
            <?php endif; ?>
            <?php if (!empty($jsonSaved)): ?>
                <div class="export-status-badge">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Diagnóstico: <code>storage/procesados/diagnostico_95288.json</code>
                </div>
            <?php endif; ?>
        </div>
        <form method="GET" action="<?= url('/presupuestos/diagnostico') ?>" style="display:flex; align-items:center; gap:10px;">
            <?php if (!empty($availableFiles)): ?>
                <select name="file" class="file-select" onchange="this.form.submit()">
                    <?php foreach ($availableFiles as $f): ?>
                        <option value="<?= htmlspecialchars($f, ENT_QUOTES) ?>" <?= ($selectedFile === $f || ($selectedFile === null && $diagnostic['success'] && $diagnostic['file']['path'] === $f)) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(basename($f), ENT_QUOTES) ?> (<?= htmlspecialchars(round(filesize($f) / 1024, 1) . ' KB', ENT_QUOTES) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <span style="color:var(--text-dim); font-size:13px;">No hay archivos .xls o .xlsx cargados</span>
            <?php endif; ?>
        </form>
    </div>

    <!-- ERROR HANDLING -->
    <?php if (!$diagnostic['success']): ?>
        <div class="alert-card">
            <div class="alert-title">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                Error de Diagnóstico: <?= htmlspecialchars($diagnostic['error_type'] ?? 'ERROR', ENT_QUOTES) ?>
            </div>
            <div class="alert-body">
                <?= htmlspecialchars($diagnostic['message'] ?? 'Ocurrió un error inesperado al intentar analizar el archivo.', ENT_QUOTES) ?>
            </div>

            <?php if (!empty($diagnostic['storage_dir'])): ?>
                <div style="font-size:13px; color:var(--text-muted); margin-bottom:12px;">
                    Ruta de búsqueda: <code><?= htmlspecialchars($diagnostic['storage_dir'], ENT_QUOTES) ?></code>
                </div>
            <?php endif; ?>

            <?php if (!empty($diagnostic['trace'])): ?>
                <details style="margin-top:12px;">
                    <summary style="cursor:pointer; color:var(--accent-rose); font-size:12px; font-weight:700;">Ver detalle técnico del error (Stack Trace)</summary>
                    <pre class="trace-box" style="margin-top:8px;"><?= htmlspecialchars($diagnostic['trace'], ENT_QUOTES) ?></pre>
                </details>
            <?php endif; ?>
        </div>
    <?php else: ?>

        <!-- RESUMEN GENERAL (METRICS CARDS) -->
        <div class="stats-grid">
            <div class="stat-card" style="--card-accent: var(--accent-blue)">
                <div class="stat-title">Archivo Analizado</div>
                <div class="stat-value" style="font-size:16px;"><?= htmlspecialchars($diagnostic['file']['name'], ENT_QUOTES) ?></div>
                <div class="stat-desc"><?= htmlspecialchars($diagnostic['file']['size_formatted'], ENT_QUOTES) ?> &bull; <?= htmlspecialchars($diagnostic['file']['modified_at'] ?? '', ENT_QUOTES) ?></div>
            </div>

            <div class="stat-card" style="--card-accent: var(--accent-indigo)">
                <div class="stat-title">Tipo Detectado</div>
                <div class="stat-value"><?= htmlspecialchars($diagnostic['file']['type'], ENT_QUOTES) ?></div>
                <div class="stat-desc">PhpSpreadsheet IOFactory</div>
            </div>

            <div class="stat-card" style="--card-accent: var(--accent-purple)">
                <div class="stat-title">Hojas en Archivo</div>
                <div class="stat-value"><?= (int)$diagnostic['summary']['total_sheets'] ?></div>
                <div class="stat-desc">Activa: <strong><?= htmlspecialchars($diagnostic['summary']['active_sheet'], ENT_QUOTES) ?></strong></div>
            </div>

            <div class="stat-card" style="--card-accent: var(--accent-amber)">
                <div class="stat-title">Imágenes / Drawings</div>
                <div class="stat-value"><?= (int)$diagnostic['summary']['total_drawings'] ?></div>
                <div class="stat-desc">Extraídas en storage/procesados/</div>
            </div>

        <!-- SECCIÓN SEPARADA: INTERPRETACIÓN MURANO V2 -->
        <?php if ($presupuesto): ?>
            <div class="panel" style="border: 2px solid var(--accent-blue); box-shadow: 0 8px 30px rgba(56, 189, 248, 0.12); margin-bottom: 36px;">
                <div class="panel-header" style="background: linear-gradient(135deg, rgba(2, 132, 199, 0.25), rgba(99, 102, 241, 0.25)); border-bottom: 1px solid var(--accent-blue);">
                    <div>
                        <div class="panel-title" style="font-size: 18px;">
                            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Interpretación Murano V2 &mdash; Presupuesto #<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?>
                        </div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                            Modelo de Dominio Desacoplado de Excel &bull; Detección Semántica y Normalización
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <a href="<?= url('/' . 'presupuestos/' . (urlencode($presupuesto ? $presupuesto->numero : '95288'))) ?>" class="btn-export" style="background: linear-gradient(135deg, #0284c7, #38bdf8); color: #041226; font-weight: 800; padding:6px 14px; font-size:12px;" title="Abrir Editor interactivo de Presupuesto">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Abrir en Editor
                        </a>
                        <a href="?export=presupuesto_json<?= $selectedFile ? '&file=' . urlencode($selectedFile) : '' ?>" class="btn-export btn-export-murano" style="padding:6px 12px; font-size:12px;">
                            Descargar JSON Modelo MuranoV2
                        </a>
                        <span class="badge badge-blue">Modelo MuranoV2</span>
                    </div>
                </div>
                <div class="panel-body">

                    <!-- ADVERTENCIAS DE EXTRACCIÓN DE IMÁGENES -->
                    <?php if (!empty($extractionWarnings)): ?>
                        <div style="background: rgba(251, 191, 36, 0.1); border: 1px solid rgba(251, 191, 36, 0.35); border-radius: 10px; padding: 14px 18px; margin-bottom: 20px;">
                            <div style="font-weight: 700; color: var(--accent-amber); display: flex; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 6px;">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                Advertencias en extracción de imágenes
                            </div>
                            <ul style="margin: 0; padding-left: 20px; font-size: 12px; color: #fef08a;">
                                <?php foreach ($extractionWarnings as $warn): ?>
                                    <li><?= htmlspecialchars($warn, ENT_QUOTES) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- LEYENDA DE PROCEDENCIA -->
                    <div class="legend-card">
                        <div class="legend-title">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            Leyenda de Procedencia de Campos:
                        </div>
                        <div class="legend-items">
                            <div class="legend-item">
                                <?= $renderProvBadge('leido') ?>
                                <span>Directo de la celda de Excel</span>
                            </div>
                            <div class="legend-item">
                                <?= $renderProvBadge('normalizado') ?>
                                <span>Corregido a unidad/formato estándar</span>
                            </div>
                            <div class="legend-item">
                                <?= $renderProvBadge('inferido') ?>
                                <span>Deducido semánticamente</span>
                            </div>
                            <div class="legend-item">
                                <?= $renderProvBadge('calculado') ?>
                                <span>Computado matemáticamente</span>
                            </div>
                        </div>
                    </div>

                    <!-- GRID CABECERA / TOTALES / CLIENTE / EMISOR -->
                    <div class="murano-card-grid">

                        <!-- Card 1: Presupuesto & Fechas -->
                        <div class="murano-info-card">
                            <div class="murano-info-title">
                                <span>Presupuesto y Fechas</span>
                                <?= $renderProvBadge($presupuesto->provenance['numero'] ?? 'inferido') ?>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">N° Presupuesto:</span>
                                <span class="murano-field-value mono" style="font-size:16px; font-weight:700; color:var(--accent-blue);">
                                    <?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Fecha Normalizada:</span>
                                <span class="murano-field-value mono">
                                    <?= htmlspecialchars($presupuesto->fechaNormalizada ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('normalizado', 'Formato ISO Y-m-d') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Fecha Serial Excel:</span>
                                <span class="murano-field-value mono" style="color:var(--text-dim);">
                                    <?= htmlspecialchars($presupuesto->fechaOriginal ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Card 2: Cliente y Obra -->
                        <div class="murano-info-card">
                            <div class="murano-info-title">
                                <span>Cliente y Obra</span>
                                <?= $renderProvBadge('inferido') ?>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Cliente:</span>
                                <span class="murano-field-value" style="font-weight:700; color:#ffffff;">
                                    <?= htmlspecialchars($presupuesto->cliente['nombre'] ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('inferido', 'Extraído sin prefijo Sr:') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Texto Original:</span>
                                <span class="murano-field-value mono" style="color:var(--text-dim); font-size:12px;">
                                    <?= htmlspecialchars($presupuesto->cliente['raw'] ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Obra:</span>
                                <span class="murano-field-value">
                                    <?= htmlspecialchars($presupuesto->obra['direccion_completa'] ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('inferido') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Card 3: Datos del Emisor -->
                        <div class="murano-info-card">
                            <div class="murano-info-title">
                                <span>Datos del Emisor</span>
                                <?= $renderProvBadge('leido') ?>
                            </div>
                            <?php if (!empty($presupuesto->emisor['logo_drawing']['archivo'])): ?>
                                <div style="margin-bottom:14px; padding:10px; background:#ffffff; border-radius:8px; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 8px rgba(0,0,0,0.25);">
                                    <img src="?img=<?= urlencode($presupuesto->emisor['logo_drawing']['archivo']) ?>"
                                         alt="Logo Emisor"
                                         style="max-height:55px; max-width:100%; object-fit:contain; display:block;" />
                                </div>
                            <?php endif; ?>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Empresa:</span>
                                <span class="murano-field-value" style="font-weight:700;">
                                    <?= htmlspecialchars($presupuesto->emisor['razon_social'] ?? '-', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Contacto:</span>
                                <span class="murano-field-value">
                                    <?= htmlspecialchars(($presupuesto->emisor['telefono'] ?? '') . ' / ' . ($presupuesto->emisor['email'] ?? ''), ENT_QUOTES) ?>
                                    <?= $renderProvBadge('inferido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Dirección:</span>
                                <span class="murano-field-value" style="font-size:12px;">
                                    <?= htmlspecialchars(($presupuesto->emisor['direccion'] ?? '') . ' - ' . ($presupuesto->emisor['localidad'] ?? ''), ENT_QUOTES) ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Logo Drawing:</span>
                                <span class="murano-field-value mono" style="font-size:12px;">
                                    <?= htmlspecialchars(($presupuesto->emisor['logo_drawing']['coordenada'] ?? 'N/D') . ' (' . ($presupuesto->emisor['logo_drawing']['ancho'] ?? '') . 'x' . ($presupuesto->emisor['logo_drawing']['alto'] ?? '') . 'px)', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('inferido', 'Logo en cabecera fila <= 5') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Card 4: Totales Económicos -->
                        <div class="murano-info-card" style="border-color: rgba(52, 211, 153, 0.4);">
                            <div class="murano-info-title" style="color:var(--accent-green);">
                                <span>Totales Económicos</span>
                                <?= $renderProvBadge('calculado') ?>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Subtotal:</span>
                                <span class="murano-field-value mono" style="font-size:15px; font-weight:700;">
                                    <?= htmlspecialchars($presupuesto->totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)($presupuesto->totales['subtotal'] ?? 0), 2, ',', '.') ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Condición IVA:</span>
                                <span class="murano-field-value mono">
                                    <?= htmlspecialchars($presupuesto->totales['iva_condicion'] ?? '+ IVA', ENT_QUOTES) ?>
                                    <?= $renderProvBadge('leido') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">Alícuota Aplicada:</span>
                                <span class="murano-field-value mono">
                                    <?= ((float)($presupuesto->totales['alicuota_iva'] ?? 0.21) * 100) ?>% (configurado)
                                    <?= $renderProvBadge('inferido', 'No asumido en celda') ?>
                                </span>
                            </div>
                            <div class="murano-field-row">
                                <span class="murano-field-label">IVA Calculado:</span>
                                <span class="murano-field-value mono" style="color:var(--accent-amber);">
                                    <?= htmlspecialchars($presupuesto->totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)($presupuesto->totales['iva_calculado'] ?? 0), 2, ',', '.') ?>
                                    <?= $renderProvBadge('calculado') ?>
                                </span>
                            </div>
                            <div class="murano-field-row" style="padding-top:10px; border-top:1px solid var(--border-color);">
                                <span class="murano-field-label" style="font-weight:700; color:#ffffff;">TOTAL ESTIMADO:</span>
                                <span class="murano-field-value mono" style="font-size:18px; font-weight:800; color:var(--accent-green);">
                                    <?= htmlspecialchars($presupuesto->totales['simbolo'] ?? '$', ENT_QUOTES) ?> <?= number_format((float)($presupuesto->totales['total_calculado'] ?? 0), 2, ',', '.') ?>
                                    <?= $renderProvBadge('calculado') ?>
                                </span>
                            </div>
                        </div>

                    </div>

                    <!-- CONDICIONES COMERCIALES CARD -->
                    <?php if ($presupuesto->condiciones): ?>
                        <div class="panel" style="background:var(--bg-body); margin-bottom:24px; border-color:var(--border-color);">
                            <div class="panel-header" style="background:rgba(255, 255, 255, 0.02);">
                                <div class="panel-title" style="font-size:14px;">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    Condiciones Comerciales y Plazos
                                </div>
                                <span class="badge badge-amber"><?= $renderProvBadge('inferido') ?></span>
                            </div>
                            <div class="panel-body" style="padding:16px 20px;">
                                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-bottom:14px;">
                                    <div style="background:var(--bg-card); padding:10px 14px; border-radius:6px; border:1px solid var(--border-color);">
                                        <div style="font-size:11px; color:var(--text-dim); font-weight:700; text-transform:uppercase;">Anticipo</div>
                                        <div style="font-size:14px; font-weight:700; color:var(--accent-blue); margin-top:4px;">
                                            <?= htmlspecialchars($presupuesto->condiciones->anticipo ?? '-', ENT_QUOTES) ?>
                                            <?= $renderProvBadge('inferido') ?>
                                        </div>
                                    </div>
                                    <div style="background:var(--bg-card); padding:10px 14px; border-radius:6px; border:1px solid var(--border-color);">
                                        <div style="font-size:11px; color:var(--text-dim); font-weight:700; text-transform:uppercase;">Saldo</div>
                                        <div style="font-size:14px; font-weight:700; color:#ffffff; margin-top:4px;">
                                            <?= htmlspecialchars($presupuesto->condiciones->saldo ?? '-', ENT_QUOTES) ?>
                                            <?= $renderProvBadge('inferido') ?>
                                        </div>
                                    </div>
                                    <div style="background:var(--bg-card); padding:10px 14px; border-radius:6px; border:1px solid var(--border-color);">
                                        <div style="font-size:11px; color:var(--text-dim); font-weight:700; text-transform:uppercase;">Plazo de Entrega</div>
                                        <div style="font-size:14px; font-weight:700; color:#ffffff; margin-top:4px;">
                                            <?= htmlspecialchars($presupuesto->condiciones->plazoEntrega ?? '-', ENT_QUOTES) ?>
                                            <?= $renderProvBadge('inferido') ?>
                                        </div>
                                    </div>
                                    <div style="background:var(--bg-card); padding:10px 14px; border-radius:6px; border:1px solid var(--border-color);">
                                        <div style="font-size:11px; color:var(--text-dim); font-weight:700; text-transform:uppercase;">Actualización / Ajuste</div>
                                        <div style="font-size:14px; font-weight:700; color:var(--accent-amber); margin-top:4px;">
                                            Índice C.A.C.
                                            <?= $renderProvBadge('inferido') ?>
                                        </div>
                                    </div>
                                </div>
                                <details style="font-size:12px;">
                                    <summary style="cursor:pointer; color:var(--text-dim); font-weight:600;">Ver texto original de condiciones <?= $renderProvBadge('leido') ?></summary>
                                    <pre style="background:var(--bg-card); padding:10px; border-radius:6px; margin-top:8px; font-family:'JetBrains Mono',monospace; color:var(--text-muted); white-space:pre-wrap; font-size:11px;"><?= htmlspecialchars($presupuesto->condiciones->textoOriginal, ENT_QUOTES) ?></pre>
                                </details>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- LISTA DE TIPOLOGÍAS INTERPRETADAS -->
                    <div style="margin-top:24px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
                            <h3 style="font-size:16px; font-weight:700; color:#ffffff; display:flex; align-items:center; gap:8px;">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                                Catálogo de Tipologías e Ítems (<?= count($presupuesto->tipologias) ?> detectados)
                            </h3>
                            <span style="font-size:12px; color:var(--text-dim);">Cada posición muestra medidas originales y normalizadas</span>
                        </div>

                        <?php foreach ($presupuesto->tipologias as $idx => $t): ?>
                            <div class="tipologia-item-card">
                                <div class="tipologia-item-header">
                                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                        <?php if ($t->codigo): ?>
                                            <span class="badge badge-blue" style="font-size:14px; padding:4px 12px;">Tipología <?= htmlspecialchars($t->codigo, ENT_QUOTES) ?></span>
                                            <?= $renderProvBadge('leido') ?>
                                        <?php else: ?>
                                            <span class="badge badge-purple" style="font-size:13px; padding:4px 12px;">Ítem Adicional</span>
                                            <?= $renderProvBadge('inferido') ?>
                                        <?php endif; ?>
                                        <span class="badge badge-green" style="font-size:13px;">Cantidad: <?= (int)$t->cantidad ?></span>
                                        <?= $renderProvBadge('inferido') ?>
                                        <strong style="color:#ffffff; font-size:14px;"><?= htmlspecialchars($t->tipoAbertura ?? 'Abertura', ENT_QUOTES) ?></strong>
                                        <?= $renderProvBadge('inferido') ?>
                                        <?php if ($t->cantidadHojas): ?>
                                            <span class="badge badge-neutral"><?= (int)$t->cantidadHojas ?> Hojas</span>
                                            <?= $renderProvBadge('inferido') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <?php if ($t->drawing): ?>
                                            <span class="badge badge-amber" title="Plano gráfico asociado por proximidad vertical">
                                                Plano <?= htmlspecialchars($t->drawing['coordenada'], ENT_QUOTES) ?> (<?= (int)$t->drawing['ancho'] ?>×<?= (int)$t->drawing['alto'] ?>px)
                                            </span>
                                            <?= $renderProvBadge('inferido', 'Drawing asignado por proximidad') ?>
                                            <?php if (!empty($t->drawing['archivo'])): ?>
                                                <span class="badge badge-green" style="font-size:11px;" title="Archivo PNG extraído">
                                                    <?= htmlspecialchars(basename($t->drawing['archivo']), ENT_QUOTES) ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color:var(--text-dim); font-size:12px;">(Sin plano gráfico)</span>
                                            <?= $renderProvBadge('inferido') ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="tipologia-item-body">
                                    <!-- Plano Gráfico / Drawing Extraído -->
                                    <?php if (!empty($t->drawing['archivo'])): ?>
                                        <div class="spec-box" style="background:#ffffff; border:1px solid #cbd5e1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:12px; min-height:170px; border-radius:8px;">
                                            <div style="align-self:stretch; display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                                <span class="badge badge-prov-leido" style="font-size:10px; background:#f1f5f9; color:#475569; border-color:#cbd5e1;"><?= htmlspecialchars($t->drawing['coordenada'], ENT_QUOTES) ?></span>
                                                <span style="font-size:10px; color:#64748b; font-family:'JetBrains Mono',monospace;"><?= (int)$t->drawing['ancho'] ?>×<?= (int)$t->drawing['alto'] ?> px</span>
                                            </div>
                                            <img src="?img=<?= urlencode($t->drawing['archivo']) ?>" 
                                                 alt="Plano Tipología <?= htmlspecialchars($t->codigo ?? 'Item', ENT_QUOTES) ?>" 
                                                 style="max-width:100%; max-height:150px; object-fit:contain; display:block;" />
                                            <div style="margin-top:8px; font-size:11px; color:#475569; font-family:'JetBrains Mono',monospace; font-weight:600;">
                                                <?= htmlspecialchars(basename($t->drawing['archivo']), ENT_QUOTES) ?>
                                            </div>
                                        </div>
                                    <?php elseif ($t->drawing): ?>
                                        <div class="spec-box" style="display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:170px; border:1px dashed rgba(251, 191, 36, 0.4); text-align:center; padding:12px;">
                                            <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:var(--accent-amber);"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            <div style="font-size:12px; font-weight:600; color:var(--accent-amber); margin-top:6px;">No se pudo extraer la imagen</div>
                                            <div style="font-size:11px; color:var(--text-dim); margin-top:2px;">Drawing detectado en <?= htmlspecialchars($t->drawing['coordenada'], ENT_QUOTES) ?></div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Descripción original -->
                                    <div class="spec-box">
                                        <div class="spec-title">
                                            <span>Descripción en Excel</span>
                                            <?= $renderProvBadge('leido') ?>
                                        </div>
                                        <div style="font-size:13px; color:var(--text-main); font-weight:600;">
                                            <?= htmlspecialchars($t->descripcionOriginal, ENT_QUOTES) ?>
                                        </div>
                                    </div>

                                    <!-- Medidas (Originales vs Normalizadas) -->
                                    <div class="spec-box <?= $t->medidasNormalizadas ? 'spec-box-normalized' : '' ?>">
                                        <div class="spec-title">
                                            <span>Dimensiones (Ancho × Alto)</span>
                                            <?= $renderProvBadge($t->medidasNormalizadas ? 'normalizado' : 'leido') ?>
                                        </div>
                                        <?php if ($t->anchoNormalizado !== null && $t->altoNormalizado !== null): ?>
                                            <div class="mono" style="font-size:16px; font-weight:800; color:<?= $t->medidasNormalizadas ? 'var(--accent-amber)' : 'var(--accent-blue)' ?>;">
                                                <?= sprintf('%.2f × %.2f m', $t->anchoNormalizado, $t->altoNormalizado) ?>
                                            </div>
                                            <?php if ($t->medidasNormalizadas): ?>
                                                <div style="font-size:11px; color:#fde047; margin-top:4px;">
                                                    <strong>Normalizado:</strong> celda decía <code><?= htmlspecialchars($t->anchoOriginal . ' x ' . $t->altoOriginal, ENT_QUOTES) ?></code> (corregido de mm a m)
                                                </div>
                                            <?php else: ?>
                                                <div style="font-size:11px; color:var(--text-dim); margin-top:4px;">
                                                    Leído en celda: <code><?= htmlspecialchars($t->anchoOriginal . ' x ' . $t->altoOriginal, ENT_QUOTES) ?></code>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div style="font-size:13px; color:var(--text-dim);">-</div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Perfilería / Color / Vidrio -->
                                    <div class="spec-box">
                                        <div class="spec-title">
                                            <span>Materiales y Acabados</span>
                                            <?= $renderProvBadge('inferido') ?>
                                        </div>
                                        <div style="font-size:12px; display:flex; flex-direction:column; gap:4px;">
                                            <div>Línea: <strong style="color:#ffffff;"><?= htmlspecialchars($t->linea ?? '-', ENT_QUOTES) ?></strong></div>
                                            <div>Color: <strong style="color:#ffffff;"><?= htmlspecialchars($t->color ?? '-', ENT_QUOTES) ?></strong></div>
                                            <div>Vidrio: <strong style="color:var(--accent-blue);"><?= htmlspecialchars($t->vidrio ?? '-', ENT_QUOTES) ?></strong></div>
                                        </div>
                                    </div>

                                    <!-- Accesorios -->
                                    <div class="spec-box">
                                        <div class="spec-title">
                                            <span>Accesorios y Componentes</span>
                                            <?= $renderProvBadge('leido') ?>
                                        </div>
                                        <?php if (empty($t->accesorios)): ?>
                                            <span style="font-size:12px; color:var(--text-dim);">Sin accesorios detectados</span>
                                        <?php else: ?>
                                            <div class="chip-list">
                                                <?php foreach ($t->accesorios as $acc): ?>
                                                    <span class="chip-accessory"><?= htmlspecialchars($acc, ENT_QUOTES) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>
        <?php endif; ?>

        <!-- SEPARADOR: DIAGNÓSTICO TÉCNICO RAW EXCEL -->
        <div style="display:flex; align-items:center; justify-content:space-between; margin: 32px 0 16px; border-top:1px solid var(--border-color); padding-top:24px; flex-wrap:wrap; gap:12px;">
            <div>
                <h2 style="font-size:18px; font-weight:800; color:#ffffff; display:flex; align-items:center; gap:10px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                    Diagnóstico Técnico Raw Excel (PhpSpreadsheet)
                </h2>
                <div style="font-size:12px; color:var(--text-dim); margin-top:2px;">
                    Estructura interna nativa, celdas y colecciones leídas directamente del archivo sin interpretar
                </div>
            </div>
            <a href="?export=json<?= $selectedFile ? '&file=' . urlencode($selectedFile) : '' ?>" class="btn-export" style="font-size:12px; padding:6px 14px;">
                Exportar diagnóstico JSON
            </a>
        </div>

        <!-- PESTAÑAS DE HOJAS -->
        <div class="sheet-nav">
            <?php foreach ($diagnostic['sheets'] as $idx => $sheet): ?>
                <button type="button"
                        class="sheet-tab <?= $sheet['is_active'] ? 'active' : '' ?>"
                        onclick="switchSheet(<?= $idx ?>)"
                        id="tab-btn-<?= $idx ?>">
                    <span><?= htmlspecialchars($sheet['name'], ENT_QUOTES) ?></span>
                    <?php if ($sheet['is_active']): ?>
                        <span class="badge-active-sheet">Activa</span>
                    <?php endif; ?>
                    <span class="badge badge-neutral" style="font-size:11px;"><?= count($sheet['cells']) ?> celdas</span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- CONTENIDO POR HOJA -->
        <?php foreach ($diagnostic['sheets'] as $idx => $sheet): ?>
            <div class="sheet-view <?= $sheet['is_active'] ? 'active' : '' ?>" id="sheet-view-<?= $idx ?>">

                <!-- PANEL 1: METADATOS Y DIMENSIONES DE LA HOJA -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="3" y1="9" x2="21" y2="9"></line>
                                <line x1="9" y1="21" x2="9" y2="9"></line>
                            </svg>
                            Metadatos de Hoja: <?= htmlspecialchars($sheet['name'], ENT_QUOTES) ?>
                        </div>
                        <div>
                            <?php if ($sheet['is_active']): ?>
                                <span class="badge badge-green">Hoja Activa al Guardar</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">Hoja Secundaria</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:14px;">
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Rango Utilizado</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:var(--accent-blue);"><?= htmlspecialchars($sheet['dimension'], ENT_QUOTES) ?></div>
                            </div>
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Filas Utilizadas</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:#ffffff;"><?= (int)$sheet['total_rows_used'] ?></div>
                                <div style="font-size:11px; color:var(--text-dim);">Máxima fila: <?= (int)$sheet['highest_row'] ?></div>
                            </div>
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Columnas Utilizadas</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:#ffffff;"><?= (int)$sheet['total_columns_used'] ?></div>
                                <div style="font-size:11px; color:var(--text-dim);">Máxima col: <?= htmlspecialchars($sheet['highest_column'], ENT_QUOTES) ?></div>
                            </div>
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Celdas con Datos</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:var(--accent-green);"><?= count($sheet['cells']) ?></div>
                            </div>
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Celdas Combinadas</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:var(--accent-purple);"><?= count($sheet['merged_cells']) ?></div>
                            </div>
                            <div style="background:var(--bg-body); padding:12px 16px; border-radius:8px; border:1px solid var(--border-color);">
                                <div style="font-size:11px; color:var(--text-dim); text-transform:uppercase; font-weight:700;">Drawings / Imágenes</div>
                                <div class="mono" style="font-size:18px; font-weight:700; color:var(--accent-amber);"><?= count($sheet['drawings']) ?></div>
                            </div>
                        </div>

                        <!-- Celdas Combinadas Detalle -->
                        <div style="margin-top:16px;">
                            <div style="font-size:12px; font-weight:700; color:var(--text-muted); margin-bottom:8px; text-transform:uppercase;">
                                Celdas Combinadas Detectadas:
                            </div>
                            <?php if (empty($sheet['merged_cells'])): ?>
                                <span style="font-size:13px; color:var(--text-dim);">No se detectaron celdas combinadas en esta hoja.</span>
                            <?php else: ?>
                                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                    <?php foreach ($sheet['merged_cells'] as $m): ?>
                                        <span class="badge badge-purple"><?= htmlspecialchars($m, ENT_QUOTES) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- PANEL 2: IMÁGENES / DRAWINGS -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                            Imágenes y Dibujos Detectados (<?= count($sheet['drawings']) ?>)
                        </div>
                        <span class="badge badge-amber">Solo Detección &bull; Sin Extracción Física</span>
                    </div>
                    <div class="panel-body">
                        <?php if (empty($sheet['drawings'])): ?>
                            <div class="empty-placeholder">No se detectaron dibujos o imágenes incrustadas en esta hoja.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Coordenada de Anclaje</th>
                                            <th>Nombre del Drawing</th>
                                            <th>Ancho (px)</th>
                                            <th>Alto (px)</th>
                                            <th>Clase / Tipo</th>
                                            <th>Descripción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sheet['drawings'] as $d): ?>
                                            <tr>
                                                <td class="mono" style="color:var(--text-dim);"><?= htmlspecialchars((string)($d['index'] ?? '-'), ENT_QUOTES) ?></td>
                                                <td><span class="badge badge-amber"><?= htmlspecialchars((string)($d['coordinates'] ?? 'N/D'), ENT_QUOTES) ?></span></td>
                                                <td style="font-weight:600;"><?= htmlspecialchars((string)($d['name'] ?? '(Sin nombre)'), ENT_QUOTES) ?></td>
                                                <td class="mono"><?= htmlspecialchars((string)($d['width'] ?? 'N/D'), ENT_QUOTES) ?> px</td>
                                                <td class="mono"><?= htmlspecialchars((string)($d['height'] ?? 'N/D'), ENT_QUOTES) ?> px</td>
                                                <td><span class="badge badge-neutral"><?= htmlspecialchars((string)($d['type'] ?? 'Drawing'), ENT_QUOTES) ?></span></td>
                                                <td style="color:var(--text-dim);"><?= htmlspecialchars((string)($d['description'] ?? '-'), ENT_QUOTES) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- PANEL 3: DIMENSIONES PERSONALIZADAS (ALTURA FILAS Y ANCHO COLUMNAS) -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"></path>
                            </svg>
                            Dimensiones Personalizadas de Filas y Columnas
                        </div>
                        <div style="display:flex; gap:8px;">
                            <span class="badge badge-blue"><?= count($sheet['custom_rows']) ?> Filas con Altura Custom</span>
                            <span class="badge badge-indigo"><?= count($sheet['custom_columns']) ?> Columnas con Ancho Custom</span>
                        </div>
                    </div>
                    <div class="panel-body">
                        <!-- Filas con Altura Personalizada -->
                        <details class="dimension-details">
                            <summary>
                                <span>Filas con Altura Personalizada (<?= count($sheet['custom_rows']) ?>)</span>
                            </summary>
                            <?php if (empty($sheet['custom_rows'])): ?>
                                <p style="font-size:13px; color:var(--text-dim);">Todas las filas utilizan la altura por defecto del formato.</p>
                            <?php else: ?>
                                <div class="dim-chips-container">
                                    <?php foreach ($sheet['custom_rows'] as $cr): ?>
                                        <div class="dim-chip">
                                            Fila <strong><?= (int)$cr['row'] ?></strong>: <?= htmlspecialchars((string)$cr['height'], ENT_QUOTES) ?> pt
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </details>

                        <!-- Columnas con Ancho Personalizado -->
                        <details class="dimension-details">
                            <summary>
                                <span>Columnas con Ancho Personalizado (<?= count($sheet['custom_columns']) ?>)</span>
                            </summary>
                            <?php if (empty($sheet['custom_columns'])): ?>
                                <p style="font-size:13px; color:var(--text-dim);">Todas las columnas utilizan el ancho estándar de Excel.</p>
                            <?php else: ?>
                                <div class="dim-chips-container">
                                    <?php foreach ($sheet['custom_columns'] as $cc): ?>
                                        <div class="dim-chip">
                                            Col <strong><?= htmlspecialchars((string)$cc['column'], ENT_QUOTES) ?></strong>: <?= htmlspecialchars((string)$cc['width'], ENT_QUOTES) ?>
                                            <?= !empty($cc['auto_size']) ? ' (auto)' : '' ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </details>
                    </div>
                </div>

                <!-- PANEL 4: TODAS LAS CELDAS QUE TENGAN CONTENIDO -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Celdas con Contenido (<?= count($sheet['cells']) ?> celdas detectadas)
                        </div>
                    </div>
                    <div class="panel-body">
                        <?php if (empty($sheet['cells'])): ?>
                            <div class="empty-placeholder">Esta hoja no contiene celdas con valores o fórmulas.</div>
                        <?php else: ?>
                            <!-- FILTRO INTERACTIVO -->
                            <div class="filter-bar">
                                <input type="text"
                                       class="search-input"
                                       placeholder="Buscar por coordenada (ej: B7), texto o valor en esta hoja..."
                                       oninput="filterCells(<?= $idx ?>, this.value)"
                                       id="search-input-<?= $idx ?>">
                                <div class="counter-pill" id="counter-sheet-<?= $idx ?>">
                                    Mostrando <strong><?= count($sheet['cells']) ?></strong> de <?= count($sheet['cells']) ?> celdas
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table id="cells-table-<?= $idx ?>">
                                    <thead>
                                        <tr>
                                            <th style="width: 100px;">Coordenada</th>
                                            <th style="width: 80px;">Fila / Col</th>
                                            <th style="width: 90px;">Tipo</th>
                                            <th style="width: 90px;">¿Fórmula?</th>
                                            <th>Valor Original (Raw)</th>
                                            <th>Valor Calculado</th>
                                            <th>Valor Formateado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sheet['cells'] as $cell): ?>
                                            <tr class="cell-row" data-search="<?= htmlspecialchars(strtolower($cell['coordinate'] . ' ' . $cell['raw_value'] . ' ' . ($cell['calculated_value'] ?? '') . ' ' . ($cell['formatted_value'] ?? '')), ENT_QUOTES) ?>">
                                                <td>
                                                    <span class="badge badge-blue"><?= htmlspecialchars($cell['coordinate'], ENT_QUOTES) ?></span>
                                                </td>
                                                <td class="mono" style="color:var(--text-dim); font-size:12px;">
                                                    F<?= (int)$cell['row'] ?>:C<?= htmlspecialchars($cell['column'], ENT_QUOTES) ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-neutral"><?= htmlspecialchars($cell['data_type'], ENT_QUOTES) ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($cell['is_formula']): ?>
                                                        <span class="badge badge-amber">Fórmula</span>
                                                    <?php else: ?>
                                                        <span style="color:var(--text-dim); font-size:12px;">No</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="mono <?= $cell['is_formula'] ? 'val-formula' : 'val-raw' ?>" style="max-width:320px; word-break:break-word;">
                                                    <?= htmlspecialchars($cell['raw_value'], ENT_QUOTES) ?>
                                                </td>
                                                <td class="mono val-calc" style="max-width:320px; word-break:break-word;">
                                                    <?php if ($cell['calculation_error']): ?>
                                                        <span style="color:var(--accent-rose); font-size:11px;" title="<?= htmlspecialchars($cell['calculation_error'], ENT_QUOTES) ?>">
                                                            Error: <?= htmlspecialchars($cell['calculation_error'], ENT_QUOTES) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($cell['calculated_value'] ?? '', ENT_QUOTES) ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="mono" style="color:var(--text-muted); max-width:320px; word-break:break-word;">
                                                    <?= htmlspecialchars($cell['formatted_value'] ?? '', ENT_QUOTES) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
function switchSheet(index) {
    document.querySelectorAll('.sheet-tab').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.sheet-view').forEach(view => view.classList.remove('active'));

    const activeTab = document.getElementById('tab-btn-' + index);
    const activeView = document.getElementById('sheet-view-' + index);

    if (activeTab) activeTab.classList.add('active');
    if (activeView) activeView.classList.add('active');
}

function filterCells(sheetIndex, query) {
    const table = document.getElementById('cells-table-' + sheetIndex);
    if (!table) return;

    const term = query.trim().toLowerCase();
    const rows = table.querySelectorAll('tbody tr.cell-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const searchText = row.getAttribute('data-search') || '';
        if (term === '' || searchText.includes(term)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const counter = document.getElementById('counter-sheet-' + sheetIndex);
    if (counter) {
        counter.innerHTML = 'Mostrando <strong>' + visibleCount + '</strong> de ' + rows.length + ' celdas';
    }
}
</script>
</body>
</html>

<?php
    }
}
