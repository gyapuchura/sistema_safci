<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

// Gestiones (una sola vez)
$gestiones = array();
$result = mysqli_query($link," SELECT idgestion_cf, gestion_cf FROM gestion_cf ORDER BY idgestion_cf ");
if ($result) { while ($row = mysqli_fetch_array($result)) { $gestiones[] = $row[1]; } }

// Nacimientos por año en una sola pasada (antes: una consulta por gestión)
$nacimientos = array();
if (count($gestiones) > 0) {
    $sql_a =" SELECT YEAR(nombre.fecha_nac), count(integrante_cf.idintegrante_cf) FROM integrante_cf, nombre WHERE integrante_cf.idnombre=nombre.idnombre ";
    $sql_a.=" AND integrante_cf.estado='CONSOLIDADO' AND nombre.fecha_nac IS NOT NULL GROUP BY YEAR(nombre.fecha_nac) ";
    $result_a = mysqli_query($link,$sql_a);
    while ($row_a = mysqli_fetch_array($result_a)) { $nacimientos[(int)$row_a[0]] = $row_a[1]; }
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>NATALIDAD A NIVEL NACIONAL</title>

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
            text: 'NACIMIENTOS POR GESTIONES - NACIONAL'
        },
        subtitle: {
            text: 'Fuente: REGISTRO DE CARPETAS FAMILIARES SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: [

                <?php
$cats = array();
foreach ($gestiones as $g) { $cats[] = "'".$g."'"; }
echo implode(",", $cats);
?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'NACIMIENTOS '
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} NACIDOS </b></td></tr>',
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


{ name: 'NACIMIENTOS ',

    data: [
<?php
$datos = array();
foreach ($gestiones as $g) {
    if (preg_match('/^[0-9]{4}$/', $g)) {
        $datos[] = isset($nacimientos[(int)$g]) ? $nacimientos[(int)$g] : 0;
    } else {
        // valor de gestión no estándar: se conserva la consulta original
        $sql_a =" SELECT count(integrante_cf.idintegrante_cf) FROM nombre, integrante_cf WHERE integrante_cf.idnombre=nombre.idnombre  ";
        $sql_a.=" AND integrante_cf.estado='CONSOLIDADO' AND nombre.fecha_nac LIKE '$g-%' ";
        $row_a = mysqli_fetch_array(mysqli_query($link,$sql_a));
        $datos[] = $row_a[0];
    }
}
echo implode(",", $datos);
?>


        ]
}

    
    ]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 400px; height: 420px; margin: 0 auto"></div>

	</body>
</html>