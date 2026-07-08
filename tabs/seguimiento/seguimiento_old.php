<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $OUTPUT, $PAGE;

$context = context_system::instance();

$action  = optional_param('action', '', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

if ($action === 'run') {

    require_capability('local/seguimientoacademico_v2:manage', $context);
    require_sesskey();

    if (!$confirm) {
        $yesurl = new moodle_url($PAGE->url, [
            'tab'     => 'seguimiento',
            'action'  => 'run',
            'confirm' => 1,
            'sesskey' => sesskey()
        ]);
        $nourl = new moodle_url($PAGE->url, ['tab' => 'seguimiento']);

        echo $OUTPUT->confirm(
            get_string('confirmrun', 'local_seguimientoacademico_v2'),
            $yesurl,
            $nourl
        );
        return;
    }

    @set_time_limit(0);
    @ignore_user_abort(true);
    if (function_exists('session_write_close')) {
        @session_write_close();
    }

    echo $OUTPUT->notification(
        get_string('processing', 'local_seguimientoacademico_v2'),
        'notifyinfo'
    );

    echo html_writer::tag(
        'div',
        html_writer::tag('div', '', [
            'class' => 'spinner-border',
            'role'  => 'status',
            'aria-label' => get_string('loading', 'local_seguimientoacademico_v2')
        ]) .
        html_writer::tag('span', ' ' . get_string('executingsnapshot', 'local_seguimientoacademico_v2'), ['class' => 'ms-2']),
        ['class' => 'd-flex align-items-center mb-3']
    );

    echo html_writer::empty_tag('hr');
    @ob_flush();
    @flush();

    try {
        \local_seguimientoacademico_v2\service\loader::run_snapshot();

        echo $OUTPUT->notification(
            get_string('runok', 'local_seguimientoacademico_v2'),
            'notifysuccess'
        );

        echo $OUTPUT->single_button(
            new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'seguimiento']),
            get_string('viewupdatedtable', 'local_seguimientoacademico_v2'),
            'get'
        );

    } catch (\Throwable $e) {
        echo $OUTPUT->notification(
            get_string('runfail', 'local_seguimientoacademico_v2', $e->getMessage()),
            'notifyproblem'
        );
    }

    return;
}

$status  = optional_param('status', '', PARAM_ALPHA);
$page    = max(0, optional_param('page', 0, PARAM_INT));
$perpage = (int) optional_param('perpage', 100, PARAM_INT);
if ($perpage <= 0) {
    $perpage = 100;
}
if ($perpage > 500) {
    $perpage = 500;
}

echo html_writer::start_tag('div', [
    'class' => 'mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2'
]);

echo html_writer::start_tag('div', ['class' => 'd-flex flex-wrap gap-2']);

echo html_writer::tag('a', get_string('viewonlyred', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, ['tab' => 'seguimiento', 'status' => 'red', 'page' => 0]),
    'class' => 'btn btn-danger'
]);
echo html_writer::tag('a', get_string('viewonlyyellow', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, ['tab' => 'seguimiento', 'status' => 'yellow', 'page' => 0]),
    'class' => 'btn btn-warning'
]);
echo html_writer::tag('a', get_string('viewonlygreen', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, ['tab' => 'seguimiento', 'status' => 'green', 'page' => 0]),
    'class' => 'btn btn-success'
]);
echo html_writer::tag('a', get_string('viewall', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, ['tab' => 'seguimiento', 'page' => 0]),
    'class' => 'btn btn-secondary'
]);

echo html_writer::end_tag('div');

if (has_capability('local/seguimientoacademico_v2:manage', $context)) {
    echo $OUTPUT->single_button(
        new moodle_url($PAGE->url, [
            'tab'     => 'seguimiento',
            'action'  => 'run',
            'sesskey' => sesskey()
        ]),
        get_string('cargardatos', 'local_seguimientoacademico_v2'),
        'post',
        ['class' => 'ms-auto btn btn-primary']
    );
}

echo html_writer::end_tag('div');

$where  = "1=1";
$params = [];

if ($status !== '') {
    $where .= " AND s.status = :status";
    $params['status'] = $status;
}

$countsql = "SELECT COUNT(1)
               FROM {local_sega2_snapshot} s
              WHERE $where";
