<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");

/* Se convierte a entero para evitar inyeccion SQL */
$idmunicipio = isset($_GET['idmunicipio']) ? (int)$_GET['idmunicipio'] : 0;

$sql_mun = " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio = $idmunicipio ";
$result_mun = mysqli_query($link,$sql_mun);
$row_mun = $result_mun ? mysqli_fetch_array($result_mun) : null;
$municipio = $row_mun ? mb_strtoupper(trim($row_mun[1]), 'UTF-8') : '';

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

/* Integrantes con factores de riesgo por establecimiento de salud (una sola consulta; antes se ejecutaba dos veces) */
$sql = " SELECT c.idestablecimiento_salud, e.establecimiento_salud, COUNT(DISTINCT i.idintegrante_cf) AS total ";
$sql.= " FROM carpeta_familiar c ";
$sql.= " JOIN integrante_factor_riesgo i ON i.idcarpeta_familiar = c.idcarpeta_familiar ";
$sql.= " JOIN establecimiento_salud e ON e.idestablecimiento_salud = c.idestablecimiento_salud ";
$sql.= " WHERE c.estado = 'CONSOLIDADO' AND c.idmunicipio = $idmunicipio ";
$sql.= " GROUP BY c.idestablecimiento_salud ORDER BY total DESC, e.establecimiento_salud ";
$result = mysqli_query($link, $sql);

$categorias = array();
$datos      = array();
$por_est    = array();   // idestablecimiento_salud => array(nombre corto, integrantes con factores de riesgo, nombre completo)
if ($result) {
    while ($row = mysqli_fetch_row($result)) {
        $nombre_est   = trim(mb_substr($row[1], 0, 30, 'UTF-8'));
        $categorias[] = $nombre_est;
        $datos[]      = (int)$row[2];
        $por_est[$row[0]] = array($nombre_est, (int)$row[2], trim($row[1]));
    }
}
$numero3 = count($datos);

/* Segundo grafico: total por establecimiento = integrantes carpetizados (integrante_cf de carpetas CONSOLIDADO) */
$integrantes_est = array();
$sql_tot = " SELECT STRAIGHT_JOIN c.idestablecimiento_salud, COUNT(i.idintegrante_cf) ";
$sql_tot.= " FROM carpeta_familiar c JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar ";
$sql_tot.= " WHERE c.estado = 'CONSOLIDADO' AND c.idmunicipio = $idmunicipio GROUP BY c.idestablecimiento_salud ";
$result_tot = mysqli_query($link, $sql_tot);
if ($result_tot) {
    while ($row = mysqli_fetch_row($result_tot)) {
        $integrantes_est[$row[0]] = (int)$row[1];
    }
}

/* % con factores de riesgo respecto al total de integrantes carpetizados del establecimiento */
$porcentajes = array();
foreach ($por_est as $idest => $d) {
    $tot = isset($integrantes_est[$idest]) ? $integrantes_est[$idest] : 0;
    $porcentajes[] = array(
        'name'  => $d[0],
        'y'     => $tot > 0 ? round($d[1] * 100 / $tot, 2) : 0,
        'casos' => number_format($d[1], 0, ',', '.'),
        'tot'   => number_format($tot, 0, ',', '.'),
        'completo' => $d[2]
    );
}
/* Ordenado de mayor a menor porcentaje; los empates, por nombre */
usort($porcentajes, function ($a, $b) { return $b['y'] == $a['y'] ? strcmp($a['name'], $b['name']) : ($b['y'] > $a['y'] ? 1 : -1); });
$categorias_pct = array();
foreach ($porcentajes as $p) { $categorias_pct[] = $p['name']; }

/* Totales del municipio para la tabla (solo establecimientos con registros) */
$total_parcial = 0;
$total_int     = 0;
foreach ($por_est as $idest => $d) {
    $total_parcial += $d[1];
    $total_int     += isset($integrantes_est[$idest]) ? $integrantes_est[$idest] : 0;
}
$total_pct = $total_int > 0 ? round($total_parcial * 100 / $total_int, 2) : 0;

