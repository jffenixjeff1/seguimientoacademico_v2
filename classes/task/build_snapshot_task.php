<?php
namespace local_seguimientoacademico_v2\task;

defined('MOODLE_INTERNAL') || die();

class build_snapshot_task extends \core\task\scheduled_task {

    public function get_name(): string {
        return get_string('task_build_snapshot', 'local_seguimientoacademico_v2');
    }

    public function execute() {
        $runid = 0;

        if (!get_config('local_seguimientoacademico_v2', 'enabled')) {
            mtrace('[seguimientoacademico_v2] Plugin deshabilitado (enabled=0).');
            return;
        }

        $daycfg  = (int) get_config('local_seguimientoacademico_v2', 'run_dayofweek');
        $hourcfg = (int) get_config('local_seguimientoacademico_v2', 'run_hour');
        $mincfg  = (int) get_config('local_seguimientoacademico_v2', 'run_minute');

        if ($daycfg < 1 || $daycfg > 7) {
            $daycfg = 1;
        }
        if ($hourcfg < 0 || $hourcfg > 23) {
            $hourcfg = 2;
        }
        if ($mincfg < 0 || $mincfg > 59) {
            $mincfg = 0;
        }

        $tz  = new \DateTimeZone('America/Guayaquil');
        $now = new \DateTime('now', $tz);

        $day  = (int) $now->format('N');
        $hour = (int) $now->format('G');
        $min  = (int) $now->format('i');

        if ($day !== $daycfg || $hour !== $hourcfg) {
            mtrace("[seguimientoacademico_v2] No corresponde día/hora. Ahora={$day} {$hour}:{$min} / Config={$daycfg} {$hourcfg}:{$mincfg}. Se omite.");
            return;
        }

        $tolerance = 10;
        if ($min < $mincfg || $min >= ($mincfg + $tolerance)) {
            mtrace("[seguimientoacademico_v2] Fuera de ventana de minutos. Ahora={$hour}:{$min} / Config={$hourcfg}:{$mincfg} (+{$tolerance}m). Se omite.");
            return;
        }

        $windowkey = $now->format('Ymd') . '-' . $daycfg . '-' . sprintf('%02d%02d', $hourcfg, $mincfg);

        $lastrun = (string) get_config('local_seguimientoacademico_v2', 'last_run_window');
        if ($lastrun === $windowkey) {
            mtrace('[seguimientoacademico_v2] Ya ejecutado en esta ventana. Se omite.');
            return;
        }

        try {
            $runid = $this->start_run();

            set_config('last_run_window', $windowkey, 'local_seguimientoacademico_v2');

            \local_seguimientoacademico_v2\local\snapshot\snapshot_builder::build_weekly();

            $this->finish_run($runid, 'ok', 0);
            mtrace('[seguimientoacademico_v2] Snapshot OK.');
        } catch (\Throwable $e) {
            mtrace('[seguimientoacademico_v2] ERROR: ' . $e->getMessage());

            if (!empty($runid)) {
                $this->finish_run($runid, 'error', 1, $e->getTraceAsString());
            }

            set_config('last_run_window', '', 'local_seguimientoacademico_v2');
        }
    }

    private function start_run(): int {
        global $DB;

        $rec = (object) [
            'timestart' => time(),
            'timeend' => 0,
            'coursesprocessed' => 0,
            'usersprocessed' => 0,
            'errors' => 0,
            'status' => 'running',
            'notes' => null,
        ];

        return (int) $DB->insert_record('local_sega2_run', $rec);
    }

    private function finish_run(int $runid, string $status, int $errors = 0, ?string $notes = null): void {
        global $DB;

        $rec = $DB->get_record('local_sega2_run', ['id' => $runid], '*', MUST_EXIST);
        $rec->timeend = time();
        $rec->status = $status;
        $rec->errors = $errors;
        $rec->notes = $notes;

        $DB->update_record('local_sega2_run', $rec);
    }
}