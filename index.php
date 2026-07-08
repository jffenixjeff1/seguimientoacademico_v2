<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
$tab = optional_param('tab', 'info', PARAM_ALPHANUMEXT);

// Acceso centralizado: admin, capability normal o acceso dinámico.
$hasaccess = \local_seguimientoacademico_v2\local\access\access_sync::user_can_access_report((int)$USER->id, $context);

if (!$hasaccess) {
    throw new required_capability_exception(
        $context,
        'local/seguimientoacademico_v2:viewall',
        'nopermissions',
        ''
    );
}

// Validar pestañas permitidas para evitar cargar tabs incorrectos.
$validtabs = [
    'info',
    'seguimiento',
    'graficas',
    'seguimientodocente',
];

if (!in_array($tab, $validtabs, true)) {
    $tab = 'info';
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => $tab]));
$PAGE->set_title(get_string('pluginname', 'local_seguimientoacademico_v2'));
$PAGE->set_heading(get_string('index_title', 'local_seguimientoacademico_v2'));

$PAGE->requires->css(new moodle_url('/local/seguimientoacademico_v2/styles/seguimiento.css'));
$PAGE->requires->css(new moodle_url('/local/seguimientoacademico_v2/styles/graficas.css'));

echo $OUTPUT->header();

$tabs = [];

$tabs[] = new tabobject(
    'info',
    new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'info']),
    'Información'
);

$tabs[] = new tabobject(
    'seguimiento',
    new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'seguimiento']),
    'Tabla seguimiento estudiantes'
);

$tabs[] = new tabobject(
    'graficas',
    new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'graficas']),
    'Gráficas seguimiento estudiantes'
);

$tabs[] = new tabobject(
    'seguimientodocente',
    new moodle_url('/local/seguimientoacademico_v2/index.php', ['tab' => 'seguimientodocente']),
    'Seguimiento docente'
);

print_tabs([$tabs], $tab);

switch ($tab) {
    case 'seguimiento':
        require(__DIR__ . '/tabs/seguimiento.php');
        break;

    case 'graficas':
        require(__DIR__ . '/tabs/graficas.php');
        break;

    case 'seguimientodocente':
        require(__DIR__ . '/tabs/seguimiento_docente.php');
        break;

    case 'info':
    default:
        require(__DIR__ . '/tabs/info.php');
        break;
}

echo $OUTPUT->footer();