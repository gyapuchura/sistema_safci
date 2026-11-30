/*
 * Botones [CI] [SEGURO] (comun/inc_documento_paciente.php).
 * - Abren la ventana de documentos (comun/documento_paciente.php) como las demás ventanas del sistema.
 * - Cuando la ventana guarda o el usuario abre una versión nueva, avisa con postMessage y aquí se
 *   actualizan los colores sin recargar la pantalla.
 * - .pd-aviso (confirmación del formulario de referencia): muestra qué documentos faltan al abrirla.
 * - Atención NCF (paciente nuevo, .pd-plantilla-ncf): los botones se copian a la tarjeta "INFORMACIÓN DE
 *   FILIACIÓN" del formulario cargado y se activan recién cuando la cédula está resuelta (CI libre,
 *   "registrar como nuevo" o CI 0 con nombres y fecha). Lo anexado queda PENDIENTE hasta guardar.
 * - Después de guardar (.pd-docs[data-pd-asociar]): asocia los pendientes de esa pestaña al paciente creado.
 */
(function () {
    'use strict';
    if (window.PDBotones) { return; }

    var BASE = '../comun/';
    var API = BASE + 'documento_paciente_api.php';
    var NOMBRES = { CI: 'CI', SEGURO: 'SEGURO' };
    var CLAVE_FORM = 'pd_ncf_form';   // sessionStorage: es por pestaña

    function guardarSesion(k, v) { try { if (v) { sessionStorage.setItem(k, v); } else { sessionStorage.removeItem(k); } } catch (e) { /* sin almacenamiento */ } }
    function leerSesion(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
    function esc(t) {
        return String(t === null || t === undefined ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fechaTexto(iso) { if (!iso) { return 'sin fecha'; } var p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
    function post(datos) {
        var fd = new FormData();
        Object.keys(datos).forEach(function (k) {
            if (Array.isArray(datos[k])) { datos[k].forEach(function (v) { fd.append(k + '[]', v); }); }
            else { fd.append(k, datos[k]); }
        });
        return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }

    function abrirUrl(url, nombre) {
        var w = Math.min(1320, screen.availWidth - 40);
        var h = Math.min(900, screen.availHeight - 60);
        var left = (screen.availLeft || 0) + Math.max(0, (screen.availWidth - w) / 2);
        var top = (screen.availTop || 0) + Math.max(0, (screen.availHeight - h) / 2);
        var win = window.open(url, nombre, 'width=' + w + ',height=' + h + ',top=' + top + ',left=' + left + ',scrollbars=yes,resizable=yes');
        if (win) { try { win.focus(); } catch (e) { /* nada */ } }
        else { window.location.href = url; }   // ventanas emergentes bloqueadas: se abre en la misma pestaña
    }

    function abrir(token, tipo, idnombre, anexar) {
        abrirUrl(BASE + 'documento_paciente.php?t=' + encodeURIComponent(token) + '&tab=' + encodeURIComponent(tipo) + (anexar ? '&anexar=1' : ''),
                 'pd_docs_' + idnombre);
    }

    function estado(token) {
        return fetch(API + '?accion=estado&t=' + encodeURIComponent(token), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) { return j && j.ok ? j.estado : null; })
            .catch(function () { return null; });
    }

    function pintar(grupo, est) {
        if (!est) { return; }
        var editar = grupo.getAttribute('data-pd-editar') === '1';
        Array.prototype.forEach.call(grupo.querySelectorAll('.pd-btn'), function (b) {
            var e = est[b.getAttribute('data-pd-tipo')];
            if (!e) { return; }
            b.classList.toggle('pd-si', e.tiene);
            b.classList.toggle('pd-no', !e.tiene);
            b.classList.toggle('pd-nuevo', !!e.nuevo);
            b.disabled = !e.tiene && !editar;
            b.title = e.tiene ? (e.nuevo ? 'Hay una versión más reciente que la enviada con la referencia'
                                         : (e.vencido ? 'Documento vencido el ' + e.vencimiento : 'Ver documento'))
                              : (editar ? 'Anexar documento' : 'No anexado');
        });
        pintarVencido(grupo, est, editar);
    }

    /** Documentos vencidos: no limitan la atención, pero se avisa junto a los botones en todas las pantallas. */
    function vencidos(est) {
        return Object.keys(NOMBRES).filter(function (t) { return est[t] && est[t].tiene && est[t].vencido; });
    }
    function textoVencido(est, lista) {
        if (lista.length === 2) { return 'CI y seguro vencidos'; }
        return (lista[0] === 'CI' ? 'CI' : 'Seguro') + ' vencido el ' + est[lista[0]].vencimiento;
    }
    function pintarVencido(grupo, est, editar) {
        var chip = grupo.querySelector('.pd-vencido');
        var lista = vencidos(est);
        if (!lista.length) { if (chip) { chip.parentNode.removeChild(chip); } return; }
        if (!chip) { chip = document.createElement('span'); chip.className = 'pd-vencido'; grupo.appendChild(chip); }
        chip.setAttribute('role', 'status');
        chip.title = lista.map(function (t) { return (t === 'CI' ? 'CI' : 'Seguro') + ' vencido el ' + est[t].vencimiento; }).join(' · ')
                   + '. No impide la atención.';
        var html = '<i class="fas fa-exclamation-triangle"></i> <span>' + esc(textoVencido(est, lista))
            + (editar ? ' · se recomienda ' + (lista.length === 2 ? 'actualizarlos' : 'actualizarlo') : '') + '</span>'
            + (editar ? '<button type="button" class="pd-vencido-accion" data-pd-actualizar="' + lista[0] + '">Actualizar</button>' : '');
        if (chip.getAttribute('data-html') !== html) { chip.innerHTML = html; chip.setAttribute('data-html', html); }   // sin redibujar si no cambió
    }

    function refrescar(idnombre) {
        var sel = '.pd-docs[data-pd-token]' + (idnombre ? '[data-pd-idnombre="' + idnombre + '"]' : '');
        Array.prototype.forEach.call(document.querySelectorAll(sel), function (g) {
            estado(g.getAttribute('data-pd-token')).then(function (est) { pintar(g, est); });
        });
        var avisos = '.pd-aviso' + (idnombre ? '[data-pd-idnombre="' + idnombre + '"]' : '');
        Array.prototype.forEach.call(document.querySelectorAll(avisos), function (a) {
            if (a.getAttribute('data-pd-cargado') === '1') { cargarAviso(a); }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Ventana interna simple (avisos de documentos pendientes)            */
    /* ------------------------------------------------------------------ */
    function dialogo(titulo, cuerpoHtml, botones) {
        var capa = document.createElement('div');
        capa.className = 'pd-capa';
        capa.innerHTML = '<div class="pd-dialogo" role="dialog" aria-modal="true"><div class="pd-dialogo-cab"><i class="fas fa-paperclip"></i> ' + esc(titulo) + '</div>'
            + '<div class="pd-dialogo-cuerpo">' + cuerpoHtml + '</div><div class="pd-dialogo-pie"></div></div>';
        var pie = capa.querySelector('.pd-dialogo-pie');
        botones.forEach(function (b) {
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'btn btn-sm ' + (b.clase || 'btn-secondary');
            el.innerHTML = b.texto;
            el.addEventListener('click', function () { b.accion(cerrar, el); });
            pie.appendChild(el);
        });
        function cerrar() { if (capa.parentNode) { capa.parentNode.removeChild(capa); } }
        document.body.appendChild(capa);
        return { capa: capa, cerrar: cerrar };
    }

    function aviso(texto, clase) {
        var t = document.createElement('div');
        t.className = 'pd-toast ' + (clase || '');
        t.innerHTML = texto;
        document.body.appendChild(t);
        setTimeout(function () { t.classList.add('ver'); }, 20);
        setTimeout(function () { t.classList.remove('ver'); setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 300); }, 6000);
    }

    /* ------------------------------------------------------------------ */
    /* Confirmación del formulario de referencia                           */
    /* ------------------------------------------------------------------ */
    function cargarAviso(caja) {
        caja.setAttribute('data-pd-cargado', '1');
        var token = caja.getAttribute('data-pd-token');
        estado(token).then(function (est) {
            if (!est) { caja.innerHTML = ''; return; }
            var faltan = [], venc = vencidos(est);
            Object.keys(NOMBRES).forEach(function (t) { if (!est[t] || !est[t].tiene) { faltan.push(t); } });
            // Una línea por documento: anexado (vigente / vencido) o falta. Verde si están los dos, aunque alguno
            // haya vencido (el vencimiento se muestra como advertencia); amarillo solo si falta alguno.
            var filas = Object.keys(NOMBRES).map(function (t) {
                var e = est[t];
                if (!e || !e.tiene) {
                    return '<div class="pd-aviso-fila falta"><i class="fas fa-times-circle"></i><span><strong>' + t + '</strong> falta anexar</span></div>';
                }
                if (e.vencido) {
                    return '<div class="pd-aviso-fila vencido"><i class="fas fa-check-circle"></i><span><strong>' + t + '</strong> anexado · '
                         + '<span class="pd-aviso-venc"><i class="fas fa-exclamation-triangle"></i> vencido el ' + esc(e.vencimiento)
                         + ' (se recomienda actualizarlo)</span></span></div>';
                }
                return '<div class="pd-aviso-fila ok"><i class="fas fa-check-circle"></i><span><strong>' + t + '</strong> anexado'
                     + (e.vencimiento ? ' · vigente hasta ' + esc(e.vencimiento) : '') + '</span></div>';
            });
            var tipo = faltan.length ? faltan[0] : (venc.length ? venc[0] : '');
            var boton = tipo ? '<div class="pd-aviso-acciones"><button type="button" class="btn btn-sm '
                + (faltan.length ? 'btn-warning' : 'btn-outline-secondary') + ' pd-aviso-anexar">'
                + '<i class="fas fa-paperclip"></i> ' + (faltan.length ? 'Anexar ' + tipo : 'Actualizar ' + tipo) + '</button></div>' : '';
            caja.innerHTML = '<div class="pd-aviso-caja ' + (faltan.length ? 'pd-aviso-falta' : 'pd-aviso-ok') + '"><div class="pd-aviso-cuerpo">'
                + '<div class="pd-aviso-titulo">Documentos del paciente</div>' + filas.join('')
                + (faltan.length ? '<div class="pd-aviso-nota">Puede registrar la referencia igual.</div>' : '')
                + boton + '</div></div>';
            var b = caja.querySelector('.pd-aviso-anexar');
            if (b) { b.addEventListener('click', function () { abrir(token, tipo, caja.getAttribute('data-pd-idnombre'), true); }); }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Atención NCF: paciente nuevo (documentos pendientes)                */
    /* ------------------------------------------------------------------ */
    var NCF = { plantilla: null, est: null, ultimo: null };

    function ncfContenedor() { return document.getElementById('tipo_atencion_nfc') || document; }
    function ncfCampos() {
        var c = ncfContenedor();
        var v = function (n) { var x = c.querySelector("[name='" + n + "']"); return x ? String(x.value || '').trim() : ''; };
        return { ci: v('ci'), complemento: v('complemento'), nombre: v('nombre'), paterno: v('paterno'),
                 materno: v('materno'), fecha_nac: v('fecha_nac'), idgenero: v('idgenero') };
    }
    function ncfGrupo() { return ncfContenedor().querySelector('.pd-ncf'); }

    /** ¿Se puede anexar? Solo con la cédula resuelta por la ventana de "cédula ya registrada". */
    function ncfListo(f) {
        if (f.ci === '') { return 'Escriba primero el CI del paciente (0 si no tiene)'; }
        if (f.ci === '0') {
            return (f.nombre && (f.paterno || f.materno) && f.fecha_nac) ? '' : 'Escriba nombres, apellidos y fecha de nacimiento del paciente';
        }
        var rev = window.ncfRevisado ? window.ncfRevisado[f.ci] : null;
        if (rev !== 'libre' && rev !== 'confirmado') { return 'Resuelva primero la cédula: revise la ventana de cédula registrada'; }
        return f.fecha_nac ? '' : 'Escriba la fecha de nacimiento del paciente';
    }

    function ncfActualizar() {
        var g = ncfGrupo();
        if (!g) { return; }
        var motivo = ncfListo(ncfCampos());
        Array.prototype.forEach.call(g.querySelectorAll('.pd-btn'), function (b) {
            var e = NCF.est ? NCF.est[b.getAttribute('data-pd-tipo')] : null;
            var tiene = !!(e && e.tiene);
            b.classList.toggle('pd-si', tiene);
            b.classList.toggle('pd-no', !tiene);
            b.disabled = !tiene && motivo !== '';
            b.title = tiene ? 'Ver documento anexado (se asociará al guardar la atención)' : (motivo || 'Anexar documento');
        });
        if (NCF.est) { pintarVencido(g, NCF.est, true); }
    }

    function ncfEstado() {
        var tp = NCF.plantilla.getAttribute('data-pd-tp');
        return fetch(API + '?accion=estado_pendiente&tp=' + encodeURIComponent(tp), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j || !j.ok) { return; }
                NCF.est = j.estado;
                var hay = Object.keys(j.estado).some(function (t) { return j.estado[t].tiene; });
                // Esta pestaña tiene documentos pendientes: la pantalla posterior a guardar los asociará
                guardarSesion(CLAVE_FORM, hay ? NCF.plantilla.getAttribute('data-pd-form') : null);
                ncfActualizar();
            }).catch(function () { /* sin conexión */ });
    }

    function ncfHuellaDistinta(h, f) {
        if (!h) { return false; }
        var ci = parseInt(f.ci || '0', 10) || 0;
        if (ci !== (parseInt(h.ci, 10) || 0) || (f.fecha_nac || '') !== (h.fecha_nac || '')) { return true; }
        if (ci === 0) {
            var n = function (s) { return String(s || '').toUpperCase().replace(/\s+/g, ' ').trim(); };
            return n(f.nombre) !== n(h.nombres) || n(f.paterno) !== n(h.paterno) || n(f.materno) !== n(h.materno);
        }
        return false;
    }

    /** El médico cambió el CI / fecha / nombres después de anexar: mantener (para los datos nuevos) o quitar. */
    function ncfRevisarCambio() {
        if (!NCF.est) { return; }
        var f = ncfCampos(), tipos = [], h = null;
        Object.keys(NCF.est).forEach(function (t) {
            var e = NCF.est[t];
            if (e.tiene && ncfHuellaDistinta(e.huella, f)) { tipos.push(t); h = e.huella; }
        });
        if (!tipos.length || NCF.dialogo) { return; }
        var tp = NCF.plantilla.getAttribute('data-pd-tp');
        var cuerpo = '<p>Los documentos anexados (<b>' + tipos.join(' y ') + '</b>) se anexaron para:</p>'
            + '<p class="pd-dato-huella">CI <b>' + esc(h.ci || 'sin CI') + '</b> · Nac. <b>' + esc(fechaTexto(h.fecha_nac)) + '</b>'
            + (parseInt(h.ci, 10) ? '' : ' · ' + esc([h.nombres, h.paterno, h.materno].join(' '))) + '</p>'
            + '<p>Ahora el formulario dice:</p><p class="pd-dato-huella">CI <b>' + esc(f.ci || 'sin CI') + '</b> · Nac. <b>' + esc(fechaTexto(f.fecha_nac)) + '</b>'
            + (parseInt(f.ci, 10) ? '' : ' · ' + esc([f.nombre, f.paterno, f.materno].join(' '))) + '</p>'
            + '<p class="small text-muted mb-0">Si solo corrigió un error de escritura, mantenga los documentos. Si es otro paciente, quítelos.</p>';
        NCF.dialogo = dialogo('Cambiaron los datos del paciente', cuerpo, [
            { texto: '<i class="fas fa-trash-alt"></i> Quitar documentos', clase: 'btn-outline-danger', accion: function (cerrar, el) {
                el.disabled = true;
                Promise.all(tipos.map(function (t) { return post({ accion: 'quitar_pendiente', tp: tp, tipo: t }); }))
                    .then(function () { cerrar(); NCF.dialogo = null; ncfEstado(); });
            } },
            { texto: '<i class="fas fa-check"></i> Mantener para los datos nuevos', clase: 'btn-primary', accion: function (cerrar, el) {
                el.disabled = true;
                var d = ncfCampos();
                d.accion = 'huella_pendiente'; d.tp = tp;
                post(d).then(function () { cerrar(); NCF.dialogo = null; ncfEstado(); });
            } }
        ]);
    }

    function ncfColocar() {
        var c = ncfContenedor();
        var ci = c.querySelector("input[name='ci']");
        if (!ci || ncfGrupo()) { return; }
        var tarjeta = ci.closest('.card');
        var cab = tarjeta ? tarjeta.querySelector('.card-header') : null;
        if (!cab) { return; }
        var g = NCF.plantilla.cloneNode(true);
        g.hidden = false;
        g.classList.remove('pd-plantilla-ncf');
        g.classList.add('pd-ncf');
        cab.classList.add('pd-encabezado');
        cab.appendChild(g);
        ['ci', 'fecha_nac', 'nombre', 'paterno', 'materno'].forEach(function (n) {
            var x = c.querySelector("[name='" + n + "']");
            if (x) { x.addEventListener('change', function () { setTimeout(ncfRevisarCambio, 50); }); }
        });
        ncfEstado();
    }

    function abrirPendiente(tipo, anexar) {
        // Los datos del paciente NO van en la dirección (quedarían en registros): la ventana los lee de este formulario
        var q = new URLSearchParams();
        q.set('tp', NCF.plantilla.getAttribute('data-pd-tp'));
        q.set('tab', tipo);
        if (anexar) { q.set('anexar', '1'); }
        abrirUrl(BASE + 'documento_paciente.php?' + q.toString(), 'pd_docs_ncf_' + NCF.plantilla.getAttribute('data-pd-form'));
    }

    function iniciarNcf() {
        NCF.plantilla = document.querySelector('.pd-plantilla-ncf');
        if (!NCF.plantilla) { return; }
        guardarSesion(CLAVE_FORM, null);   // formulario nuevo en esta pestaña
        var c = ncfContenedor();
        if (window.MutationObserver && c !== document) {
            new MutationObserver(function () { ncfColocar(); }).observe(c, { childList: true, subtree: true });
        }
        ncfColocar();
        setInterval(ncfActualizar, 700);   // sigue a la revisión de la cédula (ncfRevisado) sin modificarla
    }

    /* ------------------------------------------------------------------ */
    /* Después de guardar la atención NCF: asociar los pendientes          */
    /* ------------------------------------------------------------------ */
    function asociarPendientes(grupo, extra) {
        var form = leerSesion(CLAVE_FORM);
        if (!form) { return; }
        var datos = { accion: 'asociar_pendiente', t: grupo.getAttribute('data-pd-token'), form: form };
        Object.keys(extra || {}).forEach(function (k) { datos[k] = extra[k]; });
        post(datos).then(function (j) {
            if (!j || !j.ok) { return; }
            if (j.asociados && j.asociados.length) {
                aviso('<i class="fas fa-check-circle"></i> Se anexó al paciente: <b>' + j.asociados.join(' y ') + '</b>.', 'pd-toast-ok');
                refrescar(grupo.getAttribute('data-pd-idnombre'));
            }
            if (!j.distintos || !j.distintos.length) { guardarSesion(CLAVE_FORM, null); return; }
            var p = j.paciente, filas = j.distintos.map(function (d) {
                var h = d.huella;
                return '<div class="pd-distinto"><div><b>' + d.tipo + '</b> anexado para CI <b>' + esc(h.ci || 'sin CI') + '</b> · Nac. <b>' + esc(fechaTexto(h.fecha_nac)) + '</b></div>'
                     + '<a href="' + BASE + esc(d.url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="fas fa-eye"></i> Ver</a></div>';
            }).join('');
            var tipos = j.distintos.map(function (d) { return d.tipo; });
            dialogo('Revise los documentos anexados', '<p>El paciente se registró como <b>' + esc(p.nombre) + '</b> (CI <b>' + esc(p.ci || 'sin CI') + '</b> · Nac. <b>'
                + esc(fechaTexto(p.fecha_nac)) + '</b>), pero estos documentos se anexaron con otros datos:</p>' + filas
                + '<p class="small text-muted mb-0">Ábralos con <b>Ver</b>. Si son de este paciente, asócielos; si no, descártelos.</p>', [
                { texto: '<i class="fas fa-trash-alt"></i> Descartar', clase: 'btn-outline-danger', accion: function (cerrar) { cerrar(); asociarPendientes(grupo, { descartar: tipos }); } },
                { texto: '<i class="fas fa-link"></i> Asociar al paciente', clase: 'btn-primary', accion: function (cerrar) { cerrar(); asociarPendientes(grupo, { asociar: tipos }); } }
            ]);
        }).catch(function () { /* se intentará al volver a cargar la pantalla */ });
    }

    /* ------------------------------------------------------------------ */
    /* Eventos                                                             */
    /* ------------------------------------------------------------------ */
    document.addEventListener('click', function (ev) {
        var act = ev.target.closest ? ev.target.closest('[data-pd-actualizar]') : null;
        if (act) {
            var ga = act.closest('.pd-docs');
            ev.preventDefault();
            if (ga.hasAttribute('data-pd-tp')) { abrirPendiente(act.getAttribute('data-pd-actualizar'), true); return; }
            abrir(ga.getAttribute('data-pd-token'), act.getAttribute('data-pd-actualizar'), ga.getAttribute('data-pd-idnombre'), true);
            return;
        }
        var b = ev.target.closest ? ev.target.closest('.pd-btn') : null;
        if (!b || b.disabled) { return; }
        var g = b.closest('.pd-docs');
        if (!g) { return; }
        ev.preventDefault();
        if (g.hasAttribute('data-pd-tp')) { abrirPendiente(b.getAttribute('data-pd-tipo')); return; }
        abrir(g.getAttribute('data-pd-token'), b.getAttribute('data-pd-tipo'), g.getAttribute('data-pd-idnombre'));
    });

    window.addEventListener('message', function (ev) {
        if (ev.origin !== window.location.origin || !ev.data || ev.data.pd !== 'actualizado') { return; }
        if (ev.data.pendiente) { if (NCF.plantilla) { ncfEstado(); } return; }
        refrescar(ev.data.idnombre);
    });

    function iniciar() {
        // Estado con el que se dibujó la pantalla: aviso de vencido sin esperar otra consulta
        Array.prototype.forEach.call(document.querySelectorAll('.pd-docs[data-pd-estado]'), function (g) {
            try { pintar(g, JSON.parse(g.getAttribute('data-pd-estado'))); } catch (e) { /* estado ilegible: sin aviso */ }
        });
        Array.prototype.forEach.call(document.querySelectorAll('.pd-aviso'), function (caja) {
            var modal = caja.closest('.modal');
            if (modal && window.jQuery) {
                window.jQuery(modal).on('show.bs.modal', function () { cargarAviso(caja); });
            } else {
                cargarAviso(caja);
            }
        });
        iniciarNcf();
        var g = document.querySelector('.pd-docs[data-pd-asociar="1"]');
        if (g) { asociarPendientes(g); }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); }
    else { iniciar(); }

    window.PDBotones = { abrir: abrir, refrescar: refrescar, ncfDatos: function () { return NCF.plantilla ? ncfCampos() : null; } };
})();
