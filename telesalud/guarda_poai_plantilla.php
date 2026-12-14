<?php
// =========================================================================
// TELEGERENCIA · guardado de plantillas del POAI (solo ADMINISTRADOR)
//   guardar -> datos, componentes, actividades y textos de una plantilla
//   copiar  -> copia las plantillas de una gestión a otra (fechas corridas por los años de diferencia)
// =========================================================================
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");

$volver = 'telegerencia.php?tab=plantillas';
$ir = function ($url, $tipo, $texto, $lista = []) { poai_aviso($tipo, $texto, $lista); header('Location: ' . $url); exit; };
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !poai_es_admin() || !poai_disponible($link)) { header('Location: telegerencia.php'); exit; }
if (!poai_csrf_ok(isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $ir($volver, 'error', 'La página estuvo abierta mucho tiempo. Vuelva a intentarlo.'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$post = function ($k, $max = 0) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? trim(str_replace("\r", '', $_POST[$k])) : ''; return $max ? mb_substr($v, 0, $max) : $v; };
$es_fecha = function ($f) { return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); };
// Las fechas se escriben DD-MM-AAAA (también se acepta DD/MM/AAAA); se guardan AAAA-MM-DD
$a_iso = function ($f) { $f = trim((string)$f); return preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $f, $m) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : $f; };
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$accion = $post('accion');

