<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class local_rubric_evaluator {
    public function evaluate(string $questiontext, string $transcript, float $questionmaxmark, array $weights): array {
        $tokens = $this->tokens($transcript);
        $questiontokens = $this->tokens(strip_tags($questiontext));
        $wordcount = count($tokens);
        $uniquewords = count(array_unique($tokens));
        $sentences = max(1, preg_match_all('/[.!?]+/', $transcript));
        $fillers = $this->filler_count($transcript);

        $grammar = $this->score_grammar($transcript, $wordcount, $sentences, $fillers);
        $comprehension = $this->score_comprehension($tokens, $questiontokens, $wordcount);
        $clarity = $this->score_clarity($transcript, $wordcount, $sentences, $fillers);
        $vocabulary = $this->score_vocabulary($wordcount, $uniquewords);

        $total = $grammar['score'] + $comprehension['score'] + $clarity['score'] + $vocabulary['score'];

        return [
            'grammar' => $grammar,
            'comprehension' => $comprehension,
            'communication_clarity' => $clarity,
            'vocabulary' => $vocabulary,
            'total_score' => round($total, 2),
            'max_score' => 20,
            'overall_feedback' => $this->overall_feedback($total, $wordcount),
        ];
    }

    protected function tokens(string $text): array {
        preg_match_all('/[a-z]+(?:\'[a-z]+)?/i', strtolower($text), $matches);
        return $matches[0] ?? [];
    }

    protected function filler_count(string $transcript): int {
        return preg_match_all('/\b(uh|um|aaa|hmm|like like|you know)\b/i', $transcript);
    }

    protected function score_grammar(string $transcript, int $wordcount, int $sentences, int $fillers): array {
        $score = 0.75;
        if ($wordcount >= 15) {
            $score += 0.6;
        }
        if ($wordcount >= 30) {
            $score += 0.6;
        }
        if ($sentences >= 2) {
            $score += 0.6;
        }
        if (preg_match('/\b(i|we|he|she|they|you)\s+(am|are|is|was|were|have|has|had|do|does|did|will|can|would|should)\b/i',
                $transcript)) {
            $score += 1.1;
        }
        if (preg_match('/\b(because|although|while|when|if|so that|therefore)\b/i', $transcript)) {
            $score += 0.5;
        }
        if ($fillers > 0) {
            $score -= min(1.2, $fillers * 0.4);
        }
        if (preg_match('/\b(i is|he are|she are|they is|we is|you is|i has|he have|she have)\b/i', $transcript)) {
            $score -= 1.0;
        }
        if (preg_match('/\b(me|my)\s+(am|is|are)\b/i', $transcript)) {
            $score -= 0.8;
        }
        $score = $this->apply_length_cap($score, $wordcount);

        return [
            'score' => $this->clamp($score),
            'max' => 5,
            'feedback' => 'Strict grammar estimate based on sentence control, subject-verb accuracy, connectors, and hesitation/error penalties.',
        ];
    }

    protected function score_comprehension(array $tokens, array $questiontokens, int $wordcount): array {
        $stopwords = array_flip(['the', 'a', 'an', 'and', 'or', 'to', 'of', 'in', 'on', 'for', 'with', 'your', 'you',
            'are', 'is', 'do', 'does', 'what', 'why', 'how', 'record', 'answer', 'explain', 'say']);
        $keywords = array_values(array_unique(array_filter($questiontokens, static function($token) use ($stopwords) {
            return strlen($token) > 3 && !isset($stopwords[$token]);
        })));
        $overlap = count(array_intersect(array_unique($tokens), $keywords));
        $keywordcount = max(1, count($keywords));
        $overlapratio = min(1, $overlap / $keywordcount);

        $score = 0.5 + ($overlapratio * 2.6);
        if ($overlap >= 2) {
            $score += 0.5;
        }
        if ($wordcount >= 20) {
            $score += 0.6;
        }
        if ($wordcount >= 35) {
            $score += 0.4;
        }
        $score = $this->apply_length_cap($score, $wordcount);

        return [
            'score' => $this->clamp($score),
            'max' => 5,
            'feedback' => 'Strict comprehension estimate based on whether the answer addresses the prompt, includes relevant details, and is long enough to show understanding.',
        ];
    }

    protected function score_clarity(string $transcript, int $wordcount, int $sentences, int $fillers): array {
        $score = 0.75;
        if ($wordcount >= 15) {
            $score += 0.75;
        }
        if ($wordcount >= 30) {
            $score += 0.75;
        }
        if (preg_match('/\b(first|second|because|also|finally|then|so)\b/i', $transcript)) {
            $score += 0.75;
        }
        if ($sentences >= 2) {
            $score += 0.5;
        }
        if ($fillers > 0) {
            $score -= min(1.2, $fillers * 0.4);
        }
        if (preg_match('/\b(\w+)\s+\1\b/i', $transcript)) {
            $score -= 0.5;
        }
        $score = $this->apply_length_cap($score, $wordcount);

        return [
            'score' => $this->clamp($score),
            'max' => 5,
            'feedback' => 'Strict clarity estimate based on completeness, organization, connectors, repetition, and hesitation markers.',
        ];
    }

    protected function score_vocabulary(int $wordcount, int $uniquewords): array {
        $ratio = $wordcount > 0 ? $uniquewords / $wordcount : 0;
        $score = 0.75;
        if ($wordcount >= 15) {
            $score += 0.7;
        }
        if ($wordcount >= 30) {
            $score += 0.7;
        }
        if ($ratio >= 0.55) {
            $score += 0.9;
        } else if ($ratio >= 0.4) {
            $score += 0.45;
        }
        if ($uniquewords >= 25) {
            $score += 0.6;
        }
        $score = $this->apply_length_cap($score, $wordcount);

        return [
            'score' => $this->clamp($score),
            'max' => 5,
            'feedback' => 'Strict vocabulary estimate based on lexical variety, amount of language produced, and range of word choice.',
        ];
    }

    protected function overall_feedback(float $total, int $wordcount): string {
        if ($wordcount < 10) {
            return 'The answer is too short to demonstrate reliable speaking ability.';
        }
        if ($total >= 17) {
            return 'The answer is clear, developed, and controlled across the strict local rubric.';
        }
        if ($total >= 13) {
            return 'The answer communicates the main idea, but strict scoring still found gaps in development, clarity, or language range.';
        }
        if ($total >= 8) {
            return 'The answer is understandable in parts but needs clearer structure, stronger grammar, and more specific vocabulary.';
        }
        return 'The answer is weak for this prompt and needs substantially more detail, clearer communication, and stronger language control.';
    }

    protected function apply_length_cap(float $score, int $wordcount): float {
        if ($wordcount < 5) {
            return min($score, 0.75);
        }
        if ($wordcount < 10) {
            return min($score, 1.5);
        }
        if ($wordcount < 15) {
            return min($score, 2.25);
        }
        if ($wordcount < 25) {
            return min($score, 3.25);
        }
        return $score;
    }

    protected function clamp(float $score): float {
        return round(max(0, min(5, $score)), 2);
    }
}
