<?php
/**
 * Funciones del flujo de REFERENCIA
 * (formulario_referencia_ps.php -> guarda_referencia.php -> mensaje_referencia_hc.php)
 *
 * - Reutiliza las funciones generales de inc_contrareferencia.php: consultas preparadas (cr_fila, cr_ejecutar),
 *   escape HTML (cr_h) y límite de adjuntos (cr_limite_adjunto, 10 MB).
 * - Token firmado por formulario: el paciente y la atención quedan fijados al ABRIR el formulario.
 *   Así otra pestaña (u otro paciente abierto después) no puede cambiar a quién se le registra la referencia.
 *   El token viaja en el formulario y está firmado: si la sesión se cierra, el médico puede volver a ingresar
 *   con el MISMO usuario y guardar sin perder lo escrito.
 */

include_once(__DIR__ . "/inc_contrareferencia.php");
include_once(dirname(__DIR__) . "/comun/inc_cie10.php");

if (!defined('REF_TOKEN_TTL')) {
    define('REF_TOKEN_TTL', 86400);   // 24 horas de vigencia de un formulario abierto
    define('REF_CLAVE_FIRMA', '6e7f0be0edf2a2bb7db1baafbe542e8366a2bade92706f861f68cbd82694cbc2');
    define('REF_MAX_USADOS', 50);     // tokens ya enviados que se recuerdan en la sesión (evita doble registro)
}

/**
 * Edad en años cumplidos (mismo cálculo que se usaba antes en el formulario y en el guardado).
 * Si la fecha de nacimiento falta o no es válida, devuelve $respaldo.
 */
function ref_edad($fecha_nac, $respaldo = 0)
{
    $t = $fecha_nac ? strtotime((string)$fecha_nac) : false;
    if ($t === false || (int)date("Y", $t) < 1900) {
        return (int)$respaldo;
    }
    $ano    = (int)date("Y");
    $mes    = (int)date("m");
    $dia    = (int)date("d");
    $anonaz = (int)date("Y", $t);
    $mesnaz = (int)date("m", $t);
    $dianaz = (int)date("d", $t);
    if (($mesnaz == $mes && $dianaz > $dia) || $mesnaz > $mes) {
        $ano--;
    }
    return max(0, $ano - $anonaz);
}

/** Datos del paciente que usa la referencia (o null si no existe). */
function ref_paciente($link, $idnombre)
{
    return cr_fila($link,
        "SELECT idnombre, nombre, paterno, materno, ci, fecha_nac, idnacionalidad, idgenero FROM nombre WHERE idnombre = ?",
        'i', array((int)$idnombre));
}

/** Crea el token firmado del formulario: paciente.atención.usuario.edad.creado.firma */
function ref_token_crear($idnombre, $idatencion, $idusuario, $edad)
{
    $datos = sprintf('%d.%d.%d.%d.%d', (int)$idnombre, (int)$idatencion, (int)$idusuario, (int)$edad, time());
    return $datos . '.' . hash_hmac('sha256', $datos, REF_CLAVE_FIRMA);
}

