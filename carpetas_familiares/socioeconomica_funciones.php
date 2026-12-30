<?php
/* =====================================================================================
   Conteo de características socioeconómicas (grafica_socioeconomica_cf.php, nacional;
   grafica_socioeconomica_cf_dep.php, departamental; grafica_socioeconomica_cf_mun.php, municipal;
   grafica_socioeconomica_cf_est.php, establecimiento de salud;
   grafica_socioeconomica_cf_af.php, área de influencia;
   grafica_socioeconomica_cf_op.php, médico operativo; grafica_socioeconomica_cf_red.php, red de salud).

   Unidad de conteo: FAMILIAS, no registros. Si una familia tiene la misma característica
   guardada más de una vez, vale su último registro. Solo carpetas CONSOLIDADAS.
   ===================================================================================== */

/* $conteos['NO' | 'SI'][idsocio_economica] = familias. Sin $id: nivel nacional.
   $campo: columna de carpeta_familiar a la que corresponde $id */
function socio_conteos($link, $id = null, $campo = 'iddepartamento') {
    if ($id === null) return socio_conteos_nacional($link);
    if (!in_array($campo, array('iddepartamento', 'idred_salud', 'idmunicipio', 'idestablecimiento_salud', 'idarea_influencia', 'idusuario'), true)) return array();
    return socio_conteos_por_campo($link, (int)$id, $campo);
}

/* STRAIGHT_JOIN: parte de las carpetas del nivel pedido (departamento, red, municipio...). El MAX de (id * 2 + 1 si es SI) deja el
   último registro de cada familia e ítem junto con su valor: impar = SI, par = NO */
function socio_conteos_por_campo($link, $id, $campo) {
    $conteos = array();
    $result = mysqli_query($link, " SELECT u.ultimo % 2, u.idsocio_economica, COUNT(*) FROM (
                 SELECT STRAIGHT_JOIN s.idsocio_economica, MAX(s.idsocio_economica_cf * 2 + (s.valor = 'SI')) AS ultimo
                 FROM carpeta_familiar c
                 INNER JOIN socio_economica_cf s ON s.idcarpeta_familiar = c.idcarpeta_familiar
                 WHERE c.estado = 'CONSOLIDADO' AND c." . $campo . " = " . $id . " AND s.valor IN ('SI', 'NO')
                 GROUP BY s.idcarpeta_familiar, s.idsocio_economica) u
             GROUP BY u.ultimo % 2, u.idsocio_economica
             ORDER BY 1, 2 ");
    while ($r = mysqli_fetch_row($result)) {
        $conteos[$r[0] == 1 ? 'SI' : 'NO'][$r[1]] = (int)$r[2];
    }
    return $conteos;
}

/* A nivel nacional agrupar por familia en MySQL tarda más de 20 s (~3 millones de registros).
   Se recorre la tabla en orden de registro y cada respuesta pisa a la anterior de la misma
   familia: 1 byte por familia e ítem (~26 MB, 2-3 s) */
function socio_conteos_nacional($link) {
    $r = mysqli_fetch_row(mysqli_query($link, " SELECT MAX(idcarpeta_familiar) FROM carpeta_familiar "));
    $vacio = str_repeat("\0", (int)$r[0] + 1);

    $consolidada = $vacio;
    $result = mysqli_query($link, " SELECT idcarpeta_familiar FROM carpeta_familiar WHERE estado = 'CONSOLIDADO' AND idcarpeta_familiar <= " . (int)$r[0]);
    while ($r = mysqli_fetch_row($result)) {
        $consolidada[(int)$r[0]] = "\1";
    }

    $ultima = array(); // ítem => respuesta de cada familia: 1 = NO, 2 = SI
    $result = mysqli_query($link, " SELECT idcarpeta_familiar, idsocio_economica, valor FROM socio_economica_cf
                                    WHERE valor IN ('SI', 'NO') ORDER BY idsocio_economica_cf ", MYSQLI_USE_RESULT);
    while ($r = mysqli_fetch_row($result)) {
        $carpeta = (int)$r[0];
        if (!isset($consolidada[$carpeta]) || $consolidada[$carpeta] !== "\1") continue;
        if (!isset($ultima[$r[1]])) $ultima[$r[1]] = $vacio;
        $ultima[$r[1]][$carpeta] = (strtoupper(trim($r[2])) === 'SI') ? "\2" : "\1";
    }
    mysqli_free_result($result);

    $conteos = array();
    foreach (array('NO' => 1, 'SI' => 2) as $valor => $marca) {
        foreach ($ultima as $item => $respuestas) {
            $n = count_chars($respuestas, 1);
            if (isset($n[$marca])) $conteos[$valor][$item] = $n[$marca];
        }
    }
    return $conteos;
}

/* Familias con un valor en un ítem (0 si no hay) */
function conteo_socio($conteos, $valor, $id) {
    return isset($conteos[$valor][$id]) ? $conteos[$valor][$id] : 0;
}
