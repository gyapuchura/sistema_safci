<?php
/* =====================================================================================
   Funciones de los reportes de determinantes de salud a NIVEL NACIONAL
   (riesgo_determinante_salud_nal.php y determinante_*_nal.php). La pantalla de carga y el
   conteo por nivel de riesgo también los usan los departamentales (monitoreo_determinantes_cf_dep.php
   y determinante_*_dep.php) y riesgo_determinante_salud_{dep,mun,est,af,op}.php.
   Devuelven la misma estructura que las municipales, por lo que los gráficos y tablas se
   arman con las funciones de determinantes_mun_funciones.php.

   Criterio: carpetas CONSOLIDADAS, igual que los reportes municipales. Como casi todas lo
   están, se cuenta TODO y se restan los registros de las carpetas no consolidadas: es
   exacto (cada registro pertenece a una sola carpeta) y mucho más rápido que unir los
   ~12 millones de filas de determinante_salud_cf con carpeta_familiar.
   Unidad de conteo: FAMILIAS, no registros. Una familia con la respuesta repetida cuenta una
   vez (su último registro). Las que no respondieron no se muestran: el total y los % son sobre
   las familias con respuesta.
   Índices usados (base_datos/indices_optimizacion_reportes.sql): idx_dscf_det_cat_item,
   idx_dscf_carpeta_det_cat_item e idx_dscf_det_cat_item_valor.
   ===================================================================================== */
include_once("determinantes_mun_funciones.php");

/* Condición de las carpetas que NO entran en el reporte */
function det_nal_no_consolidada() {
    return " (c.estado <> 'CONSOLIDADO' OR c.estado IS NULL) ";
}

/* Registros sobrantes de familias consolidadas con la respuesta repetida: todos menos el
   último. $por_item = false: una respuesta por categoría (tortas); true: una por ítem (columnas).
   Devuelve 'cat-item' o 'cat-item-valor' => cantidad a restar. */
