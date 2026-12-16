<?php
/**
 * Vista: /galeria y /galeria?album=ID
 * Álbumes del programa y, dentro de cada uno, sus fotos y videos con un
 * visor a pantalla completa que se pasa con flechas, teclado o deslizando.
 * Layout: main.php
 */
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fecha_txt = function (?string $f, bool $con_dia) use ($meses): string {
    if (!$f) return '';
    $t = strtotime($f);
    return ($con_dia ? (int) date('j', $t) . ' de ' : '') . $meses[(int) date('n', $t)] . ' ' . date('Y', $t);
};
$tarjeta = function (array $a, string $detalle) use ($actividades): void { ?>
    <a href="/galeria?album=<?= $a['id'] ?>" class="alb-card">
        <div class="alb-card__portada">
            <?php if ($a['portada']): ?>
            <img src="<?= htmlspecialchars($a['portada']) ?>" alt="<?= htmlspecialchars($a['titulo']) ?>" loading="lazy">
            <?php else: ?>
            <i class="fas fa-images"></i>
            <?php endif; ?>
            <span class="alb-card__conteo">
                <?php if ($a['fotos']): ?><i class="fas fa-image"></i> <?= (int) $a['fotos'] ?><?php endif; ?>
                <?php if ($a['videos']): ?>&nbsp;<i class="fas fa-play"></i> <?= (int) $a['videos'] ?><?php endif; ?>
            </span>
        </div>
        <div class="alb-card__info">
            <h3><?= htmlspecialchars($a['titulo']) ?></h3>
            <span><?= htmlspecialchars($detalle) ?></span>
        </div>
    </a>
<?php };
?>

<?php if ($evento): ?>
<!-- ═══════════════════════════════════════════════
     UN EVENTO: sus álbumes juntos
═══════════════════════════════════════════════ -->
<?php $wa = 'https://wa.me/?text=' . rawurlencode($evento['titulo'] . ' · Misioneros Integrales ' . $compartir); ?>
<section class="alb-head">
    <?php if ($evento['portada_grande']): ?>
    <img class="alb-head__fondo" src="<?= htmlspecialchars($evento['portada_grande']) ?>" alt="">
    <?php endif; ?>
    <div class="alb-head__velo"></div>
    <div class="container alb-head__contenido">
        <a href="/galeria" class="alb-head__volver"><i class="fas fa-arrow-left"></i> Todos los álbumes</a>
        <span class="alb-head__tipo"><i class="fas fa-layer-group"></i> Evento</span>
        <h1><?= htmlspecialchars($evento['titulo']) ?></h1>
        <p class="alb-head__meta">
            <span><i class="fas fa-location-dot"></i> <?= htmlspecialchars(implode(', ', $evento['sedes'])) ?></span>
            <?php if ($evento['desde']): ?>
            <span><i class="fas fa-calendar"></i> <?= $evento['desde'] === $evento['hasta']
                ? $fecha_txt($evento['desde'], true)
                : 'Del ' . (substr($evento['desde'], 0, 7) === substr($evento['hasta'], 0, 7) ? (int) substr($evento['desde'], 8) : $fecha_txt($evento['desde'], true))
                  . ' al ' . $fecha_txt($evento['hasta'], true) ?></span>
            <?php endif; ?>
            <span><i class="fas fa-images"></i> <?= count($evento['albumes']) ?> álbum<?= count($evento['albumes']) === 1 ? '' : 'es' ?> · <?= (int) $evento['fotos'] ?> fotos y videos</span>
        </p>
        <?php if ($evento['descripcion']): ?><p class="alb-head__desc"><?= nl2br(htmlspecialchars($evento['descripcion'])) ?></p><?php endif; ?>
        <div class="alb-head__compartir">
            <a href="<?= htmlspecialchars($wa) ?>" target="_blank" rel="noopener" class="compartir compartir--wa"><i class="fab fa-whatsapp"></i> Compartir por WhatsApp</a>
            <button type="button" class="compartir" data-copiar="<?= htmlspecialchars($compartir) ?>"><i class="fas fa-link"></i> <span>Copiar enlace</span></button>
        </div>
    </div>
</section>

<section class="seccion" style="padding-top:2.5rem;">
    <div class="container">
        <div class="alb-grid">
            <?php foreach ($evento['albumes'] as $a) {
                $tarjeta($a, implode(' · ', array_filter([$a['sede_nombre'], $fecha_txt($a['fecha'], true)])));
            } ?>
        </div>
    </div>
</section>

<?php elseif (!$album): ?>
<!-- ═══════════════════════════════════════════════
     PORTADA: el álbum destacado con su foto
