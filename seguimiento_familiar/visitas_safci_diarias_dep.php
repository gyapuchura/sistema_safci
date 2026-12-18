<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram = date("Ymd");
$fecha 		 = date("Y-m-d");
$gestion   = date("Y");
$mes       = date("m");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

$iddepartamento = mysqli_real_escape_string($link, $_GET['iddepartamento']);

// Imprime una serie del gráfico (columna $col de $dias); sin datos imprime "," como el original
function serie_visitas($dias, $col) {
    if (count($dias) == 0) { echo ","; return; }
    $v = array();
    foreach ($dias as $d) { $v[] = $d[$col]; }
    echo implode(",", $v);
}

$sql_dep =" SELECT iddepartamento, departamento FROM departamento ";
$sql_dep.=" WHERE iddepartamento='$iddepartamento' ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = mysqli_fetch_array($result_dep);

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI VISITAS FAMILIARES - DEPARTAMENTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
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
        border-top: 6px solid #2D55C7;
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
	</head>
	<body class="bloqueado">
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando VISITAS FAMILIARES DEL DEPARTAMENTO, por favor espere...</div>
</div>
<?php
    // Se envía la pantalla de carga al navegador ANTES de ejecutar las consultas
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el envío en servidores con GZIP
    ob_flush();
    flush();

// Visitas por fecha y estado en UNA sola consulta (antes: lista de fechas 4 veces + 3 consultas por fecha)
$dias = array(); // cada elemento: array(fecha, planificadas(1), no_realizadas(2), realizadas(3))
$sql = " SELECT visita_cf.fecha_visita, COALESCE(SUM(visita_cf.idestado_visita_cf='1'),0), COALESCE(SUM(visita_cf.idestado_visita_cf='2'),0), COALESCE(SUM(visita_cf.idestado_visita_cf='3'),0) ";
$sql.= " FROM visita_cf, seguimiento_cf, carpeta_familiar WHERE visita_cf.idseguimiento_cf=seguimiento_cf.idseguimiento_cf ";
$sql.= " AND seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND visita_cf.fecha_visita < '$fecha' ";
$sql.= " AND carpeta_familiar.iddepartamento='$iddepartamento' GROUP BY visita_cf.fecha_visita ORDER BY visita_cf.fecha_visita ";
$result = mysqli_query($link,$sql);
while ($row = mysqli_fetch_array($result)) { $dias[] = $row; }
?>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'areaspline'
        },
        title: {
            text: 'VISITAS DEL MES - <?php echo "DEPARTAMENTO DE : ".$row_dep[1];?> '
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
                text: 'VISITAS SAFCI DIARIAS'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' VISITAS '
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
            {
            name: ' VISITAS PLANIFICADAS',
            data: [

             <?php serie_visitas($dias, 1); ?>
            ]
        },
 
        
        {
            name: ' VISITAS NO REALIZADAS ',
            data: [

             <?php serie_visitas($dias, 2); ?>
            ]
        },
         {
            name: ' VISITAS REALIZADAS',
            data: [

             <?php serie_visitas($dias, 3); ?>
            ]
        },



    ]
    });
});
		</script>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>
