<?php
/**
 * API de documentos del paciente (CI / SEGURO). Ver comun/inc_documento_paciente.php.
 *
 * Paciente registrado (t = enlace firmado del paciente):
 *   GET  ?accion=estado&t=TOKEN               estado de los botones (JSON)
 *   GET  ?accion=archivo&t=TOKEN&id=N[&d=1]   PDF de una versión del paciente del enlace (d=1 descarga)
 *   POST accion=guardar  t, tipo, archivo(PDF) ...   nueva versión (solo enlaces con permiso de anexar)
 *   POST accion=visto    t, id                 el usuario abrió la versión nueva
 *   POST accion=vencimiento t, id, fecha (vacía = no vence)   corrige el vencimiento de la versión vigente (auditado)
 *   POST accion=asociar_pendiente  t, form [, asociar[]=tipo, descartar[]=tipo]
 *        después de guardar una atención NCF: pasa al paciente los documentos anexados durante la atención
 *        (automático si coinciden CI y fecha de nacimiento; si no, decide el médico)
 *
 * Paciente nuevo, atención NCF (tp = enlace firmado del formulario):
 *   GET  ?accion=estado_pendiente&tp=TOKEN
 *   GET  ?accion=archivo_pendiente&tp=TOKEN&tipo=CI[&d=1]
 *   POST accion=guardar_pendiente  tp, tipo, archivo(PDF), datos escritos del paciente, verificación
 *   POST accion=quitar_pendiente   tp, tipo
 *   POST accion=huella_pendiente   tp, datos escritos nuevos (el médico decidió mantenerlos tras cambiar el CI/fecha)
 *
 * No usa cabf.php: responde JSON (o 403) sin redirigir cuando la sesión se cerró.
 */
session_start();
include("../inc.config.php");
include("inc_documento_paciente.php");
include("inc_bitacora.php");
date_default_timezone_set('America/La_Paz');

function pd_json($datos, $codigo = 200)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function pd_no_disponible($mensaje = 'El documento solicitado no existe o no corresponde a este paciente.')
{
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Documento no disponible</title></head>'
       . '<body style="font-family:Segoe UI,Arial,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f4f6fb;">'
       . '<div style="background:#fff;padding:28px 32px;border-radius:12px;box-shadow:0 6px 24px rgba(0,0,0,.08);max-width:440px;text-align:center;">'
       . '<h3 style="color:#c0392b;margin:0 0 8px;">Documento no disponible</h3><p style="margin:0;color:#4a4f5c;">' . pd_h($mensaje) . '</p></div></body></html>';
    exit();
}

