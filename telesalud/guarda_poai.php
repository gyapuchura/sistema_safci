<?php
// =========================================================================
// TELEGERENCIA · guardado del POAI
//   crear     -> borrador desde la plantilla de su nivel
//   guardar   -> guarda el formulario (sin exigir que esté completo)
//   enviar    -> guarda, valida y lo envía a revisión (al primer envío recibe el código MSYD/POAI-n/gestión)
//   eliminar  -> borra un borrador que nunca se envió
//   aprobar / observar / reabrir -> coordinación que lo revisa
//   anular    -> solo ADMINISTRADOR (conserva su número)
//   Una vez que el POAI tiene código, todo cambio queda en bitacora_edicion (modulo 'POAI').
// =========================================================================
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");

if (empty($_SESSION['idusuario_ss'])) { header('Location: ../index.php'); exit; }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$volver_lista = 'telegerencia.php?tab=mi';

$es_ajax = isset($_POST['ajax']) && $_POST['ajax'] === '1';   // guardado silencioso desde el formulario (al pasar de paso)
$nuevos_ids = [];                                            // claves nuevas del formulario (act[n1]) -> id guardado
$ir = function ($url, $tipo = null, $texto = '', $lista = []) use (&$es_ajax, &$nuevos_ids) {
    if ($es_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $tipo !== 'error', 'texto' => $texto, 'lista' => $lista, 'ids' => $nuevos_ids, 'hora' => date('H:i')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($tipo) { poai_aviso($tipo, $texto, $lista); }
    header('Location: ' . $url);
    exit;
};
// Solo se vuelve a páginas de Telegerencia
$volver = isset($_POST['volver']) && preg_match('/^telegerencia\.php(\?[^\s<>"]*)?$/', (string)$_POST['volver']) ? (string)$_POST['volver'] : $volver_lista;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !poai_disponible($link)) { $ir($volver_lista); }
if (!poai_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $ir($volver, 'error', 'La página estuvo abierta mucho tiempo o se envió desde otro lugar. Vuelva a intentarlo.'); }

$accion = isset($_POST['accion']) ? (string)$_POST['accion'] : '';
$post = function ($k, $max = 0) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? trim(str_replace("\r", '', $_POST[$k])) : ''; return $max ? mb_substr($v, 0, $max) : $v; };
$entero = function ($v, $min = 0, $max = 1000000) { if ($v === '' || $v === null || !is_numeric($v)) { return null; } return max($min, min($max, (int)$v)); };

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =========================================================================
// CREAR
// =========================================================================
if ($accion === 'crear') {
    $yo = poai_persona($link, $idusuario_ss);
    if (!$yo || !$yo['es_telesalud']) { $ir($volver_lista, 'error', 'Solo el Personal de Telesalud elabora el POAI.'); }
    if (!$yo['idmunicipio']) { $ir($volver_lista, 'error', 'Registre su lugar de trabajo en Datos laborales antes de elaborar el POAI.'); }
    $idpl = (int)$post('idpoai_plantilla');
    $abiertas = poai_plantillas_abiertas($link);
    $pl = null;
    foreach ($abiertas as $x) { if ((int)$x['idpoai_plantilla'] === $idpl) { $pl = $x; } }
    if (!$pl) { $ir($volver_lista, 'error', 'La elaboración de ese POAI no está abierta.'); }
    // Debe ser una de las plantillas que le corresponden (su nivel; en una red de coordinación, coordinación o técnico nacional)
    $mias = poai_plantillas_para($link, $yo, array_filter($abiertas, function ($x) use ($pl) { return (int)$x['gestion'] === (int)$pl['gestion']; }));
    if (!isset($mias[(int)$pl['idnivel_telesalud']]) || (int)$mias[(int)$pl['idnivel_telesalud']]['idpoai_plantilla'] !== $idpl) {
        $ir($volver_lista, 'error', 'Ese POAI no corresponde a su nivel de Telesalud ni a su lugar de trabajo.');
    }
    $gestion = (int)$pl['gestion'];
    try {
        mysqli_begin_transaction($link);
        // Bloquea los POAI de la persona en la gestión para no crear dos a la vez (doble clic)
        mysqli_query($link, "SELECT idpoai FROM poai WHERE idusuario = '$idusuario_ss' AND gestion = '$gestion' FOR UPDATE");
        if (poai_id_vigente($link, $idusuario_ss, $gestion)) { mysqli_rollback($link); $ir($volver_lista, 'info', 'Usted ya tiene un POAI de la gestión ' . $gestion . '.'); }
        $id = poai_crear($link, $yo, poai_plantilla_leer($link, $idpl), $post('tipo_coordinacion'));
        mysqli_commit($link);
    } catch (Throwable $e) {
        mysqli_rollback($link);
        $ir($volver_lista, 'error', 'No se pudo crear el POAI: ' . $e->getMessage());
    }
    $ir('poai_editar.php?id=' . $id, 'ok', 'Se creó su borrador con las actividades y metas sugeridas. Revíselo y ajústelo a su planificación.');
}

