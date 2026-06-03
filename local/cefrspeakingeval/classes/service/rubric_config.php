<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class rubric_config {
    public static function weights(): array {
        return [
            'grammar' => self::weight('grammarweight'),
            'comprehension' => self::weight('comprehensionweight'),
            'clarity' => self::weight('clarityweight'),
            'vocabulary' => self::weight('vocabularyweight'),
        ];
    }

    protected static function weight(string $name): int {
        $value = (int)get_config('local_cefrspeakingeval', $name);
        return $value > 0 ? $value : 25;
    }
}
