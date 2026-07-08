<?php

$string['pluginname'] = 'Seguimiento académico';
$string['settings'] = 'Configuración - Seguimiento académico';

$string['enabled'] = 'Habilitar seguimiento académico';
$string['enabled_desc'] = 'Activa el cálculo semanal y el panel de informes.';

$string['maxgrade'] = 'Nota máxima permitida por curso';
$string['maxgrade_desc'] = 'Por defecto 50. Si el total del curso supera este valor, se marcará.';

$string['inactive_days'] = 'Días de inactividad';
$string['inactive_days_desc'] = 'Si un estudiante no accede al curso por más de X días, se marca como inactivo.';

$string['batchsize'] = 'Tamaño de lote';
$string['batchsize_desc'] = 'Cantidad de cursos a procesar por iteración para evitar sobrecarga.';

$string['index_title'] = 'Informe de seguimiento académico';
$string['report'] = 'Reporte';

$string['cargardatos'] = 'Cargar datos fuera del cron';
$string['confirmrun'] = '¿Deseas cargar los datos ahora? Este proceso puede tardar algunos minutos.';
$string['runok'] = 'Datos cargados correctamente.';
$string['runfail'] = 'Error al cargar datos: {$a}';

$string['processing'] = 'Procesando carga de datos... por favor no cierres esta ventana.';
$string['executingsnapshot'] = 'Ejecutando snapshot...';
$string['viewupdatedtable'] = 'Ver tabla actualizada';

$string['run_dayofweek'] = 'Día de ejecución';
$string['run_dayofweek_desc'] = 'Día de la semana en que se ejecutará el snapshot.';

$string['run_hour'] = 'Hora de ejecución';
$string['run_hour_desc'] = 'Hora (0-23) en que se ejecutará el snapshot (hora Ecuador).';

$string['run_minute'] = 'Minuto de ejecución';
$string['run_minute_desc'] = 'Minuto (0-59) en que se ejecutará el snapshot (hora Ecuador).';

$string['loading'] = 'Cargando';
$string['viewonlyred'] = 'Ver solo ROJOS';
$string['viewonlyyellow'] = 'Ver NARANJAS';
$string['viewonlygreen'] = 'Ver VERDES';
$string['viewall'] = 'Todos';

$string['nrc'] = 'NRC';
$string['student'] = 'Estudiante';
$string['cedula'] = 'Cédula';
$string['bannerid'] = 'BannerID';
$string['inactivedays'] = 'Inactivo (días)';
$string['courseactivities'] = 'Act. (curso)';
$string['completedactivities'] = 'Hechas';
$string['progresspct'] = '%';
$string['grade'] = 'Nota';
$string['exceeds50'] = '>50';
$string['rda1'] = 'RDA 1';
$string['rda1activities'] = 'Act. RDA 1';
$string['rda2'] = 'RDA 2';
$string['rda2activities'] = 'Act. RDA 2';
$string['rda3'] = 'RDA 3';
$string['rda3activities'] = 'Act. RDA 3';
$string['updated'] = 'Actualizado';

$string['records_page_info'] = 'Registros: <strong>{$a->total}</strong> &nbsp; | &nbsp; Página: <strong>{$a->page}</strong>';
$string['noresultsfilters'] = 'Sin resultados para los filtros seleccionados.';
$string['notentered'] = 'No ingresado';

$string['noalert'] = 'SIN ALERTA';
$string['redalert'] = 'ALERTA ROJA';
$string['yellowalert'] = 'ALERTA NARANJA';
$string['greenalert'] = 'ALERTA VERDE';

$string['user'] = 'Usuario';
$string['status'] = 'Estado';

$string['task_build_snapshot'] = 'Construir snapshot semanal de seguimiento académico (v2)';

$string['showmanualrunbutton'] = 'Mostrar botón de carga manual';
$string['showmanualrunbutton_desc'] = 'Permite mostrar el botón "Cargar datos fuera del cron" únicamente a administradores autorizados.';
$string['manualrunhidden'] = 'La ejecución manual está deshabilitada desde la configuración del plugin.';
$string['manualrunnotallowed'] = 'No tienes permiso para ejecutar la carga manual.';

$string['info_title'] = 'Información general';

$string['info_lastupdate_title'] = 'Última actualización del seguimiento';
$string['info_lastupdate_desc'] = 'La fecha corresponde al último snapshot generado por el cron o por la carga manual autorizada.';
$string['info_nodata'] = 'Sin datos generados todavía';

