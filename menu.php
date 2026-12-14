<style>
    /* 1. Reduce el espacio de los Títulos Principales Azules */
    .sidebar .nav-item .nav-link {
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
    }

    /* 2. Reduce el espacio de los Sub-menús Blancos (Ej: NUEVO PERSONAL) */
    .sidebar .collapse-inner .collapse-item {
        padding-top: 0.25rem !important;
        padding-bottom: 0.25rem !important;
        margin-bottom: 2px !important;
    }
    
    /* 3. Reduce el espacio de los encabezados internos (Ej: ELEGIR:, SAFCI:) */
    .sidebar .collapse-inner .collapse-header {
        padding-top: 0.4rem !important;
        padding-bottom: 0.4rem !important;
        margin-bottom: 0 !important;
    }

    /* 4. Logo del Ministerio en la cabecera de la barra lateral */
    /* Se mantiene la altura original de la cabecera; solo se reduce el relleno para que el logo use ese espacio */
    .sidebar .sidebar-brand {
        padding-top: 4px !important;
        padding-bottom: 4px !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    /* Cápsula de vidrio translúcido (opción B) para el logo con letras blancas */
    .sidebar .sidebar-brand .brand-logo-full {
        width: 100%;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        padding: 3px 14px;
        border-radius: 999px;
        background: linear-gradient(135deg, rgba(255,255,255,.22), rgba(255,255,255,.06));
        border: 1px solid rgba(255,255,255,.45);
        box-shadow: 0 4px 14px rgba(10,30,90,.35), inset 0 1px 0 rgba(255,255,255,.5);
        -webkit-backdrop-filter: blur(6px);
        backdrop-filter: blur(6px);
    }
    .sidebar .sidebar-brand .brand-logo-full img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }
    /* El escudo solo se ve cuando la barra está contraída */
    .sidebar .sidebar-brand .sidebar-brand-icon { display: none; }
    @media (min-width: 768px) {
        .sidebar.toggled .sidebar-brand .sidebar-brand-icon { display: block; }
    }
    /* Celular (barra angosta de 6.5rem): solo el escudo, centrado; la cápsula con el logo horizontal no cabe */
    @media (max-width: 767.98px) {
        .sidebar .sidebar-brand { height: auto; padding: 10px 4px !important; }
        .sidebar .sidebar-brand .brand-logo-full { display: none !important; }
        .sidebar .sidebar-brand .sidebar-brand-icon { display: block; margin: 0 auto; line-height: 0; }
        .sidebar .sidebar-brand .sidebar-brand-icon img { width: 56px !important; height: 56px !important; box-shadow: 0 3px 10px rgba(10,30,90,.35); }
    }
</style>
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

<!-- Sidebar - Brand -->
<a class="sidebar-brand d-flex align-items-center justify-content-center" href="../administrar_sistema/inicio.php">
    <!-- Barra contraída: solo el escudo -->
    <div class="sidebar-brand-icon">
        <img src="../img/logo_ministerio.png" alt="Ministerio de Salud y Deportes"
             style="height:45px; width:45px; object-fit:contain; background:#fff; border-radius:50%; padding:2px;">
    </div>
    <!-- Barra expandida: logo horizontal completo -->
    <div class="sidebar-brand-text brand-logo-full">
        <img src="../img/logo_ministerio_aps_blanco.png" alt="Ministerio de Salud y Deportes">
    </div>
</a>

<!-- Divider -->
<hr class="sidebar-divider my-0">

<!-- Nav Item - Dashboard -->

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

<li class="nav-item">
    <a class="nav-link" href="../administrar_sistema/inicio.php" data-toggle="collapse" data-target="#collapseadm"
    aria-expanded="true" aria-controls="collapseadm">
        <i class="fas fa-bahai"></i>
        <span>ADMINISTRACION DE SISTEMA</span>
    </a>
    <div id="collapseadm" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">ELEGIR:</h6>

        <a class="collapse-item" href="../recursos_humanos/reportes_sistema.php">REPORTES SISTEMA</a>
        <a class="collapse-item" href="../administrar_sistema/credenciales.php">CREDENCIALES</br>DE SISTEMA</a> 

    </div>
    </div>
