<?php

declare(strict_types=1);

use App\Modules\Usuarios\Controllers\UsuariosController;

/**
 * MuranoV2 - Definición de Rutas del Módulo Usuarios
 *
 * Mapea las URLs limpias del módulo al Front Controller general.
 * El orden es estricto: las rutas literales (/nuevo) y compuestas (/{id}/editar, /{id}/estado, /{id}/eliminar)
 * preceden al listado general (/usuarios).
 */
return [
    'usuarios.nuevo.show' => [
        'name'        => 'usuarios.nuevo.show',
        'methods'     => ['GET'],
        'pattern'     => '/usuarios/nuevo',
        'controller'  => UsuariosController::class,
        'action'      => 'nuevo',
        'description' => 'Formulario de alta de nuevo usuario',
    ],
    'usuarios.nuevo.store' => [
        'name'        => 'usuarios.nuevo.store',
        'methods'     => ['POST'],
        'pattern'     => '/usuarios/nuevo',
        'controller'  => UsuariosController::class,
        'action'      => 'guardarNuevo',
        'description' => 'Procesamiento y guardado de nuevo usuario',
    ],
    'usuarios.editar.show' => [
        'name'        => 'usuarios.editar.show',
        'methods'     => ['GET'],
        'pattern'     => '/usuarios/{id}/editar',
        'controller'  => UsuariosController::class,
        'action'      => 'editar',
        'description' => 'Formulario de edición de usuario',
    ],
    'usuarios.editar.update' => [
        'name'        => 'usuarios.editar.update',
        'methods'     => ['POST'],
        'pattern'     => '/usuarios/{id}/editar',
        'controller'  => UsuariosController::class,
        'action'      => 'guardarEdicion',
        'description' => 'Actualización de perfil y contraseña de usuario',
    ],
    'usuarios.estado' => [
        'name'        => 'usuarios.estado',
        'methods'     => ['POST'],
        'pattern'     => '/usuarios/{id}/estado',
        'controller'  => UsuariosController::class,
        'action'      => 'cambiarEstado',
        'description' => 'Cambio de estado activo/inactivo de la cuenta',
    ],
    'usuarios.eliminar' => [
        'name'        => 'usuarios.eliminar',
        'methods'     => ['POST'],
        'pattern'     => '/usuarios/{id}/eliminar',
        'controller'  => UsuariosController::class,
        'action'      => 'eliminar',
        'description' => 'Eliminación física de la cuenta de usuario',
    ],
    'usuarios.index' => [
        'name'        => 'usuarios.index',
        'methods'     => ['GET'],
        'pattern'     => '/usuarios',
        'controller'  => UsuariosController::class,
        'action'      => 'index',
        'description' => 'Listado y administración de usuarios',
    ],
];
