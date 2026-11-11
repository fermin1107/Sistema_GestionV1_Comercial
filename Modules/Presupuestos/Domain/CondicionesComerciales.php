<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Condiciones Comerciales del Presupuesto en MuranoV2.
 * Modelo de dominio independiente de PhpSpreadsheet con soporte de doble estado
 * (valor_original / valor_actual / modificado).
 */
class CondicionesComerciales implements JsonSerializable
{
    /** @var array<string, CampoEditable> */
    public array $camposEditables = [];

    /** @var array<string> */
    public array $observacionesOriginales = [];

    public bool $observacionesModificadas = false;

    /**
     * @param array<string> $observaciones
     * @param array<string, string> $provenance
     * @param array<string, mixed>|null $camposEditablesData
     * @param array<string>|null $observacionesOriginales
     */
    public function __construct(
        public string $textoOriginal = '',
        public ?string $anticipo = null,
        public ?string $saldo = null,
        public ?string $plazoEntrega = null,
        public ?string $validez = null,
        public ?string $clausulaAjuste = null,
        public array $observaciones = [],
        public array $provenance = [],
        ?array $camposEditablesData = null,
        ?array $observacionesOriginales = null,
        bool $observacionesModificadas = false
    ) {
        $this->observacionesOriginales = $observacionesOriginales ?? $this->observaciones;
        $this->observacionesModificadas = $observacionesModificadas;

        $this->inicializarCamposEditables($camposEditablesData);
    }

    private function inicializarCamposEditables(?array $data = null): void
    {
        $definiciones = [
            'anticipo' => $this->anticipo,
            'saldo' => $this->saldo,
            'plazo_entrega' => $this->plazoEntrega,
            'validez' => $this->validez,
            'clausula_ajuste' => $this->clausulaAjuste,
        ];

        foreach ($definiciones as $clave => $valorDefecto) {
            if ($data !== null && isset($data[$clave])) {
                $this->camposEditables[$clave] = CampoEditable::fromData($data[$clave], $valorDefecto);
            } else {
                $this->camposEditables[$clave] = CampoEditable::create($valorDefecto, $valorDefecto, false);
            }
        }

        $this->sincronizarDesdeCampos();
    }

    public function campo(string $nombre): CampoEditable
    {
        if (!isset($this->camposEditables[$nombre])) {
            $this->camposEditables[$nombre] = CampoEditable::create(null, null, false);
        }
        return $this->camposEditables[$nombre];
    }

    public function actualizarCampo(string $nombre, mixed $nuevoValor): void
    {
        $this->campo($nombre)->setActual($nuevoValor);
        $this->sincronizarDesdeCampos();
    }

    public function actualizarObservaciones(array $nuevasObservaciones): void
    {
        $limpias = array_values(array_filter(array_map('trim', $nuevasObservaciones), fn ($v) => $v !== ''));
        $this->observaciones = $limpias;

        $orig = array_values(array_map('trim', $this->observacionesOriginales));
        $this->observacionesModificadas = ($limpias !== $orig);
    }

    public function restaurarOriginales(): void
    {
        foreach ($this->camposEditables as $campo) {
            $campo->restore();
        }
        $this->observaciones = $this->observacionesOriginales;
        $this->observacionesModificadas = false;
        $this->sincronizarDesdeCampos();
    }

    private function sincronizarDesdeCampos(): void
    {
        $a = $this->campo('anticipo')->getActual();
        $this->anticipo = $a !== null ? (string)$a : null;

        $s = $this->campo('saldo')->getActual();
        $this->saldo = $s !== null ? (string)$s : null;

        $p = $this->campo('plazo_entrega')->getActual();
        $this->plazoEntrega = $p !== null ? (string)$p : null;

        $v = $this->campo('validez')->getActual();
        $this->validez = $v !== null ? (string)$v : null;

        $c = $this->campo('clausula_ajuste')->getActual();
        $this->clausulaAjuste = $c !== null ? (string)$c : null;
    }

    public static function fromArray(array $data): self
    {
        $camposData = $data['campos_editables'] ?? null;
        $obsOrig = $data['observaciones_originales'] ?? ($data['observaciones'] ?? []);
        $obsMod = (bool)($data['observaciones_modificadas'] ?? false);

        return new self(
            textoOriginal: (string)($data['texto_original'] ?? ''),
            anticipo: $data['anticipo'] ?? null,
            saldo: $data['saldo'] ?? null,
            plazoEntrega: $data['plazo_entrega'] ?? null,
            validez: $data['validez'] ?? null,
            clausulaAjuste: $data['clausula_ajuste'] ?? null,
            observaciones: $data['observaciones'] ?? [],
            provenance: $data['provenance'] ?? [],
            camposEditablesData: $camposData,
            observacionesOriginales: $obsOrig,
            observacionesModificadas: $obsMod
        );
    }

    public function toArray(): array
    {
        $camposArray = [];
        foreach ($this->camposEditables as $k => $campo) {
            $camposArray[$k] = $campo->toArray();
        }

        return [
            'texto_original' => $this->textoOriginal,
            'anticipo' => $this->anticipo,
            'saldo' => $this->saldo,
            'plazo_entrega' => $this->plazoEntrega,
            'validez' => $this->validez,
            'clausula_ajuste' => $this->clausulaAjuste,
            'observaciones' => $this->observaciones,
            'observaciones_originales' => $this->observacionesOriginales,
            'observaciones_modificadas' => $this->observacionesModificadas,
            'provenance' => $this->provenance,
            'campos_editables' => $camposArray,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