</li>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<!-- Divider -->
<hr class="sidebar-divider">

<!-- Heading -->
<div class="sidebar-heading">
   OPCIONES DEL SISTEMA MEDI - APS
</div>

<!-- Nav Item - Pages Collapse Menu -->
<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseTwo"
        aria-expanded="true" aria-controls="collapseTwo">
        <i class="fas fa-fw fa-users"></i>
        <span>RECURSOS HUMANOS</span>
    </a>
    <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">ELEGIR:</h6>
            
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

        <a class="collapse-item" href="../recursos_humanos/recursos_humanos.php">RECURSOS HUMANOS</a>
    <!--<a class="collapse-item" href="../recursos_humanos/recursos_humanos_nal.php">RECURSOS HUMANOS</a>-->
        <a class="collapse-item" href="../recursos_humanos/nuevo_personal.php">NUEVO PERSONAL</a>
        <a class="collapse-item" href="../recursos_humanos/buscar_personal.php">BUSCAR PERSONAL</a>
        <a class="collapse-item" href="../recursos_humanos/personal_municipio.php">PERSONAL</br>POR MUNICIPIO</a>
        <a class="collapse-item" href="../recursos_humanos/reportes_personal.php">REPORTES PERSONAL</a>


    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

    <a class="collapse-item" href="../recursos_humanos/valida_personal_mun.php">RECURSOS HUMANOS</br>MUNICIPIO</a>
    <a class="collapse-item" href="../recursos_humanos/nuevo_personal_mun.php">NUEVO PERSONAL</br>MUNICIPIO</a>
    <a class="collapse-item" href="../recursos_humanos/personal_municipio.php">PERSONAL</br>POR MUNICIPIO</a>
    <a class="collapse-item" href="../recursos_humanos/reportes_personal.php">REPORTES PERSONAL</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
    
       <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'PERSONAL' || $row_menu[0] == 'PARTICIPANTE' || $row_menu[0] == 'USUARIO MSYD' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

    <a class="collapse-item" href="../recursos_humanos/registro_individual.php">REGISTRO PERSONAL</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
       
       </div>
    </div>
</li>


<?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#coberturaSafci"
        aria-expanded="true" aria-controls="collapseTwo">
        <i class="fas fa-map"></i>
        <span>COBERTURA SAFCI</span>
    </a>
    <div id="coberturaSafci" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">ELEGIR:</h6>

            <a class="collapse-item" href="../recursos_humanos/redes_salud.php">REDES DE SALUD</a>
            <a class="collapse-item" href="../recursos_humanos/establecimientos_salud.php">ESTABLECIMIENTOS </br> DE SALUD NACIONAL</a>
    <!----- <a class="collapse-item" href="../recursos_humanos/establecimientos_salud_nal.php">ESTABLECIMIENTOS </br> DE SALUD NACIONAL</a> -->
            <a class="collapse-item" href="../recursos_humanos/areas_influencia.php">ÁREAS DE INFLUENCIA</br>NACIONAL</a>
    <!----- <a class="collapse-item" href="../recursos_humanos/areas_influencia_nal.php">ÁREAS DE INFLUENCIA </br> NACIONAL</a> --->
            <a class="collapse-item" href="../recursos_humanos/valida_areas_influencia_municipio.php">ÁREAS DE INFLUENCIA</br>MUNICIPIO</a>
            <a class="collapse-item" href="../recursos_humanos/valida_nueva_area_influencia_mun.php">NUEVA ÁREA</br>INFLUENCIA OPERATIVO</a>


    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>             
            <a class="collapse-item" href="../recursos_humanos/nuevo_establecimiento.php">NUEVO</br>ESTABLECIMIENTO</br>DE SALUD</a>
            <a class="collapse-item" href="../recursos_humanos/nueva_area_influencia.php">NUEVA ÁREA</br>INFLUENCIA</a>
    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>
            <a class="collapse-item" href="../recursos_humanos/nuevo_establecimiento.php">NUEVO</br>ESTABLECIMIENTO</br>DE SALUD</a>             
            <a class="collapse-item" href="../recursos_humanos/valida_establecimientos_municipio.php">ESTABLECIMIENTOS</br>MUNICIPIO</a>
          <!--  <a class="collapse-item" href="../recursos_humanos/valida_nuevo_establecimiento_mun.php">NUEVO</br>ESTABLECIMIENTO</br>MUNICIPIO</a>  -->
            <a class="collapse-item" href="../recursos_humanos/valida_areas_influencia_municipio.php">ÁREAS DE INFLUENCIA</br>MUNICIPIO</a>
          <!--  <a class="collapse-item" href="../recursos_humanos/valida_nueva_area_influencia_mun.php">NUEVA ÁREA</br>INFLUENCIA MUNICIPIO</a> -->
                   
    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

        </div>
    </div>
