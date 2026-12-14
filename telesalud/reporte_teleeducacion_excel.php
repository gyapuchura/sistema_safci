<?php
include("../cabf.php");
include("../inc.config.php");

// =========================================================================
// EXTRACTO EXCEL DE TELEEDUCACIÓN (Extractos de Telesalud y consolidado de Teleeducación)
//   1. Encabezado: periodo, lugar filtrado y fecha de emisión
//   2. Resumen por tipo: sesiones, horas y participantes por género
//   3. Una tabla por tipo, una fila por sesión, con SUS grupos (perfiles o grupos etarios) por género
// Todo se arma desde los catálogos: un tipo, grupo o género nuevo aparece solo.
// Mismos filtros y alcance que el consolidado: periodo por fecha de la sesión, lugar y médico (quien registró la sesión).
// =========================================================================
define('TM_SOLO_ALCANCE', true);
include("inc_telemedicina.php");
include("../promocion_safci/inc_teleeducacion.php");
date_default_timezone_set('America/La_Paz');

$es_fecha = function ($f) { return is_string($f) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f) !== false; };
$inicio       = isset($_POST['inicio']) && $es_fecha($_POST['inicio']) ? $_POST['inicio'] : date('Y-m-01');
$finalizacion = isset($_POST['finalizacion']) && $es_fecha($_POST['finalizacion']) ? $_POST['finalizacion'] : date('Y-m-d');
if ($finalizacion < $inicio) { list($inicio, $finalizacion) = [$finalizacion, $inicio]; }
$post = function ($k) { return isset($_POST[$k]) ? (string)$_POST[$k] : ''; };

// El departamento y municipio del lugar de trabajo se aplican aunque se cambien los datos enviados;
// un médico fuera del alcance deja el reporte vacío ('0') en vez de traer a todos
$f = tm_forzar_alcance($link, ['iddepartamento' => $post('iddepartamento'), 'idmunicipio' => $post('idmunicipio'), 'idestablecimiento' => $post('idestablecimiento'), 'idusuario_medico' => $post('idusuario_medico')], '0');
$where = te_where($link, $inicio, $finalizacion, $f);
$cat = te_catalogos($link);

// Nombre del lugar filtrado (para el encabezado)
$nombre_de = function ($sql) use ($link) { $r = mysqli_query($link, $sql); $x = $r ? mysqli_fetch_row($r) : null; return $x ? mb_strtoupper(trim($x[0])) : ''; };
$lugar_txt = 'TODO EL PAÍS';
if ($f['idestablecimiento'] !== '') { $lugar_txt = 'ESTABLECIMIENTO: ' . $nombre_de("SELECT establecimiento_salud FROM establecimiento_salud WHERE idestablecimiento_salud = '" . (int)$f['idestablecimiento'] . "'"); }
elseif ($f['idmunicipio'] !== '') { $lugar_txt = 'MUNICIPIO: ' . $nombre_de("SELECT municipio FROM municipios WHERE idmunicipio = '" . (int)$f['idmunicipio'] . "'"); }
elseif ($f['iddepartamento'] !== '') { $lugar_txt = 'DEPARTAMENTO: ' . $nombre_de("SELECT departamento FROM departamento WHERE iddepartamento = '" . (int)$f['iddepartamento'] . "'"); }
if ($f['idusuario_medico'] !== '') {
    $lugar_txt .= ' · MÉDICO: ' . $nombre_de("SELECT CONCAT_WS(' ', n.nombre, n.paterno, n.materno) FROM usuarios u INNER JOIN nombre n ON n.idnombre = u.idnombre WHERE u.idusuario = '" . (int)$f['idusuario_medico'] . "'");
}

