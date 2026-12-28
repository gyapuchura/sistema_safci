<?php include('../cabf.php');?>
<?php include("../inc.config.php");
// Mapa de los integrantes de un municipio con un tipo y nivel de discapacidad (implementación en ubicacion_integrantes_comun.php)
$cfg = array('nivel'=>'mun','tabla'=>'integrante_discapacidad',
    'items'=>array(array('idtipo_discapacidad_cf', 'tipo_discapacidad_cf', 'tipo_discapacidad_cf'),
                   array('idnivel_discapacidad_cf', 'nivel_discapacidad_cf', 'nivel_discapacidad_cf')),
    'etiqueta'=>'Discapacidad','titulo'=>'DISCAPACIDAD MUNICIPIO',
    'marcador'=>'marcador_celeste_b.png','color'=>'#0288d1');
include('ubicacion_integrantes_comun.php');
