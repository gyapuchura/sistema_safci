<?php include("../cabf.php");?>
<?php include("../inc.config.php");
/**
 * Mapa de las áreas de influencia y establecimientos de salud de un municipio (mismo criterio que ubicacion_familias_municipio.php).
 * Antes: 3 consultas por área (habitantes, familias, médico) dentro de un bucle y valores escritos sin escapar en el JS.
 * Ahora: consultas agrupadas; los datos van al navegador con json_encode.
 */
mysqli_set_charset($link, 'utf8mb4');
$idmunicipio = (int)($_GET['idmunicipio'] ?? 0);

$sql_m = " SELECT m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) FROM municipios m ";
$sql_m.= " LEFT JOIN departamento d ON d.iddepartamento=m.iddepartamento WHERE m.idmunicipio=$idmunicipio ";
$row_m = mysqli_fetch_row(mysqli_query($link, $sql_m));
$municipio     = $row_m ? (string)$row_m[0] : '';
$departamento  = $row_m ? (string)$row_m[1] : '';
$cod_municipio = $row_m ? (int)$row_m[2] : 0;

// Totales del municipio (carpetas consolidadas)
$sql8 = " SELECT COUNT(integrante_cf.idintegrante_cf) FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar ";
$sql8.= " AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idmunicipio=$idmunicipio ";
$habitantes_m = (int)mysqli_fetch_row(mysqli_query($link, $sql8))[0];
$sql9 = " SELECT COUNT(idcarpeta_familiar) FROM carpeta_familiar WHERE estado='CONSOLIDADO' AND idmunicipio=$idmunicipio ";
$familias_m = (int)mysqli_fetch_row(mysqli_query($link, $sql9))[0];

// Áreas de influencia con carpetas en el municipio
$sql5 = " SELECT a.idarea_influencia, t.tipo_area_influencia, a.area_influencia, a.latitud, a.longitud ";
$sql5.= " FROM area_influencia a JOIN tipo_area_influencia t ON t.idtipo_area_influencia=a.idtipo_area_influencia ";
$sql5.= " WHERE a.idarea_influencia IN (SELECT DISTINCT idarea_influencia FROM carpeta_familiar WHERE idmunicipio=$idmunicipio) ";
$result5 = mysqli_query($link, $sql5);
$areas = array();         // idarea => datos
$sin_coord_areas = 0;
while ($r = mysqli_fetch_row($result5)) {
    $lat = trim((string)$r[3]); $lng = trim((string)$r[4]);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) { $sin_coord_areas++; continue; }
    $areas[(int)$r[0]] = array('id' => (int)$r[0], 'tipo' => $r[1], 'area' => $r[2],
        'lat' => round((float)$lat, 6), 'lng' => round((float)$lng, 6), 'hab' => 0, 'fam' => 0, 'med' => array());
}

if ($areas) {
    $ids = implode(',', array_keys($areas));
    // Habitantes y familias carpetizadas (consolidadas) de cada área
    $sql6 = " SELECT c.idarea_influencia, COUNT(i.idintegrante_cf) FROM carpeta_familiar c JOIN integrante_cf i ON i.idcarpeta_familiar=c.idcarpeta_familiar ";
    $sql6.= " WHERE c.estado='CONSOLIDADO' AND c.idarea_influencia IN ($ids) GROUP BY c.idarea_influencia ";
    $res = mysqli_query($link, $sql6);
    while ($r = mysqli_fetch_row($res)) { $areas[(int)$r[0]]['hab'] = (int)$r[1]; }

    $sql7 = " SELECT idarea_influencia, COUNT(idcarpeta_familiar) FROM carpeta_familiar WHERE estado='CONSOLIDADO' AND idarea_influencia IN ($ids) GROUP BY idarea_influencia ";
    $res = mysqli_query($link, $sql7);
    while ($r = mysqli_fetch_row($res)) { $areas[(int)$r[0]]['fam'] = (int)$r[1]; }

    // Médico(s) que registraron las carpetas del área en el municipio, de más a menos carpetas
    $sql10 = " SELECT c.idarea_influencia, c.idusuario, COUNT(*) n FROM carpeta_familiar c ";
    $sql10.= " WHERE c.idmunicipio=$idmunicipio AND c.idarea_influencia IN ($ids) GROUP BY c.idarea_influencia, c.idusuario ORDER BY c.idarea_influencia, n DESC ";
    $res = mysqli_query($link, $sql10);
    $usuarios = array(); $por_area = array();
    while ($r = mysqli_fetch_row($res)) { $por_area[(int)$r[0]][] = (int)$r[1]; $usuarios[(int)$r[1]] = ''; }
    if ($usuarios) {
        $sqlu = " SELECT u.idusuario, n.nombre, n.paterno, n.materno FROM usuarios u JOIN nombre n ON n.idnombre=u.idnombre ";
        $sqlu.= " WHERE u.idusuario IN (".implode(',', array_keys($usuarios)).") ";
        $res = mysqli_query($link, $sqlu);
        while ($r = mysqli_fetch_row($res)) { $usuarios[(int)$r[0]] = trim(preg_replace('/\s+/', ' ', $r[1].' '.$r[2].' '.$r[3])); }
    }
    foreach ($por_area as $ida => $lista) {
        foreach ($lista as $idu) { if ($usuarios[$idu] !== '') $areas[$ida]['med'][] = $usuarios[$idu]; }
    }
}