function det_nal_repetidos($link, $filtro, $por_item) {
    $forzar = det_mun_existe_indice($link, 'idx_dscf_carpeta_det_cat_item') ? 'FORCE INDEX (idx_dscf_carpeta_det_cat_item)' : '';
    // Solo columnas del índice (sin valor_cf ni unión): así no lee las filas de la tabla
    // El filtro debe comparar números sin comillas; con comillas MariaDB arma una tabla temporal (>15 s)
    $result = mysqli_query($link, " SELECT d.idcarpeta_familiar FROM determinante_salud_cf d " . $forzar . "
             WHERE " . $filtro . "
             GROUP BY d.idcarpeta_familiar, d.iddeterminante_salud, d.idcat_determinante_salud" . ($por_item ? ", d.iditem_determinante_salud" : "") . "
             HAVING COUNT(*) > 1 ");
    $carpetas = array();
    while ($r = mysqli_fetch_row($result)) {
        $carpetas[(int)$r[0]] = (int)$r[0];
    }
    return det_mun_sobrantes($link, $carpetas, $filtro, $por_item);
}

/* Familias por categoría e ítem (gráficos de torta) */
function det_nal_tortas($link, $iddet, $cats) {
    $d = array('items' => array(), 'total' => array(), 'nombres' => array());
    $filtro = " d.iddeterminante_salud = " . (int)$iddet . " AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ") ";

    $restar = det_nal_repetidos($link, $filtro, false);
    $result = mysqli_query($link, " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, COUNT(*)
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE " . det_nal_no_consolidada() . " AND " . $filtro . "
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud ");
    while ($r = mysqli_fetch_row($result)) {
        $clave = $r[0] . '-' . $r[1];
        $restar[$clave] = (isset($restar[$clave]) ? $restar[$clave] : 0) + (int)$r[2];
    }

    $ids = array();
    $result = mysqli_query($link, " SELECT d.idcat_determinante_salud, d.iditem_determinante_salud, COUNT(*)
             FROM determinante_salud_cf d
             WHERE " . $filtro . "
             GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud
             ORDER BY d.idcat_determinante_salud, d.iditem_determinante_salud ");
    while ($r = mysqli_fetch_row($result)) {
        $clave  = $r[0] . '-' . $r[1];
        $conteo = (int)$r[2] - (isset($restar[$clave]) ? $restar[$clave] : 0);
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

/* Familias por categoría, ítem y valor_cf (gráficos de columnas SI/NO).
   Usa el índice idx_dscf_det_cat_item_valor (paso 11 de indices_optimizacion_reportes.sql).
   Si todavía no existe, USE INDEX () recorre la tabla en orden: da lo mismo, más lento, pero
   mejor que leer millones de filas sueltas a partir de otro índice. */
function det_nal_columnas($link, $iddet, $cats) {
    $c = array();
    foreach ($cats as $cat) {
        $cat = (int)$cat;
        $c[$cat] = array('categorias' => array(), 'valores' => array(), 'conteo' => array());
        $result = mysqli_query($link, " SELECT iditem_determinante_salud, item_determinante_salud FROM item_determinante_salud WHERE iddeterminante_salud='" . (int)$iddet . "' AND idcat_determinante_salud='" . $cat . "' ");
        while ($r = mysqli_fetch_row($result)) {
            $c[$cat]['categorias'][] = $r;
        }
    }
    $filtro = " d.iddeterminante_salud = " . (int)$iddet . " AND d.idcat_determinante_salud IN (" . implode(',', array_map('intval', $cats)) . ")";
    $grupo  = " GROUP BY d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf ";

    $restar = det_nal_repetidos($link, $filtro, true);
    $filtro .= " AND d.valor_cf IS NOT NULL ";
    $result = mysqli_query($link, " SELECT STRAIGHT_JOIN d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf, COUNT(*)
             FROM carpeta_familiar c
             INNER JOIN determinante_salud_cf d ON d.idcarpeta_familiar = c.idcarpeta_familiar
             WHERE " . det_nal_no_consolidada() . " AND " . $filtro . $grupo);
    while ($r = mysqli_fetch_row($result)) {
        $clave = $r[0] . '-' . $r[1] . '-' . $r[2];
        $restar[$clave] = (isset($restar[$clave]) ? $restar[$clave] : 0) + (int)$r[3];
    }

    $indice = det_mun_existe_indice($link, 'idx_dscf_det_cat_item_valor') ? 'FORCE INDEX (idx_dscf_det_cat_item_valor)' : 'USE INDEX ()';

    $valores = array();
    $result = mysqli_query($link, " SELECT d.idcat_determinante_salud, d.iditem_determinante_salud, d.valor_cf, COUNT(*)
             FROM determinante_salud_cf d " . $indice . "
             WHERE " . $filtro . $grupo);
    while ($r = mysqli_fetch_row($result)) {
        $clave  = $r[0] . '-' . $r[1] . '-' . $r[2];
        $conteo = (int)$r[3] - (isset($restar[$clave]) ? $restar[$clave] : 0);
        if ($conteo <= 0) continue;
        $c[(int)$r[0]]['conteo'][$r[1]][(int)$r[2]] = $conteo;
        $valores[(int)$r[0]][(int)$r[2]] = true;
    }
    return det_mun_series($c, $valores);
}

/* Familias distintas por nivel de riesgo: 'SIN RIESGO' => cantidad, ...
   Sin $id: nivel nacional. $campo: columna de carpeta_familiar que se filtra (ver det_mun_campo).
   El texto se convierte a un número antes de quitar repetidos: es unas 3 veces más
   rápido que COUNT(DISTINCT) agrupando por el texto. */
function det_nal_familias_por_riesgo($link, $id = null, $campo = 'iddepartamento') {
    $niveles  = array(1 => 'SIN RIESGO', 2 => 'RIESGO LEVE', 3 => 'RIESGO MODERADO', 4 => 'RIESGO GRAVE', 5 => 'RIESGO MUY GRAVE');
    $familias = array_fill_keys($niveles, 0);
    $nivel = " CASE e.determinante_salud ";
    foreach ($niveles as $k => $nombre) {
        $nivel .= " WHEN '" . $nombre . " EN LAS DETERMINANTES DE LA SALUD' THEN " . $k;
    }
    $nivel .= " ELSE 0 END ";

    $consultas = array(
         1 => " SELECT DISTINCT " . $nivel . " AS k, e.idcarpeta_familiar FROM evaluacion_familiar_cf e ",
        -1 => " SELECT STRAIGHT_JOIN DISTINCT " . $nivel . " AS k, e.idcarpeta_familiar
                FROM carpeta_familiar c
                INNER JOIN evaluacion_familiar_cf e ON e.idcarpeta_familiar = c.idcarpeta_familiar
                WHERE " . det_nal_no_consolidada()
    );
    if ($id !== null) {
        $consultas = array(1 => " SELECT STRAIGHT_JOIN DISTINCT " . $nivel . " AS k, e.idcarpeta_familiar
                FROM carpeta_familiar c
                INNER JOIN evaluacion_familiar_cf e ON e.idcarpeta_familiar = c.idcarpeta_familiar
                WHERE " . det_mun_condicion($id, $campo));
    }
    foreach ($consultas as $signo => $sql) {
        $result = mysqli_query($link, " SELECT k, COUNT(*) FROM (" . $sql . ") x GROUP BY k ");
        while ($r = mysqli_fetch_row($result)) {
            if (isset($niveles[$r[0]])) $familias[$niveles[$r[0]]] += $signo * (int)$r[1];
        }
    }
    return $familias;
}

/* Pantalla de carga: se envía al navegador ANTES de las consultas pesadas */
function det_nal_cargando($texto) {
    // Liberar la sesión: si no, las otras ventanas del mismo usuario esperan a que termine esta
    session_write_close();
    echo '<style>
    #pantalla-carga { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(255,255,255,0.95); z-index: 9999999;
        display: flex; flex-direction: column; justify-content: center; align-items: center; transition: opacity 0.5s ease; font-family: Arial, sans-serif; }
    .spinner-loader { width: 60px; height: 60px; border: 6px solid #f3f3f3; border-top: 6px solid #FFA500; border-radius: 50%; animation: girar 1s linear infinite; margin-bottom: 20px; }
    .texto-loader { color: #FFA500; font-size: 18px; font-weight: bold; letter-spacing: 1px; text-align: center; }
    @keyframes girar { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando ' . $texto . ', por favor espere...</div>
</div>
';
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
}

/* Oculta la pantalla de carga cuando la página terminó de cargar */
function det_nal_fin_carga() {
    return "<script>
    window.addEventListener('load', function() {
        var loader = document.getElementById('pantalla-carga');
        if (loader) {
            loader.style.opacity = '0';
            setTimeout(function() { loader.style.display = 'none'; }, 500);
        }
    });
</script>
";
}
