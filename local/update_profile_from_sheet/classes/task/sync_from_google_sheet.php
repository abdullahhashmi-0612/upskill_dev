<?php
namespace local_update_profile_from_sheet\task;

defined('MOODLE_INTERNAL') || die();

class sync_from_google_sheet extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('pluginname', 'local_update_profile_from_sheet');
    }

    public function execute() {
        global $CFG, $DB;

        require_once($CFG->libdir . '/filelib.php');

        $enabled = get_config('local_update_profile_from_sheet', 'enabled');
        $sheetid  = get_config('local_update_profile_from_sheet', 'sheeturl');
        // Set GID (sheet/tab ID) — usually 0 for the first sheet
        $sheetgid = 0;
        // Build the correct CSV URL
        $sheeturl = "https://docs.google.com/spreadsheets/d/{$sheetid}/export?format=csv&gid={$sheetgid}";

        if (!$enabled || empty($sheeturl)) {
            mtrace('Profile sync skipped: plugin disabled or misconfigured');
            return;
        }

        // Custom profile fields shortnames
        $customfieldnames = ['LM', 'designation', 'subdepartment'];
        $fieldids = [];
        foreach ($customfieldnames as $shortname) {
            $fieldid = $DB->get_field('user_info_field', 'id', ['shortname'=>$shortname], IGNORE_MISSING);
            if ($fieldid) {
                $fieldids[$shortname] = $fieldid;
            } else {
                mtrace("Profile field '{$shortname}' not found. Skipping.");
            }
        }

        // Download CSV
        $csvdata = download_file_content($sheeturl);
        if (!$csvdata) {
            mtrace('Failed to download Google Sheet CSV');
            return;
        }

        $rows = array_map('str_getcsv', explode("\n", trim($csvdata)));
        if (empty($rows)) return;

        // Remove header row if present
        if (strtolower(trim($rows[0][0])) === 'employee id') {
            array_shift($rows);
        }

        $updated = 0;

        foreach ($rows as $row) {
            if (count($row) < 8) continue; // must have all 8 columns

            [$employeeid, $name, $designation, $department, $subdepartment, $email, $lmid, $lmname] = array_map('trim', $row);

            $user = $DB->get_record('user', ['username'=>$employeeid, 'email'=>$email]);
            mtrace("Checking user {$user->username} / {$user->email}");
            if (!$user){
                mtrace("User not found for EmployeeID='{$employeeid}' / Email='{$email}'");
                continue;
            } 

            $changed = false;

            // Update core department
            mtrace("Current Department: '{$user->department}', CSV Department: '{$department}'");
            if ($department && $user->department !== $department) {
                $user->department = $department;
                $changed = true;
                mtrace("Department will be updated to '{$department}'");
            }

            // Update custom profile fields
            $customfields = [
                'LM' => $lmid,
                'designation' => $designation,
                'subdepartment' => $subdepartment
            ];

            foreach ($customfields as $shortname => $value) {
                if (!isset($fieldids[$shortname]) || !$value) {
                    mtrace("Skipping field '{$shortname}' (missing fieldid or empty value)");
                    continue;
                }
                $existing = $DB->get_record('user_info_data', [
                    'userid' => $user->id,
                    'fieldid' => $fieldids[$shortname]
                ]);

                $currentdata = $existing ? $existing->data : '(not set)';
                mtrace("Field '{$shortname}': current='{$currentdata}', CSV='{$value}'");

                if ($existing) {
                    if ($existing->data !== $value) {
                        $existing->data = $value;
                        $DB->update_record('user_info_data', $existing);
                        $changed = true;
                        mtrace("Updated custom field '{$shortname}' to '{$value}'");
                    }
                    else{
                        mtrace("Custom field '{$shortname}' already up-to-date");
                    }
                } else {
                    $record = (object)[
                        'userid' => $user->id,
                        'fieldid' => $fieldids[$shortname],
                        'data' => $value
                    ];
                    $DB->insert_record('user_info_data', $record);
                    $changed = true;
                    mtrace("Inserted custom field '{$shortname}' with value '{$value}'");
                }
            }

            if ($changed) {
                $DB->update_record('user', $user);
                mtrace("Updated user '{$user->username}' successfully");
                $updated++;
            }
            else {
                mtrace("No changes needed for user '{$user->username}'");
            }
        }

        mtrace("Profile sync completed. Total users updated: {$updated}");
    }
}
