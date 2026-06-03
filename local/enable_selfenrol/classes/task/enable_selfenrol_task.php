<?php
namespace local_enable_selfenrol\task;

defined('MOODLE_INTERNAL') || die();

class enable_selfenrol_task extends \core\task\adhoc_task {

    public function __construct($courseid = null) {
        if ($courseid) {
            $this->set_component('local_enable_selfenrol');
            $this->set_custom_data(['courseid' => $courseid]);
        }
    }

    public function execute() {
        $data = $this->get_custom_data();
        if (empty($data->courseid)) {
            return;
        }

        // Wait a short moment to ensure enrol instances are created.
        sleep(2);

        \local_enable_selfenrol\selfenrol_manager::enable_or_add_self_enrol($data->courseid);
    }
}
