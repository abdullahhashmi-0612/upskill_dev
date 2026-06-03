<?php
namespace local_cefrspeakingeval\task;

defined('MOODLE_INTERNAL') || die();

use local_cefrspeakingeval\service\attempt_evaluator;

class evaluate_attempt extends \core\task\adhoc_task {
    public function get_name(): string {
        return get_string('task:evaluateattempt', 'local_cefrspeakingeval');
    }

    public function execute(): void {
        $data = $this->get_custom_data();
        if (empty($data->attemptid)) {
            return;
        }

        (new attempt_evaluator())->evaluate((int)$data->attemptid);
    }
}