$total = (int)$DB->count_records_sql($countsql, $params);

$offset = $page * $perpage;

$sql = "SELECT s.id,
               s.courseid,
               s.userid,
               s.nrc,
               s.course_visible,
               s.categoryname,
               s.cedula,
               s.bannerid,
               s.lastaccess,
               s.days_inactive,
               s.course_total_activities,
               s.student_done_activities,
               s.student_progress_pct,
               s.exceeds_max_grade,
               s.rda1_grade,
               s.rda1_activities,
               s.rda2_grade,
               s.rda2_activities,
               s.rda3_grade,
               s.rda3_activities,
               s.status,
               s.timecalculated
          FROM {local_sega2_snapshot} s
         WHERE $where
      ORDER BY s.status DESC, s.categoryname ASC, s.nrc ASC, s.courseid ASC, s.userid ASC";

$rows = $DB->get_records_sql($sql, $params, $offset, $perpage);

$summary = get_string('records_page_info', 'local_seguimientoacademico_v2', [
    'total' => $total,
    'page'  => ($page + 1)
]);
echo html_writer::tag('div', $summary, ['class' => 'mb-2 text-muted']);

$baseurl = new moodle_url($PAGE->url, ['tab' => 'seguimiento']);
if ($status !== '') {
    $baseurl->param('status', $status);
}
$baseurl->param('perpage', $perpage);

echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);

