<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de los integrantes de un establecimiento con un factor de riesgo.
 * Parámetros: ?idestablecimiento_salud=&idfactor_riesgo_cf=   (implementación en ubicacion_integrantes_comun.php)
 */
$cfg = array('nivel'=>'est',
    'tabla'        => 'integrante_factor_riesgo',
    'campo'        => 'idfactor_riesgo_cf',
    'tabla_item'   => 'factor_riesgo_cf',
    'campo_nombre' => 'factor_riesgo_cf',
    'etiqueta'     => 'Factor de Riesgo',
    'titulo'       => 'FACTORES DE RIESGO - ESTABLECIMIENTO',
    'listado'      => 'detalle_salud_integrantes_est.php',
    'marcador'     => 'marcador_naranja.png',
    'color'        => '#ef6c00'
);
include('ubicacion_integrantes_comun.php');
