<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* Se convierte a entero para evitar inyeccion SQL */
$idred_salud = isset($_GET['idred_salud']) ? (int)$_GET['idred_salud'] : 0;

$sql_red = " SELECT idred_salud, red_salud FROM red_salud WHERE idred_salud = $idred_salud ";
$result_red = mysqli_query($link,$sql_red);
$row_red = mysqli_fetch_array($result_red);
if (!$row_red) { $row_red = array('', ''); }   // red inexistente: titulos sin nombre, sin avisos de PHP

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

?>
<!DOCTYPE HTML>
<html lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SALUD DE INTEGRANTES DE LA FAMILIA - RED DE SALUD</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
	</head>
	<body>
<!-- PANTALLA DE CARGA BEGIN -->
<style>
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
        border-top: 6px solid #FFA500;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #FFA500;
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
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando SALUD DE LOS INTEGRANTES, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<?php
    // Enviar la pantalla de carga al navegador ANTES de las consultas pesadas
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>
<!-- PANTALLA DE CARGA END -->
<?php
/* OPTIMIZACION: antes la pagina ejecutaba ~70 consultas (una por cada grupo, factor de riesgo, morbilidad
   y celda de discapacidad). Ahora son 4 consultas agrupadas; WITH ROLLUP agrega una fila final con el total.
   CRITERIO (igual que salud_integrantes_grafica_dep.php y los reportes por redes): PERSONAS distintas de
   carpetas CONSOLIDADO; antes se contaban registros y una persona con varios factores se repetia.
   La red se toma de carpeta_familiar (mismo valor que ubicacion_cf en todas las carpetas consolidadas). */
$filtro_cf = " c.estado = 'CONSOLIDADO' AND c.idred_salud = $idred_salud ";

/* Total de integrantes de esas carpetas (misma condición que los grupos): base de los porcentajes de los grupos.
   No se usa la suma de los grupos porque cuenta dos veces a quienes están en más de uno */
