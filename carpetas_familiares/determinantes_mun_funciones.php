<?php
/* =====================================================================================
   Funciones compartidas por los reportes de determinantes de salud por MUNICIPIO
   (determinante_*_mun.php), ESTABLECIMIENTO DE SALUD (determinante_*_est.php),
   DEPARTAMENTO (determinante_*_dep.php), ÁREA DE INFLUENCIA (determinante_*_af.php),
   MÉDICO OPERATIVO (determinante_*_op.php) y RED DE SALUD (determinante_*_red.php).
   El último parámetro $campo es la columna de carpeta_familiar que se filtra:
   'idmunicipio' (por defecto), 'idestablecimiento_salud', 'iddepartamento',
   'idarea_influencia', 'idusuario' (médico que registró la carpeta) o 'idred_salud'.

   Antes cada gráfico hacía 1 consulta de total + 1 de lista + 2 consultas por ítem
   (tortas) o 1 consulta por ítem y valor (columnas). Ahora: 1 consulta para todas las
   tortas y 1 para todas las columnas del reporte, con los MISMOS filtros que antes.

   Unidad de conteo: FAMILIAS, no registros (igual que los reportes nacionales). Una familia con
   la respuesta repetida cuenta una vez (su último registro). Las familias carpetizadas que no
   respondieron no se muestran: el total y los % son sobre las familias con respuesta.

   STRAIGHT_JOIN: parte de las carpetas del municipio; si MySQL parte de
   determinante_salud_cf (~12 millones de filas) es varias veces más lento.
   Índices recomendados (base_datos/indices_optimizacion_reportes.sql): idx_dscf_carpeta_det_cat_item,
   idx_cf_mun_estado_usuario (municipio) e idx_cf_est_estado (establecimiento).
   ===================================================================================== */

/* Columna de filtro permitida (nunca se arma el SQL con un nombre de columna arbitrario) */
function det_mun_campo($campo) {
    return in_array($campo, array('idestablecimiento_salud', 'iddepartamento', 'idarea_influencia', 'idusuario', 'idred_salud'), true) ? $campo : 'idmunicipio';
}

/* Condición sobre carpeta_familiar: carpetas CONSOLIDADAS del municipio o establecimiento */
function det_mun_condicion($id, $campo) {
    return " c.estado = 'CONSOLIDADO' AND c." . det_mun_campo($campo) . " = " . (int)$id . " ";
}

/* Registros sobrantes de las carpetas consolidadas indicadas: todos menos el último de cada
   respuesta. $por_item = false: una respuesta por categoría (tortas); true: una por ítem (columnas).
   Devuelve 'cat-item' o 'cat-item-valor' => cantidad a restar. */
