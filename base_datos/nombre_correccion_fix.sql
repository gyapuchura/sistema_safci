-- Corrige la tabla nombre_correccion (historial de corrección de datos personales, comun/inc_persona.php).
--  * La columna se había creado como `valor anterior` (con espacio): el código usa valor_anterior.
--  * valor_anterior / valor_nuevo: 120 caracteres (el código guarda hasta 120; con 45 se cortaban
--    nombres completos o daban error en modo estricto).
-- Ejecutar una sola vez en cada base (local y producción).

ALTER TABLE nombre_correccion
  CHANGE `valor anterior` `valor_anterior` VARCHAR(120) DEFAULT NULL,
  MODIFY `valor_nuevo` VARCHAR(120) DEFAULT NULL;
