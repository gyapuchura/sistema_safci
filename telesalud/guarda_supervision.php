<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
date_default_timezone_set('America/La_Paz');

// =========================================================================
// TELEGERENCIA · SUPERVISIÓN: acciones
//   crear · guardar (también en segundo plano con ajax=1) · cerrar · eliminar · anular · conformidad
//   periodo / actualizar: instrumento tipo POAI (técnico nacional): guarda y vuelve a leer el cronograma del POAI
// =========================================================================
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$ajax = isset($_POST['ajax']) && $_POST['ajax'] === '1';
$accion = isset($_POST['accion']) ? (string)$_POST['accion'] : '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

$salir = function ($tipo, $texto, $destino, $lista = []) use ($ajax) {
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $tipo === 'ok', 'mensaje' => $texto, 'lista' => $lista], JSON_UNESCAPED_UNICODE);
        exit;
    }
    sup_aviso($tipo, $texto, $lista);
    header('Location: ' . $destino);
    exit;
};
// Solo se vuelve a páginas de este módulo
$volver = isset($_POST['volver']) && preg_match('/^supervision(_editar)?\.php(\?[^\s"<>]*)?$/', (string)$_POST['volver']) ? (string)$_POST['volver'] : 'supervision.php';

if (!$idusuario_ss || $_SERVER['REQUEST_METHOD'] !== 'POST') { $salir('error', 'Su sesión terminó. Vuelva a ingresar.', '../index.php'); }
if (!sup_disponible($link)) { $salir('error', 'Los instrumentos de supervisión aún no están instalados.', 'telegerencia.php'); }
if (!sup_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $salir('error', 'La página estaba abierta hace mucho tiempo. Vuelva a intentarlo.', $volver); }

// -------------------------------------------------------------------------
// CREAR
// -------------------------------------------------------------------------
if ($accion === 'crear') {
    $idu = isset($_POST['idusuario']) ? (int)$_POST['idusuario'] : 0;
    $persona = $idu ? sup_persona($link, $idu) : null;
    if (!$persona || !$persona['iddepartamento']) { $salir('error', 'No se encontraron los datos laborales de la persona.', 'supervision.php'); }
    $inst = sup_instrumento_leer($link, isset($_POST['idsup_instrumento']) ? (int)$_POST['idsup_instrumento'] : 0);
    if (!$inst || $inst['activo'] !== 'SI' || (!$inst['variables'] && $inst['tipo_datos'] !== 'POAI')) { $salir('error', 'Elija un instrumento activo.', 'supervision.php'); }
    if ($inst['tipo_datos'] === 'POAI' && !sup_poai_aprobados($link, $idu)) { $salir('error', 'Para supervisar el cumplimiento del cronograma, la persona debe tener su POAI aprobado.', 'supervision.php'); }
    // Con nivel registrado, el instrumento debe ser el de su nivel
    if ($persona['idnivel_telesalud'] && (int)$persona['idnivel_telesalud'] !== (int)$inst['idnivel_telesalud']) {
        $salir('error', 'El instrumento no corresponde al nivel de Telesalud de la persona.', 'supervision.php');
    }
    $es_coord = $inst['tipo_datos'] === 'COORDINACION';
    $tipo = $es_coord ? (isset($_POST['tipo_coordinacion']) && $_POST['tipo_coordinacion'] === 'OPERATIVA' ? 'OPERATIVA' : 'DEPARTAMENTAL') : null;
    if ($es_coord && tm_alcance($link)['nivel'] === 'departamental') { $tipo = 'OPERATIVA'; }
    $obj = ['idusuario' => $idu, 'idnivel_telesalud' => (int)$inst['idnivel_telesalud'], 'tipo_coordinacion' => $tipo, 'iddepartamento' => $persona['iddepartamento']];
    if (!sup_puede_supervisar($link, $obj)) { $salir('error', 'No le corresponde supervisar a esta persona.', 'supervision.php'); }
    $abierto = sup_borrador_de($link, $idu);
    if ($abierto) { $salir('info', 'Esta persona ya tiene una supervisión en borrador: continúe con ella.', 'supervision_editar.php?id=' . $abierto); }
    mysqli_begin_transaction($link);
    try {
        $nuevo = sup_crear($link, $persona, $inst, $tipo, $idusuario_ss);
        mysqli_commit($link);
    } catch (Throwable $e) {
        mysqli_rollback($link);
        $salir('error', 'No se pudo crear la supervisión: ' . $e->getMessage(), 'supervision.php');
    }
    $salir('ok', 'Supervisión creada. Califique cada variable y ciérrela al terminar.', 'supervision_editar.php?id=' . $nuevo);
}

