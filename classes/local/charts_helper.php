<?php
namespace local_seguimientoacademico\local;

defined('MOODLE_INTERNAL') || die();

class charts_helper {

    public static function get_charttype(): string {
        $charttype = optional_param('charttype', 'pie', PARAM_ALPHA);
        return in_array($charttype, ['pie', 'bar']) ? $charttype : 'pie';
    }

    public static function chart_series_set_colors(\core\chart_series $series, array $colors): void {
        if (method_exists($series, 'set_colors')) {
            $series->set_colors($colors);
        }
    }

    public static function render_chart(string $title, array $labels, array $values, string $charttype, \renderer_base $output, array $seriescolors = []): void {

        if ($charttype === 'pie') {
            $chart = new \core\chart_pie();
            if (method_exists($chart, 'set_doughnut')) {
                $chart->set_doughnut(true);
            }
            $series = new \core\chart_series('Total', array_values($values));
            if (!empty($seriescolors)) {
                self::chart_series_set_colors($series, $seriescolors);
            }
            $chart->add_series($series);
            $chart->set_labels(array_values($labels));
        } else {
            $chart = new \core\chart_bar();
            $chart->set_labels(array_values($labels));
            $series = new \core\chart_series('Total', array_values($values));
            if (!empty($seriescolors)) {
                self::chart_series_set_colors($series, $seriescolors);
            }
            $chart->add_series($series);
        }

        echo \html_writer::start_div('card mb-4');
        echo \html_writer::div('<strong>' . s($title) . '</strong>', 'card-header');
        echo \html_writer::start_div('card-body');
        echo $output->render($chart);
        echo \html_writer::end_div();
        echo \html_writer::end_div();
    }

    public static function print_charttype_form(\moodle_url $pageurl, array $hiddenparams, string $charttype): void {
        echo \html_writer::start_div('card mb-3');
        echo \html_writer::div('<strong>Opciones</strong>', 'card-header');
        echo \html_writer::start_div('card-body');

        echo \html_writer::start_tag('form', ['method' => 'get', 'action' => $pageurl]);

        foreach ($hiddenparams as $k => $v) {
            echo \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
        }

        echo \html_writer::start_div('d-flex gap-2 align-items-center flex-wrap');
        echo \html_writer::tag('span', 'Tipo de gráfico:', ['class' => 'me-2']);

        echo \html_writer::start_tag('select', [
            'name' => 'charttype',
            'class' => 'form-select',
            'style' => 'max-width:220px;'
        ]);
        echo \html_writer::tag('option', 'Pastel (Donut)', [
            'value' => 'pie',
            'selected' => ($charttype === 'pie') ? 'selected' : null
        ]);
        echo \html_writer::tag('option', 'Barras', [
            'value' => 'bar',
            'selected' => ($charttype === 'bar') ? 'selected' : null
        ]);
        echo \html_writer::end_tag('select');

        echo \html_writer::tag('button', 'Aplicar', ['type' => 'submit', 'class' => 'btn btn-primary']);
        echo \html_writer::end_div();

        echo \html_writer::end_tag('form');

        echo \html_writer::end_div();
        echo \html_writer::end_div();
    }
}
