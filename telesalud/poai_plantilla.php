<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;

// =========================================================================
// TELEGERENCIA · edición de una plantilla del POAI (solo ADMINISTRADOR)
//   Los cambios solo afectan a los POAI que se creen después (y a la gestión siguiente al copiarla).
//   Las actividades se muestran por secciones (componentes), como las ve el médico en su POAI:
//   cada sección tiene su total de ponderación y el botón «Repartir proporcionalmente».
//   El formulario envía las filas en el orden de la pantalla, con su bloque y componente ocultos:
//   guarda_poai_plantilla.php no cambia.
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
if (!poai_es_admin()) { tm_pantalla_sin_alcance('sin_acceso'); }
if (!poai_disponible($link)) { header('Location: telegerencia.php'); exit; }
$h = 'poai_h';
$pl = poai_plantilla_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0);
if (!$pl) { poai_aviso('error', 'La plantilla no existe.'); header('Location: telegerencia.php?tab=plantillas'); exit; }
$pesos = poai_pesos($pl['pesos']);
$csrf = poai_csrf();
$niveles = nt_niveles($link);
$es_tec = poai_es_tecnico($link, $pl['idnivel_telesalud']);
$es_coord = poai_es_coordinacion($link, $pl['idnivel_telesalud']);
$dmy = function ($f) { return $f && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$f, $m) ? $m[3] . '-' . $m[2] . '-' . $m[1] : (string)$f; };   // fechas en DD-MM-AAAA
$textos = ['razon_ser' => 'Razón de ser del puesto', 'disposiciones' => 'Disposiciones legales', 'funciones_generales' => 'Funciones generales',
    'funciones_especificas' => 'Funciones específicas', 'prioritarios_nota' => 'Nota de grupos prioritarios', 'formacion' => 'Formación', 'formacion_nota' => 'Nota de formación',
    'experiencia' => 'Experiencia', 'experiencia_nota' => 'Nota de experiencia', 'cualidades' => 'Cualidades', 'otros_requisitos' => 'Otros requisitos'];
$n_poai = poai_fila($link, "SELECT COUNT(*) AS n FROM poai WHERE idpoai_plantilla = '" . (int)$pl['idpoai_plantilla'] . "'");

// Ícono y color de cada sección (los mismos del editor del médico)
$COMP_ESTILO = ['TELEMEDICINA' => ['fa-stethoscope', '37, 99, 235'], 'TELEEDUCACIÓN' => ['fa-chalkboard-teacher', '124, 58, 237'],
    'TELEGERENCIA' => ['fa-briefcase', '13, 148, 136'], 'TELEEPIDEMIOLOGÍA' => ['fa-chart-area', '217, 119, 6'],
    'MONITOREO DE RECURSOS HUMANOS' => ['fa-user-check', '219, 39, 119'], 'OTRAS ACTIVIDADES' => ['fa-th-large', '107, 114, 128'],
    'PROCESOS Y ACTIVIDADES' => ['fa-project-diagram', '13, 110, 160'], '__P' => ['fa-users', '220, 53, 69'], '__F' => ['fa-bullseye', '13, 110, 160']];
$comp_estilo = function ($c) use ($COMP_ESTILO) { return isset($COMP_ESTILO[$c]) ? $COMP_ESTILO[$c] : ['fa-layer-group', '78, 115, 223']; };

// --- Secciones: componentes (OTRAS ACTIVIDADES al final), funciones del técnico y grupos prioritarios ---
$orden_c = array_keys($pesos);
usort($orden_c, function ($x, $y) use ($pesos) { return (($pesos[$x]['c'] === 'OTRAS ACTIVIDADES') - ($pesos[$y]['c'] === 'OTRAS ACTIVIDADES')) ?: ($x - $y); });
$sec_act = [];
foreach ($orden_c as $i) { $c = $pesos[$i]; $sec_act[$c['c']] = ['comp' => $c['c'], 'peso' => (int)$c['p'], 'huerfana' => false, 'filas' => []]; }
$sec_fun = []; $sec_pri = [];
foreach ($pl['actividades'] as $a) {
    if ($a['bloque'] === 'PRIORITARIO') { $sec_pri[] = $a; continue; }
    if ($a['bloque'] === 'FUNCION') { $sec_fun[] = $a; continue; }
    if (!isset($sec_act[$a['componente']])) { $sec_act[$a['componente']] = ['comp' => $a['componente'], 'peso' => 0, 'huerfana' => true, 'filas' => []]; }
    $sec_act[$a['componente']]['filas'][] = $a;
}
$comp_pri = isset($sec_act['TELEMEDICINA']) ? 'TELEMEDICINA' : ($pesos ? $pesos[0]['c'] : 'TELEMEDICINA');   // componente de los grupos prioritarios nuevos
$con_fun = $es_tec || $sec_fun;
$con_pri = !$es_tec || $sec_pri;

