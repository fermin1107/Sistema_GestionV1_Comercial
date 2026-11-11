<?php
declare(strict_types=1);

/**
 * Componente / Partial Único: Modal de Alta y Edición de Artículo Maestro
 *
 * Utilizado de manera unificada por /articulos.
 *
 * Reglas de arquitectura:
 * - Una única entidad maestra: Articulo.
 * - Capacidades independientes: vendible, controla_stock, activo.
 * - Una única fuente de verdad para tarifas: Precio Público y Precio Empresa.
 * - Categoría seleccionable desde entidad CategoriaArticulo con acceso directo a administración.
 * - Stock actual es estrictamente de solo lectura; la carga de stock inicial solo se ofrece al crear.
 */
$redirectActual = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/articulos', ENT_QUOTES);
$catService = new \App\Modules\Articulos\Services\CategoriaService();
$categoriasDisponibles = $catService->listar(false);
?>

<style>
/* ESTILOS DEL MODAL UNIFICADO DE ARTÍCULO */
.articulos-modal-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.articulos-modal-backdrop.active {
    display: flex !important;
}
.articulos-modal-card {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 760px;
    max-height: 92vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    border: 1px solid #e2e8f0;
}
#formArticulo {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
    overflow: hidden;
    margin: 0;
}
.articulos-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
    background: #ffffff;
}
.articulos-modal-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
}
.articulos-modal-close {
    background: none;
    border: none;
    font-size: 18px;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
    padding: 6px;
    border-radius: 6px;
    transition: all 0.15s;
}
.articulos-modal-close:hover {
    color: #0f172a;
    background-color: #f1f5f9;
}
.articulos-modal-body {
    padding: 20px 24px;
    overflow-y: auto;
    overflow-x: hidden !important;
    flex: 1;
    min-height: 0;
    box-sizing: border-box;
}
.articulos-modal-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    padding: 16px 24px;
    border-top: 1px solid #e2e8f0;
    flex-shrink: 0;
    background: #f8fafc;
}
.section-block {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 16px;
}
.section-title {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.field-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}
.field-grid-3 {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 12px;
}
.field-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.field-label {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}
.field-input {
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13.5px;
    color: #0f172a;
    background: #ffffff;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.field-input:focus {
    border-color: var(--brand-primary, #d97706);
    box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.15);
}
.field-input.mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.field-input[readonly] {
    background: #f1f5f9;
    color: #64748b;
    cursor: not-allowed;
}
.checkbox-card {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    padding: 8px 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}
.checkbox-card input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: var(--brand-primary, #d97706);
}
</style>

