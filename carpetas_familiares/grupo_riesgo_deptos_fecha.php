<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php include("detalle_fecha_comun.php");   /* criterio único: personas distintas y fecha del registro de salud */?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");


$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];


/* Personas por departamento (detalle_fecha_comun.php) */
list($deptos, $totales) = deptos_fecha($link, 'integrante_factor_riesgo', '', false);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>CON FACTORES DE RIESGO - DEPARTAMENTOS</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'GRUPO II - FACTORES DE RIESGO - NACIONAL'
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
        },
        xAxis: {
            categories: <?php echo json_encode($deptos, JSON_UNESCAPED_UNICODE);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'CON FACTORES DE RIESGO'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} INTEGRANTES </b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                dataLabels: { enabled: true } 
            }
        },
        series: [


{ name: 'Con Factores de Riesgo',

    data: <?php echo json_encode($totales);?>

}

    
    ]
    });
});
		</script>
	</head>
	<body>
<script src="../js/referencia.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 410px; height: 400px; margin: 0 auto"></div>


	</body>
</html>