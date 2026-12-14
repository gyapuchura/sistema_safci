<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';

// =========================================================================
// TELEGERENCIA · documento imprimible del instrumento de supervisión (mismo modelo que imprime_poai.php)
//   Hoja carta vertical. Mientras no está CERRADA lleva marca de agua y no tiene QR.
// =========================================================================
date_default_timezone_set('America/La_Paz');
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$s = sup_disponible($link) ? sup_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0) : null;
if (!$s || !sup_permisos($link, $s, $idusuario_ss)['ver']) {
    http_response_code(404);
    echo '<!doctype html><html><head><meta charset="UTF-8"><title>Supervisión</title></head><body style="font-family: Arial; text-align: center; padding: 60px;">'
        . '<p style="font-size: 16px;">SUPERVISIÓN NO DISPONIBLE</p><p style="font-size: 12px;">La supervisión no existe o no tiene permiso para verla.</p></body></html>';
    exit;
}
$h = 'sup_h';
$cerrada = $s['estado'] === 'CERRADA';
$es_coord = $s['tipo_datos'] === 'COORDINACION';
$es_poai = $s['tipo_datos'] === 'POAI';   // técnico nacional: cumplimiento del cronograma del POAI
$poai_ev = $es_poai && $s['idpoai'] ? poai_fila($link, "SELECT codigo FROM poai WHERE idpoai = '" . (int)$s['idpoai'] . "'") : null;
$per_corto = $es_poai ? sup_periodo_corto($s['periodo_desde'], $s['periodo_hasta']) : '';
$codigo_txt = $s['codigo'] ? $s['codigo'] : 'BORRADOR — SIN CÓDIGO';
$tot = sup_totales($s['respuestas']);
// En borrador se muestra el resultado parcial calculado; cerrada, el guardado al cerrar
$res = $cerrada || $s['estado'] === 'ANULADA'
    ? ['puntaje' => $s['puntaje'], 'max' => $s['puntaje_max'], 'pct' => $s['porcentaje'], 'categoria' => $s['categoria'], 'accion' => $s['accion_recomendada'], 'proxima' => $s['proxima_supervision'], 'faltan' => []]
    : sup_resultado($link, $s);
$fecha_doc = $s['fecha_supervision'] . ' ' . ($s['hora_supervision'] ?: '23:59:59');

// Sellos vigentes a la fecha de la supervisión (no obligatorios)
$sello_eess = sello_vigente($link, 'EESS', $s['idestablecimiento_salud'], $fecha_doc);
$sello_sup = sello_vigente($link, 'PERSONAL', $s['idusuario'], $fecha_doc);
$sellos = [];
foreach ($s['supervisores'] as $x) { $sellos[] = $x['idusuario'] ? sello_vigente($link, 'PERSONAL', $x['idusuario'], $fecha_doc) : ''; }

