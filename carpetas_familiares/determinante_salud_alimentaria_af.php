<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$idarea_influencia = isset($_GET['idarea_influencia']) ? (int)$_GET['idarea_influencia'] : 0;

$sql_area = " SELECT area_influencia.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia FROM area_influencia, tipo_area_influencia ";
$sql_area.= " WHERE area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND area_influencia.idarea_influencia='$idarea_influencia' ";
$result_area = mysqli_query($link,$sql_area);
$row_area = mysqli_fetch_array($result_area);
// El nombre va dentro de textos de JavaScript: se escapan comillas y se quitan saltos de línea
$area_af = addslashes(preg_replace('/[\r\n]+/', ' ', $row_area[1]." ".$row_area[2]));

include("determinantes_nal_funciones.php");
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SALUD ALIMENTARIA CF - ÁREA DE INFLUENCIA</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('SALUD ALIMENTARIA');
$col = det_mun_columnas($link, $idarea_influencia, 4, array(19,21), 'idarea_influencia');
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
            text: 'b) Consumo diario de alimentos - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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