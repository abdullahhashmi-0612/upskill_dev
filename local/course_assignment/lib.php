<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Assign a due date record and ensure enrolment.
 *
 * @param int $courseid
 * @param int $userid
 * @param int $assignedby
 * @param int $duedate unix timestamp
 * @return bool
 */
function local_course_assignment_assign(int $courseid, int $userid, int $assignedby, int $duedate): bool {
    global $DB, $CFG, $SITE;

    $time = time();

    // Ensure manual enrol exists and user is enrolled.
    $manualplugin = enrol_get_plugin('manual');
    $instances = enrol_get_instances($courseid, true);
    $manualinstance = null;
    foreach ($instances as $inst) {
        if ($inst->enrol === 'manual') {
            $manualinstance = $inst;
            break;
        }
    }

    if (!$manualinstance) {
        // create manual instance
        $course = get_course($courseid);
        $fields = ['status' => ENROL_INSTANCE_ENABLED];
        $manualplugin->add_instance($course, $fields);
        $instances = enrol_get_instances($courseid, true);
        foreach ($instances as $inst) {
            if ($inst->enrol === 'manual') {
                $manualinstance = $inst;
                break;
            }
        }
    }

    // Determine student roleid (use shortname 'student')
    $studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
    if (!$studentroleid) {
        $studentroleid = 5; // fallback to 5
    }

    // Enrol user if not already.
    $coursecontext = context_course::instance($courseid);
    $already = is_enrolled($coursecontext, $userid, '', true);
    if (!$already && $manualinstance) {
        $manualplugin->enrol_user($manualinstance, $userid, $studentroleid);
    }

    // Upsert into local_course_assignment.
    $existing = $DB->get_record('local_course_assignment', ['courseid' => $courseid, 'userid' => $userid]);
    $record = new stdClass();
    $record->courseid = $courseid;
    $record->userid = $userid;
    $record->assignedby = $assignedby;
    $record->duedate = $duedate;
    $record->timemodified = $time;

    if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('local_course_assignment', $record);
    } else {
        $record->timecreated = $time;
        $record->completionstatus = 0;
        $DB->insert_record('local_course_assignment', $record);
    }

    // 📧 Send email notification to assignee
    $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    $assigner = $DB->get_record('user', ['id' => $assignedby], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

    $duedateformatted = userdate($duedate);
    $courseurl = new moodle_url('/course/view.php', ['id' => $courseid]);
    $assignerfullname = fullname($assigner);
    $assigneename = fullname($user);

    $emaildata = (object) [
        'firstname' => $user->firstname,
        'assignerfullname' => $assignerfullname,
        'coursename' => $course->fullname,
        'duedate' => $duedateformatted,
        'courseurl' => $courseurl->out(false),
        'sitename' => $SITE->fullname,
    ];

    $subject = get_string('email_subject', 'local_course_assignment', $course->fullname);
    $messagehtml = get_string('email_body', 'local_course_assignment', $emaildata);
    $messagetext = get_string('email_body_plain', 'local_course_assignment', $emaildata);

    // Use support user as sender for reliable delivery (assigner as from can fail due to maildisplay/domain restrictions).
    // Reply-To set to assigner so assignee can reply directly.
    $supportuser = core_user::get_support_user();
    email_to_user($user, $supportuser, $subject, $messagetext, $messagehtml, '', '', true, $assigner->email, $assignerfullname);

    // Send copy to assigner (CC equivalent - Moodle email_to_user has no CC support)
    $copydata = (object) [
        'assigneename' => $assigneename,
        'assignerfullname' => $assignerfullname,
        'coursename' => $course->fullname,
        'duedate' => $duedateformatted,
        'courseurl' => $courseurl->out(false),
    ];
    $copysubject = get_string('email_copy_subject', 'local_course_assignment', $assigneename);
    $copyhtml = get_string('email_copy_body', 'local_course_assignment', $copydata);
    $copytext = get_string('email_copy_body_plain', 'local_course_assignment', $copydata);
    email_to_user($assigner, $supportuser, $copysubject, $copytext, $copyhtml);

    return true;
}

/**
 * Remove a course assignment and unenrol the user from the course.
 * Only the assigner may unassign their own assignments, or site administrators may unassign any.
 *
 * @param int $assignmentid Record id in local_course_assignment
 * @param int $requestinguserid User performing the delete (assigner or site admin)
 * @return bool True on success
 */
function local_course_assignment_unassign(int $assignmentid, int $requestinguserid): bool {
    global $DB;

    $rec = $DB->get_record('local_course_assignment', ['id' => $assignmentid], '*', MUST_EXIST);

    $isassigner = ($rec->assignedby == $requestinguserid);
    $issiteadmin = is_siteadmin($requestinguserid);
    if (!$isassigner && !$issiteadmin) {
        return false;
    }

    $manualplugin = enrol_get_plugin('manual');
    $instances = enrol_get_instances($rec->courseid, true);
    foreach ($instances as $inst) {
        if ($inst->enrol === 'manual') {
            $manualplugin->unenrol_user($inst, $rec->userid);
            break;
        }
    }

    $DB->delete_records('local_course_assignment', ['id' => $assignmentid]);
    return true;
}

/**
 * Check if course is complete for a user (basic cached-table check).
 *
 * @param int $courseid
 * @param int $userid
 * @return bool
 */
function local_course_assignment_is_complete(int $courseid, int $userid): bool {
    global $DB;
    $rec = $DB->get_record('course_completions', ['course' => $courseid, 'userid' => $userid], 'timecompleted');
    return !empty($rec->timecompleted);
}

/**
 * Get formatted completion status HTML with overdue info and color.
 *
 * @param int $courseid
 * @param int $userid
 * @param int $duedate Unix timestamp
 * @return string HTML
 */