// Establecimientos de salud con carpetas en el municipio
$sql4 = " SELECT e.idestablecimiento_salud, e.establecimiento_salud, n.nivel_establecimiento, t.tipo_establecimiento, e.latitud, e.longitud, e.idtipo_establecimiento ";
$sql4.= " FROM establecimiento_salud e ";
$sql4.= " JOIN nivel_establecimiento n ON n.idnivel_establecimiento=e.idnivel_establecimiento ";
$sql4.= " JOIN tipo_establecimiento t ON t.idtipo_establecimiento=e.idtipo_establecimiento ";
$sql4.= " WHERE e.idestablecimiento_salud IN (SELECT DISTINCT idestablecimiento_salud FROM carpeta_familiar WHERE idmunicipio=$idmunicipio) ";
$sql4.= " AND e.latitud!='' AND e.longitud!='' ";
$result4 = mysqli_query($link, $sql4);
$establecimientos = array();
while ($r = mysqli_fetch_row($result4)) {
    $lat = trim($r[4]); $lng = trim($r[5]);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) { continue; }
    // [lat, lng, idtipo, nombre, nivel, tipo]
    $establecimientos[] = array(round((float)$lat, 6), round((float)$lng, 6), (int)$r[6], trim($r[1]), $r[2], $r[3]);
}
// Conteo por tipo para la leyenda (misma agrupación que js/iconos_establecimiento.js; el resto va a 'otro')
$conteo_tipo = array(10 => 0, 18 => 0, 3 => 0, 4 => 0, 5 => 0, 12 => 0, 11 => 0, 'otro' => 0);
foreach ($establecimientos as $e) {
    if (isset($conteo_tipo[$e[2]])) { $conteo_tipo[$e[2]]++; } else { $conteo_tipo['otro']++; }
}
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AREAS DE INFLUENCIA DEL MUNICIPIO</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
  <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
  <style>
    body { font-family: Arial, sans-serif; margin: 10px; }
    h2 { margin: 0 0 4px; font-size: 20px; }
    h4 { margin: 0 0 8px; font-weight: normal; }
    #safci { width: 100%; height: 650px; box-shadow: 5px 5px 5px #888; }
    .filtros { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; margin-bottom: 8px; font-size: 14px; }
    .filtros label { cursor: pointer; display: flex; align-items: center; gap: 4px; }
    .filtros img { width: 24px; height: 24px; }
    .nota { font-size: 12px; color: #666; }
    .leyenda { margin: 12px auto; border-collapse: collapse; font-size: 12px; }
    .leyenda td { padding: 3px 6px; }
    .leyenda img { width: 26px; height: 30px; vertical-align: middle; }
    .leyenda td.ico { white-space: nowrap; }
    .leyenda .cnt { display: inline-block; min-width: 22px; padding: 2px 6px; margin-left: 3px; vertical-align: middle;
      border-radius: 10px; color: #fff; font-weight: bold; font-size: 12px; text-align: center; }
    .leyenda .cnt.cero { opacity: 0.45; }
    .nombre-mun div {
      transform: translate(-50%, -50%); display: inline-block; white-space: nowrap;
      font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #00bfff;
      text-shadow: -2px -2px 0 #003040, 2px -2px 0 #003040, -2px 2px 0 #003040, 2px 2px 0 #003040, 0 0 6px #000;
    }
  </style>
</head>
<body>

<h2>MUNICIPIO : <?php echo htmlspecialchars(mb_strtoupper($municipio));?>
  <small style="font-weight:normal;font-size:13px;">(<?php echo htmlspecialchars($departamento);?>)</small></h2>
<h4>Habitantes Carpetizados : <?php echo number_format($habitantes_m, 0, '.', '.');?> - Familias Carpetizadas : <?php echo number_format($familias_m, 0, '.', '.');?></h4>

<div class="filtros">
  <label><input type="checkbox" id="f_areas" checked> <img src="../sala_situacional/marcadores/comunidad.png" alt=""> Áreas de influencia (<?php echo count($areas);?>)</label>
  <label><input type="checkbox" id="f_eess" checked> <img src="../sala_situacional/marcadores/cruz_roja_blanco.png" alt=""> Establecimientos de salud (<?php echo count($establecimientos);?>)</label>
</div>

<div id="safci"></div>
<?php if ($sin_coord_areas > 0) { ?>
<div class="nota"><?php echo $sin_coord_areas;?> área(s) de influencia sin coordenadas válidas no se muestran en el mapa.</div>
<?php } ?>

<?php
// Color del círculo de conteo = color principal de cada ícono
function celda_leyenda($icono, $n, $texto, $colspan = 1) {
    static $colores = array(
        'marcador_rojo_bl.png'    => array('#e53935', '#fff'),
        'marcador_amarillo.png'   => array('#fdd835', '#333'),
        'marcador_violeta.png'    => array('#8e24aa', '#fff'),
        'marcador_verde.png'      => array('#3b7d23', '#fff'),
        'marcador_azul.png'       => array('#1e3fd0', '#fff'),
        'hospital_rojo.png'       => array('#e0584a', '#fff'),
        'eess_blanco_celeste.png' => array('#29a3d9', '#fff'),
        'cruz_roja_blanco.png'    => array('#e53935', '#fff'),
        'comunidad.png'           => array('#4caf82', '#fff'),
    );
    $c = isset($colores[$icono]) ? $colores[$icono] : array('#555', '#fff');
    $cls = $n > 0 ? 'cnt' : 'cnt cero';
    echo '<td class="ico"><img src="../sala_situacional/marcadores/'.$icono.'" alt=""><span class="'.$cls.'" style="background:'.$c[0].';color:'.$c[1].'">'.$n.'</span></td>';
    echo '<td'.($colspan > 1 ? ' colspan="'.$colspan.'"' : '').'>'.$texto.'</td>';
}
?>
<table class="leyenda">
  <tr>
    <?php celda_leyenda('marcador_rojo_bl.png', $conteo_tipo[10], 'CONSULTORIO VECINAL');?>
    <?php celda_leyenda('marcador_amarillo.png', $conteo_tipo[18], 'PUESTO DE SALUD');?>
    <?php celda_leyenda('marcador_violeta.png', $conteo_tipo[3], 'CENTRO DE SALUD AMBULATORIO');?>
    <?php celda_leyenda('marcador_verde.png', $conteo_tipo[4], 'CENTRO DE SALUD CON INTERNACIÓN');?>
  </tr>
  <tr>
    <?php celda_leyenda('marcador_azul.png', $conteo_tipo[5], 'CENTRO DE SALUD INTEGRAL');?>
    <?php celda_leyenda('hospital_rojo.png', $conteo_tipo[12], 'HOSPITAL DE SEGUNDO NIVEL');?>
    <?php celda_leyenda('eess_blanco_celeste.png', $conteo_tipo[11], 'HOSPITAL GENERAL');?>
    <?php celda_leyenda('cruz_roja_blanco.png', $conteo_tipo['otro'], 'OTRO TIPO DE ESTABLECIMIENTO DE SALUD');?>
  </tr>
  <tr>
    <?php celda_leyenda('comunidad.png', count($areas), 'ÁREA DE INFLUENCIA (COMUNIDAD, BARRIO, ZONA, UNIDAD VECINAL)', 7);?>
  </tr>
</table>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script type="text/javascript" src="../js/iconos_establecimiento.js"></script>
<script>
var areas = <?php echo json_encode(array_values($areas), $json_flags);?>;
var establecimientos = <?php echo json_encode($establecimientos, $json_flags);?>;
var codMunicipio = <?php echo $cod_municipio;?>;

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}
function fmt(n) { return Number(n).toLocaleString('es-BO'); }

var capas = SatelitalSAFCI.capas();             // js/mapa_satelital.js
var lyr_mapa = capas.mapa, lyr_satelite = capas.satelite;
var map = L.map('safci', { layers: [lyr_satelite], center: [-16.5, -64.7], zoom: 6, maxZoom: 21 });
L.control.scale({ imperial: false }).addTo(map);

// Límite del municipio en línea celeste, con su nombre
var limite = L.geoJson(municipios_simple, {
  filter: function (f) { return parseInt(f.properties.c_ut, 10) === codMunicipio; },
  style: { color: '#00bfff', weight: 3, opacity: 1, fill: false },
  interactive: false
}).addTo(map);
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

// Áreas de influencia (agrupadas)
var ICONO_AREA = L.icon({ iconUrl: '../sala_situacional/marcadores/comunidad.png', iconSize: [35, 35], iconAnchor: [15, 40],
  shadowUrl: '../sala_situacional/marcadores/icono_sombra.png', shadowSize: [35, 50], shadowAnchor: [0, 55], popupAnchor: [0, -40] });
var grupoAreas = L.markerClusterGroup({
  chunkedLoading: true, maxClusterRadius: 50,
  zoomToBoundsOnClick: false, spiderfyOnMaxZoom: false,   // el clic se maneja abajo
  spiderfyDistanceMultiplier: 1.6                         // separa los íconos al desplegarlos
});
// El zoom máximo depende de la imagen satelital del lugar, por eso no sirve el despliegue automático del plugin
// (espera al nivel 21): si están en el mismo punto, o ya no se puede acercar más, se despliegan
grupoAreas.on('clusterclick', function (e) {
  var b = e.layer.getBounds();
  if (b.getNorthEast().equals(b.getSouthWest()) || map.getZoom() >= map.getMaxZoom()) e.layer.spiderfy();
  else e.layer.zoomToBounds({ padding: [20, 20] });
});
grupoAreas.addLayers(areas.map(function (a) {
  return L.marker([a.lat, a.lng], { icon: ICONO_AREA }).bindPopup(function () {
    return '<h3>' + esc(a.tipo) + ' : ' + esc(a.area) + '</h3>' +
      '<p><b>Tipo de Área de Influencia:</b> ' + esc(a.tipo) + '</p>' +
      '<p><b>Coordenadas:</b> ' + a.lat + ', ' + a.lng + '</p>' +
      '<p><b>Código SAFCI:</b> ' + a.id + '</p>' +
      '<p><b>Habitantes Carpetizados:</b> ' + fmt(a.hab) + '</p>' +
      '<p><b>Familias Carpetizadas:</b> ' + fmt(a.fam) + '</p>' +
      '<p><b>Médico' + (a.med.length > 1 ? 's' : '') + ':</b> ' + esc(a.med.join(', ')) + '</p>' +
      (a.fam > 0 ? '<p><a href="ubicacion_familias_area_influencia.php?idarea_influencia=' + a.id + '" target="_blank" ' +
        'onclick="window.open(this.href, this.target, \'width=1200,height=800,scrollbars=YES,top=50,left=100\'); return false;">' +
        '<b>VER FAMILIAS DEL ÁREA</b></a></p>' : '');
  });
}));
map.addLayer(grupoAreas);       // con maxZoom 21: el cluster arma sus niveles hasta 21
SatelitalSAFCI.activar(map, capas);   // SATÉLITE/MAPA + zoom máximo según imagen disponible

// Establecimientos de salud (sin agrupar, por encima de las áreas)
var capaEess = L.layerGroup(establecimientos.map(function (e) {
  return L.marker([e[0], e[1]], { icon: iconoEstablecimiento(e[2]), zIndexOffset: 1000 })
    .bindPopup('<p>Establecimiento : ' + esc(e[3]) + '</p><p>' + esc(e[4]) + '</p><p>Tipo : ' + esc(e[5]) + '</p>');
})).addTo(map);

document.getElementById('f_areas').addEventListener('change', function () { this.checked ? map.addLayer(grupoAreas) : map.removeLayer(grupoAreas); });
document.getElementById('f_eess').addEventListener('change', function () { this.checked ? map.addLayer(capaEess) : map.removeLayer(capaEess); });

// Encuadre: límite del municipio; si no existe en el GeoJSON, las áreas y establecimientos
if (limite.getLayers().length) {
  map.fitBounds(limite.getBounds());
} else {
  var pts = areas.map(function (a) { return [a.lat, a.lng]; }).concat(establecimientos.map(function (e) { return [e[0], e[1]]; }));
  if (pts.length) map.fitBounds(L.latLngBounds(pts), { padding: [20, 20] });
}
</script>

</body>
</html>
