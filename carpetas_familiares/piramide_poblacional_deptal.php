<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$f_emision      = date("d/m/Y");
$iddepartamento = isset($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;

/* Departamento */
$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento = $iddepartamento ";
$result_dep = mysqli_query($link, $sql_dep);
$row_dep = mysqli_fetch_array($result_dep);
$nombre_departamento = $row_dep ? mb_strtoupper($row_dep['departamento']) : '';

/* Grupos etáreos (una sola vez) */
$grupos = array();
$result = mysqli_query($link, " SELECT idgrupo_etareo_cf, grupo_etareo_cf FROM grupo_etareo_cf ORDER BY idgrupo_etareo_cf ");
while ($row = mysqli_fetch_assoc($result)) {
    $grupos[] = $row;
}

/* UNA sola consulta agregada en lugar de ~80 consultas por grupo/género.
   - m_graf / f_graf : conteos para el gráfico (sin filtrar estado del integrante)
   - m_tab  / f_tab  : conteos para la tabla (integrante_cf.estado='CONSOLIDADO')
   - total           : total de integrantes (para el regulador del eje) */
$sql = " SELECT i.idgrupo_etareo_cf,
                COUNT(*) AS total,
                SUM(n.idgenero = 2) AS m_graf,
                SUM(n.idgenero = 1) AS f_graf,
                SUM(n.idgenero = 2 AND i.estado = 'CONSOLIDADO') AS m_tab,
                SUM(n.idgenero = 1 AND i.estado = 'CONSOLIDADO') AS f_tab
         FROM carpeta_familiar c
         INNER JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
         LEFT JOIN nombre n ON n.idnombre = i.idnombre
         WHERE c.iddepartamento = $iddepartamento AND c.estado = 'CONSOLIDADO'
         GROUP BY i.idgrupo_etareo_cf ";
$result = mysqli_query($link, $sql);

$conteos = array();
$total_integrantes = 0;
while ($row = mysqli_fetch_assoc($result)) {
    $conteos[$row['idgrupo_etareo_cf']] = $row;
    $total_integrantes += (int)$row['total'];
}

$regulador = $total_integrantes / 10;

/* Arreglos para el gráfico */
$categorias = array();
$data_masc  = array();
$data_fem   = array();
foreach ($grupos as $g) {
    $c = isset($conteos[$g['idgrupo_etareo_cf']]) ? $conteos[$g['idgrupo_etareo_cf']] : null;
    $categorias[] = $g['grupo_etareo_cf'];
    $data_masc[]  = -1 * (int)($c ? $c['m_graf'] : 0);
    $data_fem[]   = (int)($c ? $c['f_graf'] : 0);
}
?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>PIRÁMIDE POBLACIONAL DEPARTAMENTAL</title>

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
            text: <?php echo json_encode('PIRÁMIDE POBLACIONAL DEPARTAMENTO ' . $nombre_departamento, JSON_UNESCAPED_UNICODE); ?>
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
        border-top: 6px solid #7cb5ec; /* Turquesa corporativo de referencias */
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
    <div class="texto-loader">Procesando PIRÁMIDE POBLACIONAL, por favor espere...</div>
</div>

<div id="container" style="min-width: 410px; max-width: 800px; height: 600px; margin: 0 auto"></div>

<table width="446" border="1" align="center" bordercolor="#009999">
    <tr>
        <td width="21" bgcolor="#FFFFFF" style="font-family: Arial;"><span class="Estilo8 Estilo1 Estilo2" style="font-size: 12px"> N° </span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo8 Estilo1 Estilo2">GRUPO ETÁREO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">MASCULINO</span></td>
        <td width="115" align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><span class="Estilo7">FEMENINO</span></td>
    </tr>
<?php
$numero = 1;
foreach ($grupos as $g) {
    $c = isset($conteos[$g['idgrupo_etareo_cf']]) ? $conteos[$g['idgrupo_etareo_cf']] : null;
    $masc = (int)($c ? $c['m_tab'] : 0);
    $fem  = (int)($c ? $c['f_tab'] : 0);
?>
    <tr>
        <td bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo $numero;?></td>
        <td align="center" bgcolor="#FFFFFF" style="font-family: Arial; font-size: 12px;"><?php echo htmlspecialchars($g['grupo_etareo_cf']);?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $masc;?></td>
        <td bgcolor="#FFFFFF" align="center" style="font-family: Arial; font-size: 12px;"><?php echo $fem;?></td>
    </tr>
<?php
    $numero++;
}
?>
</table>

<script>
    // Evitamos que el usuario baje por la página mientras carga
    document.body.classList.add('bloqueado');

    // Escuchamos el evento 'load', que se dispara solo cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
            // Animación de desvanecimiento
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500); // Se remueve del DOM tras medio segundo
        }
    });
</script>
	</body>
</html>
