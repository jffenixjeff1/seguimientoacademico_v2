<?php
namespace local_seguimientoacademico_v2\service;

defined('MOODLE_INTERNAL') || die();

use local_seguimientoacademico_v2\local\snapshot\snapshot_builder;

class loader {

    public static function run_snapshot(): void {
        snapshot_builder::build_weekly();
    }
}