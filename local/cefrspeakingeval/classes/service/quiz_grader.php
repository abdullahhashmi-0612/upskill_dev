<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

class quiz_grader {
    public function grade(quiz_attempt $attemptobj, \question_attempt $qa, int $slot, float $mark, string $comment): void {
        global $DB;

        $quba = \question_engine::load_questions_usage_by_activity($attemptobj->get_uniqueid());
        $quba->manual_grade($slot, $comment, $mark, FORMAT_HTML);
        \question_engine::save_questions_usage_by_activity($quba);

        $attempt = $attemptobj->get_attempt();
        $attempt->timemodified = time();
        if ($attempt->state === quiz_attempt::FINISHED) {
            $attempt->sumgrades = $quba->get_total_mark();
            $attempt->gradednotificationsenttime = $attempt->timefinish ?: time();
        }
        $DB->update_record('quiz_attempts', $attempt);

        $gradecalculator = quiz_settings::create($attemptobj->get_quizid(), $attemptobj->get_userid())->get_grade_calculator();
        $gradecalculator->recompute_final_grade($attemptobj->get_userid());

        $params = [
            'objectid' => $qa->get_question_id(),
            'courseid' => $attemptobj->get_courseid(),
            'context' => $attemptobj->get_context(),
            'other' => [
                'quizid' => $attemptobj->get_quizid(),
                'attemptid' => $attemptobj->get_attemptid(),
                'slot' => $slot,
            ],
        ];
        $event = \mod_quiz\event\question_manually_graded::create($params);
        $event->trigger();
    }
}
