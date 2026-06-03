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
 * @copyright   2020 wisdmlabs <support@wisdmlabs.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ .'/../../config.php');
require_once($CFG->dirroot . '/local/innovatreports/locallib.php');

// Set external page admin.
$context = context_system::instance();
$component = "local_innovatreports";

require_login();

// Check capability.
if (!has_capability('report/local_innovatreports:view', $context)) {
    throw new moodle_exception(get_string('noaccess', 'local_innovatreports'));
}

$reportsid = optional_param('id', 0, PARAM_INT);
if ($reportsid) {
    if (!$DB->record_exists('invreports_custom_reports', array('id' => $reportsid))) {
        throw new moodle_exception('customreportsidnotmatch', 'error');
    }
}

if (!has_capability('report/innovatreports_customreports:manage', $context)) {
    throw new moodle_exception('restrictaccess', 'error');
}

// Load all js files from externaljs folder.
foreach (scandir($CFG->dirroot . '/local/innovatreports/externaljs/build/') as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) != 'js') {
        continue;
    }
    $PAGE->requires->js(new moodle_url('/local/innovatreports/externaljs/build/' . $file));
}

local_innovatreports_get_required_strings_for_js();

// Load color themes from constants.
local_innovatreports\utility::load_color_pallets();

// Page URL.
$pageurl = new moodle_url($CFG->wwwroot."/local/innovatreports/customreportedit.php");

// Require CSS for index page.
$PAGE->requires->css('/local/innovatreports/styles/innovatreports.min.css');

// Set page context.
$PAGE->set_context($context);

// Set page URL.
$PAGE->set_url($pageurl);

// Set Page layout.
$PAGE->set_pagelayout('base');

// Add theme class to body.
$PAGE->add_body_classes(array('theme_' . $PAGE->theme->name, 'local-innovatreports', 'report-page'));

// Get renderable.
$renderable = new \local_innovatreports\output\custom_reports_edit($reportsid);
$output = $PAGE->get_renderer($component)->render($renderable);

// Set page heading.
$PAGE->set_heading('');
$PAGE->set_title(get_string("customreportedit", "local_innovatreports"));

// Print output in page.
echo $OUTPUT->header();
echo $output;
echo $OUTPUT->footer();
