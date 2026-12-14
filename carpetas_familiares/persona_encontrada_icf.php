<?php include("../cabf.php"); ?>
<?php include("../inc.config.php"); ?>
<?php include("../comun/inc_persona.php"); ?>
<?php include("../comun/inc_documento_paciente.php"); ?>
<?php
/**
 * Resultado de la búsqueda de persona para AGREGAR a la carpeta familiar activa (integrantes_cf.php).
 * Misma tarjeta que historias clínicas y BUSCAR PERSONA (comun/inc_persona.php), con corrección de datos.
 * Botones según la persona:
 *   - ya es integrante de esta carpeta -> IR A LA LISTA DE INTEGRANTES
 *   - está en otra carpeta             -> enlace a esa carpeta (en la tarjeta) + aviso + AGREGAR A ESTA CARPETA
 *   - sin carpeta                      -> AGREGAR A ESTA CARPETA
 * Nadie encontrado -> REGISTRAR COMO NUEVO INTEGRANTE (formulario de integrantes_cf.php rellenado).
 */
date_default_timezone_set('America/La_Paz');
$gestion = date("Y");

// Las usan menu.php y top_bar.php
$idusuario_ss  = $_SESSION['idusuario_ss'];
$idnombre_ss   = $_SESSION['idnombre_ss'];
$perfil_ss     = $_SESSION['perfil_ss'];

$idcarpeta_familiar_ss = isset($_SESSION['idcarpeta_familiar_ss']) ? (int)$_SESSION['idcarpeta_familiar_ss'] : 0;

$token = isset($_GET['b']) ? (string)$_GET['b'] : '';
$ctx   = per_token_leer($token);
if ($ctx === null || !isset($ctx['tipo']) || $ctx['tipo'] !== 'icf'
    || $idcarpeta_familiar_ss <= 0 || (int)$ctx['idcarpeta_familiar'] !== $idcarpeta_familiar_ss) {
    header("Location:integrantes_cf.php?e=exp#buscar");
    exit();
}

$row_cf = per_fila($link, "SELECT idcarpeta_familiar, codigo, familia FROM carpeta_familiar WHERE idcarpeta_familiar = ?",
                   'i', array($idcarpeta_familiar_ss));

// Se vuelve a consultar (refleja correcciones). Búsqueda por CI o por nombres y apellidos.
$personas   = per_personas_contexto($link, $ctx);
$por_nombre = isset($ctx['modo']) && $ctx['modo'] === 'nombre';

