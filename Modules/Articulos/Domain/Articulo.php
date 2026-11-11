<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Domain;

/**
 * Entidad Artículo
 *
 * Fuente maestra única de verdad para la identidad, especificaciones
 * técnicas y tarifas comerciales de todos los conceptos de MuranoV2
 * (materiales, insumos, productos terminados y servicios).
 */
class Articulo implements \JsonSerializable
{
    public const TIPO_MATERIAL_INSUMO     = 'material_insumo';
    public const TIPO_PRODUCTO_TERMINADO  = 'producto_terminado';
    public const TIPO_SERVICIO            = 'servicio';

    public const TIPOS_VALIDOS = [
        self::TIPO_MATERIAL_INSUMO    => 'Material / Insumo',
        self::TIPO_PRODUCTO_TERMINADO => 'Producto Terminado',
        self::TIPO_SERVICIO           => 'Servicio',
    ];

    public float $precio; // Retrocompatibilidad
    public ?string $categoria = null; // Nombre de categoría para retrocompatibilidad
    public ?string $codigoCategoria = null; // Código categoría para retrocompatibilidad
    public ?string $legacyId = null;
    public ?string $legacySource = null;

    public function __construct(
        public string $id,
        public string $codigo,
        public string $descripcion,
        public string $tipoArticulo = self::TIPO_MATERIAL_INSUMO,
        public float $precioPublico = 0.0,
        public float $precioEmpresa = 0.0,
        public ?string $categoriaId = null,
        public ?string $proveedor = null,
        public string $unidad = 'u',
        public ?string $linea = null,
        public ?float $largo = null,
        public ?float $ancho = null,
        public ?float $peso = null,
        public ?string $detalleTecnico = null,
        public bool $vendible = true,
        public bool $controlaStock = true,
        public bool $activo = true,
        public ?string $nombre = null,
        public ?string $sku = null,
        public ?string $codigoBarras = null,
        public ?string $imagenPrincipal = null,
        public float $costo = 0.0,
        public string $actualizadoEl = '',
        public string $actualizadoPor = 'sistema',
        public string $createdAt = '',
        public string $updatedAt = '',
        ?string $categoria = null,
        ?string $codigoCategoria = null,
        ?string $categoriaNombreLegacy = null,
        ?string $codigoCategoriaLegacy = null
    ) {
        $this->tipoArticulo = self::normalizarTipo($this->tipoArticulo);
        $this->precioPublico = round($this->precioPublico, 2);
        $this->precioEmpresa = round($this->precioEmpresa > 0.0 ? $this->precioEmpresa : $this->precioPublico, 2);
        $this->precio = $this->precioPublico;
        $this->costo = round($this->costo, 2);
        $this->categoria = $categoria ?? $categoriaNombreLegacy;
        $this->codigoCategoria = $codigoCategoria ?? $codigoCategoriaLegacy;

        if ($this->nombre === null || trim($this->nombre) === '') {
            $this->nombre = $this->descripcion;
        }
        if ($this->descripcion === '' && $this->nombre !== '') {
            $this->descripcion = $this->nombre;
        }

        if ($this->actualizadoEl === '') {
            $this->actualizadoEl = date('Y-m-d H:i:s');
        }
        if ($this->createdAt === '') {
            $this->createdAt = $this->actualizadoEl;
        }
        if ($this->updatedAt === '') {
            $this->updatedAt = $this->actualizadoEl;
        }
    }

    public static function normalizarTipo(string $tipo): string
    {
        $limpio = mb_strtolower(trim($tipo));
        return match ($limpio) {
            'material', 'material_insumo', 'insumo'             => self::TIPO_MATERIAL_INSUMO,
            'producto', 'producto_terminado', 'terminado'        => self::TIPO_PRODUCTO_TERMINADO,
            'servicio', 'serv'                                   => self::TIPO_SERVICIO,
            default                                              => self::TIPO_MATERIAL_INSUMO,
        };
    }

