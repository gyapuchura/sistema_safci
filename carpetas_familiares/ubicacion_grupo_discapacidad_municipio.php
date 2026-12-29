<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de los integrantes con discapacidad (Grupo IV) de un municipio (?idmunicipio=).
 * Se abre desde mapa_grupo_discapacidad.php y, con ?idtipo_discapacidad_cf= e ?idnivel_discapacidad_cf=, desde mapa_discapacidad.php.
 * La implementación está en ubicacion_personas_comun.php
 */
$cfg = array(
    'tabla'       => 'integrante_discapacidad',
    'items'       => array(array('idtipo_discapacidad_cf', 'tipo_discapacidad_cf', 'tipo_discapacidad_cf'),
                           array('idnivel_discapacidad_cf', 'nivel_discapacidad_cf', 'nivel_discapacidad_cf')),
    'etiqueta'    => 'Discapacidad',
    'titulo'      => 'INTEGRANTES CON DISCAPACIDAD',
    'texto'       => 'integrante(s) con discapacidad',
    'color'       => '#7075e6',
    'color_grupo' => '#5054b8',
);
include('ubicacion_personas_comun.php');
