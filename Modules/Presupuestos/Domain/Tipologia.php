<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Domain;

use JsonSerializable;

/**
 * Tipología o Ítem de Abertura / Carpintería en MuranoV2.
 * Modelo de dominio independiente de PhpSpreadsheet con soporte de doble estado
 * (valor_original / valor_actual / modificado).
 */
class Tipologia implements JsonSerializable
{
    /** @var array<string, CampoEditable> */
    public array $camposEditables = [];

    /** @var array<string> */
    public array $accesoriosOriginales = [];

    public bool $accesoriosModificados = false;

    /** @var array<Componente> */
    public array $componentesOriginales = [];

    /**
     * @param array<string> $accesorios
     * @param array<string, mixed>|null $drawing
     * @param array<string> $lineasCeldasOriginales
     * @param array<string, string> $provenance
     * @param array<string, mixed>|null $camposEditablesData
     * @param array<string>|null $accesoriosOriginales
     * @param array<Componente> $componentes
     * @param array<Componente>|null $componentesOriginales
     */
    public function __construct(
        public ?string $codigo = null,
        public int $cantidad = 1,
        public string $descripcionOriginal = '',
        public ?string $tipoAbertura = null,
        public ?int $cantidadHojas = null,
        public ?string $anchoOriginal = null,
        public ?string $altoOriginal = null,
        public ?float $anchoNormalizado = null,
        public ?float $altoNormalizado = null,
        public bool $medidasNormalizadas = false,
        public ?string $linea = null,
        public ?string $color = null,
        public ?string $vidrio = null,
        public array $accesorios = [],
        public ?array $drawing = null,
        public array $lineasCeldasOriginales = [],
        public array $provenance = [],
        public ?float $precioUnitario = null,
        public ?float $precioTotal = null,
        ?array $camposEditablesData = null,
        ?array $accesoriosOriginales = null,
        bool $accesoriosModificados = false,
        public bool $eliminado = false,
        public ?float $precioUnitarioOriginal = null,
        public ?float $precioTotalOriginal = null,
        public array $componentes = [],
        ?array $componentesOriginales = null,
        public string $categoriaItem = 'abertura',
        public ?string $tipoItem = null,
        public ?string $espesor = null,
        public ?string $terminacion = null,
        public ?string $observaciones = null,
        public array $camposCustom = [],
        public ?float $precioUnitarioBase = null,
        public ?int $anchoMm = null,
        public ?int $altoMm = null
    ) {
        if ($this->tipoItem === null && $this->tipoAbertura !== null) {
            $this->tipoItem = $this->tipoAbertura;
        } elseif ($this->tipoAbertura === null && $this->tipoItem !== null) {
            $this->tipoAbertura = $this->tipoItem;
        }

        $this->precioUnitarioOriginal = $precioUnitarioOriginal ?? $this->precioUnitario;
        $this->precioTotalOriginal = $precioTotalOriginal ?? $this->precioTotal;
        $this->precioUnitarioBase = $precioUnitarioBase ?? $this->precioUnitario;
        $this->componentesOriginales = $componentesOriginales ?? $this->componentes;
        $this->accesoriosOriginales = $accesoriosOriginales ?? $this->accesorios;

        // Si existen componentes y es abertura, recalcular importes vigentes de componentes y tipología
        if (!empty($this->componentes) && $this->categoriaItem === 'abertura') {
            $this->recalcularPreciosDesdeComponentes();
        }

        $this->inicializarCamposEditables($camposEditablesData);
    }

    private function inicializarCamposEditables(?array $data = null): void
    {
        $definiciones = [
            'codigo' => $this->codigo,
            'cantidad' => $this->cantidad,
            'tipo_abertura' => $this->tipoAbertura,
            'cantidad_hojas' => $this->cantidadHojas,
            'ancho' => $this->anchoOriginal,
            'alto' => $this->altoOriginal,
            'linea' => $this->linea,
            'color' => $this->color,
            'vidrio' => $this->vidrio,
            'precio_unitario' => $this->precioUnitario,
            'precio_total' => $this->precioTotal,
            'descripcion_original' => $this->descripcionOriginal,
            'categoria_item' => $this->categoriaItem,
            'tipo_item' => $this->tipoItem,
            'espesor' => $this->espesor,
            'terminacion' => $this->terminacion,
            'observaciones' => $this->observaciones,
            'precio_unitario_base' => $this->precioUnitarioBase,
        ];

        foreach ($definiciones as $clave => $valorDefecto) {
            if ($data !== null && isset($data[$clave])) {
                $this->camposEditables[$clave] = CampoEditable::fromData($data[$clave], $valorDefecto);
            } else {
                $this->camposEditables[$clave] = CampoEditable::create($valorDefecto, $valorDefecto, false);
            }
        }

        // Sincronizar propiedades públicas con el valor_actual de los campos editables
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
        $campo = $this->campo($nombre);
        $campo->setActual($nuevoValor);
        if ($nombre === 'campos_custom' && is_array($nuevoValor)) {
            $this->actualizarCamposCustom($nuevoValor);
        }
        $this->sincronizarDesdeCampos();
    }

