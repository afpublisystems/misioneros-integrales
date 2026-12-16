-- ============================================================
-- MIGRACIÓN 023 — Eventos de la galería
-- Misioneros Integrales / CNBV-DIME
--
-- Hacer respaldo antes y ejecutar UNA SOLA VEZ, ANTES de subir el
-- código. Importar con juego de caracteres utf-8.
--
-- Un evento junta varios álbumes de una misma ocasión (las prácticas
-- en Carayaca, una graduación, un campamento). Cada álbum sigue en su
-- ciudad; el evento es opcional y no mueve ni borra nada.
-- ============================================================

CREATE TABLE galeria_eventos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo      VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE albumes
    ADD COLUMN evento_id INT UNSIGNED NULL AFTER sede_id,
    ADD KEY idx_albumes_evento (evento_id),
    ADD CONSTRAINT fk_albumes_evento FOREIGN KEY (evento_id) REFERENCES galeria_eventos (id) ON DELETE SET NULL;
