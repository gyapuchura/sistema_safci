<?php
// =========================================================================
// TELEGERENCIA · INSTRUMENTOS DE SUPERVISIÓN: bloque compartido
//   Tablas: base_datos/supervision.sql (sup_instrumento, sup_variable, sup_supervision, sup_respuesta, sup_supervisor)
//   Historial: bitacora_edicion con modulo = 'SUPERVISION'
//
//   Estados: BORRADOR (se edita; se puede eliminar) -> CERRADA (código MSYD/SUP-n/año, QR válido) -> ANULADA (solo ADMINISTRADOR)
//   Quién supervisa (mismo alcance de la Central de Telesalud):
//     Tele 1/2/3 y Coordinación Operativa -> Coordinación Departamental de su departamento o Coordinación Nacional
//     Coordinación Departamental            -> Coordinación Nacional / ADMINISTRADOR
//     Técnico Coordinación Nacional         -> Coordinación Nacional / ADMINISTRADOR
//   Instrumento tipo 'POAI' (técnico nacional): sus filas son las actividades del POAI aprobado de la persona;
//     se evalúa un periodo (mes, trimestre, año o rango de meses): meta y ejecución del periodo y el estado de cada actividad.
//     Nadie se supervisa a sí mismo. ADM-MUNICIPAL solo ve las supervisiones cerradas de su municipio.
// =========================================================================
require_once __DIR__ . '/inc_poai.php';
require_once __DIR__ . '/inc_poai_avance.php';

