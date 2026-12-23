<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");

$gestion_ss     = (int)$_GET['gestion'];
$idcat_registro = (int)$_GET['idcat_registro'];

$sql_cat    = " SELECT idcat_registro, cat_registro FROM cat_registro WHERE idcat_registro ='$idcat_registro' ";
$result_cat = mysqli_query($link,$sql_cat);
$row_cat    = mysqli_fetch_array($result_cat);

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>REGISTRO ENFERMEDADES - NIVEL NACIONAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
        ${demo.css}
		</style>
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
    <div class="texto-loader">Procesando REGISTRO DE ENFERMEDADES, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<?php
    // Enviar la pantalla de carga al navegador antes de la consulta pesada
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
/* Una sola consulta: suma de cifras por sospecha diagnóstica (antes 2 consultas por diagnóstico, repetidas para gráfico y tabla) */
$sql_enf = " SELECT re.idsospecha_diag, sd.sospecha_diag, SUM(re.cifra) ";
$sql_enf.= " FROM registro_enfermedad re, notificacion_ep n, sospecha_diag sd ";
$sql_enf.= " WHERE re.idnotificacion_ep=n.idnotificacion_ep AND re.idsospecha_diag=sd.idsospecha_diag ";
$sql_enf.= " AND sd.idcat_registro='$idcat_registro' AND re.cifra !='0' AND re.gestion='$gestion_ss' ";
$sql_enf.= " AND n.estado='CONSOLIDADO' ";
$sql_enf.= " GROUP BY re.idsospecha_diag ORDER BY re.idsospecha_diag ";
$result_enf = mysqli_query($link,$sql_enf);

$enfermedades = array();
$total = null;
while ($row_enf = mysqli_fetch_array($result_enf)) {
    $enfermedades[] = $row_enf;
    $total += $row_enf[2];
}
?>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: '<?php echo $row_cat[1];?> - NIVEL NACIONAL - GESTIÓN <?php echo $gestion_ss;?>'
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
            name: 'Porcentaje',
            data: [
                <?php
                    $numero = 0;
                    $conteo_tipo = count($enfermedades);
                    foreach ($enfermedades as $row) {

                    $conteo = $row[2];

                    $p_conteo   = ($conteo*100)/$total;
                    $porcentaje    = number_format($p_conteo, 2, '.', '');

                    ?>

                    ['<?php echo $row[1];?>', <?php echo $porcentaje;?>]

                        <?php
                        $numero++;
                        if ($numero == $conteo_tipo) {
                        echo "";
                        }
                        else {
                        echo ",";
                        }

                    }
                    ?>

                    ]
        }]
    });
});
		</script>
<span style="font-size: 12px"></span><span style="font-family: Arial"></span><span style="font-size: 12px"></span><span style="font-size: 12px"></span>
<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="height: 400px"></div>

<table width="768" border="1" align="center" bordercolor="#009999">

    <tr>
        <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2" style="font-family: Arial; font-size: 12px;"> N° </td>
        <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2" style="font-family: Arial; font-size: 12px;">REGISTRO EPIDEMIOLÓGICO</td>
        <td width="70" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">CANTIDAD</td>
        <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">  %</td>
        <td width="173" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">VER</td>
    </tr>

<?php

$total_ta = $total;

$numeroa = 1;
foreach ($enfermedades as $rowa) {

$row_ta  = $rowa;
$conteoa = $rowa[2];

$p_conteoa   = ($conteoa*100)/$total_ta;

$porcentajea = number_format($p_conteoa, 2, '.', '');

?>
        <tr>
          <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2"><?php echo $numeroa;?></td>
          <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2"><?php echo $row_ta[1];?></td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $conteoa;?></td>
          <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $porcentajea;?> %</td>
          <td bgcolor="#FFFFFF" align="center" class="Estilo8 Estilo1 Estilo2">

          <a class="btn btn-primary btn-icon-split" href="marco_ep_nacional_gestion.php?sospecha_diag_nal=<?php echo $rowa[0];?>&gestion=<?php echo $gestion_ss;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=650,scrollbars=YES,top=50,left=300'); return false;">
        REPORTE NACIONAL</a>
        </td>
        </tr>   
        <?php
        $numeroa=$numeroa+1;
}
?>
        <tr>
          <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2">&nbsp;</td>
          <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2">&nbsp;</td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $total_ta;?></td>
          <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7"> 100 %</td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7">&nbsp;</td>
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