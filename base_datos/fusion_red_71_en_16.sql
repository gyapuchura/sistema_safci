-- =====================================================================================
-- FUSIÓN DE LA RED DE SALUD DUPLICADA "RED DE SALUD III PADILLA" (id 71) EN LA RED id 16
-- SISTEMA MEDI-SAFCI - Fecha: 2026-12-22
--
-- PROBLEMA
--   En red_salud existen dos registros con el mismo nombre "RED DE SALUD III PADILLA"
--   (departamento 3, CHUQUISACA):
--     id 16 -> gestion 2026, cod_area 1005, vigente 'S'  (registro valido)
--     id 71 -> sin gestion, sin cod_area, sin vigente     (registro duplicado)
--   La misma red quedo partida en dos:
--     id 71: municipios EL VILLAR, PADILLA, TOMINA y ALCALA (28 establecimientos, 3.051 carpetas)
--     id 16: municipio VILLA SERRANO                        ( 8 establecimientos,   692 carpetas)
--   Los reportes por red excluyen la red 71, por lo que esos datos no se veian.
--
-- QUE HACE ESTE SCRIPT
--   1. Guarda en la tabla bk_fusion_red71 el id de cada fila que cambia (para poder revertir).
--   2. En una sola transaccion pasa idred_salud 71 -> 16 en las 11 tablas que lo usan.
--   3. Deja el registro 71 de red_salud SIN BORRAR, renombrado y con vigente = 'N'.
--
--   * NO borra datos. No cambia establecimientos, municipios ni carpetas: solo su red.
--   * Verificado antes de preparar el script (base local, 2026-12-22):
--       - Ningun establecimiento esta repetido entre las dos redes.
--       - Cada carpeta ya tiene la misma red que su establecimiento (no hay mezclas).
--       - Todas las tablas son InnoDB: si algo falla, la transaccion se revierte completa.
--   * Es seguro ejecutarlo mas de una vez: la segunda vez no encuentra filas con red 71.
--   * Compatible con MariaDB 10.x / MySQL 5.6+ (consola o pestaña SQL de phpMyAdmin).
--
-- RECOMENDACIONES PARA PRODUCCIÓN:
--   1. Sacar un respaldo de la base antes de ejecutar.
--   2. Ejecutar en horario de bajo uso (son ~7.300 filas en total: tarda segundos).
--   3. Seleccionar primero la base correcta (ej.: USE safci_db;).
--   4. Ejecutar el PASO 0 y confirmar que los resultados coinciden con lo descrito arriba.
--   5. Los usuarios de la red 71 (dato_laboral) deben cerrar sesion y volver a ingresar
--      para que el sistema tome su nueva red.
-- =====================================================================================

-- USE safci_db;

-- -------------------------------------------------------------------------------------
-- PASO 0: VERIFICACIÓN PREVIA (solo lectura). Revisar antes de continuar.
-- -------------------------------------------------------------------------------------
-- Deben salir 2 filas, ambas "RED DE SALUD III PADILLA" del departamento 3:
SELECT idred_salud, red_salud, iddepartamento, gestion, cod_area, vigente
FROM red_salud WHERE idred_salud IN (16, 71);

-- Filas que se van a cambiar por tabla (valores de la base local al 2026-12-22):
--   area_influencia 98, cargo_red_salud 25, carpeta_familiar 3051, dato_laboral 55,
--   establecimiento_salud 28, notificacion_ep 1018, ubicacion_cf 3051, el resto 0.
SELECT 'area_influencia'       AS tabla, COUNT(*) AS filas_red_71 FROM area_influencia       WHERE idred_salud = 71
UNION ALL SELECT 'atencion_psafci',       COUNT(*) FROM atencion_psafci       WHERE idred_salud = 71
UNION ALL SELECT 'cargo_red_salud',       COUNT(*) FROM cargo_red_salud       WHERE idred_salud = 71
UNION ALL SELECT 'carpeta_familiar',      COUNT(*) FROM carpeta_familiar      WHERE idred_salud = 71
UNION ALL SELECT 'dato_laboral',          COUNT(*) FROM dato_laboral          WHERE idred_salud = 71
UNION ALL SELECT 'encuesta_psafci',       COUNT(*) FROM encuesta_psafci       WHERE idred_salud = 71
UNION ALL SELECT 'establecimiento_salud', COUNT(*) FROM establecimiento_salud WHERE idred_salud = 71
UNION ALL SELECT 'historia_perinatal',    COUNT(*) FROM historia_perinatal    WHERE idred_salud = 71
UNION ALL SELECT 'notificacion_ep',       COUNT(*) FROM notificacion_ep       WHERE idred_salud = 71
UNION ALL SELECT 'referencia_hc',         COUNT(*) FROM referencia_hc         WHERE idred_salud = 71
UNION ALL SELECT 'ubicacion_cf',          COUNT(*) FROM ubicacion_cf          WHERE idred_salud = 71;

