<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
date_default_timezone_set('America/La_Paz');

// =========================================================================
// TELEGERENCIA · SUPERVISIÓN: guardar un instrumento o copiar una versión (solo ADMINISTRADOR)
// =========================================================================
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$volver = 'supervision.php?vista=instrumentos';
$salir = function ($tipo, $texto, $destino, $lista = []) { sup_aviso($tipo, $texto, $lista); header('Location: ' . $destino); exit; };
if (!$idusuario_ss || $_SERVER['REQUEST_METHOD'] !== 'POST') { $salir('error', 'Su sesión terminó.', '../index.php'); }
if (!sup_disponible($link) || !sup_es_admin()) { $salir('error', 'Solo el ADMINISTRADOR edita los instrumentos.', 'supervision.php'); }
if (!sup_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $salir('error', 'La página estaba abierta hace mucho tiempo. Vuelva a intentarlo.', $volver); }
$accion = isset($_POST['accion']) ? (string)$_POST['accion'] : '';
$version_ok = function ($v) { $v = trim((string)$v); return preg_match('/^[A-Za-z0-9.\- ]{3,20}$/', $v) ? $v : ''; };

// -------------------------------------------------------------------------
// COPIAR TODA UNA VERSIÓN (queda inactiva para revisarla antes de activarla)
// -------------------------------------------------------------------------
if ($accion === 'copiar') {
    $orig = $version_ok(isset($_POST['version_origen']) ? $_POST['version_origen'] : '');
    $dest = $version_ok(isset($_POST['version_destino']) ? $_POST['version_destino'] : '');
    if ($orig === '' || $dest === '' || $orig === $dest) { $salir('error', 'Escriba una gestión nueva válida (por ejemplo 2028).', $volver); }
    $e = mysqli_real_escape_string($link, $dest);
    $r = poai_fila($link, "SELECT COUNT(*) AS n FROM sup_instrumento WHERE version = '$e'");
    if ($r && (int)$r['n'] > 0) { $salir('error', 'Ya existe la versión ' . $dest . '.', $volver); }
    mysqli_begin_transaction($link);
    try {
        $o = mysqli_real_escape_string($link, $orig);
        $res = poai_q($link, "SELECT idsup_instrumento FROM sup_instrumento WHERE version = '$o'");
        $n = 0;
        while ($res && $row = mysqli_fetch_row($res)) {
            $idv = (int)$row[0];
            mysqli_query($link, "INSERT INTO sup_instrumento (version, idnivel_telesalud, nombre, tipo_datos, area_opcional, activo, fecha_modificacion)
                SELECT '$e', idnivel_telesalud, nombre, tipo_datos, area_opcional, 'NO', NOW() FROM sup_instrumento WHERE idsup_instrumento = '$idv'");
            $nuevo = (int)mysqli_insert_id($link);
            mysqli_query($link, "INSERT INTO sup_variable (idsup_instrumento, numero, variable, verificacion, puntaje_max, opciones, sugerencia, orden)
                SELECT '$nuevo', numero, variable, verificacion, puntaje_max, opciones, sugerencia, orden FROM sup_variable WHERE idsup_instrumento = '$idv'");
            $n++;
        }
        mysqli_commit($link);
    } catch (Throwable $ex) { mysqli_rollback($link); $salir('error', 'No se pudo copiar: ' . $ex->getMessage(), $volver); }
    $salir('ok', 'Se copiaron ' . $n . ' instrumento(s) como ' . $dest . '. Revíselos y actívelos cuando corresponda.', $volver);
}

// -------------------------------------------------------------------------
// GUARDAR UN INSTRUMENTO
// -------------------------------------------------------------------------
if ($accion !== 'guardar') { $salir('error', 'Acción no válida.', $volver); }
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$inst = sup_instrumento_leer($link, $id);
if (!$inst) { $salir('error', 'El instrumento no existe.', $volver); }
$editar = 'supervision_instrumento.php?id=' . $id;
$errores = [];
$nombre = mb_strtoupper(mb_substr(trim(isset($_POST['nombre']) ? (string)$_POST['nombre'] : ''), 0, 100));
$version = $version_ok(isset($_POST['version']) ? $_POST['version'] : '');
if ($nombre === '') { $errores[] = 'Escriba el subtítulo del documento.'; }
if ($version === '') { $errores[] = 'La gestión no es válida.'; }
elseif ($version !== $inst['version']) {
    $r = poai_fila($link, "SELECT idsup_instrumento FROM sup_instrumento WHERE version = '" . mysqli_real_escape_string($link, $version) . "' AND idnivel_telesalud = '" . (int)$inst['idnivel_telesalud'] . "' AND idsup_instrumento <> '$id'");
    if ($r) { $errores[] = 'Ya existe un instrumento ' . $version . ' para este nivel.'; }
}
$activo = isset($_POST['activo']) ? 'SI' : 'NO';
$area_opcional = isset($_POST['area_opcional']) ? 1 : 0;

$col = function ($k) { return isset($_POST[$k]) && is_array($_POST[$k]) ? array_values($_POST[$k]) : []; };
$V = $col('variable'); $VE = $col('verificacion'); $OP = $col('opciones'); $SG = $col('sugerencia'); $IDV = $col('idv');
$validos_ids = array_map('intval', array_column($inst['variables'], 'idsup_variable'));
$variables = []; $total = 0;
foreach ($V as $i => $texto) {
    $texto = trim(str_replace("\r\n", "\n", (string)$texto));
    $verif = trim(str_replace("\r\n", "\n", isset($VE[$i]) ? (string)$VE[$i] : ''));
    $n = $i + 1;
    if ($texto === '' && $verif === '' && trim(isset($OP[$i]) ? (string)$OP[$i] : '') === '') { continue; }   // fila vacía
    if ($texto === '') { $errores[] = "Variable $n: escriba la variable."; }
    if ($verif === '') { $errores[] = "Variable $n: escriba qué verificar."; }
    $ops = []; $vistos = [];
    foreach (preg_split('/\r\n|\r|\n/', isset($OP[$i]) ? (string)$OP[$i] : '') as $l) {
        if (trim($l) === '') { continue; }
        if (!preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*(?:pts?|puntos?)?\s*=\s*(.+?)\s*(?:\|\s*(\d+(?:[.,]\d+)?)\s*%?)?\s*$/iu', $l, $m)) { $errores[] = "Variable $n: la línea «" . trim($l) . "» no sigue el formato «puntos = descripción»."; continue; }
        $p = round((float)str_replace(',', '.', $m[1]), 2);
        if (isset($vistos[(string)$p])) { $errores[] = "Variable $n: el puntaje " . sup_num($p) . ' está repetido.'; continue; }
        $vistos[(string)$p] = true;
        $min = isset($m[3]) && $m[3] !== '' ? round((float)str_replace(',', '.', $m[3]), 2) : null;
        if ($min !== null && $min > 100) { $errores[] = "Variable $n: el % mínimo no puede pasar de 100."; }
        $ops[] = ['p' => $p, 't' => mb_substr(trim($m[2]), 0, 200), 'm' => $min];
    }
    if (count($ops) < 2) { $errores[] = "Variable $n: necesita al menos dos opciones de puntaje."; continue; }
    usort($ops, function ($a, $b) { return $b['p'] <=> $a['p']; });
    $max = $ops[0]['p'];
    $total += $max;
    $sg = isset($SG[$i]) && isset($SUP_SUGERENCIAS[(string)$SG[$i]]) ? (string)$SG[$i] : '';
    $idv = isset($IDV[$i]) && in_array((int)$IDV[$i], $validos_ids, true) ? (int)$IDV[$i] : 0;
    $variables[] = ['id' => $idv, 'variable' => mb_substr($texto, 0, 3000), 'verificacion' => mb_substr($verif, 0, 3000), 'max' => $max,
        'opciones' => json_encode($ops, JSON_UNESCAPED_UNICODE), 'sugerencia' => $sg];
}
if (!$variables) { $errores[] = 'El instrumento necesita al menos una variable.'; }
if ($activo === 'SI' && abs($total - 100) > 0.001) { $errores[] = 'Para dejarlo activo, el puntaje total debe sumar 100 (ahora suma ' . sup_num($total) . ').'; }
if ($inst['tipo_datos'] === 'POAI') {
    // técnico de la Coordinación Nacional: sin variables (las filas salen de su POAI aprobado)
    if ($errores) { $salir('error', 'No se guardó el instrumento:', $editar, $errores); }
    if ($activo === 'SI') { mysqli_query($link, "UPDATE sup_instrumento SET activo = 'NO' WHERE idnivel_telesalud = '" . (int)$inst['idnivel_telesalud'] . "' AND idsup_instrumento <> '$id'"); }
    $st = mysqli_prepare($link, 'UPDATE sup_instrumento SET nombre = ?, version = ?, activo = ?, fecha_modificacion = NOW() WHERE idsup_instrumento = ?');
    mysqli_stmt_bind_param($st, 'sssi', $nombre, $version, $activo, $id);
    mysqli_stmt_execute($st);
    $salir('ok', 'Instrumento guardado' . ($activo === 'SI' ? ', activo.' : ', inactivo.'), $editar);
}
if ($errores) { $salir('error', 'No se guardó el instrumento:', $editar, $errores); }

mysqli_begin_transaction($link);
try {
    if ($activo === 'SI') { mysqli_query($link, "UPDATE sup_instrumento SET activo = 'NO' WHERE idnivel_telesalud = '" . (int)$inst['idnivel_telesalud'] . "' AND idsup_instrumento <> '$id'"); }
    $st = mysqli_prepare($link, 'UPDATE sup_instrumento SET nombre = ?, version = ?, activo = ?, area_opcional = ?, fecha_modificacion = NOW() WHERE idsup_instrumento = ?');
    mysqli_stmt_bind_param($st, 'sssii', $nombre, $version, $activo, $area_opcional, $id);
    mysqli_stmt_execute($st);
    // Variables: se actualizan las que siguen, se agregan las nuevas y se borran las quitadas
    $quedan = array_filter(array_column($variables, 'id'));
    mysqli_query($link, "DELETE FROM sup_variable WHERE idsup_instrumento = '$id'" . ($quedan ? ' AND idsup_variable NOT IN (' . implode(',', array_map('intval', $quedan)) . ')' : ''));
    $up = mysqli_prepare($link, 'UPDATE sup_variable SET numero = ?, variable = ?, verificacion = ?, puntaje_max = ?, opciones = ?, sugerencia = ?, orden = ? WHERE idsup_variable = ? AND idsup_instrumento = ?');
    $in = mysqli_prepare($link, 'INSERT INTO sup_variable (idsup_instrumento, numero, variable, verificacion, puntaje_max, opciones, sugerencia, orden) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($variables as $i => $v) {
        $n = $i + 1; $orden = $n * 10; $max = (string)$v['max'];
        if ($v['id']) { mysqli_stmt_bind_param($up, 'isssssiii', $n, $v['variable'], $v['verificacion'], $max, $v['opciones'], $v['sugerencia'], $orden, $v['id'], $id); mysqli_stmt_execute($up); }
        else { mysqli_stmt_bind_param($in, 'iisssssi', $id, $n, $v['variable'], $v['verificacion'], $max, $v['opciones'], $v['sugerencia'], $orden); mysqli_stmt_execute($in); }
    }
    mysqli_commit($link);
} catch (Throwable $ex) { mysqli_rollback($link); $salir('error', 'No se pudo guardar: ' . $ex->getMessage(), $editar); }
$salir('ok', 'Instrumento guardado: ' . count($variables) . ' variables, ' . sup_num($total) . ' puntos' . ($activo === 'SI' ? ', activo.' : ', inactivo.'), $editar);
