<?php include('../cabf.php');?>
<?php include("../inc.config.php");
// Mapa de los integrantes de un municipio con una morbilidad (implementación en ubicacion_integrantes_comun.php)
$cfg = array('nivel'=>'mun','tabla'=>'integrante_morbilidad','campo'=>'idmorbilidad_cf','tabla_item'=>'morbilidad_cf','campo_nombre'=>'morbilidad_cf',
    'etiqueta'=>'Morbilidad','titulo'=>'MORBILIDAD MUNICIPIO',
    'listado'=>'morbilidad_establecimientos.php','listado_texto'=>'ESTABLECIMIENTOS DEL MUNICIPIO',
    'listado_ventana'=>'width=900,height=800,scrollbars=YES,top=60,left=700',
    'marcador'=>'marcador_rojo_b.png','color'=>'#c62828');
include('ubicacion_integrantes_comun.php');
