<?php
/**
 * RESUMEN DE UNA REFERENCIA (solo lo que se llenó)
 * Mismas secciones que formulario_referencia_ps.php; un campo vacío no se muestra y una sección
 * sin ningún dato tampoco. Lo usa el panel "Ver referencia" del formulario de contrarreferencia
 * (resumen_referencia.php) y puede usarse en cualquier otra pantalla.
 *
 *   echo resumen_referencia_css();
 *   echo resumen_referencia_html($link, $idreferencia_hc);
 *
 * Requiere inc_contrareferencia.php (cr_fila, cr_h).
 */
include_once(__DIR__ . "/inc_contrareferencia.php");

/** Varias filas (array de arrays asociativos), sin depender de mysqlnd. */
function rr_filas($link, $sql, $types = '', $params = array())
{
    $st   = cr_stmt($link, $sql, $types, $params);
    $meta = mysqli_stmt_result_metadata($st);
    $fila = array();
    $refs = array();
    while ($c = mysqli_fetch_field($meta)) {
        $fila[$c->name] = null;
        $refs[] = &$fila[$c->name];
    }
    mysqli_stmt_bind_result($st, ...$refs);
    $salida = array();
    while (mysqli_stmt_fetch($st)) {
        $copia = array();
        foreach ($fila as $k => $v) {
            $copia[$k] = $v;
        }
        $salida[] = $copia;
    }
    mysqli_stmt_close($st);
    return $salida;
}

/** Texto limpio; '' si está vacío. */
function rr_txt($v)
{
    return trim((string)$v);
}

