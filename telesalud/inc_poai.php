<?php
// =========================================================================
// TELEGERENCIA · POAI (Programación Operativa Anual Individual): bloque compartido
//   Tablas: base_datos/poai.sql (poai_plantilla, poai_plantilla_actividad, poai, poai_actividad)
//   Historial: bitacora_edicion con modulo = 'POAI' (comun/inc_bitacora.php)
//   Alcance de cada usuario: el mismo de la Central de Telesalud (tm_alcance en inc_telemedicina.php)
//
//   Estados: BORRADOR (sin código, se puede eliminar) -> ENVIADO (recibe código MSYD/POAI-n/gestión)
//            -> OBSERVADO (vuelve al médico, con motivo) o APROBADO -> ANULADO (solo ADMINISTRADOR)
//   Aprobación: Tele 1/2/3 y Coordinación Operativa -> Coordinación Departamental de su departamento;
//               Coordinación Departamental y Técnico Coordinación Nacional -> Coordinación Nacional / ADMINISTRADOR.
//   Técnico Coordinación Nacional (nivel con es_nacional): POAI con funciones y resultados (bloque FUNCION),
//               procesos con resultado y cronograma; sin grupos prioritarios ni reconsultas.
// =========================================================================
// Hora de Bolivia (php.ini trae otra zona): fechas, mes en curso y vigencia del avance deben coincidir con MySQL
date_default_timezone_set('America/La_Paz');
if (!defined('TM_SOLO_ALCANCE')) { define('TM_SOLO_ALCANCE', true); }
require_once __DIR__ . '/inc_telemedicina.php';
require_once __DIR__ . '/../recursos_humanos/inc_nivel_telesalud.php';
require_once __DIR__ . '/../comun/inc_bitacora.php';
require_once __DIR__ . '/../comun/inc_sello.php';

