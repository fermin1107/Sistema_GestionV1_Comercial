<?php
declare(strict_types=1);

use App\Core\Security\Csrf;

/** @var array<string, array<int, array<string, mixed>>> $tarifas */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */
/** @var array<string> $flashErrorsList */

$token = Csrf::token();
$activeTab = $activeTab ?? ($_SESSION['cotizador_active_tab'] ?? 'tab-aluminio');
unset($_SESSION['cotizador_active_tab']);
?>

<!-- ENCABEZADO DEL MÓDULO -->
<div class="module-header">
    <div class="module-header-title">
        <div class="module-title-row">
            <h1 class="module-title">Cotizador &bull; Configuración de Precios</h1>
            <span class="badge badge-active">Tarifas Propias</span>
        </div>
        <p class="module-subtitle">
            Administración dinámica de coeficientes de aluminio, vidrios, espejos, mosquiteros, mamparas y servicios de mostrador.
        </p>
    </div>

    <div class="module-actions">
        <a href="<?= url('/cotizador') ?>" class="btn btn-secondary">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Volver al Mostrador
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
        <?php if (!empty($flashErrorsList)): ?>
            <ul style="margin: 8px 0 0 20px; font-size: 13px;">
                <?php foreach ($flashErrorsList as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="cotizador-config-wrapper">
    <!-- PESTAÑAS DE NAVEGACIÓN -->
    <div class="cotizador-tabs">
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-aluminio' ? 'active' : '' ?>" data-tab="tab-aluminio">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            1. Aluminio y Coeficientes
        </button>
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-vidrios' ? 'active' : '' ?>" data-tab="tab-vidrios">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            2. Vidrios (m²)
        </button>
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-espejos' ? 'active' : '' ?>" data-tab="tab-espejos">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            3. Espejos (m²)
        </button>
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-mosquiteros' ? 'active' : '' ?>" data-tab="tab-mosquiteros">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
            4. Mosquiteros
        </button>
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-mamparas' ? 'active' : '' ?>" data-tab="tab-mamparas">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
            5. Mamparas (Precio Fijo)
        </button>
        <button type="button" class="cotizador-tab-btn <?= $activeTab === 'tab-servicios' ? 'active' : '' ?>" data-tab="tab-servicios">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            6. Servicios Adicionales
        </button>
    </div>

    <!-- FORMULARIO CENTRAL DE PERSISTENCIA RÁPIDA -->
    <form method="POST" action="<?= url('/cotizador/precios/guardar') ?>" id="formTarifasCotizador">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
        <input type="hidden" name="active_tab" id="activeTabInput" value="<?= htmlspecialchars($activeTab, ENT_QUOTES) ?>">

        <!-- ========================================== -->
        <!-- PESTAÑA 1: ALUMINIO Y COEFICIENTES         -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-aluminio' ? 'active' : '' ?>" id="tab-aluminio">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="margin-bottom: 24px;">
                    <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 8px;">
                        Configuración Comercial de Aluminio &bull; Precio Único con Índice de Aumento
                    </h3>
                    <p style="font-size: 13px; color: #52627A; margin: 0; line-height: 1.5;">
                        Se define un <strong>Precio base único</strong> para todas las líneas (Herrero, Módena y A30) que incluye aluminio, kit de armado y herrajes. 
                        El <strong>Índice de aumento (%)</strong> permite incrementar porcentualmente la tarifa sin alterar el precio base. 
                        Las tres líneas emplean el mismo <strong>Precio final por kilogramo</strong>, manteniendo coeficientes BASE (B) y ALTURA (A) independientes.
                    </p>
                </div>

                <!-- BLOQUE SUPERIOR: PRECIO BASE, ÍNDICE DE AUMENTO Y PRECIO FINAL CALCULADO -->
                <?php 
                    $pBase = (float)($configAluminio['precio_base'] ?? 0.0);
                    $pIndice = (float)($configAluminio['indice_aumento'] ?? 0.0);
                    $pFinal = round($pBase * (1.0 + ($pIndice / 100.0)), 2);
                ?>
                <div style="background: #F8FAFC; border: 1px solid #D9E1EA; border-radius: 12px; padding: 22px; margin-bottom: 28px;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; align-items: flex-end;">
                        <!-- 1. PRECIO BASE ($/KG) -->
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; color:#344966; margin-bottom:8px;">
                                1. Precio base del aluminio ($/kg) <span style="color:#dc2626;">*</span>
                            </label>
                            <div class="input-money-group">
                                <span class="input-money-prefix">$</span>
                                <input type="number" step="0.01" min="0" 
                                       name="aluminio_precio_base" id="inputAluminioPrecioBase" 
                                       value="<?= $pBase > 0 ? htmlspecialchars((string)$pBase, ENT_QUOTES) : '0' ?>" 
                                       class="input-money-control form-control" required 
                                       style="width:100%; height:46px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:8px; font-size:15px; font-weight:800; color:#17243B; padding-right:12px;">
                            </div>
                            <small style="color:#52627A; font-size:11px; margin-top:4px; display:block;">Valor base único para Herrero, Módena y A30.</small>
                        </div>

                        <!-- 2. ÍNDICE DE AUMENTO (%) -->
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; color:#344966; margin-bottom:8px;">
                                2. Índice de aumento (%) <span style="color:#dc2626;">*</span>
                            </label>
                            <div style="position:relative;">
                                <input type="number" step="0.01" min="0" 
                                       name="aluminio_indice_aumento" id="inputAluminioIndiceAumento" 
                                       value="<?= htmlspecialchars((string)$pIndice, ENT_QUOTES) ?>" 
                                       class="form-control" required 
                                       style="width:100%; height:46px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:8px; font-size:15px; font-weight:800; color:#b45309; padding-right:34px;">
                                <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); font-weight:800; color:#b45309; font-size:15px;">%</span>
                            </div>
                            <small style="color:#52627A; font-size:11px; margin-top:4px; display:block;">Incrementa el precio final sin modificar el precio base.</small>
                        </div>

                        <!-- 3. PRECIO FINAL CALCULADO ($/KG) - READ ONLY -->
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; color:#344966; margin-bottom:8px;">
                                3. Precio final por kilogramo ($/kg)
                            </label>
                            <div style="height:46px; background:rgba(5, 150, 105, 0.08); border:1px solid rgba(5, 150, 105, 0.3); border-radius:8px; display:flex; align-items:center; justify-content:space-between; padding:0 14px;">
                                <span id="lblPrecioFinalAluminio" style="font-size:17px; font-weight:800; color:#047857;">$ <?= number_format($pFinal, 2, ',', '.') ?></span>
                                <span style="font-size:11px; font-weight:700; color:#047857; text-transform:uppercase;">Tarifa aplicada / kg</span>
                            </div>
                            <small style="color:#047857; font-size:11px; margin-top:4px; display:block; font-weight:600;">Precio base &times; (1 + Índice / 100)</small>
                        </div>
                    </div>

                    <div style="text-align: right; margin-top: 16px;">
                        <button type="submit" class="btn btn-secondary" style="padding: 10px 22px; font-size: 13px; font-weight: 700; background:#475569; color:#FFFFFF; border:none; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Guardar Precio Base e Índice de Aumento
                        </button>
                    </div>
                </div>

                <!-- SECCIÓN: COEFICIENTES DE CÁLCULO POR TIPOLOGÍA -->
                <div style="border-top: 2px solid #E2E8F0; padding-top: 22px; margin-top: 10px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom: 20px;">
                        <div>
                            <h4 style="font-size: 15px; font-weight: 800; color: #17243B; margin:0 0 6px 0; text-transform:uppercase; letter-spacing:0.5px;">
                                COEFICIENTES DE CÁLCULO POR TIPOLOGÍA
                            </h4>
                            <p style="font-size: 13px; color: #52627A; margin: 0;">
                                Seleccione la tipología para configurar o editar sus coeficientes BASE (B) y ALTURA (A) en cada línea de perfilería.
                            </p>
                        </div>

                        <!-- SELECTOR DE TIPOLOGÍA -->
                        <div style="display:flex; align-items:center; gap:10px;">
                            <label for="selectTipologiaAdmin" style="font-size:13px; font-weight:700; color:#1E293B; white-space:nowrap;">
                                Tipología:
                            </label>
                            <select id="selectTipologiaAdmin" class="form-control" onchange="cambiarTipologiaAdmin(this.value)" style="height:42px; min-width:240px; font-size:14px; font-weight:700; border:2px solid var(--murano-orange, #F28C00); border-radius:8px; background:#FFFFFF; color:#171C26; cursor:pointer;">
                                <?php foreach ($catalogoTipologias ?? [] as $tCod => $tData): ?>
                                    <option value="<?= htmlspecialchars($tCod, ENT_QUOTES) ?>" <?= $tCod === ($activeTipologia ?? 'corrediza') ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tData['nombre'], ENT_QUOTES) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- PANELES DE TARJETAS POR TIPOLOGÍA (3 TARJETAS POR TIPOLOGÍA: HERRERO, MÓDENA, A30) -->
                    <div id="tipologiasCardsContainer">
                        <?php foreach ($catalogoTipologias ?? [] as $tCod => $tData): ?>
                            <div class="tipologia-card-group" id="tip-group-<?= htmlspecialchars($tCod, ENT_QUOTES) ?>" style="<?= $tCod === ($activeTipologia ?? 'corrediza') ? 'display:block;' : 'display:none;' ?>">
                                
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; background:#F1F5F9; padding:10px 16px; border-radius:8px;">
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <span style="font-size:14px; font-weight:800; color:#1E293B;">
                                            Tipología: <?= htmlspecialchars($tData['nombre'], ENT_QUOTES) ?>
                                        </span>
                                        <span style="font-size:12px; color:#64748B;">
                                            (3 Líneas de perfilería)
                                        </span>
                                    </div>
                                    <span id="tip-resumen-estado-<?= htmlspecialchars($tCod, ENT_QUOTES) ?>" style="font-size:12px; font-weight:700;">
                                        <!-- Estado global dinámico -->
                                    </span>
                                </div>

                                <div class="tarifa-grid-aluminio">
                                    <?php foreach ($lineasAluminio ?? [] as $lin): 
                                        $linCod = strtolower((string)$lin['codigo']);
                                        $cData = $matrizCoeficientes[$tCod][$linCod] ?? null;
                                        $cB = $cData['coeficiente_base'] ?? null;
                                        $cA = $cData['coeficiente_altura'] ?? null;
                                        $estado = $cData['estado'] ?? 'pendiente';
                                    ?>
                                        <div class="tarifa-card-linea" style="border: 1px solid #D9E1EA; border-radius:10px; padding:16px; background:#FFFFFF;">
                                            <div class="tarifa-card-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                                <span class="tarifa-card-title" style="font-size:15px; font-weight:800; color:#1E293B;">
                                                    <?= htmlspecialchars((string)$lin['nombre'], ENT_QUOTES) ?>
                                                </span>
                                                <span id="badge-estado-<?= $tCod ?>-<?= $linCod ?>" class="badge-status-<?= $estado ?>" style="font-size:11px; font-weight:700; padding:3px 8px; border-radius:4px; <?= $estado === 'valida' ? 'background:#DCFCE7; color:#166534;' : ($estado === 'incompleta' ? 'background:#FEF3C7; color:#92400E;' : 'background:#F1F5F9; color:#64748B;') ?>">
                                                    <?= $estado === 'valida' ? '✓ Configurado' : ($estado === 'incompleta' ? '⚠️ Incompleto' : '⚪ Pendiente') ?>
                                                </span>
                                            </div>

                                            <!-- RESTAURACIÓN: BLOQUE PRECIO UNIFICADO APLICADO -->
                                            <div style="margin-bottom: 14px; background:#F8FAFC; padding:10px 14px; border-radius:8px; border:1px solid #D9E1EA;">
                                                <span style="font-size:11px; font-weight:700; color:#52627A; text-transform:uppercase; display:block; margin-bottom:2px;">
                                                    Precio Unificado Aplicado
                                                </span>
                                                <span class="status-indicator-configured" style="display:inline-flex; align-items:center; gap:6px; font-size:13.5px; font-weight:800; color:#047857;">
                                                    ✓ <span class="lblLineaPrecioFinal">$ <?= number_format($pFinal, 2, ',', '.') ?></span> / kg
                                                </span>
                                            </div>

                                            <!-- COEFICIENTES SEPARADOS B Y A -->
                                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; background:#F8FAFC; padding:12px; border-radius:8px; border:1px solid #E2E8F0;">
                                                <div>
                                                    <label style="display:block; font-size:11px; font-weight:700; color:#344966; margin-bottom:4px; text-transform:uppercase;">
                                                        Coef. BASE (B)
                                                    </label>
                                                    <div style="display:flex; align-items:center; gap:6px;">
                                                        <input type="number" step="0.0001" min="0" 
                                                               name="coef_b_<?= $tCod ?>_<?= $linCod ?>" 
                                                               id="coef_b_<?= $tCod ?>_<?= $linCod ?>" 
                                                               data-tipologia="<?= $tCod ?>" 
                                                               data-linea="<?= $linCod ?>"
                                                               value="<?= $cB !== null ? htmlspecialchars((string)$cB, ENT_QUOTES) : '' ?>" 
                                                               placeholder="Pendiente"
                                                               class="form-control input-coef-b" 
                                                               style="height:38px; font-weight:700; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B; width:100%;">
                                                        <span style="font-size:11px; color:#52627A; font-weight:600;">kg/m</span>
                                                    </div>
                                                </div>

                                                <div>
                                                    <label style="display:block; font-size:11px; font-weight:700; color:#344966; margin-bottom:4px; text-transform:uppercase;">
                                                        Coef. ALTURA (A)
                                                    </label>
                                                    <div style="display:flex; align-items:center; gap:6px;">
                                                        <input type="number" step="0.0001" min="0" 
                                                               name="coef_a_<?= $tCod ?>_<?= $linCod ?>" 
                                                               id="coef_a_<?= $tCod ?>_<?= $linCod ?>" 
                                                               data-tipologia="<?= $tCod ?>" 
                                                               data-linea="<?= $linCod ?>"
                                                               value="<?= $cA !== null ? htmlspecialchars((string)$cA, ENT_QUOTES) : '' ?>" 
                                                               placeholder="Pendiente"
                                                               class="form-control input-coef-a" 
                                                               style="height:38px; font-weight:700; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B; width:100%;">
                                                        <span style="font-size:11px; color:#52627A; font-weight:600;">kg/m</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div style="text-align: right; margin-top: 18px; display:flex; justify-content:flex-end; align-items:center; gap:12px;">
                                    <span id="msg-feedback-<?= htmlspecialchars($tCod, ENT_QUOTES) ?>" style="font-size:13px; font-weight:600; display:none;"></span>
                                    <button type="button" 
                                            class="btn btn-primary btn-guardar-coef-tipologia" 
                                            data-tipologia="<?= htmlspecialchars($tCod, ENT_QUOTES) ?>" 
                                            onclick="guardarCoeficientesTipologiaBtn(this, '<?= htmlspecialchars($tCod, ENT_QUOTES) ?>')"
                                            style="padding: 12px 28px; font-size: 14px; font-weight: 700; background:var(--murano-orange, #F28C00); border:none; border-radius:8px; color:#FFFFFF; cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Guardar Coeficientes de esta Tipología
                                    </button>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 2: VIDRIOS (m²)                    -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-vidrios' ? 'active' : '' ?>" id="tab-vidrios">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 4px;">
                            Tarifas de Vidrios por Metro Cuadrado (m²)
                        </h3>
                        <p style="font-size: 13px; color: #52627A; margin: 0;">
                            Precios de venta por m² para paños de aberturas o cortes a medida.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-abrir-crear" data-categoria="vidrio" data-tab="tab-vidrios" style="background:#059669; border-color:#047857;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Agregar Variante de Vidrio
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F8FAFC; border-bottom:2px solid #D9E1EA; color:#344966; font-size:12px; text-transform:uppercase;">
                                <th style="padding:12px;">Variante de Vidrio</th>
                                <th style="padding:12px;">Espesor / Detalle</th>
                                <th style="padding:12px; width:200px;">Precio de Venta ($ / m²)</th>
                                <th style="padding:10px 12px; width:190px; text-align:left;">Usos Habilitados</th>
                                <th style="padding:10px 12px; width:100px; text-align:center;">Estado</th>
                                <th class="col-acciones" style="padding:10px 12px; width:135px; min-width:135px; text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifas['vidrio'] ?? [] as $item): ?>
                                <?php 
                                    $pu = (float)$item['precio_unitario']; 
                                    $params = !empty($item['parametros_json']) ? json_decode((string)$item['parametros_json'], true) : [];
                                    $espesor = $params['espesor_mm'] ?? $params['composicion'] ?? '';
                                    $usos = \App\Modules\Cotizador\Services\CotizadorTarifasService::parseUsosVidrio($params);
                                    $esVentana = in_array('ventana', $usos, true);
                                    $esIndividual = in_array('individual', $usos, true) || in_array('directa', $usos, true);
                                ?>
                                <tr style="border-bottom:1px solid #D9E1EA; <?= empty($item['activo']) ? 'opacity: 0.65;' : '' ?>">
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <strong style="color:#17243B; display:block;"><?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?></strong>
                                        <small style="color:#52627A; font-family:monospace;"><?= htmlspecialchars((string)$item['codigo'], ENT_QUOTES) ?></small>
                                    </td>
                                    <td style="padding:8px 12px; color:#52627A; font-size:13px; vertical-align:middle;">
                                        <?= htmlspecialchars((string)($item['descripcion'] ?? $espesor), ENT_QUOTES) ?>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div class="input-money-group">
                                            <span class="input-money-prefix">$</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="tarifas[<?= $item['id'] ?>][precio_unitario]" 
                                                   value="<?= $pu > 0 ? htmlspecialchars((string)$pu, ENT_QUOTES) : '0' ?>" 
                                                   class="input-money-control form-control" required style="width:100%; height:32px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B;">
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][has_usos]" value="1">
                                        <div style="display:flex; flex-direction:column; gap:4px; font-size:12px;">
                                            <label style="display:flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                                                <input type="checkbox" name="tarifas[<?= $item['id'] ?>][uso_ventana]" value="1" <?= $esVentana ? 'checked' : '' ?> class="chk-tabla-vidrio-ventana" data-id="<?= $item['id'] ?>">
                                                <span style="font-weight:600; color:<?= $esVentana ? '#17243B' : '#64748B' ?>;">Ventanas</span>
                                            </label>
                                            <label style="display:flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                                                <input type="checkbox" name="tarifas[<?= $item['id'] ?>][uso_individual]" value="1" <?= $esIndividual ? 'checked' : '' ?> class="chk-tabla-vidrio-individual" data-id="<?= $item['id'] ?>">
                                                <span style="font-weight:600; color:<?= $esIndividual ? '#17243B' : '#64748B' ?>;">Venta directa</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; text-align:center; vertical-align:middle;">
                                        <?php if (!empty($item['activo'])): ?>
                                             <span class="badge badge-active" style="background:rgba(5,150,105,0.1); color:#047857; border:1px solid rgba(5,150,105,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive" style="background:rgba(82,98,122,0.1); color:#52627A; border:1px solid rgba(82,98,122,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Inactivo</span>
                                        <?php endif; ?>
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][activo]" value="<?= !empty($item['activo']) ? '1' : '0' ?>">
                                    </td>
                                    <td class="col-acciones" style="padding:8px 12px; text-align:right; vertical-align:middle;">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn btn-sm btn-secondary btn-editar-tarifa" 
                                                     title="Editar producto"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-categoria="vidrio"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-precio="<?= $pu ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>"
                                                    data-unidad="m2"
                                                    data-activo="<?= !empty($item['activo']) ? '1' : '0' ?>"
                                                    data-uso-ventana="<?= $esVentana ? '1' : '0' ?>"
                                                    data-uso-individual="<?= $esIndividual ? '1' : '0' ?>"
                                                    data-tab="tab-vidrios">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            
                                            <button type="button" class="btn btn-sm btn-secondary btn-toggle-activo"
                                                    title="<?= !empty($item['activo']) ? 'Desactivar tarifa' : 'Activar tarifa' ?>"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-tab="tab-vidrios"
                                                    style="color: <?= !empty($item['activo']) ? '#b45309' : '#047857' ?>;">
                                                <?php if (!empty($item['activo'])): ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <?php else: ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <?php endif; ?>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarifa" 
                                                    title="Eliminar o desactivar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-en-uso="<?= !empty($item['en_uso']) ? '1' : '0' ?>"
                                                    data-tab="tab-vidrios">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Guardar Tarifas de Vidrios
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 3: ESPEJOS (m²)                    -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-espejos' ? 'active' : '' ?>" id="tab-espejos">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 4px;">
                            Tarifas de Espejos y Adicionales de Terminación
                        </h3>
                        <p style="font-size: 13px; color: #52627A; margin: 0;">
                            Precios por m² para espejos y tarifas por metro lineal (ml) para pulido, biselado y marco perimetral.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-abrir-crear" data-categoria="espejo" data-tab="tab-espejos" style="background:#059669; border-color:#047857;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Agregar Espejo / Opcional
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F8FAFC; border-bottom:2px solid #D9E1EA; color:#344966; font-size:12px; text-transform:uppercase;">
                                <th style="padding:12px;">Concepto</th>
                                <th style="padding:12px;">Unidad</th>
                                <th style="padding:12px; width:220px;">Tarifa ($)</th>
                                <th style="padding:10px 12px; width:110px; text-align:center;">Estado</th>
                                <th class="col-acciones" style="padding:10px 12px; width:135px; min-width:135px; text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifas['espejo'] ?? [] as $item): ?>
                                <?php $pu = (float)$item['precio_unitario']; ?>
                                <tr style="border-bottom:1px solid #D9E1EA; <?= empty($item['activo']) ? 'opacity: 0.65;' : '' ?>">
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div style="font-weight:700; color:#17243B;"><?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?></div>
                                        <div style="font-size:12px; color:#52627A;"><?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?></div>
                                    </td>
                                    <td style="padding:8px 12px; color:#344966; font-weight:700; vertical-align:middle;">
                                        <?= strtoupper((string)$item['unidad_medida']) ?>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div class="input-money-group">
                                            <span class="input-money-prefix">$</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="tarifas[<?= $item['id'] ?>][precio_unitario]" 
                                                   value="<?= $pu > 0 ? htmlspecialchars((string)$pu, ENT_QUOTES) : '0' ?>" 
                                                   class="input-money-control form-control" required style="width:100%; height:32px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B;">
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; text-align:center; vertical-align:middle;">
                                        <?php if (!empty($item['activo'])): ?>
                                            <span class="badge badge-active" style="background:rgba(5,150,105,0.1); color:#047857; border:1px solid rgba(5,150,105,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive" style="background:rgba(82,98,122,0.1); color:#52627A; border:1px solid rgba(82,98,122,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Inactivo</span>
                                        <?php endif; ?>
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][activo]" value="<?= !empty($item['activo']) ? '1' : '0' ?>">
                                    </td>
                                    <td class="col-acciones" style="padding:8px 12px; text-align:right; vertical-align:middle;">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn btn-sm btn-secondary btn-editar-tarifa" 
                                                    title="Editar tarifa"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-categoria="espejo"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-precio="<?= $pu ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>"
                                                    data-unidad="<?= htmlspecialchars((string)$item['unidad_medida'], ENT_QUOTES) ?>"
                                                    data-activo="<?= !empty($item['activo']) ? '1' : '0' ?>"
                                                    data-tab="tab-espejos">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            
                                            <button type="button" class="btn btn-sm btn-secondary btn-toggle-activo"
                                                    title="<?= !empty($item['activo']) ? 'Desactivar' : 'Activar' ?>"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-tab="tab-espejos"
                                                    style="color: <?= !empty($item['activo']) ? '#b45309' : '#047857' ?>;">
                                                <?php if (!empty($item['activo'])): ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <?php else: ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <?php endif; ?>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarifa" 
                                                    title="Eliminar o desactivar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-en-uso="<?= !empty($item['en_uso']) ? '1' : '0' ?>"
                                                    data-tab="tab-espejos">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Guardar Tarifas de Espejos
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 4: MOSQUITEROS                     -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-mosquiteros' ? 'active' : '' ?>" id="tab-mosquiteros">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 4px;">
                            Tarifas de Mosquiteros (Perfiles y Telas)
                        </h3>
                        <p style="font-size: 13px; color: #52627A; margin: 0;">
                            Componentes de cálculo: Perímetro de perfil (ml) + Superficie de tela mosquitera (m²).
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-abrir-crear" data-categoria="mosquitero" data-tab="tab-mosquiteros" style="background:#059669; border-color:#047857;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Agregar Perfil / Tela
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F8FAFC; border-bottom:2px solid #D9E1EA; color:#344966; font-size:12px; text-transform:uppercase;">
                                <th style="padding:10px 12px;">Componente</th>
                                <th style="padding:10px 12px;">Tipo / Detalle</th>
                                <th style="padding:10px 12px; width:220px;">Precio ($ / Unidad)</th>
                                <th style="padding:10px 12px; width:110px; text-align:center;">Estado</th>
                                <th class="col-acciones" style="padding:10px 12px; width:135px; min-width:135px; text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifas['mosquitero'] ?? [] as $item): ?>
                                <?php $pu = (float)$item['precio_unitario']; ?>
                                <tr style="border-bottom:1px solid #D9E1EA; <?= empty($item['activo']) ? 'opacity: 0.65;' : '' ?>">
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div style="font-weight:700; color:#17243B;"><?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?></div>
                                        <div style="font-size:12px; color:#52627A;"><?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?></div>
                                    </td>
                                    <td style="padding:8px 12px; color:#17243B; font-weight:600; vertical-align:middle;">
                                        <span class="badge" style="background:rgba(217,119,6,0.12); color:#b45309; padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700; border:1px solid rgba(217,119,6,0.25);">
                                            <?= strtoupper((string)$item['unidad_medida']) ?> (<?= $item['unidad_medida'] === 'ml' ? 'Perfil' : 'Tela' ?>)
                                        </span>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div class="input-money-group">
                                            <span class="input-money-prefix">$</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="tarifas[<?= $item['id'] ?>][precio_unitario]" 
                                                   value="<?= $pu > 0 ? htmlspecialchars((string)$pu, ENT_QUOTES) : '0' ?>" 
                                                   class="input-money-control form-control" required style="width:100%; height:32px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B;">
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; text-align:center; vertical-align:middle;">
                                        <?php if (!empty($item['activo'])): ?>
                                            <span class="badge badge-active" style="background:rgba(5,150,105,0.1); color:#047857; border:1px solid rgba(5,150,105,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive" style="background:rgba(82,98,122,0.1); color:#52627A; border:1px solid rgba(82,98,122,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Inactivo</span>
                                        <?php endif; ?>
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][activo]" value="<?= !empty($item['activo']) ? '1' : '0' ?>">
                                    </td>
                                    <td class="col-acciones" style="padding:8px 12px; text-align:right; vertical-align:middle;">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn btn-sm btn-secondary btn-editar-tarifa" 
                                                    title="Editar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-categoria="mosquitero"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-precio="<?= $pu ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>"
                                                    data-unidad="<?= htmlspecialchars((string)$item['unidad_medida'], ENT_QUOTES) ?>"
                                                    data-activo="<?= !empty($item['activo']) ? '1' : '0' ?>"
                                                    data-tab="tab-mosquiteros">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            
                                            <button type="button" class="btn btn-sm btn-secondary btn-toggle-activo"
                                                    title="<?= !empty($item['activo']) ? 'Desactivar' : 'Activar' ?>"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-tab="tab-mosquiteros"
                                                    style="color: <?= !empty($item['activo']) ? '#b45309' : '#047857' ?>;">
                                                <?php if (!empty($item['activo'])): ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <?php else: ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <?php endif; ?>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarifa" 
                                                    title="Eliminar o desactivar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-en-uso="<?= !empty($item['en_uso']) ? '1' : '0' ?>"
                                                    data-tab="tab-mosquiteros">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Guardar Tarifas de Mosquiteros
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 5: MAMPARAS (PRECIO FIJO)          -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-mamparas' ? 'active' : '' ?>" id="tab-mamparas">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 4px;">
                            Modelos de Mamparas Estándar (Tarifa Fija por Unidad)
                        </h3>
                        <p style="font-size: 13px; color: #52627A; margin: 0;">
                            Modelos estandarizados de baño con imagen de tipología y tarifa cerrada por unidad.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-abrir-crear" data-categoria="mampara" data-tab="tab-mamparas" style="background:#059669; border-color:#047857;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Agregar Modelo de Mampara
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F8FAFC; border-bottom:2px solid #D9E1EA; color:#344966; font-size:12px; text-transform:uppercase;">
                                <th style="padding:10px 12px; width:70px;">Tipología</th>
                                <th style="padding:10px 12px;">Modelo de Mampara</th>
                                <th style="padding:10px 12px;">Detalle / Descripción</th>
                                <th style="padding:10px 12px; width:220px;">Precio Fijo ($)</th>
                                <th style="padding:10px 12px; width:110px; text-align:center;">Estado</th>
                                <th class="col-acciones" style="padding:10px 12px; width:135px; min-width:135px; text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifas['mampara'] ?? [] as $item): ?>
                                <?php 
                                    $pu = (float)$item['precio_unitario']; 
                                    $params = !empty($item['parametros_json']) ? json_decode((string)$item['parametros_json'], true) : [];
                                    $img = $params['imagen_tipologia'] ?? '';
                                ?>
                                <tr style="border-bottom:1px solid #D9E1EA; <?= empty($item['activo']) ? 'opacity: 0.65;' : '' ?>">
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <?php if (!empty($img)): ?>
                                            <img src="<?= htmlspecialchars((string)$img, ENT_QUOTES) ?>" alt="Tipología" class="thumbnail-mampara" style="border:1px solid #D9E1EA;">
                                        <?php else: ?>
                                            <div style="width:40px; height:40px; border-radius:6px; background:#F8FAFC; border:1px dashed #CBD5E1; display:flex; align-items:center; justify-content:center; color:#64748b;">
                                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:8px 12px; font-weight:700; color:#17243B; vertical-align:middle;">
                                        <?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>
                                    </td>
                                    <td style="padding:8px 12px; color:#52627A; font-size:13px; vertical-align:middle;">
                                        <?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div class="input-money-group">
                                            <span class="input-money-prefix">$</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="tarifas[<?= $item['id'] ?>][precio_unitario]" 
                                                   value="<?= $pu > 0 ? htmlspecialchars((string)$pu, ENT_QUOTES) : '0' ?>" 
                                                   class="input-money-control form-control" required style="width:100%; height:32px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B;">
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; text-align:center; vertical-align:middle;">
                                        <?php if (!empty($item['activo'])): ?>
                                            <span class="badge badge-active" style="background:rgba(5,150,105,0.1); color:#047857; border:1px solid rgba(5,150,105,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive" style="background:rgba(82,98,122,0.1); color:#52627A; border:1px solid rgba(82,98,122,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Inactivo</span>
                                        <?php endif; ?>
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][activo]" value="<?= !empty($item['activo']) ? '1' : '0' ?>">
                                    </td>
                                    <td class="col-acciones" style="padding:8px 12px; text-align:right; vertical-align:middle;">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn btn-sm btn-secondary btn-editar-tarifa" 
                                                    title="Editar modelo"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-categoria="mampara"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-precio="<?= $pu ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>"
                                                    data-unidad="u"
                                                    data-imagen="<?= htmlspecialchars((string)$img, ENT_QUOTES) ?>"
                                                    data-activo="<?= !empty($item['activo']) ? '1' : '0' ?>"
                                                    data-tab="tab-mamparas">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            
                                            <button type="button" class="btn btn-sm btn-secondary btn-toggle-activo"
                                                    title="<?= !empty($item['activo']) ? 'Desactivar' : 'Activar' ?>"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-tab="tab-mamparas"
                                                    style="color: <?= !empty($item['activo']) ? '#b45309' : '#047857' ?>;">
                                                <?php if (!empty($item['activo'])): ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <?php else: ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <?php endif; ?>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarifa" 
                                                    title="Eliminar o desactivar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-en-uso="<?= !empty($item['en_uso']) ? '1' : '0' ?>"
                                                    data-tab="tab-mamparas">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Guardar Tarifas de Mamparas
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 6: SERVICIOS ADICIONALES           -->
        <!-- ========================================== -->
        <div class="cotizador-tab-pane <?= $activeTab === 'tab-servicios' ? 'active' : '' ?>" id="tab-servicios">
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #17243B; margin-bottom: 4px;">
                            Tarifas Predeterminadas de Servicios en Obra
                        </h3>
                        <p style="font-size: 13px; color: #52627A; margin: 0;">
                            Flete, colocación, desmontajes y servicios sugeridos de mostrador con precios configurables.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary btn-abrir-crear" data-categoria="servicio" data-tab="tab-servicios" style="background:#059669; border-color:#047857;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        + Agregar Servicio
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="background:#F8FAFC; border-bottom:2px solid #D9E1EA; color:#344966; font-size:12px; text-transform:uppercase;">
                                <th style="padding:10px 12px;">Servicio</th>
                                <th style="padding:10px 12px;">Alcance / Detalle</th>
                                <th style="padding:10px 12px; width:220px;">Tarifa Predeterminada ($)</th>
                                <th style="padding:10px 12px; width:110px; text-align:center;">Estado</th>
                                <th class="col-acciones" style="padding:10px 12px; width:135px; min-width:135px; text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tarifas['servicio'] ?? [] as $item): ?>
                                <?php $pu = (float)$item['precio_unitario']; ?>
                                <tr style="border-bottom:1px solid #D9E1EA; <?= empty($item['activo']) ? 'opacity: 0.65;' : '' ?>">
                                    <td style="padding:8px 12px; font-weight:700; color:#17243B; vertical-align:middle;">
                                        <?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>
                                    </td>
                                    <td style="padding:8px 12px; color:#52627A; font-size:13px; vertical-align:middle;">
                                        <?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>
                                    </td>
                                    <td style="padding:8px 12px; vertical-align:middle;">
                                        <div class="input-money-group">
                                            <span class="input-money-prefix">$</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="tarifas[<?= $item['id'] ?>][precio_unitario]" 
                                                   value="<?= $pu > 0 ? htmlspecialchars((string)$pu, ENT_QUOTES) : '0' ?>" 
                                                   class="input-money-control form-control" required style="width:100%; height:32px; background:#FFFFFF; border:1px solid #D9E1EA; border-radius:6px; color:#17243B;">
                                        </div>
                                    </td>
                                    <td style="padding:8px 12px; text-align:center; vertical-align:middle;">
                                        <?php if (!empty($item['activo'])): ?>
                                            <span class="badge badge-active" style="background:rgba(5,150,105,0.1); color:#047857; border:1px solid rgba(5,150,105,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive" style="background:rgba(82,98,122,0.1); color:#52627A; border:1px solid rgba(82,98,122,0.3); padding:4px 9px; border-radius:4px; font-size:11px; font-weight:700;">Inactivo</span>
                                        <?php endif; ?>
                                        <input type="hidden" name="tarifas[<?= $item['id'] ?>][activo]" value="<?= !empty($item['activo']) ? '1' : '0' ?>">
                                    </td>
                                    <td class="col-acciones" style="padding:8px 12px; text-align:right; vertical-align:middle;">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn btn-sm btn-secondary btn-editar-tarifa" 
                                                    title="Editar servicio"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-categoria="servicio"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-precio="<?= $pu ?>"
                                                    data-descripcion="<?= htmlspecialchars((string)($item['descripcion'] ?? ''), ENT_QUOTES) ?>"
                                                    data-unidad="servicio"
                                                    data-activo="<?= !empty($item['activo']) ? '1' : '0' ?>"
                                                    data-tab="tab-servicios">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            
                                            <button type="button" class="btn btn-sm btn-secondary btn-toggle-activo"
                                                    title="<?= !empty($item['activo']) ? 'Desactivar' : 'Activar' ?>"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-tab="tab-servicios"
                                                    style="color: <?= !empty($item['activo']) ? '#b45309' : '#047857' ?>;">
                                                <?php if (!empty($item['activo'])): ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <?php else: ?>
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <?php endif; ?>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarifa" 
                                                    title="Eliminar o desactivar"
                                                    data-id="<?= $item['id'] ?>"
                                                    data-nombre="<?= htmlspecialchars((string)$item['nombre'], ENT_QUOTES) ?>"
                                                    data-en-uso="<?= !empty($item['en_uso']) ? '1' : '0' ?>"
                                                    data-tab="tab-servicios">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Guardar Tarifas de Servicios
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- ======================================================== -->
<!-- MODAL: AGREGAR PRODUCTO / TARIFA                        -->
<!-- ======================================================== -->
<div class="cot-modal-overlay" id="modalCrearTarifaOverlay">
    <div class="cot-modal-dialog">
        <form method="POST" action="<?= url('/cotizador/precios/nueva') ?>" id="formCrearTarifa">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
            <input type="hidden" name="active_tab" id="modalCrearActiveTab" value="">
            <input type="hidden" name="categoria" id="modalCrearCategoria" value="">

            <div class="cot-modal-header">
                <h4 class="cot-modal-title" id="modalCrearTitle">+ Agregar Producto</h4>
                <button type="button" class="cot-modal-close" onclick="cerrarModales()">&times;</button>
            </div>

            <div class="cot-modal-body">
                <div class="form-group" style="margin-bottom: 14px;">
                    <label class="form-label">
                        Nombre / Denominación Comercial <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <input type="text" name="nombre" id="crear_nombre" class="form-control" required placeholder="Ej: Laminado 6+6 Acústico">
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label class="form-label" id="lblCrearPrecio">
                        Precio ($) <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <div class="input-money-group">
                        <span class="input-money-prefix">$</span>
                        <input type="number" step="0.01" min="0" name="precio_unitario" id="crear_precio" class="input-money-control form-control" required placeholder="0.00">
                    </div>
                </div>

                <!-- CAMPO ESPECÍFICO MOSQUITEROS: SUBTIPO (PERFIL O TELA) -->
                <div class="form-group" id="groupCrearMosquiteroSubtipo" style="margin-bottom: 14px; display:none;">
                    <label class="form-label">
                        Tipo de Componente de Mosquitero <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <select name="unidad_medida" id="crear_mosq_unidad" class="form-control">
                        <option value="ml">Perfil perimetral (Precio por metro lineal $/ml)</option>
                        <option value="m2">Tela mosquitera (Precio por metro cuadrado $/m²)</option>
                    </select>
                </div>

                <!-- CAMPO ESPECÍFICO ESPEJOS: UNIDAD (m2 o ml) -->
                <div class="form-group" id="groupCrearEspejoUnidad" style="margin-bottom: 14px; display:none;">
                    <label class="form-label">
                        Tipo de Concepto <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <select name="unidad_medida" id="crear_espejo_unidad" class="form-control">
                        <option value="m2">Plancha / Espesor de espejo ($ / m²)</option>
                        <option value="ml">Terminación de borde ($ / metro lineal)</option>
                    </select>
                </div>

                <!-- CAMPO ESPECÍFICO MAMPARAS: IMAGEN TIPOLOGÍA -->
                <div class="form-group" id="groupCrearMamparaImagen" style="margin-bottom: 14px; display:none;">
                    <label class="form-label">
                        URL / Ruta de Imagen de Tipología (Opcional)
                    </label>
                    <input type="text" name="imagen_tipologia" id="crear_imagen_tipologia" class="form-control" placeholder="Ej: /module-assets/Cotizador/img/mamparas/esquinera.png">
                    <small style="color:var(--murano-text-secondary); font-size:11.5px; display:block; margin-top:4px;">Podés ingresar una ruta local de imagen o URL web que ilustre la tipología en el mostrador.</small>
                </div>

                <!-- CAMPO ESPECÍFICO VIDRIOS: USOS COMERCIALES -->
                <div class="form-group" id="groupCrearVidrioUsos" style="margin-bottom: 14px; display:none; background:#F8FAFC; border:1px solid #D9E1EA; border-radius:6px; padding:12px;">
                    <label class="form-label" style="margin-bottom:8px; font-weight:700;">
                        Usos Comerciales Habilitados <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <input type="hidden" name="has_usos" id="crear_has_usos" value="1">
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="uso_ventana" id="crear_uso_ventana" value="1" checked>
                            <span style="font-size:13px; font-weight:600; color:#17243B;">Ventanas (Carpintería de aluminio)</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="uso_individual" id="crear_uso_individual" value="1" checked>
                            <span style="font-size:13px; font-weight:600; color:#17243B;">Venta directa (Vidrio a medida / corte)</span>
                        </label>
                    </div>
                    <small style="color:#52627A; font-size:11.5px; display:block; margin-top:6px;">Seleccioná si este vidrio se usará en aberturas, en venta directa o en ambos.</small>
                </div>

                <div class="form-group" style="margin-bottom: 6px;">
                    <label class="form-label">
                        Descripción o Especificación Técnica
                    </label>
                    <input type="text" name="descripcion" id="crear_descripcion" class="form-control" placeholder="Ej: Doble vidriado hermético 4/9/4 mm con cámara de aire">
                </div>
            </div>

            <div class="cot-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModales()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Producto</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDITAR PRODUCTO / TARIFA                         -->