// Una fila. $tipo: ACTIVIDAD | PRIORITARIO | FUNCION. Bloque y componente van ocultos: los define la sección.
function poai_fila_plantilla($clave, $a, $tipo, $comp, $es_tec) {
    global $POAI_PERIODOS, $POAI_INDICADORES;
    $n = 'act[' . $clave . ']';
    $ind_sel = function ($a) use ($n, $POAI_INDICADORES) { ?>
        <td class="c-ind"><select name="<?php echo $n; ?>[indicador]" title="Cómo se registra el avance"><option value="">Manual</option><?php foreach ($POAI_INDICADORES as $k => $t) { ?><option value="<?php echo $k; ?>"<?php echo $a['indicador'] === $k ? ' selected' : ''; ?>><?php echo poai_h($t); ?></option><?php } ?></select></td>
    <?php }; ?>
    <tr>
        <td class="asa"><span class="agarre" title="Arrastre para mover la fila"><i class="fas fa-grip-vertical"></i></span><b class="nro"></b><span class="flechas"><button type="button" data-mover="-1" title="Subir" aria-label="Subir fila"><i class="fas fa-chevron-up"></i></button><button type="button" data-mover="1" title="Bajar" aria-label="Bajar fila"><i class="fas fa-chevron-down"></i></button></span>
            <input type="hidden" name="<?php echo $n; ?>[bloque]" value="<?php echo $tipo; ?>"><input type="hidden" class="h-comp" name="<?php echo $n; ?>[componente]" value="<?php echo poai_h($comp); ?>">
            <?php if ($tipo === 'PRIORITARIO') { ?><input type="hidden" name="<?php echo $n; ?>[ponderacion]" value=""><?php } ?>
            <?php if ($tipo !== 'ACTIVIDAD') { ?><input type="hidden" name="<?php echo $n; ?>[periodicidad]" value="<?php echo poai_h($tipo === 'FUNCION' ? 'ANUAL' : ($a['periodicidad'] ?: 'ANUAL')); ?>"><?php } ?></td>
        <td class="c-act"><textarea name="<?php echo $n; ?>[actividad]" rows="1" maxlength="255" class="crece" aria-label="<?php echo $tipo === 'PRIORITARIO' ? 'Grupo prioritario' : ($tipo === 'FUNCION' ? 'Función' : 'Actividad'); ?>"><?php echo poai_h($a['actividad']); ?></textarea></td>
        <?php if ($tipo === 'FUNCION' || ($tipo === 'ACTIVIDAD' && $es_tec)) { ?>
        <td class="c-res"><textarea name="<?php echo $n; ?>[resultado]" rows="1" maxlength="500" class="crece" aria-label="Resultado"><?php echo poai_h(isset($a['resultado']) ? (string)$a['resultado'] : ''); ?></textarea></td>
        <?php } ?>
        <?php if ($tipo !== 'PRIORITARIO') { ?>
        <td class="c-pond"><input type="number" class="pond" name="<?php echo $n; ?>[ponderacion]" min="0" max="100" value="<?php echo $a['ponderacion'] === null ? '' : (int)$a['ponderacion']; ?>" aria-label="Ponderación %"></td>
        <?php } ?>
        <?php if ($tipo === 'ACTIVIDAD') { ?>
        <td class="c-per"><select name="<?php echo $n; ?>[periodicidad]" aria-label="Periodicidad"><?php foreach ($POAI_PERIODOS as $k => $t) { ?><option value="<?php echo $k; ?>"<?php echo $a['periodicidad'] === $k ? ' selected' : ''; ?>><?php echo $t; ?></option><?php } ?></select></td>
        <?php } ?>
        <?php if ($tipo !== 'FUNCION') { ?>
        <td class="c-meta"><input type="number" name="<?php echo $n; ?>[meta_periodo]" min="0" value="<?php echo (int)$a['meta_periodo']; ?>" aria-label="<?php echo $tipo === 'PRIORITARIO' ? 'Meta anual' : 'Meta por periodo'; ?>" title="<?php echo $tipo === 'PRIORITARIO' ? 'Total del año' : 'Meta de cada periodo (por mes, por trimestre...). En ANUAL: total del año'; ?>"></td>
        <?php } ?>
        <td class="c-fte"><textarea name="<?php echo $n; ?>[fuente]" rows="1" maxlength="255" class="crece" aria-label="<?php echo $es_tec ? 'Medio de verificación' : 'Fuente'; ?>"><?php echo poai_h($a['fuente']); ?></textarea></td>
        <?php if ($tipo !== 'FUNCION') { $ind_sel($a); } ?>
        <td class="c-quitar"><button type="button" class="btn-p chico peligro quitar-fila" title="Quitar esta fila" aria-label="Quitar fila"><i class="fas fa-trash-alt"></i></button></td>
    </tr>
<?php }
function poai_cab_plantilla($tipo, $es_tec) { ?>
    <thead><tr><th class="asa">Orden</th><th><?php echo $tipo === 'PRIORITARIO' ? 'Grupo prioritario' : ($tipo === 'FUNCION' ? 'Función' : 'Actividad'); ?></th>
        <?php if ($tipo === 'FUNCION' || ($tipo === 'ACTIVIDAD' && $es_tec)) { ?><th>Resultado</th><?php } ?>
        <?php if ($tipo !== 'PRIORITARIO') { ?><th>Pond. %</th><?php } ?>
        <?php if ($tipo === 'ACTIVIDAD') { ?><th>Periodicidad</th><?php } ?>
        <?php if ($tipo !== 'FUNCION') { ?><th><?php echo $tipo === 'PRIORITARIO' ? 'Meta anual' : 'Meta por periodo'; ?></th><?php } ?>
        <th><?php echo $es_tec ? 'Medio de verificación' : 'Fuente'; ?></th>
        <?php if ($tipo !== 'FUNCION') { ?><th>Avance</th><?php } ?>
        <th></th></tr></thead>
<?php }
// Una sección (tarjeta) con su tabla
function poai_seccion_plantilla($tipo, $comp, $titulo, $sub, $estilo, $filas, $es_tec, $huerfana = false, $nota = '') { ?>
    <section class="seccion-pl<?php echo $huerfana ? ' huerfana' : ''; ?>" style="--cc: <?php echo $estilo[1]; ?>;" data-tipo="<?php echo $tipo; ?>" data-comp="<?php echo poai_h($comp); ?>">
        <div class="sec-cab">
            <span class="sec-ico"><i class="fas <?php echo $estilo[0]; ?>"></i></span>
            <div class="sec-tit"><small><?php echo poai_h($sub); ?></small><h3><?php echo poai_h($titulo); ?></h3><?php if ($nota !== '') { ?><span class="sec-nota"><?php echo poai_h($nota); ?></span><?php } ?></div>
            <?php if ($tipo !== 'PRIORITARIO') { ?>
            <div class="sec-total"><span class="total-pill" aria-live="polite"></span>
                <button type="button" class="btn-p chico repartir" hidden title="Ajusta en proporción las demás filas para que la sección sume 100%. La última fila que usted editó queda fija."><i class="fas fa-balance-scale"></i> Repartir proporcionalmente</button></div>
            <?php } ?>
        </div>
        <?php if ($huerfana) { ?><div class="aviso-poai error mb-2"><i class="fas fa-exclamation-triangle"></i><div>Este componente no está en la tabla «Componentes y % de tiempo». Agréguelo allí o pase estas filas a otra sección arrastrándolas.</div></div><?php } ?>
        <div class="tabla-wrap">
        <table class="tabla-poai tabla-plantilla">
            <?php poai_cab_plantilla($tipo, $es_tec); ?>
            <tbody data-tipo="<?php echo $tipo; ?>" data-comp="<?php echo poai_h($comp); ?>">
            <?php foreach ($filas as $a) { poai_fila_plantilla((int)$a['idpoai_plantilla_actividad'], $a, $tipo, $comp, $es_tec); } ?>
            </tbody>
        </table>
        </div>
        <button type="button" class="btn-p chico mt-2 agregar-fila"><i class="fas fa-plus"></i> Agregar <?php echo $tipo === 'PRIORITARIO' ? 'grupo prioritario' : ($tipo === 'FUNCION' ? 'función' : 'actividad'); ?></button>
    </section>
<?php }
$vacia = ['bloque' => 'ACTIVIDAD', 'componente' => '', 'actividad' => '', 'resultado' => '', 'ponderacion' => null, 'periodicidad' => 'MENSUAL', 'meta_anual' => 0, 'meta_periodo' => 0, 'meta_texto' => '', 'fuente' => '', 'indicador' => ''];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Plantilla POAI</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); ?>
    <style>
        .px .bloque { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .bloque h2 { font-size: 18px; font-weight: 500; color: var(--p-osc); margin: 0 0 12px; }
        .px .tabla-plantilla { width: 100%; }
        .px .tabla-plantilla td { vertical-align: top; padding: 5px 4px; }
        .px .tabla-plantilla select, .px .tabla-plantilla input { min-width: 0; width: 100%; }
        .px .tabla-plantilla textarea.crece { width: 100%; min-height: 38px !important; resize: vertical; overflow: hidden; line-height: 1.35; }
        .px .tabla-plantilla .c-act { width: 25%; min-width: 170px; }
        .px .tabla-plantilla .c-res { width: 17%; min-width: 140px; }
        .px .tabla-plantilla .c-fte { width: 15%; min-width: 110px; }
        .px .tabla-plantilla .c-pond { width: 62px; }
        .px .tabla-plantilla .c-per { width: 112px; }
        .px .tabla-plantilla .c-meta { width: 66px; }
        .px .tabla-plantilla .c-ind { width: 168px; }
        .px .tabla-plantilla .c-ind select { min-width: 158px; }
        /* Selectores y números compactos dentro de la tabla, para que se lea completo «Mensual», «Manual»... */
        .px .form-poai .tabla-plantilla select { padding-left: 8px !important; padding-right: 22px !important; font-size: 13px; }
        .px .form-poai .tabla-plantilla input[type=number] { padding-left: 8px !important; padding-right: 4px !important; }
        .px .seccion-pl .tabla-wrap { overflow-x: auto; }
        .px .tabla-plantilla th { white-space: normal !important; line-height: 1.2; vertical-align: bottom; }
        .px .tabla-plantilla td.c-per select { min-width: 104px; }
        .px .tabla-plantilla td.c-ind, .px .tabla-plantilla td.c-quitar { white-space: nowrap; }
        .px .tabla-plantilla .c-quitar { width: 44px; text-align: center; }
        .px .tabla-plantilla td.asa, .px .tabla-plantilla th.asa { white-space: nowrap; vertical-align: middle; text-align: center; width: 58px; }
        .px .agarre { cursor: grab; color: #858796; padding: 4px 6px; display: inline-block; }
        .px .agarre:active { cursor: grabbing; }
        .px td.asa .nro { display: block; font-size: 12px; color: var(--p-osc); }
        .px td.asa .flechas button { border: 0; background: none; color: #858796; padding: 0 3px; font-size: 11px; cursor: pointer; }
        .px td.asa .flechas button:hover { color: var(--p); }
        .px tr.arrastrando { opacity: .45; }
        .px tr.destino-antes td { box-shadow: inset 0 3px 0 var(--p); }
        .px tr.destino-despues td { box-shadow: inset 0 -3px 0 var(--p); }
        .px tbody.destino-vacio { outline: 2px dashed var(--p); }
        .px tbody:empty::after { content: 'Sin filas: agregue una o arrastre aquí una fila de otra sección.'; display: table-cell; padding: 12px; color: #858796; font-size: 13px; }
        /* Secciones, con los colores del editor del médico */
        .px .seccion-pl { --cc: 78, 115, 223; border: 1px solid rgba(var(--cc), .35); border-left: 6px solid rgb(var(--cc)); border-radius: 18px; padding: 0 16px 16px; margin-bottom: 22px;
            background: rgba(255, 255, 255, .7); box-shadow: 0 10px 24px -18px rgba(var(--cc), .9); }
        .px .seccion-pl.huerfana { border-style: dashed; }
        .px .sec-cab { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0 -16px 12px; padding: 12px 16px; border-radius: 12px 18px 0 0;
            background: linear-gradient(90deg, rgba(var(--cc), .13), rgba(var(--cc), .03)); border-bottom: 1px solid rgba(var(--cc), .2); }
        .px .sec-ico { width: 38px; height: 38px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgb(var(--cc)); color: #fff; font-size: 16px; flex-shrink: 0; }
        .px .sec-tit { flex: 1; min-width: 180px; }
        .px .sec-tit small { display: block; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: rgba(var(--cc), .9); }
        .px .sec-tit h3 { font-size: 17px; font-weight: 700; color: rgb(var(--cc)); margin: 0; }
        .px .sec-nota { display: inline-block; margin-top: 2px; font-size: 11.5px; color: #5a5c69; background: rgba(var(--cc), .08); border-radius: 999px; padding: 1px 10px; }
        .px .tabla-plantilla input.pond.sin { border-color: #e0a100; background: #fff8e6; }
        .px .sec-total { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .px .total-pill { font-weight: 700; font-size: 14px; padding: 5px 12px; border-radius: 999px; background: #e7f5ec; color: #1e7b46; }
        .px .total-pill.falta { background: #fff4e0; color: #9a5b00; }
        .px .total-pill.pasa { background: #fde8e8; color: #b42318; }
        .px .seccion-pl .agregar-fila { background: rgba(var(--cc), .1); color: rgb(var(--cc)); }
        .px .seccion-pl .agregar-fila:hover { background: rgba(var(--cc), .2); }
        .px .separa-otras { display: flex; align-items: center; gap: 10px; color: #858796; font-size: 12px; margin: 4px 0 14px; }
        .px .separa-otras::before, .px .separa-otras::after { content: ''; flex: 1; border-top: 1px dashed #c5c8d6; }
        .px #tabla-pesos tfoot td { font-weight: 700; padding-top: 8px; }
        .px .barra-acciones { position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: flex-end; gap: 10px; padding: 12px 18px; margin-bottom: var(--gap); }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <div class="encabezado aparece">
                    <div>
                        <h1>Plantilla POAI</h1>
                        <div class="meta"><span><i class="fas fa-layer-group mr-1"></i><?php echo $h($pl['nombre']); ?> · gestión <?php echo (int)$pl['gestion']; ?></span>
                            <span><?php echo (int)$n_poai['n']; ?> POAI creados con ella</span></div>
                    </div>
                    <?php poai_nav($link, 'plantillas'); ?>
                </div>
                <?php poai_aviso_html(); ?>
                <div class="aviso-poai info"><i class="fas fa-info-circle"></i><div>Los cambios de la plantilla se aplican a los POAI que se creen después de guardar (y a la gestión siguiente cuando se copia la plantilla).<?php if ((int)$n_poai['n'] > 0) { ?> Los <?php echo (int)$n_poai['n']; ?> POAI ya creados guardaron su propia copia y no cambian.<?php } ?></div></div>

                <form class="form-poai" id="form-plantilla" method="POST" action="guarda_poai_plantilla.php">
                    <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                    <input type="hidden" name="accion" value="guardar">
                    <input type="hidden" name="idpoai_plantilla" value="<?php echo (int)$pl['idpoai_plantilla']; ?>">

                    <div class="bloque vidrio">
                        <h2>Datos generales</h2>
                        <div class="rejilla">
                            <div><label>Nombre (título del documento)</label><input type="text" name="nombre" maxlength="100" value="<?php echo $h($pl['nombre']); ?>" required></div>
                            <div><label>Nivel de Telesalud</label><input type="text" value="<?php echo $h(isset($niveles[(int)$pl['idnivel_telesalud']]) ? $niveles[(int)$pl['idnivel_telesalud']]['nombre'] : ''); ?>" readonly></div>
                            <div><label>Categoría</label><input type="text" name="categoria" maxlength="60" value="<?php echo $h($pl['categoria']); ?>"></div>
                            <div><label>Nivel de atención</label><input type="text" name="nivel_atencion" maxlength="60" value="<?php echo $h($pl['nivel_atencion']); ?>"></div>
                            <div><label for="f-elaboracion_desde">Elaboración desde</label><input type="text" id="f-elaboracion_desde" name="elaboracion_desde" value="<?php echo $h($dmy($pl['elaboracion_desde'])); ?>" placeholder="DD-MM-AAAA" pattern="\d{1,2}[-/]\d{1,2}[-/]\d{4}" title="Día-mes-año, por ejemplo 04-01-2027" maxlength="10" inputmode="numeric" class="fecha-dmy"></div>
                            <div><label for="f-elaboracion_hasta">Elaboración hasta</label><input type="text" id="f-elaboracion_hasta" name="elaboracion_hasta" value="<?php echo $h($dmy($pl['elaboracion_hasta'])); ?>" placeholder="DD-MM-AAAA" pattern="\d{1,2}[-/]\d{1,2}[-/]\d{4}" title="Día-mes-año, por ejemplo 04-01-2027" maxlength="10" inputmode="numeric" class="fecha-dmy"></div>
                            <div><label for="f-fecha_inicio_ejecucion">Inicio de ejecución</label><input type="text" id="f-fecha_inicio_ejecucion" name="fecha_inicio_ejecucion" value="<?php echo $h($dmy($pl['fecha_inicio_ejecucion'])); ?>" placeholder="DD-MM-AAAA" pattern="\d{1,2}[-/]\d{1,2}[-/]\d{4}" title="Día-mes-año, por ejemplo 04-01-2027" maxlength="10" inputmode="numeric" class="fecha-dmy"></div>
                            <div><label>Meta de reconsultas (%) — vacío si no aplica</label><input type="number" name="meta_reconsultas" min="0" max="100" value="<?php echo $pl['meta_reconsultas'] === null ? '' : (int)$pl['meta_reconsultas']; ?>"></div>
                            <div><label>Activa</label><select name="activo"><option value="SI"<?php echo $pl['activo'] === 'SI' ? ' selected' : ''; ?>>Sí</option><option value="NO"<?php echo $pl['activo'] !== 'SI' ? ' selected' : ''; ?>>No</option></select></div>
                        </div>
                    </div>

                    <div class="bloque vidrio">
                        <h2>Componentes y % de tiempo sugerido</h2>
                        <table class="tabla-poai tabla-plantilla" id="tabla-pesos">
                            <thead><tr><th class="asa">Orden</th><th>Componente</th><th style="width: 140px;">% tiempo</th><th style="width: 170px;">Tipo</th><th style="width: 44px;"></th></tr></thead>
                            <tbody>
                            <?php foreach ($pesos as $i => $c) { ?>
                                <tr><td class="asa"><span class="agarre" title="Arrastre para mover la fila"><i class="fas fa-grip-vertical"></i></span><b class="nro"></b><span class="flechas"><button type="button" data-mover="-1" title="Subir" aria-label="Subir fila"><i class="fas fa-chevron-up"></i></button><button type="button" data-mover="1" title="Bajar" aria-label="Bajar fila"><i class="fas fa-chevron-down"></i></button></span></td>
                                    <td><input type="text" name="peso_c[]" maxlength="60" value="<?php echo $h($c['c']); ?>"></td>
                                    <td><input type="number" class="peso" name="peso_p[]" min="0" max="100" value="<?php echo (int)$c['p']; ?>"></td>
                                    <td><select name="peso_t[]"><option value="E"<?php echo $c['t'] === 'E' ? ' selected' : ''; ?>>Específico</option><option value="C"<?php echo $c['t'] === 'C' ? ' selected' : ''; ?>>Continuo</option></select></td>
                                    <td class="c-quitar"><button type="button" class="btn-p chico peligro quitar-fila" title="Quitar este componente" aria-label="Quitar componente"><i class="fas fa-trash-alt"></i></button></td></tr>
                            <?php } ?>
                            </tbody>
                            <tfoot><tr><td></td><td style="text-align: right;">Total</td><td><span class="total-pill" id="total-pesos"></span></td><td colspan="2"></td></tr></tfoot>
                        </table>
                        <button type="button" class="btn-p chico mt-2" id="agregar-peso"><i class="fas fa-plus"></i> Agregar componente</button>
                        <div class="ayuda">El orden de esta tabla es el orden de las secciones (OTRAS ACTIVIDADES va siempre al final). Si agrega o cambia el nombre de un componente, guarde la plantilla para que aparezca su sección.</div>
                    </div>

                    <div class="bloque vidrio">
                        <h2><?php echo $es_tec ? 'Funciones, procesos y actividades sugeridos' : 'Actividades y grupos prioritarios sugeridos'; ?></h2>
                        <p class="etq mb-3"><i class="fas fa-grip-vertical mr-1"></i>Ordene las filas arrastrándolas desde <i class="fas fa-grip-vertical"></i> o con las flechas; para pasar una actividad a otra sección, arrástrela hasta esa sección. Cada sección debe sumar <b>100%</b>: si no suma, use <b>Repartir proporcionalmente</b> (la última fila que usted editó queda fija y las demás se ajustan en proporción). Nada se guarda hasta presionar <b>Guardar plantilla</b>.</p>
                        <div id="secciones">
                            <?php if ($con_fun && $es_tec) { poai_seccion_plantilla('FUNCION', 'FUNCIONES', 'Funciones y resultados', 'Ponderación de las funciones del cargo', $comp_estilo('__F'), $sec_fun, $es_tec); } ?>
                            <?php foreach ($sec_act as $c => $sec) {
                                $otras = $c === 'OTRAS ACTIVIDADES';
                                if ($otras && count($sec_act) > 1) { ?><div class="separa-otras"><span>Además de los componentes de Telesalud</span></div><?php }
                                poai_seccion_plantilla('ACTIVIDAD', $c, $c, $sec['huerfana'] ? 'Componente sin % de tiempo' : 'Componente · ' . $sec['peso'] . '% del tiempo', $comp_estilo($c), $sec['filas'], $es_tec, $sec['huerfana']);
                            } ?>
                            <div id="fin-actividades"></div>
                            <?php if ($con_fun && !$es_tec) { poai_seccion_plantilla('FUNCION', 'FUNCIONES', 'Funciones y resultados', 'Ponderación de las funciones del cargo', $comp_estilo('__F'), $sec_fun, $es_tec); } ?>
                            <?php if ($con_pri) { poai_seccion_plantilla('PRIORITARIO', $comp_pri, 'Grupos prioritarios', 'Solo meta anual (no llevan ponderación)', $comp_estilo('__P'), $sec_pri, $es_tec, false, $es_coord ? 'Meta departamental Referencia' : ''); } ?>
                        </div>
                        <?php foreach (['ACTIVIDAD', 'PRIORITARIO', 'FUNCION'] as $t) { ?>
                            <template id="modelo-<?php echo $t; ?>"><?php poai_fila_plantilla('__CLAVE__', array_merge($vacia, ['bloque' => $t, 'periodicidad' => $t === 'ACTIVIDAD' ? 'MENSUAL' : 'ANUAL']), $t, '', $es_tec); ?></template>
                        <?php } ?>
                    </div>

                    <div class="bloque vidrio">
                        <h2>Textos del documento <small class="etq">(un elemento por línea)</small></h2>
                        <div class="rejilla">
                            <?php foreach ($textos as $k => $t) { ?>
                                <div><label><?php echo $h($t); ?></label><textarea name="<?php echo $k; ?>" rows="6"><?php echo $h($pl[$k]); ?></textarea></div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="barra-acciones vidrio">
                        <a class="btn-p" href="telegerencia.php?tab=plantillas">Volver</a>
                        <button type="submit" class="btn-p primario"><i class="fas fa-save"></i> Guardar plantilla</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>
<script>
(function () {
    var filasDe = function (tb) { return Array.prototype.slice.call(tb.children).filter(function (x) { return x.tagName === 'TR'; }); };
    var valor = function (inp) { var v = inp.value.trim(); return v === '' ? null : Math.max(0, Math.min(100, parseInt(v, 10) || 0)); };

    // ---------- Textos que crecen hacia abajo ----------
    function crecer(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }
    document.addEventListener('input', function (e) { if (e.target.classList && e.target.classList.contains('crece')) { crecer(e.target); } });
    var crecerTodo = function (raiz) { (raiz || document).querySelectorAll('textarea.crece').forEach(crecer); };

    // ---------- Numeración y totales ----------
    function numerar(tb) { filasDe(tb).forEach(function (tr, i) { var b = tr.querySelector('.nro'); if (b) { b.textContent = i + 1; } }); }
    function pintarTotal(pill, suma, hay, vacias) {
        pill.classList.remove('falta', 'pasa');
        var sin = vacias ? ' · ' + vacias + (vacias === 1 ? ' fila sin %' : ' filas sin %') : '';
        if (suma === 100 && !vacias) { pill.innerHTML = '<i class="fas fa-check"></i> Total 100%'; return; }
        if (suma === 100) { pill.classList.add('falta'); pill.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Total 100%' + sin; return; }
        pill.classList.add(suma < 100 ? 'falta' : 'pasa');
        pill.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Total ' + suma + '% · ' + (suma < 100 ? 'faltan ' + (100 - suma) : 'sobran ' + (suma - 100)) + sin;
        if (!hay) { pill.innerHTML = 'Sin filas'; }
    }
    function totalSeccion(sec) {
        var pill = sec.querySelector('.total-pill'); if (!pill) { return; }
        var tb = sec.querySelector('tbody'), suma = 0, hay = false, vacias = 0;
        filasDe(tb).forEach(function (tr) {
            var p = tr.querySelector('input.pond'); if (!p) { return; }
            hay = true; var v = valor(p), t = tr.querySelector('textarea');
            var sin = v === null && t && t.value.trim() !== '';   // una actividad escrita sin ponderación
            p.classList.toggle('sin', sin); if (sin) { vacias++; }
            suma += v || 0;
        });
        pintarTotal(pill, suma, hay, vacias);
        sec.querySelector('.repartir').hidden = !hay || (suma === 100 && !vacias);
    }
    function totalPesos() {
        var s = 0; document.querySelectorAll('#tabla-pesos input.peso').forEach(function (i) { s += valor(i) || 0; });
        pintarTotal(document.getElementById('total-pesos'), s, true);
    }
    function totales() { document.querySelectorAll('.seccion-pl').forEach(totalSeccion); totalPesos(); }

    // ---------- Repartir proporcionalmente (la última fila editada de la sección queda fija) ----------
    function repartir(sec) {
        var tb = sec.querySelector('tbody'), filas = filasDe(tb).filter(function (tr) { return tr.querySelector('input.pond'); });
        if (!filas.length) { return; }
        var fija = filas.filter(function (tr) { return tr.classList.contains('editada'); })[0] || null;
        var otras = filas.filter(function (tr) { return tr !== fija; });
        var objetivo = 100;
        if (fija) { var vf = valor(fija.querySelector('input.pond')) || 0; if (!otras.length) { vf = 100; } fija.querySelector('input.pond').value = vf; objetivo = 100 - vf; }
        if (!otras.length) { totalSeccion(sec); return; }
        // Base: el valor actual; las filas vacías entran con el promedio de las demás (o todas iguales si no hay valores)
        var llenas = otras.map(function (tr) { return valor(tr.querySelector('input.pond')); }).filter(function (v) { return v !== null && v > 0; });
        var prom = llenas.length ? llenas.reduce(function (a, b) { return a + b; }, 0) / llenas.length : 1;
        var base = otras.map(function (tr) { var v = valor(tr.querySelector('input.pond')); return v === null ? prom : v; });
        var sb = base.reduce(function (a, b) { return a + b; }, 0);
        if (sb <= 0) { base = otras.map(function () { return 1; }); sb = otras.length; }
        var crudo = base.map(function (b) { return b * objetivo / sb; });
        var ent = crudo.map(Math.floor), resto = objetivo - ent.reduce(function (a, b) { return a + b; }, 0);
        crudo.map(function (c, i) { return [c - Math.floor(c), i]; }).sort(function (a, b) { return b[0] - a[0]; })
            .slice(0, resto).forEach(function (x) { ent[x[1]]++; });
        otras.forEach(function (tr, i) { tr.querySelector('input.pond').value = ent[i]; });
        totalSeccion(sec);
    }

    // ---------- Arrastrar, flechas y quitar ----------
    var arrastrada = null;
    function limpiarMarcas() { document.querySelectorAll('.destino-antes, .destino-despues, .destino-vacio').forEach(function (x) { x.classList.remove('destino-antes', 'destino-despues', 'destino-vacio'); }); }
    // ¿Se puede soltar la fila en ese tbody? En su misma tabla, o entre secciones de actividades (cambia de componente)
    function aceptaDestino(tb) {
        if (!arrastrada || !tb) { return false; }
        var origen = arrastrada.parentNode;
        return tb === origen || (tb.getAttribute('data-tipo') === 'ACTIVIDAD' && origen.getAttribute('data-tipo') === 'ACTIVIDAD');
    }
    function alCambiarTabla(tb) {
        numerar(tb);
        var sec = tb.closest('.seccion-pl');
        if (sec) { totalSeccion(sec); } else { totalPesos(); ordenarSecciones(); }
    }
    function preparar(tr) {
        var b = tr.querySelector('.quitar-fila');
        if (b) { b.addEventListener('click', function () {
            var t = tr.querySelector('textarea, input[type=text]'), txt = t ? t.value.trim() : '';
            if (txt !== '' && !confirm('¿Quitar «' + txt.substr(0, 80) + '» de la plantilla?\n(Se aplica al presionar Guardar plantilla.)')) { return; }
            var tb = tr.parentNode; tr.remove(); alCambiarTabla(tb); }); }
        var g = tr.querySelector('.agarre');
        if (g) {
            // Solo se arrastra desde el agarre, para no estorbar al escribir en los campos
            g.addEventListener('mousedown', function () { tr.draggable = true; });
            g.addEventListener('mouseup', function () { tr.draggable = false; });
            tr.addEventListener('dragstart', function (e) { arrastrada = tr; tr.classList.add('arrastrando'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} });
            tr.addEventListener('dragend', function () { tr.draggable = false; tr.classList.remove('arrastrando'); limpiarMarcas(); arrastrada = null; });
        }
        tr.querySelectorAll('[data-mover]').forEach(function (m) {
            m.addEventListener('click', function () {
                var tb = tr.parentNode, d = parseInt(m.getAttribute('data-mover'), 10);
                if (d < 0 && tr.previousElementSibling) { tb.insertBefore(tr, tr.previousElementSibling); }
                if (d > 0 && tr.nextElementSibling) { tb.insertBefore(tr.nextElementSibling, tr); }
                alCambiarTabla(tb); m.focus();
            });
        });
        var p = tr.querySelector('input.pond');
        if (p) { p.addEventListener('input', function () {
            filasDe(tr.parentNode).forEach(function (x) { x.classList.remove('editada'); }); tr.classList.add('editada');
            totalSeccion(tr.closest('.seccion-pl')); }); }
        var w = tr.querySelector('input.peso'); if (w) { w.addEventListener('input', totalPesos); }
        var ta = tr.querySelector('td.c-act textarea'); if (ta) { ta.addEventListener('input', function () { var s = tr.closest('.seccion-pl'); if (s) { totalSeccion(s); } }); }
        var c = tr.querySelector('input[name="peso_c[]"]'); if (c) { c.addEventListener('change', ordenarSecciones); }
    }
    function prepararTbody(tb) {
        tb.addEventListener('dragover', function (e) {
            if (!aceptaDestino(tb)) { return; }
            e.preventDefault(); limpiarMarcas();
            var tr = e.target.closest('tr');
            if (!tr || tr.parentNode !== tb) { if (!filasDe(tb).length || tr === null) { tb.classList.add('destino-vacio'); } return; }
            if (tr === arrastrada) { return; }
            var r = tr.getBoundingClientRect();
            tr.classList.add(e.clientY < r.top + r.height / 2 ? 'destino-antes' : 'destino-despues');
        });
        tb.addEventListener('drop', function (e) {
            if (!aceptaDestino(tb)) { return; }
            e.preventDefault();
            var origen = arrastrada.parentNode, tr = e.target.closest('tr');
            if (tr && tr !== arrastrada && tr.parentNode === tb) {
                var r = tr.getBoundingClientRect();
                tb.insertBefore(arrastrada, e.clientY < r.top + r.height / 2 ? tr : tr.nextElementSibling);
            } else if (!tr || tr.parentNode !== tb) { tb.appendChild(arrastrada); }
            // Pasó a otra sección: toma su componente
            if (origen !== tb) { var hc = arrastrada.querySelector('.h-comp'); if (hc) { hc.value = tb.getAttribute('data-comp'); } arrastrada.classList.remove('editada'); alCambiarTabla(origen); }
            limpiarMarcas(); alCambiarTabla(tb);
        });
        filasDe(tb).forEach(preparar);
        numerar(tb);
    }
    document.querySelectorAll('#secciones tbody, #tabla-pesos tbody').forEach(prepararTbody);
    // Las secciones vacías también reciben filas (el tbody vacío no tiene alto: se suelta sobre la tabla)
    document.querySelectorAll('.seccion-pl[data-tipo="ACTIVIDAD"]').forEach(function (sec) {
        sec.addEventListener('dragover', function (e) { var tb = sec.querySelector('tbody'); if (filasDe(tb).length || !aceptaDestino(tb)) { return; } e.preventDefault(); limpiarMarcas(); tb.classList.add('destino-vacio'); });
        sec.addEventListener('drop', function (e) {
            var tb = sec.querySelector('tbody'); if (filasDe(tb).length || !aceptaDestino(tb)) { return; }
            e.preventDefault(); var origen = arrastrada.parentNode; tb.appendChild(arrastrada);
            var hc = arrastrada.querySelector('.h-comp'); if (hc) { hc.value = tb.getAttribute('data-comp'); }
            limpiarMarcas(); alCambiarTabla(origen); alCambiarTabla(tb);
        });
    });

    // ---------- Orden de las secciones = orden de la tabla de componentes (OTRAS ACTIVIDADES al final) ----------
    function ordenarSecciones() {
        var cont = document.getElementById('secciones'), fin = document.getElementById('fin-actividades');
        var secs = Array.prototype.slice.call(cont.querySelectorAll('.seccion-pl[data-tipo="ACTIVIDAD"]'));
        var nombres = Array.prototype.map.call(document.querySelectorAll('#tabla-pesos input[name="peso_c[]"]'), function (i) { return i.value.trim().toUpperCase(); });
        var pos = function (s) { var c = s.getAttribute('data-comp'), i = nombres.indexOf(c); return c === 'OTRAS ACTIVIDADES' ? 10000 : (i < 0 ? 5000 : i); };
        secs.sort(function (a, b) { return pos(a) - pos(b); });
        var sep = cont.querySelector('.separa-otras');
        secs.forEach(function (s) { if (s.getAttribute('data-comp') === 'OTRAS ACTIVIDADES' && sep) { cont.insertBefore(sep, fin); } cont.insertBefore(s, fin); });
    }

    // ---------- Agregar filas ----------
    var n = 0;
    document.querySelectorAll('.agregar-fila').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var sec = btn.closest('.seccion-pl'), tipo = sec.getAttribute('data-tipo'), tb = sec.querySelector('tbody');
            var tmp = document.createElement('tbody');
            tmp.innerHTML = document.getElementById('modelo-' + tipo).innerHTML.split('__CLAVE__').join('n' + (++n));
            var tr = tmp.querySelector('tr');
            tr.querySelector('.h-comp').value = tb.getAttribute('data-comp');
            tb.appendChild(tr); preparar(tr); alCambiarTabla(tb); crecerTodo(tr); tr.querySelector('textarea').focus();
        });
    });
    document.getElementById('agregar-peso').addEventListener('click', function () {
        var modelo = document.querySelector('#tabla-pesos tbody tr'), tr;
        if (modelo) { tr = modelo.cloneNode(true); tr.querySelectorAll('input').forEach(function (i) { i.value = i.type === 'number' ? 0 : ''; }); tr.querySelector('select').value = 'E'; }
        else {
            tr = document.createElement('tr');
            tr.innerHTML = '<td class="asa"><b class="nro"></b></td><td><input type="text" name="peso_c[]" maxlength="60"></td><td><input type="number" class="peso" name="peso_p[]" min="0" max="100" value="0"></td>'
                + '<td><select name="peso_t[]"><option value="E">Específico</option><option value="C">Continuo</option></select></td>'
                + '<td class="c-quitar"><button type="button" class="btn-p chico peligro quitar-fila" aria-label="Quitar componente"><i class="fas fa-trash-alt"></i></button></td>';
        }
        tr.classList.remove('arrastrando', 'destino-antes', 'destino-despues');
        var tb = document.querySelector('#tabla-pesos tbody'); tb.appendChild(tr); preparar(tr); alCambiarTabla(tb); tr.querySelector('input').focus();
    });
    document.querySelectorAll('.repartir').forEach(function (b) { b.addEventListener('click', function () { repartir(b.closest('.seccion-pl')); }); });

    // ---------- Antes de guardar: avisar si alguna sección no suma 100 ----------
    document.getElementById('form-plantilla').addEventListener('submit', function (e) {
        var mal = [];
        document.querySelectorAll('.seccion-pl').forEach(function (sec) { var p = sec.querySelector('.total-pill'); if (p && (p.classList.contains('falta') || p.classList.contains('pasa'))) { mal.push(sec.querySelector('h3').textContent.trim()); } });
        var tp = document.getElementById('total-pesos'); if (tp.classList.contains('falta') || tp.classList.contains('pasa')) { mal.push('Componentes y % de tiempo'); }
        if (mal.length && !confirm('Estas secciones no suman 100%:\n- ' + mal.join('\n- ') + '\n\n¿Guardar la plantilla de todos modos?')) { e.preventDefault(); }
    });

    crecerTodo(); totales();
    window.addEventListener('load', function () { crecerTodo(); });
})();
</script>
</body>
</html>
