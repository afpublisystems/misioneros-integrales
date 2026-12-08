<?php
/**
 * Ficha de Postulante — hoja imprimible / exportable a PDF
 * Pensada para compartir con aliados y personas que quieran apoyar.
 * Se renderiza sin layout (renderParcial): es un documento HTML completo.
 */

// ── Etiquetas legibles ────────────────────────────────────────
$civil = [
    'soltero' => 'Soltero/a', 'casado' => 'Casado/a',
    'viudo' => 'Viudo/a', 'divorciado' => 'Divorciado/a',
];
$nivel = [
    'bachiller' => 'Bachiller', 'tecnico' => 'Técnico',
    'universitario' => 'Universitario', 'postgrado' => 'Postgrado',
];
$etapas_label = [
    'solicitud_formal'      => 'Solicitud formal',
    'evaluacion_documental' => 'Evaluación documental',
    'test_vocacional'       => 'Test vocacional',
    'entrevista_personal'   => 'Entrevista personal',
    'confirmacion_admision' => 'Confirmación de admisión',
];
$estatus_label = [
    'pendiente' => 'Pendiente', 'en_proceso' => 'En proceso',
    'aprobado' => 'Aprobado', 'rechazado' => 'No aprobado',
];

// Indexar flujo por etapa
$flujo_idx = [];
foreach ($flujo as $f) { $flujo_idx[$f['etapa']] = $f; }

$nombre_completo = trim($aspirante['nombres'] . ' ' . $aspirante['apellidos']);

// ── Resumen de presentación (armado con datos reales) ─────────
$g = $aspirante['genero'] === 'femenino' ? 'a' : 'o';
$civil_genero = [
    'soltero' => "solter{$g}", 'casado' => "casad{$g}",
    'viudo' => "viud{$g}", 'divorciado' => "divorciad{$g}",
];
$frases = [];
$frases[] = "{$nombre_completo}, de {$aspirante['edad']} años, "
    . "es " . ($civil_genero[$aspirante['estado_civil']] ?? $aspirante['estado_civil'])
    . " y reside en " . htmlspecialchars($aspirante['ciudad_origen'])
    . ($aspirante['estado_origen'] ? ", estado " . htmlspecialchars($aspirante['estado_origen']) : '') . ".";
$frases[] = "Es miembro de " . htmlspecialchars($aspirante['iglesia'])
    . ", bajo el pastorado de " . htmlspecialchars($aspirante['pastor'])
    . ", y lleva {$aspirante['anos_bautizado']} "
    . ($aspirante['anos_bautizado'] == 1 ? 'año' : 'años') . " bautizad{$g}.";
if (!empty($aspirante['compromiso_movilidad'])) {
    $frases[] = "Manifiesta disposición para movilizarse durante el itinerario del programa.";
}
$resumen = implode(' ', $frases);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ficha de Postulante — <?= htmlspecialchars($nombre_completo) ?></title>
<?php include __DIR__ . '/../partials/ficha_estilos.php'; ?>
</head>
<body>

<div class="toolbar">
    <button class="btn-print" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
    <a class="btn-back" href="/admin/candidatos?ver=<?= $aspirante['id'] ?>">← Volver al detalle</a>
</div>

