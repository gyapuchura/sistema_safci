<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$idusuario = isset($_GET['idusuario']) ? (int)$_GET['idusuario'] : 0;

$sql_op = " SELECT nombre.nombre, nombre.paterno, nombre.materno FROM nombre, usuarios WHERE usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$idusuario' ";
$result_op = mysqli_query($link,$sql_op);
$row_op = mysqli_fetch_array($result_op);
// El nombre va dentro de textos de JavaScript: se escapan comillas y se quitan saltos de línea
$operativo = addslashes(preg_replace('/[\r\n]+/', ' ', mb_strtoupper($row_op[0]." ".$row_op[1]." ".$row_op[2])));

include("determinantes_nal_funciones.php");
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SALUD ALIMENTARIA CF - MEDICO OPERATIVO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('SALUD ALIMENTARIA');
$col = det_mun_columnas($link, $idusuario, 4, array(19,21), 'idusuario');
?>
        
		<script type="text/javascript">
$(function () {
    $('#consumo_alimentos').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'Durante los últimos tres meses, por falta de dinero u otros factores hubo algún momento en el que:'
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: [

                 <?php echo columnas_categorias(19, $col); ?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Encuenta para grados de seguridad alimentaria'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f}  Familias</b></td></tr>',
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

            <?php echo columnas_series(19, $col, 'SI', 'NO'); ?>
    
    ]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#consumo_diario_alimentos').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'b) Consumo diario de alimentos - MÉDICO: <?php echo $operativo;?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: [

                 <?php echo columnas_categorias(21, $col); ?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Consumo diario de alimentos'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f}  Familias</b></td></tr>',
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

            <?php echo columnas_series(21, $col, 'SI', 'NO'); ?>
    
    ]
    });
});
		</script>

<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<?php echo det_mun_estilos(); ?>

<div id="consumo_alimentos" style="min-width: 410px; height: 400px; margin: 0 auto"></div>
<?php echo tabla_columnas(19, $col, 'SI', 'NO'); ?>

<div id="consumo_diario_alimentos" style="min-width: 410px; height: 400px; margin: 0 auto"></div>
<?php echo tabla_columnas(21, $col, 'SI', 'NO'); ?>

<?php echo det_nal_fin_carga(); ?>
	</body>
</html>