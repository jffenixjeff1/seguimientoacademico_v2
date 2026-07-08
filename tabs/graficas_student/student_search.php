<?php
defined('MOODLE_INTERNAL') || die();

echo html_writer::start_div('card mb-3 local-sega-chart-card');
echo html_writer::div('<strong>Filtro: Estudiante</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => 'graficas']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'view', 'value' => 'student']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'charttype', 'value' => $charttype]);

echo html_writer::start_div('d-flex gap-2 flex-wrap align-items-center');
echo html_writer::empty_tag('input', [
    'type'        => 'text',
    'name'        => 'qstudent',
    'class'       => 'form-control',
    'style'       => 'max-width:420px;',
    'placeholder' => 'Buscar por nombre, cédula o BannerID…',
    'value'       => s($qstudent)
]);
echo html_writer::tag('button', 'Buscar', ['type' => 'submit', 'class' => 'btn btn-primary']);

if ($userid > 0) {
    echo html_writer::tag('a', 'Quitar estudiante', [
        'href'  => new moodle_url($PAGE->url, [
            'tab'       => 'graficas',
            'view'      => 'student',
            'charttype' => $charttype
        ]),
        'class' => 'btn btn-outline-secondary'
    ]);
}
echo html_writer::end_div();
echo html_writer::end_tag('form');

if ($qstudent !== '') {
    $like = '%' . $DB->sql_like_escape($qstudent) . '%';

    $sql = "SELECT DISTINCT s.userid, u.firstname, u.lastname
              FROM {local_sega2_snapshot} s
              JOIN {user} u ON u.id = s.userid
             WHERE (
                    " . $DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':like1', false) . "
                 OR " . $DB->sql_like('s.cedula', ':like2', false) . "
                 OR " . $DB->sql_like('s.bannerid', ':like3', false) . "
             )
          ORDER BY u.lastname ASC, u.firstname ASC";

    $stparams = ['like1' => $like, 'like2' => $like, 'like3' => $like];
    $students = $DB->get_records_sql($sql, $stparams, 0, 30);

    if ($students) {
        echo html_writer::start_div('mt-3');
        echo html_writer::tag('div', '<strong>Resultados (máx. 30):</strong>', ['class' => 'mb-2']);
        echo html_writer::start_tag('ul', ['class' => 'list-group']);

        foreach ($students as $st) {
            $url = new moodle_url($PAGE->url, [
                'tab'       => 'graficas',
                'view'      => 'student',
                'charttype' => $charttype,
                'userid'    => $st->userid
            ]);

            $name = trim($st->lastname . ' ' . $st->firstname);

            echo html_writer::tag(
                'li',
                html_writer::tag('a', s($name), ['href' => $url]),
                ['class' => 'list-group-item']
            );
        }

        echo html_writer::end_tag('ul');
        echo html_writer::end_div();
    } else {
        echo html_writer::div('No se encontraron estudiantes con ese criterio.', 'mt-3 text-muted');
    }
}

echo html_writer::end_div();
echo html_writer::end_div();