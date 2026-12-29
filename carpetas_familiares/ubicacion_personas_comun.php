<?php
/**
 * Implementación común de los mapas de ubicación de INTEGRANTES por municipio (un marcador por PERSONA, en las
 * coordenadas actuales de su carpeta familiar): ubicacion_ap_sanos_municipio.php y ubicacion_grupo_*_municipio.php.
 * Se abren desde los mapas nacionales (mapa_ap_sanos, mapa_grupo_*, mapa_factores_riesgo, mapa_morbilidad,
 * mapa_discapacidad) y cuentan igual: personas distintas, integrantes consolidados de carpetas consolidadas.
 *
 * El script que lo incluye ya incluyó cabf.php e inc.config.php y define $cfg:
 *   tabla      tabla de enlace integrante <-> grupo de salud (integrante_ap_sano, integrante_factor_riesgo ...)
 *   items      (opcional) array de array(campo, tabla_catalogo, campo_nombre). Si la dirección trae esos campos,
 *              el mapa se limita a ese ítem; si no, muestra todo el grupo. El popup lista los ítems de la persona.
 *   etiqueta   (con items) título de esa lista en el popup
 *   todos      (con items) true: aunque el mapa se limite a un ítem, el popup detalla TODOS los que tiene la persona
 *   otro       (con items) array(id del ítem "OTROS (DESCRIBIR)", campo con el texto escrito): el popup muestra ese texto
 *   titulo     título de la página; texto: cómo se nombra a los integrantes en los conteos
 *   color      color del icono de persona; color_grupo: color de los círculos
 */
if (!isset($cfg, $link)) { header('Location: ../index.php'); exit; }   // solo se usa incluido desde los scripts de arriba
mysqli_set_charset($link, 'utf8mb4');
$idmunicipio = (int)($_GET['idmunicipio'] ?? 0);

$sql_m = " SELECT m.municipio, d.departamento, CAST(m.cod_municipio AS UNSIGNED) FROM municipios m ";
$sql_m.= " JOIN departamento d ON d.iddepartamento=m.iddepartamento WHERE m.idmunicipio=$idmunicipio ";
$row_m = mysqli_fetch_row(mysqli_query($link, $sql_m));
$municipio     = $row_m ? $row_m[0] : '';
$departamento  = $row_m ? $row_m[1] : '';
$cod_municipio = $row_m ? (int)$row_m[2] : 0;

// Ítem(s) del grupo: catálogos para el popup y, si vienen en la dirección, filtro y nombre para el título
$items = $cfg['items'] ?? array();
$catalogos = array(); $cond_item = ''; $join_item = ''; $campos = array(); $nombres = array();
foreach ($items as $k => $it) {
    $catalogos[$k] = array();
    $res = mysqli_query($link, " SELECT {$it[0]}, {$it[2]} FROM {$it[1]} ");
    while ($r = mysqli_fetch_row($res)) { $catalogos[$k][(int)$r[0]] = rtrim(trim((string)$r[1]), '*'); }
    $join_item .= " JOIN {$it[1]} k$k ON k$k.{$it[0]}=s.{$it[0]} ";
    $campos[] = "s.{$it[0]}";
    if (isset($_GET[$it[0]])) {
        $v = (int)$_GET[$it[0]];
        if (!isset($catalogos[$k][$v])) { exit('Ítem no encontrado.'); }
        $cond_item .= " AND s.{$it[0]}=$v ";    // s = fila del ítem de la persona
        $nombres[] = $catalogos[$k][$v];
    }
}
$titulo = $cfg['titulo'].($nombres ? ' : '.implode(' - ', $nombres) : '');
$sel_items = $campos ? " GROUP_CONCAT(DISTINCT CONCAT_WS('-', ".implode(', ', $campos).") ORDER BY ".implode(', ', $campos).") " : " '' ";

