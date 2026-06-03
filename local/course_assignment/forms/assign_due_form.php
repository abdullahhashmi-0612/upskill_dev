<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class assign_due_form extends moodleform {
    public function definition() {
        global $DB;

        $mform = $this->_form;

        // Get submitted categoryid (if any)
        $categoryid = optional_param('categoryid', 0, PARAM_INT);

        /* ==========================================================
         * COURSE CATEGORY DROPDOWN
         * ========================================================== */
        $categories = $DB->get_records('course_categories', ['visible' => 1], 'name ASC', 'id,name');
        $categorylist = [0 => '---'];
        foreach ($categories as $category) {
            $categorylist[$category->id] = format_string($category->name);
        }

        $mform->addElement('select', 'categoryid', get_string('category', 'local_course_assignment'), $categorylist);
        $mform->setType('categoryid', PARAM_INT);
        $mform->setDefault('categoryid', $categoryid);

        /* ==========================================================
         * COURSE DROPDOWN (FILTERED SERVER-SIDE BY CATEGORY)
         * ========================================================== */
        $courselist = [0 => '---']; // default empty
        if (!empty($categoryid)) {
            $courses = $DB->get_records('course', ['visible'=>1, 'category'=>$categoryid]);
            foreach ($courses as $c) {
                if ($c->id == SITEID) continue;
                $courselist[$c->id] = format_string($c->fullname);
            }
        }

        $mform->addElement('select', 'courseid', get_string('selectcourse', 'local_course_assignment'), $courselist);
        $mform->setType('courseid', PARAM_INT);
        $mform->addRule('courseid', null, 'required', null, 'client');
        $mform->disabledIf('courseid', 'categoryid', 'eq', 0);

        /* ==========================================================
         * USER SELECTOR (AJAX)
         * ========================================================== */
        $options = [
            'ajax' => 'core_user/form_user_selector',
            'multiple' => true,
            'showsuggestions' => true
        ];
        $mform->addElement('autocomplete', 'userids', get_string('selectusers', 'local_course_assignment'), [], $options);
        $mform->addRule('userids', null, 'required', null, 'client');
        $mform->setType('userids', PARAM_SEQUENCE);

        /* ==========================================================
         * DUE DATE SELECTOR
         * ========================================================== */
        $mform->addElement('date_selector', 'duedate', get_string('duedate', 'local_course_assignment'));
        $mform->addRule('duedate', null, 'required', null, 'client');
        $mform->setType('duedate', PARAM_INT);

        $this->add_action_buttons(true, get_string('submit', 'local_course_assignment'));

        /* ==========================================================
         * INLINE JS TO UPDATE COURSES ON CATEGORY CHANGE
         * ========================================================== */
        $ajaxurl = new moodle_url('/local/course_assignment/ajax_get_courses.php');
        echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            var categorySelect = document.querySelector("select[name=\'categoryid\']");
            var courseSelect = document.querySelector("select[name=\'courseid\']");
            
            categorySelect.addEventListener("change", function() {
                var catid = this.value;
                courseSelect.disabled = true;
                courseSelect.innerHTML = "<option value=\'0\'>---</option>";
                if (!catid || catid == 0) return;

                var xhr = new XMLHttpRequest();
                xhr.open("GET", "'.$ajaxurl.'?categoryid=" + catid, true);
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        var data = JSON.parse(xhr.responseText);
                        courseSelect.innerHTML = "<option value=\'0\'>---</option>";
                        for (var id in data) {
                            if (data.hasOwnProperty(id)) {
                                var opt = document.createElement("option");
                                opt.value = id;
                                opt.text = data[id];
                                courseSelect.appendChild(opt);
                            }
                        }
                        courseSelect.disabled = false;
                    }
                };
                xhr.send();
            });
        });
        </script>';
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['duedate']) && $data['duedate'] < time()) {
            $errors['duedate'] = get_string('duemustbefuture', 'local_course_assignment');
        }
        if (empty($data['courseid']) || $data['courseid'] == 0) {
            $errors['courseid'] = get_string('selectcoursefirst', 'local_course_assignment');
        }
        return $errors;
    }
}