// Las demás acciones son sobre una supervisión existente
$s = $id ? sup_leer($link, $id) : null;
if (!$s) { $salir('error', 'La supervisión no existe.', 'supervision.php'); }
$perm = sup_permisos($link, $s, $idusuario_ss);

// -------------------------------------------------------------------------
// ELIMINAR (borrador)
// -------------------------------------------------------------------------
if ($accion === 'eliminar') {
    if (!$perm['eliminar']) { $salir('error', 'No puede eliminar esta supervisión.', $volver); }
    mysqli_query($link, "DELETE FROM sup_supervision WHERE idsup_supervision = '$id' AND estado = 'BORRADOR'");
    $salir('ok', 'Se eliminó el borrador de la supervisión de ' . $s['nombre_supervisado'] . '.', $volver === 'supervision_editar.php?id=' . $id ? 'supervision.php' : $volver);
}

// -------------------------------------------------------------------------
// ANULAR (ADMINISTRADOR)
// -------------------------------------------------------------------------
if ($accion === 'anular') {
    if (!$perm['anular']) { $salir('error', 'Solo el ADMINISTRADOR puede anular una supervisión cerrada.', $volver); }
    $motivo = trim(isset($_POST['motivo']) ? (string)$_POST['motivo'] : '');
    if (mb_strlen($motivo) < 5) { $salir('error', 'Escriba el motivo de la anulación.', $volver); }
    $motivo = mb_substr($motivo, 0, 500);
    $st = mysqli_prepare($link, "UPDATE sup_supervision SET estado = 'ANULADA', motivo_anulacion = ?, fecha_anulacion = NOW(), idusuario_anula = ?, fecha_modificacion = NOW() WHERE idsup_supervision = ? AND estado = 'CERRADA'");
    mysqli_stmt_bind_param($st, 'sii', $motivo, $idusuario_ss, $id);
    mysqli_stmt_execute($st);
    try { bitacora_registrar($link, 'SUPERVISION', 'sup_supervision', $id, ['estado' => ['CERRADA', 'ANULADA']], 'Anulación: ' . $motivo, $idusuario_ss, $s['idestablecimiento_salud']); } catch (Throwable $e) { }
    $salir('ok', 'La supervisión ' . $s['codigo'] . ' quedó anulada.', $volver);
}

// -------------------------------------------------------------------------
// CONFORMIDAD (la persona supervisada toma conocimiento)
// -------------------------------------------------------------------------
if ($accion === 'conformidad') {
    if (!$perm['conformidad']) { $salir('error', 'No puede registrar la conformidad de esta supervisión.', $volver); }
    $com = mb_substr(trim(isset($_POST['motivo']) ? (string)$_POST['motivo'] : ''), 0, 500);
    $st = mysqli_prepare($link, "UPDATE sup_supervision SET conformidad_fecha = NOW(), conformidad_comentario = NULLIF(?, '') WHERE idsup_supervision = ? AND conformidad_fecha IS NULL");
    mysqli_stmt_bind_param($st, 'si', $com, $id);
    mysqli_stmt_execute($st);
    try { bitacora_registrar($link, 'SUPERVISION', 'sup_supervision', $id, ['conformidad' => ['', 'TOMÓ CONOCIMIENTO']], $com !== '' ? $com : 'Toma de conocimiento', $idusuario_ss, $s['idestablecimiento_salud']); } catch (Throwable $e) { }
    $salir('ok', 'Quedó registrado que tomó conocimiento de la supervisión ' . $s['codigo'] . '.', 'supervision.php?vista=mias');
}

