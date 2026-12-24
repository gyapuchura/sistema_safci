<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	    = date("Y-m-d");
$gestion    = date("Y");

/* Parámetros (convertidos a entero para evitar inyección SQL) */
$idfactor_riesgo_cf = isset($_GET['idfactor_riesgo_cf']) ? (int)$_GET['idfactor_riesgo_cf'] : 0;

/* PAGINACIÓN: antes la página listaba TODOS los registros del país de una sola vez
   (factores grandes: más de 200.000 filas y más de 200 MB de HTML). */
$opciones_por_pagina = array(50, 100, 200, 500);
$por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : 100;
if (!in_array($por_pagina, $opciones_por_pagina)) { $por_pagina = 100; }
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) { $pagina = 1; }

$sql_fr = " SELECT  idfactor_riesgo_cf, factor_riesgo_cf FROM factor_riesgo_cf WHERE idfactor_riesgo_cf='$idfactor_riesgo_cf' ";
$result_fr = mysqli_query($link,$sql_fr);
$row_fr = mysqli_fetch_array($result_fr);
$riesgo = $row_fr ? $row_fr[1] : '';

/* Enlace a otra página conservando los parámetros */
function url_pagina($p, $idfactor_riesgo_cf, $por_pagina, $total) {
    return 'detalle_salud_integrantes_nal.php?idfactor_riesgo_cf=' . $idfactor_riesgo_cf
         . '&por_pagina=' . $por_pagina . '&pagina=' . $p . '&total=' . $total;
}

/* Barra de navegación: « Primera ‹ Anterior  1 … 4 5 [6] 7 8 … 40  Siguiente › Última » */
function barra_paginas($pagina, $paginas, $idfactor_riesgo_cf, $por_pagina, $total) {
    if ($paginas <= 1) { return; }
    echo '<div class="paginacion">';
    if ($pagina > 1) {
        echo '<a href="' . url_pagina(1, $idfactor_riesgo_cf, $por_pagina, $total) . '">&laquo; Primera</a>';
        echo '<a href="' . url_pagina($pagina - 1, $idfactor_riesgo_cf, $por_pagina, $total) . '">&lsaquo; Anterior</a>';
    } else {
        echo '<span class="inactivo">&laquo; Primera</span><span class="inactivo">&lsaquo; Anterior</span>';
    }
    $desde = max(1, $pagina - 2);
    $hasta = min($paginas, $pagina + 2);
    if ($desde > 1) {
        echo '<a href="' . url_pagina(1, $idfactor_riesgo_cf, $por_pagina, $total) . '">1</a>';
        if ($desde > 2) { echo '<span class="puntos">&hellip;</span>'; }
    }
    for ($p = $desde; $p <= $hasta; $p++) {
        if ($p == $pagina) {
            echo '<span class="actual">' . number_format($p, 0, ',', '.') . '</span>';
        } else {
            echo '<a href="' . url_pagina($p, $idfactor_riesgo_cf, $por_pagina, $total) . '">' . number_format($p, 0, ',', '.') . '</a>';
        }
    }
    if ($hasta < $paginas) {
        if ($hasta < $paginas - 1) { echo '<span class="puntos">&hellip;</span>'; }
        echo '<a href="' . url_pagina($paginas, $idfactor_riesgo_cf, $por_pagina, $total) . '">' . number_format($paginas, 0, ',', '.') . '</a>';
    }
    if ($pagina < $paginas) {
        echo '<a href="' . url_pagina($pagina + 1, $idfactor_riesgo_cf, $por_pagina, $total) . '">Siguiente &rsaquo;</a>';
        echo '<a href="' . url_pagina($paginas, $idfactor_riesgo_cf, $por_pagina, $total) . '">&Uacute;ltima &raquo;</a>';
    } else {
        echo '<span class="inactivo">Siguiente &rsaquo;</span><span class="inactivo">&Uacute;ltima &raquo;</span>';
    }
    echo '</div>';
}

