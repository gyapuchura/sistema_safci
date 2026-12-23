<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = isset($_GET['gestion']) ? (int)$_GET['gestion'] : 0;

$idsospecha_diag_nal = isset($_GET['sospecha_diag_nal']) ? (int)$_GET['sospecha_diag_nal'] : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_nal' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SOSPECHAS-ETAREO-SAFCI</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<script src="../js/highcharts.js"></script>
		<script src="../js/modules/exporting.js"></script>
		<style type="text/css">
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
            border-top: 6px solid #2D55C7;
            border-radius: 50%;
            animation: girar 1s linear infinite;
            margin-bottom: 20px;
        }
        .texto-loader {
            color: #2D55C7;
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
	</head>
	<body>
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando PIRÁMIDE NACIONAL, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<?php
    // Enviar la pantalla de carga al navegador antes de la consulta pesada
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();

/* UNA sola consulta agrupada por grupo etáreo y género (antes: 1 consulta para el total
   + 1 consulta SUM por cada grupo etáreo y género). Mismos filtros que antes.
   STRAIGHT_JOIN: parte de los registros de esta sospecha (índice idsospecha_diag). */
$sql_p = " SELECT STRAIGHT_JOIN r.idgrupo_etareo, r.idgenero, SUM(r.cifra) AS suma
           FROM registro_enfermedad r
           INNER JOIN notificacion_ep n ON n.idnotificacion_ep = r.idnotificacion_ep
           INNER JOIN genero g ON g.idgenero = r.idgenero
           WHERE r.idsospecha_diag = '$idsospecha_diag_nal' AND r.gestion = '$gestion'
             AND n.estado = 'CONSOLIDADO'
           GROUP BY r.idgrupo_etareo, r.idgenero ";
$result_p = mysqli_query($link, $sql_p);
$sumas = array();      // "genero-grupo" => suma
$total_casos = 0;      // = suma de todos los registros (todos los géneros y grupos), como antes
while ($row_p = mysqli_fetch_assoc($result_p)) {
    $sumas[$row_p['idgenero'] . '-' . $row_p['idgrupo_etareo']] = $row_p['suma'];
    $total_casos += (int)$row_p['suma'];
}
$regulador = $total_casos/4;

/* Grupos etáreos y datos del gráfico.
   Si un grupo no tiene casos se pone 0 (antes se imprimía "-" o vacío, lo que dejaba el
   JavaScript del gráfico inválido y la pirámide no se dibujaba). */
$categorias_txt = array();
$masculino_txt  = array();
$femenino_txt   = array();
$result_ge = mysqli_query($link, " SELECT idgrupo_etareo, grupo_etareo FROM grupo_etareo ORDER BY idgrupo_etareo ");
while ($row_ge = mysqli_fetch_array($result_ge)) {
    $m = isset($sumas['2-' . $row_ge[0]]) ? $sumas['2-' . $row_ge[0]] : null;
    $f = isset($sumas['1-' . $row_ge[0]]) ? $sumas['1-' . $row_ge[0]] : null;
    $categorias_txt[] = "'" . $row_ge[1] . "'";
    $masculino_txt[]  = "-" . ($m === null ? 0 : $m);
    $femenino_txt[]   = ($f === null ? 0 : $f);
}
?>
		<script type="text/javascript">
$(function () {
    var categories = [
                    <?php echo implode(",", $categorias_txt); ?>
        ];
    $(document).ready(function () {
        $('#container').highcharts({
            chart: {
                type: 'bar'
            },
            title: {
                text: 'SOSPECHAS <?php echo $row_sos[1];?> A NIVEL NACIONAL - GESTIÓN <?php echo $gestion;?>'
            },
            subtitle: {
                text: 'Fuente: Sistema Medi-Safci'
            },
            xAxis: [{
                categories: categories,
                reversed: false,
                labels: {
                    step: 1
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
                        'Sospechas: ' + Highcharts.numberFormat(Math.abs(this.point.y), 0);
                }
            },

            series: [{
                name: 'MASCULINO',
                data: [
                    <?php echo implode(",", $masculino_txt); ?>
                ]
            }, {
                name: 'FEMENINO',
                data: [
                    <?php echo implode(",", $femenino_txt); ?>
                ]
            }]
        });
    });

});
		</script>

<div id="container" style="min-width: 310px; max-width: 800px; height: 400px; margin: 0 auto"></div>

<script>
    window.addEventListener('load', function() {
        var loader = document.getElementById('pantalla-carga');
        if (loader) {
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
