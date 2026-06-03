<?php
namespace local_feedback_reminder\task;

defined('MOODLE_INTERNAL') || die();

use core\task\scheduled_task;
use core_user;
use moodle_url;
use context_course;

class send_feedback_reminder extends scheduled_task {
    public function get_name() {
        return get_string('taskname', 'local_feedback_reminder');
    }

    public function execute() {
        global $DB;

        // 🔹 Check if plugin is enabled in settings.
        $enabled = get_config('local_feedback_reminder', 'enable');
        if (empty($enabled)) {
            mtrace("Feedback reminder is disabled in plugin settings.");
            return true;
        }

        // Get this task’s record from DB
        $task = $DB->get_record('task_scheduled', [
            'classname' => '\local_feedback_reminder\task\send_feedback_reminder'
        ]);

        if ($task && $task->lastruntime) {
            $last_run_month = date('Ym', $task->lastruntime);
            $current_month  = date('Ym');

            // Only run once per month
            if ($last_run_month === $current_month) {
                mtrace("Feedback reminder already sent this month.");
                return true;
            }
        }

        // Your actual monthly logic here
        mtrace("Running monthly feedback reminder...");

        // 1️⃣ Get all roles that behave as teachers.
        $teacherroles = $DB->get_fieldset_select('role', 'id', "archetype = 'teacher'");
        if (empty($teacherroles)) {
            mtrace('No roles with archetype = teacher found.');
            return true;
        }

        // 2️⃣ Get all feedback activities across all courses.
        $feedbacks = $DB->get_records('feedback');
        if (empty($feedbacks)) {
            mtrace('No feedback activities found.');
            return true;
        }

        // 3️⃣ Get the module id for feedback module (used for linking).
        $feedbackmoduleid = $DB->get_field('modules', 'id', ['name' => 'feedback']);

        foreach ($feedbacks as $feedback) {
            $course = $DB->get_record('course', ['id' => $feedback->course]);
            if (!$course) {
                continue;
            }

            $context = context_course::instance($course->id);

            // 4️⃣ Get users with teacher-type roles assigned *in this course*.
            list($roleidsql, $roleparams) = $DB->get_in_or_equal($teacherroles, SQL_PARAMS_NAMED);
            $sql = "SELECT DISTINCT u.*
                      FROM {role_assignments} ra
                      JOIN {user} u ON u.id = ra.userid
                     WHERE ra.contextid = :contextid
                       AND ra.roleid $roleidsql
                       AND u.deleted = 0
                       AND u.suspended = 0";
            $params = array_merge(['contextid' => $context->id], $roleparams);
            $teachers = $DB->get_records_sql($sql, $params);

            if (empty($teachers)) {
                mtrace("No teachers found for course '{$course->fullname}'");
                continue;
            }

            // 5️⃣ Find the course module ID for this feedback instance.
            $cmid = $DB->get_field('course_modules', 'id', [
                'course' => $course->id,
                'instance' => $feedback->id,
                'module' => $feedbackmoduleid
            ]);

            if (!$cmid) {
                mtrace("No CMID found for feedback '{$feedback->name}' in course '{$course->fullname}'");
                continue;
            }

            // ✅ NEW: Check if this feedback has any responses
            $responsescount = $DB->count_records('feedback_completed', ['feedback' => $feedback->id]);
            if ($responsescount == 0) {
                mtrace("Skipping feedback '{$feedback->name}' in course '{$course->fullname}' — no responses yet.");
                continue;
            }

            $feedbackurl = new moodle_url('/mod/feedback/show_entries.php', ['id' => $cmid]);

            // 6️⃣ Send reminder email to each teacher.
            foreach ($teachers as $teacher) {
                $subject = get_string('email_subject', 'local_feedback_reminder', $course->fullname);

                $message = get_string('email_body', 'local_feedback_reminder', [
                    'teachername' => fullname($teacher),
                    'coursename' => $course->fullname,
                    'feedbackname' => $feedback->name,
                    'link' => $feedbackurl->out(false)
                ]);

                // Send the email.
                email_to_user($teacher, core_user::get_support_user(), $subject, $message);
                mtrace("Email sent to {$teacher->email} for feedback '{$feedback->name}' in course '{$course->fullname}'");
            }
        }

        return true;
    }
}