function local_course_assignment_format_completion_status(int $courseid, int $userid, int $duedate): string {
    global $DB;

    $rec = $DB->get_record('course_completions', ['course' => $courseid, 'userid' => $userid], 'timecompleted');
    $complete = $rec && !empty($rec->timecompleted);
    $timecompleted = ($rec && isset($rec->timecompleted)) ? (int)$rec->timecompleted : 0;

    $now = time();
    $overduedays = max(0, (int) floor(($now - $duedate) / 86400));

    if ($complete) {
        // Completed
        if ($timecompleted <= $duedate) {
            $text = get_string('completedbeforedue', 'local_course_assignment');
            return html_writer::span($text, 'text-success');
        }
        // Completed after due date
        $dayslate = max(0, (int) floor(($timecompleted - $duedate) / 86400));
        $text = get_string('completedoverdue', 'local_course_assignment', $dayslate);
        return html_writer::span($text, 'text-success');
    }

    // Incomplete
    if ($duedate < $now) {
        $text = get_string('overduedaysincomplete', 'local_course_assignment', $overduedays);
        return html_writer::span($text, 'text-danger');
    }

    return html_writer::span(get_string('incomplete', 'local_course_assignment'), '');
}

/**
 * Get completion status as plain text (for export).
 *
 * @param int $courseid
 * @param int $userid
 * @param int $duedate Unix timestamp
 * @return string
 */
function local_course_assignment_completion_status_text(int $courseid, int $userid, int $duedate): string {
    global $DB;

    $rec = $DB->get_record('course_completions', ['course' => $courseid, 'userid' => $userid], 'timecompleted');
    $complete = $rec && !empty($rec->timecompleted);
    $timecompleted = ($rec && isset($rec->timecompleted)) ? (int)$rec->timecompleted : 0;

    $now = time();
    $overduedays = max(0, (int) floor(($now - $duedate) / 86400));

    if ($complete) {
        if ($timecompleted <= $duedate) {
            return get_string('completedbeforedue', 'local_course_assignment');
        }
        $dayslate = max(0, (int) floor(($timecompleted - $duedate) / 86400));
        return get_string('completedoverdue', 'local_course_assignment', $dayslate);
    }

    if ($duedate < $now) {
        return get_string('overduedaysincomplete', 'local_course_assignment', $overduedays);
    }

    return get_string('incomplete', 'local_course_assignment');
}

/**
 * Get completion status text and color for export (PDF/XLSX).
 *
 * @param int $courseid
 * @param int $userid
 * @param int $duedate Unix timestamp
 * @return array ['text' => string, 'color' => 'red'|'green'|'']
 */
function local_course_assignment_completion_status_for_export(int $courseid, int $userid, int $duedate): array {
    global $DB;

    $rec = $DB->get_record('course_completions', ['course' => $courseid, 'userid' => $userid], 'timecompleted');
    $complete = $rec && !empty($rec->timecompleted);
    $timecompleted = ($rec && isset($rec->timecompleted)) ? (int)$rec->timecompleted : 0;

    $now = time();
    $overduedays = max(0, (int) floor(($now - $duedate) / 86400));

    if ($complete) {
        if ($timecompleted <= $duedate) {
            return ['text' => get_string('completedbeforedue', 'local_course_assignment'), 'color' => 'green'];
        }
        $dayslate = max(0, (int) floor(($timecompleted - $duedate) / 86400));
        return ['text' => get_string('completedoverdue', 'local_course_assignment', $dayslate), 'color' => 'green'];
    }

    if ($duedate < $now) {
        return ['text' => get_string('overduedaysincomplete', 'local_course_assignment', $overduedays), 'color' => 'red'];
    }

    return ['text' => get_string('incomplete', 'local_course_assignment'), 'color' => ''];
}


/**
 * Extend navigation for local plugin.
 */
function local_course_assignment_extend_navigation(global_navigation $nav) {
    global $PAGE;

    $context = \context_system::instance();
    if (has_capability('local/course_assignment:assign', $context)) {
        $url = new moodle_url('/local/course_assignment/index.php');
        $node = navigation_node::create(
            get_string('pluginname', 'local_course_assignment'),
            $url,
            navigation_node::TYPE_CUSTOM,
            null,
            'local_course_assignment',
            new pix_icon('i/report', '')
        );
        if (has_capability('local/course_assignment:viewmyteam', $context)) {
            $teamurl = new moodle_url('/local/course_assignment/myassigned.php');
            $teamnode = navigation_node::create(
                'My Assigned',
                $teamurl,
                navigation_node::TYPE_CUSTOM,
                null,
                'local_course_assignment_myassigned',
                new pix_icon('i/group', '')
            );
            $node->add_node($teamnode);
        }
        $nav->add_node($node);
    } else if (has_capability('local/course_assignment:viewmyteam', $context)) {
        $teamurl = new moodle_url('/local/course_assignment/myassigned.php');
        $teamnode = navigation_node::create(
            'My Assigned',
            $teamurl,
            navigation_node::TYPE_CUSTOM,
            null,
            'local_course_assignment_myassigned',
            new pix_icon('i/group', '')
        );
        $nav->add_node($teamnode);
    } else if (has_capability('local/course_assignment:viewown', $context)) {
        $mycoursesurl = new moodle_url('/local/course_assignment/mycourses.php');
        $mycoursesnode = navigation_node::create(
            get_string('myassignedcourses', 'local_course_assignment'),
            $mycoursesurl,
            navigation_node::TYPE_CUSTOM,
            null,
            'local_course_assignment_mycourses',
            new pix_icon('i/course', '')
        );
        $nav->add_node($mycoursesnode);
    }
}
