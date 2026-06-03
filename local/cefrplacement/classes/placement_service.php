<?php
namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->dirroot . '/local/cefrplacement/classes/attempt_result_repository.php');
require_once($CFG->dirroot . '/local/cefrplacement/classes/diagnosis_service.php');
require_once($CFG->dirroot . '/local/cefrplacement/classes/cefr_mapper.php');

class placement_service {
    /** @var int */
    public const SECTION_MAX_SCORE = 25;

    public static function get_configured_quizzes(int $assessmentid = 0): array {
        $assessment = assessment_repository::get_default_reportable_assessment($assessmentid);
        if ($assessment) {
            $resolved = self::resolve_quiz_identifier((int)$assessment->quizid);
            $placementquiz = $resolved['quiz'];

            return [
                'assessment' => $assessment,
                'placementid' => (int)$assessment->quizid,
                'placementquizid' => $resolved['quizid'],
                'placementcmid' => $resolved['cmid'],
                'placementquiz' => $placementquiz,
                'listeningid' => (int)$assessment->quizid,
                'speakingid' => (int)$assessment->quizid,
                'listeningquiz' => $placementquiz,
                'speakingquiz' => $placementquiz,
            ];
        }

        $configuredid = self::get_configured_quiz_id();
        $resolved = self::resolve_quiz_identifier($configuredid);
        $placementquiz = $resolved['quiz'];

        return [
            'assessment' => null,
            'placementid' => $configuredid,
            'placementquizid' => $resolved['quizid'],
            'placementcmid' => $resolved['cmid'],
            'placementquiz' => $placementquiz,
            'listeningid' => (int)get_config('local_cefrplacement', 'listeningquizid'),
            'speakingid' => (int)get_config('local_cefrplacement', 'speakingquizid'),
            'listeningquiz' => $placementquiz,
            'speakingquiz' => $placementquiz,
        ];
    }

    public static function get_report_rows(int $assessmentid = 0): array {
        $quizzes = self::get_configured_quizzes($assessmentid);
        if (empty($quizzes['placementquiz'])) {
            return [];
        }

        $users = self::get_learners($quizzes['placementquiz']);
        if (empty($users)) {
            return [];
        }

        $listeningtarget = !empty($quizzes['assessment'])
            ? (float)$quizzes['assessment']->sectionmaxlistening
            : (float)self::SECTION_MAX_SCORE;
        $speakingtarget = !empty($quizzes['assessment'])
            ? (float)$quizzes['assessment']->sectionmaxspeaking
            : (float)self::SECTION_MAX_SCORE;

        $activeassessmentid = !empty($quizzes['assessment']) ? (int)$quizzes['assessment']->id : 0;
        $sectiongrades = self::get_section_grades(
            (int)$quizzes['placementquiz']->id,
            (int)$quizzes['placementquiz']->grademethod,
            $listeningtarget,
            $speakingtarget,
            $activeassessmentid
        );
        $diagnostics = self::get_ai_diagnostic_comments((int)$quizzes['placementquiz']->id);
        $latestresults = $activeassessmentid > 0 ? attempt_result_repository::get_latest_results_by_user($activeassessmentid) : [];

        $rows = [];
        foreach ($users as $user) {
            $sections = $sectiongrades[$user->id] ?? null;
            $listening = $sections->listening ?? null;
            $speaking = $sections->speaking ?? null;
            $attemptid = $sections->attemptid ?? null;

            $result = $latestresults[(int)$user->id] ?? null;
            if ($result) {
                $attemptid = (int)$result->attemptid;
                $listening = $result->listening === null ? null : round((float)$result->listening, 2);
                $speaking = $result->speaking === null ? null : round((float)$result->speaking, 2);
                $total = $result->total === null ? null : round((float)$result->total, 2);
                $status = self::result_status_label((string)$result->status);
                $cefr = empty($result->cefr) ? get_string('pending', 'local_cefrplacement') : (string)$result->cefr;
                $diagnostic = trim((string)$result->diagnosticcomment) !== ''
                    ? (string)$result->diagnosticcomment
                    : self::build_diagnostic_comment($listening, $speaking, $attemptid && !empty($diagnostics[$attemptid]) ? $diagnostics[$attemptid] : []);
            } else if ($listening !== null && $speaking !== null) {
                $status = get_string('status_complete', 'local_cefrplacement');
                $total = round($listening + $speaking, 2);
                $cefr = cefr_mapper::map_total_to_cefr($total);
                $diagnostic = self::build_diagnostic_comment(
                    $listening,
                    $speaking,
                    $attemptid && !empty($diagnostics[$attemptid]) ? $diagnostics[$attemptid] : []
                );
            } else if ($listening !== null || $speaking !== null) {
                $status = get_string('status_partial', 'local_cefrplacement');
                $total = null;
                $cefr = cefr_mapper::map_total_to_cefr($total);
                $diagnostic = self::build_diagnostic_comment(
                    $listening,
                    $speaking,
                    $attemptid && !empty($diagnostics[$attemptid]) ? $diagnostics[$attemptid] : []
                );
            } else {
                $status = get_string('status_notstarted', 'local_cefrplacement');
                $total = null;
                $cefr = cefr_mapper::map_total_to_cefr($total);
                $diagnostic = self::build_diagnostic_comment($listening, $speaking, []);
            }

            $rows[] = (object)[
                'userid' => (int)$user->id,
                'fullname' => fullname($user),
                'email' => $user->email,
                'listening' => $listening,
                'speaking' => $speaking,
                'total' => $total,
                'cefr' => $cefr,
                'previouscefr' => $result && !empty($result->previouscefr) ? (string)$result->previouscefr : '',
                'attempttype' => $result ? (string)$result->attempttype : '',
                'attemptid' => $attemptid ? (int)$attemptid : 0,
                'resultstatus' => $result ? (string)$result->status : '',
                'levelup' => $result ? (int)$result->levelup : 0,
                'certificateeligible' => $result ? (int)$result->certificateeligible : 0,
                'status' => $status,
                'gap' => $diagnostic,
            ];
        }

        usort($rows, static function($a, $b) {
            return strcasecmp($a->fullname, $b->fullname);
        });

        return $rows;
    }

