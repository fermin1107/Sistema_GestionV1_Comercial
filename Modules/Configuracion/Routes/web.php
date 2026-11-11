<?php

declare(strict_types=1);

use App\Modules\Configuracion\Controllers\ConfiguracionController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Configuración
 */
return [
    'configuracion.index' => [
        'name'        => 'configuracion.index',
        'methods'     => ['GET'],
        'pattern'     => '/configuracion',
        'controller'  => ConfiguracionController::class,
        'action'      => 'index',
        'description' => 'Configuración de la empresa y condiciones comerciales',
    ],
    'configuracion.guardar' => [
        'name'        => 'configuracion.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/configuracion',
        'controller'  => ConfiguracionController::class,
        'action'      => 'guardar',
        'description' => 'Guardar configuración de la empresa',
    ],
    'configuracion.actualizaciones' => [
        'name'        => 'configuracion.actualizaciones',
        'methods'     => ['GET'],
        'pattern'     => '/configuracion/actualizaciones',
        'controller'  => \App\Modules\Actualizaciones\Controllers\ActualizacionesController::class,
        'action'      => 'index',
        'description' => 'Redirección/Acceso a Actualizaciones del Sistema',
    ],
    'configuracion.actualizaciones.ejecutar' => [
        'name'        => 'configuracion.actualizaciones.ejecutar',
        'methods'     => ['POST'],
        'pattern'     => '/configuracion/actualizaciones/ejecutar',
        'controller'  => \App\Modules\Actualizaciones\Controllers\ActualizacionesController::class,
        'action'      => 'ejecutar',
        'description' => 'Crear respaldo y aplicar migraciones pendientes',
    ],
    'configuracion.actualizaciones.backup' => [
        'name'        => 'configuracion.actualizaciones.backup',
        'methods'     => ['POST'],
        'pattern'     => '/configuracion/actualizaciones/backup',
        'controller'  => \App\Modules\Actualizaciones\Controllers\ActualizacionesController::class,
        'action'      => 'backup',
        'description' => 'Crear respaldo manual de la base de datos',
    ],
];
