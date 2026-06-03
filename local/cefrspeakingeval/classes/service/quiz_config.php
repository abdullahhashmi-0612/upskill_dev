<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class quiz_config {
    public static function configured_quiz_id(): int {
        $assessment = self::first_registry_autograde_assessment();
        if ($assessment) {
            return (int)$assessment->quizid;
        }

        return self::resolve_quiz_identifier((int)get_config('local_cefrspeakingeval', 'speakingquizid'));
    }

    public static function is_quiz_enabled_for_autograde(int $quizid): bool {
        if ($quizid <= 0) {
            return false;
        }

        if (class_exists('\\local_cefrplacement\\assessment_repository')) {
            try {
                if (\local_cefrplacement\assessment_repository::has_assessments()) {
                    $assessment = \local_cefrplacement\assessment_repository::get_enabled_by_quiz($quizid);
                    return $assessment !== null && !empty($assessment->autograde);
                }
            } catch (\Throwable $e) {
                // During upgrade or partial installs, fall back to the legacy setting below.
            }
        }

        $configuredquizid = self::resolve_quiz_identifier((int)get_config('local_cefrspeakingeval', 'speakingquizid'));
        return $configuredquizid > 0 && $configuredquizid === $quizid;
    }

    protected static function first_registry_autograde_assessment(): ?object {
        if (!class_exists('\\local_cefrplacement\\assessment_repository')) {
            return null;
        }

        try {
            return \local_cefrplacement\assessment_repository::get_first_autograde_assessment();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected static function resolve_quiz_identifier(int $id): int {
        global $DB;

        if ($id <= 0) {
            return 0;
        }

        if ($DB->record_exists('quiz', ['id' => $id])) {
            return $id;
        }

        $sql = "SELECT q.id
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {quiz} q ON q.id = cm.instance
                 WHERE cm.id = :cmid";
        return (int)$DB->get_field_sql($sql, ['modname' => 'quiz', 'cmid' => $id]);
    }
}