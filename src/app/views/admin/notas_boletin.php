<?php
/**
 * Boletín de notas de un misionero — hoja para imprimir o guardar en PDF.
 */
$grupos = [];
foreach ($notas as $n) {
    $grupos['Ciclo ' . $n['ciclo'] . ' · Trimestre ' . $n['trimestre']][] = $n;
}
$cargadas = array_filter(array_column($notas, 'nota'), fn($v) => $v !== null);
$general  = $cargadas ? array_sum($cargadas) / count($cargadas) : null;
$fmt      = fn($v) => number_format((float) $v, 2, ',', '.');
?>
<?php include __DIR__ . '/../partials/informe_estilos.php'; ?>

<div class="hoja__acciones">
    <a href="<?= htmlspecialchars($volver) ?>"><i class="fas fa-arrow-left"></i> Volver</a>
    <button class="primario" onclick="window.print()"><i class="fas fa-print"></i> Imprimir / PDF</button>
</div>

<div class="hoja inf">

    <div class="inf-head">
        <img src="/public/assets/logos/logo-mi-completo-w.png" alt="Misioneros Integrales">
        <div>
            <div class="t1">Boletín de calificaciones · <?= (int) $aspirante['cohorte'] ?>ª cohorte</div>
            <h1><?= htmlspecialchars($aspirante['nombres'] . ' ' . $aspirante['apellidos']) ?></h1>
            <div class="t2">
                <?= !empty($aspirante['cedula']) ? 'C.I. ' . htmlspecialchars($aspirante['cedula']) . ' · ' : '' ?>
                Escala de 1 a 20, aprueba con <?= NotaModel::APROBADO ?>
            </div>
        </div>
    </div>

    <?php if (!$notas): ?>
    <p style="margin-top:1.5rem">Todavía no hay materias registradas para esta cohorte.</p>
    <?php endif; ?>

    <?php foreach ($grupos as $titulo_grupo => $filas):
        $con_nota = array_filter(array_column($filas, 'nota'), fn($v) => $v !== null);
        $prom     = $con_nota ? array_sum($con_nota) / count($con_nota) : null;
    ?>
    <h2><?= $titulo_grupo ?></h2>
    <table>
        <thead><tr><th>Materia</th><th>Profesor</th><th>Nota</th><th>Condición</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['nombre']) ?></td>
                <td><?= htmlspecialchars($f['profesor'] ?? '') ?></td>
                <td><?= $f['nota'] !== null ? $fmt($f['nota']) : '—' ?></td>
                <td><?= $f['nota'] === null ? 'Pendiente' : ($f['nota'] >= NotaModel::APROBADO ? 'Aprobada' : 'Reprobada') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($prom !== null): ?>
        <tfoot><tr><td colspan="2">Promedio del trimestre</td><td><?= $fmt($prom) ?></td><td></td></tr></tfoot>
        <?php endif; ?>
    </table>
    <?php endforeach; ?>

    <?php if ($general !== null && count($grupos) > 1): ?>
    <p style="margin-top:14px;font-size:14px"><strong>Promedio general: <?= $fmt($general) ?></strong></p>
    <?php endif; ?>

    <footer>Misioneros Integrales · CNBV-DIME · Emitido el <?= date('d/m/Y') ?></footer>
</div>