<div id="modalArticulo" class="articulos-modal-backdrop">
    <div class="articulos-modal-card">
        <div class="articulos-modal-header">
            <h3 id="modalArticuloTitulo">Nuevo Artículo</h3>
            <button type="button" id="btnCerrarModal" class="articulos-modal-close" onclick="cerrarModalArticulo()">✕</button>
        </div>

        <form id="formArticulo" method="POST" action="<?= url('/articulos/guardar') ?>" enctype="multipart/form-data">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" id="artId" name="id" value="">
            <input type="hidden" id="artRedirectTo" name="redirect_to" value="<?= $redirectActual ?>">

            <div class="articulos-modal-body">
                <!-- BLOQUE VISUAL: IMAGEN DEL ARTÍCULO -->
                <div class="section-block" style="display: flex; align-items: center; gap: 20px; padding: 16px; background: #fbfcfe;">
                    <div style="position: relative; width: 92px; height: 92px; border-radius: 10px; border: 2px dashed #cbd5e1; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;" id="artImgPreviewContainer">
                        <img id="artImgPreview" src="" alt="Preview" style="display: none; width: 100%; height: 100%; object-fit: cover;">
                        <div id="artImgPlaceholder" style="display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8; font-size: 11px; text-align: center; gap: 4px;">
                            <svg style="width: 26px; height: 26px;" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Sin imagen</span>
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <div class="section-title" style="margin-bottom: 4px;">
                            <span>Imagen del Artículo</span>
                        </div>
                        <p style="font-size: 12.5px; color: #64748b; margin: 0 0 10px 0;">
                            Formatos: JPG, JPEG, PNG, WEBP (máx. 5MB).
                        </p>
                        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <input type="file" id="artInputFile" name="imagen" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display: none;" onchange="alSeleccionarImagen(event)">
                            <input type="hidden" id="artImagenPrincipal" name="imagen_principal" value="">
                            <input type="hidden" id="artEliminarImagen" name="eliminar_imagen" value="0">

                            <button type="button" id="btnSeleccionarImg" class="btn btn-secondary" style="font-size: 12.5px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;" onclick="document.getElementById('artInputFile').click()">
                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span id="txtBtnSeleccionarImg">Seleccionar imagen</span>
                            </button>
                            <button type="button" id="btnQuitarImg" class="btn btn-outline" style="font-size: 12.5px; padding: 6px 12px; color: #dc2626; border-color: #fecaca; display: none; align-items: center; gap: 6px;" onclick="alQuitarImagen()">
                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Quitar imagen</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 1. IDENTIFICACIÓN Y CLASIFICACIÓN -->
                <div class="section-block">
                    <div class="section-title">
                        <span>1. Identificación y Clasificación</span>
                    </div>

                    <div class="field-grid-3" style="margin-bottom: 12px;">
                        <div class="field-group">
                            <label class="field-label" for="artCodigo">Código *</label>
                            <input type="text" id="artCodigo" name="codigo" class="field-input mono" placeholder="Ej: SIL-001" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artSku">SKU</label>
                            <input type="text" id="artSku" name="sku" class="field-input mono" placeholder="Opcional">
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artCodigoBarras">Cód. Barras</label>
                            <input type="text" id="artCodigoBarras" name="codigo_barras" class="field-input mono" placeholder="EAN-13 / UPC">
                        </div>
                    </div>

                    <div class="field-group" style="margin-bottom: 12px;">
                        <label class="field-label" for="artNombre">Nombre / Descripción Comercial *</label>
                        <input type="text" id="artNombre" name="nombre" class="field-input" placeholder="Ej: Silicona neutra transparente Siloc 280ml" required>
                    </div>

                    <div class="field-grid-3">
                        <div class="field-group">
                            <label class="field-label" for="artCategoriaId">
                                Categoría
                                <a href="<?= url('/articulos/categorias') ?>" target="_blank" style="font-weight: 500; font-size: 11px; color: var(--brand-primary, #d97706); text-decoration: none; margin-left: 6px;">[Gestionar]</a>
                            </label>
                            <select id="artCategoriaId" name="categoria_id" class="field-input">
                                <option value="">-- Sin categoría --</option>
                                <?php foreach ($categoriasDisponibles as $c): ?>
                                    <option value="<?= htmlspecialchars($c->id) ?>" data-activa="<?= $c->activo ? '1' : '0' ?>">
                                        <?= htmlspecialchars($c->nombre) ?><?= !$c->activo ? ' (Inactiva)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field-group">
                            <label class="field-label" for="artTipoArticulo">Tipo de Artículo *</label>
                            <select id="artTipoArticulo" name="tipo_articulo" class="field-input" onchange="alCambiarTipoArticulo()" required>
                                <option value="material_insumo">Material / Insumo (Taller)</option>
                                <option value="producto_terminado">Producto Terminado (Abertura / Vidrio)</option>
                                <option value="servicio">Servicio (Flete / Colocación / Mano obra)</option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label class="field-label" for="artProveedor">Proveedor</label>
                            <input type="text" id="artProveedor" name="proveedor" class="field-input" placeholder="Ej: Aluar, Siloc">
                        </div>
                    </div>
                </div>

                <!-- 2. DATOS COMERCIALES Y TARIFAS -->
                <div class="section-block" style="background: #fbfcfe; border-color: #cbd5e1;">
                    <div class="section-title">
                        <span style="color: #0f172a;">2. <?= \App\Core\Auth\Auth::isAdmin() ? 'Esquema de Costo y Tarifas Comerciales (sin IVA)' : 'Tarifas Comerciales (sin IVA)' ?></span>
                    </div>

                    <div class="<?= \App\Core\Auth\Auth::isAdmin() ? 'field-grid-3' : 'field-grid-2' ?>">
                        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                        <div class="field-group">
                            <label class="field-label" for="artCosto">Costo de Reposición ($)</label>
                            <input type="text" inputmode="decimal" id="artCosto" name="costo" class="field-input mono money-editable-articulo" placeholder="$ 0">
                        </div>
                        <?php endif; ?>
                        <div class="field-group">
                            <label class="field-label" for="artPrecioPublico" style="color: #0f172a;">Precio Público ($) *</label>
                            <input type="text" inputmode="decimal" id="artPrecioPublico" name="precio_publico" class="field-input mono money-editable-articulo" placeholder="$ 0" required>
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artPrecioEmpresa" style="color: #059669;">Precio Empresa ($) *</label>
                            <input type="text" inputmode="decimal" id="artPrecioEmpresa" name="precio_empresa" class="field-input mono money-editable-articulo" placeholder="$ 0" required>
                        </div>
                    </div>
                </div>

                <!-- 3. STOCK Y PAÑOL -->
                <div class="section-block">
                    <div class="section-title">
                        <span>3. Inventario Físico (Pañol / Stock)</span>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label class="checkbox-card" style="background: #ffffff;">
                            <input type="checkbox" id="artControlaStock" name="controla_stock" value="1" checked onchange="alCambiarControlaStock()">
                            <span>Controla existencias físicas de Stock (Pañol)</span>
                        </label>
                    </div>

                    <div id="contenedorCamposStock" class="field-grid-3" style="margin-bottom: 12px;">
                        <div class="field-group">
                            <label class="field-label" for="artStockActual">Stock Actual (Solo lectura)</label>
                            <input type="text" id="artStockActual" class="field-input mono" value="0.00" readonly>
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artStockMinimo">Stock Mínimo</label>
                            <input type="number" step="0.01" min="0" id="artStockMinimo" name="stock_minimo" class="field-input mono" placeholder="0.00">
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artUbicacion">Ubicación física</label>
                            <input type="text" id="artUbicacion" name="ubicacion" class="field-input" placeholder="Ej: Estante B3">
                        </div>
                    </div>

                    <!-- Solo visible en Creación para carga inicial con movimiento Kardex -->
                    <div id="bloqueStockInicial" style="display: none; background: #fefce8; border: 1px dashed #ca8a04; border-radius: 8px; padding: 12px;">
                        <div class="field-group">
                            <label class="field-label" for="artStockInicial" style="color: #854d0e;">Cargar Stock Inicial (Genera movimiento inicial de Kardex)</label>
                            <input type="number" step="0.01" min="0" id="artStockInicial" name="stock_inicial" class="field-input mono" placeholder="0.00">
                            <span style="font-size: 11px; color: #a16207;">Disponible únicamente durante el alta del artículo. Posteriores ajustes se gestionan en Stock.</span>
                        </div>
                    </div>

                    <!-- Bloque de Stock en Edición: visor y operaciones -->
                    <div id="bloqueOperacionesStock" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-top: 10px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Existencias actuales</span>
                                <div style="display: flex; align-items: baseline; gap: 6px; margin-top: 2px;">
                                    <span id="txtStockActualBadge" style="font-size: 22px; font-weight: 800; color: #0f172a; font-family: monospace;">0.00</span>
                                    <span id="txtUnidadStockBadge" style="font-size: 13px; font-weight: 700; color: #64748b;">u</span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;" onclick="abrirModalIngresoStock()">
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    <span>+ Ingresar stock</span>
                                </button>
                                <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;" onclick="abrirModalAjusteStock()">
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Ajustar stock</span>
                                </button>
                                <button type="button" class="btn btn-outline" style="font-size: 12px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;" onclick="verKardexArticulo()">
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Ver Kardex</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. ESPECIFICACIONES TÉCNICAS -->
                <div class="section-block">
                    <div class="section-title">
                        <span>4. Especificaciones Técnicas (Opcional)</span>
                    </div>

                    <div class="field-grid-3" style="margin-bottom: 12px;">
                        <div class="field-group">
                            <label class="field-label" for="artUnidad">Unidad de Medida</label>
                            <input type="text" id="artUnidad" name="unidad" class="field-input" placeholder="u, m, barra, tubo">
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artLinea">Línea de Carpintería</label>
                            <input type="text" id="artLinea" name="linea" class="field-input" placeholder="Módena, A30, Herrero">
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artPeso">Peso nominal (kg)</label>
                            <input type="number" step="0.001" min="0" id="artPeso" name="peso" class="field-input mono" placeholder="0.000">
                        </div>
                    </div>

                    <div class="field-grid-2" style="margin-bottom: 12px;">
                        <div class="field-group">
                            <label class="field-label" for="artLargo">Largo comercial (mm)</label>
                            <input type="number" step="any" min="0" id="artLargo" name="largo" class="field-input mono" placeholder="Ej: 6000">
                        </div>
                        <div class="field-group">
                            <label class="field-label" for="artAncho">Ancho comercial (mm)</label>
                            <input type="number" step="any" min="0" id="artAncho" name="ancho" class="field-input mono" placeholder="Ej: 2440">
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="artDetalleTecnico">Detalle Técnico / Especificaciones</label>
                        <textarea id="artDetalleTecnico" name="detalle_tecnico" class="field-input" rows="2" placeholder="Detalles de perfil, aleación, cristal, etc."></textarea>
                    </div>
                </div>

                <!-- 5. OPERACIÓN Y ESTADO -->
                <div class="section-block" style="margin-bottom: 0;">
                    <div class="section-title">
                        <span>5. Capacidades Operativas</span>
                    </div>

                    <div class="field-grid-2">
                        <label class="checkbox-card">
                            <input type="checkbox" id="artVendible" name="vendible" value="1" checked>
                            <span>Vendible (Cotizador y Ventas TPV)</span>
                        </label>
                        <label class="checkbox-card">
                            <input type="checkbox" id="artActivo" name="activo" value="1" checked>
                            <span>Artículo Activo en Catálogo</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="articulos-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalArticulo()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarArticulo">Guardar Artículo</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DE INGRESO DE STOCK -->
