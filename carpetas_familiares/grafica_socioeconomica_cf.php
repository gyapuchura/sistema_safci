<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];


// Ítems socioeconómicos (una sola vez, en el orden del gráfico)
$items = array();
$result = mysqli_query($link," SELECT idsocio_economica, socio_economica FROM socio_economica ORDER BY idsocio_economica ");
while ($row = mysqli_fetch_array($result)) { $items[] = $row; }

// Valores distintos registrados (cada uno es una serie del gráfico)
$valores = array();
$result2 = mysqli_query($link," SELECT valor FROM socio_economica_cf GROUP BY valor ");
while ($row2 = mysqli_fetch_array($result2)) { $valores[] = $row2[0]; }

// Todos los conteos en UNA sola pasada (antes: un COUNT por ítem y valor).
// SUM(valor='x') compara igual que el original (valor='x'), con la misma intercalación.
$cmp = array("'SI'", "'NO'");
foreach ($valores as $v) { $cmp[] = "'".mysqli_real_escape_string($link, (string)$v)."'"; }
$cmp = array_values(array_unique($cmp));
$sel = array();
foreach ($cmp as $i => $lit) { $sel[] = "COALESCE(SUM(valor=$lit),0) AS c$i"; }
$conteos = array(); // $conteos[idsocio_economica][literal] = cantidad
$result_a = mysqli_query($link," SELECT idsocio_economica, ".implode(", ", $sel)." FROM socio_economica_cf GROUP BY idsocio_economica ");
while ($row_a = mysqli_fetch_assoc($result_a)) {
    foreach ($cmp as $i => $lit) { $conteos[$row_a['idsocio_economica']][$lit] = $row_a["c$i"]; }
}
function conteo_socio($conteos, $id, $valor, $link) {
    $lit = "'".mysqli_real_escape_string($link, (string)$valor)."'";
    return isset($conteos[$id][$lit]) ? $conteos[$id][$lit] : 0;
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>CARACTERISTICAS SOCIOECONÓMICAS - NIVEL NACIONAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'column'
        }, 
        title: {
            text: 'CARACTERÍSTICAS SOCIOECONÓMICAS - NIVEL NACIONAL'
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: [

                <?php
$cats = array();
foreach ($items as $it) { $cats[] = "'".$it[1]."'"; }
echo implode(",", $cats);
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
foreach ($valores as $v) {
    $datos = array();
    foreach ($items as $it) { $datos[] = conteo_socio($conteos, $it[0], $v, $link); }
    $series[] = "{ name: '".$v."', data: [".implode(",", $datos)."] }";
}
echo implode(",", $series);
?>
    
    ]
    });
});
		</script>
	</head>
	<body>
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
            $sql = " SELECT idsocio_economica, socio_economica FROM socio_economica ";
            $result = mysqli_query($link,$sql);
            while ($row = mysqli_fetch_array($result)) {
            $res_si = conteo_socio($conteos, $row[0], 'SI', $link);
            $res_no = conteo_socio($conteos, $row[0], 'NO', $link);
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

	</body>
</html>