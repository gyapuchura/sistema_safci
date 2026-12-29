<?php  include("../cabf.php");?>
<?php  include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$f_emision = date("d/m/Y");

/* CRITERIO DE CONTEO (igual que las pirámides nacionales y departamentales):
   - se cuentan PERSONAS distintas (idintegrante_cf), no registros
   - solo integrantes CONSOLIDADOS de carpetas familiares CONSOLIDADAS
   Así el N° de integrantes de cada fila coincide con el total de su pirámide.

   CÓMO SE CALCULA (rápido, sin cruzar el millón de registros con integrante_cf y carpeta_familiar):
     personas que cumplen = personas de la tabla (solo índices)
                          - personas de la tabla que NO cumplen (conjunto pequeño)
   Es exacto porque las tablas integrante_* tienen clave foránea hacia integrante_cf e integrante_cf
   hacia carpeta_familiar (no hay registros huérfanos). Verificado: 62 cifras idénticas al conteo
   con JOIN de las pirámides. Claves: 'G'1..4 grupos, 'FR'id factor, 'MO'id morbilidad,
   'DI'(nivel*1000 + tipo) discapacidad. */

/* Porcentaje sin división por cero */
function porcentaje($n, $total) {
    return $total > 0 ? round($n * 100 / $total, 2) : 0;
}

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>SALUD DE INTEGRANTES DE LA FAMILIA A NIVEL NACIONAL</title>
		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>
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
        border-top: 6px solid #FFA500;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #FFA500;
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
    <div class="texto-loader">Procesando SALUD DE LOS INTEGRANTES, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<?php
    // Enviar la pantalla de carga al navegador ANTES de las consultas pesadas
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>
<!-- PANTALLA DE CARGA END -->
<?php
/* 1) Todas las personas de cada tabla y de cada factor / morbilidad / tipo-nivel: UNA consulta.
   Los factores de riesgo usan el índice idx_ifr_factor_integrante (paso 10 de
   base_datos/indices_optimizacion_reportes.sql); sin él la página funciona, pero más lenta */
$sql = " SELECT 'G' AS t, 1 AS k, COUNT(DISTINCT idintegrante_cf) AS n FROM integrante_ap_sano
         UNION ALL SELECT 'G', 2, COUNT(DISTINCT idintegrante_cf) FROM integrante_factor_riesgo
         UNION ALL SELECT 'G', 3, COUNT(DISTINCT idintegrante_cf) FROM integrante_morbilidad
         UNION ALL SELECT 'G', 4, COUNT(DISTINCT idintegrante_cf) FROM integrante_discapacidad
         UNION ALL SELECT 'FR', idfactor_riesgo_cf, COUNT(DISTINCT idintegrante_cf) FROM integrante_factor_riesgo GROUP BY idfactor_riesgo_cf
         UNION ALL SELECT 'MO', k, COUNT(*) FROM (SELECT DISTINCT idmorbilidad_cf AS k, idintegrante_cf FROM integrante_morbilidad) d GROUP BY k
         UNION ALL SELECT 'DI', k, COUNT(*) FROM (SELECT DISTINCT idnivel_discapacidad_cf * 1000 + idtipo_discapacidad_cf AS k, idintegrante_cf FROM integrante_discapacidad) d GROUP BY k ";
$result = mysqli_query($link, $sql);
$conteo = array();
while ($row = mysqli_fetch_assoc($result)) {
    $conteo[$row['t'] . (int)$row['k']] = (int)$row['n'];
}

/* 2) Personas que NO cumplen el criterio (integrante o carpeta no consolidados) */
$sql = " SELECT i.idintegrante_cf FROM integrante_cf i
         WHERE i.estado <> 'CONSOLIDADO' OR i.estado IS NULL OR i.idcarpeta_familiar IS NULL
         UNION
         SELECT i.idintegrante_cf FROM carpeta_familiar c
         INNER JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
         WHERE c.estado <> 'CONSOLIDADO' OR c.estado IS NULL ";
$result = mysqli_query($link, $sql);
$no_cumplen = array();
while ($row = mysqli_fetch_row($result)) {
    $no_cumplen[] = (int)$row[0];
}

