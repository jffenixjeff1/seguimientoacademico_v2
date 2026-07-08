<?php
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/styles.php');

if (!function_exists('local_sega_pdf_status_label')) {
    function local_sega_pdf_status_label(string $status): string {
        if ($status === 'red') {
            return 'ALERTA ROJA';
        }
        if ($status === 'yellow') {
            return 'ALERTA AMARILLA';
        }
        if ($status === 'green') {
            return 'ALERTA VERDE';
        }
        return 'SIN ALERTA';
    }
}

if (!function_exists('local_sega_pdf_status_class')) {
    function local_sega_pdf_status_class(string $status): string {
        if ($status === 'red') {
            return 'badge-red';
        }
        if ($status === 'yellow') {
            return 'badge-yellow';
        }
        if ($status === 'green') {
            return 'badge-green';
        }
        return 'badge-gray';
    }
}

if (!function_exists('local_sega_pdf_bar')) {
    function local_sega_pdf_bar(string $label, float $value, float $max, string $colorclass): string {
        $pct = ($max > 0) ? round(($value / $max) * 100, 2) : 0;
        $pct = max(0, min(100, $pct));

        return html_writer::div(
            html_writer::div(
                html_writer::span(s($label), 'bar-label') .
                html_writer::span((string)$value, 'bar-value'),
                'bar-head'
            ) .
            html_writer::div(
                html_writer::div('', 'bar-fill ' . $colorclass, ['style' => 'width:' . $pct . '%']),
                'bar-track'
            ),
            'bar-block'
        );
    }
}

if (!function_exists('local_sega_pdf_short_text')) {
    function local_sega_pdf_short_text(string $text, int $max = 60): string {
        $text = trim($text);
        if (core_text::strlen($text) <= $max) {
            return $text;
        }
        return core_text::substr($text, 0, $max - 1) . '…';
    }
}