// -------------------------------------------------------------------------
// GUARDAR / CERRAR (borrador)
// -------------------------------------------------------------------------
if (!in_array($accion, ['guardar', 'cerrar', 'periodo', 'actualizar'], true)) { $salir('error', 'Acción no válida.', $volver); }
$es_poai = $s['tipo_datos'] === 'POAI';
$rehacer = $es_poai && in_array($accion, ['periodo', 'actualizar'], true) ? $accion : '';
if ($rehacer) { $accion = 'guardar'; }
if (!$perm['editar']) { $salir('error', $s['estado'] === 'BORRADOR' ? 'No puede editar esta supervisión.' : 'La supervisión ya está ' . mb_strtolower($SUP_ESTADOS[$s['estado']][0]) . ' y no se puede modificar.', 'supervision.php'); }
$volver_ed = 'supervision_editar.php?id=' . $id;
// Un campo que no llega en el envío conserva su valor guardado (no se borra)
$P = function ($k, $largo = 255) use ($s) {
    $v = isset($_POST[$k]) ? (string)$_POST[$k] : (isset($s[$k]) ? (string)$s[$k] : '');
    return mb_substr(trim($v), 0, $largo);
};
$fecha_ok = function ($v) { $d = DateTime::createFromFormat('Y-m-d', $v); return $d && $d->format('Y-m-d') === $v ? $v : null; };
$entero = function ($k) use ($s) {
    if (!isset($_POST[$k])) { return isset($s[$k]) && $s[$k] !== null ? (int)$s[$k] : null; }
    $v = trim((string)$_POST[$k]);
    return $v === '' || !preg_match('/^\d{1,7}$/', $v) ? null : (int)$v;
};
$errores = [];

// --- Cabecera ---
$fecha = $fecha_ok($P('fecha_supervision', 10));
if (!$fecha) { $errores[] = 'La fecha de supervisión no es válida.'; $fecha = $s['fecha_supervision']; }
elseif ($fecha > date('Y-m-d')) { $errores[] = 'La fecha de supervisión no puede ser posterior a hoy.'; $fecha = $s['fecha_supervision']; }
elseif ($fecha < '2020-01-01') { $errores[] = 'La fecha de supervisión es demasiado antigua.'; $fecha = $s['fecha_supervision']; }
$hora = $P('hora_supervision', 5);
$hora = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) ? $hora . ':00' : null;
$fa = $P('fecha_asignacion_cargo', 10); $fi = $P('fecha_ingreso_msyd', 10);
$fa = $fa === '' ? null : $fecha_ok($fa); $fi = $fi === '' ? null : $fecha_ok($fi);
if ($fa && $fa > $fecha) { $errores[] = 'La fecha de asignación al cargo no puede ser posterior a la supervisión.'; $fa = null; }
if ($fi && $fi > $fecha) { $errores[] = 'La fecha de ingreso al MSyD no puede ser posterior a la supervisión.'; $fi = null; }
$correo = $P('correo', 150);
if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) { $errores[] = 'El correo electrónico no es válido.'; $correo = $s['correo']; }
$ant = sup_ultima($link, $s['idusuario'], $fecha, $id);

$campos = [
    'fecha_supervision' => $fecha, 'hora_supervision' => $hora, 'gestion' => (int)substr($fecha, 0, 4),
    'cargo' => mb_strtoupper($P('cargo')), 'nivel_atencion' => $P('nivel_atencion', 60), 'codigo_snis' => $P('codigo_snis', 45),
    'telefono' => $P('telefono', 60), 'correo' => $correo, 'fecha_asignacion_cargo' => $fa, 'fecha_ingreso_msyd' => $fi,
    'idsup_anterior' => $ant ? (int)$ant['idsup_supervision'] : null, 'fecha_ultima_sup' => $ant ? $ant['fecha_supervision'] : null,
    'nota_ultima_sup' => $ant ? $ant['porcentaje'] : null, 'categoria_ultima' => $ant ? $ant['categoria'] : null,
    'observaciones' => $P('observaciones', 5000),
];
if ($s['tipo_datos'] === 'COORDINACION') {
    foreach (['co_tele3', 'co_tele2', 'co_tele1', 'co_medicos_cargo', 'co_comisionados', 'co_puntos_implementados', 'co_puntos_activos', 'co_puntos_acefalos'] as $k) { $campos[$k] = $entero($k); }
    $campos['co_operativo'] = mb_strtoupper($P('co_operativo', 200));
    if ($campos['co_puntos_activos'] !== null && $campos['co_puntos_implementados'] !== null && $campos['co_puntos_activos'] > $campos['co_puntos_implementados']) {
        $errores[] = 'Los puntos de telesalud activos no pueden ser más que los implementados.';
    }
} else {
    foreach (['pob_total', 'pob_menor5', 'pob_cronicos', 'pob_gestantes', 'pob_mayor60', 'pob_discapacidad'] as $k) { $campos[$k] = $entero($k); }
    if ($campos['pob_total'] !== null) {
        foreach (['pob_menor5' => 'menores de 5 años', 'pob_gestantes' => 'gestantes', 'pob_mayor60' => 'mayores de 60 años', 'pob_cronicos' => 'pacientes con enfermedad crónica', 'pob_discapacidad' => 'personas con discapacidad'] as $k => $t) {
            if ($campos[$k] !== null && $campos[$k] > $campos['pob_total']) { $errores[] = 'La población de ' . $t . ' no puede ser mayor que la población total.'; }
        }
    }
}

