<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa de ubicación de las familias de un médico operativo (mismo criterio que ubicacion_familias_establecimiento.php).
 * Una sola consulta: cada carpeta consolidada del operativo con su ubicación actual y su ÚLTIMA evaluación familiar
 * (antes: sin filtro de ubicación actual, sin color por riesgo y un marcador PHP por familia).
 * Establecimientos = los de sus carpetas; si no tiene carpetas, el último registrado en dato_laboral.
 */
mysqli_set_charset($link, 'utf8mb4');
$idusuario = (int)($_GET['idusuario'] ?? 0);

$sql_op = " SELECT n.nombre, n.paterno, n.materno FROM usuarios us JOIN nombre n ON n.idnombre=us.idnombre WHERE us.idusuario=$idusuario ";
$row_op = mysqli_fetch_row(mysqli_query($link, $sql_op));
$operativo = $row_op ? trim(preg_replace('/\s+/', ' ', $row_op[0].' '.$row_op[1].' '.$row_op[2])) : '';

$ids = array();
$res_ids = mysqli_query($link, " SELECT DISTINCT idestablecimiento_salud FROM carpeta_familiar WHERE idusuario=$idusuario AND estado='CONSOLIDADO' AND idestablecimiento_salud>0 ");
while ($r = mysqli_fetch_row($res_ids)) { $ids[] = (int)$r[0]; }
if (!$ids) {
    $r = mysqli_fetch_row(mysqli_query($link, " SELECT idestablecimiento_salud FROM dato_laboral WHERE idusuario=$idusuario AND idestablecimiento_salud>0 ORDER BY iddato_laboral DESC LIMIT 1 "));
    if ($r) { $ids[] = (int)$r[0]; }
}

$establecimientos = array();   // marcadores de establecimiento
$municipios = array();         // cod_municipio => nombre (límite celeste)
$nombres_est = array(); $lugares = array(); $sin_punto = 0;
if ($ids) {
    $sql_est = " SELECT e.establecimiento_salud, e.latitud, e.longitud, e.idtipo_establecimiento, t.tipo_establecimiento, n.nivel_establecimiento, ";
    $sql_est.= " m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) ";
    $sql_est.= " FROM establecimiento_salud e ";
    $sql_est.= " LEFT JOIN tipo_establecimiento t ON t.idtipo_establecimiento=e.idtipo_establecimiento ";
    $sql_est.= " LEFT JOIN nivel_establecimiento n ON n.idnivel_establecimiento=e.idnivel_establecimiento ";
    $sql_est.= " LEFT JOIN municipios m ON m.idmunicipio=e.idmunicipio ";
    $sql_est.= " LEFT JOIN departamento d ON d.iddepartamento=m.iddepartamento ";
    $sql_est.= " WHERE e.idestablecimiento_salud IN (".implode(',', $ids).") ORDER BY e.establecimiento_salud ";
    $res_est = mysqli_query($link, $sql_est);
    while ($row_est = mysqli_fetch_row($res_est)) {
        $punto = null;
        if (is_numeric(trim($row_est[1])) && is_numeric(trim($row_est[2])) && (float)$row_est[1] != 0 && (float)$row_est[2] != 0) {
            $punto = array(round((float)$row_est[1], 6), round((float)$row_est[2], 6));
        } else {
            $sin_punto++;
        }
        $establecimientos[] = array(
            'nombre' => trim($row_est[0]),
            'tipo'   => (int)$row_est[3],
            'tipo_n' => (string)$row_est[4],
            'nivel'  => (string)$row_est[5],
            'punto'  => $punto
        );
        $nombres_est[] = trim($row_est[0]);
        $lugar = trim($row_est[6].' - '.$row_est[7], ' -');
        if ($lugar !== '' && !in_array($lugar, $lugares)) { $lugares[] = $lugar; }
        if ((int)$row_est[8] > 0) { $municipios[(int)$row_est[8]] = mb_strtoupper((string)$row_est[6]); }
    }
}

// Última evaluación = mayor idevaluacion_familiar_cf de la carpeta (consulta índice-solamente por idcarpeta_familiar)
$sql = " SELECT c.idcarpeta_familiar, c.familia, t.tipo_area_influencia, a.area_influencia, u.avenida_calle, u.no_puerta, u.latitud, u.longitud, ";
$sql.= " (SELECT e.evaluacion_familiar FROM evaluacion_familiar_cf e WHERE e.idcarpeta_familiar=c.idcarpeta_familiar ";
$sql.= "  ORDER BY e.idevaluacion_familiar_cf DESC LIMIT 1) AS evaluacion ";
$sql.= " FROM carpeta_familiar c ";
$sql.= " JOIN ubicacion_cf u ON u.idcarpeta_familiar=c.idcarpeta_familiar AND u.ubicacion_actual='SI' ";
$sql.= " JOIN area_influencia a ON a.idarea_influencia=c.idarea_influencia ";
$sql.= " JOIN tipo_area_influencia t ON t.idtipo_area_influencia=a.idtipo_area_influencia ";
$sql.= " WHERE c.idusuario=$idusuario AND c.estado='CONSOLIDADO' AND u.latitud!='' AND u.longitud!='' ";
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
  <title>FAMILIAS - MÉDICO OPERATIVO</title>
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