═══════════════════════════════════════════════ -->
<?php if ($portada): ?>
<section class="gal-portada">
    <img class="gal-portada__foto" src="<?= htmlspecialchars($portada['portada_grande']) ?>" alt="" fetchpriority="high">
    <div class="gal-portada__velo"></div>
    <div class="container gal-portada__contenido">
        <span class="gal-hero__etiqueta">Galería · Misioneros Integrales</span>
        <h1 class="gal-portada__titulo">Lo que estamos viviendo,<br><em>ciudad por ciudad</em></h1>
        <a href="/galeria?album=<?= $portada['id'] ?>" class="gal-portada__album">
            <span class="gal-portada__album-label"><?= $portada['destacado'] ? 'Álbum destacado' : 'Lo más reciente' ?></span>
            <strong><?= htmlspecialchars($portada['titulo']) ?></strong>
            <span><?= htmlspecialchars($portada['sede_nombre']) ?><?= $portada['fecha'] ? ' · ' . $fecha_txt($portada['fecha'], true) : '' ?></span>
            <span class="gal-portada__ver">Ver el álbum <i class="fas fa-arrow-right"></i></span>
        </a>
    </div>
</section>
<?php else: ?>
<section class="gal-hero">
    <div class="gal-hero__overlay"></div>
    <div class="gal-hero__content">
        <span class="gal-hero__etiqueta">CNBV · DIME · Venezuela</span>
        <h1 class="gal-hero__titulo">Galería del<br><em>Programa</em></h1>
        <p class="gal-hero__sub">Fotos y videos del programa, ciudad por ciudad</p>
    </div>
</section>
<?php endif; ?>

