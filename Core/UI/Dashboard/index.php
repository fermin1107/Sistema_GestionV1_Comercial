<?php
declare(strict_types=1);

/** @var array<string, mixed> $company */
/** @var string|null $presupuestoNumero */
/** @var string|null $presupuestoEstado */
/** @var string|null $presupuestoCliente */
/** @var string|null $presupuestoObra */
/** @var float|null $presupuestoTotal */
/** @var int $presupuestoCantItems */
?>

<?php if (\App\Core\Auth\Auth::isAdmin() && !empty($kpis)): ?>
    <?php
    $baseUrl = url('/');
    require dirname(__DIR__, 3) . '/Modules/Estadisticas/Views/partials/panel_estadisticas.php';
    ?>
    <div style="margin: 28px 0 24px 0; border-top: 1px solid var(--border, #e2e8f0);"></div>
<?php else: ?>
    <!-- BIENVENIDA (Para usuarios no administradores) -->
    <div style="margin-bottom: 28px;">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
            <span style="font-size:12px; font-weight:700; color:var(--brand-primary); text-transform:uppercase; letter-spacing:0.8px;">Panel de Control</span>
            <span style="color:var(--text-dim);">&bull;</span>
            <span style="font-size:12px; color:var(--text-muted);"><?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?></span>
        </div>
        <h1 style="font-size:24px; font-weight:800; color:var(--text-primary); letter-spacing:-0.5px; margin-bottom:4px;">Bienvenido al Sistema de Gestión</h1>
        <p style="font-size:13px; color:var(--text-muted);">
            Centralización de presupuestos, aberturas de aluminio, cotizaciones y seguimiento comercial.
        </p>
    </div>
<?php endif; ?>