    public static function crear(
        string $codigo,
        string $descripcion,
        string $tipoArticulo = self::TIPO_MATERIAL_INSUMO,
        float $precioPublico = 0.0,
        float $precioEmpresa = 0.0,
        ?string $categoriaId = null,
        ?string $proveedor = null,
        string $unidad = 'u',
        ?string $linea = null,
        ?float $largo = null,
        ?float $ancho = null,
        ?float $peso = null,
        ?string $detalleTecnico = null,
        ?bool $vendible = null,
        ?bool $controlaStock = null,
        bool $activo = true,
        ?string $nombre = null,
        ?string $sku = null,
        ?string $codigoBarras = null,
        ?string $imagenPrincipal = null,
        float $costo = 0.0,
        ?string $actualizadoPor = null,
        ?string $id = null,
        ?string $categoria = null,
        ?string $codigoCategoria = null,
        ?string $categoriaNombreLegacy = null,
        ?string $codigoCategoriaLegacy = null
    ): self {
        $cod = trim($codigo);
        if ($cod === '') {
            throw new \InvalidArgumentException('El código del artículo es obligatorio.');
        }

        $nom = trim((string)($nombre ?? $descripcion));
        $desc = trim($descripcion);
        if ($nom === '' && $desc === '') {
            throw new \InvalidArgumentException('El nombre o descripción del artículo es obligatorio.');
        }
        if ($nom === '') {
            $nom = $desc;
        }
        if ($desc === '') {
            $desc = $nom;
        }

        $tipoNorm = self::normalizarTipo($tipoArticulo);
        $esVendible = $vendible ?? true;
        $esControlaStock = $controlaStock ?? ($tipoNorm !== self::TIPO_SERVICIO);

        $artId = $id !== null && trim($id) !== ''
            ? trim($id)
            : ('art_' . bin2hex(random_bytes(5)));

        $pub = round($precioPublico, 2);
        $emp = round($precioEmpresa > 0.0 ? $precioEmpresa : $pub, 2);
        $now = date('Y-m-d H:i:s');

        return new self(
            id: $artId,
            codigo: $cod,
            descripcion: $desc,
            tipoArticulo: $tipoNorm,
            precioPublico: $pub,
            precioEmpresa: $emp,
            categoriaId: self::normalizarOpcional($categoriaId),
            proveedor: self::normalizarOpcional($proveedor),
            unidad: trim($unidad) !== '' ? trim($unidad) : 'u',
            linea: self::normalizarOpcional($linea),
            largo: $largo !== null && $largo > 0 ? round($largo, 4) : null,
            ancho: $ancho !== null && $ancho > 0 ? round($ancho, 4) : null,
            peso: $peso !== null && $peso > 0 ? round($peso, 4) : null,
            detalleTecnico: self::normalizarOpcional($detalleTecnico),
            vendible: $esVendible,
            controlaStock: $esControlaStock,
            activo: $activo,
            nombre: $nom,
            sku: self::normalizarOpcional($sku),
            codigoBarras: self::normalizarOpcional($codigoBarras),
            imagenPrincipal: self::normalizarOpcional($imagenPrincipal),
            costo: round($costo, 2),
            actualizadoEl: $now,
            actualizadoPor: $actualizadoPor !== null && trim($actualizadoPor) !== '' ? trim($actualizadoPor) : 'sistema',
            createdAt: $now,
            updatedAt: $now,
            categoria: self::normalizarOpcional($categoria ?? $categoriaNombreLegacy),
            codigoCategoria: self::normalizarOpcional($codigoCategoria ?? $codigoCategoriaLegacy),
            categoriaNombreLegacy: self::normalizarOpcional($categoriaNombreLegacy),
            codigoCategoriaLegacy: self::normalizarOpcional($codigoCategoriaLegacy)
        );
    }

    public function getTipoArticuloLegible(): string
    {
        return self::TIPOS_VALIDOS[$this->tipoArticulo] ?? ucfirst($this->tipoArticulo);
    }

    public function tieneDatosTecnicos(): bool
    {
        return $this->linea !== null || $this->largo !== null || $this->ancho !== null || $this->peso !== null || $this->detalleTecnico !== null;
    }

