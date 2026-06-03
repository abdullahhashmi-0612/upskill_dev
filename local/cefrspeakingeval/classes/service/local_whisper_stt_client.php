<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class local_whisper_stt_client {
    public function transcribe(\stored_file $audio): string {
        $tmp = make_temp_directory('local_cefrspeakingeval') . '/' .
            clean_param($audio->get_contenthash() . '-' . $audio->get_filename(), PARAM_FILE);
        $audio->copy_content_to($tmp);

        try {
            $python = trim((string)get_config('local_cefrspeakingeval', 'pythonpath'));
            if ($python === '') {
                $python = '/usr/bin/python3';
            }

            $script = trim((string)get_config('local_cefrspeakingeval', 'whisperscriptpath'));
            if ($script === '') {
                $script = __DIR__ . '/../../scripts/transcribe_whisper.py';
            }

            $model = trim((string)get_config('local_cefrspeakingeval', 'sttmodel'));
            if ($model === '' || preg_match('/^gpt-/i', $model)) {
                $model = 'openai/whisper-large-v3';
            }

            if (!is_readable($script)) {
                throw new \RuntimeException('Local Whisper script is not readable: ' . $script);
            }

            $command = escapeshellarg($python) . ' ' .
                escapeshellarg($script) . ' --audio ' . escapeshellarg($tmp) .
                ' --model ' . escapeshellarg($model) . ' 2>&1';
            exec($command, $output, $exitcode);
            $body = trim(implode("\n", $output));

            if ($exitcode !== 0) {
                throw new \RuntimeException('Local Whisper transcription failed: ' . $body);
            }

            $decoded = json_decode($body, true);
            if (!is_array($decoded) || trim((string)($decoded['text'] ?? '')) === '') {
                throw new \RuntimeException('Local Whisper returned an invalid transcription response: ' . $body);
            }

            return trim((string)$decoded['text']);
        } finally {
            if (file_exists($tmp)) {
                unlink($tmp);
            }
        }
    }
}
