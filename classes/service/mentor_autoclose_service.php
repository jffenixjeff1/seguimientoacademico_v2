<?php
namespace local_seguimientoacademico_v2\service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/enrollib.php');

class mentor_autoclose_service {

    /**
     * Revisa un curso de mentoría.
     * Si todos sus estudiantes están suspendidos, oculta el curso
     * y suspende al docente dentro de ese mismo curso.
     */
    public static function apply_for_course(int $courseid): array {
        global $DB;

        $course = $DB->get_record('course', ['id' => $courseid], 'id, category, shortname, fullname, idnumber, visible');

        if (!$course) {
            return [
                'status' => 'not_found',
                'courseid' => $courseid,
            ];
        }

        // Seguridad: no tocar cursos que no sean de mentoría.
        if (!self::is_mentoring_course($course)) {
            return [
                'status' => 'skipped_not_mentoring',
                'courseid' => $courseid,
                'shortname' => $course->shortname,
            ];
        }

        $context = \context_course::instance($course->id, IGNORE_MISSING);
        if (!$context) {
            return [
                'status' => 'skipped_no_context',
                'courseid' => $courseid,
            ];
        }

        $studentroleids = self::get_role_ids(['student']);
        if (empty($studentroleids)) {
            return [
                'status' => 'skipped_no_student_role',
                'courseid' => $courseid,
            ];
        }

        list($studentrolesql, $studentparams) = $DB->get_in_or_equal(
            $studentroleids,
            SQL_PARAMS_NAMED,
            'studentrole'
        );

        $baseparams = array_merge($studentparams, [
            'contextid' => $context->id,
            'courseid' => $course->id,
        ]);

        // Total de estudiantes con rol estudiante en el curso, sin contar usuarios eliminados.
        $totalstudents = (int)$DB->count_records_sql("
            SELECT COUNT(DISTINCT ra.userid)
              FROM {role_assignments} ra
              JOIN {user} u ON u.id = ra.userid
              JOIN {user_enrolments} ue ON ue.userid = ra.userid
              JOIN {enrol} e ON e.id = ue.enrolid
             WHERE ra.contextid = :contextid
               AND e.courseid = :courseid
               AND ra.roleid {$studentrolesql}
               AND u.deleted = 0
        ", $baseparams);

        // Importante: si no tiene estudiantes, no ocultamos para evitar falsos positivos.
        if ($totalstudents <= 0) {
            return [
                'status' => 'skipped_no_students',
                'courseid' => $courseid,
            ];
        }

        $activeparams = array_merge($baseparams, [
            'uestatusactive' => ENROL_USER_ACTIVE,
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
        ]);

        // Estudiantes activos reales: usuario activo + matrícula activa + instancia de matrícula activa.
        $activestudents = (int)$DB->count_records_sql("
            SELECT COUNT(DISTINCT ra.userid)
              FROM {role_assignments} ra
              JOIN {user} u ON u.id = ra.userid
              JOIN {user_enrolments} ue ON ue.userid = ra.userid
              JOIN {enrol} e ON e.id = ue.enrolid
             WHERE ra.contextid = :contextid
               AND e.courseid = :courseid
               AND ra.roleid {$studentrolesql}
               AND u.deleted = 0
               AND u.suspended = 0
               AND ue.status = :uestatusactive
               AND e.status = :enrolenabled
        ", $activeparams);

        if ($activestudents > 0) {
            return [
                'status' => 'skipped_has_active_students',
                'courseid' => $courseid,
                'totalstudents' => $totalstudents,
                'activestudents' => $activestudents,
            ];
        }

        $transaction = $DB->start_delegated_transaction();

        $coursehidden = false;
        if ((int)$course->visible === 1) {
            course_change_visibility($course->id, false);
            $coursehidden = true;
        }

        $suspendedteachers = self::suspend_course_teachers($course->id, $context->id);

        $transaction->allow_commit();

        return [
            'status' => 'closed',
            'courseid' => $courseid,
            'shortname' => $course->shortname,
            'totalstudents' => $totalstudents,
            'activestudents' => $activestudents,
            'coursehidden' => $coursehidden,
            'suspendedteachers' => $suspendedteachers,
        ];
    }

    /**
     * Define si el curso es de mentoría.
     * Aquí puedes ajustar la regla según tu instancia:
     * - por categoría,
     * - por prefijo de shortname,
     * - por idnumber,
     * - o por nombre.
     */
    private static function is_mentoring_course(\stdClass $course): bool {
        // Opción recomendada: configurar IDs de categorías de mentoría separados por coma.
        // Ejemplo setting: 12,15,20
        $configuredcategories = trim((string)get_config('local_seguimientoacademico_v2', 'mentorcategoryids'));

        if ($configuredcategories !== '') {
            $categoryids = array_filter(array_map('trim', explode(',', $configuredcategories)));
            if (in_array((string)$course->category, $categoryids, true)) {
                return true;
            }
        }

        // Respaldo por shortname/idnumber/nombre.
        // Ajusta estos patrones a tu estándar real.
        $text = strtolower(
            $course->shortname . ' ' .
            $course->fullname . ' ' .
            $course->idnumber
        );

        return (
            strpos($text, 'mentoria') !== false ||
            strpos($text, 'mentoría') !== false ||
            strpos($text, 'mentor') !== false
        );
    }

    /**
     * Suspende docentes dentro del curso.
     * No suspende el usuario global de Moodle, solo su matrícula en ese curso.
     */
    private static function suspend_course_teachers(int $courseid, int $contextid): int {
        global $DB;

        $teacherroleids = self::get_role_ids(['editingteacher', 'teacher']);

        if (empty($teacherroleids)) {
            return 0;
        }

        list($teacherrolesql, $teacherparams) = $DB->get_in_or_equal(
            $teacherroleids,
            SQL_PARAMS_NAMED,
            'teacherrole'
        );

        $params = array_merge($teacherparams, [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'suspended' => ENROL_USER_SUSPENDED,
        ]);

        $teacherenrolments = $DB->get_records_sql("
            SELECT ue.id,
                   ue.userid,
                   ue.enrolid,
                   e.enrol
              FROM {role_assignments} ra
              JOIN {user_enrolments} ue ON ue.userid = ra.userid
              JOIN {enrol} e ON e.id = ue.enrolid
             WHERE ra.contextid = :contextid
               AND e.courseid = :courseid
               AND ra.roleid {$teacherrolesql}
               AND ue.status <> :suspended
        ", $params);

        if (empty($teacherenrolments)) {
            return 0;
        }

        $instances = enrol_get_instances($courseid, false);
        $suspendedcount = 0;

        foreach ($teacherenrolments as $ue) {
            if (empty($instances[$ue->enrolid])) {
                continue;
            }

            $plugin = enrol_get_plugin($ue->enrol);
            if (!$plugin) {
                continue;
            }

            $plugin->update_user_enrol(
                $instances[$ue->enrolid],
                $ue->userid,
                ENROL_USER_SUSPENDED
            );

            $suspendedcount++;
        }

        return $suspendedcount;
    }

    private static function get_role_ids(array $shortnames): array {
        global $DB;

        list($rolesql, $params) = $DB->get_in_or_equal($shortnames, SQL_PARAMS_NAMED, 'roleshortname');

        return $DB->get_fieldset_sql("
            SELECT id
              FROM {role}
             WHERE shortname {$rolesql}
        ", $params);
    }
}