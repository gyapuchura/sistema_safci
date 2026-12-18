<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = date("Y");

// Ingresos por día en UNA sola consulta (antes: lista de fechas 2 veces + una consulta por cada día)
$dias = array(); // cada elemento: array(fecha, cantidad)
$result = mysqli_query($link," SELECT fecha, COUNT(*) FROM log_login WHERE fecha >= '2024-01-01' GROUP BY fecha ORDER BY fecha ");
while ($row = mysqli_fetch_array($result)) { $dias[] = $row; }
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI CONCURRENCIA DIARIA</title>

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
            text: 'CONCURRENCIA DIARIA SISTEMA MEDI-SAFCI'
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
 <?php
if (count($dias) == 0) {
    echo ",";
} else {
    $cats = array();
    foreach ($dias as $d) {
        $fecha_s = explode('-',$d[0]);
        $cats[] = "'".$fecha_s[2].'/'.$fecha_s[1].'/'.$fecha_s[0]."'";
    }
    echo implode(",", $cats);
}
?>
            ],
            plotBands: [{ // visualize the weekend
                from: 4.5,
                to: 6.5,
                color: 'rgba(68, 170, 213, .2)'
            }]
        },
        yAxis: {
            title: {
                text: 'Login a Sistema'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' Login'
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
            name: 'Ingresos a Sistema',
            data: [

             <?php
if (count($dias) == 0) {
    echo ",";
} else {
    $cifras = array();
    foreach ($dias as $d) { $cifras[] = $d[1]; }
    echo implode(",", $cifras);
}
?>
            ]
        }]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>
<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">ULTIMOS 100 INGRESOS A SISTEMA MEDI-SAFCI</h4>

<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">NOMBRE DEL USUARIO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">MUNICIPIO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">PERFIL DE USUARIO</td>
              <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">FECHA Y HORA DE INGRESO</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    $numero=1;
    $datos_usuario = array(); // un usuario suele repetirse muchas veces en los últimos 100 ingresos: se consulta una sola vez
    $sql =" SELECT idlog_login, usuario, fecha_hora, ip FROM safci_db.log_login ORDER BY idlog_login DESC LIMIT 100 ";
    $result = mysqli_query($link,$sql);
    while ($row = mysqli_fetch_array($result)) {

        $clave_usuario = (string)$row[1];
        if (!array_key_exists($clave_usuario, $datos_usuario)) {
            $sql2 = " SELECT nombre.nombre, nombre.paterno, nombre.materno, departamento.departamento, municipios.municipio, establecimiento_salud.establecimiento_salud, usuarios.perfil ";
            $sql2.= " FROM usuarios, nombre, personal, dato_laboral, departamento, municipios, establecimiento_salud  ";
            $sql2.= " WHERE usuarios.idnombre=nombre.idnombre AND personal.idnombre=nombre.idnombre AND  personal.iddato_laboral=dato_laboral.iddato_laboral ";
            $sql2.= " AND dato_laboral.iddepartamento=departamento.iddepartamento AND dato_laboral.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud  ";
            $sql2.= " AND establecimiento_salud.idmunicipio=municipios.idmunicipio AND usuarios.usuario='".mysqli_real_escape_string($link, $clave_usuario)."' ";
            $result2 = mysqli_query($link,$sql2);
            $datos_usuario[$clave_usuario] = $result2 ? mysqli_fetch_array($result2) : null;
        }
        if ($row2 = $datos_usuario[$clave_usuario]){
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo mb_strtoupper($row2[0]." ".$row2[1]." ".$row2[2]);?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[3];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[4];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[5];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[6];?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <?php echo $row[2];?>
              </td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        }
        $numero=$numero+1;
        }
        ?>
	      </tbody>
    </table>


</body>
</html>