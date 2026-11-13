<?php
declare(strict_types=1);

use App\Modules\Usuarios\Domain\Usuario;

/** @var bool $esEdicion */
/** @var Usuario|null $usuario */
/** @var string|null $error */
/** @var array<string, mixed> $datos */
/** @var array<int, array{id: int, codigo: string, nombre: string, descripcion: ?string}> $rolesDisponibles */
/** @var array<string, array<string>> $rolePermsMap */
/** @var array<string, array<int, array{id: int, codigo: string, modulo: string, descripcion: string}>> $permisosCatalogo */

$titulo = $esEdicion ? 'Editar Usuario' : 'Nuevo Usuario';
$subtitulo = $esEdicion
    ? 'Modifique los datos de perfil, roles base y permisos granulares de la cuenta.'
    : 'Complete los datos para habilitar un nuevo acceso y configure sus roles y permisos.';

$valNombre = (string)($datos['nombre'] ?? ($usuario->nombre ?? ''));
$valUsuario = (string)($datos['usuario'] ?? ($usuario->usuario ?? ''));
$valActivo = isset($datos['activo'])
    ? filter_var($datos['activo'], FILTER_VALIDATE_BOOLEAN)
    : ($usuario->activo ?? true);

// Roles actuales seleccionados
$rolesActuales = [];
if (isset($datos['roles']) && is_array($datos['roles'])) {
    $rolesActuales = array_values(array_filter(array_map('trim', $datos['roles'])));
} elseif ($usuario !== null && !empty($usuario->roles)) {
    $rolesActuales = $usuario->roles;
} elseif ($usuario !== null) {
    $cod = $usuario->rolCodigo ?? $usuario->rol;
    $rolesActuales = [$cod === 'operador' ? 'ventas' : $cod];
} else {
    // Por defecto en nuevo usuario: Ventas / Recepción
    $rolesActuales = ['ventas'];
}

// Catálogo de roles con metadatos de presentación Murano
$catalogoRolesPreset = [
    'admin' => [
        'nombre'      => 'Administrador',
        'descripcion' => 'Acceso y control total del sistema, configuración, usuarios y auditoría integral.',
        'color'       => '#a855f7',
        'bg_tint'     => 'rgba(168, 85, 247, 0.08)',
        'border'      => 'rgba(168, 85, 247, 0.35)',
    ],
    'ventas' => [
        'nombre'      => 'Ventas / Recepción',
        'descripcion' => 'Atención comercial, clientes, presupuestos y ventas TPV de mostrador.',
        'color'       => '#3b82f6',
        'bg_tint'     => 'rgba(59, 130, 246, 0.08)',
        'border'      => 'rgba(59, 130, 246, 0.35)',
    ],
    'deposito' => [
        'nombre'      => 'Depósito / Pañol',
        'descripcion' => 'Control físico de stock: ingresos, egresos y ajustes de inventario.',
        'color'       => '#f59e0b',
        'bg_tint'     => 'rgba(245, 158, 11, 0.08)',
        'border'      => 'rgba(245, 158, 11, 0.35)',
    ],
    'taller' => [
        'nombre'      => 'Taller / Producción',
        'descripcion' => 'Operarios de taller: presupuestos confirmados, stock y etiquetas.',
        'color'       => '#10b981',
        'bg_tint'     => 'rgba(16, 185, 129, 0.08)',
        'border'      => 'rgba(16, 185, 129, 0.35)',
    ],
    'consulta' => [
        'nombre'      => 'Consulta / Solo lectura',
        'descripcion' => 'Acceso de solo lectura para auditoría y visualización sin edición.',
        'color'       => '#64748b',
        'bg_tint'     => 'rgba(100, 116, 139, 0.08)',
        'border'      => 'rgba(100, 116, 139, 0.35)',
    ],
];

// Fallback de matriz de roles si viniese vacía
$rolePermsMapSafe = !empty($rolePermsMap) ? $rolePermsMap : [];

