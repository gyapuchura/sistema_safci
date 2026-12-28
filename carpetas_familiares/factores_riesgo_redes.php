<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* Se convierte a entero para evitar inyeccion SQL */
$idfactor_riesgo_cf = isset($_GET['idfactor_riesgo_cf']) ? (int)$_GET['idfactor_riesgo_cf'] : 0;

$sql_fr = " SELECT idfactor_riesgo_cf, factor_riesgo_cf FROM factor_riesgo_cf WHERE idfactor_riesgo_cf = $idfactor_riesgo_cf ";
$result_fr = mysqli_query($link,$sql_fr);
$row_fr = $result_fr ? mysqli_fetch_array($result_fr) : null;
$factor_riesgo = $row_fr ? $row_fr[1] : '';

/* Integrantes con el factor de riesgo por red de salud (una sola consulta; antes se ejecutaba dos veces).
   STRAIGHT_JOIN: usa el indice idfactor_riesgo_cf de integrante_factor_riesgo y accede a carpeta_familiar por PK.
   Los nombres se unen despues de agrupar. */
$sql = " SELECT r.idred_salud, r.red_salud, t.total, d.departamento ";
$sql.= " FROM ( SELECT STRAIGHT_JOIN c.idred_salud, COUNT(DISTINCT i.idintegrante_cf) AS total ";
$sql.= "        FROM integrante_factor_riesgo i ";
$sql.= "        JOIN carpeta_familiar c ON i.idcarpeta_familiar = c.idcarpeta_familiar ";
$sql.= "        WHERE c.estado = 'CONSOLIDADO' AND i.idfactor_riesgo_cf = $idfactor_riesgo_cf ";
$sql.= "          AND c.idred_salud NOT IN (71,123,124,125,126,127,128,129,130,131,132) ";   // excluye red 71 (PADILLA duplicada) y COORDINACIONES (nacional y departamentales): no son redes de salud
$sql.= "        GROUP BY c.idred_salud ) t ";
$sql.= " JOIN red_salud r ON r.idred_salud = t.idred_salud ";
$sql.= " LEFT JOIN departamento d ON d.iddepartamento = r.iddepartamento ";
$sql.= " ORDER BY t.total DESC ";
$result = mysqli_query($link, $sql);

$fr_por_red = array();   // idred_salud => array(nombre, integrantes con el factor de riesgo)
$usos_nombre = array();  // nombre mostrado => cantidad de redes que lo usan
if ($result) {
    while ($row = mysqli_fetch_row($result)) {
        /* Nombre mostrado: "RED (DEPARTAMENTO)" */
        $nombre = trim($row[1]);
        if (trim((string)$row[3]) !== '') {
            $nombre .= ' (' . trim($row[3]) . ')';
        }
        $fr_por_red[$row[0]] = array($nombre, (int)$row[2]);
        $usos_nombre[$nombre] = isset($usos_nombre[$nombre]) ? $usos_nombre[$nombre] + 1 : 1;
    }
}
/* Si dos redes siguen con el mismo nombre (misma red y departamento), se agrega su id */
foreach ($fr_por_red as $idred => $d) {
    if ($usos_nombre[$d[0]] > 1) {
        $fr_por_red[$idred][0] = $d[0] . ' - id ' . $idred;
    }
}

/* Total por red = integrantes carpetizados (integrante_cf de carpetas CONSOLIDADO) por idred_salud */
$integrantes_red = array();
$result_tot = mysqli_query($link, "SELECT STRAIGHT_JOIN c.idred_salud, COUNT(i.idintegrante_cf) FROM integrante_cf i JOIN carpeta_familiar c ON i.idcarpeta_familiar = c.idcarpeta_familiar WHERE c.estado = 'CONSOLIDADO' GROUP BY c.idred_salud");
if ($result_tot) {
    while ($row = mysqli_fetch_row($result_tot)) {
        $integrantes_red[$row[0]] = (int)$row[1];
    }
}