// Personas de la búsqueda que ya son integrantes de ESTA carpeta
$en_esta = array();
foreach ($personas as $p) {
    if (per_fila($link, "SELECT idintegrante_cf FROM integrante_cf WHERE idnombre = ? AND idcarpeta_familiar = ? LIMIT 1",
                 'ii', array((int)$p['idnombre'], $idcarpeta_familiar_ss))) {
        $en_esta[(int)$p['idnombre']] = true;
    }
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

    <title>SISTEMA MEDI-SAFCI</title>

    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <!-- Estilos del paginador (mismo diseño que las tablas DataTables del sistema) -->
    <link href="../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
    <?php echo per_css_tarjetas(); ?>
</head>

<body id="page-top">

    <div id="wrapper">

        <?php include("../menu.php");?>

        <div id="content-wrapper" class="d-flex flex-column">

            <div id="content">

                <?php include("../top_bar.php"); ?>

    <!-- Mismo armazón que produccion_servicios/persona_encontrada_hc.php -->
    <div class="container">
    </br>
        <div class="card o-hidden border-0 shadow-lg my-1">
            <div class="card-body p-0">
                <div class="row">
                    <div class="col-lg-12">
                    <div class="p-3">
                    <div class="text-center">
                    <!-- ?b=: el formulario de búsqueda vuelve con lo que se había escrito -->
                    <a href="integrantes_cf.php?b=<?php echo per_h($token); ?>#buscar"><h6 class="text-info"><- VOLVER A LOS INTEGRANTES</h6></a>
                    <hr>
                    <h4 class="text-info">CARPETA FAMILIAR:</h4>
                    <h4 class="text-primary"><?php echo per_h($row_cf ? $row_cf['codigo'] : ''); ?></h4>
                    <h6 class="text-gray-700">FAMILIA: <?php echo per_h($row_cf ? $row_cf['familia'] : ''); ?></h6>
                    <h4 class="text-info">AGREGAR INTEGRANTE</h4>
                    <hr>
                    </div>

                <div class="col-lg-12">
                    <div class="p-2">

            <?php echo per_encabezado_contexto($ctx, $personas, 'Elija la persona que corresponde para agregarla a esta carpeta familiar.', 'info'); ?>

            <?php foreach ($personas as $p) {
                $id = (int)$p['idnombre'];
                if (isset($en_esta[$id])) {
                    $botones = '<span class="badge badge-success p-2 mr-2"><i class="fas fa-check"></i> YA ES INTEGRANTE DE ESTA CARPETA</span>'
                             . '<a href="integrantes_cf.php" class="btn btn-info btn-icon-split">'
                             . '<span class="icon text-white-50"><i class="fas fa-users"></i></span>'
                             . '<span class="text">IR A LA LISTA DE INTEGRANTES</span></a>';
                } else {
                    $aviso = '';
                    $confirmar = '';
                    if ($p['carpeta'] !== '') {
                        $aviso = '<div class="alert alert-warning py-2 text-left"><i class="fas fa-exclamation-triangle"></i> '
                               . 'Esta persona ya es integrante de la carpeta familiar <b>' . per_h($p['carpeta']) . '</b>. '
                               . 'Revise esa carpeta (enlace amarillo arriba) antes de agregarla también a esta.</div>';
                        $confirmar = ' onclick="return confirm(' . per_h(json_encode('Esta persona ya es integrante de la carpeta ' . $p['carpeta'] . ".\n\n¿Agregarla también a esta carpeta familiar?", JSON_UNESCAPED_UNICODE)) . ');"';
                    }
                    $botones = $aviso
                             . '<form action="valida_cedula_cf.php" method="post" class="d-inline">'
                             . '<input type="hidden" name="b" value="' . per_h($token) . '">'
                             . '<input type="hidden" name="idnombre" value="' . $id . '">'
                             . '<button type="submit" class="btn btn-info btn-icon-split"' . $confirmar . '>'
                             . '<span class="icon text-white-50"><i class="fas fa-user-plus"></i></span>'
                             . '<span class="text">AGREGAR A ESTA CARPETA</span></button></form>';
                }
                // "Corregir datos" e "Historia clínica": enlaces dentro del recuadro de datos (uno debajo del otro)
                echo per_tarjeta_persona($p, array('color' => 'info', 'ultima_atencion' => true, 'botones' => $botones,
                                                   'editar' => 'modalCorregir' . $id, 'historia' => true,
                                                   'documentos' => pd_botones($link, $id, array('editar' => true))));   // ver y anexar/actualizar
                echo per_modal_correccion($link, $p, $token, 'info');
            } ?>

            <div class="card shadow mb-4">
                <?php if (!$personas) { ?>
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-danger">PERSONA NO ENCONTRADA</h6>
                </div>
                <?php } ?>
                <div class="card-body text-center">
                    <?php if ($personas) { ?>
                    <span class="text-gray-700">¿Ninguna de estas personas es la que busca? <?php echo $por_nombre ? 'Verifique cómo están escritos los nombres y apellidos.' : 'Verifique el número de cédula.'; ?></span>
                    <?php } else { ?>
                    <span class="text-danger"><?php
                        if ($por_nombre && !empty($ctx['ci_no_encontrado'])) {
                            echo 'NO EXISTE NINGUNA PERSONA REGISTRADA CON LA CÉDULA ' . (int)$ctx['ci_no_encontrado'] . ' NI CON ESOS NOMBRES Y APELLIDOS.';
                        } elseif ($por_nombre) {
                            echo 'NO EXISTE NINGUNA PERSONA REGISTRADA CON ESOS NOMBRES Y APELLIDOS.';
                        } else {
                            echo 'EL NÚMERO DE CÉDULA ' . (int)$ctx['ci'] . ' NO SE ENCUENTRA REGISTRADO EN SISTEMA.';
                        } ?></span>
                    <?php } ?>
                    <a href="integrantes_cf.php?b=<?php echo per_h($token); ?>#buscar" class="ml-2">Volver a buscar -></a>
                    <div class="mt-3">
                        <?php
                        $msj = $personas
                            ? (count($personas) === 1 ? '¿Confirma que la persona que busca NO es la mostrada?' : '¿Confirma que la persona que busca NO es ninguna de las mostradas?')
                              . "\n\nSe abrirá el formulario para registrar un integrante nuevo."
                            : '';
                        ?>
                        <!-- nuevo=1: integrantes_cf.php abre AGREGAR INTEGRANTE rellenado con lo buscado -->
                        <a href="integrantes_cf.php?b=<?php echo per_h($token); ?>&amp;nuevo=1#agregar" class="btn btn-outline-info btn-icon-split"
                           <?php if ($msj !== '') { ?>onclick="return confirm(<?php echo per_h(json_encode($msj, JSON_UNESCAPED_UNICODE)); ?>);"<?php } ?>>
                            <span class="icon"><i class="fas fa-user-plus"></i></span>
                            <span class="text">REGISTRAR COMO NUEVO INTEGRANTE</span>
                        </a>
                        <?php if ($personas && !$por_nombre) { ?>
                        <small class="d-block text-muted mt-2">Use esta opción solo si los datos (nombres, apellidos, fecha de nacimiento) son de otra persona.
                            Si es la misma persona con algún dato mal escrito, use <b>Corregir datos</b>.</small>
                        <?php } ?>
                    </div>
                </div>
            </div>

                    </div>
                </div>

                <div class="text-center">
                <hr>
                    <a class="small" href="#">PROGRAMA SAFCI - MI SALUD</a>
                </div>
                <div class="text-center">
                    <a class="small" href="#">Ministerio de Salud y Deportes</a>
                <hr>
                </div>

                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

            </div>
        </div>
    </div>

<a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

<!-- Logout Modal-->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">¿ESTA SEGURO DE SALIR?</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">Seleccione la opcion Salir para cerrar sesion tendrá que volver a introducir su password.</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                <a class="btn btn-primary" href="../salir.php">Salir de Sistema</a>
            </div>
        </div>
    </div>
</div>

<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>
<?php echo per_js_complemento(); ?>
<!-- Resultados de 5 en 5 (antes de per_js_correccion) -->
<?php echo per_js_paginacion(5); ?>
<!-- Ventanas de corrección compartidas (comun/inc_persona.php; guarda en comun/corregir_persona.php) -->
<?php echo per_js_correccion('../comun/corregir_persona.php', 'persona_encontrada_icf.php', 'integrantes_cf.php?e=exp#buscar'); ?>
</body>
</html>
