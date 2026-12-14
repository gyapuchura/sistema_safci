<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';

// =========================================================================
// TELEGERENCIA · formulario del POAI (un solo formulario por pasos; se guarda en cualquier momento)
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$h = 'poai_h';
if (!poai_disponible($link)) { header('Location: telegerencia.php'); exit; }

$p = poai_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0);
if (!$p) { poai_aviso('error', 'El POAI no existe.'); header('Location: telegerencia.php?tab=mi'); exit; }
$perm = poai_permisos($link, $p, $idusuario_ss);
if (!$perm['editar']) {
    poai_aviso('info', 'Este POAI no se puede modificar en su estado actual (' . $p['estado'] . '). Puede verlo o imprimirlo.');
    header('Location: telegerencia.php?tab=mi&gestion=' . (int)$p['gestion']); exit;
}

$es_coord = poai_es_coordinacion($link, $p['idnivel_telesalud']);
// Técnico Coordinación Nacional: modelo POAI NACIONAL (funciones y resultados, procesos con resultado; sin grupos prioritarios)
$es_tec = poai_es_tecnico($link, $p['idnivel_telesalud']);
$pesos = poai_pesos($p['pesos']);
$vac = poai_vacaciones($p['vacaciones']);
$paso = isset($_GET['paso']) ? max(1, min(6, (int)$_GET['paso'])) : 1;
$csrf = poai_csrf();
$gestion_pie = date('Y');
$yo = poai_persona($link, $idusuario_ss);

// El peso de cada componente lo fija la plantilla; la ponderación de cada actividad la ajusta la persona (se muestra la sugerida)
$pond_sug = [];
$plantilla = poai_plantilla_leer($link, $p['idpoai_plantilla']);
if ($plantilla) {
    $peso_pl = array_column(poai_pesos($plantilla['pesos']), 'p', 'c');
    foreach ($pesos as $i => $c) { if (isset($peso_pl[$c['c']])) { $pesos[$i]['p'] = (int)$peso_pl[$c['c']]; } }
    foreach ($plantilla['actividades'] as $x) {
        if ($x['bloque'] === 'ACTIVIDAD' && $x['ponderacion'] !== null) { $pond_sug[$x['componente'] . '|' . mb_strtolower(trim($x['actividad']))] = (int)$x['ponderacion']; }
    }
}

// OTRAS ACTIVIDADES siempre al final (no es un componente propio de Telesalud)
usort($pesos, function ($x, $y) { return ($x['c'] === 'OTRAS ACTIVIDADES') - ($y['c'] === 'OTRAS ACTIVIDADES'); });
// Ícono y color de cada componente, para distinguirlos a simple vista
$COMP_ESTILO = ['TELEMEDICINA' => ['fa-stethoscope', '37, 99, 235'], 'TELEEDUCACIÓN' => ['fa-chalkboard-teacher', '124, 58, 237'],
    'TELEGERENCIA' => ['fa-briefcase', '13, 148, 136'], 'TELEEPIDEMIOLOGÍA' => ['fa-chart-area', '217, 119, 6'],
    'MONITOREO DE RECURSOS HUMANOS' => ['fa-user-check', '219, 39, 119'], 'OTRAS ACTIVIDADES' => ['fa-th-large', '107, 114, 128'],
    'PROCESOS Y ACTIVIDADES' => ['fa-project-diagram', '13, 110, 160']];
$comp_estilo = function ($c) use ($COMP_ESTILO) { return isset($COMP_ESTILO[$c]) ? $COMP_ESTILO[$c] : ['fa-layer-group', '78, 115, 223']; };
// Sugerencias para "Agregar actividad": procesos que se cuentan solos según el nivel (se ocultan los que ya tiene el POAI)
$sug_comp = function ($c) use ($p, $POAI_INDICADORES) {
    $out = [];
    foreach (poai_sugerencias($p['idnivel_telesalud'], $c) as $k) { $out[] = ['k' => $k, 't' => $POAI_INDICADORES[$k]]; }
    return $out;
};

// Actividades agrupadas por componente (las de un componente que ya no existe van al primero)
$por_comp = array_fill_keys(array_column($pesos, 'c'), []);
foreach ($p['actividades'] as $a) {
    $c = isset($por_comp[$a['componente']]) ? $a['componente'] : ($pesos ? $pesos[0]['c'] : '');
    $por_comp[$c][] = $a;
}

$pasos = [1 => ['Identificación', 'fa-id-badge'], 2 => ['Relaciones', 'fa-project-diagram'], 3 => ['Actividades y cronograma', 'fa-tasks'],
    4 => $es_tec ? ['Funciones y resultados', 'fa-bullseye'] : ['Grupos prioritarios', 'fa-users'], 5 => ['Requisitos y análisis', 'fa-clipboard-list'], 6 => ['Revisar y enviar', 'fa-paper-plane']];

// Fila de actividad (también se usa como modelo vacío para "Agregar actividad", con $nueva = true)
//   La periodicidad la fija la plantilla (solo se elige en las actividades que agrega la persona).
//   La persona pone la meta de cada periodo (por mes, por trimestre...) y la meta anual se suma sola.
function poai_fila_actividad($clave, $a, $componente, $vac, $nueva = false) {
    global $POAI_PERIODOS, $POAI_MESES, $POAI_INDICADORES, $POAI_UNIDAD, $pond_sug, $es_tec;
    $n = 'act[' . $clave . ']';
    $k_sug = $componente . '|' . mb_strtolower(trim((string)$a['actividad']));
    $sug = !$nueva && isset($pond_sug[$k_sug]) ? (string)$pond_sug[$k_sug] : '';
    $per = isset($POAI_PERIODOS[$a['periodicidad']]) ? $a['periodicidad'] : 'MENSUAL';
    $total = 0; for ($m = 1; $m <= 12; $m++) { $total += (int)$a[sprintf('meta_%02d', $m)]; } ?>
    <div class="act<?php echo $nueva ? ' nueva' : ''; ?>" data-clave="<?php echo poai_h($clave); ?>" data-per="<?php echo $per; ?>" data-ind="<?php echo poai_h((string)$a['indicador']); ?>">
        <input type="hidden" name="<?php echo $n; ?>[componente]" value="<?php echo poai_h($componente); ?>">
        <?php if ($nueva) { ?>
        <input type="hidden" class="ind" name="<?php echo $n; ?>[indicador]" value="">
        <div class="sug-fila">
            <label><i class="fas fa-magic"></i> Elegir actividad</label>
            <select class="sug-act" aria-label="Elegir una actividad sugerida"></select>
            <span class="ayuda">Las de la lista se cuentan solas en el avance.</span>
        </div>
        <?php } ?>
        <div class="act-cab">
            <div class="act-txt">
                <label>Actividad</label>
                <textarea name="<?php echo $n; ?>[actividad]" rows="1" maxlength="255" required><?php echo poai_h($a['actividad']); ?></textarea>
            </div>
            <button type="button" class="btn-p chico peligro quitar" title="Quitar esta actividad" aria-label="Quitar esta actividad"><i class="fas fa-trash-alt"></i></button>
        </div>
        <?php if ($es_tec) { ?>
        <div class="act-res"><label>Resultado</label><textarea name="<?php echo $n; ?>[resultado]" rows="1" maxlength="500" class="res" placeholder="Ej.: Documento revisado y actualizado"><?php echo poai_h(isset($a['resultado']) ? $a['resultado'] : ''); ?></textarea></div>
        <?php } ?>
        <div class="act-datos">
            <div><label>Ponderación %</label><input type="number" class="pond" name="<?php echo $n; ?>[ponderacion]" min="0" max="100" value="<?php echo $a['ponderacion'] === null ? '' : (int)$a['ponderacion']; ?>" placeholder="—" data-sug="<?php echo $sug; ?>"><div class="vale"></div></div>
            <div><label>Periodicidad</label>
                <?php if ($nueva) { ?>
                    <select class="per" name="<?php echo $n; ?>[periodicidad]"><?php foreach ($POAI_PERIODOS as $k => $t) { ?><option value="<?php echo $k; ?>"<?php echo $per === $k ? ' selected' : ''; ?>><?php echo $t; ?></option><?php } ?></select>
                <?php } else { ?>
                    <span class="per-fija" title="Definida para su nivel de Telesalud"><i class="fas fa-lock"></i><?php echo poai_h($POAI_PERIODOS[$per]); ?></span>
                <?php } ?>
            </div>
            <div><label class="etq-meta"><?php echo $per === 'ANUAL' ? 'Meta del año' : 'Meta ' . poai_h($POAI_UNIDAD[$per]); ?></label>
                <input type="number" class="meta-per" name="<?php echo $n; ?>[meta_periodo]" min="0" value="<?php echo (int)$a['meta_periodo']; ?>"></div>
            <div><label><?php echo $es_tec ? 'Medio de verificación' : 'Fuente de verificación'; ?></label><input type="text" name="<?php echo $n; ?>[fuente]" maxlength="255" value="<?php echo poai_h($a['fuente']); ?>" placeholder="<?php echo $es_tec ? 'Ej.: Informe técnico, carpeta en NAS' : 'Plataforma de Telesalud'; ?>"></div>
        </div>
        <div class="crono">
            <div class="meta-anual"><label>Meta anual</label>
                <b class="anual"><?php echo $total; ?></b></div>
            <?php for ($m = 1; $m <= 12; $m++) { ?>
                <?php $es_vac = in_array($m, $vac, true); ?><div class="mes<?php echo $es_vac ? ' vac' : ''; ?>" data-mes="<?php echo $m; ?>"><label><?php echo $POAI_MESES[$m]; ?></label><input type="number" class="m" name="<?php echo $n; ?>[m<?php echo $m; ?>]" min="0" value="<?php echo $es_vac ? '' : (int)$a[sprintf('meta_%02d', $m)]; ?>"<?php echo $es_vac ? ' readonly placeholder="V" title="Mes de vacación"' : ''; ?>></div>
            <?php } ?>
            <div class="total"><label>Total</label><b><?php echo $total; ?></b></div>
        </div>
        <?php if (!empty($a['indicador']) && isset($POAI_INDICADORES[$a['indicador']])) { ?>
            <div class="auto"><i class="fas fa-sync-alt"></i> El avance se calculará solo con los registros del sistema (<?php echo poai_h($POAI_INDICADORES[$a['indicador']]); ?>).</div>
        <?php } elseif ($nueva) { ?>
            <div class="auto" hidden><i class="fas fa-sync-alt"></i> El avance se calculará solo con los registros del sistema (<span class="auto-nom"></span>).</div>
        <?php } ?>
    </div>
<?php }

