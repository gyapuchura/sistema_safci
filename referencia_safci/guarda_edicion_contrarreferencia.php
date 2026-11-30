<?php
/**
 * GUARDA LA EDICIÓN DE UNA CONTRARREFERENCIA (desde editar_contrarreferencia.php)
 * - Mismas validaciones que al crear (inc_contrareferencia.php -> cr_leer_formulario).
 * - La regla (no admitida por el origen + dentro del mes + quién) se vuelve a comprobar dentro de la transacción.
 * - Solo se escriben los datos que cambiaron; cada cambio queda en la bitácora con el motivo (un guardado = un grupo).
 * - El destino (establecimiento de origen) no cambia. El PDF adjunto anterior nunca se borra del servidor.
 */
define('CREF_MODO_EDICION', true);   // los avisos hablan de "cambios", no de "registro"
include_once("../cabf.php");
include_once("../inc.config.php");
include_once("inc_contrareferencia.php");
include_once("inc_edicion.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('America/La_Paz');

$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$perfil_ss    = (string)$_SESSION['perfil_ss'];
$idestablecimiento_usuario = cr_eess_usuario($link, $idusuario_ss);

$MSG_ATRAS = "\nUse el botón ATRÁS del navegador para volver al formulario y corregirlo.";

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location:contrarreferencias_establecimiento.php");
    exit();
}
if (empty($_POST)) {
    $limite_mb = round(cr_limite_envio() / 1048576, 1);
    cr_aviso("El envío superó el tamaño máximo permitido por el servidor ($limite_mb MB), probablemente por los archivos adjuntos.\n"
           . "La contrarreferencia NO se registró.$MSG_ATRAS Quite algunos adjuntos o use fotos más livianas.");
}

// -------------------------------------------------------------------------
// 1. Caso y motivo
// -------------------------------------------------------------------------
$token = isset($_POST['ed_token']) ? (string)$_POST['ed_token'] : '';
$idreferencia_hc = ed_token_leer($token, 'CREF');
if ($idreferencia_hc <= 0) {
    cr_aviso("El formulario de edición venció o no es válido, por eso no se guardaron los cambios.\n"
           . "Vuelva a abrir la contrarreferencia desde la lista y edítela nuevamente.");
}
$motivo = isset($_POST['motivo_edicion']) ? trim(preg_replace('/\s+/', ' ', (string)$_POST['motivo_edicion'])) : '';
if (mb_strlen($motivo, 'UTF-8') < 5) {
    cr_aviso("Escriba el MOTIVO DE LA EDICIÓN (al final del formulario). La contrarreferencia NO se registró.$MSG_ATRAS");
}
$motivo = mb_substr(mb_strtoupper($motivo, 'UTF-8'), 0, 255, 'UTF-8');

$regla = ed_regla_contrarreferencia($link, $idreferencia_hc, $idusuario_ss, $perfil_ss);
if (!$regla['ok']) {
    cr_aviso("No se puede editar esta contrarreferencia.\n" . $regla['motivo']);
}
$antes = cr_valores_guardados($link, $idreferencia_hc);

// -------------------------------------------------------------------------
// 2. Lectura y validación (mismas reglas que al crear)
// -------------------------------------------------------------------------
$accion_adjunto = isset($_POST['accion_adjunto']) ? (string)$_POST['accion_adjunto'] : 'mantener';
if (!in_array($accion_adjunto, array('mantener', 'reemplazar', 'quitar'), true)) {
    $accion_adjunto = 'mantener';
}
$v = cr_leer_formulario($link, $MSG_ATRAS, $accion_adjunto === 'reemplazar', $idreferencia_hc);
if ($accion_adjunto === 'reemplazar' && $v['adjunto'] === null) {
    cr_aviso("Eligió reemplazar o agregar adjuntos, pero no llegó ningún archivo. La contrarreferencia NO se registró.$MSG_ATRAS");
}

// -------------------------------------------------------------------------
// 3. Valores nuevos y diferencias
// -------------------------------------------------------------------------
$nuevo = array();
foreach (cr_campos_editables() as $c) {
    $nuevo[$c] = $v[$c];
}
$cambios_ref = bitacora_diferencias($antes, $nuevo, cr_campos_editables());

