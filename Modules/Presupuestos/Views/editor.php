<?php

declare(strict_types=1);

/** @var \App\Modules\Presupuestos\Domain\Presupuesto $presupuesto */
/** @var string $saveUrl */
/** @var string $restoreUrl */
/** @var string $previewUrl */
/** @var string $diagnosticUrl */

$emisor = $presupuesto->emisor;
$cliente = $presupuesto->cliente;
$obra = $presupuesto->obra;
$totales = $presupuesto->totales;
$condiciones = $presupuesto->condiciones;
$logoPath = $emisor['logo_drawing']['archivo'] ?? '95288/logo.png';

// Ciclo de vida y validación centralizada desde el Modelo Presupuesto
$isAnulado = $presupuesto->isAnulado();
$isConfirmado = $presupuesto->isConfirmado() && !$isAnulado;
$isCerrado = $presupuesto->isConfirmado() || $isAnulado;
$resumenValidacion = $presupuesto->evaluarValidacion();
$estadosPorTipologia = $resumenValidacion['items'];
$mensajeGlobal = $resumenValidacion['mensaje_global'];
$estadoGlobalClase = $resumenValidacion['estado_global_clase'];
$evaluarEstadoItem = fn(\App\Modules\Presupuestos\Domain\Tipologia $t) => $t->evaluarEstado();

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

$formatMoney = static function (float|int|string|null $val): string {
    if ($val === null || $val === '') {
        return '$ 0';
    }
    $num = (float)$val;
    $isInt = (abs($num - round($num)) < 0.001);
    $decimals = $isInt ? 0 : 2;
    return '$ ' . number_format($num, $decimals, ',', '.');
};

if ($resumenValidacion['incompleto'] > 0) {
    $estadoGlobalIcono = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
} elseif ($resumenValidacion['revisar'] > 0) {
    $estadoGlobalIcono = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>';
} else {
    $estadoGlobalIcono = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'css/presupuestos.css'), ENT_QUOTES) ?>">
<style>
    .tipologia-code-badge {
        display: inline-flex !important;
        align-items: center !important;
        white-space: nowrap !important;
        letter-spacing: 0.3px;
    }
</style>

