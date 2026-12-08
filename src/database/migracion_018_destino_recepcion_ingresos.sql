-- ============================================================
-- MIGRACIÓN 018 — Destino de recepción de los ingresos
-- Misioneros Integrales / CNBV-DIME
--
-- IMPORTANTE:
-- 1. Hacer respaldo de la base de datos antes de ejecutar.
-- 2. Ejecutar UNA SOLA VEZ en la base de producción.
-- 3. No ejecutar hasta haber desplegado/probado el código compatible.
--
-- La cuenta o método (Pago Móvil, Zelle, efectivo, etc.) no determina
-- quién recibió el dinero. Este campo registra ese destino por separado.
-- Los registros no identificados quedan por_clasificar y no son elegibles
-- para solicitudes de traslado.
-- ============================================================

ALTER TABLE ingresos
    ADD COLUMN destino_recepcion
        ENUM('cnbv_dime', 'coordinador', 'por_clasificar')
        NOT NULL DEFAULT 'por_clasificar'
        AFTER cuenta_id,
    ADD INDEX idx_ingresos_destino_solicitud_estatus
        (destino_recepcion, solicitud_id, estatus);

-- Históricos recibidos directamente por coordinadores:
-- 15 ingresos espejo de préstamos + 2 aportes de movilización + 1 matrícula en efectivo.
UPDATE ingresos
SET destino_recepcion = 'coordinador'
WHERE id IN (
    1, 2, 3, 5, 8, 12, 13, 14, 15,
    16, 17, 18, 19, 20, 21, 22, 24, 25
);

-- Históricos recibidos por CNBV-DIME:
-- Matrículas que fueron pagadas a la cuenta de la Convención.
UPDATE ingresos
SET destino_recepcion = 'cnbv_dime'
WHERE id IN (
    4, 6, 7, 9, 10, 11, 26, 27, 28, 29, 30, 31, 32, 33
);

-- Verificación posterior: los conteos deben coincidir con la clasificación acordada.
SELECT destino_recepcion, COUNT(*) AS operaciones,
       SUM(monto_usd) AS total_usd, SUM(monto_ves) AS total_ves
FROM ingresos
WHERE id IN (
    1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16,
    17, 18, 19, 20, 21, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33
)
GROUP BY destino_recepcion
ORDER BY destino_recepcion;

-- Debe devolver cero para los ingresos vinculados a solicitudes históricas
-- que no sean CNBV-DIME.
SELECT COUNT(*) AS vinculados_con_destino_incorrecto
FROM ingresos
WHERE solicitud_id IS NOT NULL
  AND destino_recepcion <> 'cnbv_dime';

-- Ingresos confirmados elegibles actualmente para una nueva solicitud.
SELECT COUNT(*) AS operaciones_elegibles,
       COALESCE(SUM(monto_usd), 0) AS total_usd,
       COALESCE(SUM(monto_ves), 0) AS total_ves
FROM ingresos
WHERE estatus = 'confirmado'
  AND solicitud_id IS NULL
  AND destino_recepcion = 'cnbv_dime';
