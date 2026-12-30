<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

/* Solo se aceptan fechas AAAA-MM-DD (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

/* Diagnósticos preventivos (CIE Z) por patología y perfil del usuario que los registró, en UNA consulta.
   El perfil sale del cargo VIGENTE (personal.iddato_laboral), igual que en patologias_diario_safci/tele.php:
   cargo 54 = Telesalud, cualquier otro = SAFCI-MISALUD, sin cargo vigente registrado = sin perfil.
   Cada diagnóstico cae en una sola columna, así la suma coincide con el total nacional. */
$sql = " SELECT t.idpatologia, p.patologia, p.cie, SUM(t.cantidad),
                SUM(IF(c.tele = 0, t.cantidad, 0)), SUM(IF(c.tele = 1, t.cantidad, 0))
         FROM ( SELECT d.idpatologia, d.idusuario, COUNT(*) AS cantidad
                FROM diagnostico_psafci d
                JOIN atencion_psafci a ON a.idatencion_psafci = d.idatencion_psafci
                WHERE d.idpatologia IN ( SELECT idpatologia FROM patologia WHERE cie LIKE '%Z%' )
                  AND d.fecha_registro BETWEEN '$inicio' AND '$finalizacion'
                GROUP BY d.idpatologia, d.idusuario ) t
         JOIN patologia p ON p.idpatologia = t.idpatologia
         LEFT JOIN ( SELECT pe.idusuario, MAX(l.idcargo_organigrama = 54) AS tele
                     FROM personal pe
                     JOIN dato_laboral l ON l.iddato_laboral = pe.iddato_laboral AND l.idusuario = pe.idusuario
                     WHERE l.idcargo_organigrama IS NOT NULL
                     GROUP BY pe.idusuario ) c ON c.idusuario = t.idusuario
         GROUP BY t.idpatologia, p.patologia, p.cie
         ORDER BY t.idpatologia ";
$result = mysqli_query($link, $sql);
if (!$result) { exit('No se pudo calcular el reporte.'); }

$filas = array(); $total = array('safci' => 0, 'tele' => 0, 'sin' => 0, 'total' => 0);
while ($row = mysqli_fetch_row($result)) {
    $f = array('id' => (int)$row[0], 'nombre' => $row[1], 'cie' => $row[2], 'safci' => (int)$row[4], 'tele' => (int)$row[5], 'total' => (int)$row[3]);
    $f['sin'] = $f['total'] - $f['safci'] - $f['tele'];
    foreach ($total as $k => $v) { $total[$k] += $f[$k]; }
    $filas[] = $f;
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>REPORTE DIAGNOSTICOS PREVENTIVOS</title>
	</head>
	<body>

<h4 align="center" style="font-family: Arial;">TOTAL NACIONAL DE DIAGNÓSTICOS PREVENTIVOS = <?php echo $total['total'];?></h4>
<h4 align="center" style="font-family: Arial;">DEL <?php echo $f_inicio;?> AL <?php echo $f_finalizacion;?></h4>
<table width="1000" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="400" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">DIAGNÓSTICOS PREVENTIVOS PSAFCI</span></td>
        <td width="50" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">CIE</span></td>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">MÉDICOS SAFCI-MISALUD</span></td>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">MÉDICOS TELE-SALUD</span></td>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">SIN PERFIL</span></td>
        <td width="200" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">TOTAL/DIAG.</span></td>
    </tr>
    <?php foreach ($filas as $k => $f) { ?>
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $k + 1;?></td>
        <td width="315" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $f['nombre'];?></td>
        <td width="50" bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;">
            <a href="patologias_diario_nal_fechas.php?idpatologia=<?php echo $f['id'];?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $f['cie'];?></a>
        </td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;">
            <a href="patologias_diario_safci_fechas.php?idpatologia=<?php echo $f['id'];?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $f['safci'] > 0 ? $f['safci'] : '';?></a>
        </td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;">
            <a href="patologias_diario_tele_fechas.php?idpatologia=<?php echo $f['id'];?>&inicio=<?php echo $inicio;?>&finalizacion=<?php echo $finalizacion;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1420,height=820,scrollbars=YES,top=50,left=200'); return false;"><?php echo $f['tele'] > 0 ? $f['tele'] : '';?></a>
        </td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $f['sin'] > 0 ? $f['sin'] : '';?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $f['total'];?></td>
    </tr>
    <?php } ?>
    <tr>
        <td colspan="3" bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong>TOTAL</strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total['safci'];?></strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total['tele'];?></strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total['sin'];?></strong></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><strong><?php echo $total['total'];?></strong></td>
    </tr>
</table>
<br>

	</body>
</html>