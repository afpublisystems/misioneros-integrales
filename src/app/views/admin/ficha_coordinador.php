<?php
/**
 * Ficha de Coordinador — hoja imprimible / exportable a PDF para
 * presentar al equipo a aliados y donantes. Documento HTML completo
 * (renderParcial), con el mismo formato que la ficha de postulante.
 */
$nombre   = trim($c['nombres'] . ' ' . $c['apellidos']);
$lugar    = implode(', ', array_filter([$c['ciudad'], $c['estado']]));
$lineas   = fn(?string $t) => array_values(array_filter(array_map('trim', explode("\n", (string) $t))));
$formacion   = $lineas($c['formacion']);
$trayectoria = $lineas($c['trayectoria']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ficha de Coordinador — <?= htmlspecialchars($nombre) ?></title>
<?php include __DIR__ . '/../partials/ficha_estilos.php'; ?>
<style>
    .lista { margin: 0; padding-left: 1.1rem; font-size: .9rem; }
    .lista li { margin: .2rem 0; }
</style>
</head>
<body>

<div class="toolbar">
    <button class="btn-print" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
    <a class="btn-back" href="/admin/coordinadores">← Volver</a>
</div>

<div class="hoja">

    <div class="ficha-head">
        <img src="/public/assets/logos/logo-mi-w.png" alt="Misioneros Integrales" class="ficha-head__logo">
        <div class="ficha-head__txt">
            <h1>FICHA DE COORDINACIÓN</h1>
            <p>Programa de Formación Misioneros Integrales · CNBV / DIME</p>
        </div>
    </div>

    <div class="identidad">
        <?php if ($c['foto']): ?>
            <img src="<?= htmlspecialchars($c['foto']) ?>" alt="Foto" class="foto">
        <?php else: ?>
            <div class="foto foto--vacia">👤</div>
        <?php endif; ?>
        <div class="identidad__datos">
            <h2><?= htmlspecialchars($nombre) ?></h2>
            <div class="identidad__sub"><?= htmlspecialchars($c['cargo']) ?></div>
            <div class="chips">
                <?php if ($lugar): ?><span class="chip"><?= htmlspecialchars($lugar) ?></span><?php endif; ?>
                <?php if ($c['anos_ministerio'] !== null): ?>
                <span class="chip"><?= (int) $c['anos_ministerio'] ?> <?= $c['anos_ministerio'] == 1 ? 'año' : 'años' ?> en el ministerio</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($c['presentacion']): ?>
    <div class="seccion">
        <div class="seccion__titulo">Presentación</div>
        <p class="resumen"><?= nl2br(htmlspecialchars($c['presentacion'])) ?></p>
    </div>
    <?php endif; ?>

    <?php if ($c['iglesia'] || $c['pastor']): ?>
    <div class="seccion">
        <div class="seccion__titulo">Vida eclesial</div>
        <div class="datos-grid">
            <div class="dato"><div class="dato__label">Iglesia</div><div class="dato__val"><?= htmlspecialchars($c['iglesia'] ?? '—') ?></div></div>
            <div class="dato"><div class="dato__label">Pastor</div><div class="dato__val"><?= htmlspecialchars($c['pastor'] ?? '—') ?></div></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($formacion): ?>
    <div class="seccion">
        <div class="seccion__titulo">Formación</div>
        <ul class="lista"><?php foreach ($formacion as $l): ?><li><?= htmlspecialchars($l) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <?php if ($trayectoria): ?>
    <div class="seccion">
        <div class="seccion__titulo">Trayectoria ministerial</div>
        <ul class="lista"><?php foreach ($trayectoria as $l): ?><li><?= htmlspecialchars($l) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <?php if ($c['telefono'] || $c['email']): ?>
    <div class="seccion">
        <div class="seccion__titulo">Contacto</div>
        <div class="datos-grid">
            <?php if ($c['telefono']): ?><div class="dato"><div class="dato__label">Teléfono</div><div class="dato__val"><?= htmlspecialchars($c['telefono']) ?></div></div><?php endif; ?>
            <?php if ($c['email']): ?><div class="dato"><div class="dato__label">Correo</div><div class="dato__val"><?= htmlspecialchars($c['email']) ?></div></div><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="ficha-pie">
        <span>misionerosintegrales.com · misionerosintegrales.cnbv@gmail.com</span>
        <span>Contacto: 0424-5886540 / 0424-5905392</span>
    </div>

</div>

</body>
</html>