<!-- ======================================================== -->
<div class="cot-modal-overlay" id="modalEditarTarifaOverlay">
    <div class="cot-modal-dialog">
        <form method="POST" action="" id="formEditarTarifa">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
            <input type="hidden" name="active_tab" id="modalEditarActiveTab" value="">
            <input type="hidden" name="id" id="editar_id" value="">

            <div class="cot-modal-header">
                <h4 class="cot-modal-title">Editar Producto / Tarifa</h4>
                <button type="button" class="cot-modal-close" onclick="cerrarModales()">&times;</button>
            </div>

            <div class="cot-modal-body">
                <div class="form-group" style="margin-bottom: 14px;">
                    <label class="form-label">
                        Nombre <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <input type="text" name="nombre" id="editar_nombre" class="form-control" required>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label class="form-label">
                        Precio Unitario ($) <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <div class="input-money-group">
                        <span class="input-money-prefix">$</span>
                        <input type="number" step="0.01" min="0" name="precio_unitario" id="editar_precio" class="input-money-control form-control" required>
                    </div>
                </div>

                <!-- CAMPO MAMPARAS EN EDICIÓN: IMAGEN -->
                <div class="form-group" id="groupEditarMamparaImagen" style="margin-bottom: 14px; display:none;">
                    <label class="form-label">
                        URL / Ruta de Imagen de Tipología
                    </label>
                    <input type="text" name="imagen_tipologia" id="editar_imagen_tipologia" class="form-control">
                </div>

                <!-- CAMPO ESPECÍFICO VIDRIOS EN EDICIÓN: USOS COMERCIALES -->
                <div class="form-group" id="groupEditarVidrioUsos" style="margin-bottom: 14px; display:none; background:#F8FAFC; border:1px solid #D9E1EA; border-radius:6px; padding:12px;">
                    <label class="form-label" style="margin-bottom:8px; font-weight:700;">
                        Usos Comerciales Habilitados <span class="req" style="color:var(--murano-danger);">*</span>
                    </label>
                    <input type="hidden" name="has_usos" id="editar_has_usos" value="1">
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="uso_ventana" id="editar_uso_ventana" value="1">
                            <span style="font-size:13px; font-weight:600; color:#17243B;">Ventanas (Carpintería de aluminio)</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="uso_individual" id="editar_uso_individual" value="1">
                            <span style="font-size:13px; font-weight:600; color:#17243B;">Venta directa (Vidrio a medida / corte)</span>
                        </label>
                    </div>
                    <small style="color:#52627A; font-size:11.5px; display:block; margin-top:6px;">Una variante activa debe estar habilitada al menos para un uso comercial.</small>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label class="form-label">
                        Descripción / Alcance
                    </label>
                    <input type="text" name="descripcion" id="editar_descripcion" class="form-control">
                </div>

                <div class="form-group" style="margin-bottom: 6px;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="activo" id="editar_activo" value="1">
                        <span style="font-size:13px; font-weight:700; color:var(--murano-text);">Tarifa Habilitada y Activa para nuevas cotizaciones</span>
                    </label>
                </div>
            </div>

            <div class="cot-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModales()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: CONFIRMACIÓN DE ELIMINACIÓN / DESACTIVACIÓN      -->