$vacia = ['actividad' => '', 'resultado' => '', 'ponderacion' => null, 'periodicidad' => 'MENSUAL', 'meta_texto' => '', 'fuente' => '', 'indicador' => '', 'meta_periodo' => 0];
for ($m = 1; $m <= 12; $m++) { $vacia[sprintf('meta_%02d', $m)] = 0; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - POAI <?php echo (int)$p['gestion']; ?></title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); ?>
    <style>
        .px .pasos { display: flex; flex-wrap: wrap; gap: 4px; padding: 5px; border-radius: 999px; margin-bottom: var(--gap); }
        .px .pasos button { display: inline-flex; align-items: center; gap: 7px; padding: 8px 14px; border-radius: 999px; border: 0; background: transparent; font-family: inherit; font-size: 12.5px; font-weight: 500; color: var(--n-700); cursor: pointer; }
        .px .pasos button .num { width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; background: rgba(var(--p-rgb), .1); }
        .px .pasos button:hover { background: rgba(var(--p-rgb), .08); color: var(--p-osc); }
        .px .pasos button.activo { background: var(--p); color: #fff; box-shadow: 0 4px 14px rgba(var(--p-rgb), .35); }
        .px .pasos button.activo .num { background: rgba(255, 255, 255, .25); }
        .px .paso { display: none; padding: 22px 24px; margin-bottom: var(--gap); }
        .px .paso.activo { display: block; animation: pxAparece .35s cubic-bezier(.2, .8, .2, 1) both; }
        .px .paso h2 { font-size: 19px; font-weight: 500; color: var(--p-osc); margin: 0 0 4px; }
        .px .paso .intro { font-size: 13px; color: var(--n-700); margin-bottom: 18px; }
        /* Cada componente es una tarjeta con su color e ícono; OTRAS ACTIVIDADES va al final, en gris */
        .px .componente { --cc: 78, 115, 223; border: 1px solid rgba(var(--cc), .35); border-left: 6px solid rgb(var(--cc)); border-radius: 18px; padding: 0 16px 16px; margin-bottom: 26px;
            background: rgba(255, 255, 255, .7); box-shadow: 0 10px 24px -18px rgba(var(--cc), .9); scroll-margin-top: 90px; }
        .px .comp-cab { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin: 0 -16px 12px; padding: 12px 16px; border-radius: 0 12px 0 0;
            background: linear-gradient(90deg, rgba(var(--cc), .13), rgba(var(--cc), .03)); border-bottom: 1px solid rgba(var(--cc), .2); }
        .px .comp-ico { width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgb(var(--cc)); color: #fff; font-size: 17px; flex-shrink: 0; }
        .px .comp-tit { margin-right: auto; }
        .px .comp-tit small { display: block; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: rgba(var(--cc), .9); }
        .px .comp-cab h3 { font-size: 18px; font-weight: 700; color: rgb(var(--cc)); margin: 0; letter-spacing: .01em; }
        .px .comp-cab .peso-comp { font-size: 15px; font-weight: 700; color: rgb(var(--cc)); background: rgba(var(--cc), .1); }
        .px .componente .act-cab { background: rgba(var(--cc), .08); border-left-color: rgb(var(--cc)); }
        .px .componente .act-txt label { color: rgb(var(--cc)) !important; }
        .px .form-poai .componente .act-txt textarea { border-color: rgba(var(--cc), .4); }
        .px .componente .agregar { background: rgba(var(--cc), .1); color: rgb(var(--cc)); }
        .px .componente .agregar:hover { background: rgba(var(--cc), .2); color: rgb(var(--cc)); }
        .px .componente.otras { background: rgba(248, 249, 250, .85); }
        .px .separa-otras { display: flex; align-items: center; gap: 12px; margin: 6px 0 16px; color: var(--n-700); font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
        .px .separa-otras::before, .px .separa-otras::after { content: ''; flex: 1; border-top: 2px dashed rgba(107, 114, 128, .35); }
        .px .mapa-comp { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .px .mapa-comp a { display: inline-flex; align-items: center; gap: 7px; padding: 6px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600; text-decoration: none;
            color: rgb(var(--cc)); background: rgba(var(--cc), .09); border: 1px solid rgba(var(--cc), .25); }
        .px .mapa-comp a:hover { background: rgba(var(--cc), .18); }
        .px .mapa-comp .mapa-etq { align-self: center; font-size: 12px; color: var(--n-700); margin-right: 2px; }
        .px .mapa-comp a b { padding: 1px 8px; border-radius: 999px; background: rgb(var(--cc)); color: #fff; font-size: 11.5px; }
        .px .sug-fila { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-bottom: 8px; padding: 8px 12px; border-radius: 12px; background: rgba(var(--cc), .06); border: 1px dashed rgba(var(--cc), .4); }
        .px .sug-fila label { margin: 0 !important; font-weight: 600; color: rgb(var(--cc)) !important; white-space: nowrap; }
        .px .form-poai .sug-fila select { width: auto; min-width: 260px; flex: 0 1 360px; }
        .px .sug-fila .ayuda { margin: 0 !important; }
        .px .form-poai .act-txt textarea[readonly] { background: rgba(var(--cc), .05); cursor: default; }
        .px .form-poai input.pond::placeholder { color: #a7adb8; font-weight: 600; opacity: 1; }
        .px .comp-cab .chico-campo { width: 120px; }
        .px .suma { font-size: 12px; font-weight: 500; padding: 4px 11px; border-radius: 999px; background: rgba(var(--p-rgb), .08); color: var(--n-700); margin-bottom: 6px; }
        .px .suma.ok { background: rgba(var(--ok-rgb), .14); color: #13855c; }
        .px .suma.mal { background: rgba(var(--err-rgb), .1); color: var(--err-osc); }
        .px .suma.falta { background: rgba(var(--warn-rgb), .2); color: #8a6100; }
        .px .act { border-top: 1px dashed rgba(var(--p-rgb), .32); padding: 14px 0 10px; }
        .px .act-cab { display: flex; gap: 10px; align-items: center; background: #e7f5ec; border-left: 4px solid #2e9e5b; border-radius: 12px; padding: 6px 10px 6px 12px; }
        .px .act-txt { flex: 1; display: flex; align-items: center; gap: 10px; }
        .px .act-txt label { margin: 0 !important; color: #1d6b3e !important; white-space: nowrap; }
        .px .form-poai .act-txt textarea { min-height: 0 !important; height: 36px; padding: 7px 12px; resize: none; overflow: hidden; background: rgba(255, 255, 255, .85); border-color: rgba(46, 158, 91, .45); }
        .px .act-cab .quitar { margin-top: 0; }
        .px .act-datos { display: grid; grid-template-columns: 110px 140px 110px 1fr; gap: 10px; margin-top: 8px; }
        @media (max-width: 767.98px) { .px .act-datos { grid-template-columns: 1fr 1fr; } .px .act-datos > div:last-child { grid-column: 1 / -1; } }
        .px .act-datos input.meta-per { text-align: center; font-weight: 600; }
        .px .crono { display: grid; grid-template-columns: 150px repeat(12, minmax(46px, 1fr)) 60px; gap: 6px; margin-top: 10px; align-items: end; }
        @media (max-width: 991.98px) { .px .crono { grid-template-columns: repeat(6, 1fr); } .px .crono .meta-anual { grid-column: 1 / -1; } }
        .px .crono input { padding: 6px 4px !important; text-align: center; }
        .px .crono .meta-anual b.anual { font-size: 20px; font-weight: 600; color: var(--p-osc); min-width: 34px; }
        .px .act-txt textarea { font-weight: 600; color: var(--n-900); }
        .px .per-fija { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px; border-radius: 12px; background: rgba(var(--p-rgb), .07); color: var(--n-700); font-size: 13px; font-weight: 500; }
        .px .per-fija i { font-size: 10px; opacity: .6; }
        .px .vale { font-size: 11px; color: var(--n-700); margin: 3px 0 0 2px; line-height: 1.3; }
        .px .vale.cambiado { color: #8a6100; }
        .px .form-poai input.pond.cambiado { border-color: #e0a800; background: #fffbea; }
        .px .comp-cab .chico-campo.ancho-peso { width: 130px; }
        .px .candado { font-size: 9px; opacity: .6; }
        .px .ayuda-icono { color: var(--warn); cursor: help; font-size: 13px; }
        .px .guardado { font-size: 12px; color: var(--n-700); display: inline-flex; align-items: center; gap: 6px; }
        .toast-guardado { position: fixed; right: 24px; bottom: 90px; z-index: 1080; display: flex; align-items: center; gap: 10px; padding: 12px 20px; border-radius: 14px;
            background: #1cc88a; color: #fff; font-size: 14px; font-weight: 600; box-shadow: 0 12px 28px -10px rgba(19, 133, 92, .7);
            opacity: 0; visibility: hidden; transform: translateY(12px); transition: opacity .25s, transform .25s, visibility .25s; pointer-events: none; }
        .toast-guardado i { font-size: 18px; }
        .toast-guardado.visible { opacity: 1; visibility: visible; transform: none; }
        @media (max-width: 575.98px) { .toast-guardado { left: 16px; right: 16px; bottom: 80px; justify-content: center; } }
        .px .guardado.error { color: var(--err-osc); }
        .px .crono .mes label, .px .crono .total label { text-align: center; margin-left: 0 !important; }
        .px .crono .mes.vac input { background: repeating-linear-gradient(135deg, rgba(var(--warn-rgb), .22) 0 6px, rgba(255, 255, 255, .9) 6px 12px) !important; }
        .px .crono .mes.vac input::placeholder { color: #8a6100; font-weight: 700; opacity: 1; }
        .px .meses-trabajo { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
        .px .meses-trabajo label { margin: 0 !important; }
        .px .meses-trabajo input { display: none; }
        .px .meses-trabajo span { display: inline-block; padding: 7px 16px; border-radius: 999px; border: 1px solid var(--borde); font-size: 13px; font-weight: 500; cursor: pointer; background: #fff; color: var(--n-700); }
        .px .meses-trabajo input:checked + span { background: var(--p); border-color: var(--p); color: #fff; }
        .px #elige-vac.falta-mes .vacaciones span { border-color: var(--err, #e74a3b); }
        .px #elige-vac.oculto { display: none; }
        .px .crono .total b { display: block; text-align: center; font-size: 16px; font-weight: 600; padding: 6px 0; color: var(--p-osc); }
        .px .auto { font-size: 12px; color: #1d6f7c; margin-top: 8px; }
        .px .vacaciones { display: flex; flex-wrap: wrap; gap: 6px; }
        .px .vacaciones label { margin: 0 !important; }
        .px .vacaciones input { display: none; }
        .px .vacaciones span { display: inline-block; padding: 6px 12px; border-radius: 999px; border: 1px solid var(--borde); font-size: 12.5px; font-weight: 500; cursor: pointer; color: var(--n-700); background: #fff; }
        .px .vacaciones input:checked + span { background: var(--warn); border-color: var(--warn); color: var(--n-900); }
        .px .vacaciones input:focus-visible + span { box-shadow: 0 0 0 3px rgba(var(--p-rgb), .25); }
        .px .barra-acciones { position: sticky; bottom: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; padding: 12px 18px; margin-bottom: var(--gap); }
        .px .fijo { font-size: 13px; background: rgba(var(--p-rgb), .04); border-radius: 14px; padding: 12px 16px; margin-bottom: 12px; }
        .px .fijo ul { margin: 6px 0 0; padding-left: 18px; }
        .px .revision li { margin-bottom: 6px; font-size: 13.5px; }
        .px .revision li.ok { color: #13855c; } .px .revision li.mal { color: var(--err-osc); }
        .px table.prio td { padding: 6px 6px; } .px table.prio input { min-width: 80px; }
        .px .fuente-fija { display: inline-block; font-size: 12.5px; color: var(--n-700); background: rgba(var(--p-rgb), .06); border-radius: 999px; padding: 5px 12px; white-space: nowrap; }
        .px .form-poai .falta, .px .form-poai .falta:focus { border: 1.5px solid var(--err, #e74a3b) !important; box-shadow: 0 0 0 3px rgba(var(--err-rgb, 231, 74, 59), .18) !important; background: #fff6f5 !important; transition: none !important; }
        .px .pasos button.con-falta .num { background: var(--err-osc, #c0392b); color: #fff; }
        .px .aviso-faltas { flex-basis: 100%; display: none; font-size: 13px; color: var(--err-osc, #c0392b); background: #fff6f5; border-radius: 12px; padding: 8px 12px; }
        .px .aviso-faltas.visible { display: block; }
        .px .revision li.mal { cursor: pointer; } .px .revision li.mal:hover { text-decoration: underline; }
        .px .zona-enviar { display: none; padding: 16px 20px; margin-bottom: var(--gap); text-align: center; }
        .px .zona-enviar.visible { display: block; }
        .px .act-res { display: flex; align-items: flex-start; gap: 10px; margin-top: 8px; }
        .px .act-res label { margin: 8px 0 0 !important; white-space: nowrap; min-width: 70px; }
        .px .form-poai .act-res textarea, .px .form-poai table.fun textarea { min-height: 0 !important; height: 36px; padding: 7px 12px; resize: none; overflow: hidden; }
        .px table.fun td { vertical-align: top; padding: 6px 5px; }
        .px table.fun td.num-f { font-weight: 600; color: var(--p-osc); padding-top: 14px; width: 26px; }
        .px table.fun input.pond-f { width: 80px; text-align: center; font-weight: 600; }
        .px .zona-enviar p { font-size: 13px; color: var(--n-700); margin: 0 0 10px; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <?php tm_cargador('Cargando POAI'); ?>
                <div class="encabezado aparece">
                    <div>
                        <h1>POAI <?php echo (int)$p['gestion']; ?></h1>
                        <div class="meta">
                            <span><i class="fas fa-file-signature mr-1"></i><?php echo $h(poai_titulo_doc($p)); ?></span>
                            <span><i class="fas fa-barcode mr-1"></i><?php echo $p['codigo'] ? $h($p['codigo']) : 'BORRADOR — sin código'; ?></span>
                            <?php echo poai_estado_tag($p['estado']); ?>
                        </div>
                    </div>
                    <?php poai_nav($link, 'mi'); ?>
                </div>
                <?php poai_aviso_html(); ?>
                <?php if ($p['estado'] === 'OBSERVADO' && $p['motivo_observacion']) { ?>
                    <div class="aviso-poai info"><i class="fas fa-exclamation-circle"></i><div><b>Observación de su coordinación:</b> <?php echo $h($p['motivo_observacion']); ?></div></div>
                <?php } ?>

                <nav class="pasos vidrio" aria-label="Pasos del POAI">
                    <?php foreach ($pasos as $n => $ps) { ?>
                        <button type="button" data-paso="<?php echo $n; ?>"<?php echo $n === $paso ? ' class="activo" aria-current="step"' : ''; ?>><span class="num"><?php echo $n; ?></span><?php echo $h($ps[0]); ?></button>
                    <?php } ?>
                </nav>

                <form id="form-poai" class="form-poai" method="POST" action="guarda_poai.php" novalidate>
                    <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                    <input type="hidden" name="idpoai" value="<?php echo (int)$p['idpoai']; ?>">
                    <input type="hidden" name="paso" id="paso" value="<?php echo $paso; ?>">
                    <input type="hidden" name="accion" id="accion" value="guardar">

                    <!-- ===================== 1. IDENTIFICACIÓN ===================== -->
                    <section class="paso vidrio" data-paso="1">
                        <h2>I. Identificación del puesto</h2>
                        <p class="intro">Revise sus datos. Los que tienen candado vienen de su registro de personal.</p>
                        <div class="rejilla">
                            <div class="ancho"><label>Nombre del ocupante</label><input type="text" value="<?php echo $h($p['nombre_ocupante']); ?>" readonly></div>
                            <div class="ancho"><label for="titulo_cargo">Título del cargo</label><input type="text" id="titulo_cargo" name="titulo_cargo" maxlength="255" value="<?php echo $h($p['titulo_cargo']); ?>" required></div>
                            <?php if ($es_tec) { ?>
                            <div class="ancho"><label for="componente_area">Nombre del componente / área</label><input type="text" id="componente_area" name="componente_area" maxlength="150" value="<?php echo $h((string)$p['componente_area']); ?>" placeholder="Ej.: Componente de Teleepidemiología" required></div>
                            <?php } ?>
                            <div class="ancho"><label for="lugar_trabajo"><?php echo $es_tec ? 'Unidad organizacional' : 'Lugar de trabajo'; ?></label><input type="text" id="lugar_trabajo" name="lugar_trabajo" maxlength="255" value="<?php echo $h($p['lugar_trabajo']); ?>" required></div>
                            <div><label for="codigo_funcionario">Código</label><input type="text" id="codigo_funcionario" name="codigo_funcionario" maxlength="60" value="<?php echo $h($p['codigo_funcionario']); ?>" placeholder="4589123-BM-2087"><div class="ayuda">Su código de personal<?php echo $es_tec ? ' (opcional)' : ''; ?>.</div></div>
                            <div><label for="item">Ítem <i class="fas fa-lock candado" aria-hidden="true"></i><?php if (trim((string)$p['item']) === '') { ?> <span class="ayuda-icono" tabindex="0" title="Complete este dato en ACTUALIZAR REGISTRO SAFCI › LUGARES DE TRABAJO" aria-label="Complete este dato en ACTUALIZAR REGISTRO SAFCI, LUGARES DE TRABAJO"><i class="fas fa-question-circle"></i></span><?php } ?></label>
                                <input type="text" id="item" value="<?php echo $h($p['item']); ?>" readonly placeholder="Sin ítem registrado" title="Se toma de sus Datos laborales"></div>
                            <div><label for="categoria">Categoría</label><input type="text" id="categoria" name="categoria" maxlength="60" value="<?php echo $h($p['categoria']); ?>"><div class="ayuda"><?php echo $es_tec ? 'Ej.: Técnico Administrativo.' : 'Ej.: Operativo.'; ?></div></div>
                            <?php if (!$es_tec) { ?><div><label for="nivel_atencion">Nivel de atención <i class="fas fa-lock candado" aria-hidden="true"></i></label><input type="text" id="nivel_atencion" value="<?php echo $h($p['nivel_atencion']); ?>" readonly title="Nivel del establecimiento donde trabaja (no es el nivel de Telesalud)"></div><?php } ?>
                            <?php if ($es_tec) { ?>
                            <div><label for="nombre_superior">Nombre del inmediato superior</label><input type="text" id="nombre_superior" name="nombre_superior" maxlength="200" value="<?php echo $h((string)$p['nombre_superior']); ?>" required></div>
                            <div><label for="inmediato_superior">Puesto del inmediato superior</label><input type="text" id="inmediato_superior" name="inmediato_superior" maxlength="255" value="<?php echo $h($p['inmediato_superior']); ?>" required></div>
                            <div class="ancho"><label for="supervision_descriptivo">Ejerce supervisión directa (descriptivo) <span class="etq" style="font-weight: 400;">· opcional</span></label><textarea id="supervision_descriptivo" name="supervision_descriptivo" rows="4" placeholder="Uno por línea. Ej.:&#10;Coordinador(a) Departamental de Telesalud&#10;Médicos Operativos"><?php echo $h((string)$p['supervision_descriptivo']); ?></textarea><div class="ayuda">A quiénes supervisa o da seguimiento. Déjelo vacío si no supervisa a nadie.</div></div>
                            <?php } else { ?>
                            <div class="ancho"><label for="inmediato_superior">Inmediato superior</label><input type="text" id="inmediato_superior" name="inmediato_superior" maxlength="255" value="<?php echo $h($p['inmediato_superior']); ?>" required><div class="ayuda">Cargo de quien supervisa su trabajo.</div></div>
                            <?php } ?>
                            <?php if ($es_coord) { ?>
                                <div><label for="tipo_coordinacion">Coordinación</label>
                                    <select id="tipo_coordinacion" name="tipo_coordinacion">
                                        <option value="DEPARTAMENTAL"<?php echo $p['tipo_coordinacion'] !== 'OPERATIVA' ? ' selected' : ''; ?>>Coordinación Departamental</option>
                                        <option value="OPERATIVA"<?php echo $p['tipo_coordinacion'] === 'OPERATIVA' ? ' selected' : ''; ?>>Coordinación Operativa</option>
                                    </select>
                                    <div class="ayuda">El POAI de la Coordinación Departamental lo aprueba la Coordinación Nacional; el de la Operativa, la Departamental.</div></div>
                                <div><label>Supervisión directa (Tele 3 / Tele 2 / Tele 1)</label>
                                    <div class="d-flex" style="gap: 8px;">
                                        <?php foreach ([3, 2, 1] as $n) { ?><input type="number" name="sup_tele<?php echo $n; ?>" min="0" value="<?php echo $p['sup_tele' . $n] === null ? '' : (int)$p['sup_tele' . $n]; ?>" title="Tele <?php echo $n; ?>" aria-label="Tele <?php echo $n; ?>"><?php } ?>
                                    </div>
                                    <div class="ayuda">Sugerido con el Personal de Telesalud activo de su departamento.</div></div>
                            <?php } ?>
                        </div>
                    </section>

                    <!-- ===================== 2. RELACIONES ===================== -->
                    <section class="paso vidrio" data-paso="2">
                        <h2><?php echo $es_tec ? 'Relaciones de comunicación y coordinación' : 'Relaciones de trabajo'; ?></h2>
                        <p class="intro">¿Con quién coordina su trabajo? Escriba una por línea.</p>
                        <div class="rejilla">
                            <div><label for="relaciones_intra"><?php echo $es_tec ? 'Relaciones internas' : 'Intrainstitucionales'; ?></label><textarea id="relaciones_intra" name="relaciones_intra" rows="7" placeholder="Ej.: Dirección del establecimiento&#10;Servicio de Emergencias"><?php echo $h($p['relaciones_intra']); ?></textarea><div class="ayuda">Áreas o servicios de su establecimiento y red.</div></div>
                            <div><label for="relaciones_inter"><?php echo $es_tec ? 'Relaciones externas' : 'Interinstitucionales'; ?></label><textarea id="relaciones_inter" name="relaciones_inter" rows="7" placeholder="Ej.: SEDES&#10;Gobierno Autónomo Municipal"><?php echo $h($p['relaciones_inter']); ?></textarea><div class="ayuda">Otras instituciones: SEDES, municipio, etc.</div></div>
                        </div>
                    </section>

                    <!-- ===================== 3. ACTIVIDADES Y CRONOGRAMA ===================== -->
                    <section class="paso vidrio" data-paso="3">
                        <h2><?php echo $es_tec ? 'Procesos y actividades, y cronograma' : 'III. Resultados: componentes, actividades y cronograma'; ?></h2>
                        <p class="intro">Cada sección tiene una <b>ponderación total de 100%</b> que se reparte entre sus actividades. Ya viene repartida según la carga de cada actividad; ajústela a la realidad de su establecimiento, cuidando que sume 100. Escriba la <b>meta</b> de cada periodo: el cronograma y la meta anual se llenan solos. El porcentaje de cada sección en la nota del POAI aparece en los botones de abajo.</p>
                        <div class="fijo">
                            <label class="mb-2" style="margin-left: 0;">¿En cuántos meses programa sus metas?</label>
                            <div class="meses-trabajo" role="radiogroup" aria-label="Meses de trabajo">
                                <label><input type="radio" name="meses_trabajo" value="12"<?php echo !$vac ? ' checked' : ''; ?>><span>12 meses</span></label>
                                <label><input type="radio" name="meses_trabajo" value="11"<?php echo $vac ? ' checked' : ''; ?>><span>11 meses (1 mes de vacación)</span></label>
                            </div>
                            <div id="elige-vac"<?php echo $vac ? '' : ' class="oculto"'; ?>>
                            <div class="ayuda mb-2" style="margin-left: 0;">Elija el mes de vacación: queda con <b>V</b> y la meta se reparte en los otros meses. También puede escribir <b>V</b> en la casilla de un mes.</div>
                            <div class="vacaciones">
                                <?php foreach ($POAI_MESES as $m => $t) { ?>
                                    <label><input type="checkbox" name="vacaciones[]" value="<?php echo $m; ?>"<?php echo in_array($m, $vac, true) ? ' checked' : ''; ?>><span><?php echo $t; ?></span></label>
                                <?php } ?>
                            </div>
                            </div>
                        </div>
                        <nav class="mapa-comp" aria-label="Componentes del POAI"><span class="mapa-etq">Peso de cada sección en la nota:</span>
                            <?php foreach ($pesos as $i => $c) { $es = $comp_estilo($c['c']); ?>
                                <a href="#comp-<?php echo $i; ?>" style="--cc: <?php echo $es[1]; ?>;" title="Esta sección vale <?php echo (int)$c['p']; ?>% de la nota del POAI (definido por el modelo)"><i class="fas <?php echo $es[0]; ?>"></i><?php echo $h($c['c']); ?><b><?php echo (int)$c['p']; ?>%</b></a>
                            <?php } ?>
                        </nav>
                        <?php $n_comp = count($pesos); foreach ($pesos as $i => $c) { $es = $comp_estilo($c['c']); $otras = $c['c'] === 'OTRAS ACTIVIDADES'; ?>
                        <?php if ($otras && $i > 0) { ?><div class="separa-otras"><span>Además de los componentes de Telesalud</span></div><?php } ?>
                        <div class="componente<?php echo $otras ? ' otras' : ''; ?>" id="comp-<?php echo $i; ?>" style="--cc: <?php echo $es[1]; ?>;" data-comp="<?php echo $h($c['c']); ?>" data-peso="<?php echo (int)$c['p']; ?>" data-sug="<?php echo $h(json_encode($sug_comp($c['c']), JSON_UNESCAPED_UNICODE)); ?>">
                            <div class="comp-cab">
                                <span class="comp-ico"><i class="fas <?php echo $es[0]; ?>"></i></span>
                                <div class="comp-tit"><small><?php echo $otras ? 'Otras actividades' : 'Componente ' . ($i + 1) . ' de ' . ($n_comp - (isset($por_comp['OTRAS ACTIVIDADES']) ? 1 : 0)); ?></small><h3><?php echo $h($c['c']); ?></h3></div>
                                <div class="chico-campo ancho-peso"><label>Ponderación total</label><span class="per-fija peso-comp" title="Reparta este 100% entre las actividades de la sección">100%</span></div>
                                <div class="chico-campo"><label>Tipo</label><span class="per-fija" title="Definido por el modelo del POAI"><i class="fas fa-lock"></i><?php echo $c['t'] === 'C' ? 'Continuo' : 'Específico'; ?></span></div>
                                <span class="suma suma-pond"></span>
                            </div>
                            <div class="lista-act">
                                <?php foreach ($por_comp[$c['c']] as $a) { poai_fila_actividad($a['idpoai_actividad'], $a, $c['c'], $vac); } ?>
                            </div>
                            <button type="button" class="btn-p chico agregar mt-2"><i class="fas fa-plus"></i> Agregar actividad</button>
                        </div>
                        <?php } ?>
                        <?php if ($es_tec) { ?>
                        <div class="mt-2"><label for="notas_cronograma">Notas del cronograma <span class="etq" style="font-weight: 400;">· opcional</span></label><textarea id="notas_cronograma" name="notas_cronograma" rows="3" maxlength="2000" placeholder="Ej.: * Selección del personal de salud que participará en la actividad.&#10;# Mes tentativo de la realización de la capacitación."><?php echo $h((string)$p['notas_cronograma']); ?></textarea><div class="ayuda">Se imprimen debajo del cronograma (anexo).</div></div>
                        <?php } ?>
                        <template id="modelo-act"><?php poai_fila_actividad('__CLAVE__', $vacia, '__COMP__', $vac, true); ?></template>
                    </section>

                    <!-- ===================== 4. GRUPOS PRIORITARIOS ===================== -->
                    <?php if ($es_tec) { ?>
                    <section class="paso vidrio" data-paso="4">
                        <h2>Funciones y resultados</h2>
                        <p class="intro">Las funciones de su cargo, con el resultado esperado, su fuente de verificación y su ponderación. Las ponderaciones deben sumar <b>100%</b>.</p>
                        <span class="suma" id="suma-fun"></span>
                        <div class="tabla-wrap">
                        <table class="tabla-poai fun" id="tabla-fun">
                            <thead><tr><th>N°</th><th>Función</th><th>Resultado</th><th>Fuente de verificación</th><th>Ponderación %</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($p['funciones'] as $a) { $n = 'fun[' . (int)$a['idpoai_actividad'] . ']'; ?>
                                <tr>
                                    <td class="num-f"></td>
                                    <td><textarea name="<?php echo $n; ?>[actividad]" rows="1" maxlength="255"><?php echo $h($a['actividad']); ?></textarea></td>
                                    <td><textarea name="<?php echo $n; ?>[resultado]" rows="1" maxlength="500"><?php echo $h((string)$a['resultado']); ?></textarea></td>
                                    <td><textarea name="<?php echo $n; ?>[fuente]" rows="1" maxlength="255"><?php echo $h($a['fuente']); ?></textarea></td>
                                    <td><input type="number" class="pond-f" name="<?php echo $n; ?>[ponderacion]" min="0" max="100" value="<?php echo $a['ponderacion'] === null ? '' : (int)$a['ponderacion']; ?>"></td>
                                    <td><button type="button" class="btn-p chico peligro quitar-fila" aria-label="Quitar"><i class="fas fa-trash-alt"></i></button></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                        <button type="button" class="btn-p chico mt-2" id="agregar-fun"><i class="fas fa-plus"></i> Agregar función</button>
                    </section>
                    <?php } else { ?>
                    <section class="paso vidrio" data-paso="4">
                        <h2>Metas de grupos prioritarios</h2>
                        <?php if ($p['prioritarios_nota']) { ?><p class="intro"><?php echo nl2br($h($p['prioritarios_nota'])); ?></p><?php } ?>
                        <div class="rejilla mb-3">
                            <div><label for="poblacion">Población de su área</label><input type="number" id="poblacion" name="poblacion" min="0" value="<?php echo $p['poblacion'] === null ? '' : (int)$p['poblacion']; ?>"><div class="ayuda">Habitantes del área que atiende.</div></div>
                            <div><label for="meta_reconsultas">Meta de reconsultas (%)</label><input type="number" id="meta_reconsultas" name="meta_reconsultas" min="0" max="100" value="<?php echo $p['meta_reconsultas'] === null ? '' : (int)$p['meta_reconsultas']; ?>" placeholder="—">
                                <div class="ayuda">Porcentaje de atenciones que son reconsultas (atención repetida).</div></div>
                        </div>
                        <div class="tabla-wrap">
                        <table class="tabla-poai prio" id="tabla-prio">
                            <thead><tr><th>Grupo prioritario / actividad</th><th>Meta anual</th><th>Fuente de verificación</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($p['prioritarios'] as $a) { $n = 'prio[' . (int)$a['idpoai_actividad'] . ']'; ?>
                                <tr>
                                    <td><input type="text" name="<?php echo $n; ?>[actividad]" maxlength="255" value="<?php echo $h($a['actividad']); ?>"></td>
                                    <td><input type="number" name="<?php echo $n; ?>[meta_anual]" min="0" value="<?php echo (int)$a['meta_anual']; ?>"></td>
                                    <td><span class="fuente-fija">Plataforma de Telesalud</span></td>
                                    <td><button type="button" class="btn-p chico peligro quitar-fila" aria-label="Quitar"><i class="fas fa-trash-alt"></i></button></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                        <div class="ayuda">Meta anual: cuántas atenciones a ese grupo planea en el año.</div>
                        <button type="button" class="btn-p chico mt-2" id="agregar-prio"><i class="fas fa-plus"></i> Agregar grupo</button>
                    </section>
                    <?php } ?>

                    <!-- ===================== 5. REQUISITOS Y ANÁLISIS ===================== -->
                    <section class="paso vidrio" data-paso="5">
                        <h2>Características del cargo</h2>
                        <p class="intro">Estos textos vienen sugeridos para su nivel de Telesalud. Adáptelos a su cargo: puede quitar, agregar o cambiar lo que no le corresponda (por ejemplo, una ley que no aplica en su caso). Escriba un elemento por línea.</p>
                        <div class="rejilla textos-cargo">
                            <?php $obl_tx = poai_textos_obligatorios($es_tec);
                            foreach (poai_textos_cargo($es_tec) as $k => $t) {
                                $sug_tx = $plantilla ? (string)$plantilla[$k] : ''; $ancho = in_array($k, ['razon_ser', 'disposiciones', 'funciones_generales', 'funciones_especificas'], true); ?>
                            <div class="<?php echo $ancho ? 'ancho' : ''; ?>"><label for="<?php echo $k; ?>"><?php echo $h($t); ?><?php echo in_array($k, $obl_tx, true) ? '' : ' <span class="etq">(opcional)</span>'; ?></label><textarea id="<?php echo $k; ?>" name="<?php echo $k; ?>" rows="<?php echo $k === 'razon_ser' ? 3 : 5; ?>" maxlength="<?php echo $k === 'razon_ser' ? 3000 : 6000; ?>" class="texto-cargo" data-sugerido="<?php echo $h($sug_tx); ?>"><?php echo $h($p[$k]); ?></textarea>
                                <div class="ayuda d-flex align-items-center flex-wrap" style="gap: 8px;"><span class="tx-estado"></span><?php if ($sug_tx !== '') { ?><button type="button" class="btn-p chico tx-restaurar" hidden><i class="fas fa-undo"></i> Volver al texto sugerido</button><?php } ?></div></div>
                            <?php } ?>
                        </div>
                        <h2 class="mt-4">Requisitos del puesto y análisis</h2>
                        <p class="intro">Escriba un elemento por línea.</p>
                        <div class="rejilla">
                            <div><label for="formacion">Formación</label><textarea id="formacion" name="formacion" rows="5"><?php echo $h($p['formacion']); ?></textarea><div class="ayuda">Su formación relacionada al cargo.</div></div>
                            <div><label for="formacion_nota">Nota de formación</label><textarea id="formacion_nota" name="formacion_nota" rows="5"><?php echo $h($p['formacion_nota']); ?></textarea></div>
                            <div><label for="experiencia">Experiencia</label><textarea id="experiencia" name="experiencia" rows="5"><?php echo $h($p['experiencia']); ?></textarea><div class="ayuda">Su experiencia relacionada al cargo.</div></div>
                            <div><label for="experiencia_nota">Nota de experiencia</label><textarea id="experiencia_nota" name="experiencia_nota" rows="5"><?php echo $h($p['experiencia_nota']); ?></textarea></div>
                            <div class="ancho"><label for="otros_requisitos">Otros requisitos</label><textarea id="otros_requisitos" name="otros_requisitos" rows="4"><?php echo $h($p['otros_requisitos']); ?></textarea></div>
                            <div><label for="dificultades">Dificultades previstas</label><textarea id="dificultades" name="dificultades" rows="5"><?php echo $h($p['dificultades']); ?></textarea><div class="ayuda">¿Qué podría impedir cumplir sus metas?</div></div>
                            <div><label for="oportunidades">Oportunidades</label><textarea id="oportunidades" name="oportunidades" rows="5"><?php echo $h($p['oportunidades']); ?></textarea><div class="ayuda">¿Qué le ayudará a cumplirlas?</div></div>
                        </div>
                    </section>

                    <!-- ===================== 6. REVISAR Y ENVIAR ===================== -->
                    <section class="paso vidrio" data-paso="6">
                        <h2>Revisar y enviar</h2>
                        <p class="intro">Antes de enviar revise el documento. Al enviarlo <?php echo $p['codigo'] ? 'vuelve a revisión con el mismo código' : 'recibe su código <b>MSYD/POAI-n/' . (int)$p['gestion'] . '</b>'; ?> y ya no podrá modificarlo, salvo que su coordinación lo observe.</p>
                        <ul class="revision" id="revision"></ul>
                        <div class="fijo">
                            <b>Sello:</b> <?php echo $yo && $yo['url_sello'] ? '<i class="fas fa-check text-success"></i> se imprimirá el sello que cargó en su registro de personal.' : 'no tiene un sello cargado; el documento se imprime sin sello (no es obligatorio).'; ?>
                        </div>
                        <div class="acciones">
                            <a class="btn-p" href="imprime_poai.php?id=<?php echo (int)$p['idpoai']; ?>" id="ver-doc"><i class="fas fa-file-pdf"></i> Ver el documento</a>
                        </div>
                    </section>

                    <div class="barra-acciones vidrio">
                        <div class="acciones">
                            <button type="button" class="btn-p" id="btn-ant"><i class="fas fa-arrow-left"></i> Anterior</button>
                            <button type="button" class="btn-p" id="btn-sig">Siguiente <i class="fas fa-arrow-right"></i></button>
                        </div>
                        <div class="acciones">
                            <a class="btn-p" href="telegerencia.php?tab=mi&amp;gestion=<?php echo (int)$p['gestion']; ?>">Salir</a>
                            <span class="guardado" id="estado-guardado" role="status" aria-live="polite"></span>
                            <div id="toast-guardado" class="toast-guardado" role="status" aria-live="polite"><i class="fas fa-check-circle"></i><span>Cambios guardados</span></div>
                            <button type="submit" class="btn-p primario" id="btn-guardar"><i class="fas fa-save"></i> Guardar</button>
                        </div>
                        <div class="aviso-faltas" id="aviso-faltas" role="alert"></div>
                    </div>
                    <div class="zona-enviar vidrio" id="zona-enviar">
                        <p>Cuando todo esté en verde y haya revisado el documento, envíelo a su coordinación.</p>
                        <button type="button" class="btn-p ok" id="btn-enviar"><i class="fas fa-paper-plane"></i> Guardar y enviar a revisión</button>
                    </div>
                </form>
            </div>
        </div>
        <footer class="sticky-footer bg-white mt-auto">
            <div class="container my-auto"><div class="copyright text-center my-auto"><span>Ministerio de Salud y Deportes © MSYD <?php echo $gestion_pie; ?></span></div></div>
        </footer>
    </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>
<script>
(function () {
    var ES_TEC = <?php echo $es_tec ? 'true' : 'false'; ?>;
    var form = document.getElementById('form-poai');
    var cambios = false;
    form.addEventListener('input', function () { cambios = true; });
    form.addEventListener('change', function () { cambios = true; });
    // Casillas numéricas: al entrar se selecciona el valor (lo que se escribe reemplaza al 0); las flechitas siguen
    form.addEventListener('focusin', function (e) {
        var i = e.target;
        if (i.tagName === 'INPUT' && !i.readOnly && i.type === 'number') { setTimeout(function () { try { i.select(); } catch (x) {} }, 0); }
    });
    window.addEventListener('beforeunload', function (e) { if (cambios) { e.preventDefault(); e.returnValue = ''; } });

    // ---------- Pasos ----------
    var actual = <?php echo $paso; ?>;
    function irPaso(n) {
        actual = Math.max(1, Math.min(6, n));
        document.querySelectorAll('.paso').forEach(function (s) { s.classList.toggle('activo', +s.getAttribute('data-paso') === actual); });
        document.querySelectorAll('.pasos button').forEach(function (b) {
            var on = +b.getAttribute('data-paso') === actual; b.classList.toggle('activo', on);
            if (on) { b.setAttribute('aria-current', 'step'); } else { b.removeAttribute('aria-current'); }
        });
        document.getElementById('paso').value = actual;
        document.getElementById('btn-ant').disabled = actual === 1;
        document.getElementById('btn-sig').disabled = actual === 6;
        document.getElementById('zona-enviar').classList.toggle('visible', actual === 6);
        if (actual === 3) { document.querySelectorAll('.act-txt textarea, .act-res textarea').forEach(crecer); }
        if (actual === 4) { document.querySelectorAll('#tabla-fun textarea').forEach(crecer); }
        if (actual === 6) { revisar(); }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    // Al cambiar de paso se guarda en silencio lo cargado
    // Siguiente: si en este paso quedan casillas sin llenar se marcan en rojo y se queda; un segundo clic avanza igual
    var insistio = 0;
    function irGuardando(n, adelante) {
        if (cambios) { guardar(); }
        if (adelante && insistio !== actual && marcarFaltas(actual)) { insistio = actual; return; }
        insistio = 0; avisoFaltas.classList.remove('visible'); irPaso(n);
    }
    document.querySelectorAll('.pasos button').forEach(function (b) { b.addEventListener('click', function () { marcarFaltas(actual, true); irGuardando(+b.getAttribute('data-paso')); }); });
    document.getElementById('btn-ant').addEventListener('click', function () { marcarFaltas(actual, true); irGuardando(actual - 1); });
    document.getElementById('btn-sig').addEventListener('click', function () { irGuardando(actual + 1, true); });

    // ---------- Cronograma (MISMO algoritmo que poai_meses_periodo() / poai_cronograma() en inc_poai.php) ----------
    var UNIDAD = <?php echo json_encode($POAI_UNIDAD, JSON_UNESCAPED_UNICODE); ?>;
    function vacaciones() { var v = []; document.querySelectorAll('input[name="vacaciones[]"]:checked').forEach(function (c) { v.push(+c.value); }); return v; }
    function libresDe(vac) { var l = [], m; for (m = 1; m <= 12; m++) { if (vac.indexOf(m) < 0) { l.push(m); } } if (!l.length) { for (m = 1; m <= 12; m++) { l.push(m); } } return l; }
    // Meses en que cae cada periodo: todos los disponibles (MENSUAL / ANUAL) o el último disponible de cada bimestre, trimestre o semestre
    function mesesPeriodo(per, vac) {
        var libres = libresDe(vac), largo = { BIMENSUAL: 2, TRIMESTRAL: 3, SEMESTRAL: 6 }[per], slots = [], m;
        if (!largo) { return libres; }
        for (var fin = largo; fin <= 12; fin += largo) { for (m = fin; m > fin - largo; m--) { if (libres.indexOf(m) >= 0) { slots.push(m); break; } } }
        return slots.length ? slots : libres;
    }
    // ANUAL: el total del año repartido en los meses disponibles (lo que sobra, espaciado en el año)
    function distribuir(meta, vac) {
        meta = Math.max(0, parseInt(meta, 10) || 0);
        var res = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], slots = libresDe(vac), n = slots.length, base = Math.floor(meta / n), resto = meta - base * n, k;
        slots.forEach(function (s) { res[s] = base; });
        for (k = 0; k < resto; k++) { res[slots[Math.floor((k + 0.5) * n / resto)]] += 1; }
        return res;
    }
    function cronograma(meta, per, vac) {
        if (per === 'ANUAL') { return distribuir(meta, vac); }
        var res = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], v = Math.max(0, parseInt(meta, 10) || 0);
        mesesPeriodo(per, vac).forEach(function (m) { res[m] = v; });
        return res;
    }
    function perDe(act) { var s = act.querySelector('select.per'); return s ? s.value : act.getAttribute('data-per'); }
    function totalAct(act) {
        var t = 0; act.querySelectorAll('input.m').forEach(function (i) { t += Math.max(0, parseInt(i.value, 10) || 0); });
        act.querySelector('.total b').textContent = t;
        act.querySelector('b.anual').textContent = t;
    }
    function repartir(act) {
        var r = cronograma(act.querySelector('input.meta-per').value, perDe(act), vacaciones());
        act.querySelectorAll('.mes').forEach(function (d) { d.querySelector('input').value = r[+d.getAttribute('data-mes')]; });
        marcarVac(act); totalAct(act);
    }
    // Mes de vacación: casilla bloqueada con V (se guarda como 0)
    function marcarVac(act) {
        var v = vacaciones();
        act.querySelectorAll('.mes').forEach(function (d) {
            var es = v.indexOf(+d.getAttribute('data-mes')) >= 0, i = d.querySelector('input');
            d.classList.toggle('vac', es); i.readOnly = es;
            if (es) { i.value = ''; i.placeholder = 'V'; i.title = 'Mes de vacación'; } else { i.placeholder = ''; i.removeAttribute('title'); if (i.value === '') { i.value = 0; } }
        });
    }
    function prepararAct(act) {
        act.querySelector('input.meta-per').addEventListener('input', function () { repartir(act); });
        var sel = act.querySelector('select.per');
        if (sel) {
            sel.addEventListener('change', function () {
                act.querySelector('.etq-meta').textContent = sel.value === 'ANUAL' ? 'Meta del año' : 'Meta ' + UNIDAD[sel.value];
                repartir(act);
            });
        }
        act.querySelectorAll('input.m').forEach(function (i) {
            i.addEventListener('input', function () { totalAct(act); });
            i.addEventListener('blur', function () { if (i.value === '' && !i.readOnly) { i.value = 0; totalAct(act); } });
            // Escribir V en un mes lo marca como mes de vacación (para todas las actividades)
            i.addEventListener('keydown', function (e) {
                if (e.key === 'v' || e.key === 'V') { e.preventDefault(); ponerVacacion(+i.parentNode.getAttribute('data-mes')); }
            });
        });
        var tx = act.querySelector('.act-txt textarea');
        tx.addEventListener('input', function () { crecer(tx); }); crecer(tx);
        var rs = act.querySelector('.act-res textarea');
        if (rs) { rs.addEventListener('input', function () { crecer(rs); }); crecer(rs); }
        act.querySelector('input.pond').addEventListener('input', sumas);
        act.querySelector('.quitar').addEventListener('click', function () {
            if (confirm('¿Quitar esta actividad?')) { act.remove(); sumas(); cambios = true; }
        });
    }
    document.querySelectorAll('.act').forEach(prepararAct);

    // ---------- Guardado silencioso (al pasar de paso o con "Guardar"), sin recargar la página ----------
    var guardando = null, version = 0;
    form.addEventListener('input', function () { version++; });
    form.addEventListener('change', function () { version++; });
    // Mensaje verde flotante cada vez que se guarda (desaparece solo)
    var toastTimer = null;
    function mensajeGuardado(texto) {
        var t = document.getElementById('toast-guardado');
        if (t.parentNode !== document.body) { document.body.appendChild(t); }   // fuera de la barra (su efecto vidrio movería el mensaje)
        t.querySelector('span').textContent = texto;
        t.classList.add('visible');
        clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove('visible'); }, 2600);
    }
    function avisoGuardado(texto, error) { var e = document.getElementById('estado-guardado'); e.className = 'guardado' + (error ? ' error' : ''); e.innerHTML = texto; }
    // Las filas nuevas (act[n1]) pasan a llamarse con su id guardado, para no volver a crearlas en el próximo guardado
    function renombrar(ids) {
        Object.keys(ids || {}).forEach(function (k) {
            var partes = k.split(':'), base = partes[0], clave = partes[1], id = ids[k];
            form.querySelectorAll('[name^="' + base + '[' + clave + ']"]').forEach(function (el) { el.name = el.name.replace(base + '[' + clave + ']', base + '[' + id + ']'); });
            var act = form.querySelector('.act[data-clave="' + clave + '"]');
            if (act && base === 'act') {
                act.setAttribute('data-clave', id);
                // Ya guardada: lo elegido queda fijo (el servidor ya no cambia su conteo automático)
                act.classList.remove('nueva');
                var sf = act.querySelector('.sug-fila'); if (sf) { sf.remove(); }
            }
        });
    }
    function guardar() {
        if (guardando) { return guardando; }
        var fd = new FormData(form), ver = version;
        fd.set('accion', 'guardar'); fd.set('ajax', '1');
        avisoGuardado('<i class="fas fa-circle-notch fa-spin"></i> Guardando…');
        guardando = fetch('guarda_poai.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.ok) { avisoGuardado('<i class="fas fa-exclamation-triangle"></i> ' + (j.texto || 'No se pudo guardar'), true); return; }
                renombrar(j.ids);
                if (version === ver) { cambios = false; }
                avisoGuardado('<i class="fas fa-check-circle text-success"></i> Guardado ' + j.hora);
                mensajeGuardado('Cambios guardados · ' + j.hora);
            })
            .catch(function () { avisoGuardado('<i class="fas fa-exclamation-triangle"></i> No se pudo guardar. Revise su conexión o vuelva a ingresar al sistema.', true); })
            .then(function () { guardando = null; });
        return guardando;
    }
    form.addEventListener('submit', function (e) {
        if (document.getElementById('accion').value === 'guardar') { e.preventDefault(); guardar(); marcarFaltas(0); }
    });

    // Vacaciones: al marcar o desmarcar un mes, el cronograma de todas las actividades se vuelve a llenar sin esos meses
    function crecer(tx) { tx.style.height = 'auto'; tx.style.height = Math.max(36, tx.scrollHeight + 2) + 'px'; }
    var chips = document.querySelectorAll('input[name="vacaciones[]"]'), eligeVac = document.getElementById('elige-vac');
    function rehacerCronogramas() { document.querySelectorAll('.lista-act .act').forEach(repartir); cambios = true; }
    // 11 meses = un solo mes de vacación
    function ponerVacacion(mes) {
        chips.forEach(function (c) { c.checked = +c.value === mes; });
        document.querySelector('input[name="meses_trabajo"][value="11"]').checked = true;
        eligeVac.classList.remove('oculto', 'falta-mes');
        rehacerCronogramas();
    }
    chips.forEach(function (c) {
        c.addEventListener('change', function () { if (c.checked) { ponerVacacion(+c.value); } else { rehacerCronogramas(); } });
    });
    document.querySelectorAll('input[name="meses_trabajo"]').forEach(function (r) {
        r.addEventListener('change', function () {
            if (r.value === '12') { chips.forEach(function (c) { c.checked = false; }); eligeVac.classList.add('oculto'); rehacerCronogramas(); }
            else { eligeVac.classList.remove('oculto'); if (!vacaciones().length) { eligeVac.classList.add('falta-mes'); } }
        });
    });

    // Agregar actividad
    var nueva = 0;
    document.querySelectorAll('.componente .agregar').forEach(function (b) {
        b.addEventListener('click', function () {
            var comp = b.closest('.componente'), clave = 'n' + (++nueva);
            var html = document.getElementById('modelo-act').innerHTML.split('__CLAVE__').join(clave).split('__COMP__').join(comp.getAttribute('data-comp').replace(/"/g, '&quot;'));
            var tmp = document.createElement('div'); tmp.innerHTML = html;
            var act = tmp.firstElementChild;
            var v = vacaciones();
            act.querySelectorAll('.mes').forEach(function (d) { d.classList.toggle('vac', v.indexOf(+d.getAttribute('data-mes')) >= 0); });
            comp.querySelector('.lista-act').appendChild(act);
            // La actividad nueva entra con su parte igual: si la sección ya sumaba 100, el aviso pide reestructurar
            var nAct = comp.querySelectorAll('input.pond').length;
            act.querySelector('input.pond').value = Math.round(100 / nAct);
            prepararAct(act); prepararSug(act); sumas();
            var sel = act.querySelector('select.sug-act');
            (sel && !sel.closest('.sug-fila').hidden ? sel : act.querySelector('textarea')).focus();
        });
    });

    // ---------- Sugerencias al agregar: procesos que se cuentan solos y que el POAI todavía no tiene ----------
    function indUsados(excepto) {
        var u = {};
        document.querySelectorAll('.lista-act .act').forEach(function (a) { var k = a.getAttribute('data-ind'); if (a !== excepto && k) { u[k] = true; } });
        return u;
    }
    // Vuelve a armar las opciones de cada fila nueva (sin los procesos que ya están en otra actividad)
    function refrescarSug() {
        document.querySelectorAll('.act.nueva select.sug-act').forEach(function (sel) {
            var act = sel.closest('.act'), comp = act.closest('.componente'), actual = act.getAttribute('data-ind') || '';
            var lista = JSON.parse(comp.getAttribute('data-sug') || '[]'), usados = indUsados(act), html = '<option value="">— Elija una actividad —</option>', n = 0;
            lista.forEach(function (o) { if (!usados[o.k]) { n++; html += '<option value="' + o.k + '"' + (o.k === actual ? ' selected' : '') + '>' + o.t + '</option>'; } });
            html += '<option value="__otra"' + (!actual && sel.getAttribute('data-otra') ? ' selected' : '') + '>Otra actividad (escribir)</option>';
            sel.innerHTML = html;
            // Sin procesos que sugerir: solo texto libre, como antes
            sel.closest('.sug-fila').hidden = n === 0 && !actual;
        });
    }
    function prepararSug(act) {
        var sel = act.querySelector('select.sug-act'); if (!sel) { return; }
        var tx = act.querySelector('.act-txt textarea'), ind = act.querySelector('input.ind'), auto = act.querySelector('.auto'), fuente = act.querySelector('input[name$="[fuente]"]');
        sel.addEventListener('change', function () {
            var o = sel.options[sel.selectedIndex];
            if (sel.value && sel.value !== '__otra') {
                tx.value = o.text; tx.readOnly = true; ind.value = sel.value; act.setAttribute('data-ind', sel.value); sel.removeAttribute('data-otra');
                if (!fuente.value) { fuente.value = 'Plataforma de Telesalud'; }
                auto.hidden = false; auto.querySelector('.auto-nom').textContent = o.text;
                var per = act.querySelector('select.per'); if (per && per.value !== 'MENSUAL') { per.value = 'MENSUAL'; per.dispatchEvent(new Event('change')); }
                act.querySelector('input.meta-per').focus();
            } else {
                if (tx.readOnly) { tx.value = ''; }
                tx.readOnly = false; ind.value = ''; act.setAttribute('data-ind', ''); auto.hidden = true;
                if (sel.value === '__otra') { sel.setAttribute('data-otra', '1'); tx.focus(); } else { sel.removeAttribute('data-otra'); }
            }
            crecer(tx); cambios = true; refrescarSug();
        });
        refrescarSug();
    }
    // Al quitar una actividad, su proceso vuelve a estar disponible en la lista
    document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.quitar')) { setTimeout(refrescarSug, 0); } }, true);

    // Grupos prioritarios
    var nuevoPrio = 0;
    function prepararFila(tr) { tr.querySelector('.quitar-fila').addEventListener('click', function () { tr.remove(); cambios = true; }); }
    document.querySelectorAll('#tabla-prio tbody tr').forEach(prepararFila);
    var btnPrio = document.getElementById('agregar-prio');
    if (btnPrio) btnPrio.addEventListener('click', function () {
        var n = 'prio[n' + (++nuevoPrio) + ']', tr = document.createElement('tr');
        tr.innerHTML = '<td><input type="text" name="' + n + '[actividad]" maxlength="255"></td><td><input type="number" name="' + n + '[meta_anual]" min="0" value="0"></td>'
            + '<td><span class="fuente-fija">Plataforma de Telesalud</span></td>'
            + '<td><button type="button" class="btn-p chico peligro quitar-fila" aria-label="Quitar"><i class="fas fa-trash-alt"></i></button></td>';
        document.querySelector('#tabla-prio tbody').appendChild(tr); prepararFila(tr); tr.querySelector('input').focus();
    });

    // ---------- Textos del cargo: aviso cuando difieren del sugerido y botón para volver a él ----------
    (function () {
        var norm = function (t) { return t.split(/\r?\n/).map(function (l) { return l.trim().replace(/\s+/g, ' ').toLowerCase(); }).filter(function (l) { return l !== ''; }).join('\n'); };
        document.querySelectorAll('textarea.texto-cargo').forEach(function (ta) {
            var caja = ta.parentNode, est = caja.querySelector('.tx-estado'), btn = caja.querySelector('.tx-restaurar'), sug = ta.getAttribute('data-sugerido') || '';
            var pintar = function () {
                var mod = sug !== '' && norm(ta.value) !== norm(sug);
                est.innerHTML = sug === '' ? '' : (mod ? '<i class="fas fa-pen" style="color: #9a5b00;"></i> Adaptado por usted' : '<i class="fas fa-check" style="color: #1e7b46;"></i> Texto sugerido para su nivel');
                if (btn) { btn.hidden = !mod; }
            };
            if (btn) { btn.addEventListener('click', function () { if (confirm('¿Reemplazar lo que escribió por el texto sugerido?')) { ta.value = sug; ta.dispatchEvent(new Event('input', { bubbles: true })); pintar(); } }); }
            ta.addEventListener('input', pintar); pintar();
        });
    })();
    // ---------- Técnico nacional: funciones y resultados (ponderaciones que suman 100) ----------
    var tablaFun = document.getElementById('tabla-fun'), nuevaFun = 0;
    function sumaFun() {
        if (!tablaFun) { return; }
        var s = 0, hay = false, n = 0;
        tablaFun.querySelectorAll('tbody tr').forEach(function (tr) {
            tr.querySelector('.num-f').textContent = (++n) + '.';
            var i = tr.querySelector('input.pond-f'); if (i.value !== '') { hay = true; s += parseInt(i.value, 10) || 0; }
        });
        var el = document.getElementById('suma-fun');
        if (!n) { marcar(el, 'Sin funciones', 'falta'); }
        else if (!hay) { marcar(el, 'Escriba la ponderación de cada función', 'falta'); }
        else if (s === 100) { marcar(el, 'Asignado: 100 de 100 ✓', 'ok'); }
        else if (s > 100) { marcar(el, 'Asignado: ' + s + ' de 100 · sobrepasa por ' + (s - 100), 'mal'); }
        else { marcar(el, 'Asignado: ' + s + ' de 100 · faltan ' + (100 - s), 'falta'); }
    }
    function prepararFun(tr) {
        tr.querySelectorAll('textarea').forEach(function (t) { t.addEventListener('input', function () { crecer(t); }); crecer(t); });
        tr.querySelector('input.pond-f').addEventListener('input', sumaFun);
        tr.querySelector('.quitar-fila').addEventListener('click', function () { if (confirm('¿Quitar esta función?')) { tr.remove(); cambios = true; sumaFun(); } });
    }
    if (tablaFun) {
        tablaFun.querySelectorAll('tbody tr').forEach(prepararFun);
        document.getElementById('agregar-fun').addEventListener('click', function () {
            var n = 'fun[n' + (++nuevaFun) + ']', tr = document.createElement('tr');
            tr.innerHTML = '<td class="num-f"></td><td><textarea name="' + n + '[actividad]" rows="1" maxlength="255"></textarea></td>'
                + '<td><textarea name="' + n + '[resultado]" rows="1" maxlength="500"></textarea></td><td><textarea name="' + n + '[fuente]" rows="1" maxlength="255"></textarea></td>'
                + '<td><input type="number" class="pond-f" name="' + n + '[ponderacion]" min="0" max="100"></td>'
                + '<td><button type="button" class="btn-p chico peligro quitar-fila" aria-label="Quitar"><i class="fas fa-trash-alt"></i></button></td>';
            tablaFun.querySelector('tbody').appendChild(tr); prepararFun(tr); sumaFun(); cambios = true; tr.querySelector('textarea').focus();
        });
    }

    // ---------- Ponderaciones: cada sección reparte su 100% entre sus actividades ----------
    function marcar(el, texto, estado) { el.textContent = texto; ['ok', 'mal', 'falta'].forEach(function (k) { el.classList.toggle(k, estado === k); }); }
    function sumas() {
        document.querySelectorAll('.componente').forEach(function (c) {
            var s = 0, hay = false, ponds = c.querySelectorAll('input.pond');
            ponds.forEach(function (i) { if (i.value !== '') { hay = true; s += parseInt(i.value, 10) || 0; } });
            // Todas vacías = partes iguales (se muestra ese reparto de fondo en cada casilla)
            var n = ponds.length, base = n ? Math.floor(100 / n) : 0, resto = n ? 100 - base * n : 0;
            var txt, est;
            if (!n) { txt = 'Sin actividades'; est = ''; }
            else if (!hay) { txt = 'Partes iguales: 100 de 100 ✓'; est = 'ok'; }
            else if (s === 100) { txt = 'Asignado: 100 de 100 ✓'; est = 'ok'; }
            else if (s > 100) { txt = 'Asignado: ' + s + ' de 100 · sobrepasa por ' + (s - 100) + ': reduzca otras actividades'; est = 'mal'; }
            else { txt = 'Asignado: ' + s + ' de 100 · faltan ' + (100 - s); est = 'falta'; }
            marcar(c.querySelector('.suma-pond'), txt, est);
            ponds.forEach(function (i, k) {
                var eq = base + (k === n - 1 ? resto : 0), sug = i.getAttribute('data-sug') || '';
                i.placeholder = hay ? '0' : String(eq);
                i.title = 'Las ponderaciones de esta sección deben sumar 100';
                var cambio = sug !== '' && i.value !== '' && i.value !== sug, el = i.parentNode.querySelector('.vale');
                i.classList.toggle('cambiado', cambio);
                el.classList.toggle('cambiado', cambio);
                el.textContent = cambio ? 'sugerido: ' + sug : '';
            });
        });
    }
    sumas(); sumaFun();

    // ---------- Revisión: casillas por llenar (se marcan en rojo) ----------
    // Cada punto: { ok, texto, paso, els }; els son las casillas a marcar si no está bien
    function chequeo() {
        var lista = [];
        // Casillas obligatorias de cada paso (las que no existen en este nivel se saltan)
        function obligatorias(paso, ids) {
            ids.forEach(function (id) {
                var el = document.getElementById(id);
                if (el && !el.value.trim()) { lista.push({ ok: false, texto: 'Falta: ' + el.previousElementSibling.textContent.trim() + ' (paso ' + paso + ').', paso: paso, els: [el] }); }
            });
        }
        obligatorias(1, ES_TEC ? ['titulo_cargo', 'componente_area', 'lugar_trabajo', 'categoria', 'nombre_superior', 'inmediato_superior']
                               : ['titulo_cargo', 'lugar_trabajo', 'codigo_funcionario', 'categoria', 'inmediato_superior']);
        var sup = Array.prototype.slice.call(document.querySelectorAll('input[name^="sup_tele"]')).filter(function (i) { return i.value.trim() === ''; });
        if (sup.length) { lista.push({ ok: false, texto: 'Falta: Supervisión directa (Tele 3 / Tele 2 / Tele 1); escriba 0 si no supervisa a ninguno (paso 1).', paso: 1, els: sup }); }
        obligatorias(2, ['relaciones_intra', 'relaciones_inter']);
        if (document.querySelector('input[name="meses_trabajo"][value="11"]').checked && !vacaciones().length) {
            lista.push({ ok: false, texto: 'Eligió 11 meses: falta elegir el mes de vacación (paso 3).', paso: 3, els: [document.querySelector('#elige-vac .vacaciones span')] });
        }
        obligatorias(4, ['poblacion', 'meta_reconsultas']);
        obligatorias(5, (ES_TEC ? ['razon_ser', 'disposiciones', 'cualidades'] : ['razon_ser', 'disposiciones', 'funciones_generales', 'cualidades']).concat(['formacion', 'experiencia', 'dificultades', 'oportunidades']));
        if (tablaFun) {
            var filasF = tablaFun.querySelectorAll('tbody tr'), sinNomF = [], pondsF = [], sF = 0, hayF = false;
            filasF.forEach(function (tr) {
                var t = tr.querySelector('textarea'), i = tr.querySelector('input.pond-f');
                if (!t.value.trim()) { sinNomF.push(t); }
                pondsF.push(i); if (i.value !== '') { hayF = true; sF += parseInt(i.value, 10) || 0; }
            });
            if (!filasF.length) { lista.push({ ok: false, texto: 'Registre al menos una función con su resultado (paso 4).', paso: 4, els: [document.getElementById('agregar-fun')] }); }
            if (sinNomF.length) { lista.push({ ok: false, texto: 'Funciones: ' + sinNomF.length + ' fila(s) sin texto; llénelas o quítelas (paso 4).', paso: 4, els: sinNomF }); }
            if (filasF.length) { lista.push({ ok: hayF && sF === 100, texto: 'Funciones: las ponderaciones suman ' + sF + '%' + (hayF && sF === 100 ? '.' : ' (deben sumar 100%, paso 4).'), paso: 4, els: pondsF }); }
        }
        document.querySelectorAll('.componente').forEach(function (c) {
            var s = 0, hay = false, ponds = [], sinMeta = [], sinNombre = [], n = c.querySelectorAll('.act').length, nom = c.getAttribute('data-comp');
            c.querySelectorAll('input.pond').forEach(function (i) { ponds.push(i); if (i.value !== '') { hay = true; s += parseInt(i.value, 10) || 0; } });
            c.querySelectorAll('.act').forEach(function (a) {
                var tx = a.querySelector('textarea');
                if (tx && !tx.value.trim()) { sinNombre.push(tx); }
                if ((parseInt(a.querySelector('b.anual').textContent, 10) || 0) <= 0) { sinMeta.push(a.querySelector('input.meta-per')); }
            });
            if (hay) { lista.push({ ok: s === 100, texto: nom + ': las ponderaciones suman ' + s + '%' + (s === 100 ? '.' : ' (deben sumar 100%, paso 3).'), paso: 3, els: ponds }); }
            var pondCero = [];
            if (hay) { c.querySelectorAll('.act').forEach(function (a) { var i = a.querySelector('input.pond'); if (!(parseInt(i.value, 10) > 0) && (parseInt(a.querySelector('b.anual').textContent, 10) || 0) > 0) { pondCero.push(i); } }); }
            if (pondCero.length) { lista.push({ ok: false, texto: nom + ': ' + pondCero.length + ' actividad(es) con meta pero con ponderación 0%; póngale un valor o quítela (paso 3).', paso: 3, els: pondCero }); }
            if (sinNombre.length) { lista.push({ ok: false, texto: nom + ': ' + sinNombre.length + ' actividad(es) sin nombre (paso 3).', paso: 3, els: sinNombre }); }
            if (sinMeta.length) { lista.push({ ok: false, texto: nom + ': ' + sinMeta.length + ' actividad(es) sin meta (paso 3).', paso: 3, els: sinMeta }); }
            if (!n) { lista.push({ ok: true, texto: nom + ': sin actividades.', paso: 3, els: [] }); }
        });
        var prioVacios = [], prioSinMeta = [];
        document.querySelectorAll('#tabla-prio tbody tr').forEach(function (tr) {
            var i = tr.querySelector('input[type="text"]'), m = tr.querySelector('input[type="number"]');
            if (i && !i.value.trim()) { prioVacios.push(i); }
            if (m && !((parseInt(m.value, 10) || 0) > 0)) { prioSinMeta.push(m); }
        });
        if (prioVacios.length) { lista.push({ ok: false, texto: 'Grupos prioritarios: ' + prioVacios.length + ' fila(s) sin nombre; llénelas o quítelas (paso 4).', paso: 4, els: prioVacios }); }
        if (prioSinMeta.length) { lista.push({ ok: false, texto: 'Grupos prioritarios: ' + prioSinMeta.length + ' grupo(s) sin meta anual (paso 4).', paso: 4, els: prioSinMeta }); }
        return lista;
    }
    // Marca en rojo lo que falta del paso indicado (0 = todos). Devuelve cuántos puntos faltan en ese paso.
    var avisoFaltas = document.getElementById('aviso-faltas');
    function marcarFaltas(paso, silencioso) {
        var faltas = chequeo().filter(function (x) { return !x.ok && (!paso || x.paso === paso); }), pasosMal = {};
        var alcance = paso ? document.querySelectorAll('.paso[data-paso="' + paso + '"] .falta') : document.querySelectorAll('.falta');
        alcance.forEach(function (el) { el.classList.remove('falta'); });
        faltas.forEach(function (x) { pasosMal[x.paso] = true; x.els.forEach(function (el) { if (el) { el.classList.add('falta'); } }); });
        document.querySelectorAll('.pasos button').forEach(function (b) {
            var np = +b.getAttribute('data-paso');
            if (!paso || np === paso) { b.classList.toggle('con-falta', !!pasosMal[np]); }
        });
        if (!silencioso) {
            if (!faltas.length) { avisoFaltas.classList.remove('visible'); }
            else {
                var txt = paso
                    ? 'Faltan datos en este paso (marcados en rojo): ' + faltas.map(function (x) { return x.texto; }).join(' ') + ' Complételos, o pulse Siguiente otra vez para continuar y completarlos después.'
                    : 'Guardado, pero aún faltan datos (marcados en rojo) en los pasos: ' + Object.keys(pasosMal).join(', ') + '.';
                avisoFaltas.textContent = txt; avisoFaltas.classList.add('visible');
                var primero = faltas[0].els[0];
                if (paso && primero && primero.offsetParent) { primero.focus({ preventScroll: true }); primero.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            }
        } else if (!faltas.length && (!paso || paso === actual)) { avisoFaltas.classList.remove('visible'); }
        return faltas.length;
    }
    // Al corregir una casilla marcada, se vuelve a revisar ese paso (sin marcar casillas nuevas de un paso no revisado)
    form.addEventListener('input', function () {
        var sec = document.querySelector('.paso.activo');
        if (sec && sec.querySelector('.falta')) { setTimeout(function () { marcarFaltas(actual, true); }, 0); }
    });

    // ---------- Revisión antes de enviar (paso 6): los puntos en rojo llevan a la casilla ----------
    function irA(x) {
        insistio = 0; irPaso(x.paso); marcarFaltas(x.paso, true);
        var el = x.els[0];
        if (el) { setTimeout(function () { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); el.focus({ preventScroll: true }); }, 350); }
    }
    function revisar() {
        var lista = chequeo(), ul = document.getElementById('revision');
        ul.innerHTML = '';
        lista.forEach(function (x) {
            var li = document.createElement('li'); li.className = x.ok ? 'ok' : 'mal';
            li.innerHTML = '<i class="fas ' + (x.ok ? 'fa-check-circle' : 'fa-times-circle') + ' mr-1"></i>';
            li.appendChild(document.createTextNode(x.texto));
            if (!x.ok) {
                li.title = 'Ir a corregir'; li.tabIndex = 0; li.setAttribute('role', 'link');
                li.addEventListener('click', function () { irA(x); });
                li.addEventListener('keydown', function (e) { if (e.key === 'Enter') { irA(x); } });
                var ir = document.createElement('span'); ir.className = 'ml-2'; ir.innerHTML = '<i class="fas fa-arrow-right"></i> corregir'; li.appendChild(ir);
            }
            ul.appendChild(li);
        });
        return lista.every(function (x) { return x.ok; });
    }
    document.getElementById('btn-enviar').addEventListener('click', function () {
        if (!revisar()) { marcarFaltas(0, true); alert('Corrija los puntos marcados en rojo antes de enviar (pinche cada uno para ir a la casilla).'); return; }
        if (!confirm('¿Enviar el POAI a revisión? Ya no podrá modificarlo salvo que su coordinación lo observe.')) { return; }
        document.getElementById('accion').value = 'enviar';
        cambios = false;
        form.submit();
    });
    // Ver el documento: guarda lo pendiente y lo abre en una ventana aparte
    document.getElementById('ver-doc').addEventListener('click', function (e) {
        e.preventDefault();
        var url = this.href, w = window.open('', 'poai_doc', 'width=1000,height=900,scrollbars=yes,resizable=yes');
        if (!w) { window.open(url, '_blank'); return; }
        if (!cambios) { w.location.href = url; w.focus(); return; }
        try { w.document.body.innerHTML = '<p style="font-family:sans-serif;text-align:center;margin-top:80px">Guardando los cambios…</p>'; } catch (x) {}
        guardar().then(function () { w.location.href = url; w.focus(); });
    });

    irPaso(actual);
})();
</script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