/** PDF real y dentro del límite; devuelve el mensaje de error o ''. */
function pd_api_validar_pdf($f)
{
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        $limite = ($f && in_array($f['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true));
        return $limite ? 'El archivo supera el tamaño permitido por el servidor.' : 'No llegó el archivo. Vuelva a intentarlo.';
    }
    if ($f['size'] <= 0 || $f['size'] > PD_MAX_BYTES) {
        return 'El documento debe pesar como máximo ' . (PD_MAX_BYTES / 1048576) . ' MB.';
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $f['tmp_name']);
    finfo_close($finfo);
    $cabecera = file_get_contents($f['tmp_name'], false, null, 0, 5);
    if ($mime !== 'application/pdf' || strpos($cabecera, '%PDF') !== 0) {
        return 'El archivo no es un PDF válido.';
    }
    return '';
}

/** Datos de la verificación (los calcula el navegador; aquí solo se limitan y normalizan). */
function pd_api_campos($link, $tipo, array $post)
{
    $verificacion = isset($post['verificacion']) ? (string)$post['verificacion'] : 'NO_LEIDO';
    if (!in_array($verificacion, array('COINCIDE', 'ADVERTENCIA', 'NO_LEIDO', 'MANUSCRITO'), true)) {
        $verificacion = 'NO_LEIDO';
    }
    $subtipo = null;
    $institucion = null;
    $iddependencia = null;
    if ($tipo === 'SEGURO') {
        // Un solo campo: 'SUS', 'OTRO' (con texto) o el id de un seguro de dependencia_institucion.
        // El tipo (SUS / CAJA / OTRO) y el nombre se deducen aquí, no se confía en lo que mande el navegador.
        $eleccion = isset($post['iddependencia']) ? (string)$post['iddependencia'] : '';
        $catalogo = pd_instituciones($link);
        if ($eleccion === 'SUS') {
            $subtipo = 'SUS';
            $institucion = PD_NOMBRE_SUS;
        } elseif (ctype_digit($eleccion) && isset($catalogo[(int)$eleccion])) {
            $subtipo = 'CAJA';
            $iddependencia = (int)$eleccion;
            $institucion = $catalogo[$iddependencia];
        } else {
            $subtipo = 'OTRO';
            $institucion = isset($post['institucion']) ? trim(mb_substr((string)$post['institucion'], 0, 120, 'UTF-8')) : '';
            $institucion = $institucion !== '' ? $institucion : null;
        }
    }
    $qr   = isset($post['qr_url']) ? trim((string)$post['qr_url']) : '';
    // Solo se guarda el enlace si es del Ministerio de Salud (evita enlaces engañosos en el QR)
    $host = $qr !== '' ? strtolower((string)parse_url($qr, PHP_URL_HOST)) : '';
    $qr   = ($host !== '' && preg_match('/(^|\.)minsalud\.gob\.bo$/', $host) && preg_match('#^https?://#i', $qr) && strlen($qr) <= 255) ? $qr : null;
    $datos = isset($post['datos_leidos']) ? (string)$post['datos_leidos'] : '';
    return array(
        'subtipo'      => $subtipo,
        'institucion'  => $institucion,
        'iddep'        => $iddependencia,
        'origen'       => isset($post['origen']) && $post['origen'] === 'FOTOS' ? 'FOTOS' : 'PDF',
        'paginas'      => isset($post['paginas']) ? max(0, min(999, (int)$post['paginas'])) : null,
        'venc'         => isset($post['fecha_vencimiento']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $post['fecha_vencimiento']) ? $post['fecha_vencimiento'] : null,
        'verificacion' => $verificacion,
        'datos'        => (strlen($datos) <= 20000 && json_decode($datos) !== null) ? $datos : null,
        'qr'           => $qr,
        'acepta'       => isset($post['advertencia_aceptada']) && $post['advertencia_aceptada'] === 'SI' ? 'SI' : 'NO',
    );
}

/** Registra una versión nueva del paciente a partir de un archivo ya guardado en files_persona/. */
function pd_api_registrar($link, $idnombre, $tipo, $archivo, $tamano, array $c, $idusuario, $idestablecimiento)
{
    mysqli_begin_transaction($link);
    try {
        pd_ejecutar($link, "UPDATE paciente_documento SET activo = 0 WHERE idnombre = ? AND tipo = ? AND activo = 1", 'is', array($idnombre, $tipo));
        pd_ejecutar($link,
            "INSERT INTO paciente_documento (idnombre, tipo, subtipo_seguro, institucion, iddependencia_institucion, archivo, origen, paginas, tamano, fecha_vencimiento,
                                             verificacion, datos_leidos, qr_url, advertencia_aceptada, fecha_registro, idusuario, idestablecimiento_salud, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
            'isssissiissssssii',
            array($idnombre, $tipo, $c['subtipo'], $c['institucion'], isset($c['iddep']) ? $c['iddep'] : null, $archivo, $c['origen'], $c['paginas'], (int)$tamano, $c['venc'],
                  $c['verificacion'], $c['datos'], $c['qr'], $c['acepta'], pd_ahora(), $idusuario, $idestablecimiento));
        $id = mysqli_insert_id($link);
        mysqli_commit($link);
        return (int)$id;
    } catch (Exception $e) {
        mysqli_rollback($link);
        error_log('[documento_paciente] ' . $e->getMessage());
        return 0;
    }
}

function pd_api_nombre_archivo($idnombre, $tipo)
{
    return sprintf('PD_%d_%s_%s_%s.pdf', $idnombre, $tipo, date('YmdHis'), bin2hex(random_bytes(4)));
}

$accion    = isset($_REQUEST['accion']) ? (string)$_REQUEST['accion'] : '';
$es_post   = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
$idusuario = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
$idestablecimiento = isset($_SESSION['idestablecimiento_salud_ss']) && $_SESSION['idestablecimiento_salud_ss'] !== '' ? (int)$_SESSION['idestablecimiento_salud_ss'] : null;
$es_archivo = ($accion === 'archivo' || $accion === 'archivo_pendiente');

if ($idusuario <= 0) {
    if ($es_archivo) {
        pd_no_disponible('Su sesión se cerró. Vuelva a ingresar al sistema.');
    }
    pd_json(array('ok' => false, 'error' => 'sesion', 'mensaje' => 'Su sesión se cerró. Vuelva a ingresar al sistema.'), 401);
}

/* =================================================================== */
/* Paciente nuevo (atención NCF): documentos pendientes                */
/* =================================================================== */
if (substr($accion, -10) === '_pendiente' && $accion !== 'asociar_pendiente') {
    $tp = pd_token_pendiente_leer(isset($_REQUEST['tp']) ? $_REQUEST['tp'] : '', $idusuario);
    if (!$tp) {
        if ($es_archivo) {
            pd_no_disponible('El formulario venció. Vuelva a abrir la atención.');
        }
        pd_json(array('ok' => false, 'error' => 'token', 'mensaje' => 'El formulario venció o no es válido. Recargue la atención y vuelva a anexar.'), 403);
    }
    $form = $tp['form'];
    $tipo = isset($_REQUEST['tipo']) ? (string)$_REQUEST['tipo'] : '';

    if ($accion === 'estado_pendiente') {
        $lista = pd_pendientes($form);
        session_write_close();
        $estado = array();
        foreach (array_keys(pd_tipos()) as $t) {
            $venc = isset($lista[$t]) ? $lista[$t]['campos']['venc'] : null;
            $estado[$t] = array('tiene' => isset($lista[$t]), 'huella' => isset($lista[$t]) ? $lista[$t]['huella'] : null,
                                 'vencido' => $venc && $venc < pd_hoy(), 'vencimiento' => $venc ? date('d/m/Y', strtotime($venc)) : '');
        }
        pd_json(array('ok' => true, 'estado' => $estado));
    }

    if ($accion === 'archivo_pendiente') {
        $lista = pd_pendientes($form);
        session_write_close();
        if (!isset($lista[$tipo])) {
            pd_no_disponible('El documento ya no está pendiente (se asoció al paciente, se quitó o venció).');
        }
        $ruta = pd_carpeta_pendientes() . DIRECTORY_SEPARATOR . $lista[$tipo]['archivo'];
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . (!empty($_GET['d']) ? 'attachment' : 'inline') . '; filename="' . $tipo . '_pendiente.pdf"');
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit();
    }

    if (!$es_post || !array_key_exists($tipo, pd_tipos()) && $accion !== 'huella_pendiente') {
        pd_json(array('ok' => false, 'mensaje' => 'Solicitud no válida.'), 400);
    }

    if ($accion === 'guardar_pendiente') {
        $error = pd_api_validar_pdf(isset($_FILES['archivo']) ? $_FILES['archivo'] : null);
        if ($error !== '') {
            pd_json(array('ok' => false, 'mensaje' => $error), 400);
        }
        pd_limpiar_pendientes();
        $dir = pd_carpeta_pendientes();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);   // hereda la protección de files_persona/.htaccess
        }
        $archivo = sprintf('PEND_%s_%s_%s_%s.pdf', $form, $tipo, date('YmdHis'), bin2hex(random_bytes(4)));
        if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $dir . DIRECTORY_SEPARATOR . $archivo)) {
            pd_json(array('ok' => false, 'mensaje' => 'No se pudo guardar el archivo en el servidor.'), 500);
        }
        pd_pendiente_quitar($form, $tipo);   // al actualizar, el anterior pendiente ya no sirve
        $_SESSION['pd_pendientes'][$form][$tipo] = array(
            'archivo' => $archivo,
            'tamano'  => (int)$_FILES['archivo']['size'],
            'huella'  => pd_huella($_POST),
            'campos'  => pd_api_campos($link, $tipo, $_POST),
            'creado'  => time(),
        );
        pd_json(array('ok' => true));
    }

    if ($accion === 'quitar_pendiente') {
        pd_pendiente_quitar($form, $tipo);
        pd_json(array('ok' => true));
    }

    if ($accion === 'huella_pendiente') {
        $nueva = pd_huella($_POST);
        foreach (array_keys(pd_pendientes($form)) as $t) {
            $_SESSION['pd_pendientes'][$form][$t]['huella'] = $nueva;
        }
        pd_json(array('ok' => true));
    }
    pd_json(array('ok' => false, 'mensaje' => 'Acción no válida.'), 400);
}

