<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * A drawer based layout for the innovate theme.
 *
 * @package   theme_innovate
 * @copyright 2021 Bas Brands
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
include($CFG->dirroot . '/theme/innovate/frp/frp_themehandler.php');


if (isloggedin()) {
    $navdraweropen = (get_user_preferences('drawer-open-nav', 'true') == 'true');
} else {
    $navdraweropen = false;
}
$extraclasses = [];
if ($navdraweropen) {
    $extraclasses[] = 'drawer-open-left';
}

// Add block button in editing mode.
$addblockbutton = $OUTPUT->addblockbutton();

user_preference_allow_ajax_update('drawer-open-nav', PARAM_ALPHA);
user_preference_allow_ajax_update('drawer-open-index', PARAM_BOOL);
user_preference_allow_ajax_update('drawer-open-block', PARAM_BOOL);

if (isloggedin()) {
    $courseindexopen = (get_user_preferences('drawer-open-index', true) == true);
    $blockdraweropen = (get_user_preferences('drawer-open-block') == true);
} else {
    $courseindexopen = false;
    $blockdraweropen = false;
}

if (defined('BEHAT_SITE_RUNNING')) {
    $blockdraweropen = true;
}

$extraclasses = ['uses-drawers'];
if ($courseindexopen) {
    $extraclasses[] = 'drawer-open-index';
}

$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
if (!$hasblocks) {
    $blockdraweropen = false;
}
$courseindex = core_course_drawer();
if (!$courseindex) {
    $courseindexopen = false;
}

$bodyattributes = $OUTPUT->body_attributes($extraclasses);
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();

$secondarynavigation = false;
$overflow = '';
if ($PAGE->has_secondary_navigation()) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $secondarynavigation = $moremenu->export_for_template($OUTPUT);
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        $overflow = $overflowdata->export_for_template($OUTPUT);
    }
}

$primary = new core\navigation\output\primary($PAGE);
$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
// If the settings menu will be included in the header then don't add it here.
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);
$uid = $USER->id;
if($uid > 1)
{
    $true = 'yes';
}
else
{
    $false='no';
}

$NOC = get_config('theme_innovate', 'number_of_courses');
if($NOC < 2) {
    $topColumnClass = 'col-md-12';
    $col_class = 'col-md-6 offset-md-3 col-xl-4 offset-xl-4';
    $oneCourse = 1;
} else if($NOC == 2) {
    $topColumnClass = 'col-sm-8 offset-sm-2 col-md-12 offset-md-0 col-lg-10 offset-lg-1 col-xl-8 offset-xl-2';
    $col_class = 'col-md-6';
    $oneCourse = 1;
    $twoCourse = 2;
} else if($NOC == 3) {
    $topColumnClass = 'col-sm-8 offset-sm-2 col-md-12 offset-md-0 col-xl-10 offset-xl-1';
    $col_class = 'col-md-6 col-lg-4';
    $oneCourse = 1;
    $twoCourse = 2;
    $threeCourse = 3;
} else  {
    $topColumnClass = 'col-12';
    $col_class = 'col-md-6 col-lg-4 col-xl-3';
    $oneCourse = 1;
    $twoCourse = 2;
    $threeCourse = 3;
    $fourCourse = 4;
}



