<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de los integrantes con morbilidad (Grupo III) de un municipio (?idmunicipio=).
 * Se abre desde mapa_grupo_morbilidad.php y, con ?idmorbilidad_cf=, desde mapa_morbilidad.php.
 * La implementación está en ubicacion_personas_comun.php
 */
$cfg = array(
    'tabla'       => 'integrante_morbilidad',
    'items'       => array(array('idmorbilidad_cf', 'morbilidad_cf', 'morbilidad_cf')),
    'etiqueta'    => 'Morbilidad',
    'titulo'      => 'INTEGRANTES CON MORBILIDAD',
    'texto'       => 'integrante(s) con morbilidad',
    'color'       => '#e0406e',
    'color_grupo' => '#c22a57',
);
include('ubicacion_personas_comun.php');