    public function actualizarCamposCustom(array $campos): void
    {
        $limpios = [];
        foreach ($campos as $c) {
            if (is_array($c)) {
                $nom = trim((string)($c['nombre'] ?? ''));
                $val = trim((string)($c['valor'] ?? ''));
                if ($nom !== '' || $val !== '') {
                    $limpios[] = ['nombre' => $nom, 'valor' => $val];
                }
            }
        }
        $this->camposCustom = $limpios;
    }

    public function actualizarAccesorios(array $nuevosAccesorios): void
    {
        $limpios = array_values(array_filter(array_map('trim', $nuevosAccesorios), fn ($v) => $v !== ''));
        $this->accesorios = $limpios;

        // Comprobar si difieren de los originales
        $orig = array_values(array_map('trim', $this->accesoriosOriginales));
        $this->accesoriosModificados = ($limpios !== $orig);
    }

    public function restaurarOriginales(): void
    {
        foreach ($this->camposEditables as $campo) {
            $campo->restore();
        }
        $this->accesorios = $this->accesoriosOriginales;
        $this->accesoriosModificados = false;
        $this->eliminado = false;
        $this->componentes = $this->componentesOriginales;
        $this->precioUnitario = $this->precioUnitarioOriginal;
        $this->precioTotal = $this->precioTotalOriginal;
        $this->sincronizarDesdeCampos();
    }

    public function isEliminado(): bool
    {
        return $this->eliminado;
    }

    public function marcarEliminado(bool $eliminado = true): void
    {
        $this->eliminado = $eliminado;
    }

    /**
     * @return array<int, Componente>
     */
    public function getComponentesActivos(): array
    {
        return array_filter($this->componentes, fn (Componente $c) => $c->isActivo());
    }

    /**
     * @return array<int, Componente>
     */
    public function getComponentesEliminados(): array
    {
        return array_filter($this->componentes, fn (Componente $c) => $c->isEliminado());
    }

    public function agregarComponente(Componente $componente): void
    {
        $this->componentes[] = $componente;
        $this->recalcularPreciosDesdeComponentes();
    }

    public function getCategoriaItem(): string
    {
        return $this->categoriaItem;
    }

    public function getAnchoOriginal(): ?string
    {
        return $this->anchoOriginal;
    }

    public function getAltoOriginal(): ?string
    {
        return $this->altoOriginal;
    }

