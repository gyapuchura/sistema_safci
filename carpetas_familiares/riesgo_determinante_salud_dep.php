<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	    = date("Y-m-d");
$hora       = date("H:i");
$gestion    = date("Y");


$iddepartamento = isset($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;

$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento='$iddepartamento' ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = mysqli_fetch_array($result_dep);

include("determinantes_nal_funciones.php");
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>EVALUACION RIESGO EN LAS DETERMINANTES DE LA SALUD - DEPARTAMENTAL </title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
	</head>
	<body>
<?php
det_nal_cargando('DETERMINANTES DE LA SALUD');
$sql_t =" SELECT count(idcarpeta_familiar) FROM carpeta_familiar WHERE  estado='CONSOLIDADO' AND iddepartamento='$iddepartamento' ";
$result_t = mysqli_query($link,$sql_t);
$row_t = mysqli_fetch_array($result_t);
$total = (int)$row_t[0];

/* Familias distintas por nivel de riesgo (antes: una consulta por nivel) */
$familias = det_nal_familias_por_riesgo($link, $iddepartamento);

$sin_riesgo       = $familias['SIN RIESGO'];
$riesgo_leve      = $familias['RIESGO LEVE'];
$riesgo_moderado  = $familias['RIESGO MODERADO'];
$riesgo_grave     = $familias['RIESGO GRAVE'];
$riesgo_muy_grave = $familias['RIESGO MUY GRAVE'];

// Sin carpetas consolidadas: 0% en lugar de división entre cero
$divisor = $total > 0 ? $total : 1;
$sin_riesgo_p       = ($sin_riesgo*100)/$divisor;
$riesgo_leve_p      = ($riesgo_leve*100)/$divisor;
$riesgo_moderado_p  = ($riesgo_moderado*100)/$divisor;
$riesgo_grave_p     = ($riesgo_grave*100)/$divisor;
$riesgo_muy_grave_p = ($riesgo_muy_grave*100)/$divisor;

/* Resumen del departamento en una consulta (antes: una por dato).
   MAX(x IS NULL) cuenta las carpetas sin ese dato como un grupo más, igual que el GROUP BY anterior */
$sql_res =" SELECT COUNT(DISTINCT idmunicipio) + MAX(idmunicipio IS NULL), ";
$sql_res.=" COUNT(DISTINCT idestablecimiento_salud) + MAX(idestablecimiento_salud IS NULL), ";
$sql_res.=" COUNT(DISTINCT idusuario) + MAX(idusuario IS NULL) ";
$sql_res.=" FROM carpeta_familiar WHERE estado='CONSOLIDADO' AND iddepartamento='$iddepartamento' ";
$result_res = mysqli_query($link,$sql_res);
$row_res = mysqli_fetch_row($result_res);
$municipios       = (int)$row_res[0];
$establecimientos = (int)$row_res[1];
$personal         = (int)$row_res[2];

$sql_int =" SELECT STRAIGHT_JOIN count(integrante_cf.idintegrante_cf) FROM carpeta_familiar ";
$sql_int.=" INNER JOIN integrante_cf ON integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar ";
$sql_int.=" WHERE carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.iddepartamento='$iddepartamento' ";
$result_int = mysqli_query($link,$sql_int);
$row_int = mysqli_fetch_row($result_int);
$integrantes = $row_int[0];
?>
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

            $('#container').highcharts({
                chart: {
                    type: 'column'
                },
                title: {
                    text: 'RIESGO EN LAS DETERMINANTES DE LA SALUD - DEPARTAMENTO: <?php echo mb_strtoupper($row_dep[1]);?>'
                },
                subtitle: {
                    text: 'Fuente: Módulo de Carpetas Familiares sistema MEDI-SAFCI'
                },
                xAxis: {
                    type: 'category'
                },
                yAxis: {
                    title: {
                        text: 'Porcetaje del Total'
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
                    name: '% de Familias :',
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
<script src="../js/highcharts.js"></script>
<script src="../js/modules/data.js"></script>
<script src="../js/modules/drilldown.js"></script>

<div id="container" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<!-- Data from www.netmarketshare.com. Select Browsers => Desktop share by version. Download as tsv. -->
<pre id="tsv" style="display:none">Evaluacion salud	familiar 
SIN RIESGO EN LAS DETERMINANTES DE LA SALUD	  <?php echo $sin_riesgo_p;?>%
RIESGO LEVE EN LAS DETERMINANTES DE LA SALUD	  <?php echo $riesgo_leve_p;?>%
RIESGO MODERADO EN LAS DETERMINANTES DE LA SALUD	<?php echo $riesgo_moderado_p;?>%
RIESGO GRAVE EN LAS DETERMINANTES DE LA SALUD	<?php echo $riesgo_grave_p;?>%
RIESGO MUY GRAVE EN LAS DETERMINANTES DE LA SALUD	<?php echo $riesgo_muy_grave_p;?>%
</pre>

</br>
</br>
<table width="646" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">EVALUACIÓN DE LAS DETERMINANTES DE LA SALUD</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">%</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">CANTIDAD</span></td>
    </tr>

        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">1</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">FAMILIAS SIN RIESGO</td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo number_format($sin_riesgo_p, 2, '.', '');?></td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $sin_riesgo;?></td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">2</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">FAMILIAS CON RIESGO LEVE</td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo number_format($riesgo_leve_p, 2, '.', '');?></td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $riesgo_leve;?></td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">3</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">FAMILIAS CON RIESGO MODERADO</td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo number_format($riesgo_moderado_p, 2, '.', '');?></td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $riesgo_moderado;?></td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">4</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">FAMILIAS CON RIESGO GRAVE</td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo number_format($riesgo_grave_p, 2, '.', '');?></td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $riesgo_grave;?></td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">5</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">FAMILIAS CON RIESGO MUY GRAVE</td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo number_format($riesgo_muy_grave_p, 2, '.', '');?></td>
            <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $riesgo_muy_grave;?></td>
        </tr> 
    </table>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">TOTAL DE CARPETAS FAMILIARES DEPARTAMENTO = <?php echo $total;?> </h4></span>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE MUNICIPIOS DEL DEPARTAMENTO= <?php echo $municipios;?> </h4></span>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE ESTABLECIMIENTOS DE SALUD EN EL DEPARTAMENTO = <?php echo $establecimientos;?> </h4></span>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE INTEGRANTES DE FAMILIA REGISTRADOS EN EL DEPARTAMENTO= <?php echo $integrantes;?> </h4></span>

<span style="font-family: Arial; font-size: 12px;"><h4 align="center">N° DE PERSONAL SAFCI EN EL DEPARTAMENTO = <?php echo $personal;?> </h4></span>


</br>
</br>

    <table width="646" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">VER DETERMINANTES DE LA SALUD</span></td>

    </tr>

        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">1</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">
            <a href="determinante_servicios_basicos_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=60,left=400'); return false;">     
            SERVICIOS BÁSICOS</a> </td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">2</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">
            <a href="determinante_estructura_vivienda_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=60,left=400'); return false;">    
            ESTRUCTURA DE LA VIVIENDA</a></td>

        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">3</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">
            <a href="determinante_funcionalidad_vivienda_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=60,left=400'); return false;">        
            FUNCIONALIDAD DE LA VIVIENDA</a></td>
        </tr> 
        <tr>
            <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">4</td>
            <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;">
            <a href="determinante_salud_alimentaria_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=60,left=400'); return false;">                       
            SALUD ALIMENTARIA</a></td>
        </tr> 
    </table>

  

<?php echo det_nal_fin_carga(); ?>
	</body>
</html>
