<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_update_lm_cat', get_string('pluginname', 'local_update_lm')));

    $settingspage = new admin_externalpage(
        'local_update_lm_upload',
        get_string('uploadlm', 'local_update_lm'),
        new moodle_url('/local/update_lm/upload.php'),
        'local/update_lm:upload'
    );

    $ADMIN->add('local_update_lm_cat', $settingspage);
}
