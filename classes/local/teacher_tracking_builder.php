<?php
namespace local_seguimientoacademico_v2\local;

defined('MOODLE_INTERNAL') || die();

class teacher_tracking_builder {

    public static function build(): array {
        global $DB;

        $factory = \core\lock\lock_config::get_lock_factory('local_seguimientoacademico_v2');
        $lock = $factory->get_lock('teacher_tracking_build', 5);

        if (!$lock) {
            mtrace('No se pudo obtener el bloqueo. Ya existe un proceso de seguimiento docente ejecutándose.');
            return [
                'courses' => 0,
                'records' => 0,
            ];
        }

        $runid = time();
        $records = 0;
        $coursesprocessed = 0;

        try {
            $dbman = $DB->get_manager();
            $teachertable = new \xmldb_table('local_sega2_teacher_snap');

            if (!$dbman->table_exists($teachertable)) {
                mtrace('La tabla local_sega2_teacher_snap no existe. Ejecuta la actualización del plugin.');
                return [
                    'courses' => 0,
                    'records' => 0,
                ];
            }

            $courses = self::get_courses_with_nrc();

            foreach ($courses as $course) {
                $coursesprocessed++;

                $metrics = self::get_course_metrics((int)$course->id);
                $teachers = self::get_course_teachers((int)$course->id);

                if (empty($teachers)) {
                    continue;
                }

                foreach ($teachers as $teacher) {
                    $record = new \stdClass();

                    $record->runid = $runid;
                    $record->iscurrent = 0;

                    $record->courseid = (int)$course->id;
                    $record->teacherid = (int)$teacher->teacherid;

                    $record->cedula = $teacher->cedula;
                    $record->bannerid = $teacher->bannerid;
                    $record->nrc = $course->nrc;

                    $record->total_activities = $metrics['total_activities'];
                    $record->ungraded_activities = $metrics['ungraded_activities'];
                    $record->rubric_activities = $metrics['rubric_activities'];
                    $record->syllabus_uploaded = $metrics['syllabus_uploaded'];

                    $record->ungraded_students = $metrics['ungraded_students'];
                    $record->ungraded_rda1_students = $metrics['ungraded_rda1_students'];
                    $record->ungraded_rda2_students = $metrics['ungraded_rda2_students'];
                    $record->ungraded_rda3_students = $metrics['ungraded_rda3_students'];
                    $record->rda_missing_detail = $metrics['rda_missing_detail'];

                    $record->last_course_access = self::get_teacher_last_access(
                        (int)$course->id,
                        (int)$teacher->teacherid
                    );

                    $record->course_without_grades = $metrics['course_without_grades'];
                    $record->timecalculated = $runid;

                    $DB->insert_record('local_sega2_teacher_snap', $record);
                    $records++;
                }
            }

            // Primero se conserva la data anterior mientras se genera la nueva.
            // Al final recién se marca el nuevo run como actual.
            $DB->set_field('local_sega2_teacher_snap', 'iscurrent', 0, ['iscurrent' => 1]);
            $DB->set_field('local_sega2_teacher_snap', 'iscurrent', 1, ['runid' => $runid]);

            // Limpieza de históricos antiguos no actuales.
            $oldtime = time() - (90 * DAYSECS);

            $DB->delete_records_select(
                'local_sega2_teacher_snap',
                'iscurrent = 0 AND timecalculated < :oldtime',
                ['oldtime' => $oldtime]
            );

        } catch (\Throwable $e) {
            mtrace('Error en seguimiento docente: ' . $e->getMessage());
        } finally {
            $lock->release();
        }

        return [
            'courses' => $coursesprocessed,
            'records' => $records,
        ];
    }

    private static function get_courses_with_nrc(): array {
        global $DB;

        $sql = "
            SELECT
                c.id,
                c.fullname,
                c.shortname,
                MAX(cd.value) AS nrc
            FROM {course} c
            JOIN {customfield_data} cd
              ON cd.instanceid = c.id
            JOIN {customfield_field} cf
              ON cf.id = cd.fieldid
            WHERE c.id <> :siteid
              AND c.visible = 1
              AND cf.shortname = :nrcfield
              AND cd.value IS NOT NULL
              AND cd.value <> ''
            GROUP BY c.id, c.fullname, c.shortname
            ORDER BY c.id ASC
        ";

        return $DB->get_records_sql($sql, [
            'siteid' => SITEID,
            'nrcfield' => 'nrc',
        ]);
    }

