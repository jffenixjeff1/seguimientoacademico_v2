<?php
namespace local_seguimientoacademico_v2\service;

defined('MOODLE_INTERNAL') || die();

class teacher_tracking_mailer {

    public static function send(): array {
        global $CFG;

        require_once($CFG->libdir . '/moodlelib.php');

        $recipients = self::get_recipients();

        if (empty($recipients)) {
            return [
                'sent' => false,
                'message' => 'No existen destinatarios configurados.',
                'recipients' => 0,
                'records' => 0,
            ];
        }

        $csvinfo = self::build_csv_file();

        if (empty($csvinfo['filepath']) || empty($csvinfo['records'])) {
            return [
                'sent' => false,
                'message' => 'No existen registros para exportar en el seguimiento docente.',
                'recipients' => count($recipients),
                'records' => 0,
            ];
        }

        $supportuser = \core_user::get_support_user();

        $subject = 'Reporte semanal de seguimiento docente';

        $messagetext = "Estimados,\n\n"
            . "Se adjunta el reporte semanal de seguimiento docente en formato CSV.\n\n"
            . "Saludos.";

        $messagehtml = '<p>Estimados,</p>'
            . '<p>Se adjunta el reporte semanal de seguimiento docente en formato CSV.</p>'
            . '<p>Saludos.</p>';

        $sent = 0;

        foreach ($recipients as $email) {
            $touser = self::build_external_user($email);

            $ok = email_to_user(
                $touser,
                $supportuser,
                $subject,
                $messagetext,
                $messagehtml,
                $csvinfo['filepath'],
                $csvinfo['filename']
            );

            if ($ok) {
                $sent++;
                mtrace('Correo enviado a: ' . $email);
            } else {
                mtrace('No se pudo enviar el correo a: ' . $email);
            }
        }

        if (!empty($csvinfo['filepath']) && file_exists($csvinfo['filepath'])) {
            @unlink($csvinfo['filepath']);
        }

        return [
            'sent' => $sent > 0,
            'message' => $sent > 0 ? 'Enviado correctamente.' : 'No se pudo enviar a ningún destinatario.',
            'recipients' => $sent,
            'records' => (int)$csvinfo['records'],
        ];
    }

    private static function get_recipients(): array {
        $count = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingmailrecipientcount');

        if ($count < 1) {
            $count = 1;
        }

        if ($count > 20) {
            $count = 20;
        }

        $emails = [];

        for ($i = 1; $i <= $count; $i++) {
            $email = trim((string)get_config('local_seguimientoacademico_v2', 'teachertrackingmailrecipient' . $i));

            if ($email === '') {
                continue;
            }

            if (!validate_email($email)) {
                mtrace('Correo inválido omitido: ' . $email);
                continue;
            }

            $emails[] = $email;
        }

        return array_values(array_unique($emails));
    }

    private static function build_external_user(string $email): \stdClass {
        global $CFG;

        $user = new \stdClass();
        $user->id = -99;
        $user->email = $email;
        $user->firstname = 'Destinatario';
        $user->lastname = 'Reporte docente';
        $user->maildisplay = true;
        $user->mailformat = FORMAT_HTML;
        $user->deleted = 0;
        $user->suspended = 0;
        $user->auth = 'manual';
        $user->confirmed = 1;
        $user->mnethostid = $CFG->mnet_localhost_id ?? 1;

        return $user;
    }

    private static function build_csv_file(): array {
        global $DB;

        $tablename = 'local_sega2_teacher_snap';

        $dbman = $DB->get_manager();
        $table = new \xmldb_table($tablename);

        if (!$dbman->table_exists($table)) {
            mtrace('No se encontró la tabla de seguimiento docente: ' . $tablename);

            return [
                'filepath' => '',
                'filename' => '',
                'records' => 0,
            ];
        }

        mtrace('Tabla de seguimiento docente encontrada: ' . $tablename);

        $sql = "
            SELECT *
              FROM {" . $tablename . "}
             WHERE iscurrent = 1
          ORDER BY nrc ASC, cedula ASC
        ";

        $rs = $DB->get_recordset_sql($sql);

        $tempdir = make_temp_directory('local_seguimientoacademico_v2');
        $filename = 'seguimiento_docente_' . date('Ymd_His') . '.csv';
        $filepath = $tempdir . '/' . $filename;

        $fp = fopen($filepath, 'w');

        if (!$fp) {
            $rs->close();

            return [
                'filepath' => '',
                'filename' => '',
                'records' => 0,
            ];
        }

        // BOM UTF-8 para que Excel abra correctamente tildes y caracteres especiales.
        fwrite($fp, "\xEF\xBB\xBF");

        fputcsv($fp, [
            'Cedula',
            'ID_banner',
            'NRC',
            'numero_actividades',
            'actividades_sin_calificar',
            'rubricas',
            'silabo',
            'estudiantes_sin_calificar',
            'detalle_rda_sin_calificar',
            'ultimo_ingreso_al_curso',
            'estado_calificacion',
        ]);

        $records = 0;

        foreach ($rs as $r) {
            $lastaccess = '';

            if (!empty($r->last_course_access)) {
                $lastaccess = userdate($r->last_course_access, '%d/%m/%Y %H:%M');
            }

            $estadocalificacion = ((int)$r->course_without_grades === 1)
                ? 'Sin notas registradas'
                : 'Con notas registradas';

            $detalle = '';

            if (isset($r->rda_missing_detail) && trim((string)$r->rda_missing_detail) !== '') {
                $detalle = $r->rda_missing_detail;
            }

            fputcsv($fp, [
                $r->cedula,
                $r->bannerid,
                $r->nrc,
                (int)$r->total_activities,
                (int)$r->ungraded_activities,
                (int)$r->rubric_activities,
                ((int)$r->syllabus_uploaded === 1) ? 'SI' : 'NO',
                (int)$r->ungraded_students,
                $detalle,
                $lastaccess,
                $estadocalificacion,
            ]);

            $records++;
        }

        $rs->close();
        fclose($fp);

        if ($records <= 0) {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }

            return [
                'filepath' => '',
                'filename' => '',
                'records' => 0,
            ];
        }

        mtrace('CSV generado correctamente.');
        mtrace('Archivo temporal: ' . $filepath);
        mtrace('Registros exportados: ' . $records);

        return [
            'filepath' => $filepath,
            'filename' => $filename,
            'records' => $records,
        ];
    }
}