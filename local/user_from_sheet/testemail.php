<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/moodlelib.php');

$user = $DB->get_record('user', ['email' => 'syedabdullahshah19@gmail.com']);

if ($user) {
    $subject = 'Test Email';
    $message = 'This is a test message from your plugin.';

    $noreplyuser = \core_user::get_noreply_user();
    $status = email_to_user($user, $noreplyuser, $subject, $message);

    if ($status) {
        mtrace("✅ Email sent to {$user->email}");
    } else {
        mtrace("❌ Failed to send email to {$user->email}");
    }
} else {
    mtrace("❌ User not found.");
}
