<?php

declare(strict_types=1);

namespace App\Modules\Actualizaciones;

/**
 * Module Actualizaciones
 *
 * Descriptor oficial del módulo Actualizaciones y Control de Esquema en Sistema_GestionV1.
 * Declara metadatos, navegación restringida a administradores y rutas del sistema.
 */
class Module
{
    public const ID = 'actualizaciones';
    public const NAME = 'Actualizaciones';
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
            'label'       => 'Actualizaciones',
            'url'         => '/actualizaciones',
            'section'     => 'Sistema',
            'badge'       => 'Admin',
            'badge_class' => 'badge-subtle',
            'icon'        => 'lightning',
            'role'        => 'admin', // Requiere rol admin para visualización y acceso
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
