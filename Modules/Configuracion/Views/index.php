<?php

declare(strict_types=1);

/** @var array<string, mixed> $cfg */
/** @var string|null $mensajeExito */

$conds = $cfg['condiciones_comerciales'] ?? [];
$theme = $cfg['theme'] ?? [];
$obsList = $conds['observaciones_default'] ?? [];
$obsTexto = is_array($obsList) ? implode("\n", $obsList) : (string)$obsList;

$colorPrimario = (string)($theme['color_primario'] ?? '#d97706');
$colorPrimarioHover = (string)($theme['color_primario_hover'] ?? '#b45309');
$colorAccent = (string)($theme['color_accent'] ?? '#f59e0b');
$colorGold = (string)($theme['color_gold'] ?? '#fbbf24');
$sidebarBg = (string)($theme['sidebar_bg'] ?? '#14171a');

// Asegurar que para el input type="color" tengamos 7 caracteres (#rrggbb)
$hex6 = static function (string $val, string $fallback): string {
    $v = trim($val);
    if (preg_match('/^#?([a-fA-F0-9]{6})/', $v, $m)) {
        return '#' . strtolower($m[1]);
    }
    return $fallback;
};
?>

<div style="max-width: 1040px; margin: 0 auto; padding-bottom: 40px;">

    <!-- CABECERA DE LA PANTALLA -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px 0; display: flex; align-items: center; gap: 10px;">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" style="color: var(--brand-primary);"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Configuración de la Empresa</span>
            </h1>
            <p style="font-size: 13.5px; color: var(--text-muted); margin: 0;">
                Personalice la identidad corporativa, datos comerciales, condiciones por defecto y colores de marca en tiempo real (White-Label).
            </p>
        </div>
        <div>
            <a href="<?= url('/actualizaciones') ?>" class="btn btn-secondary btn-action" style="height: 36px; padding: 0 16px; font-size: 13px; font-weight: 700; text-decoration: none;" title="Gestionar versiones, estado del esquema y actualizaciones de la base de datos">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Actualizaciones del Sistema
            </a>
        </div>
    </div>

    <!-- MENSAJE DE ÉXITO FLASH -->
    <?php if (!empty($mensajeExito)): ?>
        <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid #10b981; color: #047857; padding: 12px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span><?= htmlspecialchars($mensajeExito, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('/configuracion') ?>" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 24px;">
        <?= \App\Core\Security\Csrf::field() ?>

        <!-- TARJETA 1: IDENTIFICACIÓN Y MARCA -->
        <div class="section-panel" style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-top: 3px solid var(--brand-primary, #d97706);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color, #e2e8f0);">
                <span style="font-size: 16px; font-weight: 800; color: var(--text-primary);">1. Identidad de la Empresa</span>
                <span class="badge" style="background: rgba(217, 119, 6, 0.12); color: var(--brand-primary); font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Membrete & Sidebar</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Nombre Comercial <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="nombre_comercial" value="<?= htmlspecialchars((string)($cfg['nombre_comercial'] ?? ''), ENT_QUOTES) ?>" class="field-input" required style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Nombre Corto</label>
                    <input type="text" name="nombre_corto" value="<?= htmlspecialchars((string)($cfg['nombre_corto'] ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Murano" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Razón Social</label>
                    <input type="text" name="razon_social" value="<?= htmlspecialchars((string)($cfg['razon_social'] ?? ''), ENT_QUOTES) ?>" class="field-input" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">CUIT</label>
                    <input type="text" name="cuit" value="<?= htmlspecialchars((string)($cfg['cuit'] ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="30-XXXXXXXX-X" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Inicial (Sidebar Compacto)</label>
                    <input type="text" name="inicial" maxlength="2" value="<?= htmlspecialchars((string)($cfg['inicial'] ?? 'M'), ENT_QUOTES) ?>" class="field-input mono" style="width: 100%; text-transform: uppercase;">
                </div>

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Slogan / Subtítulo Institucional</label>
                    <input type="text" name="slogan" value="<?= htmlspecialchars((string)($cfg['slogan'] ?? ''), ENT_QUOTES) ?>" class="field-input" style="width: 100%;">
                </div>
            </div>
        </div>

        <!-- TARJETA 2: LOGOTIPOS E IDENTIDAD VISUAL (BRANDING) -->
        <div class="section-panel" style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-top: 3px solid #3b82f6;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color, #e2e8f0);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px; font-weight: 800; color: var(--text-primary);">2. Logotipos e Identidad Visual (Branding Corporativo)</span>
                    <span class="badge" style="background: rgba(59, 130, 246, 0.12); color: #2563eb; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Subdirectorios &bull; Sin Duplicación</span>
                </div>
                <span style="font-size: 12px; color: var(--text-muted);">Formatos admitidos: PNG, JPG, WEBP, ICO (máx 5MB)</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <!-- Logo Corporativo Principal -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <label style="font-weight: 700; font-size: 13.5px; margin-bottom: 6px; display: block; color: var(--text-primary);">
                            Logotipo Corporativo Principal <span style="color: #dc2626; font-size: 11px;">(Sidebar / PDF)</span>
                        </label>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 0 0 12px 0; line-height: 1.4;">
                            Única fuente de verdad institucional. Visible en sidebar, cotizador y presupuestos PDF.
                        </p>
                        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 12px; text-align: center; margin-bottom: 12px; min-height: 70px; display: flex; align-items: center; justify-content: center;">
                            <?php $currLogoCorp = asset((string)company('logo', '')); ?>
                            <?php if ($currLogoCorp !== ''): ?>
                                <img src="<?= $currLogoCorp ?>" alt="Logo Actual" style="max-height: 54px; max-width: 100%; object-fit: contain;">
                            <?php else: ?>
                                <span style="display:inline-flex; width:44px; height:44px; border-radius:10px; background:linear-gradient(135deg, var(--brand-primary, #d97706), var(--brand-accent, #f59e0b)); color:#ffffff; font-weight:800; font-size:22px; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(217,119,6,0.3);"><?= htmlspecialchars((string)company('inicial', 'G'), ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <input type="file" name="logo_archivo" accept="image/png,image/jpeg,image/webp" class="field-input" style="width: 100%; font-size: 12px; padding: 6px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748b; margin-top: 8px; cursor: pointer;">
                            <input type="checkbox" name="eliminar_logo" value="1">
                            <span>Restablecer al ícono ámbar institucional</span>
                        </label>
                    </div>
                </div>

                <!-- Logo Alternativo de Login -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <label style="font-weight: 700; font-size: 13.5px; margin-bottom: 6px; display: block; color: var(--text-primary);">
                            Logo Específico para Login <span style="color: #64748b; font-size: 11px; font-weight: 600;">(Opcional)</span>
                        </label>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 0 0 12px 0; line-height: 1.4;">
                            Alternativa exclusiva para la pantalla de acceso. Si no se define, hereda el Logo Principal.
                        </p>
                        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 12px; text-align: center; margin-bottom: 12px; min-height: 70px; display: flex; align-items: center; justify-content: center;">
                            <?php $currLogoLogin = asset((string)company('logo_login', company('logo', ''))); ?>
                            <?php if ($currLogoLogin !== ''): ?>
                                <img src="<?= $currLogoLogin ?>" alt="Logo Login Actual" style="max-height: 54px; max-width: 100%; object-fit: contain;">
                            <?php else: ?>
                                <span style="display:inline-flex; width:44px; height:44px; border-radius:10px; background:linear-gradient(135deg, var(--brand-primary, #d97706), var(--brand-accent, #f59e0b)); color:#ffffff; font-weight:800; font-size:22px; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(217,119,6,0.3);"><?= htmlspecialchars((string)company('inicial', 'G'), ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <input type="file" name="logo_login_archivo" accept="image/png,image/jpeg,image/webp" class="field-input" style="width: 100%; font-size: 12px; padding: 6px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748b; margin-top: 8px; cursor: pointer;">
                            <input type="checkbox" name="eliminar_logo_login" value="1">
                            <span>Usar automáticamente el Logotipo Principal</span>
                        </label>
                    </div>
                </div>

                <!-- Favicon del Navegador -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <label style="font-weight: 700; font-size: 13.5px; margin-bottom: 6px; display: block; color: var(--text-primary);">
                            Favicon del Navegador <span style="color: #64748b; font-size: 11px; font-weight: 600;">(Pestaña)</span>
                        </label>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 0 0 12px 0; line-height: 1.4;">
                            Icono visible en la pestaña del navegador (.ico, .png, .webp). Si se deja vacío, hereda el ícono ámbar.
                        </p>
                        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 12px; text-align: center; margin-bottom: 12px; min-height: 70px; display: flex; align-items: center; justify-content: center;">
                            <?php $currFavicon = asset((string)company('favicon', company('favicon_path', ''))); ?>
                            <?php if ($currFavicon !== ''): ?>
                                <img src="<?= $currFavicon ?>" alt="Favicon Actual" style="max-height: 36px; max-width: 36px; object-fit: contain;">
                            <?php else: ?>
                                <span style="display:inline-flex; width:32px; height:32px; border-radius:6px; background:#d97706; color:#ffffff; font-weight:800; font-size:16px; align-items:center; justify-content:center;"><?= htmlspecialchars((string)company('inicial', 'G'), ENT_QUOTES) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <input type="file" name="favicon_archivo" accept="image/x-icon,image/vnd.microsoft.icon,image/png,image/webp" class="field-input" style="width: 100%; font-size: 12px; padding: 6px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748b; margin-top: 8px; cursor: pointer;">
                            <input type="checkbox" name="eliminar_favicon" value="1">
                            <span>Restablecer al ícono ámbar predeterminado</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- TARJETA 3: CONTACTO Y UBICACIÓN -->
        <div class="section-panel" style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color, #e2e8f0);">
                <span style="font-size: 16px; font-weight: 800; color: var(--text-primary);">3. Contacto y Ubicación</span>
                <span class="badge" style="background: rgba(59, 130, 246, 0.12); color: #2563eb; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Pie de Presupuesto</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Dirección</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars((string)($cfg['direccion'] ?? ''), ENT_QUOTES) ?>" class="field-input" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Localidad / Ciudad</label>
                    <input type="text" name="localidad" value="<?= htmlspecialchars((string)($cfg['localidad'] ?? ''), ENT_QUOTES) ?>" class="field-input" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Provincia</label>
                    <input type="text" name="provincia" value="<?= htmlspecialchars((string)($cfg['provincia'] ?? ''), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Buenos Aires" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Código Postal</label>
                    <input type="text" name="codigo_postal" value="<?= htmlspecialchars((string)($cfg['codigo_postal'] ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="ej. C1044AAT" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Teléfono Comercial</label>
                    <input type="text" name="telefono" value="<?= htmlspecialchars((string)($cfg['telefono'] ?? ''), ENT_QUOTES) ?>" class="field-input mono" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars((string)($cfg['email'] ?? ''), ENT_QUOTES) ?>" class="field-input" style="width: 100%;">
                </div>

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Sitio Web (Genera QR automático en PDF)</label>
                    <input type="text" name="web" value="<?= htmlspecialchars((string)($cfg['web'] ?? ''), ENT_QUOTES) ?>" class="field-input mono" placeholder="www.miempresa.com.ar" style="width: 100%;">
                </div>
            </div>
        </div>

        <!-- TARJETA 3: PALETA DE COLORES Y TEMA VISUAL (BRANDING) -->
        <div class="section-panel" style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-top: 3px solid var(--brand-accent, #f59e0b);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color, #e2e8f0);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px; font-weight: 800; color: var(--text-primary);">4. Colores Corporativos y Tema Visual</span>
                    <span class="badge" style="background: rgba(245, 158, 11, 0.12); color: var(--brand-primary); font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Impacto en Vivo en todo el Sistema</span>
                </div>
                <button type="button" id="btnRestaurarMurano" class="btn btn-secondary" style="font-size: 12px; padding: 4px 10px; cursor: pointer;">
                    Restablecer colores oficiales de Murano
                </button>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px;">
                <!-- Color Primario -->
                <div class="field-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                    <label class="field-label" style="font-weight: 700; font-size: 12.5px; margin-bottom: 6px; display: block;">Color Primario</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="color" id="picker_color_primario" value="<?= htmlspecialchars($hex6($colorPrimario, '#d97706'), ENT_QUOTES) ?>" style="width: 36px; height: 36px; border: none; padding: 0; background: transparent; cursor: pointer; border-radius: 4px;">
                        <input type="text" name="color_primario" id="color_primario" value="<?= htmlspecialchars($hex6($colorPrimario, '#d97706'), ENT_QUOTES) ?>" class="field-input mono" style="font-weight: 700; text-transform: lowercase;">
                    </div>
                    <small style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">Botones y encabezados</small>
                </div>

                <!-- Color Hover -->
                <div class="field-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                    <label class="field-label" style="font-weight: 700; font-size: 12.5px; margin-bottom: 6px; display: block;">Hover Primario</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="color" id="picker_color_primario_hover" value="<?= htmlspecialchars($hex6($colorPrimarioHover, '#b45309'), ENT_QUOTES) ?>" style="width: 36px; height: 36px; border: none; padding: 0; background: transparent; cursor: pointer; border-radius: 4px;">
                        <input type="text" name="color_primario_hover" id="color_primario_hover" value="<?= htmlspecialchars($hex6($colorPrimarioHover, '#b45309'), ENT_QUOTES) ?>" class="field-input mono" style="font-weight: 700; text-transform: lowercase;">
                    </div>
                    <small style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">Estado activo/hover</small>
                </div>

                <!-- Color Accent -->
                <div class="field-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                    <label class="field-label" style="font-weight: 700; font-size: 12.5px; margin-bottom: 6px; display: block;">Color de Acento</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="color" id="picker_color_accent" value="<?= htmlspecialchars($hex6($colorAccent, '#f59e0b'), ENT_QUOTES) ?>" style="width: 36px; height: 36px; border: none; padding: 0; background: transparent; cursor: pointer; border-radius: 4px;">
                        <input type="text" name="color_accent" id="color_accent" value="<?= htmlspecialchars($hex6($colorAccent, '#f59e0b'), ENT_QUOTES) ?>" class="field-input mono" style="font-weight: 700; text-transform: lowercase;">
                    </div>
                    <small style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">Bordes e ítems activos</small>
                </div>

                <!-- Color Gold -->
                <div class="field-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                    <label class="field-label" style="font-weight: 700; font-size: 12.5px; margin-bottom: 6px; display: block;">Color Dorado / Alerta</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="color" id="picker_color_gold" value="<?= htmlspecialchars($hex6($colorGold, '#fbbf24'), ENT_QUOTES) ?>" style="width: 36px; height: 36px; border: none; padding: 0; background: transparent; cursor: pointer; border-radius: 4px;">
                        <input type="text" name="color_gold" id="color_gold" value="<?= htmlspecialchars($hex6($colorGold, '#fbbf24'), ENT_QUOTES) ?>" class="field-input mono" style="font-weight: 700; text-transform: lowercase;">
                    </div>
                    <small style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">Detalles luminosos</small>
                </div>

                <!-- Fondo Sidebar -->
                <div class="field-group" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px;">
                    <label class="field-label" style="font-weight: 700; font-size: 12.5px; margin-bottom: 6px; display: block;">Fondo del Sidebar</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="color" id="picker_sidebar_bg" value="<?= htmlspecialchars($hex6($sidebarBg, '#14171a'), ENT_QUOTES) ?>" style="width: 36px; height: 36px; border: none; padding: 0; background: transparent; cursor: pointer; border-radius: 4px;">
                        <input type="text" name="sidebar_bg" id="sidebar_bg" value="<?= htmlspecialchars($hex6($sidebarBg, '#14171a'), ENT_QUOTES) ?>" class="field-input mono" style="font-weight: 700; text-transform: lowercase;">
                    </div>
                    <small style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">Fondo barra lateral</small>
                </div>
            </div>

            <!-- Mini Previsualizador en vivo -->
            <div style="background: #0f172a; border-radius: 8px; padding: 16px; color: #f8fafc; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span id="preview_avatar" style="width: 36px; height: 36px; border-radius: 8px; background: <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; color: #ffffff;">M</span>
                    <div>
                        <div style="font-size: 13px; font-weight: 700;">Previsualización de Estilo</div>
                        <div style="font-size: 11px; color: #94a3b8;">Cambie los colores arriba para ver la combinación</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" id="preview_btn" style="background: <?= htmlspecialchars($colorPrimario, ENT_QUOTES) ?>; color: #ffffff; border: none; border-radius: 6px; padding: 8px 16px; font-size: 13px; font-weight: 700; cursor: default;">
                        Botón Primario
                    </button>
                    <span id="preview_badge" style="border: 1px solid <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>; color: <?= htmlspecialchars($colorAccent, ENT_QUOTES) ?>; border-radius: 4px; padding: 4px 8px; font-size: 11px; font-weight: 700;">
                        Item Activo
                    </span>
                </div>
            </div>
        </div>

        <!-- TARJETA 4: CONDICIONES COMERCIALES POR DEFECTO -->
        <div class="section-panel" style="background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-top: 3px solid #10b981;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color, #e2e8f0);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px; font-weight: 800; color: var(--text-primary);">5. Condiciones Comerciales por Defecto</span>
                    <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #059669; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">Presupuestos Nuevos</span>
                </div>
                <span style="font-size: 12px; color: var(--text-muted);">Los presupuestos existentes conservan sus snapshots intactos</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Anticipo por Defecto</label>
                    <input type="text" name="cond_anticipo" value="<?= htmlspecialchars((string)($conds['anticipo'] ?? '60%'), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 60%" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Saldo por Defecto</label>
                    <input type="text" name="cond_saldo" value="<?= htmlspecialchars((string)($conds['saldo'] ?? '40%'), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 40%" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Plazo de Entrega</label>
                    <input type="text" name="cond_plazo_entrega" value="<?= htmlspecialchars((string)($conds['plazo_entrega'] ?? '45/60 DIAS'), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 45/60 DIAS" style="width: 100%;">
                </div>

                <div class="field-group">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Validez de Oferta</label>
                    <input type="text" name="cond_validez_oferta" value="<?= htmlspecialchars((string)($conds['validez_oferta'] ?? '15 días'), ENT_QUOTES) ?>" class="field-input" placeholder="ej. 15 días" style="width: 100%;">
                </div>

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Cláusula de Ajuste</label>
                    <input type="text" name="cond_clausula_ajuste" value="<?= htmlspecialchars((string)($conds['clausula_ajuste'] ?? 'Índice C.A.C.'), ENT_QUOTES) ?>" class="field-input" placeholder="ej. Índice C.A.C." style="width: 100%;">
                </div>

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label class="field-label" style="font-weight: 700; font-size: 13px; margin-bottom: 6px; display: block;">Observaciones Comerciales por Defecto (una por línea)</label>
                    <textarea name="cond_observaciones_default" rows="3" class="field-input" placeholder="Líneas que figurarán automáticamente en nuevos presupuestos..." style="width: 100%; resize: vertical;"><?= htmlspecialchars($obsTexto, ENT_QUOTES) ?></textarea>
                </div>
            </div>
        </div>

        <!-- BOTÓN DE GUARDADO FLOTANTE/INFERIOR -->
        <div style="display: flex; justify-content: flex-end; align-items: center; gap: 14px; padding-top: 10px;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 28px; font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Guardar Configuración
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const colorFields = [
        { text: 'color_primario', picker: 'picker_color_primario' },
        { text: 'color_primario_hover', picker: 'picker_color_primario_hover' },
        { text: 'color_accent', picker: 'picker_color_accent' },
        { text: 'color_gold', picker: 'picker_color_gold' },
        { text: 'sidebar_bg', picker: 'picker_sidebar_bg' }
    ];

    function updatePreview() {
        const prim = document.getElementById('color_primario').value;
        const acc = document.getElementById('color_accent').value;
        const av = document.getElementById('preview_avatar');
        const btn = document.getElementById('preview_btn');
        const bdg = document.getElementById('preview_badge');
        if (av) av.style.background = prim;
        if (btn) btn.style.background = prim;
        if (bdg) {
            bdg.style.color = acc;
            bdg.style.borderColor = acc;
        }
    }

    colorFields.forEach(function (f) {
        const textInput = document.getElementById(f.text);
        const pickerInput = document.getElementById(f.picker);
        if (textInput && pickerInput) {
            pickerInput.addEventListener('input', function () {
                textInput.value = pickerInput.value;
                updatePreview();
            });
            textInput.addEventListener('input', function () {
                const val = textInput.value.trim();
                if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                    pickerInput.value = val;
                }
                updatePreview();
            });
        }
    });

    const btnRestaurar = document.getElementById('btnRestaurarMurano');
    if (btnRestaurar) {
        btnRestaurar.addEventListener('click', function () {
            const defaults = {
                'color_primario': '#d97706',
                'color_primario_hover': '#b45309',
                'color_accent': '#f59e0b',
                'color_gold': '#fbbf24',
                'sidebar_bg': '#14171a'
            };
            for (const key in defaults) {
                const txt = document.getElementById(key);
                const pck = document.getElementById('picker_' + key);
                if (txt) txt.value = defaults[key];
                if (pck) pck.value = defaults[key];
            }
            updatePreview();
        });
    }
});
</script>
