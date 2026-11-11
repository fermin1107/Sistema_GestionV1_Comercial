<?php
declare(strict_types=1);

/** @var \App\Modules\Articulos\Domain\Articulo $articulo */
/** @var array<int, \App\Modules\ListaPrecios\Domain\HistorialPrecio> $historial */
?>

<!-- BREADCRUMB -->
<div class="precios-breadcrumb">
    <a href="<?= url('/') ?>">Inicio</a>
    <span class="separator">/</span>
    <a href="<?= url('/precios') ?>">Lista de Precios</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($articulo->codigo, ENT_QUOTES) ?></span>
</div>

<!-- CABECERA DE LA FICHA -->
<div class="precios-header-row">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.3px;">
                <?= htmlspecialchars($articulo->codigo, ENT_QUOTES) ?>
            </h1>
            <?php if ($articulo->tipoArticulo === \App\Modules\Articulos\Domain\Articulo::TIPO_MATERIAL_INSUMO): ?>
                <span class="badge-tipo-material">Material</span>
            <?php elseif ($articulo->tipoArticulo === \App\Modules\Articulos\Domain\Articulo::TIPO_SERVICIO): ?>
                <span class="badge-tipo-servicio">Servicio</span>
            <?php else: ?>
                <span class="badge-tipo-producto">Producto</span>
            <?php endif; ?>

            <?php if ($articulo->activo): ?>
                <span class="badge-art-activo">Activo</span>
            <?php else: ?>
                <span class="badge-art-inactivo">Inactivo</span>
            <?php endif; ?>
        </div>
        <p style="font-size: 15px; color: #475569; margin: 0; font-weight: 600;">
            <?= htmlspecialchars($articulo->descripcion, ENT_QUOTES) ?>
        </p>
    </div>
    <div class="precios-header-actions" style="display: flex; gap: 8px; align-items: center;">
        <a href="<?= url('/precios') ?>" class="btn btn-secondary">← Volver al catálogo</a>
        <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
            <button type="button"
                    class="btn btn-outline"
                    style="color: #dc2626; border-color: #fecaca; background: #fff;"
                    onclick="eliminarItemDetalle('<?= htmlspecialchars($articulo->id, ENT_QUOTES) ?>', '<?= htmlspecialchars($articulo->codigo, ENT_QUOTES) ?>')">
                <svg style="width: 14px; height: 14px; margin-right: 4px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Eliminar ítem</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 24px;">
    <!-- INFORMACIÓN PRINCIPAL Y CARACTERÍSTICAS TÉCNICAS -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <!-- CUADRO DE PRECIOS COMERCIALES -->
        <div class="card">
            <h3 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                Tarifas Comerciales Vigentes (sin IVA)
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <!-- PRECIO PÚBLICO -->
                <div style="background: var(--surface-secondary); padding: 14px 18px; border-radius: 8px; border: 1px solid var(--border);">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Precio Público</div>
                    <div style="font-size: 24px; font-weight: 800; font-family: var(--font-mono); color: #0f172a; margin-top: 4px;">
                        <?= htmlspecialchars($articulo->getPrecioPublicoFormateado(), ENT_QUOTES) ?>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Consumidor final / Cotizador estándar</div>
                </div>

                <!-- PRECIO EMPRESA -->
                <div style="background: #f0fdf4; padding: 14px 18px; border-radius: 8px; border: 1px solid #bbf7d0;">
                    <div style="font-size: 11px; font-weight: 700; color: #059669; text-transform: uppercase;">Precio Empresa</div>
                    <div style="font-size: 24px; font-weight: 800; font-family: var(--font-mono); color: #059669; margin-top: 4px;">
                        <?= htmlspecialchars($articulo->getPrecioEmpresaFormateado(), ENT_QUOTES) ?>
                    </div>
                    <div style="font-size: 11.5px; color: #065f46; margin-top: 4px;">Gremio / Arquitectos / Empresas</div>
                </div>
            </div>
        </div>

        <!-- DATOS GENERALES Y TÉCNICOS -->
        <div class="card">
            <h3 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                Características Técnicas y Clasificación
            </h3>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 14px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Tipo de Concepto</div>
                        <div style="font-size: 13.5px; font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->getTipoItemLegible(), ENT_QUOTES) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Unidad</div>
                        <div style="font-size: 13.5px; font-family: var(--font-mono); font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->unidad, ENT_QUOTES) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Línea Técnica</div>
                        <div style="font-size: 13.5px; font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->linea ?? '—', ENT_QUOTES) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Largo</div>
                        <div style="font-size: 13.5px; font-family: var(--font-mono); font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= $articulo->largo !== null ? number_format($articulo->largo, 2, ',', '.') . ' m' : '—' ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Ancho</div>
                        <div style="font-size: 13.5px; font-family: var(--font-mono); font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= $articulo->ancho !== null ? number_format($articulo->ancho, 2, ',', '.') . ' m' : '—' ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Peso</div>
                        <div style="font-size: 13.5px; font-family: var(--font-mono); font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= $articulo->peso !== null ? number_format($articulo->peso, 3, ',', '.') . ' kg' . (!empty($articulo->linea) ? '/m' : '') : '—' ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($articulo->detalle)): ?>
                    <div style="border-top: 1px solid var(--border); padding-top: 14px;">
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Especificación Técnica</div>
                        <div style="font-size: 13px; color: #334155; margin-top: 4px; line-height: 1.5;">
                            <?= nl2br(htmlspecialchars($articulo->detalle, ENT_QUOTES)) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; border-top: 1px solid var(--border); padding-top: 14px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Categoría</div>
                        <div style="font-size: 13.5px; font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->getEtiquetaCategoria(), ENT_QUOTES) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Proveedor</div>
                        <div style="font-size: 13.5px; font-weight: 600; color: #0f172a; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->getProveedorLegible(), ENT_QUOTES) ?>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; border-top: 1px solid var(--border); padding-top: 14px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Última Modificación</div>
                        <div style="font-size: 13px; font-family: var(--font-mono); color: #334155; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->actualizadoEl, ENT_QUOTES) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Modificado Por</div>
                        <div style="font-size: 13px; color: #334155; margin-top: 2px;">
                            <?= htmlspecialchars($articulo->actualizadoPor, ENT_QUOTES) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TRAZABILIDAD / HISTÓRICO DE PRECIOS -->
    <div class="card">
        <h3 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
            Trazabilidad y Auditoría de Precios
        </h3>

        <?php if (empty($historial)): ?>
            <p style="font-size: 13px; color: #64748b; margin: 0;">No hay movimientos de precio registrados para este concepto.</p>
        <?php else: ?>
            <div class="historial-timeline">
                <?php foreach ($historial as $h): ?>
                    <div class="historial-item">
                        <div class="historial-dot"></div>
                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 10px;">
                            <div>
                                <div style="font-size: 14px; font-weight: 800; font-family: var(--font-mono); color: #0f172a;">
                                    Púb: $ <?= number_format($h->precioNuevo, 2, ',', '.') ?>
                                    <?php if ($h->precioAnterior !== null): ?>
                                        <span style="font-size: 11.5px; color: #64748b; font-weight: 500; text-decoration: line-through; margin-left: 4px;">
                                            $ <?= number_format($h->precioAnterior, 2, ',', '.') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($h->precioEmpresaNuevo !== null): ?>
                                    <div style="font-size: 13px; font-weight: 700; font-family: var(--font-mono); color: #059669; margin-top: 2px;">
                                        Emp: $ <?= number_format($h->precioEmpresaNuevo, 2, ',', '.') ?>
                                        <?php if ($h->precioEmpresaAnterior !== null): ?>
                                            <span style="font-size: 11px; color: #64748b; font-weight: 500; text-decoration: line-through; margin-left: 4px;">
                                                $ <?= number_format($h->precioEmpresaAnterior, 2, ',', '.') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 11px; font-family: var(--font-mono); color: #64748b;">
                                <?= htmlspecialchars($h->fecha, ENT_QUOTES) ?>
                            </div>
                        </div>
                        <div style="font-size: 12px; color: #475569; margin-top: 4px;">
                            <span><?= htmlspecialchars($h->motivo ?? 'Modificación de precios', ENT_QUOTES) ?></span>
                            <span style="color: #94a3b8;">&bull;</span>
                            <span style="color: #64748b;"><?= htmlspecialchars($h->usuario, ENT_QUOTES) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function eliminarItemDetalle(id, codigo) {
    if (!confirm(`¿Estás SEGURO de eliminar definitivamente el ítem de precio "${codigo}"?\n\nEsta acción no se puede deshacer.`)) {
        return;
    }
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = '<?= url('/precios/') ?>' + encodeURIComponent(id) + '/eliminar';
    document.body.appendChild(f);
    f.submit();
}
</script>
