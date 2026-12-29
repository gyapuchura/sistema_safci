<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php include("detalle_fecha_comun.php");   /* criterio único: personas distintas y fecha del registro de salud */?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$idmorbilidad_cf = isset($_GET['idmorbilidad_cf']) ? (int)$_GET['idmorbilidad_cf'] : 0;


$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$sql_mr = " SELECT idmorbilidad_cf, morbilidad_cf FROM morbilidad_cf WHERE idmorbilidad_cf='$idmorbilidad_cf' ";
$result_mr = mysqli_query($link,$sql_mr);
$row_mr = mysqli_fetch_array($result_mr);
if (!$row_mr) { $row_mr = array('', ''); }

/* Personas por departamento (detalle_fecha_comun.php) */
list($deptos, $totales) = deptos_fecha($link, 'integrante_morbilidad', " AND x.idmorbilidad_cf = $idmorbilidad_cf ", true);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MORBILIDAD POR DEPARTAMENTOS</title>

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
            text: 'MORBILIDAD - <?php echo $row_mr[1];?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?> '
        },
        xAxis: {
            categories: <?php echo json_encode($deptos, JSON_UNESCAPED_UNICODE);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: '<?php echo $row_mr[1];?>'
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


{ name: '<?php echo $row_mr[1];?>',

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