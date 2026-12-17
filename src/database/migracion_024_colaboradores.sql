-- ============================================================
-- MIGRACIÓN 024 — Tabla de colaboradores
-- Misioneros Integrales / CNBV-DIME
--
-- La tabla la usan el formulario "Sé parte" de la home y la página
-- /admin/colaboradores, pero nunca estuvo en schema.sql ni en una
-- migración. Sin ella, /admin/colaboradores da error 500.
--
-- Si la tabla ya existe no hace nada. Importar con juego de
-- caracteres utf-8.
-- ============================================================

CREATE TABLE IF NOT EXISTS colaboradores (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(200) NOT NULL,
    organizacion VARCHAR(200) NULL,
    email        VARCHAR(200) NOT NULL,
    tipo         ENUM('economico','especie','servicios','voluntariado','otro') NOT NULL DEFAULT 'otro',
    mensaje      TEXT NULL,
    aprobado     TINYINT(1) NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
