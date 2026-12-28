<?php include("../cabf.php");?>
<?php include("../inc.config.php"); ?>
<?php
date_default_timezone_set('America/La_Paz');
mysqli_set_charset($link, 'utf8mb4');

$idcarpeta_familiar_ss = (int)($_GET['idcarpeta_familiar'] ?? 0);

$sql_cf = " SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.familia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia,  ";
$sql_cf.= " ubicacion_cf.avenida_calle, ubicacion_cf.no_puerta, ubicacion_cf.latitud, ubicacion_cf.longitud   ";
$sql_cf.= " FROM carpeta_familiar, area_influencia, tipo_area_influencia, ubicacion_cf WHERE ubicacion_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND  ";
$sql_cf.= " carpeta_familiar.idarea_influencia=area_influencia.idarea_influencia AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia ";
$sql_cf.= " AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idcarpeta_familiar='$idcarpeta_familiar_ss' AND ubicacion_cf.ubicacion_actual='SI' ";
$result_cf = mysqli_query($link,$sql_cf);
$row_cf = mysqli_fetch_array($result_cf);

$familia = $row_cf ? $row_cf[1] : '';
$lat = $row_cf ? trim($row_cf[6]) : '';
$lng = $row_cf ? trim($row_cf[7]) : '';
$tiene_coordenadas = is_numeric($lat) && is_numeric($lng) && (float)$lat != 0 && (float)$lng != 0;

$popup_familia = '<p>FAMILIA: '.htmlspecialchars($familia).'</p>'
               . '<p>'.htmlspecialchars($row_cf ? $row_cf[2].' '.$row_cf[3] : '').'</p>'
               . '<p>Direccion :'.htmlspecialchars($row_cf ? $row_cf[4] : '').'</p>';
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UBICACION FAMILIAR</title>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
</head>

<body>

<h2>UBICACIÓN DOMICILIO DE LA FAMILIA: <?php echo htmlspecialchars($familia);?></h2>

<?php if (!$tiene_coordenadas) { ?>

<p style="font-size:16px;color:#a00;">
  <?php echo $row_cf ? 'La familia no tiene coordenadas de ubicación registradas.' : 'No se encontró la carpeta familiar consolidada con ubicación actual.';?>
</p>

<?php } else { ?>

<div id="mi_mapa" style="width: 100%; height: 600px;"></div>

<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script>
    var punto = [<?php echo (float)$lat;?>, <?php echo (float)$lng;?>];

    // Primera carga en SATÉLITE; zoom máximo según la imagen disponible en el lugar (js/mapa_satelital.js)
    var capas = SatelitalSAFCI.capas();
    var map = L.map('mi_mapa', { layers: [capas.satelite], maxZoom: 21 }).setView(punto, 16);
    SatelitalSAFCI.activar(map, capas);
    L.control.scale({ imperial: false }).addTo(map);

    L.marker(punto).addTo(map).bindPopup(<?php echo json_encode($popup_familia, $json_flags);?>);

    // Acercar al máximo detalle satelital disponible en el domicilio
    SatelitalSAFCI.nivelMaximo(punto).then(function (z) {
        if (map.hasLayer(capas.satelite)) { map.setMaxZoom(z); map.setView(punto, z); }
    });
</script>

<?php } ?>

</body>
</html>
