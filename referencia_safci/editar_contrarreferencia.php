<?php
/**
 * EDITAR CONTRARREFERENCIA (?id=idreferencia_hc)
 * Usa el MISMO formulario de creación (formulario_contrareferencia_hc.php) en modo edición, lleno con lo guardado.
 * Reglas (quién y cuándo): inc_edicion.php -> ed_regla_contrarreferencia(). Guardado: guarda_edicion_contrarreferencia.php.
 */
define('CREF_MODO_EDICION', true);
include(__DIR__ . "/formulario_contrareferencia_hc.php");
