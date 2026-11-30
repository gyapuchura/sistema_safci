<?php
/**
 * HISTORIAL DE CAMBIOS de una referencia o contrarreferencia (bitácora única: bitacora_edicion).
 *   ?m=REFERENCIA|CONTRARREFERENCIA&id=idreferencia_hc
 * Agrupa por guardado: fecha y hora, quién, desde qué establecimiento, motivo y cada dato "antes -> después".
 * Pueden verlo los establecimientos que participan en la referencia (origen o destino) y ADMINISTRADOR.
 */
include("../cabf.php");
include("../inc.config.php");
include("inc_edicion.php");
date_default_timezone_set('America/La_Paz');

$idusuario = (int)$_SESSION['idusuario_ss'];
$perfil    = (string)$_SESSION['perfil_ss'];
$modulo    = (isset($_GET['m']) && $_GET['m'] === 'CONTRARREFERENCIA') ? 'CONTRARREFERENCIA' : 'REFERENCIA';
$id        = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$acceso = $perfil === ED_PERFIL_ADMIN;
if (!$acceso && $id > 0) {
    $eess = cr_eess_usuario($link, $idusuario);
    $acceso = $eess > 0 && (bool)cr_fila($link,
        "SELECT 1 AS ok FROM referencia_hc r
          WHERE r.idreferencia_hc = ?
            AND (r.idestablecimiento_salud = ? OR r.idestablecimiento_receptor = ?
                 OR EXISTS (SELECT 1 FROM deriva_referencia_hc d WHERE d.idreferencia_hc = r.idreferencia_hc
                               AND (d.idestablecimiento_salud_o = ? OR d.idestablecimiento_salud_r = ?)))",
        'iiiii', array($id, $eess, $eess, $eess, $eess));
}
$ref = $acceso ? cr_fila($link, "SELECT codigo FROM referencia_hc WHERE idreferencia_hc = ?", 'i', array($id)) : null;
session_write_close();

/** Nombre legible de cada dato. */
function he_etiqueta($tabla, $campo)
{
    static $e = array(
        'idestablecimiento_receptor' => 'Establecimiento receptor', 'idespecialidad_medica' => 'Especialidad',
        'idmotivo_referencia' => 'Motivo de referencia', 'discapacidad' => 'Persona con discapacidad',
        'tipo_nivel_discapacidad' => 'Tipo / nivel de discapacidad', 'nombre_acompanante' => 'Acompañante',
        'idparentesco_acomp' => 'Parentesco del acompañante', 'celular_acompanante' => 'Tel/cel del acompañante',
        'tel_establecimiento' => 'Tel/cel del establecimiento', 'estuvo_internado' => '¿Estuvo internado?',
        'dias_internacion' => 'Días de internación', 'resumen_anamnesis' => 'Resumen de anamnesis y examen físico',
        'especificacion_hallazgos' => 'Hallazgos', 'tratamiento_ref' => 'Tratamiento', 'observaciones_ref' => 'Observaciones',
        'idconsentimiento' => 'Consentimiento', 'examenes_complementarios' => 'Exámenes complementarios',
        'diagnosticos_presuntivos' => 'Diagnósticos presuntivos', 'file_ref' => 'Adjunto (PDF)',
        'talla' => 'Talla', 'peso' => 'Peso', 'temperatura' => 'Temperatura', 'frec_cardiaca' => 'Frecuencia cardiaca',
        'frec_respiratoria' => 'Frecuencia respiratoria', 'presion_arterial' => 'Presión arterial sistólica',
        'presion_arterial_d' => 'Presión arterial diastólica', 'saturacion' => 'Saturación', 'glascow' => 'Glasgow',
        'alergia' => 'Alergias', 'descripcion_alergia' => 'Descripción de la alergia',
        // Contrarreferencia
        'dias_internacion_ref' => 'Días de internación', 'evolucion_complicacion' => 'Evolución y complicaciones',
        'examenes_complementarios_egreso' => 'Exámenes complementarios de diagnóstico', 'otros_examenes' => 'Otros exámenes e interconsultas',
        'tratamientos_realizados' => 'Tratamientos realizados', 'recomendaciones_paciente' => 'Recomendaciones para el paciente',
        'otros_anexos' => 'Otros anexos o estudios pendientes', 'observaciones_recomendaciones' => 'Observaciones / recomendaciones',
        'contacto_eess_cref' => 'Se contactó al establecimiento', 'por_telesalud' => 'Por telesalud', 'idtiempo_ts' => 'Tiempo (telesalud)',
        'atencion_sitio' => 'Atención en sitio', 'idtipo_teleinterconsulta' => 'Tipo de teleinterconsulta',
        'contacto_contraref' => 'Contacto que recibe', 'nombre_acompanante_cref' => 'Acompañante', 'tel_establecimiento_cref' => 'Tel/cel del establecimiento',
        'diagnosticos_egreso' => 'Diagnósticos de egreso', 'file_contra_ref' => 'Adjunto (PDF)',
    );
    $txt = isset($e[$campo]) ? $e[$campo] : $campo;
    return $tabla === 'signo_vital_psafci' ? 'Signos vitales: ' . $txt : $txt;
}

