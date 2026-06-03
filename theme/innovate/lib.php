<?php

// Every file should have GPL and copyright in the header - we skip it in tutorials but you should not skip it for real.

// This line protects the file from being accessed by a URL directly.                                                               
defined('MOODLE_INTERNAL') || die();

// We will add callbacks here as we add features to our theme.

function theme_innovate_get_main_scss_content($theme) {                                                                                
    global $CFG;                                                                                                                    
                                                                                                                                    
    $scss = '';                                                                                                                     
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;                                                 
    $fs = get_file_storage();                                                                                                       
                                                                                                                                    
    $context = context_system::instance();                                                                                          
    if ($filename == 'default.scss') {                                                                                              
        // We still load the default preset files directly from the boost theme. No sense in duplicating them.                      
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');                                        
    } else if ($filename == 'plain.scss') {                                                                                         
        // We still load the default preset files directly from the boost theme. No sense in duplicating them.                      
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');                                          
                                                                                                                                    
    } else if ($filename && ($presetfile = $fs->get_file($context->id, 'theme_innovate', 'preset', 0, '/', $filename))) {              
        // This preset file was fetched from the file area for theme_innovate and not theme_boost (see the line above).                
        $scss .= $presetfile->get_content();                                                                                        
    } else {                                                                                                                        
        // Safety fallback - maybe new installs etc.                                                                                
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');                                        
    }                                                                                                                                       
    
    // Pre CSS - this is loaded AFTER any prescss from the setting but before the main scss.                                        
    $pre = file_get_contents($CFG->dirroot . '/theme/innovate/scss/pre.scss');                                                         
    // Post CSS - this is loaded AFTER the main scss but before the extra scss from the setting.                                    
    $post = file_get_contents($CFG->dirroot . '/theme/innovate/scss/post.scss');                                                       
                                                                                                                                    
    // Combine them together.                                                                                                       
    return $pre . "\n" . $scss . "\n" . $post;                                                                                                                     
}

/**
 * Get SCSS to prepend.
 *
 * @param theme_config $theme The theme config object.
 * @return array
 */
function theme_innovate_get_pre_scss($theme) {
    global $CFG;
    // $val = "url('" .$CFG->wwwroot ."/theme/innovate/pix/default.gif')";
    // $val = "#113252";

    //$val = url("$CFG->wwwroot.'/theme/innovate/pix/default.gif'");
    $scss = '';
    // $var = $CFG->wwwroot.'';
    $configurable = [
        // Config key => [variableName, ...].
        'primarycolor' => ['primary'],
        'secondarycolor' => ['secondary'],
        // 'accent1' => ['accent1'],
        // 'accent2' => ['accent2'],
        // 'accent3' => ['accent3'],
        'preloader_image' => ['preloader'],
    ];

    


    // Prepend variables first.
    foreach ($configurable as $configkey => $targets) {
        $value = isset($theme->settings->{$configkey}) ? $theme->settings->{$configkey} : null;
        if (empty($value)) {
            continue;
        }
        array_map(function($target) use (&$scss, $value) {
            $scss .= '$' . $target . ': ' . $value . ";\n";
        }, (array) $targets);
    }
    /*******************************************************************************/
    // default preloader
    $target = 'default';
    $value = "url('" .$CFG->wwwroot ."/theme/innovate/pix/default.gif')";
    $scss .= '$' . $target . ': ' . $value . ";\n";
    
    //rocket preloader
    $target = 'rocket';
    $value = "url('" .$CFG->wwwroot ."/theme/innovate/pix/rocket.gif')";
    $scss .= '$' . $target . ': ' . $value . ";\n";
    
    //default preloader
    $target = 'spinner';
    $value = "url('" .$CFG->wwwroot ."/theme/innovate/pix/spinner.gif')";
    $scss .= '$' . $target . ': ' . $value . ";\n";
    
    //default preloader
    $target = 'settings';
    $value = "url('" .$CFG->wwwroot ."/theme/innovate/pix/settings.gif')";
    $scss .= '$' . $target . ': ' . $value . ";\n";
    
    //default preloader
    $target = 'fidget';
    $value = "url('" .$CFG->wwwroot ."/theme/innovate/pix/fidget.gif')";
    $scss .= '$' . $target . ': ' . $value . ";\n";
/*******************************************************************************/

    // Prepend pre-scss.
    if (!empty($theme->settings->scsspre)) {
        $scss .= $theme->settings->scsspre;
    }

    return $scss;
}

