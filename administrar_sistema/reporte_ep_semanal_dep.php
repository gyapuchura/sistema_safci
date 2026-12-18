<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	    = date("Y-m-d");
$semana  = date("W");
$gestion    =  date("Y");

if ($semana == '01') {
    $semana_ep = '52';
} else {
    $semana_ep = $semana-1;
}

$iddepartamento = isset($_GET['iddepartamento']) ? (int)$_GET['iddepartamento'] : 0;

$sql_dep = " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento='$iddepartamento'  ";
$result_dep = mysqli_query($link,$sql_dep);
$row_dep = mysqli_fetch_array($result_dep);

/* UNA sola consulta en lugar de 1 + una consulta SUM por cada diagnóstico.
   - en_lista: el diagnóstico aparece si tiene alguna cifra distinta de 0 en
     notificaciones de la gestión (notificacion_ep.gestion), igual que antes.
   - casos: suma de cifras de la gestión según registro_enfermedad.gestion, igual que antes. */
$sql = " SELECT r.idsospecha_diag, s.sospecha_diag,
                SUM(CASE WHEN r.gestion = '$gestion' THEN r.cifra END) AS casos,
                MAX(n.gestion = '$gestion' AND r.cifra != 0) AS en_lista
         FROM notificacion_ep n
         INNER JOIN registro_enfermedad r ON r.idnotificacion_ep = n.idnotificacion_ep
         INNER JOIN sospecha_diag s ON s.idsospecha_diag = r.idsospecha_diag
         WHERE n.iddepartamento = '$iddepartamento' AND n.estado = 'CONSOLIDADO'
           AND (n.gestion = '$gestion' OR r.gestion = '$gestion')
         GROUP BY r.idsospecha_diag
         HAVING en_lista = 1
         ORDER BY r.idsospecha_diag ";
$result = mysqli_query($link, $sql);
$diagnosticos = array();
while ($row = mysqli_fetch_assoc($result)) {
    $diagnosticos[] = $row;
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

    <title>REPORTE EPIDEMIOLOGICO SEMANAL DEPARTAMENTO - SAFCI</title>

    <!-- Custom fonts for this template -->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">

    <!-- Custom styles for this template -->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">


</head>

<body id="page-top">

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

                    <h3 class="text-primary">CASOS ACUMULADOS A LA SEMANA EPIDEMIOLÓGICA. Nº <?php echo $semana_ep;?></h3>
                    <h4 class="text-primary">DEPARTAMENTO : <?php echo $row_dep[1];?></h4>
                <div class="row">
                  </br>
                </div>

                    <?php
                    $numero=1;
                    foreach ($diagnosticos as $d) {
                        $row = array($d['idsospecha_diag'], $d['sospecha_diag']);
                    ?>

                    <div class="row">
                      <!-- begin reporte epidemiologico -->
                      <div class="col-xl-2 col-md-6 mb-4">
                          <div class="card border-left-primary shadow h-100 py-2">
                              <div class="card-body">
                                  <div class="row no-gutters align-items-center">
                                      <div class="col mr-2">
                                                                    
                                         <a href="../implementacion_safci/marco_ep_departamento_sala.php?idsospecha_diag_estab=<?php echo $row[0];?>&iddepartamento=<?php echo $iddepartamento;?>" target="_blank" class="Estilo12" onClick="window.open(this.href, this.target, 'width=900,height=800,scrollbars=YES,top=50,left=300'); return false;">
                                         <div class="text-xs font-weight-bold text-primary text-uppercase mb-1"> 
                                         <?php echo $row[1];?>
                                         </div>
                                          </a> 
                                                                                    
                                          <div class="h5 mb-0 font-weight-bold text-gray-800">
                                          <?php
                                            $casos_semana   = number_format($d['casos'], 0, '.', '.');
                                            echo $casos_semana;?>
                                          </div>
                                        
                                      </div>
                                      <div class="col-auto">
                                      <a href="../administrar_sistema/notificaciones_ep_semana_dep.php?idsospecha_diag=<?php echo $row[0];?>&iddepartamento=<?php echo $iddepartamento;?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1100,height=900,scrollbars=YES'); return false;">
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

</body>

</html>