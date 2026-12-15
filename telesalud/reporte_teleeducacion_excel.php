<?php
include("../cabf.php");
include("../inc.config.php");

// =========================================================================
// EXTRACTO EXCEL DE TELEEDUCACIÓN (Extractos de Telesalud y consolidado de Teleeducación)
//   Libro con varias hojas (XML de Excel 2003):
//   1. Hoja RESUMEN: periodo, lugar y fecha de emisión; resumen por tipo, por nivel de telesalud y participantes por perfil / grupo etario
//   2. Una hoja por tipo, una fila por sesión, con SUS grupos (perfiles o grupos etarios) por género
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
$res = mysqli_query($link, "SELECT t.*, d.departamento, m.municipio, es.establecimiento_salud, n.nombre, n.paterno, n.materno,
        COALESCE((SELECT co.cargo_organigrama FROM personal pe INNER JOIN dato_laboral dl ON dl.iddato_laboral = pe.iddato_laboral
                  LEFT JOIN cargo_organigrama co ON co.idcargo_organigrama = dl.idcargo_organigrama WHERE pe.idusuario = t.idusuario ORDER BY pe.idpersonal DESC LIMIT 1),
                 (SELECT co.cargo_organigrama FROM dato_laboral dl LEFT JOIN cargo_organigrama co ON co.idcargo_organigrama = dl.idcargo_organigrama
                  WHERE dl.idusuario = t.idusuario ORDER BY dl.iddato_laboral DESC LIMIT 1)) AS cargo_organigrama_reg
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

$generos = $cat['generos'];
$n_gen = count($generos);
// Fechas DD-MM-AAAA
$f_corta = function ($x) { $t = strtotime((string)$x); return $t ? date('d-m-Y', $t) : ''; };
$emitido = date('d-m-Y H:i');
$periodo_txt = 'Periodo (fecha de la sesión): ' . $f_corta($inicio) . ' al ' . $f_corta($finalizacion) . '  ·  Lugar: ' . $lugar_txt . '  ·  Emitido: ' . $emitido;

// Columnas fijas de cada tabla de tipo (sin las de participantes)
$fijas_ini = ['N°', 'CÓDIGO', 'DEPARTAMENTO', 'MUNICIPIO', 'ESTABLECIMIENTO', 'TIPO DE ACTIVIDAD', 'NOMBRE DE LA ACTIVIDAD', 'FECHA SESIÓN', 'DURACIÓN (H:MIN)', 'MODALIDAD', 'MEDIO DIGITAL'];
// Nivel de telesalud de quien registró (copiado en la sesión): columna antes de REGISTRADO POR
$ver_niveles = te_niveles_activos($link);
// CARGO ORGANIGRAMA: cargo del lugar de trabajo vigente de quien registró (entre REGISTRADO POR y FECHA REGISTRO)
$fijas_fin = $ver_niveles ? ['NIVEL TELESALUD', 'REGISTRADO POR', 'CARGO ORGANIGRAMA', 'FECHA REGISTRO', 'HORA', 'MODIFICADO'] : ['REGISTRADO POR', 'CARGO ORGANIGRAMA', 'FECHA REGISTRO', 'HORA', 'MODIFICADO'];
// Columnas de participantes de cada tipo (filas de te_filas_reporte):
//   grupos de la tabla fija: siempre; perfiles del buscador y cada caja / especialidad: solo si tienen datos en el periodo
$cols_tipo = [];
foreach ($tipos as $idt => $tp) {
    $cols_tipo[$idt] = array_values(array_filter(te_filas_reporte($cat, $idt, isset($datos_tipo[$idt]) ? $datos_tipo[$idt] : [], true), function ($f) use ($cat) {
        return $f['total'] > 0 || ($cat['grupos'][$f['idgrupo']]['captura'] === 'TABLA' && !te_requiere_detalle($cat, $f['idgrupo']));
    }));
}

// =========================================================================
// LIBRO CON VARIAS HOJAS (XML de Excel 2003: no necesita extensiones en el servidor)
//   Hoja RESUMEN: resumen por tipo, por nivel de telesalud y participantes por perfil / grupo etario
//   Una hoja por tipo (TELECAPACITACIÓN, TELEPROMOCIÓN, ...): detalle de sus sesiones
// =========================================================================
// Estilos: se registran por sus propiedades y se escriben al final
$estilos = [];
$est = function (array $p) use (&$estilos) {
    ksort($p); $k = json_encode($p);
    if (!isset($estilos[$k])) { $estilos[$k] = ['id' => 's' . (count($estilos) + 1), 'p' => $p]; }
    return $estilos[$k]['id'];
};
$E = [
    'titulo'  => $est(['b' => 1, 'sz' => 14, 'bg' => '#224abe', 'fg' => '#ffffff', 'al' => 'Center']),
    'meta'    => $est(['fg' => '#34353d', 'al' => 'Left']),
    'cab'     => $est(['b' => 1, 'bg' => '#eaecf4', 'fg' => '#34353d', 'al' => 'Center', 'wrap' => 1, 'borde' => 1]),
    'celda'   => $est(['borde' => 1, 'al' => 'Left']),
    'celda_w' => $est(['borde' => 1, 'al' => 'Left', 'wrap' => 1]),
    'n'       => $est(['borde' => 1, 'al' => 'Center']),
    'n_b'     => $est(['borde' => 1, 'al' => 'Center', 'b' => 1]),
    'b'       => $est(['borde' => 1, 'al' => 'Left', 'b' => 1]),
    'tot'     => $est(['borde' => 1, 'al' => 'Left', 'b' => 1, 'bg' => '#eaecf4']),
    'tot_n'   => $est(['borde' => 1, 'al' => 'Center', 'b' => 1, 'bg' => '#eaecf4']),
];
$sec = function ($bg) use ($est) { return $est(['b' => 1, 'sz' => 12, 'bg' => $bg, 'fg' => '#ffffff', 'al' => 'Left']); };
// En Excel no hay transparencias: el encabezado de los grupos usa el color del tipo mezclado con blanco
$mezcla = function ($hex, $p) { $c = []; for ($i = 1; $i < 7; $i += 2) { $c[] = (int)round(hexdec(substr($hex, $i, 2)) * $p + 255 * (1 - $p)); } return vsprintf('#%02x%02x%02x', $c); };

// Hojas: ['nombre', 'filas' => [fila => [col => [valor, estilo, combinar_derecha, combinar_abajo]]], 'anchos', 'congelar', 'filtro']
$hojas = [];
$nueva_hoja = function ($nombre) use (&$hojas) {
    // Nombre de pestaña: sin \ / ? * [ ] :, máximo 31 caracteres y sin repetir
    $base = mb_substr(trim(preg_replace('/[\\\\\/\?\*\[\]:]+/u', ' ', $nombre)), 0, 31);
    $n = $base !== '' ? $base : 'HOJA'; $k = 2;
    $usados = array_map(function ($x) { return mb_strtoupper($x['nombre']); }, $hojas);
    while (in_array(mb_strtoupper($n), $usados, true)) { $suf = ' (' . $k++ . ')'; $n = mb_substr($base, 0, 31 - mb_strlen($suf)) . $suf; }
    $hojas[] = ['nombre' => $n, 'filas' => [], 'anchos' => [], 'altos' => [], 'congelar' => 0, 'filtro' => null];
    return count($hojas) - 1;
};
$celda = function ($ih, $f, $c, $v, $s, $der = 0, $aba = 0) use (&$hojas) { $hojas[$ih]['filas'][$f][$c] = [$v, $s, $der, $aba]; };

// ---------------------------------------------------------------------
// HOJA RESUMEN
// ---------------------------------------------------------------------
$hr = $nueva_hoja('RESUMEN');
$ancho_res = max(2 + $n_gen + 1, $ver_niveles ? 1 + 3 * (count($tipos) + 1) : 0, $n_gen + 2);
$hojas[$hr]['anchos'] = [1 => 300] + array_fill(2, $ancho_res, 80);
$f = 1;
$celda($hr, $f++, 1, 'EXTRACTO DE TELEEDUCACIÓN - PROGRAMA NACIONAL DE TELESALUD - MINISTERIO DE SALUD Y DEPORTES', $E['titulo'], $ancho_res - 1);
$celda($hr, $f++, 1, $periodo_txt, $E['meta'], $ancho_res - 1);
$f++;

// Resumen por tipo
$celda($hr, $f++, 1, 'RESUMEN POR TIPO DE TELEEDUCACIÓN', $sec('#4e73df'), $ancho_res - 1);
$c = 1; foreach (array_merge(['TIPO', 'SESIONES', 'HORAS (H:MIN)'], array_values($generos), ['TOTAL PARTICIPANTES']) as $t) { $celda($hr, $f, $c++, $t, $E['cab']); } $f++;
$tot_res = ['s' => 0, 'h' => 0, 'p' => 0, 'g' => array_fill_keys(array_keys($generos), 0)];
foreach ($tipos as $idt => $tp) {
    $lista = isset($por_tipo[$idt]) ? $por_tipo[$idt] : [];
    $hrs = 0; $pt = 0; $pg = array_fill_keys(array_keys($generos), 0);
    foreach ($lista as $s) {
        $hrs += (int)$s['duracion_minutos']; $pt += (int)$s['asistentes'];
        if (isset($part[(int)$s['idteleeducacion']])) { foreach ($part[(int)$s['idteleeducacion']] as $porg) { foreach ($porg as $idg => $cn) { if (isset($pg[$idg])) { $pg[$idg] += $cn; } } } }
    }
    $tot_res['s'] += count($lista); $tot_res['h'] += $hrs; $tot_res['p'] += $pt;
    foreach ($pg as $idg => $cn) { $tot_res['g'][$idg] += $cn; }
    $c = 1;
    $celda($hr, $f, $c++, $tp['nombre'], $est(['borde' => 1, 'al' => 'Left', 'b' => 1, 'fg' => $tp['color_hex']]));
    $celda($hr, $f, $c++, count($lista), $E['n']); $celda($hr, $f, $c++, te_hm($hrs), $E['n']);
    foreach ($pg as $cn) { $celda($hr, $f, $c++, $cn, $E['n']); }
    $celda($hr, $f, $c++, $pt, $E['n_b']); $f++;
}
$c = 1; $celda($hr, $f, $c++, 'TOTAL', $E['tot']); $celda($hr, $f, $c++, $tot_res['s'], $E['tot_n']); $celda($hr, $f, $c++, te_hm($tot_res['h']), $E['tot_n']);
foreach ($tot_res['g'] as $cn) { $celda($hr, $f, $c++, $cn, $E['tot_n']); } $celda($hr, $f, $c++, $tot_res['p'], $E['tot_n']); $f++;

// Resumen por nivel de telesalud (según quien registró la sesión). Clave 0 = sin nivel / otro personal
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
    $f++;
    $celda($hr, $f++, 1, 'RESUMEN POR NIVEL DE TELESALUD (SEGÚN QUIEN REGISTRÓ LA SESIÓN)', $sec('#4e73df'), $ancho_res - 1);
    $celda($hr, $f, 1, 'NIVEL', $E['cab'], 0, 1);
    $c = 2;
    foreach ($tipos as $tp) { $celda($hr, $f, $c, $tp['nombre'], $est(['b' => 1, 'al' => 'Center', 'bg' => $tp['color_hex'], 'fg' => '#ffffff', 'borde' => 1]), 2); $c += 3; }
    $celda($hr, $f, $c, 'TOTAL', $E['cab'], 2); $f++;
    $c = 2; for ($i = 0; $i <= count($tipos); $i++) { foreach (['SESIONES', 'HORAS (H:MIN)', 'PARTICIPANTES'] as $t) { $celda($hr, $f, $c++, $t, $E['cab']); } } $f++;
    foreach (te_niveles_resumen($link, $res_niv) as $kn => $sigla) {
        $fila_t = $cero; $c = 1;
        $celda($hr, $f, $c++, $sigla, $E['b']);
        foreach ($tipos as $idt => $tp) {
            $x = isset($res_niv[$kn][$idt]) ? $res_niv[$kn][$idt] : $cero;
            foreach (['s', 'h', 'p'] as $k) { $fila_t[$k] += $x[$k]; $tot_niv[$idt][$k] += $x[$k]; }
            $celda($hr, $f, $c++, $x['s'], $E['n']); $celda($hr, $f, $c++, te_hm($x['h']), $E['n']); $celda($hr, $f, $c++, $x['p'], $E['n']);
        }
        foreach (['s', 'h', 'p'] as $k) { $tot_niv[-1][$k] += $fila_t[$k]; }
        $celda($hr, $f, $c++, $fila_t['s'], $E['n_b']); $celda($hr, $f, $c++, te_hm($fila_t['h']), $E['n_b']); $celda($hr, $f, $c++, $fila_t['p'], $E['n_b']); $f++;
    }
    $c = 1; $celda($hr, $f, $c++, 'TOTAL', $E['tot']);
    foreach ($tot_niv as $x) { $celda($hr, $f, $c++, $x['s'], $E['tot_n']); $celda($hr, $f, $c++, te_hm($x['h']), $E['tot_n']); $celda($hr, $f, $c++, $x['p'], $E['tot_n']); }
    $f++;
}