    public static function get_user_breakdown(int $userid, int $assessmentid = 0): ?object {
        $quizzes = self::get_configured_quizzes($assessmentid);
        if (empty($quizzes['placementquiz'])) {
            return null;
        }

        $learners = self::get_learners($quizzes['placementquiz']);
        if (empty($learners[$userid])) {
            return null;
        }

        $row = null;
        foreach (self::get_report_rows($assessmentid) as $reportrow) {
            if ((int)$reportrow->userid === $userid) {
                $row = $reportrow;
                break;
            }
        }

        $activeassessmentid = !empty($quizzes['assessment']) ? (int)$quizzes['assessment']->id : 0;
        return (object)[
            'user' => $learners[$userid],
            'row' => $row,
            'quiz' => $quizzes['placementquiz'],
            'assessment' => $quizzes['assessment'],
            'attempts' => self::get_user_attempt_breakdown((int)$quizzes['placementquiz']->id, $userid, $activeassessmentid),
            'results' => self::get_user_result_history($userid, $activeassessmentid),
        ];
    }

    /**
     * Return stored CEFR attempt diagnosis history for a learner.
     *
     * @param int $userid
     * @param int $assessmentid
     * @return object[]
     */
    public static function get_user_result_history(int $userid, int $assessmentid = 0): array {
        if ($userid <= 0 || $assessmentid <= 0 || !attempt_result_repository::table_exists()) {
            return [];
        }

        return attempt_result_repository::get_user_results($assessmentid, $userid);
    }

    /**
     * Reset the learner baseline attempt and recalculate comparison history.
     *
     * @param int $userid
     * @param int $assessmentid
     * @param int $attemptid
     * @return void
     */
    public static function reset_user_baseline(int $userid, int $assessmentid, int $attemptid): void {
        if ($userid <= 0 || $assessmentid <= 0 || $attemptid <= 0) {
            throw new \moodle_exception('invalidattemptid', 'local_cefrplacement');
        }

        attempt_result_repository::set_baseline_override($assessmentid, $userid, $attemptid);
        diagnosis_service::recalculate_user_results($assessmentid, $userid);
    }