// =========================================================================
// Las demás acciones trabajan sobre un POAI existente
// =========================================================================
$idpoai = (int)(isset($_POST['idpoai']) ? $_POST['idpoai'] : 0);
$p = poai_leer($link, $idpoai);
if (!$p) { $ir($volver, 'error', 'El POAI no existe.'); }
$perm = poai_permisos($link, $p, $idusuario_ss);
$motivo = $post('motivo', 500);
$ahora = date('Y-m-d H:i:s');

// Cambio de estado con su registro en la bitácora
$cambiar_estado = function ($nuevo, $extra, $motivo_bit) use ($link, $p, $idusuario_ss) {
    $sets = ['estado' => $nuevo] + $extra;
    $cols = []; $vals = [];
    foreach ($sets as $k => $v) { $cols[] = "$k = ?"; $vals[] = $v; }
    $vals[] = (int)$p['idpoai'];
    $st = mysqli_prepare($link, 'UPDATE poai SET ' . implode(', ', $cols) . ' WHERE idpoai = ?');
    mysqli_stmt_bind_param($st, str_repeat('s', count($vals) - 1) . 'i', ...$vals);
    mysqli_stmt_execute($st);
    $antes = ['estado' => $p['estado']]; $despues = ['estado' => $nuevo];
    if (array_key_exists('motivo_observacion', $extra)) { $antes['motivo_observacion'] = $p['motivo_observacion']; $despues['motivo_observacion'] = $extra['motivo_observacion']; }
    bitacora_registrar($link, 'POAI', 'poai', (int)$p['idpoai'], bitacora_diferencias($antes, $despues, array_keys($antes)), $motivo_bit, $idusuario_ss, $p['idestablecimiento_salud']);
};

if (in_array($accion, ['aprobar', 'observar', 'reabrir', 'anular', 'eliminar'], true)) {
    if (empty($perm[$accion])) { $ir($volver, 'error', 'No puede realizar esa acción sobre este POAI (o su estado ya cambió).'); }
    if (in_array($accion, ['observar', 'reabrir', 'anular'], true) && mb_strlen($motivo) < 5) { $ir($volver, 'error', 'Escriba el motivo (al menos 5 letras).'); }
    try {
        mysqli_begin_transaction($link);
        $r = mysqli_fetch_assoc(mysqli_query($link, "SELECT estado FROM poai WHERE idpoai = '$idpoai' FOR UPDATE"));
        if (!$r || $r['estado'] !== $p['estado']) { throw new Exception('el estado del POAI cambió mientras tanto; actualice la página'); }
        if ($accion === 'aprobar') {
            $cambiar_estado('APROBADO', ['fecha_aprobacion' => $ahora, 'idusuario_aprueba' => $idusuario_ss, 'motivo_observacion' => null], 'Aprobado');
            $msg = 'POAI ' . $p['codigo'] . ' aprobado.';
        } elseif ($accion === 'observar') {
            $cambiar_estado('OBSERVADO', ['motivo_observacion' => $motivo], $motivo);
            $msg = 'POAI ' . $p['codigo'] . ' observado: volvió a la persona para su corrección.';
        } elseif ($accion === 'reabrir') {
            $cambiar_estado('OBSERVADO', ['motivo_observacion' => $motivo, 'fecha_aprobacion' => null, 'idusuario_aprueba' => null], 'Reabierto: ' . $motivo);
            $msg = 'POAI ' . $p['codigo'] . ' reabierto para corrección (conserva su código).';
        } elseif ($accion === 'anular') {
            $cambiar_estado('ANULADO', ['vigente' => null, 'motivo_observacion' => $motivo], 'Anulado: ' . $motivo);
            $msg = 'POAI ' . $p['codigo'] . ' anulado.';
        } else { // eliminar
            mysqli_query($link, "DELETE FROM poai WHERE idpoai = '$idpoai'");
            $msg = 'Borrador eliminado.';
        }
        mysqli_commit($link);
    } catch (Throwable $e) {
        mysqli_rollback($link);
        $ir($volver, 'error', 'No se pudo completar la acción: ' . $e->getMessage());
    }
    $ir($volver, 'ok', $msg);
}

