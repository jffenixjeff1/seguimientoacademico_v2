<?php
defined('MOODLE_INTERNAL') || die();
/*
if ($courseid <= 0) {
    echo $OUTPUT->notification('Debe seleccionar un curso.', 'notifyproblem');
    return;
}

$course = $DB->get_record('course', ['id' => $courseid], 'id, fullname', MUST_EXIST);

$nrc = $DB->get_field_sql("
    SELECT MAX(s.nrc)
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$summary = $DB->get_record_sql("
    SELECT
        COUNT(1) AS total,
        SUM(CASE WHEN s.status = 'red' THEN 1 ELSE 0 END) AS redtotal,
        SUM(CASE WHEN s.status = 'yellow' THEN 1 ELSE 0 END) AS yellowtotal,
        SUM(CASE WHEN s.status = 'green' THEN 1 ELSE 0 END) AS greentotal,
        AVG(CASE WHEN s.rda1_grade IS NOT NULL THEN s.rda1_grade END) AS rda1avg,
        AVG(CASE WHEN s.rda2_grade IS NOT NULL THEN s.rda2_grade END) AS rda2avg,
        AVG(CASE WHEN s.rda3_grade IS NOT NULL THEN s.rda3_grade END) AS rda3avg
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$inactivity = $DB->get_record_sql("
    SELECT
        SUM(CASE WHEN (s.lastaccess IS NULL OR s.lastaccess = 0) THEN 1 ELSE 0 END) AS nunca,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 1 AND 5) THEN 1 ELSE 0 END) AS d1_5,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 6 AND 15) THEN 1 ELSE 0 END) AS d6_15,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive > 15) THEN 1 ELSE 0 END) AS d16
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$students = $DB->get_records_sql("
    SELECT s.userid,
           u.firstname,
           u.lastname,
           s.status,
           s.days_inactive,
           s.student_progress_pct,
           s.rda1_grade,
           s.rda2_grade,
           s.rda3_grade
      FROM {local_sega2_snapshot} s
      JOIN {user} u ON u.id = s.userid
     WHERE s.courseid = :courseid
  ORDER BY u.lastname ASC, u.firstname ASC
", ['courseid' => $courseid]);

echo html_writer::start_div('section-box');
echo html_writer::div('Curso', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::tag('p', '<strong>Nombre:</strong> ' . s($course->fullname));
echo html_writer::tag('p', '<strong>NRC:</strong> ' . s($nrc ?: '-'));
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('section-box');
echo html_writer::div('Resumen general', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::start_div('summary-grid');

$cards = [
    ['Estudiantes', (int)($summary->total ?? 0)],
    ['Alerta roja', (int)($summary->redtotal ?? 0)],
    ['Alerta amarilla', (int)($summary->yellowtotal ?? 0)],
    ['Alerta verde', (int)($summary->greentotal ?? 0)],
];

foreach ($cards as $card) {
    echo html_writer::div(
        html_writer::div(s($card[0]), 'k') .
        html_writer::div((string)$card[1], 'v'),
        'summary-card'
    );
}

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('section-box');
echo html_writer::div('Promedio por RDA', 'section-header');
echo html_writer::start_div('section-body');

$rda1 = round((float)($summary->rda1avg ?? 0), 2);
$rda2 = round((float)($summary->rda2avg ?? 0), 2);
$rda3 = round((float)($summary->rda3avg ?? 0), 2);

echo local_sega_pdf_bar('RDA 1', $rda1, 50, 'bar-blue');
echo local_sega_pdf_bar('RDA 2', $rda2, 50, 'bar-purple');
echo local_sega_pdf_bar('RDA 3', $rda3, 50, 'bar-green');

echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('section-box');
echo html_writer::div('Inactividad', 'section-header');
echo html_writer::start_div('section-body');

$maxinactive = max(
    1,
    (int)($inactivity->nunca ?? 0),
    (int)($inactivity->d1_5 ?? 0),
    (int)($inactivity->d6_15 ?? 0),
    (int)($inactivity->d16 ?? 0)
);

echo local_sega_pdf_bar('Nunca ingresaron', (float)($inactivity->nunca ?? 0), $maxinactive, 'bar-red');
echo local_sega_pdf_bar('1-5 días', (float)($inactivity->d1_5 ?? 0), $maxinactive, 'bar-green');
echo local_sega_pdf_bar('6-15 días', (float)($inactivity->d6_15 ?? 0), $maxinactive, 'bar-yellow');
echo local_sega_pdf_bar('>15 días', (float)($inactivity->d16 ?? 0), $maxinactive, 'bar-red');

echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('section-box');
echo html_writer::div('Tabla resumen del curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_tag('table', ['class' => 'report-table']);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Estudiante') .
    html_writer::tag('th', 'Estado') .
    html_writer::tag('th', 'Inactividad') .
    html_writer::tag('th', 'Progreso') .
    html_writer::tag('th', 'RDA 1') .
    html_writer::tag('th', 'RDA 2') .
    html_writer::tag('th', 'RDA 3')
);

foreach ($students as $st) {
    $fullname = trim($st->lastname . ' ' . $st->firstname);

    $badge = html_writer::tag(
        'span',
        local_sega_pdf_status_label((string)$st->status),
        ['class' => 'badge ' . local_sega_pdf_status_class((string)$st->status)]
    );

    echo html_writer::tag('tr',
        html_writer::tag('td', s($fullname)) .
        html_writer::tag('td', $badge) .
        html_writer::tag('td', (string)($st->days_inactive ?? '-')) .
        html_writer::tag('td', round((float)($st->student_progress_pct ?? 0), 2) . '%') .
        html_writer::tag('td', ($st->rda1_grade === null || $st->rda1_grade === '') ? '-' : round((float)$st->rda1_grade, 2)) .
        html_writer::tag('td', ($st->rda2_grade === null || $st->rda2_grade === '') ? '-' : round((float)$st->rda2_grade, 2)) .
        html_writer::tag('td', ($st->rda3_grade === null || $st->rda3_grade === '') ? '-' : round((float)$st->rda3_grade, 2))
    );
}

echo html_writer::end_tag('table');

echo html_writer::div(
    'Este reporte usa la tabla snapshot del plugin para evitar consultas pesadas en tiempo real.',
    'note'
);

echo html_writer::end_div();
echo html_writer::end_div();
*/

