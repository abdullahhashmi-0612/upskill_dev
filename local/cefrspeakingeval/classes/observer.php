<?php
namespace local_cefrspeakingeval;

defined('MOODLE_INTERNAL') || die();

use local_cefrspeakingeval\task\evaluate_attempt;
use local_cefrspeakingeval\service\quiz_config;
use mod_quiz\event\attempt_submitted;

class observer {
    public static function attempt_submitted(attempt_submitted $event): void {
        $eventquizid = isset($event->other['quizid']) ? (int)$event->other['quizid'] : 0;

        $autograde = get_config('local_cefrspeakingeval', 'autograde');
        if ($autograde !== false && !(bool)$autograde) {
            return;
        }

        if (!quiz_config::is_quiz_enabled_for_autograde($eventquizid)) {
            return;
        }

        $task = new evaluate_attempt();
        $task->set_custom_data([
            'attemptid' => (int)$event->objectid,
            'quizid' => $eventquizid,
        ]);
        \core\task\manager::queue_adhoc_task($task, true);
    }
}