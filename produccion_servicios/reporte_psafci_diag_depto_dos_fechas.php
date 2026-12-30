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

/* Diagnósticos preventivos (CIE Z) por patología y municipio, en UNA consulta para el gráfico, los totales y la tabla
   (antes: una consulta por cada patología y municipio).
   Vienen ordenados por municipio: ese es el orden de las columnas. */
$sql = " SELECT t.idpatologia, p.patologia, p.cie, m.idmunicipio, m.municipio, t.cantidad FROM (
             SELECT d.idpatologia, a.idmunicipio, COUNT(*) AS cantidad
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             WHERE d.idpatologia IN ( SELECT idpatologia FROM patologia WHERE cie LIKE '%Z%' )
               AND a.iddepartamento = $iddepartamento
               AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
             GROUP BY d.idpatologia, a.idmunicipio ) t
         JOIN patologia p ON p.idpatologia = t.idpatologia
         LEFT JOIN municipios m ON m.idmunicipio = t.idmunicipio
         ORDER BY m.municipio, m.idmunicipio ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular el reporte.'); }

$patologias = array(); $municipios = array(); $diagnostico_dep = 0;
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
?>
<!DOCTYPE HTML>
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title>REPORTE DIAGNOSTICOS PREVENTIVOS</title>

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
            text: 'REPORTE DIAGNÓSTICOS PREVENTIVOS PSAFCI - <?php echo $departamento;?>'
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
                text: ' Atenciones Preventivas PSAFCI ',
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
            name: 'DIAGNÓSTICOS PREVENTIVOS',
            data: <?php echo json_encode($totales, JSON_UNESCAPED_UNICODE);?>
        }]

    });
});
        </script>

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
        border-top: 6px solid #7cb5ec; /* Turquesa corporativo de referencias */
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #7cb5ec;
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
    <div class="texto-loader">Procesando ATENCIONES PREVENTIVAS, por favor espere...</div>
</div>

<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>  

<div id="container" style="min-width: 310px; max-width: 850px; height: <?php echo count($patologias)*60 + 150;?>px; margin: 0 auto"></div>

<h4 align="center" style="font-family: Arial;">DIAGNÓSTICOS PREVENTIVOS DEPARTAMENTO : <?php echo $departamento;?> = <?php echo $diagnostico_dep;?></h4>

<h4 align="center" style="font-family: Arial;">DEL <?php echo $f_inicio;?> AL <?php echo $f_finalizacion;?></h4>

<h4 align="center" style="font-family: Arial;"><a href="atenciones_preventivas_mun.php?inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>&iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=450,scrollbars=YES,top=60,left=500'); return false;">             
MUNICIPIOS</a></h4>

<h4 align="center" style="font-family: Arial;"><a href="piramide_atenciones_dep.php?inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>&iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=850,scrollbars=YES,top=60,left=500'); return false;">             
POBLACIÓN BENEFICARIA</a></h4>

<table width="1400" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="400" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">DIAGNÓSTICOS PSAFCI</span></td>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">CIE</span></td>
        <?php foreach ($municipios as $idmunicipio => $municipio) { ?>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">
            <a href="reporte_psafci_diag_mun_dos_fechas.php?idmunicipio=<?php echo $idmunicipio;?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $municipio;?></a></span></td>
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