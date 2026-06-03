<?php
// For future use if hooks are needed.
// function local_course_progress_snapshot_send_email_for_course($courseid) {
//     global $DB;

//     $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
//     $context = context_course::instance($course->id);

//     // Get users enrolled in this course.
//     $enrolledusers = get_enrolled_users($context, '', 0, 'u.id, u.email, u.firstname, u.lastname');

//     foreach ($enrolledusers as $user) {
//         $completion = new completion_info($course);
//         $activities = $completion->get_activities();
//         $total = count($activities);
//         $completed = 0;

//         foreach ($activities as $activity) {
//             $status = $completion->get_data($activity, false, $user->id);
//             if ($status->completionstate == COMPLETION_COMPLETE || $status->completionstate == COMPLETION_COMPLETE_PASS) {
//                 $completed++;
//             }
//         }

//         $progress = ($total > 0) ? round(($completed / $total) * 100) : 'N/A';


//         $message = "Hi {$user->firstname},\n\nYour course progress for '{$course->fullname}' is {$progress}%.\nKeep going!";
        
//         email_to_user($user, core_user::get_support_user(), "Course Progress Update", $message);
//     }
// }


function local_course_progress_snapshot_send_email_for_course($courseid) {
    global $DB, $CFG;

    $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
    $context = context_course::instance($course->id);

    // Get all enrolled users.
    $enrolledusers = get_enrolled_users($context, '', 0, 'u.id, u.email, u.firstname, u.lastname');

    // Get 'employee' role ID(s).
    $studentroleids = $DB->get_records_menu('role', ['shortname' => 'employee'], '', 'id, shortname');
    $studentroleids = array_keys($studentroleids);

    // Course completion object.
    $completion = new completion_info($course);
    $activities = $completion->get_activities();
    $total = count($activities);

    // Skip courses with no completion-tracked activities.
    if ($total === 0) {
        mtrace("Skipped course '{$course->fullname}' (ID: $courseid) - No completion activities.");
        return;
    }

    foreach ($enrolledusers as $user) {
        // Check if user has 'employee' role.
        $roles = get_user_roles($context, $user->id);
        $hasstudentrole = false;

        foreach ($roles as $role) {
            if (in_array($role->roleid, $studentroleids)) {
                $hasstudentrole = true;
                break;
            }
        }

        if (!$hasstudentrole) {
            continue;
        }

        // Count completed activities.
        $completed = 0;
        foreach ($activities as $activity) {
            $status = $completion->get_data($activity, false, $user->id);
            if ($status->completionstate == COMPLETION_COMPLETE || $status->completionstate == COMPLETION_COMPLETE_PASS) {
                $completed++;
            }
        }

        $progress = round(($completed / $total) * 100);

        // Skip if progress is 100%.
        if ($progress >= 100) {
            continue;
        }

        // $imageurl = $CFG->wwwroot.'/local/course_progress_snapshot/pix/courseprogressbanner.jpeg';
        // $imageurl = 'https://drive.google.com/uc?export=download&id=1wnJ9hS6oguG860N4jPdypK4z3-MIr_zp';
        $imageurl = 'https://drive.google.com/uc?export=view&id=1F9DuU0ARxqqfNfdEPm7U3uO0Rc3YX-M5';
        // Course URL
        $courseurl = $CFG->wwwroot."/course/view.php?id=$course->id";
        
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

        // print_r($a);die;
        // Email message.
        // $message = "Hi {$user->firstname},\n\n";
        // $message .= "Here’s your progress for the course: \"{$course->fullname}\"\n\n";
        // $message .= "Progress: {$progress}%\n";
        // $message .= "Progress Bar: {$bar}\n\n";
        // $message .= "Keep up the good work and complete your course soon!";

        // ✅ MESSAGE BASED ON PROGRESS
        if ($progress < 50) {
            $body = get_string('body_under_50', 'local_course_progress_snapshot', $a);
            // $message = "Hey {$user->firstname},\n\n"
            //     . "Great start on \"{$course->fullname}\". You're {$progress}% in!.\n"
            //     . "Progress: {$bar}\n\n"
            //     . "Jump back in and keep the learning going. You've got this!\n\n\n"
            //     . "Your LMS Team";
        } else {
            $body = '<p>'.get_string('body_above_50', 'local_course_progress_snapshot', $a).'</p>';
            // $message = "Hey {$user->firstname},\n\n"
            //     . "You’re making great strides in \"{$course->fullname}\" —{$progress}% complete!.\n"
            //     . "Progress: {$bar}\n\n"
            //     . "Almost there—keep the momentum going!\n\n\n"
            //     . "Your LMS Team";
        }
        $body = format_text($body, FORMAT_HTML); // 👈 This is key
        $user->mailformat = 1;
        // echo '<pre>';
        // print_r($body);die;
        // Send the email.
        // email_to_user($user, core_user::get_support_user(), "Course Progress Update", $message);
        email_to_user($user, core_user::get_noreply_user(), $subject, strip_tags($body), $body);

        // Log the recipient info and progress.
        mtrace("Email sent to {$user->email} | Progress: {$progress}%");
    }
}

