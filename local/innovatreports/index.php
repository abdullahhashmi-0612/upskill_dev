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
 * Plugin administration pages are defined here.
 *
 * @package     local_innovatreports
 * @category    admin
 * @copyright   2019 wisdmlabs <support@wisdmlabs.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ .'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once('classes/output/renderable.php');
require_once('classes/export.php');

global $OUTPUT;

// Strings for js.
local_innovatreports_get_required_strings_for_js();

// Load color themes from constants.
local_innovatreports\utility::load_color_pallets();

// Set external page admin.
$context = context_system::instance();
$component = "local_innovatreports";

require_login();

// If use want to edit page.
$edit = optional_param('edit', false, PARAM_BOOL);
if ($edit !== false) {
    $USER->editing = $edit;
    redirect($CFG->wwwroot . '/local/innovatreports/index.php');
}

// If use want to edit page.
$reset = optional_param('reset', false, PARAM_BOOL);
if ($reset !== false) {
    $USER->editing = false;
    local_innovatreports_reset_page_default();
}

// Check capability.
$capname = 'moodle/course:isincompletionreports';
if (
    (!has_capability($capname, $context) && !local_innovatreports_can_view_block($capname)) ||
    (is_siteadmin() || has_capability('moodle/site:configview', $context) || local_innovatreports_can_view_block('moodle/site:configview'))
) {
    $blockbase = new local_innovatreports\block_base();
    $courses = $blockbase->get_courses_of_user($USER->id);
} else {
    $courses = enrol_get_users_courses($USER->id);
}
if (empty($courses)) {
    throw new moodle_exception('noaccess', 'local_innovatreports');
}

// Allow users preferences set remotly.
\local_innovatreports\utility::allow_update_userpreferences_remotly();

// Page URL.
$pageurl = new moodle_url($CFG->wwwroot."/local/innovatreports/index.php");

// Load all js files from externaljs folder.
foreach (scandir($CFG->dirroot . '/local/innovatreports/externaljs/build/') as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) != 'js') {
        continue;
    }
    $PAGE->requires->js(new moodle_url('/local/innovatreports/externaljs/build/' . $file));
}

// Require JS for index page.
$PAGE->requires->js_call_amd('local_innovatreports/main', 'init');

if (get_config('local_innovatreports', 'fetch') == false &&
    (get_config('local_innovatreports', 'fetchlater') == false ||
    get_config('local_innovatreports', 'fetchlater') < time())) {
    // Initialize migration modal.
    $PAGE->requires->js_call_amd('local_innovatreports/main', 'initMigration');
}

// Require CSS for index page.
$PAGE->requires->css('/local/innovatreports/styles/innovatreports.min.css');

// Set page context.
$PAGE->set_context($context);

// Set page URL.
$PAGE->set_url($pageurl);

// Set Page layout.
$PAGE->set_pagelayout('base');

// Add theme class to body.
$PAGE->add_body_classes(array('theme_' . $PAGE->theme->name, 'local-innovatreports'));

// Get renderable.
$renderable = new \local_innovatreports\output\innovatreports_renderable();
$output = $PAGE->get_renderer($component)->render($renderable);

// Set page heading.
$PAGE->set_heading('');
$PAGE->set_title(get_string("reportsdashboard", "local_innovatreports"));

// Print output in page.
echo $OUTPUT->header();
echo $output;
echo $OUTPUT->footer();