// =========================================================================
// GUARDAR / ENVIAR (formulario del POAI)
// =========================================================================
if (!in_array($accion, ['guardar', 'enviar'], true)) { $ir($volver, 'error', 'Acción no válida.'); }
if (!$perm['editar']) { $ir($volver_lista, 'error', 'Este POAI ya no se puede modificar (estado: ' . $p['estado'] . ').'); }
$paso = (int)$post('paso');
$volver_form = 'poai_editar.php?id=' . $idpoai . ($paso ? '&paso=' . $paso : '');
$es_coord = poai_es_coordinacion($link, $p['idnivel_telesalud']);
$es_tec = poai_es_tecnico($link, $p['idnivel_telesalud']);

// --- Datos generales ---
$d = [
    'titulo_cargo' => $post('titulo_cargo', 255), 'lugar_trabajo' => $post('lugar_trabajo', 255), 'codigo_funcionario' => $post('codigo_funcionario', 60),
    'item' => $p['item'], 'categoria' => $post('categoria', 60), 'nivel_atencion' => $p['nivel_atencion'], 'inmediato_superior' => $post('inmediato_superior', 255),
    'relaciones_intra' => $post('relaciones_intra', 5000), 'relaciones_inter' => $post('relaciones_inter', 5000),
    'formacion' => $post('formacion', 5000), 'formacion_nota' => $post('formacion_nota', 2000), 'experiencia' => $post('experiencia', 5000),
    'experiencia_nota' => $post('experiencia_nota', 2000), 'otros_requisitos' => $post('otros_requisitos', 5000),
    'dificultades' => $post('dificultades', 5000), 'oportunidades' => $post('oportunidades', 5000),
    'poblacion' => $entero($post('poblacion'), 0, 100000000), 'meta_reconsultas' => $entero($post('meta_reconsultas'), 0, 100),
];
// Textos del cargo (razón de ser, disposiciones, funciones, cualidades...): cada persona los adapta
foreach (poai_textos_cargo($es_tec) as $k => $t) { $d[$k] = $post($k, $k === 'razon_ser' ? 3000 : 6000); }
if ($es_tec) {
    // Técnico Coordinación Nacional: componente/área, nombre del superior, supervisión descriptiva, razón del cargo y notas del cronograma
    $d['componente_area'] = $post('componente_area', 150);
    $d['nombre_superior'] = $post('nombre_superior', 200);
    $d['supervision_descriptivo'] = $post('supervision_descriptivo', 3000);
    $d['notas_cronograma'] = $post('notas_cronograma', 2000);
    $d['poblacion'] = null; $d['meta_reconsultas'] = null;
}
if ($es_coord) {
    $d['tipo_coordinacion'] = $post('tipo_coordinacion') === 'OPERATIVA' ? 'OPERATIVA' : 'DEPARTAMENTAL';
    foreach ([3, 2, 1] as $n) { $d['sup_tele' . $n] = $entero($post('sup_tele' . $n), 0, 30000); }
}
// Ítem y nivel de atención salen del registro de personal (Datos laborales) y no se escriben en el formulario
$duenio = poai_persona($link, $p['idusuario']);
if ($duenio) {
    $d['item'] = mb_substr($duenio['item'], 0, 45);
    if ($duenio['nivel_atencion'] !== '') { $d['nivel_atencion'] = mb_substr($duenio['nivel_atencion'], 0, 60); }
}
// Meses de vacación
$vac = [];
if (isset($_POST['vacaciones']) && is_array($_POST['vacaciones'])) { $vac = poai_vacaciones(implode(',', $_POST['vacaciones'])); }
$d['vacaciones'] = implode(',', $vac);
// Componentes: nombre, peso en el POAI y tipo (E/C) los fija la plantilla; no se cambian desde el formulario
$pesos = poai_pesos($p['pesos']);
$pl_pesos = poai_fila($link, "SELECT pesos FROM poai_plantilla WHERE idpoai_plantilla = '" . (int)$p['idpoai_plantilla'] . "'");
if ($pl_pesos) {
    $peso_pl = array_column(poai_pesos($pl_pesos['pesos']), 'p', 'c');
    foreach ($pesos as $i => $c) { if (isset($peso_pl[$c['c']])) { $pesos[$i]['p'] = (int)$peso_pl[$c['c']]; } }
}
$d['pesos'] = json_encode($pesos, JSON_UNESCAPED_UNICODE);
$componentes = array_column($pesos, 'c');