if ($courseid <= 0) {
    echo $OUTPUT->notification('Debe seleccionar un curso.', 'notifyproblem');
    return;
}

$course = $DB->get_record('course', ['id' => $courseid], 'id, fullname', MUST_EXIST);

$nrc = $DB->get_field_sql("
    SELECT MAX(s.nrc)
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

if (!function_exists('local_sega_pdf_render_data_table')) {
    function local_sega_pdf_render_data_table(array $labels, array $values, string $valueheader = 'Total'): string {
        $out = html_writer::start_tag('table', ['class' => 'report-table']);
        $out .= html_writer::tag('tr',
            html_writer::tag('th', 'Etiqueta') .
            html_writer::tag('th', $valueheader)
        );

        $count = min(count($labels), count($values));
        for ($i = 0; $i < $count; $i++) {
            $out .= html_writer::tag('tr',
                html_writer::tag('td', s((string)$labels[$i])) .
                html_writer::tag('td', s((string)$values[$i]))
            );
        }

        $out .= html_writer::end_tag('table');
        return $out;
    }
}

/* =========================================================
 * Datos base
 * ========================================================= */
$summary = $DB->get_record_sql("
    SELECT
        COUNT(1) AS total,
        SUM(CASE WHEN s.status = 'red' THEN 1 ELSE 0 END) AS redtotal,
        SUM(CASE WHEN s.status = 'yellow' THEN 1 ELSE 0 END) AS yellowtotal,
        SUM(CASE WHEN s.status = 'green' THEN 1 ELSE 0 END) AS greentotal
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$rows = $DB->get_records_sql("
    SELECT s.status, COUNT(1) AS total
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
  GROUP BY s.status
", ['courseid' => $courseid]);

$labels_alerts = ['ROJOS', 'NARANJAS', 'VERDES'];
$values_alerts = [0, 0, 0];

foreach ($rows as $r) {
    if ($r->status === 'red') {
        $values_alerts[0] = (int)$r->total;
    }
    if ($r->status === 'yellow') {
        $values_alerts[1] = (int)$r->total;
    }
    if ($r->status === 'green') {
        $values_alerts[2] = (int)$r->total;
    }
}

$agg = $DB->get_record_sql("
    SELECT
        SUM(CASE WHEN (s.lastaccess IS NULL OR s.lastaccess = 0) THEN 1 ELSE 0 END) AS nunca,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 1 AND 5) THEN 1 ELSE 0 END) AS d1_5,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive BETWEEN 6 AND 15) THEN 1 ELSE 0 END) AS d6_15,
        SUM(CASE WHEN (s.lastaccess > 0 AND s.days_inactive > 15) THEN 1 ELSE 0 END) AS d16
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$labels_inact = ['Nunca ingresaron', '1-5 días', '6-15 días', '>15 días'];
$values_inact = [
    (int)($agg->nunca ?? 0),
    (int)($agg->d1_5 ?? 0),
    (int)($agg->d6_15 ?? 0),
    (int)($agg->d16 ?? 0),
];