// =========================================================================
// COPIAR A OTRA GESTIÓN
// =========================================================================
if ($accion === 'copiar') {
    $go = (int)$post('gestion_origen'); $gd = (int)$post('gestion_destino');
    if ($gd < 2020 || $gd > 2100 || $gd === $go) { $ir($volver, 'error', 'Elija una gestión de destino válida y distinta de la de origen.'); }
    $anios = $gd - $go;
    $mover = function ($f) use ($anios) { return date('Y-m-d', strtotime($f . ' ' . ($anios >= 0 ? '+' : '') . $anios . ' years')); };
    $copiadas = 0; $omitidas = [];
    try {
        mysqli_begin_transaction($link);
        $res = mysqli_query($link, "SELECT idpoai_plantilla FROM poai_plantilla WHERE gestion = '$go'");
        $ids = []; while ($r = mysqli_fetch_row($res)) { $ids[] = (int)$r[0]; }
        foreach ($ids as $id) {
            $pl = poai_plantilla_leer($link, $id);
            if (poai_fila($link, "SELECT 1 AS x FROM poai_plantilla WHERE gestion = '$gd' AND idnivel_telesalud = '" . (int)$pl['idnivel_telesalud'] . "'")) { $omitidas[] = $pl['nombre']; continue; }
            $cols = ['gestion', 'idnivel_telesalud', 'nombre', 'categoria', 'nivel_atencion', 'elaboracion_desde', 'elaboracion_hasta', 'fecha_inicio_ejecucion', 'pesos', 'meta_reconsultas',
                'razon_ser', 'disposiciones', 'funciones_generales', 'funciones_especificas', 'prioritarios_nota', 'formacion', 'formacion_nota', 'experiencia', 'experiencia_nota', 'cualidades', 'otros_requisitos', 'activo'];
            $v = [];
            foreach ($cols as $c) { $v[] = $pl[$c]; }
            $v[0] = $gd; $v[5] = $mover($pl['elaboracion_desde']); $v[6] = $mover($pl['elaboracion_hasta']); $v[7] = $mover($pl['fecha_inicio_ejecucion']);
            $st = mysqli_prepare($link, 'INSERT INTO poai_plantilla (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')');
            mysqli_stmt_bind_param($st, str_repeat('s', count($v)), ...$v);
            mysqli_stmt_execute($st);
            $nuevo = (int)mysqli_insert_id($link);
            mysqli_query($link, "INSERT INTO poai_plantilla_actividad (idpoai_plantilla, bloque, componente, actividad, resultado, ponderacion, periodicidad, meta_texto, fuente, indicador, meta_anual, meta_periodo, orden)
                SELECT '$nuevo', bloque, componente, actividad, resultado, ponderacion, periodicidad, meta_texto, fuente, indicador, meta_anual, meta_periodo, orden FROM poai_plantilla_actividad WHERE idpoai_plantilla = '$id'");
            $copiadas++;
        }
        mysqli_commit($link);
    } catch (Throwable $e) {
        mysqli_rollback($link);
        $ir($volver, 'error', 'No se pudo copiar: ' . $e->getMessage());
    }
    $ir($volver, $copiadas ? 'ok' : 'info', $copiadas . ' plantilla(s) copiada(s) a la gestión ' . $gd . '. Revise sus fechas y contenidos.',
        $omitidas ? ['Ya existían en ' . $gd . ' (no se tocaron): ' . implode(', ', $omitidas)] : []);
}

// =========================================================================
// GUARDAR UNA PLANTILLA
// =========================================================================
if ($accion !== 'guardar') { header('Location: ' . $volver); exit; }
$id = (int)$post('idpoai_plantilla');
$pl = poai_plantilla_leer($link, $id);
if (!$pl) { $ir($volver, 'error', 'La plantilla no existe.'); }
$volver_form = 'poai_plantilla.php?id=' . $id;

$errores = [];
$d = ['nombre' => $post('nombre', 100), 'categoria' => $post('categoria', 60), 'nivel_atencion' => $post('nivel_atencion', 60),
    'elaboracion_desde' => $a_iso($post('elaboracion_desde')), 'elaboracion_hasta' => $a_iso($post('elaboracion_hasta')), 'fecha_inicio_ejecucion' => $a_iso($post('fecha_inicio_ejecucion')),
    'meta_reconsultas' => $post('meta_reconsultas') === '' ? null : max(0, min(100, (int)$post('meta_reconsultas'))), 'activo' => $post('activo') === 'NO' ? 'NO' : 'SI'];
foreach (['razon_ser', 'disposiciones', 'funciones_generales', 'funciones_especificas', 'prioritarios_nota', 'formacion', 'formacion_nota', 'experiencia', 'experiencia_nota', 'cualidades', 'otros_requisitos'] as $k) {
    $d[$k] = $post($k, 10000);
}
if ($d['nombre'] === '') { $errores[] = 'Falta el nombre.'; }
foreach (['elaboracion_desde' => 'Elaboración desde', 'elaboracion_hasta' => 'Elaboración hasta', 'fecha_inicio_ejecucion' => 'Inicio de ejecución'] as $k => $t) { if (!$es_fecha($d[$k])) { $errores[] = 'Fecha no válida en «' . $t . '»: escríbala DD-MM-AAAA (por ejemplo 04-01-2027).'; } }
if (!$errores && $d['elaboracion_hasta'] < $d['elaboracion_desde']) { $errores[] = 'La elaboración termina antes de empezar.'; }
// Componentes
$pesos = [];
$pc = isset($_POST['peso_c']) && is_array($_POST['peso_c']) ? $_POST['peso_c'] : [];
foreach ($pc as $i => $c) {
    $c = mb_strtoupper(mb_substr(trim((string)$c), 0, 60));
    if ($c === '') { continue; }
    $pesos[] = ['c' => $c, 'p' => isset($_POST['peso_p'][$i]) ? max(0, min(100, (int)$_POST['peso_p'][$i])) : 0, 't' => isset($_POST['peso_t'][$i]) && $_POST['peso_t'][$i] === 'C' ? 'C' : 'E'];
}
if (!$pesos) { $errores[] = 'Debe haber al menos un componente.'; }
$d['pesos'] = json_encode($pesos, JSON_UNESCAPED_UNICODE);
// Actividades
$acts = []; $orden = 0;
if (isset($_POST['act']) && is_array($_POST['act'])) {
    foreach ($_POST['act'] as $x) {
        if (!is_array($x)) { continue; }
        $s = function ($k, $max) use ($x) { return isset($x[$k]) && is_string($x[$k]) ? mb_substr(trim(str_replace("\r", '', $x[$k])), 0, $max) : ''; };
        if ($s('actividad', 255) === '') { continue; }
        $bloque = in_array($s('bloque', 12), ['PRIORITARIO', 'FUNCION'], true) ? $s('bloque', 12) : 'ACTIVIDAD';
        $per = $s('periodicidad', 12);
        $ind = $s('indicador', 40);
        $acts[] = [$bloque, $bloque === 'FUNCION' ? 'FUNCIONES' : $s('componente', 60), $s('actividad', 255), $s('ponderacion', 5) === '' ? null : max(0, min(100, (int)$s('ponderacion', 5))),
            isset($POAI_PERIODOS[$per]) ? $per : 'MENSUAL', $s('meta_texto', 150), $s('fuente', 255), isset($POAI_INDICADORES[$ind]) ? $ind : '', 0, max(0, (int)$s('meta_periodo', 10)), ++$orden];
        // Meta anual de referencia (sin vacaciones): meta del periodo x cantidad de periodos; prioritarios y ANUAL: la meta es el total
        $n_per = ['MENSUAL' => 12, 'BIMENSUAL' => 6, 'TRIMESTRAL' => 4, 'SEMESTRAL' => 2];
        $ult = count($acts) - 1;
        $acts[$ult][8] = $bloque === 'ACTIVIDAD' && isset($n_per[$acts[$ult][4]]) ? $acts[$ult][9] * $n_per[$acts[$ult][4]] : $acts[$ult][9];
        if ($bloque === 'FUNCION') { $acts[$ult][8] = 0; $acts[$ult][9] = 0; }
        $acts[$ult][] = $s('resultado', 500) !== '' ? $s('resultado', 500) : null;   // [11] resultado
    }
}
if ($errores) { $ir($volver_form, 'error', 'No se guardó la plantilla:', $errores); }

try {
    mysqli_begin_transaction($link);
    $d['fecha_modificacion'] = date('Y-m-d H:i:s');
    $cols = []; $v = [];
    foreach ($d as $k => $x) { $cols[] = "$k = ?"; $v[] = $x; }
    $v[] = $id;
    $st = mysqli_prepare($link, 'UPDATE poai_plantilla SET ' . implode(', ', $cols) . ' WHERE idpoai_plantilla = ?');
    mysqli_stmt_bind_param($st, str_repeat('s', count($v) - 1) . 'i', ...$v);
    mysqli_stmt_execute($st);
    // Las actividades de la plantilla no tienen avances: se reemplazan completas
    mysqli_query($link, "DELETE FROM poai_plantilla_actividad WHERE idpoai_plantilla = '$id'");
    $st = mysqli_prepare($link, 'INSERT INTO poai_plantilla_actividad (idpoai_plantilla, bloque, componente, actividad, ponderacion, periodicidad, meta_texto, fuente, indicador, meta_anual, meta_periodo, orden, resultado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($acts as $a) {
        $v = array_merge([$id], $a);
        mysqli_stmt_bind_param($st, 'isssissssiiis', ...$v);
        mysqli_stmt_execute($st);
    }
    bitacora_registrar($link, 'POAI', 'poai_plantilla', $id, ['plantilla' => ['', 'Plantilla modificada (' . count($acts) . ' filas)']], 'Edición de plantilla', $idusuario_ss);
    mysqli_commit($link);
} catch (Throwable $e) {
    mysqli_rollback($link);
    $ir($volver_form, 'error', 'No se pudo guardar: ' . $e->getMessage());
}
$ir($volver_form, 'ok', 'Plantilla guardada. Se aplicará a los POAI que se creen desde ahora.');