function det_mun_sobrantes($link, $carpetas, $filtro, $por_item) {
    $sobran = array();
    $vistos = array();
    foreach (array_chunk($carpetas, 5000) as $bloque) {
        $result = mysqli_query($link, " SELECT STRAIGHT_JOIN d.idcarpeta_familiar, d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf
                 FROM carpeta_familiar c
                 INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
                 WHERE c.idcarpeta_familiar IN (" . implode(',', $bloque) . ") AND c.estado = 'CONSOLIDADO' AND " . $filtro . ($por_item ? " AND d.valor_cf IS NOT NULL " : "") . "
                 ORDER BY d.iddeterminante_salud_cf DESC ");
        while ($r = mysqli_fetch_row($result)) {
            $respuesta = $r[0] . '-' . $r[1] . ($por_item ? '-' . $r[2] : '');
            if (!isset($vistos[$respuesta])) {
                $vistos[$respuesta] = true; // el último registro es el que vale
                continue;
            }
            $clave = $r[1] . '-' . $r[2] . ($por_item ? '-' . $r[3] : '');
            $sobran[$clave] = (isset($sobran[$clave]) ? $sobran[$clave] : 0) + 1;
        }
    }
    return $sobran;
}

/* Igual que det_mun_sobrantes, buscando antes las familias con la respuesta repetida */
function det_mun_repetidos($link, $id, $campo, $filtro, $por_item) {
    $result = mysqli_query($link, " SELECT STRAIGHT_JOIN c.idcarpeta_familiar
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE " . det_mun_condicion($id, $campo) . " AND " . $filtro . "
             GROUP BY c.idcarpeta_familiar, d.idcat_determinante_salud" . ($por_item ? ", d.iditem_determinante_salud" : "") . "
             HAVING COUNT(*) > 1 ");
    $carpetas = array();
    while ($r = mysqli_fetch_row($result)) {
        $carpetas[(int)$r[0]] = (int)$r[0];
    }
    return det_mun_sobrantes($link, $carpetas, $filtro, $por_item);
}

/* Columnas: series de cada categoría, los valores de valor_cf presentes de menor a mayor.
   $valores: categoría => (valor_cf => true) */
function det_mun_series($c, $valores) {
    foreach ($valores as $cat => $lista) {
        ksort($lista);
        $c[$cat]['valores'] = array_keys($lista);
    }
    return $c;
}

/* Familias por categoría e ítem (gráficos de torta) */
function det_mun_tortas($link, $idmunicipio, $iddet, $cats, $campo = 'idmunicipio') {
    $d = array('items' => array(), 'total' => array(), 'nombres' => array());
    $filtro = " d.iddeterminante_salud = " . (int)$iddet . " AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ") ";
    $sobran = det_mun_repetidos($link, $idmunicipio, $campo, $filtro, false);
    $sql = " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, COUNT(d.iddeterminante_salud_cf) AS conteo
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE " . det_mun_condicion($idmunicipio, $campo) . " AND " . $filtro . "
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud
             ORDER BY d.idcat_determinante_salud, d.iditem_determinante_salud ";
    $result = mysqli_query($link, $sql);
    $ids = array();
    while ($r = mysqli_fetch_row($result)) {
        $clave  = $r[0] . '-' . $r[1];
        $conteo = (int)$r[2] - (isset($sobran[$clave]) ? $sobran[$clave] : 0);
        if ($conteo <= 0) continue;
        $cat = (int)$r[0];
        $d['items'][$cat][$r[1]] = $conteo;
        $d['total'][$cat] = (isset($d['total'][$cat]) ? $d['total'][$cat] : 0) + $conteo;
        $ids[(int)$r[1]] = true;
    }
    if (count($ids) > 0) {
        $result = mysqli_query($link, " SELECT iditem_determinante_salud, item_determinante_salud FROM item_determinante_salud WHERE iditem_determinante_salud IN (" . implode(',', array_keys($ids)) . ") ");
        while ($r = mysqli_fetch_row($result)) {
            $d['nombres'][$r[0]] = $r[1];
        }
    }
    return $d;
}

/* Datos de una torta: ['ÍTEM', porcentaje],... (mismo formato y redondeo que antes) */
function datos_torta($cat, $d) {
    if (!isset($d['items'][$cat])) return '';
    $partes = array();
    foreach ($d['items'][$cat] as $item => $conteo) {
        $nombre = isset($d['nombres'][$item]) ? $d['nombres'][$item] : '';
        $porcentaje = number_format(($conteo*100)/$d['total'][$cat], 2, '.', '');
        $partes[] = "['" . $nombre . "', " . $porcentaje . "]";
    }
    return implode(",\n                    ", $partes);
}

/* Tabla debajo de una torta: N°, ítem, N° de familias y % (mismos datos del gráfico) */
function tabla_torta($cat, $d) {
    $html  = '<table class="tabla-det" align="center">';
    $html .= '<tr><th width="40">N°</th><th>ÍTEM</th><th width="140">N° DE FAMILIAS</th><th width="90">%</th></tr>';
    if (!isset($d['items'][$cat])) {
        return $html . '<tr><td colspan="4" class="centro">Sin registros</td></tr></table>';
    }
    $n = 1;
    foreach ($d['items'][$cat] as $item => $conteo) {
        $nombre = isset($d['nombres'][$item]) ? $d['nombres'][$item] : '';
        $porcentaje = number_format(($conteo*100)/$d['total'][$cat], 2, '.', '');
        $html .= '<tr><td class="centro">' . $n . '</td><td>' . htmlspecialchars($nombre) . '</td>'
               . '<td class="centro">' . number_format($conteo, 0, ',', '.') . '</td>'
               . '<td class="centro">' . $porcentaje . ' %</td></tr>';
        $n++;
    }
    $html .= '<tr class="total"><td></td><td>TOTAL</td><td class="centro">' . number_format($d['total'][$cat], 0, ',', '.') . '</td><td class="centro">100 %</td></tr>';
    return $html . '</table>';
}

/* ¿Existe el índice en determinante_salud_cf? (FORCE INDEX da error si falta) */
function det_mun_existe_indice($link, $indice) {
    $result = mysqli_query($link, " SHOW INDEX FROM determinante_salud_cf WHERE Key_name = '" . $indice . "' ");
    return $result && mysqli_num_rows($result) > 0;
}

/* Registros por categoría, ítem y valor_cf: filas [cat, item, valor, cantidad].
   valor_cf no está en el índice por carpeta y leerlo fila por fila es muy lento en un
   departamento grande (44-60 s con ~74 mil familias). En ese caso se cruzan dos índices sin leer
   la tabla (3-7 s): se marcan los registros del departamento y se cuentan recorriendo
   idx_dscf_det_cat_item_valor. Las marcas usan 1 byte por registro (~12 MB). */
function det_mun_conteo_valores($link, $id, $campo, $filtro) {
    $desde = " FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE " . det_mun_condicion($id, $campo) . " AND " . $filtro;
    $filas = array();

    if (!in_array($campo, array('iddepartamento', 'idred_salud'), true)
        || !det_mun_existe_indice($link, 'idx_dscf_det_cat_item_valor')
        || !det_mun_existe_indice($link, 'idx_dscf_carpeta_det_cat_item')
        || det_mun_total_familias($link, $id, $campo) <= 10000) {
        $result = mysqli_query($link, " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf, COUNT(*) " . $desde . " AND d.valor_cf IS NOT NULL
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf ");
        while ($r = mysqli_fetch_row($result)) {
            $filas[] = $r;
        }
        return $filas;
    }

    // El máximo se lee antes: los registros agregados después no se cuentan
    $r = mysqli_fetch_row(mysqli_query($link, " SELECT MAX(iddeterminante_salud_cf) FROM determinante_salud_cf "));
    $max = (int)$r[0];
    $marcas = str_repeat("\0", $max + 1);
    $result = mysqli_query($link, " SELECT STRAIGHT_JOIN d.iddeterminante_salud_cf " . $desde, MYSQLI_USE_RESULT);
    while ($r = mysqli_fetch_row($result)) {
        if ($r[0] <= $max) $marcas[(int)$r[0]] = "\1";
    }
    mysqli_free_result($result);

    $conteo = array();
    $result = mysqli_query($link, " SELECT d.iddeterminante_salud_cf, d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf
             FROM determinante_salud_cf d FORCE INDEX (idx_dscf_det_cat_item_valor)
             WHERE " . $filtro . " AND d.valor_cf IS NOT NULL ", MYSQLI_USE_RESULT);
    while ($r = mysqli_fetch_row($result)) {
        if ($r[0] <= $max && $marcas[(int)$r[0]] === "\1") {
            $clave = $r[1] . '|' . $r[2] . '|' . $r[3];
            $conteo[$clave] = (isset($conteo[$clave]) ? $conteo[$clave] : 0) + 1;
        }
    }
    mysqli_free_result($result);
    foreach ($conteo as $clave => $cantidad) {
        $filas[] = array_merge(explode('|', $clave), array($cantidad));
    }
    return $filas;
}

/* Total de familias carpetizadas del municipio, establecimiento o departamento */
function det_mun_total_familias($link, $id, $campo) {
    $result = mysqli_query($link, " SELECT COUNT(c.idcarpeta_familiar) FROM carpeta_familiar c WHERE " . det_mun_condicion($id, $campo));
    $r = mysqli_fetch_row($result);
    return (int)$r[0];
}

/* Familias por categoría, ítem y valor_cf (gráficos de columnas SI/NO).
   Categorías del eje X: los ítems del catálogo. Series: los valores de valor_cf presentes,
   de menor a mayor. */
function det_mun_columnas($link, $idmunicipio, $iddet, $cats, $campo = 'idmunicipio') {
    $c = array();
    foreach ($cats as $cat) {
        $cat = (int)$cat;
        $c[$cat] = array('categorias' => array(), 'valores' => array(), 'conteo' => array());
        $result = mysqli_query($link, " SELECT iditem_determinante_salud, item_determinante_salud FROM item_determinante_salud WHERE iddeterminante_salud='" . (int)$iddet . "' AND idcat_determinante_salud='" . $cat . "' ");
        while ($r = mysqli_fetch_row($result)) {
            $c[$cat]['categorias'][] = $r;
        }
    }
    $filtro = " d.iddeterminante_salud = " . (int)$iddet . " AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ") ";
    $sobran = det_mun_repetidos($link, $idmunicipio, $campo, $filtro, true);
    $filas = det_mun_conteo_valores($link, $idmunicipio, $campo, $filtro);
    $valores = array();
    foreach ($filas as $r) {
        $clave  = $r[0] . '-' . $r[1] . '-' . $r[2];
        $conteo = (int)$r[3] - (isset($sobran[$clave]) ? $sobran[$clave] : 0);
        if ($conteo <= 0) continue;
        $c[(int)$r[0]]['conteo'][$r[1]][(int)$r[2]] = $conteo;
        $valores[(int)$r[0]][(int)$r[2]] = true;
    }
    return det_mun_series($c, $valores);
}

/* Cantidad de registros de un ítem con un valor (0 si no hay) */
function det_mun_conteo($c, $cat, $item, $v) {
    $k = ($v === null) ? 0 : (int)$v;
    return isset($c[$cat]['conteo'][$item][$k]) ? $c[$cat]['conteo'][$item][$k] : 0;
}

/* Etiqueta de una serie: el valor 1 lleva $etiqueta_uno; cualquier otro, $etiqueta_otro (como antes) */
function det_mun_etiqueta($v, $etiqueta_uno, $etiqueta_otro) {
    return ($v == '1') ? $etiqueta_uno : $etiqueta_otro;
}

/* Categorías del eje X: 'ÍTEM','ÍTEM',... */
function columnas_categorias($cat, $c) {
    $partes = array();
    foreach ($c[$cat]['categorias'] as $it) {
        $partes[] = "'" . $it[1] . "'";
    }
    return implode(",\n ", $partes);
}

/* Series: { name: 'SI', data: [n,n,...] },... */
function columnas_series($cat, $c, $etiqueta_uno, $etiqueta_otro) {
    $series = array();
    foreach ($c[$cat]['valores'] as $v) {
        $datos = array();
        foreach ($c[$cat]['categorias'] as $it) {
            $datos[] = det_mun_conteo($c, $cat, $it[0], $v);
        }
        $series[] = "{ name: '" . det_mun_etiqueta($v, $etiqueta_uno, $etiqueta_otro) . "',\n\n    data: [\n" . implode(",\n", $datos) . "\n        ]\n}";
    }
    return implode(",\n", $series);
}

/* Tabla debajo de un gráfico de columnas: por ítem, cantidad y % de cada serie y total del ítem.
   El % es sobre el total de familias que respondieron ese ítem. */
function tabla_columnas($cat, $c, $etiqueta_uno, $etiqueta_otro) {
    $valores = $c[$cat]['valores'];
    $html  = '<table class="tabla-det" align="center">';
    $html .= '<tr><th width="40" rowspan="2">N°</th><th rowspan="2">ÍTEM</th>';
    foreach ($valores as $v) {
        $html .= '<th colspan="2">' . det_mun_etiqueta($v, $etiqueta_uno, $etiqueta_otro) . '</th>';
    }
    $html .= '<th width="90" rowspan="2">TOTAL FAMILIAS</th></tr><tr>';
    foreach ($valores as $v) {
        $html .= '<th width="80">N° FAMILIAS</th><th width="70">%</th>';
    }
    $html .= '</tr>';
    if (count($valores) == 0) {
        return $html . '<tr><td colspan="3" class="centro">Sin registros</td></tr></table>';
    }
    $n = 1;
    foreach ($c[$cat]['categorias'] as $it) {
        $total = 0;
        foreach ($valores as $v) { $total += det_mun_conteo($c, $cat, $it[0], $v); }
        $html .= '<tr><td class="centro">' . $n . '</td><td>' . htmlspecialchars($it[1]) . '</td>';
        foreach ($valores as $v) {
            $x = det_mun_conteo($c, $cat, $it[0], $v);
            $html .= '<td class="centro">' . number_format($x, 0, ',', '.') . '</td>'
                   . '<td class="centro">' . ($total > 0 ? number_format(($x*100)/$total, 2, '.', '') . ' %' : '-') . '</td>';
        }
        $html .= '<td class="centro">' . number_format($total, 0, ',', '.') . '</td></tr>';
        $n++;
    }
    return $html . '</table>';
}

/* Estilos de las tablas */
function det_mun_estilos() {
    return '<style>
    .tabla-det { width: 700px; border-collapse: collapse; margin-bottom: 40px; font-family: Arial; font-size: 12px; }
    .tabla-det th { color: #2D56CF; border: 1px solid #999; padding: 4px; }
    .tabla-det td { border: 1px solid #999; padding: 4px; }
    .tabla-det .centro { text-align: center; }
    .tabla-det .total td { font-weight: bold; }
</style>';
}