/** Todos los datos de la referencia que muestra el resumen (null si no existe). */
function resumen_referencia_datos($link, $idreferencia_hc)
{
    $r = cr_fila($link,
        "SELECT r.idreferencia_hc, r.codigo, r.idnombre, r.idatencion_psafci, r.fecha_registro, r.hora_registro,
                r.discapacidad, r.nombre_acompanante, r.celular_acompanante, r.tel_establecimiento, r.estuvo_internado, r.dias_internacion,
                r.resumen_anamnesis, r.especificacion_hallazgos, r.tratamiento_ref, r.observaciones_ref, r.file_ref,
                r.idestablecimiento_salud, r.idestablecimiento_receptor,
                p.parentesco, c.consentimiento, mo.motivo_referencia, em.especialidad_medica,
                eo.establecimiento_salud AS eess_origen, er.establecimiento_salud AS eess_receptor,
                ne.nivel_establecimiento, te.tipo_establecimiento,
                TRIM(CONCAT_WS(' ', nu.nombre, nu.paterno, nu.materno)) AS medico,
                n.nombre, n.paterno, n.materno, n.ci, n.fecha_nac, g.genero
           FROM referencia_hc r
      LEFT JOIN parentesco p             ON p.idparentesco = r.idparentesco_acomp
      LEFT JOIN consentimiento c         ON c.idconsentimiento = r.idconsentimiento
      LEFT JOIN motivo_referencia mo     ON mo.idmotivo_referencia = r.idmotivo_referencia
      LEFT JOIN especialidad_medica em   ON em.idespecialidad_medica = r.idespecialidad_medica
      LEFT JOIN establecimiento_salud eo ON eo.idestablecimiento_salud = r.idestablecimiento_salud
      LEFT JOIN establecimiento_salud er ON er.idestablecimiento_salud = r.idestablecimiento_receptor
      LEFT JOIN nivel_establecimiento ne ON ne.idnivel_establecimiento = er.idnivel_establecimiento
      LEFT JOIN tipo_establecimiento te  ON te.idtipo_establecimiento = er.idtipo_establecimiento
      LEFT JOIN usuarios u               ON u.idusuario = r.idusuario
      LEFT JOIN nombre nu                ON nu.idnombre = u.idnombre
      LEFT JOIN nombre n                 ON n.idnombre = r.idnombre
      LEFT JOIN genero g                 ON g.idgenero = n.idgenero
          WHERE r.idreferencia_hc = ?",
        'i', array((int)$idreferencia_hc));
    if (!$r) {
        return null;
    }

    // Signos vitales de ESTA referencia (REF); registros antiguos sin vínculo: el último de la atención sin dueño
    $r['signos'] = cr_fila($link,
        "SELECT talla, peso, imc, temperatura, frec_cardiaca, frec_respiratoria, presion_arterial, presion_arterial_d,
                saturacion, glascow, alergia, descripcion_alergia
           FROM signo_vital_psafci
          WHERE idnombre = ? AND idatencion_psafci <=> ?
            AND ((idreferencia_hc = ? AND origen_ref = 'REF') OR idreferencia_hc IS NULL)
          ORDER BY (idreferencia_hc IS NOT NULL) DESC, idsigno_vital_psafci DESC LIMIT 1",
        'iii', array((int)$r['idnombre'], $r['idatencion_psafci'] === null ? null : (int)$r['idatencion_psafci'], (int)$r['idreferencia_hc']));

    $r['discapacidades'] = rr_filas($link,
        "SELECT t.tipo_discapacidad_cf AS tipo, nv.nivel_discapacidad_cf AS nivel
           FROM discapacidad_ref d
      LEFT JOIN tipo_discapacidad_cf t   ON t.idtipo_discapacidad_cf = d.idtipo_discapacidad
      LEFT JOIN nivel_discapacidad_cf nv ON nv.idnivel_discapacidad_cf = d.idnivel_discapacidad
          WHERE d.idreferencia_hc = ?", 'i', array((int)$r['idreferencia_hc']));

    $r['examenes'] = rr_filas($link,
        "SELECT ec.examen_complementario AS examen
           FROM examen_referencia x JOIN examen_complementario ec ON ec.idexamen_complementario = x.idexamen_complementario
          WHERE x.idreferencia_hc = ? ORDER BY x.idexamen_referencia", 'i', array((int)$r['idreferencia_hc']));

    $r['diagnosticos'] = rr_filas($link,
        "SELECT dp.diagnostico_presuntivo AS texto, pa.patologia, pa.cie
           FROM diagnostico_presuntivo dp LEFT JOIN patologia pa ON pa.idpatologia = dp.idpatologia
          WHERE dp.idreferencia_hc = ? ORDER BY dp.iddiagnostico_presuntivo", 'i', array((int)$r['idreferencia_hc']));

    return $r;
}

/**
 * Signos vitales en una sola línea ("chips"), solo los que tienen valor.
 * $s: talla, peso, imc, temperatura, frec_cardiaca, frec_respiratoria, presion_arterial, presion_arterial_d, saturacion, glascow.
 * Lo usan el resumen, mostrar_referencia_hc.php y mostrar_contrarreferencia_hc.php (requiere resumen_referencia_css()).
 */
function rr_signos_chips(array $s)
{
    $v = function ($k) use ($s) { return isset($s[$k]) ? trim((string)$s[$k]) : ''; };
    $chips = array();
    $chip = function ($et, $valor, $unidad = '') use (&$chips) {
        if ($valor !== '') {
            $chips[] = '<span class="rr-chip"><b>' . cr_h($et) . '</b> ' . cr_h($valor) . ($unidad !== '' ? ' ' . cr_h($unidad) : '') . '</span>';
        }
    };
    $pa = $v('presion_arterial');
    $pad = $v('presion_arterial_d');
    if (($pa !== '' && $pa !== '0') || ($pad !== '' && $pad !== '0')) {   // menores de 5 años: la presión se guarda en 0
        $chip('PA', $pa . '/' . $pad, 'mmHg');
    }
    $chip('FC', $v('frec_cardiaca'), 'lpm');
    $chip('FR', $v('frec_respiratoria'), 'cpm');
    $chip('T°', $v('temperatura'), '°C');
    $chip('SatO2', $v('saturacion'), '%');
    $chip('Peso', $v('peso'), 'kg');
    $chip('Talla', $v('talla'), 'cm');
    if ($v('imc') !== '' && (float)$v('imc') > 0) {
        $chip('IMC', number_format((float)$v('imc'), 1, '.', ''));
    }
    $chip('Glasgow', $v('glascow'));
    return implode('', $chips);
}

/** Estilos del resumen (se imprimen una sola vez por página). */
function resumen_referencia_css()
{
    static $hecho = false;
    if ($hecho) {
        return '';
    }
    $hecho = true;
    return '<style>
    .rr { font-size: .95rem; color: #3a3b45; }
    .rr-cab { border-bottom: 2px solid #4e73df; padding-bottom: .6rem; margin-bottom: .8rem; }
    .rr-codigo { font-weight: 700; color: #4e73df; font-size: 1.05rem; }
    .rr-sub { color: #858796; font-size: .85rem; }
    .rr-pac { font-weight: 700; margin-top: .35rem; }
    .rr-sec { margin-bottom: .9rem; }
    .rr-sec h6 { font-weight: 700; color: #4e73df; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em;
                 border-bottom: 1px solid #e3e6f0; padding-bottom: .25rem; margin-bottom: .45rem; }
    .rr-dato { margin-bottom: .3rem; }
    .rr-et { color: #858796; font-size: .8rem; text-transform: uppercase; display: block; }
    .rr-texto { white-space: pre-wrap; word-wrap: break-word; }
    .rr-chips { display: flex; flex-wrap: wrap; gap: .35rem; }
    .rr-chip { background: #eaecf4; border-radius: 1rem; padding: .15rem .6rem; font-size: .85rem; white-space: nowrap; }
    .rr-chip b { color: #4e73df; }
    .rr-lista { margin: 0; padding-left: 1.1rem; }
    .rr-cie { font-weight: 700; color: #1cc88a; }
    .rr-vacio { color: #858796; font-style: italic; }
    </style>';
}

/**
 * HTML del resumen: misma presentación que mostrar_referencia_hc.php (tarjetas numeradas, títulos azules,
 * casillas grises), pero SOLO con lo que se llenó: un campo vacío no aparece y una sección sin datos tampoco.
 */
function resumen_referencia_html($link, $idreferencia_hc)
{
    $r = resumen_referencia_datos($link, $idreferencia_hc);
    if (!$r) {
        return '<div class="rr-vacio">No se encontró la referencia.</div>';
    }

    // Casilla gris (título + valor); '' si no hay valor
    $campo = function ($etiqueta, $valor, $col = 'col-sm-3') {
        $valor = rr_txt($valor);
        if ($valor === '') {
            return '';
        }
        return '<div class="' . $col . ' mb-3"><h6 class="text-primary">' . cr_h($etiqueta) . ':</h6>'
             . '<input type="text" class="form-control" value="' . cr_h($valor) . '" disabled></div>';
    };
    // Texto largo en área de texto gris; '' si no hay valor
    $texto = function ($etiqueta, $valor) {
        $valor = rr_txt($valor);
        if ($valor === '') {
            return '';
        }
        $filas = max(2, min(8, substr_count($valor, "\n") + 1 + (int)(mb_strlen($valor, 'UTF-8') / 90)));
        return '<div class="col-sm-12 mb-3">' . ($etiqueta !== '' ? '<h6 class="text-primary">' . cr_h($etiqueta) . '</h6>' : '')
             . '<textarea class="form-control" rows="' . $filas . '" disabled>' . cr_h($valor) . '</textarea></div>';
    };
    // Fila de casillas (solo si alguna tiene valor)
    $fila = function () {
        $c = implode('', func_get_args());
        return $c === '' ? '' : '<div class="form-group row mb-0">' . $c . '</div>';
    };
    // Tarjeta numerada (solo si tiene contenido)
    $tarjeta = function ($titulo, $contenido) {
        return trim($contenido) === '' ? '' : '<div class="card shadow mb-4"><div class="card-header py-3">'
             . '<h6 class="m-0 font-weight-bold text-primary">' . cr_h($titulo) . '</h6></div>'
             . '<div class="card-body pb-1">' . $contenido . '</div></div>';
    };

    $edad = '';
    if (rr_txt($r['fecha_nac']) !== '' && rr_txt($r['fecha_registro']) !== '') {
        try {
            $edad = (string)(new DateTime($r['fecha_nac']))->diff(new DateTime($r['fecha_registro']))->y;
        } catch (Exception $e) {
            $edad = '';
        }
    }
    $fecha = rr_txt($r['fecha_registro']) !== '' ? date('d/m/Y', strtotime($r['fecha_registro'])) : '';

    // Encabezado (como en mostrar_referencia_hc.php)
    $h = '<div class="text-center mb-3">'
       . '<h5 class="m-0 font-weight-bold text-primary">REFERENCIA</h5>'
       . '<h5 class="m-0 font-weight-bold text-primary">' . cr_h($r['codigo']) . '</h5>'
       . '<small class="text-gray-600">' . cr_h(trim($fecha . ' ' . rr_txt($r['hora_registro']))) . ' · ' . cr_h($r['eess_origen'])
       . (rr_txt($r['medico']) !== '' ? ' · ' . cr_h($r['medico']) : '') . '</small></div>';

    // 1.- Identificación del paciente
    $c  = $fila($campo('CÉDULA DE IDENTIDAD', rr_txt($r['ci']) === '0' ? '' : $r['ci']), $campo('NOMBRES', $r['nombre']),
                $campo('PRIMER APELLIDO', $r['paterno']), $campo('SEGUNDO APELLIDO', $r['materno']));
    $c .= $fila($campo('GÉNERO', $r['genero']), $campo('FECHA DE NACIMIENTO', rr_txt($r['fecha_nac']) !== '' ? date('d/m/Y', strtotime($r['fecha_nac'])) : ''),
                $campo('EDAD', $edad, 'col-sm-2'));
    if (rr_txt($r['discapacidad']) === 'SI') {
        $d = $r['discapacidades'] ? $r['discapacidades'][0] : array('tipo' => '', 'nivel' => '');
        $c .= $fila($campo('PERSONA CON DISCAPACIDAD', 'SI', 'col-sm-4'), $campo('TIPO DE DISCAPACIDAD', $d['tipo'], 'col-sm-4'),
                    $campo('NIVEL DE DISCAPACIDAD', $d['nivel'], 'col-sm-4'));
    }
    $c .= $fila($campo('NOMBRE DEL ACOMPAÑANTE', $r['nombre_acompanante'], 'col-sm-6'), $campo('PARENTESCO', $r['parentesco'], 'col-sm-6'));
    $c .= $fila($campo('TEL/CEL DEL ACOMPAÑANTE', $r['celular_acompanante'], 'col-sm-6'),
                $campo('TEL/CEL DEL ESTABLECIMIENTO DE SALUD', $r['tel_establecimiento'], 'col-sm-6'));
    $h .= $tarjeta('1.- IDENTIFICACIÓN DEL PACIENTE', $c);

    // 2.- Datos clínicos y signos vitales
    $c = '';
    $s = $r['signos'];
    if ($s) {
        $pa  = rr_txt($s['presion_arterial']);
        $pad = rr_txt($s['presion_arterial_d']);
        $c .= $fila($campo('TALLA [cm]', $s['talla']), $campo('PESO [kg]', $s['peso']), $campo('TEMPERATURA [°C]', $s['temperatura']),
                    $campo('FRECUENCIA CARDIACA [lpm]', $s['frec_cardiaca']));
        $c .= $fila($campo('FRECUENCIA RESPIRATORIA [cpm]', $s['frec_respiratoria']),
                    $campo('PRESIÓN ARTERIAL SISTÓLICA [mmHg]', ($pa === '0' && ($pad === '0' || $pad === '')) ? '' : $pa),
                    $campo('PRESIÓN ARTERIAL DIASTÓLICA [mmHg]', ($pad === '0' && ($pa === '0' || $pa === '')) ? '' : $pad),
                    $campo('SATURACIÓN [% O2]', $s['saturacion']));
        $c .= $fila($campo('GLASGOW', $s['glascow']));
        if (rr_txt($s['alergia']) === 'SI') {
            $c .= $fila($campo('ALÉRGIAS', 'SI'), $texto('DESCRIPCIÓN DE LA ALERGIA', $s['descripcion_alergia']));
        }
    }
    $h .= $tarjeta('2.- DATOS CLÍNICOS Y SIGNOS VITALES', $c);

    // 3.- Resumen de anamnesis y examen físico
    $c = '';
    if (rr_txt($r['estuvo_internado']) === 'SI') {
        $c .= $fila($campo('¿ESTUVO INTERNADO?', 'SI'), $campo('DÍAS DE INTERNACIÓN', (int)$r['dias_internacion'] > 0 ? (int)$r['dias_internacion'] : ''));
    }
    $c .= $fila($texto('RESUMEN ANAMNESIS', $r['resumen_anamnesis']));
    $h .= $tarjeta('3.- RESUMEN DE ANAMNESIS Y EXAMEN FISICO', $c);

    // 4.- Exámenes complementarios (solo los marcados)
    $c = '';
    if ($r['examenes']) {
        $x = '';
        foreach ($r['examenes'] as $e) {
            $x .= '<div class="col-sm-3 mb-2"><h6 class="text-primary">' . cr_h($e['examen']) . ' : <input type="checkbox" checked disabled></h6></div>';
        }
        $c .= '<div class="form-group row mb-0">' . $x . '</div>';
    }
    $c .= $fila($texto('ESPECIFIQUE', $r['especificacion_hallazgos']));
    $h .= $tarjeta('4.- REALIZO EXÁMENES COMPLEMENTARIOS DE DIAGNÓSTICO', $c);

    // 5.- Diagnósticos presuntivos
    $c = '';
    foreach ($r['diagnosticos'] as $d) {
        $cie = rr_txt($d['cie']) !== '' ? trim($d['patologia'] . ' - ' . $d['cie']) : '';
        if ($cie === '' && rr_txt($d['texto']) === '') {
            continue;
        }
        $c .= '<div class="form-group row">'
            . (rr_txt($d['texto']) !== '' ? '<div class="col-sm-6"><h6 class="m-0 font-weight-bold text-primary">DIAGNÓSTICO PRESUNTIVO</h6>'
                . '<textarea class="form-control" rows="2" disabled>' . cr_h($d['texto']) . '</textarea></div>' : '')
            . '<div class="col-sm-6"><h6 class="m-0 font-weight-bold text-primary">CIE - 10</h6>'
            . '<input type="text" class="form-control" value="' . cr_h($cie) . '" disabled></div></div>';
    }
    $h .= $tarjeta('5.- DIAGNÓSTICOS PRESUNTIVOS', $c);

    // 6 a 8
    $h .= $tarjeta('6.- TRATAMIENTO', $fila($texto('DETALLE DEL TRATAMIENTO', $r['tratamiento_ref'])));
    $h .= $tarjeta('7.- OBSERVACIONES', $fila($texto('', $r['observaciones_ref'])));
    $h .= $tarjeta('8.- CONSENTIMIENTO', $fila($campo('FIRMA EL CONSENTIMIENTO', $r['consentimiento'], 'col-sm-6')));

    // 9.- Establecimiento receptor; 10.- motivo y especialidad
    $nt = trim(rr_txt($r['nivel_establecimiento']) . ' / ' . rr_txt($r['tipo_establecimiento']), ' /');
    $h .= $tarjeta('9.- ESTABLECIMIENTO RECEPTOR', $fila($campo('ESTABLECIMIENTO', $r['eess_receptor'], 'col-sm-8'), $campo('NIVEL / TIPO', $nt, 'col-sm-4')));
    $h .= $tarjeta('10.- MOTIVO DE REFERENCIA', $fila($campo('MOTIVO', $r['motivo_referencia'], 'col-sm-6'), $campo('ESPECIALIDAD MÉDICA', $r['especialidad_medica'], 'col-sm-6')));

    // Adjunto: tarjeta compartida (comun/inc_visor_adjunto.php), con VER / OCULTAR y ABRIR EN VENTANA; solo si se adjuntó
    include_once(dirname(__DIR__) . "/comun/inc_visor_adjunto.php");
    $h .= va_tarjeta(rr_txt($r['file_ref']), 'REF');

    return $h;
}
