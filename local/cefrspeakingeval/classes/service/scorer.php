<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class scorer {
    public static function validate_result(array $result): void {
        foreach (['grammar', 'comprehension', 'communication_clarity', 'vocabulary'] as $criterion) {
            if (!isset($result[$criterion]['score'], $result[$criterion]['max'], $result[$criterion]['feedback'])) {
                throw new \RuntimeException('AI evaluation result is missing ' . $criterion . ' scoring data.');
            }
        }

        if (!isset($result['total_score'], $result['max_score'], $result['overall_feedback'])) {
            throw new \RuntimeException('AI evaluation result is missing total score data.');
        }

        if ((float)$result['max_score'] <= 0) {
            throw new \RuntimeException('AI evaluation max score must be greater than zero.');
        }
    }

    public static function normalize_mark(array $result, float $questionmaxmark): float {
        self::validate_result($result);
        if ($questionmaxmark <= 0) {
            throw new \RuntimeException('Question maximum mark must be greater than zero.');
        }

        $mark = $questionmaxmark * ((float)$result['total_score'] / (float)$result['max_score']);
        return round(max(0, min($questionmaxmark, $mark)), 5);
    }
}
