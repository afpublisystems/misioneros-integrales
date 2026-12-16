<?php
/**
 * GaleriaModel
 * Álbumes de la galería y sus fotos y videos (tabla multimedia).
 * Cada foto tiene su original (url) y una miniatura (thumb_url) que
 * arma el navegador al subirla; mientras no la tenga, thumb_url = url.
 */

class GaleriaModel extends Model {

    protected string $tabla = 'albumes';

    /** Álbumes con su portada y cuántas fotos y videos tienen. */
    public function albumes(bool $solo_publicados): array {
        $activos = $solo_publicados ? 'AND m.activo = 1' : '';
        return $this->db->query("
            SELECT a.*, s.nombre AS sede_nombre, s.estado AS sede_estado, s.orden AS sede_orden,
                   e.titulo AS evento_titulo,
                   COALESCE(p.thumb_url, p.url) AS portada,
                   CASE WHEN p.tipo = 'foto' THEN p.url ELSE p.thumb_url END AS portada_grande,
                   p.tipo AS portada_tipo,
                   (SELECT COUNT(*) FROM multimedia m WHERE m.album_id = a.id AND m.tipo = 'foto' $activos)  AS fotos,
                   (SELECT COUNT(*) FROM multimedia m WHERE m.album_id = a.id AND m.tipo = 'video' $activos) AS videos
            FROM albumes a
            JOIN sedes s ON s.id = a.sede_id
            LEFT JOIN galeria_eventos e ON e.id = a.evento_id
            LEFT JOIN multimedia p ON p.id = a.portada_id
            " . ($solo_publicados ? "WHERE a.publicado = 1 AND s.activa = 1" : "") . "
            ORDER BY a.orden, a.fecha IS NULL, a.fecha DESC, a.id DESC
        ")->fetchAll();
    }

    public function album(int $id, bool $solo_publicado): array|false {
        $stmt = $this->db->prepare("
            SELECT a.*, s.nombre AS sede_nombre, s.estado AS sede_estado, e.titulo AS evento_titulo,
                   CASE WHEN p.tipo = 'foto' THEN p.url ELSE p.thumb_url END AS portada_grande
            FROM albumes a
            JOIN sedes s ON s.id = a.sede_id
            LEFT JOIN galeria_eventos e ON e.id = a.evento_id
            LEFT JOIN multimedia p ON p.id = a.portada_id
            WHERE a.id = :id" . ($solo_publicado ? " AND a.publicado = 1 AND s.activa = 1" : "")
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /** Eventos con cuántos álbumes tienen, el más nuevo primero. */
    public function eventos(): array {
        return $this->db->query("
            SELECT e.*, (SELECT COUNT(*) FROM albumes a WHERE a.evento_id = e.id) AS total_albumes
            FROM galeria_eventos e ORDER BY e.id DESC
        ")->fetchAll();
    }

    public function evento(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM galeria_eventos WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function guardarEvento(string $titulo, ?string $descripcion, int $id = 0): int {
        if ($id) {
            $this->db->prepare("UPDATE galeria_eventos SET titulo = :t, descripcion = :d WHERE id = :id")
                     ->execute([':t' => $titulo, ':d' => $descripcion, ':id' => $id]);
            return $id;
        }
        $this->db->prepare("INSERT INTO galeria_eventos (titulo, descripcion) VALUES (:t, :d)")
                 ->execute([':t' => $titulo, ':d' => $descripcion]);
        return (int) $this->db->lastInsertId();
    }

    /** Los álbumes del evento quedan sueltos en su ciudad (ON DELETE SET NULL). */
    public function eliminarEvento(int $id): void {
        $this->db->prepare("DELETE FROM galeria_eventos WHERE id = :id")->execute([':id' => $id]);
    }

    public function items(int $album_id, bool $solo_activos): array {
        $stmt = $this->db->prepare("
            SELECT * FROM multimedia
            WHERE album_id = :a" . ($solo_activos ? " AND activo = 1" : "") . "
            ORDER BY orden, id
        ");
        $stmt->execute([':a' => $album_id]);
        return $stmt->fetchAll();
    }

    public function item(int $id, int $album_id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM multimedia WHERE id = :id AND album_id = :a");
        $stmt->execute([':id' => $id, ':a' => $album_id]);
        return $stmt->fetch();
    }

    public function guardarAlbum(array $d, int $id = 0): int {
        if ($id) {
            $this->actualizar($id, $d);
            // Las fotos siguen a su álbum si cambia de ciudad
            $this->db->prepare("UPDATE multimedia SET sede_id = :s WHERE album_id = :a")
                     ->execute([':s' => $d['sede_id'], ':a' => $id]);
            return $id;
        }
        return $this->insertar($d);
    }

    public function agregarItem(array $album, string $tipo, string $url, ?string $thumb, ?string $descripcion): int {
        $this->db->prepare("
            INSERT INTO multimedia (sede_id, album_id, titulo, descripcion, tipo, actividad, url, thumb_url, orden)
            VALUES (:s, :a, :t, :d, :tipo, :act, :url, :thumb,
                    (SELECT COALESCE(MAX(mx.orden), 0) + 1 FROM multimedia mx WHERE mx.album_id = :a2))
        ")->execute([
            ':s' => $album['sede_id'], ':a' => $album['id'], ':t' => $album['titulo'], ':d' => $descripcion,
            ':tipo' => $tipo, ':act' => $album['actividad'], ':url' => $url, ':thumb' => $thumb, ':a2' => $album['id'],
        ]);
        $id = (int) $this->db->lastInsertId();

        // El primer ítem que entra a un álbum sin portada se queda de portada
        $this->db->prepare("UPDATE albumes SET portada_id = :p WHERE id = :a AND portada_id IS NULL")
                 ->execute([':p' => $id, ':a' => $album['id']]);
        return $id;
    }

    public function ponerMiniatura(int $item_id, string $thumb): void {
        $this->db->prepare("UPDATE multimedia SET thumb_url = :t WHERE id = :id")
                 ->execute([':t' => $thumb, ':id' => $item_id]);
    }

    public function ponerPortada(int $album_id, int $item_id): void {
        $this->db->prepare("UPDATE albumes SET portada_id = :p WHERE id = :a")
                 ->execute([':p' => $item_id, ':a' => $album_id]);
    }

    public function alternarActivo(int $item_id): void {
        $this->db->prepare("UPDATE multimedia SET activo = NOT activo WHERE id = :id")->execute([':id' => $item_id]);
    }

    public function eliminarItem(int $album_id, int $item_id): void {
        $this->db->prepare("DELETE FROM multimedia WHERE id = :id")->execute([':id' => $item_id]);
        $this->repararPortada($album_id);
    }

    /** Si la portada ya no está en el álbum (o no hay), toma su lugar la primera foto. */
    private function repararPortada(int $album_id): void {
        $this->db->prepare("
            UPDATE albumes a SET a.portada_id = (
                SELECT m.id FROM multimedia m WHERE m.album_id = :a1
                ORDER BY m.tipo = 'foto' DESC, m.orden, m.id LIMIT 1
            ) WHERE a.id = :a2
              AND (a.portada_id IS NULL OR NOT EXISTS (SELECT 1 FROM multimedia x WHERE x.id = a.portada_id AND x.album_id = :a3))
        ")->execute([':a1' => $album_id, ':a2' => $album_id, ':a3' => $album_id]);
    }

    /** Guarda el orden en que quedaron tras arrastrarlos: $ids en el orden nuevo. */
    public function ordenarAlbumes(array $ids): void {
        $stmt = $this->db->prepare("UPDATE albumes SET orden = :o WHERE id = :id");
        foreach (array_values($ids) as $i => $id) {
            $stmt->execute([':o' => $i + 1, ':id' => (int) $id]);
        }
    }

    public function ordenarItems(int $album_id, array $ids): void {
        $stmt = $this->db->prepare("UPDATE multimedia SET orden = :o WHERE id = :id AND album_id = :a");
        foreach (array_values($ids) as $i => $id) {
            $stmt->execute([':o' => $i + 1, ':id' => (int) $id, ':a' => $album_id]);
        }
    }

    /** Solo un álbum destacado a la vez: es el que sale grande arriba en la galería. */
    public function alternarDestacado(array $album): void {
        $this->db->exec("UPDATE albumes SET destacado = 0");
        if (!$album['destacado']) {
            $this->db->prepare("UPDATE albumes SET destacado = 1 WHERE id = :id")->execute([':id' => $album['id']]);
        }
    }

    public function ponerPie(int $item_id, ?string $pie): void {
        $this->db->prepare("UPDATE multimedia SET descripcion = :d WHERE id = :id")
                 ->execute([':d' => $pie, ':id' => $item_id]);
    }

    /** Ítems de este álbum entre los $ids pedidos; lo que no sea del álbum se ignora. */
    public function itemsDe(int $album_id, array $ids): array {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT * FROM multimedia WHERE album_id = ? AND id IN ($marcas)");
        $stmt->execute([$album_id, ...$ids]);
        return $stmt->fetchAll();
    }

    public function mostrarItems(array $items, bool $activo): void {
        $stmt = $this->db->prepare("UPDATE multimedia SET activo = :v WHERE id = :id");
        foreach ($items as $it) $stmt->execute([':v' => (int) $activo, ':id' => $it['id']]);
    }

    /** Pasa los ítems al final del álbum destino, que les da su ciudad y actividad. */
    public function moverItems(array $items, array $origen, array $destino): void {
        $this->db->beginTransaction();
        $siguiente = $this->db->prepare("SELECT COALESCE(MAX(orden), 0) + 1 FROM multimedia WHERE album_id = :a");
        $mover = $this->db->prepare("
            UPDATE multimedia SET album_id = :a, sede_id = :s, actividad = :act, orden = :o WHERE id = :id
        ");
        foreach ($items as $it) {
            $siguiente->execute([':a' => $destino['id']]);
            $mover->execute([':a' => $destino['id'], ':s' => $destino['sede_id'], ':act' => $destino['actividad'],
                             ':o' => (int) $siguiente->fetchColumn(), ':id' => $it['id']]);
        }
        $this->repararPortada((int) $origen['id']);
        $this->repararPortada((int) $destino['id']);
        $this->db->commit();
    }

    public function eliminarItems(array $items, int $album_id): void {
        $stmt = $this->db->prepare("DELETE FROM multimedia WHERE id = :id");
        foreach ($items as $it) $stmt->execute([':id' => $it['id']]);
        $this->repararPortada($album_id);
    }

    /** Solo se borra un álbum vacío; uno con fotos se despublica. */
    public function eliminarAlbumVacio(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM albumes WHERE id = :id AND NOT EXISTS (SELECT 1 FROM multimedia WHERE album_id = :id2)");
        $stmt->execute([':id' => $id, ':id2' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Fotos locales que todavía usan el original como miniatura. */
    public function sinMiniatura(int $album_id): array {
        $stmt = $this->db->prepare("
            SELECT id, url FROM multimedia
            WHERE album_id = :a AND tipo = 'foto' AND (thumb_url IS NULL OR thumb_url = url)
              AND url LIKE '/%'
        ");
        $stmt->execute([':a' => $album_id]);
        return $stmt->fetchAll();
    }

    /** URL para poner en un iframe a partir del enlace de YouTube o Vimeo. */
    public static function urlEmbed(string $url): string {
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
        }
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1';
        }
        return $url;
    }
}
