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

    $status = strtolower(trim((string)($r->status ?? '')));

    /*
     * Valores de las  graficas:
     * Roja    = 3
     * Naranja = 2
     * Verde   = 1
     */
    if ($status === 'red' || strpos($status, 'roja') !== false) {
        $values[] = 3;
        $colors[] = '#dc3545'; // Rojo.
    } else if ($status === 'yellow' || strpos($status, 'naranja') !== false || strpos($status, 'amarilla') !== false) {
        $values[] = 2;
        $colors[] = '#ffc107'; // Amarillo.
    } else if ($status === 'green' || strpos($status, 'verde') !== false) {
        $values[] = 1;
        $colors[] = '#198754'; // Verde.
    } else {
        $values[] = 0;
        $colors[] = '#6c757d'; // Gris si no tiene estado.
    }
}

echo seguimientoacademico_v2_render_chart(
    'Estado de alerta por curso',
    $labels,
    $values,
    'bar',
    $colors
);