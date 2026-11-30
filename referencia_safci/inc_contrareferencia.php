<?php
/**
 * Funciones compartidas del flujo de CONTRARREFERENCIA
 * (valida_contrareferencia_hc -> formulario_contrareferencia_hc -> guarda_contrareferencia -> mensaje_contrareferencia_hc)
 *
 * - Consultas preparadas sin depender de mysqlnd (no usa get_result).
 * - Token por caso: permite tener varias contrarreferencias abiertas en pestañas
 *   sin que una pise a la otra (antes todo dependía de una sola variable de sesión).
 */

if (!defined('CR_MAX_TOKENS')) {
    define('CR_MAX_TOKENS', 30);       // casos abiertos simultáneos que se recuerdan por usuario
    define('CR_TOKEN_TTL', 43200);     // 12 horas de vigencia de un formulario abierto
    define('CR_MAX_ADJUNTO_MB', 10);   // tamaño máximo TOTAL de los adjuntos (PDF unificado), en MB
}

/** Escapa un valor para mostrarlo en HTML (evita inyección de código en la página). */
function cr_h($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/** Ejecuta una consulta preparada y devuelve el statement ya ejecutado. */
function cr_stmt($link, $sql, $types = '', $params = array())
{
    $st = mysqli_prepare($link, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }
    mysqli_stmt_execute($st);
    return $st;
}

/** Devuelve la primera fila (array asociativo) o null. */
function cr_fila($link, $sql, $types = '', $params = array())
{
    $st   = cr_stmt($link, $sql, $types, $params);
    $meta = mysqli_stmt_result_metadata($st);
    $fila = array();
    $refs = array();
    while ($campo = mysqli_fetch_field($meta)) {
        $fila[$campo->name] = null;
        $refs[] = &$fila[$campo->name];
    }
    mysqli_stmt_bind_result($st, ...$refs);
    $ok = mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
    if (!$ok) {
        return null;
    }
    $copia = array();
    foreach ($fila as $k => $v) {
        $copia[$k] = $v;
    }
    return $copia;
}

/** Ejecuta INSERT/UPDATE/DELETE y devuelve las filas afectadas. */
function cr_ejecutar($link, $sql, $types = '', $params = array())
{
    $st = cr_stmt($link, $sql, $types, $params);
    $n  = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    return $n;
}

/** Establecimiento de trabajo del usuario (mismo criterio que admitidos_referencia.php). */
function cr_eess_usuario($link, $idusuario)
{
    $f = cr_fila($link, "SELECT idestablecimiento_salud FROM dato_laboral WHERE idusuario = ? ORDER BY iddato_laboral DESC LIMIT 1", 'i', array((int)$idusuario));
    return $f ? (int)$f['idestablecimiento_salud'] : 0;
}

/** Registra un caso abierto y devuelve su token. */
function cr_token_crear(array $contexto)
{
    if (!isset($_SESSION['contraref_tokens']) || !is_array($_SESSION['contraref_tokens'])) {
        $_SESSION['contraref_tokens'] = array();
    }
    $ahora = time();
    foreach ($_SESSION['contraref_tokens'] as $t => $c) {
        if (!isset($c['creado']) || ($ahora - $c['creado']) > CR_TOKEN_TTL) {
            unset($_SESSION['contraref_tokens'][$t]);
        }
    }
    while (count($_SESSION['contraref_tokens']) >= CR_MAX_TOKENS) {
        array_shift($_SESSION['contraref_tokens']);
    }
    $token = bin2hex(random_bytes(16));
    $contexto['creado'] = $ahora;
    $_SESSION['contraref_tokens'][$token] = $contexto;
    return $token;
}

/** Devuelve el contexto de un token válido o null. */
function cr_token_leer($token)
{
    $token = is_string($token) ? $token : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    if (empty($_SESSION['contraref_tokens'][$token])) {
        return null;
    }
    $c = $_SESSION['contraref_tokens'][$token];
    if (!isset($c['creado']) || (time() - $c['creado']) > CR_TOKEN_TTL) {
        unset($_SESSION['contraref_tokens'][$token]);
        return null;
    }
    return $c;
}

function cr_token_cerrar($token)
{
    if (is_string($token) && isset($_SESSION['contraref_tokens'][$token])) {
        unset($_SESSION['contraref_tokens'][$token]);
    }
}

/** Convierte "8M", "2G", "512K" a bytes. */
function cr_ini_bytes($valor)
{
    $valor = trim((string)$valor);
    if ($valor === '') {
        return 0;
    }
    $num  = (float)$valor;
    $unit = strtolower(substr($valor, -1));
    switch ($unit) {
        case 'g': $num *= 1024;
        // no break
        case 'm': $num *= 1024;
        // no break
        case 'k': $num *= 1024;
    }
    return (int)$num;
}

/** Tamaño máximo que el servidor acepta en un envío con adjunto (bytes). */
function cr_limite_envio()
{
    $post   = cr_ini_bytes(ini_get('post_max_size'));
    $upload = cr_ini_bytes(ini_get('upload_max_filesize'));
    $limites = array_filter(array($post, $upload), function ($v) { return $v > 0; });
    return $limites ? min($limites) : 0;
}

/**
 * Tamaño máximo permitido para el PDF de adjuntos (bytes):
 * el menor entre el límite de la aplicación (CR_MAX_ADJUNTO_MB) y el 90 % del límite del servidor
 * (el 10 % restante queda para los demás campos del formulario).
 */
function cr_limite_adjunto()
{
    $app      = CR_MAX_ADJUNTO_MB * 1048576;
    $servidor = cr_limite_envio();
    return $servidor > 0 ? (int)min($app, $servidor * 0.9) : $app;
}

/** El mismo límite en MB, para mostrarlo en mensajes. */
function cr_limite_adjunto_mb()
{
    return round(cr_limite_adjunto() / 1048576, 1);
}

/* =========================================================================
 * LECTURA Y VALIDACIÓN DEL FORMULARIO D7-a (compartida por crear y editar)
 * guarda_contrareferencia.php y guarda_edicion_contrarreferencia.php usan exactamente las mismas reglas.
 * ========================================================================= */

function cr_txt($clave)
{
    return isset($_POST[$clave]) ? mb_strtoupper(trim((string)$_POST[$clave]), 'UTF-8') : '';
}
function cr_num($clave)
{
    if (!isset($_POST[$clave])) {
        return null;
    }
    $v = str_replace(',', '.', trim((string)$_POST[$clave]));
    return ($v !== '' && is_numeric($v)) ? $v : null;
}

/**
 * Lee y valida los campos de la contrarreferencia enviados por POST.
 * Ante cualquier error muestra el aviso (cr_aviso) y termina. Devuelve los valores con los mismos nombres
 * de variable que usa guarda_contrareferencia.php.
 */
function cr_leer_formulario($link, $msg_atras, $con_adjunto = true, $idreferencia_hc = 0)
{
    $MSG_ATRAS = $msg_atras;
    $idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;

    $dias_internacion_ref = cr_num('dias_internacion_ref');
    $dias_internacion_ref = ($dias_internacion_ref === null) ? '0' : (string)max(0, (int)$dias_internacion_ref);

    // Signos vitales (vacío = NULL)
    $talla              = cr_num('talla');
    $peso               = cr_num('peso');
    $temperatura        = cr_num('temperatura');
    $frec_cardiaca      = cr_num('frec_cardiaca');
    $frec_respiratoria  = cr_num('frec_respiratoria');
    $presion_arterial   = cr_num('presion_arterial');
    $presion_arterial_d = cr_num('presion_arterial_d');
    $saturacion         = cr_num('saturacion');

    // Textos
    $evolucion_complicacion          = cr_txt('evolucion_complicacion');
    $examenes_complementarios_egreso = cr_txt('examenes_complementarios_egreso');
    $otros_examenes                  = cr_txt('otros_examenes');
    $tratamientos_realizados         = cr_txt('tratamientos_realizados');
    $recomendaciones_paciente        = cr_txt('recomendaciones_paciente');
    $otros_anexos                    = cr_txt('otros_anexos');
    $observaciones_recomendaciones   = cr_txt('observaciones_recomendaciones');
    $contacto_contraref              = cr_txt('contacto_contraref');
    $nombre_acompanante_cref         = cr_txt('nombre_acompanante_cref');
    $tel_establecimiento_cref        = isset($_POST['tel_establecimiento_cref']) ? trim((string)$_POST['tel_establecimiento_cref']) : '';
    $contacto_eess_cref              = (isset($_POST['contacto_eess_cref']) && $_POST['contacto_eess_cref'] === 'SI') ? 'SI' : 'NO';

    // Telesalud (IDs del catálogo; sin marcar = NO)
    $por_telesalud = (isset($_POST['por_telesalud']) && $_POST['por_telesalud'] === 'SI') ? 'SI' : 'NO';
    if ($por_telesalud === 'SI') {
        $idtiempo_ts              = isset($_POST['idtiempo_ts']) ? (int)$_POST['idtiempo_ts'] : 0;
        $idtipo_teleinterconsulta = isset($_POST['idtipo_teleinterconsulta']) ? (int)$_POST['idtipo_teleinterconsulta'] : 0;
        $atencion_sitio           = isset($_POST['atencion_sitio']) ? (string)$_POST['atencion_sitio'] : '';

        $ok_tiempo = $idtiempo_ts > 0 && cr_fila($link, "SELECT idtiempo_ts FROM tiempo_ts WHERE idtiempo_ts = ?", 'i', array($idtiempo_ts));
        $ok_tipo   = $idtipo_teleinterconsulta > 1 && cr_fila($link, "SELECT idtipo_teleinterconsulta FROM tipo_teleinterconsulta WHERE idtipo_teleinterconsulta = ?", 'i', array($idtipo_teleinterconsulta));
        $ok_sitio  = in_array($atencion_sitio, array('SI', 'NO'), true);

        if (!$ok_tiempo || !$ok_tipo || !$ok_sitio) {
            cr_aviso("Marcó POR TELESALUD pero falta TIEMPO, ATENCIÓN EN SITIO o TIPO DE TELEINTERCONSULTA.\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
    } else {
        // No es por Telesalud: tipo = 1 (NINGUNO, igual que guarda_referencia.php); tiempo y sitio vacíos
        $idtiempo_ts              = null;
        $atencion_sitio           = null;
        $idtipo_teleinterconsulta = 1;
    }

    // Diagnósticos de egreso: el 1 es obligatorio; 2 y 3 opcionales, pero si tienen texto deben tener CIE-10.
    $diagnosticos = (isset($_POST['diagnostico_egreso']) && is_array($_POST['diagnostico_egreso'])) ? $_POST['diagnostico_egreso'] : array();
    $patologias   = (isset($_POST['idpatologia']) && is_array($_POST['idpatologia'])) ? $_POST['idpatologia'] : array();

    $claves = array_unique(array_merge(array_keys($diagnosticos), array_keys($patologias)));
    $claves = array_filter($claves, function ($k) { return is_numeric($k) && (int)$k >= 0; });
    sort($claves);

    $filas_dx = array();
    foreach ($claves as $clave) {
        $clave  = (int)$clave;
        $texto  = isset($diagnosticos[$clave]) ? mb_strtoupper(trim((string)$diagnosticos[$clave]), 'UTF-8') : '';
        $id_pat = isset($patologias[$clave]) ? (int)$patologias[$clave] : 0;

        if ($texto === '' && $id_pat <= 0) {
            continue; // fila vacía (permitido en 2 y 3)
        }
        if ($id_pat <= 0) {
            if ($clave === 0) {
                continue; // se reporta abajo como falta del diagnóstico principal
            }
            cr_aviso("El diagnóstico " . ($clave + 1) . " tiene texto pero no tiene CIE-10 seleccionado.\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        if (!cr_fila($link, "SELECT idpatologia FROM patologia WHERE idpatologia = ?", 'i', array($id_pat))) {
            cr_aviso("El CIE-10 del diagnóstico " . ($clave + 1) . " no es válido.\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        $filas_dx[$clave] = array('texto' => $texto, 'id' => $id_pat);
    }

    if (!isset($filas_dx[0])) {
        cr_aviso("Falta el diagnóstico CIE-10 principal (diagnóstico 1).\nLa contrarreferencia NO se registró.$MSG_ATRAS");
    }

    // Adjunto: se valida ANTES de guardar (se mueve al final, si todo salió bien)
    $adjunto = null;
    if ($con_adjunto && isset($_FILES['archivo_contrareferencia_pdf']) && $_FILES['archivo_contrareferencia_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['archivo_contrareferencia_pdf'];
        $limite_mb = cr_limite_adjunto_mb();
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            cr_aviso("Los archivos adjuntos superan el tamaño máximo permitido ($limite_mb MB).\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            error_log("[contrarreferencia] error de subida " . $f['error'] . " ref=$idreferencia_hc usuario=$idusuario_ss");
            cr_aviso("El archivo adjunto no llegó completo (posible corte de conexión).\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        if ((int)$f['size'] > cr_limite_adjunto()) {
            cr_aviso("Los archivos adjuntos suman " . round($f['size'] / 1048576, 1) . " MB y el máximo permitido es $limite_mb MB.\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            cr_aviso("El archivo adjunto no es un PDF válido.\nLa contrarreferencia NO se registró.$MSG_ATRAS");
        }
        $adjunto = $f['tmp_name'];
    }

    return compact(
        'dias_internacion_ref', 'talla', 'peso', 'temperatura', 'frec_cardiaca', 'frec_respiratoria', 'presion_arterial',
        'presion_arterial_d', 'saturacion', 'evolucion_complicacion', 'examenes_complementarios_egreso', 'otros_examenes',
        'tratamientos_realizados', 'recomendaciones_paciente', 'otros_anexos', 'observaciones_recomendaciones',
        'contacto_contraref', 'nombre_acompanante_cref', 'tel_establecimiento_cref', 'contacto_eess_cref',
        'por_telesalud', 'idtiempo_ts', 'idtipo_teleinterconsulta', 'atencion_sitio', 'filas_dx', 'adjunto'
    );
}

/** Columnas de referencia_hc que forman la contrarreferencia (editables). */
function cr_campos_editables()
{
    return array(
        'dias_internacion_ref', 'evolucion_complicacion', 'examenes_complementarios_egreso', 'otros_examenes',
        'tratamientos_realizados', 'recomendaciones_paciente', 'otros_anexos', 'observaciones_recomendaciones',
        'contacto_eess_cref', 'por_telesalud', 'idtiempo_ts', 'atencion_sitio', 'idtipo_teleinterconsulta',
        'contacto_contraref', 'nombre_acompanante_cref', 'tel_establecimiento_cref',
    );
}

/** Campos de signo_vital_psafci que guarda la contrarreferencia (signos de alta). */
function cr_campos_signos()
{
    return array('talla', 'peso', 'temperatura', 'frec_cardiaca', 'frec_respiratoria', 'presion_arterial', 'presion_arterial_d', 'saturacion', 'imc');
}

/** Valores guardados de la contrarreferencia (para el formulario en modo edición y para comparar al guardar). */
function cr_valores_guardados($link, $idreferencia_hc)
{
    $r = cr_fila($link, "SELECT * FROM referencia_hc WHERE idreferencia_hc = ?", 'i', array((int)$idreferencia_hc));
    if (!$r) {
        return null;
    }
    $r['signos'] = cr_fila($link,
        "SELECT idsigno_vital_psafci, " . implode(', ', cr_campos_signos()) . "
           FROM signo_vital_psafci
          WHERE idnombre = ? AND idatencion_psafci <=> ?
            AND ((idreferencia_hc = ? AND origen_ref = 'CREF') OR idreferencia_hc IS NULL)
          ORDER BY (idreferencia_hc IS NOT NULL) DESC, idsigno_vital_psafci DESC LIMIT 1",
        'iii', array((int)$r['idnombre'], $r['idatencion_psafci'] === null ? null : (int)$r['idatencion_psafci'], (int)$idreferencia_hc));

    $r['diagnosticos'] = array();
    $st = cr_stmt($link,
        "SELECT de.diagnostico_egreso, de.idpatologia, pa.patologia, pa.cie
           FROM diagnostico_egreso de LEFT JOIN patologia pa ON pa.idpatologia = de.idpatologia
          WHERE de.idreferencia_hc = ? ORDER BY de.iddiagnostico_egreso", 'i', array((int)$idreferencia_hc));
    mysqli_stmt_bind_result($st, $t, $idp, $pat, $cie);
    while (mysqli_stmt_fetch($st)) {
        $r['diagnosticos'][] = array('texto' => (string)$t, 'id' => (int)$idp, 'patologia' => (string)$pat, 'cie' => (string)$cie);
    }
    mysqli_stmt_close($st);
    return $r;
}

/** Muestra la página de aviso (mismo diseño que tenía guarda_contrareferencia) y termina. */
function cr_aviso($mensaje, $titulo = 'Aviso del Sistema')
{
    if (defined('CREF_MODO_EDICION')) {
        // Mismas validaciones al editar: el mensaje habla de los cambios, no del registro
        $mensaje = str_replace(array('La contrarreferencia NO se registró', 'no se guardó ningún cambio'),
                               array('Los cambios NO se guardaron', 'no se guardó ningún cambio'), $mensaje);
    }
    $mensaje = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    $titulo  = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Aviso del Sistema</title>
        <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    </head>
    <body class="bg-gradient-light d-flex align-items-center justify-content-center" style="height: 100vh;">
        <div class="container text-center">
            <div class="card shadow mb-4 mx-auto" style="max-width: 560px;">
                <div class="card-body py-4 text-left">
                    <a href="../referencia_safci/admitidos_referencia.php" style="text-decoration: none;">
                        <h6 class="text-info"><- VOLVER A LA BANDEJA DE ADMITIDOS</h6>
                    </a>
                    <hr>
                    <div class="text-center py-3">
                        <h4 class="text-danger font-weight-bold mb-4"><?php echo $titulo; ?></h4>
                        <p class="text-gray-800 mb-0" style="font-size: 1.1rem;"><?php echo nl2br($mensaje); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
