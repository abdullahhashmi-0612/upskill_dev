<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Create a subcategory under localplugins for this plugin.
    $ADMIN->add('localplugins', new admin_category('local_email_for_new_course_category', get_string('pluginname', 'local_email_for_new_course')));

    // Settings page inside that category.
    $settings = new admin_settingpage('local_email_for_new_course', get_string('settings', 'local_email_for_new_course'));

    // Add settings to that page.
    $settings->add(new admin_setting_configcheckbox(
        'local_email_for_new_course/enable',
        get_string('enable', 'local_email_for_new_course'),
        get_string('enable_desc', 'local_email_for_new_course'),
        0
    ));

    // Add the settings page to the plugin category.
    $ADMIN->add('local_email_for_new_course_category', $settings);

    // Add your external page (send email page) under the same category.
    $ADMIN->add('local_email_for_new_course_category', new admin_externalpage(
        'sendemailpage',
        get_string('sendemail', 'local_email_for_new_course'),
        new moodle_url('/local/email_for_new_course/sendemail.php'),
        'moodle/site:config'
    ));
}
