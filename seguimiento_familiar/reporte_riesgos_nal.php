<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* ---------------------------------------------------------------------------
   Antes: 1 consulta por riesgo para el gráfico, 3 por riesgo para la tabla y 6 para el
   resumen; varias traían TODAS las filas a PHP solo para contarlas (mysqli_num_rows).
   Ahora: 6 consultas que cuentan en la base de datos, con los MISMOS filtros.
   --------------------------------------------------------------------------- */

/* Riesgos personales (tabla pequeña) */
$riesgos = array();
$result_rp = mysqli_query($link, " SELECT idriesgo_personal_vf, riesgo_personal_vf, color, color_valor FROM riesgo_personal_vf ORDER BY idriesgo_personal_vf ");
while ($row_rp = mysqli_fetch_array($result_rp)) {
    $riesgos[] = $row_rp;
}

/* Seguimientos e integrantes por riesgo (una sola consulta).
   integrantes = integrantes distintos; un idintegrante_cf vacío cuenta como uno más,
   igual que el GROUP BY + mysqli_num_rows de antes. */
$sql_s = " SELECT s.idriesgo_personal_vf, COUNT(s.idseguimiento_cf) AS seguimientos,
                  COUNT(DISTINCT s.idintegrante_cf) + MAX(s.idintegrante_cf IS NULL) AS integrantes
           FROM seguimiento_cf s
           INNER JOIN carpeta_familiar c ON c.idcarpeta_familiar = s.idcarpeta_familiar
           GROUP BY s.idriesgo_personal_vf ";
$result_s = mysqli_query($link, $sql_s);
$seg_riesgo = array();
while ($row_s = mysqli_fetch_assoc($result_s)) {
    $seg_riesgo[$row_s['idriesgo_personal_vf']] = $row_s;
}

/* Visitas planificadas y realizadas por riesgo (una sola consulta).
   Los totales nacionales son la suma de todos los grupos (incluye riesgo vacío, como antes). */
$sql_v = " SELECT s.idriesgo_personal_vf, COUNT(v.idvisita_cf) AS visitas,
                  COALESCE(SUM(v.idestado_visita_cf = '3'), 0) AS realizadas
           FROM visita_cf v
           INNER JOIN seguimiento_cf s ON v.idseguimiento_cf = s.idseguimiento_cf
           INNER JOIN carpeta_familiar c ON c.idcarpeta_familiar = s.idcarpeta_familiar
           GROUP BY s.idriesgo_personal_vf ";
$result_v = mysqli_query($link, $sql_v);
$vis_riesgo = array();
$total_planificadas = 0;
$total_realizadas   = 0;
while ($row_v = mysqli_fetch_assoc($result_v)) {
    $vis_riesgo[$row_v['idriesgo_personal_vf']] = $row_v;
    $total_planificadas += (int)$row_v['visitas'];
    $total_realizadas   += (int)$row_v['realizadas'];
}

/* Resumen nacional: se cuenta en la base de datos en lugar de traer las filas */
$row_t = mysqli_fetch_row(mysqli_query($link, " SELECT COUNT(*) FROM carpeta_familiar WHERE estado='CONSOLIDADO' "));
$carpetizacion = (int)$row_t[0];

$row_t = mysqli_fetch_row(mysqli_query($link, " SELECT COUNT(*) FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND carpeta_familiar.estado='CONSOLIDADO' "));
$integrantes_carpetizados = (int)$row_t[0];

$row_t = mysqli_fetch_row(mysqli_query($link, " SELECT COUNT(DISTINCT seguimiento_cf.idcarpeta_familiar) FROM seguimiento_cf, carpeta_familiar WHERE seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND carpeta_familiar.estado='CONSOLIDADO' "));
$familias_planificadas = (int)$row_t[0];

$row_t = mysqli_fetch_row(mysqli_query($link, " SELECT COUNT(DISTINCT seguimiento_cf.idintegrante_cf) + COALESCE(MAX(seguimiento_cf.idintegrante_cf IS NULL), 0) FROM seguimiento_cf, carpeta_familiar WHERE seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar "));
$integrantes_seguimiento = (int)$row_t[0];