// QR de verificación: solo de la supervisión cerrada
$qr = '';
if ($cerrada) {
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR;
    if ((is_dir($dir) || @mkdir($dir)) && is_writable($dir)) {
        include_once "../implementacion_safci/phpqrcode.php";
        $dato_qr = SUP_URL_VERIFICA . $s['token'];
        $archivo = 'sup_' . md5($dato_qr) . '.png';
        if (!is_file($dir . $archivo)) { QRcode::png($dato_qr, $dir . $archivo, 'M', 2, 2); }
        $qr = 'temp/' . $archivo;
    }
}
$marca = $s['estado'] === 'ANULADA' ? 'ANULADA' : ($cerrada ? '' : 'BORRADOR');
$val = function ($x, $sufijo = '') use ($h) { return $x === null || $x === '' ? '' : $h($x) . $sufijo; };
$cat_texto = function ($c) { return sup_cat_nombre($c); };
$nombre_pdf = 'SUPERVISION_' . preg_replace('/[^A-Za-z0-9_-]/', '-', $s['codigo'] ? $s['codigo'] : 'borrador-' . $s['idsup_supervision']);
$n_sup = max(1, count($s['supervisores']));
?>
<!doctype html>
<html lang="es" translate="no">
<head>
<meta charset="UTF-8">
<meta name="google" content="notranslate">
<title>Supervisión - <?php echo $h($codigo_txt); ?></title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #222; }
  .hoja { border-collapse: collapse; position: relative; }
  .hoja > tbody > tr > td { font-family: Arial; font-size: 11px; vertical-align: top; }
  .titulo-doc { text-align: center; font-size: 13px; }
  .titulo-doc .nombre { font-size: 16px; font-weight: bold; letter-spacing: .4px; margin: 4px 0 2px; }
  .titulo-doc .sub { font-size: 13px; font-weight: bold; color: #224abe; }
  .titulo-doc .ver { font-size: 10.5px; color: #5a5c69; }
  .titulo-doc .codigo { display: inline-block; margin: 5px 0 2px; padding: 3px 12px; border: 1px solid #4e73df; border-radius: 12px; font-size: 12px; color: #224abe; font-weight: bold; }
  .estado { display: inline-block; margin-top: 3px; padding: 2px 12px; border-radius: 10px; font-size: 10.5px; font-weight: bold; color: #fff; background: <?php echo $cerrada ? '#1cc88a' : ($s['estado'] === 'ANULADA' ? '#e74a3b' : '#858796'); ?>; }
  .barra-titulo td { padding-top: 9px; }
  .seccion { background: #4e73df; color: #fff; text-align: left; font-size: 11.5px !important; font-weight: bold; letter-spacing: .5px; padding: 4px 8px; border-radius: 3px; }
  .datos { width: 100%; border-collapse: collapse; margin: 4px 0 0; }
  .datos td, .datos th { border: 1px solid #b7c3dd; padding: 3px 5px; font-family: Arial; font-size: 10.5px; vertical-align: top; }
  .datos .etq { background: #f3f6fd; color: #3a3b45; font-weight: bold; white-space: nowrap; }
  .datos th { background: rgba(78, 115, 223, .14); text-align: center; font-weight: bold; font-size: 9.5px; }
  .datos .n { text-align: center; white-space: nowrap; }
  .datos .sello-caja { text-align: center; vertical-align: middle; width: 130px; font-size: 9px; color: #858796; }
  .datos .sello-caja img { max-width: 120px; max-height: 95px; }
  .items td { font-size: 9.5px; line-height: 1.35; }
  .items .var { font-weight: bold; color: #222; }
  .items .verif { color: #3a3b45; }
  .items .opc { margin: 3px 0 0; padding-left: 0; list-style: none; }
  .items .opc li { padding: 1px 0; }
  .items .opc li.sel { font-weight: bold; color: #224abe; }
  .items .obt { font-size: 12px; font-weight: bold; }
  .items tfoot td { font-weight: bold; background: #f3f6fd; font-size: 10.5px; }
  .resultado { width: 100%; border-collapse: collapse; margin-top: 6px; }
  .resultado td { border: 2px solid #4e73df; padding: 6px 8px; font-size: 11px; vertical-align: middle; }
  .resultado .grande { font-size: 20px; font-weight: bold; color: #224abe; text-align: center; }
  .texto { font-size: 10.5px; line-height: 1.45; text-align: justify; margin: 4px 2px; white-space: pre-line; }
  .nota { font-size: 9.5px; color: #5a5c69; margin: 3px 2px 0; }
  .firma { text-align: center; font-size: 9px; font-family: Arial; vertical-align: bottom !important; height: 110px; padding: 0 4px; }
  .firma .linea { border-top: 1px solid #222; margin: 0 8px; padding-top: 3px; }
  .firma img.sello { max-width: 130px; max-height: 75px; display: block; margin: 0 auto 2px; }
  .pie-doc { text-align: center; font-size: 8.5px; color: #858796; padding-top: 6px; }
  .marca-agua { position: absolute; left: 0; right: 0; top: 380px; text-align: center; font-size: 96px; font-weight: bold; color: rgba(133, 135, 150, .13); transform: rotate(-30deg); pointer-events: none; letter-spacing: 6px; z-index: 0; }
  .botones { text-align: center; font-size: 12px; margin: 6px 0; }
  .botones a.ocupado { color: #858796; pointer-events: none; text-decoration: none; }
  .escala td, .escala th { font-size: 9px; }
  .poai-items td { font-size: 9px; line-height: 1.3; }
  .poai-items th { font-size: 8.5px; }
  .poai-items .est { font-weight: bold; font-size: 8.5px; text-align: center; }
  .poai-items .na { color: #858796; }
  @page { size: letter portrait; margin: 6mm; }
  @media print {
    body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display: none; }
    tr, img { break-inside: avoid; page-break-inside: avoid; }
    tr.barra-titulo { break-after: avoid; page-break-after: avoid; }
  }
</style>
</head>
<body>
<div class="botones no-print"><a href="#" id="btn_descargar_pdf" onclick="descargarPDF(); return false;">DESCARGAR EN PDF</a></div>

<div style="position: relative; width: 720px; margin: 0 auto;" id="cont-sup">
<?php if ($marca !== '') { ?><div class="marca-agua"><?php echo $h($marca); ?></div><?php } ?>
<table width="720" border="0" align="center" class="hoja" id="hoja_sup">
  <tbody>
    <tr>
      <td width="190"><img src="../implementacion_safci/mds_logo.jpg" width="180" height="80" alt=""/></td>
      <td width="410" class="titulo-doc">
        <div class="nombre">INSTRUMENTO DE SUPERVISIÓN</div>
        <div class="sub"><?php echo $h($s['instrumento_nombre']); ?><?php echo $s['tipo_coordinacion'] === 'OPERATIVA' ? ' · COORDINACIÓN OPERATIVA' : ($s['tipo_coordinacion'] === 'DEPARTAMENTAL' ? ' · COORDINACIÓN DEPARTAMENTAL' : ''); ?></div>
        <div class="codigo">CÓDIGO : <?php echo $h($codigo_txt); ?></div><br>
        <span class="estado"><?php echo $h($SUP_ESTADOS[$s['estado']][0]); ?></span>
      </td>
      <td width="120" style="text-align: center"><img src="../img/logo_telesalud.png" width="80" height="80" alt=""/></td>
    </tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">DATOS GENERALES</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">Nombre y apellido</td><td colspan="3"><b><?php echo $h($s['nombre_supervisado']); ?></b></td>
            <td class="sello-caja" rowspan="<?php echo $es_coord ? 9 : 8; ?>"><?php if ($sello_eess !== '') { ?><img src="../<?php echo $h($sello_eess); ?>" alt="Sello de la institución"><br><?php } ?>SELLO DE LA INSTITUCIÓN</td></tr>
        <?php if ($es_coord) { ?><tr><td class="etq">Cargo</td><td colspan="3"><?php echo $h($s['cargo']); ?></td></tr><?php } ?>
        <tr><td class="etq"><?php echo $es_coord ? 'Coordinación Departamental de' : 'Departamento'; ?></td><td><?php echo $h($s['departamento']); ?></td>
            <td class="etq">Fecha de asignación al cargo</td><td><?php echo $h(sup_fecha($s['fecha_asignacion_cargo'])); ?></td></tr>
        <tr><td class="etq">Municipio</td><td><?php echo $h($s['municipio']); ?></td>
            <td class="etq">Fecha de ingreso al MSyD</td><td><?php echo $h(sup_fecha($s['fecha_ingreso_msyd'])); ?></td></tr>
        <tr><td class="etq">EESS</td><td><?php echo $h($s['establecimiento']); ?></td>
            <td class="etq">Fecha de última supervisión</td><td><?php echo $s['fecha_ultima_sup'] ? $h(sup_fecha($s['fecha_ultima_sup'])) : 'Primera en el sistema'; ?></td></tr>
        <tr><td class="etq"><?php echo $es_poai ? 'Cargo' : 'Nivel de atención'; ?></td><td><?php echo $h($es_poai ? $s['cargo'] : $s['nivel_atencion']); ?></td>
            <td class="etq">Nota de última supervisión</td><td><?php echo $s['nota_ultima_sup'] !== null ? $h(sup_num($s['nota_ultima_sup']) . ' (' . $cat_texto($s['categoria_ultima']) . ')') : '—'; ?></td></tr>
        <tr><td class="etq"><?php echo $es_poai ? 'POAI evaluado' : 'Código SNIS'; ?></td><td><?php echo $h($es_poai ? ($poai_ev ? $poai_ev['codigo'] : '') : $s['codigo_snis']); ?></td>
            <td class="etq">Teléfono</td><td><?php echo $h($s['telefono']); ?></td></tr>
        <tr><td class="etq">Fecha</td><td><?php echo $h(sup_fecha($s['fecha_supervision'])); ?></td>
            <td class="etq">Correo electrónico</td><td><?php echo $h($s['correo']); ?></td></tr>
        <tr><td class="etq">Hora</td><td colspan="3"><?php echo $s['hora_supervision'] ? $h(substr($s['hora_supervision'], 0, 5)) : ''; ?></td></tr>
      </tbody></table>
    </td></tr>

    <?php if ($es_poai) { ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">PERIODO EVALUADO</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">Cumplimiento del cronograma del POAI</td><td><b><?php echo $h(mb_strtoupper(sup_periodo_texto($s['periodo_gestion'], $s['periodo_desde'], $s['periodo_hasta']))); ?></b></td>
            <td class="etq">Fuente</td><td>Cronograma y seguimiento mensual del POAI <?php echo $h($poai_ev ? $poai_ev['codigo'] : ''); ?></td></tr>
      </tbody></table>
    </td></tr>
    <?php } elseif ($es_coord) { ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">DATOS DE LA COORDINACIÓN DEPARTAMENTAL</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">Total médicos Tele 3</td><td class="n"><?php echo $val($s['co_tele3']); ?></td><td class="etq">Coordinador(a) operativo(a)</td><td><?php echo $val($s['co_operativo']); ?></td><td class="etq">Total puntos telesalud implementados</td><td class="n"><?php echo $val($s['co_puntos_implementados']); ?></td></tr>
        <tr><td class="etq">Total médicos Tele 2</td><td class="n"><?php echo $val($s['co_tele2']); ?></td><td class="etq">Total médicos a su cargo</td><td class="n"><?php echo $val($s['co_medicos_cargo']); ?></td><td class="etq">Total puntos telesalud activos</td><td class="n"><?php echo $val($s['co_puntos_activos']); ?></td></tr>
        <tr><td class="etq">Total médicos Tele 1</td><td class="n"><?php echo $val($s['co_tele1']); ?></td><td class="etq">Total médicos comisionados</td><td class="n"><?php echo $val($s['co_comisionados']); ?></td><td class="etq">Total puntos telesalud acéfalos</td><td class="n"><?php echo $val($s['co_puntos_acefalos']); ?></td></tr>
      </tbody></table>
    </td></tr>
    <?php } else { ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">DATOS DEL ÁREA DE INFLUENCIA</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">Población total</td><td class="n"><?php echo $val($s['pob_total']); ?></td><td class="etq">Pob. &lt; 5 años</td><td class="n"><?php echo $val($s['pob_menor5']); ?></td><td class="etq">Pacientes con enfermedad crónica</td><td class="n"><?php echo $val($s['pob_cronicos']); ?></td></tr>
        <tr><td class="etq">Gestantes</td><td class="n"><?php echo $val($s['pob_gestantes']); ?></td><td class="etq">Pob. ≥ 60 años</td><td class="n"><?php echo $val($s['pob_mayor60']); ?></td><td class="etq">Personas con discapacidad</td><td class="n"><?php echo $val($s['pob_discapacidad']); ?></td></tr>
      </tbody></table>
    </td></tr>
    <?php } ?>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">EVALUACIÓN</div></td></tr>
    <tr><td colspan="3">
      <div class="nota" style="margin-bottom: 4px;"><?php echo $h($SUP_ESCALA_TEXTO); ?></div>
      <?php if ($es_poai) { ?>
      <table class="datos poai-items">
        <thead>
          <tr><th colspan="5">CRONOGRAMA DE ACTIVIDADES <?php echo (int)$s['periodo_gestion']; ?></th><th colspan="5">TOTAL EJECUTADO</th></tr>
          <tr><th style="width: 18px;">N°</th><th style="width: 130px;">ACTIVIDAD Y PROCESOS</th><th style="width: 95px;">RESULTADOS</th><th style="width: 30px;">META ANUAL</th><th>MEDIOS DE VERIFICACIÓN</th>
            <th style="width: 40px;">META <?php echo $h($per_corto); ?></th><th style="width: 40px;">EJEC. <?php echo $h($per_corto); ?></th><th style="width: 70px;">ESTADO</th><th style="width: 34px;">PUNTOS</th><th style="width: 105px;">OBSERVACIÓN</th></tr>
        </thead>
        <tbody>
        <?php foreach ($s['respuestas'] as $r) { $x = sup_poai_sumas($r); $mm = sup_csv($r['meta_meses']); $em = sup_csv($r['ejec_meses']); $varios = count($mm) > 1 && count($mm) <= 3; $ex = sup_poai_excluida($r); ?>
          <tr<?php echo $ex ? ' class="na"' : ''; ?>>
            <td class="n"><?php echo (int)$r['numero']; ?></td>
            <td><?php echo $h($r['variable']); ?></td>
            <td><?php echo $h((string)$r['resultado']); ?></td>
            <td class="n"><?php echo (int)$r['meta_anual']; ?></td>
            <td><?php echo nl2br($h($r['verificacion'])); ?></td>
            <td class="n"><?php echo $varios ? $h(implode(' / ', array_map('intval', $mm))) : $x['meta']; ?></td>
            <td class="n"><?php echo $varios ? $h(implode(' / ', array_map(function ($e) { return $e === null ? '—' : (int)$e; }, $em))) : ($x['sin_registro'] === count($em) && $em ? '—' : $x['ejec']); ?></td>
            <td class="est"><?php echo $r['estado_poai'] ? $h($SUP_ESTADOS_POAI[$r['estado_poai']][0]) : ''; ?></td>
            <td class="n"><?php echo $ex ? 'N/A' : ($r['puntaje'] !== null ? $h(sup_num($r['puntaje'])) . ' / ' . $h(sup_num($r['puntaje_max'])) : '/ ' . $h(sup_num($r['puntaje_max']))); ?></td>
            <td><?php echo nl2br($h((string)$r['observacion'])); ?></td>
          </tr>
        <?php } ?>
        </tbody>
        <tfoot>
          <tr><td colspan="8" style="text-align: right;">TOTAL (sin las actividades que no aplican al periodo)</td><td class="n"><?php echo $h(sup_num($res['puntaje'])); ?> / <?php echo $h(sup_num($res['max'])); ?></td><td></td></tr>
          <tr><td colspan="8" style="text-align: right;">PORCENTAJE DE CUMPLIMIENTO (%)</td><td colspan="2"><?php echo $res['pct'] !== null && !$res['faltan'] ? $h(sup_num($res['pct'])) . ' %' : 'Faltan actividades por calificar'; ?></td></tr>
          <tr><td colspan="8" style="text-align: right;">CATEGORÍA DE CALIFICACIÓN</td><td colspan="2"><?php echo $h($res['categoria'] ?: ''); ?></td></tr>
        </tfoot>
      </table>
      <div class="nota">META y EJEC. del periodo: cuando el periodo tiene 2 o 3 meses se muestra cada mes (mes1 / mes2). — = mes sin registro en el seguimiento del POAI. El puntaje de cada actividad es su ponderación en el POAI; «Cumplido parcialmente» recibe la parte proporcional a lo ejecutado.</div>
      <?php } else { ?>
      <table class="datos items">
        <thead><tr><th style="width: 22px;">N°</th><th style="width: 190px;">VARIABLE</th><th>ESCALA</th><th style="width: 46px;">PUNTAJE</th><th style="width: 52px;">PUNTAJE OBTENIDO</th><th style="width: 150px;">MEDIO DE VERIFICACIÓN / OBSERVACIÓN / COMPROMISO</th></tr></thead>
        <tbody>
        <?php foreach ($s['respuestas'] as $r) { ?>
          <tr>
            <td class="n"><?php echo (int)$r['numero']; ?></td>
            <td class="var"><?php echo nl2br($h($r['variable'])); ?></td>
            <td class="verif"><?php echo nl2br($h($r['verificacion'])); ?>
              <ul class="opc"><?php foreach ($r['ops'] as $o) { $sel = $r['puntaje'] !== null && abs((float)$r['puntaje'] - $o['p']) < 0.001; ?>
                <li<?php echo $sel ? ' class="sel"' : ''; ?>><?php echo $sel ? '☑' : '☐'; ?> <?php echo $h(sup_num($o['p'])); ?> <?php echo abs($o['p'] - 1) < 0.001 ? 'PUNTO' : 'PUNTOS'; ?> = <?php echo $h($o['t']); ?></li>
              <?php } ?></ul></td>
            <td class="n"><?php echo $h(sup_num($r['puntaje_max'])); ?></td>
            <td class="n obt"><?php echo $r['puntaje'] !== null ? $h(sup_num($r['puntaje'])) : ''; ?></td>
            <td><?php echo nl2br($h((string)$r['observacion'])); ?></td>
          </tr>
        <?php } ?>
        </tbody>
        <tfoot>
          <tr><td colspan="3" style="text-align: right;">TOTAL</td><td class="n"><?php echo $h(sup_num($res['max'])); ?></td><td class="n"><?php echo $h(sup_num($res['puntaje'])); ?></td><td></td></tr>
          <tr><td colspan="3" style="text-align: right;">PORCENTAJE DE CUMPLIMIENTO (%)</td><td colspan="3"><?php echo $res['pct'] !== null && !$res['faltan'] ? $h(sup_num($res['pct'])) . ' %' : 'Faltan variables por calificar'; ?></td></tr>
          <tr><td colspan="3" style="text-align: right;">CATEGORÍA DE CALIFICACIÓN</td><td colspan="3"><?php echo $h($res['categoria'] ?: ''); ?></td></tr>
        </tfoot>
      </table>
      <?php } ?>
    </td></tr>

    <?php if ($res['categoria']) { ?>
    <tr><td colspan="3">
      <table class="resultado"><tbody><tr>
        <td class="grande" style="width: 150px;"><?php echo $h(sup_num($res['pct'])); ?> pts<br><span style="font-size: 13px;"><?php echo $h($res['categoria']); ?></span></td>
        <td><b>Acción recomendada:</b> <?php echo $h($res['accion']); ?><br><b>Próxima supervisión:</b> <?php echo $h(sup_fecha_larga($res['proxima'])); ?></td>
      </tr></tbody></table>
    </td></tr>
    <?php } ?>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">OBSERVACIONES GENERALES Y COMPROMISOS</div></td></tr>
    <tr><td colspan="3"><div class="texto"><?php echo trim((string)$s['observaciones']) !== '' ? $h($s['observaciones']) : '—'; ?></div>
      <?php if ($s['conformidad_fecha']) { ?><div class="nota">La persona supervisada tomó conocimiento en el sistema el <?php echo $h(sup_fecha($s['conformidad_fecha'])); ?><?php echo $s['conformidad_comentario'] ? ': «' . $h($s['conformidad_comentario']) . '»' : '.'; ?></div><?php } ?>
      <?php if ($s['estado'] === 'ANULADA') { ?><div class="nota" style="color: #b8392d;"><b>ANULADA</b> el <?php echo $h(sup_fecha($s['fecha_anulacion'])); ?>: <?php echo $h($s['motivo_anulacion']); ?></div><?php } ?>
    </td></tr>

    <tr><td colspan="3">
      <table width="100%" style="margin-top: 8px;"><tr>
        <td class="firma" style="width: <?php echo floor(100 / ($n_sup + 2)); ?>%;">
          <?php if ($sello_sup !== '') { ?><img class="sello" src="../<?php echo $h($sello_sup); ?>" alt="Sello y firma"/><?php } ?>
          <div class="linea">FIRMA Y SELLO DEL SUPERVISADO<br><?php echo $h($s['nombre_supervisado']); ?></div>
        </td>
        <?php foreach ($s['supervisores'] as $i => $x) { ?>
        <td class="firma">
          <?php if ($sellos[$i] !== '') { ?><img class="sello" src="../<?php echo $h($sellos[$i]); ?>" alt="Sello y firma"/><?php } ?>
          <div class="linea">SUPERVISOR(A)<br><?php echo $h($x['nombre']); ?><?php echo $x['cargo'] !== '' ? '<br>' . $h($x['cargo']) : ''; ?></div>
        </td>
        <?php } ?>
        <td class="firma" style="width: 110px;">
          <?php if ($qr !== '') { ?><img src="<?php echo $h($qr); ?>" alt="Código QR de verificación"/><p style="margin: 2px 0;">Verificación MEDI-SAFCI</p>
          <?php } else { ?><p style="color: #858796;">El código QR de verificación<br>se genera al cerrarse</p><?php } ?>
        </td>
      </tr></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">ESCALA DE CUMPLIMIENTO</div></td></tr>
    <tr><td colspan="3">
      <table class="datos escala">
        <thead><tr><th>CATEGORÍA</th><th>ESCALA DE CUMPLIMIENTO</th><th>FRECUENCIA DE SUPERVISIÓN</th><th>ACCIÓN RECOMENDADA</th></tr></thead>
        <tbody>
        <?php foreach ($SUP_ESCALA as $i => $e) { $tope = $i > 0 ? $SUP_ESCALA[$i - 1][1] : null; ?>
          <tr<?php echo $res['categoria'] === $e[0] ? ' style="background: #eef2fb; font-weight: bold;"' : ''; ?>><td><?php echo $h($e[0]); ?></td>
            <td class="n"><?php echo $e[1] > 0 ? '≥ ' . $e[1] . ($tope ? ' y &lt; ' . $tope : '') . ' puntos' : '&lt; ' . $SUP_ESCALA[$i - 1][1] . ' puntos'; ?></td>
            <td class="n">Próxima supervisión: <?php echo $e[2] === 12 ? '1 año' : $e[2] . ' meses'; ?></td><td><?php echo $h($e[3]); ?></td></tr>
        <?php } ?>
        </tbody>
      </table>
    </td></tr>
    <tr><td colspan="3" class="pie-doc">PROGRAMA NACIONAL DE TELESALUD · MINISTERIO DE SALUD Y DEPORTES · Registrado por <?php echo $h(mb_strtoupper((string)$s['registrador'])); ?><?php echo $s['fecha_cierre'] ? ' · Cerrada el ' . $h(date('d/m/Y H:i', strtotime($s['fecha_cierre']))) : ''; ?> · Impreso el <?php echo date('d/m/Y H:i'); ?></td></tr>
  </tbody>
</table>
</div>

<!-- descarga en PDF: se genera a partir de esta misma página (hoja carta vertical) -->
<script src="../js/modules/html2canvas.min.js"></script>
<script src="../js/modules/jspdf.umd.min.js"></script>
<script>
// Alturas donde se puede cortar la hoja sin partir ninguna fila (mismo criterio que imprime_poai.php)
function cortesPermitidos(formulario) {
  var base = formulario.getBoundingClientRect().top, filas = formulario.querySelectorAll('tr'), celdas = [], cortes = [];
  for (var i = 0; i < filas.length; i++) {
    var fila = filas[i];
    if (!fila.classList.contains('barra-titulo')) cortes.push(fila.getBoundingClientRect().bottom - base);
    for (var j = 0; j < fila.cells.length; j++) {
      if (fila.cells[j].querySelector('table')) continue;
      var r = fila.cells[j].getBoundingClientRect();
      celdas.push([r.top - base, r.bottom - base]);
    }
  }
  return cortes.filter(function (y) { return !celdas.some(function (c) { return c[0] < y - 1 && c[1] > y + 1; }); });
}
function descargarPDF() {
  var boton = document.getElementById('btn_descargar_pdf');
  if (boton.classList.contains('ocupado')) { return; }
  boton.textContent = 'DESCARGANDO PDF... (puede demorar unos segundos)';
  boton.classList.add('ocupado');
  var bloque = document.getElementById('cont-sup'), medida = document.getElementById('hoja_sup');
  var escala = 2.5, margen = 6, anchoUtil = 215.9 - 2 * margen, altoUtil = 279.4 - 2 * margen, cortes = cortesPermitidos(medida);
  var pdf = new jspdf.jsPDF({ unit: 'mm', format: 'letter', orientation: 'portrait' });
  html2canvas(bloque, { scale: escala, useCORS: true, backgroundColor: '#ffffff' }).then(function (canvas) {
    var anchoPx = bloque.getBoundingClientRect().width, altoTotal = canvas.height / escala, altoHojaPx = altoUtil * anchoPx / anchoUtil, inicio = 0, primera = true;
    while (inicio < altoTotal - 1) {
      var fin = Math.min(inicio + altoHojaPx, altoTotal);
      if (fin < altoTotal) { var v = cortes.filter(function (y) { return y > inicio + 20 && y <= fin; }); if (v.length) fin = v[v.length - 1]; }
      var trozo = document.createElement('canvas');
      trozo.width = canvas.width; trozo.height = Math.round((fin - inicio) * escala);
      var ctx = trozo.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, trozo.width, trozo.height);
      ctx.drawImage(canvas, 0, Math.round(inicio * escala), canvas.width, trozo.height, 0, 0, canvas.width, trozo.height);
      if (!primera) pdf.addPage('letter', 'portrait');
      pdf.addImage(trozo, 'PNG', margen, margen, anchoUtil, (fin - inicio) * anchoUtil / anchoPx, undefined, 'FAST');
      primera = false; inicio = fin;
    }
    pdf.save(<?php echo json_encode($nombre_pdf . '.pdf'); ?>);
  }).catch(function (e) { alert('No se pudo generar el PDF: ' + e); })
    .then(function () { boton.classList.remove('ocupado'); boton.textContent = 'DESCARGAR EN PDF'; });
}
</script>
</body>
</html>
