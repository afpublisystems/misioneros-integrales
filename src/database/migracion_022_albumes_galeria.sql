-- ============================================================
-- MIGRACIÓN 022 — Galería por álbumes
-- Misioneros Integrales / CNBV-DIME
--
-- Hacer respaldo antes y ejecutar UNA SOLA VEZ, ANTES de subir el
-- código. Importar con juego de caracteres utf-8.
--
-- Las fotos y videos que ya existen se reparten en un álbum por cada
-- ciudad + actividad, con título y fecha que después se corrigen desde
-- el panel. Ninguna foto se mueve ni se borra.
-- ============================================================

CREATE TABLE albumes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo      VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    fecha       DATE NULL,
    sede_id     INT UNSIGNED NOT NULL,
    actividad   VARCHAR(20) NULL,
    portada_id  INT UNSIGNED NULL,
    publicado   TINYINT NOT NULL DEFAULT 1,
    destacado   TINYINT NOT NULL DEFAULT 0,
    orden       INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_albumes_sede (sede_id),
    CONSTRAINT fk_albumes_sede FOREIGN KEY (sede_id) REFERENCES sedes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE multimedia
    ADD COLUMN album_id INT UNSIGNED NULL AFTER sede_id,
    ADD KEY idx_multimedia_album (album_id, orden),
    ADD CONSTRAINT fk_multimedia_album FOREIGN KEY (album_id) REFERENCES albumes (id) ON DELETE SET NULL;

INSERT INTO albumes (titulo, fecha, sede_id, actividad)
SELECT CONCAT(CASE m.actividad
                  WHEN 'devocional'    THEN 'Devocional'
                  WHEN 'aula'          THEN 'Aula'
                  WHEN 'estudio'       THEN 'Estudios'
                  WHEN 'evangelismo'   THEN 'Evangelismo'
                  WHEN 'practicas'     THEN 'Prácticas misioneras'
                  WHEN 'oficios'       THEN 'Oficios'
                  WHEN 'comer'         THEN 'Comer juntos'
                  WHEN 'bienestar'     THEN 'Bienestar misionero'
                  WHEN 'mantenimiento' THEN 'Mantenimiento'
                  WHEN 'eventos'       THEN 'Eventos'
                  ELSE 'Fotos'
              END, ' en ', s.nombre),
       DATE(MIN(m.created_at)), m.sede_id, m.actividad
FROM multimedia m
JOIN sedes s ON s.id = m.sede_id
GROUP BY m.sede_id, m.actividad, s.nombre;

UPDATE multimedia m
JOIN albumes a ON a.sede_id = m.sede_id AND a.actividad <=> m.actividad
SET m.album_id = a.id;

-- Portada: la foto destacada, si no la primera foto, si no lo que haya
UPDATE albumes a
SET a.portada_id = (
    SELECT m.id FROM multimedia m
    WHERE m.album_id = a.id
    ORDER BY m.tipo = 'foto' DESC, m.destacado DESC, m.orden, m.id
    LIMIT 1
);

SELECT a.id, a.titulo, a.fecha, COUNT(m.id) AS items
FROM albumes a LEFT JOIN multimedia m ON m.album_id = a.id
GROUP BY a.id ORDER BY a.id;
