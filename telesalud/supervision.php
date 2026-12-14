<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php

// =========================================================================
// TELEGERENCIA · SUPERVISIÓN (instrumentos de supervisión por nivel de Telesalud; gestión 2027)
//   Vistas: Personal a supervisar · Supervisiones realizadas (coordinación / ADM-MUNICIPAL)
//           Mis supervisiones (todos) · Instrumentos (ADMINISTRADOR)
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$perfil_ss = (string)$_SESSION['perfil_ss'];
$gestion_pie = date('Y');
$alc = tm_alcance($link);
if (in_array($alc['nivel'], ['sin_acceso', 'sin_datos'], true)) { tm_pantalla_sin_alcance($alc['nivel']); }
$h = 'sup_h';

if (!sup_disponible($link)) { ?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Supervisión</title></head>
<body style="font-family: sans-serif; padding: 40px;"><h2>Los instrumentos de supervisión aún no están instalados</h2>
<p>Falta ejecutar en la base de datos <b>base_datos/supervision.sql</b> (después de <b>nivel_telesalud.sql</b> y <b>poai.sql</b>).</p>
<p><a href="telegerencia.php">Volver a Telegerencia</a></p></body></html>
<?php exit; }

$vistas = sup_vistas($link);
$vista = isset($_GET['vista']) && isset($vistas[$_GET['vista']]) ? $_GET['vista'] : (isset($vistas['personal']) ? 'personal' : 'mias');
$pagina = 'supervision.php';
$es_sup = sup_es_supervisor($link);
$niveles = nt_niveles($link);
$activos = sup_instrumentos_activos($link);

// --- Gestión (año de la supervisión) ---
$gestiones = [];
$res = poai_q($link, "SELECT DISTINCT gestion FROM sup_supervision ORDER BY gestion DESC");
while ($res && $r = mysqli_fetch_row($res)) { $gestiones[] = (int)$r[0]; }
if (!in_array((int)date('Y'), $gestiones, true)) { $gestiones[] = (int)date('Y'); rsort($gestiones); }
$gestion = isset($_GET['gestion']) && in_array((int)$_GET['gestion'], $gestiones, true) ? (int)$_GET['gestion'] : (int)date('Y');

// --- Ámbito: igual que en Telegerencia ---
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
$f_cat = $g('categoria');
$f_sit = $g('situacion');
$SITUACIONES = ['nunca' => ['Sin supervisión', '#b7b9cc'], 'vencida' => ['Vencida', '#e74a3b'], 'por-vencer' => ['Vence en 30 días', '#f6c23e'], 'al-dia' => ['Al día', '#1cc88a'], 'borrador' => ['En borrador', '#858796']];
if (!isset($SITUACIONES[$f_sit])) { $f_sit = ''; }
if (!isset($SUP_ESTADOS[$f_estado])) { $f_estado = ''; }
if (!sup_categoria_fila($f_cat)) { $f_cat = ''; }
$con_lugar = in_array($vista, ['personal', 'registros'], true);

$esc = function ($v) use ($link) { return mysqli_real_escape_string($link, (string)$v); };
$deptos = []; $munis = []; $eess = [];
if ($con_lugar) {
    $res = poai_q($link, "SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento != '10'" . ($es_fijo('iddepartamento') ? " AND iddepartamento = '" . $esc($fijos['iddepartamento']) . "'" : '') . " ORDER BY departamento");
    while ($res && $r = mysqli_fetch_row($res)) { $deptos[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1]))]; }
    $wm = $es_fijo('idmunicipio') ? " WHERE idmunicipio = '" . $esc($fijos['idmunicipio']) . "'" : ($es_fijo('iddepartamento') ? " WHERE iddepartamento = '" . $esc($fijos['iddepartamento']) . "'" : '');
    $res = poai_q($link, "SELECT idmunicipio, municipio, iddepartamento FROM municipios$wm ORDER BY municipio");
    while ($res && $r = mysqli_fetch_row($res)) { $munis[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1])), 'idDepto' => $r[2]]; }
    $res = poai_q($link, "SELECT idestablecimiento_salud, establecimiento_salud, idmunicipio FROM establecimiento_salud$wm ORDER BY establecimiento_salud");
    while ($res && $r = mysqli_fetch_row($res)) { $eess[] = ['id' => $r[0], 'nombre' => mb_strtoupper(trim($r[1])), 'idMuni' => $r[2]]; }
}
$where_lugar = function ($alias) use ($f, $esc) {
    $w = '';
    foreach (['iddepartamento' => 'iddepartamento', 'idmunicipio' => 'idmunicipio', 'idestablecimiento' => 'idestablecimiento_salud'] as $k => $col) {
        if ($f[$k] !== '') { $w .= " AND $alias.$col = '" . $esc($f[$k]) . "'"; }
    }
    return $w;
};
$medicos = [];
$sigla = function ($idnivel, $tipo = null) use ($link) {
    if ($tipo === 'OPERATIVA') { return 'COORD. OPERATIVA'; }
    $s = poai_nivel_sigla($link, $idnivel);
    return $s !== '' ? $s : 'Sin nivel';
};

