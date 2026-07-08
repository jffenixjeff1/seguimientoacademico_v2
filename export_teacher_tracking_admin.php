<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();

// Solo administradores del sitio.
require_capability('moodle/site:config', $context);

global $DB;

$dbman = $DB->get_manager();
$tablecheck = new xmldb_table('local_sega2_teacher_snap');

if (!$dbman->table_exists($tablecheck)) {
    print_error('La tabla local_sega2_teacher_snap todavía no existe. Ejecuta la actualización del plugin.');
}

$where = ['iscurrent = 1'];
$params = [];

$wheresql = implode(' AND ', $where);

$filename = 'tabla_seguimiento_docente_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// BOM UTF-8 para que Excel abra correctamente tildes y caracteres especiales.
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, [
    'Cedula',
    'ID Banner',
    'NRC',
    'Numero de actividades',
    'Actividades sin calificar',
    'Rubricas',
    'Silabo',
    'Estudiantes sin calificar',
    'Detalle RDA sin calificar',
    'Ultimo ingreso al curso',
    'Estado de calificacion',
]);

$sql = "
    SELECT *
      FROM {local_sega2_teacher_snap}
     WHERE $wheresql
  ORDER BY nrc ASC, cedula ASC
";

$rs = $DB->get_recordset_sql($sql, $params);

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

    fputcsv($out, [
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
}

$rs->close();
fclose($out);
exit;