// Participantes por perfil / especialidad / caja (o grupo etario) y género; subtotal de los grupos con detalle
$f++;
$celda($hr, $f++, 1, 'PARTICIPANTES POR PERFIL PROFESIONAL / ESPECIALIDAD / CAJA Y POR GRUPO ETARIO, SEGÚN GÉNERO', $sec('#4e73df'), $ancho_res - 1);
foreach ($tipos as $idt => $tp) {
    $filas_res = array_values(array_filter(te_filas_reporte($cat, $idt, isset($datos_tipo[$idt]) ? $datos_tipo[$idt] : []), function ($x) { return $x['total'] > 0; }));
    $suma_tipo = array_fill_keys(array_keys($generos), 0);
    $c = 1;
    $celda($hr, $f, $c++, $tp['nombre'] . ' - ' . mb_strtoupper($tp['etiqueta_grupo']), $est(['b' => 1, 'al' => 'Left', 'bg' => $tp['color_hex'], 'fg' => '#ffffff', 'borde' => 1]));
    foreach ($generos as $gen) { $celda($hr, $f, $c++, $gen, $E['cab']); } $celda($hr, $f, $c++, 'TOTAL', $E['cab']); $f++;
    if (!$filas_res) { $celda($hr, $f++, 1, 'Sin participantes en el periodo.', $E['celda'], $n_gen + 1); $f++; continue; }
    foreach ($filas_res as $i => $x) {
        foreach ($x['porg'] as $idg => $cn) { $suma_tipo[$idg] += $cn; }
        $c = 1; $celda($hr, $f, $c++, mb_strtoupper(te_etiqueta($cat, $x['idgrupo'], $x['iddetalle'], ' › ')), $E['celda']);
        foreach ($x['porg'] as $cn) { $celda($hr, $f, $c++, $cn, $E['n']); } $celda($hr, $f, $c++, $x['total'], $E['n_b']); $f++;
        // Subtotal al terminar las filas de un grupo con detalle (cajas, especialistas) que tiene más de una fila
        $siguiente = isset($filas_res[$i + 1]) ? $filas_res[$i + 1]['idgrupo'] : null;
        if ($x['detalle'] !== '' && $siguiente !== $x['idgrupo']) {
            $del_grupo = array_filter($filas_res, function ($y) use ($x) { return $y['idgrupo'] === $x['idgrupo']; });
            if (count($del_grupo) > 1) {
                $sub = array_fill_keys(array_keys($generos), 0);
                foreach ($del_grupo as $y) { foreach ($y['porg'] as $idg => $cn) { $sub[$idg] += $cn; } }
                $c = 1; $celda($hr, $f, $c++, 'SUBTOTAL ' . mb_strtoupper(implode(' › ', array_filter([$x['enc'], $x['grupo']], 'strlen'))), $E['tot']);
                foreach ($sub as $cn) { $celda($hr, $f, $c++, $cn, $E['tot_n']); } $celda($hr, $f, $c++, array_sum($sub), $E['tot_n']); $f++;
            }
        }
    }
    $c = 1; $celda($hr, $f, $c++, 'TOTAL ' . $tp['nombre'], $E['tot']);
    foreach ($suma_tipo as $cn) { $celda($hr, $f, $c++, $cn, $E['tot_n']); } $celda($hr, $f, $c++, array_sum($suma_tipo), $E['tot_n']); $f += 2;
}

