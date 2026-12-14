ALTER TABLE carpeta_familiar ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idarea_influencia) REFERENCES area_influencia (idarea_influencia);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE carpeta_familiar ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE determinante_salud_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE determinante_salud_cf ADD FOREIGN KEY (iddeterminante_salud) REFERENCES determinante_salud (iddeterminante_salud);
ALTER TABLE determinante_salud_cf ADD FOREIGN KEY (idcat_determinante_salud) REFERENCES cat_determinante_salud (idcat_determinante_salud);
ALTER TABLE determinante_salud_cf ADD FOREIGN KEY (iditem_determinante_salud) REFERENCES item_determinante_salud (iditem_determinante_salud);
ALTER TABLE determinante_salud_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE item_determinante_salud ADD FOREIGN KEY (iddeterminante_salud) REFERENCES determinante_salud (iddeterminante_salud);
ALTER TABLE item_determinante_salud ADD FOREIGN KEY (idcat_determinante_salud) REFERENCES cat_determinante_salud (idcat_determinante_salud);

ALTER TABLE cat_determinante_salud ADD FOREIGN KEY (iddeterminante_salud) REFERENCES determinante_salud (iddeterminante_salud);

ALTER TABLE usuarios ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);

ALTER TABLE integrante_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE area_influencia ADD FOREIGN KEY (idtipo_area_influencia) REFERENCES tipo_area_influencia (idtipo_area_influencia);
ALTER TABLE area_influencia ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE area_influencia ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE area_influencia ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE area_influencia ADD FOREIGN KEY (idnacion) REFERENCES nacion (idnacion);
ALTER TABLE area_influencia ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idarea_influencia) REFERENCES area_influencia (idarea_influencia);
ALTER TABLE ubicacion_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE transporte_cf ADD FOREIGN KEY (idtransporte) REFERENCES transporte (idtransporte);
ALTER TABLE transporte_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE idioma_cf ADD FOREIGN KEY (ididioma) REFERENCES idioma (ididioma);
ALTER TABLE idioma_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE idioma_cf ADD FOREIGN KEY (idorigen_idioma) REFERENCES origen_idioma (idorigen_idioma);

ALTER TABLE integrante_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_cf ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre); 
ALTER TABLE integrante_cf ADD FOREIGN KEY (idgrupo_etareo_cf) REFERENCES grupo_etareo_cf (idgrupo_etareo_cf);
ALTER TABLE integrante_cf ADD FOREIGN KEY (idparentesco) REFERENCES parentesco (idparentesco);
ALTER TABLE integrante_cf ADD FOREIGN KEY (idnacion) REFERENCES nacion (idnacion);
ALTER TABLE integrante_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE nombre ADD FOREIGN KEY (idgenero) REFERENCES genero (idgenero);
ALTER TABLE nombre ADD FOREIGN KEY (idnacionalidad) REFERENCES nacionalidad (idnacionalidad);

ALTER TABLE integrante_ap_sano ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_ap_sano ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_ap_sano ADD FOREIGN KEY (idgrupo_cf) REFERENCES grupo_cf (idgrupo_cf);
ALTER TABLE integrante_ap_sano ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_factor_riesgo ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_factor_riesgo ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_factor_riesgo ADD FOREIGN KEY (idgrupo_cf) REFERENCES grupo_cf (idgrupo_cf);
ALTER TABLE integrante_factor_riesgo ADD FOREIGN KEY (idfactor_riesgo_cf) REFERENCES factor_riesgo_cf (idfactor_riesgo_cf);
ALTER TABLE integrante_factor_riesgo ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_morbilidad ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_morbilidad ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_morbilidad ADD FOREIGN KEY (idgrupo_cf) REFERENCES grupo_cf (idgrupo_cf);
ALTER TABLE integrante_morbilidad ADD FOREIGN KEY (idmorbilidad_cf) REFERENCES morbilidad_cf (idmorbilidad_cf);
ALTER TABLE integrante_morbilidad ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idgrupo_cf) REFERENCES grupo_cf (idgrupo_cf);
ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idtipo_discapacidad_cf) REFERENCES tipo_discapacidad_cf (idtipo_discapacidad_cf);
ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idnivel_discapacidad_cf) REFERENCES nivel_discapacidad_cf (idnivel_discapacidad_cf);
ALTER TABLE integrante_discapacidad ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idestado_civil) REFERENCES estado_civil (idestado_civil);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idnivel_instruccion) REFERENCES nivel_instruccion (idnivel_instruccion);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idprofesion) REFERENCES profesion (idprofesion);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idcontribuye_cf) REFERENCES contribuye_cf (idcontribuye_cf);
ALTER TABLE integrante_datos_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE red_salud ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);

