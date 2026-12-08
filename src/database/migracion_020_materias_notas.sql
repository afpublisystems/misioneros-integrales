-- ============================================================
-- MIGRACIÓN 020 — Materias por trimestre y notas definitivas
-- Misioneros Integrales / CNBV-DIME
--
-- Hacer respaldo antes y ejecutar UNA SOLA VEZ, ANTES de subir el
-- código que la usa. Las tablas son nuevas: no toca nada existente.
--
-- Escala de 1 a 20, aprueba con 10. Solo se guarda la definitiva.
-- ============================================================

CREATE TABLE materias (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cohorte    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    ciclo      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    trimestre  TINYINT UNSIGNED NOT NULL,
    nombre     VARCHAR(150) NOT NULL,
    profesor   VARCHAR(150) NULL,
    orden      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    activa     TINYINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_materia (cohorte, ciclo, trimestre, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    materia_id      INT UNSIGNED NOT NULL,
    aspirante_id    INT UNSIGNED NOT NULL,
    nota            DECIMAL(4,2) NOT NULL,
    actualizado_por INT UNSIGNED NULL,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nota (materia_id, aspirante_id),
    KEY idx_notas_aspirante (aspirante_id),
    CONSTRAINT fk_notas_materia   FOREIGN KEY (materia_id)   REFERENCES materias (id),
    CONSTRAINT fk_notas_aspirante FOREIGN KEY (aspirante_id) REFERENCES aspirantes (id),
    CONSTRAINT chk_nota_escala CHECK (nota BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Primer trimestre del Ciclo 1, 1ra cohorte (sep–dic 2026)
INSERT INTO materias (cohorte, ciclo, trimestre, nombre, orden) VALUES
    (1, 1, 1, 'Formación del Ministro Cristiano',   1),
    (1, 1, 1, 'Introducción Bíblica',               2),
    (1, 1, 1, 'Introducción al Antiguo Testamento', 3),
    (1, 1, 1, 'Vida Devocional',                    4),
    (1, 1, 1, 'Evangelismo',                        5);

SELECT id, trimestre, nombre FROM materias ORDER BY orden;
