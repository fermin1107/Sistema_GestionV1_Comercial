<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imprimir Etiquetas A4 #<?= htmlspecialchars((string)$presupuesto->numero, ENT_QUOTES) ?> &bull; Húsares H34165</title>
    <style>
        <?= file_get_contents(dirname(__DIR__) . '/Assets/css/print-h34165.css') ?>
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
                <?= $totalEtiquetas ?> etiquetas en <?= $totalHojas ?> hoja(s) A4
            </span>
        </div>

        <button type="button" onclick="window.print()" class="btn-imprimir-flotante">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Imprimir Ahora (Ctrl + P)
        </button>
    </div>

    <!-- CONTENEDOR DE PÁGINAS A4 -->
    <div class="sheet-wrapper">
        <?php 
            $empresaMarca = function_exists('company') ? (company('nombre_comercial') ?? company('razon_social') ?? 'MURANO PROYECTOS') : 'MURANO PROYECTOS';
        ?>
        <?php foreach ($paginas as $nroPagina => $celdas): ?>
            <div class="sheet-a4">
                <?php foreach ($celdas as $it): ?>
                    <?php if ($it === null): ?>
                        <div class="etiqueta etiqueta-a4 vacia"></div>
                    <?php else: ?>
                        <?php
                            $tipologia = $it->codigoPosicion;
                            $cliente = trim((string)$it->cliente);
                            $abertura = $it->tipoResumido;
                            $medidas = $it->getMedidasCompactas();
                            $presupuesto = (string)$it->numeroPresupuesto;
                            $marca = $empresaMarca;
                            $extraClass = 'etiqueta-a4';
                            include __DIR__ . '/partials/etiqueta.php';
                        ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
