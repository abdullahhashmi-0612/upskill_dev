<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_externalpage(
        'local_enable_selfenrol',
        get_string('pluginname', 'local_enable_selfenrol'),
        new moodle_url('/local/enable_selfenrol/index.php')
    );
    $ADMIN->add('localplugins', $settings);
}
