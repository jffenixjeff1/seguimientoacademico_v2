<?php
namespace local_seguimientoacademico_v2\local\pdf;

defined('MOODLE_INTERNAL') || die();

class pdf_log_repository {

    public static function log_download(
        int $userid,
        string $reporttype,
        ?int $courseid,
        ?int $studentid,
        array $filters,
        string $filename
    ): int {
        global $DB;

        $rec = (object)[
            'userid'      => $userid,
            'reporttype'  => $reporttype,
            'courseid'    => $courseid,
            'studentid'   => $studentid,
            'filtersjson' => json_encode($filters, JSON_UNESCAPED_UNICODE),
            'filename'    => $filename,
            'timecreated' => time(),
        ];

        return (int)$DB->insert_record('local_sega2_pdf_log', $rec);
    }
}