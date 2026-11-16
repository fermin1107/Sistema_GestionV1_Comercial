<?php

declare(strict_types=1);

namespace App\Modules\Cotizador;

/**
 * Module Cotizador
 *
 * Descriptor canónico del Módulo Cotizador de Mostrador para MuranoV2.
 * Permite el cálculo ágil de carpinterías, vidrios, espejos, mosquiteros y mamparas,
 * con lista de precios independiente y generación de presupuestos.
 */
class Module
{
    public const ID = 'cotizador';
    public const NAME = 'Cotizador';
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
            'label' => 'Cotizador',
            'url' => '/cotizador',
            'section' => 'Ventas',
            'badge' => '',
            'icon' => 'lightning',
            'permission' => 'cotizador.ver',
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
            'css' => ['module-assets/Cotizador/css/cotizador.css'],
            'js'  => [
                'module-assets/Cotizador/js/cotizador-calc.js',
                'module-assets/Cotizador/js/cotizador-ui.js',
            ],
        ];
    }
}
