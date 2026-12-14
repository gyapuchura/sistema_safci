<?php
// =========================================================================
// NIVEL DE TELESALUD (Tele 1, Tele 2, Tele 3, Coordinación Departamental, Técnico Coordinación Nacional)
//   Catálogo: tabla nivel_telesalud (base_datos/nivel_telesalud.sql).
//   - Se elige en DATOS LABORALES, solo cuando el cargo es 54 PERSONAL TELESALUD.
//   - Si la red es "COORDINACIÓN DEPARTAMENTAL", el nivel es el de coordinación (es_coordinacion = 'SI')
//     o el de Técnico Coordinación Nacional (es_nacional = 'SI'); este último solo existe en redes de COORDINACIÓN.
//   - Teleeducación copia el nivel de quien registra al momento de registrar.
// Todo está protegido: si el script SQL aún no se ejecutó, nada falla y no se muestran niveles.
// =========================================================================

if (!defined('NT_CARGO_TELESALUD')) {
    define('NT_CARGO_TELESALUD', 54);   // cargo_organigrama: PERSONAL TELESALUD
}

if (!function_exists('nt_columna_existe')) {

// Consulta protegida: nunca interrumpe la página (devuelve false si falla)
function nt_q($link, $sql) {
    try { return @mysqli_query($link, $sql); } catch (Throwable $e) { return false; }
}

// ¿Existe la columna? (se consulta una sola vez por petición)
function nt_columna_existe($link, $tabla, $columna) {
    static $cache = [];
    $k = $tabla . '.' . $columna;
    if (!isset($cache[$k])) {
        $res = nt_q($link, "SHOW COLUMNS FROM `" . str_replace('`', '', $tabla) . "` LIKE '" . mysqli_real_escape_string($link, $columna) . "'");
        $cache[$k] = $res && mysqli_num_rows($res) > 0;
    }
    return $cache[$k];
}

// Catálogo y columna de datos laborales disponibles
function nt_disponible($link) {
    static $ok = null;
    if ($ok === null) {
        $res = nt_q($link, "SHOW TABLES LIKE 'nivel_telesalud'");
        $ok = $res && mysqli_num_rows($res) > 0 && nt_columna_existe($link, 'dato_laboral', 'idnivel_telesalud');
    }
    return $ok;
}

// Teleeducación guarda el nivel
function nt_te_disponible($link) {
    return nt_disponible($link) && nt_columna_existe($link, 'teleeducacion', 'idnivel_telesalud');
}

// Catálogo completo ordenado (incluye desactivados, para mostrar registros antiguos)
//   [id => id, nombre, sigla, coordinacion (bool), activo (bool)]
function nt_niveles($link) {
    static $lista = null;
    if ($lista !== null) { return $lista; }
    $lista = [];
    if (!nt_disponible($link)) { return $lista; }
    $nac = nt_columna_existe($link, 'nivel_telesalud', 'es_nacional') ? 'es_nacional' : "'NO'";
    $res = nt_q($link, "SELECT idnivel_telesalud, nivel_telesalud, sigla, es_coordinacion, $nac AS es_nacional, activo FROM nivel_telesalud ORDER BY orden, idnivel_telesalud");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $lista[(int)$r['idnivel_telesalud']] = ['id' => (int)$r['idnivel_telesalud'], 'nombre' => $r['nivel_telesalud'], 'sigla' => $r['sigla'],
                'coordinacion' => $r['es_coordinacion'] === 'SI', 'nacional' => $r['es_nacional'] === 'SI', 'activo' => $r['activo'] === 'SI'];
        }
    }
    return $lista;
}

// Nivel activo de coordinación departamental (id o null)
function nt_id_coordinacion($link) {
    foreach (nt_niveles($link) as $n) { if ($n['coordinacion'] && $n['activo']) { return $n['id']; } }
    return null;
}

// ¿La red es una "COORDINACIÓN DEPARTAMENTAL"?
function nt_red_es_coordinacion($link, $idred) {
    $idred = (int)$idred;
    if ($idred <= 0) { return false; }
    $res = nt_q($link, "SELECT red_salud FROM red_salud WHERE idred_salud = '$idred'");
    $r = $res ? mysqli_fetch_row($res) : null;
    return $r && preg_match('/COORDINACI.{1,2}N\s+DEPARTAMENTAL/iu', (string)$r[0]) === 1;
}

