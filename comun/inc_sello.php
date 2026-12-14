<?php
// =========================================================================
// SELLOS: el sello que corresponde a cada documento (base_datos/sello_historial.sql)
//   sello_vigente()   -> sello del médico o del establecimiento vigente en la fecha del documento
//   sello_registrar() -> al subir un sello nuevo: cierra el anterior y guarda el nuevo en el historial
// Si la tabla aún no está instalada se usa el sello actual (como antes).
// =========================================================================
if (!function_exists('sello_vigente')) {

function sello_historial_disponible($link)
{
    static $ok = null;
    if ($ok === null) {
        $r = @mysqli_query($link, "SHOW TABLES LIKE 'sello_historial'");
        $ok = $r && mysqli_num_rows($r) > 0;
    }
    return $ok;
}

/**
 * Ruta del sello (relativa a la raíz del sistema, p. ej. files_sello/sello_1_2026....png) o '' si no hay.
 * $tipo 'PERSONAL' ($id = idusuario) o 'EESS' ($id = idestablecimiento_salud).
 * $fecha: fecha (y hora) del documento; vacía = sello actual. Solo devuelve archivos que existen.
 */
function sello_vigente($link, $tipo, $id, $fecha = '')
{
    $id = (int)$id;
    if ($id <= 0) {
        return '';
    }
    $url = '';
    if (sello_historial_disponible($link)) {
        $tipo = $tipo === 'EESS' ? 'EESS' : 'PERSONAL';
        $ts = strtotime((string)$fecha);
        if ($ts === false || trim((string)$fecha) === '') {
            $sql = "SELECT url_sello FROM sello_historial WHERE tipo = '$tipo' AND id_titular = '$id' AND vigente_hasta IS NULL ORDER BY vigente_desde DESC LIMIT 1";
        } else {
            // Solo fecha (sin hora): vale el sello que estaba vigente al final de ese día
            $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$fecha)) ? date('Y-m-d 23:59:59', $ts) : date('Y-m-d H:i:s', $ts);
            $sql = "SELECT url_sello FROM sello_historial WHERE tipo = '$tipo' AND id_titular = '$id'
                    AND vigente_desde <= '$f' AND (vigente_hasta IS NULL OR vigente_hasta > '$f') ORDER BY vigente_desde DESC LIMIT 1";
        }
        $r = @mysqli_query($link, $sql);
        if ($r && $row = mysqli_fetch_row($r)) {
            $url = (string)$row[0];
        }
    } else {
        $sql = $tipo === 'EESS'
            ? "SELECT sello_eess FROM establecimiento_salud WHERE idestablecimiento_salud = '$id' AND sello_eess <> '' LIMIT 1"
            : "SELECT url_sello FROM personal WHERE idusuario = '$id' AND url_sello <> '' ORDER BY idpersonal DESC LIMIT 1";
        $r = @mysqli_query($link, $sql);
        if ($r && $row = mysqli_fetch_row($r)) {
            $url = (string)$row[0];
        }
    }
    return ($url !== '' && is_file(__DIR__ . '/../' . $url)) ? $url : '';
}

/** Registra un sello nuevo como vigente desde ahora (el anterior queda vigente hasta ahora). No lanza errores. */
function sello_registrar($link, $tipo, $id_titular, $url, $idpersonal = null, $idusuario_sube = null)
{
    if (!sello_historial_disponible($link)) {
        return false;
    }
    $tipo  = $tipo === 'EESS' ? 'EESS' : 'PERSONAL';
    $id    = (int)$id_titular;
    $ahora = (new DateTime('now', new DateTimeZone('America/La_Paz')))->format('Y-m-d H:i:s');
    $st = mysqli_prepare($link, "UPDATE sello_historial SET vigente_hasta = ? WHERE tipo = ? AND id_titular = ? AND vigente_hasta IS NULL");
    if (!$st) {
        return false;
    }
    mysqli_stmt_bind_param($st, 'ssi', $ahora, $tipo, $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    $st = mysqli_prepare($link, "INSERT INTO sello_historial (tipo, id_titular, idpersonal, url_sello, vigente_desde, idusuario_sube, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$st) {
        return false;
    }
    $idp = $idpersonal !== null ? (int)$idpersonal : null;
    $ids = $idusuario_sube !== null ? (int)$idusuario_sube : null;
    mysqli_stmt_bind_param($st, 'siissis', $tipo, $id, $idp, $url, $ahora, $ids, $ahora);
    $ok = mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    return $ok;
}

} // function_exists
