<?php
defined('MOODLE_INTERNAL') || die();

if ($studentid <= 0 || empty($courseids)) {
    echo $OUTPUT->notification('Debe seleccionar estudiante y cursos.', 'notifyproblem');
    return;
}

$student = $DB->get_record('user', ['id' => $studentid], 'id, firstname, lastname', MUST_EXIST);
$studentname = trim($student->lastname . ' ' . $student->firstname);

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

list($in, $paramsin) = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
$params = array_merge(['userid' => $studentid], $paramsin);

$rows = $DB->get_records_sql("
    SELECT s.*, c.fullname
      FROM {local_sega2_snapshot} s
      JOIN {course} c ON c.id = s.courseid
     WHERE s.userid = :userid
       AND s.courseid $in
  ORDER BY c.fullname ASC
", $params);

if (!$rows) {
    echo $OUTPUT->notification('No existe snapshot para este estudiante en los cursos seleccionados.', 'notifyproblem');
    return;
}

/* =========================================================
 * Encabezado estudiante
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Estudiante', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::tag('p', '<strong>Nombre:</strong> ' . s($studentname));
echo html_writer::tag('p', '<strong>Cursos incluidos:</strong> ' . count($courseids));
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Resumen general del estudiante
 * ========================================================= */
$totalcursos = count($rows);
$redtotal = 0;
$yellowtotal = 0;
$greentotal = 0;

foreach ($rows as $r) {
    if ($r->status === 'red') {
        $redtotal++;
    } else if ($r->status === 'yellow') {
        $yellowtotal++;
    } else if ($r->status === 'green') {
        $greentotal++;
    }
}

echo html_writer::start_div('section-box');
echo html_writer::div('Resumen general', 'section-header');
echo html_writer::start_div('section-body');
echo html_writer::start_div('summary-grid');

$cards = [
    ['Cursos seleccionados', $totalcursos],
    ['Alerta roja', $redtotal],
    ['Alerta amarilla', $yellowtotal],
    ['Alerta verde', $greentotal],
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
 * Gráfica 1: Estado por curso
 * ========================================================= */
$labels_status = [];
$values_status = [];
$colors_status = [];

foreach ($rows as $r) {
    $coursename = local_sega_pdf_short_text((string)$r->fullname, 40);
    $labels_status[] = $coursename;

    if ($r->status === 'red') {
        $values_status[] = 3;
        $colors_status[] = '#dc3545';
    } else if ($r->status === 'yellow') {
        $values_status[] = 2;
        $colors_status[] = '#ffc107';
    } else if ($r->status === 'green') {
        $values_status[] = 1;
        $colors_status[] = '#198754';
    } else {
        $values_status[] = 0;
        $colors_status[] = '#6c757d';
    }
}

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 1: Estado por curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Estado de alertas por curso',
    $labels_status,
    $values_status,
    'bar',
    $colors_status
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_status, $values_status, 'Nivel');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 2: Inactividad por curso
 * ========================================================= */
$labels_inact = [];
$values_inact = [];

foreach ($rows as $r) {
    $labels_inact[] = local_sega_pdf_short_text((string)$r->fullname, 40);
    $values_inact[] = ($r->days_inactive === null || $r->days_inactive === '') ? 0 : (int)$r->days_inactive;
}

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 2: Inactividad por curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Días de inactividad por curso',
    $labels_inact,
    $values_inact,
    'bar',
    array_fill(0, count($values_inact), '#dc3545')
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_inact, $values_inact, 'Días');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 3: Progreso por curso
 * ========================================================= */
$labels_progress = [];
$values_progress = [];
$colors_progress = [];

foreach ($rows as $r) {
    $coursename = local_sega_pdf_short_text((string)$r->fullname, 40);
    $done = (int)$r->student_done_activities;
    $total = (int)$r->course_total_activities;
    $pct = ($total > 0) ? round(($done / $total) * 100, 2) : 0.0;

    $labels_progress[] = $coursename;
    $values_progress[] = $pct;

    if ($r->status === 'red') {
        $colors_progress[] = '#dc3545';
    } else if ($r->status === 'yellow') {
        $colors_progress[] = '#ffc107';
    } else if ($r->status === 'green') {
        $colors_progress[] = '#198754';
    } else {
        $colors_progress[] = '#0d6efd';
    }
}

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 3: Progreso por curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Avance (%) por curso',
    $labels_progress,
    $values_progress,
    'bar',
    $colors_progress
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_progress, $values_progress, 'Porcentaje');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 4: Actividades calificadas por curso
 * ========================================================= */
$labels_acts = [];
$values_acts = [];
$colors_acts = [];

