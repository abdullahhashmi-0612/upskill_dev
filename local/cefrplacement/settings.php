<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cefrplacement', get_string('settings', 'local_cefrplacement'));

    $settings->add(new admin_setting_configtext(
        'local_cefrplacement/placementquizid',
        get_string('legacyplacementquizid', 'local_cefrplacement'),
        get_string('legacyplacementquizid_desc', 'local_cefrplacement'),
        '',
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_cefrplacement_manage',
        get_string('manageassessments', 'local_cefrplacement'),
        new moodle_url('/local/cefrplacement/manage.php'),
        'local/cefrplacement:manageassessments'
    ));

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_cefrplacement_report',
        get_string('report', 'local_cefrplacement'),
        new moodle_url('/local/cefrplacement/index.php'),
        'local/cefrplacement:viewreport'
    ));
}
