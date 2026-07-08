<?php
defined('MOODLE_INTERNAL') || die();

echo html_writer::start_div('card mb-3 local-sega-chart-card');
echo html_writer::div('<strong>Filtro: Curso</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => 'graficas']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'view', 'value' => 'course']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'charttype', 'value' => $charttype]);

echo html_writer::start_div('d-flex gap-2 flex-wrap align-items-center');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'qcourse',
    'class' => 'form-control',
    'style' => 'max-width:420px;',
    'placeholder' => 'Buscar curso por NRC, nombre o ID…',
    'value' => s($qcourse)
]);
echo html_writer::tag('button', 'Buscar', ['type' => 'submit', 'class' => 'btn btn-primary']);

if ($courseid > 0) {
    echo html_writer::tag('a', 'Quitar curso', [
        'href' => new moodle_url($PAGE->url, [
            'tab' => 'graficas',
            'view' => 'course',
            'charttype' => $charttype
        ]),
        'class' => 'btn btn-outline-secondary'
    ]);
}
echo html_writer::end_div();
echo html_writer::end_tag('form');

if ($qcourse !== '') {
    $like = '%' . $DB->sql_like_escape($qcourse) . '%';

    $courseparams = [
        'like1' => $like,
        'like2' => $like,
        'cid'   => (int)$qcourse,
    ];

    $coursewhere = "c.visible = 1 AND (
          " . $DB->sql_like('c.fullname', ':like1', false) . "
       OR " . $DB->sql_like('s.nrc', ':like2', false) . "
       OR c.id = :cid
    )";

    $coursesql = "SELECT DISTINCT c.id, c.fullname, MAX(s.nrc) AS nrc
                    FROM {course} c
               LEFT JOIN {local_sega2_snapshot} s ON s.courseid = c.id
                   WHERE $coursewhere
                GROUP BY c.id, c.fullname
                ORDER BY c.fullname ASC";

    $matches = $DB->get_records_sql($coursesql, $courseparams, 0, 20);

    if ($matches) {
        echo html_writer::start_div('mt-3');
        echo html_writer::tag('div', '<strong>Resultados (máx. 20):</strong>', ['class' => 'mb-2']);
        echo html_writer::start_tag('ul', ['class' => 'list-group']);

        foreach ($matches as $m) {
            $url = new moodle_url($PAGE->url, [
                'tab'       => 'graficas',
                'view'      => 'course',
                'charttype' => $charttype,
                'courseid'  => $m->id
            ]);

            echo html_writer::tag(
                'li',
                html_writer::tag('a', s($m->fullname) . ' — NRC: ' . s($m->nrc ?? '-'), ['href' => $url]),
                ['class' => 'list-group-item']
            );
        }

        echo html_writer::end_tag('ul');
        echo html_writer::end_div();
    } else {
        echo html_writer::div('No se encontraron cursos con ese criterio.', 'mt-3 text-muted');
    }
}

echo html_writer::end_div();
echo html_writer::end_div();