// ---------------------------------------------------------------------
// UNA HOJA POR TIPO: detalle de sus sesiones
// ---------------------------------------------------------------------
// Ancho (puntos) de las columnas fijas
$ancho_col = ['N°' => 30, 'CÓDIGO' => 95, 'DEPARTAMENTO' => 95, 'MUNICIPIO' => 110, 'ESTABLECIMIENTO' => 170, 'TIPO DE ACTIVIDAD' => 150, 'NOMBRE DE LA ACTIVIDAD' => 220,
    'FECHA SESIÓN' => 70, 'DURACIÓN (H:MIN)' => 65, 'MODALIDAD' => 90, 'MEDIO DIGITAL' => 100, 'RECURSOS USADOS' => 160, 'NIVEL TELESALUD' => 110,
    'REGISTRADO POR' => 190, 'CARGO ORGANIGRAMA' => 170, 'FECHA REGISTRO' => 70, 'HORA' => 50, 'MODIFICADO' => 95];
foreach ($tipos as $idt => $tp) {
    $lista = isset($por_tipo[$idt]) ? $por_tipo[$idt] : [];
    $ih = $nueva_hoja($tp['nombre']);
    // Columnas de participantes: ["idgrupo:iddetalle", nombre completo ("MÉDICOS GENERALES - CAJAS - CAJA NACIONAL DE SALUD")]
    $cols = [];
    foreach ($cols_tipo[$idt] as $fl) { $cols[] = [$fl['clave'], te_etiqueta($cat, $fl['idgrupo'], $fl['iddetalle'], ' - ')]; }
    $fijas = $fijas_ini; if ($tp['requiere_recursos']) { $fijas[] = 'RECURSOS USADOS'; }
    $n_cols = count($fijas) + (count($cols) + 1) * $n_gen + 1 + count($fijas_fin);
    $fondo_cab = $mezcla($tp['color_hex'], .25);
    $cab_grupo = $est(['b' => 1, 'al' => 'Center', 'bg' => $fondo_cab, 'fg' => '#34353d', 'wrap' => 1, 'borde' => 1]);

    // Anchos: fijas según su nombre; participantes, angostas
    $c = 1;
    foreach ($fijas as $t) { $hojas[$ih]['anchos'][$c++] = isset($ancho_col[$t]) ? $ancho_col[$t] : 90; }
    for ($i = 0; $i < (count($cols) + 1) * $n_gen + 1; $i++) { $hojas[$ih]['anchos'][$c++] = 48; }
    foreach ($fijas_fin as $t) { $hojas[$ih]['anchos'][$c++] = isset($ancho_col[$t]) ? $ancho_col[$t] : 90; }

    // Título con nombre, sesiones, tipo de asistentes y fecha
    $f = 1;
    $celda($ih, $f++, 1, $tp['nombre'] . '  ·  ' . count($lista) . (count($lista) === 1 ? ' SESIÓN' : ' SESIONES') . '  ·  ' . $tp['titulo_asistentes'], $sec($tp['color_hex']), $n_cols - 1);
    $celda($ih, $f++, 1, $periodo_txt, $E['meta'], $n_cols - 1);
    $f++;
    if (!$lista) { $celda($ih, $f, 1, 'Sin sesiones en el periodo.', $E['meta'], $n_cols - 1); continue; }

    // Encabezado en dos filas: fijas combinadas hacia abajo; cada grupo con sus columnas por género
    $f1 = $f; $f2 = $f + 1; $c = 1;
    $hojas[$ih]['altos'][$f1] = 66;   // nombres de grupo largos en dos o tres líneas
    foreach ($fijas as $t) { $celda($ih, $f1, $c++, $t, $E['cab'], 0, 1); }
    foreach ($cols as $col) {
        $celda($ih, $f1, $c, mb_strtoupper($col[1]), $cab_grupo, $n_gen - 1);
        foreach ($generos as $gen) { $celda($ih, $f2, $c++, te_genero_corto($gen), $E['cab']); }
    }
    $celda($ih, $f1, $c, 'TOTAL PARTICIPANTES', $cab_grupo, $n_gen);
    foreach ($generos as $gen) { $celda($ih, $f2, $c++, te_genero_corto($gen), $E['cab']); } $celda($ih, $f2, $c++, 'TOTAL', $E['cab']);
    foreach ($fijas_fin as $t) { $celda($ih, $f1, $c++, $t, $E['cab'], 0, 1); }
    $f = $f2 + 1;

    $i = 0; $sum_h = 0; $sum_cols = []; $sum_gen = array_fill_keys(array_keys($generos), 0); $sum_t = 0;
    foreach ($lista as $s) {
        $i++; $id = (int)$s['idteleeducacion']; $sum_h += (int)$s['duracion_minutos']; $sum_t += (int)$s['asistentes'];
        $gen_ses = array_fill_keys(array_keys($generos), 0); $c = 1;
        $celda($ih, $f, $c++, $i, $E['n']);
        $celda($ih, $f, $c++, (string)$s['codigo'], $E['celda']);
        $celda($ih, $f, $c++, mb_strtoupper((string)$s['departamento']), $E['celda']);
        $celda($ih, $f, $c++, mb_strtoupper((string)$s['municipio']), $E['celda']);
        $celda($ih, $f, $c++, mb_strtoupper(trim((string)$s['establecimiento_salud'])), $E['celda']);
        $celda($ih, $f, $c++, te_nombre($cat['actividades'], $s['idactividad_teleeducacion']), $E['celda']);
        $celda($ih, $f, $c++, (string)$s['nombre_actividad'], $E['celda_w']);
        $celda($ih, $f, $c++, $f_corta($s['fecha_sesion']), $E['n']);
        $celda($ih, $f, $c++, te_hm($s['duracion_minutos']), $E['n']);
        $celda($ih, $f, $c++, te_nombre($cat['modalidades'], $s['idmodalidad_teleeducacion']), $E['celda']);
        $celda($ih, $f, $c++, te_nombre($cat['medios'], $s['idmedio_digital']), $E['celda']);
        if ($tp['requiere_recursos']) { $celda($ih, $f, $c++, isset($recursos[$id]) ? implode(', ', $recursos[$id]) : '', $E['celda_w']); }
        foreach ($cols as $col) {
            foreach (array_keys($generos) as $idg) {
                $v = isset($part[$id][$col[0]][$idg]) ? $part[$id][$col[0]][$idg] : 0;
                $gen_ses[$idg] += $v; $sum_cols[$col[0]][$idg] = (isset($sum_cols[$col[0]][$idg]) ? $sum_cols[$col[0]][$idg] : 0) + $v;
                $celda($ih, $f, $c++, $v, $E['n']);
            }
        }
        foreach ($gen_ses as $idg => $v) { $sum_gen[$idg] += $v; $celda($ih, $f, $c++, $v, $E['n']); }
        $celda($ih, $f, $c++, (int)$s['asistentes'], $E['n_b']);
        if ($ver_niveles) { $celda($ih, $f, $c++, te_nivel_sigla($link, isset($s['idnivel_telesalud']) ? $s['idnivel_telesalud'] : null), $E['celda']); }
        $celda($ih, $f, $c++, mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $s['nombre'] . ' ' . $s['paterno'] . ' ' . $s['materno']))), $E['celda']);
        $celda($ih, $f, $c++, mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string)$s['cargo_organigrama_reg']))), $E['celda']);
        $celda($ih, $f, $c++, $f_corta($s['fecha_registro']), $E['n']);
        $celda($ih, $f, $c++, (string)$s['hora_registro'], $E['n']);
        $celda($ih, $f, $c++, $s['fecha_modificacion'] ? date('d-m-Y H:i', strtotime($s['fecha_modificacion'])) : '', $E['n']);
        $f++;
    }
    // Encabezado fijo y autofiltro sobre las sesiones (sin la fila de total)
    $hojas[$ih]['congelar'] = $f2;
    $hojas[$ih]['filtro'] = [$f2, 1, $f - 1, $n_cols];
    // Fila de total
    $celda($ih, $f, 1, 'TOTAL ' . $tp['nombre'] . ': ' . $i . ($i === 1 ? ' SESIÓN' : ' SESIONES'), $E['tot'], 7);
    $celda($ih, $f, 9, te_hm($sum_h), $E['tot_n']);
    $celda($ih, $f, 10, '', $E['tot'], count($fijas) - 10);
    $c = count($fijas) + 1;
    foreach ($cols as $col) { foreach (array_keys($generos) as $idg) { $celda($ih, $f, $c++, isset($sum_cols[$col[0]][$idg]) ? $sum_cols[$col[0]][$idg] : 0, $E['tot_n']); } }
    foreach ($sum_gen as $v) { $celda($ih, $f, $c++, $v, $E['tot_n']); }
    $celda($ih, $f, $c++, $sum_t, $E['tot_n']);
    $celda($ih, $f, $c, '', $E['tot'], count($fijas_fin) - 1);
}

