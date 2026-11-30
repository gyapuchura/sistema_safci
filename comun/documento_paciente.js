/*
 * Ventana de documentos del paciente (comun/documento_paciente.php). Datos en window.PDV.
 *   - Pestañas CI / SEGURO, visor propio con pdf.js (zoom), descargar, imprimir a tamaño real, historial.
 *   - Pantallas de una referencia: versión enviada y, si hay una más nueva, "Ver juntas" (por defecto).
 *   - Primer nivel: anexar / actualizar con verificación automática (documento_paciente_lector.js).
 */
(function () {
    'use strict';
    var D = window.PDV;
    var LECTOR = window.PDLector || null;
    if (window.pdfjsLib) { window.pdfjsLib.GlobalWorkerOptions.workerSrc = '../vendor/pdfjs/pdf.worker.min.js'; }

    var S = { tab: D.tab, vista: null, seleccion: null, zoom: 1, anexando: false, cache: {}, anexo: null };
    var $ = function (id) { return document.getElementById(id); };

    var VERIF = {
        COINCIDE:    { icono: 'fa-check-circle', titulo: 'Verificado: coincide', modal: 'Los datos coinciden con el paciente' },
        ADVERTENCIA: { icono: 'fa-exclamation-triangle', titulo: 'Con advertencias', modal: 'Revise el documento' },
        MANUSCRITO:  { icono: 'fa-pen-fancy', titulo: 'Formulario manuscrito', modal: 'Formulario llenado a mano' },
        NO_LEIDO:    { icono: 'fa-question-circle', titulo: 'No verificado', modal: 'No se pudo leer el documento' }
    };
    var ICONO_CHECK = { ok: 'fa-check', warn: 'fa-exclamation-triangle', na: 'fa-minus', info: 'fa-info-circle' };

    function esc(t) {
        return String(t === null || t === undefined ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function tamano(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
    function tipoInfo() { return D.tipos[S.tab]; }
    function porId(id) {
        var h = tipoInfo().historial;
        for (var i = 0; i < h.length; i++) { if (h[i].id === id) { return h[i]; } }
        return null;
    }
    function hayComparacion() { return !!D.corte && tipoInfo().nuevo; }

    function toast(msg, ms) {
        var t = $('pdv-toast');
        t.textContent = msg;
        t.classList.add('ver');
        clearTimeout(toast.t);
        toast.t = setTimeout(function () { t.classList.remove('ver'); }, ms || 3200);
    }
    function avisarOpener() {
        try {
            if (window.opener && !window.opener.closed) {
                window.opener.postMessage({ pd: 'actualizado', idnombre: D.paciente.idnombre, pendiente: !!D.pendiente }, window.location.origin);
            }
        } catch (e) { /* la pantalla de origen se cerró */ }
    }
    /** Recarga la ventana en la pestaña actual (en modo pendiente conserva los datos escritos del paciente). */
    function recargar(guardado) {
        var q = new URLSearchParams(window.location.search);
        q.set('tab', S.tab);
        q.delete('anexar');   // después de guardar se muestra el documento, no otra vez "Actualizar"
        if (guardado) { q.set('guardado', D.pendiente ? 'p' : '1'); } else { q.delete('guardado'); }
        window.location.replace(window.location.pathname + '?' + q.toString());
    }

    /* Recién guardado: aviso con el botón CERRAR (se quita de la dirección para que no reaparezca al recargar) */
    (function () {
        var q = new URLSearchParams(window.location.search);
        var g = q.get('guardado');
        if (!g) { return; }
        if (g === 'p') { $('pdv-guardado-texto').textContent = 'Documento anexado: se asociará al paciente al guardar la atención.'; }
        $('pdv-guardado-barra').hidden = false;
        q.delete('guardado');
        try { history.replaceState(null, '', window.location.pathname + '?' + q.toString()); } catch (e) { }
    })();
    function capa(id, ver) {
        $(id).hidden = !ver;
        var d = $(id).querySelector('.pdv-dialogo');
        if (ver && d) { d.style.transform = ''; d.dataset.x = '0'; d.dataset.y = '0'; }   // cada vez se abre centrada
    }

    /* Diálogos movibles: se arrastran desde su franja superior (resultado de CI y SEGURO, recorte) */
    (function () {
        var arr = null, pend = null;
        Array.prototype.forEach.call(document.querySelectorAll('.pdv-dialogo-cab'), function (c) { c.classList.add('movible'); c.title = 'Arrastre para mover la ventana'; });
        document.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || !e.target.closest) { return; }
            var cab = e.target.closest('.pdv-dialogo-cab');
            if (!cab || e.target.closest('.pdv-x')) { return; }
            var d = cab.closest('.pdv-dialogo');
            arr = { d: d, x0: e.clientX, y0: e.clientY, x: parseFloat(d.dataset.x || '0'), y: parseFloat(d.dataset.y || '0') };
            e.preventDefault();
        });
        document.addEventListener('mousemove', function (e) {
            if (!arr) { return; }
            var r = arr.d.getBoundingClientRect();
            // Sin sacar la franja de la pantalla (para poder volver a tomarla)
            var x = arr.x + e.clientX - arr.x0, y = arr.y + e.clientY - arr.y0;
            var dy = (r.top - (parseFloat(arr.d.dataset.y || '0'))) ;
            y = Math.max(-dy + 4, Math.min(window.innerHeight - dy - 50, y));
            arr.d.dataset.x = x; arr.d.dataset.y = y;
            if (!pend) { pend = requestAnimationFrame(function () { pend = null; if (arr) { arr.d.style.transform = 'translate(' + arr.d.dataset.x + 'px,' + arr.d.dataset.y + 'px)'; } }); }
        });
        document.addEventListener('mouseup', function () { arr = null; });
    })();
    document.addEventListener('click', function (e) {
        var c = e.target.closest ? e.target.closest('[data-cerrar]') : null;
        if (c) { cerrarCapa(c.getAttribute('data-cerrar')); }
    });
    function cerrarCapa(id) {
        capa(id, false);
        if (id === 'pdv-capa-recorte') { S.fuente = null; ESQ.activa = -1; $('pdv-lupa').hidden = true; }
    }

    /* ------------------------------------------------------------------ */
    /* Pestañas                                                            */
    /* ------------------------------------------------------------------ */
    function renderPestanas() {
        var html = '';
        Object.keys(D.tipos).forEach(function (t) {
            var info = D.tipos[t];
            html += '<button type="button" role="tab" class="pdv-pestana' + (t === S.tab ? ' activa' : '') + '" data-tab="' + t + '"'
                  + ' title="' + esc(info.nombre) + '">'
                  + '<span class="pdv-punto' + (info.vigente ? ' si' : '') + '"></span>' + t
                  + (info.nuevo && !info.visto ? '<span class="pdv-nuevo-punto" title="Versión nueva"></span>' : '')
                  + '</button>';
        });
        $('pdv-pestanas').innerHTML = html;
    }
    $('pdv-pestanas').addEventListener('click', function (e) {
        var b = e.target.closest('[data-tab]');
        if (b) { seleccionarTab(b.getAttribute('data-tab')); }
    });

    function seleccionarTab(t) {
        S.tab = t;
        S.seleccion = null;
        S.anexo = null;
        // Sin documento: directo a anexar. Desde el aviso de vencido (?anexar=1): directo a actualizar, solo al abrir
        S.anexando = D.editar && (!D.tipos[t].vigente || (D.anexar && !S.anexarHecho));
        S.anexarHecho = true;
        S.vista = hayComparacion() ? 'juntas' : null;
        render();
        var info = D.tipos[t];
        if (info.nuevo && !info.visto && info.vigente) { marcarVisto(t, info.vigente); }
    }

    function marcarVisto(t, id) {
        var fd = new FormData();
        fd.append('accion', 'visto'); fd.append('t', D.token); fd.append('id', id);
        fetch(D.api, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j && j.ok) { D.tipos[t].visto = true; renderPestanas(); avisarOpener(); }
            }).catch(function () { /* sin conexión: se volverá a marcar la próxima vez */ });
    }

    /* ------------------------------------------------------------------ */
    /* Render general                                                      */
    /* ------------------------------------------------------------------ */
    function documentosVisibles() {
        var info = tipoInfo();
        if (S.seleccion) { return [{ doc: porId(S.seleccion), titulo: 'Versión del historial' }]; }
        if (hayComparacion()) {
            var env = info.enviada ? porId(info.enviada) : null, act = porId(info.vigente);
            var colEnv = { doc: env, titulo: 'Enviada con la referencia', vacio: 'No se había anexado al enviar la referencia' };
            var colAct = { doc: act, titulo: 'Versión actual', actual: true };
            if (S.vista === 'enviada') { return [colEnv]; }
            if (S.vista === 'actual') { return [colAct]; }
            return [colEnv, colAct];
        }
        var vig = info.vigente ? porId(info.vigente) : (info.historial[0] || null);
        return vig ? [{ doc: vig }] : [];
    }

    function render() {
        renderPestanas();
        if (S.anexando) {
            renderBarraAnexar();
            renderAnexar();
            renderPanel([]);
            return;
        }
        var cols = documentosVisibles();
        renderBarra(cols);
        renderVisor(cols);
        renderPanel(cols);
    }

    function renderBarra(cols) {
        var b = $('pdv-barra'), izq = '', der = '';
        if (!cols.length) { b.innerHTML = ''; return; }
        if (S.seleccion) {
            izq = '<button type="button" class="pdv-boton pdv-sec" data-accion="volver"><i class="fas fa-arrow-left"></i> Volver a la versión vigente</button>';
        } else if (hayComparacion()) {
            izq = '<div class="pdv-segmento">'
                + ['juntas', 'enviada', 'actual'].map(function (v) {
                    var t = { juntas: 'Ver juntas', enviada: 'Solo enviada', actual: 'Solo actual' }[v];
                    return '<button type="button" data-vista="' + v + '" class="' + (S.vista === v ? 'activo' : '') + '">' + t + '</button>';
                }).join('') + '</div>';
        } else {
            izq = '<span class="pdv-sub">' + esc(tipoInfo().nombre) + '</span>';
        }
        der = '<div class="pdv-zoom"><button type="button" data-zoom="-1" title="Alejar"><i class="fas fa-search-minus"></i></button>'
            + '<span>' + Math.round(S.zoom * 100) + '%</span>'
            + '<button type="button" data-zoom="1" title="Acercar"><i class="fas fa-search-plus"></i></button></div>';
        b.innerHTML = '<div>' + izq + '</div>' + der;
    }

    $('pdv-barra').addEventListener('click', function (e) {
        var v = e.target.closest('[data-vista]'), z = e.target.closest('[data-zoom]'), a = e.target.closest('[data-accion]');
        if (v) { S.vista = v.getAttribute('data-vista'); render(); }
        if (z) {
            S.zoom = Math.max(0.5, Math.min(3, S.zoom + (z.getAttribute('data-zoom') === '1' ? 0.25 : -0.25)));
            render();
        }
        if (a && a.getAttribute('data-accion') === 'volver') { S.seleccion = null; render(); }
        if (a && a.getAttribute('data-accion') === 'cancelar-anexo') { S.anexando = false; S.anexo = null; render(); }
    });

    /* ------------------------------------------------------------------ */
    /* Visor (pdf.js)                                                      */
    /* ------------------------------------------------------------------ */
    function cargarPdf(doc) {
        if (!S.cache[doc.id]) {
            S.cache[doc.id] = window.pdfjsLib.getDocument({ url: doc.url, withCredentials: true }).promise;
        }
        return S.cache[doc.id];
    }

    function renderVisor(cols) {
        var v = $('pdv-visor');
        if (!cols.length) {
            var nombre = tipoInfo().nombre.toLowerCase();
            v.innerHTML = '<div class="pdv-vacio"><div class="icono"><i class="fas ' + (S.tab === 'CI' ? 'fa-id-card' : 'fa-file-medical') + '"></i></div>'
                + '<h2>Sin ' + esc(S.tab === 'CI' ? 'CI' : 'seguro') + ' anexado</h2>'
                + '<p>No se anexó el ' + esc(nombre) + ' de este paciente.</p>'
                + (D.editar ? '<button type="button" class="pdv-boton pdv-pri" data-accion="anexar"><i class="fas fa-paperclip"></i> Anexar ' + esc(S.tab) + '</button>' : '')
                + '</div>';
            return;
        }
        var dos = cols.length > 1;
        var html = '<div class="pdv-columnas' + (dos ? ' dos' : '') + '">';
        cols.forEach(function (c, i) {
            html += '<div class="pdv-columna">';
            if (c.titulo) {
                html += '<div class="pdv-columna-cab' + (c.actual ? ' actual' : '') + '"><span class="titulo">' + esc(c.titulo) + '</span>'
                      + '<span class="fecha">' + (c.doc ? esc(c.doc.fecha) : '') + (c.actual ? ' <span class="pdv-insignia nue">NUEVA</span>' : '')
                      + (c.doc && c.doc.vencido ? ' <span class="pdv-insignia ven">VENCIDO</span>' : '') + '</span></div>';
            }
            html += c.doc ? '<div class="pdv-paginas" id="pdv-pag-' + i + '"><div class="pdv-cargando">Cargando documento…</div></div>'
                          : '<div class="pdv-sin-version"><i class="fas fa-ban"></i><br>' + esc(c.vacio || 'Sin documento') + '</div>';
            html += '</div>';
        });
        v.innerHTML = html + '</div>';
        cols.forEach(function (c, i) { if (c.doc) { dibujar($('pdv-pag-' + i), c.doc); } });
    }

    function dibujar(caja, doc) {
        var turno = (caja.turno = (caja.turno || 0) + 1);
        cargarPdf(doc).then(function (pdf) {
            if (caja.turno !== turno) { return; }
            caja.innerHTML = '';
            var ancho = Math.max(280, caja.clientWidth - 8) * S.zoom;
            var dpr = window.devicePixelRatio || 1;
            var cadena = Promise.resolve();
            for (var n = 1; n <= pdf.numPages; n++) {
                (function (num) {
                    cadena = cadena.then(function () {
                        return pdf.getPage(num).then(function (pag) {
                            var base = pag.getViewport({ scale: 1 });
                            var escala = Math.min(ancho / base.width, 4);
                            var vp = pag.getViewport({ scale: escala * dpr });
                            var c = document.createElement('canvas');
                            c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
                            c.style.width = Math.floor(vp.width / dpr) + 'px';
                            caja.appendChild(c);
                            return pag.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
                        });
                    });
                })(n);
            }
            return cadena;
        }).catch(function () {
            caja.innerHTML = '<div class="pdv-sin-version"><i class="fas fa-exclamation-circle"></i><br>No se pudo mostrar el documento. '
                + '<a href="' + esc(doc.descarga) + '">Descárguelo</a> para verlo.</div>';
        });
    }

    var redimensionar;
    window.addEventListener('resize', function () {
        clearTimeout(redimensionar);
        redimensionar = setTimeout(function () { if (!S.anexando) { renderVisor(documentosVisibles()); } }, 250);
    });

    /* ------------------------------------------------------------------ */
    /* Panel derecho                                                       */
    /* ------------------------------------------------------------------ */
    function bloqueVerificacion(doc) {
        var v = VERIF[doc.verificacion] || VERIF.NO_LEIDO;
        var datos = doc.datos || {};
        var html = '<div class="pdv-estado ' + esc(doc.verificacion) + '"><i class="fas ' + v.icono + '"></i><div><strong>' + esc(v.titulo) + '</strong>'
                 + (datos.resumen ? '<span>' + esc(datos.resumen) + '</span>' : '') + '</div></div>';
        if (doc.advertencia) {
            html += '<div class="pdv-sub" style="margin-top:8px;"><i class="fas fa-user-check"></i> El médico revisó las advertencias y decidió guardarlo.</div>';
        }
        // La verificación se hizo el día que se subió. La vigencia se vuelve a calcular con la fecha ACTUAL del
        // documento (pudo corregirse después) y con la fecha de HOY.
        var estabaVigente = (datos.checks || []).some(function (c) { return c.titulo === 'Vigente'; });
        var checks = (datos.checks || []).filter(function (c) {
            return ['Vigente', 'Documento vencido', 'Vigencia indefinida'].indexOf(c.titulo) < 0;
        });
        if (doc.vencimiento) {
            checks.push(doc.vencido
                ? { estado: 'warn', titulo: 'Documento vencido', detalle: 'Venció el ' + doc.vencimiento + (estabaVigente ? ' (al subirlo estaba vigente)' : '') + '. No impide la atención.' }
                : { estado: 'ok', titulo: 'Vigente', detalle: 'Hasta el ' + doc.vencimiento });
        } else if (datos.datos && datos.datos.vencimiento === 'INDEFINIDO') {
            checks.push({ estado: 'ok', titulo: 'Vigencia indefinida', detalle: 'No vence' });
        }
        if (checks.length) {
            html += '<ul class="pdv-checks">' + checks.map(function (c) {
                return '<li class="' + esc(c.estado) + '"><i class="fas ' + (ICONO_CHECK[c.estado] || 'fa-minus') + '"></i><div>' + esc(c.titulo)
                     + (c.detalle ? '<div class="pdv-sub">' + esc(c.detalle) + '</div>' : '') + '</div></li>';
            }).join('') + '</ul>';
        }
        return html;
    }

    function bloqueDatos(doc) {
        var filas = [];
        if (doc.tipo === 'SEGURO') {
            filas.push(['Tipo', { SUS: 'Público (SUS)', CAJA: 'Seguridad social', OTRO: 'Otro seguro' }[doc.subtipo] || 'Seguro']);
            if (doc.institucion) { filas.push(['Institución', doc.institucion]); }
        }
        var indefinido = (doc.datos && doc.datos.datos && doc.datos.datos.vencimiento === 'INDEFINIDO')
                      || (!doc.vencimiento && doc.cambios && doc.cambios[0] && doc.cambios[0].nuevo === 'no vence');
        var textoVenc = doc.vencimiento ? doc.vencimiento + (doc.vencido ? ' (vencido)' : '') : (indefinido ? 'No vence' : 'Sin fecha');
        // Corregir el vencimiento: solo la versión vigente de un paciente registrado, desde pantallas que permiten anexar
        var corregible = D.editar && !D.pendiente && doc.vigente;
        var html = '<div class="pdv-dato"><span>Vencimiento</span><span class="' + (doc.vencido ? 'pdv-vencido' : '') + '">' + esc(textoVenc)
                 + (corregible ? ' <button type="button" class="pdv-link" data-corregir-venc="' + doc.id + '" title="Corregir la fecha de vencimiento (queda registrado)"><i class="fas fa-pen"></i></button>' : '')
                 + '</span></div>';
        if (doc.cambios && doc.cambios.length) {
            var c = doc.cambios[0];
            html += '<div class="pdv-cambio"><i class="fas fa-history"></i> Corregido por ' + esc(c.usuario || 'un usuario') + ' el ' + esc(c.fecha)
                  + ' (antes: ' + esc(c.anterior) + ')' + (doc.cambios.length > 1 ? ' · ' + doc.cambios.length + ' correcciones' : '') + '</div>';
        }
        html += '<div class="pdv-corregir-venc" id="pdv-corregir-' + doc.id + '" hidden>'
              + '<div class="pdv-venc"><input type="date" class="pdv-venc-fecha" value="' + esc(doc.vencimiento_iso || '') + '"' + (!doc.vencimiento ? ' disabled' : '') + '>'
              + '<label><input type="checkbox" class="pdv-venc-sin"' + (!doc.vencimiento ? ' checked' : '') + '> No vence</label></div>'
              + '<div class="pdv-venc-acciones"><button type="button" class="pdv-boton pdv-sec" data-cancelar-venc="' + doc.id + '">Cancelar</button>'
              + '<button type="button" class="pdv-boton pdv-pri" data-guardar-venc="' + doc.id + '"><i class="fas fa-save"></i> Guardar corrección</button></div>'
              + '<div class="pdv-sub">Queda registrado quién corrigió la fecha y cuál era la anterior.</div></div>';
        var filas = [];
        filas.push(['Subido', doc.fecha]);
        if (doc.usuario) { filas.push(['Por', doc.usuario]); }
        if (doc.establecimiento) { filas.push(['Establecimiento', doc.establecimiento]); }
        filas.push(['Origen', doc.origen === 'FOTOS' ? 'Fotos armadas en PDF' : 'PDF original']);
        if (doc.paginas) { filas.push(['Páginas', doc.paginas]); }
        if (doc.tamano) { filas.push(['Tamaño', tamano(doc.tamano)]); }
        var tipoFilas = [];
        if (doc.tipo === 'SEGURO') {
            tipoFilas.push(['Tipo', { SUS: 'Público (SUS)', CAJA: 'Seguridad social', OTRO: 'Otro seguro' }[doc.subtipo] || 'Seguro']);
            if (doc.institucion) { tipoFilas.push(['Institución', doc.institucion]); }
        }
        var fila = function (f) { return '<div class="pdv-dato"><span>' + esc(f[0]) + '</span><span>' + esc(f[1]) + '</span></div>'; };
        return tipoFilas.map(fila).join('') + html + filas.map(fila).join('');
    }

    /* ---------- Corregir el vencimiento de un documento ya guardado ---------- */
    document.addEventListener('click', function (e) {
        if (!e.target.closest) { return; }
        var abrirC = e.target.closest('[data-corregir-venc]'), cancelar = e.target.closest('[data-cancelar-venc]'), guardarC = e.target.closest('[data-guardar-venc]');
        if (abrirC) { var f = $('pdv-corregir-' + abrirC.getAttribute('data-corregir-venc')); f.hidden = !f.hidden; return; }
        if (cancelar) { $('pdv-corregir-' + cancelar.getAttribute('data-cancelar-venc')).hidden = true; return; }
        if (!guardarC) { return; }
        var id = guardarC.getAttribute('data-guardar-venc'), caja = $('pdv-corregir-' + id);
        var sin = caja.querySelector('.pdv-venc-sin').checked, fecha = caja.querySelector('.pdv-venc-fecha').value;
        if (!sin && !fecha) { toast('Escriba la fecha de vencimiento o marque "No vence".'); return; }
        guardarC.disabled = true;
        var fd = new FormData();
        fd.append('accion', 'vencimiento'); fd.append('t', D.token); fd.append('id', id); fd.append('fecha', sin ? '' : fecha);
        fetch(D.api, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.ok) { throw new Error(j.mensaje || 'No se pudo guardar.'); }
                toast(j.sin_cambios ? 'La fecha no cambió.' : 'Vencimiento corregido.');
                avisarOpener();   // los botones de la pantalla actualizan el aviso de vencido
                setTimeout(function () { recargar(); }, 500);
            })
            .catch(function (err) { guardarC.disabled = false; toast(err.message); });
    });
    document.addEventListener('change', function (e) {
        if (e.target.classList && e.target.classList.contains('pdv-venc-sin')) {
            e.target.closest('.pdv-corregir-venc').querySelector('.pdv-venc-fecha').disabled = e.target.checked;
        }
    });

    function renderPanel(cols) {
        var p = $('pdv-panel'), html = '';
        var info = tipoInfo();
        // Vencido: se avisa arriba; no impide nada (la atención y la referencia siguen igual)
        var vig = info.vigente ? porId(info.vigente) : null;
        if (vig && vig.vencido && !S.anexando) {
            html += '<div class="pdv-alerta-vencido"><i class="fas fa-exclamation-triangle"></i><div><strong>Documento vencido el ' + esc(vig.vencimiento) + '.</strong>'
                  + '<span>' + (D.editar ? 'Se recomienda pedir al paciente uno vigente y actualizarlo.' : 'Se recomienda que el establecimiento de origen lo actualice.')
                  + ' No impide la atención.</span>'
                  + (D.editar ? '<button type="button" class="pdv-boton pdv-adv" data-accion="anexar"><i class="fas fa-sync-alt"></i> Actualizar ahora</button>' : '')
                  + '</div></div>';
        }
        cols.filter(function (c) { return c.doc; }).forEach(function (c) {
            var d = c.doc;
            html += '<div class="pdv-tarjeta">' + (c.titulo ? '<h4>' + esc(c.titulo) + '</h4>' : '<h4>Verificación</h4>') + bloqueVerificacion(d) + '</div>';
            html += '<div class="pdv-tarjeta"><h4>Datos del documento</h4>' + bloqueDatos(d) + '</div>';
            html += '<div class="pdv-acciones">'
                  + '<a class="pdv-boton pdv-pri" href="' + esc(d.descarga) + '"><i class="fas fa-download"></i> Descargar PDF</a>'
                  + '<button type="button" class="pdv-boton" data-imprimir="' + d.id + '"><i class="fas fa-print"></i> Imprimir</button>'
                  + (d.qr ? '<a class="pdv-boton pdv-enlace" href="' + esc(d.qr) + '" target="_blank" rel="noopener noreferrer"><i class="fas fa-qrcode"></i> Verificar en SUS</a>' : '')
                  + '</div>';
        });
        if (D.editar && !S.anexando && info.vigente) {
            html += '<button type="button" class="pdv-boton pdv-sec" data-accion="anexar"><i class="fas fa-sync-alt"></i> Actualizar ' + esc(S.tab) + '</button>';
        }
        if (D.pendiente && !S.anexando && info.vigente) {
            html += '<button type="button" class="pdv-boton pdv-sec" data-accion="quitar"><i class="fas fa-trash-alt"></i> Quitar ' + esc(S.tab) + '</button>'
                  + '<div class="pdv-tarjeta"><h4>Pendiente</h4><div class="pdv-sub">El paciente todavía no está registrado. Este documento se asociará '
                  + 'cuando guarde la atención (si coinciden el CI y la fecha de nacimiento). Si no guarda la atención, se borra a las 6 horas.</div></div>';
        }
        if (info.historial.length && !D.pendiente) {
            html += '<div class="pdv-tarjeta"><h4>Historial</h4><ul class="pdv-historial">' + info.historial.map(function (h) {
                var sel = S.seleccion === h.id;
                return '<li class="' + (h.vigente ? 'vigente' : '') + (sel ? ' seleccion' : '') + '"><span class="bolita"></span>'
                     + '<button type="button" data-version="' + h.id + '"><span class="h-fecha">' + esc(h.fecha) + '</span>'
                     + (h.vigente ? '<span class="pdv-insignia vig">VIGENTE</span>' : '')
                     + (h.enviada ? '<span class="pdv-insignia env">ENVIADA</span>' : '')
                     + '<div class="h-sub">' + esc(h.usuario || '') + (h.establecimiento ? ' · ' + esc(h.establecimiento) : '') + '</div></button></li>';
            }).join('') + '</ul></div>';
        }
        if (!html) {
            html = '<div class="pdv-tarjeta"><h4>' + esc(info.nombre) + '</h4><div class="pdv-sub">'
                 + (S.anexando ? 'Al guardar, el sistema revisa que el documento corresponda al paciente.' : 'Sin documento anexado.') + '</div></div>';
        }
        p.innerHTML = html;
    }

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('[data-accion="anexar"]') : null;
        if (a) { S.anexando = true; S.anexo = null; S.seleccion = null; render(); return; }
        var qt = e.target.closest ? e.target.closest('[data-accion="quitar"]') : null;
        if (qt) { quitarPendiente(qt); return; }
        var v = e.target.closest ? e.target.closest('[data-version]') : null;
        if (v) { S.seleccion = parseInt(v.getAttribute('data-version'), 10); render(); return; }
        var im = e.target.closest ? e.target.closest('[data-imprimir]') : null;
        if (im) { imprimir(porId(parseInt(im.getAttribute('data-imprimir'), 10)), im); }
    });

    /* ------------------------------------------------------------------ */
    /* Imprimir a tamaño real                                              */
    /* ------------------------------------------------------------------ */
    function imprimir(doc, boton) {
        if (!doc) { return; }
        boton.disabled = true;
        var cont = $('pdv-impresion');
        cont.innerHTML = '';
        cargarPdf(doc).then(function (pdf) {
            var cadena = Promise.resolve(), tamPrimera = null;
            for (var n = 1; n <= pdf.numPages; n++) {
                (function (num) {
                    cadena = cadena.then(function () {
                        return pdf.getPage(num).then(function (pag) {
                            var base = pag.getViewport({ scale: 1 });
                            var vp = pag.getViewport({ scale: 2.5 });
                            var c = document.createElement('canvas');
                            c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
                            return pag.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise.then(function () {
                                var img = new Image();
                                img.src = c.toDataURL('image/jpeg', 0.92);
                                var mmW = base.width * 25.4 / 72, mmH = base.height * 25.4 / 72;
                                img.style.width = mmW + 'mm';
                                img.style.height = mmH + 'mm';
                                if (!tamPrimera) { tamPrimera = [mmW, mmH]; }
                                cont.appendChild(img);
                            });
                        });
                    });
                })(n);
            }
            return cadena.then(function () {
                var estilo = $('pdv-estilo-pagina') || document.head.appendChild(Object.assign(document.createElement('style'), { id: 'pdv-estilo-pagina' }));
                estilo.textContent = '@media print { @page { size: ' + tamPrimera[0].toFixed(1) + 'mm ' + tamPrimera[1].toFixed(1) + 'mm; margin: 0; } }';
                toast('Para el tamaño real, imprima con escala 100 % (no "Ajustar a la página").', 5000);
                setTimeout(function () { window.print(); }, 350);
            });
        }).catch(function () {
            toast('No se pudo preparar la impresión. Descargue el PDF e imprímalo.');
        }).then(function () { boton.disabled = false; });
    }
    window.addEventListener('afterprint', function () { $('pdv-impresion').innerHTML = ''; });

    /* ------------------------------------------------------------------ */
    /* Anexar / actualizar                                                 */
    /* ------------------------------------------------------------------ */
    function renderBarraAnexar() {
        var hay = !!tipoInfo().vigente;
        $('pdv-barra').innerHTML = '<div><strong>' + (hay ? 'Actualizar ' : 'Anexar ') + esc(S.tab === 'CI' ? 'CI' : 'seguro') + '</strong>'
            + (hay ? ' <span class="pdv-sub" style="display:inline">· la versión anterior queda en el historial</span>' : '') + '</div>'
            + (hay ? '<button type="button" class="pdv-boton pdv-sec" data-accion="cancelar-anexo"><i class="fas fa-times"></i> Cancelar</button>' : '');
    }

    function nuevoAnexo() {
        // SEGURO: 'hoja' (formulario, boleta, PDF) o 'carnet' (tarjeta: igual que el CI, anverso y reverso)
        return S.tab === 'CI' ? { anverso: null, reverso: null, pdf: null } : { modo: 'hoja', items: [], anverso: null, reverso: null };
    }

    /** Las dos caras de un carnet (CI o carnet del seguro). */
    function htmlCaras(a) {
        return '<div class="pdv-caras">' + ['anverso', 'reverso'].map(function (cara) {
            var c = a[cara];
            return '<div><div class="pdv-cara-titulo">' + (cara === 'anverso' ? 'Anverso' : 'Reverso')
                 + (cara === 'reverso' && S.tab === 'SEGURO' ? ' <span class="pdv-sub" style="display:inline">(opcional)</span>' : '') + '</div>'
                 + '<div class="pdv-cara" data-cara="' + cara + '" tabindex="0" role="button" aria-label="Elegir foto del ' + cara + '">'
                 + (c ? '<img src="' + c.miniatura + '" alt=""><span class="cambiar"><i class="fas fa-crop-alt"></i> Cambiar</span>'
                      : '<i class="fas fa-camera"></i><strong>Tomar o elegir foto</strong><span>o arrástrela aquí</span>')
                 + '</div>' + (c ? chipsFiltro(c.filtro, 'data-filtro-' + cara) : '') + '</div>';
        }).join('') + '</div>';
    }

    function renderAnexar() {
        if (!S.anexo) { S.anexo = nuevoAnexo(); }
        var v = $('pdv-visor'), a = S.anexo, html = '<div class="pdv-anexar">';
        if (S.tab === 'CI') {
            html += '<h2>Cédula de identidad</h2><p class="ayuda">Fotografíe o elija las dos caras. Ajuste el recuadro al borde del carnet: '
                  + 'el sistema arma una hoja Carta con el anverso y el reverso a tamaño real (8,5 × 5,5 cm).</p>';
            if (a.pdf) {
                html += '<div class="pdv-miniaturas"><div class="pdv-mini"><i class="fas fa-file-pdf pdf"></i><span class="nombre">' + esc(a.pdf.nombre)
                      + '</span><button type="button" class="quitar" data-quitar-pdf title="Quitar"><i class="fas fa-times"></i></button></div></div>'
                      + '<p class="pdv-sub">El PDF se guardará tal cual.</p>';
            } else {
                html += htmlCaras(a);
            }
            html += '<div class="pdv-alterna"><i class="fas fa-file-pdf"></i> ¿Ya tiene el CI escaneado en PDF?'
                  + '<button type="button" class="pdv-boton pdv-sec" data-elegir-pdf>Subir PDF</button></div>';
        } else {
            var carnet = a.modo === 'carnet';
            html += '<h2>Seguro de salud</h2>'
                  + '<div class="pdv-modo-seguro" role="group" aria-label="¿Qué va a adjuntar?"><span>¿Qué va a adjuntar?</span>'
                  + '<div class="pdv-filtros">'
                  + '<button type="button" data-modo-seguro="hoja" class="' + (carnet ? '' : 'activo') + '"><i class="fas fa-file-alt"></i> Formulario u hoja</button>'
                  + '<button type="button" data-modo-seguro="carnet" class="' + (carnet ? 'activo' : '') + '"><i class="fas fa-id-card"></i> Carnet (tarjeta)</button>'
                  + '</div></div>';
            if (carnet) {
                html += '<p class="ayuda">Carnet de asegurado de la Caja u otro seguro. Fotografíe el anverso (y el reverso si tiene datos) y ajuste las 4 esquinas: '
                      + 'se arma una hoja Carta a tamaño real (8,5 × 5,5 cm), igual que el CI.</p>' + htmlCaras(a);
            } else {
                html += '<p class="ayuda">Formulario SUS, boleta de la Caja u otro documento del seguro. '
                      + 'Puede subir fotos (se convierten en PDF) o un PDF (se conserva tal cual).</p>';
                if (a.items.some(function (it) { return it.tipo === 'img'; })) {
                    html += '<div class="pdv-filtros-fila"><span><i class="fas fa-magic"></i> Mejorar las fotos:</span>' + chipsFiltro(S.filtroSeguro || 'mejorada', 'data-filtro-seguro')
                          + '<span class="pdv-sub">Los PDF no se modifican.</span></div>';
                }
                // Vista grande de lo adjuntado, en el orden en que irá en el PDF
                if (a.items.length) {
                    html += '<div class="pdv-previas">' + a.items.map(function (it, i) {
                        var info = it.tipo === 'pdf' ? 'PDF' + (it.paginas ? ' · ' + it.paginas + (it.paginas === 1 ? ' página' : ' páginas') : '') : 'Foto';
                        return '<figure class="pdv-previa">'
                             + '<figcaption><span class="num">' + (i + 1) + '</span><span class="nombre">' + esc(it.nombre) + '</span>'
                             + '<span class="pdv-sub">' + info + '</span>'
                             + '<button type="button" class="pdv-boton pdv-sec quitar" data-quitar="' + i + '" title="Quitar"><i class="fas fa-times"></i> Quitar</button></figcaption>'
                             + (it.vista ? '<img src="' + it.vista + '" alt="Vista de ' + esc(it.nombre) + '">'
                                         : '<div class="sin-vista"><i class="fas fa-file-pdf"></i></div>')
                             + '</figure>';
                    }).join('') + '</div>';
                }
                // Al adjuntar el primero, la zona de arrastre se reduce a una barra
                html += a.items.length
                    ? '<div class="pdv-zona-archivos compacta" data-zona-seguro tabindex="0" role="button"><i class="fas fa-plus-circle"></i>'
                      + '<div><strong>Agregar otra foto o PDF</strong> <span class="pdv-sub" style="display:inline">(o arrástrelo aquí)</span></div></div>'
                    : '<div class="pdv-zona-archivos" data-zona-seguro tabindex="0" role="button"><i class="fas fa-cloud-upload-alt"></i>'
                      + '<div><strong>Arrastre los archivos aquí</strong> o haga clic para elegirlos</div><div class="pdv-sub">JPG, PNG o PDF</div></div>';
            }
        }
        var listo = S.tab === 'CI' ? (a.anverso || a.pdf) : (a.modo === 'carnet' ? a.anverso : a.items.length);
        html += '<div class="pdv-anexar-pie"><button type="button" class="pdv-boton pdv-pri" data-verificar' + (listo ? '' : ' disabled') + '>'
              + '<i class="fas fa-shield-alt"></i> Verificar y guardar</button></div></div>';
        v.innerHTML = html;
    }

    function elegirArchivo(accept, multiple, alElegir) {
        var inp = document.createElement('input');
        inp.type = 'file'; inp.accept = accept; inp.multiple = !!multiple;
        inp.addEventListener('change', function () { if (inp.files.length) { alElegir(Array.prototype.slice.call(inp.files)); } });
        inp.click();
    }

    $('pdv-visor').addEventListener('click', function (e) {
        if (!S.anexando) { return; }
        // Filtros: CI (por cara) y seguro (todas las fotos)
        var fc = e.target.closest('[data-filtro-anverso],[data-filtro-reverso],[data-filtro-seguro]');
        if (fc) {
            if (fc.hasAttribute('data-filtro-seguro')) {
                S.filtroSeguro = fc.getAttribute('data-filtro-seguro');
                S.anexo.items.forEach(function (it) { if (it.tipo === 'img') { it.filtro = S.filtroSeguro; aplicarFiltro(it); } });
            } else {
                var cara = fc.hasAttribute('data-filtro-anverso') ? 'anverso' : 'reverso';
                S.anexo[cara].filtro = S.filtroCI = fc.getAttribute('data-filtro-' + cara);
                aplicarFiltro(S.anexo[cara]);
            }
            renderAnexar();
            return;
        }
        var modo = e.target.closest('[data-modo-seguro]');
        if (modo) { S.anexo.modo = modo.getAttribute('data-modo-seguro'); renderAnexar(); return; }
        var cara = e.target.closest('[data-cara]');
        if (cara) { elegirArchivo('image/*', false, function (f) { abrirRecorte(f[0], cara.getAttribute('data-cara')); }); return; }
        if (e.target.closest('[data-elegir-pdf]')) {
            elegirArchivo('application/pdf,.pdf', false, function (f) {
                leerBytes(f[0]).then(function (b) { S.anexo.pdf = { nombre: f[0].name, bytes: b }; renderAnexar(); });
            });
            return;
        }
        if (e.target.closest('[data-quitar-pdf]')) { S.anexo.pdf = null; renderAnexar(); return; }
        if (e.target.closest('[data-zona-seguro]')) { elegirArchivo('image/jpeg,image/png,application/pdf,.pdf', true, agregarSeguro); return; }
        var q = e.target.closest('[data-quitar]');
        if (q) { S.anexo.items.splice(parseInt(q.getAttribute('data-quitar'), 10), 1); renderAnexar(); return; }
        if (e.target.closest('[data-verificar]')) { verificarYGuardar(); }
    });
    $('pdv-visor').addEventListener('keydown', function (e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('[data-cara],[data-zona-seguro]')) { e.preventDefault(); e.target.click(); }
    });
    ['dragover', 'dragleave', 'drop'].forEach(function (ev) {
        $('pdv-visor').addEventListener(ev, function (e) {
            if (!S.anexando) { return; }
            var zona = e.target.closest('[data-cara],[data-zona-seguro]');
            if (!zona) { return; }
            e.preventDefault();
            zona.classList.toggle('arrastre', ev === 'dragover');
            if (ev !== 'drop') { return; }
            var files = Array.prototype.slice.call(e.dataTransfer.files || []);
            if (!files.length) { return; }
            if (zona.hasAttribute('data-cara')) {
                if (/^image\//.test(files[0].type)) { abrirRecorte(files[0], zona.getAttribute('data-cara')); }
                else { toast('Para el anverso y el reverso use fotos (JPG o PNG).'); }
            } else { agregarSeguro(files); }
        });
    });

    function leerBytes(file) {
        return file.arrayBuffer().then(function (ab) { return new Uint8Array(ab); });
    }

    function agregarSeguro(files) {
        var cadena = Promise.resolve();
        files.forEach(function (f) {
            cadena = cadena.then(function () {
                if (f.type === 'application/pdf' || /\.pdf$/i.test(f.name)) {
                    return leerBytes(f).then(function (b) {
                        var item = { tipo: 'pdf', nombre: f.name, bytes: b };
                        S.anexo.items.push(item);
                        return vistaPdf(item);
                    });
                }
                if (!/^image\/(jpeg|png)$/.test(f.type)) { toast('Formato no admitido: ' + f.name + '. Use JPG, PNG o PDF.'); return; }
                // Foto: se pone derecha (orientación + inclinación) antes de guardarla y leerla
                progreso('Acomodando la foto (' + f.name + ')…', 0.3);
                return LECTOR.acomodarImagen(f, { maxLado: 2400 }).then(function (r) {
                    var item = { tipo: 'img', nombre: f.name, original: r.canvas, filtro: S.filtroSeguro || 'mejorada' };
                    aplicarFiltro(item);
                    S.anexo.items.push(item);
                    if (r.giro || r.inclinacion) { toast('Se acomodó la foto automáticamente' + textoAcomodo(r) + '.'); }
                });
            });
        });
        cadena.then(function () { capa('pdv-capa-progreso', false); renderAnexar(); })
              .catch(function (err) { capa('pdv-capa-progreso', false); toast(err.message || 'No se pudo abrir el archivo.'); });
    }

    /** Vista grande de un PDF: su primera página y la cantidad de páginas (si no se puede leer, queda el ícono). */
    function vistaPdf(item) {
        if (!window.pdfjsLib) { return Promise.resolve(); }
        return window.pdfjsLib.getDocument({ data: item.bytes.slice(0) }).promise.then(function (pdf) {
            item.paginas = pdf.numPages;
            return pdf.getPage(1).then(function (pag) {
                var vp0 = pag.getViewport({ scale: 1 }), vp = pag.getViewport({ scale: Math.min(2, 1100 / vp0.width) });
                var c = document.createElement('canvas');
                c.width = Math.round(vp.width); c.height = Math.round(vp.height);
                var g = c.getContext('2d');
                g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
                return pag.render({ canvasContext: g, viewport: vp }).promise.then(function () { item.vista = c.toDataURL('image/jpeg', 0.85); });
            });
        }).catch(function () { /* PDF protegido o dañado: se muestra el ícono */ });
    }

    function textoAcomodo(r) {
        var p = [];
        if (r.giro) { p.push('girada ' + r.giro + '°'); }
        if (r.inclinacion) { p.push('enderezada ' + Math.abs(r.inclinacion).toString().replace('.', ',') + '°'); }
        return p.length ? ' (' + p.join(', ') + ')' : '';
    }

    /* ---------- Recorte del carnet: 4 esquinas (recorta, endereza y corrige la perspectiva en un paso) ---------- */
    function abrirRecorte(file, cara) {
        if (!/^image\//.test(file.type)) { toast('Use una foto (JPG o PNG).'); return; }
        S.caraRecorte = cara;
        // Antes del recorte: orientación, inclinación y bordes del carnet (el médico puede corregir todo)
        progreso('Acomodando la foto (orientación, inclinación y bordes del carnet)…', 0.3);
        LECTOR.acomodarImagen(file, { recuadro: true, perspectiva: true, maxLado: 2400 }).then(function (r) {
            capa('pdv-capa-progreso', false);
            var f, pts, nota;
            if (r.perspectiva && r.fuente && r.esquinas) {
                f = r.fuente;
                pts = r.esquinas.map(function (p) { return { x: p.x, y: p.y }; });
                if (r.alReves) {   // el lector vio el carnet de cabeza: se gira la foto para que quede derecha
                    var W = f.width, H = f.height;
                    f = LECTOR.rotar90(f, 2);
                    pts = pts.map(function (p) { return { x: W - p.x, y: H - p.y }; });
                }
                nota = 'Se detectaron los bordes del carnet' + textoAcomodo(r) + '. Revise las 4 esquinas y ajústelas si hace falta.';
            } else {
                f = r.canvas;
                var b = r.recuadro;
                pts = b ? [{ x: b.x, y: b.y }, { x: b.x + b.width, y: b.y }, { x: b.x + b.width, y: b.y + b.height }, { x: b.x, y: b.y + b.height }]
                        : esquinasPorDefecto(f);
                nota = (r.giro || r.inclinacion ? 'Acomodada automáticamente' + textoAcomodo(r) + '. ' : '')
                     + 'Arrastre los 4 puntos a las esquinas del carnet.';
            }
            S.fuente = f;
            S.esquinas = pts;
            $('pdv-recorte-titulo').textContent = 'Ajuste las 4 esquinas del ' + (cara === 'anverso' ? 'anverso' : 'reverso')
                + (S.tab === 'SEGURO' ? ' del carnet del seguro' : ' del carnet');
            $('pdv-acomodo').textContent = nota;
            capa('pdv-capa-recorte', true);
            requestAnimationFrame(montarEsquinas);
        });
    }

    function esquinasPorDefecto(f) {
        var mx = f.width * 0.06, my = f.height * 0.06;
        return [{ x: mx, y: my }, { x: f.width - mx, y: my }, { x: f.width - mx, y: f.height - my }, { x: mx, y: f.height - my }];
    }

    var ESQ = { escala: 1, base: null, manijas: [], activa: -1 };
    var NOMBRE_ESQ = ['Esquina superior izquierda', 'Esquina superior derecha', 'Esquina inferior derecha', 'Esquina inferior izquierda'];

    /** Dibuja la foto en la ventana (con margen oscuro alrededor) y pone las 4 manijas. */
    function montarEsquinas() {
        if (!S.fuente) { return; }
        var zona = $('pdv-recorte-zona'), cont = $('pdv-esquinas'), lienzo = $('pdv-esquinas-lienzo');
        var f = S.fuente, zw = zona.clientWidth - 80, zh = zona.clientHeight - 56;
        ESQ.escala = Math.min(zw / f.width, zh / f.height, 2);
        lienzo.width = Math.max(1, Math.round(f.width * ESQ.escala));
        lienzo.height = Math.max(1, Math.round(f.height * ESQ.escala));
        ESQ.base = LECTOR.escalarCanvas(f, lienzo.width);
        ESQ.manijas.forEach(function (m) { m.remove(); });
        ESQ.manijas = S.esquinas.map(function (p, i) {
            var m = document.createElement('div');
            m.className = 'pdv-esquina';
            m.tabIndex = 0;
            m.setAttribute('role', 'slider');
            m.setAttribute('aria-label', NOMBRE_ESQ[i] + ' del carnet (flechas para mover)');
            // Teclado: flechas mueven la esquina (Mayús = más rápido)
            m.addEventListener('keydown', function (e) {
                var paso = (e.shiftKey ? 10 : 2) / ESQ.escala, d = { ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso] }[e.key];
                if (!d) { return; }
                e.preventDefault();
                moverEsquina(i, S.esquinas[i].x + d[0], S.esquinas[i].y + d[1]);
            });
            cont.appendChild(m);
            return m;
        });
        dibujarEsquinas();
    }

    function moverEsquina(i, x, y) {
        var f = S.fuente;
        S.esquinas[i] = { x: Math.max(0, Math.min(f.width, x)), y: Math.max(0, Math.min(f.height, y)) };
        dibujarEsquinas();
    }

    function dibujarEsquinas() {
        var lienzo = $('pdv-esquinas-lienzo'), g = lienzo.getContext('2d'), s = ESQ.escala;
        g.drawImage(ESQ.base, 0, 0);
        // Fuera del carnet, más oscuro; borde del carnet resaltado
        g.save();
        g.fillStyle = 'rgba(4, 6, 10, .55)';
        g.beginPath(); g.rect(0, 0, lienzo.width, lienzo.height);
        g.moveTo(S.esquinas[0].x * s, S.esquinas[0].y * s);
        for (var i = 3; i >= 1; i--) { g.lineTo(S.esquinas[i].x * s, S.esquinas[i].y * s); }
        g.closePath(); g.fill('evenodd');
        g.restore();
        g.strokeStyle = '#4e73df'; g.lineWidth = 2;
        g.beginPath();
        S.esquinas.forEach(function (p, k) { if (k) { g.lineTo(p.x * s, p.y * s); } else { g.moveTo(p.x * s, p.y * s); } });
        g.closePath(); g.stroke();
        var r = lienzo.getBoundingClientRect(), c = $('pdv-esquinas').getBoundingClientRect();
        ESQ.manijas.forEach(function (m, k) {
            m.style.left = (r.left - c.left + S.esquinas[k].x * s) + 'px';
            m.style.top = (r.top - c.top + S.esquinas[k].y * s) + 'px';
            m.classList.toggle('activa', k === ESQ.activa);
        });
        if (ESQ.activa >= 0) { dibujarLupa(ESQ.activa); }
    }

    /** Lupa: muestra ampliada la zona de la esquina que se arrastra (el dedo no la tapa). */
    function dibujarLupa(i) {
        var lupa = $('pdv-lupa'), g = lupa.getContext('2d'), p = S.esquinas[i];
        var lado = lupa.width, zoom = 3, fuenteLado = lado / (ESQ.escala * zoom);
        g.fillStyle = '#04060a'; g.fillRect(0, 0, lado, lado);
        g.drawImage(S.fuente, p.x - fuenteLado / 2, p.y - fuenteLado / 2, fuenteLado, fuenteLado, 0, 0, lado, lado);
        g.strokeStyle = 'rgba(246, 194, 62, .95)'; g.lineWidth = 1.5;
        g.beginPath(); g.moveTo(lado / 2, 0); g.lineTo(lado / 2, lado); g.moveTo(0, lado / 2); g.lineTo(lado, lado / 2); g.stroke();
        // Se ubica en el lado contrario a la esquina, para no taparla
        var izquierda = p.x > S.fuente.width / 2;
        lupa.style.left = izquierda ? '12px' : '';
        lupa.style.right = izquierda ? '' : '12px';
        lupa.hidden = false;
    }

    // Arrastre: se toma la esquina más cercana al dedo o al puntero (no hace falta acertar justo en el punto)
    $('pdv-esquinas').addEventListener('pointerdown', function (e) {
        if (!S.fuente) { return; }
        var r = $('pdv-esquinas-lienzo').getBoundingClientRect(), s = ESQ.escala, mejor = -1, dMin = 60;
        S.esquinas.forEach(function (p, i) {
            var d = Math.hypot(r.left + p.x * s - e.clientX, r.top + p.y * s - e.clientY);
            if (d < dMin) { dMin = d; mejor = i; }
        });
        if (mejor < 0) { return; }
        e.preventDefault();
        ESQ.activa = mejor;
        this.setPointerCapture(e.pointerId);
        ESQ.manijas[mejor].focus({ preventScroll: true });
        dibujarEsquinas();
    });
    $('pdv-esquinas').addEventListener('pointermove', function (e) {
        if (ESQ.activa < 0) { return; }
        var r = $('pdv-esquinas-lienzo').getBoundingClientRect();
        moverEsquina(ESQ.activa, (e.clientX - r.left) / ESQ.escala, (e.clientY - r.top) / ESQ.escala);
    });
    ['pointerup', 'pointercancel'].forEach(function (ev) {
        $('pdv-esquinas').addEventListener(ev, function () {
            if (ESQ.activa < 0) { return; }
            ESQ.activa = -1;
            $('pdv-lupa').hidden = true;
            dibujarEsquinas();
        });
    });
    window.addEventListener('resize', function () { if (!$('pdv-capa-recorte').hidden) { montarEsquinas(); } });

    /** Gira la foto 90° (k = 1 horario, 3 antihorario); las esquinas giran con ella. */
    function girarFoto(k) {
        if (!S.fuente) { return; }
        var W = S.fuente.width, H = S.fuente.height;
        S.fuente = LECTOR.rotar90(S.fuente, k);
        S.esquinas = S.esquinas.map(function (p) { return k === 1 ? { x: H - p.y, y: p.x } : { x: p.y, y: W - p.x }; });
        montarEsquinas();
    }
    $('pdv-rotar-izq').addEventListener('click', function () { girarFoto(3); });
    $('pdv-rotar-der').addEventListener('click', function () { girarFoto(1); });

    $('pdv-recorte-usar').addEventListener('click', function () {
        if (!S.fuente) { return; }
        // Las esquinas se ordenan según cómo se ven en pantalla; si el carnet está parado, se acuesta
        var o = LECTOR.ordenarEsquinas(S.esquinas);
        var lado = function (a, b) { return Math.hypot(b.x - a.x, b.y - a.y); };
        var ancho = (lado(o[0], o[1]) + lado(o[3], o[2])) / 2, alto = (lado(o[0], o[3]) + lado(o[1], o[2])) / 2;
        if (ancho < 40 || alto < 40) { toast('Las esquinas están muy juntas: ubíquelas en los bordes del carnet.'); return; }
        if (alto > ancho) { o = [o[3], o[0], o[1], o[2]]; }
        var boton = this;
        boton.disabled = true;
        setTimeout(function () {   // deja ver el botón deshabilitado mientras endereza
            var c = LECTOR.corregirPerspectiva(S.fuente, o, LECTOR.CARNET_PX[0], LECTOR.CARNET_PX[1], true);
            boton.disabled = false;
            if (!c) { toast('Las esquinas no forman un carnet; acomódelas de nuevo.'); return; }
            // Se guarda el recorte y se aplica el filtro elegido (por defecto "Mejorada", como un escáner)
            var cara = { original: c, filtro: S.filtroCI || 'mejorada' };
            aplicarFiltro(cara);
            S.anexo[S.caraRecorte] = cara;
            cerrarCapa('pdv-capa-recorte');
            renderAnexar();
        }, 30);
    });

    /* ---------- Filtros de imagen: Original / Mejorada (sin sombras) / Gris nítido ---------- */
    var FILTROS = [['original', 'Original'], ['mejorada', 'Mejorada'], ['gris', 'Gris nítido']];
    function aplicarFiltro(item) {
        item.canvas = LECTOR.mejorarImagen(item.original, item.filtro);
        item.miniatura = LECTOR.escalarCanvas(item.canvas, item.tipo === 'img' ? 240 : 520).toDataURL('image/jpeg', 0.8);
        // Fotos del seguro: vista grande para revisar antes de guardar
        if (item.tipo === 'img') { item.vista = LECTOR.escalarCanvas(item.canvas, Math.min(1100, item.canvas.width)).toDataURL('image/jpeg', 0.85); }
    }
    function chipsFiltro(actual, atributo) {
        return '<div class="pdv-filtros" role="group" aria-label="Mejorar la foto">' + FILTROS.map(function (f) {
            return '<button type="button" ' + atributo + '="' + f[0] + '" class="' + (f[0] === actual ? 'activo' : '') + '"'
                 + ' title="' + { original: 'La foto tal cual', mejorada: 'Quita sombras y mejora el contraste, como un escáner', gris: 'Blanco y negro de alto contraste: el texto se lee mejor' }[f[0]] + '">' + f[1] + '</button>';
        }).join('') + '</div>';
    }

    /* ---------- Verificar y guardar ---------- */
    function progreso(texto, valor) {
        capa('pdv-capa-progreso', true);
        if (texto) { $('pdv-progreso-texto').textContent = texto; }
        $('pdv-progreso-valor').style.width = Math.round((valor || 0) * 100) + '%';
    }

    function ocrSeguro(canvas, texto, desde, hasta) {
        progreso(texto, desde);
        return LECTOR.ocr(canvas, function (p) { progreso(null, desde + (hasta - desde) * p); })
            .catch(function () { return ''; });
    }

    function verificarYGuardar() {
        var a = S.anexo, tipo = S.tab;
        var paquete = { origen: 'PDF', bytes: null, fuentes: { texto: '' } };
        progreso('Preparando el lector (la primera vez puede tardar)…', 0.02);
        var trabajo;
        var esCarnet = (tipo === 'CI' && !a.pdf) || (tipo === 'SEGURO' && a.modo === 'carnet');
        if (esCarnet) {
            // CI o carnet del seguro: anverso + reverso en Carta a tamaño real
            paquete.origen = 'FOTOS';
            paquete.carnet = tipo === 'SEGURO';
            trabajo = LECTOR.armarPdfCI(a.anverso.canvas, a.reverso ? a.reverso.canvas : null).then(function (bytes) {
                paquete.bytes = bytes; paquete.paginas = 1;
                return leerCarnet(a.anverso, 'Leyendo el anverso…', 0.05, a.reverso ? 0.5 : 0.95);
            }).then(function (tAnv) {
                return (a.reverso ? leerCarnet(a.reverso, 'Leyendo el reverso…', 0.5, 0.95) : Promise.resolve('')).then(function (tRev) {
                    paquete.fuentes = { texto: tAnv + '\n' + tRev, anverso: tAnv, reverso: tRev, tieneReverso: !!a.reverso };
                    if (tipo === 'SEGURO') {
                        paquete.fuentes.qr = LECTOR.leerQR(a.anverso.original) || (a.reverso ? LECTOR.leerQR(a.reverso.original) : '');
                    }
                });
            });
        } else if (tipo === 'CI') {
            paquete.bytes = a.pdf.bytes;
            trabajo = leerPdfSeguro(a.pdf.bytes, false, 'Leyendo el PDF…').then(function (r) {
                paquete.paginas = r.paginas;
                paquete.fuentes = { texto: r.texto, digital: r.digital, tieneReverso: null };
            });
        } else {
            var soloPdf = a.items.length === 1 && a.items[0].tipo === 'pdf';
            paquete.origen = soloPdf ? 'PDF' : 'FOTOS';
            var textos = [], digital = a.items.every(function (it) { return it.tipo === 'pdf'; }), qr = '';
            trabajo = (soloPdf ? Promise.resolve(a.items[0].bytes) : LECTOR.armarPdfArchivos(a.items)).then(function (bytes) {
                paquete.bytes = bytes;
                var cadena = Promise.resolve(), n = 0;
                a.items.forEach(function (it, i) {
                    cadena = cadena.then(function () {
                        var paso = 'Leyendo archivo ' + (i + 1) + ' de ' + a.items.length + '…';
                        if (it.tipo === 'pdf') {
                            return leerPdfSeguro(it.bytes, true, paso).then(function (r) {
                                textos.push(r.texto); if (!r.digital) { digital = false; } if (!qr) { qr = r.qr; }
                            });
                        }
                        if (n >= 3) { return; }   // basta con las primeras fotos
                        n++;
                        if (!qr) { qr = LECTOR.leerQR(it.original || it.canvas); }
                        return ocrSeguro(paraLeer(it), paso, 0.05 + 0.9 * i / a.items.length, 0.05 + 0.9 * (i + 1) / a.items.length)
                            .then(function (tx) { textos.push(tx); });
                    });
                });
                return cadena;
            }).then(function () {
                paquete.fuentes = { texto: textos.join('\n'), digital: digital, qr: qr };
                return LECTOR.contarPaginas(paquete.bytes).then(function (n) { paquete.paginas = n; }, function () { paquete.paginas = 0; });
            });
        }
        trabajo.then(function () {
            capa('pdv-capa-progreso', false);
            if (paquete.bytes.length > D.maxBytes) {
                toast('El documento pesa ' + tamano(paquete.bytes.length) + '; el máximo es ' + tamano(D.maxBytes) + '. Use menos páginas o fotos.', 6000);
                return;
            }
            var res = LECTOR.analisis.analizar(tipo, paquete.fuentes, D.paciente, D.hoy);
            if (paquete.carnet) { res.datos = res.datos || {}; res.datos.formato = 'CARNET'; }   // queda anotado en datos_leidos
            mostrarResultado(res, paquete);
        }).catch(function (err) {
            capa('pdv-capa-progreso', false);
            console.error(err);
            toast('No se pudo preparar el documento: ' + (err && err.message ? err.message : 'error desconocido') + '.', 6000);
        });
    }

    /**
     * Cara de un carnet (CI o carnet del seguro): se lee dos veces, en "gris nítido" y en "mejorada", y se juntan los
     * textos. La letra chica (CI, "Vence", "Expedido") a veces sale bien solo en una de las dos.
     */
    function leerCarnet(item, texto, desde, hasta) {
        var medio = desde + (hasta - desde) / 2;
        return ocrSeguro(paraLeer(item), texto, desde, medio).then(function (t1) {
            var mejorada = item.filtro === 'mejorada' ? item.canvas : LECTOR.mejorarImagen(item.original || item.canvas, 'mejorada');
            return ocrSeguro(mejorada, texto, medio, hasta).then(function (t2) { return t1 + '\n' + t2; });
        });
    }

    /** El lector siempre lee la versión "gris nítido" (se lee mejor), aunque se guarde la original o la mejorada. */
    function paraLeer(item) {
        return item.filtro === 'gris' ? item.canvas : LECTOR.mejorarImagen(item.original || item.canvas, 'gris');
    }

    function leerPdfSeguro(bytes, qr, texto) {
        progreso(texto, 0.1);
        return LECTOR.leerPdf(bytes, { qr: qr, maxPaginas: 3, maxOcr: 2 }, function (p) { progreso(null, 0.1 + 0.85 * p); })
            .catch(function () { return { texto: '', digital: false, paginas: 0, qr: '' }; });
    }

    function mostrarResultado(res, paquete) {
        var v = VERIF[res.verificacion];
        var cab = $('pdv-resultado-cab');
        cab.className = 'pdv-dialogo-cab movible ' + res.verificacion;   // se mueve desde esta franja (CI y SEGURO)
        $('pdv-resultado-titulo').innerHTML = '<i class="fas ' + v.icono + '"></i> ' + esc(v.modal);
        var html = '<p style="margin-top:0;">' + esc(res.resumen) + '</p>'
                 + '<ul class="pdv-checks">' + res.checks.map(function (c) {
                       return '<li class="' + esc(c.estado) + '"><i class="fas ' + (ICONO_CHECK[c.estado] || 'fa-minus') + '"></i><div>' + esc(c.titulo)
                            + (c.detalle ? '<div class="pdv-sub">' + esc(c.detalle) + '</div>' : '') + '</div></li>';
                   }).join('') + '</ul>';
        if (S.tab === 'SEGURO') {
            var sel = institucionSugerida(res);
            var opcion = function (v, texto) { return '<option value="' + esc(v) + '"' + (String(v) === sel ? ' selected' : '') + '>' + esc(texto) + '</option>'; };
            html += '<div class="pdv-campo"><label for="pdv-iddep">Institución del seguro</label><select id="pdv-iddep">'
                  + opcion('', '— Seleccione —')
                  + '<optgroup label="Público">' + opcion('SUS', D.sus) + '</optgroup>'
                  + '<optgroup label="Seguridad social">' + (D.instituciones || []).map(function (o) { return opcion(o[0], o[1]); }).join('') + '</optgroup>'
                  + '<optgroup label="──────────">' + opcion('OTRO', 'Otro (especificar)') + '</optgroup>'
                  + '</select>'
                  + '<input id="pdv-institucion" maxlength="120" placeholder="Escriba el nombre del seguro" hidden>'
                  + '<div class="pdv-venc-nota" id="pdv-iddep-nota">' + (sel ? 'Preseleccionado según lo leído del documento; corríjalo si no corresponde.' : '') + '</div></div>';
        }
        // Vencimiento: lo que leyó el lector, para que el médico lo confirme o corrija (no impide la atención)
        var sinVence = (res.datos && res.datos.vencimiento === 'INDEFINIDO') || (!res.fecha_vencimiento && res.subtipo === 'SUS');
        html += '<div class="pdv-campo"><label for="pdv-vence">Vence el</label><div class="pdv-venc">'
              + '<input type="date" id="pdv-vence" value="' + esc(sinVence ? '' : (res.fecha_vencimiento || '')) + '"' + (sinVence ? ' disabled' : '') + '>'
              + '<label><input type="checkbox" id="pdv-sin-vence"' + (sinVence ? ' checked' : '') + '> No vence / indefinido</label></div>'
              + '<div class="pdv-venc-nota" id="pdv-vence-nota"></div></div>';
        var d = res.datos || {}, leidos = [];
        if (d.documento) { leidos.push('Documento: ' + d.documento); }
        if (d.nombre_leido) { leidos.push('Nombre leído: ' + d.nombre_leido); }
        if (d.ci_leido) { leidos.push('CI leído: ' + d.ci_leido); }
        if (d.establecimiento) { leidos.push('Establecimiento asignado: ' + d.establecimiento); }
        (d.fechas || []).forEach(function (f) {
            leidos.push({ nacimiento: 'Nacimiento', vencimiento: 'Vencimiento', emision: 'Emisión/inscripción', otra: 'Fecha' }[f.tipo] + ': ' + LECTOR.analisis.fechaTexto(f.fecha));
        });
        if (leidos.length) {
            html += '<details class="pdv-leidos"><summary>Datos leídos del documento</summary><div>' + leidos.map(esc).join('<br>') + '</div></details>';
        }
        if (res.qr_url) {
            html += '<p><a class="pdv-boton pdv-enlace" href="' + esc(res.qr_url) + '" target="_blank" rel="noopener noreferrer"><i class="fas fa-qrcode"></i> Verificar en SUS</a></p>';
        }
        $('pdv-resultado-cuerpo').innerHTML = html;

        var blob = new Blob([paquete.bytes], { type: 'application/pdf' });
        var urlPrevia = URL.createObjectURL(blob);
        var adv = res.verificacion === 'ADVERTENCIA';
        $('pdv-resultado-pie').innerHTML = '<a class="pdv-boton pdv-sec" href="' + urlPrevia + '" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Ver PDF armado</a>'
            + '<div class="pdv-grupo">'
            + (adv ? '<button type="button" class="pdv-boton pdv-sec" data-cerrar="pdv-capa-resultado"><i class="fas fa-redo"></i> Corregir archivo</button>'
                   + '<button type="button" class="pdv-boton pdv-adv" id="pdv-guardar">Guardar de todos modos</button>'
                   : '<button type="button" class="pdv-boton pdv-sec" data-cerrar="pdv-capa-resultado">Cancelar</button>'
                   + '<button type="button" class="pdv-boton ' + (res.verificacion === 'COINCIDE' ? 'pdv-ok' : 'pdv-pri') + '" id="pdv-guardar"><i class="fas fa-save"></i> Guardar</button>')
            + '</div>';
        capa('pdv-capa-resultado', true);
        var notaVence = function () {
            var sin = $('pdv-sin-vence').checked, v = $('pdv-vence').value, n = $('pdv-vence-nota');
            $('pdv-vence').disabled = sin;
            if (sin) { n.className = 'pdv-venc-nota'; n.textContent = 'Se guardará sin fecha de vencimiento.'; return; }
            if (!v) {
                n.className = 'pdv-venc-nota mal';
                n.textContent = res.fecha_vencimiento ? '' : 'No se encontró la fecha de vencimiento: complétela si el documento la tiene.';
                return;
            }
            var vencido = v < D.hoy;
            n.className = 'pdv-venc-nota ' + (vencido ? 'mal' : 'ok');
            n.textContent = (vencido ? 'Vencido el ' : 'Vigente hasta el ') + LECTOR.analisis.fechaTexto(v)
                          + (v !== res.fecha_vencimiento ? ' (corregido por usted)' : ' (leído del documento)') + (vencido ? '. No impide la atención.' : '.');
        };
        $('pdv-vence').addEventListener('input', notaVence);
        $('pdv-sin-vence').addEventListener('change', notaVence);
        notaVence();
        if (S.tab === 'SEGURO') {
            $('pdv-iddep').addEventListener('change', function () {
                var otro = this.value === 'OTRO';
                $('pdv-institucion').hidden = !otro;
                if (otro) { $('pdv-institucion').focus(); }
                var n = $('pdv-iddep-nota'); n.className = 'pdv-venc-nota'; n.textContent = '';
            });
        }
        $('pdv-guardar').addEventListener('click', function () {
            if (S.tab === 'SEGURO') {
                var v = $('pdv-iddep').value, n = $('pdv-iddep-nota');
                if (!v || (v === 'OTRO' && !$('pdv-institucion').value.trim())) {
                    n.className = 'pdv-venc-nota mal';
                    n.textContent = !v ? 'Elija la institución del seguro.' : 'Escriba el nombre del seguro.';
                    (v ? $('pdv-institucion') : $('pdv-iddep')).focus();
                    return;
                }
            }
            guardar(res, paquete, blob, adv, this);
        });
    }

    /**
     * Seguro a preseleccionar según lo que reconoció el lector: 'SUS', el id de dependencia_institucion o ''
     * (si solo leyó "CAJA" o un Seguro Universitario sin departamento, el médico elige).
     */
    var REGLAS_INSTITUCION = [
        [/DELEGADO/, /DELEGADO/],
        [/CAJA NACIONAL/, /^CAJA NACIONAL/],
        [/PETROLERA/, /PETROLERA/],
        [/BANCA PRIVADA/, /BANCA PRIVADA/],
        [/BANCARIA ESTATAL/, /BANCARIA ESTATAL/],
        [/CAMINOS/, /CAMINOS/],
        [/CORDES/, /CORDES/],
        [/COSSMIL/, /^COSSMIL$/],
        [/^CEMES$/, /^CEMES$/],
        [/^SINEC$/, /^SINEC$/],
        [/UNIVERSITARIO (LA PAZ|COCHABAMBA|SANTA CRUZ|ORURO|POTOSI|CHUQUISACA|TARIJA|BENI|PANDO)$/, null]
    ];
    function institucionSugerida(res) {
        if (res.subtipo === 'SUS') { return 'SUS'; }
        var leido = LECTOR.analisis.normalizar(res.institucion || '');
        if (!leido) { return ''; }
        var lista = D.instituciones || [];
        for (var i = 0; i < REGLAS_INSTITUCION.length; i++) {
            var m = leido.match(REGLAS_INSTITUCION[i][0]);
            if (!m) { continue; }
            var buscar = REGLAS_INSTITUCION[i][1] || new RegExp('UNIVERSITARIO ' + m[1] + '$');
            for (var j = 0; j < lista.length; j++) {
                if (buscar.test(LECTOR.analisis.normalizar(lista[j][1]))) { return String(lista[j][0]); }
            }
            return '';
        }
        return '';
    }

    /** Aplica el vencimiento que confirmó el médico: rehace la vigencia y el resultado con esa fecha. */
    function confirmarVencimiento(res) {
        var sin = $('pdv-sin-vence').checked;
        var iso = sin ? '' : ($('pdv-vence').value || '');
        if (res.vencLeido === undefined) { res.vencLeido = res.fecha_vencimiento || ''; }   // lo del lector (sirve si se reintenta guardar)
        var leido = res.vencLeido;
        var origen = sin ? 'NO_VENCE' : (!iso ? 'SIN_DATO' : (iso === leido ? 'LECTOR' : 'MEDICO'));
        if (iso !== leido || sin) {
            var nuevo = LECTOR.analisis.aplicarVencimiento(res, iso, D.hoy);
            res.checks = nuevo.checks; res.verificacion = nuevo.verificacion; res.resumen = nuevo.resumen;
        }
        res.fecha_vencimiento = iso;
        res.datos = res.datos || {};
        res.datos.vencimiento_origen = origen;   // quién puso la fecha: LECTOR, MEDICO, NO_VENCE o SIN_DATO
        if (sin) { res.datos.vencimiento = 'INDEFINIDO'; }
        else if (res.datos.vencimiento === 'INDEFINIDO') { delete res.datos.vencimiento; }
    }

    function guardar(res, paquete, blob, aceptaAdvertencia, boton) {
        confirmarVencimiento(res);
        // Si quedan advertencias (p. ej. CI distinto o documento vencido) se guarda como "advertencia aceptada"
        aceptaAdvertencia = res.verificacion === 'ADVERTENCIA';
        boton.disabled = true;
        boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando…';
        var fd = new FormData();
        if (D.pendiente) {
            // Paciente nuevo: queda pendiente con los datos escritos en el formulario (huella para asociarlo al guardar)
            fd.append('accion', 'guardar_pendiente');
            fd.append('tp', D.tp);
            var p = D.paciente;
            fd.append('ci', p.ci || 0); fd.append('complemento', p.complemento || ''); fd.append('nombre', p.nombres || '');
            fd.append('paterno', p.paterno || ''); fd.append('materno', p.materno || ''); fd.append('fecha_nac', p.fecha_nac || '');
            fd.append('idgenero', p.sexo === 'F' ? 1 : (p.sexo === 'M' ? 2 : 0));
        } else {
            fd.append('accion', 'guardar');
            fd.append('t', D.token);
        }
        fd.append('tipo', S.tab);
        fd.append('archivo', blob, 'documento.pdf');
        fd.append('origen', paquete.origen);
        fd.append('paginas', paquete.paginas || 0);
        fd.append('verificacion', res.verificacion);
        fd.append('datos_leidos', JSON.stringify({ resumen: res.resumen, checks: res.checks, datos: res.datos }));
        fd.append('fecha_vencimiento', res.fecha_vencimiento || '');
        fd.append('qr_url', res.qr_url || '');
        fd.append('advertencia_aceptada', aceptaAdvertencia ? 'SI' : 'NO');
        if (S.tab === 'SEGURO') {
            fd.append('iddependencia', $('pdv-iddep').value);   // 'SUS', 'OTRO' o id de dependencia_institucion
            fd.append('institucion', $('pdv-institucion').value);
        }
        fetch(D.api, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return { ok: false, mensaje: 'Respuesta inválida del servidor.' }; }); })
            .then(function (j) {
                if (!j.ok) { throw new Error(j.mensaje || 'No se pudo guardar.'); }
                avisarOpener();
                toast(D.pendiente ? 'Documento anexado. Se asociará al paciente al guardar la atención.' : 'Documento guardado.');
                setTimeout(function () { recargar(true); }, 700);
            })
            .catch(function (err) {
                boton.disabled = false;
                boton.innerHTML = '<i class="fas fa-save"></i> Reintentar';
                toast(err.message || 'No se pudo guardar. Revise su conexión.', 6000);
            });
    }

    /** Modo pendiente: los datos del paciente se leen del formulario de la atención que abrió la ventana. */
    function cargarDatosFormulario() {
        var f = null;
        try { f = window.opener && !window.opener.closed && window.opener.PDBotones ? window.opener.PDBotones.ncfDatos() : null; } catch (e) { f = null; }
        if (!f) {
            document.body.innerHTML = '<div class="pdv-aviso-pagina" style="display:flex"><div class="pdv-aviso-tarjeta"><h2>Abra desde la atención</h2>'
                + '<p>Esta ventana debe abrirse con los botones CI / SEGURO del formulario de la atención del paciente.</p>'
                + '<button type="button" onclick="window.close()">Cerrar ventana</button></div></div>';
            return false;
        }
        var ci = parseInt(String(f.ci).replace(/\D/g, ''), 10) || 0;
        D.paciente = { idnombre: 0, nombres: f.nombre, paterno: f.paterno, materno: f.materno, ci: ci, complemento: f.complemento,
                       fecha_nac: /^\d{4}-\d{2}-\d{2}$/.test(f.fecha_nac) ? f.fecha_nac : '',
                       sexo: f.idgenero === '1' ? 'F' : (f.idgenero === '2' ? 'M' : '') };
        var nombre = [f.nombre, f.paterno, f.materno].join(' ').replace(/\s+/g, ' ').trim() || 'Paciente nuevo';
        $('pdv-nombre').textContent = nombre;
        document.title = 'Documentos · ' + nombre;
        var sub = $('pdv-sub');
        var partes = ['CI ' + (ci > 0 ? ci : 'sin registrar')];
        if (D.paciente.fecha_nac) { var p = D.paciente.fecha_nac.split('-'); partes.push('Nac. ' + p[2] + '/' + p[1] + '/' + p[0]); }
        var chip = sub.querySelector('.pdv-chip-pendiente');
        sub.innerHTML = '<span>' + esc(partes.join(' · ')) + '</span>';
        if (chip) { sub.appendChild(chip); }
        return true;
    }

    function quitarPendiente(boton) {
        if (!window.confirm('¿Quitar el ' + (S.tab === 'CI' ? 'CI' : 'documento de seguro') + ' anexado? Se borrará del servidor.')) { return; }
        boton.disabled = true;
        var fd = new FormData();
        fd.append('accion', 'quitar_pendiente'); fd.append('tp', D.tp); fd.append('tipo', S.tab);
        fetch(D.api, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.ok) { throw new Error(j.mensaje || 'No se pudo quitar.'); }
                avisarOpener();
                recargar();
            })
            .catch(function (err) { boton.disabled = false; toast(err.message || 'No se pudo quitar.'); });
    }

    if (!D.pendiente || cargarDatosFormulario()) { seleccionarTab(S.tab); }
})();