// Con 'todos', el ítem elegido decide QUIÉNES salen en el mapa, pero no recorta la lista de ítems de cada persona
if (!empty($cfg['todos']) && $cond_item !== '') {
    $cond_item = " AND EXISTS (SELECT 1 FROM {$cfg['tabla']} f WHERE f.idintegrante_cf=i.idintegrante_cf ".str_replace(' s.', ' f.', $cond_item).") ";
}
// Texto escrito por el médico cuando registró "OTROS (DESCRIBIR)"
$sel_otro = " '' ";
if (isset($cfg['otro'])) {
    $sel_otro = " GROUP_CONCAT(DISTINCT CASE WHEN {$campos[0]}={$cfg['otro'][0]} THEN NULLIF(TRIM(s.{$cfg['otro'][1]}), '') END SEPARATOR ', ') ";
}

// LEFT JOIN en ubicación y área: quien no tenga coordenadas no se dibuja, pero se informa cuántos son
$sql = " SELECT c.idcarpeta_familiar, t.tipo_area_influencia, a.area_influencia, u.avenida_calle, u.no_puerta, u.latitud, u.longitud, ";
$sql.= " n.nombre, n.paterno, n.materno, $sel_items, $sel_otro ";
$sql.= " FROM carpeta_familiar c ";
$sql.= " JOIN integrante_cf i ON i.idcarpeta_familiar=c.idcarpeta_familiar AND i.estado='CONSOLIDADO' ";
$sql.= " JOIN {$cfg['tabla']} s ON s.idintegrante_cf=i.idintegrante_cf $cond_item $join_item ";
$sql.= " LEFT JOIN nombre n ON n.idnombre=i.idnombre ";
$sql.= " LEFT JOIN ubicacion_cf u ON u.idcarpeta_familiar=c.idcarpeta_familiar AND u.ubicacion_actual='SI' ";
$sql.= " LEFT JOIN area_influencia a ON a.idarea_influencia=c.idarea_influencia ";
$sql.= " LEFT JOIN tipo_area_influencia t ON t.idtipo_area_influencia=a.idtipo_area_influencia ";
$sql.= " WHERE c.idmunicipio=$idmunicipio AND c.estado='CONSOLIDADO' ";
$sql.= " GROUP BY i.idintegrante_cf ORDER BY c.idcarpeta_familiar, i.idintegrante_cf ";
$result = mysqli_query($link, $sql);

$areas = array(); $area_idx = array();
$casas = array(); $casa_idx = array();   // [lat, lng, idcarpeta, índice de área, calle Nro.]
$personas = array();                     // [índice de casa, nombre completo, ítems "id" o "tipo-nivel" separados por coma, texto de "otros" si hay]
$sin_coord = 0;
while ($r = mysqli_fetch_row($result)) {
    $lat = trim((string)$r[5]); $lng = trim((string)$r[6]);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) { $sin_coord++; continue; }
    $idc = (int)$r[0];
    if (!isset($casa_idx[$idc])) {
        $area = trim($r[1].' '.$r[2]);
        if (!isset($area_idx[$area])) { $area_idx[$area] = count($areas); $areas[] = $area; }
        $casa_idx[$idc] = count($casas);
        $casas[] = array(round((float)$lat, 6), round((float)$lng, 6), $idc, $area_idx[$area], trim($r[3].' Nro. '.$r[4]));
    }
    $personas[] = array($casa_idx[$idc], trim(preg_replace('/\s+/', ' ', $r[7].' '.$r[8].' '.$r[9])));
    if ($items) {
        $personas[count($personas) - 1][] = $r[10];
        if ((string)$r[11] !== '') { $personas[count($personas) - 1][] = $r[11]; }
    }
}
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
$fmt = function ($n) { return number_format($n, 0, ',', '.'); };

// Icono de persona (SVG incrustado: no requiere subir otra imagen)
$icono_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="38" viewBox="0 0 26 38">'
    .'<g fill="'.$cfg['color'].'" stroke="#ffffff" stroke-width="2" stroke-linejoin="round">'
    .'<path d="M8 14h10a5 5 0 0 1 5 5v8h-4v9h-5v-8h-2v8H7v-9H3v-8a5 5 0 0 1 5-5z"/><circle cx="13" cy="7" r="5.5"/></g></svg>';
