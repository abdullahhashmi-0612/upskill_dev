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

/********************************************************************************************************/
$courseId = intval($_GET['id']);
if ($DB->record_exists('course', array('id' => $courseId))) {
        
        $elabCourse = new \stdClass();
        
        $courseContext = context_course::instance($courseId);
  
        $courseRecord = $DB->get_record('course', array('id' => $courseId));
        $courseElement = new core_course_list_element($courseRecord);
  
        
        $courseId = $courseRecord->id;
        $courseShortName = $courseRecord->shortname;
        $courseFullName = $courseRecord->fullname;
        $testSummary = $courseRecord->summary;
        
        $courseFormat = $courseRecord->format;
        $courseAnnouncements = $courseRecord->newsitems;
        $courseIdNumber = $courseRecord->idnumber;
        $courseStartDate = $courseRecord->startdate;
        $courseEndDate = $courseRecord->enddate;
        $courseVisible = $courseRecord->visible;
        $courseCreated = $courseRecord->timecreated;
        $courseUpdated = $courseRecord->timemodified;
        $courseRequested = $courseRecord->requested;
        $courseEnrolmentCount = count_enrolled_users($courseContext);
        // $elabCourseActivities = get_array_of_activities($courseId);
        $modinfo = get_fast_modinfo($courseId);
        $elabCourseActivities = $modinfo->get_cms();
        $elabCountActivities = count($elabCourseActivities);
        
        $categoryId = $courseRecord->category;
  
        try {
          $courseCategory = core_course_category::get($categoryId);
          $categoryName = $courseCategory->get_formatted_name();
          $categoryUrl = $CFG->wwwroot . '/course/index.php?categoryid='.$categoryId;
        } catch (Exception $e) {
          $courseCategory = "";
          $categoryName = "";
          $categoryUrl = "";
        }
  
        
        $enrolmentLink = $CFG->wwwroot . '/enrol/index.php?id=' . $courseId;
        $courseUrl = new moodle_url('/course/view.php', array('id' => $courseId));
        
        $enrolInstances = enrol_get_instances($courseId, true);
        $elabEnrolmentCosts = array();
        $elabArrayOfCosts = array();
  
        $elabCourseHasCost = 0;
        $elabCourseHasMonetaryValue = 1;
        if (!empty($elabEnrolmentCosts)) {
          $elabCourseHasCost = 1;
          $elabCourseHasMonetaryValue = 2;
        }
  
        
        $coursePriceFormat0 = $coursePriceFormat1 = $coursePriceFormat2 = $coursePriceFormat3 = $coursePriceFormat4 = $coursePriceFormat5 = $coursePriceFormat6 = $coursePriceFormat7 = $coursePriceFormat8 = $coursePriceFormat9 = $coursePriceFormat10 = $coursePriceFormat11 = $coursePriceFormat12 = $coursePriceFormat13 = '';
        $i = 0;
        foreach ($elabEnrolmentCosts as $key => $cost) {
          $i++;
          if(!empty($SESSION->lang)){
  
            // $theLocale = $SESSION->lang;
            $theLocale = 'en';
          } elseif (!empty($USER->lang)){
            // $theLocale = $USER->lang;
            $theLocale = 'en';
          } elseif (!empty($CFG->lang)){
            // $theLocale = $CFG->lang;
            $theLocale = 'en';
          } else {
            $theLocale = 'en';
          }
          $theLocale = 'en';
          $theCurrency = !empty($cost->currency) ? $cost->currency : get_string('currency', 'theme_innovate');
  
          if (class_exists('NumberFormatter')) {
            $formatMagic = new NumberFormatter($theLocale."@currency=$theCurrency", NumberFormatter::CURRENCY);
            $elabExtendedCurrencySymbol = $formatMagic->getSymbol(NumberFormatter::CURRENCY_SYMBOL);
           
            $formatter = new NumberFormatter($theLocale, NumberFormatter::CURRENCY);
            $formatter->setPattern('¤');
            $formatter->setAttribute(NumberFormatter::MAX_SIGNIFICANT_DIGITS, 0);
            $formattedPrice = $formatter->formatCurrency(0, $theCurrency);
            $zero = $formatter->getSymbol(NumberFormatter::ZERO_DIGIT_SYMBOL);
            $elabCurrencySymbol = str_replace($zero, '', $formattedPrice);
           
            $elabEnrolmentCosts[$key]->extendedCurrencySymbol = $elabExtendedCurrencySymbol;
    
            $elabEnrolmentCosts[$key]->currencySymbol = $elabExtendedCurrencySymbol;
  
          } else {
            $elabEnrolmentCosts[$key]->extendedCurrencySymbol = $theCurrency;
            $elabEnrolmentCosts[$key]->currencySymbol = get_string('currency_symbol', 'theme_innovate');
          }
  
  
        }
  
  
          $elabCourseContacts = array();
          if ($courseElement->has_course_contacts()) {
              foreach ($courseElement->get_course_contacts() as $key => $courseContact) {
                $elabCourseContacts[$key] = new \stdClass();
                $elabCourseContacts[$key]->userId = $courseContact['user']->id;
                $elabCourseContacts[$key]->username = $courseContact['user']->username;
                $elabCourseContacts[$key]->name = $courseContact['user']->firstname . ' ' . $courseContact['user']->lastname;
                $elabCourseContacts[$key]->role = $courseContact['role']->displayname;
                $elabCourseContacts[$key]->profileUrl = new moodle_url('/user/view.php', array('id' => $courseContact['user']->id, 'course' => SITEID));
              }
          }
  
  
        
        foreach ($courseElement->get_course_overviewfiles() as $file) {
            $isimage = $file->is_valid_image();
            $url = file_encode_url("{$CFG->wwwroot}/pluginfile.php",
                    '/'. $file->get_contextid(). '/'. $file->get_component(). '/'.
                    $file->get_filearea(). $file->get_filepath(). $file->get_filename(), !$isimage);
            if ($isimage) {
                $contentimages = $url;
            } else {
                // $image = $this->output->pix_icon(file_file_icon($file, 24), $file->get_filename(), 'moodle');
                // $filename = html_writer::tag('span', $image, array('class' => 'fp-icon')).
                        // html_writer::tag('span', $file->get_filename(), array('class' => 'fp-filename'));
                // $contentfiles .= html_writer::tag('span',
                        // html_writer::link($url, $filename),
                        // array('class' => 'coursefile fp-filename-icon'));
                // $contentfiles = $CFG->wwwroot . '/theme/innovate/images/blank.jpg';
            }
        }
  
        $elabCourseSections = [];
        foreach($elabCourseActivities as $elabSection){
          if(empty($elabSection->deletioninprogress)){
            if(!isset($elabCourseSections[$elabSection->sectionid]['name'])){
              if(course_format_uses_sections($courseFormat)){
                $elabCourseSections[$elabSection->sectionid]['name'] = get_section_name($courseId, $elabSection);
              } else {
                $elabCourseSections[$elabSection->sectionid]['name'] = $courseFullName;
              }
            }
            $elabCourseSections[$elabSection->sectionid][] = $elabSection;
          }
        }
        $elabCountSections = count($elabCourseSections);
  
        /* Map data */
        $elabCourse->courseId = $courseId;
        $elabCourse->enrolments = $courseEnrolmentCount;
        $elabCourse->categoryId = $categoryId;
        $elabCourse->categoryName = $categoryName;
        $elabCourse->categoryUrl = $categoryUrl;
        $elabCourse->shortName = $courseShortName;
        $elabCourse->fullName = format_text($courseFullName, FORMAT_HTML, array('filter' => true));
        $elabCourse->summary = format_text($courseSummary, FORMAT_HTML, array('filter' => true));
        $elabCourse->imageUrl = $contentimages;
        $elabCourse->format = $courseFormat;
        $elabCourse->announcements = $courseAnnouncements;
        $elabCourse->numberOfSections = $elabCountSections;
        $elabCourse->sections = $elabCourseSections;
        $elabCourse->numberOfActivities = $elabCountActivities;
        $elabCourse->activities = $elabCourseActivities;
        $elabCourse->startDate = userdate($courseStartDate, get_string('strftimedatefullshort', 'langconfig'));
        $elabCourse->endDate = userdate($courseEndDate, get_string('strftimedatefullshort', 'langconfig'));
        $elabCourse->visible = $courseVisible;
        $elabCourse->created = userdate($courseCreated, get_string('strftimedatefullshort', 'langconfig'));
        $elabCourse->updated = userdate($courseUpdated, get_string('strftimedatefullshort', 'langconfig'));
        $elabCourse->requested = $courseRequested;
        $elabCourse->enrolmentLink = $enrolmentLink;
        $elabCourse->url = $courseUrl;
        $elabCourse->teachers = $elabCourseContacts;
        $elabCourse->hasPrice = $elabCourseHasCost;
        $elabCourse->hasMonetaryValue = $elabCourseHasMonetaryValue;
        $elabCourse->price = $elabCoursePriceDisplay;
        $elabCourse->priceMethods = $elabEnrolmentCosts;
        $elabCourse->priceFormats = $elabCoursePrice;
        $elabCourse->overallRating = $elabProcessRatingCountFunction;
        $elabCourse->numberOfRatings = $elabProcessRatingCountTotalFunction;
  
       
}
/********************************************************************************************************/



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


    /*************************************** Course PAGE **************************************/
    'courseId' => $courseId,
    'courseEnrolmentCount' => $courseEnrolmentCount,
    'categoryId' => $categoryId,
    'categoryName' => $categoryName,
    'categoryUrl' => $categoryUrl,
    'courseShortName' => $courseShortName,
    'courseFullName' => $courseFullName,
    'courseSummary' => $testSummary,
    'contentimages' => $contentimages,
    // 'urlcert' => $urlcert,
    

    /*************************************** Course PAGE END **************************************/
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
echo $courseSummary;
echo $OUTPUT->render_from_template('theme_innovate/course', $templatecontext);
