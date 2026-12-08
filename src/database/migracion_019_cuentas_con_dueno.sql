-- ============================================================
-- MIGRACIÓN 019 — Cada cuenta dice de quién es
-- Misioneros Integrales / CNBV-DIME
--
-- Hacer respaldo antes y ejecutar UNA SOLA VEZ, ANTES de subir el
-- código: el código nuevo lee cuentas.pertenece y falla sin la columna;
-- el código viejo no la usa, así que correrla primero no rompe nada.
--
-- Una cuenta con dueño (CNBV-DIME o coordinador) fija el destino de
-- recepción de todo ingreso que se cargue en ella: lo que entra a la
-- cuenta de la Convención va solo a Traslados. Las cuentas viejas
-- (Zelle, Pago Móvil…) quedan sin dueño y siguen pidiendo el destino
-- a mano hasta que se les asigne uno desde Finanzas → Cuentas.
-- ============================================================

ALTER TABLE cuentas
    ADD COLUMN pertenece ENUM('cnbv_dime', 'coordinador') NULL DEFAULT NULL AFTER moneda;

SELECT id, nombre, tipo, moneda, pertenece, titular, detalle, activa FROM cuentas ORDER BY orden;
