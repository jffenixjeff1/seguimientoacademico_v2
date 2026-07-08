<?php
defined('MOODLE_INTERNAL') || die();

$totalcourses = count($recs);

$rda1sum = 0.0;
$rda2sum = 0.0;
$rda3sum = 0.0;

foreach ($recs as $r) {
    $rda1sum += (isset($r->rda1_grade) && $r->rda1_grade !== null && $r->rda1_grade !== '')
        ? (float)$r->rda1_grade
        : 0.0;

    $rda2sum += (isset($r->rda2_grade) && $r->rda2_grade !== null && $r->rda2_grade !== '')
        ? (float)$r->rda2_grade
        : 0.0;

    $rda3sum += (isset($r->rda3_grade) && $r->rda3_grade !== null && $r->rda3_grade !== '')
        ? (float)$r->rda3_grade
        : 0.0;
}

$rda1avg = $totalcourses > 0 ? round($rda1sum / $totalcourses, 2) : 0;
$rda2avg = $totalcourses > 0 ? round($rda2sum / $totalcourses, 2) : 0;
$rda3avg = $totalcourses > 0 ? round($rda3sum / $totalcourses, 2) : 0;

$rdaavglabels = [
    'RDA 1 - Promedio sobre 50',
    'RDA 2 - Promedio sobre 50',
    'RDA 3 - Promedio sobre 50',
];

$rdaavgvalues = [
    $rda1avg,
    $rda2avg,
    $rda3avg,
];

$get_rda_avg_color = function(float $value): string {
    if ($value >= 45) {
        return '#198754'; // Verde.
    } else if ($value >= 40) {
        return '#ffc107'; // Amarillo.
    } else {
        return '#dc3545'; // Rojo.
    }
};

$rdaavgcolors = [
    $get_rda_avg_color($rda1avg),
    $get_rda_avg_color($rda2avg),
    $get_rda_avg_color($rda3avg),
];

echo seguimientoacademico_v2_render_chart(
    'Promedio de RDA en cursos seleccionados',
    $rdaavglabels,
    $rdaavgvalues,
    'bar',
    $rdaavgcolors
);