</li>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<!-- Nav Item - Utilities Collapse Menu -->
<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#salaSituacional"
        aria-expanded="true" aria-controls="collapseUtilities">
        <i class="fas fa-laptop-medical"></i>   
        <span>SALA SITUACIONAL</span>
    </a>
    <div id="salaSituacional" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SALAS:</h6>

            <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' || $row_menu[0] == 'USUARIO MSYD'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>   

            <a class="collapse-item" href="../sala_situacional/sala_situacional_est.php">SALA SITUACIONAL</br>ESTABLECIMIENTO</br> DE SALUD</a>
            <a class="collapse-item" href="../sala_situacional/sala_situacional_mun.php">SALA SITUACIONAL</br>MUNICIPIO</a>
                <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'USUARIO MSYD'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>  
            <a class="collapse-item" href="../sala_situacional/sala_situacional_dep.php">SALA SITUACIONAL</br>DEPARTAMENTAL</a>
            <a class="collapse-item" href="../sala_situacional/sala_situacional_nal.php">SALA SITUACIONAL</br>NACIONAL</a>
                <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
            <a class="collapse-item" href="../sala_situacional/sala_personal_safci.php">PERSONAL SAFCI</a>
            <a class="collapse-item" href="../sala_situacional/sala_establecimientos.php">ESTABLECIMIENTOS</a>
            <a class="collapse-item" href="../sala_situacional/sala_areas_influencia.php">ÁREAS DE INFLUENCIA</a>
            <a class="collapse-item" href="../sala_situacional/mapas_safci.php">MAPAS SAFCI</a>
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'USUARIO MSYD' || $row_menu[0] == 'ADM MUNICIPAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>  
            <a class="collapse-item" href="../sala_situacional/analisis_situacional.php">ANÁLISIS SITUACIONAL</a>
                <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

            <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>


        </div>
    </div>
</li>

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities2"
        aria-expanded="true" aria-controls="collapseUtilities2">
        <i class="fas fa-clinic-medical"></i>   
        <span>IMPLEMENTACIÓN</br>SAFCI</span>
    </a>
    <div id="collapseUtilities2" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SAFCI:</h6>
            <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>           
        <!--    <a class="collapse-item" href="../implementacion_safci/notificaciones_vigilancia_ep_adm_nal.php">NOTIFICACIONES</br>VIGILANCIA</br>EPIDEMIOLÓGICA</br>NACIONAL</a> -->
            <a class="collapse-item" href="../implementacion_safci/notificaciones_vigilancia_ep_adm.php">NOTIFICACIONES</br>VIGILANCIA</br>EPIDEMIOLÓGICA</br>NACIONAL</a>
            <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

            <a class="collapse-item" href="../implementacion_safci/valida_municipio_ep_op.php">NOTIFICACIONES</br>REGISTRADAS</br>OPERATIVO</a>
            <a class="collapse-item" href="../implementacion_safci/valida_nueva_notificacion_ep.php">NUEVA NOTIFICACIÓN</a>


