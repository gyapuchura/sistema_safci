<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");

/* Se convierte a entero para evitar inyeccion SQL */
$iddepartamento = isset($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;

$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento = $iddepartamento ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = $result_dep ? mysqli_fetch_array($result_dep) : null;
$departamento = $row_dep ? mb_strtoupper($row_dep[1]) : '';

$idmorbilidad_cf = isset($_GET['idmorbilidad_cf']) ? (int)$_GET['idmorbilidad_cf'] : 0;
$sql_f = " SELECT idmorbilidad_cf, morbilidad_cf FROM morbilidad_cf WHERE idmorbilidad_cf = $idmorbilidad_cf ";
$result_f = mysqli_query($link, $sql_f);
$row_f = $result_f ? mysqli_fetch_array($result_f) : null;
$morbilidad = $row_f ? trim($row_f[1]) : '';

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* Integrantes con el diagnostico de morbilidad por red de salud (una sola consulta; antes se ejecutaba dos veces).
   Sin STRAIGHT_JOIN: segun el valor filtrado conviene partir de las carpetas o de los
   integrantes (indice idmorbilidad_cf) y el optimizador lo elige bien. Los nombres se unen despues de agrupar. */
/* Excluye red 71 (PADILLA duplicada; la valida es la 16) y las COORDINACIONES (nacional y
   departamentales): no son redes de salud */
$excluir_redes = " AND c.idred_salud NOT IN (71,123,124,125,126,127,128,129,130,131,132) ";

$sql = " SELECT m.idred_salud, m.red_salud, t.total ";
$sql.= " FROM ( SELECT c.idred_salud, COUNT(DISTINCT i.idintegrante_cf) AS total ";
$sql.= "        FROM integrante_morbilidad i ";
$sql.= "        JOIN carpeta_familiar c ON c.idcarpeta_familiar = i.idcarpeta_familiar ";
$sql.= "        WHERE c.estado = 'CONSOLIDADO' AND c.iddepartamento = $iddepartamento AND i.idmorbilidad_cf = $idmorbilidad_cf $excluir_redes ";
$sql.= "        GROUP BY c.idred_salud ) t ";
$sql.= " JOIN red_salud m ON m.idred_salud = t.idred_salud ";
$sql.= " ORDER BY t.total DESC ";
$result = mysqli_query($link, $sql);

$filas = array();
$veces = array();   // nombre => cantidad de redes con ese nombre
if ($result) {
    while ($row = mysqli_fetch_row($result)) {
        $nombre  = trim($row[1]);
        $filas[] = array($row[0], $nombre, (int)$row[2]);
        $veces[$nombre] = isset($veces[$nombre]) ? $veces[$nombre] + 1 : 1;
    }
}

$categorias = array();
$datos      = array();
$mb_por_red = array();   // idred_salud => array(nombre, integrantes con morbilidad)
foreach ($filas as $f) {
    /* Si dos redes tienen el mismo nombre se agrega el id para distinguirlas */
    $nombre = $veces[$f[1]] > 1 ? $f[1] . ' - id ' . $f[0] : $f[1];
    $categorias[] = $nombre;
    $datos[]      = $f[2];
    $mb_por_red[$f[0]] = array($nombre, $f[2]);
}
$numero3 = count($datos);

/* Segundo grafico: total por red de salud = integrantes carpetizados (integrante_cf de carpetas CONSOLIDADO) */
$integrantes_red = array();
$sql_tot = " SELECT STRAIGHT_JOIN c.idred_salud, COUNT(i.idintegrante_cf) ";
$sql_tot.= " FROM carpeta_familiar c JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar ";
$sql_tot.= " WHERE c.estado = 'CONSOLIDADO' AND c.iddepartamento = $iddepartamento $excluir_redes GROUP BY c.idred_salud ";
$result_tot = mysqli_query($link, $sql_tot);
if ($result_tot) {
    while ($row = mysqli_fetch_row($result_tot)) {
        $integrantes_red[$row[0]] = (int)$row[1];
    }
}

/* % con morbilidad respecto al total de integrantes carpetizados de la red de salud */
$porcentajes = array();
foreach ($mb_por_red as $idred => $d) {
    $tot = isset($integrantes_red[$idred]) ? $integrantes_red[$idred] : 0;
    $porcentajes[] = array(
        'id'   => $idred,
        'name' => $d[0],
        'y'    => $tot > 0 ? round($d[1] * 100 / $tot, 2) : 0,
        'mb'   => number_format($d[1], 0, ',', '.'),
        'tot'  => number_format($tot, 0, ',', '.')
    );
}
/* Ordenado de mayor a menor porcentaje */
usort($porcentajes, function ($a, $b) { return $b['y'] == $a['y'] ? 0 : ($b['y'] > $a['y'] ? 1 : -1); });
$categorias_pct = array();
foreach ($porcentajes as $p) { $categorias_pct[] = $p['name']; }

/* Totales del departamento para la tabla (solo redes con registros) */
$total_parcial = 0;
$total_int     = 0;
foreach ($mb_por_red as $idred => $d) {
    $total_parcial += $d[1];
    $total_int     += isset($integrantes_red[$idred]) ? $integrantes_red[$idred] : 0;
}
$total_pct = $total_int > 0 ? round($total_parcial * 100 / $total_int, 2) : 0;

$alto = max($numero3 * 60, 250);   // alto minimo para departamentos con pocas redes
$js_departamento = json_encode($departamento, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MORBILIDAD EN REDES DE SALUD</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
.tabla-mun { border-collapse: collapse; margin: 25px auto 30px auto; font-family: Arial, Helvetica, sans-serif; font-size: 12px; min-width: 600px; }
.tabla-mun caption { font-weight: bold; font-size: 13px; padding: 6px; }
.tabla-mun th, .tabla-mun td { border: 1px solid #cccccc; padding: 5px 10px; }
.tabla-mun thead th { background: #f15c80; color: #ffffff; text-align: center; }
.tabla-mun td.num { text-align: right; white-space: nowrap; }
.tabla-mun td.n { text-align: center; }
.tabla-mun tbody tr:nth-child(even) { background: #f7f7f7; }
.tabla-mun tfoot td { background: #fde3ea; font-weight: bold; }
		</style>
		<script type="text/javascript">
$(function () {
    var departamento = <?php echo $js_departamento; ?>;
    var morbilidad = <?php echo json_encode($morbilidad, JSON_UNESCAPED_UNICODE); ?>;

    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'MORBILIDAD : ' + morbilidad + ' - REDES DE SALUD DEL DEPARTAMENTO DE ' + departamento
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?>'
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
                text: ' Integrantes por Red de Salud',
                align: 'high'
            },
            labels: {
                overflow: 'justify'
            }
        },
        tooltip: {
            valueSuffix: ' integrantes'
        },
        plotOptions: {
            bar: {
                dataLabels: {
                    enabled: true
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
            name: 'Integrantes con ' + morbilidad,
            data: <?php echo json_encode($datos); ?>
        }]

    });

    $('#container_pct').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: 'MORBILIDAD : ' + morbilidad + ' - % RESPECTO AL TOTAL DE INTEGRANTES CARPETIZADOS - REDES DE SALUD DE ' + departamento
        },
        subtitle: {
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?> (total: integrantes carpetizados de la red de salud)'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias_pct, JSON_UNESCAPED_UNICODE); ?>,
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
                '<tr><td style="padding:0">Integrantes con ' + morbilidad + ': </td><td style="padding:0"><b>{point.mb}</b></td></tr>' +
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
            name: '% Integrantes con ' + morbilidad,
            color: '#f590a8',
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
        border-top: 6px solid #e0557a;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #e0557a;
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
    <div class="texto-loader">Procesando MORBILIDAD - REDES DE SALUD, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<!-- PANTALLA DE CARGA END -->
<script src="../js/grupo_tres.js"></script>
<script src="../js/modules/exporting.js"></script>
<script src="../js/modules/drilldown.js"></script>


<div id="container" style="min-width: 310px; max-width: 850px; height: <?php echo $alto;?>px; margin: 0 auto"></div>

<span style="font-family: Arial; font-size: 14px;"><h4 align="center">N° de Redes de Salud = <?php echo $numero3;?></h4></span>

<div id="container_pct" style="min-width: 310px; max-width: 850px; height: <?php echo $alto;?>px; margin: 30px auto 0 auto"></div>

<table class="tabla-mun">
    <caption>MORBILIDAD : <?php echo htmlspecialchars($morbilidad); ?> - REDES DE SALUD DE <?php echo htmlspecialchars($departamento); ?></caption>
    <thead>
        <tr>
            <th>N°</th>
            <th>RED DE SALUD</th>
            <th>INTEGRANTES CON LA MORBILIDAD</th>
            <th>INTEGRANTES CARPETIZADOS</th>
            <th>%</th>
            <th>ESTABLECIMIENTOS</th>
        </tr>
    </thead>
    <tbody>
<?php $n_fila = 1; foreach ($porcentajes as $p) { ?>
        <tr>
            <td class="n"><?php echo $n_fila++; ?></td>
            <td><?php echo htmlspecialchars($p['name']); ?></td>
            <td class="num"><?php echo $p['mb']; ?></td>
            <td class="num"><?php echo $p['tot']; ?></td>
            <td class="num"><?php echo number_format($p['y'], 2, ',', '.'); ?> %</td>
            <td class="n"><a href="morbilidad_establecimientos_red.php?idred_salud=<?php echo $p['id']; ?>&idmorbilidad_cf=<?php echo $idmorbilidad_cf; ?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=950,scrollbars=YES,top=60,left=600'); return false;">ESTABLECIMIENTOS</a></td>
        </tr>
<?php } ?>
    </tbody>
    <tfoot>
        <tr>
            <td></td>
            <td>TOTAL DEPARTAMENTO</td>
            <td class="num"><?php echo number_format($total_parcial, 0, ',', '.'); ?></td>
            <td class="num"><?php echo number_format($total_int, 0, ',', '.'); ?></td>
            <td class="num"><?php echo number_format($total_pct, 2, ',', '.'); ?> %</td>
            <td></td>
        </tr>
    </tfoot>
</table>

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
