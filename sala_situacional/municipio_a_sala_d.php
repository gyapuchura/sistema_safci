<?php include("../cabf.php"); ?>
<?php include("../inc.config.php");
$gestion = date("Y");

$idmunicipio = isset($_GET['idmunicipio']) ? (int)$_GET['idmunicipio'] : 0;

$sql_cord = "  SELECT area_influencia.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, area_influencia.latitud, area_influencia.longitud  ";
$sql_cord.= "  FROM area_influencia, tipo_area_influencia, establecimiento_salud WHERE area_influencia.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud  ";
$sql_cord.= "  AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND establecimiento_salud.idmunicipio = $idmunicipio ORDER BY area_influencia.idarea_influencia DESC LIMIT 1 ";
$result_cord = mysqli_query($link,$sql_cord);
$row_cord = $result_cord ? mysqli_fetch_array($result_cord) : null;

$sql_mun = " SELECT idmunicipio, municipio FROM municipios WHERE idmunicipio = $idmunicipio ";
$result_mun = mysqli_query($link,$sql_mun);
$row_mun = $result_mun ? mysqli_fetch_array($result_mun) : null;
$nombre_municipio = $row_mun ? $row_mun[1] : '';

/* Coordenadas a mostrar en el encabezado (tal como están en la BD) */
$latitud_txt  = $row_cord ? $row_cord[3] : '';
$longitud_txt = $row_cord ? $row_cord[4] : '';
/* Si no hay coordenadas de referencia, centramos el mapa en Bolivia para no romper el JavaScript */
$latitud_c  = ($row_cord && is_numeric($row_cord[3])) ? (float)$row_cord[3] : -16.5;
$longitud_c = ($row_cord && is_numeric($row_cord[4])) ? (float)$row_cord[4] : -64.5;
$zoom_c     = ($row_cord && is_numeric($row_cord[3])) ? "13" : "6";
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

<body id="page-top" class="bloqueado">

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
    <div class="texto-loader">Procesando SALA SITUACIONAL MUNICIPAL, por favor espere...</div>
</div>

<?php
/* Enviamos la pantalla de carga al navegador ANTES de ejecutar las consultas */
if (ob_get_level() == 0) ob_start();
echo str_pad('', 4096); // Relleno de 4KB para forzar el vaciado en servidores con GZIP
ob_flush();
flush();

/* ================= CONSULTAS (optimizadas) ================= */

/* Encabezado: áreas de influencia y establecimientos en UNA consulta
   (el +MAX(... IS NULL) cuenta NULL como un grupo, igual que el GROUP BY original) */
$sql_h = " SELECT COUNT(DISTINCT idarea_influencia)       + IFNULL(MAX(idarea_influencia IS NULL), 0)       AS areas,
                  COUNT(DISTINCT idestablecimiento_salud) + IFNULL(MAX(idestablecimiento_salud IS NULL), 0) AS establecimientos
           FROM carpeta_familiar
           WHERE estado = 'CONSOLIDADO' AND idmunicipio = $idmunicipio ";
$row_h = mysqli_fetch_assoc(mysqli_query($link, $sql_h));
$areas_influencia = (int)$row_h['areas'];
$establecimientos = (int)$row_h['establecimientos'];

/* Habitantes carpetizados en el municipio */
$sql_int = " SELECT COUNT(*) FROM carpeta_familiar c
             INNER JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE c.estado = 'CONSOLIDADO' AND c.idmunicipio = $idmunicipio ";
$row_int = mysqli_fetch_array(mysqli_query($link, $sql_int));
$integrantes_cf = number_format((int)$row_int[0], 0, '.', '.');

/* Área intersectorial (la tabla puede no existir en algunas bases: se controla el error) */
$result_gp = mysqli_query($link, " SELECT idgestion_participativa FROM gestion_participativa WHERE idmunicipio = $idmunicipio LIMIT 1 ");
$tiene_gestion_participativa = ($result_gp && mysqli_num_rows($result_gp) > 0);