<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">INFORME DE VISITAS DEL DEPARTAMENTO AL <?php echo $f_emision;?></h4>
<table width="900" border="0" align="center">
  <tbody>

    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE FAMILIAS CARPETIZADAS =
  <?php
    $row_cf0 = mysqli_fetch_array(mysqli_query($link," SELECT COUNT(*) FROM carpeta_familiar WHERE estado='CONSOLIDADO' AND iddepartamento='$iddepartamento' "));
    $carpetizacion = $row_cf0[0];
    $carpetizacion_nal  = number_format($carpetizacion, 0, '', '.');
    echo $carpetizacion_nal;
  ?>
      </span></td>
      <td width="400">

      </td>
    </tr>

        <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE INTEGRANTES CARPETIZADOS =
    <?php
      $sql_int =" SELECT COUNT(*) FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar  ";
      $sql_int.=" AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.iddepartamento='$iddepartamento'  ";
      $row_int0 = mysqli_fetch_array(mysqli_query($link,$sql_int));
      $integrantes = $row_int0[0];
      $integrantes_cf  = number_format($integrantes, 0, '.', '.');
      echo $integrantes_cf;
    ?>
      </span></br></br></td>
      <td width="400">

      </td>
    </tr>

    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE FAMILIAS CON PLANIFICACIÓN DE VISITAS =
    <?php
    // Familias con planificación e integrantes con seguimiento en una sola consulta
    $sql_cf =" SELECT COUNT(DISTINCT seguimiento_cf.idcarpeta_familiar), count(seguimiento_cf.idseguimiento_cf) FROM seguimiento_cf, carpeta_familiar WHERE seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar  ";
    $sql_cf.=" AND carpeta_familiar.estado='CONSOLIDADO' AND carpeta_familiar.iddepartamento='$iddepartamento' ";
    $row_seg = mysqli_fetch_array(mysqli_query($link,$sql_cf));
    $row_cf = $row_seg[0];
    $seguimientos_cf  = number_format($row_cf, 0, '.', '.');
    echo $seguimientos_cf;?>
      </span></td>
      <td width="400">

      </td>
    </tr>
    <tr>
      <td width="600"><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° DE INTEGRANTES CON SEGUIMIENTOS PLANIFICADOS =
          <?php
    $seguimientos_int  = number_format($row_seg[1], 0, '.', '.');
    echo $seguimientos_int;?>
      </span></td>
      <td width="400">

      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° TOTAL DE VISITAS PLANIFICADAS =
          <?php
    // Planificadas y realizadas en una sola consulta
    $sql_pr =" SELECT count(visita_cf.idvisita_cf), COALESCE(SUM(visita_cf.idestado_visita_cf='3'),0) FROM visita_cf, seguimiento_cf, carpeta_familiar WHERE visita_cf.idseguimiento_cf=seguimiento_cf.idseguimiento_cf  ";
    $sql_pr.=" AND seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND carpeta_familiar.iddepartamento='$iddepartamento'  ";
    $row_prre = mysqli_fetch_array(mysqli_query($link,$sql_pr));
    $row_pr = array($row_prre[0]);
    $row_re = array($row_prre[1]);
    $planificadas  = number_format($row_pr[0], 0, '.', '.');
    echo $planificadas?>
      </span></td>
     <td width="400">
      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° TOTAL DE VISITAS REALIZADAS =
          <?php
    $realizadas  = number_format($row_re[0], 0, '.', '.');
    echo $realizadas;?>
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
                    <form name="REPORTE_VF" action="reporte_visitas_dep_excel.php" method="post">
                      <input type="hidden" name="iddepartamento" value="<?php echo $iddepartamento;?>">
                        <p style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">
                        <button type="submit" class="btn btn-success">REPORTE VISITAS EN EXCEL</button>
                        &nbsp;</p>
                    </form>

