<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
include("inc_poai_avance.php");
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php

// =========================================================================
// TELEGERENCIA: POAI del Personal de Telesalud
//   Pestañas según el perfil: Mi POAI · POAI de mi equipo (coordinación / ADM-MUNICIPAL) · Plantillas (ADMINISTRADOR)
//   El buscador de arriba es el mismo en todas las pestañas y respeta el alcance de la Central de Telesalud.
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$perfil_ss = (string)$_SESSION['perfil_ss'];
$gestion_pie = date('Y');
$alc = tm_alcance($link);
if (in_array($alc['nivel'], ['sin_acceso', 'sin_datos'], true)) { tm_pantalla_sin_alcance($alc['nivel']); }
$h = 'poai_h';

if (!poai_disponible($link)) { ?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Telegerencia</title></head>
<body style="font-family: sans-serif; padding: 40px;"><h2>Telegerencia aún no está instalada</h2>
<p>Falta ejecutar en la base de datos <b>base_datos/nivel_telesalud.sql</b> y <b>base_datos/poai.sql</b>.</p>
<p><a href="../administrar_sistema/inicio.php">Volver al inicio</a></p></body></html>
<?php exit; }

$pestanas = poai_pestanas($link);
$tab = isset($_GET['tab']) && isset($pestanas[$_GET['tab']]) ? $_GET['tab'] : (isset($pestanas['equipo']) ? 'equipo' : 'mi');
if ($tab === 'supervision') { header('Location: supervision.php'); exit; }   // la Supervisión tiene su propia página
$pagina = 'telegerencia.php';

// --- Gestión: la de las plantillas abiertas o la del año ---
$abiertas = poai_plantillas_abiertas($link);
$gestiones = poai_gestiones($link);
$gestion_def = $abiertas ? (int)reset($abiertas)['gestion'] : (int)date('Y');
if (!in_array($gestion_def, $gestiones, true)) { $gestiones[] = $gestion_def; rsort($gestiones); }
$gestion = isset($_GET['gestion']) && in_array((int)$_GET['gestion'], $gestiones, true) ? (int)$_GET['gestion'] : $gestion_def;

// --- Ámbito de la lista del equipo: nacional libre; coordinación departamental fija su departamento; ADM-MUNICIPAL su municipio ---
$fijos = [];
if ($alc['nivel'] === 'departamental') { $fijos = ['iddepartamento' => (string)$alc['lugar']['dep']]; }
elseif ($alc['nivel'] === 'municipal') { $fijos = $alc['fijos']; }
$es_fijo = function ($k) use ($fijos) { return isset($fijos[$k]); };
$bloqueo = function ($k) use ($es_fijo) { return $es_fijo($k) ? ' readonly aria-readonly="true" title="Fijado según su lugar de trabajo"' : ''; };
$candado = function ($k) use ($es_fijo) { return $es_fijo($k) ? ' <i class="fas fa-lock" style="font-size: 9px; opacity: .7;" aria-hidden="true"></i>' : ''; };

$g = function ($k) { return isset($_GET[$k]) ? trim((string)$_GET[$k]) : ''; };
$f = ['iddepartamento' => $g('iddepartamento'), 'idmunicipio' => $g('idmunicipio'), 'idestablecimiento' => $g('idestablecimiento'), 'idusuario_medico' => $g('idusuario_medico')];
foreach ($fijos as $k => $v) { $f[$k] = $v; }
$f_codigo = mb_strtoupper($g('codigo'));
$f_estado = $g('estado');
if ($f_estado !== '' && $f_estado !== 'SIN' && !isset($POAI_ESTADOS[$f_estado])) { $f_estado = ''; }
$con_equipo = isset($pestanas['equipo']);

// --- Catálogos de lugar (recortados al ámbito) ---
$esc = function ($v) use ($link) { return mysqli_real_escape_string($link, (string)$v); };
$deptos = []; $munis = []; $eess = [];
$res = poai_q($link, "SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento != '10'" . ($es_fijo('iddepartamento') ? " AND iddepartamento = '" . $esc($fijos['iddepartamento']) . "'" : '') . " ORDER BY departamento");
while ($res && $r = mysqli_fetch_row($res)) { $deptos[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1]))]; }
$wm = $es_fijo('idmunicipio') ? " WHERE idmunicipio = '" . $esc($fijos['idmunicipio']) . "'" : ($es_fijo('iddepartamento') ? " WHERE iddepartamento = '" . $esc($fijos['iddepartamento']) . "'" : '');
$res = poai_q($link, "SELECT idmunicipio, municipio, iddepartamento FROM municipios$wm ORDER BY municipio");
while ($res && $r = mysqli_fetch_row($res)) { $munis[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1])), 'idDepto' => $r[2]]; }
$res = poai_q($link, "SELECT idestablecimiento_salud, establecimiento_salud, idmunicipio FROM establecimiento_salud$wm ORDER BY establecimiento_salud");
while ($res && $r = mysqli_fetch_row($res)) { $eess[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1])), 'idMuni' => $r[2]]; }

