<?php
defined('MOODLE_INTERNAL') || die();

global $PAGE, $OUTPUT;

require_once($CFG->dirroot . '/local/seguimientoacademico_v2/lib.php');


$view = optional_param('view', 'course', PARAM_ALPHA);
if (!in_array($view, ['course', 'student'])) {
    $view = 'course';
}

$charttype = optional_param('charttype', 'pie', PARAM_ALPHA);
if (!in_array($charttype, ['pie', 'bar'])) {
    $charttype = 'pie';
}

echo html_writer::tag('h4', 'Gráficas', ['class' => 'mb-3 local-sega-chart-title']);

$tabs = [
    'course'  => 'Por curso',
    'student' => 'Por estudiante',
];

echo html_writer::start_tag('ul', ['class' => 'nav nav-tabs mb-3 local-sega-chart-tabs']);

foreach ($tabs as $k => $label) {
    $active = ($k === $view) ? 'active' : '';
    $url = new moodle_url($PAGE->url, [
        'tab'       => 'graficas',
        'view'      => $k,
        'charttype' => $charttype,
    ]);

    echo html_writer::tag(
        'li',
        html_writer::tag('a', s($label), [
            'class' => 'nav-link ' . $active,
            'href'  => $url
        ]),
        ['class' => 'nav-item']
    );
}
echo html_writer::end_tag('ul');

echo html_writer::start_div('card mb-3 local-sega-chart-card');
echo html_writer::div('<strong>Opciones</strong>', 'card-header');
echo html_writer::start_div('card-body');

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => 'graficas']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'view', 'value' => $view]);

echo html_writer::start_div('d-flex gap-2 align-items-center flex-wrap');
echo html_writer::tag('span', 'Tipo de gráfico:', ['class' => 'me-2']);

echo html_writer::start_tag('select', [
    'name'  => 'charttype',
    'class' => 'form-select',
    'style' => 'max-width:220px;'
]);
echo html_writer::tag('option', 'Pastel (Donut)', [
    'value'    => 'pie',
    'selected' => ($charttype === 'pie') ? 'selected' : null
]);
echo html_writer::tag('option', 'Barras', [
    'value'    => 'bar',
    'selected' => ($charttype === 'bar') ? 'selected' : null
]);
echo html_writer::end_tag('select');

echo html_writer::tag('button', 'Aplicar', ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_div();

echo html_writer::end_tag('form');
echo html_writer::end_div();
echo html_writer::end_div();

switch ($view) {
    case 'student':
        require(__DIR__ . '/graficas_student.php');
        break;

    case 'course':
    default:
        require(__DIR__ . '/graficas_course.php');
        break;
}