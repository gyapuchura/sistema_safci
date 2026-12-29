<?php
/**
 * Criterio ÚNICO de los detalles por rango de fechas que abre salud_integrantes_grafica_fecha.php:
 * los gráficos por departamento (*_deptos_fecha[s].php) y las pirámides (piramide_*_nal_fecha[s].php).
 * Cuenta igual que esa página, para que el detalle sume lo mismo:
 *   - PERSONAS distintas (no registros),
 *   - integrante CONSOLIDADO de carpeta CONSOLIDADO,
 *   - fecha = la del registro de salud (no la de apertura de la carpeta ni la del integrante).
 * El script que lo incluye ya incluyó cabf.php e inc.config.php. Deja definidas $inicio, $finalizacion,
 * $f_inicio y $f_finalizacion.
 */
if (!isset($link)) { header('Location: ../index.php'); exit; }   // solo se usa incluido

/* Solo se aceptan fechas AAAA-MM-DD (evita inyección SQL) */
$inicio       = isset($_GET['inicio']) && is_string($_GET['inicio']) ? $_GET['inicio'] : '';
$finalizacion = isset($_GET['finalizacion']) && is_string($_GET['finalizacion']) ? $_GET['finalizacion'] : '';
if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $inicio) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $finalizacion)) {
    exit('Rango de fechas no v&aacute;lido.');
}
$f_inicio       = implode('/', array_reverse(explode('-', $inicio)));
$f_finalizacion = implode('/', array_reverse(explode('-', $finalizacion)));

/* Personas con registro en el rango. $tabla: integrante_ap_sano, integrante_factor_riesgo, ...
   $condicion: filtro adicional sobre esa tabla (alias x), armado solo con enteros.
   VELOCIDAD: el "+ 0" y el STRAIGHT_JOIN de las consultas hacen que MariaDB lea primero los registros del rango;
   sin ellos recorre todas las carpetas o el índice de integrantes (3,5 s en lugar de 0,7 s) */
function personas_fecha_sql($tabla, $condicion) {
    global $inicio, $finalizacion;
    return " ( SELECT DISTINCT x.idintegrante_cf + 0 AS idintegrante_cf FROM $tabla x
               WHERE x.fecha_registro BETWEEN '$inicio' AND '$finalizacion' $condicion ) p
             JOIN integrante_cf i ON i.idintegrante_cf = p.idintegrante_cf AND i.estado = 'CONSOLIDADO'
             JOIN carpeta_familiar c ON c.idcarpeta_familiar = i.idcarpeta_familiar AND c.estado = 'CONSOLIDADO' ";
}

/* Personas por departamento: array(nombres, totales).
   $todos = true: los 9 departamentos en su orden, aunque tengan 0; false: solo los que tienen casos, de mayor a menor */
function deptos_fecha($link, $tabla, $condicion, $todos) {
    $conteo = array();
    $res = mysqli_query($link, " SELECT STRAIGHT_JOIN c.iddepartamento, COUNT(*) FROM ".personas_fecha_sql($tabla, $condicion)." GROUP BY c.iddepartamento ");
    while ($res && ($r = mysqli_fetch_row($res))) { $conteo[(int)$r[0]] = (int)$r[1]; }
    $nombres = array(); $totales = array();
    $res = mysqli_query($link, " SELECT iddepartamento, departamento FROM departamento WHERE iddepartamento != 10 ORDER BY iddepartamento ");
    while ($r = mysqli_fetch_row($res)) {
        $n = isset($conteo[(int)$r[0]]) ? $conteo[(int)$r[0]] : 0;
        if ($todos || $n > 0) { $nombres[] = $r[1]; $totales[] = $n; }
    }
    if (!$todos) { array_multisort($totales, SORT_DESC, SORT_NUMERIC, $nombres); }
    return array($nombres, $totales);
}

/* Personas por grupo etáreo y género: array(categorias, masculino en negativo, femenino, límite del eje) */
function piramide_fecha($link, $tabla, $condicion) {
    $conteo = array();
    $res = mysqli_query($link, " SELECT STRAIGHT_JOIN i.idgrupo_etareo_cf, SUM(n.idgenero = 2), SUM(n.idgenero = 1) FROM ".personas_fecha_sql($tabla, $condicion)."
             JOIN nombre n ON n.idnombre = i.idnombre GROUP BY i.idgrupo_etareo_cf ");
    while ($res && ($r = mysqli_fetch_row($res))) { $conteo[(int)$r[0]] = array((int)$r[1], (int)$r[2]); }
    $categorias = array(); $masc = array(); $fem = array(); $total = 0; $mayor = 0;
    $res = mysqli_query($link, " SELECT idgrupo_etareo_cf, grupo_etareo_cf FROM grupo_etareo_cf ORDER BY idgrupo_etareo_cf ");
    while ($r = mysqli_fetch_row($res)) {
        $c = isset($conteo[(int)$r[0]]) ? $conteo[(int)$r[0]] : array(0, 0);
        $categorias[] = $r[1]; $masc[] = -1 * $c[0]; $fem[] = $c[1];
        $total += $c[0] + $c[1]; $mayor = max($mayor, $c[0], $c[1]);
    }
    /* Mismo límite que las pirámides nacionales: total/10, o la barra más larga si no cabe (antes se cortaba) */
    return array($categorias, $masc, $fem, max($total / 10, ceil($mayor * 1.05), 1));
}
