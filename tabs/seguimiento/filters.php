<?php
defined('MOODLE_INTERNAL') || die();

$showmanualrunbutton = (int) get_config('local_seguimientoacademico_v2', 'showmanualrunbutton');
$canmanualrun = $showmanualrunbutton
    && has_capability('local/seguimientoacademico_v2:manage', $context)
    && is_siteadmin();

echo html_writer::start_tag('div', ['class' => 'local-sega-filters']);

echo html_writer::start_tag('div', ['class' => 'd-flex flex-wrap gap-2']);

echo html_writer::tag('a', get_string('viewonlyred', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, [
        'tab' => 'seguimiento',
        'status' => 'red',
        'page' => 0
    ]),
    'class' => 'btn btn-danger'
]);

echo html_writer::tag('a', get_string('viewonlyyellow', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, [
        'tab' => 'seguimiento',
        'status' => 'yellow',
        'page' => 0
    ]),
    'class' => 'btn btn-warning'
]);

echo html_writer::tag('a', get_string('viewonlygreen', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, [
        'tab' => 'seguimiento',
        'status' => 'green',
        'page' => 0
    ]),
    'class' => 'btn btn-success'
]);

echo html_writer::tag('a', get_string('viewall', 'local_seguimientoacademico_v2'), [
    'href' => new moodle_url($PAGE->url, [
        'tab' => 'seguimiento',
        'page' => 0
    ]),
    'class' => 'btn btn-secondary'
]);

echo html_writer::end_tag('div');

echo html_writer::start_tag('div', ['class' => 'local-sega-actions']);

if ($canmanualrun) {
    echo html_writer::tag(
        'div',
        $OUTPUT->single_button(
            new moodle_url($PAGE->url, [
                'tab'     => 'seguimiento',
                'action'  => 'run',
                'sesskey' => sesskey()
            ]),
            get_string('cargardatos', 'local_seguimientoacademico_v2'),
            'post'
        ),
        ['class' => 'local-sega-runbtn']
    );
}

echo html_writer::end_tag('div');

echo html_writer::end_tag('div');