<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage('local_security_awareness_email',
        get_string('pluginsettings', 'local_security_awareness_email'));

    $settings->add(new admin_setting_configcheckbox(
        'local_security_awareness_email/enable',
        get_string('enable', 'local_security_awareness_email'),
        get_string('enable_desc', 'local_security_awareness_email'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_security_awareness_email/subject',
        get_string('subject', 'local_security_awareness_email'),
        get_string('subject_desc', 'local_security_awareness_email'),
        'Monthly Security Awareness Update'
    ));

    $settings->add(new admin_setting_confightmleditor(
        'local_security_awareness_email/body',
        get_string('body', 'local_security_awareness_email'),
        get_string('body_desc', 'local_security_awareness_email'),
        '<p>Hello {fullname},</p><p>Please review this month’s security awareness tips.</p>'
    ));

    // $settings->add(new admin_setting_configstoredfile(
    //     'local_security_awareness_email/banner',
    //     get_string('banner', 'local_security_awareness_email'),
    //     get_string('banner_desc', 'local_security_awareness_email'),
    //     'banner'
    // ));
    $settings->add(new admin_setting_configtext(
        'local_security_awareness_email/banner',
        get_string('banner', 'local_security_awareness_email'),
        get_string('banner', 'local_security_awareness_email'),
        'Monthly Security Awareness Update'
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_security_awareness_email/exclude_emails',
        get_string('exclude_emails', 'local_security_awareness_email'),
        get_string('exclude_emails_desc', 'local_security_awareness_email'),
        ''
    ));

    $ADMIN->add('localplugins', $settings);
}
