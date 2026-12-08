<?php
$titulo = 'Cuentas';
$duenos = ['cnbv_dime' => 'CNBV-DIME', 'coordinador' => 'Coordinador'];
$tipos  = [
    'transferencia' => 'Cuenta bancaria', 'pago_movil' => 'Pago Móvil',
    'zelle' => 'Zelle', 'efectivo' => 'Efectivo', 'otro' => 'Otro',
];
$sin_dueno = array_filter($cuentas, fn($c) => $c['activa'] && empty($c['pertenece']));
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
                <h1>Cuentas</h1>
                <p>Dónde entra y desde dónde sale la plata, y de quién es cada cuenta</p>
            </div>
            <button class="btn btn--sm btn--primario" data-modal="modal-cuenta">
                <i class="fas fa-plus"></i> Agregar cuenta
            </button>
        </div>

        <?php include __DIR__ . '/../partials/finanzas_nav.php'; ?>

        <?php if ($sin_dueno): ?>
        <div class="alerta alerta--error">
            <i class="fas fa-exclamation-circle"></i>
            <?= count($sin_dueno) === 1 ? 'Hay 1 cuenta activa' : 'Hay ' . count($sin_dueno) . ' cuentas activas' ?>
            sin dueño. Lo que se cargue ahí hay que clasificarlo a mano; asígnales uno
            o desactívalas cuando ya no se usen.
        </div>
        <?php endif; ?>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2><i class="fas fa-building-columns"></i> Cuentas registradas</h2>
            </div>

            <?php if (empty($cuentas)): ?>
            <p class="fin-vacio"><i class="fas fa-inbox"></i> No hay cuentas registradas.</p>
            <?php else: ?>
            <div class="tabla-wrap">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Cuenta</th>
                        <th>De quién es</th>
                        <th>Tipo</th>
                        <th class="num">Entró</th>
                        <th class="num">Salió</th>
                        <th class="num">Diferencia</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cuentas as $c): ?>
                <?php $dif = (float) $c['entradas'] - (float) $c['salidas']; ?>
                <tr class="<?= $c['activa'] ? '' : 'anulado' ?>">
                    <td>
                        <strong><?= htmlspecialchars($c['nombre']) ?></strong>
                        <?php if (!$c['activa']): ?><span class="badge badge--neutro badge--xs">Inactiva</span><?php endif; ?>
                        <?php if (!empty($c['detalle'])): ?>
                        <br><small class="texto-muted"><?= htmlspecialchars($c['detalle']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($c['pertenece'])): ?>
                        <span class="badge badge--xs <?= $c['pertenece'] === 'cnbv_dime' ? 'badge--info' : 'badge--exito' ?>">
                            <?= $duenos[$c['pertenece']] ?>
                        </span>
                        <?php else: ?>
                        <span class="badge badge--xs badge--warning">Sin definir</span>
                        <?php endif; ?>
                        <?php if (!empty($c['titular'])): ?>
                        <br><small class="texto-muted"><?= htmlspecialchars($c['titular']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="texto-muted"><?= $tipos[$c['tipo']] ?? $c['tipo'] ?> · <?= $c['moneda'] === 'VES' ? 'Bs' : 'USD' ?></td>
                    <td class="num texto-verde">$<?= number_format($c['entradas'], 2) ?></td>
                    <td class="num">$<?= number_format($c['salidas'], 2) ?></td>
                    <td class="num"><strong class="<?= $dif < 0 ? 'texto-rojo' : '' ?>"><?= $dif < 0 ? '-' : '' ?>$<?= number_format(abs($dif), 2) ?></strong></td>
                    <td>
                        <button class="btn btn--xs btn--outline" title="Editar"
                                data-editar-cuenta="<?= htmlspecialchars(json_encode([
                                    'id'        => $c['id'],
                                    'nombre'    => $c['nombre'],
                                    'tipo'      => $c['tipo'],
                                    'moneda'    => $c['moneda'],
                                    'pertenece' => $c['pertenece'] ?? '',
                                    'titular'   => $c['titular'],
                                    'detalle'   => $c['detalle'],
                                    'orden'     => $c['orden'],
                                    'activa'    => (int) $c['activa'],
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
                Montos en USD, con ingresos confirmados y gastos activos. Los traslados de la
                CNBV-DIME a los coordinadores todavía no se descuentan aquí: por ahora la
                diferencia de la cuenta de la Convención incluye lo que ya se trasladó.
            </p>
            <?php endif; ?>
        </section>

    </main>
</div>

<!-- Modal: agregar / editar cuenta ─────────────────────────── -->
<div class="modal-overlay" id="modal-cuenta">
    <div class="modal">
        <div class="modal__header">
            <h3><i class="fas fa-building-columns"></i> <span id="titulo-cuenta">Agregar cuenta</span></h3>
            <button class="modal__cerrar" onclick="cerrarModal('modal-cuenta')">&times;</button>
        </div>
        <form method="POST" action="/admin/finanzas/cuenta" id="form-cuenta">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal__body modal__body--scroll">
                <div class="form-grupo">
                    <label>Nombre <span class="req">*</span></label>
                    <input type="text" name="nombre" required maxlength="100"
                           placeholder="Ej: Provincial José Ramos">
                </div>

                <div class="form-grupo">
                    <label>¿De quién es? <span class="req">*</span></label>
                    <select name="pertenece" required>
                        <option value="cnbv_dime">CNBV-DIME (lo que entra aquí va a Traslados)</option>
                        <option value="coordinador">Coordinador</option>
                        <option value="">Sin definir</option>
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Tipo <span class="req">*</span></label>
                        <select name="tipo" required>
                            <?php foreach ($tipos as $v => $t): ?>
                            <option value="<?= $v ?>"><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grupo">
                        <label>Moneda <span class="req">*</span></label>
                        <select name="moneda" required>
                            <option value="VES">Bolívares</option>
                            <option value="USD">Dólares</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Titular</label>
                        <input type="text" name="titular" maxlength="150" placeholder="Ej: José Ramos">
                    </div>
                    <div class="form-grupo">
                        <label>Banco y terminación</label>
                        <input type="text" name="detalle" maxlength="200" placeholder="Ej: Provincial, termina en 5384">
                        <span class="fin-nota">Basta con los últimos 4 dígitos para reconocerla.</span>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Orden en las listas</label>
                        <input type="number" name="orden" min="0" max="127" value="0">
                    </div>
                    <div class="form-grupo">
                        <label><input type="checkbox" name="activa" value="1" checked> Activa</label>
                        <span class="fin-nota">Una cuenta inactiva no sale en los formularios, pero guarda su historial.</span>
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarModal('modal-cuenta')">Cancelar</button>
                <button type="submit" class="btn btn--primario"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function cerrarModal(id) {
    document.getElementById(id).classList.remove('abierto');
}
document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) {
        if (e.target === ov) ov.classList.remove('abierto');
    });
});
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.modal-overlay.abierto').forEach(function (ov) {
        ov.classList.remove('abierto');
    });
});

function modoCuenta(datos) {
    var form = document.getElementById('form-cuenta');
    form.reset();
    form.elements.id.value = '';
    document.getElementById('titulo-cuenta').textContent = datos ? 'Editar cuenta' : 'Agregar cuenta';
    if (datos) {
        Object.keys(datos).forEach(function (campo) {
            var el = form.elements[campo];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!datos[campo];
            else el.value = datos[campo] === null ? '' : datos[campo];
        });
    }
    document.getElementById('modal-cuenta').classList.add('abierto');
}
document.querySelector('[data-modal="modal-cuenta"]').addEventListener('click', function () { modoCuenta(null); });
document.querySelectorAll('[data-editar-cuenta]').forEach(function (b) {
    b.addEventListener('click', function () { modoCuenta(JSON.parse(b.dataset.editarCuenta)); });
});
</script>
