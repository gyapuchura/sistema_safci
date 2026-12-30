<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD e iddepartamento entero (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

$iddepartamento = isset($_GET['iddepartamento']) && is_string($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;
$result  = mysqli_query($link, " SELECT departamento FROM departamento WHERE iddepartamento = $iddepartamento ");
$row_dep = mysqli_fetch_row($result);
if (!$row_dep) { exit('Departamento no v&aacute;lido.'); }
$departamento = $row_dep[0];

/* Patologías elegidas: lista de números separados por comas (la arma reporte_morbilidad_cie.php).
   No usar unserialize() con datos de la URL: permite inyectar objetos */
$ids = isset($_GET['patologias']) && is_string($_GET['patologias']) ? $_GET['patologias'] : '';
if (!preg_match('/\A\d{1,9}(,\d{1,9})*\z/', $ids)) { exit('Debe elegir al menos una patolog&iacute;a.'); }

/* Patologías elegidas (se excluyen los CIE Z), en orden de idpatologia. Todas salen en el tercer gráfico, aunque tengan 0 */
$elegidas = array();
$result = mysqli_query($link, " SELECT idpatologia, patologia, cie FROM patologia WHERE idpatologia IN ($ids) AND cie NOT LIKE '%Z%' ORDER BY idpatologia ");
while ($row = mysqli_fetch_row($result)) { $elegidas[(int)$row[0]] = array('nombre' => $row[1], 'cie' => $row[2]); }

/* Diagnósticos por morbilidad (todos menos los CIE Z) por patología y municipio, en UNA consulta para los 3 gráficos, los totales y la tabla
   (antes: una consulta por cada patología y municipio).
   Vienen ordenados por municipio: ese es el orden de las columnas. */
$sql = " SELECT t.idpatologia, p.patologia, p.cie, m.idmunicipio, m.municipio, t.cantidad FROM (
             SELECT d.idpatologia, a.idmunicipio, COUNT(*) AS cantidad
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             WHERE d.idpatologia IN ( SELECT idpatologia FROM patologia WHERE idpatologia IN ($ids) AND cie NOT LIKE '%Z%' )
               AND a.iddepartamento = $iddepartamento
               AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
             GROUP BY d.idpatologia, a.idmunicipio ) t
         JOIN patologia p ON p.idpatologia = t.idpatologia
         LEFT JOIN municipios m ON m.idmunicipio = t.idmunicipio
         ORDER BY m.municipio, m.idmunicipio ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular el reporte.'); }

$patologias = array(); $municipios = array(); $por_municipio = array(); $diagnostico_dep = 0;
while ($row = mysqli_fetch_row($result)) {
    $id = (int)$row[0];
    if (!isset($patologias[$id])) {
        $patologias[$id] = array('nombre' => $row[1], 'cie' => $row[2], 'total' => 0, 'mun' => array());
    }
    $patologias[$id]['total'] += (int)$row[5];
    $diagnostico_dep += (int)$row[5];
    if ($row[3] !== null) {   // sin municipio válido: suma en el total, pero no tiene columna
        $municipios[(int)$row[3]] = $row[4];
        $patologias[$id]['mun'][(int)$row[3]] = (int)$row[5];
        $por_municipio[(int)$row[3]] = (isset($por_municipio[(int)$row[3]]) ? $por_municipio[(int)$row[3]] : 0) + (int)$row[5];
    }
}

/* De mayor a menor cantidad; a igual cantidad, por idpatologia */
uksort($patologias, function ($a, $b) use ($patologias) {
    return $patologias[$b]['total'] - $patologias[$a]['total'] ?: $a - $b;
});

$categorias = array(); $totales = array();
foreach ($patologias as $p) {
    $categorias[] = $p['nombre'].' - '.$p['cie'];
    $totales[]    = $p['total'];
}

/* Gráfico 2: municipios de mayor a menor; a igual cantidad, por idmunicipio */
uksort($por_municipio, function ($a, $b) use ($por_municipio) { return $por_municipio[$b] - $por_municipio[$a] ?: $a - $b; });
$mun_nombres = array();
foreach ($por_municipio as $idmunicipio => $cantidad) { $mun_nombres[] = $municipios[$idmunicipio]; }

/* El gráfico 3 lleva los municipios por idmunicipio; la tabla, en orden alfabético */
$mun_por_id = $municipios;
ksort($mun_por_id);

/* Gráfico 3: una serie por patología elegida */
$series = array();
foreach ($elegidas as $id => $p) {
    $datos = array();
    foreach ($mun_por_id as $lugar => $nombre) { $datos[] = isset($patologias[$id]['mun'][$lugar]) ? $patologias[$id]['mun'][$lugar] : 0; }
    $series[] = array('name' => $p['nombre'], 'data' => $datos);
}
?>
<!DOCTYPE HTML>
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title>REPORTE DIAGNOSTICOS POR MORBILIDAD</title>

        <script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/highcharts.js"></script>
        <script src="../js/highcharts-3d.js"></script>
        <script src="../js/modules/exporting.js"></script>
    <style type="text/css">
    ${demo.css}
            </style>
            <script type="text/javascript">
    $(function () {
    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'REPORTE DIAGNÓSTICOS POR MORBILIDAD PSAFCI - <?php echo $departamento;?>'
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE);?>,
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            title: {
                text: ' Atenciones por Morbilidad PSAFCI ',
                align: 'high'
            },
            labels: {
                overflow: 'justify'
            }
        },
        tooltip: {
            valueSuffix: ' Diagnósticos'
        },
        plotOptions: {
            bar: {
                dataLabels: {
                    enabled: true
                }
            }
        },
        legend: {
            layout: 'vertical',
            align: 'right',
            verticalAlign: 'top',
            x: -40,
            y: 100,
            floating: true,
            borderWidth: 1,
            backgroundColor: ((Highcharts.theme && Highcharts.theme.legendBackgroundColor) || '#FFFFFF'),
            shadow: true
        },
        credits: {
            enabled: false
        },
      
        series: [{
            name: 'DIAGNÓSTICOS POR MORBILIDAD',
            color: '#E57373',
            data: <?php echo json_encode($totales, JSON_UNESCAPED_UNICODE);?>
        }]
    });
});
        </script>


