<?php
require('../../config.php');
require_once($CFG->libdir.'/tablelib.php');
require_once($CFG->dirroot.'/local/course_assignment/lib.php');
require_login();

$userid = required_param('id', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$context = context_system::instance();
require_capability('local/course_assignment:viewmyteam', $context);

// Verify the target user has at least one assignment from the logged-in user (security: only show users you've assigned)
$hasaccess = $DB->record_exists('local_course_assignment', [
    'userid' => $userid,
    'assignedby' => $USER->id
]);
if (!$hasaccess) {
    throw new moodle_exception('nopermission', 'local_course_assignment');
}

$user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

// Get all course assignments for this user
$assignments = $DB->get_records_sql("
    SELECT lca.id, lca.courseid, lca.userid, lca.assignedby, lca.duedate, lca.timecreated,
           c.fullname AS coursename, c.category,
           cc.name AS categoryname,
           u.firstname AS assignerfirstname, u.lastname AS assignerlastname
    FROM {local_course_assignment} lca
    JOIN {course} c ON c.id = lca.courseid
    LEFT JOIN {course_categories} cc ON cc.id = c.category
    JOIN {user} u ON u.id = lca.assignedby
    WHERE lca.userid = ?
    ORDER BY lca.timecreated DESC
", [$userid]);

// Handle download
if (in_array($download, ['xlsx', 'pdf'])) {
    $filename = clean_filename(fullname($user) . ' ' . $user->username . ' user details') . '_' . date('Y-m-d_His');

    $columns = [
        'coursename' => get_string('coursename', 'local_course_assignment'),
        'categoryname' => get_string('categoryname', 'local_course_assignment'),
        'assigneddate' => get_string('assigneddate', 'local_course_assignment'),
        'duedate' => get_string('duedate', 'local_course_assignment'),
        'assignedby' => get_string('assignedby', 'local_course_assignment'),
        'completionstatus' => get_string('completionstatus', 'local_course_assignment'),
    ];

    $iterator = [];
    foreach ($assignments as $a) {
        $status = local_course_assignment_completion_status_for_export(
            (int)$a->courseid, (int)$a->userid, (int)$a->duedate
        );
        $iterator[] = [
            'coursename' => format_string($a->coursename),
            'categoryname' => $a->categoryname ? format_string($a->categoryname) : '-',
            'assigneddate' => userdate($a->timecreated),
            'duedate' => userdate($a->duedate),
            'assignedby' => fullname((object)[
                'firstname' => $a->assignerfirstname,
                'lastname' => $a->assignerlastname
            ]),
            'completionstatus' => $status['text'],
            'completionstatus_color' => $status['color'],
        ];
    }

    if ($download === 'pdf') {
        \core\dataformat::download_data($filename, 'pdf', $columns, $iterator,
            function($record, $supportshtml) {
                $result = [
                    'coursename' => $record['coursename'],
                    'categoryname' => $record['categoryname'],
                    'assigneddate' => $record['assigneddate'],
                    'duedate' => $record['duedate'],
                    'assignedby' => $record['assignedby'],
                    'completionstatus' => $record['completionstatus'],
                ];
                if ($supportshtml && !empty($record['completionstatus_color'])) {
                    $color = ($record['completionstatus_color'] === 'red') ? '#dc3545' : '#28a745';
                    $result['completionstatus'] = '<span style="color:' . $color . '">' . s($record['completionstatus']) . '</span>';
                }
                return $result;
            }
        );
    } else {
        // XLSX with cell colors using MoodleExcelWorkbook
        require_once($CFG->libdir . '/excellib.class.php');
        $workbook = new \MoodleExcelWorkbook('-');
        $sheet = $workbook->add_worksheet('User Details');

        $formatgreen = $workbook->add_format(['color' => '#28a745']);
        $formatred = $workbook->add_format(['color' => '#dc3545']);

        $col = 0;
        foreach ($columns as $header) {
            $sheet->write_string(0, $col++, $header);
        }

        $row = 1;
        foreach ($iterator as $r) {
            $sheet->write_string($row, 0, $r['coursename']);
            $sheet->write_string($row, 1, $r['categoryname']);
            $sheet->write_string($row, 2, $r['assigneddate']);
            $sheet->write_string($row, 3, $r['duedate']);
            $sheet->write_string($row, 4, $r['assignedby']);
            $format = null;
            if ($r['completionstatus_color'] === 'green') {
                $format = $formatgreen;
            } else if ($r['completionstatus_color'] === 'red') {
                $format = $formatred;
            }
            $sheet->write_string($row, 5, $r['completionstatus'], $format);
            $row++;
        }

        $workbook->send($filename);
        $workbook->close();
    }
    exit;
}

$PAGE->set_url(new moodle_url('/local/course_assignment/userdetails.php', ['id' => $userid]));
$PAGE->set_context($context);
$PAGE->set_title(fullname($user));
$PAGE->set_heading(fullname($user));

// Breadcrumb
$PAGE->navbar->add(get_string('myassigned', 'local_course_assignment'), new moodle_url('/local/course_assignment/myassigned.php'));
$PAGE->navbar->add(fullname($user));

echo $OUTPUT->header();

// Download dropdown + button
$downloadurl = new moodle_url('/local/course_assignment/userdetails.php', ['id' => $userid]);
$select = html_writer::select(
    ['xlsx' => get_string('downloadxlsx', 'local_course_assignment'), 'pdf' => get_string('downloadpdf', 'local_course_assignment')],
    'download',
    'xlsx',
    false,
    ['id' => 'userdetails-download-format', 'class' => 'custom-select mr-2']
);
$button = html_writer::tag('button', get_string('download', 'local_course_assignment'), [
    'type' => 'button',
    'class' => 'btn btn-primary',
    'id' => 'userdetails-download-btn'
]);
$script = "
document.getElementById('userdetails-download-btn').addEventListener('click', function() {
    var format = document.getElementById('userdetails-download-format').value;
    window.location.href = '" . $downloadurl->out(false) . "&download=' + format;
});
";
echo html_writer::div($select . $button . html_writer::tag('script', $script), 'mb-3 d-flex align-items-center');

$table = new flexible_table('user-details-table');
$table->define_columns(['coursename', 'categoryname', 'assigneddate', 'duedate', 'assignedby', 'completionstatus', 'actions']);
$table->define_headers([
    get_string('coursename', 'local_course_assignment'),
    get_string('categoryname', 'local_course_assignment'),
    get_string('assigneddate', 'local_course_assignment'),
    get_string('duedate', 'local_course_assignment'),
    get_string('assignedby', 'local_course_assignment'),
    get_string('completionstatus', 'local_course_assignment'),
    '',
]);

$table->setup();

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
        (int)$a->courseid, (int)$a->userid, (int)$a->duedate
    );

    $deleteurl = new moodle_url('/local/course_assignment/delete.php', [
        'id' => $a->id,
        'sesskey' => sesskey(),
    ]);
    $canremove = ($a->assignedby == $USER->id) || is_siteadmin();
    $actions = '';
    if ($canremove) {
        $actions = html_writer::link(
            $deleteurl,
            $OUTPUT->pix_icon('t/delete', get_string('delete', 'local_course_assignment')),
            [
                'class' => 'btn btn-link text-danger',
                'title' => get_string('delete', 'local_course_assignment'),
                'onclick' => "return confirm('" . addslashes(get_string('deleteconfirm', 'local_course_assignment')) . "');",
            ]
        );
    }

    $table->add_data([
        $coursename,
        $categoryname,
        $assigneddate,
        $duedate,
        $assignedby,
        $completionstatus,
        $actions,
    ]);
}

$table->finish_output();

echo $OUTPUT->footer();
