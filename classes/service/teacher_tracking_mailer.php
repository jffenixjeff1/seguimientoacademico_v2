<?php
namespace local_seguimientoacademico_v2\service;

defined('MOODLE_INTERNAL') || die();

class teacher_tracking_mailer {

    public static function send(): array {
        global $CFG;

        require_once($CFG->libdir . '/moodlelib.php');
        require_once($CFG->libdir . '/weblib.php');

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
        $subject = self::get_mail_subject();

        $sent = 0;

        foreach ($recipients as $email) {
            $touser = self::build_external_user($email);
            $username = self::get_username_from_email($email);

            $bodyhtml = self::get_mail_body_html($username, (int)$csvinfo['records']);
            $messagetext = self::build_plain_message($bodyhtml);
            $messagehtml = self::build_html_message($bodyhtml);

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

        $username = self::get_username_from_email($email);

        $user = new \stdClass();
        $user->id = -99;
        $user->email = $email;
        $user->username = $username;
        $user->firstname = $username;
        $user->lastname = 'Reporte docente';

        // Campos adicionales para evitar advertencias de fullname() en Moodle.
        $user->firstnamephonetic = '';
        $user->lastnamephonetic = '';
        $user->middlename = '';
        $user->alternatename = '';

        $user->maildisplay = true;
        $user->mailformat = FORMAT_HTML;
        $user->deleted = 0;
        $user->suspended = 0;
        $user->auth = 'manual';
        $user->confirmed = 1;
        $user->mnethostid = $CFG->mnet_localhost_id ?? 1;
        $user->lang = current_language();
        $user->timezone = '99';

        return $user;
    }

    private static function get_username_from_email(string $email): string {
        $email = trim($email);

        if ($email === '') {
            return 'usuario';
        }

        $parts = explode('@', $email);
        $username = trim($parts[0] ?? '');

        if ($username === '') {
            return 'usuario';
        }

        return $username;
    }

    private static function get_mail_subject(): string {
        $subject = trim((string)get_config('local_seguimientoacademico_v2', 'teachermail_subject'));

        if ($subject === '') {
            $subject = 'Reporte semanal de seguimiento académico docente';
        }

        return $subject;
    }

    private static function get_mail_body_html(string $username, int $records): string {
        $bodyhtml = trim((string)get_config('local_seguimientoacademico_v2', 'teachermail_body'));

        if ($bodyhtml === '') {
            $bodyhtml = self::get_default_body_html();
        }

        $vars = [
            '{{usuario}}' => s($username),
            '{{registros}}' => s((string)$records),
            '{{fecha}}' => s(userdate(time(), '%d/%m/%Y %H:%M')),
        ];

        return str_replace(array_keys($vars), array_values($vars), $bodyhtml);
    }

    private static function get_default_body_html(): string {
        return '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . 'Estimado/a <b>{{usuario}}</b>,'
            . '</p>'

            . '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . 'Se remite adjunto el <b>reporte semanal de seguimiento académico docente</b> en formato CSV.'
            . '</p>'

            . '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . 'El archivo contiene información institucional sensible relacionada con el seguimiento académico de docentes y cursos registrados en la plataforma Moodle.'
            . '</p>'

            . '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . '<b>Total de registros exportados:</b> {{registros}}'
            . '</p>'

            . '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . 'Por favor, revise la información contenida en el archivo adjunto y utilícela únicamente para fines de análisis, control y seguimiento académico institucional.'
            . '</p>'

            . '<p style="font-family:sans-serif; font-size:14px; font-weight:normal;">'
            . '<b>Importante:</b> La información enviada es confidencial y no debe ser compartida con personas no autorizadas.'
            . '</p>';
    }

    private static function build_plain_message(string $bodyhtml): string {
        $bodytext = html_to_text($bodyhtml);

        return $bodytext . "\n\n"
            . "Atentamente,\n\n"
            . "Pontificia Universidad Católica del Ecuador\n\n"
            . "---\n\n"
            . "NOTA: La información contenida en este correo electrónico es confidencial y sólo puede ser utilizada por el destinatario al cual está dirigido.\n\n"
            . "### No responda a este correo electrónico, es un envío automático. ###";
    }

    private static function get_mail_logo_url(): string {
        global $CFG;

        $context = \context_system::instance();
        $fs = get_file_storage();

        $files = $fs->get_area_files(
            $context->id,
            'local_seguimientoacademico_v2',
            'teachermail_logo',
            0,
            'timemodified DESC',
            false
        );

        if (empty($files)) {
            mtrace('[seguimientoacademico_v2] No se encontró logo configurado para el correo.');
            return '';
        }

        $file = reset($files);

        if (!$file || $file->is_directory()) {
            mtrace('[seguimientoacademico_v2] El logo configurado no es válido.');
            return '';
        }

        mtrace('[seguimientoacademico_v2] Logo encontrado: ' . $file->get_filename());
        mtrace('[seguimientoacademico_v2] Logo mimetype: ' . $file->get_mimetype());

        // URL pública para que Gmail/Outlook puedan cargar el logo sin sesión de Moodle.
        $url = rtrim($CFG->wwwroot, '/') . '/local/seguimientoacademico_v2/logo.php?v=' . $file->get_timemodified();

        mtrace('[seguimientoacademico_v2] URL pública del logo para correo: ' . $url);

        return $url;
    }

    private static function build_header_html(): string {
        $logourl = self::get_mail_logo_url();

        if ($logourl !== '') {
            mtrace('[seguimientoacademico_v2] Se usará logo configurado en el correo.');

            return '<div style="background:#ffffff; padding:10px 14px; border-radius:4px; display:inline-block;">
                        <img aria-label="Pontificia Universidad Católica del Ecuador"
                             title="Pontificia Universidad Católica del Ecuador"
                             alt="Pontificia Universidad Católica del Ecuador"
                             src="' . s($logourl) . '"
                             style="display:block; text-decoration:none; border-width:0; outline:none; max-width:420px; height:auto;"
                             width="420">
                    </div>';
        }

        mtrace('[seguimientoacademico_v2] No hay logo configurado. Se usará texto institucional.');

        return '<div style="font-size:24px; color:#ffffff; font-weight:bold; line-height:1.35;">
                    Pontificia Universidad<br>Católica del Ecuador
                </div>';
    }

    private static function build_html_message(string $bodyhtml): string {
        global $OUTPUT;

        $context = [
            'headerhtml' => self::build_header_html(),
            'bodyhtml' => $bodyhtml,
        ];

        return $OUTPUT->render_from_template(
            'local_seguimientoacademico_v2/teacher_tracking_email',
            $context
        );
    }

    private static function build_csv_file(): array {
        global $DB;

        $table = self::get_teacher_tracking_table();

        if ($table === '') {
            return [
                'filepath' => '',
                'filename' => '',
                'records' => 0,
            ];
        }

        $sql = "
            SELECT *
              FROM {" . $table . "}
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
        mtrace('Archivo: ' . $filepath);
        mtrace('Registros exportados: ' . $records);

        return [
            'filepath' => $filepath,
            'filename' => $filename,
            'records' => $records,
        ];
    }

    private static function get_teacher_tracking_table(): string {
        global $DB;

        $tablename = 'local_sega2_teacher_snap';

        $dbman = $DB->get_manager();
        $table = new \xmldb_table($tablename);

        if ($dbman->table_exists($table)) {
            mtrace('Tabla de seguimiento docente encontrada: ' . $tablename);
            return $tablename;
        }

        mtrace('No se encontró la tabla de seguimiento docente: ' . $tablename);

        return '';
    }
}