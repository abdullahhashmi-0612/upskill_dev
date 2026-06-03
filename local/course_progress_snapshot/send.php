<?php
require_once('../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_url(new moodle_url('/local/course_progress_snapshot/send.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title("Send Progress Snapshot");
$PAGE->set_heading("Send Course Progress Snapshot");

echo $OUTPUT->header();
global $CFG;

if (optional_param('send', false, PARAM_BOOL)) {
    $courseid = required_param('courseid', PARAM_INT);

    require_once($CFG->dirroot . '/local/course_progress_snapshot/lib.php');
    local_course_progress_snapshot_send_email_for_course($courseid);

    echo $OUTPUT->notification("Progress snapshot email sent for course ID: $courseid", 'notifysuccess');
}

global $DB;
$courses = $DB->get_records('course', ['visible' => 1]);

echo '<div class="mt-5 border rounded" style="width: 50%; margin: auto; padding: 20px;">';

echo '<form method="post" onsubmit="return confirm(\'Are you sure you want to send progress snapshot emails?\')">';
echo '<label class="" for="courseid">Select Course: </label>';
echo '<select class="form-control" name="courseid" id="courseid">';
foreach ($courses as $course) {
    if ($course->id != SITEID) {
        echo '<option value="' . $course->id . '">' . format_string($course->fullname) . '</option>';
    }
}
echo '</select>';
echo '<br><br>';
echo '<input class="btn btn-primary" type="submit" name="send" value="Send Progress Snapshot Email">';
echo '</form>';

echo '</div>';


echo $OUTPUT->footer();
