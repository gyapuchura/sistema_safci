<?php
/**
 * BITÁCORA ÚNICA DE EDICIONES (tabla bitacora_edicion, base_datos/bitacora_edicion.sql)
 *
 * Uso típico dentro de la transacción del guardado:
 *
 *   $cambios = bitacora_diferencias($fila_antes, $fila_despues, array('campo1', 'campo2'));
 *   if (!$cambios) { ... "No se realizó ningún cambio" ... }
 *   ... UPDATE ...
 *   bitacora_registrar($link, 'REFERENCIA', 'referencia_hc', $id, $cambios, $motivo, $idusuario, $idestablecimiento);
 *
 * - Solo se registran los campos cuyo valor realmente cambió.
 * - Todos los cambios de una llamada comparten el mismo `grupo` (un guardado = un grupo).
 * - No abre ni cierra transacciones: se usa dentro de la del guardado, para que el dato
 *   y su registro se guarden juntos o no se guarde ninguno.
 * - Ante cualquier error lanza Exception (el guardado debe deshacerse).
 */

/** Valor tal como se guarda en la bitácora: NULL para vacío, texto para lo demás. */
function bitacora_valor($v)
{
    if ($v === null) {
        return null;
    }
    if (is_bool($v)) {
        return $v ? '1' : '0';
    }
    if (is_array($v)) {
        return $v ? implode(', ', array_map('strval', $v)) : null;
    }
    $v = trim((string)$v);
    return $v === '' ? null : $v;
}

/**
 * Compara dos filas (arreglos campo => valor) en los campos indicados.
 * Devuelve array(campo => array(anterior, nuevo)) solo con los que cambiaron.
 * '' y NULL se consideran iguales (vacío); los números se comparan como texto ('5' = '5').
 */
function bitacora_diferencias(array $antes, array $despues, array $campos)
{
    $cambios = array();
    foreach ($campos as $campo) {
        $a = bitacora_valor(array_key_exists($campo, $antes) ? $antes[$campo] : null);
        $n = bitacora_valor(array_key_exists($campo, $despues) ? $despues[$campo] : null);
        if ($a !== $n) {
            $cambios[$campo] = array($a, $n);
        }
    }
    return $cambios;
}

/** IP del usuario (la que llega al servidor). */
function bitacora_ip()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    return $ip !== '' ? substr($ip, 0, 45) : null;
}

/**
 * Registra los cambios de un guardado.
 *   $cambios: array(campo => array(valor_anterior, valor_nuevo)), por ejemplo el resultado de bitacora_diferencias().
 *   $grupo: si un mismo guardado toca varias tablas, pasar el mismo valor (bitacora_nuevo_grupo()) en cada llamada.
 * Devuelve el código de grupo (o '' si no había cambios que registrar).
 */
function bitacora_nuevo_grupo()
{
    return bin2hex(random_bytes(16));
}

function bitacora_registrar($link, $modulo, $tabla, $id_registro, array $cambios, $motivo, $idusuario, $idestablecimiento = null, $grupo = null)
{
    $grupo  = ($grupo !== null && preg_match('/^[a-f0-9]{32}$/', (string)$grupo)) ? (string)$grupo : bitacora_nuevo_grupo();
    $fecha  = (new DateTime('now', new DateTimeZone('America/La_Paz')))->format('Y-m-d H:i:s');
    $motivo = bitacora_valor($motivo);
    $motivo = $motivo !== null ? mb_substr($motivo, 0, 255, 'UTF-8') : null;
    $ip     = bitacora_ip();
    $idest  = ($idestablecimiento !== null && $idestablecimiento !== '') ? (int)$idestablecimiento : null;

    $sql = "INSERT INTO bitacora_edicion (grupo, modulo, tabla, id_registro, campo, valor_anterior, valor_nuevo,
                                          motivo, fecha_cambio, idusuario, idestablecimiento_salud, ip)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $n = 0;
    foreach ($cambios as $campo => $par) {
        $anterior = bitacora_valor(isset($par[0]) ? $par[0] : null);
        $nuevo    = bitacora_valor(isset($par[1]) ? $par[1] : null);
        if ($anterior === $nuevo) {
            continue;
        }
        $st = mysqli_prepare($link, $sql);
        if (!$st) {
            throw new Exception('bitacora: ' . mysqli_error($link));
        }
        $id_reg = (int)$id_registro;
        $iduser = (int)$idusuario;
        $campo  = (string)$campo;
        mysqli_stmt_bind_param($st, 'sssisssssiis', $grupo, $modulo, $tabla, $id_reg, $campo, $anterior, $nuevo,
                               $motivo, $fecha, $iduser, $idest, $ip);
        if (!mysqli_stmt_execute($st)) {
            $error = mysqli_stmt_error($st);
            mysqli_stmt_close($st);
            throw new Exception('bitacora: ' . $error);
        }
        mysqli_stmt_close($st);
        $n++;
    }
    return $n > 0 ? $grupo : '';
}

