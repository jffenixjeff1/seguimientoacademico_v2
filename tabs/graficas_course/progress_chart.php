<?php
defined('MOODLE_INTERNAL') || die();

$progress = $DB->get_record_sql("
    SELECT AVG(s.student_progress_pct) AS avgpct
      FROM {local_sega2_snapshot} s
     WHERE $where
", $params);

$avgpct = round((float)($progress->avgpct ?? 0), 2);

echo seguimientoacademico_v2_render_chart(
    'Avance promedio del curso (%)',
    ['Avance promedio'],
    [$avgpct],
    'bar',
    ['#0d6efd']
);