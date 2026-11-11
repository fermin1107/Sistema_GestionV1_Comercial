<?php

declare(strict_types=1);

use App\Modules\Presupuestos\Controllers\DiagnosticoController;
use App\Modules\Presupuestos\Controllers\ImportController;
use App\Modules\Presupuestos\Controllers\PresupuestoController;
use App\Modules\Presupuestos\Controllers\PresupuestosController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Presupuestos
 *
 * Mapea las URLs limpias del módulo al Front Controller general.
 * El orden es estricto: las rutas literales (/importar, /diagnostico) y compuestas (/{id}/preview)
 * preceden a la ruta parametrizada general (/{id}).
 */
return [
    'presupuestos.import' => [
        'name' => 'presupuestos.import',
        'methods' => ['GET', 'POST'],
        'pattern' => '/presupuestos/importar',
        'controller' => ImportController::class,
        'action' => 'handle',
        'description' => 'Carga y procesamiento de planillas Excel WinProject',
    ],
    'presupuestos.diagnostico' => [
        'name' => 'presupuestos.diagnostico',
        'methods' => ['GET'],
        'pattern' => '/presupuestos/diagnostico',
        'controller' => DiagnosticoController::class,
        'action' => 'handle',
        'description' => 'Diagnóstico técnico interno de lectura y parsing WinProject',
    ],
    'presupuestos.preview' => [
        'name' => 'presupuestos.preview',
        'methods' => ['GET'],
        'pattern' => '/presupuestos/{id}/preview',
        'controller' => PresupuestoController::class,
        'action' => 'preview',
        'description' => 'Vista previa de impresión y generación de presupuesto',
    ],
    'presupuestos.nuevo' => [
        'name' => 'presupuestos.nuevo',
        'methods' => ['GET'],
        'pattern' => '/presupuestos/nuevo',
        'controller' => PresupuestosController::class,
        'action' => 'nuevo',
        'description' => 'Formulario de alta manual de nuevo presupuesto',
    ],
    'presupuestos.crear' => [
        'name' => 'presupuestos.crear',
        'methods' => ['POST'],
        'pattern' => '/presupuestos/nuevo',
        'controller' => PresupuestosController::class,
        'action' => 'crearManual',
        'description' => 'Procesamiento y guardado de nuevo presupuesto manual',
    ],
    'presupuestos.api.clientes' => [
        'name' => 'presupuestos.api.clientes',
        'methods' => ['GET'],
        'pattern' => '/presupuestos/api/clientes',
        'controller' => PresupuestosController::class,
        'action' => 'apiBuscarClientes',
        'description' => 'Búsqueda modular desacoplada de clientes',
    ],
    'presupuestos.api.clientes.rapido' => [
        'name' => 'presupuestos.api.clientes.rapido',
        'methods' => ['POST'],
        'pattern' => '/presupuestos/api/clientes/rapido',
        'controller' => PresupuestosController::class,
        'action' => 'apiCrearClienteRapido',
        'description' => 'Alta rápida de cliente desde presupuesto manual',
    ],
    'presupuestos.eliminar' => [
        'name' => 'presupuestos.eliminar',
        'methods' => ['POST'],
        'pattern' => '/presupuestos/{id}/eliminar',
        'controller' => PresupuestoController::class,
        'action' => 'eliminar',
        'description' => 'Eliminación de presupuesto borrador (solo admin)',
    ],
    'presupuestos.anular' => [
        'name' => 'presupuestos.anular',
        'methods' => ['POST'],
        'pattern' => '/presupuestos/{id}/anular',
        'controller' => PresupuestoController::class,
        'action' => 'anular',
        'description' => 'Anulación de presupuesto confirmado sin destruir datos',
    ],
    'presupuestos.reabrir' => [
        'name' => 'presupuestos.reabrir',
        'methods' => ['POST'],
        'pattern' => '/presupuestos/{id}/reabrir',
        'controller' => PresupuestoController::class,
        'action' => 'reabrir',
        'description' => 'Reapertura de presupuesto confirmado a estado borrador',
    ],
    'presupuestos.show' => [
        'name' => 'presupuestos.show',
        'methods' => ['GET', 'POST'],
        'pattern' => '/presupuestos/{id}',
        'controller' => PresupuestoController::class,
        'action' => 'handle',
        'description' => 'Editor de presupuesto, confirmación, guardado y cobranzas',
    ],
    'presupuestos.index' => [
        'name' => 'presupuestos.index',
        'methods' => ['GET', 'POST'],
        'pattern' => '/presupuestos',
        'controller' => PresupuestosController::class,
        'action' => 'index',
        'description' => 'Listado principal de presupuestos con filtros y búsqueda',
    ],
];