    private static function get_course_teachers(int $courseid): array {
        global $DB;

        $sql = "
            SELECT DISTINCT
                u.id AS teacherid,
                u.idnumber AS cedula,
                bid.data AS bannerid
            FROM {context} ctx
            JOIN {role_assignments} ra
              ON ra.contextid = ctx.id
            JOIN {role} r
              ON r.id = ra.roleid
            JOIN {user} u
              ON u.id = ra.userid
            JOIN {enrol} e
              ON e.courseid = ctx.instanceid
             AND e.status = :enrolenabled
            JOIN {user_enrolments} ue
              ON ue.enrolid = e.id
             AND ue.userid = u.id
             AND ue.status = :useractive
            LEFT JOIN {user_info_field} bif
              ON bif.shortname = :bannerfield
            LEFT JOIN {user_info_data} bid
              ON bid.fieldid = bif.id
             AND bid.userid = u.id
            WHERE ctx.contextlevel = :contextcourse
              AND ctx.instanceid = :courseid
              AND r.shortname = :teacherrole
              AND u.deleted = 0
              AND u.suspended = 0
            ORDER BY u.lastname ASC, u.firstname ASC
        ";

        return $DB->get_records_sql($sql, [
            'courseid' => $courseid,
            'contextcourse' => CONTEXT_COURSE,
            'teacherrole' => 'editingteacher',
            'bannerfield' => 'bannerid',
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
        ]);
    }

    private static function get_course_metrics(int $courseid): array {
        $rdametrics = self::get_rda_ungraded_metrics($courseid);

        return [
            'total_activities' => self::count_gradable_activities($courseid),
            'ungraded_activities' => self::count_ungraded_activities($courseid),
            'rubric_activities' => self::count_rubric_activities($courseid),
            'syllabus_uploaded' => self::has_syllabus_uploaded($courseid) ? 1 : 0,

            'ungraded_students' => $rdametrics['total'],
            'ungraded_rda1_students' => $rdametrics['rda1'],
            'ungraded_rda2_students' => $rdametrics['rda2'],
            'ungraded_rda3_students' => $rdametrics['rda3'],
            'rda_missing_detail' => $rdametrics['detail'],

            'course_without_grades' => self::course_has_no_grades($courseid) ? 1 : 0,
        ];
    }

    private static function count_gradable_activities(int $courseid): int {
        global $DB;

        $sql = "
            SELECT COUNT(DISTINCT cm.id)
              FROM {grade_items} gi
              JOIN {modules} m
                ON m.name = gi.itemmodule
              JOIN {course_modules} cm
                ON cm.module = m.id
               AND cm.instance = gi.iteminstance
               AND cm.course = gi.courseid
             WHERE gi.courseid = :courseid
               AND gi.itemtype = 'mod'
               AND gi.gradetype <> 0
               AND gi.grademax > 0
               AND cm.deletioninprogress = 0
               AND cm.visible = 1
        ";

        return (int)$DB->count_records_sql($sql, [
            'courseid' => $courseid,
        ]);
    }

    private static function count_ungraded_activities(int $courseid): int {
        global $DB;

        $sql = "
            SELECT COUNT(1)
              FROM (
                    SELECT cm.id
                      FROM {grade_items} gi
                      JOIN {modules} m
                        ON m.name = gi.itemmodule
                      JOIN {course_modules} cm
                        ON cm.module = m.id
                       AND cm.instance = gi.iteminstance
                       AND cm.course = gi.courseid
                      LEFT JOIN {grade_grades} gg
                        ON gg.itemid = gi.id
                       AND gg.finalgrade IS NOT NULL
                       AND gg.userid IN (
                            SELECT DISTINCT ue.userid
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
                               AND e.status = :enrolenabled
                               AND ue.status = :useractive
                               AND r.shortname = :studentrole
                               AND u.deleted = 0
                               AND u.suspended = 0
                       )
                     WHERE gi.courseid = :courseid
                       AND gi.itemtype = 'mod'
                       AND gi.gradetype <> 0
                       AND gi.grademax > 0
                       AND cm.deletioninprogress = 0
                       AND cm.visible = 1
                  GROUP BY cm.id
                    HAVING COUNT(gg.id) = 0
                   ) x
        ";

        return (int)$DB->count_records_sql($sql, [
            'courseid' => $courseid,
            'courseidstudent' => $courseid,
            'contextcourse' => CONTEXT_COURSE,
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
            'studentrole' => 'student',
        ]);
    }

