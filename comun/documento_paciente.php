<?php
/**
 * Ventana de documentos del paciente: CI y SEGURO.
 * Se abre desde los botones [CI] [SEGURO] (comun/inc_documento_paciente.php) con un enlace firmado.
 *   - Ver: visor propio (pdf.js), descargar, imprimir a tamaño real, historial.
 *   - Pantallas de una referencia: la versión enviada y, si hay una más nueva, las dos juntas.
 *   - Primer nivel: anexar / actualizar (fotos -> PDF en el navegador, o PDF tal cual) con verificación automática.
 */
session_start();
include("../inc.config.php");
include("inc_documento_paciente.php");
date_default_timezone_set('America/La_Paz');

function pdv_aviso($titulo, $mensaje)
{
    header('Content-Type: text/html; charset=utf-8');
    ?><!DOCTYPE html>
    <html lang="es"><head><meta charset="utf-8"><title>Documentos del paciente</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="documento_paciente.css?v=8" rel="stylesheet"></head>
    <body class="pdv-aviso-pagina"><div class="pdv-aviso-tarjeta"><h2><?php echo pd_h($titulo); ?></h2><p><?php echo pd_h($mensaje); ?></p>
    <button type="button" onclick="window.close()">Cerrar ventana</button></div></body></html><?php
    exit();
}

$idusuario = isset($_SESSION['idusuario_ss']) ? (int)$_SESSION['idusuario_ss'] : 0;
if ($idusuario <= 0) {
    pdv_aviso('Sesión cerrada', 'Su sesión se cerró. Vuelva a ingresar al sistema y abra nuevamente el documento.');
}
if (!pd_instalado($link)) {
    pdv_aviso('Módulo no instalado', 'Falta ejecutar base_datos/paciente_documento.sql en la base de datos.');
}
$api = 'documento_paciente_api.php';

