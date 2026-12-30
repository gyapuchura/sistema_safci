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
		<title>ESTRUCTURA VIVIENDA - ÁREA DE INFLUENCIA</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('ESTRUCTURA DE LA VIVIENDA');
$det = det_mun_tortas($link, $idarea_influencia, 2, array(8,9,10,11,12,13), 'idarea_influencia');
$col = det_mun_columnas($link, $idarea_influencia, 2, array(14,15), 'idarea_influencia');
?>

		<script type="text/javascript">
$(function () {
    $('#tipo_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'a) TIPO DE VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(8, $det); ?>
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
            text: 'b) TECHO DE LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(9, $det); ?>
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
            text: 'c) PAREDES DE LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(10, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#pisos_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'd). PISOS DE LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(11, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#revoque_paredes').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'e). REVOQUE DE LAS PAREDES INTERIORES - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(12, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#cuarto_cocina').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'f) TIENE CUARTO SOLO PARA COCINAR - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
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
            name: '% DE FAMILIAS',
            data: [
                                    <?php echo datos_torta(13, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#riesgos_externos').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'g) RIESGOS EXTERNOS CON RELACIÓN A LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: [

                 <?php echo columnas_categorias(14, $col); ?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'RIESGOS EXTERNOS CON RELACIÓN A LA VIVIENDA'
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

            <?php echo columnas_series(14, $col, 'NO', 'SI'); ?>
    
    ]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#riesgos_internos').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'h) RIESGOS INTERNOS CON RELACIÓN A LA VIVIENDA - ÁREA DE INFLUENCIA: <?php echo mb_strtoupper($area_af);?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: [

                 <?php echo columnas_categorias(15, $col); ?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'RIESGOS INTERNOS CON RELACIÓN A LA VIVIENDA '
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

            <?php echo columnas_series(15, $col, 'NO', 'SI'); ?>
    
    ]
    });
});
		</script>


<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<?php echo det_mun_estilos(); ?>

<div id="tipo_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(8, $det); ?>

<div id="techo_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(9, $det); ?>

<div id="paredes_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(10, $det); ?>

<div id="pisos_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(11, $det); ?>

<div id="revoque_paredes" style="height: 350px"></div>
<?php echo tabla_torta(12, $det); ?>

<div id="cuarto_cocina" style="height: 350px"></div>
<?php echo tabla_torta(13, $det); ?>

<div id="riesgos_externos" style="height: 350px"></div>
<?php echo tabla_columnas(14, $col, 'NO', 'SI'); ?>

<div id="riesgos_internos" style="height: 350px"></div>
<?php echo tabla_columnas(15, $col, 'NO', 'SI'); ?>
<?php echo det_nal_fin_carga(); ?>
	</body>
</html>
