<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>CARPETAS FAMILIARES DEPARTAMENTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {

    Highcharts.data({
        csv: document.getElementById('tsv').innerHTML,
        itemDelimiter: '\t',
        parsed: function (columns) {

            var brands = {},
                brandsData = [],
                versions = {},
                drilldownSeries = [];

            // Parse percentage strings
            columns[1] = $.map(columns[1], function (value) {
                if (value.indexOf('%') === value.length - 1) {
                    value = parseFloat(value);
                }
                return value;
            });

            $.each(columns[0], function (i, name) {
                var brand,
                    version;

                if (i > 0) {

                    // Remove special edition notes
                    name = name.split(' -')[0];

                    // Split into brand and version
                    version = name.match(/([0-9]+[\.0-9x]*)/);
                    if (version) {
                        version = version[0];
                    }
                    brand = name.replace(version, '');

                    // Create the main data
                    if (!brands[brand]) {
                        brands[brand] = columns[1][i];
                    } else {
                        brands[brand] += columns[1][i];
                    }

                    // Create the version data
                    if (version !== null) {
                        if (!versions[brand]) {
                            versions[brand] = [];
                        }
                        versions[brand].push(['v' + version, columns[1][i]]);
                    }
                }

            });

            $.each(brands, function (name, y) {
                brandsData.push({
                    name: name,
                    y: y,
                    drilldown: versions[name] ? name : null
                });
            });
            $.each(versions, function (key, value) {
                drilldownSeries.push({
                    name: key,
                    id: key,
                    data: value
                });
            });

            // Create the chart

            <?php
// Carpetas CONSOLIDADAS por departamento en UNA sola consulta (antes: total + una consulta por departamento,
// repetidas en la tabla). El total es la suma de todos los grupos (incluye departamentos fuera de la lista y NULL).
$carpetas_por_dep = array();
$total = 0;
$result_t = mysqli_query($link," SELECT iddepartamento, count(idcarpeta_familiar) FROM carpeta_familiar WHERE estado='CONSOLIDADO' GROUP BY iddepartamento ");
while ($row_t = mysqli_fetch_array($result_t)) {
    $total += $row_t[1];
    if ($row_t[0] !== null) { $carpetas_por_dep[$row_t[0]] = $row_t[1]; }
}
$cpd = function($id) use ($carpetas_por_dep) { return isset($carpetas_por_dep[$id]) ? $carpetas_por_dep[$id] : "0"; };

$beni       = $cpd(1);
$cbba       = $cpd(2);
$chuquisaca = $cpd(3);
$la_paz     = $cpd(4);
$oruro      = $cpd(5);
$pando      = $cpd(6);
$potosi     = $cpd(7);
$santa_cruz = $cpd(8);
$tarija     = $cpd(9);


$beni_p         = ($beni*100)/$total;
$cbba_p         = ($cbba*100)/$total;
$chuquisaca_p   = ($chuquisaca*100)/$total;
$la_paz_p       = ($la_paz*100)/$total;
$oruro_p        = ($oruro*100)/$total;
$pando_p        = ($pando*100)/$total;
$potosi_p       = ($potosi*100)/$total;
$santa_cruz_p   = ($santa_cruz*100)/$total;
$tarija_p       = ($tarija*100)/$total;

?>
            $('#container').highcharts({
                chart: {
                    type: 'column'
                },
                title: {
                    text: 'CANTIDAD DE CARPETAS FAMILIARES POR DEPARTAMENTO'
                },
                subtitle: {
                    text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
                },
                xAxis: {
                    type: 'category'
                },
                yAxis: {
                    title: {
                        text: 'Porcetaje de un total de <?php echo $total;?>'
                    }
                },
                legend: {
                    enabled: false
                },
                plotOptions: {
                    series: {
                        borderWidth: 0,
                        dataLabels: {
                            enabled: true,
                            format: '{point.y:.1f}%'
                        }
                    }
                },

                tooltip: {
                    headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
                    pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> del total<br/>'
                },

                series: [{
                    name: 'Carpetas Familiares',
                    colorByPoint: true,
                    data: brandsData
                }],
                drilldown: {
                    series: drilldownSeries
                }
            });
        }
    });
});


		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/data.js"></script>
<script src="../js/modules/drilldown.js"></script>

