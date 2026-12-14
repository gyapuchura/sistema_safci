<?php include("../cabf.php"); ?>
<?php include("../inc.config.php"); ?>
<?php
date_default_timezone_set('America/La_Paz');
$fecha_ram	= date("Ymd");
$fecha 		= date("Y-m-d");
$hora       = date("H:i");
$gestion    = date("Y");
 
$idusuario_ss  =  $_SESSION['idusuario_ss'];
$idnombre_ss   =  $_SESSION['idnombre_ss'];
$perfil_ss     =  $_SESSION['perfil_ss'];

$idnombre_integrante_ss  = $_GET['idnombre_integrante'];

$sql_n =" SELECT nombre.idnombre, nombre.nombre, nombre.paterno, nombre.materno, nombre.ci, nombre.fecha_nac, nacionalidad.nacionalidad, genero.genero  ";
$sql_n.=" FROM nombre, genero, nacionalidad WHERE nombre.idgenero=genero.idgenero AND nombre.idnacionalidad=nacionalidad.idnacionalidad AND nombre.idnombre='$idnombre_integrante_ss'  ";
$result_n=mysqli_query($link,$sql_n);
$row_n=mysqli_fetch_array($result_n);
        
?>
<!doctype html>
<html lang="es" translate="no">
<head>
<meta charset="UTF-8">
<meta name="google" content="notranslate">
<title>HISTORIA CLINICA</title>
<style>
  /****** impresión por defecto en tamaño carta ****/
  @page { size: letter portrait; margin: 5mm; }
  @media print {
    body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display: none; }
    /****** no partir filas entre hojas ni dejar un título de sección solo al pie ****/
    tr, img { break-inside: avoid; page-break-inside: avoid; }
    tr.barra-titulo { break-after: avoid; page-break-after: avoid; }
  }
