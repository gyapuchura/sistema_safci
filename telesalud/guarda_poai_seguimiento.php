<?php
// =========================================================================
// TELEGERENCIA · SEGUIMIENTO DEL POAI (fase 3)
//   El dueño de un POAI APROBADO registra o corrige, para cualquier mes ya empezado (siempre abierto), la cantidad realizada
//   y un detalle corto de cada actividad manual (las que no se cuentan solas). Todo cambio va a la bitácora.
// =========================================================================
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
include("inc_poai_avance.php");

if (empty($_SESSION['idusuario_ss'])) { header('Location: ../index.php'); exit; }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$id = isset($_POST['idpoai']) ? (int)$_POST['idpoai'] : 0;
$mes = isset($_POST['mes']) ? (int)$_POST['mes'] : 0;
$volver = 'poai_avance.php?id=' . $id . ($mes ? '&mes=' . $mes : '') . '#registrar';
$ir = function ($tipo, $texto, $url = null) use ($volver) { poai_aviso($tipo, $texto); header('Location: ' . ($url ?: $volver)); exit; };

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !poai_disponible($link)) { header('Location: telegerencia.php'); exit; }
if (!poai_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $ir('error', 'La página estuvo abierta mucho tiempo o se envió desde otro lugar. Vuelva a intentarlo.'); }

$p = poai_leer($link, $id);
if (!$p) { $ir('error', 'El POAI no existe.', 'telegerencia.php?tab=mi'); }
if ((int)$p['idusuario'] !== $idusuario_ss) { $ir('error', 'Solo la persona dueña del POAI registra su seguimiento.'); }
if ($p['estado'] !== 'APROBADO') { $ir('error', 'El seguimiento se registra cuando el POAI está aprobado.'); }
if (!in_array($mes, poai_seg_meses_editables($p), true)) { $ir('error', 'Ese mes todavía no empezó: solo se registran meses de la gestión hasta el mes en curso.'); }

$MES_LARGO = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$col_av = sprintf('avance_%02d', $mes); $col_de = sprintf('detalle_%02d', $mes);
$datos = isset($_POST['seg']) && is_array($_POST['seg']) ? $_POST['seg'] : [];
$actividades = array_merge($p['actividades'], $p['prioritarios']);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    mysqli_begin_transaction($link);
    $st = mysqli_prepare($link, "UPDATE poai_actividad SET $col_av = ?, $col_de = ? WHERE idpoai_actividad = ? AND idpoai = ?");
    $grupo = bitacora_nuevo_grupo();
    $n = 0;
    foreach ($actividades as $a) {
        $ida = (int)$a['idpoai_actividad'];
        if (!poai_es_manual($a) || !isset($datos[$ida]) || !is_array($datos[$ida])) { continue; }
        $x = $datos[$ida];
        $cant_txt = isset($x['cantidad']) && is_string($x['cantidad']) ? trim($x['cantidad']) : '';
        $cant = $cant_txt === '' || !is_numeric($cant_txt) ? null : max(0, min(1000000, (int)$cant_txt));
        $det = isset($x['detalle']) && is_string($x['detalle']) ? mb_substr(trim(str_replace(["\r", "\n"], ' ', $x['detalle'])), 0, 255) : '';
        if ($cant === null) { $det = ''; }   // sin cantidad no queda registro del mes
        $antes = ['cantidad' => $a[$col_av] === null ? null : (int)$a[$col_av], 'detalle' => (string)$a[$col_de]];
        $despues = ['cantidad' => $cant, 'detalle' => $det];
        if ($antes['cantidad'] === $despues['cantidad'] && $antes['detalle'] === $despues['detalle']) { continue; }
        $det_db = $det === '' ? null : $det;
        mysqli_stmt_bind_param($st, 'isii', $cant, $det_db, $ida, $id);
        mysqli_stmt_execute($st);
        $cambios = bitacora_diferencias($antes, $despues, ['cantidad', 'detalle']);
        if ($cambios) {
            bitacora_registrar($link, 'POAI', 'poai_actividad', $ida, $cambios, 'Seguimiento de ' . $MES_LARGO[$mes] . ' · ' . mb_strimwidth($a['actividad'], 0, 80, '…'),
                $idusuario_ss, $p['idestablecimiento_salud'], $grupo);
        }
        $n++;
    }
    mysqli_commit($link);
} catch (Throwable $e) {
    mysqli_rollback($link);
    $ir('error', 'No se pudo guardar el seguimiento. Vuelva a intentarlo.');
}
$ir('ok', $n ? 'Seguimiento de ' . $MES_LARGO[$mes] . ' guardado (' . $n . ' actividad(es)).' : 'No había cambios que guardar.');
