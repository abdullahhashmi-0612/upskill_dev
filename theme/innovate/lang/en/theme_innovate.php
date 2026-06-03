<?php
// Every file should have GPL and copyright in the header - we skip it in tutorials but you should not skip it for real.

// This line protects the file from being accessed by a URL directly.                                                               
defined('MOODLE_INTERNAL') || die();                                                                                                
                                                                                                                                    
// A description shown in the admin theme selector.                                                                                 
$string['choosereadme'] = 'Welcome to Innovate! <br> You can learn more by going to our <strong><a href=“https://elearney.info/innovate”> Website </a></strong><br><br>You can read our <strong><a href=“https://elearney.info/innovate/documentation”>Documentation</a></strong> or sent us an email at <strong><a href=“mailto:hello@elearney.info”> hello@elearney.info</a> </strong>';
// The name of our plugin.                                                                                                          
$string['pluginname'] = 'innovate';                                                                                                    
// We need to include a lang string for each block region.                                                                          
$string['region-side-pre'] = 'Right';
$string['login'] = 'Login/Register';
// The name of the second tab in the theme settings.                                                                                
$string['advancedsettings'] = 'Advanced settings';                                                                                  
// The primary colour setting.                                                                                                        
$string['primarycolor'] = 'Primary color';                                                                                             
// The brand colour setting description.                                                                                            
$string['primarycolor_desc'] = 'The Primary color.';     
// The brand colour setting.                                                                                                        
$string['brandcolor'] = 'Brand color';                                                                                             
// The brand colour setting description.                                                                                            
$string['brandcolor_desc'] = 'The Brand color.';     
// Name of the settings pages.                                                                                                      
$string['configtitle'] = 'innovate settings';                                                                                          
// Name of the first settings tab.                                                                                                  
$string['generalsettings'] = 'General settings';                                                                                    
                                                                                                
// Preset files setting.                                                                                                            
$string['presetfiles'] = 'Additional theme preset files';                                                                           
// Preset files help text.                                                                                                          
$string['presetfiles_desc'] = 'Preset files can be used to dramatically alter the appearance of the theme. See <a href=https://docs.moodle.org/dev/Boost_Presets>Boost presets</a> for information on creating and sharing your own preset files, and see the <a href=http://moodle.net/boost>Presets repository</a> for presets that others have shared.';
// Preset setting.                                                                                                                  
$string['preset'] = 'Theme preset';                                                                                                 
// Preset help text.                                                                                                                
$string['preset_desc'] = 'Pick a preset to broadly change the look of the theme.';                                                  
// Raw SCSS setting.                                                                                                                
$string['rawscss'] = 'Raw SCSS';                                                                                                    
// Raw SCSS setting help text.                                                                                                      
$string['rawscss_desc'] = 'Use this field to provide SCSS or CSS code which will be injected at the end of the style sheet.';       
// Raw initial SCSS setting.                                                                                                        
$string['rawscsspre'] = 'Raw initial SCSS';                                                                                         
// Raw initial SCSS setting help text.                                                                                              
$string['rawscsspre_desc'] = 'In this field you can provide initialising SCSS code, it will be injected before everything else. Most of the time you will use this setting to define variables.';

//Settings page custom items
$string['back_to_top'] = 'Back to Top';
$string['back_to_top_desc'] = 'Show or hide the back-to-top button on the frontend.';
$string['favicon'] = 'Favicon';
$string['favicon_desc'] = 'The favicon for the website. Recommended size is 16 x 16px.';

$string['logo_main'] = 'Main Logo';
$string['logo_main_desc'] = 'Main Logo for the website.';
$string['logo_dark'] = 'Dark Logo';
$string['logo_dark_desc'] = 'Dark Logo for the website.';
$string['logo_large'] = 'Large Logo';
$string['logo_large_desc'] = 'Large Logo for the website.';

$string['logo_mobile'] = 'Mobile Logo';
$string['logo_mobile_desc'] = 'Mobile Logo for the website.';

$string['logo_footer'] = 'Footer Logo';
$string['logo_footer_desc'] = 'Footer Logo for the website.';
$string['view'] = 'View';
$string['preview_course'] = 'View';

$string['brandcolor'] = 'Brand Color';


/////////////////////////////////Home Page strings//////////////////////////////////////
//hero section
$string['home_subtitle'] = 'Hero Section Subtitle';
$string['home_title'] = 'Hero Section Title';
$string['home_description'] = 'Hero Section Description';
$string['home_main_image'] = 'Hero Section Image';

//boxes section
$string['boxes_title'] = 'Boxes Section Title';
$string['boxes_description'] = 'Boxes Section Description';