// --- Actividades (ACTIVIDAD) y grupos prioritarios (PRIORITARIO) ---
$existentes = [];
foreach (array_merge($p['actividades'], $p['prioritarios'], $p['funciones']) as $a) { $existentes[(int)$a['idpoai_actividad']] = $a; }
$nuevas = []; $orden = 0;
$leer_fila = function ($clave, $x, $bloque) use ($vac, &$orden, $componentes, $existentes, $entero, $POAI_PERIODOS, $p, $es_tec) {
    $s = function ($k, $max) use ($x) { return isset($x[$k]) && is_string($x[$k]) ? mb_substr(trim(str_replace("\r", '', $x[$k])), 0, $max) : ''; };
    $id = ctype_digit((string)$clave) && isset($existentes[(int)$clave]) ? (int)$clave : 0;
    $fila = ['id' => $id, 'clave' => (string)$clave, 'bloque' => $bloque, 'actividad' => $s('actividad', 255), 'fuente' => $bloque === 'PRIORITARIO' ? 'Plataforma de Telesalud' : $s('fuente', 255),
        'meta_texto' => $id ? $existentes[$id]['meta_texto'] : '',
        'indicador' => $id ? $existentes[$id]['indicador'] : '', 'orden' => ++$orden,
        'resultado' => $es_tec && $bloque !== 'PRIORITARIO' ? $s('resultado', 500) : ($id ? $existentes[$id]['resultado'] : null)];
    if ($fila['actividad'] === '') { return null; }
    // Técnico nacional: funciones y resultados (sin meta ni cronograma)
    if ($bloque === 'FUNCION') {
        $fila += ['componente' => 'FUNCIONES', 'ponderacion' => $entero($s('ponderacion', 5), 0, 100), 'periodicidad' => 'ANUAL', 'meta_anual' => 0, 'meta_periodo' => 0, 'dividir_11' => 0];
        for ($m = 1; $m <= 12; $m++) { $fila['m' . $m] = 0; }
        return $fila;
    }
    if ($bloque === 'PRIORITARIO') {
        $fila += ['componente' => $id ? $existentes[$id]['componente'] : 'GRUPOS PRIORITARIOS', 'ponderacion' => null, 'periodicidad' => 'ANUAL',
            'meta_anual' => (int)$entero($s('meta_anual', 10), 0, 100000000), 'meta_periodo' => 0];
        for ($m = 1; $m <= 12; $m++) { $fila['m' . $m] = 0; }
        $fila['dividir_11'] = 0;
        return $fila;
    }
    $comp = $s('componente', 60);
    $fila['componente'] = in_array($comp, $componentes, true) ? $comp : ($componentes ? $componentes[0] : 'OTRAS ACTIVIDADES');
    // Actividad nueva elegida de la lista de sugerencias: se cuenta sola (solo indicadores válidos para su nivel y componente)
    if (!$id) {
        $ind = $s('indicador', 40);
        if ($ind !== '' && in_array($ind, poai_sugerencias($p['idnivel_telesalud'], $fila['componente']), true)) { $fila['indicador'] = $ind; }
    }
    $fila['ponderacion'] = $entero($s('ponderacion', 5), 0, 100);
    // La periodicidad la fija la plantilla; solo las actividades que agrega la persona la eligen
    $per = $id ? $existentes[$id]['periodicidad'] : $s('periodicidad', 12);
    $fila['periodicidad'] = isset($POAI_PERIODOS[$per]) ? $per : 'MENSUAL';
    $fila['meta_periodo'] = (int)$entero($s('meta_periodo', 10), 0, 1000000);
    $fila['dividir_11'] = $vac ? 1 : 0;   // 11 meses (con mes de vacación) o 12: se elige una vez para todas las actividades
    $total = 0;
    for ($m = 1; $m <= 12; $m++) { $v = (int)$entero($s('m' . $m, 10), 0, 1000000); $fila['m' . $m] = $v; $total += $v; }
    $fila['meta_anual'] = $total;
    return $fila;
};
foreach ($es_tec ? ['act' => 'ACTIVIDAD', 'fun' => 'FUNCION'] : ['act' => 'ACTIVIDAD', 'prio' => 'PRIORITARIO'] as $campo => $bloque) {
    if (isset($_POST[$campo]) && is_array($_POST[$campo])) {
        foreach ($_POST[$campo] as $clave => $x) {
            if (!is_array($x)) { continue; }
            $fila = $leer_fila($clave, $x, $bloque);
            if ($fila) { $nuevas[] = $fila; }
        }
    }
}
// Un mismo proceso no se cuenta dos veces: si una actividad nueva repite el indicador de otra, queda como manual
$ind_usados = [];
foreach ($nuevas as $a) { if ($a['id'] && $a['indicador'] !== '') { $ind_usados[$a['indicador']] = true; } }
foreach ($nuevas as $i => $a) {
    if ($a['id'] || $a['indicador'] === '') { continue; }
    if (isset($ind_usados[$a['indicador']])) { $nuevas[$i]['indicador'] = ''; } else { $ind_usados[$a['indicador']] = true; }
}

