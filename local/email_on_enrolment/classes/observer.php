<?php
namespace local_email_on_enrolment;

defined('MOODLE_INTERNAL') || die();

class observer {

    public static function user_enrolled(\core\event\user_enrolment_created $event) {
    global $DB, $CFG;

    error_log('LOCAL EMAIL ON ENROLMENT: OBSERVER FIRED for user ' . $event->relateduserid);

    $data = $event->get_data();
    $other = $data['other'] ?? [];
    $enrolmethod = $other['enrol'] ?? null;

    if (!$enrolmethod) {
        error_log('Enrol method not found in event, skipping email');
        return;
    }

    // Fetch the enrol instance (optional, but good for extra info)
    $enrol = $DB->get_record('enrol', ['courseid' => $event->courseid, 'enrol' => $enrolmethod], '*', IGNORE_MISSING);
    if (!$enrol) {
        error_log("Enrol record not found for course {$event->courseid} and method {$enrolmethod}");
        return;
    }

    error_log('Enrol instance: ' . print_r($enrol, true));

    // Check if this enrol method is enabled in plugin settings
    $enabledmethods = get_config('local_email_on_enrolment', 'enrolmethods') ?: '';
    $enabledmethods = $enabledmethods ? explode(',', $enabledmethods) : [];

    error_log("Enabled methods: " . implode(',', $enabledmethods));
    error_log("Current enrol plugin: " . $enrol->enrol);

    if (!in_array($enrol->enrol, $enabledmethods)) {
        error_log("Enrol method {$enrol->enrol} not selected, skipping email");
        return;
    }

    // Get user and course
    $user   = $DB->get_record('user', ['id' => $event->relateduserid], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $event->courseid], '*', MUST_EXIST);

    // Send the email
    self::send_enrolment_email($user, $course);
}


    private static function send_enrolment_email($user, $course) {
        global $CFG;

        $subject = "You have been enrolled in {$course->fullname}";

        $message = "
        Hello {$user->firstname},

        You have been enrolled in the course:

        Course Name: {$course->fullname}

        Access the course here:
        {$CFG->wwwroot}/course/view.php?id={$course->id}

        Best regards,
        Team L&D
        ";
        // Debug info about enrolment plugin
        error_log("User {$user->id} enrolled in course {$course->id} via enrol plugin {$course->id} before email functionality");

        $sent = email_to_user(
            $user,
            \core_user::get_support_user(),
            $subject,
            $message
        );
        if ($sent) {
            error_log("Email sent to user {$user->id} for course {$course->id}");
        } else {
            error_log("Failed to send email to user {$user->id} for course {$course->id}");
        }

        // Debug info about enrolment plugin
        error_log("User {$user->id} enrolled in course {$course->id} via enrol plugin {$course->id}");
    }
}
