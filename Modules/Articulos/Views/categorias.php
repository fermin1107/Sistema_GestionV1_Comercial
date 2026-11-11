<?php
declare(strict_types=1);

/** @var array<int, \App\Modules\Articulos\Domain\CategoriaArticulo> $categorias */
?>
<div class="articulos-container" style="max-width: 1000px; margin: 0 auto; padding: 24px 20px;">
    <!-- BREADCRUMB -->
    <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748b; margin-bottom: 16px;">
        <a href="<?= url('/articulos') ?>" style="color: inherit; text-decoration: none; font-weight: 500;">Artículos</a>
        <span>›</span>
        <span style="color: #0f172a; font-weight: 600;">Categorías</span>
    </div>

    <!-- HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0; letter-spacing: -0.02em;">
                Categorías de Artículos
            </h1>
            <p style="font-size: 13.5px; color: #64748b; margin: 0;">
                Clasificación maestra de materiales, insumos, productos y servicios del catálogo.
            </p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="<?= url('/articulos') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Volver a Artículos</span>
            </a>
            <button type="button" onclick="abrirModalNuevaCategoria()" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Nueva categoría</span>
            </button>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    <?php 
    $sMsg = $flashSuccess ?? $_SESSION['flash_articulos_success'] ?? null;
    $eMsg = $flashError ?? $_SESSION['flash_articulos_error'] ?? null;
    unset($_SESSION['flash_articulos_success'], $_SESSION['flash_articulos_error']);
    ?>
    <?php if (!empty($sMsg)): ?>
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
            <?= nl2br(htmlspecialchars($sMsg, ENT_QUOTES)) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($eMsg)): ?>
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
            <?= nl2br(htmlspecialchars($eMsg, ENT_QUOTES)) ?>
        </div>
    <?php endif; ?>

    <!-- TABLA DE CATEGORÍAS -->
    <div class="table-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden;">
        <table class="data-table" style="width: 100%; border-collapse: collapse; margin: 0;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 12px; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">
                    <th style="padding: 12px 18px; width: 80px;">ID</th>
                    <th style="padding: 12px 18px;">Nombre de Categoría</th>
                    <th style="padding: 12px 18px; width: 140px; text-align: center;">Artículos asociados</th>
                    <th style="padding: 12px 18px; width: 110px; text-align: center;">Estado</th>
                    <th style="padding: 12px 18px; width: 140px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categorias)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px 20px; color: #64748b;">
                            No hay categorías creadas todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categorias as $c): ?>
                        <?php $artCount = $conteos[$c->id] ?? 0; ?>
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;" id="fila-cat-<?= htmlspecialchars($c->id, ENT_QUOTES) ?>">
                            <td style="padding: 12px 18px; font-family: var(--font-mono, monospace); font-size: 12px; color: #64748b;">
                                <?= htmlspecialchars(substr($c->id, 0, 10), ENT_QUOTES) ?>
                            </td>
                            <td style="padding: 12px 18px; font-weight: 700; font-size: 14px; color: #0f172a;">
                                <?= htmlspecialchars($c->nombre, ENT_QUOTES) ?>
                            </td>
                            <td style="padding: 12px 18px; text-align: center;">
                                <span style="display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; background: <?= $artCount > 0 ? '#eff6ff' : '#f1f5f9' ?>; color: <?= $artCount > 0 ? '#1d4ed8' : '#64748b' ?>; border: 1px solid <?= $artCount > 0 ? '#bfdbfe' : '#e2e8f0' ?>;">
                                    <?= (int)$artCount ?>
                                </span>
                            </td>
                            <td style="padding: 12px 18px; text-align: center;">
                                <?php if ($c->activo): ?>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;">Activa</span>
                                <?php else: ?>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1;">Inactiva</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px 18px; text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <button type="button" class="btn btn-outline" style="padding: 4px 8px; font-size: 12px;" title="Editar categoría" onclick="abrirModalEditarCategoria('<?= htmlspecialchars($c->id, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($c->nombre), ENT_QUOTES) ?>', <?= $c->activo ? 'true' : 'false' ?>)">
                                        <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </button>
                                    <form method="POST" action="<?= url('/articulos/categorias/' . htmlspecialchars($c->id, ENT_QUOTES) . '/estado') ?>" style="display: inline;">
                                        <?= \App\Core\Security\Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline" style="padding: 4px 8px; font-size: 12px; color: <?= $c->activo ? '#64748b' : '#059669' ?>;" title="<?= $c->activo ? 'Desactivar categoría' : 'Activar categoría' ?>">
                                            <?= $c->activo ? '⏸' : '▶' ?>
                                        </button>
                                    </form>
                                    <?php if (\App\Core\Auth\Auth::isAdmin()): ?>
                                        <button type="button" class="btn btn-outline" style="padding: 4px 8px; font-size: 12px; color: #dc2626; border-color: #fecaca;" title="Eliminar categoría" onclick="abrirModalEliminarCategoria('<?= htmlspecialchars($c->id, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($c->nombre), ENT_QUOTES) ?>', <?= (int)$artCount ?>)">
                                            <svg style="width: 13px; height: 13px; pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL ALTA / EDICIÓN CATEGORÍA -->
