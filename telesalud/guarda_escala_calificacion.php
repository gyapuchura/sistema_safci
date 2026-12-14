<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
date_default_timezone_set('America/La_Paz');

// =========================================================================
// TELEGERENCIA · guardar las escalas de calificación (solo ADMINISTRADOR)
//   Solo se actualizan filas existentes (no se agregan ni se quitan categorías).
//   Validación por escala: "desde" entre 0 y 100, de mayor a menor, la última en 0;
//   nombres no vacíos y distintos (Supervisión: los nombres no se cambian).
// =========================================================================
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$volver = isset($_POST['volver']) && in_array($_POST['volver'], ['telegerencia.php?tab=plantillas', 'supervision.php?vista=instrumentos'], true) ? $_POST['volver'] : 'telegerencia.php?tab=plantillas';
$pagina = 'escala_calificacion.php' . ($volver === 'supervision.php?vista=instrumentos' ? '?desde=supervision' : '');
$ir = function ($tipo, $texto, $destino, $lista = []) { poai_aviso($tipo, $texto, $lista); header('Location: ' . $destino); exit; };
if (!$idusuario_ss || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../index.php'); exit; }
if (!poai_es_admin()) { $ir('error', 'Solo el ADMINISTRADOR edita las escalas.', 'telegerencia.php'); }
if (!poai_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $ir('error', 'La página estuvo abierta mucho tiempo. Vuelva a intentarlo.', $pagina); }
$escalas = escala_filas($link);
if (!$escalas) { $ir('error', 'Falta ejecutar base_datos/escala_calificacion.sql.', $pagina); }
$post = isset($_POST['esc']) && is_array($_POST['esc']) ? $_POST['esc'] : [];

$errores = []; $cambios = [];
foreach ($escalas as $tipo => $filas) {
    $nombre_tipo = isset($ESCALA_TIPOS[$tipo]) ? $ESCALA_TIPOS[$tipo] : $tipo;
    $previo = null; $nombres = []; $n = count($filas);
    foreach ($filas as $i => $f) {
        $id = (int)$f['idescala_calificacion'];
        $x = isset($post[$id]) && is_array($post[$id]) ? $post[$id] : [];
        $txt = function ($k, $def) use ($x) { return isset($x[$k]) && is_string($x[$k]) ? trim(str_replace(["\r\n", "\r"], "\n", $x[$k])) : $def; };
        $cat = $tipo === 'SUPERVISION' ? $f['categoria'] : preg_replace('/\s+/u', ' ', $txt('categoria', $f['categoria']));
        $desde_t = str_replace(',', '.', $txt('desde', (string)$f['desde']));
        $desde = $i === $n - 1 ? 0.0 : (is_numeric($desde_t) ? round((float)$desde_t, 2) : -1);
        if ($cat === '' || mb_strlen($cat) > 40) { $errores[] = $nombre_tipo . ': escriba el nombre de cada categoría (hasta 40 letras).'; }
        if (isset($nombres[mb_strtolower($cat)])) { $errores[] = $nombre_tipo . ': la categoría «' . $cat . '» está repetida.'; }
        $nombres[mb_strtolower($cat)] = true;
        if ($i < $n - 1 && ($desde <= 0 || $desde > 100)) { $errores[] = $nombre_tipo . ' · ' . $cat . ': el % debe estar entre 0,01 y 100.'; }
        elseif ($previo !== null && $desde >= $previo) { $errores[] = $nombre_tipo . ' · ' . $cat . ': debe empezar en un % menor que la categoría de arriba.'; }
        $previo = $desde;
        $meses = $f['meses_proxima']; $accion = $f['accion'];
        if ($tipo === 'SUPERVISION') {
            $mt = $txt('meses', (string)$f['meses_proxima']);
            $meses = ctype_digit($mt) ? (int)$mt : 0;
            if ($meses < 1 || $meses > 24) { $errores[] = 'Supervisión · ' . $cat . ': los meses hasta la próxima supervisión van de 1 a 24.'; }
            $accion = mb_substr($txt('accion', (string)$f['accion']), 0, 1000);
        }
        $nuevo = ['categoria' => $cat, 'desde' => $desde, 'meses' => $meses, 'accion' => $accion];
        if ($cat !== $f['categoria'] || abs($desde - (float)$f['desde']) > 0.001 || (string)$meses !== (string)$f['meses_proxima'] || (string)$accion !== (string)$f['accion']) { $cambios[$id] = $nuevo; }
    }
}
if ($errores) { $ir('error', 'No se guardó: revise lo siguiente.', $pagina, array_values(array_unique($errores))); }
if (!$cambios) { $ir('info', 'No hubo cambios.', $pagina); }

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    mysqli_begin_transaction($link);
    $st = mysqli_prepare($link, 'UPDATE escala_calificacion SET categoria = ?, desde = ?, meses_proxima = ?, accion = ?, idusuario_modifica = ?, fecha_modificacion = NOW() WHERE idescala_calificacion = ?');
    foreach ($cambios as $id => $c) {
        $meses = $c['meses'] === null ? null : (int)$c['meses'];
        $accion = $c['accion'] === null || $c['accion'] === '' ? null : $c['accion'];
        mysqli_stmt_bind_param($st, 'sdisii', $c['categoria'], $c['desde'], $meses, $accion, $idusuario_ss, $id);
        mysqli_stmt_execute($st);
    }
    mysqli_commit($link);
} catch (Throwable $e) {
    mysqli_rollback($link);
    $ir('error', 'No se pudo guardar. Vuelva a intentarlo.', $pagina);
}
$ir('ok', 'Escalas guardadas (' . count($cambios) . ' categoría' . (count($cambios) > 1 ? 's' : '') . ' modificada' . (count($cambios) > 1 ? 's' : '') . '). Se aplican desde ahora.', $pagina);
