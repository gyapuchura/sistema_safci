<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de las familias de un municipio.
 * Una sola consulta: cada carpeta consolidada con su ubicación actual y su ÚLTIMA evaluación familiar
 * (antes: dos consultas + 1 consulta por familia, familias repetidas y color según una evaluación cualquiera).
 * Los datos van al navegador como un arreglo compacto y se agrupan con MarkerCluster.
 */
mysqli_set_charset($link, 'utf8mb4');
$idmunicipio = (int)($_GET['idmunicipio'] ?? 0);

$sql_m = " SELECT m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) FROM municipios m ";
$sql_m.= " JOIN departamento d ON d.iddepartamento=m.iddepartamento WHERE m.idmunicipio=$idmunicipio ";
$row_m = mysqli_fetch_row(mysqli_query($link, $sql_m));
$municipio     = $row_m ? $row_m[0] : '';
$departamento  = $row_m ? $row_m[1] : '';
$cod_municipio = $row_m ? (int)$row_m[2] : 0;

// Última evaluación = mayor idevaluacion_familiar_cf de la carpeta (consulta índice-solamente por idcarpeta_familiar)
$sql = " SELECT c.idcarpeta_familiar, c.familia, t.tipo_area_influencia, a.area_influencia, u.avenida_calle, u.no_puerta, u.latitud, u.longitud, ";
$sql.= " (SELECT e.evaluacion_familiar FROM evaluacion_familiar_cf e WHERE e.idcarpeta_familiar=c.idcarpeta_familiar ";
$sql.= "  ORDER BY e.idevaluacion_familiar_cf DESC LIMIT 1) AS evaluacion ";
$sql.= " FROM carpeta_familiar c ";
$sql.= " JOIN ubicacion_cf u ON u.idcarpeta_familiar=c.idcarpeta_familiar AND u.ubicacion_actual='SI' ";
$sql.= " JOIN area_influencia a ON a.idarea_influencia=c.idarea_influencia ";
$sql.= " JOIN tipo_area_influencia t ON t.idtipo_area_influencia=a.idtipo_area_influencia ";
$sql.= " WHERE c.idmunicipio=$idmunicipio AND c.estado='CONSOLIDADO' AND u.latitud!='' AND u.longitud!='' ";
$sql.= " GROUP BY c.idcarpeta_familiar ORDER BY c.idcarpeta_familiar DESC ";
$result = mysqli_query($link, $sql);

