<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_seguimientoacademico_v2_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2025122201) {

        $table = new xmldb_table('local_sega2_snapshot');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_field('lastaccess', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        $table->add_field('days_inactive', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_field('course_total_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('student_done_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('student_progress_pct', XMLDB_TYPE_NUMBER, '6,2', null, XMLDB_NOTNULL, null, '0.00');

        $table->add_field('course_total_grade', XMLDB_TYPE_NUMBER, '10,5', null, null, null, null);
        $table->add_field('exceeds_max_grade', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');

        $table->add_field('status', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'green');
        $table->add_field('timecalculated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('course_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_key('user_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        $table->add_index('uniq_course_user', XMLDB_INDEX_UNIQUE, ['courseid', 'userid']);
        $table->add_index('idx_status', XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('idx_timecalc', XMLDB_INDEX_NOTUNIQUE, ['timecalculated']);
        $table->add_index('idx_user', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $table->add_index('idx_course', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sega2_run');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('coursesprocessed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usersprocessed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('errors', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'ok');
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('idx_timestart', XMLDB_INDEX_NOTUNIQUE, ['timestart']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2025122201, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2025122301) {

        $table = new xmldb_table('local_sega2_snapshot');
        $field = new xmldb_field('days_inactive', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        if ($dbman->table_exists($table) && $dbman->field_exists($table, $field)) {
            $dbman->change_field_notnull($table, $field);
        }

        upgrade_plugin_savepoint(true, 2025122301, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2025122302) {

        $table = new xmldb_table('local_sega2_snapshot');

        $field = new xmldb_field('course_visible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'userid');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'course_visible');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('categoryname', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'categoryid');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('nrc', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'categoryname');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('cedula', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'nrc');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('bannerid', XMLDB_TYPE_CHAR, '50', null, null, null, null, 'cedula');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('idx_nrc', XMLDB_INDEX_NOTUNIQUE, ['nrc']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('idx_category', XMLDB_INDEX_NOTUNIQUE, ['categoryid']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('idx_categoryname', XMLDB_INDEX_NOTUNIQUE, ['categoryname']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2025122302, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2025122401) {

        $table = new xmldb_table('local_sega2_snapshot');

        $index = new xmldb_index('idx_user_course', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('idx_course_status', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'status']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('idx_cedula', XMLDB_INDEX_NOTUNIQUE, ['cedula']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $index = new xmldb_index('idx_bannerid', XMLDB_INDEX_NOTUNIQUE, ['bannerid']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2025122401, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2027010603) {

        $table = new xmldb_table('local_sega2_snapshot');

        $field = new xmldb_field('rda1_grade', XMLDB_TYPE_NUMBER, '10,5', null, null, null, null, 'exceeds_max_grade');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('rda1_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'rda1_grade');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('rda2_grade', XMLDB_TYPE_NUMBER, '10,5', null, null, null, null, 'rda1_activities');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('rda2_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'rda2_grade');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('rda3_grade', XMLDB_TYPE_NUMBER, '10,5', null, null, null, null, 'rda2_activities');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('rda3_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'rda3_grade');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2027010603, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2027010606) {

        $table = new xmldb_table('local_sega2_pdf_log');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);

        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reporttype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'course');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('studentid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        $table->add_field('filtersjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('filename', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('user_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        $table->add_index('idx_reporttype', XMLDB_INDEX_NOTUNIQUE, ['reporttype']);
        $table->add_index('idx_courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        $table->add_index('idx_studentid', XMLDB_INDEX_NOTUNIQUE, ['studentid']);
        $table->add_index('idx_timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2027010606, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2027010646) {

        $table = new xmldb_table('local_sega2_report_access');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);

        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('roleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_field('shortname', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('matchedsegment', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('enrolmethod', XMLDB_TYPE_CHAR, '50', null, null, null, null);

        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');

        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('user_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('course_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_key('role_fk', XMLDB_KEY_FOREIGN, ['roleid'], 'role', ['id']);

        $table->add_index('uniq_user_course', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        $table->add_index('idx_active', XMLDB_INDEX_NOTUNIQUE, ['active']);
        $table->add_index('idx_segment', XMLDB_INDEX_NOTUNIQUE, ['matchedsegment']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2027010646, 'local', 'seguimientoacademico_v2');
    }

    if ($oldversion < 2027010692) {

        $table = new xmldb_table('local_sega2_teacher_snap');

        if (!$dbman->table_exists($table)) {

            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);

            $table->add_field('runid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('iscurrent', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');

            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_field('cedula', XMLDB_TYPE_CHAR, '100', null, null, null, null);
            $table->add_field('bannerid', XMLDB_TYPE_CHAR, '100', null, null, null, null);
            $table->add_field('nrc', XMLDB_TYPE_CHAR, '100', null, null, null, null);

            $table->add_field('total_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('ungraded_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('rubric_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('syllabus_uploaded', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');

            $table->add_field('ungraded_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('ungraded_rda1_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('ungraded_rda2_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('ungraded_rda3_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('rda_missing_detail', XMLDB_TYPE_CHAR, '255', null, null, null, null);

            $table->add_field('last_course_access', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('course_without_grades', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');

            $table->add_field('timecalculated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('course_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('teacher_fk', XMLDB_KEY_FOREIGN, ['teacherid'], 'user', ['id']);

            $table->add_index('runid_ix', XMLDB_INDEX_NOTUNIQUE, ['runid']);
            $table->add_index('current_nrc_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'nrc']);
            $table->add_index('current_cedula_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'cedula']);
            $table->add_index('current_banner_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'bannerid']);
            $table->add_index('course_teacher_ix', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'teacherid']);
            $table->add_index('current_course_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'courseid']);

            $dbman->create_table($table);

        } else {

            $field = new xmldb_field('runid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('iscurrent', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'runid');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'iscurrent');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'courseid');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('cedula', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'teacherid');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('bannerid', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'cedula');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('nrc', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'bannerid');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('total_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'nrc');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('ungraded_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'total_activities');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('rubric_activities', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'ungraded_activities');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('syllabus_uploaded', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'rubric_activities');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('ungraded_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'syllabus_uploaded');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('ungraded_rda1_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'ungraded_students');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('ungraded_rda2_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'ungraded_rda1_students');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('ungraded_rda3_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'ungraded_rda2_students');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('rda_missing_detail', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'ungraded_rda3_students');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('last_course_access', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'rda_missing_detail');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('course_without_grades', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'last_course_access');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('timecalculated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'course_without_grades');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $index = new xmldb_index('runid_ix', XMLDB_INDEX_NOTUNIQUE, ['runid']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }

            $index = new xmldb_index('current_nrc_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'nrc']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }

            $index = new xmldb_index('current_cedula_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'cedula']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }

            $index = new xmldb_index('current_banner_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'bannerid']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }

            $index = new xmldb_index('course_teacher_ix', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'teacherid']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }

            $index = new xmldb_index('current_course_ix', XMLDB_INDEX_NOTUNIQUE, ['iscurrent', 'courseid']);
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }

        upgrade_plugin_savepoint(true, 2027010692, 'local', 'seguimientoacademico_v2');
    }

    return true;
}