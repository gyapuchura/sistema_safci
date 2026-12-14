<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php include("../comun/inc_persona.php");?>
<?php
/**
 * Búsqueda de persona para AGREGAR a la carpeta familiar activa (integrantes_cf.php), en dos pasos,
 * con la misma búsqueda que historias clínicas (comun/inc_persona.php):
 *   1. POST ci [+ complemento, fecha_nac] o nombres + apellido -> token tipo 'icf' (guarda también la
 *      carpeta activa) -> persona_encontrada_icf.php?b=token (tarjetas; también cuando no hay nadie).
 *   2. POST b (token) + idnombre (persona elegida) -> agregar_persona_cf.php (parentesco y nación)
 *      -> guarda_nuevo_integrante_ci.php -> integrantes_cf.php.
 */
date_default_timezone_set('America/La_Paz');

$idusuario_ss = $_SESSION['idusuario_ss'];
$idnombre_ss  = $_SESSION['idnombre_ss'];
$perfil_ss    = $_SESSION['perfil_ss'];

$idcarpeta_familiar_ss = isset($_SESSION['idcarpeta_familiar_ss']) ? (int)$_SESSION['idcarpeta_familiar_ss'] : 0;
if ($idcarpeta_familiar_ss <= 0) {
    // Sin carpeta activa no hay a dónde agregar
    header("Location:buscar_persona_cf.php");
    exit();
}

/* ---------------- Paso 1: búsqueda ---------------- */
if (!isset($_POST['b'])) {

    $r = per_buscar_desde_post($link, $_POST, 'icf');
    if ($r['error'] !== '') {
        header("Location:integrantes_cf.php?e=" . $r['error'] . "#buscar");
        exit();
    }

    $ctx = $r['ctx'];
    $ctx['idcarpeta_familiar'] = $idcarpeta_familiar_ss;   // la búsqueda vale solo para esta carpeta
    $token = per_token_crear($ctx);
    header("Location:persona_encontrada_icf.php?b=" . $token);
    exit();
}

/* ---------------- Paso 2: agregar la persona elegida ---------------- */
$ctx      = per_token_leer((string)$_POST['b']);
$idnombre = isset($_POST['idnombre']) ? (int)$_POST['idnombre'] : 0;
if (!per_token_permite($ctx, $idnombre) || !isset($ctx['tipo']) || $ctx['tipo'] !== 'icf'
    || (int)$ctx['idcarpeta_familiar'] !== $idcarpeta_familiar_ss) {
    // Expiró, o se abrió otra carpeta en otra pestaña después de buscar
    header("Location:integrantes_cf.php?e=exp#buscar");
    exit();
}

if (!per_fila($link, "SELECT idnombre FROM nombre WHERE idnombre = ?", 'i', array($idnombre))) {
    header("Location:integrantes_cf.php?e=exp#buscar");
    exit();
}

// Ya es integrante de esta carpeta: se vuelve a la lista
if (per_fila($link, "SELECT idintegrante_cf FROM integrante_cf WHERE idnombre = ? AND idcarpeta_familiar = ? LIMIT 1",
             'ii', array($idnombre, $idcarpeta_familiar_ss))) {
    header("Location:mensaje_ci_existe_cf.php");
    exit();
}

$_SESSION['idnombre_persona_ss'] = $idnombre;
header("Location:agregar_persona_cf.php");
exit();
