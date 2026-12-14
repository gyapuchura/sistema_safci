<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';   // trae inc_poai, inc_poai_avance e inc_escala
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';

// =========================================================================
// TELEGERENCIA · ESCALAS DE CALIFICACIÓN (solo ADMINISTRADOR)
//   Se edita: el % desde el que empieza cada categoría; el nombre (salvo en Supervisión, donde el sistema
//   usa los nombres para la reincidencia y las supervisiones cerradas guardan su categoría);
//   y en Supervisión, los meses hasta la próxima y la acción recomendada.
//   La cantidad de categorías y sus colores los define el sistema.
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
if (!poai_es_admin()) { tm_pantalla_sin_alcance('sin_acceso'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$h = 'poai_h';
$gestion_pie = date('Y');
$escalas = escala_filas($link);
$csrf = poai_csrf();
$volver = isset($_GET['desde']) && $_GET['desde'] === 'supervision' ? 'supervision.php?vista=instrumentos' : 'telegerencia.php?tab=plantillas';
$ult_mod = null;
foreach ($escalas as $lista) { foreach ($lista as $f) { if ($f['fecha_modificacion'] && (!$ult_mod || $f['fecha_modificacion'] > $ult_mod['fecha_modificacion'])) { $ult_mod = $f; } } }
if ($ult_mod) {
    $u = poai_fila($link, "SELECT TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS persona FROM usuarios u LEFT JOIN nombre n ON n.idnombre = u.idnombre WHERE u.idusuario = '" . (int)$ult_mod['idusuario_modifica'] . "'");
    $ult_mod['persona'] = $u ? $u['persona'] : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Escalas de calificación</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); sup_estilos(); ?>
    <style>
        .px .mi-card { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .mi-card h2 { font-size: 17px; font-weight: 500; margin: 0 0 4px; color: var(--p-osc); }
        .px .mi-card .sub { font-size: 12.5px; color: var(--n-600); margin-bottom: 12px; }
        .px .tabla-esc { width: 100%; border-collapse: collapse; }
        .px .tabla-esc th { font-size: 11.5px; font-weight: 600; color: var(--n-600); text-transform: uppercase; letter-spacing: .3px; padding: 6px 8px; border-bottom: 1px solid rgba(var(--p-rgb), .18); text-align: left; }
        .px .tabla-esc td { padding: 7px 8px; border-bottom: 1px dashed rgba(var(--p-rgb), .14); vertical-align: middle; font-size: 13px; }
        .px .tabla-esc input[type=number] { width: 90px; }
        .px .tabla-esc input.nom { width: 190px; }
        .px .tabla-esc input.mes { width: 70px; }
        .px .tabla-esc textarea { width: 100%; min-width: 260px; min-height: 84px; font-size: 12.5px; }
        .px .punto { display: inline-block; width: 14px; height: 14px; border-radius: 50%; vertical-align: middle; margin-right: 6px; }
        .px .rango { font-size: 12px; color: var(--n-600); white-space: nowrap; }
        .px .barra-guardar { position: sticky; top: 76px; z-index: 20; display: flex; flex-wrap: wrap; gap: 10px 20px; align-items: center; justify-content: space-between; padding: 12px 20px; margin-bottom: var(--gap); }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php include("../menu.php"); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php include("../top_bar.php"); ?>
            <div class="container-fluid mt-4 px centrado">
                <div class="encabezado aparece">
                    <div>
                        <h1>Escalas de calificación</h1>
                        <div class="meta">
                            <span><i class="fas fa-balance-scale mr-1"></i>POAI y Supervisión</span>
                            <a href="<?php echo $h($volver); ?>" class="etq"><i class="fas fa-arrow-left mr-1"></i>Volver</a>
                        </div>
                    </div>
                    <?php poai_nav($link, 'plantillas'); ?>
                </div>
                <?php poai_aviso_html(); ?>

                <?php if (!$escalas) { ?>
                <div class="aviso-poai info"><i class="fas fa-info-circle"></i><div>Falta ejecutar <b>base_datos/escala_calificacion.sql</b> en la base de datos. Mientras tanto el sistema usa las escalas escritas en el código.</div></div>
                <?php } else { ?>
                <form method="POST" action="guarda_escala_calificacion.php" class="form-poai" id="form-esc">
                    <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                    <input type="hidden" name="volver" value="<?php echo $h($volver); ?>">
                    <div class="barra-guardar vidrio">
                        <div class="etq">
                            Cada categoría empieza en el % indicado (incluido) y llega hasta el inicio de la categoría de arriba. La última siempre empieza en 0.
                            <?php if ($ult_mod) { ?><br>Último cambio: <?php echo $h(date('d-m-Y H:i', strtotime($ult_mod['fecha_modificacion']))); ?><?php echo $ult_mod['persona'] ? ' · ' . $h($ult_mod['persona']) : ''; ?><?php } ?>
                        </div>
                        <div class="acciones"><a class="btn-p" href="<?php echo $h($volver); ?>">Cancelar</a><button type="submit" class="btn-p primario"><i class="fas fa-save"></i> Guardar</button></div>
                    </div>

                    <?php foreach ($ESCALA_TIPOS as $tipo => $titulo) { if (empty($escalas[$tipo])) { continue; } $filas = $escalas[$tipo]; $es_sup = $tipo === 'SUPERVISION'; ?>
                    <div class="mi-card vidrio" data-escala>
                        <h2><?php echo $h($titulo); ?></h2>
                        <div class="sub"><?php
                            echo $tipo === 'POAI' ? 'Se aplica a la nota del POAI (avance, Mi POAI, equipo y el informe de avance). Es la escala provisional hasta contar con la oficial.'
                               : ($tipo === 'POAI_TECNICO' ? 'Se aplica a la nota del POAI del técnico y se imprime al pie de sus procesos y actividades.'
                               : ($tipo === 'RITMO' ? 'Compara lo logrado con lo esperado a la fecha. No entra en la nota del POAI.'
                               : 'Categoría de la supervisión. Las supervisiones ya cerradas conservan la categoría con la que se cerraron. Los nombres no se cambian: el sistema los usa para la reincidencia.')); ?></div>
                        <div class="tabla-wrap">
                        <table class="tabla-esc">
                            <thead><tr><th>Categoría</th><th>Desde (%)</th><th>Rango</th><?php if ($es_sup) { ?><th>Próxima supervisión (meses)</th><th>Acción recomendada</th><?php } ?></tr></thead>
                            <tbody>
                            <?php foreach ($filas as $i => $f) { $id = (int)$f['idescala_calificacion']; $ultima = $i === count($filas) - 1; ?>
                            <tr>
                                <td><span class="punto" style="background: <?php echo $h($f['color']); ?>;"></span>
                                    <?php if ($es_sup) { ?><b><?php echo $h($f['categoria']); ?></b><?php } else { ?><input type="text" class="nom" name="esc[<?php echo $id; ?>][categoria]" value="<?php echo $h($f['categoria']); ?>" maxlength="40" required aria-label="Nombre de la categoría"><?php } ?></td>
                                <td><?php if ($ultima) { ?><input type="number" value="0" readonly title="La última categoría siempre empieza en 0"><input type="hidden" name="esc[<?php echo $id; ?>][desde]" value="0"><?php } else { ?>
                                    <input type="number" name="esc[<?php echo $id; ?>][desde]" value="<?php echo $h(rtrim(rtrim($f['desde'], '0'), '.')); ?>" min="0.01" max="100" step="0.01" required data-desde aria-label="Desde (%)"><?php } ?></td>
                                <td class="rango" data-rango></td>
                                <?php if ($es_sup) { ?>
                                <td><input type="number" class="mes" name="esc[<?php echo $id; ?>][meses]" value="<?php echo (int)$f['meses_proxima']; ?>" min="1" max="24" required aria-label="Meses hasta la próxima supervisión"></td>
                                <td><textarea name="esc[<?php echo $id; ?>][accion]" maxlength="1000" aria-label="Acción recomendada"><?php echo $h((string)$f['accion']); ?></textarea></td>
                                <?php } ?>
                            </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                    <?php } ?>
                </form>
                <?php } ?>
            </div>
        </div>
        <footer class="sticky-footer bg-white mt-auto">
            <div class="container my-auto"><div class="copyright text-center my-auto"><span>Ministerio de Salud y Deportes © MSYD <?php echo $gestion_pie; ?></span></div></div>
        </footer>
    </div>
</div>
<script src="../vendor/jquery/jquery.min.js"></script>
<script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="../js/sb-admin-2.min.js"></script>
<script>
// Rango de cada categoría y control de que los "desde" bajen de arriba hacia abajo
(function () {
    var f = function (n) { return String(Math.round(n * 100) / 100).replace('.', ','); };
    function pintar(caja) {
        var filas = caja.querySelectorAll('tbody tr'), previo = null, ok = true;
        for (var i = 0; i < filas.length; i++) {
            var inp = filas[i].querySelector('[data-desde]'), d = inp ? parseFloat(inp.value) : 0, r = filas[i].querySelector('[data-rango]');
            if (isNaN(d)) { d = 0; }
            var mal = previo !== null && d >= previo;
            if (inp) { inp.classList.toggle('falta', mal); }
            if (mal) { ok = false; r.textContent = 'Debe ser menor que ' + f(previo); }
            else { r.textContent = previo === null ? f(d) + ' a 100' : (d > 0 ? f(d) + ' a menos de ' + f(previo) : 'menos de ' + f(previo)); }
            previo = d;
        }
        return ok;
    }
    var cajas = document.querySelectorAll('[data-escala]');
    for (var i = 0; i < cajas.length; i++) { (function (c) { pintar(c); c.addEventListener('input', function () { pintar(c); }); })(cajas[i]); }
    var form = document.getElementById('form-esc');
    if (form) {
        form.addEventListener('submit', function (ev) {
            var ok = true;
            for (var i = 0; i < cajas.length; i++) { if (!pintar(cajas[i])) { ok = false; } }
            if (!ok) { ev.preventDefault(); alert('Revise los valores en rojo: cada categoría debe empezar en un % menor que la de arriba.'); }
        });
    }
})();
</script>
</body>
</html>