// --- Puntajes y observaciones ---
$pun = isset($_POST['puntaje']) && is_array($_POST['puntaje']) ? $_POST['puntaje'] : [];
$est_post = isset($_POST['estado']) && is_array($_POST['estado']) ? $_POST['estado'] : [];
$obs = isset($_POST['obs']) && is_array($_POST['obs']) ? $_POST['obs'] : [];
$nuevas = []; $s['respuestas_calc'] = [];
foreach ($s['respuestas'] as $r) {
    $k = (int)$r['idsup_respuesta'];
    if ($es_poai) {
        // POAI: el supervisor elige el estado de la actividad; el puntaje se calcula con su ponderación
        $est = isset($est_post[$k]) ? (string)$est_post[$k] : '';
        if ($est !== '' && !isset($SUP_ESTADOS_POAI[$est])) { $errores[] = 'La actividad ' . (int)$r['numero'] . ' tiene un estado no válido.'; $est = ''; }
        $p = $est !== '' ? sup_poai_puntaje($r, $est) : null;
        $o = isset($obs[$k]) ? mb_substr(trim((string)$obs[$k]), 0, 2000) : '';
        $nuevas[$k] = ['puntaje' => $p, 'observacion' => $o, 'estado' => $est !== '' ? $est : null];
        $r['puntaje'] = $p; $r['estado_poai'] = $est !== '' ? $est : null; $s['respuestas_calc'][] = $r;
        continue;
    }
    $v = isset($pun[$k]) ? trim((string)$pun[$k]) : '';
    $v = str_replace(',', '.', $v);
    $p = null;
    if ($v !== '') {
        if (is_numeric($v) && sup_puntaje_valido($r['ops'], $v)) { $p = round((float)$v, 2); }
        else { $errores[] = 'La variable ' . (int)$r['numero'] . ' tiene un puntaje que no está en su escala.'; }
    }
    $o = isset($obs[$k]) ? mb_substr(trim((string)$obs[$k]), 0, 2000) : '';
    $nuevas[$k] = ['puntaje' => $p, 'observacion' => $o];
    $r['puntaje'] = $p; $s['respuestas_calc'][] = $r;
}

// --- Supervisores ---
$sn = isset($_POST['sup_nombre']) && is_array($_POST['sup_nombre']) ? $_POST['sup_nombre'] : [];
$sc = isset($_POST['sup_cargo']) && is_array($_POST['sup_cargo']) ? $_POST['sup_cargo'] : [];
$si = isset($_POST['sup_idusuario']) && is_array($_POST['sup_idusuario']) ? $_POST['sup_idusuario'] : [];
$supervisores = []; $vistos = [];
foreach ($sn as $i => $nom) {
    $nom = mb_strtoupper(mb_substr(trim((string)$nom), 0, 200));
    if ($nom === '') { continue; }
    $iu = isset($si[$i]) && (int)$si[$i] > 0 ? (int)$si[$i] : null;
    if ($iu === (int)$s['idusuario']) { $errores[] = 'La persona supervisada no puede figurar como supervisor.'; continue; }
    $clave = $iu ? 'u' . $iu : 'n' . $nom;
    if (isset($vistos[$clave])) { continue; }
    $vistos[$clave] = true;
    $supervisores[] = ['idusuario' => $iu, 'nombre' => $nom, 'cargo' => mb_strtoupper(mb_substr(trim(isset($sc[$i]) ? (string)$sc[$i] : ''), 0, 200))];
}
if (!$supervisores) { $errores[] = 'Registre al menos un supervisor.'; }

