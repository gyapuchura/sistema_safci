<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	    = date("Y-m-d");
$gestion    = date("Y");

$idarea_influencia = $_GET['idarea_influencia'];
$idfactor_riesgo_cf = $_GET['idfactor_riesgo_cf']; 

$sql_area = " SELECT area_influencia.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia FROM area_influencia, tipo_area_influencia ";
$sql_area.= " WHERE area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND area_influencia.idarea_influencia='$idarea_influencia' ";
$result_area = mysqli_query($link,$sql_area);
$row_area = mysqli_fetch_array($result_area);
$area_af = $row_area[1]." ".$row_area[2];

$sql_fr = " SELECT  idfactor_riesgo_cf, factor_riesgo_cf FROM factor_riesgo_cf WHERE idfactor_riesgo_cf='$idfactor_riesgo_cf' ";
$result_fr = mysqli_query($link,$sql_fr);
$row_fr = mysqli_fetch_array($result_fr);
$riesgo = $row_fr[1];

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>DETALLE SALUD DE INTEGRANTES</title>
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
  <h3 style="font-family: Arial; text-align: center;">FACTORES DE RIESGO</h3>
  <h3 style="font-family: Arial; text-align: center; font-size: 18px;"><?php echo mb_strtoupper($riesgo);?></h3>
  <h3 style="font-family: Arial; text-align: center; font-size: 18px;"><?php echo mb_strtoupper($area_af);?></h3>
	<table width="664" border="1" align="center">
	  <tbody>
        <tr>
            <td width="17" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>N°</strong></td>
            <td width="62" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>CÓDIGO</strong></td>
            <td width="62" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>FAMILIA</strong></td>
            <td width="62" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>NOMBRE</strong></td>
            <td width="62" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>PATERNO</strong></td>
            <td width="78" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>MATERNO</strong></td>
            <td width="78" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>EDAD</strong></td>
            <td width="47" style="font-family: Arial; font-size: 12px; text-align: center;"><strong>CARPETA FAMILIAR</strong></td>
        </tr>

        <?php
            $numero=1;
            $sql =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, nombre.nombre, nombre.paterno, nombre.materno, integrante_cf.edad  ";
            $sql.=" FROM carpeta_familiar, integrante_cf, nombre, integrante_factor_riesgo WHERE ";
            $sql.=" integrante_factor_riesgo.idintegrante_cf=integrante_cf.idintegrante_cf AND integrante_cf.idnombre=nombre.idnombre ";
            $sql.=" AND integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND carpeta_familiar.estado='CONSOLIDADO' ";
            $sql.=" AND integrante_factor_riesgo.idfactor_riesgo_cf='$idfactor_riesgo_cf' AND carpeta_familiar.idarea_influencia='$idarea_influencia' ";
            $result = mysqli_query($link,$sql);
            if ($row = mysqli_fetch_array($result)){
            mysqli_field_seek($result,0);
            while ($field = mysqli_fetch_field($result)){
            } do {
            ?>

	    <tr>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $numero;?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row[1];?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row[2];?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo mb_strtoupper($row[3]);?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo mb_strtoupper($row[4]);?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo mb_strtoupper($row[5]);?></td>
	    <td style="font-family: Arial; font-size: 12px; text-align: center;" align="center"><?php echo $row[6];?></td>
        <td style="font-family: Arial; font-size: 12px; text-align: center;">
        <a href="imprime_carpeta_familiar.php?idcarpeta_familiar=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1400,height=800,top=50, left=200, scrollbars=YES'); return false;">
        <?php echo $row[1];?></a> 
        </td>
        </tr>

        <?php
            $numero=$numero+1;  
            }
            while ($row = mysqli_fetch_array($result));
            } else {
            }
            ?>

      </tbody>
    </table>

	<p>&nbsp;</p>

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
