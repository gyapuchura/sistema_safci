/**
 * Capas base SATÉLITE (Esri World Imagery) y MAPA (OpenStreetMap) con zoom máximo según la imagen satelital
 * realmente disponible en el lugar que se está viendo.
 * Esri no tiene la misma resolución en todo el país (ej. El Alto hasta 19, Oruro y Baures hasta 17); su servicio
 * "tilemap" indica si existe imagen real de un mosaico en cada nivel. Así nunca se muestran mosaicos grises
 * de "Map data not yet available".
 *
 * Uso:  var capas = SatelitalSAFCI.capas();                       // { satelite, mapa }
 *       var map = L.map('id', { layers: [capas.satelite], maxZoom: 21, ... });
 *       ... (agregar MarkerCluster aquí si se usa: arma sus niveles con el maxZoom del mapa al agregarse)
 *       SatelitalSAFCI.activar(map, capas);                       // control de capas + zoom máximo dinámico
 *       SatelitalSAFCI.nivelMaximo(latlng).then(function (z) { ... });   // nivel máximo con imagen en un punto
 */
var SatelitalSAFCI = (function () {
  var ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer';
  var ZOOM_MAX_MAPA = 19, ZOOM_SAT_DEFECTO = 17, NIVELES = [15, 16, 17, 18, 19, 20, 21];
  var cache = {};

  function mosaico(lat, lng, z) {
    var n = Math.pow(2, z), r = lat * Math.PI / 180;
    return { x: Math.floor((lng + 180) / 360 * n),
             y: Math.floor((1 - Math.log(Math.tan(r) + 1 / Math.cos(r)) / Math.PI) / 2 * n) };
  }

  // Promesa con el último nivel continuo (desde 15) que tiene imagen real; una consulta por zona de ~2 km
  function nivelMaximo(c) {
    c = L.latLng(c);
    var k = mosaico(c.lat, c.lng, 14); k = k.x + '_' + k.y;
    if (cache[k]) return cache[k];
    cache[k] = Promise.all(NIVELES.map(function (z) {
      var t = mosaico(c.lat, c.lng, z);
      return fetch(ESRI + '/tilemap/' + z + '/' + t.y + '/' + t.x + '/1/1')
        .then(function (r) { return r.json(); })
        .then(function (j) { return j.data && j.data[0] === 1; })
        .catch(function () { return null; });
    })).then(function (hay) {
      if (hay.every(function (h) { return h === null; })) { delete cache[k]; return ZOOM_SAT_DEFECTO; }  // sin respuesta
      var max = NIVELES[0];
      for (var i = 0; i < hay.length && hay[i]; i++) max = NIVELES[i];
      return max;
    });
    return cache[k];
  }

  function capas() {
    return {
      satelite: L.tileLayer(ESRI + '/tile/{z}/{y}/{x}', { maxZoom: 21, attribution: '&copy; Esri' }),
      mapa: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: ZOOM_MAX_MAPA, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' })
    };
  }

  function activar(map, c) {
    L.control.layers({ 'SATÉLITE': c.satelite, 'MAPA': c.mapa }).addTo(map);
    var pedido = 0;
    function ajustar() {
      if (!map.hasLayer(c.satelite)) { map.setMaxZoom(ZOOM_MAX_MAPA); return; }
      var n = ++pedido;
      nivelMaximo(map.getCenter()).then(function (z) {
        if (n === pedido && map.hasLayer(c.satelite)) map.setMaxZoom(z);   // si se pasó, Leaflet reajusta el zoom
      });
    }
    map.setMaxZoom(map.hasLayer(c.satelite) ? ZOOM_SAT_DEFECTO : ZOOM_MAX_MAPA);  // hasta conocer la imagen disponible
    map.on('moveend baselayerchange', ajustar);
    ajustar();
  }

  return { capas: capas, activar: activar, nivelMaximo: nivelMaximo, ZOOM_SAT_DEFECTO: ZOOM_SAT_DEFECTO };
})();
