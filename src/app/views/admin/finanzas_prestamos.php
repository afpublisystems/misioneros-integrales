<?php $titulo = 'Préstamos'; ?>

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
                <h1>Préstamos</h1>
                <p>Dinero que entró a caja pero hay que devolver</p>
            </div>
            <button class="btn btn--sm btn--primario" data-modal="modal-prestamo">
                <i class="fas fa-plus"></i> Registrar préstamo
            </button>
        </div>

        <?php include __DIR__ . '/../partials/finanzas_nav.php'; ?>

        <div class="fin-kpis">
            <div class="kpi-card <?= $saldo > 0 ? 'kpi-card--revision' : 'kpi-card--aprobada' ?>">
                <div class="kpi-card__icono"><i class="fas fa-hand-holding-dollar"></i></div>
                <div class="kpi-card__datos">
                    <span class="kpi-card__num">$<?= number_format($saldo, 2) ?></span>
                    <span class="kpi-card__label">Pendiente por devolver</span>
                    <span class="kpi-card__pie">Suma de los préstamos activos</span>
                </div>
            </div>
            <div class="kpi-card kpi-card--neutro">
                <div class="kpi-card__icono"><i class="fas fa-list"></i></div>
                <div class="kpi-card__datos">
                    <span class="kpi-card__num"><?= count(array_filter($prestamos, fn($p) => $p['estatus'] === 'activo')) ?></span>
                    <span class="kpi-card__label">Préstamos activos</span>
                    <span class="kpi-card__pie">de <?= count($prestamos) ?> registrados</span>
                </div>
            </div>
        </div>

        <section class="admin-panel">
            <div class="admin-panel__header">
                <h2><i class="fas fa-hand-holding-dollar"></i> Préstamos registrados</h2>
            </div>

            <?php if (empty($prestamos)): ?>
            <p class="fin-vacio">
                <i class="fas fa-inbox"></i>
                No hay préstamos registrados.
            </p>
            <?php else: ?>
            <div class="tabla-wrap">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Prestamista</th>
                        <th>Para qué</th>
                        <th>Fondo</th>
                        <th>Monto</th>
                        <th>Devuelto</th>
                        <th>Falta</th>
                        <th>Destino</th>
                        <th>Recibido</th>
                        <th>Compromiso</th>
                        <th>Estatus</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($prestamos as $p): ?>
                <?php
                    $devuelto = (float) $p['devuelto_usd'];
                    $falta    = round((float) $p['monto_usd'] - $devuelto, 2);
                    $vencido  = $p['estatus'] === 'activo'
                                && !empty($p['fecha_compromiso'])
                                && $p['fecha_compromiso'] < date('Y-m-d');
                ?>
                <?php $anul_p = $p['estatus'] === 'anulado'; ?>
                <tr class="<?= $anul_p ? 'anulado' : '' ?>">
                    <td>
                        <strong><?= htmlspecialchars($p['prestamista']) ?></strong>
                        <?php if (!empty($p['telefono'])): ?>
                        <br><small class="texto-muted"><?= htmlspecialchars($p['telefono']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($p['concepto']) ?>
                        <?php if (!empty($p['notas'])): ?>
                        <br><small class="texto-muted"><?= htmlspecialchars($p['notas']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="texto-muted"><?= htmlspecialchars($p['fondo_nombre'] ?? '—') ?></td>
                    <td><strong class="<?= $anul_p ? 'monto-anulado' : '' ?>">$<?= number_format($p['monto_usd'], 2) ?></strong></td>
                    <td class="texto-verde">$<?= number_format($devuelto, 2) ?></td>
                    <td class="<?= $falta > 0 ? 'texto-rojo' : 'texto-verde' ?>">$<?= number_format(max($falta, 0), 2) ?></td>
                    <td><?= htmlspecialchars(['cnbv_dime' => 'CNBV-DIME', 'coordinador' => 'Coordinador', 'por_clasificar' => 'Por clasificar'][$p['destino_recepcion'] ?? 'por_clasificar'] ?? 'Por clasificar') ?></td>
                    <td style="white-space:nowrap"><?= date('d/m/Y', strtotime($p['fecha_prestamo'])) ?></td>
                    <td style="white-space:nowrap" class="<?= $vencido ? 'texto-rojo' : 'texto-muted' ?>">
                        <?= $p['fecha_compromiso'] ? date('d/m/Y', strtotime($p['fecha_compromiso'])) : '—' ?>
                        <?php if ($vencido): ?><br><small>vencido</small><?php endif; ?>
                    </td>
                    <td>
                        <?php
                            $clase = match ($p['estatus']) {
                                'pagado'    => 'badge--exito',
                                'condonado' => 'badge--info',
                                'anulado'   => 'badge--peligro',
                                default     => 'badge--warning',
                            };
                        ?>
                        <span class="badge <?= $clase ?>"><?= ucfirst($p['estatus']) ?></span>
                        <?php if ($anul_p && !empty($p['motivo_anulacion'])): ?>
                        <span class="fin-motivo"><?= htmlspecialchars($p['motivo_anulacion']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap">
                        <?php if ($anul_p): ?>
                        <button type="button" class="btn btn--xs btn--outline" title="Reactivar"
                                onclick="reactivarMov('prestamo', <?= $p['id'] ?>)">
                            <i class="fas fa-rotate-left"></i>
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn btn--xs btn--outline" title="Editar"
                                data-editar-prestamo="<?= htmlspecialchars(json_encode([
                                    'id'               => $p['id'],
                                    'prestamista'      => $p['prestamista'],
                                    'telefono'         => $p['telefono'],
                                    'concepto'         => $p['concepto'],
                                    'fondo_id'         => $p['fondo_id'],
                                    'cuenta_id'        => $p['cuenta_id'],
                                    'destino_recepcion' => $p['destino_recepcion'] ?? 'coordinador',
                                    'monto_ves'        => $p['monto_ves'],
                                    'tasa_cambio'      => $p['tasa_cambio'],
                                    'metodo_pago'      => $p['metodo_pago'],
                                    'referencia'       => $p['referencia'],
                                    'monto_usd'        => $p['monto_usd'],
                                    'fecha_prestamo'   => $p['fecha_prestamo'],
                                    'fecha_compromiso' => $p['fecha_compromiso'],
                                    'notas'            => $p['notas'],
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button type="button" class="btn btn--xs btn--outline" title="Anular"
                                onclick="abrirAnular('prestamo', <?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['prestamista'] . ' — $' . number_format($p['monto_usd'], 2)), ENT_QUOTES) ?>')">
                            <i class="fas fa-ban"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="fin-nota" style="padding:0 1.25rem 1.25rem">
                Para abonar a un préstamo, registra un gasto con el rubro
                <strong>Devolución de préstamo</strong> desde Ingresos y gastos.
                El saldo se actualiza solo y el préstamo se marca pagado al completarse.
            </p>
            <?php endif; ?>
        </section>

    </main>
</div>

<!-- Modal: Registrar préstamo ──────────────────────────────── -->
<div class="modal-overlay" id="modal-prestamo">
    <div class="modal modal--ancho">
        <div class="modal__header">
            <h3><i class="fas fa-hand-holding-dollar"></i> <span id="titulo-prestamo">Registrar préstamo</span></h3>
            <button class="modal__cerrar" onclick="cerrarModal('modal-prestamo')">&times;</button>
        </div>
        <form method="POST" action="/admin/finanzas/prestamo" id="form-prestamo">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="prestamo-id" value="">
            <div class="modal__body modal__body--scroll">
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Quién prestó <span class="req">*</span></label>
                        <input type="text" name="prestamista" required maxlength="150">
                    </div>
                    <div class="form-grupo">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" maxlength="30">
                    </div>
                </div>

                <div class="form-grupo">
                    <label>Para qué <span class="req">*</span></label>
                    <input type="text" name="concepto" required maxlength="200"
                           placeholder="Ej: Compra de franelas de los participantes">
                </div>

                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Fondo</label>
                        <select name="fondo_id">
                            <option value="">Sin etiquetar</option>
                            <?php foreach ($fondos as $f): ?>
                            <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grupo">
                        <label>Entró a</label>
                        <select name="cuenta_id">
                            <option value="">Sin especificar</option>
                            <?php foreach ($cuentas as $c): ?>
                            <option value="<?= $c['id'] ?>" data-pertenece="<?= $c['pertenece'] ?? '' ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-grupo">
                    <label>¿Quién recibió el préstamo? <span class="req">*</span></label>
                    <select name="destino_recepcion" required>
                        <option value="coordinador" selected>Cuenta / efectivo de un coordinador</option>
                        <option value="cnbv_dime">Cuenta / caja CNBV-DIME</option>
                        <option value="por_clasificar">Por clasificar</option>
                    </select>
                    <span class="fin-nota">Si la cuenta elegida tiene dueño, esto sale de la cuenta.</span>
                </div>

                <div class="form-grid-3">
                    <div class="form-grupo">
                        <label>Monto USD</label>
                        <input type="number" name="monto_usd" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-grupo">
                        <label>Monto Bs</label>
                        <input type="number" name="monto_ves" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-grupo">
                        <label>Tasa</label>
                        <input type="number" name="tasa_cambio" step="0.0001" min="0" placeholder="Bs por USD">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-grupo">
                        <label>Método <span class="req">*</span></label>
                        <select name="metodo_pago" required>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="zelle">Zelle</option>
                            <option value="pago_movil">Pago Móvil</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div class="form-grupo">
                        <label>Fecha del préstamo <span class="req">*</span></label>
                        <input type="date" name="fecha_prestamo" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-grupo">
                        <label>Fecha de devolución</label>
                        <input type="date" name="fecha_compromiso">
                    </div>
                </div>

                <div class="form-grupo">
                    <label>Referencia</label>
                    <input type="text" name="referencia" maxlength="100">
                </div>
                <div class="form-grupo">
                    <label>Notas</label>
                    <textarea name="notas" rows="2" maxlength="500"></textarea>
                </div>

                <p class="fin-nota">
                    Al guardar, el monto entra como ingreso a caja y queda registrado como deuda.
                    El disponible real del programa lo descuenta automáticamente.
                </p>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarModal('modal-prestamo')">Cancelar</button>
                <button type="submit" class="btn btn--primario"><i class="fas fa-save"></i> <span id="btn-prestamo">Registrar</span></button>
            </div>
        </form>
    </div>
</div>

<script>
function cerrarModal(id) {
    document.getElementById(id).classList.remove('abierto');
}
// Cerrar al hacer clic en el fondo, fuera del cuadro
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
document.querySelectorAll('[data-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (btn.dataset.modal === 'modal-prestamo') { modoPrestamo(null); return; }
        document.getElementById(btn.dataset.modal).classList.add('abierto');
    });
});
// ── Editar préstamo: mismo modal, precargado ────────────────
function modoPrestamo(datos) {
    var form = document.getElementById('form-prestamo');
    var esEdicion = !!datos;
    form.action = esEdicion ? '/admin/finanzas/prestamo/editar' : '/admin/finanzas/prestamo';
    document.getElementById('titulo-prestamo').textContent = esEdicion ? 'Editar préstamo' : 'Registrar préstamo';
    document.getElementById('btn-prestamo').textContent    = esEdicion ? 'Guardar cambios' : 'Registrar';
    if (esEdicion) {
        Object.keys(datos).forEach(function (campo) {
            var el = form.elements[campo];
            if (!el || campo === 'id') return;
            el.value = (datos[campo] === null || datos[campo] === undefined) ? '' : datos[campo];
        });
        document.getElementById('prestamo-id').value = datos.id;
    } else {
        form.reset();
        document.getElementById('prestamo-id').value = '';
    }
    document.getElementById('modal-prestamo').classList.add('abierto');
}

document.querySelectorAll('[data-editar-prestamo]').forEach(function (b) {
    b.addEventListener('click', function () {
        modoPrestamo(JSON.parse(b.dataset.editarPrestamo));
    });
});

</script>