/* ---------- Paciente nuevo (atención NCF): documentos pendientes hasta que se guarde la atención ---------- */
if (isset($_GET['tp'])) {
    $tp = pd_token_pendiente_leer($_GET['tp'], $idusuario);
    if (!$tp) {
        pdv_aviso('Formulario vencido', 'Pasaron más de 6 horas desde que abrió la atención. Recárguela y vuelva a anexar el documento.');
    }
    $lista = pd_pendientes($tp['form']);
    session_write_close();
    $h = pd_huella(array());   // los datos escritos los lee la ventana del formulario que la abrió (no van en la dirección)
    $usuario = pd_fila($link, "SELECT TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS nombre FROM usuarios u
                                 LEFT JOIN nombre n ON n.idnombre = u.idnombre WHERE u.idusuario = ?", 'i', array($idusuario));
    $tok_url = rawurlencode((string)$_GET['tp']);
    $tipos = array();
    $falsos = array('CI' => 1, 'SEGURO' => 2);
    foreach (pd_tipos() as $tipo => $nombre) {
        $historial = array();
        if (isset($lista[$tipo])) {
            $p = $lista[$tipo];
            $c = $p['campos'];
            $datos = $c['datos'] ? json_decode($c['datos'], true) : null;
            $historial[] = array(
                'id' => $falsos[$tipo], 'tipo' => $tipo, 'fecha' => date('d/m/Y H:i', $p['creado']),
                'usuario' => $usuario ? (string)$usuario['nombre'] : '', 'establecimiento' => '',
                'verificacion' => $c['verificacion'], 'advertencia' => $c['acepta'] === 'SI',
                'datos' => is_array($datos) ? $datos : null, 'subtipo' => (string)$c['subtipo'], 'institucion' => (string)$c['institucion'],
                'vencimiento' => $c['venc'] ? date('d/m/Y', strtotime($c['venc'])) : '', 'vencido' => $c['venc'] && $c['venc'] < pd_hoy(),
                'qr' => (string)$c['qr'], 'origen' => $c['origen'], 'paginas' => (int)$c['paginas'], 'tamano' => (int)$p['tamano'],
                'vigente' => true, 'enviada' => false,
                'url' => $api . '?accion=archivo_pendiente&tipo=' . $tipo . '&tp=' . $tok_url,
                'descarga' => $api . '?accion=archivo_pendiente&tipo=' . $tipo . '&d=1&tp=' . $tok_url,
            );
        }
        $tipos[$tipo] = array('nombre' => $nombre, 'vigente' => $historial ? $falsos[$tipo] : 0, 'enviada' => 0,
                              'nuevo' => false, 'visto' => false, 'historial' => $historial);
    }
    $pac = array('idnombre' => 0, 'nombre' => $h['nombres'], 'paterno' => $h['paterno'], 'materno' => $h['materno'],
                 'ci' => $h['ci'], 'complemento' => $h['complemento'], 'fecha_nac' => $h['fecha_nac'],
                 'idgenero' => $h['sexo'] === 'F' ? 1 : ($h['sexo'] === 'M' ? 2 : 0));
    $ctx = array('editar' => true, 'corte' => 0);
    $token = '';
} else {
/* ---------- Paciente registrado ---------- */
$ctx = pd_token_leer(isset($_GET['t']) ? $_GET['t'] : '', $idusuario);
if (!$ctx) {
    pdv_aviso('Enlace vencido', 'Cierre esta ventana, recargue la pantalla del paciente y vuelva a abrir el documento.');
}
session_write_close();

$idnombre = $ctx['idnombre'];
$pac = pd_fila($link, "SELECT n.idnombre, n.nombre, n.paterno, n.materno, n.ci, n.complemento, n.fecha_nac, n.idgenero
                         FROM nombre n WHERE n.idnombre = ?", 'i', array($idnombre));
if (!$pac) {
    pdv_aviso('Paciente no encontrado', 'El paciente ya no existe en el sistema.');
}

$token     = isset($_GET['t']) ? (string)$_GET['t'] : '';
$documentos = pd_documentos($link, $idnombre);
$resumen   = pd_resumen($link, $idnombre, $ctx['corte'], $idusuario, $documentos);

// Correcciones auditadas (vencimiento), por documento, la más reciente primero
$cambios = array();
try {
    foreach (pd_filas($link,
        "SELECT c.id_registro AS id, c.valor_anterior, c.valor_nuevo, c.fecha_cambio,
                TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS usuario
           FROM bitacora_edicion c
           JOIN paciente_documento d ON d.idpaciente_documento = c.id_registro
           LEFT JOIN usuarios u ON u.idusuario = c.idusuario
           LEFT JOIN nombre n ON n.idnombre = u.idnombre
          WHERE c.modulo = 'DOCUMENTO_PACIENTE' AND c.campo = 'fecha_vencimiento' AND d.idnombre = ?
          ORDER BY c.fecha_cambio DESC, c.idbitacora_edicion DESC", 'i', array($idnombre)) as $c) {
        $f = function ($v) { return $v ? date('d/m/Y', strtotime($v)) : 'sin fecha'; };
        $cambios[(int)$c['id']][] = array('fecha' => date('d/m/Y H:i', strtotime($c['fecha_cambio'])), 'usuario' => (string)$c['usuario'],
                                          'anterior' => $f($c['valor_anterior']), 'nuevo' => $c['valor_nuevo'] ? $f($c['valor_nuevo']) : 'no vence');
    }
} catch (Exception $e) {
    error_log('[documento_paciente] cambios: ' . $e->getMessage());   // falta la tabla: se muestra sin historial de correcciones
}

$doc_js = function ($d) use ($api, $token, $resumen, $cambios) {
    $tipo = $d['tipo'];
    $datos = $d['datos_leidos'] ? json_decode($d['datos_leidos'], true) : null;
    return array(
        'id'            => (int)$d['id'],
        'tipo'          => $tipo,
        'fecha'         => date('d/m/Y H:i', strtotime($d['fecha_registro'])),
        'usuario'       => (string)$d['usuario'],
        'establecimiento' => (string)$d['establecimiento'],
        'verificacion'  => $d['verificacion'],
        'advertencia'   => $d['advertencia_aceptada'] === 'SI',
        'datos'         => is_array($datos) ? $datos : null,
        'subtipo'       => (string)$d['subtipo_seguro'],
        'institucion'   => (string)$d['institucion'],
        'vencimiento'   => $d['fecha_vencimiento'] ? date('d/m/Y', strtotime($d['fecha_vencimiento'])) : '',
        'vencimiento_iso' => $d['fecha_vencimiento'] ? (string)$d['fecha_vencimiento'] : '',
        'vencido'       => $d['fecha_vencimiento'] && $d['fecha_vencimiento'] < pd_hoy(),
        'cambios'       => isset($cambios[(int)$d['id']]) ? $cambios[(int)$d['id']] : array(),
        'qr'            => (string)$d['qr_url'],
        'origen'        => $d['origen'],
        'paginas'       => (int)$d['paginas'],
        'tamano'        => (int)$d['tamano'],
        'vigente'       => (int)$d['activo'] === 1,
        'enviada'       => $resumen[$tipo]['enviada'] !== null && (int)$resumen[$tipo]['enviada']['id'] === (int)$d['id'],
        'url'           => $api . '?accion=archivo&t=' . rawurlencode($token) . '&id=' . (int)$d['id'],
        'descarga'      => $api . '?accion=archivo&t=' . rawurlencode($token) . '&id=' . (int)$d['id'] . '&d=1',
    );
};

$tipos = array();
foreach (pd_tipos() as $tipo => $nombre) {
    $r = $resumen[$tipo];
    $tipos[$tipo] = array(
        'nombre'    => $nombre,
        'vigente'   => $r['vigente'] ? (int)$r['vigente']['id'] : 0,
        'enviada'   => $r['enviada'] ? (int)$r['enviada']['id'] : 0,
        'nuevo'     => $r['nuevo'],
        'visto'     => $r['visto'],
        'historial' => array_map($doc_js, $r['historial']),
    );
}
}   // fin paciente registrado

$pendiente = isset($tp) && $tp;
$edad = '';
if ($pac['fecha_nac'] && $pac['fecha_nac'] !== '0000-00-00') {
    $edad = (int)date_diff(date_create($pac['fecha_nac']), date_create('today'))->y;
}
$datos_js = array(
    'api'      => $api,
    'token'    => $token,
    'editar'   => $ctx['editar'],
    'corte'    => $ctx['corte'] > 0 ? date('d/m/Y H:i', $ctx['corte']) : '',
    'tab'      => (isset($_GET['tab']) && isset($tipos[$_GET['tab']])) ? $_GET['tab'] : 'CI',
    'maxBytes' => PD_MAX_BYTES,
    'hoy'      => pd_hoy(),
    'anexar'   => !empty($_GET['anexar']),   // abrir directo en "Actualizar" (aviso de vencido)
    'paciente' => array(
        'idnombre'    => (int)$pac['idnombre'],
        'nombres'     => (string)$pac['nombre'],
        'paterno'     => (string)$pac['paterno'],
        'materno'     => (string)$pac['materno'],
        'ci'          => (int)$pac['ci'],
        'complemento' => (string)$pac['complemento'],
        'fecha_nac'   => ($pac['fecha_nac'] && $pac['fecha_nac'] !== '0000-00-00') ? $pac['fecha_nac'] : '',
        'sexo'        => (int)$pac['idgenero'] === 1 ? 'F' : ((int)$pac['idgenero'] === 2 ? 'M' : ''),
    ),
    'tipos'    => $tipos,
    // Seguros elegibles: SUS fijo + seguros de dependencia_institucion (solo en modo anexar)
    'sus'      => PD_NOMBRE_SUS,
    'instituciones' => $ctx['editar'] ? array_map(function ($id, $n) { return array($id, $n); },
                                                  array_keys(pd_instituciones($link)), array_values(pd_instituciones($link))) : array(),
    // Paciente nuevo: se anexa a un formulario NCF todavía sin guardar
    'pendiente' => $pendiente,
    'tp'        => $pendiente ? (string)$_GET['tp'] : '',
);
$nombre_completo = trim($pac['nombre'] . ' ' . $pac['paterno'] . ' ' . $pac['materno']);
if ($pendiente && $nombre_completo === '') {
    $nombre_completo = 'Paciente nuevo';
}
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documentos · <?php echo pd_h($nombre_completo); ?></title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="documento_paciente.css?v=8" rel="stylesheet">
</head>
<body>
<div class="pdv-app" id="pdv-app">
    <header class="pdv-cabecera">
        <div class="pdv-paciente">
            <div class="pdv-etiqueta">Documentos del paciente</div>
            <div class="pdv-nombre" id="pdv-nombre"><?php echo pd_h($nombre_completo); ?></div>
            <div class="pdv-sub" id="pdv-sub">
                <span>CI <?php echo (int)$pac['ci'] > 0 ? pd_h($pac['ci']) : 'sin registrar'; ?></span>
                <?php if ($datos_js['paciente']['fecha_nac'] !== '') { ?>
                    <span>&middot; Nac. <?php echo pd_h(date('d/m/Y', strtotime($pac['fecha_nac']))); ?></span>
                    <span>&middot; <?php echo (int)$edad; ?> años</span>
                <?php } ?>
                <?php if ($pendiente) { ?><span class="pdv-chip-ref pdv-chip-pendiente"><i class="fas fa-hourglass-half"></i> Paciente nuevo: se asociará al guardar la atención</span><?php } ?>
                <?php if ($datos_js['corte'] !== '') { ?><span class="pdv-chip-ref"><i class="fas fa-share-square"></i> Referencia enviada el <?php echo pd_h($datos_js['corte']); ?></span><?php } ?>
            </div>
        </div>
        <div class="pdv-cab-derecha">
            <nav class="pdv-pestanas" id="pdv-pestanas" role="tablist"></nav>
            <button type="button" class="pdv-cerrar-ventana" onclick="window.close();" title="Cerrar esta ventana"><i class="fas fa-times"></i> CERRAR</button>
        </div>
    </header>

    <!-- Después de guardar un documento: aviso con el mismo botón CERRAR -->
    <div class="pdv-guardado-barra" id="pdv-guardado-barra" hidden>
        <span><i class="fas fa-check-circle"></i> <span id="pdv-guardado-texto">Documento guardado.</span> Ya puede cerrar esta ventana.</span>
        <button type="button" class="pdv-cerrar-ventana" onclick="window.close();"><i class="fas fa-times"></i> CERRAR</button>
    </div>

    <main class="pdv-cuerpo">
        <section class="pdv-visor-zona">
            <div class="pdv-barra" id="pdv-barra"></div>
            <div class="pdv-visor" id="pdv-visor"></div>
        </section>
        <aside class="pdv-panel" id="pdv-panel"></aside>
    </main>
</div>

<!-- Ventanas internas: recorte del carnet, resultado de la verificación, progreso -->
<div class="pdv-capa" id="pdv-capa-recorte" hidden>
    <div class="pdv-dialogo pdv-dialogo-ancho">
        <div class="pdv-dialogo-cab"><h3 id="pdv-recorte-titulo">Ajuste el recuadro al borde del carnet</h3>
            <button type="button" class="pdv-x" data-cerrar="pdv-capa-recorte" aria-label="Cerrar">&times;</button></div>
        <!-- El médico arrastra las 4 esquinas del carnet: recorta, endereza y corrige la perspectiva en un solo paso -->
        <div class="pdv-recorte-zona" id="pdv-recorte-zona">
            <div class="pdv-esquinas" id="pdv-esquinas">
                <canvas id="pdv-esquinas-lienzo"></canvas>
                <canvas class="pdv-lupa" id="pdv-lupa" width="140" height="140" hidden></canvas>
            </div>
        </div>
        <div class="pdv-dialogo-pie" id="pdv-pie-recorte">
            <div class="pdv-grupo pdv-giro">
                <button type="button" class="pdv-boton pdv-sec" id="pdv-rotar-izq" title="Girar 90° a la izquierda"><i class="fas fa-undo"></i></button>
                <button type="button" class="pdv-boton pdv-sec" id="pdv-rotar-der" title="Girar 90° a la derecha"><i class="fas fa-redo"></i></button>
                <span class="pdv-sub" id="pdv-acomodo"></span>
            </div>
            <div class="pdv-grupo">
                <button type="button" class="pdv-boton pdv-sec" data-cerrar="pdv-capa-recorte">Cancelar</button>
                <button type="button" class="pdv-boton pdv-pri" id="pdv-recorte-usar"><i class="fas fa-check"></i> Usar recorte</button>
            </div>
        </div>
    </div>
</div>

<div class="pdv-capa" id="pdv-capa-resultado" hidden>
    <div class="pdv-dialogo">
        <div class="pdv-dialogo-cab" id="pdv-resultado-cab"><h3 id="pdv-resultado-titulo"></h3>
            <button type="button" class="pdv-x" data-cerrar="pdv-capa-resultado" aria-label="Cerrar">&times;</button></div>
        <div class="pdv-dialogo-cuerpo" id="pdv-resultado-cuerpo"></div>
        <div class="pdv-dialogo-pie" id="pdv-resultado-pie"></div>
    </div>
</div>

<div class="pdv-capa pdv-capa-progreso" id="pdv-capa-progreso" hidden>
    <div class="pdv-progreso">
        <div class="pdv-girar"></div>
        <div class="pdv-progreso-texto" id="pdv-progreso-texto">Leyendo documento…</div>
        <div class="pdv-progreso-barra"><span id="pdv-progreso-valor"></span></div>
    </div>
</div>

<div class="pdv-toast" id="pdv-toast" role="status" aria-live="polite"></div>
<div id="pdv-impresion" class="pdv-impresion"></div>

<script>window.PDV = <?php echo json_encode($datos_js, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;</script>
<script src="../vendor/pdfjs/pdf.min.js"></script>
<?php if ($ctx['editar']) { ?>
<script src="../vendor/pdf-lib/pdf-lib-1.17.1.min.js"></script>
<script src="../vendor/tesseract/tesseract.min.js"></script>
<script src="../vendor/jsqr/jsQR.min.js"></script>
<script src="documento_paciente_lector.js?v=9"></script>
<?php } ?>
<script src="documento_paciente.js?v=9"></script>
</body>
</html>
