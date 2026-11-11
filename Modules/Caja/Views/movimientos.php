<?php
declare(strict_types=1);

use App\Core\Auth\Auth;

/** @var array<int, \App\Modules\Caja\Domain\CajaMovimiento> $movimientos */
/** @var int $total */
/** @var int $pagina */
/** @var int $porPagina */
/** @var int $totalPaginas */
/** @var array<string, mixed> $filtros */
/** @var array<int, \App\Modules\Caja\Domain\CajaCategoria> $categorias */
/** @var array<string, string> $mediosPago */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
?>

<div class="caja-container">
    <!-- BREADCRUMB -->
    <div class="caja-breadcrumb">
        <a href="<?= url('/') ?>">
            <svg style="width:14px; height:14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Inicio</span>
        </a>
        <span class="separator">/</span>
        <span>Finanzas</span>
        <span class="separator">/</span>
        <a href="<?= url('/caja') ?>">Caja</a>
        <span class="separator">/</span>
        <span class="current">Historial de Movimientos</span>
    </div>

    <!-- SUBNAV TABS -->
    <div class="caja-subnav-tabs">
        <a href="<?= url('/caja') ?>" class="caja-tab-item">Control Diario</a>
        <a href="<?= url('/caja/movimientos') ?>" class="caja-tab-item active"><?= Auth::isAdmin() ? 'Movimientos' : 'Movimientos de Hoy' ?></a>
        <?php if (Auth::isAdmin()): ?>
            <a href="<?= url('/caja/cierres') ?>" class="caja-tab-item">Cierres</a>
        <?php endif; ?>
    </div>

    <!-- MENSAJES FLASH -->
    <?php if (!empty($flashSuccess)): ?>
        <div style="background:rgba(16, 185, 129, 0.1); border:1px solid rgba(16, 185, 129, 0.3); color:#047857; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-size:13.5px; font-weight:600;">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES) ?>
        </div>
    <?php endif; ?>

    <!-- HEADER -->
    <div class="caja-header-row">
        <div>
            <h1 class="caja-header-title"><?= Auth::isAdmin() ? 'Historial de Movimientos' : 'Movimientos de Caja' ?></h1>
            <p class="caja-header-sub"><?= Auth::isAdmin() ? 'Auditoría cronológica y búsqueda detallada de asientos de caja.' : 'Consulta de movimientos operativos del día actual.' ?></p>
        </div>
        <div>
            <a href="<?= url('/caja') ?>" class="btn btn-secondary">
                <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Volver al Control Diario</span>
            </a>
        </div>
    </div>

    <!-- FILTROS DE BÚSQUEDA -->
    <div class="caja-filter-card">
        <form method="GET" action="<?= url('/caja/movimientos') ?>" class="caja-filter-form">
            <div>
                <label class="caja-filter-label">Buscar texto</label>
                <input type="text" name="q" value="<?= htmlspecialchars((string)($filtros['q'] ?? ''), ENT_QUOTES) ?>" placeholder="Detalle o usuario..."
                    class="caja-filter-input">
            </div>

            <div>
                <label class="caja-filter-label">Tipo</label>
                <select name="tipo" class="caja-filter-select">
                    <option value="">-- Todos --</option>
                    <option value="INGRESO" <?= ($filtros['tipo'] ?? '') === 'INGRESO' ? 'selected' : '' ?>>INGRESO (+)</option>
                    <option value="EGRESO" <?= ($filtros['tipo'] ?? '') === 'EGRESO' ? 'selected' : '' ?>>EGRESO (-)</option>
                </select>
            </div>

            <div>
                <label class="caja-filter-label">Medio de Pago</label>
                <select name="medio_pago" class="caja-filter-select">
                    <option value="">-- Todos --</option>
                    <?php foreach ($mediosPago as $codMedio => $nomMedio): ?>
                        <option value="<?= htmlspecialchars($codMedio, ENT_QUOTES) ?>" <?= ($filtros['medio_pago'] ?? '') === $codMedio ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nomMedio, ENT_QUOTES) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="caja-filter-label">Categoría</label>
                <select name="categoria_id" class="caja-filter-select">
                    <option value="">-- Todas --</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat->id ?>" <?= ((int)($filtros['categoria_id'] ?? 0)) === $cat->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat->nombre, ENT_QUOTES) ?> (<?= $cat->tipo ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (Auth::isAdmin()): ?>
                <div>
                    <label class="caja-filter-label">Desde</label>
                    <input type="date" name="fecha_desde" value="<?= htmlspecialchars((string)($filtros['fecha_desde'] ?? ''), ENT_QUOTES) ?>"
                        class="caja-filter-input">
                </div>

                <div>
                    <label class="caja-filter-label">Hasta</label>
                    <input type="date" name="fecha_hasta" value="<?= htmlspecialchars((string)($filtros['fecha_hasta'] ?? ''), ENT_QUOTES) ?>"
                        class="caja-filter-input">
                </div>
            <?php else: ?>
                <div>
                    <label class="caja-filter-label">Fecha</label>
                    <input type="text" value="Hoy (<?= date('d/m/Y') ?>)" readonly disabled
                        class="caja-filter-input" style="background:#f8fafc; color:#64748b; font-weight:600;">
                </div>
            <?php endif; ?>

            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary" style="padding:8px 16px; font-size:13px; font-weight:700; flex:1;">
                    Filtrar
                </button>
                <a href="<?= url('/caja/movimientos') ?>" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;" title="Limpiar filtros">
                    &times;
                </a>
            </div>
        </form>
    </div>

    <!-- TABLA DE RESULTADOS -->
    <div class="caja-table-card">
        <div class="caja-table-header-box">
            <h3 class="caja-table-title"><?= Auth::isAdmin() ? 'Registros Históricos' : 'Movimientos del Día' ?></h3>
            <span class="caja-table-count"><?= $total ?> <?= $total === 1 ? 'movimiento' : 'movimientos' ?></span>
        </div>

        <div class="caja-movimientos-wrapper">
            <table class="caja-table">
                <thead>
                    <tr>
                        <th class="col-hora" style="width:120px;">Fecha / Hora</th>
                        <th class="col-tipo" style="width:90px;">Tipo</th>
                        <th class="col-importe" style="width:120px; text-align:right;">Importe</th>
                        <th class="col-detalle">Detalle</th>
                        <th class="col-medio" style="width:120px;">Medio</th>
                        <th class="col-categoria" style="width:130px;">Categoría</th>
                        <th class="col-origen" style="width:100px;">Origen</th>
                        <th class="col-usuario" style="width:110px;">Usuario</th>
                        <th class="col-estado" style="width:90px; text-align:center;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimientos)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding:32px 16px; color:#94a3b8;">
                                No se encontraron movimientos para los filtros seleccionados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimientos as $m): ?>
                            <?php $esIngreso = $m->esIngreso(); ?>
                            <tr class="<?= $m->esReversado() ? 'row-reversado' : '' ?>">
                                <td class="col-hora"><?= date('d/m/Y H:i', strtotime($m->fechaHora)) ?></td>
                                <td>
                                    <span style="display:inline-block; font-size:11px; font-weight:700; padding:2px 6px; border-radius:4px; <?= $esIngreso ? 'background:#dcfce7; color:#15803d;' : 'background:#fee2e2; color:#b91c1c;' ?>">
                                        <?= $m->tipo ?>
                                    </span>
                                </td>
                                <td style="text-align:right; font-family:var(--font-mono, monospace); font-weight:700; color:<?= $esIngreso ? '#059669' : '#dc2626' ?>; white-space:nowrap;">
                                    <span class="monto-nowrap"><?= ($esIngreso ? '+&nbsp;' : '-&nbsp;') . '$&nbsp;' . number_format($m->importe, 2, ',', '.') ?></span>
                                </td>
                                <td class="col-detalle">
                                    <div class="detalle-titulo"><?= htmlspecialchars($m->getDetalleTitulo(), ENT_QUOTES) ?></div>
                                    <?php if ($m->getDetalleSubtitulo() !== null): ?>
                                        <div class="detalle-subtitulo"><?= htmlspecialchars($m->getDetalleSubtitulo(), ENT_QUOTES) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($m->observaciones) && $m->observaciones !== $m->detalle && !str_starts_with($m->observaciones, 'Venta confirmada')): ?>
                                        <span style="display:block; font-size:11.5px; color:#64748b; font-weight:400; margin-top:2px;"><?= htmlspecialchars($m->observaciones, ENT_QUOTES) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-medio">
                                    <span class="badge-medio">
                                        <?= htmlspecialchars($m->getMedioPagoEtiqueta(), ENT_QUOTES) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($m->categoriaNombre ?? '—', ENT_QUOTES) ?></td>
                                <td class="col-origen"><?= htmlspecialchars($m->origenTipo, ENT_QUOTES) ?></td>
                                <td class="col-usuario"><?= htmlspecialchars($m->usuario, ENT_QUOTES) ?></td>
                                <td style="text-align:center;">
                                    <?php if ($m->esReversado()): ?>
                                        <span style="font-size:10.5px; font-weight:700; color:#dc2626; background:#fef2f2; padding:2px 6px; border-radius:4px;">REVERSADO</span>
                                    <?php else: ?>
                                        <span style="font-size:10.5px; font-weight:700; color:#059669; background:#ecfdf5; padding:2px 6px; border-radius:4px;">VÁLIDO</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINACIÓN -->
        <?php if ($totalPaginas > 1): ?>
            <div style="padding:16px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:12.5px; color:#64748b;">
                    Página <?= $pagina ?> de <?= $totalPaginas ?>
                </span>
                <div style="display:flex; gap:6px;">
                    <?php if ($pagina > 1): ?>
                        <a href="<?= url('/caja/movimientos?' . http_build_query(array_merge($filtros, ['p' => $pagina - 1]))) ?>" class="btn btn-secondary" style="padding:4px 10px; font-size:12px;">&laquo; Anterior</a>
                    <?php endif; ?>
                    <?php if ($pagina < $totalPaginas): ?>
                        <a href="<?= url('/caja/movimientos?' . http_build_query(array_merge($filtros, ['p' => $pagina + 1]))) ?>" class="btn btn-secondary" style="padding:4px 10px; font-size:12px;">Siguiente &raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
