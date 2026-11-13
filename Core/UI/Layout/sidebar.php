<?php
declare(strict_types=1);

use App\Core\Auth\Auth;
use App\Core\Http\ModuleLoader;

/** @var array<string, mixed> $company */
/** @var string $activeNav */
$activeNav = $activeNav ?? 'inicio';

$isAdmin = Auth::isAdmin();

// Descubrimiento dinámico de módulos activos mediante Core\Http\ModuleLoader
$activeModules = ModuleLoader::getActiveNavigation();

// Mapa de íconos SVG reutilizables para el sidebar
$icons = [
    'inicio'        => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
    'users'         => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>',
    'document-text' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
    'lightning'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>',
    'tag'           => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>',
    'grid'          => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
    'folder'        => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>',
    'currency'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    'cube'          => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
    'ticket'        => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
    'user-group'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
    'cog'           => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
    'shopping-cart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>',
    'chart-bar'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
];

// Estructura de secciones y catálogo general del sistema
$sections = [
    'Ventas' => [
        ['id' => 'ventas', 'label' => 'Ventas', 'icon' => 'shopping-cart', 'permission' => 'ventas.ver'],
        ['id' => 'cotizador', 'label' => 'Cotizador', 'icon' => 'lightning', 'url' => '/cotizador', 'permission' => 'cotizador.ver'], 
    ],
    
        'Finanzas' => [
        [
            'id' => 'caja',
            'label' => 'Caja',
            'icon' => 'currency',
            'permission' => 'caja.ver',
            'subitems' => [
                ['id' => 'caja', 'label' => 'Control diario', 'url' => '/caja', 'permission' => 'caja.ver'],
                ['id' => 'caja_movimientos', 'label' => 'Movimientos', 'url' => '/caja/movimientos', 'permission' => 'caja.historial.ver'],
                ['id' => 'caja_cierres', 'label' => 'Cierres', 'url' => '/caja/cierres', 'role' => 'admin', 'permission' => 'caja.historial.ver'],
            ],
        ],
    ],
    'Administración' => [
        ['id' => 'estadisticas', 'label' => 'Estadísticas', 'icon' => 'chart-bar', 'role' => 'admin'],
        ['id' => 'clientes', 'label' => 'Clientes', 'icon' => 'users', 'permission' => 'clientes.ver'],
        ['id' => 'presupuestos', 'label' => 'Presupuestos', 'icon' => 'document-text', 'permission' => 'presupuestos.ver'],
        ['id' => 'facturacion', 'label' => 'Facturación', 'icon' => 'currency', 'permission' => 'facturacion.ver'],
        ['id' => 'articulos', 'label' => 'Artículos', 'icon' => 'cube', 'permission' => 'articulos.ver'],
        ['id' => 'precios', 'label' => 'Lista de Precios', 'icon' => 'tag', 'permission' => 'articulos.ver'],
        ['id' => 'stock', 'label' => 'Pañol / Stock', 'icon' => 'cube', 'permission' => 'stock.ver'],
        ['id' => 'compras', 'label' => 'Compras', 'icon' => 'cube'],
    ],
    
    'Recursos Humanos' => [
        ['id' => 'empleados', 'label' => 'Empleados', 'icon' => 'user-group', 'permission' => 'empleados.ver'],
    ],

    'Operaciones' => [
        ['id' => 'etiquetas', 'label' => 'Etiquetas', 'icon' => 'ticket', 'permission' => 'presupuestos.ver'],
    ],

    'Sistema' => [
        ['id' => 'usuarios', 'label' => 'Usuarios', 'icon' => 'user-group', 'role' => 'admin', 'permission' => 'usuarios.administrar'],
        ['id' => 'configuracion', 'label' => 'Configuración', 'icon' => 'cog', 'role' => 'admin', 'permission' => 'configuracion.ver'],
        ['id' => 'actualizaciones', 'label' => 'Actualizaciones', 'icon' => 'lightning', 'role' => 'admin', 'permission' => 'usuarios.administrar'],
    ],
];
?>
<aside class="app-sidebar">
    <!-- BRAND LOGO & TITLE -->
    <div class="sidebar-header">
            <a href="<?= url('/') ?>" class="sidebar-brand-wrapper" title="<?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?> &bull; <?= htmlspecialchars((string)company('nombre_corto', 'Gestión'), ENT_QUOTES) ?>">
                <div class="sidebar-brand-logo-box">
                    <?php
                    $sidebarLogo = (string)company('logo', '');
                    $sidebarLogoUrl = asset($sidebarLogo);
                    $companyName = (string)company('nombre_comercial', 'Sistema de Gestión');
                    $companyInitial = (string)company('inicial', mb_substr($companyName, 0, 1) ?: 'G');
                    ?>
                    <?php if ($sidebarLogoUrl !== ''): ?>
                        <img src="<?= $sidebarLogoUrl ?>" alt="<?= htmlspecialchars($companyName, ENT_QUOTES) ?>" class="sidebar-brand-logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                        <span class="sidebar-brand-logo-fallback" style="display:none; width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg, var(--brand-primary, #d97706), var(--brand-accent, #f59e0b)); color:#ffffff; font-weight:800; font-size:18px; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(217,119,6,0.3);"><?= htmlspecialchars($companyInitial, ENT_QUOTES) ?></span>
                    <?php else: ?>
                        <span class="sidebar-brand-logo-fallback" style="display:inline-flex; width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg, var(--brand-primary, #d97706), var(--brand-accent, #f59e0b)); color:#ffffff; font-weight:800; font-size:18px; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(217,119,6,0.3);"><?= htmlspecialchars($companyInitial, ENT_QUOTES) ?></span>
                    <?php endif; ?>
                </div>
                <div class="sidebar-brand-sub"><?= htmlspecialchars((string)company('slogan', 'Sistema Integral de Gestión Comercial'), ENT_QUOTES) ?></div>
            </a>
            <a href="<?= url('/') ?>" class="sidebar-brand-compact" title="<?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?>">
                <?= htmlspecialchars($companyInitial, ENT_QUOTES) ?>
            </a>
        </div>

        <!-- NAVIGATION LINKS -->
        <div class="sidebar-nav-container">
            <ul class="sidebar-nav-list">
                <!-- INICIO (OPCIÓN GLOBAL) -->
                <li>
                    <a href="<?= url('/') ?>" class="nav-link <?= $activeNav === 'inicio' ? 'active' : '' ?>">
                        <div class="nav-link-main">
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <?= $icons['inicio'] ?>
                            </svg>
                            <span>Inicio</span>
                        </div>
                    </a>
                </li>

                <!-- SECCIONES MODULARES -->
                <?php foreach ($sections as $sectionLabel => $items): ?>
                    <?php
                    $visibleItems = array_filter($items, function(array $it) use ($isAdmin, $activeModules): bool {
                        $itemId = (string)$it['id'];
                        $reqRole = $it['role'] ?? ($activeModules[$itemId]['role'] ?? null);
                        if ($reqRole === 'admin' && !$isAdmin && !Auth::can('usuarios.administrar')) {
                            return false;
                        }
                        if ($itemId === 'usuarios' && !$isAdmin && !Auth::can('usuarios.administrar')) {
                            return false;
                        }
                        $reqPerm = $it['permission'] ?? ($activeModules[$itemId]['permission'] ?? null);
                        if ($reqPerm !== null && !Auth::can($reqPerm)) {
                            return false;
                        }
                        return true;
                    });
                    if (empty($visibleItems)) {
                        continue;
                    }
                    ?>
                    <li class="sidebar-section-label"><?= htmlspecialchars($sectionLabel, ENT_QUOTES) ?></li>

                    <?php foreach ($visibleItems as $item): ?>
                        <?php
                        $itemId = (string)$item['id'];
                        $isDiscovered = isset($activeModules[$itemId]);
                        $moduleData = $isDiscovered ? $activeModules[$itemId] : null;

                        $label = $moduleData['label'] ?? $item['label'];
                        $url = $moduleData['url'] ?? '#';
                        $badge = $moduleData['badge'] ?? 'Próx.';
                        $badgeClass = $moduleData['badge_class'] ?? 'badge-subtle';
                        $iconKey = $moduleData['icon'] ?? $item['icon'] ?? 'document-text';
                        $svgPath = $icons[$iconKey] ?? $icons['document-text'];
                        $subitems = $item['subitems'] ?? null;
                        $hasActiveSub = $subitems && in_array($activeNav, array_column($subitems, 'id'), true);
                        $isActive = ($activeNav === $itemId) || $hasActiveSub;
                        ?>

                        <li>
                            <?php if ($isDiscovered): ?>
                                <a href="<?= htmlspecialchars(url($url), ENT_QUOTES) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                                    <div class="nav-link-main">
                                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <?= $svgPath ?>
                                        </svg>
                                        <span><?= htmlspecialchars($label, ENT_QUOTES) ?></span>
                                    </div>
                                    <?php if ($badge !== '' && mb_strtoupper($badge) !== 'ACTIVO'): ?>
                                        <span class="nav-badge <?= htmlspecialchars($badgeClass, ENT_QUOTES) ?>"><?= htmlspecialchars($badge, ENT_QUOTES) ?></span>
                                    <?php endif; ?>
                                </a>
                                <?php if (!empty($subitems)): ?>
                                    <ul class="sidebar-subnav" style="list-style:none; margin:3px 0 6px 0; padding-left:34px; display:flex; flex-direction:column; gap:2px;">
                                        <?php foreach ($subitems as $sub): ?>
                                            <?php
                                            $subRole = $sub['role'] ?? null;
                                            if ($subRole === 'admin' && !$isAdmin) {
                                                continue;
                                            }
                                            $subPerm = $sub['permission'] ?? null;
                                            if ($subPerm !== null && !Auth::can($subPerm)) {
                                                continue;
                                            }
                                            $isSubActive = ($activeNav === $sub['id']);
                                            ?>
                                            <li>
                                                <a href="<?= htmlspecialchars(url($sub['url']), ENT_QUOTES) ?>" class="nav-sublink <?= $isSubActive ? 'active' : '' ?>" style="display:block; padding:4px 8px; font-size:12px; border-radius:5px; color:<?= $isSubActive ? 'var(--brand-accent)' : '#94a3b8' ?>; background:<?= $isSubActive ? 'rgba(217, 119, 6, 0.12)' : 'transparent' ?>; text-decoration:none; font-weight:<?= $isSubActive ? '700' : '500' ?>; transition:all 0.15s ease;">
                                                    &bull; <?= htmlspecialchars($sub['label'], ENT_QUOTES) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="#" class="nav-link disabled" title="Módulo en planificación" onclick="event.preventDefault();">
                                    <div class="nav-link-main">
                                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <?= $svgPath ?>
                                        </svg>
                                        <span><?= htmlspecialchars($label, ENT_QUOTES) ?></span>
                                    </div>
                                    <span class="nav-badge badge-subtle">PRÓX.</span>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        </div>

    <!-- PIE TÉCNICO DISCRETO DEL SIDEBAR -->
    <?php if ($isAdmin): ?>
    <div class="sidebar-footer">
        <a href="<?= url('/presupuestos/diagnostico') ?>" class="nav-link" style="font-size:12px; color:var(--text-dim); padding:6px 8px;" title="Herramienta técnica interna para análisis de planillas Excel de WinProject">
            <div class="nav-link-main">
                <svg class="nav-icon" style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                <span>Diagnóstico WinProject</span>
            </div>
            <span style="font-size:9px; background:rgba(255,255,255,0.06); padding:2px 5px; border-radius:4px; font-weight:700;">DEV</span>
        </a>
    </div>
    <?php endif; ?>
</aside>