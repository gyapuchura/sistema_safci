<?php
/**
 * Implementación común de los mapas de integrantes con un factor de riesgo, una morbilidad o una discapacidad,
 * de un establecimiento (ubicacion_*_est.php) o de un municipio (ubicacion_*_mun.php).
 * Mismo criterio que ubicacion_familias_*.php: satélite con zoom según imagen disponible, límite del municipio,
 * datos con json_encode, una sola consulta, GET como enteros.
 * Un marcador por CASA (antes uno por integrante, apilados en el mismo punto); el popup lista a los integrantes.
 * Mismo criterio que los listados que enlaza la página: carpetas CONSOLIDADAS (los mapas antiguos no filtraban)
 * y ubicación actual de la familia.
 *
 * El script que lo incluye ya incluyó cabf.php e inc.config.php y define $cfg:
 *   nivel            'est' (filtra por ?idestablecimiento_salud) o 'mun' (filtra por ?idmunicipio)
 *   tabla            tabla de enlace integrante <-> ítem (integrante_factor_riesgo, integrante_morbilidad ...)
 *   items            condiciones: array de array(campo, tabla_catalogo, campo_nombre); cada campo se lee de $_GET
 *                    (discapacidad usa dos: tipo y nivel). Atajo para una sola: campo, tabla_item, campo_nombre
 *   etiqueta         'Factor de Riesgo' / 'Morbilidad' / 'Discapacidad'
 *   titulo           título de la pestaña
 *   listado          página del listado (opcional) y listado_ventana: opciones de window.open
 *   marcador         imagen del marcador en sala_situacional/marcadores/
 *   color            color de los grupos (clusters)
 */
if (!isset($cfg, $link)) { header('Location: ../index.php'); exit; }   // solo se usa incluido desde los scripts de arriba
mysqli_set_charset($link, 'utf8mb4');
$por_mun = (($cfg['nivel'] ?? 'est') === 'mun');
$idestablecimiento_salud = (int)($_GET['idestablecimiento_salud'] ?? 0);
$idmunicipio = (int)($_GET['idmunicipio'] ?? 0);
if (!isset($cfg['items'])) $cfg['items'] = array(array($cfg['campo'], $cfg['tabla_item'], $cfg['campo_nombre']));

// Ítem(s) elegidos: nombre para el título y condición sobre la tabla de enlace
$nombres = array(); $cond_item = ''; $param_item = '';
foreach ($cfg['items'] as $it) {
    $v = (int)($_GET[$it[0]] ?? 0);
    $r = mysqli_fetch_row(mysqli_query($link, " SELECT {$it[2]} FROM {$it[1]} WHERE {$it[0]}=$v "));
    if ($r) $nombres[] = trim((string)$r[0]);
    $cond_item  .= " AND x.{$it[0]}=$v ";
    $param_item .= '&'.$it[0].'='.$v;
}
$item = implode(' ', $nombres);

function punto_valido_int($lat, $lng) {
    $lat = trim((string)$lat); $lng = trim((string)$lng);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) return null;
    return array(round((float)$lat, 6), round((float)$lng, 6));
}
function datos_eess($r) {   // [nombre, lat, lng, idtipo, tipo, nivel] -> datos del marcador
    return array('nombre' => trim((string)$r[0]), 'tipo' => (int)$r[3], 'tipo_n' => (string)$r[4],
                 'nivel' => (string)$r[5], 'punto' => punto_valido_int($r[1], $r[2]));
}
$sel_eess = " SELECT e.establecimiento_salud, e.latitud, e.longitud, e.idtipo_establecimiento, t.tipo_establecimiento, n.nivel_establecimiento, e.idestablecimiento_salud ";
$sel_eess.= " FROM establecimiento_salud e ";
$sel_eess.= " LEFT JOIN tipo_establecimiento t ON t.idtipo_establecimiento=e.idtipo_establecimiento ";
$sel_eess.= " LEFT JOIN nivel_establecimiento n ON n.idnivel_establecimiento=e.idnivel_establecimiento ";

