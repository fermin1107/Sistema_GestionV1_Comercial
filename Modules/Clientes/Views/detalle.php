<?php
declare(strict_types=1);

/** @var \App\Modules\Clientes\Domain\Cliente $cliente */
?>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="<?= url('/') ?>">
        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Inicio</span>
    </a>
    <span class="separator">/</span>
    <a href="<?= url('/clientes') ?>">Clientes</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) ?></span>
</div>

<?php 
$errorMsg = $error ?? ($_GET['error'] ?? null);
if (!empty($errorMsg)): 
?>
    <div style="background: #fef2f2; border: 1px solid #f87171; border-left: 4px solid #dc2626; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; color: #991b1b; font-size: 14px; font-weight: 700;">
        <svg style="width: 22px; height: 22px; color: #dc2626; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <div><?= htmlspecialchars((string)$errorMsg, ENT_QUOTES) ?></div>
    </div>
<?php endif; ?>

<!-- HEADER CARD (SUPERFICIE CLARA Y ELEGANTE) -->
<div class="cliente-detail-header-card">
    <div class="cliente-detail-title-box">
        <div class="cliente-detail-avatar">
            <?= htmlspecialchars(mb_substr($cliente->nombreRazonSocial, 0, 2), ENT_QUOTES) ?>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px; flex-wrap: wrap;">
                <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.2px;">
                    <?= htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) ?>
                </h1>
                <?php if ($cliente->activo): ?>
                    <span class="badge-cliente-activo">Activo</span>
                <?php else: ?>
                    <span class="badge-cliente-inactivo">Inactivo</span>
                <?php endif; ?>
            </div>
            <div style="font-size: 13px; color: #64748b; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <span>ID: <code style="color: #d97706; font-weight: 700; font-family: var(--font-mono, monospace);"><?= htmlspecialchars($cliente->id, ENT_QUOTES) ?></code></span>
                <?php if ($cliente->cuitDni): ?>
                    <span style="color: #cbd5e1;">&bull;</span>
                    <span>CUIT/DNI: <strong style="color: #334155; font-family: var(--font-mono, monospace);"><?= htmlspecialchars($cliente->cuitDni, ENT_QUOTES) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <a href="<?= url('/' . 'clientes/' . (htmlspecialchars($cliente->id, ENT_QUOTES)) . '/editar') ?>" class="btn btn-primary" style="font-weight: 700; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px;">
            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <span>Editar</span>
        </a>

        <!-- TOGGLE ESTADO ACTIVO/INACTIVO -->
        <form method="POST" action="<?= url('/' . 'clientes/' . (htmlspecialchars($cliente->id, ENT_QUOTES)) . '/estado') ?>" class="form-toggle-estado" style="margin: 0;">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="activo" value="<?= $cliente->activo ? '0' : '1' ?>">
            <?php if ($cliente->activo): ?>
                <button type="submit" class="btn btn-outline" style="color: #dc2626; border-color: #fca5a5; padding: 8px 14px;" title="Marcar cliente como inactivo">
                    Desactivar
                </button>
            <?php else: ?>
                <button type="submit" class="btn btn-confirm" style="padding: 8px 16px;" title="Reactivar cliente para operaciones">
                    Activar
                </button>
            <?php endif; ?>
        </form>

        <!-- ELIMINAR (SOLO ADMIN) -->
        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
            <form method="POST" action="<?= url('/' . 'clientes/' . (htmlspecialchars($cliente->id, ENT_QUOTES)) . '/eliminar') ?>" style="margin: 0;" onsubmit="return confirm('¿Desea eliminar este cliente?');">
                <?= \App\Core\Security\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.3); padding: 8px 14px; display: inline-flex; align-items: center; gap: 6px;" title="Eliminar cliente">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Eliminar</span>
                </button>
            </form>
        <?php endif; ?>

        <a href="<?= url('/clientes') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px;">
            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Volver</span>
        </a>
    </div>
</div>


