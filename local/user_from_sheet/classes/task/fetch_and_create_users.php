<?php
namespace local_user_from_sheet\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/vendor/autoload.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/lib/moodlelib.php');

use core\task\scheduled_task;
use \Google_Client;
use \Google_Service_Sheets;

class fetch_and_create_users extends scheduled_task {
    public function get_name() {
        return get_string('pluginname', 'local_user_from_sheet');
    }

    public function execute() {
        global $CFG, $DB;

        // Get settings
        $spreadsheetId = get_config('local_user_from_sheet', 'sheetid');
        $range = get_config('local_user_from_sheet', 'sheetrange');
        $credentialsfile = get_config('local_user_from_sheet', 'credentialsfile');
        // mtrace($credentialsfile);

        if (empty($spreadsheetId) || empty($credentialsfile)) {
            mtrace("Google Sheet ID or Credentials file path not set.");
            return;
        }

        if (!is_readable($credentialsfile)) {
            mtrace("Credentials file missing or not readable: " . $credentialsfile);
            throw new \Exception("Credentials file missing or not readable. Check path in plugin settings: " . $credentialsfile);
        }

        $json = file_get_contents($credentialsfile);
        $credentials = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE || empty($credentials['type']) || $credentials['type'] !== 'service_account') {
            mtrace("Credentials file is not valid service account JSON: " . $credentialsfile);
            throw new \Exception("Credentials file must be valid service account JSON (type: service_account). Check the file contents.");
        }

        // Setup Google Client
        $client = new Google_Client();
        $client->setApplicationName('Moodle User Import');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        try {
            $client->setAuthConfig($credentials);
        } catch (\Exception $e) {
            mtrace("Google credentials error for file: " . $credentialsfile . " — " . $e->getMessage());
            throw new \Exception("Invalid Google credentials file. Check that the file is valid service account JSON and path is correct: " . $credentialsfile);
        }
        $service = new Google_Service_Sheets($client);

        // Get rows from sheet
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        if (empty($values)) {
            mtrace("No data found in sheet.");
            return;
        }