/* ---- Marcadores de áreas de influencia: antes 3 consultas POR ÁREA, ahora 3 consultas en total ---- */
$areas = array();
$sql5 = " SELECT carpeta_familiar.idarea_influencia, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, area_influencia.latitud, area_influencia.longitud, carpeta_familiar.idusuario   ";
$sql5.= " FROM carpeta_familiar, area_influencia, tipo_area_influencia WHERE carpeta_familiar.idarea_influencia=area_influencia.idarea_influencia ";
$sql5.= " AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND carpeta_familiar.idmunicipio = $idmunicipio GROUP BY carpeta_familiar.idarea_influencia ";
$result5 = mysqli_query($link, $sql5);
while ($row5 = mysqli_fetch_array($result5)) {
    $areas[] = $row5;
}

$area_habitantes = array();  // idarea_influencia => integrantes en carpetas consolidadas
$area_familias   = array();  // idarea_influencia => carpetas consolidadas
$medicos         = array();  // idusuario => nombre completo

if (!empty($areas)) {
    $ids_area = array();
    $ids_usr  = array();
    foreach ($areas as $a) {
        $ids_area[] = (int)$a[0];
        if ($a[5] !== null && $a[5] !== '') $ids_usr[] = (int)$a[5];
    }
    $ids_area = implode(',', array_unique($ids_area));

    /* Habitantes y familias por área de influencia */
    $sql6 = " SELECT c.idarea_influencia,
                     COUNT(i.idintegrante_cf)             AS habitantes,
                     COUNT(DISTINCT c.idcarpeta_familiar) AS familias
              FROM carpeta_familiar c
              LEFT JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
              WHERE c.estado = 'CONSOLIDADO' AND c.idarea_influencia IN ($ids_area)
              GROUP BY c.idarea_influencia ";
    $result6 = mysqli_query($link, $sql6);
    while ($row6 = mysqli_fetch_assoc($result6)) {
        $area_habitantes[(int)$row6['idarea_influencia']] = (int)$row6['habitantes'];
        $area_familias[(int)$row6['idarea_influencia']]   = (int)$row6['familias'];
    }

    /* Nombre del médico de cada área */
    if (!empty($ids_usr)) {
        $ids_usr = implode(',', array_unique($ids_usr));
        $sql10 = " SELECT usuarios.idusuario, nombre.nombre, nombre.paterno, nombre.materno
                   FROM usuarios INNER JOIN nombre ON usuarios.idnombre = nombre.idnombre
                   WHERE usuarios.idusuario IN ($ids_usr) ";
        $result10 = mysqli_query($link, $sql10);
        while ($row10 = mysqli_fetch_array($result10)) {
            $medicos[(int)$row10[0]] = $row10[1]." ".$row10[2]." ".$row10[3];
        }
    }
}

/* ---- Marcadores de establecimientos de salud (una sola consulta, igual que antes) ---- */
$establecimientos_mapa = array();
$sql4 = " SELECT carpeta_familiar.idestablecimiento_salud, establecimiento_salud.establecimiento_salud, nivel_establecimiento.nivel_establecimiento, tipo_establecimiento.tipo_establecimiento, ";
$sql4.= " establecimiento_salud.latitud, establecimiento_salud.longitud, establecimiento_salud.idtipo_establecimiento FROM carpeta_familiar, establecimiento_salud, nivel_establecimiento, tipo_establecimiento  ";
$sql4.= " WHERE carpeta_familiar.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND  establecimiento_salud.idnivel_establecimiento=nivel_establecimiento.idnivel_establecimiento ";
$sql4.= " AND establecimiento_salud.idtipo_establecimiento=tipo_establecimiento.idtipo_establecimiento  AND establecimiento_salud.latitud !='' ";
$sql4.= "  AND establecimiento_salud.longitud !='' AND carpeta_familiar.idmunicipio = $idmunicipio GROUP BY carpeta_familiar.idestablecimiento_salud  ";
$result4 = mysqli_query($link, $sql4);
while ($row4 = mysqli_fetch_array($result4)) {
    $establecimientos_mapa[] = $row4;
}

