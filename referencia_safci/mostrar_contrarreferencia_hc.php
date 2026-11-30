<?php include("../cabf.php"); ?>
<?php include("../inc.config.php"); ?>
<?php include("inc_resumen_referencia.php"); ?>
<?php include("../comun/inc_documento_paciente.php"); // botones CI / SEGURO (solo ver) ?>
<?php
/**
 * VER CONTRARREFERENCIA (misma presentación que mostrar_referencia_hc.php, con los datos de la contrarreferencia).
 *   ?id=idreferencia_hc   (por dirección y no por sesión: varias pestañas no se pisan)
 * Pueden verla los establecimientos que participan en la referencia (origen o destino) y ADMINISTRADOR.
 */
date_default_timezone_set('America/La_Paz');

$idusuario_ss = (int)$_SESSION['idusuario_ss'];
$idnombre_ss  = $_SESSION['idnombre_ss'];       // lo usa top_bar.php
$perfil_ss    = (string)$_SESSION['perfil_ss'];
$idreferencia_hc = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$acceso = $perfil_ss === 'ADMINISTRADOR';
if (!$acceso && $idreferencia_hc > 0) {
    $eess = cr_eess_usuario($link, $idusuario_ss);
    $acceso = $eess > 0 && (bool)cr_fila($link,
        "SELECT 1 AS ok FROM referencia_hc r
          WHERE r.idreferencia_hc = ?
            AND (r.idestablecimiento_salud = ? OR r.idestablecimiento_receptor = ?
                 OR EXISTS (SELECT 1 FROM deriva_referencia_hc d WHERE d.idreferencia_hc = r.idreferencia_hc
                               AND (d.idestablecimiento_salud_o = ? OR d.idestablecimiento_salud_r = ?)))",
        'iiiii', array($idreferencia_hc, $eess, $eess, $eess, $eess));
}

