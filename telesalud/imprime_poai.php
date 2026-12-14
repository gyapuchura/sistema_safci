<?php
include("../cabf.php");
include("../inc.config.php");
include("inc_poai.php");

// =========================================================================
// TELEGERENCIA · documento imprimible del POAI (mismo modelo que imprime_teleeducacion.php)
//   Hoja carta vertical (secciones I a VI) + anexo del cronograma en hoja horizontal.
//   Mientras no está APROBADO lleva la marca de agua con su estado y no tiene QR.
// =========================================================================
date_default_timezone_set('America/La_Paz');
$idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$p = poai_disponible($link) ? poai_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0) : null;
if (!$p || !poai_permisos($link, $p, $idusuario_ss)['ver']) {
    http_response_code(404);
    echo '<!doctype html><html lang="es" translate="no"><head><meta charset="UTF-8"><meta name="google" content="notranslate"><title>POAI</title></head><body style="font-family: Arial; text-align: center; padding: 60px;">'
        . '<p style="font-size: 16px;">POAI NO DISPONIBLE</p><p style="font-size: 12px;">El POAI no existe o no tiene permiso para verlo.</p></body></html>';
    exit;
}
$h = 'poai_h';
$fl = function ($f) {
    static $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $x = strtotime((string)$f); return $x ? (int)date('j', $x) . ' de ' . $meses[(int)date('n', $x)] . ' de ' . date('Y', $x) : '';
};
$dec = function ($n) { return number_format($n, 1, ',', '.'); };
$es_coord = poai_es_coordinacion($link, $p['idnivel_telesalud']);
// Técnico Coordinación Nacional: documento con la estructura del modelo POAI NACIONAL
$es_tec = poai_es_tecnico($link, $p['idnivel_telesalud']);
$aprobado = $p['estado'] === 'APROBADO';
$pesos = poai_pesos($p['pesos']);
// OTRAS ACTIVIDADES siempre al final (como en el formulario)
usort($pesos, function ($x, $y) { return ($x['c'] === 'OTRAS ACTIVIDADES') - ($y['c'] === 'OTRAS ACTIVIDADES'); });
$vac = poai_vacaciones($p['vacaciones']);
$titulo = poai_titulo_doc($p);
$codigo_txt = $p['codigo'] ? $p['codigo'] : 'BORRADOR — SIN CÓDIGO';

// Actividades por componente y su % sobre el 100 % general:
//   % del componente × ponderación / 100; si ninguna actividad del componente tiene ponderación, partes iguales
$por_comp = array_fill_keys(array_column($pesos, 'c'), []);
foreach ($p['actividades'] as $a) { $c = isset($por_comp[$a['componente']]) ? $a['componente'] : ($pesos ? $pesos[0]['c'] : ''); $por_comp[$c][] = $a; }
$sobre_total = function ($comp_p, $a, $lista) {
    $con = array_filter($lista, function ($x) { return $x['ponderacion'] !== null; });
    if ($a['ponderacion'] !== null) { return $comp_p * (int)$a['ponderacion'] / 100; }
    if (!$con && count($lista)) { return $comp_p / count($lista); }
    return null;
};

// Sello del servidor público (no es obligatorio): el vigente cuando envió el POAI; si aún no lo envió, el actual
$sello = sello_vigente($link, 'PERSONAL', $p['idusuario'], (string)$p['fecha_envio']);
if ($sello !== '') { $sello = '../' . $sello; }

