<?php

namespace local_course_progress_snapshot\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/completion/completion_completion.php');
require_once($CFG->libdir . '/completionlib.php'); // ✅ ADD THIS

class send_progress_snapshot_task extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('send_progress_snapshot_task', 'local_course_progress_snapshot');
    }

    public function execute() {
        global $DB;

        $enabled = get_config('local_course_progress_snapshot', 'enable');
        if (!$enabled) {
            mtrace("Plugin is disabled. Exiting.");   
            return;
        }

        $frequency = get_config('local_course_progress_snapshot', 'frequency');
        $lastsent = get_config('local_course_progress_snapshot', 'lastsent');
        $now = time();

        if (!$this->should_send($lastsent, $frequency, $now)) {
            mtrace("Not time to send emails yet. Frequency: $frequency");
            return;
        }

        set_config('lastsent', $now, 'local_course_progress_snapshot');
        mtrace("Sending progress snapshot emails...");
        
        $courses = $DB->get_records('course', ['visible' => 1]);
        mtrace("Total visible courses: " . count($courses));

        foreach ($courses as $course) {
            if ($course->id == SITEID) continue;

            $completion = new \completion_info($course);
            $activities = $completion->get_activities();
            if (count($activities) === 0) {
                mtrace("Skipping course '{$course->fullname}' — no activities.");
                continue;
            }

            $context = \context_course::instance($course->id);

            // ✅ Fetch only users with role 'employee'
            $sql = "SELECT u.*
                    FROM {user} u
                    JOIN {role_assignments} ra ON ra.userid = u.id
                    WHERE ra.roleid = :roleid AND ra.contextid = :contextid";
            $users = $DB->get_records_sql($sql, [
                'roleid' => 5, // employee role
                'contextid' => $context->id
            ]);

            mtrace("Course: {$course->fullname} | Employee users: " . count($users));

            foreach ($users as $user) {
                $this->send_progress_email($user, $course, $activities);
            }
        }
    }


    private function should_send($lastsent, $frequency, $now) {
        mtrace("🟡 should_send() called | lastsent: " . var_export($lastsent, true) . " | frequency: $frequency");
        if (!$lastsent) {
            mtrace("🟢 No lastsent found. Proceeding to send.");
            return true;
        }


        $lastdate = new \DateTime("@$lastsent"); // Convert timestamp to DateTime
        $now = new \DateTime("@$now"); // Convert timestamp to DateTime

        switch ($frequency) {
            case 'daily':
                // Send if not sent today
                return $lastdate->format('Y-m-d') !== $now->format('Y-m-d');

            case 'weekly':
                // Send if not sent this week (ISO-8601 week number)
                return $lastdate->format('oW') !== $now->format('oW');
            
            case 'biweekly': // ✅ NEW
                return ($now->getTimestamp() - $lastdate->getTimestamp()) >= (14 * 86400); // ✅ 14 days
        
            case 'monthly':
                // Send if not sent this month
                return $lastdate->format('Y-m') !== $now->format('Y-m');
        }


        return false;
    }

    private function send_progress_email($user, $course, $activities) {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            mtrace("Completion not enabled for course: {$course->fullname}");
            return;
        }

        $total = count($activities);
        $completed = 0;

        foreach ($activities as $activity) {
            $status = $completion->get_data($activity, false, $user->id);
            if ($status->completionstate == COMPLETION_COMPLETE || $status->completionstate == COMPLETION_COMPLETE_PASS) {
                $completed++;
            }
        }

        if ($total === 0) return; // Shouldn't happen, but safe check.

        $progress = round(($completed / $total) * 100);
        if ($progress >= 100) {
            mtrace("Skipping user {$user->email} - 100% complete.");
            return;
        }
        
        // Image URL
        $imageurl = 'https://drive.google.com/uc?export=view&id=1F9DuU0ARxqqfNfdEPm7U3uO0Rc3YX-M5';
        // Course URL
        $courseurl = $CFG->wwwroot."/course/view.php?id=$course->id";

        // ✅ Fetch enrolment date for this user in this course
        global $DB;
        $sql = "SELECT ue.timecreated
                FROM {user_enrolments} ue
                JOIN {enrol} e ON ue.enrolid = e.id
                WHERE ue.userid = :userid AND e.courseid = :courseid
            ORDER BY ue.timecreated ASC";
        $params = ['userid' => $user->id, 'courseid' => $course->id];
        $enrolmentrecord = $DB->get_record_sql($sql, $params);

        $enrolmentdate = $enrolmentrecord ? userdate($enrolmentrecord->timecreated, get_string('strftimedate', 'langconfig')) : 'N/A';
        
        // Create a simple progress bar (10 blocks wide).
        $blocks = floor($progress / 10);
        $bar = str_repeat("█", $blocks) . str_repeat("░", 10 - $blocks);
        
        $subject = "Course Progress Update";
        
        $a = new \stdClass();
        $a->imageurl = $imageurl;
        $a->firstname = $user->firstname;
        $a->coursename = $course->fullname;
        $a->progress = $progress;
        $a->bar = $bar;
        $a->courseurl = $courseurl;
        $a->enrolmentdate = $enrolmentdate;

        // ✅ DIFFERENT MESSAGE for <50% and ≥50%
        if ($progress < 50) {
            $body = get_string('body_under_50', 'local_course_progress_snapshot', $a);
        } else {
            $body = '<p>'.get_string('body_above_50', 'local_course_progress_snapshot', $a).'</p>';
        }
        $body = format_text($body, FORMAT_HTML); // 👈 This is key
        $user->mailformat = 1;

        $success = email_to_user($user, \core_user::get_noreply_user(), $subject, strip_tags($body), $body);

        // $success = email_to_user($user, \core_user::get_support_user(), 'Course Progress Update', $message);

        if ($success) {
            mtrace("✅ Email sent to: {$user->email} | Progress: {$progress}%");
        } else {
            mtrace("❌ Failed to send email to: {$user->email}");
        }
    }
}

