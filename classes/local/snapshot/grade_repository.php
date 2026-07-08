<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class grade_repository {

    public static function get_course_total_grade_map(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        list($in, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $courseid;

        $sql = "SELECT gg.userid, gg.finalgrade
                  FROM {grade_items} gi
                  JOIN {grade_grades} gg
                    ON gg.itemid = gi.id
                 WHERE gi.courseid = :courseid
                   AND gi.itemtype = 'course'
                   AND gg.userid $in";

        $rows = $DB->get_records_sql($sql, $params);

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row->userid] = is_null($row->finalgrade)
                ? null
                : (float)$row->finalgrade;
        }

        return $map;
    }
}