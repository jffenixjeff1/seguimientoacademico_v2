<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();

// Acceso centralizado: admin, capability normal o acceso dinámico.
$hasaccess = \local_seguimientoacademico_v2\local\access\access_sync::user_can_access_report((int)$USER->id, $context);

if (!$hasaccess) {
    throw new required_capability_exception(
        $context,
        'local/seguimientoacademico_v2:viewall',
        'nopermissions',
        ''
    );
}

require_once($CFG->dirroot . '/local/seguimientoacademico_v2/lib.php');

use local_seguimientoacademico_v2\local\pdf\pdf_log_repository;

$reporttype = optional_param('reporttype', 'course', PARAM_ALPHA);
$courseid   = optional_param('courseid', 0, PARAM_INT);
$studentid  = optional_param('studentid', 0, PARAM_INT);
$charttype  = optional_param('charttype', 'bar', PARAM_ALPHA);
$courseids  = optional_param_array('courseids', [], PARAM_INT);

$courseids = array_values(array_filter(array_map('intval', (array)$courseids)));

if (!in_array($reporttype, ['course', 'student'])) {
    throw new moodle_exception('invalidparameter');
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/seguimientoacademico_v2/download_pdf.php'));
$PAGE->set_title('Reporte PDF');
$PAGE->set_heading('Reporte PDF');

$filters = [
    'reporttype' => $reporttype,
    'courseid'   => $courseid,
    'studentid'  => $studentid,
    'courseids'  => $courseids,
    'charttype'  => $charttype,
];

$filename = 'reporte_seguimiento_' . $reporttype . '_' . date('Ymd_His') . '.html';

pdf_log_repository::log_download(
    $USER->id,
    $reporttype,
    $courseid ?: null,
    $studentid ?: null,
    $filters,
    $filename
);

$partialsdir = __DIR__ . '/pdf';

require_once($partialsdir . '/helpers.php');

echo $OUTPUT->header();
echo local_sega_pdf_print_styles();
echo html_writer::start_div('report-wrap');

echo html_writer::start_div('report-top');
echo html_writer::div(
    html_writer::tag('div', 'Reporte de seguimiento académico', ['class' => 'report-title']) .
    html_writer::tag('div', 'Versión imprimible para guardar como PDF', ['class' => 'report-subtitle']),
    ''
);
echo html_writer::link('#', 'Imprimir / Guardar como PDF', [
    'class' => 'print-btn print-only-hide',
    'onclick' => 'window.print(); return false;'
]);
echo html_writer::end_div();

echo html_writer::start_div('meta-box');
echo html_writer::div('Información general', 'meta-header');
echo html_writer::start_div('meta-body');

echo html_writer::tag('p', '<strong>Generado por:</strong> ' . s(fullname($USER)));
echo html_writer::tag('p', '<strong>Fecha:</strong> ' . userdate(time()));
echo html_writer::tag('p', '<strong>Tipo de reporte:</strong> ' . ($reporttype === 'course' ? 'Curso' : 'Estudiante'));

echo html_writer::end_div();
echo html_writer::end_div();

switch ($reporttype) {
    case 'student':
        require($partialsdir . '/student_report.php');
        break;

    case 'course':
    default:
        require($partialsdir . '/course_report.php');
        break;
}

echo html_writer::end_div();
echo $OUTPUT->footer();