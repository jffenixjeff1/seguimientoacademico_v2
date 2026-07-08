<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class snapshot_repository {

    public static function cleanup_deleted_courses(): void {
        global $DB;

        $sql = "SELECT s.id
                  FROM {local_sega2_snapshot} s
             LEFT JOIN {course} c
                    ON c.id = s.courseid
                 WHERE c.id IS NULL";

        $rows = $DB->get_records_sql($sql);

        if (empty($rows)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        list($in, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_sega2_snapshot', "id $in", $params);
    }

    public static function cleanup_hidden_courses(): void {
        global $DB;

        $sql = "SELECT s.id
                  FROM {local_sega2_snapshot} s
                  JOIN {course} c
                    ON c.id = s.courseid
                 WHERE c.visible = 0";

        $rows = $DB->get_records_sql($sql);

        if (empty($rows)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        list($in, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_sega2_snapshot', "id $in", $params);
    }

    public static function cleanup_courses_without_complete_banner(): void {
        global $DB;

        $required = ['periodo', 'nrc', 'scale', 'components'];
        list($in, $params) = $DB->get_in_or_equal($required, SQL_PARAMS_NAMED, 'cf');

        $sql = "SELECT s.id
                  FROM {local_sega2_snapshot} s
                  JOIN {course} c
                    ON c.id = s.courseid
             LEFT JOIN {customfield_data} d
                    ON d.instanceid = c.id
             LEFT JOIN {customfield_field} f
                    ON f.id = d.fieldid
                   AND f.shortname $in
                   AND d.value IS NOT NULL
                   AND TRIM(d.value) <> ''
                 WHERE c.visible = 1
              GROUP BY s.id
                HAVING COUNT(DISTINCT f.shortname) < 4";

        $rows = $DB->get_records_sql($sql, $params);

        if (empty($rows)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        list($inids, $pinids) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_sega2_snapshot', "id $inids", $pinids);
    }

    public static function cleanup_invalid_users(): void {
        global $DB;

        $sql = "SELECT s.id
                  FROM {local_sega2_snapshot} s
             LEFT JOIN {user} u
                    ON u.id = s.userid
                 WHERE u.id IS NULL
                    OR u.deleted = 1
                    OR u.suspended = 1";

        $rows = $DB->get_records_sql($sql);

        if (empty($rows)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        list($in, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_sega2_snapshot', "id $in", $params);
    }

    public static function cleanup_without_active_enrolments(): void {
        global $DB;

        $sql = "SELECT s.id
                  FROM {local_sega2_snapshot} s
                 WHERE NOT EXISTS (
                       SELECT 1
                         FROM {enrol} e
                         JOIN {user_enrolments} ue
                           ON ue.enrolid = e.id
                        WHERE e.courseid = s.courseid
                          AND ue.userid = s.userid
                          AND e.status = 0
                          AND ue.status = 0
                 )";

        $rows = $DB->get_records_sql($sql);

        if (empty($rows)) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        list($in, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_sega2_snapshot', "id $in", $params);
    }

    public static function delete_snapshot_by_course(int $courseid): void {
        global $DB;
        $DB->delete_records('local_sega2_snapshot', ['courseid' => $courseid]);
    }

    public static function cleanup_stale_course_users(int $courseid, array $activeuserids): void {
        global $DB;

        if (empty($activeuserids)) {
            self::delete_snapshot_by_course($courseid);
            return;
        }

        list($in, $params) = $DB->get_in_or_equal($activeuserids, SQL_PARAMS_NAMED, 'usr', true);
        $params['courseid'] = $courseid;

        $DB->delete_records_select(
            'local_sega2_snapshot',
            "courseid = :courseid AND userid $in",
            $params
        );
    }

    public static function get_existing_snapshot_map(int $courseid): array {
        global $DB;

        $sql = "SELECT userid, id
                  FROM {local_sega2_snapshot}
                 WHERE courseid = :courseid";

        $rows = $DB->get_records_sql($sql, ['courseid' => $courseid]);

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row->userid] = (int)$row->id;
        }

        return $map;
    }

    public static function insert_snapshot_record(\stdClass $record): int {
        global $DB;
        return (int)$DB->insert_record('local_sega2_snapshot', $record);
    }

    public static function update_snapshot_record(\stdClass $record): void {
        global $DB;
        $DB->update_record('local_sega2_snapshot', $record);
    }
}