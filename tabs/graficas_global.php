<?php
defined('MOODLE_INTERNAL') || die();
/*
global $DB;

$charttype = optional_param('charttype', 'pie', PARAM_ALPHA);
if (!in_array($charttype, ['pie', 'bar'])) {
    $charttype = 'pie';
}

echo html_writer::tag('h4', 'Gráficas globales (toda la plataforma)', ['class' => 'mt-2 mb-3']);

$totalreg = $DB->count_records('local_sega2_snapshot');
echo html_writer::div('Registros en snapshot: <strong>' . (int)$totalreg . '</strong>', 'alert alert-info');

$where  = "1=1";
$params = [];


$rows = $DB->get_records_sql("
    SELECT s.status, COUNT(1) AS total
      FROM {local_sega2_snapshot} s
     WHERE $where
  GROUP BY s.status
", $params);

$labels = ['ROJOS', 'NARANJAS', 'VERDES'];
$values = [0, 0, 0];

foreach ($rows as $r) {
    if ($r->status === 'red')    { $values[0] = (int)$r->total; }
    if ($r->status === 'yellow') { $values[1] = (int)$r->total; }
    if ($r->status === 'green')  { $values[2] = (int)$r->total; }
}

echo seguimientoacademico_v2_render_chart(
    'Distribución de alertas',
    $labels,
    $values,
    $charttype,
    ['#dc3545', '#ffc107', '#198754']
);


$row = $DB->get_record_sql("
    SELECT
        SUM(CASE WHEN (s.lastaccess IS NULL OR s.lastaccess = 0) THEN 1 ELSE 0 END) AS nunca,
        SUM(CASE WHEN (s.lastaccess IS NOT NULL AND s.lastaccess <> 0 AND s.days_inactive BETWEEN 1 AND 5) THEN 1 ELSE 0 END) AS d1_5,
        SUM(CASE WHEN (s.lastaccess IS NOT NULL AND s.lastaccess <> 0 AND s.days_inactive BETWEEN 6 AND 15) THEN 1 ELSE 0 END) AS d6_15,
        SUM(CASE WHEN (s.lastaccess IS NOT NULL AND s.lastaccess <> 0 AND s.days_inactive > 15) THEN 1 ELSE 0 END) AS d16
      FROM {local_sega2_snapshot} s
     WHERE $where
", $params);

$labels = ['Nunca ingresaron', '1-5 días', '6-15 días', '>15 días'];
$values = [
    (int)($row->nunca ?? 0),
    (int)($row->d1_5 ?? 0),
    (int)($row->d6_15 ?? 0),
    (int)($row->d16 ?? 0),
];

$colors = ['#dc3545', '#198754', '#ffc107', '#dc3545'];

echo seguimientoacademico_v2_render_chart(
    'Inactividad por rangos',
    $labels,
    $values,
    'bar',
    $colors
);


$rows = $DB->get_records_sql("
    SELECT
        CASE
          WHEN s.course_total_grade IS NULL THEN 'Sin nota'
          WHEN s.course_total_grade <= 29.99 THEN '0-29'
          WHEN s.course_total_grade <= 39.99 THEN '30-39'
          WHEN s.course_total_grade <= 50 THEN '40-50'
          ELSE '>50'
        END AS rango,
        COUNT(1) AS total
      FROM {local_sega2_snapshot} s
     WHERE $where
  GROUP BY rango
  ORDER BY total DESC
", $params);

$l = [];
$v = [];
foreach ($rows as $r) {
    $l[] = $r->rango;
    $v[] = (int)$r->total;
}

echo seguimientoacademico_v2_render_chart(
    'Distribución de notas',
    $l,
    $v,
    'bar',
    ['#6f42c1']
);
*/