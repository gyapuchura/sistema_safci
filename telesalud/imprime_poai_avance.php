<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");
include("inc_poai_avance.php");

// =========================================================================
// TELEGERENCIA · INFORME DE AVANCE DEL POAI (imprimible, hoja carta horizontal)
//   Mismo modelo que imprime_poai.php. Se corta al cierre de un mes (por defecto el último mes cerrado):
//   nota del POAI, cumplimiento por actividad, indicadores complementarios y el detalle del seguimiento manual.
//   Seguridad: solo quien puede ver el POAI (poai_permisos 'ver'); si no, 404 sin decir si existe.
//   Parámetros de la URL en lista cerrada (id entero, al = 1..último mes cerrado, vista de la lista).
// =========================================================================
date_default_timezone_set('America/La_Paz');
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$p = $idusuario_ss > 0 && poai_disponible($link) ? poai_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0) : null;
if (!$p || !poai_permisos($link, $p, $idusuario_ss)['ver']) {
    http_response_code(404);
    echo '<!doctype html><html lang="es" translate="no"><head><meta charset="UTF-8"><meta name="google" content="notranslate"><title>Avance del POAI</title></head><body style="font-family: Arial; text-align: center; padding: 60px;">'
        . '<p style="font-size: 16px;">INFORME NO DISPONIBLE</p><p style="font-size: 12px;">El POAI no existe o no tiene permiso para verlo.</p></body></html>';
    exit;
}
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$h = 'poai_h';
$id = (int)$p['idpoai'];
$gestion = (int)$p['gestion'];

// Avance automático al día (mismo criterio que poai_avance.php: solo si el cálculo tiene más de 3 horas)
if (poai_avance_al_dia($link, $p)) { $p = poai_leer($link, $id); }

$MES_LARGO = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$ult = max(0, poai_ultimo_mes_cerrado($gestion));
// Corte del informe: un mes cerrado (el mes en curso no se informa porque aún puede subir)
$corte = isset($_GET['al']) && ctype_digit((string)$_GET['al']) && (int)$_GET['al'] >= 1 && (int)$_GET['al'] <= $ult ? (int)$_GET['al'] : $ult;
$VISTAS = ['mes' => 'Mes', 'trimestre' => 'Trimestre', 'semestre' => 'Semestre', 'anio' => 'Año'];
$vista = isset($_GET['vista']) && is_string($_GET['vista']) && isset($VISTAS[$_GET['vista']]) ? $_GET['vista'] : 'mes';
$periodos = [];
if ($vista === 'trimestre') { foreach (['1.er TRIM.', '2.º TRIM.', '3.er TRIM.', '4.º TRIM.'] as $q => $tq) { $periodos[] = [$tq, range(3 * $q + 1, 3 * $q + 3)]; } }
elseif ($vista === 'semestre') { $periodos = [['1.er SEMESTRE', range(1, 6)], ['2.º SEMESTRE', range(7, 12)]]; }
elseif ($vista === 'anio') { $periodos = [['AÑO ' . $gestion, range(1, 12)]]; }

$aprobado = $p['estado'] === 'APROBADO';
$es_tec = poai_es_tecnico($link, $p['idnivel_telesalud']);
$pesos = poai_pesos($p['pesos']);
usort($pesos, function ($x, $y) { return ($x['c'] === 'OTRAS ACTIVIDADES') - ($y['c'] === 'OTRAS ACTIVIDADES'); });
$vac = poai_vacaciones($p['vacaciones']);
$por_comp = array_fill_keys(array_column($pesos, 'c'), []);
foreach ($p['actividades'] as $a) { $c = isset($por_comp[$a['componente']]) ? $a['componente'] : ($pesos ? $pesos[0]['c'] : ''); $por_comp[$c][] = $a; }

