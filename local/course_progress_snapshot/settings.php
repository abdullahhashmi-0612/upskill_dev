<?php
// defined('MOODLE_INTERNAL') || die();

// if ($hassiteconfig) {
//     $settings = new admin_settingpage('local_course_progress_snapshot', get_string('pluginname', 'local_course_progress_snapshot'));

//     $settings->add(new admin_setting_configcheckbox(
//         'local_course_progress_snapshot/enable',
//         get_string('enable', 'local_course_progress_snapshot'),
//         '',
//         1
//     ));

//     $settings->add(new admin_setting_configselect(
//         'local_course_progress_snapshot/frequency',
//         get_string('frequency', 'local_course_progress_snapshot'),
//         '',
//         'weekly',
//         ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly']
//     ));

//     // NEW: Course selector
//     // $courses = core_course_category::get_all_courses();
//     $courses = $DB->get_records('course', ['visible' => 1]);
//     $courseoptions = [];
//     foreach ($courses as $course) {
//         if ($course->id != SITEID) {
//             $courseoptions[$course->id] = format_string($course->fullname);
//         }
//     }

//     $settings->add(new admin_setting_configselect(
//         'local_course_progress_snapshot/targetcourse',
//         get_string('targetcourse', 'local_course_progress_snapshot'),
//         'Select the course for testing progress snapshots.',
//         0,
//         $courseoptions
//     ));

//     $ADMIN->add('localplugins', new admin_externalpage('courseprogresssnapshot_send',
//         get_string('pluginname', 'local_course_progress_snapshot'),
//         new moodle_url('/local/course_progress_snapshot/send.php')
//     ));

//     $ADMIN->add('localplugins', $settings);
// }


defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
     // Create a new category node (parent) in the admin tree.
    $ADMIN->add('localplugins', new admin_category(
        'local_course_progress_snapshot_category',
        get_string('pluginname', 'local_course_progress_snapshot')
    ));

    // Add the settings page under the category.
    $settings = new admin_settingpage(
        'local_course_progress_snapshot',
        get_string('settings', 'local_course_progress_snapshot')
    );

    $settings->add(new admin_setting_configcheckbox(
        'local_course_progress_snapshot/enable',
        get_string('enableplugin', 'local_course_progress_snapshot'),
        '',
        0
    ));

    $settings->add(new admin_setting_configselect(
        'local_course_progress_snapshot/frequency',
        get_string('emailfrequency', 'local_course_progress_snapshot'),
        '',
        'weekly',
        [
            'daily' => get_string('daily', 'local_course_progress_snapshot'),
            'weekly' => get_string('weekly', 'local_course_progress_snapshot'),
            'biweekly' => get_string('biweekly', 'local_course_progress_snapshot'),
            'monthly' => get_string('monthly', 'local_course_progress_snapshot'),
        ]
    ));

    // Add the settings page to the new category node.
    $ADMIN->add('local_course_progress_snapshot_category', $settings);

    // Add the send.php page as another item under the same category.
    $ADMIN->add('local_course_progress_snapshot_category', new admin_externalpage(
        'courseprogresssnapshot_send',
        get_string('sendemail', 'local_course_progress_snapshot'),
        new moodle_url('/local/course_progress_snapshot/send.php')
    ));
}