ALTER TABLE municipios ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);

ALTER TABLE municipios ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE municipios ADD FOREIGN KEY (idprovincia) REFERENCES provincias (idprovincia);

ALTER TABLE provincias ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);

ALTER TABLE establecimiento_salud ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idtipo_establecimiento) REFERENCES tipo_establecimiento (idtipo_establecimiento);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idnivel_establecimiento) REFERENCES nivel_establecimiento (idnivel_establecimiento);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idsubsector_salud) REFERENCES subsector_salud (idsubsector_salud);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (iddependencia_institucion) REFERENCES dependencia_institucion (iddependencia_institucion);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idambito_local) REFERENCES ambito_local (idambito_local);
ALTER TABLE establecimiento_salud ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_defuncion ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_defuncion ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_defuncion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_subsector_salud ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_subsector_salud ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_subsector_salud ADD FOREIGN KEY (idsubsector_salud) REFERENCES subsector_salud (idsubsector_salud);
ALTER TABLE integrante_subsector_salud ADD FOREIGN KEY (idsubsector_elige) REFERENCES subsector_elige (idsubsector_elige);
ALTER TABLE integrante_subsector_salud ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_beneficiario ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_beneficiario ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_beneficiario ADD FOREIGN KEY (idprograma_social) REFERENCES programa_social (idprograma_social);
ALTER TABLE integrante_beneficiario ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE integrante_tradicional ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE integrante_tradicional ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE integrante_tradicional ADD FOREIGN KEY (idmedicina_tradicional) REFERENCES medicina_tradicional (idmedicina_tradicional);
ALTER TABLE integrante_tradicional ADD FOREIGN KEY (idlugar_atencion_trad) REFERENCES lugar_atencion_trad (idlugar_atencion_trad);
ALTER TABLE integrante_tradicional ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE socio_economica_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE socio_economica_cf ADD FOREIGN KEY (idsocio_economica) REFERENCES socio_economica (idsocio_economica);
ALTER TABLE socio_economica_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE tenencia_animales_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE tenencia_animales_cf ADD FOREIGN KEY (idtenencia_animales) REFERENCES tenencia_animales (idtenencia_animales);
ALTER TABLE tenencia_animales_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE estructura_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE estructura_familiar_cf ADD FOREIGN KEY (idestructura_familiar) REFERENCES estructura_familiar (idestructura_familiar);
ALTER TABLE estructura_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE etapa_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE etapa_familiar_cf ADD FOREIGN KEY (idetapa_familiar) REFERENCES etapa_familiar (idetapa_familiar);
ALTER TABLE etapa_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE funcionalidad_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE funcionalidad_familiar_cf ADD FOREIGN KEY (idfuncionalidad_familiar) REFERENCES funcionalidad_familiar (idfuncionalidad_familiar);
ALTER TABLE funcionalidad_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE evaluacion_salud_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE evaluacion_salud_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE ayuda_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE ayuda_familiar_cf ADD FOREIGN KEY (idayuda_familiar) REFERENCES ayuda_familiar (idayuda_familiar);
ALTER TABLE ayuda_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE evaluacion_familiar_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE evaluacion_familiar_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE notificacion_ep ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE notificacion_ep ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE notificacion_ep ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE notificacion_ep ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE notificacion_ep ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
 