-- Si hay tablas con idred_salud que no estan en la lista anterior, aparecen aqui (debe salir vacio):
SELECT TABLE_NAME FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'idred_salud'
  AND TABLE_NAME NOT IN ('red_salud','area_influencia','atencion_psafci','cargo_red_salud',
      'carpeta_familiar','dato_laboral','encuesta_psafci','establecimiento_salud',
      'historia_perinatal','notificacion_ep','referencia_hc','ubicacion_cf');

-- -------------------------------------------------------------------------------------
-- PASO 1: RESPALDO DE LOS IDs QUE CAMBIAN (permite revertir, ver PASO 4)
-- -------------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bk_fusion_red71 (
    tabla VARCHAR(40) NOT NULL,
    id    INT         NOT NULL,
    PRIMARY KEY (tabla, id)
) ENGINE = InnoDB;

INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'area_influencia',       idarea_influencia       FROM area_influencia       WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'atencion_psafci',       idatencion_psafci       FROM atencion_psafci       WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'cargo_red_salud',       idcargo_red_salud       FROM cargo_red_salud       WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'carpeta_familiar',      idcarpeta_familiar      FROM carpeta_familiar      WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'dato_laboral',          iddato_laboral          FROM dato_laboral          WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'encuesta_psafci',       idencuesta_psafci       FROM encuesta_psafci       WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'establecimiento_salud', idestablecimiento_salud FROM establecimiento_salud WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'historia_perinatal',    idhistoria_perinatal    FROM historia_perinatal    WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'notificacion_ep',       idnotificacion_ep       FROM notificacion_ep       WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'referencia_hc',         idreferencia_hc         FROM referencia_hc         WHERE idred_salud = 71;
INSERT IGNORE INTO bk_fusion_red71 (tabla, id) SELECT 'ubicacion_cf',          idubicacion_cf          FROM ubicacion_cf          WHERE idred_salud = 71;

-- Debe coincidir con la suma del PASO 0 (base local: 7.326):
SELECT tabla, COUNT(*) AS filas_respaldadas FROM bk_fusion_red71 GROUP BY tabla;

-- -------------------------------------------------------------------------------------
-- PASO 2: FUSIÓN (una sola transacción)
-- -------------------------------------------------------------------------------------
-- Si otra consulta tiene bloqueadas las filas, espera como maximo 10 s y falla sin bloquear a nadie.
SET SESSION innodb_lock_wait_timeout = 10;

START TRANSACTION;

UPDATE area_influencia       SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE atencion_psafci       SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE cargo_red_salud       SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE carpeta_familiar      SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE dato_laboral          SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE encuesta_psafci       SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE establecimiento_salud SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE historia_perinatal    SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE notificacion_ep       SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE referencia_hc         SET idred_salud = 16 WHERE idred_salud = 71;
UPDATE ubicacion_cf          SET idred_salud = 16 WHERE idred_salud = 71;

-- El registro 71 no se borra (por las claves foraneas y para poder revertir):
-- se marca como no vigente y se renombra para que no se confunda con la red valida.
UPDATE red_salud
   SET red_salud = 'RED DE SALUD III PADILLA (FUSIONADA EN 16)', vigente = 'N'
 WHERE idred_salud = 71;

COMMIT;

