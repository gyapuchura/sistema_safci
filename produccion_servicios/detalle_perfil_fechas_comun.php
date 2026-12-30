<?php
/**
 * Detalle diario de una patología por perfil y rango de fechas. Lo usan patologias_diario_safci_fechas.php
 * ($perfil_tele = 0) y patologias_diario_tele_fechas.php ($perfil_tele = 1), que se abren desde
 * reporte_prod_perfil_nal_fechas.php. Mismo criterio que ese reporte, para que las cifras coincidan:
 * cargo VIGENTE (personal.iddato_laboral) del usuario que registró el diagnóstico; 54 = Telesalud.
 */
if (!isset($link) || !isset($perfil_tele)) { header('Location: ../index.php'); exit; }   // solo se usa incluido
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD e idpatologia entero (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

$idpatologia = isset($_GET['idpatologia']) && is_string($_GET['idpatologia']) ? (int)$_GET['idpatologia'] : 0;
$result  = mysqli_query($link, " SELECT patologia, cie FROM patologia WHERE idpatologia = $idpatologia ");
$row_pat = mysqli_fetch_row($result);
if (!$row_pat) { exit('Patolog&iacute;a no v&aacute;lida.'); }

$perfil_tele = (int)$perfil_tele;
$perfil      = $perfil_tele == 1 ? 'MÉDICOS TELE-SALUD' : 'MÉDICOS SAFCI-MISALUD';

/* UNA consulta para el gráfico y la tabla. Los catálogos van con LEFT JOIN para no perder diagnósticos
   a los que les falte algún dato (municipio, establecimiento...) */
$sql = " SELECT a.idatencion_psafci, a.codigo, CONCAT_WS(' ', n.nombre, n.paterno, n.materno) AS persona, a.edad, g.genero,
                de.departamento, m.municipio, e.establecimiento_salud, tc.tipo_consulta, ta.tipo_atencion,
                CONCAT_WS(' ', nu.nombre, nu.paterno, nu.materno) AS medico, co.cargo_organigrama,
                d.fecha_registro, d.hora_registro, a.idtipo_consulta
         FROM diagnostico_psafci d
         JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
         JOIN ( SELECT pe.idusuario, MAX(l.idcargo_organigrama = 54) AS tele,
                       IF(MAX(l.idcargo_organigrama = 54) = 1, 54, MAX(l.idcargo_organigrama)) AS idcargo
                FROM personal pe
                JOIN dato_laboral l ON l.iddato_laboral = pe.iddato_laboral AND l.idusuario = pe.idusuario
                WHERE l.idcargo_organigrama IS NOT NULL
                GROUP BY pe.idusuario ) c ON c.idusuario = d.idusuario AND c.tele = $perfil_tele
         LEFT JOIN nombre n ON n.idnombre = a.idnombre
         LEFT JOIN genero g ON g.idgenero = n.idgenero
         LEFT JOIN departamento de ON de.iddepartamento = a.iddepartamento
         LEFT JOIN municipios m ON m.idmunicipio = a.idmunicipio
         LEFT JOIN establecimiento_salud e ON e.idestablecimiento_salud = a.idestablecimiento_salud
         LEFT JOIN tipo_consulta tc ON tc.idtipo_consulta = a.idtipo_consulta
         LEFT JOIN tipo_atencion ta ON ta.idtipo_atencion = a.idtipo_atencion
         LEFT JOIN usuarios u ON u.idusuario = d.idusuario
         LEFT JOIN nombre nu ON nu.idnombre = u.idnombre
         LEFT JOIN cargo_organigrama co ON co.idcargo_organigrama = c.idcargo
         WHERE d.idpatologia = $idpatologia AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
         ORDER BY a.idatencion_psafci DESC, d.iddiagnostico_psafci DESC ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular el reporte.'); }

$filas = array(); $dias = array();
while ($row = mysqli_fetch_assoc($result)) {
    $filas[] = $row;
    $dia = $row['fecha_registro'];
    if (!isset($dias[$dia])) { $dias[$dia] = array(1 => 0, 2 => 0); }
    $dias[$dia][$row['idtipo_consulta'] == 2 ? 2 : 1]++;   // 1 = en consulta, 2 = en visita familiar
}
ksort($dias);
$fechas = array(); $consulta = array(); $visita = array();
foreach ($dias as $dia => $c) {
    $fechas[]   = implode('/', array_reverse(explode('-', $dia)));
    $consulta[] = $c[1];
    $visita[]   = $c[2];
}
function celda($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI ATENCIONES PREVENTIVAS DIARIAS - <?php echo $perfil;?></title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<script src="../js/highcharts.js"></script>
		<script src="../js/modules/exporting.js"></script>
		<style type="text/css">
        .detalle td { font-family: Arial; font-size: 12px; text-align: center; }
        .detalle .cabecera td { color: #2D56CF; }
		</style>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: { type: 'areaspline' },
        title: { text: <?php echo json_encode($row_pat[0].' - '.$row_pat[1], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);?> },
        subtitle: { text: '<?php echo $perfil;?> - Fuente: Sistema Integrado MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>' },
        legend: {
            layout: 'vertical', align: 'left', verticalAlign: 'top', x: 150, y: 100, floating: true, borderWidth: 1,
            backgroundColor: (Highcharts.theme && Highcharts.theme.legendBackgroundColor) || '#FFFFFF'
        },
        xAxis: { categories: <?php echo json_encode($fechas);?> },
        yAxis: { min: 0, allowDecimals: false, title: { text: 'DIAGNÓSTICOS DIARIOS' } },
        tooltip: { shared: true, valueSuffix: ' diagnósticos' },
        credits: { enabled: false },
        plotOptions: { areaspline: { fillOpacity: 0.5 } },
        series: [
            { name: 'EN CONSULTA', data: <?php echo json_encode($consulta);?> },
            { name: 'EN VISITA FAMILIAR', data: <?php echo json_encode($visita);?> }
        ]
    });
});
		</script>
	</head>
	<body>

