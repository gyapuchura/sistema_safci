/**
 * MarkerCluster de familias pintado según el RIESGO QUE PREDOMINA en cada grupo
 * (por defecto el plugin pinta verde/amarillo/naranja según la CANTIDAD, lo que se confundía con el riesgo).
 * - Color del grupo = riesgo con más familias; en empate, el riesgo más alto.
 * - Anillo rojo si el grupo contiene al menos una familia de riesgo alto aunque no predomine.
 * - Al pasar el cursor, el título muestra el desglose.
 * Cada marcador debe llevar options.riesgo: 0 = sin evaluación, 1 = bajo, 2 = mediano, 3 = alto.
 * Requiere Leaflet y leaflet.markercluster.  Uso: var grupo = clusterRiesgo({ maxClusterRadius: 60 });
 */
var clusterRiesgo = (function () {
  var COLOR = ['#9e9e9e', '#4e8f1c', '#f2c200', '#d32f2f'];   // sin evaluación, bajo, mediano, alto (como las casas)
  var TEXTO = ['#fff', '#fff', '#3a2f00', '#fff'];
  var NOMBRE = ['sin evaluación', 'bajo', 'mediano', 'alto'];

  var css = document.createElement('style');
  css.textContent =
    '.cluster-riesgo { background: none; }' +
    '.cluster-riesgo div { width: 100%; height: 100%; border-radius: 50%; display: flex; align-items: center; justify-content: center;' +
    ' font: bold 12px Arial, sans-serif; border: 3px solid rgba(255,255,255,.85); box-shadow: 0 1px 4px rgba(0,0,0,.6); box-sizing: border-box; }' +
    '.cluster-riesgo.con-alto div { border-color: #d32f2f; box-shadow: 0 0 0 2px #fff, 0 1px 5px rgba(0,0,0,.7); }';
  document.head.appendChild(css);

  function icono(cluster) {
    var n = [0, 0, 0, 0];
    cluster.getAllChildMarkers().forEach(function (m) { n[m.options.riesgo || 0]++; });
    var pred = 0;
    for (var r = 1; r < 4; r++) if (n[r] >= n[pred]) pred = r;      // empate -> el riesgo más alto
    var total = cluster.getChildCount();
    var lado = total < 10 ? 30 : total < 100 ? 36 : total < 1000 ? 42 : 48;
    var titulo = [3, 2, 1, 0].filter(function (r) { return n[r]; })
      .map(function (r) { return n[r] + ' ' + NOMBRE[r]; }).join(', ');
    return L.divIcon({
      className: 'cluster-riesgo' + (n[3] > 0 && pred !== 3 ? ' con-alto' : ''),
      iconSize: [lado, lado],
      html: '<div style="background:' + COLOR[pred] + ';color:' + TEXTO[pred] + '" title="Riesgo: ' + titulo + '">' +
            total.toLocaleString('es-BO') + '</div>'
    });
  }

  var fn = function (opciones) {
    return L.markerClusterGroup(L.extend({ chunkedLoading: true, iconCreateFunction: icono }, opciones || {}));
  };

  /**
   * Variante de un solo color para mapas de integrantes (factor de riesgo, morbilidad...):
   * el número del grupo es la SUMA de options.n de sus marcadores (integrantes), no la cantidad de casas.
   * Uso: var grupo = clusterRiesgo.conteo('#f57c00', '#fff', { maxClusterRadius: 60 });
   */
  fn.conteo = function (color, texto, opciones) {
    return L.markerClusterGroup(L.extend({ chunkedLoading: true, iconCreateFunction: function (cluster) {
      var total = 0, casas = 0;
      cluster.getAllChildMarkers().forEach(function (m) { total += m.options.n || 1; casas++; });
      var lado = total < 10 ? 30 : total < 100 ? 36 : total < 1000 ? 42 : 48;
      return L.divIcon({ className: 'cluster-riesgo', iconSize: [lado, lado],
        html: '<div style="background:' + color + ';color:' + texto + '" title="' + total + ' integrante(s) en ' + casas + ' familia(s)">' +
              total.toLocaleString('es-BO') + '</div>' });
    } }, opciones || {}));
  };
  return fn;
})();
