<?php $titulo = 'Mis Notas'; ?>

<div class="dashboard-layout">

    <aside class="dash-sidebar">
        <div class="dash-sidebar__user">
            <div class="dash-sidebar__avatar">
                <?= mb_strtoupper(mb_substr($_SESSION['usuario_nombre'], 0, 1)) ?>
            </div>
            <div class="dash-sidebar__info">
                <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong>
                <span class="badge badge--<?= $aspirante['estatus'] ?? 'borrador' ?>">
                    <?= ucfirst(str_replace('_', ' ', $aspirante['estatus'] ?? 'borrador')) ?>
                </span>
            </div>
        </div>
        <nav class="dash-nav">
            <?php $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>
            <a href="/candidato/dashboard"  class="dash-nav__item <?= $uri === '/candidato/dashboard' ? 'activo' : '' ?>">
                <i class="fas fa-tachometer-alt"></i> Mi Dashboard
            </a>
            <a href="/candidato/perfil" class="dash-nav__item <?= str_starts_with($uri, '/candidato/perfil') ? 'activo' : '' ?>">
                <i class="fas fa-user-edit"></i> Mi Perfil
            </a>
            <a href="/candidato/documentos" class="dash-nav__item <?= $uri === '/candidato/documentos' ? 'activo' : '' ?>">
                <i class="fas fa-folder-open"></i> Documentos
            </a>
            <a href="/candidato/test" class="dash-nav__item <?= $uri === '/candidato/test' ? 'activo' : '' ?>">
                <i class="fas fa-clipboard-list"></i> Test Vocacional
            </a>
            <a href="/candidato/pagos" class="dash-nav__item">
                <i class="fas fa-dollar-sign"></i> Mis Pagos
            </a>
            <a href="/candidato/notas" class="dash-nav__item activo">
                <i class="fas fa-graduation-cap"></i> Mis Notas
            </a>
            <a href="/logout" class="dash-nav__item dash-nav__item--logout">
                <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </a>
        </nav>
    </aside>

    <main class="dash-main">

        <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alerta alerta--<?= $_SESSION['flash']['tipo'] ?>">
            <i class="fas fa-<?= $_SESSION['flash']['tipo'] === 'exito' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
        </div>
        <?php unset($_SESSION['flash']); endif; ?>

        <div class="dash-page-header">
            <h1><i class="fas fa-graduation-cap"></i> Mis Notas</h1>
            <p>Notas definitivas de cada materia · escala de 1 a 20, apruebas con <?= NotaModel::APROBADO ?></p>
        </div>

        <?php
        $grupos = [];
        foreach ($notas as $n) {
            $grupos['Ciclo ' . $n['ciclo'] . ' · Trimestre ' . $n['trimestre']][] = $n;
        }
        $fmt = fn($v) => number_format((float) $v, 2, ',', '.');
        ?>

        <?php if (!$grupos): ?>
        <div class="dash-card" style="text-align:center;padding:3rem">
            <i class="fas fa-book-open" style="font-size:2.5rem;color:#6b7280;margin-bottom:1rem"></i>
            <p>
                <?= ($aspirante['estatus'] ?? '') === 'aprobada'
                    ? 'Todavía no hay materias cargadas para tu cohorte.'
                    : 'Tus notas aparecerán aquí cuando empieces a cursar.' ?>
            </p>
        </div>
        <?php endif; ?>

        <?php foreach ($grupos as $titulo_grupo => $filas):
            $con_nota = array_filter(array_column($filas, 'nota'), fn($v) => $v !== null);
            $prom     = $con_nota ? array_sum($con_nota) / count($con_nota) : null;
        ?>
        <div class="dash-card" style="margin-top:1.5rem">
            <h2 style="margin-bottom:1rem"><?= $titulo_grupo ?></h2>
            <div class="tabla-wrap">
            <table class="tabla">
                <thead><tr><th>Materia</th><th style="text-align:right">Nota</th><th>Condición</th></tr></thead>
                <tbody>
                <?php foreach ($filas as $f): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($f['nombre']) ?>
                        <?php if (!empty($f['profesor'])): ?><br><small class="texto-muted"><?= htmlspecialchars($f['profesor']) ?></small><?php endif; ?>
                    </td>
                    <td style="text-align:right"><strong><?= $f['nota'] !== null ? $fmt($f['nota']) : '—' ?></strong></td>
                    <td>
                        <?php if ($f['nota'] === null): ?>
                        <span class="texto-muted">Pendiente</span>
                        <?php elseif ($f['nota'] >= NotaModel::APROBADO): ?>
                        <span style="color:#16a34a;font-weight:600">Aprobada</span>
                        <?php else: ?>
                        <span style="color:#dc2626;font-weight:600">Reprobada</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php if ($prom !== null): ?>
            <p style="margin-top:.75rem;text-align:right">Promedio del trimestre: <strong><?= $fmt($prom) ?></strong></p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

    </main>
</div>