// =========================================================================
// LISTA DEL EQUIPO: POAI de la gestión + Personal Telesalud activo sin POAI
// =========================================================================
$filas = []; $medicos = []; $conteo = array_fill_keys(array_merge(array_keys($POAI_ESTADOS), ['SIN']), 0);
if ($tab === 'equipo') {
    $w_poai = ''; $w_per = '';
    foreach (['iddepartamento' => 'iddepartamento', 'idmunicipio' => 'idmunicipio', 'idestablecimiento' => 'idestablecimiento_salud'] as $k => $col) {
        if ($f[$k] !== '') { $w_poai .= " AND p.$col = '" . $esc($f[$k]) . "'"; $w_per .= " AND es.$col = '" . $esc($f[$k]) . "'"; }
    }
    // Sin pestaña de equipo (PERSONAL): solo sus propios POAI
    if (!$con_equipo) { $w_poai .= " AND p.idusuario = '$idusuario_ss'"; $w_per = " AND 1 = 0"; }
    $con_poai = [];
    $res = poai_q($link, "SELECT p.idpoai, p.idusuario, p.estado, p.codigo, p.vigente, p.pesos, p.gestion, p.avance_auto_fecha, p.idnivel_telesalud, p.tipo_coordinacion, p.iddepartamento, p.idmunicipio,
            p.idestablecimiento_salud, p.fecha_creacion, p.fecha_envio, p.fecha_aprobacion, p.motivo_observacion,
            TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS persona, es.establecimiento_salud, m.municipio, d.departamento
        FROM poai p INNER JOIN usuarios u ON u.idusuario = p.idusuario INNER JOIN nombre n ON n.idnombre = u.idnombre
        LEFT JOIN establecimiento_salud es ON es.idestablecimiento_salud = p.idestablecimiento_salud
        LEFT JOIN municipios m ON m.idmunicipio = p.idmunicipio LEFT JOIN departamento d ON d.iddepartamento = p.iddepartamento
        WHERE p.gestion = '$gestion' $w_poai ORDER BY n.nombre, n.paterno, n.materno, p.idpoai DESC");
    while ($res && $r = mysqli_fetch_assoc($res)) {
        $r['persona'] = mb_strtoupper($r['persona']);
        $filas[] = $r;
        if ((int)$r['vigente'] === 1) { $con_poai[(int)$r['idusuario']] = true; }
    }
    $res = poai_q($link, "SELECT u.idusuario, TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS persona, dl.idnivel_telesalud,
            es.iddepartamento, es.idmunicipio, es.idestablecimiento_salud, es.establecimiento_salud, m.municipio, d.departamento
        FROM personal p INNER JOIN (SELECT MAX(idpersonal) AS id FROM personal GROUP BY idusuario) ult ON ult.id = p.idpersonal
        INNER JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral
        INNER JOIN establecimiento_salud es ON es.idestablecimiento_salud = dl.idestablecimiento_salud
        INNER JOIN usuarios u ON u.idusuario = p.idusuario AND u.condicion = 'ACTIVO' INNER JOIN nombre n ON n.idnombre = u.idnombre
        LEFT JOIN municipios m ON m.idmunicipio = es.idmunicipio LEFT JOIN departamento d ON d.iddepartamento = es.iddepartamento
        WHERE dl.idcargo_organigrama = '" . NT_CARGO_TELESALUD . "' $w_per ORDER BY n.nombre, n.paterno, n.materno");
    while ($res && $r = mysqli_fetch_assoc($res)) {
        if (isset($con_poai[(int)$r['idusuario']])) { continue; }
        $r['persona'] = mb_strtoupper($r['persona']);
        $r['estado'] = 'SIN'; $r['idpoai'] = 0; $r['codigo'] = ''; $r['tipo_coordinacion'] = null;
        $filas[] = $r;
    }
    // Textos del cargo adaptados por la persona (aviso para quien revisa)
    $ids_tx = array_filter(array_map(function ($r) { return (int)$r['idpoai']; }, $filas));
    if ($ids_tx) {
        $tx = [];
        $res = poai_q($link, "SELECT idpoai, idpoai_plantilla, idnivel_telesalud, razon_ser, disposiciones, funciones_generales, funciones_especificas, cualidades, prioritarios_nota FROM poai WHERE idpoai IN (" . implode(',', $ids_tx) . ")");
        while ($res && $x = mysqli_fetch_assoc($res)) { $tx[(int)$x['idpoai']] = poai_textos_modificados($link, $x); }
        foreach ($filas as $i => $r) { $filas[$i]['tx_mod'] = isset($tx[(int)$r['idpoai']]) ? $tx[(int)$r['idpoai']] : []; }
    }
    // Médicos del buscador (de toda la lista del lugar) y conteo por estado antes de filtrar por estado
    foreach ($filas as $r) {
        $medicos[(int)$r['idusuario']] = ['id' => (string)$r['idusuario'], 'nombre' => $r['persona']];
    }
    uasort($medicos, function ($a, $b) { return strcmp($a['nombre'], $b['nombre']); });
    $medicos = array_values($medicos);
    $filas = array_values(array_filter($filas, function ($r) use ($f, $f_codigo) {
        if ($f['idusuario_medico'] !== '' && (string)$r['idusuario'] !== $f['idusuario_medico']) { return false; }
        if ($f_codigo !== '' && strpos(mb_strtoupper((string)$r['codigo']), $f_codigo) === false) { return false; }
        return true;
    }));
    foreach ($filas as $r) { $conteo[$r['estado']]++; }
    if ($f_estado !== '') { $filas = array_values(array_filter($filas, function ($r) use ($f_estado) { return $r['estado'] === $f_estado; })); }
    usort($filas, function ($a, $b) { return strcmp($a['persona'], $b['persona']) ?: ((int)$b['idpoai'] - (int)$a['idpoai']); });
    // Evaluación de los POAI aprobados (con el avance guardado; cada POAI se actualiza al abrir su Avance)
    $aprob = []; foreach ($filas as $r) { if ($r['estado'] === 'APROBADO') { $aprob[(int)$r['idpoai']] = []; } }
    if ($aprob) {
        $aprob_prio = array_fill_keys(array_keys($aprob), []);
        $res = poai_q($link, "SELECT * FROM poai_actividad WHERE bloque IN ('ACTIVIDAD', 'PRIORITARIO') AND idpoai IN (" . implode(',', array_keys($aprob)) . ") ORDER BY orden");
        while ($res && $a = mysqli_fetch_assoc($res)) { if ($a['bloque'] === 'PRIORITARIO') { $aprob_prio[(int)$a['idpoai']][] = $a; } else { $aprob[(int)$a['idpoai']][] = $a; } }
        foreach ($filas as $i => $r) {
            if ($r['estado'] !== 'APROBADO') { continue; }
            $he = poai_meses_contables((int)$r['gestion']) - ((int)$r['gestion'] === (int)date('Y') ? 1 : 0);
            $filas[$i]['eval'] = $he > 0 ? poai_evaluacion($r, $aprob[(int)$r['idpoai']], $he) : null;
            $filas[$i]['pend'] = poai_seg_pendientes($r, $aprob[(int)$r['idpoai']]);
            $filas[$i]['prio'] = $he > 0 ? poai_prioritarios_eval($aprob_prio[(int)$r['idpoai']], $he) : null;
        }
    }
}

// Nivel visible en la lista
$etq_nivel = function ($r) use ($link) {
    if ($r['estado'] !== 'SIN' && $r['tipo_coordinacion'] === 'OPERATIVA') { return 'COORD. OPERATIVA'; }
    $s = poai_nivel_sigla($link, $r['idnivel_telesalud']);
    return $s !== '' ? $s : 'Sin nivel';
};

// =========================================================================
// MI POAI
// =========================================================================
$yo = poai_persona($link, $idusuario_ss);
$mi_vigente = $yo ? poai_id_vigente($link, $idusuario_ss, $gestion) : 0;
$mi_poai = $mi_vigente ? poai_leer($link, $mi_vigente) : null;
$mis = [];
$res = poai_q($link, "SELECT p.idpoai, p.gestion, p.estado, p.codigo, p.vigente, p.idnivel_telesalud, p.tipo_coordinacion, p.fecha_creacion, p.fecha_envio, p.fecha_aprobacion, p.motivo_observacion
    FROM poai p WHERE p.idusuario = '$idusuario_ss' ORDER BY p.gestion DESC, p.idpoai DESC");
while ($res && $r = mysqli_fetch_assoc($res)) { $mis[] = $r; }
// Plantilla que le corresponde para elaborar el POAI de la gestión elegida
$mi_plantillas = [];
if ($yo && $yo['es_telesalud'] && !$mi_vigente) {
    foreach ($abiertas as $idn => $pl) { if ((int)$pl['gestion'] === $gestion) { $mi_plantillas[$idn] = $pl; } }
    // El POAI del Técnico Coordinación Nacional solo se ofrece en redes de COORDINACIÓN
    $mi_plantillas = poai_plantillas_para($link, $yo, $mi_plantillas);
}
$niveles = nt_niveles($link);

// =========================================================================
// PLANTILLAS (ADMINISTRADOR)
// =========================================================================
$plantillas = [];
if ($tab === 'plantillas') {
    $res = poai_q($link, "SELECT pl.*, (SELECT COUNT(*) FROM poai_plantilla_actividad a WHERE a.idpoai_plantilla = pl.idpoai_plantilla) AS n_act,
            (SELECT COUNT(*) FROM poai p WHERE p.idpoai_plantilla = pl.idpoai_plantilla) AS n_poai
        FROM poai_plantilla pl ORDER BY pl.gestion DESC, pl.idnivel_telesalud");
    while ($res && $r = mysqli_fetch_assoc($res)) { $plantillas[(int)$r['gestion']][] = $r; }
}

$fecha = function ($f) { return $f ? date('d/m/Y', strtotime($f)) : ''; };
$csrf = poai_csrf();
$accion_buscar = $con_equipo ? 'equipo' : 'mi';
$buscar_nombre = function ($lista, $id) { foreach ($lista as $it) { if ((string)$it['id'] === (string)$id) { return $it['nombre']; } } return $id; };
$url_sin = function ($claves) use ($pagina, $tab) { $q = $_GET; $q['tab'] = $tab; foreach ($claves as $c) { unset($q[$c]); } return $pagina . '?' . http_build_query($q); };
$chips = [];
if ($f['iddepartamento'] !== '') { $chips[] = ['fa-map', $buscar_nombre($deptos, $f['iddepartamento']), $es_fijo('iddepartamento') ? '' : $url_sin(['iddepartamento', 'idmunicipio', 'idestablecimiento'])]; }
if ($f['idmunicipio'] !== '') { $chips[] = ['fa-map-marker-alt', $buscar_nombre($munis, $f['idmunicipio']), $es_fijo('idmunicipio') ? '' : $url_sin(['idmunicipio', 'idestablecimiento'])]; }
if ($f['idestablecimiento'] !== '') { $chips[] = ['fa-hospital', $buscar_nombre($eess, $f['idestablecimiento']), $url_sin(['idestablecimiento'])]; }
if ($f['idusuario_medico'] !== '') { $chips[] = ['fa-user-md', $buscar_nombre($medicos, $f['idusuario_medico']), $url_sin(['idusuario_medico'])]; }
if ($f_codigo !== '') { $chips[] = ['fa-barcode', $f_codigo, $url_sin(['codigo'])]; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Telegerencia</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); ?>
    <style>.px .nota-lista { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; } .px .nota-lista.bien { background: rgba(28, 200, 138, .18); color: #13855c; } .px .nota-lista.medio { background: rgba(246, 194, 62, .25); color: #8a6100; } .px .nota-lista.bajo { background: rgba(231, 74, 59, .15); color: #b8392d; }
        .px .prio-lista { display: block; margin-top: 4px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
        .px .prio-lista.bien { color: #13855c; } .px .prio-lista.medio { color: #8a6100; } .px .prio-lista.bajo { color: #b8392d; }
        .px .sin-actualizar { display: block; margin-top: 4px; font-size: 11.5px; font-weight: 600; color: #b8392d; white-space: nowrap; }
        .px .pend-mi { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 12px; padding: 10px 14px; border-radius: 12px; background: rgba(231, 74, 59, .08); border: 1px solid rgba(231, 74, 59, .3); color: #b8392d; font-size: 13px; }
        .px .pend-mi a { padding: 3px 11px; border-radius: 999px; background: #fff; border: 1px solid rgba(231, 74, 59, .4); color: #b8392d; font-size: 12px; font-weight: 600; text-decoration: none; }
        .px .pend-mi a:hover { background: #e74a3b; color: #fff; }</style>
    <style>
        .px .filtros select, .px .filtros input.txt { height: 38px; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--borde); background: rgba(255, 255, 255, .85);
            font-family: inherit; font-size: 13px; color: var(--n-900); outline: none; }
        .px .filtros input.txt { width: 190px; text-transform: uppercase; }
        .px .filtros select:focus, .px .filtros input.txt:focus { border-color: var(--p); box-shadow: 0 0 0 3px rgba(var(--p-rgb), .15); }
        .px .filtros .btn-buscar { height: 38px; border-radius: 999px; padding: 0 18px; font-size: 13px; font-weight: 500; border: 0; background: var(--p); color: #fff; cursor: pointer; }
        .px .resumen-estados { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: var(--gap); }
        .px .resumen-estados a { display: flex; flex-direction: column; gap: 2px; min-width: 120px; padding: 12px 16px; text-decoration: none; color: var(--n-900); border-left: 4px solid var(--ec); }
        .px .resumen-estados a b { font-size: 26px; font-weight: 300; line-height: 1; }
        .px .resumen-estados a.activo { box-shadow: 0 0 0 2px var(--ec), var(--sombra); }
        .px .mi-card { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .mi-card h2 { font-size: 18px; font-weight: 500; margin: 0 0 14px; color: var(--p-osc); }
        .px .poai-actual { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between; padding: 16px 18px; border-radius: 16px; background: rgba(var(--p-rgb), .05); border: 1px dashed var(--borde); }
        .px .poai-actual .cod { font-size: 20px; font-weight: 500; color: var(--p-osc); }
        .px .motivo { margin-top: 10px; padding: 10px 14px; border-radius: 12px; background: rgba(var(--warn-rgb), .14); color: #7a5600; font-size: 13px; }
        .px .tabla-wrap { overflow-x: auto; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <?php tm_cargador('Cargando Telegerencia'); ?>

                <div class="encabezado aparece">
                    <div>
                        <h1>Telegerencia</h1>
                        <div class="meta">
                            <span><i class="fas fa-file-signature mr-1"></i>Programación Operativa Anual Individual (POAI)</span>
                            <span><i class="far fa-calendar-alt mr-1"></i>Gestión <?php echo $gestion; ?></span>
                        </div>
                    </div>
                    <?php poai_nav($link, $tab); ?>
                </div>

                <?php poai_aviso_html(); ?>

                <!-- ===================== BUSCADOR (igual en todas las pestañas) ===================== -->
                <div class="barra-filtros filtros vidrio aparece">
                    <form id="form-filtros" method="GET" action="<?php echo $pagina; ?>">
                        <input type="hidden" name="tab" value="<?php echo $h($tab === 'plantillas' ? $accion_buscar : $tab); ?>">
                        <div class="filtros-dropdowns">
                            <div>
                                <label for="f-gestion">Gestión</label>
                                <select id="f-gestion" name="gestion" onchange="this.form.submit();">
                                    <?php foreach ($gestiones as $ge) { ?><option value="<?php echo $ge; ?>"<?php echo $ge === $gestion ? ' selected' : ''; ?>><?php echo $ge; ?></option><?php } ?>
                                </select>
                            </div>
                            <?php if ($con_equipo) { ?>
                            <div>
                                <label>Departamento<?php echo $candado('iddepartamento'); ?></label>
                                <input list="dl-deptos" id="inp-depto" placeholder="- TODOS -" autocomplete="off"<?php echo $bloqueo('iddepartamento'); ?>>
                                <input type="hidden" id="val-iddepartamento" name="iddepartamento" value="<?php echo $h($f['iddepartamento']); ?>">
                                <datalist id="dl-deptos"></datalist>
                            </div>
                            <div>
                                <label>Municipio<?php echo $candado('idmunicipio'); ?></label>
                                <input list="dl-munis" id="inp-muni" placeholder="- TODOS -" autocomplete="off"<?php echo $bloqueo('idmunicipio'); ?>>
                                <input type="hidden" id="val-idmunicipio" name="idmunicipio" value="<?php echo $h($f['idmunicipio']); ?>">
                                <datalist id="dl-munis"></datalist>
                            </div>
                            <div>
                                <label>Establecimiento</label>
                                <input list="dl-ests" id="inp-est" placeholder="- TODOS -" autocomplete="off">
                                <input type="hidden" id="val-idestablecimiento" name="idestablecimiento" value="<?php echo $h($f['idestablecimiento']); ?>">
                                <datalist id="dl-ests"></datalist>
                            </div>
                            <div>
                                <label>Médico</label>
                                <input list="dl-meds" id="inp-med" placeholder="- TODOS -" autocomplete="off">
                                <input type="hidden" id="val-idusuario_medico" name="idusuario_medico" value="<?php echo $h($f['idusuario_medico']); ?>">
                                <datalist id="dl-meds"></datalist>
                            </div>
                            <?php } ?>
                            <div>
                                <label for="f-estado">Estado</label>
                                <select id="f-estado" name="estado" onchange="this.form.submit();">
                                    <option value="">- TODOS -</option>
                                    <?php foreach ($POAI_ESTADOS as $k => $e) { ?><option value="<?php echo $k; ?>"<?php echo $f_estado === $k ? ' selected' : ''; ?>><?php echo $h($e[0]); ?></option><?php } ?>
                                    <?php if ($con_equipo) { ?><option value="SIN"<?php echo $f_estado === 'SIN' ? ' selected' : ''; ?>>Sin POAI</option><?php } ?>
                                </select>
                            </div>
                            <div>
                                <label for="f-codigo">Código POAI</label>
                                <input class="txt" id="f-codigo" type="text" name="codigo" value="<?php echo $h($f_codigo); ?>" placeholder="MSYD/POAI-…" autocomplete="off">
                            </div>
                            <div>
                                <button type="submit" class="btn-buscar"><i class="fas fa-search mr-1"></i> Buscar</button>
                            </div>
                            <div>
                                <button type="button" class="btn-limpiar" onclick="window.location.href='<?php echo $pagina; ?>?tab=<?php echo $h($tab); ?>'"><i class="fas fa-eraser mr-1"></i> Limpiar</button>
                            </div>
                        </div>
                        <?php if ($chips) { ?>
                        <div class="chips">
                            <span class="etq"><i class="fas fa-filter mr-1"></i> Buscando en:</span>
                            <?php foreach ($chips as $chip) { ?>
                                <span class="chip"><i class="fas <?php echo $chip[0]; ?>"></i> <?php echo $h($chip[1]); ?><?php if ($chip[2] !== '') { ?><a href="<?php echo $h($chip[2]); ?>" title="Quitar filtro" aria-label="Quitar filtro <?php echo $h($chip[1]); ?>"><i class="fas fa-times"></i></a><?php } else { ?><i class="fas fa-lock ml-1" style="font-size: 10px; opacity: .6;" title="Fijado según su lugar de trabajo"></i><?php } ?></span>
                            <?php } ?>
                        </div>
                        <?php } ?>
                    </form>
                </div>

<?php if ($tab === 'mi') { ?>
                <!-- ===================== MI POAI ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-user-md mr-2"></i>Mis datos</h2>
                    <?php if (!$yo) { ?>
                        <div class="vacio">No se encontraron sus datos de personal.</div>
                    <?php } else { ?>
                    <div class="datos-persona">
                        <div><span class="etq">Nombre</span><b><?php echo $h($yo['nombre_completo']); ?></b></div>
                        <?php if ($yo['es_telesalud']) { ?>
                        <div><span class="etq">Cargo</span><b><?php echo $h($yo['cargo'] !== '' ? $yo['cargo'] : '—'); ?></b></div>
                        <?php } else { ?>
                        <div><span class="etq">Cargo</span><b class="text-danger"><i class="fas fa-user-times mr-1"></i>Usted no es médico Telesalud</b></div>
                        <?php } ?>
                        <div><span class="etq">Nivel de Telesalud</span><b><?php echo $h(!$yo['es_telesalud'] ? 'No corresponde' : ($yo['idnivel_telesalud'] && isset($niveles[(int)$yo['idnivel_telesalud']]) ? $niveles[(int)$yo['idnivel_telesalud']]['nombre'] : 'Sin asignar')); ?></b></div>
                        <div><span class="etq">Lugar de trabajo</span><b><?php echo $h($yo['lugar'] !== '' ? $yo['lugar'] : '—'); ?></b></div>
                        <div><span class="etq">Sello</span><b><?php echo $yo['url_sello'] ? '<i class="fas fa-check text-success"></i> Cargado' : 'Sin sello (opcional)'; ?></b></div>
                    </div>
                    <?php } ?>
                </div>

                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-file-signature mr-2"></i>POAI de la gestión <?php echo $gestion; ?></h2>
                    <?php if ($mi_poai) { $pm = poai_permisos($link, $mi_poai, $idusuario_ss); ?>
                        <div class="poai-actual">
                            <div>
                                <div class="cod"><?php echo $mi_poai['codigo'] ? $h($mi_poai['codigo']) : 'BORRADOR — sin código'; ?></div>
                                <div class="sub-card"><?php echo $h(poai_titulo_doc($mi_poai)); ?> · creado el <?php echo $fecha($mi_poai['fecha_creacion']); ?>
                                    <?php echo $mi_poai['fecha_envio'] ? ' · enviado el ' . $fecha($mi_poai['fecha_envio']) : ''; ?>
                                    <?php echo $mi_poai['fecha_aprobacion'] ? ' · aprobado el ' . $fecha($mi_poai['fecha_aprobacion']) : ''; ?></div>
                                <div class="mt-2"><?php echo poai_estado_tag($mi_poai['estado']); ?>
                                <?php if ($mi_poai['estado'] === 'APROBADO') { $he = poai_meses_contables((int)$mi_poai['gestion']) - ((int)$mi_poai['gestion'] === (int)date('Y') ? 1 : 0);
                                    $ev = $he > 0 ? poai_evaluacion($mi_poai, $mi_poai['actividades'], $he) : null;
                                    if ($ev && $ev['nota'] !== null) { ?><span class="nota-lista <?php echo $ev['escala'][1]; ?> ml-2" title="Nota del POAI al último mes cerrado"><?php echo str_replace('.', ',', (string)$ev['nota']); ?>% · <?php echo $h($ev['escala'][0]); ?></span><?php }
                                    $mi_pr = $he > 0 ? poai_prioritarios_eval($mi_poai['prioritarios'], $he) : null;
                                    if ($mi_pr && $mi_pr['con_meta']) { ?><span class="sub-card ml-2" title="Indicador complementario: no entra en la nota">Grupos prioritarios: <b><?php echo $mi_pr['en_ritmo']; ?> de <?php echo $mi_pr['con_meta']; ?></b> en ritmo</span><?php } } ?></div>
                            </div>
                            <div class="acciones">
                                <?php if ($pm['editar']) { ?><a class="btn-p primario" href="poai_editar.php?id=<?php echo (int)$mi_poai['idpoai']; ?>"><i class="fas fa-pen"></i> <?php echo $mi_poai['estado'] === 'OBSERVADO' ? 'Corregir' : 'Continuar'; ?></a><?php } ?>
                                <a class="btn-p" href="imprime_poai.php?id=<?php echo (int)$mi_poai['idpoai']; ?>" onclick="window.open(this.href, 'poai_doc', 'width=1000,height=900,scrollbars=yes,resizable=yes'); return false;"><i class="fas fa-print"></i> Ver / imprimir</a><?php if (!empty($mi_poai['codigo'])) { ?><a class="btn-p" href="poai_avance.php?id=<?php echo (int)$mi_poai['idpoai']; ?>" title="Avance contado con los registros del sistema"><i class="fas fa-chart-line"></i> Avance</a><?php } ?>
                                <?php if ($pm['eliminar']) { ?><button type="button" class="btn-p peligro" data-accion="eliminar" data-id="<?php echo (int)$mi_poai['idpoai']; ?>" data-titulo="Eliminar el borrador"><i class="fas fa-trash-alt"></i> Eliminar</button><?php } ?>
                            </div>
                        </div>
                        <?php $mi_pend = $mi_poai['estado'] === 'APROBADO' ? poai_seg_pendientes($mi_poai, $mi_poai['actividades']) : [];
                        if ($mi_pend) { ?>
                            <div class="pend-mi" role="alert"><i class="fas fa-exclamation-triangle"></i><b>No actualizó <?php echo $h(poai_meses_texto($mi_pend)); ?>.</b> Actualícelo<?php echo count($mi_pend) > 1 ? 's' : ''; ?> para que cuente<?php echo count($mi_pend) > 1 ? 'n' : ''; ?> en su evaluación:
                                <?php $ML = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                                foreach ($mi_pend as $m) { ?><a href="poai_avance.php?id=<?php echo (int)$mi_poai['idpoai']; ?>&amp;mes=<?php echo $m; ?>#registrar"><?php echo $ML[$m]; ?></a><?php } ?></div>
                        <?php } ?>
                        <?php if ($mi_poai['estado'] === 'OBSERVADO' && $mi_poai['motivo_observacion']) { ?>
                            <div class="motivo"><i class="fas fa-exclamation-circle mr-1"></i><b>Observación:</b> <?php echo $h($mi_poai['motivo_observacion']); ?></div>
                        <?php } ?>
                        <?php if ($mi_poai['estado'] === 'ENVIADO') { ?><p class="ayuda mt-2 mb-0 etq">Su POAI está en revisión. Si su coordinación lo observa, podrá corregirlo.</p><?php } ?>
                    <?php } elseif (!$yo || !$yo['es_telesalud']) { ?>
                        <div class="vacio"><i class="fas fa-info-circle mr-1"></i>El POAI lo elabora el Personal de Telesalud. Si usted es parte de Telesalud, actualice su cargo en <a href="../recursos_humanos/datos_laborales_individual.php">Datos laborales</a>.</div>
                    <?php } elseif (!$mi_plantillas) { ?>
                        <div class="vacio"><i class="far fa-calendar-times mr-1"></i>La elaboración del POAI de la gestión <?php echo $gestion; ?> no está abierta en este momento.</div>
                    <?php } else { ?>
                        <form method="POST" action="guarda_poai.php" class="form-poai">
                            <input type="hidden" name="accion" value="crear">
                            <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                            <p class="etq mb-3">Aún no elaboró su POAI <?php echo $gestion; ?>. Se crea un borrador con las actividades y metas sugeridas, que usted puede modificar.</p>
                            <div class="rejilla">
                                <div>
                                    <label for="c-plantilla">Tipo de POAI</label>
                                    <?php if (count($mi_plantillas) === 1) { $pl = reset($mi_plantillas); ?>
                                        <input type="hidden" name="idpoai_plantilla" value="<?php echo (int)$pl['idpoai_plantilla']; ?>">
                                        <input type="text" id="c-plantilla" value="<?php echo $h($pl['nombre']); ?>" readonly>
                                    <?php } else { ?>
                                        <select id="c-plantilla" name="idpoai_plantilla" required>
                                            <option value="">- Elija el tipo de POAI -</option>
                                            <?php foreach ($mi_plantillas as $pl) { ?><option value="<?php echo (int)$pl['idpoai_plantilla']; ?>" data-coord="<?php echo poai_es_coordinacion($link, $pl['idnivel_telesalud']) ? 1 : 0; ?>"><?php echo $h($pl['nombre']); ?></option><?php } ?>
                                        </select>
                                        <div class="ayuda"><?php echo $yo['red_coord_cualquiera'] ? 'Usted trabaja en una Coordinación: elija Coordinación Departamental o Técnico Coordinación Nacional, según su cargo.' : 'Su nivel de Telesalud no está registrado en Datos laborales: elija el que corresponde.'; ?></div>
                                    <?php } ?>
                                </div>
                                <?php $hay_coord = false; foreach ($mi_plantillas as $pl) { if (poai_es_coordinacion($link, $pl['idnivel_telesalud'])) { $hay_coord = true; } } ?>
                                <?php if ($hay_coord) { ?>
                                <div id="c-tipo-caja">
                                    <label for="c-tipo">Coordinación</label>
                                    <select id="c-tipo" name="tipo_coordinacion">
                                        <option value="DEPARTAMENTAL">Coordinación Departamental</option>
                                        <option value="OPERATIVA">Coordinación Operativa</option>
                                    </select>
                                </div>
                                <?php } ?>
                            </div>
                            <div class="mt-3"><button type="submit" class="btn-p primario"><i class="fas fa-plus"></i> Elaborar mi POAI <?php echo $gestion; ?></button></div>
                        </form>
                    <?php } ?>
                </div>

                <?php if ($mis) { ?>
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-history mr-2"></i>Mis POAI</h2>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Gestión</th><th>Código</th><th>Tipo</th><th>Estado</th><th>Enviado</th><th>Aprobado</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($mis as $r) {
                            if ($f_codigo !== '' && strpos(mb_strtoupper((string)$r['codigo']), $f_codigo) === false) { continue; }
                            if ($f_estado !== '' && $r['estado'] !== $f_estado) { continue; } ?>
                            <tr>
                                <td><?php echo (int)$r['gestion']; ?></td>
                                <td><span class="codigo-poai"><?php echo $r['codigo'] ? $h($r['codigo']) : '—'; ?></span></td>
                                <td><?php echo $h($r['tipo_coordinacion'] === 'OPERATIVA' ? 'COORD. OPERATIVA' : poai_nivel_sigla($link, $r['idnivel_telesalud'])); ?></td>
                                <td><?php echo poai_estado_tag($r['estado']); ?></td>
                                <td><?php echo $fecha($r['fecha_envio']); ?></td>
                                <td><?php echo $fecha($r['fecha_aprobacion']); ?></td>
                                <td><a class="btn-p chico" href="imprime_poai.php?id=<?php echo (int)$r['idpoai']; ?>" onclick="window.open(this.href, 'poai_doc', 'width=1000,height=900,scrollbars=yes,resizable=yes'); return false;"><i class="fas fa-print"></i> Ver</a><?php if (!empty($r['codigo'])) { ?><a class="btn-p chico" href="poai_avance.php?id=<?php echo (int)$r['idpoai']; ?>" title="Avance contado con los registros del sistema"><i class="fas fa-chart-line"></i> Avance</a><?php } ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php } ?>

<?php } elseif ($tab === 'equipo') { ?>
                <!-- ===================== POAI DEL EQUIPO ===================== -->
                <div class="resumen-estados aparece">
                    <?php foreach (array_merge(['SIN' => ['Sin POAI', '#b7b9cc', 'fa-circle']], $POAI_ESTADOS) as $k => $e) {
                        $q = $_GET; $q['tab'] = 'equipo'; $q['estado'] = $f_estado === $k ? '' : $k; ?>
                        <a class="vidrio<?php echo $f_estado === $k ? ' activo' : ''; ?>" style="--ec: <?php echo $e[1]; ?>;" href="<?php echo $h($pagina . '?' . http_build_query($q)); ?>" title="<?php echo $f_estado === $k ? 'Ver todos' : 'Ver solo ' . $h($e[0]); ?>">
                            <span class="etq"><?php echo $h($e[0]); ?></span><b><?php echo (int)$conteo[$k]; ?></b>
                        </a>
                    <?php } ?>
                </div>

                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-users mr-2"></i>Personal de Telesalud · gestión <?php echo $gestion; ?> <small class="etq ml-2"><?php echo count($filas); ?> registro(s)</small></h2>
                    <?php if (!$filas) { ?>
                        <div class="vacio"><i class="far fa-folder-open mr-1"></i>No hay resultados para esta búsqueda.</div>
                    <?php } else { ?>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Personal</th><th>Nivel</th><th>Lugar</th><th>Código</th><th>Estado</th><th>Avance</th><th>Fechas</th><th>Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($filas as $r) {
                            $pm = $r['estado'] === 'SIN' ? null : poai_permisos($link, $r, $idusuario_ss); ?>
                            <tr>
                                <td><?php echo $h($r['persona']); ?></td>
                                <td><?php echo $h($etq_nivel($r)); ?></td>
                                <td><?php echo $h(mb_strtoupper((string)$r['establecimiento_salud'])); ?><span class="sub-celda"><?php echo $h(mb_strtoupper(trim($r['municipio'] . ' · ' . $r['departamento'], ' ·'))); ?></span></td>
                                <td><span class="codigo-poai"><?php echo $r['codigo'] ? $h($r['codigo']) : '—'; ?></span></td>
                                <td><?php echo poai_estado_tag($r['estado']); ?>
                                    <?php if (!empty($r['tx_mod']) && $r['estado'] !== 'BORRADOR') { ?><span class="sub-celda" style="color: #9a5b00;" title="Adaptó: <?php echo $h(implode(', ', $r['tx_mod'])); ?>"><i class="fas fa-pen mr-1"></i>Textos del cargo modificados por el médico</span><?php } ?>
                                    <?php if ($r['estado'] === 'OBSERVADO' && $r['motivo_observacion']) { ?><span class="sub-celda" title="<?php echo $h($r['motivo_observacion']); ?>"><?php echo $h(mb_strimwidth($r['motivo_observacion'], 0, 60, '…')); ?></span><?php } ?></td>
                                <td><?php if (!empty($r['eval']) && $r['eval']['nota'] !== null) { ?>
                                    <span class="nota-lista <?php echo $r['eval']['escala'][1]; ?>" title="Nota del POAI al último mes cerrado"><?php echo str_replace('.', ',', (string)$r['eval']['nota']); ?>%</span><span class="sub-celda"><?php echo $h($r['eval']['escala'][0]); ?></span>
                                <?php } elseif ($r['estado'] === 'APROBADO') { ?><span class="sub-celda">Aún sin meses cerrados</span><?php } else { ?>—<?php } ?>
                                <?php if (!empty($r['prio']) && $r['prio']['con_meta']) { $pr = $r['prio']; $pr_cl = $pr['en_ritmo'] === $pr['con_meta'] ? 'bien' : ($pr['en_ritmo'] * 2 >= $pr['con_meta'] ? 'medio' : 'bajo'); ?><span class="prio-lista <?php echo $pr_cl; ?>" title="Indicador complementario: no entra en la nota">Grupos prioritarios: <?php echo $pr['en_ritmo']; ?>/<?php echo $pr['con_meta']; ?> en ritmo</span><?php } ?>
                                <?php if (!empty($r['pend'])) { ?><span class="sin-actualizar" title="Meses cerrados sin registrar las actividades manuales: <?php echo $h(poai_meses_texto($r['pend'])); ?>. Cuentan como 0 hasta que la persona los actualice."><i class="fas fa-exclamation-triangle"></i> Sin actualizar: <?php echo $h(poai_meses_texto($r['pend'], true)); ?></span><?php } ?></td>
                                <td><?php if ($r['estado'] !== 'SIN') { ?>
                                    <span class="sub-celda">Creado <?php echo $fecha($r['fecha_creacion']); ?></span>
                                    <?php if ($r['fecha_envio']) { ?><span class="sub-celda">Enviado <?php echo $fecha($r['fecha_envio']); ?></span><?php } ?>
                                    <?php if ($r['fecha_aprobacion']) { ?><span class="sub-celda">Aprobado <?php echo $fecha($r['fecha_aprobacion']); ?></span><?php } ?>
                                <?php } ?></td>
                                <td><div class="acciones">
                                    <?php if ($pm && $pm['ver']) { ?>
                                        <a class="btn-p chico" href="imprime_poai.php?id=<?php echo (int)$r['idpoai']; ?>" onclick="window.open(this.href, 'poai_doc', 'width=1000,height=900,scrollbars=yes,resizable=yes'); return false;"><i class="fas fa-print"></i> Ver</a><?php if (!empty($r['codigo'])) { ?><a class="btn-p chico" href="poai_avance.php?id=<?php echo (int)$r['idpoai']; ?>" title="Avance contado con los registros del sistema"><i class="fas fa-chart-line"></i> Avance</a><?php } ?>
                                        <?php if ($pm['editar']) { ?><a class="btn-p chico" href="poai_editar.php?id=<?php echo (int)$r['idpoai']; ?>"><i class="fas fa-pen"></i> Editar</a><?php } ?>
                                        <?php if ($pm['aprobar']) { ?><button type="button" class="btn-p chico ok" data-accion="aprobar" data-id="<?php echo (int)$r['idpoai']; ?>" data-titulo="Aprobar el POAI <?php echo $h($r['codigo']); ?>"><i class="fas fa-check"></i> Aprobar</button><?php } ?>
                                        <?php if ($pm['observar']) { ?><button type="button" class="btn-p chico aviso" data-accion="observar" data-id="<?php echo (int)$r['idpoai']; ?>" data-titulo="Observar el POAI <?php echo $h($r['codigo']); ?>"><i class="fas fa-exclamation-circle"></i> Observar</button><?php } ?>
                                        <?php if ($pm['reabrir']) { ?><button type="button" class="btn-p chico aviso" data-accion="reabrir" data-id="<?php echo (int)$r['idpoai']; ?>" data-titulo="Reabrir el POAI <?php echo $h($r['codigo']); ?>"><i class="fas fa-undo"></i> Reabrir</button><?php } ?>
                                        <?php if ($pm['anular']) { ?><button type="button" class="btn-p chico peligro" data-accion="anular" data-id="<?php echo (int)$r['idpoai']; ?>" data-titulo="Anular el POAI <?php echo $h($r['codigo']); ?>"><i class="fas fa-ban"></i> Anular</button><?php } ?>
                                    <?php } ?>
                                </div></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                    <?php } ?>
                </div>

<?php } elseif ($tab === 'plantillas') { ?>
                <!-- ===================== PLANTILLAS ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-layer-group mr-2"></i>Plantillas del POAI</h2>
                    <p class="etq">Cada plantilla trae las actividades, metas y textos sugeridos de un nivel de Telesalud. Lo que se cambie aquí solo afecta a los POAI que se creen después.</p>
                    <p><a class="btn-p chico" href="escala_calificacion.php"><i class="fas fa-balance-scale"></i> Escalas de calificación</a> <span class="etq">Nota del POAI, técnico nacional, indicadores complementarios y supervisión.</span></p>
                    <?php if (!$plantillas) { ?><div class="vacio">No hay plantillas.</div><?php } ?>
                    <?php foreach ($plantillas as $ge => $lista) { ?>
                        <h3 class="etq mt-3" style="font-size: 14px;">Gestión <?php echo (int)$ge; ?></h3>
                        <div class="tabla-wrap">
                        <table class="tabla-poai">
                            <thead><tr><th>Plantilla</th><th>Elaboración</th><th>Inicio de ejecución</th><th>Actividades</th><th>POAI creados</th><th>Activa</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($lista as $pl) { ?>
                                <tr>
                                    <td><?php echo $h($pl['nombre']); ?></td>
                                    <td><?php echo $fecha($pl['elaboracion_desde']) . ' al ' . $fecha($pl['elaboracion_hasta']); ?></td>
                                    <td><?php echo $fecha($pl['fecha_inicio_ejecucion']); ?></td>
                                    <td><?php echo (int)$pl['n_act']; ?></td>
                                    <td><?php echo (int)$pl['n_poai']; ?></td>
                                    <td><?php echo $pl['activo'] === 'SI' ? 'Sí' : 'No'; ?></td>
                                    <td><a class="btn-p chico" href="poai_plantilla.php?id=<?php echo (int)$pl['idpoai_plantilla']; ?>"><i class="fas fa-pen"></i> Editar</a></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                        <form method="POST" action="guarda_poai_plantilla.php" class="form-poai mt-2 d-flex flex-wrap align-items-end" style="gap: 10px;">
                            <input type="hidden" name="accion" value="copiar">
                            <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                            <input type="hidden" name="gestion_origen" value="<?php echo (int)$ge; ?>">
                            <div><label for="cp-<?php echo (int)$ge; ?>">Copiar estas plantillas a la gestión</label>
                                <input type="number" id="cp-<?php echo (int)$ge; ?>" name="gestion_destino" min="2020" max="2100" value="<?php echo (int)$ge + 1; ?>" style="width: 140px;"></div>
                            <button type="submit" class="btn-p"><i class="fas fa-copy"></i> Copiar</button>
                        </form>
                    <?php } ?>
                </div>
<?php } ?>

                <!-- Ventana de confirmación para las acciones (motivo cuando corresponde) -->
                <div class="modal-poai" id="modal-accion" role="dialog" aria-modal="true" aria-labelledby="ma-titulo">
                    <form class="caja vidrio form-poai" method="POST" action="guarda_poai.php">
                        <h3 id="ma-titulo"></h3>
                        <p id="ma-texto"></p>
                        <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                        <input type="hidden" name="accion" id="ma-accion">
                        <input type="hidden" name="idpoai" id="ma-id">
                        <input type="hidden" name="volver" value="<?php echo $h($pagina . '?' . http_build_query(array_merge($_GET, ['tab' => $tab]))); ?>">
                        <div id="ma-motivo-caja"><label for="ma-motivo">Motivo</label><textarea id="ma-motivo" name="motivo" maxlength="500"></textarea></div>
                        <div class="acciones mt-3" style="justify-content: flex-end;">
                            <button type="button" class="btn-p" id="ma-cancelar">Cancelar</button>
                            <button type="submit" class="btn-p primario" id="ma-ok">Confirmar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <footer class="sticky-footer bg-white mt-auto">
            <div class="container my-auto"><div class="copyright text-center my-auto"><span>Ministerio de Salud y Deportes © MSYD <?php echo $gestion_pie; ?></span></div></div>
        </footer>
    </div>
</div>
<a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ---- Buscador en cascada (mismo comportamiento que la Central de Telesalud) ----
    var form = document.getElementById('form-filtros');
    if (document.getElementById('inp-depto')) {
        var dbDeptos = <?php echo json_encode($deptos, JSON_UNESCAPED_UNICODE); ?>;
        var dbMunis = <?php echo json_encode($munis, JSON_UNESCAPED_UNICODE); ?>;
        var dbEess = <?php echo json_encode($eess, JSON_UNESCAPED_UNICODE); ?>;
        var dbMeds = <?php echo json_encode($medicos, JSON_UNESCAPED_UNICODE); ?>;
        var initDepto = <?php echo json_encode($f['iddepartamento']); ?>, initMuni = <?php echo json_encode($f['idmunicipio']); ?>;
        var initEess = <?php echo json_encode($f['idestablecimiento']); ?>, initMed = <?php echo json_encode($f['idusuario_medico']); ?>;
        var poblar = function (id, datos) { var dl = document.getElementById(id); dl.innerHTML = ''; datos.forEach(function (it) { var o = document.createElement('option'); o.value = it.nombre; dl.appendChild(o); }); };
        var buscar = function (datos, id) { for (var i = 0; i < datos.length; i++) { if (String(datos[i].id) === String(id)) { return datos[i]; } } return null; };
        var poner = function (inp, datos, id) { var o = id ? buscar(datos, id) : null; if (o) { document.getElementById(inp).value = o.nombre; } };
        poblar('dl-deptos', dbDeptos); poner('inp-depto', dbDeptos, initDepto);
        poblar('dl-munis', initDepto ? dbMunis.filter(function (m) { return String(m.idDepto) === String(initDepto); }) : dbMunis); poner('inp-muni', dbMunis, initMuni);
        poblar('dl-ests', initMuni ? dbEess.filter(function (e) { return String(e.idMuni) === String(initMuni); }) : (initDepto ? [] : dbEess)); poner('inp-est', dbEess, initEess);
        poblar('dl-meds', dbMeds); poner('inp-med', dbMeds, initMed);
        var aplicar = function (inp, oculto, datos, dependientes) {
            document.getElementById(inp).addEventListener('change', function () {
                if (this.readOnly) { return; }
                var val = this.value.trim().toUpperCase();
                var obj = datos.filter(function (it) { return it.nombre.toUpperCase() === val; })[0];
                if (!obj && val !== '') { return; }
                document.getElementById(oculto).value = obj ? obj.id : '';
                dependientes.forEach(function (d) { document.getElementById(d).value = ''; });
                form.submit();
            });
        };
        aplicar('inp-depto', 'val-iddepartamento', dbDeptos, ['val-idmunicipio', 'val-idestablecimiento', 'val-idusuario_medico']);
        aplicar('inp-muni', 'val-idmunicipio', dbMunis, ['val-idestablecimiento', 'val-idusuario_medico']);
        aplicar('inp-est', 'val-idestablecimiento', dbEess, ['val-idusuario_medico']);
        aplicar('inp-med', 'val-idusuario_medico', dbMeds, []);
    }

    // ---- Coordinación: el tipo solo cuando la plantilla elegida es de coordinación ----
    var sel = document.getElementById('c-plantilla'), cajaTipo = document.getElementById('c-tipo-caja');
    if (sel && cajaTipo && sel.tagName === 'SELECT') {
        var ver = function () { var o = sel.options[sel.selectedIndex]; cajaTipo.style.display = o && o.getAttribute('data-coord') === '1' ? '' : 'none'; };
        sel.addEventListener('change', ver); ver();
    }

    // ---- Acciones con confirmación ----
    var textos = {
        aprobar: ['Al aprobarlo, el POAI queda firme y su código QR pasa a ser válido.', false, 'Aprobar'],
        observar: ['El POAI vuelve a la persona para que lo corrija. Escriba qué debe corregir.', true, 'Observar'],
        reabrir: ['El POAI aprobado vuelve a la persona para corregirlo; conserva su código. Escriba el motivo.', true, 'Reabrir'],
        anular: ['El POAI queda anulado (conserva su número) y la persona podrá elaborar uno nuevo. Escriba el motivo.', true, 'Anular'],
        eliminar: ['Se eliminará el borrador y todo lo que cargó. Esta acción no se puede deshacer.', false, 'Eliminar']
    };
    var modal = document.getElementById('modal-accion'), motivo = document.getElementById('ma-motivo');
    document.querySelectorAll('[data-accion]').forEach(function (b) {
        b.addEventListener('click', function () {
            var t = textos[b.getAttribute('data-accion')];
            document.getElementById('ma-titulo').textContent = b.getAttribute('data-titulo');
            document.getElementById('ma-texto').textContent = t[0];
            document.getElementById('ma-accion').value = b.getAttribute('data-accion');
            document.getElementById('ma-id').value = b.getAttribute('data-id');
            document.getElementById('ma-motivo-caja').style.display = t[1] ? '' : 'none';
            motivo.required = t[1]; motivo.value = '';
            document.getElementById('ma-ok').textContent = t[2];
            modal.classList.add('abierto');
            (t[1] ? motivo : document.getElementById('ma-ok')).focus();
        });
    });
    var cerrar = function () { modal.classList.remove('abierto'); };
    document.getElementById('ma-cancelar').addEventListener('click', cerrar);
    modal.addEventListener('click', function (e) { if (e.target === modal) { cerrar(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrar(); } });
});
</script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
