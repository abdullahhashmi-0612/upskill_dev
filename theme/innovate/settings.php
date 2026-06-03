<?php

// Every file should have GPL and copyright in the header - we skip it in tutorials but you should not skip it for real.

// This line protects the file from being accessed by a URL directly.                                                               
defined('MOODLE_INTERNAL') || die();                                                                                                
global $CFG;

// This is used for performance, we don't need to know about these settings on every page in Moodle, only when                      
// we are looking at the admin settings pages.                                                                                      
if ($ADMIN->fulltree) {                                                                                                             
                                                                                                                                    
    // Boost provides a nice setting page which splits settings onto separate tabs. We want to use it here.                         
    $settings = new theme_boost_admin_settingspage_tabs('themesettinginnovate', get_string('configtitle', 'theme_innovate'));             
    
    $settings->add($page);  // correct placement      

    // Each page is a tab - the first is the "General" tab.                                                                         
    $page = new admin_settingpage('theme_innovate_general',"General");                             
                                                                                                                                    
    // Replicate the preset setting from Theme.                                                                                     
    $name = 'theme_innovate/preset';                                                                                                   
    $title = get_string('preset', 'theme_innovate');                                                                                   
    $description = get_string('preset_desc', 'theme_innovate');                                                                        
    $default = 'default.scss';           
    $Icon_list = include($CFG->dirroot . '/theme/innovate/frp/font_handler/frp_font_select.php'); 
                                                                                                                                    
    // We list files in our own file area to add to the drop down. We will provide our own function to                              
    // load all the presets from the correct paths.                                                                                 
    $context = context_system::instance();                                                                                          
    $fs = get_file_storage();                                                                                                       
    $files = $fs->get_area_files($context->id, 'theme_innovate', 'preset', 0, 'itemid, filepath, filename', false);                    
                                                                                                                                    
    // $choices = [];             ************************************                                                                                                     
    foreach ($files as $file) {                                                                                                     
        $choices[$file->get_filename()] = $file->get_filename();                                                                    
    }                                                                                                                               
                                                                                      
    // $choices['default.scss'] = 'default.scss';                                                                                      
    // $choices['plain.scss'] = 'plain.scss';                                                                                          
                                                                                                                                    
    // $setting = new admin_setting_configselect($name, $title, $description, $default, $choices);                                     
    // $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    // $page->add($setting);                                                                                                           
                               
    






    // // Preset files setting.  *************************************                                                                                                      
    // $name = 'theme_innovate/presetfiles';                                                                                              
    // $title = get_string('presetfiles','theme_innovate');                                                                               
    // $description = get_string('presetfiles_desc', 'theme_innovate');                                                                   
                                                                                                                                    
    // $setting = new admin_setting_configstoredfile($name, $title, $description, 'preset', 0,                                         
    //     array('maxfiles' => 20, 'accepted_types' => array('.scss')));                                                               
    // $page->add($setting);     
    // $settings->add($page);  // <-- This is REQUIRED


    // Favicon
    $name='theme_innovate/favicon';
    $title = get_string('favicon', 'theme_innovate');
    $description = get_string('favicon_desc', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'favicon');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    $page = new admin_settingpage('theme_innovate_logo', 'Logo');                             


    $page->add(new admin_setting_heading('theme_innovate/LogoSettings', "Logo Settings", NULL));

    // Logo - Light
    $name='theme_innovate/logo_main';
    $title = get_string('logo_main', 'theme_innovate');
    $description = get_string('logo_main_desc', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'logo_main');
    // $setting->set_updatedcallback('theme_innovate_update_settings_images');                                                            
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);



    // Logo - Mobile
    $name='theme_innovate/logo_mobile';
    $title = get_string('logo_mobile', 'theme_innovate');
    $description = get_string('logo_mobile', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'logo_mobile');
    // $setting->set_updatedcallback('theme_innovate_update_settings_images');                                                            
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $page->add(new admin_setting_heading('theme_innovate/footer', "Footer", NULL));


    // Logo - Footer
    $name='theme_innovate/logo_footer';
    $title = get_string('logo_footer', 'theme_innovate');
    $description = get_string('logo_footer', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'logo_footer');
    // $setting->set_updatedcallback('theme_innovate_update_settings_images');                                                            
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $settings->add($page);

    /***************************************************************************/


    /************************************* HOMEPAGE **************************************/
    $page = new admin_settingpage('theme_innovate_homepage', 'HomePage');
    
    ////////////////////////////Hero Section////////////////////////////
    $page->add(new admin_setting_heading('theme_innovate/HeroSection', "Hero Section", NULL));

    //Hero subtitle
    $setting = new admin_setting_configtext('theme_innovate/home_subtitle',                                                              
    get_string('home_subtitle', 'theme_innovate'),'', 'Lets <span class="font-weight-bold text-secondary">Begin</span>', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //Hero Title
    $setting = new admin_setting_configtext('theme_innovate/home_title',                                                              
    get_string('home_title', 'theme_innovate'),'', 'Virtual Training <span class="text-secondary"><br>Courses</span> For You', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //Hero description
    $setting = new admin_setting_configtextarea('theme_innovate/home_description',                                                              
    get_string('home_description', 'theme_innovate'),'', 'you can modify subtitle, title, description and image also from theme settings.', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //Hero photo
    $name='theme_innovate/home_main_image';
    $title = get_string('home_main_image', 'theme_innovate');
    $description = get_string('home_main_image', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, '', 'home_main_image');                                                         
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    

    /////////////////////////////Boxes Section//////////////////////////

    $page->add(new admin_setting_heading('theme_innovate/Boxes', "Boxes", NULL));

    //boxes Section title
    $setting = new admin_setting_configtext('theme_innovate/boxes_title',                                                              
    get_string('boxes_title', 'theme_innovate'),'', 'What We Offer', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 
    
    //boxes Section description
    $setting = new admin_setting_configtext('theme_innovate/boxes_description',                                                              
    get_string('boxes_description', 'theme_innovate'),'', 'Explore our educational content', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    $items_range = array(
        1 => '1',
        2 => '2',
        3 => '3',
        4 => '4',
    );
    $items_max = 4;
    for($i = 1; $i <= $items_max; $i++) {
        $page->add(new admin_setting_heading('theme_innovate/Boxes'.$i, "Box ".$i, NULL));

        //box title
        $setting = new admin_setting_configtext('theme_innovate/box_title'.$i,                                                              
        get_string('box_title', 'theme_innovate').$i,'', 'Box '.$i.' title', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);

        //box description
        $setting = new admin_setting_configtext('theme_innovate/box_description'.$i,                                                              
        get_string('box_description', 'theme_innovate').$i,'', 'Box '.$i.' description', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);

        //box link
        $setting = new admin_setting_configtext('theme_innovate/box_link'.$i,                                                              
        get_string('box_link', 'theme_innovate').$i,'', '#', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);
        
        $options = array(
            '_self' => 'Self (open in same window)',
            '_blank' => 'Blank (open in new window)',
            '_parent' => 'Parent (open in parent frame)',
            '_top' => 'Top (open in full body of the window)',
        );

        //box Link Target
        $setting = new admin_setting_configselect('theme_innovate/box_link_target'.$i,                                                              
        get_string('box_link_target', 'theme_innovate').$i,'',null, $options);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);
        
        //box Icon
        $setting = new admin_setting_configselect('theme_innovate/box_icon'.$i,                                                              
        get_string('box_icon', 'theme_innovate').$i,'',null, $Icon_list);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);
    }
    //////////////////////////////// Featured Courses ////////////////////////////////////////
    $page->add(new admin_setting_heading('theme_innovate/FeaturedCourses', "Featured Courses", NULL));
    
    //Courses title
    $setting = new admin_setting_configtext('theme_innovate/courses_title',                                                              
    get_string('courses_title', 'theme_innovate'),'', 'Browse Our Best Courses', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);
    
    //Courses Description
    $setting = new admin_setting_configtext('theme_innovate/courses_description',                                                              
    get_string('courses_description', 'theme_innovate'),'', 'Cum doctus civibus efficiantur in imperdiet deterruisCum doctus civibus efficiantur in imperdiet deterruisset.', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);

    $options = array(
        '1' => '1',
        '2' => '2',
        '3' => '3',
        '4' => '4',
    );

    //number of courses
    $setting = new admin_setting_configselect('theme_innovate/number_of_courses',
    get_string('number_of_courses', 'theme_innovate'),'',null, $options);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);

    for($i = 1; $i <= $items_max; $i++) {
        $page->add(new admin_setting_heading('theme_innovate/Course'.$i, "Course ".$i, NULL));

        //course title
        $setting = new admin_setting_configtext('theme_innovate/course_title'.$i,                                                              
        get_string('course_title', 'theme_innovate').$i,'', 'Course '.$i.' Title', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);

        //course description
        $setting = new admin_setting_configtext('theme_innovate/course_description'.$i,                                                              
        get_string('course_description', 'theme_innovate').$i,'', 'Course '.$i.' Description', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);

        //course link
        $setting = new admin_setting_configtext('theme_innovate/course_link'.$i,                                                              
        get_string('course_link', 'theme_innovate').$i,'', '#', PARAM_RAW);                      
        $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
        $page->add($setting);
        
        //course image
        $name='theme_innovate/course_image'.$i;
        $title = get_string('course_image', 'theme_innovate').$i;
        $setting = new admin_setting_configstoredfile($name, $title, '', 'course_image'.$i);                                                         
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    //////////////////////////////// Call to Action ////////////////////////////////////////
    $page->add(new admin_setting_heading('theme_innovate/CalltoAction', "Call to Action", NULL));
    
    //Call to Action Title
    $setting = new admin_setting_configtext('theme_innovate/call_to_action_title',                                                              
    get_string('call_to_action_title', 'theme_innovate'),'', 'Learning that gets <span class="text-secondary">you</span>', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //Call to Action description
    $setting = new admin_setting_configtextarea('theme_innovate/call_to_action_description',                                                              
    get_string('call_to_action_description', 'theme_innovate'),'', 'More highly skilled employees, loyal customers, and an engaged public.', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);

    //Call to Action photo
    $name='theme_innovate/call_to_action_image';
    $title = get_string('call_to_action_image', 'theme_innovate');
    $description = get_string('call_to_action_image', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, '', 'call_to_action_image');                                                         
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    
    $settings->add($page);
    
    /************************************CALENDAR***************************************/ 
    //calendar setting page
    $page = new admin_settingpage('theme_innovate_calendar', 'Calendar'); 

    //calendar subtitle
    $setting = new admin_setting_configtext('theme_innovate/calendar_subtitle',                                                              
    get_string('calendar_subtitle', 'theme_innovate'),'', 'Calendar Subtitle', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //calendar Title
    $setting = new admin_setting_configtext('theme_innovate/calendar_title',                                                              
    get_string('calendar_title', 'theme_innovate'),'', 'Schedule an <span class="text-secondary">Event</span> using Calendar', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //calendar description
    $setting = new admin_setting_configtextarea('theme_innovate/calendar_description',                                                              
    get_string('calendar_description', 'theme_innovate'),'', 'you can modify calendar subtitle, title, description and image also from theme settings.', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    //calendar photo
    $name='theme_innovate/calendar_img';
    $title = get_string('calendar_img', 'theme_innovate');
    $description = get_string('calendar_img', 'theme_innovate');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'calendar_img');                                                         
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $settings->add($page);

    /***************************************FOOTER************************************/

    //footer setting page
    $page = new admin_settingpage('theme_innovate_footer', 'Footer');     

    $page->add(new admin_setting_heading('theme_innovate/footercopy', "Copyright", NULL));


    $setting = new admin_setting_configtext('theme_innovate/copyright',                                                              
    get_string('copyright', 'theme_innovate'),'', 'Copyright@example.com | 2022', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 


    //footer column 1
    $page->add(new admin_setting_heading('theme_innovate/footer_column_1', "Footer Column 1", NULL));

    $setting = new admin_setting_confightmleditor('theme_innovate/footer_col_1_body',                                                              
    get_string('footer_col_1_body', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 


    //footer column 2
    $page->add(new admin_setting_heading('theme_innovate/footer_column_2', "Footer Column 2", NULL));

    $setting = new admin_setting_configtext('theme_innovate/footer_col_2_title',                                                              
    get_string('footer_col_2_title', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    $setting = new admin_setting_confightmleditor('theme_innovate/footer_col_2_body',                                                              
    get_string('footer_col_2_body', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 


    //footer column 3
    $page->add(new admin_setting_heading('theme_innovate/footer_column_3', "Footer Column 3", NULL));

    $setting = new admin_setting_configtext('theme_innovate/footer_col_3_title',                                                              
    get_string('footer_col_3_title', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    $setting = new admin_setting_confightmleditor('theme_innovate/footer_col_3_body',                                                              
    get_string('footer_col_3_body', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 


    //footer column 4
    $page->add(new admin_setting_heading('theme_innovate/footer_column_4', "Footer Column 4", NULL));

    $setting = new admin_setting_configtext('theme_innovate/footer_col_4_title',                                                              
    get_string('footer_col_4_title', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 

    $setting = new admin_setting_confightmleditor('theme_innovate/footer_col_4_body',                                                              
    get_string('footer_col_4_body', 'theme_innovate'),'', '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting); 
    $settings->add($page);


    /**************************************PRELOADER*************************************/

    // preloader setting page
    $page = new admin_settingpage('theme_innovate_preloader', 'Preloader');     

    // Preloader

    $name='theme_innovate/preloader';
    $title = get_string('preloader', 'theme_innovate');
    $description = get_string('preloader', 'theme_innovate');
    $setting = new admin_setting_configselect('theme_innovate/preloader_image',
    get_string('choose_preloader', 'theme_innovate'),
    get_string('preloader_desc', 'theme_innovate'), null,
            array('1' => 'Default',
                '2' => 'rocket',
                '3' => 'spinner',
                '4' => 'setting',
                '5' => 'fidget'
                ));
                // $val = "url('" .$CFG->wwwroot ."/theme/innovate/pix/default.gif')";

    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);

    $settings->add($page);




    /***********************************SOCIAL ICONS****************************************/

    // social setting page
    $page = new admin_settingpage('theme_innovate_social', 'Social'); 

    // Facebook URL
    $setting = new admin_setting_configtext('theme_innovate/frp_facebook_url', get_string('frp_facebook_url','theme_innovate'), get_string('frp_facebook_url_desc', 'theme_innovate'), '#', PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Twitter URL
    $setting = new admin_setting_configtext('theme_innovate/frp_twitter_url', get_string('frp_twitter_url','theme_innovate'), get_string('frp_twitter_url_desc', 'theme_innovate'), '#', PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Instagram URL
    $setting = new admin_setting_configtext('theme_innovate/frp_instagram_url', get_string('frp_instagram_url','theme_innovate'), get_string('frp_instagram_url_desc', 'theme_innovate'), '#', PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Pinterest URL
    $setting = new admin_setting_configtext('theme_innovate/frp_pinterest_url', get_string('frp_pinterest_url','theme_innovate'), get_string('frp_pinterest_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Dribbble URL
    $setting = new admin_setting_configtext('theme_innovate/frp_dribbble_url', get_string('frp_dribbble_url','theme_innovate'), get_string('frp_dribbble_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Google URL
    $setting = new admin_setting_configtext('theme_innovate/frp_google_url', get_string('frp_google_url','theme_innovate'), get_string('frp_google_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // YouTube URL
    $setting = new admin_setting_configtext('theme_innovate/frp_youtube_url', get_string('frp_youtube_url','theme_innovate'), get_string('frp_youtube_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // VK URL
    $setting = new admin_setting_configtext('theme_innovate/frp_vk_url', get_string('frp_vk_url','theme_innovate'), get_string('frp_vk_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // 500px URL
    $setting = new admin_setting_configtext('theme_innovate/frp_500px_url', get_string('frp_500px_url','theme_innovate'), get_string('frp_500px_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Behance URL
    $setting = new admin_setting_configtext('theme_innovate/frp_behance_url', get_string('frp_behance_url','theme_innovate'), get_string('frp_behance_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Digg URL
    $setting = new admin_setting_configtext('theme_innovate/frp_digg_url', get_string('frp_digg_url','theme_innovate'), get_string('frp_digg_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Flickr URL
    $setting = new admin_setting_configtext('theme_innovate/frp_flickr_url', get_string('frp_flickr_url','theme_innovate'), get_string('frp_flickr_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Foursquare URL
    $setting = new admin_setting_configtext('theme_innovate/frp_foursquare_url', get_string('frp_foursquare_url','theme_innovate'), get_string('frp_foursquare_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // LinkedIn URL
    $setting = new admin_setting_configtext('theme_innovate/frp_linkedin_url', get_string('frp_linkedin_url','theme_innovate'), get_string('frp_linkedin_url_desc', 'theme_innovate'), '#', PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Medium URL
    $setting = new admin_setting_configtext('theme_innovate/frp_medium_url', get_string('frp_medium_url','theme_innovate'), get_string('frp_medium_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Meetup URL
    $setting = new admin_setting_configtext('theme_innovate/frp_meetup_url', get_string('frp_meetup_url','theme_innovate'), get_string('frp_meetup_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Snapchat URL
    $setting = new admin_setting_configtext('theme_innovate/frp_snapchat_url', get_string('frp_snapchat_url','theme_innovate'), get_string('frp_snapchat_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Tumblr URL
    $setting = new admin_setting_configtext('theme_innovate/frp_tumblr_url', get_string('frp_tumblr_url','theme_innovate'), get_string('frp_tumblr_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Vimeo URL
    $setting = new admin_setting_configtext('theme_innovate/frp_vimeo_url', get_string('frp_vimeo_url','theme_innovate'), get_string('frp_vimeo_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // WeChat URL
    $setting = new admin_setting_configtext('theme_innovate/frp_wechat_url', get_string('frp_wechat_url','theme_innovate'), get_string('frp_wechat_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // WhatsApp URL
    $setting = new admin_setting_configtext('theme_innovate/frp_whatsapp_url', get_string('frp_whatsapp_url','theme_innovate'), get_string('frp_whatsapp_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // WordPress URL
    $setting = new admin_setting_configtext('theme_innovate/frp_wordpress_url', get_string('frp_wordpress_url','theme_innovate'), get_string('frp_wordpress_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Weibo URL
    $setting = new admin_setting_configtext('theme_innovate/frp_weibo_url', get_string('frp_weibo_url','theme_innovate'), get_string('frp_weibo_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Telegram URL
    $setting = new admin_setting_configtext('theme_innovate/frp_telegram_url', get_string('frp_telegram_url','theme_innovate'), get_string('frp_telegram_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Moodle URL
    $setting = new admin_setting_configtext('theme_innovate/frp_moodle_url', get_string('frp_moodle_url','theme_innovate'), get_string('frp_moodle_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Amazon URL
    $setting = new admin_setting_configtext('theme_innovate/frp_amazon_url', get_string('frp_amazon_url','theme_innovate'), get_string('frp_amazon_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Slideshare URL
    $setting = new admin_setting_configtext('theme_innovate/frp_slideshare_url', get_string('frp_slideshare_url','theme_innovate'), get_string('frp_slideshare_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // SoundCloud URL
    $setting = new admin_setting_configtext('theme_innovate/frp_soundcloud_url', get_string('frp_soundcloud_url','theme_innovate'), get_string('frp_soundcloud_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // LeanPub URL
    $setting = new admin_setting_configtext('theme_innovate/frp_leanpub_url', get_string('frp_leanpub_url','theme_innovate'), get_string('frp_leanpub_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Xing URL
    $setting = new admin_setting_configtext('theme_innovate/frp_xing_url', get_string('frp_xing_url','theme_innovate'), get_string('frp_xing_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Bitcoin URL
    $setting = new admin_setting_configtext('theme_innovate/frp_bitcoin_url', get_string('frp_bitcoin_url','theme_innovate'), get_string('frp_bitcoin_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Twitch URL
    $setting = new admin_setting_configtext('theme_innovate/frp_twitch_url', get_string('frp_twitch_url','theme_innovate'), get_string('frp_twitch_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Github URL
    $setting = new admin_setting_configtext('theme_innovate/frp_github_url', get_string('frp_github_url','theme_innovate'), get_string('frp_github_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Gitlab URL
    $setting = new admin_setting_configtext('theme_innovate/frp_gitlab_url', get_string('frp_gitlab_url','theme_innovate'), get_string('frp_gitlab_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Forumbee URL
    $setting = new admin_setting_configtext('theme_innovate/frp_forumbee_url', get_string('frp_forumbee_url','theme_innovate'), get_string('frp_forumbee_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Trello URL
    $setting = new admin_setting_configtext('theme_innovate/frp_trello_url', get_string('frp_trello_url','theme_innovate'), get_string('frp_trello_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Weixin URL
    $setting = new admin_setting_configtext('theme_innovate/frp_weixin_url', get_string('frp_weixin_url','theme_innovate'), get_string('frp_weixin_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    // Slack URL
    $setting = new admin_setting_configtext('theme_innovate/frp_slack_url', get_string('frp_slack_url','theme_innovate'), get_string('frp_slack_url_desc', 'theme_innovate'), null, PARAM_NOTAGS, 50);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    /**************************************COLORS***********************************/
    $page = new admin_settingpage('theme_innovate_color', 'Color');     
    

    // Variable $primary-color.  
    $name = 'theme_innovate/primarycolor';                                                                                               
    $title = get_string('primarycolor', 'theme_innovate');                                                                               
    $description = get_string('primarycolor_desc', 'theme_innovate');                                                                    
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '#000000');                                               
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);                      


    // Variable $secondary-color.                                                                                                       
    $name = 'theme_innovate/secondarycolor';                                                                                               
    $title = get_string('secondarycolor', 'theme_innovate');                                                                               
    $description = get_string('secondarycolor_desc', 'theme_innovate');                                                                    
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '#800020');                                               
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);             
            
    $settings->add($page);


    /************************************ADVANCED***************************************/
    // Advanced settings.                                                                                                           
    $page = new admin_settingpage('theme_innovate_advanced', "Advanced");                           
                                                                                                                                        
    // Raw SCSS to include before the content.                                                                                      
    $setting = new admin_setting_configtextarea('theme_innovate/scsspre',                                                              
        get_string('rawscsspre', 'theme_innovate'), get_string('rawscsspre_desc', 'theme_innovate'), '', PARAM_RAW);                      
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);                                                                                                           
                                                                                                                                    
    // Raw SCSS to include after the content.                                                                                       
    $setting = new admin_setting_configtextarea('theme_innovate/scss', get_string('rawscss', 'theme_innovate'),                           
        get_string('rawscss_desc', 'theme_innovate'), '', PARAM_RAW);                                                                  
    $setting->set_updatedcallback('theme_reset_all_caches');                                                                        
    $page->add($setting);                                                                                                           
                                                                                                                                    
    $settings->add($page); 

    /***************************************************************************/


    /***************************************************************************/


    /***************************************************************************/


    /***************************************************************************/


    /***************************************************************************/


}