/* =================================================================== */
/* Paciente registrado                                                 */
/* =================================================================== */
$ctx = pd_token_leer(isset($_REQUEST['t']) ? $_REQUEST['t'] : '', $idusuario);
if (!$ctx) {
    if ($es_archivo) {
        pd_no_disponible('El enlace venció. Cierre esta ventana y vuelva a abrir el documento desde la pantalla del paciente.');
    }
    pd_json(array('ok' => false, 'error' => 'token', 'mensaje' => 'El enlace venció. Recargue la pantalla del paciente y vuelva a intentarlo.'), 403);
}
$idnombre = $ctx['idnombre'];

/* ---------------- estado ---------------- */
if ($accion === 'estado') {
    session_write_close();
    pd_json(array('ok' => true, 'estado' => pd_estado_botones(pd_resumen($link, $idnombre, $ctx['corte'], $idusuario))));
}

/* ---------------- archivo ---------------- */
if ($accion === 'archivo') {
    session_write_close();
    $id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $doc = pd_fila($link, "SELECT idpaciente_documento, idnombre, tipo, subtipo_seguro, archivo, fecha_registro FROM paciente_documento WHERE idpaciente_documento = ? AND idnombre = ?",
                   'ii', array($id, $idnombre));
    if (!$doc || !preg_match('/^PD_\d+_(CI|SEGURO)_\d{14}_[a-f0-9]{8}\.pdf$/', $doc['archivo'])) {
        pd_no_disponible();
    }
    $ruta = dirname(__DIR__) . DIRECTORY_SEPARATOR . PD_CARPETA . DIRECTORY_SEPARATOR . $doc['archivo'];
    if (!is_file($ruta)) {
        pd_no_disponible();
    }
    $paciente = pd_fila($link, "SELECT ci, paterno, materno FROM nombre WHERE idnombre = ?", 'i', array($idnombre));
    $nombre   = pd_nombre_descarga($paciente ? $paciente : array('ci' => 0, 'paterno' => '', 'materno' => ''), $doc);
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . (!empty($_GET['d']) ? 'attachment' : 'inline') . '; filename="' . $nombre . '"');
    header('Content-Length: ' . filesize($ruta));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');   // cada versión es un archivo nuevo: no cambia
    readfile($ruta);
    exit();
}

