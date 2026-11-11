<?php

declare(strict_types=1);

namespace App\Modules\Clientes;

/**
 * Module Clientes
 *
 * Descriptor del módulo Clientes en MuranoV2.
 * Declara metadatos, navegación, rutas y assets propios sin sobreingeniería.
 */
class Module
{
    public const ID = 'clientes';
    public const NAME = 'Clientes';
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
            'id' => self::ID,
            'label' => 'Clientes',
            'url' => '/clientes',
            'section' => 'Comercial',
            'badge' => 'Activo',
            'badge_class' => 'badge-active',
            'icon' => 'users',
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
                'css/clientes.css',
            ],
            'js' => [
                'js/clientes.js',
            ],
            'img' => [],
        ];
    }
}
