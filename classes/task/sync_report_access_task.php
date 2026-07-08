<?php
namespace local_seguimientoacademico_v2\task;

defined('MOODLE_INTERNAL') || die();

class sync_report_access_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_sync_report_access', 'local_seguimientoacademico_v2');
    }

    public function execute() {
        try {
            \local_seguimientoacademico_v2\local\access\access_sync::sync();
            mtrace('[seguimientoacademico_v2] Sincronización de accesos al reporte ejecutada correctamente.');
        } catch (\Throwable $e) {
            mtrace('[seguimientoacademico_v2] ERROR en sincronización de accesos al reporte: ' . $e->getMessage());
            throw $e;
        }
    }
}