/* ---------------- visto ---------------- */
if ($accion === 'visto' && $es_post) {
    session_write_close();
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $ok = pd_fila($link, "SELECT idpaciente_documento FROM paciente_documento WHERE idpaciente_documento = ? AND idnombre = ?", 'ii', array($id, $idnombre));
    if ($ok) {
        pd_ejecutar($link, "INSERT IGNORE INTO paciente_documento_visto (idusuario, idpaciente_documento, fecha_visto) VALUES (?, ?, NOW())", 'ii', array($idusuario, $id));
    }
    pd_json(array('ok' => (bool)$ok));
}

/* ---------------- guardar ---------------- */
if ($accion === 'guardar' && $es_post) {
    if (!$ctx['editar']) {
        pd_json(array('ok' => false, 'mensaje' => 'Desde esta pantalla los documentos solo se pueden ver.'), 403);
    }
    session_write_close();
    $tipo = isset($_POST['tipo']) ? (string)$_POST['tipo'] : '';
    if (!array_key_exists($tipo, pd_tipos())) {
        pd_json(array('ok' => false, 'mensaje' => 'Tipo de documento no válido.'), 400);
    }
    if (!pd_fila($link, "SELECT idnombre FROM nombre WHERE idnombre = ?", 'i', array($idnombre))) {
        pd_json(array('ok' => false, 'mensaje' => 'El paciente no existe.'), 404);
    }
    $f = isset($_FILES['archivo']) ? $_FILES['archivo'] : null;
    $error = pd_api_validar_pdf($f);
    if ($error !== '') {
        pd_json(array('ok' => false, 'mensaje' => $error), 400);
    }
    $carpeta = dirname(__DIR__) . DIRECTORY_SEPARATOR . PD_CARPETA;
    if (!is_dir($carpeta)) {
        @mkdir($carpeta, 0755, true);
    }
    $archivo = pd_api_nombre_archivo($idnombre, $tipo);
    if (!move_uploaded_file($f['tmp_name'], $carpeta . DIRECTORY_SEPARATOR . $archivo)) {
        error_log('[documento_paciente] no se pudo mover el archivo a ' . $carpeta);
        pd_json(array('ok' => false, 'mensaje' => 'No se pudo guardar el archivo en el servidor.'), 500);
    }
    $id = pd_api_registrar($link, $idnombre, $tipo, $archivo, $f['size'], pd_api_campos($link, $tipo, $_POST), $idusuario, $idestablecimiento);
    if (!$id) {
        @unlink($carpeta . DIRECTORY_SEPARATOR . $archivo);
        pd_json(array('ok' => false, 'mensaje' => 'No se pudo registrar el documento. Vuelva a intentarlo.'), 500);
    }
    pd_json(array('ok' => true, 'id' => $id));
}