$sv_antes = $antes['signos'] ? $antes['signos'] : array();
$sv_nuevo = array(
    'talla' => $v['talla'], 'peso' => $v['peso'], 'temperatura' => $v['temperatura'], 'frec_cardiaca' => $v['frec_cardiaca'],
    'frec_respiratoria' => $v['frec_respiratoria'], 'presion_arterial' => $v['presion_arterial'], 'presion_arterial_d' => $v['presion_arterial_d'],
    'saturacion' => $v['saturacion'],
);
$sv_nuevo['imc'] = ($v['talla'] !== null && $v['peso'] !== null && (float)$v['talla'] > 0)
    ? number_format((float)$v['peso'] * 10000 / ((float)$v['talla'] ** 2), 6, '.', '') : null;
$cambios_sv = bitacora_diferencias($sv_antes, $sv_nuevo, array_diff(cr_campos_signos(), array('imc')));

$texto_dx = function ($filas) use ($link) {
    $t = array();
    foreach ($filas as $d) {
        $p = cr_fila($link, "SELECT patologia, cie FROM patologia WHERE idpatologia = ?", 'i', array((int)$d['id']));
        $t[] = ($p ? $p['cie'] . ' ' . $p['patologia'] : '') . (trim($d['texto']) !== '' ? ' (' . trim($d['texto']) . ')' : '');
    }
    return implode(' | ', $t);
};
$firma_dx = function ($filas) {
    return implode('|', array_map(function ($d) { return (int)$d['id'] . ':' . trim((string)$d['texto']); }, $filas));
};
$dx_nuevos = array_values($v['filas_dx']);
$cambios_listas = array();
if ($firma_dx($antes['diagnosticos']) !== $firma_dx($dx_nuevos)) {
    $cambios_listas['diagnosticos_egreso'] = array($texto_dx($antes['diagnosticos']), $texto_dx($dx_nuevos));
}

$adjunto_anterior = basename(trim((string)$antes['file_contra_ref']));
$quita_adjunto = $accion_adjunto === 'quitar' && $adjunto_anterior !== '';

if (!$cambios_ref && !$cambios_sv && !$cambios_listas && !$quita_adjunto && $accion_adjunto !== 'reemplazar') {
    ed_token_cerrar($token);
    header("Location:mensaje_contrareferencia_hc.php?idref=" . $idreferencia_hc . "&ed=1&sin=1");
    exit();
}

