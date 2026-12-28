<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de los integrantes de un establecimiento con una morbilidad.
 * Parámetros: ?idestablecimiento_salud=&idmorbilidad_cf=   (implementación en ubicacion_integrantes_comun.php)
 */
$cfg = array('nivel'=>'est',
    'tabla'        => 'integrante_morbilidad',
    'campo'        => 'idmorbilidad_cf',
    'tabla_item'   => 'morbilidad_cf',
    'campo_nombre' => 'morbilidad_cf',
    'etiqueta'     => 'Morbilidad',
    'titulo'       => 'MORBILIDAD ESTABLECIMIENTO',
    'listado'      => 'detalle_morbilidad_integrantes_est.php',
    'marcador'     => 'marcador_rojo_b.png',
    'color'        => '#c62828'
);
include('ubicacion_integrantes_comun.php');
