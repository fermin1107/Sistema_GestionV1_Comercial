<?php
declare(strict_types=1);

/** @var \App\Modules\Presupuestos\Domain\Presupuesto|null $presupuesto */
/** @var array<int, \App\Modules\Etiquetas\Domain\ItemEtiqueta> $items */
?>

<!-- BREADCRUMB -->
<div class="etiquetas-breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <span class="current">Etiquetas de Fabricación</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="etiquetas-header-row">
    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Etiquetas de Fabricación
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Impresión y rotulado de aberturas de carpintería para taller en pliegos autoadhesivos Húsares H34165.
        </p>
    </div>
</div>

<div class="card" style="max-width: 620px; margin: 20px auto; text-align: center; padding: 40px 24px;">
    <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--brand-primary-soft); color: var(--brand-primary); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
        <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    </div>
    <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 8px 0;">Seleccionar Presupuesto para Fabricación</h3>
    <p style="font-size: 13.5px; color: #64748b; margin: 0 0 24px 0;">
        Ingresa el número de presupuesto confirmado para cargar sus aberturas y generar las etiquetas.
    </p>

    <form method="GET" action="<?= url('/etiquetas/generar') ?>" style="display: flex; gap: 10px; max-width: 420px; margin: 0 auto;">
        <div style="position: relative; flex: 1;">
            <input type="text" name="presupuesto" class="field-input mono" placeholder="Ej: 95288" required style="font-size: 15px; font-weight: 700; padding: 10px 14px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">
            Cargar aberturas →
        </button>
    </form>

    <div style="margin-top: 30px; font-size: 12.5px; color: #94a3b8;">
        También puedes ingresar directamente desde cualquier presupuesto confirmado haciendo clic en <strong>Generar etiquetas</strong>.
    </div>
</div>