        foreach ($values as $row) {
            // Expecting columns:
            // username(employeeID), firstname, lastname, email, city, country, idnumber, department, auth, Emp Status, DOJ, Applicability, Status
            if (count($row) < 8) {
                continue; // skip incomplete rows
            }

            $username = isset($row[0]) ? trim($row[0]) : '';
            $firstname = isset($row[1]) ? trim($row[1]) : '';
            $lastname = isset($row[2]) ? trim($row[2]) : '';
            $email = isset($row[3]) ? trim($row[3]) : '';
            $city = isset($row[4]) ? trim($row[4]) : '';
            $country = isset($row[5]) ? trim($row[5]) : '';
            $department = isset($row[7]) ? trim($row[7]) : '';
            $empstatus = isset($row[9]) ? trim($row[9]) : '';
            $applicability = isset($row[11]) ? trim($row[11]) : '';
            
            // Check if applicability is 'Not Applicable' and skip if it is.
            if ($applicability === 'Not Applicable') {
                mtrace("Skipping user with applicability 'Not Applicable'. Name: $firstname $lastname | Email: $email");
                continue;
            }

            // Skip if user already exists with this employee ID (username).
            if ($DB->record_exists('user', ['username' => $username, 'deleted' => 0])) {
                mtrace("EmployeeID already Exist! Skipping user: $firstname $lastname | EmpID: $username | email: $email");
                continue;
            }

            // If user exists by email: check if username is email and update to employee ID only.
            $existingbyemail = $DB->get_record('user', ['email' => $email, 'deleted' => 0]);
            if ($existingbyemail) {
                $currentusername = $existingbyemail->username ?? '';
                $usernameisemail = (strpos($currentusername, '@') !== false);
                if ($usernameisemail) {
                    // Employee ID must not be taken by another user.
                    $otherwithusername = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
                    if ($otherwithusername && (int)$otherwithusername->id !== (int)$existingbyemail->id) {
                        mtrace("Cannot update user $email: employee ID $username already used by another account. Skipping.");
                        continue;
                    }
                    $updateuser = (object)[
                        'id' => $existingbyemail->id,
                        'username' => $username,
                    ];
                    user_update_user($updateuser, false, false);
                    mtrace("Updated existing user (email as username): set username to $username (EmpID). Email: $email");
                    continue;
                }
                mtrace("Email already Exist! Skipping user: $firstname $lastname | EmpID: $username | email: $email");
                continue;
            }

            // Generate password and create user
            // $password = generate_password(10);
            $password = self::generate_strong_password();
            // print_r($password);die;

            // Create user object
            $user = new \stdClass();
            $user->username = $username;
            $user->password = $password;
            $user->firstname = $firstname;
            $user->lastname = $lastname;
            $user->email = $email;
            $user->city = $city;
            $user->country = $country;
            $user->department = $department;
            $user->auth = 'manual';
            $user->confirmed = 1;
            $user->mnethostid = $CFG->mnet_localhost_id;
            // $user->timecreated = time();
            // $user->forcepasswordchange = 1; // Force user to change password at next login

            // $userid = user_create_user($user);
            
            $userid = user_create_user($user);
            if ($userid){

                // This is the correct Moodle function to force a password change.
                // This is the correct way to force a password change.
                set_user_preference('auth_forcepasswordchange', 1, $userid);

                // Fetch full user record after creation (required by email_to_user)
                $newuser = $DB->get_record('user', ['id' => $userid]);
    
                // Send email to user
                // <iframe src="https://drive.google.com/file/d/1GFX2Sf6LgCty5zXXZJHbiRRq2fFAZQqW/preview" width="640" height="480" allow="autoplay"></iframe>
                $imageurl = 'https://drive.google.com/uc?export=view&id=1GFX2Sf6LgCty5zXXZJHbiRRq2fFAZQqW';
                $subject = "Upskill: New user account";
                // $body = "Hi {$firstname},<br><br>Your Moodle account has been created.<br><br>Username: {$username}<br>Password: {$password} <br><br> Login: {$CFG->wwwroot}/login<br><br>Thanks,<br>Moodle Admin";
    
                $body = "<img src='{$imageurl}' alt='Welcome Banner'><br>
                        Hi {$firstname},
                        <h3>Welcome to Upskill - a digital learning experience.</h3>
                        We are excited to create your learning account. Please access the link below to get STARTED.<br>
                        {$CFG->wwwroot}/login/?lang=en<br><br>
                        Here's your login information:<br>
                        Username: {$username}<br>
                        Password: {$password}<br><br>
                        This is a temporary password, so please change it after your first login.<br><br>
                        If the above link doesn't work, then please do not worry. Try the following options to get access:<br>
                        1. Visit the \"Security\" section under your browser's \"Privacy and Security\" option. Disable \"Always Use Secure Connections\".<br>
                        2. Try using an alternate browser if the problem persists.<br><br>
                        Still, need help? Write to us at People@tkxel.com and we’ll send help right away.<br><br>
                        Best,<br>
                        People Team";
                // email_to_user($user, \core_user::get_support_user(), $subject, $body);
                email_to_user($newuser, \core_user::get_noreply_user(), $subject, strip_tags($body), $body);
    
                mtrace("User created and emailed: $email");
            }

        }

        // Sync suspend status from sheet: suspend users where Emp Status is not "in service".
        foreach ($values as $row) {
            if (count($row) < 10) {
                continue;
            }
            $username = isset($row[0]) ? trim($row[0]) : '';
            $empstatus = isset($row[9]) ? trim($row[9]) : '';
            if ($username === '') {
                continue;
            }
            $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
            if (!$user) {
                continue;
            }
            $inservice = (strtolower($empstatus) === 'in service');
            $shouldsuspend = !$inservice;
            if ((int)$user->suspended !== ($shouldsuspend ? 1 : 0)) {
                $update = (object)['id' => $user->id, 'suspended' => $shouldsuspend ? 1 : 0];
                user_update_user($update, false, false);
                mtrace(($shouldsuspend ? "Suspended" : "Unsuspended") . " user (Emp Status: " . $empstatus . "): " . $username);
            }
        }
    }

    /**
     * Generates a random, strong password.
     * @param int $length The desired length of the password.
     * @return string The generated password.
     */
    private static function generate_strong_password($length = 12) {
        $alphabet = 'abcdefghijklmnopqrstuvwxyz';
        $uppers = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $specials = '!@#$%^&*()-_+=<>?';

        // Guarantee at least one of each type first so trim never removes a required character.
        $password = $alphabet[random_int(0, strlen($alphabet) - 1)]
            . $uppers[random_int(0, strlen($uppers) - 1)]
            . $numbers[random_int(0, strlen($numbers) - 1)]
            . $specials[random_int(0, strlen($specials) - 1)];

        $chars = $alphabet . $uppers . $numbers . $specials;
        for ($i = strlen($password); $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return substr(str_shuffle($password), 0, $length);
    }

}