</style>
</head>
<body>
<table width="900" border="0" align="center" id="formulario_hc">
  <tbody>
    <tr>
      <td width="197"><img src="../implementacion_safci/mds_logo.jpg" width="193" height="85" alt=""/></td>
      <td width="546"><p style="text-align: center; font-family: Arial; font-size: 24px;"><strong>HISTORIA CLÍNICA</strong></p>
      <p style="text-align: center; font-family: Arial; font-size: 12px;"><a href="#" id="btn_descargar_pdf" class="no-print" onclick="descargarPDF(); return false;">DESCARGAR EN PDF</a></p></td>
      <td width="151"><img src="../implementacion_safci/logo_safci_doc.png" width="126" height="84" alt=""/></br>
      </br><span style="font-family: Arial; font-size: 9px;">Código R.A. - SALUD INE 101/2010</span></td>
    </tr>
    <tr>
      <td colspan="3"><table width="900" border="0" cellspacing="0">
        <tbody>
          <tr>
            <td width="792" colspan="5" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #FFFFFF;">A. DATOS ADMINISTRATIVOS</td>
            </tr>
          <tr>
            <td colspan="5">&nbsp;</td>
          </tr>
          <tr>
            <td colspan="5">
              
            <?php             
                $sql_cf =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, carpeta_familiar.fecha_apertura, integrante_cf.idintegrante_cf ";
                $sql_cf.=" FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND integrante_cf.idnombre='$idnombre_integrante_ss'  ";
                $result_cf=mysqli_query($link,$sql_cf);
                if ($row_cf=mysqli_fetch_array($result_cf)) {           
            ?>
                        
            <table width="900" border="0">
              <tbody>
                <tr>
                  <td width="502">
                  <?php  
                    $sql_pr =" SELECT nombre.paterno, nombre.materno, nombre.nombre, nombre.fecha_nac, genero.genero, profesion.profesion, integrante_datos_cf.ocupacion, ";
                    $sql_pr.=" ubicacion_cf.avenida_calle, ubicacion_cf.no_puerta, ubicacion_cf.nombre_edificio, tipo_area_influencia.tipo_area_influencia, area_influencia.area_influencia, ";
                    $sql_pr.=" municipios.municipio, provincias.provincia, establecimiento_salud.establecimiento_salud, red_salud.red_salud, integrante_cf.idparentesco FROM nombre, genero, integrante_cf, integrante_datos_cf, ";
                    $sql_pr.=" carpeta_familiar, ubicacion_cf, profesion, red_salud, municipios, provincias, establecimiento_salud, area_influencia, tipo_area_influencia WHERE nombre.idgenero=genero.idgenero AND ";
                    $sql_pr.=" integrante_cf.idnombre=nombre.idnombre AND integrante_datos_cf.idintegrante_cf=integrante_cf.idintegrante_cf AND integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND  ";
                    $sql_pr.=" ubicacion_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND integrante_datos_cf.idprofesion=profesion.idprofesion AND ubicacion_cf.idred_salud=red_salud.idred_salud AND ";
                    $sql_pr.=" ubicacion_cf.idmunicipio=municipios.idmunicipio AND ubicacion_cf.idestablecimiento_salud=establecimiento_salud.idestablecimiento_salud AND ";
                    $sql_pr.=" area_influencia.idtipo_area_influencia=tipo_area_influencia.idtipo_area_influencia AND ubicacion_cf.idarea_influencia=area_influencia.idarea_influencia AND ";
                    $sql_pr.=" municipios.idprovincia=provincias.idprovincia AND carpeta_familiar.idcarpeta_familiar='$row_cf[0]' AND  integrante_cf.idparentesco='1' ";
                    $result_pr=mysqli_query($link,$sql_pr);
                    if ($row_pr=mysqli_fetch_array($result_pr)) {
                      
                  ?>
                  <table width="502" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td width="149" rowspan="9" style="font-family: Arial; font-size: 9px; text-align: center;">Sello Institucional</td>
                        <td colspan="2" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #FFFFFF;">RESPONSABLE DE FAMILIA</td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Apellido Paterno: <?php echo $row_pr[0];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Apellido Materno: <?php echo $row_pr[1];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Nombres: <?php echo $row_pr[2];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td width="177" style="font-family: Arial; font-size: 12px;">Fecha de nacimiento: 
                          <?php 
                          $fecha_n = explode('-', $row_pr[3]);
                          $fecha_nac = $fecha_n[2].'/'.$fecha_n[1].'/'.$fecha_n[0];
                          echo $fecha_nac; ?></td>
                        <td width="162" style="font-family: Arial; font-size: 12px;">Sexo: <?php echo $row_pr[4];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Ocupación: ..... Productivas: <?php echo $row_pr[5];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Reproductivas: <?php echo $row_pr[6];?></td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Gestión Comunitaria:</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Establecimiento: </td>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Dirección: <?php echo $row_pr[7];?> <?php echo $row_pr[8];?> <?php echo $row_pr[9];?></td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;"><?php echo $row_pr[14];?></td>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Comunidad: <?php echo $row_pr[10];?> <?php echo $row_pr[11];?></td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Red de Salud: <?php echo $row_pr[15];?></td>
                        <td style="font-family: Arial; font-size: 12px;">Municipio: <?php echo $row_pr[12];?></td>
                        <td style="font-family: Arial; font-size: 12px;">Provincia: <?php echo $row_pr[13];?></td>
                      </tr>
                    </tbody>
                  </table>
                <?php } ?>
                
                </td>
                  <td width="54">&nbsp;</td>
                  <td width="332" valign="top"><table width="333" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td width="110" style="font-family: Arial; font-size: 12px;">No. H.C.</td>
                        <td width="212" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">No Carpeta Familiar</td>
                        <td style="font-family: Arial; font-size: 12px;"><?php echo $row_cf[1];?></td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">No SUMI</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                    </tbody>
                  </table></td>
                </tr>
              </tbody>
            </table>

          <?php }  ?>
          
          </td>
          </tr>
          <tr>
            <td colspan="5">&nbsp;</td>
          </tr>
          <tr>
            <td colspan="5" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">B. IDENTIFICACION DEL PACIENTE / USUARIO</td>
          </tr>
          <tr>
            <td colspan="5"><table width="900" border="1" cellspacing="0">
              <tbody>
                <tr>
                  <td width="175" style="font-family: Arial; font-size: 12px;">Apellido Paterno: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[2];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Apellido Materno:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[3];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Nombres:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[1];?></td>
                </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Fecha de nacimiento: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">
                    <?php 
                    $fecha_n = explode('-',$row_n[5]);
                    $fecha_nac = $fecha_n[2].'/'.$fecha_n[1].'/'.$fecha_n[0];
                    echo $fecha_nac; ?></td>
                  <td width="81" style="font-family: Arial; font-size: 12px;">Sexo: </td>
                  <td width="81" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[7];?></td>
                  <td width="77" style="font-family: Arial; font-size: 12px;">Procedencia: </td>
                  <td width="74" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[6];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Cédula de Identidad: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_n[4];?></td>
                </tr>

            <?php             
                $sql_cf =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, carpeta_familiar.fecha_apertura, integrante_cf.idintegrante_cf ";
                $sql_cf.=" FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND integrante_cf.idnombre='$idnombre_integrante_ss'  ";
                $result_cf=mysqli_query($link,$sql_cf);
                if ($row_cf=mysqli_fetch_array($result_cf)) {      
                  
                  $sql4 =" SELECT integrante_datos_cf.idintegrante_datos_cf, estado_civil.estado_civil, nivel_instruccion.nivel_instruccion, profesion.profesion, integrante_datos_cf.ocupacion, contribuye_cf.contribuye_cf ";
                  $sql4.=" FROM integrante_datos_cf, estado_civil, nivel_instruccion, profesion, contribuye_cf WHERE integrante_datos_cf.idestado_civil=estado_civil.idestado_civil ";
                  $sql4.=" AND integrante_datos_cf.idnivel_instruccion=nivel_instruccion.idnivel_instruccion AND integrante_datos_cf.idprofesion=profesion.idprofesion ";
                  $sql4.=" AND integrante_datos_cf.idcontribuye_cf=contribuye_cf.idcontribuye_cf AND integrante_datos_cf.idintegrante_cf='$row_cf[4]'";
                  $result4 = mysqli_query($link,$sql4);
                  $row4 = mysqli_fetch_array($result4);
            ?>

<!----------------------- PERSONA CARPETIZADA BEGIN ------------------->

                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Idioma Hablado:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">
                    <?php                                     
                        $sql_idh =" SELECT idioma.idioma FROM idioma_cf, idioma WHERE idioma_cf.ididioma=idioma.ididioma  ";
                        $sql_idh.=" AND idioma_cf.idorigen_idioma='2' AND idioma_cf.idcarpeta_familiar='$row_cf[0]' ";
                        $result_idh = mysqli_query($link,$sql_idh);
                        if ($row_idh = mysqli_fetch_array($result_idh)) {
                         echo $row_idh[0];
                        } 
                        ?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Idioma Materno:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">
                        <?php                                     
                        $sql_idm =" SELECT idioma.idioma FROM idioma_cf, idioma WHERE idioma_cf.ididioma=idioma.ididioma  ";
                        $sql_idm.=" AND idioma_cf.idorigen_idioma='1' AND idioma_cf.idcarpeta_familiar='$row_cf[0]' ";
                        $result_idm = mysqli_query($link,$sql_idm);
                        if ($row_idm = mysqli_fetch_array($result_idm)) {
                         echo $row_idm[0];
                        } ?>
                  </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Auto pertenencia cultural:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">
                    <?php                                     
                        $sql_nac =" SELECT nacion.nacion FROM integrante_cf, nacion WHERE integrante_cf.idnacion=nacion.idnacion  ";
                        $sql_nac.=" AND integrante_cf.idnombre='$idnombre_integrante_ss' AND integrante_cf.idcarpeta_familiar='$row_cf[0]' ";
                        $result_nac = mysqli_query($link,$sql_nac);
                        if ($row_nac = mysqli_fetch_array($result_nac)) {
                         echo $row_nac[0];
                        } ?>
                  </td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Ocupación: Productivas:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row4[3];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Reproductivas:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row4[4];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Gestión Comunitaria:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">¿Quién (s) decidieron para que acuda al servicio de salud? </td>
                  <td width="60" style="font-family: Arial; font-size: 12px;">Pareja </td>
                  <td width="73" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td style="font-family: Arial; font-size: 12px;">Hijo/a (s) </td>
                  <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td style="font-family: Arial; font-size: 12px;">Otro familiar</td>
                  <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td width="68" style="font-family: Arial; font-size: 12px;">Usted mismo </td>
                  <td width="49" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td width="57" style="font-family: Arial; font-size: 12px;">Otro</td>
                  <td width="59" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Estado civil:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row4[1];?></td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Escolaridad:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row4[2];?></td>
                  <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Grupo Sanguíneo:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Factor Rh: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Otros: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                </tbody>
              </table></td>
          </tr>
<!------------------------ PERSONA CARPETIZADA END -------------------->
             <?php } else { ?>
<!----------------------- PERSONA NO CARPETIZADA BEGIN ------------------->

                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Idioma Hablado:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Idioma Materno:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Auto pertenencia cultural:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Ocupación: Productivas:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Reproductivas:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Gestión Comunitaria:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">¿Quién (s) decidieron para que acuda al servicio de salud? </td>
                  <td width="60" style="font-family: Arial; font-size: 12px;">Pareja </td>
                  <td width="73" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td style="font-family: Arial; font-size: 12px;">Hijo/a (s) </td>
                  <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td style="font-family: Arial; font-size: 12px;">Otro familiar</td>
                  <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td width="68" style="font-family: Arial; font-size: 12px;">Usted mismo </td>
                  <td width="49" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td width="57" style="font-family: Arial; font-size: 12px;">Otro</td>
                  <td width="59" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Estado civil:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Escolaridad:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">Grupo Sanguíneo:</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Factor Rh: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">Otros: </td>
                  <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                  </tr>
                </tbody>
              </table></td>
          </tr>

<!------------------------ PERSONA NO CARPETIZADA END -------------------->

             <?php } ?>

          <tr>
            <td colspan="5"><table width="900" border="0">
              <tbody>
                <tr>
                  <td width="300" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">C. ANTECEDENTES PEDIATRICOS</td>
                  <td colspan="3" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">E. ANTECEDENTES GINECO-OBSTETRICOS</td>
                  </tr>
                <tr>
                  <td><table width="300" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td width="80" style="font-family: Arial; font-size: 12px;">Peso RN:</td>
                        <td width="62" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td width="83" style="font-family: Arial; font-size: 12px;">Tipo de Parto</td>
                        <td width="57" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">Obs. Perinatales:</td>
                        <td colspan="2" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                      <tr>
                        <td colspan="3" style="font-family: Arial; font-size: 12px;">Lactancia: exclusiva/periódica (meses)</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                    </tbody>
                  </table>
                    <table width="300" border="1" cellspacing="0">
                      <tbody>
                        <tr>
                          <td colspan="6" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">D. VACUNAS</td>
                          </tr>
                        <tr>
                          <td width="178" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td width="22" style="font-family: Arial; font-size: 12px;">1</td>
                          <td width="18" style="font-family: Arial; font-size: 12px;">2</td>
                          <td width="18" style="font-family: Arial; font-size: 12px;">3</td>
                          <td width="18" style="font-family: Arial; font-size: 12px;">4</td>
                          <td width="20" style="font-family: Arial; font-size: 12px;">5</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">BCG</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Polio</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">DPT</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Pentavalente</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Sarampión</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Triple vírica</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Fiebre amarilla</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Hepatitis B</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">D.T.</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                          <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        </tr>
                      </tbody>
                    </table></td>
                  <td width="315" valign="top" style="font-family: Arial; font-size: 12px;"><table width="300" border="0">
                    <tbody>
                      <tr>
                        <td>EMBARAZOS</td>
                        <td>G : </td>
                        <td>P: </td>
                        <td>A : </td>
                        <td>C : </td>
                      </tr>
                    </tbody>
                  </table>
                    <table width="300" border="1" cellspacing="0">
                      <tbody>
                        <tr>
                          <td rowspan="2" style="text-align: center">Año </td>
                          <td rowspan="2" style="text-align: center">Duración meses</td>
                          <td colspan="2" style="text-align: center">Tipo de Parto</td>
                          <td colspan="2" style="text-align: center">No. De RN(s)</td>
                          <td rowspan="2" style="text-align: center">Aborto</td>
                        </tr>
                        <tr>
                          <td style="text-align: center">Vaginal</td>
                          <td style="text-align: center">Cesarea</td>
                          <td style="text-align: center">vivo(s) </td>
                          <td style="text-align: center">muerto(s)</td>
                          </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                          <td>&nbsp;</td>
                        </tr>
                      </tbody>
                    </table></td>
                  <td width="150" valign="top" style="font-family: Arial; font-size: 12px;"><table width="150" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td colspan="2" style="text-align: center">PAP</td>
                        </tr>
                      <tr>
                        <td style="text-align: center">Fecha</td>
                        <td style="text-align: center">Resultado</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                    </tbody>
                  </table></td>
                  <td width="150" valign="top" style="font-family: Arial; font-size: 12px;"><table width="150" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td colspan="2" style="text-align: center">Anticoncepción</td>
                        </tr>
                      <tr>
                        <td style="text-align: center">Inicio </td>
                        <td style="text-align: center">Método</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                      <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                    </tbody>
                  </table></td>
                </tr>
              </tbody>
            </table></td>
          </tr>
          <tr>
            <td colspan="5"><table width="900" border="0">
              <tbody>
                <tr>
                  <td width="240" valign="top"><table width="300" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td colspan="3" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">F. ANTECEDENTES PATOLOGICOS</td>
                        </tr>
                      <tr>
                        <td width="166" style="font-family: Arial; font-size: 12px;">Hospitalizaciones por:</td>
                        <td width="46" style="font-family: Arial; font-size: 12px;">Año</td>
                        <td width="74" style="font-family: Arial; font-size: 12px;">Evolución</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                    </tbody>
                  </table>
                    <table width="300" border="1" cellspacing="0">
                      <tbody>
                        <tr>
                          <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">I. FACTORES DE RIESGO SOCIALES</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Procedencia :</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Viajes a:</td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px;">Otros:</td>
                        </tr>
                      </tbody>
                    </table></td>
                  <td width="283" valign="top"><table width="300" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td colspan="4" bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">G. MEDICAMENTOS EN ENF. CRONICAS</td>
                        </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Inicio </td>
                        <td style="font-family: Arial; font-size: 12px;">Medicamento </td>
                        <td style="font-family: Arial; font-size: 12px;">Dosificación</td>
                        <td style="font-family: Arial; font-size: 12px;">Final</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                       <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                    </tbody>
                  </table>
                    <table width="300" border="1" cellspacing="0">
                      <tbody>
                        <tr>
                          <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">J. OBSERVACIONES</td>
                        </tr>
                        <tr>
                          <td>&nbsp;</td>
                        </tr>
                      </tbody>
                    </table></td>
                  <td width="363" valign="top">
                    
              <?php             
                $sql_cf =" SELECT carpeta_familiar.idcarpeta_familiar, carpeta_familiar.codigo, carpeta_familiar.familia, carpeta_familiar.fecha_apertura, integrante_cf.idintegrante_cf ";
                $sql_cf.=" FROM integrante_cf, carpeta_familiar WHERE integrante_cf.idcarpeta_familiar=carpeta_familiar.idcarpeta_familiar AND integrante_cf.idnombre='$idnombre_integrante_ss'  ";
                $result_cf=mysqli_query($link,$sql_cf);
                if ($row_cf=mysqli_fetch_array($result_cf)) {           
            ?>

            <!--------- FACTORES DE RIESGO PERSONA CARPETIZADA BEGIN ------->

              <table width="300" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;"> H. FACTORES DE RIESGO</td>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">PERSONAL</td>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">FAMILIAR</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Hipertensión Arterial Sistémica</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr1 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '9' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                        $result_fr1 = mysqli_query($link,$sql_fr1);
                        if ($row_fr1 = mysqli_fetch_array($result_fr1)) {
                         echo 'X';
                        } ?>
                          </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr1 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '9' AND idcarpeta_familiar = '$row_cf[0]' ";
                        $result_fr1 = mysqli_query($link,$sql_fr1);
                        if ($row_fr1 = mysqli_fetch_array($result_fr1)) {
                         echo 'X';
                        } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Diabetes</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '10' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '10' AND idcarpeta_familiar = '$row_cf[0]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Sobrepeso</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Abuso de Alcohol</td>
                        <td style="font-family: Arial; font-size: 12px;  text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '2' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '2' AND idcarpeta_familiar = '$row_cf[0]' ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Habito de Fumar</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '3' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '3' AND idcarpeta_familiar = '$row_cf[0]'  ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Transfusiones</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Cirugías</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Transtornos del SNC</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Tuberculosis</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">                         
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '1' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '1' AND idcarpeta_familiar = '$row_cf[0]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Desnutrición</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          
                        </td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Drogas</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '4' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          <?php                                     
                          $sql_fr3 =" SELECT idintegrante_factor_riesgo, idcarpeta_familiar FROM integrante_factor_riesgo WHERE idfactor_riesgo_cf = '4' AND idcarpeta_familiar = '$row_cf[0]'  ";
                          $result_fr3 = mysqli_query($link,$sql_fr3);
                          if ($row_fr3 = mysqli_fetch_array($result_fr3)) {
                          echo 'X';
                          } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Sífilis</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Otros</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '19' AND idcarpeta_familiar = '$row_cf[0]' AND idintegrante_cf = '$row_cf[4]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                        <?php                                     
                        $sql_fr2 =" SELECT idintegrante_morbilidad, idcarpeta_familiar FROM integrante_morbilidad WHERE idmorbilidad_cf = '19' AND idcarpeta_familiar = '$row_cf[0]' ";
                        $result_fr2 = mysqli_query($link,$sql_fr2);
                        if ($row_fr2 = mysqli_fetch_array($result_fr2)) {
                         echo 'X';
                        } ?>
                        </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      </tbody>
                  </table>
            <!--------- FACTORES DE RIESGO PERSONA CARPETIZADA END --------->

             <?php } else { ?>

            <!--------- FACTORES DE RIESGO PERSONA NO CARPETIZADA BEGIN ------->

                  <table width="300" border="1" cellspacing="0">
                    <tbody>
                      <tr>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;"> H. FACTORES DE RIESGO</td>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">PERSONAL</td>
                        <td bgcolor="#000000" style="text-align: center; font-family: Arial; font-size: 12px; color: #ffffff;">FAMILIAR</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Hipertensión Arterial Sistémica</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Diabetes</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Sobrepeso</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Abuso de Alcohol</td>
                        <td style="font-family: Arial; font-size: 12px;  text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Habito de Fumar</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Transfusiones</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Cirugías</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Transtornos del SNC</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Tuberculosis</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Desnutrición</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">
                          
                        </td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Drogas</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Sífilis</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">Otros</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                        <td style="font-family: Arial; font-size: 12px;">&nbsp;</td>
                      </tr>
                      </tbody>
                  </table>
            <!--------- FACTORES DE RIESGO PERSONA NO CARPETIZADA END --------->

             <?php } ?>                
                
                </td>
                </tr>
              </tbody>
            </table></td>
          </tr>
          <tr>
            <td colspan="5">&nbsp;</td>
          </tr>
          <tr>
            <td colspan="5"><table width="900" border="0">
              <tbody>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;"><strong>INSTRUCTIVO:</strong></td>
                </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">SUBJETIVO: Motivo de consulta y/o sintomas que el paciente refiere durante la anamnesis.</td>
                </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">OBJETIVO: Hallazgos del exámen físico y/o resultados de exámenes de laboratorio y complementarios</td>
                </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">ANÁLISIS: Lista de problemas detectados: diagnóstico, signos o sintomas a seguir, resultados de laboratorio patológico, antecedentes personales.</td>
                </tr>
                <tr>
                  <td style="font-family: Arial; font-size: 12px;">PLAN DE ACCIÓN: Tratamientos, orientaciones, seguimientos, exámenes complementarios necesarios para cada problema.</td>
                </tr>
              </tbody>
            </table></td>
          </tr>
          <tr>
            <td colspan="5">&nbsp;</td>
          </tr>
          <tr>
            <td colspan="5">

     <!---- HISTORIAL DE ATENCIONES - BEGIN ----->   

    <?php
        $numero_at=1;
        $sql_at =" SELECT idatencion_psafci, idnombre, edad, idtipo_atencion, codigo, fecha_registro, hora_registro, idusuario FROM atencion_psafci WHERE idnombre = '$idnombre_integrante_ss' ORDER BY fecha_registro ASC";
        $result_at = mysqli_query($link,$sql_at);
        if ($row_at = mysqli_fetch_array($result_at)){
        mysqli_field_seek($result_at,0);
        while ($field_at = mysqli_fetch_field($result_at)){
        } do {          
    ?>
            <table width="900" border="1" align="center" cellspacing="0">
                <tbody>
                  <tr>
                    <td width="100" valign="top">     
                      <!---- SIGNOS VITALES DINAMICA - BEGIN ----->         
                     
        <?php
            $sql_sg =" SELECT idsigno_vital_psafci, frec_cardiaca, peso, talla, imc, frec_respiratoria, presion_arterial, presion_arterial_d, temperatura, saturacion, alergia,  ";
            $sql_sg.="  descripcion_alergia, fecha_registro, edad FROM signo_vital_psafci WHERE idnombre ='$idnombre_integrante_ss' AND idatencion_psafci='$row_at[0]' ORDER BY idsigno_vital_psafci DESC LIMIT 1 ";
            $result_sg = mysqli_query($link,$sql_sg);
            if ($row_sg = mysqli_fetch_array($result_sg)){
            mysqli_field_seek($result_sg,0);           
            while ($field_sg = mysqli_fetch_field($result_sg)){
            } do {
        ?>

            <table width="100" border="0" cellspacing="0">
              <tbody>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FECHA:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">
                  <?php 
                  $fecha_r = explode('-', $row_at[5]);
                  $fecha_reg = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];
                  echo $fecha_reg; ?>
                </td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">EDAD:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[13];?> año(s)</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">TALLA:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[3];?></td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">PESO:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[2];?></td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">TEMP.</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[8];?></td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FC</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[1];?></td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">PA</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[6];?>/<?php echo $row_sg[7];?></td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FR</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_sg[5];?></td>
                </tr>
              </tbody>
            </table>

        <?php } 
        while ($row_sg = mysqli_fetch_array($result_sg));
             } else { ?>

          <table width="100" border="0" cellspacing="0">
            <tbody>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FECHA:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">
                  <?php 
                  $fecha_r = explode('-', $row_at[5]);
                  $fecha_reg = $fecha_r[2].'/'.$fecha_r[1].'/'.$fecha_r[0];
                  echo $fecha_reg; ?>
                  </td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">EDAD:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_at[2];?> año(s)</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">TALLA:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">PESO:</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">TEMP.</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FC</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">PA</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              <tr>
                <td bgcolor="#E4E4E4" style="font-family: Arial; font-size: 12px;">FR</td>
                </tr>
              <tr>
                <td style="font-family: Arial; font-size: 12px; text-align: center;">&nbsp;</td>
                </tr>
              </tbody>
            </table>

        <?php } ?>

                      <!---- SIGNOS VITALES DINAMICA - END -----> 
                    </td>
                    <td width="800" valign="top">
                    <!--------------- TIPO DE ATENCIÓN MÉDICA ----- BEGIN -----------> 
<?php
    switch ($row_at[3]) {
      case 1: ?>
      <!--------------- ATENCIÓN POR MORBILIDAD ----- BEGIN -----------> 
          <?php
            $sql_dg =" SELECT iddiagnostico_psafci, subjetivo, objetivo, analisis, plan FROM diagnostico_psafci  ";
            $sql_dg.=" WHERE idatencion_psafci = '$row_at[0]' ORDER BY iddiagnostico_psafci DESC LIMIT 1 ";
            $result_dg = mysqli_query($link,$sql_dg);
            $row_dg = mysqli_fetch_array($result_dg);        
              ?>

      <table width="790" border="0" cellspacing="0">
          <tbody>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px;"><strong>Código de Atención:</strong></td>
              <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_at[4];?></td>
            </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
            </tr>
            <tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Subjetivo</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[1];?></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Objetivo</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[2];?></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Análisis</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[3];?></br></br>
              <?php
                  $numero_dgi=1;
                  $sql_dgi =" SELECT diagnostico_psafci.iddiagnostico_psafci, patologia.patologia, patologia.cie FROM diagnostico_psafci, patologia  ";
                  $sql_dgi.=" WHERE diagnostico_psafci.idpatologia=patologia.idpatologia AND diagnostico_psafci.idatencion_psafci='$row_at[0]' ";
                  $result_dgi = mysqli_query($link,$sql_dgi);
                  if ($row_dgi = mysqli_fetch_array($result_dgi)){
                  mysqli_field_seek($result_dgi,0);
                  while ($field_dgi = mysqli_fetch_field($result_dgi)){
                  } do {  ?>
                      
                  <?php echo "Diagnóstico ".$numero_dgi.": ".$row_dgi[1]." (".$row_dgi[2].") </br>"; ?>

                  <?php
                  $numero_dgi=$numero_dgi+1;
                  }
                  while ($row_dgi = mysqli_fetch_array($result_dgi));
                  } else {
                  }
                  ?> 
            
            </td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Plan</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[4];?></br>

                <table width="400" align="left" border="0" cellspacing="0">
                  <tbody>
                    <?php
                        $numero_t=1;
                        $sql_t =" SELECT tratamiento_psafci.idtratamiento_psafci, tipo_medicamento.tipo_medicamento, medicamento.medicamento FROM tratamiento_psafci, tipo_medicamento, medicamento ";
                        $sql_t.=" WHERE tratamiento_psafci.idtipo_medicamento=tipo_medicamento.idtipo_medicamento AND tratamiento_psafci.idmedicamento=medicamento.idmedicamento AND  ";
                        $sql_t.=" tratamiento_psafci.idatencion_psafci ='$row_at[0]' ";
                        $result_t = mysqli_query($link,$sql_t);
                        if ($row_t = mysqli_fetch_array($result_t)){
                        mysqli_field_seek($result_t,0);
                        while ($field_t = mysqli_fetch_field($result_t)){
                        } do {
                          ?>
                                              <tr>
                                                <td style="text-align: center; font-family: Arial; font-size: 12px;"><?php echo "Tratamiento ".$numero_t;?></td>
                                                <td style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_t[1];?></td>
                                                <td style="text-align: center; font-family: Arial; font-size: 12px;"><?php echo $row_t[2];?></td>
                                                </tr>
                                              <?php
                      $numero_t=$numero_t+1;
                      }
                      while ($row_t = mysqli_fetch_array($result_t));
                      } else {
                      
                      }
                    ?>
                  </tbody>
                </table>

            </td>
            </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
            </tr>
  <?php
                $numero_ref=1;
                $sql_ref =" SELECT idreferencia_hc, codigo, idestado_referencia FROM referencia_hc WHERE idatencion_psafci='$row_at[0]'  ";
                $result_ref = mysqli_query($link,$sql_ref);
                if ($row_ref = mysqli_fetch_array($result_ref)){
                mysqli_field_seek($result_ref,0);
                while ($field_ref = mysqli_fetch_field($result_ref)){
                } do {  
                  ?>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: right;"><?php echo $numero_ref;?>) CÓDIGO REFERENCIA :</td>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_ref[1];?> </td>
            </tr>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: right;">
                  <a href="../referencia_safci/imprime_formulario_d7.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=500, scrollbars=YES'); return false;">        
                  FORMULARIO d7</a>
              </td>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: left;"> 
                <?php if ($row_ref[2] == '2') { ?>
                  <a href="../referencia_safci/imprime_formulario_d7a.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">        
                  FORMULARIO d7a</a>
                <?php } else { ?>
                  
                <?php } ?>
                      
              </td>
            </tr>
                <?php
                $numero_ref = $numero_ref+1;
                  }
                  while ($row_ref = mysqli_fetch_array($result_ref));
                  } else {
                  }
                ?>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td width="15" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="183" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="353" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="241" style="font-family: Arial; font-size: 12px;"><span style="font-family: Arial; font-size: 12px; text-align: center;">
                <?php 
            $sql_r =" SELECT nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
            $sql_r.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$row_at[7]' ";
            $result_r = mysqli_query($link,$sql_r);
            $row_r = mysqli_fetch_array($result_r);                    
            echo mb_strtoupper($row_r[0]." ".$row_r[1]." ".$row_r[2]);?>
                </br>
                Nombre y firma - Médico</span></td>
              </tr>
            </tbody>
          </table>

      <!--------------- ATENCIÓN POR MORBILIDAD ----- END -----------> 
          <?php  break;
      case 2: ?>
      <!--------------- ATENCIÓN PREVENTIVA ----- BEGIN -----------> 
 
          <?php
            $sql_dg =" SELECT iddiagnostico_psafci, subjetivo, objetivo, analisis, plan FROM diagnostico_psafci  ";
            $sql_dg.=" WHERE idatencion_psafci = '$row_at[0]' ORDER BY iddiagnostico_psafci DESC LIMIT 1 ";
            $result_dg = mysqli_query($link,$sql_dg);
            $row_dg = mysqli_fetch_array($result_dg);        
          ?>

      <table width="790" border="0" cellspacing="0">
          <tbody>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px;"><strong>Código de Atención:</strong></td>
              <td colspan="2" style="font-family: Arial; font-size: 12px;"><?php echo $row_at[4];?></td>
            </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
            </tr>
            <tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Subjetivo</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[1];?></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Objetivo</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[2];?></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Análisis</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[3];?></br></br>
              <?php
                  $numero_dgi=1;
                  $sql_dgi =" SELECT diagnostico_psafci.iddiagnostico_psafci, patologia.patologia, patologia.cie FROM diagnostico_psafci, patologia  ";
                  $sql_dgi.=" WHERE diagnostico_psafci.idpatologia=patologia.idpatologia AND diagnostico_psafci.idatencion_psafci='$row_at[0]' ";
                  $result_dgi = mysqli_query($link,$sql_dgi);
                  if ($row_dgi = mysqli_fetch_array($result_dgi)){
                  mysqli_field_seek($result_dgi,0);
                  while ($field_dgi = mysqli_fetch_field($result_dgi)){
                  } do {  ?>
                      
                  <?php echo "Diagnóstico ".$numero_dgi.": ".$row_dgi[1]." (".$row_dgi[2].") </br>"; ?>

                  <?php
                  $numero_dgi=$numero_dgi+1;
                  }
                  while ($row_dgi = mysqli_fetch_array($result_dgi));
                  } else {
                  }
                  ?> 
            
            </td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><strong>Plan</strong></td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;"><?php echo $row_dg[4];?></br>

            </td>
            </tr>



            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
            </tr>
               <?php
                $numero_ref=1;
                $sql_ref =" SELECT idreferencia_hc, codigo, idestado_referencia FROM referencia_hc WHERE idatencion_psafci='$row_at[0]'  ";
                $result_ref = mysqli_query($link,$sql_ref);
                if ($row_ref = mysqli_fetch_array($result_ref)){
                mysqli_field_seek($result_ref,0);
                while ($field_ref = mysqli_fetch_field($result_ref)){
                } do {  
                  ?>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: right;"><?php echo $numero_ref;?>) CÓDIGO REFERENCIA :</td>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_ref[1];?> </td>
            </tr>
            <tr>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: right;">
                  <a href="../referencia_safci/imprime_formulario_d7.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=500, scrollbars=YES'); return false;">        
                  FORMULARIO d7</a>
              </td>
              <td colspan="2" style="font-family: Arial; font-size: 12px; text-align: left;"> 
                <?php if ($row_ref[2] == '2') { ?>
                  <a href="../referencia_safci/imprime_formulario_d7a.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">        
                  FORMULARIO d7a</a>
                <?php } else { ?>
                  
                <?php } ?>
                      
              </td>
            </tr>
                <?php
                $numero_ref = $numero_ref+1;
                  }
                  while ($row_ref = mysqli_fetch_array($result_ref));
                  } else {
                  }
                ?>
            <tr>
              <td colspan="4" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              </tr>
            <tr>
              <td width="15" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="183" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="353" style="font-family: Arial; font-size: 12px;">&nbsp;</td>
              <td width="241" style="font-family: Arial; font-size: 12px;"><span style="font-family: Arial; font-size: 12px; text-align: center;">
                <?php 
            $sql_r =" SELECT nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
            $sql_r.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$row_at[7]' ";
            $result_r = mysqli_query($link,$sql_r);
            $row_r = mysqli_fetch_array($result_r);                    
            echo mb_strtoupper($row_r[0]." ".$row_r[1]." ".$row_r[2]);?>
                </br>
                Nombre y firma - Médico</span></td>
              </tr>
            </tbody>
          </table>
      
      <!--------------- ATENCIÓN PREVENTIVA ----- END -----------> 
          <?php  break;
      case 3: ?>
      <!--------------- ATENCIÓN POR TELECONSULTA ----- BEGIN -----------> 
      
      <?php
          $numero_tel=1;
          $sql_tel =" SELECT atencion_teleconsulta.idatencion_teleconsulta, atencion_teleconsulta.idatencion_psafci, atencion_teleconsulta.idcaptacion_ts, atencion_teleconsulta.idde_ts, ";
          $sql_tel.="  atencion_teleconsulta.iden_ts, atencion_teleconsulta.idvia_comunicacion, atencion_teleconsulta.consentimiento_informado, atencion_teleconsulta.motivo_teleconsulta,atencion_teleconsulta.historia_enfermedad, ";
          $sql_tel.="  atencion_teleconsulta.examen_complementario, atencion_teleconsulta.tratamiento_teleconsulta, atencion_teleconsulta.idespecialidad_medica, atencion_teleconsulta.subespecialidad, ";
          $sql_tel.="  atencion_teleconsulta.idtiempo_ts, atencion_teleconsulta.idestado_paciente, atencion_teleconsulta.fecha_seguimiento, atencion_teleconsulta.telefono_paciente, atencion_teleconsulta.fecha_registro, ";
          $sql_tel.="  atencion_teleconsulta.hora_registro, atencion_teleconsulta.idusuario FROM atencion_teleconsulta, atencion_psafci WHERE atencion_teleconsulta.idatencion_psafci=atencion_psafci.idatencion_psafci AND  ";
          $sql_tel.="  atencion_psafci.idatencion_psafci='$row_at[0]'  ";
          $result_tel = mysqli_query($link,$sql_tel);
          if ($row_tel = mysqli_fetch_array($result_tel)){
          mysqli_field_seek($result_tel,0);
          while ($field_tel = mysqli_fetch_field($result_tel)){
          } do {        
            ?>

             <table width="780" border="0" cellspacing="0">
                <tbody>
                  <tr>
                    <td width="280" style="font-family: Arial; font-size: 12px; text-align: right;"><strong>CÓDIGO DE ATENCIÓN:</strong></td>
                    <td width="500" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_at[4];?></td>
                  </tr>
                  <tr>
                    <td width="280" style="font-family: Arial; font-size: 12px; text-align: right;"><strong>MOTIVO DE LA TELECONSULTA:</strong></td>
                    <td width="500" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[7];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>HISTORIA DE LA ENFERMEDAD ACTUAL:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[8];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>IMPRESIÓN DIAGNÓSTICA:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                    
                <?php
                $numero_dg=1;
                $sql_dg =" SELECT diagnostico_teleconsulta.iddiagnostico_teleconsulta, patologia.patologia, patologia.cie FROM diagnostico_teleconsulta, patologia  ";
                $sql_dg.=" WHERE diagnostico_teleconsulta.idpatologia=patologia.idpatologia AND diagnostico_teleconsulta.idatencion_psafci='$row_tel[1]' ";
                $result_dg = mysqli_query($link,$sql_dg);
                if ($row_dg = mysqli_fetch_array($result_dg)){
                mysqli_field_seek($result_dg,0);
                while ($field_dg = mysqli_fetch_field($result_dg)){
                } do {  ?>
                    
                <?php echo "Diagnóstico ".$numero_dg.": ".$row_dg[1]." (".$row_dg[2].") </br>"; ?>

                <?php
                $numero_dg=$numero_dg+1;
                }
                while ($row_dg = mysqli_fetch_array($result_dg));
                } else {
                }
                ?>
                    </td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>EXÁMENES COMPLEMENTARIOS O DE GABINETE:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[9];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>TRATAMIENTO:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[10];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>ESPECIALIDAD Y CIERRE DE TELECONSULTA:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                      <?php
                        $sql_es =" SELECT especialidad_medica FROM especialidad_medica WHERE idespecialidad_medica = '$row_tel[11]' ";
                        $result_es = mysqli_query($link,$sql_es);
                        $row_es = mysqli_fetch_array($result_es);
                        echo $row_es[0];
                      ?>
                    </td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;">SUBESPECIALIDAD:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[12];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;">TIEMPO:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                      <?php
                        $sql_ts =" SELECT tiempo_ts FROM tiempo_ts WHERE idtiempo_ts = '$row_tel[13]' ";
                        $result_ts = mysqli_query($link,$sql_ts);
                        $row_ts = mysqli_fetch_array($result_ts);
                        echo $row_ts[0];
                      ?>
                    </td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>ESTADO DEL PACIENTE:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                      <?php
                        $sql_ts =" SELECT estado_paciente FROM estado_paciente WHERE idestado_paciente = '$row_tel[14]' ";
                        $result_ts = mysqli_query($link,$sql_ts);
                        $row_ts = mysqli_fetch_array($result_ts);
                        echo $row_ts[0];
                      ?>
                    </td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>FECHA CONSULTA DE SEGUIMIENTO:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                    <?php 
                    $fecha_segui = explode('-', $row_tel[15]);
                    $fecha_seg = $fecha_segui[2].'/'.$fecha_segui[1].'/'.$fecha_segui[0];
                    echo $fecha_seg; ?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>TELEFÓNO CELULAR DEL PACIENTE/FAMILIAR:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[16];?></td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>NOMBRE DEL MÉDICO:</strong></td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;">
                    <?php 
                    $sql_med =" SELECT nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
                    $sql_med.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$row_tel[19]' ";
                    $result_med = mysqli_query($link,$sql_med);
                    $row_med = mysqli_fetch_array($result_med);                    
                    echo mb_strtoupper($row_med[0]." ".$row_med[1]." ".$row_med[2]);?>
                    </td>
                  </tr>
                    <?php
                      $numero_ref=1;
                      $sql_ref =" SELECT idreferencia_hc, codigo, idestado_referencia FROM referencia_hc WHERE idatencion_psafci='$row_at[0]'  ";
                      $result_ref = mysqli_query($link,$sql_ref);
                      if ($row_ref = mysqli_fetch_array($result_ref)){
                      mysqli_field_seek($result_ref,0);
                      while ($field_ref = mysqli_fetch_field($result_ref)){
                      } do {  
                        ?>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;"><?php echo $numero_ref;?>) CÓDIGO REFERENCIA :</td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_ref[1];?> </td>
                  </tr>
                  <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: right;">
                        <a href="../referencia_safci/imprime_formulario_d7.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=500, scrollbars=YES'); return false;">        
                        FORMULARIO d7</a>
                    </td>
                    <td style="font-family: Arial; font-size: 12px; text-align: left;"> 
                      <?php if ($row_ref[2] == '2') { ?>
                        <a href="../referencia_safci/imprime_formulario_d7a.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">        
                        FORMULARIO d7a</a>
                      <?php } else { ?>
                        
                      <?php } ?>
                           
                    </td>
                  </tr>
                      <?php
                      $numero_ref = $numero_ref+1;
                        }
                        while ($row_ref = mysqli_fetch_array($result_ref));
                        } else {
                        }
                      ?>

                </tbody>
              </table>
          <?php
          $numero_tel=$numero_tel+1;
          }
          while ($row_tel = mysqli_fetch_array($result_tel));
          } else {
          }
          ?>

      <!--------------- ATENCIÓN POR TELECONSULTA ----- END -----------> 
          <?php  break;
      case 4: ?>
      <!--------------- ATENCIÓN POR TELEMETRRIA ----- BEGIN -----------> 

 <?php
          $numero_tel=1;
          $sql_tel =" SELECT atencion_teleconsulta.idatencion_teleconsulta, atencion_teleconsulta.idatencion_psafci, atencion_teleconsulta.idcaptacion_ts, atencion_teleconsulta.idde_ts, ";
          $sql_tel.="  atencion_teleconsulta.iden_ts, via_comunicacion.via_comunicacion, atencion_teleconsulta.consentimiento_informado, atencion_teleconsulta.motivo_teleconsulta,atencion_teleconsulta.historia_enfermedad, ";
          $sql_tel.="  atencion_teleconsulta.examen_complementario, atencion_teleconsulta.tratamiento_teleconsulta, atencion_teleconsulta.idespecialidad_medica, atencion_teleconsulta.subespecialidad, ";
          $sql_tel.="  atencion_teleconsulta.idtiempo_ts, atencion_teleconsulta.idestado_paciente, atencion_teleconsulta.fecha_seguimiento, atencion_teleconsulta.telefono_paciente, atencion_teleconsulta.fecha_registro, ";
          $sql_tel.="  atencion_teleconsulta.hora_registro, atencion_teleconsulta.idusuario FROM atencion_teleconsulta, atencion_psafci, via_comunicacion WHERE atencion_teleconsulta.idatencion_psafci=atencion_psafci.idatencion_psafci AND  ";
          $sql_tel.="  atencion_teleconsulta.idvia_comunicacion=via_comunicacion.idvia_comunicacion AND atencion_teleconsulta.idatencion_psafci='$row_at[0]'  ";
          $result_tel = mysqli_query($link,$sql_tel);
          if ($row_tel = mysqli_fetch_array($result_tel)){
          mysqli_field_seek($result_tel,0);
          while ($field_tel = mysqli_fetch_field($result_tel)){
          } do {                   
            ?>          
                    <table width="780" align="center" border="0" cellspacing="0">
                      <tbody>
                        <tr>
                          <td width="280" style="font-family: Arial; font-size: 12px; text-align: right;"><strong>CÓDIGO DE ATENCIÓN:</strong></td>
                          <td width="500" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_at[4];?></td>
                        </tr>
                        <tr>
                          <td width="280" style="font-family: Arial; font-size: 12px; text-align: right;"><strong>MOTIVO DE LA CONSULTA POR TELEMETRÍA:</strong></td>
                          <td width="500" style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[7];?></td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>HISTORIA DE LA ENFERMEDAD ACTUAL:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[8];?></td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>IMPRESIÓN DIAGNÓSTICA:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;">
                          
                      <?php
                      $numero_dg=1;
                      $sql_dg =" SELECT diagnostico_teleconsulta.iddiagnostico_teleconsulta, patologia.patologia, patologia.cie FROM diagnostico_teleconsulta, patologia  ";
                      $sql_dg.=" WHERE diagnostico_teleconsulta.idpatologia=patologia.idpatologia AND diagnostico_teleconsulta.idatencion_psafci='$row_tel[1]' ";
                      $result_dg = mysqli_query($link,$sql_dg);
                      if ($row_dg = mysqli_fetch_array($result_dg)){
                      mysqli_field_seek($result_dg,0);
                      while ($field_dg = mysqli_fetch_field($result_dg)){
                      } do {  ?>
                          
                      <?php echo "Diagnóstico ".$numero_dg.": ".$row_dg[1]." (".$row_dg[2].") </br>"; ?>

                      <?php
                      $numero_dg=$numero_dg+1;
                      }
                      while ($row_dg = mysqli_fetch_array($result_dg));
                      } else {
                      }
                      ?>
                          </td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>TELEMETRÍA REALIZADA:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;">
                            <?php  
                            $numero1=0;                  
                            $sql1 =" SELECT examen_teleconsulta.idexamen_teleconsulta, examen_complementario.examen_complementario FROM examen_teleconsulta, examen_complementario ";
                            $sql1.=" WHERE examen_teleconsulta.idexamen_complementario=examen_complementario.idexamen_complementario AND examen_teleconsulta.idatencion_psafci='$row_at[0]' ";
                            $result1 = mysqli_query($link,$sql1);
                            if ($row1 = mysqli_fetch_array($result1)){
                            mysqli_field_seek($result1,0);
                            while ($field1 = mysqli_fetch_field($result1)){
                            } do { 
                            ?>
                              - <?php echo $row1[1];?></br>
                            <?php
                            $numero1=$numero1+1;
                            }
                            while ($row1 = mysqli_fetch_array($result1));
                            } else {
                            }
                            ?>                        
                        </td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>EXÁMENES COMPLEMENTARIOS O DE GABINETE:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[9];?></td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>COMENTARIOS:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_tel[10];?></td>
                        </tr>
                        <tr>
                          <td style="font-family: Arial; font-size: 12px; text-align: right;"><strong>NOMBRE DEL MÉDICO:</strong></td>
                          <td style="font-family: Arial; font-size: 12px; text-align: left;">
                          <?php 
                          $sql_med =" SELECT nombre.nombre, nombre.paterno, nombre.materno FROM usuarios, nombre WHERE  ";
                          $sql_med.=" usuarios.idnombre=nombre.idnombre AND usuarios.idusuario='$row_tel[19]' ";
                          $result_med = mysqli_query($link,$sql_med);
                          $row_med = mysqli_fetch_array($result_med);                    
                          echo mb_strtoupper($row_med[0]." ".$row_med[1]." ".$row_med[2]);?>
                          </td>
                        </tr>
                          <?php
                          $numero_ref=1;
                          $sql_ref =" SELECT idreferencia_hc, codigo, idestado_referencia FROM referencia_hc WHERE idatencion_psafci='$row_at[0]'  ";
                          $result_ref = mysqli_query($link,$sql_ref);
                          if ($row_ref = mysqli_fetch_array($result_ref)){
                          mysqli_field_seek($result_ref,0);
                          while ($field_ref = mysqli_fetch_field($result_ref)){
                          } do {  
                            ?>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px; text-align: right;"><?php echo $numero_ref;?>) CÓDIGO REFERENCIA :</td>
                        <td style="font-family: Arial; font-size: 12px; text-align: left;"><?php echo $row_ref[1];?> </td>
                      </tr>
                      <tr>
                        <td style="font-family: Arial; font-size: 12px; text-align: right;">
                            <a href="../referencia_safci/imprime_formulario_d7.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=500, scrollbars=YES'); return false;">        
                            FORMULARIO d7</a>
                        </td>
                        <td style="font-family: Arial; font-size: 12px; text-align: left;"> 
                          <?php if ($row_ref[2] == '2') { ?>
                            <a href="../referencia_safci/imprime_formulario_d7a.php?idreferencia_hc=<?php echo $row_ref[0];?>" target="_blank" onClick="window.open(this.href, this.target, 'width=1000,height=1000,top=50, left=600, scrollbars=YES'); return false;">        
                            FORMULARIO d7a</a>
                          <?php } else { ?>
                            
                          <?php } ?>
                              
                        </td>
                      </tr>
                          <?php
                          $numero_ref = $numero_ref+1;
                            }
                            while ($row_ref = mysqli_fetch_array($result_ref));
                            } else {
                            }
                          ?>
                      </tbody>
                    </table>
            
          <?php
          $numero_tel=$numero_tel+1;
          }
          while ($row_tel = mysqli_fetch_array($result_tel));
          } else {
          }
          ?>


      <!--------------- ATENCIÓN POR TELEMETRRIA ----- END -----------> 

          <?php  break;
      case 6: ?>

      <!--------------- ENCUESTA MÉDICA ----- BEGIN -----------> 



<?php
$sql_enc =" SELECT idencuesta_psafci, idrepeticion, idtipo_consulta, idtema_encuesta, codigo, idclasificacion_riesgo_cancer, fecha_registro FROM encuesta_psafci WHERE idatencion_psafci='$row_at[0]' ";
$result_enc=mysqli_query($link,$sql_enc);
$row_enc=mysqli_fetch_array($result_enc);

$sql_tm =" SELECT tema_encuesta FROM tema_encuesta WHERE idtema_encuesta='$row_enc[3]' ";
$result_tm=mysqli_query($link,$sql_tm);
$row_tm=mysqli_fetch_array($result_tm);

$sql_cl =" SELECT clasificacion_riesgo_cancer FROM clasificacion_riesgo_cancer WHERE idclasificacion_riesgo_cancer='$row_enc[5]' ";
$result_cl=mysqli_query($link,$sql_cl);
$row_cl=mysqli_fetch_array($result_cl);
?>

    <table width="700" border="0" align="center" cellspacing="0">
        <tbody>
          <tr>
            <td width="100" style="text-align: center; font-family: Arial; font-size: 12px;"></td>
            <td width="480" style="font-family: Arial; font-size: 12px; text-align: center;">ENCUESTA MÉDICA - <?php echo $row_enc[4];?></td>
            <td width="100" style="font-family: Arial; font-size: 12px; text-align: center;"></td>
          </tr>
      </tbody>
    </table>
  
    <table width="700" border="1" align="center" cellspacing="0">
        <tbody>
          <tr>
            <td width="30" style="text-align: center; font-family: Arial; font-size: 12px;">N°</td>
            <td width="450" style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_tm[0];?></td>
            <td width="30" style="font-family: Arial; font-size: 12px; text-align: center;">RESP.</td>
            <td width="200" style="font-family: Arial; font-size: 12px; text-align: center;"></td>
          </tr>

        <?php
            $numero=0;
            $sql5 =" SELECT pregunta_encuesta.idpregunta_encuesta, pregunta_encuesta.pregunta_encuesta, pregunta_encuesta.pregunta_complementaria, ";
            $sql5.=" respuesta_encuesta.respuesta, respuesta_encuesta.retroalimentacion FROM pregunta_encuesta, respuesta_encuesta ";
            $sql5.=" WHERE respuesta_encuesta.idpregunta_encuesta=pregunta_encuesta.idpregunta_encuesta AND respuesta_encuesta.idencuesta_psafci='$row_enc[0]' ";
            $result5 = mysqli_query($link,$sql5);
            if ($row5 = mysqli_fetch_array($result5)){
            mysqli_field_seek($result5,0);
            while ($field5 = mysqli_fetch_field($result5)){
            } do { 
        ?>
          <tr>
            <td style="text-align: center; font-family: Arial; font-size: 12px;"><?php echo $numero+1;?></td>
            <td style="font-family: Arial; font-size: 12px;"><?php echo $row5[1];?></td>
            <td style="text-align: center; font-family: Arial; font-size: 12px;"><?php echo $row5[3];?></td>
            <td style="font-family: Arial; font-size: 12px;"><?php echo $row5[2];?></br><?php echo $row5[4];?></td>
          </tr>

        <?php 
        $numero = $numero+1;
        }
        while ($row5 = mysqli_fetch_array($result5));
        } else {
        } ?>

        </tbody>
      </table>

        </br>
              
      <table width="700" border="1" align="center" cellspacing="0">
        <tbody>
          <tr>
            <td width="30" style="text-align: center; font-family: Arial; font-size: 12px;">N°</td>
            <td width="300" style="font-family: Arial; font-size: 12px; text-align: center;">OBSERVACIONES</td>
            <td width="350" style="font-family: Arial; font-size: 12px; text-align: center;">DETERMINACIONES</td>

          </tr>

    <?php
        $numero6=0;
        $sql6 =" SELECT seccion_encuesta.idseccion_encuesta, seccion_encuesta.seccion_encuesta FROM respuesta_item_cancer, item_senal_cancer, seccion_encuesta ";
        $sql6.=" WHERE respuesta_item_cancer.iditem_senal_cancer=item_senal_cancer.iditem_senal_cancer AND item_senal_cancer.idseccion_encuesta=seccion_encuesta.idseccion_encuesta ";
        $sql6.=" AND respuesta_item_cancer.idencuesta_psafci='$row_enc[0]' GROUP BY seccion_encuesta.idseccion_encuesta ";  
        $result6 = mysqli_query($link,$sql6);
        if ($row6 = mysqli_fetch_array($result6)){
        mysqli_field_seek($result6,0);
        while ($field6 = mysqli_fetch_field($result6)){
        } do { 
    ?>
          <tr>
            <td style="text-align: center; font-family: Arial; font-size: 12px;"><?php echo $numero6+1;?></td>
            <td style="font-family: Arial; font-size: 12px;"><?php echo $row6[1];?></td>
            <td style="text-align: center; font-family: Arial; font-size: 12px;">

            <?php
                $numero7=0;
                $sql7 =" SELECT respuesta_item_cancer.idrespuesta_item_cancer, item_senal_cancer.item_senal_cancer FROM respuesta_item_cancer, item_senal_cancer ";
                $sql7.=" WHERE respuesta_item_cancer.iditem_senal_cancer=item_senal_cancer.iditem_senal_cancer AND item_senal_cancer.idseccion_encuesta='$row6[0]' ";
                $sql7.=" AND respuesta_item_cancer.idencuesta_psafci='$row_enc[0]' ";
                $result7 = mysqli_query($link,$sql7);
                if ($row7 = mysqli_fetch_array($result7)){
                mysqli_field_seek($result7,0);
                while ($field7 = mysqli_fetch_field($result7)){
                } do { 
            ?>

                - <?php echo $row7[1];?> 

            <?php 
                $numero7 = $numero7+1;
                }
                while ($row7 = mysqli_fetch_array($result7));
                } else {
                } 
            ?>

            </td>
          </tr>

    <?php 
        $numero6 = $numero6+1;
        }
        while ($row6 = mysqli_fetch_array($result6));
        } else {
        } 
    ?>

        </tbody>
      </table>

      </br>
        
        <table width="700" border="1" align="center" cellspacing="0">
        <tbody>
          <tr>
            <td width="330" style="font-family: Arial; font-size: 12px; text-align: center;">CLASIFICACIÓN</td>
            <td width="350" style="font-family: Arial; font-size: 12px; text-align: center;"><?php echo $row_cl[0];?></td>
          </tr>
          </tbody>
        </table>





      <!--------------- ENCUESTA MÉDICA ----- END -----------> 
          <?php  break; 
          } ?>

                    <!--------------- TIPO DE ATENCIÓN MÉDICA ----- END ------------->                       
                    </td>
                    </tr>
                  </tbody>
              </table>

    <?php
      $numero_at=$numero_at+1;
      }
      while ($row_at = mysqli_fetch_array($result_at));
      } else {
      }
    ?>

       <!---- HISTORIAL DE ATENCIONES - END ----->                  
            </td>
          </tr>            

     
          <tr>
            <td colspan="5">&nbsp;</td>
            </tr>
          </tbody>
      </table></td>
    </tr>  

   

  </tbody>
