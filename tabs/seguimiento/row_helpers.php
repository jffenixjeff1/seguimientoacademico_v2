<?php
defined('MOODLE_INTERNAL') || die();

if (!function_exists('local_seguimientoacademico_v2_get_inactive_display')) {
    function local_seguimientoacademico_v2_get_inactive_display(\stdClass $row): array {
        if (empty($row->lastaccess) || (int)$row->lastaccess === 0) {
            return [
                'text'  => get_string('notentered', 'local_seguimientoacademico_v2'),
                'class' => 'table-danger',
            ];
        }

        return [
            'text'  => (int)$row->days_inactive,
            'class' => '',
        ];
    }
}

if (!function_exists('local_seguimientoacademico_v2_get_done_class')) {
    function local_seguimientoacademico_v2_get_done_class(int $done, int $totalacts): string {
        if ($totalacts <= 0) {
            return 'table-warning';
        }

        $ratio = $done / $totalacts;

        if ($ratio <= 0.2) {
            return 'table-danger';
        }

        if ($ratio < 1.0) {
            return 'table-warning';
        }

        return 'table-success';
    }
}

if (!function_exists('local_seguimientoacademico_v2_get_rda_display')) {
    function local_seguimientoacademico_v2_get_rda_display($grade): array {
        if ($grade === null || $grade === '') {
            return [
                'text'  => '-',
                'class' => '',
            ];
        }

        $g = (float)$grade;

        if ($g <= 29.99) {
            return [
                'text'  => $g,
                'class' => 'table-danger',
            ];
        }

        if ($g >= 30.0 && $g <= 39.99) {
            return [
                'text'  => $g,
                'class' => 'table-warning',
            ];
        }

        if ($g >= 40.0 && $g <= 50.0) {
            return [
                'text'  => $g,
                'class' => 'table-success',
            ];
        }

        if ($g > 50.0) {
            return [
                'text'  => $g,
                'class' => 'table-danger',
            ];
        }

        return [
            'text'  => $g,
            'class' => '',
        ];
    }
}

if (!function_exists('local_seguimientoacademico_v2_get_status_badge')) {
    function local_seguimientoacademico_v2_get_status_badge(string $status): string {
        $badgeclass = 'badge bg-secondary';
        $label = get_string('noalert', 'local_seguimientoacademico_v2');

        if ($status === 'red') {
            $badgeclass = 'badge bg-danger';
            $label = get_string('redalert', 'local_seguimientoacademico_v2');
        } else if ($status === 'yellow') {
            $badgeclass = 'badge bg-warning text-dark';
            $label = get_string('yellowalert', 'local_seguimientoacademico_v2');
        } else if ($status === 'green') {
            $badgeclass = 'badge bg-success';
            $label = get_string('greenalert', 'local_seguimientoacademico_v2');
        }

        return html_writer::tag('span', $label, ['class' => $badgeclass]);
    }
}