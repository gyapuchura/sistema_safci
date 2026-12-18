<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	 = date("Y-m-d");
$semana  = date("W"); 
//  **  date("W") ***//
$gestion    =  date("Y");

if ($semana == '01') {
    $semana_ep = '52';
} else {
    $semana_ep = $semana-1;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>REPORTE EPIDEMIOLOGICO SEMANAL - SAFCI</title>

    <!-- Custom fonts for this template -->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">

    <!-- Custom styles for this template -->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">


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
        border-top: 6px solid #2D55C7; /* Turquesa corporativo de referencias */
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #2D55C7;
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
    <div class="texto-loader">Procesando REPORTE EPIDEMIOLÓGICO, por favor espere...</div>
</div>
<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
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

                <div class="row">
                  </br>
                </div>
                    <!-- Page Heading -->
                    <h3 class="text-primary">SEMANA EPIDEMIOLÓGICA. Nº <?php echo $semana_ep;?></h3>
                <div class="row">
                  </br>
                </div>

                    <?php
                    $numero=1;

                    /* Nombres de las sospechas diagnósticas (tabla pequeña) */
                    $nombres = array();
                    $result_s = mysqli_query($link, " SELECT idsospecha_diag, sospecha_diag FROM sospecha_diag ");
                    while ($row_s = mysqli_fetch_row($result_s)) {
                        $nombres[$row_s[0]] = $row_s[1];
                    }

                    /* UNA sola consulta en lugar de 1 + una consulta SUM por cada diagnóstico.
                       - en_lista: el diagnóstico aparece si tiene alguna cifra distinta de 0 en
                         notificaciones de la gestión y semana (notificacion_ep.gestion), igual que antes.
                       - casos: suma de cifras de la semana según registro_enfermedad.gestion, igual que antes. */
                    $sql = " SELECT r.idsospecha_diag,
                                    MAX(n.gestion = '$gestion' AND r.cifra != 0) AS en_lista,
                                    SUM(CASE WHEN r.gestion = '$gestion' THEN r.cifra END) AS casos
                             FROM notificacion_ep n
                             INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
                             WHERE n.estado = 'CONSOLIDADO' AND n.semana_ep = '$semana_ep'
                               AND (n.gestion = '$gestion' OR r.gestion = '$gestion')
                             GROUP BY r.idsospecha_diag
                             HAVING en_lista = 1
                             ORDER BY r.idsospecha_diag ";
                    $result = mysqli_query($link,$sql);
                    $diagnosticos = array();
                    while ($row_d = mysqli_fetch_assoc($result)) {
                        if (isset($nombres[$row_d['idsospecha_diag']])) {
                            $diagnosticos[] = array($row_d['idsospecha_diag'], $nombres[$row_d['idsospecha_diag']], $row_d['casos']);
                        }
                    }

                    foreach ($diagnosticos as $row) {
                    ?>

                    <div class="row">
                      <!-- begin reporte epidemiologico -->
                      <div class="col-xl-2 col-md-6 mb-4">
                          <div class="card border-left-primary shadow h-100 py-2">
                              <div class="card-body">
                                  <div class="row no-gutters align-items-center">
                                      <div class="col mr-2">
                                                                    
                                         <a href="../implementacion_safci/marco_ep_nacional.php?sospecha_diag_nal=<?php echo $row[0];?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=1000,height=650,scrollbars=YES,top=50,left=300'); return false;">
                                         <div class="text-xs font-weight-bold text-primary text-uppercase mb-1"> 
                                         <?php echo $row[1];?>
                                         </div>
                                          </a> 
                                                                                    
                                          <div class="h5 mb-0 font-weight-bold text-gray-800">
                                          <?php 
                                            $casos_semana   = number_format($row[2], 0, '.', '.');
                                            echo $casos_semana;?>
                                          </div>
                                        
                                      </div>
                                      <div class="col-auto">
                                      <a href="notificaciones_ep_semana.php?idsospecha_diag=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1100,height=900,scrollbars=YES'); return false;">
                                      <i class="fas fa-map fa-2x text-gray-300"></i>
                                      </a>
                                      </div>
                                  </div>
                              </div>
                          </div>
                      </div>
                    <!-- end reporte epidemiologico -->
                    </div>

                    <?php
            $numero=$numero+1;
            }
            ?>

                </div>
                <!-- /.container-fluid -->

            </div>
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
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="js/sb-admin-2.min.js"></script>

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