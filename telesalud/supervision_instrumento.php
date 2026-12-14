<?php
include("../cabf.php");
include("../inc.config.php");
require_once __DIR__ . '/inc_supervision.php';
$idnombre_ss = isset($_SESSION['idnombre_ss']) ? $_SESSION['idnombre_ss'] : '';   // lo usa top_bar.php
$perfil_ss = isset($_SESSION['perfil_ss']) ? $_SESSION['perfil_ss'] : '';

// =========================================================================
// TELEGERENCIA · SUPERVISIÓN: editor de un instrumento (solo ADMINISTRADOR)
//   Opciones de puntaje: una por línea, "puntos = descripción" y, si se quiere que el sistema sugiera
//   la opción con el avance del POAI, " | % mínimo" al final. Ej.: 16 = Cumple al 100% | 100
// =========================================================================
if (empty($_SESSION['idusuario_ss']) || empty($_SESSION['perfil_ss'])) { tm_pantalla_sin_alcance('sesion'); }
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$gestion_pie = date('Y');
$h = 'sup_h';
if (!sup_disponible($link)) { header('Location: supervision.php'); exit; }
if (!sup_es_admin()) { sup_aviso('error', 'Solo el ADMINISTRADOR edita los instrumentos.'); header('Location: supervision.php'); exit; }
$inst = sup_instrumento_leer($link, isset($_GET['id']) ? (int)$_GET['id'] : 0);
if (!$inst) { sup_aviso('error', 'El instrumento no existe.'); header('Location: supervision.php?vista=instrumentos'); exit; }
$r = poai_fila($link, "SELECT COUNT(*) AS n FROM sup_supervision WHERE idsup_instrumento = '" . (int)$inst['idsup_instrumento'] . "'");
$n_sup = $r ? (int)$r['n'] : 0;
$csrf = sup_csrf();
$ops_texto = function ($ops) {
    return implode("\n", array_map(function ($o) { return sup_num($o['p']) . ' = ' . $o['t'] . ($o['m'] !== null ? ' | ' . sup_num($o['m']) : ''); }, $ops));
};
$vacia = ['idsup_variable' => '', 'variable' => '', 'verificacion' => '', 'ops' => [], 'sugerencia' => ''];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SISTEMA MEDI-SAFCI - Instrumento de supervisión</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <?php tm_estilos(); poai_estilos(); sup_estilos(); ?>
    <style>
        .px .mi-card { padding: 22px 24px; margin-bottom: var(--gap); }
        .px .mi-card h2 { font-size: 18px; font-weight: 500; margin: 0 0 14px; color: var(--p-osc); }
        .px .vfila { display: grid; grid-template-columns: 40px minmax(0, 1.3fr) minmax(0, 1fr) minmax(0, 1fr) 40px; gap: 10px; padding: 14px 0; border-top: 1px dashed rgba(var(--p-rgb), .2); align-items: start; }
        .px .vfila:first-child { border-top: 0; }
        @media (max-width: 991.98px) { .px .vfila { grid-template-columns: 40px minmax(0, 1fr); } .px .vfila > .col-x { grid-column: 2; } }
        .px .vfila .num { width: 34px; height: 34px; border-radius: 50%; background: rgba(var(--p-rgb), .1); color: var(--p-osc); font-weight: 600; display: flex; align-items: center; justify-content: center; }
        .px .vfila .mover { display: flex; flex-direction: column; gap: 4px; margin-top: 6px; align-items: center; }
        .px .vfila .mover button { border: 0; background: none; color: var(--n-700); cursor: pointer; padding: 0; }
        .px .vfila textarea { min-height: 96px !important; font-size: 12.5px !important; }
        .px .vfila .max { font-size: 11.5px; font-weight: 600; color: var(--p-osc); margin: 4px 0 0 4px; }
        .px .vfila .max.mal { color: var(--err-osc); }
        .px .total-ins { position: sticky; top: 76px; z-index: 20; display: flex; flex-wrap: wrap; gap: 10px 20px; align-items: center; justify-content: space-between; padding: 12px 20px; margin-bottom: var(--gap); }
        .px .total-ins b { font-size: 22px; font-weight: 400; }
        .px .total-ins .mal { color: var(--err-osc); }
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
                        <h1>Instrumento</h1>
                        <div class="meta">
                            <span><i class="fas fa-sliders-h mr-1"></i><?php echo $h($inst['nombre']); ?> · Gestión <?php echo $h($inst['version']); ?></span>
                            <a href="supervision.php?vista=instrumentos" class="etq"><i class="fas fa-arrow-left mr-1"></i>Volver a los instrumentos</a>
                        </div>
                    </div>
                    <?php poai_nav($link, 'supervision'); ?>
                </div>
                <?php poai_aviso_html(); ?>

                <form method="POST" action="guarda_supervision_instrumento.php" class="form-poai" id="form-ins">
                <input type="hidden" name="csrf" value="<?php echo $h($csrf); ?>">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id" value="<?php echo (int)$inst['idsup_instrumento']; ?>">

                <?php $es_p = $inst['tipo_datos'] === 'POAI'; if ($es_p) { ?>
                <div class="total-ins vidrio">
                    <div><span class="etq d-block">Evaluación por cronograma del POAI</span><b>100</b> <span class="etq">puntos repartidos según la ponderación de cada actividad</span></div>
                    <div class="acciones"><a class="btn-p" href="supervision.php?vista=instrumentos">Cancelar</a><button type="submit" class="btn-p primario"><i class="fas fa-save"></i> Guardar</button></div>
                </div>
                <?php } else { ?>
                <div class="total-ins vidrio">
                    <div><span class="etq d-block">Puntaje total (debe sumar 100)</span><b id="t-total">0</b> <span class="etq">en <span id="t-n">0</span> variables</span></div>
                    <div class="acciones"><a class="btn-p" href="supervision.php?vista=instrumentos">Cancelar</a><button type="submit" class="btn-p primario"><i class="fas fa-save"></i> Guardar</button></div>
                </div>
                <?php } ?>

                <div class="mi-card vidrio">
                    <h2>Datos del instrumento</h2>
                    <?php if ($n_sup) { ?><div class="aviso-poai info"><i class="fas fa-info-circle"></i><div>Este instrumento ya se usó en <b><?php echo $n_sup; ?></b> supervisión(es). Esas supervisiones guardaron su copia y no cambian: lo que modifique aquí solo se aplica a las nuevas.</div></div><?php } ?>
                    <div class="rejilla">
                        <div><label for="i-nombre">Subtítulo del documento</label><input type="text" id="i-nombre" name="nombre" value="<?php echo $h($inst['nombre']); ?>" maxlength="100" required></div>
                        <div><label for="i-version">Gestión</label><input type="text" id="i-version" name="version" value="<?php echo $h($inst['version']); ?>" maxlength="20" required pattern="[A-Za-z0-9.\- ]{3,20}"></div>
                        <div><label>Nivel de Telesalud</label><input type="text" value="<?php echo $h($inst['sigla']); ?>" readonly></div>
                        <div><label>Datos de la cabecera</label><input type="text" value="<?php echo $es_p ? 'Periodo evaluado del POAI (mes, trimestre o gestión)' : ($inst['tipo_datos'] === 'COORDINACION' ? 'Datos de la coordinación departamental' : 'Datos del área de influencia'); ?>" readonly></div>
                        <?php if ($inst['tipo_datos'] === 'AREA') { ?>
                        <div><label class="d-flex align-items-center" style="gap: 8px;"><input type="checkbox" name="area_opcional" value="1"<?php echo (int)$inst['area_opcional'] ? ' checked' : ''; ?>> El área de influencia se llena solo si corresponde</label></div>
                        <?php } ?>
                        <div><label class="d-flex align-items-center" style="gap: 8px;"><input type="checkbox" name="activo" value="1"<?php echo $inst['activo'] === 'SI' ? ' checked' : ''; ?>> Activo (se usa en las supervisiones nuevas de este nivel; desactiva las otras versiones del nivel)</label></div>
                    </div>
                </div>

                <?php if ($es_p) { ?>
                <div class="mi-card vidrio">
                    <h2>Qué se evalúa</h2>
                    <div class="aviso-poai info"><i class="fas fa-info-circle"></i><div>Este instrumento no tiene variables fijas. Al crear la supervisión, las filas salen de las <b>actividades del POAI aprobado</b> del técnico, con su resultado, meta anual y medios de verificación. El supervisor elige el periodo (mes, trimestre, anual o un rango de meses); la meta y lo ejecutado del periodo salen del cronograma y del seguimiento mensual, y para cada actividad marca el estado: <b>Cumplido</b>, <b>Reprogramado y cumplido</b>, <b>Cumplido parcialmente</b>, <b>No cumplido</b>, <b>No aplica al periodo</b> o <b>No aplica, pero se cumplió</b>. Las que no aplican no cuentan en el total.</div></div>
                </div>
                <?php } else { ?>
                <div class="mi-card vidrio">
                    <h2>Variables</h2>
                    <p class="etq">Opciones de puntaje: una por línea, <b>puntos = descripción</b>. Para que el sistema sugiera la opción con el avance del POAI, agregue al final <b>| % mínimo</b>. Ejemplo: <code>8 = Cumple ≥ 71% | 71</code>. El puntaje máximo de la variable es la opción más alta.</p>
                    <div id="lista-var">
                        <?php foreach (array_merge($inst['variables'], $inst['variables'] ? [] : [$vacia]) as $v) { ?>
                        <div class="vfila">
                            <div><span class="num">0</span><div class="mover"><button type="button" data-subir title="Subir"><i class="fas fa-chevron-up"></i></button><button type="button" data-bajar title="Bajar"><i class="fas fa-chevron-down"></i></button></div></div>
                            <div><label>Variable</label><textarea name="variable[]" maxlength="3000" required><?php echo $h($v['variable']); ?></textarea><input type="hidden" name="idv[]" value="<?php echo $h($v['idsup_variable']); ?>"></div>
                            <div class="col-x"><label>Qué verificar</label><textarea name="verificacion[]" maxlength="3000" required><?php echo $h($v['verificacion']); ?></textarea></div>
                            <div class="col-x"><label>Opciones de puntaje</label><textarea name="opciones[]" maxlength="2000" required data-ops><?php echo $h($ops_texto($v['ops'])); ?></textarea>
                                <div class="max">Máximo: <span>0</span> pts</div>
                                <label class="mt-2">Dato del sistema</label>
                                <select name="sugerencia[]"><?php foreach ($SUP_SUGERENCIAS as $k => $t) { ?><option value="<?php echo $h($k); ?>"<?php echo $k === $v['sugerencia'] ? ' selected' : ''; ?>><?php echo $h($t); ?></option><?php } ?></select></div>
                            <div class="col-x"><button type="button" class="btn-p peligro chico mt-4" data-quitar title="Quitar la variable"><i class="fas fa-trash-alt"></i></button></div>
                        </div>
                        <?php } ?>
                    </div>
                    <button type="button" class="btn-p mt-2" id="btn-mas"><i class="fas fa-plus"></i> Agregar variable</button>
                </div>
                <?php } ?>
                </form>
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
document.addEventListener('DOMContentLoaded', function () {
    var lista = document.getElementById('lista-var');
    if (!lista) { return; }   // instrumento POAI: sin variables
    var maxDe = function (t) {
        var m = null, ok = true;
        t.split(/\r?\n/).forEach(function (l) {
            if (l.trim() === '') { return; }
            var x = l.match(/^\s*(\d+(?:[.,]\d+)?)\s*(?:pts?|puntos?)?\s*=\s*(.+?)\s*(?:\|\s*(\d+(?:[.,]\d+)?)\s*%?)?\s*$/i);
            if (!x) { ok = false; return; }
            var p = parseFloat(x[1].replace(',', '.')); if (m === null || p > m) { m = p; }
        });
        return ok ? (m === null ? 0 : m) : null;
    };
    var num = function (x) { return (Math.round(x * 100) / 100).toString().replace('.', ','); };
    var recalcular = function () {
        var total = 0, filas = lista.querySelectorAll('.vfila');
        filas.forEach(function (f, i) {
            f.querySelector('.num').textContent = i + 1;
            var m = maxDe(f.querySelector('[data-ops]').value), caja = f.querySelector('.max');
            caja.classList.toggle('mal', m === null);
            caja.innerHTML = m === null ? 'Hay una línea que no sigue el formato «puntos = descripción»' : 'Máximo: <span>' + num(m) + '</span> pts';
            total += m || 0;
        });
        var t = document.getElementById('t-total');
        t.textContent = num(total); t.classList.toggle('mal', Math.abs(total - 100) > 0.001);
        document.getElementById('t-n').textContent = filas.length;
    };
    var enlazar = function (f) {
        f.querySelector('[data-subir]').addEventListener('click', function () { if (f.previousElementSibling) { lista.insertBefore(f, f.previousElementSibling); recalcular(); } });
        f.querySelector('[data-bajar]').addEventListener('click', function () { if (f.nextElementSibling) { lista.insertBefore(f.nextElementSibling, f); recalcular(); } });
        f.querySelector('[data-quitar]').addEventListener('click', function () { if (lista.querySelectorAll('.vfila').length > 1 && confirm('¿Quitar esta variable?')) { f.remove(); recalcular(); } });
    };
    lista.querySelectorAll('.vfila').forEach(enlazar);
    lista.addEventListener('input', recalcular);
    document.getElementById('btn-mas').addEventListener('click', function () {
        var f = lista.querySelector('.vfila').cloneNode(true);
        f.querySelectorAll('textarea, input').forEach(function (x) { x.value = ''; });
        f.querySelector('select').value = '';
        lista.appendChild(f); enlazar(f); recalcular(); f.querySelector('textarea').focus();
    });
    recalcular();
});
</script>
</body>
</html>
