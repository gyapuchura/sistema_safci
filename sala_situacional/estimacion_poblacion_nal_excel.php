<?php
header('Content-type: application/vnd.ms-excel');
header("Content-Disposition: attachment; filename=REPORTE POBLACION NACIONAL.xls");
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

/* ================= CONSULTAS (optimizadas; mismo cálculo que la página) ================= */
$grupos = ep_grupos_etareos($link);

$departamentos = array();
$result_dep = mysqli_query($link, " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento !='10' ");
while ($row_dep = mysqli_fetch_array($result_dep)) {
    $departamentos[] = $row_dep;
}

$conteo = array();
if (!empty($grupos) && !empty($departamentos)) {
    $ids = array();
    foreach ($departamentos as $d) $ids[] = $d[0];
    $conteo = ep_conteo_por_edad($link, 'iddepartamento', $ids);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESTIMACION POBLACIONAL NACIONAL</title>
</head>
<body>


<table width="1400" border="0" align="center">
  <tbody>

    <tr>
      <td height="164" colspan="3"><table width="1394" border="0">
        <tbody>

          <tr>
            <td>&nbsp;</td>
            <td colspan="16" style="font-size: 12px; font-family: Arial;">
              <table width="1400" border="1" cellspacing="0">
              <tbody>
                <tr>
                  <td width="40" style="text-align: center">Nº</td>
                  <td colspan="15" style="text-align: center; font-size: 14px;">ESTIMACIÓN POBLACIÓNAL POR DEPARTAMENTOS A NIVEL NACIONAL</td>
                  </tr>
            <?php
            $numero = 1;
            foreach ($departamentos as $row_dep) {
            ?>
                <tr>
                  <td rowspan="4" width="40" style="text-align: center"><?php echo $numero;?></td>
                  <td colspan="15" style="text-align: center; font-size: 14px;"><?php echo htmlspecialchars($row_dep[1]);?></td>
                  </tr>
            <?php
                ep_filas_unidad($grupos, $conteo, (int)$row_dep[0]);
                $numero++;
            }
            ?>
              </tbody>
            </table></td>
            </tr>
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
