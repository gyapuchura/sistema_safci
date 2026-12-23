<?php include("../cabf.php"); ?>
<?php include("../inc.config.php");?>
<?php 
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = isset($_GET['gestion']) ? (int)$_GET['gestion'] : 0;

$idsospecha_diag_deptal = isset($_GET['sospecha_diag_deptal']) ? (int)$_GET['sospecha_diag_deptal'] : 0;
$iddepartamento_ep      = isset($_GET['departamento_ep'])      ? (int)$_GET['departamento_ep']      : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_deptal' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);

$sql_d = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento='$iddepartamento_ep' ";
$result_d = mysqli_query($link,$sql_d);
$row_d = mysqli_fetch_array($result_d);


?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>VIGILANCIA POR DEPARTAMWENTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/highcharts.js"></script>
        <script src="../js/modules/exporting.js"></script>
		<style type="text/css">
${demo.css}
		</style>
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
        border-top: 6px solid #2D55C7; /* Turquesa corporativo de referencias */
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #2D55C7;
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
    <div class="texto-loader">Procesando REPORTE DEPARTAMENTAL, por favor espere...</div>
</div>
<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();

/* ---------------------------------------------------------------------------
   Antes: la lista de semanas se consultaba 2 veces, más 1 consulta SUM por semana,
   1 consulta COUNT de recuperados por semana y 1 consulta SUM por municipio.
   Ahora: 1 recorrido de registros + 2 consultas de recuperados + 1 de nombres de
   municipios, con los MISMOS filtros que la versión anterior.
   --------------------------------------------------------------------------- */

/* UN solo recorrido de los registros de esta sospecha (agrupados por departamento,
   municipio y semana). De aquí salen, con los MISMOS filtros que antes:
   - f_n  : la semana tiene notificaciones de la gestión          -> eje X (semanas)
   - s_r  : suma de cifras según registro_enfermedad.gestion       -> casos por semana
   - f_nc : hay cifras distintas de 0 en notificaciones de la gestión -> lista de municipios
   - s_n  : suma de cifras según notificacion_ep.gestion           -> casos por municipio
   STRAIGHT_JOIN: parte de los registros de la sospecha (índice idsospecha_diag); si MySQL
   parte del departamento, recorre todos sus registros (hasta 8 veces más lento). */
$sql_ep = " SELECT STRAIGHT_JOIN n.iddepartamento, n.idmunicipio, n.semana_ep,
                   MAX(n.gestion = '$gestion') AS f_n,
                   MAX(n.gestion = '$gestion' AND r.cifra != 0) AS f_nc,
                   SUM(CASE WHEN r.gestion = '$gestion' THEN r.cifra END) AS s_r,
                   SUM(CASE WHEN n.gestion = '$gestion' THEN r.cifra END) AS s_n
            FROM registro_enfermedad r
            INNER JOIN notificacion_ep n ON n.idnotificacion_ep = r.idnotificacion_ep
            WHERE r.idsospecha_diag = '$idsospecha_diag_deptal' AND n.estado = 'CONSOLIDADO'
              AND (n.gestion = '$gestion' OR r.gestion = '$gestion')
            GROUP BY n.iddepartamento, n.idmunicipio, n.semana_ep ";
$result_ep = mysqli_query($link, $sql_ep);

$semanas_dep   = array();   // semana => true
$casos_semana  = array();   // semana => suma (solo semanas con cifras)
$mun_con_casos = array();   // idmunicipio => true (municipios del departamento con cifras != 0)
$casos_mun_n   = array();   // idmunicipio => suma (todas las notificaciones de la gestión)
while ($e = mysqli_fetch_assoc($result_ep)) {
    $sem = $e['semana_ep'];
    $mun = $e['idmunicipio'];
    if ($e['iddepartamento'] == $iddepartamento_ep) {
        if ($e['f_n'] == 1)  { $semanas_dep[$sem] = true; }
        if ($e['f_nc'] == 1) { $mun_con_casos[$mun] = true; }
        if ($e['s_r'] !== null) {
            $casos_semana[$sem] = (isset($casos_semana[$sem]) ? $casos_semana[$sem] : 0) + $e['s_r'];
        }
    }
    if ($e['s_n'] !== null && $mun !== null) {
        $casos_mun_n[$mun] = (isset($casos_mun_n[$mun]) ? $casos_mun_n[$mun] : 0) + $e['s_n'];
    }
}
$semanas = array_keys($semanas_dep);
sort($semanas, SORT_NUMERIC);

/* Semanas con seguimiento (serie RECUPERADOS) */
$sql_r = " SELECT seguimiento_ep.idsemana_ep FROM seguimiento_ep, notificacion_ep WHERE seguimiento_ep.idnotificacion_ep=notificacion_ep.idnotificacion_ep  ";
$sql_r.= " AND notificacion_ep.estado='CONSOLIDADO' AND seguimiento_ep.idsospecha_diag='$idsospecha_diag_deptal' AND notificacion_ep.iddepartamento='$iddepartamento_ep' ";
$sql_r.= " AND notificacion_ep.gestion='$gestion' GROUP BY seguimiento_ep.idsemana_ep ";
$result_r = mysqli_query($link,$sql_r);
$semanas_r = array();
while ($row_r = mysqli_fetch_row($result_r)) {
    $semanas_r[] = $row_r[0];
}