$total_integrantes = 0;
$res = mysqli_query($link, " SELECT COUNT(*) FROM carpeta_familiar c
        JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar WHERE $filtro_cf ");
if ($res && ($r = mysqli_fetch_row($res))) { $total_integrantes = (int)$r[0]; }

/* Grupo I: aparentemente sanos */
$aparentemente_sano = 0;
$res = mysqli_query($link, " SELECT COUNT(DISTINCT x.idintegrante_cf) FROM carpeta_familiar c
        JOIN integrante_ap_sano x ON x.idcarpeta_familiar = c.idcarpeta_familiar WHERE $filtro_cf ");
if ($res && ($r = mysqli_fetch_row($res))) { $aparentemente_sano = (int)$r[0]; }

/* Grupo II: por factor de riesgo + total del grupo (fila ROLLUP) */
$fr_cf = array_fill(1, 15, 0); $fr_total = 0;
$res = mysqli_query($link, " SELECT x.idfactor_riesgo_cf, COUNT(DISTINCT x.idintegrante_cf) FROM carpeta_familiar c
        JOIN integrante_factor_riesgo x ON x.idcarpeta_familiar = c.idcarpeta_familiar WHERE $filtro_cf
        GROUP BY x.idfactor_riesgo_cf WITH ROLLUP ");
while ($res && ($r = mysqli_fetch_row($res))) {
    if ($r[0] === null) { $fr_total = (int)$r[1]; } else { $fr_cf[(int)$r[0]] = (int)$r[1]; }
}

/* Grupo III: por morbilidad + total del grupo (fila ROLLUP) */
$mb_cf = array_fill(1, 19, 0); $mb_total = 0;
$res = mysqli_query($link, " SELECT x.idmorbilidad_cf, COUNT(DISTINCT x.idintegrante_cf) FROM carpeta_familiar c
        JOIN integrante_morbilidad x ON x.idcarpeta_familiar = c.idcarpeta_familiar WHERE $filtro_cf
        GROUP BY x.idmorbilidad_cf WITH ROLLUP ");
while ($res && ($r = mysqli_fetch_row($res))) {
    if ($r[0] === null) { $mb_total = (int)$r[1]; } else { $mb_cf[(int)$r[0]] = (int)$r[1]; }
}

/* Grupo IV: por tipo y nivel de discapacidad + total del grupo (fila ROLLUP general) */
$ds_cf = array(); $ds_total = 0;
$res = mysqli_query($link, " SELECT x.idtipo_discapacidad_cf, x.idnivel_discapacidad_cf, COUNT(DISTINCT x.idintegrante_cf) FROM carpeta_familiar c
        JOIN integrante_discapacidad x ON x.idcarpeta_familiar = c.idcarpeta_familiar WHERE $filtro_cf
        GROUP BY x.idtipo_discapacidad_cf, x.idnivel_discapacidad_cf WITH ROLLUP ");
while ($res && ($r = mysqli_fetch_row($res))) {
    if ($r[0] === null) { $ds_total = (int)$r[2]; }
    elseif ($r[1] !== null) { $ds_cf[(int)$r[0]][(int)$r[1]] = (int)$r[2]; }
}

/* Catalogos de discapacidad */
$tipos_ds = array(); $niveles_ds = array();
$res = mysqli_query($link, " SELECT idtipo_discapacidad_cf, tipo_discapacidad_cf FROM tipo_discapacidad_cf ORDER BY idtipo_discapacidad_cf ");
while ($res && ($r = mysqli_fetch_row($res))) { $tipos_ds[(int)$r[0]] = $r[1]; }
$res = mysqli_query($link, " SELECT idnivel_discapacidad_cf, nivel_discapacidad_cf FROM nivel_discapacidad_cf ORDER BY idnivel_discapacidad_cf ");
while ($res && ($r = mysqli_fetch_row($res))) { $niveles_ds[(int)$r[0]] = $r[1]; }
?>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {

    Highcharts.data({
        csv: document.getElementById('grp').innerHTML,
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

            <?php
/* Valores calculados al inicio (consultas agrupadas) */
$factor_riesgo = $fr_total;
$morbilidad    = $mb_total;
$discapacidad  = $ds_total;

$total = $total_integrantes;

$grupo_1       = ($aparentemente_sano*100)/max($total, 1);
$grupo_2       = ($factor_riesgo*100)/max($total, 1);
$grupo_3       = ($morbilidad*100)/max($total, 1);
$grupo_4       = ($discapacidad*100)/max($total, 1);

            ?>

            // Create the chart
            $('#grupo_salud').highcharts({
                chart: {
                    type: 'column'
                },
                title: {
                    text: ' SALUD DE LOS INTEGRANTES DE LA FAMILIA - Red de Salud: <?php echo mb_strtoupper($row_red[1]);?>'
                },
                subtitle: {
                    text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
                },
                xAxis: {
                    type: 'category'
                },
                yAxis: {
                    title: {
                        text: 'PORCENTAJE DE INTEGRANTES'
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
                            format: '{point.y:.2f}%'
                        }
                    }
                },

                tooltip: {
                    headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
                    pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> del total de Integrantes<br/>'
                },

                series: [{
                    name: 'Grupo de Salud',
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

<!-- Data from www.netmarketshare.com. Select Browsers => Desktop share by version. Download as grupo. -->

<pre id="grp" style="display:none">Browser Version	Total Market Share
GRUPO I  APARENTEMENTE SANOS	    <?php echo $grupo_1;?>%
GRUPO II  FACTORES DE RIESGO	<?php echo $grupo_2;?>%
GRUPO III  MORBILIDAD	<?php echo $grupo_3;?>%
GRUPO IV  DISCAPACIDAD	<?php echo $grupo_4;?>%
</pre>

<div id="grupo_salud" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<p style="text-align: center; font-family: Arial; font-size: 11px; color: #666;">
Porcentajes sobre el total de <?php echo number_format($total_integrantes, 0, ',', '.');?> integrantes: una persona puede estar en más de un grupo, por eso los porcentajes no suman 100 %. También puede haber integrantes sin ningún grupo registrado.</p>

</br>
</br>
<!----- FACTORES DE RIESGO BEGIN ------>
 
<script type="text/javascript">
$(function () {

    Highcharts.data({
        csv: document.getElementById('rsgo').innerHTML,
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

            <?php
                /* Valores calculados al inicio; max(,1) evita dividir entre 0 si la red no tiene datos */
                $total = max($total_integrantes, 1);   // porcentajes sobre el total de integrantes
                $sedentarismo    = $fr_cf[1];
                $consume_alcohol = $fr_cf[2];
                $fumar           = $fr_cf[3];
                $drogas          = $fr_cf[4];
                $promiscuidad    = $fr_cf[5];
                $gaseosas        = $fr_cf[6];
                $frituras        = $fr_cf[7];
                $conservas       = $fr_cf[8];
                $golosinas       = $fr_cf[9];
                $sal             = $fr_cf[10];
                $piezas          = $fr_cf[11];
                $menor           = $fr_cf[12];
                $embarazo        = $fr_cf[13];
                $mayor           = $fr_cf[14];
                $otros           = $fr_cf[15];

                $sedentarismo_p    = ($sedentarismo*100)/$total;
                $consume_alcohol_p = ($consume_alcohol*100)/$total;
                $fumar_p           = ($fumar*100)/$total;
                $drogas_p          = ($drogas*100)/$total;
                $promiscuidad_p    = ($promiscuidad*100)/$total;
                $gaseosas_p        = ($gaseosas*100)/$total;
                $frituras_p        = ($frituras*100)/$total;
                $conservas_p       = ($conservas*100)/$total;

                $golosinas_p       = ($golosinas*100)/$total;
                $sal_p             = ($sal*100)/$total;
                $piezas_p          = ($piezas*100)/$total;
                $menor_p           = ($menor*100)/$total;
                $embarazo_p        = ($embarazo*100)/$total;
                $mayor_p       = ($mayor*100)/$total;
                $otros_p       = ($otros*100)/$total;

            ?>
            // Create the chart
            $('#grupo_riesgo').highcharts({
                chart: {
                    type: 'column'
                },
                title: {
                    text: 'GRUPO II - FACTORES DE RIESGO - Red de Salud: <?php echo mb_strtoupper($row_red[1]);?>'
                },
                subtitle: {
                    text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
                },
                xAxis: {
                    type: 'category'
                },
                yAxis: {
                    title: {
                        text: 'PORCENTAJE DE INTEGRANTES'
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
                            format: '{point.y:.2f}%'
                        }
                    }
                },

                tooltip: {
                    headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
                    pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> del total de Integrantes<br/>'
                },

                series: [{
                    name: 'Grupo II',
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
<pre id="rsgo" style="display:none">Browser Version	Total Market Share
SEDENTARISMO	    <?php echo $sedentarismo_p;?>%
CONSUME ALCOHOL  	<?php echo $consume_alcohol_p;?>%
HÁBITO DE FUMAR  	<?php echo $fumar_p;?>%
CONSUMO DE DROGAS ILÍCITAS	<?php echo $drogas_p;?>%
PROMISCUIDAD	    <?php echo $promiscuidad_p;?>%
CONSUME GASEOSAS	<?php echo $gaseosas_p;?>%
CONSUME FRITURAS	<?php echo $frituras_p;?>%
CONSUME CONSERVAS	<?php echo $conservas_p;?>%

CONSUME GOLOSINAS 	<?php echo $golosinas_p;?>%
EXCESO DE SAL   	<?php echo $sal_p;?>%
PIEZAS DENTARIAS INCOMPLETAS O CARIES DENTAL	<?php echo $piezas_p;?>%
MENORES DE CINCO AÑOS	    <?php echo $menor_p;?>%
EMBARAZO	<?php echo $embarazo_p;?>%
MAYOR A SESENTA AÑOS	<?php echo $mayor_p;?>%
OTROS FACTORES DE RIESGO	<?php echo $otros_p;?>%
</pre>

<div id="grupo_riesgo" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<!----- FACTORES DE RIESGO END ------>
</br>
</br>
<!----- MORBILIDAD BEGIN ------>

<script type="text/javascript">
$(function () {

    Highcharts.data({
        csv: document.getElementById('morbilidad').innerHTML,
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
            <?php
                /* Valores calculados al inicio; max(,1) evita dividir entre 0 si la red no tiene datos */
                $total = max($total_integrantes, 1);   // porcentajes sobre el total de integrantes
                $tuberculosis    = $mb_cf[1];
                $sexual          = $mb_cf[2];
                $malaria         = $mb_cf[3];
                $lepra           = $mb_cf[4];
                $leishmaniasis   = $mb_cf[5];
                $chagas          = $mb_cf[6];
                $hepatitis       = $mb_cf[7];
                $cardiovascular  = $mb_cf[8];
                $hipertension    = $mb_cf[9];
                $diabetes        = $mb_cf[10];
                $obesidad        = $mb_cf[11];
                $renal           = $mb_cf[12];
                $reumatica       = $mb_cf[13];
                $pulmonar        = $mb_cf[14];
                $autoinmune      = $mb_cf[15];
                $hematologica    = $mb_cf[16];
                $asma            = $mb_cf[17];
                $cancer          = $mb_cf[18];
                $otra            = $mb_cf[19];

                $tuberculosis_p   = ($tuberculosis*100)/$total;
                $sexual_p         = ($sexual*100)/$total;
                $malaria_p        = ($malaria*100)/$total;
                $lepra_p          = ($lepra*100)/$total;
                $leishmaniasis_p  = ($leishmaniasis*100)/$total;
                $chagas_p         = ($chagas*100)/$total;
                $hepatitis_p      = ($hepatitis*100)/$total;
                $cardiovascular_p = ($cardiovascular*100)/$total;
                $hipertension_p   = ($hipertension*100)/$total;
                $diabetes_p       = ($diabetes*100)/$total;
                $obesidad_p       = ($obesidad*100)/$total;
                $renal_p          = ($renal*100)/$total;
                $reumatica_p      = ($reumatica*100)/$total;
                $pulmonar_p       = ($pulmonar*100)/$total;
                $autoinmune_p     = ($autoinmune*100)/$total;
                $hematologica_p   = ($hematologica*100)/$total;
                $asma_p           = ($asma*100)/$total;
                $cancer_p         = ($cancer*100)/$total;
                $otra_p         = ($otra*100)/$total;

            ?>
            // Create the chart
            $('#grupo_morbilidad').highcharts({
                chart: {
                    type: 'column'
                },
                title: {
                    text: 'GRUPO III - MORBILIDAD - Red de Salud: <?php echo mb_strtoupper($row_red[1]);?>'
                },
                subtitle: {
                    text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
                },
                xAxis: {
                    type: 'category'
                },
                yAxis: {
                    title: {
                        text: 'PORCENTAJE DE INTEGRANTES'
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
                            format: '{point.y:.2f}%'
                        }
                    }
                },

                tooltip: {
                    headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
                    pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> del total de Integrantes<br/>'
                },

                series: [{
                    name: 'Grupo III',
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

            <pre id="morbilidad" style="display:none">Browser Version	Total Market Share
            TUBERCULOSIS	    <?php echo $tuberculosis_p;?>%
            INFECCIÓN DE TRANSMISIÓN SEXUAL 	<?php echo $sexual_p;?>%
            MALARIA 	<?php echo $malaria_p;?>%
            LEPRA	<?php echo $lepra_p;?>%
            LEISHMANIASIS	    <?php echo $leishmaniasis_p;?>%
            CHAGAS	<?php echo $chagas_p;?>%
            HEPATITIS B o C	<?php echo $hepatitis_p;?>%
            ENF. CARDIOVASCULAR	<?php echo $cardiovascular_p;?>%
            HIPERTENSIÓN ARTERIAL 	<?php echo $hipertension_p;?>%
            DIABETES MELLITUS  	<?php echo $diabetes_p;?>%
            OBESIDAD	<?php echo $obesidad_p;?>%
            INSUF. RENAL CRÓNICA	    <?php echo $renal_p;?>%
            ENF. REUMÁTICAS DEFORMANTES	<?php echo $reumatica_p;?>%
            ENF. PULMONAR OBSTRUCTIVA CRÓNICA	<?php echo $pulmonar_p;?>%
            ENF. AUTOINMUNES	<?php echo $autoinmune_p;?>%
            ENF. HEMATOLÓGICAS	    <?php echo $hematologica_p;?>%
            ASMA	<?php echo $asma_p;?>%
            CÁNCER	<?php echo $cancer_p;?>%
            OTRAS ENFERMEDADES CRONICAS	<?php echo $otra_p;?>%
            </pre>

    <div id="grupo_morbilidad" style="min-width: 310px; height: 400px; margin: 0 auto"></div>       

<!----- MORBILIDAD END ------>
</br>
</br>
<!----- DISCAPACIDAD BEGIN ------>

<script type="text/javascript">
$(function () {
    $('#grupo_discapacidad').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'GRUPO IV INTEGRANTES CON DISCAPACIDAD POR TIPO Y NIVEL - Red de Salud: <?php echo mb_strtoupper($row_red[1]);?>'
        },
        subtitle: {
            text: 'Fuente: REGISTRO DE CARPETAS FAMILIARES - SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: <?php echo json_encode(array_values($tipos_ds), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'DISCAPACIDAD - RED DE SALUD al <?php echo $f_emision;?>'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} Integrantes con Discapacidad </b></td></tr>',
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
        series: <?php
$series_ds = array();
foreach ($niveles_ds as $idn => $nivel) {
    $data = array();
    foreach ($tipos_ds as $idt => $tipo) { $data[] = isset($ds_cf[$idt][$idn]) ? $ds_cf[$idt][$idn] : 0; }
    $series_ds[] = array('name' => $nivel, 'data' => $data);
}
echo json_encode($series_ds, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?>
    });
});
		</script>

<div id="grupo_discapacidad" style="min-width: 410px; height: 400px; margin: 0 auto"></div>

<!----- DISCAPACIDAD END ------>


        <script src="../js/salud_integrantes.js"></script>
        <script src="../js/modules/data.js"></script>
        <script src="../js/modules/drilldown.js"></script>
<!-- OCULTAR PANTALLA DE CARGA BEGIN -->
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
<!-- OCULTAR PANTALLA DE CARGA END -->
	</body>
</html>