    public function getLinea(): ?string
    {
        return $this->linea;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function getVidrio(): ?string
    {
        return $this->vidrio;
    }

    public function getCantidadHojas(): ?int
    {
        return $this->cantidadHojas;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getObservaciones(): ?string
    {
        return $this->observaciones;
    }

    public function getCamposCustom(): array
    {
        return $this->camposCustom;
    }

    public function getEspesor(): ?string
    {
        return $this->espesor;
    }

    public function getTerminacion(): ?string
    {
        return $this->terminacion;
    }

    public function getTipoItem(): ?string
    {
        return $this->tipoItem;
    }

    public function getPrecioUnitario(): ?float
    {
        return $this->precioUnitario;
    }

    public function getPrecioTotal(): ?float
    {
        return $this->precioTotal;
    }

    public function getPrecioUnitarioOriginal(): ?float
    {
        return $this->precioUnitarioOriginal;
    }

    /**
     * Retorna los componentes base (Carpintería y Vidrio) preservando sus índices.
     * @return array<int, Componente>
     */
    public function getComponentesBase(): array
    {
        $res = [];
        foreach ($this->componentes as $idx => $c) {
            if ($c->isBase()) {
                $res[$idx] = $c;
            }
        }
        return $res;
    }

    /**
     * Retorna los componentes accesorios (Premarco, Tapajuntas, Mosquitero, etc.) preservando sus índices.
     * @return array<int, Componente>
     */
    public function getComponentesAccesorios(): array
    {
        $res = [];
        foreach ($this->componentes as $idx => $c) {
            if ($c->isAccesorio()) {
                $res[$idx] = $c;
            }
        }
        return $res;
    }

    /**
     * Retorna los componentes accesorios para fácil acceso.
     * @return array<int, Componente>
     */
    public function getAccesorios(): array
    {
        return $this->getComponentesAccesorios();
    }

    /**
     * Recalcula el precio unitario e importe total vigente a partir de los componentes activos.
     */
    public function recalcularPreciosDesdeComponentes(): void
    {
        if ($this->categoriaItem !== 'abertura' || empty($this->getComponentesBase())) {
            $puBase = $this->precioUnitarioBase ?? $this->precioUnitario ?? 0.0;
            $puAccs = 0.0;
            foreach ($this->componentes as $comp) {
                $comp->actualizarSubtotal($this->cantidad);
                if ($comp->isActivo()) {
                    $puAccs += $comp->getImporteUnitario();
                }
            }
            $this->precioUnitario = round($puBase + $puAccs, 2);
            $this->precioTotal = round($this->precioUnitario * $this->cantidad, 2);
            if (isset($this->camposEditables['precio_unitario'])) {
                $this->camposEditables['precio_unitario']->setActual($this->precioUnitario);
            }
            if (isset($this->camposEditables['precio_total'])) {
                $this->camposEditables['precio_total']->setActual($this->precioTotal);
            }
            return;
        }

        if (empty($this->componentes)) {
            return;
        }

        $puAcumulado = 0.0;
        foreach ($this->componentes as $comp) {
            $comp->actualizarSubtotal($this->cantidad);
            if ($comp->isActivo()) {
                $puAcumulado += $comp->getImporteUnitario();
            }
        }

        $this->precioUnitario = round($puAcumulado, 2);
        $this->precioTotal = round($this->precioUnitario * $this->cantidad, 2);

        if (isset($this->camposEditables['precio_unitario'])) {
            $this->camposEditables['precio_unitario']->setActual($this->precioUnitario);
        }
        if (isset($this->camposEditables['precio_total'])) {
            $this->camposEditables['precio_total']->setActual($this->precioTotal);
        }
    }

    private function sincronizarDesdeCampos(): void
    {
        $this->codigo = $this->campo('codigo')->getActual() !== null ? (string)$this->campo('codigo')->getActual() : null;
        $this->cantidad = (int)($this->campo('cantidad')->getActual() ?? 1);
        $this->tipoAbertura = $this->campo('tipo_abertura')->getActual() !== null ? (string)$this->campo('tipo_abertura')->getActual() : null;
        $hojas = $this->campo('cantidad_hojas')->getActual();
        $this->cantidadHojas = ($hojas !== null && $hojas !== '') ? (int)$hojas : null;

        $ancho = $this->campo('ancho')->getActual();
        $alto = $this->campo('alto')->getActual();
        $this->anchoOriginal = $ancho !== null ? (string)$ancho : null;
        $this->altoOriginal = $alto !== null ? (string)$alto : null;

        // Recomputar medidas canónicas en mm solo ante edición explícita o si ya están definidas
        $anchoMod = $this->campo('ancho')->isModificado();
        $altoMod = $this->campo('alto')->isModificado();

        if ($anchoMod || $altoMod) {
            // Edición explícita del usuario desde el editor (valores capturados en mm)
            if ($this->anchoOriginal !== null && is_numeric(str_replace(',', '.', trim($this->anchoOriginal)))) {
                $this->anchoMm = (int)round((float)str_replace(',', '.', trim($this->anchoOriginal)));
                $this->anchoNormalizado = round($this->anchoMm / 1000.0, 4);
            }
            if ($this->altoOriginal !== null && is_numeric(str_replace(',', '.', trim($this->altoOriginal)))) {
                $this->altoMm = (int)round((float)str_replace(',', '.', trim($this->altoOriginal)));
                $this->altoNormalizado = round($this->altoMm / 1000.0, 4);
            }
            if ($this->anchoMm !== null && $this->altoMm !== null) {
                $this->medidasNormalizadas = true;
            }
        } elseif ($this->anchoMm !== null && $this->altoMm !== null) {
            // Ya posee medidas canónicas en mm: mantener sincronizado el campo legacy en metros
            $this->anchoNormalizado = round($this->anchoMm / 1000.0, 4);
            $this->altoNormalizado = round($this->altoMm / 1000.0, 4);
        }
        // Si no fue modificado y anchoMm es nulo (registro histórico), se conservan intactos sus valores originales y normalizados previos.

        $this->linea = $this->campo('linea')->getActual() !== null ? (string)$this->campo('linea')->getActual() : null;
        $this->color = $this->campo('color')->getActual() !== null ? (string)$this->campo('color')->getActual() : null;
        $this->vidrio = $this->campo('vidrio')->getActual() !== null ? (string)$this->campo('vidrio')->getActual() : null;

        $desc = $this->campo('descripcion_original')->getActual();
        $this->descripcionOriginal = $desc !== null ? (string)$desc : '';

        $cat = $this->campo('categoria_item')->getActual();
        $this->categoriaItem = $cat !== null && trim((string)$cat) !== '' ? (string)$cat : ($this->categoriaItem ?? 'abertura');

        $tItem = $this->campo('tipo_item')->getActual();
        $this->tipoItem = $tItem !== null ? (string)$tItem : $this->tipoItem;
        if ($this->tipoAbertura === null && $this->tipoItem !== null) {
            $this->tipoAbertura = $this->tipoItem;
        } elseif ($this->tipoItem === null && $this->tipoAbertura !== null) {
            $this->tipoItem = $this->tipoAbertura;
        }

        $esp = $this->campo('espesor')->getActual();
        $this->espesor = $esp !== null ? (string)$esp : null;

        $term = $this->campo('terminacion')->getActual();
        $this->terminacion = $term !== null ? (string)$term : null;

        $obs = $this->campo('observaciones')->getActual();
        $this->observaciones = $obs !== null && trim((string)$obs) !== '' ? trim((string)$obs) : null;

        if ($this->categoriaItem === 'abertura' && !empty($this->componentes)) {
            $this->recalcularPreciosDesdeComponentes();
        } else {
            $puBaseVal = $this->campo('precio_unitario_base')->getActual();
            $puVal = $this->campo('precio_unitario')->getActual();
            $puBase = ($puBaseVal !== null && $puBaseVal !== '') ? (float)$puBaseVal : (($puVal !== null && $puVal !== '') ? (float)$puVal : null);
            $this->precioUnitarioBase = $puBase;

            $puAccs = 0.0;
            foreach ($this->getComponentesAccesorios() as $comp) {
                if ($comp->isActivo()) {
                    $puAccs += $comp->getImporteUnitario();
                }
            }

            if ($puBase !== null) {
                $this->precioUnitario = round($puBase + $puAccs, 2);
                $this->precioTotal = round($this->precioUnitario * $this->cantidad, 2);
            } else {
                $this->precioUnitario = null;
                $this->precioTotal = null;
            }
        }
    }

    /**
     * Determina de forma robusta si la tipología corresponde a premarcos.
     */
    public function esPremarco(): bool
    {
        if (($this->categoriaItem ?? '') === 'premarco') {
            return true;
        }
        $tipoLower = mb_strtolower(trim((string)$this->tipoAbertura), 'UTF-8');
        $descLower = mb_strtolower(trim((string)$this->descripcionOriginal), 'UTF-8');
        return str_contains($tipoLower, 'premarco') || str_contains($descLower, 'premarco');
    }

    /**
     * Evalúa el estado del ítem (incompleto, revisar o correcto) centralizando las reglas de negocio.
     *
     * @return array{estado: string, texto: string, clase: string}
     */
    public function evaluarEstado(?string $origen = null): array
    {
        $cat = mb_strtolower(trim($this->categoriaItem ?? 'abertura'), 'UTF-8');
        $tieneCantidad = !empty($this->cantidad) && $this->cantidad > 0;
        $tieneMedidas = (!empty($this->anchoNormalizado) || !empty($this->anchoOriginal)) && (!empty($this->altoNormalizado) || !empty($this->altoOriginal));
        $tieneTipo = (!empty($this->tipoItem) && trim((string)$this->tipoItem) !== '')
            || (!empty($this->tipoAbertura) && trim((string)$this->tipoAbertura) !== '');
        $tieneDesc = !empty($this->descripcionOriginal) && trim((string)$this->descripcionOriginal) !== '';

        if (!$tieneCantidad) {
            return [
                'estado' => 'incompleto',
                'texto' => 'Incompleto',
                'clase' => 'badge-status-incompleto',
            ];
        }

        // 1. Accesorios: requieren cantidad y descripción o tipo
        if ($cat === 'accesorio') {
            if (!$tieneTipo && !$tieneDesc) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 2. Servicios: requieren cantidad y descripción o tipo
        if ($cat === 'servicio') {
            if (!$tieneTipo && !$tieneDesc) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 2b. Mamparas: requieren cantidad y modelo o descripción (pueden no tener medidas fijas)
        if ($cat === 'mampara') {
            if (!$tieneTipo && !$tieneDesc) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 3. Vidrios: requieren tipo/vidrio, cantidad y medidas
        if ($cat === 'vidrio') {
            $tipoVidrio = $this->tipoItem ?? ($this->vidrio ?? ($this->descripcionOriginal ?? ''));
            if (!$tieneMedidas || trim((string)$tipoVidrio) === '') {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 4. Espejos: requieren cantidad y medidas
        if ($cat === 'espejo') {
            if (!$tieneMedidas) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 5. Mosquiteros: requieren tipo, cantidad y medidas
        if ($cat === 'mosquitero') {
            if (!$tieneMedidas || (!$tieneTipo && !$tieneDesc)) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            if (empty($this->color) && $origen !== 'cotizador') {
                return ['estado' => 'revisar', 'texto' => 'Revisar', 'clase' => 'badge-status-revisar'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 6. Premarcos independientes: requieren cantidad y medidas
        if ($cat === 'premarco') {
            if (!$tieneMedidas) {
                return ['estado' => 'incompleto', 'texto' => 'Incompleto', 'clase' => 'badge-status-incompleto'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        // 7. Aberturas (default WinProject y manual abertura):
        $isWinProject = ($origen === 'winproject')
            || ($origen === null && (!empty($this->provenance) || !empty($this->lineasCeldasOriginales)));

        if ($isWinProject) {
            // En WinProject: Medidas son obligatorias. Si faltan medidas -> incompleto
            if (!$tieneMedidas) {
                return [
                    'estado' => 'incompleto',
                    'texto' => 'Incompleto',
                    'clase' => 'badge-status-incompleto',
                ];
            }

            if ($this->esPremarco()) {
                return [
                    'estado' => 'correcto',
                    'texto' => 'Correcto',
                    'clase' => 'badge-status-correcto',
                ];
            }

            // Para presupuestos con origen = winproject,
            // tipo_abertura, cantidad_hojas y color son DATOS COMPLEMENTARIOS:
            // - tipo_abertura vacío → A REVISAR, NO bloquea
            // - cantidad_hojas vacía → A REVISAR, NO bloquea
            // - color vacío → A REVISAR, NO bloquea
            // Si falta alguno de estos datos o linea/vidrio, pasa a A REVISAR sin bloquear
            if (!$tieneTipo || empty($this->cantidadHojas) || empty($this->color) || empty($this->linea) || empty($this->vidrio)) {
                return [
                    'estado' => 'revisar',
                    'texto' => 'Revisar',
                    'clase' => 'badge-status-revisar',
                ];
            }

            return [
                'estado' => 'correcto',
                'texto' => 'Correcto',
                'clase' => 'badge-status-correcto',
            ];
        }

        // Para presupuestos manuales: conservar reglas actuales
        if (!$tieneMedidas || !$tieneTipo) {
            return [
                'estado' => 'incompleto',
                'texto' => 'Incompleto',
                'clase' => 'badge-status-incompleto',
            ];
        }

        if ($this->esPremarco()) {
            return [
                'estado' => 'correcto',
                'texto' => 'Correcto',
                'clase' => 'badge-status-correcto',
            ];
        }

        if ($origen === 'cotizador') {
            if (!$tieneMedidas || !$tieneTipo || empty($this->linea) || empty($this->vidrio)) {
                return ['estado' => 'revisar', 'texto' => 'Revisar', 'clase' => 'badge-status-revisar'];
            }
            return ['estado' => 'correcto', 'texto' => 'Correcto', 'clase' => 'badge-status-correcto'];
        }

        if (empty($this->linea) || empty($this->color) || empty($this->vidrio)) {
            return [
                'estado' => 'revisar',
                'texto' => 'Revisar',
                'clase' => 'badge-status-revisar',
            ];
        }

        return [
            'estado' => 'correcto',
            'texto' => 'Correcto',
            'clase' => 'badge-status-correcto',
        ];
    }

    public static function fromArray(array $data): self
    {
        $medidas = $data['medidas'] ?? [];
        $anchoOrig = $medidas['ancho_original'] ?? null;
        $altoOrig = $medidas['alto_original'] ?? null;
        $anchoNorm = isset($medidas['ancho_normalizado_m']) ? (float)$medidas['ancho_normalizado_m'] : null;
        $altoNorm = isset($medidas['alto_normalizado_m']) ? (float)$medidas['alto_normalizado_m'] : null;
        $norm = (bool)($medidas['normalizado'] ?? ($data['medidas_normalizadas'] ?? false));
        $anchoMm = isset($medidas['ancho_mm']) && $medidas['ancho_mm'] !== null && $medidas['ancho_mm'] !== ''
            ? (int)$medidas['ancho_mm']
            : (isset($data['ancho_mm']) && $data['ancho_mm'] !== null && $data['ancho_mm'] !== '' ? (int)$data['ancho_mm'] : null);
        $altoMm = isset($medidas['alto_mm']) && $medidas['alto_mm'] !== null && $medidas['alto_mm'] !== ''
            ? (int)$medidas['alto_mm']
            : (isset($data['alto_mm']) && $data['alto_mm'] !== null && $data['alto_mm'] !== '' ? (int)$data['alto_mm'] : null);

        $categoriaItem = (string)($data['categoria_item'] ?? 'abertura');
        $tipoItem = $data['tipo_item'] ?? ($data['tipo_abertura'] ?? null);
        $espesor = $data['espesor'] ?? null;
        $terminacion = $data['terminacion'] ?? null;
        $observaciones = $data['observaciones'] ?? ($data['campos_editables']['observaciones']['valor_actual'] ?? null);
        $camposCustom = !empty($data['campos_custom']) && is_array($data['campos_custom']) ? $data['campos_custom'] : [];

        $camposEditablesData = $data['campos_editables'] ?? null;
        if ($camposEditablesData !== null && array_key_exists('observaciones', $data)) {
            if (isset($camposEditablesData['observaciones'])) {
                $camposEditablesData['observaciones']['valor_actual'] = $data['observaciones'];
            }
        }
        if ($camposEditablesData !== null && array_key_exists('precio_unitario_base', $data)) {
            if (isset($camposEditablesData['precio_unitario_base'])) {
                $camposEditablesData['precio_unitario_base']['valor_actual'] = $data['precio_unitario_base'];
            }
        }
        $accesoriosOriginales = $data['accesorios_originales'] ?? ($data['accesorios'] ?? []);
        $accesoriosModificados = (bool)($data['accesorios_modificados'] ?? false);

        $pu = isset($data['precio_unitario']) && $data['precio_unitario'] !== null ? (float)$data['precio_unitario'] : null;
        $pt = isset($data['precio_total']) && $data['precio_total'] !== null ? (float)$data['precio_total'] : null;
        $puBase = isset($data['precio_unitario_base']) ? (float)$data['precio_unitario_base'] : ($pu ?? null);
        $puOrig = isset($data['precio_unitario_original']) && $data['precio_unitario_original'] !== null
            ? (float)$data['precio_unitario_original']
            : $pu;
        $ptOrig = isset($data['precio_total_original']) && $data['precio_total_original'] !== null
            ? (float)$data['precio_total_original']
            : $pt;
        $eliminado = (bool)($data['eliminado'] ?? false);

        $cantTip = (int)($data['cantidad'] ?? 1);
        $componentes = [];
        if (!empty($data['componentes']) && is_array($data['componentes'])) {
            foreach ($data['componentes'] as $cData) {
                if (is_array($cData)) {
                    $componentes[] = Componente::fromArray($cData, $cantTip);
                }
            }
        } elseif ($categoriaItem === 'abertura') {
            // Retrocompatibilidad con presupuestos antiguos sin componentes SOLO para categoria abertura:
            $componentes[] = new Componente(
                nombre: 'Carpintería',
                descripcion: null,
                cantidadPorItem: 1.0,
                precioUnitario: $pu ?? 0.0,
                subtotalOriginal: null,
                subtotal: round(1.0 * ($pu ?? 0.0) * $cantTip, 2),
                origen: 'importado',
                eliminado: false
            );
            $componentes[] = new Componente(
                nombre: 'Vidrio',
                descripcion: null,
                cantidadPorItem: 1.0,
                precioUnitario: 0.0,
                subtotalOriginal: null,
                subtotal: 0.0,
                origen: 'importado',
                eliminado: false
            );

            // Conservar exactamente todos los accesorios originales detectados con PU $0
            $rawAcc = !empty($data['accesorios']) && is_array($data['accesorios'])
                ? $data['accesorios']
                : (!empty($data['accesorios_originales']) && is_array($data['accesorios_originales']) ? $data['accesorios_originales'] : []);

            foreach ($rawAcc as $acc) {
                $accStr = trim((string)$acc);
                if ($accStr === '') {
                    continue;
                }
                $cantAcc = 1.0;
                $nomAcc = $accStr;
                if (preg_match('/^(.*?)\s*[xX]\s*(\d+)$/i', $accStr, $xm)) {
                    $nomAcc = trim($xm[1]);
                    $cantAcc = (float)$xm[2];
                }
                $componentes[] = new Componente(
                    nombre: $nomAcc,
                    descripcion: null,
                    cantidadPorItem: $cantAcc,
                    precioUnitario: 0.0,
                    subtotalOriginal: null,
                    subtotal: 0.0,
                    origen: 'importado',
                    eliminado: false
                );
            }
        }

        // Si NO es abertura, quitar cualquier componente base artificial (Carpintería / Vidrio)
        if ($categoriaItem !== 'abertura') {
            $componentes = array_values(array_filter($componentes, fn (Componente $c) => $c->isAccesorio()));
        } else {
            // Para abertura: orden estricto garantizado: 1. Carpintería, 2. Vidrio, 3. Accesorios
            $carp = null;
            $vid = null;
            $otros = [];
            foreach ($componentes as $c) {
                $nom = mb_strtolower(trim($c->nombre), 'UTF-8');
                if (in_array($nom, ['carpintería', 'carpinteria'], true) && $carp === null) {
                    $carp = $c;
                } elseif ($nom === 'vidrio' && $vid === null) {
                    $vid = $c;
                } else {
                    $otros[] = $c;
                }
            }
            $componentes = array_values(array_filter([$carp, $vid, ...$otros]));
        }

        $componentesOrig = [];
        if (!empty($data['componentes_originales']) && is_array($data['componentes_originales'])) {
            foreach ($data['componentes_originales'] as $coData) {
                if (is_array($coData)) {
                    $componentesOrig[] = Componente::fromArray($coData, $cantTip);
                }
            }
        } elseif (!empty($componentes)) {
            $componentesOrig = $componentes;
        }

        return new self(
            codigo: $data['codigo'] ?? null,
            cantidad: $cantTip,
            descripcionOriginal: (string)($data['descripcion_original'] ?? ''),
            tipoAbertura: $data['tipo_abertura'] ?? $tipoItem,
            cantidadHojas: isset($data['cantidad_hojas']) && $data['cantidad_hojas'] !== null ? (int)$data['cantidad_hojas'] : null,
            anchoOriginal: $anchoOrig,
            altoOriginal: $altoOrig,
            anchoNormalizado: $anchoNorm,
            altoNormalizado: $altoNorm,
            medidasNormalizadas: $norm,
            linea: $data['linea'] ?? null,
            color: $data['color'] ?? null,
            vidrio: $data['vidrio'] ?? null,
            accesorios: $data['accesorios'] ?? [],
            drawing: $data['drawing'] ?? null,
            lineasCeldasOriginales: $data['lineas_celdas_originales'] ?? [],
            provenance: $data['provenance'] ?? [],
            precioUnitario: $pu,
            precioTotal: $pt,
            camposEditablesData: $camposEditablesData,
            accesoriosOriginales: $accesoriosOriginales,
            accesoriosModificados: $accesoriosModificados,
            eliminado: $eliminado,
            precioUnitarioOriginal: $puOrig,
            precioTotalOriginal: $ptOrig,
            componentes: $componentes,
            componentesOriginales: $componentesOrig,
            categoriaItem: $categoriaItem,
            tipoItem: $tipoItem,
            espesor: $espesor,
            terminacion: $terminacion,
            observaciones: $observaciones,
            camposCustom: $camposCustom,
            precioUnitarioBase: $puBase,
            anchoMm: $anchoMm,
            altoMm: $altoMm
        );
    }

    public function toArray(): array
    {
        if (isset($this->camposEditables['observaciones'])) {
            $this->camposEditables['observaciones']->setActual($this->observaciones);
        }
        if (isset($this->camposEditables['precio_unitario_base'])) {
            $this->camposEditables['precio_unitario_base']->setActual($this->precioUnitarioBase);
        }
        if (isset($this->camposEditables['categoria_item'])) {
            $this->camposEditables['categoria_item']->setActual($this->categoriaItem);
        }
        if (isset($this->camposEditables['tipo_item'])) {
            $this->camposEditables['tipo_item']->setActual($this->tipoItem);
        }
        if (isset($this->camposEditables['espesor'])) {
            $this->camposEditables['espesor']->setActual($this->espesor);
        }
        if (isset($this->camposEditables['terminacion'])) {
            $this->camposEditables['terminacion']->setActual($this->terminacion);
        }

        $camposArray = [];
        foreach ($this->camposEditables as $k => $campo) {
            $camposArray[$k] = $campo->toArray();
        }

        return [
            'codigo' => $this->codigo,
            'categoria_item' => $this->categoriaItem,
            'tipo_item' => $this->tipoItem,
            'espesor' => $this->espesor,
            'terminacion' => $this->terminacion,
            'observaciones' => $this->observaciones,
            'campos_custom' => $this->camposCustom,
            'eliminado' => $this->eliminado,
            'cantidad' => $this->cantidad,
            'descripcion_original' => $this->descripcionOriginal,
            'tipo_abertura' => $this->tipoAbertura,
            'cantidad_hojas' => $this->cantidadHojas,
            'medidas' => [
                'ancho_original' => $this->anchoOriginal,
                'alto_original' => $this->altoOriginal,
                'ancho_normalizado_m' => $this->anchoNormalizado,
                'alto_normalizado_m' => $this->altoNormalizado,
                'ancho_mm' => $this->anchoMm,
                'alto_mm' => $this->altoMm,
                'normalizado' => $this->medidasNormalizadas,
                'texto_normalizado' => ($this->anchoMm !== null && $this->altoMm !== null)
                    ? sprintf('%d × %d mm', $this->anchoMm, $this->altoMm)
                    : (($this->anchoNormalizado !== null && $this->altoNormalizado !== null)
                        ? sprintf('%.2f × %.2f m', $this->anchoNormalizado, $this->altoNormalizado)
                        : null),
            ],
            'linea' => $this->linea,
            'color' => $this->color,
            'vidrio' => $this->vidrio,
            'precio_unitario' => $this->precioUnitario,
            'precio_total' => $this->precioTotal,
            'precio_unitario_base' => $this->precioUnitarioBase ?? $this->precioUnitario,
            'precio_unitario_original' => $this->precioUnitarioOriginal,
            'precio_total_original' => $this->precioTotalOriginal,
            'componentes' => array_values(array_map(fn (Componente $c) => $c->toArray(), $this->componentes)),
            'componentes_originales' => array_values(array_map(fn (Componente $c) => $c->toArray(), $this->componentesOriginales)),
            'accesorios' => $this->accesorios,
            'accesorios_originales' => $this->accesoriosOriginales,
            'accesorios_modificados' => $this->accesoriosModificados,
            'drawing' => $this->drawing,
            'lineas_celdas_originales' => $this->lineasCeldasOriginales,
            'provenance' => $this->provenance,
            'campos_editables' => $camposArray,
        ];
    }

    public function getAnchoMm(): ?int
    {
        return $this->anchoMm;
    }

    public function getAltoMm(): ?int
    {
        return $this->altoMm;
    }

    public function tieneMedidasMm(): bool
    {
        return $this->anchoMm !== null && $this->altoMm !== null;
    }

    /**
     * Retorna la representación formateada y sin ambigüedades de las dimensiones.
     * Si cuenta con medidas canónicas en mm, se muestra en milímetros enteros.
     * Si es un registro histórico sin mm, se preserva en metros o el texto original sin falsear unidades.
     */
    public function getTextoDimensiones(): string
    {
        if ($this->anchoMm !== null && $this->altoMm !== null) {
            return sprintf('%d × %d mm', $this->anchoMm, $this->altoMm);
        }

        if ($this->anchoNormalizado !== null && $this->altoNormalizado !== null) {
            return sprintf('%.2f × %.2f m', $this->anchoNormalizado, $this->altoNormalizado);
        }

        if (!empty($this->anchoOriginal) && !empty($this->altoOriginal)) {
            return trim($this->anchoOriginal) . ' × ' . trim($this->altoOriginal);
        }

        return '';
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
