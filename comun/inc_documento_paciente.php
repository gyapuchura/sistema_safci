<?php
/**
 * DOCUMENTOS DEL PACIENTE: CI y SEGURO (SUS / Caja / otro).
 *
 * - Un PDF por documento en files_persona/ (sin acceso directo). Al actualizar, la versión anterior queda
 *   como historial (activo = 0); nunca se borra.
 * - En las pantallas solo hay dos botones: [CI] [SEGURO], verde si tiene y gris si no tiene.
 *   Todas las opciones (ver, descargar, imprimir, anexar/actualizar, historial) están en la ventana
 *   comun/documento_paciente.php.
 * - Primer nivel (HC, atención NCF, formulario de referencia) = puede anexar/actualizar.
 *   Hospital (admisión, contrarreferencia, ver referencia) y la búsqueda = solo ver.
 * - En las pantallas de una referencia se muestra la versión vigente al enviarla (fecha + hora de
 *   referencia_hc); si el médico subió una más nueva, el botón muestra un punto y un brillo suave
 *   hasta que el usuario la abre, y la ventana muestra las dos juntas.
 * - La ventana y la API reciben un enlace firmado (HMAC) con el paciente, el modo y el usuario:
 *   no se puede cambiar el paciente ni pasar de "ver" a "anexar" modificando la dirección.
 *
 * SQL: base_datos/paciente_documento.sql
 */

if (!defined('PD_CLAVE_FIRMA')) {
    define('PD_CLAVE_FIRMA', '4a2e06a50918eef3373d43ecba540c1f45c3e8f0608c69f296871dcb180b41a5');
    define('PD_TOKEN_TTL', 43200);                 // 12 horas: los formularios pueden quedar abiertos mucho tiempo
    define('PD_MAX_BYTES', 10 * 1024 * 1024);      // 10 MB por documento (mismo límite que los adjuntos de la referencia)
    define('PD_CARPETA', 'files_persona');
}

/* ------------------------------------------------------------------ */
/* Utilidades (consultas preparadas sin get_result, como inc_persona)  */
/* ------------------------------------------------------------------ */