// QR de verificación: solo del POAI aprobado
$qr = '';
if ($aprobado) {
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR;
    if ((is_dir($dir) || @mkdir($dir)) && is_writable($dir)) {
        include_once "../implementacion_safci/phpqrcode.php";
        $dato_qr = POAI_URL_VERIFICA . $p['token'];
        $archivo = 'poai_' . md5($dato_qr) . '.png';
        if (!is_file($dir . $archivo)) { QRcode::png($dato_qr, $dir . $archivo, 'M', 2, 2); }
        $qr = 'temp/' . $archivo;
    }
}
$lista = function ($texto) use ($h) {
    $l = poai_lineas($texto);
    if (!$l) { return '—'; }
    if (count($l) === 1) { return $h($l[0]); }
    return '<ul>' . implode('', array_map(function ($x) use ($h) { return '<li>' . $h($x) . '</li>'; }, $l)) . '</ul>';
};
$nombre_pdf = 'POAI_' . preg_replace('/[^A-Za-z0-9_-]/', '-', $p['codigo'] ? $p['codigo'] : 'borrador-' . $p['idpoai']);
?>
<!doctype html>
<html lang="es" translate="no">
<head>
<meta charset="UTF-8">
<meta name="google" content="notranslate">
<title>POAI - <?php echo $h($codigo_txt); ?></title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #222; }
  .hoja { border-collapse: collapse; position: relative; }
  .hoja td { font-family: Arial; font-size: 11.5px; vertical-align: top; }
  .titulo-doc { text-align: center; font-size: 14px; }
  .titulo-doc .nombre { font-size: 16px; font-weight: bold; letter-spacing: .4px; margin: 4px 0 2px; }
  .titulo-doc .sub { font-size: 12.5px; font-weight: bold; color: #224abe; }
  .titulo-doc .codigo { display: inline-block; margin: 5px 0 2px; padding: 3px 12px; border: 1px solid #4e73df; border-radius: 12px; font-size: 12.5px; color: #224abe; font-weight: bold; }
  .estado { display: inline-block; margin-top: 3px; padding: 2px 12px; border-radius: 10px; font-size: 10.5px; font-weight: bold; color: #fff; background: <?php echo $aprobado ? '#1cc88a' : '#858796'; ?>; }
  .barra-titulo td { padding-top: 10px; }
  .seccion { background: #4e73df; color: #fff; text-align: left; font-size: 12px !important; font-weight: bold; letter-spacing: .5px; padding: 5px 8px; border-radius: 3px; }
  .subseccion { font-weight: bold; color: #224abe; font-size: 12px; margin: 8px 0 2px; }
  .datos { width: 100%; border-collapse: collapse; margin: 4px 0 0; }
  .datos td, .datos th { border: 1px solid #b7c3dd; padding: 4px 6px; font-family: Arial; font-size: 11px; vertical-align: top; }
  .datos .etq { background: #f3f6fd; color: #3a3b45; width: 160px; font-weight: bold; }
  .datos th { background: rgba(78, 115, 223, .14); text-align: center; font-weight: bold; }
  .datos .comp td { background: #f8f9fc; font-weight: bold; color: #224abe; }
  .datos .n { text-align: center; white-space: nowrap; }
  .datos tfoot td { font-weight: bold; background: #f3f6fd; border-top: 2px solid #4e73df; }
  .datos ul, .texto ul { margin: 0; padding-left: 16px; }
  .texto { font-size: 11.5px; line-height: 1.45; text-align: justify; margin: 4px 2px; }
  .nota { font-size: 10px; color: #5a5c69; margin: 3px 2px 0; }
  .firma { text-align: center; font-size: 9.5px; font-family: Arial; vertical-align: bottom !important; height: 120px; }
  .firma .linea { border-top: 1px solid #222; margin: 0 14px; padding-top: 4px; }
  .firma img.sello { max-width: 150px; max-height: 85px; display: block; margin: 0 auto 2px; }
  .pie-doc { text-align: center; font-size: 9px; color: #858796; }
  .marca-agua { position: absolute; left: 0; right: 0; top: 340px; text-align: center; font-size: 92px; font-weight: bold; color: rgba(133, 135, 150, .13); transform: rotate(-30deg); pointer-events: none; letter-spacing: 6px; z-index: 0; }
  .crono th, .crono td { font-size: 10px; padding: 3px 4px; }
  .crono .vac { background: repeating-linear-gradient(135deg, #fdf1cf 0 5px, #ffffff 5px 10px); color: #8a6100; }
  .botones { text-align: center; font-size: 12px; margin: 6px 0; }
  .datos .num-l { width: 18px; text-align: right; color: #224abe; font-weight: bold; }
  .escala-tec td { background: #eef2fb; font-weight: bold; font-size: 10.5px; }
  .crono .trim { background: rgba(78, 115, 223, .22); }
  @page { size: letter portrait; margin: 6mm; }
  @page anexo { size: letter landscape; margin: 6mm; }
  .anexo { page: anexo; break-before: page; page-break-before: always; }
  .botones a.ocupado { color: #858796; pointer-events: none; text-decoration: none; }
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
<?php // Solo en pantalla, para quien revisa: textos del cargo que la persona adaptó (no sale en el PDF)
$tx_mod = (int)$p['idusuario'] !== $idusuario_ss && $p['estado'] !== 'BORRADOR' ? poai_textos_modificados($link, $p) : [];
if ($tx_mod) { ?><div class="no-print" style="width: 700px; margin: 0 auto 10px; padding: 8px 12px; border: 1px solid #f0c36d; background: #fff8e6; color: #7a4b00; font: 12px Arial; border-radius: 6px;">&#9998; <b>Modificado por el médico:</b> <?php echo $h(implode(', ', $tx_mod)); ?> (distinto del texto sugerido para su nivel). Revíselo antes de aprobar.</div><?php } ?>

<div style="position: relative; width: 700px; margin: 0 auto;" id="cont-poai">
<?php if (!$aprobado) { ?><div class="marca-agua"><?php echo $h($p['estado'] === 'ANULADO' ? 'ANULADO' : ($p['estado'] === 'BORRADOR' ? 'BORRADOR' : 'NO APROBADO')); ?></div><?php } ?>
<table width="700" border="0" align="center" class="hoja" id="hoja_poai">
  <tbody>
    <tr>
      <td width="190"><img src="../implementacion_safci/mds_logo.jpg" width="190" height="84" alt=""/></td>
      <td width="390" class="titulo-doc">
        <div class="nombre">PROGRAMACIÓN OPERATIVA ANUAL INDIVIDUAL</div>
        <div class="sub"><?php echo $es_tec ? 'PROGRAMA NACIONAL DE TELESALUD · ' . $h($titulo) : $h($titulo); ?> · GESTIÓN <?php echo (int)$p['gestion']; ?></div>
        <div class="codigo">CÓDIGO : <?php echo $h($codigo_txt); ?></div><br>
        <span class="estado"><?php echo $h($POAI_ESTADOS[$p['estado']][0]); ?></span>
      </td>
      <td width="120" style="text-align: center"><img src="../img/logo_telesalud.png" width="84" height="84" alt=""/></td>
    </tr>

<?php if ($es_tec) { $n_f = 0; $n_a = 0; ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">I. IDENTIFICACIÓN</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">1.1. UNIDAD ORGANIZACIONAL</td><td colspan="3"><?php echo $h($p['lugar_trabajo']); ?></td></tr>
        <tr><td class="etq">1.2. NOMBRE DEL COMPONENTE / ÁREA</td><td colspan="3"><?php echo $h((string)$p['componente_area']); ?></td></tr>
        <tr><td class="etq">1.3. NOMBRE COMPLETO</td><td colspan="3"><b><?php echo $h($p['nombre_ocupante']); ?></b></td></tr>
        <tr><td class="etq">1.4. TÍTULO DEL CARGO</td><td colspan="3"><?php echo $h($p['titulo_cargo']); ?></td></tr>
        <tr><td class="etq">1.5. NÚMERO DE ÍTEM</td><td><?php echo $h($p['item']); ?></td><td class="etq">CÓDIGO</td><td><?php echo $h($p['codigo_funcionario'] !== '' ? $p['codigo_funcionario'] : '—'); ?></td></tr>
        <tr><td class="etq">1.6. CATEGORÍA</td><td colspan="3"><?php echo $h($p['categoria']); ?></td></tr>
        <tr><td class="etq">1.7. NOMBRE INMEDIATO SUPERIOR</td><td colspan="3"><?php echo $h((string)$p['nombre_superior']); ?></td></tr>
        <tr><td class="etq">1.8. PUESTO INMEDIATO SUPERIOR</td><td colspan="3"><?php echo $h($p['inmediato_superior']); ?></td></tr>
        <tr><td class="etq">1.9. EJERCE SUPERVISIÓN DIRECTA (DESCRIPTIVO)</td><td colspan="3"><?php echo poai_lineas($p['supervision_descriptivo']) ? $lista($p['supervision_descriptivo']) : 'No corresponde'; ?></td></tr>
        <tr><th colspan="4" style="text-align: left;">1.10. RELACIONES DE COMUNICACIÓN Y COORDINACIÓN</th></tr>
        <tr><th colspan="2">RELACIONES INTERNAS</th><th colspan="2">RELACIONES EXTERNAS</th></tr>
        <tr><td colspan="2"><?php echo $lista($p['relaciones_intra']); ?></td><td colspan="2"><?php echo $lista($p['relaciones_inter']); ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">II. CARACTERÍSTICAS DEL CARGO</div></td></tr>
    <tr><td colspan="3">
      <div class="subseccion">2.1. Razón del cargo, descripción breve</div><div class="texto"><?php echo $lista($p['razon_ser']); ?></div>
      <div class="subseccion">2.2. Disposiciones legales a las que está sujeto el cumplimiento de las funciones</div><div class="texto"><?php echo $lista($p['disposiciones']); ?></div>
    </td></tr>
    <tr><td colspan="3">
      <div class="subseccion">2.3. Funciones y resultados</div>
      <table class="datos">
        <thead><tr><th colspan="2">FUNCIÓN</th><th>RESULTADO</th><th>FUENTE DE VERIFICACIÓN</th><th>PONDERACIÓN %</th></tr></thead>
        <tbody>
        <?php $suma_f = 0; foreach ($p['funciones'] as $a) { $suma_f += (int)$a['ponderacion']; ?>
          <tr><td class="num-l"><?php echo ++$n_f; ?>.</td><td><?php echo $h($a['actividad']); ?></td><td><?php echo $h((string)$a['resultado']); ?></td><td><?php echo $h($a['fuente']); ?></td>
            <td class="n"><?php echo $a['ponderacion'] === null ? '—' : (int)$a['ponderacion'] . ' %'; ?></td></tr>
        <?php } ?>
        <?php if (!$p['funciones']) { ?><tr><td colspan="5">—</td></tr><?php } ?>
        </tbody>
        <tfoot><tr><td colspan="4">TOTAL</td><td class="n"><?php echo $suma_f; ?> %</td></tr></tfoot>
      </table>
    </td></tr>
    <tr><td colspan="3">
      <div class="subseccion">2.4. Procesos y actividades</div>
      <table class="datos">
        <thead><tr><th colspan="2">PROCESOS Y ACTIVIDADES</th><th>RESULTADOS</th><th>FUENTE DE VERIFICACIÓN</th><th>PONDERACIÓN %</th></tr></thead>
        <tbody>
        <?php $suma_a = 0; foreach ($pesos as $c) { foreach ($por_comp[$c['c']] as $a) { $suma_a += (int)$a['ponderacion']; ?>
          <tr><td class="num-l"><?php echo ++$n_a; ?>.</td><td><?php echo $h($a['actividad']); ?></td><td><?php echo $h((string)$a['resultado']); ?></td><td><?php echo $h($a['fuente']); ?></td>
            <td class="n"><?php echo $a['ponderacion'] === null ? '—' : (int)$a['ponderacion'] . ' %'; ?></td></tr>
        <?php } } ?>
        </tbody>
        <tfoot><tr><td colspan="4">TOTAL</td><td class="n"><?php echo $suma_a; ?> %</td></tr>
          <tr class="escala-tec"><td colspan="5"><?php echo $h($POAI_ESCALA_TECNICO); ?></td></tr></tfoot>
      </table>
      <div class="nota">La meta y el cronograma mensual de cada proceso se presentan en el anexo.</div>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">III. DIFICULTADES Y OPORTUNIDADES</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">3.1. DIFICULTADES</td><td><?php echo $lista($p['dificultades']); ?></td></tr>
        <tr><td class="etq">3.2. OPORTUNIDADES</td><td><?php echo $lista($p['oportunidades']); ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">IV. REQUISITOS PARA OPTAR EL CARGO</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">4.1. FORMACIÓN ACADÉMICA</td><td><?php echo $lista($p['formacion']); ?><?php if (trim((string)$p['formacion_nota']) !== '') { ?><div class="nota"><?php echo nl2br($h($p['formacion_nota'])); ?></div><?php } ?></td></tr>
        <tr><td class="etq">4.2. EXPERIENCIA NECESARIA PARA OCUPAR EL CARGO</td><td><?php echo $lista($p['experiencia']); ?><?php if (trim((string)$p['experiencia_nota']) !== '') { ?><div class="nota"><?php echo nl2br($h($p['experiencia_nota'])); ?></div><?php } ?></td></tr>
        <tr><td class="etq">4.3. CUALIDADES</td><td><?php echo $lista($p['cualidades']); ?></td></tr>
        <?php if (poai_lineas($p['otros_requisitos'])) { ?><tr><td class="etq">OTROS REQUISITOS</td><td><?php echo $lista($p['otros_requisitos']); ?></td></tr><?php } ?>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">V. COMPROMISO</div></td></tr>
    <tr><td colspan="3">
      <div class="texto">En señal de conformidad, suscriben la presente PROGRAMACIÓN OPERATIVA ANUAL INDIVIDUAL (POAI) de la gestión <?php echo (int)$p['gestion']; ?>, el Servidor Público y el Jefe Superior Jerárquico.</div>
      <table class="datos"><tbody>
        <tr><td class="etq">FECHA DE ELABORACIÓN</td><td><?php echo $h($p['fecha_envio'] ? $fl($p['fecha_envio']) : $fl($p['fecha_creacion']) . ' (borrador)'); ?></td>
            <td class="etq">FECHA DE APROBACIÓN</td><td><?php echo $h($p['fecha_aprobacion'] ? $fl($p['fecha_aprobacion']) : '—'); ?></td></tr>
        <tr><td class="etq">INICIO DE EJECUCIÓN</td><td><?php echo $h($fl($p['fecha_inicio_ejecucion'])); ?></td>
            <td class="etq">APROBADO POR</td><td><?php echo $h($p['fecha_aprobacion'] && $p['aprobador'] ? mb_strtoupper($p['aprobador']) : '—'); ?></td></tr>
      </tbody></table>
    </td></tr>
<?php } else { ?>
    <tr class="barra-titulo"><td colspan="3"><div class="seccion">I. IDENTIFICACIÓN DEL PUESTO</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">NOMBRE DEL OCUPANTE</td><td colspan="3"><b><?php echo $h($p['nombre_ocupante']); ?></b></td></tr>
        <tr><td class="etq">TÍTULO DEL CARGO</td><td colspan="3"><?php echo $h($p['titulo_cargo']); ?></td></tr>
        <tr><td class="etq">LUGAR DE TRABAJO</td><td colspan="3"><?php echo $h($p['lugar_trabajo']); ?></td></tr>
        <tr><td class="etq">CÓDIGO</td><td><?php echo $h($p['codigo_funcionario']); ?></td><td class="etq">ÍTEM</td><td><?php echo $h($p['item']); ?></td></tr>
        <tr><td class="etq">CATEGORÍA</td><td><?php echo $h($p['categoria']); ?></td><td class="etq">NIVEL DE ATENCIÓN</td><td><?php echo $h($p['nivel_atencion']); ?></td></tr>
        <tr><td class="etq">INMEDIATO SUPERIOR</td><td colspan="3"><?php echo $h($p['inmediato_superior']); ?></td></tr>
        <?php if ($es_coord) { ?>
        <tr><td class="etq">SUPERVISIÓN DIRECTA</td><td colspan="3">Tele 3: <?php echo (int)$p['sup_tele3']; ?> · Tele 2: <?php echo (int)$p['sup_tele2']; ?> · Tele 1: <?php echo (int)$p['sup_tele1']; ?></td></tr>
        <?php } ?>
        <tr><td class="etq">RELACIONES INTRAINSTITUCIONALES</td><td colspan="3"><?php echo $lista($p['relaciones_intra']); ?></td></tr>
        <tr><td class="etq">RELACIONES INTERINSTITUCIONALES</td><td colspan="3"><?php echo $lista($p['relaciones_inter']); ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">II. RAZÓN DE SER DEL PUESTO, DISPOSICIONES Y FUNCIONES</div></td></tr>
    <tr><td colspan="3">
      <div class="subseccion">2.1 Razón de ser del puesto</div><div class="texto"><?php echo $lista($p['razon_ser']); ?></div>
      <div class="subseccion">2.2 Disposiciones legales</div><div class="texto"><?php echo $lista($p['disposiciones']); ?></div>
      <div class="subseccion">2.3 Funciones generales</div><div class="texto"><?php echo $lista($p['funciones_generales']); ?></div>
      <?php if (poai_lineas($p['funciones_especificas'])) { ?><div class="subseccion">2.4 Funciones específicas</div><div class="texto"><?php echo $lista($p['funciones_especificas']); ?></div><?php } ?>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">III. RESULTADOS</div></td></tr>
    <tr><td colspan="3">
      <div class="subseccion">3.1 Componentes, peso y ponderación de las actividades</div>
      <table class="datos">
        <thead><tr><th>COMPONENTE / ACTIVIDAD</th><th>PESO EN LA NOTA</th><th>TIPO</th><th>PONDERACIÓN<br>(SUMA 100 POR COMPONENTE)</th><th>% SOBRE EL 100 %</th></tr></thead>
        <tbody>
        <?php $suma_t = 0; $suma_st = 0; foreach ($pesos as $c) { $suma_t += $c['p']; $acts = $por_comp[$c['c']];
            $pond_c = 0; $con_pond = false; foreach ($acts as $x) { if ($x['ponderacion'] !== null) { $con_pond = true; $pond_c += (int)$x['ponderacion']; } } ?>
          <tr class="comp"><td><?php echo $h($c['c']); ?></td><td class="n"><?php echo (int)$c['p']; ?> %</td><td class="n"><?php echo $c['t'] === 'C' ? 'Continuo' : 'Específico'; ?></td><td class="n"><?php echo $acts ? ($con_pond ? $pond_c : 100) . ' %' : ''; ?></td><td class="n"><?php echo (int)$c['p']; ?> %</td></tr>
          <?php foreach ($acts as $a) { $st = $sobre_total($c['p'], $a, $acts); $suma_st += (float)$st; ?>
          <tr><td style="padding-left: 16px;"><?php echo $h($a['actividad']); ?></td><td></td><td></td>
            <td class="n"><?php echo $a['ponderacion'] === null ? '—' : (int)$a['ponderacion'] . ' %'; ?></td>
            <td class="n"><?php echo $st === null ? '—' : $dec($st) . ' %'; ?></td></tr>
          <?php } ?>
        <?php } ?>
        </tbody>
        <tfoot><tr><td>TOTAL</td><td class="n"><?php echo $suma_t; ?> %</td><td colspan="2"></td><td class="n"><?php echo $dec($suma_st); ?> %</td></tr></tfoot>
      </table>

      <?php if ($p['prioritarios']) { ?>
      <div class="subseccion">3.1.1 Metas de grupos prioritarios<?php echo $p['poblacion'] ? ' (población: ' . number_format((int)$p['poblacion'], 0, ',', '.') . ')' : ''; ?></div>
      <?php if ($p['prioritarios_nota']) { ?><div class="nota"><?php echo nl2br($h($p['prioritarios_nota'])); ?></div><?php } ?>
      <table class="datos">
        <thead><tr><th>GRUPO PRIORITARIO</th><th>META ANUAL</th><th>FUENTE DE VERIFICACIÓN</th></tr></thead>
        <tbody>
        <?php foreach ($p['prioritarios'] as $a) { ?>
          <tr><td><?php echo $h($a['actividad']); ?></td><td class="n"><?php echo $h(poai_texto_meta($a)); ?></td><td><?php echo $h($a['fuente'] !== '' ? $a['fuente'] : 'Plataforma de Telesalud'); ?></td></tr>
        <?php } ?>
        </tbody>
      </table>
      <?php } ?>

      <?php if ($p['meta_reconsultas'] !== null) { ?>
      <div class="subseccion">3.2 Reconsultas</div>
      <div class="texto">Meta: <b><?php echo (int)$p['meta_reconsultas']; ?> %</b> de las atenciones corresponden a reconsultas (atenciones repetidas).</div>
      <?php } ?>

      <div class="subseccion">3.3 Procesos: periodicidad, meta y fuente de verificación</div>
      <table class="datos">
        <thead><tr><th>ACTIVIDAD</th><th>PERIODICIDAD</th><th>META</th><th>FUENTE DE VERIFICACIÓN</th></tr></thead>
        <tbody>
        <?php foreach ($pesos as $c) { if (!$por_comp[$c['c']]) { continue; } ?>
          <tr class="comp"><td colspan="4"><?php echo $h($c['c']); ?></td></tr>
          <?php foreach ($por_comp[$c['c']] as $a) { ?>
          <tr><td><?php echo $h($a['actividad']); ?></td><td class="n"><?php echo $h($POAI_PERIODOS[$a['periodicidad']]); ?></td>
            <td class="n"><?php echo $h(poai_texto_meta($a)); ?></td><td><?php echo $h(trim((string)$a['fuente']) !== '' ? $a['fuente'] : ($a['indicador'] !== '' ? 'Plataforma de Telesalud' : '')); ?></td></tr>
          <?php } ?>
        <?php } ?>
        </tbody>
      </table>
      <div class="nota">El cronograma mensual de las metas se presenta en el anexo.</div>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">IV. DIFICULTADES Y OPORTUNIDADES</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">DIFICULTADES</td><td><?php echo $lista($p['dificultades']); ?></td></tr>
        <tr><td class="etq">OPORTUNIDADES</td><td><?php echo $lista($p['oportunidades']); ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">V. REQUISITOS DEL PUESTO Y CUALIDADES</div></td></tr>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">FORMACIÓN</td><td><?php echo $lista($p['formacion']); ?><?php if (trim((string)$p['formacion_nota']) !== '') { ?><div class="nota"><?php echo nl2br($h($p['formacion_nota'])); ?></div><?php } ?></td></tr>
        <tr><td class="etq">EXPERIENCIA</td><td><?php echo $lista($p['experiencia']); ?><?php if (trim((string)$p['experiencia_nota']) !== '') { ?><div class="nota"><?php echo nl2br($h($p['experiencia_nota'])); ?></div><?php } ?></td></tr>
        <tr><td class="etq">CUALIDADES</td><td><?php echo $lista($p['cualidades']); ?></td></tr>
        <tr><td class="etq">OTROS REQUISITOS</td><td><?php echo $lista($p['otros_requisitos']); ?></td></tr>
      </tbody></table>
    </td></tr>

    <tr class="barra-titulo"><td colspan="3"><div class="seccion">VI. COMPROMISO</div></td></tr>
    <tr><td colspan="3">
      <div class="texto">Yo, <b><?php echo $h($p['nombre_ocupante']); ?></b>, me comprometo a cumplir los resultados programados en la presente Programación Operativa Anual Individual de la gestión <?php echo (int)$p['gestion']; ?>.</div>
      <table class="datos"><tbody>
        <tr><td class="etq">FECHA DE ELABORACIÓN</td><td><?php echo $h($p['fecha_envio'] ? $fl($p['fecha_envio']) : $fl($p['fecha_creacion']) . ' (borrador)'); ?></td>
            <td class="etq">FECHA DE APROBACIÓN</td><td><?php echo $h($p['fecha_aprobacion'] ? $fl($p['fecha_aprobacion']) : '—'); ?></td></tr>
        <tr><td class="etq">INICIO DE EJECUCIÓN</td><td><?php echo $h($fl($p['fecha_inicio_ejecucion'])); ?></td>
            <td class="etq">APROBADO POR</td><td><?php echo $h($p['fecha_aprobacion'] && $p['aprobador'] ? mb_strtoupper($p['aprobador']) : '—'); ?></td></tr>
      </tbody></table>
    </td></tr>

<?php } ?>
    <tr>
      <td class="firma">
        <?php if ($sello !== '') { ?><img class="sello" src="<?php echo $h($sello); ?>" alt="Sello y firma"/><?php } ?>
        <div class="linea">SERVIDOR PÚBLICO<br><?php echo $h($p['nombre_ocupante']); ?></div>
      </td>
      <td class="firma">
        <table width="100%"><tr>
          <td class="firma" style="height: auto;"><div class="linea"><?php if ($es_tec) { ?>JEFE SUPERIOR JERÁRQUICO<br><?php echo $h(mb_strtoupper(trim((string)$p['nombre_superior']))); ?><br><?php echo $h(mb_strtoupper($p['inmediato_superior'])); ?><?php } else { ?>JEFE INMEDIATO SUPERIOR<br><?php echo $h(mb_strtoupper($p['inmediato_superior'])); ?><?php } ?></div></td>
          <?php if ($es_coord) { ?><td class="firma" style="height: auto;"><div class="linea">JEFE SUPERIOR JERÁRQUICO</div></td><?php } ?>
        </tr></table>
      </td>
      <td class="firma">
        <?php if ($qr !== '') { ?><img src="<?php echo $h($qr); ?>" alt="Código QR de verificación"/><p style="margin: 2px 0;">Verificación MEDI-SAFCI</p>
        <?php } else { ?><p style="color: #858796;">El código QR de verificación<br>se genera al aprobarse</p><?php } ?>
      </td>
    </tr>
    <tr><td colspan="3" class="pie-doc">PROGRAMA NACIONAL DE TELESALUD · MINISTERIO DE SALUD Y DEPORTES · Impreso el <?php echo date('d/m/Y H:i'); ?></td></tr>
  </tbody>
</table>
</div>

<!-- ===================== ANEXO: CRONOGRAMA (hoja horizontal) ===================== -->
<div class="anexo" style="position: relative; width: 960px; margin: 24px auto 0;" id="cont-anexo">
<?php if (!$aprobado) { ?><div class="marca-agua" style="top: 220px;"><?php echo $h($p['estado'] === 'ANULADO' ? 'ANULADO' : ($p['estado'] === 'BORRADOR' ? 'BORRADOR' : 'NO APROBADO')); ?></div><?php } ?>
<table width="960" border="0" align="center" class="hoja" id="hoja_anexo">
  <tbody>
    <tr>
      <td width="200"><img src="../implementacion_safci/mds_logo.jpg" width="170" height="75" alt=""/></td>
      <td class="titulo-doc"><div class="nombre"><?php echo $es_tec ? 'ANEXO · CRONOGRAMA DE ACTIVIDADES' : 'ANEXO · CRONOGRAMA DE METAS'; ?> <?php echo (int)$p['gestion']; ?></div>
        <div class="sub"><?php echo $h($p['nombre_ocupante']); ?> · <?php echo $h($codigo_txt); ?></div></td>
      <td width="120" style="text-align: center"><img src="../img/logo_telesalud.png" width="75" height="75" alt=""/></td>
    </tr>
<?php if ($es_tec) { $n_a = 0; $trims = ['1er Trim', '2do Trim', '3er Trim', '4to Trim']; ?>
    <tr><td colspan="3">
      <table class="datos"><tbody>
        <tr><td class="etq">UNIDAD ORGANIZACIONAL</td><td><?php echo $h($p['lugar_trabajo']); ?></td></tr>
        <tr><td class="etq">NOMBRE COMPLETO</td><td><?php echo $h($p['nombre_ocupante']); ?></td></tr>
        <tr><td class="etq">NOMBRE DEL COMPONENTE / ÁREA</td><td><?php echo $h((string)$p['componente_area']); ?></td></tr>
      </tbody></table>
    </td></tr>
    <tr><td colspan="3">
      <table class="datos crono">
        <thead>
          <tr><th rowspan="2" colspan="2">ACTIVIDAD Y PROCESOS</th><th rowspan="2">RESULTADOS</th><th rowspan="2">META</th><th rowspan="2">MEDIOS DE VERIFICACIÓN</th>
            <?php foreach ($trims as $t) { ?><th colspan="3" class="trim"><?php echo $t; ?></th><?php } ?><th rowspan="2">TOTAL</th></tr>
          <tr><?php foreach ($POAI_MESES as $m => $t) { ?><th><?php echo $t; ?></th><?php } ?></tr>
        </thead>
        <tbody>
        <?php foreach ($pesos as $c) { foreach ($por_comp[$c['c']] as $a) { ?>
          <tr><td class="num-l"><?php echo ++$n_a; ?>.</td><td><?php echo $h($a['actividad']); ?></td><td><?php echo $h((string)$a['resultado']); ?></td>
            <td class="n"><b><?php echo (int)$a['meta_anual']; ?></b></td><td><?php echo $h($a['fuente']); ?></td>
            <?php for ($m = 1; $m <= 12; $m++) { $v = (int)$a[sprintf('meta_%02d', $m)]; $es_v = !empty($a['dividir_11']) && in_array($m, $vac, true); if ($es_v) { $hay_v = true; } ?>
              <td class="n<?php echo $es_v ? ' vac' : ''; ?>"><?php echo $es_v && !$v ? 'V' : ($v ?: ''); ?></td>
            <?php } ?>
            <td class="n"><b><?php echo (int)$a['meta_anual']; ?></b></td></tr>
        <?php } } ?>
        </tbody>
      </table>
      <?php foreach (poai_lineas($p['notas_cronograma']) as $l) { ?><div class="nota"><?php echo $h($l); ?></div><?php } ?>
      <?php if (!empty($hay_v)) { ?><div class="nota">V = mes de vacación.</div><?php } ?>
    </td></tr>
<?php } else { ?>
    <tr><td colspan="3">
      <table class="datos crono">
        <thead><tr><th>ACTIVIDAD</th><th>PERIODICIDAD</th>
          <?php foreach ($POAI_MESES as $m => $t) { ?><th><?php echo $t; ?></th><?php } ?><th>TOTAL</th></tr></thead>
        <tbody>
        <?php foreach ($pesos as $c) { if (!$por_comp[$c['c']]) { continue; } ?>
          <tr class="comp"><td colspan="15"><?php echo $h($c['c']); ?></td></tr>
          <?php foreach ($por_comp[$c['c']] as $a) { ?>
          <tr><td><?php echo $h($a['actividad']); ?></td><td class="n"><?php echo $h($POAI_PERIODOS[$a['periodicidad']]); ?></td>
            <?php for ($m = 1; $m <= 12; $m++) { $v = (int)$a[sprintf('meta_%02d', $m)]; $es_v = !empty($a['dividir_11']) && in_array($m, $vac, true); if ($es_v) { $hay_v = true; } ?>
              <td class="n<?php echo $es_v ? ' vac' : ''; ?>"><?php echo $es_v && !$v ? 'V' : ($v ?: ''); ?></td>
            <?php } ?>
            <td class="n"><b><?php echo (int)$a['meta_anual']; ?></b></td></tr>
          <?php } ?>
        <?php } ?>
        </tbody>
      </table>
      <div class="nota"><?php echo !empty($hay_v) ? 'V = mes de vacación.' : ''; ?> Las metas mensuales son la programación de la persona; el avance se registra en el seguimiento del POAI.</div>
    </td></tr>
<?php } ?>
  </tbody>
</table>
</div>

<!-- descarga en PDF: se genera a partir de esta misma página (hoja carta vertical y anexo horizontal) -->
<script src="../js/modules/html2canvas.min.js"></script>
<script src="../js/modules/jspdf.umd.min.js"></script>
<script>
// Alturas donde se puede cortar la hoja sin partir ninguna celda (mismo criterio que imprime_teleeducacion.php)
function cortesPermitidos(formulario) {
  var base = formulario.getBoundingClientRect().top, filas = formulario.querySelectorAll('tr'), celdas = [], cortes = [];
  for (var i = 0; i < filas.length; i++) {
    var fila = filas[i];
    if (!fila.classList.contains('barra-titulo')) cortes.push(fila.getBoundingClientRect().bottom - base);
    for (var j = 0; j < fila.cells.length; j++) {
      var celda = fila.cells[j];
      if (celda.querySelector('table')) continue;
      // Celdas con texto largo (listas, párrafos): se pueden cortar entre un ítem o párrafo y el siguiente,
      // así una sección larga no salta entera a la hoja siguiente dejando la anterior en blanco
      var piezas = celda.querySelectorAll('li, .texto, .nota');
      if (piezas.length) {
        for (var k = 0; k < piezas.length; k++) {
          var pr = piezas[k].getBoundingClientRect();
          if (!piezas[k].querySelector('li')) celdas.push([pr.top - base, pr.bottom - base]);   // nunca por la mitad de un ítem
          cortes.push(pr.bottom - base);
        }
        continue;
      }
      var r = celda.getBoundingClientRect();
      celdas.push([r.top - base, r.bottom - base]);
    }
  }
  return cortes.filter(function (y) { return !celdas.some(function (c) { return c[0] < y - 1 && c[1] > y + 1; }); });
}
// Agrega al PDF un bloque, cortado en hojas de la orientación indicada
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
  var pdf = new jspdf.jsPDF({ unit: 'mm', format: 'letter', orientation: 'portrait' });
  agregarBloque(pdf, document.getElementById('cont-poai'), document.getElementById('hoja_poai'), 'portrait', true)
    .then(function () { return agregarBloque(pdf, document.getElementById('cont-anexo'), document.getElementById('hoja_anexo'), 'landscape', false); })
    .then(function () { if (pdf.setDisplayMode) { pdf.setDisplayMode('fullpage', 'continuous'); } pdf.save(<?php echo json_encode($nombre_pdf . '.pdf'); ?>); })
    .catch(function (e) { alert('No se pudo generar el PDF: ' + e); })
    .then(function () { boton.classList.remove('ocupado'); boton.textContent = 'DESCARGAR EN PDF'; });
}
</script>
</body>
</html>