<div id="modalIngresoStock" class="articulos-modal-backdrop" style="z-index: 100001;">
    <div class="articulos-modal-card" style="max-width: 480px;">
        <div class="articulos-modal-header">
            <h3>INGRESO DE STOCK</h3>
            <button type="button" class="articulos-modal-close" onclick="cerrarModalIngresoStock()">✕</button>
        </div>
        <form id="formIngresoStock" onsubmit="ejecutarIngresoStock(event)">
            <input type="hidden" id="ingresoArtId" name="articulo_id" value="">
            <div class="articulos-modal-body" style="padding: 20px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 16px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Artículo</div>
                    <div id="ingresoArtNombre" style="font-weight: 800; font-size: 14px; color: #0f172a; margin-top: 2px;"></div>
                    <div style="font-size: 12.5px; color: #475569; margin-top: 4px;">
                        Stock actual: <strong id="ingresoStockActual" style="font-family: monospace;">0.00</strong> <span id="ingresoUnidad">u</span>
                    </div>
                </div>

                <div class="field-group" style="margin-bottom: 14px;">
                    <label class="field-label" for="ingresoCantidad">Cantidad a ingresar *</label>
                    <input type="number" min="0.0001" step="any" id="ingresoCantidad" name="cantidad" class="field-input mono" placeholder="0.00" required>
                </div>

                <div class="field-group" style="margin-bottom: 14px;">
                    <label class="field-label" for="ingresoMotivo">Motivo *</label>
                    <select id="ingresoMotivo" name="motivo" class="field-input">
                        <option value="Ingreso manual">Ingreso manual</option>
                        <option value="Compra / Recepción rápida">Compra / Recepción rápida</option>
                        <option value="Devolución de taller / obra">Devolución de taller / obra</option>
                        <option value="Recepción de proveedor">Recepción de proveedor</option>
                    </select>
                </div>

                <div class="field-group">
                    <label class="field-label" for="ingresoObservacion">Observación</label>
                    <input type="text" id="ingresoObservacion" name="observacion" class="field-input" placeholder="Detalle adicional opcional">
                </div>
            </div>
            <div class="articulos-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalIngresoStock()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnConfirmarIngreso">Registrar ingreso</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DE AJUSTE DE STOCK -->
