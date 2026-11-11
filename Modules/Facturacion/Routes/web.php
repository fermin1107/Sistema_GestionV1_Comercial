<?php

declare(strict_types=1);

use App\Modules\Facturacion\Controllers\FacturacionController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Facturación
 *
 * Mapea las URLs limpias del módulo al Front Controller general.
 * El orden es estricto: las rutas compuestas (/{presupuesto_id}/adjuntar, archivo, reemplazar, quitar)
 * preceden a la ruta parametrizada general (/{presupuesto_id}).
 */
return [
    'facturacion.archivo' => [
        'name' => 'facturacion.archivo',
        'methods' => ['GET'],
        'pattern' => '/facturacion/{presupuesto_id}/archivo',
        'controller' => FacturacionController::class,
        'action' => 'servirArchivo',
        'description' => 'Servicio seguro y controlado de comprobantes PDF de facturas',
    ],
    'facturacion.adjuntar' => [
        'name' => 'facturacion.adjuntar',
        'methods' => ['POST'],
        'pattern' => '/facturacion/{presupuesto_id}/adjuntar',
        'controller' => FacturacionController::class,
        'action' => 'adjuntar',
        'description' => 'Carga y asociación de factura PDF a presupuesto confirmado',
    ],
    'facturacion.reemplazar' => [
        'name' => 'facturacion.reemplazar',
        'methods' => ['POST'],
        'pattern' => '/facturacion/{presupuesto_id}/reemplazar',
        'controller' => FacturacionController::class,
        'action' => 'reemplazar',
        'description' => 'Reemplazo de documento PDF de factura existente',
    ],
    'facturacion.quitar' => [
        'name' => 'facturacion.quitar',
        'methods' => ['POST'],
        'pattern' => '/facturacion/{presupuesto_id}/quitar',
        'controller' => FacturacionController::class,
        'action' => 'quitar',
        'description' => 'Eliminación de factura adjunta y retorno a PENDIENTE',
    ],
    'facturacion.detalle' => [
        'name' => 'facturacion.detalle',
        'methods' => ['GET'],
        'pattern' => '/facturacion/{presupuesto_id}',
        'controller' => FacturacionController::class,
        'action' => 'detalle',
        'description' => 'Ficha de facturación de presupuesto confirmado',
    ],
    'facturacion.index' => [
        'name' => 'facturacion.index',
        'methods' => ['GET'],
        'pattern' => '/facturacion',
        'controller' => FacturacionController::class,
        'action' => 'index',
        'description' => 'Listado y seguimiento de presupuestos pendientes y facturados',
    ],
];
