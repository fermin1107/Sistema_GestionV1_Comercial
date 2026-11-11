<?php
declare(strict_types=1);

/**
 * Partial: Etiqueta física de fabricación
 *
 * Utilizado de manera unificada por los modos A4 y Rollo.
 *
 * Parámetros esperados:
 * - string $marca (ej: 'MURANO PROYECTOS')
 * - string|int $presupuesto (ej: '95291')
 * - string $tipologia (ej: 'ABC', 'A', '#07', 'OPC A')
 * - string $cliente (ej: 'UCES SUCURSAL PALERMO')
 * - string $abertura (ej: 'Corrediza')
 * - string $medidas (ej: '1220 × 1200 mm')
 * - string $extraClass (ej: 'etiqueta-rollo' o 'etiqueta-a4')
 */

$tipologia = trim((string)($tipologia ?? ''));
$cliente = trim((string)($cliente ?? ''));
$abertura = trim((string)($abertura ?? ''));
$medidas = trim((string)($medidas ?? ''));
$presupuesto = trim((string)($presupuesto ?? ''));
$marca = trim((string)($marca ?? 'MURANO PROYECTOS'));
$extraClass = trim((string)($extraClass ?? ''));

$len = mb_strlen($tipologia);
$claseTipo = match (true) {
    $len <= 1 => 'tipo-xl',
    $len <= 3 => 'tipo-lg',
    $len <= 5 => 'tipo-md',
    default   => 'tipo-sm',
};
?>
<div class="etiqueta <?= htmlspecialchars($extraClass, ENT_QUOTES) ?>">
    <div class="etiqueta-header">
        <strong class="marca"><?= htmlspecialchars(strtoupper($marca), ENT_QUOTES) ?></strong>
        <strong class="presupuesto">#<?= htmlspecialchars($presupuesto, ENT_QUOTES) ?></strong>
    </div>

    <div class="marca-line"></div>

    <div class="etiqueta-main">
        <div class="tipologia <?= $claseTipo ?>"><?= htmlspecialchars($tipologia, ENT_QUOTES) ?></div>

        <div class="separador"></div>

        <div class="cliente">
            <?= htmlspecialchars($cliente, ENT_QUOTES) ?>
        </div>
    </div>

    <div class="etiqueta-footer">
        <strong class="abertura"><?= htmlspecialchars($abertura, ENT_QUOTES) ?></strong>
        <span class="punto">·</span>
        <span class="medidas"><?= htmlspecialchars($medidas, ENT_QUOTES) ?></span>
    </div>
</div>