// --- Requisitos para cerrar ---
$tot = sup_totales($s['respuestas_calc']);
if ($accion === 'cerrar') {
    if ($tot['faltan']) { $errores[] = 'Faltan calificar ' . count($tot['faltan']) . ' variable(s): ' . implode(', ', $tot['faltan']) . '.'; }
    if (!$hora) { $errores[] = 'Registre la hora de la supervisión.'; }
    if ($es_poai) { if ($tot['max'] <= 0) { $errores[] = 'Ninguna actividad tiene meta en el periodo evaluado: elija otro periodo.'; } }
    elseif (abs($tot['max'] - 100) > 0.001) { $errores[] = 'El instrumento no suma 100 puntos (' . sup_num($tot['max']) . '). Avise al ADMINISTRADOR.'; }
    foreach ($supervisores as $x) { if ($x['cargo'] === '') { $errores[] = 'Registre el cargo de cada supervisor.'; break; } }
}
// Al guardar se aceptan los datos válidos aunque falte algo; al cerrar, cualquier error lo impide
if ($accion === 'cerrar' && $errores) { $salir('error', 'No se pudo cerrar la supervisión:', $volver_ed, $errores); }

mysqli_begin_transaction($link);
try {
    $campos['puntaje'] = $tot['puntaje']; $campos['puntaje_max'] = $tot['max']; $campos['porcentaje'] = $tot['faltan'] ? null : $tot['pct'];
    $campos['fecha_modificacion'] = date('Y-m-d H:i:s');
    if ($accion === 'cerrar') {
        $res = sup_resultado($link, array_merge($s, $campos, ['respuestas' => $s['respuestas_calc']]));
        $g = $campos['gestion'];
        $r = mysqli_fetch_row(mysqli_query($link, "SELECT IFNULL(MAX(correlativo), 0) + 1 FROM sup_supervision WHERE gestion = '$g' FOR UPDATE"));
        $campos += ['estado' => 'CERRADA', 'correlativo' => (int)$r[0], 'codigo' => 'MSYD/SUP-' . (int)$r[0] . '/' . $g, 'categoria' => $res['categoria'],
            'reincidencia' => $res['vez'], 'accion_recomendada' => $res['accion'], 'proxima_supervision' => $res['proxima'], 'fecha_cierre' => date('Y-m-d H:i:s')];
    }
    $sets = []; $vals = [];
    foreach ($campos as $k => $v) { $sets[] = "$k = ?"; $vals[] = $v; }
    $vals[] = $id;
    $st = mysqli_prepare($link, 'UPDATE sup_supervision SET ' . implode(', ', $sets) . " WHERE idsup_supervision = ? AND estado = 'BORRADOR'");
    mysqli_stmt_bind_param($st, str_repeat('s', count($vals) - 1) . 'i', ...$vals);
    if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_stmt_error($st)); }
    if (mysqli_stmt_affected_rows($st) < 1) { throw new Exception('la supervisión ya no está en borrador'); }

    $st = mysqli_prepare($link, 'UPDATE sup_respuesta SET puntaje = ?, observacion = ? WHERE idsup_respuesta = ? AND idsup_supervision = ?');
    $st_e = $es_poai ? mysqli_prepare($link, 'UPDATE sup_respuesta SET estado_poai = ? WHERE idsup_respuesta = ? AND idsup_supervision = ?') : null;
    foreach ($nuevas as $k => $n) {
        $p = $n['puntaje']; $o = $n['observacion'] !== '' ? $n['observacion'] : null;
        mysqli_stmt_bind_param($st, 'ssii', $p, $o, $k, $id);
        mysqli_stmt_execute($st);
        if ($st_e) { $e = $n['estado']; mysqli_stmt_bind_param($st_e, 'sii', $e, $k, $id); mysqli_stmt_execute($st_e); }
    }
    if ($supervisores) {
        mysqli_query($link, "DELETE FROM sup_supervisor WHERE idsup_supervision = '$id'");
        $st = mysqli_prepare($link, 'INSERT INTO sup_supervisor (idsup_supervision, idusuario, nombre, cargo, orden) VALUES (?, ?, ?, ?, ?)');
        foreach ($supervisores as $i => $x) {
            $o = $i + 1; $iu = $x['idusuario'];
            mysqli_stmt_bind_param($st, 'iissi', $id, $iu, $x['nombre'], $x['cargo'], $o);
            mysqli_stmt_execute($st);
        }
    }
    if ($accion === 'cerrar') {
        bitacora_registrar($link, 'SUPERVISION', 'sup_supervision', $id, ['estado' => ['BORRADOR', 'CERRADA'], 'codigo' => ['', $campos['codigo']], 'porcentaje' => ['', $campos['porcentaje']], 'categoria' => ['', $campos['categoria']]],
            'Cierre de la supervisión', $idusuario_ss, $s['idestablecimiento_salud']);
    }
    mysqli_commit($link);
} catch (Throwable $e) {
    mysqli_rollback($link);
    $salir('error', 'No se pudo guardar: ' . $e->getMessage(), $volver_ed);
}