ALTER TABLE registro_enfermedad ADD FOREIGN KEY (idnotificacion_ep) REFERENCES notificacion_ep (idnotificacion_ep);
ALTER TABLE registro_enfermedad ADD FOREIGN KEY (idsospecha_diag) REFERENCES sospecha_diag (idsospecha_diag);
ALTER TABLE registro_enfermedad ADD FOREIGN KEY (idgrupo_etareo) REFERENCES grupo_etareo (idgrupo_etareo);
ALTER TABLE registro_enfermedad ADD FOREIGN KEY (idgenero) REFERENCES genero (idgenero);
ALTER TABLE registro_enfermedad ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE sospecha_diag ADD FOREIGN KEY (idcat_registro) REFERENCES cat_registro (idcat_registro);
 
ALTER TABLE registro_evento_notificacion ADD FOREIGN KEY (idnotificacion_ep) REFERENCES notificacion_ep (idnotificacion_ep);
ALTER TABLE registro_evento_notificacion ADD FOREIGN KEY (idevento_notificacion) REFERENCES evento_notificacion (idevento_notificacion);
ALTER TABLE registro_evento_notificacion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE personal ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE personal ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE personal ADD FOREIGN KEY (idnombre_datos) REFERENCES nombre_datos (idnombre_datos);
ALTER TABLE personal ADD FOREIGN KEY (idnombre_academico) REFERENCES nombre_academico (idnombre_academico);
ALTER TABLE personal ADD FOREIGN KEY (iddato_laboral) REFERENCES dato_laboral (iddato_laboral);
ALTER TABLE personal ADD FOREIGN KEY (idestado_personal) REFERENCES estado_personal (idestado_personal);

ALTER TABLE nombre_datos ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE nombre_datos ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE nombre_datos ADD FOREIGN KEY (idformacion_academica) REFERENCES formacion_academica (idformacion_academica);
ALTER TABLE nombre_datos ADD FOREIGN KEY (idprofesion) REFERENCES profesion (idprofesion);
ALTER TABLE nombre_datos ADD FOREIGN KEY (idespecialidad_medica) REFERENCES especialidad_medica (idespecialidad_medica);
ALTER TABLE nombre_datos ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);

ALTER TABLE nombre_academico ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE nombre_academico ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE nombre_academico ADD FOREIGN KEY (idprofesion) REFERENCES profesion (idprofesion);
ALTER TABLE nombre_academico ADD FOREIGN KEY (idespecialidad_medica) REFERENCES especialidad_medica (idespecialidad_medica);
ALTER TABLE nombre_academico ADD FOREIGN KEY (idformacion_academica) REFERENCES formacion_academica (idformacion_academica);

ALTER TABLE dato_laboral ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE dato_laboral ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE dato_laboral ADD FOREIGN KEY (iddependencia) REFERENCES dependencia (iddependencia);