foreach ($rows as $r) {
    $coursename = local_sega_pdf_short_text((string)$r->fullname, 28);

    $done = (int)$r->student_done_activities;
    $total = (int)$r->course_total_activities;
    $pending = max(0, $total - $done);

    $labels_acts[] = $coursename . ' - Hechas';
    $values_acts[] = $done;
    $colors_acts[] = '#198754';

    $labels_acts[] = $coursename . ' - Pendientes';
    $values_acts[] = $pending;
    $colors_acts[] = '#6c757d';
}

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 4: Actividades calificadas por curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Actividades calificadas por curso (hechas vs pendientes)',
    $labels_acts,
    $values_acts,
    'bar',
    $colors_acts
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_acts, $values_acts, 'Total');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 5: RDA por curso
 * ========================================================= */
$labels_rda = [];
$values_rda = [];
$colors_rda = [];

foreach ($rows as $r) {
    $coursename = local_sega_pdf_short_text((string)$r->fullname, 22);

    $labels_rda[] = $coursename . ' - RDA 1';
    $values_rda[] = ($r->rda1_grade === null || $r->rda1_grade === '') ? 0 : round((float)$r->rda1_grade, 2);
    $colors_rda[] = '#0d6efd';

    $labels_rda[] = $coursename . ' - RDA 2';
    $values_rda[] = ($r->rda2_grade === null || $r->rda2_grade === '') ? 0 : round((float)$r->rda2_grade, 2);
    $colors_rda[] = '#dc3545';

    $labels_rda[] = $coursename . ' - RDA 3';
    $values_rda[] = ($r->rda3_grade === null || $r->rda3_grade === '') ? 0 : round((float)$r->rda3_grade, 2);
    $colors_rda[] = '#198754';
}

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 5: RDA por curso', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'RDA por curso',
    $labels_rda,
    $values_rda,
    'bar',
    $colors_rda
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_rda, $values_rda, 'Nota');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Gráfica 6: Promedio de RDA del estudiante
 * ========================================================= */
$rda1sum = 0.0;
$rda2sum = 0.0;
$rda3sum = 0.0;
$rda1count = 0;
$rda2count = 0;
$rda3count = 0;

foreach ($rows as $r) {
    if ($r->rda1_grade !== null && $r->rda1_grade !== '') {
        $rda1sum += (float)$r->rda1_grade;
        $rda1count++;
    }
    if ($r->rda2_grade !== null && $r->rda2_grade !== '') {
        $rda2sum += (float)$r->rda2_grade;
        $rda2count++;
    }
    if ($r->rda3_grade !== null && $r->rda3_grade !== '') {
        $rda3sum += (float)$r->rda3_grade;
        $rda3count++;
    }
}

$labels_rdaavg = ['RDA 1', 'RDA 2', 'RDA 3'];
$values_rdaavg = [
    $rda1count > 0 ? round($rda1sum / $rda1count, 2) : 0,
    $rda2count > 0 ? round($rda2sum / $rda2count, 2) : 0,
    $rda3count > 0 ? round($rda3sum / $rda3count, 2) : 0,
];

echo html_writer::start_div('section-box');
echo html_writer::div('Gráfica 6: Promedio de RDA del estudiante', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_div('report-chart-wrap');
echo seguimientoacademico_v2_render_chart(
    'Promedio de RDA del estudiante',
    $labels_rdaavg,
    $values_rdaavg,
    'bar',
    ['#0d6efd', '#dc3545', '#198754']
);
echo html_writer::end_div();

echo local_sega_pdf_render_data_table($labels_rdaavg, $values_rdaavg, 'Promedio');
echo html_writer::end_div();
echo html_writer::end_div();

/* =========================================================
 * Tabla final del estudiante
 * ========================================================= */
echo html_writer::start_div('section-box');
echo html_writer::div('Tabla resumen del estudiante', 'section-header');
echo html_writer::start_div('section-body');

echo html_writer::start_tag('table', ['class' => 'report-table']);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Curso') .
    html_writer::tag('th', 'NRC') .
    html_writer::tag('th', 'Estado') .
    html_writer::tag('th', 'Inactividad') .
    html_writer::tag('th', 'Progreso') .
    html_writer::tag('th', 'RDA 1') .
    html_writer::tag('th', 'RDA 2') .
    html_writer::tag('th', 'RDA 3')
);

foreach ($rows as $r) {
    $badge = html_writer::tag(
        'span',
        local_sega_pdf_status_label((string)$r->status),
        ['class' => 'badge ' . local_sega_pdf_status_class((string)$r->status)]
    );

    echo html_writer::tag('tr',
        html_writer::tag('td', s($r->fullname)) .
        html_writer::tag('td', s($r->nrc ?? '-')) .
        html_writer::tag('td', $badge) .
        html_writer::tag('td', (string)($r->days_inactive ?? '-')) .
        html_writer::tag('td', round((float)($r->student_progress_pct ?? 0), 2) . '%') .
        html_writer::tag('td', ($r->rda1_grade === null || $r->rda1_grade === '') ? '-' : round((float)$r->rda1_grade, 2)) .
        html_writer::tag('td', ($r->rda2_grade === null || $r->rda2_grade === '') ? '-' : round((float)$r->rda2_grade, 2)) .
        html_writer::tag('td', ($r->rda3_grade === null || $r->rda3_grade === '') ? '-' : round((float)$r->rda3_grade, 2))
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