/* ---------------- corregir el vencimiento de la versión vigente (queda auditado) ---------------- */
if ($accion === 'vencimiento' && $es_post) {
    if (!$ctx['editar']) {
        pd_json(array('ok' => false, 'mensaje' => 'Desde esta pantalla los documentos solo se pueden ver.'), 403);
    }
    session_write_close();
    $id    = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $fecha = isset($_POST['fecha']) ? trim((string)$_POST['fecha']) : '';
    if ($fecha !== '') {
        $p = explode('-', $fecha);
        if (count($p) !== 3 || !checkdate((int)$p[1], (int)$p[2], (int)$p[0]) || $fecha < '1990-01-01' || $fecha > '2100-12-31') {
            pd_json(array('ok' => false, 'mensaje' => 'La fecha de vencimiento no es válida.'), 400);
        }
    }
    $doc = pd_fila($link, "SELECT idpaciente_documento, fecha_vencimiento FROM paciente_documento WHERE idpaciente_documento = ? AND idnombre = ? AND activo = 1",
                   'ii', array($id, $idnombre));
    if (!$doc) {
        pd_json(array('ok' => false, 'mensaje' => 'Solo se puede corregir la versión vigente del documento.'), 404);
    }
    $anterior = $doc['fecha_vencimiento'] ? (string)$doc['fecha_vencimiento'] : null;
    $nuevo    = $fecha !== '' ? $fecha : null;
    if ($anterior === $nuevo) {
        pd_json(array('ok' => true, 'sin_cambios' => true));
    }
    mysqli_begin_transaction($link);
    try {
        pd_ejecutar($link, "UPDATE paciente_documento SET fecha_vencimiento = ? WHERE idpaciente_documento = ?", 'si', array($nuevo, $id));
        bitacora_registrar($link, 'DOCUMENTO_PACIENTE', 'paciente_documento', $id,
                           array('fecha_vencimiento' => array($anterior, $nuevo)), null, $idusuario, $idestablecimiento);
        mysqli_commit($link);
    } catch (Exception $e) {
        mysqli_rollback($link);
        error_log('[documento_paciente] vencimiento: ' . $e->getMessage());
        pd_json(array('ok' => false, 'mensaje' => 'No se pudo guardar la corrección. Vuelva a intentarlo.'), 500);
    }
    pd_json(array('ok' => true));
}

