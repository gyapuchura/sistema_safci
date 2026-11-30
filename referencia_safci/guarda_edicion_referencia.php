<?php
/**
 * GUARDA LA EDICIÓN DE UNA REFERENCIA (desde editar_referencia.php)
 * - Mismas validaciones que al crear (inc_referencia.php -> ref_leer_formulario).
 * - La regla (quién y cuándo) se vuelve a comprobar dentro de la transacción, con las filas bloqueadas:
 *   si el receptor la admitió mientras se editaba, no se guarda nada.
 * - Solo se escriben los datos que cambiaron; cada cambio queda en la bitácora con el motivo (un guardado = un grupo).
 * - Si cambia el establecimiento receptor, la referencia pasa a la bandeja del nuevo establecimiento.
 * - El PDF adjunto anterior nunca se borra del servidor.
 */
define('REF_MODO_EDICION', true);   // los avisos hablan de "cambios", no de "registro"
include_once("../cabf.php");
include_once("../inc.config.php");
include_once("inc_referencia.php");
include_once("inc_edicion.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('America/La_Paz');

$fecha = date("Y-m-d");
$hora  = date("H:i");
$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$perfil_ss    = (string)$_SESSION['perfil_ss'];
$idestablecimiento_usuario = cr_eess_usuario($link, $idusuario_ss);

$MSG_ATRAS = "\nUse el botón VOLVER AL FORMULARIO (o ATRÁS del navegador) para corregirlo.";

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location:referencias_establecimiento.php");
    exit();
}
if (empty($_POST)) {
    $limite_mb = round(cr_limite_envio() / 1048576, 1);
    ref_aviso("El envío superó el tamaño máximo permitido por el servidor ($limite_mb MB), probablemente por los archivos adjuntos.\n"
            . "La referencia NO se registró.$MSG_ATRAS Quite algunos adjuntos o use fotos más livianas.", 'Aviso del Sistema', true);
}

