<?php
declare(strict_types=1);

use App\Core\Auth\Auth;

/** @var array<string, mixed> $company */
$companyName = (string)company('nombre_comercial', 'Sistema de Gestión');

$authUser = Auth::user();
$authNombre = $authUser['nombre'] ?? 'Administrador';
$authRol = ($authUser['rol'] ?? 'admin') === 'admin' ? 'Admin' : 'Operador';
$isAdmin = ($authUser['rol'] ?? 'admin') === 'admin';
$initials = strtoupper(mb_substr($authNombre, 0, 2));
if ($initials === '') {
    $initials = 'AD';
}
?>
<header class="app-header">
    <!-- DERECHA: NOTIFICACIONES, EMPRESA Y USUARIO -->
    <div class="header-actions">
        <!-- Notificaciones visuales -->
        <button type="button" class="header-icon-btn" title="Notificaciones del sistema" onclick="event.preventDefault();">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <span class="header-notif-dot"></span>
        </button>

        <!-- Nombre de la empresa -->
        <div class="header-company-pill">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:var(--brand-accent);">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <span><?= htmlspecialchars($companyName, ENT_QUOTES) ?></span>
        </div>

        <!-- Usuario actual -->
        <div class="header-user-pill" title="Usuario: <?= htmlspecialchars($authNombre, ENT_QUOTES) ?> (<?= htmlspecialchars($authRol, ENT_QUOTES) ?>)">
            <div class="user-avatar" style="<?= $isAdmin ? 'background: linear-gradient(135deg, #a855f7, #6366f1);' : 'background: linear-gradient(135deg, #3b82f6, #0284c7);' ?>">
                <?= htmlspecialchars($initials, ENT_QUOTES) ?>
            </div>
            <span class="user-name"><?= htmlspecialchars($authNombre, ENT_QUOTES) ?></span>
            <span style="font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 4px; <?= $isAdmin ? 'background: rgba(168, 85, 247, 0.15); color: #a855f7;' : 'background: rgba(59, 130, 246, 0.15); color: #3b82f6;' ?>">
                <?= htmlspecialchars($authRol, ENT_QUOTES) ?>
            </span>
        </div>

        <!-- Cerrar Sesión -->
        <form method="post" action="<?= url('/logout') ?>" style="margin: 0; padding: 0; display: inline-flex;">
            <button type="submit" class="header-icon-btn" title="Cerrar sesión" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.25); cursor: pointer; background: transparent; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; width: auto; height: 38px; border-radius: 8px;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span style="font-size: 12px; font-weight: 700; color: #ef4444;">Cerrar sesión</span>
            </button>
        </form>
    </div>
</header>