/* 3) Registros de salud de esas personas (por bloques) y se restan sus personas distintas */
$descontar = array();   // clave => array(idintegrante_cf => 1)
$grupo_de  = array('AS' => 'G1', 'FR' => 'G2', 'MO' => 'G3', 'DI' => 'G4');
foreach (array_chunk($no_cumplen, 20000) as $bloque) {
    $in  = implode(',', $bloque);
    $sql = " SELECT 'AS' AS t, 0 AS k, idintegrante_cf FROM integrante_ap_sano WHERE idintegrante_cf IN ($in)
             UNION ALL SELECT 'FR', idfactor_riesgo_cf, idintegrante_cf FROM integrante_factor_riesgo WHERE idintegrante_cf IN ($in)
             UNION ALL SELECT 'MO', idmorbilidad_cf, idintegrante_cf FROM integrante_morbilidad WHERE idintegrante_cf IN ($in)
             UNION ALL SELECT 'DI', idnivel_discapacidad_cf * 1000 + idtipo_discapacidad_cf, idintegrante_cf FROM integrante_discapacidad WHERE idintegrante_cf IN ($in) ";
    $result = mysqli_query($link, $sql);
    while ($row = mysqli_fetch_row($result)) {
        $descontar[$grupo_de[$row[0]]][$row[2]] = 1;
        if ($row[0] !== 'AS') {
            $descontar[$row[0] . (int)$row[1]][$row[2]] = 1;
        }
    }
}
foreach ($descontar as $clave => $personas) {
    if (isset($conteo[$clave])) {
        $conteo[$clave] -= count($personas);
    }
}

/* Resultados con los mismos nombres de antes */
$aparentemente_sano = isset($conteo['G1']) ? $conteo['G1'] : 0;
$factor_riesgo      = isset($conteo['G2']) ? $conteo['G2'] : 0;   // personas con al menos un factor de riesgo
$morbilidad         = isset($conteo['G3']) ? $conteo['G3'] : 0;   // personas con al menos una morbilidad
$discapacidad       = isset($conteo['G4']) ? $conteo['G4'] : 0;
/* Los porcentajes de los tres gráficos van sobre el TOTAL DE INTEGRANTES (igual que los mapas), no sobre la suma de los
   grupos ni sobre las personas del grupo: hay personas en más de un grupo y esa suma supera al total */
$total_integrantes  = 0;
$res_t = mysqli_query($link, " SELECT COUNT(*) FROM integrante_cf ");
if ($res_t && ($row = mysqli_fetch_row($res_t))) { $total_integrantes = (int)$row[0] - count($no_cumplen); }   // todos menos los no consolidados

$conteo_fr   = array();
$conteo_morb = array();
$conteo_dis  = array();   // [nivel][tipo]
foreach ($conteo as $clave => $n) {
    $tipo_clave = substr($clave, 0, 2);
    $id         = (int)substr($clave, 2);
    if ($tipo_clave === 'FR') {
        $conteo_fr[$id] = $n;
    } elseif ($tipo_clave === 'MO') {
        $conteo_morb[$id] = $n;
    } elseif ($tipo_clave === 'DI') {
        $conteo_dis[intdiv($id, 1000)][$id % 1000] = $n;
    }
}

/* Catálogos de discapacidad (para el gráfico y la tabla por tipo y nivel) */
$tipos = array();
$result = mysqli_query($link, " SELECT idtipo_discapacidad_cf, tipo_discapacidad_cf FROM tipo_discapacidad_cf ORDER BY idtipo_discapacidad_cf ");
while ($row = mysqli_fetch_assoc($result)) {
    $tipos[] = $row;
}
$niveles = array();
$result = mysqli_query($link, " SELECT idnivel_discapacidad_cf, nivel_discapacidad_cf FROM nivel_discapacidad_cf ORDER BY idnivel_discapacidad_cf ");
while ($row = mysqli_fetch_assoc($result)) {
    $niveles[] = $row;
}

/* ---------- Catálogos de etiquetas (mismos textos que la versión anterior) ----------
   id => array(etiqueta del gráfico, etiqueta de la tabla) */