<!-- INFORMACIÓN DETALLADA -->
<div class="cliente-detail-info-grid">
    <!-- COLUMNA PRINCIPAL -->
    <div>
        <!-- DATOS COMERCIALES -->
        <div class="cliente-card-section">
            <h3>
                <svg style="width: 17px; height: 17px; color: #d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Datos Comerciales</span>
            </h3>
            <dl class="cliente-dl">
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Razón Social</dt>
                    <dd class="cliente-dl-dd"><?= htmlspecialchars($cliente->nombreRazonSocial, ENT_QUOTES) ?></dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">CUIT / DNI</dt>
                    <dd class="cliente-dl-dd" style="font-family: var(--font-mono, monospace);"><?= $cliente->cuitDni ? htmlspecialchars($cliente->cuitDni, ENT_QUOTES) : '<span style="color:#94a3b8;">No informado</span>' ?></dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Condición Fiscal</dt>
                    <dd class="cliente-dl-dd"><?= $cliente->condicionFiscal ? htmlspecialchars($cliente->condicionFiscal, ENT_QUOTES) : '<span style="color:#94a3b8;">No informada</span>' ?></dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Estado Operativo</dt>
                    <dd class="cliente-dl-dd"><?= $cliente->activo ? '<span style="color:#059669; font-weight: 700;">Activo para operaciones</span>' : '<span style="color:#64748b; font-weight: 700;">Inactivo</span>' ?></dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Identificador</dt>
                    <dd class="cliente-dl-dd" style="font-family: var(--font-mono, monospace); font-size: 13px; color: #d97706;"><?= htmlspecialchars($cliente->id, ENT_QUOTES) ?></dd>
                </div>
            </dl>
        </div>

        <!-- DATOS DE CONTACTO Y UBICACIÓN -->
        <div class="cliente-card-section">
            <h3>
                <svg style="width: 17px; height: 17px; color: #0284c7;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>Contacto y Ubicación</span>
            </h3>
            <dl class="cliente-dl">
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Persona de Contacto</dt>
                    <dd class="cliente-dl-dd"><?= $cliente->contacto ? htmlspecialchars($cliente->contacto, ENT_QUOTES) : '<span style="color:#94a3b8;">No especificada</span>' ?></dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Teléfono / Celular</dt>
                    <dd class="cliente-dl-dd">
                        <?php if ($cliente->telefono): ?>
                            <a href="tel:<?= htmlspecialchars($cliente->telefono, ENT_QUOTES) ?>"><?= htmlspecialchars($cliente->telefono, ENT_QUOTES) ?></a>
                        <?php else: ?>
                            <span style="color:#94a3b8;">No informado</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Correo Electrónico</dt>
                    <dd class="cliente-dl-dd">
                        <?php if ($cliente->email): ?>
                            <a href="mailto:<?= htmlspecialchars($cliente->email, ENT_QUOTES) ?>"><?= htmlspecialchars($cliente->email, ENT_QUOTES) ?></a>
                        <?php else: ?>
                            <span style="color:#94a3b8;">No informado</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="cliente-dl-item">
                    <dt class="cliente-dl-dt">Dirección / Obra</dt>
                    <dd class="cliente-dl-dd"><?= $cliente->direccion ? htmlspecialchars($cliente->direccion, ENT_QUOTES) : '<span style="color:#94a3b8;">No especificada</span>' ?></dd>
                </div>
            </dl>
        </div>

        <!-- OBSERVACIONES -->
        <?php if ($cliente->observaciones): ?>
            <div class="cliente-card-section">
                <h3>
                    <svg style="width: 17px; height: 17px; color: #7c3aed;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                    <span>Observaciones Internas</span>
                </h3>
                <div style="font-size: 13.5px; line-height: 1.6; color: #334155; background: #f8fafc; padding: 14px 18px; border-radius: 8px; border: 1px solid var(--border); border-left: 3px solid #7c3aed; white-space: pre-wrap;"><?= htmlspecialchars($cliente->observaciones, ENT_QUOTES) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- COLUMNA LATERAL (AUDITORÍA & PRÓXIMA FASE) -->
    <div>
        <div class="cliente-card-section">
            <h3>
                <svg style="width: 16px; height: 16px; color: #64748b;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Registro y Auditoría</span>
            </h3>
            <div style="font-size: 12.5px; color: #64748b; display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <span style="font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">Fecha de Alta:</span>
                    <span style="font-family: var(--font-mono, monospace); color: #0f172a; font-weight: 600;"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cliente->creadoEn)), ENT_QUOTES) ?></span>
                </div>
                <div>
                    <span style="font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">Última Modificación:</span>
                    <span style="font-family: var(--font-mono, monospace); color: #0f172a; font-weight: 600;"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($cliente->actualizadoEn)), ENT_QUOTES) ?></span>
                </div>
            </div>
        </div>

        <div class="cliente-future-box">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <div style="font-weight: 700; color: #0f172a; margin-bottom: 4px;">Integración de Presupuestos</div>
            <div style="color: #475569;">En la <strong>Fase 2</strong>, este cliente se vinculará directamente con sus presupuestos, obras y cotizaciones asociadas.</div>
        </div>
    </div>
</div>
