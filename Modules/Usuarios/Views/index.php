<?php
declare(strict_types=1);

use App\Modules\Usuarios\Domain\Usuario;

/** @var array<int, Usuario> $usuarios */
/** @var array<string, int> $metricas */
/** @var string $busqueda */
/** @var string|null $filtroRol */
/** @var string $filtroEstado */
/** @var string|null $currentUserId */
?>

<!-- ENCABEZADO PRINCIPAL DEL MÓDULO -->
<div class="module-header">
    <div class="module-header-title">
        <div class="module-title-row">
            <h1 class="module-title">Usuarios y Permisos</h1>
            <span class="badge badge-active" style="font-size:12px;"><?= (int)($metricas['total'] ?? 0) ?> registrados</span>
        </div>
        <p class="module-subtitle">
            Administración centralizada de cuentas de acceso, roles (Administrador y Operador) y control de seguridad.
        </p>
    </div>

    <!-- ACCIONES SUPERIORES -->
    <div class="module-actions">
        <a href="<?= url('/usuarios/nuevo') ?>" class="btn btn-primary" title="Dar de alta un nuevo usuario">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            + Nuevo Usuario
        </a>
    </div>
</div>

<!-- TARJETAS DE MÉTRICAS KPI -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card" style="padding: 16px; display: flex; align-items: center; gap: 14px;">
        <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(245, 158, 11, 0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--text-dim); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Total Usuarios</div>
            <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);"><?= (int)$metricas['total'] ?></div>
        </div>
    </div>

    <div class="card" style="padding: 16px; display: flex; align-items: center; gap: 14px;">
        <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(168, 85, 247, 0.12); color: #a855f7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--text-dim); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Administradores</div>
            <div style="font-size: 24px; font-weight: 800; color: #a855f7;"><?= (int)$metricas['admins'] ?></div>
        </div>
    </div>

    <div class="card" style="padding: 16px; display: flex; align-items: center; gap: 14px;">
        <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(59, 130, 246, 0.12); color: #3b82f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--text-dim); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Operadores</div>
            <div style="font-size: 24px; font-weight: 800; color: #3b82f6;"><?= (int)$metricas['operadores'] ?></div>
        </div>
    </div>

    <div class="card" style="padding: 16px; display: flex; align-items: center; gap: 14px;">
        <div style="width: 44px; height: 44px; border-radius: 10px; background: rgba(34, 197, 94, 0.12); color: #22c55e; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--text-dim); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Cuentas Activas</div>
            <div style="font-size: 24px; font-weight: 800; color: #22c55e;"><?= (int)$metricas['activos'] ?></div>
        </div>
    </div>
</div>

<!-- BARRA DE FILTROS Y BÚSQUEDA -->
<div class="filter-search-bar" style="margin-bottom: 20px;">
    <!-- FILTROS POR ESTADO -->
    <div class="filter-tabs">
        <a href="<?= url('/' . 'usuarios?estado=todos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($filtroRol ? '&rol=' . urlencode($filtroRol) : '')) ?>" 
           class="filter-tab <?= $filtroEstado === 'todos' ? 'active' : '' ?>">
            Todos
        </a>
        <a href="<?= url('/' . 'usuarios?estado=activos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($filtroRol ? '&rol=' . urlencode($filtroRol) : '')) ?>" 
           class="filter-tab <?= $filtroEstado === 'activos' ? 'active' : '' ?>">
            Activos
        </a>
        <a href="<?= url('/' . 'usuarios?estado=inactivos' . ($busqueda !== '' ? '&q=' . urlencode($busqueda) : '') . ($filtroRol ? '&rol=' . urlencode($filtroRol) : '')) ?>" 
           class="filter-tab <?= $filtroEstado === 'inactivos' ? 'active' : '' ?>">
            Inactivos
        </a>
    </div>

    <!-- BUSCADOR -->
    <form action="<?= url('/usuarios') ?>" method="GET" class="search-box-form">
        <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES) ?>">
        <?php if ($filtroRol): ?>
            <input type="hidden" name="rol" value="<?= htmlspecialchars($filtroRol, ENT_QUOTES) ?>">
        <?php endif; ?>
        <svg class="search-box-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" 
               placeholder="Buscar por nombre o usuario..." class="search-box-input">
        <?php if ($busqueda !== ''): ?>
            <a href="<?= url('/' . 'usuarios?estado=' . (urlencode($filtroEstado))) ?>" style="position: absolute; right: 10px; color: var(--text-dim); text-decoration: none; font-size: 14px;" title="Limpiar búsqueda">&times;</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLA DE USUARIOS -->
