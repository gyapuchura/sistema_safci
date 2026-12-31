<?php
/**
 * Mapa común de reporte_riesgos_est.php, reporte_riesgos_est_nal.php y reporte_riesgos_mun.php.
 * Un marcador por seguimiento; los cercanos o del mismo punto se agrupan y al hacer clic se despliegan,
 * para poder abrir el popup de cada uno (antes quedaban apilados y solo se abría el de encima).
 *
 * El script que lo incluye ya dibujó <div id="mi_mapa"> y cargó Leaflet, y define:
 *   $result4                  seguimientos: familia, riesgo_personal_vf, idriesgo_personal_vf, latitud, longitud, idcarpeta_familiar
 *   $latitud_c, $longitud_c   centro del mapa (si no es válido, se encuadran los marcadores)
 *   $zoom_c                   zoom inicial
 */
if (!isset($link)) { header('Location: ../index.php'); exit; }   // solo se usa incluido desde los reportes

$punto_mapa = function ($lat, $lng) {
    $lat = trim((string)$lat); $lng = trim((string)$lng);
    if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat == 0 || (float)$lng == 0) return null;
    return array((float)$lat, (float)$lng);
};
$seguimientos = array();     // [lat, lng, idriesgo, riesgo, familia, idcarpeta]
$sin_coord = 0;
if ($result4) foreach ($result4 as $s) {
    $p = $punto_mapa($s['latitud'], $s['longitud']);
    if (!$p) { $sin_coord++; continue; }
    $seguimientos[] = array($p[0], $p[1], (int)$s['idriesgo_personal_vf'], $s['riesgo_personal_vf'], $s['familia'], (int)$s['idcarpeta_familiar']);
}
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG;
?>
<?php if ($sin_coord > 0) { ?>
<div style="font-family: Arial; font-size: 12px; color: #666; text-align: center;"><?php echo $sin_coord;?> seguimiento(s) cuya familia no tiene coordenadas válidas no se muestran en el mapa.</div>
<?php } ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
<script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
<script src="../js/cluster_riesgo.js"></script>
<script>
var seguimientos = <?php echo json_encode($seguimientos, $json_flags);?>;   // [lat, lng, idriesgo, riesgo, familia, idcarpeta]
var centro = <?php echo json_encode($punto_mapa($latitud_c, $longitud_c));?>;

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
}

// Ícono de cada riesgo personal (idriesgo_personal_vf => imagen)
var IMAGENES = { 1: 'neonato', 2: 'mes_vida', 3: 'menor_cinco', 4: 'desnutricion_aguda', 5: 'talla_baja', 6: 'embarazada', 7: 'puerpera',
  8: 'tuberculosis', 9: 'transmisible', 10: 'no_transmisible', 11: 'vectoriales', 12: 'mayor_sesenta', 13: 'discapacidad', 14: 'violencia', 15: 'sin_riesgo' };
var iconos = {};
function iconoRiesgo(id) {
  if (!iconos[id]) iconos[id] = L.icon({
    iconUrl: '../sala_situacional/riesgo_personal/' + (IMAGENES[id] || 'sin_riesgo') + '.png',
    iconSize: [35, 35], iconAnchor: [15, 40],
    shadowUrl: '../sala_situacional/marcadores/icono_sombra.png', shadowSize: [35, 50], shadowAnchor: [0, 55],
    popupAnchor: [0, -40] });
  return iconos[id];
}

var map = L.map('mi_mapa').setView(centro || [-16.5, -64.7], centro ? <?php echo (int)$zoom_c;?> : 6);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 18, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
}).addTo(map);

// El zoom máximo es fijo (18), por eso aquí sirve el despliegue automático del plugin
var grupo = clusterRiesgo.conteo('#2D56CF', '#fff', {      // js/cluster_riesgo.js (estilo de los círculos)
  maxClusterRadius: 40, spiderfyDistanceMultiplier: 1.6,
  iconCreateFunction: function (cluster) {
    var n = cluster.getChildCount(), lado = n < 10 ? 30 : n < 100 ? 36 : n < 1000 ? 42 : 48;
    return L.divIcon({ className: 'cluster-riesgo', iconSize: [lado, lado],
      html: '<div style="background:#2D56CF;color:#fff" title="' + n + ' seguimientos">' + n.toLocaleString('es-BO') + '</div>' });
  }
});
grupo.addLayers(seguimientos.map(function (s) {
  return L.marker([s[0], s[1]], { icon: iconoRiesgo(s[2]) }).bindPopup(function () {
    return '<p>Riesgo : ' + esc(s[3]) + '</p><p>Familia : ' + esc(s[4]) + '</p>' +
      '<p><a href="../seguimiento_familiar/imprime_seguimiento_familiar_mapa.php?idcarpeta_familiar=' + s[5] + '" target="_blank" ' +
      'onclick="window.open(this.href, this.target, \'width=1000,height=650,scrollbars=YES,top=50,left=300\'); return false;">SEGUIMIENTO DE VISITAS</a></p>';
  });
}));
map.addLayer(grupo);
if (!centro && seguimientos.length) map.fitBounds(grupo.getBounds(), { padding: [30, 30], maxZoom: 16 });
</script>
