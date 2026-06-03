<?php
namespace local_cefrspeakingeval\service;

defined('MOODLE_INTERNAL') || die();

use mod_quiz\quiz_attempt;

class recordrtc_audio_extractor {
    public function get_audio_file(quiz_attempt $attemptobj, \question_attempt $qa): \stored_file {
        global $CFG;

        require_once($CFG->dirroot . '/question/type/recordrtc/questiontype.php');

        $files = $qa->get_last_qt_files('recording', $attemptobj->get_context()->id);
        if (empty($files)) {
            throw new \RuntimeException('No RecordRTC audio file was submitted.');
        }

        $question = $qa->get_question();
        foreach ($question->widgets as $widget) {
            if ($widget->type !== \qtype_recordrtc::MEDIA_TYPE_AUDIO) {
                continue;
            }
            $filename = \qtype_recordrtc::get_media_filename($widget->name, $widget->type);
            $file = $question->get_file_from_response($filename, $files);
            if ($file) {
                $this->validate_file($file);
                return $file;
            }
        }

        throw new \RuntimeException('No audio recording was found in the RecordRTC response.');
    }

    protected function validate_file(\stored_file $file): void {
        $maxbytes = (int)get_config('local_cefrspeakingeval', 'maxaudiosize');
        if ($maxbytes <= 0) {
            $maxbytes = 26214400;
        }

        if ($file->get_filesize() > $maxbytes) {
            throw new \RuntimeException('Submitted audio exceeds the configured maximum size.');
        }
    }
}
