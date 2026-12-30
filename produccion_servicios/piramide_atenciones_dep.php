<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

/* Departamento */
$iddepartamento = isset($_GET['iddepartamento']) && is_string($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;
$result = mysqli_query($link, " SELECT departamento FROM departamento WHERE iddepartamento = $iddepartamento ");
$row_dep = mysqli_fetch_row($result);
if (!$row_dep) { exit('Departamento no v&aacute;lido.'); }
$departamento = $row_dep[0];

/* Grupos etáreos */
$grupos = array();
$result = mysqli_query($link, " SELECT grupo_etareo_cf, min, max FROM grupo_etareo_cf ORDER BY idgrupo_etareo_cf ");
while ($row = mysqli_fetch_row($result)) {
    $grupos[] = array('nombre' => $row[0], 'min' => (int)$row[1], 'max' => (int)$row[2], 'm' => 0, 'f' => 0);
}

/* PERSONAS distintas (idnombre) con atención preventiva (diagnóstico CIE Z) en el rango de fechas de atencion_psafci,
   en el departamento donde se registró la atención. Mismo criterio que piramide_atenciones_nal.php.
   - atencion_psafci.edad es VARCHAR: se convierte a número (edad + 0). Comparada como texto, '35' caía entre '0' y '4'.
   - Cada persona cuenta UNA vez, con su edad en la última atención del rango (la mayor), aunque cumpla años en él. */
$sql = " SELECT p.edad, n.idgenero, COUNT(*) FROM (
             SELECT a.idnombre, MAX(IF(a.edad REGEXP '^[0-9]+$', a.edad + 0, NULL)) AS edad
             FROM atencion_psafci a
             JOIN diagnostico_psafci d ON d.idatencion_psafci = a.idatencion_psafci
             JOIN patologia pa ON pa.idpatologia = d.idpatologia
             WHERE a.fecha_registro BETWEEN '$inicio' AND '$finalizacion' AND pa.cie LIKE '%Z%'
               AND a.iddepartamento = $iddepartamento
             GROUP BY a.idnombre ) p
         JOIN nombre n ON n.idnombre = p.idnombre
         GROUP BY p.edad, n.idgenero ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular la poblaci&oacute;n beneficiaria.'); }

$total_m = 0; $total_f = 0; $sin_clasificar = 0; $mayor = 0;
while ($row = mysqli_fetch_row($result)) {
    $sexo = $row[1] == 2 ? 'm' : ($row[1] == 1 ? 'f' : '');
    $ubicado = false;
    if ($row[0] !== null && $sexo != '') {
        foreach ($grupos as $k => $g) {
            if ($row[0] >= $g['min'] && $row[0] <= $g['max']) {
                $grupos[$k][$sexo] += (int)$row[2];
                $mayor = max($mayor, $grupos[$k][$sexo]);
                $ubicado = true;
                break;
            }
        }
    }
    if (!$ubicado) { $sin_clasificar += (int)$row[2]; }
    elseif ($sexo == 'm') { $total_m += (int)$row[2]; }
    else { $total_f += (int)$row[2]; }
}

$categorias = array(); $masculino = array(); $femenino = array();
foreach ($grupos as $g) {
    $categorias[] = $g['nombre'];
    $masculino[]  = -1 * $g['m'];
    $femenino[]   = $g['f'];
}

/* Límite del eje: total/10, o la barra más larga si no cabe (antes se cortaba) */
$regulador = max(($total_m + $total_f) / 10, ceil($mayor * 1.05), 1);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>POBLACIÓN BENEFICIARIA DEPARTAMENTAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/piramide.js"></script>
        <script src="../js/modules/exporting.js"></script>
		<style type="text/css">
        ${demo.css}
		</style>

		<script type="text/javascript">
        $(function () {
            var categories = <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE);?>;
    $(document).ready(function () {
        $('#container').highcharts({
            chart: {
                type: 'bar'
            },
            title: {
                text: 'POBLACIÓN BENEFICIARIA - ATENCIONES PREVENTIVAS - <?php echo $departamento;?>'
            },
            subtitle: {
                text: 'Fuente: Sistema Integrado MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
            },
            xAxis: [{
                categories: categories,
                reversed: false,
                labels: {
                    step: 0
                }
            }, { // mirror axis on right side
                opposite: true,
                reversed: false,
                categories: categories,
                linkedTo: 0,
                labels: {
                    step: 1
                }
            }],
            yAxis: {
                title: {
                    text: null
                },
                allowDecimals: false,
                labels: {
                    formatter: function () {
                        return Highcharts.numberFormat(Math.abs(this.value), 0);
                    }
                },
                min: -<?php echo $regulador;?>,
                max: <?php echo $regulador;?>
            },

            plotOptions: {
                series: {
                    stacking: 'normal'
                }
            },

            tooltip: {
                formatter: function () {
                    return '<b>' + this.series.name + ',  ' + this.point.category + '</b><br/>' +
                        'Beneficiarios: ' + Highcharts.numberFormat(Math.abs(this.point.y), 0);
                }
            },

            series: [{
                name: 'MASCULINO',
                data: <?php echo json_encode($masculino, JSON_UNESCAPED_UNICODE);?>
            }, {
                name: 'FEMENINO',
                data: <?php echo json_encode($femenino, JSON_UNESCAPED_UNICODE);?>
            }]
        });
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
    <div class="texto-loader">Procesando POBLACIÓN BENEFICIARIA DEPARTAMENTAL, por favor espere...</div>
</div>

<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>    

<div id="container" style="min-width: 410px; max-width: 800px; height: 600px; margin: 0 auto"></div>

<table width="446" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">GRUPO ETÁREO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">MASCULINO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">FEMENINO</span></td>
    </tr>
<?php foreach ($grupos as $k => $g) { ?>
    <tr>
        <td bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $k + 1;?></td>
        <td align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $g['nombre'];?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $g['m'];?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $g['f'];?></td>
    </tr>
<?php } ?>
    <tr>
        <td colspan="2" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><strong>TOTAL</strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total_m;?></strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total_f;?></strong></td>
    </tr>
</table>
<p align="center" style="font-family: Arial; font-size: 12px;">PERSONAS ATENDIDAS: <strong><?php echo $total_m + $total_f + $sin_clasificar;?></strong>
<?php if ($sin_clasificar > 0) { ?><br>(<?php echo $sin_clasificar;?> sin edad o g&eacute;nero v&aacute;lido, no figuran en los grupos)<?php } ?></p>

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
