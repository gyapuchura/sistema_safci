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
$area_af = $row_area[1]." ".$row_area[2];

$sqlav = " SELECT count(integrante_cf.idintegrante_cf) FROM integrante_cf, carpeta_familiar ";
$sqlav.= " WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar  ";
$sqlav.= " AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idarea_influencia='$idarea_influencia' ";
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
$sql_conteo = " SELECT integrante_cf.idgrupo_etareo_cf, SUM(nombre.idgenero = 2) AS masculino, SUM(nombre.idgenero = 1) AS femenino FROM integrante_cf, nombre, carpeta_familiar ";
$sql_conteo.= " WHERE integrante_cf.idnombre=nombre.idnombre AND integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar  ";
$sql_conteo.= " AND integrante_cf.estado='CONSOLIDADO'  ";
$sql_conteo.= "  AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idarea_influencia='$idarea_influencia' ";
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
		<title>PIRÁMIDE POBLACIONAL - ÁREA DE INFLUENCIA</title>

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
            text: 'PIRÁMIDE POBLACIONAL - ÁREA DE INFLUENCIA <?php echo mb_strtoupper($area_af);?>'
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
    <div class="texto-loader">Procesando PIRÁMIDE POBLACIONAL, por favor espere...</div>
</div>

<div id="container" style="min-width: 410px; max-width: 800px; height: 600px; margin: 0 auto"></div>

<table width="446" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">GRUPO ETÁREO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">MASCULINO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">FEMENINO</span></td>
    </tr>
<?php
$numero = 1;
foreach ($grupos as $i => $g) {
?>
    <tr>
        <td bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero;?></td>
        <td align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo htmlspecialchars($g['grupo_etareo_cf']);?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo -1 * $data_masc[$i];?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $data_fem[$i];?></td>
    </tr>
<?php
    $numero++;
}
?>
</table>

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