// -------------------------------------------------------------------------
// 4. Transacción
// -------------------------------------------------------------------------
$grupo = bitacora_nuevo_grupo();
$en_transaccion = false;
try {
    mysqli_begin_transaction($link);
    $en_transaccion = true;

    // La regla otra vez, con las filas bloqueadas (el origen pudo admitirla mientras se editaba)
    $regla = ed_regla_contrarreferencia($link, $idreferencia_hc, $idusuario_ss, $perfil_ss, true);
    if (!$regla['ok']) {
        mysqli_rollback($link);
        $en_transaccion = false;
        cr_aviso("No se guardaron los cambios.\n" . $regla['motivo']);
    }

    // 4.1 Datos de la contrarreferencia
    if ($cambios_ref || $quita_adjunto) {
        cr_ejecutar($link,
            "UPDATE referencia_hc SET dias_internacion_ref = ?, evolucion_complicacion = ?, examenes_complementarios_egreso = ?,
                    otros_examenes = ?, tratamientos_realizados = ?, recomendaciones_paciente = ?, otros_anexos = ?,
                    observaciones_recomendaciones = ?, contacto_eess_cref = ?, por_telesalud = ?, idtiempo_ts = ?,
                    atencion_sitio = ?, idtipo_teleinterconsulta = ?, contacto_contraref = ?, nombre_acompanante_cref = ?,
                    tel_establecimiento_cref = ?" . ($quita_adjunto ? ", file_contra_ref = ''" : "") . "
              WHERE idreferencia_hc = ?",
            'ssssssssss' . 'isi' . 'sss' . 'i',
            array($v['dias_internacion_ref'], $v['evolucion_complicacion'], $v['examenes_complementarios_egreso'],
                  $v['otros_examenes'], $v['tratamientos_realizados'], $v['recomendaciones_paciente'], $v['otros_anexos'],
                  $v['observaciones_recomendaciones'], $v['contacto_eess_cref'], $v['por_telesalud'], $v['idtiempo_ts'],
                  $v['atencion_sitio'], $v['idtipo_teleinterconsulta'], $v['contacto_contraref'], $v['nombre_acompanante_cref'],
                  $v['tel_establecimiento_cref'], $idreferencia_hc));
    }
    // El contacto también se guarda en el tramo de vuelta (persona_contactada), como al crear
    if (isset($cambios_ref['contacto_contraref'])) {
        cr_ejecutar($link, "UPDATE deriva_referencia_hc SET persona_contactada = ? WHERE idderiva_referencia_hc = ? AND referido = 'SI' AND admitido = 'NO'",
                    'si', array($v['contacto_contraref'], (int)$regla['datos']['idderiva_vuelta']));
    }

    // 4.2 Signos vitales de alta de ESTA contrarreferencia: se corrige su fila; si era un registro antiguo sin vínculo, se crea la suya
    if ($cambios_sv) {
        $sv_propia = $antes['signos'] ? cr_fila($link,
            "SELECT idsigno_vital_psafci FROM signo_vital_psafci WHERE idsigno_vital_psafci = ? AND idreferencia_hc = ? AND origen_ref = 'CREF'",
            'ii', array((int)$antes['signos']['idsigno_vital_psafci'], $idreferencia_hc)) : null;
        if ($sv_propia) {
            cr_ejecutar($link,
                "UPDATE signo_vital_psafci SET talla = ?, peso = ?, temperatura = ?, frec_cardiaca = ?, frec_respiratoria = ?,
                        presion_arterial = ?, presion_arterial_d = ?, saturacion = ?, imc = ?
                  WHERE idsigno_vital_psafci = ?",
                'sssssssss' . 'i',
                array($sv_nuevo['talla'], $sv_nuevo['peso'], $sv_nuevo['temperatura'], $sv_nuevo['frec_cardiaca'], $sv_nuevo['frec_respiratoria'],
                      $sv_nuevo['presion_arterial'], $sv_nuevo['presion_arterial_d'], $sv_nuevo['saturacion'], $sv_nuevo['imc'],
                      (int)$sv_propia['idsigno_vital_psafci']));
        } else {
            $pac = cr_fila($link, "SELECT fecha_nac FROM nombre WHERE idnombre = ?", 'i', array((int)$antes['idnombre']));
            $edad = '0';
            try { $edad = (string)(new DateTime($pac['fecha_nac']))->diff(new DateTime($regla['datos']['fecha_contra']))->y; } catch (Exception $e) { }
            cr_ejecutar($link,
                "INSERT INTO signo_vital_psafci (idatencion_psafci, idnombre, edad, frec_cardiaca, peso, talla, frec_respiratoria,
                        presion_arterial, presion_arterial_d, temperatura, saturacion, imc, fecha_registro, hora_registro, idusuario,
                        idreferencia_hc, origen_ref)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CREF')",
                'ii' . 'ssssssssss' . 'ss' . 'i' . 'i',
                array($antes['idatencion_psafci'] === null ? null : (int)$antes['idatencion_psafci'], (int)$antes['idnombre'], $edad,
                      $sv_nuevo['frec_cardiaca'], $sv_nuevo['peso'], $sv_nuevo['talla'], $sv_nuevo['frec_respiratoria'],
                      $sv_nuevo['presion_arterial'], $sv_nuevo['presion_arterial_d'], $sv_nuevo['temperatura'], $sv_nuevo['saturacion'], $sv_nuevo['imc'],
                      $regla['datos']['fecha_contra'], date('H:i'), (int)$regla['datos']['idusuario_contra'], $idreferencia_hc));
        }
    }

    // 4.3 Diagnósticos de egreso (conservan fecha, hora y autor de la contrarreferencia original)
    if (isset($cambios_listas['diagnosticos_egreso'])) {
        $orig = cr_fila($link, "SELECT fecha_registro, hora_registro, idusuario FROM diagnostico_egreso WHERE idreferencia_hc = ? ORDER BY iddiagnostico_egreso LIMIT 1",
                        'i', array($idreferencia_hc));
        $f_o = $orig ? (string)$orig['fecha_registro'] : (string)$regla['datos']['fecha_contra'];
        $h_o = $orig ? (string)$orig['hora_registro'] : date('H:i');
        $u_o = $orig ? (int)$orig['idusuario'] : (int)$regla['datos']['idusuario_contra'];
        cr_ejecutar($link, "DELETE FROM diagnostico_egreso WHERE idreferencia_hc = ?", 'i', array($idreferencia_hc));
        foreach ($dx_nuevos as $dx) {
            cr_ejecutar($link,
                "INSERT INTO diagnostico_egreso (idreferencia_hc, idnombre, diagnostico_egreso, idpatologia, fecha_registro, hora_registro, idusuario)
                 VALUES (?, ?, ?, ?, ?, ?, ?)", 'iisissi', array($idreferencia_hc, (int)$antes['idnombre'], $dx['texto'], (int)$dx['id'], $f_o, $h_o, $u_o));
        }
    }

    // 4.4 Bitácora (un solo grupo para todo el guardado)
    if ($quita_adjunto) {
        $cambios_ref['file_contra_ref'] = array($adjunto_anterior, null);
    }
    bitacora_registrar($link, 'CONTRARREFERENCIA', 'referencia_hc', $idreferencia_hc, $cambios_ref, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);
    bitacora_registrar($link, 'CONTRARREFERENCIA', 'signo_vital_psafci', $idreferencia_hc, $cambios_sv, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);
    bitacora_registrar($link, 'CONTRARREFERENCIA', 'diagnostico_egreso', $idreferencia_hc, $cambios_listas, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);

    mysqli_commit($link);
    $en_transaccion = false;
} catch (Throwable $e) {
    if ($en_transaccion) {
        try { mysqli_rollback($link); } catch (Throwable $e2) { }
    }
    error_log("[edicion contrarreferencia] ref=$idreferencia_hc usuario=$idusuario_ss: " . $e->getMessage());
    cr_aviso("No se pudieron guardar los cambios y no se modificó ningún dato.\nPor favor, intente nuevamente o consulte con el administrador.$MSG_ATRAS");
}

