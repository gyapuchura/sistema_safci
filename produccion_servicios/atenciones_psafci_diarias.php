<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* ---------------------------------------------------------------------------
   Antes: la lista de fechas se consultaba 3 veces, más 2 consultas por fecha que traían
   las filas solo para contarlas; 10 consultas para el resumen; y 2 consultas por cada
   fila de la tabla (hasta 1.000). Ahora: 6 consultas en total, mismos resultados.
   --------------------------------------------------------------------------- */

/* Atenciones por fecha: en consulta (tipo 1) y en visita familiar (tipo 2) */
$sql = " SELECT fecha_registro, SUM(idtipo_consulta='1') AS consulta, SUM(idtipo_consulta='2') AS visita
         FROM atencion_psafci GROUP BY fecha_registro ORDER BY fecha_registro ";
$result = mysqli_query($link,$sql);
$js_fechas   = array();
$js_consulta = array();
$js_visita   = array();
while ($row = mysqli_fetch_assoc($result)) {
    $fecha_s = explode('-',$row['fecha_registro']);
    $js_fechas[] = "'" . $fecha_s[2].'/'.$fecha_s[1].'/'.$fecha_s[0] . "'";
    /* una fecha vacía no coincide con ninguna fila en la consulta por fecha de antes */
    $js_consulta[] = $row['fecha_registro'] === null ? 0 : (int)$row['consulta'];
    $js_visita[]   = $row['fecha_registro'] === null ? 0 : (int)$row['visita'];
}
/* mismo formato que antes: si no hay fechas se imprime "," */
$txt_fechas   = count($js_fechas) ? implode(',', $js_fechas)   : ',';
$txt_consulta = count($js_fechas) ? implode(',', $js_consulta) : ',';
$txt_visita   = count($js_fechas) ? implode(',', $js_visita)   : ',';

/* Resumen: todos los conteos en UNA consulta.
   Municipios, establecimientos y médicos = valores distintos; un valor vacío cuenta como
   uno más, igual que el GROUP BY + mysqli_num_rows de antes. */
$sql_res = " SELECT COUNT(idatencion_psafci) AS total,
                    COALESCE(SUM(idrepeticion ='1'), 0) AS nuevas,
                    COALESCE(SUM(idrepeticion ='2'), 0) AS repetidas,
                    COALESCE(SUM(idtipo_consulta='1'), 0) AS en_consulta,
                    COALESCE(SUM(idtipo_consulta='2'), 0) AS en_visita,
                    COALESCE(SUM(idtipo_atencion='1'), 0) AS morbilidad,
                    COALESCE(SUM(idtipo_atencion='2'), 0) AS preventivas,
                    COUNT(DISTINCT idmunicipio) + COALESCE(MAX(idmunicipio IS NULL), 0) AS municipios,
                    COUNT(DISTINCT idestablecimiento_salud) + COALESCE(MAX(idestablecimiento_salud IS NULL), 0) AS establecimientos,
                    COUNT(DISTINCT idusuario) + COALESCE(MAX(idusuario IS NULL), 0) AS medicos
             FROM atencion_psafci ";