$factores = array(
    1  => array('SEDENTARISMO', 'SEDENTARISMO'),
    2  => array('CONSUME ALCOHOL', 'CONSUME ALCOHOL'),
    3  => array('HÁBITO DE FUMAR', 'HÁBITO DE FUMAR'),
    4  => array('CONSUMO DE DROGAS ILÍCITAS', 'CONSUMO DE DROGAS ILÍCITAS'),
    5  => array('PROMISCUIDAD', 'PROMISCUIDAD'),
    6  => array('CONSUME GASEOSAS', 'CONSUME GASEOSAS'),
    7  => array('CONSUME FRITURAS', 'CONSUME FRITURAS'),
    8  => array('CONSUME CONSERVAS', 'CONSUME CONSERVAS'),
    9  => array('CONSUME GOLOSINAS', 'CONSUME GOLOSINAS'),
    10 => array('EXCESO DE SAL', 'EXCESO DE SAL'),
    11 => array('PIEZAS DENTARIAS INCOMPLETAS O CARIES DENTAL', 'PIEZAS DENTARIAS INCOMPLETAS O CARIES DENTAL'),
    12 => array('MENORES DE CINCO AÑOS', 'MENORES DE 5 AÑOS'),
    13 => array('EMBARAZO', 'EMBARAZO'),
    14 => array('MAYOR A SESENTA AÑOS', 'MAYOR A 60 AÑOS'),
    15 => array('OTROS FACTORES DE RIESGO', 'OTROS FACTORES DE RIESGO (DESCRIBIR)'),
);
$morbilidades = array(
    1  => array('TUBERCULOSIS', 'TUBERCULOSIS'),
    2  => array('INFECCIÓN DE TRANSMISIÓN SEXUAL', 'INFECCIÓN DE TRANSMISIÓN SEXUAL'),
    3  => array('MALARIA', 'MALARIA'),
    4  => array('LEPRA', 'LEPRA'),
    5  => array('LEISHMANIASIS', 'LEISHMANIASIS'),
    6  => array('CHAGAS', 'CHAGAS'),
    7  => array('HEPATITIS B o C', 'HEPATITIS B o C'),
    8  => array('ENF. CARDIOVASCULAR', 'ENF. CARDIOVASCULAR'),
    9  => array('HIPERTENSIÓN ARTERIAL', 'HIPERTENSIÓN ARTERIAL'),
    10 => array('DIABETES MELLITUS', 'DIABETES MELLITUS'),
    11 => array('OBESIDAD', 'OBESIDAD'),
    12 => array('INSUF. RENAL CRÓNICA', 'INSUF. RENAL CRÓNICA'),
    13 => array('ENF. REUMÁTICAS DEFORMANTES', 'ENF. REUMÁTICAS DEFORMANTES'),
    14 => array('ENF. PULMONAR OBSTRUCTIVA CRÓNICA', 'ENF. PULMONAR OBSTRUCTIVA CRÓNICA'),
    15 => array('ENF. AUTOINMUNES', 'ENF. AUTOINMUNES'),
    16 => array('ENF. HEMATOLÓGICAS', 'ENF. HEMATOLÓGICAS'),
    17 => array('ASMA', 'ASMA'),
    18 => array('CÁNCER', 'CÁNCER'),
    19 => array('OTRAS ENFERMEDADES CRONICAS', 'OTRAS ENFERMEDADES (DESCRIBIR)'),
);
/* Último valor de cada fila = URL del enlace VER MAPA (reemplazar '#' por la página del mapa) */
$grupos_salud = array(
    1 => array('GRUPO I  APARENTEMENTE SANOS',   'APARENTEMENTE SANOS',    $aparentemente_sano, 'aparentemente_sanos_deptos.php', 'aparentemente_sanos_redes.php', 'piramide_aparentemente_sanos_nal.php', 'mapa_ap_sanos.php'),
    2 => array('GRUPO II  FACTORES DE RIESGO',   'CON FACTORES DE RIESGO', $factor_riesgo,      'grupo_riesgo_deptos.php',        'grupo_riesgo_redes.php',        'piramide_grupo_riesgo_nal.php', 'mapa_grupo_riesgo.php'),
    3 => array('GRUPO III  MORBILIDAD',          'CON MORBILIDAD',         $morbilidad,         'grupo_morbilidad_deptos.php',    'grupo_morbilidad_redes.php',    'piramide_grupo_morbilidad_nal.php', 'mapa_grupo_morbilidad.php'),
    4 => array('GRUPO IV  DISCAPACIDAD',         'CON DISCAPACIDAD',       $discapacidad,       'grupo_discapacidad_deptos.php',  'grupo_discapacidad_redes.php',  'piramide_grupo_discapacidad_nal.php', 'mapa_grupo_discapacidad.php'),
);