ALTER TABLE evento_safci ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE evento_safci ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE evento_safci ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE evento_safci ADD FOREIGN KEY (idcat_evento_safci) REFERENCES cat_evento_safci (idcat_evento_safci);
ALTER TABLE evento_safci ADD FOREIGN KEY (idtipo_evento_safci) REFERENCES tipo_evento_safci (idtipo_evento_safci);
ALTER TABLE evento_safci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE atencion_safci ADD FOREIGN KEY (idevento_safci) REFERENCES evento_safci (idevento_safci);
ALTER TABLE atencion_safci ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE atencion_safci ADD FOREIGN KEY (idarea_influencia) REFERENCES area_influencia (idarea_influencia);
ALTER TABLE atencion_safci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE especialidad_atencion ADD FOREIGN KEY (idevento_safci) REFERENCES evento_safci (idevento_safci);
ALTER TABLE especialidad_atencion ADD FOREIGN KEY (idatencion_safci) REFERENCES atencion_safci (idatencion_safci);
ALTER TABLE especialidad_atencion ADD FOREIGN KEY (idespecialidad_medica) REFERENCES especialidad_medica (idespecialidad_medica);
ALTER TABLE especialidad_atencion ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE especialidad_atencion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE diagnostico_atencion ADD FOREIGN KEY (idevento_safci) REFERENCES evento_safci (idevento_safci);
ALTER TABLE diagnostico_atencion ADD FOREIGN KEY (idatencion_safci) REFERENCES atencion_safci (idatencion_safci);
ALTER TABLE diagnostico_atencion ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE diagnostico_atencion ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE diagnostico_atencion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE tratamiento ADD FOREIGN KEY (idevento_safci) REFERENCES evento_safci (idevento_safci);
ALTER TABLE tratamiento ADD FOREIGN KEY (idatencion_safci) REFERENCES atencion_safci (idatencion_safci);
ALTER TABLE tratamiento ADD FOREIGN KEY (idespecialidad_atencion) REFERENCES especialidad_atencion (idespecialidad_atencion);
ALTER TABLE tratamiento ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE tratamiento ADD FOREIGN KEY (iddiagnostico_atencion) REFERENCES diagnostico_atencion (iddiagnostico_atencion);
ALTER TABLE tratamiento ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE tratamiento ADD FOREIGN KEY (idtipo_medicamento) REFERENCES tipo_medicamento (idtipo_medicamento);
ALTER TABLE tratamiento ADD FOREIGN KEY (idmedicamento) REFERENCES medicamento (idmedicamento);

ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idficha_ep) REFERENCES ficha_ep (idficha_ep);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idregistro_enfermedad) REFERENCES registro_enfermedad (idregistro_enfermedad);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idnotificacion_ep) REFERENCES notificacion_ep (idnotificacion_ep);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idsospecha_diag) REFERENCES sospecha_diag (idsospecha_diag);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idsemana_ep) REFERENCES semana_ep (idsemana_ep);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idestado_paciente) REFERENCES estado_paciente (idestado_paciente);
ALTER TABLE seguimiento_ep ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE ficha_ep ADD FOREIGN KEY (idnotificacion_ep) REFERENCES notificacion_ep (idnotificacion_ep);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idregistro_enfermedad) REFERENCES registro_enfermedad (idregistro_enfermedad);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idsospecha_diag) REFERENCES sospecha_diag (idsospecha_diag);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idgrupo_etareo) REFERENCES grupo_etareo (idgrupo_etareo);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idgenero) REFERENCES genero (idgenero);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE ficha_ep ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);

ALTER TABLE idioma_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE transporte_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE transporte_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE area ADD FOREIGN KEY (iddireccion) REFERENCES direccion (iddireccion);
ALTER TABLE cargo_mds ADD FOREIGN KEY (idministerio) REFERENCES ministerio (idministerio);
ALTER TABLE cargo_mds ADD FOREIGN KEY (iddireccion) REFERENCES direccion (iddireccion);
ALTER TABLE cargo_mds ADD FOREIGN KEY (idarea) REFERENCES area (idarea);

ALTER TABLE cargo_red_salud ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE cargo_red_salud ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);

ALTER TABLE medicamento ADD FOREIGN KEY (idtipo_medicamento) REFERENCES tipo_medicamento (idtipo_medicamento);

ALTER TABLE vacunacion_anim ADD FOREIGN KEY (idevento_vacunacion) REFERENCES evento_vacunacion (idevento_vacunacion);
ALTER TABLE vacunacion_anim ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE vacunacion_anim ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE vacunacion_anim ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE vacunacion_anim ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE eval_docente ADD FOREIGN KEY (iddocente) REFERENCES docente (iddocente);
ALTER TABLE eval_docente ADD FOREIGN KEY (idevento) REFERENCES evento (idevento);
ALTER TABLE eval_docente ADD FOREIGN KEY (idponderacion) REFERENCES ponderacion (idponderacion);

