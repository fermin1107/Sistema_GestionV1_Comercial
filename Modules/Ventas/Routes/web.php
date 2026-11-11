<?php

declare(strict_types=1);

use App\Modules\Ventas\Controllers\VentasController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Ventas
 */
return [
    'ventas.api.productos' => [
        'name'        => 'ventas.api.productos',
        'methods'     => ['GET'],
        'pattern'     => '/ventas/api/productos',
        'controller'  => VentasController::class,
        'action'      => 'buscarProductosApi',
        'description' => 'Búsqueda instantánea de productos con stock en tiempo real para TPV',
    ],
    'ventas.api.clientes' => [
        'name'        => 'ventas.api.clientes',
        'methods'     => ['GET'],
        'pattern'     => '/ventas/api/clientes',
        'controller'  => VentasController::class,
        'action'      => 'buscarClientesApi',
        'description' => 'Búsqueda de clientes para selector en TPV',
    ],
    'ventas.confirmar' => [
        'name'        => 'ventas.confirmar',
        'methods'     => ['POST'],
        'pattern'     => '/ventas/confirmar',
        'controller'  => VentasController::class,
        'action'      => 'confirmar',
        'description' => 'Confirmar venta y generar egreso auditado en Stock',
    ],
    'ventas.post' => [
        'name'        => 'ventas.post',
        'methods'     => ['POST'],
        'pattern'     => '/ventas',
        'controller'  => VentasController::class,
        'action'      => 'confirmar',
        'description' => 'Confirmar venta vía POST /ventas',
    ],
    'ventas.anular' => [
        'name'        => 'ventas.anular',
        'methods'     => ['POST'],
        'pattern'     => '/ventas/anular',
        'controller'  => VentasController::class,
        'action'      => 'anular',
        'description' => 'Anular venta confirmada y reintegrar existencias al Kardex',
    ],
    'ventas.historial' => [
        'name'        => 'ventas.historial',
        'methods'     => ['GET'],
        'pattern'     => '/ventas/historial',
        'controller'  => VentasController::class,
        'action'      => 'historial',
        'description' => 'Historial de ventas y tickets emitidos',
    ],
    'ventas.detalle' => [
        'name'        => 'ventas.detalle',
        'methods'     => ['GET'],
        'pattern'     => '/ventas/{id}',
        'controller'  => VentasController::class,
        'action'      => 'detalle',
        'description' => 'Detalle del ticket de venta',
    ],
    'ventas.index' => [
        'name'        => 'ventas.index',
        'methods'     => ['GET'],
        'pattern'     => '/ventas',
        'controller'  => VentasController::class,
        'action'      => 'index',
        'description' => 'Punto de venta y mostrador rápido (TPV)',
    ],
];
