<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = date("Y");

$iddepartamento = (int)($_GET['iddepartamento'] ?? 0);

$sql_dep =" SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento='$iddepartamento'  ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = mysqli_fetch_array($result_dep);

// Carpetas consolidadas por día: una sola consulta para las fechas y las cifras del gráfico (antes, una por cada día)
$fechas = array();
$cifras = array();
$sql = " SELECT fecha_registro, COUNT(*) FROM carpeta_familiar WHERE estado='CONSOLIDADO' AND iddepartamento='$iddepartamento' ";
$sql.= " AND fecha_registro IS NOT NULL GROUP BY fecha_registro ORDER BY fecha_registro ";
$result = mysqli_query($link,$sql);
while ($row = mysqli_fetch_row($result)) {
    $fechas[] = implode('/', array_reverse(explode('-', $row[0])));
    $cifras[] = (int)$row[1];
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI CARPETAS FAMILIARES - DIARIAS - DEPTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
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
        text: 'CARPETAS FAMILIARES POR DÍA - DEPARTAMENTO DE <?php echo $row_dep[1];?>'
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
            categories: <?php echo json_encode($fechas, JSON_UNESCAPED_SLASHES);?>,
            plotBands: [{ // visualize the weekend
                from: 4.5,
                to: 6.5,
                color: 'rgba(68, 170, 213, .2)'
            }]
        },
        yAxis: {
            title: {
                text: 'CARPETAS FAMILIARES DIARIAS'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' Carpetas Familiares'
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
            name: 'Carpetas Familiares',
            data: <?php echo json_encode($cifras);?>
        }]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>
<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">CARPETAS FAMILIARES - DEPARTAMENTO DE <?php echo $row_dep[1];?></h4>

<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">CÓDIGO</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">FAMILIA</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ÁREA DE INFLUENCIA</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">REGISTRADA POR:</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">FECHA DE REGISTRO:</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    $numero=1; 
    // STRAIGHT_JOIN: parte de las carpetas del departamento; el nombre de quien registró viene en la misma consulta
    $sql =" SELECT STRAIGHT_JOIN carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, municipios.municipio, establecimiento_salud.establecimiento_salud,";
    $sql.=" tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, carpeta_familiar.fecha_registro, carpeta_familiar.hora_registro, ";
    $sql.=" nombre.nombre, nombre.paterno, nombre.materno ";
    $sql.=" FROM carpeta_familiar ";
    $sql.=" JOIN municipios ON municipios.idmunicipio=carpeta_familiar.idmunicipio ";
    $sql.=" JOIN establecimiento_salud ON establecimiento_salud.idestablecimiento_salud=carpeta_familiar.idestablecimiento_salud ";
    $sql.=" JOIN area_influencia ON area_influencia.idarea_influencia=carpeta_familiar.idarea_influencia ";
    $sql.=" JOIN tipo_area_influencia ON tipo_area_influencia.idtipo_area_influencia=area_influencia.idtipo_area_influencia ";
    $sql.=" LEFT JOIN usuarios ON usuarios.idusuario=carpeta_familiar.idusuario ";
    $sql.=" LEFT JOIN nombre ON nombre.idnombre=usuarios.idnombre ";
    $sql.=" WHERE carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.iddepartamento='$iddepartamento' ";
    $sql.=" ORDER BY carpeta_familiar.idcarpeta_familiar DESC LIMIT 250 ";
    $result = mysqli_query($link,$sql);
    while ($row = mysqli_fetch_row($result)) {
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <a href="../carpetas_familiares/imprime_carpeta_familiar.php?idcarpeta_familiar=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1400,height=800,top=50, left=200, scrollbars=YES'); return false;">
              <?php echo $row[1];?></a>  
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[2];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[3];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo mb_strtoupper($row[4]);?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[5];?> - <?php echo $row[6];?></td>
              <td style="font-size: 12px; font-family: Arial;">
              <?php echo mb_strtoupper($row[9]." ".$row[10]." ".$row[11]);?>
              </td>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <?php 
                $fecha_r = explode('-',$row[7]);
                $f_registro = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];?>
                <?php echo $f_registro;?> - <?php echo $row[8];?></td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        $numero=$numero+1;
    }
        ?>
	      </tbody>
    </table>

</body>
</html>