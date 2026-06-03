<?php
namespace local_course_assignment;

defined('MOODLE_INTERNAL') || die();

class api {
    /**
     * Convenience wrapper to assign a duedate.
     *
     * @param int $courseid
     * @param int $userid
     * @param int $assignedby
     * @param int $duedate
     * @return void
     */
    public static function assign(int $courseid, int $userid, int $assignedby, int $duedate): void {
        \local_course_assignment_assign($courseid, $userid, $assignedby, $duedate);
    }

    public static function is_complete(int $courseid, int $userid): bool {
        return \local_course_assignment_is_complete($courseid, $userid);
    }
}
