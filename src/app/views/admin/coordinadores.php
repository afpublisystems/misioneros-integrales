<?php $titulo = 'Coordinadores'; ?>

<div class="admin-layout">

    <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

    <main class="admin-main">

        <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alerta alerta--<?= $_SESSION['flash']['tipo'] ?>">
            <i class="fas fa-<?= $_SESSION['flash']['tipo'] === 'exito' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
        </div>
        <?php unset($_SESSION['flash']); endif; ?>

        <div class="admin-header">
            <div>
                <h1>Coordinadores</h1>
                <p>Sus datos y la ficha para presentarlos a aliados y donantes</p>
            </div>
            <button class="btn btn--sm btn--primario" data-modal="modal-coord">
                <i class="fas fa-plus"></i> Agregar coordinador
            </button>
        </div>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2><i class="fas fa-id-badge"></i> Equipo de coordinación</h2>
            </div>

            <?php if (empty($coordinadores)): ?>
            <p class="fin-vacio"><i class="fas fa-inbox"></i> No hay coordinadores registrados.</p>
            <?php else: ?>
            <div class="coord-lista">
            <?php foreach ($coordinadores as $c):
                $faltan = array_keys(array_filter([
                    'foto' => $c['foto'], 'presentación' => $c['presentacion'], 'iglesia' => $c['iglesia'],
                    'formación' => $c['formacion'], 'trayectoria' => $c['trayectoria'],
                ], fn($v) => empty($v)));
            ?>
                <div class="coord-card <?= $c['activo'] ? '' : 'coord-card--inactivo' ?>">
                    <?php if ($c['foto']): ?>
                    <img src="<?= htmlspecialchars($c['foto']) ?>" alt="" class="coord-card__foto">
                    <?php else: ?>
                    <div class="coord-card__foto coord-card__foto--vacia"><i class="fas fa-user"></i></div>
                    <?php endif; ?>
                    <div class="coord-card__datos">
                        <strong><?= htmlspecialchars($c['nombres'] . ' ' . $c['apellidos']) ?></strong>
                        <span class="texto-muted"><?= htmlspecialchars($c['cargo']) ?><?= $c['activo'] ? '' : ' · inactivo' ?></span>
                        <?php if ($faltan): ?>
                        <small class="coord-card__falta">Le falta: <?= implode(', ', $faltan) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="coord-card__acciones">
                        <button class="btn btn--xs btn--outline" title="Editar"
                                data-editar-coord="<?= htmlspecialchars(json_encode(array_intersect_key($c, array_flip([
                                    'id', 'nombres', 'apellidos', 'cargo', 'presentacion', 'ciudad', 'estado', 'iglesia',
                                    'pastor', 'anos_ministerio', 'formacion', 'trayectoria', 'telefono', 'email', 'orden', 'activo',
                                ]))), ENT_QUOTES) ?>">
                            <i class="fas fa-pen"></i> Editar
                        </button>
                        <a class="btn btn--xs btn--primario" href="/admin/coordinadores/ficha?id=<?= $c['id'] ?>" target="_blank">
                            <i class="fas fa-file-lines"></i> Ficha
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

    </main>
</div>

