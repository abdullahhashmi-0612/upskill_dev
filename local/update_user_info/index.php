<?php
require_once(__DIR__.'/../../config.php');
require_login();
require_capability('local/update_user_info:edit', context_system::instance());

$PAGE->set_url(new moodle_url('/local/update_user_info/index.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title('Update User Info');
$PAGE->set_heading('Update User Info');

echo $OUTPUT->header();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['userfile']['tmp_name'])) {
    $file = fopen($_FILES['userfile']['tmp_name'], 'r');
    while (($line = fgetcsv($file)) !== false) {
        list($email, $username, $department) = $line;

        $user = $DB->get_record('user', ['email' => $email]);
        if ($user) {
            // Check if another user already has this username (other than current user)
            $existinguser = $DB->get_record('user', ['username' => $username, 'mnethostid' => 1]);

            if ($existinguser && $existinguser->id != $user->id) {
                // Show a warning for duplicate username
                echo $OUTPUT->notification("Username '{$username}' already exists for another user. Skipping update for {$email}.", 'notifyproblem');
                continue;
            }

            $user->username = $username;
            $user->department = $department;
            $DB->update_record('user', $user);
            echo $OUTPUT->notification("Username '{$username}' successfully set for {$email}.", 'notifysuccess');
        }
    }
    fclose($file);
    echo $OUTPUT->notification(get_string('success', 'local_update_user_info'), 'notifysuccess');
}

?>

<form method="post" enctype="multipart/form-data">
    <label for="userfile"><?= get_string('uploadfile', 'local_update_user_info') ?> (CSV with email,username,department):</label><br><br>
    <input type="file" name="userfile" required><br><br>
    <button type="submit"><?= get_string('submit', 'local_update_user_info') ?></button>
</form>

<?php
echo $OUTPUT->footer();
