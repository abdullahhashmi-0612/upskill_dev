<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_course_assignment', get_string('pluginname', 'local_course_assignment'));

    $settings->add(new admin_setting_configcheckbox(
        'local_course_assignment/enable',
        get_string('enable', 'local_course_assignment'),
        get_string('enable_desc', 'local_course_assignment'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_course_assignment/reportfromname',
        get_string('reportfromname', 'local_course_assignment'),
        '',
        'Course Assignment Bot'
    ));

    $ADMIN->add('localplugins', $settings);
}
