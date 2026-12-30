<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD e idpatologia entero (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

$idpatologia = isset($_GET['idpatologia']) && is_string($_GET['idpatologia']) ? (int)$_GET['idpatologia'] : 0;
$result  = mysqli_query($link, " SELECT patologia, cie FROM patologia WHERE idpatologia = $idpatologia ");
$row_pat = mysqli_fetch_row($result);
if (!$row_pat) { exit('Patolog&iacute;a no v&aacute;lida.'); }

/* Gráfico: diagnósticos por día, en consulta (1) y en visita familiar (2) */
$fechas = array(); $consulta = array(); $visita = array();
$result = mysqli_query($link, " SELECT d.fecha_registro, SUM(a.idtipo_consulta = 1), SUM(a.idtipo_consulta = 2)
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             WHERE d.idpatologia = $idpatologia AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
             GROUP BY d.fecha_registro ORDER BY d.fecha_registro ");
if (!$result) { exit('No se pudo calcular el reporte.'); }
while ($row = mysqli_fetch_row($result)) {
    $fechas[]   = implode('/', array_reverse(explode('-', $row[0])));
    $consulta[] = (int)$row[1];
    $visita[]   = (int)$row[2];
}

/* Tabla: el médico y su cargo salen en la misma consulta (antes eran 2 consultas por cada fila).
   edad = la que tenía al ser atendida (atencion_psafci.edad); cargo = el de mayor idcargo_organigrama del médico (igual que en el cuadro de Excel) */
$filas = mysqli_query($link, " SELECT a.idatencion_psafci, a.codigo, CONCAT_WS(' ', n.nombre, n.paterno, n.materno) AS persona,
                a.edad, g.genero, de.departamento, m.municipio, e.establecimiento_salud,
                tc.tipo_consulta, ta.tipo_atencion, CONCAT_WS(' ', nu.nombre, nu.paterno, nu.materno) AS medico, co.cargo_organigrama,
                a.fecha_registro, a.hora_registro
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             JOIN nombre n ON n.idnombre = a.idnombre
             JOIN genero g ON g.idgenero = n.idgenero
             JOIN departamento de ON de.iddepartamento = a.iddepartamento
             JOIN municipios m ON m.idmunicipio = a.idmunicipio
             JOIN establecimiento_salud e ON e.idestablecimiento_salud = a.idestablecimiento_salud
             JOIN tipo_consulta tc ON tc.idtipo_consulta = a.idtipo_consulta
             JOIN tipo_atencion ta ON ta.idtipo_atencion = a.idtipo_atencion
             LEFT JOIN usuarios u ON u.idusuario = a.idusuario
             LEFT JOIN nombre nu ON nu.idnombre = u.idnombre
             LEFT JOIN ( SELECT l.idusuario, MAX(l.idcargo_organigrama) AS idcargo
                         FROM dato_laboral l
                         JOIN cargo_organigrama c ON c.idcargo_organigrama = l.idcargo_organigrama
                         GROUP BY l.idusuario ) ca ON ca.idusuario = a.idusuario
             LEFT JOIN cargo_organigrama co ON co.idcargo_organigrama = ca.idcargo
             WHERE d.idpatologia = $idpatologia AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
             ORDER BY a.idatencion_psafci DESC, d.iddiagnostico_psafci DESC ");
if (!$filas) { exit('No se pudo calcular el reporte.'); }

function celda($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI ATENCIONES INTEGRALES - DIARIAS</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/highcharts.js"></script>
        <script src="../js/modules/exporting.js"></script>

		<style type="text/css">
        ${demo.css}
		</style>
		<script type="text/javascript">
        $(function () {
            $('#container').highcharts({
        chart: {
            type: 'areaspline'
        },
        title: {
            text: <?php echo json_encode($row_pat[0].' - '.$row_pat[1], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);?>
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI del <?php echo $f_inicio;?> al <?php echo $f_finalizacion;?>'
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
            categories: <?php echo json_encode($fechas, JSON_UNESCAPED_UNICODE);?>,
            plotBands: [{ // visualize the weekend
                from: 4.5,
                to: 6.5,
                color: 'rgba(68, 170, 213, .2)'
            }]
        },
        yAxis: {
            title: {
                text: 'ATENCIONES PSAFCI DIARIAS'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' Atenciones'
        },
        credits: {
            enabled: false
        },
        plotOptions: {
            areaspline: {
                fillOpacity: 0.5
            }
        },
        series: [
            { name: 'EN CONSULTA', data: <?php echo json_encode($consulta, JSON_UNESCAPED_UNICODE);?> },
            { name: 'EN VISITA FAMILIAR', data: <?php echo json_encode($visita, JSON_UNESCAPED_UNICODE);?> }
        ]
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
        border-top: 6px solid #f15c80; /* Turquesa corporativo de referencias */
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #f15c80;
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
    <div class="texto-loader">Procesando DIAGNÓSTICOS DIARIOS, por favor espere...</div>
</div>
<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>  

<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<p style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">
<div align="center">
<form action="reporte_diagnosticos_preventivos_excel.php" method="post">
    <input type="hidden" name="idpatologia" value="<?php echo $idpatologia;?>">
    <input type="hidden" name="inicio" value="<?php echo $inicio;?>">
    <input type="hidden" name="finalizacion" value="<?php echo $finalizacion;?>">
    <button type="submit">DESCARGAR CUADRO EN EXCEL</button>
</form>
</p></div>
</br>
<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">CÓDIGO ATENCIÓN</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">PERSONA ATENDIDA</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">EDAD</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">GENERO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">CONSULTA/VISITA</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">TIPO ATENCIÖN</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">MÉDICO OPERATIVO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">CARGO ORGANIZACIONAL</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">FECHA DE REGISTRO:</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php $numero = 1;
            $estilo = 'style="font-size: 12px; font-family: Arial; text-align: center;"';
            while ($row = mysqli_fetch_assoc($filas)) { ?>
		    <tr>
		      <td <?php echo $estilo;?>><?php echo $numero++;?></td>
              <td <?php echo $estilo;?>>
              <a href="imprime_atencion_psafci.php?idatencion_psafci=<?php echo $row['idatencion_psafci'];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=800,height=900,top=50, left=200, scrollbars=YES'); return false;"><?php echo celda($row['codigo']);?></a></td>
              <td <?php echo $estilo;?>><?php echo celda(mb_strtoupper($row['persona'], 'UTF-8'));?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['edad']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['genero']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['departamento']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['municipio']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['establecimiento_salud']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['tipo_consulta']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['tipo_atencion']);?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo celda(mb_strtoupper($row['medico'], 'UTF-8'));?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo celda($row['cargo_organigrama']);?></td>
		      <td <?php echo $estilo;?>><?php echo implode('/', array_reverse(explode('-', $row['fecha_registro'])));?> - <?php echo celda($row['hora_registro']);?></td>
	        </tr>
            <?php } ?>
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