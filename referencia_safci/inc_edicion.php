<?php
/**
 * REGLAS DE EDICIÓN DE REFERENCIAS Y CONTRARREFERENCIAS (una sola fuente para la lista y para el guardado)
 *
 * Referencia: se puede editar mientras el establecimiento receptor no la haya procesado
 *   (estado REFERIDA, un solo tramo de ida: referido = SI, admitido = NO). Sin límite de mes.
 * Contrarreferencia: se puede editar mientras el establecimiento de origen no la haya admitido
 *   (tramo de vuelta: referido = SI, admitido = NO) y solo dentro del mes calendario en que se registró la contrarreferencia.
 * Quién: quien la elaboró, o un usuario con perfil ADMINISTRADOR. Nunca se anula ni se elimina.
 *
 * Cada regla devuelve: array('ok' => bool, 'motivo' => texto para el botón gris, 'datos' => fila con lo necesario).
 * Las mismas funciones se vuelven a llamar dentro de la transacción del guardado (con bloqueo de filas).
 */
include_once(__DIR__ . "/inc_contrareferencia.php");
include_once(dirname(__DIR__) . "/comun/inc_bitacora.php");

if (!defined('ED_PERFIL_ADMIN')) {
    define('ED_PERFIL_ADMIN', 'ADMINISTRADOR');
    define('ED_TOKEN_TTL', 43200);      // 12 horas para un formulario de edición abierto
}

/** Regla de la REFERENCIA. $bloquear = true dentro de la transacción del guardado (SELECT ... FOR UPDATE). */
function ed_regla_referencia($link, $idreferencia_hc, $idusuario, $perfil, $bloquear = false)
{
    $lock = $bloquear ? ' FOR UPDATE' : '';
    $r = cr_fila($link,
        "SELECT idreferencia_hc, idestablecimiento_salud, idestablecimiento_receptor, idusuario, idestado_referencia, idnombre,
                idatencion_psafci, fecha_registro, codigo
           FROM referencia_hc WHERE idreferencia_hc = ?" . $lock, 'i', array((int)$idreferencia_hc));
    if (!$r) {
        return array('ok' => false, 'motivo' => 'La referencia no existe.', 'datos' => null);
    }
    $tramos = cr_fila($link,
        "SELECT COUNT(*) AS n,
                SUM(referido = 'SI' AND admitido = 'NO' AND idestablecimiento_salud_o = ?) AS pendientes,
                MAX(idderiva_referencia_hc) AS idderiva
           FROM deriva_referencia_hc WHERE idreferencia_hc = ?" . $lock,
        'ii', array((int)$r['idestablecimiento_salud'], (int)$idreferencia_hc));
    $r['idderiva_referencia_hc'] = $tramos ? (int)$tramos['idderiva'] : 0;

    if ((int)$r['idestado_referencia'] !== 1 || !$tramos || (int)$tramos['n'] !== 1 || (int)$tramos['pendientes'] !== 1) {
        return array('ok' => false, 'motivo' => 'Ya fue procesada por el establecimiento receptor: no se puede editar.', 'datos' => $r);
    }
    if ((int)$r['idusuario'] !== (int)$idusuario && (string)$perfil !== ED_PERFIL_ADMIN) {
        return array('ok' => false, 'motivo' => 'Solo puede editarla quien la elaboró o un administrador.', 'datos' => $r);
    }
    return array('ok' => true, 'motivo' => '', 'datos' => $r);
}

/** Regla de la CONTRARREFERENCIA (mismo formato que ed_regla_referencia). */
function ed_regla_contrarreferencia($link, $idreferencia_hc, $idusuario, $perfil, $bloquear = false)
{
    $lock = $bloquear ? ' FOR UPDATE' : '';
    $r = cr_fila($link,
        "SELECT idreferencia_hc, idestablecimiento_salud, idestablecimiento_receptor, idusuario, idestado_referencia, idnombre,
                idatencion_psafci, codigo
           FROM referencia_hc WHERE idreferencia_hc = ?" . $lock, 'i', array((int)$idreferencia_hc));
    if (!$r || (int)$r['idestado_referencia'] !== 2) {
        return array('ok' => false, 'motivo' => 'La referencia no tiene contrarreferencia.', 'datos' => $r);
    }
    // Tramo de vuelta: el último, del establecimiento que contrarrefiere hacia el origen
    $v = cr_fila($link,
        "SELECT idderiva_referencia_hc, idestablecimiento_salud_o, idestablecimiento_salud_r, idusuario_o, referido, admitido, fecha_deriva
           FROM deriva_referencia_hc WHERE idreferencia_hc = ? ORDER BY idderiva_referencia_hc DESC LIMIT 1" . $lock,
        'i', array((int)$idreferencia_hc));
    if (!$v || (int)$v['idestablecimiento_salud_o'] !== (int)$r['idestablecimiento_receptor']) {
        return array('ok' => false, 'motivo' => 'No se encontró el envío de la contrarreferencia.', 'datos' => $r);
    }
    $r['idderiva_vuelta']   = (int)$v['idderiva_referencia_hc'];
    $r['fecha_contra']      = (string)$v['fecha_deriva'];
    $r['idusuario_contra']  = (int)$v['idusuario_o'];

    if ($v['referido'] !== 'SI' || $v['admitido'] !== 'NO') {
        return array('ok' => false, 'motivo' => 'El establecimiento de origen ya la recibió: no se puede editar.', 'datos' => $r);
    }
    if (substr((string)$v['fecha_deriva'], 0, 7) !== date('Y-m')) {
        return array('ok' => false, 'motivo' => 'Fuera de plazo: solo se edita dentro del mes en que se registró.', 'datos' => $r);
    }
    if ((int)$v['idusuario_o'] !== (int)$idusuario && (string)$perfil !== ED_PERFIL_ADMIN) {
        return array('ok' => false, 'motivo' => 'Solo puede editarla quien la elaboró o un administrador.', 'datos' => $r);
    }
    return array('ok' => true, 'motivo' => '', 'datos' => $r);
}

/* ---------------- Token del formulario de edición (por caso; varias pestañas no se pisan) ---------------- */

function ed_token_crear($tipo, $idreferencia_hc)
{
    if (!isset($_SESSION['ed_tokens']) || !is_array($_SESSION['ed_tokens'])) {
        $_SESSION['ed_tokens'] = array();
    }
    $ahora = time();
    foreach ($_SESSION['ed_tokens'] as $t => $c) {
        if (($ahora - (int)$c['creado']) > ED_TOKEN_TTL) {
            unset($_SESSION['ed_tokens'][$t]);
        }
    }
    while (count($_SESSION['ed_tokens']) >= 30) {
        array_shift($_SESSION['ed_tokens']);
    }
    $token = bin2hex(random_bytes(16));
    $_SESSION['ed_tokens'][$token] = array('tipo' => $tipo, 'id' => (int)$idreferencia_hc, 'creado' => $ahora);
    return $token;
}

/** Devuelve el idreferencia_hc del token si es válido y del tipo indicado; si no, 0. */
function ed_token_leer($token, $tipo)
{
    $token = is_string($token) ? $token : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $token) || empty($_SESSION['ed_tokens'][$token])) {
        return 0;
    }
    $c = $_SESSION['ed_tokens'][$token];
    if ($c['tipo'] !== $tipo || (time() - (int)$c['creado']) > ED_TOKEN_TTL) {
        return 0;
    }
    return (int)$c['id'];
}