if ($accion === 'cerrar') {
    $salir('ok', 'Supervisión cerrada con el código ' . $campos['codigo'] . ': ' . sup_num($campos['porcentaje']) . ' puntos, ' . mb_strtolower($campos['categoria']) . '. Próxima supervisión: ' . sup_fecha($campos['proxima_supervision']) . '.',
        'supervision.php?vista=registros&gestion=' . $campos['gestion']);
}
// POAI: cambiar el periodo evaluado o volver a leer el cronograma (lo guardado arriba ya quedó)
if ($rehacer) {
    $aprob = sup_poai_aprobados($link, $s['idusuario']);
    $ge = isset($_POST['periodo_gestion']) ? (int)$_POST['periodo_gestion'] : (int)$s['periodo_gestion'];
    $de = isset($_POST['periodo_desde']) ? (int)$_POST['periodo_desde'] : (int)$s['periodo_desde'];
    $ha = isset($_POST['periodo_hasta']) ? (int)$_POST['periodo_hasta'] : (int)$s['periodo_hasta'];
    if ($rehacer === 'actualizar') { $ge = (int)$s['periodo_gestion']; $de = (int)$s['periodo_desde']; $ha = (int)$s['periodo_hasta']; }
    if (!isset($aprob[$ge])) { $salir('error', 'La persona no tiene un POAI aprobado de la gestión ' . $ge . '.', $volver_ed); }
    if ($de < 1 || $ha > 12 || $de > $ha) { $salir('error', 'El periodo no es válido: el mes inicial debe ser anterior o igual al final.', $volver_ed); }
    $mismo = $ge === (int)$s['periodo_gestion'] && $de === (int)$s['periodo_desde'] && $ha === (int)$s['periodo_hasta'];
    mysqli_begin_transaction($link);
    try {
        $n = sup_poai_snapshot($link, $id, $aprob[$ge], $ge, $de, $ha, $mismo);
        mysqli_commit($link);
    } catch (Throwable $e) {
        mysqli_rollback($link);
        $salir('error', 'No se pudo leer el cronograma del POAI: ' . $e->getMessage(), $volver_ed);
    }
    $salir('ok', $mismo ? 'Se volvieron a leer la meta y la ejecución del POAI (' . sup_periodo_texto($ge, $de, $ha) . '); se conservaron los estados elegidos.'
        : 'Periodo evaluado: ' . sup_periodo_texto($ge, $de, $ha) . ' (' . $n . ' actividades). Elija el estado de cada actividad.', $volver_ed . '#evaluacion');
}
if ($ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'mensaje' => 'Guardado ' . date('H:i'), 'avisos' => $errores], JSON_UNESCAPED_UNICODE);
    exit;
}
$salir($errores ? 'info' : 'ok', $errores ? 'Se guardó el borrador, pero revise:' : 'Borrador guardado.', $volver_ed, $errores);