<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h4 align="center" style="font-family: Arial;">Nº DE DIAGNÓSTICOS - <?php echo $perfil;?>: <?php echo count($filas);?></h4>

<table class="detalle" width="1000" border="1" align="center" cellspacing="0">
    <tr class="cabecera">
        <td>N°</td>
        <td>CÓDIGO ATENCIÓN</td>
        <td>PERSONA ATENDIDA</td>
        <td>EDAD</td>
        <td>GÉNERO</td>
        <td>DEPARTAMENTO</td>
        <td>MUNICIPIO</td>
        <td>ESTABLECIMIENTO</td>
        <td>CONSULTA/VISITA</td>
        <td>TIPO ATENCIÓN</td>
        <td>MÉDICO OPERATIVO</td>
        <td>CARGO ORGANIZACIONAL</td>
        <td>FECHA DE REGISTRO</td>
    </tr>
    <?php foreach ($filas as $k => $f) { ?>
    <tr>
        <td><?php echo $k + 1;?></td>
        <td><a href="imprime_atencion_psafci.php?idatencion_psafci=<?php echo $f['idatencion_psafci'];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=800,height=900,top=50, left=200, scrollbars=YES'); return false;"><?php echo celda($f['codigo']);?></a></td>
        <td><?php echo celda(mb_strtoupper($f['persona'], 'UTF-8'));?></td>
        <td><?php echo celda($f['edad']);?></td>
        <td><?php echo celda($f['genero']);?></td>
        <td><?php echo celda($f['departamento']);?></td>
        <td><?php echo celda($f['municipio']);?></td>
        <td><?php echo celda($f['establecimiento_salud']);?></td>
        <td><?php echo celda($f['tipo_consulta']);?></td>
        <td><?php echo celda($f['tipo_atencion']);?></td>
        <td><?php echo celda(mb_strtoupper($f['medico'], 'UTF-8'));?></td>
        <td><?php echo celda($f['cargo_organigrama']);?></td>
        <td><?php echo implode('/', array_reverse(explode('-', $f['fecha_registro'])));?> - <?php echo celda($f['hora_registro']);?></td>
    </tr>
    <?php } ?>
</table>

	</body>
</html>