$eval = $corte > 0 ? poai_evaluacion($p, $p['actividades'], $corte) : ['nota' => null, 'escala' => poai_escala(null), 'comps' => []];
$prio_ev = poai_prioritarios_eval($p['prioritarios'], $corte);
$recon = $corte > 0 && $p['meta_reconsultas'] !== null ? poai_avance_reconsultas($link, $p['idusuario'], $gestion, $corte) : null;
$recon_ev = poai_reconsultas_eval($recon, $p['meta_reconsultas']);
$pendientes = array_values(array_filter(poai_seg_pendientes($p, $p['actividades']), function ($m) use ($corte) { return $m <= $corte; }));
$fechas_seg = poai_seg_fechas($link, $id);
$titulo = poai_titulo_doc($p);
$codigo_txt = $p['codigo'] ? $p['codigo'] : 'BORRADOR — SIN CÓDIGO';
$corte_txt = $corte > 0 ? 'AL CIERRE DE ' . mb_strtoupper($MES_LARGO[$corte]) . ' ' . $gestion : 'SIN MESES CERRADOS';
$actualizado = $p['avance_auto_fecha'] ? date('d-m-Y H:i', strtotime($p['avance_auto_fecha'])) : '—';
$pct_txt = function ($x) { return $x === null ? '—' : str_replace('.', ',', (string)$x) . '%'; };
$cls_pct = function ($x) { return $x === null ? '' : ($x >= 90 ? 'bien' : ($x >= 70 ? 'medio' : 'bajo')); };

// Sello del servidor público vigente a la fecha del informe (no es obligatorio)
$sello = sello_vigente($link, 'PERSONAL', $p['idusuario'], date('Y-m-d H:i:s'));
if ($sello !== '') { $sello = '../' . $sello; }