ALTER TABLE evento ADD FOREIGN KEY (idobjetivo_anual) REFERENCES objetivo_anual (idobjetivo_anual);
ALTER TABLE evento ADD FOREIGN KEY (idmacrocurricula) REFERENCES macrocurricula (idmacrocurricula);
ALTER TABLE evento ADD FOREIGN KEY (idmicrocurricula) REFERENCES microcurricula (idmicrocurricula);
ALTER TABLE evento ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE evento ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE evento ADD FOREIGN KEY (idprovincia) REFERENCES provincias (idprovincia);
ALTER TABLE evento ADD FOREIGN KEY (idpublicacion) REFERENCES publicacion (idpublicacion);
ALTER TABLE evento ADD FOREIGN KEY (idmodalidad) REFERENCES modalidad (idmodalidad);
ALTER TABLE evento ADD FOREIGN KEY (iddocente) REFERENCES docente (iddocente);
ALTER TABLE evento ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE evento ADD FOREIGN KEY (idestado_registro) REFERENCES estado_registro (idestado_registro);
ALTER TABLE evento ADD FOREIGN KEY (idestado_ejecucion) REFERENCES estado_ejecucion (idestado_ejecucion);
ALTER TABLE evento ADD FOREIGN KEY (idtipo_inscripcion) REFERENCES tipo_inscripcion (idtipo_inscripcion);

