<?php
/**
 * Settings for the myoverview_completed block
 *
 * @package    block_myoverview_completed
 * @copyright  2019 Tom Dickman <tomdickman@catalyst-au.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($ADMIN->fulltree) {
    require_once($CFG->dirroot . '/blocks/myoverview_completed/lib.php');

    // Presentation options heading.
    $settings->add(new admin_setting_heading('block_myoverview_completed/appearance',
            get_string('appearance', 'admin'),
            ''));

    // Display Course Categories on Dashboard course items (cards, lists, summary items).
//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaycategories',
//             get_string('displaycategories', 'block_myoverview_completed'),
//             get_string('displaycategories_help', 'block_myoverview_completed'),
//             1));

    // Enable / Disable available layouts.
    $choices = array(BLOCK_myoverview_completed_VIEW_CARD => get_string('card', 'block_myoverview_completed'));
        //     BLOCK_myoverview_completed_VIEW_LIST => get_string('list', 'block_myoverview_completed'),
        //     BLOCK_myoverview_completed_VIEW_SUMMARY => get_string('summary', 'block_myoverview_completed'));
    $settings->add(new admin_setting_configmulticheckbox(
            'block_myoverview_completed/layouts',
            get_string('layouts', 'block_myoverview_completed'),
            get_string('layouts_help', 'block_myoverview_completed'),
            $choices,
            $choices));
    unset ($choices);

    // Enable / Disable course filter items.
    $settings->add(new admin_setting_heading('block_myoverview_completed/availablegroupings',
            get_string('availablegroupings', 'block_myoverview_completed'),
            get_string('availablegroupings_desc', 'block_myoverview_completed')));

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupingallincludinghidden',
//             get_string('allincludinghidden', 'block_myoverview_completed'),
//             '',
//             0));

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupingall',
//             get_string('all', 'block_myoverview_completed'),
//             '',
//             1));

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupinginprogress',
//             get_string('inprogress', 'block_myoverview_completed'),
//             '',
//             1));
    // $val=false;
    // echo $check=get_config('theme_elaborate', 'course_certificate');
    
    

    $settings->add(new admin_setting_configcheckbox(
            'block_myoverview_completed/displaygroupingpast',
            get_string('past', 'block_myoverview_completed'),
            '',
            1));       
      

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupingfuture',
//             get_string('future', 'block_myoverview_completed'),
//             '',
//             1));

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupingcustomfield',
//             get_string('customfield', 'block_myoverview_completed'),
//             '',
//             0));

//     $choices = \core_customfield\api::get_fields_supporting_course_grouping();
//     if ($choices) {
//         $choices  = ['' => get_string('choosedots')] + $choices;
//         $settings->add(new admin_setting_configselect(
//                 'block_myoverview_completed/customfiltergrouping',
//                 get_string('customfiltergrouping', 'block_myoverview_completed'),
//                 '',
//                 '',
//                 $choices));
//     } else {
//         $settings->add(new admin_setting_configempty(
//                 'block_myoverview_completed/customfiltergrouping',
//                 get_string('customfiltergrouping', 'block_myoverview_completed'),
//                 get_string('customfiltergrouping_nofields', 'block_myoverview_completed')));
//     }
//     $settings->hide_if('block_myoverview_completed/customfiltergrouping', 'block_myoverview_completed/displaygroupingcustomfield');

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupingfavourites',
//             get_string('favourites', 'block_myoverview_completed'),
//             '',
//             1));

//     $settings->add(new admin_setting_configcheckbox(
//             'block_myoverview_completed/displaygroupinghidden',
//             get_string('hiddencourses', 'block_myoverview_completed'),
//             '',
//             1));
}