<h2>MAPA DE UBICACIÓN DE LAS FAMILIAS - MÉDICO OPERATIVO : <?php echo htmlspecialchars(mb_strtoupper($operativo));?>
  <?php if ($nombres_est) { ?>
  <small style="font-weight:normal;font-size:13px;">(<?php echo htmlspecialchars(mb_strtoupper(implode(', ', $nombres_est)).($lugares ? ' - '.implode(', ', $lugares) : ''));?>)</small>
  <?php } ?></h2>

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
<?php if ($sin_punto > 0) { ?>
<div class="nota"><?php echo $sin_punto == 1 && count($establecimientos) == 1 ? 'El establecimiento no tiene' : $sin_punto.' establecimiento(s) sin';?> coordenadas registradas; no se muestra su marcador.</div>
<?php } ?>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script type="text/javascript" src="../js/cluster_riesgo.js"></script>
<script type="text/javascript" src="../js/iconos_establecimiento.js"></script>
<script>
var familias = <?php echo json_encode($familias, $json_flags);?>;
var areas    = <?php echo json_encode($areas, $json_flags);?>;
var ests     = <?php echo json_encode($establecimientos, $json_flags);?>;
var municipiosMed = <?php echo json_encode((object)$municipios, $json_flags);?>;
var NOMBRE_RIESGO = ['SIN EVALUACIÓN', 'FAMILIA CON RIESGO BAJO', 'FAMILIA CON RIESGO MEDIANO', 'FAMILIA CON RIESGO ALTO'];

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}

var capas = SatelitalSAFCI.capas();             // js/mapa_satelital.js
var lyr_mapa = capas.mapa, lyr_satelite = capas.satelite;
var map = L.map('safci', { layers: [lyr_satelite], center: [-16.5, -64.7], zoom: 6, maxZoom: 21 });
L.control.scale({ imperial: false }).addTo(map);

// Límite del municipio (o municipios) de sus establecimientos en línea celeste, con su nombre
var limite = L.geoJson(municipios_simple, {
  filter: function (f) { return municipiosMed.hasOwnProperty(parseInt(f.properties.c_ut, 10)); },
  style: { color: '#00bfff', weight: 3, opacity: 1, fill: false },
  interactive: false
}).addTo(map);
map.createPane('nombre_mun');
map.getPane('nombre_mun').style.zIndex = 650;
map.getPane('nombre_mun').style.pointerEvents = 'none';
var nombrados = {};
limite.eachLayer(function (l) {
  var c = parseInt(l.feature.properties.c_ut, 10);
  if (nombrados[c]) return;
  nombrados[c] = true;
  L.marker(l.getBounds().getCenter(), {
    pane: 'nombre_mun', interactive: false, keyboard: false,
    icon: L.divIcon({ className: 'nombre-mun', iconSize: [0, 0], html: '<div>' + esc(municipiosMed[c]) + '</div>' })
  }).addTo(map);
});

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

// Establecimientos de salud (fuera del cluster, siempre visibles)
var puntosEst = [];
ests.forEach(function (est) {
  if (!est.punto) return;
  puntosEst.push(est.punto);
  L.marker(est.punto, { icon: iconoEstablecimiento(est.tipo), zIndexOffset: 1000 }).addTo(map)
    .bindPopup('<p>Establecimiento : ' + esc(est.nombre) + '</p><p>' + esc(est.nivel) + '</p><p>Tipo : ' + esc(est.tipo_n) + '</p>');
});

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

// Encuadre del 98 % central de las familias (unas pocas coordenadas mal registradas, a decenas de km,
// no deben alejar todo el mapa; siguen dibujadas) + establecimientos
function limitesCentrales(pts) {
  if (pts.length < 20) return L.latLngBounds(pts);
  var la = pts.map(function (p) { return p[0]; }).sort(function (a, b) { return a - b; });
  var lo = pts.map(function (p) { return p[1]; }).sort(function (a, b) { return a - b; });
  var i = Math.floor(pts.length * 0.01), j = pts.length - 1 - i;
  return L.latLngBounds([la[i], lo[i]], [la[j], lo[j]]);
}
if (familias.length) {
  var b = limitesCentrales(familias.map(function (f) { return [f[0], f[1]]; }));
  puntosEst.forEach(function (p) { b.extend(p); });
  map.fitBounds(b, { padding: [30, 30] });
} else if (puntosEst.length === 1) {
  map.setView(puntosEst[0], 16);
} else if (puntosEst.length > 1) {
  map.fitBounds(L.latLngBounds(puntosEst), { padding: [30, 30] });
} else if (limite.getLayers().length) {
  map.fitBounds(limite.getBounds());
}
</script>

</body>
</html>
