<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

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
		<title>SERVICIOS_BASICOS_MEDICO_OPERATIVO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('SERVICIOS BÁSICOS');
$det = det_mun_tortas($link, $idusuario, 1, array(1,2,3,4,5,6,7), 'idusuario');
?>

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
            text: 'a) ABASTECIMIENTO DE AGUA PARA CONSUMO - MÉDICO: <?php echo $operativo;?>'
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
            text: 'b) MANEJO DE LA BASURA - MÉDICO: <?php echo $operativo;?> '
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
            text: 'c) SERVICIO HIGIENICO - MÉDICO: <?php echo $operativo;?>'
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
            text: 'd). ELIMINACIÓN DE EXCRETAS - MÉDICO: <?php echo $operativo;?>'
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
            text: 'e). ILUMINACIÓN DE LA VIVIENDA - MÉDICO: <?php echo $operativo;?>'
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
            text: 'f). COMBUSTIBLE/ENERGIA PARA COCINAR - MÉDICO: <?php echo $operativo;?>'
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
            text: 'g) ACCESO A COMUNICACIÓN - MÉDICO: <?php echo $operativo;?>'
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
<?php echo det_nal_fin_carga(); ?>
	</body>
</html>
