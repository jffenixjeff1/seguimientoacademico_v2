<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

/**
 * Verifica si la clase de acceso dinámico está disponible.
 */
function local_seguimientoacademico_v2_access_class_available(): bool {
    return class_exists('\local_seguimientoacademico_v2\local\access\access_sync');
}

/**
 * Verifica si un usuario puede acceder al reporte.
 */
function local_seguimientoacademico_v2_user_can_access_report(int $userid, context_system $context): bool {
    if ($userid <= 0) {
        return false;
    }

    if (is_siteadmin($userid)) {
        return true;
    }

    if (has_capability('local/seguimientoacademico_v2:viewall', $context, $userid)) {
        return true;
    }

    if (!local_seguimientoacademico_v2_access_class_available()) {
        return false;
    }

    return \local_seguimientoacademico_v2\local\access\access_sync::user_has_report_access($userid);
}

/**
 * Verifica si el curso coincide con la configuración del segmento.
 */
function local_seguimientoacademico_v2_course_matches_segment(string $shortname): bool {
    if (!local_seguimientoacademico_v2_access_class_available()) {
        return false;
    }

    return \local_seguimientoacademico_v2\local\access\access_sync::course_matches_configured_segment($shortname);
}

/**
 * Agrega el acceso al reporte en la navegación global.
 */
function local_seguimientoacademico_v2_extend_navigation(global_navigation $nav): void {
    global $USER;

    if (CLI_SCRIPT || during_initial_install()) {
        return;
    }

    if (!get_config('local_seguimientoacademico_v2', 'enabled')) {
        return;
    }

    if (!isloggedin() || isguestuser()) {
        return;
    }

    $context = context_system::instance();

    if (!local_seguimientoacademico_v2_user_can_access_report((int)$USER->id, $context)) {
        return;
    }

    $url = new moodle_url('/local/seguimientoacademico_v2/index.php');

    $node = navigation_node::create(
        get_string('pluginname', 'local_seguimientoacademico_v2'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_seguimientoacademico_v2_report',
        new pix_icon('i/report', '')
    );

    $nav->add_node($node);
}

/**
 * Agrega el acceso al reporte en la navegación de ajustes.
 */
function local_seguimientoacademico_v2_extend_settings_navigation(settings_navigation $settingsnav, context $context): void {
    global $USER;

    if (CLI_SCRIPT || during_initial_install()) {
        return;
    }

    if (!get_config('local_seguimientoacademico_v2', 'enabled')) {
        return;
    }

    if (!($context instanceof context_system)) {
        return;
    }

    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (!local_seguimientoacademico_v2_user_can_access_report((int)$USER->id, $context)) {
        return;
    }

    $url = new moodle_url('/local/seguimientoacademico_v2/index.php');

    $settingsnav->add(
        get_string('index_title', 'local_seguimientoacademico_v2'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'local_seguimientoacademico_v2_report'
    );
}

/**
 * Agrega el enlace del reporte dentro del curso.
 */
function local_seguimientoacademico_v2_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context_course $context
): void {
    global $USER;

    if (CLI_SCRIPT || during_initial_install()) {
        return;
    }

    if (!get_config('local_seguimientoacademico_v2', 'enabled')) {
        return;
    }

    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (empty($course->id) || (int)$course->id <= 1 || empty($course->shortname)) {
        return;
    }

    if (isset($course->visible) && (int)$course->visible !== 1) {
        return;
    }

    $systemcontext = context_system::instance();

    if (!local_seguimientoacademico_v2_user_can_access_report((int)$USER->id, $systemcontext)) {
        return;
    }

    if (!local_seguimientoacademico_v2_course_matches_segment((string)$course->shortname)) {
        return;
    }

    $url = new moodle_url('/local/seguimientoacademico_v2/index.php', [
        'tab' => 'seguimiento',
    ]);

    $node = navigation_node::create(
        get_string('coursereportlink', 'local_seguimientoacademico_v2'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_seguimientoacademico_v2_course_report',
        new pix_icon('i/report', '')
    );

    $navigation->add_node($node);
}

/**
 * Renderiza gráficos usados por el reporte.
 */
function seguimientoacademico_v2_render_chart(
    string $title,
    array $labels,
    array $values,
    string $charttype,
    array $colors = []
): string {
    global $OUTPUT;

    if (!in_array($charttype, ['pie', 'bar'])) {
        $charttype = 'pie';
    }

    if ($charttype === 'pie') {
        $chart = new \core\chart_pie();

        if (method_exists($chart, 'set_doughnut')) {
            $chart->set_doughnut(true);
        }

        $series = new \core\chart_series('Total', array_values($values));

        if (!empty($colors) && method_exists($series, 'set_colors')) {
            $series->set_colors($colors);
        }

        $chart->add_series($series);
        $chart->set_labels(array_values($labels));

    } else {
        $chart = new \core\chart_bar();
        $chart->set_labels(array_values($labels));

        $series = new \core\chart_series('Total', array_values($values));

        if (!empty($colors) && method_exists($series, 'set_colors')) {
            $series->set_colors($colors);
        }

        $chart->add_series($series);
    }

    $out = '';
    $out .= html_writer::start_div('card mb-4');
    $out .= html_writer::div('<strong>' . s($title) . '</strong>', 'card-header');
    $out .= html_writer::start_div('card-body');
    $out .= $OUTPUT->render($chart);
    $out .= html_writer::end_div();
    $out .= html_writer::end_div();

    return $out;
}

/**
 * logo plugin.
 */
function local_seguimientoacademico_v2_pluginfile(
    $course,
    $cm,
    $context,
    $filearea,
    $args,
    $forcedownload,
    array $options = []
) {
    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }

    if ($filearea !== 'teachermail_logo') {
        return false;
    }

    $itemid = 0;
    $filename = array_pop($args);

    if (!$filename) {
        return false;
    }

    $filepath = '/';

    if (!empty($args)) {
        $filepath = '/' . implode('/', $args) . '/';
    }

    $fs = get_file_storage();

    $file = $fs->get_file(
        $context->id,
        'local_seguimientoacademico_v2',
        $filearea,
        $itemid,
        $filepath,
        $filename
    );

    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, false, $options);
}

