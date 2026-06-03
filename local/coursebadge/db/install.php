<?php
// File: local/coursebadge/db/install.php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_coursebadge_install() {
    // No automatic badge creation on install.
    // Badge creation is handled via settings page or course create event.
    return true;
}