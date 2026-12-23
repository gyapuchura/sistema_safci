<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = isset($_GET['gestion']) ? (int)$_GET['gestion'] : 0;

$idsospecha_diag_estab = isset($_GET['idsospecha_diag_estab']) ? (int)$_GET['idsospecha_diag_estab'] : 0;
$idestablecimiento_salud = isset($_GET['idestablecimiento_salud']) ? (int)$_GET['idestablecimiento_salud'] : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_estab' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);

$sql_e = " SELECT idestablecimiento_salud, establecimiento_salud FROM establecimiento_salud WHERE idestablecimiento_salud='$idestablecimiento_salud' ";
$result_e = mysqli_query($link,$sql_e);
$row_e = mysqli_fetch_array($result_e);

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>GRUPOS ESTABLECIMIENTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<script src="../js/piramide.js"></script>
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

        .tabla-piramide { width: 600px; border-collapse: collapse; margin: 10px auto 30px auto; font-family: Arial; font-size: 12px; }
        .tabla-piramide th { color: #2D56CF; border: 1px solid #999; padding: 4px; }
        .tabla-piramide td { border: 1px solid #999; padding: 4px; text-align: center; }
        .tabla-piramide td.izq { text-align: left; }
        .tabla-piramide .total td { font-weight: bold; }
		</style>
	</head>
	<body>
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando PIRÁMIDE ESTABLECIMIENTO, por favor espere...</div>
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
   Sin STRAIGHT_JOIN: MySQL parte de las notificaciones del establecimiento (pocas), que es lo
   más rápido a este nivel (~0,01 s; partir de los registros de la sospecha tardaría hasta 1,4 s). */
$sql_p = " SELECT r.idgrupo_etareo, r.idgenero, SUM(r.cifra) AS suma
           FROM registro_enfermedad r
           INNER JOIN notificacion_ep n ON n.idnotificacion_ep = r.idnotificacion_ep
           INNER JOIN genero g ON g.idgenero = r.idgenero
           WHERE r.idsospecha_diag = '$idsospecha_diag_estab' AND r.gestion = '$gestion'
             AND n.estado = 'CONSOLIDADO' AND n.idestablecimiento_salud = '$idestablecimiento_salud'
           GROUP BY r.idgrupo_etareo, r.idgenero ";
$result_p = mysqli_query($link, $sql_p);
$sumas = array();      // "genero-grupo" => suma
$total_casos = 0;
while ($row_p = mysqli_fetch_assoc($result_p)) {
    $sumas[$row_p['idgenero'] . '-' . $row_p['idgrupo_etareo']] = $row_p['suma'];
    $total_casos += (int)$row_p['suma'];
}
$regulador = $total_casos/2;

/* Grupos etáreos, datos del gráfico y filas del cuadro inferior.
   Si un grupo no tiene casos se pone 0 (antes se imprimía "-" o vacío, lo que dejaba el
   JavaScript del gráfico inválido y la pirámide no se dibujaba). */
$categorias_txt = array();
$masculino_txt  = array();
$femenino_txt   = array();
$filas_cuadro   = array();   // array(grupo, masculino, femenino)
$result_ge = mysqli_query($link, " SELECT idgrupo_etareo, grupo_etareo FROM grupo_etareo ORDER BY idgrupo_etareo ");
while ($row_ge = mysqli_fetch_array($result_ge)) {
    $m = isset($sumas['2-' . $row_ge[0]]) ? $sumas['2-' . $row_ge[0]] : null;
    $f = isset($sumas['1-' . $row_ge[0]]) ? $sumas['1-' . $row_ge[0]] : null;
    $categorias_txt[] = "'" . $row_ge[1] . "'";
    /* Masculino va a la izquierda (negativo). Se imprime el número ya negado: con una suma
       negativa (registros con cifra < 0) el antiguo "-" . valor daba "--2" y el gráfico no se dibujaba. */
    $masculino_txt[]  = ($m === null || (int)$m == 0) ? "-0" : (string)(-(int)$m);
    $femenino_txt[]   = ($f === null ? 0 : $f);
    $filas_cuadro[]   = array($row_ge[1], (int)$m, (int)$f);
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
                text: 'SOSPECHAS <?php echo $row_sos[1];?> - Establecimiento: <?php echo $row_e[1];?> - GESTIÓN <?php echo $gestion;?> '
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
                        return (Math.abs(this.value) / 10) + 'x10';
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
                    return '<b>' + this.series.name + ', Grupo: ' + this.point.category + '</b><br/>' +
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

<?php
/* Cuadro inferior: mismos valores del gráfico por grupo etáreo y género */
$tot_m = 0; $tot_f = 0;
foreach ($filas_cuadro as $fc) { $tot_m += $fc[1]; $tot_f += $fc[2]; }
$tot_general = $tot_m + $tot_f;
?>
<table class="tabla-piramide">
    <tr>
        <th width="35">N°</th>
        <th>GRUPO ETÁREO</th>
        <th width="95">MASCULINO</th>
        <th width="95">FEMENINO</th>
        <th width="95">TOTAL</th>
        <th width="80">%</th>
    </tr>
<?php
$n = 1;
foreach ($filas_cuadro as $fc) {
    $tot_fila = $fc[1] + $fc[2];
?>
    <tr>
        <td><?php echo $n;?></td>
        <td class="izq"><?php echo htmlspecialchars($fc[0]);?></td>
        <td><?php echo number_format($fc[1], 0, ',', '.');?></td>
        <td><?php echo number_format($fc[2], 0, ',', '.');?></td>
        <td><?php echo number_format($tot_fila, 0, ',', '.');?></td>
        <td><?php echo $tot_general > 0 ? number_format(($tot_fila*100)/$tot_general, 2, '.', '') . ' %' : '-';?></td>
    </tr>
<?php
    $n++;
}
?>
    <tr class="total">
        <td></td>
        <td class="izq">TOTAL</td>
        <td><?php echo number_format($tot_m, 0, ',', '.');?></td>
        <td><?php echo number_format($tot_f, 0, ',', '.');?></td>
        <td><?php echo number_format($tot_general, 0, ',', '.');?></td>
        <td><?php echo $tot_general > 0 ? '100 %' : '-';?></td>
    </tr>
</table>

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
