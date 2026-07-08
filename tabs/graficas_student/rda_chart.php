<?php
defined('MOODLE_INTERNAL') || die();

$labels_rda = [];
$values_rda = [];
$colors_rda = [];

$get_rda_color = function($value): string {
    $nota = ($value === null || $value === '') ? 0.0 : (float)$value;

    if ($nota >= 45) {
        return '#198754'; // Verde.
    } else if ($nota >= 40) {
        return '#ffc107'; // Amarillo.
    } else {
        return '#dc3545'; // Rojo.
    }
};

foreach ($recs as $r) {
    $cid = (int)$r->courseid;
    $cname = $coursenames[$cid] ?? ('Curso #' . $cid);
    $shortname = $short($cname, 24);

    $rda1 = ($r->rda1_grade === null || $r->rda1_grade === '') ? 0 : (float)$r->rda1_grade;
    $rda2 = ($r->rda2_grade === null || $r->rda2_grade === '') ? 0 : (float)$r->rda2_grade;
    $rda3 = ($r->rda3_grade === null || $r->rda3_grade === '') ? 0 : (float)$r->rda3_grade;

    $labels_rda[] = $shortname . ' - RDA 1';
    $values_rda[] = $rda1;
    $colors_rda[] = $get_rda_color($r->rda1_grade);

    $labels_rda[] = $shortname . ' - RDA 2';
    $values_rda[] = $rda2;
    $colors_rda[] = $get_rda_color($r->rda2_grade);

    $labels_rda[] = $shortname . ' - RDA 3';
    $values_rda[] = $rda3;
    $colors_rda[] = $get_rda_color($r->rda3_grade);
}

echo seguimientoacademico_v2_render_chart(
    'RDA por curso (cursos seleccionados)',
    $labels_rda,
    $values_rda,
    'bar',
    $colors_rda
);