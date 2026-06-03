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

namespace theme_innovate\output\core_user\myprofile;
defined('MOODLE_INTERNAL') || die;
use \core_user\output\myprofile\category;
use core_user\output\myprofile\tree;
use core_user\output\myprofile\node;
use core_user\output\myprofile;
use html_writer;
use context_course;
use core_course_list_element;
use DateTime;
use core_date;




class renderer extends \core_user\output\myprofile\renderer {

    public function render_tree(tree $tree) {
        global $CFG, $USER, $DB, $SESSION, $SITE, $PAGE, $OUTPUT;
  
        $frp_user_id = optional_param('id', 0, PARAM_INT);
        $frp_user_id = $frp_user_id ? $frp_user_id : $USER->id;       // Owner of the page.
  
        $frp_page = new \stdClass();
        $frp_page->id = $frp_user_id;
  
  
        
       
  
        $return = '';
  
  
        // begin new
        $userData = get_complete_user_data('id', $frp_user_id);
        $moreUserData = $DB->get_record('user', array('id' => $frp_user_id), '*', MUST_EXIST);
        $userDescription = file_rewrite_pluginfile_urls($moreUserData->description, 'pluginfile.php', $frp_user_id, 'user', 'profile', null);
        $userDescription = format_text($userDescription, FORMAT_HTML, array('filter' => true));
  
        $userFirst = $userData->firstname;
        $userLast = $userData->lastname;
        $userIcq = $userData->icq;
        $userSkype = $userData->skype;
        $userYahoo = $userData->yahoo;
        $userAim = $userData->aim;
        $userMsn = $userData->msn;
        $userPhone1 = $userData->phone1;
        $userPhone2 = $userData->phone2;
        $userSince = userdate($userData->timecreated);
        $userLastLogin = userdate($userData->lastaccess);
        $userStatus = $userData->currentlogin;
        $userEmail = $userData->email;
        $userLang = $userData->lang.'-Latn-IT-nedis';
        if (class_exists('Locale')) {
          $userLanguage = \Locale::getDisplayLanguage($userLang, $CFG->lang);
        }
        $userEnroledCourses = enrol_get_users_courses($frp_user_id);
        $enrolmentCount = count($userEnroledCourses);
  
        //check if user is a teacher ANYWHERE in Moodle
        $teacherRole = $DB->get_field('role', 'id', array('shortname' => 'editingteacher'));
        $isTeacher = $DB->record_exists('role_assignments', ['userid' => $frp_user_id, 'roleid' => $teacherRole]);
        $teachingCourses = $DB->get_records('role_assignments', ['userid' => $frp_user_id, 'roleid' => $teacherRole]);
        $teachingCoursesCount = count($teachingCourses);
  
        $teachingStudentCount = 0;
        foreach($teachingCourses as $course) {
          $courseID = $course->id;
          if ($DB->record_exists('course', array('id' => $courseID))) {
            $context = context_course::instance($courseID);
            $numberOfUsers = count_enrolled_users($context);
            $teachingStudentCount+= $numberOfUsers;
          }
        }
  
        
  
        $userAvatar = $OUTPUT->user_picture($userData, array('size' => 250, 'class' => 'img-fluid mb-5 rounded'));
        $return .= '
        <section class="our-team">
              <div class="">';
           
            /************************************************************************************************* */
            $return .='
            <div class="col-lg-12">
              <div class="row">';
                $categories = $tree->categories; // innovateFront ONLY
  
                $return .='<div class="col-lg-12" style="color:black;    font-family: "Nunito",sans-serif;">
                <div class="profpage b0 --course_content">
                  <div class="row" style="justify-content: space-between;">
                    <h3 class="font-weight-bold" style="line-height: 2;">User Information</h3>
                    <a href="'.$CFG->wwwroot.'/user/edit.php?id='.$frp_user_id.'" class="btn btn-secondary m12">Edit Profile</a>
                  </div>
                  <ul class="user-details" style="list-style:none;">
                    <li><strong>Name: </strong>'.$userFirst. ' '. $userLast .'</li>
                    <li><strong>Email: </strong>'. $userEmail = $userData->email.'</li>
                    <li><strong>Phone: </strong>'.$userPhone1 .'</li>
                    <li><strong>User Since: </strong>'. $userSince = userdate($userData->timecreated).'</li>
                    <li><strong>User Last Access: </strong>'. $userLastLogin = userdate($userData->lastaccess).'</li>                
                    <li><strong>User Last Login: </strong>'. $userStatus = userdate($userData->currentlogin).'</li>
                  </ul>
                </div>
              </div>';
  
                $i = 1;
                foreach ($categories as $category) {
                    // $return .= $i;
                    $i = $i + 1;
                    if($i == 2)
                    {
                        continue;
                    }
                    if($i == 3)
                    {
                        continue;
                    }
                    if($i == 4)
                    {
                        continue;
                    }
                    if($i == 5)
                    {
                        continue;
                    }
                    if($i == 8)
                    {
                        continue;
                    }
                    if($i == 9)
                    {
                        continue;
                    }
                    if($i == 10)
                    {
                        continue;
                    }
                    // $return .=$i;
                    $return .='
                    <div class="col-lg-6">
                    <div class="profpage b0 --course_content">
                        <h3 class="font-weight-bold" style="line-height: 2;">'.$category->title.'</h3>
                        <ul class="user-details">';
                        $nodes = $category->nodes;
                        // echo $userFirst;
                        foreach ($nodes as $node) {
                        $return .='
                        <li style="list-style:none !important;">'.$this->render($node).'</li>';
                        }
                        $return .='
                        </ul>
                    </div>
                    </div>';
                }
                $return .='
            </div>
          </div>
      </section>';
      
  
        return $return;
    }
  