<!-- ======================================================== -->
<div class="cot-modal-overlay" id="modalEliminarTarifaOverlay">
    <div class="cot-modal-dialog" style="max-width: 480px;">
        <form method="POST" action="" id="formEliminarTarifa">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
            <input type="hidden" name="active_tab" id="modalEliminarActiveTab" value="">
            <input type="hidden" name="id" id="eliminar_id" value="">

            <div class="cot-modal-header" style="background:#FEF2F2; border-bottom: 1px solid #FCA5A5;">
                <h4 class="cot-modal-title" style="color: #DC2626; display:flex; align-items:center; gap:8px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Confirmar Acción sobre Tarifa
                </h4>
                <button type="button" class="cot-modal-close" onclick="cerrarModales()">&times;</button>
            </div>

            <div class="cot-modal-body">
                <p style="font-size:14px; color:#17243B; margin-bottom:12px;">
                    ¿Está seguro de que desea eliminar la tarifa <strong id="eliminar_nombre_tarifa" style="color:#b45309;"></strong>?
                </p>

                <!-- AVISO DINÁMICO SEGÚN HISTORIAL -->
                <div id="avisoEnUso" style="display:none; background:#FFFBEB; border:1px solid #FCD34D; border-radius:8px; padding:12px; margin-bottom:12px; color:#92400E; font-size:12.5px; line-height:1.5;">
                    <strong>⚠️ Producto con cotizaciones registradas:</strong><br>
                    Este ítem ya ha sido utilizado en cotizaciones anteriores. Por integridad histórica, el sistema <strong>no lo eliminará físicamente</strong> sino que lo <strong>desactivará automáticamente</strong> para que no aparezca en nuevas cotizaciones, conservando intactas las cotizaciones previas.
                </div>

                <div id="avisoSinUso" style="display:none; background:#FEF2F2; border:1px solid #FCA5A5; border-radius:8px; padding:12px; margin-bottom:12px; color:#991B1B; font-size:12.5px; line-height:1.5;">
                    <strong>🗑️ Eliminación definitiva:</strong><br>
                    Este producto nunca fue utilizado en ninguna cotización. Será <strong>eliminado permanentemente</strong> de la base de datos.
                </div>
            </div>

            <div class="cot-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModales()">Cancelar</button>
                <button type="submit" class="btn btn-danger" id="btnConfirmarEliminar" style="background:#dc2626; border-color:#b91c1c;">
                    Confirmar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- FORMULARIO OCULTO PARA TOGGLE RÁPIDO ACTIVO / INACTIVO  -->