ALTER TABLE microcurricula ADD FOREIGN KEY (idtipo_evento) REFERENCES tipo_evento (idtipo_evento);
ALTER TABLE microcurricula ADD FOREIGN KEY (idnivel_curricular) REFERENCES nivel_curricular (idnivel_curricular);
ALTER TABLE microcurricula ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE gestion_participativa ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE gestion_participativa ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE gestion_participativa ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE gestion_participativa ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE medicina_tradicional_gp ADD FOREIGN KEY (idgestion_participativa) REFERENCES gestion_participativa (idgestion_participativa);
ALTER TABLE medicina_tradicional_gp ADD FOREIGN KEY (idmedicina_tradicional) REFERENCES medicina_tradicional (idmedicina_tradicional);
ALTER TABLE medicina_tradicional_gp ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE atencion_psafci ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idgenero) REFERENCES nombre (idgenero);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idrepeticion) REFERENCES repeticion (idrepeticion);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idtipo_consulta) REFERENCES tipo_consulta (idtipo_consulta);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idtipo_atencion) REFERENCES tipo_atencion (idtipo_atencion);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idnacion) REFERENCES nacion (idnacion);
ALTER TABLE atencion_psafci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE diagnostico_psafci ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE diagnostico_psafci ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE diagnostico_psafci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE tratamiento_psafci ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE tratamiento_psafci ADD FOREIGN KEY (iddiagnostico_psafci) REFERENCES diagnostico_psafci (iddiagnostico_psafci);
ALTER TABLE tratamiento_psafci ADD FOREIGN KEY (idtipo_medicamento) REFERENCES tipo_medicamento (idtipo_medicamento);
ALTER TABLE tratamiento_psafci ADD FOREIGN KEY (idmedicamento) REFERENCES medicamento (idmedicamento);
ALTER TABLE tratamiento_psafci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE seguimiento_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE seguimiento_cf ADD FOREIGN KEY (idintegrante_cf) REFERENCES integrante_cf (idintegrante_cf);
ALTER TABLE seguimiento_cf ADD FOREIGN KEY (idriesgo_personal_vf) REFERENCES riesgo_personal_vf (idriesgo_personal_vf);
ALTER TABLE seguimiento_cf ADD FOREIGN KEY (idfrecuencia_vf) REFERENCES frecuencia_vf (idfrecuencia_vf);
ALTER TABLE seguimiento_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE visita_cf ADD FOREIGN KEY (idseguimiento_cf) REFERENCES seguimiento_cf (idseguimiento_cf);
ALTER TABLE visita_cf ADD FOREIGN KEY (idestado_visita_cf) REFERENCES estado_visita_cf (idestado_visita_cf);
ALTER TABLE visita_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE reasignacion_cf ADD FOREIGN KEY (idcarpeta_familiar) REFERENCES carpeta_familiar (idcarpeta_familiar);
ALTER TABLE reasignacion_cf ADD FOREIGN KEY (idmotivo_cambio_cf) REFERENCES motivo_cambio_cf (idmotivo_cambio_cf);
ALTER TABLE reasignacion_cf ADD FOREIGN KEY (idusuario_origen) REFERENCES usuarios (idusuario);
ALTER TABLE reasignacion_cf ADD FOREIGN KEY (idusuario_destino) REFERENCES usuarios (idusuario);
ALTER TABLE reasignacion_cf ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE sesion_educativa ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE sesion_educativa ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE sesion_educativa ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE sesion_educativa ADD FOREIGN KEY (idcharla_psafci) REFERENCES charla_psafci (idcharla_psafci);
ALTER TABLE sesion_educativa ADD FOREIGN KEY (idsustantivo) REFERENCES sustantivo (idsustantivo);
ALTER TABLE sesion_educativa ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE signo_vital_psafci ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE signo_vital_psafci ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE signo_vital_psafci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE dato_laboral ADD FOREIGN KEY (idcargo_organigrama) REFERENCES cargo_organigrama (idcargo_organigrama);



ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idcaptacion_ts) REFERENCES captacion_ts (idcaptacion_ts);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idde_ts) REFERENCES de_ts (idde_ts);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (iden_ts) REFERENCES en_ts (iden_ts);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idvia_comunicacion) REFERENCES via_comunicacion (idvia_comunicacion);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idespecialidad_medica) REFERENCES especialidad_medica (idespecialidad_medica);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idtiempo_ts) REFERENCES tiempo_ts (idtiempo_ts);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idestado_paciente) REFERENCES estado_paciente (idestado_paciente);
ALTER TABLE atencion_teleconsulta ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE atencion_grupo_vulnerable ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE atencion_grupo_vulnerable ADD FOREIGN KEY (idgrupo_vulnerable) REFERENCES grupo_vulnerable (idgrupo_vulnerable);
ALTER TABLE atencion_grupo_vulnerable ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE diagnostico_teleconsulta ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE diagnostico_teleconsulta ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE diagnostico_teleconsulta ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE bono_nino_sano ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idarea_influencia) REFERENCES area_influencia (idarea_influencia);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idnombre_nino) REFERENCES nombre (idnombre);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idnombre_madre) REFERENCES nombre (idnombre);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idparentesco) REFERENCES parentesco (idparentesco);
ALTER TABLE bono_nino_sano ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);


ALTER TABLE examen_teleconsulta ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE examen_teleconsulta ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE examen_teleconsulta ADD FOREIGN KEY (idexamen_complementario) REFERENCES examen_complementario (idexamen_complementario);
ALTER TABLE examen_teleconsulta ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

/******* para base de datos de referencia y contrareferencia ******/

ALTER TABLE referencia_hc ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idparentesco_acomp) REFERENCES parentesco (idparentesco);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idconsentimiento) REFERENCES consentimiento (idconsentimiento);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idestablecimiento_receptor) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idmotivo_referencia) REFERENCES motivo_referencia (idmotivo_referencia);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idespecialidad_medica) REFERENCES especialidad_medica (idespecialidad_medica);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idestado_referencia) REFERENCES estado_referencia (idestado_referencia);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idtipo_teleinterconsulta) REFERENCES tipo_teleinterconsulta (idtipo_teleinterconsulta);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idtiempo_ts) REFERENCES tiempo_ts (idtiempo_ts);
ALTER TABLE referencia_hc ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idreferencia_hc) REFERENCES referencia_hc (idreferencia_hc);
ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idestablecimiento_salud_o) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idestablecimiento_salud_r) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idusuario_o) REFERENCES usuarios (idusuario);
ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idusuario_r) REFERENCES usuarios (idusuario);
ALTER TABLE deriva_referencia_hc ADD FOREIGN KEY (idvia_comunicacion) REFERENCES via_comunicacion (idvia_comunicacion);

