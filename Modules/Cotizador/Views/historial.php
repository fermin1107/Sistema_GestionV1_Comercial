<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $cotizaciones */
/** @var string $busqueda */
/** @var string $estadoFiltro */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */
/** @var bool $puedeCrear */
/** @var bool $puedeEditar */
?>

<div class="cotizador-container">
    <!-- ENCABEZADO -->
    <div class="module-header" style="margin-bottom: 24px;">
        <div class="module-header-title">
            <div class="module-title-row" style="display:flex; align-items:center; gap:12px;">
                <h1 class="module-title" style="margin:0;">
                    Cotizador &bull; Historial de Cotizaciones
                </h1>
                <span class="badge badge-active"><?= count($cotizaciones) ?> registradas</span>
            </div>
            <p class="module-subtitle" style="margin:4px 0 0 0; color:#94a3b8; font-size:14px;">
                Registro histórico de cotizaciones de mostrador, borradores y seguimiento comercial.
            </p>
        </div>

        <div class="module-actions" style="display:flex; gap:10px;">
            <a href="<?= url('/cotizador') ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Nueva Cotización
            </a>
            <?php if (!empty($puedePrecios)): ?>
                <a href="<?= url('/cotizador/precios') ?>" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Configuración de Precios
                </a>
            <?php endif; ?>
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
        </div>
    <?php endif; ?>

    <!-- FILTROS Y BÚSQUEDA -->
    <div class="cotizador-card-white" style="margin-bottom: 20px; padding: 16px 20px;">
        <form method="GET" action="<?= url('/cotizador/historial') ?>" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
            <div style="flex:1; min-width:260px;">
                <input type="text" name="q" value="<?= htmlspecialchars($busqueda, ENT_QUOTES) ?>" class="form-control" placeholder="Buscar por número (COT-...), cliente o teléfono..." style="height:40px;">
            </div>

            <div style="width:180px;">
                <select name="estado" class="form-control" style="height:40px;">
                    <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="borrador" <?= $estadoFiltro === 'borrador' ? 'selected' : '' ?>>Borradores</option>
                    <option value="guardada" <?= $estadoFiltro === 'guardada' ? 'selected' : '' ?>>Guardadas</option>
                    <option value="enviada" <?= $estadoFiltro === 'enviada' ? 'selected' : '' ?>>Enviadas</option>
                    <option value="convertida" <?= $estadoFiltro === 'convertida' ? 'selected' : '' ?>>Convertidas a Presup.</option>
                </select>
            </div>

            <button type="submit" class="btn btn-secondary" style="height:40px; padding:0 18px; display:inline-flex; align-items:center; gap:6px;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Filtrar
            </button>

            <?php if ($busqueda !== '' || $estadoFiltro !== 'todos'): ?>
                <a href="<?= url('/cotizador/historial') ?>" class="btn-link" style="color:#94a3b8; font-size:13px; text-decoration:none; margin-left:4px;">
                    Limpiar filtros
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- LISTADO DE COTIZACIONES -->
    <div class="cotizador-card-white" style="padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="table-cotizador-historial">
                <thead>
                    <tr>
                        <th style="padding:14px 16px;">Número</th>
                        <th style="padding:14px 16px;">Fecha</th>
                        <th style="padding:14px 16px;">Cliente</th>
                        <th style="padding:14px 16px; text-align:center;">Estado</th>
                        <th style="padding:14px 16px; text-align:center;">Ítems</th>
                        <th style="padding:14px 16px; text-align:right;">Total ($)</th>
                        <th style="padding:14px 16px;">Usuario</th>
                        <th style="padding:14px 16px; text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cotizaciones)): ?>
                        <tr>
                            <td colspan="8" style="padding:40px; text-align:center; color:var(--murano-text-secondary);">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="color:var(--murano-text-secondary);"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span style="font-size:15px; font-weight:700; color:var(--murano-text);">No se encontraron cotizaciones</span>
                                    <small style="color:var(--murano-text-secondary);">No hay registros que coincidan con los criterios de búsqueda.</small>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($cotizaciones as $c): ?>
                            <?php
                            $estado = (string)$c['estado'];
                            $badgeColor = match ($estado) {
                                'borrador'   => 'background:rgba(242,140,0,0.15); color:var(--murano-orange); border:1px solid rgba(242,140,0,0.3);',
                                'guardada'   => 'background:rgba(0,140,97,0.15); color:var(--murano-success); border:1px solid rgba(0,140,97,0.3);',
                                'enviada'    => 'background:rgba(37,211,102,0.15); color:#128C7E; border:1px solid rgba(37,211,102,0.3);',
                                'convertida' => 'background:rgba(99,99,99,0.15); color:var(--murano-primary-dark); border:1px solid rgba(99,99,99,0.3);',
                                default      => 'background:var(--murano-surface-muted); color:var(--murano-text-secondary);',
                            };
                            $fechaRaw = (string)($c['created_at'] ?? $c['creado_en'] ?? 'now');
                            $fechaFormateada = date('d/m/Y H:i', strtotime($fechaRaw));
                            ?>
                            <tr class="historial-row">
                                <td style="padding:14px 16px; font-weight:800;">
                                    <a href="<?= url('/cotizador/' . $c['id']) ?>" style="color:var(--murano-text); text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                                        <?= htmlspecialchars((string)$c['numero'], ENT_QUOTES) ?>
                                    </a>
                                </td>
                                <td style="padding:14px 16px; color:var(--murano-text-secondary); font-size:13px;">
                                    <?= htmlspecialchars($fechaFormateada, ENT_QUOTES) ?>
                                </td>
                                <td style="padding:14px 16px;">
                                    <strong style="color:var(--murano-text); display:block; font-size:14px;"><?= htmlspecialchars((string)$c['cliente_nombre'], ENT_QUOTES) ?></strong>
                                    <?php if (!empty($c['cliente_telefono'])): ?>
                                        <small style="color:var(--murano-text-secondary);"><?= htmlspecialchars((string)$c['cliente_telefono'], ENT_QUOTES) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 16px; text-align:center;">
                                    <span style="display:inline-block; padding:4px 10px; border-radius:6px; font-size:11px; font-weight:800; text-transform:uppercase; <?= $badgeColor ?>">
                                        <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES) ?>
                                    </span>
                                </td>
                                <td style="padding:14px 16px; text-align:center; font-weight:700; color:var(--murano-text);">
                                    <?= (int)($c['cant_items'] ?? 0) ?>
                                </td>
                                <td style="padding:14px 16px; text-align:right; font-weight:800; color:var(--murano-success); font-size:15px;">
                                    $<?= number_format((float)$c['total'], 2, ',', '.') ?>
                                </td>
                                <td style="padding:14px 16px; color:var(--murano-text-secondary); font-size:13px;">
                                    <?= htmlspecialchars((string)($c['usuario_nombre'] ?? 'Mostrador'), ENT_QUOTES) ?>
                                </td>
                                <td style="padding:14px 16px; text-align:right;">
                                    <div style="display:inline-flex; gap:6px; justify-content:flex-end;">
                                        <a href="<?= url('/cotizador/' . $c['id']) ?>" class="btn-icon" title="Ver detalle de cotización" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; background:var(--murano-surface-muted); color:var(--murano-text); border:1px solid var(--murano-border); text-decoration:none;">
                                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>

                                        <a href="<?= url('/cotizador/' . $c['id'] . '/imprimir') ?>" target="_blank" class="btn-icon" title="Imprimir / Ver Cotización Comercial" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; background:rgba(242,140,0,0.12); color:var(--murano-orange); border:1px solid rgba(242,140,0,0.3); text-decoration:none;">
                                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        </a>

                                        <a href="<?= url('/cotizador/' . $c['id'] . '/pdf?download=1') ?>" target="_blank" class="btn-icon" title="Descargar PDF" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; background:rgba(0,140,97,0.12); color:var(--murano-success); border:1px solid rgba(0,140,97,0.3); text-decoration:none;">
                                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </a>

                                        <a href="<?= url('/cotizador/' . $c['id'] . '?abrir_wa=1') ?>" class="btn-icon" title="Compartir por WhatsApp" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; background:rgba(37,211,102,0.15); color:var(--murano-whatsapp); border:1px solid rgba(37,211,102,0.3); text-decoration:none;">
                                            <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                        </a>

                                        <?php if ($puedeEditar && $estado !== 'convertida'): ?>
                                            <a href="<?= url('/cotizador/' . $c['id'] . '/editar') ?>" class="btn-icon" title="Modificar en mostrador" style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; background:rgba(245,158,11,0.15); color:#f59e0b; text-decoration:none;">
                                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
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
</div>
