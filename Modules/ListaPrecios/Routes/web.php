<?php

declare(strict_types=1);

use App\Modules\ListaPrecios\Controllers\ListaPreciosController;

/**
 * MuranoV2 - Rutas del Módulo Lista de Precios
 *
 * Mapeo modular en el Router general del sistema.
 * URL pública: /precios
 */
return [
    'precios.buscar.api' => [
        'name'        => 'precios.buscar.api',
        'methods'     => ['GET'],
        'pattern'     => '/precios/buscar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'buscarApi',
        'description' => 'Búsqueda rápida en JSON para Cotizador, Presupuestos y Ventas',
    ],
    'precios.exportar' => [
        'name'        => 'precios.exportar',
        'methods'     => ['GET'],
        'pattern'     => '/precios/exportar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'exportarCsv',
        'description' => 'Exportación de lista filtrada a CSV',
    ],
    'precios.importar.preview' => [
        'name'        => 'precios.importar.preview',
        'methods'     => ['POST'],
        'pattern'     => '/precios/importar/preview',
        'controller'  => ListaPreciosController::class,
        'action'      => 'previewImportar',
        'description' => 'Análisis previo y resumen estadístico de la lista a importar',
    ],
    'precios.importar.confirmar' => [
        'name'        => 'precios.importar.confirmar',
        'methods'     => ['POST'],
        'pattern'     => '/precios/importar/confirmar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'confirmarImportar',
        'description' => 'Aplicación definitiva de la lista de precios',
    ],
    'precios.importar.vista' => [
        'name'        => 'precios.importar.vista',
        'methods'     => ['GET'],
        'pattern'     => '/precios/importar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'vistaImportar',
        'description' => 'Pantalla de importación de listas',
    ],
    'precios.guardar' => [
        'name'        => 'precios.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/precios/guardar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'guardar',
        'description' => 'Alta y edición de conceptos',
    ],
    'precios.estado' => [
        'name'        => 'precios.estado',
        'methods'     => ['POST'],
        'pattern'     => '/precios/{id}/estado',
        'controller'  => ListaPreciosController::class,
        'action'      => 'toggleEstado',
        'description' => 'Baja lógica / activación de concepto',
    ],
    'precios.eliminar' => [
        'name'        => 'precios.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/precios/{id}/eliminar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminación permanente de ítem de lista de precios (Solo Admin)',
    ],
    'precios.eliminar.directo' => [
        'name'        => 'precios.eliminar.directo',
        'methods'     => ['POST'],
        'pattern'     => '/precios/eliminar',
        'controller'  => ListaPreciosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminación directa de ítem con id en payload (Solo Admin)',
    ],
    'precios.detalle' => [
        'name'        => 'precios.detalle',
        'methods'     => ['GET'],
        'pattern'     => '/precios/{id}',
        'controller'  => ListaPreciosController::class,
        'action'      => 'detalle',
        'description' => 'Detalle y ficha de concepto con histórico de precios',
    ],
    'precios.index' => [
        'name'        => 'precios.index',
        'methods'     => ['GET'],
        'pattern'     => '/precios',
        'controller'  => ListaPreciosController::class,
        'action'      => 'index',
        'description' => 'Panel general de Lista de Precios',
    ],
];
