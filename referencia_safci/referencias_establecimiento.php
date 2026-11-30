<?php include("../cabf.php"); ?>
<?php include("../inc.config.php"); ?>
<?php include("inc_edicion.php"); ?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram				= date("Ymd");
$fecha 					= date("Y-m-d");
$gestion    = date("Y");

$idusuario_ss  =  $_SESSION['idusuario_ss'];
$idnombre_ss   =  $_SESSION['idnombre_ss'];
$perfil_ss     =  $_SESSION['perfil_ss'];

$sql_es = " SELECT iddato_laboral, idestablecimiento_salud FROM dato_laboral WHERE idusuario='$idusuario_ss' ORDER BY iddato_laboral DESC LIMIT 1  ";
$result_es = mysqli_query($link,$sql_es);
$row_es = mysqli_fetch_array($result_es);
$idestablecimiento_salud = $row_es[1];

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

    <style>
        /* Tabla más angosta: títulos en dos líneas y textos cortos que se acomodan según su largo (mismo tamaño de letra) */
        #example th, #example td { vertical-align: middle; }
        #example th { white-space: nowrap; }
        #example td.col-ajusta { white-space: normal; min-width: 90px; max-width: 170px; }
        #example td.col-accion { white-space: nowrap; }
        /* ACCIÓN: VER arriba; editar/candado e historial debajo, con el mismo ancho */
        #example td.col-accion .acciones { display: inline-flex; flex-direction: column; gap: 3px; }
        #example td.col-accion .btn-block + .btn-block { margin-top: 0; }
    </style>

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
                    <h1 class="h3 mb-2 text-gray-800">REFERENCIAS DEL ESTABLECIMIENTO DE SALUD </h1>
                    <p class="mb-4">En esta sección se puede encontrar el registro de REFERENCIAS REALIZADAS en el Establecimiento de Salud.</p>

                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">REGISTRO DE REFERENCIAS</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="example" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>  
                                            <th>N°</th>
                                            <th>CÓDIGO<br>REFERENCIA</th>
                                            <th>PERSONA<br>REFERIDA</th>
                                            <th>EDAD</th>
                                            <th>CÉDULA DE<br>IDENTIDAD</th>
                                            <th>MOTIVO<br>REFERENCIA</th>
                                            <th>ESPECIALIDAD<br>MÉDICA</th>
                                            <th>ESTABLECIMIENTO<br>DESTINO</th>
                                            <th>NIVEL /<br>TIPO</th>
                                            <th>FECHA /<br>HORA</th>
                                            <th>MÉDICO<br>QUE ENVIÓ</th>
                                            <th>ESTADO</th>
                                            <th>ACCIÓN</th>
                                        </tr>
                                    </thead>
                                   <tbody>
                                <?php
                                $numero=1;
                                $sql =" SELECT idreferencia_hc, iddepartamento, idred_salud, idmunicipio, idestablecimiento_salud, idatencion_psafci, codigo, idnombre, ";
                                $sql.=" discapacidad, nombre_acompanante, idparentesco_acomp, celular_acompanante, tel_establecimiento, estuvo_internado, dias_internacion, ";
                                $sql.=" resumen_anamnesis, especificacion_hallazgos, tratamiento_ref, observaciones_ref, idconsentimiento, idestablecimiento_receptor, idmotivo_referencia, idespecialidad_medica, ";
                                $sql.=" fecha_registro, hora_registro, idusuario, idestado_referencia FROM referencia_hc WHERE idestablecimiento_salud='$idestablecimiento_salud' ORDER BY idreferencia_hc DESC";
                                $result = mysqli_query($link,$sql);
                                if ($row = mysqli_fetch_array($result)){
                                mysqli_field_seek($result,0);
                                while ($field = mysqli_fetch_field($result)){
                                } do {

                                    $sql_n =" SELECT idnombre, nombre, paterno, materno, ci, fecha_nac, idnacionalidad, idgenero FROM nombre WHERE idnombre='$row[7]' ";
                                    $result_n=mysqli_query($link,$sql_n);
                                    $row_n=mysqli_fetch_array($result_n);

                                    $sql_mo =" SELECT idmotivo_referencia, motivo_referencia FROM motivo_referencia WHERE idmotivo_referencia='$row[21]' ";
                                    $result_mo=mysqli_query($link,$sql_mo);
                                    $row_mo=mysqli_fetch_array($result_mo);

                                    $sql_em =" SELECT idespecialidad_medica, especialidad_medica FROM especialidad_medica WHERE idespecialidad_medica='$row[22]' ";
                                    $result_em=mysqli_query($link,$sql_em);
                                    $row_em=mysqli_fetch_array($result_em);

                                    $sql_es =" SELECT establecimiento_salud.idestablecimiento_salud, establecimiento_salud.establecimiento_salud, nivel_establecimiento.nivel_establecimiento, tipo_establecimiento.tipo_establecimiento,";
                                    $sql_es.=" subsector_salud.subsector_salud, municipios.municipio, departamento.departamento FROM establecimiento_salud, subsector_salud, nivel_establecimiento, tipo_establecimiento, departamento, municipios ";
                                    $sql_es.=" WHERE establecimiento_salud.idsubsector_salud=subsector_salud.idsubsector_salud AND establecimiento_salud.idnivel_establecimiento=nivel_establecimiento.idnivel_establecimiento AND establecimiento_salud.iddepartamento=departamento.iddepartamento ";
                                    $sql_es.=" AND establecimiento_salud.idmunicipio=municipios.idmunicipio AND establecimiento_salud.idtipo_establecimiento=tipo_establecimiento.idtipo_establecimiento AND establecimiento_salud.idestablecimiento_salud='$row[20]'";
                                    $result_es = mysqli_query($link,$sql_es);
                                    $row_es = mysqli_fetch_array($result_es);

                                    // ---> LOGICA DE ESTADOS, COLORES Y TRADUCCIÓN VISUAL
                                    $sql_est =" SELECT estado_referencia FROM estado_referencia WHERE idestado_referencia='$row[26]' ";
                                    $result_est=mysqli_query($link,$sql_est);
                                    $row_est=mysqli_fetch_array($result_est);
                                    $estado_bd = mb_strtoupper($row_est[0] ?? '');

                                    // Traducción visual solicitada
                                    if ($estado_bd == 'REFERIDA') {
                                        $texto_mostrar = 'PENDIENTE';
                                        $color_est = '#e74a3b';       // Rojo
                                    } else if ($estado_bd == 'CONTRARREFERIDA') {
                                        $texto_mostrar = 'RESUELTO'; 
                                        $color_est = '#1cc88a';       // Verde
                                    } else {
                                        $texto_mostrar = $estado_bd;
                                        $color_est = '#333333';       // Gris
                                    }

                                ?>
                                        <tr>
                                            <td><?php echo $numero;?></td>
                                            <td>
                                            <a href="imprime_formulario_d7.php?idreferencia_hc=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=950,height=900,top=50, left=500, scrollbars=YES'); return false;">
                                            <?php echo $row[6];?></a>      
                                            </td>
                                            <td><?php echo mb_strtoupper($row_n[1]." ".$row_n[2]." ".$row_n[3]);?></td>
                                            <td><?php 
                                                    $fecha_nacimiento = $row_n[5];
                                                    $dia=date("d");
                                                    $mes=date("m");
                                                    $ano=date("Y");    
                                                    $dianaz=date("d",strtotime($fecha_nacimiento));
                                                    $mesnaz=date("m",strtotime($fecha_nacimiento));
                                                    $anonaz=date("Y",strtotime($fecha_nacimiento));         
                                                    if (($mesnaz == $mes) && ($dianaz > $dia)) {
                                                    $ano=($ano-1); }      
                                                    if ($mesnaz > $mes) {
                                                    $ano=($ano-1);}       
                                                    $edad=($ano-$anonaz);  
                                                    echo $edad ;?></td>
                                            <td><?php echo $row_n[4];?></td>
                                            <td class="col-ajusta"><?php echo str_replace('/', '/<br>', (string)$row_mo[1]); // SERVICIOS/ arriba, ESPECIALIDAD abajo ?></td>
                                            <td class="col-ajusta"><?php echo $row_em[1];?></td>
                                            <td class="col-ajusta"><?php echo $row_es[1];?></td>
                                            <td class="col-ajusta">
                                                <?php echo $row_es[2];?> / <?php echo $row_es[3];?>
                                            </td>
                                            <td>
                                            <?php 
                                                $fecha_r = explode('-',$row[23]);
                                                $f_registro = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];?>
                                            <?php echo $f_registro;?></br><?php echo $row[24];?> 
                                            </td> 
                                            <td class="col-ajusta">
                                                <?php
                                                $sql_r =" SELECT nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
                                                $sql_r.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$row[25]' ";
                                                $result_r = mysqli_query($link,$sql_r);
                                                $row_r = mysqli_fetch_array($result_r);                    
                                                echo mb_strtoupper($row_r[0]." ".$row_r[1]." ".$row_r[2]);?>
                                            </td> 
                                            <td style="color: <?php echo $color_est; ?>; font-weight: bold;">
                                                <?php echo $texto_mostrar; ?>
                                            </td>                                      
                                        <td class="col-accion"><div class="acciones">
                                        <form name="ATENCION-PSAFCI" action="valida_referencia_eess.php" method="post" class="m-0">
                                            <input name="idreferencia_hc" type="hidden" value="<?php echo $row[0];?>">
                                            <input name="idatencion_psafci" type="hidden" value="<?php echo $row[5];?>">
                                            <input name="idestablecimiento_salud" type="hidden" value="<?php echo $idestablecimiento_salud;?>">
                                            <input name="idnombre_integrante" type="hidden" value="<?php echo $row[7];?>">
                                            <input name="edad" type="hidden" value="<?php echo $edad;?>">
                                            <button type="submit" class="btn btn-info btn-sm btn-block">
                                                <i class="fas fa-hospital"></i> VER REFERENCIA
                                            </button>
                                        </form><?php
                                        // Editar (amarillo) o candado gris con el motivo; historial (libreta) solo si tuvo cambios
                                        echo ed_boton_editar(ed_regla_referencia($link, $row[0], $idusuario_ss, $perfil_ss), 'editar_referencia.php', $row[0]);
                                        echo ed_boton_historial($link, 'REFERENCIA', $row[0]);
                                        ?>
                                        </div></td>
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
                        "scrollX": true,
                        "scrollY": "55vh",
                        "scrollCollapse": true,
                        "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]] ,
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
                // Mensajes al pasar el mouse sobre los botones (también en las páginas siguientes de la tabla)
                $('body').tooltip({ selector: '[data-toggle="tooltip"]', container: 'body' });
                } );
        </script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