</table>

<!----- descarga en PDF: se genera a partir de esta misma página para que quede idéntica (tamaño carta) ------>
<script src="../js/modules/html2canvas.min.js"></script>
<script src="../js/modules/jspdf.umd.min.js"></script>
<script>
/****** las filas que son solo títulos de sección (celdas con fondo negro) se marcan para no separarlas de la fila siguiente ****/
(function () {
  var filas = document.getElementById('formulario_hc').querySelectorAll('tr');
  for (var i = 0; i < filas.length; i++) {
    var c = filas[i].cells, negras = 0;
    for (var j = 0; j < c.length; j++)
      if ((c[j].getAttribute('bgcolor') || '').toLowerCase() == '#000000') negras++;
    if (c.length && negras == c.length)
      filas[i].classList.add('barra-titulo');
  }
})();

/****** alturas (en px de pantalla, desde el inicio del formulario) donde se puede cortar la hoja sin partir ninguna celda ****/
function cortesPermitidos(formulario) {
  var base = formulario.getBoundingClientRect().top;
  var filas = formulario.querySelectorAll('tr');
  var celdas = [], cortes = [];
  for (var i = 0; i < filas.length; i++) {
    var fila = filas[i];
    if (fila.classList.contains('no-print')) continue;
    //no se corta justo debajo de un título de sección, para que no quede solo al pie de la hoja
    if (!fila.classList.contains('barra-titulo'))
      cortes.push(fila.getBoundingClientRect().bottom - base);
    for (var j = 0; j < fila.cells.length; j++) {
      //las celdas que contienen otra tabla no cuentan: se puede cortar entre las filas de la tabla interna
      if (fila.cells[j].querySelector('table')) continue;
      var r = fila.cells[j].getBoundingClientRect();
      celdas.push([r.top - base, r.bottom - base]);
    }
  }
  return cortes.filter(function (y) {
    return !celdas.some(function (c) { return c[0] < y - 1 && c[1] > y + 1; });
  });
}