<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

            <a class="collapse-item" href="../implementacion_safci/valida_municipio_ep.php">NOTIFICACIONES</br>ADMINISTRACIÓN</br>MUNICIPAL</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>    
    
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' || $row_menu[0] == 'USUARIO EXTERNO'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>   
    
        <a class="collapse-item" href="../implementacion_safci/reportes_notificacion_ep.php">VIGILANCIA</br>EPIDEMIOLÓGICA</a>
        <a class="collapse-item" href="../implementacion_safci/seguimiento_epidemiologico.php">SEGUIMIENTO</br>EPIDEMIOLÓGICO</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>     

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'USUARIO MSYD'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>   
    
        <a class="collapse-item" href="../implementacion_safci/reportes_notificacion_ep.php">VIGILANCIA</br>EPIDEMIOLÓGICA</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?> 

        </div>
    </div>
</li>

<!---------- MODULO DE CARPETAS FAMILIARES ------------>

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities5"
        aria-expanded="true" aria-controls="collapseUtilities5">
        <i class="fas fa-file"></i>   
        <span>CARPETAS FAMILIARES</span>
    </a>
    <div id="collapseUtilities5" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SAFCI:</h6>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ||  $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

    <!--    <a class="collapse-item" href="../carpetas_familiares/carpetas_familiares.php">CARPETAS FAMILIARES</a>  -->
        <a class="collapse-item" href="../carpetas_familiares/carpetas_familiares.php">CARPETAS FAMILIARES </br> OPERATIVO</a>
        <a class="collapse-item" href="../carpetas_familiares/buscar_persona_cf.php">BUSCAR PERSONA</a>
        <a class="collapse-item" href="../carpetas_familiares/carpetas_familiares_nal.php">REPORTES</br>CARPETAS FAMILIARES</a>
        <a class="collapse-item" href="../carpetas_familiares/nueva_carpeta_familiar.php">NUEVA CARPETA</br>FAMILIAR</a>
        <a class="collapse-item" href="../carpetas_familiares/analitica_cf.php">ANALÍTICA CARPETAS</br>FAMILIARES</a>

<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'USUARIO MSYD'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>   
    
        <a class="collapse-item" href="../carpetas_familiares/analitica_cf.php">ANALÍTICA CARPETAS</br>FAMILIARES</a>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?> 


    <?php	
        $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
        $result_menu = mysqli_query($link,$sql_menu);
        $row_menu = mysqli_fetch_array($result_menu);
        /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
        if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' ){
        mysqli_field_seek($result_menu,0);
        while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

                <a class="collapse-item" href="../carpetas_familiares/valida_cf_mun.php">ADMINISTRAR</br>CARPETAS FAMILIARES</br>MUNICIPAL</a>
                <a class="collapse-item" href="../carpetas_familiares/reasignar_transferencia_cf.php">TRANSFERENCIA</br>CARPETAS FAMILIARES</a>
                 <a class="collapse-item" href="../carpetas_familiares/reasignar_transferencia_parcial_cf.php">TRANSFERENCIA</br>PARCIAL</br>CARPETAS FAMILIARES</a>
                <a class="collapse-item" href="../carpetas_familiares/reasignar_intercambio_cf.php">INTERCAMBIO</br>CARPETAS FAMILIARES</a>
    <?php
        } while ($row_menu = mysqli_fetch_array($result_menu));
        } else {
        }
    ?> 
        </div>
    </div>
</li>

