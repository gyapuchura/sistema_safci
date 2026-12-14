<?php
// =========================================================================
// VERIFICACIÓN PÚBLICA DEL POAI (destino del código QR del documento aprobado)
//   No pide sesión: muestra solo los datos básicos para confirmar que el documento es auténtico.
// =========================================================================
include("../inc.config.php");
include("inc_poai.php");
date_default_timezone_set('America/La_Paz');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$t = isset($_GET['t']) ? (string)$_GET['t'] : '';
$p = null;
if (preg_match('/^[a-f0-9]{32}$/', $t) && poai_disponible($link)) {
    $r = poai_fila($link, "SELECT idpoai FROM poai WHERE token = '" . mysqli_real_escape_string($link, $t) . "'");
    if ($r) { $p = poai_leer($link, (int)$r['idpoai']); }
}
$fecha = function ($f) { return $f ? date('d/m/Y', strtotime($f)) : '—'; };
$valido = $p && $p['estado'] === 'APROBADO';
if ($p && !$valido && $p['estado'] === 'ANULADO') { $msg = ['fa-ban', '#e74a3b', 'POAI ANULADO', 'Este documento fue anulado y ya no tiene validez.']; }
elseif ($p && !$valido) { $msg = ['fa-exclamation-triangle', '#f6c23e', 'POAI NO VIGENTE', 'El documento fue reabierto para corrección y aún no tiene una nueva aprobación.']; }
elseif ($valido) { $msg = ['fa-check-circle', '#1cc88a', 'POAI VÁLIDO', 'Documento registrado y aprobado en el sistema MEDI-SAFCI.']; }
else { $msg = ['fa-times-circle', '#e74a3b', 'NO ENCONTRADO', 'El código de verificación no corresponde a ningún POAI registrado.']; }
$h = 'poai_h';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación de POAI · MEDI-SAFCI</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; font-family: 'Segoe UI', Roboto, Arial, sans-serif; color: #34353d;
            background: #eef2fb radial-gradient(900px 520px at 8% 0%, rgba(78, 115, 223, .2), transparent 70%); }
        .caja { width: 100%; max-width: 480px; background: rgba(255, 255, 255, .92); border: 1px solid rgba(78, 115, 223, .16); border-radius: 24px; padding: 28px 28px 22px;
            box-shadow: 0 24px 60px -24px rgba(78, 115, 223, .45); }
        .logos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .logos img { height: 54px; }
        .estado { text-align: center; margin-bottom: 18px; }
        .estado i { font-size: 46px; }
        .estado h1 { font-size: 22px; margin: 8px 0 4px; }
        .estado p { margin: 0; font-size: 13.5px; color: #5a5c69; }
        dl { display: grid; grid-template-columns: 130px 1fr; gap: 8px 12px; margin: 0; font-size: 13.5px; }
        dt { color: #5a5c69; font-weight: 600; } dd { margin: 0; }
        .pie { margin-top: 18px; text-align: center; font-size: 11.5px; color: #858796; }
    </style>
</head>
<body>
<main class="caja">
    <div class="logos"><img src="../implementacion_safci/mds_logo.jpg" alt="Ministerio de Salud y Deportes"><img src="../img/logo_telesalud.png" alt="Telesalud"></div>
    <div class="estado" role="status">
        <i class="fas <?php echo $msg[0]; ?>" style="color: <?php echo $msg[1]; ?>;" aria-hidden="true"></i>
        <h1><?php echo $h($msg[2]); ?></h1>
        <p><?php echo $h($msg[3]); ?></p>
    </div>
    <?php if ($p) { ?>
    <dl>
        <dt>Código</dt><dd><b><?php echo $h($p['codigo']); ?></b></dd>
        <dt>Gestión</dt><dd><?php echo (int)$p['gestion']; ?></dd>
        <dt>Servidor público</dt><dd><?php echo $h($p['nombre_ocupante']); ?></dd>
        <dt>Cargo</dt><dd><?php echo $h($p['titulo_cargo']); ?></dd>
        <dt>Tipo de POAI</dt><dd><?php echo $h(poai_titulo_doc($p)); ?></dd>
        <dt>Lugar</dt><dd><?php echo $h($p['lugar_trabajo']); ?></dd>
        <dt>Aprobado el</dt><dd><?php echo $fecha($p['fecha_aprobacion']); ?></dd>
    </dl>
    <?php } ?>
    <div class="pie">Programa Nacional de Telesalud · Ministerio de Salud y Deportes<br>Consultado el <?php echo date('d/m/Y H:i'); ?></div>
</main>
</body>
</html>
