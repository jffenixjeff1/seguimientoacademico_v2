<?php
defined('MOODLE_INTERNAL') || die();

echo html_writer::start_div('card mb-4 local-sega-chart-card');
echo html_writer::div('<strong>Validación: cursos seleccionados</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_div('table-responsive');
echo html_writer::start_tag('table', ['class' => 'table table-sm table-striped align-middle']);

echo html_writer::tag('tr',
    html_writer::tag('th', 'Curso') .
    html_writer::tag('th', 'Estado') .
    html_writer::tag('th', 'Inactividad') .
    html_writer::tag('th', 'Progreso') .
    html_writer::tag('th', 'RDA 1') .
    html_writer::tag('th', 'RDA 2') .
    html_writer::tag('th', 'RDA 3'),
    ['style' => 'font-weight:600;']
);

foreach ($recs as $r) {
    $cid = (int)$r->courseid;
    $cname = $coursenames[$cid] ?? ('Curso #' . $cid);

    $badgeclass = 'badge bg-secondary';
    $label = 'SIN ALERTA';
    if ($r->status === 'red') {
        $badgeclass = 'badge bg-danger';
        $label = 'ALERTA ROJA';
    } else if ($r->status === 'yellow') {
        $badgeclass = 'badge bg-warning text-dark';
        $label = 'ALERTA AMARILLA';
    } else if ($r->status === 'green') {
        $badgeclass = 'badge bg-success';
        $label = 'ALERTA VERDE';
    }

    $lastaccess = isset($r->lastaccess) ? (int)$r->lastaccess : 0;
    $daysinactive = ($r->days_inactive === null || $r->days_inactive === '') ? null : (int)$r->days_inactive;

    if ($lastaccess === 0) {
        $inactText = 'Nunca ingresaron';
        $inactClass = 'table-danger';
    } else if ($daysinactive !== null && $daysinactive > 15) {
        $inactText = '>15 días';
        $inactClass = 'table-danger';
    } else if ($daysinactive !== null && $daysinactive >= 6 && $daysinactive <= 15) {
        $inactText = '6-15 días';
        $inactClass = 'table-warning';
    } else {
        $inactText = '1-5 días';
        $inactClass = 'table-success';
    }

    $done  = (int)$r->student_done_activities;
    $total = (int)$r->course_total_activities;
    $pct = ($total > 0) ? round(($done / $total) * 100, 2) : 0;

    echo html_writer::tag('tr',
        html_writer::tag('td', s($cname)) .
        html_writer::tag('td', html_writer::tag('span', $label, ['class' => $badgeclass])) .
        html_writer::tag('td', s($inactText), ['class' => $inactClass]) .
        html_writer::tag('td', (float)$pct . '%') .
        html_writer::tag('td', ($r->rda1_grade === null || $r->rda1_grade === '') ? '-' : (float)$r->rda1_grade) .
        html_writer::tag('td', ($r->rda2_grade === null || $r->rda2_grade === '') ? '-' : (float)$r->rda2_grade) .
        html_writer::tag('td', ($r->rda3_grade === null || $r->rda3_grade === '') ? '-' : (float)$r->rda3_grade)
    );
}

echo html_writer::end_tag('table');
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();