<?php include("../cabf.php"); ?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = isset($_GET['gestion']) ? preg_replace('/[^0-9]/', '', $_GET['gestion']) : '';

$idsospecha_diag_mun = isset($_GET['idsospecha_diag_mun']) ? (int)$_GET['idsospecha_diag_mun'] : 0;
$idmunicipio         = isset($_GET['idmunicipio'])         ? (int)$_GET['idmunicipio']         : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_mun' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);

$sql_m = " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio='$idmunicipio' ";
$result_m = mysqli_query($link,$sql_m);
$row_m = mysqli_fetch_array($result_m);

/* ---------------------------------------------------------------------------
   Antes: la lista de semanas se consultaba 2 veces, más 1 consulta SUM por semana,
   1 COUNT de recuperados por semana y 1 SUM por establecimiento (en producción,
   miles de consultas de ~3 s). Ahora: 4 consultas con los MISMOS filtros.
   --------------------------------------------------------------------------- */

/* Semanas y casos por semana en un solo recorrido:
   - f_n : la semana tiene notificaciones de la gestión (n.gestion)  -> eje X
   - s_r : suma de cifras con registro_enfermedad.gestion = gestión  -> casos */
$sql_ep = " SELECT n.semana_ep,
                   MAX(n.gestion = '$gestion') AS f_n,
                   SUM(CASE WHEN r.gestion = '$gestion' THEN r.cifra END) AS s_r
            FROM notificacion_ep n
            INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
            WHERE n.idmunicipio = $idmunicipio AND r.idsospecha_diag = $idsospecha_diag_mun
              AND n.estado = 'CONSOLIDADO' AND (n.gestion = '$gestion' OR r.gestion = '$gestion')
            GROUP BY n.semana_ep
            ORDER BY n.semana_ep ";
$result_ep = mysqli_query($link, $sql_ep);
$semanas = array();
$casos_semana = array();
while ($e = mysqli_fetch_assoc($result_ep)) {
    if ($e['f_n'] == 1) {
        $semanas[] = $e['semana_ep'];
        $casos_semana[$e['semana_ep']] = $e['s_r'];   // null -> vacío, como antes
    }
}

/* Recuperados por semana (antes 1 consulta por semana; la serie usa las mismas semanas del eje X) */
$sql8 = " SELECT seguimiento_ep.idsemana_ep, count(seguimiento_ep.idseguimiento_ep) FROM seguimiento_ep, notificacion_ep ";
$sql8.= " WHERE seguimiento_ep.idnotificacion_ep=notificacion_ep.idnotificacion_ep AND seguimiento_ep.idestado_paciente='2' AND notificacion_ep.gestion='$gestion' ";
$sql8.= " AND seguimiento_ep.idsospecha_diag='$idsospecha_diag_mun' AND notificacion_ep.idmunicipio='$idmunicipio' GROUP BY seguimiento_ep.idsemana_ep ";
$result8 = mysqli_query($link,$sql8);
$recuperados_semana = array();
while ($row8 = mysqli_fetch_row($result8)) {
    $recuperados_semana[$row8[0]] = $row8[1];
}

