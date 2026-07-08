<?php
namespace local_seguimientoacademico_v2\local;
/** funciona pero es esta todo mesclado  */
defined('MOODLE_INTERNAL') || die();

class snapshot_builder {

    private const USER_CHUNK = 300;

    public static function build_weekly(): void {
        global $DB;

        $batchsize = (int) get_config('local_seguimientoacademico_v2', 'batchsize');
        if ($batchsize <= 0) {
            $batchsize = 50;
        }

        $maxgrade = (int) get_config('local_seguimientoacademico_v2', 'maxgrade');
        if ($maxgrade <= 0) {
            $maxgrade = 50;
        }

        $inactive_days = (int) get_config('local_seguimientoacademico_v2', 'inactive_days');
        if ($inactive_days <= 0) {
            $inactive_days = 7;
        }

        $now = time();

        $courses = $DB->get_recordset_select('course', 'id > 1 AND visible = 1', [], 'id ASC', 'id');
        $coursebuffer = [];

        foreach ($courses as $c) {
            $coursebuffer[] = (int)$c->id;

            if (count($coursebuffer) >= $batchsize) {
                self::process_course_batch($coursebuffer, $now, $maxgrade, $inactive_days);
                $coursebuffer = [];
            }
        }
        $courses->close();

        if (!empty($coursebuffer)) {
            self::process_course_batch($coursebuffer, $now, $maxgrade, $inactive_days);
        }
    }

    private static function process_course_batch(array $courseids, int $now, int $maxgrade, int $inactive_days): void {
        foreach ($courseids as $courseid) {
            self::process_single_course($courseid, $now, $maxgrade, $inactive_days);
        }
    }

    private static function process_single_course(int $courseid, int $now, int $maxgrade, int $inactive_days): void {
        global $DB;

        $courseinfo = self::get_course_info($courseid);
        if (!$courseinfo) {
            return;
        }

        $course_total_activities = self::count_course_activities($courseid);

        $userids = self::get_enrolled_userids_fast($courseid);
        if (empty($userids)) {
            return;
        }

        $existmap = self::get_existing_snapshot_map($courseid);
        $userchunks = array_chunk($userids, self::USER_CHUNK);

        foreach ($userchunks as $chunk) {

            $usermap       = self::get_user_identity_map($chunk);
            $lastaccessmap = self::get_lastaccess_map($courseid, $chunk);
            $grademap      = self::get_course_total_grade_map($courseid, $chunk);
            $donemap       = self::get_done_activities_map_completion($courseid, $chunk);
            $rdamap        = self::get_rda_grade_map((string)$courseinfo->nrc, $chunk, $usermap);

            foreach ($chunk as $userid) {

                $lastaccess = $lastaccessmap[$userid] ?? null;

                $hasaccess = !empty($lastaccess);

                $daysinactive = $hasaccess
                    ? (int) floor(($now - (int)$lastaccess) / 86400)
                    : 0;

                $finalgrade = $grademap[$userid] ?? null;
                $exceeds = (!is_null($finalgrade) && (float)$finalgrade > (float)$maxgrade) ? 1 : 0;

                $studentdone = (int)($donemap[$userid] ?? 0);

                $pct = 0.0;
                if ($course_total_activities > 0) {
                    $pct = round(($studentdone / $course_total_activities) * 100, 2);
                }

                $status = self::calc_status(
                    $hasaccess,
                    $daysinactive,
                    $inactive_days,
                    $finalgrade,
                    $maxgrade,
                    $course_total_activities,
                    $studentdone
                );

                $cedula   = $usermap[$userid]['cedula'] ?? null;
                $bannerid = $usermap[$userid]['bannerid'] ?? null;

                $rda1grade = $rdamap[$userid]['rda1_grade'] ?? null;
                $rda2grade = $rdamap[$userid]['rda2_grade'] ?? null;
                $rda3grade = $rdamap[$userid]['rda3_grade'] ?? null;

                $rec = (object)[
                    'courseid' => $courseid,
                    'userid'   => $userid,

                    'course_visible' => (int)$courseinfo->visible,
                    'categoryid'     => (int)$courseinfo->categoryid,
                    'categoryname'   => $courseinfo->categoryname,
                    'nrc'            => $courseinfo->nrc,

                    'cedula'   => $cedula,
                    'bannerid' => $bannerid,

                    'lastaccess'              => $lastaccess,
                    'days_inactive'           => $daysinactive,
                    'course_total_activities' => $course_total_activities,
                    'student_done_activities' => $studentdone,
                    'student_progress_pct'    => $pct,
                    'course_total_grade'      => $finalgrade,
                    'exceeds_max_grade'       => $exceeds,

                    'rda1_grade'       => $rda1grade,
                    'rda1_activities'  => 0,
                    'rda2_grade'       => $rda2grade,
                    'rda2_activities'  => 0,
                    'rda3_grade'       => $rda3grade,
                    'rda3_activities'  => 0,

                    'status'           => $status,
                    'timecalculated'   => $now,
                ];

                if (isset($existmap[$userid])) {
                    $rec->id = $existmap[$userid];
                    $DB->update_record('local_sega2_snapshot', $rec);
                } else {
                    $newid = $DB->insert_record('local_sega2_snapshot', $rec);
                    $existmap[$userid] = (int)$newid;
                }
            }
        }
    }

