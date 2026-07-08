<?php
define('NO_MOODLE_COOKIES', true);

require_once(__DIR__ . '/../../config.php');

$context = context_system::instance();
$fs = get_file_storage();

$files = $fs->get_area_files(
    $context->id,
    'local_seguimientoacademico_v2',
    'teachermail_logo',
    0,
    'timemodified DESC',
    false
);

if (empty($files)) {
    http_response_code(404);
    exit;
}

$file = reset($files);

if (!$file || $file->is_directory()) {
    http_response_code(404);
    exit;
}

// Servir el logo públicamente para que clientes de correo como Gmail/Outlook puedan cargarlo.
send_stored_file(
    $file,
    60 * 60 * 24,
    0,
    false,
    [
        'preview' => false
    ]
);