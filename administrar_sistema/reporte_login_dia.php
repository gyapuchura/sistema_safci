<?php include("../cabf.php");?>
<?php include("../inc.config.php");?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 	    = date("Y-m-d");
$gestion    = date("Y");

$fecha_r = explode('-',$fecha);
$f_emision = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];

?>
<!DOCTYPE HTML>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<title>MEDI-SAFCI CONCURRENCIA DIA</title>

		<script type="text/javascript" src="../sala_situacional/jquery.min.js"></script>

	</head>
	<body>
<script src="../js/highcharts.js"></script>
<script src="../js/modules/exporting.js"></script>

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
        border-top: 6px solid #7cb5ec; /* Turquesa corporativo de referencias */
        border-radius: 50%;
        animation: girar 1s linear infinite;
        margin-bottom: 20px;
    }
    .texto-loader {
        color: #7cb5ec;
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
    <div class="texto-loader">Procesando INGRESOS DEL DIA, por favor espere...</div>
</div>
<?php
    // MAGIA BACKEND: Obligamos a Apache/PHP a pintar esto en la pantalla del usuario YA
    if (ob_get_level() == 0) ob_start();
    echo str_pad('', 4096); // Hack de 4KB para forzar el vaciado en servidores con GZIP
    ob_flush();
    flush();
?> 

<h4 style="font-family: Arial; font-size: 16px; color: #2D56CF; text-align: center;">INGRESOS A SISTEMA MEDI-SAFCI HOY <?php echo $f_emision;?></h4>

<table width="1000" border="1" align="center" cellspacing="0">
		  <tbody>
		    <tr>
		      <td width="37" style="font-family: Arial; font-size: 12px; color: #2D56CF; text-align: center;">N°</td>
              <td width="250" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">NOMBRE DEL USUARIO</td>
              <td width="100" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">DEPARTAMENTO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">MUNICIPIO</td>
              <td width="200" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">ESTABLECIMIENTO</td>
              <td width="100" style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">PERFIL DE USUARIO</td>
              <td width="110" style="color: #2D56CF; font-family: Arial; font-size: 12px; text-align: center;">FECHA Y HORA DE INGRESO</td>

		     <!--- <td width="106" style="color: #2D56CF; font-size: 12px; font-family: Arial; text-align: center;">F302A</td>  --->
	        </tr>
            <?php
    $numero=1;
    $sql =" SELECT idlog_login, usuario, fecha_hora, ip FROM log_login WHERE fecha='$fecha' ORDER BY idlog_login DESC ";
    $result = mysqli_query($link,$sql);
    $ingresos = array();
    while ($row = mysqli_fetch_array($result)) { $ingresos[] = $row; }

    // Datos de todos los usuarios del día en UNA consulta (antes: una consulta por cada ingreso).
    $sel_usr = " nombre.nombre, nombre.paterno, nombre.materno, departamento.departamento, municipios.municipio, establecimiento_salud.establecimiento_salud, usuarios.perfil ";
    $tablas_usr = " usuarios, nombre, personal, dato_laboral, departamento, municipios, establecimiento_salud ";
    $cond_usr = " usuarios.idnombre=nombre.idnombre AND personal.idnombre=nombre.idnombre AND  personal.iddato_laboral=dato_laboral.iddato_laboral ";
    $cond_usr.= " AND dato_laboral.iddepartamento=departamento.iddepartamento AND dato_laboral.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud  ";
    $cond_usr.= " AND establecimiento_salud.idmunicipio=municipios.idmunicipio ";

    $datos_usuario = array(); // clave: usuario tal como figura en log_login
    $claves = array();
    foreach ($ingresos as $ing) { $claves[(string)$ing[1]] = true; }
    if (count($claves) > 0) {
        // Usuarios del día como tabla derivada: cada fila conserva la clave exacta de log_login
        // y la comparación usuarios.usuario = clave es la misma que hacía la consulta original.
        $lista = array();
        foreach (array_keys($claves) as $k) { $lista[] = "SELECT '".mysqli_real_escape_string($link, (string)$k)."' AS clave"; }
        $filas_por_clave = array();
        $sql_u = " SELECT l.clave, ".$sel_usr." FROM (".implode(" UNION ALL ", $lista).") l, ".$tablas_usr;
        // la clave se convierte a la intercalación de usuarios.usuario: compara igual que el literal de la consulta original
        $col = mysqli_fetch_array(mysqli_query($link, " SELECT character_set_name, collation_name FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='usuarios' AND column_name='usuario' "));
        $clave_sql = $col ? "CONVERT(l.clave USING ".$col[0].") COLLATE ".$col[1] : "l.clave";
        $sql_u.= " WHERE ".$cond_usr." AND usuarios.usuario=".$clave_sql." ";
        $result_u = mysqli_query($link, $sql_u);
        if (!$result_u) {
            // Si la consulta agrupada fallara (p. ej. por intercalaciones distintas), se usa la consulta original por usuario
            foreach (array_keys($claves) as $k) { $filas_por_clave[(string)$k] = array(null, null); }
        }
        while ($result_u && $fu = mysqli_fetch_array($result_u)) {
            $filas_por_clave[(string)$fu[0]][] = array($fu[1], $fu[2], $fu[3], $fu[4], $fu[5], $fu[6], $fu[7]);
        }
        foreach (array_keys($claves) as $k) {
            $k = (string)$k;
            $n = isset($filas_por_clave[$k]) ? count($filas_por_clave[$k]) : 0;
            if ($n == 0) {
                $datos_usuario[$k] = null;                 // sin datos: la fila no se muestra (igual que antes)
            } elseif ($n == 1) {
                $datos_usuario[$k] = $filas_por_clave[$k][0];
            } else {
                // Varias coincidencias (usuario repetido): consulta original, para mostrar la misma fila que antes
                $result2 = mysqli_query($link, " SELECT ".$sel_usr." FROM ".$tablas_usr." WHERE ".$cond_usr." AND usuarios.usuario='".mysqli_real_escape_string($link, $k)."' ");
                $datos_usuario[$k] = $result2 ? mysqli_fetch_array($result2) : null;
            }
        }
    }

    foreach ($ingresos as $row) {
        $clave_usuario = (string)$row[1];
        if ($row2 = $datos_usuario[$clave_usuario]){
    ?>
		    <tr>
		      <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $numero;?></td>
              <td style="font-size: 12px; font-family: Arial;"><?php echo mb_strtoupper($row2[0]." ".$row2[1]." ".$row2[2]);?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[3];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[4];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[5];?></td>
              <td style="font-size: 12px; font-family: Arial; text-align: center;"><?php echo $row2[6];?></td>
		      <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">
              <?php echo $row[2];?>
              </td>
		     <!--- <td style="font-size: 12px; color: #2D56CF; font-family: Arial; text-align: center;">&nbsp;</td> --->
	        </tr>
            <?php
        }
        $numero=$numero+1;
        }
        ?>
	      </tbody>
    </table>

    <script>
    // Evitamos que el usuario baje por la página mientras carga
    document.body.classList.add('bloqueado');

    // Escuchamos el evento 'load', que se dispara solo cuando TODO ha cargado
    window.addEventListener('load', function() {
        const loader = document.getElementById('pantalla-carga');
        if(loader) {
            // Animación de desvanecimiento
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
                document.body.classList.remove('bloqueado');
            }, 500); // Se remueve del DOM tras medio segundo
        }
    });
</script>

</body>
</html>