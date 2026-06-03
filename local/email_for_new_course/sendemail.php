<?php
require_once(__DIR__ . '/../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_url(new moodle_url('/local/email_for_new_course/sendemail.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('sendemail', 'local_email_for_new_course'));
$PAGE->set_heading(get_string('sendemail', 'local_email_for_new_course'));

echo $OUTPUT->header();
global $CFG;

require_once($CFG->dirroot . '/local/email_for_new_course/classes/form/email_form.php');

$mform = new \local_email_for_new_course\form\email_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/my/'));
} 
else if ($data = $mform->get_data()) {
    $course = get_course($data->courseid);
    $courselink = new moodle_url('/course/view.php', ['id' => $course->id]);

    $subject = $data->subject;

    // new body
    $coursename = format_string($course->fullname);
    $courseurl = $courselink->out();

    // $imageurl = (new moodle_url('/local/email_for_new_course/pix/banner.png'))->out();
    // $imageurl = $OUTPUT->image_url('banner', 'local_email_for_new_course')->out(false);
    // $imageurl = 'https://i.postimg.cc/TYh6T5hj/new-course-Banner-Template.jpg';
    // $imageurl = $CFG->wwwroot.'/local/email_for_new_couruse/pix/banner.jpg';
    $imageurl = 'https://drive.google.com/uc?export=view&id=1wnJ9hS6oguG860N4jPdypK4z3-MIr_zp';




    $a = new stdClass();
    $a->courseurl = $courseurl;
    $a->coursename = $coursename;
    $a->imageurl = $imageurl;

    // Check if the body field is empty or not
    $custombody = trim($data->body['text']);

    if (!empty($custombody)) {
        // Always prepend the image to the custom message
        $body = '<img src="' . $imageurl . '" alt="Course Banner" style="max-width: 100%; height: auto;"><br><br><br>' . nl2br($custombody);
    } else {
        // Use the default template
        $body = get_string('defaultbody', 'local_email_for_new_course', $a);
    }
    // $body = trim($data->body['text']) ?: get_string('defaultbody', 'local_email_for_new_course', $a);
    // echo '<pre>';
    // print_r($body);die;
    $users = get_users(true); // All users
    foreach ($users as $user) {
        email_to_user($user, core_user::get_noreply_user(), $subject, strip_tags($body), $body);
    }

    echo $OUTPUT->notification(get_string('emailsent', 'local_email_for_new_course'), 'notifysuccess');
}

$mform->display();

echo $OUTPUT->footer();