<!-- ======================================================== -->
<form method="POST" action="" id="formToggleActivoOculto" style="display:none;">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
    <input type="hidden" name="active_tab" id="toggleActiveTab" value="">
</form>

<script>
/**
 * Control de Modales Dinámicos y Acciones en Configuración de Tarifas
 */
function cerrarModales() {
    document.querySelectorAll('.cot-modal-overlay').forEach(el => el.classList.remove('active'));
}

/**
 * Conmutación visual instantánea entre las 11 tipologías de aberturas
 */
function cambiarTipologiaAdmin(chosen) {
    if (!chosen) return;
    document.querySelectorAll('.tipologia-card-group').forEach(function (g) {
        g.style.display = 'none';
    });
    var targetGroup = document.getElementById('tip-group-' + chosen);
    if (targetGroup) {
        targetGroup.style.display = 'block';
    }
    var sel = document.getElementById('selectTipologiaAdmin');
    if (sel && sel.value !== chosen) {
        sel.value = chosen;
    }
    try {
        sessionStorage.setItem('cotizador_active_tipologia', chosen);
    } catch (e) {}
}

/**
 * Guardado atómico e independiente de coeficientes para la tipología seleccionada
 */
function guardarCoeficientesTipologiaBtn(btn, tipologiaCodigo) {
    var group = document.getElementById('tip-group-' + tipologiaCodigo);
    var feedback = document.getElementById('msg-feedback-' + tipologiaCodigo);
    if (!group) return;

    var inputsB = group.querySelectorAll('.input-coef-b');
    var lineasData = {};

    inputsB.forEach(function (inpB) {
        var lineaCod = inpB.getAttribute('data-linea');
        var inpA = group.querySelector('.input-coef-a[data-linea="' + lineaCod + '"]');
        lineasData[lineaCod] = {
            coeficiente_base: inpB.value.trim(),
            coeficiente_altura: inpA ? inpA.value.trim() : '',
            activo: 1
        };
    });

    var csrfToken = document.querySelector('input[name="_csrf_token"]')?.value || '';
    var formData = new FormData();
    formData.append('_csrf_token', csrfToken);
    formData.append('tipologia_codigo', tipologiaCodigo);

    for (var lin in lineasData) {
        formData.append('lineas[' + lin + '][coeficiente_base]', lineasData[lin].coeficiente_base);
        formData.append('lineas[' + lin + '][coeficiente_altura]', lineasData[lin].coeficiente_altura);
        formData.append('lineas[' + lin + '][activo]', lineasData[lin].activo);
    }

    btn.disabled = true;
    var originalHtml = btn.innerHTML;
    btn.innerHTML = '<span style="display:inline-block; animation:spin 1s linear infinite;">⏳</span> Guardando...';

    if (feedback) {
        feedback.style.display = 'none';
    }

    var endpoint = <?= json_encode(url('/cotizador/precios/guardar-coeficientes-tipologia')) ?>;

    fetch(endpoint, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(function (data) {
        btn.disabled = false;
        btn.innerHTML = originalHtml;

        if (feedback) {
            feedback.style.display = 'inline-block';
            if (data.success) {
                feedback.style.color = '#047857';
                feedback.textContent = '✓ ' + (data.message || 'Coeficientes guardados exitosamente.');

                // Actualizar badges
                for (var lin in lineasData) {
                    var badge = document.getElementById('badge-estado-' + tipologiaCodigo + '-' + lin);
                    if (badge) {
                        var numB = parseFloat(lineasData[lin].coeficiente_base);
                        var numA = parseFloat(lineasData[lin].coeficiente_altura);
                        if (numB > 0 && numA > 0) {
                            badge.className = 'badge-status-valida';
                            badge.style.background = '#DCFCE7';
                            badge.style.color = '#166534';
                            badge.textContent = '✓ Configurado';
                        } else if (numB > 0 || numA > 0) {
                            badge.className = 'badge-status-incompleta';
                            badge.style.background = '#FEF3C7';
                            badge.style.color = '#92400E';
                            badge.textContent = '⚠️ Incompleto';
                        } else {
                            badge.className = 'badge-status-pendiente';
                            badge.style.background = '#F1F5F9';
                            badge.style.color = '#64748B';
                            badge.textContent = '⚪ Pendiente';
                        }
                    }
                }
            } else {
                feedback.style.color = '#DC2626';
                feedback.textContent = '✗ ' + (data.message || 'Error al guardar.');
            }
        }
    })
    .catch(function (err) {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        if (feedback) {
            feedback.style.display = 'inline-block';
            feedback.style.color = '#DC2626';
            feedback.textContent = '✗ Error de conexión con el servidor (' + err.message + ').';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = <?= json_encode(url('/cotizador/precios')) ?>;

    // Restaurar tipología seleccionada si existe en sessionStorage
    try {
        var savedTip = sessionStorage.getItem('cotizador_active_tipologia');
        var selTip = document.getElementById('selectTipologiaAdmin');
        if (savedTip && selTip && selTip.querySelector('option[value="' + savedTip + '"]')) {
            cambiarTipologiaAdmin(savedTip);
        }
    } catch (e) {}

    // Cálculo reactivo en vivo de aluminio: Precio final = Base * (1 + Indice / 100)
    const baseInput = document.getElementById('inputAluminioPrecioBase');
    const indInput = document.getElementById('inputAluminioIndiceAumento');
    const lblFinal = document.getElementById('lblPrecioFinalAluminio');
    const lblsLinea = document.querySelectorAll('.lblLineaPrecioFinal');

    function recalcularPrecioFinalAluminio() {
        const base = parseFloat(baseInput?.value) || 0;
        const ind = parseFloat(indInput?.value) || 0;
        const finalVal = Math.round((base * (1 + (ind / 100))) * 100) / 100;
        const fmt = '$ ' + finalVal.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (lblFinal) lblFinal.textContent = fmt;
        lblsLinea.forEach(el => el.textContent = fmt);
    }

    baseInput?.addEventListener('input', recalcularPrecioFinalAluminio);
    indInput?.addEventListener('input', recalcularPrecioFinalAluminio);

    // Sincronizar input active_tab
    function updateActiveTabInputs(tabId) {
        document.getElementById('activeTabInput').value = tabId;
        const cTab = document.getElementById('modalCrearActiveTab');
        if (cTab) cTab.value = tabId;
        const eTab = document.getElementById('modalEditarActiveTab');
        if (eTab) eTab.value = tabId;
        const dTab = document.getElementById('modalEliminarActiveTab');
        if (dTab) dTab.value = tabId;
        const tTab = document.getElementById('toggleActiveTab');
        if (tTab) tTab.value = tabId;
    }

    // Escuchar pestañas
    document.querySelectorAll('.cotizador-tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const tabId = this.getAttribute('data-tab');
            updateActiveTabInputs(tabId);
        });
    });

    // Inicializar con la pestaña actual
    const currentActiveBtn = document.querySelector('.cotizador-tab-btn.active');
    if (currentActiveBtn) {
        updateActiveTabInputs(currentActiveBtn.getAttribute('data-tab'));
    }

    // BOTONES "+ AGREGAR"
    document.querySelectorAll('.btn-abrir-crear').forEach(btn => {
        btn.addEventListener('click', function () {
            const cat = this.getAttribute('data-categoria');
            const tab = this.getAttribute('data-tab') || 'tab-' + cat;
            updateActiveTabInputs(tab);

            document.getElementById('modalCrearCategoria').value = cat;
            document.getElementById('crear_nombre').value = '';
            document.getElementById('crear_precio').value = '';
            document.getElementById('crear_descripcion').value = '';

            const titulos = {
                vidrio: '+ Agregar Variante de Vidrio',
                espejo: '+ Agregar Espejo / Terminación',
                mosquitero: '+ Agregar Componente de Mosquitero',
                mampara: '+ Agregar Modelo de Mampara',
                servicio: '+ Agregar Servicio Adicional'
            };
            document.getElementById('modalCrearTitle').textContent = titulos[cat] || '+ Agregar Producto';

            const precioLabels = {
                vidrio: 'Precio de Venta ($ / m²)',
                espejo: 'Tarifa ($)',
                mosquitero: 'Precio ($)',
                mampara: 'Precio Fijo por Unidad ($)',
                servicio: 'Tarifa Predeterminada ($)'
            };
            document.getElementById('lblCrearPrecio').textContent = (precioLabels[cat] || 'Precio ($)') + ' *';

            // Mostrar campos condicionales
            document.getElementById('groupCrearMosquiteroSubtipo').style.display = (cat === 'mosquitero') ? 'block' : 'none';
            document.getElementById('groupCrearEspejoUnidad').style.display = (cat === 'espejo') ? 'block' : 'none';
            document.getElementById('groupCrearMamparaImagen').style.display = (cat === 'mampara') ? 'block' : 'none';

            const groupVidrioUsos = document.getElementById('groupCrearVidrioUsos');
            if (groupVidrioUsos) {
                groupVidrioUsos.style.display = (cat === 'vidrio') ? 'block' : 'none';
                document.getElementById('crear_uso_ventana').checked = true;
                document.getElementById('crear_uso_individual').checked = true;
            }

            document.getElementById('modalCrearTarifaOverlay').classList.add('active');
            document.getElementById('crear_nombre').focus();
        });
    });

    // BOTONES "EDITAR"
    document.querySelectorAll('.btn-editar-tarifa').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const cat = this.getAttribute('data-categoria');
            const tab = this.getAttribute('data-tab') || 'tab-' + cat;
            updateActiveTabInputs(tab);

            const form = document.getElementById('formEditarTarifa');
            form.action = baseUrl + '/' + id + '/editar';

            document.getElementById('editar_id').value = id;
            document.getElementById('editar_nombre').value = this.getAttribute('data-nombre') || '';
            document.getElementById('editar_precio').value = this.getAttribute('data-precio') || '0';
            document.getElementById('editar_descripcion').value = this.getAttribute('data-descripcion') || '';
            document.getElementById('editar_activo').checked = (this.getAttribute('data-activo') === '1');

            const groupMamImg = document.getElementById('groupEditarMamparaImagen');
            if (groupMamImg) {
                if (cat === 'mampara') {
                    groupMamImg.style.display = 'block';
                    document.getElementById('editar_imagen_tipologia').value = this.getAttribute('data-imagen') || '';
                } else {
                    groupMamImg.style.display = 'none';
                }
            }

            const groupVidrioEdit = document.getElementById('groupEditarVidrioUsos');
            if (groupVidrioEdit) {
                if (cat === 'vidrio') {
                    groupVidrioEdit.style.display = 'block';
                    document.getElementById('editar_uso_ventana').checked = (this.getAttribute('data-uso-ventana') === '1');
                    document.getElementById('editar_uso_individual').checked = (this.getAttribute('data-uso-individual') === '1');
                } else {
                    groupVidrioEdit.style.display = 'none';
                }
            }

            document.getElementById('modalEditarTarifaOverlay').classList.add('active');
            document.getElementById('editar_nombre').focus();
        });
    });

    // BOTONES "ACTIVAR / DESACTIVAR"
    document.querySelectorAll('.btn-toggle-activo').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const tab = this.getAttribute('data-tab');
            updateActiveTabInputs(tab);

            const form = document.getElementById('formToggleActivoOculto');
            form.action = baseUrl + '/' + id + '/toggle-activo';
            form.submit();
        });
    });

    // BOTONES "ELIMINAR"
    document.querySelectorAll('.btn-eliminar-tarifa').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            const enUso = (this.getAttribute('data-en-uso') === '1');
            const tab = this.getAttribute('data-tab');
            updateActiveTabInputs(tab);

            const form = document.getElementById('formEliminarTarifa');
            form.action = baseUrl + '/' + id + '/eliminar';

            document.getElementById('eliminar_id').value = id;
            document.getElementById('eliminar_nombre_tarifa').textContent = nombre;

            const avisoEnUso = document.getElementById('avisoEnUso');
            const avisoSinUso = document.getElementById('avisoSinUso');
            const btnSubmit = document.getElementById('btnConfirmarEliminar');

            if (enUso) {
                avisoEnUso.style.display = 'block';
                avisoSinUso.style.display = 'none';
                btnSubmit.textContent = 'Desactivar Tarifa';
                btnSubmit.style.background = '#d97706';
                btnSubmit.style.borderColor = '#b45309';
            } else {
                avisoEnUso.style.display = 'none';
                avisoSinUso.style.display = 'block';
                btnSubmit.textContent = 'Eliminar Definitivamente';
                btnSubmit.style.background = '#dc2626';
                btnSubmit.style.borderColor = '#b91c1c';
            }

            document.getElementById('modalEliminarTarifaOverlay').classList.add('active');
        });
    });

    // Validar alta de tarifa
    document.getElementById('formCrearTarifa')?.addEventListener('submit', function (e) {
        const cat = document.getElementById('modalCrearCategoria')?.value;
        if (cat === 'vidrio') {
            const v = document.getElementById('crear_uso_ventana')?.checked;
            const i = document.getElementById('crear_uso_individual')?.checked;
            if (!v && !i) {
                e.preventDefault();
                alert('Debe seleccionar al menos un uso comercial habilitado para el vidrio (Ventanas o Venta directa).');
                return false;
            }
        }
    });

    // Validar edición de tarifa
    document.getElementById('formEditarTarifa')?.addEventListener('submit', function (e) {
        const groupVidrio = document.getElementById('groupEditarVidrioUsos');
        if (groupVidrio && groupVidrio.style.display !== 'none') {
            const activo = document.getElementById('editar_activo')?.checked;
            const v = document.getElementById('editar_uso_ventana')?.checked;
            const i = document.getElementById('editar_uso_individual')?.checked;
            if (activo && !v && !i) {
                e.preventDefault();
                alert('Una variante de vidrio activa debe tener al menos un uso comercial habilitado (Ventanas o Venta directa).');
                return false;
            }
        }
    });

    // Validar guardado masivo desde la tabla
    document.getElementById('formTarifasCotizador')?.addEventListener('submit', function (e) {
        const rows = document.querySelectorAll('#tab-vidrios tbody tr');
        for (let r of rows) {
            const chkActivo = r.querySelector('input[name*="[activo]"]');
            const isActivo = chkActivo ? (chkActivo.value === '1') : true;
            if (isActivo) {
                const chkVentana = r.querySelector('.chk-tabla-vidrio-ventana');
                const chkIndiv = r.querySelector('.chk-tabla-vidrio-individual');
                if (chkVentana && chkIndiv && !chkVentana.checked && !chkIndiv.checked) {
                    e.preventDefault();
                    const nombre = r.querySelector('strong')?.textContent.trim() || 'Vidrio';
                    alert(`La variante '${nombre}' está activa y debe tener al menos un uso comercial habilitado (Ventanas o Venta directa).`);
                    return false;
                }
            }
        }
    });

    // Sincronizar checkboxes de la tabla con el botón de editar de la fila
    document.querySelectorAll('.chk-tabla-vidrio-ventana, .chk-tabla-vidrio-individual').forEach(chk => {
        chk.addEventListener('change', function() {
            const tr = this.closest('tr');
            const btnEdit = tr ? tr.querySelector('.btn-editar-tarifa') : null;
            if (btnEdit) {
                const chkV = tr.querySelector('.chk-tabla-vidrio-ventana');
                const chkI = tr.querySelector('.chk-tabla-vidrio-individual');
                if (chkV) btnEdit.setAttribute('data-uso-ventana', chkV.checked ? '1' : '0');
                if (chkI) btnEdit.setAttribute('data-uso-individual', chkI.checked ? '1' : '0');
            }
        });
    });

    // Cerrar con Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModales();
        }
    });
});
</script>