$eess = array();            // establecimientos a dibujar
$eess_idx = array();        // idestablecimiento => índice en $eess
if ($por_mun) {
    $row_m = mysqli_fetch_row(mysqli_query($link, " SELECT m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) FROM municipios m
        LEFT JOIN departamento d ON d.iddepartamento=m.iddepartamento WHERE m.idmunicipio=$idmunicipio "));
    $municipio     = $row_m ? (string)$row_m[0] : '';
    $departamento  = $row_m ? (string)$row_m[1] : '';
    $cod_municipio = $row_m ? (int)$row_m[2] : 0;
    $filtro = " c.idmunicipio=$idmunicipio ";
    // Establecimientos que registran carpetas en el municipio (como el mapa original)
    $res_e = mysqli_query($link, $sel_eess." WHERE e.idestablecimiento_salud IN (SELECT DISTINCT idestablecimiento_salud FROM carpeta_familiar WHERE idmunicipio=$idmunicipio) ORDER BY e.establecimiento_salud ");
    while ($r = mysqli_fetch_row($res_e)) { $eess_idx[(int)$r[6]] = count($eess); $eess[] = datos_eess($r); }
    $titulo_lugar = 'MUNICIPIO : '.mb_strtoupper($municipio);
    $subtitulo = $departamento;
    $param_lugar = 'idmunicipio='.$idmunicipio;
} else {
    $sql_est = " SELECT e.establecimiento_salud, e.latitud, e.longitud, e.idtipo_establecimiento, t.tipo_establecimiento, n.nivel_establecimiento, ";
    $sql_est.= " m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) ";
    $sql_est.= " FROM establecimiento_salud e ";
    $sql_est.= " LEFT JOIN tipo_establecimiento t ON t.idtipo_establecimiento=e.idtipo_establecimiento ";
    $sql_est.= " LEFT JOIN nivel_establecimiento n ON n.idnivel_establecimiento=e.idnivel_establecimiento ";
    $sql_est.= " LEFT JOIN municipios m ON m.idmunicipio=e.idmunicipio ";
    $sql_est.= " LEFT JOIN departamento d ON d.iddepartamento=m.iddepartamento ";
    $sql_est.= " WHERE e.idestablecimiento_salud=$idestablecimiento_salud ";
    $row_est = mysqli_fetch_row(mysqli_query($link, $sql_est));
    $establecimiento = $row_est ? trim($row_est[0]) : '';
    $municipio       = $row_est ? (string)$row_est[6] : '';
    $departamento    = $row_est ? (string)$row_est[7] : '';
    $cod_municipio   = $row_est ? (int)$row_est[8] : 0;
    if ($row_est) { $eess_idx[$idestablecimiento_salud] = 0; $eess[] = datos_eess($row_est); }
    $filtro = " c.idestablecimiento_salud=$idestablecimiento_salud ";
    $titulo_lugar = 'ESTABLECIMIENTO : '.mb_strtoupper($establecimiento);
    $subtitulo = trim($municipio.' - '.$departamento, ' -');
    $param_lugar = 'idestablecimiento_salud='.$idestablecimiento_salud;
}

// Integrantes con el ítem, en su casa (ubicación actual de la carpeta consolidada)
$sql = " SELECT c.idcarpeta_familiar, c.familia, u.latitud, u.longitud, u.avenida_calle, u.no_puerta, ";
$sql.= " i.idintegrante_cf, n.nombre, n.paterno, n.materno, i.edad, c.idestablecimiento_salud ";
$sql.= " FROM {$cfg['tabla']} x ";
$sql.= " JOIN integrante_cf i ON i.idintegrante_cf=x.idintegrante_cf ";
$sql.= " JOIN nombre n ON n.idnombre=i.idnombre ";
$sql.= " JOIN carpeta_familiar c ON c.idcarpeta_familiar=i.idcarpeta_familiar ";
$sql.= " JOIN ubicacion_cf u ON u.idcarpeta_familiar=c.idcarpeta_familiar AND u.ubicacion_actual='SI' ";
$sql.= " WHERE $filtro $cond_item AND c.estado='CONSOLIDADO' ";
$sql.= " GROUP BY i.idintegrante_cf ORDER BY c.idcarpeta_familiar, i.idintegrante_cf ";
$result = mysqli_query($link, $sql);

$casas = array();          // idcarpeta => [lat, lng, idcarpeta, familia, calle, n, [[nombre, edad], ...], índice EESS o -1]
$total_integrantes = 0;
$sin_coord = 0;            // integrantes cuya casa no tiene coordenadas válidas
while ($r = mysqli_fetch_row($result)) {
    $p = punto_valido_int($r[2], $r[3]);
    if (!$p) { $sin_coord++; continue; }
    $idc = (int)$r[0];
    if (!isset($casas[$idc])) {
        $casas[$idc] = array($p[0], $p[1], $idc, $r[1], trim($r[4].' Nº '.$r[5]), 0, array(), $eess_idx[(int)$r[11]] ?? -1);
    }
    $casas[$idc][5]++;
    $casas[$idc][6][] = array(trim(preg_replace('/\s+/', ' ', $r[7].' '.$r[8].' '.$r[9])), $r[10]);
    $total_integrantes++;
}
$casas = array_values($casas);
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
$fmt = function ($n) { return number_format($n, 0, ',', '.'); };
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($cfg['titulo']);?></title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
  <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
  <style>
    body { font-family: Arial, sans-serif; margin: 10px; }
    h2 { margin: 0 0 8px; font-size: 20px; }
    #safci { width: 100%; height: 800px; box-shadow: 5px 5px 5px #888; }
    .barra { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; margin-bottom: 8px; font-size: 14px; }
    .nota { font-size: 12px; color: #666; }
    .casa-int { background: none; border: 0; }
    .casa-int img { width: 35px; height: 35px; }
    .casa-int span { position: absolute; left: 22px; top: -4px; min-width: 18px; height: 18px; padding: 0 3px; border-radius: 9px;
      background: #fff; color: #222; font: bold 11px/18px Arial, sans-serif; text-align: center; box-shadow: 0 0 0 1px #555; box-sizing: border-box; }
    .lista-int { margin: 4px 0 8px; padding-left: 18px; }
    .nombre-mun div {
      transform: translate(-50%, -50%); display: inline-block; white-space: nowrap;
      font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #00bfff;
      text-shadow: -2px -2px 0 #003040, 2px -2px 0 #003040, -2px 2px 0 #003040, 2px 2px 0 #003040, 0 0 6px #000;
    }
  </style>
</head>
<body>

<h2><?php echo htmlspecialchars($item);?> - <?php echo htmlspecialchars($titulo_lugar);?>
  <?php if ($subtitulo !== '') { ?><small style="font-weight:normal;font-size:13px;">(<?php echo htmlspecialchars($subtitulo);?>)</small><?php } ?></h2>

<div class="barra">
  <span><img src="../sala_situacional/marcadores/<?php echo $cfg['marcador'];?>" alt="" style="width:20px;height:20px;vertical-align:middle">
    <b><?php echo $fmt($total_integrantes);?></b> integrante(s) en <b><?php echo $fmt(count($casas));?></b> familia(s)</span>
  <?php if (!empty($cfg['listado'])) { ?>
  <a href="<?php echo $cfg['listado'];?>?<?php echo $param_lugar.$param_item;?>" target="_blank"
     onClick="window.open(this.href, this.target, '<?php echo $cfg['listado_ventana'] ?? 'width=700,height=800,scrollbars=YES,top=60,left=700';?>'); return false;"><b><?php echo htmlspecialchars($cfg['listado_texto'] ?? 'LISTADO DE INTEGRANTES');?></b></a>
  <?php } ?>
  <?php if ($por_mun) { $con_punto = count(array_filter($eess, function ($e) { return $e['punto'] !== null; })); ?>
  <label><input type="checkbox" id="ver_eess" checked> <?php echo $con_punto;?> establecimiento(s) de salud</label>
  <?php } ?>
</div>

<div id="safci"></div>
<?php if ($sin_coord > 0) { ?>
<div class="nota"><?php echo $sin_coord;?> integrante(s) cuya familia no tiene coordenadas válidas no se muestran en el mapa.</div>
<?php } ?>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script type="text/javascript" src="../js/cluster_riesgo.js"></script>
<script type="text/javascript" src="../js/iconos_establecimiento.js"></script>
<script>
var casas = <?php echo json_encode($casas, $json_flags);?>;     // [lat, lng, idcarpeta, familia, calle, n, [[nombre, edad]...], índice EESS]
var eess  = <?php echo json_encode($eess, $json_flags);?>;      // establecimiento(s) a dibujar
var POR_MUN = <?php echo $por_mun ? 'true' : 'false';?>;
var item  = <?php echo json_encode($item, $json_flags);?>;
var ETIQUETA = <?php echo json_encode($cfg['etiqueta'], $json_flags);?>;
var MARCADOR = '../sala_situacional/marcadores/<?php echo $cfg['marcador'];?>';
var codMunicipio = <?php echo $cod_municipio;?>;

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}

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

// Un marcador por casa; si hay más de un integrante, lleva la cantidad
var iconos = {};
function iconoCasa(n) {
  var k = n > 1 ? n : 1;
  if (!iconos[k]) iconos[k] = L.divIcon({ className: 'casa-int', iconSize: [35, 35], iconAnchor: [15, 40], popupAnchor: [0, -40],
    html: '<img src="' + MARCADOR + '" alt="">' + (n > 1 ? '<span>' + n + '</span>' : '') });
  return iconos[k];
}
var marcadores = casas.map(function (c) {
  return L.marker([c[0], c[1]], { icon: iconoCasa(c[5]), n: c[5] }).bindPopup(function () {
    return '<h3>Familia : ' + esc(c[3]) + '</h3>' +
      (POR_MUN && eess[c[7]] ? '<p><b>Establecimiento : </b>' + esc(eess[c[7]].nombre) + '</p>' : '') +
      '<p><b>' + esc(ETIQUETA) + ' : </b>' + esc(item) + '</p>' +
      '<p><b>Integrante' + (c[6].length > 1 ? 's' : '') + ' :</b></p><ul class="lista-int">' +
      c[6].map(function (p) { return '<li>' + esc(p[0]) + (p[1] !== null && p[1] !== '' ? ' (' + esc(p[1]) + ' años)' : '') + '</li>'; }).join('') + '</ul>' +
      '<p><b>Coordenadas : </b>' + c[0] + ', ' + c[1] + '</p>' +
      '<p><b>Avenida/Calle/Carretera/camino : </b>' + esc(c[4]) + '</p>' +
      '<p><a href="imprime_carpeta_familiar.php?idcarpeta_familiar=' + c[2] + '" target="_blank" ' +
      'onclick="window.open(this.href, this.target, \'width=1280,height=800,top=50,left=200,scrollbars=YES\'); return false;">' +
      '<b>VER CARPETA FAMILIAR</b></a></p>';
  });
});

var grupo = clusterRiesgo.conteo(<?php echo json_encode($cfg['color']);?>, '#fff', {  // número = integrantes
  maxClusterRadius: 60,
  zoomToBoundsOnClick: false, spiderfyOnMaxZoom: false,   // el clic se maneja abajo
  spiderfyDistanceMultiplier: 1.6                         // separa los íconos (35 px) al desplegarlos
});
// El zoom máximo depende de la imagen satelital del lugar, por eso no sirve el despliegue automático del plugin
// (espera al nivel 21): si las casas están en el mismo punto, o ya no se puede acercar más, se despliegan
grupo.on('clusterclick', function (e) {
  var b = e.layer.getBounds();
  if (b.getNorthEast().equals(b.getSouthWest()) || map.getZoom() >= map.getMaxZoom()) e.layer.spiderfy();
  else e.layer.zoomToBounds({ padding: [20, 20] });
});
map.addLayer(grupo);            // con maxZoom 21: el cluster arma sus niveles hasta 21
SatelitalSAFCI.activar(map, capas);   // SATÉLITE/MAPA + zoom máximo según imagen disponible
grupo.addLayers(marcadores);

// Establecimiento(s): en el mapa municipal van debajo de las casas y se pueden ocultar
var capaEess = L.layerGroup().addTo(map);
eess.forEach(function (e) {
  if (!e.punto) return;
  L.marker(e.punto, { icon: iconoEstablecimiento(e.tipo), zIndexOffset: POR_MUN ? -1000 : 1000, title: e.nombre }).addTo(capaEess)
    .bindPopup('<p>Establecimiento : ' + esc(e.nombre) + '</p><p>' + esc(e.nivel) + '</p><p>Tipo : ' + esc(e.tipo_n) + '</p>');
});
var chkEess = document.getElementById('ver_eess');
if (chkEess) chkEess.addEventListener('change', function () {
  if (this.checked) map.addLayer(capaEess); else map.removeLayer(capaEess);
});
var est = (!POR_MUN && eess[0]) ? eess[0] : { punto: null };   // en el mapa de un establecimiento, el encuadre lo incluye

// Encuadre del 98 % central de las casas (más el establecimiento, si es su mapa) (unas pocas coordenadas mal registradas no deben alejar el mapa)
function limitesCentrales(pts) {
  if (pts.length < 20) return L.latLngBounds(pts);
  var la = pts.map(function (p) { return p[0]; }).sort(function (a, b) { return a - b; });
  var lo = pts.map(function (p) { return p[1]; }).sort(function (a, b) { return a - b; });
  var i = Math.floor(pts.length * 0.01), j = pts.length - 1 - i;
  return L.latLngBounds([la[i], lo[i]], [la[j], lo[j]]);
}
if (casas.length) {
  var b = limitesCentrales(casas.map(function (c) { return [c[0], c[1]]; }));
  if (est.punto) b.extend(est.punto);
  map.fitBounds(b, { padding: [30, 30] });
} else if (est.punto) {
  map.setView(est.punto, 16);
} else if (limite.getLayers().length) {
  map.fitBounds(limite.getBounds());
}
</script>

</body>
</html>