/** Valor legible (los códigos de catálogo se muestran con su nombre). */
function he_valor($link, $campo, $valor)
{
    if ($valor === null || $valor === '') {
        return '<span class="text-gray-500">(vacío)</span>';
    }
    static $catalogos = array(
        'idestablecimiento_receptor' => array('establecimiento_salud', 'idestablecimiento_salud', 'establecimiento_salud'),
        'idespecialidad_medica'      => array('especialidad_medica', 'idespecialidad_medica', 'especialidad_medica'),
        'idmotivo_referencia'        => array('motivo_referencia', 'idmotivo_referencia', 'motivo_referencia'),
        'idparentesco_acomp'         => array('parentesco', 'idparentesco', 'parentesco'),
        'idconsentimiento'           => array('consentimiento', 'idconsentimiento', 'consentimiento'),
        'idtiempo_ts'                => array('tiempo_ts', 'idtiempo_ts', 'tiempo_ts'),
        'idtipo_teleinterconsulta'   => array('tipo_teleinterconsulta', 'idtipo_teleinterconsulta', 'tipo_teleinterconsulta'),
    );
    if (isset($catalogos[$campo]) && ctype_digit((string)$valor)) {
        list($t, $k, $n) = $catalogos[$campo];
        $f = cr_fila($link, "SELECT `$n` AS x FROM `$t` WHERE `$k` = ?", 'i', array((int)$valor));
        if ($f) {
            return cr_h($f['x']);
        }
    }
    if (($campo === 'file_ref' || $campo === 'file_contra_ref') && file_exists(dirname(__DIR__) . "/files_ref/" . $valor)) {
        // Se abre en una ventana aparte (como en las tarjetas de adjuntos), no en otra pestaña
        $nom_ventana = 'adjunto_' . preg_replace('/[^A-Za-z0-9_]/', '_', $valor);
        return '<a target="_blank" href="../comun/ver_adjunto.php?f=' . rawurlencode($valor) . '"'
             . ' onclick="var w=window.open(this.href,\'' . $nom_ventana . '\',\'popup=yes,width=1000,height=\'+(screen.availHeight-100)+\',top=30,scrollbars=yes,resizable=yes\'); if(w){w.focus();return false;}">'
             . '<i class="fas fa-file-pdf text-danger"></i> ' . cr_h($valor) . '</a>';
    }
    return nl2br(cr_h($valor));
}

// Cambios agrupados por guardado (la bitácora ya viene del más reciente al más antiguo)
$grupos = array();
if ($ref) {
    foreach (bitacora_listar($link, $modulo, $id) as $f) {
        $g = $f['grupo'];
        if (!isset($grupos[$g])) {
            $grupos[$g] = array('fecha' => $f['fecha_cambio'], 'usuario' => $f['usuario'], 'establecimiento' => $f['establecimiento'],
                                'motivo' => $f['motivo'], 'cambios' => array());
        }
        $grupos[$g]['cambios'][] = $f;
    }
    // Dentro de cada guardado, en el orden en que se registraron
    foreach ($grupos as $g => $d) {
        $grupos[$g]['cambios'] = array_reverse($d['cambios']);
    }
}

