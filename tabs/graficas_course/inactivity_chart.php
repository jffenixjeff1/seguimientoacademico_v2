<?php
defined('MOODLE_INTERNAL') || die();

$agg = $DB->get_record_sql("
    SELECT
        SUM(CASE WHEN (s.lastaccess IS NULL OR s.lastaccess = 0) THEN 1 ELSE 0 END) AS nunca,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 1 AND 5) THEN 1 ELSE 0 END) AS d1_5,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 6 AND 15) THEN 1 ELSE 0 END) AS d6_15,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive > 15) THEN 1 ELSE 0 END) AS d16
      FROM {local_sega2_snapshot} s
     WHERE $where
", $params);

$labels = ['Nunca ingresaron', '1-5 días', '6-15 días', '>15 días'];
$values = [
    (int)($agg->nunca ?? 0),
    (int)($agg->d1_5 ?? 0),
    (int)($agg->d6_15 ?? 0),
    (int)($agg->d16 ?? 0),
];

$colors = ['#dc3545', '#198754', '#ffc107', '#dc3545'];

echo seguimientoacademico_v2_render_chart(
    'Inactividad por rangos (curso)',
    $labels,
    $values,
    'bar',
    $colors
);