    private static function get_course_info(int $courseid) {
        global $DB;

        $course = $DB->get_record('course', ['id' => $courseid], 'id, visible, category', IGNORE_MISSING);
        if (!$course) {
            return null;
        }

        $catname = $DB->get_field('course_categories', 'name', ['id' => $course->category]);

        $sql = "SELECT d.value
                  FROM {customfield_data} d
                  JOIN {customfield_field} f ON f.id = d.fieldid
                 WHERE d.instanceid = :courseid
                   AND f.shortname = 'nrc'
                 LIMIT 1";
        $nrc = $DB->get_field_sql($sql, ['courseid' => $courseid]);

        return (object)[
            'visible'      => (int)$course->visible,
            'categoryid'   => (int)$course->category,
            'categoryname' => $catname ? (string)$catname : null,
            'nrc'          => $nrc ? trim((string)$nrc) : null,
        ];
    }

    private static function get_user_identity_map(array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        static $bannerfieldid = null;
        if ($bannerfieldid === null) {
            $bannerfieldid = (int)$DB->get_field('user_info_field', 'id', ['shortname' => 'bannerid']);
            if ($bannerfieldid <= 0) {
                $bannerfieldid = 0;
            }
        }

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        $map = [];
        foreach ($userids as $uid) {
            $map[(int)$uid] = ['cedula' => null, 'bannerid' => null];
        }

        $sql1 = "SELECT id, idnumber
                   FROM {user}
                  WHERE id $in";
        $rows1 = $DB->get_records_sql($sql1, $params);
        foreach ($rows1 as $r) {
            $map[(int)$r->id]['cedula'] = ($r->idnumber !== '' && $r->idnumber !== null) ? trim((string)$r->idnumber) : null;
        }

        if ($bannerfieldid > 0) {
            $params2 = $params;
            $params2['fieldid'] = $bannerfieldid;

            $sql2 = "SELECT userid, data
                       FROM {user_info_data}
                      WHERE fieldid = :fieldid
                        AND userid $in";
            $rows2 = $DB->get_records_sql($sql2, $params2);
            foreach ($rows2 as $r) {
                $map[(int)$r->userid]['bannerid'] = ($r->data !== '' && $r->data !== null) ? trim((string)$r->data) : null;
            }
        }

        return $map;
    }

