-- Kilometraje del vehículo (opcional) al momento de la venta / al ingresar a un trabajo.
-- Al finalizar un trabajo, la venta generada hereda el kilometraje del trabajo.
-- Importa forzando utf8mb4: mysql --default-character-set=utf8mb4 -u root taller < 020_vehiculo_km.sql

ALTER TABLE ventas
    ADD COLUMN vehiculo_km INT UNSIGNED NULL AFTER vehiculo_color;

ALTER TABLE trabajos
    ADD COLUMN vehiculo_km INT UNSIGNED NULL AFTER vehiculo_color;
