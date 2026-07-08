<?php
defined('MOODLE_INTERNAL') || die();

require(__DIR__ . '/row_helpers.php');

echo html_writer::start_tag('div', ['class' => 'local-sega-wrap']);

echo html_writer::tag('div', $summary, ['class' => 'local-sega-summary']);

echo html_writer::tag(
    'div',
    $OUTPUT->paging_bar($total, $page, $perpage, $baseurl),
    ['class' => 'local-sega-pager']
);

echo html_writer::start_tag('div', ['class' => 'table-responsive']);
echo html_writer::start_tag('table', ['class' => 'table table-sm local-sega-table']);

$headers = [
    get_string('category'),
    get_string('nrc', 'local_seguimientoacademico_v2'),
    get_string('course'),
    get_string('student', 'local_seguimientoacademico_v2'),
    get_string('cedula', 'local_seguimientoacademico_v2'),
    get_string('bannerid', 'local_seguimientoacademico_v2'),
    get_string('inactivedays', 'local_seguimientoacademico_v2'),
    get_string('courseactivities', 'local_seguimientoacademico_v2'),
    get_string('completedactivities', 'local_seguimientoacademico_v2'),
    get_string('progresspct', 'local_seguimientoacademico_v2'),
    get_string('exceeds50', 'local_seguimientoacademico_v2'),
    get_string('rda1', 'local_seguimientoacademico_v2'),
    get_string('rda2', 'local_seguimientoacademico_v2'),
    get_string('rda3', 'local_seguimientoacademico_v2'),
    get_string('status', 'local_seguimientoacademico_v2'),
    get_string('updated', 'local_seguimientoacademico_v2'),
];

$headerhtml = '';
foreach ($headers as $header) {
    $headerhtml .= html_writer::tag('th', $header);
}

echo html_writer::start_tag('thead');
echo html_writer::tag('tr', $headerhtml);
echo html_writer::end_tag('thead');

echo html_writer::start_tag('tbody');

if (!$rows) {
    echo html_writer::tag(
        'tr',
        html_writer::tag('td', get_string('noresultsfilters', 'local_seguimientoacademico_v2'), [
            'colspan' => 16,
            'class' => 'local-sega-empty'
        ])
    );
} else {
    foreach ($rows as $r) {
        $course = $coursenames[(int)$r->courseid]
            ?? (get_string('course', 'local_seguimientoacademico_v2') . ' #' . (int)$r->courseid);

        $student = $usernames[(int)$r->userid]
            ?? (get_string('user', 'local_seguimientoacademico_v2') . ' #' . (int)$r->userid);

        $inactive = local_seguimientoacademico_v2_get_inactive_display($r);

        $done = (int)$r->student_done_activities;
        $totalacts = (int)$r->course_total_activities;
        $doneClass = local_seguimientoacademico_v2_get_done_class($done, $totalacts);

        $rda1 = local_seguimientoacademico_v2_get_rda_display($r->rda1_grade);
        $rda2 = local_seguimientoacademico_v2_get_rda_display($r->rda2_grade);
        $rda3 = local_seguimientoacademico_v2_get_rda_display($r->rda3_grade);

        $badge = local_seguimientoacademico_v2_get_status_badge((string)$r->status);

        echo html_writer::tag('tr',
            html_writer::tag('td', s($r->categoryname ?? '-')) .
            html_writer::tag('td', s($r->nrc ?? '-')) .
            html_writer::tag('td', s($course)) .
            html_writer::tag('td', s($student)) .
            html_writer::tag('td', s($r->cedula ?? '-')) .
            html_writer::tag('td', s($r->bannerid ?? '-')) .
            html_writer::tag('td', $inactive['text'], ['class' => $inactive['class']]) .
            html_writer::tag('td', $totalacts) .
            html_writer::tag('td', $done, ['class' => $doneClass]) .
            html_writer::tag('td', (float)$r->student_progress_pct . '%') .
            html_writer::tag('td', !empty($r->exceeds_max_grade) ? get_string('yes') : get_string('no')) .
            html_writer::tag('td', $rda1['text'], ['class' => $rda1['class']]) .
            html_writer::tag('td', $rda2['text'], ['class' => $rda2['class']]) .
            html_writer::tag('td', $rda3['text'], ['class' => $rda3['class']]) .
            html_writer::tag('td', $badge) .
            html_writer::tag('td', userdate((int)$r->timecalculated))
        );
    }
}

echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');
echo html_writer::end_tag('div');

echo html_writer::tag(
    'div',
    $OUTPUT->paging_bar($total, $page, $perpage, $baseurl),
    ['class' => 'local-sega-pager']
);

echo html_writer::end_tag('div');