<?php include('../cabf.php');?>
<?php include("../inc.config.php");
// Mapa de los integrantes de un municipio con un factor de riesgo (implementación en ubicacion_integrantes_comun.php)
$cfg = array('nivel'=>'mun','tabla'=>'integrante_factor_riesgo','campo'=>'idfactor_riesgo_cf','tabla_item'=>'factor_riesgo_cf','campo_nombre'=>'factor_riesgo_cf',
    'etiqueta'=>'Factor de Riesgo','titulo'=>'FACTORES DE RIESGO - MUNICIPIO',
    'listado'=>'factores_riesgo_establecimientos.php','listado_texto'=>'ESTABLECIMIENTOS DEL MUNICIPIO',
    'listado_ventana'=>'width=900,height=800,scrollbars=YES,top=60,left=700',
    'marcador'=>'marcador_naranja.png','color'=>'#ef6c00');
include('ubicacion_integrantes_comun.php');
