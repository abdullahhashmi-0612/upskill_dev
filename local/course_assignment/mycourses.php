<?php
require('../../config.php');
require_once($CFG->libdir.'/tablelib.php');
require_once($CFG->dirroot.'/local/course_assignment/lib.php');
require_login();

$context = context_system::instance();
require_capability('local/course_assignment:viewown', $context);

$PAGE->set_url(new moodle_url('/local/course_assignment/mycourses.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('myassignedcourses', 'local_course_assignment'));
$PAGE->set_heading(get_string('myassignedcourses', 'local_course_assignment'));

echo $OUTPUT->header();

// Get all course assignments for the logged-in user
$assignments = $DB->get_records_sql("
    SELECT lca.id, lca.courseid, lca.duedate, lca.timecreated,
           c.fullname AS coursename,
           cc.name AS categoryname,
           u.firstname AS assignerfirstname, u.lastname AS assignerlastname
    FROM {local_course_assignment} lca
    JOIN {course} c ON c.id = lca.courseid
    LEFT JOIN {course_categories} cc ON cc.id = c.category
    JOIN {user} u ON u.id = lca.assignedby
    WHERE lca.userid = ?
    ORDER BY lca.duedate ASC
", [$USER->id]);

$table = new flexible_table('my-assigned-courses-table');
$table->define_columns(['coursename', 'categoryname', 'assigneddate', 'duedate', 'assignedby', 'completionstatus']);
$table->define_headers([
    get_string('coursename', 'local_course_assignment'),
    get_string('categoryname', 'local_course_assignment'),
    get_string('assigneddate', 'local_course_assignment'),
    get_string('duedate', 'local_course_assignment'),
    get_string('assignedby', 'local_course_assignment'),
    get_string('completionstatus', 'local_course_assignment'),
]);

$table->setup();

if (empty($assignments)) {
    echo html_writer::div(get_string('noassignedcourses', 'local_course_assignment'), 'alert alert-info');
} else {
    foreach ($assignments as $a) {
        $coursename = html_writer::link(
            new moodle_url('/course/view.php', ['id' => $a->courseid]),
            format_string($a->coursename)
        );
        $categoryname = $a->categoryname ? format_string($a->categoryname) : '-';
        $assigneddate = userdate($a->timecreated);
        $duedate = userdate($a->duedate);
        $assignedby = fullname((object)[
            'firstname' => $a->assignerfirstname,
            'lastname' => $a->assignerlastname
        ]);

        $completionstatus = local_course_assignment_format_completion_status(
            (int)$a->courseid, (int)$USER->id, (int)$a->duedate
        );

        $table->add_data([
            $coursename,
            $categoryname,
            $assigneddate,
            $duedate,
            $assignedby,
            $completionstatus
        ]);
    }
    $table->finish_output();
}

echo $OUTPUT->footer();
