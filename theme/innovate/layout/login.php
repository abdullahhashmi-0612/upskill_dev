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

defined('MOODLE_INTERNAL') || die();

/**
 * A login page layout for the innovate theme.
 *
 * @package   theme_innovate
 * @copyright 2016 Damyon Wiese
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$bodyattributes = $OUTPUT->body_attributes();

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'favicon' => $this->page->theme->setting_file_url('favicon', 'favicon',true),
    'logo_main' => $this->page->theme->setting_file_url('logo_main', 'logo_main',true),
    'logo_footer' => $this->page->theme->setting_file_url('logo_footer', 'logo_footer',true),
    'logo_mobile' => $this->page->theme->setting_file_url('logo_mobile', 'logo_mobile',true),
    'home_subtitle'=>get_config('theme_innovate', 'home_subtitle'),
];

echo $OUTPUT->render_from_template('theme_innovate/login', $templatecontext);

