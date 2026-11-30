<?php
/**
 * Botón universal "subir al inicio".
 * Uso: include antes de </body>:  <?php include(__DIR__ . "/../comun/boton_subir.php"); ?>  (ajustar la ruta)
 * - Aparece al bajar en la página y sube suavemente al inicio.
 * - No depende de la plantilla ni de jQuery; si la página ya tiene el botón de la plantilla (.scroll-to-top), lo oculta.
 * - Incluirlo dos veces no duplica el botón.
 */
if (defined('BOTON_SUBIR_INCLUIDO')) {
    return;
}
define('BOTON_SUBIR_INCLUIDO', true);
?>
<style>
    .scroll-to-top { display: none !important; }
    #btn-subir-inicio {
        position: fixed; right: 20px; bottom: 20px; z-index: 1040;
        width: 46px; height: 46px; border: 0; border-radius: 50%;
        background: #4e73df; color: #fff; box-shadow: 0 .15rem 1rem rgba(58,59,69,.25);
        display: flex; align-items: center; justify-content: center; cursor: pointer;
        opacity: 0; visibility: hidden; transform: translateY(10px);
        transition: opacity .2s, transform .2s, visibility .2s, background-color .15s;
    }
    #btn-subir-inicio.visible { opacity: .9; visibility: visible; transform: none; }
    #btn-subir-inicio:hover, #btn-subir-inicio:focus { opacity: 1; background: #2e59d9; outline: none; }
    #btn-subir-inicio:focus-visible { box-shadow: 0 0 0 .2rem rgba(78,115,223,.5); }
    @media print { #btn-subir-inicio { display: none !important; } }
</style>
<button type="button" id="btn-subir-inicio" title="Subir al inicio" aria-label="Subir al inicio">
    <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M12 4l-8 8h5v8h6v-8h5z"/>
    </svg>
</button>
<script>
(function () {
    var b = document.getElementById('btn-subir-inicio');
    if (!b) { return; }
    // En algunas pantallas de la plantilla no se desplaza la ventana sino un contenedor interno:
    // se escucha el desplazamiento de cualquier elemento (fase de captura) y se recuerda cuál se movió.
    var desplazado = null;
    function posicion(el) {
        if (!el || el === document || el === window) {
            return window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
        }
        return el.scrollTop || 0;
    }
    function revisar(e) {
        var el = e && e.target && e.target !== document ? e.target : null;
        if (el && el.nodeType === 1 && el.scrollHeight > el.clientHeight + 300 && !el.closest('#rr-panel')) {
            desplazado = el;   // contenedor interno con desplazamiento propio (no el panel lateral de la referencia)
        }
        var y = Math.max(posicion(null), desplazado ? posicion(desplazado) : 0);
        b.classList.toggle('visible', y > 300);
    }
    document.addEventListener('scroll', revisar, { passive: true, capture: true });
    window.addEventListener('scroll', revisar, { passive: true });
    revisar();
    b.addEventListener('click', function () {
        var destinos = [window, document.scrollingElement || document.documentElement];
        if (desplazado) { destinos.push(desplazado); }
        destinos.forEach(function (d) {
            try { d.scrollTo({ top: 0, behavior: 'smooth' }); } catch (e) { if (d === window) { window.scrollTo(0, 0); } else { d.scrollTop = 0; } }
        });
    });
})();
</script>