/* % con el factor de riesgo respecto al total de integrantes carpetizados de la red */
$porcentajes = array();
foreach ($fr_por_red as $idred => $d) {
    $tot = isset($integrantes_red[$idred]) ? $integrantes_red[$idred] : 0;
    $porcentajes[] = array(
        'name' => $d[0],
        'y'    => $tot > 0 ? round($d[1] * 100 / $tot, 2) : 0,
        'fr'   => number_format($d[1], 0, ',', '.'),
        'tot'  => number_format($tot, 0, ',', '.')
    );
}
/* Ordenado de mayor a menor porcentaje */
usort($porcentajes, function ($a, $b) { return $b['y'] == $a['y'] ? 0 : ($b['y'] > $a['y'] ? 1 : -1); });
$categorias = array();
foreach ($porcentajes as $p) { $categorias[] = $p['name']; }
$numero3 = count($porcentajes);
$alto = max($numero3 * 60, 250);   // alto minimo para factores con pocas redes

/* Nombre del factor escapado para JavaScript */
$js_factor = json_encode($factor_riesgo, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>FACTORES DE RIESGO EN REDES DE SALUD</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
		</style>
		<script type="text/javascript">
$(function () {
    var factor = <?php echo $js_factor; ?>;

    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'FACTOR DE RIESGO : ' + factor + ' - % RESPECTO AL TOTAL DE INTEGRANTES CARPETIZADOS POR RED DE SALUD'
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?> (total: integrantes carpetizados)'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>,
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            title: {
                text: '% de integrantes carpetizados de la Red de Salud',
                align: 'high'
            },
            labels: {
                format: '{value} %',
                overflow: 'justify'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="padding:0">Porcentaje: </td><td style="padding:0"><b>{point.y:.2f} %</b></td></tr>' +
                '<tr><td style="padding:0">Con el factor de riesgo: </td><td style="padding:0"><b>{point.fr}</b></td></tr>' +
                '<tr><td style="padding:0">Integrantes carpetizados: </td><td style="padding:0"><b>{point.tot}</b></td></tr>',
            footerFormat: '</table>',
            useHTML: true
        },
        plotOptions: {
            bar: {
                dataLabels: {
                    enabled: true,
                    format: '{point.y:.2f} %'
                }
            }
        },
        legend: {
            layout: 'vertical',
            align: 'right',
            verticalAlign: 'top',
            x: -40,
            y: 100,
            floating: true,
            borderWidth: 1,
            backgroundColor: ((Highcharts.theme && Highcharts.theme.legendBackgroundColor) || '#FFFFFF'),
            shadow: true
        },
        credits: {
            enabled: false
        },

        series: [{
            name: '% Integrantes con ' + factor,
            data: <?php echo json_encode($porcentajes, JSON_UNESCAPED_UNICODE); ?>
        }]

    });
});
		</script>
	</head>
	<body>
<!-- PANTALLA DE CARGA BEGIN -->
<style>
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
        border-top: 6px solid #c9b21f;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #c9b21f;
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
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando FACTORES DE RIESGO - REDES DE SALUD, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<!-- PANTALLA DE CARGA END -->
<script src="../js/referencia.js"></script>
<script src="../js/modules/exporting.js"></script>
<script src="../js/modules/drilldown.js"></script>


<div id="container" style="min-width: 310px; max-width: 950px; height: <?php echo $alto;?>px; margin: 0 auto"></div>

<span style="font-family: Arial; font-size: 14px;"><h4 align="center">N° de Redes de Salud = <?php echo $numero3;?></h4></span>
<p>&nbsp;</p>
<!-- OCULTAR PANTALLA DE CARGA BEGIN -->
<script>
    window.addEventListener('load', function() {
        var loader = document.getElementById('pantalla-carga');
        if (loader) {
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500);
        }
    });
</script>
<!-- OCULTAR PANTALLA DE CARGA END -->
</body>
</html>
