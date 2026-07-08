<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class activity_repository {

    public static function get_done_activities_map_completion(int $courseid, array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }

        $map = array_fill_keys($userids, 0);

        // Lista de usuarios para finalización.
        list($incmc, $paramscmc) = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'cmcuserid'
        );

        // Lista de usuarios para calificaciones.
        list($ingg, $paramsgg) = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'gguserid'
        );

        // Lista de usuarios para entregas de tareas.
        list($insub, $paramssub) = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'subuserid'
        );

        $params = array_merge(
            $paramscmc,
            $paramsgg,
            $paramssub,
            [
                'courseidcompletion' => $courseid,
                'courseidgrade'      => $courseid,
                'courseidsubmission' => $courseid,
            ]
        );

        $sql = "
            SELECT x.userid, COUNT(DISTINCT x.cmid) AS donecount
              FROM (
                    /* 1. Actividades con finalización registrada en Moodle */
                    SELECT cmc.userid, cm.id AS cmid
                      FROM {course_modules} cm
                      JOIN {modules} m
                        ON m.id = cm.module
                      JOIN {grade_items} gi
                        ON gi.courseid = cm.course
                       AND gi.itemmodule = m.name
                       AND gi.iteminstance = cm.instance
                       AND gi.itemtype = 'mod'
                       AND gi.grademax > 0
                      JOIN {course_modules_completion} cmc
                        ON cmc.coursemoduleid = cm.id
                     WHERE cm.course = :courseidcompletion
                       AND cm.deletioninprogress = 0
                       AND cm.visible = 1
                       AND cmc.userid $incmc
                       AND cmc.completionstate IN (1, 2, 3)

                    UNION

                    /* 2. Actividades sin finalización, pero con nota registrada */
                    SELECT gg.userid, cm.id AS cmid
                      FROM {course_modules} cm
                      JOIN {modules} m
                        ON m.id = cm.module
                      JOIN {grade_items} gi
                        ON gi.courseid = cm.course
                       AND gi.itemmodule = m.name
                       AND gi.iteminstance = cm.instance
                       AND gi.itemtype = 'mod'
                       AND gi.grademax > 0
                      JOIN {grade_grades} gg
                        ON gg.itemid = gi.id
                     WHERE cm.course = :courseidgrade
                       AND cm.deletioninprogress = 0
                       AND cm.visible = 1
                       AND gg.userid $ingg
                       AND gg.finalgrade IS NOT NULL

                    UNION

                    /* 3. Tareas enviadas, aunque todavía no tengan nota */
                    SELECT sub.userid, cm.id AS cmid
                      FROM {course_modules} cm
                      JOIN {modules} m
                        ON m.id = cm.module
                       AND m.name = 'assign'
                      JOIN {assign} a
                        ON a.id = cm.instance
                      JOIN {grade_items} gi
                        ON gi.courseid = cm.course
                       AND gi.itemmodule = m.name
                       AND gi.iteminstance = cm.instance
                       AND gi.itemtype = 'mod'
                       AND gi.grademax > 0
                      JOIN {assign_submission} sub
                        ON sub.assignment = a.id
                     WHERE cm.course = :courseidsubmission
                       AND cm.deletioninprogress = 0
                       AND cm.visible = 1
                       AND sub.userid $insub
                       AND sub.latest = 1
                       AND sub.status = 'submitted'
                   ) x
          GROUP BY x.userid
        ";

        $rows = $DB->get_records_sql($sql, $params);

        foreach ($rows as $row) {
            $map[(int) $row->userid] = (int) $row->donecount;
        }

        return $map;
    }
}