<!------ MODULO DE SEGUIMIENTO FAMILIAR SAFCI ------->
<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities9"
        aria-expanded="true" aria-controls="collapseUtilities9">
        <i class="fas fa-file"></i>   
        <span>SEGUIMIENTO FAMILIAR</span>
    </a>
    <div id="collapseUtilities9" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SAFCI:</h6>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ||  $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' ){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>
    
        <a class="collapse-item" href="../seguimiento_familiar/planificador_visitas.php">PLANIFICADOR</br>DE VISITAS</a>
        <a class="collapse-item" href="../seguimiento_familiar/visitas_familiares.php">VISITAS FAMILIARES</a>
<!--  <a class="collapse-item" href="../seguimiento_familiar/comportamiento_familiar.php">SEGUIMIENTO</br>COMPORTAMIENTO</br>FAMILIAR</a>  --->
<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' ||  $row_menu[0] == 'ADM-MUNICIPAL' ||  $row_menu[0] == 'USUARIO MSYD'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>
    
        <a class="collapse-item" href="../seguimiento_familiar/reportes_vf.php">REPORTES VISITAS</a>
<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
        </div>
    </div>
</li>

<!------ MODULO DE PRODUCCION SE SERVICIOS SAFCI ------->
<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities10"
        aria-expanded="true" aria-controls="collapseUtilities10">
        <i class="fas fa-clipboard-list"></i>   
        <span>PRODUCCIÓN </br>  DE SERVICIOS</span>
    </a>
    <div id="collapseUtilities10" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">BENEFICIARIOS SAFCI:</h6>
            <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'PERSONAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

        <a class="collapse-item" href="../produccion_servicios/historias_clinicas.php">HISTORIAS CLÍNICAS</a>
        <a class="collapse-item" href="../produccion_servicios/atenciones_psafci.php">MIS ATENCIONES</a>
        <a class="collapse-item" href="../produccion_servicios/personas_carpetizadas.php">PERSONAS</br>CARPETIZADAS</a>
        <a class="collapse-item" href="../produccion_servicios/valida_persona_ncf.php">ATENCIÓN PERSONA</br>NO CARPETIZADA</a> 
<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
    
    <a class="collapse-item" href="../produccion_servicios/reportes_produccion_servicios.php">REPORTES</br>PRODUCCIÓN</br>DE SERVICIOS</a>

   
        </div>
    </div>
</li>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'PERSONAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>


<!------ MODULO DE REFRERENCIA Y CONTRAREFERENCIA - SAFCI ------->
<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilitiesref"
        aria-expanded="true" aria-controls="collapseUtilitiesref">
        <i class="fas fa-clipboard-list"></i>   
        <span>REFERENCIAS</span>
    </a>
    <div id="collapseUtilitiesref" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">BANDEJAS DE REFERENCIA:</h6>      
            <a class="collapse-item" href="../referencia_safci/entrada_referencia.php">BUZON DE ENTRADA</a>
            <a class="collapse-item" href="../referencia_safci/admitidos_referencia.php">BUZON DE ADMITIDOS</a>
            <a class="collapse-item" href="../referencia_safci/referencias_establecimiento.php">REFERENCIAS DEL</br>ESTABLECIMIENTO</a>
            <a class="collapse-item" href="../referencia_safci/contrarreferencias_establecimiento.php">CONTRARREFERENCIAS</br>DEL</br>ESTABLECIMIENTO</a>      
        </div>
    </div>
</li>

