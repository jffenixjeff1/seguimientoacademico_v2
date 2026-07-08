<?php
namespace local_seguimientoacademico_v2\task;

defined('MOODLE_INTERNAL') || die();

class autosuspend_ment_students_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_autosuspend_ment_students', 'local_seguimientoacademico_v2');
    }

    public function execute(): void {
        global $DB, $CFG;

        require_once($CFG->libdir . '/enrollib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $enabled = (int)get_config('local_seguimientoacademico_v2', 'autosuspendmentenabled');
        $dryrun  = (int)get_config('local_seguimientoacademico_v2', 'autosuspendmentdryrun');

        if (!$enabled) {
            mtrace('Auto suspensión MENT01 deshabilitada.');
            return;
        }

        $position = (int)get_config('local_seguimientoacademico_v2', 'accesssegmentposition');
        if ($position <= 0) {
            $position = 5;
        }

        $expectedsegment = trim((string)get_config('local_seguimientoacademico_v2', 'accesssegmentvalue'));
        if ($expectedsegment === '') {
            $expectedsegment = 'MENT01';
        }

        mtrace('Iniciando revisión automática de matrículas MENT01...');
        mtrace('Segmento esperado: ' . $expectedsegment);
        mtrace('Posición del segmento: ' . $position);

        $courses = $DB->get_records_select(
            'course',
            'id <> :siteid',
            ['siteid' => SITEID],
            '',
            'id, shortname, fullname, visible'
        );

        $mentcourseids = [];

        foreach ($courses as $course) {
            if (self::segment_matches($course->shortname, $position, $expectedsegment)) {
                $mentcourseids[] = (int)$course->id;
            }
        }

        if (empty($mentcourseids)) {
            mtrace('No se encontraron cursos con segmento ' . $expectedsegment . '.');
            return;
        }

        list($inment, $paramsment) = $DB->get_in_or_equal(
            $mentcourseids,
            SQL_PARAMS_NAMED,
            'mentcourse'
        );

        $params = array_merge($paramsment, [
            'contextcourse' => CONTEXT_COURSE,
            'rolestudent'   => 'student',
            'enrolenabled'  => ENROL_INSTANCE_ENABLED,
            'useractive'    => ENROL_USER_ACTIVE,
        ]);

        $sql = "
            SELECT
                ue.id,
                ue.userid,
                ue.enrolid,
                e.courseid,
                e.enrol,
                c.shortname,
                u.username,
                u.idnumber
            FROM {user_enrolments} ue
            JOIN {enrol} e ON e.id = ue.enrolid
            JOIN {course} c ON c.id = e.courseid
            JOIN {user} u ON u.id = ue.userid
            JOIN {context} ctx ON ctx.instanceid = c.id
                AND ctx.contextlevel = :contextcourse
            JOIN {role_assignments} ra ON ra.contextid = ctx.id
                AND ra.userid = ue.userid
            JOIN {role} r ON r.id = ra.roleid
                AND r.shortname = :rolestudent
            WHERE e.courseid $inment
              AND e.status = :enrolenabled
              AND ue.status = :useractive
              AND u.deleted = 0
              AND u.suspended = 0
            GROUP BY
                ue.id,
                ue.userid,
                ue.enrolid,
                e.courseid,
                e.enrol,
                c.shortname,
                u.username,
                u.idnumber
            ORDER BY e.courseid, ue.userid
        ";

        $mentenrolments = $DB->get_records_sql($sql, $params);

        if (empty($mentenrolments)) {
            mtrace('No existen estudiantes activos en cursos ' . $expectedsegment . '.');
            mtrace('Se continuará con la revisión de cierre de cursos MENT01.');
        }

        $candidateuserids = [];

        foreach ($mentenrolments as $row) {
            $candidateuserids[] = (int)$row->userid;
        }

        $candidateuserids = array_values(array_unique($candidateuserids));

        $hasotheractivecourse = [];

        if (!empty($candidateuserids)) {
            list($inusers, $paramsusers) = $DB->get_in_or_equal(
                $candidateuserids,
                SQL_PARAMS_NAMED,
                'candidateuser'
            );

            list($notment, $paramsnotment) = $DB->get_in_or_equal(
                $mentcourseids,
                SQL_PARAMS_NAMED,
                'notmentcourse',
                false
            );

            $otherparams = array_merge($paramsusers, $paramsnotment, [
                'contextcourse2' => CONTEXT_COURSE,
                'rolestudent2'   => 'student',
                'enrolenabled2'  => ENROL_INSTANCE_ENABLED,
                'useractive2'    => ENROL_USER_ACTIVE,
            ]);

            $othersql = "
                SELECT
                    ue.userid AS id,
                    ue.userid
                FROM {user_enrolments} ue
                JOIN {enrol} e ON e.id = ue.enrolid
                JOIN {course} c ON c.id = e.courseid
                JOIN {context} ctx ON ctx.instanceid = c.id
                    AND ctx.contextlevel = :contextcourse2
                JOIN {role_assignments} ra ON ra.contextid = ctx.id
                    AND ra.userid = ue.userid
                JOIN {role} r ON r.id = ra.roleid
                    AND r.shortname = :rolestudent2
                JOIN {user} u ON u.id = ue.userid
                WHERE ue.userid $inusers
                  AND e.courseid $notment
                  AND e.status = :enrolenabled2
                  AND ue.status = :useractive2
                  AND u.deleted = 0
                  AND u.suspended = 0
                GROUP BY ue.userid
            ";

            $otherenrolments = $DB->get_records_sql($othersql, $otherparams);

            foreach ($otherenrolments as $row) {
                $hasotheractivecourse[(int)$row->userid] = true;
            }
        }

        $checked = 0;
        $kept = 0;
        $suspended = 0;
        $errors = 0;
        $instancecache = [];

        foreach ($mentenrolments as $row) {
            $checked++;

            $userid = (int)$row->userid;

            if (!empty($hasotheractivecourse[$userid])) {
                $kept++;
                continue;
            }

            if ($dryrun) {
                mtrace('[SIMULACIÓN] Se suspendería al usuario ' . $userid . ' en el curso ' . $row->courseid . ' (' . $row->shortname . ').');
                continue;
            }

            try {
                if (!isset($instancecache[$row->enrolid])) {
                    $instancecache[$row->enrolid] = $DB->get_record(
                        'enrol',
                        ['id' => $row->enrolid],
                        '*',
                        MUST_EXIST
                    );
                }

                $enrolplugin = enrol_get_plugin($row->enrol);

                if (!$enrolplugin) {
                    mtrace('No se encontró el plugin de matrícula: ' . $row->enrol);
                    $errors++;
                    continue;
                }

                $enrolplugin->update_user_enrol(
                    $instancecache[$row->enrolid],
                    $userid,
                    ENROL_USER_SUSPENDED
                );

                $suspended++;

                mtrace('Suspendido usuario ' . $userid . ' en curso ' . $row->courseid . ' (' . $row->shortname . ').');

            } catch (\Throwable $e) {
                $errors++;
                mtrace('Error suspendiendo usuario ' . $userid . ': ' . $e->getMessage());
            }
        }

        mtrace('Revisión de estudiantes finalizada.');
        mtrace('Total revisados: ' . $checked);
        mtrace('Con otra matrícula activa: ' . $kept);
        mtrace('Suspendidos: ' . $suspended);
        mtrace('Errores: ' . $errors);

        if ($dryrun) {
            mtrace('La tarea está en modo simulación. No se suspendió ningún estudiante.');
        }

        mtrace('Iniciando revisión para ocultar cursos MENT01 sin estudiantes activos...');

        $closeresult = self::close_mentoring_courses_without_active_students($mentcourseids, $dryrun);

        mtrace('Revisión de cierre de cursos finalizada.');
        mtrace('Cursos MENT01 revisados: ' . $closeresult['checked']);
        mtrace('Cursos omitidos sin estudiantes: ' . $closeresult['skippedempty']);
        mtrace('Cursos con estudiantes activos: ' . $closeresult['skippedactive']);
        mtrace('Cursos ocultados: ' . $closeresult['hidden']);
        mtrace('Cursos que ya estaban ocultos: ' . $closeresult['alreadyhidden']);
        mtrace('Docentes suspendidos en cursos cerrados: ' . $closeresult['teachersuspended']);
        mtrace('Errores en cierre de cursos: ' . $closeresult['errors']);

        if ($dryrun) {
            mtrace('La tarea está en modo simulación. No se ocultó ningún curso ni se suspendió ningún docente.');
        }
    }

    private static function close_mentoring_courses_without_active_students(array $courseids, int $dryrun): array {
        global $DB;

        $result = [
            'checked' => 0,
            'skippedempty' => 0,
            'skippedactive' => 0,
            'hidden' => 0,
            'alreadyhidden' => 0,
            'teachersuspended' => 0,
            'errors' => 0,
        ];

        foreach ($courseids as $courseid) {
            $courseid = (int)$courseid;
            $result['checked']++;

            try {
                $course = $DB->get_record(
                    'course',
                    ['id' => $courseid],
                    'id, shortname, fullname, visible',
                    MUST_EXIST
                );

                $context = \context_course::instance($courseid, IGNORE_MISSING);

                if (!$context) {
                    mtrace('No se encontró contexto para el curso ' . $courseid . '.');
                    $result['errors']++;
                    continue;
                }

                $totalstudents = self::count_students_in_course($courseid);
                $activestudents = self::count_active_students_in_course($courseid);

                if ($totalstudents <= 0) {
                    $result['skippedempty']++;
                    mtrace('Curso ' . $courseid . ' (' . $course->shortname . ') omitido: no tiene estudiantes matriculados.');
                    continue;
                }

                if ($activestudents > 0) {
                    $result['skippedactive']++;
                    mtrace('Curso ' . $courseid . ' (' . $course->shortname . ') mantiene ' . $activestudents . ' estudiante(s) activo(s).');
                    continue;
                }

                if ($dryrun) {
                    $teachers = self::count_active_teachers_in_course($courseid, $context->id);

                    mtrace('[SIMULACIÓN] Se ocultaría el curso ' . $courseid . ' (' . $course->shortname . ') porque tiene ' . $totalstudents . ' estudiante(s) y 0 activos.');
                    mtrace('[SIMULACIÓN] Se suspenderían ' . $teachers . ' matrícula(s) docente(s) en el curso ' . $courseid . '.');

                    if ((int)$course->visible === 1) {
                        $result['hidden']++;
                    } else {
                        $result['alreadyhidden']++;
                    }

                    $result['teachersuspended'] += $teachers;
                    continue;
                }

                $transaction = $DB->start_delegated_transaction();

                if ((int)$course->visible === 1) {
                    course_change_visibility($courseid, false);
                    $result['hidden']++;

                    mtrace('Curso ocultado: ' . $courseid . ' (' . $course->shortname . ').');
                } else {
                    $result['alreadyhidden']++;

                    mtrace('Curso ya estaba oculto: ' . $courseid . ' (' . $course->shortname . ').');
                }

                $teachersuspended = self::suspend_teachers_in_course($courseid, $context->id);
                $result['teachersuspended'] += $teachersuspended;

                mtrace('Docentes suspendidos en curso ' . $courseid . ': ' . $teachersuspended);

                $transaction->allow_commit();

            } catch (\Throwable $e) {
                $result['errors']++;
                mtrace('Error revisando cierre del curso ' . $courseid . ': ' . $e->getMessage());
            }
        }

        return $result;
    }

    private static function count_students_in_course(int $courseid): int {
        global $DB;

        $params = [
            'courseid' => $courseid,
            'contextcourse' => CONTEXT_COURSE,
            'rolestudent' => 'student',
        ];

        return (int)$DB->count_records_sql("
            SELECT COUNT(DISTINCT ue.userid)
              FROM {user_enrolments} ue
              JOIN {enrol} e ON e.id = ue.enrolid
              JOIN {user} u ON u.id = ue.userid
              JOIN {context} ctx ON ctx.instanceid = e.courseid
                 AND ctx.contextlevel = :contextcourse
              JOIN {role_assignments} ra ON ra.contextid = ctx.id
                 AND ra.userid = ue.userid
              JOIN {role} r ON r.id = ra.roleid
                 AND r.shortname = :rolestudent
             WHERE e.courseid = :courseid
               AND u.deleted = 0
        ", $params);
    }

    private static function count_active_students_in_course(int $courseid): int {
        global $DB;

        $params = [
            'courseid' => $courseid,
            'contextcourse' => CONTEXT_COURSE,
            'rolestudent' => 'student',
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'useractive' => ENROL_USER_ACTIVE,
        ];

        return (int)$DB->count_records_sql("
            SELECT COUNT(DISTINCT ue.userid)
              FROM {user_enrolments} ue
              JOIN {enrol} e ON e.id = ue.enrolid
              JOIN {user} u ON u.id = ue.userid
              JOIN {context} ctx ON ctx.instanceid = e.courseid
                 AND ctx.contextlevel = :contextcourse
              JOIN {role_assignments} ra ON ra.contextid = ctx.id
                 AND ra.userid = ue.userid
              JOIN {role} r ON r.id = ra.roleid
                 AND r.shortname = :rolestudent
             WHERE e.courseid = :courseid
               AND e.status = :enrolenabled
               AND ue.status = :useractive
               AND u.deleted = 0
               AND u.suspended = 0
        ", $params);
    }

    private static function count_active_teachers_in_course(int $courseid, int $contextid): int {
        global $DB;

        $params = [
            'courseid' => $courseid,
            'contextid' => $contextid,
            'roleeditingteacher' => 'editingteacher',
            'roleteacher' => 'teacher',
            'usersuspended' => ENROL_USER_SUSPENDED,
        ];

        return (int)$DB->count_records_sql("
            SELECT COUNT(DISTINCT ue.id)
              FROM {user_enrolments} ue
              JOIN {enrol} e ON e.id = ue.enrolid
              JOIN {role_assignments} ra ON ra.userid = ue.userid
                 AND ra.contextid = :contextid
              JOIN {role} r ON r.id = ra.roleid
              JOIN {user} u ON u.id = ue.userid
             WHERE e.courseid = :courseid
               AND r.shortname IN (:roleeditingteacher, :roleteacher)
               AND ue.status <> :usersuspended
               AND u.deleted = 0
        ", $params);
    }

    private static function suspend_teachers_in_course(int $courseid, int $contextid): int {
        global $DB;

        $params = [
            'courseid' => $courseid,
            'contextid' => $contextid,
            'roleeditingteacher' => 'editingteacher',
            'roleteacher' => 'teacher',
            'usersuspended' => ENROL_USER_SUSPENDED,
        ];

        $sql = "
            SELECT
                ue.id,
                ue.userid,
                ue.enrolid,
                e.enrol,
                e.courseid
            FROM {user_enrolments} ue
            JOIN {enrol} e ON e.id = ue.enrolid
            JOIN {role_assignments} ra ON ra.userid = ue.userid
                AND ra.contextid = :contextid
            JOIN {role} r ON r.id = ra.roleid
            JOIN {user} u ON u.id = ue.userid
            WHERE e.courseid = :courseid
              AND r.shortname IN (:roleeditingteacher, :roleteacher)
              AND ue.status <> :usersuspended
              AND u.deleted = 0
            GROUP BY
                ue.id,
                ue.userid,
                ue.enrolid,
                e.enrol,
                e.courseid
            ORDER BY ue.userid
        ";

        $teacherenrolments = $DB->get_records_sql($sql, $params);

        if (empty($teacherenrolments)) {
            return 0;
        }

        $instancecache = [];
        $suspended = 0;

        foreach ($teacherenrolments as $row) {
            try {
                if (!isset($instancecache[$row->enrolid])) {
                    $instancecache[$row->enrolid] = $DB->get_record(
                        'enrol',
                        ['id' => $row->enrolid],
                        '*',
                        MUST_EXIST
                    );
                }

                $enrolplugin = enrol_get_plugin($row->enrol);

                if (!$enrolplugin) {
                    mtrace('No se encontró el plugin de matrícula docente: ' . $row->enrol);
                    continue;
                }

                $enrolplugin->update_user_enrol(
                    $instancecache[$row->enrolid],
                    (int)$row->userid,
                    ENROL_USER_SUSPENDED
                );

                $suspended++;

            } catch (\Throwable $e) {
                mtrace('Error suspendiendo docente ' . $row->userid . ' en curso ' . $courseid . ': ' . $e->getMessage());
            }
        }

        return $suspended;
    }

    private static function segment_matches(string $shortname, int $position, string $expected): bool {
        $parts = explode('/', $shortname);
        $index = $position - 1;

        if (!isset($parts[$index])) {
            return false;
        }

        return trim($parts[$index]) === $expected;
    }
}