ALTER TABLE diagnostico_presuntivo ADD FOREIGN KEY (idreferencia_hc) REFERENCES referencia_hc (idreferencia_hc);
ALTER TABLE diagnostico_presuntivo ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE diagnostico_presuntivo ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE diagnostico_presuntivo ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE diagnostico_egreso ADD FOREIGN KEY (idreferencia_hc) REFERENCES referencia_hc (idreferencia_hc);
ALTER TABLE diagnostico_egreso ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE diagnostico_egreso ADD FOREIGN KEY (idpatologia) REFERENCES patologia (idpatologia);
ALTER TABLE diagnostico_egreso ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE discapacidad_ref  ADD FOREIGN KEY (idreferencia_hc) REFERENCES referencia_hc (idreferencia_hc);
ALTER TABLE discapacidad_ref  ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE discapacidad_ref  ADD FOREIGN KEY (idtipo_discapacidad) REFERENCES tipo_discapacidad_cf (idtipo_discapacidad_cf);
ALTER TABLE discapacidad_ref  ADD FOREIGN KEY (idnivel_discapacidad) REFERENCES nivel_discapacidad_cf (idnivel_discapacidad_cf);
ALTER TABLE discapacidad_ref  ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE examen_referencia  ADD FOREIGN KEY (idreferencia_hc) REFERENCES referencia_hc (idreferencia_hc);
ALTER TABLE examen_referencia  ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE examen_referencia  ADD FOREIGN KEY (idexamen_complementario) REFERENCES examen_complementario (idexamen_complementario);
ALTER TABLE examen_referencia  ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idsigno_vital_psafci) REFERENCES signo_vital_psafci (idsigno_vital_psafci);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idclasificacion_imc) REFERENCES clasificacion_imc (idclasificacion_imc);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idriesgo_cintura_cadera) REFERENCES riesgo_cintura_cadera (idriesgo_cintura_cadera);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idinterpretacion_tobillo_brazo) REFERENCES interpretacion_tobillo_brazo (idinterpretacion_tobillo_brazo);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idclasificacion_presion_arterial) REFERENCES clasificacion_presion_arterial (idclasificacion_presion_arterial);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idriesgo_cintura) REFERENCES riesgo_cintura (idriesgo_cintura);
ALTER TABLE evaluacion_preventiva  ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE historia_perinatal ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idarea_influencia) REFERENCES area_influencia (idarea_influencia);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idnacion) REFERENCES nacion (idnacion);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idnivel_instruccion) REFERENCES nivel_instruccion (idnivel_instruccion);
ALTER TABLE historia_perinatal ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE antecedente_obstetrico ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE antecedente_obstetrico ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE antecedente_obstetrico ADD FOREIGN KEY (idultimo_previo) REFERENCES ultimo_previo (idultimo_previo);
ALTER TABLE antecedente_obstetrico ADD FOREIGN KEY (idmetodo_anticonceptivo) REFERENCES metodo_anticonceptivo (idmetodo_anticonceptivo);
ALTER TABLE antecedente_obstetrico ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE antecedente_perinatal ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE antecedente_perinatal ADD FOREIGN KEY (idtipo_antecedente_enfermedad) REFERENCES tipo_antecedente_enfermedad (idtipo_antecedente_enfermedad);
ALTER TABLE antecedente_perinatal ADD FOREIGN KEY (idantecedente_enfermedad) REFERENCES antecedente_enfermedad (idantecedente_enfermedad);
ALTER TABLE antecedente_perinatal ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE gestacion ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE gestacion ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE gestacion ADD FOREIGN KEY (idesno) REFERENCES esno (idesno);
ALTER TABLE gestacion ADD FOREIGN KEY (idantirubeola) REFERENCES antirubeola (idantirubeola);
ALTER TABLE gestacion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE consulta_antenatal ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE consulta_antenatal ADD FOREIGN KEY (idgestacion) REFERENCES gestacion (idgestacion);
ALTER TABLE consulta_antenatal ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE consulta_antenatal ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE parto ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE parto ADD FOREIGN KEY (idgestacion) REFERENCES gestacion (idgestacion);
ALTER TABLE parto ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE parto ADD FOREIGN KEY (idtipo_parto) REFERENCES tipo_parto (idtipo_parto);
ALTER TABLE parto ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE recien_nacido ADD FOREIGN KEY (idhistoria_perinatal) REFERENCES historia_perinatal (idhistoria_perinatal);
ALTER TABLE recien_nacido ADD FOREIGN KEY (idgestacion) REFERENCES gestacion (idgestacion);
ALTER TABLE recien_nacido ADD FOREIGN KEY (idgenero) REFERENCES genero (idgenero);
ALTER TABLE recien_nacido ADD FOREIGN KEY (idpeso_eg) REFERENCES peso_eg (idpeso_eg);
ALTER TABLE recien_nacido ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE patologia ADD FOREIGN KEY (idgrupo_priorizado) REFERENCES grupo_priorizado (idgrupo_priorizado);

