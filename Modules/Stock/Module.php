<?php

declare(strict_types=1);

namespace App\Modules\Stock;

/**
 * Descriptor del módulo Pañol / Stock en MuranoV2.
 *
 * Administra el inventario físico, kardex de movimientos y alertas de stock mínimo.
 */
class Module
{
    public const ID = 'stock';
    public const NAME = 'Pañol / Stock';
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
            'label'       => 'Pañol / Stock',
            'url'         => '/stock',
            'section'     => 'Operaciones',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'cube',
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
            'css' => ['css/stock.css'],
            'js'  => ['js/stock.js'],
        ];
    }
}
