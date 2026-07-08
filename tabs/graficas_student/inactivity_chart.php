<?php
defined('MOODLE_INTERNAL') || die();

$labels = [];
$values = [];
$colors = [];

$recsbycourse = [];
foreach ($recs as $r) {
    $recsbycourse[(int)$r->courseid] = $r;
}

foreach ($courseids as $cid) {
    if (!isset($recsbycourse[$cid])) {
        continue;
    }

    $r = $recsbycourse[$cid];

    $coursename = $coursenames[(int)$cid] ?? ('Curso #' . (int)$cid);
    $labels[] = $short((string)$coursename, 40);

    $lastaccess = (int)($r->lastaccess ?? 0);
    $days = 0;

    if (isset($r->days_inactive) && $r->days_inactive !== null && $r->days_inactive !== '') {
        $days = (int)$r->days_inactive;
    }

    $values[] = $days;

    if ($lastaccess <= 0) {
        $colors[] = '#dc3545'; // Nunca ingresó: rojo.
    } else if ($days >= 1 && $days <= 7) {
        $colors[] = '#198754'; // Verde.
    } else if ($days >= 8 && $days <= 15) {
        $colors[] = '#ffc107'; // Amarillo.
    } else if ($days > 15) {
        $colors[] = '#dc3545'; // Rojo.
    } else {
        $colors[] = '#198754'; // Sin inactividad o 0 días: verde.
    }
}

echo seguimientoacademico_v2_render_chart(
    'Días de inactividad por curso',
    $labels,
    $values,
    'bar',
    $colors
);