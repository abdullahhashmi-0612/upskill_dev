<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_update_profile_from_sheet',
        get_string('pluginname', 'local_update_profile_from_sheet')
    );

    $settings->add(new admin_setting_configtext(
        'local_update_profile_from_sheet/sheeturl',
        get_string('sheetid', 'local_update_profile_from_sheet'),
        get_string('sheetid_desc', 'local_update_profile_from_sheet'),
        '',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_update_profile_from_sheet/field_lm',
        'LM field shortname',
        'Custom profile field shortname for Line Manager',
        'LM',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_update_profile_from_sheet/field_subdepartment',
        'Subdepartment field shortname',
        'Custom profile field shortname for Subdepartment',
        'subdepartment',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_update_profile_from_sheet/field_designation',
        'Designation field shortname',
        'Custom profile field shortname for Designation',
        'designation',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_update_profile_from_sheet/enabled',
        get_string('enabled', 'local_update_profile_from_sheet'),
        get_string('enabled_desc', 'local_update_profile_from_sheet'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
}