<div class="table-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Nombre Completo</th>
                    <th style="width: 140px;">Rol</th>
                    <th style="width: 120px;">Estado</th>
                    <th style="width: 160px;">Actualizado</th>
                    <th style="width: 220px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="table-empty-state" style="padding: 48px; text-align: center; color: var(--text-dim);">
                                <svg style="width: 36px; height: 36px; margin-bottom: 12px; opacity: 0.5;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <p style="font-weight: 600; color: var(--text-muted); margin-bottom: 4px;">No se encontraron usuarios</p>
                                <p style="font-size: 13px;">No hay registros que coincidan con los filtros aplicados.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usuarios as $u): ?>
                        <?php
                            $isSelf = ($currentUserId === $u->id);
                            $initials = mb_substr($u->nombre, 0, 2);
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 34px; height: 34px; border-radius: 8px; background: <?= $u->esAdmin() ? 'linear-gradient(135deg, #a855f7, #6366f1)' : 'linear-gradient(135deg, #3b82f6, #0284c7)' ?>; color: #fff; font-weight: 700; font-size: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <?= htmlspecialchars(strtoupper($initials), ENT_QUOTES) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; color: var(--text-primary); font-family: var(--font-mono, monospace);">
                                            <?= htmlspecialchars($u->usuario, ENT_QUOTES) ?>
                                            <?php if ($isSelf): ?>
                                                <span style="font-size: 10px; background: rgba(245, 158, 11, 0.15); color: #d97706; padding: 1px 6px; border-radius: 4px; font-weight: 700; margin-left: 4px;">Tú</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-dim);">ID: <?= htmlspecialchars($u->id, ENT_QUOTES) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars($u->nombre, ENT_QUOTES) ?></span>
                            </td>
                            <td>
                                <?php if ($u->esAdmin()): ?>
                                    <span class="badge" style="background: rgba(168, 85, 247, 0.12); color: #9333ea; border: 1px solid rgba(168, 85, 247, 0.25); font-weight: 700;">
                                        Admin
                                    </span>
                                <?php else: ?>
                                    <?php
                                    $rolesList = !empty($u->roles) ? $u->roles : [$u->rolCodigo ?? 'ventas'];
                                    foreach ($rolesList as $rCod):
                                        $rLabel = match($rCod) {
                                            'admin' => 'Admin',
                                            'ventas' => 'Ventas',
                                            'deposito' => 'Depósito',
                                            'taller' => 'Taller',
                                            'consulta' => 'Consulta',
                                            default => ucfirst($rCod)
                                        };
                                        $rColor = match($rCod) {
                                            'ventas' => ['bg' => 'rgba(59, 130, 246, 0.12)', 'text' => '#2563eb', 'border' => 'rgba(59, 130, 246, 0.25)'],
                                            'deposito' => ['bg' => 'rgba(245, 158, 11, 0.12)', 'text' => '#d97706', 'border' => 'rgba(245, 158, 11, 0.25)'],
                                            'taller' => ['bg' => 'rgba(16, 185, 129, 0.12)', 'text' => '#059669', 'border' => 'rgba(16, 185, 129, 0.25)'],
                                            'consulta' => ['bg' => 'rgba(100, 116, 139, 0.15)', 'text' => '#64748b', 'border' => 'rgba(100, 116, 139, 0.25)'],
                                            default => ['bg' => 'rgba(59, 130, 246, 0.12)', 'text' => '#2563eb', 'border' => 'rgba(59, 130, 246, 0.25)']
                                        };
                                    ?>
                                    <span class="badge" style="background: <?= $rColor['bg'] ?>; color: <?= $rColor['text'] ?>; border: 1px solid <?= $rColor['border'] ?>; font-weight: 600; margin-right: 3px; margin-bottom: 2px;">
                                        <?= htmlspecialchars($rLabel, ENT_QUOTES) ?>
                                    </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u->activo): ?>
                                    <span class="badge badge-active">Activo</span>
                                <?php else: ?>
                                    <span class="badge badge-subtle" style="background: rgba(100, 116, 139, 0.15); color: #64748b;">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);">
                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($u->actualizadoEn ?? 'now')), ENT_QUOTES) ?>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 6px; justify-content: flex-end;">
                                    <!-- EDITAR -->
                                    <a href="<?= url('/' . 'usuarios/' . (urlencode($u->id)) . '/editar') ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;" title="Editar usuario">
                                        Editar
                                    </a>

                                    <!-- ACTIVAR / DESACTIVAR -->
                                    <form method="POST" action="<?= url('/' . 'usuarios/' . (urlencode($u->id)) . '/estado') ?>" style="margin: 0; display: inline;">
                                        <input type="hidden" name="activo" value="<?= $u->activo ? '0' : '1' ?>">
                                        <?php if ($u->activo): ?>
                                            <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px; color: #dc2626;" title="Desactivar usuario">
                                                Desactivar
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px; color: #16a34a;" title="Activar usuario">
                                                Activar
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- ELIMINAR -->
                                    <?php if (!$isSelf): ?>
                                        <form method="POST" action="<?= url('/' . 'usuarios/' . (urlencode($u->id)) . '/eliminar') ?>" style="margin: 0; display: inline;" onsubmit="return confirm('¿Está seguro de que desea eliminar permanentemente al usuario <?= htmlspecialchars(addslashes($u->usuario), ENT_QUOTES) ?>?');">
                                            <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px; color: #ef4444;" title="Eliminar usuario">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
