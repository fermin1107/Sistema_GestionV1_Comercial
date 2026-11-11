<?php

declare(strict_types=1);

namespace App\Modules\ListaPrecios;

/**
 * Module ListaPrecios
 *
 * Descriptor del módulo Lista de Precios comercial en MuranoV2.
 * Su única y exclusiva responsabilidad es administrar el precio comercial vigente de conceptos,
 * productos, insumos y servicios (mano de obra, flete, colocación).
 */
class Module
{
    public const ID = 'precios';
    public const NAME = 'Lista de Precios';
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
            'id'          => self::ID,
            'label'       => 'Lista de Precios',
            'url'         => '/precios',
            'section'     => 'Comercial',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'tag',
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
            'css' => ['assets/css/lista-precios.css'],
            'js'  => ['assets/js/lista-precios.js'],
        ];
    }
}
