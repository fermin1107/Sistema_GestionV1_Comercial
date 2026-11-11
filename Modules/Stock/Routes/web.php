<?php

declare(strict_types=1);

use App\Modules\Stock\Controllers\StockController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Pañol / Stock
 */
return [
    'stock.api.articulos' => [
        'name'        => 'stock.api.articulos',
        'methods'     => ['GET'],
        'pattern'     => '/stock/api/articulos',
        'controller'  => StockController::class,
        'action'      => 'buscarArticulosApi',
        'description' => 'Búsqueda de artículos para modales de stock',
    ],
    'stock.configurar' => [
        'name'        => 'stock.configurar',
        'methods'     => ['POST'],
        'pattern'     => '/stock/configurar',
        'controller'  => StockController::class,
        'action'      => 'configurar',
        'description' => 'Configurar o actualizar existencias iniciales y stock mínimo',
    ],
    'stock.entregar' => [
        'name'        => 'stock.entregar',
        'methods'     => ['POST'],
        'pattern'     => '/stock/entregar',
        'controller'  => StockController::class,
        'action'      => 'entregar',
        'description' => 'Entrega de material a empleado para obra o trabajo',
    ],
    'stock.devolver' => [
        'name'        => 'stock.devolver',
        'methods'     => ['POST'],
        'pattern'     => '/stock/devolver',
        'controller'  => StockController::class,
        'action'      => 'devolver',
        'description' => 'Devolución interna de material sobrante de obra',
    ],
    'stock.consumo.obra' => [
        'name'        => 'stock.consumo.obra',
        'methods'     => ['GET'],
        'pattern'     => '/stock/consumo-obra',
        'controller'  => StockController::class,
        'action'      => 'consumoObra',
        'description' => 'Consulta de trazabilidad y balance de consumo por obra',
    ],
    'stock.movimiento' => [
        'name'        => 'stock.movimiento',
        'methods'     => ['POST'],
        'pattern'     => '/stock/movimiento',
        'controller'  => StockController::class,
        'action'      => 'movimiento',
        'description' => 'Registrar ingreso, egreso o ajuste de stock',
    ],
    'stock.kardex' => [
        'name'        => 'stock.kardex',
        'methods'     => ['GET'],
        'pattern'     => '/stock/item/{id}',
        'controller'  => StockController::class,
        'action'      => 'kardex',
        'description' => 'Ficha del ítem y Kardex cronológico',
    ],
    'stock.index' => [
        'name'        => 'stock.index',
        'methods'     => ['GET'],
        'pattern'     => '/stock',
        'controller'  => StockController::class,
        'action'      => 'index',
        'description' => 'Tablero general de existencias del Pañol',
    ],
];
