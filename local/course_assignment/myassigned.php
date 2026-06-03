<?php
require('../../config.php');
require_once($CFG->libdir.'/tablelib.php');
require_once($CFG->dirroot.'/local/course_assignment/lib.php');
require_login();

$context = context_system::instance();
require_capability('local/course_assignment:viewmyteam', $context);

$download = optional_param('download', '', PARAM_ALPHA);

// Get designation field id (custom profile field)
$designationfieldid = $DB->get_field('user_info_field', 'id', ['shortname' => 'designation'], IGNORE_MISSING);

// Get members: users whose assigner is the logged-in user
$members = $DB->get_records_sql("
    SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, u.username, u.department
    FROM {user} u
    JOIN {local_course_assignment} lca ON lca.userid = u.id
    WHERE lca.assignedby = ?
    ORDER BY u.lastname, u.firstname
", [$USER->id]);

// Handle download
if (in_array($download, ['xlsx', 'pdf'])) {
    $dataformat = ($download === 'xlsx') ? 'excel' : 'pdf';
    $filename = 'my_assigned_report_' . date('Y-m-d_His');

    $columns = [
        'employeeid' => get_string('employeeid', 'local_course_assignment'),
        'fullname' => get_string('fullname', 'local_course_assignment'),
        'department' => get_string('department', 'local_course_assignment'),
        'designation' => get_string('designation', 'local_course_assignment'),
        'assignedcourses' => get_string('assignedcourses', 'local_course_assignment'),
        'myassignedcourses' => get_string('myassignedcourses', 'local_course_assignment'),
    ];

    $iterator = [];
    foreach ($members as $member) {
        $department = !empty($member->department) ? $member->department : '-';
        $designation = '-';
        if ($designationfieldid) {
            $designationdata = $DB->get_record('user_info_data', [
                'userid' => $member->id,
                'fieldid' => $designationfieldid
            ]);
            $designation = $designationdata && !empty($designationdata->data) ? $designationdata->data : '-';
        }
        $assignedcourses = $DB->count_records('local_course_assignment', ['userid' => $member->id]);
        $myassignedcourses = $DB->count_records('local_course_assignment', [
            'userid' => $member->id,
            'assignedby' => $USER->id
        ]);
        $iterator[] = [
            'employeeid' => $member->username,
            'fullname' => fullname($member),
            'department' => $department,
            'designation' => $designation,
            'assignedcourses' => $assignedcourses,
            'myassignedcourses' => $myassignedcourses,
        ];
    }

    \core\dataformat::download_data($filename, $dataformat, $columns, $iterator);
    exit;
}

$PAGE->set_url(new moodle_url('/local/course_assignment/myassigned.php'));
$PAGE->set_context($context);
$PAGE->set_title('My Assigned');
$PAGE->set_heading('My Assigned');

echo $OUTPUT->header();

// Download dropdown + button
$downloadurl = new moodle_url('/local/course_assignment/myassigned.php');
$select = html_writer::select(
    ['xlsx' => get_string('downloadxlsx', 'local_course_assignment'), 'pdf' => get_string('downloadpdf', 'local_course_assignment')],
    'download',
    'xlsx',
    false,
    ['id' => 'myassigned-download-format', 'class' => 'custom-select mr-2']
);
$button = html_writer::tag('button', get_string('download', 'local_course_assignment'), [
    'type' => 'button',
    'class' => 'btn btn-primary',
    'id' => 'myassigned-download-btn'
]);
$script = "
document.getElementById('myassigned-download-btn').addEventListener('click', function() {
    var format = document.getElementById('myassigned-download-format').value;
    window.location.href = '" . $downloadurl->out(false) . "?download=' + format;
});
";
echo html_writer::div($select . $button . html_writer::tag('script', $script), 'mb-3 d-flex align-items-center');

// Build flexible_table
$table = new flexible_table('my-assigned-table');
$table->define_columns(['employeeid', 'fullname', 'department', 'designation', 'assignedcourses', 'myassignedcourses', 'viewdetails']);
$table->define_headers(['Employee ID', 'Fullname', 'Department', 'Designation', 'Assigned Courses', 'My Assigned Courses', '']);

$table->setup();

foreach ($members as $member) {
    // Department (core user field)
    $department = !empty($member->department) ? format_string($member->department) : '-';

    // Designation (custom profile field)
    $designation = '-';
    if ($designationfieldid) {
        $designationdata = $DB->get_record('user_info_data', [
            'userid' => $member->id,
            'fieldid' => $designationfieldid
        ]);
        $designation = $designationdata && !empty($designationdata->data) ? format_string($designationdata->data) : '-';
    }

    // Total assigned courses (by anyone)
    $assignedcourses = $DB->count_records('local_course_assignment', ['userid' => $member->id]);

    // My assigned courses (by logged-in user)
    $myassignedcourses = $DB->count_records('local_course_assignment', [
        'userid' => $member->id,
        'assignedby' => $USER->id
    ]);

    // Employee ID and Fullname (clickable to profile)
    $profileurl = new moodle_url('/user/profile.php', ['id' => $member->id]);
    $employeeid = html_writer::link($profileurl, $member->username);
    $fullname = html_writer::link($profileurl, fullname($member));

    // View Details button
    $detailsurl = new moodle_url('/local/course_assignment/userdetails.php', ['id' => $member->id]);
    $viewdetails = $OUTPUT->single_button($detailsurl, get_string('viewdetails', 'local_course_assignment'), 'get');

    $table->add_data([
        $employeeid,
        $fullname,
        $department,
        $designation,
        $assignedcourses,
        $myassignedcourses,
        $viewdetails
    ]);
}

$table->finish_output();

echo $OUTPUT->footer();
