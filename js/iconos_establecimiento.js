/**
 * Ícono Leaflet del establecimiento de salud según establecimiento_salud.idtipo_establecimiento
 * (misma correspondencia que el switch de los mapas originales). Requiere Leaflet.
 * Uso: L.marker(latlng, { icon: iconoEstablecimiento(idtipo) })
 */
var iconoEstablecimiento = (function () {
  var RUTA = '../sala_situacional/marcadores/';
  var POR_TIPO = {
    3: 'marcador_violeta.png',       // centro de salud ambulatorio
    4: 'marcador_verde.png',         // centro de salud con internación
    5: 'marcador_azul.png',          // centro de salud integral
    10: 'marcador_rojo_bl.png',      // consultorio vecinal
    11: 'eess_blanco_celeste.png',   // hospital general
    12: 'hospital_rojo.png',         // hospital de segundo nivel
    18: 'marcador_amarillo.png'      // puesto de salud
  };
  var OTRO = 'cruz_roja_blanco.png'; // otro tipo de establecimiento
  var cache = {};
  return function (idtipo) {
    var archivo = POR_TIPO[idtipo] || OTRO;
    if (!cache[archivo]) {
      cache[archivo] = L.icon({ iconUrl: RUTA + archivo, iconSize: [35, 35], iconAnchor: [15, 40],
        shadowUrl: RUTA + 'icono_sombra.png', shadowSize: [35, 50], shadowAnchor: [0, 55], popupAnchor: [0, -40] });
    }
    return cache[archivo];
  };
})();
