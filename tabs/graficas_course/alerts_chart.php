<?php
defined('MOODLE_INTERNAL') || die();

$rows = $DB->get_records_sql("
    SELECT s.status, COUNT(1) AS total
      FROM {local_sega2_snapshot} s
     WHERE $where
  GROUP BY s.status
", $params);

$labels = ['ROJOS', 'NARANJAS', 'VERDES'];
$values = [0, 0, 0];

foreach ($rows as $r) {
    if ($r->status === 'red') {
        $values[0] = (int)$r->total;
    }
    if ($r->status === 'yellow') {
        $values[1] = (int)$r->total;
    }
    if ($r->status === 'green') {
        $values[2] = (int)$r->total;
    }
}

echo seguimientoacademico_v2_render_chart(
    'Distribución de alertas (curso)',
    $labels,
    $values,
    $charttype,
    ['#dc3545', '#ffc107', '#198754']
);