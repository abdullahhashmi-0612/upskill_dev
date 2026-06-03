<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_email_on_enrolment', get_string('pluginname', 'local_email_on_enrolment'));

    // Get all enabled enrolment plugins
    $enrolplugins = enrol_get_plugins(true);
    $options = [];
    foreach ($enrolplugins as $pluginname => $plugin) {
        $options[$pluginname] = ucfirst($pluginname); // human-readable name
    }

    // Add multi-checkboxes
    $settings->add(new admin_setting_configmulticheckbox(
        'local_email_on_enrolment/enrolmethods',
        get_string('enrolmethods', 'local_email_on_enrolment'),
        get_string('enrolmethods_desc', 'local_email_on_enrolment'),
        array_keys($options), // default selected
        $options
    ));

    $ADMIN->add('localplugins', $settings);
}
