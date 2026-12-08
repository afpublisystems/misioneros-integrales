<?php
$titulo  = 'Notas';
$periodo = "cohorte=$cohorte&ciclo=$ciclo&trimestre=$trimestre";
$fmt     = fn($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
?>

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
                <h1>Notas</h1>
                <p><?= $cohorte ?>ª cohorte · Ciclo <?= $ciclo ?> · Trimestre <?= $trimestre ?> · escala de 1 a 20, aprueba con <?= NotaModel::APROBADO ?></p>
            </div>
            <button class="btn btn--sm btn--outline" data-modal="modal-materia">
                <i class="fas fa-plus"></i> Agregar materia
            </button>
        </div>

        <form method="GET" action="/admin/notas" class="notas-periodo">
            <input type="hidden" name="cohorte" value="<?= $cohorte ?>">
            <label>Ciclo
                <select name="ciclo" onchange="this.form.submit()">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <option value="<?= $i ?>" <?= $i === $ciclo ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>Trimestre
                <select name="trimestre" onchange="this.form.submit()">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <option value="<?= $i ?>" <?= $i === $trimestre ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <?php if ($periodos): ?>
            <span class="texto-muted">Con materias:
                <?php foreach ($periodos as $p): ?>
                <a href="/admin/notas?cohorte=<?= $cohorte ?>&ciclo=<?= $p['ciclo'] ?>&trimestre=<?= $p['trimestre'] ?>"
                   class="badge badge--xs <?= ($p['ciclo'] == $ciclo && $p['trimestre'] == $trimestre) ? 'badge--exito' : 'badge--neutro' ?>">
                    C<?= $p['ciclo'] ?> · T<?= $p['trimestre'] ?>
                </a>
                <?php endforeach; ?>
            </span>
            <?php endif; ?>
        </form>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2><i class="fas fa-table-list"></i> Planilla de notas definitivas</h2>
            </div>

            <?php if (empty($activas)): ?>
            <p class="fin-vacio"><i class="fas fa-book"></i> Este trimestre todavía no tiene materias. Agrégalas con el botón de arriba.</p>
            <?php elseif (empty($participantes)): ?>
            <p class="fin-vacio"><i class="fas fa-users"></i> No hay participantes aprobados en esta cohorte.</p>
            <?php else: ?>
            <form method="POST" action="/admin/notas">
                <?= csrf_field() ?>
                <input type="hidden" name="cohorte"   value="<?= $cohorte ?>">
                <input type="hidden" name="ciclo"     value="<?= $ciclo ?>">
                <input type="hidden" name="trimestre" value="<?= $trimestre ?>">
                <div class="tabla-wrap">
                <table class="tabla notas-tabla">
                    <thead>
                        <tr>
                            <th>Participante</th>
                            <?php foreach ($activas as $m): ?>
                            <th class="num" title="<?= htmlspecialchars($m['nombre']) ?>"><?= htmlspecialchars($m['nombre']) ?></th>
                            <?php endforeach; ?>
                            <th class="num">Promedio</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($participantes as $p):
                        $suyas = $notas[$p['id']] ?? [];
                        $prom  = $suyas ? array_sum($suyas) / count($suyas) : null;
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($p['apellidos'] . ', ' . $p['nombres']) ?></strong>
                            <?php if (!empty($p['cedula'])): ?><br><small class="texto-muted"><?= htmlspecialchars($p['cedula']) ?></small><?php endif; ?>
                        </td>
                        <?php foreach ($activas as $m):
                            $n = $suyas[$m['id']] ?? null; ?>
                        <td class="num">
                            <input type="number" class="notas-input <?= $n !== null && $n < NotaModel::APROBADO ? 'notas-input--baja' : '' ?>"
                                   name="nota[<?= $p['id'] ?>][<?= $m['id'] ?>]"
                                   value="<?= $n !== null ? $fmt($n) : '' ?>"
                                   min="<?= NotaModel::MINIMA ?>" max="<?= NotaModel::MAXIMA ?>" step="0.01"
                                   aria-label="<?= htmlspecialchars($p['nombres'] . ' — ' . $m['nombre']) ?>">
                        </td>
                        <?php endforeach; ?>
                        <td class="num">
                            <?php if ($prom !== null): ?>
                            <strong class="<?= $prom < NotaModel::APROBADO ? 'texto-rojo' : 'texto-verde' ?>"><?= number_format($prom, 2) ?></strong>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <a class="btn btn--xs btn--outline" title="Boletín"
                               href="/admin/notas/boletin?aspirante_id=<?= $p['id'] ?>&volver=<?= urlencode('/admin/notas?' . $periodo) ?>">
                                <i class="fas fa-file-lines"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <div class="notas-pie">
                    <span class="fin-nota">Deja la casilla vacía si la nota todavía no está. Para corregir una, cámbiala y guarda.</span>
                    <button type="submit" class="btn btn--primario"><i class="fas fa-save"></i> Guardar notas</button>
                </div>
            </form>
            <?php endif; ?>
        </section>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2><i class="fas fa-book"></i> Materias del trimestre</h2>
            </div>
            <?php if (empty($materias)): ?>
            <p class="fin-vacio"><i class="fas fa-inbox"></i> Sin materias.</p>
            <?php else: ?>
            <div class="tabla-wrap">
            <table class="tabla">
                <thead><tr><th>Materia</th><th>Profesor</th><th>Orden</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($materias as $m): ?>
                <tr class="<?= $m['activa'] ? '' : 'anulado' ?>">
                    <td>
                        <strong><?= htmlspecialchars($m['nombre']) ?></strong>
                        <?php if (!$m['activa']): ?><span class="badge badge--neutro badge--xs">Inactiva</span><?php endif; ?>
                    </td>
                    <td class="texto-muted"><?= htmlspecialchars($m['profesor'] ?? '—') ?></td>
                    <td class="texto-muted"><?= (int) $m['orden'] ?></td>
                    <td>
                        <button class="btn btn--xs btn--outline" title="Editar"
                                data-editar-materia="<?= htmlspecialchars(json_encode([
                                    'id' => $m['id'], 'nombre' => $m['nombre'], 'profesor' => $m['profesor'],
                                    'orden' => $m['orden'], 'activa' => (int) $m['activa'],
                                ]), ENT_QUOTES) ?>">
                            <i class="fas fa-pen"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="fin-nota" style="padding:0 1.25rem 1.25rem">
                Una materia inactiva sale de la planilla y del boletín, pero sus notas se conservan.
            </p>
            <?php endif; ?>
        </section>

    </main>
