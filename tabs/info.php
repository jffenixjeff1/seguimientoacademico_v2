<?php
defined('MOODLE_INTERNAL') || die();

global $DB, $OUTPUT;

// Solo tomamos la última fecha de actualización del snapshot.
$lastupdate = (int) $DB->get_field_sql("
    SELECT MAX(timecalculated)
      FROM {local_sega2_snapshot}
");

$lastupdatetext = $lastupdate
    ? userdate($lastupdate, '%A, %d de %B de %Y, %H:%M')
    : get_string('info_nodata', 'local_seguimientoacademico_v2');

$templatecontext = [
    'title' => get_string('info_title', 'local_seguimientoacademico_v2'),
    'lastupdatetitle' => get_string('info_lastupdate_title', 'local_seguimientoacademico_v2'),
    'lastupdatetext' => $lastupdatetext,
    'lastupdatedesc' => get_string('info_lastupdate_desc', 'local_seguimientoacademico_v2'),

    'legendtitle' => get_string('info_legend_title', 'local_seguimientoacademico_v2'),
    'alerts' => [
        [
            'label' => get_string('info_alert_red', 'local_seguimientoacademico_v2'),
            'description' => get_string('info_alert_red_desc', 'local_seguimientoacademico_v2'),
            'badgeclass' => 'danger',
            'spacing' => 'mb-2'
        ],
        [
            'label' => get_string('info_alert_yellow', 'local_seguimientoacademico_v2'),
            'description' => get_string('info_alert_yellow_desc', 'local_seguimientoacademico_v2'),
            'badgeclass' => 'warning',
            'spacing' => 'mb-2'
        ],
        [
            'label' => get_string('info_alert_green', 'local_seguimientoacademico_v2'),
            'description' => get_string('info_alert_green_desc', 'local_seguimientoacademico_v2'),
            'badgeclass' => 'success',
            'spacing' => 'mb-0'
        ],
    ],

    'tabletitle' => get_string('info_table_title', 'local_seguimientoacademico_v2'),
    'tableitems' => [
        ['text' => get_string('info_table_item1', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item2', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item3', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item4', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item5', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item6', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item7', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_table_item8', 'local_seguimientoacademico_v2')],
    ],

    'interprettitle' => get_string('info_interpret_title', 'local_seguimientoacademico_v2'),
    'interpretitems' => [
        ['text' => get_string('info_interpret_item1', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_interpret_item2', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_interpret_item3', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_interpret_item4', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_interpret_item5', 'local_seguimientoacademico_v2')],
    ],

    'recommendtitle' => get_string('info_recommend_title', 'local_seguimientoacademico_v2'),
    'recommenditems' => [
        ['text' => get_string('info_recommend_item1', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_recommend_item2', 'local_seguimientoacademico_v2')],
        ['text' => get_string('info_recommend_item3', 'local_seguimientoacademico_v2')],
      /*  ['text' => get_string('info_recommend_item4', 'local_seguimientoacademico_v2')],*/
    ],
];

echo $OUTPUT->render_from_template('local_seguimientoacademico_v2/info', $templatecontext);