<div id="container" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<!-- Data from www.netmarketshare.com. Select Browsers => Desktop share by version. Download as tsv. -->
<pre id="tsv" style="display:none">Browser Version	Total Market Share

BENI	<?php echo $beni_p;?>%
COCHABAMBA	<?php echo $cbba_p;?>%
CHUQUISACA 	<?php echo $chuquisaca_p;?>%
LA PAZ	<?php echo $la_paz_p;?>%
ORURO	<?php echo $oruro_p;?>%
PANDO	<?php echo $pando_p;?>%
POTOSI 	<?php echo $potosi_p;?>%
SANTA CRUZ 	<?php echo $santa_cruz_p;?>%
TARIJA 	<?php echo $tarija_p;?>%
</pre>

<h2 style="text-align: center; font-family: Arial; font-size: 14px; color: #2D56CF;">CANTIDAD DE CARPETAS FAMILIARES POR DEPARTAMENTO </h2>
		<table width="700" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="199" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° CARPETAS FAMILIARES</td>
		      <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">MUNICIPIOS</td>
              <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">REDES DE SALUD</td>
              <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">CFs POR DIA</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    $numero=1; 
    $sql =" SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento !='10' ";
    $result = mysqli_query($link,$sql);
    while ($row = mysqli_fetch_array($result)) {

        $carpetas_d = $cpd($row[0]); // ya calculado arriba
        $carpetas_depto  = number_format($carpetas_d, 0, '.', '.');


    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo $row[1];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $carpetas_depto;?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="carpetas_municipio.php?iddepartamento=<?php echo $row[0];?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=850,height=1000,scrollbars=YES,top=60,left=400'); return false;">MUNICIPIOS</a>
              </td>
              <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="carpetas_red_salud.php?iddepartamento=<?php echo $row[0];?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=850,height=1000,scrollbars=YES,top=60,left=400'); return false;">REDES DE SALUD</a>
              </td>
              <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="../recursos_humanos/carpetas_diarias_departamento.php?iddepartamento=<?php echo $row[0];?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=1400,height=850,scrollbars=YES,top=60,left=400'); return false;">REPORTE DIARIO</a>
              </td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        $numero=$numero+1;
        }
        ?>
	      </tbody>
    </table>


    
<?php
$total_cf  = number_format($total, 0, '.', '.'); // total ya calculado arriba
?>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">TOTAL DE CARPETAS FAMILIARES = <?php echo $total_cf;?> </h4></spam>

<?php
// Municipios, establecimientos y personal distintos en una sola consulta
// (igual que GROUP BY + num_rows: un valor NULL cuenta como un grupo)
$sql_p = " SELECT COUNT(DISTINCT idmunicipio) + COALESCE(MAX(idmunicipio IS NULL),0), ";
$sql_p.= " COUNT(DISTINCT idestablecimiento_salud) + COALESCE(MAX(idestablecimiento_salud IS NULL),0), ";
$sql_p.= " COUNT(DISTINCT idusuario) + COALESCE(MAX(idusuario IS NULL),0) FROM carpeta_familiar WHERE estado='CONSOLIDADO' ";
$row_p = mysqli_fetch_array(mysqli_query($link,$sql_p));
$municipios = $row_p[0];
?>
<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE MUNICIPIOS = <?php echo $municipios;?> </h4></spam>

<?php
$establecimientos_p = $row_p[1];
$establecimientos  = number_format($establecimientos_p, 0, '.', '.');
?>
<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE ESTABLECIMIENTOS DE SALUD = <?php echo $establecimientos;?> </h4></spam>

<?php
$sql_int =" SELECT count(idintegrante_cf) FROM integrante_cf WHERE estado='CONSOLIDADO' ";
$result_int = mysqli_query($link,$sql_int);
$row_int = mysqli_fetch_array($result_int);  
$integrantes_p = $row_int[0];
$integrantes  = number_format($integrantes_p, 0, '.', '.');
?>
<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE INTEGRANTES DE FAMILIA REGISTRADOS = <?php echo $integrantes;?> </h4></spam>

<?php
$personal_p = $row_p[2];
$personal  = number_format($personal_p, 0, '.', '.');

?>
<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE PERSONAL SAFCI REGISTRADOR = <?php echo $personal;?> </h4></spam>

	</body>
</html>