$rdaavg = $DB->get_record_sql("
    SELECT
        AVG(CASE WHEN s.rda1_grade IS NOT NULL THEN s.rda1_grade END) AS rda1avg,
        AVG(CASE WHEN s.rda2_grade IS NOT NULL THEN s.rda2_grade END) AS rda2avg,
        AVG(CASE WHEN s.rda3_grade IS NOT NULL THEN s.rda3_grade END) AS rda3avg
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$labels_rdaavg = ['RDA 1', 'RDA 2', 'RDA 3'];
$values_rdaavg = [
    round((float)($rdaavg->rda1avg ?? 0), 2),
    round((float)($rdaavg->rda2avg ?? 0), 2),
    round((float)($rdaavg->rda3avg ?? 0), 2),
];

$labels_rdadist = [];
$values_rdadist = [];
$colors_rdadist = [];

foreach (['rda1_grade' => 'RDA 1', 'rda2_grade' => 'RDA 2', 'rda3_grade' => 'RDA 3'] as $field => $rdatitle) {
    $dist = $DB->get_records_sql("
        SELECT
            CASE
                WHEN s.$field IS NULL THEN 'Sin nota'
                WHEN s.$field <= 29.99 THEN '0-29'
                WHEN s.$field <= 39.99 THEN '30-39'
                WHEN s.$field <= 50 THEN '40-50'
                ELSE '>50'
            END AS rango,
            COUNT(1) AS total
          FROM {local_sega2_snapshot} s
         WHERE s.courseid = :courseid
      GROUP BY rango
      ORDER BY total DESC
    ", ['courseid' => $courseid]);

    foreach ($dist as $r) {
        $labels_rdadist[] = $rdatitle . ' - ' . $r->rango;
        $values_rdadist[] = (int)$r->total;

        switch ($r->rango) {
            case 'Sin nota':
                $colors_rdadist[] = '#6c757d';
                break;
            case '0-29':
            case '>50':
                $colors_rdadist[] = '#dc3545';
                break;
            case '30-39':
                $colors_rdadist[] = '#ffc107';
                break;
            default:
                $colors_rdadist[] = '#198754';
        }
    }
}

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
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$labels_acts = ['Hechas', 'Pendientes'];
$values_acts = [
    (int)($acts->done_total ?? 0),
    (int)($acts->pending_total ?? 0),
];

$progress = $DB->get_record_sql("
    SELECT AVG(s.student_progress_pct) AS avgpct
      FROM {local_sega2_snapshot} s
     WHERE s.courseid = :courseid
", ['courseid' => $courseid]);

$labels_progress = ['Avance promedio'];
$values_progress = [round((float)($progress->avgpct ?? 0), 2)];

/* =========================================================
 * Encabezado + resumen
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Curso', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::tag('p', '<strong>Nombre:</strong> ' . s($course->fullname));
echo html_writer::tag('p', '<strong>NRC:</strong> ' . s($nrc ?: '-'));
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('section-box');
echo html_writer::div('Resumen general', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::start_div('summary-grid');

$cards = [
    ['Estudiantes', (int)($summary->total ?? 0)],
    ['Alerta roja', (int)($summary->redtotal ?? 0)],
    ['Alerta amarilla', (int)($summary->yellowtotal ?? 0)],
    ['Alerta verde', (int)($summary->greentotal ?? 0)],
];

foreach ($cards as $card) {
    echo html_writer::div(
        html_writer::div(s($card[0]), 'k') .
        html_writer::div((string)$card[1], 'v'),
        'summary-card'
    );
}

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 1
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 1: Distribución de alertas', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Distribución de alertas (curso)',
    $labels_alerts,
    $values_alerts,
    'bar',
    ['#dc3545', '#ffc107', '#198754']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_alerts, $values_alerts);

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 2
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 2: Inactividad por rangos', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Inactividad por rangos (curso)',
    $labels_inact,
    $values_inact,
    'bar',
    ['#dc3545', '#198754', '#ffc107', '#dc3545']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_inact, $values_inact);

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 3
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 3: Promedio por RDA', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Promedio por RDA (curso)',
    $labels_rdaavg,
    $values_rdaavg,
    'bar',
    ['#0d6efd', '#6f42c1', '#198754']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_rdaavg, $values_rdaavg, 'Promedio');

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 4
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 4: Notas registradas por RDA', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Notas registradas por RDA en el curso',
    $labels_rdadist,
    $values_rdadist,
    'bar',
    $colors_rdadist
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_rdadist, $values_rdadist);

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 5
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 5: Actividades calificadas del curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Actividades calificadas del curso (hechas vs pendientes)',
    $labels_acts,
    $values_acts,
    'bar',
    ['#198754', '#6c757d']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_acts, $values_acts);

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 6
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 6: Avance promedio del curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Avance promedio del curso (%)',
    $labels_progress,
    $values_progress,
    'bar',
    ['#0d6efd']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_progress, $values_progress, 'Porcentaje');

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Tabla final
 * ========================================================= */
$students = $DB->get_records_sql("
    SELECT s.userid,
           u.firstname,
           u.lastname,
           s.status,
           s.days_inactive,
           s.student_progress_pct,
           s.rda1_grade,
           s.rda2_grade,
           s.rda3_grade
      FROM {local_sega2_snapshot} s
      JOIN {user} u ON u.id = s.userid
     WHERE s.courseid = :courseid
  ORDER BY u.lastname ASC, u.firstname ASC
", ['courseid' => $courseid]);

echo html_writer::start_div('section-box');
echo html_writer::div('Tabla resumen del curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_tag('table', ['class' => 'report-table']);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Estudiante') .
    html_writer::tag('th', 'Estado') .
    html_writer::tag('th', 'Inactividad') .
    html_writer::tag('th', 'Progreso') .
    html_writer::tag('th', 'RDA 1') .
    html_writer::tag('th', 'RDA 2') .
    html_writer::tag('th', 'RDA 3')
);

foreach ($students as $st) {
    $fullname = trim($st->lastname . ' ' . $st->firstname);

    $badge = html_writer::tag(
        'span',
        local_sega_pdf_status_label((string)$st->status),
        ['class' => 'badge ' . local_sega_pdf_status_class((string)$st->status)]
    );

    echo html_writer::tag('tr',
        html_writer::tag('td', s($fullname)) .
        html_writer::tag('td', $badge) .
        html_writer::tag('td', (string)($st->days_inactive ?? '-')) .
        html_writer::tag('td', round((float)($st->student_progress_pct ?? 0), 2) . '%') .
        html_writer::tag('td', ($st->rda1_grade === null || $st->rda1_grade === '') ? '-' : round((float)$st->rda1_grade, 2)) .
        html_writer::tag('td', ($st->rda2_grade === null || $st->rda2_grade === '') ? '-' : round((float)$st->rda2_grade, 2)) .
        html_writer::tag('td', ($st->rda3_grade === null || $st->rda3_grade === '') ? '-' : round((float)$st->rda3_grade, 2))
    );
}

echo html_writer::end_tag('table');

echo html_writer::div(
    'Este reporte usa la tabla snapshot del plugin para evitar consultas pesadas en tiempo real.',
    'note'
);

echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Firmas
 * ========================================================= */
echo html_writer::start_div('signature-section');

echo html_writer::start_div('signature-box');
echo html_writer::div('', 'signature-line');
echo html_writer::div('Firma del Mentor', 'signature-label');
echo html_writer::div(s(fullname($USER)), 'signature-name');
echo html_writer::end_div();

echo html_writer::start_div('signature-box');
echo html_writer::div('', 'signature-line');
echo html_writer::div('Firma del receptor', 'signature-label');
echo html_writer::div('______________________________', 'signature-name');
echo html_writer::end_div();

echo html_writer::end_div();