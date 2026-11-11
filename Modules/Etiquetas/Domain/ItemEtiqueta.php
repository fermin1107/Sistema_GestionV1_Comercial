<?php

declare(strict_types=1);

namespace App\Modules\Etiquetas\Domain;

/**
 * DTO ItemEtiqueta
 *
 * Representa la información normalizada de una abertura/tipología
 * lista para ser renderizada en la etiqueta física de fabricación.
 */
class ItemEtiqueta
{
    public function __construct(
        public int $indice,
        public string $codigoPosicion,
        public string $tipoResumido,
        public string $medidas,
        public string $linea,
        public string $color,
        public string $vidrio,
        public string $cliente,
        public string $obra,
        public string $numeroPresupuesto,
        public int $cantidadPresupuesto = 1,
        public int $cantidadEtiquetas = 1,
        public ?string $observaciones = null,
        public ?string $codigoTipologia = null
    ) {
        $this->codigoTipologia = $this->codigoTipologia ?? $this->codigoPosicion;
    }

    /**
     * Retorna una etiqueta compacta de medidas (ej: 1500 x 1100).
     */
    public function getMedidasCompactas(): string
    {
        return trim($this->medidas) !== '' ? $this->medidas : '—';
    }

    /**
     * Retorna cliente truncado o formateado para espacio micro.
     */
    public function getClienteResumido(int $maxLen = 22): string
    {
        $nom = trim($this->cliente);
        if ($nom === '') {
            return 'Cliente s/d';
        }
        if (mb_strlen($nom) > $maxLen) {
            return mb_substr($nom, 0, $maxLen - 2) . '..';
        }
        return $nom;
    }
}
