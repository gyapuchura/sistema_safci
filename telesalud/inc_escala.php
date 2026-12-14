<?php
// =========================================================================
// ESCALAS DE CALIFICACIÓN parametrizadas (tabla escala_calificacion, base_datos/escala_calificacion.sql)
//   Reemplaza en memoria las escalas que traen escritas inc_poai.php, inc_poai_avance.php e inc_supervision.php
//   ($POAI_ESCALA, $POAI_ESCALA_TEC, $POAI_ESCALA_TECNICO, $POAI_RITMO, $SUP_ESCALA, $SUP_ESCALA_TEXTO).
//   Si la tabla aún no existe, quedan los valores del código (mismo contenido que el script).
//   Cada archivo llama a escala_aplicar() al final, para que la tabla gane sobre lo escrito en él.
// =========================================================================
if (!function_exists('escala_filas')) {

$ESCALA_TIPOS = [
    'POAI'         => 'Nota del POAI (Tele 1, 2, 3 y Coordinación)',
    'POAI_TECNICO' => 'Nota del POAI del Técnico Coordinación Nacional',
    'RITMO'        => 'Indicadores complementarios (grupos prioritarios y reconsultas)',
    'SUPERVISION'  => 'Supervisión',
];

// Filas de la tabla por tipo, ordenadas de la categoría más alta a la más baja ([] si no hay tabla)
function escala_filas($link, $recargar = false) {
    static $cache = null;
    if ($cache !== null && !$recargar) { return $cache; }
    $cache = [];
    if (!$link) { return $cache; }
    $t = @mysqli_query($link, "SHOW TABLES LIKE 'escala_calificacion'");
    if (!$t || !mysqli_num_rows($t)) { return $cache; }
    $res = @mysqli_query($link, "SELECT * FROM escala_calificacion ORDER BY tipo_escala, desde DESC, orden");
    while ($res && $r = mysqli_fetch_assoc($res)) { $cache[$r['tipo_escala']][] = $r; }
    return $cache;
}

// Número sin decimales innecesarios: 95.00 -> "95", 72.50 -> "72,5"
function escala_num($n) {
    $n = round((float)$n, 2);
    return str_replace('.', ',', (string)($n == (int)$n ? (int)$n : $n));
}

// Texto de la escala del técnico, como en el modelo POAI NACIONAL
function escala_texto_tecnico($filas) {
    $partes = [];
    foreach ($filas as $i => $f) {
        $sig = $i > 0 ? (float)$filas[$i - 1]['desde'] : null;
        $hasta = $sig !== null ? escala_num($sig == (int)$sig ? $sig - 1 : $sig) : null;
        if ($i === 0) { $partes[] = $f['categoria'] . ' cuando cumple ' . escala_num($f['desde']) . '% o más'; }
        elseif ((float)$f['desde'] <= 0) { $partes[] = $f['categoria'] . ' menor al ' . escala_num($sig) . '%'; }
        else { $partes[] = $f['categoria'] . ' de ' . escala_num($f['desde']) . '% a ' . $hasta . '%'; }
    }
    $u = array_pop($partes);
    return 'En ejecución de cumplimiento se considera ' . ($partes ? implode(', ', $partes) . ' y ' : '') . $u . '.';
}

// Texto de la escala de supervisión (mismo formato que tenía el código)
function escala_texto_supervision($filas) {
    $partes = [];
    foreach ($filas as $i => $f) {
        $nom = mb_strtoupper(mb_substr(mb_strtolower($f['categoria']), 0, 1)) . mb_substr(mb_strtolower($f['categoria']), 1);
        $sig = $i > 0 ? escala_num($filas[$i - 1]['desde']) : null;
        $partes[] = $nom . ((float)$f['desde'] <= 0 ? ' (< ' . $sig . ' puntos)' : ' (≥ ' . escala_num($f['desde']) . ($sig !== null ? ' y < ' . $sig : '') . ' puntos)');
    }
    return 'La escala de cumplimiento se clasifica de la siguiente manera (puntaje sobre 100; el límite inferior de cada rango está incluido): ' . implode('; ', $partes) . '.';
}

// Pasa la tabla a las variables que usan los módulos
function escala_aplicar($link) {
    $e = escala_filas($link);
    if (!$e) { return; }
    $num = function ($v) { $v = (float)$v; return $v == (int)$v ? (int)$v : $v; };
    if (!empty($e['POAI'])) {
        $GLOBALS['POAI_ESCALA'] = array_map(function ($f) use ($num) { return [$num($f['desde']), $f['categoria'], $f['clase']]; }, $e['POAI']);
    }
    if (!empty($e['POAI_TECNICO'])) {
        $GLOBALS['POAI_ESCALA_TEC'] = array_map(function ($f) use ($num) { return [$num($f['desde']), $f['categoria'], $f['clase']]; }, $e['POAI_TECNICO']);
        $GLOBALS['POAI_ESCALA_TECNICO'] = escala_texto_tecnico($e['POAI_TECNICO']);
    }
    if (!empty($e['RITMO'])) {
        $GLOBALS['POAI_RITMO'] = array_map(function ($f) use ($num) { return [$num($f['desde']), $f['categoria'], $f['clase']]; }, $e['RITMO']);
    }
    if (!empty($e['SUPERVISION'])) {
        $GLOBALS['SUP_ESCALA'] = array_map(function ($f) use ($num) {
            return [$f['categoria'], $num($f['desde']), (int)$f['meses_proxima'], (string)$f['accion'], $f['color'], $f['clase']];
        }, $e['SUPERVISION']);
        $GLOBALS['SUP_ESCALA_TEXTO'] = escala_texto_supervision($e['SUPERVISION']);
    }
}

} // function_exists