<section class="seccion" style="padding-top:2.5rem;">
    <div class="container">

        <?php if (empty($albumes)): ?>
        <div class="gal-vacia">
            <div class="gal-vacia__icono"><i class="fas fa-images"></i></div>
            <h2>La galería se irá llenando</h2>
            <p>
                La 1ra Cohorte arrancó en <strong>septiembre 2026</strong>.
                Aquí publicaremos fotos y videos de cada sede a medida que avancemos por Venezuela.
            </p>
            <a href="/registro" class="btn-cta-naranja" style="margin-top:1.5rem;">
                <i class="fas fa-user-plus"></i> Sé parte de este programa
            </a>
        </div>
        <?php else: ?>

        <?php
        // Grupos según la pestaña: cada uno con su marca, título, detalle y álbumes
        $grupos = [];
        if ($ver === 'ciudad') {
            foreach ($sedes as $sede) {
                $de = array_values(array_filter($albumes, fn($a) => $a['sede_id'] == $sede['id']));
                if ($de) $grupos[] = [
                    'id' => 'ciudad-' . $sede['id'], 'marca' => (int) $sede['orden'], 'titulo' => $sede['nombre'],
                    'detalle' => $sede['estado'] . ' · ' . $sede['mes'] . (!empty($sede['fecha_inicio']) ? ' ' . date('Y', strtotime($sede['fecha_inicio'])) : ''),
                    'albumes' => $de,
                ];
            }
        } elseif ($ver === 'actividad') {
            $otros = array_values(array_filter($albumes, fn($a) => empty($actividades[$a['actividad']])));
            foreach ($actividades as $clave => [$etiqueta, $icono]) {
                $de = array_values(array_filter($albumes, fn($a) => $a['actividad'] === $clave));
                if ($de) $grupos[] = ['id' => 'act-' . $clave, 'marca' => '<i class="fas ' . $icono . '"></i>', 'titulo' => $etiqueta, 'albumes' => $de];
            }
            if ($otros) $grupos[] = ['id' => 'act-otros', 'marca' => '<i class="fas fa-images"></i>', 'titulo' => 'Otros momentos', 'albumes' => $otros];
            foreach ($grupos as &$g) {
                $g['detalle'] = implode(', ', array_unique(array_column($g['albumes'], 'sede_nombre')));
            }
            unset($g);
        } else {
            $por_fecha = $albumes;
            usort($por_fecha, fn($x, $y) => ($x['fecha'] === null) <=> ($y['fecha'] === null) ?: strcmp((string) $y['fecha'], (string) $x['fecha']) ?: $y['id'] <=> $x['id']);
            foreach ($por_fecha as $a) {
                $mes = $a['fecha'] ? substr($a['fecha'], 0, 7) : 'sin-fecha';
                if (!isset($grupos[$mes])) {
                    $grupos[$mes] = [
                        'id' => 'mes-' . $mes, 'marca' => '<i class="fas fa-calendar"></i>',
                        'titulo' => $a['fecha'] ? ucfirst($fecha_txt($a['fecha'], false)) : 'Sin fecha', 'albumes' => [],
                    ];
                }
                $grupos[$mes]['albumes'][] = $a;
            }
            $grupos = array_values($grupos);
            foreach ($grupos as &$g) {
                $g['detalle'] = implode(', ', array_unique(array_column($g['albumes'], 'sede_nombre')));
            }
            unset($g);
        }

        // Dentro de un grupo, los álbumes de un mismo evento van juntos en una tarjeta
        $tarjetas = function (array $de) {
            $por_evento = [];
            foreach ($de as $a) if ($a['evento_id']) $por_evento[$a['evento_id']][] = $a;
            $salida = [];
            foreach ($de as $a) {
                $ev = $a['evento_id'];
                if ($ev && count($por_evento[$ev]) > 1) {
                    if (isset($salida['ev' . $ev])) continue;
                    $salida['ev' . $ev] = ['evento', $por_evento[$ev]];
                } else {
                    $salida[] = ['album', $a];
                }
            }
            return $salida;
        };
        $vistas = ['ciudad' => ['Por ciudad', 'fa-location-dot'], 'actividad' => ['Por actividad', 'fa-shapes'], 'fecha' => ['Por fecha', 'fa-calendar']];
        ?>
        <nav class="gal-vistas" id="albumes" aria-label="Cómo ver los álbumes">
            <?php foreach ($vistas as $clave => [$etiqueta, $icono]): ?>
            <a href="/galeria<?= $clave === 'ciudad' ? '' : '?ver=' . $clave ?>#albumes" class="<?= $ver === $clave ? 'activa' : '' ?>"
               <?= $ver === $clave ? 'aria-current="page"' : '' ?>><i class="fas <?= $icono ?>"></i> <?= $etiqueta ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (count($grupos) > 1): ?>
        <nav class="gal-saltos" aria-label="Saltar a">
            <?php foreach ($grupos as $g): ?>
            <a href="#<?= $g['id'] ?>"><?= htmlspecialchars($g['titulo']) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php foreach ($grupos as $g): ?>
        <section class="gal-ciudad" id="<?= $g['id'] ?>">
            <header class="gal-ciudad__cab">
                <span class="gal-ciudad__num"><?= $g['marca'] ?></span>
                <div>
                    <h2><?= htmlspecialchars($g['titulo']) ?></h2>
                    <p><?= htmlspecialchars($g['detalle']) ?></p>
                </div>
            </header>
            <div class="alb-grid">
                <?php foreach ($tarjetas($g['albumes']) as [$tipo, $dato]):
                    if ($tipo === 'album') {
                        $tarjeta($dato, implode(' · ', array_filter([
                            $ver === 'ciudad' ? null : $dato['sede_nombre'],
                            $fecha_txt($dato['fecha'], true),
                            $ver === 'actividad' ? null : ($actividades[$dato['actividad']][0] ?? null),
                        ])));
                        continue;
                    }
                    usort($dato, fn($x, $y) => strcmp((string) $x['fecha'], (string) $y['fecha']) ?: $x['id'] <=> $y['id']);
                    $con_portada = array_values(array_filter($dato, fn($a) => $a['portada']));
                    $total = array_sum(array_column($dato, 'fotos')) + array_sum(array_column($dato, 'videos')); ?>
                <a href="/galeria?evento=<?= $dato[0]['evento_id'] ?>" class="alb-card alb-card--evento">
                    <div class="alb-card__portada">
                        <?php if ($con_portada): ?>
                        <img src="<?= htmlspecialchars($con_portada[0]['portada']) ?>" alt="<?= htmlspecialchars($dato[0]['evento_titulo']) ?>" loading="lazy">
                        <?php else: ?>
                        <i class="fas fa-layer-group"></i>
                        <?php endif; ?>
                        <span class="alb-card__evento"><i class="fas fa-layer-group"></i> <?= count($dato) ?> álbumes</span>
                        <span class="alb-card__conteo"><i class="fas fa-image"></i> <?= $total ?></span>
                    </div>
                    <div class="alb-card__info">
                        <h3><?= htmlspecialchars($dato[0]['evento_titulo']) ?></h3>
                        <span><?= htmlspecialchars(implode(' · ', array_map(fn($a) => $a['titulo'], array_slice($dato, 0, 3))) . (count($dato) > 3 ? '…' : '')) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- ═══════════════════════════════════════════════
     ITINERARIO — 7 SEDES
═══════════════════════════════════════════════ -->
<section class="seccion seccion--crema">
    <div class="container">
        <div class="seccion__encabezado">
            <span class="seccion-label">Itinerario</span>
            <h2 class="seccion__titulo">Las 5 Sedes del Programa</h2>
            <p class="seccion__subtitulo">Ciclo 1 · Septiembre 2026 — Mayo 2027</p>
        </div>

        <div class="sedes-grid">
            <?php
            $sedes_iconos = ['fa-city','fa-mountain','fa-water','fa-building','fa-tractor','fa-sun','fa-cloud-sun'];
            foreach ($sedes as $i => $sede):
            ?>
            <div class="sede-card">
                <div class="sede-card__orden"><?= $sede['orden'] ?></div>
                <div class="sede-card__icono">
                    <i class="fas <?= $sedes_iconos[$i] ?? 'fa-map-marker-alt' ?>"></i>
                </div>
                <h3 class="sede-card__nombre"><?= htmlspecialchars($sede['nombre']) ?></h3>
                <div class="sede-card__estado"><?= htmlspecialchars($sede['estado']) ?></div>
                <div class="sede-card__mes">
                    <i class="fas fa-calendar-alt"></i>
                    <?= htmlspecialchars($sede['mes']) ?> <?= !empty($sede['fecha_inicio']) ? date('Y', strtotime($sede['fecha_inicio'])) : '' ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════
     CTA
