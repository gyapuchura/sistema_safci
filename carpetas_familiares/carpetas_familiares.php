<?php include("../cabf.php"); ?>
<?php include("../inc.config.php"); ?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");

$idusuario_ss  =  $_SESSION['idusuario_ss'];
$idnombre_ss   =  $_SESSION['idnombre_ss'];
$perfil_ss     =  $_SESSION['perfil_ss'];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SISTEMA MEDI-SAFCI</title>

    <!-- Custom fonts for this template -->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">

    <!-- Custom styles for this template -->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">

    <!-- Custom styles for this page -->
    <link href="../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->

        <?php include("../menu.php");?>

        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <?php include("../top_bar.php"); ?>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <h1 class="h3 mb-2 text-gray-800">CARPETAS FAMILIARES - SAFCI</h1>
                    <p class="mb-4">En esta sección se puede encontrar el registro de Carpetas Familiares del PROGRAMA NACIONAL SAFCI - MI SALUD.</p>

                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">CARPETAS FAMILIARES - SAFCI</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="example" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>  
                                            <th>N°</th>                                     
                                            <th>CÓDIGO CARPETA</th>
                                            <th>FAMILIA</th>
                                            
                                            <th>ÁREA DE INFLUENCIA</th>
                                            <th>FECHA DE REGISTRO</th>
                                            <th>ACCIÓN</th>
                                            <th>OBSERVACIONES</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                   <tbody>
                        <?php
                        // Actualiza edad y grupo etáreo de los integrantes de las carpetas del usuario
                        // en UNA sola sentencia (antes: un UPDATE por integrante en cada visita a la bandeja).
                        // Solo escribe las filas cuyo valor cambió (cumpleaños). Misma regla de edad que el código anterior.
                        $idusuario_upd = (int)$idusuario_ss;
                        $edad_sql = "(YEAR('$fecha') - YEAR(n.fecha_nac) - (DATE_FORMAT(n.fecha_nac,'%m%d') > DATE_FORMAT('$fecha','%m%d')))";
                        $grupo_sql = "CASE WHEN $edad_sql <= 4 THEN 1 ELSE LEAST($edad_sql DIV 5 + 1, 20) END";
                        $sql_edad = " UPDATE integrante_cf i
                                      INNER JOIN carpeta_familiar c ON c.idcarpeta_familiar = i.idcarpeta_familiar
                                      INNER JOIN nombre n ON n.idnombre = i.idnombre
                                      SET i.edad = $edad_sql, i.idgrupo_etareo_cf = $grupo_sql
                                      WHERE c.idusuario = '$idusuario_upd' AND n.fecha_nac IS NOT NULL
                                        AND (i.edad IS NULL OR i.edad <> $edad_sql OR i.idgrupo_etareo_cf <> $grupo_sql) ";
                        mysqli_query($link, $sql_edad);
                        // Conteos de la columna OBSERVACIONES para TODAS las carpetas del usuario en una sola consulta
                        // (antes: 8 consultas por cada carpeta). COUNT(DISTINCT x) + MAX(x IS NULL) equivale al
                        // número de filas de "GROUP BY x" del código anterior (el grupo NULL también contaba).
                        $obs = array();
                        $partes = array(
                            'det' => "COUNT(DISTINCT x.idcat_determinante_salud) + IFNULL(MAX(x.idcat_determinante_salud IS NULL),0) FROM determinante_salud_cf x",
                            'int' => "COUNT(x.idintegrante_cf) FROM integrante_cf x",
                            'dat' => "COUNT(DISTINCT x.idintegrante_cf) + IFNULL(MAX(x.idintegrante_cf IS NULL),0) FROM integrante_datos_cf x",
                            'dup' => "COUNT(x.idintegrante_datos_cf) FROM integrante_datos_cf x",
                            'sub' => "COUNT(DISTINCT x.idintegrante_cf) + IFNULL(MAX(x.idintegrante_cf IS NULL),0) FROM integrante_subsector_salud x",
                            'ben' => "COUNT(DISTINCT x.idintegrante_cf) + IFNULL(MAX(x.idintegrante_cf IS NULL),0) FROM integrante_beneficiario x",
                            'tra' => "COUNT(DISTINCT x.idintegrante_cf) + IFNULL(MAX(x.idintegrante_cf IS NULL),0) FROM integrante_tradicional x",
                            'def' => "COUNT(DISTINCT x.idintegrante_cf) + IFNULL(MAX(x.idintegrante_cf IS NULL),0) FROM integrante_defuncion x",
                            'soc' => "COUNT(*) FROM socio_economica_cf x"
                        );
                        $sql_obs = array();
                        foreach ($partes as $k => $p) {
                            $sql_obs[] = " SELECT '$k' AS k, x.idcarpeta_familiar, $p
                                           INNER JOIN carpeta_familiar c ON c.idcarpeta_familiar = x.idcarpeta_familiar
                                           WHERE c.idusuario = '$idusuario_upd' GROUP BY x.idcarpeta_familiar ";
                        }
                        $result_obs = mysqli_query($link, implode(' UNION ALL ', $sql_obs));
                        if ($result_obs) {
                            while ($ro = mysqli_fetch_row($result_obs)) {
                                $obs[$ro[0]][$ro[1]] = (int)$ro[2];
                            }
                        }
                        function obs_n($obs, $k, $id) {
                            return isset($obs[$k][$id]) ? $obs[$k][$id] : 0;
                        }
                        $numero=1;
                        $sql =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, departamento.departamento, municipios.municipio, establecimiento_salud.establecimiento_salud, ";
                        $sql.=" tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, carpeta_familiar.fecha_registro, carpeta_familiar.hora_registro, carpeta_familiar.estado, carpeta_familiar.idusuario ";
                        $sql.=" FROM carpeta_familiar, departamento, municipios, establecimiento_salud, area_influencia, tipo_area_influencia WHERE carpeta_familiar.iddepartamento=departamento.iddepartamento ";
                        $sql.=" AND carpeta_familiar.idmunicipio=municipios.idmunicipio AND carpeta_familiar.idusuario='$idusuario_ss' AND carpeta_familiar.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud ";
                        $sql.=" AND area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND carpeta_familiar.idarea_influencia=area_influencia.idarea_influencia ORDER BY carpeta_familiar.idcarpeta_familiar ";
                        $result = mysqli_query($link,$sql);
                        if ($row = mysqli_fetch_array($result)){
                        mysqli_field_seek($result,0);
                        while ($field = mysqli_fetch_field($result)){
                        } do {


                        ?>
                                        <tr>
                                            <td><?php echo $numero;?></td>
                                            <td><?php echo $row[1];?></td>
                                            <td><?php echo $row[2];?></td>
                                            
                                            <td><?php echo $row[6];?></br><?php echo $row[7];?></td>
                                            <td>
                                            <?php 
                                                $fecha_r = explode('-',$row[8]);
                                                $f_apertura = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];?>
                                            <?php echo $f_apertura;?></br><?php echo $row[9];?>   
                                            </td>
                                            <td>
                                                <?php if ($row[10] == 'CONSOLIDADO') { ?>
                                                   
                                                    <a href="imprime_carpeta_familiar.php?idcarpeta_familiar=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1280,height=800,top=50, left=200, scrollbars=YES'); return false;">
                                                    <h6 class="text-info">IMPRIMIR CARPETA FAMILIAR</h6></a>

                                               <?php } else { 
                                                
                                                if ($row[11] == $idusuario_ss) { ?>

                                                    <form name="FORM_P" action="valida_carpeta_familiar.php" method="post">
                                                    <input name="idcarpeta_familiar" type="hidden" value="<?php echo $row[0];?>">
                                                    <button type="submit" class="btn btn-primary btn-user btn-block">VER/MODIFICAR</button></form>

                                               <?php } else {  ?>

                                                <h6 class="text-primary">EN PROCESO DE LLENADO</h6>
                                                
                                                 <?php }} ?>                                                                      
                                        </td>
                                        <td>
                                        <?php                                         
                                        $id_cf = $row[0];
                                        $numero_d         = obs_n($obs, 'det', $id_cf);
                                        $integrantes      = obs_n($obs, 'int', $id_cf);
                                        $integrantes_datos= obs_n($obs, 'dat', $id_cf);
                                        $datos_dup        = obs_n($obs, 'dup', $id_cf);
                                        $integrantes_sub  = obs_n($obs, 'sub', $id_cf);
                                        $integrante_ben   = obs_n($obs, 'ben', $id_cf);
                                        $integrante_trad  = obs_n($obs, 'tra', $id_cf);
                                        $integrante_def   = obs_n($obs, 'def', $id_cf);
                                        $socioeconomia    = obs_n($obs, 'soc', $id_cf);

                                        if ($numero_d != 20) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DETERMINANTES DE LA SALUD </h6>";
                                        }
                                        if ($integrantes != $integrantes_datos) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DATOS DE TODOS LOS INTEGRANTES </h6>";
                                        }
                                        if ($integrantes < $datos_dup) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DUPLICIDAD DE DATOS DE LOS INTEGRANTES </h6>";
                                        }
                                        if ($integrantes_sub < $integrantes) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DATOS DE SUBSECTOR SALUD </h6>";
                                        }
                                        if ($integrante_ben < $integrantes) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DATOS DE PROGRAMAS SOCIALES </h6>";
                                        }
                                        if ($integrante_trad < $integrantes) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DATOS DE MEDICINA TRADICIONAL </h6>";
                                        }
                                        if ($integrante_def < $integrantes) {
                                            echo "<h6 class='text-danger'>- AJUSTAR DATOS DE DEFUNCION DE INTEGRANTES </h6>";
                                        }
                                        if ($socioeconomia != 10) {
                                            echo "<h6 class='text-danger'>- AJUSTAR CARACTERÍSTICAS SOCIOECONÓMICAS </h6>";
                                        }
                                     //----- INCORPORAR EN BANDEJA DE CARPETAS OPERATIVO END ----- //
                                                                                
                                        ?>
                                        </td>
                                        <td>
                                        <?php if ($row[10] == 'CONSOLIDADO') { ?>
                                                
                                                   <form name="FORM_P" action="valida_carpeta_familiar.php" method="post">
                                                   <input name="idcarpeta_familiar" type="hidden" value="<?php echo $row[0];?>">
                                                   <button type="submit" class="btn btn-info btn-user btn-block">ACTUALIZAR</br>CARPETA FAMILIAR</button></form>

                                        <?php } else {  ?>      
                                        <?php } ?>    
                                        </td>
                                        </tr>
                                     
                                <?php
                                $numero=$numero+1;
                                }
                                while ($row = mysqli_fetch_array($result));
                                } else {
                                }
                                ?>
                                    </tbody>
                                </table>
                            </div>


                            <hr>
                <div class="text-center">
                <div class="form-group row"> 
                        <div class="col-sm-3">
                        <a href="imprime_reporte_cfs_op.php?idusuario_op=<?php echo $idusuario_ss;?>" target="_blank" class="text-info" style="font-size: 15px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=1220,height=800,scrollbars=YES,top=60,left=400'); return false;">
                        IMPRIMIR REPORTE DE CARPETAS FAMILIARES</a>   
                        </div>
                        <div class="col-sm-3">
                        <a href="operativo_a_cfs.php?idusuario_op=<?php echo $idusuario_ss;?>" target="_blank" class="text-info" style="font-size: 15px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=900,height=900,scrollbars=YES,top=60,left=400'); return false;">
                        ANALÍTICA DEL MÉDICO OPERATIVO</a>   
                        </div>
                        <div class="col-sm-3">
                        <a href="informe_operativo.php?idusuario_op=<?php echo $idusuario_ss;?>" target="_blank" class="text-info" style="font-size: 15px; font-family: Arial;" onClick="window.open(this.href, this.target, 'width=950,height=900,scrollbars=YES,top=60,left=400'); return false;">
                        INFORME OPERATIVO</a>   
                        </div>
                        <div class="col-sm-3">
                    <form name="REPORTE_CF" action="reporte_cf_op_excel.php" method="post">
                        <input type="hidden" name="idusuario_op" value="<?php echo $idusuario_ss;?>">
                        <button type="submit" class="btn btn-success">REPORTE CARPETAS FAMILIARES EN EXCEL</button>
                    </form>
                    </div>
                </div>   
                <hr>


                        </div>
                    </div>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Ministerio de Salud y Deportes &copy; MSYD 2023</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">¿ESTA SEGURO DE SALIR?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Seleccione la opcion Salir para cerrar sesion tendrá que volver a introducir su password.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="salir.php">Salir de Sistema</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="../js/sb-admin-2.min.js"></script>

    <!-- Page level plugins -->
    <script src="../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../vendor/datatables/dataTables.bootstrap4.min.js"></script>

    <!-- Page level custom scripts -->
    <script src="../js/demo/datatables-demo.js"></script>

    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                        "lengthMenu": [[5,10, 25, 50, -1], [5,10, 25, 50, "All"]] ,
                        "language": {
                            "lengthMenu": "Mostrar _MENU_ registros por pagina",
                            "zeroRecords": "No se encontraron resultados en su busqueda",
                            "searchPlaceholder": "Buscar registros",
                            "info": "Mostrando registros de _START_ al _END_ de un total de  _TOTAL_ registros",
                            "infoEmpty": "No existen registros",
                            "infoFiltered": "(filtrado de un total de _MAX_ registros)",
                            "search": "Buscar:",
                            "paginate": {
                                "first":    "Primero",
                                "last":    "Último",
                                "next":    "Siguiente",
                                "previous": "Anterior"
                            },
                        }
                    } );
                } );
        </script>
</body>
</html>
