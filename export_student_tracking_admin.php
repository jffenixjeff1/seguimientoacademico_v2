<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();

// Solo administradores del sitio.
require_capability('moodle/site:config', $context);

global $DB;

raise_memory_limit(MEMORY_EXTRA);
\core_php_time_limit::raise(0);

$dbman = $DB->get_manager();
$tablecheck = new xmldb_table('local_sega2_snapshot');

if (!$dbman->table_exists($tablecheck)) {
    print_error('La tabla local_sega2_snapshot todavía no existe. Ejecuta la actualización del plugin.');
}

/**
 *
 * @param stdClass $record
 * @param array $fields
 * @param mixed $default
 * @return mixed
 */
function local_seguimientoacademico_v2_export_get_value(stdClass $record, array $fields, $default = '') {
    foreach ($fields as $field) {
        if (property_exists($record, $field)) {
            return $record->$field;
        }
    }

    return $default;
}

/**
 * Formatea una fecha Unix 
 *
 * @param mixed $value
 * @return string
 */
function local_seguimientoacademico_v2_export_format_date($value): string {
    if (empty($value) || !is_numeric($value)) {
        return '';
    }

    return userdate((int)$value, '%d/%m/%Y %H:%M');
}

/**
 * Formatea valores numéricos para CSV.
 *
 * @param mixed $value
 * @param int $decimals
 * @return string
 */
function local_seguimientoacademico_v2_export_format_number($value, int $decimals = 2): string {
    if ($value === null || $value === '') {
        return '';
    }

    if (!is_numeric($value)) {
        return (string)$value;
    }

    return number_format((float)$value, $decimals, '.', '');
}

// Verificar columnas reales de la tabla para evitar errores si algún campo no existe.
$columns = $DB->get_columns('local_sega2_snapshot');

// WHERE dinámico.
$where = [];
$params = [];

if (isset($columns['iscurrent'])) {
    $where[] = 'iscurrent = :iscurrent';
    $params['iscurrent'] = 1;
}

if (empty($where)) {
    $where[] = '1 = 1';
}

$wheresql = implode(' AND ', $where);

// ORDER BY dinámico 
$orderby = [];

foreach ([
    'categoryname',
    'category',
    'nrc',
    'coursename',
    'coursefullname',
    'studentname',
    'studentfullname',
    'lastname',
    'firstname',
] as $field) {
    if (isset($columns[$field])) {
        $orderby[] = $field . ' ASC';
    }
}

if (empty($orderby)) {
    $orderby[] = 'id ASC';
}

$orderbysql = implode(', ', $orderby);

$filename = 'tabla_seguimiento_estudiantes_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// BOM UTF-8 para que Excel para tildes y caracteres especiales.
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, [
    'Categoria',
    'NRC',
    'Curso',
    'Estudiante',
    'Cedula',
    'ID Banner',
    'Inactivo dias',
    'Actividades del curso',
    'Actividades realizadas',
    'Porcentaje avance',
    'Nota total sobre 50',
    'RDA 1',
    'RDA 2',
    'RDA 3',
    'Estado alerta',
    'Ultimo acceso al curso',
    'Fecha actualizacion',
]);

$sql = "
    SELECT *
      FROM {local_sega2_snapshot}
     WHERE $wheresql
";

$rs = $DB->get_recordset_sql($sql, $params);