<!-- ACCESO RÁPIDO: ÚLTIMO PRESUPUESTO ACTIVO -->
<section class="card" style="border-left: 4px solid var(--brand-accent); padding: 24px; margin-bottom: 32px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;">
    <?php if (!empty($presupuestoNumero)): ?>
        <div>
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--brand-primary); margin-bottom: 4px;">
                Último Presupuesto #<?= htmlspecialchars((string)$presupuestoNumero, ENT_QUOTES) ?> &bull; <?= htmlspecialchars(ucfirst((string)$presupuestoEstado), ENT_QUOTES) ?>
            </div>
            <div style="font-size: 15px; font-weight: 700; color: var(--text-primary); margin-bottom: 4px;">
                <?= htmlspecialchars((string)$presupuestoCliente, ENT_QUOTES) ?>
                <?php if (!empty($presupuestoObra)): ?>
                    <span style="font-weight: 500; color: var(--text-muted);">&mdash; <?= htmlspecialchars((string)$presupuestoObra, ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>
            <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin: 0;">
                <?= (int)$presupuestoCantItems ?> ítem(s) registrados<?= $presupuestoTotal !== null ? ' &bull; Total: $ ' . number_format((float)$presupuestoTotal, 2, ',', '.') : '' ?>
            </p>
        </div>
        <a href="<?= url('/presupuestos/' . rawurlencode((string)$presupuestoNumero)) ?>" class="btn btn-primary" style="text-decoration: none;">
            Abrir Presupuesto &rarr;
        </a>
    <?php else: ?>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin: 0;">
            Edición interactiva de aberturas, tipologías, medidas, línea, color, vidrio, accesorios, condiciones comerciales y totales para <?= htmlspecialchars((string)company('nombre_comercial', 'Sistema de Gestión'), ENT_QUOTES) ?>.
        </p>
        <a href="<?= url('/presupuestos') ?>" class="btn btn-primary" style="text-decoration: none;">
            Ir a Presupuestos &rarr;
        </a>
    <?php endif; ?>
</section>

<!-- SECCIÓN: MÓDULOS DE LA ARQUITECTURA -->
<div style="font-size: 13px; font-weight: 800; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 16px; display: flex; align-items: center; gap: 8px; text-transform: uppercase;">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
    Módulos del Sistema
</div>

<div class="grid-3">

    <!-- 01. Presupuestos -->
    <div class="card" style="border-top: 3px solid var(--brand-accent);">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: var(--brand-primary-soft); color: var(--brand-primary); border: 1px solid #fde68a;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <span class="badge badge-confirmado">Operativo</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">02 &bull; Presupuestos</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Edición interactiva de aberturas, tipologías, medidas, línea, color, vidrio, accesorios, condiciones comerciales y totales.
        </p>
        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <a href="<?= url('/presupuestos') ?>" style="font-size: 12px; font-weight: 700; color: var(--brand-primary); text-decoration: none;">
                Ingresar al módulo &rarr;
            </a>
            <span style="font-size: 11px; color: var(--text-muted); font-family: var(--font-mono);">Listado</span>
        </div>
    </div>

    <!-- 02. Clientes -->
    <div class="card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--text-secondary); border: 1px solid var(--border);">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <span class="badge badge-subtle">Próximamente</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">01 &bull; Clientes</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Gestión centralizada de clientes, CUIT, condiciones comerciales, historial de presupuestos y asignación de tarifas.
        </p>
        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <a href="<?= url('/clientes') ?>" style="font-size: 12px; font-weight: 700; color: var(--brand-primary); text-decoration: none;">
                Ingresar al módulo &rarr;
            </a>
            <span style="font-size: 11px; color: var(--text-muted); font-family: var(--font-mono);">Listado</span>
        </div>
    </div>

        <!-- 03. Precios y Tipologías -->
    <div class="card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--text-secondary); border: 1px solid var(--border);">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            </div>
            <span class="badge badge-subtle">Próximamente</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">04 &bull; Precios y Catálogo</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Tarifarios de líneas (Módena, A30, Herrero), vidrios, colores, adicionales y reglas de cálculo.
        </p>
       <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <a href="<?= url('/precios') ?>" style="font-size: 12px; font-weight: 700; color: var(--brand-primary); text-decoration: none;">
                Ingresar al módulo &rarr;
            </a>
            <span style="font-size: 11px; color: var(--text-muted); font-family: var(--font-mono);">Listado</span>
        </div>
    </div>

    <!-- 04. Cotizador Rápido de Mostrador -->
    <div class="card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--text-secondary); border: 1px solid var(--border);">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <span class="badge badge-subtle">Próximamente</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">03 &bull; Cotizador Mostrador</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Estimación ágil de precios para atención en mostrador y conversión instantánea a presupuesto borrador.
        </p>
        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <span style="font-size: 12px; color: var(--text-muted);">En planificación</span>
            <span style="font-size: 11px; color: var(--text-muted);">Etapa 2</span>
        </div>
    </div>



    <!-- 05. Documentación SharePoint -->
    <div class="card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--text-secondary); border: 1px solid var(--border);">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
            </div>
            <span class="badge badge-subtle">Infraestructura</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">06 &bull; SharePoint & OneDrive</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Almacenamiento de archivos originales, planos generados y documentos PDF sincronizados en PCs locales.
        </p>
        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <span style="font-size: 12px; color: var(--text-muted);">Microsoft 365</span>
            <span style="font-size: 11px; color: var(--text-muted);">OneDrive Sync</span>
        </div>
    </div>

    <!-- 06. Herramienta Técnica WinProject -->
    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
    <div class="card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px;">
            <div style="width: 38px; height: 38px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: var(--text-secondary); border: 1px solid var(--border);">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
            </div>
            <span class="badge badge-subtle">Utilidad Técnica</span>
        </div>
        <h3 style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px;">Diagnóstico WinProject</h3>
        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.5; margin-bottom: 18px;">
            Herramienta interna de análisis y auditoría técnica de planillas Excel generadas por WinProject.
        </p>
        <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border);">
            <a href="<?= url('/presupuestos/diagnostico') ?>" style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-decoration: none;">
                Abrir herramienta &rarr;
            </a>
            <span style="font-size: 11px; color: var(--text-dim); font-family: var(--font-mono);">Parser v2.0</span>
        </div>
    </div>
    <?php endif; ?>

</div>
