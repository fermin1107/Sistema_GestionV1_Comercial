<?php

declare(strict_types=1);

use App\Modules\Caja\Controllers\CajaController;

return [
    'caja.index' => [
        'name'        => 'caja.index',
        'methods'     => ['GET'],
        'pattern'     => '/caja',
        'controller'  => CajaController::class,
        'action'      => 'index',
        'description' => 'Control Diario de la sesión de caja activa',
    ],
    'caja.abrir' => [
        'name'        => 'caja.abrir',
        'methods'     => ['POST'],
        'pattern'     => '/caja/abrir',
        'controller'  => CajaController::class,
        'action'      => 'abrir',
        'description' => 'Apertura de sesión diaria declarando saldo inicial',
    ],
    'caja.movimiento.crear' => [
        'name'        => 'caja.movimiento.crear',
        'methods'     => ['POST'],
        'pattern'     => '/caja/movimientos',
        'controller'  => CajaController::class,
        'action'      => 'crearMovimientoManual',
        'description' => 'Registrar ingreso o egreso manual',
    ],
    'caja.movimiento.reversar' => [
        'name'        => 'caja.movimiento.reversar',
        'methods'     => ['POST'],
        'pattern'     => '/caja/movimientos/{id}/reversar',
        'controller'  => CajaController::class,
        'action'      => 'reversarMovimiento',
        'description' => 'Generar contra-asiento de reverso para un movimiento',
    ],
    'caja.cerrar' => [
        'name'        => 'caja.cerrar',
        'methods'     => ['POST'],
        'pattern'     => '/caja/cerrar',
        'controller'  => CajaController::class,
        'action'      => 'cerrar',
        'description' => 'Ejecutar arqueo y cerrar sesión diaria',
    ],
    'caja.movimientos' => [
        'name'        => 'caja.movimientos',
        'methods'     => ['GET'],
        'pattern'     => '/caja/movimientos',
        'controller'  => CajaController::class,
        'action'      => 'movimientos',
        'description' => 'Historial de movimientos con filtros avanzados',
    ],
    'caja.cierres' => [
        'name'        => 'caja.cierres',
        'methods'     => ['GET'],
        'pattern'     => '/caja/cierres',
        'controller'  => CajaController::class,
        'action'      => 'cierres',
        'description' => 'Historial de sesiones cerradas y arqueos',
    ],
    'caja.cierres.detalle' => [
        'name'        => 'caja.cierres.detalle',
        'methods'     => ['GET'],
        'pattern'     => '/caja/cierres/{id}',
        'controller'  => CajaController::class,
        'action'      => 'detalleCierre',
        'description' => 'Detalle inmutable y auditoría de un cierre de sesión',
    ],
    'caja.api.estado' => [
        'name'        => 'caja.api.estado',
        'methods'     => ['GET'],
        'pattern'     => '/caja/api/estado',
        'controller'  => CajaController::class,
        'action'      => 'apiEstadoCaja',
        'description' => 'Endpoint JSON para comprobar estado de sesión de caja',
    ],
];
