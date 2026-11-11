<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Representa un campo editable de MuranoV2 que preserva el valor importado original de Excel
 * y rastrea los cambios realizados por el usuario.
 */
class CampoEditable implements JsonSerializable
{
    public function __construct(
        public mixed $valorOriginal,
        public mixed $valorActual,
        public bool $modificado = false
    ) {
    }

    public static function create(mixed $original, mixed $actual = null, ?bool $modificado = null): self
    {
        $current = $actual ?? $original;
        $isModified = $modificado ?? ((string)$current !== (string)$original);
        return new self($original, $current, $isModified);
    }

    public static function fromData(mixed $data, mixed $fallbackOriginal = null): self
    {
        if ($data instanceof self) {
            return $data;
        }

        if (is_array($data) && array_key_exists('valor_original', $data)) {
            $orig = $data['valor_original'];
            $act = $data['valor_actual'] ?? $orig;
            $mod = (bool)($data['modificado'] ?? (
                (is_array($orig) || is_array($act))
                    ? ($orig !== $act)
                    : ((string)($orig ?? '') !== (string)($act ?? ''))
            ));
            return new self($orig, $act, $mod);
        }

        $val = $data ?? $fallbackOriginal;
        return new self($val, $val, false);
    }

    public function setActual(mixed $nuevoValor): void
    {
        $this->valorActual = $nuevoValor;
        if (is_array($this->valorActual) || is_array($this->valorOriginal)) {
            $this->modificado = ($this->valorActual !== $this->valorOriginal);
        } elseif (is_numeric($this->valorActual) && is_numeric($this->valorOriginal)) {
            $this->modificado = (abs((float)$this->valorActual - (float)$this->valorOriginal) > 0.0001);
        } else {
            $this->modificado = ((string)($this->valorActual ?? '') !== (string)($this->valorOriginal ?? ''));
        }
    }

    public function setOriginal(mixed $nuevoOriginal): void
    {
        $this->valorOriginal = $nuevoOriginal;
        if (is_array($this->valorActual) || is_array($this->valorOriginal)) {
            $this->modificado = ($this->valorActual !== $this->valorOriginal);
        } elseif (is_numeric($this->valorActual) && is_numeric($this->valorOriginal)) {
            $this->modificado = (abs((float)$this->valorActual - (float)$this->valorOriginal) > 0.0001);
        } else {
            $this->modificado = ((string)($this->valorActual ?? '') !== (string)($this->valorOriginal ?? ''));
        }
    }

    public function restore(): void
    {
        $this->valorActual = $this->valorOriginal;
        $this->modificado = false;
    }

    public function getActual(): mixed
    {
        return $this->valorActual;
    }

    public function getOriginal(): mixed
    {
        return $this->valorOriginal;
    }

    public function isModificado(): bool
    {
        return $this->modificado;
    }

    public function toArray(): array
    {
        return [
            'valor_original' => $this->valorOriginal,
            'valor_actual' => $this->valorActual,
            'modificado' => $this->modificado,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