/* Recuperados por semana (una sola consulta) */
$sql8 = " SELECT seguimiento_ep.idsemana_ep, count(seguimiento_ep.idseguimiento_ep) FROM seguimiento_ep, notificacion_ep ";
$sql8.= " WHERE seguimiento_ep.idnotificacion_ep=notificacion_ep.idnotificacion_ep AND seguimiento_ep.idestado_paciente='2' AND notificacion_ep.gestion='$gestion' ";
$sql8.= " AND seguimiento_ep.idsospecha_diag='$idsospecha_diag_deptal' AND notificacion_ep.iddepartamento='$iddepartamento_ep' GROUP BY seguimiento_ep.idsemana_ep ";
$result8 = mysqli_query($link,$sql8);
$recuperados_semana = array();
while ($row8 = mysqli_fetch_row($result8)) {
    $recuperados_semana[$row8[0]] = $row8[1];
}

/* Textos para el gráfico (mismo formato que antes; sin datos se imprime "," como antes) */
$js_categorias = array();
$js_casos      = array();
foreach ($semanas as $s) {
    $js_categorias[] = "'SEMANA " . $s . "'";
    $js_casos[]      = isset($casos_semana[$s]) ? $casos_semana[$s] : '';
}
$js_recuperados = array();
foreach ($semanas_r as $s) {
    $js_recuperados[] = isset($recuperados_semana[$s]) ? $recuperados_semana[$s] : 0;
}
$txt_categorias  = count($js_categorias)  ? implode(',', $js_categorias)  : ',';
$txt_casos       = count($js_casos)       ? implode(',', $js_casos)       : ',';
$txt_recuperados = count($js_recuperados) ? implode(',', $js_recuperados) : ',';
?>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'areaspline'
        },
        title: {
            text: 'VIGILANCIA: <?php echo mb_strtoupper($row_sos[1]);?> - DEPARTAMENTO: <?php echo mb_strtoupper($row_d[1]);?> - GESTIÓN <?php echo $gestion;?>'
        },
        legend: {
            layout: 'vertical',
            align: 'left',
            verticalAlign: 'top',
            x: 150,
            y: 100,
            floating: true,
            borderWidth: 1,
            backgroundColor: (Highcharts.theme && Highcharts.theme.legendBackgroundColor) || '#FFFFFF'
        },
        xAxis: {
            categories: [
             <?php echo $txt_categorias; ?>
            ],
            plotBands: [{ // visualize the weekend
                from: 4.5,
                to: 6.5,
                color: 'rgba(68, 170, 213, .2)'
            }]
        },
        yAxis: {
            title: {
                text: 'CASOS REGISTRADOS'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' CASOS '
        },
        credits: {
            enabled: false
        },
        plotOptions: {
            areaspline: {
                fillOpacity: 0.5
            }
        },
        series: [{
            name: 'SOSPECHAS ',
            data: [

             <?php echo $txt_casos; ?>
            ]
        },


{
    name: 'RECUPERADOS',
    data: [

<?php echo $txt_recuperados; ?>
]   }

    ]
    });
});
		</script>
<span style="font-family: Arial"></span>

<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h2 style="text-align: center; font-family: Arial; font-size: 14px; color: #2D56CF;">DEPARTAMENTO DE <?php echo mb_strtoupper($row_d[1]);?></h2>
<h2 style="text-align: center; font-family: Arial; font-size: 14px; color: #2D56CF;">MUNICIPIOS CON SOSPECHAS DE <?php echo mb_strtoupper($row_sos[1]);?></h2>
		<table width="700" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
		      <td width="199" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
              <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° SOSPECHAS</td>
		      <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">REPORTE </td>
		      <td width="121" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">GRUPOS ETAREOS</td>
		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    /* Municipios con casos: salen del recorrido único de arriba ($mun_con_casos y $casos_mun_n).
       Aquí solo se leen sus nombres, en el mismo orden que antes (por nombre de municipio). */
    $municipios_ep = array();
    $casos_mun = array();
    if (count($mun_con_casos) > 0) {
        $ids_mun = array();
        foreach (array_keys($mun_con_casos) as $idm) { $ids_mun[] = (int)$idm; }
        $sql_m = " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio IN (" . implode(',', $ids_mun) . ") ORDER BY municipio ";
        $result_m = mysqli_query($link,$sql_m);
        while ($row_m = mysqli_fetch_array($result_m)) {
            $municipios_ep[] = $row_m;
            $casos_mun[$row_m[0]] = isset($casos_mun_n[$row_m[0]]) ? $casos_mun_n[$row_m[0]] : null;
        }
    }
    $numero_m=1; 
    foreach ($municipios_ep as $row_m) {
        $row_ci = array(isset($casos_mun[$row_m[0]]) ? $casos_mun[$row_m[0]] : null);
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero_m;?></td>
		      <td style="font-size: 12px; font-family: Arial;"><?php echo $row_m[1];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row_ci[0];?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="marco_ep_municipal_gestion.php?idsospecha_diag_mun=<?php echo $idsospecha_diag_deptal;?>&idmunicipio=<?php echo $row_m[0];?>&gestion=<?php echo $gestion?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=1000,height=600,scrollbars=YES,top=60,left=400'); return false;">REPORTE</a>
              </td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="piramide_sospechas_mun_gestion.php?idsospecha_diag_mun=<?php echo $idsospecha_diag_deptal;?>&idmunicipio=<?php echo $row_m[0];?>&gestion=<?php echo $gestion?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=400,scrollbars=YES,top=50,left=300'); return false;">             
              GRUPOS</a>
              </td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        $numero_m=$numero_m+1;
    }
        ?>
	      </tbody>
    </table>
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