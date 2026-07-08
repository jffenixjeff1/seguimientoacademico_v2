<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class user_repository {

    public static function get_enrolled_userids_fast(int $courseid): array {
        global $DB;

        $sql = "
            SELECT DISTINCT
                   u.id
              FROM {user} u
              JOIN {user_enrolments} ue
                ON ue.userid = u.id
               AND ue.status = :useractive
              JOIN {enrol} e
                ON e.id = ue.enrolid
               AND e.courseid = :courseid
               AND e.status = :enrolactive
              JOIN {context} ctx
                ON ctx.instanceid = e.courseid
               AND ctx.contextlevel = :contextcourse
              JOIN {role_assignments} ra
                ON ra.contextid = ctx.id
               AND ra.userid = u.id
              JOIN {role} r
                ON r.id = ra.roleid
               AND r.shortname = :studentrole
             WHERE u.deleted = 0
               AND u.suspended = 0
          ORDER BY u.id ASC
        ";

        $rows = $DB->get_records_sql($sql, [
            'courseid' => $courseid,
            'useractive' => ENROL_USER_ACTIVE,
            'enrolactive' => ENROL_INSTANCE_ENABLED,
            'contextcourse' => CONTEXT_COURSE,
            'studentrole' => 'student',
        ]);

        $ids = [];

        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        return $ids;
    }

    public static function cleanup_non_student_snapshot_records(int $courseid): void {
        global $DB;

        $sql = "
            DELETE s
              FROM {local_sega2_snapshot} s
         LEFT JOIN (
                SELECT DISTINCT
                       e.courseid,
                       ue.userid
                  FROM {user_enrolments} ue
                  JOIN {enrol} e
                    ON e.id = ue.enrolid
                  JOIN {context} ctx
                    ON ctx.instanceid = e.courseid
                   AND ctx.contextlevel = :contextcourse
                  JOIN {role_assignments} ra
                    ON ra.contextid = ctx.id
                   AND ra.userid = ue.userid
                  JOIN {role} r
                    ON r.id = ra.roleid
                  JOIN {user} u
                    ON u.id = ue.userid
                 WHERE e.courseid = :courseidstudent
                   AND e.status = :enrolactive
                   AND ue.status = :useractive
                   AND r.shortname = :studentrole
                   AND u.deleted = 0
                   AND u.suspended = 0
            ) students
                ON students.courseid = s.courseid
               AND students.userid = s.userid
             WHERE s.courseid = :courseid
               AND students.userid IS NULL
        ";

        $DB->execute($sql, [
            'courseid' => $courseid,
            'courseidstudent' => $courseid,
            'contextcourse' => CONTEXT_COURSE,
            'enrolactive' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
            'studentrole' => 'student',
        ]);
    }

    public static function get_user_identity_map(array $userids): array {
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

        foreach ($userids as $userid) {
            $map[(int)$userid] = [
                'cedula' => null,
                'bannerid' => null,
            ];
        }

        $sql = "
            SELECT id, idnumber
              FROM {user}
             WHERE id $in
        ";

        $rows = $DB->get_records_sql($sql, $params);

        foreach ($rows as $row) {
            $map[(int)$row->id]['cedula'] = ($row->idnumber !== '' && $row->idnumber !== null)
                ? trim((string)$row->idnumber)
                : null;
        }

        if ($bannerfieldid > 0) {
            $params2 = $params;
            $params2['fieldid'] = $bannerfieldid;

            $sql = "
                SELECT userid, data
                  FROM {user_info_data}
                 WHERE fieldid = :fieldid
                   AND userid $in
            ";

            $rows = $DB->get_records_sql($sql, $params2);

            foreach ($rows as $row) {
                $map[(int)$row->userid]['bannerid'] = ($row->data !== '' && $row->data !== null)
                    ? trim((string)$row->data)
                    : null;
            }
        }

        return $map;
    }

    public static function get_lastaccess_map(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;

        $sql = "
            SELECT userid, timeaccess
              FROM {user_lastaccess}
             WHERE courseid = :courseid
               AND userid $in
        ";

        $rows = $DB->get_records_sql($sql, $params);

        $map = [];

        foreach ($rows as $row) {
            $map[(int)$row->userid] = (int)$row->timeaccess;
        }

        return $map;
    }
}