<table width="1000" border="1" align="center" cellspacing="0">
    <tbody>
    <tr>
        <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
        <td width="199" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° FAMILIAS CON PLANIFICACIÓN DE VISITAS</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° DE INTEGRANTES CON SEGUIMIENTOS PLANIFICADOS</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS PLANIFICADAS (TOTAL)</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS REALIZADAS (TOTAL)</td>
        <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° VISITAS NO REALIZADAS (TOTAL)</td>
        <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">VISITAS POR ESTABLECIMIENTOS</td>
    </tr>
    <?php
    // Municipios del departamento con seguimientos (igual que el original, ordenados por idmunicipio)
    $municipios = array();
    $sql =" SELECT carpeta_familiar.idmunicipio, municipios.municipio FROM seguimiento_cf, carpeta_familiar, municipios ";
    $sql.=" WHERE seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND carpeta_familiar.idmunicipio=municipios.idmunicipio ";
    $sql.=" AND carpeta_familiar.iddepartamento='$iddepartamento' GROUP BY carpeta_familiar.idmunicipio ";
    $result = mysqli_query($link,$sql);
    while ($row = mysqli_fetch_array($result)) { $municipios[] = $row; }

    // Totales de todos los municipios en 2 consultas (antes: 4 consultas por municipio).
    // Como en el original, los totales se filtran solo por municipio.
    $seg_mun = array();
    $vis_mun = array();
    if (count($municipios) > 0) {
        $ids_mun = array();
        foreach ($municipios as $m) { $ids_mun[] = intval($m[0]); }
        $ids_mun = implode(",", $ids_mun);

        // Familias y integrantes (integrantes: igual que GROUP BY + num_rows; un idintegrante_cf NULL cuenta como un grupo)
        $sql_m = " SELECT carpeta_familiar.idmunicipio, COUNT(DISTINCT seguimiento_cf.idcarpeta_familiar), ";
        $sql_m.= " COUNT(DISTINCT seguimiento_cf.idintegrante_cf) + COALESCE(MAX(seguimiento_cf.idintegrante_cf IS NULL),0) ";
        $sql_m.= " FROM seguimiento_cf, carpeta_familiar WHERE seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar ";
        $sql_m.= " AND carpeta_familiar.idmunicipio IN ($ids_mun) GROUP BY carpeta_familiar.idmunicipio ";
        $result_m = mysqli_query($link,$sql_m);
        while ($row_m = mysqli_fetch_array($result_m)) { $seg_mun[$row_m[0]] = array($row_m[1], $row_m[2]); }

        // Visitas planificadas (total) y realizadas
        $sql_v = " SELECT carpeta_familiar.idmunicipio, COUNT(visita_cf.idvisita_cf), COALESCE(SUM(visita_cf.idestado_visita_cf='3'),0) ";
        $sql_v.= " FROM visita_cf, seguimiento_cf, carpeta_familiar WHERE visita_cf.idseguimiento_cf=seguimiento_cf.idseguimiento_cf ";
        $sql_v.= " AND seguimiento_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar ";
        $sql_v.= " AND carpeta_familiar.idmunicipio IN ($ids_mun) GROUP BY carpeta_familiar.idmunicipio ";
        $result_v = mysqli_query($link,$sql_v);
        while ($row_v = mysqli_fetch_array($result_v)) { $vis_mun[$row_v[0]] = array($row_v[1], $row_v[2]); }
    }

    $numero=1;
    foreach ($municipios as $row) {
        $familias_mun = isset($seg_mun[$row[0]]) ? $seg_mun[$row[0]][0] : 0;
        $integrantes  = isset($seg_mun[$row[0]]) ? $seg_mun[$row[0]][1] : 0;
        $visitas      = isset($vis_mun[$row[0]]) ? $vis_mun[$row[0]][0] : 0;
        $visitas_r    = isset($vis_mun[$row[0]]) ? $vis_mun[$row[0]][1] : 0;
        $visitas_nr = $visitas-$visitas_r;
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo $row[1];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $familias_mun;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $integrantes;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
                <a href="visitas_safci_mes_mun.php?idmunicipio=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1200,height=1000,scrollbars=YES'); return false;">
                <?php echo $visitas;?></a>
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
                <a href="visitas_safci_mes_mun_r.php?idmunicipio=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1200,height=1000,scrollbars=YES'); return false;">
                <?php echo $visitas_r;?></a>
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $visitas_nr;?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="visitas_safci_municipios.php?idmunicipio=<?php echo $row[0];?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=1200,height=800,scrollbars=YES,top=60,left=400'); return false;">ESTABLECIMIENTOS</a>
              </td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        $numero=$numero+1;
        }
        ?>
	      </tbody>
    </table>

<script>
    // Se oculta la pantalla de carga cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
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