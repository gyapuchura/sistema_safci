<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$f_emision = date("d/m/Y");

/* Departamentos (columnas de la tabla) */
$departamentos = array();
$result = mysqli_query($link, " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento != 10 ORDER BY iddepartamento ");
while ($row = mysqli_fetch_row($result)) { $departamentos[(int)$row[0]] = $row[1]; }

/* Diagnósticos por morbilidad (todos menos los CIE Z) por patología y departamento, en UNA consulta para el gráfico, el total y la tabla
   (antes eran unas 11 consultas por cada patología).
   El total de cada patología incluye las atenciones sin departamento o con el departamento 10, que no tienen columna. */
$sql = " SELECT t.idpatologia, p.patologia, p.cie, t.iddepartamento, t.cantidad FROM (
             SELECT d.idpatologia, a.iddepartamento, COUNT(*) AS cantidad
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             WHERE d.idpatologia IN ( SELECT idpatologia FROM patologia WHERE cie NOT LIKE '%Z%' )
             GROUP BY d.idpatologia, a.iddepartamento ) t
         JOIN patologia p ON p.idpatologia = t.idpatologia
         ORDER BY t.idpatologia ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular el reporte.'); }

$patologias = array(); $diagnostico_nal = 0;
while ($row = mysqli_fetch_row($result)) {
    $id = (int)$row[0];
    if (!isset($patologias[$id])) {
        $patologias[$id] = array('nombre' => $row[1], 'cie' => $row[2], 'total' => 0, 'deptos' => array());
    }
    $patologias[$id]['deptos'][(int)$row[3]] = (int)$row[4];
    $patologias[$id]['total'] += (int)$row[4];
    $diagnostico_nal += (int)$row[4];
}

/* De mayor a menor cantidad; a igual cantidad, por idpatologia */
uksort($patologias, function ($a, $b) use ($patologias) {
    return $patologias[$b]['total'] - $patologias[$a]['total'] ?: $a - $b;
});

$categorias = array(); $totales = array();
foreach ($patologias as $p) {
    $categorias[] = $p['nombre'].' - '.$p['cie'];
    $totales[]    = $p['total'];
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>REPORTE DIAGNOSTICOS POR MORBILIDAD</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
    <style type="text/css">
    ${demo.css}
            </style>
            <script type="text/javascript">
    $(function () {
    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'REPORTE DIAGNÓSTICOS POR MORBILIDAD PSAFCI - NACIONAL'
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE);?>,
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            title: {
                text: ' Diagnósticos por Morbilidad PSAFCI ',
                align: 'high'
            },
            labels: {
                overflow: 'justify'
            }
        },
        tooltip: {
            valueSuffix: ' diagnósticos'
        },
        plotOptions: {
            bar: {
                dataLabels: {
                    enabled: true
                }
            }
        },
        legend: {
            layout: 'vertical',
            align: 'right',
            verticalAlign: 'top',
            x: -40,
            y: 100,
            floating: true,
            borderWidth: 1,
            backgroundColor: ((Highcharts.theme && Highcharts.theme.legendBackgroundColor) || '#FFFFFF'),
            shadow: true
        },
        credits: {
            enabled: false
        },
      
        series: [{
            name: 'DIAGNÓSTICOS',
            color: '#FF0000',
            data: <?php echo json_encode($totales, JSON_UNESCAPED_UNICODE);?>
        }]

    });
});
		</script>

</head>
	<body>

<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 310px; max-width: 850px; height: <?php echo count($patologias)*60 + 100;?>px; margin: 0 auto"></div>

<h4 align="center" style="font-family: Arial;">TOTAL DE DIAGNÓSTICOS POR MORBILIDAD = <?php echo $diagnostico_nal;?></h4>
<table width="1000" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="400" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">DIAGNÓSTICOS PSAFCI</span></td>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">CIE</span></td>
        <?php foreach ($departamentos as $iddepartamento => $departamento) { ?>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">
            <a href="reporte_por_morbilidad_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $departamento;?></a></span></td>
        <?php } ?>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">TOTAL DEPTO.</span></td>
    </tr>
    <?php $numero = 1;
    foreach ($patologias as $idpatologia => $p) { ?>
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero++;?></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $p['nombre'];?></td>
        <td width="50" bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;">
            <a href="patologias_diario_nal.php?idpatologia=<?php echo $idpatologia;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $p['cie'];?></a></td>
        <?php foreach ($departamentos as $iddepartamento => $departamento) { ?>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo isset($p['deptos'][$iddepartamento]) ? $p['deptos'][$iddepartamento] : 0;?></td>
        <?php } ?>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $p['total'];?></td>
    </tr>
    <?php } ?>
</table>
<br>

	</body>
</html>