// ¿La red es una COORDINACIÓN (departamental o nacional)? Solo ahí trabaja el Técnico Coordinación Nacional
function nt_red_es_coordinacion_cualquiera($link, $idred) {
    $idred = (int)$idred;
    if ($idred <= 0) { return false; }
    $res = nt_q($link, "SELECT red_salud FROM red_salud WHERE idred_salud = '$idred'");
    $r = $res ? mysqli_fetch_row($res) : null;
    return $r && preg_match('/^\s*COORDINACI/iu', (string)$r[0]) === 1;
}

// Nivel a guardar en dato_laboral según lo enviado. null = sin nivel.
//   - cargo distinto de PERSONAL TELESALUD: siempre null
//   - red COORDINACIÓN DEPARTAMENTAL: Técnico Coordinación Nacional si se eligió; si no, el nivel de coordinación
//   - Técnico Coordinación Nacional solo en redes de COORDINACIÓN (en otra red no se guarda)
//   - si no: el nivel enviado, solo si existe y está activo
function nt_resolver($link, $idcargo, $idred, $idnivel) {
    if (!nt_disponible($link) || (int)$idcargo !== NT_CARGO_TELESALUD) { return null; }
    $niveles = nt_niveles($link);
    $v = ctype_digit(trim((string)$idnivel)) ? (int)$idnivel : 0;
    $valido = $v > 0 && isset($niveles[$v]) && $niveles[$v]['activo'];
    if (nt_red_es_coordinacion($link, $idred)) {
        if ($valido && $niveles[$v]['nacional']) { return $v; }
        $c = nt_id_coordinacion($link);
        if ($c !== null) { return $c; }
    }
    if ($valido && $niveles[$v]['nacional'] && !nt_red_es_coordinacion_cualquiera($link, $idred)) { return null; }
    return $valido ? $v : null;
}

// Guarda el nivel en el dato laboral recién creado y completa las sesiones de teleeducación
// que esa persona registró SIN nivel (las que ya tienen nivel no cambian)
function nt_guardar_dato_laboral($link, $iddato_laboral, $idusuario, $idnivel) {
    $iddato_laboral = (int)$iddato_laboral; $idusuario = (int)$idusuario;
    if (!nt_disponible($link) || $iddato_laboral <= 0) { return; }
    $valor = $idnivel === null ? 'NULL' : "'" . (int)$idnivel . "'";
    nt_q($link, "UPDATE dato_laboral SET idnivel_telesalud = $valor WHERE iddato_laboral = '$iddato_laboral'");
    if ($idnivel !== null && $idusuario > 0 && nt_te_disponible($link)) {
        nt_q($link, "UPDATE teleeducacion SET idnivel_telesalud = '" . (int)$idnivel . "' WHERE idusuario = '$idusuario' AND idnivel_telesalud IS NULL");
    }
}

// Sigla del nivel de un dato laboral ('' si no tiene)
function nt_sigla_dato_laboral($link, $iddato_laboral) {
    if (!nt_disponible($link)) { return ''; }
    $res = nt_q($link, "SELECT idnivel_telesalud FROM dato_laboral WHERE iddato_laboral = '" . (int)$iddato_laboral . "'");
    $r = $res ? mysqli_fetch_row($res) : null;
    $niveles = nt_niveles($link);
    return ($r && $r[0] !== null && isset($niveles[(int)$r[0]])) ? $niveles[(int)$r[0]]['sigla'] : '';
}

// Nivel ACTUAL de un usuario (lugar de trabajo vigente personal.iddato_laboral; si no, su último dato laboral)
//   ['telesalud' => bool (cargo 54), 'id' => int|null, 'nombre' => '', 'sigla' => '']
function nt_nivel_usuario($link, $idusuario) {
    $out = ['telesalud' => false, 'id' => null, 'nombre' => '', 'sigla' => ''];
    if (!nt_disponible($link)) { return $out; }
    $idu = (int)$idusuario;
    foreach ([
        "SELECT dl.idcargo_organigrama, dl.idnivel_telesalud FROM dato_laboral dl INNER JOIN personal p ON p.iddato_laboral = dl.iddato_laboral WHERE p.idusuario = '$idu' ORDER BY p.idpersonal DESC LIMIT 1",
        "SELECT dl.idcargo_organigrama, dl.idnivel_telesalud FROM dato_laboral dl WHERE dl.idusuario = '$idu' ORDER BY dl.iddato_laboral DESC LIMIT 1",
    ] as $sql) {
        $res = nt_q($link, $sql);
        $r = $res ? mysqli_fetch_row($res) : null;
        if (!$r) { continue; }
        $niveles = nt_niveles($link);
        $out['telesalud'] = (int)$r[0] === NT_CARGO_TELESALUD;
        if ($out['telesalud'] && $r[1] !== null && isset($niveles[(int)$r[1]])) {
            $n = $niveles[(int)$r[1]];
            $out['id'] = $n['id']; $out['nombre'] = $n['nombre']; $out['sigla'] = $n['sigla'];
        }
        return $out;
    }
    return $out;
}

