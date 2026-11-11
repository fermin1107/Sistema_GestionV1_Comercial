<?php
declare(strict_types=1);

use App\Modules\Presupuestos\Domain\Presupuesto;

/** @var array<string, mixed> $company */
/** @var array<int, Presupuesto> $presupuestos */
/** @var string $filtroActual */
/** @var string $search */
/** @var array<string, int> $counts */
/** @var int $totalRegistros */
?>

<!-- ENCABEZADO PRINCIPAL DEL MÓDULO -->
<div class="module-header">
    <div class="module-header-title">
        <div class="module-title-row">
            <h1 class="module-title">Presupuestos</h1>
            <span class="badge badge-active" style="font-size:12px;"><?= (int)$totalRegistros ?> total</span>
        </div>
        <p class="module-subtitle">
            Listado general de presupuestos, seguimiento comercial y emisión técnica.
        </p>
    </div>

    <!-- ACCIONES SUPERIORES -->
    <div class="module-actions">
        <!-- + Nuevo presupuesto (Alta manual) -->
        <a href="<?= url('/presupuestos/nuevo') ?>" class="btn btn-primary" title="Crear nuevo presupuesto manual">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            + Nuevo presupuesto
        </a>

        <!-- Importar WinProject (Pantalla operativa de importación) -->
        <a href="<?= url('/presupuestos/importar') ?>" class="btn btn-secondary" title="Importar planilla Excel generada por WinProject">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Importar WinProject
        </a>

        <!-- Nuevo desde cotizador (Inactivo / En planificación) -->
        <button type="button" class="btn btn-secondary" style="opacity: 0.65; cursor: not-allowed;" title="Cotizador rápido en desarrollo">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Nuevo desde cotizador
            <span class="badge badge-subtle" style="font-size: 9px; padding: 1px 4px;">Próx.</span>
        </button>
    </div>
</div>

