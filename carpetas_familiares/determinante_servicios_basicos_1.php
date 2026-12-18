<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

?>
<!DOCTYPE HTML> 
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SERVICIOS_BASICOS</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>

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
            text: 'a) ABASTECIMIENTO DE AGUA PARA CONSUMO'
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
                <?php
                    $sql0 = " SELECT count(*) FROM determinante_salud_cf WHERE iddeterminante_salud='1' AND idcat_determinante_salud='1' ";
                    $result0 = mysqli_query($link,$sql0);
                    $row0 = mysqli_fetch_array($result0);
                    $total = $row0[0];

                    // Ítems y su conteo: se calculan UNA sola vez y se reutilizan en el gráfico y en la tabla.
                    // Se mantiene un conteo por ítem (no GROUP BY): con los índices simples de
                    // determinante_salud_cf, MariaDB resuelve cada conteo cruzando índices (rápido),
                    // mientras que un GROUP BY obliga a leer cientos de miles de filas (mucho más lento).
                    $items = array();
                    $sql = " SELECT iditem_determinante_salud, item_determinante_salud FROM item_determinante_salud WHERE iddeterminante_salud='1' AND idcat_determinante_salud='1' ";
                    $result = mysqli_query($link,$sql);
                    while ($row = mysqli_fetch_array($result)) {
                        $sql_c= " SELECT count(*) FROM determinante_salud_cf WHERE iddeterminante_salud='1' AND idcat_determinante_salud='1' AND iditem_determinante_salud='$row[0]' ";
                        $row_c = mysqli_fetch_array(mysqli_query($link,$sql_c));
                        $conteo = $row_c[0];
                        $p_conteo   = ($conteo*100)/$total;
                        $items[] = array('nombre' => $row[1], 'conteo' => $conteo, 'porcentaje' => number_format($p_conteo, 2, '.', ''));
                    }

                    $puntos = array();
                    foreach ($items as $it) { $puntos[] = "['".$it['nombre']."', ".$it['porcentaje']."]"; }
                    echo implode(",", $puntos);
                    ?>
            ]
        }]
    });
});
		</script>

	</head>
	<body>

<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="suministro_agua" style="height: 350px"></div>


<table width="646" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">MANEJO DE LA BASURA</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">%</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">CANTIDAD DE FAMILIAS</span></td>
    </tr>
<?php
                    $numero = 1;
                    foreach ($items as $it) {
                    ?>
                        <tr>
                            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero;?></td>
                            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $it['nombre'];?></td>
                            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $it['porcentaje'];?></td>
                            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $it['conteo'];?></td>
                            </tr>

                        <?php
                        $numero++;
                    }
                    ?>
                    </table>

                    <span style="font-family: Arial; font-size: 12px;"><h4 align="center">FAMILIAS CON REGISTRO DE DETERMINANTES DE SALUD = <?php echo $total;?></h4></spam>

	</body>
</html>
