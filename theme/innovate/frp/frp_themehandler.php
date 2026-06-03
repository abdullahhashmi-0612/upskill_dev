<?php


defined('MOODLE_INTERNAL') || die();
global $USER, $CFG, $SESSION, $OUTPUT, $COURSE, $DB;
require_once($CFG->libdir . '/behat/lib.php');


// footer column conditions
// Footer col classes & visibility
$footer_column_count = 0;
$footer_column_1 = false;
$footer_column_2 = false;
$footer_column_3 = false;
$footer_column_4 = false;
$footer_column_5 = false;
if(get_config('theme_innovate', 'footer_col_1_title') || get_config('theme_innovate', 'footer_col_1_body')){
  $footer_column_count++;
  $footer_column_1 = true;
}
if(get_config('theme_innovate', 'footer_col_2_title') || get_config('theme_innovate', 'footer_col_2_body')){
  $footer_column_count++;
  $footer_column_2 = true;
}
if(get_config('theme_innovate', 'footer_col_3_title') || get_config('theme_innovate', 'footer_col_3_body')){
  $footer_column_count++;
  $footer_column_3 = true;
}
if(get_config('theme_innovate', 'footer_col_4_title') || get_config('theme_innovate', 'footer_col_4_body')){
  $footer_column_count++;
  $footer_column_4 = true;
}
if(get_config('theme_innovate', 'footer_col_5_title') || get_config('theme_innovate', 'footer_col_5_body')){
  $footer_column_count++;
  $footer_column_5 = true;
}
if($footer_column_count == 4) {
  $footer_col_1_class = "col-sm-12 col-md-6 col-md-3 col-lg-4";
  $footer_col_2_class = "col-sm-12 col-md-6 col-md-2 col-lg-2";
  $footer_col_3_class = "col-sm-12 col-md-6 col-md-2 col-lg-2";
  $footer_col_4_class = "col-sm-12 col-md-6 col-md-4 col-lg-4";
  $footer_col_5_class = "col-sm-12 col-md-6 col-md-3 col-lg-3";
} elseif($footer_column_count == 3) {
  $footer_col_1_class = "col-sm-12 col-md-6 col-md-4 col-lg-4";
  $footer_col_2_class = "col-sm-12 col-md-6 col-md-4 col-lg-2";
  $footer_col_3_class = "col-sm-12 col-md-6 col-md-4 col-lg-2";
  $footer_col_4_class = "col-sm-12 col-md-6 col-md-4 col-lg-4";
  $footer_col_5_class = "col-sm-12 col-md-6 col-md-4 col-lg-4";
} elseif($footer_column_count == 2) {
  $footer_col_1_class = "col-sm-12 col-md-6 col-md-6 col-lg-6";
  $footer_col_2_class = "col-sm-12 col-md-6 col-md-6 col-lg-6";
  $footer_col_3_class = "col-sm-12 col-md-6 col-md-6 col-lg-6";
  $footer_col_4_class = "col-sm-12 col-md-6 col-md-6 col-lg-6";
  $footer_col_5_class = "col-sm-12 col-md-6 col-md-6 col-lg-6";
} elseif($footer_column_count == 1) {
  $footer_col_1_class = "col-sm-12 col-md-6 col-lg-6 text-center";
  $footer_col_2_class = "col-sm-12 col-md-6 col-lg-6 text-center";
  $footer_col_3_class = "";
  $footer_col_4_class = "";
  $footer_col_5_class = "";
} else {
  $footer_col_1_class = "col-sm-6 col-md-6 col-md-3 col-lg-12";
  $footer_col_2_class = "col-sm-6 col-md-6 col-md-3 col-lg-2";
  $footer_col_3_class = "col-sm-6 col-md-6 col-md-3 col-lg-2";
  $footer_col_4_class = "col-sm-6 col-md-6 col-md-3 col-lg-4";
  $footer_col_5_class = "col-sm-6 col-md-6 col-md-3 col-lg-2";
}




$blockshtml = $OUTPUT->blocks('side-pre');
$leftblocks = $OUTPUT->blocks('left');
/* Deprecate these variables soon; copied & renamed immediately below */
$hasblocks = strpos($blockshtml, 'data-block=') !== false;
$hasleftblocks = strpos($leftblocks, 'data-block=') !== false;
/* End: Deprecate these variables soon; copied & renamed immediately below */
$sidebar_left = strpos($leftblocks, 'data-block=') !== false;
$sidebar_right = strpos($blockshtml, 'data-block=') !== false;

$regionmainsettingsmenu = $OUTPUT->region_main_settings_menu();
$hassideblocks = ($hasblocks || $hasleftblocks);
$sidebar_single = (($hasblocks && !$hasleftblocks) || (!$hasblocks && $hasleftblocks));
$sidebar_single_left = (!$hasblocks && $hasleftblocks);
$sidebar_single_right = ($hasblocks && !$hasleftblocks);
$sidebar_double = ($hasblocks && $hasleftblocks);
$sidebar_none = (!$hasblocks && !$hasleftblocks);



$blocks_user_notifications = $OUTPUT->blocks('user-notif');
$blocks_user_messages = $OUTPUT->blocks('user-messages');
$blocks_fullwidth_top = $OUTPUT->blocks('fullwidth-top');
$blocks_fullwidth_bottom = $OUTPUT->blocks('fullwidth-bottom');
$blocks_above_content = $OUTPUT->blocks('above-content');
$blocks_below_content = $OUTPUT->blocks('below-content');
$loginblocks = $OUTPUT->blocks('login');
$searchblocks = $OUTPUT->blocks('search');