<div id="modalCategoria" class="modal-backdrop" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; border-radius:12px; max-width:440px; width:100%; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1); overflow:hidden;">
        <form method="POST" action="<?= url('/articulos/categorias/guardar') ?>" id="formCategoria">
            <?= \App\Core\Security\Csrf::field() ?>
            <input type="hidden" name="id" id="catId" value="">
            <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                <h3 id="modalCatTitulo" style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Nueva Categoría</h3>
                <button type="button" onclick="cerrarModalCategoria()" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">✕</button>
            </div>
            <div style="padding:20px;">
                <div style="margin-bottom:14px;">
                    <label for="catNombre" style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Nombre de la categoría *</label>
                    <input type="text" name="nombre" id="catNombre" required placeholder="Ej: Vidrios, Perfiles, Herrajes..." style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:14px; box-sizing:border-box;">
                </div>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; color:#334155;">
                    <input type="checkbox" name="activo" id="catActivo" value="1" checked style="accent-color:#059669; width:16px; height:16px;">
                    <span style="font-weight:600;">Categoría activa</span>
                </label>
            </div>
            <div style="padding:12px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-outline" onclick="cerrarModalCategoria()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarCat">Guardar categoría</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PROPIO: ELIMINAR CATEGORÍA (CASO A / CASO B) -->
<div id="modalEliminarCategoria" class="modal-backdrop" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; border-radius:12px; max-width:480px; width:100%; box-shadow:0 20px 25px -5px rgba(0,0,0,0.15); overflow:hidden; border:1px solid #e2e8f0;">
        <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
            <h3 id="modalEliminarTitulo" style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Eliminar Categoría</h3>
            <button type="button" onclick="cerrarModalEliminarCategoria()" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">✕</button>
        </div>

        <div style="padding:20px;">
            <!-- CASO A: CATEGORÍA SIN ARTÍCULOS -->
            <div id="modalEliminarCasoA" style="display:none;">
                <p style="margin:0 0 12px 0; font-size:14px; color:#334155; line-height:1.5;">
                    ¿Confirmás la eliminación definitiva de esta categoría?
                </p>
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:14px; font-size:13.5px;">
                    <div><strong>Categoría:</strong> <span id="modalEliminarNombreA" style="color:#0f172a; font-weight:600;"></span></div>
                    <div style="margin-top:4px;"><strong>Artículos asociados:</strong> <span id="modalEliminarConteoA" style="color:#059669; font-weight:700;">0</span></div>
                </div>
                <p style="margin:0; font-size:12.5px; color:#64748b;">
                    Esta acción eliminará la categoría definitivamente.
                </p>
            </div>

            <!-- CASO B: CATEGORÍA CON ARTÍCULOS -->
            <div id="modalEliminarCasoB" style="display:none;">
                <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:14px 16px; margin-bottom:14px;">
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <svg style="width:20px; height:20px; color:#dc2626; flex-shrink:0; margin-top:2px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div style="font-size:13.5px; color:#991b1b; line-height:1.5;">
                            <div style="font-weight:700; margin-bottom:4px;">No se puede eliminar esta categoría.</div>
                            <div id="modalEliminarMensajeB" style="white-space:pre-line;">Está utilizada por X artículos.&#10;Reasigná esos artículos o desactivá la categoría.</div>
                        </div>
                    </div>
                </div>
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; font-size:13px; color:#475569;">
                    <div><strong>Categoría:</strong> <span id="modalEliminarNombreB" style="color:#0f172a; font-weight:600;"></span></div>
                    <div style="margin-top:2px;"><strong>Artículos asociados:</strong> <span id="modalEliminarConteoB" style="font-weight:700; color:#dc2626;"></span></div>
                </div>
            </div>
        </div>

        <div style="padding:14px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" class="btn btn-outline" onclick="cerrarModalEliminarCategoria()">Cerrar</button>
            <button type="button" class="btn" id="btnDesactivarModalCat" style="display:none; background:#d97706; border-color:#d97706; color:#ffffff; font-weight:600;" onclick="ejecutarDesactivarDesdeModalCat()">
                Desactivar categoría
            </button>
            <button type="button" class="btn" id="btnConfirmarEliminarCat" style="background:#dc2626; border-color:#dc2626; color:#ffffff; font-weight:600;" onclick="ejecutarEliminarCategoriaReal()">
                Eliminar Categoría
            </button>
        </div>
    </div>
</div>

<script>
let catIdAEliminar = '';
let catNombreAEliminar = '';

