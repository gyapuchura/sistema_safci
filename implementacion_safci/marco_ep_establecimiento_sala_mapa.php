<?php include("../cabf.php"); ?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$gestion    = date("Y");

$idsospecha_diag_estab = isset($_GET['idsospecha_diag_estab']) ? (int)$_GET['idsospecha_diag_estab'] : 0;
$idestablecimiento_salud = isset($_GET['idestablecimiento_salud']) ? (int)$_GET['idestablecimiento_salud'] : 0;

$sql_sos = " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag WHERE idsospecha_diag='$idsospecha_diag_estab' ";
$result_sos = mysqli_query($link,$sql_sos);
$row_sos = mysqli_fetch_array($result_sos);


$sql_e = " SELECT idestablecimiento_salud, establecimiento_salud FROM establecimiento_salud WHERE idestablecimiento_salud='$idestablecimiento_salud' ";
$result_e = mysqli_query($link,$sql_e);
$row_e = mysqli_fetch_array($result_e);

/* ---------------------------------------------------------------------------
   Antes: ~2 consultas por semana (casos y recuperados), la lista de semanas 2 veces,
   y 2 consultas por grupo etáreo para la pirámide (más el total). Ahora: 5 consultas
   con los MISMOS filtros que la versión anterior.
   --------------------------------------------------------------------------- */

/* Semanas y casos por semana en un solo recorrido:
   - f_n : la semana tiene notificaciones de la gestión (n.gestion)  -> eje X
   - s_r : suma de cifras con registro_enfermedad.gestion = gestión  -> casos */
$sql_ep = " SELECT n.semana_ep,
                   MAX(n.gestion = '$gestion') AS f_n,
                   SUM(CASE WHEN r.gestion = '$gestion' THEN r.cifra END) AS s_r
            FROM notificacion_ep n
            INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
            WHERE n.idestablecimiento_salud = $idestablecimiento_salud AND r.idsospecha_diag = $idsospecha_diag_estab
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
$sql8.= " AND seguimiento_ep.idsospecha_diag='$idsospecha_diag_estab' AND notificacion_ep.idestablecimiento_salud='$idestablecimiento_salud' GROUP BY seguimiento_ep.idsemana_ep ";
$result8 = mysqli_query($link,$sql8);
$recuperados_semana = array();
while ($row8 = mysqli_fetch_row($result8)) {
    $recuperados_semana[$row8[0]] = $row8[1];
}

/* Textos para el gráfico semanal (sin datos se imprime "," como antes) */
$js_categorias = array(); $js_casos = array(); $js_recuperados = array();
foreach ($semanas as $s) {
    $js_categorias[]  = "'SEMANA " . $s . "'";
    $js_casos[]       = $casos_semana[$s];
    $js_recuperados[] = isset($recuperados_semana[$s]) ? $recuperados_semana[$s] : 0;
}
$txt_categorias  = count($js_categorias) ? implode(',', $js_categorias)  : ',';
$txt_casos       = count($js_casos)      ? implode(',', $js_casos)       : ',';
$txt_recuperados = count($js_categorias) ? implode(',', $js_recuperados) : ',';

/* Pirámide: casos por grupo etáreo y género en UNA consulta (antes 2 por grupo + el total).
   El total (regulador del eje) es la suma de todos los géneros y grupos, igual que antes. */
$sql_pg = " SELECT r.idgrupo_etareo, r.idgenero, SUM(r.cifra) AS s
            FROM notificacion_ep n
            INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
            INNER JOIN genero g ON g.idgenero = r.idgenero
            WHERE n.idestablecimiento_salud = $idestablecimiento_salud AND r.idsospecha_diag = $idsospecha_diag_estab
              AND r.gestion = '$gestion' AND n.estado = 'CONSOLIDADO'
            GROUP BY r.idgrupo_etareo, r.idgenero ";
$result_pg = mysqli_query($link, $sql_pg);
$casos_grupo = array();   // idgrupo_etareo => array(idgenero => suma)
$total_casos = null;
while ($p = mysqli_fetch_assoc($result_pg)) {
    $casos_grupo[$p['idgrupo_etareo']][$p['idgenero']] = $p['s'];
    $total_casos = ($total_casos === null ? 0 : $total_casos) + $p['s'];
}
$regulador = $total_casos/2;

$grupos_etareos = array();
$result_ge = mysqli_query($link, " SELECT idgrupo_etareo, grupo_etareo FROM grupo_etareo ORDER BY idgrupo_etareo ");
while ($ge = mysqli_fetch_array($result_ge)) { $grupos_etareos[] = $ge; }
$js_ge = array(); $js_masc = array(); $js_fem = array();
foreach ($grupos_etareos as $ge) {
    $m = isset($casos_grupo[$ge[0]][2]) ? $casos_grupo[$ge[0]][2] : null;
    $fe = isset($casos_grupo[$ge[0]][1]) ? $casos_grupo[$ge[0]][1] : null;
    $js_ge[]   = "'" . $ge[1] . "'";
    $js_masc[] = "-" . $m;
    $js_fem[]  = $fe;
}

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>VIGILANCIA POR ESTABLECIMIENTO</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    $('#container_perfil').highcharts({
        chart: {
            type: 'areaspline'
        },
        title: {
            text: 'VIGILANCIA: <?php echo mb_strtoupper($row_sos[1]);?> - ESTABLECIMIENTO: <?php echo mb_strtoupper($row_e[1]);?>'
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

<!------ piramide epidemiologica ------>

	<script type="text/javascript">
$(function () {
    var categories = [
                    <?php echo implode(',', $js_ge); ?>
        ];
    $(document).ready(function () {
        $('#container').highcharts({
            chart: {
                type: 'bar'
            },
            title: {
                text: 'GRUPOS ETÁREOS <?php echo $row_sos[1];?> - Establecimiento: <?php echo $row_e[1];?> '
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
                    <?php echo implode(',', $js_masc); ?>
                ]
            }, {
                name: 'FEMENINO',
                data: [
                    <?php echo implode(',', $js_fem); ?>
                ]
            }]
        });
    });

});
		</script>


	</head>
	<body>
      <button onclick="history.back();" align="center">VOLVER</button>  
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>
<div id="container_perfil" style="min-width: 300px; height: 350px; margin: 0 auto"></div>

</br>

<div id="container" style="min-width: 310px; max-width: 800px; height: 400px; margin: 0 auto"></div>



</body>
</html>