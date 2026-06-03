<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Post-install hook for local_course_assignment.
 * Migrates data from local_course_due table when upgrading from course_due plugin.
 */
function xmldb_local_course_assignment_install() {
    global $DB;
    $dbman = $DB->get_manager();

    // Migrate from course_due plugin: if local_course_due exists, use it instead of fresh local_course_assignment.
    if ($dbman->table_exists('local_course_due') && $dbman->table_exists('local_course_assignment')) {
        $count = $DB->count_records('local_course_assignment');
        if ($count == 0) {
            $table = new xmldb_table('local_course_assignment');
            $dbman->drop_table($table);
            $oldtable = new xmldb_table('local_course_due');
            $dbman->rename_table($oldtable, 'local_course_assignment');
        } else {
            $table = new xmldb_table('local_course_due');
            $dbman->drop_table($table);
        }
    } else if ($dbman->table_exists('local_course_due') && !$dbman->table_exists('local_course_assignment')) {
        $oldtable = new xmldb_table('local_course_due');
        $dbman->rename_table($oldtable, 'local_course_assignment');
    }

    return true;
}
