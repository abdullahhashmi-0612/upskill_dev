<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class local_descriptor_evaluator {
    public function evaluate(string $questiontext, string $response, object $mapping, ?object $descriptor = null): array {
        $section = (string)$mapping->section;
        $skilltype = (string)$mapping->skilltype;

        if ($section === \local_cefrplacement\question_map_repository::SECTION_SPEAKING ||
                in_array($skilltype, [
                    \local_cefrplacement\question_map_repository::SKILL_RECORDRTC_SPEAKING,
                    \local_cefrplacement\question_map_repository::SKILL_FIXED_TEXT_SPEAKING,
                ], true)) {
            return $this->evaluate_speaking($questiontext, $response, $mapping, $descriptor);
        }

        return $this->evaluate_listening($questiontext, $response, $mapping, $descriptor);
    }

    protected function evaluate_speaking(string $questiontext, string $transcript, object $mapping, ?object $descriptor): array {
        $text = $this->normalise_text($transcript);
        $question = $this->normalise_text($questiontext);
        $wordcount = $this->word_count($text);
        $flags = [];

        if ($wordcount === 0) {
            return $this->empty_result('No assessable spoken response was transcribed.', ['blank_response']);
        }

        if ($wordcount < 8) {
            $flags[] = 'very_short_response';
        } else if ($wordcount < 18) {
            $flags[] = 'short_response';
        }

        if (preg_match('/\b(inaudible|unclear|noise|silence)\b/i', $transcript)) {
            $flags[] = 'transcription_unclear';
        }

        $fluency = $this->score_fluency_details($text, $wordcount);
        $grammar = $this->score_grammar_details($text, $wordcount);
        $flags = array_values(array_unique(array_merge($flags, $fluency['flags'], $grammar['flags'])));

        $criteria = [];
        $criteria['pronunciation_intelligibility'] = $this->criterion(
            $this->score_pronunciation($text, $wordcount, $flags),
            'Speech was assessed through transcription reliability and clarity evidence. Accent is not penalized.'
        );
        $criteria['fluency_coherence'] = $this->criterion(
            $fluency['score'],
            $fluency['feedback']
        );
        $criteria['grammar_range_accuracy'] = $this->criterion(
            $grammar['score'],
            $grammar['feedback']
        );
        $criteria['vocabulary_range_precision'] = $this->criterion(
            $this->score_vocabulary($text, $wordcount),
            'Assessed for precise, task-appropriate vocabulary rather than repeated basic wording.'
        );
        $criteria['task_fulfillment_tone'] = $this->criterion(
            $this->score_task_fulfillment($question, $text, $mapping),
            'Assessed for answering the prompt fully with appropriate professional tone and useful detail.'
        );

        $score = array_sum(array_column($criteria, 'score'));
        $feedback = $this->overall_feedback($criteria, $flags);

        return [
            'score' => round($score, 2),
            'max_score' => 5.0,
            'criteria' => $criteria,
            'overall_feedback' => $feedback,
            'confidence' => $this->confidence($wordcount, $mapping),
            'flags' => $flags,
            'descriptor' => $descriptor ? $descriptor->name : null,
        ];
    }

    protected function evaluate_listening(string $questiontext, string $response, object $mapping, ?object $descriptor): array {
        $text = $this->normalise_text($response);
        if ($this->word_count($text) === 0) {
            return $this->empty_result('No assessable answer was provided.', ['blank_response']);
        }

        $markers = $this->expected_markers($mapping, $questiontext);
        $flags = [];
        if (empty($markers)) {
            throw new \RuntimeException('Listening descriptor evaluation requires expected answer or content markers for this question. Configure them on the CEFR question mapping page.');
        }

        [$score, $matched, $missing] = $this->semantic_score($text, $markers);
        $criteria = [
            'semantic_match' => [
                'score' => $score,
                'max' => 5,
                'feedback' => $this->semantic_feedback($score, $matched, $missing, empty($markers)),
            ],
        ];

        return [
            'score' => round($score, 2),
            'max_score' => 5.0,
            'criteria' => $criteria,
            'overall_feedback' => $criteria['semantic_match']['feedback'],
            'confidence' => empty($markers) ? 'low' : 'medium',
            'flags' => $flags,
            'descriptor' => $descriptor ? $descriptor->name : null,
        ];
    }

    protected function empty_result(string $feedback, array $flags): array {
        return [
            'score' => 0.0,
            'max_score' => 5.0,
            'criteria' => [
                'response_quality' => [
                    'score' => 0.0,
                    'max' => 5,
                    'feedback' => $feedback,
                ],
            ],
            'overall_feedback' => $feedback,
            'confidence' => 'high',
            'flags' => $flags,
            'descriptor' => null,
        ];
    }

    protected function criterion(float $score, string $feedback): array {
        return [
            'score' => max(0.0, min(1.0, $score)),
            'max' => 1,
            'feedback' => $feedback,
        ];
    }

    protected function score_pronunciation(string $text, int $wordcount, array $flags): float {
        if ($wordcount < 5 || in_array('transcription_unclear', $flags, true)) {
            return 0.0;
        }
        if ($wordcount < 15 || $this->has_many_fragments($text)) {
            return 0.5;
        }
        return 1.0;
    }

    protected function score_fluency_details(string $text, int $wordcount): array {
        if ($wordcount < 8) {
            return [
                'score' => 0.0,
                'feedback' => 'The response is too short to show sustained fluency or coherent development.',
                'flags' => ['very_short_response'],
            ];
        }

        $fillerhits = preg_match_all('/\b(um+|uh+|you know|basically|actually|i mean|kind of|sort of|like like|and and|so so)\b/i', $text) ?: 0;
        $repetitions = preg_match_all('/\b([a-z][a-z\']*)\s+\\1\b/i', $text) ?: 0;
        $connectors = preg_match_all('/\b(because|however|therefore|although|while|first|second|also|for example|as a result|on the other hand|instead|rather than|another reason|in addition)\b/i', $text) ?: 0;
        $sentencecount = $this->sentence_count($text);
        $averagesentence = $sentencecount > 0 ? $wordcount / $sentencecount : $wordcount;
        $andchains = preg_match_all('/\band\b/i', $text) ?: 0;
        $runon = ($wordcount >= 35 && $sentencecount <= 1) || $averagesentence > 32 || ($andchains >= 5 && $connectors <= 1);

        $score = 1.0;
        $issues = [];
        $flags = [];

        if ($wordcount < 18) {
            $score = min($score, 0.0);
            $issues[] = 'too short for connected speech';
            $flags[] = 'short_fluency_sample';
        } else if ($wordcount < 28) {
            $score = min($score, 0.5);
            $issues[] = 'limited development';
            $flags[] = 'limited_fluency_sample';
        }

        if ($fillerhits >= 4 || ($wordcount > 0 && $fillerhits / $wordcount > 0.08)) {
            $score -= 0.5;
            $issues[] = 'frequent fillers';
            $flags[] = 'frequent_fillers';
        } else if ($fillerhits >= 2) {
            $score -= 0.25;
            $issues[] = 'some filler language';
            $flags[] = 'some_fillers';
        }

        if ($repetitions >= 2) {
            $score -= 0.25;
            $issues[] = 'noticeable repetition';
            $flags[] = 'repetition';
        }

        if ($runon) {
            $score -= 0.5;
            $issues[] = 'run-on or chain-like delivery';
            $flags[] = 'run_on_delivery';
        }

        if ($connectors === 0 && $wordcount >= 35) {
            $score -= 0.25;
            $issues[] = 'weak linking between ideas';
            $flags[] = 'weak_linking';
        }

        if ($this->has_many_fragments($text)) {
            $score -= 0.25;
            $issues[] = 'fragmented phrasing';
            $flags[] = 'fragmented_phrasing';
        }

        $score = $this->band_score($score);
        $feedback = empty($issues)
            ? 'Speech is coherent and connected, with little evidence of repetition, filler-heavy delivery, or run-on phrasing.'
            : 'Fluency is limited by ' . implode(', ', array_slice($issues, 0, 4)) . '.';

        return ['score' => $score, 'feedback' => $feedback, 'flags' => array_values(array_unique($flags))];
    }

    protected function score_grammar_details(string $text, int $wordcount): array {
        if ($wordcount < 8) {
            return [
                'score' => 0.0,
                'feedback' => 'The response is too short to demonstrate sentence control.',
                'flags' => ['very_short_response'],
            ];
        }

        $patterns = [
            'subject-verb agreement errors' => [
                '/\bi has\b/i',
                '/\b(he|she|it)\s+(have|go|work|need|make|take|do|come|say|think|help)\b/i',
                '/\b(people|they|we)\s+(is|was|has)\b/i',
            ],
            'incorrect verb or tense form' => [
                '/\bi am agree\b/i',
                '/\bi was gone\b/i',
                '/\bi am work\b/i',
                '/\bi did not went\b/i',
                '/\bi have went\b/i',
                '/\bi will be reach\b/i',
            ],
            'article/countability problems' => [
                '/\ba\s+(information|advice|equipment|furniture|homework|traffic|staff|feedback)\b/i',
                '/\ba good food\b/i',
                '/\ban useful\b/i',
            ],
            'comparative or word-form errors' => [
                '/\bmore better\b/i',
                '/\bmost easiest\b/i',
            ],
            'preposition/collocation errors' => [
                '/\bon national workplaces\b/i',
                '/\bin online\b/i',
                '/\bdiscuss about\b/i',
                '/\brequest for you to\b/i',
            ],
            'broken or repeated phrases' => [
                '/\bwhile you know presence\b/i',
                '/\ball the all the\b/i',
                '/\bhere at\s+\w+\s+and\s+i\s+enjoy\s+working\s+in\s+my\s+free\s+time\b/i',
            ],
        ];

        $errorcount = 0;
        $issues = [];
        foreach ($patterns as $label => $regexes) {
            $hits = 0;
            foreach ($regexes as $pattern) {
                $hits += preg_match_all($pattern, $text) ?: 0;
            }
            if ($hits > 0) {
                $errorcount += $hits;
                $issues[] = $label;
            }
        }

        $sentencecount = $this->sentence_count($text);
        $averagesentence = $sentencecount > 0 ? $wordcount / $sentencecount : $wordcount;
        $connectors = preg_match_all('/\b(because|although|while|however|therefore|which|that|when|if|so that|rather than|instead)\b/i', $text) ?: 0;
        $runon = ($wordcount >= 35 && $sentencecount <= 1) || $averagesentence > 35;
        if ($runon) {
            $errorcount += 2;
            $issues[] = 'run-on sentence structure';
        }
        if ($this->has_many_fragments($text)) {
            $errorcount += 2;
            $issues[] = 'sentence fragments';
        }

        $score = 1.0;
        if ($wordcount < 15) {
            $score = min($score, 0.0);
            $issues[] = 'insufficient grammar sample';
        } else if ($wordcount < 25) {
            $score = min($score, 0.5);
            $issues[] = 'limited grammar sample';
        }

        if ($errorcount >= 4) {
            $score = 0.0;
        } else if ($errorcount >= 1) {
            $score = min($score, 0.5);
        }

        if ($errorcount === 0 && $connectors === 0 && $wordcount >= 25) {
            $score = min($score, 0.5);
            $issues[] = 'limited range of sentence structures';
        }

        $score = $this->band_score($score);
        $issues = array_values(array_unique($issues));
        $feedback = empty($issues)
            ? 'Grammar is controlled with adequate sentence range and no clear disruptive errors in the transcript.'
            : 'Grammar is limited by ' . implode(', ', array_slice($issues, 0, 4)) . '.';

        return ['score' => $score, 'feedback' => $feedback, 'flags' => array_values(array_map(static function($issue) {
            return strtolower(str_replace([' ', '/', '-'], '_', $issue));
        }, $issues))];
    }
    protected function score_vocabulary(string $text, int $wordcount): float {
        if ($wordcount < 8) {
            return 0.0;
        }

        $tokens = $this->tokens($text);
        $unique = count(array_unique($tokens));
        $ratio = count($tokens) > 0 ? $unique / count($tokens) : 0;
        $workplace = preg_match_all('/\b(project|deadline|client|customer|team|manager|meeting|priority|feedback|schedule|professional|communicat\w+|recommend\w+|responsib\w+|stakeholder|career|growth)\b/i', $text) ?: 0;

        if ($wordcount >= 35 && $ratio >= 0.55 && $workplace >= 2) {
            return 1.0;
        }
        if ($wordcount >= 15 && $ratio >= 0.42) {
            return 0.5;
        }
        return 0.0;
    }

    protected function score_task_fulfillment(string $question, string $text, object $mapping): float {
        $markers = $this->expected_markers($mapping, $question);
        if (!empty($markers)) {
            [$score] = $this->semantic_score($text, $markers);
            if ($score >= 4) {
                return 1.0;
            }
            if ($score >= 2) {
                return 0.5;
            }
            return 0.0;
        }

        $wordcount = $this->word_count($text);
        $questionkeywords = $this->keywords($question);
        $responsekeywords = array_flip($this->keywords($text));
        $overlap = 0;
        foreach ($questionkeywords as $keyword) {
            if (isset($responsekeywords[$keyword])) {
                $overlap++;
            }
        }

        if ($wordcount >= 35 && ($overlap >= 2 || empty($questionkeywords))) {
            return 1.0;
        }
        if ($wordcount >= 12 && ($overlap >= 1 || empty($questionkeywords))) {
            return 0.5;
        }
        return 0.0;
    }

    protected function semantic_score(string $response, array $markers): array {
        if (empty($markers)) {
            $wordcount = $this->word_count($response);
            if ($wordcount >= 25) {
                return [3.0, [], []];
            }
            if ($wordcount >= 8) {
                return [2.0, [], []];
            }
            return [1.0, [], []];
        }

        $matched = [];
        $missing = [];
        foreach ($markers as $marker) {
            $markertext = $this->normalise_text($marker);
            if ($markertext === '') {
                continue;
            }
            $markertokens = $this->keywords($markertext);
            $responsekeywords = array_flip($this->keywords($response));
            $hits = 0;
            foreach ($markertokens as $token) {
                if (isset($responsekeywords[$token])) {
                    $hits++;
                }
            }
            $phrasehit = strpos($response, $markertext) !== false;
            $ratio = count($markertokens) > 0 ? $hits / count($markertokens) : 0;
            if ($phrasehit || $ratio >= 0.6) {
                $matched[] = $marker;
            } else {
                $missing[] = $marker;
            }
        }

        $total = count($matched) + count($missing);
        if ($total === 0) {
            return [1.0, [], []];
        }

        $ratio = count($matched) / $total;
        if ($ratio >= 0.8) {
            $score = 5.0;
        } else if ($ratio >= 0.6) {
            $score = 4.0;
        } else if ($ratio >= 0.4) {
            $score = 3.0;
        } else if ($ratio >= 0.2) {
            $score = 2.0;
        } else {
            $score = 1.0;
        }

        return [$score, $matched, $missing];
    }

    protected function semantic_feedback(float $score, array $matched, array $missing, bool $missingmarkers): string {
        if ($missingmarkers) {
            return 'No expected-answer markers are configured, so this answer was scored conservatively from response relevance and completeness.';
        }
        if ($score >= 5) {
            return 'The answer covers the expected meaning clearly.';
        }
        if ($score >= 3) {
            return 'The answer captures part of the expected meaning but misses important detail: ' . implode(', ', array_slice($missing, 0, 3));
        }
        return 'The answer has limited match with the expected meaning. Missing key points: ' . implode(', ', array_slice($missing, 0, 3));
    }

    protected function expected_markers(object $mapping, string $fallback): array {
        $markers = [];
        foreach (['expectedanswerjson', 'contentmarkersjson'] as $field) {
            $decoded = $this->decode_jsonish((string)($mapping->{$field} ?? ''));
            $markers = array_merge($markers, $decoded);
        }
        $markers = array_values(array_filter(array_unique(array_map('trim', $markers))));
        return $markers;
    }

    protected function decode_jsonish(string $value): array {
        $value = trim($value);
        if ($value === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [$value];
        }
        return $this->flatten_strings($decoded);
    }

    protected function flatten_strings($value): array {
        if (is_string($value) || is_numeric($value)) {
            return [trim((string)$value)];
        }
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            $out = array_merge($out, $this->flatten_strings($item));
        }
        return $out;
    }

    protected function overall_feedback(array $criteria, array $flags): string {
        $weak = [];
        foreach ($criteria as $name => $criterion) {
            if ((float)$criterion['score'] < 1.0) {
                $weak[] = str_replace('_', ' ', $name);
            }
        }
        if (empty($weak)) {
            return 'The response meets the descriptor requirements clearly across the assessed speaking areas.';
        }
        $message = 'Needs improvement in ' . implode(', ', array_slice($weak, 0, 3)) . '.';
        if (!empty($flags)) {
            $message .= ' Flags: ' . implode(', ', $flags) . '.';
        }
        return $message;
    }

    protected function confidence(int $wordcount, object $mapping): string {
        if ($wordcount < 8) {
            return 'low';
        }
        if (!empty($mapping->expectedanswerjson) || !empty($mapping->contentmarkersjson) || $wordcount >= 25) {
            return 'medium';
        }
        return 'low';
    }

    protected function sentence_count(string $text): int {
        $parts = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $count = 0;
        foreach ($parts as $part) {
            if ($this->word_count($part) >= 3) {
                $count++;
            }
        }
        return max(1, $count);
    }

    protected function band_score(float $score): float {
        if ($score >= 0.85) {
            return 1.0;
        }
        if ($score >= 0.4) {
            return 0.5;
        }
        return 0.0;
    }

    protected function has_many_fragments(string $text): bool {
        $fragments = preg_match_all('/\b(and|but|because|so)\s*\.\s*/i', $text) ?: 0;
        return $fragments >= 2;
    }

    protected function word_count(string $text): int {
        return count($this->tokens($text));
    }

    protected function tokens(string $text): array {
        preg_match_all('/[a-z][a-z\']*/i', $text, $matches);
        return array_map('strtolower', $matches[0] ?? []);
    }

    protected function keywords(string $text): array {
        $stop = array_flip(['the','a','an','and','or','but','to','of','in','on','for','with','is','are','was','were','be','been','being','i','you','he','she','it','we','they','my','your','his','her','their','our','this','that','these','those','do','does','did','will','would','can','could','should','have','has','had','as','at','by','from','about','what','when','where','why','how','please','answer','question']);
        return array_values(array_filter($this->tokens($text), static function($token) use ($stop) {
            return strlen($token) >= 3 && !isset($stop[$token]);
        }));
    }

    protected function normalise_text(string $text): string {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = \core_text::strtolower($text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim((string)$text);
    }
}