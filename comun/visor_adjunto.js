/**
 * VISOR Y SUBIDA DE ADJUNTOS (referencia / contrarreferencia). Ver comun/inc_visor_adjunto.php
 *
 * Visor (tarjetas):
 *   - Botón [data-va-ver="ID"]: muestra el visor ID dentro de la página (dice VER) y pasa a decir OCULTAR.
 *     El PDF se carga recién la primera vez que se pide. En celulares abre la ventana aparte
 *     (Chrome de Android no muestra PDF dentro de la página).
 *   - Botón [data-va-ventana]: abre el PDF en una VENTANA aparte (no en otra pestaña); si ya está abierta, la reutiliza.
 *
 * Subida (formularios): VisorAdjunto.subida('id_raiz') devuelve los métodos que usa el formulario:
 *   miniaturas(archivos, alQuitar), procesando(), listo(blob, paginas, limiteBytes), vacio(), error()
 */
(function () {
    'use strict';
    if (window.VisorAdjunto) { return; }

    function esCelular() { return window.innerWidth < 768; }

    function tamano(bytes) {
        if (bytes >= 1048576) { return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB'; }
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function abrirVentana(url, nombre) {
        if (!url) { return; }
        var ancho = Math.min(1000, (screen.availWidth || 1200) - 80);
        var alto  = (screen.availHeight || 900) - 100;
        var izq   = Math.max(0, Math.round(((screen.availWidth || 1200) - ancho) / 2));
        var id    = 'adjunto_' + String(nombre || 'pdf').replace(/[^A-Za-z0-9_]/g, '_');
        var w = window.open(url, id, 'popup=yes,width=' + ancho + ',height=' + alto + ',left=' + izq + ',top=30,scrollbars=yes,resizable=yes');
        if (w) { try { w.focus(); } catch (e) {} }
        else { window.open(url, '_blank'); }   // el navegador bloqueó la ventana: al menos abrirlo
    }

    function botonVer(btn, abierto) {
        var icono = btn.querySelector('i');
        var texto = btn.querySelector('span');
        btn.classList.toggle('va-abierto', abierto);
        btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        if (icono) { icono.className = abierto ? 'fas fa-eye-slash' : 'fas fa-eye'; }
        if (texto) { texto.textContent = abierto ? 'OCULTAR' : 'VER'; }
    }

    function cerrarVisor(visor) {
        if (!visor || visor.hidden) { return; }
        visor.hidden = true;
        var btn = document.querySelector('[data-va-ver="' + visor.id + '"]');
        if (btn) { botonVer(btn, false); }
    }

    document.addEventListener('click', function (e) {
        var ver = e.target.closest ? e.target.closest('[data-va-ver]') : null;
        if (ver) {
            e.preventDefault();
            e.stopPropagation();
            var visor = document.getElementById(ver.getAttribute('data-va-ver'));
            if (!visor) { return; }
            if (esCelular()) { abrirVentana(ver.getAttribute('data-va-url'), ver.getAttribute('data-va-nombre')); return; }
            if (!visor.hidden) { cerrarVisor(visor); return; }
            var marco = visor.querySelector('iframe');
            if (marco && !marco.getAttribute('src') && marco.getAttribute('data-src')) {
                marco.setAttribute('src', marco.getAttribute('data-src'));
            }
            visor.hidden = false;
            botonVer(ver, true);
            var tarjeta = visor.closest('.va-tarjeta') || visor;
            setTimeout(function () { tarjeta.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 30);
            return;
        }
        var ven = e.target.closest ? e.target.closest('[data-va-ventana]') : null;
        if (ven) {
            e.preventDefault();
            e.stopPropagation();
            abrirVentana(ven.getAttribute('data-va-url'), ven.getAttribute('data-va-nombre'));
        }
    });

    /* ---------------- Subida ---------------- */
    function subida(idRaiz) {
        var raiz = document.getElementById(idRaiz);
        if (!raiz) { return null; }
        var galeria  = raiz.querySelector('.va-grid');
        var barra    = raiz.querySelector('.va-barra');
        var barraTxt = raiz.querySelector('.va-barra-txt');
        var relleno  = raiz.querySelector('.va-lleno-barra');
        var estado   = raiz.querySelector('.va-barra-estado');
        var listo    = raiz.querySelector('.va-listo');
        var visor    = listo ? listo.querySelector('.va-visor') : null;
        var marco    = visor ? visor.querySelector('iframe') : null;
        var meta     = listo ? listo.querySelector('.va-meta') : null;
        var botones  = listo ? listo.querySelectorAll('[data-va-url]') : [];
        var contador = document.querySelector('[data-va-contador="' + idRaiz + '"]');
        var urlsMini = [];
        var urlPdf   = '';
        var cantidad = 0;

        function liberarMinis() { urlsMini.forEach(function (u) { URL.revokeObjectURL(u); }); urlsMini = []; }
        function ponerContador(n) {
            if (contador) { contador.textContent = n > 0 ? (n + (n === 1 ? ' archivo' : ' archivos')) : 'Opcional'; }
        }
        function ponerEstado(clase, html) { if (estado) { estado.className = 'va-barra-estado ' + clase; estado.innerHTML = html; } }

        return {
            miniaturas: function (archivos, alQuitar) {
                liberarMinis();
                galeria.innerHTML = '';
                cantidad = archivos.length;
                archivos.forEach(function (adj, i) {
                    var th = document.createElement('div');
                    th.className = 'va-th';
                    var img = document.createElement('div');
                    img.className = 'va-th-img';
                    if (adj.tipo === 'png' || adj.tipo === 'jpg') {
                        var u = URL.createObjectURL(adj.file);
                        urlsMini.push(u);
                        var im = document.createElement('img');
                        im.src = u;
                        im.alt = '';
                        img.appendChild(im);
                    } else {
                        img.className += ' va-th-pdf';
                        img.innerHTML = '<i class="fas fa-file-pdf"></i>';
                    }
                    var ord = document.createElement('span');
                    ord.className = 'va-th-ord';
                    ord.textContent = String(i + 1);
                    ord.title = 'Orden en el PDF';
                    var x = document.createElement('button');
                    x.type = 'button';
                    x.className = 'va-th-x';
                    x.title = 'Quitar este archivo';
                    x.innerHTML = '<i class="fas fa-times"></i>';
                    x.onclick = function (ev) { ev.stopPropagation(); alQuitar(i); };
                    var n = document.createElement('div');
                    n.className = 'va-th-n';
                    n.textContent = adj.file.name;
                    n.title = adj.file.name;
                    var s = document.createElement('div');
                    s.className = 'va-th-s';
                    s.textContent = tamano(adj.file.size);
                    th.appendChild(ord); th.appendChild(x); th.appendChild(img); th.appendChild(n); th.appendChild(s);
                    galeria.appendChild(th);
                });
                ponerContador(cantidad);
            },
            procesando: function () {
                raiz.classList.add('va-con-archivos');
                if (barra) { barra.hidden = false; barra.classList.remove('va-excede'); }
                ponerEstado('va-estado-proc', '<i class="fas fa-spinner fa-spin"></i> Preparando el PDF...');
            },
            listo: function (blob, paginas, limite) {
                if (urlPdf) { URL.revokeObjectURL(urlPdf); }
                urlPdf = URL.createObjectURL(blob);
                if (marco) {
                    marco.setAttribute('data-src', urlPdf);
                    if (visor && !visor.hidden) { marco.setAttribute('src', urlPdf); } else { marco.removeAttribute('src'); }
                }
                Array.prototype.forEach.call(botones, function (b) { b.setAttribute('data-va-url', urlPdf); });
                if (meta) {
                    meta.innerHTML = (paginas > 0 ? '<span><i class="far fa-copy"></i> ' + paginas + (paginas === 1 ? ' página' : ' páginas') + '</span>' : '')
                                   + '<span><i class="fas fa-weight-hanging"></i> ' + tamano(blob.size) + '</span>';
                }
                var excede = limite > 0 && blob.size > limite;
                if (barra) {
                    barra.hidden = false;
                    barra.classList.toggle('va-excede', excede);
                    if (barraTxt) { barraTxt.textContent = tamano(blob.size) + ' de ' + tamano(limite); }
                    if (relleno) { relleno.style.width = (limite > 0 ? Math.min(100, Math.max(2, blob.size * 100 / limite)) : 0) + '%'; }
                }
                ponerEstado(excede ? 'va-estado-mal' : 'va-estado-ok',
                    excede ? '<i class="fas fa-exclamation-triangle"></i> Supera el límite: quite algún archivo'
                           : '<i class="fas fa-check-circle"></i> Dentro del límite');
                if (listo) { listo.hidden = false; }
            },
            error: function () {
                if (listo) { listo.hidden = true; }
                cerrarVisor(visor);
                ponerEstado('va-estado-mal', '<i class="fas fa-exclamation-triangle"></i> No se pudo preparar el PDF');
            },
            vacio: function () {
                liberarMinis();
                galeria.innerHTML = '';
                cantidad = 0;
                raiz.classList.remove('va-con-archivos');
                if (barra) { barra.hidden = true; }
                cerrarVisor(visor);
                if (listo) { listo.hidden = true; }
                if (marco) { marco.removeAttribute('src'); marco.removeAttribute('data-src'); }
                if (urlPdf) { URL.revokeObjectURL(urlPdf); urlPdf = ''; }
                ponerContador(0);
            }
        };
    }

    window.VisorAdjunto = { abrirVentana: abrirVentana, subida: subida };
})();