if (!function_exists('poai_h')) {

define('POAI_URL_VERIFICA', 'https://virtual-safci.minsalud.gob.bo/medi-safci/telesalud/verifica_poai.php?t=');

$POAI_ESTADOS = [
    'BORRADOR'  => ['Borrador', '#858796', 'fa-pen'],
    'ENVIADO'   => ['Enviado', '#36b9cc', 'fa-paper-plane'],
    'OBSERVADO' => ['Observado', '#f6c23e', 'fa-exclamation-circle'],
    'APROBADO'  => ['Aprobado', '#1cc88a', 'fa-check-circle'],
    'ANULADO'   => ['Anulado', '#e74a3b', 'fa-ban'],
];
$POAI_PERIODOS = ['MENSUAL' => 'Mensual', 'BIMENSUAL' => 'Bimensual', 'TRIMESTRAL' => 'Trimestral', 'SEMESTRAL' => 'Semestral', 'ANUAL' => 'Anual'];
// Unidad de la meta de cada periodo
$POAI_UNIDAD = ['MENSUAL' => 'por mes', 'BIMENSUAL' => 'por bimestre', 'TRIMESTRAL' => 'por trimestre', 'SEMESTRAL' => 'por semestre', 'ANUAL' => 'al año'];
$POAI_MESES = [1 => 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
// Avance que más adelante saldrá solo de los datos del sistema ('' = lo registra la persona)
$POAI_INDICADORES = [
    'tic_generadas'       => 'Teleinterconsultas generadas',
    'tic_respuestas'      => 'Teleinterconsultas efectivizadas',
    'telediscusion'       => 'Telediscusión diagnóstica',
    'teleconsultas'       => 'Teleconsultas',
    'telemetrias'         => 'Telemetrías',
    'telecapacitacion'    => 'Telecapacitación',
    'telepromocion'       => 'Telepromoción',
    'gp_embarazadas'      => 'Embarazadas y puérperas',
    'gp_menores5'         => 'Menores de 5 años',
    'gp_discapacidad'     => 'Discapacidad',
    'gp_transmisibles'    => 'Enfermedades transmisibles',
    'gp_no_transmisibles' => 'Enfermedades no transmisibles',
    'gp_oncologicos'      => 'Pacientes oncológicos',
];
// Actividades que se cuentan solas y que la persona puede agregar desde "Agregar actividad", por componente y nivel de Telesalud.
//   TELEMEDICINA tiene 4 procesos: generadas, efectivizadas, teleconsultas y telemetrías. La telediscusión es una
//   subclasificación de la generada: Tele 2 puede tener ambas; Tele 3 solo telediscusión (no genera casos); Tele 1 solo generadas.
$POAI_SUGERENCIAS = [
    'TELEMEDICINA' => [
        1 => ['tic_generadas', 'tic_respuestas', 'teleconsultas', 'telemetrias'],
        2 => ['tic_generadas', 'telediscusion', 'tic_respuestas', 'teleconsultas', 'telemetrias'],
        3 => ['telediscusion', 'tic_respuestas', 'teleconsultas', 'telemetrias'],
    ],
    'TELEEDUCACIÓN' => [
        1 => ['telecapacitacion', 'telepromocion'],
        2 => ['telecapacitacion', 'telepromocion'],
        3 => ['telecapacitacion', 'telepromocion'],
    ],
];
// Indicadores sugeridos para un componente del POAI ([] si no corresponde: coordinación u otro componente)
function poai_sugerencias($idnivel, $componente) {
    global $POAI_SUGERENCIAS;
    return isset($POAI_SUGERENCIAS[$componente][(int)$idnivel]) ? $POAI_SUGERENCIAS[$componente][(int)$idnivel] : [];
}

// Escala del modelo de POAI del personal técnico nacional (se imprime debajo de los procesos)
// Escala del técnico nacional (la tabla escala_calificacion la reemplaza): [desde %, categoría, clase]
$POAI_ESCALA_TEC = [[95, 'EXCELENTE', 'bien'], [80, 'BUENO', 'bien'], [71, 'REGULAR', 'medio'], [0, 'MALO', 'bajo']];
$POAI_ESCALA_TECNICO = 'En ejecución de cumplimiento se considera EXCELENTE cuando cumple más del 95%, BUENO cuando cumple de 80% a 95%, REGULAR de 71% a 79% y MALO menor al 71%.';
// Relaciones de comunicación y coordinación sugeridas al crear el POAI del técnico nacional
$POAI_RELACIONES_TECNICO = [
    'intra' => "Áreas, Unidades, Programas y Proyectos bajo el Ministerio\nRecursos Humanos de Telesalud en Establecimientos de Salud\nPersonal técnico del Programa Nacional de Telesalud",
    'inter' => "ONG\nConsultores externos",
];

// Campos de texto del POAI que se copian de la plantilla
$POAI_TEXTOS = ['razon_ser', 'disposiciones', 'funciones_generales', 'funciones_especificas', 'prioritarios_nota',
    'formacion', 'formacion_nota', 'experiencia', 'experiencia_nota', 'cualidades', 'otros_requisitos'];

function poai_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function poai_q($link, $sql) {
    try { return @mysqli_query($link, $sql); } catch (Throwable $e) { return false; }
}

function poai_fila($link, $sql) {
    $r = poai_q($link, $sql);
    return $r ? mysqli_fetch_assoc($r) : null;
}

// ¿Están instaladas las tablas del POAI y el catálogo de niveles?
function poai_disponible($link) {
    static $ok = null;
    if ($ok === null) {
        $r = poai_q($link, "SHOW TABLES LIKE 'poai_actividad'");
        $ok = $r && mysqli_num_rows($r) > 0 && nt_disponible($link);
    }
    return $ok;
}

// Componentes con su % de tiempo: [['c' => 'TELEMEDICINA', 'p' => 63, 't' => 'E'], ...] (E específico, C continuo)
function poai_pesos($json) {
    $d = json_decode((string)$json, true);
    $out = [];
    if (is_array($d)) {
        foreach ($d as $x) {
            if (!is_array($x) || !isset($x['c']) || trim((string)$x['c']) === '') { continue; }
            $out[] = ['c' => (string)$x['c'], 'p' => isset($x['p']) ? (int)$x['p'] : 0, 't' => (isset($x['t']) && $x['t'] === 'C') ? 'C' : 'E'];
        }
    }
    return $out;
}

// Texto de varias líneas -> lista sin líneas vacías
// Textos del cargo: vienen sugeridos según el nivel de Telesalud y cada persona los adapta a su caso
//   (por ejemplo, quitar una ley que no le corresponde). Se guardan en su propio POAI.
function poai_textos_cargo($es_tec) {
    return $es_tec
        ? ['razon_ser' => 'Razón del cargo, descripción breve', 'disposiciones' => 'Disposiciones legales', 'cualidades' => 'Cualidades']
        : ['razon_ser' => 'Razón de ser del puesto', 'disposiciones' => 'Disposiciones legales', 'funciones_generales' => 'Funciones generales',
           'funciones_especificas' => 'Funciones específicas', 'cualidades' => 'Cualidades', 'prioritarios_nota' => 'Nota de grupos prioritarios'];
}
// Los que no pueden quedar vacíos al enviar
function poai_textos_obligatorios($es_tec) {
    return $es_tec ? ['razon_ser', 'disposiciones', 'cualidades'] : ['razon_ser', 'disposiciones', 'funciones_generales', 'cualidades'];
}
// Texto comparable: sin líneas vacías, espacios repetidos ni mayúsculas
function poai_texto_norm($t) {
    return implode("\n", array_map(function ($x) { return preg_replace('/\s+/u', ' ', mb_strtolower($x)); }, poai_lineas($t)));
}
// Textos del cargo que la persona cambió respecto al texto sugerido para su nivel: lista de etiquetas
function poai_textos_modificados($link, $p) {
    static $pls = [];
    $idpl = (int)$p['idpoai_plantilla'];
    if (!array_key_exists($idpl, $pls)) { $pls[$idpl] = poai_fila($link, "SELECT * FROM poai_plantilla WHERE idpoai_plantilla = '$idpl'"); }
    if (!$pls[$idpl]) { return []; }
    $out = [];
    foreach (poai_textos_cargo(poai_es_tecnico($link, $p['idnivel_telesalud'])) as $k => $t) {
        if (array_key_exists($k, $p) && poai_texto_norm($p[$k]) !== poai_texto_norm($pls[$idpl][$k])) { $out[] = $t; }
    }
    return $out;
}

function poai_lineas($texto) {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$texto) as $l) { $l = trim($l); if ($l !== '') { $out[] = $l; } }
    return $out;
}

// Meses de vacación guardados como "4,10" -> [4, 10]
function poai_vacaciones($texto) {
    $out = [];
    foreach (explode(',', (string)$texto) as $m) { $m = (int)$m; if ($m >= 1 && $m <= 12 && !in_array($m, $out, true)) { $out[] = $m; } }
    sort($out);
    return $out;
}

// Meses en que cae cada periodo (MISMO algoritmo que mesesPeriodo() en el formulario):
//   meses disponibles = los que no son de vacación; MENSUAL y ANUAL: todos ellos; BIMENSUAL / TRIMESTRAL / SEMESTRAL:
//   el último mes disponible de cada periodo (feb, abr... / mar, jun, sep, dic / jun, dic).
function poai_meses_periodo($periodicidad, $vacaciones) {
    $libres = [];
    for ($m = 1; $m <= 12; $m++) { if (!in_array($m, $vacaciones, true)) { $libres[] = $m; } }
    if (!$libres) { $libres = range(1, 12); }
    $largo = ['BIMENSUAL' => 2, 'TRIMESTRAL' => 3, 'SEMESTRAL' => 6];
    if (!isset($largo[$periodicidad])) { return $libres; }
    $l = $largo[$periodicidad]; $slots = [];
    for ($fin = $l; $fin <= 12; $fin += $l) {
        for ($m = $fin; $m > $fin - $l; $m--) { if (in_array($m, $libres, true)) { $slots[] = $m; break; } }
    }
    return $slots ? $slots : $libres;
}

