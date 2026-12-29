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

$idfactor_riesgo_cf = isset($_GET['idfactor_riesgo_cf']) ? (int)$_GET['idfactor_riesgo_cf'] : 0;

$sql_fr = " SELECT idfactor_riesgo_cf, factor_riesgo_cf FROM factor_riesgo_cf WHERE idfactor_riesgo_cf='$idfactor_riesgo_cf' ";
$result_fr = mysqli_query($link,$sql_fr);
$row_fr = mysqli_fetch_array($result_fr);
if (!$row_fr) { $row_fr = array('', ''); }

/* Personas por departamento (detalle_fecha_comun.php) */
list($deptos, $totales) = deptos_fecha($link, 'integrante_factor_riesgo', " AND x.idfactor_riesgo_cf = $idfactor_riesgo_cf ", true);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>FACTORES DE RIESGO DEPARTAMENTOS</title>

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
            text: 'FACTOR DE RIESGO - <?php echo $row_fr[1];?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
        },
        xAxis: {
            categories: <?php echo json_encode($deptos, JSON_UNESCAPED_UNICODE);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: '<?php echo $row_fr[1];?>'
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
                borderWidth: 0
            }
        },
        series: [


{ name: '<?php echo $row_fr[1];?>',

    data: <?php echo json_encode($totales);?>

}

    
    ]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 410px; height: 400px; margin: 0 auto"></div>


	</body>
</html>