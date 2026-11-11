<?php

declare(strict_types=1);

namespace App\Modules\Usuarios;

/**
 * Module Usuarios
 *
 * Descriptor oficial del módulo Usuarios en MuranoV2.
 * Declara metadatos, navegación restringida a administradores, rutas y assets.
 */
class Module
{
    public const ID = 'usuarios';
    public const NAME = 'Usuarios';
    public const VERSION = '1.0.0';

    public static function getId(): string
    {
        return self::ID;
    }

    public static function getName(): string
    {
        return self::NAME;
    }

    public static function getVersion(): string
    {
        return self::VERSION;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getNavigation(): array
    {
        return [
            'id'          => self::ID,
            'label'       => 'Usuarios',
            'url'         => '/usuarios',
            'section'     => 'Sistema',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'user-group',
            'role'        => 'admin', // Requiere rol admin para visualización en navegación
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getRoutes(): array
    {
        return require __DIR__ . '/Routes/web.php';
    }

    /**
     * @return array<string, array<string>>
     */
    public static function getAssets(): array
    {
        return [
            'css' => [],
            'js'  => [],
            'img' => [],
        ];
    }
}
