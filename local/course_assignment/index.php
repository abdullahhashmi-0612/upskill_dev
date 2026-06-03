<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/course_assignment/forms/assign_due_form.php');
require_once($CFG->dirroot . '/local/course_assignment/lib.php');

require_login();
$context = context_system::instance();
require_capability('local/course_assignment:assign', $context);

$PAGE->set_url(new moodle_url('/local/course_assignment/index.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('assign_heading', 'local_course_assignment'));
$PAGE->set_heading(get_string('assign_heading', 'local_course_assignment'));

$mform = new assign_due_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/my'));
} else if ($data = $mform->get_data()) {
    $assignedby = $USER->id;
    $duedate = (int)$data->duedate;

    // Validate courseid
    $courseid = !empty($data->courseid) ? (int)$data->courseid : 0;
    if ($courseid === 0) {
        throw new moodle_exception('nocourseselected', 'local_course_assignment');
    }

    // Support multiple users
    $userids = [];
    if (!empty($data->userids) && is_array($data->userids)) {
        $userids = $data->userids;
    } else if (!empty($data->userid)) {
        $userids = [(int)$data->userid];
    }

    foreach ($userids as $uid) {
        local_course_assignment_assign($courseid, (int)$uid, $assignedby, $duedate);
    }

    redirect($PAGE->url, get_string('assignmentadded', 'local_course_assignment'), 2);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('assign_heading', 'local_course_assignment'));
$mform->display();
echo $OUTPUT->footer();
