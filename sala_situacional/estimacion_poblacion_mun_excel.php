<?php
header('Content-type: application/vnd.ms-excel');
header("Content-Disposition: attachment; filename=REPORTE POBLACION MUNICIPIO.xls");
header("Pragma: no-cache");
header("Expires: 0");?>
<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php include("estimacion_poblacion_funciones.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$idmunicipio = isset($_POST['idmunicipio']) ? (int)$_POST['idmunicipio'] : 0;

/* ================= CONSULTAS (optimizadas; mismo cálculo que la página) ================= */
$result = mysqli_query($link, " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio = $idmunicipio ");
$row_mun = $result ? mysqli_fetch_array($result) : null;

$grupos = ep_grupos_etareos($link);

$establecimientos = array();
if ($row_mun) {
    $sql_est =" SELECT carpeta_familiar.idestablecimiento_salud, establecimiento_salud.establecimiento_salud FROM establecimiento_salud, carpeta_familiar ";
    $sql_est.=" WHERE carpeta_familiar.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.idmunicipio = $idmunicipio GROUP BY carpeta_familiar.idestablecimiento_salud ORDER BY establecimiento_salud.establecimiento_salud ";
    $result_est = mysqli_query($link, $sql_est);
    while ($row_est = mysqli_fetch_array($result_est)) {
        $establecimientos[] = $row_est;
    }
}

$conteo = array();
if (!empty($grupos) && !empty($establecimientos)) {
    $ids = array();
    foreach ($establecimientos as $e) $ids[] = $e[0];
    $conteo = ep_conteo_por_edad($link, 'idestablecimiento_salud', $ids);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESTIMACION POBLACIONAL MUNICIPIO</title>
</head>
<body>


<table width="1400" border="0" align="center">
  <tbody>

    <tr>
      <td height="164" colspan="3"><table width="1394" border="0">
        <tbody>

        <?php if ($row_mun) { ?>

          <tr>
            <td>&nbsp;</td>
            <td colspan="16" style="font-size: 12px; font-family: Arial;">
              <table width="1400" border="1" cellspacing="0">
              <tbody>
                <tr>
                  <td width="40" style="text-align: center">Nº</td>
                  <td colspan="15" style="text-align: center; font-size: 20px;">ESTABLECIMIENTO DE SALUD - MUNICIPIO DE <?php echo htmlspecialchars(mb_strtoupper($row_mun[1]));?></td>
                  </tr>
            <?php
            $numero = 1;
            foreach ($establecimientos as $row_est) {
            ?>
                <tr>
                  <td rowspan="4" width="40" style="text-align: center"><?php echo $numero;?></td>
                  <td colspan="15" style="text-align: center; font-size: 14px;"><?php echo htmlspecialchars($row_est[1]);?></td>
                  </tr>
            <?php
                ep_filas_unidad($grupos, $conteo, (int)$row_est[0]);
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
  </tbody>
</table>

</body>
</html>
