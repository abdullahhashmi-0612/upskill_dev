<?php


defined('MOODLE_INTERNAL') || die();

// if (!($this->config)) {
//   if(!($this->content)){
//     $this->content = new \stdClass();
//   }
//     $this->content->text = '<h5 class="mb30">'.$this->title.'</h5>';
//     return $this->content->text;
// }

// print_object($this);
$elabBlockType = $this->instance->blockname;

$elabCollectionFullwidthTop =  array(
  "fonerep_about_1",
  "fonerep_about_2",
  "fonerep_accordion",
  "fonerep_action_panels",
  "fonerep_blog_recent_slider",
  "fonerep_boxes",
  "fonerep_event_list",
  "fonerep_event_list_2",
  "fonerep_faqs",
  "fonerep_features",
  "fonerep_form",
  "fonerep_gallery_video",
  "fonerep_parallax",
  "fonerep_parallax_apps",
  "fonerep_parallax_counters",
  "fonerep_parallax_features",
  "fonerep_parallax_testimonials",
  "fonerep_parallax_subscribe",
  "fonerep_parallax_subscribe_2",
  "fonerep_partners",
  "fonerep_parallax_white",
  "fonerep_pills",
  "fonerep_price_tables",
  "fonerep_price_tables_dark",
  "fonerep_services",
  "fonerep_services_dark",
  "fonerep_simple_counters",
  "fonerep_hero_1",
  "fonerep_hero_2",
  "fonerep_hero_3",
  "fonerep_hero_4",
  "fonerep_hero_5",
  "fonerep_hero_6",
  "fonerep_hero_7",
  "fonerep_slider_1",
  "fonerep_slider_1_v",
  "fonerep_slider_2",
  "fonerep_slider_3",
  "fonerep_slider_4",
  "fonerep_slider_5",
  "fonerep_slider_6",
  "fonerep_slider_7",
  "fonerep_slider_8",
  "fonerep_steps",
  "fonerep_steps_dark",
  "fonerep_subscribe",
  "fonerep_tablets",
  "fonerep_course_categories",
  "fonerep_course_categories_2",
  "fonerep_course_categories_3",
  "fonerep_course_categories_4",
  "fonerep_course_categories_5",
  "fonerep_course_grid",
  "fonerep_course_grid_2",
  "fonerep_course_grid_3",
  "fonerep_course_grid_4",
  "fonerep_course_grid_5",
  "fonerep_course_grid_6",
  "fonerep_course_grid_7",
  "fonerep_course_grid_8",
  "fonerep_featuredcourses",
  "fonerep_featured_posts",
  "fonerep_featured_video",
  "fonerep_featured_teacher",
  "fonerep_courses_slider",
  "fonerep_users_slider",
  "fonerep_users_slider_2",
  "fonerep_users_slider_2_dark",
  "fonerep_users_slider_round",
  "fonerep_tstmnls",
  "fonerep_tstmnls_2",
  "fonerep_tstmnls_3",
  "fonerep_tstmnls_4",
  "fonerep_tstmnls_5",
  "fonerep_tstmnls_6",
);

$elabCollectionAboveContent =  array(
  "fonerep_contact_form",
  "fonerep_course_overview",
  "fonerep_tabs",
);

$elabCollectionBelowContent =  array(
  "fonerep_course_rating",
  "fonerep_more_courses",
  "fonerep_course_instructor",
);

$elabCollection = array_merge($elabCollectionFullwidthTop, $elabCollectionAboveContent, $elabCollectionBelowContent);

if (empty($this->config)) {
  if(in_array($elabBlockType, $elabCollectionFullwidthTop)) {
    $this->instance->defaultregion = 'fullwidth-top';
    $this->instance->region = 'fullwidth-top';
    $DB->update_record('block_instances', $this->instance);
  }
  if(in_array($elabBlockType, $elabCollectionAboveContent)) {
    $this->instance->defaultregion = 'above-content';
    $this->instance->region = 'above-content';
    $DB->update_record('block_instances', $this->instance);
  }
  if(in_array($elabBlockType, $elabCollectionBelowContent)) {
    $this->instance->defaultregion = 'below-content';
    $this->instance->region = 'below-content';
    $DB->update_record('block_instances', $this->instance);
  }
  /* Begin Legacy */
  if(!in_array($elabBlockType, $elabCollection)) {
    if(!($this->content)){
       $this->content = new \stdClass();
    }
    $this->content->text = '<h5 class="mb30">'.$this->title.'</h5>';
    return $this->content->text;
  }
  /* End Legacy */
}
