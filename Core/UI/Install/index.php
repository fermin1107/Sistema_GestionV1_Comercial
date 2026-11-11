<?php

declare(strict_types=1);

/** @var string $status ('ready', 'success', 'already_installed', 'key_missing') */
/** @var string|null $error */
/** @var array<string, mixed>|null $old */
/** @var string|null $empresa */
/** @var string|null $admin_usuario */
/** @var int|null $migraciones_count */

$old = $old ?? [];
$nombreEmpresa = htmlspecialchars((string)($old['nombre_empresa'] ?? 'Mi Empresa'), ENT_QUOTES);
$adminUsuario = htmlspecialchars((string)($old['admin_usuario'] ?? 'admin'), ENT_QUOTES);
$adminNombre = htmlspecialchars((string)($old['admin_nombre'] ?? 'Administrador'), ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador Web &bull; MuranoV2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #d97706;
            --brand-primary-hover: #b45309;
            --brand-accent: #f59e0b;
            --bg-dark: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.9);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --danger: #ef4444;
            --success: #10b981;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at 50% 20%, #1e293b 0%, var(--bg-dark) 100%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
        }
        .install-card {
            width: 100%;
            max-width: 520px;
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 40px 36px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.05);
        }
        .header {
            text-align: center;
            margin-bottom: 28px;
        }
        .logo-box {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--brand-accent), var(--brand-primary));
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            box-shadow: 0 10px 20px -5px rgba(217, 119, 6, 0.4);
        }
        .logo-box svg {
            width: 32px;
            height: 32px;
            stroke: #fff;
            stroke-width: 2;
            fill: none;
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #fff;
            margin-bottom: 6px;
        }
        .subtitle {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.5;
        }
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }
        .alert-warning {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: #fde68a;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
        }
        .alert-info {
            background: rgba(59, 130, 246, 0.15);
            border: 1px solid rgba(59, 130, 246, 0.4);
            color: #93c5fd;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
        }
        .input-hint {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            height: 44px;
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 0 14px;
            color: #fff;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s ease;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
            background: rgba(15, 23, 42, 0.9);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 46px;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-primary-hover));
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(217, 119, 6, 0.35);
            margin-top: 8px;
        }
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(217, 119, 6, 0.45);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #cbd5e1;
            box-shadow: none;
            margin-top: 12px;
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            box-shadow: none;
        }
        code {
            background: rgba(0, 0, 0, 0.35);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: var(--brand-accent);
        }
        .footer-note {
            margin-top: 24px;
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 16px;
        }
    </style>
</head>
<body>

<div class="install-card">
    <div class="header">
        <div class="logo-box">
            <svg viewBox="0 0 24 24">
                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
            </svg>
        </div>
        <h1>MuranoV2</h1>
        <p class="subtitle">Instalación Limpia &bull; Asistente Web</p>
    </div>

    <?php if ($status === 'already_installed'): ?>
        <div class="alert alert-info">
            <div>
                <strong>Sistema ya instalado</strong><br>
                Esta instalación de MuranoV2 ya se encuentra inicializada y operativa. Por motivos de seguridad, el instalador web está desactivado de manera permanente.
            </div>
        </div>
        <a href="<?= \App\Core\Support\Url::to('/login') ?>" class="btn">Ir al Inicio de Sesión</a>

    <?php elseif ($status === 'key_missing'): ?>
        <div class="alert alert-warning">
            <div>
                <strong>Clave de instalación no configurada</strong><br>
                Para autorizar la instalación web en este servidor, debe definir una clave privada <code>INSTALL_KEY</code> en su archivo local de configuración:
                <div style="margin-top: 8px;">
                    <code>config/database_local.php</code>
                </div>
                <div style="margin-top: 6px; font-size: 13px;">
                    Ejemplo: <code>'INSTALL_KEY' =&gt; 'mi_clave_secreta_123',</code>
                </div>
            </div>
        </div>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;">
            Una vez guardado el archivo en el servidor, actualice esta página para continuar.
        </p>
        <button onclick="window.location.reload();" class="btn btn-secondary">Actualizar Página</button>

    <?php elseif ($status === 'success'): ?>
        <div class="alert alert-success">
            <div>
                <strong style="font-size: 16px;">¡Instalación completada con éxito!</strong>
                <p style="margin-top: 6px; font-size: 13px;">
                    El sistema MuranoV2 ha sido instalado para la empresa <strong><?= htmlspecialchars((string)$empresa, ENT_QUOTES) ?></strong>.
                </p>
                <ul style="margin: 8px 0 0 16px; font-size: 12px; line-height: 1.6;">
                    <li><?= (int)($migraciones_count ?? 33) ?> migraciones aplicadas correctamente.</li>
                    <li>Catálogo de 5 roles y matriz de 37 permisos RBAC inicializados.</li>
                    <li>Usuario administrador <code><?= htmlspecialchars((string)$admin_usuario, ENT_QUOTES) ?></code> creado.</li>
                </ul>
            </div>
        </div>
        <a href="<?= \App\Core\Support\Url::to('/login') ?>" class="btn">Ingresar al Sistema</a>

    <?php else: ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <div>
                    <strong>Atención</strong><br>
                    <?= htmlspecialchars((string)$error, ENT_QUOTES) ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= \App\Core\Support\Url::to('/instalar') ?>">
            <?= \App\Core\Security\Csrf::field() ?>

            <div class="form-group">
                <label for="install_key">Clave de Instalación Privada *</label>
                <input type="password" id="install_key" name="install_key" required autocomplete="off" placeholder="Definida en database_local.php">
                <div class="input-hint">Valor configurado en <code>INSTALL_KEY</code> para autorizar esta acción.</div>
            </div>

            <div class="form-group">
                <label for="nombre_empresa">Nombre de la Empresa o Taller *</label>
                <input type="text" id="nombre_empresa" name="nombre_empresa" required value="<?= $nombreEmpresa ?>" placeholder="Ej: Carpintería San Martín">
                <div class="input-hint">Razón social o nombre comercial para presupuestos y tickets.</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="admin_usuario">Usuario Administrador *</label>
                    <input type="text" id="admin_usuario" name="admin_usuario" required value="<?= $adminUsuario ?>" placeholder="admin">
                </div>
                <div class="form-group">
                    <label for="admin_nombre">Nombre Completo *</label>
                    <input type="text" id="admin_nombre" name="admin_nombre" required value="<?= $adminNombre ?>" placeholder="Administrador">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="admin_password">Contraseña Administrador *</label>
                    <input type="password" id="admin_password" name="admin_password" required minlength="8" placeholder="Mínimo 8 caracteres">
                </div>
                <div class="form-group">
                    <label for="admin_password_confirm">Confirmar Contraseña *</label>
                    <input type="password" id="admin_password_confirm" name="admin_password_confirm" required minlength="8" placeholder="Repita la contraseña">
                </div>
            </div>

            <button type="submit" class="btn" id="btn-submit" onclick="this.innerHTML='Instalando... por favor espere'; this.style.opacity='0.7';">
                Ejecutar Instalación Limpia
            </button>
        </form>
    <?php endif; ?>

    <div class="footer-note">
        MuranoV2 &bull; Sistema Integral de Gestión Comercial &bull; Arquitectura White-Label
    </div>
</div>

</body>
</html>
