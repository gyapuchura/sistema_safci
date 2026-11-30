<?php
/**
 * EDITAR REFERENCIA (?id=idreferencia_hc)
 * Usa el MISMO formulario de creación (formulario_referencia_ps.php) en modo edición, lleno con lo guardado:
 * un campo nuevo del formulario aparece aquí sin tocar este archivo.
 * Reglas (quién y cuándo): inc_edicion.php -> ed_regla_referencia(). Guardado: guarda_edicion_referencia.php.
 */
define('REF_MODO_EDICION', true);
include(__DIR__ . "/formulario_referencia_ps.php");