<div id="modalAjusteStock" class="articulos-modal-backdrop" style="z-index: 100001;">
    <div class="articulos-modal-card" style="max-width: 480px;">
        <div class="articulos-modal-header">
            <h3>AJUSTAR STOCK</h3>
            <button type="button" class="articulos-modal-close" onclick="cerrarModalAjusteStock()">✕</button>
        </div>
        <form id="formAjusteStock" onsubmit="ejecutarAjusteStock(event)">
            <input type="hidden" id="ajusteArtId" name="articulo_id" value="">
            <div class="articulos-modal-body" style="padding: 20px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 16px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Artículo</div>
                    <div id="ajusteArtNombre" style="font-weight: 800; font-size: 14px; color: #0f172a; margin-top: 2px;"></div>
                    <div style="font-size: 12.5px; color: #475569; margin-top: 4px;">
                        Stock sistema: <strong id="ajusteStockSistema" style="font-family: monospace;">0.00</strong> <span id="ajusteUnidad">u</span>
                    </div>
                </div>

                <div class="field-group" style="margin-bottom: 14px;">
                    <label class="field-label" for="ajusteStockFisico">Stock físico contado *</label>
                    <input type="number" step="0.01" min="0" id="ajusteStockFisico" name="stock_fisico" class="field-input mono" placeholder="0.00" required oninput="calcularDiferenciaAjuste()">
                </div>

                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; font-weight: 700; color: #1e40af;">Diferencia calculada:</span>
                    <span id="ajusteDiferencia" style="font-size: 14px; font-weight: 800; font-family: monospace; color: #1e40af;">0.00</span>
                </div>

                <div class="field-group" style="margin-bottom: 14px;">
                    <label class="field-label" for="ajusteMotivo">Motivo obligatorio *</label>
                    <input type="text" id="ajusteMotivo" name="motivo" class="field-input" placeholder="Ej: Rotura / diferencia inventario, Merma" required>
                </div>

                <div class="field-group">
                    <label class="field-label" for="ajusteObservacion">Observación</label>
                    <input type="text" id="ajusteObservacion" name="observacion" class="field-input" placeholder="Comentarios del conteo físico">
                </div>
            </div>
            <div class="articulos-modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalAjusteStock()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnConfirmarAjuste">Registrar ajuste</button>
            </div>
        </form>
    </div>
</div>

<script>
// Utilidades de formato monetario argentino (White-Label)
function formatMoneyArticulo(num) {
    if (num === null || num === undefined || num === '') return '$ 0';
    const n = typeof num === 'number' ? num : parseMoneyArticulo(num);
    if (isNaN(n)) return '$ 0';
    const isInt = Math.abs(n - Math.round(n)) < 0.001;
    const decimals = isInt ? 0 : 2;
    return '$ ' + n.toLocaleString('es-AR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function parseMoneyArticulo(val) {
    if (typeof val === 'number') return isNaN(val) ? 0 : val;
    if (val === null || val === undefined) return 0;
    let s = String(val).trim();
    if (s === '') return 0;

    // Eliminar todo salvo dígitos, coma, punto y guión
    s = s.replace(/[^\d,\.-]/g, '');
    if (s === '') return 0;

    if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) {
        s = s.replace(/\./g, '').replace(',', '.');
    } else if (s.indexOf(',') !== -1) {
        s = s.replace(',', '.');
    } else if (s.indexOf('.') !== -1) {
        if ((s.match(/\./g) || []).length > 1) {
            s = s.replace(/\./g, '');
        } else if (/^\d{1,3}\.\d{3}$/.test(s)) {
            s = s.replace(/\./g, '');
        }
    }

    const num = parseFloat(s);
    return isNaN(num) ? 0 : num;
}