$riesgos = array('FAMILIA CON RIESGO BAJO' => 1, 'FAMILIA CON RIESGO MEDIANO' => 2, 'FAMILIA CON RIESGO ALTO' => 3);
$areas = array(); $area_idx = array();
$familias = array();
$conteo = array(0, 0, 0, 0);   // 0 = sin evaluación, 1 bajo, 2 mediano, 3 alto
$descartadas = 0;
while ($r = mysqli_fetch_row($result)) {
    $lat = trim($r[6]); $lng = trim($r[7]);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) { $descartadas++; continue; }
    $area = $r[2].' '.$r[3];
    if (!isset($area_idx[$area])) { $area_idx[$area] = count($areas); $areas[] = $area; }
    $nivel = $riesgos[$r[8]] ?? 0;
    $conteo[$nivel]++;
    // [lat, lng, nivel, id, familia, índice de área, calle Nro.]
    $familias[] = array(round((float)$lat, 6), round((float)$lng, 6), $nivel, (int)$r[0], $r[1], $area_idx[$area], $r[4].' Nro. '.$r[5]);
}
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FAMILIAS - MUNICIPIO</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
  <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
  <style>
    body { font-family: Arial, sans-serif; margin: 10px; }
    h2 { margin: 0 0 8px; font-size: 20px; }
    #safci { width: 100%; height: 800px; box-shadow: 5px 5px 5px #888; }
    .filtros { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; margin-bottom: 8px; font-size: 14px; }
    .filtros label { cursor: pointer; display: flex; align-items: center; gap: 4px; }
    .filtros img { width: 22px; height: 22px; }
    .gris { display: inline-block; width: 14px; height: 14px; border-radius: 50%; background: #9e9e9e; border: 2px solid #fff; box-shadow: 0 0 0 1px #666; }
    .nota { font-size: 12px; color: #666; }
    .nombre-mun div {
      transform: translate(-50%, -50%); display: inline-block; white-space: nowrap;
      font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #00bfff;
      text-shadow: -2px -2px 0 #003040, 2px -2px 0 #003040, -2px 2px 0 #003040, 2px 2px 0 #003040, 0 0 6px #000;
    }
  </style>
</head>
<body>

<h2>MAPA DE UBICACIÓN DE LAS FAMILIAS - MUNICIPIO : <?php echo htmlspecialchars(mb_strtoupper($municipio));?>
  <small style="font-weight:normal;font-size:13px;">(<?php echo htmlspecialchars($departamento);?>)</small></h2>

<div class="filtros">
  <b><?php echo number_format(count($familias), 0, ',', '.');?> familias</b>
  <label><input type="checkbox" class="f_riesgo" value="1" checked> <img src="../sala_situacional/marcadores/casa_verde.png" alt=""> Riesgo bajo (<?php echo number_format($conteo[1], 0, ',', '.');?>)</label>
  <label><input type="checkbox" class="f_riesgo" value="2" checked> <img src="../sala_situacional/marcadores/casa_amarilla.png" alt=""> Riesgo mediano (<?php echo number_format($conteo[2], 0, ',', '.');?>)</label>
  <label><input type="checkbox" class="f_riesgo" value="3" checked> <img src="../sala_situacional/marcadores/casa_roja.png" alt=""> Riesgo alto (<?php echo number_format($conteo[3], 0, ',', '.');?>)</label>
  <?php if ($conteo[0] > 0) { ?>
  <label><input type="checkbox" class="f_riesgo" value="0" checked> <span class="gris"></span> Sin evaluación (<?php echo number_format($conteo[0], 0, ',', '.');?>)</label>
  <?php } ?>
</div>

<div class="nota" style="margin:-4px 0 6px">Los grupos toman el color del riesgo que predomina entre sus familias; un <b style="color:#d32f2f">anillo rojo</b> indica que el grupo incluye familias con riesgo alto. Pase el cursor sobre un grupo para ver el detalle.</div>
<div id="safci"></div>
<?php if ($descartadas > 0) { ?>
<div class="nota"><?php echo $descartadas;?> familia(s) con coordenadas no válidas no se muestran en el mapa.</div>
<?php } ?>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script type="text/javascript" src="../js/cluster_riesgo.js"></script>
<script>
var familias = <?php echo json_encode($familias, $json_flags);?>;
var areas    = <?php echo json_encode($areas, $json_flags);?>;
var codMunicipio = <?php echo $cod_municipio;?>;
var NOMBRE_RIESGO = ['SIN EVALUACIÓN', 'FAMILIA CON RIESGO BAJO', 'FAMILIA CON RIESGO MEDIANO', 'FAMILIA CON RIESGO ALTO'];

var capas = SatelitalSAFCI.capas();             // js/mapa_satelital.js
var lyr_mapa = capas.mapa, lyr_satelite = capas.satelite;
var map = L.map('safci', { layers: [lyr_satelite], center: [-16.5, -64.7], zoom: 6, maxZoom: 21 });
L.control.scale({ imperial: false }).addTo(map);

// Límite del municipio en línea celeste
var limite = L.geoJson(municipios_simple, {
  filter: function (f) { return parseInt(f.properties.c_ut, 10) === codMunicipio; },
  style: { color: '#00bfff', weight: 3, opacity: 1, fill: false },
  interactive: false
}).addTo(map);

// Nombre del municipio dentro de su límite, por encima de los marcadores y sin bloquear clics
map.createPane('nombre_mun');
map.getPane('nombre_mun').style.zIndex = 650;
map.getPane('nombre_mun').style.pointerEvents = 'none';
if (limite.getLayers().length) {
  L.marker(limite.getBounds().getCenter(), {
    pane: 'nombre_mun', interactive: false, keyboard: false,
    icon: L.divIcon({ className: 'nombre-mun', iconSize: [0, 0],
      html: '<div>' + esc(<?php echo json_encode(mb_strtoupper($municipio), $json_flags);?>) + '</div>' })
  }).addTo(map);
}

function icono(url) {
  return L.icon({ iconUrl: url, iconSize: [35, 35], iconAnchor: [15, 40],
    shadowUrl: '../sala_situacional/marcadores/icono_sombra.png', shadowSize: [35, 50], shadowAnchor: [0, 55], popupAnchor: [0, -40] });
}
var ICONOS = [
  L.divIcon({ className: '', html: '<span class="gris"></span>', iconSize: [18, 18], iconAnchor: [9, 9], popupAnchor: [0, -8] }),
  icono('../sala_situacional/marcadores/casa_verde.png'),
  icono('../sala_situacional/marcadores/casa_amarilla.png'),
  icono('../sala_situacional/marcadores/casa_roja.png')
];

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}

// Un marcador por familia; el popup se arma recién al hacer clic
var marcadores = familias.map(function (f, i) {
  var m = L.marker([f[0], f[1]], { icon: ICONOS[f[2]], riesgo: f[2] });
  m.idx = i;
  m.bindPopup(function () {
    var d = familias[m.idx];
    return '<h3>Familia : ' + esc(d[4]) + '</h3>' +
      '<p><b>Ubicación : </b>' + esc(areas[d[5]]) + '</p>' +
      '<p><b>Coordenadas : </b>' + d[0] + ', ' + d[1] + '</p>' +
      '<p><b>Avenida/Calle/Carretera/camino : </b>' + esc(d[6]) + '</p>' +
      '<p><b>Riesgo : </b>' + NOMBRE_RIESGO[d[2]] + '</p>' +
      '<p><a href="imprime_carpeta_familiar.php?idcarpeta_familiar=' + d[3] + '" target="_blank" ' +
      'onclick="window.open(this.href, this.target, \'width=1280,height=800,top=50,left=200,scrollbars=YES\'); return false;">' +
      '<b>VER CARPETA FAMILIAR</b></a></p>';
  });
  return m;
});

var grupo = clusterRiesgo({   // js/cluster_riesgo.js: color = riesgo que predomina
  maxClusterRadius: 60,
  zoomToBoundsOnClick: false, spiderfyOnMaxZoom: false,   // el clic se maneja abajo
  spiderfyDistanceMultiplier: 1.6                         // separa los íconos al desplegarlos
});
// El zoom máximo depende de la imagen satelital del lugar, por eso no sirve el despliegue automático del plugin
// (espera al nivel 21): si están en el mismo punto, o ya no se puede acercar más, se despliegan
grupo.on('clusterclick', function (e) {
  var b = e.layer.getBounds();
  if (b.getNorthEast().equals(b.getSouthWest()) || map.getZoom() >= map.getMaxZoom()) e.layer.spiderfy();
  else e.layer.zoomToBounds({ padding: [20, 20] });
});
map.addLayer(grupo);            // con maxZoom 21: el cluster arma sus niveles hasta 21
SatelitalSAFCI.activar(map, capas);   // SATÉLITE/MAPA + zoom máximo según imagen disponible

function aplicarFiltro() {
  var activos = {};
  document.querySelectorAll('.f_riesgo').forEach(function (c) { if (c.checked) activos[c.value] = true; });
  // clearLayers rearma los grupos hasta el zoom máximo del momento (17-19): se fija en 21 mientras tanto;
  // si no, al acercar más las casas del mismo punto quedarían apiladas sin agrupar
  var zoomMax = map.options.maxZoom;
  map.options.maxZoom = 21;
  grupo.clearLayers();
  map.options.maxZoom = zoomMax;
  grupo.addLayers(marcadores.filter(function (m) { return activos[familias[m.idx][2]]; }));
}
document.querySelectorAll('.f_riesgo').forEach(function (c) { c.addEventListener('change', aplicarFiltro); });
aplicarFiltro();

// Encuadre: límite del municipio; si no existe en el GeoJSON, las familias
if (limite.getLayers().length) {
  map.fitBounds(limite.getBounds());
} else if (marcadores.length) {
  map.fitBounds(L.latLngBounds(familias.map(function (f) { return [f[0], f[1]]; })), { padding: [20, 20] });
}
</script>

</body>
</html>