// Campo del formulario de datos laborales: un desplegable que aparece solo con el cargo PERSONAL TELESALUD.
// Depende de los selects #idcargo_organigrama y #idred_salud del formulario (JavaScript sin dependencias).
function nt_campo_formulario($link) {
    if (!nt_disponible($link)) { return; }
    $niveles = array_filter(nt_niveles($link), function ($n) { return $n['activo']; });
    if (!$niveles) { return; }
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    ?>
<div class="form-group row" id="nt-grupo" style="display: none;">
    <div class="col-sm-4">
    <h6 class="text-primary">NIVEL DE TELESALUD:</h6><h6 class="text-primary">(SOLO PERSONAL TELESALUD)</h6>
    </div>
    <div class="col-sm-8">
    <select name="idnivel_telesalud" id="idnivel_telesalud" class="form-control">
        <option value="">-SELECCIONE-</option>
        <?php foreach ($niveles as $n) { ?>
        <option value="<?php echo (int)$n['id']; ?>" data-coordinacion="<?php echo $n['coordinacion'] ? '1' : '0'; ?>" data-nacional="<?php echo $n['nacional'] ? '1' : '0'; ?>"><?php echo $e($n['nombre']); ?></option>
        <?php } ?>
    </select>
    <small class="form-text text-muted" id="nt-ayuda"></small>
    </div>
</div>
<script>
(function () {
    var CARGO = '<?php echo NT_CARGO_TELESALUD; ?>';
    function el(id) { return document.getElementById(id); }
    function actualizar() {
        var cargo = el('idcargo_organigrama'), red = el('idred_salud'), grupo = el('nt-grupo'), sel = el('idnivel_telesalud'), ayuda = el('nt-ayuda');
        if (!cargo || !grupo || !sel) { return; }
        var esTele = cargo.value === CARGO;
        grupo.style.display = esTele ? '' : 'none';
        sel.required = esTele;
        if (!esTele) { sel.value = ''; sel.style.pointerEvents = ''; sel.removeAttribute('aria-readonly'); return; }
        var txt = red && red.selectedIndex >= 0 && red.options[red.selectedIndex] ? red.options[red.selectedIndex].text : '';
        var coordDep = /COORDINACI.{1,2}N\s+DEPARTAMENTAL/i.test(txt), coordCualquiera = /^\s*COORDINACI/i.test(txt);
        // Qué niveles se pueden elegir: en una Coordinación Departamental, coordinación o técnico nacional;
        // el técnico nacional solo en redes de COORDINACIÓN
        Array.prototype.forEach.call(sel.options, function (o) {
            if (!o.value) { return; }
            var esCoord = o.getAttribute('data-coordinacion') === '1', esNac = o.getAttribute('data-nacional') === '1';
            var ok = coordDep ? (esCoord || esNac) : (esNac ? coordCualquiera : true);
            o.hidden = !ok; o.disabled = !ok;
        });
        if (sel.value && sel.options[sel.selectedIndex].disabled) { sel.value = ''; }
        var opCoord = sel.querySelector('option[data-coordinacion="1"]');
        if (coordDep && opCoord && !sel.value) { sel.value = opCoord.value; }
        ayuda.textContent = coordDep ? 'La red es una Coordinación Departamental: elija Coordinación Departamental o Técnico Coordinación Nacional.'
            : (coordCualquiera ? 'Red de coordinación: el personal técnico nacional elige Técnico Coordinación Nacional.' : '');
    }
    function iniciar() {
        ['idcargo_organigrama', 'idred_salud'].forEach(function (id) { var x = el(id); if (x) { x.addEventListener('change', actualizar); } });
        // La lista de redes se carga por AJAX: se vuelve a evaluar cuando cambia su contenido
        var red = el('idred_salud');
        if (red && window.MutationObserver) { new MutationObserver(actualizar).observe(red, { childList: true }); }
        actualizar();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); } else { iniciar(); }
})();
</script>
    <?php
}

}