    /**
     * Convert stored result status to the report display label.
     *
     * @param string $status
     * @return string
     */
    protected static function result_status_label(string $status): string {
        $map = [
            attempt_result_repository::STATUS_COMPLETE => get_string('status_complete', 'local_cefrplacement'),
            attempt_result_repository::STATUS_PARTIAL => get_string('status_partial', 'local_cefrplacement'),
            attempt_result_repository::STATUS_FAILED => get_string('status_failed', 'local_cefrplacement'),
            attempt_result_repository::STATUS_PENDING => get_string('status_pending', 'local_cefrplacement'),
        ];
        return $map[$status] ?? get_string('status_pending', 'local_cefrplacement');
    }

    public static function get_summary(array $rows): array {
        $summary = ['total' => count($rows), 'complete' => 0, 'partial' => 0, 'failed' => 0, 'notstarted' => 0];
        foreach ($rows as $row) {
            if ($row->status === get_string('status_complete', 'local_cefrplacement')) {
                $summary['complete']++;
            } else if ($row->status === get_string('status_partial', 'local_cefrplacement')) {
                $summary['partial']++;
            } else if ($row->status === get_string('status_failed', 'local_cefrplacement')) {
                $summary['failed']++;
            } else {
                $summary['notstarted']++;
            }
        }
        return $summary;
    }

    protected static function get_learners(?object $quiz = null): array {
        global $DB;

        if ($quiz === null) {
            $resolved = self::resolve_quiz_identifier(self::get_configured_quiz_id());
            $quiz = $resolved['quiz'];
        }
        if (empty($quiz)) {
            return [];
        }

        $sql = "SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, u.deleted, u.suspended
                  FROM {user} u
                  JOIN {user_enrolments} ue ON ue.userid = u.id
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE u.deleted = 0
                   AND u.suspended = 0
                   AND u.confirmed = 1
                   AND u.id <> :guestid
                   AND ue.status = :userenrolactive
                   AND e.status = :enrolactive
                   AND e.courseid = :courseid";

        return $DB->get_records_sql($sql, [
            'guestid' => 1,
            'userenrolactive' => ENROL_USER_ACTIVE,
            'enrolactive' => ENROL_INSTANCE_ENABLED,
            'courseid' => (int)$quiz->course,
        ]);
    }

    protected static function get_configured_quiz_id(): int {
        $placementid = (int)get_config('local_cefrplacement', 'placementquizid');
        if ($placementid > 0) {
            return $placementid;
        }
        $speakingid = (int)get_config('local_cefrplacement', 'speakingquizid');
        if ($speakingid > 0) {
            return $speakingid;
        }
        $listeningid = (int)get_config('local_cefrplacement', 'listeningquizid');
        if ($listeningid > 0) {
            return $listeningid;
        }
        return (int)get_config('local_cefrspeakingeval', 'speakingquizid');
    }

    protected static function resolve_quiz_identifier(int $id): array {
        return assessment_repository::resolve_quiz_identifier($id);
    }

    protected static function get_section_grades(
        int $quizid,
        int $grademethod,
        float $listeningtarget,
        float $speakingtarget,
        int $assessmentid = 0
    ): array {
        if ($quizid <= 0) {
            return [];
        }

        if ($assessmentid > 0 && self::has_mapped_sections($assessmentid)) {
            return self::get_mapped_section_grades($quizid, $grademethod, $listeningtarget, $speakingtarget, $assessmentid);
        }

        return self::get_qtype_section_grades($quizid, $grademethod, $listeningtarget, $speakingtarget);
    }