<!-- Modal: agregar / editar coordinador ────────────────────── -->
<div class="modal-overlay" id="modal-coord">
    <div class="modal modal--ancho">
        <div class="modal__header">
            <h3><i class="fas fa-id-badge"></i> <span id="titulo-coord">Agregar coordinador</span></h3>
            <button class="modal__cerrar" onclick="cerrarModal('modal-coord')">&times;</button>
        </div>
        <form method="POST" action="/admin/coordinadores" id="form-coord" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal__body modal__body--scroll">
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Nombres <span class="req">*</span></label>
                        <input type="text" name="nombres" required maxlength="100">
                    </div>
                    <div class="form-grupo">
                        <label>Apellidos <span class="req">*</span></label>
                        <input type="text" name="apellidos" required maxlength="100">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Cargo en el programa <span class="req">*</span></label>
                        <input type="text" name="cargo" required maxlength="150" placeholder="Ej: Coordinador del programa">
                    </div>
                    <div class="form-grupo">
                        <label>Foto</label>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                        <span class="fin-nota">JPG, PNG o WEBP, máximo 5 MB. Si no eliges otra, se queda la que tiene.</span>
                    </div>
                </div>
                <div class="form-grupo">
                    <label>Presentación</label>
                    <textarea name="presentacion" rows="4" maxlength="1500"
                              placeholder="3 o 4 líneas: quién es, a qué se dedica y qué hace en el programa"></textarea>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" maxlength="100">
                    </div>
                    <div class="form-grupo">
                        <label>Estado</label>
                        <input type="text" name="estado" maxlength="100">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Iglesia</label>
                        <input type="text" name="iglesia" maxlength="150">
                    </div>
                    <div class="form-grupo">
                        <label>Pastor</label>
                        <input type="text" name="pastor" maxlength="150">
                    </div>
                </div>
                <div class="form-grupo">
                    <label>Años en el ministerio</label>
                    <input type="number" name="anos_ministerio" min="0" max="99">
                </div>
                <div class="form-grupo">
                    <label>Formación</label>
                    <textarea name="formacion" rows="3" maxlength="1500"
                              placeholder="Estudios teológicos y profesionales, uno por línea"></textarea>
                </div>
                <div class="form-grupo">
                    <label>Trayectoria ministerial</label>
                    <textarea name="trayectoria" rows="3" maxlength="2000"
                              placeholder="Ministerios y cargos que ha tenido, uno por línea"></textarea>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" maxlength="30">
                    </div>
                    <div class="form-grupo">
                        <label>Correo</label>
                        <input type="email" name="email" maxlength="150">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Orden</label>
                        <input type="number" name="orden" min="0" max="255" value="0">
                    </div>
                    <div class="form-grupo">
                        <label><input type="checkbox" name="activo" value="1" checked> Activo</label>
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarModal('modal-coord')">Cancelar</button>
                <button type="submit" class="btn btn--primario"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<style>
.coord-lista { display: grid; gap: 1rem; padding: 1.25rem; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); }
.coord-card { display: flex; gap: 1rem; align-items: center; border: 1px solid #e5e7eb; border-radius: 10px; padding: 1rem; }
.coord-card--inactivo { opacity: .55; }
.coord-card__foto { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; flex: 0 0 64px; }
.coord-card__foto--vacia { display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: #94a3b8; font-size: 1.5rem; }
.coord-card__datos { flex: 1; display: flex; flex-direction: column; gap: .15rem; min-width: 0; }
.coord-card__falta { color: #b45309; font-size: .75rem; }
.coord-card__acciones { display: flex; flex-direction: column; gap: .4rem; }
.modal-overlay { display: none; }
.modal-overlay.abierto { display: flex; }
.modal--ancho { max-width: 640px; }
.modal__body--scroll { max-height: 70vh; overflow-y: auto; }
.fin-nota { display: block; font-size: .78rem; color: var(--gris); line-height: 1.5; margin-top: .35rem; }
.fin-vacio { text-align: center; padding: 2.5rem 1.5rem; color: var(--gris); font-style: italic; }
.btn--xs { padding: .3rem .6rem; font-size: .75rem; display: inline-flex; align-items: center; gap: .3rem; }
</style>

<script>
function cerrarModal(id) { document.getElementById(id).classList.remove('abierto'); }
document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) { if (e.target === ov) ov.classList.remove('abierto'); });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.abierto').forEach(function (ov) { ov.classList.remove('abierto'); });
});
function modoCoord(datos) {
    var form = document.getElementById('form-coord');
    form.reset();
    form.elements.id.value = '';
    document.getElementById('titulo-coord').textContent = datos ? 'Editar coordinador' : 'Agregar coordinador';
    if (datos) {
        Object.keys(datos).forEach(function (c) {
            var el = form.elements[c];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!Number(datos[c]);
            else el.value = datos[c] === null ? '' : datos[c];
        });
    }
    document.getElementById('modal-coord').classList.add('abierto');
}
document.querySelector('[data-modal="modal-coord"]').addEventListener('click', function () { modoCoord(null); });
document.querySelectorAll('[data-editar-coord]').forEach(function (b) {
    b.addEventListener('click', function () { modoCoord(JSON.parse(b.dataset.editarCoord)); });
});
</script>