// -------------------------------------------------------------------------
// 5. Adjunto nuevo (después de confirmar el guardado; el anterior queda en el servidor)
// -------------------------------------------------------------------------
$adjunto_ok = true;
if ($accion_adjunto === 'reemplazar' && $v['adjunto'] !== null) {
    try {
        $carpeta = dirname(__DIR__) . "/files_ref/";
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        $nombre = "CONTRAREF_" . $idreferencia_hc . "_" . date("Ymd_His") . "_" . random_int(1000, 9999) . ".pdf";
        if (move_uploaded_file($v['adjunto'], $carpeta . $nombre)) {
            mysqli_begin_transaction($link);
            cr_ejecutar($link, "UPDATE referencia_hc SET file_contra_ref = ? WHERE idreferencia_hc = ?", 'si', array($nombre, $idreferencia_hc));
            bitacora_registrar($link, 'CONTRARREFERENCIA', 'referencia_hc', $idreferencia_hc, array('file_contra_ref' => array($adjunto_anterior, $nombre)),
                               $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);
            mysqli_commit($link);
        } else {
            $adjunto_ok = false;
        }
    } catch (Throwable $e) {
        try { mysqli_rollback($link); } catch (Throwable $e2) { }
        $adjunto_ok = false;
    }
    if (!$adjunto_ok) {
        error_log("[edicion contrarreferencia] no se pudo guardar el adjunto ref=$idreferencia_hc usuario=$idusuario_ss");
    }
}

// Fin: la misma pantalla que al registrar una contrarreferencia, con el aviso de edición.
// Se redirige (no se muestra aquí) para que ATRÁS o "Cerrar" del historial no pidan reenviar el formulario.
ed_token_cerrar($token);
header("Location:mensaje_contrareferencia_hc.php?idref=" . $idreferencia_hc . "&ed=1" . ($adjunto_ok ? "" : "&adj=0"));
exit();
