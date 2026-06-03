<?php
require_once('../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_url(new moodle_url('/local/enable_selfenrol/index.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('pluginname', 'local_enable_selfenrol'));
$PAGE->set_heading(get_string('pluginname', 'local_enable_selfenrol'));

echo $OUTPUT->header();

if (optional_param('enable', 0, PARAM_BOOL)) {
    require_once($CFG->dirroot . '/local/enable_selfenrol/classes/selfenrol_manager.php');
    \local_enable_selfenrol\selfenrol_manager::enable_self_enrol_all();
    echo $OUTPUT->notification(get_string('success', 'local_enable_selfenrol'), 'notifysuccess');
    echo $OUTPUT->continue_button(new moodle_url('/admin/category.php', ['category' => 'localplugins']));
} else {
    $url = new moodle_url('/local/enable_selfenrol/index.php', ['enable' => 1]);
    echo $OUTPUT->single_button($url, get_string('enableselfenrol', 'local_enable_selfenrol'));
}

echo $OUTPUT->footer();