// --- Validación para enviar ---
$errores = [];
if ($accion === 'enviar') {
    foreach (['titulo_cargo' => 'el título del cargo', 'lugar_trabajo' => 'el lugar de trabajo', 'inmediato_superior' => 'el inmediato superior'] as $k => $t) {
        if ($d[$k] === '') { $errores[] = 'Falta ' . $t . ' (paso 1).'; }
    }
    $txc = poai_textos_cargo($es_tec);
    foreach (poai_textos_obligatorios($es_tec) as $k) {
        if ($d[$k] === '') { $errores[] = 'Falta: ' . $txc[$k] . ' (paso 5).'; }
    }
    $por_comp = [];
    $hay = false;
    foreach ($nuevas as $a) {
        if ($a['bloque'] !== 'ACTIVIDAD') { continue; }
        $hay = true;
        if ($a['meta_anual'] <= 0) { $errores[] = 'La actividad «' . mb_strimwidth($a['actividad'], 0, 70, '…') . '» no tiene meta en el cronograma (paso 3).'; }
        if ($a['ponderacion'] !== null) { $por_comp[$a['componente']] = (isset($por_comp[$a['componente']]) ? $por_comp[$a['componente']] : 0) + $a['ponderacion']; }
        if ($a['ponderacion'] !== null && (int)$a['ponderacion'] === 0 && $a['meta_anual'] > 0) { $errores[] = 'La actividad «' . mb_strimwidth($a['actividad'], 0, 70, '…') . '» tiene meta pero ponderación 0% (paso 3).'; }
    }
    if (!$hay) { $errores[] = 'El POAI no tiene actividades (paso 3).'; }
    if ($es_tec) {
        if ($d['componente_area'] === '') { $errores[] = 'Falta el nombre del componente / área (paso 1).'; }
        if ($d['nombre_superior'] === '') { $errores[] = 'Falta el nombre del inmediato superior (paso 1).'; }
        $fun = array_filter($nuevas, function ($a) { return $a['bloque'] === 'FUNCION'; });
        if (!$fun) { $errores[] = 'Registre al menos una función con su resultado (paso 4).'; }
        else {
            $sf = array_sum(array_map(function ($a) { return (int)$a['ponderacion']; }, $fun));
            if ($sf !== 100) { $errores[] = 'Las ponderaciones de las funciones suman ' . $sf . '% y deben sumar 100% (paso 4).'; }
        }
    }
    foreach ($por_comp as $c => $s) {
        if ($s !== 100) { $errores[] = 'Las ponderaciones de las actividades de ' . $c . ' suman ' . $s . '% y deben sumar 100% (paso 3).'; }
    }
}

