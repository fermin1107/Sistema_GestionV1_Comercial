<?php

declare(strict_types=1);

use App\Modules\Etiquetas\Controllers\EtiquetasController;

/**
 * Rutas del Módulo Etiquetas de Fabricación
 */
return [
    'etiquetas.generar' => [
        'name'        => 'etiquetas.generar',
        'methods'     => ['GET'],
        'pattern'     => '/etiquetas/generar',
        'controller'  => EtiquetasController::class,
        'action'      => 'generar',
        'description' => 'Configuración y selección de aberturas de un presupuesto para etiquetar',
    ],
    'etiquetas.imprimir' => [
        'name'        => 'etiquetas.imprimir',
        'methods'     => ['GET', 'POST'],
        'pattern'     => '/etiquetas/imprimir',
        'controller'  => EtiquetasController::class,
        'action'      => 'imprimir',
        'description' => 'Vista pura A4 para impresión en formato Húsares H34165',
    ],
    'etiquetas.imprimir_rollo' => [
        'name'        => 'etiquetas.imprimir_rollo',
        'methods'     => ['GET', 'POST'],
        'pattern'     => '/etiquetas/imprimir-rollo',
        'controller'  => EtiquetasController::class,
        'action'      => 'imprimirRollo',
        'description' => 'Vista pura para impresión individual en impresora de etiquetas en rollo',
    ],
    'etiquetas.index' => [
        'name'        => 'etiquetas.index',
        'methods'     => ['GET'],
        'pattern'     => '/etiquetas',
        'controller'  => EtiquetasController::class,
        'action'      => 'index',
        'description' => 'Pantalla inicial del módulo Etiquetas',
    ],
];