/** Valida el token (firma y vigencia). Devuelve sus datos o null. */
function ref_token_leer($token)
{
    $token = is_string($token) ? trim($token) : '';
    if (!preg_match('/^(\d+)\.(\d+)\.(\d+)\.(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m)) {
        return null;
    }
    $datos = $m[1] . '.' . $m[2] . '.' . $m[3] . '.' . $m[4] . '.' . $m[5];
    if (!hash_equals(hash_hmac('sha256', $datos, REF_CLAVE_FIRMA), $m[6])) {
        return null;
    }
    $creado = (int)$m[5];
    if ($creado > time() + 300 || (time() - $creado) > REF_TOKEN_TTL) {
        return null;
    }
    return array(
        'idnombre'   => (int)$m[1],
        'idatencion' => (int)$m[2],
        'idusuario'  => (int)$m[3],
        'edad'       => (int)$m[4],
        'creado'     => $creado,
        'firma'      => $m[6],
    );
}

/** Referencia ya registrada con este token (en esta sesión), o 0. */
function ref_token_usado($ctx)
{
    $f = $ctx['firma'];
    return isset($_SESSION['ref_tokens_usados'][$f]) ? (int)$_SESSION['ref_tokens_usados'][$f] : 0;
}

/** Marca el token como enviado (un formulario registra una sola referencia). */
function ref_token_marcar_usado($ctx, $idreferencia_hc)
{
    if (!isset($_SESSION['ref_tokens_usados']) || !is_array($_SESSION['ref_tokens_usados'])) {
        $_SESSION['ref_tokens_usados'] = array();
    }
    $_SESSION['ref_tokens_usados'][$ctx['firma']] = (int)$idreferencia_hc;
    while (count($_SESSION['ref_tokens_usados']) > REF_MAX_USADOS) {
        array_shift($_SESSION['ref_tokens_usados']);
    }
}

/* =========================================================================
 * LECTURA Y VALIDACIÓN DEL FORMULARIO D7 (compartida por crear y editar)
 * guarda_referencia.php y guarda_edicion_referencia.php usan exactamente las mismas reglas.
 * Un campo nuevo del formulario se agrega aquí una sola vez.
 * ========================================================================= */

function ref_txt($clave)
{
    return isset($_POST[$clave]) ? mb_strtoupper(trim((string)$_POST[$clave]), 'UTF-8') : '';
}
function ref_num($clave)
{
    if (!isset($_POST[$clave])) {
        return '';
    }
    $v = str_replace(',', '.', trim((string)$_POST[$clave]));
    return ($v !== '' && is_numeric($v)) ? $v : '';
}
function ref_id($clave, $defecto = 0)
{
    return (isset($_POST[$clave]) && (int)$_POST[$clave] > 0) ? (int)$_POST[$clave] : (int)$defecto;
}

/**
 * Lee y valida los campos del formulario D7 enviado por POST.
 *   $idgenero, $edad_cie: sexo y edad del paciente para validar los CIE-10 (misma edad con la que se abrió el formulario).
 *   $msg_atras: texto que se agrega a cada aviso para volver al formulario.
 *   $con_adjunto: true = valida el PDF de adjuntos (archivo_referencia_pdf) si se envió.
 * Ante cualquier error muestra el aviso (ref_aviso) y termina. Si todo está bien devuelve los valores
 * con los mismos nombres de variable que usa guarda_referencia.php.
 */
function ref_leer_formulario($link, $idgenero, $edad_cie, $msg_atras, $con_adjunto = true)
{
    $MSG_ATRAS = $msg_atras;
    $idusuario_ss = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;

    $discapacidad = isset($_POST['discapacidad']) ? (string)$_POST['discapacidad'] : '';
    if ($discapacidad !== 'SI' && $discapacidad !== 'NO') {
        ref_aviso("Falta indicar si es PERSONA CON DISCAPACIDAD. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    // Textos cortos recortados al tamaño de su columna (evita error si el servidor de base de datos es estricto)
    $nombre_acompanante  = isset($_POST['nombre_acompanante']) ? mb_substr(trim((string)$_POST['nombre_acompanante']), 0, 100, 'UTF-8') : '';
    $idparentesco_acomp  = ref_id('idparentesco_acomp');
    $idparentesco_acomp  = $idparentesco_acomp > 0 ? $idparentesco_acomp : null;
    $celular_acompanante = isset($_POST['celular_acompanante']) ? substr(preg_replace('/[^0-9]/', '', (string)$_POST['celular_acompanante']), 0, 45) : '';
    $tel_establecimiento = isset($_POST['tel_establecimiento']) ? substr(preg_replace('/[^0-9]/', '', (string)$_POST['tel_establecimiento']), 0, 45) : '';

    // Signos vitales
    $talla              = ref_num('talla');
    $peso               = ref_num('peso');
    $temperatura        = ref_num('temperatura');
    $frec_cardiaca      = ref_num('frec_cardiaca');
    $frec_respiratoria  = ref_num('frec_respiratoria');
    $presion_arterial   = ref_num('presion_arterial');
    $presion_arterial_d = ref_num('presion_arterial_d');
    $saturacion         = ref_num('saturacion');
    $glascow            = ref_num('glascow');

    // Alergia: si el campo de descripción estaba bloqueado (NO), se guarda NINGUNA (igual que antes)
    $alergia             = (isset($_POST['alergia']) && $_POST['alergia'] === 'SI') ? 'SI' : 'NO';
    $descripcion_alergia = isset($_POST['descripcion_alergia']) ? ref_txt('descripcion_alergia') : 'NINGUNA';
    if ($alergia === 'SI' && $descripcion_alergia === '') {
        ref_aviso("Marcó ALERGIAS = SI pero falta la descripción de la alergia. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    $datos_perinatales = isset($_POST['datos_perinatales']) ? $_POST['datos_perinatales'] : 'NO';

    $estuvo_internado = (isset($_POST['estuvo_internado']) && $_POST['estuvo_internado'] === 'SI') ? 'SI' : 'NO';
    $dias_internacion = isset($_POST['dias_internacion']) ? substr(preg_replace('/[^0-9]/', '', (string)$_POST['dias_internacion']), 0, 5) : '0';
    if ($estuvo_internado === 'SI' && (int)$dias_internacion < 1) {
        ref_aviso("Marcó ESTUVO INTERNADO = SI pero faltan los días de internación. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    $resumen_anamnesis        = ref_txt('resumen_anamnesis');
    $especificacion_hallazgos = ref_txt('especificacion_hallazgos');
    $tratamiento_ref          = ref_txt('tratamiento_ref');
    $observaciones_ref        = ref_txt('observaciones_ref');

    $idconsentimiento          = ref_id('idconsentimiento', 1);
    $idmotivo_referencia       = ref_id('idmotivo_referencia', 5);
    $idestablecimiento_salud_r = ref_id('idestablecimiento_salud_r', 0);
    $idespecialidad_medica     = ref_id('idespecialidad_medica', 46);

    if ($idestablecimiento_salud_r <= 0 || !cr_fila($link, "SELECT idestablecimiento_salud FROM establecimiento_salud WHERE idestablecimiento_salud = ?", 'i', array($idestablecimiento_salud_r))) {
        ref_aviso("Falta seleccionar el ESTABLECIMIENTO RECEPTOR de la lista. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    // Exámenes complementarios marcados
    $examenes = array();
    if (isset($_POST['idexamen_complementario']) && is_array($_POST['idexamen_complementario'])) {
        foreach ($_POST['idexamen_complementario'] as $v) {
            $v = (int)$v;
            if ($v > 0 && !in_array($v, $examenes, true)
                && cr_fila($link, "SELECT idexamen_complementario FROM examen_complementario WHERE idexamen_complementario = ?", 'i', array($v))) {
                $examenes[] = $v;
            }
        }
    }

    // Discapacidad
    $idtipo_discapacidad  = ref_id('idtipo_discapacidad');
    $idnivel_discapacidad = ref_id('idnivel_discapacidad');
    if ($discapacidad === 'SI' && (
            !cr_fila($link, "SELECT idtipo_discapacidad_cf FROM tipo_discapacidad_cf WHERE idtipo_discapacidad_cf = ?", 'i', array($idtipo_discapacidad)) ||
            !cr_fila($link, "SELECT idnivel_discapacidad_cf FROM nivel_discapacidad_cf WHERE idnivel_discapacidad_cf = ?", 'i', array($idnivel_discapacidad)))) {
        ref_aviso("Marcó PERSONA CON DISCAPACIDAD = SI pero falta el tipo o el nivel de discapacidad. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    // Diagnósticos presuntivos: el 1 es obligatorio; 2 y 3 opcionales, pero si tienen texto deben tener CIE-10.
    // El CIE-10 debe corresponder al sexo y edad del paciente (comun/inc_cie10.php).
    $diagnosticos = (isset($_POST['diagnostico_presuntivo']) && is_array($_POST['diagnostico_presuntivo'])) ? $_POST['diagnostico_presuntivo'] : array();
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
            ref_aviso("El diagnóstico " . ($clave + 1) . " tiene texto pero no tiene CIE-10 seleccionado de la lista.\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        $pat = cr_fila($link, "SELECT idpatologia, patologia, cie FROM patologia WHERE idpatologia = ?", 'i', array($id_pat));
        if (!$pat) {
            ref_aviso("El CIE-10 del diagnóstico " . ($clave + 1) . " no es válido.\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        $motivo = cie10_motivo_restriccion($pat['cie'], $idgenero, $edad_cie);
        if ($motivo !== '') {
            ref_aviso("El diagnóstico " . ($clave + 1) . " (" . $pat['patologia'] . " - " . $pat['cie'] . ") no corresponde a este paciente.\n"
                    . $motivo . "\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        $filas_dx[$clave] = array('texto' => $texto, 'id' => $id_pat);
    }

    if (!isset($filas_dx[0])) {
        ref_aviso("Falta el CIE-10 del diagnóstico principal (diagnóstico 1).\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
    }

    // Adjunto: se valida ANTES de guardar (se mueve al final, si todo salió bien)
    $adjunto = null;
    if ($con_adjunto && isset($_FILES['archivo_referencia_pdf']) && $_FILES['archivo_referencia_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['archivo_referencia_pdf'];
        $limite_mb = cr_limite_adjunto_mb();
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            ref_aviso("Los archivos adjuntos superan el tamaño máximo permitido ($limite_mb MB).\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            error_log("[referencia] error de subida " . $f['error'] . " usuario=$idusuario_ss");
            ref_aviso("El archivo adjunto no llegó completo (posible corte de conexión).\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        if ((int)$f['size'] > cr_limite_adjunto()) {
            ref_aviso("Los archivos adjuntos suman " . round($f['size'] / 1048576, 1) . " MB y el máximo permitido es $limite_mb MB.\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            ref_aviso("El archivo adjunto no es un PDF válido.\nLa referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
        }
        $adjunto = $f['tmp_name'];
    }

    return compact(
        'discapacidad', 'nombre_acompanante', 'idparentesco_acomp', 'celular_acompanante', 'tel_establecimiento',
        'talla', 'peso', 'temperatura', 'frec_cardiaca', 'frec_respiratoria', 'presion_arterial', 'presion_arterial_d',
        'saturacion', 'glascow', 'alergia', 'descripcion_alergia', 'datos_perinatales', 'estuvo_internado', 'dias_internacion',
        'resumen_anamnesis', 'especificacion_hallazgos', 'tratamiento_ref', 'observaciones_ref',
        'idconsentimiento', 'idmotivo_referencia', 'idestablecimiento_salud_r', 'idespecialidad_medica',
        'examenes', 'idtipo_discapacidad', 'idnivel_discapacidad', 'filas_dx', 'adjunto'
    );
}

/** Columnas de referencia_hc que se pueden editar (en el mismo orden en que se muestran en el historial). */
function ref_campos_editables()
{
    return array(
        'idestablecimiento_receptor', 'idespecialidad_medica', 'idmotivo_referencia',
        'discapacidad', 'nombre_acompanante', 'idparentesco_acomp', 'celular_acompanante', 'tel_establecimiento',
        'estuvo_internado', 'dias_internacion', 'resumen_anamnesis', 'especificacion_hallazgos',
        'tratamiento_ref', 'observaciones_ref', 'idconsentimiento',
    );
}

/** Campos de signo_vital_psafci que guarda la referencia. */
function ref_campos_signos()
{
    return array('talla', 'peso', 'temperatura', 'frec_cardiaca', 'frec_respiratoria', 'presion_arterial', 'presion_arterial_d',
                 'saturacion', 'glascow', 'alergia', 'descripcion_alergia', 'imc');
}

/**
 * Valores guardados de una referencia, con los nombres de las columnas: los usa el formulario en modo edición
 * (para mostrarlo lleno) y el guardado de la edición (para comparar antes/después).
 * Listas: 'examenes' (ids ordenados), 'diagnosticos' (texto, idpatologia, patologia, cie), 'idtipo_discapacidad', 'idnivel_discapacidad'.
 */
function ref_valores_guardados($link, $idreferencia_hc)
{
    $r = cr_fila($link,
        "SELECT r.*, er.establecimiento_salud AS receptor_nombre, ne.nivel_establecimiento AS receptor_nivel, te.tipo_establecimiento AS receptor_tipo
           FROM referencia_hc r
      LEFT JOIN establecimiento_salud er ON er.idestablecimiento_salud = r.idestablecimiento_receptor
      LEFT JOIN nivel_establecimiento ne ON ne.idnivel_establecimiento = er.idnivel_establecimiento
      LEFT JOIN tipo_establecimiento te  ON te.idtipo_establecimiento = er.idtipo_establecimiento
          WHERE r.idreferencia_hc = ?", 'i', array((int)$idreferencia_hc));
    if (!$r) {
        return null;
    }
    $sv = cr_fila($link,
        "SELECT idsigno_vital_psafci, " . implode(', ', ref_campos_signos()) . "
           FROM signo_vital_psafci
          WHERE idnombre = ? AND idatencion_psafci <=> ?
            AND ((idreferencia_hc = ? AND origen_ref = 'REF') OR idreferencia_hc IS NULL)
          ORDER BY (idreferencia_hc IS NOT NULL) DESC, idsigno_vital_psafci DESC LIMIT 1",
        'iii', array((int)$r['idnombre'], $r['idatencion_psafci'] === null ? null : (int)$r['idatencion_psafci'], (int)$idreferencia_hc));
    $r['signos'] = $sv;

    $r['examenes'] = array();
    $st = cr_stmt($link, "SELECT idexamen_complementario FROM examen_referencia WHERE idreferencia_hc = ? ORDER BY idexamen_complementario", 'i', array((int)$idreferencia_hc));
    mysqli_stmt_bind_result($st, $idx);
    while (mysqli_stmt_fetch($st)) {
        $r['examenes'][] = (int)$idx;
    }
    mysqli_stmt_close($st);

    $r['diagnosticos'] = array();
    $st = cr_stmt($link,
        "SELECT dp.diagnostico_presuntivo, dp.idpatologia, pa.patologia, pa.cie
           FROM diagnostico_presuntivo dp LEFT JOIN patologia pa ON pa.idpatologia = dp.idpatologia
          WHERE dp.idreferencia_hc = ? ORDER BY dp.iddiagnostico_presuntivo", 'i', array((int)$idreferencia_hc));
    mysqli_stmt_bind_result($st, $t, $idp, $pat, $cie);
    while (mysqli_stmt_fetch($st)) {
        $r['diagnosticos'][] = array('texto' => (string)$t, 'id' => (int)$idp, 'patologia' => (string)$pat, 'cie' => (string)$cie);
    }
    mysqli_stmt_close($st);

    $d = cr_fila($link, "SELECT idtipo_discapacidad, idnivel_discapacidad FROM discapacidad_ref WHERE idreferencia_hc = ? ORDER BY iddiscapacidad_ref LIMIT 1",
                 'i', array((int)$idreferencia_hc));
    $r['idtipo_discapacidad']  = $d ? (int)$d['idtipo_discapacidad'] : 0;
    $r['idnivel_discapacidad'] = $d ? (int)$d['idnivel_discapacidad'] : 0;
    return $r;
}

/** IMC con el mismo cálculo y formato de siempre ('' si falta talla o peso). */
function ref_imc($talla, $peso)
{
    if ($talla !== '' && $peso !== '' && $talla !== null && $peso !== null && (float)$talla > 0) {
        return number_format((float)$peso * 10000 / ((float)$talla ** 2), 6, '.', '');
    }
    return '';
}

/**
 * Página de aviso (mismo diseño que la contrarreferencia) y fin del proceso.
 * $volver_formulario = true muestra el enlace para regresar al formulario y corregir.
 */
function ref_aviso($mensaje, $titulo = 'Aviso del Sistema', $volver_formulario = false)
{
    if (defined('REF_MODO_EDICION')) {
        // Mismas validaciones al editar: el mensaje habla de los cambios, no del registro
        $mensaje = str_replace(array('La referencia NO se registró', 'no se guardó ningún dato'),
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
                    <?php if ($volver_formulario) { ?>
                    <a href="javascript:history.back()" style="text-decoration: none;">
                        <h6 class="text-info"><- VOLVER AL FORMULARIO</h6>
                    </a>
                    <?php } else { ?>
                    <a href="../administrar_sistema/inicio.php" style="text-decoration: none;">
                        <h6 class="text-info"><- IR AL INICIO</h6>
                    </a>
                    <?php } ?>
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