// Cronograma a partir de la meta de cada periodo: la misma cantidad en cada mes del periodo (meta por mes, por trimestre...).
// ANUAL: la meta es el total del año y se reparte en los meses disponibles.
function poai_cronograma($meta_periodo, $periodicidad, $vacaciones) {
    if ($periodicidad === 'ANUAL') { return poai_distribuir($meta_periodo, 'ANUAL', $vacaciones); }
    $res = array_fill(1, 12, 0);
    foreach (poai_meses_periodo($periodicidad, $vacaciones) as $m) { $res[$m] = max(0, (int)$meta_periodo); }
    return $res;
}

// Reparte un total en los meses del periodo (lo que sobra se distribuye espaciado en el año)
function poai_distribuir($meta, $periodicidad, $vacaciones) {
    $meta = max(0, (int)$meta);
    $res = array_fill(1, 12, 0);
    $libres = [];
    for ($m = 1; $m <= 12; $m++) { if (!in_array($m, $vacaciones, true)) { $libres[] = $m; } }
    if (!$libres) { $libres = range(1, 12); }
    $largo = ['BIMENSUAL' => 2, 'TRIMESTRAL' => 3, 'SEMESTRAL' => 6];
    $slots = $libres;
    if (isset($largo[$periodicidad])) {
        $l = $largo[$periodicidad];
        $slots = [];
        for ($fin = $l; $fin <= 12; $fin += $l) {
            for ($m = $fin; $m > $fin - $l; $m--) { if (in_array($m, $libres, true)) { $slots[] = $m; break; } }
        }
        if (!$slots) { $slots = $libres; }
    }
    $n = count($slots);
    $base = intdiv($meta, $n);
    $resto = $meta - $base * $n;
    foreach ($slots as $m) { $res[$m] = $base; }
    for ($k = 0; $k < $resto; $k++) { $res[$slots[(int)floor(($k + 0.5) * $n / $resto)]] += 1; }
    return $res;
}

// Texto de la columna "Meta" del documento
//   "3 por mes (33 al año)"; ANUAL: "3 al año"; los grupos prioritarios conservan su texto
function poai_texto_meta($a) {
    global $POAI_UNIDAD;
    $n = (int)$a['meta_anual'];
    if ($a['bloque'] === 'ACTIVIDAD' && isset($POAI_UNIDAD[$a['periodicidad']])) {
        if ($a['periodicidad'] === 'ANUAL') { return $n . ' al año'; }
        return (int)$a['meta_periodo'] . ' ' . $POAI_UNIDAD[$a['periodicidad']] . ' (' . $n . ' al año)';
    }
    $t = trim((string)$a['meta_texto']);
    return $t !== '' ? $t . ' (' . $n . ' al año)' : $n . ' al año';
}

// Título del documento según la plantilla y, en coordinación, el tipo
function poai_titulo_doc($p) {
    if (!empty($p['tipo_coordinacion']) && $p['tipo_coordinacion'] === 'OPERATIVA') { return 'COORDINACIÓN OPERATIVA DE TELESALUD'; }
    return isset($p['plantilla_nombre']) ? (string)$p['plantilla_nombre'] : '';
}

// ¿El nivel es el de coordinación?
function poai_es_coordinacion($link, $idnivel) {
    $niveles = nt_niveles($link);
    return isset($niveles[(int)$idnivel]) && $niveles[(int)$idnivel]['coordinacion'];
}

// ¿El nivel es el del personal técnico de la Coordinación Nacional?
function poai_es_tecnico($link, $idnivel) {
    $niveles = nt_niveles($link);
    return isset($niveles[(int)$idnivel]) && !empty($niveles[(int)$idnivel]['nacional']);
}

function poai_nivel_sigla($link, $idnivel) {
    $niveles = nt_niveles($link);
    return isset($niveles[(int)$idnivel]) ? $niveles[(int)$idnivel]['sigla'] : '';
}

