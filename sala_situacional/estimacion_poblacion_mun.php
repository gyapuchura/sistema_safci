<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php include("estimacion_poblacion_funciones.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$idmunicipio = isset($_GET['idmunicipio']) ? (int)$_GET['idmunicipio'] : 0;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESTIMACION POBLACIONAL MUNICIPIO</title>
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
</head>
<body class="bloqueado">

<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando ESTIMACIÓN POBLACIONAL, por favor espere...</div>
</div>

<?php
/* Enviamos la pantalla de carga al navegador ANTES de ejecutar las consultas */
if (ob_get_level() == 0) ob_start();
echo str_pad('', 4096); // Relleno de 4KB para forzar el vaciado en servidores con GZIP
ob_flush();
flush();

/* ================= CONSULTAS (optimizadas) ================= */

/* Municipio */
$result = mysqli_query($link, " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio = $idmunicipio ");
$row_mun = $result ? mysqli_fetch_array($result) : null;

/* Grupos etáreos (una sola vez; la tabla puede no existir en algunas bases) */
$grupos = ep_grupos_etareos($link);

/* Establecimientos del municipio */
$establecimientos = array();
if ($row_mun) {
    $sql_est =" SELECT carpeta_familiar.idestablecimiento_salud, establecimiento_salud.establecimiento_salud FROM establecimiento_salud, carpeta_familiar ";
    $sql_est.=" WHERE carpeta_familiar.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idmunicipio = $idmunicipio GROUP BY carpeta_familiar.idestablecimiento_salud ORDER BY establecimiento_salud.establecimiento_salud ";
    $result_est = mysqli_query($link, $sql_est);
    while ($row_est = mysqli_fetch_array($result_est)) {
        $establecimientos[] = $row_est;
    }
}

/* UNA sola consulta en lugar de (establecimientos x grupos x 2) consultas que traían TODAS las filas
   (ver estimacion_poblacion_funciones.php) */
$conteo = array();   // [idestablecimiento][idgenero][edad] => cantidad
if (!empty($establecimientos) && !empty($grupos)) {
    $ids_est = array();
    foreach ($establecimientos as $e) $ids_est[] = $e[0];
    $conteo = ep_conteo_por_edad($link, 'idestablecimiento_salud', $ids_est);
}
?>

<table width="1400" border="0" align="center">
  <tbody>

    <tr>
      <td height="164" colspan="3"><table width="1394" border="0">
        <tbody>

        <?php if ($row_mun) { ?>

          <tr>
            <td width="1">&nbsp;</td>
            <td width="588" style="text-align: center; font-family: 'Helvetica Condensed'; color: #496FDB; font-size: 24px;"><strong>POBLACIÓN POR ESTABLECIMIENTOS MUNICIPIO DE <?php echo htmlspecialchars(mb_strtoupper($row_mun[1]));?></strong></br></td>
            <td width="628">&nbsp;</td>
          </tr>
          <tr>
            <td>&nbsp;</td>
            <td colspan="16" style="font-size: 12px; font-family: Arial;">
              <table width="1400" border="1" cellspacing="0">
              <tbody>
                <tr>
                  <td width="40" style="text-align: center">Nº</td>
                  <td colspan="15" style="text-align: center; font-size: 14px;">ESTABLECIMIENTO DE SALUD</td>
                  </tr>
            <?php
            $numero = 1;
            foreach ($establecimientos as $row_est) {
                $idest = (int)$row_est[0];
            ?>
                <tr>
                  <td rowspan="4" width="40" style="text-align: center"><?php echo $numero;?></td>
                  <td colspan="15" style="text-align: center; font-size: 14px;"><?php echo htmlspecialchars($row_est[1]);?></td>
                  </tr>
            <?php
                ep_filas_unidad($grupos, $conteo, $idest);
                $numero++;
            }
            ?>
              </tbody>
            </table></td>
            </tr>
        <?php } ?>
        </tbody>
      </table></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
    </tr>
        <tr>
      <td>&nbsp;</td>
      <td>
                    <form name="REPORTE_POBLACION" action="estimacion_poblacion_mun_excel.php" method="post">
                        <input type="hidden" name="idmunicipio" value="<?php echo $idmunicipio;?>">
                        <button type="submit" class="btn btn-success">REPORTE POBLACIÓN MUNICIPIO EN EXCEL</button>
                    </form>
      </td>
      <td>&nbsp;</td>
    </tr>
  </tbody>
</table>

<script>
// Ocultamos la pantalla de carga cuando TODO ha cargado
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
</body>
</html>