ALTER TABLE encuesta_psafci ADD FOREIGN KEY (iddepartamento) REFERENCES departamento (iddepartamento);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idred_salud) REFERENCES red_salud (idred_salud);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idatencion_psafci) REFERENCES atencion_psafci (idatencion_psafci);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idtema_encuesta) REFERENCES tema_encuesta (idtema_encuesta);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idrepeticion) REFERENCES repeticion (idrepeticion);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idtipo_consulta) REFERENCES tipo_consulta (idtipo_consulta);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idclasificacion_riesgo_cancer) REFERENCES clasificacion_riesgo_cancer (idclasificacion_riesgo_cancer);
ALTER TABLE encuesta_psafci ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE respuesta_encuesta ADD FOREIGN KEY (idencuesta_psafci) REFERENCES encuesta_psafci (idencuesta_psafci);
ALTER TABLE respuesta_encuesta ADD FOREIGN KEY (idpregunta_encuesta) REFERENCES pregunta_encuesta (idpregunta_encuesta);
ALTER TABLE respuesta_encuesta ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE respuesta_item_cancer ADD FOREIGN KEY (idencuesta_psafci) REFERENCES encuesta_psafci (idencuesta_psafci);
ALTER TABLE respuesta_item_cancer ADD FOREIGN KEY (iditem_senal_cancer) REFERENCES item_senal_cancer (iditem_senal_cancer);
ALTER TABLE respuesta_item_cancer ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);

ALTER TABLE pregunta_encuesta ADD FOREIGN KEY (idtema_encuesta) REFERENCES tema_encuesta (idtema_encuesta);

ALTER TABLE item_senal_cancer ADD FOREIGN KEY (idseccion_encuesta) REFERENCES seccion_encuesta (idseccion_encuesta);

ALTER TABLE nombre_correccion ADD FOREIGN KEY (idnombre) REFERENCES nombre (idnombre);
ALTER TABLE nombre_correccion ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE nombre_correccion ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);

ALTER TABLE persona_ci_conflicto ADD FOREIGN KEY (idnombre_nuevo) REFERENCES nombre (idnombre);
ALTER TABLE persona_ci_conflicto ADD FOREIGN KEY (idusuario) REFERENCES usuarios (idusuario);
ALTER TABLE persona_ci_conflicto ADD FOREIGN KEY (idestablecimiento_salud) REFERENCES establecimiento_salud (idestablecimiento_salud);

ALTER TABLE area_influencia ADD FOREIGN KEY (idmunicipio) REFERENCES municipios (idmunicipio);