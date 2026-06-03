<?php
namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

class descriptor_repository {
    public const TABLE = 'local_cefrplacement_desc';

    public static function table_exists(): bool {
        global $DB, $CFG;
        require_once($CFG->libdir . '/ddllib.php');
        return $DB->get_manager()->table_exists(new \xmldb_table(self::TABLE));
    }

    public static function seed_defaults(): void {
        global $DB;

        if (!self::table_exists()) {
            return;
        }

        foreach (self::defaults() as $descriptor) {
            if ($DB->record_exists(self::TABLE, [
                'section' => $descriptor['section'],
                'skilltype' => $descriptor['skilltype'],
                'cefrband' => $descriptor['cefrband'],
            ])) {
                continue;
            }

            $now = time();
            $record = (object)[
                'name' => $descriptor['name'],
                'section' => $descriptor['section'],
                'skilltype' => $descriptor['skilltype'],
                'cefrband' => $descriptor['cefrband'],
                'criteriajson' => json_encode($descriptor['criteria'], JSON_PRETTY_PRINT),
                'scoringrulesjson' => json_encode($descriptor['scoringrules'], JSON_PRETTY_PRINT),
                'prompttemplate' => $descriptor['prompttemplate'],
                'enabled' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record(self::TABLE, $record);
        }
    }

    public static function get_default(string $section, string $skilltype, string $cefrband = ''): ?object {
        global $DB;

        if (!self::table_exists()) {
            return null;
        }

        $params = [
            'section' => $section,
            'skilltype' => $skilltype,
            'enabled' => 1,
        ];
        if ($cefrband !== '') {
            $params['cefrband'] = $cefrband;
            if ($record = $DB->get_record(self::TABLE, $params)) {
                return $record;
            }
            unset($params['cefrband']);
        }

        $params['cefrband'] = '';
        if ($record = $DB->get_record(self::TABLE, $params)) {
            return $record;
        }

        unset($params['cefrband']);
        $records = $DB->get_records(self::TABLE, $params, 'id ASC', '*', 0, 1);
        $record = reset($records);
        return $record ?: null;
    }

    public static function get_options(): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        $records = $DB->get_records(self::TABLE, ['enabled' => 1], 'section, skilltype, cefrband, name');
        $options = [];
        foreach ($records as $record) {
            $label = $record->name . ' [' . $record->section . ' / ' . $record->skilltype;
            if (!empty($record->cefrband)) {
                $label .= ' / ' . $record->cefrband;
            }
            $label .= ']';
            $options[(int)$record->id] = $label;
        }
        return $options;
    }

    public static function decode(?object $descriptor): array {
        if (!$descriptor) {
            return [];
        }

        $criteria = json_decode((string)$descriptor->criteriajson, true);
        return is_array($criteria) ? $criteria : [];
    }

