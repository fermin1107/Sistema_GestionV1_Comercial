<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imprimir Etiquetas en Rollo #<?= htmlspecialchars((string)$presupuesto->numero, ENT_QUOTES) ?> &bull; MuranoV2</title>
    <style>
        <?= file_get_contents(dirname(__DIR__) . '/Assets/css/print-rollo.css') ?>
    </style>
</head>
<body>

    <!-- BARRA SUPERIOR DE ACCIONES (NO SE IMPRIME) -->
    <div class="no-print-toolbar">
        <div style="display: flex; align-items: center; gap: 14px;">
            <a href="<?= url('/etiquetas/generar?presupuesto=' . urlencode((string)$presupuesto->numero)) ?>">
                ← Modificar Selección
            </a>
            <span style="color: #64748b;">|</span>
            <span style="font-size: 13px; font-weight: 600;">
                Presupuesto #<?= htmlspecialchars((string)$presupuesto->numero, ENT_QUOTES) ?> &bull;
                <?= $totalEtiquetas ?> <?= $totalEtiquetas === 1 ? 'etiqueta en rollo (40×20 mm)' : 'etiquetas en rollo (40×20 mm)' ?>
            </span>
        </div>

        <button type="button" onclick="window.print()" class="btn-imprimir-flotante">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Imprimir Ahora (Ctrl + P)
        </button>
    </div>

    <!-- CONTENEDOR DE ETIQUETAS EN ROLLO -->
    <div class="rollo-wrapper">
        <?php
            $empresaMarca = function_exists('company') ? (company('nombre_comercial') ?? company('razon_social') ?? 'MURANO PROYECTOS') : 'MURANO PROYECTOS';
        ?>
        <?php foreach ($etiquetas as $entry): ?>
            <?php
                /** @var \App\Modules\Etiquetas\Domain\ItemEtiqueta $it */
                $it = $entry['item'];
                $tipologia = $it->codigoPosicion;
                $cliente = trim((string)$it->cliente);
                $abertura = $it->tipoResumido;
                $medidas = $it->getMedidasCompactas();
                $presupuesto = (string)$it->numeroPresupuesto;
                $marca = $empresaMarca;
                $extraClass = 'etiqueta-rollo';
                include __DIR__ . '/partials/etiqueta.php';
            ?>
        <?php endforeach; ?>
    </div>

</body>
</html>