// Metadatos de presentación (títulos e iconos) para módulos
$modulosMetadatos = [
    'clientes' => [
        'titulo' => 'Clientes',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
    ],
    'presupuestos' => [
        'titulo' => 'Presupuestos',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
    ],
    'ventas' => [
        'titulo' => 'Ventas',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    ],
    'caja' => [
        'titulo' => 'Caja y Tesorería',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    ],
    'stock' => [
        'titulo' => 'Stock y Pañol',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
    ],
    'facturacion' => [
        'titulo' => 'Facturación',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>',
    ],
    'articulos' => [
        'titulo' => 'Artículos y Precios',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
    ],
    'empleados' => [
        'titulo' => 'Empleados',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    ],
    'configuracion' => [
        'titulo' => 'Configuración',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    ],
    'cotizador' => [
        'titulo' => 'Cotizador',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
    ],
    'usuarios' => [
        'titulo' => 'Usuarios',
        'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
    ],
];

// Estructura de módulos canónicos construida dinámicamente desde el catálogo de la BD
$modulosCanónicos = [];
if (!empty($permisosCatalogo) && is_array($permisosCatalogo)) {
    foreach ($permisosCatalogo as $modKey => $pItems) {
        $meta = $modulosMetadatos[$modKey] ?? [
            'titulo' => ucfirst((string)$modKey),
            'icono'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>',
        ];

        $permsMap = [];
        foreach ($pItems as $item) {
            $permsMap[$item['codigo']] = $item['descripcion'];
        }

        $modulosCanónicos[$modKey] = [
            'titulo'   => $meta['titulo'],
            'icono'    => $meta['icono'],
            'permisos' => $permsMap,
        ];
    }
}

// Lista plana de todos los permisos presentes en el catálogo
$allPermsList = [];
foreach ($modulosCanónicos as $mInfo) {
    foreach (array_keys($mInfo['permisos']) as $pCod) {
        $allPermsList[] = (string)$pCod;
    }
}
$allPermsList = array_values(array_unique($allPermsList));
$totalPermisosCatalogo = count($allPermsList);

// Garantizar que admin contenga la totalidad del catálogo
if (!isset($rolePermsMapSafe['admin']) || count($rolePermsMapSafe['admin']) < $totalPermisosCatalogo) {
    $rolePermsMapSafe['admin'] = $allPermsList;
}

// Cálculo de permisos iniciales
$permisosActuales = [];
if (isset($datos['permisos']) && is_array($datos['permisos'])) {
    $permisosActuales = array_values(array_filter(array_map('trim', $datos['permisos'])));
} elseif ($usuario !== null && !empty($usuario->permisos)) {
    // Si estamos editando un usuario existente, usar sus permisos efectivos completos (roles base + excepciones)
    $permisosActuales = $usuario->permisos;
} elseif ($usuario !== null && !empty($usuario->id) && class_exists(\App\Core\Auth\Auth::class)) {
    $repoAuth = \App\Core\Auth\Auth::getRepository();
    if ($repoAuth instanceof \App\Modules\Usuarios\Repositories\MySqlUsuarioRepository) {
        $permisosActuales = $repoAuth->getPermisosPorUsuario((int)$usuario->id);
    }
} else {
    // Modo nuevo usuario: unión de permisos de los roles seleccionados
    $unionInicial = [];
    foreach ($rolesActuales as $r) {
        if ($r === 'admin') {
            $unionInicial = $rolePermsMapSafe['admin'];
            break;
        }
        if (isset($rolePermsMapSafe[$r])) {
            $unionInicial = array_merge($unionInicial, $rolePermsMapSafe[$r]);
        }
    }
    $permisosActuales = array_values(array_unique($unionInicial));
}
?>

