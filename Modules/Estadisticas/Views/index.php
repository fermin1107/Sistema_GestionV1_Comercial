<?php

declare(strict_types=1);

/** @var array<string, mixed> $kpis */
/** @var array<string, mixed> $desglose */
/** @var array<int, array<string, mixed>> $evolucion */

$baseUrl = url('/estadisticas');

require __DIR__ . '/partials/panel_estadisticas.php';
?>

<!-- PIE INFORMATIVO DE INTEGRIDAD DE DATOS -->
<div style="max-width: 1440px; margin: 0 auto; padding: 12px 16px; background: #f8fafc; border: 1px solid var(--border, #e2e8f0); border-radius: 8px; font-size: 12px; color: var(--text-muted, #64748b); display: flex; align-items: center; justify-content: space-between; gap: 12px;">
    <div style="display: flex; align-items: center; gap: 8px;">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        <span>Módulo de <strong>Estadísticas Consolidadas</strong> en modo <strong>Solo Lectura</strong>. Todos los cálculos se efectúan directamente desde las tablas autoritativas sin operaciones de escritura.</span>
    </div>
    <span style="font-family: var(--font-mono, monospace); font-size: 11px; color: var(--text-dim, #94a3b8);">v1.0.0</span>
</div>