    protected static function defaults(): array {
        $listeningcapabilities = [
            'A2' => 'Understands short, clear workplace announcements, simple instructions, dates, times, locations, and direct requests.',
            'B1' => 'Follows main points and multiple action items in familiar workplace situations; identifies simple reasons and complaints.',
            'B2' => 'Understands implied concerns, conditions, priorities, tone, and practical consequences in professional conversations.',
            'C1' => 'Interprets nuanced stakeholder meaning, accountability, reputational risk, evidence, ambiguity, and advanced professional vocabulary.',
            'C2' => 'Understands subtle distinctions, strategic implications, concessions, reframing, and communication risk under pressure.',
        ];
        $speakingcapabilities = [
            'A2' => 'Can produce simple workplace sentences and short responses. Speech may be slow, but routine meaning is understandable.',
            'B1' => 'Can explain familiar workplace situations, ask for clarification, and respond politely. Errors occur but communication generally succeeds.',
            'B2' => 'Can organize updates, explain reasons and impact, compare options, and handle routine client/stakeholder concerns professionally.',
            'C1' => 'Can summarize complex situations, negotiate, defend recommendations, manage tone, and communicate with fluency and nuance.',
            'C2' => 'Can respond strategically and precisely in ambiguity, crisis, or executive-level conversations with strong control of tone and meaning.',
        ];

        $speakingcriteria = [
            'pronunciation_intelligibility' => [
                'max' => 1,
                'one' => 'Understandable with little effort. Key words are clear. Stress, rhythm, and intonation support meaning. Accent is not penalized unless it affects understanding.',
                'half' => 'Generally understandable, but some words or phrases require effort. Occasional unclear sounds, stress, or rhythm issues.',
                'zero' => 'Frequent unintelligibility, missing key words, or pronunciation prevents reliable understanding.',
            ],
            'fluency_coherence' => [
                'max' => 1,
                'one' => 'Speech flows naturally enough for the task. Pauses do not interrupt meaning. Ideas are logically connected.',
                'half' => 'Some long pauses, restarts, or repetitions, but the message is mostly recoverable.',
                'zero' => 'Very broken delivery, excessive pauses, fragmented ideas, or response too short to assess.',
            ],
            'grammar_range_accuracy' => [
                'max' => 1,
                'one' => 'Grammar is controlled for the level. Sentence structures support meaning. Errors are rare or non-disruptive.',
                'half' => 'Frequent errors, but meaning is mostly clear. Limited control of complex forms.',
                'zero' => 'Errors or fragments often obscure meaning; little evidence of sentence control.',
            ],
            'vocabulary_range_precision' => [
                'max' => 1,
                'one' => 'Uses appropriate workplace vocabulary with enough variety and precision. Can paraphrase when needed.',
                'half' => 'Vocabulary is adequate but repetitive, basic, or occasionally inaccurate.',
                'zero' => 'Vocabulary is too limited, vague, or inappropriate to complete the task.',
            ],
            'task_fulfillment_tone' => [
                'max' => 1,
                'one' => 'Addresses all required parts, uses an appropriate professional tone, and gives a clear/actionable response.',
                'half' => 'Partially addresses the prompt or misses one important element. Tone is acceptable but could be clearer or more professional.',
                'zero' => 'Off-topic, incomplete, unprofessional, memorized without relevance, or fails to answer the prompt.',
            ],
        ];
        $fixedtextcriteria = [
            'pronunciation' => ['max' => 1],
            'fluency' => ['max' => 1],
            'word_text_accuracy' => ['max' => 1],
            'structure_retention' => ['max' => 1],
            'completion_meaning_preservation' => ['max' => 1],
        ];
        $listeningcriteria = [
            'semantic_match' => 'Score meaning against the expected answer or content markers, not exact wording.',
            'scale' => [
                5 => 'Full semantic match.',
                4 => 'Correct meaning with minor missing detail.',
                3 => 'Partially correct central idea.',
                2 => 'Limited relevant detail.',
                1 => 'Vague but related answer.',
                0 => 'Wrong, irrelevant, blank, or copied question text.',
            ],
        ];

        $defaults = [
            self::make_default('Listening MCQ', 'listening', 'mcq', '', ['answer_key' => '5 for correct option, 0 otherwise.'], ['mode' => 'moodle_grade']),
            self::make_default('Listening multi-select', 'listening', 'multiselect', '', ['partial_credit' => '5 all correct no wrong; 3 two correct no wrong; 2 one correct no wrong; 0 any wrong/blank.'], ['mode' => 'moodle_or_rule']),
            self::make_default('Listening short answer semantic', 'listening', 'shortanswer', '', $listeningcriteria, ['mode' => 'semantic_ai']),
            self::make_default('Listening long/open answer semantic', 'listening', 'longanswer', '', $listeningcriteria, ['mode' => 'semantic_ai']),
            self::make_default('RecordRTC listening comprehension', 'listening', 'recordrtc_listening', '', $listeningcriteria, ['mode' => 'stt_semantic_ai']),
            self::make_default('RecordRTC speaking descriptors', 'speaking', 'recordrtc_speaking', '', $speakingcriteria, ['mode' => 'stt_speaking_descriptors']),
            self::make_default('Fixed-text speaking descriptors', 'speaking', 'fixed_text_speaking', '', $fixedtextcriteria, ['mode' => 'stt_fixed_text_descriptors']),
        ];

        foreach ($listeningcapabilities as $band => $capability) {
            $defaults[] = self::make_default('Listening capability ' . $band, 'listening', 'shortanswer', $band,
                ['capability_signal' => $capability] + $listeningcriteria, ['mode' => 'semantic_ai']);
            $defaults[] = self::make_default('RecordRTC listening capability ' . $band, 'listening', 'recordrtc_listening', $band,
                ['capability_signal' => $capability] + $listeningcriteria, ['mode' => 'stt_semantic_ai']);
        }
        foreach ($speakingcapabilities as $band => $capability) {
            $defaults[] = self::make_default('Speaking capability ' . $band, 'speaking', 'recordrtc_speaking', $band,
                ['capability_signal' => $capability] + $speakingcriteria, ['mode' => 'stt_speaking_descriptors']);
        }

        return $defaults;
    }

    protected static function make_default(
        string $name,
        string $section,
        string $skilltype,
        string $cefrband,
        array $criteria,
        array $scoringrules
    ): array {
        return [
            'name' => $name,
            'section' => $section,
            'skilltype' => $skilltype,
            'cefrband' => $cefrband,
            'criteria' => $criteria,
            'scoringrules' => $scoringrules,
            'prompttemplate' => 'Evaluate workplace English communication using the configured CEFR descriptors. Score only evidence present in the response.',
        ];
    }
}