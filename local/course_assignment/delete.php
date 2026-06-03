<?php
require('../../config.php');
require_once($CFG->dirroot.'/local/course_assignment/lib.php');
require_login();

$assignmentid = required_param('id', PARAM_INT);
$sesskey = required_param('sesskey', PARAM_RAW);

if (!confirm_sesskey($sesskey)) {
    throw new moodle_exception('invalidsesskey');
}

$rec = $DB->get_record('local_course_assignment', ['id' => $assignmentid], '*', MUST_EXIST);
$userid = $rec->userid;

$context = context_system::instance();
require_capability('local/course_assignment:viewmyteam', $context);

if (local_course_assignment_unassign($assignmentid, $USER->id)) {
    redirect(
        new moodle_url('/local/course_assignment/userdetails.php', ['id' => $userid]),
        get_string('assignmentremoved', 'local_course_assignment'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
} else {
    throw new moodle_exception('nopermission', 'local_course_assignment');
}
