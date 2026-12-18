<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		  = date("Y-m-d");
$gestion    = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI CARPETAS FAMILIARES - DIA</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">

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
        border-top: 6px solid #FFA500; /* Turquesa corporativo de referencias */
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
    <div class="texto-loader">Procesando REPORTE DE CARPETIZACIÓN DEL DIA, por favor espere...</div>
</div>
<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?> 

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">CARPETAS FAMILIARES GENERADOS HOY <?php echo $f_emision;?></h4>

<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">CÓDIGO</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">FAMILIA</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ÁREA DE INFLUENCIA</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">REGISTRADA POR:</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">FECHA DE REGISTRO:</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    $numero=1; 
    $sql =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, departamento.departamento, municipios.municipio, establecimiento_salud.establecimiento_salud,";
    $sql.=" tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, carpeta_familiar.fecha_registro, carpeta_familiar.hora_registro, carpeta_familiar.estado, carpeta_familiar.idusuario  ";
    $sql.=" FROM carpeta_familiar, departamento, municipios, establecimiento_salud, area_influencia, tipo_area_influencia WHERE carpeta_familiar.iddepartamento=departamento.iddepartamento AND carpeta_familiar.idmunicipio=municipios.idmunicipio ";
    $sql.=" AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia ";
    $sql.=" AND carpeta_familiar.idarea_influencia=area_influencia.idarea_influencia AND carpeta_familiar.fecha_registro='$fecha' ORDER BY carpeta_familiar.hora_registro DESC ";
    $result = mysqli_query($link,$sql);
    $carpetas = array();
    while ($row = mysqli_fetch_array($result)) { $carpetas[] = $row; }

    // Nombres de los registradores en UNA consulta (antes: una consulta por cada carpeta)
    $registradores = array();
    $ids_usr = array();
    foreach ($carpetas as $c) { if ($c[11] !== null && $c[11] !== '') { $ids_usr[intval($c[11])] = true; } }
    if (count($ids_usr) > 0) {
        $sql_r =" SELECT usuarios.idusuario, nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
        $sql_r.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario IN (".implode(",", array_keys($ids_usr)).") ";
        $result_r = mysqli_query($link,$sql_r);
        while ($row_r = mysqli_fetch_array($result_r)) { $registradores[$row_r[0]] = array($row_r[1], $row_r[2], $row_r[3]); }
    }

    foreach ($carpetas as $row) {
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <a href="../carpetas_familiares/imprime_carpeta_familiar.php?idcarpeta_familiar=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1400,height=800,top=50, left=200, scrollbars=YES'); return false;">
              <?php echo $row[1];?></a>  
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[2];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[3];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[4];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo mb_strtoupper($row[5]);?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[6];?> - <?php echo $row[7];?></td>
              <td style="font-size: 12px; font-family: Arial;">
              <?php 
                $row_r = isset($registradores[$row[11]]) ? $registradores[$row[11]] : array(null, null, null);
                echo mb_strtoupper($row_r[0]." ".$row_r[1]." ".$row_r[2]);?>
              </td>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <?php 
                $fecha_r = explode('-',$row[8]);
                $f_registro = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];?>
                <?php echo $f_registro;?> - <?php echo $row[9];?></td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        $numero=$numero+1;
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