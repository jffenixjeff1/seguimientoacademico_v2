<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $OUTPUT, $PAGE;

$cedula   = optional_param('cedula', '', PARAM_TEXT);
$bannerid = optional_param('bannerid', '', PARAM_TEXT);
$nrc      = optional_param('nrc', '', PARAM_TEXT);
$page     = optional_param('page', 0, PARAM_INT);

$perpage = 50;

$dbman = $DB->get_manager();
$tablecheck = new xmldb_table('local_sega2_teacher_snap');

if (!$dbman->table_exists($tablecheck)) {
    echo $OUTPUT->notification(
        'La tabla local_sega2_teacher_snap todavía no existe. Ejecuta la actualización del plugin desde Administración del sitio o por CLI.',
        'notifyproblem'
    );
    return;
}

$where = ['iscurrent = 1'];
$params = [];

if ($cedula !== '') {
    $where[] = $DB->sql_like('cedula', ':cedula', false);
    $params['cedula'] = '%' . $DB->sql_like_escape($cedula) . '%';
}

if ($bannerid !== '') {
    $where[] = $DB->sql_like('bannerid', ':bannerid', false);
    $params['bannerid'] = '%' . $DB->sql_like_escape($bannerid) . '%';
}

if ($nrc !== '') {
    $where[] = $DB->sql_like('nrc', ':nrc', false);
    $params['nrc'] = '%' . $DB->sql_like_escape($nrc) . '%';
}

$wheresql = implode(' AND ', $where);

$total = $DB->count_records_select('local_sega2_teacher_snap', $wheresql, $params);

$baseurl = new moodle_url('/local/seguimientoacademico_v2/index.php', [
    'tab' => 'seguimientodocente',
    'cedula' => $cedula,
    'bannerid' => $bannerid,
    'nrc' => $nrc,
]);

$exporturl = new moodle_url('/local/seguimientoacademico_v2/export_teacher_tracking.php', [
    'cedula' => $cedula,
    'bannerid' => $bannerid,
    'nrc' => $nrc,
]);

echo html_writer::start_div('card mb-3');
echo html_writer::div('<strong>Seguimiento docente</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => new moodle_url('/local/seguimientoacademico_v2/index.php'),
]);

echo html_writer::empty_tag('input', [
    'type' => 'hidden',
    'name' => 'tab',
    'value' => 'seguimientodocente',
]);

echo html_writer::start_div('row');

echo html_writer::start_div('col-md-3');
echo html_writer::label('Cédula', 'cedula');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'cedula',
    'id' => 'cedula',
    'value' => s($cedula),
    'class' => 'form-control',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::label('ID Banner', 'bannerid');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'bannerid',
    'id' => 'bannerid',
    'value' => s($bannerid),
    'class' => 'form-control',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::label('NRC', 'nrc');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'nrc',
    'id' => 'nrc',
    'value' => s($nrc),
    'class' => 'form-control',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-3 d-flex align-items-end');
echo html_writer::tag('button', 'Buscar', [
    'type' => 'submit',
    'class' => 'btn btn-primary mr-2',
]);
/*echo html_writer::link($exporturl, 'Descargar CSV', [
    'class' => 'btn btn-success',
]);*/
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

echo html_writer::end_div();
echo html_writer::end_div();

$sql = "
    SELECT *
      FROM {local_sega2_teacher_snap}
     WHERE $wheresql
  ORDER BY nrc ASC, cedula ASC
";

$records = $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);

$table = new html_table();
$table->attributes['class'] = 'generaltable table table-striped table-sm';

$table->head = [
    'Cédula',
    'ID Banner',
    'NRC',
    'Nro. actividades',
    'Actividades sin calificar',
    'Rúbricas',
    'Sílabo',
    'Estudiantes sin calificar',
    'Detalle RDA sin calificar',
    'Último ingreso al curso',
    'Estado de calificación',
];

foreach ($records as $r) {
    $lastaccess = '-';

    if (!empty($r->last_course_access)) {
        $lastaccess = userdate($r->last_course_access, '%d/%m/%Y %H:%M');
    }

    $detail = '-';

    if (isset($r->rda_missing_detail) && trim((string)$r->rda_missing_detail) !== '') {
        $detail = s($r->rda_missing_detail);
    }

    $estadocalificacion = ((int)$r->course_without_grades === 1)
        ? 'Sin notas registradas'
        : 'Con notas registradas';

    $table->data[] = [
        s($r->cedula),
        s($r->bannerid),
        s($r->nrc),
        (int)$r->total_activities,
        (int)$r->ungraded_activities,
        (int)$r->rubric_activities,
        ((int)$r->syllabus_uploaded === 1) ? 'SI' : 'NO',
        (int)$r->ungraded_students,
        $detail,
        $lastaccess,
        $estadocalificacion,
    ];
}

echo html_writer::div('Total de registros: ' . $total, 'alert alert-info');

echo html_writer::start_div('table-responsive');
echo html_writer::table($table);
echo html_writer::end_div();

echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);