function theme_innovate_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    if ($context->contextlevel == CONTEXT_SYSTEM && ( $filearea === 'favicon' ||
                                                      $filearea === 'logo_main' ||
                                                    //   $filearea === 'logo_dark' ||
                                                    //   $filearea === 'logo_large' ||
                                                      $filearea === 'logo_mobile' ||
                                                      $filearea === 'logo_footer' ||
                                                      $filearea === 'calendar_img' ||
                                                      $filearea === 'heading_bg' ||
                                                      $filearea === 'login_bg' ||
                                                      $filearea === 'preloader_image' ||
                                                      $filearea === 'home_main_image' ||
                                                      $filearea === 'course_image1' ||
                                                      $filearea === 'course_image2' ||
                                                      $filearea === 'course_image3' ||
                                                      $filearea === 'course_image4' ||
                                                      $filearea === 'call_to_action_image' ||
                                                      $filearea === 'upload_font_eot' ||
                                                      $filearea === 'upload_font_woff2' ||
                                                      $filearea === 'upload_font_woff' ||
                                                      $filearea === 'upload_font_ttf' ||
                                                      $filearea === 'upload_font_svg' ||
                                                      $filearea === 'upload_font_secondary_eot' ||
                                                      $filearea === 'upload_font_secondary_woff2' ||
                                                      $filearea === 'upload_font_secondary_woff' ||
                                                      $filearea === 'upload_font_secondary_ttf' ||
                                                      $filearea === 'upload_font_secondary_svg'
                                                    )) {
        $theme = theme_config::load('innovate');
        // By default, theme files must be cache-able by both browsers and proxies.
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    } else {
        send_file_not_found();
    }
}

function theme_innovate_update_settings_images($settingname) {                                                                         
    global $CFG;                                                                                                                    
                                                                                                                                    
    // The setting name that was updated comes as a string like 's_theme_innovate_loginbackgroundimage'.                               
    // We split it on '_' characters.                                                                                               
    $parts = explode('_', $settingname);                                                                                            
    // And get the last one to get the setting name..                                                                               
    $settingname = end($parts);                                                                                                     
                                                                                                                                    
    // Admin settings are stored in system context.                                                                                 
    $syscontext = context_system::instance();                                                                                       
    // This is the component name the setting is stored in.                                                                         
    $component = 'theme_innovate';                                                                                                     
                                                                                                                                    
    // This is the value of the admin setting which is the filename of the uploaded file.                                           
    $filename = get_config($component, $settingname);                                                                               
    // We extract the file extension because we want to preserve it.                                                                
    $extension = substr($filename, strrpos($filename, '.') + 1);                                                                    
                                                                                                                                    
    // This is the path in the moodle internal file system.                                                                         
    $fullpath = "/{$syscontext->id}/{$component}/{$settingname}/0{$filename}";                                                      
    // Get an instance of the moodle file storage.                                                                                  
    $fs = get_file_storage();                                                                                                       
    // This is an efficient way to get a file if we know the exact path.                                                            
    if ($file = $fs->get_file_by_hash(sha1($fullpath))) {                                                                           
        // We got the stored file - copy it to dataroot.                                                                            
        // This location matches the searched for location in theme_config::resolve_image_location.                                 
        $pathname = $CFG->dataroot . '/pix_plugins/theme/innovate/' . $settingname . '.' . $extension;                                 
                                                                                                                                    
        // This pattern matches any previous files with maybe different file extensions.                                            
        $pathpattern = $CFG->dataroot . '/pix_plugins/theme/innovate/' . $settingname . '.*';                                          
                                                                                                                                    
        // Make sure this dir exists.                                                                                               
        @mkdir($CFG->dataroot . '/pix_plugins/theme/innovate/', $CFG->directorypermissions, true);                                      
                                                                                                                                    
        // Delete any existing files for this setting.                                                                              
        foreach (glob($pathpattern) as $filename) {                                                                                 
            @unlink($filename);                                                                                                     
        }                                                                                                                           
                                                                                                                                    
        // Copy the current file to this location.                                                                                  
        $file->copy_content_to($pathname);                                                                                          
    }                                                                                                                               
                                                                                                                                    
    // Reset theme caches.                                                                                                          
    theme_reset_all_caches();                                                                                                       
}

function theme_innovate_get_extra_scss($theme) {
    $content = '';
    $imageurl = $theme->setting_file_url('favicon', 'favicon');

    // Sets the background image, and its settings.
    if (!empty($imageurl)) {
        $content .= 'body { ';
        $content .= "background-image: url('$imageurl'); background-size: cover;";
        $content .= ' }';
    }

    // Always return the background image with the scss when we have it.
    return !empty($theme->settings->scss) ? $theme->settings->scss . ' ' . $content : $content;
}

function theme_innovate_process_css($css, $theme) {
    global $CFG;

    $tag = '[[fonerep:innovate]]';
    $css = str_replace($tag, $CFG->wwwroot . '/theme/innovate', $css);

    // $plimage = $theme->settings->preloader_image;
    // $tag = '[[setting:preloader_image]]';
    // $replacement = $theme->setting_file_url('preloader_image', 'preloader_image');
    // $replacement = $CFG->wwwroot . '/theme/innovate/pix/innovate.gif';
    // if(is_null($replacement))
    // {
    //     // $replacement = $CFG->wwwroot . '/theme/innovate/pix/preloader.gif';
    //     $replacement = $plimage;
    // }
    // $css = str_replace($tag, $replacement, $css);
    // echo $plimage;
}