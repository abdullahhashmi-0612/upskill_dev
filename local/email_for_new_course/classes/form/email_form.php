<?php
namespace local_email_for_new_course\form;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");

class email_form extends \moodleform {
    public function definition() {
    $mform = $this->_form;

    $courses = get_courses(['sortorder' => 'ASC']);
    $options = ['' => get_string('selectcourse', 'local_email_for_new_course')];
    foreach ($courses as $course) {
        if ($course->id == 1) continue;
        $options[$course->id] = format_string($course->fullname);
    }

    // Start card and container
    $mform->addElement('html', '<div class="container my-4"><div class="card"><div class="card-body">');

    // Title
    $mform->addElement('html', '<h4 class="mb-4">Send Email Notification</h4>');

    // Course dropdown (no manual divs — let Moodle handle form layout)
    $mform->addElement('select', 'courseid', get_string('selectcourse', 'local_email_for_new_course'), $options);
    $mform->addRule('courseid', null, 'required', null, 'client');

    // Subject text input
    $mform->addElement('text', 'subject', get_string('subject', 'local_email_for_new_course'));
    $mform->setType('subject', PARAM_TEXT);
    $mform->setDefault('subject', get_string('defaultsubject', 'local_email_for_new_course'));

    // Body editor
    $mform->addElement('editor', 'body', get_string('message', 'local_email_for_new_course'), null, [
        'maxfiles' => 0,
        'context' => \context_system::instance(),
    ]);
    $mform->setType('body', PARAM_RAW);

    // Submit button (use Moodle form layout for alignment, no manual Bootstrap columns)
    $mform->addElement('submit', 'submitbutton', get_string('sendemail', 'local_email_for_new_course'), ['class' => 'btn btn-primary']);

    // End card and container
    $mform->addElement('html', '</div></div></div>');
}

}
