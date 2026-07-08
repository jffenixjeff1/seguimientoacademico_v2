<?php
defined('MOODLE_INTERNAL') || die();

$labels_acts = [];
$values_acts = [];
$colors_acts = [];

foreach ($recs as $r) {
    $cid = (int)$r->courseid;
    $cname = $coursenames[$cid] ?? ('Curso #' . $cid);

    $done  = (int)$r->student_done_activities;
    $total = (int)$r->course_total_activities;
    $pending = max(0, $total - $done);

    $labels_acts[] = $short($cname, 32) . ' - Hechas';
    $values_acts[] = (float)$done;
    $colors_acts[] = '#198754';

    $labels_acts[] = $short($cname, 32) . ' - Pendientes';
    $values_acts[] = (float)$pending;
    $colors_acts[] = '#6c757d';
}

echo seguimientoacademico_v2_render_chart(
    'Actividades calificadas por curso (hechas vs pendientes)',
    $labels_acts,
    $values_acts,
    'bar',
    $colors_acts
);