/*
 * Lector de documentos del paciente (CI / SEGURO): todo ocurre en el navegador, nada sale a internet.
 *   - OCR con Tesseract (vendor/tesseract, idioma español), texto de PDF con pdf.js, QR con jsQR.
 *   - Reconocedores: CI nuevo (incluye la franja de lectura automática IDBOL... con dígitos de control),
 *     CI antiguo, formulario SUS (digital o llenado a mano) y un reconocedor genérico para otros seguros
 *     (Cajas): institución, fechas y su significado por las palabras cercanas, CI y nombre del paciente.
 *   - Armado del PDF: CI anverso + reverso en una hoja Carta a tamaño real (8,5 x 5,5 cm), sin pie;
 *     seguros: fotos (una por hoja) y PDF unidos; un PDF solo se conserva tal cual.
 * El resultado solo ADVIERTE; el médico siempre puede guardar.
 */
(function (raiz) {
    'use strict';

    /* ================================================================== */
    /* Análisis de texto (funciones puras; también se pueden probar en Node) */
    /* ================================================================== */

    var MESES = { ENERO: 1, FEBRERO: 2, MARZO: 3, ABRIL: 4, MAYO: 5, JUNIO: 6, JULIO: 7, AGOSTO: 8,
                  SEPTIEMBRE: 9, SETIEMBRE: 9, OCTUBRE: 10, NOVIEMBRE: 11, DICIEMBRE: 12 };
    var VACIAS = { DE: 1, LA: 1, DEL: 1, LOS: 1, LAS: 1, Y: 1, VDA: 1, VIUDA: 1 };

    function normalizar(t) {
        t = String(t || '').toUpperCase();
        if (t.normalize) { t = t.normalize('NFD').replace(/[̀-ͯ]/g, ''); }
        t = t.replace(/[«»]/g, '<<').replace(/[‹›]/g, '<');
        t = t.replace(/[^A-Z0-9<\/\-.:,\n ]/g, ' ');
        return t.split('\n').map(function (l) { return l.replace(/[ \t]+/g, ' ').trim(); }).join('\n');
    }

    function palabras(t) {
        return normalizar(t).split(/[^A-Z]+/).filter(function (p) { return p.length >= 2; });
    }

    function legible(t) {
        return palabras(t).filter(function (p) { return p.length >= 3; }).length >= 8;
    }

    function lev(a, b) {
        if (a === b) { return 0; }
        var m = a.length, n = b.length, i, j, prev, cur, tmp;
        if (!m) { return n; }
        if (!n) { return m; }
        prev = [];
        for (j = 0; j <= n; j++) { prev[j] = j; }
        for (i = 1; i <= m; i++) {
            cur = [i];
            for (j = 1; j <= n; j++) {
                cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            }
            tmp = prev; prev = cur; cur = tmp;
        }
        return prev[n];
    }

    function fechaISO(a, m, d) {
        var f = new Date(Date.UTC(a, m - 1, d));
        if (f.getUTCFullYear() !== a || f.getUTCMonth() !== m - 1 || f.getUTCDate() !== d) { return null; }
        return a + '-' + (m < 10 ? '0' : '') + m + '-' + (d < 10 ? '0' : '') + d;
    }

    function fechaTexto(iso) {
        if (!iso) { return ''; }
        var p = iso.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    /** Número del mes a partir de la palabra leída (exacta o con un error de OCR). */
    function mesDe(palabra) {
        var p = String(palabra).replace(/0/g, 'O').replace(/1/g, 'I');
        if (MESES[p]) { return MESES[p]; }
        var mejor = 0, dist = 9;
        Object.keys(MESES).forEach(function (nombre) {
            var d = lev(p, nombre);
            if (d < dist) { dist = d; mejor = MESES[nombre]; }
        });
        return (dist <= 1 || (p.length >= 6 && dist <= 2)) ? mejor : 0;
    }

    function anioCompleto(aa, hoy) {
        var actual = parseInt(hoy.slice(2, 4), 10);
        return aa > actual + 10 ? 1900 + aa : 2000 + aa;
    }

    /* ---------- Nombre del paciente ---------- */
    function tokens(texto) {
        return palabras(texto).filter(function (p) { return p.length >= 3 && !VACIAS[p]; });
    }

    function encontrarPalabra(lista, palabra) {
        var tolera = palabra.length >= 7 ? 2 : (palabra.length >= 4 ? 1 : 0);
        for (var i = 0; i < lista.length; i++) {
            if (lista[i] === palabra) { return true; }
            if (tolera && Math.abs(lista[i].length - palabra.length) <= tolera && lev(lista[i], palabra) <= tolera) { return true; }
        }
        return false;
    }

    function revisarNombre(texto, pac) {
        var lista = palabras(texto);
        var nom = tokens(pac.nombres), pat = tokens(pac.paterno), mat = tokens(pac.materno);
        var hallados = 0;
        var nomOk = nom.filter(function (p) { var s = encontrarPalabra(lista, p); if (s) { hallados++; } return s; }).length;
        var patOk = pat.length ? pat.every(function (p) { return encontrarPalabra(lista, p); }) : null;
        var matOk = mat.length ? mat.every(function (p) { return encontrarPalabra(lista, p); }) : null;
        if (patOk) { hallados++; }
        if (matOk) { hallados++; }
        // ok: algún nombre + algún apellido. parcial: solo nombres. apellido: SOLO un apellido (no basta: dos
        // personas distintas pueden compartirlo, p. ej. VISCARRA). no: nada.
        var estado = 'no';
        if (nomOk > 0 && (patOk || matOk)) { estado = 'ok'; }
        else if (nomOk > 0) { estado = 'parcial'; }
        else if (patOk || matOk) { estado = 'apellido'; }
        var apellidos = [];
        if (patOk) { apellidos.push(pat.join(' ')); }
        if (matOk) { apellidos.push(mat.join(' ')); }
        return { estado: estado, nombres: nomOk + '/' + nom.length, paterno: patOk, materno: matOk, apellidos: apellidos };
    }

    /** Nombre escrito en el documento (para mostrarlo cuando no coincide). Vacío si no se reconoce con seguridad. */
    function limpiarNombre(s) {
        s = String(s || '').replace(/\b(FECHA|SEXO|BOLIVIANO|EXTRANJERO|ESTADO|UD|AP|NOMBRES?|APELLIDOS?|NACIDO|NACIDA|EN|C\.?I)\b.*$/, '')
                           .replace(/[^A-Z ]/g, ' ').replace(/\s+/g, ' ').trim();
        var p = s.split(' ').filter(function (x) { return x.length >= 2; });
        return (p.length >= 2 && p.length <= 6) ? p.join(' ') : '';
    }
    function extraerNombre(t) {
        var m;
        // CI antiguo (reverso): "... e impresión pertenece  A: HECTOR GUACHALLA VISCARRA"
        if ((m = t.match(/(?:^|\n)\s*A\s*[:.]\s*([A-Z][A-Z ]{4,60})/))) { var a = limpiarNombre(m[1]); if (a) { return a; } }
        // CI nuevo (anverso): NOMBRES / valor / APELLIDOS / valor
        if ((m = t.match(/NOMBRES?\s*:?\s*\n\s*([A-Z][A-Z ]{2,40})\s*\n\s*APELLIDOS?\s*:?\s*\n\s*([A-Z][A-Z ]{2,40})/))) {
            var b = limpiarNombre(m[1] + ' ' + m[2]); if (b) { return b; }
        }
        // Formularios (SUS y otros): AP. PATERNO: x  AP. MATERNO: y  NOMBRES: z
        var campo = function (re) { var x = t.match(re); return x ? limpiarNombre(x[1] + ' X').replace(/ X$/, '') : ''; };
        var nom = campo(/NOMBRES?\s*:\s*([A-Z]+(?: [A-Z]+){0,2})/), pat = campo(/AP\.?\s*PATERNO\s*:\s*([A-Z]+(?: [A-Z]+)?)/),
            mat = campo(/AP\.?\s*MATERNO\s*:\s*([A-Z]+(?: [A-Z]+)?)/);
        if (nom && (pat || mat)) { return limpiarNombre([nom, pat, mat].join(' ')); }
        // Genérico: "NOMBRE: ..." / "NOMBRE COMPLETO:" (página del SUS, carnets de Cajas)
        if ((m = t.match(/NOMBRE(?: COMPLETO)?\s*:\s*\n?\s*([A-Z][A-Z ]{4,60})/))) { return limpiarNombre(m[1]); }
        return '';
    }

    /* ---------- CI ---------- */
    function numeros(t) {
        var salida = {}, m, re = /\d[\d .]{3,14}\d/g;
        while ((m = re.exec(t)) !== null) {
            var c = m[0].replace(/[ .]/g, '');
            if (c.length >= 5 && c.length <= 10) { salida[c] = 1; }
            (m[0].match(/\d{5,10}/g) || []).forEach(function (x) { salida[x] = 1; });
        }
        return Object.keys(salida);
    }

    // Renglones cuyos números NO son el CI: dirección, serie/sección del carnet, teléfonos, códigos
    var RE_NO_CI = /DOMICILIO|DIRECCION|\bAV\b|AVENIDA|CALLE|\bZ\b|ZONA|BARRIO|EDIFICIO|TELEFONO|CELULAR|REFERENCIA|CODIGO|SERIE|SECCION|MATRICULA/;

    /** Números rotulados como CI / N° fuera de los renglones de dirección; el más parecido al del paciente primero. */
    function ciRotulado(t, propio) {
        var re = /(?:C\.? ?I\.?|CEDULA(?: DE IDENTIDAD)?|\bNRO\.?|\bN[O]?\.?|NUMERO)\s*(?:DE\s*C\.? ?I\.?)?\s*[:.]?\s*(\d[\d .]{3,11}\d)/g, m;
        var candidatos = [];
        t.split('\n').forEach(function (linea) {
            if (RE_NO_CI.test(linea)) { return; }
            re.lastIndex = 0;
            while ((m = re.exec(linea)) !== null) {
                var c = m[1].replace(/[ .]/g, '');
                // "No. 7012945 1346052": dos números seguidos no son uno solo; se toma el primer grupo
                if (c.length > 10) { c = m[1].split(/[ .]/)[0]; }
                if (c.length >= 5 && c.length <= 10 && candidatos.indexOf(c) < 0) { candidatos.push(c); }
            }
        });
        if (propio && candidatos.length > 1) {
            candidatos.sort(function (a, b) { return lev(a, propio) - lev(b, propio); });
        }
        return candidatos[0] || '';
    }

    function revisarCI(t, pac) {
        var propio = pac.ci > 0 ? String(pac.ci) : '';
        var leido = ciRotulado(t, propio);
        if (!propio) {
            return { estado: leido ? 'info' : 'na', leido: leido };
        }
        if (numeros(t).indexOf(propio) >= 0) { return { estado: 'ok', leido: propio }; }
        if (leido && leido !== propio) {
            return { estado: 'warn', leido: leido, parecido: lev(leido, propio) <= 1 };
        }
        return { estado: 'na', leido: leido };
    }

    /* ---------- Fechas y su significado ---------- */
    var ROTULOS = [
        // Con tolerancia a errores de lectura en letra chica: VANCE, VENGE, VENCO... / EXPECIOR, EXPEADO, EXPECOR...
        { tipo: 'vencimiento', re: /VENCIMIENTO|VENCID[OA]|VENCE|\bV[EA]N[CG][EAO]\b|EXPIRACION|EXPIR[AO]|VIGENCIA|VIGENTE HASTA|VALID[OA] HASTA|VALIDEZ|HASTA/g },
        { tipo: 'nacimiento', re: /NACIMIENTO|NACID[OA]|\bNAC\b/g },
        { tipo: 'emision', re: /EMISION|EMITID[OA]|EXPEDICION|EXPEDID[OA]|\bEXP[EA][A-Z]{2,5}\b|AFILIACION|INSCRIPCION|RECEPCION|REPORTE|\bALTA\b/g }
    ];

    function fechas(t, hoy) {
        var eventos = [], m, re;
        ROTULOS.forEach(function (r) {
            r.re.lastIndex = 0;
            while ((m = r.re.exec(t)) !== null) { eventos.push({ pos: m.index, fin: m.index + m[0].length, rotulo: r.tipo }); }
        });
        re = /(\d{1,2})\s*[\/\-.]\s*(\d{1,2})\s*[\/\-.]\s*(\d{4}|\d{2})(?!\d)/g;
        while ((m = re.exec(t)) !== null) {
            if (m.index > 0 && /\d/.test(t.charAt(m.index - 1))) { continue; }
            var a = m[3].length === 2 ? anioCompleto(parseInt(m[3], 10), hoy) : parseInt(m[3], 10);
            var iso = fechaISO(a, parseInt(m[2], 10), parseInt(m[1], 10));
            if (iso && a >= 1900 && a <= 2100) { eventos.push({ pos: m.index, fin: m.index + m[0].length, fecha: iso }); }
        }
        // "8 de Mayo de 2028"; tolera un carácter mal leído en el mes (MAY0, MAVO, JUNlO...) y "de" faltante
        re = /(\d{1,2})\s+(?:DE\s+)?([A-Z0-9]{4,10})\s+(?:DE|DEL)?\s*(\d{4})/g;
        while ((m = re.exec(t)) !== null) {
            var mes = mesDe(m[2]);
            var iso2 = mes ? fechaISO(parseInt(m[3], 10), mes, parseInt(m[1], 10)) : null;
            if (iso2) { eventos.push({ pos: m.index, fin: m.index + m[0].length, fecha: iso2 }); }
        }
        eventos.sort(function (x, y) { return x.pos - y.pos; });
        // Cada fecha toma el rótulo pendiente más antiguo (rótulos seguidos y luego sus fechas, como en el CI nuevo)
        var pendientes = [], salida = [];
        eventos.forEach(function (e) {
            if (e.rotulo) { pendientes.push(e); return; }
            pendientes = pendientes.filter(function (r) { return e.pos - r.fin <= 80; });
            var r = pendientes.shift();
            salida.push({ fecha: e.fecha, tipo: r ? r.rotulo : 'otra', pos: e.pos });
        });
        // Respaldo: sin vencimiento rotulado, dos fechas sin rótulo cercanas (misma línea o la siguiente) y separadas
        // por 1 a 15 años son "emisión ... vencimiento" (p. ej. "Expedido 25/09/2020  Vence 25/09/2025" mal leído)
        if (!salida.some(function (s) { return s.tipo === 'vencimiento'; })) {
            var otras = salida.filter(function (s) { return s.tipo === "otra" || s.tipo === "emision"; });
            for (var i = 0; i + 1 < otras.length; i++) {
                var x = otras[i], y = otras[i + 1];
                if (y.tipo !== "otra") { continue; }
                var anios = (Date.parse(y.fecha) - Date.parse(x.fecha)) / 31557600000;
                if (y.pos - x.pos <= 90 && anios >= 1 && anios <= 15) { x.tipo = 'emision'; y.tipo = 'vencimiento'; break; }
            }
        }
        // Sin repetidos (el carnet se lee dos veces): una fecha con rótulo gana a la misma fecha sin rótulo
        var vistas = {};
        salida.forEach(function (s) { if (s.tipo !== 'otra') { vistas[s.fecha] = true; } });
        var unicas = {};
        return salida.filter(function (s) {
            var clave = s.fecha + '|' + s.tipo;
            if (unicas[clave] || (s.tipo === 'otra' && vistas[s.fecha])) { return false; }
            unicas[clave] = true;
            return true;
        }).map(function (s) { return { fecha: s.fecha, tipo: s.tipo }; });
    }

    /* ---------- Franja de lectura automática del CI nuevo (IDBOL...) ---------- */
    function digitoControl(s) {
        var pesos = [7, 3, 1], suma = 0;
        for (var i = 0; i < s.length; i++) {
            var c = s.charAt(i), v;
            if (c >= '0' && c <= '9') { v = c.charCodeAt(0) - 48; }
            else if (c >= 'A' && c <= 'Z') { v = c.charCodeAt(0) - 55; }
            else { v = 0; }
            suma += v * pesos[i % 3];
        }
        return String(suma % 10);
    }

    function franjaMRZ(t, hoy) {
        var lineas = normalizar(t).split('\n').map(function (l) { return l.replace(/\s+/g, ''); });
        var res = null;
        lineas.forEach(function (l) {
            var m = l.replace(/O/g, '0').match(/(\d{6})(\d)([MF<])(\d{6})(\d)B0L/);
            if (!m || res) { return; }
            var dobOk = digitoControl(m[1]) === m[2], expOk = digitoControl(m[4]) === m[5];
            var aa = parseInt(m[1].slice(0, 2), 10), actual = parseInt(hoy.slice(2, 4), 10);
            res = {
                nacimiento: dobOk ? fechaISO(aa > actual ? 1900 + aa : 2000 + aa, parseInt(m[1].slice(2, 4), 10), parseInt(m[1].slice(4, 6), 10)) : null,
                sexo: m[3] === '<' ? '' : m[3],
                vencimiento: expOk ? fechaISO(2000 + parseInt(m[4].slice(0, 2), 10), parseInt(m[4].slice(2, 4), 10), parseInt(m[4].slice(4, 6), 10)) : null,
                control: dobOk && expOk
            };
        });
        if (res) {
            lineas.forEach(function (l) {
                var n = l.match(/^([A-Z]+(?:<[A-Z]+)*)<<([A-Z]+(?:<[A-Z]+)*)/);
                if (n && l.indexOf('IDBOL') !== 0 && !res.apellidos) {
                    res.apellidos = n[1].replace(/</g, ' ');
                    res.nombres = n[2].replace(/</g, ' ');
                }
            });
        }
        return res;
    }

    /* ---------- Instituciones de seguro ---------- */
    var INSTITUCIONES = [
        [/SEGURO DELEGADO/, 'SEGURO DELEGADO (CNS)'],
        [/\bCEMES\b/, 'CEMES'],
        [/CAJA NACIONAL DE SALUD|\bC\.?N\.?S\b/, 'CAJA NACIONAL DE SALUD (CNS)'],
        [/CAJA PETROLERA/, 'CAJA PETROLERA DE SALUD (CPS)'],
        [/BANCA PRIVADA|\bCSBP\b/, 'CAJA DE SALUD DE LA BANCA PRIVADA (CSBP)'],
        [/BANCARIA ESTATAL|\bC\.?B\.?E\.?S\b/, 'CAJA BANCARIA ESTATAL DE SALUD'],
        [/CAJA DE (?:SALUD DE )?CAMINOS/, 'CAJA DE SALUD DE CAMINOS'],
        [/COSSMIL|SEGURO SOCIAL MILITAR/, 'CORPORACION DEL SEGURO SOCIAL MILITAR (COSSMIL)'],
        [/SEGURO SOCIAL UNIVERSITARIO|\bSSU\b/, 'SEGURO SOCIAL UNIVERSITARIO'],
        [/CORDES/, 'CAJA DE SALUD CORDES'],
        [/\bSINEC\b/, 'SINEC'],
        [/\bCAJA\b/, 'CAJA DE SALUD']
    ];
    var RE_SUS = /MS\s*\/?\s*SUS|SISTEMA UNICO DE SALUD|REGISTRO UNICO DE PERSONAS/;

    function institucion(t) {
        if (RE_SUS.test(t)) { return { subtipo: 'SUS', nombre: 'SISTEMA UNICO DE SALUD (SUS)' }; }
        for (var i = 0; i < INSTITUCIONES.length; i++) {
            if (INSTITUCIONES[i][0].test(t)) {
                var nombre = INSTITUCIONES[i][1];
                if (nombre === 'SEGURO SOCIAL UNIVERSITARIO') {
                    // el catálogo tiene uno por departamento: se agrega si el documento lo menciona
                    var dep = t.match(/\b(LA PAZ|COCHABAMBA|SANTA CRUZ|ORURO|POTOSI|CHUQUISACA|SUCRE|TARIJA|BENI|PANDO)\b/);
                    if (dep) { nombre += ' ' + (dep[1] === 'SUCRE' ? 'CHUQUISACA' : dep[1]); }
                }
                return { subtipo: 'CAJA', nombre: nombre };
            }
        }
        return { subtipo: '', nombre: '' };
    }

    function qrOficial(url) {
        return /^https?:\/\/([a-z0-9-]+\.)*minsalud\.gob\.bo(\/|$|\?)/i.test(String(url || ''));
    }

    /**
     * Análisis completo.
     *  tipo: 'CI' | 'SEGURO'
     *  f: { texto, anverso, reverso, tieneReverso (true/false/null si es PDF), digital (texto exacto del PDF), qr }
     *  pac: { ci, nombres, paterno, materno, fecha_nac, sexo }
     */
    function analizar(tipo, f, pac, hoy) {
        var t = normalizar(f.texto || '');
        var checks = [], datos = { digital: !!f.digital };
        var hayAdvertencia = false;
        function agregar(estado, titulo, detalle) {
            checks.push({ estado: estado, titulo: titulo, detalle: detalle || '' });
            if (estado === 'warn') { hayAdvertencia = true; }
        }
        var lee = legible(t);
        datos.legible = lee;
        var mrz = tipo === 'CI' ? franjaMRZ(f.texto || '', hoy) : null;
        if (mrz) { datos.mrz = mrz; }
        var tipoDoc = '';
        var inst = { subtipo: '', nombre: '' };

        /* ---- Qué documento es ---- */
        if (tipo === 'CI') {
            var kwAnv = /CEDULA DE IDENTIDAD|SERVICIO GENERAL DE IDENTIFICACION|FECHA DE EXPIRACION|FECHA DE EMISION|VALIDA HASTA|SERIE|SECCION/;
            var kwRev = /LUGAR DE NACIMIENTO|DOMICILIO|PROFESION|OCUPACION|ESTADO CIVIL|GRUPO SANGUINEO|CERTIFICA|NACIDO EL|IDBOL/;
            if (/EXPIRACION|IDBOL|IDENTIFICACION PERSONAL/.test(t) || mrz) { tipoDoc = 'CI nuevo'; }
            else if (/VALIDA HASTA|CERTIFICA|NACIDO EL|INDEFINIDO/.test(t)) { tipoDoc = 'CI antiguo'; }
            datos.documento = tipoDoc;
            if (lee && !kwAnv.test(t) && !kwRev.test(t)) {
                agregar('warn', 'No parece una cédula de identidad', 'No se encontraron los textos propios del carnet.');
            }
            if (f.tieneReverso === false) {
                agregar('warn', 'Falta la foto del reverso', 'Agregue el reverso para que el CI quede completo en una sola hoja.');
            } else if (f.tieneReverso === true) {
                var rev = normalizar(f.reverso || '');
                if (legible(rev) && !kwRev.test(rev) && kwAnv.test(rev)) {
                    agregar('warn', 'La foto del reverso parece el anverso', 'Revise que haya fotografiado las dos caras.');
                }
            } else if (lee && kwAnv.test(t) && !kwRev.test(t)) {
                agregar('warn', 'Parece que falta el reverso', 'En el documento solo se reconoce el anverso del CI.');
            }
        } else {
            inst = institucion(t);
            datos.institucion = inst.nombre;
            tipoDoc = inst.subtipo === 'SUS' ? 'Formulario SUS' : (inst.nombre || 'Documento de seguro');
            datos.documento = tipoDoc;
            if (inst.subtipo === 'SUS') {
                var est = t.match(/(\d{6})\s+([A-Z][A-Z .]{2,60}?)\s+RED DE SALUD/);
                if (est) { datos.establecimiento = est[1] + ' ' + est[2].trim(); }
            }
        }

        /* ---- CI ---- */
        var ci = revisarCI(t, pac);
        datos.ci_leido = ci.leido || '';
        if (ci.estado === 'ok') { agregar('ok', 'CI coincide', 'N° ' + pac.ci); }
        else if (ci.estado === 'warn') {
            agregar('warn', 'El CI no coincide', 'Documento: ' + ci.leido + ' · Paciente: ' + pac.ci + (ci.parecido ? ' (puede ser un error de lectura de un dígito)' : ''));
        } else if (ci.estado === 'info') { agregar('info', 'El paciente no tiene CI registrado', 'El documento indica el N° ' + ci.leido + '.'); }
        else { agregar('na', 'No se pudo leer el CI', ''); }

        /* ---- Nombre ---- */
        var nombre = revisarNombre(t + (mrz && mrz.apellidos ? '\n' + mrz.apellidos + ' ' + mrz.nombres : ''), pac);
        datos.nombre = nombre.estado;
        // El SUS llenado a mano no se lee de forma confiable: no se intenta sacar el nombre de ahí
        var manuscrito = tipo === 'SEGURO' && inst.subtipo === 'SUS' && !f.digital;
        var nombreDoc = manuscrito ? '' : extraerNombre(t);
        if (!nombreDoc && mrz && mrz.nombres) { nombreDoc = (mrz.nombres + ' ' + mrz.apellidos).replace(/\s+/g, ' ').trim(); }
        if (nombreDoc) { datos.nombre_leido = nombreDoc; }
        var nombrePac = [pac.nombres, pac.paterno, pac.materno].join(' ').replace(/\s+/g, ' ').trim();
        if (nombre.estado === 'ok') { agregar('ok', 'Nombre coincide', ''); }
        else if (nombreDoc) {
            agregar('warn', 'El nombre no coincide', 'Documento: ' + nombreDoc + ' · Paciente: ' + nombrePac);
        } else if (nombre.estado === 'apellido' && lee) {
            agregar('warn', 'El nombre no coincide', 'Solo coincide el apellido ' + nombre.apellidos.join(' y ') + '; los nombres son distintos.');
        } else if (nombre.estado === 'parcial') { agregar('na', 'Nombre coincide en parte', 'Coinciden los nombres pero no se encontraron los apellidos.'); }
        else { agregar('na', 'No se encontró el nombre del paciente', ''); }

        /* ---- Fechas ---- */
        var lista = fechas(t, hoy);
        datos.fechas = lista;
        if (mrz && mrz.nacimiento) { lista.push({ fecha: mrz.nacimiento, tipo: 'nacimiento' }); }
        if (mrz && mrz.vencimiento) { lista.push({ fecha: mrz.vencimiento, tipo: 'vencimiento' }); }
        if (pac.fecha_nac) {
            var igual = lista.some(function (x) { return x.fecha === pac.fecha_nac; });
            var nac = lista.filter(function (x) { return x.tipo === 'nacimiento'; });
            if (igual) { agregar('ok', 'Fecha de nacimiento coincide', fechaTexto(pac.fecha_nac)); }
            else if (nac.length) {
                agregar('warn', 'La fecha de nacimiento no coincide', 'Documento: ' + fechaTexto(nac[0].fecha) + ' · Paciente: ' + fechaTexto(pac.fecha_nac));
            }
        }
        if (mrz && mrz.sexo && pac.sexo && mrz.sexo !== pac.sexo) {
            agregar('warn', 'El sexo no coincide', 'Documento: ' + (mrz.sexo === 'F' ? 'femenino' : 'masculino') + ' · Paciente: ' + (pac.sexo === 'F' ? 'femenino' : 'masculino'));
        }

        /* ---- Vencimiento ---- */
        var venc = lista.filter(function (x) { return x.tipo === 'vencimiento'; }).map(function (x) { return x.fecha; }).sort();
        if (/INDEFINID[OA]/.test(t) && !venc.length) {
            datos.vencimiento = 'INDEFINIDO';
            agregar('ok', 'Vigencia indefinida', 'Válido hasta: INDEFINIDO');
        } else if (venc.length) {
            var v = venc[venc.length - 1];
            datos.vencimiento = v;
            if (v < hoy) { agregar('warn', 'Documento vencido', 'Venció el ' + fechaTexto(v)); }
            else { agregar('ok', 'Vigente', 'Hasta el ' + fechaTexto(v)); }
        }
        var otras = lista.filter(function (x) { return x.tipo === 'emision'; });
        if (otras.length && tipo === 'SEGURO') {
            agregar('info', inst.subtipo === 'SUS' ? 'Fecha de inscripción / emisión' : 'Fecha de emisión / afiliación',
                    otras.map(function (x) { return fechaTexto(x.fecha); }).join(', '));
        }
        var sinRotulo = lista.filter(function (x) { return x.tipo === 'otra' && x.fecha !== pac.fecha_nac; });
        if (sinRotulo.length) {
            agregar('info', 'Fechas sin identificar', sinRotulo.map(function (x) { return fechaTexto(x.fecha); }).join(', '));
        }

        /* ---- QR (SUS) ---- */
        if (f.qr) {
            datos.qr = qrOficial(f.qr) ? f.qr : '';
            if (datos.qr) { agregar('ok', 'Código QR oficial leído', 'Puede verificar la adscripción en la página del SUS.'); }
            else { agregar('info', 'Se leyó un código QR no oficial', 'No se usará el enlace.'); }
        }

        /* ---- Resultado ---- */
        var identifica = ci.estado === 'ok' || nombre.estado === 'ok';
        datos.identifica = identifica;
        datos.manuscrito = manuscrito;
        var verificacion, resumen;
        if (hayAdvertencia) {
            verificacion = 'ADVERTENCIA';
            resumen = 'Revise el documento antes de guardar.';
        } else if (identifica) {
            verificacion = 'COINCIDE';
            resumen = 'Los datos leídos coinciden con el paciente.';
        } else if (tipo === 'SEGURO' && inst.subtipo === 'SUS' && !f.digital) {
            verificacion = 'MANUSCRITO';
            resumen = 'Formulario llenado a mano: el sistema no puede leer la letra manuscrita. Revise los datos manualmente.';
        } else if (lee) {
            verificacion = 'ADVERTENCIA';
            resumen = 'No se encontraron el CI ni el nombre del paciente. Revise que el documento sea de este paciente.';
            checks.push({ estado: 'warn', titulo: 'No se pudo confirmar que sea del paciente', detalle: '' });
        } else {
            verificacion = 'NO_LEIDO';
            resumen = 'No se pudo leer el documento (foto borrosa o con poca luz). Revise manualmente que sea legible.';
        }
        return {
            verificacion: verificacion,
            resumen: resumen,
            checks: checks,
            datos: datos,
            subtipo: inst.subtipo,
            institucion: inst.nombre,
            fecha_vencimiento: (datos.vencimiento && datos.vencimiento !== 'INDEFINIDO') ? datos.vencimiento : '',
            qr_url: datos.qr || ''
        };
    }

    /**
     * El médico confirmó o corrigió el vencimiento en el modal (iso 'AAAA-MM-DD', o '' = no vence / no tiene).
     * Rehace la línea de vigencia y el resultado general con esa fecha (la del lector puede estar mal leída).
     */
    function aplicarVencimiento(res, iso, hoy) {
        var checks = res.checks.filter(function (c) {
            return ['Vigente', 'Documento vencido', 'Vigencia indefinida'].indexOf(c.titulo) < 0;
        });
        if (iso) {
            checks.push(iso < hoy ? { estado: 'warn', titulo: 'Documento vencido', detalle: 'Venció el ' + fechaTexto(iso) + ' (no impide la atención)' }
                                  : { estado: 'ok', titulo: 'Vigente', detalle: 'Hasta el ' + fechaTexto(iso) });
        }
        var hayWarn = checks.some(function (c) { return c.estado === 'warn'; });
        var d = res.datos || {};
        var verificacion = res.verificacion;
        if (hayWarn) { verificacion = 'ADVERTENCIA'; }
        else if (res.verificacion === 'ADVERTENCIA') { verificacion = d.identifica ? 'COINCIDE' : (d.manuscrito ? 'MANUSCRITO' : 'NO_LEIDO'); }
        var resumen = verificacion === res.verificacion ? res.resumen
            : ({ COINCIDE: 'Los datos leídos coinciden con el paciente.', ADVERTENCIA: 'Revise el documento antes de guardar.',
                 MANUSCRITO: 'Formulario llenado a mano: revise los datos manualmente.', NO_LEIDO: 'Revise manualmente que el documento sea legible.' })[verificacion];
        return { checks: checks, verificacion: verificacion, resumen: resumen };
    }

    var Analisis = { normalizar: normalizar, fechas: fechas, franjaMRZ: franjaMRZ, revisarCI: revisarCI,
                     revisarNombre: revisarNombre, institucion: institucion, analizar: analizar, fechaTexto: fechaTexto,
                     aplicarVencimiento: aplicarVencimiento, extraerNombre: extraerNombre };

    if (typeof module === 'object' && module.exports) {   // pruebas en Node
        module.exports = Analisis;
        return;
    }

    /* ================================================================== */
    /* Navegador: imágenes, OCR, PDF y QR                                  */
    /* ================================================================== */

    // Rutas absolutas: el trabajador de Tesseract resuelve las rutas relativas desde su propia carpeta
    var V = new URL('../vendor/', window.location.href).href;
    var PT_MM = 72 / 25.4;
    var CARTA = [612, 792];                    // 21,59 x 27,94 cm en puntos
    var CARNET = [85 * PT_MM, 55 * PT_MM];     // 8,5 x 5,5 cm
    var trabajador = null;

    if (raiz.pdfjsLib) { raiz.pdfjsLib.GlobalWorkerOptions.workerSrc = V + 'pdfjs/pdf.worker.min.js'; }

    function cargarImagen(file) {
        return new Promise(function (ok, mal) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { ok({ img: img, url: url }); };
            img.onerror = function () { URL.revokeObjectURL(url); mal(new Error('No se pudo abrir la imagen. Use fotos JPG o PNG.')); };
            img.src = url;
        });
    }

    /** Imagen (File) a canvas, con el lado mayor limitado. */
    function imagenACanvas(file, maxLado) {
        return cargarImagen(file).then(function (r) {
            var esc = Math.min(1, maxLado / Math.max(r.img.naturalWidth, r.img.naturalHeight));
            var c = document.createElement('canvas');
            c.width = Math.round(r.img.naturalWidth * esc);
            c.height = Math.round(r.img.naturalHeight * esc);
            var g = c.getContext('2d');
            g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
            g.drawImage(r.img, 0, 0, c.width, c.height);
            URL.revokeObjectURL(r.url);
            return c;
        });
    }

    function escalarCanvas(src, ancho) {
        var c = document.createElement('canvas');
        c.width = ancho;
        c.height = Math.round(src.height * ancho / src.width);
        var g = c.getContext('2d');
        g.imageSmoothingQuality = 'high';
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
        g.drawImage(src, 0, 0, c.width, c.height);
        return c;
    }

    function canvasAJpeg(c, calidad) {
        return new Promise(function (ok) {
            c.toBlob(function (b) { b.arrayBuffer().then(function (ab) { ok(new Uint8Array(ab)); }); }, 'image/jpeg', calidad || 0.88);
        });
    }

    /* ---------- OCR ---------- */
    var avanceActual = null;   // a quién avisar el progreso de la lectura en curso
    var preparando = null;
    function lector() {
        if (trabajador) { return Promise.resolve(trabajador); }
        if (!preparando) {
            preparando = raiz.Tesseract.createWorker('spa', 1, {
                workerPath: V + 'tesseract/worker.min.js',
                corePath: V + 'tesseract/core/',
                langPath: V + 'tesseract/lang',
                gzip: false,
                logger: function (m) {
                    if (avanceActual && m && m.status === 'recognizing text') { avanceActual(m.progress || 0); }
                }
            }).then(function (w) { trabajador = w; return w; }, function (e) { preparando = null; throw e; });
        }
        return preparando;
    }

    /** OCR con datos completos (texto, palabras con confianza y posición, líneas con su inclinación). */
    function ocrDatos(canvas, alAvanzar) {
        return lector().then(function (w) {
            avanceActual = alAvanzar || null;
            return w.recognize(canvas).then(function (r) { avanceActual = null; return r.data; },
                                            function (e) { avanceActual = null; throw e; });
        });
    }

    function ocr(canvas, alAvanzar) {
        return ocrDatos(canvas, alAvanzar).then(function (d) { return (d && d.text) || ''; });
    }

    /* ---------- Acomodar la foto antes del recorte ---------- */
    /** Gira un canvas en cuartos de vuelta (k = 0..3, sentido horario). */
    function rotar90(src, k) {
        k = ((k % 4) + 4) % 4;
        if (!k) { return src; }
        var c = document.createElement('canvas');
        c.width = k % 2 ? src.height : src.width;
        c.height = k % 2 ? src.width : src.height;
        var g = c.getContext('2d');
        g.translate(c.width / 2, c.height / 2);
        g.rotate(k * Math.PI / 2);
        g.drawImage(src, -src.width / 2, -src.height / 2);
        return c;
    }

    /** Gira un ángulo cualquiera (grados, horario) con fondo blanco; devuelve también cómo se mueven los puntos. */
    function rotarAngulo(src, grados) {
        var r = grados * Math.PI / 180, cos = Math.abs(Math.cos(r)), sen = Math.abs(Math.sin(r));
        var c = document.createElement('canvas');
        c.width = Math.round(src.width * cos + src.height * sen);
        c.height = Math.round(src.width * sen + src.height * cos);
        var g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
        g.translate(c.width / 2, c.height / 2);
        g.rotate(r);
        g.imageSmoothingQuality = 'high';
        g.drawImage(src, -src.width / 2, -src.height / 2);
        return {
            canvas: c,
            punto: function (x, y) {   // punto de la imagen original -> imagen girada
                var dx = x - src.width / 2, dy = y - src.height / 2;
                return { x: dx * Math.cos(r) - dy * Math.sin(r) + c.width / 2, y: dx * Math.sin(r) + dy * Math.cos(r) + c.height / 2 };
            }
        };
    }

    /** Palabras reconocidas con buena confianza (sirven para elegir la orientación). */
    function palabrasBuenas(datos) {
        return (datos && datos.words ? datos.words : []).filter(function (w) {
            return w.confidence >= 70 && /[A-Za-zÁÉÍÓÚÑáéíóúñ]{3,}/.test(w.text || '');
        });
    }

    /** Inclinación del texto (grados): mediana de las líneas largas, ponderada por su largo. */
    function inclinacion(datos, ancho) {
        var muestras = [];
        (datos && datos.lines ? datos.lines : []).forEach(function (l) {
            var b = l.baseline;
            if (!b || b.has_baseline === false || l.confidence < 40) { return; }
            var dx = b.x1 - b.x0, dy = b.y1 - b.y0;
            if (dx < ancho * 0.15) { return; }
            var peso = Math.max(1, Math.round(dx / 40));
            for (var i = 0; i < peso; i++) { muestras.push(Math.atan2(dy, dx) * 180 / Math.PI); }
        });
        if (muestras.length < 3) { return 0; }
        muestras.sort(function (a, b) { return a - b; });
        return muestras[Math.floor(muestras.length / 2)];
    }

    /* ================================================================== */
    /* Fase 3: mejorar la foto (como un escáner) y corregir la perspectiva */
    /* ================================================================== */

    /** Desenfoque de caja (horizontal + vertical) sobre un canal plano. */
    function desenfocar(canal, w, h, r) {
        var tmp = new Float32Array(w * h), x, y, s, i;
        for (y = 0; y < h; y++) {
            s = 0;
            for (x = -r; x <= r; x++) { s += canal[y * w + Math.min(w - 1, Math.max(0, x))]; }
            for (x = 0; x < w; x++) {
                tmp[y * w + x] = s / (2 * r + 1);
                s += canal[y * w + Math.min(w - 1, x + r + 1)] - canal[y * w + Math.max(0, x - r)];
            }
        }
        for (x = 0; x < w; x++) {
            s = 0;
            for (y = -r; y <= r; y++) { s += tmp[Math.min(h - 1, Math.max(0, y)) * w + x]; }
            for (y = 0; y < h; y++) {
                i = y * w + x;
                canal[i] = s / (2 * r + 1);
                s += tmp[Math.min(h - 1, y + r + 1) * w + x] - tmp[Math.max(0, y - r) * w + x];
            }
        }
    }

    /**
     * Mejora una foto como un escáner: quita sombras e iluminación despareja (divide por el fondo estimado),
     * ajusta niveles y da nitidez. modo: 'original' | 'mejorada' (color) | 'gris' (alto contraste, ideal para leer).
     */
    function mejorarImagen(src, modo) {
        if (!modo || modo === 'original') { return src; }
        var W = src.width, H = src.height;
        var c = document.createElement('canvas'); c.width = W; c.height = H;
        var g = c.getContext('2d'); g.drawImage(src, 0, 0);
        var img = g.getImageData(0, 0, W, H), p = img.data, n = W * H, i, k;

        // 1. Fondo (iluminación) por celdas: percentil 90 de cada celda = la luz del papel en esa zona,
        //    sin las letras y sin el sesgo de tomar el máximo de las vecinas (que dejaba manchas en las sombras)
        var celda = Math.max(12, Math.round(Math.max(W, H) / 22));   // ~46 px en 1000: no confunde letras ni la foto con sombra
        var sw = Math.ceil(W / celda), sh = Math.ceil(H / celda);
        var canales = [new Float32Array(sw * sh), new Float32Array(sw * sh), new Float32Array(sw * sh)];
        var bufs = [[], [], []], cx, cy, x, y;
        for (cy = 0; cy < sh; cy++) {
            for (cx = 0; cx < sw; cx++) {
                bufs[0].length = bufs[1].length = bufs[2].length = 0;
                var yFin = Math.min(H, (cy + 1) * celda), xFin = Math.min(W, (cx + 1) * celda);
                for (y = cy * celda; y < yFin; y += 2) {
                    for (x = cx * celda; x < xFin; x += 2) {
                        var q0 = (y * W + x) * 4;
                        bufs[0].push(p[q0]); bufs[1].push(p[q0 + 1]); bufs[2].push(p[q0 + 2]);
                    }
                }
                for (k = 0; k < 3; k++) {
                    bufs[k].sort(function (a, b) { return a - b; });
                    canales[k][cy * sw + cx] = bufs[k][Math.min(bufs[k].length - 1, Math.floor(bufs[k].length * 0.9))] || 255;
                }
            }
        }
        // ¿Hay sombra de verdad? Si la luz del papel es pareja en toda la foto, NO se divide por el fondo:
        // solo niveles y nitidez. Así la foto del titular (la cara) queda natural cuando no hace falta corregir.
        var lumCeldas = [];
        for (i = 0; i < sw * sh; i++) { lumCeldas.push(0.299 * canales[0][i] + 0.587 * canales[1][i] + 0.114 * canales[2][i]); }
        lumCeldas.sort(function (a, b) { return a - b; });
        var luzPareja = lumCeldas[Math.floor(lumCeldas.length * 0.3)] / Math.max(1, lumCeldas[Math.floor(lumCeldas.length * 0.9)]) > 0.88;
        // La sombra de una mano o del celular es SUAVE: se modela como una superficie lisa (polinomio cúbico) ajustada
        // solo a las celdas de PAPEL. Las celdas que quedan muy por debajo (foto del titular, QR, huella, letras grandes)
        // se descartan en cada vuelta. Así se quita la sombra sin tocar la foto ni dejar halos alrededor.
        var terminos = function (u, v) { return [1, u, v, u * u, u * v, v * v, u * u * u, u * u * v, u * v * v, v * v * v]; };
        var usar = new Uint8Array(sw * sh), vuelta, j, t;
        for (i = 0; i < sw * sh; i++) { usar[i] = 1; }
        var ajuste = [null, null, null];
        var evaluar = function (coef, u, v) { var tt = terminos(u, v), s = 0; for (var z = 0; z < 10; z++) { s += coef[z] * tt[z]; } return s; };
        var uDe = function (idx) { return ((idx % sw) + 0.5) / sw * 2 - 1; }, vDe = function (idx) { return (Math.floor(idx / sw) + 0.5) / sh * 2 - 1; };
        for (vuelta = 0; vuelta < 4 && !luzPareja; vuelta++) {
            for (k = 0; k < 3; k++) {
                var AtA = [], Atb = [];
                for (j = 0; j < 10; j++) { AtA.push([0, 0, 0, 0, 0, 0, 0, 0, 0, 0]); Atb.push(0); }
                for (i = 0; i < sw * sh; i++) {
                    if (!usar[i]) { continue; }
                    t = terminos(uDe(i), vDe(i));
                    for (j = 0; j < 10; j++) { Atb[j] += t[j] * canales[k][i]; for (var z2 = 0; z2 < 10; z2++) { AtA[j][z2] += t[j] * t[z2]; } }
                }
                for (j = 0; j < 10; j++) { AtA[j][j] += 1e-6; }   // estabilidad numérica
                ajuste[k] = resolver(AtA, Atb) || ajuste[k];
            }
            if (!ajuste[0] || !ajuste[1] || !ajuste[2]) { luzPareja = true; break; }
            // Celdas más oscuras que el papel esperado en ese lugar: no son papel (foto, QR, huella)
            var cambio = 0;
            for (i = 0; i < sw * sh; i++) {
                var esperado = 0.299 * evaluar(ajuste[0], uDe(i), vDe(i)) + 0.587 * evaluar(ajuste[1], uDe(i), vDe(i)) + 0.114 * evaluar(ajuste[2], uDe(i), vDe(i));
                var real = 0.299 * canales[0][i] + 0.587 * canales[1][i] + 0.114 * canales[2][i];
                var nuevo = real >= esperado * 0.9 ? 1 : 0;
                if (nuevo !== usar[i]) { usar[i] = nuevo; cambio++; }
            }
            if (!cambio) { break; }
        }
        // Fondo final: la superficie de papel (o un valor constante si la luz ya era pareja)
        for (k = 0; k < 3; k++) {
            var o90 = Array.prototype.slice.call(canales[k]).sort(function (a, b) { return a - b; })[Math.floor(sw * sh * 0.9)];
            for (i = 0; i < sw * sh; i++) {
                canales[k][i] = luzPareja ? o90 : Math.max(o90 * 0.35, Math.min(255, evaluar(ajuste[k], uDe(i), vDe(i))));
            }
        }
        var ch = document.createElement('canvas'); ch.width = sw; ch.height = sh;
        var gc = ch.getContext('2d'), pc = gc.createImageData(sw, sh), d = pc.data;
        for (i = 0; i < sw * sh; i++) { d[i * 4] = canales[0][i]; d[i * 4 + 1] = canales[1][i]; d[i * 4 + 2] = canales[2][i]; d[i * 4 + 3] = 255; }
        gc.putImageData(pc, 0, 0);
        var cf = document.createElement('canvas'); cf.width = W; cf.height = H;
        var gf = cf.getContext('2d'); gf.imageSmoothingQuality = 'high'; gf.drawImage(ch, 0, 0, sw * celda, sh * celda);   // cada punto del fondo cubre exactamente su celda
        var fondo = gf.getImageData(0, 0, W, H).data;

        // 2. Dividir por el fondo (quita sombras) y armar histograma de luminancia
        var hist = new Uint32Array(256);
        for (i = 0; i < n; i++) {
            var o = i * 4;
            for (k = 0; k < 3; k++) { p[o + k] = Math.min(255, p[o + k] / Math.max(fondo[o + k], 1) * 245); }
            hist[Math.round(0.299 * p[o] + 0.587 * p[o + 1] + 0.114 * p[o + 2])]++;
        }
        // 3. Niveles automáticos (recorta el 1 % más oscuro y el 0,5 % más claro)
        var pct = function (q) { var acc = 0, lim = n * q; for (var v = 0; v < 256; v++) { acc += hist[v]; if (acc >= lim) { return v; } } return 255; };
        var gris = modo === 'gris';
        var lo = pct(gris ? 0.02 : 0.01), hi = pct(gris ? 0.97 : 0.995);
        // Rango mínimo: en una zona casi pareja no se estiran diferencias mínimas hasta el negro (dejaba manchas)
        if (hi - lo < 150) { lo = Math.max(0, hi - 150); }
        var esc = 255 / Math.max(20, hi - lo);
        for (i = 0; i < n; i++) {
            var q = i * 4;
            if (gris) {
                var l = (0.299 * p[q] + 0.587 * p[q + 1] + 0.114 * p[q + 2] - lo) * esc;
                l = 255 * Math.pow(Math.min(1, Math.max(0, l / 255)), 1.15);   // un poco más oscuras las letras
                p[q] = p[q + 1] = p[q + 2] = l;
            } else {
                var r = (p[q] - lo) * esc, gg = (p[q + 1] - lo) * esc, b = (p[q + 2] - lo) * esc, med = (r + gg + b) / 3;
                p[q] = med + (r - med) * 1.12; p[q + 1] = med + (gg - med) * 1.12; p[q + 2] = med + (b - med) * 1.12;   // color un poco más vivo
            }
        }
        g.putImageData(img, 0, 0);
        // 4. Nitidez suave (máscara de enfoque 3x3)
        var a = gris ? 0.45 : 0.3, sal = g.getImageData(0, 0, W, H), s2 = sal.data, base = g.getImageData(0, 0, W, H).data;
        for (var yy2 = 1; yy2 < H - 1; yy2++) {
            for (var xx2 = 1; xx2 < W - 1; xx2++) {
                var j = (yy2 * W + xx2) * 4;
                for (k = 0; k < 3; k++) {
                    s2[j + k] = base[j + k] * (1 + 4 * a) - a * (base[j + k - 4] + base[j + k + 4] + base[j + k - W * 4] + base[j + k + W * 4]);
                }
            }
        }
        g.putImageData(sal, 0, 0);
        return c;
    }

    /* ---------- Perspectiva: homografía propia (no depende de OpenCV) ---------- */
    /** Resuelve el sistema lineal A·x = b (eliminación gaussiana con pivoteo). */
    function resolver(A, b) {
        var n = b.length, i, j, k;
        for (i = 0; i < n; i++) {
            var max = i;
            for (k = i + 1; k < n; k++) { if (Math.abs(A[k][i]) > Math.abs(A[max][i])) { max = k; } }
            var t = A[i]; A[i] = A[max]; A[max] = t; var tb = b[i]; b[i] = b[max]; b[max] = tb;
            if (Math.abs(A[i][i]) < 1e-12) { return null; }
            for (k = i + 1; k < n; k++) {
                var f = A[k][i] / A[i][i];
                for (j = i; j < n; j++) { A[k][j] -= f * A[i][j]; }
                b[k] -= f * b[i];
            }
        }
        var x = new Array(n);
        for (i = n - 1; i >= 0; i--) {
            var s = b[i];
            for (j = i + 1; j < n; j++) { s -= A[i][j] * x[j]; }
            x[i] = s / A[i][i];
        }
        return x;
    }

    /** Homografía que lleva los 4 puntos 'de' a los 4 puntos 'a'. */
    function homografia(de, a) {
        var A = [], b = [];
        for (var i = 0; i < 4; i++) {
            var x = de[i].x, y = de[i].y, u = a[i].x, v = a[i].y;
            A.push([x, y, 1, 0, 0, 0, -u * x, -u * y]); b.push(u);
            A.push([0, 0, 0, x, y, 1, -v * x, -v * y]); b.push(v);
        }
        var h = resolver(A, b);
        return h ? [h[0], h[1], h[2], h[3], h[4], h[5], h[6], h[7], 1] : null;
    }

    /** Ordena 4 esquinas: arriba-izquierda, arriba-derecha, abajo-derecha, abajo-izquierda. */
    function ordenarEsquinas(p) {
        var c = { x: (p[0].x + p[1].x + p[2].x + p[3].x) / 4, y: (p[0].y + p[1].y + p[2].y + p[3].y) / 4 };
        var ord = p.slice().sort(function (m, n) { return Math.atan2(m.y - c.y, m.x - c.x) - Math.atan2(n.y - c.y, n.x - c.x); });
        // atan2 empieza en la izquierda (-180°): se rota para que el primero sea el de arriba a la izquierda
        var iMin = 0, sMin = Infinity;
        ord.forEach(function (q, i) { if (q.x + q.y < sMin) { sMin = q.x + q.y; iMin = i; } });
        return ord.slice(iMin).concat(ord.slice(0, iMin));
    }

    /** Endereza el cuadrilátero 'esquinas' de 'src' a un rectángulo ancho x alto (muestreo bilineal). */
    function corregirPerspectiva(src, esquinas, ancho, alto, ordenadas) {
        var e = ordenadas ? esquinas : ordenarEsquinas(esquinas);   // ordenadas: ya vienen como sup-izq, sup-der, inf-der, inf-izq
        var destino = [{ x: 0, y: 0 }, { x: ancho, y: 0 }, { x: ancho, y: alto }, { x: 0, y: alto }];
        var H = homografia(destino, e);   // de cada pixel de salida al punto de la foto
        if (!H) { return null; }
        var sw = src.width, sh = src.height;
        var sp = src.getContext('2d').getImageData(0, 0, sw, sh).data;
        var c = document.createElement('canvas'); c.width = ancho; c.height = alto;
        var g = c.getContext('2d'), out = g.createImageData(ancho, alto), op = out.data;
        for (var y = 0; y < alto; y++) {
            for (var x = 0; x < ancho; x++) {
                var den = H[6] * x + H[7] * y + 1;
                var u = (H[0] * x + H[1] * y + H[2]) / den, v = (H[3] * x + H[4] * y + H[5]) / den;
                var o = (y * ancho + x) * 4;
                if (u < 0 || v < 0 || u > sw - 1 || v > sh - 1) { op[o] = op[o + 1] = op[o + 2] = 255; op[o + 3] = 255; continue; }
                var x0 = Math.floor(u), y0 = Math.floor(v), x1 = Math.min(sw - 1, x0 + 1), y1 = Math.min(sh - 1, y0 + 1);
                var fx = u - x0, fy = v - y0;
                var i00 = (y0 * sw + x0) * 4, i10 = (y0 * sw + x1) * 4, i01 = (y1 * sw + x0) * 4, i11 = (y1 * sw + x1) * 4;
                for (var k = 0; k < 3; k++) {
                    op[o + k] = (sp[i00 + k] * (1 - fx) + sp[i10 + k] * fx) * (1 - fy) + (sp[i01 + k] * (1 - fx) + sp[i11 + k] * fx) * fy;
                }
                op[o + 3] = 255;
            }
        }
        g.putImageData(out, 0, 0);
        return c;
    }

    /* ---------- OpenCV.js: se carga solo cuando hace falta, para DETECTAR las esquinas ---------- */
    var cvPromesa = null;
    function cargarOpenCV(espera) {
        if (!cvPromesa) {
            cvPromesa = new Promise(function (ok, mal) {
                // OJO: el módulo de OpenCV tiene un método then(); si se entrega tal cual a una promesa, JavaScript
                // intenta "esperarlo" sin fin. Por eso se entrega envuelto: { cv: módulo }.
                if (raiz.cv && raiz.cv.Mat) { ok({ cv: raiz.cv }); return; }
                var s = document.createElement('script');
                s.src = V + 'opencv/opencv-4.8.0.js';
                s.async = true;
                s.onerror = function () { cvPromesa = null; mal(new Error('No se pudo cargar OpenCV')); };
                s.onload = function () {
                    var tope = Date.now() + 30000;
                    // Según la versión, "cv" es una promesa o un módulo que se inicia solo: se espera a que tenga Mat
                    if (raiz.cv && typeof raiz.cv.then === 'function' && !raiz.cv.Mat && raiz.cv instanceof Promise) {
                        raiz.cv.then(function (m) { raiz.cv = m; });
                    }
                    (function esperar() {
                        if (raiz.cv && typeof raiz.cv.Mat === 'function') { ok({ cv: raiz.cv }); return; }
                        if (Date.now() > tope) { cvPromesa = null; mal(new Error('OpenCV no terminó de iniciar')); return; }
                        setTimeout(esperar, 100);
                    })();
                };
                document.head.appendChild(s);
            });
        }
        if (!espera) { return cvPromesa; }
        // Con tiempo límite: si la conexión es lenta se sigue sin OpenCV (queda cargando para la próxima foto)
        return Promise.race([cvPromesa, new Promise(function (ok, mal) { setTimeout(function () { mal(new Error('OpenCV tardó demasiado')); }, espera); })]);
    }

    /**
     * Detecta las 4 esquinas del carnet en la foto (OpenCV). Devuelve las esquinas en coordenadas de 'canvas',
     * o null si no encuentra un carnet claro.
     * Se juntan candidatos de varias fuentes (bordes, umbral automático y "zonas claras sin color", que separan el
     * carnet de la mano) y se elige el MEJOR PUNTUADO, no el más grande: proporción de carnet, lados opuestos
     * parecidos, cuánto del interior es claro y sin color (la piel tiene color), cuánto del contorno es un borde
     * nítido y el tamaño. Si un dedo tapa parte del borde, se usa la envolvente convexa.
     */
    function detectarEsquinas(cv, canvas, op) {
        op = op || {};
        var esc = Math.min(1, 900 / Math.max(canvas.width, canvas.height));
        var c = escalarCanvas(canvas, Math.max(1, Math.round(canvas.width * esc)));
        var W = c.width, H = c.height, area = W * H;
        var candidatos = [], mats = [];
        var nueva = function (m) { mats.push(m); return m; };
        try {
            var src = nueva(cv.imread(c)), gris = nueva(new cv.Mat()), suave = nueva(new cv.Mat());
            cv.cvtColor(src, gris, cv.COLOR_RGBA2GRAY);
            cv.GaussianBlur(gris, suave, new cv.Size(5, 5), 0);
            var rgb = nueva(new cv.Mat()), hsv = nueva(new cv.Mat()), canales = nueva(new cv.MatVector());
            cv.cvtColor(src, rgb, cv.COLOR_RGBA2RGB);
            cv.cvtColor(rgb, hsv, cv.COLOR_RGB2HSV);
            cv.split(hsv, canales);
            var sat = nueva(canales.get(1)), val = nueva(canales.get(2));
            var k3 = nueva(cv.Mat.ones(3, 3, cv.CV_8U)), k9 = nueva(cv.Mat.ones(9, 9, cv.CV_8U));

            // Bordes nítidos (sirven como fuente de candidatos y para puntuar el contorno)
            var canny = nueva(new cv.Mat());
            cv.Canny(suave, canny, 40, 120);
            cv.dilate(canny, canny, k3, new cv.Point(-1, -1), 2);
            // Claro (Otsu sobre el brillo) y "claro sin color" (carnet blanco/gris; la piel y la madera tienen color)
            var claro = nueva(new cv.Mat());
            cv.threshold(val, claro, 0, 255, cv.THRESH_BINARY + cv.THRESH_OTSU);
            var blanco = nueva(new cv.Mat()), satBaja = nueva(new cv.Mat());
            cv.threshold(sat, satBaja, 60, 255, cv.THRESH_BINARY_INV);
            cv.bitwise_and(satBaja, claro, blanco);
            var blancoCerrado = nueva(new cv.Mat());
            cv.morphologyEx(blanco, blancoCerrado, cv.MORPH_CLOSE, k9, new cv.Point(-1, -1), 2);   // tapa el texto
            var otsu = nueva(new cv.Mat()), otsuInv = nueva(new cv.Mat());
            cv.threshold(suave, otsu, 0, 255, cv.THRESH_BINARY + cv.THRESH_OTSU);
            cv.threshold(suave, otsuInv, 0, 255, cv.THRESH_BINARY_INV + cv.THRESH_OTSU);

            [[canny, cv.RETR_EXTERNAL], [otsu, cv.RETR_LIST], [otsuInv, cv.RETR_EXTERNAL], [blancoCerrado, cv.RETR_LIST]].forEach(function (f) {
                var copia = nueva(f[0].clone()), contornos = nueva(new cv.MatVector()), jer = nueva(new cv.Mat());
                cv.findContours(copia, contornos, jer, f[1], cv.CHAIN_APPROX_SIMPLE);
                for (var i = 0; i < contornos.size(); i++) {
                    var cnt = contornos.get(i);
                    var a = cv.contourArea(cnt);
                    if (a < area * 0.06 || a > area * 0.97) { cnt.delete(); continue; }
                    // Envolvente convexa: un dedo sobre el borde no rompe el rectángulo
                    var hull = new cv.Mat();
                    cv.convexHull(cnt, hull, false, true);
                    var peri = cv.arcLength(hull, true), puntos = null;
                    [0.02, 0.03, 0.05, 0.07].some(function (tol) {
                        var ap = new cv.Mat();
                        cv.approxPolyDP(hull, ap, tol * peri, true);
                        if (ap.rows === 4 && cv.isContourConvex(ap)) {
                            puntos = [];
                            for (var j = 0; j < 4; j++) { puntos.push({ x: ap.data32S[j * 2], y: ap.data32S[j * 2 + 1] }); }
                        }
                        ap.delete();
                        return !!puntos;
                    });
                    if (!puntos) {
                        var rr = cv.minAreaRect(hull), v = cv.RotatedRect.points(rr);
                        if (cv.contourArea(hull) / Math.max(1, rr.size.width * rr.size.height) > 0.85) { puntos = v.map(function (q) { return { x: q.x, y: q.y }; }); }
                    }
                    hull.delete();
                    cnt.delete();
                    if (puntos) { candidatos.push({ puntos: ordenarEsquinas(puntos), areaContorno: a }); }
                }
            });

            // Puntuación de cada candidato
            var lado = function (p, q) { return Math.hypot(q.x - p.x, q.y - p.y); };
            var mascara = nueva(cv.Mat.zeros(H, W, cv.CV_8U));
            candidatos.forEach(function (cd) {
                var o = cd.puntos;
                var arriba = lado(o[0], o[1]), abajo = lado(o[3], o[2]), izq = lado(o[0], o[3]), der = lado(o[1], o[2]);
                var anchoQ = (arriba + abajo) / 2, altoQ = (izq + der) / 2;
                var prop = Math.max(anchoQ, altoQ) / Math.max(1, Math.min(anchoQ, altoQ));
                if (prop < 1.15 || prop > 2.4) { cd.puntaje = 0; return; }   // un carnet mide 8,5 x 5,5 (1,55)
                var aQ = Math.abs(((o[0].x * o[1].y - o[1].x * o[0].y) + (o[1].x * o[2].y - o[2].x * o[1].y)
                                 + (o[2].x * o[3].y - o[3].x * o[2].y) + (o[3].x * o[0].y - o[0].x * o[3].y)) / 2);
                if (aQ < area * 0.06) { cd.puntaje = 0; return; }
                var sProp = Math.exp(-Math.pow((prop - 1.56) / 0.35, 2));
                var sPar = Math.pow(Math.min(arriba, abajo) / Math.max(arriba, abajo) * Math.min(izq, der) / Math.max(izq, der), 1.5);
                // Interior: cuánto es claro y sin color
                mascara.setTo(new cv.Scalar(0));
                var poly = new cv.Mat(4, 1, cv.CV_32SC2), pv = new cv.MatVector();
                for (var j = 0; j < 4; j++) { poly.data32S[j * 2] = Math.round(o[j].x); poly.data32S[j * 2 + 1] = Math.round(o[j].y); }
                pv.push_back(poly);
                cv.fillPoly(mascara, pv, new cv.Scalar(255));
                pv.delete(); poly.delete();
                var dentro = Math.max(1, cv.countNonZero(mascara));
                var tmp = new cv.Mat();
                cv.bitwise_and(blanco, mascara, tmp);
                var fracBlanco = cv.countNonZero(tmp) / dentro;
                tmp.delete();
                // Contorno: qué parte de los 4 lados cae sobre un borde nítido (sin las esquinas redondeadas)
                var hits = 0, total = 0;
                for (var l = 0; l < 4; l++) {
                    var p = o[l], q = o[(l + 1) % 4];
                    for (var t = 0.1; t <= 0.9; t += 0.04) {
                        var x = Math.round(p.x + (q.x - p.x) * t), y = Math.round(p.y + (q.y - p.y) * t);
                        total++;
                        if (x >= 0 && y >= 0 && x < W && y < H && canny.ucharPtr(y, x)[0]) { hits++; }
                    }
                }
                var sBorde = hits / Math.max(1, total);
                var sTam = Math.pow(aQ / area, 0.25);
                cd.puntaje = sProp * sPar * (0.15 + fracBlanco) * (0.25 + sBorde) * sTam;
                cd.detalle = { prop: +prop.toFixed(2), par: +sPar.toFixed(2), blanco: +fracBlanco.toFixed(2), borde: +sBorde.toFixed(2), tam: +sTam.toFixed(2) };
            });
        } catch (e) {
            candidatos = [];
        } finally {
            mats.forEach(function (m) { try { m.delete(); } catch (e2) { /* ya liberado */ } });
        }
        candidatos.sort(function (a, b) { return (b.puntaje || 0) - (a.puntaje || 0); });
        if (op.depurar) { op.depurar(candidatos.slice(0, op.cuantos || 5).map(function (cd) { return { puntaje: +(cd.puntaje || 0).toFixed(3), d: cd.detalle, p: cd.puntos.map(function (q) { return [Math.round(q.x / esc), Math.round(q.y / esc)]; }) }; })); }
        var mejor = candidatos[0];
        if (!mejor || !(mejor.puntaje > 0.05)) { return null; }
        return mejor.puntos.map(function (q) { return { x: q.x / esc, y: q.y / esc }; });
    }

    /** Ancho y alto de salida (carnet horizontal 8,5 x 5,5, unos 300 ppp). */
    var CARNET_PX = [1700, 1100];

    /**
     * Bordes del carnet: desde la zona del texto se avanza hacia afuera mientras el color se parezca al del
     * carnet; donde cambia (mesa, fondo) está el borde. Si no hay contraste, devuelve null.
     */
    function bordesCarnet(canvas, t) {
        var esc = Math.min(1, 600 / Math.max(canvas.width, canvas.height));
        var w = Math.round(canvas.width * esc), h = Math.round(canvas.height * esc);
        var c = document.createElement('canvas'); c.width = w; c.height = h;
        var g = c.getContext('2d'); g.drawImage(canvas, 0, 0, w, h);
        var px = g.getImageData(0, 0, w, h).data;
        var lum = function (x, y) { var i = (y * w + x) * 4; return 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2]; };
        var x0 = Math.max(0, Math.floor(t.x0 * esc)), x1 = Math.min(w - 1, Math.ceil(t.x1 * esc));
        var y0 = Math.max(0, Math.floor(t.y0 * esc)), y1 = Math.min(h - 1, Math.ceil(t.y1 * esc));
        if (x1 - x0 < 20 || y1 - y0 < 10) { return null; }
        // Color del carnet: percentil 75 dentro de la zona del texto (el fondo claro, no las letras)
        var muestra = [];
        for (var yy = y0; yy <= y1; yy += 3) { for (var xx = x0; xx <= x1; xx += 3) { muestra.push(lum(xx, yy)); } }
        muestra.sort(function (a, b) { return a - b; });
        var claro = muestra[Math.floor(muestra.length * 0.75)];
        var esCarnet = function (v) { return Math.abs(v - claro) < Math.max(28, claro * 0.22); };
        var columna = function (x) { var s = 0, n = 0; for (var y = y0; y <= y1; y += 2) { s += esCarnet(lum(x, y)) ? 1 : 0; n++; } return s / n; };
        var fila = function (y) { var s = 0, n = 0; for (var x = x0; x <= x1; x += 2) { s += esCarnet(lum(x, y)) ? 1 : 0; n++; } return s / n; };
        var buscar = function (desde, paso, limite, prueba) {
            var falla = 0;
            for (var p = desde; p !== limite; p += paso) {
                if (prueba(p) < 0.45) { if (++falla >= 3) { return p - paso * 2; } } else { falla = 0; }
            }
            return null;   // llegó al borde de la foto: no hay contraste suficiente
        };
        var izq = buscar(x0, -1, -1, columna), der = buscar(x1, 1, w, columna);
        var arr = buscar(y0, -1, -1, fila), aba = buscar(y1, 1, h, fila);
        if (izq === null || der === null || arr === null || aba === null) { return null; }
        return { x0: izq / esc, y0: arr / esc, x1: der / esc, y1: aba / esc };
    }

    /**
     * Acomoda una foto: (a) orientación 0/90/180/270 según qué posición reconoce más palabras,
     * (b) endereza la inclinación del texto, (c) sugiere el recuadro del carnet (8,5 x 5,5) alrededor del texto.
     * Nunca falla: si algo no se puede, devuelve la foto como vino. El médico siempre puede corregir.
     */
    function acomodarImagen(file, op) {
        op = op || {};
        var maxLado = op.maxLado || 2400;
        return imagenACanvas(file, maxLado).then(function (original) {
            var esc = Math.min(1, 900 / Math.max(original.width, original.height));
            var chica = escalarCanvas(original, Math.max(1, Math.round(original.width * esc)));
            var probar = function (k) {
                return ocrDatos(rotar90(chica, k)).then(function (d) { return { k: k, datos: d, puntos: palabrasBuenas(d).length }; },
                                                       function () { return { k: k, datos: null, puntos: 0 }; });
            };
            // Primero tal como vino; si ya se lee bien, no se prueban las demás posiciones
            return probar(0).then(function (r0) {
                if (r0.puntos >= 6) { return r0; }
                return probar(1).then(function (r1) { return probar(2).then(function (r2) { return probar(3).then(function (r3) {
                    var mejor = [r0, r1, r2, r3].sort(function (a, b) { return b.puntos - a.puntos; })[0];
                    return mejor.puntos >= 3 ? mejor : r0;
                }); }); });
            }).then(function (mejor) {
                var girada = rotar90(original, mejor.k);
                // Perspectiva (solo CI): si OpenCV encuentra las 4 esquinas del carnet, se endereza la foto completa
                var intento = op.perspectiva
                    ? cargarOpenCV(op.esperaOpenCV || 12000).then(function (m) { return detectarEsquinas(m.cv, girada); }).catch(function () { return null; })
                    : Promise.resolve(null);
                return intento.then(function (esq) {
                    if (!esq) { return sinPerspectiva(mejor, girada); }
                    var o = ordenarEsquinas(esq);
                    var anchoQ = Math.hypot(o[1].x - o[0].x, o[1].y - o[0].y), altoQ = Math.hypot(o[3].x - o[0].x, o[3].y - o[0].y);
                    if (altoQ > anchoQ) { o = [o[3], o[0], o[1], o[2]]; }   // el lado largo del carnet va horizontal
                    var plano = corregirPerspectiva(girada, o, CARNET_PX[0], CARNET_PX[1], true);
                    if (!plano) { return sinPerspectiva(mejor, girada); }
                    // Al enderezar puede quedar de cabeza: se compara 0° con 180° leyendo una versión chica
                    var chicoPlano = escalarCanvas(plano, 800);
                    // Una lectura después de la otra: el mismo lector no lee dos imágenes a la vez
                    var r = [];
                    return ocrDatos(chicoPlano).then(function (d0) { r.push(d0); return ocrDatos(rotar90(chicoPlano, 2)); }).then(function (d1) {
                        r.push(d1);
                        var alReves = palabrasBuenas(r[1]).length > palabrasBuenas(r[0]).length + 2;
                        return {
                            canvas: alReves ? rotar90(plano, 2) : plano, giro: (mejor.k * 90 + (alReves ? 180 : 0)) % 360, inclinacion: 0,
                            perspectiva: true, recuadro: { x: 0, y: 0, width: CARNET_PX[0], height: CARNET_PX[1] },
                            fuente: girada, esquinas: alReves ? [o[2], o[3], o[0], o[1]] : o, alReves: alReves
                        };
                    }, function () {
                        return { canvas: plano, giro: mejor.k * 90, inclinacion: 0, perspectiva: true,
                                 recuadro: { x: 0, y: 0, width: CARNET_PX[0], height: CARNET_PX[1] }, fuente: girada, esquinas: o };
                    });
                });
            });
        }).catch(function () {
            return imagenACanvas(file, maxLado).then(function (c) { return { canvas: c, giro: 0, inclinacion: 0, recuadro: null, fuente: c, esquinas: null }; });
        });

        /** Sin perspectiva: inclinación del texto + recuadro por bordes de contraste o alrededor del texto. */
        function sinPerspectiva(mejor, girada) {
                var chica0 = escalarCanvas(girada, Math.max(1, Math.round(girada.width * Math.min(1, 900 / Math.max(girada.width, girada.height)))));
                var chicaGirada = chica0;
                var angulo = mejor.datos ? inclinacion(mejor.datos, chicaGirada.width) : 0;
                var corregir = Math.abs(angulo) >= 0.7 && Math.abs(angulo) <= 30;
                var rot = corregir ? rotarAngulo(girada, -angulo) : { canvas: girada, punto: function (x, y) { return { x: x, y: y }; } };
                var res = { canvas: rot.canvas, giro: mejor.k * 90, inclinacion: corregir ? Math.round(-angulo * 10) / 10 : 0, recuadro: null };
                if (op.recuadro && mejor.datos) {
                    // Recuadro: alrededor de las palabras legibles, con margen y proporción del carnet
                    var factor = girada.width / chicaGirada.width;
                    var x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
                    palabrasBuenas(mejor.datos).concat((mejor.datos.words || []).filter(function (w) { return w.confidence >= 55; })).forEach(function (w) {
                        [[w.bbox.x0, w.bbox.y0], [w.bbox.x1, w.bbox.y0], [w.bbox.x0, w.bbox.y1], [w.bbox.x1, w.bbox.y1]].forEach(function (p) {
                            var q = rot.punto(p[0] * factor, p[1] * factor);
                            x0 = Math.min(x0, q.x); y0 = Math.min(y0, q.y); x1 = Math.max(x1, q.x); y1 = Math.max(y1, q.y);
                        });
                    });
                    if (isFinite(x0) && (x1 - x0) > rot.canvas.width * 0.25) {
                        // Mejor: los bordes reales del carnet (contraste con el fondo); si no, alrededor del texto con margen
                        var b = bordesCarnet(rot.canvas, { x0: x0, y0: y0, x1: x1, y1: y1 });
                        if (b && (b.x1 - b.x0) >= (x1 - x0) && (b.x1 - b.x0) < rot.canvas.width * 0.98) {
                            x0 = b.x0; y0 = b.y0; x1 = b.x1; y1 = b.y1;
                            res.bordes = true;
                        }
                        var marX = res.bordes ? 1.0 : 1.10, marY = res.bordes ? 1.0 : 1.12;
                        var w = (x1 - x0) * marX, h = (y1 - y0) * marY, prop = 85 / 55;
                        if (w / h > prop) { h = w / prop; } else { w = h * prop; }
                        var cx = (x0 + x1) / 2, cy = (y0 + y1) / 2;
                        w = Math.min(w, rot.canvas.width); h = Math.min(h, rot.canvas.height);
                        if (w / h > prop) { w = h * prop; } else { h = w / prop; }
                        res.recuadro = {
                            x: Math.max(0, Math.min(rot.canvas.width - w, cx - w / 2)),
                            y: Math.max(0, Math.min(rot.canvas.height - h, cy - h / 2)),
                            width: w, height: h
                        };
                    }
                }
                // Para el ajuste manual de esquinas: se parte del recuadro sugerido (o de un margen del 8 %)
                var rc = res.recuadro || { x: rot.canvas.width * 0.08, y: rot.canvas.height * 0.08, width: rot.canvas.width * 0.84, height: rot.canvas.height * 0.84 };
                res.fuente = rot.canvas;
                res.esquinas = [{ x: rc.x, y: rc.y }, { x: rc.x + rc.width, y: rc.y }, { x: rc.x + rc.width, y: rc.y + rc.height }, { x: rc.x, y: rc.y + rc.height }];
                return res;
        }
    }

    /* ---------- QR ---------- */
    function leerQR(canvas) {
        if (!raiz.jsQR) { return ''; }
        var intentos = [canvas];
        if (Math.max(canvas.width, canvas.height) > 1400) { intentos.push(escalarCanvas(canvas, Math.round(canvas.width * 1400 / Math.max(canvas.width, canvas.height)))); }
        for (var i = 0; i < intentos.length; i++) {
            var c = intentos[i];
            try {
                var d = c.getContext('2d').getImageData(0, 0, c.width, c.height);
                var r = raiz.jsQR(d.data, d.width, d.height, { inversionAttempts: 'attemptBoth' });
                if (r && r.data) { return r.data; }
            } catch (e) { /* imagen demasiado grande o sin permiso */ }
        }
        return '';
    }

    /* ---------- PDF ---------- */
    function renderizarPagina(pagina, escala) {
        var vp = pagina.getViewport({ scale: escala });
        var c = document.createElement('canvas');
        c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
        var g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
        return pagina.render({ canvasContext: g, viewport: vp }).promise.then(function () { return c; });
    }

    /** Texto de un PDF: exacto si es digital; OCR de las primeras páginas si es escaneado. Lee el QR si se pide. */
    function leerPdf(bytes, op, alAvanzar) {
        op = op || {};
        return raiz.pdfjsLib.getDocument({ data: bytes.slice(0) }).promise.then(function (pdf) {
            var total = pdf.numPages, textos = [], digital = true, qr = '', ocrHechos = 0;
            var n = Math.min(total, op.maxPaginas || 3);
            var cadena = Promise.resolve();
            for (var i = 1; i <= n; i++) {
                (function (num) {
                    cadena = cadena.then(function () {
                        return pdf.getPage(num).then(function (pag) {
                            return pag.getTextContent().then(function (tc) {
                                var lineas = [], ultimoY = null, linea = [];
                                tc.items.forEach(function (it) {
                                    var y = Math.round(it.transform[5]);
                                    if (ultimoY !== null && Math.abs(y - ultimoY) > 3) { lineas.push(linea.join(' ')); linea = []; }
                                    linea.push(it.str); ultimoY = y;
                                });
                                lineas.push(linea.join(' '));
                                var texto = lineas.join('\n');
                                var necesitaOcr = texto.replace(/\s/g, '').length < 40 && ocrHechos < (op.maxOcr || 2);
                                var necesitaQr = op.qr && !qr && num <= 2;
                                if (!necesitaOcr && !necesitaQr) { textos.push(texto); return; }
                                return renderizarPagina(pag, 2).then(function (c) {
                                    if (necesitaQr) { qr = leerQR(c); }
                                    if (!necesitaOcr) { textos.push(texto); return; }
                                    digital = false; ocrHechos++;
                                    return ocr(c, alAvanzar).then(function (tx) { textos.push(texto + '\n' + tx); });
                                });
                            });
                        });
                    });
                })(i);
            }
            return cadena.then(function () { return { texto: textos.join('\n'), digital: digital, paginas: total, qr: qr }; });
        });
    }

    function contarPaginas(bytes) {
        return raiz.pdfjsLib.getDocument({ data: bytes.slice(0) }).promise.then(function (pdf) { return pdf.numPages; });
    }

    /* ---------- Armado del PDF ---------- */
    /** CI: anverso arriba y reverso debajo, centrados, a 8,5 x 5,5 cm, en hoja Carta y sin pie. */
    function armarPdfCI(anverso, reverso) {
        var L = raiz.PDFLib;
        return L.PDFDocument.create().then(function (doc) {
            var pag = doc.addPage(CARTA);
            var x = (CARTA[0] - CARNET[0]) / 2;
            var yAnv = CARTA[1] - 20 * PT_MM - CARNET[1];              // 2 cm desde arriba
            var yRev = yAnv - 20 * PT_MM - CARNET[1];                  // 2 cm entre las dos caras
            var caras = [[anverso, yAnv]];
            if (reverso) { caras.push([reverso, yRev]); }
            var cadena = Promise.resolve();
            caras.forEach(function (c) {
                cadena = cadena.then(function () {
                    // ~300 ppp para 8,5 cm de ancho, con las esquinas redondeadas como un carnet real
                    return canvasAJpeg(esquinasRedondeadas(escalarCanvas(c[0], 1004), 3 / 85), 0.9).then(function (jpg) {
                        return doc.embedJpg(jpg).then(function (img) {
                            pag.drawImage(img, { x: x, y: c[1], width: CARNET[0], height: CARNET[1] });
                        });
                    });
                });
            });
            return cadena.then(function () { return doc.save(); });
        });
    }

    /** Copia del canvas con las 4 esquinas redondeadas (radio = fracción del ancho); fuera de la curva queda blanco. */
    function esquinasRedondeadas(origen, fraccion) {
        var w = origen.width, h = origen.height, r = Math.round(w * fraccion);
        var c = document.createElement('canvas'); c.width = w; c.height = h;
        var g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, w, h);
        g.beginPath();
        g.moveTo(r, 0); g.lineTo(w - r, 0); g.arcTo(w, 0, w, r, r);
        g.lineTo(w, h - r); g.arcTo(w, h, w - r, h, r);
        g.lineTo(r, h); g.arcTo(0, h, 0, h - r, r);
        g.lineTo(0, r); g.arcTo(0, 0, r, 0, r);
        g.closePath(); g.clip();
        g.drawImage(origen, 0, 0);
        return c;
    }

    /** Seguro: fotos (una por hoja Carta vertical, arriba, con margen de 1 cm) y PDF, en el orden en que se agregaron. */
    function armarPdfArchivos(items) {
        var L = raiz.PDFLib;
        return L.PDFDocument.create().then(function (doc) {
            var cadena = Promise.resolve();
            items.forEach(function (it) {
                cadena = cadena.then(function () {
                    if (it.tipo === 'pdf') {
                        return L.PDFDocument.load(it.bytes, { ignoreEncryption: true }).then(function (otro) {
                            return doc.copyPages(otro, otro.getPageIndices()).then(function (pags) { pags.forEach(function (p) { doc.addPage(p); }); });
                        });
                    }
                    var ancho = Math.min(it.canvas.width, 2000);
                    return canvasAJpeg(escalarCanvas(it.canvas, ancho), 0.85).then(function (jpg) {
                        return doc.embedJpg(jpg).then(function (img) {
                            var tam = CARTA;                                   // siempre vertical
                            var pag = doc.addPage(tam);
                            var m = 10 * PT_MM;
                            var esc = Math.min((tam[0] - 2 * m) / img.width, (tam[1] - 2 * m) / img.height);
                            var w = img.width * esc, h = img.height * esc;
                            // centrada a lo ancho y pegada arriba (1 cm)
                            pag.drawImage(img, { x: (tam[0] - w) / 2, y: tam[1] - m - h, width: w, height: h });
                        });
                    });
                });
            });
            return cadena.then(function () { return doc.save(); });
        });
    }

    raiz.PDLector = {
        analisis: Analisis,
        imagenACanvas: imagenACanvas,
        escalarCanvas: escalarCanvas,
        ocr: ocr,
        acomodarImagen: acomodarImagen,
        mejorarImagen: mejorarImagen,
        corregirPerspectiva: corregirPerspectiva,
        ordenarEsquinas: ordenarEsquinas,
        rotar90: rotar90,
        detectarEsquinas: detectarEsquinas,
        cargarOpenCV: cargarOpenCV,
        CARNET_PX: CARNET_PX,
        leerQR: leerQR,
        leerPdf: leerPdf,
        contarPaginas: contarPaginas,
        armarPdfCI: armarPdfCI,
        armarPdfArchivos: armarPdfArchivos
    };
})(typeof window !== 'undefined' ? window : this);
