<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php include("detalle_fecha_comun.php");   /* criterio único: personas distintas y fecha del registro de salud */?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");


$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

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

/* Personas por grupo etáreo y género (detalle_fecha_comun.php) */
list($categorias, $data_masc, $data_fem, $regulador) = piramide_fecha($link, 'integrante_discapacidad', " AND x.idtipo_discapacidad_cf = $idtipo_discapacidad_cf  AND x.idnivel_discapacidad_cf = $idnivel_discapacidad_cf ");
?>

<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>PIRÁMIDE DISCAPACIDAD - NIVEL NACIONAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/piramide.js"></script>
        <script src="../js/modules/exporting.js"></script>
		<script type="text/javascript">
$(function () {
    var categories = <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>;

    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'PIRÁMIDE DISCAPACIDAD <?php echo mb_strtoupper($tipo_dis);?> <?php echo mb_strtoupper($nivel);?> - NIVEL NACIONAL '
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
        },
        xAxis: [{
            categories: categories,
            reversed: false,
            labels: {
                step: 0
            }
        }, { // mirror axis on right side
            opposite: true,
            reversed: false,
            categories: categories,
            linkedTo: 0,
            labels: {
                step: 1
            }
        }],
        yAxis: {
            title: {
                text: null
            },
            labels: {
                formatter: function () {
                    return (Math.abs(this.value) / 100) + 'x100';
                }
            },
            min: -<?php echo $regulador;?>,
            max: <?php echo $regulador;?>
        },

        plotOptions: {
            series: {
                stacking: 'normal'
            }
        },

        tooltip: {
            formatter: function () {
                return '<b>' + this.series.name + ',  ' + this.point.category + '</b><br/>' +
                    'Integrantes: ' + Highcharts.numberFormat(Math.abs(this.point.y), 0);
            }
        },

        series: [{
            name: 'MASCULINO',
            data: <?php echo json_encode($data_masc); ?>
        }, {
            name: 'FEMENINO',
            data: <?php echo json_encode($data_fem); ?>
        }]
    });
});
		</script>
	</head>
	<body>

    <style>
    #pantalla-carga {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(255, 255, 255, 0.95);
        z-index: 9999999;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        transition: opacity 0.5s ease;
        font-family: Arial, sans-serif;
    }
    .spinner-loader {
        width: 60px;
        height: 60px;
        border: 6px solid #f3f3f3;
        border-top: 6px solid #7cb5ec;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #7cb5ec;
        font-size: 18px;
        font-weight: bold;
        letter-spacing: 1px;
    }
    @keyframes girar {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    body.bloqueado { overflow: hidden; }
    </style>
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando PIRÁMIDE DISCAPACIDAD, por favor espere...</div>
</div>

<div id="container" style="min-width: 410px; max-width: 800px; height: 600px; margin: 0 auto"></div>

<script>
    // Evitamos que el usuario baje por la página mientras carga
    document.body.classList.add('bloqueado');

    // Se oculta la pantalla de carga cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500);
        }
    });
</script>
	</body>
</html>
