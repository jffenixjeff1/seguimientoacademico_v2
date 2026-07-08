<?php
defined('MOODLE_INTERNAL') || die();

$rdaavg = $DB->get_record_sql("
    SELECT
        AVG(CASE WHEN s.rda1_grade IS NOT NULL THEN s.rda1_grade END) AS rda1avg,
        AVG(CASE WHEN s.rda2_grade IS NOT NULL THEN s.rda2_grade END) AS rda2avg,
        AVG(CASE WHEN s.rda3_grade IS NOT NULL THEN s.rda3_grade END) AS rda3avg
      FROM {local_sega2_snapshot} s
     WHERE $where
", $params);

$rdaavglabels = ['RDA 1', 'RDA 2', 'RDA 3'];
$rdaavgvalues = [
    round((float)($rdaavg->rda1avg ?? 0), 2),
    round((float)($rdaavg->rda2avg ?? 0), 2),
    round((float)($rdaavg->rda3avg ?? 0), 2),
];

echo seguimientoacademico_v2_render_chart(
    'Promedio por RDA (curso)',
    $rdaavglabels,
    $rdaavgvalues,
    'bar',
    ['#0d6efd', '#6f42c1', '#198754']
);