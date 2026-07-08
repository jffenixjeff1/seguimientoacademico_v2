<?php
defined('MOODLE_INTERNAL') || die();

$labels_progress = [];
$values_progress = [];
$colors_progress = [];

foreach ($recs as $r) {
    $cid = (int)$r->courseid;
    $cname = $coursenames[$cid] ?? ('Curso #' . $cid);

    $done  = (int)$r->student_done_activities;
    $total = (int)$r->course_total_activities;
    $pct = ($total > 0) ? round(($done / $total) * 100, 2) : 0.0;

    $labels_progress[] = $short($cname);
    $values_progress[] = (float)$pct;

    // Color según el porcentaje de avance.
    if ($pct < 30) {
        $colors_progress[] = '#dc3545'; // Rojo: avance bajo.
    } else if ($pct < 70) {
        $colors_progress[] = '#ffc107'; // Amarillo: avance medio.
    } else {
        $colors_progress[] = '#198754'; // Verde: avance alto.
    }
}

echo seguimientoacademico_v2_render_chart(
    'Avance (%) por curso (cursos seleccionados)',
    $labels_progress,
    $values_progress,
    'bar',
    $colors_progress
);