    protected static function get_mapped_section_grades(
        int $quizid,
        int $grademethod,
        float $listeningtarget,
        float $speakingtarget,
        int $assessmentid
    ): array {
        global $DB;

        $markexpr = "COALESCE(CASE WHEN e.status IN ('graded', 'evaluated') THEN e.normalizedmark ELSE NULL END,
                            CASE WHEN latest.fraction IS NOT NULL THEN qatt.maxmark * latest.fraction ELSE NULL END)";
        $sql = "SELECT quiza.id,
                       quiza.userid,
                       quiza.attempt,
                       quiza.sumgrades,
                       SUM(CASE WHEN m.section = 'speaking' THEN qatt.maxmark ELSE 0 END) AS speakingmax,
                       SUM(CASE WHEN m.section = 'speaking' AND {$markexpr} IS NOT NULL THEN {$markexpr} ELSE 0 END) AS speakingraw,
                       SUM(CASE WHEN m.section = 'speaking' AND {$markexpr} IS NULL THEN 1 ELSE 0 END) AS speakingpending,
                       SUM(CASE WHEN m.section = 'listening' THEN qatt.maxmark ELSE 0 END) AS listeningmax,
                       SUM(CASE WHEN m.section = 'listening' AND {$markexpr} IS NOT NULL THEN {$markexpr} ELSE 0 END) AS listeningraw,
                       SUM(CASE WHEN m.section = 'listening' AND {$markexpr} IS NULL THEN 1 ELSE 0 END) AS listeningpending
                  FROM {quiz_attempts} quiza
                  JOIN {question_attempts} qatt ON qatt.questionusageid = quiza.uniqueid
                  JOIN {local_cefrplacement_qmap} m
                    ON m.assessmentid = :assessmentid
                   AND m.slot = qatt.slot
                   AND m.enabled = 1
             LEFT JOIN {question_attempt_steps} latest
                    ON latest.questionattemptid = qatt.id
                   AND latest.sequencenumber = (
                       SELECT MAX(qas2.sequencenumber)
                         FROM {question_attempt_steps} qas2
                        WHERE qas2.questionattemptid = qatt.id
                   )
             LEFT JOIN {local_cefrplacement_eval} e
                    ON e.assessmentid = :evalassessmentid
                   AND e.attemptid = quiza.id
                   AND e.slot = qatt.slot
                 WHERE quiza.quiz = :quizid
                   AND quiza.preview = 0
                   AND quiza.state = :statefinished
              GROUP BY quiza.id, quiza.userid, quiza.attempt, quiza.sumgrades
              ORDER BY quiza.userid, quiza.attempt";