$icono_uri = 'data:image/svg+xml;base64,'.base64_encode($icono_svg);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($titulo);?> - MUNICIPIO</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
  <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
  <style>
    body { font-family: Arial, sans-serif; margin: 10px; }
    h2 { margin: 0 0 8px; font-size: 20px; }
    #safci { width: 100%; height: 800px; box-shadow: 5px 5px 5px #888; }
    .barra { display: flex; align-items: center; gap: 6px; margin-bottom: 8px; font-size: 14px; }
    .barra img { height: 24px; }
    .nota { font-size: 12px; color: #666; }
    .cluster-riesgo { z-index: 100000 !important; }   /* sobre los iconos sueltos; las personas desplegadas quedan aún más arriba */
    .lista-items { margin: 4px 0 0; padding-left: 18px; }
    .nombre-mun div {
      transform: translate(-50%, -50%); display: inline-block; white-space: nowrap;
      font-size: 22px; font-weight: bold; letter-spacing: 1px; color: #00bfff;
      text-shadow: -2px -2px 0 #003040, 2px -2px 0 #003040, -2px 2px 0 #003040, 2px 2px 0 #003040, 0 0 6px #000;
    }
  </style>
</head>
<body>

<h2>UBICACIÓN DE <?php echo htmlspecialchars($titulo);?> - MUNICIPIO : <?php echo htmlspecialchars(mb_strtoupper($municipio));?>
  <small style="font-weight:normal;font-size:13px;">(<?php echo htmlspecialchars($departamento);?>)</small></h2>

<div class="barra">
  <img src="<?php echo $icono_uri;?>" alt="">
  <span><b><?php echo $fmt(count($personas));?></b> <?php echo $cfg['texto'];?> en <b><?php echo $fmt(count($casas));?></b> familia(s)</span>
</div>
<div class="nota" style="margin:-4px 0 6px">Los círculos indican cuántas personas hay en la zona: haga clic para acercarse. Quienes viven en la misma casa se despliegan alrededor de ella al hacer clic.</div>
<div id="safci"></div>
<?php if ($sin_coord > 0) { ?>
<div class="nota"><?php echo $fmt($sin_coord);?> <?php echo $cfg['texto'];?> cuya familia no tiene coordenadas válidas no se muestran en el mapa.</div>
<?php } ?>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script type="text/javascript" src="../js/mapa_satelital.js"></script>
<script type="text/javascript" src="../js/cluster_riesgo.js"></script>
<script>
var casas    = <?php echo json_encode($casas, $json_flags);?>;      // [lat, lng, idcarpeta, índice de área, calle Nro.]
var personas = <?php echo json_encode($personas, $json_flags);?>;   // [índice de casa, nombre, ítems, texto de "otros"]
var areas    = <?php echo json_encode($areas, $json_flags);?>;
var catalogos = <?php echo json_encode(array_map(function ($c) { return (object)$c; }, $catalogos), $json_flags);?>;   // nombres de los ítems por id
var ETIQUETA = <?php echo json_encode($cfg['etiqueta'] ?? '', $json_flags);?>;
var ID_OTRO = <?php echo (int)($cfg['otro'][0] ?? 0);?>;      // ítem "OTROS (DESCRIBIR)"
var COLOR_GRUPO = <?php echo json_encode($cfg['color_grupo']);?>;
var codMunicipio = <?php echo $cod_municipio;?>;

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}

var capas = SatelitalSAFCI.capas();             // js/mapa_satelital.js
var map = L.map('safci', { layers: [capas.satelite], center: [-16.5, -64.7], zoom: 6, maxZoom: 21 });
L.control.scale({ imperial: false }).addTo(map);

// Límite del municipio en línea celeste, con su nombre por encima de los marcadores y sin bloquear clics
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

