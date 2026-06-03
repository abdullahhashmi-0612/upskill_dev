<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_feedback_reminder', get_string('pluginname', 'local_feedback_reminder'));

    $settings->add(new admin_setting_configcheckbox(
        'local_feedback_reminder/enable',
        get_string('enable', 'local_feedback_reminder'),
        'Enable Monthly feedback reminder emails',
        0
    ));

    $ADMIN->add('localplugins', $settings);
}
