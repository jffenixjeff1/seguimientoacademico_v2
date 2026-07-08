<?php
namespace local_seguimientoacademico_v2\task;

defined('MOODLE_INTERNAL') || die();

class build_teacher_tracking_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return 'Construir snapshot de seguimiento docente';
    }

    public function execute(): void {
        global $CFG;

        mtrace('[seguimientoacademico_v2] Ejecutando tarea build_teacher_tracking_task...');

        try {
            $enabled = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingenabled');

            mtrace('[seguimientoacademico_v2] teachertrackingenabled = ' . $enabled);

            if (!$enabled) {
                mtrace('[seguimientoacademico_v2] Seguimiento docente deshabilitado.');
                return;
            }

            $configuredday = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingday');
            $configuredhour = (int)get_config('local_seguimientoacademico_v2', 'teachertrackinghour');
            $configuredminute = (int)get_config('local_seguimientoacademico_v2', 'teachertrackingminute');

            $today = (int)date('w');
            $hour = (int)date('G');
            $minute = (int)date('i');

            mtrace('[seguimientoacademico_v2] Día actual servidor: ' . $today);
            mtrace('[seguimientoacademico_v2] Hora actual servidor: ' . $hour);
            mtrace('[seguimientoacademico_v2] Minuto actual servidor: ' . $minute);

            mtrace('[seguimientoacademico_v2] Día configurado: ' . $configuredday);
            mtrace('[seguimientoacademico_v2] Hora configurada: ' . $configuredhour);
            mtrace('[seguimientoacademico_v2] Minuto configurado: ' . $configuredminute);

            $force = false;

            if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
                $envforce = getenv('SEGA_FORCE_TEACHER_TRACKING');
                if ($envforce === '1') {
                    $force = true;
                    mtrace('[seguimientoacademico_v2] Ejecución forzada habilitada por SEGA_FORCE_TEACHER_TRACKING=1.');
                }
            }

            if (!$force && ($today !== $configuredday || $hour !== $configuredhour || $minute !== $configuredminute)) {
                mtrace('[seguimientoacademico_v2] No corresponde ejecutar seguimiento docente en este momento.');
                return;
            }

            $runkey = date('Ymd') . '_' . $configuredhour . '_' . $configuredminute;
            $lastrun = (string)get_config('local_seguimientoacademico_v2', 'teachertrackinglastrun');

            mtrace('[seguimientoacademico_v2] Runkey actual: ' . $runkey);
            mtrace('[seguimientoacademico_v2] Última ejecución registrada: ' . $lastrun);

            if (!$force && $lastrun === $runkey) {
                mtrace('[seguimientoacademico_v2] El seguimiento docente ya fue ejecutado en este horario.');
                return;
            }

            $builderfile = $CFG->dirroot . '/local/seguimientoacademico_v2/classes/local/teacher_tracking_builder.php';

            mtrace('[seguimientoacademico_v2] Validando archivo builder: ' . $builderfile);

            if (file_exists($builderfile)) {
                require_once($builderfile);
                mtrace('[seguimientoacademico_v2] Archivo teacher_tracking_builder.php cargado correctamente.');
            } else {
                mtrace('[seguimientoacademico_v2] ADVERTENCIA: No existe el archivo teacher_tracking_builder.php en la ruta indicada.');
                mtrace('[seguimientoacademico_v2] Moodle intentará cargar la clase por autoload.');
            }

            $builderclass = '\\local_seguimientoacademico_v2\\local\\teacher_tracking_builder';

            if (!class_exists($builderclass)) {
                throw new \moodle_exception(
                    'No se encontró la clase ' . $builderclass . '. Verifica que exista el archivo classes/local/teacher_tracking_builder.php y que el namespace sea correcto.'
                );
            }

            if (!method_exists($builderclass, 'build')) {
                throw new \moodle_exception(
                    'La clase ' . $builderclass . ' existe, pero no tiene el método build().'
                );
            }

            mtrace('[seguimientoacademico_v2] Iniciando construcción de seguimiento docente...');

            $result = $builderclass::build();

            if (!is_array($result)) {
                mtrace('[seguimientoacademico_v2] ADVERTENCIA: El builder no devolvió un arreglo. Se usará resultado por defecto.');
                $result = [];
            }

            $courses = isset($result['courses']) ? (int)$result['courses'] : 0;
            $records = isset($result['records']) ? (int)$result['records'] : 0;

            set_config('teachertrackinglastrun', $runkey, 'local_seguimientoacademico_v2');

            mtrace('[seguimientoacademico_v2] Seguimiento docente finalizado.');
            mtrace('[seguimientoacademico_v2] Cursos procesados: ' . $courses);
            mtrace('[seguimientoacademico_v2] Registros generados: ' . $records);

        } catch (\Throwable $e) {
            mtrace('[seguimientoacademico_v2] ERROR en build_teacher_tracking_task');
            mtrace('[seguimientoacademico_v2] Mensaje: ' . $e->getMessage());
            mtrace('[seguimientoacademico_v2] Archivo: ' . $e->getFile());
            mtrace('[seguimientoacademico_v2] Línea: ' . $e->getLine());
            mtrace('[seguimientoacademico_v2] Código: ' . $e->getCode());
            mtrace('[seguimientoacademico_v2] Trace completo:');
            mtrace($e->getTraceAsString());

            throw $e;
        }
    }
}