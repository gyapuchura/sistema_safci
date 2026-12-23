<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$idmunicipio = isset($_GET['idmunicipio']) ? (int)$_GET['idmunicipio'] : 0;

$sql_mun = " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio='$idmunicipio' ";
$result_mun = mysqli_query($link,$sql_mun);
$row_mun = mysqli_fetch_array($result_mun);

/* Datos de todos los gráficos en 2 consultas (antes: varias consultas por ítem). Ver determinantes_mun_funciones.php */
include("determinantes_mun_funciones.php");
$det = det_mun_tortas($link, $idmunicipio, 1, array(1,2,3,4,5,6,7));

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SERVICIOS_BASICOS_MUNICIPIO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>

		<script type="text/javascript">
$(function () {
    $('#suministro_agua').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'a) ABASTECIMIENTO DE AGUA PARA CONSUMO - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(1, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#manejo_basura').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'b) MANEJO DE LA BASURA - Mun. <?php echo mb_strtoupper($row_mun[1]);?> '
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
                                    <?php echo datos_torta(2, $det); ?>
            ]
        }]
    });
});
		</script>


<script type="text/javascript">
$(function () {
    $('#servicio_higienico').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'c) SERVICIO HIGIENICO - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(3, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#eliminacion_excretas').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'd). ELIMINACIÓN DE EXCRETAS - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(4, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#iluminacion_vivienda').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'e). ILUMINACIÓN DE LA VIVIENDA - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(5, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#combustible_energia').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'f). COMBUSTIBLE/ENERGIA PARA COCINAR - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(6, $det); ?>
            ]
        }]
    });
});
		</script>

<script type="text/javascript">
$(function () {
    $('#acceso_comunicacion').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'g) ACCESO A COMUNICACIÓN - Mun. <?php echo mb_strtoupper($row_mun[1]);?>'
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
                                    <?php echo datos_torta(7, $det); ?>
            ]
        }]
    });
});
		</script>

	</head>
	<body>

<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<?php echo det_mun_estilos(); ?>

<div id="suministro_agua" style="height: 350px"></div>
<?php echo tabla_torta(1, $det); ?>

<div id="manejo_basura" style="height: 350px"></div>
<?php echo tabla_torta(2, $det); ?>

<div id="servicio_higienico" style="height: 350px"></div>
<?php echo tabla_torta(3, $det); ?>

<div id="eliminacion_excretas" style="height: 350px"></div>
<?php echo tabla_torta(4, $det); ?>

<div id="iluminacion_vivienda" style="height: 350px"></div>
<?php echo tabla_torta(5, $det); ?>

<div id="combustible_energia" style="height: 350px"></div>
<?php echo tabla_torta(6, $det); ?>

<div id="acceso_comunicacion" style="height: 350px"></div>
<?php echo tabla_torta(7, $det); ?>
	</body>
</html>
