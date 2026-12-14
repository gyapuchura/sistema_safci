<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';

// =========================================================================
// TELEGERENCIA · SUPERVISIÓN: formulario del instrumento (solo borradores)
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$gestion_pie = date('Y');
$h = 'sup_h';
if (!sup_disponible($link)) { header('Location: supervision.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$s = sup_leer($link, $id);
if (!$s) { sup_aviso('error', 'La supervisión no existe.'); header('Location: supervision.php'); exit; }
$perm = sup_permisos($link, $s, $idusuario_ss);
if (!$perm['editar']) {
    if ($perm['ver']) { header('Location: imprime_supervision.php?id=' . $id); exit; }
    sup_aviso('error', 'No tiene acceso a esta supervisión.'); header('Location: supervision.php'); exit;
}
$es_coord = $s['tipo_datos'] === 'COORDINACION';
// Técnico Coordinación Nacional: se evalúa el cronograma de su POAI en un periodo
$es_poai = $s['tipo_datos'] === 'POAI';
$poai_aprob = $es_poai ? sup_poai_aprobados($link, $s['idusuario']) : [];
$poai_ev = $es_poai && $s['idpoai'] ? poai_fila($link, "SELECT codigo, gestion FROM poai WHERE idpoai = '" . (int)$s['idpoai'] . "'") : null;
$per_corto = $es_poai ? sup_periodo_corto($s['periodo_desde'], $s['periodo_hasta']) : '';
$inst = poai_fila($link, "SELECT area_opcional FROM sup_instrumento WHERE idsup_instrumento = '" . (int)$s['idsup_instrumento'] . "'");
$area_opcional = $inst && (int)$inst['area_opcional'] === 1;
$sug = sup_sugerencias($link, $s);
list($ge_eval, $hasta_eval) = sup_periodo_evaluado($s['fecha_supervision']);
$csrf = sup_csrf();
$tot = sup_totales($s['respuestas']);

// Personas que pueden figurar como supervisores (personal de Telesalud del departamento y quien registra)
$candidatos = [];
$res = poai_q($link, "SELECT u.idusuario, TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS nombre, dl.cargo_red_salud, dl.cargo_mds, dl.cargo_entidad
    FROM personal p INNER JOIN (SELECT MAX(idpersonal) AS id FROM personal GROUP BY idusuario) ult ON ult.id = p.idpersonal
    INNER JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral
    INNER JOIN establecimiento_salud es ON es.idestablecimiento_salud = dl.idestablecimiento_salud
    INNER JOIN usuarios u ON u.idusuario = p.idusuario AND u.condicion = 'ACTIVO' INNER JOIN nombre n ON n.idnombre = u.idnombre
    WHERE ((dl.idcargo_organigrama = '" . NT_CARGO_TELESALUD . "' AND es.iddepartamento = '" . (int)$s['iddepartamento'] . "') OR u.idusuario = '$idusuario_ss')
      AND u.idusuario <> '" . (int)$s['idusuario'] . "' ORDER BY n.nombre, n.paterno");
while ($res && $r = mysqli_fetch_assoc($res)) {
    $cargo = '';
    foreach (['cargo_red_salud', 'cargo_mds', 'cargo_entidad'] as $c) { $v = trim(html_entity_decode((string)$r[$c], ENT_QUOTES | ENT_HTML5, 'UTF-8')); if ($v !== '') { $cargo = $v; break; } }
    $candidatos[] = ['id' => (int)$r['idusuario'], 'nombre' => mb_strtoupper(sup_limpio($r['nombre'])), 'cargo' => mb_strtoupper($cargo)];
}
$supervisores = $s['supervisores'] ?: [['idusuario' => $idusuario_ss, 'nombre' => sup_nombre_usuario($link, $idusuario_ss), 'cargo' => '']];

$v = function ($k) use ($s, $h) { return $h($s[$k] === null ? '' : $s[$k]); };
$fecha_input = function ($k) use ($s) { return $s[$k] ? date('Y-m-d', strtotime($s[$k])) : ''; };
$escala_js = array_map(function ($e) { return ['n' => $e[0], 'min' => $e[1], 'meses' => $e[2], 'c' => $e[5]]; }, $SUP_ESCALA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Supervisión · <?php echo $h($s['nombre_supervisado']); ?></title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); sup_estilos(); ?>
    <style>
        .px .mi-card { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .mi-card h2 { font-size: 18px; font-weight: 500; margin: 0 0 14px; color: var(--p-osc); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .px .mi-card h2 .paso { width: 28px; height: 28px; border-radius: 50%; background: var(--p); color: #fff; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; }
        .px .rejilla.tres { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        @media (max-width: 991.98px) { .px .rejilla.tres { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575.98px) { .px .rejilla.tres { grid-template-columns: minmax(0, 1fr); } }
        .px .form-poai input[type=date], .px .form-poai input[type=time], .px .form-poai input[type=email], .px .form-poai input[type=tel] {
            width: 100%; border: 1px solid rgba(var(--p-rgb), .38); border-radius: 12px; padding: 8px 12px; font-family: inherit; font-size: 13px; color: var(--n-900); background: rgba(255, 255, 255, .9); outline: none; }
        .px .form-poai .falta { border-color: var(--err) !important; box-shadow: 0 0 0 3px rgba(var(--err-rgb), .12) !important; }
        .px .opcional { font-weight: 400; color: var(--n-500); }
        /* Barra de resultado (fija arriba al bajar) */
        .px .barra-resultado { position: sticky; top: 76px; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 20px; padding: 12px 20px; margin-bottom: var(--gap); }
        .px .barra-resultado .cifras { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 22px; }
        .px .barra-resultado .cifras b { font-size: 22px; font-weight: 400; color: var(--n-900); }
        .px .barra-resultado .progreso { width: 160px; height: 8px; border-radius: 999px; background: rgba(var(--p-rgb), .12); overflow: hidden; }
        .px .barra-resultado .progreso span { display: block; height: 100%; background: var(--p); border-radius: 999px; transition: width var(--t); }
        .px .guardado { font-size: 12px; color: var(--n-700); }
        /* Variables */
        .px .escala-texto { font-size: 12.5px; color: var(--n-700); background: rgba(var(--p-rgb), .05); border-radius: 12px; padding: 10px 14px; margin-bottom: 16px; }
        .px .var { display: grid; grid-template-columns: 38px minmax(0, 1fr); gap: 4px 14px; padding: 16px 0; border-top: 1px dashed rgba(var(--p-rgb), .2); }
        .px .var:first-of-type { border-top: 0; }
        .px .var .num { width: 34px; height: 34px; border-radius: 50%; background: rgba(var(--p-rgb), .1); color: var(--p-osc); font-weight: 600; display: flex; align-items: center; justify-content: center; font-size: 13px; }
        .px .var.lista .num { background: var(--ok); color: #fff; }
        .px .var.falta-var .num { background: var(--err); color: #fff; }
        .px .var .texto { font-size: 14px; font-weight: 500; color: var(--n-900); line-height: 1.45; }
        .px .var .verif { font-size: 12.5px; color: var(--n-700); margin-top: 4px; line-height: 1.45; }
        .px .var .max { float: right; margin-left: 10px; font-size: 11.5px; font-weight: 600; color: var(--p-osc); background: rgba(var(--p-rgb), .08); padding: 2px 9px; border-radius: 999px; white-space: nowrap; }
        .px .ops { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0 8px; }
        .px .ops label { margin: 0 !important; cursor: pointer; }
        .px .ops input { position: absolute; opacity: 0; pointer-events: none; }
        .px .ops .op { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; border: 1px solid rgba(var(--p-rgb), .3); background: #fff; font-size: 12.5px; color: var(--n-900); transition: background var(--t), border-color var(--t); }
        .px .ops .op b { font-size: 13.5px; color: var(--p-osc); }
        .px .ops label:hover .op { border-color: var(--p); }
        .px .ops input:focus-visible + .op { box-shadow: 0 0 0 3px rgba(var(--p-rgb), .3); }
        .px .ops input:checked + .op { background: var(--p); border-color: var(--p); color: #fff; }
        .px .ops input:checked + .op b { color: #fff; }
        .px .ops .op.cero { border-style: dashed; }
        .px .ops input:checked + .op.cero { background: var(--err); border-color: var(--err); }
        .px .limpiar-op { font-size: 11.5px; color: var(--n-700); background: none; border: 0; text-decoration: underline; cursor: pointer; padding: 0 4px; }
        .px .dato { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; font-size: 12.5px; padding: 8px 12px; border-radius: 12px; background: rgba(var(--acc-rgb), .1); color: #1d6f7c; margin-bottom: 8px; }
        .px .dato .btn-p { padding: 3px 10px; font-size: 11.5px; }
        .px .var textarea { min-height: 44px !important; }
        .px .aviso-compromiso { display: none; font-size: 11.5px; color: #8a6100; margin: 4px 0 0 4px; }
        .px .var.pide-compromiso .aviso-compromiso { display: block; }
        .px .sup-fila { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto; gap: 10px; align-items: end; margin-bottom: 10px; }
        @media (max-width: 575.98px) { .px .sup-fila { grid-template-columns: minmax(0, 1fr); } }
        .px .acciones-pie { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; padding: 16px 20px; margin-bottom: var(--gap); }
        .px .resumen-cierre { display: grid; grid-template-columns: auto 1fr; gap: 6px 14px; font-size: 13.5px; margin: 10px 0; }
        .px .resumen-cierre dt { color: var(--n-700); font-weight: 500; } .px .resumen-cierre dd { margin: 0; }
        .px .modal-poai .caja.ancha { max-width: 560px; max-height: 90vh; overflow-y: auto; }
        /* Técnico nacional: periodo y actividades del POAI */
        .px .periodo-tipos { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .px .periodo-tipos label { margin: 0 !important; cursor: pointer; }
        .px .periodo-tipos input { position: absolute; opacity: 0; pointer-events: none; }
        .px .periodo-tipos span { display: inline-block; padding: 7px 16px; border-radius: 999px; border: 1px solid var(--borde); background: #fff; font-size: 13px; font-weight: 500; color: var(--n-700); }
        .px .periodo-tipos input:checked + span { background: var(--p); border-color: var(--p); color: #fff; }
        .px .periodo-tipos input:focus-visible + span { box-shadow: 0 0 0 3px rgba(var(--p-rgb), .3); }
        .px .periodo-campos { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px 14px; }
        .px .periodo-campos > div { min-width: 140px; }
        .px .periodo-actual { font-size: 15px; font-weight: 600; color: var(--p-osc); }
        .px .cifras-poai { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 12.5px; color: var(--n-700); margin-top: 6px; }
        .px .cifras-poai b { color: var(--n-900); font-size: 13.5px; }
        .px .cifras-poai .sin-reg { color: #b8392d; font-weight: 600; }
        .px .var .resul { font-size: 12.5px; color: #1d6b3e; margin-top: 3px; }
        .px .ops .op.na { border-style: dashed; color: var(--n-700); }
        .px .ops input:checked + .op.na { background: #858796; border-color: #858796; color: #fff; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <?php tm_cargador('Abriendo la supervisión'); ?>
                <div class="encabezado aparece">
                    <div>
                        <h1>Supervisión</h1>
                        <div class="meta">
                            <span><i class="fas fa-clipboard-check mr-1"></i><?php echo $h($s['instrumento_nombre']); ?></span>
                            <span><?php echo sup_estado_tag($s['estado']); ?></span>
                            <a href="supervision.php" class="etq"><i class="fas fa-arrow-left mr-1"></i>Volver a la lista</a>
                        </div>
                    </div>
                    <?php poai_nav($link, 'supervision'); ?>
                </div>

                <?php poai_aviso_html(); ?>

                <form id="form-sup" class="form-poai" method="POST" action="guarda_supervision.php" novalidate>
                <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="accion" id="f-accion" value="guardar">

                <!-- ===================== RESULTADO EN VIVO ===================== -->
                <div class="barra-resultado vidrio aparece" aria-live="polite">
                    <div class="cifras">
                        <div><span class="etq d-block">Calificadas</span><b id="r-calif"><?php echo count($s['respuestas']) - count($tot['faltan']); ?></b> <span class="etq">de <?php echo count($s['respuestas']); ?></span></div>
                        <div><span class="etq d-block">Puntaje</span><b id="r-puntos"><?php echo $h(sup_num($tot['puntaje'])); ?></b> <span class="etq">/ <?php echo $h(sup_num($tot['max'])); ?></span></div>
                        <div><span class="etq d-block">Categoría</span><span id="r-cat"><span class="sub-celda">Al calificar todo</span></span></div>
                        <div><div class="progreso" title="Avance de la calificación"><span id="r-barra" style="width: 0;"></span></div><span class="guardado" id="r-guardado"></span></div>
                    </div>
                    <div class="acciones">
                        <button type="submit" class="btn-p" data-guardar><i class="fas fa-save"></i> Guardar</button>
                        <button type="button" class="btn-p primario" id="btn-cerrar"><i class="fas fa-lock"></i> Cerrar supervisión</button>
                    </div>
                </div>

                <!-- ===================== 1. DATOS GENERALES ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><span class="paso">1</span> Datos de la persona supervisada</h2>
                    <div class="rejilla tres">
                        <div class="ancho" style="grid-column: span 2;"><label>Nombre y apellido</label><input type="text" value="<?php echo $v('nombre_supervisado'); ?>" readonly></div>
                        <div><label for="d-cargo">Cargo</label><input type="text" id="d-cargo" name="cargo" value="<?php echo $v('cargo'); ?>" maxlength="255"></div>
                        <div><label>Departamento</label><input type="text" value="<?php echo $v('departamento'); ?>" readonly></div>
                        <div><label>Municipio</label><input type="text" value="<?php echo $v('municipio'); ?>" readonly></div>
                        <div><label>Establecimiento de salud</label><input type="text" value="<?php echo $v('establecimiento'); ?>" readonly></div>
                        <?php if (!$es_poai) { ?><div><label for="d-nivel">Nivel de atención</label><input type="text" id="d-nivel" name="nivel_atencion" value="<?php echo $v('nivel_atencion'); ?>" maxlength="60"></div>
                        <div><label for="d-snis">Código SNIS</label><input type="text" id="d-snis" name="codigo_snis" value="<?php echo $v('codigo_snis'); ?>" maxlength="45"></div><?php } ?>
                        <div><label for="d-tel">Teléfono</label><input type="tel" id="d-tel" name="telefono" value="<?php echo $v('telefono'); ?>" maxlength="60"></div>
                        <div><label for="d-correo">Correo electrónico</label><input type="email" id="d-correo" name="correo" value="<?php echo $v('correo'); ?>" maxlength="150"></div>
                        <div><label for="d-fasig">Fecha de asignación al cargo</label><input type="date" id="d-fasig" name="fecha_asignacion_cargo" value="<?php echo $fecha_input('fecha_asignacion_cargo'); ?>" max="<?php echo date('Y-m-d'); ?>"></div>
                        <div><label for="d-fing">Fecha de ingreso al MSyD</label><input type="date" id="d-fing" name="fecha_ingreso_msyd" value="<?php echo $fecha_input('fecha_ingreso_msyd'); ?>" max="<?php echo date('Y-m-d'); ?>"></div>
                        <div><label for="d-fecha">Fecha de la supervisión</label><input type="date" id="d-fecha" name="fecha_supervision" value="<?php echo $fecha_input('fecha_supervision'); ?>" max="<?php echo date('Y-m-d'); ?>" min="2020-01-01" required></div>
                        <div><label for="d-hora">Hora</label><input type="time" id="d-hora" name="hora_supervision" value="<?php echo $s['hora_supervision'] ? $h(substr($s['hora_supervision'], 0, 5)) : ''; ?>" required></div>
                        <div class="ancho" style="grid-column: span 2;"><label>Última supervisión</label>
                            <input type="text" value="<?php echo $s['fecha_ultima_sup'] ? $h(sup_fecha($s['fecha_ultima_sup']) . ' · ' . sup_num($s['nota_ultima_sup']) . ' puntos · ' . sup_cat_nombre($s['categoria_ultima'])) : 'Primera supervisión registrada en el sistema'; ?>" readonly>
                            <div class="ayuda">Se toma sola de la última supervisión cerrada antes de la fecha de esta.</div></div>
                    </div>
                    <p class="ayuda etq mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>Los datos salen de Datos laborales y de la supervisión anterior. Corríjalos aquí si cambiaron: la corrección queda solo en esta supervisión.</p>
                </div>

                <!-- ===================== 2. ÁREA / COORDINACIÓN ===================== -->
                <div class="mi-card vidrio aparece">
                    <?php if ($es_poai) { $de = (int)$s['periodo_desde']; $ha = (int)$s['periodo_hasta'];
                        $tipo_per = $de === 1 && $ha === 12 ? 'anual' : ($de === $ha ? 'mes' : ($ha - $de === 2 && in_array($de, [1, 4, 7, 10], true) ? 'trimestre' : 'rango')); ?>
                    <h2><span class="paso">2</span> Periodo evaluado del POAI</h2>
                    <p class="mb-2">POAI <b><?php echo $h($poai_ev ? $poai_ev['codigo'] : '—'); ?></b> · evaluando: <span class="periodo-actual"><?php echo $h(sup_periodo_texto($s['periodo_gestion'], $de, $ha)); ?></span></p>
                    <div class="periodo-tipos" role="radiogroup" aria-label="Tipo de periodo">
                        <?php foreach (['mes' => 'Mensual', 'trimestre' => 'Trimestral', 'anual' => 'Anual', 'rango' => 'Rango de meses'] as $k => $t) { ?>
                        <label><input type="radio" name="tipo_periodo" value="<?php echo $k; ?>"<?php echo $tipo_per === $k ? ' checked' : ''; ?>><span><?php echo $t; ?></span></label>
                        <?php } ?>
                    </div>
                    <div class="periodo-campos">
                        <div><label for="pg">Gestión del POAI</label><select id="pg" name="periodo_gestion"><?php foreach ($poai_aprob as $g => $idp) { ?><option value="<?php echo $g; ?>"<?php echo $g === (int)$s['periodo_gestion'] ? ' selected' : ''; ?>><?php echo $g; ?></option><?php } ?></select></div>
                        <div data-per="mes rango"><label for="pd" id="pd-etq">Mes</label><select id="pd"><?php foreach ($SUP_MESES as $m => $t) { ?><option value="<?php echo $m; ?>"<?php echo $m === $de ? ' selected' : ''; ?>><?php echo $h(ucfirst($t)); ?></option><?php } ?></select></div>
                        <div data-per="rango"><label for="ph">Hasta</label><select id="ph"><?php foreach ($SUP_MESES as $m => $t) { ?><option value="<?php echo $m; ?>"<?php echo $m === $ha ? ' selected' : ''; ?>><?php echo $h(ucfirst($t)); ?></option><?php } ?></select></div>
                        <div data-per="trimestre"><label for="pt">Trimestre</label><select id="pt"><?php foreach ([1 => '1.er trimestre (ene-mar)', 4 => '2.º trimestre (abr-jun)', 7 => '3.er trimestre (jul-sep)', 10 => '4.º trimestre (oct-dic)'] as $m => $t) { ?><option value="<?php echo $m; ?>"<?php echo $m === $de ? ' selected' : ''; ?>><?php echo $t; ?></option><?php } ?></select></div>
                        <input type="hidden" name="periodo_desde" id="f-desde" value="<?php echo $de; ?>"><input type="hidden" name="periodo_hasta" id="f-hasta" value="<?php echo $ha; ?>">
                        <button type="button" class="btn-p primario" id="btn-periodo"><i class="fas fa-sync-alt"></i> Evaluar este periodo</button>
                        <button type="button" class="btn-p" id="btn-actualizar" title="Vuelve a leer la meta y la ejecución del POAI, sin cambiar los estados elegidos"><i class="fas fa-redo"></i> Actualizar datos del POAI</button>
                    </div>
                    <p class="ayuda etq mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>La meta sale del cronograma del POAI y la ejecución, del seguimiento mensual que registra la persona. Si falta un mes, pídale que lo registre en su POAI y luego pulse «Actualizar datos del POAI».</p>
                    <?php } elseif ($es_coord) { ?>
                    <h2><span class="paso">2</span> Datos de la coordinación departamental <?php echo $s['tipo_coordinacion'] === 'OPERATIVA' ? '<span class="persona-nivel">Coordinación operativa</span>' : ''; ?></h2>
                    <div class="rejilla tres">
                        <div><label for="c3">Total médicos Tele 3</label><input type="number" min="0" step="1" id="c3" name="co_tele3" value="<?php echo $v('co_tele3'); ?>"></div>
                        <div><label for="c2">Total médicos Tele 2</label><input type="number" min="0" step="1" id="c2" name="co_tele2" value="<?php echo $v('co_tele2'); ?>"></div>
                        <div><label for="c1">Total médicos Tele 1</label><input type="number" min="0" step="1" id="c1" name="co_tele1" value="<?php echo $v('co_tele1'); ?>"></div>
                        <div><label for="cop">Coordinador(a) operativo(a)</label><input type="text" id="cop" name="co_operativo" value="<?php echo $v('co_operativo'); ?>" maxlength="200" placeholder="Nombre (si corresponde)"></div>
                        <div><label for="ccar">Total médicos a su cargo</label><input type="number" min="0" step="1" id="ccar" name="co_medicos_cargo" value="<?php echo $v('co_medicos_cargo'); ?>"></div>
                        <div><label for="ccom">Total médicos comisionados</label><input type="number" min="0" step="1" id="ccom" name="co_comisionados" value="<?php echo $v('co_comisionados'); ?>"></div>
                        <div><label for="cpi">Puntos de telesalud implementados</label><input type="number" min="0" step="1" id="cpi" name="co_puntos_implementados" value="<?php echo $v('co_puntos_implementados'); ?>"></div>
                        <div><label for="cpa">Puntos de telesalud activos</label><input type="number" min="0" step="1" id="cpa" name="co_puntos_activos" value="<?php echo $v('co_puntos_activos'); ?>"></div>
                        <div><label for="cpc">Puntos de telesalud acéfalos</label><input type="number" min="0" step="1" id="cpc" name="co_puntos_acefalos" value="<?php echo $v('co_puntos_acefalos'); ?>"></div>
                    </div>
                    <p class="ayuda etq mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>Los totales de médicos Tele 1, 2 y 3 se cuentan del personal de Telesalud activo del departamento (Datos laborales).</p>
                    <?php } else { ?>
                    <h2><span class="paso">2</span> Datos del área de influencia<?php echo $area_opcional ? ' <span class="opcional">(si corresponde)</span>' : ''; ?></h2>
                    <div class="rejilla tres">
                        <div><label for="p1">Población total</label><input type="number" min="0" step="1" id="p1" name="pob_total" value="<?php echo $v('pob_total'); ?>"></div>
                        <div><label for="p2">Población &lt; 5 años</label><input type="number" min="0" step="1" id="p2" name="pob_menor5" value="<?php echo $v('pob_menor5'); ?>"></div>
                        <div><label for="p3">Pacientes con enfermedad crónica</label><input type="number" min="0" step="1" id="p3" name="pob_cronicos" value="<?php echo $v('pob_cronicos'); ?>"></div>
                        <div><label for="p4">Gestantes</label><input type="number" min="0" step="1" id="p4" name="pob_gestantes" value="<?php echo $v('pob_gestantes'); ?>"></div>
                        <div><label for="p5">Población ≥ 60 años</label><input type="number" min="0" step="1" id="p5" name="pob_mayor60" value="<?php echo $v('pob_mayor60'); ?>"></div>
                        <div><label for="p6">Personas con discapacidad</label><input type="number" min="0" step="1" id="p6" name="pob_discapacidad" value="<?php echo $v('pob_discapacidad'); ?>"></div>
                    </div>
                    <p class="ayuda etq mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>Se copian de la supervisión anterior (la población total, del POAI si no hay una anterior). Actualícelos si cambiaron.</p>
                    <?php } ?>
                </div>

                <!-- ===================== 3. EVALUACIÓN ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2 id="evaluacion"><span class="paso">3</span> Evaluación <small class="etq"><?php echo count($s['respuestas']); ?> <?php echo $es_poai ? 'actividades del POAI' : 'variables · ' . $h(sup_num($tot['max'])) . ' puntos'; ?></small></h2>
                    <div class="escala-texto"><i class="fas fa-balance-scale mr-1"></i><?php echo $h($SUP_ESCALA_TEXTO); ?>
                        <?php if ($sug && !$es_poai) { ?><br><i class="fas fa-database mr-1 mt-2"></i>Los recuadros celestes muestran datos del sistema<?php echo $hasta_eval > 0 ? ' (avance del POAI de enero a ' . $h($SUP_MESES[$hasta_eval]) . ' de ' . $ge_eval . ')' : ''; ?> para ayudarle a verificar. El puntaje lo decide usted con los medios de verificación.<?php } ?></div>
                    <?php if ($es_poai) { ?>
                    <p class="etq">Elija el estado de cada actividad en el periodo. El puntaje de cada una es su ponderación en el POAI; las que <b>no aplican</b> al periodo no entran en el total. <i>Cumplido parcialmente</i> recibe la parte proporcional a lo ejecutado.</p>
                    <div class="mb-3"><button type="button" class="btn-p chico" id="btn-sugeridos"><i class="fas fa-magic"></i> Marcar los estados sugeridos en las actividades sin estado</button></div>
                    <?php if (!$s['respuestas']) { ?><div class="vacio">El POAI no tiene actividades.</div><?php } ?>
                    <?php foreach ($s['respuestas'] as $r) { $rid = (int)$r['idsup_respuesta']; $x = sup_poai_sumas($r); $sug_e = sup_poai_estado_sugerido($r);
                        $mm = sup_csv($r['meta_meses']); $em = sup_csv($r['ejec_meses']); $varios = count($mm) > 1 && count($mm) <= 3; ?>
                    <div class="var" id="var-<?php echo $rid; ?>" data-max="<?php echo $h($r['puntaje_max']); ?>" data-num="<?php echo (int)$r['numero']; ?>" data-sug="<?php echo $h($sug_e); ?>">
                        <div><span class="num"><?php echo (int)$r['numero']; ?></span></div>
                        <div>
                            <span class="max"><?php echo $h(sup_num($r['puntaje_max'])); ?> pts</span>
                            <div class="texto"><?php echo $h($r['variable']); ?></div>
                            <?php if (trim((string)$r['resultado']) !== '') { ?><div class="resul"><i class="fas fa-bullseye mr-1"></i><?php echo $h($r['resultado']); ?></div><?php } ?>
                            <div class="verif"><i class="fas fa-search mr-1"></i><?php echo nl2br($h($r['verificacion'])); ?></div>
                            <div class="cifras-poai">
                                <span>Meta anual: <b><?php echo (int)$r['meta_anual']; ?></b></span>
                                <span>Meta <?php echo $h($per_corto); ?>: <b><?php echo $varios ? $h(implode(' / ', array_map('intval', $mm))) . ' (' . $x['meta'] . ')' : $x['meta']; ?></b></span>
                                <span>Ejecutado <?php echo $h($per_corto); ?>: <b><?php echo $varios ? $h(implode(' / ', array_map(function ($e) { return $e === null ? '—' : (int)$e; }, $em))) . ' (' . $x['ejec'] . ')' : $x['ejec']; ?></b></span>
                                <?php if ($x['sin_registro']) { ?><span class="sin-reg"><i class="fas fa-exclamation-circle mr-1"></i><?php echo $x['sin_registro']; ?> mes(es) sin registro en el POAI</span><?php } ?>
                            </div>
                            <div class="ops" role="radiogroup" aria-label="Estado de la actividad <?php echo (int)$r['numero']; ?>">
                                <?php foreach ($SUP_ESTADOS_POAI as $ek => $ev) { $pe = sup_poai_puntaje($r, $ek); ?>
                                <label><input type="radio" name="estado[<?php echo $rid; ?>]" value="<?php echo $h($ek); ?>" data-p="<?php echo $pe === null ? 0 : $h($pe); ?>" data-x="<?php echo $ev[1] === null ? 1 : 0; ?>"<?php echo $r['estado_poai'] === $ek ? ' checked' : ''; ?>>
                                    <span class="op<?php echo $ev[1] === null ? ' na' : ($ev[1] === 0 ? ' cero' : ''); ?>"><?php if ($pe !== null) { ?><b><?php echo $h(sup_num($pe)); ?></b> <?php } ?><?php echo $h($ev[0]); ?></span></label>
                                <?php } ?>
                                <button type="button" class="limpiar-op" data-limpiar="<?php echo $rid; ?>" title="Dejar sin estado">quitar</button>
                            </div>
                            <div class="dato"><i class="fas fa-database"></i><span>Según los números: <b><?php echo $h($SUP_ESTADOS_POAI[$sug_e][0]); ?></b></span>
                                <button type="button" class="btn-p chico" data-usar-estado="<?php echo $rid; ?>" data-valor="<?php echo $h($sug_e); ?>">usar</button></div>
                            <textarea name="obs[<?php echo $rid; ?>]" maxlength="2000" rows="1" placeholder="Medio de verificación revisado / observación / compromiso (ej.: reprogramado y cumplido en noviembre)"><?php echo $h((string)$r['observacion']); ?></textarea>
                            <div class="aviso-compromiso"><i class="fas fa-pen mr-1"></i>No obtuvo el puntaje completo: anote el compromiso de mejora.</div>
                        </div>
                    </div>
                    <?php } ?>
                    <?php } else { ?>
                    <?php foreach ($s['respuestas'] as $r) { $rid = (int)$r['idsup_respuesta']; $dato = $r['sugerencia'] !== '' && isset($sug[$r['sugerencia']]) ? $sug[$r['sugerencia']] : null;
                        $op_sug = $dato ? sup_opcion_sugerida($r['ops'], $dato['pct']) : null; ?>
                    <div class="var" id="var-<?php echo $rid; ?>" data-max="<?php echo $h($r['puntaje_max']); ?>" data-num="<?php echo (int)$r['numero']; ?>">
                        <div><span class="num"><?php echo (int)$r['numero']; ?></span></div>
                        <div>
                            <span class="max"><?php echo $h(sup_num($r['puntaje_max'])); ?> pts</span>
                            <div class="texto"><?php echo nl2br($h($r['variable'])); ?></div>
                            <div class="verif"><i class="fas fa-search mr-1"></i><?php echo nl2br($h($r['verificacion'])); ?></div>
                            <div class="ops" role="radiogroup" aria-label="Puntaje de la variable <?php echo (int)$r['numero']; ?>">
                                <?php foreach ($r['ops'] as $o) { $marcado = $r['puntaje'] !== null && abs((float)$r['puntaje'] - $o['p']) < 0.001; ?>
                                <label><input type="radio" name="puntaje[<?php echo $rid; ?>]" value="<?php echo $h($o['p']); ?>"<?php echo $marcado ? ' checked' : ''; ?>>
                                    <span class="op<?php echo $o['p'] <= 0 ? ' cero' : ''; ?>"><b><?php echo $h(sup_num($o['p'])); ?></b> <?php echo $h($o['t']); ?></span></label>
                                <?php } ?>
                                <button type="button" class="limpiar-op" data-limpiar="<?php echo $rid; ?>" title="Dejar sin calificar">quitar</button>
                            </div>
                            <?php if ($dato && $dato['texto'] !== '') { ?>
                            <div class="dato"><i class="fas fa-database"></i><span><?php echo $h($dato['texto']); ?></span>
                                <?php if ($op_sug) { ?><button type="button" class="btn-p chico" data-usar="<?php echo $rid; ?>" data-valor="<?php echo $h($op_sug['p']); ?>" title="Marcar esta opción">Corresponde: <?php echo $h(sup_num($op_sug['p'])); ?> pts · usar</button><?php } ?></div>
                            <?php } ?>
                            <textarea name="obs[<?php echo $rid; ?>]" maxlength="2000" rows="1" placeholder="Medio de verificación / observación / compromiso"><?php echo $h((string)$r['observacion']); ?></textarea>
                            <div class="aviso-compromiso"><i class="fas fa-pen mr-1"></i>No obtuvo el puntaje completo: anote el compromiso de mejora.</div>
                        </div>
                    </div>
                    <?php } ?>
                    <?php } ?>
                </div>

                <!-- ===================== 4. OBSERVACIONES ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><span class="paso">4</span> Observaciones generales y compromisos</h2>
                    <textarea name="observaciones" maxlength="5000" placeholder="Resumen de la supervisión, compromisos asumidos y plazos"><?php echo $h((string)$s['observaciones']); ?></textarea>
                </div>

                <!-- ===================== 5. SUPERVISORES ===================== -->
                <div class="mi-card vidrio aparece">
                    <h2><span class="paso">5</span> Supervisores</h2>
                    <p class="etq">Quienes firman la supervisión. Puede elegir del personal de Telesalud del departamento o escribir el nombre de otra persona.</p>
                    <datalist id="dl-sup"><?php foreach ($candidatos as $c) { ?><option value="<?php echo $h($c['nombre']); ?>"></option><?php } ?></datalist>
                    <div id="lista-sup">
                        <?php foreach ($supervisores as $i => $x) { ?>
                        <div class="sup-fila">
                            <div><label>Nombre</label><input type="text" name="sup_nombre[]" list="dl-sup" value="<?php echo $h($x['nombre']); ?>" maxlength="200" autocomplete="off"><input type="hidden" name="sup_idusuario[]" value="<?php echo (int)$x['idusuario'] ?: ''; ?>"></div>
                            <div><label>Cargo</label><input type="text" name="sup_cargo[]" value="<?php echo $h($x['cargo']); ?>" maxlength="200"></div>
                            <div><button type="button" class="btn-p peligro" data-quitar-sup title="Quitar"><i class="fas fa-times"></i></button></div>
                        </div>
                        <?php } ?>
                    </div>
                    <button type="button" class="btn-p" id="btn-mas-sup"><i class="fas fa-user-plus"></i> Agregar supervisor</button>
                </div>

                <div class="acciones-pie vidrio">
                    <div class="acciones">
                        <?php if ($perm['eliminar']) { ?><button type="button" class="btn-p peligro" id="btn-eliminar"><i class="fas fa-trash-alt"></i> Eliminar borrador</button><?php } ?>
                        <a class="btn-p" href="imprime_supervision.php?id=<?php echo (int)$id; ?>" id="btn-ver"><i class="fas fa-print"></i> Ver el documento</a>
                    </div>
                    <div class="acciones">
                        <button type="submit" class="btn-p" data-guardar><i class="fas fa-save"></i> Guardar</button>
                        <button type="button" class="btn-p primario" id="btn-cerrar-2"><i class="fas fa-lock"></i> Cerrar supervisión</button>
                    </div>
                </div>
                </form>

                <!-- Confirmación del cierre -->
                <div class="modal-poai" id="modal-cerrar" role="dialog" aria-modal="true" aria-labelledby="mc-titulo">
                    <div class="caja ancha vidrio">
                        <h3 id="mc-titulo">Cerrar la supervisión</h3>
                        <div id="mc-cuerpo"></div>
                        <div class="acciones mt-3" style="justify-content: flex-end;">
                            <button type="button" class="btn-p" data-cerrar>Seguir editando</button>
                            <button type="button" class="btn-p primario" id="mc-ok"><i class="fas fa-lock"></i> Cerrar y asignar código</button>
                        </div>
                    </div>
                </div>
                <form id="form-eliminar" method="POST" action="guarda_supervision.php" class="d-none">
                    <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                </form>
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
    var form = document.getElementById('form-sup');
    var ESCALA = <?php echo json_encode($escala_js, JSON_UNESCAPED_UNICODE); ?>;
    var CANDIDATOS = <?php echo json_encode($candidatos, JSON_UNESCAPED_UNICODE); ?>;
    var vars = Array.prototype.slice.call(document.querySelectorAll('.var'));
    var sucio = false, enviando = false, intentoCierre = false;
    var num = function (x) { var t = (Math.round(x * 100) / 100).toFixed(2).replace(/\.?0+$/, ''); return t.replace('.', ','); };
    var titulo = function (t) { return t.charAt(0) + t.slice(1).toLowerCase(); };
    var categoria = function (pct) { for (var i = 0; i < ESCALA.length; i++) { if (pct >= ESCALA[i].min - 0.0001) { return ESCALA[i]; } } return ESCALA[ESCALA.length - 1]; };
    // Puntaje marcado (en el POAI, el del estado elegido: data-p); data-x = 1: no aplica, no entra en el total
    var marcado = function (v) { var r = v.querySelector('input[type=radio]:checked'); return r ? parseFloat(r.hasAttribute('data-p') ? r.getAttribute('data-p') : r.value) : null; };
    var excluida = function (v) { var r = v.querySelector('input[type=radio]:checked'); return !!r && r.getAttribute('data-x') === '1'; };

    // ---- Resultado en vivo ----
    var calcular = function () {
        var pts = 0, max = 0, calif = 0, faltan = [];
        vars.forEach(function (v) {
            var m = parseFloat(v.getAttribute('data-max')), p = marcado(v), ex = excluida(v);
            if (!ex) { max += m; }
            v.classList.toggle('lista', p !== null);
            if (p === null) { faltan.push(v); } else { pts += p; calif++; v.classList.remove('falta-var'); }
            var obs = v.querySelector('textarea');
            v.classList.toggle('pide-compromiso', p !== null && !ex && p < m - 0.0001 && obs.value.trim() === '');
        });
        var pct = max > 0 ? 100 * pts / max : 0;
        document.getElementById('r-calif').textContent = calif;
        document.getElementById('r-puntos').textContent = num(pts);
        document.getElementById('r-barra').style.width = (vars.length ? 100 * calif / vars.length : 0) + '%';
        var rc = document.getElementById('r-cat');
        if (!faltan.length && vars.length) { var c = categoria(pct); rc.innerHTML = '<span class="cat-tag ' + c.c + '">' + num(pct) + ' · ' + titulo(c.n) + '</span>'; }
        else { rc.innerHTML = '<span class="sub-celda">Faltan ' + faltan.length + '</span>'; }
        return { pts: pts, max: max, pct: pct, faltan: faltan };
    };

    // ---- Opciones ----
    form.addEventListener('change', function (e) { sucio = true; calcular(); });
    form.addEventListener('input', function (e) { sucio = true; if (e.target.tagName === 'TEXTAREA') { ajustar(e.target); calcular(); } });
    document.querySelectorAll('[data-limpiar]').forEach(function (b) {
        b.addEventListener('click', function () { var v = document.getElementById('var-' + b.getAttribute('data-limpiar')); v.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = false; }); sucio = true; calcular(); });
    });
    document.querySelectorAll('[data-usar]').forEach(function (b) {
        b.addEventListener('click', function () {
            var v = document.getElementById('var-' + b.getAttribute('data-usar')), val = parseFloat(b.getAttribute('data-valor'));
            v.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = Math.abs(parseFloat(r.value) - val) < 0.001; });
            sucio = true; calcular();
        });
    });
    // POAI: usar el estado que corresponde por los números (uno o todos los que no tienen estado)
    var usarEstado = function (v, val) { v.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = r.value === val; }); };
    document.querySelectorAll('[data-usar-estado]').forEach(function (b) {
        b.addEventListener('click', function () { usarEstado(document.getElementById('var-' + b.getAttribute('data-usar-estado')), b.getAttribute('data-valor')); sucio = true; calcular(); });
    });
    var btnSug = document.getElementById('btn-sugeridos');
    if (btnSug) {
        btnSug.addEventListener('click', function () {
            var n = 0;
            vars.forEach(function (v) { if (!v.querySelector('input[type=radio]:checked') && v.getAttribute('data-sug')) { usarEstado(v, v.getAttribute('data-sug')); n++; } });
            sucio = true; calcular();
            btnSug.innerHTML = '<i class="fas fa-check"></i> ' + n + ' actividad(es) marcadas: revíselas antes de cerrar';
        });
    }
    // POAI: periodo evaluado
    var tipos = document.querySelectorAll('input[name="tipo_periodo"]');
    if (tipos.length) {
        var pd = document.getElementById('pd'), ph = document.getElementById('ph'), pt = document.getElementById('pt');
        var tipoSel = function () { var t = document.querySelector('input[name="tipo_periodo"]:checked'); return t ? t.value : 'mes'; };
        var verCampos = function () {
            var t = tipoSel();
            document.querySelectorAll('[data-per]').forEach(function (d) { d.style.display = d.getAttribute('data-per').split(' ').indexOf(t) >= 0 ? '' : 'none'; });
            document.getElementById('pd-etq').textContent = t === 'rango' ? 'Desde' : 'Mes';
        };
        tipos.forEach(function (r) { r.addEventListener('change', verCampos); });
        verCampos();
        var enviarPeriodo = function (accion) {
            var t = tipoSel(), d = 1, h = 12;
            if (t === 'mes') { d = h = +pd.value; }
            else if (t === 'trimestre') { d = +pt.value; h = d + 2; }
            else if (t === 'rango') { d = +pd.value; h = +ph.value; if (h < d) { alert('El mes final debe ser igual o posterior al inicial.'); return; } }
            document.getElementById('f-desde').value = d; document.getElementById('f-hasta').value = h;
            if (accion === 'periodo' && !confirm('Se evaluará el nuevo periodo con la meta y la ejecución del POAI. Los estados elegidos se borran (las observaciones se conservan). ¿Continuar?')) { return; }
            document.getElementById('f-accion').value = accion; enviando = true; form.submit();
        };
        document.getElementById('btn-periodo').addEventListener('click', function () { enviarPeriodo('periodo'); });
        document.getElementById('btn-actualizar').addEventListener('click', function () { enviarPeriodo('actualizar'); });
    }

    // Textareas que crecen con el texto
    var ajustar = function (t) { t.style.height = 'auto'; t.style.height = Math.max(44, t.scrollHeight + 2) + 'px'; };
    document.querySelectorAll('.var textarea').forEach(ajustar);

    // ---- Supervisores ----
    var lista = document.getElementById('lista-sup');
    var enlazar = function (fila) {
        var nom = fila.querySelector('input[name="sup_nombre[]"]'), idu = fila.querySelector('input[name="sup_idusuario[]"]'), cargo = fila.querySelector('input[name="sup_cargo[]"]');
        nom.addEventListener('change', function () {
            var val = nom.value.trim().toUpperCase(), c = CANDIDATOS.filter(function (x) { return x.nombre === val; })[0];
            idu.value = c ? c.id : '';
            if (c && cargo.value.trim() === '') { cargo.value = c.cargo; }
        });
        fila.querySelector('[data-quitar-sup]').addEventListener('click', function () {
            if (lista.querySelectorAll('.sup-fila').length <= 1) { nom.value = ''; idu.value = ''; cargo.value = ''; } else { fila.remove(); }
            sucio = true;
        });
    };
    lista.querySelectorAll('.sup-fila').forEach(enlazar);
    document.getElementById('btn-mas-sup').addEventListener('click', function () {
        var f = lista.querySelector('.sup-fila').cloneNode(true);
        f.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        lista.appendChild(f); enlazar(f); f.querySelector('input').focus(); sucio = true;
    });

    // ---- Validación antes de cerrar ----
    var faltasCabecera = function () {
        var faltas = [];
        [['d-fecha', 'Fecha de la supervisión'], ['d-hora', 'Hora']].forEach(function (x) {
            var el = document.getElementById(x[0]), mal = el.value.trim() === '';
            el.classList.toggle('falta', mal); if (mal) { faltas.push(x[1]); }
        });
        var hay = false, sinCargo = false;
        lista.querySelectorAll('.sup-fila').forEach(function (f) {
            var n = f.querySelector('input[name="sup_nombre[]"]'), c = f.querySelector('input[name="sup_cargo[]"]');
            if (n.value.trim() !== '') { hay = true; var mal = c.value.trim() === ''; c.classList.toggle('falta', mal); if (mal) { sinCargo = true; } }
        });
        if (!hay) { faltas.push('Al menos un supervisor'); }
        if (sinCargo) { faltas.push('El cargo de cada supervisor'); }
        return faltas;
    };
    var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    var mc = document.getElementById('modal-cerrar');
    var abrirCierre = function () {
        intentoCierre = true;
        var r = calcular(), faltas = faltasCabecera(), cuerpo = '';
        r.faltan.forEach(function (v) { v.classList.add('falta-var'); });
        if (r.faltan.length || faltas.length) {
            var nums = r.faltan.map(function (v) { return v.getAttribute('data-num'); });
            cuerpo = '<p>Para cerrar falta completar:</p><ul>' + (nums.length ? '<li>Calificar las variables ' + esc(nums.join(', ')) + '</li>' : '') + faltas.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>';
            document.getElementById('mc-ok').style.display = 'none';
            var primero = r.faltan.length ? r.faltan[0] : document.querySelector('.falta');
            mc.querySelector('[data-cerrar]').onclick = function () { mc.classList.remove('abierto'); if (primero) { primero.scrollIntoView({ behavior: 'smooth', block: 'center' }); } };
        } else {
            var c = categoria(r.pct), f = new Date(document.getElementById('d-fecha').value + 'T12:00:00');
            f.setMonth(f.getMonth() + c.meses);
            var sinComp = vars.filter(function (v) { return v.classList.contains('pide-compromiso'); }).map(function (v) { return v.getAttribute('data-num'); });
            cuerpo = '<dl class="resumen-cierre"><dt>Puntaje</dt><dd><b>' + num(r.pts) + '</b> de ' + num(r.max) + '</dd>'
                + '<dt>Categoría</dt><dd><span class="cat-tag ' + c.c + '">' + titulo(c.n) + '</span></dd>'
                + '<dt>Próxima supervisión</dt><dd>' + f.toLocaleDateString('es-BO') + ' (' + (c.meses === 12 ? '1 año' : c.meses + ' meses') + ')</dd></dl>'
                + (sinComp.length ? '<p class="motivo" style="padding: 8px 12px; border-radius: 10px; background: rgba(246,194,62,.16); color: #7a5600; font-size: 12.5px;"><i class="fas fa-exclamation-circle mr-1"></i>Las variables ' + esc(sinComp.join(', ')) + ' no obtuvieron el puntaje completo y no tienen compromiso escrito. Puede cerrar igual o volver para anotarlo.</p>' : '')
                + '<p class="etq">Al cerrar, la supervisión recibe su código y su QR de verificación, y ya no se puede modificar. La persona supervisada la verá en «Mis supervisiones».</p>';
            document.getElementById('mc-ok').style.display = '';
            mc.querySelector('[data-cerrar]').onclick = function () { mc.classList.remove('abierto'); };
        }
        document.getElementById('mc-cuerpo').innerHTML = cuerpo;
        mc.classList.add('abierto');
    };
    document.getElementById('btn-cerrar').addEventListener('click', abrirCierre);
    document.getElementById('btn-cerrar-2').addEventListener('click', abrirCierre);
    document.getElementById('mc-ok').addEventListener('click', function () { document.getElementById('f-accion').value = 'cerrar'; enviando = true; form.submit(); });
    mc.addEventListener('click', function (e) { if (e.target === mc) { mc.classList.remove('abierto'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { mc.classList.remove('abierto'); } });

    // ---- Guardar ----
    form.addEventListener('submit', function () { enviando = true; document.getElementById('f-accion').value = document.getElementById('f-accion').value || 'guardar'; });
    document.querySelectorAll('[data-guardar]').forEach(function (b) { b.addEventListener('click', function () { document.getElementById('f-accion').value = 'guardar'; }); });
    var btnEl = document.getElementById('btn-eliminar');
    if (btnEl) { btnEl.addEventListener('click', function () { if (confirm('¿Eliminar este borrador con todo lo calificado? No se puede deshacer.')) { enviando = true; document.getElementById('form-eliminar').submit(); } }); }
    window.addEventListener('beforeunload', function (e) { if (sucio && !enviando) { e.preventDefault(); e.returnValue = ''; } });

    // Guardado en segundo plano (cada 2 minutos si hubo cambios, y antes de ver el documento)
    var guardando = false;
    var guardarFondo = function () {
        if (guardando) { return Promise.resolve(); }
        guardando = true;
        var fd = new FormData(form); fd.set('accion', 'guardar'); fd.set('ajax', '1');
        var estado = document.getElementById('r-guardado');
        estado.textContent = 'Guardando…';
        return fetch('guarda_supervision.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) { estado.textContent = j.ok ? j.mensaje + (j.avisos && j.avisos.length ? ' · revise: ' + j.avisos[0] : '') : 'No se guardó: ' + j.mensaje; if (j.ok) { sucio = false; } })
            .catch(function () { estado.textContent = 'Sin conexión: no se guardó'; })
            .then(function () { guardando = false; });
    };
    setInterval(function () { if (sucio && !enviando) { guardarFondo(); } }, 120000);
    document.getElementById('btn-ver').addEventListener('click', function (e) {
        e.preventDefault();
        var href = this.href, w = window.open('', 'sup_doc', 'width=1000,height=900,scrollbars=yes,resizable=yes');
        (sucio ? guardarFondo() : Promise.resolve()).then(function () { if (w) { w.location.href = href; } else { window.location.href = href; } });
    });

    calcular();
});
</script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