$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'output' => $OUTPUT,
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'bodyattributes' => $bodyattributes,
    'courseindexopen' => $courseindexopen,
    'blockdraweropen' => $blockdraweropen,
    'courseindex' => $courseindex,
    'primarymoremenu' => $primarymenu['moremenu'],
    'secondarymoremenu' => $secondarynavigation ?: false,
    'mobileprimarynav' => $primarymenu['mobileprimarynav'],
    'usermenu' => $primarymenu['user'],
    'langmenu' => $primarymenu['lang'],
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton,

    'favicon' => $this->page->theme->setting_file_url('favicon', 'favicon',true),
    'logo_footer' => $this->page->theme->setting_file_url('logo_footer', 'logo_footer',true),
    'logo_main' => $this->page->theme->setting_file_url('logo_main', 'logo_main',true),
    'logo_mobile' => $this->page->theme->setting_file_url('logo_mobile', 'logo_mobile',true),
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),


    /***************************************HOME PAGE**************************************/
    
    ////////////////////////////////////HERO SECTION/////////////////////////////////////
    'home_subtitle'=>get_config('theme_innovate', 'home_subtitle'),
    'home_title'=>get_config('theme_innovate', 'home_title'),
    'home_description'=>get_config('theme_innovate', 'home_description'),
    'home_main_image' => $this->page->theme->setting_file_url('home_main_image', 'home_main_image',true),
    
    /////////////////////////////////////////BOXES/////////////////////////////////////////
    'boxes_title'=>get_config('theme_innovate', 'boxes_title'),
    'boxes_description'=>get_config('theme_innovate', 'boxes_description'),


    

    

    //box titles
    'box_title1'=>get_config('theme_innovate', 'box_title1'),
    'box_title2'=>get_config('theme_innovate', 'box_title2'),
    'box_title3'=>get_config('theme_innovate', 'box_title3'),
    'box_title4'=>get_config('theme_innovate', 'box_title4'),

    //box descriptions
    'box_description1'=>get_config('theme_innovate', 'box_description1'),
    'box_description2'=>get_config('theme_innovate', 'box_description2'),
    'box_description3'=>get_config('theme_innovate', 'box_description3'),
    'box_description4'=>get_config('theme_innovate', 'box_description4'),

    //box links
    'box_link1'=>get_config('theme_innovate', 'box_link1'),
    'box_link2'=>get_config('theme_innovate', 'box_link2'),
    'box_link3'=>get_config('theme_innovate', 'box_link3'),
    'box_link4'=>get_config('theme_innovate', 'box_link4'),

    //box link targets
    'box_link_target1'=>get_config('theme_innovate', 'box_link_target1'),
    'box_link_target2'=>get_config('theme_innovate', 'box_link_target2'),
    'box_link_target3'=>get_config('theme_innovate', 'box_link_target3'),
    'box_link_target4'=>get_config('theme_innovate', 'box_link_target4'),

    //box icons
    'box_icon1'=>get_config('theme_innovate', 'box_icon1'),
    'box_icon2'=>get_config('theme_innovate', 'box_icon2'),
    'box_icon3'=>get_config('theme_innovate', 'box_icon3'),
    'box_icon4'=>get_config('theme_innovate', 'box_icon4'),
    
    ///////////////////////////////////Courses Section//////////////////////////////////
    'courses_title'=>get_config('theme_innovate', 'courses_title'), 
    'courses_description'=>get_config('theme_innovate', 'courses_description'), 
    'number_of_courses'=> $test,
    
    //classes
    'topColumnClass' => $topColumnClass,
    'col_class' => $col_class,
    //course variables
    'oneCourse'=> $oneCourse,
    'twoCourse'=> $twoCourse,
    'threeCourse'=> $threeCourse,
    'fourCourse'=> $fourCourse,
    
    //course titles
    'course_title1'=>get_config('theme_innovate', 'course_title1'), 
    'course_title2'=>get_config('theme_innovate', 'course_title2'), 
    'course_title3'=>get_config('theme_innovate', 'course_title3'), 
    'course_title4'=>get_config('theme_innovate', 'course_title4'), 

    //course descriptions
    'course_description1'=>get_config('theme_innovate', 'course_description1'), 
    'course_description2'=>get_config('theme_innovate', 'course_description2'), 
    'course_description3'=>get_config('theme_innovate', 'course_description3'), 
    'course_description4'=>get_config('theme_innovate', 'course_description4'), 

    //course links
    'course_link1'=>get_config('theme_innovate', 'course_link1'), 
    'course_link2'=>get_config('theme_innovate', 'course_link2'), 
    'course_link3'=>get_config('theme_innovate', 'course_link3'), 
    'course_link4'=>get_config('theme_innovate', 'course_link4'), 
    
    //course images
    'course_image1'=>$this->page->theme->setting_file_url('course_image1', 'course_image1',true), 
    'course_image2'=>$this->page->theme->setting_file_url('course_image2', 'course_image2',true), 
    'course_image3'=>$this->page->theme->setting_file_url('course_image3', 'course_image3',true), 
    'course_image4'=>$this->page->theme->setting_file_url('course_image4', 'course_image4',true), 
    

    
    
    
    ///////////////////////////////////Call to Action Section//////////////////////////////////
    
    'call_to_action_title'=>get_config('theme_innovate', 'call_to_action_title'), 
    'call_to_action_description'=>get_config('theme_innovate', 'call_to_action_description'), 
    'call_to_action_image'=>$this->page->theme->setting_file_url('call_to_action_image', 'call_to_action_image',true), 


    ///user id check variables
    'userid' => $true,
    'noid' => $false,


 /***************************************HOME PAGE END**************************************/
    //copyright
    'copyright'=>get_config('theme_innovate', 'copyright'),

    //footer columns
    'footer_col_1_title'=>get_config('theme_innovate', 'footer_col_1_title'),
    'footer_col_1_body'=>get_config('theme_innovate', 'footer_col_1_body'),
    'footer_col_2_title'=>get_config('theme_innovate', 'footer_col_2_title'),
    'footer_col_2_body'=>get_config('theme_innovate', 'footer_col_2_body'),
    'footer_col_3_title'=>get_config('theme_innovate', 'footer_col_3_title'),
    'footer_col_3_body'=>get_config('theme_innovate', 'footer_col_3_body'),
    'footer_col_4_title'=>get_config('theme_innovate', 'footer_col_4_title'),
    'footer_col_4_body'=>get_config('theme_innovate', 'footer_col_4_body'),
    'footer_col_5_title'=>get_config('theme_innovate', 'footer_col_5_title'),
    'footer_col_5_body'=>get_config('theme_innovate', 'footer_col_5_body'),


    'footer_column_1' => $footer_column_1,
    'footer_column_2' => $footer_column_2,
    'footer_column_3' => $footer_column_3,
    'footer_column_4' => $footer_column_4,
    'footer_column_5' => $footer_column_5,
    'footer_column_6' => $footer_column_6,
    'footer_col_1_class' => $footer_col_1_class,
    'footer_col_2_class' => $footer_col_2_class,
    'footer_col_3_class' => $footer_col_3_class,
    'footer_col_4_class' => $footer_col_4_class,
    'footer_col_5_class' => $footer_col_5_class,
    
    //social icons
    'frp_facebook_url' => get_config('theme_innovate', 'frp_facebook_url'),
    'frp_twitter_url' => get_config('theme_innovate', 'frp_twitter_url'), 
    'frp_instagram_url' => get_config('theme_innovate', 'frp_instagram_url'), 
    'frp_pinterest_url' => get_config('theme_innovate', 'frp_pinterest_url'), 
    'frp_dribbble_url' => get_config('theme_innovate', 'frp_dribbble_url'), 
    'frp_google_url' => get_config('theme_innovate', 'frp_google_url'), 
    'frp_youtube_url' => get_config('theme_innovate', 'frp_youtube_url'), 
    'frp_vk_url' => get_config('theme_innovate', 'frp_vk_url'), 
    'frp_500px_url' => get_config('theme_innovate', 'frp_500px_url'), 
    'frp_behance_url' => get_config('theme_innovate', 'frp_behance_url'), 
    'frp_digg_url' => get_config('theme_innovate', 'frp_digg_url'), 
    'frp_flickr_url' => get_config('theme_innovate', 'frp_flickr_url'), 
    'frp_foursquare_url' => get_config('theme_innovate', 'frp_foursquare_url'), 
    'frp_linkedin_url' => get_config('theme_innovate', 'frp_linkedin_url'), 
    'frp_medium_url' => get_config('theme_innovate', 'frp_medium_url'), 
    'frp_meetup_url' => get_config('theme_innovate', 'frp_meetup_url'), 
    'frp_snapchat_url' => get_config('theme_innovate', 'frp_snapchat_url'), 
    'frp_tumblr_url' => get_config('theme_innovate', 'frp_tumblr_url'), 
    'frp_vimeo_url' => get_config('theme_innovate', 'frp_vimeo_url'), 
    'frp_wechat_url' => get_config('theme_innovate', 'frp_wechat_url'), 
    'frp_whatsapp_url' => get_config('theme_innovate', 'frp_whatsapp_url'), 
    'frp_wordpress_url' => get_config('theme_innovate', 'frp_wordpress_url'), 
    'frp_weibo_url' => get_config('theme_innovate', 'frp_weibo_url'), 
    'frp_telegram_url' => get_config('theme_innovate', 'frp_telegram_url'), 
    'frp_moodle_url' => get_config('theme_innovate', 'frp_moodle_url'), 
    'frp_amazon_url' => get_config('theme_innovate', 'frp_amazon_url'), 
    'frp_slideshare_url' => get_config('theme_innovate', 'frp_slideshare_url'), 
    'frp_soundcloud_url' => get_config('theme_innovate', 'frp_soundcloud_url'), 
    'frp_leanpub_url' => get_config('theme_innovate', 'frp_leanpub_url'), 
    'frp_xing_url' => get_config('theme_innovate', 'frp_xing_url'), 
    'frp_bitcoin_url' => get_config('theme_innovate', 'frp_bitcoin_url'), 
    'frp_twitch_url' => get_config('theme_innovate', 'frp_twitch_url'), 
    'frp_github_url' => get_config('theme_innovate', 'frp_github_url'), 
    'frp_gitlab_url' => get_config('theme_innovate', 'frp_gitlab_url'), 
    'frp_forumbee_url' => get_config('theme_innovate', 'frp_forumbee_url'), 
    'frp_trello_url' => get_config('theme_innovate', 'frp_trello_url'), 
    'frp_weixin_url' => get_config('theme_innovate', 'frp_weixin_url'), 
    'frp_slack_url' => get_config('theme_innovate', 'frp_slack_url'), 

    
   
];

echo $OUTPUT->render_from_template('theme_innovate/homepage', $templatecontext);