/* ---------- Datos para los gráficos (porcentajes) ---------- */
$datos_grupos = array();
foreach ($grupos_salud as $g) {
    $datos_grupos[] = array('name' => $g[0], 'y' => porcentaje($g[2], $total_integrantes));
}
$datos_fr = array();
foreach ($factores as $id => $f) {
    $n = isset($conteo_fr[$id]) ? $conteo_fr[$id] : 0;
    $datos_fr[] = array('name' => $f[0], 'y' => porcentaje($n, $total_integrantes));
}
$datos_morb = array();
foreach ($morbilidades as $id => $m) {
    $n = isset($conteo_morb[$id]) ? $conteo_morb[$id] : 0;
    $datos_morb[] = array('name' => $m[0], 'y' => porcentaje($n, $total_integrantes));
}
$categorias_dis = array();
foreach ($tipos as $t) {
    $categorias_dis[] = $t['tipo_discapacidad_cf'];
}
$series_dis = array();
foreach ($niveles as $nv) {
    $data = array();
    foreach ($tipos as $t) {
        $idn = (int)$nv['idnivel_discapacidad_cf'];
        $idt = (int)$t['idtipo_discapacidad_cf'];
        $data[] = isset($conteo_dis[$idn][$idt]) ? $conteo_dis[$idn][$idt] : 0;
    }
    $series_dis[] = array('name' => $nv['nivel_discapacidad_cf'], 'data' => $data);
}

$json_flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP;

/* Celda con enlace que abre una ventana emergente */
function celda_enlace($href, $texto, $ventana) {
    return '<td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">'
         . '<a href="' . htmlspecialchars($href) . '" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, \'' . $ventana . '\'); return false;">'
         . $texto . '</a></td>';
}

