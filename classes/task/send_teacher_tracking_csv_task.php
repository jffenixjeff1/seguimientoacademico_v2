<?php
namespace local_seguimientoacademico_v2\task;

defined('MOODLE_INTERNAL') || die();

class send_teacher_tracking_csv_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_send_teacher_tracking_csv', 'local_seguimientoacademico_v2');
    }

    public function execute(): void {
        try {
            $this->execute_task();
        } catch (\Throwable $e) {
            mtrace('');
            mtrace('================ ERROR EN ENVÍO CSV DOCENTE ================');
            mtrace('Mensaje: ' . $e->getMessage());
            mtrace('Archivo: ' . $e->getFile());
            mtrace('Línea: ' . $e->getLine());
            mtrace('Traza:');
            mtrace($e->getTraceAsString());
            mtrace('=============================================================');
            mtrace('');

            // Se vuelve a lanzar para que Moodle marque la tarea como Fallo.
            throw $e;
        }
    }

    private function execute_task(): void {
        global $CFG;

        $enabled = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingmailenabled');

        if (!$enabled) {
            mtrace('Envío automático del CSV docente deshabilitado.');
            return;
        }

        $configuredday = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingmailday');
        $configuredhour = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingmailhour');
        $configuredminute = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingmailminute');

        $today = (int)date('w');
        $hour = (int)date('G');
        $minute = (int)date('i');

        /*
         * Si no corresponde el día/hora/minuto configurado,
         * se retorna sin imprimir mtrace para no llenar los logs.
         */
        if ($today !== $configuredday || $hour !== $configuredhour || $minute !== $configuredminute) {
            return;
        }

        // Clave semanal para evitar envíos duplicados.
        $runkey = date('o') . '_W' . date('W') . '_D' . $configuredday . '_' . $configuredhour . '_' . $configuredminute;
        $lastrun = (string)get_config('local_seguimientoacademico_v2', 'teachertrackingmaillastrun');

        if ($lastrun === $runkey) {
            mtrace('El CSV docente ya fue enviado esta semana en este horario.');
            return;
        }

        /*
         * Ruta real según tu estructura actual:
         * classes/service/teacher_tracking_mailer.php
         */
        $mailerpath = $CFG->dirroot . '/local/seguimientoacademico_v2/classes/service/teacher_tracking_mailer.php';

        if (!file_exists($mailerpath)) {
            throw new \Exception('No existe el archivo requerido: ' . $mailerpath);
        }

        require_once($mailerpath);

        if (!class_exists('\local_seguimientoacademico_v2\service\teacher_tracking_mailer')) {
            throw new \Exception(
                'No existe la clase \local_seguimientoacademico_v2\service\teacher_tracking_mailer. ' .
                'Revise que el namespace del archivo teacher_tracking_mailer.php sea: namespace local_seguimientoacademico_v2\service;'
            );
        }

        mtrace('Iniciando envío automático del CSV de seguimiento docente...');

        $result = \local_seguimientoacademico_v2\service\teacher_tracking_mailer::send();

        if (empty($result['sent'])) {
            mtrace('No se envió el CSV docente.');
            mtrace('Motivo: ' . ($result['message'] ?? 'Sin detalle.'));
            return;
        }

        set_config('teachertrackingmaillastrun', $runkey, 'local_seguimientoacademico_v2');

        mtrace('CSV docente enviado correctamente.');
        mtrace('Destinatarios enviados: ' . (int)$result['recipients']);
        mtrace('Registros exportados: ' . (int)$result['records']);
    }
}