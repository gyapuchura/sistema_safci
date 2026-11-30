<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');

$fecha 	 = date("Y-m-d");
$hora    = date("H:i");
$gestion = date("Y");

$idusuario_ss  = $_SESSION['idusuario_ss'];
$idnombre_ss   = $_SESSION['idnombre_ss'];
$perfil_ss     = $_SESSION['perfil_ss'];

$idderiva_referencia_hc_ss  = $_SESSION['idderiva_referencia_hc_ss'];
$idreferencia_hc_ss         = $_SESSION['idreferencia_hc_ss'];

$idatencion_psafci_ss       = $_SESSION['idatencion_psafci_ss'];
$idcarpeta_familiar_ss      = $_SESSION['idcarpeta_familiar_ss'];
$idestablecimiento_salud_ss = $_SESSION['idestablecimiento_salud_ss'];
$idintegrante_cf_ss         = $_SESSION['idintegrante_cf_ss'];
$idnombre_integrante_ss     = $_SESSION['idnombre_integrante_ss'];
$edad_ss                    = $_SESSION['edad_ss'];

$idestado_referencia = $_POST['idestado_referencia'];

// -------------------------------------------------------------------------
// Protección: solo se procesa una derivación que sigue PENDIENTE (referido = SI, admitido = NO)
// y que sigue dirigida al establecimiento que la tenía cuando se abrió este formulario.
// Evita: admitir una referencia reasignada a otro establecimiento, admitirla dos veces
// (dos usuarios / doble clic / botón ATRÁS). Los datos que se guardan son los mismos de siempre.
// -------------------------------------------------------------------------
$idderiva_referencia_hc_ss = (int)$idderiva_referencia_hc_ss;
$destino_abierto = isset($_SESSION['admision_destino_ss'][$idderiva_referencia_hc_ss]) ? (int)$_SESSION['admision_destino_ss'][$idderiva_referencia_hc_ss] : 0;
$condicion_pendiente = " AND referido='SI' AND admitido='NO'" . ($destino_abierto > 0 ? " AND idestablecimiento_salud_r='$destino_abierto'" : "");

function admision_no_procesada($error_bd)
{
    $titulo  = $error_bd ? 'No se pudo guardar' : 'Referencia no disponible';
    $mensaje = $error_bd
        ? 'Ocurrió un error al guardar y no se registró ningún dato. Vuelva a intentarlo desde la bandeja de entrada.'
        : 'Esta referencia fue reasignada a otro establecimiento o ya fue procesada por otro usuario. No se registró ningún dato.';
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Aviso del Sistema</title>
        <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    </head>
    <body class="bg-gradient-light d-flex align-items-center justify-content-center" style="height: 100vh;">
        <div class="container text-center">
            <div class="card shadow mb-4 mx-auto" style="max-width: 560px;">
                <div class="card-body py-4 text-left">
                    <a href="../referencia_safci/entrada_referencia.php" style="text-decoration: none;">
                        <h6 class="text-info"><- VOLVER A LA BANDEJA DE ENTRADA</h6>
                    </a>
                    <hr>
                    <div class="text-center py-3">
                        <h4 class="text-danger font-weight-bold mb-4"><?php echo $titulo; ?></h4>
                        <p class="text-gray-800 mb-0" style="font-size: 1.1rem;"><?php echo $mensaje; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

if ($idestado_referencia == '1' || $idestado_referencia == '3') {

    $persona_contactada = isset($_POST['persona_contactada']) ? mysqli_real_escape_string($link, strtoupper(trim($_POST['persona_contactada']))) : '';
    $idvia_comunicacion = isset($_POST['idvia_comunicacion']) ? $_POST['idvia_comunicacion'] : '2';
    $recibe_paciente    = isset($_POST['recibe_paciente']) ? mysqli_real_escape_string($link, strtoupper(trim($_POST['recibe_paciente']))) : '';
    $nombre_ccdes       = isset($_POST['nombre_ccdes']) ? mysqli_real_escape_string($link, strtoupper(trim($_POST['nombre_ccdes']))) : '';
    $motivo             = isset($_POST['motivo']) ? mysqli_real_escape_string($link, strtoupper(trim($_POST['motivo']))) : '';

    $adecuada    = $_POST['adecuada'];
    $justificada = $_POST['justificada'];
    $oportuna    = $_POST['oportuna'];

        $sql8 =" UPDATE deriva_referencia_hc SET persona_contactada='$persona_contactada', idvia_comunicacion='$idvia_comunicacion', "; 
        $sql8.=" recibe_paciente='$recibe_paciente', nombre_ccdes='$nombre_ccdes', referido='NO', admitido='SI', motivo ='$motivo', ";
        $sql8.=" idusuario_r='$idusuario_ss', fecha_admision='$fecha', hora_admision='$hora' ";
        $sql8.=" WHERE idderiva_referencia_hc='$idderiva_referencia_hc_ss' $condicion_pendiente ";
        $result8 = mysqli_query($link,$sql8);
        if ($result8 === false || mysqli_affected_rows($link) < 1) {
            admision_no_procesada($result8 === false);
        }
        unset($_SESSION['admision_destino_ss'][$idderiva_referencia_hc_ss]);

        $sql9 =" UPDATE referencia_hc SET adecuada='$adecuada', justificada='$justificada', oportuna='$oportuna' "; 
        $sql9.=" WHERE idreferencia_hc='$idreferencia_hc_ss' ";
        $result9 = mysqli_query($link,$sql9); 

    header("Location:mensaje_admite_referencia_hc.php");

} else {
        
        $sql9 =" UPDATE deriva_referencia_hc SET referido='SI', admitido='SI', idusuario_r='$idusuario_ss', "; 
        $sql9.=" fecha_admision='$fecha', hora_admision='$hora' WHERE idderiva_referencia_hc='$idderiva_referencia_hc_ss' $condicion_pendiente ";
        $result9 = mysqli_query($link,$sql9);
        if ($result9 === false || mysqli_affected_rows($link) < 1) {
            admision_no_procesada($result9 === false);
        }
        unset($_SESSION['admision_destino_ss'][$idderiva_referencia_hc_ss]);

    header("Location:mensaje_concluye_referencia_hc.php");
}

?>