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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/innovatreports/lib.php');
require_once($CFG->dirroot . '/local/innovatreports/classes/constants.php');

// Admin category for Innovate Reports.
$ADMIN->add('modules', new admin_category('innovatreports', new lang_string("pluginname", "local_innovatreports")));

// Dashboard link.
$ADMIN->add('innovatreports',
    new admin_externalpage(
        'local_innovatreports/dashboard',
        new lang_string("myhome"),
        new moodle_url("/local/innovatreports/index.php")
    )
);

// Fetch old data page link.
$ADMIN->add('innovatreports',
    new admin_externalpage(
        'local_innovatreports/fetch',
        new lang_string("fetcholdlogs", "local_innovatreports"),
        new moodle_url("/local/innovatreports/old_logs.php")
    )
);

// Settings.
$ADMIN->add('innovatreports',
    new admin_externalpage(
        'local_innovatreports/settings',
        new lang_string("settings"),
        new moodle_url("/admin/settings.php?section=local_innovatreports")
    )
);

// Adding tab setting for the innovatreports.
$settings = new local_innovatreports_admin_settingspage_tabs(
    'local_innovatreports',
    get_string('innovatReport_settings', 'local_innovatreports')
);

$ADMIN->add('localplugins', $settings);

// General Settings tab.
$page = new admin_settingpage('local_innovatreports_general_settings', new lang_string('generalsettings', 'local_innovatreports'));

// Track frequency.
$page->add(new admin_setting_configduration(
    'local_innovatreports/trackfrequency',
    new lang_string('trackfrequency', 'local_innovatreports'),
    new lang_string('trackfrequencyhelp', 'local_innovatreports'),
    defined('DEFAULT_FREQUENCY') ? DEFAULT_FREQUENCY : 300,
    1
));

// Use precalculated data for Weekly, Monthly and Yearly filter.
$page->add(new admin_setting_configcheckbox(
    'local_innovatreports/precalculated',
    new lang_string('precalculated', 'local_innovatreports'),
    new lang_string('precalculatedhelp', 'local_innovatreports'),
    1,
    1
));

$help = "<table class='table-color-theme'><tbody>";
$themes = [];
foreach (LOCAL_INNOVATREPORTS_COLOR_THEMES as $key => $theme) {
    $label = get_string('theme', 'local_innovatreports') . ' ' . ($key + 1);
    $themes[] = $label;
    $help .= "<tr>";
    $help .= "<td style='font-weight: 700; color: #222;'>";
    $help .= "<div class='form-check'>
                <input class='form-check-input' name='theme-radio' type='radio' id='theme-radio-$key' value='$key'>
                <label class='form-check-label' for='theme-radio-$key'>
                    $label
                </label>
            </div>";
    $help .= "</td>";
    foreach ($theme as $color) {
        $help .= "<td style='
                    background-color: $color;
                    color: #fff;
                    font-size: 0.87rem;
                    text-transform: uppercase;
                    padding: 1rem 2.5rem;
                    border: 0.47rem solid #fff;
                '></td>";
    }
    $help .= "</tr>";
}
$help .= "</tbody></table>";
$page->add(new admin_setting_configselect(
    'local_innovatreports/theme',
    new lang_string('colortheme', 'local_innovatreports'),
    new lang_string('colorthemehelp', 'local_innovatreports') . $help,
    0,
    $themes
));

$settings->add($page);

// Block's Settings tab.
$page = new admin_settingpage('local_innovatreports_blocks_settings', new lang_string('blockssettings', 'local_innovatreports'));

$blocks = local_innovatreports_get_default_block_settings();
$roles = array_map(function ($role) {
    return $role->localname;
}, role_fix_names(get_all_roles()));

$availsizedesktop = array(
    LOCAL_INNOVATREPORTS_BLOCK_LARGE => get_string('large', 'local_innovatreports'),
    LOCAL_INNOVATREPORTS_BLOCK_MEDIUM => get_string('medium', 'local_innovatreports'),
    LOCAL_INNOVATREPORTS_BLOCK_SMALL => get_string('small', 'local_innovatreports')
);

$availsizetablet = array(
    LOCAL_INNOVATREPORTS_BLOCK_LARGE => get_string('large', 'local_innovatreports'),
    LOCAL_INNOVATREPORTS_BLOCK_MEDIUM => get_string('medium', 'local_innovatreports')
);

$positions = range(1, count($blocks), 1);

$currentpos = 0;

$positionwarning = $PAGE->pagetype == 'admin-upgradesettings' ? get_string('positionhelpupgrade', 'local_innovatreports') : '';

foreach ($blocks as $blockid => $block) {
    $prefix = $PAGE->pagetype == 'admin-upgradesettings' ? $blockid : '';

    $page->add(new admin_setting_heading(
        'local_innovatreports/' . $blockid,
        new lang_string($blockid . 'header', 'local_innovatreports'),
        ''
    ));

    $page->add(new admin_setting_configselect(
        'local_innovatreports/' . $blockid . 'position',
        new lang_string($prefix . 'position', 'local_innovatreports'),
        new lang_string('positionhelp', 'local_innovatreports') . $positionwarning,
        $currentpos++,
        $positions
    ));

    // Desktopview for blocks.
    $page->add(new admin_setting_configselect(
        'local_innovatreports/' . $blockid . 'desktopsize',
        new lang_string($prefix . 'desktopsize', 'local_innovatreports'),
        new lang_string('desktopsizehelp', 'local_innovatreports'),
        $block['desktopview'],
        $availsizedesktop
    ));

    // Tablet view for blocks.
    $page->add(new admin_setting_configselect(
        'local_innovatreports/' . $blockid . 'tabletsize',
        new lang_string($prefix . 'tabletsize', 'local_innovatreports'),
        new lang_string('tabletsizehelp', 'local_innovatreports'),
        $block['tabletview'],
        $availsizetablet
    ));
}

$settings->add($page);

if (optional_param('section', '', PARAM_TEXT) == 'local_innovatreports' ||
    stripos($_SERVER['REQUEST_URI'], 'upgradesettings.php') !== false) {
    global $PAGE;
    $PAGE->requires->js(new moodle_url('/local/innovatreports/settings.js'));
    $PAGE->requires->js_call_amd('local_innovatreports/settings', 'init');

    if (optional_param('action', '', PARAM_TEXT) == 'save-settings') {
        set_config(
            'activetab',
            optional_param('activetab', 'local_innovatreports_general_settings', PARAM_TEXT),
            'local_innovatreports'
        );
    }
}
