<?php
namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

class question_map_repository {
    public const TABLE = 'local_cefrplacement_qmap';

    public const SECTION_LISTENING = 'listening';
    public const SECTION_SPEAKING = 'speaking';

    public const SKILL_MCQ = 'mcq';
    public const SKILL_MULTISELECT = 'multiselect';
    public const SKILL_SHORTANSWER = 'shortanswer';
    public const SKILL_LONGANSWER = 'longanswer';
    public const SKILL_RECORDRTC_LISTENING = 'recordrtc_listening';
    public const SKILL_RECORDRTC_SPEAKING = 'recordrtc_speaking';
    public const SKILL_FIXED_TEXT_SPEAKING = 'fixed_text_speaking';

    public static function table_exists(): bool {
        global $DB, $CFG;
        require_once($CFG->libdir . '/ddllib.php');
        return $DB->get_manager()->table_exists(new \xmldb_table(self::TABLE));
    }

    public static function section_options(): array {
        return [
            self::SECTION_LISTENING => get_string('section_listening', 'local_cefrplacement'),
            self::SECTION_SPEAKING => get_string('section_speaking', 'local_cefrplacement'),
        ];
    }

    public static function skilltype_options(): array {
        return [
            self::SKILL_MCQ => get_string('skill_mcq', 'local_cefrplacement'),
            self::SKILL_MULTISELECT => get_string('skill_multiselect', 'local_cefrplacement'),
            self::SKILL_SHORTANSWER => get_string('skill_shortanswer', 'local_cefrplacement'),
            self::SKILL_LONGANSWER => get_string('skill_longanswer', 'local_cefrplacement'),
            self::SKILL_RECORDRTC_LISTENING => get_string('skill_recordrtc_listening', 'local_cefrplacement'),
            self::SKILL_RECORDRTC_SPEAKING => get_string('skill_recordrtc_speaking', 'local_cefrplacement'),
            self::SKILL_FIXED_TEXT_SPEAKING => get_string('skill_fixed_text_speaking', 'local_cefrplacement'),
        ];
    }

    public static function cefr_options(): array {
        return [
            '' => get_string('notset', 'local_cefrplacement'),
            'A2' => 'A2',
            'B1' => 'B1',
            'B2' => 'B2',
            'C1' => 'C1',
            'C2' => 'C2',
        ];
    }

    public static function get_slots(object $assessment): array {
        global $DB;

        $sql = "SELECT qs.id,
                       qs.slot,
                       qs.maxmark,
                       q.id AS questionid,
                       q.name AS questionname,
                       q.qtype,
                       q.questiontext,
                       q.questiontextformat
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr
                    ON qr.itemid = qs.id
                   AND qr.component = :component
                   AND qr.questionarea = :area
                  JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                  JOIN {question_versions} qv
                    ON qv.questionbankentryid = qbe.id
                   AND (qr.version IS NULL OR qr.version = qv.version)
                  JOIN {question} q ON q.id = qv.questionid
                 WHERE qs.quizid = :quizid
              ORDER BY qs.slot";

        return $DB->get_records_sql($sql, [
            'component' => 'mod_quiz',
            'area' => 'slot',
            'quizid' => (int)$assessment->quizid,
        ]);
    }

    public static function ensure_defaults(int $assessmentid): void {
        global $DB;

        if (!self::table_exists()) {
            return;
        }

        $assessment = assessment_repository::get_by_id($assessmentid);
        if (!$assessment) {
            return;
        }

        descriptor_repository::seed_defaults();
        $slots = self::get_slots($assessment);
        $now = time();
        foreach ($slots as $slot) {
            if ($DB->record_exists(self::TABLE, ['assessmentid' => $assessmentid, 'slot' => (int)$slot->slot])) {
                continue;
            }
            [$section, $skilltype] = self::default_mapping_for_question((string)$slot->qtype, (int)$slot->questionid);
            $cefrband = self::infer_cefrband((string)$slot->questionname);
            $descriptor = descriptor_repository::get_default($section, $skilltype, $cefrband);
            $record = (object)[
                'assessmentid' => $assessmentid,
                'quizid' => (int)$assessment->quizid,
                'slot' => (int)$slot->slot,
                'questionid' => (int)$slot->questionid,
                'section' => $section,
                'skilltype' => $skilltype,
                'itemid' => self::infer_itemid((string)$slot->questionname),
                'cefrband' => $cefrband,
                'descriptorid' => $descriptor ? (int)$descriptor->id : 0,
                'expectedanswerjson' => null,
                'contentmarkersjson' => null,
                'maxscore' => (float)$slot->maxmark ?: 5,
                'enabled' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record(self::TABLE, $record);
        }
    }

    public static function get_mappings(int $assessmentid): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        self::ensure_defaults($assessmentid);
        return self::key_by_slot($DB->get_records(self::TABLE, ['assessmentid' => $assessmentid], 'slot ASC'));
    }

