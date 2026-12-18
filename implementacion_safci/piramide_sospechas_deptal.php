<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	    = date("Ymd");
$fecha 		    = date("Y-m-d");
$gestion        = date("Y");

$idsospecha_diag_deptal = isset($_GET['sospecha_diag_deptal']) ? (int)$_GET['sospecha_diag_deptal'] : 0;
$iddepartamento_ep      = isset($_GET['departamento_ep'])      ? (int)$_GET['departamento_ep']      : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_deptal' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);

$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento='$iddepartamento_ep' ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = mysqli_fetch_array($result_dep);

/* UNA sola consulta agrupada por grupo etáreo y género (antes: 1 consulta para el total
   + 1 consulta SUM por cada grupo etáreo y género). Mismos filtros que antes.
   STRAIGHT_JOIN: parte de los registros de esta sospecha (índice idsospecha_diag); si MySQL
   parte del departamento, recorre todos sus registros (hasta 3 veces más lento). */
$sql_p = " SELECT STRAIGHT_JOIN r.idgrupo_etareo, r.idgenero, SUM(r.cifra) AS suma
           FROM registro_enfermedad r
           INNER JOIN notificacion_ep n ON n.idnotificacion_ep = r.idnotificacion_ep
           INNER JOIN genero g ON g.idgenero = r.idgenero
           WHERE r.idsospecha_diag = '$idsospecha_diag_deptal' AND r.gestion = '$gestion'
             AND n.estado = 'CONSOLIDADO' AND n.iddepartamento = '$iddepartamento_ep'
           GROUP BY r.idgrupo_etareo, r.idgenero ";
$result_p = mysqli_query($link, $sql_p);
$sumas = array();      // "genero-grupo" => suma
$total_casos = 0;
while ($row_p = mysqli_fetch_assoc($result_p)) {
    $sumas[$row_p['idgenero'] . '-' . $row_p['idgrupo_etareo']] = $row_p['suma'];
    $total_casos += (int)$row_p['suma'];
}
$regulador = $total_casos/2;

/* Grupos etáreos y datos del gráfico.
   Si un grupo no tiene casos se pone 0 (antes se imprimía "-" o vacío, lo que dejaba el
   JavaScript del gráfico inválido y la pirámide no se dibujaba). */
$categorias_txt = array();
$masculino_txt  = array();
$femenino_txt   = array();
$result_ge = mysqli_query($link, " SELECT idgrupo_etareo, grupo_etareo FROM grupo_etareo ORDER BY idgrupo_etareo ");
while ($row_ge = mysqli_fetch_array($result_ge)) {
    $m = isset($sumas['2-' . $row_ge[0]]) ? $sumas['2-' . $row_ge[0]] : null;
    $f = isset($sumas['1-' . $row_ge[0]]) ? $sumas['1-' . $row_ge[0]] : null;
    $categorias_txt[] = "'" . $row_ge[1] . "'";
    $masculino_txt[]  = "-" . ($m === null ? 0 : $m);
    $femenino_txt[]   = ($f === null ? 0 : $f);
}

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>GRUPOS DEPARTAMENTAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    var categories = [
                    <?php echo implode(",", $categorias_txt); ?>
        ];
    $(document).ready(function () {
        $('#container').highcharts({
            chart: {
                type: 'bar'
            },
            title: {
                text: 'SOSPECHAS <?php echo $row_sos[1];?> - Departamento: <?php echo $row_dep[1];?> '
            },
            subtitle: {
                text: 'Fuente: Sistema Medi-Safci'
            },
            xAxis: [{
                categories: categories,
                reversed: false,
                labels: {
                    step: 1
                }
            }, { // mirror axis on right side
                opposite: true,
                reversed: false,
                categories: categories,
                linkedTo: 0,
                labels: {
                    step: 1
                }
            }],
            yAxis: {
                title: {
                    text: null
                },
                labels: {
                    formatter: function () {
                        return (Math.abs(this.value) / 10) + 'x10';
                    }
                },
                min: -<?php echo $regulador;?>,
                max: <?php echo $regulador;?>
            },

            plotOptions: {
                series: {
                    stacking: 'normal'
                }
            },

            tooltip: {
                formatter: function () {
                    return '<b>' + this.series.name + ', Grupo: ' + this.point.category + '</b><br/>' +
                        'Sospechas: ' + Highcharts.numberFormat(Math.abs(this.point.y), 0);
                }
            },

            series: [{
                name: 'MASCULINO',
                data: [
                    <?php echo implode(",", $masculino_txt); ?>
                ]
            }, {
                name: 'FEMENINO',
                data: [
                    <?php echo implode(",", $femenino_txt); ?>
                ]
            }]
        });
    });

});
		</script>
	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 310px; max-width: 800px; height: 400px; margin: 0 auto"></div>


	</body>
</html>
