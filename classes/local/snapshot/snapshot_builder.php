<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class snapshot_builder {

    private const USER_CHUNK = 300;

    public static function build_weekly(): void {
        $batchsize = (int)get_config('local_seguimientoacademico_v2', 'batchsize');

        if ($batchsize <= 0) {
            $batchsize = 50;
        }

        $maxgrade = (int)get_config('local_seguimientoacademico_v2', 'maxgrade');

        if ($maxgrade <= 0) {
            $maxgrade = 50;
        }

        $inactive_days = (int)get_config('local_seguimientoacademico_v2', 'inactive_days');

        if ($inactive_days <= 0) {
            $inactive_days = 7;
        }

        $now = time();

        // Limpieza global previa del snapshot.
        snapshot_repository::cleanup_deleted_courses();
        snapshot_repository::cleanup_hidden_courses();
        snapshot_repository::cleanup_courses_without_complete_banner();
        snapshot_repository::cleanup_invalid_users();
        snapshot_repository::cleanup_without_active_enrolments();

        $courseids = course_repository::get_visible_course_ids();

        if (empty($courseids)) {
            return;
        }

        $coursebuffer = [];

        foreach ($courseids as $courseid) {
            $coursebuffer[] = (int)$courseid;

            if (count($coursebuffer) >= $batchsize) {
                self::process_course_batch($coursebuffer, $now, $maxgrade, $inactive_days);
                $coursebuffer = [];
            }
        }

        if (!empty($coursebuffer)) {
            self::process_course_batch($coursebuffer, $now, $maxgrade, $inactive_days);
        }
    }

    private static function process_course_batch(array $courseids, int $now, int $maxgrade, int $inactive_days): void {
        foreach ($courseids as $courseid) {
            self::process_single_course((int)$courseid, $now, $maxgrade, $inactive_days);
        }
    }

    private static function process_single_course(int $courseid, int $now, int $maxgrade, int $inactive_days): void {
        $courseinfo = course_repository::get_course_info($courseid);

        if (!$courseinfo) {
            snapshot_repository::delete_snapshot_by_course($courseid);
            return;
        }

        $course_total_activities = course_repository::count_course_activities($courseid);

        // Desde aquí solo deben venir estudiantes activos con rol student.
        $userids = user_repository::get_enrolled_userids_fast($courseid);

        // Limpieza fuerte:
        // elimina del snapshot docentes, usuarios sin rol student, suspendidos,
        // eliminados o cualquier usuario que ya no sea estudiante activo del curso.
        user_repository::cleanup_non_student_snapshot_records($courseid);

        // Si ya no hay estudiantes válidos en el curso, eliminar snapshot viejo del curso.
        if (empty($userids)) {
            snapshot_repository::delete_snapshot_by_course($courseid);
            return;
        }

        // Borra del snapshot usuarios viejos que ya no deben estar en este curso.
        // Ahora $userids solo contiene estudiantes activos, por lo tanto docentes quedan fuera.
        snapshot_repository::cleanup_stale_course_users($courseid, $userids);

        $existmap = snapshot_repository::get_existing_snapshot_map($courseid);
        $userchunks = array_chunk($userids, self::USER_CHUNK);

        foreach ($userchunks as $chunk) {
            $usermap = user_repository::get_user_identity_map($chunk);
            $lastaccessmap = user_repository::get_lastaccess_map($courseid, $chunk);
            $donemap = activity_repository::get_done_activities_map_completion($courseid, $chunk);
            $rdamap = rda_repository::get_rda_grade_map((string)($courseinfo->nrc ?? ''), $chunk, $usermap);

            foreach ($chunk as $userid) {
                $userid = (int)$userid;

                $lastaccess = $lastaccessmap[$userid] ?? null;
                $hasaccess = !empty($lastaccess);

                $daysinactive = $hasaccess
                    ? (int)floor(($now - (int)$lastaccess) / 86400)
                    : 0;

                $studentdone = (int)($donemap[$userid] ?? 0);

                $pct = 0.0;

                if ($course_total_activities > 0) {
                    $pct = round(($studentdone / $course_total_activities) * 100, 2);
                }

                $cedula = $usermap[$userid]['cedula'] ?? null;
                $bannerid = $usermap[$userid]['bannerid'] ?? null;

                $rda1grade = $rdamap[$userid]['rda1_grade'] ?? null;
                $rda2grade = $rdamap[$userid]['rda2_grade'] ?? null;
                $rda3grade = $rdamap[$userid]['rda3_grade'] ?? null;

                $status = status_calculator::calc_status(
                    $hasaccess,
                    $daysinactive,
                    $inactive_days,
                    $rda1grade,
                    $rda2grade,
                    $rda3grade,
                    $course_total_activities,
                    $studentdone
                );

                $rec = (object)[
                    'courseid' => $courseid,
                    'userid' => $userid,

                    'course_visible' => (int)$courseinfo->visible,
                    'categoryid' => (int)$courseinfo->categoryid,
                    'categoryname' => $courseinfo->categoryname,
                    'nrc' => $courseinfo->nrc,

                    'cedula' => $cedula,
                    'bannerid' => $bannerid,

                    'lastaccess' => $lastaccess,
                    'days_inactive' => $daysinactive,
                    'course_total_activities' => $course_total_activities,
                    'student_done_activities' => $studentdone,
                    'student_progress_pct' => $pct,
                    'course_total_grade' => null,
                    'exceeds_max_grade' => 0,

                    'rda1_grade' => $rda1grade,
                    'rda1_activities' => 0,
                    'rda2_grade' => $rda2grade,
                    'rda2_activities' => 0,
                    'rda3_grade' => $rda3grade,
                    'rda3_activities' => 0,

                    'status' => $status,
                    'timecalculated' => $now,
                ];

                if (isset($existmap[$userid])) {
                    $rec->id = $existmap[$userid];
                    snapshot_repository::update_snapshot_record($rec);
                } else {
                    $newid = snapshot_repository::insert_snapshot_record($rec);
                    $existmap[$userid] = (int)$newid;
                }
            }
        }
    }
}