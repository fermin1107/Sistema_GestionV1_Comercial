<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas;

/**
 * Module Etiquetas
 *
 * Descriptor del módulo Etiquetas de Fabricación en MuranoV2.
 * Declara metadatos, navegación en la sección Operaciones, rutas y assets.
 */
class Module
{
    public const ID = 'etiquetas';
    public const NAME = 'Etiquetas';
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
            'label'       => 'Etiquetas',
            'url'         => '/etiquetas',
            'section'     => 'Operaciones',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'ticket',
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
                'css/etiquetas.css',
            ],
            'js' => [
                'js/etiquetas.js',
            ],
            'img' => [],
        ];
    }
}
