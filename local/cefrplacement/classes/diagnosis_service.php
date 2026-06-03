<?php
// This file is part of Moodle - http://moodle.org/

namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/cefrplacement/classes/attempt_result_repository.php');
require_once($CFG->dirroot . '/local/cefrplacement/classes/cefr_mapper.php');

/**
 * Builds attempt-level CEFR diagnosis from mapped question scores and AI descriptor records.
 */
class diagnosis_service {
    /**
     * Summarise one quiz attempt and then refresh the learner's baseline/re-test comparison history.
     *
     * @param int $assessmentid
     * @param int $attemptid
     * @return object|null
     */
    public static function summarize_attempt(int $assessmentid, int $attemptid): ?object {
        global $DB;

        if (!attempt_result_repository::table_exists()) {
            return null;
        }

        $assessment = $DB->get_record('local_cefrplacement_asmt', ['id' => $assessmentid, 'enabled' => 1]);
        if (!$assessment) {
            return null;
        }

        $attempt = $DB->get_record('quiz_attempts', [
            'id' => $attemptid,
            'quiz' => $assessment->quizid,
        ]);
        if (!$attempt || !empty($attempt->preview)) {
            return null;
        }

        try {
            $summary = self::build_attempt_summary($assessment, $attempt);
            attempt_result_repository::upsert($summary);
            self::recalculate_user_results((int)$assessment->id, (int)$attempt->userid);
            return attempt_result_repository::get_by_attempt((int)$assessment->id, (int)$attempt->id);
        } catch (\Throwable $e) {
            debugging('CEFR attempt diagnosis failed for attempt ' . $attemptid . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
            $failed = (object)[
                'assessmentid' => (int)$assessment->id,
                'quizid' => (int)$assessment->quizid,
                'attemptid' => (int)$attempt->id,
                'userid' => (int)$attempt->userid,
                'attemptnumber' => (int)$attempt->attempt,
                'status' => attempt_result_repository::STATUS_FAILED,
                'errormessage' => $e->getMessage(),
                'diagnosticcomment' => self::partial_comment($e->getMessage()),
            ];
            attempt_result_repository::upsert($failed);
            return attempt_result_repository::get_by_attempt((int)$assessment->id, (int)$attempt->id);
        }
    }

    /**
     * Rebuild all stored result comparisons for one learner in one CEFR assessment.
     *
     * @param int $assessmentid
     * @param int $userid
     * @return void
     */
    public static function recalculate_user_results(int $assessmentid, int $userid): void {
        global $DB;

        if (!attempt_result_repository::table_exists()) {
            return;
        }

        $assessment = $DB->get_record('local_cefrplacement_asmt', ['id' => $assessmentid, 'enabled' => 1]);
        if (!$assessment) {
            return;
        }

        $attempts = $DB->get_records('quiz_attempts', [
            'quiz' => $assessment->quizid,
            'userid' => $userid,
            'preview' => 0,
        ], 'attempt ASC, id ASC');

        foreach ($attempts as $attempt) {
            if ((int)$attempt->state !== 0 || !empty($attempt->timefinish)) {
                attempt_result_repository::upsert(self::build_attempt_summary($assessment, $attempt));
            }
        }

        $records = attempt_result_repository::get_user_results($assessmentid, $userid);
        if (!$records) {
            return;
        }

        $override = null;
        foreach ($records as $record) {
            if (!empty($record->baselineoverride)) {
                $override = $record;
                break;
            }
        }

        $baselineid = $override ? (int)$override->attemptid : (int)$records[0]->attemptid;
        $afterbaseline = false;
        $previouscomparable = null;

        foreach ($records as $record) {
            $isbaseline = ((int)$record->attemptid === $baselineid);
            if ($isbaseline) {
                $afterbaseline = true;
            }

            $previouscefr = null;
            $previousattemptid = 0;
            $levelup = 0;

            if ($afterbaseline && !$isbaseline && $previouscomparable && !empty($record->cefr)) {
                $previouscefr = $previouscomparable->cefr;
                $previousattemptid = (int)$previouscomparable->attemptid;
                $levelup = cefr_mapper::is_level_up($previouscefr, $record->cefr) ? 1 : 0;
            }

            attempt_result_repository::update_fields((int)$record->id, [
                'attempttype' => $isbaseline ? attempt_result_repository::TYPE_BASELINE : attempt_result_repository::TYPE_RETEST,
                'baselineattemptid' => $baselineid,
                'previousattemptid' => $previousattemptid,
                'previouscefr' => $previouscefr,
                'isbaseline' => $isbaseline ? 1 : 0,
                'levelup' => $levelup,
                'certificateeligible' => $levelup,
            ]);

            if ($afterbaseline && !empty($record->cefr) && $record->status !== attempt_result_repository::STATUS_FAILED) {
                $record->previouscefr = $previouscefr;
                $previouscomparable = $record;
            }
        }
    }

    /**
     * Calculate the raw attempt diagnosis record before comparison metadata is applied.
     *
     * @param object $assessment
     * @param object $attempt
     * @return object
     */
    protected static function build_attempt_summary(object $assessment, object $attempt): object {
        global $DB;

        $params = ['attemptid' => $attempt->id, 'assessmentid' => $assessment->id];
        $sql = "SELECT qatt.id AS questionattemptid,
                       qatt.slot,
                       qatt.maxmark,
                       latest.fraction,
                       map.section,
                       map.skilltype,
                       eval.status AS evalstatus,
                       eval.normalizedmark,
                       eval.criteriajson,
                       eval.errormessage
                  FROM {quiz_attempts} qa
                  JOIN {question_attempts} qatt ON qatt.questionusageid = qa.uniqueid
                  JOIN {local_cefrplacement_qmap} map ON map.assessmentid = :assessmentid
                   AND map.slot = qatt.slot
                   AND map.enabled = 1
             LEFT JOIN {question_attempt_steps} latest
                    ON latest.questionattemptid = qatt.id
                   AND latest.sequencenumber = (
                       SELECT MAX(qas2.sequencenumber)
                         FROM {question_attempt_steps} qas2
                        WHERE qas2.questionattemptid = qatt.id
                   )
             LEFT JOIN {local_cefrplacement_eval} eval ON eval.assessmentid = map.assessmentid
                       AND eval.attemptid = qa.id
                       AND eval.slot = qatt.slot
                 WHERE qa.id = :attemptid
              ORDER BY qatt.slot ASC";
        $questions = $DB->get_records_sql($sql, $params);

        if (!$questions) {
            return (object)[
                'assessmentid' => (int)$assessment->id,
                'quizid' => (int)$assessment->quizid,
                'attemptid' => (int)$attempt->id,
                'userid' => (int)$attempt->userid,
                'attemptnumber' => (int)$attempt->attempt,
                'status' => attempt_result_repository::STATUS_PARTIAL,
                'diagnosticcomment' => self::partial_comment(get_string('diagnostic_nomappedquestions', 'local_cefrplacement')),
                'errormessage' => get_string('diagnostic_nomappedquestions', 'local_cefrplacement'),
            ];
        }

        $sections = [
            'listening' => ['raw' => 0.0, 'max' => 0.0, 'pending' => 0, 'failed' => 0],
            'speaking' => ['raw' => 0.0, 'max' => 0.0, 'pending' => 0, 'failed' => 0],
        ];
        $failures = [];
        $criteria = [];

        foreach ($questions as $question) {
            $section = strtolower((string)$question->section) === 'speaking' ? 'speaking' : 'listening';
            $maxmark = (float)$question->maxmark;
            $sections[$section]['max'] += $maxmark;

            $mark = null;
            if ($question->normalizedmark !== null && in_array($question->evalstatus, ['evaluated', 'graded'], true)) {
                $mark = (float)$question->normalizedmark;
            } else if ($question->fraction !== null) {
                $mark = $maxmark * (float)$question->fraction;
            }

            if ($question->evalstatus === 'failed') {
                $sections[$section]['failed']++;
                $failures[] = trim((string)$question->errormessage) ?: get_string('diagnostic_ai_failed', 'local_cefrplacement');
            }

            if ($mark === null) {
                if ($question->evalstatus !== 'failed') {
                    $sections[$section]['pending']++;
                }
                continue;
            }

            $sections[$section]['raw'] += max(0.0, min($maxmark, $mark));
            if (!empty($question->criteriajson)) {
                $criteria[] = $question->criteriajson;
            }
        }

        $listening = self::normalise_section($sections['listening'], (float)$assessment->sectionmaxlistening);
        $speaking = self::normalise_section($sections['speaking'], (float)$assessment->sectionmaxspeaking);
        $total = ($listening !== null && $speaking !== null) ? round($listening + $speaking, 5) : null;
        $cefr = $total !== null ? cefr_mapper::map_total_to_cefr_code($total) : null;
        $weakareas = self::weak_areas($criteria);

        $failed = $sections['listening']['failed'] + $sections['speaking']['failed'];
        $pending = $sections['listening']['pending'] + $sections['speaking']['pending'];
        if ($failed > 0) {
            $status = attempt_result_repository::STATUS_FAILED;
        } else if ($pending > 0 || $total === null) {
            $status = attempt_result_repository::STATUS_PARTIAL;
        } else {
            $status = attempt_result_repository::STATUS_COMPLETE;
        }

        $errormessage = $failures ? implode(' | ', array_unique($failures)) : null;

        return (object)[
            'assessmentid' => (int)$assessment->id,
            'quizid' => (int)$assessment->quizid,
            'attemptid' => (int)$attempt->id,
            'userid' => (int)$attempt->userid,
            'attemptnumber' => (int)$attempt->attempt,
            'listening' => $listening,
            'speaking' => $speaking,
            'total' => $total,
            'cefr' => $cefr,
            'weakareasjson' => json_encode($weakareas),
            'diagnosticcomment' => self::diagnostic_comment($listening, $speaking, $weakareas, $status, $errormessage),
            'status' => $status,
            'errormessage' => $errormessage,
        ];
    }

    /**
     * Normalise a raw Moodle section mark to the configured report max.
     *
     * @param array $section
     * @param float $targetmax
     * @return float|null
     */
    protected static function normalise_section(array $section, float $targetmax): ?float {
        if ($section['max'] <= 0 || $section['pending'] > 0 || $section['failed'] > 0) {
            return null;
        }
        return round(($section['raw'] / $section['max']) * $targetmax, 5);
    }

    /**
     * Extract weakest descriptor averages from per-question AI JSON.
     *
     * @param string[] $jsonitems
     * @return array
     */
    protected static function weak_areas(array $jsonitems): array {
        $buckets = [];
        foreach ($jsonitems as $json) {
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                continue;
            }
            $criteria = $decoded['criteria'] ?? $decoded;
            if (!is_array($criteria)) {
                continue;
            }
            foreach ($criteria as $key => $item) {
                if (!is_array($item) || !isset($item['score'], $item['max'])) {
                    continue;
                }
                $max = max(0.0001, (float)$item['max']);
                $score = max(0.0, (float)$item['score']);
                $label = self::descriptor_label((string)$key);
                if (!isset($buckets[$label])) {
                    $buckets[$label] = ['label' => $label, 'score' => 0.0, 'max' => 0.0, 'count' => 0];
                }
                $buckets[$label]['score'] += $score;
                $buckets[$label]['max'] += $max;
                $buckets[$label]['count']++;
            }
        }

        $areas = [];
        foreach ($buckets as $bucket) {
            $average = $bucket['score'] / max(1, $bucket['count']);
            $maxaverage = $bucket['max'] / max(1, $bucket['count']);
            $ratio = $bucket['max'] > 0 ? $bucket['score'] / $bucket['max'] : 1.0;
            if ($ratio <= 0.75) {
                $areas[] = [
                    'label' => $bucket['label'],
                    'score' => round($average, 2),
                    'max' => round($maxaverage, 2),
                    'ratio' => round($ratio, 4),
                ];
            }
        }

        usort($areas, static function(array $a, array $b): int {
            return $a['ratio'] <=> $b['ratio'];
        });

        return array_slice($areas, 0, 5);
    }