function pd_h($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function pd_stmt($link, $sql, $types = '', $params = array())
{
    $st = mysqli_prepare($link, $sql);
    if ($st === false) {
        throw new RuntimeException('Error preparando consulta: ' . mysqli_error($link));
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }
    if (!mysqli_stmt_execute($st)) {
        throw new RuntimeException('Error ejecutando consulta: ' . mysqli_stmt_error($st));
    }
    return $st;
}

function pd_filas($link, $sql, $types = '', $params = array())
{
    $st   = pd_stmt($link, $sql, $types, $params);
    $meta = mysqli_stmt_result_metadata($st);
    $fila = array();
    $refs = array();
    while ($campo = mysqli_fetch_field($meta)) {
        $fila[$campo->name] = null;
        $refs[] = &$fila[$campo->name];
    }
    mysqli_stmt_bind_result($st, ...$refs);
    $salida = array();
    while (mysqli_stmt_fetch($st)) {
        $copia = array();
        foreach ($fila as $k => $v) {
            $copia[$k] = $v;
        }
        $salida[] = $copia;
    }
    mysqli_stmt_close($st);
    return $salida;
}

function pd_fila($link, $sql, $types = '', $params = array())
{
    $filas = pd_filas($link, $sql, $types, $params);
    return $filas ? $filas[0] : null;
}

function pd_ejecutar($link, $sql, $types = '', $params = array())
{
    $st = pd_stmt($link, $sql, $types, $params);
    $n  = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    return $n;
}

/** Tablas instaladas (si falta el SQL, las pantallas siguen funcionando sin los botones). */
function pd_instalado($link)
{
    static $ok = null;
    if ($ok === null) {
        $r  = @mysqli_query($link, "SHOW TABLES LIKE 'paciente_documento'");
        $ok = $r && mysqli_num_rows($r) > 0;
    }
    return $ok;
}

/* ------------------------------------------------------------------ */
/* Enlace firmado                                                      */
/* ------------------------------------------------------------------ */

/**
 * $editar: true = puede anexar/actualizar.  $corte: hora (unix) del envío de la referencia, 0 si no aplica.
 */
function pd_token_crear($idnombre, $editar, $corte, $idusuario)
{
    $datos = sprintf('%d.%d.%d.%d.%d', (int)$idnombre, $editar ? 1 : 0, (int)$corte, (int)$idusuario, time());
    return $datos . '.' . hash_hmac('sha256', $datos, PD_CLAVE_FIRMA);
}

/** Valida firma, vigencia y que sea del usuario de la sesión. Devuelve los datos o null. */
function pd_token_leer($token, $idusuario_sesion)
{
    $token = is_string($token) ? trim($token) : '';
    if (!preg_match('/^(\d+)\.([01])\.(\d+)\.(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m)) {
        return null;
    }
    $datos = $m[1] . '.' . $m[2] . '.' . $m[3] . '.' . $m[4] . '.' . $m[5];
    if (!hash_equals(hash_hmac('sha256', $datos, PD_CLAVE_FIRMA), $m[6])) {
        return null;
    }
    $creado = (int)$m[5];
    if ($creado > time() + 300 || (time() - $creado) > PD_TOKEN_TTL) {
        return null;
    }
    if ((int)$m[4] !== (int)$idusuario_sesion) {
        return null;
    }
    return array(
        'idnombre'  => (int)$m[1],
        'editar'    => $m[2] === '1',
        'corte'     => (int)$m[3],
        'idusuario' => (int)$m[4],
    );
}

/**
 * Hora de envío de una referencia (fecha_registro + hora_registro, que pone el servidor en H:i).
 * Se toma hasta el segundo 59 de ese minuto: lo anexado antes de enviar, en el mismo minuto, también cuenta.
 */
function pd_corte_referencia($link, $idreferencia_hc)
{
    if (!pd_instalado($link) || (int)$idreferencia_hc <= 0) {
        return 0;
    }
    $r = pd_fila($link, "SELECT fecha_registro, hora_registro FROM referencia_hc WHERE idreferencia_hc = ?", 'i', array((int)$idreferencia_hc));
    if (!$r || empty($r['fecha_registro'])) {
        return 0;
    }
    $hora = preg_match('/^\d{1,2}:\d{2}/', (string)$r['hora_registro'], $m) ? $m[0] : '23:59';
    return pd_ts($r['fecha_registro'] . ' ' . $hora . ':59');
}

/** Fecha y hora del sistema (hora de Bolivia, como guarda la referencia) a unix; no depende del php.ini. */
function pd_ts($fecha_hora)
{
    try {
        $d = new DateTime((string)$fecha_hora, new DateTimeZone('America/La_Paz'));
        return $d->getTimestamp();
    } catch (Exception $e) {
        return 0;
    }
}

/** Fecha de hoy en Bolivia (no depende del php.ini ni de la página que incluye este archivo). */
function pd_hoy()
{
    $d = new DateTime('now', new DateTimeZone('America/La_Paz'));
    return $d->format('Y-m-d');
}

/** Hora actual de Bolivia para fecha_registro (la misma referencia de tiempo que referencia_hc). */
function pd_ahora()
{
    $d = new DateTime('now', new DateTimeZone('America/La_Paz'));
    return $d->format('Y-m-d H:i:s');
}

/* ------------------------------------------------------------------ */
/* Datos                                                               */
/* ------------------------------------------------------------------ */

function pd_tipos()
{
    return array('CI' => 'Cédula de identidad', 'SEGURO' => 'Seguro de salud');
}

/**
 * Establecimiento donde TRABAJA el usuario (personal.iddato_laboral -> dato_laboral), igual que Telemedicina.
 * No se usa la sesión: al abrir una referencia, idestablecimiento_salud_ss pasa a ser el de la referencia.
 */
function pd_establecimiento_usuario($link, $idusuario)
{
    $f = pd_fila($link,
        "SELECT dl.idestablecimiento_salud AS est
           FROM personal p INNER JOIN dato_laboral dl ON dl.iddato_laboral = p.iddato_laboral
          WHERE p.idusuario = ? ORDER BY p.idpersonal DESC LIMIT 1",
        'i', array((int)$idusuario));
    return $f ? (int)$f['est'] : 0;
}

/** Nombre fijo del SUS (no existe en dependencia_institucion; se agrega desde aquí). */
define('PD_NOMBRE_SUS', 'Sistema Único de Salud (SUS)');

/** Texto del catálogo en UTF-8 (la tabla guarda tildes en latin1) y sin espacios de relleno. */
function pd_texto_catalogo($t)
{
    $t = trim((string)$t);
    return mb_check_encoding($t, 'UTF-8') ? $t : mb_convert_encoding($t, 'UTF-8', 'ISO-8859-1');
}

/**
 * Seguros de dependencia_institucion: solo Cajas, Seguros, COSSMIL, CEMES y SINEC
 * (se filtra por nombre, así una Caja nueva aparece sola). Devuelve [id => nombre].
 */
function pd_instituciones($link)
{
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $cache = array();
    $filas = pd_filas($link, "SELECT iddependencia_institucion AS id, dependencia_institucion AS nombre FROM dependencia_institucion ORDER BY dependencia_institucion");
    foreach ($filas as $f) {
        $nombre = pd_texto_catalogo($f['nombre']);
        if (preg_match('/^(caja|seguro)\b|^(cossmil|cemes|sinec)$/iu', $nombre)) {
            $cache[(int)$f['id']] = $nombre;
        }
    }
    return $cache;
}

/** Todas las versiones de un paciente, la más reciente primero, con quién y dónde se subió. */
function pd_documentos($link, $idnombre)
{
    return pd_filas($link,
        "SELECT d.idpaciente_documento AS id, d.tipo, d.subtipo_seguro, d.institucion, d.origen, d.paginas, d.tamano,
                d.fecha_vencimiento, d.verificacion, d.datos_leidos, d.qr_url, d.advertencia_aceptada,
                d.fecha_registro, d.activo,
                TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS usuario,
                e.establecimiento_salud AS establecimiento
           FROM paciente_documento d
           LEFT JOIN usuarios u ON u.idusuario = d.idusuario
           LEFT JOIN nombre n ON n.idnombre = u.idnombre
           LEFT JOIN establecimiento_salud e ON e.idestablecimiento_salud = d.idestablecimiento_salud
          WHERE d.idnombre = ?
          ORDER BY d.fecha_registro DESC, d.idpaciente_documento DESC",
        'i', array((int)$idnombre));
}

/**
 * Por tipo: vigente, versión enviada con la referencia (si hay corte), historial,
 * nuevo (hay una versión más reciente que la enviada) y visto (este usuario ya abrió la vigente).
 */
function pd_resumen($link, $idnombre, $corte, $idusuario, $documentos = null)
{
    if ($documentos === null) {
        $documentos = pd_documentos($link, $idnombre);
    }
    $salida = array();
    foreach (array_keys(pd_tipos()) as $tipo) {
        $salida[$tipo] = array('vigente' => null, 'enviada' => null, 'historial' => array(), 'nuevo' => false, 'visto' => false);
    }
    foreach ($documentos as $d) {
        $t = $d['tipo'];
        if (!isset($salida[$t])) {
            continue;
        }
        $salida[$t]['historial'][] = $d;
        if ((int)$d['activo'] === 1 && $salida[$t]['vigente'] === null) {
            $salida[$t]['vigente'] = $d;
        }
        if ($corte > 0 && $salida[$t]['enviada'] === null && pd_ts($d['fecha_registro']) <= $corte) {
            $salida[$t]['enviada'] = $d;   // lista ordenada de la más nueva a la más antigua
        }
    }
    foreach ($salida as $t => $r) {
        if ($corte > 0 && $r['vigente'] !== null && ($r['enviada'] === null || (int)$r['enviada']['id'] !== (int)$r['vigente']['id'])) {
            $salida[$t]['nuevo'] = true;
            $salida[$t]['visto'] = (bool)pd_fila($link,
                "SELECT idpaciente_documento FROM paciente_documento_visto WHERE idusuario = ? AND idpaciente_documento = ?",
                'ii', array((int)$idusuario, (int)$r['vigente']['id']));
        }
    }
    return $salida;
}

/** Estado corto para los botones y el aviso del formulario de referencia (JSON). */
function pd_estado_botones(array $resumen)
{
    $salida = array();
    foreach ($resumen as $tipo => $r) {
        $v = $r['vigente'];
        $salida[$tipo] = array(
            'tiene'        => $v !== null,
            'nuevo'        => $r['nuevo'] && !$r['visto'],
            'verificacion' => $v ? $v['verificacion'] : '',
            'advertencia'  => $v ? ($v['advertencia_aceptada'] === 'SI') : false,
            // Vencido según la fecha que leyó el lector, comparada con HOY (avisa aunque haya vencido después de subirlo)
            'vencido'      => $v && $v['fecha_vencimiento'] && $v['fecha_vencimiento'] < pd_hoy(),
            'vencimiento'  => ($v && $v['fecha_vencimiento']) ? date('d/m/Y', strtotime($v['fecha_vencimiento'])) : '',
        );
    }
    return $salida;
}

/* ------------------------------------------------------------------ */
/* Botones [CI] [SEGURO]                                               */
/* ------------------------------------------------------------------ */

/** CSS y JS de los botones, una sola vez por página. */
function pd_recursos()
{
    static $hecho = false;
    if ($hecho) {
        return '';
    }
    $hecho = true;
    return '<link rel="stylesheet" href="../comun/documento_paciente_botones.css?v=6">'
         . '<script src="../comun/documento_paciente_botones.js?v=4" defer></script>';
}

/**
 * Botones del paciente.
 * $op: editar (bool, primer nivel), corte (unix, pantallas de una referencia), clase (css extra),
 *      asociar_ncf (bool: pantalla posterior a guardar una atención NCF; asocia los documentos pendientes).
 */
function pd_botones($link, $idnombre, array $op = array())
{
    $idnombre = (int)$idnombre;
    if ($idnombre <= 0 || !pd_instalado($link) || empty($_SESSION['idusuario_ss'])) {
        return '';
    }
    $editar    = !empty($op['editar']);
    $corte     = isset($op['corte']) ? (int)$op['corte'] : 0;
    $idusuario = (int)$_SESSION['idusuario_ss'];
    try {
        $estado = pd_estado_botones(pd_resumen($link, $idnombre, $corte, $idusuario));
    } catch (Exception $e) {
        error_log('[documento_paciente] ' . $e->getMessage());
        return '';
    }
    $token = pd_token_crear($idnombre, $editar, $corte, $idusuario);
    $iconos = array('CI' => 'fa-id-card', 'SEGURO' => 'fa-file-medical');
    $html  = pd_recursos();
    $html .= '<span class="pd-docs ' . pd_h(isset($op['clase']) ? $op['clase'] : '') . '" data-pd-token="' . pd_h($token) . '"'
           . ' data-pd-idnombre="' . $idnombre . '" data-pd-editar="' . ($editar ? '1' : '0') . '"'
           . (!empty($op['asociar_ncf']) && $editar ? ' data-pd-asociar="1"' : '')   // después de guardar una atención NCF
           // Estado inicial: el JS muestra con él el aviso "vencido" junto a los botones (misma regla que al refrescar)
           . ' data-pd-estado="' . pd_h(json_encode($estado, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) . '">';
    foreach (pd_tipos() as $tipo => $nombre) {
        $e     = $estado[$tipo];
        $clase = 'pd-btn ' . ($e['tiene'] ? 'pd-si' : 'pd-no') . ($e['nuevo'] ? ' pd-nuevo' : '');
        if ($e['tiene']) {
            $titulo = $e['nuevo'] ? 'Hay una versión más reciente que la enviada con la referencia' : 'Ver ' . mb_strtolower($nombre, 'UTF-8');
        } else {
            $titulo = $editar ? 'Anexar ' . mb_strtolower($nombre, 'UTF-8') : 'No anexado';
        }
        $desactivado = (!$e['tiene'] && !$editar) ? ' disabled aria-disabled="true"' : '';
        $html .= '<button type="button" class="' . $clase . '" data-pd-tipo="' . $tipo . '" title="' . pd_h($titulo) . '"' . $desactivado . '>'
               . '<i class="fas ' . $iconos[$tipo] . '"></i> ' . $tipo . '</button>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Aviso dentro de la confirmación del formulario de referencia: qué documentos faltan (no bloquea el envío).
 * Se completa al abrir la confirmación, con el estado actual (puede haberlos anexado recién).
 */
function pd_aviso_referencia($link, $idnombre)
{
    if ((int)$idnombre <= 0 || !pd_instalado($link) || empty($_SESSION['idusuario_ss'])) {
        return '';
    }
    $token = pd_token_crear((int)$idnombre, true, 0, (int)$_SESSION['idusuario_ss']);
    return pd_recursos() . '<div class="pd-aviso" data-pd-token="' . pd_h($token) . '" data-pd-idnombre="' . (int)$idnombre . '"></div>';
}

/* ------------------------------------------------------------------ */
/* Paciente nuevo (atención NCF): documentos PENDIENTES                */
/* ------------------------------------------------------------------ */
/*
 * En atencion_persona_ncf.php el paciente todavía no existe (lo crea guarda_*_ncf.php al guardar).
 * Lo anexado queda en files_persona/pendientes/ y sus datos en la sesión del médico, por formulario
 * (pestaña). Al llegar a mostrar_atencion_psafci_ncf.php (después de guardar) se asocia al paciente
 * creado SOLO si coinciden el CI y la fecha de nacimiento con los que tenía al anexarlo (CI 0: nombres
 * y fecha); si no coinciden decide el médico (ver / asociar igual / descartar). Lo que no se usa se
 * borra a las PD_PENDIENTE_TTL horas. No se modifica ningún guarda_*_ncf.php.
 */
if (!defined('PD_PENDIENTE_TTL')) {
    define('PD_PENDIENTE_TTL', 6 * 3600);   // 6 horas: una atención se llena en máximo ~4 h
}

function pd_carpeta_pendientes()
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . PD_CARPETA . DIRECTORY_SEPARATOR . 'pendientes';
}

/** Enlace firmado del formulario NCF: P<form>.<idusuario>.<creado>.<firma> */
function pd_token_pendiente_crear($form, $idusuario)
{
    $datos = 'P' . $form . '.' . (int)$idusuario . '.' . time();
    return $datos . '.' . hash_hmac('sha256', $datos, PD_CLAVE_FIRMA);
}

function pd_token_pendiente_leer($token, $idusuario_sesion)
{
    $token = is_string($token) ? trim($token) : '';
    if (!preg_match('/^P([a-f0-9]{16})\.(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m)) {
        return null;
    }
    $datos = 'P' . $m[1] . '.' . $m[2] . '.' . $m[3];
    if (!hash_equals(hash_hmac('sha256', $datos, PD_CLAVE_FIRMA), $m[4])) {
        return null;
    }
    $creado = (int)$m[3];
    if ($creado > time() + 300 || (time() - $creado) > PD_PENDIENTE_TTL || (int)$m[2] !== (int)$idusuario_sesion) {
        return null;
    }
    return array('form' => $m[1], 'idusuario' => (int)$m[2]);
}

/** Datos del paciente escritos en el formulario (huella con la que se anexó). */
function pd_huella(array $src)
{
    $txt = function ($k) use ($src) {
        $v = isset($src[$k]) ? (string)$src[$k] : '';
        return mb_substr(trim(preg_replace('/\s+/', ' ', $v)), 0, 60, 'UTF-8');
    };
    $fn = isset($src['fecha_nac']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$src['fecha_nac']) ? $src['fecha_nac'] : '';
    return array(
        'ci'          => isset($src['ci']) ? max(0, (int)preg_replace('/\D/', '', (string)$src['ci'])) : 0,
        'complemento' => $txt('complemento'),
        'nombres'     => $txt('nombre'),
        'paterno'     => $txt('paterno'),
        'materno'     => $txt('materno'),
        'fecha_nac'   => $fn,
        'sexo'        => (isset($src['idgenero']) && (int)$src['idgenero'] === 1) ? 'F' : ((isset($src['idgenero']) && (int)$src['idgenero'] === 2) ? 'M' : ''),
    );
}

function pd_mayus_simple($t)
{
    $t = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string)$t)), 'UTF-8');
    return strtr($t, array('Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U'));
}

/** ¿El paciente registrado coincide con la huella? CI + fecha de nacimiento (CI 0: nombres, apellidos y fecha). */
function pd_huella_coincide(array $huella, array $paciente)
{
    $fn = (string)$paciente['fecha_nac'];
    if ($huella['fecha_nac'] === '' || $huella['fecha_nac'] !== $fn) {
        return false;
    }
    if ((int)$huella['ci'] > 0) {
        return (int)$huella['ci'] === (int)$paciente['ci'];
    }
    return (int)$paciente['ci'] === 0
        && pd_mayus_simple($huella['nombres']) === pd_mayus_simple($paciente['nombre'])
        && pd_mayus_simple($huella['paterno']) === pd_mayus_simple($paciente['paterno'])
        && pd_mayus_simple($huella['materno']) === pd_mayus_simple($paciente['materno']);
}

/** Pendientes de un formulario (de la sesión), sin los vencidos. */
function pd_pendientes($form)
{
    $lista = isset($_SESSION['pd_pendientes'][$form]) && is_array($_SESSION['pd_pendientes'][$form]) ? $_SESSION['pd_pendientes'][$form] : array();
    foreach ($lista as $tipo => $p) {
        if (!isset($p['creado']) || (time() - $p['creado']) > PD_PENDIENTE_TTL || !is_file(pd_carpeta_pendientes() . DIRECTORY_SEPARATOR . $p['archivo'])) {
            unset($lista[$tipo]);
        }
    }
    return $lista;
}

/** Quita un pendiente (archivo y sesión). */
function pd_pendiente_quitar($form, $tipo)
{
    if (isset($_SESSION['pd_pendientes'][$form][$tipo])) {
        $a = $_SESSION['pd_pendientes'][$form][$tipo]['archivo'];
        if (preg_match('/^PEND_[a-f0-9]{16}_(CI|SEGURO)_\d{14}_[a-f0-9]{8}\.pdf$/', $a)) {
            @unlink(pd_carpeta_pendientes() . DIRECTORY_SEPARATOR . $a);
        }
        unset($_SESSION['pd_pendientes'][$form][$tipo]);
        if (empty($_SESSION['pd_pendientes'][$form])) {
            unset($_SESSION['pd_pendientes'][$form]);
        }
    }
}

/** Borra los archivos pendientes con más de PD_PENDIENTE_TTL (de cualquier usuario: nadie los usó) y limpia la sesión. */
function pd_limpiar_pendientes()
{
    $dir = pd_carpeta_pendientes();
    if (is_dir($dir)) {
        foreach ((array)glob($dir . DIRECTORY_SEPARATOR . 'PEND_*.pdf') as $f) {
            if (is_file($f) && (time() - filemtime($f)) > PD_PENDIENTE_TTL) {
                @unlink($f);
            }
        }
    }
    if (isset($_SESSION['pd_pendientes']) && is_array($_SESSION['pd_pendientes'])) {
        foreach (array_keys($_SESSION['pd_pendientes']) as $form) {
            $vigentes = pd_pendientes($form);
            if ($vigentes) {
                $_SESSION['pd_pendientes'][$form] = $vigentes;
            } else {
                unset($_SESSION['pd_pendientes'][$form]);
            }
        }
    }
}

/**
 * Botones del formulario NCF (plantilla oculta): el JS los copia a la tarjeta "INFORMACIÓN DE FILIACIÓN"
 * del formulario cargado y los activa recién cuando la cédula está resuelta.
 */
function pd_botones_pendiente()
{
    if (empty($_SESSION['idusuario_ss'])) {
        return '';
    }
    $form  = bin2hex(random_bytes(8));
    $token = pd_token_pendiente_crear($form, (int)$_SESSION['idusuario_ss']);
    $iconos = array('CI' => 'fa-id-card', 'SEGURO' => 'fa-file-medical');
    $html = pd_recursos() . '<span class="pd-docs pd-plantilla-ncf" hidden data-pd-tp="' . pd_h($token) . '" data-pd-form="' . $form . '" data-pd-editar="1">';
    foreach (pd_tipos() as $tipo => $nombre) {
        $html .= '<button type="button" class="pd-btn pd-no" data-pd-tipo="' . $tipo . '" disabled title="Escriba primero el CI del paciente">'
               . '<i class="fas ' . $iconos[$tipo] . '"></i> ' . $tipo . '</button>';
    }
    return $html . '</span>';
}

/** Nombre del archivo al descargar: CI_2430631_AGUILAR_MARIN_20261120.pdf */
function pd_nombre_descarga(array $paciente, array $doc)
{
    $partes = array($doc['tipo'] === 'CI' ? 'CI' : ($doc['subtipo_seguro'] ? $doc['subtipo_seguro'] : 'SEGURO'));
    if ((int)$paciente['ci'] > 0) {
        $partes[] = (int)$paciente['ci'];
    }
    foreach (array($paciente['paterno'], $paciente['materno']) as $p) {
        $p = strtoupper(preg_replace('/[^A-Za-z]+/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$p)));
        if ($p !== '') {
            $partes[] = $p;
        }
    }
    $partes[] = date('Ymd', strtotime($doc['fecha_registro']));
    return implode('_', $partes) . '.pdf';
}