$string['box_title'] = 'Box Title ';
$string['box_description'] = 'Box Description ';
$string['box_link'] = 'Box Link ';
$string['box_link_target'] = 'Box Link Target ';
$string['box_icon'] = 'Box Icon ';

//Featured Courses section 
$string['courses_title'] = 'Courses Title';
$string['courses_description'] = 'Courses Description';
$string['number_of_courses'] = 'Number of Courses';

$string['course_title'] = 'Course Name ';
$string['course_description'] = 'Course Description ';
$string['course_link'] = 'Course Link ';
$string['course_image'] = 'Course Image ';

//Call to Action Section
$string['call_to_action_title'] = 'Call to Action Title';
$string['call_to_action_description'] = 'Call to Action Description';
$string['call_to_action_image'] = 'Call to Action Image';

/////////////////////////////////Home Page END//////////////////////////////////////
//calendar strings
$string['calendar_subtitle'] = 'Calendar Subtitle';
$string['calendar_title'] = 'Calendar Title';
$string['calendar_description'] = 'Calendar Description';
$string['calendar_img'] = 'Calendar Image';

//setting header
$string['emailaddress'] = 'Email Address';
$string['phone'] = 'Phone Number';

//setting footer
$string['copyright'] = 'Copyright';
$string['footer_col_1_title'] = 'Column 1 Title';
$string['footer_col_1_body'] = 'Column 1 Body';
$string['footer_col_2_title'] = 'Column 2 Title';
$string['footer_col_2_body'] = 'Column 2 Body';
$string['footer_col_3_title'] = 'Column 3 Title';
$string['footer_col_3_body'] = 'Column 3 Body';
$string['footer_col_4_title'] = 'Column 4 Title';
$string['footer_col_4_body'] = 'Column 4 Body';
$string['footer_col_5_title'] = 'Column 5 Title';
$string['footer_col_5_body'] = 'Column 5 Body';

//setting preloader
$string['choose_preloader'] = 'Choose Preloader';
$string['preloader_desc'] = '';

//Setting Social
$string['frp_facebook_url'] = 'Facebook';
$string['frp_facebook_url_desc'] = '';
$string['frp_twitter_url'] = 'Twitter';
$string['frp_twitter_url_desc'] = '';
$string['frp_instagram_url'] = 'Instagram';
$string['frp_instagram_url_desc'] = '';
$string['frp_pinterest_url'] = 'Pinterest';
$string['frp_pinterest_url_desc'] = '';
$string['frp_dribbble_url'] = 'Dribbble';
$string['frp_dribbble_url_desc'] = '';
$string['frp_google_url'] = 'Google';
$string['frp_google_url_desc'] = '';
$string['frp_youtube_url'] = 'Youtube';
$string['frp_youtube_url_desc'] = '';
$string['frp_vk_url'] = 'Kontakte';
$string['frp_vk_url_desc'] = '';
$string['frp_500px_url'] = '500px';
$string['frp_500px_url_desc'] = '';
$string['frp_behance_url'] = 'Behance';
$string['frp_behance_url_desc'] = '';
$string['frp_digg_url'] = 'Digg';
$string['frp_digg_url_desc'] = '';
$string['frp_flickr_url'] = 'Flickr';
$string['frp_flickr_url_desc'] = '';
$string['frp_foursquare_url'] = 'Foursquare ';
$string['frp_foursquare_url_desc'] = '';
$string['frp_linkedin_url'] = 'LinkedIn';
$string['frp_linkedin_url_desc'] = '';
$string['frp_medium_url'] = 'Medium';
$string['frp_medium_url_desc'] = '';
$string['frp_meetup_url'] = 'Meetup';
$string['frp_meetup_url_desc'] = '';
$string['frp_snapchat_url'] = 'Snapchat';
$string['frp_snapchat_url_desc'] = '';
$string['frp_tumblr_url'] = 'Tumblr';
$string['frp_tumblr_url_desc'] = '';
$string['frp_vimeo_url'] = 'Vimeo';
$string['frp_vimeo_url_desc'] = '';
$string['frp_wechat_url'] = 'WeChat';
$string['frp_wechat_url_desc'] = '';
$string['frp_whatsapp_url'] = 'Whatsapp';
$string['frp_whatsapp_url_desc'] = '';
$string['frp_wordpress_url'] = 'Wordpress';
$string['frp_wordpress_url_desc'] = '';
$string['frp_weibo_url'] = 'Weibo';
$string['frp_weibo_url_desc'] = '';
$string['frp_telegram_url'] = 'Telegram';
$string['frp_telegram_url_desc'] = '';
$string['frp_moodle_url'] = 'Moodle';
$string['frp_moodle_url_desc'] = '';
$string['frp_amazon_url'] = 'Amazon';
$string['frp_amazon_url_desc'] = '';
$string['frp_slideshare_url'] = 'SlideShare';
$string['frp_slideshare_url_desc'] = '';
$string['frp_soundcloud_url'] = 'SoundCloud';
$string['frp_soundcloud_url_desc'] = '';
$string['frp_leanpub_url'] = 'Leanpub';
$string['frp_leanpub_url_desc'] = '';
$string['frp_xing_url'] = 'XING';
$string['frp_xing_url_desc'] = '';
$string['frp_bitcoin_url'] = 'Bitcoin';
$string['frp_bitcoin_url_desc'] = '';
$string['frp_twitch_url'] = 'Twitch';
$string['frp_twitch_url_desc'] = '';
$string['frp_github_url'] = 'Github';
$string['frp_github_url_desc'] = '';
$string['frp_gitlab_url'] = 'Gitlab';
$string['frp_gitlab_url_desc'] = '';
$string['frp_forumbee_url'] = 'Forumbee';
$string['frp_forumbee_url_desc'] = '';
$string['frp_trello_url'] = 'Trello';
$string['frp_trello_url_desc'] = '';
$string['frp_weixin_url'] = 'Weixin';
$string['frp_weixin_url_desc'] = '';
$string['frp_slack_url'] = 'Slack';
$string['frp_slack_url_desc'] = '';

