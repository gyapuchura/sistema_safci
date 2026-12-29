<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de los integrantes con factores de riesgo (Grupo II) de un municipio (?idmunicipio=).
 * Se abre desde mapa_grupo_riesgo.php y, con ?idfactor_riesgo_cf=, desde mapa_factores_riesgo.php.
 * La implementación está en ubicacion_personas_comun.php
 */
$cfg = array(
    'tabla'       => 'integrante_factor_riesgo',
    'items'       => array(array('idfactor_riesgo_cf', 'factor_riesgo_cf', 'factor_riesgo_cf')),
    'etiqueta'    => 'Factores de riesgo',
    'todos'       => true,                              // el popup detalla todos los factores de la persona
    'otro'        => array(15, 'otro_factor_riesgo'),   // OTROS FACTORES DE RIESGO (DESCRIBIR)
    'titulo'      => 'INTEGRANTES CON FACTORES DE RIESGO',
    'texto'       => 'integrante(s) con factores de riesgo',
    'color'       => '#f0b400',
    'color_grupo' => '#a87400',
);
include('ubicacion_personas_comun.php');