// =========================================================================
// PERSONAL A SUPERVISAR
// =========================================================================
$personal = []; $conteo_sit = array_fill_keys(array_keys($SITUACIONES), 0);
if ($vista === 'personal') {
    $w_per = $where_lugar('es');
    $res = poai_q($link, "SELECT u.idusuario, TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS persona, dl.idnivel_telesalud,
            es.iddepartamento, es.idmunicipio, es.idestablecimiento_salud, es.establecimiento_salud, m.municipio, d.departamento
        FROM personal p INNER JOIN (SELECT MAX(idpersonal) AS id FROM personal GROUP BY idusuario) ult ON ult.id = p.idpersonal
        INNER JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral
        INNER JOIN establecimiento_salud es ON es.idestablecimiento_salud = dl.idestablecimiento_salud
        INNER JOIN usuarios u ON u.idusuario = p.idusuario AND u.condicion = 'ACTIVO' INNER JOIN nombre n ON n.idnombre = u.idnombre
        LEFT JOIN municipios m ON m.idmunicipio = es.idmunicipio LEFT JOIN departamento d ON d.iddepartamento = es.iddepartamento
        WHERE dl.idcargo_organigrama = '" . NT_CARGO_TELESALUD . "' AND u.idusuario <> '$idusuario_ss' $w_per ORDER BY n.nombre, n.paterno, n.materno");
    while ($res && $r = mysqli_fetch_assoc($res)) { $r['persona'] = mb_strtoupper(sup_limpio($r['persona'])); $personal[(int)$r['idusuario']] = $r; }
    if ($personal) {
        $ids = implode(',', array_keys($personal));
        // Última supervisión cerrada y borrador abierto de cada persona
        $res = poai_q($link, "SELECT idsup_supervision, idusuario, estado, codigo, fecha_supervision, porcentaje, categoria, proxima_supervision
            FROM sup_supervision WHERE idusuario IN ($ids) AND estado IN ('CERRADA', 'BORRADOR') ORDER BY fecha_supervision DESC, idsup_supervision DESC");
        while ($res && $s = mysqli_fetch_assoc($res)) {
            $k = $s['estado'] === 'CERRADA' ? 'ultima' : 'borrador';
            if (!isset($personal[(int)$s['idusuario']][$k])) { $personal[(int)$s['idusuario']][$k] = $s; }
        }
    }
    $alc_dep = $alc['nivel'] === 'departamental';
    foreach ($personal as $idu => $r) {
        $es_coord = poai_es_coordinacion($link, $r['idnivel_telesalud']);
        $tipo = $es_coord ? sup_tipo_coordinacion($link, $idu) : null;
        if ($es_coord && $tipo === null && $alc_dep) { $tipo = 'OPERATIVA'; }   // en su departamento, la coordinación departamental supervisa a la operativa
        $personal[$idu]['tipo'] = $tipo;
        $personal[$idu]['puede'] = sup_puede_supervisar($link, ['idusuario' => $idu, 'idnivel_telesalud' => $r['idnivel_telesalud'], 'tipo_coordinacion' => $tipo, 'iddepartamento' => $r['iddepartamento']]);
        $prox = isset($r['ultima']) ? $r['ultima']['proxima_supervision'] : null;
        $personal[$idu]['sit'] = isset($r['borrador']) ? 'borrador' : sup_estado_proxima($prox)[0];
        $medicos[] = ['id' => (string)$idu, 'nombre' => $r['persona']];
    }
    $personal = array_values(array_filter($personal, function ($r) use ($f) { return $f['idusuario_medico'] === '' || (string)$r['idusuario'] === $f['idusuario_medico']; }));
    foreach ($personal as $r) { $conteo_sit[$r['sit']]++; }
    if ($f_sit !== '') { $personal = array_values(array_filter($personal, function ($r) use ($f_sit) { return $r['sit'] === $f_sit; })); }
    // Primero lo más urgente: vencidas, por vencer, sin supervisión, borrador, al día
    $orden_sit = ['vencida' => 0, 'por-vencer' => 1, 'nunca' => 2, 'borrador' => 3, 'al-dia' => 4];
    usort($personal, function ($a, $b) use ($orden_sit) { return ($orden_sit[$a['sit']] <=> $orden_sit[$b['sit']]) ?: strcmp($a['persona'], $b['persona']); });
}

// =========================================================================
// SUPERVISIONES REALIZADAS / MIS SUPERVISIONES
// =========================================================================
$registros = []; $conteo_cat = []; $conteo_est = array_fill_keys(array_keys($SUP_ESTADOS), 0);
foreach ($SUP_ESCALA as $e) { $conteo_cat[$e[0]] = 0; }
$supervisores_de = function ($ids) use ($link) {
    $out = [];
    if (!$ids) { return $out; }
    $res = poai_q($link, "SELECT idsup_supervision, nombre FROM sup_supervisor WHERE idsup_supervision IN (" . implode(',', array_map('intval', $ids)) . ") ORDER BY orden, idsup_supervisor");
    while ($res && $r = mysqli_fetch_assoc($res)) { $out[(int)$r['idsup_supervision']][] = $r['nombre']; }
    return $out;
};
if ($vista === 'registros') {
    $w = $where_lugar('s');
    if ($alc['nivel'] === 'municipal') { $w .= " AND s.estado <> 'BORRADOR'"; }   // ADM-MUNICIPAL: solo lo cerrado
    $res = poai_q($link, "SELECT s.idsup_supervision, s.idusuario, s.estado, s.codigo, s.fecha_supervision, s.porcentaje, s.puntaje, s.categoria, s.proxima_supervision, s.idnivel_telesalud,
            s.tipo_coordinacion, s.iddepartamento, s.idmunicipio, s.idusuario_registra, s.conformidad_fecha, s.nombre_supervisado, s.establecimiento, s.municipio, s.departamento, s.instrumento_nombre, s.version
        FROM sup_supervision s WHERE s.gestion = '$gestion' $w ORDER BY s.fecha_supervision DESC, s.idsup_supervision DESC");
    $vistos = [];
    while ($res && $r = mysqli_fetch_assoc($res)) {
        $r['perm'] = sup_permisos($link, $r, $idusuario_ss);
        if (!$r['perm']['ver']) { continue; }
        if (!isset($vistos[(int)$r['idusuario']])) { $vistos[(int)$r['idusuario']] = true; $medicos[] = ['id' => (string)$r['idusuario'], 'nombre' => $r['nombre_supervisado']]; }
        if ($f['idusuario_medico'] !== '' && (string)$r['idusuario'] !== $f['idusuario_medico']) { continue; }
        if ($f_codigo !== '' && strpos(mb_strtoupper((string)$r['codigo']), $f_codigo) === false) { continue; }
        $registros[] = $r;
    }
    foreach ($registros as $r) { $conteo_est[$r['estado']]++; if ($r['estado'] === 'CERRADA' && isset($conteo_cat[$r['categoria']])) { $conteo_cat[$r['categoria']]++; } }
    $registros = array_values(array_filter($registros, function ($r) use ($f_estado, $f_cat) {
        if ($f_estado !== '' && $r['estado'] !== $f_estado) { return false; }
        if ($f_cat !== '' && ($r['estado'] !== 'CERRADA' || $r['categoria'] !== $f_cat)) { return false; }
        return true;
    }));
    usort($medicos, function ($a, $b) { return strcmp($a['nombre'], $b['nombre']); });
    $sup_nombres = $supervisores_de(array_column($registros, 'idsup_supervision'));
}
$mias = [];
if ($vista === 'mias') {
    $res = poai_q($link, "SELECT * FROM sup_supervision WHERE idusuario = '$idusuario_ss' AND estado <> 'BORRADOR' ORDER BY fecha_supervision DESC, idsup_supervision DESC");
    while ($res && $r = mysqli_fetch_assoc($res)) { $r['perm'] = sup_permisos($link, $r, $idusuario_ss); $mias[] = $r; }
    $sup_nombres = $supervisores_de(array_column($mias, 'idsup_supervision'));
    $mi_ultima = null; foreach ($mias as $r) { if ($r['estado'] === 'CERRADA') { $mi_ultima = $r; break; } }
}

// =========================================================================
// INSTRUMENTOS (ADMINISTRADOR)
// =========================================================================
$instrumentos = [];
if ($vista === 'instrumentos') {
    $res = poai_q($link, "SELECT i.*, n.sigla, (SELECT COUNT(*) FROM sup_variable v WHERE v.idsup_instrumento = i.idsup_instrumento) AS n_var,
            (SELECT IFNULL(SUM(v.puntaje_max), 0) FROM sup_variable v WHERE v.idsup_instrumento = i.idsup_instrumento) AS total,
            (SELECT COUNT(*) FROM sup_supervision s WHERE s.idsup_instrumento = i.idsup_instrumento) AS n_sup
        FROM sup_instrumento i LEFT JOIN nivel_telesalud n ON n.idnivel_telesalud = i.idnivel_telesalud ORDER BY i.version DESC, i.idnivel_telesalud");
    while ($res && $r = mysqli_fetch_assoc($res)) { $instrumentos[$r['version']][] = $r; }
}

$csrf = sup_csrf();
$buscar_nombre = function ($lista, $id) { foreach ($lista as $it) { if ((string)$it['id'] === (string)$id) { return $it['nombre']; } } return $id; };
$url = function ($cambios) use ($pagina, $vista) { $q = $_GET; $q['vista'] = $vista; foreach ($cambios as $k => $v) { if ($v === null) { unset($q[$k]); } else { $q[$k] = $v; } } return $pagina . '?' . http_build_query($q); };
$chips = [];
if ($con_lugar) {
    if ($f['iddepartamento'] !== '') { $chips[] = ['fa-map', $buscar_nombre($deptos, $f['iddepartamento']), $es_fijo('iddepartamento') ? '' : $url(['iddepartamento' => null, 'idmunicipio' => null, 'idestablecimiento' => null])]; }
    if ($f['idmunicipio'] !== '') { $chips[] = ['fa-map-marker-alt', $buscar_nombre($munis, $f['idmunicipio']), $es_fijo('idmunicipio') ? '' : $url(['idmunicipio' => null, 'idestablecimiento' => null])]; }
    if ($f['idestablecimiento'] !== '') { $chips[] = ['fa-hospital', $buscar_nombre($eess, $f['idestablecimiento']), $url(['idestablecimiento' => null])]; }
    if ($f['idusuario_medico'] !== '') { $chips[] = ['fa-user-md', $buscar_nombre($medicos, $f['idusuario_medico']), $url(['idusuario_medico' => null])]; }
    if ($f_codigo !== '' && $vista === 'registros') { $chips[] = ['fa-barcode', $f_codigo, $url(['codigo' => null])]; }
}
$ver_doc = function ($id, $chico = true, $texto = 'Ver') {
    return '<a class="btn-p' . ($chico ? ' chico' : '') . '" href="imprime_supervision.php?id=' . (int)$id . '" onclick="window.open(this.href, \'sup_doc\', \'width=1000,height=900,scrollbars=yes,resizable=yes\'); return false;"><i class="fas fa-print"></i> ' . $texto . '</a>';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Telegerencia · Supervisión</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); sup_estilos(); ?>
    <style>
        .px .filtros select, .px .filtros input.txt { height: 38px; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--borde); background: rgba(255, 255, 255, .85);
            font-family: inherit; font-size: 13px; color: var(--n-900); outline: none; }
        .px .filtros input.txt { width: 170px; text-transform: uppercase; }
        .px .filtros select:focus, .px .filtros input.txt:focus { border-color: var(--p); box-shadow: 0 0 0 3px rgba(var(--p-rgb), .15); }
        .px .filtros .btn-buscar { height: 38px; border-radius: 999px; padding: 0 18px; font-size: 13px; font-weight: 500; border: 0; background: var(--p); color: #fff; cursor: pointer; }
        .px .resumen-estados { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: var(--gap); }
        .px .resumen-estados a { display: flex; flex-direction: column; gap: 2px; min-width: 118px; padding: 12px 16px; text-decoration: none; color: var(--n-900); border-left: 4px solid var(--ec); }
        .px .resumen-estados a b { font-size: 26px; font-weight: 300; line-height: 1; }
        .px .resumen-estados a.activo { box-shadow: 0 0 0 2px var(--ec), var(--sombra); }
        .px .mi-card { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .mi-card h2 { font-size: 18px; font-weight: 500; margin: 0 0 14px; color: var(--p-osc); }
        .px .tabla-wrap { overflow-x: auto; }
        .px .persona-nivel { display: inline-block; margin-top: 3px; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; background: rgba(var(--p-rgb), .1); color: var(--p-osc); }
        .px .resultado-mio { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between; padding: 16px 18px; border-radius: 16px; background: rgba(var(--p-rgb), .05); border: 1px dashed var(--borde); }
        .px .resultado-mio .nota { font-size: 34px; font-weight: 300; color: var(--p-osc); line-height: 1; }
        .px .escala-mini { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .px .modal-poai .caja.ancha { max-width: 560px; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <?php tm_cargador('Cargando supervisiones'); ?>

                <div class="encabezado aparece">
                    <div>
                        <h1>Telegerencia</h1>
                        <div class="meta">
                            <span><i class="fas fa-clipboard-check mr-1"></i>Instrumentos de supervisión</span>
                            <?php if ($vista === 'registros') { ?><span><i class="far fa-calendar-alt mr-1"></i>Gestión <?php echo $gestion; ?></span><?php } ?>
                        </div>
                    </div>
                    <?php poai_nav($link, 'supervision'); ?>
                </div>

                <?php poai_aviso_html(); ?>

                <nav class="sub-nav aparece" aria-label="Secciones de Supervisión">
                    <?php foreach ($vistas as $k => $v) { ?>
                        <a href="<?php echo $pagina; ?>?vista=<?php echo $k; ?>"<?php echo $k === $vista ? ' class="activo" aria-current="page"' : ''; ?>><i class="fas <?php echo $v[1]; ?>"></i><?php echo $h($v[0]); ?></a>
                    <?php } ?>
                </nav>

<?php if ($con_lugar) { ?>
                <!-- ===================== BUSCADOR ===================== -->
                <div class="barra-filtros filtros vidrio aparece">
                    <form id="form-filtros" method="GET" action="<?php echo $pagina; ?>">
                        <input type="hidden" name="vista" value="<?php echo $h($vista); ?>">
                        <div class="filtros-dropdowns">
                            <?php if ($vista === 'registros') { ?>
                            <div>
                                <label for="f-gestion">Gestión</label>
                                <select id="f-gestion" name="gestion" onchange="this.form.submit();">
                                    <?php foreach ($gestiones as $ge) { ?><option value="<?php echo $ge; ?>"<?php echo $ge === $gestion ? ' selected' : ''; ?>><?php echo $ge; ?></option><?php } ?>
                                </select>
                            </div>
                            <?php } ?>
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
                            <?php if ($vista === 'registros') { ?>
                            <div>
                                <label for="f-codigo">Código</label>
                                <input class="txt" id="f-codigo" type="text" name="codigo" value="<?php echo $h($f_codigo); ?>" placeholder="MSYD/SUP-…" autocomplete="off">
                            </div>
                            <?php } ?>
                            <input type="hidden" name="<?php echo $vista === 'personal' ? 'situacion' : 'estado'; ?>" value="<?php echo $h($vista === 'personal' ? $f_sit : $f_estado); ?>">
                            <?php if ($vista === 'registros') { ?><input type="hidden" name="categoria" value="<?php echo $h($f_cat); ?>"><?php } ?>
                            <div><button type="submit" class="btn-buscar"><i class="fas fa-search mr-1"></i> Buscar</button></div>
                            <div><button type="button" class="btn-limpiar" onclick="window.location.href='<?php echo $pagina; ?>?vista=<?php echo $h($vista); ?>'"><i class="fas fa-eraser mr-1"></i> Limpiar</button></div>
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
<?php } ?>

<?php if ($vista === 'personal') { ?>
                <!-- ===================== PERSONAL A SUPERVISAR ===================== -->
                <div class="resumen-estados aparece">
                    <?php foreach ($SITUACIONES as $k => $e) { ?>
                        <a class="vidrio<?php echo $f_sit === $k ? ' activo' : ''; ?>" style="--ec: <?php echo $e[1]; ?>;" href="<?php echo $h($url(['situacion' => $f_sit === $k ? null : $k])); ?>" title="<?php echo $f_sit === $k ? 'Ver todos' : 'Ver solo: ' . $h($e[0]); ?>">
                            <span class="etq"><?php echo $h($e[0]); ?></span><b><?php echo (int)$conteo_sit[$k]; ?></b>
                        </a>
                    <?php } ?>
                </div>
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-users mr-2"></i>Personal de Telesalud <small class="etq ml-2"><?php echo count($personal); ?> persona(s)</small></h2>
                    <p class="etq mb-3">Primero aparece lo más urgente. La próxima supervisión se calcula con la categoría obtenida: Excelente y Muy bueno al año, Bueno y Regular a los 6 meses, Insuficiente a los 3 meses.</p>
                    <?php if (!$personal) { ?>
                        <div class="vacio"><i class="far fa-folder-open mr-1"></i>No hay personal de Telesalud para esta búsqueda.</div>
                    <?php } else { ?>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Personal</th><th>Lugar</th><th>Última supervisión</th><th>Resultado</th><th>Próxima</th><th>Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($personal as $r) { $u = isset($r['ultima']) ? $r['ultima'] : null; $b = isset($r['borrador']) ? $r['borrador'] : null;
                            $ep = sup_estado_proxima($u ? $u['proxima_supervision'] : null);
                            $inst = isset($activos[(int)$r['idnivel_telesalud']]) ? $activos[(int)$r['idnivel_telesalud']] : null; ?>
                            <tr>
                                <td><?php echo $h($r['persona']); ?><br><span class="persona-nivel"><?php echo $h($sigla($r['idnivel_telesalud'], $r['tipo'])); ?></span></td>
                                <td><?php echo $h(mb_strtoupper((string)$r['establecimiento_salud'])); ?><span class="sub-celda"><?php echo $h(mb_strtoupper(trim($r['municipio'] . ' · ' . $r['departamento'], ' ·'))); ?></span></td>
                                <td><?php if ($u) { ?><?php echo $h(sup_fecha($u['fecha_supervision'])); ?><span class="sub-celda codigo-poai"><?php echo $h($u['codigo']); ?></span><?php } else { ?><span class="sub-celda">Nunca supervisado en el sistema</span><?php } ?></td>
                                <td><?php echo $u ? sup_categoria_tag($u['categoria'], $u['porcentaje']) : '—'; ?></td>
                                <td><?php if ($b) { ?><span class="prox nunca"><i class="fas fa-pen"></i> Borrador del <?php echo $h(sup_fecha($b['fecha_supervision'])); ?></span>
                                    <?php } else { ?><?php echo $u ? $h(sup_fecha($u['proxima_supervision'])) : ''; ?><span class="sub-celda"><span class="prox <?php echo $ep[0]; ?>"><?php if ($ep[0] === 'vencida') { ?><i class="fas fa-exclamation-triangle"></i><?php } ?><?php echo $h($ep[1]); ?></span></span><?php } ?></td>
                                <td><div class="acciones">
                                    <?php if ($b) { $pb = sup_permisos($link, sup_leer($link, $b['idsup_supervision']), $idusuario_ss); ?>
                                        <?php if ($pb['editar']) { ?><a class="btn-p chico primario" href="supervision_editar.php?id=<?php echo (int)$b['idsup_supervision']; ?>"><i class="fas fa-pen"></i> Continuar</a><?php } else { ?><span class="sub-celda">Borrador de otro supervisor</span><?php } ?>
                                    <?php } elseif ($r['puede']) { ?>
                                        <button type="button" class="btn-p chico primario" data-nueva="<?php echo (int)$r['idusuario']; ?>" data-nombre="<?php echo $h($r['persona']); ?>"
                                            data-inst="<?php echo $inst ? (int)$inst['idsup_instrumento'] : ''; ?>" data-coord="<?php echo poai_es_coordinacion($link, $r['idnivel_telesalud']) ? 1 : 0; ?>" data-tipo="<?php echo $h((string)$r['tipo']); ?>"><i class="fas fa-clipboard-check"></i> Supervisar</button>
                                    <?php } elseif (poai_es_coordinacion($link, $r['idnivel_telesalud']) || poai_es_tecnico($link, $r['idnivel_telesalud'])) { ?><span class="sub-celda" title="A la Coordinación Departamental y a los técnicos nacionales los supervisa la Coordinación Nacional">La supervisa la Coord. Nacional</span><?php } ?>
                                    <?php if ($u) { echo $ver_doc($u['idsup_supervision'], true, 'Última'); } ?>
                                    <?php if ($u) { ?><a class="btn-p chico" href="<?php echo $h($pagina . '?vista=registros&gestion=' . (int)date('Y', strtotime($u['fecha_supervision'])) . '&idusuario_medico=' . (int)$r['idusuario']); ?>" title="Supervisiones de esta persona"><i class="fas fa-history"></i></a><?php } ?>
                                </div></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                    <?php } ?>
                </div>

<?php } elseif ($vista === 'registros') { ?>
                <!-- ===================== SUPERVISIONES REALIZADAS ===================== -->
                <div class="resumen-estados aparece">
                    <?php foreach ($SUP_ESCALA as $e) { ?>
                        <a class="vidrio<?php echo $f_cat === $e[0] ? ' activo' : ''; ?>" style="--ec: <?php echo $e[4]; ?>;" href="<?php echo $h($url(['categoria' => $f_cat === $e[0] ? null : $e[0], 'estado' => null])); ?>" title="Supervisiones cerradas con esta categoría">
                            <span class="etq"><?php echo $h(sup_cat_nombre($e[0])); ?></span><b><?php echo (int)$conteo_cat[$e[0]]; ?></b>
                        </a>
                    <?php } ?>
                    <?php foreach (['BORRADOR', 'ANULADA'] as $k) { if ($alc['nivel'] === 'municipal' && $k === 'BORRADOR') { continue; } ?>
                        <a class="vidrio<?php echo $f_estado === $k ? ' activo' : ''; ?>" style="--ec: <?php echo $SUP_ESTADOS[$k][1]; ?>;" href="<?php echo $h($url(['estado' => $f_estado === $k ? null : $k, 'categoria' => null])); ?>">
                            <span class="etq"><?php echo $h($SUP_ESTADOS[$k][0]); ?>s</span><b><?php echo (int)$conteo_est[$k]; ?></b>
                        </a>
                    <?php } ?>
                </div>
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-clipboard-list mr-2"></i>Supervisiones · gestión <?php echo $gestion; ?> <small class="etq ml-2"><?php echo count($registros); ?> registro(s)</small></h2>
                    <?php if (!$registros) { ?>
                        <div class="vacio"><i class="far fa-folder-open mr-1"></i>No hay supervisiones para esta búsqueda.</div>
                    <?php } else { ?>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Código</th><th>Supervisado</th><th>Lugar</th><th>Fecha</th><th>Resultado</th><th>Próxima</th><th>Supervisores</th><th>Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($registros as $r) { $pm = $r['perm']; ?>
                            <tr>
                                <td><span class="codigo-poai"><?php echo $r['codigo'] ? $h($r['codigo']) : '—'; ?></span><span class="sub-celda mt-1"><?php echo sup_estado_tag($r['estado']); ?></span></td>
                                <td><?php echo $h($r['nombre_supervisado']); ?><br><span class="persona-nivel"><?php echo $h($sigla($r['idnivel_telesalud'], $r['tipo_coordinacion'])); ?></span>
                                    <?php if ($r['estado'] === 'CERRADA') { ?><span class="sub-celda"><?php echo $r['conformidad_fecha'] ? '<i class="fas fa-check text-success"></i> Tomó conocimiento' : '<i class="far fa-clock"></i> Sin conformidad aún'; ?></span><?php } ?></td>
                                <td><?php echo $h($r['establecimiento']); ?><span class="sub-celda"><?php echo $h(trim($r['municipio'] . ' · ' . $r['departamento'], ' ·')); ?></span></td>
                                <td><?php echo $h(sup_fecha($r['fecha_supervision'])); ?></td>
                                <td><?php echo $r['estado'] === 'CERRADA' ? sup_categoria_tag($r['categoria'], $r['porcentaje']) : ($r['estado'] === 'BORRADOR' ? '<span class="sub-celda">En curso</span>' : '—'); ?></td>
                                <td><?php if ($r['estado'] === 'CERRADA') { $ep = sup_estado_proxima($r['proxima_supervision']); echo $h(sup_fecha($r['proxima_supervision'])); ?><span class="sub-celda"><span class="prox <?php echo $ep[0]; ?>"><?php echo $h($ep[1]); ?></span></span><?php } ?></td>
                                <td><span class="sub-celda" style="font-size: 12px;"><?php echo $h(implode(', ', isset($sup_nombres[(int)$r['idsup_supervision']]) ? $sup_nombres[(int)$r['idsup_supervision']] : [])); ?></span></td>
                                <td><div class="acciones">
                                    <?php if ($pm['editar']) { ?><a class="btn-p chico primario" href="supervision_editar.php?id=<?php echo (int)$r['idsup_supervision']; ?>"><i class="fas fa-pen"></i> Continuar</a><?php } ?>
                                    <?php echo $ver_doc($r['idsup_supervision']); ?>
                                    <?php if ($pm['eliminar']) { ?><button type="button" class="btn-p chico peligro" data-accion="eliminar" data-id="<?php echo (int)$r['idsup_supervision']; ?>" data-titulo="Eliminar el borrador de <?php echo $h($r['nombre_supervisado']); ?>"><i class="fas fa-trash-alt"></i></button><?php } ?>
                                    <?php if ($pm['anular']) { ?><button type="button" class="btn-p chico peligro" data-accion="anular" data-id="<?php echo (int)$r['idsup_supervision']; ?>" data-titulo="Anular la supervisión <?php echo $h($r['codigo']); ?>"><i class="fas fa-ban"></i> Anular</button><?php } ?>
                                </div></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                    <?php } ?>
                </div>

<?php } elseif ($vista === 'mias') { ?>
                <!-- ===================== MIS SUPERVISIONES ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-user-check mr-2"></i>Mi última supervisión</h2>
                    <?php if (!$mi_ultima) { ?>
                        <div class="vacio"><i class="fas fa-info-circle mr-1"></i>Aún no tiene supervisiones cerradas en el sistema.</div>
                    <?php } else { $ep = sup_estado_proxima($mi_ultima['proxima_supervision']); ?>
                        <div class="resultado-mio">
                            <div>
                                <div class="nota"><?php echo $h(sup_num($mi_ultima['porcentaje'])); ?> <small style="font-size: 15px;">puntos</small></div>
                                <div class="mt-2"><?php echo sup_categoria_tag($mi_ultima['categoria']); ?> <span class="etq ml-2"><?php echo $h($mi_ultima['codigo']); ?> · <?php echo $h(sup_fecha_larga($mi_ultima['fecha_supervision'])); ?></span></div>
                                <div class="sub-card mt-2"><b>Acción recomendada:</b> <?php echo $h($mi_ultima['accion_recomendada']); ?></div>
                                <div class="sub-card">Próxima supervisión: <b><?php echo $h(sup_fecha($mi_ultima['proxima_supervision'])); ?></b> <span class="prox <?php echo $ep[0]; ?> ml-1"><?php echo $h($ep[1]); ?></span></div>
                            </div>
                            <div class="acciones">
                                <?php echo $ver_doc($mi_ultima['idsup_supervision'], false, 'Ver / imprimir'); ?>
                                <?php if ($mi_ultima['perm']['conformidad']) { ?><button type="button" class="btn-p primario" data-accion="conformidad" data-id="<?php echo (int)$mi_ultima['idsup_supervision']; ?>" data-titulo="Tomar conocimiento de la supervisión <?php echo $h($mi_ultima['codigo']); ?>"><i class="fas fa-check"></i> Tomé conocimiento</button><?php } ?>
                            </div>
                        </div>
                        <?php if ($mi_ultima['conformidad_fecha']) { ?><p class="etq mt-2 mb-0"><i class="fas fa-check text-success mr-1"></i>Tomó conocimiento el <?php echo $h(sup_fecha($mi_ultima['conformidad_fecha'])); ?><?php echo $mi_ultima['conformidad_comentario'] ? ': «' . $h($mi_ultima['conformidad_comentario']) . '»' : ''; ?></p><?php } ?>
                    <?php } ?>
                </div>
                <?php if ($mias) { ?>
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-history mr-2"></i>Mis supervisiones</h2>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Código</th><th>Fecha</th><th>Instrumento</th><th>Resultado</th><th>Supervisores</th><th>Conformidad</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($mias as $r) { ?>
                            <tr>
                                <td><span class="codigo-poai"><?php echo $h($r['codigo']); ?></span><span class="sub-celda mt-1"><?php echo sup_estado_tag($r['estado']); ?></span></td>
                                <td><?php echo $h(sup_fecha($r['fecha_supervision'])); ?></td>
                                <td><?php echo $h($r['instrumento_nombre']); ?></td>
                                <td><?php echo $r['estado'] === 'CERRADA' ? sup_categoria_tag($r['categoria'], $r['porcentaje']) : '<span class="sub-celda" title="' . $h($r['motivo_anulacion']) . '">Anulada</span>'; ?></td>
                                <td><span class="sub-celda" style="font-size: 12px;"><?php echo $h(implode(', ', isset($sup_nombres[(int)$r['idsup_supervision']]) ? $sup_nombres[(int)$r['idsup_supervision']] : [])); ?></span></td>
                                <td><?php echo $r['conformidad_fecha'] ? $h(sup_fecha($r['conformidad_fecha'])) : ($r['perm']['conformidad'] ? '<button type="button" class="btn-p chico" data-accion="conformidad" data-id="' . (int)$r['idsup_supervision'] . '" data-titulo="Tomar conocimiento de la supervisión ' . $h($r['codigo']) . '"><i class="fas fa-check"></i> Tomé conocimiento</button>' : '—'); ?></td>
                                <td><?php echo $ver_doc($r['idsup_supervision']); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php } ?>
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-balance-scale mr-2"></i>Escala de cumplimiento</h2>
                    <div class="tabla-wrap">
                    <table class="tabla-poai">
                        <thead><tr><th>Categoría</th><th>Puntaje</th><th>Próxima supervisión</th><th>Acción recomendada</th></tr></thead>
                        <tbody>
                        <?php foreach ($SUP_ESCALA as $i => $e) { $sig = $i > 0 ? $SUP_ESCALA[$i - 1][1] : null; ?>
                            <tr><td><?php echo sup_categoria_tag($e[0]); ?></td>
                                <td style="white-space: nowrap;"><?php echo $e[1] > 0 ? '≥ ' . $e[1] . ($sig ? ' y &lt; ' . $sig : '') : '&lt; ' . $SUP_ESCALA[$i - 1][1]; ?></td>
                                <td style="white-space: nowrap;"><?php echo $e[2] === 12 ? '1 año' : $e[2] . ' meses'; ?></td><td><?php echo $h($e[3]); ?></td></tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </div>

<?php } elseif ($vista === 'instrumentos') { ?>
                <!-- ===================== INSTRUMENTOS ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><i class="fas fa-sliders-h mr-2"></i>Instrumentos de supervisión</h2>
                    <p><a class="btn-p chico" href="escala_calificacion.php?desde=supervision"><i class="fas fa-balance-scale"></i> Escalas de calificación</a> <span class="etq">Categorías, meses hasta la próxima supervisión y acción recomendada.</span></p>
                    <p class="etq">Un instrumento por nivel de Telesalud. Cada supervisión guarda una copia de las variables al crearse: lo que se cambie aquí solo afecta a las supervisiones que se creen después. Para una nueva gestión, copie los instrumentos a esa gestión y actívelos. El instrumento del técnico de la Coordinación Nacional no tiene variables: se evalúa con las actividades de su POAI aprobado.</p>
                    <?php foreach ($instrumentos as $ver => $lista) { ?>
                        <h3 class="etq mt-3" style="font-size: 14px;">Gestión <?php echo $h($ver); ?></h3>
                        <div class="tabla-wrap">
                        <table class="tabla-poai">
                            <thead><tr><th>Instrumento</th><th>Nivel</th><th>Variables</th><th>Puntaje total</th><th>Supervisiones</th><th>Activo</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($lista as $it) { $es_p = $it['tipo_datos'] === 'POAI'; $ok = $es_p || abs((float)$it['total'] - 100) < 0.001; ?>
                                <tr>
                                    <td><?php echo $h($it['nombre']); ?></td>
                                    <td><?php echo $h($it['sigla']); ?></td>
                                    <td><?php echo $es_p ? '<span class="etq">Del POAI aprobado</span>' : (int)$it['n_var']; ?></td>
                                    <td><?php echo $es_p ? '<span class="etq">Ponderación del POAI</span>' : ($ok ? sup_num($it['total']) : '<b class="text-danger" title="Debe sumar 100">' . sup_num($it['total']) . ' <i class="fas fa-exclamation-triangle"></i></b>'); ?></td>
                                    <td><?php echo (int)$it['n_sup']; ?></td>
                                    <td><?php echo $it['activo'] === 'SI' ? '<i class="fas fa-check text-success"></i> Sí' : 'No'; ?></td>
                                    <td><a class="btn-p chico" href="supervision_instrumento.php?id=<?php echo (int)$it['idsup_instrumento']; ?>"><i class="fas fa-pen"></i> Editar</a></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                        <form method="POST" action="guarda_supervision_instrumento.php" class="form-poai mt-2 d-flex flex-wrap align-items-end" style="gap: 10px;">
                            <input type="hidden" name="accion" value="copiar">
                            <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                            <input type="hidden" name="version_origen" value="<?php echo $h($ver); ?>">
                            <div><label for="cp-<?php echo $h(md5($ver)); ?>">Copiar estos instrumentos a la gestión</label>
                                <input type="text" id="cp-<?php echo $h(md5($ver)); ?>" name="version_destino" maxlength="20" placeholder="2028" style="width: 160px;" required pattern="[A-Za-z0-9.\- ]{3,20}"></div>
                            <button type="submit" class="btn-p"><i class="fas fa-copy"></i> Copiar (queda inactiva)</button>
                        </form>
                    <?php } ?>
                </div>
<?php } ?>

                <!-- Nueva supervisión -->
                <div class="modal-poai" id="modal-nueva" role="dialog" aria-modal="true" aria-labelledby="mn-titulo">
                    <form class="caja ancha vidrio form-poai" method="POST" action="guarda_supervision.php">
                        <h3 id="mn-titulo">Nueva supervisión</h3>
                        <p id="mn-persona" class="mb-3"></p>
                        <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                        <input type="hidden" name="accion" value="crear">
                        <input type="hidden" name="idusuario" id="mn-idusuario">
                        <div class="rejilla">
                            <div class="ancho">
                                <label for="mn-inst">Instrumento</label>
                                <select id="mn-inst" name="idsup_instrumento" required>
                                    <option value="">- Elija el instrumento -</option>
                                    <?php foreach ($activos as $idn => $it) { ?><option value="<?php echo (int)$it['idsup_instrumento']; ?>" data-coord="<?php echo $it['tipo_datos'] === 'COORDINACION' ? 1 : 0; ?>"><?php echo $h($it['nombre']); ?></option><?php } ?>
                                </select>
                                <div class="ayuda" id="mn-inst-ayuda">Corresponde al nivel de Telesalud registrado en sus Datos laborales.</div>
                            </div>
                            <div class="ancho" id="mn-tipo-caja">
                                <label for="mn-tipo">Cargo</label>
                                <select id="mn-tipo" name="tipo_coordinacion">
                                    <?php if ($alc['nivel'] === 'nacional') { ?><option value="DEPARTAMENTAL">Coordinador(a) Departamental</option><?php } ?>
                                    <option value="OPERATIVA">Coordinador(a) Operativo(a)</option>
                                </select>
                            </div>
                        </div>
                        <p class="etq mt-3 mb-0">Se crea un borrador con la fecha de hoy y los datos de la persona. Puede guardarlo y continuarlo después; al cerrarlo recibe su código.</p>
                        <div class="acciones mt-3" style="justify-content: flex-end;">
                            <button type="button" class="btn-p" data-cerrar>Cancelar</button>
                            <button type="submit" class="btn-p primario"><i class="fas fa-clipboard-check"></i> Comenzar</button>
                        </div>
                    </form>
                </div>

                <!-- Confirmación de acciones -->
                <div class="modal-poai" id="modal-accion" role="dialog" aria-modal="true" aria-labelledby="ma-titulo">
                    <form class="caja vidrio form-poai" method="POST" action="guarda_supervision.php">
                        <h3 id="ma-titulo"></h3>
                        <p id="ma-texto"></p>
                        <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                        <input type="hidden" name="accion" id="ma-accion">
                        <input type="hidden" name="id" id="ma-id">
                        <input type="hidden" name="volver" value="<?php echo $h($pagina . '?' . http_build_query(array_merge($_GET, ['vista' => $vista]))); ?>">
                        <div id="ma-motivo-caja"><label for="ma-motivo" id="ma-motivo-etq">Motivo</label><textarea id="ma-motivo" name="motivo" maxlength="500"></textarea></div>
                        <div class="acciones mt-3" style="justify-content: flex-end;">
                            <button type="button" class="btn-p" data-cerrar>Cancelar</button>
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
    // ---- Buscador en cascada (mismo comportamiento que Telegerencia) ----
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

    var abrir = function (m, foco) { m.classList.add('abierto'); if (foco) { foco.focus(); } };
    var cerrarTodo = function () { document.querySelectorAll('.modal-poai.abierto').forEach(function (m) { m.classList.remove('abierto'); }); };
    document.querySelectorAll('.modal-poai').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m) { cerrarTodo(); } }); });
    document.querySelectorAll('[data-cerrar]').forEach(function (b) { b.addEventListener('click', cerrarTodo); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrarTodo(); } });

    // ---- Nueva supervisión: instrumento según el nivel; cargo solo para el instrumento de coordinación ----
    var mn = document.getElementById('modal-nueva'), selInst = document.getElementById('mn-inst'), cajaTipo = document.getElementById('mn-tipo-caja'), selTipo = document.getElementById('mn-tipo');
    var verTipo = function () { var o = selInst.options[selInst.selectedIndex]; cajaTipo.style.display = o && o.getAttribute('data-coord') === '1' ? '' : 'none'; };
    selInst.addEventListener('change', verTipo);
    document.querySelectorAll('[data-nueva]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('mn-idusuario').value = b.getAttribute('data-nueva');
            document.getElementById('mn-persona').innerHTML = '<b></b>';
            document.getElementById('mn-persona').firstChild.textContent = b.getAttribute('data-nombre');
            var inst = b.getAttribute('data-inst');
            selInst.value = inst;
            document.getElementById('mn-inst-ayuda').textContent = inst ? 'Corresponde al nivel de Telesalud registrado en sus Datos laborales.' : 'La persona no tiene nivel de Telesalud en sus Datos laborales: elija el instrumento que corresponde.';
            var tipo = b.getAttribute('data-tipo');
            if (tipo && selTipo.querySelector('option[value="' + tipo + '"]')) { selTipo.value = tipo; }
            verTipo();
            abrir(mn, selInst);
        });
    });

    // ---- Acciones con confirmación ----
    var textos = {
        eliminar: ['Se eliminará el borrador con todo lo calificado. Esta acción no se puede deshacer.', false, 'Eliminar', ''],
        anular: ['La supervisión queda anulada (conserva su código) y su QR deja de ser válido. Escriba el motivo.', true, 'Anular', 'Motivo'],
        conformidad: ['Confirma que conoce el resultado de esta supervisión y los compromisos asumidos. Puede dejar un comentario (opcional).', false, 'Tomé conocimiento', 'Comentario (opcional)']
    };
    var ma = document.getElementById('modal-accion'), motivo = document.getElementById('ma-motivo');
    document.querySelectorAll('[data-accion]').forEach(function (b) {
        b.addEventListener('click', function () {
            var acc = b.getAttribute('data-accion'), t = textos[acc];
            document.getElementById('ma-titulo').textContent = b.getAttribute('data-titulo');
            document.getElementById('ma-texto').textContent = t[0];
            document.getElementById('ma-accion').value = acc;
            document.getElementById('ma-id').value = b.getAttribute('data-id');
            document.getElementById('ma-motivo-caja').style.display = t[3] ? '' : 'none';
            document.getElementById('ma-motivo-etq').textContent = t[3];
            motivo.required = t[1]; motivo.value = '';
            document.getElementById('ma-ok').textContent = t[2];
            abrir(ma, t[3] ? motivo : document.getElementById('ma-ok'));
        });
    });
});
</script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