    public static function get_enabled_mappings(int $assessmentid): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        self::ensure_defaults($assessmentid);
        return self::key_by_slot($DB->get_records(self::TABLE, ['assessmentid' => $assessmentid, 'enabled' => 1], 'slot ASC'));
    }

    public static function get_mapping(int $assessmentid, int $slot): ?object {
        global $DB;

        if (!self::table_exists()) {
            return null;
        }

        self::ensure_defaults($assessmentid);
        $record = $DB->get_record(self::TABLE, ['assessmentid' => $assessmentid, 'slot' => $slot]);
        return $record ?: null;
    }

    public static function update_mapping(int $id, array $data): object {
        global $DB;

        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $record->section = clean_param((string)($data['section'] ?? $record->section), PARAM_ALPHANUMEXT);
        $record->skilltype = clean_param((string)($data['skilltype'] ?? $record->skilltype), PARAM_ALPHANUMEXT);
        $record->itemid = trim((string)($data['itemid'] ?? $record->itemid));
        $record->cefrband = clean_param((string)($data['cefrband'] ?? $record->cefrband), PARAM_ALPHANUMEXT);
        $record->descriptorid = (int)($data['descriptorid'] ?? $record->descriptorid);
        $record->expectedanswerjson = self::normalize_json_text((string)($data['expectedanswerjson'] ?? $record->expectedanswerjson));
        $record->contentmarkersjson = self::normalize_json_text((string)($data['contentmarkersjson'] ?? $record->contentmarkersjson));
        $record->maxscore = max(0.0, (float)($data['maxscore'] ?? $record->maxscore));
        $record->enabled = !empty($data['enabled']) ? 1 : 0;
        $record->timemodified = time();
        $DB->update_record(self::TABLE, $record);
        return $record;
    }

    public static function needs_ai(string $skilltype): bool {
        return in_array($skilltype, [
            self::SKILL_SHORTANSWER,
            self::SKILL_LONGANSWER,
            self::SKILL_RECORDRTC_LISTENING,
            self::SKILL_RECORDRTC_SPEAKING,
            self::SKILL_FIXED_TEXT_SPEAKING,
        ], true);
    }

    public static function is_recordrtc_skill(string $skilltype): bool {
        return in_array($skilltype, [
            self::SKILL_RECORDRTC_LISTENING,
            self::SKILL_RECORDRTC_SPEAKING,
            self::SKILL_FIXED_TEXT_SPEAKING,
        ], true);
    }

    public static function default_mapping_for_question(string $qtype, int $questionid): array {
        if ($qtype === 'recordrtc') {
            return [self::SECTION_SPEAKING, self::SKILL_RECORDRTC_SPEAKING];
        }
        if ($qtype === 'shortanswer') {
            return [self::SECTION_LISTENING, self::SKILL_SHORTANSWER];
        }
        if ($qtype === 'essay') {
            return [self::SECTION_LISTENING, self::SKILL_LONGANSWER];
        }
        if ($qtype === 'multichoice' && self::is_multiselect($questionid)) {
            return [self::SECTION_LISTENING, self::SKILL_MULTISELECT];
        }
        return [self::SECTION_LISTENING, self::SKILL_MCQ];
    }

    protected static function key_by_slot(array $records): array {
        $byslot = [];
        foreach ($records as $record) {
            $byslot[(int)$record->slot] = $record;
        }
        ksort($byslot);
        return $byslot;
    }

    protected static function is_multiselect(int $questionid): bool {
        global $DB;

        if ($questionid <= 0) {
            return false;
        }

        return $DB->record_exists('qtype_multichoice_options', ['questionid' => $questionid, 'single' => 0]);
    }

    protected static function infer_itemid(string $questionname): string {
        if (preg_match('/\b([LS]-(?:A2|B1|B2|C1|C2)-\d{2})\b/i', $questionname, $matches)) {
            return strtoupper($matches[1]);
        }
        if (preg_match('/\b([LS]\d{1,2})\b/i', $questionname, $matches)) {
            return strtoupper($matches[1]);
        }
        return '';
    }

    protected static function infer_cefrband(string $questionname): string {
        if (preg_match('/\b(A2|B1|B2|C1|C2)\b/i', $questionname, $matches)) {
            return strtoupper($matches[1]);
        }
        return '';
    }

    protected static function normalize_json_text(string $text): ?string {
        $text = trim($text);
        if ($text === '') {
            return null;
        }
        json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $text;
        }
        return json_encode(['text' => $text]);
    }
}