/* Ícono según el tipo de establecimiento (mismo criterio que el switch original) */
$iconos_tipo = array(3 => 'Ambulatorio', 4 => 'Internacion', 5 => 'Integral', 10 => 'Vecinal',
                     11 => 'Hospital_gen', 12 => 'Hospital_seg', 18 => 'Puesto_salud');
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

                        <div class="my-2"></div>
                        <button onclick="history.back();" class="btn btn-info btn-icon-split"> <- VOLVER <- </button>
                        <div class="my-2"></div>

                        <h4 class="m-0 font-weight-bold text-primary">SALA SITUACIONAL DE SALUD</h4>
                        <h2 class="m-0 font-weight-bold text-info">MUNICIPIO : <?php echo htmlspecialchars(mb_strtoupper($nombre_municipio));?></h2>
                        </br>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE HABITANTES CARPETIZADOS EN EL MUNICIPIO = <?php echo $integrantes_cf;?></h6>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE ÁREAS DE INFLUENCIA EN EL MUNICIPIO = <?php echo $areas_influencia;?></h6>
                        <h6 class="m-0 font-weight-bold text-primary">N° DE ESTABLECIMIENTOS DE SALUD EN EL MUNICIPIO = <?php echo $establecimientos;?></h6>
                        <h6 class="m-0 font-weight-bold text-info">COORDENADAS: <?php echo htmlspecialchars($latitud_txt);?> <?php echo htmlspecialchars($longitud_txt);?></h6>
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
                                        <a href="../sala_situacional/estimacion_poblacion_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1500,height=800,scrollbars=YES,top=50,left=100'); return false;">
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
                                        <a href="../carpetas_familiares/piramide_poblacional_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=750,scrollbars=YES,top=50,left=100'); return false;">  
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
                                        <a href="../carpetas_familiares/grafica_defuncion_cf_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=850,height=580,scrollbars=YES,top=50,left=100'); return false;">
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
                                        <a href="../carpetas_familiares/salud_integrantes_grafica_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=850,height=800,scrollbars=YES,top=50,left=100'); return false;">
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
                                    <a href="../carpetas_familiares/grafica_programa_social_cf_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=650,scrollbars=YES,top=50,left=100'); return false;">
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
                                        <a href="../produccion_servicios/atenciones_psafci_diarias_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1200,height=850,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                        MONITOREO ATENCIÓN INTEGRAL PSAFCI</div></a>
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
                                        <a href="../administrar_sistema/reporte_ep_semanal_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=600,height=900,scrollbars=YES,top=50,left=400'); return false;">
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
                                        <a href="../administrar_sistema/reporte_ep_desastres_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=400,height=450,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-primary text-uppercase mb-1">
                                           DESASTRES</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <a href="../implementacion_safci/mapa_desastres_safci_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=850,scrollbars=YES,top=50,left=400'); return false;">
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
                                <a href="../carpetas_familiares/areas_influencia_municipio.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1400,height=900,scrollbars=YES,top=50,left=400'); return false;">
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
                                        <a href="../seguimiento_familiar/reporte_riesgos_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1300,height=850,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-info text-uppercase mb-1">
                                           VISITAS FAMILIARES POR RIÉSGO PERSONAL</div></a>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"></div>
                                    </div>
                                    <div class="col-auto">
                                        <a href="../seguimiento_familiar/mapa_visitas_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1400,height=1100,scrollbars=YES,top=50,left=400'); return false;">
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
                                        <a href="../seguimiento_familiar/valida_visitas_municipio.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1280,height=900,scrollbars=YES,top=50,left=400'); return false;">
                                        <div class="text-xm font-weight-bold text-danger text-uppercase mb-1">
                                           CALENDARIO DE VISITAS - MUNICIPIO</div></a>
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
                                        <a href="avance_carpetas_familiares_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1200,height=900,scrollbars=YES,top=50,left=100'); return false;">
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
                                        <a href="../carpetas_familiares/monitoreo_determinantes_cf_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=800,scrollbars=YES,top=50,left=100'); return false;">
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
                                    <a href="../carpetas_familiares/grafica_socioeconomica_cf_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=700,scrollbars=YES,top=50,left=100'); return false;">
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
                                    <a href="../carpetas_familiares/grafica_pertenencia_cultural_cf_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=950,height=700,scrollbars=YES,top=50,left=100'); return false;">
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
            <a href="gestion_participativa_sala_mun.php?idmunicipio=<?php echo $idmunicipio;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=860,scrollbars=YES,top=50,left=100'); return false;">                                        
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

        var Vecinal = L.icon({
        iconUrl: "../sala_situacional/marcadores/marcador_rojo_bl.png",
        iconSize: [25, 35],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Puesto_salud = L.icon({
        iconUrl: "../sala_situacional/marcadores/marcador_amarillo.png",
        iconSize: [45, 45],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Ambulatorio = L.icon({
        iconUrl: "../sala_situacional/marcadores/marcador_violeta.png",
        iconSize: [30, 30],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Internacion = L.icon({
        iconUrl: "../sala_situacional/marcadores/marcador_verde.png",
        iconSize: [25, 35],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Integral = L.icon({
        iconUrl: "../sala_situacional/marcadores/marcador_azul.png",
        iconSize: [45, 40],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Hospital_seg = L.icon({
        iconUrl: "../sala_situacional/marcadores/hospital_rojo.png",
        iconSize: [35, 35],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Hospital_gen = L.icon({
        iconUrl: "../sala_situacional/marcadores/eess_blanco_celeste.png",
        iconSize: [35, 35],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});

        var Establecim = L.icon({
        iconUrl: "../sala_situacional/marcadores/cruz_roja_blanco.png",
        iconSize: [35, 35],
        iconAnchor: [15, 40],
        shadowUrl: "../sala_situacional/marcadores/icono_sombra.png",
        shadowSize: [35, 50],
        shadowAnchor: [0, 55],
        popupAnchor: [0, -40]});


        var lyr_streets   = L.tileLayer(mapbox_url, {id: 'safci', maxZoom: 18, tileSize: 512, zoomOffset: -1, attribution: mapbox_attribution});
        var lyr_satellite = L.tileLayer(esri_url, {id: 'safci', maxZoom: 19, tileSize: 512, zoomOffset: -1, attribution: esri_attribution});
        var marker = L.marker([<?php echo $latitud_c;?>, <?php echo $longitud_c;?>],{icon: Icono} ).bindPopup(<?php echo json_encode("Municipio : ".$nombre_municipio, JSON_UNESCAPED_UNICODE);?>);

    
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
/****** Marcadores de áreas de influencia *********/
foreach ($areas as $row5) {
    if (!is_numeric($row5[3]) || !is_numeric($row5[4])) continue; // sin coordenadas válidas no se dibuja
    $idarea     = (int)$row5[0];
    $habitantes = isset($area_habitantes[$idarea]) ? $area_habitantes[$idarea] : 0;
    $familias   = isset($area_familias[$idarea])   ? $area_familias[$idarea]   : 0;
    $medico     = ($row5[5] !== null && isset($medicos[(int)$row5[5]])) ? $medicos[(int)$row5[5]] : '  ';
    $popup = '<p>'.htmlspecialchars($row5[1]).' : '.htmlspecialchars($row5[2]).'</p>'
           . '<p>Habitantes Carpetizados : '.$habitantes.'</p>'
           . '<p>Familias Carpetizadas : '.$familias.'</p>'
           . '<p>Médico : '.htmlspecialchars($medico).'</p>';
?>
        L.marker([<?php echo (float)$row5[3];?>, <?php echo (float)$row5[4];?>], {icon: Icono}).addTo(map).bindPopup(<?php echo json_encode($popup, JSON_UNESCAPED_UNICODE);?>);
<?php
}

/****** Marcadores de establecimientos de salud *********/
foreach ($establecimientos_mapa as $row4) {
    if (!is_numeric($row4[4]) || !is_numeric($row4[5])) continue;
    $tipo  = (int)$row4[6];
    $icono = isset($iconos_tipo[$tipo]) ? $iconos_tipo[$tipo] : 'Establecim';
    $popup = '<p>Establecimiento : '.htmlspecialchars($row4[1]).'</p>'
           . '<p>'.htmlspecialchars($row4[2]).'</p>'
           . '<p>Tipo : '.htmlspecialchars($row4[3]).'</p>'
           . '<p><a href="establecimiento_a_sala_s.php?idestablecimiento_salud='.(int)$row4[0].'" target="_blank" '
           . 'onclick="window.open(this.href, this.target, \'width=1400,height=900,scrollbars=YES,top=30,left=150\'); return false;">SALA SITUACIONAL</a></p>';
?>
        L.marker([<?php echo (float)$row4[4];?>, <?php echo (float)$row4[5];?>], {icon: <?php echo $icono;?>}).addTo(map).bindPopup(<?php echo json_encode($popup, JSON_UNESCAPED_UNICODE);?>);
<?php
}
?>

    // Ocultamos la pantalla de carga cuando TODO ha cargado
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

</body>

</html>