/* ---------------- asociar pendientes (después de guardar una atención NCF) ---------------- */
if ($accion === 'asociar_pendiente' && $es_post) {
    if (!$ctx['editar']) {
        pd_json(array('ok' => false, 'mensaje' => 'Desde esta pantalla los documentos solo se pueden ver.'), 403);
    }
    $form = isset($_POST['form']) && preg_match('/^[a-f0-9]{16}$/', $_POST['form']) ? $_POST['form'] : '';
    $forzar    = isset($_POST['asociar']) ? (array)$_POST['asociar'] : array();
    $descartar = isset($_POST['descartar']) ? (array)$_POST['descartar'] : array();
    $lista = $form !== '' ? pd_pendientes($form) : array();
    $pac = pd_fila($link, "SELECT idnombre, ci, nombre, paterno, materno, fecha_nac FROM nombre WHERE idnombre = ?", 'i', array($idnombre));
    if (!$pac) {
        pd_json(array('ok' => false, 'mensaje' => 'El paciente no existe.'), 404);
    }
    $asociados = array();
    $distintos = array();
    foreach ($lista as $tipo => $p) {
        if (in_array($tipo, $descartar, true)) {
            pd_pendiente_quitar($form, $tipo);
            continue;
        }
        if (!pd_huella_coincide($p['huella'], $pac) && !in_array($tipo, $forzar, true)) {
            $distintos[] = array('tipo' => $tipo, 'huella' => $p['huella'],
                'url' => 'documento_paciente_api.php?accion=archivo_pendiente&tipo=' . $tipo . '&tp=' . rawurlencode(pd_token_pendiente_crear($form, $idusuario)));
            continue;
        }
        $origen  = pd_carpeta_pendientes() . DIRECTORY_SEPARATOR . $p['archivo'];
        $archivo = pd_api_nombre_archivo($idnombre, $tipo);
        $destino = dirname(__DIR__) . DIRECTORY_SEPARATOR . PD_CARPETA . DIRECTORY_SEPARATOR . $archivo;
        if (!@rename($origen, $destino)) {
            error_log('[documento_paciente] no se pudo mover el pendiente ' . $p['archivo']);
            continue;
        }
        $c = $p['campos'];
        if (in_array($tipo, $forzar, true) && !pd_huella_coincide($p['huella'], $pac)) {
            $c['acepta'] = 'SI';   // el médico asoció un documento anexado con otros datos: queda registrado
        }
        $id = pd_api_registrar($link, $idnombre, $tipo, $archivo, $p['tamano'], $c, $idusuario, $idestablecimiento);
        if (!$id) {
            @rename($destino, $origen);
            continue;
        }
        unset($_SESSION['pd_pendientes'][$form][$tipo]);
        $asociados[] = $tipo;
    }
    if ($form !== '' && empty($_SESSION['pd_pendientes'][$form])) {
        unset($_SESSION['pd_pendientes'][$form]);
    }
    pd_limpiar_pendientes();
    pd_json(array('ok' => true, 'asociados' => $asociados, 'distintos' => $distintos,
                  'paciente' => array('ci' => (int)$pac['ci'], 'fecha_nac' => (string)$pac['fecha_nac'],
                                      'nombre' => trim($pac['nombre'] . ' ' . $pac['paterno'] . ' ' . $pac['materno']))));
}

pd_json(array('ok' => false, 'mensaje' => 'Acción no válida.'), 400);