// --- Guardar ---
$campos_bit = array_keys($d);
$con_bitacora = !empty($p['codigo']);   // antes del primer envío es un borrador: no se registra cada cambio
try {
    mysqli_begin_transaction($link);
    $r = mysqli_fetch_assoc(mysqli_query($link, "SELECT estado FROM poai WHERE idpoai = '$idpoai' FOR UPDATE"));
    if (!$r || $r['estado'] !== $p['estado']) { throw new Exception('el estado del POAI cambió mientras tanto; actualice la página'); }
    $grupo = bitacora_nuevo_grupo();

    $d['fecha_modificacion'] = $ahora;
    $cols = []; $vals = [];
    foreach ($d as $k => $v) { $cols[] = "$k = ?"; $vals[] = $v; }
    $vals[] = $idpoai;
    $st = mysqli_prepare($link, 'UPDATE poai SET ' . implode(', ', $cols) . ' WHERE idpoai = ?');
    mysqli_stmt_bind_param($st, str_repeat('s', count($vals) - 1) . 'i', ...$vals);
    mysqli_stmt_execute($st);
    if ($con_bitacora) {
        $antes = $p; $antes['pesos'] = json_encode(poai_pesos($p['pesos']), JSON_UNESCAPED_UNICODE);   // mismo formato para comparar
        bitacora_registrar($link, 'POAI', 'poai', $idpoai, bitacora_diferencias($antes, $d, $campos_bit), 'Corrección del POAI', $idusuario_ss, $p['idestablecimiento_salud'], $grupo);
    }

    // Actividades: se actualizan las que siguen (así conservan su avance), se agregan las nuevas y se quitan las borradas
    $meses_sql = ''; for ($m = 1; $m <= 12; $m++) { $meses_sql .= sprintf(', meta_%02d = ?', $m); }
    $st_upd = mysqli_prepare($link, "UPDATE poai_actividad SET componente = ?, actividad = ?, resultado = ?, ponderacion = ?, periodicidad = ?, meta_texto = ?, fuente = ?, meta_anual = ?, meta_periodo = ?, orden = ?, dividir_11 = ?$meses_sql WHERE idpoai_actividad = ? AND idpoai = ?");
    $ins_sql = 'INSERT INTO poai_actividad (idpoai, bloque, componente, actividad, resultado, ponderacion, periodicidad, meta_texto, fuente, indicador, meta_anual, meta_periodo, orden, dividir_11';
    for ($m = 1; $m <= 12; $m++) { $ins_sql .= sprintf(', meta_%02d', $m); }
    $st_ins = mysqli_prepare($link, $ins_sql . ') VALUES (' . implode(', ', array_fill(0, 26, '?')) . ')');
    $campos_act = ['componente', 'actividad', 'resultado', 'ponderacion', 'periodicidad', 'meta_texto', 'fuente', 'meta_periodo', 'meta_anual', 'dividir_11', 'cronograma'];
    $crono = function ($a, $pref) { $o = []; for ($m = 1; $m <= 12; $m++) { $o[] = (int)$a[$pref === 'm' ? 'm' . $m : sprintf('meta_%02d', $m)]; } return implode(',', $o); };
    $quedan = [];
    foreach ($nuevas as $a) {
        $meses = []; for ($m = 1; $m <= 12; $m++) { $meses[] = $a['m' . $m]; }
        if ($a['id']) {
            $quedan[$a['id']] = true;
            $v = array_merge([$a['componente'], $a['actividad'], $a['resultado'], $a['ponderacion'], $a['periodicidad'], $a['meta_texto'], $a['fuente'], $a['meta_anual'], $a['meta_periodo'], $a['orden'], $a['dividir_11']], $meses, [$a['id'], $idpoai]);
            mysqli_stmt_bind_param($st_upd, 'sssisssiiii' . str_repeat('i', 12) . 'ii', ...$v);
            mysqli_stmt_execute($st_upd);
            if ($con_bitacora) {
                $antes = $existentes[$a['id']]; $antes['cronograma'] = $crono($antes, 'meta');
                $despues = $a; $despues['cronograma'] = $crono($a, 'm');
                bitacora_registrar($link, 'POAI', 'poai_actividad', $a['id'], bitacora_diferencias($antes, $despues, $campos_act), 'Corrección del POAI', $idusuario_ss, $p['idestablecimiento_salud'], $grupo);
            }
        } else {
            $v = array_merge([$idpoai, $a['bloque'], $a['componente'], $a['actividad'], $a['resultado'], $a['ponderacion'], $a['periodicidad'], $a['meta_texto'], $a['fuente'], $a['indicador'], $a['meta_anual'], $a['meta_periodo'], $a['orden'], $a['dividir_11']], $meses);
            mysqli_stmt_bind_param($st_ins, 'issssissssiiii' . str_repeat('i', 12), ...$v);
            mysqli_stmt_execute($st_ins);
            $nuevos_ids[($a['bloque'] === 'PRIORITARIO' ? 'prio' : ($a['bloque'] === 'FUNCION' ? 'fun' : 'act')) . ':' . $a['clave']] = (int)mysqli_insert_id($link);
            if ($con_bitacora) {
                bitacora_registrar($link, 'POAI', 'poai_actividad', (int)mysqli_insert_id($link), ['actividad' => [null, $a['actividad']], 'meta_anual' => [null, $a['meta_anual']]], 'Actividad agregada', $idusuario_ss, $p['idestablecimiento_salud'], $grupo);
            }
        }
    }
    foreach ($existentes as $id => $a) {
        if (isset($quedan[$id])) { continue; }
        mysqli_query($link, "DELETE FROM poai_actividad WHERE idpoai_actividad = '" . (int)$id . "' AND idpoai = '$idpoai'");
        if ($con_bitacora) {
            bitacora_registrar($link, 'POAI', 'poai_actividad', $id, ['actividad' => [$a['actividad'], null]], 'Actividad quitada', $idusuario_ss, $p['idestablecimiento_salud'], $grupo);
        }
    }

    if ($accion === 'enviar' && $errores) {
        mysqli_commit($link);   // lo cargado se guarda igual; solo no se envía
        $ir($volver_form, 'error', 'Se guardaron los cambios, pero el POAI aún no se puede enviar:', $errores);
    }
    if ($accion === 'enviar') {
        $extra = ['fecha_envio' => $ahora, 'motivo_observacion' => null];
        if (empty($p['codigo'])) {
            // Número correlativo por gestión, al primer envío
            $g = (int)$p['gestion'];
            $mx = mysqli_fetch_row(mysqli_query($link, "SELECT IFNULL(MAX(correlativo), 0) FROM poai WHERE gestion = '$g' FOR UPDATE"));
            $n = (int)$mx[0] + 1;
            $extra['correlativo'] = $n;
            $extra['codigo'] = 'MSYD/POAI-' . $n . '/' . $g;
            $p['codigo'] = $extra['codigo'];
        }
        $cambiar_estado('ENVIADO', $extra, $p['estado'] === 'OBSERVADO' ? 'Reenviado tras la observación' : 'Enviado a revisión');
    }
    mysqli_commit($link);
} catch (Throwable $e) {
    mysqli_rollback($link);
    $ir($volver_form, 'error', 'No se pudo guardar el POAI: ' . $e->getMessage());
}

if ($accion === 'enviar') { $ir('telegerencia.php?tab=mi&gestion=' . (int)$p['gestion'], 'ok', 'POAI enviado a revisión con el código ' . $p['codigo'] . '.'); }
$ir($volver_form, 'ok', 'Cambios guardados.');
