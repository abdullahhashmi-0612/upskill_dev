<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

use mod_quiz\quiz_attempt;

class attempt_evaluator {
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_TRANSCRIBED = 'transcribed';
    public const STATUS_EVALUATED = 'evaluated';
    public const STATUS_GRADED = 'graded';
    public const STATUS_FAILED = 'failed';

    public function evaluate(int $attemptid): void {
        global $CFG;

        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->dirroot . '/question/type/recordrtc/questiontype.php');
        require_once($CFG->dirroot . '/local/cefrplacement/classes/attempt_result_repository.php');
        require_once($CFG->dirroot . '/local/cefrplacement/classes/diagnosis_service.php');
        require_once($CFG->dirroot . '/local/cefrplacement/classes/cefr_mapper.php');

        $attemptobj = quiz_attempt::create($attemptid);
        $assessment = $this->assessment_for_attempt($attemptobj);
        if (!$assessment || empty($assessment->autograde)) {
            return;
        }

        if (!\local_cefrplacement\question_map_repository::table_exists()) {
            return;
        }

        \local_cefrplacement\question_map_repository::ensure_defaults((int)$assessment->id);
        $mappings = \local_cefrplacement\question_map_repository::get_enabled_mappings((int)$assessment->id);
        if (empty($mappings)) {
            return;
        }

        $extractor = new recordrtc_audio_extractor();
        $sttclient = null;
        $evaluator = new local_descriptor_evaluator();
        $grader = new quiz_grader();

