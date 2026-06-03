<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cefrspeakingeval', get_string('pluginname', 'local_cefrspeakingeval'));

    $settings->add(new admin_setting_configtext(
        'local_cefrspeakingeval/speakingquizid',
        get_string('speakingquizid', 'local_cefrspeakingeval'),
        get_string('speakingquizid_desc', 'local_cefrspeakingeval'),
        '',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configselect(
        'local_cefrspeakingeval/sttbackend',
        get_string('sttbackend', 'local_cefrspeakingeval'),
        get_string('sttbackend_desc', 'local_cefrspeakingeval'),
        'huggingfaceapi',
        [
            'huggingfaceapi' => get_string('sttbackend_huggingfaceapi', 'local_cefrspeakingeval'),
            'localwhisper' => get_string('sttbackend_localwhisper', 'local_cefrspeakingeval'),
        ]
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_cefrspeakingeval/huggingfaceapitoken',
        get_string('huggingfaceapitoken', 'local_cefrspeakingeval'),
        get_string('huggingfaceapitoken_desc', 'local_cefrspeakingeval'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_cefrspeakingeval/sttmodel',
        get_string('sttmodel', 'local_cefrspeakingeval'),
        get_string('sttmodel_desc', 'local_cefrspeakingeval'),
        'openai/whisper-large-v3',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_cefrspeakingeval/pythonpath',
        get_string('pythonpath', 'local_cefrspeakingeval'),
        get_string('pythonpath_desc', 'local_cefrspeakingeval'),
        '/usr/bin/python3',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_cefrspeakingeval/whisperscriptpath',
        get_string('whisperscriptpath', 'local_cefrspeakingeval'),
        get_string('whisperscriptpath_desc', 'local_cefrspeakingeval'),
        $CFG->dirroot . '/local/cefrspeakingeval/scripts/transcribe_whisper.py',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_cefrspeakingeval/maxaudiosize',
        get_string('maxaudiosize', 'local_cefrspeakingeval'),
        get_string('maxaudiosize_desc', 'local_cefrspeakingeval'),
        '26214400',
        PARAM_INT
    ));

    foreach (['grammar', 'comprehension', 'clarity', 'vocabulary'] as $criterion) {
        $settings->add(new admin_setting_configtext(
            'local_cefrspeakingeval/' . $criterion . 'weight',
            get_string($criterion . 'weight', 'local_cefrspeakingeval'),
            get_string('weight_desc', 'local_cefrspeakingeval'),
            '25',
            PARAM_INT
        ));
    }

    $settings->add(new admin_setting_configcheckbox(
        'local_cefrspeakingeval/autograde',
        get_string('autograde', 'local_cefrspeakingeval'),
        get_string('autograde_desc', 'local_cefrspeakingeval'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_cefrspeakingeval_diagnostics',
        get_string('diagnostics', 'local_cefrspeakingeval'),
        new moodle_url('/local/cefrspeakingeval/diagnostics.php'),
        'local/cefrspeakingeval:manage'
    ));
}
