<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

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
		<title>FUNCIONALIDAD VIVIENDA - ÁREA DE INFLUENCIA</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('FUNCIONALIDAD DE LA VIVIENDA');
$det = det_mun_tortas($link, $idarea_influencia, 3, array(16,17,18), 'idarea_influencia');
?>

		<script type="text/javascript">
$(function () {
    $('#tenencia_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'a) TENENCIA DE LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            }
        },
        series: [{
            type: 'pie',
            name: ' % de las Familias',
            data: [
                                    <?php echo datos_torta(16, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#techo_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'b) ÍNDICE DE HACINAMIENTO - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            }
        },
        series: [{
            type: 'pie',
            name: ' % de las Familias',
            data: [
                                    <?php echo datos_torta(17, $det); ?>
            ]
        }]
    });
});
		</script>


<script type="text/javascript">
$(function () {
    $('#paredes_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'c) TENENCIA DE ANIMALES EN LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            }
        },
        series: [{
            type: 'pie',
            name: '% de Familias',
            data: [
                                    <?php echo datos_torta(18, $det); ?>
            ]
        }]
    });
});
		</script>


<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<?php echo det_mun_estilos(); ?>

<div id="tenencia_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(16, $det); ?>

<div id="techo_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(17, $det); ?>

<div id="paredes_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(18, $det); ?>

<?php echo det_nal_fin_carga(); ?>
	</body>
</html>