/**
 * Cambios de un registro, el más reciente primero, con el nombre del usuario y del establecimiento.
 * Si se pasa $campo, solo los de ese campo.
 */
function bitacora_listar($link, $modulo, $id_registro, $campo = null)
{
    $sql = "SELECT b.idbitacora_edicion, b.grupo, b.tabla, b.id_registro, b.campo, b.valor_anterior, b.valor_nuevo, b.motivo,
                   b.fecha_cambio, b.idusuario, TRIM(CONCAT_WS(' ', n.nombre, n.paterno, n.materno)) AS usuario,
                   e.establecimiento_salud AS establecimiento
              FROM bitacora_edicion b
              LEFT JOIN usuarios u ON u.idusuario = b.idusuario
              LEFT JOIN nombre n ON n.idnombre = u.idnombre
              LEFT JOIN establecimiento_salud e ON e.idestablecimiento_salud = b.idestablecimiento_salud
             WHERE b.modulo = ? AND b.id_registro = ?" . ($campo !== null ? " AND b.campo = ?" : "") . "
             ORDER BY b.fecha_cambio DESC, b.idbitacora_edicion DESC";

    $st = mysqli_prepare($link, $sql);
    if (!$st) {
        throw new Exception('bitacora: ' . mysqli_error($link));
    }
    $id_reg = (int)$id_registro;
    if ($campo !== null) {
        mysqli_stmt_bind_param($st, 'sis', $modulo, $id_reg, $campo);
    } else {
        mysqli_stmt_bind_param($st, 'si', $modulo, $id_reg);
    }
    mysqli_stmt_execute($st);
    // Lectura sin mysqli_stmt_get_result (no depende de mysqlnd)
    $meta = mysqli_stmt_result_metadata($st);
    $fila = array();
    $refs = array();
    while ($c = mysqli_fetch_field($meta)) {
        $fila[$c->name] = null;
        $refs[] = &$fila[$c->name];
    }
    mysqli_stmt_bind_result($st, ...$refs);
    $filas = array();
    while (mysqli_stmt_fetch($st)) {
        $copia = array();
        foreach ($fila as $k => $v) {
            $copia[$k] = $v;
        }
        $filas[] = $copia;
    }
    mysqli_stmt_close($st);
    return $filas;
}

/** ¿El registro tuvo alguna edición? (para mostrar el botón de historial solo cuando corresponde) */
function bitacora_tiene_cambios($link, $modulo, $id_registro)
{
    $st = mysqli_prepare($link, "SELECT 1 FROM bitacora_edicion WHERE modulo = ? AND id_registro = ? LIMIT 1");
    if (!$st) {
        return false;
    }
    $id_reg = (int)$id_registro;
    mysqli_stmt_bind_param($st, 'si', $modulo, $id_reg);
    mysqli_stmt_execute($st);
    mysqli_stmt_store_result($st);
    $hay = mysqli_stmt_num_rows($st) > 0;
    mysqli_stmt_close($st);
    return $hay;
}