    private static function get_existing_snapshot_map(int $courseid): array {
        global $DB;

        $sql = "SELECT userid, id
                  FROM {local_sega2_snapshot}
                 WHERE courseid = :courseid";
        $rows = $DB->get_records_sql($sql, ['courseid' => $courseid]);

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->userid] = (int)$r->id;
        }
        return $map;
    }

    private static function count_course_activities(int $courseid): int {
        global $DB;

        $sql = "SELECT COUNT(1)
                  FROM {course_modules} cm
                 WHERE cm.course = :courseid
                   AND cm.deletioninprogress = 0
                   AND cm.visible = 1";
        return (int)$DB->count_records_sql($sql, ['courseid' => $courseid]);
    }

    private static function get_enrolled_userids_fast(int $courseid): array {
        global $DB;

        $sql = "SELECT DISTINCT u.id
                  FROM {user} u
                  JOIN {user_enrolments} ue ON ue.userid = u.id AND ue.status = 0
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = :courseid AND e.status = 0
                 WHERE u.deleted = 0
                   AND u.suspended = 0";

        $rows = $DB->get_records_sql($sql, ['courseid' => $courseid]);
        $ids = [];
        foreach ($rows as $r) {
            $ids[] = (int)$r->id;
        }
        return $ids;
    }

    private static function get_lastaccess_map(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;

        $sql = "SELECT userid, timeaccess
                  FROM {user_lastaccess}
                 WHERE courseid = :courseid
                   AND userid $in";
        $rows = $DB->get_records_sql($sql, $params);

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->userid] = (int)$r->timeaccess;
        }
        return $map;
    }

    private static function get_course_total_grade_map(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;

        $sql = "SELECT gg.userid, gg.finalgrade
                  FROM {grade_items} gi
                  JOIN {grade_grades} gg ON gg.itemid = gi.id
                 WHERE gi.courseid = :courseid
                   AND gi.itemtype = 'course'
                   AND gg.userid $in";
        $rows = $DB->get_records_sql($sql, $params);

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->userid] = is_null($r->finalgrade) ? null : (float)$r->finalgrade;
        }
        return $map;
    }

    private static function get_done_activities_map_completion(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        $map = array_fill_keys($userids, 0);

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;

        $sql = "SELECT cmc.userid, COUNT(1) AS donecount
                  FROM {course_modules} cm
                  JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id
                 WHERE cm.course = :courseid
                   AND cm.deletioninprogress = 0
                   AND cm.visible = 1
                   AND cmc.userid $in
                   AND cmc.completionstate IN (1,2)
              GROUP BY cmc.userid";
        $rows = $DB->get_records_sql($sql, $params);

        foreach ($rows as $r) {
            $map[(int)$r->userid] = (int)$r->donecount;
        }

        return $map;
    }

    private static function get_rda_grade_map(string $nrc, array $userids, array $usermap): array {
        global $DB;

        $map = [];
        foreach ($userids as $userid) {
            $map[(int)$userid] = [
                'rda1_grade' => null,
                'rda2_grade' => null,
                'rda3_grade' => null,
            ];
        }

        $nrc = trim($nrc);
        if ($nrc === '' || empty($userids)) {
            return $map;
        }

        $cedulas = [];
        $bannerids = [];

        foreach ($userids as $userid) {
            $cedula = trim((string)($usermap[$userid]['cedula'] ?? ''));
            $bannerid = trim((string)($usermap[$userid]['bannerid'] ?? ''));

            if ($cedula !== '') {
                $cedulas[$cedula] = $cedula;
            }
            if ($bannerid !== '') {
                $bannerids[$bannerid] = $bannerid;
            }
        }

        if (empty($cedulas) && empty($bannerids)) {
            return $map;
        }

        $params = ['nrc' => $nrc];
        $whereparts = [];

        if (!empty($cedulas)) {
            list($inced, $pced) = $DB->get_in_or_equal(array_values($cedulas), SQL_PARAMS_NAMED, 'ced');
            $whereparts[] = "m.cedula $inced";
            $params = array_merge($params, $pced);
        }

        if (!empty($bannerids)) {
            list($inban, $pban) = $DB->get_in_or_equal(array_values($bannerids), SQL_PARAMS_NAMED, 'ban');
            $whereparts[] = "m.bannerid $inban";
            $params = array_merge($params, $pban);
        }

        if (empty($whereparts)) {
            return $map;
        }

        $whereidentity = '(' . implode(' OR ', $whereparts) . ')';

        $sql = "SELECT m.id,
                       m.cedula,
                       m.bannerid,
                       m.rda,
                       m.nota_obtenida,
                       m.timemodified
                  FROM {local_migrarnotaseva} m
                 WHERE m.nrc = :nrc
                   AND $whereidentity
              ORDER BY m.timemodified DESC, m.id DESC";

        $rows = $DB->get_records_sql($sql, $params);

        $seen = [];

        foreach ($rows as $r) {
            $rda = trim((string)$r->rda);
            $nota = ($r->nota_obtenida === null || $r->nota_obtenida === '') ? null : (float)$r->nota_obtenida;

            $keys = [];
            $cedula = trim((string)$r->cedula);
            $bannerid = trim((string)$r->bannerid);

            if ($cedula !== '') {
                $keys[] = 'CED:' . $cedula;
            }
            if ($bannerid !== '') {
                $keys[] = 'BAN:' . $bannerid;
            }

            foreach ($keys as $key) {
                if (!isset($seen[$key])) {
                    $seen[$key] = [];
                }

                if ($rda === 'RDA 1' && !array_key_exists('rda1_grade', $seen[$key])) {
                    $seen[$key]['rda1_grade'] = $nota;
                } else if ($rda === 'RDA 2' && !array_key_exists('rda2_grade', $seen[$key])) {
                    $seen[$key]['rda2_grade'] = $nota;
                } else if ($rda === 'RDA 3' && !array_key_exists('rda3_grade', $seen[$key])) {
                    $seen[$key]['rda3_grade'] = $nota;
                }
            }
        }

        foreach ($userids as $userid) {
            $cedula = trim((string)($usermap[$userid]['cedula'] ?? ''));
            $bannerid = trim((string)($usermap[$userid]['bannerid'] ?? ''));

            if ($cedula !== '' && !empty($seen['CED:' . $cedula])) {
                $map[(int)$userid] = array_merge($map[(int)$userid], $seen['CED:' . $cedula]);
            }

            if ($bannerid !== '' && !empty($seen['BAN:' . $bannerid])) {
                $map[(int)$userid] = array_merge($map[(int)$userid], $seen['BAN:' . $bannerid]);
            }
        }

        return $map;
    }

    private static function calc_status(
        bool $hasaccess,
        int $daysinactive,
        int $inactive_days,
        $finalgrade,
        int $maxgrade,
        int $course_total_activities,
        int $studentdone
    ): string {

        if (!$hasaccess) {
            return 'red';
        }

        if ($daysinactive > $inactive_days) {
            return 'red';
        }

        if (!is_null($finalgrade)) {
            $g = (float)$finalgrade;

            if ($g <= 29.99) {
                return 'red';
            }
            if ($g >= 30.0 && $g <= 39.99) {
                return 'yellow';
            }
            if ($g >= 40.0 && $g <= (float)$maxgrade) {
                return 'green';
            }
            if ($g > (float)$maxgrade) {
                return 'red';
            }
        }

        if ($course_total_activities > 0) {
            $ratio = $studentdone / $course_total_activities;

            if ($ratio <= 0.2) {
                return 'red';
            }
            if ($ratio < 1.0) {
                return 'yellow';
            }
            return 'green';
        }

        return 'yellow';
    }
}