/* Script de un gráfico de columnas en porcentaje */
function grafico_porcentaje($contenedor, $titulo, $serie, $datos, $f_emision, $json_flags) {
?>
<script type="text/javascript">
$(function () {
    $('#<?php echo $contenedor; ?>').highcharts({
        chart: { type: 'column' },
        title: { text: <?php echo json_encode($titulo, $json_flags); ?> },
        subtitle: { text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision; ?>' },
        xAxis: { type: 'category' },
        yAxis: { title: { text: 'PORCENTAJE DE INTEGRANTES' } },
        legend: { enabled: false },
        plotOptions: {
            series: {
                borderWidth: 0,
                dataLabels: { enabled: true, format: '{point.y:.2f}%' }
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
            pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> del total de Integrantes<br/>'
        },
        series: [{
            name: <?php echo json_encode($serie, $json_flags); ?>,
            colorByPoint: true,
            data: <?php echo json_encode($datos, $json_flags); ?>
        }]
    });
});
</script>
<?php
}

$estilo_th  = 'font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;';
$estilo_td  = 'font-size: 12px; font-family: Arial; text-align: center;';
$estilo_txt = 'font-size: 12px; font-family: Arial;';
$estilo_num = 'font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;';
?>

<!----- GRUPOS DE SALUD BEGIN ------>
<?php grafico_porcentaje('grupo_salud', ' SALUD DE LOS INTEGRANTES DE LA FAMILIA - NIVEL NACIONAL ', 'Grupo de Salud', $datos_grupos, $f_emision, $json_flags); ?>

<div id="grupo_salud" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<table width="820" border="1" align="center" cellspacing="0">
    <tbody>
        <tr>
            <td width="37" style="<?php echo $estilo_th; ?>">N°</td>
            <td width="170" style="<?php echo $estilo_th; ?>">GRUPO DE SALUD</td>
            <td width="80" style="<?php echo $estilo_th; ?>">N° DE INTEGRANTES</td>
            <td width="70" style="<?php echo $estilo_th; ?>">%</td>
            <td width="100" style="<?php echo $estilo_th; ?>">DEPARTAMENTOS</td>
            <td width="100" style="<?php echo $estilo_th; ?>">REDES DE SALUD</td>
            <td width="100" style="<?php echo $estilo_th; ?>">ETÁREO</td>
            <td width="100" style="<?php echo $estilo_th; ?>">VER MAPA</td>
        </tr>
<?php foreach ($grupos_salud as $n => $g) { ?>
        <tr>
            <td style="<?php echo $estilo_td; ?>"><?php echo $n; ?></td>
            <td style="<?php echo $estilo_txt; ?>"><?php echo $g[1]; ?></td>
            <td style="<?php echo $estilo_num; ?>"><?php echo $g[2]; ?></td>
            <td style="<?php echo $estilo_num; ?>"><?php echo number_format(porcentaje($g[2], $total_integrantes), 2, '.', ''); ?>%</td>
            <?php echo celda_enlace($g[3], 'DEPARTAMENTOS', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace($g[4], 'REDES DE SALUD', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace($g[5], 'VER PIRAMIDE', 'width=800,height=800,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace($g[6], 'VER MAPA', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
        </tr>
<?php } ?>
    </tbody>
</table>
<p style="text-align: center; font-family: Arial; font-size: 11px; color: #666;">
Porcentajes sobre el total de <?php echo number_format($total_integrantes, 0, ',', '.'); ?> integrantes: una persona puede estar en más de un grupo, por eso los porcentajes no suman 100 %. También puede haber integrantes sin ningún grupo registrado.</p>
<!----- GRUPOS DE SALUD END ------>

</br>
</br>
<!----- FACTORES DE RIESGO BEGIN ------>
<?php grafico_porcentaje('grupo_riesgo', 'GRUPO II - FACTORES DE RIESGO - NIVEL NACIONAL', 'Grupo II', $datos_fr, $f_emision, $json_flags); ?>

<div id="grupo_riesgo" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<table width="850" border="1" align="center" cellspacing="0">
    <tbody>
        <tr>
            <td width="37" style="<?php echo $estilo_th; ?>">N°</td>
            <td width="250" style="<?php echo $estilo_th; ?>">FACTORES DE RIESGO</td>
            <td width="110" style="<?php echo $estilo_th; ?>">N° DE INTEGRANTES</td>
            <td width="106" style="<?php echo $estilo_th; ?>">DEPARTAMENTOS</td>
            <td width="106" style="<?php echo $estilo_th; ?>">REDES DE SALUD</td>
            <td width="106" style="<?php echo $estilo_th; ?>">PIRAMIDE</td>
            <td width="106" style="<?php echo $estilo_th; ?>">VER MAPA</td>
        </tr>
<?php foreach ($factores as $id => $f) { ?>
        <tr>
            <td style="<?php echo $estilo_td; ?>"><?php echo $id; ?></td>
            <td style="<?php echo $estilo_txt; ?>"><?php echo $f[1]; ?></td>
            <td style="<?php echo $estilo_num; ?>"><?php echo isset($conteo_fr[$id]) ? $conteo_fr[$id] : 0; ?></td>
            <?php echo celda_enlace('factores_riesgo_deptos.php?idfactor_riesgo_cf=' . $id, 'DEPARTAMENTOS', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace('factores_riesgo_redes.php?idfactor_riesgo_cf=' . $id, 'REDES DE SALUD', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace('piramide_factores_riesgo_nal.php?idfactor_riesgo_cf=' . $id, 'VER PIRAMIDE', 'width=800,height=800,scrollbars=YES,top=60,left=500'); ?>
            <?php echo celda_enlace('mapa_factores_riesgo.php?idfactor_riesgo_cf=' . $id, 'VER MAPA', 'width=1000,height=900,scrollbars=YES,top=60,left=500'); ?>
        </tr>
<?php } ?>
    </tbody>
</table>
<!----- FACTORES DE RIESGO END ------>

</br>
</br>
<!----- MORBILIDAD BEGIN ------>
<?php grafico_porcentaje('grupo_morbilidad', 'GRUPO III - MORBILIDAD - NIVEL NACIONAL', 'Grupo III', $datos_morb, $f_emision, $json_flags); ?>

<div id="grupo_morbilidad" style="min-width: 310px; height: 400px; margin: 0 auto"></div>

<table width="850" border="1" align="center" cellspacing="0">
    <tbody>
        <tr>
            <td width="37" style="<?php echo $estilo_th; ?>">N°</td>
            <td width="250" style="<?php echo $estilo_th; ?>">MORBILIDAD</td>
            <td width="110" style="<?php echo $estilo_th; ?>">N° DE INTEGRANTES</td>
            <td width="106" style="<?php echo $estilo_th; ?>">DEPARTAMENTOS</td>
            <td width="106" style="<?php echo $estilo_th; ?>">REDES DE SALUD</td>
            <td width="106" style="<?php echo $estilo_th; ?>">PIRAMIDE</td>
            <td width="106" style="<?php echo $estilo_th; ?>">VER MAPA</td>
        </tr>
<?php foreach ($morbilidades as $id => $m) { ?>
        <tr>
            <td style="<?php echo $estilo_td; ?>"><?php echo $id; ?></td>
            <td style="<?php echo $estilo_txt; ?>"><?php echo $m[1]; ?></td>
            <td style="<?php echo $estilo_num; ?>"><?php echo isset($conteo_morb[$id]) ? $conteo_morb[$id] : 0; ?></td>
            <?php echo celda_enlace('morbilidad_cf_deptos.php?idmorbilidad_cf=' . $id, 'DEPARTAMENTOS', 'width=1000,height=900,scrollbars=YES,top=60,left=600'); ?>
            <?php echo celda_enlace('morbilidad_cf_redes.php?idmorbilidad_cf=' . $id, 'REDES DE SALUD', 'width=1000,height=900,scrollbars=YES,top=60,left=600'); ?>
            <?php echo celda_enlace('piramide_morbilidad_nal.php?idmorbilidad_cf=' . $id, 'VER PIRAMIDE', 'width=800,height=800,scrollbars=YES,top=60,left=600'); ?>
            <?php echo celda_enlace('mapa_morbilidad.php?idmorbilidad_cf=' . $id, 'VER MAPA', 'width=1000,height=900,scrollbars=YES,top=60,left=600'); ?>
        </tr>
<?php } ?>
    </tbody>
</table>
<!----- MORBILIDAD END ------>

</br>
</br>
<!----- DISCAPACIDAD BEGIN ------>
<script type="text/javascript">
$(function () {
    $('#grupo_discapacidad').highcharts({
        chart: { type: 'column' },
        title: { text: 'GRUPO IV - DISCAPACIDAD POR TIPO Y NIVEL EN LOS INTEGRANTES DE LA FAMILIA - NIVEL NACIONAL' },
        subtitle: { text: 'Fuente: Sistema Medi-Safci al <?php echo $f_emision; ?>' },
        xAxis: {
            categories: <?php echo json_encode($categorias_dis, $json_flags); ?>,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: { text: 'DISCAPACIDAD - NIVEL NACIONAL' }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>{point.y} Integrantes con Discapacidad </b></td></tr>',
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
        series: <?php echo json_encode($series_dis, $json_flags); ?>
    });
});
</script>

<div id="grupo_discapacidad" style="min-width: 410px; height: 400px; margin: 0 auto"></div>

<table width="800" border="1" align="center" cellspacing="0">
    <tbody>
        <tr>
            <td width="150" bgcolor="#C3EDD7" style="font-family: Arial; font-size: 12px; color: #205332;"><strong>NIVEL DE DISCAPCIDAD</strong></td>
            <td width="650" bgcolor="#C3EDD7" style="font-family: Arial; font-size: 12px; color: #284A1F; text-align: center;"><strong>TIPOS DE DISCAPACIDAD</strong></td>
        </tr>
<?php foreach ($niveles as $nv) {
    $idn = (int)$nv['idnivel_discapacidad_cf']; ?>
        <tr>
            <td bgcolor="#E5F3EC" style="font-family: Arial; font-size: 12px;"><strong><?php echo htmlspecialchars($nv['nivel_discapacidad_cf']); ?></strong></td>
            <td>
                <table width="736" border="0">
                    <tbody>
                        <tr>
<?php foreach ($tipos as $t) {
    $idt = (int)$t['idtipo_discapacidad_cf'];
    $n   = isset($conteo_dis[$idn][$idt]) ? $conteo_dis[$idn][$idt] : 0; ?>
                            <td width="138">
                                <span style="font-family: Arial; font-size: 12px;">
                                <?php echo htmlspecialchars($t['tipo_discapacidad_cf']); ?>:
                                <a href="discapacidad_cf_deptos.php?idnivel_discapacidad_cf=<?php echo $idn; ?>&idtipo_discapacidad_cf=<?php echo $idt; ?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=50,left=200'); return false;"><?php if ($n > 0) { echo $n; } ?></a>
                                </br>
                                <a href="piramide_discapacidad_nal.php?idnivel_discapacidad_cf=<?php echo $idn; ?>&idtipo_discapacidad_cf=<?php echo $idt; ?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=800,height=650,scrollbars=YES,top=60,left=600'); return false;">ETÁREO</a>
                                </br>
                                <a href="mapa_discapacidad.php?idnivel_discapacidad_cf=<?php echo $idn; ?>&idtipo_discapacidad_cf=<?php echo $idt; ?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=900,scrollbars=YES,top=60,left=600'); return false;">VER MAPA</a>
                                </span>
                            </td>
<?php } ?>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
<?php } ?>
    </tbody>
</table>
</br>
</br>
<!----- DISCAPACIDAD END ------>

        <script src="../js/salud_integrantes.js"></script>
        <script src="../js/modules/data.js"></script>
        <script src="../js/modules/drilldown.js"></script>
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
