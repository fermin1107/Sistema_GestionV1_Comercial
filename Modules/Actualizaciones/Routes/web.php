<?php

declare(strict_types=1);

use App\Modules\Actualizaciones\Controllers\ActualizacionesController;

/**
 * Rutas del Módulo Actualizaciones en Sistema_GestionV1.
 */
return [
    'actualizaciones.index' => [
        'name'        => 'actualizaciones.index',
        'methods'     => ['GET'],
        'pattern'     => '/actualizaciones',
        'controller'  => ActualizacionesController::class,
        'action'      => 'index',
        'description' => 'Panel de control de esquema, versiones y respaldos',
    ],
    'actualizaciones.ejecutar' => [
        'name'        => 'actualizaciones.ejecutar',
        'methods'     => ['POST'],
        'pattern'     => '/actualizaciones/ejecutar',
        'controller'  => ActualizacionesController::class,
        'action'      => 'ejecutar',
        'description' => 'Crear respaldo preventivo y aplicar migraciones pendientes',
    ],
    'actualizaciones.backup' => [
        'name'        => 'actualizaciones.backup',
        'methods'     => ['POST'],
        'pattern'     => '/actualizaciones/backup',
        'controller'  => ActualizacionesController::class,
        'action'      => 'backup',
        'description' => 'Crear respaldo SQL manual bajo demanda',
    ],
    'actualizaciones.restaurar' => [
        'name'        => 'actualizaciones.restaurar',
        'methods'     => ['POST'],
        'pattern'     => '/actualizaciones/restaurar',
        'controller'  => ActualizacionesController::class,
        'action'      => 'restaurar',
        'description' => 'Restaurar base de datos a partir de un respaldo SQL con backup preventivo obligatorio',
    ],
    'actualizaciones.descargar' => [
        'name'        => 'actualizaciones.descargar',
        'methods'     => ['GET'],
        'pattern'     => '/actualizaciones/backups/descargar',
        'controller'  => ActualizacionesController::class,
        'action'      => 'descargar',
        'description' => 'Descarga segura de archivos de respaldo SQL',
    ],
];
