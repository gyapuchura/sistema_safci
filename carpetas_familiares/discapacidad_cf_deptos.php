<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion                = date("Y");

/* Se convierten a entero para evitar inyeccion SQL */
$idnivel_discapacidad_cf = isset($_GET['idnivel_discapacidad_cf']) ? (int)$_GET['idnivel_discapacidad_cf'] : 0;
$idtipo_discapacidad_cf  = isset($_GET['idtipo_discapacidad_cf'])  ? (int)$_GET['idtipo_discapacidad_cf']  : 0;

$sql_n = " SELECT idnivel_discapacidad_cf, nivel_discapacidad_cf FROM nivel_discapacidad_cf WHERE idnivel_discapacidad_cf = $idnivel_discapacidad_cf ";
$result_n = mysqli_query($link,$sql_n);
$row_n = $result_n ? mysqli_fetch_array($result_n) : null;
$nivel = $row_n ? $row_n[1] : '';

$sql_t = " SELECT idtipo_discapacidad_cf, tipo_discapacidad_cf FROM tipo_discapacidad_cf WHERE idtipo_discapacidad_cf = $idtipo_discapacidad_cf ";
$result_t = mysqli_query($link,$sql_t);
$row_t = $result_t ? mysqli_fetch_array($result_t) : null;
$tipo_dis = $row_t ? $row_t[1] : '';

$discapacidad = trim($tipo_dis . ' ' . $nivel);

/* Una sola consulta para categorias y datos (antes se ejecutaba dos veces).
   STRAIGHT_JOIN: recorre integrante_discapacidad y accede a carpeta_familiar por PK.
   Los nombres se unen despues de agrupar. */
$sql = " SELECT d.iddepartamento, d.departamento, t.total ";
$sql.= " FROM ( SELECT STRAIGHT_JOIN c.iddepartamento, COUNT(DISTINCT i.idintegrante_cf) AS total ";
$sql.= "        FROM integrante_discapacidad i ";
$sql.= "        JOIN carpeta_familiar c ON i.idcarpeta_familiar = c.idcarpeta_familiar ";
$sql.= "        WHERE c.estado = 'CONSOLIDADO' AND i.idnivel_discapacidad_cf = $idnivel_discapacidad_cf AND i.idtipo_discapacidad_cf = $idtipo_discapacidad_cf ";
$sql.= "        GROUP BY c.iddepartamento ) t ";
$sql.= " JOIN departamento d ON d.iddepartamento = t.iddepartamento ";
$sql.= " ORDER BY t.total DESC ";
$result = mysqli_query($link, $sql);

$categorias = array();
$datos      = array();
$di_por_dep = array();   // iddepartamento => array(nombre, integrantes con la discapacidad)
if ($result) {
    while ($row = mysqli_fetch_row($result)) {
        $categorias[] = $row[1];
        $datos[]      = (int)$row[2];
        $di_por_dep[$row[0]] = array($row[1], (int)$row[2]);
    }
}

/* Segundo grafico: % con la discapacidad respecto al total de integrantes carpetizados del departamento.
   Total = integrantes carpetizados (integrante_cf de carpetas CONSOLIDADO) por iddepartamento. */
$integrantes_dep = array();
$result_hab = mysqli_query($link, "SELECT STRAIGHT_JOIN c.iddepartamento, COUNT(i.idintegrante_cf) FROM integrante_cf i JOIN carpeta_familiar c ON i.idcarpeta_familiar = c.idcarpeta_familiar WHERE c.estado = 'CONSOLIDADO' GROUP BY c.iddepartamento");
if ($result_hab) {
    while ($row = mysqli_fetch_row($result_hab)) {
        $integrantes_dep[$row[0]] = (int)$row[1];
    }
}

$porcentajes = array();
foreach ($di_por_dep as $iddep => $d) {
    $tot = isset($integrantes_dep[$iddep]) ? $integrantes_dep[$iddep] : 0;
    $porcentajes[] = array(
        'name' => $d[0],
        'y'    => $tot > 0 ? round($d[1] * 100 / $tot, 2) : 0,
        'di'   => number_format($d[1], 0, ',', '.'),
        'tot'  => number_format($tot, 0, ',', '.')
    );
}
/* Ordenado de mayor a menor porcentaje */
usort($porcentajes, function ($a, $b) { return $b['y'] == $a['y'] ? 0 : ($b['y'] > $a['y'] ? 1 : -1); });
$categorias_pct = array();
foreach ($porcentajes as $p) { $categorias_pct[] = $p['name']; }

/* Totales nacionales para la tabla (solo departamentos con registros) */
$total_di  = 0;
$total_int = 0;
foreach ($di_por_dep as $iddep => $d) {
    $total_di  += $d[1];
    $total_int += isset($integrantes_dep[$iddep]) ? $integrantes_dep[$iddep] : 0;
}
$total_pct = $total_int > 0 ? round($total_di * 100 / $total_int, 2) : 0;

