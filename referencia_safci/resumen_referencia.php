<?php
/**
 * Resumen de una referencia (solo lo que se llenó).
 *   ?t=TOKEN            caso abierto en el formulario de contrarreferencia (token de valida_contrareferencia_hc.php)
 *   ?id=N               cualquier referencia en la que participa el establecimiento del usuario (origen o destino)
 *   &frag=1             devuelve solo el bloque HTML (lo carga el panel lateral); sin frag, página completa (ventana aparte)
 */
include("../cabf.php");
include("../inc.config.php");
include("inc_resumen_referencia.php");
date_default_timezone_set('America/La_Paz');

$frag = isset($_GET['frag']) && $_GET['frag'] === '1';

function rr_salir($mensaje, $frag)
{
    if ($frag) {
        echo '<div class="rr rr-vacio">' . cr_h($mensaje) . '</div>';
    } else {
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Referencia</title>'
           . '<link href="../css/sb-admin-2.min.css" rel="stylesheet"></head><body class="p-4"><p class="text-danger">'
           . cr_h($mensaje) . '</p></body></html>';
    }
    exit();
}

$idusuario = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
if ($idusuario <= 0) {
    rr_salir('Su sesión se cerró. Vuelva a ingresar al sistema.', $frag);
}

$idreferencia_hc = 0;
$token = isset($_GET['t']) ? (string)$_GET['t'] : '';
if ($token !== '') {
    $ctx = cr_token_leer($token);
    if (!$ctx) {
        rr_salir('El formulario venció. Recargue la contrarreferencia.', $frag);
    }
    $idreferencia_hc = (int)$ctx['idreferencia_hc'];
} else {
    $idreferencia_hc = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    // Solo establecimientos que participan en la referencia (origen o destino de alguna derivación) o ADMINISTRADOR
    $perfil = isset($_SESSION['perfil_ss']) ? (string)$_SESSION['perfil_ss'] : '';
    if ($perfil !== 'ADMINISTRADOR') {
        $eess = cr_eess_usuario($link, $idusuario);
        $ok = $eess > 0 && cr_fila($link,
            "SELECT 1 AS ok FROM referencia_hc r
              WHERE r.idreferencia_hc = ?
                AND (r.idestablecimiento_salud = ? OR r.idestablecimiento_receptor = ?
                     OR EXISTS (SELECT 1 FROM deriva_referencia_hc d WHERE d.idreferencia_hc = r.idreferencia_hc
                                   AND (d.idestablecimiento_salud_o = ? OR d.idestablecimiento_salud_r = ?)))",
            'iiiii', array($idreferencia_hc, $eess, $eess, $eess, $eess));
        if (!$ok) {
            rr_salir('No tiene acceso a esta referencia.', $frag);
        }
    }
}
session_write_close();

if ($idreferencia_hc <= 0) {
    rr_salir('No se indicó la referencia.', $frag);
}

if ($frag) {
    header('Content-Type: text/html; charset=utf-8');
    echo resumen_referencia_html($link, $idreferencia_hc);
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resumen de la referencia</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php echo resumen_referencia_css(); ?>
</head>
<body class="bg-gradient-primary">
    <div class="container py-3">
        <div class="card shadow mb-4">
            <div class="card-body">
                <?php echo resumen_referencia_html($link, $idreferencia_hc); ?>
                <div class="text-center">
                    <button type="button" class="btn btn-secondary" onclick="window.close();"><i class="fas fa-times"></i> CERRAR</button>
                </div>
            </div>
        </div>
    </div>
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