$string['info_legend_title'] = 'Leyenda de alertas';
$string['info_alert_red'] = 'ALERTA ROJA';
$string['info_alert_red_desc'] = 'Riesgo alto: baja participación, inactividad o nota crítica / fuera de rango.';
$string['info_alert_yellow'] = 'ALERTA NARANJA';
$string['info_alert_yellow_desc'] = 'Riesgo medio: avance parcial o condiciones que deben revisarse.';
$string['info_alert_green'] = 'ALERTA VERDE';
$string['info_alert_green_desc'] = 'Sin alertas: actividad y desempeño dentro de los rangos esperados.';

$string['info_table_title'] = 'Qué verás en la tabla';
$string['info_table_item1'] = 'Listado de estudiantes por curso con NRC y categoría.';
$string['info_table_item2'] = 'Días de inactividad según el último acceso registrado.';
$string['info_table_item3'] = 'Total de actividades calificables visibles del curso.';
$string['info_table_item4'] = 'Cantidad de actividades completadas por el estudiante.';
$string['info_table_item5'] = 'Porcentaje de avance del estudiante.';
$string['info_table_item6'] = 'Notas RDA 1, RDA 2 y RDA 3.';
$string['info_table_item7'] = 'Estado consolidado con alerta roja, naranja o verde.';
$string['info_table_item8'] = 'Fecha de la última actualización del registro.';

$string['info_interpret_title'] = 'Cómo interpretar esta información';
$string['info_interpret_item1'] = 'Una alerta roja requiere revisión inmediata.';
$string['info_interpret_item2'] = 'Una alerta naranja indica seguimiento preventivo.';
$string['info_interpret_item3'] = 'Una alerta verde representa comportamiento esperado.';
$string['info_interpret_item4'] = 'Solo se consideran cursos visibles y usuarios activos.';
$string['info_interpret_item5'] = 'No se muestran usuarios suspendidos, eliminados o sin matrícula activa.';

$string['info_recommend_title'] = 'Recomendaciones de uso';
$string['info_recommend_item1'] = 'Revisar primero los casos en alerta roja.';
$string['info_recommend_item2'] = 'Usar la pestaña Tabla seguimiento para localizar el detalle por estudiante.';
$string['info_recommend_item3'] = 'Usar la pestaña Gráficas para visualizar tendencias generales.';

$string['accesssyncheading'] = 'Acceso dinámico al reporte';
$string['accesssyncheading_desc'] = 'Permite autorizar acceso al reporte a docentes sincronizados según el shortname del curso, el método de matrícula y el rol configurado.';

$string['accesssyncenabled'] = 'Habilitar acceso dinámico al reporte';
$string['accesssyncenabled_desc'] = 'Si está habilitado, el plugin podrá identificar docentes autorizados automáticamente y registrarlos en la tabla intermedia de acceso.';

$string['accesssyncday'] = 'Día de sincronización de accesos';
$string['accesssyncday_desc'] = 'Seleccione el día de la semana en el que se sincronizarán los accesos dinámicos al reporte.';

$string['accesssynchour'] = 'Hora de sincronización de accesos';
$string['accesssynchour_desc'] = 'Seleccione la hora en la que se sincronizarán los accesos dinámicos al reporte.';

$string['accesssyncminute'] = 'Minuto de sincronización de accesos';
$string['accesssyncminute_desc'] = 'Seleccione el minuto exacto en el que se sincronizarán los accesos dinámicos al reporte.';

$string['accesssegmentposition'] = 'Posición del segmento en el shortname';
$string['accesssegmentposition_desc'] = 'Posición del segmento que se evaluará en el shortname del curso. Ejemplo: en QUI/65/MENT01, el valor MENT01 está en la posición 3.';

$string['accesssegmentvalue'] = 'Valor esperado del segmento';
$string['accesssegmentvalue_desc'] = 'Valor que debe coincidir en la posición configurada del shortname. Ejemplo: MENT01.';

$string['accessenrolmethod'] = 'Método de matrícula técnico';
$string['accessenrolmethod_desc'] = 'Nombre técnico del método de matrícula que debe tener el docente en el curso. Ejemplo: puce. No usar el nombre visible de la interfaz.';

$string['accessroleshortname'] = 'Shortname del rol docente';
$string['accessroleshortname_desc'] = 'Shortname del rol que debe tener el usuario para ser autorizado. Ejemplo: editingteacher.';

$string['task_sync_report_access'] = 'Sincronizar accesos dinámicos al reporte';

$string['coursereportlink'] = 'Reporte de seguimiento académico';

$string['seguimientoacademico_v2:viewall'] = 'Ver reporte de seguimiento académico';

$string['task_autosuspend_ment_students'] = 'Suspender estudiantes MENT sin otra matrícula activa';

