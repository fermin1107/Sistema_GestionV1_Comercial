<?php

declare(strict_types=1);

namespace App\Modules\Ventas;

/**
 * Descriptor del módulo Ventas en MuranoV2.
 *
 * Administra el punto de venta (TPV) de mostrador rápido, tickets e historial comercial.
 */
class Module
{
    public const ID = 'ventas';
    public const NAME = 'Ventas';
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
            'label'       => 'Ventas',
            'url'         => '/ventas',
            'section'     => 'Comercial',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'shopping-cart',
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
            'css' => ['css/ventas.css'],
            'js'  => ['js/ventas-tpv.js'],
        ];
    }
}