<!---------- grafica de municipios por porcion CIE 10 --- BEGIN -------->

		<script type="text/javascript">
$(function () {
    $('#municipios').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'ATENCIONES POR MORBILIDAD - <?php echo $departamento;?> '
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: <?php echo json_encode($mun_nombres, JSON_UNESCAPED_UNICODE);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'ATENCIONES POR MORBILIDAD'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} ATENCIONES </b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                dataLabels: { enabled: true } 
            }
         
        },
        series: [{ name: 'Atenciones por Morbilidad', color: '#E57373', data: <?php echo json_encode(array_values($por_municipio), JSON_UNESCAPED_UNICODE);?> }]
    });
});
		</script>

<!---------- grafica de municipios por porcion CIE 10 --- END -------->

<!---------- grafica por patologias y municipios CIE 10 --- BEGIN -------->

<script type="text/javascript">
$(function () {
    $('#patologias').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'ATENCIONES POR MORBILIDAD - <?php echo $departamento;?>'
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-APS del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
        },
        xAxis: {
            categories: <?php echo json_encode(array_values($mun_por_id), JSON_UNESCAPED_UNICODE);?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'ATENCIONES POR MORBILIDAD - <?php echo $departamento;?>'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} ATENCIONES </b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                dataLabels: { enabled: true } 
            }
        },
        series: <?php echo json_encode($series, JSON_UNESCAPED_UNICODE);?>
    });
});

</script>

<!---------- grafica por patologias y municipios CIE 10 --- END -------->

</head>
    <body>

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
        border-top: 6px solid #E57373;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #E57373;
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
    <div class="texto-loader">Procesando ATENCIONES POR MORBILIDAD, por favor espere...</div>
</div>

<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>  

<div id="container" style="min-width: 310px; max-width: 850px; height: <?php echo count($patologias)*70 + 100;?>px; margin: 0 auto"></div>
</br>
<div id="municipios" style="min-width: 510px; height: 400px; margin: 0 auto"></div>
</br>
<div id="patologias" style="min-width: 510px; height: 400px; margin: 0 auto"></div>
</br>
<h4 align="center" style="font-family: Arial;">DIAGNÓSTICOS POR MORBILIDAD DEPARTAMENTO : <?php echo $departamento;?> = <?php echo $diagnostico_dep;?></h4>

<h4 align="center" style="font-family: Arial;">DEL <?php echo $f_inicio;?> AL <?php echo $f_finalizacion;?></h4>
<h4 align="center" style="font-family: Arial;">MUNICIPIOS</h4>
<table width="1400" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="400" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">DIAGNÓSTICOS PSAFCI</span></td>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">CIE</span></td>
        <?php foreach ($municipios as $idmunicipio => $municipio) { ?>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">
            <a href="reporte_morbilidad_mun.php?idmunicipio=<?php echo $idmunicipio;?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>&patologias=<?php echo implode(',', array_keys($elegidas));?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $municipio;?></a></span></td>
        <?php } ?>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">TOTAL</span></td>
    </tr>
    <?php $numero = 1;
    foreach ($patologias as $idpatologia => $p) { ?>
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero++;?></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $p['nombre'];?></td>
        <td width="50" bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $p['cie'];?></td>
        <?php foreach ($municipios as $idmunicipio => $municipio) { ?>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php if (isset($p['mun'][$idmunicipio])) { ?><a href="patologias_diario_mun_fechas.php?idpatologia=<?php echo $idpatologia;?>&idmunicipio=<?php echo $idmunicipio;?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $p['mun'][$idmunicipio];?></a><?php } ?></td>
        <?php } ?>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $p['total'];?></td>
    </tr>
    <?php } ?>
</table>
<br>

<script>
    // Evitamos que el usuario baje por la página mientras carga
    document.body.classList.add('bloqueado');

    // Escuchamos el evento 'load', que se dispara solo cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
            // Animación de desvanecimiento
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500); // Se remueve del DOM tras medio segundo
        }
    });
</script>
    </body>
</html>