$resumen = mysqli_fetch_assoc(mysqli_query($link, $sql_res));

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI ATENCIONES INTEGRALES - DIARIAS</title>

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
            text: 'ATENCIONES INTEGRALES POR DIA SISTEMA MEDI-SAFCI'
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
             <?php echo $txt_fechas; ?>
            ],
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
            valueSuffix: ' Atenciones integrales'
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
            name: 'EN CONSULTA',
            data: [

             <?php echo $txt_consulta; ?>
            ]
        },
 
        
        {
            name: 'EN VISITA FAMILIAR',
            data: [

             <?php echo $txt_visita; ?>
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
<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">INFORME DE ATENCIONES MÉDICAS PSAFCI AL <?php echo $f_emision;?></h4>
<table width="900" border="0" align="center">
  <tbody>
    <tr>
      <td width="444"><span style="font-family: Arial; font-size: 16px; color: #000000; text-align: center;">N° TOTAL ATENCIONES REGISTRADAS =
          <?php echo number_format($resumen["total"], 0, ".", ".");?>
      </span></td>
      <td width="446">
        <span style="font-family: Arial; font-size: 16px; color: #ff70c6 ; text-align: center;">N° ATENCIONES NUEVAS = 
          <?php echo number_format($resumen["nuevas"], 0, ".", ".");?></span>
      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #008f39 ; text-align: center;">N° ATENCIONES EN CONSULTA = 
          <?php echo number_format($resumen["en_consulta"], 0, ".", ".");?>
      </span></td>
      <td>
        <span style="font-family: Arial; font-size: 16px; color: #ff70c6 ; text-align: center;">N° ATENCIONES REPETIDAS = 
          <?php echo number_format($resumen["repetidas"], 0, ".", ".");?></span>
      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #008f39 ; text-align: center;">N° ATENCIONES EN VISITA FAMILIAR =
          <?php echo number_format($resumen["en_visita"], 0, ".", ".");?>
      </span></td>
      <td>
          <span style="font-family: Arial; font-size: 16px; color: #000000; text-align: center;">N° DE MUNICIPIOS =
          <?php echo $resumen["municipios"];?>
      </td>
    </tr>
        <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° ATENCIONES POR MORBILIDAD =
          <?php echo number_format($resumen["morbilidad"], 0, ".", ".");?>
      </span></td>
      <td>
          <span style="font-family: Arial; font-size: 16px; color: #000000; text-align: center;">N° DE ESTABLECIMIENTOS DE SALUD =
          <?php echo $resumen["establecimientos"];?>
      </td>
    </tr>
    <tr>
      <td><span style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">N° ATENCIONES PREVENTIVAS =
          <?php echo number_format($resumen["preventivas"], 0, ".", ".");?>
      </span></td>
      <td>
          <span style="font-family: Arial; font-size: 16px; color: #000000; text-align: center;">N° DE MÉDICOS =
          <?php echo $resumen["medicos"];?>
      </td>
    </tr>
  </tbody>
</table>
<p style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">&nbsp;</p>


<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">CÓDIGO ATENCIÓN</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">PERSONA ATENDIDA</td>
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
            <?php
    $numero=1;
    $sql =" SELECT atencion_psafci.idatencion_psafci, atencion_psafci.codigo, nombre.nombre, nombre.paterno, nombre.materno, ";
    $sql.=" departamento.departamento, municipios.municipio, establecimiento_salud.establecimiento_salud, tipo_consulta.tipo_consulta,  ";
    $sql.=" tipo_atencion.tipo_atencion,atencion_psafci.fecha_registro, atencion_psafci.hora_registro, atencion_psafci.idusuario  ";
    $sql.=" FROM atencion_psafci, nombre, tipo_consulta, tipo_atencion, departamento, municipios, establecimiento_salud WHERE atencion_psafci.idnombre=nombre.idnombre ";
    $sql.=" AND atencion_psafci.idtipo_consulta=tipo_consulta.idtipo_consulta AND atencion_psafci.iddepartamento=departamento.iddepartamento  ";
    $sql.=" AND atencion_psafci.idmunicipio=municipios.idmunicipio AND atencion_psafci.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud  ";
    $sql.=" AND atencion_psafci.idtipo_atencion=tipo_atencion.idtipo_atencion ORDER BY atencion_psafci.idatencion_psafci DESC  LIMIT 500";
    $result = mysqli_query($link,$sql);
    $filas = array();
    $ids_usuario = array();
    while ($row = mysqli_fetch_array($result)) {
        $filas[] = $row;
        $ids_usuario[(int)$row[12]] = true;
    }

    /* Nombre y cargo de los médicos: 2 consultas para todos (antes 2 por cada fila) */
    $nombre_usuario = array();
    $cargo_usuario  = array();
    if (count($ids_usuario) > 0) {
        $lista_ids = implode(',', array_keys($ids_usuario));

        $sql_r =" SELECT usuarios.idusuario, nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
        $sql_r.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario IN ($lista_ids) ";
        $result_r = mysqli_query($link,$sql_r);
        while ($rr = mysqli_fetch_row($result_r)) {
            if (!isset($nombre_usuario[$rr[0]])) { $nombre_usuario[$rr[0]] = array($rr[1], $rr[2], $rr[3]); }
        }

        /* cargo con el idcargo_organigrama más alto de cada médico (antes: ORDER BY ... DESC LIMIT 1) */
        $sql_c =" SELECT dato_laboral.idusuario, MAX(dato_laboral.idcargo_organigrama) FROM usuarios, dato_laboral, cargo_organigrama  ";
        $sql_c.=" WHERE dato_laboral.idusuario=usuarios.idusuario AND dato_laboral.idcargo_organigrama=cargo_organigrama.idcargo_organigrama ";
        $sql_c.=" AND usuarios.idusuario IN ($lista_ids) GROUP BY dato_laboral.idusuario ";
        $result_c = mysqli_query($link,$sql_c);
        $id_cargo = array();
        while ($rc = mysqli_fetch_row($result_c)) {
            $id_cargo[$rc[0]] = $rc[1];
        }
        if (count($id_cargo) > 0) {
            $result_cn = mysqli_query($link, " SELECT idcargo_organigrama, cargo_organigrama FROM cargo_organigrama WHERE idcargo_organigrama IN (" . implode(',', array_map('intval', array_unique($id_cargo))) . ") ");
            $nombre_cargo = array();
            while ($rn = mysqli_fetch_row($result_cn)) { $nombre_cargo[$rn[0]] = $rn[1]; }
            foreach ($id_cargo as $u => $c) { $cargo_usuario[$u] = isset($nombre_cargo[$c]) ? $nombre_cargo[$c] : null; }
        }
    }

    foreach ($filas as $row) {
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <a href="imprime_atencion_psafci.php?idatencion_psafci=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=800,height=900,top=50, left=200, scrollbars=YES'); return false;">
              <?php echo $row[1];?></a>  
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo mb_strtoupper($row[2]." ".$row[3]." ".$row[4]);?></td>
              </td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[5];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[6];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[7];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[8];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row[9];?></td>
              <td style="font-size: 12px; font-family: Arial;">
              <?php 
                $row_r = isset($nombre_usuario[$row[12]]) ? $nombre_usuario[$row[12]] : array(null, null, null);
                echo mb_strtoupper($row_r[0]." ".$row_r[1]." ".$row_r[2]);?>
              </td>
              <td style="font-size: 12px; font-family: Arial;">
              <?php 
                echo isset($cargo_usuario[$row[12]]) ? $cargo_usuario[$row[12]] : null;?>
            </td>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;">
              <?php 
                $fecha_r = explode('-',$row[10]);
                $f_registro = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];?>
                <?php echo $f_registro;?> - <?php echo $row[11];?></td>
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