<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

/* UNA consulta agrupada por sospecha (antes: total + lista + 1 SUM por sospecha, y todo
   repetido para la tabla: ~120 consultas que recorrían la tabla de registros).
   Mismos filtros que antes: cifra != 0, registro_enfermedad.gestion y notificación CONSOLIDADA.
   STRAIGHT_JOIN: parte de las notificaciones (tabla chica) y lee los registros por su índice. */
$sql_re = " SELECT STRAIGHT_JOIN r.idsospecha_diag, s.sospecha_diag, SUM(r.cifra) AS casos
            FROM notificacion_ep n
            INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
            INNER JOIN sospecha_diag s ON s.idsospecha_diag = r.idsospecha_diag
            WHERE n.estado = 'CONSOLIDADO' AND r.cifra != '0' AND r.gestion = '$gestion'
            GROUP BY r.idsospecha_diag, s.sospecha_diag
            ORDER BY r.idsospecha_diag ";
$result_re = mysqli_query($link, $sql_re);
$sospechas_re = array();
$total = null;
while ($r = mysqli_fetch_assoc($result_re)) {
    $sospechas_re[] = $r;
    $total = ($total === null ? 0 : $total) + $r['casos'];
}
$total_ta = $total;
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>ENFERMEDADES - NIVEL NACIONAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
        ${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    $('#container').highcharts({
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45,
                beta: 0
            }
        },
        title: {
            text: 'PORCENTAJE REGISTRO F302A - NIVEL NACIONAL'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b>'
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                depth: 35,
                dataLabels: {
                    enabled: true,
                    format: '{point.name}'
                }
            }
        },
        series: [{
            type: 'pie',
            name: 'Porcentaje',
            data: [
                <?php
                    $partes = array();
                    foreach ($sospechas_re as $r) {
                        $porcentaje = number_format(($r['casos']*100)/$total, 2, '.', '');
                        $partes[] = "['" . $r['sospecha_diag'] . "', " . $porcentaje . "]";
                    }
                    echo implode(',', $partes);
                ?>

                    ]
        }]
    });
});
		</script>
	</head>
	<body>
<span style="font-size: 12px"></span><span style="font-family: Arial"></span><span style="font-size: 12px"></span><span style="font-size: 12px"></span>
<script src="../js/highcharts.js"></script>
<script src="../js/highcharts-3d.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="height: 600px"></div>

<table width="768" border="1" align="center" bordercolor="#009999">

    <tr>
        <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2" style="font-family: Arial; font-size: 12px;"> N° </td>
        <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2" style="font-family: Arial; font-size: 12px;">REGISTRO EPIDEMIOLÓGICO</td>
        <td width="70" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">CANTIDAD</td>
        <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">  %</td>
        <td width="173" align="center" bgcolor="#FFFFFF" class="Estilo7" style="font-family: Arial; font-size: 12px;">VER</td>
    </tr>

<?php
$numeroa = 1;
foreach ($sospechas_re as $r) {
    $conteoa = $r['casos'];
    $porcentajea = number_format(($conteoa*100)/$total_ta, 2, '.', '');
    $rowa = array($r['idsospecha_diag']);
    $row_ta = array($r['idsospecha_diag'], $r['sospecha_diag']);
?>
        <tr>
          <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2"><?php echo $numeroa;?></td>
          <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2"><?php echo $row_ta[1];?></td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $conteoa;?></td>
          <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $porcentajea;?> %</td>
          <td bgcolor="#FFFFFF" align="center" class="Estilo8 Estilo1 Estilo2">

          <a class="btn btn-primary btn-icon-split" href="marco_ep_nacional.php?sospecha_diag_nal=<?php echo $rowa[0];?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=650,scrollbars=YES,top=50,left=300'); return false;">
        REPORTE NACIONAL</a>
        </td>
        </tr>   
        <?php
        $numeroa=$numeroa+1;
}
?>
        <tr>
          <td width="22" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2">&nbsp;</td>
          <td width="391" bgcolor="#FFFFFF" class="Estilo8 Estilo1 Estilo2">&nbsp;</td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7"><?php echo $total_ta;?></td>
          <td width="78" align="center" bgcolor="#FFFFFF" class="Estilo7"> 100 %</td>
          <td align="center" bgcolor="#FFFFFF" class="Estilo7">&nbsp;</td>
        </tr>
    </table>

	</body>
</html>