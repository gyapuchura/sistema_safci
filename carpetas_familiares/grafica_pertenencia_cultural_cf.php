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
		<title>AUTOPERTENENCIA CULTURAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>

		<script type="text/javascript">
$(function () {
    $('#autopertenencia-cultural').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'AUTOPERTENENCIA CULTURAL DE LOS INTEGRANTES DE LA FAMILIA - NIVEL NACIONAL'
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
            name: '% DE INTEGRANTES',
            data: [
                <?php
                    // UNA sola pasada sobre integrante_cf (antes: un COUNT por nación, repetido para gráfico y tabla).
                    //  - conteo por nación: carpeta CONSOLIDADA (sin filtrar el estado del integrante), como el original
                    //  - $total: carpeta CONSOLIDADA e integrante CONSOLIDADO (suma de todos los grupos, incluido idnacion NULL)
                    $total = 0;
                    $conteos = array();
                    $sql = " SELECT integrante_cf.idnacion, count(integrante_cf.idintegrante_cf), COALESCE(SUM(integrante_cf.estado='CONSOLIDADO'),0) ";
                    $sql.= " FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar ";
                    $sql.= " AND carpeta_familiar.estado='CONSOLIDADO' GROUP BY integrante_cf.idnacion ";
                    $result = mysqli_query($link,$sql);
                    while ($row = mysqli_fetch_array($result)) {
                        $total += $row[2];
                        if ($row[0] !== null) { $conteos[$row[0]] = $row[1]; }
                    }

                    // Naciones con integrantes (solo las que existen en la tabla nacion), ordenadas por idnacion
                    $naciones = array();
                    if (count($conteos) > 0) {
                        $ids = implode(",", array_map('intval', array_keys($conteos)));
                        $result = mysqli_query($link," SELECT idnacion, nacion FROM nacion WHERE idnacion IN ($ids) ORDER BY idnacion ");
                        while ($row = mysqli_fetch_array($result)) {
                            $conteo = $conteos[$row[0]];
                            $p_conteo   = ($conteo*100)/$total;
                            $naciones[] = array('nacion' => $row[1], 'conteo' => $conteo, 'porcentaje' => number_format($p_conteo, 2, '.', ''));
                        }
                    }

                    $puntos = array();
                    foreach ($naciones as $na) { $puntos[] = "['".$na['nacion']."', ".$na['porcentaje']."]"; }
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

<div id="autopertenencia-cultural" style="height: 700px"></div>

<table width="646" border="1" align="center" bordercolor="#009999">

    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">NACIÓN</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">%</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">CANTIDAD DE INTEGRANTES</span></td>
    </tr>

<?php
$numeroa = 1;
foreach ($naciones as $na) {
?>
        <tr>
          <td width="21" bgcolor="#FFFFFF"><span class="Estilo8 Estilo1 Estilo2"> <?php echo $numeroa;?> </span></td>
          <td width="315" bgcolor="#FFFFFF"><span class="Estilo8 Estilo1 Estilo2"> <?php echo $na['nacion'];?> </span></td>
          <td bgcolor="#FFFFFF" align="center"><span class="Estilo7"> <?php echo $na['porcentaje'];?> </span></td>
          <td bgcolor="#FFFFFF" align="center"><span class="Estilo7"> <?php echo $na['conteo'];?> </span></td>
        </tr>
        <?php
        $numeroa=$numeroa+1;
}
?>
    </table>

	</body>
</html>
