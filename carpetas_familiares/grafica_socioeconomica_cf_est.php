<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$idestablecimiento_salud = isset($_GET['idestablecimiento_salud']) ? (int)$_GET['idestablecimiento_salud'] : 0;

$sql_est = " SELECT idestablecimiento_salud, establecimiento_salud FROM establecimiento_salud WHERE idestablecimiento_salud='$idestablecimiento_salud' ";
$result_est = mysqli_query($link,$sql_est);
$row_est = mysqli_fetch_array($result_est);

include("determinantes_nal_funciones.php"); // pantalla de carga
include("socioeconomica_funciones.php");

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>CARACTERISTICAS SOCIOECONÓMICAS ESTABLECIMIENTO DE SALUD</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('CARACTERÍSTICAS SOCIOECONÓMICAS');

/* Ítems socioeconómicos, en el orden del gráfico y de la tabla */
$items = array();
$result = mysqli_query($link," SELECT idsocio_economica, socio_economica FROM socio_economica ORDER BY idsocio_economica ");
while ($row = mysqli_fetch_row($result)) { $items[] = $row; }

/* Familias por respuesta e ítem; cada respuesta (NO, SI) es una serie del gráfico */
$conteos = socio_conteos($link, $idestablecimiento_salud, 'idestablecimiento_salud');
?>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'CARACTERÍSTICAS SOCIOECONÓMICAS - Establecimiento: <?php echo addslashes(preg_replace('/[\r\n]+/', ' ', trim(mb_strtoupper($row_est[1]))));?>'
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: [

                <?php
$cats = array();
foreach ($items as $it) { $cats[] = "'".$it[1]."'"; }
echo implode(",\n                ", $cats);
?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'SOCIOECONÓMICAS'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} FAMILIAS </b></td></tr>',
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


            <?php
$series = array();
foreach (array_keys($conteos) as $valor) {
    $datos = array();
    foreach ($items as $it) { $datos[] = conteo_socio($conteos, $valor, $it[0]); }
    $series[] = "{ name: '".$valor."', data: [".implode(", ", $datos)."] }";
}
echo implode(",\n            ", $series);
?>
    
    ]
    });
});
		</script>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 410px; height: 400px; margin: 0 auto"></div>

<table width="646" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">EL HOGAR TIENE:</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">NO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">SI</span></td>
    </tr>
<?php
            $numero = 1;
            foreach ($items as $row) {
            $res_si = conteo_socio($conteos, 'SI', $row[0]);
            $res_no = conteo_socio($conteos, 'NO', $row[0]);
            ?>
                <tr>
                    <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero;?></td>
                    <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $row[1];?></td>
                    <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $res_no;?></td>
                    <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $res_si;?></td>
                    </tr> 

                <?php
                $numero++;
            }
            ?>
    </table>

<?php echo det_nal_fin_carga(); ?>
	</body>
</html>