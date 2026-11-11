<?php

declare(strict_types=1);

namespace App\Modules\Facturacion;

/**
 * Module Facturacion
 *
 * Descriptor del módulo Facturación en MuranoV2 (Fase V1).
 * Declara metadatos, navegación en la sección Operaciones, rutas y assets propios.
 */
class Module
{
    public const ID = 'facturacion';
    public const NAME = 'Facturación';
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
            'label' => 'Facturación',
            'url' => '/facturacion',
            'section' => 'Operaciones',
            'badge' => 'Activo',
            'badge_class' => 'badge-active',
            'icon' => 'currency',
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
                'css/facturacion.css',
            ],
            'js' => [
                'js/facturacion.js',
            ],
            'img' => [],
        ];
    }
}
