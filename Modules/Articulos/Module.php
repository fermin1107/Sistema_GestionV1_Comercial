<?php

declare(strict_types=1);

namespace App\Modules\Articulos;

/**
 * Module Articulos
 *
 * Descriptor del módulo maestro de Artículos en MuranoV2.
 * Fuente única de verdad para la identidad técnica y comercial de todos los
 * conceptos del sistema (materiales, insumos, productos terminados y servicios).
 */
class Module
{
    public const ID = 'articulos';
    public const NAME = 'Artículos';
    public const VERSION = '2.0.0';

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
     * Configuración del ítem de navegación para el sidebar general.
     *
     * @return array<string, mixed>
     */
    public static function getNavigation(): array
    {
        return [
            'id'          => self::ID,
            'label'       => 'Artículos',
            'url'         => '/articulos',
            'section'     => 'Comercial',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'cube',
        ];
    }

    /**
     * Rutas del módulo registradas en el Router central.
     *
     * @return array<string, mixed>
     */
    public static function getRoutes(): array
    {
        return require __DIR__ . '/Routes/web.php';
    }

    /**
     * Assets asociados al módulo.
     *
     * @return array<string, array<string>>
     */
    public static function getAssets(): array
    {
        return [
            'css' => ['assets/css/articulos.css'],
            'js'  => ['assets/js/articulos.js'],
        ];
    }
}
