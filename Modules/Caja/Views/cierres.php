<?php
declare(strict_types=1);

/** @var array<int, \App\Modules\Caja\Domain\CajaSesion> $cierres */
/** @var int $total */
/** @var int $pagina */
/** @var int $porPagina */
/** @var int $totalPaginas */
/** @var array<string, mixed> $filtros */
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
        <span class="current">Historial de Cierres</span>
    </div>

    <!-- SUBNAV TABS -->
    <div class="caja-subnav-tabs">
        <a href="<?= url('/caja') ?>" class="caja-tab-item">Control Diario</a>
        <a href="<?= url('/caja/movimientos') ?>" class="caja-tab-item">Movimientos</a>
        <a href="<?= url('/caja/cierres') ?>" class="caja-tab-item active">Cierres</a>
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
            <h1 class="caja-header-title">Historial de Cierres y Arqueos</h1>
            <p class="caja-header-sub">Consultas de auditoría de sesiones finalizadas y diferencias de arqueo.</p>
        </div>
        <div>
            <a href="<?= url('/caja') ?>" class="btn btn-secondary">
                <svg style="width:15px; height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Volver al Control Diario</span>
            </a>
        </div>
    </div>

    <!-- FILTROS -->
    <div class="caja-filter-card">
        <form method="GET" action="<?= url('/caja/cierres') ?>" class="caja-filter-form">
            <div>
                <label class="caja-filter-label">Usuario / Responsable</label>
                <input type="text" name="usuario" value="<?= htmlspecialchars((string)($filtros['usuario'] ?? ''), ENT_QUOTES) ?>" placeholder="Nombre de usuario..."
                    class="caja-filter-input">
            </div>

            <div>
                <label class="caja-filter-label">Arqueo / Diferencia</label>
                <select name="con_diferencia" class="caja-filter-select">
                    <option value="">-- Todos los cierres --</option>
                    <option value="no" <?= ($filtros['con_diferencia'] ?? '') === 'no' ? 'selected' : '' ?>>Exactos (Sin diferencia $ 0)</option>
                    <option value="si" <?= ($filtros['con_diferencia'] ?? '') === 'si' ? 'selected' : '' ?>>Con diferencia (Sobrante o Faltante)</option>
                </select>
            </div>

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

            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary" style="padding:8px 16px; font-size:13px; font-weight:700; flex:1;">
                    Filtrar
                </button>
                <a href="<?= url('/caja/cierres') ?>" class="btn btn-secondary" style="padding:8px 12px; font-size:13px;" title="Limpiar filtros">
                    &times;
                </a>
            </div>
        </form>
    </div>

    <!-- TABLA DE CIERRES -->
    <div class="caja-table-card">
        <div class="caja-table-header-box">
            <h3 class="caja-table-title">Sesiones Registradas</h3>
            <span class="caja-table-count"><?= $total ?> cierres encontrados</span>
        </div>

        <div class="caja-cierres-wrapper">
            <table class="caja-table caja-table-cierres">
                <thead>
                    <tr>
                        <th class="col-cierre-id">#</th>
                        <th class="col-cierre-fecha">Apertura</th>
                        <th class="col-cierre-fecha">Cierre</th>
                        <th class="col-cierre-user">Responsable</th>
                        <th class="col-cierre-monto">Inicial</th>
                        <th class="col-cierre-monto">Ingresos</th>
                        <th class="col-cierre-monto">Egresos</th>
                        <th class="col-cierre-monto">Teórico</th>
                        <th class="col-cierre-monto">Contado</th>
                        <th class="col-cierre-monto col-cierre-diferencia">Diferencia</th>
                        <th class="col-cierre-estado">Estado</th>
                        <th class="col-cierre-accion">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cierres)): ?>
                        <tr>
                            <td colspan="12" class="cierre-empty" style="text-align:center; padding:32px 16px; color:#94a3b8;">
                                No se encontraron cierres históricos con los filtros indicados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($cierres as $c): ?>
                            <?php $dif = $c->diferencia; ?>
                            <tr>
                                <td class="col-cierre-id" data-label="# Sesión">
                                    <span class="mono" style="font-weight:700; color:#64748b;">#<?= $c->id ?></span>
                                </td>
                                <td class="col-cierre-fecha" data-label="Apertura">
                                    <span class="cierre-fecha-d"><?= date('d/m/Y', strtotime($c->fechaApertura)) ?></span>
                                    <span class="cierre-fecha-h"><?= date('H:i', strtotime($c->fechaApertura)) ?></span>
                                </td>
                                <td class="col-cierre-fecha" data-label="Cierre">
                                    <?php if ($c->fechaCierre): ?>
                                        <span class="cierre-fecha-d"><?= date('d/m/Y', strtotime($c->fechaCierre)) ?></span>
                                        <span class="cierre-fecha-h"><?= date('H:i', strtotime($c->fechaCierre)) ?></span>
                                    <?php else: ?>
                                        <span class="cierre-en-curso">En curso</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-cierre-user" data-label="Responsable">
                                    <strong><?= htmlspecialchars($c->usuarioCierre ?? $c->usuarioApertura, ENT_QUOTES) ?></strong>
                                </td>
                                <td class="col-cierre-monto" data-label="Saldo Inicial">
                                    <span class="monto-nowrap">$&nbsp;<?= number_format($c->saldoInicial, 2, ',', '.') ?></span>
                                </td>
                                <td class="col-cierre-monto text-success" data-label="Ingr. Efectivo">
                                    <span class="monto-nowrap">$&nbsp;<?= number_format($c->totalIngresosEfectivo, 2, ',', '.') ?></span>
                                </td>
                                <td class="col-cierre-monto text-danger" data-label="Egr. Efectivo">
                                    <span class="monto-nowrap">$&nbsp;<?= number_format($c->totalEgresosEfectivo, 2, ',', '.') ?></span>
                                </td>
                                <td class="col-cierre-monto font-bold" data-label="Efectivo Teórico">
                                    <span class="monto-nowrap"><?= $c->efectivoTeorico !== null ? '$&nbsp;' . number_format($c->efectivoTeorico, 2, ',', '.') : '—' ?></span>
                                </td>
                                <td class="col-cierre-monto font-bold" data-label="Efectivo Contado">
                                    <span class="monto-nowrap"><?= $c->efectivoContado !== null ? '$&nbsp;' . number_format($c->efectivoContado, 2, ',', '.') : '—' ?></span>
                                </td>
                                <td class="col-cierre-monto col-cierre-diferencia font-bold" data-label="Diferencia">
                                    <?php if ($dif === null): ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php elseif (abs($dif) < 0.009): ?>
                                        <span class="monto-nowrap" style="color:#059669;">$&nbsp;0,00</span>
                                    <?php elseif ($dif > 0): ?>
                                        <span class="monto-nowrap" style="color:#0284c7;">+&nbsp;$&nbsp;<?= number_format($dif, 2, ',', '.') ?></span>
                                    <?php else: ?>
                                        <span class="monto-nowrap" style="color:#dc2626;">-&nbsp;$&nbsp;<?= number_format(abs($dif), 2, ',', '.') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-cierre-estado" data-label="Estado">
                                    <?php if ($c->estaAbierta()): ?>
                                        <span class="badge-caja-abierta">Abierta</span>
                                    <?php else: ?>
                                        <span class="badge-caja-cerrada">Cerrada</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-cierre-accion" data-label="Detalle">
                                    <a href="<?= url('/caja/cierres/' . $c->id) ?>" class="btn btn-secondary btn-auditar-cierre" title="Ver auditoría completa de esta sesión">
                                        Auditar
                                    </a>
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
                        <a href="<?= url('/caja/cierres?' . http_build_query(array_merge($filtros, ['p' => $pagina - 1]))) ?>" class="btn btn-secondary" style="padding:4px 10px; font-size:12px;">&laquo; Anterior</a>
                    <?php endif; ?>
                    <?php if ($pagina < $totalPaginas): ?>
                        <a href="<?= url('/caja/cierres?' . http_build_query(array_merge($filtros, ['p' => $pagina + 1]))) ?>" class="btn btn-secondary" style="padding:4px 10px; font-size:12px;">Siguiente &raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
