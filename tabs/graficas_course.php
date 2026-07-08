<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $PAGE, $OUTPUT;

$charttype = optional_param('charttype', 'pie', PARAM_ALPHA);
if (!in_array($charttype, ['pie', 'bar'])) {
    $charttype = 'pie';
}

$qcourse  = trim(optional_param('qcourse', '', PARAM_TEXT));
$courseid = optional_param('courseid', 0, PARAM_INT);

$partialsdir = __DIR__ . '/graficas_course';

echo html_writer::tag('h4', 'Gráficas por curso', ['class' => 'mt-2 mb-3 local-sega-chart-subtitle']);

require($partialsdir . '/search.php');

if ($courseid <= 0) {
    echo $OUTPUT->notification('Seleccione un curso para ver las gráficas.', 'notifymessage');
    return;
}

$coursename = $DB->get_field('course', 'fullname', ['id' => $courseid], IGNORE_MISSING) ?: ('Curso #' . $courseid);
echo $OUTPUT->notification('Curso seleccionado: ' . s($coursename), 'notifyinfo');

if ($courseid > 0) {
    echo html_writer::tag(
        'div',
        html_writer::link(
            new moodle_url('/local/seguimientoacademico_v2/download_pdf.php', [
                'reporttype' => 'course',
                'courseid'   => $courseid,
                'charttype'  => $charttype,
            ]),
            'Descargar PDF del curso',
            ['class' => 'btn btn-outline-primary']
        ),
        ['class' => 'mb-3']
    );
}

$where  = "s.courseid = :courseid";
$params = ['courseid' => $courseid];

require($partialsdir . '/alerts_chart.php');
require($partialsdir . '/inactivity_chart.php');
require($partialsdir . '/progress_chart.php');
require($partialsdir . '/activities_chart.php');
require($partialsdir . '/rda_average_chart.php');
require($partialsdir . '/rda_distribution_chart.php');