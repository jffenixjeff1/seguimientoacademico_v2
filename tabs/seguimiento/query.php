<?php
defined('MOODLE_INTERNAL') || die();

$where  = "1=1";
$params = [];

if ($status !== '') {
    $where .= " AND s.status = :status";
    $params['status'] = $status;
}

$activeenrolsql = "EXISTS (
    SELECT 1
      FROM {enrol} e
      JOIN {user_enrolments} ue
        ON ue.enrolid = e.id
     WHERE e.courseid = s.courseid
       AND ue.userid = s.userid
       AND e.status = 0
       AND ue.status = 0
)";

$countsql = "SELECT COUNT(1)
               FROM {local_sega2_snapshot} s
               JOIN {course} c
                 ON c.id = s.courseid
                AND c.visible = 1
               JOIN {user} u
                 ON u.id = s.userid
                AND u.deleted = 0
                AND u.suspended = 0
              WHERE $where
                AND $activeenrolsql";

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
               s.rda2_grade,
               s.rda3_grade,
               s.status,
               s.timecalculated,
               c.fullname AS coursefullname,
               u.firstname,
               u.lastname
          FROM {local_sega2_snapshot} s
          JOIN {course} c
            ON c.id = s.courseid
           AND c.visible = 1
          JOIN {user} u
            ON u.id = s.userid
           AND u.deleted = 0
           AND u.suspended = 0
         WHERE $where
           AND $activeenrolsql
      ORDER BY s.status DESC,
               s.categoryname ASC,
               s.nrc ASC,
               s.courseid ASC,
               s.userid ASC";

$rows = $DB->get_records_sql($sql, $params, $offset, $perpage);

$summary = get_string('records_page_info', 'local_seguimientoacademico_v2', [
    'total' => $total,
    'page'  => ($page + 1)
]);

$baseurl = new moodle_url($PAGE->url, ['tab' => 'seguimiento']);
if ($status !== '') {
    $baseurl->param('status', $status);
}
$baseurl->param('perpage', $perpage);

$coursenames = [];
$usernames = [];

if (!empty($rows)) {
    foreach ($rows as $r) {
        $coursenames[(int)$r->courseid] = $r->coursefullname;
        $usernames[(int)$r->userid] = trim($r->lastname . ' ' . $r->firstname);
    }
}