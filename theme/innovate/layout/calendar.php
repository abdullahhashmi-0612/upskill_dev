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
 * A drawer based layout for the Innovate theme.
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
    $topColumnClass = 'col-xs-12';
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


    /***************************************Calendar PAGE**************************************/
    //calendar
    'calendar_subtitle'=>get_config('theme_innovate', 'calendar_subtitle'),
    'calendar_title'=>get_config('theme_innovate', 'calendar_title'),
    'calendar_description'=>get_config('theme_innovate', 'calendar_description'),
    'calendar_img' => $this->page->theme->setting_file_url('calendar_img', 'calendar_img',true),

    /***************************************Calendar PAGE END**************************************/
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

echo $OUTPUT->render_from_template('theme_innovate/calendar', $templatecontext);