<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<!------ MODULO DE TELESALUD - SAFCI ------->
<?php   
$sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
$result_menu = mysqli_query($link,$sql_menu);
$row_menu = mysqli_fetch_array($result_menu);
/****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/  
if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'PERSONAL'){
mysqli_field_seek($result_menu,0);
while ($field_menu = mysqli_fetch_field($result_menu)){
} do {  ?>

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseTelesalud"
        aria-expanded="true" aria-controls="collapseTelesalud">
        <i class="fas fa-laptop-medical"></i>   
        <span>TELESALUD</span>
    </a>
    <div id="collapseTelesalud" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">ÁREAS TELESALUD:</h6>
            
            <a class="collapse-item" href="../telesalud/telesalud_dashboard.php">CENTRAL DE TELESALUD</a>
            <a class="collapse-item" href="../telesalud/teleinterconsultas.php">TELEMEDICINA</a>
            <a class="collapse-item" href="../telesalud/teleeducacion.php">TELEEDUCACIÓN</a>
            <a class="collapse-item" href="../telesalud/telegerencia.php">TELEGERENCIA</a>
            <a class="collapse-item" href="../telesalud/extractostelesalud.php">EXTRACTOS</a>

        </div>
    </div>
</li>

<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
?>
<!------ MODULO DE GESTION BONO JUANA AZURDUY - SAFCI ------->

<?php	
$sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
$result_menu = mysqli_query($link,$sql_menu);
$row_menu = mysqli_fetch_array($result_menu);
/****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'PERSONAL'){
mysqli_field_seek($result_menu,0);
while ($field_menu = mysqli_fetch_field($result_menu)){
} do {	?>

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilitiesnino"
        aria-expanded="true" aria-controls="collapseUtilitiesnino">
        <i class="fas fa-clipboard-list"></i>   
        <span>BONO </br> JUANA AZURDUY</span>
    </a>
    <div id="collapseUtilitiesnino" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">GESTION BENEFICIARIOS:</h6>

            <a class="collapse-item" href="../safci_perinatal/inscritos_bono.php">INSCRITOS BONO</br>JUANA AZURDUY</a>
            <a class="collapse-item" href="../safci_perinatal/beneficiarios_bono.php">BENEFICIARIOS BJAP</br>CARPETA FAMILIAR</a>
   
        </div>
    </div>
</li>

<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<!------ MODULO DE EVENTOS SAFCI NIVEL NACIONAL ------->


    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>  

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities3"
        aria-expanded="true" aria-controls="collapseUtilities2">
        <i class="fas fa-users"></i>   
        <span>EJECUCIÓN DE </br> EVENTOS SAFCI</span>
    </a>
    <div id="collapseUtilities3" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SECCIONES:</h6>
         
        <!--    <a class="collapse-item" href="../implementacion_safci/notificaciones_vigilancia_ep_adm_nal.php">NOTIFICACIONES</br>VIGILANCIA</br>EPIDEMIOLÓGICA</br>NACIONAL</a> -->
            <a class="collapse-item" href="../eventos_safci/eventos_safci_registrados.php">EVENTOS REGISTRADOS</a>
            <a class="collapse-item" href="../eventos_safci/nuevo_evento_safci.php">NUEVO EVENTO SAFCI</a>
            <a class="collapse-item" href="../eventos_safci/eventos_safci_atencion.php">REGISTRO </br> ATENCIONES MÉDICAS</a>
        </div>
    </div>
</li>
<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

<?php	
$sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
$result_menu = mysqli_query($link,$sql_menu);
$row_menu = mysqli_fetch_array($result_menu);
/****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' || $row_menu[0] == 'ADMINISTRADOR'){
mysqli_field_seek($result_menu,0);
while ($field_menu = mysqli_fetch_field($result_menu)){
} do {	?>

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities7"
        aria-expanded="true" aria-controls="collapseUtilities7">
        <i class="fas fa-users"></i>   
        <span>PREVENCIÓN SAFCI</span>
    </a>
    <div id="collapseUtilities7" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SECCIONES:</h6>
 
            <?php	
            $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
            $result_menu = mysqli_query($link,$sql_menu);
            $row_menu = mysqli_fetch_array($result_menu);
            /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
            if ($row_menu[0] == 'ADMINISTRADOR'){
            mysqli_field_seek($result_menu,0);
            while ($field_menu = mysqli_fetch_field($result_menu)){
            } do {	?>  
            <a class="collapse-item" href="../eventos_safci/nuevo_evento_vacunacion.php">NUEVO EVENTO</br>VACUNACIÓN</a>
            <?php
            } while ($row_menu = mysqli_fetch_array($result_menu));
            } else {
            }
            ?>
            <a class="collapse-item" href="../prevencion_safci/encuestas_prevencion.php">ENCUESTAS</br>PREVENCIÓN</a>
            <a class="collapse-item" href="../eventos_safci/eventos_vacunacion.php">EVENTOS</br>DE VACUNACION</a>
        </div>
    </div>
</li>
    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
   <!------- PROMOCIÓN DE LA SALUD BEGIN  ------>
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADMINISTRADOR' || $row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?> 

<li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities_pr"
        aria-expanded="true" aria-controls="collapseUtilities_pr">
        <i class="fas fa-users"></i>   
        <span>PROMOCIÓN DE LA SALUD</span>
    </a>
    <div id="collapseUtilities_pr" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SECCIONES:</h6>
          
            <a class="collapse-item" href="../promocion_safci/sesiones_educativas.php">SESIONES</br>EDUCATIVAS</a>
            <a class="collapse-item" href="../promocion_safci/teleeducacion.php">TELEEDUCACIÓN</a>


    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

        <a class="collapse-item" href="../promocion_safci/sesiones_educativas_nal.php">SESIONES EDUCATIVAS</br>NACIONAL</a>
    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
        </div>
    </div>
</li>

    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>

    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'PERSONAL' || $row_menu[0] == 'ADMINISTRADOR'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

   <!------- PROMOCIÓN DE LA SALUD END  ------>
   <li class="nav-item">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseUtilities8"
        aria-expanded="true" aria-controls="collapseUtilities8">
        <i class="fas fa-users"></i>   
        <span>GESTIÓN PARTICIPATIVA</span>
    </a>
    <div id="collapseUtilities8" class="collapse" aria-labelledby="headingUtilities"
        data-parent="#accordionSidebar">
        <div class="bg-white py-2 collapse-inner rounded">
            <h6 class="collapse-header">SECCIONES:</h6>
    <?php	
    $sql_menu = "SELECT perfil  from usuarios  where idusuario = '$idusuario_ss' and perfil = '$perfil_ss' ";
    $result_menu = mysqli_query($link,$sql_menu);
    $row_menu = mysqli_fetch_array($result_menu);
    /****** Seleccionamos el perfil del suaurio que accedera a las opciones de sistema ******/	
    if ($row_menu[0] == 'ADM-MUNICIPAL' || $row_menu[0] == 'ADMINISTRADOR'){
    mysqli_field_seek($result_menu,0);
    while ($field_menu = mysqli_fetch_field($result_menu)){
    } do {	?>

        <a class="collapse-item" href="../gestion_participativa/nueva_gestion_participativa.php">NUEVA DECLARACION</br>GESTIÓN PARTICIPATIVA</a>
        <a class="collapse-item" href="../gestion_participativa/declaraciones_gp.php">DECLARACIONES</br>MUNICIPALES</a>
<?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>
        <a class="collapse-item" href="../gestion_participativa/declaraciones_gp_info.php">INFORMACIÓN</br>GESTIÓN PARTICIPATIVA</a>
        </div>
    </div>
</li>
    <?php
    } while ($row_menu = mysqli_fetch_array($result_menu));
    } else {
    }
    ?>


<!-- Divider -->
<hr class="sidebar-divider">


<!-- Heading -->


<!-- Nav Item - Charts -->

<!-- Nav Item - Tables -->
<li class="nav-item active">
    <a class="nav-link" href="../salir.php">
        <i class="fas fa-fw fa-out"></i>
        <span>Cerrar Sesion</span></a>
</li>

<!-- Divider -->
<hr class="sidebar-divider d-none d-md-block">

<!-- Sidebar Toggler (Sidebar) -->
<div class="text-center d-none d-md-inline">
    <button class="rounded-circle border-0" id="sidebarToggle"></button>
</div>
</ul>

<!---- este es el menu de backuop ---->