<!-- BREADCRUMB -->
<div class="breadcrumb" style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-dim); margin-bottom: 16px;">
    <a href="<?= url('/') ?>" style="color: var(--text-muted); text-decoration: none;">Inicio</a>
    <span>/</span>
    <a href="<?= url('/usuarios') ?>" style="color: var(--text-muted); text-decoration: none;">Usuarios</a>
    <span>/</span>
    <span style="color: var(--text-primary); font-weight: 600;"><?= htmlspecialchars($titulo, ENT_QUOTES) ?></span>
</div>

<div style="max-width: 820px; margin: 0 auto;">
    <div class="card" style="padding: 32px;">
        <div style="margin-bottom: 24px;">
            <h1 style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px 0;">
                <?= htmlspecialchars($titulo, ENT_QUOTES) ?>
            </h1>
            <p style="font-size: 13px; color: var(--text-muted); margin: 0;">
                <?= htmlspecialchars($subtitulo, ENT_QUOTES) ?>
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); color: #fca5a5; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($error, ENT_QUOTES) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= $esEdicion ? url('/usuarios/' . urlencode((string)$usuario->id) . '/editar') : url('/usuarios/nuevo') ?>" autocomplete="off" id="form-usuario">
            <?= \App\Core\Security\Csrf::field() ?>

            <!-- DATOS BÁSICOS -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <!-- NOMBRE COMPLETO -->
                <div>
                    <label for="nombre" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">
                        Nombre y Apellido <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($valNombre, ENT_QUOTES) ?>" required
                           placeholder="Ej: Marcelo Rossi"
                           style="width: 100%; padding: 10px 14px; background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 14px; outline: none; box-sizing: border-box;">
                </div>

                <!-- NOMBRE DE USUARIO -->
                <div>
                    <label for="usuario" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">
                        Nombre de Usuario <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($valUsuario, ENT_QUOTES) ?>" required
                           placeholder="Ej: mrossi"
                           style="width: 100%; padding: 10px 14px; background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-family: var(--font-mono, monospace); font-size: 14px; outline: none; box-sizing: border-box;">
                </div>
            </div>

            <!-- CONTRASEÑA -->
            <div style="margin-bottom: 24px;">
                <label for="password" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">
                    Contraseña <?= $esEdicion ? '<span style="color: var(--text-dim); font-weight: 400;">(Opcional)</span>' : '<span style="color: #ef4444;">*</span>' ?>
                </label>
                <input type="password" id="password" name="password" <?= $esEdicion ? '' : 'required' ?>
                       placeholder="<?= $esEdicion ? 'Dejar en blanco para conservar la contraseña actual' : 'Mínimo 8 caracteres' ?>"
                       style="width: 100%; padding: 10px 14px; background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 14px; outline: none; box-sizing: border-box;">
                <span style="font-size: 11px; color: var(--text-dim); display: block; margin-top: 4px;">
                    Nunca se almacena en texto plano. Se procesa mediante hashing criptográfico seguro bcrypt/argon2.
                </span>
            </div>

            <!-- 1. ROLES BASE (CHECKBOXES MULTI-ROL) -->
            <div style="margin-bottom: 24px; padding-top: 6px; border-top: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; margin-top: 14px;">
                    <div>
                        <label style="display: block; font-size: 14px; font-weight: 800; color: var(--text-primary); margin: 0 0 2px 0;">
                            Roles Base
                        </label>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 0;">
                            Los roles funcionan como conjuntos de permisos. Seleccione uno o más roles para sumar sus funcionalidades.
                        </p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr; gap: 10px;">
                    <?php foreach ($catalogoRolesPreset as $rolCod => $rolInfo): ?>
                        <?php
                            $isChecked = in_array($rolCod, $rolesActuales, true);
                            $borderStyle = $isChecked ? "1px solid {$rolInfo['border']}" : "1px solid var(--border-color)";
                            $bgStyle = $isChecked ? $rolInfo['bg_tint'] : "var(--bg-surface)";
                        ?>
                        <label class="role-card-label" data-role="<?= htmlspecialchars($rolCod, ENT_QUOTES) ?>"
                               style="display: flex; align-items: flex-start; gap: 14px; padding: 12px 16px; border: <?= $borderStyle ?>; background: <?= $bgStyle ?>; border-radius: 10px; cursor: pointer; transition: all 0.2s ease;">
                            <input type="checkbox" name="roles[]" value="<?= htmlspecialchars($rolCod, ENT_QUOTES) ?>"
                                   class="role-checkbox"
                                   <?= $isChecked ? 'checked' : '' ?>
                                   style="width: 18px; height: 18px; accent-color: <?= $rolInfo['color'] ?>; margin-top: 2px; cursor: pointer;">
                            <div style="flex: 1;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-weight: 700; color: var(--text-primary); font-size: 14px;">
                                        <?= htmlspecialchars($rolInfo['nombre'], ENT_QUOTES) ?>
                                    </span>
                                    <?php if ($rolCod === 'admin'): ?>
                                        <span class="badge" style="font-size: 10px; padding: 1px 6px; background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3);">
                                            Acceso total
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 12px; color: var(--text-muted); margin-top: 3px; line-height: 1.4;">
                                    <?= htmlspecialchars($rolInfo['descripcion'], ENT_QUOTES) ?>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. PERMISOS AVANZADOS (COLLAPSIBLE / ACCORDION) -->
            <div style="margin-bottom: 28px; border: 1px solid var(--border-color); border-radius: 12px; background: var(--bg-surface); overflow: hidden;">
                <!-- HEADER DEL ACCORDION -->
                <div id="accordion-header" style="padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none; background: rgba(255, 255, 255, 0.02);" onclick="toggleAccordion();">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(59, 130, 246, 0.12); color: #3b82f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        </div>
                        <div>
                            <div style="font-size: 14px; font-weight: 800; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                                Permisos avanzados
                            </div>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                                Visualice la unión de permisos efectivos o personalice excepciones granulares.
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span id="badge-contador-permisos" class="badge" style="font-size: 11px; padding: 4px 10px; border-radius: 20px; font-weight: 700; background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3);">
                            <?= count($permisosActuales) ?> de <?= $totalPermisosCatalogo ?> activos
                        </span>
                        <button type="button" class="btn btn-secondary" style="padding: 4px 10px; font-size: 12px; border-radius: 6px; display: flex; align-items: center; gap: 6px;">
                            <span id="accordion-toggle-text">Mostrar</span>
                            <svg id="accordion-chevron" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="transition: transform 0.25s ease;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- CONTENIDO DEL ACCORDION (COLAPSADO POR DEFECTO) -->
                <div id="advanced-perms-content" style="display: none; padding: 20px; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.15);">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
                        <?php foreach ($modulosCanónicos as $modKey => $modInfo): ?>
                            <div style="background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 10px; padding: 14px 16px;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                    <div style="color: #94a3b8; display: flex; align-items: center;">
                                        <?= $modInfo['icono'] ?>
                                    </div>
                                    <div style="font-size: 13px; font-weight: 800; color: var(--text-primary); text-transform: uppercase; letter-spacing: 0.5px;">
                                        <?= htmlspecialchars($modInfo['titulo'], ENT_QUOTES) ?>
                                    </div>
                                </div>

                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <?php foreach ($modInfo['permisos'] as $permCod => $permLabel): ?>
                                        <?php 
                                            $esAdminPerm = ($permCod === 'cotizador.precios');
                                            $tieneAdminRol = in_array('admin', $rolesActuales, true);
                                            $permChecked = in_array($permCod, $permisosActuales, true) && (!$esAdminPerm || $tieneAdminRol); 
                                            $permDisabled = $esAdminPerm && !$tieneAdminRol;
                                        ?>
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: <?= $permDisabled ? 'not-allowed' : 'pointer' ?>; user-select: none; <?= $permDisabled ? 'opacity: 0.6;' : '' ?>">
                                            <input type="checkbox" name="permisos[]" id="perm_<?= str_replace('.', '_', (string)$permCod) ?>" value="<?= htmlspecialchars($permCod, ENT_QUOTES) ?>"
                                                   class="permission-checkbox"
                                                   data-modulo="<?= htmlspecialchars($modKey, ENT_QUOTES) ?>"
                                                   <?= $permChecked ? 'checked' : '' ?>
                                                   <?= $permDisabled ? 'disabled' : '' ?>
                                                   style="width: 16px; height: 16px; accent-color: #3b82f6; cursor: <?= $permDisabled ? 'not-allowed' : 'pointer' ?>;">
                                            <span style="font-size: 13px; color: var(--text-primary); font-weight: 600;">
                                                <?= htmlspecialchars($permLabel, ENT_QUOTES) ?>
                                                <?php if ($esAdminPerm): ?>
                                                    <span style="font-size: 10px; color: #a855f7; font-weight: 700; margin-left: 4px; background: rgba(168,85,247,0.12); padding: 2px 6px; border-radius: 4px;">(Exclusivo Admin)</span>
                                                <?php endif; ?>
                                            </span>
                                            <span style="font-size: 10px; color: var(--text-dim); font-family: var(--font-mono, monospace); margin-left: auto;">
                                                <?= htmlspecialchars($permCod, ENT_QUOTES) ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ESTADO ACTIVO -->
            <div style="margin-bottom: 28px; padding: 14px 18px; background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">Cuenta Activa</div>
                    <div style="font-size: 12px; color: var(--text-muted);">
                        Permite o bloquea el inicio de sesión del usuario en la plataforma.
                    </div>
                </div>
                <label style="position: relative; display: inline-block; width: 44px; height: 24px; margin: 0; cursor: pointer;">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" <?= $valActivo ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: <?= $valActivo ? '#22c55e' : '#64748b' ?>; transition: .3s; border-radius: 24px;" onclick="this.style.backgroundColor = this.previousElementSibling.checked ? '#64748b' : '#22c55e';"></span>
                </label>
            </div>

            <!-- BOTONES DE ACCIÓN -->
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <a href="<?= url('/usuarios') ?>" class="btn btn-secondary">
                    Cancelar
                </a>
                <button type="submit" class="btn btn-primary" style="font-weight: 700; padding: 10px 24px;">
                    <?= $esEdicion ? 'Guardar Cambios' : 'Crear Usuario' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    // Matriz de presets de roles
    const rolePermsMap = <?= json_encode($rolePermsMapSafe, JSON_UNESCAPED_UNICODE) ?>;
    const allPermsList = <?= json_encode($allPermsList, JSON_UNESCAPED_UNICODE) ?>;

    const roleCards = {
        'admin': { color: '#a855f7', bg: 'rgba(168, 85, 247, 0.08)', border: 'rgba(168, 85, 247, 0.35)' },
        'ventas': { color: '#3b82f6', bg: 'rgba(59, 130, 246, 0.08)', border: 'rgba(59, 130, 246, 0.35)' },
        'deposito': { color: '#f59e0b', bg: 'rgba(245, 158, 11, 0.08)', border: 'rgba(245, 158, 11, 0.35)' },
        'taller': { color: '#10b981', bg: 'rgba(16, 185, 129, 0.08)', border: 'rgba(16, 185, 129, 0.35)' },
        'consulta': { color: '#64748b', bg: 'rgba(100, 116, 139, 0.08)', border: 'rgba(100, 116, 139, 0.35)' }
    };

    function updateRoleCardVisuals() {
        document.querySelectorAll('.role-card-label').forEach(label => {
            const rCod = label.getAttribute('data-role');
            const cb = label.querySelector('.role-checkbox');
            const styling = roleCards[rCod] || { color: '#3b82f6', bg: 'rgba(59, 130, 246, 0.08)', border: 'rgba(59, 130, 246, 0.35)' };

            if (cb && cb.checked) {
                label.style.borderColor = styling.border;
                label.style.background = styling.bg;
            } else {
                label.style.borderColor = 'var(--border-color)';
                label.style.background = 'var(--bg-surface)';
            }
        });
    }

    function updateCounter() {
        const total = document.querySelectorAll('.permission-checkbox').length;
        const checkedCount = document.querySelectorAll('.permission-checkbox:checked').length;
        const badge = document.getElementById('badge-contador-permisos');
        if (badge) {
            badge.textContent = `${checkedCount} de ${total} activos`;
            if (checkedCount === total) {
                badge.style.background = 'rgba(168, 85, 247, 0.15)';
                badge.style.color = '#c084fc';
                badge.style.borderColor = 'rgba(168, 85, 247, 0.3)';
            } else if (checkedCount > 0) {
                badge.style.background = 'rgba(59, 130, 246, 0.15)';
                badge.style.color = '#60a5fa';
                badge.style.borderColor = 'rgba(59, 130, 246, 0.3)';
            } else {
                badge.style.background = 'rgba(100, 116, 139, 0.15)';
                badge.style.color = '#94a3b8';
                badge.style.borderColor = 'rgba(100, 116, 139, 0.3)';
            }
        }
    }

    function onRoleSelectionChanged() {
        const checkedBoxes = Array.from(document.querySelectorAll('.role-checkbox:checked'));
        const checkedRoleCodes = checkedBoxes.map(cb => cb.value);

        updateRoleCardVisuals();

        const isAdmin = checkedRoleCodes.includes('admin');

        // Calcular unión de permisos
        const unionSet = new Set();
        if (isAdmin) {
            allPermsList.forEach(p => unionSet.add(p));
        } else {
            checkedRoleCodes.forEach(r => {
                if (rolePermsMap[r]) {
                    rolePermsMap[r].forEach(p => unionSet.add(p));
                }
            });
        }

        // Marcar o desmarcar checkboxes de permisos efectivos
        document.querySelectorAll('.permission-checkbox').forEach(cb => {
            if (cb.value === 'cotizador.precios') {
                if (!isAdmin) {
                    cb.checked = false;
                    cb.disabled = true;
                    if (cb.parentElement) {
                        cb.parentElement.style.opacity = '0.6';
                        cb.parentElement.style.cursor = 'not-allowed';
                    }
                } else {
                    cb.disabled = false;
                    cb.checked = true;
                    if (cb.parentElement) {
                        cb.parentElement.style.opacity = '1';
                        cb.parentElement.style.cursor = 'pointer';
                    }
                }
            } else {
                cb.checked = unionSet.has(cb.value);
            }
        });

        updateCounter();
    }

    // Escuchar cambios en los checkboxes de roles
    document.querySelectorAll('.role-checkbox').forEach(cb => {
        cb.addEventListener('change', onRoleSelectionChanged);
    });

    // Escuchar cambios manuales en los checkboxes de permisos granulares
    document.querySelectorAll('.permission-checkbox').forEach(cb => {
        cb.addEventListener('change', updateCounter);
    });

    // Inicializar estilos y contador
    updateRoleCardVisuals();
    updateCounter();

    // Función de toggle del accordion
    window.toggleAccordion = function() {
        const content = document.getElementById('advanced-perms-content');
        const chevron = document.getElementById('accordion-chevron');
        const toggleText = document.getElementById('accordion-toggle-text');

        if (!content) return;

        if (content.style.display === 'none' || content.style.display === '') {
            content.style.display = 'block';
            if (chevron) chevron.style.transform = 'rotate(180deg)';
            if (toggleText) toggleText.textContent = 'Ocultar';
        } else {
            content.style.display = 'none';
            if (chevron) chevron.style.transform = 'rotate(0deg)';
            if (toggleText) toggleText.textContent = 'Mostrar';
        }
    };
})();
</script>