-- -------------------------------------------------------------------------------------
-- PASO 3: VERIFICACIÓN POSTERIOR (solo lectura)
-- -------------------------------------------------------------------------------------
-- Debe salir 0 en todas las tablas:
SELECT 'area_influencia'       AS tabla, COUNT(*) AS quedan_red_71 FROM area_influencia       WHERE idred_salud = 71
UNION ALL SELECT 'cargo_red_salud',       COUNT(*) FROM cargo_red_salud       WHERE idred_salud = 71
UNION ALL SELECT 'carpeta_familiar',      COUNT(*) FROM carpeta_familiar      WHERE idred_salud = 71
UNION ALL SELECT 'dato_laboral',          COUNT(*) FROM dato_laboral          WHERE idred_salud = 71
UNION ALL SELECT 'establecimiento_salud', COUNT(*) FROM establecimiento_salud WHERE idred_salud = 71
UNION ALL SELECT 'notificacion_ep',       COUNT(*) FROM notificacion_ep       WHERE idred_salud = 71
UNION ALL SELECT 'ubicacion_cf',          COUNT(*) FROM ubicacion_cf          WHERE idred_salud = 71;

-- La red 16 debe tener ahora 5 municipios (ALCALA, EL VILLAR, PADILLA, TOMINA, VILLA SERRANO);
-- base local: 3.743 carpetas en total.
SELECT m.municipio, COUNT(*) AS carpetas
FROM carpeta_familiar c JOIN municipios m ON m.idmunicipio = c.idmunicipio
WHERE c.idred_salud = 16
GROUP BY c.idmunicipio ORDER BY m.municipio;

-- Ninguna carpeta debe tener una red distinta a la de su establecimiento (debe salir 0):
SELECT COUNT(*) AS carpetas_con_red_distinta
FROM carpeta_familiar c JOIN establecimiento_salud e ON e.idestablecimiento_salud = c.idestablecimiento_salud
WHERE c.idred_salud = 16 AND e.idred_salud <> 16;

-- -------------------------------------------------------------------------------------
-- PASO 4: REVERTIR (SOLO si hiciera falta deshacer la fusión). Quitar los comentarios y ejecutar.
-- -------------------------------------------------------------------------------------
-- START TRANSACTION;
-- UPDATE area_influencia       t JOIN bk_fusion_red71 b ON b.tabla = 'area_influencia'       AND b.id = t.idarea_influencia       SET t.idred_salud = 71;
-- UPDATE atencion_psafci       t JOIN bk_fusion_red71 b ON b.tabla = 'atencion_psafci'       AND b.id = t.idatencion_psafci       SET t.idred_salud = 71;
-- UPDATE cargo_red_salud       t JOIN bk_fusion_red71 b ON b.tabla = 'cargo_red_salud'       AND b.id = t.idcargo_red_salud       SET t.idred_salud = 71;
-- UPDATE carpeta_familiar      t JOIN bk_fusion_red71 b ON b.tabla = 'carpeta_familiar'      AND b.id = t.idcarpeta_familiar      SET t.idred_salud = 71;
-- UPDATE dato_laboral          t JOIN bk_fusion_red71 b ON b.tabla = 'dato_laboral'          AND b.id = t.iddato_laboral          SET t.idred_salud = 71;
-- UPDATE encuesta_psafci       t JOIN bk_fusion_red71 b ON b.tabla = 'encuesta_psafci'       AND b.id = t.idencuesta_psafci       SET t.idred_salud = 71;
-- UPDATE establecimiento_salud t JOIN bk_fusion_red71 b ON b.tabla = 'establecimiento_salud' AND b.id = t.idestablecimiento_salud SET t.idred_salud = 71;
-- UPDATE historia_perinatal    t JOIN bk_fusion_red71 b ON b.tabla = 'historia_perinatal'    AND b.id = t.idhistoria_perinatal    SET t.idred_salud = 71;
-- UPDATE notificacion_ep       t JOIN bk_fusion_red71 b ON b.tabla = 'notificacion_ep'       AND b.id = t.idnotificacion_ep       SET t.idred_salud = 71;
-- UPDATE referencia_hc         t JOIN bk_fusion_red71 b ON b.tabla = 'referencia_hc'         AND b.id = t.idreferencia_hc         SET t.idred_salud = 71;
-- UPDATE ubicacion_cf          t JOIN bk_fusion_red71 b ON b.tabla = 'ubicacion_cf'          AND b.id = t.idubicacion_cf          SET t.idred_salud = 71;
-- UPDATE red_salud SET red_salud = 'RED DE SALUD III PADILLA ', vigente = '' WHERE idred_salud = 71;
-- COMMIT;

-- Cuando ya no se necesite revertir, se puede eliminar el respaldo:
-- DROP TABLE bk_fusion_red71;
