<?php

declare(strict_types=1);

use App\Modules\Cotizador\Controllers\CotizadorController;
use App\Modules\Cotizador\Controllers\CotizadorPreciosController;

/**
 * Rutas del Módulo Cotizador en MuranoV2.
 * URL base: /cotizador
 *
 * El orden es estricto: las rutas literales y específicas preceden a las rutas
 * parametrizadas /{id}/editar y /{id}.
 */
return [
    'cotizador.precios.nueva' => [
        'name'        => 'cotizador.precios.nueva',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/nueva',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'crear',
        'description' => 'Crear nueva tarifa o producto del Cotizador',
    ],
    'cotizador.precios.editar' => [
        'name'        => 'cotizador.precios.editar',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/{id}/editar',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'editar',
        'description' => 'Editar tarifa individual del Cotizador',
    ],
    'cotizador.precios.eliminar' => [
        'name'        => 'cotizador.precios.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/{id}/eliminar',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminar o desactivar tarifa del Cotizador',
    ],
    'cotizador.precios.toggle' => [
        'name'        => 'cotizador.precios.toggle',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/{id}/toggle-activo',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'toggleActivo',
        'description' => 'Alternar estado activo/inactivo de tarifa',
    ],
    'cotizador.precios.guardar_coeficientes' => [
        'name'        => 'cotizador.precios.guardar_coeficientes',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/guardar-coeficientes-tipologia',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'guardarCoeficientesTipologia',
        'description' => 'Guardar coeficientes Base y Altura por tipología y línea',
    ],
    'cotizador.precios.guardar' => [
        'name'        => 'cotizador.precios.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/precios/guardar',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'guardar',
        'description' => 'Guardar actualización de tarifas comerciales',
    ],
    'cotizador.precios' => [
        'name'        => 'cotizador.precios',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/precios',
        'controller'  => CotizadorPreciosController::class,
        'action'      => 'index',
        'description' => 'Configuración de tarifas, líneas y precios del Cotizador',
    ],
    'cotizador.guardar' => [
        'name'        => 'cotizador.guardar',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/guardar',
        'controller'  => CotizadorController::class,
        'action'      => 'guardar',
        'description' => 'Guardar o actualizar cotización de mostrador (borrador o final)',
    ],
    'cotizador.api.calcular' => [
        'name'        => 'cotizador.api.calcular',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/api/calcular',
        'controller'  => CotizadorController::class,
        'action'      => 'apiCalcularItem',
        'description' => 'Cálculo de ítem por motor autoritativo en backend',
    ],
    'cotizador.api.clientes' => [
        'name'        => 'cotizador.api.clientes',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/api/clientes',
        'controller'  => CotizadorController::class,
        'action'      => 'apiBuscarClientes',
        'description' => 'Búsqueda de clientes para asociar a la cotización',
    ],
    'cotizador.historial' => [
        'name'        => 'cotizador.historial',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/historial',
        'controller'  => CotizadorController::class,
        'action'      => 'historial',
        'description' => 'Listado e historial de cotizaciones de mostrador',
    ],
    'cotizador.publico.pdf' => [
        'name'        => 'cotizador.publico.pdf',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/publico/{token}/pdf',
        'controller'  => CotizadorController::class,
        'action'      => 'publicoPdf',
        'description' => 'Descarga pública directa de PDF de cotización mediante token seguro',
    ],
    'cotizador.publico' => [
        'name'        => 'cotizador.publico',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/publico/{token}',
        'controller'  => CotizadorController::class,
        'action'      => 'publico',
        'description' => 'Vista pública comercial de cotización mediante token seguro para clientes',
    ],
    'cotizador.marcar-enviada' => [
        'name'        => 'cotizador.marcar-enviada',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/{id}/marcar-enviada',
        'controller'  => CotizadorController::class,
        'action'      => 'marcarEnviada',
        'description' => 'Marcar cotización comercial como enviada al cliente',
    ],
    'cotizador.convertir-presupuesto' => [
        'name'        => 'cotizador.convertir-presupuesto',
        'methods'     => ['POST'],
        'pattern'     => '/cotizador/{id}/convertir-presupuesto',
        'controller'  => CotizadorController::class,
        'action'      => 'convertirPresupuesto',
        'description' => 'Convertir formalmente una cotización comercial a un Presupuesto del sistema',
    ],
    'cotizador.imprimir' => [
        'name'        => 'cotizador.imprimir',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/{id}/imprimir',
        'controller'  => CotizadorController::class,
        'action'      => 'imprimir',
        'description' => 'Plantilla documental comercial para impresión de cotización',
    ],
    'cotizador.pdf' => [
        'name'        => 'cotizador.pdf',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/{id}/pdf',
        'controller'  => CotizadorController::class,
        'action'      => 'pdf',
        'description' => 'Descarga directa de archivo PDF de cotización comercial',
    ],
    'cotizador.editar' => [
        'name'        => 'cotizador.editar',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/{id}/editar',
        'controller'  => CotizadorController::class,
        'action'      => 'editar',
        'description' => 'Reabrir cotización existente en el mostrador para modificar',
    ],
    'cotizador.detalle' => [
        'name'        => 'cotizador.detalle',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador/{id}',
        'controller'  => CotizadorController::class,
        'action'      => 'detalle',
        'description' => 'Detalle y desglose completo de una cotización guardada',
    ],
    'cotizador.index' => [
        'name'        => 'cotizador.index',
        'methods'     => ['GET', 'HEAD'],
        'pattern'     => '/cotizador',
        'controller'  => CotizadorController::class,
        'action'      => 'index',
        'description' => 'Pantalla principal de mostrador del Cotizador',
    ],
];
