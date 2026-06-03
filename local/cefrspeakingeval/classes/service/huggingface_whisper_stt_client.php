<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

class huggingface_whisper_stt_client {
    public function transcribe(\stored_file $audio): string {
        $model = trim((string)get_config('local_cefrspeakingeval', 'sttmodel'));
        if ($model === '' || preg_match('/^gpt-/i', $model)) {
            $model = 'openai/whisper-large-v3';
        }

        $modelpath = implode('/', array_map('rawurlencode', explode('/', $model)));
        $url = 'https://router.huggingface.co/hf-inference/models/' . $modelpath;
        $mimetype = $audio->get_mimetype() ?: 'application/octet-stream';
        if ($mimetype === 'audio/mp3') {
            $mimetype = 'audio/mpeg';
        }
        $headers = [
            'Content-Type: ' . $mimetype,
        ];

        $token = trim((string)get_config('local_cefrspeakingeval', 'huggingfaceapitoken'));
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $audio->get_content(),
            CURLOPT_TIMEOUT => 180,
        ]);

        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $error !== '') {
            throw new \RuntimeException('Hugging Face transcription failed: ' . $error);
        }

        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300) {
            if ($status === 401) {
                throw new \RuntimeException('Hugging Face transcription failed with HTTP 401: add a Hugging Face API token in the plugin settings.');
            }

            $message = is_array($decoded) ? ($decoded['error'] ?? json_encode($decoded)) : strip_tags($body);
            $message = trim(preg_replace('/\s+/', ' ', (string)$message));
            if (stripos($message, 'Model not supported') !== false) {
                $message .= '. Use openai/whisper-large-v3 for the Hugging Face API backend.';
            }
            if (strlen($message) > 500) {
                $message = substr($message, 0, 497) . '...';
            }
            throw new \RuntimeException('Hugging Face transcription failed with HTTP ' . $status . ': ' . $message);
        }

        $transcript = '';
        if (is_array($decoded)) {
            $transcript = trim((string)($decoded['text'] ?? $decoded['generated_text'] ?? ''));
        }

        if ($transcript === '') {
            throw new \RuntimeException('Hugging Face transcription returned an invalid response: ' . $body);
        }

        return $transcript;
    }
}
