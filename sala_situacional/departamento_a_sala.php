<?php include("../cabf.php"); ?>
<?php include("../inc.config.php");
$gestion = date("Y");

$iddepartamento = isset($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;

$sql_cord = "  SELECT area_influencia.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, area_influencia.latitud, area_influencia.longitud  ";
$sql_cord.= "  FROM area_influencia, tipo_area_influencia, establecimiento_salud WHERE area_influencia.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud  ";
$sql_cord.= "  AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND establecimiento_salud.iddepartamento = $iddepartamento ORDER BY area_influencia.idarea_influencia DESC LIMIT 1 ";
$result_cord = mysqli_query($link,$sql_cord);
$row_cord = $result_cord ? mysqli_fetch_array($result_cord) : null;


$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento = $iddepartamento ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = $result_dep ? mysqli_fetch_array($result_dep) : null;
$nombre_departamento = $row_dep ? $row_dep[1] : '';

/* Si no hay coordenadas de referencia, centramos el mapa en Bolivia para no romper el JavaScript */
$latitud_c  = ($row_cord && is_numeric($row_cord[3])) ? (float)$row_cord[3] : -16.5;
$longitud_c = ($row_cord && is_numeric($row_cord[4])) ? (float)$row_cord[4] : -64.5;
$zoom_c     = "7";
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SALA SITUACIONAL DE SALUD - SAFCI</title>

    <!-- Custom fonts for this template -->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">

    <!-- Custom styles for this template -->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" integrity="sha256-kLaT2GOSpHechhsozzB+flnD+zUyjE2LlfWPgU04xyI=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js" integrity="sha256-WBkoXOwTeyKclOHuWtc+i2uENFpDZ9YPdf5Hf+D7ewM=" crossorigin=""></script>

</head>

<body id="page-top">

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
    <div class="texto-loader">Procesando SALA SITUACIONAL DEPARTAMENTAL, por favor espere...</div>
</div>

<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();

/* ================= CONSULTAS (optimizadas) ================= */

/* Encabezado: municipios, establecimientos y áreas de influencia en UNA consulta
   (el +MAX(... IS NULL) cuenta NULL como un grupo, igual que el GROUP BY original) */
$sql_h = " SELECT COUNT(DISTINCT idmunicipio)             + IFNULL(MAX(idmunicipio IS NULL), 0)             AS municipios,
                  COUNT(DISTINCT idestablecimiento_salud) + IFNULL(MAX(idestablecimiento_salud IS NULL), 0) AS establecimientos,
                  COUNT(DISTINCT idarea_influencia)       + IFNULL(MAX(idarea_influencia IS NULL), 0)       AS areas
           FROM carpeta_familiar
           WHERE estado = 'CONSOLIDADO' AND iddepartamento = $iddepartamento ";
$row_h = mysqli_fetch_assoc(mysqli_query($link, $sql_h));
$municipios       = (int)$row_h['municipios'];
$establecimientos = (int)$row_h['establecimientos'];
$areas_influencia = (int)$row_h['areas'];

/* Habitantes carpetizados en el departamento */
$sql_int = " SELECT COUNT(*) FROM carpeta_familiar c
             INNER JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE c.estado = 'CONSOLIDADO' AND c.iddepartamento = $iddepartamento ";
$row_int = mysqli_fetch_array(mysqli_query($link, $sql_int));
$integrantes_cf = number_format((int)$row_int[0], 0, '.', '.');

/* Área intersectorial (la tabla puede no existir en algunas bases: se controla el error) */
$result_gp = mysqli_query($link, " SELECT idgestion_participativa FROM gestion_participativa WHERE iddepartamento = $iddepartamento LIMIT 1 ");
$tiene_gestion_participativa = ($result_gp && mysqli_num_rows($result_gp) > 0);

/* ---- Datos del mapa: antes eran 4 consultas POR MUNICIPIO, ahora 4 consultas en total ---- */
$mapa_municipios = array();   // idmunicipio => nombre
$sql2 = " SELECT establecimiento_salud.idmunicipio, municipios.municipio FROM establecimiento_salud, municipios  ";
$sql2.= " WHERE establecimiento_salud.idmunicipio=municipios.idmunicipio AND establecimiento_salud.latitud != '' ";
$sql2.= " AND establecimiento_salud.longitud != '' AND establecimiento_salud.iddepartamento = $iddepartamento GROUP BY establecimiento_salud.idmunicipio ";
$result2 = mysqli_query($link, $sql2);
while ($row2 = mysqli_fetch_array($result2)) {
    $mapa_municipios[(int)$row2[0]] = $row2[1];
}

$mapa_coord     = array();  // idmunicipio => [lat, lng]  (último establecimiento con coordenadas)
$mapa_poblacion = array();  // idmunicipio => integrantes consolidados
$mapa_personal  = array();  // idmunicipio => N° de personal SAFCI
$mapa_convenio  = array();  // idmunicipio => vigencia del último convenio

if (!empty($mapa_municipios)) {
    $ids_mun = implode(',', array_keys($mapa_municipios));

    /* Coordenadas: último establecimiento (mayor id) con latitud/longitud de cada municipio */
    $sql3 = " SELECT e.idmunicipio, e.latitud, e.longitud FROM establecimiento_salud e
              WHERE e.idestablecimiento_salud IN (
                    SELECT MAX(e2.idestablecimiento_salud) FROM establecimiento_salud e2
                    INNER JOIN municipios m   ON m.idmunicipio = e2.idmunicipio
                    INNER JOIN departamento d ON d.iddepartamento = e2.iddepartamento
                    WHERE e2.latitud != '' AND e2.longitud != '' AND e2.idmunicipio IN ($ids_mun)
                    GROUP BY e2.idmunicipio ) ";
    $result3 = mysqli_query($link, $sql3);
    while ($row3 = mysqli_fetch_array($result3)) {
        $mapa_coord[(int)$row3[0]] = array($row3[1], $row3[2]);
    }

    /* Población (integrantes consolidados) y personal SAFCI por municipio */
    $sql4 = " SELECT c.idmunicipio,
                     SUM(i.estado = 'CONSOLIDADO') AS poblacion,
                     COUNT(DISTINCT c.idusuario) + IFNULL(MAX(c.idusuario IS NULL), 0) AS personal
              FROM carpeta_familiar c
              LEFT JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
              WHERE c.estado = 'CONSOLIDADO' AND c.idmunicipio IN ($ids_mun)
              GROUP BY c.idmunicipio ";
    $result4 = mysqli_query($link, $sql4);
    while ($row4 = mysqli_fetch_assoc($result4)) {
        $mapa_poblacion[(int)$row4['idmunicipio']] = (int)$row4['poblacion'];
        $mapa_personal[(int)$row4['idmunicipio']]  = (int)$row4['personal'];
    }

    /* Convenio SAFCI: vigencia del último registro de gestión participativa por municipio */
    $sql6 = " SELECT g.idmunicipio, v.vigencia_convenio
              FROM gestion_participativa g
              INNER JOIN vigencia_convenio v ON v.idvigencia_convenio = g.idvigencia_convenio
              WHERE g.idgestion_participativa IN (
                    SELECT MAX(g2.idgestion_participativa) FROM gestion_participativa g2
                    INNER JOIN vigencia_convenio v2 ON v2.idvigencia_convenio = g2.idvigencia_convenio
                    WHERE g2.idmunicipio IN ($ids_mun)
                    GROUP BY g2.idmunicipio ) ";
    $result6 = mysqli_query($link, $sql6);
    if ($result6) {
        while ($row6 = mysqli_fetch_array($result6)) {
            $mapa_convenio[(int)$row6[0]] = $row6[1];
        }
    }
}
?>


    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
        <div class="container-fluid">


            <div class="card shadow mb-4">
                    <div class="card-header py-3">

                        <h4 class="m-0 font-weight-bold text-primary">SALA SITUACIONAL DE SALUD</h4>
                        <h2 class="m-0 font-weight-bold text-info">DEPARTAMENTO : <?php echo htmlspecialchars(mb_strtoupper($nombre_departamento));?></h2>
                        </br>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE HABITANTES CARPETIZADOS EN EL DEPARTAMENTO = <?php echo $integrantes_cf;?></h6>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE MUNICIPIOS CON COBERTURA SAFCI EN EL DEPARTAMENTO = <?php echo $municipios;?></h6>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE ESTABLECIMIENTOS DE SALUD EN EL DEPARTAMENTO = <?php echo $establecimientos;?></h6>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE ÁREAS DE INFLUENCIA EN EL DEPARTAMENTO = <?php echo $areas_influencia;?></h6>


                    </div> 
                     
                <div class="card-body">
                   
                        <div class="form-group row">
                            <div class="col-sm-3">
                                    <div class="card bg-primary text-white shadow">
                                        <div class="card-body">
                                            COMPONENTE DE ATENCIÓN INTEGRAL
                                        </div>
                                    </div>
                                    <hr>
                        <!-------- ATENCION INTEGRAL begin ------>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../sala_situacional/estimacion_poblacion_depto.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1500,height=800,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                            POBLACIÓN (ÁREA DEMOGRÁFICA)</div></a>  
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../carpetas_familiares/piramide_poblacional_deptal.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=750,scrollbars=YES,top=50,left=100'); return false;">  
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                            PIRÁMIDE POBLACIONAL</div>
                                        </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../carpetas_familiares/grafica_defuncion_cf_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=850,height=580,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                        DEFUNCIÓN EN LAS FAMILIAS</div>
                                        </a> 
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../carpetas_familiares/salud_integrantes_grafica_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=850,height=800,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                        ESTADO DE LA SALUD FAMILIAR</div>
                                        </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                    <a href="../carpetas_familiares/grafica_programa_social_cf_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=650,scrollbars=YES,top=50,left=100'); return false;">
                                    <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                    MONITOREO DE PROGRAMAS SOCIALES</div>
                                    </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../produccion_servicios/atenciones_psafci_diarias_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1200,height=850,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                        MONITOREO ATENCIONES MÉDICAS PSAFCI</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../administrar_sistema/reporte_ep_semanal_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=600,height=900,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                            VIGILANCIA EPIDEMIOLÓGICA</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../administrar_sistema/reporte_ep_desastres_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=400,height=750,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                           DESASTRES</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto"> 
                                        <a href="../implementacion_safci/mapa_desastres_safci_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=850,scrollbars=YES,top=50,left=400'); return false;">
                                            <i class="fas fa-map fa-2x text-gray-300"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                        <!-------- ATENCION INTEGRAL end ------>
                            </div>
                            <div class="col-sm-6">                                
                                <div class="col-lg-12 mb-4">
                                <a href="../sala_situacional/mapa_departamento.php?iddepartamento_mapa=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1400,height=900,scrollbars=YES,top=50,left=400'); return false;">
                                     <div class="card bg-info text-white shadow">
                                       <div class="card-body">
                                            MAPA PARLANTE
                                        </div>
                                    </div></a>
                                </div>
                    <!-------- MAPA PARLANTE begin ------>

                    <div id="safci" style="width: 100%; height: 680px;"></div>

<hr>
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../seguimiento_familiar/reporte_riesgos_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1200,height=850,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-info text-uppercase mb-1">
                                         RIÉSGO PERSONAL</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <a href="../seguimiento_familiar/mapa_visitas_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1400,height=1100,scrollbars=YES,top=50,left=400'); return false;">
                                            <i class="fas fa-map fa-2x text-gray-300"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-danger shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../seguimiento_familiar/visitas_safci_diarias_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1280,height=900,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-danger text-uppercase mb-1">
                                           VISITAS DIARIAS - DEPARTAMENTO</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-------- MAPA PARLANTE begin ------>
                            </div>
                            <div class="col-sm-3">
                                <div class="card bg-success text-white shadow">
                                    <div class="card-body">
                                        COMPONENTE DE GESTIÓN PARTICIPATIVA
                                    </div>
                                </div>
                                <hr>
                        <!-------- GESTIÓN PARTICIPATIVA begin ------>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="avance_carpetas_familiares_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1200,height=900,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-success text-uppercase mb-1">
                                            AVANCE DE CARPETAS FAMILIARES</div>
                                        </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <a href="../carpetas_familiares/monitoreo_determinantes_cf_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=600,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-success text-uppercase mb-1">
                                            MONITOREO DETERMINANTES DE LA SALUD</div>
                                        </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                    <a href="../carpetas_familiares/grafica_socioeconomica_cf_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=700,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-success text-uppercase mb-1">
                                            ÁREA SOCIOECONÓMICA-PRODUCTIVA</div>
                                    </a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                 <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                    <a href="../carpetas_familiares/grafica_pertenencia_cultural_cf_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=950,height=700,scrollbars=YES,top=50,left=100'); return false;">
                                        <div class="text-xm font-weight-bold text-success text-uppercase mb-1">
                                            ÁREA INTERCULTURAL</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </a>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-xl-12 col-md-3 mb-2">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
<?php if ($tiene_gestion_participativa) { ?>
            <a href="gestion_participativa_sala_dep.php?iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=860,scrollbars=YES,top=50,left=100'); return false;">                                        
            <div class="text-xm font-weight-bold text-success text-uppercase mb-1">
                ÁREA INTERSECTORIAL</div>
            </a>
        <?php } else { ?>

            <div class="text-xm font-weight-bold text-danger text-uppercase mb-1">
                SIN INFORMACIÓN DE ÁREA INTERSECTORIAL</div>
            <?php } ?>



                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                        <!-------- GESTIÓN PARTICIPATIVA end ------>

            <!-- End of Main Content -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Bootstrap core JavaScript-->
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="../js/sb-admin-2.min.js"></script>

    <!-- Se quitaron municipios.js (21,9 MB) y establecimientos.js (0,9 MB): esta página no los utiliza -->
    <script>

        var mapbox_url = 'https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token=pk.eyJ1Ijoiam9ubnltY2N1bGxhZ2giLCJhIjoiY2xsYzdveWh4MGhwcjN0cXV5Z3BwMXA1dCJ9.QoEHzPNq9DtTRrdtXfOdrw';
        var mapbox_attribution = '© Mapbox © OpenStreetMap Contributors';
        var esri_url ='https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
        var esri_attribution = '© Esri © OpenStreetMap Contributors';
      

        var Icono = L.icon({
        iconUrl: "marcadores/comunidad.png",
        iconSize: [35, 35],
        iconAnchor: [15, 40],
        shadowUrl: "marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Icono2 = L.icon({
        iconUrl: "marcadores/marcador_blanco_azul.png",
        iconSize: [40, 40],
        iconAnchor: [15, 40],
        shadowUrl: "marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var lyr_streets   = L.tileLayer(mapbox_url, {id: 'safci', maxZoom: 18, tileSize: 512, zoomOffset: -1, attribution: mapbox_attribution});
        var lyr_satellite = L.tileLayer(esri_url, {id: 'safci', maxZoom: 19, tileSize: 512, zoomOffset: -1, attribution: esri_attribution});
        var marker = L.marker([<?php echo $latitud_c;?>, <?php echo $longitud_c;?>]).bindPopup(<?php echo json_encode("Departamento : ".$nombre_departamento, JSON_UNESCAPED_UNICODE);?>);

        var lg_markers = L.layerGroup([marker]);

        var map = L.map('safci', {
            center: [<?php echo $latitud_c;?>, <?php echo $longitud_c;?>],
            zoom: <?php echo $zoom_c;?>,
            layers: [lyr_streets, lyr_satellite,  lg_markers]
        });  

        var baseMaps = {
            "MAPA": lyr_streets,
            "SATÉLITE": lyr_satellite
        };
        var overlayMaps = {
            "Marcador": lg_markers,
        };

        L.control.layers(baseMaps, overlayMaps).addTo(map);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: 'PROGRAMA SAFCI-MI SALUD'
        }).addTo(map);

<?php
foreach ($mapa_municipios as $idmun => $nombre_mun) {
    if (!isset($mapa_coord[$idmun]) || !is_numeric($mapa_coord[$idmun][0]) || !is_numeric($mapa_coord[$idmun][1])) {
        continue; // sin coordenadas válidas no se puede dibujar el marcador
    }
    $poblacion = isset($mapa_poblacion[$idmun]) ? $mapa_poblacion[$idmun] : 0;
    $personal  = isset($mapa_personal[$idmun])  ? $mapa_personal[$idmun]  : 0;
    $convenio  = isset($mapa_convenio[$idmun])  ? $mapa_convenio[$idmun]  : 'SIN DECLARAR';

    $popup = '<p>Municipio: '.htmlspecialchars($nombre_mun).'</p>'
           . '<p>Población segun CF : '.$poblacion.' Habitantes.</p>'
           . '<p> Personal SAFCI : '.$personal.'</p>'
           . '<p> CONVENIO SAFCI : '.htmlspecialchars($convenio).'</p>'
           . '<p><a href="municipio_a_sala_d.php?idmunicipio='.$idmun.'" target="_blank" '
           . 'onclick="window.open(this.href, this.target, \'width=1400,height=900,scrollbars=YES,top=30,left=150\'); return false;">SALA SITUACIONAL</a></p>';
?>
        L.marker([<?php echo (float)$mapa_coord[$idmun][0];?>, <?php echo (float)$mapa_coord[$idmun][1];?>]).addTo(map).bindPopup(<?php echo json_encode($popup, JSON_UNESCAPED_UNICODE);?>);
<?php
}
?>
    </script>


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
