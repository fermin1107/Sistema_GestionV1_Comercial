<?php

declare(strict_types=1);

namespace App\Modules\Caja;

/**
 * Descriptor del módulo Caja en MuranoV2.
 *
 * Administra el control diario de caja, ingresos, egresos, arqueo de efectivo y cierres.
 */
class Module
{
    public const ID = 'caja';
    public const NAME = 'Caja';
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
            'label'       => 'Caja',
            'url'         => '/caja',
            'section'     => 'Finanzas',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'currency',
            'permission'  => 'caja.ver',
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
            'css' => ['css/caja.css'],
            'js'  => [
                'js/caja-diario.js',
                'js/caja-cierre.js',
            ],
        ];
    }
}
