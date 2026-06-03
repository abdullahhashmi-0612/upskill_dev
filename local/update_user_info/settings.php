<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) { // Only show to site admins.
    $ADMIN->add('localplugins', new admin_externalpage(
        'updateuserdata',                         // Unique page name
        get_string('pluginname', 'local_update_user_info'), // Link text
        new moodle_url('/local/update_user_info/index.php') // Target
    ));
}