    public function getDetalleTecnicoLegible(): string
    {
        $partes = [];
        if ($this->linea !== null && $this->linea !== '') {
            $partes[] = 'Línea ' . $this->linea;
        }
        if ($this->largo !== null && $this->ancho !== null) {
            $lMm = floor($this->largo * 1000) == $this->largo * 1000 ? (int)($this->largo * 1000) : round($this->largo * 1000, 2);
            $aMm = floor($this->ancho * 1000) == $this->ancho * 1000 ? (int)($this->ancho * 1000) : round($this->ancho * 1000, 2);
            $partes[] = $lMm . ' × ' . $aMm . ' mm';
        } elseif ($this->largo !== null) {
            $lMm = floor($this->largo * 1000) == $this->largo * 1000 ? (int)($this->largo * 1000) : round($this->largo * 1000, 2);
            $partes[] = $lMm . ' mm';
        } elseif ($this->ancho !== null) {
            $aMm = floor($this->ancho * 1000) == $this->ancho * 1000 ? (int)($this->ancho * 1000) : round($this->ancho * 1000, 2);
            $partes[] = $aMm . ' mm';
        }
        if ($this->peso !== null) {
            $sufijo = ($this->linea !== null && $this->linea !== '') ? ' kg/m' : ' kg';
            $partes[] = number_format($this->peso, 3, ',', '.') . $sufijo;
        }
        if (!empty($this->unidad) && $this->unidad !== 'u') {
            $partes[] = $this->unidad;
        }
        return !empty($partes) ? implode(' · ', $partes) : '—';
    }

    public function getLargoMm(): ?float
    {
        return $this->largo !== null ? round($this->largo * 1000.0, 2) : null;
    }

    public function getAnchoMm(): ?float
    {
        return $this->ancho !== null ? round($this->ancho * 1000.0, 2) : null;
    }

    public function getPrecioPublicoFormateado(): string
    {
        return '$ ' . number_format($this->precioPublico, 2, ',', '.');
    }

    public function getPrecioEmpresaFormateado(): string
    {
        return '$ ' . number_format($this->precioEmpresa, 2, ',', '.');
    }

    public function getPrecioFormateado(): string
    {
        return $this->getPrecioPublicoFormateado();
    }

    public function getFechaActualizacionFormateada(): string
    {
        if (empty($this->actualizadoEl)) {
            return '—';
        }
        return date('d/m/Y H:i', strtotime($this->actualizadoEl));
    }

    public function getEtiquetaCategoria(): string
    {
        if ($this->codigoCategoria !== null && $this->categoria !== null) {
            return $this->codigoCategoria . ' — ' . $this->categoria;
        }
        if (!empty($this->categoria)) {
            return $this->categoria;
        }
        if ($this->codigoCategoria !== null) {
            return 'Cat. ' . $this->codigoCategoria;
        }
        return '—';
    }

    public function getProveedorLegible(): string
    {
        return $this->proveedor !== null && trim($this->proveedor) !== '' ? $this->proveedor : 'Sin proveedor';
    }

