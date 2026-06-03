<?php
namespace local_security_awareness_email;

defined('MOODLE_INTERNAL') || die();

class util {

    public static function get_banner_url() {
        $context = \context_system::instance();
        $fs = \get_file_storage();
        $file = $fs->get_area_files(
            $context->id,
            'local_security_awareness_email',
            'banner',
            0,
            'itemid, filepath, filename',
            false
        );
        if (empty($file)) {
            return null;
        }
        $file = reset($file);

        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    public static function get_excluded_emails(): array {
        $raw = trim(get_config('local_security_awareness_email', 'exclude_emails') ?: '');
        if ($raw === '') {
            return [];
        }
        $items = preg_split('/[,\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        return array_unique(array_map('strtolower', array_map('trim', $items)));
    }
}
