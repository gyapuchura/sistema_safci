<?php
// =====================================================================
// POAI — FASE 2: AVANCE AUTOMÁTICO
// Cuenta, mes a mes, lo que el médico registró en el sistema para las actividades con indicador
// (y los grupos prioritarios) y lo guarda en poai_actividad.avance_01..12.
// Usa EXACTAMENTE las reglas de producción de la Central de Telesalud (inc_telemedicina.php),
// filtradas por el médico dueño del POAI:
//   tic_generadas   = teleinterconsultas efectivizadas que generó (origen), por fecha de la referencia
//   tic_respuestas  = teleinterconsultas efectivizadas que respondió como especialista, por fecha de la respuesta
//   telediscusion   = teleinterconsultas efectivizadas de tipo TELEDISCUSIÓN en las que participó (generó o respondió)
//   teleconsultas   = atenciones de teleconsulta que registró
//   telemetrias     = estudios con dispositivo válido que registró (misma regla de la Central)
//   telecapacitacion / telepromocion = sesiones de Teleeducación que registró, por fecha de la sesión
//   gp_*            = servicios (de los 4 procesos) del grupo: SM, menores de 5, discapacidad, ET, ENT, oncológicos
// Requiere inc_poai.php (y por él inc_telemedicina.php).
// =====================================================================

// Cada cuánto se vuelve a calcular solo al abrir el avance (en segundos)
define('POAI_AVANCE_VIGENCIA', 3 * 3600);

// Grupos prioritarios: indicador -> grupo de tm_sql_grupos / tm_sql_diagnosticos
$POAI_GP = ['gp_embarazadas' => 'SM', 'gp_menores5' => 'SI', 'gp_discapacidad' => 'D',
    'gp_transmisibles' => 'ET', 'gp_no_transmisibles' => 'ENT', 'gp_oncologicos' => 'ONCO'];

// Ejecuta las funciones de la Central con el filtro "médico" (leen los filtros de $_GET) y deja $_GET como estaba
function poai_con_medico($idusuario, callable $fn) {
    $antes = $_GET;
    $_GET = ['idusuario_medico' => (string)(int)$idusuario];
    try { return $fn(); } finally { $_GET = $antes; }
}

// Meses del año que ya se pueden contar: en la gestión actual hasta el mes en curso; gestiones pasadas, los 12; futuras, ninguno
function poai_meses_contables($gestion) {
    $y = (int)date('Y');
    if ($gestion < $y) { return 12; }
    if ($gestion > $y) { return 0; }
    return (int)date('n');
}