echo html_writer::start_tag('div', ['class' => 'table-responsive']);
echo html_writer::start_tag('table', ['class' => 'table table-sm table-striped']);
echo html_writer::tag('tr',
    html_writer::tag('th', get_string('category')) .
    html_writer::tag('th', get_string('nrc', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('course')) .
    html_writer::tag('th', get_string('student', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('cedula', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('bannerid', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('inactivedays', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('courseactivities', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('completedactivities', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('progresspct', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('exceeds50', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda1', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda1activities', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda2', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda2activities', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda3', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('rda3activities', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('status', 'local_seguimientoacademico_v2')) .
    html_writer::tag('th', get_string('updated', 'local_seguimientoacademico_v2')),
    ['style' => 'font-weight:600;']
);

if (!$rows) {
    echo html_writer::tag('tr',
        html_writer::tag('td', get_string('noresultsfilters', 'local_seguimientoacademico_v2'), [
            'colspan' => 19,
            'class' => 'text-muted'
        ])
    );
} else {

    $courseids = [];
    $userids = [];
    foreach ($rows as $r) {
        $courseids[(int)$r->courseid] = (int)$r->courseid;
        $userids[(int)$r->userid] = (int)$r->userid;
    }

    $coursenames = [];
    if ($courseids) {
        list($in, $p) = $DB->get_in_or_equal(array_values($courseids), SQL_PARAMS_NAMED);
        $crs = $DB->get_records_sql("SELECT id, fullname FROM {course} WHERE id $in", $p);
        foreach ($crs as $c) {
            $coursenames[(int)$c->id] = $c->fullname;
        }
    }

    $usernames = [];
    if ($userids) {
        list($in, $p) = $DB->get_in_or_equal(array_values($userids), SQL_PARAMS_NAMED);
        $us = $DB->get_records_sql("SELECT id, firstname, lastname FROM {user} WHERE id $in", $p);
        foreach ($us as $u) {
            $usernames[(int)$u->id] = trim($u->lastname . ' ' . $u->firstname);
        }
    }

    foreach ($rows as $r) {
        $course  = $coursenames[(int)$r->courseid] ?? (get_string('course', 'local_seguimientoacademico_v2') . ' #' . (int)$r->courseid);
        $student = $usernames[(int)$r->userid] ?? (get_string('user', 'local_seguimientoacademico_v2') . ' #' . (int)$r->userid);

        $inactiveText = '';
        $inactiveClass = '';
        if (empty($r->lastaccess) || (int)$r->lastaccess === 0) {
            $inactiveText = get_string('notentered', 'local_seguimientoacademico_v2');
            $inactiveClass = 'table-danger';
        } else {
            $inactiveText = (int)$r->days_inactive;
        }

        $done = (int)$r->student_done_activities;
        $totalacts = (int)$r->course_total_activities;
        $doneClass = '';

        if ($totalacts > 0) {
            $ratio = $done / $totalacts;
            if ($ratio <= 0.2) {
                $doneClass = 'table-danger';
            } else if ($ratio < 1.0) {
                $doneClass = 'table-warning';
            } else {
                $doneClass = 'table-success';
            }
        } else {
            $doneClass = 'table-warning';
        }

        $rda1Class = '';
        $rda1Text = '-';
        if ($r->rda1_grade !== null && $r->rda1_grade !== '') {
            $g = (float)$r->rda1_grade;
            $rda1Text = $g;

            if ($g <= 29.99) {
                $rda1Class = 'table-danger';
            } else if ($g >= 30.0 && $g <= 39.99) {
                $rda1Class = 'table-warning';
            } else if ($g >= 40.0 && $g <= 50.0) {
                $rda1Class = 'table-success';
            } else if ($g > 50.0) {
                $rda1Class = 'table-danger';
            }
        }

        $rda2Class = '';
        $rda2Text = '-';
        if ($r->rda2_grade !== null && $r->rda2_grade !== '') {
            $g = (float)$r->rda2_grade;
            $rda2Text = $g;

            if ($g <= 29.99) {
                $rda2Class = 'table-danger';
            } else if ($g >= 30.0 && $g <= 39.99) {
                $rda2Class = 'table-warning';
            } else if ($g >= 40.0 && $g <= 50.0) {
                $rda2Class = 'table-success';
            } else if ($g > 50.0) {
                $rda2Class = 'table-danger';
            }
        }

        $rda3Class = '';
        $rda3Text = '-';
        if ($r->rda3_grade !== null && $r->rda3_grade !== '') {
            $g = (float)$r->rda3_grade;
            $rda3Text = $g;

            if ($g <= 29.99) {
                $rda3Class = 'table-danger';
            } else if ($g >= 30.0 && $g <= 39.99) {
                $rda3Class = 'table-warning';
            } else if ($g >= 40.0 && $g <= 50.0) {
                $rda3Class = 'table-success';
            } else if ($g > 50.0) {
                $rda3Class = 'table-danger';
            }
        }

        $badgeclass = 'badge bg-secondary';
        $label = get_string('noalert', 'local_seguimientoacademico_v2');

        if ($r->status === 'red') {
            $badgeclass = 'badge bg-danger';
            $label = get_string('redalert', 'local_seguimientoacademico_v2');
        } else if ($r->status === 'yellow') {
            $badgeclass = 'badge bg-warning text-dark';
            $label = get_string('yellowalert', 'local_seguimientoacademico_v2');
        } else if ($r->status === 'green') {
            $badgeclass = 'badge bg-success';
            $label = get_string('greenalert', 'local_seguimientoacademico_v2');
        }

        $badge = html_writer::tag('span', $label, ['class' => $badgeclass]);

        echo html_writer::tag('tr',
            html_writer::tag('td', s($r->categoryname ?? '-')) .
            html_writer::tag('td', s($r->nrc ?? '-')) .
            html_writer::tag('td', s($course)) .
            html_writer::tag('td', s($student)) .
            html_writer::tag('td', s($r->cedula ?? '-')) .
            html_writer::tag('td', s($r->bannerid ?? '-')) .
            html_writer::tag('td', $inactiveText, ['class' => $inactiveClass]) .
            html_writer::tag('td', $totalacts) .
            html_writer::tag('td', $done, ['class' => $doneClass]) .
            html_writer::tag('td', (float)$r->student_progress_pct . '%') .
            html_writer::tag('td', !empty($r->exceeds_max_grade) ? get_string('yes') : get_string('no')) .
            html_writer::tag('td', $rda1Text, ['class' => $rda1Class]) .
            html_writer::tag('td', (int)$r->rda1_activities) .
            html_writer::tag('td', $rda2Text, ['class' => $rda2Class]) .
            html_writer::tag('td', (int)$r->rda2_activities) .
            html_writer::tag('td', $rda3Text, ['class' => $rda3Class]) .
            html_writer::tag('td', (int)$r->rda3_activities) .
            html_writer::tag('td', $badge) .
            html_writer::tag('td', userdate((int)$r->timecalculated))
        );
    }
}

echo html_writer::end_tag('table');
echo html_writer::end_tag('div');

echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);