/**
 * Normaliza el día de la semana para tareas programadas.
 *
 * Moodle usa:
 * 0 = Domingo
 * 1 = Lunes
 * 2 = Martes
 * 3 = Miércoles
 * 4 = Jueves
 * 5 = Viernes
 * 6 = Sábado
 *
 * Algunos campos antiguos del plugin usan:
 * 1 = Lunes
 * 2 = Martes
 * 3 = Miércoles
 * 4 = Jueves
 * 5 = Viernes
 * 6 = Sábado
 * 7 = Domingo
 */
function local_seguimientoacademico_v2_normalise_task_dayofweek($value): int {
    $day = (int)$value;

    if ($day === 7) {
        return 0;
    }

    if ($day < 0 || $day > 6) {
        return 1;
    }

    return $day;
}


function local_seguimientoacademico_v2_normalise_task_hour($value, int $default = 0): int {
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    $hour = (int)$value;

    if ($hour < 0 || $hour > 23) {
        return $default;
    }

    return $hour;
}

function local_seguimientoacademico_v2_normalise_task_minute($value, int $default = 0): int {
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    $minute = (int)$value;

    if ($minute < 0 || $minute > 59) {
        return $default;
    }

    return $minute;
}


function local_seguimientoacademico_v2_get_scheduled_task_config(): array {
    return [
        [
            'classname' => '\local_seguimientoacademico_v2\task\build_snapshot_task',
            'enabled' => 'enabled',
            'day' => 'run_dayofweek',
            'hour' => 'run_hour',
            'minute' => 'run_minute',
            'defaultday' => 1,
            'defaulthour' => 2,
            'defaultminute' => 0,
        ],
        [
            'classname' => '\local_seguimientoacademico_v2\task\sync_report_access_task',
            'enabled' => 'accesssyncenabled',
            'day' => 'accesssyncday',
            'hour' => 'accesssynchour',
            'minute' => 'accesssyncminute',
            'defaultday' => 1,
            'defaulthour' => 2,
            'defaultminute' => 30,
        ],
        [
            'classname' => '\local_seguimientoacademico_v2\task\autosuspend_ment_students_task',
            'enabled' => 'autosuspendmentenabled',
            'day' => 'autosuspendmentday',
            'hour' => 'autosuspendmenthour',
            'minute' => 'autosuspendmentminute',
            'defaultday' => 1,
            'defaulthour' => 3,
            'defaultminute' => 0,
        ],
        [
            'classname' => '\local_seguimientoacademico_v2\task\build_teacher_tracking_task',
            'enabled' => 'teachertrackingenabled',
            'day' => 'teachertrackingday',
            'hour' => 'teachertrackinghour',
            'minute' => 'teachertrackingminute',
            'defaultday' => 1,
            'defaulthour' => 7,
            'defaultminute' => 0,
        ],
        [
            'classname' => '\local_seguimientoacademico_v2\task\send_teacher_tracking_csv_task',
            'enabled' => 'teachertrackingmailenabled',
            'day' => 'teachertrackingmailday',
            'hour' => 'teachertrackingmailhour',
            'minute' => 'teachertrackingmailminute',
            'defaultday' => 1,
            'defaulthour' => 8,
            'defaultminute' => 0,
        ],
    ];
}

/**
 * Sincroniza todas las tareas programadas del plugin con lo configurado en administración.
 *
 * Esta función se llamará desde settings.php usando:
 * $setting->set_updatedcallback('local_seguimientoacademico_v2_sync_scheduled_tasks_from_settings');
 */
function local_seguimientoacademico_v2_sync_scheduled_tasks_from_settings(): void {
    $component = 'local_seguimientoacademico_v2';

    foreach (local_seguimientoacademico_v2_get_scheduled_task_config() as $cfg) {
        try {
            $task = \core\task\manager::get_scheduled_task($cfg['classname']);

            if (!$task) {
                debugging(
                    'No se encontró la tarea programada: ' . $cfg['classname'],
                    DEBUG_DEVELOPER
                );
                continue;
            }

            $enabledraw = get_config($component, $cfg['enabled']);
            $enabled = (int)$enabledraw;

            $dayraw = get_config($component, $cfg['day']);
            $hourraw = get_config($component, $cfg['hour']);
            $minuteraw = get_config($component, $cfg['minute']);

            if ($dayraw === false || $dayraw === null || $dayraw === '') {
                $day = (int)$cfg['defaultday'];
            } else {
                $day = local_seguimientoacademico_v2_normalise_task_dayofweek($dayraw);
            }

            $hour = local_seguimientoacademico_v2_normalise_task_hour(
                $hourraw,
                (int)$cfg['defaulthour']
            );

            $minute = local_seguimientoacademico_v2_normalise_task_minute(
                $minuteraw,
                (int)$cfg['defaultminute']
            );

            $task->set_minute((string)$minute);
            $task->set_hour((string)$hour);
            $task->set_day('*');
            $task->set_month('*');
            $task->set_day_of_week((string)$day);
            $task->set_disabled($enabled ? 0 : 1);

            \core\task\manager::configure_scheduled_task($task);

        } catch (\Throwable $e) {
            debugging(
                'Error al sincronizar tarea programada ' . $cfg['classname'] . ': ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }
}