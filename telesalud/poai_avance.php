<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
include("inc_poai_avance.php");
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';

// =========================================================================
// TELEGERENCIA · AVANCE DEL POAI (fase 2: lo que se cuenta solo con los registros del sistema)
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$h = 'poai_h';
if (!poai_disponible($link)) { header('Location: telegerencia.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$p = poai_leer($link, $id);
if (!$p) { poai_aviso('error', 'El POAI no existe.'); header('Location: telegerencia.php?tab=mi'); exit; }
$perm = poai_permisos($link, $p, $idusuario_ss);
if (!$perm['ver']) { poai_aviso('error', 'No tiene acceso a este POAI.'); header('Location: telegerencia.php'); exit; }

// Se recalcula si pasaron más de 3 horas o si se pide; luego se vuelve a leer
if (poai_avance_al_dia($link, $p, isset($_GET['actualizar']))) { $p = poai_leer($link, $id); }
if (isset($_GET['actualizar'])) { header('Location: poai_avance.php?id=' . $id); exit; }

$hasta = poai_meses_contables((int)$p['gestion']);
$pesos = poai_pesos($p['pesos']);
$vac = poai_vacaciones($p['vacaciones']);
$por_comp = array_fill_keys(array_column($pesos, 'c'), []);
foreach ($p['actividades'] as $a) { $c = isset($por_comp[$a['componente']]) ? $a['componente'] : ($pesos ? $pesos[0]['c'] : ''); $por_comp[$c][] = $a; }
// Evaluación: hasta el último mes CERRADO (el mes en curso todavía no terminó)
$hasta_eval = (int)$p['gestion'] === (int)date('Y') ? $hasta - 1 : $hasta;
$eval = $hasta_eval > 0 ? poai_evaluacion($p, $p['actividades'], $hasta_eval) : ['nota' => null, 'escala' => poai_escala(null), 'comps' => []];
// Indicadores complementarios (fuera de la nota): grupos prioritarios y reconsultas, al mismo cierre que la nota
$prio_ev = poai_prioritarios_eval($p['prioritarios'], max(0, $hasta_eval));
$recon_cierre = $hasta_eval > 0 ? poai_avance_reconsultas($link, $p['idusuario'], $p['gestion'], $hasta_eval) : null;
$recon_ev = poai_reconsultas_eval($recon_cierre, $p['meta_reconsultas']);
// Seguimiento manual: siempre abierto (enero hasta el mes en curso); se avisa de los meses cerrados sin actualizar
$editables = $perm['propio'] ? poai_seg_meses_editables($p) : [];
$pendientes = poai_seg_pendientes($p, $p['actividades']);
$mes_sel = isset($_GET['mes']) && in_array((int)$_GET['mes'], $editables, true) ? (int)$_GET['mes']
    : ($pendientes && $editables ? min($pendientes) : ($editables ? max($editables) : 0));
$fechas_seg = poai_seg_fechas($link, $id);
$ult_cerrado = poai_ultimo_mes_cerrado($p['gestion']);
$manuales = array_values(array_filter(array_merge($p['actividades'], $p['prioritarios']), 'poai_es_manual'));
$csrf = poai_csrf();
// Vista de la tabla: por mes (detalle) o agrupada por trimestre, semestre o año
$VISTAS = ['mes' => 'Mes', 'trimestre' => 'Trimestre', 'semestre' => 'Semestre', 'anio' => 'Año'];
$vista = isset($_GET['vista']) && isset($VISTAS[$_GET['vista']]) ? $_GET['vista'] : 'mes';
$periodos = [];
if ($vista === 'trimestre') { foreach (['1.er trimestre', '2.º trimestre', '3.er trimestre', '4.º trimestre'] as $q => $tq) { $periodos[] = [$tq, range(3 * $q + 1, 3 * $q + 3)]; } }
elseif ($vista === 'semestre') { $periodos = [['1.er semestre', range(1, 6)], ['2.º semestre', range(7, 12)]]; }
elseif ($vista === 'anio') { $periodos = [['Año ' . (int)$p['gestion'], range(1, 12)]]; }
// Celda de un periodo: logrado (meses ya contados) / programado del periodo, con su %
$celda_periodo = function ($a, $meses, $auto) use ($hasta, $h) {
    $prog = 0; $prog_hasta = 0; $logr = 0; $hay_reg = false;
    foreach ($meses as $m) {
        $meta = (int)$a[sprintf('meta_%02d', $m)]; $prog += $meta;
        if ($m > $hasta) { continue; }
        $prog_hasta += $meta;
        $av = $a[sprintf('avance_%02d', $m)];
        if ($av !== null) { $hay_reg = true; $logr += (int)$av; }
    }
    if (min($meses) > $hasta) { return '<td class="mes futuro"><small>' . ($prog ? '/' . $prog : '') . '</small></td>'; }
    if (!$auto && !$hay_reg) { return '<td class="mes sin-reg" title="Sin registro"><b>·</b><small>' . ($prog ? '/' . $prog : '') . '</small></td>'; }
    $cerrado = max($meses) < $hasta;
    $cls = $prog && $logr >= $prog ? ' ok' : ($prog && $cerrado ? ' falta' : '');
    $pct = $prog_hasta > 0 ? min(100, round(100 * $logr / $prog_hasta)) : null;
    return '<td class="mes per' . $cls . ($cerrado ? '' : ' en-curso') . '"' . ($cerrado ? '' : ' title="Periodo en curso"') . '><b>' . $logr . '</b><small>' . ($prog ? '/' . $prog : '') . '</small>'
        . ($pct !== null ? '<span class="pct">' . $pct . '%</span>' : '') . '</td>';
};
$url_vista = function ($v) use ($id) { return 'poai_avance.php?id=' . $id . '&vista=' . $v . '#tabla'; };
$MES_LARGO = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$gestion_pie = date('Y');
$mes_txt = $hasta ? $POAI_MESES[$hasta] : '';
$actualizado = $p['avance_auto_fecha'] ? date('d/m/Y H:i', strtotime($p['avance_auto_fecha'])) : '—';
$volver = $perm['propio'] ? 'telegerencia.php?tab=mi&gestion=' . (int)$p['gestion'] : 'telegerencia.php?tab=equipo&gestion=' . (int)$p['gestion'];

// Barra de % de cumplimiento
$barra = function ($pct) {
    if ($pct === null) { return '<span class="sin-dato">—</span>'; }
    $cls = $pct >= 90 ? 'bien' : ($pct >= 60 ? 'medio' : 'bajo');
    return '<div class="cumple ' . $cls . '"><span style="width:' . max(2, min(100, $pct)) . '%"></span><b>' . str_replace('.', ',', (string)$pct) . '%</b></div>';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Avance del POAI <?php echo (int)$p['gestion']; ?></title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); ?>
    <style>
        .px .franja { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; padding: 12px 18px; margin-bottom: var(--gap); font-size: 13px; color: var(--n-700); }
        .px .franja .btn-p { margin-left: auto; }
        .px .caja-av { padding: 18px 20px; margin-bottom: var(--gap); }
        .px .caja-av h2 { font-size: 17px; font-weight: 500; color: var(--p-osc); margin: 0 0 4px; }
        .px .caja-av .intro { font-size: 12.5px; color: var(--n-700); margin-bottom: 12px; }
        .px .tabla-av { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .px .tabla-av th { font-size: 11px; font-weight: 500; color: var(--n-700); text-transform: uppercase; padding: 6px 4px; border-bottom: 1px solid var(--borde); text-align: center; white-space: nowrap; }
        .px .tabla-av th.izq, .px .tabla-av td.izq { text-align: left; }
        .px .tabla-av td { padding: 7px 4px; border-bottom: 1px dashed rgba(var(--p-rgb), .14); text-align: center; vertical-align: middle; }
        .px .tabla-av tr.comp td { background: #e7f5ec; color: #1d6b3e; font-weight: 600; text-align: left; border-left: 4px solid #2e9e5b; }
        .px .tabla-av td.act { min-width: 220px; font-weight: 600; color: var(--n-900); }
        .px .tabla-av td.act small { display: block; font-weight: 400; color: var(--n-700); }
        .px .tabla-av .mes b { display: block; font-size: 13px; color: var(--n-900); }
        .px .tabla-av .mes small { color: var(--n-700); font-size: 10.5px; }
        .px .tabla-av .mes.ok b { color: #13855c; } .px .tabla-av .mes.falta b { color: var(--err-osc); }
        .px .tabla-av .mes.futuro { opacity: .45; }
        .px .tabla-av .mes.vac { background: repeating-linear-gradient(135deg, rgba(var(--warn-rgb), .18) 0 6px, transparent 6px 12px); color: #8a6100; font-weight: 700; }
        .px .tabla-av th.actual { color: var(--p-osc); font-weight: 700; }
        .px .manual { font-size: 11.5px; color: var(--n-700); font-style: italic; }
        .px .cumple { position: relative; height: 20px; min-width: 90px; border-radius: 999px; background: rgba(var(--p-rgb), .08); overflow: hidden; }
        .px .cumple span { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 999px; }
        .px .cumple b { position: relative; font-size: 11.5px; line-height: 20px; color: var(--n-900); }
        .px .cumple.bien span { background: rgba(28, 200, 138, .45); } .px .cumple.medio span { background: rgba(246, 194, 62, .55); } .px .cumple.bajo span { background: rgba(231, 74, 59, .35); }
        .px .sin-dato { color: var(--n-700); }
        .px .tabla-wrap { overflow-x: auto; }
        .px .tarjetas-av { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--gap); margin-bottom: var(--gap); }
        .px .tarjetas-av .vidrio { padding: 16px 18px; }
        .px .tarjetas-av .num { font-size: 28px; font-weight: 600; color: var(--p-osc); line-height: 1.1; }
        .px .tarjetas-av .etq { font-size: 12px; color: var(--n-700); text-transform: uppercase; }
        .px .nota-poai .num { font-size: 34px; }
        .px .escala { display: inline-block; margin-left: 8px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; vertical-align: middle; }
        .px .escala.bien { background: rgba(28, 200, 138, .18); color: #13855c; } .px .escala.medio { background: rgba(246, 194, 62, .25); color: #8a6100; }
        .px .ritmo { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .px .ritmo.bien { background: rgba(28, 200, 138, .18); color: #13855c; } .px .ritmo.medio { background: rgba(246, 194, 62, .25); color: #8a6100; }
        .px .ritmo.bajo { background: rgba(231, 74, 59, .15); color: var(--err-osc); } .px .ritmo.nada { background: rgba(var(--p-rgb), .08); color: var(--n-700); }
        .px .ritmo.bien::before { content: '\25CF  '; } .px .ritmo.medio::before { content: '\25CF  '; } .px .ritmo.bajo::before { content: '\25CF  '; }
        .px a.tarjeta-link { display: block; text-decoration: none; color: inherit; } .px a.tarjeta-link:hover { box-shadow: 0 0 0 2px rgba(var(--p-rgb), .25); }
        .px #complementarios { scroll-margin-top: 90px; }
        .px .tabla-ritmo td:not(.act) { white-space: nowrap; }
        .px .escala.bajo { background: rgba(231, 74, 59, .15); color: var(--err-osc); } .px .escala.nada { background: rgba(var(--p-rgb), .08); color: var(--n-700); }
        .px .comp-eval { display: grid; grid-template-columns: 1fr auto 110px; gap: 4px 10px; align-items: center; font-size: 12px; margin-top: 10px; }
        .px .comp-eval span { color: var(--n-700); }
        .px .meses-seg { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .px .meses-seg a { padding: 6px 14px; border-radius: 999px; border: 1px solid var(--borde); font-size: 13px; text-decoration: none; color: var(--n-700); background: #fff; }
        .px .meses-seg a.activo { background: var(--p); border-color: var(--p); color: #fff; }
        .px .meses-seg a.pend { border-color: var(--err); color: var(--err-osc); font-weight: 600; }
        .px .meses-seg a.pend::after { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--err); margin-left: 6px; vertical-align: middle; }
        .px .meses-seg a.pend.activo { background: var(--err); border-color: var(--err); color: #fff; }
        .px .meses-seg a.pend.activo::after { background: #fff; }
        .px .aviso-pend { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; padding: 13px 18px; border-radius: 16px; margin-bottom: var(--gap);
            background: rgba(var(--err-rgb), .08); color: var(--err-osc); border: 1px solid rgba(var(--err-rgb), .3); font-size: 13.5px; }
        .px .aviso-pend i.fa-exclamation-triangle { font-size: 18px; }
        .px .aviso-pend .ir { display: flex; flex-wrap: wrap; gap: 6px; }
        .px .aviso-pend .ir a { padding: 4px 12px; border-radius: 999px; background: #fff; border: 1px solid rgba(var(--err-rgb), .4); color: var(--err-osc); font-size: 12.5px; font-weight: 600; text-decoration: none; }
        .px .aviso-pend .ir a:hover { background: var(--err); color: #fff; }
        .px .tabla-av .mes.sin-reg.pend { background: rgba(var(--err-rgb), .07); color: var(--err-osc); }
        .px .tabla-av .mes .tarde { display: block; font-size: 10px; color: #8a6100; }
        .px .tabla-seg td { text-align: left; }
        .px .tabla-seg input { border: 1px solid rgba(var(--p-rgb), .38); border-radius: 10px; padding: 6px 10px; font-size: 13px; width: 100%; font-family: inherit; }
        .px .tabla-seg input.cant { width: 90px; text-align: center; font-weight: 600; }
        .px .tabla-seg .prog { text-align: center; white-space: nowrap; }
        .px .tabla-seg td:last-child { min-width: 320px; } .px .tabla-seg td.act { min-width: 260px; }
        .px .guardar-seg { display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px; align-items: center; font-size: 12.5px; color: var(--n-700); }
        .px .tabla-av .mes.sin-reg { color: var(--n-700); }
        .px .vistas { display: inline-flex; gap: 4px; padding: 4px; border-radius: 999px; background: rgba(var(--p-rgb), .06); margin-bottom: 12px; }
        .px .vistas a { padding: 5px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 500; color: var(--n-700); text-decoration: none; }
        .px .vistas a.activo { background: var(--p); color: #fff; }
        .px .tabla-av .mes.per { min-width: 90px; }
        .px .tabla-av .mes.per b { font-size: 15px; }
        .px .tabla-av .mes .pct { display: block; font-size: 11px; font-weight: 600; color: var(--n-700); }
        .px .tabla-av .mes.en-curso { background: rgba(var(--p-rgb), .04); }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <?php tm_cargador('Calculando el avance'); ?>
                <div class="encabezado aparece">
                    <div>
                        <h1>Avance del POAI <?php echo (int)$p['gestion']; ?></h1>
                        <div class="meta">
                            <span><i class="fas fa-user mr-1"></i><?php echo $h($p['persona']); ?></span>
                            <span><i class="fas fa-file-signature mr-1"></i><?php echo $h(poai_titulo_doc($p)); ?></span>
                            <span><i class="fas fa-barcode mr-1"></i><?php echo $p['codigo'] ? $h($p['codigo']) : 'BORRADOR — sin código'; ?></span>
                            <?php echo poai_estado_tag($p['estado']); ?>
                        </div>
                    </div>
                    <?php poai_nav($link, $perm['propio'] ? 'mi' : 'equipo'); ?>
                </div>
                <?php poai_aviso_html(); ?>
                <?php if ($pendientes) { ?>
                <div class="aviso-pend aparece" role="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php if ($perm['propio']) { ?>
                        <div><b>No actualizó <?php echo $h(poai_meses_texto($pendientes)); ?>.</b> Actualícelo<?php echo count($pendientes) > 1 ? 's' : ''; ?> para que cuente<?php echo count($pendientes) > 1 ? 'n' : ''; ?> en su evaluación: mientras tanto cuenta<?php echo count($pendientes) > 1 ? 'n' : ''; ?> como 0.</div>
                        <div class="ir"><?php foreach ($pendientes as $m) { ?><a href="poai_avance.php?id=<?php echo $id; ?>&amp;mes=<?php echo $m; ?>#registrar"><?php echo ucfirst($MES_LARGO[$m]); ?></a><?php } ?></div>
                    <?php } else { ?>
                        <div><b>Meses sin actualizar: <?php echo $h(poai_meses_texto($pendientes)); ?>.</b> Cuentan como 0 hasta que la persona los registre; puede pedirle que los complete (solo ella puede hacerlo).</div>
                    <?php } ?>
                </div>
                <?php } ?>

                <div class="franja vidrio">
                    <span><i class="fas fa-sync-alt mr-1"></i>Se cuenta solo con los registros del sistema. Actualizado: <b><?php echo $h($actualizado); ?></b></span>
                    <span><i class="far fa-calendar-check mr-1"></i><?php echo $hasta ? 'Avance contado hasta <b>' . $h($mes_txt) . ' ' . (int)$p['gestion'] . '</b> (el mes en curso aún puede subir)' : 'La gestión ' . (int)$p['gestion'] . ' aún no empieza: el avance se cuenta desde enero.'; ?></span>
                    <a class="btn-p chico" href="poai_avance.php?id=<?php echo $id; ?>&amp;actualizar=1"><i class="fas fa-redo"></i> Actualizar ahora</a>
                    <a class="btn-p chico" href="imprime_poai_avance.php?id=<?php echo $id; ?>&amp;vista=<?php echo $h($vista); ?>" onclick="window.open(this.href, 'poai_avance_doc', 'width=1100,height=900,scrollbars=yes,resizable=yes'); return false;" title="Informe del avance al cierre del último mes, para imprimir o descargar en PDF"><i class="fas fa-print"></i> Imprimir informe</a>
                    <a class="btn-p chico" href="<?php echo $h($volver); ?>"><i class="fas fa-arrow-left"></i> Volver</a>
                </div>

                <?php
                // Resumen: actividades automáticas a la fecha
                $n_auto = 0; $suma_pct = 0; $n_pct = 0;
                foreach ($p['actividades'] as $a) {
                    if ($a['indicador'] === '' || !isset($POAI_INDICADORES[$a['indicador']])) { continue; }
                    $n_auto++; $c = poai_cumplimiento($a, $hasta);
                    if ($c['pct'] !== null) { $suma_pct += $c['pct']; $n_pct++; }
                }
                ?>
                <div class="tarjetas-av">
                    <div class="vidrio"><div class="etq">Actividades que se cuentan solas</div><div class="num"><?php echo $n_auto; ?></div><div class="manual">de <?php echo count($p['actividades']); ?> actividades del POAI</div></div>
                    <div class="vidrio nota-poai"><div class="etq">Nota del POAI<?php echo $hasta_eval > 0 ? ' al cierre de ' . $MES_LARGO[$hasta_eval] : ''; ?></div>
                        <div class="num"><?php echo $eval['nota'] !== null ? str_replace('.', ',', (string)$eval['nota']) . '%' : '—'; ?><span class="escala <?php echo $eval['escala'][1]; ?>"><?php echo $h($eval['escala'][0]); ?></span></div>
                        <?php if ($eval['comps']) { ?><div class="comp-eval"><?php foreach ($eval['comps'] as $nom => $c) { if ($c['score'] === null) { continue; } ?>
                            <span><?php echo $h($nom); ?></span><span>peso <?php echo (int)$c['peso']; ?>%</span><?php echo $barra($c['score']); ?>
                        <?php } ?></div><?php } else { ?><div class="manual">Se calcula al cerrar el primer mes de ejecución.</div><?php } ?>
                    </div>
                    <?php if (!poai_es_tecnico($link, $p["idnivel_telesalud"])) { ?>
                    <a class="vidrio tarjeta-link" href="#complementarios"><div class="etq">Grupos prioritarios</div>
                        <div class="num"><?php echo $prio_ev['con_meta'] ? $prio_ev['en_ritmo'] . ' de ' . $prio_ev['con_meta'] : '—'; ?></div>
                        <div class="manual"><?php echo $prio_ev['con_meta'] ? 'grupos en ritmo' . ($hasta_eval > 0 ? ' al cierre de ' . $MES_LARGO[$hasta_eval] : '') : 'Se evalúa al cerrar el primer mes'; ?> · no entra en la nota</div></a>
                    <?php } ?>
                </div>

                <?php if ($p['prioritarios'] || $p['meta_reconsultas'] !== null) { ?>
                <section class="caja-av vidrio" id="complementarios">
                    <h2><i class="fas fa-traffic-light mr-1"></i>Indicadores complementarios<?php echo $hasta_eval > 0 ? ' al cierre de ' . $h($MES_LARGO[$hasta_eval]) : ''; ?></h2>
                    <p class="intro">No entran en la nota del POAI: los grupos prioritarios son las mismas atenciones de Telemedicina clasificadas por tipo de paciente. Se comparan con lo <b>esperado a la fecha</b> (meta anual × meses cerrados ÷ 12). <span class="ritmo bien">En ritmo</span> 90% o más del esperado · <span class="ritmo medio">Algo atrasado</span> 70 a 89% · <span class="ritmo bajo">Atrasado</span> menos de 70%.</p>
                    <?php if ($hasta_eval < 1) { ?><div class="manual">Se evalúa al cerrar el primer mes de ejecución.</div><?php } else { ?>
                    <div class="tabla-wrap"><table class="tabla-av tabla-ritmo">
                        <thead><tr><th class="izq">Indicador</th><th>Meta</th><th>Esperado a la fecha</th><th>Logrado</th><th>% del esperado</th><th>Situación</th></tr></thead>
                        <tbody>
                        <?php if ($prio_ev['grupos']) { ?><tr class="comp"><td colspan="6">Grupos prioritarios · <?php echo $prio_ev['en_ritmo']; ?> de <?php echo $prio_ev['con_meta']; ?> en ritmo</td></tr><?php } ?>
                        <?php foreach ($prio_ev['grupos'] as $g) { ?>
                            <tr><td class="act izq"><?php echo $h($g['actividad']); ?></td><td><?php echo $g['meta'] ?: '—'; ?> <small>al año</small></td><td><?php echo $g['meta'] ? $g['esperado'] : '—'; ?></td>
                                <td><b><?php echo $g['logrado']; ?></b></td><td><?php echo $g['pct'] !== null ? str_replace('.', ',', (string)$g['pct']) . '%' : '—'; ?></td>
                                <td><span class="ritmo <?php echo $g['ritmo'][1]; ?>"><?php echo $h($g['ritmo'][0]); ?></span></td></tr>
                        <?php } ?>
                        <?php if ($p['meta_reconsultas'] !== null) { ?>
                            <tr class="comp"><td colspan="6">Reconsultas</td></tr>
                            <tr><td class="act izq">% de atenciones que son reconsultas<small><?php echo $recon_cierre && $recon_cierre['total'] ? $recon_cierre['repetidas'] . ' de ' . $recon_cierre['total'] . ' atenciones' : 'sin atenciones aún'; ?></small></td>
                                <td><?php echo (int)$p['meta_reconsultas']; ?>%</td><td><?php echo (int)$p['meta_reconsultas']; ?>%</td>
                                <td><b><?php echo $recon_cierre && $recon_cierre['pct'] !== null ? str_replace('.', ',', (string)$recon_cierre['pct']) . '%' : '—'; ?></b></td>
                                <td><?php echo $recon_ev ? str_replace('.', ',', (string)$recon_ev['pct']) . '%' : '—'; ?></td>
                                <td><?php if ($recon_ev) { ?><span class="ritmo <?php echo $recon_ev['ritmo'][1]; ?>"><?php echo $h($recon_ev['ritmo'][0]); ?></span><?php } else { ?><span class="ritmo nada">Sin datos</span><?php } ?></td></tr>
                        <?php } ?>
                        </tbody>
                    </table></div>
                    <?php } ?>
                </section>
                <?php } ?>

                <?php if ($editables && $manuales) { ?>
                <section class="caja-av vidrio" id="registrar">
                    <h2><i class="fas fa-edit mr-1"></i>Registrar el avance de las actividades manuales</h2>
                    <p class="intro">Anote cuántas realizó en el mes y un detalle corto (qué, dónde o con quién). Puede registrar o corregir cualquier mes en cualquier momento; lo ideal es hacerlo al terminar cada mes. Los meses en rojo están sin actualizar.</p>
                    <div class="meses-seg"><?php foreach ($editables as $m) { $cl = trim(($m === $mes_sel ? 'activo' : '') . (in_array($m, $pendientes, true) ? ' pend' : '')); ?><a href="poai_avance.php?id=<?php echo $id; ?>&amp;mes=<?php echo $m; ?>#registrar"<?php echo $cl !== '' ? ' class="' . $cl . '"' : ''; ?><?php echo in_array($m, $pendientes, true) ? ' title="Sin actualizar"' : ''; ?>><?php echo ucfirst($MES_LARGO[$m]); ?></a><?php } ?></div>
                    <form method="POST" action="guarda_poai_seguimiento.php">
                        <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                        <input type="hidden" name="idpoai" value="<?php echo $id; ?>">
                        <input type="hidden" name="mes" value="<?php echo $mes_sel; ?>">
                        <div class="tabla-wrap">
                        <table class="tabla-av tabla-seg">
                            <thead><tr><th class="izq">Actividad</th><th>Programado en <?php echo $h($MES_LARGO[$mes_sel]); ?></th><th class="izq">Realizadas</th><th class="izq">Detalle</th></tr></thead>
                            <tbody>
                            <?php foreach ($manuales as $a) { $ida = (int)$a['idpoai_actividad'];
                                $prog = $a['bloque'] === 'PRIORITARIO' ? '' : (int)$a[sprintf('meta_%02d', $mes_sel)];
                                $av = $a[sprintf('avance_%02d', $mes_sel)]; $de = (string)$a[sprintf('detalle_%02d', $mes_sel)]; ?>
                                <tr>
                                    <td class="act izq"><?php echo $h($a['actividad']); ?><small><?php echo $h($a['bloque'] === 'PRIORITARIO' ? 'Grupo prioritario · meta anual ' . (int)$a['meta_anual'] : $a['componente']); ?></small></td>
                                    <td class="prog"><?php echo $prog === '' ? '—' : $prog; ?></td>
                                    <td><input type="number" class="cant" name="seg[<?php echo $ida; ?>][cantidad]" min="0" value="<?php echo $av === null ? '' : (int)$av; ?>" placeholder="—" aria-label="Realizadas: <?php echo $h($a['actividad']); ?>"></td>
                                    <td><input type="text" name="seg[<?php echo $ida; ?>][detalle]" maxlength="255" value="<?php echo $h($de); ?>" placeholder="Ej.: Feria en la plaza principal, 45 personas atendidas" aria-label="Detalle: <?php echo $h($a['actividad']); ?>"></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                        <div class="guardar-seg"><span>Deje en blanco lo que no corresponde a este mes. Si no realizó una actividad programada, ponga 0.</span><button type="submit" class="btn-p primario"><i class="fas fa-save"></i> Guardar <?php echo $h($MES_LARGO[$mes_sel]); ?></button></div>
                    </form>
                </section>
                <?php } elseif ($perm['propio'] && $p['estado'] !== 'APROBADO') { ?>
                    <div class="aviso-poai info"><i class="fas fa-info-circle"></i><div>El avance de las actividades manuales se registra aquí cuando su POAI esté <b>aprobado</b>.</div></div>
                <?php } ?>

                <section class="caja-av vidrio">
                    <h2 id="tabla">Actividades y cronograma</h2>
                    <p class="intro">En cada <?php echo $vista === 'mes' ? 'mes' : 'periodo'; ?>: <b>lo logrado</b> y debajo lo programado<?php echo $vista === 'mes' ? '' : ', con el % cumplido de lo programado hasta hoy (el periodo en curso aparece sombreado)'; ?>. Las automáticas se cuentan solas; las manuales, con lo que registra la persona<?php echo $vista === 'mes' ? ' (pase el cursor para ver el detalle y la fecha de registro). <span style="color: var(--err-osc);"><b>—</b> en rojo</span>: mes sin actualizar (cuenta 0). <i class="far fa-clock"></i> fecha: registrado después del día 10 del mes siguiente' : ''; ?>.</p>
                    <nav class="vistas" aria-label="Ver el avance por"><?php foreach ($VISTAS as $k => $tv) { ?><a href="<?php echo $h($url_vista($k)); ?>"<?php echo $k === $vista ? ' class="activo" aria-current="page"' : ''; ?>><?php echo $tv; ?></a><?php } ?></nav>
                    <div class="tabla-wrap">
                    <table class="tabla-av">
                        <thead><tr><th class="izq">Actividad</th>
                            <?php if ($vista === 'mes') { foreach ($POAI_MESES as $m => $t) { ?><th<?php echo $m === $hasta && (int)$p['gestion'] === (int)date('Y') ? ' class="actual"' : ''; ?>><?php echo $t; ?></th><?php } } else { foreach ($periodos as $pe) { ?><th><?php echo $h($pe[0]); ?></th><?php } } ?>
                            <th>Programado<br>a la fecha</th><th>Logrado</th><th>Cumplimiento</th></tr></thead>
                        <tbody>
                        <?php foreach ($pesos as $c) { if (!$por_comp[$c['c']]) { continue; } ?>
                            <tr class="comp"><td colspan="<?php echo ($vista === 'mes' ? 12 : count($periodos)) + 4; ?>"><?php echo $h($c['c']); ?> · peso <?php echo (int)$c['p']; ?>%</td></tr>
                            <?php foreach ($por_comp[$c['c']] as $a) {
                                $auto = $a['indicador'] !== '' && isset($POAI_INDICADORES[$a['indicador']]);
                                $cu = poai_cumplimiento($a, $hasta); ?>
                            <tr>
                                <td class="act izq"><?php echo $h($a['actividad']); ?><small><?php echo $auto ? '<i class="fas fa-sync-alt"></i> automática' : 'manual'; ?> · <?php echo $h(poai_texto_meta($a)); ?></small></td>
                                <?php if ($vista !== 'mes') { foreach ($periodos as $pe) { echo $celda_periodo($a, $pe[1], $auto); } }
                                else for ($m = 1; $m <= 12; $m++) {
                                    $meta = (int)$a[sprintf('meta_%02d', $m)]; $av = $a[sprintf('avance_%02d', $m)];
                                    $es_vac = !empty($a['dividir_11']) && in_array($m, $vac, true);
                                    if ($es_vac && !$meta) { echo '<td class="mes vac">V</td>'; continue; }
                                    if ($m > $hasta) { echo '<td class="mes futuro"><small>' . ($meta ?: '') . '</small></td>'; continue; }
                                    if (!$auto && $av === null) {
                                        $pend = $meta && $m <= $ult_cerrado;
                                        echo '<td class="mes sin-reg' . ($pend ? ' pend' : '') . '"' . ($pend ? ' title="Sin registrar: cuenta como 0 hasta que se actualice"' : ($meta ? ' title="Sin registro"' : '')) . '><b>' . ($pend ? '—' : '·') . '</b><small>' . ($meta ? '/' . $meta : '') . '</small></td>'; continue;
                                    }
                                    $cls = $meta && (int)$av >= $meta ? ' ok' : ($meta && $m < $hasta ? ' falta' : '');
                                    $det = $auto ? '' : (string)$a[sprintf('detalle_%02d', $m)];
                                    $f_reg = !$auto && isset($fechas_seg[(int)$a['idpoai_actividad']][$m]) ? $fechas_seg[(int)$a['idpoai_actividad']][$m] : '';
                                    $tarde = $f_reg !== '' && poai_seg_tarde($p['gestion'], $m, $f_reg);
                                    $tit = trim($det . ($f_reg !== '' ? ($det !== '' ? ' · ' : '') . 'Registrado el ' . date('d/m/Y', strtotime($f_reg)) . ($tarde ? ' (después del cierre del mes)' : '') : '')); ?>
                                    <td class="mes<?php echo $cls; ?>"<?php echo $tit !== '' ? ' title="' . $h($tit) . '"' : ''; ?>><b><?php echo (int)$av; ?></b><small><?php echo $meta ? '/' . $meta : ''; ?></small><?php if ($tarde) { ?><span class="tarde"><i class="far fa-clock"></i> <?php echo date('d/m', strtotime($f_reg)); ?></span><?php } ?></td>
                                <?php } ?>
                                <td><?php echo $cu['programado']; ?></td><td><b><?php echo $cu['logrado']; ?></b></td><td><?php echo $barra($cu['pct']); ?></td>
                            </tr>
                            <?php } ?>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </section>

                <?php if ($p['prioritarios']) { ?>
                <section class="caja-av vidrio">
                    <h2>Grupos prioritarios</h2>
                    <p class="intro">Atenciones del año a cada grupo (teleinterconsultas, teleconsultas y telemetrías). Una atención puede contar en más de un grupo.</p>
                    <div class="tabla-wrap">
                    <table class="tabla-av">
                        <thead><tr><th class="izq">Grupo prioritario</th>
                            <?php if ($vista === 'mes') { foreach ($POAI_MESES as $m => $t) { ?><th><?php echo $t; ?></th><?php } } else { foreach ($periodos as $pe) { ?><th><?php echo $h($pe[0]); ?></th><?php } } ?>
                            <th>Meta anual</th><th>Logrado</th><th>Avance del año</th></tr></thead>
                        <tbody>
                        <?php foreach ($p['prioritarios'] as $a) {
                            $auto = $a['indicador'] !== '' && isset($POAI_INDICADORES[$a['indicador']]);
                            $logr = 0; for ($m = 1; $m <= $hasta; $m++) { $logr += (int)$a[sprintf('avance_%02d', $m)]; }
                            $pct = (int)$a['meta_anual'] > 0 ? min(100, round(100 * $logr / (int)$a['meta_anual'], 1)) : null; ?>
                            <tr>
                                <td class="act izq"><?php echo $h($a['actividad']); ?></td>
                                <?php if ($vista !== 'mes') { foreach ($periodos as $pe) { $s = 0; $reg = false; foreach ($pe[1] as $m) { if ($m <= $hasta && $a[sprintf('avance_%02d', $m)] !== null) { $reg = true; $s += (int)$a[sprintf('avance_%02d', $m)]; } } ?>
                                    <td class="mes per<?php echo min($pe[1]) > $hasta ? ' futuro' : (max($pe[1]) < $hasta ? '' : ' en-curso'); ?>"><?php echo min($pe[1]) <= $hasta && ($auto || $reg) ? '<b>' . $s . '</b>' : ''; ?></td>
                                <?php } } else { for ($m = 1; $m <= 12; $m++) { $av = $a[sprintf('avance_%02d', $m)]; ?>
                                    <td class="mes<?php echo $m > $hasta ? ' futuro' : ''; ?>"><?php echo $m <= $hasta && ($auto || $av !== null) ? '<b>' . (int)$av . '</b>' : ''; ?></td>
                                <?php } } ?>
                                <td><?php echo (int)$a['meta_anual']; ?></td><td><b><?php echo $logr; ?></b></td><td><?php echo $barra($pct); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </section>
                <?php } ?>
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
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
