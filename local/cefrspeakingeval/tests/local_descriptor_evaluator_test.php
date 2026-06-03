<?php
// This file is part of Moodle - http://moodle.org/

namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for local CEFR descriptor evaluation logic.
 *
 * @covers \local_cefrspeakingeval\service\local_descriptor_evaluator
 */
class local_descriptor_evaluator_test extends \advanced_testcase {
    /**
     * Speaking grammar should be strict when clear form errors are present.
     */
    public function test_speaking_grammar_errors_are_penalised(): void {
        $mapping = (object)[
            'section' => \local_cefrplacement\question_map_repository::SECTION_SPEAKING,
            'skilltype' => \local_cefrplacement\question_map_repository::SKILL_RECORDRTC_SPEAKING,
            'expectedanswerjson' => null,
            'contentmarkersjson' => null,
        ];
        $response = 'I am agree that online classes is more better because I was gone in online and people is discuss about project and and I have went there.';

        $result = (new local_descriptor_evaluator())->evaluate('Explain your learning preference.', $response, $mapping);

        $this->assertArrayHasKey('grammar_range_accuracy', $result['criteria']);
        $this->assertLessThanOrEqual(0.5, $result['criteria']['grammar_range_accuracy']['score']);
        $this->assertLessThan(5.0, $result['score']);
    }

    /**
     * Listening semantic scoring requires configured expected markers.
     */
    public function test_listening_without_markers_fails_clearly(): void {
        $mapping = (object)[
            'section' => \local_cefrplacement\question_map_repository::SECTION_LISTENING,
            'skilltype' => \local_cefrplacement\question_map_repository::SKILL_SHORTANSWER,
            'expectedanswerjson' => null,
            'contentmarkersjson' => null,
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('requires expected answer or content markers');
        (new local_descriptor_evaluator())->evaluate('What did the client request?', 'A revised report.', $mapping);
    }

    /**
     * Listening semantic scoring should award partial credit for partial marker coverage.
     */
    public function test_listening_marker_match_awards_partial_credit(): void {
        $mapping = (object)[
            'section' => \local_cefrplacement\question_map_repository::SECTION_LISTENING,
            'skilltype' => \local_cefrplacement\question_map_repository::SKILL_SHORTANSWER,
            'expectedanswerjson' => json_encode(['deadline moved to Friday', 'client requested a revised report']),
            'contentmarkersjson' => null,
        ];

        $result = (new local_descriptor_evaluator())->evaluate(
            'What changed after the client call?',
            'The client requested a revised report.',
            $mapping
        );

        $this->assertSame(3.0, $result['score']);
        $this->assertSame('medium', $result['confidence']);
    }
}
