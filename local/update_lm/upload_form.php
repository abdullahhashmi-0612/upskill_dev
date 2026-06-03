<?php
require_once("$CFG->libdir/formslib.php");

class upload_form extends moodleform {
    function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'userfile', get_string('uploadfile', 'local_update_lm'), null, ['accepted_types' => ['.csv']]);
        $mform->addRule('userfile', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('submit', 'local_update_lm'));
    }
}