function abrirModalNuevaCategoria() {
    document.getElementById('formCategoria').reset();
    document.getElementById('catId').value = '';
    document.getElementById('catActivo').checked = true;
    document.getElementById('modalCatTitulo').textContent = 'Nueva Categoría';
    document.getElementById('btnGuardarCat').textContent = 'Guardar categoría';
    const m = document.getElementById('modalCategoria');
    m.style.display = 'flex';
    setTimeout(() => document.getElementById('catNombre').focus(), 50);
}

function abrirModalEditarCategoria(id, nombre, activo) {
    document.getElementById('catId').value = id;
    document.getElementById('catNombre').value = nombre;
    document.getElementById('catActivo').checked = activo;
    document.getElementById('modalCatTitulo').textContent = 'Editar Categoría: ' + nombre;
    document.getElementById('btnGuardarCat').textContent = 'Actualizar categoría';
    const m = document.getElementById('modalCategoria');
    m.style.display = 'flex';
    setTimeout(() => document.getElementById('catNombre').focus(), 50);
}

function cerrarModalCategoria() {
    document.getElementById('modalCategoria').style.display = 'none';
}

window.abrirModalEliminarCategoria = function (id, nombre, conteo) {
    catIdAEliminar = id;
    catNombreAEliminar = nombre;
    conteo = Number(conteo) || 0;

    const modal = document.getElementById('modalEliminarCategoria');
    const casoA = document.getElementById('modalEliminarCasoA');
    const casoB = document.getElementById('modalEliminarCasoB');
    const btnEliminar = document.getElementById('btnConfirmarEliminarCat');
    const btnDesactivar = document.getElementById('btnDesactivarModalCat');
    const tit = document.getElementById('modalEliminarTitulo');

    if (conteo === 0) {
        // CASO A — categoría sin artículos
        tit.textContent = 'Eliminar Categoría';
        document.getElementById('modalEliminarNombreA').textContent = nombre;
        document.getElementById('modalEliminarConteoA').textContent = '0';
        casoA.style.display = 'block';
        casoB.style.display = 'none';
        btnEliminar.style.display = 'inline-flex';
        btnEliminar.disabled = false;
        btnEliminar.textContent = 'Eliminar Categoría';
        btnDesactivar.style.display = 'none';
    } else {
        // CASO B — categoría con artículos
        tit.textContent = 'No se puede eliminar la categoría';
        document.getElementById('modalEliminarNombreB').textContent = nombre;
        document.getElementById('modalEliminarConteoB').textContent = conteo;
        const artTexto = conteo === 1 ? '1 artículo' : conteo + ' artículos';
        document.getElementById('modalEliminarMensajeB').textContent = 
            'Está utilizada por ' + artTexto + '.\nReasigná esos artículos o desactivá la categoría.';
        casoA.style.display = 'none';
        casoB.style.display = 'block';
        btnEliminar.style.display = 'none';
        btnDesactivar.style.display = 'inline-flex';
    }

    modal.style.display = 'flex';
};

window.cerrarModalEliminarCategoria = function () {
    const modal = document.getElementById('modalEliminarCategoria');
    if (modal) modal.style.display = 'none';
    catIdAEliminar = '';
    catNombreAEliminar = '';
};

window.ejecutarEliminarCategoriaReal = function () {
    if (!catIdAEliminar) return;

    const btn = document.getElementById('btnConfirmarEliminarCat');
    btn.disabled = true;
    btn.textContent = 'Eliminando...';

    const delUrl = '<?= url('/articulos/categorias/') ?>' + encodeURIComponent(catIdAEliminar) + '/eliminar';
    
    fetch(delUrl, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(async function (res) {
        let data = null;
        try { data = await res.json(); } catch(e) {}

        if (res.ok && data && data.ok) {
            window.location.reload();
        } else if (data && !data.ok && typeof data.cantidad_articulos !== 'undefined' && data.cantidad_articulos > 0) {
            // Si el backend detectó artículos, pasamos a Caso B
            abrirModalEliminarCategoria(catIdAEliminar, catNombreAEliminar, data.cantidad_articulos);
        } else if (data && data.mensaje) {
            alert(data.mensaje);
            btn.disabled = false;
            btn.textContent = 'Eliminar Categoría';
        } else {
            window.location.reload();
        }
    })
    .catch(function () {
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = delUrl;
        document.body.appendChild(f);
        f.submit();
    });
};

window.ejecutarDesactivarDesdeModalCat = function () {
    if (!catIdAEliminar) return;
    const estUrl = '<?= url('/articulos/categorias/') ?>' + encodeURIComponent(catIdAEliminar) + '/estado';
    const f = document.createElement('form');
    f.method = 'POST';
    f.action = estUrl;
    document.body.appendChild(f);
    f.submit();
};

window.eliminarCategoria = function (event, id, nombre, conteo) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    abrirModalEliminarCategoria(id, nombre, conteo || 0);
};
</script>
