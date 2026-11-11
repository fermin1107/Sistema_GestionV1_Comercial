<?php

declare(strict_types=1);

use App\Modules\Estadisticas\Controllers\EstadisticasController;

/**
 * MuranoV2 - Rutas del Módulo Estadísticas
 */
return [
    'estadisticas.index' => [
        'name'       => 'estadisticas.index',
        'methods'    => ['GET'],
        'pattern'    => '/estadisticas',
        'controller' => EstadisticasController::class,
        'action'     => 'index',
    ],
    'estadisticas.api.resumen' => [
        'name'       => 'estadisticas.api.resumen',
        'methods'    => ['GET'],
        'pattern'    => '/estadisticas/api/resumen',
        'controller' => EstadisticasController::class,
        'action'     => 'apiResumen',
    ],
];
