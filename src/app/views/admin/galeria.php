<?php
// Flash messages
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$es_admin = $_SESSION['usuario_rol'] === 'admin';
?>

<div class="admin-layout">

    <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

    <main class="admin-main">

<div class="admin-header">
    <div>
        <h1><?= htmlspecialchars($titulo) ?></h1>
        <p>Fotos y videos organizados por álbum</p>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
    <button type="button" class="btn btn--verde" onclick="abrirAlbum(null)">
        <i class="fas fa-plus"></i> Nuevo álbum
    </button>
    <button type="button" class="btn btn--outline" onclick="alternarEventos()">
        <i class="fas fa-layer-group"></i> Eventos
    </button>
    <?php if ($es_admin): ?>
    <button type="button" class="btn btn--outline" onclick="alternarCiudades()">
        <i class="fas fa-city"></i> Editar ciudades
    </button>
    <?php endif; ?>
    </div>
</div>

<?php if ($flash): ?>
<div class="alerta alerta--<?= $flash['tipo'] ?>">
    <i class="fas <?= $flash['tipo'] === 'exito' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
    <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Eventos: juntan álbumes de una misma ocasión ──────────── -->
<section class="admin-panel" id="panel-eventos" hidden style="margin-bottom:1.5rem">
    <div class="admin-panel__header">
        <h2><i class="fas fa-layer-group"></i> Eventos</h2>
        <button type="button" class="btn btn--sm btn--verde" onclick="abrirEvento(null)">
            <i class="fas fa-plus"></i> Nuevo evento
        </button>
    </div>
    <p class="ciudades-nota">
        Un evento junta varios álbumes de una misma ocasión, por ejemplo las 4 semanas de prácticas en Carayaca.
        En el sitio salen juntos en una sola tarjeta. Cada álbum se mete en su evento desde <strong>Editar</strong>.
    </p>
    <?php if (empty($eventos)): ?>
    <p class="ciudades-nota" style="padding-bottom:1.25rem">Todavía no hay eventos.</p>
    <?php else: ?>
    <div class="tabla-wrap">
        <table class="tabla">
            <thead><tr><th>Evento</th><th>Álbumes</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($eventos as $ev): ?>
            <tr>
                <td><strong><?= htmlspecialchars($ev['titulo']) ?></strong>
                    <?php if ($ev['descripcion']): ?><br><small style="color:#64748b"><?= htmlspecialchars(mb_strimwidth($ev['descripcion'], 0, 110, '…')) ?></small><?php endif; ?></td>
                <td><?= (int) $ev['total_albumes'] ?></td>
                <td style="white-space:nowrap;text-align:right">
                    <a href="/galeria?evento=<?= $ev['id'] ?>" target="_blank" class="btn btn--sm btn--outline" title="Ver en el sitio"><i class="fas fa-up-right-from-square"></i></a>
                    <button type="button" class="btn btn--sm btn--outline" title="Editar"
                            data-evento="<?= htmlspecialchars(json_encode(['id' => $ev['id'], 'titulo' => $ev['titulo'], 'descripcion' => $ev['descripcion']], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fas fa-pen"></i>
                    </button>
                    <form method="POST" action="/admin/galeria" style="display:inline"
                          onsubmit="return confirm('¿Eliminar el evento «<?= htmlspecialchars(addslashes($ev['titulo']), ENT_QUOTES) ?>»? Sus álbumes y fotos no se borran, siguen en su ciudad.')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="eliminar_evento">
                        <input type="hidden" name="evento_id" value="<?= $ev['id'] ?>">
                        <button type="submit" class="btn btn--sm btn--outline" title="Eliminar"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<div class="modal-overlay" id="modal-evento" style="display:none" onclick="if (event.target === this) cerrarEvento()">
    <div class="modal" style="max-width:520px">
        <div class="modal__header">
            <h3><i class="fas fa-layer-group"></i> <span id="evento-titulo-modal">Nuevo evento</span></h3>
            <button type="button" class="modal__cerrar" onclick="cerrarEvento()">&times;</button>
        </div>
        <form method="POST" action="/admin/galeria" id="form-evento">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="guardar_evento">
            <input type="hidden" name="evento_id" value="">
            <div class="modal__body">
                <div class="form-grupo">
                    <label>Nombre *</label>
                    <input type="text" name="titulo" required maxlength="150" placeholder="Ej. Prácticas en Carayaca">
                </div>
                <div class="form-grupo">
                    <label>De qué se trató</label>
                    <textarea name="descripcion" rows="3" maxlength="600" placeholder="Sale arriba del evento en el sitio"></textarea>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarEvento()">Cancelar</button>
                <button type="submit" class="btn btn--verde"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php if ($es_admin): ?>