    public function getTipoItemLegible(): string
    {
        return $this->getTipoArticuloLegible();
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'tipoItem' => match ($this->tipoArticulo) {
                self::TIPO_PRODUCTO_TERMINADO => 'producto',
                self::TIPO_SERVICIO => 'servicio',
                default => 'material',
            },
            'detalle' => $this->detalleTecnico,
            'articuloId', 'itemId' => $this->id,
            default => null,
        };
    }

    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'articulo_id'      => $this->id,
            'codigo'           => $this->codigo,
            'sku'              => $this->sku,
            'codigo_barras'    => $this->codigoBarras,
            'nombre'           => $this->nombre ?? $this->descripcion,
            'descripcion'      => $this->descripcion,
            'imagen_principal' => $this->imagenPrincipal,
            'categoria_id'     => $this->categoriaId,
            'categoria'        => $this->categoria, // compatibilidad
            'codigo_categoria' => $this->codigoCategoria, // compatibilidad
            'tipo_articulo'    => $this->tipoArticulo,
            'tipo_item'        => $this->tipoArticulo, // compatibilidad
            'tipo_legible'     => $this->getTipoArticuloLegible(),
            'proveedor'        => $this->proveedor,
            'costo'            => $this->costo,
            'precio_publico'   => $this->precioPublico,
            'precio_empresa'   => $this->precioEmpresa,
            'precio'           => $this->precioPublico, // compatibilidad
            'unidad'           => $this->unidad,
            'linea'            => $this->linea,
            'largo'            => $this->largo,
            'ancho'            => $this->ancho,
            'peso'             => $this->peso,
            'detalle_tecnico'  => $this->detalleTecnico,
            'vendible'         => $this->vendible,
            'controla_stock'   => $this->controlaStock,
            'activo'           => $this->activo,
            'actualizado_el'   => $this->actualizadoEl,
            'actualizado_por'  => $this->actualizadoPor,
            'created_at'       => $this->createdAt,
            'updated_at'       => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function fromArray(array $data): self
    {
        $tipoRaw = (string)($data['tipo_articulo'] ?? $data['tipo_item'] ?? '');
        $tipoNorm = self::normalizarTipo($tipoRaw);

        $largo = isset($data['largo']) && $data['largo'] !== null && $data['largo'] !== '' ? (float)$data['largo'] : null;
        $ancho = isset($data['ancho']) && $data['ancho'] !== null && $data['ancho'] !== '' ? (float)$data['ancho'] : null;
        $peso = isset($data['peso']) && $data['peso'] !== null && $data['peso'] !== '' ? (float)$data['peso'] : null;

        $id = (string)($data['id'] ?? $data['articulo_id'] ?? $data['item_id'] ?? ('art_' . bin2hex(random_bytes(5))));

        $precioPub = (float)($data['precio_publico'] ?? $data['precio'] ?? 0.0);
        $precioEmp = isset($data['precio_empresa']) && $data['precio_empresa'] !== ''
            ? (float)$data['precio_empresa']
            : $precioPub;

        $costo = isset($data['costo']) ? (float)$data['costo'] : 0.0;

        $vendible = isset($data['vendible']) ? (bool)$data['vendible'] : true;
        $controlaStock = isset($data['controla_stock'])
            ? (bool)$data['controla_stock']
            : ($tipoNorm !== self::TIPO_SERVICIO);

        $nombre = self::normalizarOpcional($data['nombre'] ?? null);
        $descripcion = (string)($data['descripcion'] ?? $nombre ?? '');
        if ($nombre === null) {
            $nombre = $descripcion;
        }

        return new self(
            id: $id,
            codigo: (string)($data['codigo'] ?? ''),
            descripcion: $descripcion,
            tipoArticulo: $tipoNorm,
            precioPublico: $precioPub,
            precioEmpresa: $precioEmp,
            categoriaId: self::normalizarOpcional($data['categoria_id'] ?? null),
            proveedor: self::normalizarOpcional($data['proveedor'] ?? null),
            unidad: isset($data['unidad']) && trim((string)$data['unidad']) !== '' ? trim((string)$data['unidad']) : 'u',
            linea: self::normalizarOpcional($data['linea'] ?? null),
            largo: $largo !== null && $largo > 0 ? round($largo, 4) : null,
            ancho: $ancho !== null && $ancho > 0 ? round($ancho, 4) : null,
            peso: $peso !== null && $peso > 0 ? round($peso, 4) : null,
            detalleTecnico: self::normalizarOpcional($data['detalle_tecnico'] ?? $data['detalle'] ?? null),
            vendible: $vendible,
            controlaStock: $controlaStock,
            activo: (bool)($data['activo'] ?? true),
            nombre: $nombre,
            sku: self::normalizarOpcional($data['sku'] ?? null),
            codigoBarras: self::normalizarOpcional($data['codigo_barras'] ?? null),
            imagenPrincipal: self::normalizarOpcional($data['imagen_principal'] ?? null),
            costo: $costo,
            actualizadoEl: (string)($data['actualizado_el'] ?? date('Y-m-d H:i:s')),
            actualizadoPor: (string)($data['actualizado_por'] ?? 'sistema'),
            createdAt: (string)($data['created_at'] ?? $data['actualizado_el'] ?? date('Y-m-d H:i:s')),
            updatedAt: (string)($data['updated_at'] ?? $data['actualizado_el'] ?? date('Y-m-d H:i:s')),
            categoria: self::normalizarOpcional($data['categoria'] ?? null),
            codigoCategoria: self::normalizarOpcional($data['codigo_categoria'] ?? null),
            categoriaNombreLegacy: self::normalizarOpcional($data['categoria'] ?? null),
            codigoCategoriaLegacy: self::normalizarOpcional($data['codigo_categoria'] ?? null)
        );
    }

    private static function normalizarOpcional(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $cadena = trim((string)$valor);
        return $cadena === '' ? null : $cadena;
    }
}
