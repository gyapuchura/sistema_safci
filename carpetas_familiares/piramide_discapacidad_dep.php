<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$f_emision               = date("d/m/Y");
$iddepartamento          = isset($_GET['iddepartamento'])          ? (int)$_GET['iddepartamento']          : 0;
$idnivel_discapacidad_cf = isset($_GET['idnivel_discapacidad_cf']) ? (int)$_GET['idnivel_discapacidad_cf'] : 0;
$idtipo_discapacidad_cf  = isset($_GET['idtipo_discapacidad_cf'])  ? (int)$_GET['idtipo_discapacidad_cf']  : 0;

/* Departamento */
$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento = $iddepartamento ";
$result_dep = mysqli_query($link, $sql_dep);
$row_dep = mysqli_fetch_array($result_dep);
$departamento_cf = $row_dep ? $row_dep[1] : '';

/* Nivel y tipo de discapacidad */
$sql_n = " SELECT idnivel_discapacidad_cf, nivel_discapacidad_cf FROM nivel_discapacidad_cf WHERE idnivel_discapacidad_cf = $idnivel_discapacidad_cf ";
$result_n = mysqli_query($link, $sql_n);
$row_n = mysqli_fetch_array($result_n);
$nivel = $row_n ? $row_n[1] : '';

$sql_t = " SELECT idtipo_discapacidad_cf, tipo_discapacidad_cf FROM tipo_discapacidad_cf WHERE idtipo_discapacidad_cf = $idtipo_discapacidad_cf ";
$result_t = mysqli_query($link, $sql_t);
$row_t = mysqli_fetch_array($result_t);
$tipo_dis = $row_t ? $row_t[1] : '';

/* Regulador del eje: total de registros en carpetas CONSOLIDADAS del departamento */
$sqlav = " SELECT COUNT(*) FROM carpeta_familiar c
           INNER JOIN integrante_discapacidad x ON x.idcarpeta_familiar = c.idcarpeta_familiar
           WHERE c.iddepartamento = $iddepartamento AND c.estado = 'CONSOLIDADO'
             AND x.idnivel_discapacidad_cf = $idnivel_discapacidad_cf
             AND x.idtipo_discapacidad_cf = $idtipo_discapacidad_cf ";
$resultav = mysqli_query($link, $sqlav);
$rowav = mysqli_fetch_array($resultav);
$regulador = $rowav[0] / 10;

/* Grupos etáreos (una sola vez) */
$grupos = array();
$result = mysqli_query($link, " SELECT idgrupo_etareo_cf, grupo_etareo_cf FROM grupo_etareo_cf ORDER BY idgrupo_etareo_cf ");
while ($row = mysqli_fetch_assoc($result)) {
    $grupos[] = $row;
}

/* UNA sola consulta agregada (por grupo etáreo y género) en lugar de una consulta
   por cada grupo y género. Mismos filtros que la versión anterior. */
$sql = " SELECT i.idgrupo_etareo_cf,
                SUM(n.idgenero = 2) AS masculino,
                SUM(n.idgenero = 1) AS femenino
         FROM integrante_discapacidad x
         INNER JOIN integrante_cf i ON i.idintegrante_cf = x.idintegrante_cf
         INNER JOIN carpeta_familiar c ON c.idcarpeta_familiar = i.idcarpeta_familiar
         INNER JOIN nombre n ON n.idnombre = i.idnombre
         WHERE x.idnivel_discapacidad_cf = $idnivel_discapacidad_cf
           AND x.idtipo_discapacidad_cf = $idtipo_discapacidad_cf
           AND c.iddepartamento = $iddepartamento AND c.estado = 'CONSOLIDADO'
           AND i.estado = 'CONSOLIDADO'
         GROUP BY i.idgrupo_etareo_cf ";
$result = mysqli_query($link, $sql);

$conteos = array();
while ($row = mysqli_fetch_assoc($result)) {
    $conteos[$row['idgrupo_etareo_cf']] = $row;
}

/* Arreglos para el gráfico */
$categorias = array();
$data_masc  = array();
$data_fem   = array();
foreach ($grupos as $g) {
    $c = isset($conteos[$g['idgrupo_etareo_cf']]) ? $conteos[$g['idgrupo_etareo_cf']] : null;
    $categorias[] = $g['grupo_etareo_cf'];
    $data_masc[]  = -1 * (int)($c ? $c['masculino'] : 0);
    $data_fem[]   = (int)($c ? $c['femenino'] : 0);
}

$titulo = 'PIRÁMIDE DISCAPACIDAD ' . mb_strtoupper($tipo_dis) . ' ' . mb_strtoupper($nivel) . ' - DEPARTAMENTO DE ' . $departamento_cf . ' ';
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>PIRÁMIDE DISCAPACIDAD - NIVEL DEPARTAMENTAL</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
        <script src="../js/piramide.js"></script>
        <script src="../js/modules/exporting.js"></script>
		<script type="text/javascript">
$(function () {
    var categories = <?php echo json_encode($categorias, JSON_UNESCAPED_UNICODE); ?>;

    $('#container').highcharts({
        chart: {
            type: 'bar'
        },
        title: {
            text: <?php echo json_encode($titulo, JSON_UNESCAPED_UNICODE); ?>
        },
        subtitle: {
            text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision;?>'
        },
        xAxis: [{
            categories: categories,
            reversed: false,
            labels: {
                step: 0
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
                    return (Math.abs(this.value) / 100) + 'x100';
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
                return '<b>' + this.series.name + ',  ' + this.point.category + '</b><br/>' +
                    'Integrantes: ' + Highcharts.numberFormat(Math.abs(this.point.y), 0);
            }
        },

        series: [{
            name: 'MASCULINO',
            data: <?php echo json_encode($data_masc); ?>
        }, {
            name: 'FEMENINO',
            data: <?php echo json_encode($data_fem); ?>
        }]
    });
});
		</script>
	</head>
	<body>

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
        border-top: 6px solid #7cb5ec;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #7cb5ec;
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
    <div class="texto-loader">Procesando PIRÁMIDE DISCAPACIDAD, por favor espere...</div>
</div>

<div id="container" style="min-width: 410px; max-width: 800px; height: 600px; margin: 0 auto"></div>

<script>
    // Evitamos que el usuario baje por la página mientras carga
    document.body.classList.add('bloqueado');

    // Se oculta la pantalla de carga cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500);
        }
    });
</script>
	</body>
</html>