<!-- Ciudades del itinerario ─────────────────────────────────── -->
<section class="admin-panel" id="panel-ciudades" style="display:none;margin-bottom:1.5rem">
    <div class="admin-panel__header">
        <h2><i class="fas fa-city"></i> Ciudades del itinerario</h2>
        <button type="button" class="btn btn--sm btn--verde" onclick="abrirCiudad(null)">
            <i class="fas fa-plus"></i> Agregar ciudad
        </button>
    </div>
    <p class="ciudades-nota">
        Las activas salen en la galería pública y en el registro de evangelismo, en este orden.
        Una ciudad no se borra porque puede tener fotos y personas registradas: si ya no van, desactívala.
    </p>
    <div class="tabla-wrap">
        <table class="tabla">
            <thead>
                <tr><th>Orden</th><th>Ciudad</th><th>Estado</th><th>Meses</th><th>Fechas</th><th></th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($sedes as $sede): ?>
            <tr class="<?= $sede['activa'] ? '' : 'ciudad-inactiva' ?>">
                <td><?= (int) $sede['orden'] ?></td>
                <td><strong><?= htmlspecialchars($sede['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($sede['estado']) ?></td>
                <td><?= htmlspecialchars($sede['mes']) ?></td>
                <td style="white-space:nowrap">
                    <?php if ($sede['fecha_inicio'] || $sede['fecha_fin']): ?>
                    <?= $sede['fecha_inicio'] ? date('d/m/Y', strtotime($sede['fecha_inicio'])) : '…' ?>
                    – <?= $sede['fecha_fin'] ? date('d/m/Y', strtotime($sede['fecha_fin'])) : '…' ?>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <span class="badge <?= $sede['activa'] ? 'badge--aprobada' : 'badge--borrador' ?>">
                        <?= $sede['activa'] ? 'Activa' : 'Inactiva' ?>
                    </span>
                </td>
                <td>
                    <button type="button" class="btn btn--sm btn--outline" title="Editar"
                            data-ciudad="<?= htmlspecialchars(json_encode([
                                'id'           => $sede['id'],
                                'nombre'       => $sede['nombre'],
                                'estado'       => $sede['estado'],
                                'mes'          => $sede['mes'],
                                'orden'        => $sede['orden'],
                                'fecha_inicio' => $sede['fecha_inicio'],
                                'fecha_fin'    => $sede['fecha_fin'],
                                'activa'       => (int) $sede['activa'],
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fas fa-pen"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal: ciudad ───────────────────────────────────────────── -->
<div class="modal-overlay" id="modal-ciudad" style="display:none"
     onclick="if (event.target === this) cerrarCiudad()">
    <div class="modal" style="max-width:560px">
        <div class="modal__header">
            <h3><i class="fas fa-city"></i> <span id="ciudad-titulo">Agregar ciudad</span></h3>
            <button type="button" class="modal__cerrar" onclick="cerrarCiudad()">&times;</button>
        </div>
        <form method="POST" action="/admin/galeria/sede" id="form-ciudad">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <div class="modal__body">
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Ciudad <span class="req">*</span></label>
                        <input type="text" name="nombre" maxlength="100" required placeholder="Ej: Los Teques">
                    </div>
                    <div class="form-grupo">
                        <label>Estado <span class="req">*</span></label>
                        <input type="text" name="estado" maxlength="100" required placeholder="Ej: Miranda">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Meses <span class="req">*</span></label>
                        <input type="text" name="mes" maxlength="50" required placeholder="Ej: Septiembre">
                    </div>
                    <div class="form-grupo">
                        <label>Orden en el itinerario <span class="req">*</span></label>
                        <input type="number" name="orden" min="1" max="99" required>
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Desde</label>
                        <input type="date" name="fecha_inicio">
                    </div>
                    <div class="form-grupo">
                        <label>Hasta</label>
                        <input type="date" name="fecha_fin">
                    </div>
                </div>
                <p class="ciudades-nota" style="padding:0;margin:-.5rem 0 1rem">
                    Con las fechas, el registro de evangelismo marca sola esta ciudad mientras el grupo esté ahí.
                </p>
                <label class="check-label">
                    <input type="checkbox" name="activa" value="1" checked>
                    <span><strong>Activa</strong>: sale en la galería pública y en evangelismo</span>
                </label>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarCiudad()">Cancelar</button>
                <button type="submit" class="btn btn--verde"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$fecha_larga = function (?string $f): string {
    if (!$f) return 'Sin fecha';
    $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return (int) date('j', $t) . ' de ' . $meses[(int) date('n', $t)] . ' ' . date('Y', $t);
};
$sedes_activas = array_filter($sedes, fn($s) => $s['activa'] || ($album && $s['id'] == $album['sede_id']));
$conteo = fn($a) => (int) $a['fotos'] . ' foto' . ($a['fotos'] == 1 ? '' : 's')
                  . ($a['videos'] ? ' · ' . (int) $a['videos'] . ' video' . ($a['videos'] == 1 ? '' : 's') : '');
?>

<?php if (!$album): ?>
<!-- Álbumes, agrupados por ciudad ─────────────────────────── -->
<?php if (empty($albumes)): ?>
<div class="gal-bienvenida">
    <i class="fas fa-images"></i>
    <h2>Arma el primer álbum</h2>
    <p>Ponle nombre, elige la ciudad y suelta las fotos. Todo en una sola pantalla.</p>
    <button type="button" class="btn btn--verde" onclick="abrirAlbum(null)"><i class="fas fa-plus"></i> Nuevo álbum</button>
</div>
<?php else: ?>
<p class="gal-ayuda"><i class="fas fa-up-down-left-right"></i> Arrastra los álbumes para ordenarlos. Así mismo salen en el sitio, dentro de cada ciudad.</p>

<?php foreach ($sedes as $sede):
    $de_sede = array_filter($albumes, fn($a) => $a['sede_id'] == $sede['id']);
    if (!$de_sede) continue; ?>
<section class="gal-ciudad">
    <h2 class="gal-ciudad__titulo">
        <span><?= (int) $sede['orden'] ?></span> <?= htmlspecialchars($sede['nombre']) ?>
        <small><?= htmlspecialchars($sede['mes']) ?> · <?= count($de_sede) ?> álbum<?= count($de_sede) === 1 ? '' : 'es' ?></small>
    </h2>
    <div class="alb-grid" data-ordenar-albumes>
        <?php foreach ($de_sede as $a): ?>
        <a href="/admin/galeria?album=<?= $a['id'] ?>" class="alb-card <?= $a['publicado'] ? '' : 'alb-card--oculto' ?>" data-id="<?= $a['id'] ?>">
            <div class="alb-card__portada">
                <?php if ($a['portada']): ?>
                <img src="<?= htmlspecialchars($a['portada']) ?>" alt="" loading="lazy" draggable="false">
                <?php else: ?>
                <i class="fas fa-images"></i>
                <?php endif; ?>
                <div class="alb-card__marcas">
                    <?php if ($a['destacado']): ?><span class="marca marca--dorada"><i class="fas fa-star"></i> Destacado</span><?php endif; ?>
                    <?php if (!$a['publicado']): ?><span class="marca"><i class="fas fa-eye-slash"></i> No publicado</span><?php endif; ?>
                    <?php if ($a['evento_titulo']): ?><span class="marca"><i class="fas fa-layer-group"></i> <?= htmlspecialchars(mb_strimwidth($a['evento_titulo'], 0, 28, '…')) ?></span><?php endif; ?>
                </div>
                <span class="alb-card__asa" title="Arrastra para ordenar"><i class="fas fa-grip-vertical"></i></span>
            </div>
            <div class="alb-card__info">
                <strong><?= htmlspecialchars($a['titulo']) ?></strong>
                <span><?= $fecha_larga($a['fecha']) ?> · <?= $conteo($a) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<?php endif; ?>

<?php else: ?>
<!-- Un álbum ───────────────────────────────────────────────── -->
<div class="alb-cabecera">
    <a href="/admin/galeria" class="btn btn--outline btn--sm"><i class="fas fa-arrow-left"></i> Álbumes</a>
    <div class="alb-cabecera__txt">
        <h2><?= htmlspecialchars($album['titulo']) ?>
            <?php if ($album['destacado']): ?><span class="marca marca--dorada"><i class="fas fa-star"></i> Destacado</span><?php endif; ?>
            <?php if (!$album['publicado']): ?><span class="marca marca--gris"><i class="fas fa-eye-slash"></i> No publicado</span><?php endif; ?>
        </h2>
        <p><?= htmlspecialchars($album['sede_nombre']) ?> · <?= $fecha_larga($album['fecha']) ?>
           <?= $album['actividad'] ? ' · ' . htmlspecialchars($actividades[$album['actividad']][0] ?? '') : '' ?>
           <?php if ($album['evento_titulo']): ?> · <i class="fas fa-layer-group"></i> <?= htmlspecialchars($album['evento_titulo']) ?><?php endif; ?></p>
    </div>
    <div class="alb-cabecera__acciones">
        <button type="button" class="btn btn--outline btn--sm" data-editar-album="<?= htmlspecialchars(json_encode(array_intersect_key($album, array_flip(['id', 'titulo', 'descripcion', 'fecha', 'sede_id', 'evento_id', 'actividad', 'publicado']))), ENT_QUOTES) ?>">
            <i class="fas fa-pen"></i> Editar
        </button>
        <form method="POST" action="/admin/galeria" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="destacar">
            <input type="hidden" name="album_id" value="<?= $album['id'] ?>">
            <button type="submit" class="btn btn--outline btn--sm" title="El destacado sale grande arriba en la galería">
                <i class="<?= $album['destacado'] ? 'fas' : 'far' ?> fa-star"></i> <?= $album['destacado'] ? 'Quitar destacado' : 'Destacar' ?>
            </button>
        </form>
        <?php if ($album['publicado']): ?>
        <a href="/galeria?album=<?= $album['id'] ?>" target="_blank" class="btn btn--outline btn--sm"><i class="fas fa-up-right-from-square"></i> Ver en el sitio</a>
        <?php endif; ?>
        <?php if (empty($items)): ?>
        <form method="POST" action="/admin/galeria" onsubmit="return confirm('¿Eliminar este álbum vacío?')" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="eliminar_album">
            <input type="hidden" name="album_id" value="<?= $album['id'] ?>">
            <button type="submit" class="btn btn--outline btn--sm"><i class="fas fa-trash"></i> Eliminar</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Agregar: elegir las fotos ya las sube ──────────────────── -->
<form method="POST" action="/admin/galeria" class="gal-agregar" id="form-subir">
    <?= csrf_field() ?>
    <input type="hidden" name="accion"   value="subir">
    <input type="hidden" name="album_id" value="<?= $album['id'] ?>">
    <input type="hidden" name="tipo"     value="video">

    <label class="gal-soltar" data-soltar>
        <input type="file" accept="image/*" multiple hidden data-elegir-fotos>
        <i class="fas fa-cloud-arrow-up"></i>
        <strong>Agregar fotos</strong>
        <span>Tócalo para elegirlas del teléfono o arrástralas aquí. Suben solas.</span>
    </label>
    <div class="gal-cola" data-cola hidden></div>

    <details class="gal-videos">
        <summary><i class="fab fa-youtube"></i> Agregar videos de YouTube o Vimeo</summary>
        <div class="gal-videos__cuerpo">
            <textarea name="video_url" rows="2" placeholder="Pega los enlaces, uno por línea"></textarea>
            <button type="submit" class="btn btn--verde btn--sm"><i class="fas fa-plus"></i> Agregar</button>
        </div>
    </details>
</form>

<?php if ($pendientes): ?>
<div class="alerta alerta--info alb-pendientes">
    <i class="fas fa-bolt"></i>
    <span><?= count($pendientes) ?> foto<?= count($pendientes) === 1 ? '' : 's' ?> de este álbum no
    tiene<?= count($pendientes) === 1 ? '' : 'n' ?> miniatura y hace<?= count($pendientes) === 1 ? '' : 'n' ?> que la galería cargue lento.</span>
    <button type="button" class="btn btn--sm btn--verde" id="btn-miniaturas"
            data-pendientes="<?= htmlspecialchars(json_encode($pendientes), ENT_QUOTES) ?>">Generar miniaturas</button>
</div>
<?php endif; ?>

<!-- Fotos y videos del álbum ──────────────────────────────── -->
<?php if (empty($items)): ?>
<div class="gal-bienvenida gal-bienvenida--chica">
    <i class="fas fa-photo-film"></i>
    <p>Este álbum todavía está vacío. Agrégale fotos con el botón de arriba.</p>
</div>
<?php else: ?>
<div class="gal-herramientas">
    <span><strong><?= count($items) ?></strong> en este álbum · arrastra para ordenar, toca el texto para ponerle pie</span>
    <button type="button" class="btn btn--outline btn--sm" data-marcar-todas>Marcar todas</button>
</div>

<div class="gal-fotos" data-ordenar-fotos>
    <?php foreach ($items as $item):
        $es_portada = (int) $album['portada_id'] === (int) $item['id']; ?>
    <div class="gal-foto <?= $item['activo'] ? '' : 'gal-foto--oculta' ?>" data-id="<?= $item['id'] ?>">
        <div class="gal-foto__img">
            <?php if ($item['tipo'] === 'video' && !$item['thumb_url']): ?>
                <div class="gal-foto__sin"><i class="fab fa-youtube"></i></div>
            <?php else: ?>
                <img src="<?= htmlspecialchars($item['thumb_url'] ?: $item['url']) ?>" alt="" loading="lazy" draggable="false">
            <?php endif; ?>
            <?php if ($item['tipo'] === 'video'): ?><span class="gal-foto__play"><i class="fas fa-play"></i></span><?php endif; ?>
            <label class="gal-foto__marcar" title="Marcar"><input type="checkbox" value="<?= $item['id'] ?>" data-marca><span></span></label>
            <div class="gal-foto__marcas">
                <?php if ($es_portada): ?><span class="marca marca--dorada"><i class="fas fa-star"></i> Portada</span><?php endif; ?>
                <?php if (!$item['activo']): ?><span class="marca"><i class="fas fa-eye-slash"></i> Oculta</span><?php endif; ?>
            </div>
            <div class="gal-foto__acciones">
                <?php foreach ([
                    ['portada', 'fa-star', 'Usar de portada', ''],
                    ['toggle_activo', $item['activo'] ? 'fa-eye-slash' : 'fa-eye', $item['activo'] ? 'Ocultar del sitio' : 'Mostrar en el sitio', ''],
                    ['eliminar', 'fa-trash', 'Eliminar', "return confirm('¿Eliminar? No se puede deshacer.')"],
                ] as [$acc, $icono, $tit, $confirmar]):
                    if ($acc === 'portada' && ($es_portada || $item['tipo'] !== 'foto')) continue; ?>
                <form method="POST" action="/admin/galeria" <?= $confirmar ? 'onsubmit="' . $confirmar . '"' : '' ?>>
                    <?= csrf_field() ?>
                    <input type="hidden" name="accion"   value="<?= $acc ?>">
                    <input type="hidden" name="album_id" value="<?= $album['id'] ?>">
                    <input type="hidden" name="item_id"  value="<?= $item['id'] ?>">
                    <button type="submit" title="<?= $tit ?>"><i class="fas <?= $icono ?>"></i></button>
                </form>
                <?php endforeach; ?>
            </div>
        </div>
        <input type="text" class="gal-foto__pie" maxlength="255" placeholder="Ponle un pie…"
               value="<?= htmlspecialchars($item['descripcion'] ?? '') ?>" data-pie="<?= $item['id'] ?>">
    </div>
    <?php endforeach; ?>
</div>

<!-- Barra de lo marcado ───────────────────────────────────── -->
<div class="gal-lote" data-lote hidden>
    <strong data-lote-cuenta></strong>
    <select data-lote-destino>
        <option value="">Mover a…</option>
        <?php foreach ($albumes as $a): if ($a['id'] == $album['id']) continue; ?>
        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['titulo'] . ' · ' . $a['sede_nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="button" data-lote-op="ocultar"><i class="fas fa-eye-slash"></i> Ocultar</button>
    <button type="button" data-lote-op="mostrar"><i class="fas fa-eye"></i> Mostrar</button>
    <button type="button" data-lote-op="eliminar" class="gal-lote__peligro"><i class="fas fa-trash"></i> Eliminar</button>
    <button type="button" data-lote-quitar title="Quitar la marca"><i class="fas fa-xmark"></i></button>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Nuevo / editar álbum ─────────────────────────────────────── -->
<div class="modal-overlay" id="modal-album" style="display:none">
    <div class="modal modal--album">
        <div class="modal__header">
            <h3><i class="fas fa-images"></i> <span id="album-titulo-modal">Nuevo álbum</span></h3>
            <button class="modal__cerrar" type="button" onclick="cerrarAlbum()">&times;</button>
        </div>
        <form method="POST" action="/admin/galeria" id="form-album">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="guardar_album">
            <input type="hidden" name="album_id" value="">
            <div class="modal__body">
                <div class="form-grupo">
                    <label>¿Qué pasó? *</label>
                    <input type="text" name="titulo" required maxlength="150" placeholder="Ej. Culto de inauguración en La Guaira">
                </div>
                <div class="form-grid-2">
                    <div class="form-grupo">
                        <label>Ciudad *</label>
                        <select name="sede_id" required>
                            <option value="">Elige la ciudad</option>
                            <?php foreach ($sedes_activas as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre'] . ' · ' . $s['mes']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grupo">
                        <label>Fecha</label>
                        <input type="date" name="fecha" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="form-grupo">
                    <label>Actividad</label>
                    <select name="actividad">
                        <option value="">Sin actividad</option>
                        <?php foreach ($actividades as $clave => [$etiqueta]): ?>
                        <option value="<?= $clave ?>"><?= htmlspecialchars($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grupo">
                    <label>¿Es parte de un evento?</label>
                    <select name="evento_id" data-evento-select>
                        <option value="">No, va suelto en su ciudad</option>
                        <?php foreach ($eventos as $ev): ?>
                        <option value="<?= $ev['id'] ?>"><?= htmlspecialchars($ev['titulo']) ?></option>
                        <?php endforeach; ?>
                        <option value="nuevo">+ Crear un evento nuevo…</option>
                    </select>
                    <input type="text" name="evento_nuevo" maxlength="150" placeholder="Nombre del evento, ej. Prácticas en Carayaca" data-evento-nuevo hidden style="margin-top:.5rem">
                </div>
                <div class="form-grupo">
                    <label>Cuéntalo en dos líneas</label>
                    <textarea name="descripcion" rows="2" maxlength="600" placeholder="Sale arriba del álbum en el sitio"></textarea>
                </div>

                <div class="form-grupo" data-solo-nuevo>
                    <label>Fotos</label>
                    <label class="gal-soltar gal-soltar--chica" data-soltar>
                        <input type="file" accept="image/*" multiple hidden data-elegir-fotos>
                        <i class="fas fa-cloud-arrow-up"></i>
                        <span data-soltar-texto>Elige las fotos o arrástralas aquí. Puedes agregar más después.</span>
                    </label>
                    <div class="gal-cola" data-cola hidden></div>
                </div>

                <label class="galeria-check-label"><input type="checkbox" name="publicado" value="1" checked> Publicado en el sitio</label>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--outline" onclick="cerrarAlbum()">Cancelar</button>
                <button type="submit" class="btn btn--verde" data-guardar-album><i class="fas fa-save"></i> <span>Guardar</span></button>
            </div>
        </form>
    </div>
</div>

    </main>
</div>

<style>
.admin-main [hidden] { display: none !important; }
.ciudades-nota { font-size: .82rem; color: #64748b; padding: 1rem 1.25rem 0; line-height: 1.5; }
.ciudad-inactiva td { color: #94a3b8; }
.galeria-check-label { display: flex; align-items: center; gap: .5rem; font-size: .88rem; cursor: pointer; }

/* Marcas pequeñas sobre fotos y títulos */
.marca { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; font-weight: 700;
         padding: .2rem .55rem; border-radius: 999px; background: rgba(15,23,42,.72); color: #fff; white-space: nowrap; }
.marca--dorada { background: #cea237; color: #1a2530; }
.marca--gris { background: #e2e8f0; color: #475569; }

/* Bienvenida / vacío */
.gal-bienvenida { text-align: center; padding: 3.5rem 1rem; background: #fff; border-radius: 16px; border: 2px dashed #d5e6df; }
.gal-bienvenida > i { font-size: 2.8rem; color: var(--verde); opacity: .55; }
.gal-bienvenida h2 { margin: .75rem 0 .35rem; font-size: 1.3rem; }
.gal-bienvenida p { color: #64748b; margin: 0 0 1.25rem; }
.gal-bienvenida--chica { padding: 2.25rem 1rem; }
.gal-bienvenida--chica p { margin: .5rem 0 0; }
.gal-ayuda { color: #64748b; font-size: .85rem; margin: 0 0 1rem; }
.gal-ayuda i { color: var(--verde); margin-right: .3rem; }

/* Álbumes por ciudad */
.gal-ciudad { margin-bottom: 2rem; }
.gal-ciudad__titulo { display: flex; align-items: center; gap: .6rem; font-size: 1.05rem; margin: 0 0 .8rem; flex-wrap: wrap; }
.gal-ciudad__titulo span { width: 1.7rem; height: 1.7rem; border-radius: 50%; background: var(--verde); color: #fff;
                           display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; }
.gal-ciudad__titulo small { font-weight: 500; color: #94a3b8; font-size: .8rem; }
.alb-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
.alb-card { background: #fff; border-radius: 14px; overflow: hidden; text-decoration: none; color: inherit;
            box-shadow: 0 1px 3px rgba(0,0,0,.08); transition: transform .15s, box-shadow .15s; display: block; }
.alb-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,.1); }
.alb-card--oculto .alb-card__portada img { filter: grayscale(.7); opacity: .7; }
.alb-card__portada { aspect-ratio: 4 / 3; background: #e8f5f0; position: relative;
                     display: flex; align-items: center; justify-content: center; color: #167a5e; font-size: 2rem; }
.alb-card__portada img { width: 100%; height: 100%; object-fit: cover; }
.alb-card__marcas { position: absolute; top: .55rem; left: .55rem; display: flex; gap: .3rem; flex-wrap: wrap; }
.alb-card__asa { position: absolute; top: .5rem; right: .5rem; width: 2rem; height: 2rem; border-radius: 8px;
                 background: rgba(255,255,255,.9); color: #475569; font-size: .85rem; cursor: grab;
                 display: flex; align-items: center; justify-content: center; }
.alb-card__info { padding: .75rem .9rem .85rem; display: flex; flex-direction: column; gap: .2rem; }
.alb-card__info strong { font-size: .93rem; color: #1e293b; line-height: 1.3; }
.alb-card__info span { font-size: .76rem; color: #64748b; }
.sortable-ghost { opacity: .35; }
.sortable-chosen { box-shadow: 0 14px 30px rgba(0,0,0,.2) !important; }

/* Cabecera de un álbum */
.alb-cabecera { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
.alb-cabecera__txt { flex: 1; min-width: 220px; }
.alb-cabecera__txt h2 { font-size: 1.25rem; margin: 0; display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
.alb-cabecera__txt p { margin: .2rem 0 0; color: #64748b; font-size: .85rem; }
.alb-cabecera__acciones { display: flex; gap: .5rem; flex-wrap: wrap; }

/* Zona para soltar fotos */
.gal-agregar { background: #fff; border-radius: 16px; padding: 1rem; margin-bottom: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
.gal-soltar { display: flex; flex-direction: column; align-items: center; gap: .3rem; text-align: center; cursor: pointer;
              padding: 1.6rem 1rem; border: 2px dashed #b9d9cc; border-radius: 12px; background: #f4faf7; transition: all .15s; }
.gal-soltar:hover, .gal-soltar--encima { border-color: var(--verde); background: #e8f5f0; }
.gal-soltar i { font-size: 2rem; color: var(--verde); }
.gal-soltar strong { font-size: 1.05rem; color: #1e293b; }
.gal-soltar span { font-size: .83rem; color: #64748b; }
.gal-soltar--chica { padding: 1.1rem 1rem; }
.gal-soltar--chica i { font-size: 1.5rem; }
.gal-soltar--ocupada { pointer-events: none; opacity: .6; }
.gal-videos { margin-top: .8rem; }
.gal-videos summary { cursor: pointer; font-size: .86rem; color: #475569; font-weight: 600; }
.gal-videos summary i { color: #dc2626; margin-right: .25rem; }
.gal-videos__cuerpo { display: flex; gap: .5rem; margin-top: .6rem; align-items: flex-start; }
.gal-videos__cuerpo textarea { flex: 1; min-height: 0; }

/* Cola de subida */
.gal-cola { margin-top: .8rem; }
.gal-cola__barra { height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
.gal-cola__barra div { height: 100%; width: 0; background: var(--verde); transition: width .3s; }
.gal-cola__estado { font-size: .84rem; color: #334155; margin: .45rem 0 .6rem; font-weight: 600; }
.gal-cola__miniaturas { display: grid; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); gap: .4rem; }
.gal-cola__item { aspect-ratio: 1; border-radius: 8px; overflow: hidden; position: relative; background: #f1f5f9; }
.gal-cola__item img { width: 100%; height: 100%; object-fit: cover; opacity: .45; transition: opacity .3s; }
.gal-cola__item::after { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
                         font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 1.1rem; color: #fff; }
.gal-cola__item--subiendo::after { content: '\f110'; color: var(--verde); animation: girar 1s linear infinite; }
.gal-cola__item--lista img { opacity: 1; }
.gal-cola__item--lista::after { content: '\f00c'; align-items: flex-end; justify-content: flex-end; padding: .2rem .3rem;
                                font-size: .8rem; text-shadow: 0 1px 3px rgba(0,0,0,.6); }
.gal-cola__item--error { outline: 3px solid #dc2626; outline-offset: -3px; }
.gal-cola__item--error::after { content: '\f071'; color: #dc2626; }
.gal-cola__error { color: #b91c1c; font-size: .82rem; margin-top: .5rem; }
@keyframes girar { to { transform: rotate(360deg); } }

/* Fotos del álbum */
.gal-herramientas { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap;
                    margin-bottom: .8rem; font-size: .85rem; color: #64748b; }
.gal-fotos { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: .8rem; padding-bottom: 5rem; }
.gal-foto { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.gal-foto--oculta .gal-foto__img img { opacity: .4; filter: grayscale(1); }
.gal-foto--marcada { box-shadow: 0 0 0 3px var(--verde); }
.gal-foto__img { aspect-ratio: 1; position: relative; background: #e8f5f0; cursor: grab; }
.gal-foto__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
.gal-foto__sin { height: 100%; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; color: #dc2626; }
.gal-foto__play { position: absolute; inset: 0; margin: auto; width: 2.6rem; height: 2.6rem; border-radius: 50%;
                  background: rgba(0,0,0,.55); color: #fff; display: flex; align-items: center; justify-content: center; }
.gal-foto__marcar { position: absolute; top: .45rem; left: .45rem; cursor: pointer; }
.gal-foto__marcar input { position: absolute; opacity: 0; }
.gal-foto__marcar span { width: 1.6rem; height: 1.6rem; border-radius: 50%; border: 2px solid #fff; background: rgba(0,0,0,.3);
                         display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 4px rgba(0,0,0,.3); }
.gal-foto__marcar input:checked + span { background: var(--verde); }
.gal-foto__marcar input:checked + span::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; color: #fff; font-size: .75rem; }
.gal-foto__marcas { position: absolute; left: .45rem; bottom: .45rem; display: flex; gap: .3rem; flex-wrap: wrap; }
.gal-foto__acciones { position: absolute; top: .45rem; right: .45rem; display: flex; flex-direction: column; gap: .3rem;
                      opacity: 0; transition: opacity .15s; }
.gal-foto:hover .gal-foto__acciones, .gal-foto:focus-within .gal-foto__acciones { opacity: 1; }
@media (hover: none) { .gal-foto__acciones { opacity: 1; } }
.gal-foto__acciones button { width: 1.9rem; height: 1.9rem; border-radius: 8px; border: 0; background: rgba(255,255,255,.92);
                             color: #334155; cursor: pointer; font-size: .78rem; }
.gal-foto__acciones button:hover { background: #fff; color: var(--verde); }
.gal-foto__pie { width: 100%; border: 0; border-top: 1px solid #f1f5f9; padding: .55rem .65rem; font-size: .8rem;
                 background: transparent; font-family: inherit; color: #334155; }
.gal-foto__pie:focus { outline: none; background: #f8fafc; }
.gal-foto__pie--guardado { background: #ecfdf5 !important; }

/* Barra de lo marcado */
.gal-lote { position: fixed; left: 50%; bottom: 1rem; transform: translateX(-50%); z-index: 50;
            display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; justify-content: center;
            background: #0f172a; color: #fff; padding: .6rem .8rem; border-radius: 14px; box-shadow: 0 10px 30px rgba(0,0,0,.3);
            max-width: calc(100vw - 1.5rem); }
.gal-lote strong { font-size: .85rem; padding: 0 .3rem; }
.gal-lote select { font-size: .82rem; padding: .4rem .5rem; border-radius: 8px; border: 0; max-width: 200px; }
.gal-lote button { background: rgba(255,255,255,.12); color: #fff; border: 0; border-radius: 8px; padding: .45rem .7rem;
                   font-size: .82rem; cursor: pointer; font-family: inherit; }
.gal-lote button:hover { background: rgba(255,255,255,.22); }
.gal-lote .gal-lote__peligro { background: #b91c1c; }

.alb-pendientes { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
.alb-pendientes span { flex: 1; }
.modal--album { max-width: 620px; }
</style>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
function alternarCiudades() {
    var panel = document.getElementById('panel-ciudades');
    panel.style.display = panel.style.display === 'none' ? '' : 'none';
}
function abrirCiudad(datos) {
    var form = document.getElementById('form-ciudad');
    form.reset();
    form.elements.id.value = '';
    document.getElementById('ciudad-titulo').textContent = datos ? 'Editar ciudad' : 'Agregar ciudad';
    if (datos) {
        Object.keys(datos).forEach(function (campo) {
            var el = form.elements[campo];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = datos[campo] == 1;
            else el.value = datos[campo] === null ? '' : datos[campo];
        });
    }
    document.getElementById('modal-ciudad').style.display = 'flex';
}
function cerrarCiudad() {
    document.getElementById('modal-ciudad').style.display = 'none';
}
document.querySelectorAll('[data-ciudad]').forEach(function (b) {
    b.addEventListener('click', function () { abrirCiudad(JSON.parse(b.dataset.ciudad)); });
});

const TOKEN = document.querySelector('input[name="_token"]').value;
const ALBUM = <?= $album ? (int) $album['id'] : 'null' ?>;

function enviar(datos) {
    const fd = new FormData();
    fd.append('_token', TOKEN);
    fd.append('ajax', '1');
    for (const [k, v] of Object.entries(datos)) {
        if (Array.isArray(v)) v.forEach(x => fd.append(k + '[]', x));
        else fd.append(k, v);
    }
    return fetch('/admin/galeria', { method: 'POST', body: fd })
        .then(r => r.json().catch(() => ({ ok: false, msg: 'El servidor no respondió bien (' + r.status + ')' })));
}

// ── Preparar cada foto antes de subirla ──────────────────────
// Toda foto se vuelve a dibujar en el navegador: así pierde los datos
// escondidos del teléfono (ubicación GPS incluida), queda de máximo
// 1920 px y sale además una miniatura de 600 px para las cuadrículas.
const MAX_LADO = 1920, MINI_LADO = 600;

function dibujar(img, lado, calidad) {
    const escala = Math.min(1, lado / Math.max(img.width, img.height));
    const canvas = document.createElement('canvas');
    canvas.width  = Math.round(img.width * escala);
    canvas.height = Math.round(img.height * escala);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';                 // lo transparente de un PNG queda en blanco
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    return new Promise(r => canvas.toBlob(r, 'image/jpeg', calidad));
}

async function preparar(file) {
    const img = await createImageBitmap(file);   // ya viene derecha según la orientación del teléfono
    const grande = file.type === 'image/gif' ? file : await dibujar(img, MAX_LADO, 0.85);
    const mini   = await dibujar(img, MINI_LADO, 0.75);
    return { grande, mini };
}

const esperar = ms => new Promise(r => setTimeout(r, ms));

// Sube de a una; si se cae la señal, reintenta dos veces antes de darla por perdida
async function subirFotos(archivos, albumId, cola) {
    const fotos = [...archivos].filter(f => f.type.startsWith('image/'));
    if (!fotos.length) return 0;
    cola.hidden = false;
    cola.innerHTML = '<div class="gal-cola__barra"><div></div></div><div class="gal-cola__estado"></div><div class="gal-cola__miniaturas"></div>';
    const barra = cola.querySelector('.gal-cola__barra div'), estado = cola.querySelector('.gal-cola__estado');
    const nodos = fotos.map(f => {
        const n = document.createElement('div');
        n.className = 'gal-cola__item';
        n.innerHTML = '<img alt="">';
        n.querySelector('img').src = URL.createObjectURL(f);
        cola.querySelector('.gal-cola__miniaturas').appendChild(n);
        return n;
    });

    let listas = 0;
    const fallas = [];
    for (const [i, file] of fotos.entries()) {
        estado.textContent = 'Subiendo ' + (i + 1) + ' de ' + fotos.length + '…';
        nodos[i].className = 'gal-cola__item gal-cola__item--subiendo';
        let resp = null;
        try {
            const { grande, mini } = await preparar(file);
            for (let intento = 0; intento < 3; intento++) {
                if (intento) await esperar(intento * 2500);
                const fd = new FormData();
                fd.append('_token', TOKEN);
                fd.append('ajax', '1');
                fd.append('accion', 'subir');
                fd.append('tipo', 'foto');
                fd.append('album_id', albumId);
                fd.append('archivo', grande, file.name.replace(/\.[^.]+$/, '') + (grande === file ? '' : '.jpg'));
                fd.append('miniatura', mini, 'miniatura.jpg');
                try {
                    const r = await fetch('/admin/galeria', { method: 'POST', body: fd });
                    resp = await r.json().catch(() => ({ ok: false, msg: 'El servidor no la aceptó (' + r.status + ')' }));
                    if (resp.ok || r.status === 422) break;   // 422: la rechazó el servidor, reintentar no sirve
                } catch (e) {
                    resp = { ok: false, msg: 'Sin conexión' };
                }
            }
        } catch (e) {
            resp = { ok: false, msg: 'Este formato no se puede abrir aquí' };
        }
        if (resp && resp.ok) {
            listas++;
            nodos[i].className = 'gal-cola__item gal-cola__item--lista';
        } else {
            nodos[i].className = 'gal-cola__item gal-cola__item--error';
            nodos[i].title = resp ? resp.msg : '';
            fallas.push(file.name + ': ' + (resp ? resp.msg : 'error'));
        }
        barra.style.width = Math.round((i + 1) / fotos.length * 100) + '%';
    }
    estado.textContent = listas === fotos.length
        ? '¡Listo! Subieron las ' + listas + '.'
        : 'Subieron ' + listas + ' de ' + fotos.length + '.';
    if (fallas.length) {
        const e = document.createElement('div');
        e.className = 'gal-cola__error';
        e.textContent = 'No subieron: ' + fallas.join(' · ') + '. Vuelve a elegirlas para reintentar.';
        cola.appendChild(e);
    }
    return fallas.length;
}

// Zonas para soltar o elegir fotos
document.querySelectorAll('[data-soltar]').forEach(zona => {
    zona.addEventListener('dragover', e => { e.preventDefault(); zona.classList.add('gal-soltar--encima'); });
    zona.addEventListener('dragleave', () => zona.classList.remove('gal-soltar--encima'));
    zona.addEventListener('drop', e => {
        e.preventDefault();
        zona.classList.remove('gal-soltar--encima');
        zona.dispatchEvent(new CustomEvent('fotos', { detail: e.dataTransfer.files }));
    });
    zona.querySelector('[data-elegir-fotos]').addEventListener('change', e => {
        zona.dispatchEvent(new CustomEvent('fotos', { detail: [...e.target.files] }));
        e.target.value = '';
    });
});

// En un álbum: elegir las fotos ya las sube
const zonaAlbum = document.querySelector('#form-subir [data-soltar]');
zonaAlbum?.addEventListener('fotos', async e => {
    zonaAlbum.classList.add('gal-soltar--ocupada');
    const fallas = await subirFotos(e.detail, ALBUM, document.querySelector('#form-subir [data-cola]'));
    zonaAlbum.classList.remove('gal-soltar--ocupada');
    if (!fallas) setTimeout(() => location.reload(), 700);
});

// ── Álbum nuevo: datos y fotos en un solo paso ───────────────
let fotosNuevas = [];
const zonaNueva = document.querySelector('#form-album [data-soltar]');
zonaNueva.addEventListener('fotos', e => {
    fotosNuevas.push(...[...e.detail].filter(f => f.type.startsWith('image/')));
    zonaNueva.querySelector('[data-soltar-texto]').textContent = fotosNuevas.length
        ? fotosNuevas.length + ' foto' + (fotosNuevas.length === 1 ? '' : 's') + ' elegida' + (fotosNuevas.length === 1 ? '' : 's') + '. Toca para agregar más.'
        : 'Elige las fotos o arrástralas aquí.';
    document.querySelector('[data-guardar-album] span').textContent =
        fotosNuevas.length ? 'Crear y subir ' + fotosNuevas.length + ' foto' + (fotosNuevas.length === 1 ? '' : 's') : 'Crear álbum';
});

function abrirAlbum(datos) {
    const form = document.getElementById('form-album');
    form.reset();
    form.elements.album_id.value = '';
    fotosNuevas = [];
    form.querySelector('[data-cola]').hidden = true;
    form.querySelector('[data-soltar-texto]').textContent = 'Elige las fotos o arrástralas aquí. Puedes agregar más después.';
    form.querySelector('[data-solo-nuevo]').hidden = !!datos;
    form.querySelector('[data-guardar-album] span').textContent = datos ? 'Guardar' : 'Crear álbum';
    document.getElementById('album-titulo-modal').textContent = datos ? 'Editar álbum' : 'Nuevo álbum';
    if (datos) {
        Object.keys(datos).forEach(campo => {
            const el = form.elements[campo === 'id' ? 'album_id' : campo];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = datos[campo] == 1;
            else el.value = datos[campo] === null ? '' : datos[campo];
        });
    }
    form.querySelector('[data-evento-nuevo]').hidden = true;
    document.getElementById('modal-album').style.display = 'flex';
}
function cerrarAlbum() {
    document.getElementById('modal-album').style.display = 'none';
}
document.querySelector('[data-evento-select]').addEventListener('change', e => {
    const nuevo = e.target.form.querySelector('[data-evento-nuevo]');
    nuevo.hidden = e.target.value !== 'nuevo';
    nuevo.required = !nuevo.hidden;
    if (!nuevo.hidden) nuevo.focus();
});

function alternarEventos() {
    const panel = document.getElementById('panel-eventos');
    panel.hidden = !panel.hidden;
    if (!panel.hidden) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
if (location.hash === '#eventos') document.getElementById('panel-eventos').hidden = false;
function abrirEvento(datos) {
    const form = document.getElementById('form-evento');
    form.reset();
    form.elements.evento_id.value = datos ? datos.id : '';
    form.elements.titulo.value = datos ? datos.titulo : '';
    form.elements.descripcion.value = datos && datos.descripcion ? datos.descripcion : '';
    document.getElementById('evento-titulo-modal').textContent = datos ? 'Editar evento' : 'Nuevo evento';
    document.getElementById('modal-evento').style.display = 'flex';
}
function cerrarEvento() {
    document.getElementById('modal-evento').style.display = 'none';
}
document.querySelectorAll('[data-evento]').forEach(b =>
    b.addEventListener('click', () => abrirEvento(JSON.parse(b.dataset.evento))));

document.querySelectorAll('[data-editar-album]').forEach(b =>
    b.addEventListener('click', () => abrirAlbum(JSON.parse(b.dataset.editarAlbum))));

document.getElementById('form-album').addEventListener('submit', async e => {
    const form = e.target;
    if (form.elements.album_id.value) return;       // editar va por el envío normal
    e.preventDefault();
    const boton = form.querySelector('[data-guardar-album]');
    boton.disabled = true;
    boton.querySelector('span').textContent = 'Creando el álbum…';

    const fd = new FormData(form);
    fd.append('ajax', '1');
    const resp = await fetch('/admin/galeria', { method: 'POST', body: fd }).then(r => r.json()).catch(() => null);
    if (!resp || !resp.ok) {
        alert(resp ? resp.msg : 'No se pudo crear el álbum. Revisa la conexión.');
        boton.disabled = false;
        boton.querySelector('span').textContent = 'Crear álbum';
        return;
    }
    if (fotosNuevas.length) {
        zonaNueva.classList.add('gal-soltar--ocupada');
        await subirFotos(fotosNuevas, resp.id, form.querySelector('[data-cola]'));
    }
    location.href = '/admin/galeria?album=' + resp.id;
});

// ── Ordenar arrastrando ──────────────────────────────────────
// En el teléfono hay que dejar el dedo un momento sobre la foto para
// arrastrarla; así se puede seguir bajando la página sin moverlas.
const opcionesOrden = { animation: 180, delay: 220, delayOnTouchOnly: true, forceFallback: true, fallbackTolerance: 4, ghostClass: 'sortable-ghost', chosenClass: 'sortable-chosen' };

document.querySelectorAll('[data-ordenar-albumes]').forEach(grid => {
    let movido = false;
    Sortable.create(grid, { ...opcionesOrden,
        onStart: () => movido = true,
        onEnd: () => {
            enviar({ accion: 'ordenar_albumes', ids: [...grid.children].map(c => c.dataset.id) });
            setTimeout(() => movido = false, 50);
        },
    });
    // que soltar una tarjeta no abra el álbum
    grid.addEventListener('click', e => { if (movido) e.preventDefault(); }, true);
});

const gridFotos = document.querySelector('[data-ordenar-fotos]');
if (gridFotos) {
    Sortable.create(gridFotos, { ...opcionesOrden, handle: '.gal-foto__img', filter: '.gal-foto__marcar, .gal-foto__acciones', preventOnFilter: false,
        onEnd: () => enviar({ accion: 'ordenar', album_id: ALBUM, ids: [...gridFotos.children].map(c => c.dataset.id) }),
    });
}

// ── Pie de foto: se guarda al salir del campo ────────────────
document.querySelectorAll('[data-pie]').forEach(campo => {
    campo.dataset.antes = campo.value;
    campo.addEventListener('keydown', e => { if (e.key === 'Enter') campo.blur(); });
    campo.addEventListener('change', async () => {
        if (campo.value === campo.dataset.antes) return;
        const r = await enviar({ accion: 'pie', album_id: ALBUM, item_id: campo.dataset.pie, pie: campo.value });
        if (r.ok) {
            campo.dataset.antes = campo.value;
            campo.classList.add('gal-foto__pie--guardado');
            setTimeout(() => campo.classList.remove('gal-foto__pie--guardado'), 900);
        } else {
            alert(r.msg);
        }
    });
});

// ── Marcar varias y actuar sobre todas ───────────────────────
const lote = document.querySelector('[data-lote]');
const marcadas = () => [...document.querySelectorAll('[data-marca]:checked')].map(c => c.value);
function refrescarLote() {
    const ids = marcadas();
    document.querySelectorAll('[data-marca]').forEach(c => c.closest('.gal-foto').classList.toggle('gal-foto--marcada', c.checked));
    if (!lote) return;
    lote.hidden = !ids.length;
    lote.querySelector('[data-lote-cuenta]').textContent = ids.length + (ids.length === 1 ? ' marcada' : ' marcadas');
    const boton = document.querySelector('[data-marcar-todas]');
    if (boton) boton.textContent = ids.length === document.querySelectorAll('[data-marca]').length ? 'Quitar la marca' : 'Marcar todas';
}
document.querySelectorAll('[data-marca]').forEach(c => c.addEventListener('change', refrescarLote));
document.querySelector('[data-marcar-todas]')?.addEventListener('click', () => {
    const todas = document.querySelectorAll('[data-marca]');
    const marcar = marcadas().length !== todas.length;
    todas.forEach(c => c.checked = marcar);
    refrescarLote();
});
lote?.querySelector('[data-lote-quitar]').addEventListener('click', () => {
    document.querySelectorAll('[data-marca]').forEach(c => c.checked = false);
    refrescarLote();
});

async function aplicarLote(op, extra = {}) {
    const ids = marcadas();
    if (op === 'eliminar' && !confirm('¿Eliminar ' + ids.length + (ids.length === 1 ? ' foto' : ' fotos') + '? No se puede deshacer.')) return;
    const r = await enviar({ accion: 'lote', op, album_id: ALBUM, ids, ...extra });
    if (!r.ok) return alert(r.msg);
    location.reload();
}
lote?.querySelectorAll('[data-lote-op]').forEach(b => b.addEventListener('click', () => aplicarLote(b.dataset.loteOp)));
lote?.querySelector('[data-lote-destino]').addEventListener('change', e => {
    if (e.target.value) aplicarLote('mover', { destino: e.target.value });
});

// ── Miniaturas de fotos subidas antes de que existieran ──────
document.getElementById('btn-miniaturas')?.addEventListener('click', async e => {
    const boton = e.currentTarget;
    const lista = JSON.parse(boton.dataset.pendientes);
    boton.disabled = true;
    let listas = 0;
    for (const [i, foto] of lista.entries()) {
        boton.textContent = 'Generando ' + (i + 1) + ' de ' + lista.length + '…';
        try {
            const img  = await createImageBitmap(await (await fetch(foto.url)).blob());
            const mini = await dibujar(img, MINI_LADO, 0.75);
            const fd = new FormData();
            fd.append('_token', TOKEN);
            fd.append('ajax', '1');
            fd.append('accion', 'miniatura');
            fd.append('album_id', ALBUM);
            fd.append('item_id', foto.id);
            fd.append('miniatura', mini, 'miniatura.jpg');
            const resp = await fetch('/admin/galeria', { method: 'POST', body: fd });
            if (resp.ok) listas++;
        } catch (err) { /* sigue con la próxima */ }
    }
    if (listas === lista.length) return location.reload();
    boton.disabled = false;
    boton.textContent = 'Reintentar (' + (lista.length - listas) + ' sin miniatura)';
});
</script>