//setting Color
$string['secondarycolor'] = 'Secondary Color';
$string['secondarycolor_desc'] = 'Secondary Color';
$string['accent1'] = 'Accent 1';
$string['accent1_desc'] = 'The Accent 1 Color';
$string['accent2'] = 'Accent 2';
$string['accent2_desc'] = 'The Accent 2 Color';
$string['accent3'] = 'Accent 3';
$string['accent3_desc'] = 'The Accent 3 Color';




$string['fonerep_carousel_settings'] = '[Fonerep] Slider settings';
$string['config_frp_carousel_autoplay'] = 'Autoplay';
$string['config_frp_carousel_autoplay_timeout'] = 'Autoplay: Timing';
$string['config_frp_carousel_speed'] = 'Autoplay: Speed';
$string['config_frp_carousel_autoplay_pause'] = 'Autoplay: Pause on hover';
$string['config_frp_carousel_loop'] = 'Loop';
$string['config_frp_carousel_lazyload'] = 'Lazyload images';
$string['config_frp_carousel_animateout'] = 'Animate out';
$string['config_frp_carousel_animatein'] = 'Animate in';

$string['config_frp_margin_top'] = 'Margin top';
$string['config_frp_margin_bottom'] = 'Margin bottom';
$string['config_frp_padding_top'] = 'Padding top';
$string['config_frp_padding_bottom'] = 'Padding bottom';
$string['config_frp_css_class'] = 'Custom CSS Class';
$string['config_updated'] = 'Updated';
$string['config_rating'] = 'Rating';
$string['config_description'] = 'Description';
$string['config_enrolments'] = 'Enrolments';
$string['config_newsitems'] = 'News items';
$string['config_price'] = 'Price';
$string['config_enrol_btn'] = 'Enrol button';
$string['config_enrol_btn_text'] = 'Enrol button text';
$string['config_autoplay'] = 'Autoplay';
$string['config_speed'] = 'Speed';
$string['config_loop'] = 'Loop';
$string['config_teacher'] = 'Teacher';
$string['config_style'] = 'Style';
$string['config_recaptcha'] = 'reCAPTCHA';
$string['config_yt'] = 'YouTube Video ID';
$string['config_button_link_or_video'] = 'The URL for the button. Alternatively, enter a YouTube or Vimeo URL to enable video overlay.';
$string['config_color'] = 'Color';
$string['config_color_desc'] = 'Select the color to use for the item.';
$string['config_line_break'] = 'Line break';
$string['config_overrides'] = 'Override values';
$string['config_body_type'] = 'Body type';
$string['config_body_plain'] = 'Body (plain text)';
$string['config_body_html'] = 'Body (HTML editor)';
$string['config_prev'] = 'Previous';
$string['config_next'] = 'Next';
$string['config_arrow_style'] = 'Arrow style';
$string['config_hover_text'] = 'Hover text';
$string['config_hover_accent'] = 'Hover accent';
$string['select_from_dropdown'] = 'Please select an item from the dropdown below.';
$string['select_from_dropdown_multiple'] = 'Please select multiple items from the dropdown below.';
$string['config_featured_text'] = 'Featured text';
$string['config_features'] = 'Features';
$string['config_features_help'] = 'The features for the price table. Enter one feature per line.';
$string['config_group_courses_filter'] = 'Enable filtering';
$string['config_form'] = 'Form settings';
$string['config_number_after'] = 'Number suffix';
$string['block_styles'] = '[Fonerep] Block styles';
$string['on_hover'] = ' (on hover)';
$string['border_radius'] = ' border radius';
$string['config_countdown_date'] = 'Countdown Date';
$string['config_color_overlay'] = 'Overlay';
$string['config_color_hover'] = 'Hover';
$string['config_color_bg'] = 'Background';
$string['config_color_title'] = 'Title';
$string['config_color_subtitle'] = 'Subtitle';
$string['config_color_body'] = 'Body';
$string['config_color_course_card'] = 'Course card';
$string['config_color_course_title'] = 'Course title';
$string['config_color_course_price'] = 'Course price';
$string['config_color_course_enrol_btn'] = 'Course enrol button';
$string['course_certificate'] = 'Course Certificate Button';
$string['config_color_icon'] = 'Icon';
$string['config_color_text'] = 'Text';
$string['config_color_btn'] = 'Button';
$string['config_color_button'] = 'Button';
$string['config_video'] = 'Video';
$string['config_countdown_date'] = 'Countdown date';
$string['config_button'] = 'Button';
$string['config_color_panel_bg'] = 'Panel background';
$string['config_color_panel_title'] = 'Panel title';
$string['config_color_panel_subtitle'] = 'Panel subtitle';
$string['config_color_panel_body'] = 'Panel body';
$string['config_form_title'] = 'Form title';
$string['config_color_item_title'] = 'Item title';
$string['config_color_item_body'] = 'Item body';
$string['config_c_frp_ic'] = 'Item background';
$string['config_c_frp_i'] = 'Icon';
$string['config_c_frp_it'] = 'Item title';
$string['config_c_frp_ib'] = 'Item body';
$string['config_c_frp_ibt'] = 'Item button';
$string['config_child_categories'] = 'Show child categories';
$string['config_box_shadow'] = 'Box shadow';


