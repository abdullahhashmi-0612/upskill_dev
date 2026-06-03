<?php
namespace local_enable_selfenrol;

defined('MOODLE_INTERNAL') || die();

class selfenrol_manager {

    /**
     * Enable or add self enrolment for a course.
     */
    public static function enable_or_add_self_enrol($courseid) {
        global $DB;

        $selfplugin = enrol_get_plugin('self');
        if (!$selfplugin) {
            return; // Self enrol plugin not enabled in site.
        }

        // Get all self enrolment methods for this course.
        $instances = $DB->get_records('enrol', [
            'courseid' => $courseid,
            'enrol' => 'self'
        ]);

        if (!empty($instances)) {
            // ✅ Enable all existing self enrolment instances (in case they are disabled)
            foreach ($instances as $instance) {
                if ($instance->status != ENROL_INSTANCE_ENABLED) {
                    $instance->status = ENROL_INSTANCE_ENABLED;
                    $instance->timemodified = time();
                    $DB->update_record('enrol', $instance);
                }
            }
        } else {
            // ✅ If no self enrolment found, create one new instance.
            $instance = new \stdClass();
            $instance->enrol = 'self';
            $instance->status = ENROL_INSTANCE_ENABLED;
            $instance->courseid = $courseid;
            $instance->roleid = $selfplugin->get_config('roleid');
            $instance->name = null;
            $instance->customint6 = 1; // Allow unenrol.
            $instance->timecreated = time();
            $instance->timemodified = time();
            $DB->insert_record('enrol', $instance);
        }
    }

    /**
     * Bulk enable or add self enrolment for all courses.
     */
    public static function enable_self_enrol_all() {
        global $DB;
        $courses = $DB->get_records_select('course', 'id > 1');
        foreach ($courses as $course) {
            self::enable_or_add_self_enrol($course->id);
        }
    }
}
