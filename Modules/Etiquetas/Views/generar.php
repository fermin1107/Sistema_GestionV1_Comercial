<?php
declare(strict_types=1);

/** @var \App\Modules\Presupuestos\Domain\Presupuesto $presupuesto */
/** @var array<int, \App\Modules\Etiquetas\Domain\ItemEtiqueta> $items */
/** @var \App\Modules\Etiquetas\Domain\FormatoEtiqueta $formato */
?>

<!-- BREADCRUMB -->
<div class="etiquetas-breadcrumb">
    <a href="<?= url('/') ?>">Inicio</a>
    <span class="separator">/</span>
    <a href="<?= url('/presupuestos') ?>">Presupuestos</a>
    <span class="separator">/</span>
    <a href="<?= url('/' . 'presupuestos/' . (urlencode((string)$presupuesto->numero))) ?>">#<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></a>
    <span class="separator">/</span>
    <span class="current">Generar Etiquetas</span>
</div>

<!-- HEADER DEL MÓDULO -->
<div class="etiquetas-header-row">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.3px;">
                Etiquetas de Fabricación &bull; Presupuesto #<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?>
            </h1>
            <?php if ($presupuesto->isConfirmado()): ?>
                <span class="badge badge-confirmado">Confirmado</span>
            <?php else: ?>
                <span class="badge badge-borrador">Borrador</span>
            <?php endif; ?>
        </div>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Selecciona las aberturas a rotular e indica cuántas etiquetas adhesivas imprimir por posición.
        </p>
    </div>
    <div>
        <a href="<?= url('/' . 'presupuestos/' . (urlencode((string)$presupuesto->numero))) ?>" class="btn btn-secondary">
            ← Volver al presupuesto
        </a>
    </div>
</div>

<!-- 1. BLOQUE SUPERIOR: DATOS DEL PRESUPUESTO -->
<div class="presupuesto-summary-card">
    <div>
        <div class="summary-prop-label">N.º de Presupuesto</div>
        <div class="summary-prop-val mono">#<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?></div>
    </div>
    <div>
        <div class="summary-prop-label">Cliente</div>
        <div class="summary-prop-val"><?= htmlspecialchars((string)($presupuesto->cliente['nombre'] ?? ($presupuesto->cliente['razon_social'] ?? '—')), ENT_QUOTES) ?></div>
    </div>
    <div>
        <div class="summary-prop-label">Obra / Destino</div>
        <div class="summary-prop-val"><?= htmlspecialchars((string)($presupuesto->obra['nombre'] ?? ($presupuesto->obra['direccion'] ?? '—')), ENT_QUOTES) ?></div>
    </div>
    <div>
        <div class="summary-prop-label">Fecha de Emisión</div>
        <div class="summary-prop-val"><?= htmlspecialchars((string)($presupuesto->fechaNormalizada ?? ($presupuesto->fechaOriginal ?? '—')), ENT_QUOTES) ?></div>
    </div>
    <div>
        <div class="summary-prop-label">Modos de Impresión</div>
        <div class="summary-prop-val" style="color: #0f172a; font-size: 13px; font-weight: 700;">
            A4 (H34165) &bull; Rollo
        </div>
    </div>
</div>