</div>

<!-- Modal: agregar / editar materia ────────────────────────── -->
<div class="modal-overlay" id="modal-materia">
    <div class="modal">
        <div class="modal__header">
            <h3><i class="fas fa-book"></i> <span id="titulo-materia">Agregar materia</span></h3>
            <button class="modal__cerrar" onclick="cerrarModal('modal-materia')">&times;</button>
        </div>
        <form method="POST" action="/admin/notas/materia" id="form-materia">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <input type="hidden" name="cohorte"   value="<?= $cohorte ?>">
            <input type="hidden" name="ciclo"     value="<?= $ciclo ?>">
            <input type="hidden" name="trimestre" value="<?= $trimestre ?>">
            <div class="modal__body">
                <p class="fin-nota" style="margin:0 0 1rem">Ciclo <?= $ciclo ?>, trimestre <?= $trimestre ?>.</p>
                <div class="form-grupo">
                    <label>Materia <span class="req">*</span></label>
                    <input type="text" name="nombre" required maxlength="150">
                </div>
                <div class="form-grupo">
                    <label>Profesor</label>
                    <input type="text" name="profesor" maxlength="150">
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Orden</label>
                        <input type="number" name="orden" min="0" max="255" value="<?= count($materias) + 1 ?>">
                    </div>
                    <div class="form-grupo">
                        <label><input type="checkbox" name="activa" value="1" checked> Activa</label>
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarModal('modal-materia')">Cancelar</button>
                <button type="submit" class="btn btn--primario"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<style>
.notas-periodo { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; margin-bottom: 1.25rem; font-size: .85rem; }
.notas-periodo label { display: flex; gap: .4rem; align-items: center; font-weight: 600; }
.notas-periodo a.badge { text-decoration: none; margin-left: .25rem; }
.notas-tabla th.num { max-width: 110px; white-space: normal; font-size: .72rem; line-height: 1.25; }
.notas-input { width: 70px; text-align: right; padding: .35rem .4rem; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; }
.notas-input--baja { color: #dc2626; border-color: #fca5a5; font-weight: 700; }
.notas-pie { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; padding: 1rem 1.25rem; }
.modal-overlay { display: none; }
.modal-overlay.abierto { display: flex; }
.anulado > td { opacity: .55; }
</style>

<script>
function cerrarModal(id) { document.getElementById(id).classList.remove('abierto'); }
document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) { if (e.target === ov) ov.classList.remove('abierto'); });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.abierto').forEach(function (ov) { ov.classList.remove('abierto'); });
});
function modoMateria(datos) {
    var form = document.getElementById('form-materia');
    var orden = form.elements.orden.defaultValue;
    form.reset();
    form.elements.id.value = '';
    document.getElementById('titulo-materia').textContent = datos ? 'Editar materia' : 'Agregar materia';
    if (datos) {
        Object.keys(datos).forEach(function (c) {
            var el = form.elements[c];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!datos[c];
            else el.value = datos[c] === null ? '' : datos[c];
        });
    } else {
        form.elements.orden.value = orden;
    }
    document.getElementById('modal-materia').classList.add('abierto');
}
document.querySelector('[data-modal="modal-materia"]').addEventListener('click', function () { modoMateria(null); });
document.querySelectorAll('[data-editar-materia]').forEach(function (b) {
    b.addEventListener('click', function () { modoMateria(JSON.parse(b.dataset.editarMateria)); });
});
document.querySelectorAll('.notas-input').forEach(function (i) {
    i.addEventListener('input', function () {
        var v = parseFloat(i.value);
        i.classList.toggle('notas-input--baja', v > 0 && v < <?= NotaModel::APROBADO ?>);
    });
});
</script>