// ---------------------------------------------------------------------
// SALIDA
// ---------------------------------------------------------------------
$x = function ($s) { return str_replace(["\r\n", "\n", "\r"], '&#10;', htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8')); };
header('Content-type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename=EXTRACTO_TELEEDUCACION_' . date('Y-m-d') . '.xls');
header('Pragma: no-cache');
header('Expires: 0');
tm_salida_excel_compacta();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n";
echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">';
echo '<Styles><Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Arial" ss:Size="10"/></Style>';
foreach ($estilos as $st) {
    $p = $st['p'];
    echo '<Style ss:ID="' . $st['id'] . '">';
    echo '<Alignment ss:Vertical="Center"' . (isset($p['al']) ? ' ss:Horizontal="' . $p['al'] . '"' : '') . (!empty($p['wrap']) ? ' ss:WrapText="1"' : '') . '/>';
    if (!empty($p['borde'])) {
        echo '<Borders>';
        foreach (['Bottom', 'Left', 'Right', 'Top'] as $b) { echo '<Border ss:Position="' . $b . '" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#B7B9CC"/>'; }
        echo '</Borders>';
    }
    echo '<Font ss:FontName="Arial" ss:Size="' . (isset($p['sz']) ? (int)$p['sz'] : 10) . '"' . (!empty($p['b']) ? ' ss:Bold="1"' : '') . (isset($p['fg']) ? ' ss:Color="' . $p['fg'] . '"' : '') . '/>';
    if (isset($p['bg'])) { echo '<Interior ss:Color="' . $p['bg'] . '" ss:Pattern="Solid"/>'; }
    echo '</Style>';
}
echo '</Styles>';
foreach ($hojas as $hj) {
    echo '<Worksheet ss:Name="' . $x($hj['nombre']) . '"><Table>';
    foreach ($hj['anchos'] as $c => $w) { echo '<Column ss:Index="' . $c . '" ss:Width="' . $w . '"/>'; }
    ksort($hj['filas']);
    foreach ($hj['filas'] as $nf => $fila) {
        ksort($fila);
        echo '<Row ss:Index="' . $nf . '"' . (isset($hj['altos'][$nf]) ? ' ss:AutoFitHeight="0" ss:Height="' . $hj['altos'][$nf] . '"' : '') . '>';
        foreach ($fila as $nc => $cl) {
            list($v, $s, $der, $aba) = $cl;
            echo '<Cell ss:Index="' . $nc . '" ss:StyleID="' . $s . '"' . ($der > 0 ? ' ss:MergeAcross="' . $der . '"' : '') . ($aba > 0 ? ' ss:MergeDown="' . $aba . '"' : '') . '>';
            if (is_int($v) || is_float($v)) { echo '<Data ss:Type="Number">' . $v . '</Data>'; }
            elseif ($v !== '') { echo '<Data ss:Type="String">' . $x($v) . '</Data>'; }
            echo '</Cell>';
        }
        echo '</Row>';
    }
    echo '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
    if ($hj['congelar'] > 0) {
        echo '<FreezePanes/><FrozenNoSplit/><SplitHorizontal>' . $hj['congelar'] . '</SplitHorizontal><TopRowBottomPane>' . $hj['congelar'] . '</TopRowBottomPane><ActivePane>2</ActivePane>';
    }
    echo '</WorksheetOptions>';
    if ($hj['filtro']) { list($r1, $c1, $r2, $c2) = $hj['filtro']; echo '<AutoFilter x:Range="R' . $r1 . 'C' . $c1 . ':R' . $r2 . 'C' . $c2 . '" xmlns="urn:schemas-microsoft-com:office:excel"/>'; }
    echo '</Worksheet>';
}
echo '</Workbook>';