<form id="formGenerarEtiquetas" method="POST" action="<?= url('/etiquetas/imprimir') ?>" target="_blank">
    <?= \App\Core\Security\Csrf::field() ?>
    <input type="hidden" name="presupuesto_numero" value="<?= htmlspecialchars($presupuesto->numero, ENT_QUOTES) ?>">

    <!-- 2. TABLA DE SELECCIÓN DE ABERTURAS -->
    <div class="table-card" style="margin-bottom: 24px;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; background: var(--surface-secondary);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox" id="checkSeleccionarTodos" checked style="width: 17px; height: 17px; accent-color: var(--brand-primary); cursor: pointer;">
                <label for="checkSeleccionarTodos" style="font-size: 13px; font-weight: 700; color: #0f172a; cursor: pointer;">
                    Seleccionar todas las aberturas (<?= count($items) ?> ítems)
                </label>
            </div>
            <div style="font-size: 12.5px; color: #64748b;">
                Modifica el campo <em>Etiquetas</em> para sumar copias por abertura.
            </div>
        </div>

        <table class="data-table" style="margin: 0; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 45px; text-align: center;">✓</th>
                    <th style="width: 100px;">Tipología / Posición</th>
                    <th>Tipo / Descripción</th>
                    <th style="width: 140px;">Medidas (mm)</th>
                    <th style="width: 120px;">Línea</th>
                    <th style="width: 110px;">Color</th>
                    <th style="width: 80px; text-align: center;">Cant. Obra</th>
                    <th style="width: 140px; text-align: center;">Etiquetas a imprimir</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox"
                                   name="seleccionadas[<?= $it->indice ?>]"
                                   value="1"
                                   class="check-item-etiqueta"
                                   data-idx="<?= $it->indice ?>"
                                   checked
                                   style="width: 16px; height: 16px; accent-color: var(--brand-primary); cursor: pointer;">
                        </td>
                        <td style="font-family: var(--font-mono, monospace); font-size: 15px; font-weight: 800; color: #d97706;">
                            <?= htmlspecialchars($it->codigoPosicion, ENT_QUOTES) ?>
                        </td>
                        <td>
                            <div style="font-weight: 700; font-size: 13.5px; color: #0f172a;">
                                <?= htmlspecialchars($it->tipoResumido, ENT_QUOTES) ?>
                            </div>
                            <?php if ($it->vidrio && $it->vidrio !== '—'): ?>
                                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                    Vidrio: <?= htmlspecialchars($it->vidrio, ENT_QUOTES) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 600; color: #334155;">
                            <?= htmlspecialchars($it->getMedidasCompactas(), ENT_QUOTES) ?>
                        </td>
                        <td style="font-size: 13px; color: #475569;">
                            <?= htmlspecialchars($it->linea, ENT_QUOTES) ?>
                        </td>
                        <td style="font-size: 13px; color: #475569;">
                            <?= htmlspecialchars($it->color, ENT_QUOTES) ?>
                        </td>
                        <td style="text-align: center; font-family: var(--font-mono, monospace); font-size: 13px; font-weight: 700; color: #64748b;">
                            <?= $it->cantidadPresupuesto ?>
                        </td>
                        <td style="text-align: center;">
                            <input type="number"
                                   id="cant_<?= $it->indice ?>"
                                   name="cantidades[<?= $it->indice ?>]"
                                   value="<?= $it->cantidadEtiquetas ?>"
                                   min="1"
                                   max="99"
                                   class="field-input mono input-cant-etiquetas"
                                   style="width: 80px; text-align: center; padding: 5px 8px; font-weight: 700; margin: 0 auto; display: block;">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 3. CONFIGURACIÓN DE IMPRESIÓN Y ACCIONES INDEPENDIENTES -->
    <div class="etiquetas-config-card" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 24px; flex-wrap: wrap;">
            <div>
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b;">Formatos Disponibles:</div>
                <div style="font-weight: 700; font-size: 13px; color: #0f172a; display: flex; align-items: center; gap: 10px; margin-top: 3px;">
                    <span style="background: #e2e8f0; color: #334155; padding: 3px 8px; border-radius: 4px; font-size: 12px;">Pliego A4 (Húsares H34165)</span>
                    <span style="background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 4px; font-size: 12px;">Rollo Continuo (Térmica)</span>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" id="checkLogo" name="incluir_logo" value="1" checked style="width: 16px; height: 16px; accent-color: var(--brand-primary); cursor: pointer;">
                <label for="checkLogo" style="font-size: 13px; font-weight: 600; color: #0f172a; cursor: pointer;">
                    Incluir marca en cabecera
                </label>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
            <div style="text-align: right;">
                <div style="font-size: 12px; color: #64748b;">Total a generar:</div>
                <div style="font-size: 15px; font-weight: 800; color: #0f172a;">
                    <span id="spanTotalEtiquetas" style="color: #d97706; font-family: var(--font-mono);">0</span> etiquetas
                    <span style="font-size: 12px; font-weight: 500; color: #64748b;" id="spanHojasWrapper">(<span id="spanTotalHojas">0</span> hoja/s A4)</span>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <!-- Acción 1: Imprimir A4 -->
                <button type="submit" name="modo" value="a4" formaction="<?= url('/etiquetas/imprimir') ?>" class="btn btn-secondary" style="padding: 10px 18px; font-size: 13.5px; font-weight: 700; gap: 8px; border: 1.5px solid #0f172a; color: #0f172a; background: #ffffff;" title="Imprimir en pliegos A4 formato Húsares H34165 (38.1 × 21.2 mm)">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Imprimir A4</span>
                </button>

                <!-- Acción 2: Imprimir en Rollo -->
                <button type="submit" name="modo" value="rollo" formaction="<?= url('/etiquetas/imprimir-rollo') ?>" class="btn btn-confirm" style="padding: 10px 20px; font-size: 13.5px; font-weight: 800; gap: 8px; background: #d97706; border-color: #d97706; color: #ffffff; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.35);" title="Imprimir etiquetas individuales continuas en impresora de rollo">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10M7 11h10M7 15h6m-9 5h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Imprimir en rollo</span>
                </button>
            </div>
        </div>
    </div>
</form>
