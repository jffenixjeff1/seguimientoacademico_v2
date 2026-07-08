<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/seguimientoacademico_v2/lib.php');

require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/seguimientoacademico_v2/sync_tasks_once.php'));
$PAGE->set_title('Sincronizar tareas');
$PAGE->set_heading('Sincronizar tareas del plugin');

echo $OUTPUT->header();

if (optional_param('confirm', 0, PARAM_INT) && confirm_sesskey()) {
    local_seguimientoacademico_v2_sync_scheduled_tasks_from_settings();

    echo $OUTPUT->notification(
        'Sincronización de tareas ejecutada correctamente.',
        \core\output\notification::NOTIFY_SUCCESS
    );

    echo html_writer::tag('p', 'Las tareas programadas fueron actualizadas con los horarios configurados en administración.');

    echo html_writer::link(
        new moodle_url('/admin/tool/task/scheduledtasks.php'),
        'Ver tareas programadas',
        ['class' => 'btn btn-primary']
    );

    echo $OUTPUT->footer();
    exit;
}

echo html_writer::tag(
    'p',
    'Este proceso sincronizará las tareas programadas del plugin con la configuración guardada en administración.'
);

echo html_writer::link(
    new moodle_url('/local/seguimientoacademico_v2/sync_tasks_once.php', [
        'confirm' => 1,
        'sesskey' => sesskey(),
    ]),
    'Sincronizar tareas ahora',
    ['class' => 'btn btn-primary']
);

echo $OUTPUT->footer();