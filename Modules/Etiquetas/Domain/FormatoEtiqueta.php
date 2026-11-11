<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas\Domain;

/**
 * DTO FormatoEtiqueta
 *
 * Define las especificaciones físicas del pliego y cada etiqueta autoadhesiva.
 * Formato base: Húsares H34165 (38,1 mm x 21,2 mm - 5 columnas x 13 filas = 65 etiquetas por hoja A4).
 */
class FormatoEtiqueta
{
    public function __construct(
        public string $codigo = 'H34165',
        public string $nombre = 'Húsares H34165 (38.1 x 21.2 mm)',
        public float $anchoMm = 38.1,
        public float $altoMm = 21.2,
        public int $columnas = 5,
        public int $filas = 13,
        public float $margenSuperiorMm = 10.7,
        public float $margenInferiorMm = 10.7,
        public float $margenIzquierdoMm = 4.75,
        public float $margenDerechoMm = 4.75,
        public float $espacioHorizontalMm = 2.5,
        public float $espacioVerticalMm = 0.0
    ) {}

    public function getTotalPorHoja(): int
    {
        return $this->columnas * $this->filas;
    }

    public static function crearH34165(): self
    {
        return new self();
    }
}
