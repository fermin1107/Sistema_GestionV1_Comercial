<?php
declare(strict_types=1);

/** @var string $numero */
?>

<!-- BREADCRUMB -->
<div class="etiquetas-breadcrumb">
    <a href="<?= url('/') ?>">Inicio</a>
    <span class="separator">/</span>
    <a href="<?= url('/etiquetas') ?>">Etiquetas</a>
    <span class="separator">/</span>
    <span class="current">No encontrado</span>
</div>

<div class="card" style="max-width: 540px; margin: 40px auto; text-align: center; padding: 48px 24px;">
    <div style="width: 56px; height: 56px; border-radius: 50%; background: #fef2f2; color: #ef4444; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
        <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    </div>
    <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 8px 0;">Presupuesto no encontrado</h3>
    <p style="font-size: 13.5px; color: #64748b; margin: 0 0 24px 0;">
        No existe un presupuesto registrado con el número <strong>#<?= htmlspecialchars($numero, ENT_QUOTES) ?></strong> en el sistema.
    </p>
    <a href="<?= url('/etiquetas') ?>" class="btn btn-primary">Volver a buscar</a>
</div>
