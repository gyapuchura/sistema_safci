-- =====================================================================================
-- ÍNDICES DE OPTIMIZACIÓN PARA REPORTES - SISTEMA MEDI-SAFCI
-- Fecha: 2026-12-17 (índice 7 agregado el 2026-12-18, índice 8 el 2026-12-23,
--        índice 9 el 2026-12-28, índice 10 el 2026-12-29, índice 11 el 2026-12-30)
--
-- Acelera: pirámides poblacionales, sala situacional (departamental y municipal),
--          estimaciones poblacionales (municipal, departamental, nacional y sus Excel)
--          y gráficas de determinantes de salud de carpetas familiares.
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
--   4. ANTES de ejecutar, revisar que no haya consultas largas en curso (ver PASO PREVIO).
--
-- ¡IMPORTANTE! Un ALTER TABLE necesita que terminen las consultas que ya están usando la tabla.
-- Mientras espera ("Waiting for table metadata lock"), TODAS las consultas nuevas sobre esa
-- tabla quedan en cola y el sistema se bloquea para los usuarios. Por eso este script limita
-- la espera a 10 segundos: si no consigue la tabla, se detiene con el error
-- "Lock wait timeout exceeded" SIN bloquear a nadie. En ese caso: revisar el PASO PREVIO,
-- esperar o cancelar la consulta larga, y volver a ejecutar el script (omite lo ya creado).
-- =====================================================================================

-- USE safci_db;

-- -------------------------------------------------------------------------------------
-- PASO PREVIO (ejecutar por separado y revisar): consultas activas que llevan más de 10 s.
-- Si aparece alguna sobre integrante_cf, carpeta_familiar o nombre, esperar a que termine
-- o, si es un SELECT colgado (ej.: horas corriendo), cancelarlo con: KILL <id>;
-- -------------------------------------------------------------------------------------
-- SELECT id, user, time AS segundos, state AS estado, LEFT(info, 120) AS consulta
-- FROM information_schema.processlist
-- WHERE command <> 'Sleep' AND time > 10
-- ORDER BY time DESC;

-- Máximo 10 segundos esperando el bloqueo de cada tabla (solo afecta a esta sesión)
SET SESSION lock_wait_timeout = 10;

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
-- 7) determinante_salud_cf (iddeterminante_salud, idcat_determinante_salud, iditem_determinante_salud)
--    Conteo de familias por ítem de determinante (determinante_*, riesgos_*_cf,
--    tenencia_animales, grafica_determinantes_cf). Tabla grande (~12 millones de filas):
--    en local tardó ~33 s en crearse.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'determinante_salud_cf'
                  AND index_name = 'idx_dscf_det_cat_item');
SET @sql := IF(@existe = 0,
    'ALTER TABLE determinante_salud_cf ADD INDEX idx_dscf_det_cat_item (iddeterminante_salud, idcat_determinante_salud, iditem_determinante_salud)',
    'SELECT ''idx_dscf_det_cat_item ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 8) determinante_salud_cf (idcarpeta_familiar, iddeterminante_salud, idcat_determinante_salud,
--                           iditem_determinante_salud)
--    Determinantes de salud por MUNICIPIO (determinante_servicios_basicos_mun y similares):
--    cuenta los ítems de las carpetas del municipio sin leer la fila completa.
--    Municipio más grande: de 10-15 s a 0,1 s. Tabla grande (~12 millones de filas):
--    en local tardó ~36 s en crearse.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'determinante_salud_cf'
                  AND index_name = 'idx_dscf_carpeta_det_cat_item');
