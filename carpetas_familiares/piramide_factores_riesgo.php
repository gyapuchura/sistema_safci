<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$idarea_influencia  = isset($_GET['idarea_influencia']) ? (int)$_GET['idarea_influencia'] : 0;
$idfactor_riesgo_cf = isset($_GET['idfactor_riesgo_cf']) ? (int)$_GET['idfactor_riesgo_cf'] : 0; 

$sql_fr = " SELECT  idfactor_riesgo_cf, factor_riesgo_cf FROM factor_riesgo_cf WHERE idfactor_riesgo_cf='$idfactor_riesgo_cf' ";
$result_fr = mysqli_query($link,$sql_fr);
$row_fr = mysqli_fetch_array($result_fr);
$riesgo = $row_fr[1];

$sql_area = " SELECT area_influencia.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia FROM area_influencia, tipo_area_influencia ";
$sql_area.= " WHERE area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND area_influencia.idarea_influencia='$idarea_influencia' ";
$result_area = mysqli_query($link,$sql_area);
$row_area = mysqli_fetch_array($result_area);
$area_af = $row_area[1]." ".$row_area[2];

$sqlav = " SELECT count(integrante_factor_riesgo.idintegrante_factor_riesgo) FROM integrante_factor_riesgo, carpeta_familiar  ";
$sqlav.= " WHERE integrante_factor_riesgo.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar  ";
$sqlav.= " AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idarea_influencia='$idarea_influencia' AND integrante_factor_riesgo.idfactor_riesgo_cf='$idfactor_riesgo_cf' ";
$resultav = mysqli_query($link,$sqlav);
$rowav = mysqli_fetch_array($resultav);

$regulador = $rowav[0]/10;


/* Grupos etáreos (una sola vez) */
$grupos = array();
$result_ge = mysqli_query($link, " SELECT idgrupo_etareo_cf, grupo_etareo_cf FROM grupo_etareo_cf ORDER BY idgrupo_etareo_cf ");
while ($row_ge = mysqli_fetch_assoc($result_ge)) {
    $grupos[] = $row_ge;
}

/* UNA sola consulta agregada por grupo etáreo y género (antes: una consulta por cada
   grupo y género). Mismos filtros que la versión anterior. */
$sql_conteo = " SELECT integrante_cf.idgrupo_etareo_cf, SUM(nombre.idgenero = 2) AS masculino, SUM(nombre.idgenero = 1) AS femenino FROM integrante_factor_riesgo, integrante_cf, nombre, carpeta_familiar  ";
$sql_conteo.= " WHERE integrante_cf.idnombre=nombre.idnombre AND integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar   ";
$sql_conteo.= " AND integrante_factor_riesgo.idintegrante_cf=integrante_cf.idintegrante_cf ";
$sql_conteo.= " AND integrante_cf.estado='CONSOLIDADO' AND carpeta_familiar.estado='CONSOLIDADO' ";
$sql_conteo.= " AND carpeta_familiar.idarea_influencia='$idarea_influencia' AND integrante_factor_riesgo.idfactor_riesgo_cf='$idfactor_riesgo_cf'  ";
$sql_conteo.= " GROUP BY integrante_cf.idgrupo_etareo_cf ";
$result_conteo = mysqli_query($link, $sql_conteo);
$conteos = array();
while ($row_c = mysqli_fetch_assoc($result_conteo)) {
    $conteos[$row_c['idgrupo_etareo_cf']] = $row_c;
}

/* Arreglos para el gráfico */
$categorias = array();
$data_masc  = array();
$data_fem   = array();
foreach ($grupos as $g) {
    $c = isset($conteos[$g['idgrupo_etareo_cf']]) ? $conteos[$g['idgrupo_etareo_cf']] : null;
    $categorias[] = $g['grupo_etareo_cf'];
    $data_masc[]  = -1 * (int)($c ? $c['masculino'] : 0);
    $data_fem[]   = (int)($c ? $c['femenino'] : 0);
}
?>

<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>PIRÁMIDE FACTORES DE RIESGO - ÁREA DE INFLUENCIA</title>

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
            text: 'PIRÁMIDE FACTORES DE RIESGO - ÁREA DE INFLUENCIA <?php echo mb_strtoupper($area_af);?> - <?php echo mb_strtoupper($riesgo);?>'
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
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
    <div class="texto-loader">Procesando PIRÁMIDE FACTORES DE RIESGO, por favor espere...</div>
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
