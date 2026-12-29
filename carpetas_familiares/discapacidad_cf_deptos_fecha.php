<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php include("detalle_fecha_comun.php");   /* criterio único: personas distintas y fecha del registro de salud */?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");


$idnivel_discapacidad_cf = isset($_GET['idnivel_discapacidad_cf']) ? (int)$_GET['idnivel_discapacidad_cf'] : 0;
$idtipo_discapacidad_cf = isset($_GET['idtipo_discapacidad_cf']) ? (int)$_GET['idtipo_discapacidad_cf'] : 0;

$sql_n = " SELECT idnivel_discapacidad_cf, nivel_discapacidad_cf FROM nivel_discapacidad_cf WHERE idnivel_discapacidad_cf='$idnivel_discapacidad_cf' ";
$result_n = mysqli_query($link,$sql_n);
$row_n = mysqli_fetch_array($result_n);
if (!$row_n) { $row_n = array('', ''); }
$nivel = $row_n[1];

$sql_t = " SELECT idtipo_discapacidad_cf, tipo_discapacidad_cf FROM tipo_discapacidad_cf WHERE idtipo_discapacidad_cf='$idtipo_discapacidad_cf' ";
$result_t = mysqli_query($link,$sql_t);
$row_t = mysqli_fetch_array($result_t);
if (!$row_t) { $row_t = array('', ''); }
$tipo_dis = $row_t[1];

/* Personas por departamento (detalle_fecha_comun.php) */
list($deptos, $totales) = deptos_fecha($link, 'integrante_discapacidad', " AND x.idtipo_discapacidad_cf = $idtipo_discapacidad_cf  AND x.idnivel_discapacidad_cf = $idnivel_discapacidad_cf ", true);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>DISCAPACIDAD POR DEPARTAMENTOS</title>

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
            text: 'DISCAPACIDAD - <?php echo $tipo_dis;?> <?php echo $nivel;?> '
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
                text: '<?php echo $tipo_dis." ".$nivel;?>'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} INTEGRANTES CON DISCAPACIDAD</b></td></tr>',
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


{ name: '<?php echo $tipo_dis." ".$nivel;?>',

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