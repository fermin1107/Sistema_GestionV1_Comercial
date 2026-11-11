<?php

declare(strict_types=1);

namespace App\Modules\Estadisticas;

/**
 * Module Estadisticas
 *
 * Descriptor del módulo Estadísticas para MuranoV2.
 * Panel administrativo consolidado con indicadores económicos y operativos en modo SOLO LECTURA.
 * Acceso EXCLUSIVO para Administrador.
 */
class Module
{
    public const ID = 'estadisticas';
    public const NAME = 'Estadísticas';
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
            'label'       => 'Estadísticas',
            'url'         => '/estadisticas',
            'section'     => 'Administración',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'chart-bar',
            'role'        => 'admin',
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
            'css' => [
                'assets/css/estadisticas.css',
            ],
            'js'  => [
                'assets/js/estadisticas.js',
            ],
        ];
    }
}
