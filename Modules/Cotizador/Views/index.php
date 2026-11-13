<?php

declare(strict_types=1);

use App\Core\Security\Csrf;

/** @var array<string, array<string, array<string, mixed>>> $mapaTarifas */
/** @var array<string, mixed>|null $cotizacionEditando */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */
/** @var bool $puedeCrear */
/** @var bool $puedeEditar */
/** @var bool $puedePrecios */

$token = Csrf::token();
$editando = !empty($cotizacionEditando);

$condicionActual = (string)($cotizacionEditando['iva_condicion'] ?? 'Consumidor final');
$esPlusIva = ($condicionActual === '+ IVA' || stripos($condicionActual, '+ iva') !== false || stripos($condicionActual, '+iva') !== false);
$rawAlic = $cotizacionEditando['alicuota_iva'] ?? null;
$alicuotaVal = ($rawAlic !== null && $rawAlic !== '' && is_numeric($rawAlic)) ? (float)$rawAlic : 0.21;
?>

<div class="cotizador-container" id="cotizadorApp">
    <!-- ENCABEZADO SUPERIOR ESTILO REFERENCIA -->
    <div class="cotizador-header-bar">
        <div class="cotizador-header-left">
            <div class="brand-block">
                <div class="brand-title-row">
                    <span class="brand-main"><?= htmlspecialchars((string)company('nombre_comercial', 'Murano'), ENT_QUOTES) ?><span class="brand-accent">V2</span></span>
                </div>
                <span class="brand-subtitle"><?= htmlspecialchars((string)company('rubro_o_lema', 'SISTEMA PARA CARPINTERÍA DE ALUMINIO Y VIDRIOS'), ENT_QUOTES) ?></span>
            </div>

            <div class="header-divider"></div>

            <div class="page-title-block">
                <div class="page-title-row">
                    <h1 class="page-title">Cotizador &bull; Mostrador</h1>
                    <?php if ($editando): ?>
                        <span class="pill-badge pill-badge-orange">
                            MODIFICANDO <?= htmlspecialchars((string)$cotizacionEditando['numero'], ENT_QUOTES) ?>
                        </span>
                    <?php else: ?>
                        <span class="pill-badge pill-badge-orange">NUEVA COTIZACIÓN</span>
                    <?php endif; ?>
                </div>
                <p class="page-subtitle">
                    Cálculo instantáneo y determinista de ventanas, vidrios, espejos, mosquiteros y mamparas con tarifas independientes.
                </p>
            </div>
        </div>

        <div class="cotizador-header-actions">
            <a href="<?= url('/cotizador/historial') ?>" class="btn-pill-light">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                </svg>
                <span>Historial de Cotizaciones</span>
            </a>
            <?php if ($puedePrecios): ?>
                <a href="<?= url('/cotizador/precios') ?>" class="btn-pill-light">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Configuración de Precios</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #6ee7b7; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <strong>¡Éxito!</strong> <?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <strong>Error:</strong> <?= htmlspecialchars($flashError, ENT_QUOTES) ?>
        </div>
    <?php endif; ?>

    <!-- SECTORES PRINCIPALES EN GRID RESPONSIVE -->
    <div class="cotizador-main-grid">

        <!-- COLUMNA IZQUIERDA: SECTOR A (Familias) + SECTOR B (Configuración) -->
        <div class="cotizador-left-col">

            <!-- SECTOR A: SELECCIÓN DE FAMILIA DE PRODUCTO -->
            <div class="cotizador-card" style="margin-bottom: 18px;">
                <div class="cotizador-card-header">
                    <span class="sector-badge">SECTOR A</span>
                    <h2 class="cotizador-card-title">Selección de Producto</h2>
                </div>

                <div class="family-buttons-grid">
                    <button type="button" class="family-btn active" data-family="ventana">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/ventana.jpg') ?>" alt="Ventanas" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Ventanas</strong>
                            <small>Coeficientes B / A</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>

                    <button type="button" class="family-btn" data-family="vidrio">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/vidrios.jpg') ?>" alt="Vidrios" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Vidrios</strong>
                            <small>Precio por m²</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>

                    <button type="button" class="family-btn" data-family="espejo">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/espejo.jpg') ?>" alt="Espejos" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Espejos</strong>
                            <small>m² + Opcionales</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>

                    <button type="button" class="family-btn" data-family="mosquitero">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/mosquitero.jpg') ?>" alt="Mosquiteros" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Mosquiteros</strong>
                            <small>Perfil + Tela</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>

                    <button type="button" class="family-btn" data-family="mampara">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/mampara.jpg') ?>" alt="Mamparas" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Mamparas</strong>
                            <small>Precio fijo</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>

                    <button type="button" class="family-btn" data-family="servicio">
                        <div class="family-thumb">
                            <img src="<?= asset('module-assets/Cotizador/img/familias/servicios.jpg') ?>" alt="Servicios" class="family-thumb-img">
                        </div>
                        <div class="family-text">
                            <strong>Servicios</strong>
                            <small>Flete y colocación</small>
                        </div>
                        <span class="active-check-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </button>
                </div>
            </div>

            <!-- SECTOR B: CONFIGURACIÓN Y MEDIDAS DEL ÍTEM -->
            <div class="cotizador-card">
                <div class="cotizador-card-header">
                    <span class="sector-badge">SECTOR B</span>
                    <h2 class="cotizador-card-title" id="sectorBTitle">Configuración de Ventana</h2>
                </div>

                <form id="formConfigItem" onsubmit="return false;">

                    <!-- FORMULARIO VENTANA -->
                    <div class="family-form-panel" id="panel-ventana">
                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="v_linea">LÍNEA DE ALUMINIO <span class="req">*</span></label>
                                <select id="v_linea" class="form-control">
                                    <?php foreach ($mapaTarifas['aluminio'] ?? [] as $t): ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>" <?= $t['codigo'] === 'modena' ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="v_tipologia">TIPOLOGÍA <span class="req">*</span></label>
                                <select id="v_tipologia" class="form-control">
                                    <?php 
                                    $catTips = $mapaTarifas['catalogo_tipologias'] ?? \App\Modules\Cotizador\Services\CotizadorCoeficientesService::CATALOGO_TIPOLOGIAS;
                                    foreach ($catTips as $codTip => $tip): 
                                    ?>
                                        <option value="<?= htmlspecialchars((string)$codTip, ENT_QUOTES) ?>" <?= $codTip === 'corrediza' ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string)$tip['nombre'], ENT_QUOTES) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="v_vidrio">TIPO DE VIDRIO <span class="req">*</span></label>
                                <select id="v_vidrio" class="form-control">
                                    <?php 
                                    $vidriosVentana = array_filter($mapaTarifas['vidrio'] ?? [], function($t) {
                                        return \App\Modules\Cotizador\Services\CotizadorTarifasService::tieneUso($t['parametros_json'] ?? null, 'ventana');
                                    });
                                    $selectedVSet = false;
                                    foreach ($vidriosVentana as $t): 
                                        $isSelected = (!$selectedVSet && ($t['codigo'] === 'dvh_standard' || $t['codigo'] === 'float_4_mm_ventana'));
                                        if ($isSelected) { $selectedVSet = true; }
                                    ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="v_ancho">ANCHO (BASE MM) <span class="req">*</span></label>
                                <input type="number" id="v_ancho" class="form-control" value="1200" min="100" max="6000" step="10" placeholder="Ej: 1200">
                                <div class="dim-hint"><span id="v_ancho_m">1,20</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="v_alto">ALTO (MM) <span class="req">*</span></label>
                                <input type="number" id="v_alto" class="form-control" value="1100" min="100" max="4000" step="10" placeholder="Ej: 1100">
                                <div class="dim-hint"><span id="v_alto_m">1,10</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="v_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="v_cantidad" class="form-control" value="1" min="1" max="999" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- FORMULARIO VIDRIO -->
                    <div class="family-form-panel" id="panel-vidrio" style="display:none;">
                        <div class="form-row-1">
                            <div class="form-group">
                                <label class="form-label" for="vd_tipo">VARIANTE DE VIDRIO <span class="req">*</span></label>
                                <select id="vd_tipo" class="form-control">
                                    <?php 
                                    $vidriosDirecta = array_filter($mapaTarifas['vidrio'] ?? [], function($t) {
                                        return \App\Modules\Cotizador\Services\CotizadorTarifasService::tieneUso($t['parametros_json'] ?? null, 'individual');
                                    });
                                    $selectedDSet = false;
                                    foreach ($vidriosDirecta as $t): 
                                        $isSelected = (!$selectedDSet && $t['codigo'] === 'float_4');
                                        if ($isSelected) { $selectedDSet = true; }
                                    ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?><?php if (!empty($esAdmin) && isset($t['precio_unitario'])): ?> (<?= number_format((float)$t['precio_unitario'], 2, ',', '.') ?> $/m²)<?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="vd_ancho">ANCHO (BASE MM) <span class="req">*</span></label>
                                <input type="number" id="vd_ancho" class="form-control" value="1000" min="50" max="5000" step="10" placeholder="Ej: 1000">
                                <div class="dim-hint"><span id="vd_ancho_m">1,00</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="vd_alto">ALTO (MM) <span class="req">*</span></label>
                                <input type="number" id="vd_alto" class="form-control" value="1000" min="50" max="4000" step="10" placeholder="Ej: 1000">
                                <div class="dim-hint"><span id="vd_alto_m">1,00</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="vd_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="vd_cantidad" class="form-control" value="1" min="1" max="999" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- FORMULARIO ESPEJO -->
                    <div class="family-form-panel" id="panel-espejo" style="display:none;">
                        <!-- FILA 1: ESPESOR / VARIANTE DE ESPEJO (ANCHO COMPLETO) -->
                        <div class="form-row-1">
                            <div class="form-group">
                                <label class="form-label" for="esp_espesor">ESPESOR / VARIANTE DE ESPEJO <span class="req">*</span></label>
                                <select id="esp_espesor" class="form-control">
                                    <?php foreach ($mapaTarifas['espejo'] ?? [] as $t): ?>
                                        <?php if ($t['unidad_medida'] === 'm2' && !str_contains((string)$t['codigo'], 'pulido') && !str_contains((string)$t['codigo'], 'biselado') && !str_contains((string)$t['codigo'], 'marco')): ?>
                                            <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>">
                                                <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?><?php if (!empty($esAdmin) && isset($t['precio_unitario'])): ?> (<?= number_format((float)$t['precio_unitario'], 2, ',', '.') ?> $/m²)<?php endif; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- FILA 2: TERMINACIONES DE BORDES (TRES CHECKBOXES ALINEADOS) -->
                        <div class="form-row-1">
                            <div class="form-group">
                                <label class="form-label">TERMINACIONES DE BORDES</label>
                                <div style="display:flex; gap:20px; align-items:center; min-height:38px; flex-wrap:wrap;">
                                    <label class="custom-checkbox">
                                        <input type="checkbox" id="esp_pulido">
                                        <span>Pulido perimetral</span>
                                    </label>
                                    <label class="custom-checkbox">
                                        <input type="checkbox" id="esp_biselado">
                                        <span>Biselado</span>
                                    </label>
                                    <label class="custom-checkbox">
                                        <input type="checkbox" id="esp_marco">
                                        <span>Marco perimetral</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="esp_ancho">ANCHO (BASE MM) <span class="req">*</span></label>
                                <input type="number" id="esp_ancho" class="form-control" value="800" min="50" max="4000" step="10" placeholder="Ej: 800">
                                <div class="dim-hint"><span id="esp_ancho_m">0,80</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="esp_alto">ALTO (MM) <span class="req">*</span></label>
                                <input type="number" id="esp_alto" class="form-control" value="600" min="50" max="3000" step="10" placeholder="Ej: 600">
                                <div class="dim-hint"><span id="esp_alto_m">0,60</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="esp_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="esp_cantidad" class="form-control" value="1" min="1" max="999" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- FORMULARIO MOSQUITERO -->
                    <div class="family-form-panel" id="panel-mosquitero" style="display:none;">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label class="form-label" for="mosq_perfil">PERFIL PERIMETRAL <span class="req">*</span></label>
                                <select id="mosq_perfil" class="form-control">
                                    <?php
                                    $perfiles = array_filter($mapaTarifas['mosquitero'] ?? [], function ($t) {
                                        return $t['unidad_medida'] === 'ml' || str_contains((string)$t['codigo'], 'perfil');
                                    });
                                    if (empty($perfiles)) {
                                        $perfiles = $mapaTarifas['mosquitero'] ?? [];
                                    }
                                    foreach ($perfiles as $t): ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>">
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?><?php if (!empty($esAdmin) && isset($t['precio_unitario'])): ?> (<?= number_format((float)$t['precio_unitario'], 2, ',', '.') ?> $/ml)<?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="mosq_tela">TELA MOSQUITERA <span class="req">*</span></label>
                                <select id="mosq_tela" class="form-control">
                                    <?php
                                    $telas = array_filter($mapaTarifas['mosquitero'] ?? [], function ($t) {
                                        return $t['unidad_medida'] === 'm2' || str_contains((string)$t['codigo'], 'tela');
                                    });
                                    if (empty($telas)) {
                                        $telas = $mapaTarifas['mosquitero'] ?? [];
                                    }
                                    foreach ($telas as $t): ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>">
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?><?php if (!empty($esAdmin) && isset($t['precio_unitario'])): ?> (<?= number_format((float)$t['precio_unitario'], 2, ',', '.') ?> $/m²)<?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="mosq_ancho">ANCHO (BASE MM) <span class="req">*</span></label>
                                <input type="number" id="mosq_ancho" class="form-control" value="1000" min="100" max="3000" step="10" placeholder="Ej: 1000">
                                <div class="dim-hint"><span id="mosq_ancho_m">1,00</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="mosq_alto">ALTO (MM) <span class="req">*</span></label>
                                <input type="number" id="mosq_alto" class="form-control" value="1000" min="100" max="3000" step="10" placeholder="Ej: 1000">
                                <div class="dim-hint"><span id="mosq_alto_m">1,00</span> m</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="mosq_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="mosq_cantidad" class="form-control" value="1" min="1" max="999" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- FORMULARIO MAMPARA -->
                    <div class="family-form-panel" id="panel-mampara" style="display:none;">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label class="form-label" for="mam_modelo">MODELO DE MAMPARA <span class="req">*</span></label>
                                <select id="mam_modelo" class="form-control">
                                    <?php foreach ($mapaTarifas['mampara'] ?? [] as $t):
                                        $params = !empty($t['parametros_json']) ? json_decode((string)$t['parametros_json'], true) : [];
                                        $img = $params['imagen_tipologia'] ?? '';
                                    ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>" data-img="<?= htmlspecialchars((string)$img, ENT_QUOTES) ?>">
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?> ($ <?= number_format((float)$t['precio_unitario'], 2, ',', '.') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="mam_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="mam_cantidad" class="form-control" value="1" min="1" max="99" step="1">
                            </div>
                        </div>
                        <div id="mam_preview_tipologia" style="margin-top: 10px; display: none; text-align: left;">
                            <img id="mam_img_preview" src="" alt="Tipología de Mampara" style="max-height: 110px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.15); padding: 4px; background: rgba(15,23,42,0.8);">
                        </div>
                    </div>

                    <!-- FORMULARIO SERVICIOS -->
                    <div class="family-form-panel" id="panel-servicio" style="display:none;">
                        <div class="form-row-3">
                            <div class="form-group">
                                <label class="form-label" for="serv_tipo">SERVICIO ADICIONAL <span class="req">*</span></label>
                                <select id="serv_tipo" class="form-control">
                                    <?php foreach ($mapaTarifas['servicio'] ?? [] as $t): ?>
                                        <option value="<?= htmlspecialchars((string)$t['codigo'], ENT_QUOTES) ?>" data-precio="<?= (float)$t['precio_unitario'] ?>">
                                            <?= htmlspecialchars((string)$t['nombre'], ENT_QUOTES) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="serv_precio">PRECIO UNITARIO ($) <span class="req">*</span></label>
                                <input type="number" id="serv_precio" class="form-control" min="0" step="0.01" placeholder="Tarifa fija">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="serv_cantidad">CANTIDAD <span class="req">*</span></label>
                                <input type="number" id="serv_cantidad" class="form-control" value="1" min="1" max="999" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- PREVIEW EN VIVO Y CÁLCULO REACTIVO -->
                    <div class="calc-preview-box" id="calcPreviewBox">
                        <div class="preview-metrics">
                            <div class="metric-chip" id="chipDim">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                    <path d="M3 12h18M12 3v18" />
                                </svg>
                                <span class="metric-label">Medidas:</span>
                                <strong id="lblDim">1,20 &times; 1,10 m</strong>
                            </div>
                            <div class="metric-chip" id="chipSuperficie">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                                <span class="metric-label">Superficie:</span>
                                <strong id="lblSuperficie">1,32 m²</strong>
                            </div>
                            <div class="metric-chip" id="chipPerimetro" style="display:none;">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                </svg>
                                <span class="metric-label">Perímetro:</span>
                                <strong id="lblPerimetro">4,60 m</strong>
                            </div>
                            <?php if (!empty($esAdmin)): ?>
                                <div class="metric-chip" id="chipKg">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                    <span class="metric-label">Kg estimados:</span>
                                    <strong id="lblKg">12,43 kg</strong>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- DESGLOSE COMERCIAL DE ESPEJO (Sector B) -->
                        <div class="espejo-breakdown-box" id="espejoBreakdown" style="display:none;">
                            <div class="espejo-breakdown-header">
                                <span class="espejo-breakdown-title">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    Cómputo Comercial de Espejo
                                </span>
                            </div>
                            <div class="espejo-breakdown-list">
                                <div class="espejo-breakdown-row" id="rowEspBase">
                                    <span class="esp-item-name">Espejo:</span>
                                    <span class="esp-item-calc" id="lblEspBaseFormula">0,48 m² × $45.000</span>
                                    <strong class="esp-item-total" id="lblEspBaseTotal">$21.600</strong>
                                </div>
                                <div class="espejo-breakdown-row" id="rowEspPulido" style="display:none;">
                                    <span class="esp-item-name">Pulido perimetral:</span>
                                    <span class="esp-item-calc" id="lblEspPulidoFormula">2,80 ml × $4.500</span>
                                    <strong class="esp-item-total" id="lblEspPulidoTotal">$12.600</strong>
                                </div>
                                <div class="espejo-breakdown-row" id="rowEspBiselado" style="display:none;">
                                    <span class="esp-item-name">Biselado:</span>
                                    <span class="esp-item-calc" id="lblEspBiseladoFormula">2,80 ml × $6.500</span>
                                    <strong class="esp-item-total" id="lblEspBiseladoTotal">$18.200</strong>
                                </div>
                                <div class="espejo-breakdown-row" id="rowEspMarco" style="display:none;">
                                    <span class="esp-item-name">Marco perimetral:</span>
                                    <span class="esp-item-calc" id="lblEspMarcoFormula">2,80 ml × $8.500</span>
                                    <strong class="esp-item-total" id="lblEspMarcoTotal">$23.800</strong>
                                </div>
                            </div>
                        </div>

                        <div class="preview-pricing">
                            <?php if (!empty($esAdmin)): ?>
                                <div class="pricing-breakdown" id="pricingBreakdown">
                                    <div class="breakdown-item">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="icon-breakdown">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                        </svg>
                                        <span>Aluminio:</span> <strong id="lblSubAlum">$0</strong>
                                    </div>
                                    <div class="breakdown-item">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="icon-breakdown">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                        </svg>
                                        <span>Vidrio:</span> <strong id="lblSubVidrio">$0</strong>
                                    </div>
                                </div>
                                <div class="breakdown-v-divider"></div>
                            <?php endif; ?>
                            <div class="pricing-total-wrap">
                                <span class="pricing-sub-label">Precio Unitario: <span id="lblPrecioUnitario" style="font-weight:700;">$0</span></span>
                                <div class="pricing-subtotal-block">
                                    <span class="subtotal-title">Subtotal Ítem:</span>
                                    <span class="subtotal-val" id="lblSubtotalItem">$0</span>
                                </div>
                            </div>
                        </div>

                        <div id="previewError" class="preview-error-msg" style="display:none;"></div>
                    </div>

                    <!-- BOTÓN AGREGAR -->
                    <div class="form-actions-row">
                        <button type="button" id="btnAgregarItem" class="btn-add-item-full">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Agregar Ítem a la Cotización
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- COLUMNA DERECHA: SECTOR C (Resumen, Cliente, Totales y Guardado) -->
        <div class="cotizador-right-col">
            <div class="cotizador-card summary-card">
                <div class="cotizador-card-header" style="justify-content:space-between;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span class="sector-badge">SECTOR C</span>
                        <h2 class="cotizador-card-title">Resumen de Cotización</h2>
                    </div>
                    <span class="badge-count-pill" id="badgeItemCount">
                        0 PRODUCTOS
                    </span>
                </div>

                <!-- CLIENTE DE LA COTIZACIÓN -->
                <div class="cliente-section">
                    <div class="section-sub-header">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <svg width="16" height="16" fill="none" stroke="#f59e0b" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <strong style="color:#ffffff; font-size:11.5px; letter-spacing:0.5px;">CLIENTE / DESTINATARIO</strong>
                        </div>
                        <small style="color:#94a3b8; font-size:11px;">Buscar registrado o completar datos</small>
                    </div>

                    <div style="position:relative; margin-bottom:8px;">
                        <input type="text" id="inputBuscarCliente" class="form-control" placeholder="🔍 Buscar cliente registrado (nombre, CUIT, tel)..." autocomplete="off">
                        <div id="clientesDropdown" class="clientes-autocomplete-dropdown" style="display:none;"></div>
                    </div>

                    <!-- BADGE INDICADOR DE CLIENTE VINCULADO -->
                    <div id="clienteRegistradoBadge" style="display:<?= !empty($cotizacionEditando['cliente_id']) ? 'flex' : 'none' ?>; align-items:center; justify-content:space-between; background:rgba(59,130,246,0.12); border:1px solid rgba(59,130,246,0.3); border-radius:6px; padding:4px 8px; margin-bottom:8px; font-size:11px; color:#93c5fd;">
                        <span><strong id="badgeClienteRegistradoNombre"><?= !empty($cotizacionEditando['cliente_id']) ? 'Cliente registrado: ' . htmlspecialchars((string)$cotizacionEditando['cliente_nombre'], ENT_QUOTES) : 'Cliente registrado' ?></strong></span>
                        <button type="button" id="btnDesvincularCliente" style="background:none; border:none; color:#f87171; cursor:pointer; font-size:11px; font-weight:700;">✕ Desvincular</button>
                    </div>

                    <div class="form-row-2" style="gap:8px; margin-bottom:8px;">
                        <input type="text" id="cli_nombre" class="form-control" placeholder="Nombre / Razón Social" value="<?= htmlspecialchars((string)($cotizacionEditando['cliente_nombre'] ?? ''), ENT_QUOTES) ?>">
                        <input type="text" id="cli_telefono" class="form-control" placeholder="Teléfono / WhatsApp" value="<?= htmlspecialchars((string)($cotizacionEditando['cliente_telefono'] ?? ''), ENT_QUOTES) ?>">
                    </div>
                    <div class="form-row-2" style="gap:8px; margin-bottom:8px;">
                        <input type="text" id="cli_email" class="form-control" placeholder="Email (opcional)" value="<?= htmlspecialchars((string)($cotizacionEditando['cliente_email'] ?? ''), ENT_QUOTES) ?>">
                        <input type="text" id="cli_cuit_dni" class="form-control" placeholder="CUIT / DNI (opcional)" value="<?= htmlspecialchars((string)($cotizacionEditando['cliente_cuit_dni'] ?? ''), ENT_QUOTES) ?>">
                    </div>
                    <div>
                        <input type="text" id="cli_direccion" class="form-control" placeholder="Dirección / Localidad (opcional)" value="<?= htmlspecialchars((string)($cotizacionEditando['cliente_direccion'] ?? ''), ENT_QUOTES) ?>">
                    </div>
                    <input type="hidden" id="cli_id" value="<?= !empty($cotizacionEditando['cliente_id']) ? (int)$cotizacionEditando['cliente_id'] : '' ?>">
                    <input type="hidden" id="cotizacion_id" value="<?= !empty($cotizacionEditando['id']) ? (int)$cotizacionEditando['id'] : '' ?>">
                </div>

                <!-- TABLA DE ÍTEMS AGREGADOS -->
                <div class="items-list-container">
                    <table class="table-items-summary" id="tablaItemsCotizacion">
                        <thead>
                            <tr>
                                <th style="width:28px;">#</th>
                                <th>DESCRIPCIÓN</th>
                                <th style="width:70px; text-align:center;">CANT</th>
                                <th style="width:95px; text-align:right;">UNITARIO</th>
                                <th style="width:95px; text-align:right;">SUBTOTAL</th>
                                <th style="width:34px; text-align:center;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyItemsCotizacion">
                            <!-- Filas inyectadas dinámicamente -->
                        </tbody>
                    </table>

                    <div id="emptyItemsNotice" class="empty-items-notice">
                        <svg width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="color:#475569; margin-bottom:8px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <p style="margin:0; font-size:13px; color:#94a3b8;">No hay productos agregados todavía.</p>
                        <small style="color:#64748b;">Seleccione una familia en el Sector A y presione "Agregar Ítem".</small>
                    </div>
                </div>

                <!-- CONDICIÓN FISCAL, ALÍCUOTA Y DESCUENTO -->
                <div class="fiscal-discount-row">
                    <div class="fiscal-condition-box">
                        <div class="section-sub-header-mini">
                            <svg width="15" height="15" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <label class="form-label-mini" for="resumenCondicionIva">CONDICIÓN FISCAL (IVA)</label>
                        </div>
                        <select id="resumenCondicionIva" class="form-control form-control-sm">
                            <option value="Consumidor final" <?= !$esPlusIva ? 'selected' : '' ?>>Consumidor final (0%)</option>
                            <option value="+ IVA" <?= $esPlusIva ? 'selected' : '' ?>>+ IVA</option>
                        </select>
                        <div id="containerAlicuotaIva" style="<?= $esPlusIva ? 'margin-top:6px;' : 'display:none; margin-top:6px;' ?>">
                            <select id="resumenAlicuotaIva" class="form-control form-control-sm mono">
                                <option value="0.21" <?= (abs($alicuotaVal - 0.21) < 0.001) ? 'selected' : '' ?>>21%</option>
                                <option value="0.105" <?= (abs($alicuotaVal - 0.105) < 0.001) ? 'selected' : '' ?>>10.5%</option>
                                <option value="0.00" <?= (abs($alicuotaVal) < 0.001) ? 'selected' : '' ?>>0%</option>
                            </select>
                        </div>
                    </div>

                    <div class="subtotal-discount-box">
                        <div class="tot-row-sub">
                            <span>Subtotal Productos:</span>
                            <strong id="lblResumenSubtotal">$0</strong>
                        </div>
                        <div class="tot-row-sub" style="align-items:center;">
                            <span>Descuento General:</span>
                            <div style="display:inline-flex; align-items:center; gap:4px;">
                                <input type="number" id="inputDescuentoPorc" class="form-control form-control-sm" min="0" max="100" step="0.5" value="<?= htmlspecialchars((string)($cotizacionEditando['descuento_porcentaje'] ?? '0'), ENT_QUOTES) ?>" style="width:54px; text-align:center; padding:2px 4px; height:28px;">
                                <span style="font-size:12px; color:#cbd5e1;">%</span>
                                <span id="lblResumenDescuento" style="color:#ef4444; font-weight:700; margin-left:6px;">-$0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="rowResumenBaseImponible" style="display:none; padding: 4px 12px; font-size:12px; color:#cbd5e1;">
                    <span>Base Imponible:</span>
                    <strong id="lblResumenBaseImponible" style="float:right;">$0</strong>
                </div>

                <div id="rowResumenIva" style="<?= $esPlusIva ? 'display:flex;' : 'display:none;' ?> justify-content:space-between; padding: 4px 12px; font-size:12px; color:#f59e0b; margin-bottom:8px;">
                    <span>IVA Calculado (<span id="lblResumenAlicuotaPorc"><?= (float)($alicuotaVal * 100) ?></span>%):</span>
                    <strong id="lblResumenIva">$0</strong>
                </div>

                <!-- TOTAL COTIZACIÓN HIGHLIGHT BANNER -->
                <div class="total-highlight-banner">
                    <span class="total-label">TOTAL COTIZACIÓN:</span>
                    <strong id="lblResumenTotal" class="total-amount">$0</strong>
                </div>

                <!-- OBSERVACIONES Y NOTAS -->
                <div class="obs-validity-box">
                    <div class="section-sub-header-mini">
                        <svg width="15" height="15" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <label class="form-label-mini" for="inputObservaciones">OBSERVACIONES / NOTAS PARA MOSTRADOR</label>
                    </div>
                    <input type="text" id="inputObservaciones" class="form-control" placeholder="Ej: Entrega pactada en 10 días, incluye colocación" value="<?= htmlspecialchars((string)($cotizacionEditando['observaciones'] ?? ''), ENT_QUOTES) ?>">

                    <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:12px; color:#94a3b8;">Validez comercial:</span>
                        <div style="display:inline-flex; align-items:center; gap:6px;">
                            <input type="number" id="inputValidezDias" class="form-control form-control-sm" min="1" max="90" value="<?= (int)($cotizacionEditando['validez_dias'] ?? 7) ?>" style="width:54px; text-align:center; height:28px;">
                            <span style="font-size:12px; color:#cbd5e1;">días</span>
                        </div>
                    </div>
                </div>

                <!-- BOTONES DE ACCIÓN DE RESUMEN -->
                <div class="summary-actions-grid">
                    <?php if ($puedeCrear || $puedeEditar): ?>
                        <button type="button" id="btnGuardarBorrador" class="btn btn-action-borrador">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Guardar Borrador
                        </button>
                        <button type="button" id="btnGuardarFinal" class="btn btn-action-cotizacion">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Guardar Cotización
                        </button>
                        <button type="button" id="btnEnviarWhatsAppMostrador" class="btn btn-action-whatsapp">
                            <svg width="17" height="17" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z" />
                            </svg>
                            Enviar por WhatsApp
                        </button>
                    <?php endif; ?>
                </div>

                <div style="text-align:center; margin-top:12px;">
                    <button type="button" id="btnReiniciar" class="btn-link" style="color:#94a3b8; font-size:12px; background:none; border:none; cursor:pointer; text-decoration:underline;">
                        Limpiar y empezar nueva cotización
                    </button>
                </div>

            </div>
        </div>

    </div>
</div>

<!-- MODAL UNIFICADA DE ENVÍO POR WHATSAPP -->
<?php
$empresaSlug = (string)company('alias', (string)company('nombre_comercial', 'Murano'));
$empresaNombreLimpio = preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $empresaSlug)[0] ?: 'Murano');
$pdfFileName = !empty($cotizacionEditando['numero'])
    ? 'Cotizacion_' . $empresaNombreLimpio . '_' . $cotizacionEditando['numero'] . '.pdf'
    : 'Cotizacion.pdf';
