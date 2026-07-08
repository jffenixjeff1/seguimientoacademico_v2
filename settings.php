<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    require_once($CFG->dirroot . '/local/seguimientoacademico_v2/lib.php');

    $settings = new admin_settingpage(
        'local_seguimientoacademico_v2_settings',
        get_string('settings', 'local_seguimientoacademico_v2')
    );

    $synctaskscallback = 'local_seguimientoacademico_v2_sync_scheduled_tasks_from_settings';

    $addsetting = function(admin_setting $setting) use ($settings): void {
        $settings->add($setting);
    };

    $addcronsetting = function(admin_setting $setting) use ($settings, $synctaskscallback): void {
        $setting->set_updatedcallback($synctaskscallback);
        $settings->add($setting);
    };

    $daysmoodle = [
        0 => 'Domingo',
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    $dayslegacy = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    $hours = [];
    for ($i = 0; $i <= 23; $i++) {
        $hours[$i] = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    }

    $minutes = [];
    for ($i = 0; $i <= 59; $i++) {
        $minutes[$i] = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    }

    $addcronsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/enabled',
        get_string('enabled', 'local_seguimientoacademico_v2'),
        get_string('enabled_desc', 'local_seguimientoacademico_v2'),
        1
    ));

    $addsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/showmanualrunbutton',
        get_string('showmanualrunbutton', 'local_seguimientoacademico_v2'),
        get_string('showmanualrunbutton_desc', 'local_seguimientoacademico_v2'),
        0
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/maxgrade',
        get_string('maxgrade', 'local_seguimientoacademico_v2'),
        get_string('maxgrade_desc', 'local_seguimientoacademico_v2'),
        50,
        PARAM_INT
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/inactive_days',
        get_string('inactive_days', 'local_seguimientoacademico_v2'),
        get_string('inactive_days_desc', 'local_seguimientoacademico_v2'),
        7,
        PARAM_INT
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/batchsize',
        get_string('batchsize', 'local_seguimientoacademico_v2'),
        get_string('batchsize_desc', 'local_seguimientoacademico_v2'),
        50,
        PARAM_INT
    ));

    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/mainsnapshotheading',
        'Construcción del snapshot de seguimiento académico',
        'Configuración de la tarea programada que construye el snapshot principal del seguimiento académico.'
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/run_dayofweek',
        get_string('run_dayofweek', 'local_seguimientoacademico_v2'),
        get_string('run_dayofweek_desc', 'local_seguimientoacademico_v2'),
        1,
        $dayslegacy
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/run_hour',
        get_string('run_hour', 'local_seguimientoacademico_v2'),
        get_string('run_hour_desc', 'local_seguimientoacademico_v2'),
        2,
        $hours
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/run_minute',
        get_string('run_minute', 'local_seguimientoacademico_v2'),
        get_string('run_minute_desc', 'local_seguimientoacademico_v2'),
        0,
        $minutes
    ));

    /*
     * Acceso dinámico al reporte.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/accesssyncheading',
        get_string('accesssyncheading', 'local_seguimientoacademico_v2'),
        get_string('accesssyncheading_desc', 'local_seguimientoacademico_v2')
    ));

    $addcronsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/accesssyncenabled',
        get_string('accesssyncenabled', 'local_seguimientoacademico_v2'),
        get_string('accesssyncenabled_desc', 'local_seguimientoacademico_v2'),
        0
    ));

    /*
     * Programación de:
     * local_seguimientoacademico_v2\task\sync_report_access_task
     */
    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/accesssyncday',
        'Día de sincronización de accesos',
        'Seleccione el día en el que se sincronizarán los accesos dinámicos al reporte.',
        1,
        $daysmoodle
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/accesssynchour',
        'Hora de sincronización de accesos',
        'Seleccione la hora en la que se sincronizarán los accesos dinámicos al reporte.',
        2,
        $hours
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/accesssyncminute',
        'Minuto de sincronización de accesos',
        'Seleccione el minuto exacto en el que se sincronizarán los accesos dinámicos al reporte.',
        30,
        $minutes
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/accesssegmentposition',
        get_string('accesssegmentposition', 'local_seguimientoacademico_v2'),
        get_string('accesssegmentposition_desc', 'local_seguimientoacademico_v2'),
        3,
        PARAM_INT
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/accesssegmentvalue',
        get_string('accesssegmentvalue', 'local_seguimientoacademico_v2'),
        get_string('accesssegmentvalue_desc', 'local_seguimientoacademico_v2'),
        'MENT01',
        PARAM_ALPHANUMEXT
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/accessenrolmethod',
        get_string('accessenrolmethod', 'local_seguimientoacademico_v2'),
        get_string('accessenrolmethod_desc', 'local_seguimientoacademico_v2'),
        'puce',
        PARAM_ALPHANUMEXT
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/accessroleshortname',
        get_string('accessroleshortname', 'local_seguimientoacademico_v2'),
        get_string('accessroleshortname_desc', 'local_seguimientoacademico_v2'),
        'editingteacher',
        PARAM_ALPHANUMEXT
    ));

    /*
     * Suspensión automática de estudiantes MENT.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/autosuspendmentheading',
        'Suspensión automática de estudiantes MENT',
        'Configuración de la tarea programada que permite suspender automáticamente estudiantes del proceso MENT.'
    ));

    $addcronsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/autosuspendmentenabled',
        get_string('autosuspendmentenabled', 'local_seguimientoacademico_v2'),
        get_string('autosuspendmentenabled_desc', 'local_seguimientoacademico_v2'),
        0
    ));

    $addsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/autosuspendmentdryrun',
        get_string('autosuspendmentdryrun', 'local_seguimientoacademico_v2'),
        get_string('autosuspendmentdryrun_desc', 'local_seguimientoacademico_v2'),
        1
    ));

    /*
     * Programación de:
     * local_seguimientoacademico_v2\task\autosuspend_ment_students_task
     */
    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/autosuspendmentday',
        'Día de suspensión automática',
        'Seleccione el día en el que se ejecutará la suspensión automática de estudiantes MENT.',
        1,
        $daysmoodle
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/autosuspendmenthour',
        'Hora de suspensión automática',
        'Seleccione la hora en la que se ejecutará la suspensión automática de estudiantes MENT.',
        3,
        $hours
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/autosuspendmentminute',
        'Minuto de suspensión automática',
        'Seleccione el minuto exacto en el que se ejecutará la suspensión automática de estudiantes MENT.',
        0,
        $minutes
    ));

    /*
     * Seguimiento docente.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/teachertrackingheading',
        'Seguimiento docente',
        'Configuración del proceso automático para llenar la tabla de seguimiento docente.'
    ));

    $addcronsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/teachertrackingenabled',
        'Activar cron de seguimiento docente',
        'Si está activo, el cron llenará semanalmente la tabla de seguimiento docente.',
        0
    ));

    /*
     * Programación de:
     * local_seguimientoacademico_v2\task\build_teacher_tracking_task
     */
    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingday',
        'Día de ejecución',
        'Día de la semana en el que se ejecutará el proceso.',
        1,
        $daysmoodle
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackinghour',
        'Hora de ejecución',
        'Hora en la que se ejecutará el proceso.',
        7,
        $hours
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingminute',
        'Minuto de ejecución',
        'Minuto exacto en el que se ejecutará el proceso.',
        0,
        $minutes
    ));

    /*
     * Envío automático del reporte docente por correo.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/teachertrackingmailheading',
        get_string('teachertrackingmailheading', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailheading_desc', 'local_seguimientoacademico_v2')
    ));

    $addcronsetting(new admin_setting_configcheckbox(
        'local_seguimientoacademico_v2/teachertrackingmailenabled',
        get_string('teachertrackingmailenabled', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailenabled_desc', 'local_seguimientoacademico_v2'),
        0
    ));

    /*
     * Programación de:
     * local_seguimientoacademico_v2\task\send_teacher_tracking_csv_task
     */
    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingmailday',
        get_string('teachertrackingmailday', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailday_desc', 'local_seguimientoacademico_v2'),
        1,
        $daysmoodle
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingmailhour',
        get_string('teachertrackingmailhour', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailhour_desc', 'local_seguimientoacademico_v2'),
        8,
        $hours
    ));

    $addcronsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingmailminute',
        get_string('teachertrackingmailminute', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailminute_desc', 'local_seguimientoacademico_v2'),
        0,
        $minutes
    ));

    $recipientoptions = [];
    for ($i = 1; $i <= 20; $i++) {
        $recipientoptions[$i] = $i;
    }

    $addsetting(new admin_setting_configselect(
        'local_seguimientoacademico_v2/teachertrackingmailrecipientcount',
        get_string('teachertrackingmailrecipientcount', 'local_seguimientoacademico_v2'),
        get_string('teachertrackingmailrecipientcount_desc', 'local_seguimientoacademico_v2'),
        1,
        $recipientoptions
    ));

    for ($i = 1; $i <= 20; $i++) {
        $addsetting(new admin_setting_configtext(
            'local_seguimientoacademico_v2/teachertrackingmailrecipient' . $i,
            get_string('teachertrackingmailrecipient', 'local_seguimientoacademico_v2') . ' ' . $i,
            get_string('teachertrackingmailrecipient_desc', 'local_seguimientoacademico_v2'),
            '',
            PARAM_EMAIL
        ));
    }

    /*
     * Script para mostrar solo los campos de correo según el número de destinatarios.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/teachertrackingmailrecipientjs',
        '',
        html_writer::script("
            document.addEventListener('DOMContentLoaded', function() {
                var select = document.querySelector('[name=\"s_local_seguimientoacademico_v2_teachertrackingmailrecipientcount\"]');

                if (!select) {
                    return;
                }

                function getContainer(input, number) {
                    var byid = document.getElementById('admin-teachertrackingmailrecipient' + number);

                    if (byid) {
                        return byid;
                    }

                    return input.closest('.form-item') ||
                        input.closest('.form-group') ||
                        input.closest('.row') ||
                        input.closest('tr') ||
                        input.parentElement;
                }

                function toggleRecipientFields() {
                    var selected = parseInt(select.value || '1', 10);

                    if (isNaN(selected) || selected < 1) {
                        selected = 1;
                    }

                    if (selected > 20) {
                        selected = 20;
                    }

                    for (var i = 1; i <= 20; i++) {
                        var input = document.querySelector('[name=\"s_local_seguimientoacademico_v2_teachertrackingmailrecipient' + i + '\"]');

                        if (!input) {
                            continue;
                        }

                        var container = getContainer(input, i);

                        if (!container) {
                            continue;
                        }

                        if (i <= selected) {
                            container.style.display = '';
                        } else {
                            container.style.display = 'none';
                        }
                    }
                }

                select.addEventListener('change', toggleRecipientFields);
                toggleRecipientFields();
            });
        ")
    ));

    /*
     * Configuración del formato del correo.
     */
    $addsetting(new admin_setting_heading(
        'local_seguimientoacademico_v2/teachermailheading',
        'Correo de seguimiento docente',
        'Configuración del correo automático que envía el reporte semanal de seguimiento docente.'
    ));

    $addsetting(new admin_setting_configstoredfile(
        'local_seguimientoacademico_v2/teachermail_logo',
        'Logo del correo',
        'Imagen que se mostrará en la cabecera del correo. Si no se carga una imagen, se mostrará el texto institucional.',
        'teachermail_logo',
        0,
        [
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg', '.gif'],
        ]
    ));

    $addsetting(new admin_setting_configtext(
        'local_seguimientoacademico_v2/teachermail_subject',
        'Asunto del correo',
        'Asunto que tendrá el correo automático.',
        'Reporte semanal de seguimiento académico docente',
        PARAM_TEXT
    ));

    $defaultbody = '<p>Estimado/a <b>{{usuario}}</b>,</p>'
        . '<p>Se remite adjunto el <b>reporte semanal de seguimiento académico docente</b> en formato CSV.</p>'
        . '<p>El archivo contiene información institucional sensible relacionada con el seguimiento académico de docentes y cursos registrados en la plataforma Moodle.</p>'
        . '<p><b>Total de registros exportados:</b> {{registros}}</p>'
        . '<p>Por favor, revise la información contenida en el archivo adjunto y utilícela únicamente para fines de análisis, control y seguimiento académico institucional.</p>'
        . '<p><b>Importante:</b> La información enviada es confidencial y no debe ser compartida con personas no autorizadas.</p>';

    $addsetting(new admin_setting_confightmleditor(
        'local_seguimientoacademico_v2/teachermail_body',
        'Contenido del correo',
        'Texto principal del correo. Puede usar las variables: {{usuario}}, {{registros}}, {{fecha}}.',
        $defaultbody
    ));

    /*
     * Exportación administrativa de tablas CSV.
     * Esta sección aparece al final de la configuración del plugin.
     */
    
        $teacherexporturl = new moodle_url('/local/seguimientoacademico_v2/export_teacher_tracking_admin.php');
        $studentexporturl = new moodle_url('/local/seguimientoacademico_v2/export_student_tracking_admin.php');

        $exporthtml = html_writer::tag(
            'p',
            'Desde esta sección el administrador puede descargar únicamente las tablas principales del seguimiento académico.',
            ['class' => 'text-muted']
        );

        $exporthtml .= html_writer::div(
            html_writer::link(
                $studentexporturl,
                'Descargar tabla seguimiento estudiantes',
                [
                    'class' => 'btn btn-primary mr-2 mb-2'
                ]
            ) .
            html_writer::link(
                $teacherexporturl,
                'Descargar tabla seguimiento docente',
                [
                    'class' => 'btn btn-success mr-2 mb-2'
                ]
            ),
            'mt-2'
        );

        $addsetting(new admin_setting_heading(
            'local_seguimientoacademico_v2/admincsvexports',
            'Exportación de tablas CSV',
            $exporthtml
        ));

    /*
     * Registrar página de configuración del plugin.
     */
    $ADMIN->add('localplugins', $settings);

    /*
     * Registrar enlace del reporte en Informes.
     */
    $ADMIN->add('reports', new admin_externalpage(
        'local_seguimientoacademico_v2_reportpage',
        get_string('pluginname', 'local_seguimientoacademico_v2') . ' - ' . get_string('report', 'local_seguimientoacademico_v2'),
        new moodle_url('/local/seguimientoacademico_v2/index.php'),
        'local/seguimientoacademico_v2:viewall'
    ));
}