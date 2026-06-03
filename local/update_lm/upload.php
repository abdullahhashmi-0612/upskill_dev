<?php
require('../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->libdir.'/csvlib.class.php');
require_once('upload_form.php');

require_login();
admin_externalpage_setup('local_update_lm_upload');
require_capability('local/update_lm:upload', context_system::instance());

$mform = new upload_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/admin/category.php?category=localplugins'));
} else if ($data = $mform->get_data()) {
    $content = $mform->get_file_content('userfile');

    if ($content === false) {
        print_error('Could not read uploaded file.');
    }

    $iid = csv_import_reader::get_new_iid('uploadlm');
    $csv = new csv_import_reader($iid, 'uploadlm');

    $csv->load_csv_content($content, 'utf-8', 'comma');
    $csv->init();

    $records = [];
    while ($line = $csv->next()) {
        $records[] = $line;
    }
    $csv->close();
    $csv->cleanup();
    
    
    $profilefieldshortname = 'LM'; // Custom profile field shortname
    $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $profilefieldshortname], MUST_EXIST);
    
    $updated = 0;
    $notfound = [];
    
    
    foreach ($records as $record) {
        // Expecting: employeeid,email,lmid
        list($employeeid, $email, $lmid) = array_map('trim', $record);
        // echo '<pre>';
        // print_r($list);die;

        if ($user = $DB->get_record('user', ['username' => $employeeid, 'email' => $email])) {
            if ($existing = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $fieldid])) {
                $existing->data = $lmid;
                $DB->update_record('user_info_data', $existing);
            } else {
                $new = new stdClass();
                $new->userid = $user->id;
                $new->fieldid = $fieldid;
                $new->data = $lmid;
                $DB->insert_record('user_info_data', $new);
            }
            $updated++;
        } else {
            $notfound[] = "EmployeeID: {$employeeid}, Email: {$email}";
        }
    }

    echo $OUTPUT->header();
    echo $OUTPUT->notification("Successfully updated {$updated} users.", 'notifysuccess');

    if (!empty($notfound)) {
        echo $OUTPUT->heading("Users not found:");
        echo html_writer::alist($notfound);
    }

    echo $OUTPUT->continue_button(new moodle_url('/admin/category.php?category=localplugins'));
    echo $OUTPUT->footer();
    die;
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
