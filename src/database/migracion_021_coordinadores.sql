-- ============================================================
-- MIGRACIÓN 021 — Coordinadores del programa y su ficha
-- Misioneros Integrales / CNBV-DIME
--
-- Hacer respaldo antes y ejecutar UNA SOLA VEZ, ANTES de subir el
-- código. Importar con juego de caracteres utf-8. Tabla nueva: no toca
-- nada existente. El resto de los datos se carga desde el panel
-- (Coordinadores).
-- ============================================================

CREATE TABLE coordinadores (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombres          VARCHAR(100) NOT NULL,
    apellidos        VARCHAR(100) NOT NULL,
    cargo            VARCHAR(150) NOT NULL,
    foto             VARCHAR(200) NULL,
    presentacion     TEXT NULL,
    ciudad           VARCHAR(100) NULL,
    estado           VARCHAR(100) NULL,
    iglesia          VARCHAR(150) NULL,
    pastor           VARCHAR(150) NULL,
    anos_ministerio  TINYINT UNSIGNED NULL,
    formacion        TEXT NULL,
    trayectoria      TEXT NULL,
    telefono         VARCHAR(30) NULL,
    email            VARCHAR(150) NULL,
    orden            TINYINT UNSIGNED NOT NULL DEFAULT 0,
    activo           TINYINT NOT NULL DEFAULT 1,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO coordinadores (nombres, apellidos, cargo, telefono, orden) VALUES
    ('José',    'Ramos',           'Coordinador del programa',  '0424-5886540', 1),
    ('Yohanna', 'García de Ramos', 'Coordinadora del programa', '0424-5905392', 2);

SELECT id, nombres, apellidos, cargo FROM coordinadores ORDER BY orden;