$string['meta_description'] = 'Meta description';
$string['meta_description_desc'] = 'The meta description for your Moodle site.';
$string['meta_abstract'] = 'Meta abstract';
$string['meta_abstract_desc'] = 'The meta abstract for your Moodle site (the abstract tag is sometimes used for archiving of web pages or by educational establishments).';
$string['meta_keywords'] = 'Meta keywords';
$string['meta_keywords_desc'] = 'The meta keywords for your Moodle site.';
$string['incourse_layout'] = 'In course layout';
$string['incourse_layout_desc'] = 'The layout that should be used when a user is within a course (eg accessing individual course activities, resources, or content). Custom blocks may not be displayed when using the Dashboard layout.';
$string['coursemainpage_layout'] = 'Course main page layout';
$string['coursemainpage_layout_desc'] = 'The layout that should be used when a user is on a course main page. Custom blocks may not be displayed when using the Dashboard layout.';
$string['singlecourse_blocks'] = 'Course block visibility';
$string['singlecourse_blocks_desc'] = 'Choose whether to display blocks added to courses on all pages of the course, or only on the main course page. Use this setting to prevent blocks from appearing on similar course pages (such as the Participants page and User pages). This setting affects all blocks added to courses, not just Fonerep blocks.';
$string['user_profile_layout'] = 'User profile layout';
$string['user_profile_layout_desc'] = 'The layout that should be used for user profiles.';
$string['dashboard_layout'] = 'Dashboard layout';
$string['dashboard_layout_desc'] = 'The layout that should be used for dashboard pages.';
$string['login_layout'] = 'Login page layout';
$string['login_layout_desc'] = 'The layout that is used for login and registration pages.';
$string['innovate_homepage'] = 'Frontpage';
$string['innovate_homepage_desc'] = 'Settings for the frontpage layout';
$string['innovate_homepage_core'] = 'Frontpage sections';
$string['innovate_homepage_core_desc'] = 'Display Moodle core sections on the frontpage?';
$string['login_layout_desc'] = 'The layout that is used for login and registration pages.';
$string['layout_settings'] = 'Layout';
$string['innovate_focus'] = 'innovate Focus';
$string['innovate_focus_desc'] = 'Settings for innovate Focus layouts.';
$string['innovate_focus_sidebar'] = 'Display navigation sidebar?';
$string['innovate_focus_sidebar_desc'] = 'Choose whether to display the activity sidebar in innovate Focus layouts.';
$string['course_enrolment_payment'] = 'Course enrolment payment';
$string['course_enrolment_payment_desc'] = 'Settings for course enrolment preferences. Do all courses require payment, or are some free? This setting dictates how course enrolment will work and be displayed.';
$string['dashboard_tablet_1'] = 'Dashboard tablet 1';
$string['dashboard_tablet_2'] = 'Dashboard tablet 2';
$string['dashboard_tablet_3'] = 'Dashboard tablet 3';
$string['dashboard_tablet_4'] = 'Dashboard tablet 4';
$string['general_course_settings'] = 'General course settings';
$string['course_ratings'] = 'Course ratings';
$string['course_ratings_desc'] = 'Settings for course star ratings.';
$string['font_settings'] = 'Fonts';
$string['upload_font_woff'] = 'Font WOFF';
$string['upload_font_woff_desc'] = 'Upload the WOFF file for the custom font. Optional, but recommended.';
$string['upload_font_woff2_desc'] = 'Upload the WOFF2 file for the custom font. Optional, but recommended.';
$string['upload_font_ttf_desc'] = 'Upload the TTF file for the custom font. Optional, but recommended.';
$string['upload_font_eot_desc'] = 'Upload the EOT file for the custom font. Optional, but recommended.';
$string['upload_font_svg_desc'] = 'Upload the SVG file for the custom font. Optional, but recommended.';
$string['upload_font_woff2'] = 'Font WOFF2';
$string['upload_font_ttf'] = 'Font TTF';
$string['upload_font_eot'] = 'Font EOT';
$string['upload_font_svg'] = 'Font SVG';
$string['google_fonts'] = 'Google fonts';
$string['custom_font_primary'] = 'Custom font (primary)';
$string['custom_font_secondary'] = 'Custom font (secondary)';
$string['dashboard_header'] = 'Dashboard header';
$string['dashboard_header_desc'] = 'Configure the appearance of the dashboard header.';
$string['navigation_icon'] = 'Navigation icon';
$string['notification_icon'] = 'Notification icon';
$string['messages_icon'] = 'Messages icon';
$string['dark_mode_icon'] = 'Night Learning icon';
$string['profile_icon'] = 'Profile dropdown';
$string['profile_icon_username'] = 'Username appearance';
$string['profile_icon_username_desc'] = 'The appearance of the username in the profile dropdown in the main navigation bar.';
$string['page_settings_controls'] = 'Page Settings button';
$string['page_settings_controls_desc'] = 'Moodle sometimes displays the "Page Settings" button for Students and Guests. Here you can prevent it from displaying for these users.';
$string['select'] = 'Select';
$string['course_price_format'] = 'Price format';
$string['course_price_format_desc'] = 'The format for which prices should be displayed throughout the site.';
$string['live_customizer'] = 'Live customizer';
$string['icons'] = 'Icons';
$string['icons_desc'] = 'innovate includes 4 iconsets that provide a total of 3000 icons. If you prefer less icons, disable iconsets here. Before disabling iconsets, please make sure that no fields are using icons from the disabled sets.';
$string['iconset_desc'] = 'Load this iconset';
$string['iconset_innovate'] = 'innovate icons';
$string['iconset_fonerep'] = 'Fonerep icons';
$string['iconset_fontawesome'] = 'FontAwesome icons';
$string['iconset_lineawesome'] = 'LineAwesome icons';
$string['order_receipts'] = 'Order receipts';
$string['address_line_1'] = 'Address line 1';
$string['address_line_2'] = 'Address line 2';
$string['address_line_3'] = 'Address line 3';
$string['address_line_1_desc'] = 'The first line of your address.';
$string['address_line_2_desc'] = 'The second line of your address.';
$string['address_line_3_desc'] = 'The third line of your address.';
$string['zip_code'] = 'ZIP Code';
$string['zip_code_desc'] = 'Your ZIP code';
$string['for_developers'] = 'For Developers';
$string['for_developers_desc'] = 'Settings provided for developers to aid in further extension of innovate theme.';
$string['dev_expose_blocks'] = 'Expose blocks';
$string['dev_expose_blocks_desc'] = 'Make all custom Fonerep blocks available on all site pages, including the user dashboard and site administration.';
$string['course_settings_activities'] = 'Activity modules';
$string['quiz_layout'] = 'Quiz layout';
$string['quiz_layout_desc'] = 'The layout of the quiz activity.';
$string['logo_url'] = 'Logo URL';
$string['logo_url_desc'] = 'Override the logo URL in all innovate headers and footers.';
$string['totop'] = 'Back to Top.';

/////Preloader
$string['preloader'] = 'Preloader';
