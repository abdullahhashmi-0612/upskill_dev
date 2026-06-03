<?php
namespace local_enable_selfenrol;

defined('MOODLE_INTERNAL') || die();

class event_observer {

    public static function course_created(\core\event\base $event) {
        $courseid = $event->objectid;

        // Delay slightly to let Moodle finish post-creation tasks.
        \core\task\manager::queue_adhoc_task(
            new \local_enable_selfenrol\task\enable_selfenrol_task($courseid)
        );
    }
}
