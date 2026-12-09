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
            SELECT a.*, s.nombre AS sede_nombre, s.estado AS sede_estado,
                   COALESCE(p.thumb_url, p.url) AS portada,
                   p.tipo AS portada_tipo,
                   (SELECT COUNT(*) FROM multimedia m WHERE m.album_id = a.id AND m.tipo = 'foto' $activos)  AS fotos,
                   (SELECT COUNT(*) FROM multimedia m WHERE m.album_id = a.id AND m.tipo = 'video' $activos) AS videos
            FROM albumes a
            JOIN sedes s ON s.id = a.sede_id
            LEFT JOIN multimedia p ON p.id = a.portada_id
            " . ($solo_publicados ? "WHERE a.publicado = 1 AND s.activa = 1" : "") . "
            ORDER BY a.fecha IS NULL, a.fecha DESC, a.id DESC
        ")->fetchAll();
    }

    public function album(int $id, bool $solo_publicado): array|false {
        $stmt = $this->db->prepare("
            SELECT a.*, s.nombre AS sede_nombre, s.estado AS sede_estado
            FROM albumes a
            JOIN sedes s ON s.id = a.sede_id
            WHERE a.id = :id" . ($solo_publicado ? " AND a.publicado = 1 AND s.activa = 1" : "")
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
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
        // Si era la portada, toma su lugar la primera foto que quede
        $this->db->prepare("
            UPDATE albumes SET portada_id = (
                SELECT m.id FROM multimedia m WHERE m.album_id = :a1
                ORDER BY m.tipo = 'foto' DESC, m.orden, m.id LIMIT 1
            ) WHERE id = :a2 AND (portada_id = :item OR portada_id IS NULL)
        ")->execute([':a1' => $album_id, ':a2' => $album_id, ':item' => $item_id]);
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
