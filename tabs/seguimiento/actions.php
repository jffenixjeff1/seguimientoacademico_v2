<?php
defined('MOODLE_INTERNAL') || die();

$seguimiento_stop_render = false;

if ($action === 'run') {

    require_capability('local/seguimientoacademico_v2:manage', $context);
    require_sesskey();

    $showmanualrunbutton = (int) get_config('local_seguimientoacademico_v2', 'showmanualrunbutton');

    if (!$showmanualrunbutton) {
        throw new moodle_exception('manualrunhidden', 'local_seguimientoacademico_v2');
    }

    if (!is_siteadmin()) {
        throw new moodle_exception('manualrunnotallowed', 'local_seguimientoacademico_v2');
    }

    if (!$confirm) {
        $yesurl = new moodle_url($PAGE->url, [
            'tab'     => 'seguimiento',
            'action'  => 'run',
            'confirm' => 1,
            'sesskey' => sesskey()
        ]);
        $nourl = new moodle_url($PAGE->url, ['tab' => 'seguimiento']);

        echo $OUTPUT->confirm(
            get_string('confirmrun', 'local_seguimientoacademico_v2'),
            $yesurl,
            $nourl
        );

        $seguimiento_stop_render = true;
        return;
    }

    @set_time_limit(0);
    @ignore_user_abort(true);
    if (function_exists('session_write_close')) {
        @session_write_close();
    }

    echo $OUTPUT->notification(
        get_string('processing', 'local_seguimientoacademico_v2'),
        'notifyinfo'
    );

    echo html_writer::tag(
        'div',
        html_writer::tag('div', '', [
            'class' => 'spinner-border',
            'role'  => 'status',
            'aria-label' => get_string('loading', 'local_seguimientoacademico_v2')
        ]) .
        html_writer::tag(
            'span',
            ' ' . get_string('executingsnapshot', 'local_seguimientoacademico_v2'),
            ['class' => 'ms-2']
        ),
        ['class' => 'd-flex align-items-center mb-3']
    );

    echo html_writer::empty_tag('hr');
    @ob_flush();
    @flush();

    try {
        \local_seguimientoacademico_v2\service\loader::run_snapshot();

        echo $OUTPUT->notification(
            get_string('runok', 'local_seguimientoacademico_v2'),
            'notifysuccess'
        );

        echo $OUTPUT->single_button(
            new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'seguimiento']),
            get_string('viewupdatedtable', 'local_seguimientoacademico_v2'),
            'get'
        );
    } catch (\Throwable $e) {
        echo $OUTPUT->notification(
            get_string('runfail', 'local_seguimientoacademico_v2', $e->getMessage()),
            'notifyproblem'
        );
    }

    $seguimiento_stop_render = true;
    return;
}