<?php
defined('MOODLE_INTERNAL') || die();

$rda1dist = $DB->get_records_sql("
    SELECT
        CASE
            WHEN s.rda1_grade IS NULL THEN 'Sin nota'
            WHEN s.rda1_grade <= 29.99 THEN '0-29'
            WHEN s.rda1_grade <= 39.99 THEN '30-39'
            WHEN s.rda1_grade <= 50 THEN '40-50'
            ELSE '>50'
        END AS rango,
        COUNT(1) AS total
    FROM {local_sega2_snapshot} s
    WHERE $where
    GROUP BY rango
    ORDER BY total DESC
", $params);

$labels = [];
$values = [];
$colors = [];

foreach ($rda1dist as $r) {
    $labels[] = 'RDA 1 - ' . $r->rango;
    $values[] = (int)$r->total;

    switch ($r->rango) {
        case 'Sin nota':
            $colors[] = '#6c757d';
            break;
        case '0-29':
        case '>50':
            $colors[] = '#dc3545';
            break;
        case '30-39':
            $colors[] = '#ffc107';
            break;
        default:
            $colors[] = '#198754';
    }
}

$rda2dist = $DB->get_records_sql("
    SELECT
        CASE
            WHEN s.rda2_grade IS NULL THEN 'Sin nota'
            WHEN s.rda2_grade <= 29.99 THEN '0-29'
            WHEN s.rda2_grade <= 39.99 THEN '30-39'
            WHEN s.rda2_grade <= 50 THEN '40-50'
            ELSE '>50'
        END AS rango,
        COUNT(1) AS total
    FROM {local_sega2_snapshot} s
    WHERE $where
    GROUP BY rango
    ORDER BY total DESC
", $params);

foreach ($rda2dist as $r) {
    $labels[] = 'RDA 2 - ' . $r->rango;
    $values[] = (int)$r->total;

    switch ($r->rango) {
        case 'Sin nota':
            $colors[] = '#6c757d';
            break;
        case '0-29':
        case '>50':
            $colors[] = '#dc3545';
            break;
        case '30-39':
            $colors[] = '#ffc107';
            break;
        default:
            $colors[] = '#198754';
    }
}

$rda3dist = $DB->get_records_sql("
    SELECT
        CASE
            WHEN s.rda3_grade IS NULL THEN 'Sin nota'
            WHEN s.rda3_grade <= 29.99 THEN '0-29'
            WHEN s.rda3_grade <= 39.99 THEN '30-39'
            WHEN s.rda3_grade <= 50 THEN '40-50'
            ELSE '>50'
        END AS rango,
        COUNT(1) AS total
    FROM {local_sega2_snapshot} s
    WHERE $where
    GROUP BY rango
    ORDER BY total DESC
", $params);

foreach ($rda3dist as $r) {
    $labels[] = 'RDA 3 - ' . $r->rango;
    $values[] = (int)$r->total;

    switch ($r->rango) {
        case 'Sin nota':
            $colors[] = '#6c757d';
            break;
        case '0-29':
        case '>50':
            $colors[] = '#dc3545';
            break;
        case '30-39':
            $colors[] = '#ffc107';
            break;
        default:
            $colors[] = '#198754';
    }
}

echo seguimientoacademico_v2_render_chart(
    'Notas registradas por RDA en el curso',
    $labels,
    $values,
    'bar',
    $colors
);