/* Textos para el gráfico (sin datos se imprime "," como antes) */
$js_categorias = array(); $js_casos = array(); $js_recuperados = array();
foreach ($semanas as $s) {
    $js_categorias[]  = "'SEMANA " . $s . "'";
    $js_casos[]       = $casos_semana[$s];
    $js_recuperados[] = isset($recuperados_semana[$s]) ? $recuperados_semana[$s] : 0;
}
$txt_categorias  = count($js_categorias) ? implode(',', $js_categorias)  : ',';
$txt_casos       = count($js_casos)      ? implode(',', $js_casos)       : ',';
$txt_recuperados = count($js_categorias) ? implode(',', $js_recuperados) : ',';

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>VIGILANCIA POR MUNICIPIO</title>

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
            text: 'VIGILANCIA: <?php echo mb_strtoupper($row_sos[1]);?> - MUNICIPIO: <?php echo mb_strtoupper($row_m[1]);?> - GESTIÓN <?php echo $gestion;?>'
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
             <?php echo $txt_categorias; ?>
            ],
            plotBands: [{ // visualize the weekend
                from: 4.5,
                to: 6.5,
                color: 'rgba(68, 170, 213, .2)'
            }]
        },
        yAxis: {
            title: {
                text: 'CASOS REGISTRADOS'
            }
        },
        tooltip: {
            shared: true,
            valueSuffix: ' CASOS '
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
            name: 'SOSPECHAS ',
            data: [
             <?php echo $txt_casos; ?>
            ]
        },

        {
    name: 'RECUPERADOS',
    data: [
<?php echo $txt_recuperados; ?>
]   }
    
    ]
    });
});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>
<div id="container" style="min-width: 300px; height: 350px; margin: 0 auto"></div>
		<h2 style="text-align: center; font-family: Arial; font-size: 14px; color: #2D56CF;">ESTABLECIMIENTOS CON SOSPECHAS DE <?php echo mb_strtoupper($row_sos[1]);?></h2>
		<table width="700" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
		      <td width="199" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">ESTABLECIMIENTO</td>
              <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">N° SOSPECHAS</td>
		      <td width="101" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">REPORTE </td>
		      <td width="121" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">GRUPOS ETAREOS</td>
		      <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>
	        </tr>
            <?php
    $numero=1; 
    $sql =" SELECT notificacion_ep.idestablecimiento_salud, establecimiento_salud.establecimiento_salud FROM notificacion_ep, registro_enfermedad, establecimiento_salud ";
    $sql.=" WHERE registro_enfermedad.idnotificacion_ep=notificacion_ep.idnotificacion_ep AND notificacion_ep.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND notificacion_ep.estado='CONSOLIDADO' AND registro_enfermedad.cifra !='0' ";
    $sql.=" AND registro_enfermedad.idsospecha_diag='$idsospecha_diag_mun' AND notificacion_ep.gestion='$gestion' AND notificacion_ep.idmunicipio='$idmunicipio' GROUP BY notificacion_ep.idestablecimiento_salud ORDER BY establecimiento_salud.establecimiento_salud ";
    $result = mysqli_query($link,$sql);
    $estabs_ep = array();
    while ($row = mysqli_fetch_array($result)) { $estabs_ep[] = $row; }

    /* Casos por establecimiento en UNA consulta (antes 1 por establecimiento), mismos filtros:
       toda la gestión del establecimiento, sin filtrar municipio ni cifra */
    $casos_estab = array();
    if (count($estabs_ep) > 0) {
        $ids_e = array();
        foreach ($estabs_ep as $row) { $ids_e[] = (int)$row[0]; }
        $sql_c =" SELECT notificacion_ep.idestablecimiento_salud, sum(registro_enfermedad.cifra) FROM notificacion_ep, registro_enfermedad ";
        $sql_c.=" WHERE registro_enfermedad.idnotificacion_ep=notificacion_ep.idnotificacion_ep  ";
        $sql_c.=" AND notificacion_ep.estado='CONSOLIDADO' AND registro_enfermedad.idsospecha_diag='$idsospecha_diag_mun' ";
        $sql_c.=" AND notificacion_ep.gestion='$gestion' AND notificacion_ep.idestablecimiento_salud IN (" . implode(',', $ids_e) . ") ";
        $sql_c.=" GROUP BY notificacion_ep.idestablecimiento_salud ";
        $result_c = mysqli_query($link,$sql_c);
        while ($rc = mysqli_fetch_row($result_c)) { $casos_estab[$rc[0]] = $rc[1]; }
    }
    foreach ($estabs_ep as $row) {
        $row_c = array(isset($casos_estab[$row[0]]) ? $casos_estab[$row[0]] : null);
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
		      <td style="font-size: 12px; font-family: Arial;"><?php echo $row[1];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row_c[0];?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="marco_ep_establecimiento_gestion.php?idsospecha_diag_estab=<?php echo $idsospecha_diag_mun;?>&idestablecimiento_salud=<?php echo $row[0];?>&gestion=<?php echo $gestion?>" target="_blank" class="Estilo12" style="font-size: 12px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=1000,height=800,scrollbars=YES,top=60,left=400'); return false;">REPORTE</a>
              </td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="piramide_sospechas_estab_gestion.php?idsospecha_diag_estab=<?php echo $idsospecha_diag_mun;?>&idestablecimiento_salud=<?php echo $row[0];?>&gestion=<?php echo $gestion?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=800,scrollbars=YES,top=50,left=300'); return false;">GRUPOS</a></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <a href="detalle_notificaciones_estab_gestion.php?idestablecimiento_salud=<?php echo $row[0];?>&idmunicipio=<?php echo $idmunicipio;?>&idsospecha_diag=<?php echo $idsospecha_diag_mun?>&gestion=<?php echo $gestion?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=800,height=500,scrollbars=YES,top=50,left=300'); return false;">NOTIFICACIONES</a></td>
            </td>
	        </tr>
            <?php
        $numero=$numero+1;
    }
        ?>
	      </tbody>
    </table>
		<p>&nbsp;</p>
</body>
</html>