// Persona y lugar de trabajo ACTUAL (personal.iddato_laboral; si no, su último dato laboral)
function poai_persona($link, $idusuario) {
    $idu = (int)$idusuario;
    $sel = "SELECT u.idusuario, u.perfil, n.nombre, n.paterno, n.materno, p.codigo AS codigo_personal, p.url_sello,
            dl.cargo_red_salud, dl.cargo_mds, dl.cargo_entidad, dl.item_red_salud, dl.item_mds, dl.idcargo_organigrama, dl.idnivel_telesalud,
            es.idestablecimiento_salud, es.establecimiento_salud, es.idmunicipio, es.iddepartamento, m.municipio, d.departamento, rs.red_salud,
            es.idnivel_establecimiento, (SELECT ne.nivel_establecimiento FROM nivel_establecimiento ne WHERE ne.idnivel_establecimiento = es.idnivel_establecimiento) AS nivel_establecimiento
        FROM usuarios u INNER JOIN nombre n ON n.idnombre = u.idnombre";
    $resto = " LEFT JOIN establecimiento_salud es ON es.idestablecimiento_salud = dl.idestablecimiento_salud
        LEFT JOIN municipios m ON m.idmunicipio = es.idmunicipio
        LEFT JOIN departamento d ON d.iddepartamento = es.iddepartamento
        LEFT JOIN red_salud rs ON rs.idred_salud = es.idred_salud";
    $r = poai_fila($link, "$sel LEFT JOIN personal p ON p.idpersonal = (SELECT MAX(p2.idpersonal) FROM personal p2 WHERE p2.idusuario = u.idusuario)
        LEFT JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral $resto WHERE u.idusuario = '$idu'");
    if ($r && !$r['idmunicipio']) {
        $r2 = poai_fila($link, "$sel LEFT JOIN personal p ON p.idpersonal = (SELECT MAX(p2.idpersonal) FROM personal p2 WHERE p2.idusuario = u.idusuario)
            LEFT JOIN dato_laboral dl ON dl.iddato_laboral = (SELECT MAX(d2.iddato_laboral) FROM dato_laboral d2 WHERE d2.idusuario = u.idusuario) $resto WHERE u.idusuario = '$idu'");
        if ($r2 && $r2['idmunicipio']) { $r = $r2; }
    }
    if (!$r) { return null; }
    // Algunos cargos se guardaron con entidades HTML (&quot;MEDICO&quot;): se devuelven como texto normal
    $primero = function () { foreach (func_get_args() as $v) { $v = trim(html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8')); if ($v !== '') { return $v; } } return ''; };
    $r['nombre_completo'] = mb_strtoupper(trim($r['nombre'] . ' ' . $r['paterno'] . ' ' . $r['materno']));
    $r['cargo'] = mb_strtoupper($primero($r['cargo_red_salud'], $r['cargo_mds'], $r['cargo_entidad']));
    $r['item'] = $primero($r['item_red_salud'], $r['item_mds']);
    $r['es_telesalud'] = (int)$r['idcargo_organigrama'] === NT_CARGO_TELESALUD;
    // Nivel de atención del establecimiento donde trabaja (no es el nivel de Telesalud)
    $niv = [1 => 'Primer Nivel', 2 => 'Segundo Nivel', 3 => 'Tercer Nivel'];
    $r['nivel_atencion'] = isset($niv[(int)$r['idnivel_establecimiento']]) ? $niv[(int)$r['idnivel_establecimiento']] : trim((string)$r['nivel_establecimiento']);
    // En las coordinaciones (departamental o nacional) no hay nivel de atención: se muestra su red tal cual está en el sistema
    if (preg_match('/^\s*COORDINACI/iu', (string)$r['red_salud'])) { $r['nivel_atencion'] = trim((string)$r['red_salud']); }
    $r['red_coordinacion'] = preg_match('/COORDINACI.{1,2}N\s+DEPARTAMENTAL/iu', (string)$r['red_salud']) === 1;
    // Red de COORDINACIÓN (departamental o nacional): solo ahí se ofrece el POAI del Técnico Coordinación Nacional
    $r['red_coord_cualquiera'] = preg_match('/^\s*COORDINACI/iu', (string)$r['red_salud']) === 1;
    $r['lugar'] = trim(mb_strtoupper(trim((string)$r['establecimiento_salud'])) . ($r['municipio'] ? ', MUNICIPIO ' . mb_strtoupper(trim($r['municipio'])) : '')
        . ($r['departamento'] ? ' (' . mb_strtoupper(trim($r['departamento'])) . ')' : ''));
    return $r;
}

// Plantillas con la ventana de elaboración abierta hoy, de la gestión más reciente: [idnivel => fila]
function poai_plantillas_abiertas($link) {
    $out = [];
    $res = poai_q($link, "SELECT * FROM poai_plantilla WHERE activo = 'SI' AND CURDATE() BETWEEN elaboracion_desde AND elaboracion_hasta ORDER BY gestion DESC, idnivel_telesalud");
    $gestion = null;
    while ($res && $r = mysqli_fetch_assoc($res)) {
        if ($gestion === null) { $gestion = (int)$r['gestion']; }
        if ((int)$r['gestion'] !== $gestion) { break; }
        $out[(int)$r['idnivel_telesalud']] = $r;
    }
    return $out;
}

// Plantillas que puede elegir una persona entre las abiertas ([idnivel => fila]):
//   - Técnico Coordinación Nacional: solo si su red es una COORDINACIÓN (departamental o nacional)
//   - con nivel registrado: el suyo; en una red de coordinación, además la otra opción de coordinación (coordinación / técnico)
//   - sin nivel en una Coordinación Departamental: coordinación o técnico nacional
function poai_plantillas_para($link, $persona, $abiertas) {
    $out = [];
    foreach ($abiertas as $idn => $pl) {
        if (poai_es_tecnico($link, $idn) && empty($persona['red_coord_cualquiera'])) { continue; }
        $out[$idn] = $pl;
    }
    $de_coord = function ($idn) use ($link) { return poai_es_coordinacion($link, $idn) || poai_es_tecnico($link, $idn); };
    $idn = (int)$persona['idnivel_telesalud'];
    if ($idn && isset($out[$idn])) {
        if (!empty($persona['red_coord_cualquiera']) && $de_coord($idn)) { return array_filter($out, $de_coord, ARRAY_FILTER_USE_KEY); }
        return [$idn => $out[$idn]];
    }
    if (!empty($persona['red_coordinacion'])) { return array_filter($out, $de_coord, ARRAY_FILTER_USE_KEY); }
    return $out;
}

function poai_plantilla_leer($link, $id) {
    $id = (int)$id;
    $p = poai_fila($link, "SELECT * FROM poai_plantilla WHERE idpoai_plantilla = '$id'");
    if (!$p) { return null; }
    $p['actividades'] = [];
    $res = poai_q($link, "SELECT * FROM poai_plantilla_actividad WHERE idpoai_plantilla = '$id' ORDER BY orden, idpoai_plantilla_actividad");
    while ($res && $a = mysqli_fetch_assoc($res)) { $p['actividades'][] = $a; }
    return $p;
}

// Gestiones con plantillas o POAI (para el selector de gestión)
function poai_gestiones($link) {
    $out = [];
    $res = poai_q($link, "SELECT gestion FROM poai_plantilla UNION SELECT gestion FROM poai ORDER BY gestion DESC");
    while ($res && $r = mysqli_fetch_row($res)) { $out[] = (int)$r[0]; }
    return $out;
}

// POAI completo con sus actividades (ACTIVIDAD) y grupos prioritarios (PRIORITARIO)
function poai_leer($link, $id) {
    $id = (int)$id;
    $p = poai_fila($link, "SELECT p.*, pl.nombre AS plantilla_nombre, d.departamento, m.municipio, es.establecimiento_salud,
            TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS persona,
            TRIM(CONCAT_WS(' ', na.nombre, na.paterno, na.materno)) AS aprobador
        FROM poai p
        INNER JOIN poai_plantilla pl ON pl.idpoai_plantilla = p.idpoai_plantilla
        LEFT JOIN departamento d ON d.iddepartamento = p.iddepartamento
        LEFT JOIN municipios m ON m.idmunicipio = p.idmunicipio
        LEFT JOIN establecimiento_salud es ON es.idestablecimiento_salud = p.idestablecimiento_salud
        LEFT JOIN usuarios u ON u.idusuario = p.idusuario LEFT JOIN nombre n ON n.idnombre = u.idnombre
        LEFT JOIN usuarios ua ON ua.idusuario = p.idusuario_aprueba LEFT JOIN nombre na ON na.idnombre = ua.idnombre
        WHERE p.idpoai = '$id'");
    if (!$p) { return null; }
    $p['actividades'] = []; $p['prioritarios'] = []; $p['funciones'] = [];
    $res = poai_q($link, "SELECT * FROM poai_actividad WHERE idpoai = '$id' ORDER BY orden, idpoai_actividad");
    while ($res && $a = mysqli_fetch_assoc($res)) {
        if ($a['bloque'] === 'PRIORITARIO') { $p['prioritarios'][] = $a; }
        elseif ($a['bloque'] === 'FUNCION') { $p['funciones'][] = $a; }   // técnico nacional: funciones y resultados (no tienen meta)
        else { $p['actividades'][] = $a; }
    }
    return $p;
}

// POAI vigente de una persona en una gestión (id o 0)
function poai_id_vigente($link, $idusuario, $gestion) {
    $r = poai_fila($link, "SELECT idpoai FROM poai WHERE idusuario = '" . (int)$idusuario . "' AND gestion = '" . (int)$gestion . "' AND vigente = 1");
    return $r ? (int)$r['idpoai'] : 0;
}

// Supervisión directa por defecto (coordinación): Personal Telesalud activo del departamento por nivel
function poai_supervision($link, $iddepartamento) {
    $out = [1 => 0, 2 => 0, 3 => 0];
    $res = poai_q($link, "SELECT dl.idnivel_telesalud, COUNT(DISTINCT p.idusuario) FROM personal p
        INNER JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral
        INNER JOIN establecimiento_salud es ON es.idestablecimiento_salud = dl.idestablecimiento_salud
        INNER JOIN usuarios u ON u.idusuario = p.idusuario AND u.condicion = 'ACTIVO'
        WHERE dl.idcargo_organigrama = '" . NT_CARGO_TELESALUD . "' AND es.iddepartamento = '" . (int)$iddepartamento . "' AND dl.idnivel_telesalud IN (1, 2, 3)
        GROUP BY dl.idnivel_telesalud");
    while ($res && $r = mysqli_fetch_row($res)) { $out[(int)$r[0]] = (int)$r[1]; }
    return $out;
}

// ---------------------------------------------------------------------
// PERMISOS
// ---------------------------------------------------------------------
function poai_es_admin() { return isset($_SESSION['perfil_ss']) && $_SESSION['perfil_ss'] === 'ADMINISTRADOR'; }

// ¿Puede revisar (aprobar / observar / reabrir) este POAI?
function poai_puede_revisar($link, $p, $idusuario) {
    if ((int)$p['idusuario'] === (int)$idusuario) { return false; }   // nadie aprueba su propio POAI
    $a = tm_alcance($link);
    if ($a['nivel'] === 'nacional') { return true; }
    if ($a['nivel'] !== 'departamental' || !$a['lugar'] || (string)$a['lugar']['dep'] !== (string)$p['iddepartamento']) { return false; }
    // El POAI de la Coordinación Departamental y el del Técnico Coordinación Nacional los aprueba la Coordinación Nacional
    if (poai_es_tecnico($link, $p['idnivel_telesalud'])) { return false; }
    return !(poai_es_coordinacion($link, $p['idnivel_telesalud']) && $p['tipo_coordinacion'] !== 'OPERATIVA');
}

function poai_permisos($link, $p, $idusuario) {
    $propio = (int)$p['idusuario'] === (int)$idusuario;
    $a = tm_alcance($link);
    $ver = $propio || $a['nivel'] === 'nacional'
        || ($a['nivel'] === 'departamental' && $a['lugar'] && (string)$a['lugar']['dep'] === (string)$p['iddepartamento'])
        || ($a['nivel'] === 'municipal' && isset($_SESSION['perfil_ss']) && $_SESSION['perfil_ss'] === 'ADM-MUNICIPAL'
            && (string)$a['fijos']['idmunicipio'] === (string)$p['idmunicipio']);
    $e = $p['estado'];
    $revisar = $ver && poai_puede_revisar($link, $p, $idusuario);
    return [
        'ver'      => $ver,
        'propio'   => $propio,
        'editar'   => $propio && in_array($e, ['BORRADOR', 'OBSERVADO'], true),
        'eliminar' => $propio && $e === 'BORRADOR' && empty($p['codigo']),
        'aprobar'  => $revisar && $e === 'ENVIADO',
        'observar' => $revisar && $e === 'ENVIADO',
        'reabrir'  => $revisar && $e === 'APROBADO',
        'anular'   => poai_es_admin() && $e !== 'ANULADO' && !empty($p['codigo']),
    ];
}

// ---------------------------------------------------------------------
// FORMULARIOS: protección contra envíos desde otros sitios y mensajes de una sola vez
// ---------------------------------------------------------------------
function poai_csrf() {
    if (empty($_SESSION['poai_csrf'])) { $_SESSION['poai_csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['poai_csrf'];
}
function poai_csrf_ok($t) { return !empty($_SESSION['poai_csrf']) && is_string($t) && hash_equals($_SESSION['poai_csrf'], $t); }

function poai_aviso($tipo, $texto, $lista = []) { $_SESSION['poai_aviso'] = ['tipo' => $tipo, 'texto' => $texto, 'lista' => $lista]; }
function poai_aviso_tomar() {
    $a = isset($_SESSION['poai_aviso']) ? $_SESSION['poai_aviso'] : null;
    unset($_SESSION['poai_aviso']);
    return $a;
}
function poai_aviso_html() {
    $a = poai_aviso_tomar();
    if (!$a) { return; }
    $ico = $a['tipo'] === 'ok' ? 'fa-check-circle' : ($a['tipo'] === 'info' ? 'fa-info-circle' : 'fa-exclamation-triangle');
    echo '<div class="aviso-poai ' . poai_h($a['tipo']) . ' aparece" role="' . ($a['tipo'] === 'ok' ? 'status' : 'alert') . '"><i class="fas ' . $ico . '"></i><div><b>' . poai_h($a['texto']) . '</b>';
    if (!empty($a['lista'])) { echo '<ul>'; foreach ($a['lista'] as $l) { echo '<li>' . poai_h($l) . '</li>'; } echo '</ul>'; }
    echo '</div></div>';
}

// Etiqueta del estado
function poai_estado_tag($estado) {
    global $POAI_ESTADOS;
    if ($estado === 'SIN') { return '<span class="estado-tag" style="--ec: #b7b9cc;"><i class="far fa-circle"></i>Sin POAI</span>'; }
    $e = isset($POAI_ESTADOS[$estado]) ? $POAI_ESTADOS[$estado] : [$estado, '#858796', 'fa-circle'];
    return '<span class="estado-tag" style="--ec: ' . $e[1] . ';"><i class="fas ' . $e[2] . '"></i>' . poai_h($e[0]) . '</span>';
}

// Pestañas de Telegerencia (cada usuario ve solo las suyas)
// POAI enviados que este usuario puede revisar (aprobar u observar): ['n' => cantidad, 'gestion' => la más reciente]
function poai_por_revisar($link) {
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $cache = ['n' => 0, 'gestion' => 0];
    $idu = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
    $res = poai_q($link, "SELECT idpoai, idusuario, gestion, iddepartamento, idnivel_telesalud, tipo_coordinacion FROM poai WHERE estado = 'ENVIADO'");
    while ($res && $r = mysqli_fetch_assoc($res)) {
        if (!poai_puede_revisar($link, $r, $idu)) { continue; }
        $cache['n']++; $cache['gestion'] = max($cache['gestion'], (int)$r['gestion']);
    }
    return $cache;
}

function poai_pestanas($link) {
    $a = tm_alcance($link);
    $t = ['mi' => ['Mi POAI', 'telegerencia.php?tab=mi', 'fa-file-signature']];
    $perfil = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';
    if (in_array($a['nivel'], ['nacional', 'departamental'], true) || $perfil === 'ADM-MUNICIPAL') {
        $t['equipo'] = [$a['nivel'] === 'nacional' ? 'POAI de equipos' : 'POAI de mi equipo', 'telegerencia.php?tab=equipo', 'fa-users'];
        $rev = poai_por_revisar($link);
        if ($rev['n'] > 0) { $t['equipo'][1] = 'telegerencia.php?tab=equipo&estado=ENVIADO&gestion=' . $rev['gestion']; $t['equipo'][3] = $rev['n']; }
    }
    if (poai_es_admin()) { $t['plantillas'] = ['Plantillas', 'telegerencia.php?tab=plantillas', 'fa-layer-group']; }
    // Instrumentos de supervisión (supervision.php): solo cuando base_datos/supervision.sql ya está instalado
    $rs = poai_q($link, "SHOW TABLES LIKE 'sup_supervisor'");
    if ($rs && mysqli_num_rows($rs) > 0) { $t['supervision'] = ['Supervisión', 'supervision.php', 'fa-clipboard-check']; }
    return $t;
}

function poai_nav($link, $activa) {
    echo '<nav class="nav-pildora vidrio" aria-label="Secciones de Telegerencia">';
    foreach (poai_pestanas($link) as $k => $p) {
        $num = !empty($p[3]) ? '<span class="num-revisar" title="' . (int)$p[3] . ' POAI enviado(s) por revisar">' . (int)$p[3] . '</span>' : '';
        echo '<a href="' . poai_h($p[1]) . '"' . ($k === $activa ? ' class="activo" aria-current="page"' : '') . ($num ? ' aria-label="' . poai_h($p[0]) . ': ' . (int)$p[3] . ' por revisar"' : '') . '><i class="fas ' . $p[2] . '"></i>' . poai_h($p[0]) . $num . '</a>';
    }
    echo '</nav>';
}

// ---------------------------------------------------------------------
// CREAR UN POAI A PARTIR DE LA PLANTILLA (dentro de una transacción del llamador)
// ---------------------------------------------------------------------
function poai_crear($link, $persona, $plantilla, $tipo_coordinacion) {
    global $POAI_TEXTOS, $POAI_RELACIONES_TECNICO;
    $es_coord = poai_es_coordinacion($link, $plantilla['idnivel_telesalud']);
    $es_tec = poai_es_tecnico($link, $plantilla['idnivel_telesalud']);
    $tipo = $es_coord ? ($tipo_coordinacion === 'OPERATIVA' ? 'OPERATIVA' : 'DEPARTAMENTAL') : null;
    $categoria = $tipo === 'OPERATIVA' ? 'Operativo – Administrativo' : $plantilla['categoria'];
    $cargo = $persona['cargo'] !== '' ? $persona['cargo']
        : ($tipo === 'OPERATIVA' ? 'COORDINADOR(A) OPERATIVO(A) DE TELESALUD' : ($tipo ? 'COORDINADOR(A) DEPARTAMENTAL DE TELESALUD' : 'MÉDICO TELESALUD'));
    $superior = ($es_coord && $tipo !== 'OPERATIVA') || $es_tec ? 'Coordinador(a) del Programa Nacional de Telesalud' : 'Coordinador(a) Departamental de Telesalud';
    if ($es_tec && $persona['cargo'] === '') { $cargo = 'TÉCNICO DEL PROGRAMA NACIONAL DE TELESALUD'; }
    $sup = $es_coord ? poai_supervision($link, $persona['iddepartamento']) : null;
    $token = bin2hex(random_bytes(16));
    $ahora = date('Y-m-d H:i:s');

    $campos = ['idpoai_plantilla' => (int)$plantilla['idpoai_plantilla'], 'gestion' => (int)$plantilla['gestion'], 'idnivel_telesalud' => (int)$plantilla['idnivel_telesalud'],
        'tipo_coordinacion' => $tipo, 'idusuario' => (int)$persona['idusuario'], 'iddepartamento' => (int)$persona['iddepartamento'],
        'idmunicipio' => (int)$persona['idmunicipio'], 'idestablecimiento_salud' => (int)$persona['idestablecimiento_salud'], 'estado' => 'BORRADOR', 'token' => $token,
        'nombre_ocupante' => $persona['nombre_completo'], 'titulo_cargo' => $cargo, 'lugar_trabajo' => $persona['lugar'],
        'codigo_funcionario' => '', 'item' => $persona['item'], 'categoria' => $categoria,
        'nivel_atencion' => $persona['nivel_atencion'] !== '' ? $persona['nivel_atencion'] : $plantilla['nivel_atencion'], 'inmediato_superior' => $superior,
        'sup_tele3' => $sup ? $sup[3] : null, 'sup_tele2' => $sup ? $sup[2] : null, 'sup_tele1' => $sup ? $sup[1] : null,
        'pesos' => $plantilla['pesos'], 'meta_reconsultas' => $es_tec || $plantilla['meta_reconsultas'] === null ? null : (int)$plantilla['meta_reconsultas'],
        'fecha_inicio_ejecucion' => $plantilla['fecha_inicio_ejecucion'], 'fecha_creacion' => $ahora];
    foreach ($POAI_TEXTOS as $t) { $campos[$t] = $plantilla[$t]; }
    if ($es_tec) {
        // Técnico nacional: unidad organizacional (en lugar del establecimiento), componente/área y relaciones sugeridas
        $campos['lugar_trabajo'] = 'Programa Nacional de Telesalud';
        $campos['componente_area'] = '';
        $campos['relaciones_intra'] = $POAI_RELACIONES_TECNICO['intra'];
        $campos['relaciones_inter'] = $POAI_RELACIONES_TECNICO['inter'];
    }

    $cols = array_keys($campos);
    $st = mysqli_prepare($link, 'INSERT INTO poai (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')');
    $vals = array_values($campos);
    mysqli_stmt_bind_param($st, str_repeat('s', count($vals)), ...$vals);
    mysqli_stmt_execute($st);
    $id = (int)mysqli_insert_id($link);

    // Actividades de la plantilla con la meta de ejemplo ya repartida en los meses
    $sql = 'INSERT INTO poai_actividad (idpoai, bloque, componente, actividad, resultado, ponderacion, periodicidad, meta_texto, fuente, indicador, meta_anual, meta_periodo, orden';
    for ($m = 1; $m <= 12; $m++) { $sql .= sprintf(', meta_%02d', $m); }
    $sql .= ') VALUES (' . implode(', ', array_fill(0, 25, '?')) . ')';
    $st = mysqli_prepare($link, $sql);
    foreach ($plantilla['actividades'] as $a) {
        $dist = $a['bloque'] === 'ACTIVIDAD' ? poai_cronograma($a['meta_periodo'], $a['periodicidad'], []) : array_fill(1, 12, 0);
        $anual = $a['bloque'] === 'ACTIVIDAD' ? array_sum($dist) : (int)$a['meta_anual'];
        $res_txt = isset($a['resultado']) ? $a['resultado'] : null;
        $v = [$id, $a['bloque'], $a['componente'], $a['actividad'], $res_txt, $a['ponderacion'], $a['periodicidad'], $a['meta_texto'], $a['fuente'], $a['indicador'], $anual, (int)$a['meta_periodo'], (int)$a['orden']];
        for ($m = 1; $m <= 12; $m++) { $v[] = $dist[$m]; }
        mysqli_stmt_bind_param($st, 'issssissssiii' . str_repeat('i', 12), ...$v);
        mysqli_stmt_execute($st);
    }
    return $id;
}

// ---------------------------------------------------------------------
// ESTILOS PROPIOS (además de tm_estilos): contenido centrado y piezas del POAI
// ---------------------------------------------------------------------
function poai_estilos() { ?>
    <style>
        /* Contenido centrado: ancho máximo en pantallas grandes, todo el ancho en pantallas chicas */
        .px.centrado { max-width: 1200px; margin-left: auto; margin-right: auto; }
        .px .encabezado .nav-pildora { align-self: flex-end; }
        .px .estado-tag { display: inline-flex; align-items: center; gap: 6px; padding: 3px 11px; border-radius: 999px; font-size: 12px; font-weight: 500; white-space: nowrap;
            background: color-mix(in srgb, var(--ec) 16%, white); color: color-mix(in srgb, var(--ec) 70%, black); border: 1px solid color-mix(in srgb, var(--ec) 35%, white); }
        .px .nav-pildora a { position: relative; }
        .px .num-revisar { position: absolute; top: -7px; right: -6px; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; background: #e74a3b; color: #fff;
            font-size: 11px; font-weight: 700; line-height: 20px; text-align: center; box-shadow: 0 0 0 2px #fff; animation: pxLatido 2s ease-in-out infinite; }
        @keyframes pxLatido { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.12); } }
        @media (prefers-reduced-motion: reduce) { .px .num-revisar { animation: none; } }
        .px .aviso-poai { display: flex; gap: 12px; align-items: flex-start; padding: 13px 18px; border-radius: 16px; margin-bottom: var(--gap); font-size: 13.5px; }
        .px .aviso-poai i { font-size: 18px; margin-top: 1px; }
        .px .aviso-poai ul { margin: 6px 0 0; padding-left: 18px; }
        .px .aviso-poai.ok { background: rgba(var(--ok-rgb), .12); color: #13855c; border: 1px solid rgba(var(--ok-rgb), .3); }
        .px .aviso-poai.error { background: rgba(var(--err-rgb), .09); color: var(--err-osc); border: 1px solid rgba(var(--err-rgb), .28); }
        .px .aviso-poai.info { background: rgba(var(--acc-rgb), .1); color: #1d6f7c; border: 1px solid rgba(var(--acc-rgb), .3); }
        .px .btn-p { display: inline-flex; align-items: center; gap: 7px; padding: 8px 16px; border-radius: 999px; font-size: 13px; font-weight: 500; border: 1px solid transparent;
            background: rgba(var(--p-rgb), .1); color: var(--p-osc); text-decoration: none; cursor: pointer; font-family: inherit; transition: background var(--t), box-shadow var(--t); white-space: nowrap; }
        .px .btn-p:hover { background: rgba(var(--p-rgb), .18); color: var(--p-osc); text-decoration: none; }
        .px .btn-p.primario { background: var(--p); color: #fff; box-shadow: 0 6px 16px -8px rgba(var(--p-rgb), .8); }
        .px .btn-p.primario:hover { background: var(--p-osc); color: #fff; }
        .px .btn-p.ok { background: var(--ok); color: #fff; }
        .px .btn-p.ok:hover { background: #17a673; color: #fff; }
        .px .btn-p.aviso { background: rgba(var(--warn-rgb), .2); color: #8a6100; }
        .px .btn-p.peligro { background: rgba(var(--err-rgb), .1); color: var(--err-osc); }
        .px .btn-p.peligro:hover { background: rgba(var(--err-rgb), .18); }
        .px .btn-p.chico { padding: 5px 11px; font-size: 12px; }
        .px .btn-p:disabled { opacity: .5; cursor: not-allowed; }
        .px .datos-persona { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px 22px; }
        .px .datos-persona .etq { display: block; margin-bottom: 2px; }
        .px .datos-persona b { font-weight: 500; font-size: 13.5px; }
        .px .tabla-poai { width: 100%; font-size: 13px; border-collapse: collapse; }
        .px .tabla-poai th { font-size: 11.5px; font-weight: 500; color: var(--n-700); text-transform: uppercase; padding: 7px 8px; border-bottom: 1px solid var(--borde); white-space: nowrap; }
        .px .tabla-poai td { padding: 8px; border-bottom: 1px dashed rgba(var(--p-rgb), .14); vertical-align: middle; }
        .px .codigo-poai { font-weight: 500; color: var(--p); white-space: nowrap; }
        .px .sub-celda { display: block; font-size: 11.5px; color: var(--n-700); }
        .px .acciones { display: flex; flex-wrap: wrap; gap: 6px; }
        .px .form-poai label { font-size: 12px; font-weight: 500; color: var(--n-700); margin: 0 0 4px 4px; display: block; }
        .px .form-poai input[type=text], .px .form-poai input[type=number], .px .form-poai select, .px .form-poai textarea {
            width: 100%; border: 1px solid rgba(var(--p-rgb), .38); border-radius: 12px; padding: 8px 12px; font-family: inherit; font-size: 13px; color: var(--n-900);
            background: rgba(255, 255, 255, .9); outline: none; transition: border-color var(--t), box-shadow var(--t); }
        .px .form-poai textarea { min-height: 90px; resize: vertical; line-height: 1.45; }
        .px .form-poai input:focus, .px .form-poai select:focus, .px .form-poai textarea:focus { border-color: var(--p); box-shadow: 0 0 0 3px rgba(var(--p-rgb), .15); }
        .px .form-poai input[readonly] { background: rgba(var(--p-rgb), .06); color: var(--n-700); }
        .px .form-poai .ayuda { font-size: 11.5px; color: var(--n-700); margin: 4px 0 0 4px; }
        .px .rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; }
        .px .rejilla .ancho { grid-column: 1 / -1; }
        @media (max-width: 767.98px) { .px .rejilla { grid-template-columns: minmax(0, 1fr); } }
        .px .modal-poai { position: fixed; inset: 0; z-index: 1050; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(24, 52, 133, .25); backdrop-filter: blur(4px); }
        .px .modal-poai.abierto { display: flex; }
        .px .modal-poai .caja { width: 100%; max-width: 480px; padding: 24px; }
        .px .modal-poai h3 { font-size: 18px; font-weight: 500; margin: 0 0 6px; color: var(--p-osc); }
        .px .modal-poai p { font-size: 13px; color: var(--n-700); }
    </style>
<?php }

} // function_exists

// Escalas de calificación desde la tabla escala_calificacion (si existe)
require_once __DIR__ . '/inc_escala.php';
escala_aplicar(isset($link) ? $link : null);