    private static function count_rubric_activities(int $courseid): int {
        global $DB;

        $sql = "
            SELECT COUNT(DISTINCT cm.id)
              FROM {grade_items} gi
              JOIN {modules} m
                ON m.name = gi.itemmodule
              JOIN {course_modules} cm
                ON cm.module = m.id
               AND cm.instance = gi.iteminstance
               AND cm.course = gi.courseid
              JOIN {context} ctx
                ON ctx.instanceid = cm.id
               AND ctx.contextlevel = :contextmodule
              JOIN {grading_areas} ga
                ON ga.contextid = ctx.id
               AND ga.activemethod = :rubric
             WHERE gi.courseid = :courseid
               AND gi.itemtype = 'mod'
               AND gi.gradetype <> 0
               AND gi.grademax > 0
               AND cm.deletioninprogress = 0
               AND cm.visible = 1
        ";

        return (int)$DB->count_records_sql($sql, [
            'courseid' => $courseid,
            'contextmodule' => CONTEXT_MODULE,
            'rubric' => 'rubric',
        ]);
    }

    private static function has_syllabus_uploaded(int $courseid): bool {
        global $DB;

        $sql = "
            SELECT 1
              FROM {files} f
              JOIN {context} ctx
                ON ctx.id = f.contextid
             WHERE ctx.contextlevel = :contextcourse
               AND ctx.instanceid = :courseid
               AND f.component = :component
               AND f.filearea = :filearea
               AND f.filename <> :dotfile
               AND f.filesize > 0
        ";

        return $DB->record_exists_sql($sql, [
            'contextcourse' => CONTEXT_COURSE,
            'courseid' => $courseid,
            'component' => 'course',
            'filearea' => 'syllabus',
            'dotfile' => '.',
        ]);
    }