        return self::records_to_section_grades($DB->get_records_sql($sql, [
            'assessmentid' => $assessmentid,
            'evalassessmentid' => $assessmentid,
            'quizid' => $quizid,
            'statefinished' => 'finished',
        ]), $grademethod, $listeningtarget, $speakingtarget);
    }

    protected static function get_qtype_section_grades(
        int $quizid,
        int $grademethod,
        float $listeningtarget,
        float $speakingtarget
    ): array {
        global $DB;

        $sql = "SELECT quiza.id,
                       quiza.userid,
                       quiza.attempt,
                       quiza.sumgrades,
                       SUM(CASE WHEN q.qtype = 'recordrtc' THEN qatt.maxmark ELSE 0 END) AS speakingmax,
                       SUM(CASE WHEN q.qtype = 'recordrtc' AND latest.fraction IS NOT NULL THEN qatt.maxmark * latest.fraction ELSE 0 END) AS speakingraw,
                       SUM(CASE WHEN q.qtype = 'recordrtc' AND latest.fraction IS NULL THEN 1 ELSE 0 END) AS speakingpending,
                       SUM(CASE WHEN q.qtype <> 'recordrtc' THEN qatt.maxmark ELSE 0 END) AS listeningmax,
                       SUM(CASE WHEN q.qtype <> 'recordrtc' AND latest.fraction IS NOT NULL THEN qatt.maxmark * latest.fraction ELSE 0 END) AS listeningraw,
                       SUM(CASE WHEN q.qtype <> 'recordrtc' AND latest.fraction IS NULL THEN 1 ELSE 0 END) AS listeningpending
                  FROM {quiz_attempts} quiza
                  JOIN {question_attempts} qatt ON qatt.questionusageid = quiza.uniqueid
                  JOIN {question} q ON q.id = qatt.questionid
             LEFT JOIN {question_attempt_steps} latest
                    ON latest.questionattemptid = qatt.id
                   AND latest.sequencenumber = (
                       SELECT MAX(qas2.sequencenumber)
                         FROM {question_attempt_steps} qas2
                        WHERE qas2.questionattemptid = qatt.id
                   )
                 WHERE quiza.quiz = :quizid
                   AND quiza.preview = 0
                   AND quiza.state = :statefinished
              GROUP BY quiza.id, quiza.userid, quiza.attempt, quiza.sumgrades
              ORDER BY quiza.userid, quiza.attempt";

        return self::records_to_section_grades($DB->get_records_sql($sql, [
            'quizid' => $quizid,
            'statefinished' => 'finished',
        ]), $grademethod, $listeningtarget, $speakingtarget);
    }

    protected static function records_to_section_grades(array $records, int $grademethod, float $listeningtarget, float $speakingtarget): array {
        $attemptsbyuser = [];
        foreach ($records as $record) {
            $record->listening = self::normalize_section((float)$record->listeningraw, (float)$record->listeningmax,
                (int)$record->listeningpending, $listeningtarget);
            $record->speaking = self::normalize_section((float)$record->speakingraw, (float)$record->speakingmax,
                (int)$record->speakingpending, $speakingtarget);
            $record->total = $record->listening !== null && $record->speaking !== null ? $record->listening + $record->speaking : null;
            $record->attemptid = (int)$record->id;
            $attemptsbyuser[(int)$record->userid][] = $record;
        }

        $grades = [];
        foreach ($attemptsbyuser as $userid => $attempts) {
            $grades[$userid] = self::select_attempt_sections($attempts, $grademethod);
        }
        return $grades;
    }

    protected static function get_ai_diagnostic_comments(int $quizid): array {
        global $DB;

        if ($quizid <= 0) {
            return [];
        }

        $records = [];
        if (self::table_exists('local_cefrplacement_eval')) {
            $records = $DB->get_records_sql("SELECT e.id, e.attemptid, e.slot, e.section, e.skilltype,
                                                    e.criteriajson, e.feedbackjson, e.score, e.maxscore,
                                                    e.normalizedmark
                                               FROM {local_cefrplacement_eval} e
                                              WHERE e.quizid = :quizid
                                                AND e.status = :status
                                           ORDER BY e.attemptid, e.slot", [
                'quizid' => $quizid,
                'status' => 'graded',
            ]);
        }

        if (empty($records) && self::table_exists('local_cefrspeakingeval_eval')) {
            $records = $DB->get_records_sql("SELECT e.id, e.attemptid, e.slot,
                                                    'speaking' AS section,
                                                    'recordrtc_speaking' AS skilltype,
                                                    e.grammarscore, e.comprehensionscore, e.clarityscore,
                                                    e.vocabularyscore, e.rawscore, e.maxscore,
                                                    e.aifeedbackjson AS feedbackjson
                                               FROM {local_cefrspeakingeval_eval} e
                                              WHERE e.quizid = :quizid
                                                AND e.status = :status
                                           ORDER BY e.attemptid, e.slot", [
                'quizid' => $quizid,
                'status' => 'graded',
            ]);
        }

        $byattempt = [];
        foreach ($records as $record) {
            $byattempt[(int)$record->attemptid][] = $record;
        }
        return $byattempt;
    }

    protected static function build_diagnostic_comment(?float $listening, ?float $speaking, array $records): string {
        if ($listening === null && $speaking === null) {
            return get_string('diagnostic_notstarted', 'local_cefrplacement');
        }
        if ($listening === null) {
            return get_string('diagnostic_listening_missing', 'local_cefrplacement');
        }
        if ($speaking === null) {
            return get_string('diagnostic_speaking_pending', 'local_cefrplacement');
        }

        $comments = [];
        if (($speaking + 2) < $listening) {
            $comments[] = get_string('diagnostic_speaking_lower', 'local_cefrplacement');
        } else if (($listening + 2) < $speaking) {
            $comments[] = get_string('diagnostic_listening_lower', 'local_cefrplacement');
        } else {
            $comments[] = get_string('diagnostic_balanced', 'local_cefrplacement');
        }

        if ($listening < 15) {
            $comments[] = get_string('diagnostic_listening_low', 'local_cefrplacement');
        } else if ($listening >= 22) {
            $comments[] = get_string('diagnostic_listening_strong', 'local_cefrplacement');
        }

        $aicomment = self::build_ai_descriptor_comment($records);
        if ($aicomment !== '') {
            $comments[] = $aicomment;
        } else if ($speaking < 15) {
            $comments[] = get_string('diagnostic_speaking_low', 'local_cefrplacement');
        }

        return implode(' ', array_filter($comments));
    }

    protected static function build_ai_descriptor_comment(array $records): string {
        if (empty($records)) {
            return '';
        }

        $totals = [];
        $counts = [];
        foreach ($records as $record) {
            if (in_array((string)($record->skilltype ?? ''), ['mcq', 'multiselect'], true)) {
                continue;
            }

            $criteria = json_decode((string)($record->criteriajson ?? ''), true);
            if (is_array($criteria) && !empty($criteria)) {
                foreach ($criteria as $name => $criterion) {
                    if ($name === 'moodle_grade') {
                        continue;
                    }
                    if (!isset($criterion['score'], $criterion['max']) || (float)$criterion['max'] <= 0) {
                        continue;
                    }
                    $label = self::descriptor_label((string)($record->section ?? ''), (string)$name);
                    $ratio = (float)$criterion['score'] / (float)$criterion['max'];
                    $totals[$label] = ($totals[$label] ?? 0) + $ratio;
                    $counts[$label] = ($counts[$label] ?? 0) + 1;
                }
                continue;
            }

            foreach ([
                'speaking grammar range/accuracy' => 'grammarscore',
                'speaking task fulfilment/tone' => 'comprehensionscore',
                'speaking communication clarity' => 'clarityscore',
                'speaking vocabulary range/precision' => 'vocabularyscore',
            ] as $label => $field) {
                if (!isset($record->{$field})) {
                    continue;
                }
                $ratio = (float)$record->{$field} / 5;
                $totals[$label] = ($totals[$label] ?? 0) + $ratio;
                $counts[$label] = ($counts[$label] ?? 0) + 1;
            }
        }

        if (empty($totals)) {
            return '';
        }

        foreach ($totals as $label => $total) {
            $totals[$label] = $total / max(1, $counts[$label]);
        }
        asort($totals);
        $lowest = array_slice($totals, 0, 3, true);
        $labels = [];
        foreach ($lowest as $label => $ratio) {
            if ($ratio >= 0.8) {
                continue;
            }
            $labels[] = $label;
        }

        return empty($labels) ? '' : get_string('diagnostic_ai_lowest', 'local_cefrplacement', self::human_list($labels));
    }

    protected static function descriptor_label(string $section, string $criterion): string {
        $labels = [
            'pronunciation_intelligibility' => 'pronunciation/intelligibility',
            'fluency_coherence' => 'fluency/coherence',
            'grammar_range_accuracy' => 'grammar range/accuracy',
            'vocabulary_range_precision' => 'vocabulary range/precision',
            'task_fulfillment_tone' => 'task fulfilment/tone',
            'semantic_match' => 'semantic match',
            'response_quality' => 'response quality',
        ];
        $criterionlabel = $labels[$criterion] ?? str_replace('_', ' ', $criterion);
        $sectionlabel = $section === 'listening' ? 'listening' : ($section === 'speaking' ? 'speaking' : trim($section));
        return trim($sectionlabel . ' ' . $criterionlabel);
    }

    protected static function human_list(array $items): string {
        $items = array_values(array_unique(array_filter($items)));
        $count = count($items);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $items[0];
        }
        if ($count === 2) {
            return $items[0] . ' and ' . $items[1];
        }
        $last = array_pop($items);
        return implode(', ', $items) . ', and ' . $last;
    }

    protected static function get_user_attempt_breakdown(int $quizid, int $userid, int $assessmentid = 0): array {
        global $DB;

        if ($quizid <= 0 || $userid <= 0) {
            return [];
        }

        if ($assessmentid > 0 && self::has_mapped_sections($assessmentid)) {
            $sql = "SELECT " . $DB->sql_concat('quiza.id', "'-'", 'qatt.slot') . " AS uniqid,
                           quiza.id AS attemptid,
                           quiza.attempt,
                           quiza.state AS attemptstate,
                           quiza.sumgrades,
                           quiza.timestart,
                           quiza.timefinish,
                           qatt.id AS questionattemptid,
                           qatt.slot,
                           qatt.maxmark,
                           q.name AS questionname,
                           q.qtype,
                           latest.state AS questionstate,
                           latest.fraction,
                           m.section AS mappedsection,
                           m.skilltype,
                           m.itemid,
                           m.cefrband,
                           COALESCE(e.status, le.status) AS evalstatus,
                           COALESCE(e.transcript, le.transcript) AS transcript,
                           e.inputtext,
                           COALESCE(e.score, le.rawscore) AS rawscore,
                           COALESCE(e.maxscore, le.maxscore) AS maxscore,
                           COALESCE(e.normalizedmark, le.normalizedmark) AS normalizedmark,
                           COALESCE(e.errormessage, le.errormessage) AS errormessage,
                           COALESCE(e.feedbackjson, le.aifeedbackjson) AS aifeedbackjson,
                           e.criteriajson,
                           e.confidence,
                           e.flagsjson,
                           le.grammarscore,
                           le.comprehensionscore,
                           le.clarityscore,
                           le.vocabularyscore
                      FROM {quiz_attempts} quiza
                      JOIN {question_attempts} qatt ON qatt.questionusageid = quiza.uniqueid
                      JOIN {question} q ON q.id = qatt.questionid
                      JOIN {local_cefrplacement_qmap} m
                        ON m.assessmentid = :assessmentid
                       AND m.slot = qatt.slot
                       AND m.enabled = 1
                 LEFT JOIN {question_attempt_steps} latest
                        ON latest.questionattemptid = qatt.id
                       AND latest.sequencenumber = (
                           SELECT MAX(qas2.sequencenumber)
                             FROM {question_attempt_steps} qas2
                            WHERE qas2.questionattemptid = qatt.id
                       )
                 LEFT JOIN {local_cefrplacement_eval} e
                        ON e.assessmentid = :evalassessmentid
                       AND e.attemptid = quiza.id
                       AND e.slot = qatt.slot
                 LEFT JOIN {local_cefrspeakingeval_eval} le
                        ON le.attemptid = quiza.id
                       AND le.slot = qatt.slot
                     WHERE quiza.quiz = :quizid
                       AND quiza.userid = :userid
                       AND quiza.preview = 0
                  ORDER BY quiza.attempt, qatt.slot";
            $records = $DB->get_records_sql($sql, [
                'assessmentid' => $assessmentid,
                'evalassessmentid' => $assessmentid,
                'quizid' => $quizid,
                'userid' => $userid,
            ]);
        } else {
            $records = $DB->get_records_sql("SELECT " . $DB->sql_concat('quiza.id', "'-'", 'qatt.slot') . " AS uniqid,
                           quiza.id AS attemptid,
                           quiza.attempt,
                           quiza.state AS attemptstate,
                           quiza.sumgrades,
                           quiza.timestart,
                           quiza.timefinish,
                           qatt.id AS questionattemptid,
                           qatt.slot,
                           qatt.maxmark,
                           q.name AS questionname,
                           q.qtype,
                           latest.state AS questionstate,
                           latest.fraction,
                           e.status AS evalstatus,
                           e.transcript,
                           NULL AS inputtext,
                           e.grammarscore,
                           e.comprehensionscore,
                           e.clarityscore,
                           e.vocabularyscore,
                           e.rawscore,
                           e.maxscore,
                           e.normalizedmark,
                           e.errormessage,
                           e.aifeedbackjson,
                           NULL AS criteriajson,
                           NULL AS confidence,
                           NULL AS flagsjson,
                           NULL AS mappedsection,
                           NULL AS skilltype,
                           NULL AS itemid,
                           NULL AS cefrband
                      FROM {quiz_attempts} quiza
                      JOIN {question_attempts} qatt ON qatt.questionusageid = quiza.uniqueid
                      JOIN {question} q ON q.id = qatt.questionid
                 LEFT JOIN {question_attempt_steps} latest
                        ON latest.questionattemptid = qatt.id
                       AND latest.sequencenumber = (
                           SELECT MAX(qas2.sequencenumber)
                             FROM {question_attempt_steps} qas2
                            WHERE qas2.questionattemptid = qatt.id
                       )
                 LEFT JOIN {local_cefrspeakingeval_eval} e
                        ON e.attemptid = quiza.id
                       AND e.slot = qatt.slot
                     WHERE quiza.quiz = :quizid
                       AND quiza.userid = :userid
                       AND quiza.preview = 0
                  ORDER BY quiza.attempt, qatt.slot", [
                'quizid' => $quizid,
                'userid' => $userid,
            ]);
        }

        foreach ($records as $record) {
            $sectionkey = $record->mappedsection ?: ($record->qtype === 'recordrtc' ? 'speaking' : 'listening');
            $record->section = $sectionkey === 'speaking'
                ? get_string('section_speaking', 'local_cefrplacement')
                : get_string('section_listening', 'local_cefrplacement');
            $record->mark = $record->fraction === null
                ? ($record->normalizedmark === null ? null : round((float)$record->normalizedmark, 5))
                : round((float)$record->maxmark * (float)$record->fraction, 5);
        }

        return array_values($records);
    }

    protected static function normalize_section(float $raw, float $max, int $pending, float $targetscore): ?float {
        if ($max <= 0 || $pending > 0 || $targetscore <= 0) {
            return null;
        }
        return round(($raw / $max) * $targetscore, 2);
    }

    protected static function select_attempt_sections(array $attempts, int $grademethod): object {
        if (empty($attempts)) {
            return (object)['listening' => null, 'speaking' => null];
        }
        if ($grademethod === (int)QUIZ_ATTEMPTFIRST) {
            $selected = reset($attempts);
            return (object)['listening' => $selected->listening, 'speaking' => $selected->speaking, 'attemptid' => (int)$selected->attemptid];
        }
        if ($grademethod === (int)QUIZ_ATTEMPTLAST) {
            $selected = end($attempts);
            return (object)['listening' => $selected->listening, 'speaking' => $selected->speaking, 'attemptid' => (int)$selected->attemptid];
        }
        if ($grademethod === (int)QUIZ_GRADEAVERAGE) {
            return self::average_attempt_sections($attempts);
        }

        usort($attempts, static function($a, $b) {
            return ((float)$b->sumgrades <=> (float)$a->sumgrades);
        });
        $selected = reset($attempts);
        return (object)['listening' => $selected->listening, 'speaking' => $selected->speaking, 'attemptid' => (int)$selected->attemptid];
    }

    protected static function average_attempt_sections(array $attempts): object {
        $listeningtotal = 0;
        $listeningcount = 0;
        $speakingtotal = 0;
        $speakingcount = 0;
        foreach ($attempts as $attempt) {
            if ($attempt->listening !== null) {
                $listeningtotal += $attempt->listening;
                $listeningcount++;
            }
            if ($attempt->speaking !== null) {
                $speakingtotal += $attempt->speaking;
                $speakingcount++;
            }
        }
        return (object)[
            'listening' => $listeningcount > 0 ? round($listeningtotal / $listeningcount, 2) : null,
            'speaking' => $speakingcount > 0 ? round($speakingtotal / $speakingcount, 2) : null,
            'attemptid' => (int)end($attempts)->attemptid,
        ];
    }

    protected static function has_mapped_sections(int $assessmentid): bool {
        global $DB;
        return class_exists('\\local_cefrplacement\\question_map_repository') &&
            question_map_repository::table_exists() &&
            self::table_exists('local_cefrplacement_eval') &&
            $DB->record_exists('local_cefrplacement_qmap', ['assessmentid' => $assessmentid, 'enabled' => 1]);
    }

    protected static function table_exists(string $tablename): bool {
        global $DB, $CFG;
        require_once($CFG->libdir . '/ddllib.php');
        return $DB->get_manager()->table_exists(new \xmldb_table($tablename));
    }
}