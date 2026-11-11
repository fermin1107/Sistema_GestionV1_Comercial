<?php

declare(strict_types=1);

/** @var string|null $error */
/** @var string $usuario */
/** @var array<string, mixed> $company */
$companyName = (string)company('nombre_comercial', 'Sistema de Gestión');
$slogan = (string)company('slogan', 'Sistema Integral de Gestión Comercial &bull; Carpintería de Aluminio');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión &bull; <?= htmlspecialchars($companyName, ENT_QUOTES) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="<?= asset((string)company('favicon', company('favicon_path', 'assets/img/logo-murano.png'))) ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/theme.css') ?>">
    <?php
    $themePrimary = (string)company('theme.color_primario', '#d97706');
    $themeAccent = (string)company('theme.color_accent', '#f59e0b');
    ?>
    <style>
        :root {
            --brand-primary: <?= htmlspecialchars($themePrimary, ENT_QUOTES) ?>;
            --brand-accent: <?= htmlspecialchars($themeAccent, ENT_QUOTES) ?>;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at 50% 20%, #1e293b 0%, #0f172a 100%);
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: rgba(30, 41, 59, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 40px 36px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.05);
        }
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-logo-box {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--brand-accent), var(--brand-primary));
            border-radius: 14px;
            padding: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }
        .login-logo-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .login-title {
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.3px;
            margin-bottom: 6px;
        }
        .login-subtitle {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.4;
        }
        .login-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 8px;
        }
        .form-input {
            width: 100%;
            padding: 12px 14px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid #334155;
            border-radius: 8px;
            color: #ffffff;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
            outline: none;
        }
        .form-input:focus {
            border-color: var(--brand-accent, #f59e0b);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
            background: rgba(15, 23, 42, 0.9);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--brand-accent, #f59e0b) 0%, var(--brand-primary, #d97706) 100%);
            color: #0f172a;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.1s, opacity 0.2s, box-shadow 0.2s;
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-login:hover {
            opacity: 0.95;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
        }
        .btn-login:active {
            transform: scale(0.99);
        }
        .login-footer {
            margin-top: 28px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="login-logo-box">
            <?php
            $loginLogo = (string)company('logo_login', company('logo', ''));
            $loginLogoUrl = asset($loginLogo);
            ?>
            <?php if ($loginLogoUrl !== ''): ?>
                <img src="<?= $loginLogoUrl ?>" alt="<?= htmlspecialchars((string)company('nombre_comercial', 'Empresa'), ENT_QUOTES) ?>" class="login-logo-img" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
            <?php endif; ?>
            <span style="<?= $loginLogoUrl !== '' ? 'display:none;' : 'display:inline-flex;' ?> width:48px; height:48px; border-radius:12px; background:linear-gradient(135deg, var(--brand-primary, #d97706), var(--brand-accent, #f59e0b)); color:#ffffff; font-weight:800; font-size:24px; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(217,119,6,0.3);"><?= htmlspecialchars((string)company('inicial', 'M'), ENT_QUOTES) ?></span>
        </div>
        <h1 class="login-title"><?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?></h1>
        <p class="login-subtitle">Gestión Comercial &bull; Versión 2.0 &bull; Fermín 2026</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="login-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= htmlspecialchars($error, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('/login') ?>" autocomplete="off">
        <?= \App\Core\Security\Csrf::field() ?>
        <div class="form-group">
            <label class="form-label" for="input-usuario">Usuario</label>
            <input type="text" id="input-usuario" name="usuario" class="form-input" 
                   value="<?= htmlspecialchars($usuario ?? '', ENT_QUOTES) ?>" 
                   placeholder="Ingrese su nombre de usuario" required autofocus>
        </div>

        <div class="form-group">
            <label class="form-label" for="input-password">Contraseña</label>
            <input type="password" id="input-password" name="password" class="form-input" 
                   placeholder="Ingrese su contraseña" required>
        </div>

        <button type="submit" class="btn-login" id="btn-submit-login">
            <span>Ingresar al Sistema</span>
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
            </svg>
        </button>
    </form>

    <div class="login-footer">
        Acceso restringido a personal autorizado &bull; <?= htmlspecialchars($companyName, ENT_QUOTES) ?>
    </div>
</div>

</body>
</html>
