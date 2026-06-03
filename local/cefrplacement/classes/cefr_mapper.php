<?php
// This file is part of Moodle - http://moodle.org/

namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

/**
 * Maps CEFR placement totals to levels and diagnostic labels.
 */
class cefr_mapper {
    /**
     * Return the CEFR code for a total score out of 50.
     *
     * @param float|null $totalscore
     * @return string|null
     */
    public static function map_total_to_cefr_code(?float $totalscore): ?string {
        if ($totalscore === null) {
            return null;
        }
        if ($totalscore <= 10) {
            return 'A1';
        }
        if ($totalscore <= 20) {
            return 'A2';
        }
        if ($totalscore <= 30) {
            return 'B1';
        }
        if ($totalscore <= 40) {
            return 'B2';
        }
        if ($totalscore <= 45) {
            return 'C1';
        }
        return 'C2';
    }

    /**
     * Return the display CEFR level for a total score out of 50.
     *
     * @param float|null $totalscore
     * @return string
     */
    public static function map_total_to_cefr(?float $totalscore): string {
        return self::map_total_to_cefr_code($totalscore) ?? get_string('pending', 'local_cefrplacement');
    }

    /**
     * Convert a CEFR code to an ordered rank.
     *
     * @param string|null $cefr
     * @return int
     */
    public static function level_rank(?string $cefr): int {
        $cefr = \core_text::strtoupper(trim((string)$cefr));
        $ranks = [
            'A1' => 1,
            'A2' => 2,
            'B1' => 3,
            'B2' => 4,
            'C1' => 5,
            'C2' => 6,
        ];
        return $ranks[$cefr] ?? 0;
    }

    /**
     * Whether the latest CEFR code is an improvement over the previous code.
     *
     * @param string|null $previous
     * @param string|null $latest
     * @return bool
     */
    public static function is_level_up(?string $previous, ?string $latest): bool {
        return self::level_rank($latest) > self::level_rank($previous);
    }

    /**
     * Build the broad score-gap label used by the report.
     *
     * @param float|null $listening
     * @param float|null $speaking
     * @return string
     */
    public static function likely_gap(?float $listening, ?float $speaking): string {
        if ($listening === null || $speaking === null) {
            return get_string('gap_both', 'local_cefrplacement');
        }

        $gap = abs($listening - $speaking);
        if ($gap < 3) {
            return get_string('gap_balanced', 'local_cefrplacement');
        }

        return $listening < $speaking
            ? get_string('gap_listening', 'local_cefrplacement')
            : get_string('gap_speaking', 'local_cefrplacement');
    }
}