<div class="container presupuesto-editor-module">

    <!-- CABECERA DEL MÓDULO PRESUPUESTOS -->
    <div class="module-header" style="margin-bottom: 22px;">
        <div class="module-header-title">
            <!-- BREADCRUMB / RETORNO AL LISTADO -->
            <div style="display:flex; align-items:center; gap:8px; font-size:12px; margin-bottom:6px;">
                <a href="<?= url('/presupuestos') ?>" style="color:var(--brand-primary); text-decoration:none; display:inline-flex; align-items:center; gap:4px; font-weight:600;" title="Volver al listado de presupuestos">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Presupuestos
                </a>
                <span style="color:var(--text-dim);">&sol;</span>
                <span style="color:var(--text-muted); font-family:var(--font-mono); font-weight:600;">#<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></span>
            </div>

            <!-- TÍTULO Y ESTADO -->
            <div class="module-title-row">
                <h1 class="module-title">Presupuesto #<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></h1>
                <?php if ($isAnulado): ?>
                    <span class="badge badge-anulado">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        ANULADO
                    </span>
                <?php elseif ($isConfirmado): ?>
                    <span class="badge badge-confirmado">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        CONFIRMADO
                    </span>
                <?php else: ?>
                    <span class="badge badge-borrador">
                        <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                        BORRADOR
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($presupuesto->origen === 'winproject' && !empty($presupuesto->legacyId)): ?>
                <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px; font-weight:500;">
                    Origen: WinProject &bull; Presupuesto N° <?= htmlspecialchars($presupuesto->legacyId, ENT_QUOTES) ?>
                </div>
            <?php elseif ($presupuesto->origen === 'cotizador'): ?>
                <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px; font-weight:500;">
                    Origen: Cotizador
                    <?php if (!empty($presupuesto->cotizacionId)): ?>
                        &bull; <a href="<?= url('/cotizador/' . (int)$presupuesto->cotizacionId) ?>" style="color:var(--brand-primary); font-weight:700; text-decoration:none;">
                            Cotización <?= htmlspecialchars($presupuesto->legacyId ?? ('#' . $presupuesto->cotizacionId), ENT_QUOTES) ?> ↗
                        </a>
                    <?php elseif (!empty($presupuesto->legacyId)): ?>
                        &bull; Cotización <?= htmlspecialchars($presupuesto->legacyId, ENT_QUOTES) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- INFORMACIÓN SECUNDARIA -->
            <div style="font-size:13px; color:var(--text-muted); display:flex; flex-wrap:wrap; gap:16px; margin-top:4px;">
                <span>Cliente: <strong style="color:var(--text-primary);"><?= htmlspecialchars($cliente['nombre'] ?? 'Sin especificar', ENT_QUOTES) ?></strong></span>
                <?php if (!empty($obra['nombre'])): ?>
                    <span>Obra: <strong style="color:var(--text-primary);"><?= htmlspecialchars($obra['nombre'], ENT_QUOTES) ?><?= !empty($obra['etapa']) ? ' - ' . htmlspecialchars($obra['etapa'], ENT_QUOTES) : '' ?></strong></span>
                <?php endif; ?>
                <span>Tipologías: <strong style="color:var(--text-primary);"><?= $presupuesto->contarTipologiasActivas() ?> ítems</strong></span>
            </div>
        </div>

        <!-- ACCIONES DEL EDITOR -->
        <div class="module-actions">
            <a href="<?= htmlspecialchars($previewUrl, ENT_QUOTES) ?>" class="btn btn-secondary" title="Ver versión limpia preparada para PDF e impresión">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Vista previa
            </a>
            <?php if ($presupuesto->isBorrador()): ?>
                <?php if ($presupuesto->origen === 'winproject'): ?>
                    <button type="button" onclick="restaurarImportado()" class="btn btn-outline-amber" title="Restaura todos los valores originales leídos del Excel">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Restaurar datos importados
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary btn-abrir-modal-item" id="btn-abrir-modal-item-top" style="border-color:#0284c7; color:#0284c7; font-weight:700;" title="Agregar nuevo ítem al presupuesto">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    + Agregar ítem
                </button>
                <button type="button" onclick="guardarPresupuesto()" class="btn btn-primary" id="btn-save-top">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                    Guardar cambios
                </button>
                <button type="button" onclick="confirmarAlta()" class="btn btn-confirm" id="btn-confirm-top" title="Dar de alta definitiva al presupuesto en el sistema">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Confirmar alta
                </button>
                <?php if (\App\Core\Auth\Auth::can('presupuestos.eliminar') || \App\Core\Auth\Auth::isAdmin()): ?>
                    <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/eliminar') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('Esta acción eliminará el presupuesto borrador.\n¿Desea continuar?');">
                        <?= \App\Core\Security\Csrf::field() ?>
                        <button type="submit" class="btn btn-secondary" style="color:#ef4444; border-color:rgba(239,68,68,0.3); font-weight:700; cursor:pointer; background:transparent; display:inline-flex; align-items:center; gap:6px; padding:8px 14px;" title="Eliminar este presupuesto borrador">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Eliminar borrador</span>
                        </button>
                    </form>
                <?php endif; ?>
            <?php elseif ($isConfirmado): ?>
                <a href="<?= url('/etiquetas/generar?presupuesto=' . urlencode((string)$presupuesto->numero)) ?>" class="btn btn-secondary" style="border-color:#d97706; color:#d97706; font-weight:700; display:inline-flex; align-items:center; gap:6px;" title="Generar etiquetas de fabricación para taller (Húsares H34165)">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Generar etiquetas</span>
                </a>
                <?php if (\App\Core\Auth\Auth::can('presupuestos.confirmar') || \App\Core\Auth\Auth::can('presupuestos.editar') || \App\Core\Auth\Auth::isAdmin()): ?>
                <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto confirmado a borrador?\nEl presupuesto volverá al estado borrador para permitir su edición y se conservarán todos sus datos.');">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary" style="color:var(--brand-primary); border-color:rgba(217,119,6,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Reabrir presupuesto confirmado a borrador">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reabrir</span>
                    </button>
                </form>
                <?php endif; ?>
                <?php if (\App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin()): ?>
                <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/anular') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea anular este presupuesto confirmado?\nEl presupuesto pasará al estado ANULADO en modo consulta y se conservarán todos sus datos.');">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary" style="color:#ef4444; border-color:rgba(239,68,68,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Anular presupuesto confirmado">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span>Anular</span>
                    </button>
                </form>
                <?php endif; ?>
            <?php elseif ($isAnulado): ?>
                <?php if (\App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin()): ?>
                <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto anulado a borrador?\nEl presupuesto volverá al estado borrador para permitir su edición y se conservarán todos sus datos.');">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary" style="color:var(--brand-primary); border-color:rgba(217,119,6,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Reabrir presupuesto anulado a borrador">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reabrir</span>
                    </button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isAnulado): ?>
        <div class="banner-anulado">
            <svg width="22" height="22" fill="none" stroke="#ef4444" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            <div>
                <strong>Presupuesto ANULADO</strong>
                <div style="font-size:12px; color:#991b1b; margin-top:2px;">
                    Este presupuesto se encuentra en <strong>modo consulta</strong>. Se conservan intactos todos sus datos, cliente, tipologías, componentes e importes.
                </div>
            </div>
        </div>
    <?php elseif ($isConfirmado): ?>
        <div class="banner-confirmado">
            <svg width="22" height="22" fill="none" stroke="#34d399" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <strong>Presupuesto incorporado al sistema (CONFIRMADO)</strong>
                <div style="font-size:12px; color:#cbd5e1; margin-top:2px;">
                    Dado de alta el <strong><?= htmlspecialchars(date('d/m/Y \a \l\a\s H:i', strtotime($presupuesto->fechaAlta ?? 'now')), ENT_QUOTES) ?> hs</strong> (Origen: <?= htmlspecialchars($presupuesto->origen, ENT_QUOTES) ?>). Presupuesto confirmado. El documento se encuentra cerrado para edición.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- FORMULARIO PRINCIPAL DEL EDITOR -->
    <form id="editorForm" class="<?= $isCerrado ? 'presupuesto-confirmado-readonly' : '' ?>" onsubmit="event.preventDefault(); <?= $isCerrado ? 'return false;' : 'guardarPresupuesto();' ?>">
        <fieldset <?= $isCerrado ? 'disabled' : '' ?> style="border:none; margin:0; padding:0; min-width:0;">

        <!-- CABECERA: LOGO, NÚMERO, FECHA, CLIENTE, OBRA, ETAPA -->
        <section class="header-card">
            <div class="header-grid">
                <!-- Logo Emisor / Empresa -->
                <div class="header-logo-container">
                    <img src="?img=<?= urlencode($logoPath) ?>" alt="<?= htmlspecialchars((string)company('nombre_comercial', 'Empresa'), ENT_QUOTES) ?>" onerror="this.style.display='none'; document.getElementById('logo-fallback-text').style.display='block';">
                    <span id="logo-fallback-text" style="display:none; font-weight:800; color:#0f172a; font-size:16px;"><?= htmlspecialchars(strtoupper((string)company('nombre_comercial', 'EMPRESA')), ENT_QUOTES) ?></span>
                </div>

                <!-- Presupuesto & Fecha -->
                <div class="field-group">
                    <label class="field-label">
                        <span>Nº Presupuesto</span>
                        <?php if ($isAnulado): ?>
                            <span class="badge-anulado">
                                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                ANULADO
                            </span>
                        <?php elseif ($isConfirmado): ?>
                            <span class="badge-confirmado">
                                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                CONFIRMADO
                            </span>
                        <?php else: ?>
                            <span class="badge-borrador">
                                <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                BORRADOR
                            </span>
                        <?php endif; ?>
                    </label>
                    <input type="text" id="presupuesto_numero" value="<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?>" class="field-input mono" readonly style="color:var(--brand-primary); font-weight:700;">

                    <?php if ($isConfirmado && !empty($presupuesto->fechaAlta)): ?>
                        <div style="font-size:11px; color:#34d399; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Alta: <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($presupuesto->fechaAlta)), ENT_QUOTES) ?> hs</strong></span>
                        </div>
                    <?php endif; ?>

                    <label class="field-label" style="margin-top:8px;">
                        <span>Fecha</span>
                        <?php if ($presupuesto->campo('fecha')->isModificado()): ?>
                            <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$presupuesto->campo('fecha')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                        <?php endif; ?>
                    </label>
                    <input type="date" id="presupuesto_fecha" value="<?= htmlspecialchars($presupuesto->fechaNormalizada ?? date('Y-m-d'), ENT_QUOTES) ?>" class="field-input mono">
                </div>

                <!-- Cliente -->
                <div class="field-group">
                    <label class="field-label">
                        <span>Cliente</span>
                        <?php if ($presupuesto->campo('cliente_nombre')->isModificado()): ?>
                            <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$presupuesto->campo('cliente_nombre')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                        <?php endif; ?>
                    </label>
                    <input type="text" id="cliente_nombre" value="<?= htmlspecialchars($cliente['nombre'] ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="Nombre del cliente">
                    <div style="font-size:11px; color:var(--text-dim); margin-top:4px;">Original en Excel: <code><?= htmlspecialchars($cliente['raw'] ?? '-', ENT_QUOTES) ?></code></div>
                </div>

                <!-- Obra y Etapa -->
                <div class="field-group">
                    <label class="field-label">
                        <span>Obra / Proyecto</span>
                        <?php if ($presupuesto->campo('obra_nombre')->isModificado()): ?>
                            <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$presupuesto->campo('obra_nombre')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                        <?php endif; ?>
                    </label>
                    <input type="text" id="obra_nombre" value="<?= htmlspecialchars($obra['nombre'] ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="Nombre de la obra">

                    <label class="field-label" style="margin-top:8px;">
                        <span>Etapa</span>
                        <?php if ($presupuesto->campo('obra_etapa')->isModificado()): ?>
                            <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$presupuesto->campo('obra_etapa')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                        <?php endif; ?>
                    </label>
                    <input type="text" id="obra_etapa" value="<?= htmlspecialchars($obra['etapa'] ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="Etapa / fase">
                </div>
            </div>
        </section>

        <!-- PANEL DE VALIDACIÓN GENERAL DEL PRESUPUESTO -->
        <div class="validation-summary-card">
            <div class="validation-summary-main">
                <div style="font-size:11px; font-weight:800; color:var(--text-dim); text-transform:uppercase; letter-spacing:0.5px; white-space:nowrap;">
                    Validación General:
                </div>
                <div class="validation-global-banner <?= $estadoGlobalClase ?>">
                    <?= $estadoGlobalIcono ?>
                    <span><?= htmlspecialchars($mensajeGlobal, ENT_QUOTES) ?></span>
                </div>
            </div>

            <div class="validation-counters">
                <div class="validation-counter-pill counter-pill-correcto" title="Ítems con todos los datos completos">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#34d399;"></span>
                    <span>Correctos:</span>
                    <strong><?= $resumenValidacion['correcto'] ?></strong>
                </div>

                <div class="validation-counter-pill counter-pill-revisar" title="Ítems con campos secundarios pendientes o sin definir">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#fbbf24;"></span>
                    <span>A revisar:</span>
                    <strong><?= $resumenValidacion['revisar'] ?></strong>
                </div>

                <div class="validation-counter-pill counter-pill-incompleto" title="Ítems a los que les faltan medidas, cantidad o tipología">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#f43f5e;"></span>
                    <span>Incompletos:</span>
                    <strong><?= $resumenValidacion['incompleto'] ?></strong>
                </div>
            </div>
        </div>

        <!-- LISTA DE TIPOLOGÍAS E ÍTEMS (COLUMNA ÚNICA VERTICAL) -->
        <section class="tipologias-section" style="width:100%; display:block;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                <h2 style="font-size:18px; font-weight:700; color:#ffffff; display:flex; align-items:center; gap:8px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    Tipologías e Ítems Editables (<?= $presupuesto->contarTipologiasActivas() ?> posiciones)
                </h2>
                <div style="display:flex; align-items:center; gap:12px;">
                    <span style="font-size:12px; color:var(--text-dim);">Cada campo rastrea valor original vs valor actual</span>
                    <?php if (!$isConfirmado): ?>
                        <button type="button" class="btn btn-primary btn-abrir-modal-item" id="btn-abrir-modal-item-section" onclick="abrirModalAgregarItem()" style="padding:6px 14px; font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            + Agregar ítem
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($presupuesto->contarTipologiasActivas() === 0): ?>
                <div style="text-align:center; padding:36px 20px; background:var(--surface); border:1px dashed var(--border-strong); border-radius:var(--radius-lg); color:var(--text-muted); margin-bottom:24px;">
                    <svg width="28" height="28" fill="none" stroke="#94a3b8" stroke-width="1.5" viewBox="0 0 24 24" style="margin-bottom:8px;"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <div style="font-size:14px; font-weight:700; color:var(--text-primary); margin-bottom:4px;">No hay ítems cargados en este presupuesto</div>
                    <div style="font-size:12px; color:var(--text-dim); margin-bottom:12px;">Comienza agregando los ítems necesarios según su categoría.</div>
                    <?php if (!$isConfirmado): ?>
                        <button type="button" class="btn btn-primary btn-abrir-modal-item" id="btn-abrir-modal-item-empty" style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:13px; padding:7px 16px;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            + Agregar primer ítem
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($presupuesto->tipologias as $idx => $t): ?>
                <?php if ($t->eliminado) continue; ?>
                <?php $cat = $t->categoriaItem ?? 'abertura'; ?>
                <div class="tipologia-card" id="card-tipologia-<?= $idx ?>" data-idx="<?= $idx ?>">
                    <input type="hidden" name="tipologia[<?= $idx ?>][eliminado]" value="0">
                    <input type="hidden" name="tipologia[<?= $idx ?>][categoria_item]" value="<?= htmlspecialchars($cat, ENT_QUOTES) ?>">
                    <!-- Card Header -->
                    <div class="tipologia-card-header">
                        <div class="tipologia-identity">
                            <?php if ($t->codigo): ?>
                                <span class="tipologia-code-badge">Tipología <?= htmlspecialchars($formatCodigoPos($t->codigo), ENT_QUOTES) ?></span>
                            <?php else: ?>
                                <span class="tipologia-code-badge additional">Ítem #<?= $idx + 1 ?></span>
                            <?php endif; ?>
                            <span class="badge" style="background:#e0e7ff; color:#3730a3; font-weight:700; text-transform:uppercase; font-size:10px;">
                                <?= htmlspecialchars($cat, ENT_QUOTES) ?>
                            </span>
                            <strong style="font-size:14px; font-weight:700; color:var(--text-primary, #1e293b);" id="title-tipo-<?= $idx ?>"><?= htmlspecialchars($t->tipoAbertura ?? ucfirst($cat), ENT_QUOTES) ?></strong>
                            <span class="badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-weight:700;">Cant: <?= (int)$t->cantidad ?></span>
                            <?php
                                $coord = trim((string)($t->drawing['coordenada'] ?? ''));
                                $mostrarPlanoBadge = $t->drawing && $coord !== '' && !in_array(strtoupper($coord), ['REF', 'N/D', 'S/D'], true);
                            ?>
                            <?php if ($mostrarPlanoBadge): ?>
                                <span class="badge" style="background:rgba(56, 189, 248, 0.15); color:var(--accent-blue);">Plano <?= htmlspecialchars($coord, ENT_QUOTES) ?></span>
                            <?php endif; ?>
                            <?php $eval = $estadosPorTipologia[$idx] ?? $evaluarEstadoItem($t); ?>
                            <span class="badge-status <?= $eval['clase'] ?>"><?= $eval['texto'] ?></span>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <?php if ($t->accesoriosModificados): ?>
                                <span class="badge badge-modified">Accesorios modificados</span>
                            <?php endif; ?>
                            <?php if (!$isConfirmado): ?>
                                <?php if ($presupuesto->origen !== 'manual'): ?>
                                    <button type="button" class="btn btn-secondary" style="padding:4px 10px; font-size:11px;" onclick="restaurarTipologia(<?= $idx ?>)" title="Restaura esta tipología a sus valores importados">
                                        Revertir ítem
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-danger" style="padding:4px 10px; font-size:11px; color:#ef4444; border:1px solid rgba(239, 68, 68, 0.45); background:rgba(239, 68, 68, 0.08); border-radius:var(--radius-sm); cursor:pointer; display:inline-flex; align-items:center; gap:4px; font-weight:600;" onclick="eliminarTipologia(<?= $idx ?>)" title="Eliminar ítem del presupuesto (borrado lógico)">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Eliminar ítem
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="tipologia-card-body">
                        <!-- Columna 1: Imagen real o Esquema o Sin plano -->
                        <div>
                            <?php if (!empty($t->drawing['archivo'])): ?>
                                <div class="drawing-box">
                                    <?php
                                        $coordThumb = trim((string)($t->drawing['coordenada'] ?? ''));
                                        $mostrarCoordThumb = $coordThumb !== '' && !in_array(strtoupper($coordThumb), ['REF', 'N/D', 'S/D'], true);
                                    ?>
                                    <?php if ($mostrarCoordThumb): ?>
                                        <span class="drawing-meta-tag"><?= htmlspecialchars($coordThumb, ENT_QUOTES) ?></span>
                                    <?php endif; ?>
                                    <img src="<?= url('/presupuestos/' . urlencode($presupuesto->numero) . '?img=' . urlencode($t->drawing['archivo'])) ?>" alt="Plano <?= htmlspecialchars($t->codigo ?? 'Item', ENT_QUOTES) ?>" />
                                    <div style="margin-top:8px; font-size:10px; color:#64748b; font-family:'JetBrains Mono',monospace;">
                                        <?= htmlspecialchars(basename($t->drawing['archivo']), ENT_QUOTES) ?>
                                    </div>
                                </div>
                            <?php elseif (in_array($cat, ['abertura', 'mosquitero', 'vidrio', 'espejo', 'premarco'])): ?>
                                <?php
                                    $tipologiaPng = 'assets/img/tipologias/' . ($t->tipoAbertura ?? '') . '.png';
                                    $hasTipologiaPng = $cat === 'abertura' && !empty($t->tipoAbertura) && file_exists(dirname(__DIR__, 3) . '/public/' . $tipologiaPng);
                                ?>
                                <?php if ($hasTipologiaPng): ?>
                                    <div class="drawing-box" style="text-align:center; padding:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;">
                                        <img src="<?= asset($tipologiaPng) ?>" alt="<?= htmlspecialchars($t->tipoAbertura, ENT_QUOTES) ?>" style="max-height:85px; width:auto; margin:0 auto 6px; object-fit:contain;" />
                                        <div style="font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase;"><?= htmlspecialchars($t->tipoAbertura, ENT_QUOTES) ?></div>
                                    </div>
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
                                    <div class="drawing-box" style="text-align:center; padding:16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;">
                                        <img src="<?= htmlspecialchars($svgUrl, ENT_QUOTES) ?>" alt="Esquema <?= htmlspecialchars($cat, ENT_QUOTES) ?>" style="max-height:85px; width:auto; margin:0 auto 6px; opacity:0.85;" />
                                        <div style="font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase;">Esquema <?= htmlspecialchars($cat, ENT_QUOTES) ?></div>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="no-drawing-box">
                                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="margin-bottom:6px;"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <div><?= ucfirst($cat) ?></div>
                                    <div style="font-size:11px; margin-top:2px;">(Sin esquema gráfico requerido)</div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($t->descripcionOriginal) && $presupuesto->origen !== 'manual'): ?>
                                <!-- Referencia original de celda -->
                                <div style="margin-top:10px; font-size:11px; color:var(--text-dim);">
                                    <span style="font-weight:700; color:var(--text-muted);">Texto original en Excel:</span><br>
                                    <span class="mono" style="font-size:11px;"><?= htmlspecialchars($t->descripcionOriginal, ENT_QUOTES) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Columna 2: Campos Editables según Categoría -->
                        <div>
                            <?php if ($cat === 'accesorio'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Accesorio</div>
                                    <div class="fields-grid" style="grid-template-columns: 2fr 1fr;">
                                        <div class="field-group">
                                            <label class="field-label"><span>Descripción / Accesorio</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Manija bipunto Módena">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'servicio'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Servicio</div>
                                    <div class="fields-grid" style="grid-template-columns: 2fr 1fr;">
                                        <div class="field-group">
                                            <label class="field-label"><span>Descripción del Servicio</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Colocación de aberturas, Flete" oninput="actualizarTituloTipologia(<?= $idx ?>, this.value, 'Servicio')">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'espejo'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Espejo</div>
                                    <div class="fields-grid">
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label"><span>Tipo / Descripción</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Espejo cristal float">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Espesor</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][espesor]" value="<?= htmlspecialchars((string)($t->espesor ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 4 mm, 6 mm">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Ancho (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][ancho]" value="<?= htmlspecialchars((string)($t->anchoMm ?? $t->anchoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1000">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Alto (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][alto]" value="<?= htmlspecialchars((string)($t->altoMm ?? $t->altoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="700">
                                        </div>
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label"><span>Terminación / Bisel</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][terminacion]" value="<?= htmlspecialchars((string)($t->terminacion ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Pulido perimetral, Bisel 25mm">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'vidrio'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Vidrio</div>
                                    <div class="fields-grid">
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label"><span>Tipo de Vidrio</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Vidrio laminado, Templado, DVH">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Espesor / Composición</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][espesor]" value="<?= htmlspecialchars((string)($t->espesor ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 3+3, 4/9/4, 6 mm">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Ancho (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][ancho]" value="<?= htmlspecialchars((string)($t->anchoMm ?? $t->anchoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1200">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Alto (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][alto]" value="<?= htmlspecialchars((string)($t->altoMm ?? $t->altoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="800">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'mosquitero'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Mosquitero</div>
                                    <div class="fields-grid">
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label"><span>Tipo de Mosquitero</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Mosquitero corredizo, Fijo">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Color</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][color]" value="<?= htmlspecialchars((string)($t->color ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="BLANCO, NEGRO, etc.">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Ancho (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][ancho]" value="<?= htmlspecialchars((string)($t->anchoMm ?? $t->anchoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="900">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Alto (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][alto]" value="<?= htmlspecialchars((string)($t->altoMm ?? $t->altoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1200">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'premarco'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos del Premarco</div>
                                    <div class="fields-grid">
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label"><span>Tipo / Descripción</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Premarco tubular, Premarco chapa">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Material / Línea</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][linea]" value="<?= htmlspecialchars((string)($t->linea ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ALUMINIO, MODENA, etc.">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Color</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][color]" value="<?= htmlspecialchars((string)($t->color ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="NATURAL, BLANCO, etc.">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Ancho (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][ancho]" value="<?= htmlspecialchars((string)($t->anchoMm ?? $t->anchoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1500">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Alto (mm)</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][alto]" value="<?= htmlspecialchars((string)($t->altoMm ?? $t->altoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1100">
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($cat === 'mampara'): ?>
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px;">Datos de la Mampara</div>
                                    <div class="fields-grid" style="grid-template-columns: 2fr 1fr 1fr;">
                                        <div class="field-group">
                                            <label class="field-label"><span>Modelo / Descripción</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? $t->descripcionOriginal ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Mampara de Baño Rebatible">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Cantidad</span></label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label"><span>Terminación</span></label>
                                            <input type="text" name="tipologia[<?= $idx ?>][terminacion]" value="<?= htmlspecialchars((string)($t->terminacion ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="Vidrio templado / detalle">
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- ABERTURA -->
                                <div style="margin-bottom:14px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                        <span>Datos de la Abertura</span>
                                    </div>
                                    <div class="fields-grid">
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Código</span>
                                                <?php if ($t->campo('codigo')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('codigo')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][codigo]" value="<?= htmlspecialchars((string)($t->codigo ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="ej. A, P10, PB-01">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Cantidad</span>
                                                <?php if ($t->campo('cantidad')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= (int)$t->campo('cantidad')->getOriginal() ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="number" min="1" name="tipologia[<?= $idx ?>][cantidad]" id="cant_<?= $idx ?>" value="<?= (int)$t->cantidad ?>" class="field-input mono" oninput="recalcularFila(<?= $idx ?>)">
                                        </div>
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label">
                                                <span>Tipo de Abertura</span>
                                                <?php if ($t->campo('tipo_abertura')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('tipo_abertura')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][tipo_abertura]" value="<?= htmlspecialchars((string)($t->tipoAbertura ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Corrediza, Banderola, Paño Fijo">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Hojas</span>
                                                <?php if ($t->campo('cantidad_hojas')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('cantidad_hojas')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="number" min="0" name="tipologia[<?= $idx ?>][cantidad_hojas]" value="<?= htmlspecialchars((string)($t->cantidadHojas ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="ej. 2, 3">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Ancho (mm)</span>
                                                <?php if ($t->campo('ancho')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('ancho')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][ancho]" value="<?= htmlspecialchars((string)($t->anchoMm ?? $t->anchoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="3000">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Alto (mm)</span>
                                                <?php if ($t->campo('alto')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('alto')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][alto]" value="<?= htmlspecialchars((string)($t->altoMm ?? $t->altoOriginal ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="1300">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Línea</span>
                                                <?php if ($t->campo('linea')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('linea')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][linea]" value="<?= htmlspecialchars((string)($t->linea ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="MODENA, A30, etc.">
                                        </div>
                                        <div class="field-group">
                                            <label class="field-label">
                                                <span>Color</span>
                                                <?php if ($t->campo('color')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('color')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][color]" value="<?= htmlspecialchars((string)($t->color ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="BLANCO, ANODIZADO, NEGRO">
                                        </div>
                                        <div class="field-group" style="grid-column: span 2;">
                                            <label class="field-label">
                                                <span>Vidrio (Especificación Técnica)</span>
                                                <?php if ($t->campo('vidrio')->isModificado()): ?>
                                                    <span class="badge badge-modified" title="Original: <?= htmlspecialchars((string)$t->campo('vidrio')->getOriginal(), ENT_QUOTES) ?>">Modificado</span>
                                                <?php endif; ?>
                                            </label>
                                            <input type="text" name="tipologia[<?= $idx ?>][vidrio]" value="<?= htmlspecialchars((string)($t->vidrio ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="LAMIN INC 3+3, DVH, etc.">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Observaciones del Ítem -->
                            <div style="margin-bottom:12px;">
                                <label class="field-label" style="font-size:10.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;">
                                    <span>Observaciones del Ítem</span>
                                </label>
                                <textarea name="tipologia[<?= $idx ?>][observaciones]" class="field-input" rows="2" placeholder="ej. Pulido brillante en los cuatro lados, Medida a verificar en obra..." style="resize:vertical; min-height:46px; font-size:12px;"><?= htmlspecialchars((string)($t->observaciones ?? ''), ENT_QUOTES) ?></textarea>
                            </div>

                            <!-- Campos Personalizados -->
                            <div style="margin-bottom:12px; background:rgba(248,250,252,0.6); border:1px solid #e2e8f0; border-radius:6px; padding:8px 10px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <div style="font-size:10.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; display:flex; align-items:center; gap:5px;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        <span>Campos Personalizados</span>
                                    </div>
                                    <?php if (!$isConfirmado): ?>
                                        <button type="button" class="btn btn-secondary" style="padding:2px 7px; font-size:11px; white-space:nowrap; display:inline-flex; align-items:center; gap:4px;" onclick="agregarCampoCustom(<?= $idx ?>)">
                                            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            + Agregar campo personalizado
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div id="custom_fields_container_<?= $idx ?>" style="display:flex; flex-direction:column; gap:6px;">
                                    <?php foreach (($t->camposCustom ?? []) as $cfIdx => $cf): ?>
                                        <div class="campo-custom-row" id="cf_row_<?= $idx ?>_<?= $cfIdx ?>" style="display:grid; grid-template-columns:1fr 1fr auto; gap:8px; align-items:center;">
                                            <input type="text" class="field-input campo-custom-nom" placeholder="Nombre (ej. Terminación)" value="<?= htmlspecialchars((string)($cf['nombre'] ?? ''), ENT_QUOTES) ?>" style="font-size:11.5px; height:28px;">
                                            <input type="text" class="field-input campo-custom-val" placeholder="Valor (ej. Pulido brillante)" value="<?= htmlspecialchars((string)($cf['valor'] ?? ''), ENT_QUOTES) ?>" style="font-size:11.5px; height:28px;">
                                            <?php if (!$isConfirmado): ?>
                                                <button type="button" onclick="eliminarCampoCustom(this)" title="Eliminar campo" style="background:none; border:none; color:#ef4444; font-size:16px; font-weight:bold; cursor:pointer; padding:0 4px; line-height:1;">&times;</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <?php
                            $mostrarDesgloseAbertura = ($cat === 'abertura' || $presupuesto->origen === 'winproject') && count($t->getComponentesBase()) > 0;
                            ?>
                            <?php if ($mostrarDesgloseAbertura): ?>
                            <!-- 2. DESGLOSE DE LA ABERTURA (Compacto y Secundario) -->
                            <div style="margin-bottom:12px; background:rgba(255,255,255,0.015); border:1px solid rgba(255,255,255,0.06); border-radius:6px; padding:8px 10px;">
                                <div style="font-size:10.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.6px; margin-bottom:6px; display:flex; align-items:center; gap:5px;">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                    <span>Desglose de la Abertura</span>
                                    <span style="font-size:10px; color:var(--text-dim); text-transform:none;">(Carpintería y Vidrio)</span>
                                </div>

                                <div class="table-responsive" style="overflow-x:auto;">
                                    <table class="components-table" style="width:100%; border-collapse:collapse; font-size:11.5px;">
                                        <thead>
                                            <tr style="border-bottom:1px solid rgba(255,255,255,0.08); color:var(--text-dim); text-align:left; font-size:10.5px;">
                                                <th style="padding:4px 6px;">Componente</th>
                                                <th style="padding:4px 6px; width:80px; text-align:center;">Cant/Ítem</th>
                                                <th style="padding:4px 6px; width:120px; text-align:right;">P. Unitario ($)</th>
                                                <th style="padding:4px 6px; width:130px; text-align:right;">Subtotal ($)</th>
                                                <th style="padding:4px 6px; width:70px; text-align:center;">Tipo</th>
                                            </tr>
                                        </thead>
                                        <tbody id="base_body_<?= $idx ?>">
                                            <?php foreach ($t->getComponentesBase() as $cIdx => $comp): ?>
                                                <tr class="comp-row <?= $comp->isEliminado() ? 'comp-row-deleted' : '' ?>" id="comp_row_<?= $idx ?>_<?= $cIdx ?>" data-tidx="<?= $idx ?>" data-cidx="<?= $cIdx ?>" style="<?= $comp->isEliminado() ? 'opacity:0.45; text-decoration:line-through;' : '' ?>">
                                                    <td style="padding:3px 6px;">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][origen]" value="<?= htmlspecialchars($comp->origen, ENT_QUOTES) ?>">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][subtotal_original]" value="<?= $comp->subtotalOriginal !== null ? htmlspecialchars((string)$comp->subtotalOriginal, ENT_QUOTES) : '' ?>">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][eliminado]" id="comp_del_<?= $idx ?>_<?= $cIdx ?>" value="<?= $comp->isEliminado() ? '1' : '0' ?>">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][nombre]" value="<?= htmlspecialchars($comp->nombre, ENT_QUOTES) ?>">
                                                        <span style="font-weight:600; color:var(--text-secondary);"><?= htmlspecialchars($comp->nombre, ENT_QUOTES) ?></span>
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:center;">
                                                        <input type="number" step="0.1" min="0.1" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][cantidad_por_item]" value="<?= (float)$comp->cantidadPorItem ?>" class="field-input mono comp-cant" style="padding:2px 4px; font-size:11.5px; text-align:center; height:24px;" oninput="recalcularComponentes(<?= $idx ?>)">
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:right;">
                                                        <input type="text" inputmode="decimal" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][precio_unitario]" value="<?= $formatMoney($comp->precioUnitario) ?>" class="field-input mono comp-pu money-editable" style="padding:2px 6px; font-size:11.5px; text-align:right; height:24px;" oninput="recalcularComponentes(<?= $idx ?>)">
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:right; font-family:'JetBrains Mono',monospace;">
                                                        <span class="comp-subtotal" id="comp_sub_<?= $idx ?>_<?= $cIdx ?>" style="font-weight:600; color:var(--text-secondary);">
                                                            <?= $formatMoney($comp->calcularSubtotal($t->cantidad)) ?>
                                                        </span>
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][subtotal]" id="comp_sub_val_<?= $idx ?>_<?= $cIdx ?>" value="<?= $comp->subtotal ?>">
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:center; font-size:10px; color:var(--text-dim); text-transform:uppercase;">
                                                        Base
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php
                            $permiteAccesorios = in_array($cat, ['abertura', 'vidrio', 'espejo', 'mosquitero', 'premarco'], true);
                            ?>
                            <?php if ($permiteAccesorios): ?>
                            <!-- 3. ACCESORIOS (Compacto y Secundario) -->
                            <div style="background:rgba(255,255,255,0.015); border:1px solid rgba(255,255,255,0.06); border-radius:6px; padding:8px 10px; margin-bottom:10px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <div style="font-size:10.5px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.6px; display:flex; align-items:center; gap:5px;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                        <span>Accesorios</span>
                                    </div>
                                    <?php if (!$isConfirmado): ?>
                                        <button type="button" class="btn btn-secondary" style="padding:2px 7px; font-size:11px; white-space:nowrap; display:inline-flex; align-items:center; gap:4px;" onclick="agregarFilaAccesorio(<?= $idx ?>)">
                                            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            + Agregar accesorio
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <div class="table-responsive" style="overflow-x:auto;">
                                    <table class="components-table" style="width:100%; border-collapse:collapse; font-size:11.5px;">
                                        <thead>
                                            <tr style="border-bottom:1px solid rgba(255,255,255,0.08); color:var(--text-dim); text-align:left; font-size:10.5px;">
                                                <th style="padding:4px 6px;">Accesorio</th>
                                                <th style="padding:4px 6px; width:80px; text-align:center;">Cant/Ítem</th>
                                                <th style="padding:4px 6px; width:120px; text-align:right;">P. Unitario ($)</th>
                                                <th style="padding:4px 6px; width:130px; text-align:right;">Subtotal ($)</th>
                                                <?php if (!$isConfirmado): ?>
                                                    <th style="padding:4px 6px; width:70px; text-align:center;">Acción</th>
                                                <?php endif; ?>
                                            </tr>
                                        </thead>
                                        <tbody id="acc_body_<?= $idx ?>">
                                            <?php foreach ($t->getComponentesAccesorios() as $cIdx => $comp): ?>
                                                <tr class="comp-row <?= $comp->isEliminado() ? 'comp-row-deleted' : '' ?>" id="comp_row_<?= $idx ?>_<?= $cIdx ?>" data-tidx="<?= $idx ?>" data-cidx="<?= $cIdx ?>" style="<?= $comp->isEliminado() ? 'opacity:0.45; text-decoration:line-through;' : '' ?>">
                                                    <td style="padding:3px 6px;">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][origen]" value="<?= htmlspecialchars($comp->origen, ENT_QUOTES) ?>">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][subtotal_original]" value="<?= $comp->subtotalOriginal !== null ? htmlspecialchars((string)$comp->subtotalOriginal, ENT_QUOTES) : '' ?>">
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][eliminado]" id="comp_del_<?= $idx ?>_<?= $cIdx ?>" value="<?= $comp->isEliminado() ? '1' : '0' ?>">
                                                        <div style="display:flex; flex-direction:column; gap:2px;">
                                                            <input type="text" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][nombre]" value="<?= htmlspecialchars($comp->nombre, ENT_QUOTES) ?>" class="field-input" style="padding:2px 6px; font-size:11.5px; height:24px;" placeholder="Nombre accesorio" oninput="recalcularComponentes(<?= $idx ?>)">
                                                            <?php if (!empty($comp->descripcion)): ?>
                                                                <input type="text" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][descripcion]" value="<?= htmlspecialchars($comp->descripcion, ENT_QUOTES) ?>" class="field-input" style="padding:1px 6px; font-size:10.5px; color:var(--text-dim); height:20px;" placeholder="Descripción/Detalle">
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:center;">
                                                        <input type="number" step="0.1" min="0.1" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][cantidad_por_item]" value="<?= (float)$comp->cantidadPorItem ?>" class="field-input mono comp-cant" style="padding:2px 4px; font-size:11.5px; text-align:center; height:24px;" oninput="recalcularComponentes(<?= $idx ?>)">
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:right;">
                                                        <input type="text" inputmode="decimal" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][precio_unitario]" value="<?= $formatMoney($comp->precioUnitario) ?>" class="field-input mono comp-pu money-editable" style="padding:2px 6px; font-size:11.5px; text-align:right; height:24px;" oninput="recalcularComponentes(<?= $idx ?>)">
                                                    </td>
                                                    <td style="padding:3px 6px; text-align:right; font-family:'JetBrains Mono',monospace;">
                                                        <span class="comp-subtotal" id="comp_sub_<?= $idx ?>_<?= $cIdx ?>" style="font-weight:600; color:var(--text-secondary);">
                                                            <?= $formatMoney($comp->calcularSubtotal($t->cantidad)) ?>
                                                        </span>
                                                        <input type="hidden" name="tipologia[<?= $idx ?>][componentes][<?= $cIdx ?>][subtotal]" id="comp_sub_val_<?= $idx ?>_<?= $cIdx ?>" value="<?= $comp->subtotal ?>">
                                                    </td>
                                                    <?php if (!$isConfirmado): ?>
                                                        <td style="padding:3px 6px; text-align:center;">
                                                            <button type="button" class="btn-toggle-comp" id="btn_toggle_comp_<?= $idx ?>_<?= $cIdx ?>" onclick="toggleEliminarComponente(<?= $idx ?>, '<?= $cIdx ?>')" title="<?= $comp->isEliminado() ? 'Restaurar accesorio' : 'Eliminar accesorio' ?>" style="background:none; border:none; cursor:pointer; color:<?= $comp->isEliminado() ? 'var(--accent-green)' : '#ef4444' ?>; font-size:11.5px; font-weight:600; padding:2px 4px;">
                                                                <?= $comp->isEliminado() ? '↩ Restaurar' : '&times; Eliminar' ?>
                                                            </button>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- 4. RESUMEN ECONÓMICO -->
                            <?php
                            $usaPrecioBaseDirecto = ($cat !== 'abertura' || !$mostrarDesgloseAbertura);
                            $gridResumenCols = ($usaPrecioBaseDirecto && $permiteAccesorios) ? '1fr 1fr 1fr' : '1fr 1fr';
                            $gridResumenStyle = 'display:grid; grid-template-columns: ' . $gridResumenCols . '; gap:10px;';
                            $puEsSoloLectura = ($cat === 'abertura' && $mostrarDesgloseAbertura) || $permiteAccesorios;
                            $puInputClass = 'field-input mono' . ($puEsSoloLectura ? '' : ' money-editable');
                            $puBgColor = $puEsSoloLectura ? '#f8fafc' : '#ffffff';
                            $puInputStyle = 'height:32px; font-size:14.5px; font-weight:800; color:#0f172a; background:' . $puBgColor . '; border:1px solid #cbd5e1; border-left:2.5px solid var(--brand-primary, #d97706); border-radius:4px; padding:3px 8px; box-sizing:border-box;';
                            ?>
                            <div style="margin-top:10px; background:#f8fafc; border:1px solid #cbd5e1; border-left:3.5px solid var(--brand-primary, #d97706); border-radius:6px; padding:7px 12px; box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                                    <div style="font-size:11px; font-weight:800; color:var(--text-primary, #0f172a); text-transform:uppercase; letter-spacing:0.6px; display:flex; align-items:center; gap:5px;">
                                        <svg width="13" height="13" fill="none" stroke="var(--brand-primary, #d97706)" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>Resumen Económico</span>
                                    </div>
                                    <span class="badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:3px;">
                                        <?= ($cat === 'abertura' && $mostrarDesgloseAbertura) ? 'Vigente Calculado' : 'Precio Directo' ?>
                                    </span>
                                </div>

                                <div style="<?= $gridResumenStyle ?>">
                                    <?php if ($usaPrecioBaseDirecto): ?>
                                        <div class="field-group" style="margin-bottom:0;">
                                            <label class="field-label" style="font-size:10px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:2px;">
                                                <span><?= $permiteAccesorios ? 'P. Unitario Base ($)' : 'Precio Unitario ($)' ?></span>
                                            </label>
                                            <input type="text" inputmode="decimal" name="tipologia[<?= $idx ?>][precio_unitario_base]" id="pu_base_<?= $idx ?>" value="<?= $formatMoney($t->precioUnitarioBase !== null ? $t->precioUnitarioBase : ($t->precioUnitario !== null ? $t->precioUnitario : 0)) ?>" class="field-input mono money-editable" style="height:32px; font-size:14.5px; font-weight:800; color:#0f172a; background:#ffffff; border:1px solid #cbd5e1; border-left:2.5px solid var(--brand-primary, #d97706); border-radius:4px; padding:3px 8px; box-sizing:border-box;" placeholder="$ 0" oninput="recalcularFila(<?= $idx ?>)" title="Precio unitario directo del ítem">
                                        </div>
                                    <?php endif; ?>

                                    <div class="field-group" style="margin-bottom:0;">
                                        <label class="field-label" style="font-size:10px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:2px;">
                                            <span><?= ($usaPrecioBaseDirecto && $permiteAccesorios) ? 'P. Unit. Total c/Acc. ($)' : 'Precio Unitario ($)' ?></span>
                                        </label>
                                        <input type="text" inputmode="decimal" name="tipologia[<?= $idx ?>][precio_unitario]" id="pu_<?= $idx ?>" value="<?= $formatMoney($t->precioUnitario ?? 0) ?>" class="<?= $puInputClass ?>" style="<?= $puInputStyle ?>" placeholder="$ 0" <?= $puEsSoloLectura ? 'readonly' : 'oninput="recalcularFila(' . $idx . ')"' ?> title="Precio unitario final del ítem">
                                    </div>

                                    <div class="field-group" style="margin-bottom:0;">
                                        <label class="field-label" style="font-size:10px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:2px;">
                                            <span>Subtotal Ítem Vigente ($)</span>
                                            <span style="font-size:9.5px; color:#64748b; font-weight:600; text-transform:none;">(× <?= (int)$t->cantidad ?>)</span>
                                        </label>
                                        <input type="text" name="tipologia[<?= $idx ?>][precio_total]" id="pt_<?= $idx ?>" value="<?= $formatMoney($t->precioTotal ?? 0) ?>" class="field-input mono" style="height:32px; font-size:14.5px; font-weight:800; color:#0f172a; background:#f8fafc; border:1px solid #cbd5e1; border-left:2.5px solid var(--brand-primary, #d97706); border-radius:4px; padding:3px 8px; box-sizing:border-box;" placeholder="$ 0" readonly title="Subtotal vigente del ítem (precio unitario × cantidad)">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- SECCIÓN INFERIOR: TOTALES Y CONDICIONES COMERCIALES -->
        <section class="bottom-sections-grid">

            <!-- CONDICIONES COMERCIALES -->
            <div class="section-panel">
                <div class="section-panel-title">
                    <span>Condiciones Comerciales y Plazos</span>
                    <span class="badge" style="background:rgba(251, 191, 36, 0.15); color:var(--accent-amber);">Comercial</span>
                </div>

                <div class="fields-grid" style="grid-template-columns: 1fr 1fr;">
                    <div class="field-group">
                        <label class="field-label">
                            <span>Anticipo</span>
                            <?php if ($condiciones?->campo('anticipo')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="cond_anticipo" value="<?= htmlspecialchars($condiciones?->anticipo ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="ej. 60%">
                    </div>

                    <div class="field-group">
                        <label class="field-label">
                            <span>Saldo</span>
                            <?php if ($condiciones?->campo('saldo')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="cond_saldo" value="<?= htmlspecialchars($condiciones?->saldo ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="ej. 40%">
                    </div>

                    <div class="field-group">
                        <label class="field-label">
                            <span>Plazo de Entrega</span>
                            <?php if ($condiciones?->campo('plazo_entrega')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="cond_plazo_entrega" value="<?= htmlspecialchars($condiciones?->plazoEntrega ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="ej. 45/60 DIAS">
                    </div>

                    <div class="field-group">
                        <label class="field-label">
                            <span>Validez de Oferta</span>
                            <?php if ($condiciones?->campo('validez')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="cond_validez" value="<?= htmlspecialchars($condiciones?->validez ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="ej. 15 días">
                    </div>

                    <div class="field-group" style="grid-column: span 2;">
                        <label class="field-label">
                            <span>Cláusula de Ajuste (C.A.C.)</span>
                            <?php if ($condiciones?->campo('clausula_ajuste')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="cond_clausula_ajuste" value="<?= htmlspecialchars($condiciones?->clausulaAjuste ?? '', ENT_QUOTES) ?>" class="field-input" placeholder="ej. Índice C.A.C.">
                    </div>

                    <div class="field-group" style="grid-column: span 2;">
                        <label class="field-label">
                            <span>Observaciones (una por línea)</span>
                        </label>
                        <textarea id="cond_observaciones" class="field-input" rows="3" placeholder="Observaciones adicionales..."><?= htmlspecialchars(implode("\n", $condiciones?->observaciones ?? []), ENT_QUOTES) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- TOTALES ECONÓMICOS -->
            <div class="section-panel" style="border-top: 3px solid var(--brand-primary, #d97706);">
                <div class="section-panel-title">
                    <span>Totales Económicos</span>
                    <?php if (!$isConfirmado): ?>
                        <button type="button" class="btn btn-secondary" style="padding:2px 8px; font-size:11px;" onclick="sumarDesdeItems()" title="Calcula el subtotal sumando los subtotales de cada tipología">
                            Sumar desde ítems
                        </button>
                    <?php endif; ?>
                </div>

                <div class="fields-grid" style="grid-template-columns: 1fr;">
                    <?php
                    $esOrigenCotizador = ($presupuesto->origen === 'cotizador');
                    $subtotalRawVal = (float)($totales['subtotal'] ?? 0);
                    $subtotalMostrar = $esOrigenCotizador ? round($subtotalRawVal, 2) : ceil($subtotalRawVal);
                    $condicionActual = (string)($totales['iva_condicion'] ?? 'Consumidor final');
                    $esPlusIva = ($condicionActual === '+ IVA' || stripos($condicionActual, '+ iva') !== false || stripos($condicionActual, '+iva') !== false);
                    $rawAlic = $totales['alicuota_iva'] ?? null;
                    $alicuotaVal = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
                    $descEfectivoPorc = (float)($totales['descuento_efectivo_porcentaje'] ?? 0);
                    $descEfectivoMonto = (float)($totales['descuento_efectivo_monto'] ?? 0);
                    $mostrarDescuento = (!$esPlusIva || $esOrigenCotizador);
                    $colAlicuotaStyle = $esPlusIva ? '' : 'display:none;';
                    $colDescuentoStyle = $mostrarDescuento ? '' : 'display:none;';
                    $rowIvaStyle = 'display:' . ($esPlusIva ? 'flex' : 'none') . '; justify-content:space-between; align-items:center; padding:8px 0; border-top:1px solid var(--border-color); font-size:13px;';
                    $rowDescuentoStyle = 'display:' . ($mostrarDescuento ? 'flex' : 'none') . '; justify-content:space-between; align-items:center; padding:8px 0; border-top:1px solid var(--border-color); font-size:13px;';
                    ?>
                    <div class="field-group">
                        <label class="field-label">
                            <span>Subtotal Leído / Actual ($)</span>
                            <?php if ($presupuesto->campo('subtotal')->isModificado()): ?>
                                <span class="badge badge-modified">Modificado</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" inputmode="<?= $esOrigenCotizador ? 'decimal' : 'numeric' ?>" id="tot_subtotal" value="<?= $formatMoney($subtotalMostrar) ?>" class="field-input mono money-editable" style="font-size:16px; font-weight:700;" oninput="recalcularTotalesGlobal()">
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;" id="row_condicion_alicuota">
                        <div class="field-group" id="col_condicion">
                            <label class="field-label">
                                <span>CONDICIÓN</span>
                            </label>
                            <select id="tot_iva_condicion" class="field-input" onchange="recalcularTotalesGlobal()">
                                <option value="Consumidor final" <?= !$esPlusIva ? 'selected' : '' ?>>Consumidor final</option>
                                <option value="+ IVA" <?= $esPlusIva ? 'selected' : '' ?>>+ IVA</option>
                            </select>
                        </div>

                        <div class="field-group" id="col_alicuota" style="<?= $colAlicuotaStyle ?>">
                            <label class="field-label">
                                <span>ALÍCUOTA IVA</span>
                            </label>
                            <select id="tot_alicuota" class="field-input mono" onchange="recalcularTotalesGlobal()" <?= $esPlusIva ? '' : 'disabled' ?>>
                                <option value="0.21" <?= (abs($alicuotaVal - 0.21) < 0.001) ? 'selected' : '' ?>>21%</option>
                                <option value="0.105" <?= (abs($alicuotaVal - 0.105) < 0.001) ? 'selected' : '' ?>>10.5%</option>
                                <option value="0.00" <?= (abs($alicuotaVal) < 0.001) ? 'selected' : '' ?>>0%</option>
                            </select>
                        </div>

                        <div class="field-group" id="col_descuento_efectivo" style="<?= $colDescuentoStyle ?>">
                            <label class="field-label">
                                <span><?= $esOrigenCotizador ? 'Descuento comercial (%)' : 'Descuento pago en efectivo (%)' ?></span>
                            </label>
                            <input type="number" step="0.5" min="0" max="100" id="tot_descuento_efectivo" value="<?= htmlspecialchars((string)$descEfectivoPorc, ENT_QUOTES) ?>" class="field-input mono" placeholder="0" oninput="recalcularTotalesGlobal()" <?= $mostrarDescuento ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="field-group" style="margin-top:4px;">
                        <div id="row_iva_calculado" style="<?= $rowIvaStyle ?>">
                            <span style="color:var(--text-muted);">IVA CALCULADO:</span>
                            <span class="mono" id="disp_iva" style="font-weight:700; color:var(--brand-primary, #d97706);">
                                <?= $formatMoney((float)($totales['iva_calculado'] ?? 0)) ?>
                            </span>
                        </div>

                        <div id="row_descuento_calculado" style="<?= $rowDescuentoStyle ?>">
                            <span style="color:var(--text-muted);"><?= $esOrigenCotizador ? 'DESCUENTO:' : 'DESCUENTO PAGO EN EFECTIVO:' ?></span>
                            <span class="mono" id="disp_descuento" style="font-weight:700; color:#10b981;">
                                <?= $descEfectivoMonto > 0 ? ('-' . $formatMoney($descEfectivoMonto)) : '$ 0' ?>
                            </span>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 0 4px; border-top:2px solid var(--border-color);">
                            <span style="font-weight:800; font-size:15px; color:var(--text-primary, #0f172a);">TOTAL:</span>
                            <span class="mono" id="disp_total" style="font-size:20px; font-weight:800; color:var(--text-primary, #0f172a);">
                                <?= $formatMoney((float)($totales['total_calculado'] ?? 0)) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <!-- SECCIÓN DISCRETA DE ÍTEMS ELIMINADOS (BORRADO LÓGICO) -->
        <?php
        $itemsEliminados = $presupuesto->getTipologiasEliminadas();
        $cantEliminados = count($itemsEliminados);
        ?>
        <?php if ($cantEliminados > 0): ?>
            <section class="section-panel" style="margin-top: 24px; border: 1px dashed var(--border-strong); background: rgba(15, 23, 42, 0.5);">
                <div class="section-panel-title" style="margin-bottom: 14px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <svg width="18" height="18" fill="none" stroke="#94a3b8" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span style="font-size: 15px; color: var(--text-muted);">Ítems eliminados (<?= $cantEliminados ?>)</span>
                    </div>
                    <span style="font-size: 12px; font-weight: normal; color: var(--text-dim);">No se computan en totales ni se muestran en PDF/impresión</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($itemsEliminados as $idx => $t): ?>
                        <?php
                            $descBreve = $t->tipoAbertura ?? 'Abertura';
                            $dimText = $t->getTextoDimensiones();
                            if (!empty($dimText)) {
                                $descBreve .= ' &bull; ' . htmlspecialchars($dimText, ENT_QUOTES);
                            }
                            if (!empty($t->linea)) {
                                $descBreve .= ' &bull; Línea ' . htmlspecialchars($t->linea, ENT_QUOTES);
                            }
                            if (!empty($t->vidrio)) {
                                $descBreve .= ' &bull; ' . htmlspecialchars($t->vidrio, ENT_QUOTES);
                            }
                        ?>
                        <div class="deleted-item-row" data-idx="<?= $idx ?>" style="display:flex; align-items:center; justify-content:space-between; padding: 10px 16px; background: var(--surface-secondary); border: 1px solid var(--border); border-radius: var(--radius-md); gap: 14px; flex-wrap: wrap;">
                            <input type="hidden" name="tipologia[<?= $idx ?>][eliminado]" value="1">
                            <div style="display:flex; align-items:center; gap: 12px; flex-wrap: wrap;">
                                <span class="tipologia-code-badge" style="opacity: 0.65; background: #475569; font-size: 11.5px; padding: 3px 8px;">
                                    <?= $t->codigo ? 'Tipología ' . htmlspecialchars($formatCodigoPos($t->codigo), ENT_QUOTES) : 'Ítem #' . ($idx + 1) ?>
                                </span>
                                <span style="font-size: 13px; font-weight: 600; color: #94a3b8;">
                                    <?= $descBreve ?>
                                </span>
                                <span class="badge" style="font-size: 11px; opacity: 0.7;">Cant: <?= (int)$t->cantidad ?></span>
                                <span class="badge badge-subtle" style="font-size: 10px; color: #ef4444; border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.08);">Eliminado</span>
                            </div>

                            <div>
                                <?php if (!$isConfirmado): ?>
                                    <button type="button" class="btn btn-secondary" style="padding: 5px 12px; font-size: 12px; font-weight: 600;" onclick="restaurarTipologiaEliminada(<?= $idx ?>)" title="Restaurar este ítem al presupuesto activo">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align:middle; margin-right:4px;"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        Restaurar
                                    </button>
                                <?php else: ?>
                                    <span style="font-size: 11px; color: var(--text-dim);">(Bloqueado por confirmación)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        </fieldset>
    </form>

    <!-- ========================================== -->
    <!-- SECCIÓN INDEPENDIENTE: ARCHIVOS ADJUNTOS PDF -->
    <!-- ========================================== -->
    <section id="seccion-archivos-adjuntos" class="section-panel" style="margin-top: 28px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-lg); padding: 20px 22px; box-shadow: var(--shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(242, 140, 0, 0.12); color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                </div>
                <div>
                    <h2 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">Archivos adjuntos</h2>
                    <p style="margin: 2px 0 0 0; font-size: 12px; color: #64748b;">Fichas PDF exclusivas de este presupuesto (no se incorporan al PDF comercial).</p>
                </div>
            </div>
            <?php if (!$isAnulado && (\App\Core\Auth\Auth::can('presupuestos.editar') || \App\Core\Auth\Auth::isAdmin())): ?>
                <div>
                    <input type="file" id="input_adjunto_pdf" accept="application/pdf,.pdf" multiple style="display: none;">
                    <button type="button" id="btn-subir-ficha-pdf" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; padding: 8px 14px;">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Subir ficha PDF</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div id="adjuntos-lista" style="display: flex; flex-direction: column; gap: 8px;">
            <?php if (empty($adjuntosList)): ?>
                <div id="adjuntos-empty" style="padding: 18px; text-align: center; color: #64748b; font-size: 12.5px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                    No hay fichas PDF adjuntas en este presupuesto.
                </div>
            <?php else: ?>
                <?php foreach ($adjuntosList as $adj): ?>
                    <?php
                        $adjId = (int)$adj['id'];
                        $adjVerUrl = url('/presupuestos/' . urlencode($presupuesto->numero) . '?adjunto=' . $adjId);
                        $adjDescUrl = url('/presupuestos/' . urlencode($presupuesto->numero) . '?adjunto=' . $adjId . '&download=1');
                    ?>
                    <div class="adjunto-item-row" id="adjunto-row-<?= $adjId ?>" data-id="<?= $adjId ?>" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 6px; background: #fee2e2; color: #dc2626; font-size: 10px; font-weight: 800; flex-shrink: 0;">PDF</span>
                            <div style="min-width: 0;">
                                <div style="font-size: 13px; font-weight: 700; color: #0f172a; word-break: break-word;"><?= htmlspecialchars((string)$adj['nombre_original'], ENT_QUOTES) ?></div>
                                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                    <?= htmlspecialchars((string)$adj['tamanio_formateado'], ENT_QUOTES) ?>
                                    <?php if (!empty($adj['created_at'])): ?>
                                        &bull; <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$adj['created_at'])), ENT_QUOTES) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($adj['subido_por'])): ?>
                                        &bull; <?= htmlspecialchars((string)$adj['subido_por'], ENT_QUOTES) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                            <a href="<?= htmlspecialchars($adjVerUrl, ENT_QUOTES) ?>" target="_blank" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">Ver</a>
                            <a href="<?= htmlspecialchars($adjDescUrl, ENT_QUOTES) ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">Descargar</a>
                            <?php if (!$isAnulado && (\App\Core\Auth\Auth::can('presupuestos.editar') || \App\Core\Auth\Auth::isAdmin())): ?>
                                <button type="button" class="btn btn-outline-danger" onclick="eliminarAdjuntoPdf(<?= $adjId ?>, <?= htmlspecialchars(json_encode((string)$adj['nombre_original']), ENT_QUOTES) ?>)" style="padding: 5px 10px; font-size: 12px; color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.35); background: rgba(239, 68, 68, 0.06); border-radius: 6px; cursor: pointer;">Eliminar</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($isConfirmado): ?>
        <?php
            $go = $presupuesto->getGestionOperativa();
            $totalPresupuesto = $presupuesto->getTotalPresupuesto();
            $totalCobrado = $go->calcularTotalCobrado();
            $saldoPendiente = $go->calcularSaldoPendiente($totalPresupuesto);
            $estadoCobranza = $go->getEstadoCobranza($totalPresupuesto);
            $cobrosList = $go->cobros;
        ?>
        <!-- ========================================== -->
        <!-- SECCIÓN DE GESTIÓN DE COBRANZA (CONFIRMADOS) -->
        <!-- ========================================== -->
        <div id="seccion-gestion-cobranza" class="gestion-operativa-wrapper" style="margin-top: 36px;">
            <div class="gestion-header-card" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: var(--radius-lg); padding: 22px; margin-bottom: 24px; box-shadow: var(--shadow-sm);">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #e0f2fe; display: flex; align-items: center; justify-content: center; color: #0284c7; flex-shrink: 0;">
                            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h2 style="margin: 0; font-size: 19px; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">Gestión de Cobranza</h2>
                            <p style="margin: 3px 0 0 0; font-size: 12.5px; color: #64748b;">Seguimiento financiero y registro de cobranzas efectivas del presupuesto confirmado.</p>
                        </div>
                    </div>

                    <?php if ($totalCobrado > 0 && $saldoPendiente > 0): ?>
                        <div>
                            <button type="button" onclick="prepararCobroSaldo(<?= $saldoPendiente ?>)" class="btn btn-primary" style="padding: 8px 18px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: #059669; border-color: #047857; box-shadow: 0 1px 3px rgba(5, 150, 105, 0.25);">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                Cobrar saldo
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- KPI / FINANCIAL SUMMARY GRID -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-top: 20px;">
                    <!-- Total Presupuesto -->
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-md); padding: 16px 18px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);">
                        <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700; display: block;">Total Confirmado</span>
                        <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 5px; font-family: var(--font-mono); letter-spacing: -0.01em;">
                            $ <?= number_format($totalPresupuesto, 2, ',', '.') ?> <span style="font-size: 11px; color: #64748b; font-weight: 500;">ARS</span>
                        </div>
                        <span style="font-size: 11px; color: #64748b; display: block; margin-top: 4px;">Cerrado e inmutable</span>
                    </div>

                    <!-- Total Cobrado -->
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-md); padding: 16px 18px; box-shadow: 0 1px 2px rgba(16, 185, 129, 0.04);">
                        <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #059669; font-weight: 700; display: block;">Total Cobrado</span>
                        <div id="go-display-cobrado" style="font-size: 20px; font-weight: 800; color: #059669; margin-top: 5px; font-family: var(--font-mono); letter-spacing: -0.01em;">
                            $ <?= number_format($totalCobrado, 2, ',', '.') ?> <span style="font-size: 11px; color: #64748b; font-weight: 500;">ARS</span>
                        </div>
                        <span style="font-size: 11px; color: #64748b; display: block; margin-top: 4px;">Cobranza real registrada</span>
                    </div>

                    <!-- Saldo Pendiente -->
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-md); padding: 16px 18px; box-shadow: 0 1px 2px rgba(217, 119, 6, 0.04);">
                        <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #d97706; font-weight: 700; display: block;">Saldo Pendiente</span>
                        <div id="go-display-saldo" style="font-size: 20px; font-weight: 800; color: #d97706; margin-top: 5px; font-family: var(--font-mono); letter-spacing: -0.01em;">
                            $ <?= number_format($saldoPendiente, 2, ',', '.') ?> <span style="font-size: 11px; color: #64748b; font-weight: 500;">ARS</span>
                        </div>
                        <span style="font-size: 11px; color: #64748b; display: block; margin-top: 4px;">Cálculo dinámico automático</span>
                    </div>

                    <!-- Estado de Cobranza Badge -->
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-md); padding: 16px 18px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);">
                        <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700; display: block;">Estado de Cobranza</span>
                        <div id="go-display-estado-cobranza" style="margin-top: 6px;">
                            <?php if (in_array($estadoCobranza, ['cobrado', 'pagado'], true)): ?>
                                <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 700; padding: 4px 10px;">COBRADO</span>
                            <?php elseif ($estadoCobranza === 'parcial'): ?>
                                <span class="badge" style="background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; font-size: 12px; font-weight: 700; padding: 4px 10px;">PARCIAL</span>
                            <?php else: ?>
                                <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; padding: 4px 10px;">SIN COBROS</span>
                            <?php endif; ?>
                        </div>
                        <span id="go-display-cobros-count" style="font-size: 11px; color: #64748b; display: block; margin-top: 6px;">
                            <?= count($cobrosList) ?> <?= count($cobrosList) === 1 ? 'cobro registrado' : 'cobros registrados' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN EXCLUSIVA DE COBROS Y PAGOS PERCIBIDOS -->
            <div style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--shadow-sm);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="margin: 0; font-size: 16.5px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                            <svg width="18" height="18" fill="none" stroke="#10b981" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Cobros y Pagos Percibidos
                        </h3>
                        <p style="margin: 4px 0 0 0; font-size: 12.5px; color: #475569;">
                            Registros manuales de transferencias, cheques o efectivo recibido.
                        </p>
                    </div>

                    <?php if ($totalCobrado > 0 && $saldoPendiente > 0): ?>
                        <button type="button" onclick="prepararCobroSaldo(<?= $saldoPendiente ?>)" class="btn btn-primary" style="padding: 7px 16px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: #059669; border-color: #047857;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Cobrar saldo
                        </button>
                    <?php endif; ?>
                </div>

                <!-- ALERTA INFORMATIVA CONDICIONES WINPROJECT (Gris claro cálido / tenue con alto contraste) -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0284c7; padding: 12px 16px; border-radius: 0 var(--radius-md) var(--radius-md) 0; margin-bottom: 20px; font-size: 12.5px; line-height: 1.45;">
                    <div style="display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap;">
                        <strong style="color: #0f172a; font-weight: 700;">Condición contractual del presupuesto:</strong>
                        <span style="color: #1e293b; font-weight: 600;">
                            <?php if ($condiciones && (!empty($condiciones->anticipo) || !empty($condiciones->saldo))): ?>
                                Anticipo <?= htmlspecialchars($condiciones->anticipo ?? '', ENT_QUOTES) ?> &bull; Saldo <?= htmlspecialchars($condiciones->saldo ?? '', ENT_QUOTES) ?>
                            <?php else: ?>
                                Sin condiciones comerciales detalladas
                            <?php endif; ?>
                        </span>
                    </div>
                    <div style="color: #64748b; font-size: 11.5px; margin-top: 4px;">
                        (Cláusula exclusivamente contractual e informativa de WinProject. No genera cobros ni afecta el saldo pendiente operativo).
                    </div>
                </div>

                <!-- FORMULARIO REGISTRAR COBRO (Fondo suave y claro para que respire y los inputs blancos resalten) -->
                <?php if (\App\Core\Auth\Auth::can('caja.movimientos.crear') || \App\Core\Auth\Auth::can('presupuestos.confirmar') || \App\Core\Auth\Auth::isAdmin()): ?>
                <form id="form-nuevo-cobro" onsubmit="registrarCobro(event)" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-md); padding: 18px 20px; margin-bottom: 24px;">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 7px;">
                        <svg width="15" height="15" fill="none" stroke="#d97706" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Nuevo registro de cobro</span>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Concepto *</label>
                            <select id="cobro_concepto" required style="width: 100%; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 8px 12px; border-radius: 6px; font-size: 12.5px; font-weight: 500;">
                                <option value="anticipo">Anticipo inicial</option>
                                <option value="refuerzo">Refuerzo / Entrega parcial</option>
                                <option value="saldo">Cancelación de saldo</option>
                                <option value="otro">Otro concepto</option>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Importe a cobrar ($ ARS) *</label>
                            <div style="display: flex; align-items: center; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden;">
                                <span style="padding: 8px 0 8px 12px; color: #047857; font-weight: 700; font-size: 13.5px; font-family: var(--font-mono); user-select: none;">$</span>
                                <input type="text" id="cobro_importe" inputmode="decimal" autocomplete="off" required placeholder="0,00" data-max-saldo="<?= htmlspecialchars((string)$saldoPendiente, ENT_QUOTES) ?>" style="width: 100%; border: none; outline: none; background: transparent; color: #047857; font-weight: 700; padding: 8px 12px 8px 6px; font-size: 13.5px; font-family: var(--font-mono);">
                            </div>
                        </div>
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Fecha de cobro *</label>
                            <input type="date" id="cobro_fecha" required value="<?= date('Y-m-d') ?>" style="width: 100%; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 8px 12px; border-radius: 6px; font-size: 12.5px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Medio de pago *</label>
                            <select id="cobro_medio" required style="width: 100%; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 8px 12px; border-radius: 6px; font-size: 12.5px; font-weight: 500;">
                                <option value="transferencia">Transferencia bancaria</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="mercadopago">Mercado Pago</option>
                                <option value="tarjeta">Tarjeta de crédito / débito</option>
                                <option value="cheque">Cheque</option>
                                <option value="otro">Otro medio</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px;">
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Referencia / N° Comprobante</label>
                            <input type="text" id="cobro_referencia" placeholder="Ej. Transf #18239, Chq 90218" style="width: 100%; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 8px 12px; border-radius: 6px; font-size: 12.5px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 11.5px; font-weight: 600; color: #334155; margin-bottom: 5px;">Observación interna</label>
                            <input type="text" id="cobro_observacion" placeholder="Detalle adicional u observación..." style="width: 100%; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 8px 12px; border-radius: 6px; font-size: 12.5px;">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" id="btn-registrar-cobro" class="btn btn-primary" style="padding: 8px 20px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Registrar Cobro
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <!-- TABLA HISTORIAL DE COBROS (Contraste nítido y filas limpias) -->
                <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: var(--radius-md);">
                    <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                        <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <tr style="color: #475569; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; text-align: left;">
                                <th style="padding: 11px 14px;">Fecha</th>
                                <th style="padding: 11px 14px;">Concepto</th>
                                <th style="padding: 11px 14px;">Medio / Ref</th>
                                <th style="padding: 11px 14px; text-align: right;">Importe</th>
                                <th style="padding: 11px 14px; text-align: center; width: 60px;">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="go-tabla-cobros-body" style="background: #ffffff;">
                            <?php if (empty($cobrosList)): ?>
                                <tr id="go-cobros-empty-row">
                                    <td colspan="5" style="padding: 28px; text-align: center; color: #64748b; font-size: 13px;">
                                        No se registran cobros efectuados aún para este presupuesto.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cobrosList as $c): ?>
                                    <?php
                                        $esReversado = method_exists($c, 'esReversado') && $c->esReversado();
                                        $conBadge = match(strtolower($c->concepto)) {
                                            'anticipo' => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
                                            'refuerzo' => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
                                            'saldo'    => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
                                            default    => ['bg' => '#f8fafc', 'color' => '#334155', 'border' => '#cbd5e1'],
                                        };
                                        $trCobroStyle = 'border-bottom: 1px solid #f1f5f9;' . ($esReversado ? ' opacity: 0.6; background: #fef2f2;' : '');
                                        $badgeEstadoStyle = 'background: ' . $conBadge['bg'] . '; color: ' . $conBadge['color'] . '; border: 1px solid ' . $conBadge['border'] . '; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase;';
                                        $tdImporteStyle = 'padding: 11px 14px; text-align: right; font-family: var(--font-mono); font-weight: 700; color: ' . ($esReversado ? '#b91c1c' : '#047857') . '; font-size: 14px;' . ($esReversado ? ' text-decoration: line-through;' : '');
                                    ?>
                                    <tr id="cobro-row-<?= htmlspecialchars($c->id, ENT_QUOTES) ?>" style="<?= $trCobroStyle ?>">
                                        <td style="padding: 11px 14px; font-family: var(--font-mono); font-weight: 600; color: #0f172a;">
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($c->fecha)), ENT_QUOTES) ?>
                                        </td>
                                        <td style="padding: 11px 14px;">
                                            <span style="<?= $badgeEstadoStyle ?>">
                                                <?= htmlspecialchars($c->concepto, ENT_QUOTES) ?>
                                            </span>
                                            <?php if ($esReversado): ?>
                                                <span style="background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; padding: 2px 6px; border-radius: 4px; font-size: 10.5px; font-weight: 700; margin-left: 4px; text-transform: uppercase;">Reversado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 11px 14px;">
                                            <div style="color: #0f172a; font-weight: 600; font-size: 13px; text-transform: capitalize;">
                                                <?= htmlspecialchars($c->medioPago, ENT_QUOTES) ?>
                                            </div>
                                            <?php if (!empty($c->referencia)): ?>
                                                <div style="font-size: 11.5px; color: #334155; font-weight: 500; margin-top: 1px;">Ref: <?= htmlspecialchars($c->referencia, ENT_QUOTES) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($c->observacion)): ?>
                                                <div style="font-size: 11.5px; color: #64748b; font-style: italic; margin-top: 1px;"><?= htmlspecialchars($c->observacion, ENT_QUOTES) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="<?= $tdImporteStyle ?>">
                                            $ <?= number_format($c->importe, 2, ',', '.') ?>
                                        </td>
                                        <td style="padding: 11px 14px; text-align: center;">
                                            <?php if (!$esReversado && (\App\Core\Auth\Auth::can('caja.movimientos.reversar') || \App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin())): ?>
                                            <button type="button" onclick="eliminarCobro('<?= htmlspecialchars($c->id, ENT_QUOTES) ?>')" style="background: transparent; border: none; cursor: pointer; color: #ef4444; padding: 4px 8px; border-radius: 4px; font-size: 16px; font-weight: 700; line-height: 1;" title="Reversar este cobro">
                                                &times;
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- STICKY ACTION BAR -->
<div class="sticky-save-bar">
    <div class="save-bar-info">
        <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:<?= $isAnulado ? '#ef4444' : ($isConfirmado ? '#10b981' : '#f59e0b') ?>;"></span>
        <span>Presupuesto #<strong><?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></strong></span>
        <?php if ($isAnulado): ?>
            <span class="badge" style="background:rgba(239, 68, 68, 0.15); color:#ef4444; border:1px solid rgba(239, 68, 68, 0.3); font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:3px;">ANULADO</span>
            <span style="font-size:11.5px; color:#94a3b8; margin-left:3px;">Modo consulta</span>
        <?php elseif ($isConfirmado): ?>
            <span class="badge" style="background:rgba(16, 185, 129, 0.15); color:#34d399; border:1px solid rgba(16, 185, 129, 0.3); font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:3px;">CONFIRMADO</span>
            <?php if (!empty($presupuesto->fechaAlta)): ?>
                <span style="font-size:11.5px; color:#94a3b8; margin-left:3px;">Alta: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($presupuesto->fechaAlta)), ENT_QUOTES) ?> hs</span>
            <?php endif; ?>
        <?php else: ?>
            <span class="badge" style="background:rgba(245, 158, 11, 0.15); color:#fbbf24; border:1px solid rgba(245, 158, 11, 0.3); font-size:9.5px; font-weight:700; padding:1px 6px; border-radius:3px;">BORRADOR</span>
        <?php endif; ?>
    </div>
    <div class="save-bar-actions">
        <a href="<?= htmlspecialchars($previewUrl, ENT_QUOTES) ?>" class="btn btn-preview" title="Ver vista previa de impresión formal y PDF">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            Vista previa
        </a>
        <?php if ($presupuesto->isBorrador()): ?>
            <?php if ($presupuesto->origen === 'winproject'): ?>
                <button type="button" onclick="restaurarImportado()" class="btn btn-outline-amber" title="Restaura todos los campos y componentes originales leídos del Excel">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Restaurar importados
                </button>
            <?php endif; ?>
            <button type="button" onclick="guardarPresupuesto()" class="btn btn-primary" id="btn-save-sticky">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Guardar cambios
            </button>
            <button type="button" onclick="confirmarAlta()" class="btn btn-confirm" id="btn-confirm-sticky">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Confirmar alta
            </button>
        <?php elseif ($isConfirmado): ?>
            <?php if (\App\Core\Auth\Auth::can('presupuestos.confirmar') || \App\Core\Auth\Auth::can('presupuestos.editar') || \App\Core\Auth\Auth::isAdmin()): ?>
            <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto confirmado a borrador?\nEl presupuesto volverá al estado borrador para permitir su edición y se conservarán todos sus datos.');">
                <?= \App\Core\Security\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary" style="color:var(--brand-primary); border-color:rgba(217,119,6,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Reabrir presupuesto confirmado a borrador">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reabrir</span>
                </button>
            </form>
            <?php endif; ?>
            <?php if (\App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin()): ?>
            <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/anular') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea anular este presupuesto confirmado?\nEl presupuesto pasará al estado ANULADO en modo consulta y se conservarán todos sus datos.');">
                <?= \App\Core\Security\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary" style="color:#ef4444; border-color:rgba(239,68,68,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Anular presupuesto confirmado">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    <span>Anular</span>
                </button>
            </form>
            <?php endif; ?>
        <?php elseif ($isAnulado): ?>
            <?php if (\App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin()): ?>
            <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$presupuesto->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto anulado a borrador?\nEl presupuesto volverá al estado borrador para permitir su edición y se conservarán todos sus datos.');">
                <?= \App\Core\Security\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary" style="color:var(--brand-primary); border-color:rgba(217,119,6,0.3); font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Reabrir presupuesto a borrador">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reabrir</span>
                </button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- TOAST NOTIFICATION -->
<div id="toast">
    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
    <span id="toast-text">Cambios guardados con éxito</span>
</div>

<!-- MODAL PARA AGREGAR ÍTEM MANUAL -->
<div id="modalAgregarItem" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.75); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; border-radius:12px; max-width:640px; width:100%; box-shadow:0 20px 25px -5px rgba(0,0,0,0.3); overflow:hidden; border:1px solid #e2e8f0; animation:fadeIn 0.15s ease-out;">
        <div style="padding:16px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:34px; height:34px; border-radius:8px; background:rgba(217,119,6,0.12); display:flex; align-items:center; justify-content:center; color:var(--brand-primary, #d97706);">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Agregar Ítem al Presupuesto</h3>
                    <p style="margin:2px 0 0 0; font-size:11.5px; color:#64748b;">Selecciona la categoría y completa los datos pertinentes.</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalAgregarItem()" style="background:none; border:none; font-size:22px; line-height:1; color:#94a3b8; cursor:pointer; padding:4px 8px; border-radius:4px;">&times;</button>
        </div>

        <form id="formAgregarItem" onsubmit="guardarNuevoItem(event)" style="padding:20px; max-height:calc(85vh - 120px); overflow-y:auto;">
            <!-- Categoría -->
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">Categoría del Ítem *</label>
                <div style="display:flex; gap:12px; align-items:center;">
                    <select id="m_categoria_item" onchange="cambiarCategoriaItem(this.value)" style="flex:1; height:38px; border:1.5px solid #cbd5e1; border-radius:6px; padding:0 12px; font-size:13.5px; font-weight:600; color:#0f172a; background:#ffffff;">
                        <optgroup label="Tipologías de Aberturas">
                            <option value="Banderola" selected>Banderola</option>
                            <option value="Corrediza">Corrediza</option>
                            <option value="Guillotina">Guillotina</option>
                            <option value="Oscilobatiente">Oscilobatiente</option>
                            <option value="Paño Fijo">Paño Fijo</option>
                            <option value="Postigón">Postigón</option>
                            <option value="Proyectante">Proyectante</option>
                            <option value="Puerta Curva">Puerta Curva</option>
                            <option value="Puerta Recta">Puerta Recta</option>
                            <option value="Rebatible Curva">Rebatible Curva</option>
                            <option value="Rebatible Recta">Rebatible Recta</option>
                        </optgroup>
                        <optgroup label="Otras Categorías">
                            <option value="mosquitero">Mosquitero</option>
                            <option value="vidrio">Vidrio</option>
                            <option value="espejo">Espejo</option>
                            <option value="mampara">Mampara</option>
                            <option value="premarco">Premarco</option>
                            <option value="accesorio">Accesorio</option>
                            <option value="servicio">Servicio</option>
                        </optgroup>
                    </select>
                    <div id="m_esquema_preview_box" style="width:50px; height:38px; display:flex; align-items:center; justify-content:center; border:1px solid #cbd5e1; border-radius:6px; padding:2px; background:#f8fafc; flex-shrink:0;">
                        <img id="m_esquema_preview" src="<?= asset('assets/img/tipologias/Banderola.png') ?>" alt="Esquema" style="max-height:34px; max-width:46px; width:auto; object-fit:contain;" />
                    </div>
                </div>
            </div>

            <!-- Campos Dinámicos según Categoría -->
            <div id="m_campos_container" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
                <!-- Tipo (abertura, mosquitero, vidrio, espejo, premarco) -->
                <div id="grp_m_tipo" style="grid-column: span 2;">
                    <label id="lbl_m_tipo" style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Tipo de Abertura *</label>
                    <input type="text" id="m_tipo" placeholder="ej. Corrediza, Paño fijo, Mosquitero fijo, DVH 4/9/4" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Descripción (accesorio, servicio) -->
                <div id="grp_m_descripcion" style="grid-column: span 2; display:none;">
                    <label id="lbl_m_descripcion" style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Descripción *</label>
                    <input type="text" id="m_descripcion" placeholder="ej. Manija bipunto Módena / Colocación en obra" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Medidas (mm) -->
                <div id="grp_m_medidas" style="grid-column: span 2; display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Ancho (mm) *</label>
                        <input type="text" id="m_ancho" placeholder="ej. 1500" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; font-family:var(--font-mono); color:#0f172a;">
                    </div>
                    <div>
                        <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Alto (mm) *</label>
                        <input type="text" id="m_alto" placeholder="ej. 1200" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; font-family:var(--font-mono); color:#0f172a;">
                    </div>
                </div>

                <!-- Línea (abertura, premarco) -->
                <div id="grp_m_linea">
                    <label id="lbl_m_linea" style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Línea</label>
                    <input type="text" id="m_linea" placeholder="MODENA, A30, etc." style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Color (abertura, mosquitero, premarco) -->
                <div id="grp_m_color">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Color</label>
                    <input type="text" id="m_color" placeholder="BLANCO, NEGRO, etc." style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Vidrio (abertura) -->
                <div id="grp_m_vidrio">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Vidrio</label>
                    <input type="text" id="m_vidrio" placeholder="LAMIN INC 3+3, DVH, etc." style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Hojas (abertura) -->
                <div id="grp_m_hojas">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Cantidad de Hojas</label>
                    <input type="number" min="0" id="m_hojas" placeholder="ej. 2" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; font-family:var(--font-mono); color:#0f172a;">
                </div>

                <!-- Espesor / Composición (vidrio, espejo) -->
                <div id="grp_m_espesor" style="display:none;">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Espesor / Composición</label>
                    <input type="text" id="m_espesor" placeholder="ej. 3+3, 4 mm, 6 mm" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>

                <!-- Terminación / Bisel (espejo) -->
                <div id="grp_m_terminacion" style="display:none;">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Terminación / Bisel</label>
                    <input type="text" id="m_terminacion" placeholder="ej. Pulido perimetral, Bisel 25mm" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:6px; padding:0 10px; font-size:13px; color:#0f172a;">
                </div>
            </div>

            <!-- Observaciones del Ítem -->
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:11.5px; font-weight:600; color:#334155; margin-bottom:4px;">Observaciones del Ítem</label>
                <textarea id="m_observaciones" placeholder="ej. Pulido brillante en los cuatro lados, Medida a verificar en obra..." rows="2" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:12.5px; color:#0f172a; resize:vertical; box-sizing:border-box;"></textarea>
            </div>

            <!-- Cantidad y Precios (Económico) -->
            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-left:3.5px solid var(--brand-primary, #d97706); border-radius:8px; padding:12px; margin-bottom:16px;">
                <div style="font-size:11px; font-weight:800; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Condiciones Económicas del Ítem</div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Cantidad *</label>
                        <input type="number" min="1" id="m_cantidad" value="1" oninput="recalcularModalItem()" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:4px; padding:0 8px; font-size:13.5px; font-family:var(--font-mono); font-weight:700; color:#0f172a;">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Precio Unit. ($) <span style="font-weight:400; color:#64748b;">(opcional)</span></label>
                        <input type="text" inputmode="decimal" id="m_precio_unitario" placeholder="$ 0" oninput="recalcularModalItem()" class="field-input mono money-editable" style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:4px; padding:0 8px; font-size:13.5px; font-family:var(--font-mono); font-weight:700; color:#0f172a;">
                    </div>
                    <div>
                        <label style="display:block; font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Subtotal ($)</label>
                        <input type="text" id="m_precio_total" placeholder="$ 0" readonly style="width:100%; height:34px; border:1px solid #cbd5e1; border-radius:4px; padding:0 8px; font-size:13.5px; font-family:var(--font-mono); font-weight:800; color:var(--brand-primary, #d97706); background:#f1f5f9;">
                    </div>
                </div>
            </div>

            <!-- Botones -->
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="cerrarModalAgregarItem()" class="btn btn-secondary" style="padding:8px 16px; font-size:12.5px; font-weight:600;">Cancelar</button>
                <button type="submit" id="btn_guardar_nuevo_item" class="btn btn-primary" style="padding:8px 20px; font-size:12.5px; font-weight:700;">+ Agregar Ítem</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DE CONFIRMACIÓN REUTILIZABLE -->
<div id="confirmModalOverlay" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div id="confirmModalCard">
        <div class="confirm-modal-header">
            <div id="confirmModalIcon" class="confirm-modal-icon danger"></div>
            <h3 id="confirmModalTitle" class="confirm-modal-title">Confirmar acción</h3>
        </div>
        <div class="confirm-modal-body">
            <p id="confirmModalMessage">¿Está seguro de continuar?</p>
            <div id="confirmModalDetail" class="confirm-modal-detail" style="display:none;"></div>
        </div>
        <div class="confirm-modal-footer">
            <button type="button" class="btn-modal-cancel" id="btnConfirmCancel">Cancelar</button>
            <button type="button" class="btn-modal-confirm danger" id="btnConfirmOk">Confirmar</button>
        </div>
    </div>
</div>

<script>
window.PresupuestoApp = {
    csrfToken: <?= json_encode(\App\Core\Security\Csrf::token()) ?>,
    saveUrl: <?= json_encode($saveUrl) ?>,
    restoreUrl: <?= json_encode($restoreUrl) ?>,
    confirmUrl: <?= json_encode($confirmUrl) ?>,
    reabrirUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '/reabrir')) ?>,
    anularUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '/anular')) ?>,
    eliminarUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '/eliminar')) ?>,
    addItemUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '?action=add_item')) ?>,
    uploadAdjuntoUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '?action=upload_adjunto')) ?>,
    deleteAdjuntoUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '?action=delete_adjunto')) ?>,
    adjuntoBaseUrl: <?= json_encode(url('/presupuestos/' . urlencode($presupuesto->numero))) ?>,
    isConfirmado: <?= json_encode($isConfirmado) ?>,
    isAnulado: <?= json_encode($isAnulado) ?>,
    origen: <?= json_encode($presupuesto->origen) ?>,
    operativaCobroUrl: <?= $isConfirmado ? json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '?action=operativa_cobro')) : 'null' ?>,
    operativaEliminarCobroUrl: <?= $isConfirmado ? json_encode(url('/presupuestos/' . urlencode($presupuesto->numero) . '?action=operativa_eliminar_cobro')) : 'null' ?>,
    saldoPendiente: <?= (float)($saldoPendiente ?? 0.0) ?>,
    tipologiasImgMap: {
        'Banderola': <?= json_encode(asset('assets/img/tipologias/Banderola.png')) ?>,
        'Corrediza': <?= json_encode(asset('assets/img/tipologias/Corrediza.png')) ?>,
        'Guillotina': <?= json_encode(asset('assets/img/tipologias/Guillotina.png')) ?>,
        'Oscilobatiente': <?= json_encode(asset('assets/img/tipologias/Oscilobatiente.png')) ?>,
        'Paño Fijo': <?= json_encode(asset('assets/img/tipologias/Paño Fijo.png')) ?>,
        'Postigón': <?= json_encode(asset('assets/img/tipologias/Postigón.png')) ?>,
        'Proyectante': <?= json_encode(asset('assets/img/tipologias/Proyectante.png')) ?>,
        'Puerta Curva': <?= json_encode(asset('assets/img/tipologias/Puerta Curva.png')) ?>,
        'Puerta Recta': <?= json_encode(asset('assets/img/tipologias/Puerta Recta.png')) ?>,
        'Rebatible Curva': <?= json_encode(asset('assets/img/tipologias/Rebatible Curva.png')) ?>,
        'Rebatible Recta': <?= json_encode(asset('assets/img/tipologias/Rebatible Recta.png')) ?>
    },
    svgImgMap: {
        'mosquitero': <?= json_encode(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'img/mosquitero.svg')) ?>,
        'vidrio': <?= json_encode(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'img/vidrio.svg')) ?>,
        'espejo': <?= json_encode(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'img/espejo.svg')) ?>,
        'premarco': <?= json_encode(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'img/premarco.svg')) ?>
    }
};
if (!window.CSRF_TOKEN) {
    window.CSRF_TOKEN = window.PresupuestoApp.csrfToken;
}
// Alias retrocompatible
window.MuranoPresupuesto = window.PresupuestoApp;

// Constantes globales para el script presupuestos.js
const SAVE_URL = window.PresupuestoApp.saveUrl;
const RESTORE_URL = window.PresupuestoApp.restoreUrl;
const CONFIRM_URL = window.PresupuestoApp.confirmUrl;
const REABRIR_URL = window.PresupuestoApp.reabrirUrl;
const ANULAR_URL = window.PresupuestoApp.anularUrl;
const ELIMINAR_URL = window.PresupuestoApp.eliminarUrl;
const ADD_ITEM_URL = window.PresupuestoApp.addItemUrl;
const IS_CONFIRMADO = window.PresupuestoApp.isConfirmado;
const IS_ANULADO = window.PresupuestoApp.isAnulado;
const OPERATIVA_COBRO_URL = window.PresupuestoApp.operativaCobroUrl;
const OPERATIVA_ELIMINAR_COBRO_URL = window.PresupuestoApp.operativaEliminarCobroUrl;
let saldoPendienteActual = window.PresupuestoApp.saldoPendiente;
</script>
<script src="<?= htmlspecialchars(\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'js/presupuestos.js'), ENT_QUOTES) ?>?v=<?= filemtime(dirname(__DIR__) . '/Assets/js/presupuestos.js') ?>"></script>
