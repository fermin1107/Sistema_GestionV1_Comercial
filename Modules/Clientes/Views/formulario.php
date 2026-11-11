<?php
declare(strict_types=1);

/** @var bool $esEdicion */
/** @var \App\Modules\Clientes\Domain\Cliente|null $cliente */
/** @var string|null $error */
/** @var array<string, mixed> $datos */

$titulo = $esEdicion ? 'Editar Cliente #' . ($cliente?->id ?? '') : 'Nuevo Cliente';
$actionUrl = $esEdicion ? url('/clientes/' . ($cliente?->id ?? '') . '/editar') : url('/clientes/nuevo');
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
    <span class="current"><?= htmlspecialchars($titulo, ENT_QUOTES) ?></span>
</div>

<div style="max-width: 860px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: 800; color: #f8fafc; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            <?= htmlspecialchars($titulo, ENT_QUOTES) ?>
        </h1>
        <p style="font-size: 13.5px; color: #94a3b8; margin: 0;">
            <?= $esEdicion ? 'Actualice la información comercial y de contacto del cliente.' : ('Complete los datos para dar de alta una nueva cuenta de cliente en ' . htmlspecialchars((string)company('nombre_comercial', 'el sistema'), ENT_QUOTES) . '.') ?>
        </p>
    </div>

    <?php if (!empty($error)): ?>
        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; color: #fca5a5; font-size: 13.5px; font-weight: 600;">
            <svg style="width: 20px; height: 20px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES) ?>" class="cliente-form-card">
        <?= \App\Core\Security\Csrf::field() ?>
        <div class="cliente-form-header">
            <div style="font-size: 15px; font-weight: 700; color: #f8fafc;">
                Datos Principales del Cliente
            </div>
            <div style="font-size: 12px; color: #94a3b8;">
                Campos con <span style="color:#ef4444; font-weight:700;">*</span> obligatorios
            </div>
        </div>

        <div class="cliente-form-body">
            <div class="cliente-form-grid">
                <!-- NOMBRE / RAZÓN SOCIAL (OBLIGATORIO) -->
                <div class="cliente-form-group cliente-form-full">
                    <label for="nombre_razon_social">Nombre o Razón Social <span class="req">*</span></label>
                    <input type="text" id="nombre_razon_social" name="nombre_razon_social" required
                           value="<?= htmlspecialchars((string)($datos['nombre_razon_social'] ?? ($cliente?->nombreRazonSocial ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: UCES, Arq. Gómez, Aluminios del Plata S.A.">
                    <span class="form-help">Identificador visible principal para presupuestos y comprobantes.</span>
                </div>

                <!-- CUIT / DNI (OPCIONAL, UNICIDAD VALIDADA) -->
                <div class="cliente-form-group">
                    <label for="cuit_dni">CUIT / DNI</label>
                    <input type="text" id="cuit_dni" name="cuit_dni"
                           value="<?= htmlspecialchars((string)($datos['cuit_dni'] ?? ($cliente?->cuitDni ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: 30-71123456-8 o 28123456">
                    <span class="form-help">Si se indica, el sistema valida que no esté duplicado.</span>
                </div>

                <!-- CONDICIÓN FISCAL (OPCIONAL) -->
                <div class="cliente-form-group">
                    <label for="condicion_fiscal">Condición Fiscal / IVA</label>
                    <input type="text" id="condicion_fiscal" name="condicion_fiscal"
                           value="<?= htmlspecialchars((string)($datos['condicion_fiscal'] ?? ($cliente?->condicionFiscal ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: IVA Responsable Inscripto, Monotributo, Consumidor Final">
                </div>

                <!-- PERSONA DE CONTACTO (OPCIONAL) -->
                <div class="cliente-form-group">
                    <label for="contacto">Persona de Contacto</label>
                    <input type="text" id="contacto" name="contacto"
                           value="<?= htmlspecialchars((string)($datos['contacto'] ?? ($cliente?->contacto ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: Juan Pérez / Arq. Responsable">
                </div>

                <!-- TELÉFONO (OPCIONAL) -->
                <div class="cliente-form-group">
                    <label for="telefono">Teléfono / Celular</label>
                    <input type="text" id="telefono" name="telefono"
                           value="<?= htmlspecialchars((string)($datos['telefono'] ?? ($cliente?->telefono ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: +54 9 11 4455-6677">
                </div>

                <!-- EMAIL (OPCIONAL, FORMATO VALIDADO) -->
                <div class="cliente-form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars((string)($datos['email'] ?? ($cliente?->email ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: contacto@empresa.com">
                </div>

                <!-- DIRECCIÓN (OPCIONAL) -->
                <div class="cliente-form-group cliente-form-full">
                    <label for="direccion">Dirección / Localidad</label>
                    <input type="text" id="direccion" name="direccion"
                           value="<?= htmlspecialchars((string)($datos['direccion'] ?? ($cliente?->direccion ?? '')), ENT_QUOTES) ?>"
                           class="cliente-input" placeholder="Ej: Av. Córdoba 1450, CABA">
                </div>

                <!-- OBSERVACIONES (OPCIONAL) -->
                <div class="cliente-form-group cliente-form-full">
                    <label for="observaciones">Observaciones Internas</label>
                    <textarea id="observaciones" name="observaciones" class="cliente-textarea" placeholder="Notas sobre el cliente, condiciones particulares de atención, etc."><?= htmlspecialchars((string)($datos['observaciones'] ?? ($cliente?->observaciones ?? '')), ENT_QUOTES) ?></textarea>
                </div>

                <!-- ESTADO ACTIVO/INACTIVO (EN EDICIÓN) -->
                <?php if ($esEdicion): ?>
                    <div class="cliente-form-group cliente-form-full">
                        <label for="activo">Estado Operativo</label>
                        <select id="activo" name="activo" class="cliente-select" style="max-width: 240px;">
                            <option value="1" <?= ($cliente?->activo ?? true) ? 'selected' : '' ?>>Activo</option>
                            <option value="0" <?= !($cliente?->activo ?? true) ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                        <span class="form-help">Los clientes inactivos se conservan en el historial sin borrado físico.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="cliente-form-footer">
            <a href="<?= $esEdicion ? url('/clientes/' . ($cliente?->id ?? '')) : url('/clientes') ?>" class="btn btn-secondary">
                Cancelar
            </a>
            <button type="submit" class="btn btn-primary" style="font-weight: 700; padding: 9px 20px;">
                <?= $esEdicion ? 'Guardar Cambios' : 'Registrar Cliente' ?>
            </button>
        </div>
    </form>
</div>
