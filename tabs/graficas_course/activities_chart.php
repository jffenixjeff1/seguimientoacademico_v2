<?php
defined('MOODLE_INTERNAL') || die();

$acts = $DB->get_record_sql("
    SELECT
        SUM(COALESCE(s.student_done_activities, 0)) AS done_total,
        SUM(
            CASE
                WHEN COALESCE(s.course_total_activities, 0) - COALESCE(s.student_done_activities, 0) > 0
                THEN COALESCE(s.course_total_activities, 0) - COALESCE(s.student_done_activities, 0)
                ELSE 0
            END
        ) AS pending_total
      FROM {local_sega2_snapshot} s
     WHERE $where
", $params);

$done = (int)($acts->done_total ?? 0);
$pending = (int)($acts->pending_total ?? 0);

echo seguimientoacademico_v2_render_chart(
    'Actividades del curso (hechas vs pendientes)',
    ['Hechas', 'Pendientes'],
    [$done, $pending],
    $charttype,
    ['#198754', '#6c757d']
);