// Participantes por sesión, grupo, detalle (caja / especialidad; 0 = sin detalle) y género:
//   $part [idsesion => ["idgrupo:iddetalle" => [idgenero => n]]]   y   $datos_tipo [idtipo => [idgrupo => [iddetalle => [idgenero => n]]]] (totales del periodo)
$part = []; $datos_tipo = [];
$res = mysqli_query($link, "SELECT a.idteleeducacion, t.idtipo_teleeducacion, a.idgrupo_asistente_te, " . te_col_detalle($link) . ", a.idgenero, a.cantidad FROM teleeducacion t
    INNER JOIN teleeducacion_asistente a ON a.idteleeducacion = t.idteleeducacion WHERE $where");
while ($r = mysqli_fetch_row($res)) {
    list($ids, $idt_, $g, $d, $gen, $n) = array_map('intval', $r);
    $part[$ids][$g . ':' . $d][$gen] = $n;
    $datos_tipo[$idt_][$g][$d][$gen] = (isset($datos_tipo[$idt_][$g][$d][$gen]) ? $datos_tipo[$idt_][$g][$d][$gen] : 0) + $n;
}
// Recursos usados por sesión (en el orden del catálogo)
$recursos = [];
$res = mysqli_query($link, "SELECT tr.idteleeducacion, tr.idrecurso_teleeducacion FROM teleeducacion t
    INNER JOIN teleeducacion_recurso tr ON tr.idteleeducacion = t.idteleeducacion
    INNER JOIN recurso_teleeducacion rc ON rc.idrecurso_teleeducacion = tr.idrecurso_teleeducacion
    WHERE $where ORDER BY rc.orden, rc.idrecurso_teleeducacion");
while ($r = mysqli_fetch_row($res)) { $recursos[(int)$r[0]][] = te_nombre($cat['recursos'], $r[1]); }

// Sesiones agrupadas por tipo
$por_tipo = [];
$res = mysqli_query($link, "SELECT t.*, d.departamento, m.municipio, es.establecimiento_salud, n.nombre, n.paterno, n.materno
    FROM teleeducacion t
    INNER JOIN establecimiento_salud es ON es.idestablecimiento_salud = t.idestablecimiento_salud
    LEFT JOIN municipios m ON m.idmunicipio = t.idmunicipio
    LEFT JOIN departamento d ON d.iddepartamento = t.iddepartamento
    LEFT JOIN usuarios u ON u.idusuario = t.idusuario
    LEFT JOIN nombre n ON n.idnombre = u.idnombre
    WHERE $where ORDER BY t.fecha_sesion, t.idteleeducacion");
while ($s = mysqli_fetch_assoc($res)) { $por_tipo[(int)$s['idtipo_teleeducacion']][] = $s; }

// Tipos del extracto: los activos y los que tengan sesiones en el periodo
$tipos = [];
foreach ($cat['tipos'] as $idt => $tp) { if ($tp['activo'] || isset($por_tipo[$idt])) { $tipos[$idt] = $tp; } }

$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$f_corta = function ($x) { $t = strtotime((string)$x); return $t ? date('d/m/Y', $t) : ''; };
$generos = $cat['generos'];
$n_gen = count($generos);

header('Content-type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename=EXTRACTO_TELEEDUCACION_' . date('Y-m-d') . '.xls');
header('Pragma: no-cache');
header('Expires: 0');
tm_salida_excel_compacta();
?>
<html>
<head>
<meta charset="utf-8">
<style>
  td, th { font-family: Arial; font-size: 10pt; vertical-align: middle; }
  .titulo { font-size: 14pt; font-weight: bold; background: #224abe; color: #ffffff; text-align: center; }
  .meta { text-align: left; color: #34353d; }
  .seccion { font-size: 12pt; font-weight: bold; color: #ffffff; text-align: left; }
  .cab { font-weight: bold; text-align: center; background: #eaecf4; color: #34353d; }
  .cab-grupo { font-weight: bold; text-align: center; color: #34353d; }
  .total td { font-weight: bold; background: #eaecf4; }
  .n { text-align: center; }
  .txt { mso-number-format: "\@"; }
</style>
</head>
<body>
<?php
// Columnas fijas de cada tabla de tipo (sin las de participantes)
$fijas_ini = ['N°', 'CÓDIGO', 'DEPARTAMENTO', 'MUNICIPIO', 'ESTABLECIMIENTO', 'TIPO DE ACTIVIDAD', 'NOMBRE DE LA ACTIVIDAD', 'FECHA SESIÓN', 'DURACIÓN (H:MIN)', 'MODALIDAD', 'MEDIO DIGITAL'];
// Nivel de telesalud de quien registró (copiado en la sesión): columna antes de REGISTRADO POR
$ver_niveles = te_niveles_activos($link);
$fijas_fin = $ver_niveles ? ['NIVEL TELESALUD', 'REGISTRADO POR', 'FECHA REGISTRO', 'HORA', 'MODIFICADO'] : ['REGISTRADO POR', 'FECHA REGISTRO', 'HORA', 'MODIFICADO'];
// Columnas de participantes de cada tipo (filas de te_filas_reporte):
//   grupos de la tabla fija: siempre; perfiles del buscador y cada caja / especialidad: solo si tienen datos en el periodo
$cols_tipo = [];
foreach ($tipos as $idt => $tp) {
    $cols_tipo[$idt] = array_values(array_filter(te_filas_reporte($cat, $idt, isset($datos_tipo[$idt]) ? $datos_tipo[$idt] : [], true), function ($f) use ($cat) {
        return $f['total'] > 0 || ($cat['grupos'][$f['idgrupo']]['captura'] === 'TABLA' && !te_requiere_detalle($cat, $f['idgrupo']));
    }));
}
$ancho_max = 0;
foreach ($tipos as $idt => $tp) {
    $ancho_max = max($ancho_max, count($fijas_ini) + ($tp['requiere_recursos'] ? 1 : 0) + (count($cols_tipo[$idt]) + 1) * $n_gen + 1 + count($fijas_fin));
}
$ancho_max = max($ancho_max, 6);
?>
<table border="1">
    <tr><th colspan="<?php echo $ancho_max; ?>" class="titulo">EXTRACTO DE TELEEDUCACIÓN - PROGRAMA NACIONAL DE TELESALUD - MINISTERIO DE SALUD Y DEPORTES</th></tr>
    <tr><td colspan="<?php echo $ancho_max; ?>" class="meta"><b>Periodo (fecha de la sesión):</b> <?php echo $f_corta($inicio); ?> al <?php echo $f_corta($finalizacion); ?> &nbsp;·&nbsp; <b>Lugar:</b> <?php echo $h($lugar_txt); ?> &nbsp;·&nbsp; <b>Emitido:</b> <?php echo date('d/m/Y H:i'); ?></td></tr>
    <tr><td colspan="<?php echo $ancho_max; ?>"></td></tr>

    <!-- ===================== RESUMEN POR TIPO ===================== -->
    <tr><td colspan="<?php echo $ancho_max; ?>" class="seccion" style="background: #4e73df;">RESUMEN POR TIPO DE TELEEDUCACIÓN</td></tr>
    <tr>
        <th class="cab">TIPO</th><th class="cab">SESIONES</th><th class="cab">HORAS (H:MIN)</th>
        <?php foreach ($generos as $gen) { ?><th class="cab"><?php echo $h($gen); ?></th><?php } ?>
        <th class="cab">TOTAL PARTICIPANTES</th>
    </tr>
    <?php $tot_res = ['s' => 0, 'h' => 0, 'p' => 0, 'g' => array_fill_keys(array_keys($generos), 0)];
    foreach ($tipos as $idt => $tp) {
        $lista = isset($por_tipo[$idt]) ? $por_tipo[$idt] : [];
        $hrs = 0; $pt = 0; $pg = array_fill_keys(array_keys($generos), 0);
        foreach ($lista as $s) {
            $hrs += (int)$s['duracion_minutos']; $pt += (int)$s['asistentes'];
            if (isset($part[(int)$s['idteleeducacion']])) { foreach ($part[(int)$s['idteleeducacion']] as $porg) { foreach ($porg as $idg => $c) { if (isset($pg[$idg])) { $pg[$idg] += $c; } } } }
        }
        $tot_res['s'] += count($lista); $tot_res['h'] += $hrs; $tot_res['p'] += $pt;
        foreach ($pg as $idg => $c) { $tot_res['g'][$idg] += $c; } ?>
    <tr>
        <td style="color: <?php echo $h($tp['color_hex']); ?>; font-weight: bold;"><?php echo $h($tp['nombre']); ?></td>
        <td class="n"><?php echo count($lista); ?></td>
        <td class="n txt"><?php echo te_hm($hrs); ?></td>
        <?php foreach ($pg as $c) { ?><td class="n"><?php echo $c; ?></td><?php } ?>
        <td class="n"><b><?php echo $pt; ?></b></td>
    </tr>
    <?php } ?>
    <tr class="total">
        <td>TOTAL</td><td class="n"><?php echo $tot_res['s']; ?></td><td class="n txt"><?php echo te_hm($tot_res['h']); ?></td>
        <?php foreach ($tot_res['g'] as $c) { ?><td class="n"><?php echo $c; ?></td><?php } ?>
        <td class="n"><?php echo $tot_res['p']; ?></td>
    </tr>

    <?php
    // ===================== RESUMEN POR NIVEL DE TELESALUD =====================
    // Sesiones, horas y participantes de cada tipo según el nivel de quien registró. Clave 0 = sin nivel / otro personal
    if ($ver_niveles) {
        $res_niv = [];
        foreach ($por_tipo as $idt => $lista) {
            foreach ($lista as $s) {
                $kn = isset($s['idnivel_telesalud']) && $s['idnivel_telesalud'] !== null ? (int)$s['idnivel_telesalud'] : 0;
                if (!isset($res_niv[$kn][$idt])) { $res_niv[$kn][$idt] = ['s' => 0, 'h' => 0, 'p' => 0]; }
                $res_niv[$kn][$idt]['s']++; $res_niv[$kn][$idt]['h'] += (int)$s['duracion_minutos']; $res_niv[$kn][$idt]['p'] += (int)$s['asistentes'];
            }
        }
        $cero = ['s' => 0, 'h' => 0, 'p' => 0];
        $tot_niv = []; foreach ($tipos as $idt => $tp) { $tot_niv[$idt] = $cero; } $tot_niv[-1] = $cero;
    ?>
    <tr><td colspan="<?php echo $ancho_max; ?>"></td></tr>
    <tr><td colspan="<?php echo $ancho_max; ?>" class="seccion" style="background: #4e73df;">RESUMEN POR NIVEL DE TELESALUD (SEGÚN QUIEN REGISTRÓ LA SESIÓN)</td></tr>
    <tr>
        <th class="cab" rowspan="2">NIVEL</th>
        <?php foreach ($tipos as $tp) { ?><th class="cab-grupo" colspan="3" style="background: <?php echo $h($tp['color_hex']); ?>; color: #ffffff;"><?php echo $h($tp['nombre']); ?></th><?php } ?>
        <th class="cab" colspan="3">TOTAL</th>
    </tr>
    <tr>
        <?php for ($i = 0; $i <= count($tipos); $i++) { ?><th class="cab">SESIONES</th><th class="cab">HORAS (H:MIN)</th><th class="cab">PARTICIPANTES</th><?php } ?>
    </tr>
    <?php foreach (te_niveles_resumen($link, $res_niv) as $kn => $sigla) { $fila_t = $cero; ?>
    <tr>
        <td><b><?php echo $h($sigla); ?></b></td>
        <?php foreach ($tipos as $idt => $tp) { $c = isset($res_niv[$kn][$idt]) ? $res_niv[$kn][$idt] : $cero;
            foreach (['s', 'h', 'p'] as $k) { $fila_t[$k] += $c[$k]; $tot_niv[$idt][$k] += $c[$k]; } ?>
        <td class="n"><?php echo $c['s']; ?></td><td class="n txt"><?php echo te_hm($c['h']); ?></td><td class="n"><?php echo $c['p']; ?></td>
        <?php } foreach (['s', 'h', 'p'] as $k) { $tot_niv[-1][$k] += $fila_t[$k]; } ?>
        <td class="n"><b><?php echo $fila_t['s']; ?></b></td><td class="n txt"><b><?php echo te_hm($fila_t['h']); ?></b></td><td class="n"><b><?php echo $fila_t['p']; ?></b></td>
    </tr>
    <?php } ?>
    <tr class="total">
        <td>TOTAL</td>
        <?php foreach ($tot_niv as $c) { ?><td class="n"><?php echo $c['s']; ?></td><td class="n txt"><?php echo te_hm($c['h']); ?></td><td class="n"><?php echo $c['p']; ?></td><?php } ?>
    </tr>
    <?php } ?>

    <?php
    // ===================== PARTICIPANTES POR PERFIL / ESPECIALIDAD / CAJA (o grupo etario) Y GÉNERO =====================
    // Una fila por cada perfil, especialidad o caja con participantes en el periodo; subtotal de los grupos con detalle
    ?>
    <tr><td colspan="<?php echo $ancho_max; ?>"></td></tr>
    <tr><td colspan="<?php echo $ancho_max; ?>" class="seccion" style="background: #4e73df;">PARTICIPANTES POR PERFIL PROFESIONAL / ESPECIALIDAD / CAJA Y POR GRUPO ETARIO, SEGÚN GÉNERO</td></tr>
    <?php foreach ($tipos as $idt => $tp) {
        $filas_res = array_values(array_filter(te_filas_reporte($cat, $idt, isset($datos_tipo[$idt]) ? $datos_tipo[$idt] : []), function ($f) { return $f['total'] > 0; }));
        $suma_tipo = array_fill_keys(array_keys($generos), 0); ?>
    <tr>
        <th class="cab" style="background: <?php echo $h($tp['color_hex']); ?>; color: #ffffff; text-align: left;"><?php echo $h($tp['nombre'] . ' - ' . mb_strtoupper($tp['etiqueta_grupo'])); ?></th>
        <?php foreach ($generos as $gen) { ?><th class="cab"><?php echo $h($gen); ?></th><?php } ?><th class="cab">TOTAL</th>
    </tr>
    <?php if (!$filas_res) { ?>
    <tr><td colspan="<?php echo $n_gen + 2; ?>">Sin participantes en el periodo.</td></tr>
    <?php continue; }
    foreach ($filas_res as $i => $f) {
        foreach ($f['porg'] as $idg => $c) { $suma_tipo[$idg] += $c; } ?>
    <tr>
        <td><?php echo $h(mb_strtoupper(te_etiqueta($cat, $f['idgrupo'], $f['iddetalle'], ' › '))); ?></td>
        <?php foreach ($f['porg'] as $c) { ?><td class="n"><?php echo $c; ?></td><?php } ?><td class="n"><b><?php echo $f['total']; ?></b></td>
    </tr>
    <?php
        // Subtotal al terminar las filas de un grupo con detalle (cajas, especialistas) que tiene más de una fila
        $siguiente = isset($filas_res[$i + 1]) ? $filas_res[$i + 1]['idgrupo'] : null;
        if ($f['detalle'] !== '' && $siguiente !== $f['idgrupo']) {
            $del_grupo = array_filter($filas_res, function ($x) use ($f) { return $x['idgrupo'] === $f['idgrupo']; });
            if (count($del_grupo) > 1) {
                $sub = array_fill_keys(array_keys($generos), 0);
                foreach ($del_grupo as $x) { foreach ($x['porg'] as $idg => $c) { $sub[$idg] += $c; } } ?>
    <tr class="total">
        <td>SUBTOTAL <?php echo $h(mb_strtoupper(implode(' › ', array_filter([$f['enc'], $f['grupo']], 'strlen')))); ?></td>
        <?php foreach ($sub as $c) { ?><td class="n"><?php echo $c; ?></td><?php } ?><td class="n"><?php echo array_sum($sub); ?></td>
    </tr>
    <?php } } } ?>
    <tr class="total">
        <td>TOTAL <?php echo $h($tp['nombre']); ?></td>
        <?php foreach ($suma_tipo as $c) { ?><td class="n"><?php echo $c; ?></td><?php } ?><td class="n"><?php echo array_sum($suma_tipo); ?></td>
    </tr>
    <?php } ?>

    <?php
    // ===================== UNA TABLA POR TIPO =====================
    foreach ($tipos as $idt => $tp) {
        $lista = isset($por_tipo[$idt]) ? $por_tipo[$idt] : [];
        // Columnas de participantes: ["idgrupo:iddetalle", nombre completo ("MÉDICOS GENERALES - CAJAS - CAJA NACIONAL DE SALUD"), '']
        $cols = [];
        foreach ($cols_tipo[$idt] as $fl) { $cols[] = [$fl['clave'], te_etiqueta($cat, $fl['idgrupo'], $fl['iddetalle'], ' - '), '']; }
        $fijas = $fijas_ini; if ($tp['requiere_recursos']) { $fijas[] = 'RECURSOS USADOS'; }
        // En Excel no hay transparencias: el encabezado de los grupos usa el color del tipo mezclado con blanco
        $mezcla = function ($hex, $p) { $c = []; for ($i = 1; $i < 7; $i += 2) { $c[] = (int)round(hexdec(substr($hex, $i, 2)) * $p + 255 * (1 - $p)); } return vsprintf('#%02x%02x%02x', $c); };
        $fondo_cab = $mezcla($tp['color_hex'], .25);
    ?>
    <tr><td colspan="<?php echo $ancho_max; ?>"></td></tr>
    <tr><td colspan="<?php echo $ancho_max; ?>" class="seccion" style="background: <?php echo $h($tp['color_hex']); ?>;"><?php echo $h($tp['nombre']); ?> &nbsp;·&nbsp; <?php echo count($lista) . (count($lista) === 1 ? ' SESIÓN' : ' SESIONES'); ?> &nbsp;·&nbsp; <?php echo $h($tp['titulo_asistentes']); ?></td></tr>
    <?php if (!$lista) { ?>
    <tr><td colspan="<?php echo $ancho_max; ?>">Sin sesiones en el periodo.</td></tr>
    <?php continue; } ?>
    <tr>
        <?php foreach ($fijas as $c) { ?><th class="cab" rowspan="2"><?php echo $h($c); ?></th><?php } ?>
        <?php foreach ($cols as $c) { ?><th class="cab-grupo" colspan="<?php echo $n_gen; ?>" style="background: <?php echo $fondo_cab; ?>;"><?php echo $h(mb_strtoupper(($c[2] !== '' ? $c[2] . ' - ' : '') . $c[1])); ?></th><?php } ?>
        <th class="cab-grupo" colspan="<?php echo $n_gen + 1; ?>" style="background: <?php echo $fondo_cab; ?>;">TOTAL PARTICIPANTES</th>
        <?php foreach ($fijas_fin as $c) { ?><th class="cab" rowspan="2"><?php echo $h($c); ?></th><?php } ?>
    </tr>
    <tr>
        <?php foreach ($cols as $c) { foreach ($generos as $gen) { ?><th class="cab"><?php echo $h(te_genero_corto($gen)); ?></th><?php } } ?>
        <?php foreach ($generos as $gen) { ?><th class="cab"><?php echo $h(te_genero_corto($gen)); ?></th><?php } ?><th class="cab">TOTAL</th>
    </tr>
    <?php $i = 0; $sum_h = 0; $sum_cols = []; $sum_gen = array_fill_keys(array_keys($generos), 0); $sum_t = 0;
    foreach ($lista as $s) { $i++; $id = (int)$s['idteleeducacion']; $sum_h += (int)$s['duracion_minutos']; $sum_t += (int)$s['asistentes'];
        $gen_ses = array_fill_keys(array_keys($generos), 0); ?>
    <tr>
        <td class="n"><?php echo $i; ?></td>
        <td class="txt"><?php echo $h($s['codigo']); ?></td>
        <td><?php echo $h(mb_strtoupper((string)$s['departamento'])); ?></td>
        <td><?php echo $h(mb_strtoupper((string)$s['municipio'])); ?></td>
        <td><?php echo $h(mb_strtoupper($s['establecimiento_salud'])); ?></td>
        <td><?php echo $h(te_nombre($cat['actividades'], $s['idactividad_teleeducacion'])); ?></td>
        <td><?php echo $h($s['nombre_actividad']); ?></td>
        <td class="n txt"><?php echo $f_corta($s['fecha_sesion']); ?></td>
        <td class="n txt"><?php echo te_hm($s['duracion_minutos']); ?></td>
        <td><?php echo $h(te_nombre($cat['modalidades'], $s['idmodalidad_teleeducacion'])); ?></td>
        <td><?php echo $h(te_nombre($cat['medios'], $s['idmedio_digital'])); ?></td>
        <?php if ($tp['requiere_recursos']) { ?><td><?php echo $h(isset($recursos[$id]) ? implode(', ', $recursos[$id]) : ''); ?></td><?php } ?>
        <?php foreach ($cols as $c) { foreach (array_keys($generos) as $idg) {
            $v = isset($part[$id][$c[0]][$idg]) ? $part[$id][$c[0]][$idg] : 0;
            $gen_ses[$idg] += $v; $sum_cols[$c[0]][$idg] = (isset($sum_cols[$c[0]][$idg]) ? $sum_cols[$c[0]][$idg] : 0) + $v; ?>
        <td class="n"><?php echo $v; ?></td>
        <?php } } ?>
        <?php foreach ($gen_ses as $idg => $v) { $sum_gen[$idg] += $v; ?><td class="n"><?php echo $v; ?></td><?php } ?>
        <td class="n"><b><?php echo (int)$s['asistentes']; ?></b></td>
        <?php if ($ver_niveles) { ?><td><?php echo $h(te_nivel_sigla($link, isset($s['idnivel_telesalud']) ? $s['idnivel_telesalud'] : null)); ?></td><?php } ?>
        <td><?php echo $h(mb_strtoupper(trim($s['nombre'] . ' ' . $s['paterno'] . ' ' . $s['materno']))); ?></td>
        <td class="n txt"><?php echo $f_corta($s['fecha_registro']); ?></td>
        <td class="n txt"><?php echo $h($s['hora_registro']); ?></td>
        <td class="n txt"><?php echo $s['fecha_modificacion'] ? date('d/m/Y H:i', strtotime($s['fecha_modificacion'])) : ''; ?></td>
    </tr>
    <?php } ?>
    <tr class="total">
        <td colspan="8">TOTAL <?php echo $h($tp['nombre']); ?>: <?php echo $i . ($i === 1 ? ' SESIÓN' : ' SESIONES'); ?></td>
        <td class="n txt"><?php echo te_hm($sum_h); ?></td>
        <td colspan="<?php echo count($fijas) - 9; ?>"></td>
        <?php foreach ($cols as $c) { foreach (array_keys($generos) as $idg) { ?><td class="n"><?php echo isset($sum_cols[$c[0]][$idg]) ? $sum_cols[$c[0]][$idg] : 0; ?></td><?php } } ?>
        <?php foreach ($sum_gen as $v) { ?><td class="n"><?php echo $v; ?></td><?php } ?>
        <td class="n"><?php echo $sum_t; ?></td>
        <td colspan="<?php echo count($fijas_fin); ?>"></td>
    </tr>
    <?php } ?>
</table>
</body>
</html>
