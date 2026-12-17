<?php
/*
 * Funciones compartidas por las estimaciones poblacionales (páginas y reportes Excel).
 *
 * Antes cada celda de la tabla (unidad x grupo etáreo x género) ejecutaba una consulta que
 * traía TODAS las filas a PHP solo para contarlas con mysqli_num_rows. Ahora se ejecuta UNA
 * sola consulta que cuenta integrantes por unidad + género + edad, y en PHP se suman por grupo
 * con la misma regla del original: edad BETWEEN valor_inf AND valor_sup (incluye ambos extremos;
 * si dos grupos se solapan, la persona se cuenta en ambos, igual que antes).
 */

/* Grupos etáreos de la estimación (la tabla puede no existir en algunas bases: devuelve vacío) */
function ep_grupos_etareos($link) {
    $grupos = array();
    $result = mysqli_query($link, " SELECT idgrupo_etareo_pb, grupo_etareo_pb, valor_inf, valor_sup FROM grupo_etareo_pb ORDER BY idgrupo_etareo_pb ");
    if ($result) {
        while ($row = mysqli_fetch_array($result)) {
            $grupos[] = $row;
        }
    }
    return $grupos;
}

/* Conteo de integrantes (carpetas CONSOLIDADAS) por unidad + género + edad.
   $campo: columna de carpeta_familiar por la que se agrupa.
   Devuelve [id_unidad][idgenero][edad] => cantidad */
function ep_conteo_por_edad($link, $campo, $ids) {
    $permitidos = array('idestablecimiento_salud', 'idmunicipio', 'iddepartamento');
    if (!in_array($campo, $permitidos, true) || empty($ids)) return array();

    $ids = implode(',', array_map('intval', $ids));

    /* Si existe el índice idx_nom_id_genero (base_datos/indices_optimizacion_reportes.sql) se fuerza su uso:
       el optimizador prefiere la clave primaria de "nombre", que obliga a leer filas completas del disco
       (medido: ~19 s contra ~6,6 s a nivel nacional). Si el índice no existe, la consulta funciona igual. */
    $forzar = '';
    $r_idx = mysqli_query($link, " SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE()
                                   AND table_name = 'nombre' AND index_name = 'idx_nom_id_genero' LIMIT 1 ");
    if ($r_idx && mysqli_num_rows($r_idx) > 0) {
        $forzar = 'FORCE INDEX (idx_nom_id_genero)';
    }

    $sql = " SELECT c.$campo, n.idgenero, i.edad, COUNT(*) AS cantidad
             FROM carpeta_familiar c
             INNER JOIN integrante_cf i ON i.idcarpeta_familiar = c.idcarpeta_familiar
             INNER JOIN nombre n $forzar ON n.idnombre = i.idnombre
             WHERE c.estado = 'CONSOLIDADO' AND n.idgenero IN (1, 2)
               AND c.$campo IN ($ids) AND i.edad IS NOT NULL
             GROUP BY c.$campo, n.idgenero, i.edad ";
    $conteo = array();
    $result = mysqli_query($link, $sql);
    if ($result) {
        while ($r = mysqli_fetch_array($result)) {
            $conteo[(int)$r[0]][(int)$r[1]][(int)$r[2]] = (int)$r[3];
        }
    }
    return $conteo;
}

/* Suma los integrantes de una unidad/género cuya edad está en [inf, sup] */
function ep_contar_grupo($conteo, $id, $idgenero, $inf, $sup) {
    if ($inf === null || $sup === null || !isset($conteo[$id][$idgenero])) return 0;
    $inf = (float)$inf;
    $sup = (float)$sup;
    $total = 0;
    foreach ($conteo[$id][$idgenero] as $edad => $cantidad) {
        if ($edad >= $inf && $edad <= $sup) $total += $cantidad;
    }
    return $total;
}

/* Imprime las 3 filas (Género / Mujer / Hombre) de una unidad */
function ep_filas_unidad($grupos, $conteo, $id) {
    echo "                <tr>\n                  <td style=\"text-align: center\">Género</td>\n";
    foreach ($grupos as $g) {
        echo '                  <td width="40" style="text-align: center">'.htmlspecialchars($g[1])."</td>\n";
    }
    echo "                </tr>\n                <tr>\n                  <td width=\"80\" style=\"text-align: center\">1.- Mujer </td>\n";
    foreach ($grupos as $g) {
        echo '                  <td width="40" style="text-align: center">'.ep_contar_grupo($conteo, $id, 1, $g[2], $g[3])."</td>\n";
    }
    echo "                </tr>\n                <tr>\n                  <td width=\"80\" style=\"text-align: center\">2.- Hombre</td>\n";
    foreach ($grupos as $g) {
        echo '                  <td width="40" style="text-align: center">'.ep_contar_grupo($conteo, $id, 2, $g[2], $g[3])."</td>\n";
    }
    echo "                  </tr>\n";
}

/* Pantalla de "Procesando..." (solo para las páginas, NO para los Excel) */
function ep_pantalla_carga() {
?>
    <style>
    #pantalla-carga {
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
        background-color: rgba(255, 255, 255, 0.95); z-index: 9999999;
        display: flex; flex-direction: column; justify-content: center; align-items: center;
        transition: opacity 0.5s ease; font-family: Arial, sans-serif;
    }
    .spinner-loader {
        width: 60px; height: 60px; border: 6px solid #f3f3f3;
        border-top: 6px solid #7cb5ec; /* Turquesa corporativo de referencias */
        border-radius: 50%; animation: girar 1s linear infinite; margin-bottom: 20px;
    }
    .texto-loader { color: #7cb5ec; font-size: 18px; font-weight: bold; letter-spacing: 1px; }
    @keyframes girar { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    body.bloqueado { overflow: hidden; }
    </style>
    <div id="pantalla-carga">
        <div class="spinner-loader"></div>
        <div class="texto-loader">Procesando ESTIMACIÓN POBLACIONAL, por favor espere...</div>
    </div>
    <script>
    document.body.classList.add('bloqueado');
    window.addEventListener('load', function() {
        var loader = document.getElementById('pantalla-carga');
        if (loader) {
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500);
        }
    });
    </script>
<?php
    /* Enviamos la pantalla de carga al navegador ANTES de ejecutar las consultas */
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
}