foreach ($rs as $r) {
    $categoria = local_seguimientoacademico_v2_export_get_value($r, [
        'categoryname',
        'category_name',
        'category',
        'categoria',
        'coursecategory',
        'course_category',
    ]);

    $nrc = local_seguimientoacademico_v2_export_get_value($r, [
        'nrc',
        'course_nrc',
    ]);

    $curso = local_seguimientoacademico_v2_export_get_value($r, [
        'coursename',
        'course_name',
        'coursefullname',
        'course_fullname',
        'fullname',
        'curso',
    ]);

    $estudiante = local_seguimientoacademico_v2_export_get_value($r, [
        'studentname',
        'student_name',
        'studentfullname',
        'student_fullname',
        'estudiante',
        'fullnameuser',
        'userfullname',
    ]);

    if ($estudiante === '') {
        $firstname = local_seguimientoacademico_v2_export_get_value($r, ['firstname'], '');
        $lastname = local_seguimientoacademico_v2_export_get_value($r, ['lastname'], '');
        $estudiante = trim($firstname . ' ' . $lastname);
    }

    $cedula = local_seguimientoacademico_v2_export_get_value($r, [
        'cedula',
        'idnumber',
        'numero_identificacion',
        'identificacion',
        'dni',
    ]);

    $bannerid = local_seguimientoacademico_v2_export_get_value($r, [
        'bannerid',
        'banner_id',
        'idbanner',
        'id_banner',
    ]);

    $daysinactive = local_seguimientoacademico_v2_export_get_value($r, [
        'daysinactive',
        'days_inactive',
        'inactive_days',
        'diasinactivo',
        'dias_inactivo',
    ]);

    $totalactivities = local_seguimientoacademico_v2_export_get_value($r, [
        'course_total_activities',
        'totalactivities',
        'total_activities',
        'activities_total',
        'courseactivities',
        'course_activities',
    ]);

    $studentdone = local_seguimientoacademico_v2_export_get_value($r, [
        'studentdone',
        'student_done',
        'doneactivities',
        'done_activities',
        'activities_done',
        'hechas',
    ]);

    $progress = local_seguimientoacademico_v2_export_get_value($r, [
        'progress',
        'progresspercent',
        'progress_percent',
        'completionpercent',
        'completion_percent',
        'avance',
        'percentage',
        'percent',
    ]);

    $totalgrade = local_seguimientoacademico_v2_export_get_value($r, [
        'totalgrade',
        'total_grade',
        'grade_over_50',
        'totalgradeover50',
        'total_grade_over_50',
        'nota_sobre_50',
        'course_total_grade',
        'finalgrade',
    ]);

    $rda1 = local_seguimientoacademico_v2_export_get_value($r, [
        'rda1grade',
        'rda1_grade',
        'rda1',
        'rda_1',
    ]);

    $rda2 = local_seguimientoacademico_v2_export_get_value($r, [
        'rda2grade',
        'rda2_grade',
        'rda2',
        'rda_2',
    ]);

    $rda3 = local_seguimientoacademico_v2_export_get_value($r, [
        'rda3grade',
        'rda3_grade',
        'rda3',
        'rda_3',
    ]);

    $status = local_seguimientoacademico_v2_export_get_value($r, [
        'status',
        'estado',
        'alertstatus',
        'alert_status',
        'semaforo',
    ]);

    switch ((string)$status) {
        case 'red':
            $statuslabel = 'ROJO';
            break;
        case 'yellow':
        case 'orange':
            $statuslabel = 'NARANJA';
            break;
        case 'green':
            $statuslabel = 'VERDE';
            break;
        default:
            $statuslabel = (string)$status;
            break;
    }

    $lastaccess = local_seguimientoacademico_v2_export_get_value($r, [
        'last_course_access',
        'lastcourseaccess',
        'lastaccess',
        'last_access',
        'ultimoacceso',
    ]);

    $updated = local_seguimientoacademico_v2_export_get_value($r, [
        'timemodified',
        'timeupdated',
        'updated_at',
        'timecreated',
        'snapshot_time',
        'snapshottime',
    ]);

    fputcsv($out, [
        $categoria,
        $nrc,
        $curso,
        $estudiante,
        $cedula,
        $bannerid,
        is_numeric($daysinactive) ? (int)$daysinactive : $daysinactive,
        is_numeric($totalactivities) ? (int)$totalactivities : $totalactivities,
        is_numeric($studentdone) ? (int)$studentdone : $studentdone,
        local_seguimientoacademico_v2_export_format_number($progress, 2),
        local_seguimientoacademico_v2_export_format_number($totalgrade, 2),
        local_seguimientoacademico_v2_export_format_number($rda1, 2),
        local_seguimientoacademico_v2_export_format_number($rda2, 2),
        local_seguimientoacademico_v2_export_format_number($rda3, 2),
        $statuslabel,
        local_seguimientoacademico_v2_export_format_date($lastaccess),
        local_seguimientoacademico_v2_export_format_date($updated),
    ]);
}

$rs->close();
fclose($out);
exit;