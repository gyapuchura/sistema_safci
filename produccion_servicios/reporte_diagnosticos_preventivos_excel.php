<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD e idpatologia entero (evita inyección SQL) */
$inicio       = isset($_POST['inicio']) && is_string($_POST['inicio']) ? $_POST['inicio'] : '';
$finalizacion = isset($_POST['finalizacion']) && is_string($_POST['finalizacion']) ? $_POST['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

$idpatologia = isset($_POST['idpatologia']) && is_string($_POST['idpatologia']) ? (int)$_POST['idpatologia'] : 0;
$result  = mysqli_query($link, " SELECT patologia, cie FROM patologia WHERE idpatologia = $idpatologia ");
$row_pat = mysqli_fetch_row($result);
if (!$row_pat) { exit('Patolog&iacute;a no v&aacute;lida.'); }

/* Tabla: el médico y su cargo salen en la misma consulta (antes eran 2 consultas por cada fila).
   edad = la que tenía al ser atendida (atencion_psafci.edad); cargo = el de mayor idcargo_organigrama del médico (misma consulta que patologias_diario_nal_fechas.php,
   desde donde se descarga: si cambia una, cambiar la otra) */
$filas = mysqli_query($link, " SELECT a.idatencion_psafci, a.codigo, CONCAT_WS(' ', n.nombre, n.paterno, n.materno) AS persona,
                a.edad, g.genero, de.departamento, m.municipio, e.establecimiento_salud,
                tc.tipo_consulta, ta.tipo_atencion, CONCAT_WS(' ', nu.nombre, nu.paterno, nu.materno) AS medico, co.cargo_organigrama,
                a.fecha_registro, a.hora_registro
             FROM diagnostico_psafci d
             JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
             JOIN nombre n ON n.idnombre = a.idnombre
             JOIN genero g ON g.idgenero = n.idgenero
             JOIN departamento de ON de.iddepartamento = a.iddepartamento
             JOIN municipios m ON m.idmunicipio = a.idmunicipio
             JOIN establecimiento_salud e ON e.idestablecimiento_salud = a.idestablecimiento_salud
             JOIN tipo_consulta tc ON tc.idtipo_consulta = a.idtipo_consulta
             JOIN tipo_atencion ta ON ta.idtipo_atencion = a.idtipo_atencion
             LEFT JOIN usuarios u ON u.idusuario = a.idusuario
             LEFT JOIN nombre nu ON nu.idnombre = u.idnombre
             LEFT JOIN ( SELECT l.idusuario, MAX(l.idcargo_organigrama) AS idcargo
                         FROM dato_laboral l
                         JOIN cargo_organigrama c ON c.idcargo_organigrama = l.idcargo_organigrama
                         GROUP BY l.idusuario ) ca ON ca.idusuario = a.idusuario
             LEFT JOIN cargo_organigrama co ON co.idcargo_organigrama = ca.idcargo
             WHERE d.idpatologia = $idpatologia AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
             ORDER BY a.idatencion_psafci DESC, d.iddiagnostico_psafci DESC ");
if (!$filas) { exit('No se pudo calcular el reporte.'); }

$tipo = strpos($row_pat[1], 'Z') !== false ? 'PREVENTIVOS' : 'POR MORBILIDAD';

/* Las cabeceras de Excel van al final: si algo falla antes, el mensaje se ve en el navegador */
header('Content-type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="REPORTE DIAGNOSTICOS PATOLOGIA.xls"');
header('Pragma: no-cache');
header('Expires: 0');

function celda($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REPORTE DIAGNOSTICOS PATOLOGIA</title>
</head>
<body>
    <h2 style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">DIAGNOSTICOS <?php echo $tipo;?></h2>
    <h2 style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;"><?php echo celda($row_pat[0].' - '.$row_pat[1]);?></h2>

    <table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">CÓDIGO ATENCIÓN</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">PERSONA ATENDIDA</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">EDAD</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">GENERO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">MUNICIPIO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">CONSULTA/VISITA</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">TIPO ATENCIÖN</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">MÉDICO OPERATIVO</td>
              <td width="250" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">CARGO ORGANIZACIONAL</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">FECHA DE REGISTRO:</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php $numero = 1;
            $estilo = 'style="font-size: 12px; font-family: Arial; text-align: center;"';
            while ($row = mysqli_fetch_assoc($filas)) { ?>
		    <tr>
		      <td <?php echo $estilo;?>><?php echo $numero++;?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['codigo']);?></td>
              <td <?php echo $estilo;?>><?php echo celda(mb_strtoupper($row['persona'], 'UTF-8'));?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['edad']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['genero']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['departamento']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['municipio']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['establecimiento_salud']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['tipo_consulta']);?></td>
              <td <?php echo $estilo;?>><?php echo celda($row['tipo_atencion']);?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo celda(mb_strtoupper($row['medico'], 'UTF-8'));?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo celda($row['cargo_organigrama']);?></td>
		      <td <?php echo $estilo;?>><?php echo implode('/', array_reverse(explode('-', $row['fecha_registro'])));?> - <?php echo celda($row['hora_registro']);?></td>
	        </tr>
            <?php } ?>
	      </tbody>
    </table>


</body>
</html>