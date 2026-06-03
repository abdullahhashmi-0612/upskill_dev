<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_user_from_sheet', get_string('pluginname', 'local_user_from_sheet'));

    $settings->add(new admin_setting_configtext(
        'local_user_from_sheet/sheetid',
        get_string('sheetid', 'local_user_from_sheet'),
        get_string('sheetid_desc', 'local_user_from_sheet'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_user_from_sheet/sheetrange',
        get_string('sheetrange', 'local_user_from_sheet'),
        get_string('sheetrange_desc', 'local_user_from_sheet'),
        'Sheet1!A2:M'
    ));

    $settings->add(new admin_setting_configtext(
        'local_user_from_sheet/credentialsfile',
        get_string('credentialsfile', 'local_user_from_sheet'),
        get_string('credentialsfile_desc', 'local_user_from_sheet'),
        $CFG->dirroot . '/local/user_from_sheet/google-credentials.json'
    ));

    $ADMIN->add('localplugins', $settings);
}