/** Sección a la que pertenece cada dato (para agrupar los cambios de una edición). */
function he_seccion($tabla, $campo)
{
    if ($tabla === 'signo_vital_psafci') {
        return 'SIGNOS VITALES';
    }
    static $s = array(
        'idestablecimiento_receptor' => 'DESTINO Y MOTIVO', 'idespecialidad_medica' => 'DESTINO Y MOTIVO', 'idmotivo_referencia' => 'DESTINO Y MOTIVO',
        'discapacidad' => 'PACIENTE Y ACOMPAÑANTE', 'tipo_nivel_discapacidad' => 'PACIENTE Y ACOMPAÑANTE', 'nombre_acompanante' => 'PACIENTE Y ACOMPAÑANTE',
        'idparentesco_acomp' => 'PACIENTE Y ACOMPAÑANTE', 'celular_acompanante' => 'PACIENTE Y ACOMPAÑANTE', 'tel_establecimiento' => 'PACIENTE Y ACOMPAÑANTE',
        'idconsentimiento' => 'PACIENTE Y ACOMPAÑANTE',
        'contacto_eess_cref' => 'CONTACTO Y ACOMPAÑANTE', 'contacto_contraref' => 'CONTACTO Y ACOMPAÑANTE', 'nombre_acompanante_cref' => 'CONTACTO Y ACOMPAÑANTE',
        'tel_establecimiento_cref' => 'CONTACTO Y ACOMPAÑANTE',
        'estuvo_internado' => 'DATOS CLÍNICOS', 'dias_internacion' => 'DATOS CLÍNICOS', 'resumen_anamnesis' => 'DATOS CLÍNICOS',
        'especificacion_hallazgos' => 'DATOS CLÍNICOS', 'tratamiento_ref' => 'DATOS CLÍNICOS', 'observaciones_ref' => 'DATOS CLÍNICOS',
        'dias_internacion_ref' => 'DATOS CLÍNICOS', 'evolucion_complicacion' => 'DATOS CLÍNICOS', 'examenes_complementarios_egreso' => 'DATOS CLÍNICOS',
        'otros_examenes' => 'DATOS CLÍNICOS', 'tratamientos_realizados' => 'DATOS CLÍNICOS', 'recomendaciones_paciente' => 'DATOS CLÍNICOS',
        'otros_anexos' => 'DATOS CLÍNICOS', 'observaciones_recomendaciones' => 'DATOS CLÍNICOS',
        'diagnosticos_presuntivos' => 'DIAGNÓSTICOS Y EXÁMENES', 'diagnosticos_egreso' => 'DIAGNÓSTICOS Y EXÁMENES', 'examenes_complementarios' => 'DIAGNÓSTICOS Y EXÁMENES',
        'por_telesalud' => 'TELESALUD', 'idtiempo_ts' => 'TELESALUD', 'atencion_sitio' => 'TELESALUD', 'idtipo_teleinterconsulta' => 'TELESALUD',
        'file_ref' => 'ADJUNTO', 'file_contra_ref' => 'ADJUNTO',
    );
    return isset($s[$campo]) ? $s[$campo] : 'OTROS DATOS';
}
/** Ícono de cada sección. */
function he_icono_seccion($sec)
{
    static $i = array('DESTINO Y MOTIVO' => 'fa-hospital', 'PACIENTE Y ACOMPAÑANTE' => 'fa-user', 'CONTACTO Y ACOMPAÑANTE' => 'fa-phone',
                      'SIGNOS VITALES' => 'fa-heartbeat', 'DATOS CLÍNICOS' => 'fa-notes-medical', 'DIAGNÓSTICOS Y EXÁMENES' => 'fa-stethoscope',
                      'TELESALUD' => 'fa-video', 'ADJUNTO' => 'fa-paperclip', 'OTROS DATOS' => 'fa-ellipsis-h');
    return isset($i[$sec]) ? $i[$sec] : 'fa-ellipsis-h';
}
/** Valor en texto plano (descarga). */
function he_texto($link, $campo, $valor)
{
    return trim(html_entity_decode(strip_tags(str_replace(array('<br />', '<br>'), "\n", he_valor($link, $campo, $valor))), ENT_QUOTES, 'UTF-8'));
}
/** Valor para la pantalla: los textos largos se acortan con "ver completo". */
function he_valor_corto($link, $campo, $valor)
{
    $plano = ($valor === null) ? '' : (string)$valor;
    if (mb_strlen($plano, 'UTF-8') <= 140) {
        return he_valor($link, $campo, $valor);
    }
    return '<details class="he-largo"><summary>' . cr_h(mb_substr($plano, 0, 140, 'UTF-8')) . '… <span class="he-ver">ver completo</span></summary>'
         . '<div>' . he_valor($link, $campo, $valor) . '</div></details>';
}
/** Iniciales del usuario para el círculo. */
function he_iniciales($nombre)
{
    $p = preg_split('/\s+/', trim((string)$nombre));
    $i = '';
    foreach (array_slice($p, 0, 2) as $x) {
        $i .= mb_substr($x, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($i !== '' ? $i : '?', 'UTF-8');
}

$total_ed = count($grupos);

// ---------------- Descarga (Excel/CSV): una fila por dato modificado ----------------
if ($ref && isset($_GET['descargar'])) {
    $nombre = 'historial_' . preg_replace('/[^A-Za-z0-9]+/', '_', (string)$ref['codigo']) . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // para que Excel lea bien las tildes
    fputcsv($out, array(($modulo === 'CONTRARREFERENCIA' ? 'Contrarreferencia de ' : 'Referencia ') . $ref['codigo']), ';');
    fputcsv($out, array('Edición', 'Fecha', 'Editado por', 'Establecimiento', 'Motivo de la edición', 'Sección', 'Dato', 'Antes', 'Después'), ';');
    $n = $total_ed;
    foreach ($grupos as $g) {
        foreach ($g['cambios'] as $c) {
            fputcsv($out, array($n . ' de ' . $total_ed, date('d/m/Y H:i', strtotime($g['fecha'])), $g['usuario'], $g['establecimiento'], $g['motivo'],
                                he_seccion($c['tabla'], $c['campo']), he_etiqueta($c['tabla'], $c['campo']),
                                he_texto($link, $c['campo'], $c['valor_anterior']), he_texto($link, $c['campo'], $c['valor_nuevo'])), ';');
        }
        $n--;
    }
    fclose($out);
    exit();
}
$ultima = $grupos ? reset($grupos) : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Historial de ediciones</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <style>
        /* Mismo lenguaje visual que Telesalud: Outfit, fondo azul suave, tarjetas blancas redondeadas, píldoras */
        @font-face { font-family: 'Outfit'; font-weight: 400; font-display: swap; src: url('../vendor/fonts/outfit/outfit-latin-400-normal.woff2') format('woff2'); }
        @font-face { font-family: 'Outfit'; font-weight: 500; font-display: swap; src: url('../vendor/fonts/outfit/outfit-latin-500-normal.woff2') format('woff2'); }
        @font-face { font-family: 'Outfit'; font-weight: 600; font-display: swap; src: url('../vendor/fonts/outfit/outfit-latin-600-normal.woff2') format('woff2'); }
        :root { --p: #4e73df; --p-osc: #224abe; --p-rgb: 78, 115, 223; --warn: #f6c23e; --ok: #1cc88a; --err: #e74a3b;
                --tinta: #34353d; --suave: #6e707e; --borde: #e3e6f0; --fondo: #eef2fb; --radio: 18px;
                --sombra: 0 10px 30px -18px rgba(var(--p-rgb), .45), 0 1px 3px rgba(58, 59, 69, .06); }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--fondo); color: var(--tinta); font-family: 'Outfit', 'Segoe UI', Roboto, Arial, sans-serif; font-size: 14px; }
        .he-pagina { max-width: 1000px; margin: 0 auto; padding: 22px 18px 30px; }
        .he-tarjeta { background: #fff; border: 1px solid var(--borde); border-radius: var(--radio); box-shadow: var(--sombra); }

        /* Encabezado */
        .he-encabezado { padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 22px; }
        .he-titulo { font-size: 21px; font-weight: 600; margin: 0; color: var(--tinta); }
        .he-sub { color: var(--suave); margin-top: 3px; }
        .he-sub b { color: var(--p-osc); font-weight: 600; }
        .he-acciones { display: flex; gap: 8px; flex-wrap: wrap; }
        .he-boton { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 999px; border: 1px solid var(--borde);
                    background: #fff; color: var(--tinta); font: inherit; font-weight: 500; cursor: pointer; text-decoration: none; transition: background .2s, box-shadow .2s, transform .2s; }
        .he-boton:hover { background: rgba(var(--p-rgb), .07); transform: translateY(-1px); }
        .he-boton.pri { background: linear-gradient(135deg, var(--p), var(--p-osc)); color: #fff; border-color: transparent; box-shadow: 0 8px 20px -10px rgba(var(--p-rgb), .8); }

        /* Línea de tiempo */
        .he-linea { position: relative; padding-left: 52px; }
        .he-linea::before { content: ''; position: absolute; left: 19px; top: 8px; bottom: 8px; width: 3px; border-radius: 3px; background: rgba(var(--p-rgb), .18); }
        .he-edicion { position: relative; margin-bottom: 26px; }
        .he-nodo { position: absolute; left: -52px; top: 14px; width: 41px; height: 41px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                   background: #fff; border: 3px solid var(--warn); color: #8a6100; font-weight: 600; font-size: 15px; box-shadow: 0 0 0 5px var(--fondo); }
        .he-edicion.ultima .he-nodo { background: var(--warn); color: #3d2b00; }
        .he-edicion .he-tarjeta { overflow: hidden; transition: transform .2s, box-shadow .2s; border-top: 4px solid var(--warn); }
        .he-edicion .he-tarjeta:hover { transform: translateY(-2px); box-shadow: 0 16px 34px -18px rgba(var(--p-rgb), .55), 0 1px 3px rgba(58, 59, 69, .08); }

        /* Cabecera de cada edición */
        .he-cab { padding: 14px 20px 10px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; }
        .he-pildora { display: inline-flex; align-items: center; gap: 6px; padding: 3px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600; }
        .he-pildora.ed { background: rgba(246, 194, 62, .2); color: #8a6100; }
        .he-pildora.ult { background: rgba(var(--p-rgb), .1); color: var(--p-osc); }
        .he-pildora.cant { background: #f1f2f7; color: var(--suave); margin-left: auto; }
        .he-fecha { font-weight: 600; font-size: 15px; }
        .he-quien { padding: 0 20px 12px; display: flex; align-items: center; gap: 10px; color: var(--suave); }
        .he-avatar { width: 34px; height: 34px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
                     background: linear-gradient(135deg, var(--p), var(--p-osc)); color: #fff; font-weight: 600; font-size: 13px; }
        .he-quien strong { color: var(--tinta); font-weight: 600; }

        /* Motivo */
        .he-motivo { margin: 0 20px 14px; padding: 11px 14px; border-radius: 12px; background: #fff8e1; border: 1px solid #f5e0a3; }
        .he-motivo small { display: block; font-size: 11px; letter-spacing: .08em; color: #8a6100; font-weight: 600; margin-bottom: 2px; }
        .he-motivo div { font-weight: 600; color: #3d2b00; }

        /* Secciones y cambios */
        .he-seccion { padding: 4px 20px 10px; }
        .he-seccion + .he-seccion { border-top: 1px dashed var(--borde); padding-top: 10px; }
        .he-sec-titulo { display: flex; align-items: center; gap: 8px; font-size: 11.5px; font-weight: 600; letter-spacing: .08em; color: var(--p-osc); margin: 4px 0 8px; }
        .he-sec-titulo i { width: 24px; height: 24px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: rgba(var(--p-rgb), .1); font-size: 11px; }
        .he-cambio { display: grid; grid-template-columns: 210px minmax(0, 1fr) 22px minmax(0, 1fr); gap: 8px; align-items: start; padding: 6px 0; }
        .he-dato { font-weight: 500; color: var(--tinta); padding-top: 4px; }
        .he-antes, .he-despues { border-radius: 10px; padding: 5px 10px; word-break: break-word; }
        .he-antes { background: rgba(231, 74, 59, .09); color: #a3291d; }
        .he-antes, .he-antes summary { text-decoration: line-through; text-decoration-color: rgba(163, 41, 29, .75); text-decoration-thickness: 1.5px; }
        .he-despues { background: rgba(28, 200, 138, .12); color: #12734f; font-weight: 500; }
        .he-flecha { color: var(--suave); text-align: center; padding-top: 6px; }
        .he-vacio { color: #9a9cab; font-style: italic; text-decoration: none; }
        .he-largo summary { cursor: pointer; list-style: none; }
        .he-largo summary::-webkit-details-marker { display: none; }
        .he-ver { color: var(--p); text-decoration: underline; font-weight: 500; white-space: nowrap; }
        .he-largo[open] summary { display: none; }
        .he-antes a, .he-despues a { color: inherit; }

        /* Paginación */
        .he-paginacion { display: flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap; margin: 6px 0 18px; }
        .he-paginacion button { min-width: 38px; height: 38px; border-radius: 999px; border: 1px solid var(--borde); background: #fff; font: inherit; font-weight: 500; cursor: pointer; color: var(--tinta); }
        .he-paginacion button.activa { background: var(--p); color: #fff; border-color: var(--p); box-shadow: 0 4px 14px rgba(var(--p-rgb), .35); }
        .he-paginacion button:disabled { opacity: .45; cursor: default; }
        .he-pag-info { text-align: center; color: var(--suave); font-size: 12.5px; margin-bottom: 4px; }
        .he-oculta { display: none; }
        .he-vacio-total { padding: 28px; text-align: center; color: var(--suave); }
        .he-pie { text-align: center; margin-top: 6px; }

        @media (max-width: 700px) {
            .he-cambio { grid-template-columns: 1fr; gap: 4px; }
            .he-flecha { transform: rotate(90deg); text-align: left; padding: 0 0 0 6px; }
            .he-linea { padding-left: 0; }
            .he-linea::before, .he-nodo { display: none; }
        }

        /* Impresión: todas las ediciones, textos completos, sin botones ni sombras */
        @media print {
            @page { size: letter portrait; margin: 12mm; }
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-size: 12px; }
            .no-print, .he-paginacion, .he-pag-info { display: none !important; }
            .he-oculta { display: block !important; }
            .he-tarjeta { box-shadow: none !important; transform: none !important; }
            .he-edicion { break-inside: auto; }
            .he-cambio, .he-cab, .he-motivo { break-inside: avoid; }
            .he-largo summary { display: none; }
            .he-largo > div { display: block !important; }
        }
    </style>
</head>
<body>
<div class="he-pagina">
    <?php if (!$ref) { ?>
        <div class="he-tarjeta he-vacio-total">No se encontró la referencia o no tiene acceso a ella.</div>
    <?php } else { ?>
    <div class="he-tarjeta he-encabezado">
        <div>
            <h1 class="he-titulo"><i class="fas fa-book" style="color: var(--p);"></i> Historial de ediciones</h1>
            <div class="he-sub">
                <?php echo $modulo === 'CONTRARREFERENCIA' ? 'Contrarreferencia de ' : 'Referencia '; ?><b><?php echo cr_h($ref['codigo']); ?></b>
                · <?php echo $total_ed; ?> edición<?php echo $total_ed === 1 ? '' : 'es'; ?>
                <?php if ($ultima) { ?>· última <?php echo cr_h(date('d/m/Y H:i', strtotime($ultima['fecha']))); ?><?php } ?>
            </div>
        </div>
        <?php if ($grupos) { ?>
        <div class="he-acciones no-print">
            <button type="button" class="he-boton" onclick="window.print();" title="Imprimir o guardar como PDF"><i class="fas fa-print"></i> Imprimir</button>
            <a class="he-boton" href="historial_edicion.php?m=<?php echo rawurlencode($modulo); ?>&id=<?php echo (int)$id; ?>&descargar=1" title="Descargar para Excel"><i class="fas fa-file-excel"></i> Descargar Excel</a>
        </div>
        <?php } ?>
    </div>

    <?php if (!$grupos) { ?>
        <div class="he-tarjeta he-vacio-total">Este registro no tiene ediciones.</div>
    <?php } else { ?>
    <div class="he-pag-info" id="he-pag-info"></div>
    <div class="he-linea" id="he-lista">
        <?php
        $n_ed = $total_ed;   // la más reciente arriba
        foreach ($grupos as $g) {
            // Cambios agrupados por sección, en un orden fijo
            $secciones = array();
            foreach ($g['cambios'] as $c) {
                $secciones[he_seccion($c['tabla'], $c['campo'])][] = $c;
            }
            $orden = array('DESTINO Y MOTIVO', 'PACIENTE Y ACOMPAÑANTE', 'CONTACTO Y ACOMPAÑANTE', 'SIGNOS VITALES', 'DATOS CLÍNICOS',
                           'DIAGNÓSTICOS Y EXÁMENES', 'TELESALUD', 'ADJUNTO', 'OTROS DATOS');
            uksort($secciones, function ($a, $b) use ($orden) { return array_search($a, $orden) - array_search($b, $orden); });
        ?>
        <div class="he-edicion<?php echo $n_ed === $total_ed ? ' ultima' : ''; ?>">
            <div class="he-nodo"><?php echo $n_ed; ?></div>
            <div class="he-tarjeta">
                <div class="he-cab">
                    <span class="he-pildora ed"><i class="fas fa-pencil-alt"></i> EDICIÓN <?php echo $n_ed; ?> de <?php echo $total_ed; ?></span>
                    <?php if ($n_ed === $total_ed) { ?><span class="he-pildora ult">ÚLTIMA</span><?php } ?>
                    <span class="he-fecha"><?php echo cr_h(date('d/m/Y H:i', strtotime($g['fecha']))); ?></span>
                    <span class="he-pildora cant"><?php echo count($g['cambios']); ?> dato<?php echo count($g['cambios']) === 1 ? '' : 's'; ?> modificado<?php echo count($g['cambios']) === 1 ? '' : 's'; ?></span>
                </div>
                <div class="he-quien">
                    <span class="he-avatar"><?php echo cr_h(he_iniciales($g['usuario'])); ?></span>
                    <span><strong><?php echo cr_h(mb_strtoupper((string)$g['usuario'], 'UTF-8')); ?></strong>
                    <?php if ($g['establecimiento']) { ?> · <?php echo cr_h($g['establecimiento']); ?><?php } ?></span>
                </div>
                <?php if ($g['motivo']) { ?>
                <div class="he-motivo"><small><i class="fas fa-pencil-alt"></i> MOTIVO DE LA EDICIÓN</small><div><?php echo cr_h($g['motivo']); ?></div></div>
                <?php } ?>
                <?php foreach ($secciones as $sec => $cambios) { ?>
                <div class="he-seccion">
                    <div class="he-sec-titulo"><i class="fas <?php echo he_icono_seccion($sec); ?>"></i> <?php echo cr_h($sec); ?></div>
                    <?php foreach ($cambios as $c) {
                        $etq = preg_replace('/^Signos vitales: /', '', he_etiqueta($c['tabla'], $c['campo'])); ?>
                    <div class="he-cambio">
                        <div class="he-dato"><?php echo cr_h($etq); ?></div>
                        <div class="he-antes"><?php echo str_replace('text-gray-500', 'he-vacio', he_valor_corto($link, $c['campo'], $c['valor_anterior'])); ?></div>
                        <div class="he-flecha"><i class="fas fa-arrow-right"></i></div>
                        <div class="he-despues"><?php echo str_replace('text-gray-500', 'he-vacio', he_valor_corto($link, $c['campo'], $c['valor_nuevo'])); ?></div>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
        </div>
        <?php $n_ed--; } ?>
    </div>
    <div class="he-paginacion no-print" id="he-paginacion"></div>
    <?php } ?>
    <?php } ?>
    <div class="he-pie no-print"><button type="button" class="he-boton pri" onclick="window.close(); history.back();"><i class="fas fa-times"></i> Cerrar</button></div>
</div>

<script>
// Paginación: 5 ediciones por página (al imprimir salen todas)
(function () {
    var POR_PAGINA = 5;
    var items = Array.prototype.slice.call(document.querySelectorAll('#he-lista .he-edicion'));
    var caja = document.getElementById('he-paginacion');
    var info = document.getElementById('he-pag-info');
    if (!items.length || !caja) { return; }
    var paginas = Math.ceil(items.length / POR_PAGINA);
    function ir(p) {
        items.forEach(function (el, i) { el.classList.toggle('he-oculta', Math.floor(i / POR_PAGINA) !== p - 1); });
        if (paginas <= 1) { caja.innerHTML = ''; info.textContent = ''; return; }
        var desde = (p - 1) * POR_PAGINA + 1, hasta = Math.min(p * POR_PAGINA, items.length);
        info.textContent = 'Mostrando ediciones ' + desde + ' a ' + hasta + ' de ' + items.length;
        var h = '<button type="button" data-p="' + (p - 1) + '"' + (p === 1 ? ' disabled' : '') + ' aria-label="Anterior">&lsaquo;</button>';
        for (var i = 1; i <= paginas; i++) { h += '<button type="button" data-p="' + i + '"' + (i === p ? ' class="activa"' : '') + '>' + i + '</button>'; }
        h += '<button type="button" data-p="' + (p + 1) + '"' + (p === paginas ? ' disabled' : '') + ' aria-label="Siguiente">&rsaquo;</button>';
        caja.innerHTML = h;
    }
    caja.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-p]');
        if (b && !b.disabled) { ir(parseInt(b.getAttribute('data-p'), 10)); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    });
    ir(1);
    // Al imprimir: textos largos completos
    window.addEventListener('beforeprint', function () { document.querySelectorAll('details.he-largo').forEach(function (d) { d.setAttribute('open', ''); }); });
})();
</script>
</body>
</html>
