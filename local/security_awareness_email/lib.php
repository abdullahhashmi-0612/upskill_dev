<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Returns the URL of a stored file for the given plugin setting.
 *
 * @param string $filearea The filearea name (e.g. 'banner').
 * @return string|null URL of the stored file or null if not found.
 */
function local_security_awareness_email_get_file_url(string $filearea): ?string {
    global $CFG;
    require_once($CFG->libdir . '/filelib.php');

    $fs = get_file_storage();
    $context = context_system::instance();

    $files = $fs->get_area_files(
        $context->id,
        'local_security_awareness_email',
        $filearea,
        0,
        'itemid, filepath, filename',
        false
    );

    if (empty($files)) {
        return null;
    }

    $file = reset($files);

    return moodle_url::make_pluginfile_url(
        $file->get_contextid(),
        $file->get_component(),
        $file->get_filearea(),
        $file->get_itemid(),
        $file->get_filepath(),
        $file->get_filename()
    )->out(false);
}
