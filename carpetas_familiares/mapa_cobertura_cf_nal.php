<?php include('../cabf.php');?>
<?php include("../inc.config.php");
/**
 * Mapa nacional de cobertura de carpetización por municipio (coropletas).
 * Una sola consulta agregada; los límites vienen de js/municipios_simple.js
 * (versión simplificada de js/municipios.js) y se cruzan por código INE:
 * municipios.cod_municipio = c_ut del GeoJSON (sin ceros a la izquierda).
 */
mysqli_set_charset($link, 'utf8mb4');
date_default_timezone_set('America/La_Paz');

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

$datos = array();
$departamentos = array();
$tot_cons = 0; $tot_proc = 0; $tot_int = 0; $mun_con_cf = 0;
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
        'proc' => $proc,
        'eess' => (int)$row['eess']
    );
    $departamentos[(int)$row['cod_dep']] = $row['departamento'];
    $tot_cons += $cons;
    $tot_proc += $proc;
    $tot_int += $datos[$cod]['int'];
    if ($cons > 0) { $mun_con_cf++; }
}
ksort($departamentos);
$json_flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>COBERTURA DE CARPETIZACIÓN - NIVEL NACIONAL</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <style>
    body { font-family: "Nunito", Arial, sans-serif; margin: 12px; color: #2b2b2b; }
    h2 { margin: 0 0 10px; font-size: 20px; }
    .barra { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 10px; }
    .kpi { border-left: 4px solid #2370cd; padding: 4px 10px; background: #f7f9fc; }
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
    th { background: #2370cd; color: #fff; cursor: pointer; position: sticky; top: 0; }
    td.n { text-align: right; }
    .nota { font-size: 12px; color: #666; margin-top: 6px; }
    .btn-imp { padding: 7px 14px; font-size: 14px; background: #2370cd; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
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
      #mapa { box-shadow: none; border: 1px solid #999; page-break-after: always; break-after: page; }
      table { font-size: 9px; margin-top: 0; }
      th, td { padding: 2px 4px; }
      th { position: static; }
      thead { display: table-header-group; }
      tr { page-break-inside: avoid; break-inside: avoid; }
    }
  </style>
</head>
<body>

<h2>COBERTURA DE CARPETIZACIÓN FAMILIAR POR MUNICIPIO - <span id="titulo_nivel">NIVEL NACIONAL</span>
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
      <option value="nombre">Nombre y cantidad</option>
      <option value="numero">Número (ver cuadro)</option>
      <option value="ninguna" selected>Sin etiquetas</option>
    </select>
  </label>
  <button type="button" class="btn-imp no-print" id="btn_imprimir">IMPRIMIR</button>
  <div class="kpi"><b id="k_cons"><?php echo number_format($tot_cons, 0, ',', '.');?></b><span>Carpetas consolidadas</span></div>
  <div class="kpi"><b id="k_proc"><?php echo number_format($tot_proc, 0, ',', '.');?></b><span>Carpetas en proceso</span></div>
  <div class="kpi"><b id="k_int"><?php echo number_format($tot_int, 0, ',', '.');?></b><span>Habitantes carpetizados</span></div>
  <div class="kpi"><b id="k_mun"><?php echo $mun_con_cf;?></b><span>Municipios con carpetas</span></div>
</div>

<div id="mapa"></div>
<div class="nota no-print">Clic en un municipio para ver el detalle y abrir el mapa de ubicación de sus familias. Solo se cuentan carpetas consolidadas para el color.</div>

<table id="tabla">
  <thead>
    <tr><th data-k="num">Nº</th><th data-k="dep">Departamento</th><th data-k="mun">Municipio</th><th data-k="cons">Consolidadas</th><th data-k="proc">En proceso</th><th data-k="eess">Establecimientos</th><th data-k="int">Habitantes carpetizados</th></tr>
  </thead>
  <tbody></tbody>
</table>
<div class="nota" id="nota_sin_limite"></div>

<script type="text/javascript" src="../js/municipios_simple.js"></script>
<script>
var datos = <?php echo json_encode((object)$datos, $json_flags);?>;

// Rangos de carpetas consolidadas y rampa azul de un solo tono (claro -> oscuro)
var cortes  = [1, 251, 501, 1001, 2001, 5001];
var colores = ['#b6d5f8', '#84b9f3', '#519ced', '#257de0', '#1b64be', '#0e3d7e'];
var COLOR_CERO = '#e6e6e6', COLOR_AGUA = '#cfe8f3';

function color(n) {
  if (!n) return COLOR_CERO;
  for (var i = cortes.length - 1; i >= 0; i--) { if (n >= cortes[i]) return colores[i]; }
  return COLOR_CERO;
}
function fmt(n) { return Number(n).toLocaleString('es-BO'); }
function cod(f) { return parseInt(f.properties.c_ut, 10); }   // NaN para Lago / Salar
function dato(f) { return datos[cod(f)] || null; }

var depSel = 0;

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
    fillColor: color(d ? d.cons : 0),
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
    'Consolidadas: <b>' + fmt(d.cons) + '</b><br>En proceso: ' + fmt(d.proc) + '<br>Establecimientos: ' + d.eess;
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
        '<br>Carpetas consolidadas: <b>' + fmt(d.cons) + '</b>' +
        '<br>Integrantes carpetizados: <b>' + fmt(d.int) + '</b>' +
        '<br>Carpetas en proceso: ' + fmt(d.proc) +
        '<br>Establecimientos con carpetas: ' + d.eess;
      if (d.cons > 0) {
        html += '<br><br><a href="ubicacion_familias_municipio.php?idmunicipio=' + d.id + '" ' +
          'onclick="window.open(this.href, \'_blank\', \'width=1200,height=800,scrollbars=YES,top=50,left=100\'); return false;">' +
          'Ver ubicación de las familias &raquo;</a>';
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
      // ¿Cabe "NOMBRE / cantidad" dentro del recuadro del municipio a este zoom?
      var b = l.getBounds();
      var p1 = map.latLngToContainerPoint(b.getNorthWest()), p2 = map.latLngToContainerPoint(b.getSouthEast());
      var anchoTxt = d.mun.length * fs * 0.62, altoTxt = fs * 2.3;
      usarNombre = anchoTxt < Math.abs(p2.x - p1.x) * 0.75 && altoTxt < Math.abs(p2.y - p1.y) * 0.5;
    }
    var txt = usarNombre ? d.mun + '<br><span>' + fmt(d.cons) + '</span>' : String(d.num);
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
  var html = '<b>Carpetas consolidadas</b><br><i style="background:' + COLOR_CERO + '"></i>Sin carpetas<br>';
  for (var i = 0; i < cortes.length; i++) {
    var hasta = cortes[i + 1] ? ' – ' + fmt(cortes[i + 1] - 1) : ' o más';
    html += '<i style="background:' + colores[i] + '"></i>' + fmt(cortes[i]) + hasta + '<br>';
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
var orden = { k: 'cons', asc: false };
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
  var tc = 0, tp = 0, ti = 0, tm = 0, sin = [];
  document.querySelector('#tabla tbody').innerHTML = filas.map(function (d) {
    tc += d.cons; tp += d.proc; ti += d.int; if (d.cons > 0) tm++;
    if (!conLimite[d.cod]) sin.push(d.mun);
    return '<tr><td class="n">' + d.num + '</td><td>' + d.dep + '</td><td>' + d.mun + '</td><td class="n">' + fmt(d.cons) +
      '</td><td class="n">' + fmt(d.proc) + '</td><td class="n">' + d.eess + '</td><td class="n">' + fmt(d.int) + '</td></tr>';
  }).join('');
  document.getElementById('k_cons').textContent = fmt(tc);
  document.getElementById('k_proc').textContent = fmt(tp);
  document.getElementById('k_int').textContent = fmt(ti);
  document.getElementById('k_mun').textContent = tm;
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
</script>
</body>
</html>