// Celda de un mes o periodo: logrado y debajo lo programado
$celda = function ($a, $meses, $auto) use ($corte, $vac) {
    $prog = 0; $prog_c = 0; $logr = 0; $hay = false; $pend = false;
    foreach ($meses as $m) {
        $meta = (int)$a[sprintf('meta_%02d', $m)]; $prog += $meta;
        if ($m > $corte) { continue; }
        $prog_c += $meta; $av = $a[sprintf('avance_%02d', $m)];
        if ($av !== null) { $hay = true; $logr += (int)$av; } elseif (!$auto && $meta) { $pend = true; }
    }
    if (count($meses) === 1) {
        $m = $meses[0];
        if (!empty($a['dividir_11']) && in_array($m, $vac, true) && !$prog) { return '<td class="n vac">V</td>'; }
    }
    if (min($meses) > $corte) { return '<td class="n futuro">' . ($prog ? '<small>/' . $prog . '</small>' : '') . '</td>'; }
    if (!$auto && !$hay) { return '<td class="n' . ($pend ? ' pend' : '') . '">' . ($pend ? '<b>—</b>' : '·') . ($prog ? '<small>/' . $prog . '</small>' : '') . '</td>'; }
    $cls = $prog_c && $logr >= $prog_c ? ' ok' : ($prog_c ? ' falta' : '');
    $pct = count($meses) > 1 && $prog_c > 0 ? '<span class="pct">' . min(100, round(100 * $logr / $prog_c)) . '%</span>' : '';
    return '<td class="n' . $cls . '"><b>' . $logr . '</b>' . ($prog ? '<small>/' . $prog . '</small>' : '') . $pct . '</td>';
};
$cols = $vista === 'mes' ? 12 : count($periodos);
$nombre_pdf = 'POAI_avance_' . preg_replace('/[^A-Za-z0-9_-]/', '-', $p['codigo'] ? $p['codigo'] : 'borrador-' . $id) . ($corte ? '_' . $MES_LARGO[$corte] : '');
?>
<!doctype html>
<html lang="es" translate="no">
<head>
<meta charset="UTF-8">
<meta name="google" content="notranslate">
<meta name="robots" content="noindex, nofollow">
<title>Avance del POAI - <?php echo $h($codigo_txt); ?></title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #222; }
  .hoja { border-collapse: collapse; position: relative; }
  .hoja > tbody > tr > td { font-family: Arial; font-size: 11px; vertical-align: top; }
  .titulo-doc { text-align: center; font-size: 13px; }
  .titulo-doc .nombre { font-size: 16px; font-weight: bold; letter-spacing: .4px; margin: 4px 0 2px; }
  .titulo-doc .sub { font-size: 12px; font-weight: bold; color: #224abe; }
  .titulo-doc .codigo { display: inline-block; margin: 5px 4px 2px; padding: 3px 12px; border: 1px solid #4e73df; border-radius: 12px; font-size: 12px; color: #224abe; font-weight: bold; }
  .barra-titulo td { padding-top: 9px; }
  .seccion { background: #4e73df; color: #fff; text-align: left; font-size: 12px; font-weight: bold; letter-spacing: .5px; padding: 5px 8px; border-radius: 3px; }
  .datos { width: 100%; border-collapse: collapse; margin: 4px 0 0; }
  .datos td, .datos th { border: 1px solid #b7c3dd; padding: 3px 5px; font-family: Arial; font-size: 10.5px; vertical-align: middle; }
  .datos .etq { background: #f3f6fd; color: #3a3b45; font-weight: bold; white-space: nowrap; }
  .datos th { background: rgba(78, 115, 223, .14); text-align: center; font-weight: bold; }
  .datos .comp td { background: #f8f9fc; font-weight: bold; color: #224abe; }
  .datos .n { text-align: center; white-space: nowrap; }
  .datos td small { display: block; color: #858796; font-size: 8.5px; }
  .datos td.futuro { background: #fafafa; }
  .datos td.ok b { color: #13855c; }
  .datos td.falta b { color: #b02a1f; }
  .datos td.pend { color: #b02a1f; background: #fdf0ef; }
  .datos td.vac { background: repeating-linear-gradient(135deg, #fdf1cf 0 5px, #ffffff 5px 10px); color: #8a6100; }
  .datos .pct { display: block; font-size: 8.5px; color: #224abe; font-weight: bold; }
  .datos .tipo { font-size: 8.5px; color: #858796; display: block; }
  .crono td, .crono th { font-size: 9.5px; padding: 2px 3px; }
  .nota-grande { font-size: 22px; font-weight: bold; color: #224abe; }
  .sit { display: inline-block; padding: 1px 8px; border-radius: 9px; font-size: 9.5px; font-weight: bold; color: #fff; background: #858796; }
  .sit.bien { background: #1cc88a; } .sit.medio { background: #e0a800; } .sit.bajo { background: #e74a3b; }
  .nota { font-size: 9.5px; color: #5a5c69; margin: 3px 2px 0; }
  .firma { text-align: center; font-size: 9.5px; font-family: Arial; vertical-align: bottom !important; height: 115px; }
  .firma .linea { border-top: 1px solid #222; margin: 0 30px; padding-top: 4px; }
  .firma img.sello { max-width: 150px; max-height: 80px; display: block; margin: 0 auto 2px; }
  .pie-doc { text-align: center; font-size: 9px; color: #858796; }
  .marca-agua { position: absolute; left: 0; right: 0; top: 260px; text-align: center; font-size: 96px; font-weight: bold; color: rgba(133, 135, 150, .13); transform: rotate(-25deg); pointer-events: none; letter-spacing: 6px; z-index: 0; }
  .botones { text-align: center; font: 12px Arial; margin: 6px 0 10px; }
  .botones a.ocupado { color: #858796; pointer-events: none; text-decoration: none; }
  .opciones { display: inline-block; margin-left: 18px; }
  .opciones select { font-size: 12px; }
  .aviso { width: 960px; margin: 0 auto 10px; padding: 7px 12px; border: 1px solid #f0c36d; background: #fff8e6; color: #7a4b00; font: 12px Arial; border-radius: 6px; box-sizing: border-box; }
  @page { size: letter landscape; margin: 6mm; }
  @media print {
    body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display: none; }
    tr, img { break-inside: avoid; page-break-inside: avoid; }
    tr.barra-titulo { break-after: avoid; page-break-after: avoid; }
  }
</style>
</head>
<body>
<div class="botones no-print">
  <a href="#" id="btn_descargar_pdf" onclick="descargarPDF(); return false;">DESCARGAR EN PDF</a>
  <?php if ($ult > 0) { ?>
  <form class="opciones" method="GET" action="imprime_poai_avance.php">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <label>Informe al cierre de
      <select name="al" onchange="this.form.submit()"><?php for ($m = 1; $m <= $ult; $m++) { ?><option value="<?php echo $m; ?>"<?php echo $m === $corte ? ' selected' : ''; ?>><?php echo $h(ucfirst($MES_LARGO[$m])); ?></option><?php } ?></select>
    </label>
    <label style="margin-left: 10px;">Columnas por
      <select name="vista" onchange="this.form.submit()"><?php foreach ($VISTAS as $k => $tv) { ?><option value="<?php echo $h($k); ?>"<?php echo $k === $vista ? ' selected' : ''; ?>><?php echo $h($tv); ?></option><?php } ?></select>
    </label>
    <noscript><button type="submit">Ver</button></noscript>
  </form>
  <?php } ?>
</div>
<?php if ($ult < 1) { ?><div class="aviso no-print">La gestión <?php echo $gestion; ?> aún no tiene meses cerrados: el informe de avance se puede imprimir desde el cierre de enero.</div><?php } ?>
<?php if ($pendientes) { ?><div class="aviso no-print">Meses sin actualizar en el seguimiento manual: <b><?php echo $h(poai_meses_texto($pendientes)); ?></b>. Cuentan como 0 en este informe.</div><?php } ?>

<div style="position: relative; width: 960px; margin: 0 auto;" id="cont-avance">
<?php if (!$aprobado) { ?><div class="marca-agua"><?php echo $h($p['estado'] === 'ANULADO' ? 'ANULADO' : ($p['estado'] === 'BORRADOR' ? 'BORRADOR' : 'NO APROBADO')); ?></div><?php } ?>
<table width="960" border="0" align="center" class="hoja" id="hoja_avance">
  <tbody>
    <tr>
      <td width="200"><img src="../implementacion_safci/mds_logo.jpg" width="190" height="84" alt=""/></td>
      <td width="640" class="titulo-doc">
        <div class="nombre">INFORME DE AVANCE DE LA PROGRAMACIÓN OPERATIVA ANUAL INDIVIDUAL</div>
        <div class="sub"><?php echo $es_tec ? 'PROGRAMA NACIONAL DE TELESALUD · ' : ''; ?><?php echo $h($titulo); ?> · GESTIÓN <?php echo $gestion; ?></div>
        <span class="codigo">CÓDIGO : <?php echo $h($codigo_txt); ?></span><span class="codigo"><?php echo $h($corte_txt); ?></span>
      </td>
      <td width="120" style="text-align: center"><img src="../img/logo_telesalud.png" width="84" height="84" alt=""/></td>
    </tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">I. DATOS GENERALES</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">SERVIDOR PÚBLICO</td><td><b><?php echo $h($p['nombre_ocupante'] !== '' ? $p['nombre_ocupante'] : $p['persona']); ?></b></td>
            <td class="etq">CARGO</td><td><?php echo $h($p['titulo_cargo']); ?></td></tr>
        <tr><td class="etq">LUGAR DE TRABAJO</td><td><?php echo $h($p['lugar_trabajo']); ?></td>
            <td class="etq">DEPARTAMENTO / MUNICIPIO</td><td><?php echo $h(trim($p['departamento'] . ($p['municipio'] ? ' / ' . $p['municipio'] : ''))); ?></td></tr>
        <tr><td class="etq">ESTADO DEL POAI</td><td><?php echo $h($POAI_ESTADOS[$p['estado']][0]); ?><?php echo $p['fecha_aprobacion'] ? ' el ' . $h(date('d-m-Y', strtotime($p['fecha_aprobacion']))) : ''; ?></td>
            <td class="etq">PERIODO INFORMADO</td><td><?php echo $corte > 0 ? 'Enero a ' . $h($MES_LARGO[$corte]) . ' de ' . $gestion . ' (' . $corte . ' mes' . ($corte > 1 ? 'es' : '') . ' cerrado' . ($corte > 1 ? 's' : '') . ')' : '—'; ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">II. RESULTADO <?php echo $h($corte_txt); ?></div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq" style="width: 170px;">NOTA DEL POAI</td>
          <td style="width: 190px;"><span class="nota-grande"><?php echo $h($pct_txt($eval['nota'])); ?></span> <span class="sit <?php echo $h($eval['escala'][1]); ?>"><?php echo $h($eval['escala'][0]); ?></span></td>
          <td>
            <?php if ($eval['comps']) { ?>
            <table class="datos" style="margin: 0;"><thead><tr><th style="text-align: left;">COMPONENTE</th><th>PESO</th><th>CUMPLIMIENTO</th><th>APORTE A LA NOTA</th></tr></thead><tbody>
            <?php $sp = 0; foreach ($eval['comps'] as $c) { if ($c['score'] !== null) { $sp += $c['peso']; } }
            foreach ($eval['comps'] as $nom => $c) { ?>
              <tr><td><?php echo $h($nom); ?></td><td class="n"><?php echo (int)$c['peso']; ?>%</td>
                <td class="n"><?php echo $c['score'] === null ? '<span class="tipo">nada programado aún</span>' : '<b>' . $h($pct_txt($c['score'])) . '</b>'; ?></td>
                <td class="n"><?php echo $c['score'] !== null && $sp > 0 ? $h($pct_txt(round($c['peso'] * $c['score'] / $sp, 1))) : '—'; ?></td></tr>
            <?php } ?>
            </tbody></table>
            <?php } else { ?>—<?php } ?>
          </td></tr>
      </tbody></table>
      <div class="nota">Cumplimiento de cada actividad = logrado ÷ programado hasta el mes informado (tope 100%). Componente = promedio de sus actividades según su ponderación. Nota = promedio de los componentes según su peso. Escala: Satisfactorio 90% o más · Aceptable 70 a 89% · Insuficiente menos de 70%. Las actividades manuales sin registro cuentan como 0.</div>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">III. CUMPLIMIENTO POR ACTIVIDAD</div></td></tr>
    <tr><td colspan="3">
      <table class="datos crono">
        <thead><tr><th style="text-align: left;">ACTIVIDAD</th>
          <?php if ($vista === 'mes') { foreach ($POAI_MESES as $m => $t) { ?><th><?php echo $t; ?></th><?php } } else { foreach ($periodos as $pe) { ?><th><?php echo $h($pe[0]); ?></th><?php } } ?>
          <th>PROGRAMADO<br>AL CORTE</th><th>LOGRADO</th><th>CUMPLIMIENTO</th></tr></thead>
        <tbody>
        <?php foreach ($pesos as $c) { if (!$por_comp[$c['c']]) { continue; } ?>
          <tr class="comp"><td colspan="<?php echo $cols + 4; ?>"><?php echo $h($c['c']); ?> · peso <?php echo (int)$c['p']; ?>%</td></tr>
          <?php foreach ($por_comp[$c['c']] as $a) {
              $auto = !poai_es_manual($a); $cu = poai_cumplimiento($a, $corte); ?>
          <tr><td><?php echo $h($a['actividad']); ?><span class="tipo"><?php echo $auto ? 'automática (registros del sistema)' : 'manual (registrada por la persona)'; ?> · <?php echo $h(poai_texto_meta($a)); ?></span></td>
            <?php if ($vista === 'mes') { for ($m = 1; $m <= 12; $m++) { echo $celda($a, [$m], $auto); } } else { foreach ($periodos as $pe) { echo $celda($a, $pe[1], $auto); } } ?>
            <td class="n"><?php echo (int)$cu['programado']; ?></td><td class="n"><b><?php echo (int)$cu['logrado']; ?></b></td>
            <td class="n"><span class="sit <?php echo $h($cls_pct($cu['pct'])); ?>"><?php echo $h($pct_txt($cu['pct'])); ?></span></td></tr>
          <?php } ?>
        <?php } ?>
        </tbody>
      </table>
      <div class="nota">En cada celda: <b>lo logrado</b> y debajo /lo programado. <b style="color: #b02a1f;">—</b> = mes cerrado sin registrar (cuenta 0) · V = mes de vacación · las celdas grises son meses posteriores al corte.</div>
    </td></tr>

    <?php if (!$es_tec && ($p['prioritarios'] || $p['meta_reconsultas'] !== null)) { ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">IV. INDICADORES COMPLEMENTARIOS (NO ENTRAN EN LA NOTA)</div></td></tr>
    <tr><td colspan="3">
      <table class="datos">
        <thead><tr><th style="text-align: left;">INDICADOR</th><th>META ANUAL</th><th>ESPERADO AL CORTE</th><th>LOGRADO</th><th>% DEL ESPERADO</th><th>SITUACIÓN</th></tr></thead>
        <tbody>
        <?php if ($prio_ev['grupos']) { ?><tr class="comp"><td colspan="6">Grupos prioritarios · <?php echo (int)$prio_ev['en_ritmo']; ?> de <?php echo (int)$prio_ev['con_meta']; ?> en ritmo</td></tr><?php } ?>
        <?php foreach ($prio_ev['grupos'] as $g) { ?>
          <tr><td><?php echo $h($g['actividad']); ?></td><td class="n"><?php echo $g['meta'] ? (int)$g['meta'] : '—'; ?></td><td class="n"><?php echo $g['meta'] ? (int)$g['esperado'] : '—'; ?></td>
            <td class="n"><b><?php echo (int)$g['logrado']; ?></b></td><td class="n"><?php echo $h($pct_txt($g['pct'])); ?></td>
            <td class="n"><span class="sit <?php echo $h($g['ritmo'][1]); ?>"><?php echo $h($g['ritmo'][0]); ?></span></td></tr>
        <?php } ?>
        <?php if ($p['meta_reconsultas'] !== null) { ?>
          <tr class="comp"><td colspan="6">Reconsultas</td></tr>
          <tr><td>% de atenciones que son reconsultas<span class="tipo"><?php echo $recon && $recon['total'] ? (int)$recon['repetidas'] . ' de ' . (int)$recon['total'] . ' atenciones' : 'sin atenciones aún'; ?></span></td>
            <td class="n"><?php echo (int)$p['meta_reconsultas']; ?>%</td><td class="n"><?php echo (int)$p['meta_reconsultas']; ?>%</td>
            <td class="n"><b><?php echo $recon ? $h($pct_txt($recon['pct'])) : '—'; ?></b></td><td class="n"><?php echo $recon_ev ? $h($pct_txt($recon_ev['pct'])) : '—'; ?></td>
            <td class="n"><?php if ($recon_ev) { ?><span class="sit <?php echo $h($recon_ev['ritmo'][1]); ?>"><?php echo $h($recon_ev['ritmo'][0]); ?></span><?php } else { ?><span class="sit">Sin datos</span><?php } ?></td></tr>
        <?php } ?>
        </tbody>
      </table>
      <div class="nota">Esperado al corte = meta anual × meses cerrados ÷ 12. En ritmo 90% o más del esperado · Algo atrasado 70 a 89% · Atrasado menos de 70%.</div>
    </td></tr>
    <?php } ?>

    <?php // Detalle del seguimiento manual: lo que la persona registró mes a mes (respaldo del informe)
    $det = [];
    foreach (array_merge($p['actividades'], $p['prioritarios']) as $a) {
        if (!poai_es_manual($a)) { continue; }
        for ($m = 1; $m <= $corte; $m++) {
            $av = $a[sprintf('avance_%02d', $m)];
            if ($av === null) { continue; }
            $f = isset($fechas_seg[(int)$a['idpoai_actividad']][$m]) ? $fechas_seg[(int)$a['idpoai_actividad']][$m] : '';
            $det[] = ['act' => $a['actividad'], 'mes' => $m, 'cant' => (int)$av, 'det' => (string)$a[sprintf('detalle_%02d', $m)], 'f' => $f, 'tarde' => $f !== '' && poai_seg_tarde($gestion, $m, $f)];
        }
    }
    $num = !$es_tec && ($p['prioritarios'] || $p['meta_reconsultas'] !== null) ? 'V' : 'IV'; ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion"><?php echo $num; ?>. DETALLE DE LAS ACTIVIDADES MANUALES REGISTRADAS</div></td></tr>
    <tr><td colspan="3">
      <?php if ($det) { ?>
      <table class="datos">
        <thead><tr><th style="text-align: left;">ACTIVIDAD</th><th>MES</th><th>REALIZADAS</th><th style="text-align: left;">DETALLE</th><th>REGISTRADO EL</th></tr></thead>
        <tbody>
        <?php $ant = null; foreach ($det as $d) { ?>
          <tr><td><?php echo $d['act'] !== $ant ? $h($d['act']) : ''; ?></td><td class="n"><?php echo $h(ucfirst($MES_LARGO[$d['mes']])); ?></td><td class="n"><b><?php echo $d['cant']; ?></b></td>
            <td><?php echo $d['det'] !== '' ? $h($d['det']) : '—'; ?></td>
            <td class="n"><?php echo $d['f'] !== '' ? $h(date('d-m-Y', strtotime($d['f']))) . ($d['tarde'] ? '<span class="tipo">fuera de plazo</span>' : '') : '—'; ?></td></tr>
        <?php $ant = $d['act']; } ?>
        </tbody>
      </table>
      <div class="nota">Fuera de plazo: registrado después del día 10 del mes siguiente al mes que reporta.</div>
      <?php } else { ?><div class="nota" style="font-size: 10.5px;">No hay actividades manuales registradas hasta el mes informado.</div><?php } ?>
    </td></tr>

    <tr><td colspan="3">
      <table width="100%" style="border-collapse: collapse;"><tr>
        <td class="firma" width="50%">
          <?php if ($sello !== '') { ?><img class="sello" src="<?php echo $h($sello); ?>" alt="Sello y firma"/><?php } ?>
          <div class="linea" style="margin: 0 70px;">SERVIDOR PÚBLICO<br><?php echo $h($p['nombre_ocupante'] !== '' ? $p['nombre_ocupante'] : $p['persona']); ?></div>
        </td>
        <td class="firma" width="50%"><div class="linea" style="margin: 0 70px;"><?php echo $es_tec ? 'JEFE SUPERIOR JERÁRQUICO' : 'JEFE INMEDIATO SUPERIOR'; ?><br><?php echo $h(mb_strtoupper($es_tec && trim((string)$p['nombre_superior']) !== '' ? trim((string)$p['nombre_superior']) : $p['inmediato_superior'])); ?></div></td>
      </tr></table>
    </td></tr>
    <tr><td colspan="3" class="pie-doc">PROGRAMA NACIONAL DE TELESALUD · MINISTERIO DE SALUD Y DEPORTES · Datos del sistema actualizados el <?php echo $h($actualizado); ?> · Impreso el <?php echo date('d-m-Y H:i'); ?></td></tr>
  </tbody>
</table>
</div>

<!-- descarga en PDF: se genera a partir de esta misma página (hoja carta horizontal), igual que imprime_poai.php -->
<script src="../js/modules/html2canvas.min.js"></script>
<script src="../js/modules/jspdf.umd.min.js"></script>
<script>
function cortesPermitidos(formulario) {
  var base = formulario.getBoundingClientRect().top, filas = formulario.querySelectorAll('tr'), celdas = [], cortes = [];
  for (var i = 0; i < filas.length; i++) {
    var fila = filas[i];
    if (!fila.classList.contains('barra-titulo')) cortes.push(fila.getBoundingClientRect().bottom - base);
    for (var j = 0; j < fila.cells.length; j++) {
      var celda = fila.cells[j];
      if (celda.querySelector('table')) continue;
      var r = celda.getBoundingClientRect();
      celdas.push([r.top - base, r.bottom - base]);
    }
  }
  return cortes.filter(function (y) { return !celdas.some(function (c) { return c[0] < y - 1 && c[1] > y + 1; }); });
}
function agregarBloque(pdf, bloque, medida, orientacion, primera) {
  var escala = 2.5, margen = 6;
  var anchoHoja = orientacion === 'portrait' ? 215.9 : 279.4, altoHoja = orientacion === 'portrait' ? 279.4 : 215.9;
  var anchoUtil = anchoHoja - 2 * margen, altoUtil = altoHoja - 2 * margen;
  var cortes = cortesPermitidos(medida);
  return html2canvas(bloque, { scale: escala, useCORS: true, backgroundColor: '#ffffff' }).then(function (canvas) {
    var anchoPx = bloque.getBoundingClientRect().width, altoTotal = canvas.height / escala, altoHojaPx = altoUtil * anchoPx / anchoUtil, inicio = 0;
    while (inicio < altoTotal - 1) {
      var fin = Math.min(inicio + altoHojaPx, altoTotal);
      if (fin < altoTotal) { var v = cortes.filter(function (y) { return y > inicio + 20 && y <= fin; }); if (v.length) fin = v[v.length - 1]; }
      var trozo = document.createElement('canvas');
      trozo.width = canvas.width; trozo.height = Math.round((fin - inicio) * escala);
      var ctx = trozo.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, trozo.width, trozo.height);
      ctx.drawImage(canvas, 0, Math.round(inicio * escala), canvas.width, trozo.height, 0, 0, canvas.width, trozo.height);
      if (!primera) pdf.addPage('letter', orientacion);
      pdf.addImage(trozo, 'PNG', margen, margen, anchoUtil, (fin - inicio) * anchoUtil / anchoPx, undefined, 'FAST');
      primera = false; inicio = fin;
    }
  });
}
function descargarPDF() {
  var boton = document.getElementById('btn_descargar_pdf');
  if (boton.classList.contains('ocupado')) { return; }
  boton.textContent = 'DESCARGANDO PDF... (puede demorar unos segundos)';
  boton.classList.add('ocupado');
  var pdf = new jspdf.jsPDF({ unit: 'mm', format: 'letter', orientation: 'landscape' });
  agregarBloque(pdf, document.getElementById('cont-avance'), document.getElementById('hoja_avance'), 'landscape', true)
    .then(function () { if (pdf.setDisplayMode) { pdf.setDisplayMode('fullpage', 'continuous'); } pdf.save(<?php echo json_encode($nombre_pdf . '.pdf'); ?>); })
    ['catch'](function (e) { alert('No se pudo generar el PDF: ' + e); })
    .then(function () { boton.classList.remove('ocupado'); boton.textContent = 'DESCARGAR EN PDF'; });
}
</script>
</body>
</html>
