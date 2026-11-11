<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos;

/**
 * Module Presupuestos
 *
 * Descriptor del módulo Presupuestos en MuranoV2.
 * Declara metadatos, navegación, rutas y assets propios sin sobreingeniería.
 */
class Module
{
    public const ID = 'presupuestos';
    public const NAME = 'Presupuestos';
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
     * @return array<string, mixed>
     */
    public static function getNavigation(): array
    {
        return [
            'id' => self::ID,
            'label' => 'Presupuestos',
            'url' => '/presupuestos',
            'section' => 'Comercial',
            'badge' => 'Activo',
            'badge_class' => 'badge-active',
            'icon' => 'document-text',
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
                'css/presupuestos.css',
            ],
            'js' => [
                'js/presupuestos.js',
            ],
            'img' => [],
        ];
    }
}