window.alSeleccionarImagen = function (e) {
    const file = e.target.files && e.target.files[0];
    if (!file) return;

    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const validExts = ['jpg', 'jpeg', 'png', 'webp'];
    const ext = file.name.split('.').pop().toLowerCase();

    if (!validTypes.includes(file.type) && !validExts.includes(ext)) {
        alert('Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG o WEBP.');
        e.target.value = '';
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert('El archivo supera el tamaño máximo permitido de 5MB.');
        e.target.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function (evt) {
        mostrarPreviewImg(evt.target.result);
        document.getElementById('artEliminarImagen').value = '0';
        document.getElementById('txtBtnSeleccionarImg').innerText = 'Cambiar imagen';
        document.getElementById('btnQuitarImg').style.display = 'inline-flex';
    };
    reader.readAsDataURL(file);
};

window.alQuitarImagen = function () {
    document.getElementById('artInputFile').value = '';
    document.getElementById('artImagenPrincipal').value = '';
    document.getElementById('artEliminarImagen').value = '1';
    ocultarPreviewImg();
    document.getElementById('txtBtnSeleccionarImg').innerText = 'Seleccionar imagen';
    document.getElementById('btnQuitarImg').style.display = 'none';
};

window.mostrarPreviewImg = function (src) {
    const img = document.getElementById('artImgPreview');
    const ph = document.getElementById('artImgPlaceholder');
    let finalSrc = src;
    if (src && !src.startsWith('data:') && !src.startsWith('blob:') && !src.startsWith('http://') && !src.startsWith('https://')) {
        const base = '<?= rtrim(url('/'), '/') ?>';
        if (base && !src.startsWith(base)) {
            finalSrc = base + '/' + src.replace(/^\/+/, '');
        }
    }
    img.src = finalSrc;
    img.style.display = 'block';
    ph.style.display = 'none';
};

window.ocultarPreviewImg = function () {
    const img = document.getElementById('artImgPreview');
    const ph = document.getElementById('artImgPlaceholder');
    img.src = '';
    img.style.display = 'none';
    ph.style.display = 'flex';
};

window.abrirModalNuevoArticulo = function () {
    const modal = document.getElementById('modalArticulo');
    if (!modal) return;

    alQuitarImagen();
    document.getElementById('artEliminarImagen').value = '0';

    document.getElementById('modalArticuloTitulo').innerText = 'Nuevo Artículo';
    document.getElementById('artId').value = '';
    document.getElementById('artCodigo').value = '';
    document.getElementById('artCodigo').readOnly = false;
    document.getElementById('artSku').value = '';
    document.getElementById('artCodigoBarras').value = '';
    document.getElementById('artNombre').value = '';
    // En alta: no ofrecer categorías inactivas
    document.querySelectorAll('#artCategoriaId option').forEach(opt => {
        if (opt.value && opt.dataset.activa === '0') {
            opt.hidden = true;
            opt.disabled = true;
        } else {
            opt.hidden = false;
            opt.disabled = false;
        }
    });
    document.getElementById('artCategoriaId').value = '';
    document.getElementById('artTipoArticulo').value = 'material_insumo';
    document.getElementById('artProveedor').value = '';
    const inputCosto = document.getElementById('artCosto');
    if (inputCosto) inputCosto.value = '';
    document.getElementById('artPrecioPublico').value = '';
    document.getElementById('artPrecioEmpresa').value = '';

    document.getElementById('artControlaStock').checked = true;
    document.getElementById('artStockActual').value = '0.00';
    document.getElementById('artStockMinimo').value = '';
    document.getElementById('artUbicacion').value = '';
    document.getElementById('artStockInicial').value = '';
    document.getElementById('bloqueStockInicial').style.display = 'block';

    document.getElementById('artUnidad').value = 'u';
    document.getElementById('artLinea').value = '';
    document.getElementById('artLargo').value = '';
    document.getElementById('artAncho').value = '';
    document.getElementById('artPeso').value = '';
    document.getElementById('artDetalleTecnico').value = '';

    document.getElementById('artVendible').checked = true;
    document.getElementById('artActivo').checked = true;

    alCambiarControlaStock();
    modal.classList.add('active');
};

window.abrirModalEditarArticulo = function (art, stockActual = 0, stockMin = 0) {
    const modal = document.getElementById('modalArticulo');
    if (!modal) return;

    document.getElementById('modalArticuloTitulo').innerText = 'Editar Artículo: ' + (art.codigo || '');
    document.getElementById('artId').value = art.id || '';
    document.getElementById('artCodigo').value = art.codigo || '';
    document.getElementById('artCodigo').readOnly = false;
    document.getElementById('artSku').value = art.sku || '';
    document.getElementById('artCodigoBarras').value = art.codigoBarras || art.codigo_barras || '';
    document.getElementById('artNombre').value = art.nombre || art.descripcion || '';

    // En edición: permitir resolver categoría histórica si el artículo ya la tenía asignada
    const currentCatId = art.categoriaId || art.categoria_id || '';
    document.querySelectorAll('#artCategoriaId option').forEach(opt => {
        if (opt.value && opt.dataset.activa === '0') {
            const esLaActual = (opt.value === currentCatId);
            opt.hidden = !esLaActual;
            opt.disabled = !esLaActual;
        } else {
            opt.hidden = false;
            opt.disabled = false;
        }
    });
    document.getElementById('artCategoriaId').value = currentCatId;
    document.getElementById('artTipoArticulo').value = art.tipoArticulo || art.tipo_articulo || 'material_insumo';
    document.getElementById('artProveedor').value = art.proveedor || '';
    const inputCostoEdit = document.getElementById('artCosto');
    if (inputCostoEdit) {
        inputCostoEdit.value = (art.costo !== undefined && art.costo !== null && art.costo !== '')
            ? formatMoneyArticulo(parseMoneyArticulo(art.costo))
            : '';
    }
    const rawPub = art.precioPublico !== undefined ? art.precioPublico : (art.precio_publico !== undefined ? art.precio_publico : '');
    document.getElementById('artPrecioPublico').value = (rawPub !== '' && rawPub !== null && rawPub !== undefined)
        ? formatMoneyArticulo(parseMoneyArticulo(rawPub))
        : '';
    const rawEmp = art.precioEmpresa !== undefined ? art.precioEmpresa : (art.precio_empresa !== undefined ? art.precio_empresa : '');
    document.getElementById('artPrecioEmpresa').value = (rawEmp !== '' && rawEmp !== null && rawEmp !== undefined)
        ? formatMoneyArticulo(parseMoneyArticulo(rawEmp))
        : '';

    // Carga de imagen existente
    document.getElementById('artInputFile').value = '';
    document.getElementById('artEliminarImagen').value = '0';
    const imgUrl = art.imagenPrincipal || art.imagen_principal || '';
    if (imgUrl) {
        document.getElementById('artImagenPrincipal').value = imgUrl;
        mostrarPreviewImg(imgUrl);
        document.getElementById('txtBtnSeleccionarImg').innerText = 'Cambiar imagen';
        document.getElementById('btnQuitarImg').style.display = 'inline-flex';
    } else {
        document.getElementById('artImagenPrincipal').value = '';
        ocultarPreviewImg();
        document.getElementById('txtBtnSeleccionarImg').innerText = 'Seleccionar imagen';
        document.getElementById('btnQuitarImg').style.display = 'none';
    }

    document.getElementById('artControlaStock').checked = !!(art.controlaStock !== undefined ? art.controlaStock : art.controla_stock);
    const stockVal = Number(stockActual || 0).toFixed(2);
    document.getElementById('artStockActual').value = stockVal;
    document.getElementById('txtStockActualBadge').innerText = stockVal;
    document.getElementById('txtUnidadStockBadge').innerText = art.unidad || 'u';
    document.getElementById('artStockMinimo').value = stockMin !== null && stockMin !== 0 ? stockMin : '';
    document.getElementById('artUbicacion').value = art.ubicacion || '';
    document.getElementById('bloqueStockInicial').style.display = 'none';

    document.getElementById('artUnidad').value = art.unidad || 'u';
    document.getElementById('artLinea').value = art.linea || '';
    document.getElementById('artLargo').value = art.largo || '';
    document.getElementById('artAncho').value = art.ancho || '';
    document.getElementById('artPeso').value = art.peso || '';
    document.getElementById('artDetalleTecnico').value = art.detalleTecnico || art.detalle_tecnico || art.detalle || '';

    document.getElementById('artVendible').checked = !!(art.vendible !== undefined ? art.vendible : true);
    document.getElementById('artActivo').checked = !!(art.activo !== undefined ? art.activo : true);

    alCambiarControlaStock();
    modal.classList.add('active');
};

window.cerrarModalArticulo = function () {
    const modal = document.getElementById('modalArticulo');
    if (modal) modal.classList.remove('active');
};

window.alCambiarTipoArticulo = function () {
    const tipo = document.getElementById('artTipoArticulo').value;
    const controlaStock = document.getElementById('artControlaStock');
    if (tipo === 'servicio') {
        controlaStock.checked = false;
    }
    alCambiarControlaStock();
};

window.alCambiarControlaStock = function () {
    const controla = document.getElementById('artControlaStock').checked;
    const cont = document.getElementById('contenedorCamposStock');
    const bloqueInicial = document.getElementById('bloqueStockInicial');
    const bloqueOps = document.getElementById('bloqueOperacionesStock');
    const esAlta = !document.getElementById('artId').value;

    if (controla) {
        cont.style.opacity = '1';
        cont.style.pointerEvents = 'auto';
        if (esAlta) {
            bloqueInicial.style.display = 'block';
            bloqueOps.style.display = 'none';
        } else {
            bloqueInicial.style.display = 'none';
            bloqueOps.style.display = 'block';
        }
    } else {
        cont.style.opacity = '0.5';
        cont.style.pointerEvents = 'none';
        bloqueInicial.style.display = 'none';
        bloqueOps.style.display = 'none';
    }
};

window.abrirModalIngresoStock = function () {
    const artId = document.getElementById('artId').value;
    if (!artId) {
        alert('Debe guardar el artículo antes de registrar movimientos de stock.');
        return;
    }
    const nombre = document.getElementById('artNombre').value;
    const stock = document.getElementById('artStockActual').value;
    const unidad = document.getElementById('artUnidad').value || 'u';

    document.getElementById('ingresoArtId').value = artId;
    document.getElementById('ingresoArtNombre').innerText = nombre;
    document.getElementById('ingresoStockActual').innerText = stock;
    document.getElementById('ingresoUnidad').innerText = unidad;
    document.getElementById('ingresoCantidad').value = '';
    document.getElementById('ingresoMotivo').value = 'Ingreso manual';
    document.getElementById('ingresoObservacion').value = '';

    const modal = document.getElementById('modalIngresoStock');
    if (modal) modal.classList.add('active');
};

window.cerrarModalIngresoStock = function () {
    const modal = document.getElementById('modalIngresoStock');
    if (modal) modal.classList.remove('active');
};

window.ejecutarIngresoStock = async function (e) {
    e.preventDefault();
    const btn = document.getElementById('btnConfirmarIngreso');
    btn.disabled = true;
    btn.innerText = 'Registrando...';

    const artId = document.getElementById('ingresoArtId').value;
    const cantidad = parseFloat(document.getElementById('ingresoCantidad').value);
    const motivo = document.getElementById('ingresoMotivo').value;
    const obs = document.getElementById('ingresoObservacion').value;

    const formData = new FormData();
    formData.append('articulo_id', artId);
    formData.append('tipo', 'INGRESO_MANUAL');
    formData.append('cantidad', cantidad);
    formData.append('motivo', motivo);
    formData.append('observacion', obs);

    try {
        const resp = await fetch('<?= url('/stock/movimiento') ?>', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await resp.json();
        if (data.success) {
            const nuevoStock = parseFloat(data.stock_actual !== undefined ? data.stock_actual : (data.stockActual || 0)).toFixed(2);
            document.getElementById('artStockActual').value = nuevoStock;
            document.getElementById('txtStockActualBadge').innerText = nuevoStock;
            // Actualizar celda en la tabla si existe en el DOM
            const cellStock = document.querySelector(`[data-stock-art-id="${artId}"]`);
            if (cellStock) {
                cellStock.innerText = nuevoStock;
            }
            cerrarModalIngresoStock();
            alert('Ingreso de stock registrado exitosamente.');
        } else {
            alert(data.error || data.mensaje || data.message || 'Error al registrar el ingreso de stock.');
        }
    } catch (err) {
        alert('Error de conexión al procesar el ingreso de stock: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerText = 'Registrar ingreso';
    }
};

window.abrirModalAjusteStock = function () {
    const artId = document.getElementById('artId').value;
    if (!artId) {
        alert('Debe guardar el artículo antes de registrar movimientos de stock.');
        return;
    }
    const nombre = document.getElementById('artNombre').value;
    const stock = document.getElementById('artStockActual').value;
    const unidad = document.getElementById('artUnidad').value || 'u';

    document.getElementById('ajusteArtId').value = artId;
    document.getElementById('ajusteArtNombre').innerText = nombre;
    document.getElementById('ajusteStockSistema').innerText = stock;
    document.getElementById('ajusteUnidad').innerText = unidad;
    document.getElementById('ajusteStockFisico').value = '';
    document.getElementById('ajusteDiferencia').innerText = '0.00';
    document.getElementById('ajusteDiferencia').style.color = '#1e40af';
    document.getElementById('ajusteMotivo').value = '';
    document.getElementById('ajusteObservacion').value = '';

    const modal = document.getElementById('modalAjusteStock');
    if (modal) modal.classList.add('active');
};

window.cerrarModalAjusteStock = function () {
    const modal = document.getElementById('modalAjusteStock');
    if (modal) modal.classList.remove('active');
};

window.calcularDiferenciaAjuste = function () {
    const sist = parseFloat(document.getElementById('ajusteStockSistema').innerText) || 0;
    const fisVal = document.getElementById('ajusteStockFisico').value;
    const difElem = document.getElementById('ajusteDiferencia');
    if (fisVal === '') {
        difElem.innerText = '0.00';
        difElem.style.color = '#1e40af';
        return;
    }
    const fis = parseFloat(fisVal) || 0;
    const dif = fis - sist;
    difElem.innerText = (dif >= 0 ? '+' : '') + dif.toFixed(2);
    if (dif < 0) {
        difElem.style.color = '#b91c1c';
    } else if (dif > 0) {
        difElem.style.color = '#15803d';
    } else {
        difElem.style.color = '#1e40af';
    }
};

window.ejecutarAjusteStock = async function (e) {
    e.preventDefault();
    const btn = document.getElementById('btnConfirmarAjuste');
    btn.disabled = true;
    btn.innerText = 'Ajustando...';

    const artId = document.getElementById('ajusteArtId').value;
    const stockFisico = parseFloat(document.getElementById('ajusteStockFisico').value);
    const motivo = document.getElementById('ajusteMotivo').value;
    const obs = document.getElementById('ajusteObservacion').value;

    const formData = new FormData();
    formData.append('articulo_id', artId);
    formData.append('tipo', 'AJUSTE');
    formData.append('stock_fisico', stockFisico);
    formData.append('motivo', motivo);
    formData.append('observacion', obs);

    try {
        const resp = await fetch('<?= url('/stock/movimiento') ?>', {
            method: 'POST',
            headers: {
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await resp.json();
        if (data.success) {
            const nuevoStock = parseFloat(data.stock_actual !== undefined ? data.stock_actual : (data.stockActual || stockFisico)).toFixed(2);
            document.getElementById('artStockActual').value = nuevoStock;
            document.getElementById('txtStockActualBadge').innerText = nuevoStock;
            const cellStock = document.querySelector(`[data-stock-art-id="${artId}"]`);
            if (cellStock) {
                cellStock.innerText = nuevoStock;
            }
            cerrarModalAjusteStock();
            alert('Ajuste de stock registrado exitosamente.');
        } else {
            alert(data.error || data.mensaje || data.message || 'Error al registrar el ajuste de stock.');
        }
    } catch (err) {
        alert('Error de conexión al procesar el ajuste de stock: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerText = 'Registrar ajuste';
    }
};

window.verKardexArticulo = function () {
    const artId = document.getElementById('artId').value;
    if (!artId) {
        alert('Debe guardar el artículo antes de consultar el Kardex.');
        return;
    }
    window.location.href = '<?= url('/stock/item') ?>/' + encodeURIComponent(artId);
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modalAjuste = document.getElementById('modalAjusteStock');
        if (modalAjuste && modalAjuste.classList.contains('active')) {
            cerrarModalAjusteStock();
            return;
        }
        const modalIngreso = document.getElementById('modalIngresoStock');
        if (modalIngreso && modalIngreso.classList.contains('active')) {
            cerrarModalIngresoStock();
            return;
        }
        cerrarModalArticulo();
    }
});

// UX de edición monetaria: focus muestra número editable, blur recupera formato '$ 1.000.000'
document.addEventListener('focusin', function (e) {
    const target = e.target;
    if (!target || !target.matches) return;
    if (target.matches('#artCosto, #artPrecioPublico, #artPrecioEmpresa, .money-editable-articulo')) {
        const raw = parseMoneyArticulo(target.value);
        if (raw === 0 && (target.value.trim() === '$ 0' || target.value.trim() === '0')) {
            target.value = '';
        } else if (raw !== 0) {
            target.value = (Math.abs(raw - Math.round(raw)) < 0.001) ? String(Math.round(raw)) : String(raw);
        }
        target.select();
    }
});

document.addEventListener('focusout', function (e) {
    const target = e.target;
    if (!target || !target.matches) return;
    if (target.matches('#artCosto, #artPrecioPublico, #artPrecioEmpresa, .money-editable-articulo')) {
        const val = target.value.trim();
        if (val === '') {
            target.value = '';
            return;
        }
        const raw = parseMoneyArticulo(val);
        target.value = formatMoneyArticulo(raw);
    }
});

function initFormArticuloMoneda() {
    const inpPub = document.getElementById('artPrecioPublico');
    const inpEmp = document.getElementById('artPrecioEmpresa');
    const inpId = document.getElementById('artId');
    if (inpPub && inpEmp) {
        inpPub.addEventListener('change', function () {
            if (inpId && !inpId.value && inpEmp.value.trim() === '') {
                inpEmp.value = inpPub.value;
            }
        });
    }

    const formArt = document.getElementById('formArticulo');
    if (formArt && !formArt.dataset.monedaBound) {
        formArt.dataset.monedaBound = '1';
        formArt.addEventListener('submit', function (e) {
            const inputCosto = document.getElementById('artCosto');
            const inputPub = document.getElementById('artPrecioPublico');
            const inputEmp = document.getElementById('artPrecioEmpresa');

            const numPub = parseMoneyArticulo(inputPub ? inputPub.value : 0);
            const numEmp = parseMoneyArticulo(inputEmp ? inputEmp.value : 0);
            const numCosto = inputCosto ? parseMoneyArticulo(inputCosto.value) : 0;

            if (isNaN(numPub) || numPub < 0) {
                e.preventDefault();
                alert('Por favor ingrese un Precio Público válido.');
                if (inputPub) inputPub.focus();
                return;
            }
            if (isNaN(numEmp) || numEmp < 0) {
                e.preventDefault();
                alert('Por favor ingrese un Precio Empresa válido.');
                if (inputEmp) inputEmp.focus();
                return;
            }

            // Convertir a valores numéricos limpios antes del submit
            if (inputPub) inputPub.value = String(numPub);
            if (inputEmp) inputEmp.value = String(numEmp);
            if (inputCosto) {
                inputCosto.value = (inputCosto.value.trim() === '' || numCosto === 0) ? '0' : String(numCosto);
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFormArticuloMoneda);
} else {
    initFormArticuloMoneda();
}
</script>
