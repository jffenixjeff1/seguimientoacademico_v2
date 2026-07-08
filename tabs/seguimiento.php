<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $OUTPUT, $PAGE;

$context = context_system::instance();

$action  = optional_param('action', '', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$status  = optional_param('status', '', PARAM_ALPHA);
$page    = max(0, optional_param('page', 0, PARAM_INT));
$perpage = (int) optional_param('perpage', 100, PARAM_INT);
if ($perpage <= 0) {
    $perpage = 100;
}
if ($perpage > 500) {
    $perpage = 500;
}

$partialsdir = __DIR__ . '/seguimiento';

require($partialsdir . '/actions.php');

if (!empty($seguimiento_stop_render)) {
    return;
}

require($partialsdir . '/filters.php');
require($partialsdir . '/query.php');
require($partialsdir . '/table.php');