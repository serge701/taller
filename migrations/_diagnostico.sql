-- Diagnóstico: revisa qué migraciones YA están aplicadas en esta base de datos.
-- Solo LEE (no modifica nada) — seguro de correr en producción.
-- Uso: ejecútalo en phpMyAdmin (pestaña SQL, elige tu BD primero) o por SSH:
--   mysql --default-character-set=utf8mb4 -u usuario -p basedatos < _diagnostico.sql
-- Lee la columna "aplicada": 'SI' = ya corrida, no la vuelvas a correr.
--                            'NO' = hace falta correrla.

SELECT '001_init' AS migracion,
       IF(COUNT(*) > 0, 'SI', 'NO') AS aplicada
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas'

UNION ALL
SELECT '002_users_foto',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'foto'

UNION ALL
SELECT '003_metodo_pago_tarjetas',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = 'metodo_pago'
      AND COLUMN_TYPE LIKE '%Tarjeta de D_bito%'

UNION ALL
SELECT '004_trabajos',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trabajos'

UNION ALL
SELECT '005_configuracion',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracion'

UNION ALL
SELECT '006_vehiculos_catalogo',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas'

UNION ALL
SELECT '007_vehiculo_modelo_anio',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = 'vehiculo_modelo'

UNION ALL
SELECT '008_vehiculos_catalogo_ampliado (datos: Datsun/VAM)',
       IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas') = 0, 'N/A (falta 006)',
          IF((SELECT COUNT(*) FROM vehiculo_marcas WHERE nombre IN ('Datsun','VAM')) >= 2, 'SI', 'NO'))

UNION ALL
SELECT '009_dodge_caravan (datos: Dodge Caravan)',
       IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas') = 0, 'N/A (falta 006)',
          IF((SELECT COUNT(*) FROM vehiculo_modelos vm INNER JOIN vehiculo_marcas ma ON ma.id = vm.marca_id
              WHERE ma.nombre = 'Dodge' AND vm.nombre IN ('Caravan','Grand Caravan')) >= 1, 'SI', 'NO'))

UNION ALL
SELECT '010_vehiculos_revision_final (datos: MG/BYD/GWM/Volvo/Buick)',
       IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas') = 0, 'N/A (falta 006)',
          IF((SELECT COUNT(*) FROM vehiculo_marcas WHERE nombre IN ('MG','BYD','GWM','Volvo','Buick')) >= 5, 'SI', 'NO'))

UNION ALL
SELECT '011_quitar_placas (DROP COLUMN)',
       IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND COLUMN_NAME = 'vehiculo_placas') = 0, 'SI', 'NO')

UNION ALL
SELECT '012_ford_fusion (datos: Ford Fusion)',
       IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas') = 0, 'N/A (falta 006)',
          IF((SELECT COUNT(*) FROM vehiculo_modelos vm INNER JOIN vehiculo_marcas ma ON ma.id = vm.marca_id
              WHERE ma.nombre = 'Ford' AND vm.nombre = 'Fusion') >= 1, 'SI', 'NO'))

UNION ALL
SELECT '013_vehiculos_ovdb_crosscheck (datos: Ford Bronco)',
       IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculo_marcas') = 0, 'N/A (falta 006)',
          IF((SELECT COUNT(*) FROM vehiculo_modelos vm INNER JOIN vehiculo_marcas ma ON ma.id = vm.marca_id
              WHERE ma.nombre = 'Ford' AND vm.nombre = 'Bronco') >= 1, 'SI', 'NO'))

UNION ALL
SELECT '014_configuracion_regimen_fiscal',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracion' AND COLUMN_NAME = 'regimen_fiscal'

UNION ALL
SELECT '015_cliente_vehiculos',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cliente_vehiculos'

UNION ALL
SELECT '016_vin_consultas',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vin_consultas'

UNION ALL
SELECT '017_servicios_descripcion',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'servicios' AND COLUMN_NAME = 'descripcion'

UNION ALL
SELECT '018_notas_pago',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notas_pago'

UNION ALL
SELECT '019_trabajo_servicios_cantidad',
       IF(COUNT(*) > 0, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trabajo_servicios' AND COLUMN_NAME = 'cantidad'

UNION ALL
SELECT '020_vehiculo_km',
       IF(COUNT(*) >= 2, 'SI', 'NO')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('ventas','trabajos') AND COLUMN_NAME = 'vehiculo_km';