if (!function_exists('sup_h')) {

define('SUP_URL_VERIFICA', 'https://virtual-safci.minsalud.gob.bo/medi-safci/telesalud/verifica_supervision.php?t=');

$SUP_ESTADOS = [
    'BORRADOR' => ['Borrador', '#858796', 'fa-pen'],
    'CERRADA'  => ['Cerrada', '#1cc88a', 'fa-check-circle'],
    'ANULADA'  => ['Anulada', '#e74a3b', 'fa-ban'],
];

// Escala de cumplimiento (puntaje sobre 100; el límite inferior de cada rango está incluido)
//   [categoría, desde %, meses hasta la próxima supervisión, acción recomendada, color, clase]
$SUP_ESCALA = [
    ['EXCELENTE',    95, 12, 'Felicitación escrita registrada en el file personal y prioridad en incentivos como posgrados.', '#1cc88a', 'exc'],
    ['MUY BUENO',    80, 12, 'Incentivo como posgrados.', '#36b9cc', 'mb'],
    ['BUENO',        71, 6,  'Compromisos de mejora en acta, verificados en la próxima supervisión.', '#4e73df', 'bue'],
    ['REGULAR',      60, 6,  'Plan de mejora con seguimiento del inmediato superior. En caso de reincidencia, se aplican las acciones de la categoría Insuficiente.', '#f6c23e', 'reg'],
    ['INSUFICIENTE', 0,  3,  '1.ª vez: llamada de atención verbal. 2.ª vez consecutiva: llamada de atención escrita. 3.ª vez consecutiva: análisis para posible desvinculación.', '#e74a3b', 'ins'],
];
$SUP_ESCALA_TEXTO = 'La escala de cumplimiento se clasifica de la siguiente manera (puntaje sobre 100; el límite inferior de cada rango está incluido): '
    . 'Excelente (≥ 95 puntos); Muy bueno (≥ 80 y < 95 puntos); Bueno (≥ 71 y < 80 puntos); Regular (≥ 60 y < 71 puntos); Insuficiente (< 60 puntos).';

// Datos del sistema que se muestran como ayuda en una variable (el supervisor decide el puntaje)
$SUP_SUGERENCIAS = [
    ''                        => 'Ninguno',
    'poai_aprobado'           => 'POAI de la gestión aprobado',
    'tic_generadas'           => 'POAI: teleinterconsultas generadas',
    'tic_respuestas'          => 'POAI: teleinterconsultas efectivizadas',
    'telediscusion_generadas' => 'POAI: telediscusiones y/o teleinterconsultas generadas',
    'teleconsultas'           => 'POAI: teleconsultas',
    'telemetrias'             => 'POAI: telemetrías',
    'prioritarios'            => 'POAI: grupos prioritarios',
    'campanas'                => 'POAI: campañas de salud',
    'ferias'                  => 'POAI: ferias de salud',
    'telecapacitacion'        => 'POAI: telecapacitación',
    'telepromocion'           => 'POAI: telepromoción',
    'poai_equipo'             => 'POAI del personal del departamento',
    'telecap_depto'           => 'Telecapacitaciones registradas en el departamento',
    'telepromo_depto'         => 'Telepromociones registradas en el departamento',
    'sup_cobertura'           => 'Personal del departamento ya supervisado en el año',
];

// Estados de una actividad del POAI en la supervisión del técnico nacional:
//   [etiqueta, factor del puntaje (null = no se califica: no entra en el total), clase de color]
$SUP_ESTADOS_POAI = [
    'CUMPLIDO'                  => ['Cumplido', 1, 'exc'],
    'REPROGRAMADO Y CUMPLIDO'   => ['Reprogramado y cumplido', 1, 'mb'],
    'CUMPLIDO PARCIALMENTE'     => ['Cumplido parcialmente', 'parcial', 'reg'],
    'NO CUMPLIDO'               => ['No cumplido', 0, 'ins'],
    'NO APLICA AL PERIODO'      => ['No aplica al periodo', null, 'na'],
    'NO APLICA PERO SE CUMPLIO' => ['No aplica, pero se cumplió', null, 'na-ok'],
];

$SUP_MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function sup_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Texto en una sola línea, sin tabulaciones ni espacios repetidos (algunos nombres se registraron así)
function sup_limpio($t) { return trim(preg_replace('/\s+/u', ' ', (string)$t)); }

// "MUY BUENO" -> "Muy bueno"
function sup_cat_nombre($c) {
    $c = mb_strtolower(trim((string)$c));
    return $c === '' ? '' : mb_strtoupper(mb_substr($c, 0, 1)) . mb_substr($c, 1);
}

// ¿Están instaladas las tablas?
function sup_disponible($link) {
    static $ok = null;
    if ($ok === null) {
        $r = poai_q($link, "SHOW TABLES LIKE 'sup_supervisor'");
        $ok = $r && mysqli_num_rows($r) > 0 && poai_disponible($link);
    }
    return $ok;
}

// Número con coma decimal y sin ceros sobrantes: 2 -> "2"; 1.5 -> "1,5"; 92.25 -> "92,25"
function sup_num($n) {
    if ($n === null || $n === '') { return ''; }
    $t = rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
    return str_replace('.', ',', $t);
}

function sup_fecha($f) { return $f ? date('d/m/Y', strtotime($f)) : ''; }
function sup_fecha_larga($f) {
    global $SUP_MESES;
    $x = strtotime((string)$f);
    return $x ? (int)date('j', $x) . ' de ' . $SUP_MESES[(int)date('n', $x)] . ' de ' . date('Y', $x) : '';
}

// Opciones de puntaje de una variable: [['p' => 16.0, 't' => 'Cumple al 100%', 'm' => 100|null], ...] (de mayor a menor)
function sup_opciones($json) {
    $d = json_decode((string)$json, true);
    $out = [];
    if (is_array($d)) {
        foreach ($d as $o) {
            if (!is_array($o) || !isset($o['p']) || !is_numeric($o['p'])) { continue; }
            $out[] = ['p' => round((float)$o['p'], 2), 't' => isset($o['t']) ? trim((string)$o['t']) : '',
                'm' => isset($o['m']) && $o['m'] !== null && $o['m'] !== '' && is_numeric($o['m']) ? (float)$o['m'] : null];
        }
    }
    usort($out, function ($a, $b) { return $b['p'] <=> $a['p']; });
    return $out;
}

// ¿El puntaje es una de las opciones de la variable?
function sup_puntaje_valido($opciones, $p) {
    foreach ($opciones as $o) { if (abs($o['p'] - (float)$p) < 0.001) { return true; } }
    return false;
}

// Categoría de un porcentaje (fila de $SUP_ESCALA) o null
function sup_categoria($pct) {
    global $SUP_ESCALA;
    if ($pct === null || $pct === '') { return null; }
    foreach ($SUP_ESCALA as $e) { if ((float)$pct >= $e[1] - 0.0001) { return $e; } }
    return end($SUP_ESCALA);
}
function sup_categoria_fila($nombre) {
    global $SUP_ESCALA;
    foreach ($SUP_ESCALA as $e) { if ($e[0] === $nombre) { return $e; } }
    return null;
}
function sup_categoria_tag($nombre, $pct = null) {
    $e = sup_categoria_fila((string)$nombre);
    if (!$e) { return '<span class="sub-celda">—</span>'; }
    return '<span class="cat-tag ' . $e[5] . '">' . ($pct !== null && $pct !== '' ? sup_num($pct) . ' · ' : '') . sup_h(sup_cat_nombre($e[0])) . '</span>';
}

// Acción recomendada según la categoría y cuántas veces seguidas salió (incluida esta)
function sup_accion($categoria, $vez) {
    $e = sup_categoria_fila($categoria);
    if (!$e) { return ''; }
    $vez = max(1, (int)$vez);
    $insuf = function ($v) {
        if ($v <= 1) { return 'Llamada de atención verbal (1.ª vez).'; }
        if ($v === 2) { return 'Llamada de atención escrita (2.ª vez consecutiva).'; }
        return 'Análisis para posible desvinculación (' . $v . '.ª vez consecutiva).';
    };
    if ($categoria === 'INSUFICIENTE') { return $insuf($vez); }
    if ($categoria === 'REGULAR') {
        return $vez <= 1 ? 'Plan de mejora con seguimiento del inmediato superior.'
            : 'Reincidencia en Regular (' . $vez . '.ª vez consecutiva): se aplican las acciones de Insuficiente. ' . $insuf($vez - 1);
    }
    return $e[3];
}

function sup_estado_tag($estado) {
    global $SUP_ESTADOS;
    $e = isset($SUP_ESTADOS[$estado]) ? $SUP_ESTADOS[$estado] : [$estado, '#858796', 'fa-circle'];
    return '<span class="estado-tag" style="--ec: ' . $e[1] . ';"><i class="fas ' . $e[2] . '"></i>' . sup_h($e[0]) . '</span>';
}

// ---------------------------------------------------------------------
// INSTRUMENTOS
// ---------------------------------------------------------------------
function sup_instrumento_leer($link, $id) {
    $id = (int)$id;
    $i = poai_fila($link, "SELECT i.*, n.sigla FROM sup_instrumento i LEFT JOIN nivel_telesalud n ON n.idnivel_telesalud = i.idnivel_telesalud WHERE i.idsup_instrumento = '$id'");
    if (!$i) { return null; }
    $i['variables'] = [];
    $res = poai_q($link, "SELECT * FROM sup_variable WHERE idsup_instrumento = '$id' ORDER BY orden, numero, idsup_variable");
    while ($res && $v = mysqli_fetch_assoc($res)) { $v['ops'] = sup_opciones($v['opciones']); $i['variables'][] = $v; }
    return $i;
}

// Instrumento activo de cada nivel: [idnivel => fila]
function sup_instrumentos_activos($link) {
    $out = [];
    $res = poai_q($link, "SELECT * FROM sup_instrumento WHERE activo = 'SI' ORDER BY idnivel_telesalud, idsup_instrumento DESC");
    while ($res && $r = mysqli_fetch_assoc($res)) { if (!isset($out[(int)$r['idnivel_telesalud']])) { $out[(int)$r['idnivel_telesalud']] = $r; } }
    return $out;
}

// ---------------------------------------------------------------------
// PERSONAS
// ---------------------------------------------------------------------
// Datos de la persona para la cabecera: los del POAI (poai_persona) + teléfono, correo y código SNIS
function sup_persona($link, $idusuario) {
    $p = poai_persona($link, $idusuario);
    if (!$p) { return null; }
    $idu = (int)$idusuario;
    $c = poai_fila($link, "SELECT nd.celular, nd.correo FROM nombre_datos nd WHERE nd.idusuario = '$idu' AND (IFNULL(nd.celular, '') <> '' OR IFNULL(nd.correo, '') <> '') ORDER BY nd.idnombre_datos DESC LIMIT 1");
    if (!$c) {
        $c = poai_fila($link, "SELECT nd.celular, nd.correo FROM personal p INNER JOIN nombre_datos nd ON nd.idnombre_datos = p.idnombre_datos WHERE p.idusuario = '$idu' ORDER BY p.idpersonal DESC LIMIT 1");
    }
    $p['telefono'] = $c ? trim((string)$c['celular']) : '';
    $p['correo'] = $c ? trim((string)$c['correo']) : '';
    $e = $p['idestablecimiento_salud'] ? poai_fila($link, "SELECT codigo_establecimiento FROM establecimiento_salud WHERE idestablecimiento_salud = '" . (int)$p['idestablecimiento_salud'] . "'") : null;
    $p['codigo_snis'] = $e ? trim((string)$e['codigo_establecimiento']) : '';
    return $p;
}

// Tipo de coordinación de una persona de nivel coordinación: el de su POAI más reciente (o null si no se sabe)
function sup_tipo_coordinacion($link, $idusuario) {
    $r = poai_fila($link, "SELECT tipo_coordinacion FROM poai WHERE idusuario = '" . (int)$idusuario . "' AND tipo_coordinacion IS NOT NULL ORDER BY vigente DESC, gestion DESC, idpoai DESC LIMIT 1");
    return $r ? $r['tipo_coordinacion'] : null;
}

// Nombre completo de un usuario
function sup_nombre_usuario($link, $idusuario) {
    $r = poai_fila($link, "SELECT TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS x FROM usuarios u INNER JOIN nombre n ON n.idnombre = u.idnombre WHERE u.idusuario = '" . (int)$idusuario . "'");
    return $r ? mb_strtoupper(sup_limpio($r['x'])) : '';
}

// ---------------------------------------------------------------------
// PERMISOS
// ---------------------------------------------------------------------
function sup_es_admin() { return poai_es_admin(); }

// ¿El usuario de la sesión puede supervisar a esta persona? $obj: idusuario, idnivel_telesalud, tipo_coordinacion, iddepartamento
function sup_puede_supervisar($link, $obj) {
    $idu = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
    if (!$idu || (int)$obj['idusuario'] === $idu) { return false; }
    $a = tm_alcance($link);
    if ($a['nivel'] === 'nacional') { return true; }
    if ($a['nivel'] !== 'departamental' || !$a['lugar'] || (string)$a['lugar']['dep'] !== (string)$obj['iddepartamento']) { return false; }
    // A la Coordinación Departamental la supervisa la Coordinación Nacional; la Coordinación Departamental supervisa a la Operativa
    if (poai_es_coordinacion($link, $obj['idnivel_telesalud'])) { return isset($obj['tipo_coordinacion']) && $obj['tipo_coordinacion'] === 'OPERATIVA'; }
    // Al Técnico Coordinación Nacional lo supervisa solo la Coordinación Nacional
    if (poai_es_tecnico($link, $obj['idnivel_telesalud'])) { return false; }
    return true;
}

// ¿Puede supervisar a alguien? (para mostrar la lista del personal)
function sup_es_supervisor($link) {
    $a = tm_alcance($link);
    return in_array($a['nivel'], ['nacional', 'departamental'], true);
}

// ¿El lugar está dentro del alcance de lectura del usuario?
function sup_en_alcance($link, $iddepartamento, $idmunicipio) {
    $a = tm_alcance($link);
    if ($a['nivel'] === 'nacional') { return true; }
    if ($a['nivel'] === 'departamental') { return $a['lugar'] && (string)$a['lugar']['dep'] === (string)$iddepartamento; }
    if ($a['nivel'] === 'municipal' && isset($_SESSION['perfil_ss']) && $_SESSION['perfil_ss'] === 'ADM-MUNICIPAL') {
        return (string)$a['fijos']['idmunicipio'] === (string)$idmunicipio;
    }
    return false;
}

function sup_permisos($link, $s, $idusuario) {
    $idusuario = (int)$idusuario;
    $propio = (int)$s['idusuario'] === $idusuario;
    $e = $s['estado'];
    $supervisa = !$propio && sup_puede_supervisar($link, $s);
    $registro = (int)$s['idusuario_registra'] === $idusuario;
    if ($propio) { $ver = $e !== 'BORRADOR'; }
    else { $ver = sup_en_alcance($link, $s['iddepartamento'], $s['idmunicipio']) && ($e !== 'BORRADOR' || $supervisa || $registro || sup_es_admin()); }
    return [
        'ver'         => $ver,
        'propio'      => $propio,
        'editar'      => $e === 'BORRADOR' && !$propio && ($supervisa || $registro),
        'eliminar'    => $e === 'BORRADOR' && !$propio && ($registro || sup_es_admin()),
        'anular'      => $e === 'CERRADA' && sup_es_admin(),
        'conformidad' => $e === 'CERRADA' && $propio && empty($s['conformidad_fecha']),
    ];
}

// ---------------------------------------------------------------------
// LECTURA
// ---------------------------------------------------------------------
function sup_leer($link, $id) {
    $id = (int)$id;
    $s = poai_fila($link, "SELECT s.*, TRIM(CONCAT_WS(' ', nr.nombre, nr.paterno, nr.materno)) AS registrador, TRIM(CONCAT_WS(' ', na.nombre, na.paterno, na.materno)) AS anulador
        FROM sup_supervision s
        LEFT JOIN usuarios ur ON ur.idusuario = s.idusuario_registra LEFT JOIN nombre nr ON nr.idnombre = ur.idnombre
        LEFT JOIN usuarios ua ON ua.idusuario = s.idusuario_anula LEFT JOIN nombre na ON na.idnombre = ua.idnombre
        WHERE s.idsup_supervision = '$id'");
    if (!$s) { return null; }
    $s['respuestas'] = []; $s['supervisores'] = [];
    $res = poai_q($link, "SELECT * FROM sup_respuesta WHERE idsup_supervision = '$id' ORDER BY orden, numero, idsup_respuesta");
    while ($res && $r = mysqli_fetch_assoc($res)) { $r['ops'] = sup_opciones($r['opciones']); $s['respuestas'][] = $r; }
    $res = poai_q($link, "SELECT * FROM sup_supervisor WHERE idsup_supervision = '$id' ORDER BY orden, idsup_supervisor");
    while ($res && $r = mysqli_fetch_assoc($res)) { $s['supervisores'][] = $r; }
    return $s;
}

// Última supervisión CERRADA de la persona antes de una fecha (sin contar la supervisión $excluir)
function sup_ultima($link, $idusuario, $fecha = null, $excluir = 0) {
    $w = $fecha ? " AND fecha_supervision <= '" . date('Y-m-d', strtotime($fecha)) . "'" : '';
    return poai_fila($link, "SELECT * FROM sup_supervision WHERE idusuario = '" . (int)$idusuario . "' AND estado = 'CERRADA'
        AND idsup_supervision <> '" . (int)$excluir . "'$w ORDER BY fecha_supervision DESC, idsup_supervision DESC LIMIT 1");
}

// Borrador abierto de la persona (uno a la vez)
function sup_borrador_de($link, $idusuario) {
    $r = poai_fila($link, "SELECT idsup_supervision FROM sup_supervision WHERE idusuario = '" . (int)$idusuario . "' AND estado = 'BORRADOR' ORDER BY idsup_supervision DESC LIMIT 1");
    return $r ? (int)$r['idsup_supervision'] : 0;
}

// ---------------------------------------------------------------------
// RESULTADO
// ---------------------------------------------------------------------
// Total, % y faltantes de un conjunto de respuestas (puntaje NULL = sin calificar)
function sup_totales($respuestas) {
    $max = 0; $pts = 0; $faltan = [];
    foreach ($respuestas as $r) {
        if (sup_poai_excluida($r)) { continue; }   // POAI: actividad que no aplica al periodo, no entra en el total
        $max += (float)$r['puntaje_max'];
        if ($r['puntaje'] === null || $r['puntaje'] === '') { $faltan[] = (int)$r['numero']; } else { $pts += (float)$r['puntaje']; }
    }
    $pct = $max > 0 ? round(100 * $pts / $max, 2) : null;
    return ['max' => round($max, 2), 'puntaje' => round($pts, 2), 'pct' => $pct, 'faltan' => $faltan];
}

// Cuántas supervisiones CERRADAS seguidas (las más recientes antes de esta) tienen la misma categoría + 1 (esta)
function sup_vez($link, $idusuario, $categoria, $fecha, $excluir) {
    if (!in_array($categoria, ['REGULAR', 'INSUFICIENTE'], true)) { return 1; }
    $res = poai_q($link, "SELECT categoria FROM sup_supervision WHERE idusuario = '" . (int)$idusuario . "' AND estado = 'CERRADA' AND idsup_supervision <> '" . (int)$excluir . "'
        AND fecha_supervision <= '" . date('Y-m-d', strtotime($fecha)) . "' ORDER BY fecha_supervision DESC, idsup_supervision DESC");
    $n = 1;
    while ($res && $r = mysqli_fetch_row($res)) { if ($r[0] !== $categoria) { break; } $n++; }
    return $n;
}

// Resultado completo para guardar al cerrar (o para mostrar en vivo)
function sup_resultado($link, $s) {
    $t = sup_totales($s['respuestas']);
    $cat = $t['faltan'] ? null : sup_categoria($t['pct']);
    $out = $t + ['categoria' => null, 'vez' => null, 'accion' => '', 'proxima' => null];
    if ($cat) {
        $out['categoria'] = $cat[0];
        $out['vez'] = sup_vez($link, $s['idusuario'], $cat[0], $s['fecha_supervision'], $s['idsup_supervision']);
        $out['accion'] = sup_accion($cat[0], $out['vez']);
        $out['proxima'] = date('Y-m-d', strtotime($s['fecha_supervision'] . ' +' . $cat[2] . ' months'));
    }
    return $out;
}

// Estado de la próxima supervisión: ['clase', 'texto']
function sup_estado_proxima($proxima) {
    if (!$proxima) { return ['nunca', 'Sin supervisión']; }
    $dias = (int)floor((strtotime($proxima) - strtotime(date('Y-m-d'))) / 86400);
    if ($dias < 0) { return ['vencida', 'Vencida hace ' . (-$dias) . ' día' . ($dias === -1 ? '' : 's')]; }
    if ($dias <= 30) { return ['por-vencer', $dias === 0 ? 'Vence hoy' : 'Vence en ' . $dias . ' día' . ($dias === 1 ? '' : 's')]; }
    return ['al-dia', 'Al día'];
}

// ---------------------------------------------------------------------
// AYUDA CON DATOS DEL SISTEMA (sugerencias)
//   Se usa el avance del POAI de la persona hasta el último mes cerrado antes de la fecha de supervisión
//   (si se supervisa en enero, el año anterior completo). Devuelve [clave => ['pct' => float|null, 'texto' => string]].
// ---------------------------------------------------------------------
function sup_periodo_evaluado($fecha) {
    $x = strtotime((string)$fecha) ?: time();
    $y = (int)date('Y', $x); $m = (int)date('n', $x) - 1;
    if ($m <= 0) { $y--; $m = 12; }
    $m = min($m, max(0, poai_meses_contables($y)));
    return [$y, $m];
}

function sup_sugerencias($link, $s) {
    global $SUP_MESES;
    $claves = [];
    foreach ($s['respuestas'] as $r) { if ($r['sugerencia'] !== '') { $claves[$r['sugerencia']] = true; } }
    if (!$claves) { return []; }
    $out = [];
    $fecha = $s['fecha_supervision'];
    $anio_sup = (int)date('Y', strtotime($fecha));
    list($ge, $hasta) = sup_periodo_evaluado($fecha);
    $periodo = $hasta > 0 ? 'enero a ' . $SUP_MESES[$hasta] . ' de ' . $ge : '';

    // POAI de la gestión evaluada (con el avance al día)
    $poai_eval = null;
    $idp = poai_id_vigente($link, $s['idusuario'], $ge);
    if ($idp) {
        $poai_eval = poai_leer($link, $idp);
        if ($poai_eval && $poai_eval['estado'] === 'APROBADO' && $hasta > 0 && poai_avance_al_dia($link, $poai_eval)) { $poai_eval = poai_leer($link, $idp); }
    }
    $sin_poai = $poai_eval && $poai_eval['estado'] === 'APROBADO' ? ''
        : ($poai_eval ? 'Su POAI ' . $ge . ' no está aprobado (' . mb_strtolower($GLOBALS['POAI_ESTADOS'][$poai_eval['estado']][0]) . '): no hay avance para comparar.'
                      : 'No tiene POAI de la gestión ' . $ge . ': no hay avance para comparar.');

    // Suma programado / logrado de las actividades que cumplen $filtro, hasta el mes evaluado
    $avance = function ($filtro) use ($poai_eval, $hasta, $periodo, $sin_poai) {
        if ($sin_poai !== '') { return ['pct' => null, 'texto' => $sin_poai]; }
        if ($hasta <= 0) { return ['pct' => null, 'texto' => 'Aún no hay meses cerrados para evaluar.']; }
        $prog = 0; $logr = 0; $n = 0;
        foreach ($poai_eval['actividades'] as $a) {
            if (!$filtro($a)) { continue; }
            $n++;
            $c = poai_cumplimiento($a, $hasta);
            $prog += $c['programado']; $logr += $c['logrado'];
        }
        if (!$n) { return ['pct' => null, 'texto' => 'El POAI no tiene esta actividad.']; }
        if ($prog <= 0) { return ['pct' => null, 'texto' => 'Sin metas programadas de ' . $periodo . '.']; }
        $pct = min(100, round(100 * $logr / $prog, 1));
        return ['pct' => $pct, 'texto' => 'Avance del POAI de ' . $periodo . ': ' . $logr . ' de ' . $prog . ' programadas (' . sup_num($pct) . '%).'];
    };
    $por_indicador = function ($lista) use ($avance) { return $avance(function ($a) use ($lista) { return in_array($a['indicador'], $lista, true); }); };
    $por_texto = function ($txt) use ($avance) { return $avance(function ($a) use ($txt) { return mb_strpos(mb_strtoupper($a['actividad']), $txt) !== false; }); };

    foreach (array_keys($claves) as $k) {
        switch ($k) {
            case 'poai_aprobado':
                $idv = poai_id_vigente($link, $s['idusuario'], $anio_sup);
                $pv = $idv ? poai_fila($link, "SELECT estado, codigo, fecha_aprobacion FROM poai WHERE idpoai = '$idv'") : null;
                if ($pv && $pv['estado'] === 'APROBADO') { $out[$k] = ['pct' => 100, 'texto' => 'POAI ' . $anio_sup . ' ' . $pv['codigo'] . ' aprobado el ' . sup_fecha($pv['fecha_aprobacion']) . ' en el sistema.']; }
                elseif ($pv) { $out[$k] = ['pct' => 0, 'texto' => 'Su POAI ' . $anio_sup . ' está en estado ' . mb_strtolower($GLOBALS['POAI_ESTADOS'][$pv['estado']][0]) . ' (no aprobado).']; }
                else { $out[$k] = ['pct' => 0, 'texto' => 'No tiene POAI ' . $anio_sup . ' en el sistema.']; }
                break;
            case 'telediscusion_generadas': $out[$k] = $por_indicador(['telediscusion', 'tic_generadas']); break;
            case 'tic_generadas': case 'tic_respuestas': case 'teleconsultas': case 'telemetrias': case 'telecapacitacion': case 'telepromocion':
                $out[$k] = $por_indicador([$k]); break;
            case 'campanas': $out[$k] = $por_texto('CAMPA'); break;
            case 'ferias': $out[$k] = $por_texto('FERIA'); break;
            case 'prioritarios':
                if ($sin_poai !== '') { $out[$k] = ['pct' => null, 'texto' => $sin_poai]; break; }
                if ($hasta <= 0) { $out[$k] = ['pct' => null, 'texto' => 'Aún no hay meses cerrados para evaluar.']; break; }
                if (!$poai_eval['prioritarios']) { $out[$k] = ['pct' => null, 'texto' => 'El POAI no tiene metas de grupos prioritarios.']; break; }
                $esp = 0; $logr = 0;
                foreach ($poai_eval['prioritarios'] as $a) {
                    $esp += (int)$a['meta_anual'] * $hasta / 12;
                    for ($m = 1; $m <= $hasta; $m++) { $logr += (int)$a[sprintf('avance_%02d', $m)]; }
                }
                if ($esp <= 0) { $out[$k] = ['pct' => null, 'texto' => 'Las metas de grupos prioritarios están en 0.']; break; }
                $pct = min(100, round(100 * $logr / $esp, 1));
                $out[$k] = ['pct' => $pct, 'texto' => 'Grupos prioritarios de ' . $periodo . ': ' . $logr . ' atenciones de ' . round($esp) . ' esperadas a la fecha (' . sup_num($pct) . '%).'];
                break;
            case 'poai_equipo':
                $dep = (int)$s['iddepartamento'];
                $tot = array_sum(poai_supervision($link, $dep));
                $r = poai_fila($link, "SELECT COUNT(DISTINCT p.idusuario) AS n FROM poai p WHERE p.gestion = '$anio_sup' AND p.iddepartamento = '$dep' AND p.estado = 'APROBADO' AND p.vigente = 1 AND p.idnivel_telesalud IN (1, 2, 3)");
                $apr = $r ? (int)$r['n'] : 0;
                $propio = poai_fila($link, "SELECT estado, codigo FROM poai WHERE idusuario = '" . (int)$s['idusuario'] . "' AND gestion = '$anio_sup' AND vigente = 1");
                $out[$k] = ['pct' => $tot > 0 ? round(100 * $apr / $tot, 1) : null,
                    'texto' => 'POAI ' . $anio_sup . ' propio: ' . ($propio ? mb_strtolower($GLOBALS['POAI_ESTADOS'][$propio['estado']][0]) . ($propio['codigo'] ? ' (' . $propio['codigo'] . ')' : '') : 'no elaborado')
                        . '. Personal Tele 1/2/3 del departamento con POAI aprobado: ' . $apr . ' de ' . $tot . '.'];
                break;
            case 'telecap_depto': case 'telepromo_depto':
                $tipo = $k === 'telecap_depto' ? 1 : 2;
                $rt = poai_q($link, "SHOW TABLES LIKE 'teleeducacion'");
                if (!$rt || !mysqli_num_rows($rt)) { $out[$k] = ['pct' => null, 'texto' => '']; break; }
                $r = poai_fila($link, "SELECT COUNT(*) AS n, COUNT(DISTINCT idusuario) AS u FROM teleeducacion WHERE iddepartamento = '" . (int)$s['iddepartamento'] . "'
                    AND idtipo_teleeducacion = '$tipo' AND YEAR(fecha_sesion) = '$anio_sup' AND fecha_sesion <= '" . date('Y-m-d', strtotime($fecha)) . "'");
                $out[$k] = ['pct' => null, 'texto' => ($tipo === 1 ? 'Telecapacitaciones' : 'Telepromociones') . ' registradas en el departamento en ' . $anio_sup . ' hasta la fecha: '
                    . (int)$r['n'] . ' (de ' . (int)$r['u'] . ' persona' . ((int)$r['u'] === 1 ? '' : 's') . ').'];
                break;
            case 'sup_cobertura':
                $dep = (int)$s['iddepartamento'];
                $tot = array_sum(poai_supervision($link, $dep));
                $r = poai_fila($link, "SELECT COUNT(DISTINCT s.idusuario) AS n FROM sup_supervision s WHERE s.estado = 'CERRADA' AND s.iddepartamento = '$dep'
                    AND s.gestion = '$anio_sup' AND s.idusuario <> '" . (int)$s['idusuario'] . "' AND s.idnivel_telesalud IN (1, 2, 3)");
                $n = $r ? (int)$r['n'] : 0;
                $pct = $tot > 0 ? min(100, round(100 * $n / $tot, 1)) : null;
                $out[$k] = ['pct' => $pct, 'texto' => 'Supervisiones cerradas en el sistema en ' . $anio_sup . ': ' . $n . ' de ' . $tot . ' médicos Tele 1/2/3 del departamento'
                    . ($pct !== null ? ' (' . sup_num($pct) . '%)' : '') . '.'];
                break;
        }
    }
    return $out;
}

// Opción que corresponde a un % (la de más puntos cuyo mínimo se alcanza) o null si la variable no usa %
function sup_opcion_sugerida($opciones, $pct) {
    if ($pct === null) { return null; }
    $con_m = array_filter($opciones, function ($o) { return $o['m'] !== null; });
    if (!$con_m) { return null; }
    foreach ($opciones as $o) { if ($o['m'] !== null && $pct + 0.0001 >= $o['m']) { return $o; } }
    return null;
}

// ---------------------------------------------------------------------
// INSTRUMENTO TIPO POAI (técnico nacional): evaluación del cronograma del POAI
// ---------------------------------------------------------------------
// ¿La respuesta es de una actividad que no se califica (no aplica al periodo)?
function sup_poai_excluida($r) {
    global $SUP_ESTADOS_POAI;
    $e = isset($r['estado_poai']) ? (string)$r['estado_poai'] : '';
    return $e !== '' && isset($SUP_ESTADOS_POAI[$e]) && $SUP_ESTADOS_POAI[$e][1] === null;
}

// "1,0,2" -> [1, 0, 2] ('' = sin registro -> null)
function sup_csv($t) {
    if ($t === null || $t === '') { return []; }
    return array_map(function ($x) { return $x === '' ? null : (int)$x; }, explode(',', (string)$t));
}

// Meta y ejecución del periodo de una respuesta: ['meta' => int, 'ejec' => int, 'sin_registro' => meses sin registro]
function sup_poai_sumas($r) {
    $meta = sup_csv($r['meta_meses']); $ejec = sup_csv($r['ejec_meses']);
    $sin = 0; foreach ($ejec as $e) { if ($e === null) { $sin++; } }
    return ['meta' => array_sum(array_map('intval', $meta)), 'ejec' => array_sum(array_map('intval', $ejec)), 'sin_registro' => $sin];
}

// Puntaje de una actividad según su estado (null si no se califica o aún no tiene estado)
function sup_poai_puntaje($r, $estado) {
    global $SUP_ESTADOS_POAI;
    if (!isset($SUP_ESTADOS_POAI[$estado])) { return null; }
    $f = $SUP_ESTADOS_POAI[$estado][1];
    if ($f === null) { return null; }
    if ($f === 'parcial') {
        $x = sup_poai_sumas($r);
        $f = $x['meta'] > 0 ? min(1, $x['ejec'] / $x['meta']) : 0.5;
    }
    return round((float)$r['puntaje_max'] * $f, 2);
}

// Estado que corresponde por los números (el supervisor decide)
function sup_poai_estado_sugerido($r) {
    $x = sup_poai_sumas($r);
    if ($x['meta'] <= 0) { return $x['ejec'] > 0 ? 'NO APLICA PERO SE CUMPLIO' : 'NO APLICA AL PERIODO'; }
    if ($x['ejec'] >= $x['meta']) { return 'CUMPLIDO'; }
    return $x['ejec'] > 0 ? 'CUMPLIDO PARCIALMENTE' : 'NO CUMPLIDO';
}

// Texto del periodo: "octubre de 2027", "1.er trimestre de 2027", "gestión 2027", "octubre a noviembre de 2027"
function sup_periodo_texto($gestion, $desde, $hasta) {
    global $SUP_MESES;
    $desde = (int)$desde; $hasta = (int)$hasta; $g = (int)$gestion;
    if ($desde < 1 || $hasta < $desde) { return ''; }
    if ($desde === 1 && $hasta === 12) { return 'gestión ' . $g; }
    if ($desde === $hasta) { return $SUP_MESES[$desde] . ' de ' . $g; }
    $tri = ['1' => '1.er', '4' => '2.º', '7' => '3.er', '10' => '4.º'];
    if ($hasta - $desde === 2 && isset($tri[(string)$desde])) { return $tri[(string)$desde] . ' trimestre de ' . $g; }
    if ($desde === 1 && $hasta === 6) { return '1.er semestre de ' . $g; }
    if ($desde === 7 && $hasta === 12) { return '2.º semestre de ' . $g; }
    return $SUP_MESES[$desde] . ' a ' . $SUP_MESES[$hasta] . ' de ' . $g;
}

// Encabezado corto de las columnas del periodo: "OCT/NOV", "ENE-MAR", "ANUAL"
function sup_periodo_corto($desde, $hasta) {
    global $POAI_MESES;
    $desde = (int)$desde; $hasta = (int)$hasta;
    if ($desde < 1 || $hasta < $desde) { return ''; }
    if ($desde === 1 && $hasta === 12) { return 'ANUAL'; }
    if ($desde === $hasta) { return $POAI_MESES[$desde]; }
    if ($hasta - $desde <= 2) { return implode('/', array_map(function ($m) use ($POAI_MESES) { return $POAI_MESES[$m]; }, range($desde, $hasta))); }
    return $POAI_MESES[$desde] . '-' . $POAI_MESES[$hasta];
}

// POAI aprobados de la persona (para elegir la gestión): [gestion => idpoai]
function sup_poai_aprobados($link, $idusuario) {
    $out = [];
    $res = poai_q($link, "SELECT gestion, idpoai FROM poai WHERE idusuario = '" . (int)$idusuario . "' AND vigente = 1 AND estado = 'APROBADO' ORDER BY gestion DESC");
    while ($res && $r = mysqli_fetch_row($res)) { $out[(int)$r[0]] = (int)$r[1]; }
    return $out;
}

// Periodo por defecto: el último mes cerrado de la gestión del POAI (o enero si la gestión aún no empezó)
function sup_poai_periodo_defecto($gestion, $fecha) {
    list($y, $m) = sup_periodo_evaluado($fecha);
    if ((int)$y === (int)$gestion && $m > 0) { return [$m, $m]; }
    if ((int)$gestion < (int)$y) { return [12, 12]; }
    return [1, 1];
}

// Filas de la evaluación a partir de las actividades del POAI y el periodo (las de $previas conservan estado y observación)
function sup_poai_filas($link, $idpoai, $desde, $hasta, $previas = [], $conservar_estado = true) {
    $p = poai_leer($link, $idpoai);
    if (!$p) { return []; }
    if ($p['estado'] === 'APROBADO' && function_exists('poai_avance_al_dia') && poai_avance_al_dia($link, $p)) { $p = poai_leer($link, $idpoai); }
    $acts = $p['actividades'];
    $con_pond = array_filter($acts, function ($a) { return $a['ponderacion'] !== null; });
    $filas = []; $n = 0;
    foreach ($acts as $a) {
        $meta = []; $ejec = []; $det = [];
        for ($m = (int)$desde; $m <= (int)$hasta; $m++) {
            $meta[] = (int)$a[sprintf('meta_%02d', $m)];
            $v = $a[sprintf('avance_%02d', $m)];
            $ejec[] = $v === null ? '' : (int)$v;
            $d = trim((string)$a[sprintf('detalle_%02d', $m)]); if ($d !== '') { $det[] = $d; }
        }
        $max = $con_pond ? (int)$a['ponderacion'] : round(100 / max(1, count($acts)), 2);
        $prev = isset($previas[(int)$a['idpoai_actividad']]) ? $previas[(int)$a['idpoai_actividad']] : null;
        $fila = ['idpoai_actividad' => (int)$a['idpoai_actividad'], 'numero' => ++$n, 'variable' => $a['actividad'],
            'verificacion' => trim((string)$a['fuente']) . ($det ? "\nRegistrado: " . implode(' · ', $det) : ''),
            'resultado' => (string)$a['resultado'], 'meta_anual' => (int)$a['meta_anual'], 'puntaje_max' => $max,
            'meta_meses' => implode(',', $meta), 'ejec_meses' => implode(',', $ejec),
            'estado_poai' => $prev && $conservar_estado ? $prev['estado_poai'] : null, 'observacion' => $prev ? $prev['observacion'] : null, 'orden' => $n * 10];
        $fila['puntaje'] = $fila['estado_poai'] ? sup_poai_puntaje($fila, $fila['estado_poai']) : null;
        $filas[] = $fila;
    }
    return $filas;
}

// Vuelve a armar las filas de una supervisión tipo POAI (al crearla, al cambiar el periodo o al actualizar los datos)
function sup_poai_snapshot($link, $idsup, $idpoai, $gestion, $desde, $hasta, $conservar_estado) {
    $idsup = (int)$idsup;
    $previas = [];
    $res = poai_q($link, "SELECT idpoai_actividad, estado_poai, observacion FROM sup_respuesta WHERE idsup_supervision = '$idsup' AND idpoai_actividad IS NOT NULL");
    while ($res && $r = mysqli_fetch_assoc($res)) { $previas[(int)$r['idpoai_actividad']] = $r; }
    $filas = sup_poai_filas($link, $idpoai, $desde, $hasta, $previas, $conservar_estado);
    mysqli_query($link, "DELETE FROM sup_respuesta WHERE idsup_supervision = '$idsup'");
    $st = mysqli_prepare($link, 'INSERT INTO sup_respuesta (idsup_supervision, idsup_variable, idpoai_actividad, numero, variable, verificacion, resultado, meta_anual, meta_meses, ejec_meses, estado_poai, puntaje_max, opciones, sugerencia, puntaje, observacion, orden)
        VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'[]\', \'\', ?, ?, ?)');
    $max = 0;
    foreach ($filas as $f) {
        $max += (float)$f['puntaje_max'];
        $pm = (string)$f['puntaje_max']; $pu = $f['puntaje'] === null ? null : (string)$f['puntaje'];
        mysqli_stmt_bind_param($st, 'iiisssissssssi', $idsup, $f['idpoai_actividad'], $f['numero'], $f['variable'], $f['verificacion'], $f['resultado'], $f['meta_anual'],
            $f['meta_meses'], $f['ejec_meses'], $f['estado_poai'], $pm, $pu, $f['observacion'], $f['orden']);
        if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_stmt_error($st)); }
    }
    $st = mysqli_prepare($link, 'UPDATE sup_supervision SET idpoai = ?, periodo_gestion = ?, periodo_desde = ?, periodo_hasta = ?, puntaje_max = ? WHERE idsup_supervision = ?');
    $mx = (string)$max;
    mysqli_stmt_bind_param($st, 'iiiisi', $idpoai, $gestion, $desde, $hasta, $mx, $idsup);
    mysqli_stmt_execute($st);
    return count($filas);
}

// ---------------------------------------------------------------------
// CREAR UNA SUPERVISIÓN (BORRADOR) a partir del instrumento (dentro de una transacción del llamador)
// ---------------------------------------------------------------------
function sup_crear($link, $persona, $instrumento, $tipo_coordinacion, $idusuario_registra) {
    $ahora = date('Y-m-d H:i:s');
    $hoy = date('Y-m-d');
    $ant = sup_ultima($link, $persona['idusuario'], $hoy);
    $es_coord = $instrumento['tipo_datos'] === 'COORDINACION';
    $sup = $es_coord ? poai_supervision($link, $persona['iddepartamento']) : null;
    $poai = poai_fila($link, "SELECT poblacion FROM poai WHERE idusuario = '" . (int)$persona['idusuario'] . "' AND vigente = 1 AND poblacion IS NOT NULL ORDER BY gestion DESC LIMIT 1");
    $cargo = $persona['cargo'];
    if ($cargo === '' && $es_coord) { $cargo = $tipo_coordinacion === 'OPERATIVA' ? 'COORDINADOR(A) OPERATIVO(A) DE TELESALUD' : 'COORDINADOR(A) DEPARTAMENTAL DE TELESALUD'; }
    if ($cargo === '') { $cargo = 'MÉDICO TELESALUD'; }
    $de_ant = function ($k) use ($ant) { return $ant && $ant[$k] !== null && $ant[$k] !== '' ? $ant[$k] : null; };

    $campos = [
        'idsup_instrumento' => (int)$instrumento['idsup_instrumento'], 'version' => $instrumento['version'], 'instrumento_nombre' => $instrumento['nombre'],
        'tipo_datos' => $instrumento['tipo_datos'], 'idusuario' => (int)$persona['idusuario'],
        'idnivel_telesalud' => $persona['idnivel_telesalud'] ? (int)$persona['idnivel_telesalud'] : (int)$instrumento['idnivel_telesalud'],
        'tipo_coordinacion' => $es_coord ? ($tipo_coordinacion === 'OPERATIVA' ? 'OPERATIVA' : 'DEPARTAMENTAL') : null,
        'iddepartamento' => (int)$persona['iddepartamento'], 'idmunicipio' => (int)$persona['idmunicipio'], 'idestablecimiento_salud' => (int)$persona['idestablecimiento_salud'],
        'estado' => 'BORRADOR', 'gestion' => (int)date('Y'), 'token' => bin2hex(random_bytes(16)),
        'fecha_supervision' => $hoy, 'hora_supervision' => date('H:i:00'),
        'nombre_supervisado' => sup_limpio($persona['nombre_completo']), 'cargo' => $cargo,
        'departamento' => mb_strtoupper(trim((string)$persona['departamento'])), 'municipio' => mb_strtoupper(trim((string)$persona['municipio'])),
        'establecimiento' => mb_strtoupper(trim((string)$persona['establecimiento_salud'])), 'nivel_atencion' => $persona['nivel_atencion'],
        'codigo_snis' => $persona['codigo_snis'],
        'telefono' => $persona['telefono'] !== '' ? $persona['telefono'] : (string)$de_ant('telefono'),
        'correo' => $persona['correo'] !== '' ? $persona['correo'] : (string)$de_ant('correo'),
        'fecha_asignacion_cargo' => $de_ant('fecha_asignacion_cargo'), 'fecha_ingreso_msyd' => $de_ant('fecha_ingreso_msyd'),
        'idsup_anterior' => $ant ? (int)$ant['idsup_supervision'] : null, 'fecha_ultima_sup' => $ant ? $ant['fecha_supervision'] : null,
        'nota_ultima_sup' => $ant ? $ant['porcentaje'] : null, 'categoria_ultima' => $ant ? $ant['categoria'] : null,
        'pob_total' => $de_ant('pob_total') !== null ? $de_ant('pob_total') : ($poai ? (int)$poai['poblacion'] : null),
        'pob_menor5' => $de_ant('pob_menor5'), 'pob_cronicos' => $de_ant('pob_cronicos'), 'pob_gestantes' => $de_ant('pob_gestantes'),
        'pob_mayor60' => $de_ant('pob_mayor60'), 'pob_discapacidad' => $de_ant('pob_discapacidad'),
        'co_tele3' => $sup ? $sup[3] : null, 'co_tele2' => $sup ? $sup[2] : null, 'co_tele1' => $sup ? $sup[1] : null,
        'co_operativo' => $de_ant('co_operativo'), 'co_medicos_cargo' => $sup ? array_sum($sup) : null, 'co_comisionados' => $de_ant('co_comisionados'),
        'co_puntos_implementados' => $de_ant('co_puntos_implementados'), 'co_puntos_activos' => $de_ant('co_puntos_activos'), 'co_puntos_acefalos' => $de_ant('co_puntos_acefalos'),
        'puntaje_max' => 0, 'idusuario_registra' => (int)$idusuario_registra, 'fecha_creacion' => $ahora,
    ];
    $max = 0; foreach ($instrumento['variables'] as $v) { $max += (float)$v['puntaje_max']; }
    $campos['puntaje_max'] = $max;
    $cols = array_keys($campos);
    $st = mysqli_prepare($link, 'INSERT INTO sup_supervision (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')');
    $vals = array_values($campos);
    mysqli_stmt_bind_param($st, str_repeat('s', count($vals)), ...$vals);
    if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_stmt_error($st)); }
    $id = (int)mysqli_insert_id($link);

    // Instrumento tipo POAI: las filas son las actividades del POAI aprobado de la persona, en el periodo por defecto
    if ($instrumento['tipo_datos'] === 'POAI') {
        $aprob = sup_poai_aprobados($link, $persona['idusuario']);
        if (!$aprob) { throw new Exception('la persona no tiene un POAI aprobado para evaluar su cronograma'); }
        $ge = isset($aprob[(int)date('Y')]) ? (int)date('Y') : (int)array_keys($aprob)[0];
        list($de, $ha) = sup_poai_periodo_defecto($ge, $hoy);
        sup_poai_snapshot($link, $id, $aprob[$ge], $ge, $de, $ha, false);
        $instrumento['variables'] = [];
    }
    $st = mysqli_prepare($link, 'INSERT INTO sup_respuesta (idsup_supervision, idsup_variable, numero, variable, verificacion, puntaje_max, opciones, sugerencia, orden) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($instrumento['variables'] as $v) {
        $x = [$id, (int)$v['idsup_variable'], (int)$v['numero'], $v['variable'], $v['verificacion'], $v['puntaje_max'], $v['opciones'], $v['sugerencia'], (int)$v['orden']];
        mysqli_stmt_bind_param($st, 'iiisssssi', ...$x);
        if (!mysqli_stmt_execute($st)) { throw new Exception(mysqli_stmt_error($st)); }
    }
    // Primer supervisor: quien registra
    $yo = poai_persona($link, $idusuario_registra);
    $nombre = $yo ? sup_limpio($yo['nombre_completo']) : sup_nombre_usuario($link, $idusuario_registra);
    $cargo_yo = $yo && $yo['cargo'] !== '' ? $yo['cargo'] : '';
    $st = mysqli_prepare($link, 'INSERT INTO sup_supervisor (idsup_supervision, idusuario, nombre, cargo, orden) VALUES (?, ?, ?, ?, 1)');
    $iu = (int)$idusuario_registra;
    mysqli_stmt_bind_param($st, 'iiss', $id, $iu, $nombre, $cargo_yo);
    mysqli_stmt_execute($st);
    return $id;
}

// ---------------------------------------------------------------------
// FORMULARIOS (CSRF y avisos: los mismos del POAI)
// ---------------------------------------------------------------------
function sup_csrf() { return poai_csrf(); }
function sup_csrf_ok($t) { return poai_csrf_ok($t); }
function sup_aviso($tipo, $texto, $lista = []) { poai_aviso($tipo, $texto, $lista); }

// Sub-secciones de la pestaña Supervisión
function sup_vistas($link) {
    $v = [];
    if (sup_es_supervisor($link) || (isset($_SESSION['perfil_ss']) && $_SESSION['perfil_ss'] === 'ADM-MUNICIPAL')) {
        $v['personal'] = ['Personal a supervisar', 'fa-users'];
        $v['registros'] = ['Supervisiones realizadas', 'fa-clipboard-list'];
    }
    $v['mias'] = ['Mis supervisiones', 'fa-user-check'];
    if (sup_es_admin()) { $v['instrumentos'] = ['Instrumentos', 'fa-sliders-h']; }
    return $v;
}

// ---------------------------------------------------------------------
// ESTILOS PROPIOS (además de tm_estilos y poai_estilos)
// ---------------------------------------------------------------------
function sup_estilos() { ?>
    <style>
        .px .cat-tag { display: inline-flex; align-items: center; padding: 3px 11px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .px .cat-tag.exc { background: rgba(28, 200, 138, .18); color: #13855c; }
        .px .cat-tag.mb { background: rgba(54, 185, 204, .18); color: #1d6f7c; }
        .px .cat-tag.bue { background: rgba(78, 115, 223, .14); color: #224abe; }
        .px .cat-tag.reg { background: rgba(246, 194, 62, .25); color: #8a6100; }
        .px .cat-tag.ins { background: rgba(231, 74, 59, .15); color: #b8392d; }
        .px .cat-tag.na { background: rgba(133, 135, 150, .15); color: #5a5c69; }
        .px .cat-tag.na-ok { background: rgba(28, 200, 138, .1); color: #13855c; border: 1px dashed rgba(28, 200, 138, .5); }
        .px .prox { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
        .px .prox.vencida { color: #b8392d; } .px .prox.por-vencer { color: #8a6100; } .px .prox.al-dia { color: #13855c; } .px .prox.nunca { color: var(--n-700); }
        .px .sub-nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: var(--gap); }
        .px .sub-nav a { display: inline-flex; align-items: center; gap: 7px; padding: 8px 15px; border-radius: 999px; font-size: 13px; font-weight: 500; text-decoration: none;
            color: var(--p-osc); background: rgba(255, 255, 255, .7); border: 1px solid var(--borde); }
        .px .sub-nav a:hover { background: rgba(var(--p-rgb), .08); }
        .px .sub-nav a.activo { background: rgba(var(--p-rgb), .14); border-color: rgba(var(--p-rgb), .45); color: var(--p-osc); font-weight: 600; }
    </style>
<?php }

} // function_exists

// Escalas de calificación desde la tabla escala_calificacion (si existe)
require_once __DIR__ . '/inc_escala.php';
escala_aplicar(isset($link) ? $link : null);