$pdfDownloadUrl = !empty($cotizacionEditando['id'])
    ? url('/cotizador/' . $cotizacionEditando['id'] . '/pdf?download=1')
    : '#';
$clienteTelefonoWa = (string)($cotizacionEditando['cliente_telefono'] ?? '');
$cotizacionIdWa = (int)($cotizacionEditando['id'] ?? 0);
require __DIR__ . '/partials/modal_whatsapp.php';
?>

<!-- INYECCIÓN SEGURA DE TARIFAS Y DATOS AL FRONTEND -->
<script>
    window.COTIZADOR_DATA = {
        csrfToken: <?= json_encode($token) ?>,
        esAdmin: <?= json_encode((bool)($esAdmin ?? false)) ?>,
        empresaNombre: <?= json_encode((string)company('nombre_comercial', 'Murano Proyectos')) ?>,
        empresaRubro: <?= json_encode((string)company('rubro_o_lema', 'Aberturas de Aluminio y Vidrios')) ?>,
        empresaSlug: <?= json_encode($empresaNombreLimpio) ?>,
        baseUrl: <?= json_encode(url('')) ?>,
        mapaTarifas: <?= json_encode($mapaTarifas, JSON_UNESCAPED_UNICODE) ?>,
        cotizacionEditando: <?= json_encode($cotizacionEditando, JSON_UNESCAPED_UNICODE) ?>,
        urls: {
            calcularApi: <?= json_encode(url('/cotizador/api/calcular')) ?>,
            buscarClientes: <?= json_encode(url('/cotizador/api/clientes')) ?>,
            guardar: <?= json_encode(url('/cotizador/guardar')) ?>,
            historial: <?= json_encode(url('/cotizador/historial')) ?>
        }
    };
</script>