-- =====================================================================================
-- ÍNDICES DE OPTIMIZACIÓN PARA REPORTES - SISTEMA MEDI-SAFCI
-- Fecha: 2026-12-17
--
-- Acelera: pirámides poblacionales, sala situacional (departamental y municipal)
--          y estimaciones poblacionales (municipal, departamental, nacional y sus Excel).
--
-- * NO modifica ni borra datos: solo agrega índices.
-- * Es seguro ejecutarlo más de una vez: si un índice ya existe, se omite.
-- * Compatible con MySQL 5.6+ / MariaDB 10.x (consola o pestaña SQL de phpMyAdmin).
--
-- RECOMENDACIONES PARA PRODUCCIÓN:
--   1. Sacar un respaldo de la base antes de ejecutar.
--   2. Ejecutar en horario de bajo uso: en tablas grandes (integrante_cf, nombre)
--      la creación de cada índice puede tardar desde segundos hasta algunos minutos.
--      InnoDB permite leer y escribir mientras se crea, pero el servidor estará más cargado.
--   3. Seleccionar primero la base correcta (ej.: USE safci_db;).
-- =====================================================================================

-- USE safci_db;

-- -------------------------------------------------------------------------------------
-- 1) integrante_cf (idcarpeta_familiar, estado)
--    Conteo de integrantes CONSOLIDADOS por carpeta (sala situacional, pirámides).
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'integrante_cf'
                  AND index_name = 'idx_icf_carpeta_estado');
SET @sql := IF(@existe = 0,
    'ALTER TABLE integrante_cf ADD INDEX idx_icf_carpeta_estado (idcarpeta_familiar, estado)',
    'SELECT ''idx_icf_carpeta_estado ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 2) carpeta_familiar (idmunicipio, estado, idusuario)
--    Población y personal SAFCI por municipio (mapa de la sala situacional departamental).
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'carpeta_familiar'
                  AND index_name = 'idx_cf_mun_estado_usuario');
SET @sql := IF(@existe = 0,
    'ALTER TABLE carpeta_familiar ADD INDEX idx_cf_mun_estado_usuario (idmunicipio, estado, idusuario)',
    'SELECT ''idx_cf_mun_estado_usuario ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 3) carpeta_familiar (idarea_influencia, estado)
--    Habitantes y familias por área de influencia (mapa de la sala situacional municipal).
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'carpeta_familiar'
                  AND index_name = 'idx_cf_area_estado');
SET @sql := IF(@existe = 0,
    'ALTER TABLE carpeta_familiar ADD INDEX idx_cf_area_estado (idarea_influencia, estado)',
    'SELECT ''idx_cf_area_estado ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 4) carpeta_familiar (idestablecimiento_salud, estado)
--    Estimación poblacional municipal (agrupa por establecimiento).
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'carpeta_familiar'
                  AND index_name = 'idx_cf_est_estado');
SET @sql := IF(@existe = 0,
    'ALTER TABLE carpeta_familiar ADD INDEX idx_cf_est_estado (idestablecimiento_salud, estado)',
    'SELECT ''idx_cf_est_estado ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 5) integrante_cf (idcarpeta_familiar, idnombre, edad)
--    Estimaciones poblacionales: edad y nombre del integrante sin leer la fila completa.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'integrante_cf'
                  AND index_name = 'idx_icf_carpeta_nom_edad');
SET @sql := IF(@existe = 0,
    'ALTER TABLE integrante_cf ADD INDEX idx_icf_carpeta_nom_edad (idcarpeta_familiar, idnombre, edad)',
    'SELECT ''idx_icf_carpeta_nom_edad ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 6) nombre (idnombre, idgenero)
--    Género del integrante sin leer la fila completa de nombre.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'nombre'
                  AND index_name = 'idx_nom_id_genero');
SET @sql := IF(@existe = 0,
    'ALTER TABLE nombre ADD INDEX idx_nom_id_genero (idnombre, idgenero)',
    'SELECT ''idx_nom_id_genero ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- Verificación: debe listar los 6 índices
-- -------------------------------------------------------------------------------------
SELECT table_name AS tabla, index_name AS indice,
       GROUP_CONCAT(column_name ORDER BY seq_in_index) AS columnas
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND index_name IN ('idx_icf_carpeta_estado', 'idx_cf_mun_estado_usuario', 'idx_cf_area_estado',
                     'idx_cf_est_estado', 'idx_icf_carpeta_nom_edad', 'idx_nom_id_genero')
GROUP BY table_name, index_name
ORDER BY table_name, index_name;

-- -------------------------------------------------------------------------------------
-- REVERTIR (solo si fuera necesario): descomentar y ejecutar
-- -------------------------------------------------------------------------------------
-- ALTER TABLE integrante_cf    DROP INDEX idx_icf_carpeta_estado;
-- ALTER TABLE carpeta_familiar DROP INDEX idx_cf_mun_estado_usuario;
-- ALTER TABLE carpeta_familiar DROP INDEX idx_cf_area_estado;
-- ALTER TABLE carpeta_familiar DROP INDEX idx_cf_est_estado;
-- ALTER TABLE integrante_cf    DROP INDEX idx_icf_carpeta_nom_edad;
-- ALTER TABLE nombre           DROP INDEX idx_nom_id_genero;