// "7,9" -> lista de factores o morbilidades; "1-2" -> tipo (nivel) de discapacidad
function listaItems(txt, otro) {
  if (!catalogos.length || !txt) return '';
  var lista = txt.split(',').map(function (x) {
    var n = x.split('-').map(function (id, k) { return catalogos[k][id]; });
    if (otro && +x === ID_OTRO) return esc(n[0].replace(/\s*\(DESCRIBIR\)\s*$/i, '') + ': ' + otro);
    return esc(n[0] + (n.length > 1 ? ' (' + n[1] + ')' : ''));
  });
  if (lista.length === 1) return '<p><b>' + esc(ETIQUETA) + ' : </b>' + lista[0] + '</p>';
  return '<p style="margin-bottom:0"><b>' + esc(ETIQUETA) + ' (' + lista.length + ') :</b></p><ul class="lista-items"><li>' + lista.join('</li><li>') + '</li></ul>';
}

// Un marcador por persona; el popup se arma recién al hacer clic
var ICONO = L.icon({ iconUrl: '<?php echo $icono_uri;?>', iconSize: [26, 38], iconAnchor: [13, 37], popupAnchor: [0, -34] });
var marcadores = personas.map(function (p) {
  var c = casas[p[0]];
  return L.marker([c[0], c[1]], { icon: ICONO }).bindPopup(function () {
    return '<h3>' + esc(p[1]) + '</h3>' + listaItems(p[2], p[3]) +
      '<p><b>Ubicación : </b>' + esc(areas[c[3]]) + '</p>' +
      '<p><b>Avenida/Calle/Carretera/camino : </b>' + esc(c[4]) + '</p>' +
      '<p><b>Coordenadas : </b>' + c[0] + ', ' + c[1] + '</p>' +
      '<p><a href="imprime_carpeta_familiar.php?idcarpeta_familiar=' + c[2] + '" target="_blank" ' +
      'onclick="window.open(this.href, this.target, \'width=1280,height=800,top=50,left=200,scrollbars=YES\'); return false;">' +
      '<b>VER CARPETA FAMILIAR</b></a></p>';
  });
});

var grupo = clusterRiesgo.conteo(COLOR_GRUPO, '#fff', {     // js/cluster_riesgo.js (estilo de los círculos)
  maxClusterRadius: function (z) { return z >= 17 ? 25 : 60; },   // de cerca solo se agrupan casas contiguas
  zoomToBoundsOnClick: false, spiderfyOnMaxZoom: false,           // el clic se maneja abajo
  iconCreateFunction: function (cluster) {
    var n = cluster.getChildCount(), lado = n < 10 ? 30 : n < 100 ? 36 : n < 1000 ? 42 : 48;
    return L.divIcon({ className: 'cluster-riesgo', iconSize: [lado, lado],
      html: '<div style="background:' + COLOR_GRUPO + ';color:#fff" title="' + n + ' <?php echo $cfg['texto'];?>">' + n.toLocaleString('es-BO') + '</div>' });
  }
});
// El zoom máximo depende de la imagen satelital del lugar, por eso no sirve el despliegue automático del plugin:
// si todos están en el mismo punto, o ya no se puede acercar más, se despliegan las personas
grupo.on('clusterclick', function (e) {
  var b = e.layer.getBounds();
  if (b.getNorthEast().equals(b.getSouthWest()) || map.getZoom() >= map.getMaxZoom()) e.layer.spiderfy();
  else e.layer.zoomToBounds({ padding: [20, 20] });
});
map.addLayer(grupo);                  // con maxZoom 21: el cluster arma sus niveles hasta 21
SatelitalSAFCI.activar(map, capas);   // SATÉLITE/MAPA + zoom máximo según imagen disponible
grupo.addLayers(marcadores);

// Encuadre: límite del municipio; si no existe en el GeoJSON, las casas
if (limite.getLayers().length) {
  map.fitBounds(limite.getBounds());
} else if (casas.length) {
  map.fitBounds(L.latLngBounds(casas.map(function (c) { return [c[0], c[1]]; })), { padding: [20, 20] });
}
</script>

</body>
</html>