// Conteo mensual [indicador => [1..12 => n]] del médico en la gestión
function poai_avance_conteos($link, $idusuario, $gestion) {
    global $POAI_GP;
    $idu = (int)$idusuario; $g = (int)$gestion;
    $ini = "$g-01-01"; $fin = "$g-12-31";
    $vacio = array_fill(1, 12, 0);
    $out = [];
    foreach (array_merge(['tic_generadas', 'tic_respuestas', 'telediscusion', 'teleconsultas', 'telemetrias', 'telecapacitacion', 'telepromocion'], array_keys($POAI_GP)) as $k) { $out[$k] = $vacio; }

    poai_con_medico($idu, function () use ($link, $ini, $fin, &$out) {
        // 1. Producción de los 4 procesos, por mes
        $mapa = ['generadas' => 'tic_generadas', 'respuestas' => 'tic_respuestas', 'teleconsultas' => 'teleconsultas', 'telemetrias' => 'telemetrias'];
        foreach (tm_produccion($link, $ini, $fin, 'mes') as $proc => $x) {
            if (!isset($mapa[$proc])) { continue; }
            foreach ($x['serie'] as $ym => $n) { $out[$mapa[$proc]][(int)substr($ym, 5, 2)] += (int)$n; }
        }
        // 2. Grupos ENT / ET / SM y oncológicos: diagnósticos (primeros 3 en referencias, 4 en atenciones); cada servicio una vez por grupo
        $vistos = [];
        $res = mysqli_query($link, "SELECT dg.proceso, dg.sid, dg.fecha, dg.cie, dg.idgrupo_priorizado FROM (" . tm_sql_diagnosticos($link, $ini, $fin, true) . ") dg");
        while ($res && $r = mysqli_fetch_assoc($res)) {
            $mes = (int)substr((string)$r['fecha'], 5, 2); if ($mes < 1) { continue; }
            $grupos = [];
            $gp = (int)$r['idgrupo_priorizado'];
            if ($gp === 1) { $grupos[] = 'ENT'; } elseif ($gp === 2) { $grupos[] = 'ET'; } elseif ($gp === 3) { $grupos[] = 'SM'; }
            if (tm_es_oncologico((string)$r['cie'])) { $grupos[] = 'ONCO'; }
            foreach ($grupos as $gr) {
                $clave = $gr . '|' . $r['proceso'] . '|' . $r['sid'];
                if (isset($vistos[$clave])) { continue; }
                $vistos[$clave] = $mes;
            }
        }
        // 3. Menores de 5 años y personas con discapacidad: por servicio
        $s = tm_sql_servicios($link, $ini, $fin);
        $res = mysqli_query($link, "SELECT s.proceso, s.sid, s.fecha, s.disc,
                IF(n.fecha_nac IS NOT NULL AND n.fecha_nac <> '0000-00-00' AND n.fecha_nac <= s.fecha AND TIMESTAMPDIFF(YEAR, n.fecha_nac, s.fecha) < 5, 1, 0) AS menor5
            FROM ($s) s LEFT JOIN nombre n ON n.idnombre = s.pac");
        while ($res && $r = mysqli_fetch_assoc($res)) {
            $mes = (int)substr((string)$r['fecha'], 5, 2); if ($mes < 1) { continue; }
            if ((int)$r['menor5'] === 1) { $vistos['SI|' . $r['proceso'] . '|' . $r['sid']] = $mes; }
            if ((int)$r['disc'] === 1) { $vistos['D|' . $r['proceso'] . '|' . $r['sid']] = $mes; }
        }
        $inv = array_flip($GLOBALS['POAI_GP']);
        foreach ($vistos as $clave => $mes) { $gr = strstr($clave, '|', true); if (isset($inv[$gr])) { $out[$inv[$gr]][$mes]++; } }
    });

    // 4. Telediscusión: teleinterconsultas efectivizadas de tipo 3 que generó o respondió
    $res = mysqli_query($link, "SELECT MONTH(r.fecha_registro) AS mes, COUNT(DISTINCT r.idreferencia_hc) AS n
        FROM referencia_hc r
        LEFT JOIN deriva_referencia_hc d ON d.idderiva_referencia_hc = (SELECT MIN(d2.idderiva_referencia_hc) FROM deriva_referencia_hc d2 WHERE d2.idreferencia_hc = r.idreferencia_hc)
        WHERE r.fecha_registro BETWEEN '$ini' AND '$fin' AND r.idtipo_teleinterconsulta = '3' AND " . tm_cond_efectivizada() . "
          AND (r.idusuario = '$idu' OR d.idusuario_r = '$idu')
        GROUP BY mes");
    while ($res && $r = mysqli_fetch_assoc($res)) { if ((int)$r['mes'] >= 1) { $out['telediscusion'][(int)$r['mes']] = (int)$r['n']; } }

    // 5. Teleeducación: sesiones registradas por el médico (1 = Telecapacitación, 2 = Telepromoción), por fecha de la sesión
    $t = mysqli_query($link, "SHOW TABLES LIKE 'teleeducacion'");
    if ($t && mysqli_num_rows($t)) {
        $res = mysqli_query($link, "SELECT idtipo_teleeducacion AS tipo, MONTH(fecha_sesion) AS mes, COUNT(*) AS n FROM teleeducacion
            WHERE idusuario = '$idu' AND fecha_sesion BETWEEN '$ini' AND '$fin' AND idtipo_teleeducacion IN (1, 2) GROUP BY tipo, mes");
        while ($res && $r = mysqli_fetch_assoc($res)) {
            if ((int)$r['mes'] < 1) { continue; }
            $out[(int)$r['tipo'] === 1 ? 'telecapacitacion' : 'telepromocion'][(int)$r['mes']] = (int)$r['n'];
        }
    }
    return $out;
}

// Reconsultas: % de atenciones (teleconsultas y telemetrías válidas) marcadas como REPETIDO, en el año contado
function poai_avance_reconsultas($link, $idusuario, $gestion, $hasta_mes) {
    $idu = (int)$idusuario; $g = (int)$gestion;
    if ($hasta_mes < 1) { return null; }
    $fin = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $g, $hasta_mes)));
    $res = mysqli_query($link, "SELECT COUNT(*) AS total, SUM(a.idrepeticion = 2) AS rep FROM atencion_psafci a
        WHERE a.idusuario = '$idu' AND a.fecha_registro BETWEEN '$g-01-01' AND '$fin'
          AND (a.idtipo_atencion = '3' OR (a.idtipo_atencion = '4' AND " . tm_cond_atencion_telemetria() . "))");
    $r = $res ? mysqli_fetch_assoc($res) : null;
    if (!$r || !(int)$r['total']) { return ['total' => 0, 'repetidas' => 0, 'pct' => null]; }
    return ['total' => (int)$r['total'], 'repetidas' => (int)$r['rep'], 'pct' => round(100 * (int)$r['rep'] / (int)$r['total'], 1)];
}

// Calcula y guarda el avance automático de un POAI (solo filas con indicador; las manuales no se tocan).
// Los meses que aún no llegan quedan en NULL. Devuelve la cantidad de actividades actualizadas.
function poai_avance_calcular($link, $idpoai) {
    $id = (int)$idpoai;
    $p = poai_fila($link, "SELECT idpoai, idusuario, gestion FROM poai WHERE idpoai = '$id'");
    if (!$p) { return 0; }
    $hasta = poai_meses_contables((int)$p['gestion']);
    $conteos = poai_avance_conteos($link, $p['idusuario'], $p['gestion']);
    $res = poai_q($link, "SELECT idpoai_actividad, indicador FROM poai_actividad WHERE idpoai = '$id' AND indicador <> ''");
    $n = 0;
    while ($res && $a = mysqli_fetch_assoc($res)) {
        if (!isset($conteos[$a['indicador']])) { continue; }
        $set = [];
        for ($m = 1; $m <= 12; $m++) { $set[] = sprintf('avance_%02d = %s', $m, $m <= $hasta ? (int)$conteos[$a['indicador']][$m] : 'NULL'); }
        mysqli_query($link, 'UPDATE poai_actividad SET ' . implode(', ', $set) . " WHERE idpoai_actividad = '" . (int)$a['idpoai_actividad'] . "'");
        $n++;
    }
    mysqli_query($link, "UPDATE poai SET avance_auto_fecha = NOW() WHERE idpoai = '$id'");
    return $n;
}

// Recalcula solo si el último cálculo tiene más de POAI_AVANCE_VIGENCIA segundos (o si se fuerza)
function poai_avance_al_dia($link, $p, $forzar = false) {
    $ult = isset($p['avance_auto_fecha']) && $p['avance_auto_fecha'] ? strtotime($p['avance_auto_fecha']) : 0;
    if ($forzar || !$ult || time() - $ult > POAI_AVANCE_VIGENCIA) { poai_avance_calcular($link, $p['idpoai']); return true; }
    return false;
}

// % de cumplimiento de una actividad hasta el mes indicado: logrado / programado (tope 100). null si no había nada programado.
function poai_cumplimiento($a, $hasta_mes) {
    $prog = 0; $logr = 0;
    for ($m = 1; $m <= $hasta_mes; $m++) {
        $prog += (int)$a[sprintf('meta_%02d', $m)];
        $logr += (int)$a[sprintf('avance_%02d', $m)];
    }
    return ['programado' => $prog, 'logrado' => $logr, 'pct' => $prog > 0 ? min(100, round(100 * $logr / $prog, 1)) : null];
}

// =====================================================================
// FASE 3: SEGUIMIENTO MANUAL
// Las actividades sin indicador (ferias, campañas, CAI, perfil epidemiológico...) las registra el médico:
// cantidad realizada en el mes + detalle corto. Solo con el POAI APROBADO; cualquier mes ya
// empezado se puede registrar o corregir (siempre abierto) y se avisa de los meses cerrados sin actualizar.
// =====================================================================
function poai_es_manual($a) {
    global $POAI_INDICADORES;
    return $a['indicador'] === '' || !isset($POAI_INDICADORES[$a['indicador']]);
}

// Meses de la gestión que el dueño puede registrar o corregir: SIEMPRE abiertos, desde enero hasta el mes en curso
// (los meses futuros no, porque todavía no pasaron). Cada cambio queda en la bitácora con su fecha.
function poai_seg_meses_editables($p) {
    if ($p['estado'] !== 'APROBADO') { return []; }
    $h = poai_meses_contables((int)$p['gestion']);
    return $h > 0 ? range(1, $h) : [];
}

// Último mes cerrado de la gestión (el mes en curso todavía no terminó)
function poai_ultimo_mes_cerrado($gestion) {
    return poai_meses_contables((int)$gestion) - ((int)$gestion === (int)date('Y') ? 1 : 0);
}

// Meses ya cerrados que la persona NO actualizó: alguna actividad manual tenía algo programado y no tiene registro
// (registrar 0 sí cuenta como actualizado: significa "no se hizo", no "me olvidé")
function poai_seg_pendientes($p, $actividades) {
    if ($p['estado'] !== 'APROBADO') { return []; }
    $out = [];
    for ($m = 1, $c = poai_ultimo_mes_cerrado($p['gestion']); $m <= $c; $m++) {
        foreach ($actividades as $a) {
            if ($a['bloque'] !== 'ACTIVIDAD' || !poai_es_manual($a)) { continue; }
            if ((int)$a[sprintf('meta_%02d', $m)] > 0 && $a[sprintf('avance_%02d', $m)] === null) { $out[] = $m; break; }
        }
    }
    return $out;
}

// "enero, febrero y marzo" (o abreviado: "ene, feb, mar")
function poai_meses_texto($meses, $corto = false) {
    $L = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = array_map(function ($m) use ($L, $corto) { return $corto ? mb_strtolower(mb_substr($L[$m], 0, 3)) : $L[$m]; }, $meses);
    if ($corto || count($t) < 2) { return implode(', ', $t); }
    $u = array_pop($t);
    return implode(', ', $t) . ' y ' . $u;
}

// Fecha del primer registro de cada mes por actividad, sacada de la bitácora: [idpoai_actividad][mes] => 'Y-m-d H:i:s'
function poai_seg_fechas($link, $idpoai) {
    $L = ['enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8, 'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12];
    $out = [];
    $res = poai_q($link, "SELECT b.id_registro, b.motivo, MIN(b.fecha_cambio) AS f FROM bitacora_edicion b
        JOIN poai_actividad a ON a.idpoai_actividad = b.id_registro
        WHERE b.modulo = 'POAI' AND b.tabla = 'poai_actividad' AND a.idpoai = '" . (int)$idpoai . "' AND b.motivo LIKE 'Seguimiento de %'
        GROUP BY b.id_registro, b.motivo");
    while ($res && $r = mysqli_fetch_assoc($res)) {
        if (preg_match('/^Seguimiento de (\S+)/u', $r['motivo'], $mm) && isset($L[$mm[1]])) {
            $ida = (int)$r['id_registro']; $m = $L[$mm[1]];
            if (!isset($out[$ida][$m]) || $r['f'] < $out[$ida][$m]) { $out[$ida][$m] = $r['f']; }
        }
    }
    return $out;
}

// ¿Se registró tarde? Después del día 10 del mes siguiente al mes que reporta
function poai_seg_tarde($gestion, $mes, $fecha) {
    $limite = date('Y-m-d 23:59:59', mktime(0, 0, 0, $mes + 1, 10, (int)$gestion));
    return $fecha > $limite;
}

// =====================================================================
// FASE 4: EVALUACIÓN
//   Cumplimiento de cada actividad = logrado / programado hasta el mes contado (tope 100 %).
//   Componente = promedio de sus actividades según la ponderación (sin ponderación: partes iguales);
//   solo entran las actividades que ya tenían algo programado.
//   Nota del POAI = promedio de los componentes según su peso en el POAI.
//   Las actividades manuales sin registro cuentan como 0 (no se registró avance).
// =====================================================================
// Escala de calificación: desde qué % corresponde cada nivel (ajustable)
$POAI_ESCALA = [
    [90, 'Satisfactorio', 'bien'],
    [70, 'Aceptable', 'medio'],
    [0,  'Insuficiente', 'bajo'],
];
// $tecnico = POAI del Técnico Coordinación Nacional (usa su propia escala: Excelente / Bueno / Regular / Malo)
function poai_escala($nota, $tecnico = false) {
    global $POAI_ESCALA, $POAI_ESCALA_TEC;
    if ($nota === null) { return ['Sin datos aún', 'nada']; }
    $esc = $tecnico && !empty($POAI_ESCALA_TEC) ? $POAI_ESCALA_TEC : $POAI_ESCALA;
    foreach ($esc as $e) { if ($nota >= $e[0]) { return [$e[1], $e[2]]; } }
    $u = end($esc);
    return [$u[1], $u[2]];
}

function poai_evaluacion($p, $actividades, $hasta) {
    $pesos = poai_pesos($p['pesos']);
    $comps = [];
    foreach ($pesos as $c) { $comps[$c['c']] = ['peso' => (int)$c['p'], 'acts' => []]; }
    foreach ($actividades as $a) {
        if ($a['bloque'] !== 'ACTIVIDAD') { continue; }
        $c = isset($comps[$a['componente']]) ? $a['componente'] : ($pesos ? $pesos[0]['c'] : '');
        if ($c === '') { continue; }
        $cu = poai_cumplimiento($a, $hasta);
        if ($cu['pct'] === null) { continue; }   // nada programado aún
        $comps[$c]['acts'][] = ['pond' => $a['ponderacion'], 'pct' => $cu['pct']];
    }
    $suma = 0; $suma_peso = 0;
    foreach ($comps as $k => $c) {
        $score = null;
        if ($c['acts']) {
            $hay_pond = false; foreach ($c['acts'] as $x) { if ($x['pond'] !== null && $x['pond'] !== '') { $hay_pond = true; } }
            $s = 0; $w = 0;
            foreach ($c['acts'] as $x) { $pw = $hay_pond ? (int)$x['pond'] : 1; $s += $pw * $x['pct']; $w += $pw; }
            $score = $w > 0 ? round($s / $w, 1) : null;
        }
        $comps[$k]['score'] = $score;
        if ($score !== null && $c['peso'] > 0) { $suma += $c['peso'] * $score; $suma_peso += $c['peso']; }
    }
    $nota = $suma_peso > 0 ? round($suma / $suma_peso, 1) : null;
    $tec = isset($p['idnivel_telesalud'], $GLOBALS['link']) && poai_es_tecnico($GLOBALS['link'], $p['idnivel_telesalud']);
    return ['nota' => $nota, 'escala' => poai_escala($nota, $tec), 'comps' => $comps];
}

// =====================================================================
// INDICADORES COMPLEMENTARIOS: grupos prioritarios y reconsultas
//   No entran en la nota (son las mismas atenciones de Telemedicina clasificadas por tipo de paciente:
//   sumarlas sería contarlas dos veces). Se evalúan aparte con un semáforo, a la misma fecha que la nota.
//   Esperado a la fecha = meta anual × meses cerrados / 12.
// =====================================================================
$POAI_RITMO = [
    [90, 'En ritmo', 'bien'],
    [70, 'Algo atrasado', 'medio'],
    [0,  'Atrasado', 'bajo'],
];
function poai_ritmo($pct) {
    global $POAI_RITMO;
    if ($pct === null) { return ['Sin meta', 'nada']; }
    foreach ($POAI_RITMO as $e) { if ($pct >= $e[0]) { return [$e[1], $e[2]]; } }
    $u = end($POAI_RITMO);
    return [$u[1], $u[2]];
}

// Grupos prioritarios hasta el mes indicado: ['grupos' => [...], 'en_ritmo' => n, 'con_meta' => n]
function poai_prioritarios_eval($prioritarios, $hasta) {
    $out = ['grupos' => [], 'en_ritmo' => 0, 'con_meta' => 0, 'hasta' => (int)$hasta];
    foreach ($prioritarios as $a) {
        $meta = (int)$a['meta_anual'];
        $logr = 0; for ($m = 1; $m <= $hasta; $m++) { $logr += (int)$a[sprintf('avance_%02d', $m)]; }
        $esp = $meta > 0 && $hasta > 0 ? $meta * $hasta / 12 : 0;
        $pct = $esp > 0 ? round(100 * $logr / $esp, 1) : null;
        $r = poai_ritmo($pct);
        if ($pct !== null) { $out['con_meta']++; if ($r[1] === 'bien') { $out['en_ritmo']++; } }
        $out['grupos'][] = ['actividad' => $a['actividad'], 'meta' => $meta, 'esperado' => (int)round($esp), 'logrado' => $logr, 'pct' => $pct, 'ritmo' => $r];
    }
    return $out;
}

// Reconsultas contra su meta (% de atenciones que son reconsultas): en ritmo si llega a la meta
function poai_reconsultas_eval($reconsultas, $meta) {
    if ($meta === null || $meta === '' || (int)$meta <= 0 || !$reconsultas || $reconsultas['pct'] === null) { return null; }
    $pct = round(100 * $reconsultas['pct'] / (int)$meta, 1);
    return ['pct' => $pct, 'ritmo' => poai_ritmo($pct)];
}

// Escalas de calificación desde la tabla escala_calificacion (si existe)
require_once __DIR__ . '/inc_escala.php';
escala_aplicar(isset($link) ? $link : null);
