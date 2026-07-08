<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class course_repository {

    private static function get_required_banner_fields(): array {
        return ['periodo', 'nrc', 'scale', 'components'];
    }

    public static function get_visible_course_ids(): array {
        global $DB;

        $fields = self::get_required_banner_fields();
        list($in, $params) = $DB->get_in_or_equal($fields, SQL_PARAMS_NAMED, 'cf');

        $sql = "SELECT c.id
                  FROM {course} c
                  JOIN {customfield_data} d
                    ON d.instanceid = c.id
                  JOIN {customfield_field} f
                    ON f.id = d.fieldid
                 WHERE c.id > 1
                   AND c.visible = 1
                   AND f.shortname $in
                   AND d.value IS NOT NULL
                   AND TRIM(d.value) <> ''
              GROUP BY c.id
                HAVING COUNT(DISTINCT f.shortname) = 4
              ORDER BY c.id ASC";

        $rows = $DB->get_records_sql($sql, $params);

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int)$row->id;
        }

        return $ids;
    }

    public static function get_course_info(int $courseid): ?\stdClass {
        global $DB;

        $course = $DB->get_record(
            'course',
            ['id' => $courseid],
            'id, visible, category',
            IGNORE_MISSING
        );

        if (!$course || (int)$course->visible !== 1) {
            return null;
        }

        $categoryname = $DB->get_field(
            'course_categories',
            'name',
            ['id' => $course->category]
        );

        $fields = self::get_required_banner_fields();
        list($in, $params) = $DB->get_in_or_equal($fields, SQL_PARAMS_NAMED, 'cf');
        $params['courseid'] = $courseid;

        $sql = "SELECT f.shortname, d.value
                  FROM {customfield_data} d
                  JOIN {customfield_field} f
                    ON f.id = d.fieldid
                 WHERE d.instanceid = :courseid
                   AND f.shortname $in";

        $rows = $DB->get_records_sql($sql, $params);

        $values = [
            'periodo' => '',
            'nrc' => '',
            'scale' => '',
            'components' => '',
        ];

        foreach ($rows as $row) {
            $shortname = trim((string)$row->shortname);
            $values[$shortname] = trim((string)$row->value);
        }

        foreach ($fields as $field) {
            if ($values[$field] === '') {
                return null;
            }
        }

        return (object)[
            'visible'      => (int)$course->visible,
            'categoryid'   => (int)$course->category,
            'categoryname' => $categoryname ? (string)$categoryname : null,
            'periodo'      => $values['periodo'],
            'nrc'          => $values['nrc'],
            'scale'        => $values['scale'],
            'components'   => $values['components'],
        ];
    }

    public static function count_course_activities(int $courseid): int {
        global $DB;

        $sql = "SELECT COUNT(DISTINCT cm.id)
                  FROM {course_modules} cm
                  JOIN {modules} m
                    ON m.id = cm.module
                  JOIN {grade_items} gi
                    ON gi.courseid = cm.course
                   AND gi.itemmodule = m.name
                   AND gi.iteminstance = cm.instance
                 WHERE cm.course = :courseid
                   AND cm.deletioninprogress = 0
                   AND cm.visible = 1
                   AND gi.itemtype = 'mod'
                   AND gi.grademax > 0";

        return (int)$DB->count_records_sql($sql, ['courseid' => $courseid]);
    }
}