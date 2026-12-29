<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de los integrantes aparentemente sanos (Grupo I) de un municipio (?idmunicipio=).
 * Se abre desde mapa_ap_sanos.php.
 * La implementación está en ubicacion_personas_comun.php
 */
$cfg = array(
    'tabla'       => 'integrante_ap_sano',
    'titulo'      => 'INTEGRANTES APARENTEMENTE SANOS',
    'texto'       => 'integrante(s) aparentemente sano(s)',
    'color'       => '#2e9e3f',
    'color_grupo' => '#2e7d32',
);
include('ubicacion_personas_comun.php');