// -------------------------------------------------------------------------
// 1. Caso y motivo
// -------------------------------------------------------------------------
$token = isset($_POST['ed_token']) ? (string)$_POST['ed_token'] : '';
$idreferencia_hc = ed_token_leer($token, 'REF');
if ($idreferencia_hc <= 0) {
    ref_aviso("El formulario de edición venció o no es válido, por eso no se guardaron los cambios.\n"
            . "Vuelva a abrir la referencia desde la lista y edítela nuevamente.");
}
$motivo = isset($_POST['motivo_edicion']) ? trim(preg_replace('/\s+/', ' ', (string)$_POST['motivo_edicion'])) : '';
if (mb_strlen($motivo, 'UTF-8') < 5) {
    ref_aviso("Escriba el MOTIVO DE LA EDICIÓN (al final del formulario). La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
}
$motivo = mb_substr(mb_strtoupper($motivo, 'UTF-8'), 0, 255, 'UTF-8');

$regla = ed_regla_referencia($link, $idreferencia_hc, $idusuario_ss, $perfil_ss);
if (!$regla['ok']) {
    ref_aviso("No se puede editar esta referencia.\n" . $regla['motivo']);
}

$antes = ref_valores_guardados($link, $idreferencia_hc);
$pac   = ref_paciente($link, (int)$antes['idnombre']);
$edad_cie = ref_edad($pac['fecha_nac'], 0);
try {
    $edad_cie = (new DateTime($pac['fecha_nac']))->diff(new DateTime($antes['fecha_registro']))->y;
} catch (Exception $e) { }

// -------------------------------------------------------------------------
// 2. Lectura y validación (mismas reglas que al crear)
// -------------------------------------------------------------------------
$accion_adjunto = isset($_POST['accion_adjunto']) ? (string)$_POST['accion_adjunto'] : 'mantener';
if (!in_array($accion_adjunto, array('mantener', 'reemplazar', 'quitar'), true)) {
    $accion_adjunto = 'mantener';
}
$v = ref_leer_formulario($link, (int)$pac['idgenero'], $edad_cie, $MSG_ATRAS, $accion_adjunto === 'reemplazar');
if ($accion_adjunto === 'reemplazar' && $v['adjunto'] === null) {
    ref_aviso("Eligió reemplazar o agregar adjuntos, pero no llegó ningún archivo. La referencia NO se registró.$MSG_ATRAS", 'Aviso del Sistema', true);
}

// -------------------------------------------------------------------------
// 3. Valores nuevos y diferencias
// -------------------------------------------------------------------------
$nuevo = array(
    'idestablecimiento_receptor' => $v['idestablecimiento_salud_r'],
    'idespecialidad_medica'      => $v['idespecialidad_medica'],
    'idmotivo_referencia'        => $v['idmotivo_referencia'],
    'discapacidad'               => $v['discapacidad'],
    'nombre_acompanante'         => $v['nombre_acompanante'],
    'idparentesco_acomp'         => $v['idparentesco_acomp'],
    'celular_acompanante'        => $v['celular_acompanante'],
    'tel_establecimiento'        => $v['tel_establecimiento'],
    'estuvo_internado'           => $v['estuvo_internado'],
    'dias_internacion'           => $v['dias_internacion'],
    'resumen_anamnesis'          => $v['resumen_anamnesis'],
    'especificacion_hallazgos'   => $v['especificacion_hallazgos'],
    'tratamiento_ref'            => $v['tratamiento_ref'],
    'observaciones_ref'          => $v['observaciones_ref'],
    'idconsentimiento'           => $v['idconsentimiento'],
);
// Registros antiguos guardaban 0 donde hoy se guarda vacío: no deben aparecer como "cambios"
if ((int)$antes['idparentesco_acomp'] <= 0) {
    $antes['idparentesco_acomp'] = null;
}
if ((int)$antes['dias_internacion'] <= 0) {
    $antes['dias_internacion'] = '';
}
if ((int)$nuevo['dias_internacion'] <= 0) {
    $nuevo['dias_internacion'] = '';
}
$cambios_ref = bitacora_diferencias($antes, $nuevo, ref_campos_editables());

$sv_antes = $antes['signos'] ? $antes['signos'] : array();
$sv_nuevo = array(
    'talla' => $v['talla'], 'peso' => $v['peso'], 'temperatura' => $v['temperatura'], 'frec_cardiaca' => $v['frec_cardiaca'],
    'frec_respiratoria' => $v['frec_respiratoria'], 'presion_arterial' => $v['presion_arterial'], 'presion_arterial_d' => $v['presion_arterial_d'],
    'saturacion' => $v['saturacion'], 'glascow' => $v['glascow'], 'alergia' => $v['alergia'], 'descripcion_alergia' => $v['descripcion_alergia'],
    'imc' => ref_imc($v['talla'], $v['peso']),
);
// Sin alergia, la descripción guardada (NINGUNA o vacía en registros antiguos) no cuenta como cambio
if ((isset($sv_antes['alergia']) ? $sv_antes['alergia'] : '') !== 'SI' && $sv_nuevo['alergia'] !== 'SI') {
    $sv_nuevo['descripcion_alergia'] = isset($sv_antes['descripcion_alergia']) ? $sv_antes['descripcion_alergia'] : $sv_nuevo['descripcion_alergia'];
}
// El IMC se recalcula: solo cuenta como cambio si cambió la talla o el peso
$campos_sv = array_diff(ref_campos_signos(), array('imc'));
$cambios_sv = bitacora_diferencias($sv_antes, $sv_nuevo, $campos_sv);

// Listas: se comparan como texto legible
$examenes_nuevos = $v['examenes'];
sort($examenes_nuevos);
$texto_examenes = function ($ids) use ($link) {
    if (!$ids) { return ''; }
    $n = array();
    foreach ($ids as $id) {
        $f = cr_fila($link, "SELECT examen_complementario FROM examen_complementario WHERE idexamen_complementario = ?", 'i', array((int)$id));
        $n[] = $f ? $f['examen_complementario'] : $id;
    }
    return implode(', ', $n);
};
$cambios_listas = array();
if ($antes['examenes'] !== $examenes_nuevos) {
    $cambios_listas['examenes_complementarios'] = array($texto_examenes($antes['examenes']), $texto_examenes($examenes_nuevos));
}

$texto_dx = function ($filas) use ($link) {
    $t = array();
    foreach ($filas as $d) {
        $p = cr_fila($link, "SELECT patologia, cie FROM patologia WHERE idpatologia = ?", 'i', array((int)$d['id']));
        $t[] = ($p ? $p['cie'] . ' ' . $p['patologia'] : '') . (trim($d['texto']) !== '' ? ' (' . trim($d['texto']) . ')' : '');
    }
    return implode(' | ', $t);
};
$dx_nuevos = array_values($v['filas_dx']);
$firma_dx = function ($filas) {
    return implode('|', array_map(function ($d) { return (int)$d['id'] . ':' . trim((string)$d['texto']); }, $filas));
};
if ($firma_dx($antes['diagnosticos']) !== $firma_dx($dx_nuevos)) {
    $cambios_listas['diagnosticos_presuntivos'] = array($texto_dx($antes['diagnosticos']), $texto_dx($dx_nuevos));
}

$disc_antes = $antes['discapacidad'] === 'SI' ? $antes['idtipo_discapacidad'] . '/' . $antes['idnivel_discapacidad'] : '';
$disc_nueva = $v['discapacidad'] === 'SI' ? $v['idtipo_discapacidad'] . '/' . $v['idnivel_discapacidad'] : '';
$cambia_disc = $disc_antes !== $disc_nueva;
if ($cambia_disc && $v['discapacidad'] === 'SI') {
    $tn = function ($t, $n) use ($link) {
        $a = cr_fila($link, "SELECT tipo_discapacidad_cf AS x FROM tipo_discapacidad_cf WHERE idtipo_discapacidad_cf = ?", 'i', array((int)$t));
        $b = cr_fila($link, "SELECT nivel_discapacidad_cf AS x FROM nivel_discapacidad_cf WHERE idnivel_discapacidad_cf = ?", 'i', array((int)$n));
        return trim(($a ? $a['x'] : '') . ' / ' . ($b ? $b['x'] : ''), ' /');
    };
    $cambios_listas['tipo_nivel_discapacidad'] = array($disc_antes !== '' ? $tn($antes['idtipo_discapacidad'], $antes['idnivel_discapacidad']) : '',
                                                       $tn($v['idtipo_discapacidad'], $v['idnivel_discapacidad']));
}

$adjunto_anterior = trim((string)$antes['file_ref']);
$quita_adjunto = $accion_adjunto === 'quitar' && $adjunto_anterior !== '';

if (!$cambios_ref && !$cambios_sv && !$cambios_listas && !$cambia_disc && !$quita_adjunto && $accion_adjunto !== 'reemplazar') {
    ed_token_cerrar($token);
    header("Location:mensaje_referencia_hc.php?idref=" . $idreferencia_hc . "&ed=1&sin=1");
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

    // La regla otra vez, con las filas bloqueadas (el receptor pudo admitirla mientras se editaba)
    $regla = ed_regla_referencia($link, $idreferencia_hc, $idusuario_ss, $perfil_ss, true);
    if (!$regla['ok']) {
        mysqli_rollback($link);
        $en_transaccion = false;
        ref_aviso("No se guardaron los cambios.\n" . $regla['motivo']);
    }

    // 4.1 Referencia
    if ($cambios_ref || $quita_adjunto) {
        cr_ejecutar($link,
            "UPDATE referencia_hc SET idestablecimiento_receptor = ?, idespecialidad_medica = ?, idmotivo_referencia = ?,
                    discapacidad = ?, nombre_acompanante = ?, idparentesco_acomp = ?, celular_acompanante = ?, tel_establecimiento = ?,
                    estuvo_internado = ?, dias_internacion = ?, resumen_anamnesis = ?, especificacion_hallazgos = ?,
                    tratamiento_ref = ?, observaciones_ref = ?, idconsentimiento = ?" . ($quita_adjunto ? ", file_ref = ''" : "") . "
              WHERE idreferencia_hc = ?",
            'iii' . 'ssiss' . 'ssss' . 'ssi' . 'i',
            array($nuevo['idestablecimiento_receptor'], $nuevo['idespecialidad_medica'], $nuevo['idmotivo_referencia'],
                  $nuevo['discapacidad'], $nuevo['nombre_acompanante'], $nuevo['idparentesco_acomp'], $nuevo['celular_acompanante'], $nuevo['tel_establecimiento'],
                  $nuevo['estuvo_internado'], $nuevo['dias_internacion'], $nuevo['resumen_anamnesis'], $nuevo['especificacion_hallazgos'],
                  $nuevo['tratamiento_ref'], $nuevo['observaciones_ref'], $nuevo['idconsentimiento'],
                  $idreferencia_hc));
    }

    // 4.2 Nuevo destino: la derivación pendiente pasa a la bandeja del nuevo establecimiento
    if (isset($cambios_ref['idestablecimiento_receptor'])) {
        $n = cr_ejecutar($link,
            "UPDATE deriva_referencia_hc SET idestablecimiento_salud_r = ?
              WHERE idderiva_referencia_hc = ? AND referido = 'SI' AND admitido = 'NO'",
            'ii', array($nuevo['idestablecimiento_receptor'], (int)$regla['datos']['idderiva_referencia_hc']));
        if ($n !== 1) {
            throw new Exception("No se pudo cambiar el destino de la derivación (filas: $n)");
        }
    }

    // 4.3 Signos vitales de ESTA referencia: se corrige su fila; si era un registro antiguo sin vínculo, se crea la suya
    if ($cambios_sv) {
        $sv_propia = $antes['signos'] ? cr_fila($link,
            "SELECT idsigno_vital_psafci FROM signo_vital_psafci WHERE idsigno_vital_psafci = ? AND idreferencia_hc = ? AND origen_ref = 'REF'",
            'ii', array((int)$antes['signos']['idsigno_vital_psafci'], $idreferencia_hc)) : null;
        if ($sv_propia) {
            cr_ejecutar($link,
                "UPDATE signo_vital_psafci SET talla = ?, peso = ?, temperatura = ?, frec_cardiaca = ?, frec_respiratoria = ?,
                        presion_arterial = ?, presion_arterial_d = ?, saturacion = ?, glascow = ?, alergia = ?, descripcion_alergia = ?, imc = ?
                  WHERE idsigno_vital_psafci = ?",
                'ssssssssssss' . 'i',
                array($sv_nuevo['talla'], $sv_nuevo['peso'], $sv_nuevo['temperatura'], $sv_nuevo['frec_cardiaca'], $sv_nuevo['frec_respiratoria'],
                      $sv_nuevo['presion_arterial'], $sv_nuevo['presion_arterial_d'], $sv_nuevo['saturacion'], $sv_nuevo['glascow'],
                      $sv_nuevo['alergia'], $sv_nuevo['descripcion_alergia'], $sv_nuevo['imc'], (int)$sv_propia['idsigno_vital_psafci']));
        } else {
            cr_ejecutar($link,
                "INSERT INTO signo_vital_psafci (idatencion_psafci, idnombre, edad, frec_cardiaca, peso, talla, frec_respiratoria, presion_arterial,
                        presion_arterial_d, temperatura, saturacion, imc, glascow, alergia, descripcion_alergia, fecha_registro, hora_registro, idusuario,
                        idreferencia_hc, origen_ref)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'REF')",
                'ii' . 'sssssss' . 'ssssss' . 'ss' . 'i' . 'i',
                array($antes['idatencion_psafci'] === null ? null : (int)$antes['idatencion_psafci'], (int)$antes['idnombre'], (string)$edad_cie,
                      $sv_nuevo['frec_cardiaca'], $sv_nuevo['peso'], $sv_nuevo['talla'], $sv_nuevo['frec_respiratoria'], $sv_nuevo['presion_arterial'],
                      $sv_nuevo['presion_arterial_d'], $sv_nuevo['temperatura'], $sv_nuevo['saturacion'], $sv_nuevo['imc'], $sv_nuevo['glascow'],
                      $sv_nuevo['alergia'], $sv_nuevo['descripcion_alergia'], (string)$antes['fecha_registro'], (string)$antes['hora_registro'],
                      (int)$antes['idusuario'], $idreferencia_hc));
        }
    }

    // Las filas que se vuelven a escribir conservan la fecha, hora y autor de la referencia
    // (son parte del documento original; quién y cuándo se corrigió queda en la bitácora)
    $f_ref = (string)$antes['fecha_registro'];
    $h_ref = (string)$antes['hora_registro'];
    $u_ref = (int)$antes['idusuario'];

    // 4.4 Exámenes complementarios
    if (isset($cambios_listas['examenes_complementarios'])) {
        cr_ejecutar($link, "DELETE FROM examen_referencia WHERE idreferencia_hc = ?", 'i', array($idreferencia_hc));
        foreach ($examenes_nuevos as $idx) {
            cr_ejecutar($link,
                "INSERT INTO examen_referencia (idreferencia_hc, idnombre, idexamen_complementario, fecha_registro, hora_registro, idusuario)
                 VALUES (?, ?, ?, ?, ?, ?)", 'iiissi', array($idreferencia_hc, (int)$antes['idnombre'], (int)$idx, $f_ref, $h_ref, $u_ref));
        }
    }

    // 4.5 Diagnósticos presuntivos
    if (isset($cambios_listas['diagnosticos_presuntivos'])) {
        cr_ejecutar($link, "DELETE FROM diagnostico_presuntivo WHERE idreferencia_hc = ?", 'i', array($idreferencia_hc));
        foreach ($dx_nuevos as $dx) {
            cr_ejecutar($link,
                "INSERT INTO diagnostico_presuntivo (idreferencia_hc, idnombre, diagnostico_presuntivo, idpatologia, fecha_registro, hora_registro, idusuario)
                 VALUES (?, ?, ?, ?, ?, ?, ?)", 'iisissi', array($idreferencia_hc, (int)$antes['idnombre'], $dx['texto'], (int)$dx['id'], $f_ref, $h_ref, $u_ref));
        }
    }

    // 4.6 Discapacidad
    if ($cambia_disc) {
        cr_ejecutar($link, "DELETE FROM discapacidad_ref WHERE idreferencia_hc = ?", 'i', array($idreferencia_hc));
        if ($v['discapacidad'] === 'SI') {
            cr_ejecutar($link,
                "INSERT INTO discapacidad_ref (idreferencia_hc, idnombre, idtipo_discapacidad, idnivel_discapacidad, fecha_registro, hora_registro, idusuario)
                 VALUES (?, ?, ?, ?, ?, ?, ?)", 'iiiissi',
                array($idreferencia_hc, (int)$antes['idnombre'], (int)$v['idtipo_discapacidad'], (int)$v['idnivel_discapacidad'], $f_ref, $h_ref, $u_ref));
        }
    }

    // 4.7 Bitácora (un solo grupo para todo el guardado)
    if ($quita_adjunto) {
        $cambios_ref['file_ref'] = array($adjunto_anterior, null);
    }
    bitacora_registrar($link, 'REFERENCIA', 'referencia_hc', $idreferencia_hc, $cambios_ref, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);
    bitacora_registrar($link, 'REFERENCIA', 'signo_vital_psafci', $idreferencia_hc, $cambios_sv, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);
    bitacora_registrar($link, 'REFERENCIA', 'referencia_hc', $idreferencia_hc, $cambios_listas, $motivo, $idusuario_ss, $idestablecimiento_usuario, $grupo);

    mysqli_commit($link);
    $en_transaccion = false;
} catch (Throwable $e) {
    if ($en_transaccion) {
        try { mysqli_rollback($link); } catch (Throwable $e2) { }
    }
    error_log("[edicion referencia] ref=$idreferencia_hc usuario=$idusuario_ss: " . $e->getMessage());
    ref_aviso("No se pudieron guardar los cambios y no se modificó ningún dato.\nPor favor, intente nuevamente o consulte con el administrador.$MSG_ATRAS", 'Aviso del Sistema', true);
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
        $nombre = "REF_" . $idreferencia_hc . "_" . date("Ymd_His") . "_" . random_int(1000, 9999) . ".pdf";
        if (move_uploaded_file($v['adjunto'], $carpeta . $nombre)) {
            mysqli_begin_transaction($link);
            cr_ejecutar($link, "UPDATE referencia_hc SET file_ref = ? WHERE idreferencia_hc = ?", 'si', array($nombre, $idreferencia_hc));
            bitacora_registrar($link, 'REFERENCIA', 'referencia_hc', $idreferencia_hc, array('file_ref' => array($adjunto_anterior, $nombre)),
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
        error_log("[edicion referencia] no se pudo guardar el adjunto ref=$idreferencia_hc usuario=$idusuario_ss");
    }
}

// Fin: la misma pantalla que al registrar una referencia (muestra el establecimiento receptor actual), con el aviso de edición.
// Se redirige (no se muestra aquí) para que ATRÁS o "Cerrar" del historial no pidan reenviar el formulario.
ed_token_cerrar($token);
header("Location:mensaje_referencia_hc.php?idref=" . $idreferencia_hc . "&ed=1" . ($adjunto_ok ? "" : "&adj=0"));
exit();