    private static function get_rda_ungraded_metrics(int $courseid): array {
        global $DB;

        $dbman = $DB->get_manager();
        $snapshottable = new \xmldb_table('local_sega2_snapshot');

        if (!$dbman->table_exists($snapshottable)) {
            return [
                'total' => 0,
                'rda1' => 0,
                'rda2' => 0,
                'rda3' => 0,
                'detail' => 'Sin snapshot de estudiantes',
            ];
        }

        $sql = "
            SELECT
                COUNT(DISTINCT CASE
                    WHEN s.rda1_grade IS NULL
                      OR s.rda2_grade IS NULL
                      OR s.rda3_grade IS NULL
                    THEN s.userid END
                ) AS total,

                COUNT(DISTINCT CASE
                    WHEN s.rda1_grade IS NULL
                    THEN s.userid END
                ) AS rda1,

                COUNT(DISTINCT CASE
                    WHEN s.rda2_grade IS NULL
                    THEN s.userid END
                ) AS rda2,

                COUNT(DISTINCT CASE
                    WHEN s.rda3_grade IS NULL
                    THEN s.userid END
                ) AS rda3

              FROM {local_sega2_snapshot} s
              JOIN {user} u
                ON u.id = s.userid
              JOIN {enrol} e
                ON e.courseid = s.courseid
               AND e.status = :enrolenabled
              JOIN {user_enrolments} ue
                ON ue.enrolid = e.id
               AND ue.userid = s.userid
               AND ue.status = :useractive
              JOIN {context} ctx
                ON ctx.instanceid = s.courseid
               AND ctx.contextlevel = :contextcourse
              JOIN {role_assignments} ra
                ON ra.contextid = ctx.id
               AND ra.userid = s.userid
              JOIN {role} r
                ON r.id = ra.roleid
               AND r.shortname = :studentrole
             WHERE s.courseid = :courseid
               AND u.deleted = 0
               AND u.suspended = 0
               AND s.timecalculated = (
                    SELECT MAX(s2.timecalculated)
                      FROM {local_sega2_snapshot} s2
                     WHERE s2.courseid = :courseidmax
               )
        ";

        $data = $DB->get_record_sql($sql, [
            'courseid' => $courseid,
            'courseidmax' => $courseid,
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
            'contextcourse' => CONTEXT_COURSE,
            'studentrole' => 'student',
        ]);

        $rda1 = isset($data->rda1) ? (int)$data->rda1 : 0;
        $rda2 = isset($data->rda2) ? (int)$data->rda2 : 0;
        $rda3 = isset($data->rda3) ? (int)$data->rda3 : 0;
        $total = isset($data->total) ? (int)$data->total : 0;

        $missing = [];

        if ($rda1 > 0) {
            $missing[] = 'RDA 1 (' . $rda1 . ')';
        }

        if ($rda2 > 0) {
            $missing[] = 'RDA 2 (' . $rda2 . ')';
        }

        if ($rda3 > 0) {
            $missing[] = 'RDA 3 (' . $rda3 . ')';
        }

        if (empty($missing)) {
            $detail = 'Completo';
        } else if (count($missing) === 1) {
            $detail = 'Falta ' . $missing[0];
        } else {
            $last = array_pop($missing);
            $detail = 'Faltan ' . implode(', ', $missing) . ' y ' . $last;
        }

        return [
            'total' => $total,
            'rda1' => $rda1,
            'rda2' => $rda2,
            'rda3' => $rda3,
            'detail' => $detail,
        ];
    }

    private static function course_has_no_grades(int $courseid): bool {
        global $DB;

        $dbman = $DB->get_manager();
        $snapshottable = new \xmldb_table('local_sega2_snapshot');

        if (!$dbman->table_exists($snapshottable)) {
            return true;
        }

        $sql = "
            SELECT COUNT(DISTINCT s.userid)
              FROM {local_sega2_snapshot} s
              JOIN {user} u
                ON u.id = s.userid
              JOIN {enrol} e
                ON e.courseid = s.courseid
               AND e.status = :enrolenabled
              JOIN {user_enrolments} ue
                ON ue.enrolid = e.id
               AND ue.userid = s.userid
               AND ue.status = :useractive
              JOIN {context} ctx
                ON ctx.instanceid = s.courseid
               AND ctx.contextlevel = :contextcourse
              JOIN {role_assignments} ra
                ON ra.contextid = ctx.id
               AND ra.userid = s.userid
              JOIN {role} r
                ON r.id = ra.roleid
               AND r.shortname = :studentrole
             WHERE s.courseid = :courseid
               AND u.deleted = 0
               AND u.suspended = 0
               AND s.timecalculated = (
                    SELECT MAX(s2.timecalculated)
                      FROM {local_sega2_snapshot} s2
                     WHERE s2.courseid = :courseidmax
               )
               AND (
                    s.course_total_grade IS NOT NULL
                 OR s.rda1_grade IS NOT NULL
                 OR s.rda2_grade IS NOT NULL
                 OR s.rda3_grade IS NOT NULL
               )
        ";

        $totalwithgrades = (int)$DB->count_records_sql($sql, [
            'courseid' => $courseid,
            'courseidmax' => $courseid,
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
            'contextcourse' => CONTEXT_COURSE,
            'studentrole' => 'student',
        ]);

        return $totalwithgrades === 0;
    }

    private static function get_teacher_last_access(int $courseid, int $teacherid): ?int {
        global $DB;

        $record = $DB->get_record('user_lastaccess', [
            'courseid' => $courseid,
            'userid' => $teacherid,
        ], 'timeaccess');

        if (!$record || empty($record->timeaccess)) {
            return null;
        }

        return (int)$record->timeaccess;
    }
}