        foreach ($attemptobj->get_slots() as $slot) {
            $mapping = $mappings[$slot] ?? null;
            if (!$mapping) {
                continue;
            }

            $qa = $attemptobj->get_question_attempt($slot);
            $record = $this->get_or_create_record($assessment, $attemptobj, $qa, $slot, $mapping);
            if ($record->status === self::STATUS_GRADED) {
                continue;
            }

            try {
                $record->errormessage = null;
                $this->update_record_status($record, self::STATUS_PROCESSING);

                if (!\local_cefrplacement\question_map_repository::needs_ai((string)$mapping->skilltype)) {
                    $this->store_moodle_grade($record, $qa, $mapping);
                    continue;
                }

                $input = '';
                $audio = null;
                if (\local_cefrplacement\question_map_repository::is_recordrtc_skill((string)$mapping->skilltype)) {
                    $input = $this->stored_transcript($assessment, $attemptobj, $slot);
                    if ($input === '') {
                        $audio = $extractor->get_audio_file($attemptobj, $qa);
                        $sttclient = $sttclient ?: $this->stt_client();
                        $input = $sttclient->transcribe($audio);
                    }
                    $record->transcript = $input;
                    $this->update_record_status($record, self::STATUS_TRANSCRIBED);
                } else {
                    $input = $this->response_summary($qa);
                    $record->inputtext = $input;
                }

                $question = $qa->get_question();
                $descriptor = $this->descriptor_for_mapping($mapping);
                $result = $evaluator->evaluate(
                    $question->format_questiontext($qa),
                    $input,
                    $mapping,
                    $descriptor
                );

                $normalizedmark = $this->normalize_descriptor_mark($result, (float)$qa->get_max_mark());
                $this->store_descriptor_result($record, $mapping, $input, $result, $normalizedmark);
                $this->update_record_status($record, self::STATUS_EVALUATED);

                $grader->grade($attemptobj, $qa, $slot, $normalizedmark, feedback_formatter::format_descriptor($input, $result, $mapping));
                $this->sync_legacy_record($assessment, $attemptobj, $qa, $slot, $mapping, $audio, $input, $result, $normalizedmark, self::STATUS_GRADED);
                $this->update_record_status($record, self::STATUS_GRADED);
            } catch (\Throwable $e) {
                $record->errormessage = $e->getMessage();
                $this->update_record_status($record, self::STATUS_FAILED);
                $this->sync_legacy_record($assessment, $attemptobj, $qa, $slot, $mapping, null, (string)($record->transcript ?? $record->inputtext ?? ''), [], null, self::STATUS_FAILED, $e->getMessage());
                debugging('CEFR descriptor evaluation failed for attempt ' . $attemptid . ', slot ' . $slot . ': ' .
                    $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        try {
            \local_cefrplacement\diagnosis_service::summarize_attempt((int)$assessment->id, (int)$attemptobj->get_attemptid());
        } catch (\Throwable $e) {
            debugging('CEFR attempt diagnosis summary failed for attempt ' . $attemptid . ': ' .
                $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    protected function assessment_for_attempt(quiz_attempt $attemptobj): ?object {
        if (!class_exists('\\local_cefrplacement\\assessment_repository')) {
            return null;
        }

        try {
            return \local_cefrplacement\assessment_repository::get_enabled_by_quiz((int)$attemptobj->get_quizid());
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function stt_client() {
        $backend = trim((string)get_config('local_cefrspeakingeval', 'sttbackend'));
        if ($backend === 'localwhisper') {
            return new local_whisper_stt_client();
        }

        return new huggingface_whisper_stt_client();
    }

    protected function get_or_create_record(object $assessment, quiz_attempt $attemptobj, \question_attempt $qa, int $slot, object $mapping): \stdClass {
        global $DB;

        $params = [
            'assessmentid' => (int)$assessment->id,
            'attemptid' => (int)$attemptobj->get_attemptid(),
            'slot' => $slot,
        ];
        if ($record = $DB->get_record('local_cefrplacement_eval', $params)) {
            return $record;
        }

        $now = time();
        $record = (object)[
            'assessmentid' => (int)$assessment->id,
            'quizid' => (int)$attemptobj->get_quizid(),
            'attemptid' => (int)$attemptobj->get_attemptid(),
            'userid' => (int)$attemptobj->get_userid(),
            'slot' => $slot,
            'questionattemptid' => (int)$qa->get_database_id(),
            'questionid' => (int)$qa->get_question_id(),
            'section' => (string)$mapping->section,
            'skilltype' => (string)$mapping->skilltype,
            'itemid' => (string)$mapping->itemid,
            'cefrband' => (string)$mapping->cefrband,
            'descriptorid' => (int)$mapping->descriptorid,
            'status' => self::STATUS_PENDING,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record('local_cefrplacement_eval', $record);

        return $record;
    }

    protected function store_moodle_grade(\stdClass $record, \question_attempt $qa, object $mapping): void {
        global $DB;

        $mark = $qa->get_mark();
        $record->inputtext = $this->response_summary($qa);
        $record->rawresponsejson = json_encode(['source' => 'moodle_question_engine']);
        $record->criteriajson = json_encode(['moodle_grade' => ['score' => $mark, 'max' => $qa->get_max_mark()]]);
        $record->score = $mark === null ? null : (float)$mark;
        $record->maxscore = (float)$qa->get_max_mark();
        $record->normalizedmark = $mark === null ? null : (float)$mark;
        $record->feedbackjson = json_encode([
            'overall_feedback' => 'Moodle graded this objective question. AI descriptor evaluation was not required.',
            'source' => 'moodle_question_engine',
        ]);
        $record->confidence = $mark === null ? null : 'high';
        $record->flagsjson = json_encode([]);
        $record->timemodified = time();
        $record->status = $mark === null ? self::STATUS_PENDING : self::STATUS_GRADED;
        $DB->update_record('local_cefrplacement_eval', $record);
    }

    protected function store_descriptor_result(\stdClass $record, object $mapping, string $input, array $result, float $normalizedmark): void {
        global $DB;

        if (\local_cefrplacement\question_map_repository::is_recordrtc_skill((string)$mapping->skilltype)) {
            $record->transcript = $input;
        } else {
            $record->inputtext = $input;
        }
        $record->rawresponsejson = json_encode(['response' => $input]);
        $record->criteriajson = json_encode($result['criteria'] ?? []);
        $record->score = (float)($result['score'] ?? 0);
        $record->maxscore = (float)($result['max_score'] ?? 5);
        $record->normalizedmark = $normalizedmark;
        $record->feedbackjson = json_encode($result);
        $record->confidence = (string)($result['confidence'] ?? 'low');
        $record->flagsjson = json_encode($result['flags'] ?? []);
        $record->timemodified = time();
        $DB->update_record('local_cefrplacement_eval', $record);
    }

    protected function update_record_status(\stdClass $record, string $status): void {
        global $DB;

        $record->status = $status;
        $record->timemodified = time();
        $DB->update_record('local_cefrplacement_eval', $record);
    }

    protected function descriptor_for_mapping(object $mapping): ?object {
        global $DB;

        if (!empty($mapping->descriptorid)) {
            $descriptor = $DB->get_record('local_cefrplacement_desc', ['id' => (int)$mapping->descriptorid, 'enabled' => 1]);
            if ($descriptor) {
                return $descriptor;
            }
        }

        return \local_cefrplacement\descriptor_repository::get_default(
            (string)$mapping->section,
            (string)$mapping->skilltype,
            (string)$mapping->cefrband
        );
    }

    protected function stored_transcript(object $assessment, quiz_attempt $attemptobj, int $slot): string {
        global $DB, $CFG;

        require_once($CFG->libdir . '/ddllib.php');

        if ($DB->get_manager()->table_exists(new \xmldb_table('local_cefrplacement_eval'))) {
            $record = $DB->get_record('local_cefrplacement_eval', [
                'assessmentid' => (int)$assessment->id,
                'attemptid' => (int)$attemptobj->get_attemptid(),
                'slot' => $slot,
            ]);
            if ($record && trim((string)$record->transcript) !== '') {
                return trim((string)$record->transcript);
            }
        }

        if ($DB->get_manager()->table_exists(new \xmldb_table('local_cefrspeakingeval_eval'))) {
            $record = $DB->get_record('local_cefrspeakingeval_eval', [
                'attemptid' => (int)$attemptobj->get_attemptid(),
                'slot' => $slot,
            ]);
            if ($record && trim((string)$record->transcript) !== '') {
                return trim((string)$record->transcript);
            }
        }

        return '';
    }

    protected function response_summary(\question_attempt $qa): string {
        try {
            return trim((string)$qa->get_response_summary());
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function normalize_descriptor_mark(array $result, float $questionmaxmark): float {
        $maxscore = (float)($result['max_score'] ?? 0);
        if ($questionmaxmark <= 0 || $maxscore <= 0) {
            return 0.0;
        }

        $mark = $questionmaxmark * ((float)($result['score'] ?? 0) / $maxscore);
        return round(max(0.0, min($questionmaxmark, $mark)), 5);
    }

    protected function sync_legacy_record(
        object $assessment,
        quiz_attempt $attemptobj,
        \question_attempt $qa,
        int $slot,
        object $mapping,
        ?\stored_file $audio,
        string $transcript,
        array $result,
        ?float $normalizedmark,
        string $status,
        string $error = ''
    ): void {
        global $DB, $CFG;

        require_once($CFG->libdir . '/ddllib.php');
        if (!\local_cefrplacement\question_map_repository::is_recordrtc_skill((string)$mapping->skilltype) ||
                !$DB->get_manager()->table_exists(new \xmldb_table('local_cefrspeakingeval_eval'))) {
            return;
        }

        $params = ['attemptid' => (int)$attemptobj->get_attemptid(), 'slot' => $slot];
        $record = $DB->get_record('local_cefrspeakingeval_eval', $params);
        $now = time();
        if (!$record) {
            $record = (object)[
                'userid' => (int)$attemptobj->get_userid(),
                'quizid' => (int)$attemptobj->get_quizid(),
                'attemptid' => (int)$attemptobj->get_attemptid(),
                'slot' => $slot,
                'questionattemptid' => (int)$qa->get_database_id(),
                'questionid' => (int)$qa->get_question_id(),
                'audiofilesize' => 0,
                'status' => self::STATUS_PENDING,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $record->id = $DB->insert_record('local_cefrspeakingeval_eval', $record);
        }

        if ($audio) {
            $record->audiofilename = $audio->get_filename();
            $record->audiofilehash = $audio->get_contenthash();
            $record->audiofilesize = $audio->get_filesize();
        }

        $criteria = $result['criteria'] ?? [];
        $record->transcript = $transcript;
        $record->grammarscore = $this->legacy_score($criteria, 'grammar_range_accuracy');
        $record->comprehensionscore = $this->legacy_score($criteria, 'task_fulfillment_tone', 'semantic_match');
        $record->clarityscore = ($this->legacy_score($criteria, 'pronunciation_intelligibility') +
            $this->legacy_score($criteria, 'fluency_coherence')) / 2;
        $record->vocabularyscore = $this->legacy_score($criteria, 'vocabulary_range_precision');
        $record->rawscore = isset($result['score']) ? round(((float)$result['score'] / max(1, (float)($result['max_score'] ?? 5))) * 20, 5) : null;
        $record->maxscore = isset($result['max_score']) ? 20 : null;
        $record->normalizedmark = $normalizedmark;
        $record->aifeedbackjson = !empty($result) ? json_encode($result) : null;
        $record->status = $status;
        $record->errormessage = $error ?: null;
        $record->timemodified = $now;
        $DB->update_record('local_cefrspeakingeval_eval', $record);
    }

    protected function legacy_score(array $criteria, string $primary, string $fallback = ''): float {
        $criterion = $criteria[$primary] ?? ($fallback !== '' ? ($criteria[$fallback] ?? null) : null);
        if (!$criterion) {
            return 0.0;
        }
        $score = (float)($criterion['score'] ?? 0);
        $max = max(1.0, (float)($criterion['max'] ?? 1));
        return round(($score / $max) * 5, 5);
    }
}