function ed_token_cerrar($token)
{
    if (is_string($token)) {
        unset($_SESSION['ed_tokens'][$token]);
    }
}

/* ---------------- Botones de la columna ACCIÓN ---------------- */

/**
 * Botón EDITAR: amarillo si se puede, gris con candado (y el motivo al pasar el mouse) si no.
 * $url: página de edición (se le agrega ?id=).
 */
function ed_boton_editar(array $regla, $url, $idreferencia_hc)
{
    // Ocupa todo el ancho de la columna ACCIÓN (mismo largo que el botón VER, debajo de él)
    if ($regla['ok']) {
        return '<a class="btn btn-warning btn-sm btn-block" href="' . cr_h($url) . '?id=' . (int)$idreferencia_hc . '">'
             . '<i class="fas fa-pencil-alt"></i> EDITAR</a>';
    }
    return '<span class="d-block" tabindex="0" title="' . cr_h($regla['motivo']) . '" data-toggle="tooltip">'
         . '<button class="btn btn-secondary btn-sm btn-block" type="button" disabled style="pointer-events: none;"><i class="fas fa-lock"></i> EDITAR</button></span>';
}

/** Botón HISTORIAL (libreta): solo si el registro tuvo ediciones. */
function ed_boton_historial($link, $modulo, $idreferencia_hc)
{
    if (!bitacora_tiene_cambios($link, $modulo, $idreferencia_hc)) {
        return '';
    }
    $url = 'historial_edicion.php?m=' . rawurlencode($modulo) . '&id=' . (int)$idreferencia_hc;
    return '<a class="btn btn-light btn-sm btn-block border" href="' . $url . '" target="_blank" title="Historial de ediciones" data-toggle="tooltip"'
         . ' onclick="window.open(this.href, \'historial\', \'width=900,height=700,top=60,left=300,scrollbars=yes\'); return false;">'
         . '<i class="fas fa-book text-gray-700"></i> VER EDICIONES</a>';
}