$estilo_td = 'font-family: Arial; font-size: 12px; text-align: center;';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>DETALLE SALUD DE INTEGRANTES</title>
  <style>
    .paginacion { text-align: center; font-family: Arial; font-size: 12px; margin: 12px 0; }
    .paginacion a, .paginacion span { display: inline-block; padding: 4px 9px; margin: 2px; border: 1px solid #2D56CF; border-radius: 3px; }
    .paginacion a { color: #2D56CF; text-decoration: none; }
    .paginacion a:hover { background-color: #e8eefc; }
    .paginacion .actual { background-color: #2D56CF; color: #fff; font-weight: bold; }
    .paginacion .inactivo { color: #aaa; border-color: #ddd; }
    .paginacion .puntos { border: none; }
    .resumen-paginas { text-align: center; font-family: Arial; font-size: 12px; color: #333; }
    .resumen-paginas form { display: inline; margin-left: 10px; }
    .resumen-paginas select, .resumen-paginas input { font-family: Arial; font-size: 12px; }
  </style>
</head>
	<body>
<!-- PANTALLA DE CARGA BEGIN -->
<style>
    #pantalla-carga {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(255, 255, 255, 0.95);
        z-index: 9999999;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        transition: opacity 0.5s ease;
        font-family: Arial, sans-serif;
    }
    .spinner-loader {
        width: 60px;
        height: 60px;
        border: 6px solid #f3f3f3;
        border-top: 6px solid #FFA500;
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #FFA500;
        font-size: 18px;
        font-weight: bold;
        letter-spacing: 1px;
    }
    @keyframes girar {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    body.bloqueado { overflow: hidden; }
</style>
<div id="pantalla-carga">
    <div class="spinner-loader"></div>
    <div class="texto-loader">Procesando SALUD DE LOS INTEGRANTES, por favor espere...</div>
</div>
<script>document.body.classList.add('bloqueado');</script>
<?php
    // Enviar la pantalla de carga al navegador ANTES de las consultas pesadas
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // relleno de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?>
<!-- PANTALLA DE CARGA END -->
<?php
/* Mismos filtros que antes: factor de riesgo + carpeta CONSOLIDADA (se lista cada registro).
   STRAIGHT_JOIN: se parte de integrante_factor_riesgo (índice por factor, ya ordenado por su id);
   el plan del optimizador partía de carpeta_familiar y era el doble de lento. */
$from = " FROM integrante_factor_riesgo
          INNER JOIN integrante_cf ON integrante_cf.idintegrante_cf = integrante_factor_riesgo.idintegrante_cf
          INNER JOIN nombre ON nombre.idnombre = integrante_cf.idnombre
          INNER JOIN carpeta_familiar ON carpeta_familiar.idcarpeta_familiar = integrante_cf.idcarpeta_familiar
          WHERE integrante_factor_riesgo.idfactor_riesgo_cf = '$idfactor_riesgo_cf'
            AND carpeta_familiar.estado = 'CONSOLIDADO' ";

/* Total de registros: se cuenta al entrar y luego viaja en los enlaces de la paginación
   (contar todo el país en cada página costaría ~1,5 s más) */
$total = isset($_GET['total']) ? (int)$_GET['total'] : -1;
if ($total < 0) {
    $result_t = mysqli_query($link, " SELECT STRAIGHT_JOIN COUNT(*) $from ");
    $row_t = $result_t ? mysqli_fetch_row($result_t) : array(0);
    $total = (int)$row_t[0];
}
$paginas = max(1, (int)ceil($total / $por_pagina));
if ($pagina > $paginas) { $pagina = $paginas; }
$inicio = ($pagina - 1) * $por_pagina;

$sql = " SELECT STRAIGHT_JOIN carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia,
                nombre.nombre, nombre.paterno, nombre.materno, integrante_cf.edad
         $from
         ORDER BY integrante_factor_riesgo.idintegrante_factor_riesgo
         LIMIT $inicio, $por_pagina ";
$result = mysqli_query($link, $sql);
?>
  <h3 style="font-family: Arial; text-align: center;">FACTORES DE RIESGO</h3>
  <h3 style="font-family: Arial; text-align: center; font-size: 18px;"><?php echo mb_strtoupper($riesgo);?></h3>
  <h3 style="font-family: Arial; text-align: center; font-size: 18px;">NIVEL NACIONAL</h3>

  <div class="resumen-paginas">
    <?php if ($total > 0) { ?>
    Mostrando <strong><?php echo number_format($inicio + 1, 0, ',', '.');?></strong> a
    <strong><?php echo number_format(min($inicio + $por_pagina, $total), 0, ',', '.');?></strong> de
    <strong><?php echo number_format($total, 0, ',', '.');?></strong> registros
    &nbsp;|&nbsp; Página <?php echo number_format($pagina, 0, ',', '.');?> de <?php echo number_format($paginas, 0, ',', '.');?>
    <?php } else { ?>
    No se encontraron registros
    <?php } ?>
    <form method="get" action="detalle_salud_integrantes_nal.php">
      <input type="hidden" name="idfactor_riesgo_cf" value="<?php echo $idfactor_riesgo_cf;?>">
      <input type="hidden" name="total" value="<?php echo $total;?>">
      Filas por página:
      <select name="por_pagina" onchange="this.form.pagina.value = 1; this.form.submit();">
        <?php foreach ($opciones_por_pagina as $op) { ?>
        <option value="<?php echo $op;?>"<?php echo $op == $por_pagina ? ' selected' : '';?>><?php echo $op;?></option>
        <?php } ?>
      </select>
      Ir a la página:
      <input type="number" name="pagina" min="1" max="<?php echo $paginas;?>" value="<?php echo $pagina;?>" style="width: 70px;">
      <input type="submit" value="Ir">
    </form>
  </div>

<?php barra_paginas($pagina, $paginas, $idfactor_riesgo_cf, $por_pagina, $total); ?>

	<table width="664" border="1" align="center">
	  <tbody>
        <tr>
            <td width="17" style="<?php echo $estilo_td;?>"><strong>N°</strong></td>
            <td width="62" style="<?php echo $estilo_td;?>"><strong>CÓDIGO</strong></td>
            <td width="62" style="<?php echo $estilo_td;?>"><strong>FAMILIA</strong></td>
            <td width="62" style="<?php echo $estilo_td;?>"><strong>NOMBRE</strong></td>
            <td width="62" style="<?php echo $estilo_td;?>"><strong>PATERNO</strong></td>
            <td width="78" style="<?php echo $estilo_td;?>"><strong>MATERNO</strong></td>
            <td width="78" style="<?php echo $estilo_td;?>"><strong>EDAD</strong></td>
            <td width="47" style="<?php echo $estilo_td;?>"><strong>CARPETA FAMILIAR</strong></td>
        </tr>
        <?php
        $numero = $inicio + 1;   // la numeración continúa de una página a otra
        while ($result && ($row = mysqli_fetch_array($result))) {
        ?>
	    <tr>
        <td style="<?php echo $estilo_td;?>"><?php echo $numero;?></td>
        <td style="<?php echo $estilo_td;?>"><?php echo $row[1];?></td>
        <td style="<?php echo $estilo_td;?>"><?php echo $row[2];?></td>
        <td style="<?php echo $estilo_td;?>"><?php echo mb_strtoupper($row[3]);?></td>
        <td style="<?php echo $estilo_td;?>"><?php echo mb_strtoupper($row[4]);?></td>
        <td style="<?php echo $estilo_td;?>"><?php echo mb_strtoupper($row[5]);?></td>
	    <td style="<?php echo $estilo_td;?>" align="center"><?php echo $row[6];?></td>
        <td style="<?php echo $estilo_td;?>">
        <a href="imprime_carpeta_familiar.php?idcarpeta_familiar=<?php echo $row[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1400,height=800,top=50, left=200, scrollbars=YES'); return false;">
        <?php echo $row[1];?></a>
        </td>
        </tr>
        <?php
            $numero++;
        }
        ?>
      </tbody>
    </table>

<?php barra_paginas($pagina, $paginas, $idfactor_riesgo_cf, $por_pagina, $total); ?>

	<p>&nbsp;</p>

<!-- OCULTAR PANTALLA DE CARGA BEGIN -->
<script>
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
<!-- OCULTAR PANTALLA DE CARGA END -->
</body>
</html>