═══════════════════════════════════════════════ -->
<section class="seccion seccion--verde">
    <div class="container" style="text-align:center;">
        <h2 class="seccion__titulo">Postúlate para la 2da Cohorte</h2>
        <p class="seccion__subtitulo" style="max-width:500px; margin:0 auto 2rem;">
            De septiembre 2027 a mayo 2028. Tres ciclos, cada uno de septiembre a mayo.
        </p>
        <a href="/registro" class="btn-cta-naranja">
            <i class="fas fa-user-plus"></i> Postularme ahora
        </a>
    </div>
</section>


<?php else: ?>
<!-- ═══════════════════════════════════════════════
     UN ÁLBUM
═══════════════════════════════════════════════ -->
<?php $wa = 'https://wa.me/?text=' . rawurlencode($album['titulo'] . ' · Misioneros Integrales ' . $compartir); ?>
<section class="alb-head">
    <?php if ($album['portada_grande']): ?>
    <img class="alb-head__fondo" src="<?= htmlspecialchars($album['portada_grande']) ?>" alt="">
    <?php endif; ?>
    <div class="alb-head__velo"></div>
    <div class="container alb-head__contenido">
        <?php if ($album['evento_id']): ?>
        <a href="/galeria?evento=<?= $album['evento_id'] ?>" class="alb-head__volver"><i class="fas fa-arrow-left"></i> <?= htmlspecialchars($album['evento_titulo']) ?></a>
        <?php else: ?>
        <a href="/galeria" class="alb-head__volver"><i class="fas fa-arrow-left"></i> Todos los álbumes</a>
        <?php endif; ?>
        <h1><?= htmlspecialchars($album['titulo']) ?></h1>
        <p class="alb-head__meta">
            <span><i class="fas fa-location-dot"></i> <?= htmlspecialchars($album['sede_nombre'] . ', ' . $album['sede_estado']) ?></span>
            <?php if ($album['fecha']): ?><span><i class="fas fa-calendar"></i> <?= $fecha_txt($album['fecha'], true) ?></span><?php endif; ?>
            <?php if (!empty($actividades[$album['actividad']])): ?>
            <span><i class="fas <?= $actividades[$album['actividad']][1] ?>"></i> <?= htmlspecialchars($actividades[$album['actividad']][0]) ?></span>
            <?php endif; ?>
            <span><i class="fas fa-image"></i> <?= count($items) ?></span>
        </p>
        <?php if ($album['descripcion']): ?><p class="alb-head__desc"><?= nl2br(htmlspecialchars($album['descripcion'])) ?></p><?php endif; ?>
        <div class="alb-head__compartir">
            <a href="<?= htmlspecialchars($wa) ?>" target="_blank" rel="noopener" class="compartir compartir--wa"><i class="fab fa-whatsapp"></i> Compartir por WhatsApp</a>
            <button type="button" class="compartir" data-copiar="<?= htmlspecialchars($compartir) ?>"><i class="fas fa-link"></i> <span>Copiar enlace</span></button>
        </div>
    </div>
</section>

<section class="seccion" style="padding-top:2rem;">
    <div class="container">
        <?php if (empty($items)): ?>
        <div class="gal-vacia"><div class="gal-vacia__icono"><i class="fas fa-images"></i></div><h2>Este álbum todavía no tiene fotos</h2></div>
        <?php else: ?>
        <div class="alb-fotos">
            <?php foreach ($items as $i => $item): ?>
            <button type="button" class="alb-foto" data-i="<?= $i ?>" aria-label="Abrir <?= $item['tipo'] === 'video' ? 'video' : 'foto' ?> <?= $i + 1 ?>">
                <?php if ($item['thumb_url'] || $item['tipo'] === 'foto'): ?>
                <img src="<?= htmlspecialchars($item['thumb_url'] ?: $item['url']) ?>" alt="<?= htmlspecialchars($item['descripcion'] ?: $album['titulo']) ?>" loading="lazy">
                <?php else: ?>
                <span class="alb-foto__sin"><i class="fab fa-youtube"></i></span>
                <?php endif; ?>
                <?php if ($item['tipo'] === 'video'): ?><span class="alb-foto__play"><i class="fas fa-play"></i></span><?php endif; ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Visor a pantalla completa ─────────────────────────── -->
