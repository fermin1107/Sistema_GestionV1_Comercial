<?php

declare(strict_types=1);

namespace App\Modules\Empleados;

/**
 * Module Empleados
 *
 * Descriptor del módulo Empleados (V1) en MuranoV2.
 * Personal, adelantos y llegadas tarde.
 */
class Module
{
    public const ID = 'empleados';
    public const NAME = 'Empleados';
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
            'label'       => 'Empleados',
            'url'         => '/empleados',
            'section'     => 'Recursos Humanos',
            'badge'       => 'Activo',
            'badge_class' => 'badge-active',
            'icon'        => 'user-group',
            'permission'  => 'empleados.ver',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getRoutes(): array
    {
        return require __DIR__ . '/Routes/web.php';
    }
}