/* Textos con el nombre de la discapacidad, escapados para JavaScript */
$js_discapacidad = json_encode($discapacidad, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>DISCAPACIDAD POR DEPARTAMENTOS</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
		<style type="text/css">
${demo.css}
.tabla-pct { border-collapse: collapse; margin: 25px auto 30px auto; font-family: Arial, Helvetica, sans-serif; font-size: 12px; }
.tabla-pct caption { font-weight: bold; font-size: 13px; padding: 6px; }
.tabla-pct th, .tabla-pct td { border: 1px solid #cccccc; padding: 6px 10px; text-align: right; white-space: nowrap; }
.tabla-pct thead th { background: #a9adf0; color: #333333; text-align: center; }
.tabla-pct tbody th { background: #f5f5f5; text-align: left; }
.tabla-pct .total { background: #e8e9fb; font-weight: bold; }
.tabla-pct thead th.total { background: #8085e9; color: #ffffff; }
.tabla-pct tr.fila-pct td { font-weight: bold; }
		</style>
		<script type="text/javascript">
$(function () {
    var discapacidad = <?php echo $js_discapacidad; ?>;

    $('#container').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'DISCAPACIDAD - ' + discapacidad
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: discapacidad
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y:.1f} INTEGRANTES </b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                dataLabels: { enabled: true }
            }
        },
        series: [
{ name: discapacidad,

    data: <?php echo json_encode($datos); ?>
}
    ]
    });

    $('#container_pct').highcharts({
        chart: {
            type: 'column'
        },
        title: {
            text: 'DISCAPACIDAD - ' + discapacidad + ' - % RESPECTO AL TOTAL DE INTEGRANTES CARPETIZADOS'
        },
        subtitle: {
            text: 'Fuente: REGISTRO SISTEMA MEDI-SAFCI (total: integrantes carpetizados)'
        },
        xAxis: {
            categories: <?php echo json_encode($categorias_pct, JSON_UNESCAPED_UNICODE); ?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: '% DE INTEGRANTES CARPETIZADOS'
            },
            labels: {
                format: '{value} %'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="padding:0">Porcentaje: </td><td style="padding:0"><b>{point.y:.2f} %</b></td></tr>' +
                '<tr><td style="padding:0">Con la discapacidad: </td><td style="padding:0"><b>{point.di}</b></td></tr>' +
                '<tr><td style="padding:0">Integrantes carpetizados: </td><td style="padding:0"><b>{point.tot}</b></td></tr>',
            footerFormat: '</table>',
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                dataLabels: { enabled: true, format: '{point.y:.2f} %' }
            }
        },
        series: [{
            name: '% ' + discapacidad,
            color: '#a9adf0',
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
        border-top: 6px solid #6b70d6;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #6b70d6;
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
    <div class="texto-loader">Procesando DISCAPACIDAD - DEPARTAMENTOS, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<!-- PANTALLA DE CARGA END -->
<script src="../js/grupo_cuatro.js"></script>
<script src="../js/modules/exporting.js"></script>

<div id="container" style="min-width: 410px; height: 400px; margin: 0 auto"></div>

<div id="container_pct" style="min-width: 410px; height: 400px; margin: 30px auto 0 auto"></div>

<div style="overflow-x: auto;">
<table class="tabla-pct">
    <caption>DISCAPACIDAD - <?php echo htmlspecialchars($discapacidad); ?> - POR DEPARTAMENTO</caption>
    <thead>
        <tr>
            <th>DETALLE</th>
<?php foreach ($porcentajes as $p) { ?>
            <th><?php echo htmlspecialchars($p['name']); ?></th>
<?php } ?>
            <th class="total">TOTAL</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <th><?php echo htmlspecialchars($discapacidad); ?></th>
<?php foreach ($porcentajes as $p) { ?>
            <td><?php echo $p['di']; ?></td>
<?php } ?>
            <td class="total"><?php echo number_format($total_di, 0, ',', '.'); ?></td>
        </tr>
        <tr>
            <th>Integrantes carpetizados</th>
<?php foreach ($porcentajes as $p) { ?>
            <td><?php echo $p['tot']; ?></td>
<?php } ?>
            <td class="total"><?php echo number_format($total_int, 0, ',', '.'); ?></td>
        </tr>
        <tr class="fila-pct">
            <th>% de integrantes carpetizados</th>
<?php foreach ($porcentajes as $p) { ?>
            <td><?php echo number_format($p['y'], 2, ',', '.'); ?> %</td>
<?php } ?>
            <td class="total"><?php echo number_format($total_pct, 2, ',', '.'); ?> %</td>
        </tr>
    </tbody>
</table>
</div>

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