    /**
     * Build a learner-facing diagnostic sentence.
     *
     * @param float|null $listening
     * @param float|null $speaking
     * @param array $weakareas
     * @param string $status
     * @param string|null $error
     * @return string
     */
    protected static function diagnostic_comment(?float $listening, ?float $speaking, array $weakareas, string $status, ?string $error): string {
        if ($status === attempt_result_repository::STATUS_FAILED) {
            return self::partial_comment($error ?: get_string('diagnostic_ai_failed', 'local_cefrplacement'));
        }
        if ($listening === null || $speaking === null) {
            return self::partial_comment(get_string('diagnostic_incompleteattempt', 'local_cefrplacement'));
        }

        $gap = abs($listening - $speaking);
        if ($gap < 3.0) {
            $comment = get_string('diagnostic_balanced', 'local_cefrplacement');
        } else if ($listening < $speaking) {
            $comment = get_string('diagnostic_listening_lower', 'local_cefrplacement');
        } else {
            $comment = get_string('diagnostic_speaking_lower', 'local_cefrplacement');
        }

        if ($weakareas) {
            $bits = [];
            foreach ($weakareas as $area) {
                $bits[] = $area['label'] . ' ' . $area['score'] . '/' . $area['max'];
            }
            $comment .= ' ' . get_string('diagnostic_ai_weakareas', 'local_cefrplacement', implode(', ', $bits));
        }

        return $comment;
    }

    /**
     * Comment used when a full CEFR diagnosis cannot be calculated yet.
     *
     * @param string $reason
     * @return string
     */
    protected static function partial_comment(string $reason): string {
        return get_string('diagnostic_partial', 'local_cefrplacement', $reason);
    }

    /**
     * Humanise descriptor keys.
     *
     * @param string $key
     * @return string
     */
    protected static function descriptor_label(string $key): string {
        $key = str_replace(['_', '-'], ' ', $key);
        $key = preg_replace('/\s+/', ' ', trim($key));
        return \core_text::strtolower($key);
    }
}