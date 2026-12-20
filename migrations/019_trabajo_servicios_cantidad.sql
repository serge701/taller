-- Cantidad por servicio planeado en un trabajo (igual que en ventas: ej. 4 x Balanceo).
-- Los servicios ya existentes quedan con cantidad 1.
-- Importa forzando utf8mb4: mysql --default-character-set=utf8mb4 -u root taller < 019_trabajo_servicios_cantidad.sql

ALTER TABLE trabajo_servicios
    ADD COLUMN cantidad INT NOT NULL DEFAULT 1 AFTER nombre_servicio;
