<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_coursebadge_upgrade($oldversion) {
    global $DB, $CFG;

    require_once($CFG->dirroot . '/local/coursebadge/db/install.php');

    if ($oldversion < 2025042601) {
        error_log("Running local_coursebadge upgrade to version 2025042601");
        xmldb_local_coursebadge_install();
    }

    return true;
}