<div class="hoja">

    <!-- Encabezado institucional -->
    <div class="ficha-head">
        <img src="/public/assets/logos/logo-mi-w.png" alt="Misioneros Integrales" class="ficha-head__logo">
        <div class="ficha-head__txt">
            <h1>FICHA DE POSTULANTE</h1>
            <p>Programa de Formación Misioneros Integrales · CNBV / DIME</p>
        </div>
        <div class="ficha-head__num">
            Registro N.° <?= $aspirante['id'] ?><br>
            <?= date('d/m/Y', strtotime($aspirante['created_at'])) ?>
        </div>
    </div>

    <!-- Identidad -->
    <div class="identidad">
        <?php if ($foto_ruta): ?>
            <img src="<?= htmlspecialchars($foto_ruta) ?>" alt="Foto" class="foto">
        <?php else: ?>
            <div class="foto foto--vacia">👤</div>
        <?php endif; ?>
        <div class="identidad__datos">
            <h2><?= htmlspecialchars($nombre_completo) ?></h2>
            <div class="identidad__sub">
                <?= htmlspecialchars($aspirante['ciudad_origen']) ?><?= $aspirante['estado_origen'] ? ', ' . htmlspecialchars($aspirante['estado_origen']) : '' ?>
            </div>
            <div class="chips">
                <span class="chip"><?= $aspirante['edad'] ?> años</span>
                <span class="chip"><?= ucfirst($aspirante['genero']) ?></span>
                <span class="chip"><?= $civil[$aspirante['estado_civil']] ?? $aspirante['estado_civil'] ?></span>
                <span class="chip"><?= (int)$aspirante['hijos'] ?> hijo<?= $aspirante['hijos'] == 1 ? '' : 's' ?></span>
                <span class="chip"><?= $nivel[$aspirante['nivel_academico']] ?? $aspirante['nivel_academico'] ?></span>
            </div>
            <span class="badge-estatus"><?= ucfirst(str_replace('_', ' ', $aspirante['estatus'])) ?></span>
        </div>
    </div>

    <!-- Resumen de presentación -->
    <div class="seccion">
        <div class="seccion__titulo">Resumen de presentación</div>
        <p class="resumen"><?= $resumen ?></p>
    </div>

    <!-- Datos eclesiales -->
    <div class="seccion">
        <div class="seccion__titulo">Vida eclesial</div>
        <div class="datos-grid">
            <div class="dato"><div class="dato__label">Iglesia</div><div class="dato__val"><?= htmlspecialchars($aspirante['iglesia']) ?></div></div>
            <div class="dato"><div class="dato__label">Pastor</div><div class="dato__val"><?= htmlspecialchars($aspirante['pastor']) ?></div></div>
            <div class="dato"><div class="dato__label">Años bautizado</div><div class="dato__val"><?= $aspirante['anos_bautizado'] ?></div></div>
            <div class="dato"><div class="dato__label">Disposición a movilizarse</div><div class="dato__val"><?= !empty($aspirante['compromiso_movilidad']) ? 'Sí' : 'No' ?></div></div>
        </div>
    </div>

    <!-- Contacto -->
    <div class="seccion">
        <div class="seccion__titulo">Contacto</div>
        <div class="datos-grid">
            <div class="dato"><div class="dato__label">Cédula</div><div class="dato__val"><?= htmlspecialchars($aspirante['cedula']) ?></div></div>
            <div class="dato"><div class="dato__label">Teléfono</div><div class="dato__val"><?= htmlspecialchars($aspirante['telefono']) ?></div></div>
            <div class="dato"><div class="dato__label">Correo</div><div class="dato__val"><?= htmlspecialchars($aspirante['email'] ?? '—') ?></div></div>
            <div class="dato"><div class="dato__label">Teléfono del pastor</div><div class="dato__val"><?= htmlspecialchars($aspirante['telefono_pastor']) ?></div></div>
        </div>
    </div>

    <!-- Perfil vocacional -->
    <?php if ($scoring): ?>
    <div class="seccion">
        <div class="seccion__titulo">Perfil vocacional (test de aptitudes)</div>
        <?php foreach ($scoring['dimensiones'] as $dim): if ($dim['score'] === null) continue; ?>
        <div class="dim">
            <div class="dim__top">
                <span><?= htmlspecialchars($dim['nombre']) ?></span>
                <span><strong><?= $dim['score'] ?>%</strong></span>
            </div>
            <div class="dim__bar"><div class="dim__fill" style="width:<?= $dim['score'] ?>%"></div></div>
        </div>
        <?php endforeach; ?>
        <?php if (!empty($scoring['fortalezas'])): ?>
        <div class="fortalezas">
            <strong>Fortalezas:</strong> <?= htmlspecialchars(implode(', ', $scoring['fortalezas'])) ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Estado del proceso -->
    <div class="seccion">
        <div class="seccion__titulo">Estado del proceso de selección</div>
        <div class="proceso">
            <?php $n = 1; foreach ($etapas_label as $clave => $label):
                $est = $flujo_idx[$clave]['estatus'] ?? 'pendiente'; ?>
            <div class="etapa etapa--<?= $est ?>">
                <div class="etapa__punto"><?= $est === 'aprobado' ? '✓' : $n ?></div>
                <div><?= $label ?></div>
                <div class="etapa__estado"><?= $estatus_label[$est] ?? $est ?></div>
            </div>
            <?php $n++; endforeach; ?>
        </div>
    </div>

    <!-- Pie -->
    <div class="ficha-pie">
        <span>misionerosintegrales.com · misionerosintegrales.cnbv@gmail.com</span>
        <span>Contacto: 0424-5886540 / 0424-5905392</span>
    </div>

</div>

</body>
</html>
