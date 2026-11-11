<?php

declare(strict_types=1);

/** @var string $appVersion */
/** @var string $databaseName */
/** @var array<int, array<string, mixed>> $statusList */
/** @var int $appliedCount */
/** @var int $totalCount */
/** @var int $pendingCount */
/** @var array<int, array<string, mixed>> $pendingList */
/** @var array<string, mixed>|null $lastApplied */
/** @var array<string, mixed>|null $latestBackup */
/** @var string|null $integrityError */
/** @var array<int, array<string, mixed>> $backups */
/** @var array<int, string> $logs */
/** @var string|null $mensajeExito */
/** @var string|null $mensajeError */

$totalMigrations = $totalCount ?? count($statusList);
$appliedMigrationsCount = $appliedCount ?? ($totalMigrations - $pendingCount);
$hasIntegrityDrift = ($integrityError !== null);
?>

<style>
@keyframes spinActualizar {
    100% { transform: rotate(360deg); }
}
</style>

<div style="max-width: 1160px; margin: 0 auto; padding-bottom: 60px;">

    <!-- RETORNO, BREADCRUMB E INFORMACIÓN DE CONEXIÓN -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
            <a href="<?= url('/configuracion') ?>" style="color: var(--brand-primary); text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Configuración
            </a>
            <span style="color: var(--text-dim);">&sol;</span>
            <span style="color: var(--text-muted); font-weight: 600;">Actualizaciones y Respaldos</span>
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <!-- INFORMACIÓN INFORMATIVA DE BASE CONECTADA -->
            <?php if (!empty($databaseName)): ?>
                <span class="badge" style="background: rgba(100, 116, 139, 0.12); color: #334155; border: 1px solid rgba(100, 116, 139, 0.25); font-size: 12px; padding: 4px 11px; border-radius: 6px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;" title="Base de datos MySQL conectada actualmente">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4"/></svg>
                    <span>Base conectada:</span>
                    <strong style="font-family: var(--font-mono); color: var(--text-primary);"><?= htmlspecialchars($databaseName, ENT_QUOTES) ?></strong>
                </span>
            <?php endif; ?>

            <span class="badge" style="background: rgba(217, 119, 6, 0.12); color: var(--brand-primary); font-size: 12px; padding: 4px 10px; border-radius: 6px; font-weight: 800; font-family: var(--font-mono);">
                v<?= htmlspecialchars($appVersion, ENT_QUOTES) ?>
            </span>
        </div>
    </div>

    <!-- CABECERA PRINCIPAL CON ACCIONES -->
    <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 24px; box-shadow: var(--shadow-sm); margin-bottom: 24px; border-top: 4px solid var(--brand-primary);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; flex-wrap: wrap;">
            <div>
                <h1 style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin: 0 0 6px 0; display: flex; align-items: center; gap: 10px;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" style="color: var(--brand-primary);"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Módulo de Actualizaciones y Restauración</span>
                </h1>
                <p style="font-size: 13.5px; color: var(--text-muted); margin: 0;">
                    Supervisión de migraciones, generación de respaldos SQL completos y restauración de emergencia con respaldo preventivo automático.
                </p>
            </div>

            <!-- ACCIONES SUPERIORES -->
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <form method="POST" action="<?= url('/actualizaciones/backup') ?>" style="margin: 0;">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-action" style="height: 36px; padding: 0 16px; font-size: 13px; font-weight: 700;" title="Genera un respaldo completo de la base de datos MySQL en formato SQL">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        Crear Respaldo Manual
                    </button>
                </form>

                <form id="formEjecutarActualizacion" method="POST" action="<?= url('/actualizaciones/ejecutar') ?>" style="margin: 0;">
                    <?= \App\Core\Security\Csrf::field() ?>
                    <?php
                    $btnDisabled = false;
                    $btnTitle = '';
                    $btnText = '';
                    $btnExtraStyle = '';

                    if ($hasIntegrityDrift) {
                        $btnDisabled = true;
                        $btnTitle = 'Bloqueado por divergencia de integridad criptográfica';
                        $btnText = 'Bloqueado por Error de Integridad';
                        $btnExtraStyle = 'opacity: 0.6; cursor: not-allowed; background: #94a3b8; border-color: #94a3b8;';
                    } elseif ($pendingCount === 0) {
                        $btnDisabled = true;
                        $btnTitle = 'La base de datos se encuentra al día';
                        $btnText = 'Base de Datos al Día';
                        $btnExtraStyle = 'opacity: 0.6; cursor: not-allowed;';
                    } else {
                        $btnDisabled = false;
                        $btnTitle = 'Aplica las migraciones pendientes con respaldo previo automático';
                        $btnText = "Aplicar {$pendingCount} Actualización" . ($pendingCount > 1 ? '(es)' : '');
                    }
                    ?>
                    <button type="submit" id="btnEjecutarActualizar" class="btn btn-primary btn-action" style="height: 36px; padding: 0 18px; font-size: 13px; font-weight: 700; <?= $btnExtraStyle ?>" <?= $btnDisabled ? 'disabled' : '' ?> title="<?= htmlspecialchars($btnTitle, ENT_QUOTES) ?>">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span id="btnEjecutarTexto"><?= htmlspecialchars($btnText, ENT_QUOTES) ?></span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- TRES TARJETAS DE RESUMEN SUPERIOR -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; margin-bottom: 24px;">

        <!-- TARJETA 1: ÚLTIMA MIGRACIÓN APLICADA -->
        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px 20px; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                <span style="font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Última Migración Aplicada</span>
                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(16, 185, 129, 0.12); color: #059669; display: flex; align-items: center; justify-content: center;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <?php if (!empty($lastApplied)): ?>
                    <div style="font-weight: 800; font-size: 13.5px; color: var(--text-primary); font-family: var(--font-mono); margin-bottom: 6px; word-break: break-all;" title="<?= htmlspecialchars((string)$lastApplied['name'], ENT_QUOTES) ?>">
                        <?= htmlspecialchars((string)$lastApplied['name'], ENT_QUOTES) ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--text-muted);">
                        <span class="badge" style="background: rgba(100, 116, 139, 0.12); color: #475569; font-size: 11px; padding: 2px 7px; border-radius: 4px; font-weight: 700; font-family: var(--font-mono);">
                            Lote <?= (int)$lastApplied['batch'] ?>
                        </span>
                        <span>&bull;</span>
                        <span style="font-family: var(--font-mono); font-size: 11.5px;"><?= htmlspecialchars((string)($lastApplied['executed_at'] ?? '—'), ENT_QUOTES) ?></span>
                    </div>
                <?php else: ?>
                    <div style="font-size: 13px; color: var(--text-muted); font-style: italic;">
                        Ninguna migración registrada aún.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TARJETA 2: ESTADO DE MIGRACIONES -->
        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px 20px; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                <span style="font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Estado de Migraciones</span>
                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(217, 119, 6, 0.12); color: var(--brand-primary); display: flex; align-items: center; justify-content: center;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
            </div>
            <div>
                <div style="display: flex; align-items: baseline; gap: 8px; margin-bottom: 8px;">
                    <span style="font-size: 20px; font-weight: 800; color: var(--text-primary); font-family: var(--font-mono);">
                        <?= $appliedMigrationsCount ?> / <?= $totalMigrations ?>
                    </span>
                    <span style="font-size: 12.5px; font-weight: 600; color: var(--text-muted);">aplicadas</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12px;">
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge" style="background: rgba(245, 158, 11, 0.15); color: #b45309; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                            <?= $pendingCount ?> pendiente(s)
                        </span>
                    <?php else: ?>
                        <span class="badge" style="background: rgba(16, 185, 129, 0.15); color: #047857; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                            0 pendientes
                        </span>
                    <?php endif; ?>

                    <?php if (!$hasIntegrityDrift): ?>
                        <span style="color: #059669; font-weight: 700; font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px;">
                            ✓ Esquema íntegro (OK)
                        </span>
                    <?php else: ?>
                        <span style="color: #dc2626; font-weight: 700; font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px;">
                            ⚠ Desvío de integridad
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TARJETA 3: ÚLTIMO RESPALDO -->
        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px 20px; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; justify-content: space-between;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                <span style="font-size: 11px; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Último Respaldo SQL</span>
                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(37, 99, 235, 0.12); color: #2563eb; display: flex; align-items: center; justify-content: center;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4"/></svg>
                </div>
            </div>
            <div>
                <?php if (!empty($latestBackup)): ?>
                    <div style="font-weight: 700; font-size: 12.5px; color: var(--text-primary); font-family: var(--font-mono); margin-bottom: 6px; word-break: break-all;" title="<?= htmlspecialchars((string)$latestBackup['filename'], ENT_QUOTES) ?>">
                        <?= htmlspecialchars((string)$latestBackup['filename'], ENT_QUOTES) ?>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 12px; color: var(--text-muted);">
                        <div>
                            <span style="font-family: var(--font-mono); font-size: 11px;"><?= htmlspecialchars((string)$latestBackup['created_at'], ENT_QUOTES) ?></span>
                            <span style="margin: 0 4px;">&bull;</span>
                            <strong style="color: var(--text-primary); font-family: var(--font-mono); font-size: 11px;"><?= htmlspecialchars((string)$latestBackup['size_formatted'], ENT_QUOTES) ?></strong>
                        </div>
                        <a href="<?= url('/actualizaciones/backups/descargar?file=' . urlencode((string)$latestBackup['filename'])) ?>" class="btn btn-secondary btn-action" style="height: 26px; padding: 0 10px; font-size: 11.5px; text-decoration: none; font-weight: 700; flex-shrink: 0;" title="Descargar este archivo SQL">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Descargar
                        </a>
                    </div>
                <?php else: ?>
                    <div style="font-size: 13px; color: var(--text-muted); font-style: italic;">
                        Sin respaldos generados aún.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- VISTA PREVIA DETALLADA DE MIGRACIONES PENDIENTES -->
    <?php if ($pendingCount > 0 && !empty($pendingList)): ?>
        <div style="background: var(--surface, #ffffff); border: 1px solid #fde68a; border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 28px; overflow: hidden; border-top: 4px solid #d97706;">
            <div style="padding: 16px 20px; background: #fffbeb; border-bottom: 1px solid #fef3c7; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(217, 119, 6, 0.15); color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 15px; color: #92400e;">
                            <?= $pendingCount === 1 ? 'Actualización Pendiente por Aplicar' : "Actualizaciones Pendientes por Aplicar ({$pendingCount})" ?>
                        </div>
                        <div style="font-size: 12px; color: #b45309;">
                            Revise los cambios planificados antes de ejecutar. Se creará automáticamente un respaldo SQL preventivo.
                        </div>
                    </div>
                </div>
                <span class="badge" style="background: rgba(217, 119, 6, 0.12); color: #b45309; font-size: 11.5px; padding: 4px 10px; border-radius: 6px; font-weight: 700;">
                    Orden de ejecución correlativo
                </span>
            </div>

            <div style="padding: 20px; display: flex; flex-direction: column; gap: 18px;">
                <?php foreach ($pendingList as $idx => $pItem): ?>
                    <?php
                    $meta = $pItem['metadata'] ?? [];
                    $pTitle = (string)($meta['title'] ?? $pItem['name']);
                    $pDesc = (string)($meta['description'] ?? '');
                    $pImpact = (string)($meta['impact'] ?? 'Bajo');
                    $pImpactColor = (string)($meta['impact_color'] ?? '#059669');
                    $pChanges = (array)($meta['changes'] ?? []);
                    $pSafeNotes = (array)($meta['safe_notes'] ?? []);
                    ?>
                    <div style="background: #fafbfc; border: 1px solid var(--border, #e2e8f0); border-radius: 10px; padding: 18px 20px; transition: border-color 0.2s ease;">
                        <!-- ENCABEZADO DE LA MIGRACIÓN -->
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 12px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="width: 24px; height: 24px; border-radius: 50%; background: #d97706; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 11.5px; font-weight: 800; flex-shrink: 0;">
                                    <?= $idx + 1 ?>
                                </span>
                                <div>
                                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: var(--text-primary);">
                                            <?= htmlspecialchars($pTitle, ENT_QUOTES) ?>
                                        </h3>
                                        <code style="font-family: var(--font-mono); font-size: 12px; font-weight: 700; color: #78350f; background: #fef3c7; padding: 2px 7px; border-radius: 4px;">
                                            <?= htmlspecialchars((string)$pItem['name'], ENT_QUOTES) ?>.php
                                        </code>
                                    </div>
                                    <?php if (!empty($pDesc)): ?>
                                        <p style="margin: 4px 0 0 0; font-size: 13px; color: var(--text-muted); line-height: 1.4;">
                                            <?= htmlspecialchars($pDesc, ENT_QUOTES) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- BADGE DE IMPACTO -->
                            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; background: rgba(0,0,0,0.03); border: 1px solid var(--border, #e2e8f0);">
                                <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Impacto:</span>
                                <span style="font-size: 11.5px; font-weight: 800; color: <?= htmlspecialchars($pImpactColor, ENT_QUOTES) ?>;">
                                    <?= htmlspecialchars($pImpact, ENT_QUOTES) ?>
                                </span>
                            </div>
                        </div>

                        <!-- CAMBIOS PRINCIPALES -->
                        <?php if (!empty($pChanges)): ?>
                            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(226, 232, 240, 0.8);">
                                <div style="font-size: 12px; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                                    Esta actualización incorporará / modificará:
                                </div>
                                <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: var(--text-primary); line-height: 1.6;">
                                    <?php foreach ($pChanges as $chg): ?>
                                        <li style="margin-bottom: 3px;">
                                            <?= htmlspecialchars($chg, ENT_QUOTES) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- NOTAS DE SEGURIDAD / DATOS NO AFECTADOS -->
                        <?php if (!empty($pSafeNotes)): ?>
                            <div style="margin-top: 12px; padding: 10px 14px; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: 6px; font-size: 12.5px; color: #065f46; display: flex; align-items: flex-start; gap: 8px;">
                                <svg width="16" height="16" fill="none" stroke="#059669" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <div>
                                    <?php foreach ($pSafeNotes as $note): ?>
                                        <div><?= htmlspecialchars($note, ENT_QUOTES) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($mensajeExito)): ?>
        <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid #10b981; color: #047857; padding: 14px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; margin-bottom: 22px; display: flex; align-items: center; gap: 10px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span><?= htmlspecialchars($mensajeExito, ENT_QUOTES) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($mensajeError) || !empty($integrityError)): ?>
        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #b91c1c; padding: 14px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; margin-bottom: 22px; display: flex; align-items: flex-start; gap: 12px;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" style="flex-shrink:0; margin-top:2px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div>
                <div style="font-weight: 800; margin-bottom: 2px;">Alerta de Esquema / Actualización</div>
                <div><?= htmlspecialchars((string)($mensajeError ?? $integrityError), ENT_QUOTES) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECCIÓN 1: RESPALDOS DE BASE DE DATOS Y RESTAURACIÓN (TABLA PRINCIPAL) -->
    <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 28px; overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid var(--border, #e2e8f0); display: flex; justify-content: space-between; align-items: center; background: #fafbfc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 15px; font-weight: 800; color: var(--text-primary);">Respaldos de Base de Datos</span>
                <span class="badge" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                    <?= count($backups) ?> archivo(s)
                </span>
            </div>
            <span style="font-size: 12px; color: var(--text-muted); font-family: var(--font-mono);">Almacenamiento: storage/backups/ (.htaccess protegido)</span>
        </div>

        <div style="overflow-x: auto;">
            <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; color: var(--text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 12px 18px;">Nombre del Archivo</th>
                        <th style="padding: 12px 14px;">Fecha</th>
                        <th style="padding: 12px 14px;">Tamaño</th>
                        <th style="padding: 12px 18px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($backups)): ?>
                        <tr>
                            <td colspan="4" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                No hay respaldos SQL registrados en <code>storage/backups/</code>. Puede generar uno manualmente pulsando <strong>Crear Respaldo Manual</strong>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($backups as $b): ?>
                            <?php
                            $fname = (string)$b['filename'];
                            $isEmergency = str_starts_with($fname, 'backup_pre_restore_');
                            ?>
                            <tr style="border-bottom: 1px solid rgba(226, 232, 240, 0.6); transition: background 0.15s ease;">
                                <td style="padding: 12px 18px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: var(--brand-primary); flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4"/></svg>
                                        <span style="font-weight: 700; color: var(--text-primary); font-family: var(--font-mono); font-size: 12.5px;">
                                            <?= htmlspecialchars($fname, ENT_QUOTES) ?>
                                        </span>
                                        <?php if ($isEmergency): ?>
                                            <span class="badge" style="background: rgba(239, 68, 68, 0.1); color: #b91c1c; font-size: 10px; padding: 2px 6px; border-radius: 4px; font-weight: 800;">
                                                Pre-Restauración
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px; color: var(--text-muted); font-size: 12px; font-family: var(--font-mono);">
                                    <?= htmlspecialchars((string)$b['created_at'], ENT_QUOTES) ?>
                                </td>
                                <td style="padding: 12px 14px; font-family: var(--font-mono); font-size: 12px; color: var(--text-dim);">
                                    <?= htmlspecialchars((string)$b['size_formatted'], ENT_QUOTES) ?>
                                </td>
                                <td style="padding: 12px 18px; text-align: right;">
                                    <div class="table-actions" style="display: inline-flex; align-items: center; gap: 8px; justify-content: flex-end;">
                                        <!-- DESCARGAR -->
                                        <a href="<?= url('/actualizaciones/backups/descargar?file=' . urlencode($fname)) ?>" class="btn btn-secondary btn-action" style="height: 30px; padding: 0 12px; font-size: 12px; text-decoration: none;" title="Descargar archivo .sql a su computadora">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Descargar
                                        </a>

                                        <!-- RESTAURAR (ACCIÓN DE RIESGO CONTROLADA) -->
                                        <button type="button" class="btn btn-secondary btn-action btn-restaurar-trigger" data-backup="<?= htmlspecialchars($fname, ENT_QUOTES) ?>" style="height: 30px; padding: 0 12px; font-size: 12px; color: #b91c1c; border-color: rgba(239, 68, 68, 0.35); background: rgba(239, 68, 68, 0.04);" title="Restaurar la base de datos con este respaldo">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            Restaurar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN 2: HISTORIAL DE MIGRACIONES VERSIONADAS -->
    <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 28px; overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid var(--border, #e2e8f0); display: flex; justify-content: space-between; align-items: center; background: #fafbfc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 15px; font-weight: 800; color: var(--text-primary);">Historial de Migraciones del Sistema</span>
                <span class="badge" style="background: rgba(100, 116, 139, 0.12); color: #475569; font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                    <?= $appliedCount ?> / <?= $totalMigrations ?> Aplicadas
                </span>
            </div>
            <span style="font-size: 12px; color: var(--text-muted); font-family: var(--font-mono);">schema_migrations</span>
        </div>

        <div style="overflow-x: auto;">
            <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; color: var(--text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 12px 18px;">Migración</th>
                        <th style="padding: 12px 14px; text-align: center;">Estado</th>
                        <th style="padding: 12px 14px; text-align: center;">Lote</th>
                        <th style="padding: 12px 14px;">Checksum SHA-256</th>
                        <th style="padding: 12px 14px; text-align: center;">Integridad</th>
                        <th style="padding: 12px 18px; text-align: right;">Fecha de Ejecución</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($statusList)): ?>
                        <tr>
                            <td colspan="6" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                No se encontraron archivos de migración registrados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($statusList as $item): ?>
                            <?php
                            $isApplied = ($item['status'] === 'Aplicada');
                            $shortHash = !empty($item['checksum']) ? substr((string)$item['checksum'], 0, 16) . '...' : '—';
                            $integ = (string)($item['integrity'] ?? 'OK');
                            ?>
                            <tr style="border-bottom: 1px solid rgba(226, 232, 240, 0.6); transition: background 0.15s ease;">
                                <td style="padding: 12px 18px; font-weight: 700; color: var(--text-primary); font-family: var(--font-mono); font-size: 12.5px;">
                                    <?= htmlspecialchars((string)$item['name'], ENT_QUOTES) ?>
                                </td>
                                <td style="padding: 12px 14px; text-align: center;">
                                    <?php if ($isApplied): ?>
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #059669;">
                                            Aplicada
                                        </span>
                                    <?php else: ?>
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; background: rgba(245, 158, 11, 0.15); color: #b45309;">
                                            Pendiente
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 14px; text-align: center; font-family: var(--font-mono); color: var(--text-muted);">
                                    <?= $item['batch'] !== null ? htmlspecialchars((string)$item['batch'], ENT_QUOTES) : '—' ?>
                                </td>
                                <td style="padding: 12px 14px; font-family: var(--font-mono); font-size: 11.5px; color: var(--text-dim);" title="<?= htmlspecialchars((string)($item['checksum'] ?? ''), ENT_QUOTES) ?>">
                                    <?= htmlspecialchars($shortHash, ENT_QUOTES) ?>
                                </td>
                                <td style="padding: 12px 14px; text-align: center;">
                                    <?php if ($integ === 'OK'): ?>
                                        <span style="color: #059669; font-weight: 700; font-size: 11px;">✓ OK</span>
                                    <?php elseif ($integ === 'MODIFICADA'): ?>
                                        <span style="color: #d97706; font-weight: 700; font-size: 11px; background: rgba(217, 119, 6, 0.1); padding: 2px 6px; border-radius: 4px;" title="El archivo en disco difiere del registrado en BD">⚠ MODIFICADA</span>
                                    <?php else: ?>
                                        <span style="color: #dc2626; font-weight: 700; font-size: 11px; background: rgba(220, 38, 38, 0.1); padding: 2px 6px; border-radius: 4px;" title="El archivo no existe en el disco">✕ DESAPARECIDA</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 18px; text-align: right; color: var(--text-muted); font-size: 12px; font-family: var(--font-mono);">
                                    <?= !empty($item['executed_at']) ? htmlspecialchars((string)$item['executed_at'], ENT_QUOTES) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN 3: LOGS TÉCNICOS DE RESTAURACIONES -->
    <?php if (!empty($logs)): ?>
        <div style="background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden;">
            <div style="padding: 16px 24px; border-bottom: 1px solid var(--border, #e2e8f0); display: flex; justify-content: space-between; align-items: center; background: #fafbfc;">
                <span style="font-size: 14px; font-weight: 800; color: var(--text-primary);">Registro de Auditoría de Restauraciones</span>
                <span style="font-size: 11.5px; color: var(--text-muted); font-family: var(--font-mono);">storage/logs/database_restore.log</span>
            </div>
            <div style="padding: 14px 24px; background: #0f172a; color: #cbd5e1; font-family: var(--font-mono); font-size: 11.5px; max-height: 220px; overflow-y: auto;">
                <?php foreach ($logs as $l): ?>
                    <div style="padding: 3px 0; border-bottom: 1px solid rgba(255,255,255,0.05); line-height: 1.5;"><?= htmlspecialchars((string)$l, ENT_QUOTES) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- MODAL DE CONFIRMACIÓN FUERTE PARA RESTAURACIÓN -->
<div id="modalRestaurar" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 540px; width: 92%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2), 0 10px 10px -5px rgba(0,0,0,0.1); border-top: 5px solid #dc2626; overflow: hidden; animation: modalFadeIn 0.2s ease;">
        <div style="padding: 24px;">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(220, 38, 38, 0.12); color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: #1e293b;">ATENCIÓN — Restauración de Emergencia</h3>
                    <div style="font-size: 12.5px; color: #64748b;">Procedimiento administrativo de alto impacto</div>
                </div>
            </div>

            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px; margin-bottom: 18px; font-size: 13px; color: #991b1b; line-height: 1.5;">
                <p style="margin: 0 0 8px 0; font-weight: 700;">
                    La restauración reemplazará el estado actual de la base de datos por el contenido de este respaldo.
                </p>
                <p style="margin: 0;">
                    Los datos creados o modificados después de la fecha del respaldo pueden perderse. Antes de comenzar, el sistema generará automáticamente un <strong>respaldo preventivo de emergencia</strong> del estado actual.
                </p>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Respaldo seleccionado:</div>
                <div id="modalBackupName" style="background: #f1f5f9; padding: 8px 12px; border-radius: 6px; font-family: var(--font-mono); font-size: 12.5px; font-weight: 700; color: #0f172a; word-break: break-all;">
                    backup_....sql
                </div>
            </div>

            <form id="formRestaurar" method="POST" action="<?= url('/actualizaciones/restaurar') ?>" style="margin: 0;">
                <?= \App\Core\Security\Csrf::field() ?>
                <input type="hidden" name="backup" id="inputModalBackup" value="">

                <div style="margin-bottom: 22px;">
                    <label for="inputConfirmarRestaurar" style="display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 6px;">
                        Para continuar escriba exactamente: <strong style="color: #dc2626; letter-spacing: 0.5px;">RESTAURAR</strong>
                    </label>
                    <input type="text" id="inputConfirmarRestaurar" name="confirmacion" class="field-input mono" placeholder="Escriba RESTAURAR para habilitar" autocomplete="off" style="width: 100%; font-size: 14px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase;">
                </div>

                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
                    <button type="button" id="btnModalCancelar" class="btn btn-secondary btn-action" style="height: 36px; padding: 0 16px; font-size: 13px; font-weight: 700;">
                        Cancelar
                    </button>
                    <button type="submit" id="btnModalConfirmarRestaurar" class="btn btn-danger btn-action" disabled style="height: 36px; padding: 0 18px; font-size: 13px; font-weight: 700; opacity: 0.5; cursor: not-allowed; background: #dc2626; color: #ffffff; border: none;">
                        Restaurar Base de Datos
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalRestaurar');
    const modalBackupName = document.getElementById('modalBackupName');
    const inputModalBackup = document.getElementById('inputModalBackup');
    const inputConfirmar = document.getElementById('inputConfirmarRestaurar');
    const btnConfirmar = document.getElementById('btnModalConfirmarRestaurar');
    const btnCancelar = document.getElementById('btnModalCancelar');

    // Disparadores de apertura del modal
    document.querySelectorAll('.btn-restaurar-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const backupFile = this.getAttribute('data-backup');
            if (!backupFile) return;

            modalBackupName.textContent = backupFile;
            inputModalBackup.value = backupFile;
            inputConfirmar.value = '';
            btnConfirmar.disabled = true;
            btnConfirmar.style.opacity = '0.5';
            btnConfirmar.style.cursor = 'not-allowed';

            modal.style.display = 'flex';
            setTimeout(function () { inputConfirmar.focus(); }, 100);
        });
    });

    // Validación fuerte de confirmación en tiempo real (debe ser exactamente 'RESTAURAR')
    inputConfirmar.addEventListener('input', function () {
        const val = this.value.trim();
        if (val === 'RESTAURAR') {
            btnConfirmar.disabled = false;
            btnConfirmar.style.opacity = '1';
            btnConfirmar.style.cursor = 'pointer';
        } else {
            btnConfirmar.disabled = true;
            btnConfirmar.style.opacity = '0.5';
            btnConfirmar.style.cursor = 'not-allowed';
        }
    });

    // Cerrar modal
    btnCancelar.addEventListener('click', function () {
        modal.style.display = 'none';
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            modal.style.display = 'none';
        }
    });

    // Protección contra doble ejecución y estado de carga para actualizaciones
    const formActualizar = document.getElementById('formEjecutarActualizacion');
    if (formActualizar) {
        formActualizar.addEventListener('submit', function (e) {
            // Si ya se encuentra en proceso de envío, bloquear envíos duplicados
            if (this.dataset.submitting === 'true') {
                e.preventDefault();
                return false;
            }

            // Confirmación explícita del usuario
            if (!confirm('¿Confirma que desea generar un respaldo preventivo y aplicar las actualizaciones pendientes?')) {
                e.preventDefault();
                return false;
            }

            // Marcar flag de envío en el formulario para evitar doble submit
            this.dataset.submitting = 'true';

            const btn = document.getElementById('btnEjecutarActualizar');
            if (btn) {
                // Bloqueo visual y de puntero inmediato (sin deshabilitar el botón sincrónicamente para no abortar el submit nativo del navegador)
                btn.style.pointerEvents = 'none';
                btn.style.opacity = '0.85';
                btn.style.cursor = 'wait';
                btn.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation: spinActualizar 1s linear infinite; margin-right: 8px; vertical-align: middle;"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M4 12a8 8 0 018-8" stroke-linecap="round"></path></svg> Generando respaldo y aplicando actualización... No cierre esta ventana.`;

                // Deshabilitar formalmente en el próximo tick del event loop tras completarse el despacho del POST nativo
                setTimeout(function () {
                    btn.disabled = true;
                }, 50);
            }

            // Permitir explícitamente que continúe el POST nativo
            return true;
        });
    }
});
</script>