$string['autosuspendmentenabled'] = 'Suspender automáticamente estudiantes MENT sin otra matrícula';
$string['autosuspendmentenabled_desc'] = 'Cuando está activo, el cron revisa los cursos cuyo segmento coincide con el valor configurado, por ejemplo MENT01. Si un estudiante activo en esos cursos no tiene otra matrícula activa como estudiante en otro curso, se suspende su matrícula en el curso MENT.';

$string['autosuspendmentdryrun'] = 'Ejecutar en modo simulación';
$string['autosuspendmentdryrun_desc'] = 'Si está activo, la tarea solo mostrará en el log qué estudiantes serían suspendidos, pero no realizará cambios reales.';

$string['autosuspendmentday'] = 'Día de suspensión automática';
$string['autosuspendmentday_desc'] = 'Seleccione el día de la semana en el que se ejecutará la suspensión automática de estudiantes MENT.';

$string['autosuspendmenthour'] = 'Hora de suspensión automática';
$string['autosuspendmenthour_desc'] = 'Seleccione la hora en la que se ejecutará la suspensión automática de estudiantes MENT.';

$string['autosuspendmentminute'] = 'Minuto de suspensión automática';
$string['autosuspendmentminute_desc'] = 'Seleccione el minuto exacto en el que se ejecutará la suspensión automática de estudiantes MENT.';

$string['teachertrackingheading'] = 'Seguimiento docente';
$string['teachertrackingheading_desc'] = 'Configuración del proceso automático que construye la tabla de seguimiento docente.';

$string['teachertrackingenabled'] = 'Activar cron de seguimiento docente';
$string['teachertrackingenabled_desc'] = 'Si está activo, el cron llenará semanalmente la tabla de seguimiento docente.';

$string['teachertrackingday'] = 'Día de ejecución del seguimiento docente';
$string['teachertrackingday_desc'] = 'Seleccione el día de la semana en el que se construirá el seguimiento docente.';

$string['teachertrackinghour'] = 'Hora de ejecución del seguimiento docente';
$string['teachertrackinghour_desc'] = 'Seleccione la hora en la que se construirá el seguimiento docente.';

$string['teachertrackingminute'] = 'Minuto de ejecución del seguimiento docente';
$string['teachertrackingminute_desc'] = 'Seleccione el minuto exacto en el que se construirá el seguimiento docente.';

$string['task_build_teacher_tracking'] = 'Construir snapshot de seguimiento docente';

$string['teachertrackingmailheading'] = 'Envío automático del reporte docente';
$string['teachertrackingmailheading_desc'] = 'Permite enviar semanalmente por correo el CSV del reporte de seguimiento docente.';

$string['teachertrackingmailenabled'] = 'Enviar CSV docente por correo';
$string['teachertrackingmailenabled_desc'] = 'Si está activo, el cron enviará automáticamente el CSV del seguimiento docente en el día y hora configurados.';

$string['teachertrackingmailday'] = 'Día de envío del CSV docente';
$string['teachertrackingmailday_desc'] = 'Seleccione el día de la semana en el que se enviará el reporte docente.';

$string['teachertrackingmailhour'] = 'Hora de envío del CSV docente';
$string['teachertrackingmailhour_desc'] = 'Seleccione la hora en la que se enviará el reporte docente.';

$string['teachertrackingmailminute'] = 'Minuto de envío del CSV docente';
$string['teachertrackingmailminute_desc'] = 'Seleccione el minuto exacto en el que se enviará el reporte docente.';

$string['teachertrackingmailrecipientcount'] = 'Número de destinatarios';
$string['teachertrackingmailrecipientcount_desc'] = 'Seleccione cuántos correos recibirán el reporte. Puede configurar hasta 20 destinatarios.';

$string['teachertrackingmailrecipient'] = 'Correo destinatario';
$string['teachertrackingmailrecipient_desc'] = 'Ingrese un correo electrónico válido para recibir el reporte docente.';

$string['task_send_teacher_tracking_csv'] = 'Enviar CSV semanal de seguimiento docente por correo';

$string['teachermailheading'] = 'Correo de seguimiento docente';
$string['teachermailheading_desc'] = 'Configuración del formato del correo automático que envía el reporte semanal de seguimiento docente.';

$string['teachermail_logo'] = 'Logo del correo';
$string['teachermail_logo_desc'] = 'Imagen que se mostrará en la cabecera del correo. Si no se carga una imagen, se mostrará el texto institucional.';

$string['teachermail_subject'] = 'Asunto del correo';
$string['teachermail_subject_desc'] = 'Asunto que tendrá el correo automático de seguimiento docente.';

$string['teachermail_body'] = 'Contenido del correo';
$string['teachermail_body_desc'] = 'Texto principal del correo. Puede usar las variables: {{usuario}}, {{registros}}, {{fecha}}.';