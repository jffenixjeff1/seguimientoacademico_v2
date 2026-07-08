<?php
defined('MOODLE_INTERNAL') || die();

$courses = $DB->get_records_sql("
    SELECT c.id, c.fullname, MAX(s.nrc) AS nrc
      FROM {local_sega2_snapshot} s
      JOIN {course} c ON c.id = s.courseid
     WHERE s.userid = :userid
  GROUP BY c.id, c.fullname
  ORDER BY c.fullname ASC
", ['userid' => $userid]);

echo html_writer::start_div('card mb-3 local-sega-chart-card');
echo html_writer::div('<strong>Cursos del estudiante</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => 'graficas']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'view', 'value' => 'student']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'charttype', 'value' => $charttype]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userid', 'value' => (int)$userid]);

echo html_writer::start_div('d-flex gap-2 align-items-center flex-wrap');

echo html_writer::start_tag('select', [
    'name'     => 'courseids[]',
    'class'    => 'form-select',
    'style'    => 'max-width:720px; min-height:140px;',
    'multiple' => 'multiple'
]);

if (!$courses) {
    echo html_writer::tag('option', '— No hay cursos en snapshot para este estudiante —', ['value' => 0]);
} else {
    foreach ($courses as $c) {
        $label = s($c->fullname);
        if (!empty($c->nrc)) {
            $label .= ' — NRC: ' . s($c->nrc);
        }
        echo html_writer::tag('option', $label, [
            'value'    => (int)$c->id,
            'selected' => in_array((int)$c->id, $courseids, true) ? 'selected' : null
        ]);
    }
}
echo html_writer::end_tag('select');

echo html_writer::tag('button', 'Ver gráficas', ['type' => 'submit', 'class' => 'btn btn-primary']);

echo html_writer::tag('a', 'Quitar cursos', [
    'href'  => new moodle_url($PAGE->url, [
        'tab'       => 'graficas',
        'view'      => 'student',
        'charttype' => $charttype,
        'userid'    => $userid
    ]),
    'class' => 'btn btn-outline-secondary'
]);

echo html_writer::end_div();
echo html_writer::end_tag('form');

echo html_writer::div('<small class="text-muted">Tip: Ctrl (Windows) / Cmd (Mac) para seleccionar varios cursos.</small>', 'mt-2');

echo html_writer::end_div();
echo html_writer::end_div();