/* Para el % de cumplimiento (misma fórmula que antes) */
$row_pr = array($total_planificadas);
$row_re = array($total_realizadas);

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>RIESGO PERSONAL - NACIONAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'VISITAS FAMILIARES POR RIÉSGO PERSONAL - NIVEL NACIONAL'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: [

<?php 
$txt = array();
foreach ($riesgos as $r) { if ($r[0] != '15') { $txt[] = " '" . $r[1] . "'"; } }
echo implode(",", $txt);
?>
            ],
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'RIÉSGO PERSONAL'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} INTEGRANTES </b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0
            }
        },
        series: [


{ name: 'RIÉSGO PERSONAL',

    data: [
<?php 
$txt = array();
foreach ($riesgos as $r) { if ($r[0] != '15') { $txt[] = isset($seg_riesgo[$r[0]]) ? $seg_riesgo[$r[0]]['seguimientos'] : 0; } }
echo implode(",", $txt);
?>


        ]
}

    
    ]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 400px; height: 420px; margin: 0 auto"></div>


<table width="1000" border="1" align="center" cellspacing="0">
    <tbody>
    <tr>
        <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
        <td width="299" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">RIÉSGO PERSONAL</td>
        <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">SEMAFORIZACIÓN</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° DE INTEGRANTES CON SEGUIMIENTOS PLANIFICADOS</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS PLANIFICADAS A INTEGRANTES A LA FECHA</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS REALIZADAS A INTEGRANTES A LA FECHA</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS NO REALIZADAS A LA FECHA</td>
    </tr>
            <?php 
            $numero3 = 1;
            foreach ($riesgos as $row) {
                $integrantes = isset($seg_riesgo[$row[0]]) ? (int)$seg_riesgo[$row[0]]['integrantes'] : 0;
                $visitas     = isset($vis_riesgo[$row[0]]) ? (int)$vis_riesgo[$row[0]]['visitas']    : 0;
                $visitas_r   = isset($vis_riesgo[$row[0]]) ? (int)$vis_riesgo[$row[0]]['realizadas'] : 0;
                $visitas_nr  = $visitas-$visitas_r;
                ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero3;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[1];?></td>
              <td <?php echo 'bgcolor="#'.$row[3].'" ';?> style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[2];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $integrantes;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <a href="visitas_safci_rp_nal.php?idriesgo_personal_vf=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1200,height=1000,scrollbars=YES'); return false;">
              <?php echo $visitas;?></a>
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <a href="visitas_safci_rp_r_nal.php?idriesgo_personal_vf=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1200,height=1000,scrollbars=YES'); return false;">
              <?php echo $visitas_r;?></a> 
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $visitas_nr;?></td>
	        </tr>
                <?php 
                $numero3=$numero3+1;
                }
                ?>
	      </tbody>
    </table>


<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">INFORME DE VISITAS AL <?php echo $f_emision;?> - NIVEL NACIONAL </h4>
<table width="900" border="0" align="center">
  <tbody>

    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE FAMILIAS CARPETIZADAS =
  <?php echo number_format($carpetizacion, 0, "", "."); ?>
      </span></td>
      <td width="400">

      </td>
    </tr>

        <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE INTEGRANTES CARPETIZADOS =
    <?php echo number_format($integrantes_carpetizados, 0, ".", "."); ?>
      </span></br></br></td>
      <td width="400">

      </td>
    </tr>

    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE FAMILIAS CON PLANIFICACIÓN DE VISITAS =
    <?php echo number_format($familias_planificadas, 0, ".", ".");?>
      </span></td>
      <td width="400">

      </td>
    </tr>
    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE INTEGRANTES CON SEGUIMIENTOS PLANIFICADOS =
    <?php echo number_format($integrantes_seguimiento, 0, ".", ".");?>
      </span></td>
      <td width="400">

      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° TOTAL DE VISITAS PLANIFICADAS =
    <?php echo number_format($total_planificadas, 0, ".", ".")?>
      </span></td>
     <td width="400">
      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° TOTAL DE VISITAS REALIZADAS =
    <?php echo number_format($total_realizadas, 0, ".", ".");?>
      </span></td>
     <td width="400"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">
        % DE CUMPLIMIENTO DE VISITAS = 
        <?php
            $cumplimiento = $row_re[0]*100/$row_pr[0];
            $p_cumplimiento  = number_format($cumplimiento, 2, '.', '.');
            echo $p_cumplimiento;
        ?> % </span>
      </td>
    </tr>
  </tbody>
</table>

            </br>
            </br>

	</body>
</html>