function descargarPDF() {
  var boton = document.getElementById('btn_descargar_pdf');
  var formulario = document.getElementById('formulario_hc');
  boton.textContent = 'GENERANDO PDF...';

  var margen = 5, anchoHoja = 215.9, altoHoja = 279.4;
  var anchoUtil = anchoHoja - 2*margen, altoUtil = altoHoja - 2*margen;
  var escala = 3;   //resolución de la captura, para que el texto se vea nítido
  var cortes = cortesPermitidos(formulario);

  html2canvas(formulario, {
    scale: escala, useCORS: true, backgroundColor: '#ffffff',
    onclone: function (doc) {
      //en el PDF los enlaces (formularios d7 / d7a) se muestran como texto normal
      var enlaces = doc.querySelectorAll('#formulario_hc a');
      for (var i = 0; i < enlaces.length; i++) { enlaces[i].style.color = '#000000'; enlaces[i].style.textDecoration = 'none'; }
      //el botón se oculta sin quitarle su espacio, para no mover las alturas medidas
      var botones = doc.querySelectorAll('a.no-print');
      for (var j = 0; j < botones.length; j++) botones[j].style.visibility = 'hidden';
    }
  }).then(function (canvas) {
    var pdf = new jspdf.jsPDF({ unit: 'mm', format: 'letter', orientation: 'portrait' });
    var anchoPx = formulario.getBoundingClientRect().width;
    var altoTotal = canvas.height / escala;
    var altoHojaPx = altoUtil * anchoPx / anchoUtil;   //alto de una hoja expresado en px del formulario
    var inicio = 0, primera = true;

    while (inicio < altoTotal - 1) {
      var fin = Math.min(inicio + altoHojaPx, altoTotal);
      if (fin < altoTotal) {
        //se corta en la última fila completa que entra en la hoja
        var validos = cortes.filter(function (y) { return y > inicio + 20 && y <= fin; });
        if (validos.length) fin = validos[validos.length - 1];
      }
      var trozo = document.createElement('canvas');
      trozo.width = canvas.width;
      trozo.height = Math.round((fin - inicio) * escala);
      var ctx = trozo.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, trozo.width, trozo.height);
      ctx.drawImage(canvas, 0, Math.round(inicio * escala), canvas.width, trozo.height, 0, 0, canvas.width, trozo.height);

      if (!primera) pdf.addPage();
      //PNG sin pérdida: el texto queda nítido
      pdf.addImage(trozo, 'PNG', margen, margen, anchoUtil, (fin - inicio) * anchoUtil / anchoPx, undefined, 'FAST');
      primera = false;
      inicio = fin;
    }
    pdf.save('historia_clinica_<?php echo preg_replace('/[^A-Za-z0-9_-]/', '-', $row_n[4]); ?>.pdf');
  }).catch(function (e) {
    alert('No se pudo generar el PDF: ' + e);
  }).then(function () {
    boton.textContent = 'DESCARGAR EN PDF';
  });
}
</script>
</body>
</html>