<?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <?php
        $fmtMontoStat = function (float $val): string {
            $isInt = abs($val - round($val)) < 0.001;
            return '$ ' . number_format($val, $isInt ? 0 : 2, ',', '.');
        };
        $cantBorr = (int)($statsPresupuestos['borradores']['cantidad'] ?? $counts['borradores'] ?? 0);
        $montoBorr = (float)($statsPresupuestos['borradores']['monto'] ?? 0.0);
        $cantAprob = (int)($statsPresupuestos['aprobados']['cantidad'] ?? $counts['confirmados'] ?? 0);
        $montoAprob = (float)($statsPresupuestos['aprobados']['monto'] ?? 0.0);
        $cantTotal = (int)($statsPresupuestos['total']['cantidad'] ?? $counts['todos'] ?? 0);
        $montoTotal = (float)($statsPresupuestos['total']['monto'] ?? 0.0);
    ?>
    <style>
    /* ESTADÍSTICAS COMPACTAS DE PRESUPUESTOS (MURANOV2) */
    .presupuestos-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 14px;
    }
    .presupuestos-stat-card {
        background: #ffffff;
        border: 1px solid var(--border, #e2e8f0);
        border-radius: 10px;
        padding: 10px 14px;
        height: 80px;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        text-decoration: none;
        color: inherit;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .presupuestos-stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
        border-color: #cbd5e1;
    }
    .presupuestos-stat-card.active {
        border-color: var(--brand-primary, #d97706);
        box-shadow: 0 0 0 1px var(--brand-primary, #d97706), 0 2px 6px rgba(0, 0, 0, 0.05);
    }
    .presupuestos-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .presupuestos-stat-icon svg {
        width: 18px;
        height: 18px;
    }
    .presupuestos-stat-icon.icon-borrador {
        background: #f1f5f9;
        color: #475569;
    }
    .presupuestos-stat-icon.icon-aprobado {
        background: #ecfdf5;
        color: #059669;
    }
    .presupuestos-stat-icon.icon-total {
        background: rgba(217, 119, 6, 0.1);
        color: var(--brand-primary, #d97706);
    }
    .presupuestos-stat-content {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        flex: 1;
    }
    .presupuestos-stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 1px;
    }
    .presupuestos-stat-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .presupuestos-stat-count {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
        font-family: var(--font-sans, system-ui, -apple-system, sans-serif);
    }
    .presupuestos-stat-monto {
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
        color: #334155;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-family: var(--font-mono, ui-monospace, monospace);
    }
    @media (max-width: 860px) {
        .presupuestos-stats-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .presupuestos-stat-card {
            height: auto;
            min-height: 72px;
        }
    }
    </style>

    <!-- ESTADÍSTICAS COMPACTAS (SOLO ADMINISTRADOR) -->
    <div class="presupuestos-stats-grid">
        <!-- 1. BORRADORES -->
        <a href="<?= url('/' . 'presupuestos?filtro=borradores' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="presupuestos-stat-card <?= $filtroActual === 'borradores' ? 'active' : '' ?>"
           title="Filtrar presupuestos en borrador">
            <div class="presupuestos-stat-icon icon-borrador">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </div>
            <div class="presupuestos-stat-content">
                <div class="presupuestos-stat-header">
                    <span class="presupuestos-stat-label">Borradores</span>
                    <span class="presupuestos-stat-count"><?= $cantBorr ?></span>
                </div>
                <div class="presupuestos-stat-monto"><?= $fmtMontoStat($montoBorr) ?></div>
            </div>
        </a>

        <!-- 2. APROBADOS -->
        <a href="<?= url('/' . 'presupuestos?filtro=confirmados' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="presupuestos-stat-card <?= $filtroActual === 'confirmados' ? 'active' : '' ?>"
           title="Filtrar presupuestos aprobados/confirmados">
            <div class="presupuestos-stat-icon icon-aprobado">
                <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="presupuestos-stat-content">
                <div class="presupuestos-stat-header">
                    <span class="presupuestos-stat-label">Aprobados</span>
                    <span class="presupuestos-stat-count"><?= $cantAprob ?></span>
                </div>
                <div class="presupuestos-stat-monto"><?= $fmtMontoStat($montoAprob) ?></div>
            </div>
        </a>

        <!-- 3. TOTAL GENERAL -->
        <a href="<?= url('/' . 'presupuestos?filtro=todos' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="presupuestos-stat-card <?= $filtroActual === 'todos' ? 'active' : '' ?>"
           title="Ver todos los presupuestos">
            <div class="presupuestos-stat-icon icon-total">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="presupuestos-stat-content">
                <div class="presupuestos-stat-header">
                    <span class="presupuestos-stat-label">Total General</span>
                    <span class="presupuestos-stat-count"><?= $cantTotal ?></span>
                </div>
                <div class="presupuestos-stat-monto"><?= $fmtMontoStat($montoTotal) ?></div>
            </div>
        </a>
    </div>
<?php endif; ?>

<!-- BARRA DE FILTROS VISUALES Y BÚSQUEDA -->
<div class="filter-search-bar">
    <!-- FILTROS POR ESTADO -->
    <div class="filter-tabs">
        <a href="<?= url('/' . 'presupuestos?filtro=todos' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="filter-tab <?= $filtroActual === 'todos' ? 'active' : '' ?>">
            Todos
            <span class="filter-count"><?= (int)($counts['todos'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/' . 'presupuestos?filtro=borradores' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="filter-tab <?= $filtroActual === 'borradores' ? 'active' : '' ?>">
            Borradores
            <span class="filter-count"><?= (int)($counts['borradores'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/' . 'presupuestos?filtro=confirmados' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="filter-tab <?= $filtroActual === 'confirmados' ? 'active' : '' ?>">
            Confirmados
            <span class="filter-count"><?= (int)($counts['confirmados'] ?? 0) ?></span>
        </a>
        <a href="<?= url('/' . 'presupuestos?filtro=anulados' . ($search !== '' ? '&q=' . urlencode($search) : '')) ?>"
           class="filter-tab <?= $filtroActual === 'anulados' ? 'active' : '' ?>">
            Anulados
            <span class="filter-count"><?= (int)($counts['anulados'] ?? 0) ?></span>
        </a>
    </div>

    <!-- BUSCADOR VISUAL DE PRESUPUESTOS -->
    <form action="<?= url('/presupuestos') ?>" method="GET" class="search-box-form">
        <input type="hidden" name="filtro" value="<?= htmlspecialchars($filtroActual, ENT_QUOTES) ?>">
        <svg class="search-box-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES) ?>"
               placeholder="Buscar por número, cliente u obra..." class="search-box-input">
        <?php if ($search !== ''): ?>
            <a href="<?= url('/' . 'presupuestos?filtro=' . (urlencode($filtroActual))) ?>" style="position: absolute; right: 10px; color: var(--text-dim); text-decoration: none; font-size: 14px;" title="Limpiar búsqueda">&times;</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLA DE PRESUPUESTOS -->
<div class="table-card">
    <div class="table-responsive">
        <table class="data-table table-presupuestos">
            <thead>
                <tr>
                    <th style="width: 110px;">Número</th>
                    <th>Cliente / Obra</th>
                    <th style="width: 120px;">Fecha</th>
                    <th class="col-estado" style="width: 235px; min-width: 220px;">Estado</th>
                    <th style="width: 170px; text-align: right; white-space: nowrap;">Total</th>
                    <th style="width: 200px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($presupuestos)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="table-empty-state">
                                <svg class="table-empty-state-icon" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <div class="table-empty-state-title">No se encontraron presupuestos</div>
                                <div class="table-empty-state-text">
                                    <?php if ($search !== '' || $filtroActual !== 'todos'): ?>
                                        No hay registros que coincidan con el filtro "<strong><?= htmlspecialchars($filtroActual, ENT_QUOTES) ?></strong>"<?= $search !== '' ? ' o la búsqueda "<strong>' . htmlspecialchars($search, ENT_QUOTES) . '</strong>"' : '' ?>.
                                        <div style="margin-top: 12px;">
                                            <a href="<?= url('/presupuestos') ?>" class="btn btn-secondary" style="font-size:12px; padding:6px 12px;">Ver todos los presupuestos</a>
                                        </div>
                                    <?php else: ?>
                                        No existen presupuestos cargados actualmente en el sistema.
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($presupuestos as $p): ?>
                        <?php
                            $num = $p->numero !== '' ? $p->numero : '—';
                            $clienteNom = $p->cliente['nombre'] ?? '';
                            $obraNom = $p->obra['nombre'] ?? '';
                            $obraEtapa = $p->obra['etapa'] ?? '';
                            $obraCompleta = trim($obraNom . ($obraEtapa !== '' ? ' - ' . $obraEtapa : ''));

                            // Fecha
                            $fec = $p->fechaNormalizada ?? $p->fechaOriginal ?? '';
                            $fechaFormateada = '—';
                            if ($fec !== '') {
                                $timestamp = strtotime($fec);
                                if ($timestamp !== false) {
                                    $fechaFormateada = date('d/m/Y', $timestamp);
                                } else {
                                    $fechaFormateada = $fec;
                                }
                            }

                            // Estado y Badge
                            $isAnuladoRow = $p->isAnulado();
                            $estado = strtolower($p->estado ?? 'borrador');
                            if ($isAnuladoRow) {
                                $badgeClass = 'badge-status-anulado';
                                $estadoLabel = 'ANULADO';
                            } else {
                                $badgeClass = match ($estado) {
                                    'confirmado' => 'badge-status-confirmado',
                                    'borrador' => 'badge-status-borrador',
                                    default => 'badge-subtle'
                                };
                                $estadoLabel = match ($estado) {
                                    'confirmado' => 'CONFIRMADO',
                                    'borrador' => 'BORRADOR',
                                    default => strtoupper($estado)
                                };
                            }

                            // Total
                            $totalCalc = $p->totales['total_calculado'] ?? null;
                            $simbolo = $p->totales['simbolo'] ?? '$';
                            $moneda = $p->totales['moneda'] ?? 'ARS';
                            $cantTipologias = $p->contarTipologiasActivas();
                        ?>
                        <tr>
                            <!-- NÚMERO -->
                            <td>
                                <a href="<?= url('/' . 'presupuestos/' . (urlencode($p->numero))) ?>" class="data-table-numero" style="text-decoration:none;" title="Ver y editar presupuesto #<?= htmlspecialchars($num, ENT_QUOTES) ?>">
                                    #<?= htmlspecialchars($num, ENT_QUOTES) ?>
                                </a>
                                <?php if (!empty($p->origen)): ?>
                                    <div class="data-table-sub">
                                        <?= htmlspecialchars(strtoupper($p->origen), ENT_QUOTES) ?><?= ($p->origen === 'winproject' && !empty($p->legacyId)) ? ' &bull; #' . htmlspecialchars($p->legacyId, ENT_QUOTES) : '' ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- CLIENTE / OBRA -->
                            <td>
                                <div class="data-table-cliente">
                                    <?= htmlspecialchars($clienteNom !== '' ? $clienteNom : 'Sin especificar', ENT_QUOTES) ?>
                                </div>
                                <?php if ($obraCompleta !== ''): ?>
                                    <div class="data-table-sub" title="<?= htmlspecialchars($obraCompleta, ENT_QUOTES) ?>">
                                        <?= htmlspecialchars(mb_strimwidth($obraCompleta, 0, 55, '...'), ENT_QUOTES) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="data-table-sub" style="color:var(--text-muted); font-size:10.5px; margin-top:1px;">
                                    <?= $cantTipologias ?> <?= $p->origen === 'manual' ? ($cantTipologias === 1 ? 'ítem' : 'ítems') : ($cantTipologias === 1 ? 'abertura' : 'aberturas') ?>
                                </div>
                            </td>

                            <!-- FECHA -->
                            <td>
                                <span style="font-family:var(--font-mono); font-size:12px; color:var(--text-main);">
                                    <?= htmlspecialchars($fechaFormateada, ENT_QUOTES) ?>
                                </span>
                            </td>

                            <!-- ESTADO -->
                            <td class="estado-cell col-estado">
                                <div class="estado-stack">
                                    <div class="estado-main">
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars($estadoLabel, ENT_QUOTES) ?>
                                        </span>
                                    </div>

                                    <?php if ($isAnuladoRow): ?>
                                        <div class="estado-line" title="Presupuesto anulado en modo consulta">
                                            <span class="estado-label">Modo:</span>
                                            <span class="estado-value">
                                                <span class="badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:10.5px; padding:2px 6px;">Consulta</span>
                                            </span>
                                        </div>
                                    <?php elseif ($estado === 'confirmado'): ?>
                                        <?php
                                            $go = $p->getGestionOperativa();
                                            $totalP = $p->getTotalPresupuesto();
                                            $estCobranza = $go->getEstadoCobranza($totalP);

                                            $cobranzaBadgeClass = match($estCobranza) {
                                                'cobrado', 'pagado' => 'badge-cobranza-cobrado',
                                                'parcial' => 'badge-cobranza-parcial',
                                                default => 'badge-cobranza-sin-cobros',
                                            };
                                            $cobranzaBadgeText = match($estCobranza) {
                                                'cobrado', 'pagado' => 'Cobrado',
                                                'parcial' => 'Parcial',
                                                default => 'Sin cobros',
                                            };

                                            // Consulta desacoplada al módulo Facturación (solo lectura)
                                            $estFacturacion = isset($facturacionQuery)
                                                ? $facturacionQuery->obtenerEstado((string)$p->numero)
                                                : 'pendiente';

                                            $facturacionBadgeClass = ($estFacturacion === 'facturado')
                                                ? 'badge-facturacion-facturado'
                                                : 'badge-facturacion-pendiente';
                                            $facturacionBadgeText = ($estFacturacion === 'facturado')
                                                ? 'Facturado'
                                                : 'Pendiente';
                                        ?>
                                        <div class="estado-line" title="Estado de cobranza">
                                            <span class="estado-label">Cobranza:</span>
                                            <span class="estado-value">
                                                <span class="badge <?= $cobranzaBadgeClass ?>"><?= $cobranzaBadgeText ?></span>
                                            </span>
                                        </div>

                                        <div class="estado-line" title="Estado de facturación">
                                            <span class="estado-label">Facturación:</span>
                                            <span class="estado-value">
                                                <span class="badge <?= $facturacionBadgeClass ?>"><?= $facturacionBadgeText ?></span>
                                            </span>
                                        </div>
                                    <?php elseif ($estado === 'anulado'): ?>
                                        <div class="estado-line" title="Presupuesto anulado en modo consulta">
                                            <span class="estado-label">Modo:</span>
                                            <span class="estado-value">
                                                <span class="badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:10.5px; padding:2px 6px;">Consulta</span>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <?php
                                            $mailEstado = $p->mail['estado'] ?? 'no_enviado';
                                            $mailEnviado = ($mailEstado === 'enviado');
                                            $mailBadgeClass = $mailEnviado ? 'badge-mail-enviado' : 'badge-mail-no-enviado';
                                            $mailBadgeText = $mailEnviado ? 'Enviado' : 'No enviado';

                                            $mailFechaFormatted = null;
                                            if ($mailEnviado && !empty($p->mail['fecha'])) {
                                                try {
                                                    $dt = new \DateTime((string)$p->mail['fecha']);
                                                    $dt->setTimezone(new \DateTimeZone('America/Argentina/Buenos_Aires'));
                                                    $mailFechaFormatted = $dt->format('d/m/Y H:i');
                                                } catch (\Throwable) {
                                                    $mailFechaFormatted = (string)$p->mail['fecha'];
                                                }
                                            }
                                        ?>
                                        <div class="estado-line" title="Estado de envío de presupuesto por mail">
                                            <span class="estado-label">Mail:</span>
                                            <span class="estado-value">
                                                <span class="badge <?= $mailBadgeClass ?>"><?= $mailBadgeText ?></span>
                                            </span>
                                        </div>
                                        <?php if ($mailEnviado && !empty($mailFechaFormatted)): ?>
                                            <div class="mail-fecha" title="Fecha de envío por mail"><?= htmlspecialchars($mailFechaFormatted, ENT_QUOTES) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- TOTAL -->
                            <td style="text-align: right; white-space: nowrap; vertical-align: top; padding-top: 14px;">
                                <?php if ($totalCalc !== null): ?>
                                    <div class="data-table-total">
                                        <span class="data-table-currency"><?= htmlspecialchars($simbolo, ENT_QUOTES) ?></span> <?= number_format((float)$totalCalc, 2, ',', '.') ?>
                                    </div>
                                    <div class="data-table-moneda-sub">
                                        <?= htmlspecialchars($moneda, ENT_QUOTES) ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--text-dim);">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- ACCIONES -->
                            <td style="text-align: right; vertical-align: top; padding-top: 14px;">
                                <div class="table-actions">
                                    <?php if ($isAnuladoRow): ?>
                                        <a href="<?= url('/' . 'presupuestos/' . (urlencode($p->numero))) ?>" class="btn btn-secondary btn-action" title="Ver presupuesto en modo consulta">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Ver</span>
                                        </a>
                                        <?php if (\App\Core\Auth\Auth::can('presupuestos.anular') || \App\Core\Auth\Auth::isAdmin()): ?>
<form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$p->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto a borrador para volver a editarlo?');">
                                            <?= \App\Core\Security\Csrf::field() ?>
                                            <button type="submit" class="btn btn-secondary btn-action" style="color:var(--brand-primary); font-weight:600; cursor:pointer;" title="Reabrir presupuesto a borrador para editar">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <span>Reabrir</span>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    <?php elseif ($estado === 'confirmado'): ?>
                                        <a href="<?= url('/' . 'presupuestos/' . (urlencode($p->numero))) ?>" class="btn btn-secondary btn-action" title="Ver presupuesto en modo consulta">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Ver</span>
                                        </a>
                                        <?php if (\App\Core\Auth\Auth::can('presupuestos.confirmar') || \App\Core\Auth\Auth::can('presupuestos.editar') || \App\Core\Auth\Auth::isAdmin()): ?>
<form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$p->numero) . '/reabrir') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea reabrir este presupuesto confirmado para volver a editarlo?');">
                                            <?= \App\Core\Security\Csrf::field() ?>
                                            <button type="submit" class="btn btn-secondary btn-action" style="color:var(--brand-primary); font-weight:600; cursor:pointer;" title="Reabrir presupuesto a borrador para editar">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <span>Reabrir</span>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-secondary btn-action btn-enviar-mail" data-id="<?= htmlspecialchars($p->numero, ENT_QUOTES) ?>" title="Marcar presupuesto como enviado por mail">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            <span>Enviar por mail</span>
                                        </button>
                                        <a href="<?= url('/' . 'presupuestos/' . (urlencode($p->numero))) ?>" class="btn btn-secondary btn-action" title="Abrir editor completo">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Editar</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= url('/' . 'presupuestos/' . (urlencode($p->numero)) . '/preview') ?>" class="btn btn-secondary btn-action" title="Ver vista previa de impresión">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Preview</span>
                                    </a>
                                    <?php if ($estado === 'borrador' && (\App\Core\Auth\Auth::can('presupuestos.eliminar') || \App\Core\Auth\Auth::isAdmin())): ?>
                                        <form method="POST" action="<?= url('/presupuestos/' . urlencode((string)$p->numero) . '/eliminar') ?>" style="margin: 0; padding: 0; display: inline-flex;" onsubmit="return confirm('¿Desea eliminar este presupuesto borrador?');">
                                            <?= \App\Core\Security\Csrf::field() ?>
                                            <button type="submit" class="btn btn-secondary btn-action btn-action-danger btn-icon-only" title="Eliminar borrador">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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

    <!-- PIE Y PAGINACIÓN PREPARADA (50 REGISTROS POR PÁGINA) -->
    <div class="pagination-bar">
        <div style="display:flex; align-items:center; gap:8px;">
            <span>
                Mostrando <?= count($presupuestos) > 0 ? '1 a ' . count($presupuestos) : '0' ?> de <?= (int)$totalRegistros ?> presupuestos
            </span>
            <span style="color:var(--text-dim);">&bull;</span>
            <span style="color:var(--text-dim); font-size:11px;">
                50 registros por página
            </span>
        </div>

        <div class="pagination-controls">
            <span class="pagination-btn disabled" title="Página anterior">
                &larr; Anterior
            </span>
            <span class="pagination-btn active">
                1
            </span>
            <span class="pagination-btn disabled" title="Página siguiente">
                Siguiente &rarr;
            </span>
        </div>
    </div>
</div>

<style>
.table-presupuestos th.col-estado,
.table-presupuestos td.col-estado,
.data-table th.col-estado,
.data-table td.col-estado {
    width: 235px;
    min-width: 220px;
}
.estado-cell {
    min-width: 220px;
    vertical-align: top;
    padding-top: 14px;
}
.estado-stack {
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: flex-start;
}
.estado-main {
    margin-bottom: 2px;
}
.estado-main .badge {
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.6px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1.25;
}
.estado-line {
    display: grid;
    grid-template-columns: 82px auto;
    align-items: center;
    column-gap: 6px;
    min-height: 20px;
    width: 100%;
}
.estado-line .estado-label {
    font-size: 10.5px;
    font-weight: 600;
    color: #475569;
    white-space: nowrap;
    line-height: 1.2;
}
.estado-line .estado-value {
    display: inline-flex;
    align-items: center;
}
.estado-line .badge {
    min-width: 72px;
    justify-content: center;
    text-align: center;
    padding: 2px 8px;
    font-size: 10px;
    font-weight: 700;
    border-radius: 4px;
    letter-spacing: 0.2px;
    text-transform: none;
    line-height: 1.2;
    display: inline-flex;
    align-items: center;
}
.badge-cobranza-cobrado { color: #047857; background-color: #ecfdf5; border: 1px solid #a7f3d0; }
.badge-cobranza-parcial { color: #0369a1; background-color: #f0f9ff; border: 1px solid #bae6fd; }
.badge-cobranza-sin-cobros { color: #475569; background-color: #f8fafc; border: 1px solid #cbd5e1; }
.badge-facturacion-facturado { color: #065f46; background-color: #f0fdf4; border: 1px solid #bbf7d0; }
.badge-facturacion-pendiente { color: #92400e; background-color: #fffbeb; border: 1px solid #fde68a; }
.badge-mail-enviado { color: #047857; background-color: #ecfdf5; border: 1px solid #a7f3d0; }
.badge-mail-no-enviado { color: #64748b; background-color: #f8fafc; border: 1px solid #cbd5e1; }
.mail-fecha {
    margin-top: 2px;
    font-size: 9px;
    line-height: 1.1;
    color: #94a3b8;
    font-weight: 500;
    white-space: nowrap;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', async function(e) {
        const btn = e.target.closest('.btn-enviar-mail');
        if (!btn) return;

        e.preventDefault();
        const id = btn.getAttribute('data-id');
        if (!id) return;

        btn.disabled = true;
        btn.style.opacity = '0.6';

        try {
            const baseUrl = <?= json_encode(rtrim(url('/presupuestos'), '/') . '/') ?>;
            const res = await fetch(baseUrl + encodeURIComponent(id) + '?action=enviar_mail', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': <?= json_encode(\App\Core\Security\Csrf::token()) ?>
                }
            });
            const json = await res.json();
            if (json.ok && json.data) {
                const tr = btn.closest('tr');
                if (tr) {
                    const estadoStack = tr.querySelector('.estado-stack');
                    if (estadoStack) {
                        const badgeEl = estadoStack.querySelector('.estado-line .badge');
                        if (badgeEl) {
                            badgeEl.className = 'badge badge-mail-enviado';
                            badgeEl.textContent = 'Enviado';
                        }
                        let fechaEl = estadoStack.querySelector('.mail-fecha');
                        if (!fechaEl) {
                            fechaEl = document.createElement('div');
                            fechaEl.className = 'mail-fecha';
                            fechaEl.title = 'Fecha de envío por mail';
                            estadoStack.appendChild(fechaEl);
                        }
                        fechaEl.textContent = json.data.fecha_formateada || '';
                    }
                }
            } else {
                alert(json.error || 'No se pudo registrar el envío por mail.');
            }
        } catch (err) {
            console.error('Error al registrar envío por mail:', err);
            alert('Error de conexión al registrar el envío por mail.');
        } finally {
            btn.disabled = false;
            btn.style.opacity = '1';
        }
    });
});
</script>