/* Barras verticales: el ancho crece con el numero de establecimientos (si no entra en pantalla, se desplaza) */
/* Margen izquierdo: espacio para los nombres inclinados de los primeros establecimientos de cada grafico
   (cada barra siguiente esta al menos 30 px mas a la derecha) */
$margen = 90;
foreach (array($categorias, $categorias_pct) as $nombres) {
    foreach ($nombres as $pos => $nombre) {
        $margen = max($margen, (int)(mb_strlen($nombre, 'UTF-8') * 4.9) - $pos * 30);
    }
}
$ancho  = max($numero3 * 30 + $margen + 20, 850);
$alto   = 600;
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>FACTORES DE RIESGO EN ESTABLECIMIENTOS</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
.grafico-scroll { width: 100%; overflow-x: auto; }
.tabla-est { border-collapse: collapse; margin: 25px auto 30px auto; font-family: Arial, Helvetica, sans-serif; font-size: 12px; min-width: 600px; }
.tabla-est caption { font-weight: bold; font-size: 13px; padding: 6px; }
.tabla-est th, .tabla-est td { border: 1px solid #cccccc; padding: 5px 10px; }
.tabla-est thead th { background: #e4d354; color: #333333; text-align: center; }
.tabla-est td.num { text-align: right; white-space: nowrap; }
.tabla-est td.n { text-align: center; }
.tabla-est tbody tr:nth-child(even) { background: #f7f7f7; }
.tabla-est tfoot td { background: #fbf6d0; font-weight: bold; }
		</style>
		<script type="text/javascript">
$(function () {
    var municipio = <?php echo json_encode($municipio, JSON_UNESCAPED_UNICODE); ?>;
    var ancho   = <?php echo $ancho; ?>;
    var margen  = <?php echo $margen; ?>;
    var alto    = <?php echo $alto; ?>;
    var rotar   = <?php echo $numero3 > 14 ? 'true' : 'false'; ?>;   // muchas barras: valores en vertical
    var alinear = ancho > 850 ? 'left' : 'center';                  // grafico ancho: titulo visible sin desplazar

    $('#container').highcharts({
        chart: {
            type: 'column',
            marginTop: 125,
            marginLeft: margen
        },
        title: {
            align: alinear,
            text: 'FACTORES DE RIESGO - ESTABLECIMIENTOS DEL MUNICIPIO DE ' + municipio
        },
        subtitle: {
            align: alinear,
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?>'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>,
            labels: {
                rotation: -45,
                step: 1,
                style: { fontSize: '10px' }
            },
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            maxPadding: 0.12,
            allowDecimals: false,
            title: {
                text: ' Integrantes por Establecimiento',
                align: 'middle'
            },
            labels: {
                overflow: 'justify'
            }
        },
        tooltip: {
            valueSuffix: ' integrantes'
        },
        plotOptions: {
            column: {
                pointPadding: 0.05,
                groupPadding: 0.1,
                maxPointWidth: 60,
                dataLabels: {
                    enabled: true,
                    rotation: rotar ? -90 : 0,
                    align: rotar ? 'left' : 'center',
                    x: rotar ? 4 : 0,
                    y: rotar ? -5 : -6,
                    crop: false,
                    overflow: 'none'
                }
            }
        },
        legend: {
            align: alinear,
            verticalAlign: 'bottom'
        },
        exporting: {
            sourceWidth: ancho,
            sourceHeight: alto
        },
        credits: {
            enabled: false
        },

        series: [{
            name: 'Integrantes FACTORES DE RIESGO',
            data: <?php echo json_encode($datos); ?>
        }]

    });

    $('#container_pct').highcharts({
        chart: {
            type: 'column',
            marginTop: 125,
            marginLeft: margen
        },
        title: {
            align: alinear,
            text: 'FACTORES DE RIESGO - % RESPECTO AL TOTAL DE INTEGRANTES CARPETIZADOS - ESTABLECIMIENTOS DE ' + municipio
        },
        subtitle: {
            align: alinear,
            text: 'Fuente: Sistema Integrado MEDI-SAFCI al <?php echo $f_emision;?> (total: integrantes carpetizados del establecimiento)'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias_pct, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>,
            labels: {
                rotation: -45,
                step: 1,
                style: { fontSize: '10px' }
            },
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            maxPadding: 0.12,
            title: {
                text: '% de integrantes carpetizados del Establecimiento',
                align: 'middle'
            },
            labels: {
                format: '{value} %',
                overflow: 'justify'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="padding:0">Porcentaje: </td><td style="padding:0"><b>{point.y:.2f} %</b></td></tr>' +
                '<tr><td style="padding:0">Con factores de riesgo: </td><td style="padding:0"><b>{point.casos}</b></td></tr>' +
                '<tr><td style="padding:0">Integrantes carpetizados: </td><td style="padding:0"><b>{point.tot}</b></td></tr>',
            footerFormat: '</table>',
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.05,
                groupPadding: 0.1,
                maxPointWidth: 60,
                dataLabels: {
                    enabled: true,
                    rotation: rotar ? -90 : 0,
                    align: rotar ? 'left' : 'center',
                    x: rotar ? 4 : 0,
                    y: rotar ? -5 : -6,
                    crop: false,
                    overflow: 'none',
                    format: '{point.y:.2f} %'
                }
            }
        },
        legend: {
            align: alinear,
            verticalAlign: 'bottom'
        },
        exporting: {
            sourceWidth: ancho,
            sourceHeight: alto
        },
        credits: {
            enabled: false
        },

        series: [{
            name: '% Integrantes con Factores de Riesgo',
            color: '#e4d354',
            data: <?php echo json_encode($porcentajes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>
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
    <div class="texto-loader">Procesando GRUPO CON FACTORES DE RIESGO - ESTABLECIMIENTOS, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<!-- PANTALLA DE CARGA END -->
<script src="../js/referencia.js"></script>
<script src="../js/modules/exporting.js"></script>
<script src="../js/modules/drilldown.js"></script>


<div class="grafico-scroll"><div id="container" style="width: <?php echo $ancho;?>px; height: <?php echo $alto;?>px; margin: 0 auto"></div></div>

<span style="font-family: Arial; font-size: 14px;"><h4 align="center">N° de Establecimientos de Salud = <?php echo $numero3;?></h4></span>

<div class="grafico-scroll"><div id="container_pct" style="width: <?php echo $ancho;?>px; height: <?php echo $alto;?>px; margin: 30px auto 0 auto"></div></div>

<table class="tabla-est">
    <caption>FACTORES DE RIESGO - ESTABLECIMIENTOS DE <?php echo htmlspecialchars($municipio); ?></caption>
    <thead>
        <tr>
            <th>N°</th>
            <th>ESTABLECIMIENTO DE SALUD</th>
            <th>CON FACTORES DE RIESGO</th>
            <th>INTEGRANTES CARPETIZADOS</th>
            <th>%</th>
        </tr>
    </thead>
    <tbody>
<?php $n_fila = 1; foreach ($porcentajes as $p) { ?>
        <tr>
            <td class="n"><?php echo $n_fila++; ?></td>
            <td><?php echo htmlspecialchars($p['completo']); ?></td>
            <td class="num"><?php echo $p['casos']; ?></td>
            <td class="num"><?php echo $p['tot']; ?></td>
            <td class="num"><?php echo number_format($p['y'], 2, ',', '.'); ?> %</td>
        </tr>
<?php } ?>
    </tbody>
    <tfoot>
        <tr>
            <td></td>
            <td>TOTAL MUNICIPIO</td>
            <td class="num"><?php echo number_format($total_parcial, 0, ',', '.'); ?></td>
            <td class="num"><?php echo number_format($total_int, 0, ',', '.'); ?></td>
            <td class="num"><?php echo number_format($total_pct, 2, ',', '.'); ?> %</td>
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
