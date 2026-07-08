<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $PAGE, $OUTPUT;

$charttype = optional_param('charttype', 'pie', PARAM_ALPHA);
if (!in_array($charttype, ['pie', 'bar'])) {
    $charttype = 'pie';
}

$qstudent = trim(optional_param('qstudent', '', PARAM_TEXT));
$userid   = optional_param('userid', 0, PARAM_INT);

$courseids = optional_param_array('courseids', [], PARAM_INT);
$courseids = array_values(array_filter(array_map('intval', (array)$courseids)));

$partialsdir = __DIR__ . '/graficas_student';

echo html_writer::tag('h4', 'Gráficas por estudiante', ['class' => 'mt-2 mb-3 local-sega-chart-subtitle']);

require($partialsdir . '/student_search.php');

if ($userid <= 0) {
    echo $OUTPUT->notification('Seleccione un estudiante para ver sus cursos y gráficas.', 'notifymessage');
    return;
}

$user = $DB->get_record('user', ['id' => $userid], 'id,firstname,lastname', IGNORE_MISSING);
$uname = $user ? trim($user->lastname . ' ' . $user->firstname) : ('Usuario #' . $userid);

echo $OUTPUT->notification('Estudiante seleccionado: ' . s($uname), 'notifyinfo');

/* =========================================================
 * Botón PDF corregido: envía todos los courseids[]
 * ========================================================= */
if ($userid > 0 && !empty($courseids)) {
    echo html_writer::start_tag('form', [
        'method' => 'get',
        'action' => new moodle_url('/local/seguimientoacademico_v2/download_pdf.php'),
        'class'  => 'mb-3'
    ]);

    echo html_writer::empty_tag('input', [
        'type'  => 'hidden',
        'name'  => 'reporttype',
        'value' => 'student'
    ]);

    echo html_writer::empty_tag('input', [
        'type'  => 'hidden',
        'name'  => 'studentid',
        'value' => (int)$userid
    ]);

    echo html_writer::empty_tag('input', [
        'type'  => 'hidden',
        'name'  => 'charttype',
        'value' => $charttype
    ]);

    foreach ($courseids as $cid) {
        echo html_writer::empty_tag('input', [
            'type'  => 'hidden',
            'name'  => 'courseids[]',
            'value' => (int)$cid
        ]);
    }

    echo html_writer::tag('button', 'Descargar PDF del estudiante', [
        'type'  => 'submit',
        'class' => 'btn btn-outline-primary'
    ]);

    echo html_writer::end_tag('form');
}

require($partialsdir . '/course_selector.php');

if (empty($courseids)) {
    echo $OUTPUT->notification('Seleccione uno o varios cursos para ver las métricas.', 'notifymessage');
    return;
}

list($in, $inparams) = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
$params = array_merge(['userid' => $userid], $inparams);

$recs = $DB->get_records_sql("
    SELECT s.*
      FROM {local_sega2_snapshot} s
     WHERE s.userid = :userid
       AND s.courseid $in
", $params);

if (!$recs) {
    echo $OUTPUT->notification('No existe snapshot para este estudiante en los cursos seleccionados.', 'notifyproblem');
    return;
}

list($in2, $inparams2) = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cc');
$courserecords = $DB->get_records_sql("
    SELECT id, fullname
      FROM {course}
     WHERE id $in2
", $inparams2);

$coursenames = [];
foreach ($courserecords as $cr) {
    $coursenames[(int)$cr->id] = $cr->fullname;
}

$short = function(string $txt, int $max = 40): string {
    $txt = trim($txt);
    if (core_text::strlen($txt) <= $max) {
        return $txt;
    }
    return core_text::substr($txt, 0, $max - 1) . '…';
};

require($partialsdir . '/validation_table.php');
require($partialsdir . '/alerts_chart.php');
require($partialsdir . '/inactivity_chart.php');
require($partialsdir . '/progress_chart.php');
require($partialsdir . '/activities_chart.php');
require($partialsdir . '/rda_chart.php');
require($partialsdir . '/rda_average_chart.php');