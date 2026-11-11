<?php

declare(strict_types=1);

use App\Modules\Clientes\Controllers\ClientesController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Clientes
 *
 * Mapea las URLs limpias del módulo al Front Controller general.
 * El orden es estricto: las rutas literales (/nuevo) y compuestas (/{id}/editar, /{id}/estado)
 * preceden a la ruta parametrizada general (/{id}).
 */
return [
    'clientes.nuevo.show' => [
        'name' => 'clientes.nuevo.show',
        'methods' => ['GET'],
        'pattern' => '/clientes/nuevo',
        'controller' => ClientesController::class,
        'action' => 'nuevo',
        'description' => 'Formulario de alta de nuevo cliente',
    ],
    'clientes.nuevo.store' => [
        'name' => 'clientes.nuevo.store',
        'methods' => ['POST'],
        'pattern' => '/clientes/nuevo',
        'controller' => ClientesController::class,
        'action' => 'guardarNuevo',
        'description' => 'Procesamiento y guardado de nuevo cliente',
    ],
    'clientes.post' => [
        'name' => 'clientes.post',
        'methods' => ['POST'],
        'pattern' => '/clientes',
        'controller' => ClientesController::class,
        'action' => 'guardarNuevo',
        'description' => 'Alta de cliente vía POST /clientes',
    ],
    'clientes.editar.show' => [
        'name' => 'clientes.editar.show',
        'methods' => ['GET'],
        'pattern' => '/clientes/{id}/editar',
        'controller' => ClientesController::class,
        'action' => 'editar',
        'description' => 'Formulario de edición de cliente existente',
    ],
    'clientes.editar.update' => [
        'name' => 'clientes.editar.update',
        'methods' => ['POST'],
        'pattern' => '/clientes/{id}/editar',
        'controller' => ClientesController::class,
        'action' => 'guardarEdicion',
        'description' => 'Procesamiento de actualización de cliente',
    ],
    'clientes.estado' => [
        'name' => 'clientes.estado',
        'methods' => ['POST'],
        'pattern' => '/clientes/{id}/estado',
        'controller' => ClientesController::class,
        'action' => 'cambiarEstado',
        'description' => 'Cambio de estado activo/inactivo del cliente',
    ],
    'clientes.eliminar' => [
        'name' => 'clientes.eliminar',
        'methods' => ['POST'],
        'pattern' => '/clientes/{id}/eliminar',
        'controller' => ClientesController::class,
        'action' => 'eliminar',
        'description' => 'Eliminación física del cliente sin historial',
    ],
    'clientes.detalle' => [
        'name' => 'clientes.detalle',
        'methods' => ['GET'],
        'pattern' => '/clientes/{id}',
        'controller' => ClientesController::class,
        'action' => 'detalle',
        'description' => 'Ficha detallada del cliente',
    ],
    'clientes.index' => [
        'name' => 'clientes.index',
        'methods' => ['GET'],
        'pattern' => '/clientes',
        'controller' => ClientesController::class,
        'action' => 'index',
        'description' => 'Listado y búsqueda de clientes',
    ],
];
