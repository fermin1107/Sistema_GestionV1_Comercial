<?php

declare(strict_types=1);

use App\Modules\Articulos\Controllers\ArticulosController;

/**
 * MuranoV2 - Rutas del Módulo Maestro de Artículos
 *
 * Mapeo modular en el Router general del sistema.
 * URL pública: /articulos
 */
return [
    'articulos.buscar.api' => [
        'name'        => 'articulos.buscar.api',
        'methods'     => ['GET'],
        'pattern'     => '/articulos/buscar',
        'controller'  => ArticulosController::class,
        'action'      => 'buscarApi',
        'description' => 'Búsqueda rápida en JSON para Cotizador, Presupuestos y Ventas',
    ],
    'articulos.detalle.api' => [
        'name'        => 'articulos.detalle.api',
        'methods'     => ['GET'],
        'pattern'     => '/articulos/api/{id}',
        'controller'  => ArticulosController::class,
        'action'      => 'detalleApi',
        'description' => 'Consulta JSON del artículo por ID',
    ],
    'articulos.guardar' => [
        'name'        => 'articulos.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/guardar',
        'controller'  => ArticulosController::class,
        'action'      => 'guardar',
        'description' => 'Alta y edición conjunta de artículo y precios comerciales',
    ],
    'articulos.crear.post' => [
        'name'        => 'articulos.crear.post',
        'methods'     => ['POST'],
        'pattern'     => '/articulos',
        'controller'  => ArticulosController::class,
        'action'      => 'guardar',
        'description' => 'Alta de artículo vía POST /articulos',
    ],
    'articulos.estado' => [
        'name'        => 'articulos.estado',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/{id}/estado',
        'controller'  => ArticulosController::class,
        'action'      => 'toggleEstado',
        'description' => 'Baja lógica / activación de artículo',
    ],
    'articulos.eliminar' => [
        'name'        => 'articulos.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/{id}/eliminar',
        'controller'  => ArticulosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminación permanente de artículo (Solo Admin)',
    ],
    'articulos.eliminar.directo' => [
        'name'        => 'articulos.eliminar.directo',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/eliminar',
        'controller'  => ArticulosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminación directa de artículo con id en payload (Solo Admin)',
    ],
    'articulos.categorias.index' => [
        'name'        => 'articulos.categorias.index',
        'methods'     => ['GET'],
        'pattern'     => '/articulos/categorias',
        'controller'  => \App\Modules\Articulos\Controllers\CategoriasController::class,
        'action'      => 'index',
        'description' => 'Administración de Categorías de Artículos',
    ],
    'articulos.categorias.guardar' => [
        'name'        => 'articulos.categorias.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/categorias/guardar',
        'controller'  => \App\Modules\Articulos\Controllers\CategoriasController::class,
        'action'      => 'guardar',
        'description' => 'Crear o actualizar categoría',
    ],
    'articulos.categorias.estado' => [
        'name'        => 'articulos.categorias.estado',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/categorias/{id}/estado',
        'controller'  => \App\Modules\Articulos\Controllers\CategoriasController::class,
        'action'      => 'toggleEstado',
        'description' => 'Alternar estado activo de categoría',
    ],
    'articulos.categorias.eliminar' => [
        'name'        => 'articulos.categorias.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/categorias/{id}/eliminar',
        'controller'  => \App\Modules\Articulos\Controllers\CategoriasController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminar categoría',
    ],
    'articulos.categorias.eliminar.directo' => [
        'name'        => 'articulos.categorias.eliminar.directo',
        'methods'     => ['POST'],
        'pattern'     => '/articulos/categorias/eliminar',
        'controller'  => \App\Modules\Articulos\Controllers\CategoriasController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminar categoría payload directo',
    ],
    'articulos.detalle' => [
        'name'        => 'articulos.detalle',
        'methods'     => ['GET'],
        'pattern'     => '/articulos/{id}',
        'controller'  => ArticulosController::class,
        'action'      => 'detalle',
        'description' => 'Ficha técnica y comercial del artículo',
    ],
    'articulos.index' => [
        'name'        => 'articulos.index',
        'methods'     => ['GET'],
        'pattern'     => '/articulos',
        'controller'  => ArticulosController::class,
        'action'      => 'index',
        'description' => 'Panel maestro de Artículos',
    ],
];
