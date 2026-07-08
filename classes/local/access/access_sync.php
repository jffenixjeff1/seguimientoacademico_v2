<?php
namespace local_seguimientoacademico_v2\local\access;

defined('MOODLE_INTERNAL') || die();

class access_sync {

    /**
     * Reconstruye completamente la tabla de accesos dinámicos al reporte.
     */
    public static function sync(): void {
        global $DB;

        $enabled = (int) get_config('local_seguimientoacademico_v2', 'accesssyncenabled');
        $position = (int) get_config('local_seguimientoacademico_v2', 'accesssegmentposition');
        $segmentvalue = trim((string) get_config('local_seguimientoacademico_v2', 'accesssegmentvalue'));
        $enrolmethod = trim((string) get_config('local_seguimientoacademico_v2', 'accessenrolmethod'));
        $roleshortname = trim((string) get_config('local_seguimientoacademico_v2', 'accessroleshortname'));

        if (!$enabled) {
            $DB->delete_records('local_sega2_report_access');
            mtrace('[seguimientoacademico_v2] Acceso dinámico deshabilitado. Tabla de accesos limpiada.');
            return;
        }

        if ($position <= 0 || $segmentvalue === '' || $enrolmethod === '' || $roleshortname === '') {
            $DB->delete_records('local_sega2_report_access');
            mtrace('[seguimientoacademico_v2] Configuración incompleta de acceso dinámico. Tabla de accesos limpiada.');
            return;
        }

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => $roleshortname]);
        if ($roleid <= 0) {
            $DB->delete_records('local_sega2_report_access');
            mtrace('[seguimientoacademico_v2] No se encontró el rol configurado para acceso dinámico. Tabla de accesos limpiada.');
            return;
        }

        $courses = $DB->get_records_select(
            'course',
            'id > 1 AND visible = 1 AND shortname IS NOT NULL AND shortname <> ?',
            [''],
            'id ASC',
            'id, shortname'
        );

        $matchedcourses = [];
        $expectedsegment = self::normalize_value($segmentvalue);

        foreach ($courses as $course) {
            $segment = self::get_segment_by_position((string) $course->shortname, $position);
            if ($segment === '') {
                continue;
            }

            if (self::normalize_value($segment) === $expectedsegment) {
                $matchedcourses[(int) $course->id] = [
                    'shortname' => (string) $course->shortname,
                    'matchedsegment' => $segment,
                ];
            }
        }

        $transaction = $DB->start_delegated_transaction();

        // Siempre reconstruimos para evitar permisos huérfanos.
        $DB->delete_records('local_sega2_report_access');

        if (empty($matchedcourses)) {
            $transaction->allow_commit();
            mtrace('[seguimientoacademico_v2] No se encontraron cursos que coincidan con el segmento configurado.');
            return;
        }

        list($in, $params) = $DB->get_in_or_equal(array_keys($matchedcourses), SQL_PARAMS_NAMED, 'crs');
        $params['enrolmethod'] = $enrolmethod;
        $params['roleid'] = $roleid;
        $params['contextlevel'] = CONTEXT_COURSE;

        $sql = "SELECT DISTINCT
                       u.id AS userid,
                       c.id AS courseid
                  FROM {course} c
                  JOIN {enrol} e
                    ON e.courseid = c.id
                   AND e.status = 0
                   AND e.enrol = :enrolmethod
                  JOIN {user_enrolments} ue
                    ON ue.enrolid = e.id
                   AND ue.status = 0
                  JOIN {user} u
                    ON u.id = ue.userid
                   AND u.deleted = 0
                   AND u.suspended = 0
                  JOIN {context} ctx
                    ON ctx.instanceid = c.id
                   AND ctx.contextlevel = :contextlevel
                  JOIN {role_assignments} ra
                    ON ra.contextid = ctx.id
                   AND ra.userid = u.id
                   AND ra.roleid = :roleid
                 WHERE c.id $in
                   AND c.visible = 1
              ORDER BY c.id, u.id";

        $rows = $DB->get_records_sql($sql, $params);

        $now = time();
        $inserted = 0;

        foreach ($rows as $row) {
            $courseid = (int) $row->courseid;
            $userid = (int) $row->userid;

            if (empty($matchedcourses[$courseid])) {
                continue;
            }

            $record = (object) [
                'userid' => $userid,
                'courseid' => $courseid,
                'roleid' => $roleid,
                'shortname' => $matchedcourses[$courseid]['shortname'],
                'matchedsegment' => $matchedcourses[$courseid]['matchedsegment'],
                'enrolmethod' => $enrolmethod,
                'active' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ];

            $DB->insert_record('local_sega2_report_access', $record);
            $inserted++;
        }

        $transaction->allow_commit();

        mtrace('[seguimientoacademico_v2] Acceso dinámico sincronizado. Cursos coincidentes: ' .
            count($matchedcourses) . ' | Accesos insertados: ' . $inserted);
    }

    /**
     * Devuelve true si el usuario tiene acceso dinámico activo al reporte.
     */
    public static function user_has_report_access(int $userid): bool {
        global $DB;

        if ($userid <= 0) {
            return false;
        }

        return $DB->record_exists('local_sega2_report_access', [
            'userid' => $userid,
            'active' => 1
        ]);
    }

    /**
     * Devuelve true si el usuario puede acceder al reporte completo.
     */
    public static function user_can_access_report(int $userid, \context_system $context): bool {
        if ($userid <= 0) {
            return false;
        }

        if (is_siteadmin($userid)) {
            return true;
        }

        if (has_capability('local/seguimientoacademico_v2:viewall', $context, $userid)) {
            return true;
        }

        return self::user_has_report_access($userid);
    }

    /**
     * Devuelve los courseid autorizados para un usuario.
     */
    public static function get_user_courseids(int $userid): array {
        global $DB;

        if ($userid <= 0) {
            return [];
        }

        $records = $DB->get_records(
            'local_sega2_report_access',
            ['userid' => $userid, 'active' => 1],
            'courseid ASC',
            'courseid'
        );

        $courseids = [];
        foreach ($records as $record) {
            $courseids[] = (int) $record->courseid;
        }

        return $courseids;
    }

    /**
     * Valida si el shortname del curso coincide con la configuración.
     */
    public static function course_matches_configured_segment(string $shortname): bool {
        $enabled = (int) get_config('local_seguimientoacademico_v2', 'accesssyncenabled');
        $position = (int) get_config('local_seguimientoacademico_v2', 'accesssegmentposition');
        $segmentvalue = trim((string) get_config('local_seguimientoacademico_v2', 'accesssegmentvalue'));

        if (!$enabled || $position <= 0 || $segmentvalue === '' || trim($shortname) === '') {
            return false;
        }

        $segment = self::get_segment_by_position($shortname, $position);
        if ($segment === '') {
            return false;
        }

        return self::normalize_value($segment) === self::normalize_value($segmentvalue);
    }

    /**
     * Obtiene un segmento del shortname usando posición humana (1,2,3...).
     * Ignora segmentos vacíos causados por barras consecutivas o barra final.
     * Ejemplo: QUI/65/MENT01/ -> posición 3 = MENT01.
     */
    private static function get_segment_by_position(string $shortname, int $position): string {
        $parts = explode('/', $shortname);
        $parts = array_map('trim', $parts);
        $parts = array_values(array_filter($parts, function($part) {
            return $part !== '';
        }));

        $index = $position - 1;
        return $parts[$index] ?? '';
    }

    /**
     * Normaliza para comparación segura.
     */
    private static function normalize_value(string $value): string {
        return \core_text::strtoupper(trim($value));
    }
}