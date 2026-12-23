<?php
/* =====================================================================================
   Funciones compartidas por los reportes de determinantes de salud por MUNICIPIO
   (determinante_*_mun.php) y por ESTABLECIMIENTO DE SALUD (determinante_*_est.php).
   El último parámetro $campo es la columna de carpeta_familiar que se filtra:
   'idmunicipio' (por defecto) o 'idestablecimiento_salud'.

   Antes cada gráfico hacía 1 consulta de total + 1 de lista + 2 consultas por ítem
   (tortas) o 1 consulta por ítem y valor (columnas). Ahora: 1 consulta para todas las
   tortas y 1 para todas las columnas del reporte, con los MISMOS filtros que antes.

   STRAIGHT_JOIN: parte de las carpetas del municipio; si MySQL parte de
   determinante_salud_cf (~12 millones de filas) es varias veces más lento.
   Índices recomendados (base_datos/indices_optimizacion_reportes.sql): idx_dscf_carpeta_det_cat_item,
   idx_cf_mun_estado_usuario (municipio) e idx_cf_est_estado (establecimiento).
   ===================================================================================== */

/* Columna de filtro permitida (nunca se arma el SQL con un nombre de columna arbitrario) */
function det_mun_campo($campo) {
    return ($campo === 'idestablecimiento_salud') ? 'idestablecimiento_salud' : 'idmunicipio';
}

/* Conteo de registros por categoría e ítem (gráficos de torta) */
function det_mun_tortas($link, $idmunicipio, $iddet, $cats, $campo = 'idmunicipio') {
    $d = array('items' => array(), 'total' => array(), 'nombres' => array());
    $sql = " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, COUNT(d.iddeterminante_salud_cf) AS conteo
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE c.estado = 'CONSOLIDADO' AND c." . det_mun_campo($campo) . " = '" . (int)$idmunicipio . "'
               AND d.iddeterminante_salud = '" . (int)$iddet . "' AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ")
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud
             ORDER BY d.idcat_determinante_salud, d.iditem_determinante_salud ";
    $result = mysqli_query($link, $sql);
    $ids = array();
    while ($r = mysqli_fetch_assoc($result)) {
        $cat = (int)$r['idcat_determinante_salud'];
        $d['items'][$cat][$r['iditem_determinante_salud']] = $r['conteo'];
        $d['total'][$cat] = (isset($d['total'][$cat]) ? $d['total'][$cat] : 0) + $r['conteo'];
        $ids[(int)$r['iditem_determinante_salud']] = true;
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

/* Conteo por categoría, ítem y valor_cf (gráficos de columnas SI/NO).
   - Categorías del eje X: la MISMA consulta de ítems que antes (mismo orden).
   - Series: los valores de valor_cf presentes en el municipio, ordenados como el
     GROUP BY anterior (NULL primero, luego de menor a mayor).
   - Dato de la serie v para un ítem: registros con valor_cf = v (antes valor_cf='v';
     para v NULL eso comparaba con '' = 0, se mantiene igual). */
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
    $sql = " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf, COUNT(d.valor_cf) AS conteo
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE c.estado = 'CONSOLIDADO' AND c." . det_mun_campo($campo) . " = '" . (int)$idmunicipio . "'
               AND d.iddeterminante_salud = '" . (int)$iddet . "' AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ")
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf ";
    $result = mysqli_query($link, $sql);
    $valores = array();
    while ($r = mysqli_fetch_assoc($result)) {
        $cat = (int)$r['idcat_determinante_salud'];
        $v = $r['valor_cf'];
        $valores[$cat][$v === null ? 'NULL' : $v] = $v;
        if ($v !== null) {
            $c[$cat]['conteo'][$r['iditem_determinante_salud']][(int)$v] = $r['conteo'];
        }
    }
    foreach ($valores as $cat => $lista) {
        $lista = array_values($lista);
        usort($lista, function ($a, $b) {
            if ($a === null) return $b === null ? 0 : -1;
            if ($b === null) return 1;
            return (int)$a - (int)$b;
        });
        $c[$cat]['valores'] = $lista;
    }
    return $c;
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
