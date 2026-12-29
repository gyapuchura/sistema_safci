<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa nacional de integrantes con UN tipo y nivel de discapacidad (?idnivel_discapacidad_cf=&idtipo_discapacidad_cf=) por municipio (coropletas).
 * Basado en mapa_cobertura_cf_nal.php. Los límites vienen de js/municipios_simple.js
 * (versión simplificada de js/municipios.js) y se cruzan por código INE:
 * municipios.cod_municipio = c_ut del GeoJSON (sin ceros a la izquierda).
 */
mysqli_set_charset($link, 'utf8mb4');
date_default_timezone_set('America/La_Paz');

// Nivel y tipo de discapacidad solicitados (enteros, validados contra los catálogos)
$idnivel_discapacidad_cf = isset($_GET['idnivel_discapacidad_cf']) ? (int)$_GET['idnivel_discapacidad_cf'] : 0;
$idtipo_discapacidad_cf  = isset($_GET['idtipo_discapacidad_cf']) ? (int)$_GET['idtipo_discapacidad_cf'] : 0;
$result_n = mysqli_query($link, " SELECT t.tipo_discapacidad_cf, nv.nivel_discapacidad_cf FROM tipo_discapacidad_cf t, nivel_discapacidad_cf nv
    WHERE t.idtipo_discapacidad_cf=$idtipo_discapacidad_cf AND nv.idnivel_discapacidad_cf=$idnivel_discapacidad_cf ");
$row_n = mysqli_fetch_row($result_n);
if (!$row_n) { exit('Tipo o nivel de discapacidad no encontrado.'); }
$discapacidad_html = htmlspecialchars(trim($row_n[0]) . ' (' . rtrim(trim($row_n[1]), '*') . ')', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DISCAPACIDAD: <?php echo $discapacidad_html;?> - NIVEL NACIONAL</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <style>
    body { font-family: "Nunito", Arial, sans-serif; margin: 12px; color: #2b2b2b; }
    h2 { margin: 0 0 10px; font-size: 20px; }
    .barra { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 10px; }
    .kpi { border-left: 4px solid #5054b8; padding: 4px 10px; background: #f7f9fc; }
    .kpi b { display: block; font-size: 20px; }
    .kpi span { font-size: 12px; color: #555; text-transform: uppercase; }
    select { padding: 6px; font-size: 14px; }
    #mapa { width: 100%; height: 720px; box-shadow: 0 1px 4px rgba(0,0,0,.3); }
    .leyenda { background: #fff; padding: 8px 10px; line-height: 20px; font-size: 12px; box-shadow: 0 1px 4px rgba(0,0,0,.3); border-radius: 4px; }
    .leyenda i { width: 16px; height: 14px; float: left; margin: 3px 6px 0 0; border: 1px solid #999; }
    .info { background: #fff; padding: 6px 10px; font-size: 13px; box-shadow: 0 1px 4px rgba(0,0,0,.3); border-radius: 4px; min-width: 200px; }
    .info h4 { margin: 0 0 4px; font-size: 14px; }
    table { border-collapse: collapse; width: 100%; font-size: 13px; margin-top: 14px; }
    th, td { border: 1px solid #ccc; padding: 4px 6px; }
    th { background: #5054b8; color: #fff; cursor: pointer; position: sticky; top: 0; }
    td.n { text-align: right; }
    .nota { font-size: 12px; color: #666; margin-top: 6px; }
    .btn-imp { padding: 7px 14px; font-size: 14px; background: #5054b8; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
    .btn-imp:disabled { background: #888; cursor: wait; }

    /* Etiquetas de municipio sobre el mapa */
    .etiqueta { background: none; border: 0; }
    .etiqueta div {
      transform: translate(-50%, -50%); display: inline-block; white-space: nowrap; text-align: center;
      font-size: var(--fs-etq, 9px); line-height: 1.1; color: #111; font-weight: 600;
      text-shadow: -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff, 1px 1px 0 #fff, 0 0 3px #fff;
    }
    .etiqueta div span { font-weight: 400; }

    @page { size: landscape; margin: 1cm; }
    @media print {
      body { margin: 0; }
      * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .no-print, .leaflet-control-zoom, .info, .leaflet-control-attribution a { display: none !important; }
      h2 { font-size: 15px; }
      .kpi { padding: 2px 8px; }
      .kpi b { font-size: 15px; }
      .kpi span { font-size: 9px; white-space: nowrap; }
      .barra { flex-wrap: nowrap; gap: 8px; margin-bottom: 6px; }   /* totales en una fila: el mapa entra en la hoja */
      #mapa { box-shadow: none; border: 1px solid #999; page-break-after: always; break-after: page; }
      table { font-size: 9px; margin-top: 0; }
      th, td { padding: 2px 4px; }
      th { position: static; }
      thead { display: table-header-group; }
      tr { page-break-inside: avoid; break-inside: avoid; }
    }
    /* Pantalla de espera */
    #pantalla-carga {
      position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 9999999;
      background: rgba(255,255,255,.95); display: flex; flex-direction: column;
      justify-content: center; align-items: center; transition: opacity .5s ease;
    }
    .spinner-loader {
      width: 60px; height: 60px; border: 6px solid #e4e5fa; border-top-color: #5054b8;
      border-radius: 50%; animation: girar 1s linear infinite; margin-bottom: 20px;
    }
    .texto-loader { color: #5054b8; font-size: 18px; font-weight: bold; letter-spacing: 1px; text-align: center; }
    @keyframes girar { to { transform: rotate(360deg); } }
    body.bloqueado { overflow: hidden; }
  </style>
</head>
<body class="bloqueado">
<!-- PANTALLA DE CARGA BEGIN -->
<div id="pantalla-carga" class="no-print">
  <div class="spinner-loader"></div>
  <div class="texto-loader">Procesando MAPA DE DISCAPACIDAD: <?php echo $discapacidad_html;?>, por favor espere...</div>
</div>
<script>
function ocultarCarga() {
  var p = document.getElementById('pantalla-carga');
  if (!p) return;
  p.style.opacity = '0';
  document.body.classList.remove('bloqueado');
  setTimeout(function () { p.style.display = 'none'; }, 500);
}
window.addEventListener('load', ocultarCarga);   // respaldo: se oculta aunque falle el mapa
</script>
<?php
// Enviar la pantalla de espera al navegador ANTES de las consultas pesadas
if (ob_get_level() == 0) ob_start();
echo str_pad('', 4096);   // relleno para forzar el envío en servidores con GZIP
ob_flush();
flush();
?>
<!-- PANTALLA DE CARGA END -->
<?php
$sql = " SELECT m.idmunicipio, CAST(m.cod_municipio AS UNSIGNED) AS cod, m.municipio, d.departamento, CAST(d.cod_dep AS UNSIGNED) AS cod_dep, ";
$sql.= " COUNT(cf.idcarpeta_familiar) AS total, ";
$sql.= " COALESCE(SUM(cf.estado='CONSOLIDADO'),0) AS consolidadas, ";
$sql.= " COUNT(DISTINCT CASE WHEN cf.estado='CONSOLIDADO' THEN cf.idestablecimiento_salud END) AS eess ";
$sql.= " FROM municipios m JOIN departamento d ON d.iddepartamento=m.iddepartamento ";
$sql.= " LEFT JOIN carpeta_familiar cf ON cf.idmunicipio=m.idmunicipio ";
$sql.= " GROUP BY m.idmunicipio, m.cod_municipio, m.municipio, d.departamento, d.cod_dep ";
$result = mysqli_query($link, $sql);

// Integrantes carpetizados por municipio (integrantes consolidados de carpetas consolidadas,
// mismo criterio que la pirámide poblacional). Consulta aparte para no inflar el conteo de carpetas.
$integrantes = array();
$sql_i = " SELECT c.idmunicipio, COUNT(i.idintegrante_cf) AS n FROM carpeta_familiar c ";
$sql_i.= " JOIN integrante_cf i ON i.idcarpeta_familiar=c.idcarpeta_familiar ";
$sql_i.= " WHERE c.estado='CONSOLIDADO' AND i.estado='CONSOLIDADO' GROUP BY c.idmunicipio ";
$result_i = mysqli_query($link, $sql_i);
while ($r = mysqli_fetch_row($result_i)) { $integrantes[(int)$r[0]] = (int)$r[1]; }

// Integrantes con el tipo y nivel de discapacidad elegidos por municipio: PERSONAS distintas (si está registrada dos
// veces cuenta una), solo integrantes consolidados de carpetas consolidadas (mismo criterio que
// salud_integrantes_grafica.php).
$casos = array();
$sql_d = " SELECT c.idmunicipio, COUNT(*) AS n FROM ";
$sql_d.= " (SELECT DISTINCT a.idintegrante_cf FROM integrante_discapacidad a ";
$sql_d.= "  JOIN tipo_discapacidad_cf t ON t.idtipo_discapacidad_cf=a.idtipo_discapacidad_cf ";
$sql_d.= "  JOIN nivel_discapacidad_cf nv ON nv.idnivel_discapacidad_cf=a.idnivel_discapacidad_cf ";
$sql_d.= "  WHERE a.idtipo_discapacidad_cf=$idtipo_discapacidad_cf AND a.idnivel_discapacidad_cf=$idnivel_discapacidad_cf) p ";
$sql_d.= " JOIN integrante_cf i ON i.idintegrante_cf=p.idintegrante_cf ";
$sql_d.= " JOIN carpeta_familiar c ON c.idcarpeta_familiar=i.idcarpeta_familiar ";
$sql_d.= " WHERE c.estado='CONSOLIDADO' AND i.estado='CONSOLIDADO' GROUP BY c.idmunicipio ";
$result_d = mysqli_query($link, $sql_d);
while ($r = mysqli_fetch_row($result_d)) { $casos[(int)$r[0]] = (int)$r[1]; }

$datos = array();
$departamentos = array();
$tot_cons = 0; $tot_int = 0; $tot_dis = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $cod = (int)$row['cod'];
    if ($cod == 0) { continue; }
    $cons = (int)$row['consolidadas'];
    $proc = (int)$row['total'] - $cons;
    $datos[$cod] = array(
        'id'   => (int)$row['idmunicipio'],
        'mun'  => $row['municipio'],
        'dep'  => $row['departamento'],
        'cdep' => (int)$row['cod_dep'],
        'cons' => $cons,
        'int'  => isset($integrantes[(int)$row['idmunicipio']]) ? $integrantes[(int)$row['idmunicipio']] : 0,
        'dis'  => isset($casos[(int)$row['idmunicipio']]) ? $casos[(int)$row['idmunicipio']] : 0,
        'proc' => $proc,
        'eess' => (int)$row['eess']
    );
    $departamentos[(int)$row['cod_dep']] = $row['departamento'];
    $tot_cons += $cons;
    $tot_int += $datos[$cod]['int'];
    $tot_dis += $datos[$cod]['dis'];
}
ksort($departamentos);
$pct_nal = $tot_int > 0 ? $tot_dis * 100 / $tot_int : 0;
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>

<h2>DISCAPACIDAD: <?php echo $discapacidad_html;?> - INTEGRANTES POR MUNICIPIO - <span id="titulo_nivel">NIVEL NACIONAL</span>
  <small style="font-weight:normal;font-size:12px;">(al <?php echo date('d/m/Y');?>)</small></h2>

<div class="barra">
  <label class="no-print">Departamento:
    <select id="filtro_dep">
      <option value="0">TODOS</option>
      <?php foreach ($departamentos as $cdep => $dep) { ?>
      <option value="<?php echo $cdep;?>"><?php echo htmlspecialchars($dep);?></option>
      <?php } ?>
    </select>
  </label>
  <label class="no-print">Etiquetas:
    <select id="modo_etq" autocomplete="off">
      <option value="auto">Automático (nombre donde cabe)</option>
      <option value="nombre">Nombre y porcentaje</option>
      <option value="numero">Número (ver cuadro)</option>
      <option value="ninguna" selected>Sin etiquetas</option>
    </select>
  </label>
  <button type="button" class="btn-imp no-print" id="btn_imprimir">IMPRIMIR</button>
  <div class="kpi"><b id="k_cons"><?php echo number_format($tot_cons, 0, ',', '.');?></b><span>Familias carpetizadas</span></div>
  <div class="kpi"><b id="k_int"><?php echo number_format($tot_int, 0, ',', '.');?></b><span>Habitantes carpetizados</span></div>
  <div class="kpi"><b id="k_dis"><?php echo number_format($tot_dis, 0, ',', '.');?></b><span>Habitantes con esta discapacidad</span></div>
  <div class="kpi"><b id="k_pct"><?php echo number_format($pct_nal, 2, ',', '.');?>%</b><span id="k_pct_txt">Con la discapacidad a nivel nacional</span></div>
</div>

<div id="mapa"></div>
<div class="nota no-print">Clic en un municipio para ver el detalle y abrir el mapa de ubicación de sus familias. El color indica el porcentaje de integrantes con esta discapacidad respecto a los habitantes carpetizados del municipio. Solo se cuentan integrantes consolidados de carpetas consolidadas. Los rangos de color son propios de cada tipo y nivel de discapacidad.</div>

<table id="tabla">
  <thead>
    <tr><th data-k="num">Nº</th><th data-k="dep">Departamento</th><th data-k="mun">Municipio</th><th data-k="cons">Consolidadas</th><th data-k="proc">En proceso</th><th data-k="eess">Establecimientos</th><th data-k="int">Habitantes carpetizados</th><th data-k="dis">Con la discapacidad</th><th data-k="pct">% con la discapacidad</th></tr>
  </thead>
  <tbody></tbody>
</table>
<div class="nota" id="nota_sin_limite"></div>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script>
var datos = <?php echo json_encode((object)$datos, $json_flags);?>;

// % de integrantes con la discapacidad sobre los habitantes carpetizados. Los porcentajes varían mucho entre tipos y niveles,
// por eso los cortes se calculan con los propios datos (quintiles nacionales de los municipios con casos,
// redondeados) y no cambian al elegir un departamento. Rampa lila (claro -> oscuro)
var cortes  = [];
var colores = ['#b3b6f2', '#8085e9', '#5a5fcf', '#3b3f9e', '#1f2160'];
var COLOR_SIN_CASOS = '#fafaff', COLOR_CERO = '#e6e6e6', COLOR_AGUA = '#cfe8f3';

function calcularCortes() {
  var v = Object.keys(datos).map(function (c) { return datos[c].pct; })
    .filter(function (p) { return p > 0; }).sort(function (a, b) { return a - b; });
  cortes = [0];
  [0.2, 0.4, 0.6, 0.8].forEach(function (q) {
    if (!v.length) return;
    var x = v[Math.floor((v.length - 1) * q)];
    var paso = x < 0.2 ? 0.01 : x < 1 ? 0.1 : x < 5 ? 0.5 : x < 20 ? 1 : 5;
    x = +(Math.round(x / paso) * paso).toFixed(2);
    if (x > cortes[cortes.length - 1]) cortes.push(x);
  });
}
function color(d) {
  if (!d || !d.int) return COLOR_CERO;   // municipio sin habitantes carpetizados
  if (!d.dis) return COLOR_SIN_CASOS;
  for (var i = cortes.length - 1; i > 0; i--) { if (d.pct >= cortes[i]) return colores[i]; }
  return colores[0];
}
function fmt(n) { return Number(n).toLocaleString('es-BO'); }
function fmtPct(p) { return Number(p).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%'; }
function porcentaje(n, total) { return total > 0 ? n * 100 / total : 0; }
function cod(f) { return parseInt(f.properties.c_ut, 10); }   // NaN para Lago / Salar
function dato(f) { return datos[cod(f)] || null; }

var depSel = 0;
var pctNacional = <?php echo json_encode(round($pct_nal, 4));?>;
Object.keys(datos).forEach(function (c) { datos[c].pct = porcentaje(datos[c].dis, datos[c].int); });
calcularCortes();

// Número de referencia fijo por municipio (departamento y nombre), el mismo en mapa y cuadro
Object.keys(datos).map(Number).sort(function (a, b) {
  return (datos[a].cdep - datos[b].cdep) || datos[a].mun.localeCompare(datos[b].mun);
}).forEach(function (c, i) { datos[c].num = i + 1; });

var map = L.map('mapa', { zoomSnap: 0.25 }).setView([-16.7, -64.6], 6);
var base = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 18,
  attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
}).addTo(map);

function estilo(f) {
  var d = dato(f);
  if (isNaN(cod(f))) return { fillColor: COLOR_AGUA, fillOpacity: 0.9, color: '#ffffff', weight: 0.5 };
  var visible = !depSel || Math.floor(cod(f) / 10000) === depSel;
  return {
    fillColor: color(d),
    fillOpacity: visible ? 0.85 : 0.15,
    color: '#ffffff',
    weight: visible ? 1 : 0.3,
    opacity: visible ? 1 : 0.4
  };
}

// Panel de información al pasar el cursor
var info = L.control({ position: 'topright' });
info.onAdd = function () { this._div = L.DomUtil.create('div', 'info'); this.update(); return this._div; };
info.update = function (f) {
  if (!f) { this._div.innerHTML = '<h4>Pase el cursor sobre un municipio</h4>'; return; }
  var d = dato(f);
  if (!d) { this._div.innerHTML = '<h4>' + f.properties.MUNICIPIO + '</h4>Sin registro en el sistema'; return; }
  this._div.innerHTML = '<h4>' + d.mun + ' (' + d.dep + ')</h4>' +
    'Con la discapacidad: <b>' + fmt(d.dis) + '</b> (' + fmtPct(d.pct) + ')<br>Habitantes carpetizados: ' + fmt(d.int) + '<br>Familias carpetizadas: ' + fmt(d.cons);
};
info.addTo(map);

var capa = L.geoJson(municipios_simple, {
  style: estilo,
  onEachFeature: function (f, layer) {
    if (isNaN(cod(f))) return;
    layer.on({
      mouseover: function (e) { e.target.setStyle({ weight: 2.5, color: '#2b2b2b' }); e.target.bringToFront(); info.update(f); },
      mouseout:  function (e) { capa.resetStyle(e.target); info.update(); },
      click:     function (e) { map.fitBounds(e.target.getBounds(), { maxZoom: 10 }); }
    });
    var d = dato(f);
    var html = '<b>' + (d ? d.mun : f.properties.MUNICIPIO) + '</b>';
    if (d) {
      html += '<br>' + d.dep +
        '<br>Con la discapacidad: <b>' + fmt(d.dis) + '</b> (' + fmtPct(d.pct) + ')' +
        '<br>Carpetas consolidadas: <b>' + fmt(d.cons) + '</b>' +
        '<br>Integrantes carpetizados: <b>' + fmt(d.int) + '</b>' +
        '<br>Carpetas en proceso: ' + fmt(d.proc) +
        '<br>Establecimientos con carpetas: ' + d.eess;
      if (d.dis > 0) {
        html += '<br><br><a href="ubicacion_grupo_discapacidad_municipio.php?idmunicipio=' + d.id + '&idtipo_discapacidad_cf=<?php echo $idtipo_discapacidad_cf;?>&idnivel_discapacidad_cf=<?php echo $idnivel_discapacidad_cf;?>" ' +
          'onclick="window.open(this.href, \'_blank\', \'width=1200,height=800,scrollbars=YES,top=50,left=100\'); return false;">' +
          'Ver ubicación de las personas con esta discapacidad &raquo;</a>';
      }
    }
    layer.bindPopup(html);
  }
}).addTo(map);

// Etiquetas de municipio (capa propia, no interceptan el cursor)
map.createPane('etiquetas');
map.getPane('etiquetas').style.zIndex = 450;
map.getPane('etiquetas').style.pointerEvents = 'none';
var capaEtq = L.layerGroup().addTo(map);

// Centroide del anillo exterior de la parte de mayor área (evita islas pequeñas en MultiPolygon)
function puntoEtiqueta(geom) {
  var partes = geom.type === 'MultiPolygon' ? geom.coordinates : [geom.coordinates];
  var mejor = null;
  partes.forEach(function (p) {
    var r = p[0], a = 0, cx = 0, cy = 0;
    for (var i = 0, j = r.length - 1; i < r.length; j = i++) {
      var f = r[j][0] * r[i][1] - r[i][0] * r[j][1];
      a += f; cx += (r[j][0] + r[i][0]) * f; cy += (r[j][1] + r[i][1]) * f;
    }
    if (a !== 0 && (!mejor || Math.abs(a) > mejor.a)) mejor = { a: Math.abs(a), lat: cy / (3 * a), lng: cx / (3 * a) };
  });
  return mejor ? L.latLng(mejor.lat, mejor.lng) : null;
}

function dibujarEtiquetas() {
  capaEtq.clearLayers();
  var modo = document.getElementById('modo_etq').value;
  if (modo === 'ninguna') return;
  var hechos = {};
  var fs = parseFloat(map.getContainer().style.getPropertyValue('--fs-etq')) || 9;
  capa.eachLayer(function (l) {
    var c = cod(l.feature), d = datos[c];
    if (!d || hechos[c]) return;                       // sin datos o ya etiquetado
    if (depSel && d.cdep !== depSel) return;
    hechos[c] = true;
    var usarNombre = modo === 'nombre';
    if (modo === 'auto') {
      // ¿Cabe "NOMBRE / porcentaje" dentro del recuadro del municipio a este zoom?
      var b = l.getBounds();
      var p1 = map.latLngToContainerPoint(b.getNorthWest()), p2 = map.latLngToContainerPoint(b.getSouthEast());
      var anchoTxt = d.mun.length * fs * 0.62, altoTxt = fs * 2.3;
      usarNombre = anchoTxt < Math.abs(p2.x - p1.x) * 0.75 && altoTxt < Math.abs(p2.y - p1.y) * 0.5;
    }
    var txt = usarNombre ? d.mun + '<br><span>' + fmtPct(d.pct) + '</span>' : String(d.num);
    var pt = puntoEtiqueta(l.feature.geometry) || l.getCenter();
    L.marker(pt, {
      pane: 'etiquetas', interactive: false, keyboard: false,
      icon: L.divIcon({ className: 'etiqueta', html: '<div>' + txt + '</div>', iconSize: [0, 0] })
    }).addTo(capaEtq);
  });
}

// Tamaño de letra según zoom, para que las etiquetas no se monten a escala nacional
function ajustarLetra() {
  var z = map.getZoom();
  var fs = z < 5.75 ? 7 : z < 6.5 ? 8 : z < 7.25 ? 9 : z < 8 ? 10 : 12;
  map.getContainer().style.setProperty('--fs-etq', fs + 'px');
}
map.on('zoomend', function () { ajustarLetra(); dibujarEtiquetas(); });
document.getElementById('modo_etq').addEventListener('change', dibujarEtiquetas);

// Leyenda
var leyenda = L.control({ position: 'bottomright' });
leyenda.onAdd = function () {
  var div = L.DomUtil.create('div', 'leyenda');
  var html = '<b>% con la discapacidad</b><br><i style="background:' + COLOR_CERO + '"></i>Sin habitantes carpetizados<br>' +
    '<i style="background:' + COLOR_SIN_CASOS + '"></i>Sin casos<br>';
  for (var i = 0; i < cortes.length; i++) {
    var rango = cortes.length === 1 ? 'Con casos' : i === 0 ? 'Menos de ' + fmt(cortes[1]) + '%'
      : cortes[i + 1] ? fmt(cortes[i]) + '% a menos de ' + fmt(cortes[i + 1]) + '%' : fmt(cortes[i]) + '% o más';
    html += '<i style="background:' + colores[i] + '"></i>' + rango + '<br>';
  }
  div.innerHTML = html;
  return div;
};
leyenda.addTo(map);
L.control.scale({ imperial: false }).addTo(map);

// Municipios del sistema sin polígono en el GeoJSON
var conLimite = {};
municipios_simple.features.forEach(function (f) { if (!isNaN(cod(f))) conLimite[cod(f)] = true; });

// Tabla (vista accesible de los mismos datos, se filtra con el departamento)
var orden = { k: 'pct', asc: false };
function dibujarTabla() {
  var filas = [];
  for (var c in datos) {
    var d = datos[c];
    if (!depSel || d.cdep === depSel) filas.push(Object.assign({ cod: +c }, d));
  }
  filas.sort(function (a, b) {
    var x = a[orden.k], y = b[orden.k];
    var r = (typeof x === 'string') ? x.localeCompare(y) : x - y;
    return orden.asc ? r : -r;
  });
  var tc = 0, ti = 0, ts = 0, sin = [];
  document.querySelector('#tabla tbody').innerHTML = filas.map(function (d) {
    tc += d.cons; ti += d.int; ts += d.dis;
    if (!conLimite[d.cod]) sin.push(d.mun);
    return '<tr><td class="n">' + d.num + '</td><td>' + d.dep + '</td><td>' + d.mun + '</td><td class="n">' + fmt(d.cons) +
      '</td><td class="n">' + fmt(d.proc) + '</td><td class="n">' + d.eess + '</td><td class="n">' + fmt(d.int) +
      '</td><td class="n">' + fmt(d.dis) + '</td><td class="n">' + fmtPct(d.pct) + '</td></tr>';
  }).join('');
  document.getElementById('k_cons').textContent = fmt(tc);
  document.getElementById('k_int').textContent = fmt(ti);
  document.getElementById('k_dis').textContent = fmt(ts);
  document.getElementById('k_pct').textContent = fmtPct(porcentaje(ts, ti));
  document.getElementById('k_pct_txt').textContent = depSel
    ? 'Con la discapacidad en el departamento (nacional: ' + fmtPct(pctNacional) + ')' : 'Con la discapacidad a nivel nacional';
  document.getElementById('nota_sin_limite').textContent = sin.length
    ? 'Municipios sin límite en el mapa (aparecen solo en la tabla): ' + sin.join(', ') + '.' : '';
}
document.querySelectorAll('#tabla th').forEach(function (th) {
  th.addEventListener('click', function () {
    var k = th.getAttribute('data-k');
    orden = { k: k, asc: orden.k === k ? !orden.asc : (k === 'num' || k === 'dep' || k === 'mun') };
    dibujarTabla();
  });
});

document.getElementById('filtro_dep').addEventListener('change', function () {
  depSel = parseInt(this.value, 10);
  document.getElementById('titulo_nivel').textContent =
    depSel ? 'DEPARTAMENTO DE ' + this.options[this.selectedIndex].text : 'NIVEL NACIONAL';
  capa.setStyle(estilo);
  encuadrar();
  dibujarEtiquetas();
  dibujarTabla();
});

function limites() {
  if (!depSel) return capa.getBounds();
  var b = L.latLngBounds([]);
  capa.eachLayer(function (l) { if (Math.floor(cod(l.feature) / 10000) === depSel) b.extend(l.getBounds()); });
  return b.isValid() ? b : capa.getBounds();
}
function encuadrar() { map.fitBounds(limites(), { padding: [10, 10] }); }

// Impresión: mapa a tamaño de hoja horizontal (carta, márgenes de 1 cm), esperar el mapa base y luego imprimir
var tamPantalla = null;
document.getElementById('btn_imprimir').addEventListener('click', function () {
  var btn = this, el = document.getElementById('mapa');
  btn.disabled = true; btn.textContent = 'PREPARANDO...';
  tamPantalla = { w: el.style.width, h: el.style.height };
  el.style.width = '975px'; el.style.height = '620px';
  map.invalidateSize(false);
  encuadrar();
  ajustarLetra();
  dibujarEtiquetas();
  var hecho = false;
  function imprimir() {
    if (hecho) return; hecho = true;
    base.off('load', imprimir);
    setTimeout(function () { btn.disabled = false; btn.textContent = 'IMPRIMIR'; window.print(); }, 300);
  }
  base.on('load', imprimir);
  setTimeout(imprimir, 5000);   // por si algún mosaico no responde
});
window.addEventListener('afterprint', function () {
  if (!tamPantalla) return;
  var el = document.getElementById('mapa');
  el.style.width = tamPantalla.w; el.style.height = tamPantalla.h;
  tamPantalla = null;
  map.invalidateSize(false);
  encuadrar();
  ajustarLetra();
  dibujarEtiquetas();
});

encuadrar();
ajustarLetra();
dibujarEtiquetas();
dibujarTabla();
ocultarCarga();
</script>
</body>
</html>
