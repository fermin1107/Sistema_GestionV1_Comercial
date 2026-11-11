<?php

declare(strict_types=1);

use App\Modules\Empleados\Controllers\EmpleadosController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Empleados (V1)
 */
return [
    'empleados.index' => [
        'name'        => 'empleados.index',
        'methods'     => ['GET'],
        'pattern'     => '/empleados',
        'controller'  => EmpleadosController::class,
        'action'      => 'index',
        'description' => 'Listado principal de empleados, métricas y adelantos',
    ],
    'empleados.store' => [
        'name'        => 'empleados.store',
        'methods'     => ['POST'],
        'pattern'     => '/empleados',
        'controller'  => EmpleadosController::class,
        'action'      => 'guardar',
        'description' => 'Alta de nuevo empleado',
    ],
    'empleados.adelanto' => [
        'name'        => 'empleados.adelanto',
        'methods'     => ['POST'],
        'pattern'     => '/empleados/{id}/adelanto',
        'controller'  => EmpleadosController::class,
        'action'      => 'registrarAdelanto',
        'description' => 'Registro de adelanto de sueldo',
    ],
    'empleados.tardanza' => [
        'name'        => 'empleados.tardanza',
        'methods'     => ['POST'],
        'pattern'     => '/empleados/{id}/tardanza',
        'controller'  => EmpleadosController::class,
        'action'      => 'registrarTardanza',
        'description' => 'Registro de llegada tarde / minutos',
    ],
    'empleados.editar' => [
        'name'        => 'empleados.editar',
        'methods'     => ['POST'],
        'pattern'     => '/empleados/{id}/editar',
        'controller'  => EmpleadosController::class,
        'action'      => 'actualizar',
        'description' => 'Edición de datos de empleado',
    ],
    'empleados.estado' => [
        'name'        => 'empleados.estado',
        'methods'     => ['POST'],
        'pattern'     => '/empleados/{id}/estado',
        'controller'  => EmpleadosController::class,
        'action'      => 'toggleEstado',
        'description' => 'Activar o desactivar empleado',
    ],
    'empleados.eliminar' => [
        'name'        => 'empleados.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/empleados/{id}/eliminar',
        'controller'  => EmpleadosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminar empleado definitivamente con sus movimientos',
    ],
    'empleados.detalle' => [
        'name'        => 'empleados.detalle',
        'methods'     => ['GET'],
        'pattern'     => '/empleados/{id}',
        'controller'  => EmpleadosController::class,
        'action'      => 'detalle',
        'description' => 'Ficha individual del empleado e historial',
    ],
];
