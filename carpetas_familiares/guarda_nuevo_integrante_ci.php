<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php include("../comun/inc_persona.php");?>
<?php
/**
 * Agrega a la carpeta familiar activa una persona YA REGISTRADA (tabla nombre), elegida en
 * persona_encontrada_icf.php -> valida_cedula_cf.php (paso 2) -> agregar_persona_cf.php.
 */
date_default_timezone_set('America/La_Paz');

$fecha 	 = date("Y-m-d");
$hora    = date("H:i");
$gestion = date("Y");

$idusuario_ss  = $_SESSION['idusuario_ss'];
$idnombre_ss   = $_SESSION['idnombre_ss'];
$perfil_ss     = $_SESSION['perfil_ss'];

$idcarpeta_familiar_ss = isset($_SESSION['idcarpeta_familiar_ss']) ? (int)$_SESSION['idcarpeta_familiar_ss'] : 0;
$idnombre_persona_ss   = isset($_SESSION['idnombre_persona_ss']) ? (int)$_SESSION['idnombre_persona_ss'] : 0;

/*********** ENVIO DATOS DEL PÀCIENTE *************/

$idnombre_persona = isset($_POST['idnombre_persona']) ? (int)$_POST['idnombre_persona'] : 0;
$idparentesco     = isset($_POST['idparentesco']) ? (int)$_POST['idparentesco'] : 0;
$idnacion         = isset($_POST['idnacion']) ? (int)$_POST['idnacion'] : 0;

// Solo la persona elegida en la búsqueda (valida_cedula_cf.php), para la carpeta activa
if ($idcarpeta_familiar_ss <= 0 || $idnombre_persona <= 0 || $idnombre_persona !== $idnombre_persona_ss
    || $idparentesco <= 0 || $idnacion <= 0) {
    header("Location:integrantes_cf.php?e=exp#buscar");
    exit();
}

// La fecha de nacimiento se toma del registro de la persona (no del formulario)
$row_n = per_fila($link, "SELECT fecha_nac FROM nombre WHERE idnombre = ?", 'i', array($idnombre_persona));
if (!$row_n) {
    header("Location:integrantes_cf.php?e=exp#buscar");
    exit();
}

$edad = per_edad($row_n['fecha_nac']);
$edad = ($edad === '') ? 0 : (int)$edad;

// Grupo etáreo: 0-4 -> 1, 5-9 -> 2, ... 90-94 -> 19, 95 o más -> 20
$idgrupo_etareo_cf = (string)max(1, min(20, intdiv(max(0, $edad), 5) + 1));

/*********** Crear registros para integrante de la familia (BEGIN) *************/

if (per_fila($link, "SELECT idintegrante_cf FROM integrante_cf WHERE idnombre = ? AND idcarpeta_familiar = ? LIMIT 1",
             'ii', array($idnombre_persona, $idcarpeta_familiar_ss))) {

    header("Location:mensaje_ci_existe_cf.php");

} else {

    per_ejecutar($link,
        "INSERT INTO integrante_cf (idcarpeta_familiar, idnombre, edad, idgrupo_etareo_cf, idparentesco, idnacion, fecha_registro, hora_registro, idusuario)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        'iiisiissi',
        array($idcarpeta_familiar_ss, $idnombre_persona, $edad, $idgrupo_etareo_cf, $idparentesco, $idnacion, $fecha, $hora, (int)$idusuario_ss));

    unset($_SESSION['idnombre_persona_ss']);   // no se puede volver a enviar el mismo formulario
    header("Location:integrantes_cf.php");
}
/*********** Crear registros para integrante de la familia (END) *************/
?>