SET @sql := IF(@existe = 0,
    'ALTER TABLE determinante_salud_cf ADD INDEX idx_dscf_carpeta_det_cat_item (idcarpeta_familiar, iddeterminante_salud, idcat_determinante_salud, iditem_determinante_salud)',
    'SELECT ''idx_dscf_carpeta_det_cat_item ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 9) registro_enfermedad (idnotificacion_ep, idsospecha_diag, gestion, cifra)
--    Vigilancia epidemiológica (marco_ep_municipal, marco_ep_*_sala, marco_ep_establecimiento,
--    notificaciones_ep_semana, reporte_enfermedad_nacional y similares): suma las cifras de
--    una sospecha en las notificaciones de un municipio/departamento/establecimiento sin leer
--    la fila completa del registro. Municipio más grande: de 2,7 s a 0,1 s por consulta.
--    Tabla grande (~6 millones de filas en local, más en producción): en local tardó ~16 s.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'registro_enfermedad'
                  AND index_name = 'idx_re_notif_sosp_gest_cifra');
SET @sql := IF(@existe = 0,
    'ALTER TABLE registro_enfermedad ADD INDEX idx_re_notif_sosp_gest_cifra (idnotificacion_ep, idsospecha_diag, gestion, cifra)',
    'SELECT ''idx_re_notif_sosp_gest_cifra ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 10) integrante_factor_riesgo (idfactor_riesgo_cf, idintegrante_cf)
--     Salud de integrantes a nivel nacional (salud_integrantes_grafica): cuenta las personas
--     distintas de cada factor de riesgo leyendo solo el índice, ya ordenado.
--     Tabla mediana (~1 millón de filas): en local tardó pocos segundos.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'integrante_factor_riesgo'
                  AND index_name = 'idx_ifr_factor_integrante');
SET @sql := IF(@existe = 0,
    'ALTER TABLE integrante_factor_riesgo ADD INDEX idx_ifr_factor_integrante (idfactor_riesgo_cf, idintegrante_cf)',
    'SELECT ''idx_ifr_factor_integrante ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- 11) determinante_salud_cf (iddeterminante_salud, idcat_determinante_salud,
--     iditem_determinante_salud, valor_cf)
--     Determinantes de salud a nivel nacional con respuestas SI/NO (determinante_estructura_vivienda_nal
--     y determinante_salud_alimentaria_nal): cuenta por valor_cf leyendo solo el índice.
--     Tabla grande (~12 millones de filas): en local tardó 30 segundos y ocupa ~360 MB.
-- -------------------------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'determinante_salud_cf'
                  AND index_name = 'idx_dscf_det_cat_item_valor');
SET @sql := IF(@existe = 0,
    'ALTER TABLE determinante_salud_cf ADD INDEX idx_dscf_det_cat_item_valor (iddeterminante_salud, idcat_determinante_salud, iditem_determinante_salud, valor_cf)',
    'SELECT ''idx_dscf_det_cat_item_valor ya existe: se omite'' AS mensaje');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------------------
-- Verificación: debe listar los 11 índices
-- -------------------------------------------------------------------------------------
SELECT table_name AS tabla, index_name AS indice,
       GROUP_CONCAT(column_name ORDER BY seq_in_index) AS columnas
FROM information_schema.statistics
WHERE table_schema = DATABASE()
  AND index_name IN ('idx_icf_carpeta_estado', 'idx_cf_mun_estado_usuario', 'idx_cf_area_estado',
                     'idx_cf_est_estado', 'idx_icf_carpeta_nom_edad', 'idx_nom_id_genero',
                     'idx_dscf_det_cat_item', 'idx_dscf_carpeta_det_cat_item',
                     'idx_re_notif_sosp_gest_cifra', 'idx_ifr_factor_integrante',
                     'idx_dscf_det_cat_item_valor')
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
-- ALTER TABLE determinante_salud_cf DROP INDEX idx_dscf_det_cat_item;
-- ALTER TABLE determinante_salud_cf DROP INDEX idx_dscf_carpeta_det_cat_item;
-- ALTER TABLE registro_enfermedad   DROP INDEX idx_re_notif_sosp_gest_cifra;
-- ALTER TABLE integrante_factor_riesgo DROP INDEX idx_ifr_factor_integrante;
-- ALTER TABLE determinante_salud_cf DROP INDEX idx_dscf_det_cat_item_valor;
