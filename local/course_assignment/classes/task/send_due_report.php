<?php
namespace local_course_assignment\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/course_assignment/lib.php');

class send_due_report extends \core\task\scheduled_task {
    public function get_name(): string {    
        return get_string('sendduereport', 'local_course_assignment');
    }

    public function execute() {
        global $DB, $CFG;

        if (!get_config('local_course_assignment', 'enable')) {
            mtrace('local_course_assignment: plugin disabled via settings.');
            return;
        }

        $now = time();

        // fetch overdue records where cached completionstatus = 0 and duedate in past
        $sql = "SELECT lca.*, u.username, u.firstname, u.lastname, u.email,
                u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename,
                c.fullname AS coursename
            FROM {local_course_assignment} lca
            JOIN {user} u ON u.id = lca.userid
            JOIN {course} c ON c.id = lca.courseid
            WHERE lca.duedate < :now AND lca.completionstatus = 0";
        $records = $DB->get_records_sql($sql, ['now' => $now]);

        if (empty($records)) {
            mtrace('local_course_assignment: no overdue records.');
            return;
        }

        // Refresh completion cache and group by assigner
        $byassigner = [];
        foreach ($records as $r) {
            $complete = \local_course_assignment\api::is_complete((int)$r->courseid, (int)$r->userid);
            if ($complete) {
                // update cached status
                $DB->update_record('local_course_assignment', (object)[
                    'id' => $r->id,
                    'completionstatus' => 1,
                    'timemodified' => $now
                ]);
                continue;
            }
            $byassigner[$r->assignedby][] = $r;
        }

        if (empty($byassigner)) {
            mtrace('local_course_assignment: none overdue after live check.');
            return;
        }

        require_once($CFG->libdir . '/csvlib.class.php');

        foreach ($byassigner as $assignerid => $rows) {
            $assigner = $DB->get_record('user', ['id' => $assignerid]);
            if (!$assigner) {
                mtrace("local_course_assignment: assigner id {$assignerid} not found.");
                continue;
            }

            $csv = new \csv_export_writer();
            $filename = 'overdue_report_'.$assignerid.'_'.date('Ymd_His', $now);
            $csv->set_filename($filename);

            $csv->add_data(['EmployeeID', 'Learner', 'Email', 'Course', 'Due date', 'Days overdue']);

            foreach ($rows as $r) {
                $days = max(0, (int)floor(($now - (int)$r->duedate) / 86400));
                $csv->add_data([
                    $r->username,
                    fullname($r),
                    $r->email,
                    format_string($r->coursename),
                    userdate($r->duedate),
                    $days
                ]);
            }

            $csvdata = $csv->print_csv_data(true);

            $path = make_temp_directory('local_course_assignment') . '/' . $filename . '.csv';
            file_put_contents($path, $csvdata);

            // Prepare email
            $supportuser = clone \core_user::get_support_user();
            if ($customfrom = get_config('local_course_assignment', 'reportfromname')) {
                $supportuser->firstname = $customfrom;
            }

            $subject = get_string('overduereport', 'local_course_assignment');
            $bodytext = get_string('overduereportmsg', 'local_course_assignment');

            email_to_user($assigner, $supportuser, $subject, $bodytext, $bodytext, $path, basename($path));
            @unlink($path);
        }

        mtrace('local_course_assignment: overdue reports processed.');
    }
}