<div class="visor" id="visor" hidden>
    <div class="visor__barra">
        <span class="visor__conteo" id="visor-conteo"></span>
        <a class="visor__btn" id="visor-bajar" title="Descargar" download><i class="fas fa-download"></i></a>
        <button type="button" class="visor__btn" id="visor-cerrar" title="Cerrar (Esc)"><i class="fas fa-times"></i></button>
    </div>
    <button type="button" class="visor__nav visor__nav--ant" id="visor-ant" title="Anterior"><i class="fas fa-chevron-left"></i></button>
    <div class="visor__escena" id="visor-escena"></div>
    <button type="button" class="visor__nav visor__nav--sig" id="visor-sig" title="Siguiente"><i class="fas fa-chevron-right"></i></button>
    <p class="visor__pie" id="visor-pie"></p>
</div>

<script>
(() => {
    const items = <?= json_encode(array_map(fn($it) => [
        'tipo'  => $it['tipo'],
        'url'   => $it['tipo'] === 'video' ? GaleriaModel::urlEmbed($it['url']) : $it['url'],
        'pie'   => $it['descripcion'] ?? '',
    ], $items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
    const visor = document.getElementById('visor');
    const escena = document.getElementById('visor-escena');
    let actual = 0;

    function mostrar(i) {
        actual = (i + items.length) % items.length;
        const it = items[actual];
        escena.innerHTML = '';
        if (it.tipo === 'video') {
            const f = document.createElement('iframe');
            f.src = it.url;
            f.allow = 'autoplay; fullscreen; picture-in-picture';
            f.allowFullscreen = true;
            escena.appendChild(f);
        } else {
            const img = document.createElement('img');
            img.src = it.url;
            img.alt = it.pie;
            escena.appendChild(img);
        }
        document.getElementById('visor-conteo').textContent = (actual + 1) + ' / ' + items.length;
        document.getElementById('visor-pie').textContent = it.pie;
        const bajar = document.getElementById('visor-bajar');
        bajar.hidden = it.tipo === 'video';
        bajar.href = it.url;
        // Se adelantan la anterior y la siguiente para que pasar sea instantáneo
        [actual - 1, actual + 1].forEach(j => {
            const vecino = items[(j + items.length) % items.length];
            if (vecino.tipo === 'foto') new Image().src = vecino.url;
        });
    }
    function abrir(i) {
        visor.hidden = false;
        document.body.style.overflow = 'hidden';
        mostrar(i);
    }
    function cerrar() {
        visor.hidden = true;
        escena.innerHTML = '';
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.alb-foto').forEach(b => b.addEventListener('click', () => abrir(+b.dataset.i)));
    document.getElementById('visor-cerrar').onclick = cerrar;
    document.getElementById('visor-ant').onclick = () => mostrar(actual - 1);
    document.getElementById('visor-sig').onclick = () => mostrar(actual + 1);
    escena.addEventListener('click', e => { if (e.target === escena) cerrar(); });
    document.addEventListener('keydown', e => {
        if (visor.hidden) return;
        if (e.key === 'Escape') cerrar();
        if (e.key === 'ArrowLeft') mostrar(actual - 1);
        if (e.key === 'ArrowRight') mostrar(actual + 1);
    });

    // Deslizar con el dedo
    let x0 = null, y0 = null;
    escena.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    escena.addEventListener('touchend', e => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) mostrar(actual + (dx < 0 ? 1 : -1));
        else if (dy > 90 && Math.abs(dy) > Math.abs(dx)) cerrar();
        x0 = null;
    });

    if (items.length < 2) document.querySelectorAll('.visor__nav').forEach(b => b.hidden = true);
})();
</script>
<?php endif; ?>

<script>
document.querySelector('[data-copiar]')?.addEventListener('click', async e => {
    const b = e.currentTarget, url = b.dataset.copiar;
    if (navigator.share && matchMedia('(hover: none)').matches) {
        return navigator.share({ title: document.title, url }).catch(() => {});
    }
    await navigator.clipboard?.writeText(url);
    b.querySelector('span').textContent = '¡Copiado!';
    setTimeout(() => b.querySelector('span').textContent = 'Copiar enlace', 1800);
});
</script>

<style>
/* ── Hero ─────────────────────────────────────────────── */
.gal-hero {
    position: relative; min-height: 50vh;
    background: linear-gradient(160deg, #0f5a45 0%, #167a5e 50%, #1a9070 100%);
    display: flex; align-items: center; justify-content: center; text-align: center;
    overflow: hidden;
}
.gal-hero__overlay {
    position: absolute; inset: 0;
    background: repeating-linear-gradient(
        -45deg, transparent, transparent 20px,
        rgba(255,255,255,0.02) 20px, rgba(255,255,255,0.02) 40px
    );
}
.gal-hero__content { position: relative; z-index: 1; padding: 4rem 1.5rem; }
.gal-hero__etiqueta {
    display: inline-block; font-size: 0.75rem; font-weight: 700;
    letter-spacing: 0.15em; color: var(--dorado); text-transform: uppercase;
    background: rgba(255,255,255,0.1); padding: 0.3rem 1rem; border-radius: 2rem; margin-bottom: 1.25rem;
}
.gal-hero__titulo {
    font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 900; color: white; line-height: 1.15; margin-bottom: 1rem;
}
.gal-hero__titulo em { color: var(--dorado); font-style: normal; }
.gal-hero__sub { color: rgba(255,255,255,0.85); font-size: 1.05rem; }


/* ── Portada con foto ─────────────────────────────────── */
.gal-portada { position: relative; min-height: 72vh; display: flex; align-items: flex-end; overflow: hidden; background: #0c2a21; }
.gal-portada__foto { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; animation: acercar 18s ease-out both; }
@keyframes acercar { from { transform: scale(1.08); } to { transform: scale(1); } }
.gal-portada__velo { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(6,30,22,.15) 0%, rgba(6,30,22,.35) 45%, rgba(6,30,22,.92) 100%); }
.gal-portada__contenido { position: relative; z-index: 1; padding-top: 6rem; padding-bottom: 3rem; width: 100%;
                          display: flex; justify-content: space-between; align-items: flex-end; gap: 2rem; flex-wrap: wrap; }
.gal-portada__titulo { color: white; font-size: clamp(2rem, 5vw, 3.6rem); font-weight: 900; line-height: 1.1; margin: 0; max-width: 640px;
                       text-shadow: 0 2px 20px rgba(0,0,0,.35); }
.gal-portada__titulo em { color: var(--dorado); font-style: normal; }
.gal-portada__album { display: flex; flex-direction: column; gap: .25rem; max-width: 340px; text-decoration: none; color: white;
                      background: rgba(255,255,255,.12); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
                      border: 1px solid rgba(255,255,255,.2); border-radius: 1rem; padding: 1.1rem 1.25rem; transition: background .2s; }
.gal-portada__album:hover { background: rgba(255,255,255,.2); }
.gal-portada__album-label { font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--dorado); }
.gal-portada__album strong { font-size: 1.15rem; line-height: 1.25; }
.gal-portada__album span { font-size: .85rem; color: rgba(255,255,255,.85); }
.gal-portada__ver { margin-top: .4rem; font-weight: 700; color: white !important; }

/* ── Pestañas: por ciudad, actividad o fecha ──────────── */
.gal-vistas { display: inline-flex; gap: .25rem; padding: .3rem; background: #eef3f1; border-radius: 2rem; margin-bottom: 1.25rem;
              max-width: 100%; overflow-x: auto; scrollbar-width: none; scroll-margin-top: 90px; }
.gal-vistas a { flex-shrink: 0; display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1.15rem; border-radius: 2rem;
                font-size: .88rem; font-weight: 700; color: #475569; text-decoration: none; transition: background .2s, color .2s; }
.gal-vistas a:hover { color: var(--verde-dark); }
.gal-vistas a.activa { background: var(--verde); color: white; box-shadow: 0 2px 10px rgba(15,90,69,.25); }
.gal-vistas i { font-size: .8rem; }
@media (max-width: 520px) {
    .gal-vistas { display: flex; width: 100%; }
    .gal-vistas a { flex: 1; justify-content: center; padding: .55rem .3rem; font-size: .8rem; white-space: nowrap; }
    .gal-vistas i { display: none; }
}

/* ── Saltos a cada grupo ──────────────────────────────── */
.gal-saltos { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; margin-bottom: 2rem; scrollbar-width: none; }
.gal-saltos a { flex-shrink: 0; background: white; border: 2px solid #e2e8f0; color: #475569; padding: .45rem 1.05rem;
                border-radius: 2rem; font-size: .82rem; font-weight: 600; text-decoration: none; transition: all .2s; }
.gal-saltos a:hover { border-color: var(--verde); color: var(--verde); }

/* ── Ciudades como recorrido ──────────────────────────── */
.gal-ciudad { position: relative; padding-left: 3.25rem; padding-bottom: 2.75rem; scroll-margin-top: 90px; }
.gal-ciudad::before { content: ''; position: absolute; left: 1.05rem; top: 2.4rem; bottom: 0; width: 2px; background: #e2e8f0; }
.gal-ciudad:last-child::before { display: none; }
.gal-ciudad__cab { display: flex; align-items: center; gap: 1rem; margin: 0 0 1.25rem -3.25rem; }
.gal-ciudad__num { width: 2.2rem; height: 2.2rem; flex-shrink: 0; border-radius: 50%; background: var(--verde); color: white;
                   display: flex; align-items: center; justify-content: center; font-weight: 800; box-shadow: 0 0 0 5px var(--verde-light); }
.gal-ciudad__cab h2 { font-size: 1.45rem; color: var(--verde-dark); margin: 0; }
.gal-ciudad__cab p { margin: 0; font-size: .85rem; color: #64748b; }

/* ── Tarjetas de álbum ────────────────────────────────── */
.alb-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.5rem; }
.alb-card {
    display: block; background: white; border-radius: 1rem; overflow: hidden; color: inherit;
    text-decoration: none; box-shadow: 0 2px 12px rgba(0,0,0,0.07); transition: transform .25s, box-shadow .25s;
}
.alb-card:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,0,0,0.12); }
.alb-card__portada {
    aspect-ratio: 4 / 3; background: var(--verde-light); position: relative; overflow: hidden;
    display: flex; align-items: center; justify-content: center; color: var(--verde); font-size: 2.5rem;
}
.alb-card__portada img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
.alb-card:hover .alb-card__portada img { transform: scale(1.05); }
.alb-card__conteo {
    position: absolute; right: .75rem; bottom: .75rem; background: rgba(0,0,0,.65); color: white;
    font-size: .75rem; font-weight: 600; padding: .3rem .7rem; border-radius: 2rem; backdrop-filter: blur(4px);
}
.alb-card__info { padding: 1rem 1.15rem 1.15rem; }
.alb-card__info h3 { font-size: 1.05rem; color: var(--verde-dark); margin: 0 0 .3rem; line-height: 1.3; }
.alb-card__info span { font-size: .8rem; color: #64748b; }

/* Un evento: tarjeta con otras dos asomando detrás, como un paquete de fotos */
.alb-card--evento { overflow: visible; position: relative; z-index: 0; margin-top: 10px; }
.alb-card--evento::before, .alb-card--evento::after {
    content: ''; position: absolute; left: 10px; right: 10px; top: -6px; height: 40px; border-radius: 1rem 1rem 0 0;
    background: #cfe3da; z-index: -1;
}
.alb-card--evento::after { left: 20px; right: 20px; top: -11px; background: #e4efea; z-index: -2; }
.alb-card--evento .alb-card__portada { border-radius: 1rem 1rem 0 0; }
.alb-card__evento {
    position: absolute; left: .75rem; top: .75rem; background: var(--dorado); color: #1a2530;
    font-size: .72rem; font-weight: 800; padding: .3rem .7rem; border-radius: 2rem;
}

/* ── Cabecera de un álbum ─────────────────────────────── */
.alb-head { position: relative; overflow: hidden; background: #0f5a45; color: white; }
.alb-head__fondo { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.alb-head__velo { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(6,30,22,.45), rgba(6,30,22,.88)); }
.alb-head__contenido { position: relative; z-index: 1; padding-top: 3.5rem; padding-bottom: 2.25rem; }
.alb-head__volver { color: rgba(255,255,255,.85); font-size: .85rem; text-decoration: none; }
.alb-head__volver:hover { color: white; }
.alb-head__tipo { display: block; width: fit-content; margin-top: 1rem; font-size: .72rem; font-weight: 800; letter-spacing: .12em;
                  text-transform: uppercase; color: #1a2530; background: var(--dorado); padding: .3rem .8rem; border-radius: 2rem; }
.alb-head__tipo + h1 { margin-top: .6rem; }
.alb-head h1 { font-size: clamp(1.8rem, 4.5vw, 2.8rem); font-weight: 900; margin: 1rem 0 .6rem; color: white; max-width: 820px;
               text-shadow: 0 2px 16px rgba(0,0,0,.3); }
.alb-head__meta { display: flex; flex-wrap: wrap; gap: .4rem 1.25rem; font-size: .9rem; color: rgba(255,255,255,.9); margin: 0; }
.alb-head__meta i { color: var(--dorado); margin-right: .3rem; }
.alb-head__desc { max-width: 720px; margin: 1rem 0 0; color: rgba(255,255,255,.92); line-height: 1.65; font-size: 1.02rem; }
.alb-head__compartir { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: 1.5rem; }
.compartir { display: inline-flex; align-items: center; gap: .45rem; padding: .6rem 1.1rem; border-radius: 2rem; font-size: .88rem;
             font-weight: 700; text-decoration: none; cursor: pointer; border: 1px solid rgba(255,255,255,.35);
             background: rgba(255,255,255,.12); color: white; font-family: inherit; }
.compartir:hover { background: rgba(255,255,255,.22); }
.compartir--wa { background: #25d366; border-color: #25d366; }
.compartir--wa:hover { background: #1ebe5b; }

@media (max-width: 700px) {
    .gal-portada { min-height: 78vh; }
    .gal-ciudad { padding-left: 0; }
    .gal-ciudad::before { display: none; }
    .gal-ciudad__cab { margin-left: 0; }
}

/* ── Fotos del álbum: columnas tipo mosaico ───────────── */
.alb-fotos { columns: 3 260px; column-gap: .75rem; }
.alb-foto {
    display: block; width: 100%; margin: 0 0 .75rem; padding: 0; border: 0; cursor: zoom-in;
    border-radius: .6rem; overflow: hidden; position: relative; background: var(--verde-light); break-inside: avoid;
}
.alb-foto img { display: block; width: 100%; height: auto; transition: transform .4s, filter .4s; }
.alb-foto:hover img { transform: scale(1.03); filter: brightness(1.05); }
.alb-foto__sin { display: flex; aspect-ratio: 16 / 9; align-items: center; justify-content: center; font-size: 2.5rem; color: #dc2626; }
.alb-foto__play {
    position: absolute; inset: 0; margin: auto; width: 3.5rem; height: 3.5rem; border-radius: 50%;
    background: rgba(0,0,0,.6); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
}

/* ── Visor a pantalla completa ────────────────────────── */
.visor { position: fixed; inset: 0; z-index: 100000; background: #0a0f0d; display: flex; align-items: center; justify-content: center; }
.visor[hidden] { display: none; }
.visor__escena { position: absolute; inset: 3.5rem 4.5rem 3.5rem; display: flex; align-items: center; justify-content: center; }
.visor__escena img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: .25rem; user-select: none; }
.visor__escena iframe { width: min(100%, 1100px); aspect-ratio: 16 / 9; max-height: 100%; border: 0; border-radius: .5rem; background: black; }
.visor__barra { position: absolute; top: 0; left: 0; right: 0; display: flex; align-items: center; gap: .5rem; padding: .75rem 1rem; z-index: 2; }
.visor__conteo { flex: 1; color: rgba(255,255,255,.8); font-size: .85rem; font-weight: 600; }
.visor__btn {
    width: 2.6rem; height: 2.6rem; border-radius: 50%; border: 0; background: rgba(255,255,255,.12); color: white;
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 1rem; text-decoration: none;
}
.visor__btn:hover { background: rgba(255,255,255,.25); }
.visor__nav {
    position: absolute; top: 50%; transform: translateY(-50%); z-index: 2; width: 3rem; height: 3rem; border-radius: 50%;
    border: 0; background: rgba(255,255,255,.12); color: white; cursor: pointer; font-size: 1.1rem;
}
.visor__nav:hover { background: rgba(255,255,255,.25); }
.visor__nav--ant { left: 1rem; }
.visor__nav--sig { right: 1rem; }
.visor__pie { position: absolute; bottom: 0; left: 0; right: 0; margin: 0; padding: .9rem 1.5rem; text-align: center; color: rgba(255,255,255,.85); font-size: .9rem; }
@media (max-width: 700px) {
    .visor__escena { inset: 3.5rem 0 3rem; }
    .visor__nav { display: none; }
    .alb-fotos { columns: 2 140px; column-gap: .5rem; }
    .alb-foto { margin-bottom: .5rem; }
}

/* ── Estado vacío ─────────────────────────────────────── */
.gal-vacia {
    text-align: center; padding: 4rem 2rem;
    background: white; border-radius: 1rem; box-shadow: 0 2px 12px rgba(0,0,0,0.06);
}
.gal-vacia__icono { font-size: 4rem; color: #d1d5db; margin-bottom: 1.5rem; }
.gal-vacia h2 { font-size: 1.5rem; color: var(--verde-dark); margin-bottom: 0.75rem; }
.gal-vacia p { color: #6b7280; line-height: 1.7; max-width: 500px; margin: 0 auto; }

/* ── Sedes grid ───────────────────────────────────────── */
.sedes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem; margin-top: 2.5rem;
}
.sede-card {
    background: white; border-radius: 0.75rem; padding: 1.5rem 1rem;
    text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border-bottom: 3px solid var(--verde); position: relative;
    transition: transform 0.2s;
}
.sede-card:hover { transform: translateY(-3px); }
.sede-card__orden {
    position: absolute; top: 0.6rem; right: 0.8rem;
    font-size: 1.5rem; font-weight: 900; color: #f1f5f9;
}
.sede-card__icono {
    width: 2.75rem; height: 2.75rem; background: var(--verde-light); color: var(--verde);
    border-radius: 0.6rem; display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; margin: 0 auto 0.75rem;
}
.sede-card__nombre { font-size: 1rem; font-weight: 700; color: var(--verde-dark); margin-bottom: 0.2rem; }
.sede-card__estado { font-size: 0.75rem; color: #94a3b8; margin-bottom: 0.5rem; }
.sede-card__mes { font-size: 0.75rem; color: var(--dorado-dark); font-weight: 600; }
.sede-card__mes i { margin-right: 0.25rem; }

.seccion-label {
    display: inline-block; font-size: 0.72rem; font-weight: 700;
    letter-spacing: 0.12em; text-transform: uppercase; color: var(--verde);
    background: var(--verde-light); padding: 0.25rem 0.85rem;
    border-radius: 2rem; margin-bottom: 0.75rem;
}
.btn-cta-naranja {
    display: inline-flex; align-items: center; gap: 0.5rem;
    background: var(--naranja); color: white; padding: 0.85rem 2rem;
    border-radius: 0.5rem; font-weight: 700; font-size: 1rem;
    transition: background 0.2s, transform 0.2s; text-decoration: none;
}
.btn-cta-naranja:hover { background: var(--naranja-dark); transform: translateY(-2px); }
</style>