    /**
     * Render a category.
     *
     * @param category $category
     *
     * @return string
     */
    public function render_category(category $category) {
        $classes = $category->classes;
        $return = '<div class="details '.$classes.'">
                    <div id="accordion" class="panel-group cc_tab">
                      <div class="panel">';
        $return .= '    <div class="panel-heading">
                          <h4 class="panel-title">
                            <a href="#panel-'.$category->name.'" class="accordion-toggle link" data-toggle="collapse" data-parent="#accordion">'.$category->title.'</a>
                          </h4>
                        </div>';
        $nodes = $category->nodes;
        if (empty($nodes)) {
            // No nodes, nothing to render.
            return '';
        }
        $return .= '<div id="panel-'.$category->name.'" class="panel-collapse collapse">
                      <div class="panel-body">
                        <div class="my_resume_eduarea">';
        foreach ($nodes as $node) {
            if(!($node->content)) {
              $return .= '<div class="content style-link"><div class="circle"></div><h4 class="edu_stats edu_stats_link">'.$this->render($node).'</h4></div>';
            } else {
              $return .= $this->render($node);
            }
        }
        $return .='</div></div></div>';
        $return .= '</div></div></div>';
        return $return;
    }
  
    /**
     * Render a node.
     *
     * @param node $node
     *
     * @return string
     */
    /* ************************************************************************************************************************ */
    public function render_node(node $node) {
        $return = '';
        if (is_object($node->url)) {
            $header = \html_writer::link($node->url, $node->title);
        } else {
            $header = $node->title;
        }
        $icon = $node->icon;
        if (!empty($icon)) {
            $header .= $this->render($icon);
        }
        $content = $node->content;
        $classes = $node->classes;
        if (!empty($content)) {
            if ($header) {
                // There is some content to display below this make this a header.
                $return = '<h4 class="edu_stats">'.$header.'</h4>';
                $return .= '<p class="edu_center">'.$content.'</p>';
            } else {
                $return = \html_writer::span($content);
            }
            if ($classes) {
                $return = '<div class="content"><div class="circle"></div>'.$return.'</div>';
            } else {
                $return = '<div class="content"><div class="circle"></div>'.$return.'</div>';
            }
        } else {
                  $return = $header;
        }
  
        return $return;
    }
}



