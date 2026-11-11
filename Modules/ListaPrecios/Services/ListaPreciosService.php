<?php

declare(strict_types=1);

namespace App\Modules\ListaPrecios\Services;

use App\Modules\Articulos\Domain\Articulo;
use App\Modules\Articulos\Services\ArticulosService;
use App\Modules\ListaPrecios\Domain\HistorialPrecio;

/**
 * ListaPreciosService
 *
 * Servicio comercial de la Lista de Precios de MuranoV2.
 * Responsabilidad:
 * Vista y herramienta comercial sobre el maestro único de Artículos.
 * Lee de ArticulosService, edita directamente precioPublico y precioEmpresa en Articulo,
 * y consulta auditoría en HistorialPrecio.
 *
 * NO posee almacenamiento propio de ítems de catálogo ni entidad secundaria paralela.
 */
class ListaPreciosService
{
    private ArticulosService $articulosService;

    public function __construct(
        $firstParam = null,
        ?ArticulosService $articulosService = null
    ) {
        if ($firstParam instanceof ArticulosService) {
            $this->articulosService = $firstParam;
        } else {
            $this->articulosService = $articulosService ?? new ArticulosService();
        }
    }

    public function getArticulosService(): ArticulosService
    {
        return $this->articulosService;
    }

    /**
     * Listado principal para la vista comercial de Lista de Precios.
     *
     * @return array<int, Articulo>
     */
    public function listar(
        ?string $busqueda = null,
        ?string $filtroProveedor = null,
        ?string $filtroCategoria = null,
        string $filtroEstado = 'todos',
        ?string $filtroTipoItem = null
    ): array {
        return $this->articulosService->listar(
            busqueda: $busqueda,
            filtroProveedor: $filtroProveedor,
            filtroCategoria: $filtroCategoria,
            filtroEstado: $filtroEstado,
            filtroTipo: $filtroTipoItem
        );
    }

    public function obtenerPorId(string $id): ?Articulo
    {
        return $this->articulosService->obtenerPorId($id);
    }

    public function obtenerPorCodigo(string $codigo): ?Articulo
    {
        return $this->articulosService->obtenerPorCodigo($codigo);
    }

    public function buscarPorCodigo(string $codigo): ?Articulo
    {
        return $this->articulosService->obtenerPorCodigo($codigo);
    }

    /**
     * Búsqueda para Cotizador, Presupuestos y TPV de Ventas con discriminación de tarifa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscar(string $termino, int $limite = 20, ?string $tipoCliente = null): array
    {
        $articulos = $this->articulosService->buscar($termino, $limite);
        $esEmpresa = (mb_strtolower(trim((string)$tipoCliente)) === 'empresa');

        return array_map(function (array $art) use ($esEmpresa): array {
            $tarifa = $esEmpresa ? (float)$art['precio_empresa'] : (float)$art['precio_publico'];
            $art['precio'] = $tarifa;
            $art['precio_formateado'] = '$ ' . number_format($tarifa, 2, ',', '.');
            $art['tipo_item'] = $art['tipo_articulo'];
            $art['tipo_item_legible'] = $art['tipo_legible'];
            return $art;
        }, $articulos);
    }

    /**
     * Actualiza tarifas o atributos comerciales del artículo maestro.
     *
     * @param array<string, mixed> $datos
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function actualizar(string $id, array $datos, string $usuario = 'sistema'): array
    {
        return $this->articulosService->actualizar($id, $datos, $usuario);
    }

    /**
     * Actualización directa de tarifas comerciales.
     *
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function actualizarPrecios(
        string $id,
        float $precioPub,
        float $precioEmp,
        string $usuario = 'sistema',
        string $motivo = 'Actualización de tarifas'
    ): array {
        return $this->articulosService->actualizarPrecios($id, $precioPub, $precioEmp, $usuario, $motivo);
    }

    /**
     * Alias compatible para guardar precios unitarios.
     */
    public function guardarPrecios(
        string $articuloId,
        float $precioPublico,
        float $precioEmpresa,
        string $usuario = 'sistema',
        string $motivo = 'Actualización de tarifa'
    ): bool {
        $res = $this->articulosService->actualizarPrecios($articuloId, $precioPublico, $precioEmpresa, $usuario, $motivo);
        return (bool)($res['ok'] ?? false);
    }

    /**
     * Creación redirigida al maestro de artículos.
     *
     * @param array<string, mixed> $datos
     * @return array{ok: bool, mensaje: string, articulo?: Articulo}
     */
    public function crear(array $datos, string $usuario = 'sistema'): array
    {
        $res = $this->articulosService->crear($datos, $usuario);
        if ($res['ok'] && isset($res['articulo'])) {
            $res['item'] = $res['articulo'];
        }
        return $res;
    }

    public function toggleEstado(string $id, string $usuario = 'sistema'): array
    {
        return $this->articulosService->toggleEstado($id, $usuario);
    }

    public function eliminar(string $id, string $usuario = 'sistema'): array
    {
        return $this->articulosService->eliminar($id, $usuario);
    }

    /**
     * Retorna el historial de tarifas de un artículo.
     *
     * @return array<int, HistorialPrecio>
     */
    public function obtenerHistorial(string $articuloId): array
    {
        return $this->articulosService->obtenerHistorialPrecios($articuloId);
    }

    public function obtenerCategorias(): array
    {
        return $this->articulosService->obtenerCategorias();
    }

    public function obtenerProveedores(): array
    {
        return $this->articulosService->obtenerProveedores();
    }

    public function obtenerMetricas(): array
    {
        return $this->articulosService->obtenerMetricas();
    }

    /**
     * Genera la planilla CSV de la Lista de Precios con columnas comerciales y técnicas.
     */
    public function generarCsvExportacion(
        ?string $busqueda = null,
        ?string $proveedor = null,
        ?string $categoria = null,
        string $estado = 'todos',
        ?string $tipo = null
    ): string {
        $articulos = $this->listar(
            busqueda: $busqueda,
            filtroProveedor: $proveedor,
            filtroCategoria: $categoria,
            filtroEstado: $estado,
            filtroTipoItem: $tipo
        );

        $fp = fopen('php://memory', 'r+');
        if ($fp === false) {
            return '';
        }

        // BOM UTF-8 para compatibilidad Excel
        fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($fp, [
            'Código',
            'Descripción',
            'Tipo',
            'Unidad',
            'Precio Público',
            'Precio Empresa',
            'Categoría',
            'Proveedor',
            'Línea',
            'Largo (m)',
            'Peso (kg/m)',
            'Estado',
        ], ';', '"', '');

        foreach ($articulos as $art) {
            fputcsv($fp, [
                $art->codigo,
                $art->descripcion,
                $art->getTipoArticuloLegible(),
                $art->unidad,
                number_format($art->precioPublico, 2, '.', ''),
                number_format($art->precioEmpresa, 2, '.', ''),
                $art->getEtiquetaCategoria(),
                $art->getProveedorLegible(),
                $art->linea ?? '',
                $art->largo !== null ? number_format($art->largo, 2, '.', '') : '',
                $art->peso !== null ? number_format($art->peso, 3, '.', '') : '',
                $art->activo ? 'Activo' : 'Inactivo',
            ], ';', '"', '');
        }

        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $csv !== false ? $csv : '';
    }
}