$r = $acceso ? cr_fila($link,
    "SELECT r.*, n.nombre, n.paterno, n.materno, n.ci, n.fecha_nac, g.genero,
            em.especialidad_medica, ts.tiempo_ts, tt.tipo_teleinterconsulta,
            ec.establecimiento_salud AS eess_cref, ec_n.nivel_establecimiento AS nivel_cref, ec_t.tipo_establecimiento AS tipo_cref, ec_m.municipio AS municipio_cref,
            eo.establecimiento_salud AS eess_origen, eo_n.nivel_establecimiento AS nivel_origen, eo_t.tipo_establecimiento AS tipo_origen, eo_m.municipio AS municipio_origen,
            rs.red_salud AS red_origen
       FROM referencia_hc r
  LEFT JOIN nombre n                    ON n.idnombre = r.idnombre
  LEFT JOIN genero g                    ON g.idgenero = n.idgenero
  LEFT JOIN especialidad_medica em      ON em.idespecialidad_medica = r.idespecialidad_medica
  LEFT JOIN tiempo_ts ts                ON ts.idtiempo_ts = r.idtiempo_ts
  LEFT JOIN tipo_teleinterconsulta tt   ON tt.idtipo_teleinterconsulta = r.idtipo_teleinterconsulta
  LEFT JOIN establecimiento_salud ec    ON ec.idestablecimiento_salud = r.idestablecimiento_receptor
  LEFT JOIN nivel_establecimiento ec_n  ON ec_n.idnivel_establecimiento = ec.idnivel_establecimiento
  LEFT JOIN tipo_establecimiento ec_t   ON ec_t.idtipo_establecimiento = ec.idtipo_establecimiento
  LEFT JOIN municipios ec_m             ON ec_m.idmunicipio = ec.idmunicipio
  LEFT JOIN establecimiento_salud eo    ON eo.idestablecimiento_salud = r.idestablecimiento_salud
  LEFT JOIN nivel_establecimiento eo_n  ON eo_n.idnivel_establecimiento = eo.idnivel_establecimiento
  LEFT JOIN tipo_establecimiento eo_t   ON eo_t.idtipo_establecimiento = eo.idtipo_establecimiento
  LEFT JOIN municipios eo_m             ON eo_m.idmunicipio = eo.idmunicipio
  LEFT JOIN red_salud rs                ON rs.idred_salud = eo.idred_salud
      WHERE r.idreferencia_hc = ?", 'i', array($idreferencia_hc)) : null;

$es_contra = $r && (int)$r['idestado_referencia'] === 2;

if ($es_contra) {
    // Tramo de vuelta (contrarreferencia hacia el origen) y tramo de ida (quién admitió en el hospital)
    $vuelta = cr_fila($link,
        "SELECT fecha_deriva, hora_deriva, referido, admitido, fecha_admision, hora_admision
           FROM deriva_referencia_hc WHERE idreferencia_hc = ? AND idestablecimiento_salud_o = ?
          ORDER BY idderiva_referencia_hc DESC LIMIT 1", 'ii', array($idreferencia_hc, (int)$r['idestablecimiento_receptor']));
    $ida = cr_fila($link,
        "SELECT TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS especialista
           FROM deriva_referencia_hc d LEFT JOIN usuarios u ON u.idusuario = d.idusuario_r LEFT JOIN nombre n ON n.idnombre = u.idnombre
          WHERE d.idreferencia_hc = ? AND d.idestablecimiento_salud_r = ? AND d.admitido = 'SI'
          ORDER BY d.idderiva_referencia_hc LIMIT 1", 'ii', array($idreferencia_hc, (int)$r['idestablecimiento_receptor']));
    $registra = cr_fila($link,
        "SELECT TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS medico, de.fecha_registro, de.hora_registro
           FROM diagnostico_egreso de LEFT JOIN usuarios u ON u.idusuario = de.idusuario LEFT JOIN nombre n ON n.idnombre = u.idnombre
          WHERE de.idreferencia_hc = ? ORDER BY de.iddiagnostico_egreso LIMIT 1", 'i', array($idreferencia_hc));
    $dx_ingreso = rr_filas($link,
        "SELECT dp.diagnostico_presuntivo AS texto, pa.patologia, pa.cie FROM diagnostico_presuntivo dp
      LEFT JOIN patologia pa ON pa.idpatologia = dp.idpatologia WHERE dp.idreferencia_hc = ? ORDER BY dp.iddiagnostico_presuntivo",
        'i', array($idreferencia_hc));
    $dx_egreso = rr_filas($link,
        "SELECT de.diagnostico_egreso AS texto, pa.patologia, pa.cie FROM diagnostico_egreso de
      LEFT JOIN patologia pa ON pa.idpatologia = de.idpatologia WHERE de.idreferencia_hc = ? ORDER BY de.iddiagnostico_egreso",
        'i', array($idreferencia_hc));
    // Signos de alta de ESTA contrarreferencia (CREF); registros antiguos sin vínculo: el último de la atención sin dueño
    $sv = cr_fila($link,
        "SELECT talla, peso, imc, temperatura, frec_cardiaca, frec_respiratoria, presion_arterial, presion_arterial_d, saturacion
           FROM signo_vital_psafci
          WHERE idnombre = ? AND idatencion_psafci <=> ?
            AND ((idreferencia_hc = ? AND origen_ref = 'CREF') OR idreferencia_hc IS NULL)
          ORDER BY (idreferencia_hc IS NOT NULL) DESC, idsigno_vital_psafci DESC LIMIT 1",
        'iii', array((int)$r['idnombre'], $r['idatencion_psafci'] === null ? null : (int)$r['idatencion_psafci'], $idreferencia_hc));
}
/** Campo de solo lectura con la misma presentación que mostrar_referencia_hc.php (título azul + casilla gris). */
function mc_campo($etiqueta, $valor, $col = 'col-sm-4')
{
    return '<div class="' . $col . '"><h6 class="text-primary">' . cr_h($etiqueta) . ':</h6>'
         . '<input type="text" class="form-control" value="' . cr_h(trim((string)$valor)) . '" disabled></div>';
}
/** Tarjeta de texto largo (título numerado + área de texto gris). */
function mc_texto($titulo, $valor)
{
    return '<div class="card shadow mb-4"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">' . cr_h($titulo) . '</h6></div>'
         . '<div class="card-body"><div class="form-group row mb-0"><div class="col-sm-12">'
         . '<textarea class="form-control" rows="3" disabled>' . cr_h(trim((string)$valor)) . '</textarea>'
         . '</div></div></div></div>';
}
/** Diagnósticos: texto a la izquierda y CIE-10 a la derecha (como en mostrar_referencia_hc.php). */
function mc_dx($filas, $titulo_texto)
{
    if (!$filas) {
        return '<p class="text-gray-500 mb-0">Sin diagnósticos registrados.</p>';
    }
    $h = '';
    foreach ($filas as $d) {
        $cie = trim((string)$d['cie']) !== '' ? trim($d['patologia'] . ' - ' . $d['cie']) : '';
        $h .= '<div class="form-group row"><div class="col-sm-6"><h6 class="m-0 font-weight-bold text-primary">' . cr_h($titulo_texto) . '</h6>'
            . '<textarea class="form-control" rows="3" disabled>' . cr_h($d['texto']) . '</textarea></div>'
            . '<div class="col-sm-6"><h6 class="m-0 font-weight-bold text-primary">CIE - 10</h6>'
            . '<input type="text" class="form-control" value="' . cr_h($cie) . '" disabled></div></div>';
    }
    return $h;
}
$f = function ($fecha) { return trim((string)$fecha) !== '' ? date('d/m/Y', strtotime($fecha)) : ''; };
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SISTEMA MEDI-SAFCI</title>

    <!-- Custom fonts for this template -->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <!-- Custom styles for this template -->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">

    <!-- Custom styles for this page -->
    <link href="../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/jquery-ui.min.css">
    <link rel="stylesheet" href="../css/boton_mic.css">
    <?php echo resumen_referencia_css(); // signos vitales en chips ?>

</head>

<body id="page-top">

    <!-- Page Wrapper -->
<div id="wrapper">

    <!-- Sidebar -->
    <?php include("../menu.php");?>
    <!-- End of Sidebar -->

    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">

        <!-- Main Content -->
        <div id="content">

            <!-- Topbar -->
            <?php include("../top_bar.php"); ?>
            <!-- End of Topbar -->

            <!-- Begin Page Content -->

            <body class="bg-gradient-primary">

            <div class="container">
                    </br>
                <!-- BEGIN aqui va el comntenido de la pagina ---->

                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                            <div class="text-center">
                            <h6 class="text-info"><a onclick="history.back();"><- VOLVER</a></h6>
                            <hr>
                        <div class="text-center">
                        <h4 class="m-0 font-weight-bold text-primary">CONTRARREFERENCIA</h4>
                        <?php if ($r) { ?><h4 class="m-0 font-weight-bold text-primary"><?php echo cr_h($r['codigo']); ?></h4><?php } ?>
                        </div>
                    </div>
                    <div class="card-body">

                    <?php if (!$acceso || !$r) { ?>
                        <div class="alert alert-danger mb-0">No se encontró la referencia o no tiene acceso a ella.</div>
                    <?php } elseif (!$es_contra) { ?>
                        <div class="alert alert-warning mb-0">Esta referencia todavía no tiene contrarreferencia.</div>
                    <?php } else { ?>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3 pd-encabezado">
                                <h6 class="m-0 font-weight-bold text-primary">1.- IDENTIFICACIÓN DEL PACIENTE</h6>
                                <?php echo pd_botones($link, $r['idnombre'], array("corte" => pd_corte_referencia($link, $idreferencia_hc))); // Documentos del paciente (solo ver) ?>
                            </div>
                            <div class="card-body">
                                <div class="form-group row">
                                    <?php
                                    $edad = '';
                                    if (trim((string)$r['fecha_nac']) !== '') {
                                        $edad = (string)(new DateTime($r['fecha_nac']))->diff(new DateTime())->y;
                                    }
                                    echo mc_campo('CÉDULA DE IDENTIDAD', $r['ci'] === '0' ? '' : $r['ci'], 'col-sm-3');
                                    echo mc_campo('NOMBRES', $r['nombre'], 'col-sm-3');
                                    echo mc_campo('PRIMER APELLIDO', $r['paterno'], 'col-sm-3');
                                    echo mc_campo('SEGUNDO APELLIDO', $r['materno'], 'col-sm-3');
                                    ?>
                                </div>
                                <div class="form-group row mb-0">
                                    <?php
                                    echo mc_campo('GÉNERO', $r['genero'], 'col-sm-3');
                                    echo mc_campo('FECHA DE NACIMIENTO', $f($r['fecha_nac']), 'col-sm-3');
                                    echo mc_campo('EDAD', $edad, 'col-sm-2');
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">2.- DATOS DEL ESTABLECIMIENTO DE SALUD QUE CONTRARREFIERE</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group row">
                                    <?php
                                    echo mc_campo('ESTABLECIMIENTO DE SALUD', $r['eess_cref'], 'col-sm-6');
                                    echo mc_campo('NIVEL / TIPO', trim($r['nivel_cref'] . ' / ' . $r['tipo_cref'], ' /'), 'col-sm-6');
                                    ?>
                                </div>
                                <div class="form-group row">
                                    <?php
                                    echo mc_campo('MUNICIPIO', $r['municipio_cref']);
                                    echo mc_campo('SERVICIO', $r['especialidad_medica']);
                                    echo mc_campo('TEL/CEL DEL ESTABLECIMIENTO', $r['tel_establecimiento_cref']);
                                    ?>
                                </div>
                                <div class="form-group row mb-0">
                                    <?php
                                    echo mc_campo('FECHA / HORA', $vuelta ? trim($f($vuelta['fecha_deriva']) . ' ' . $vuelta['hora_deriva']) : '');
                                    echo mc_campo('ESPECIALISTA QUE ADMITIÓ', $ida ? $ida['especialista'] : '');
                                    echo mc_campo('REGISTRADA POR', $registra ? $registra['medico'] : '');
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">3.- CALIFICACIÓN POR EL ESTABLECIMIENTO RECEPTOR</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group row mb-0">
                                    <?php
                                    echo mc_campo('ADECUADA', $r['adecuada']);
                                    echo mc_campo('JUSTIFICADA', $r['justificada']);
                                    echo mc_campo('OPORTUNA', $r['oportuna']);
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">4.- DATOS CLÍNICOS DE ALTA</h6>
                            </div>
                            <div class="card-body">
                                <?php
                                // Signos vitales de alta con la misma presentación que "2.- DATOS CLÍNICOS Y SIGNOS VITALES" de mostrar_referencia_hc.php
                                $sv_v = function ($k) use ($sv) { return $sv && isset($sv[$k]) ? cr_h($sv[$k]) : ''; };
                                ?>
                                <div class="form-group row">
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">DÍAS DE INTERNACIÓN </br>[días]:</h6>
                                        <input type="text" class="form-control" value="<?php echo cr_h($r['dias_internacion_ref']);?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">TALLA </br>[Centímetros]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('talla');?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">PESO </br>[kg]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('peso');?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">TEMPERATURA</br>[°C]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('temperatura');?>" disabled>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">FRECUENCIA CARDIACA </br>[lpm]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('frec_cardiaca');?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">FRECUENCIA RESPIRATORIA </br>[cpm]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('frec_respiratoria');?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">SATURACIÓN</br>[% O2]:</h6>
                                        <input type="text" class="form-control" value="<?php echo $sv_v('saturacion');?>" disabled>
                                    </div>
                                    <div class="col-sm-3">
                                    <h6 class="text-primary">PRESIÓN ARTERIAL</br>[mmHg]:</h6>
                                        <input type="text" class="form-control" placeholder="Sistólica" value="<?php echo $sv_v('presion_arterial');?>" disabled>
                                        </br>
                                        <input type="text" class="form-control" placeholder="Diastólica" value="<?php echo $sv_v('presion_arterial_d');?>" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">5.- DIAGNÓSTICOS DE INGRESO</h6>
                            </div>
                            <div class="card-body"><?php echo mc_dx($dx_ingreso, 'DIAGNÓSTICO PRESUNTIVO'); ?></div>
                        </div>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">6.- DIAGNÓSTICOS DE EGRESO SEGÚN CIE - 10</h6>
                            </div>
                            <div class="card-body"><?php echo mc_dx($dx_egreso, 'DIAGNÓSTICO DE EGRESO'); ?></div>
                        </div>

                        <?php
                        echo mc_texto('7.- EVOLUCIÓN, COMPLICACIONES', $r['evolucion_complicacion']);
                        echo mc_texto('8.- EXÁMENES COMPLEMENTARIOS DE DIAGNÓSTICO', $r['examenes_complementarios_egreso']);
                        echo mc_texto('9.- OTROS EXÁMENES O INTERCONSULTAS', $r['otros_examenes']);
                        echo mc_texto('10.- TRATAMIENTOS REALIZADOS', $r['tratamientos_realizados']);
                        echo mc_texto('11.- RECOMENDACIONES PARA EL PACIENTE', $r['recomendaciones_paciente']);
                        echo mc_texto('12.- OTROS ANEXOS O ESTUDIOS PENDIENTES', $r['otros_anexos']);
                        echo mc_texto('13.- OBSERVACIONES / RECOMENDACIONES A LA CONTRARREFERENCIA', $r['observaciones_recomendaciones']);
                        ?>

                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">14.- ESTABLECIMIENTO DE SALUD AL QUE SE REALIZA LA CONTRARREFERENCIA</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group row">
                                    <?php
                                    echo mc_campo('ESTABLECIMIENTO DE SALUD', $r['eess_origen']);
                                    echo mc_campo('MUNICIPIO', $r['municipio_origen']);
                                    echo mc_campo('NIVEL DEL ESTABLECIMIENTO', trim($r['nivel_origen'] . ' / ' . $r['tipo_origen'], ' /'));
                                    ?>
                                </div>
                                <div class="form-group row">
                                    <?php
                                    echo mc_campo('RED DE SALUD', $r['red_origen'], 'col-sm-3');
                                    echo mc_campo('SE CONTACTÓ AL ESTABLECIMIENTO', $r['contacto_eess_cref'], 'col-sm-3');
                                    echo mc_campo('POR TELESALUD', $r['por_telesalud'], 'col-sm-3');
                                    $recibida = $vuelta && $vuelta['admitido'] === 'SI';
                                    echo mc_campo('RECIBIDA POR EL ORIGEN', $vuelta ? ($recibida ? 'SI · ' . trim($f($vuelta['fecha_admision']) . ' ' . $vuelta['hora_admision']) : 'PENDIENTE') : '', 'col-sm-3');
                                    ?>
                                </div>
                                <?php if (trim((string)$r['por_telesalud']) === 'SI') { ?>
                                <div class="form-group row">
                                    <?php
                                    $sitio = (string)$r['atencion_sitio'];
                                    echo mc_campo('TIEMPO', $r['tiempo_ts']);
                                    echo mc_campo('ATENCIÓN EN SITIO', $sitio === '1' ? 'SI' : $sitio);
                                    echo mc_campo('TIPO DE TELEINTERCONSULTA', $r['tipo_teleinterconsulta']);
                                    ?>
                                </div>
                                <?php } ?>
                                <hr>
                                <div class="form-group row mb-0">
                                    <?php
                                    echo mc_campo('CONTACTO DEL ESTABLECIMIENTO DE SALUD QUE RECIBE LA CONTRARREFERENCIA', $r['contacto_contraref'], 'col-sm-6');
                                    echo mc_campo('NOMBRE DEL ACOMPAÑANTE, FAMILIAR Y OTROS', $r['nombre_acompanante_cref'], 'col-sm-6');
                                    ?>
                                </div>
                            </div>
                        </div>

                        <?php
                        // Adjuntos de la contrarreferencia: tarjeta compartida (comun/inc_visor_adjunto.php); solo aparece si se adjuntó
                        include_once(__DIR__ . "/../comun/inc_visor_adjunto.php");
                        echo va_tarjeta($r['file_contra_ref'], 'CREF');
                        ?>

                        <!-- Botones en una fila, todos del mismo tamaño: D7, D7a y VER REFERENCIA -->
                        <style>
                            /* Todos los botones con el ancho del texto más largo, juntos y centrados; en pantallas angostas, uno debajo de otro */
                            .botones-fila { display: inline-grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .75rem; }
                            .botones-fila .btn-icon-split { width: 100%; }
                            .botones-fila .btn-icon-split .text { flex: 1; text-align: center; }
                            @media (max-width: 767.98px) { .botones-fila { grid-auto-flow: row; } }
                        </style>
                        <div class="text-center mb-3">
                            <div class="botones-fila">
                                <a class="btn btn-success btn-icon-split" href="../referencia_safci/imprime_formulario_d7.php?idreferencia_hc=<?php echo $idreferencia_hc;?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">
                                <span class="icon text-white-50"><i class="fas fa-book"></i></span>
                                <span class="text">IMPRIMIR FORMULARIO D7</span>
                                </a>
                                <a class="btn btn-info btn-icon-split" href="../referencia_safci/imprime_formulario_d7a.php?idreferencia_hc=<?php echo $idreferencia_hc;?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">
                                <span class="icon text-white-50"><i class="fas fa-book"></i></span>
                                <span class="text">IMPRIMIR FORMULARIO D7a</span>
                                </a>
                                <a class="btn btn-primary btn-icon-split" href="mostrar_referencia_hc.php?id=<?php echo $idreferencia_hc;?>">
                                <span class="icon text-white-50"><i class="fas fa-hospital"></i></span>
                                <span class="text">VER REFERENCIA</span>
                                </a>
                            </div>
                        </div>

                    <?php } ?>
                    </div>
                </div>

                <!-- END aqui va el comntenido de la pagina ---->

            </div>

                    <div class="text-center">
                        <a class="small" href="#">PROGRAMA SAFCI - MI SALUD</a>
                    </div>
                    <div class="text-center">
                        <a class="small" href="#">Ministerio de Salud y Deportes</a>
                    </div>
                    </br>
                        <!-- Logout Modal begin -->
                        <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="exampleModalLabel">¿ESTA SEGURO DE SALIR?</h5>
                                        <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">Seleccione la opcion Salir para cerrar sesion tendrá que volver a introducir su password.</div>
                                    <div class="modal-footer">
                                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                                        <a class="btn btn-primary" href="../salir.php">Salir de Sistema</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Logout Modal end-->

        </div>
    </div>
</div>
<!-- END aqui va el comntenido de la pagina ---->

    <!-- Bootstrap core JavaScript-->
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="../js/sb-admin-2.min.js"></script>
<?php include(__DIR__ . "/../comun/boton_subir.php"); ?>
</body>
</html>
