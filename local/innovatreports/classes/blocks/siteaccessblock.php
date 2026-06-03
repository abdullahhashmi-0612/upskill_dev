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

namespace local_innovatreports\blocks;

use local_innovatreports\block_base;
use moodle_url;
use stdClass;
use cache;

/**
 * Class Site Access Inforamtion Block. To get the data related to site access.
 */
class siteaccessblock extends block_base {
    /**
     * Set response object for site access information
     * @var array
     */
    public $siteaccess = array();

    /**
     * Preapre layout for each block
     */
    public function get_layout() {
        global $DB;

        // Layout related data.
        $this->layout->id = 'siteaccessblock';
        $this->layout->name = get_string('accessinfo', 'local_innovatreports');
        $this->layout->info = get_string('accessinfoblockhelp', 'local_innovatreports');

        // To add export links.
        $this->layout->downloadlinks = $this->get_block_download_options(true, false);

        if (is_siteadmin()) {
            $lastrun = $DB->get_field('task_scheduled', 'lastruntime', array(
                'component' => 'local_innovatreports',
                'classname' => '\local_innovatreports\task\site_access_data'
            ));

            $url = new moodle_url(
                '/admin/tool/task/schedule_task.php',
                array('task' => 'local_innovatreports\task\site_access_data')
            );
            if (get_config('local_innovatreports', 'siteaccessrecalculate')) {
                $this->block->cronwarning = get_string(
                    'siteaccessrecalculate',
                    'local_innovatreports',
                    $url->out()
                );
            } else if (($lastrun == false || $lastrun < time() - LOCAL_INNOVATREPORTS_ONEDAY)) {
                $this->block->cronwarning = get_string(
                    'siteaccessinformationcronwarning',
                    'local_innovatreports',
                    $url->out()
                );
            }

        }

        // Add block view in layout.
        $this->layout->blockview = $this->render_block('siteaccessblock', $this->block);
        // Set block edit capabilities.
        $this->set_block_edit_capabilities($this->layout->id);

        // Return blocks layout.
        return $this->layout;
    }

    /**
     * Get Site access inforamtion data
     * @param  object $params Parameters
     * @return object         Site access information
     */
    public function get_data($params = false) {
        global $DB, $USER;
        $response = new stdClass();

        $cache = cache::make('local_innovatreports', 'siteaccess');

        if (!$data = $cache->get('siteaccessinfodata')) {
            $data = $this->get_siteaccess_info();
            $cache->set('siteaccessinfodata', $data);
        }

        $response->data = $data;

        return $response;
    }

    /**
     * Get site access information
     * @return [object] Site access inforamtion
     */
    public function get_siteaccess_info() {
        global $DB;

        // Getting site access information object.
        $response = new stdClass();

        $accesslog = get_config('local_innovatreports', 'siteaccessinformation');
        if ($accesslog && $accesslog = json_decode($accesslog, true)) {
            $response->siteaccess = $accesslog;
            return $response;
        }

        $response->siteaccess = [];

        // Initialize access value for site access.
        $data = array(0, 0, 0, 0, 0, 0, 0);

        // Getting time strings for access inforamtion block.
        $times = array(
            get_string("time00", "local_innovatreports"),
            get_string("time01", "local_innovatreports"),
            get_string("time02", "local_innovatreports"),
            get_string("time03", "local_innovatreports"),
            get_string("time04", "local_innovatreports"),
            get_string("time05", "local_innovatreports"),
            get_string("time06", "local_innovatreports"),
            get_string("time07", "local_innovatreports"),
            get_string("time08", "local_innovatreports"),
            get_string("time09", "local_innovatreports"),
            get_string("time10", "local_innovatreports"),
            get_string("time11", "local_innovatreports"),
            get_string("time12", "local_innovatreports"),
            get_string("time13", "local_innovatreports"),
            get_string("time14", "local_innovatreports"),
            get_string("time15", "local_innovatreports"),
            get_string("time16", "local_innovatreports"),
            get_string("time17", "local_innovatreports"),
            get_string("time18", "local_innovatreports"),
            get_string("time19", "local_innovatreports"),
            get_string("time20", "local_innovatreports"),
            get_string("time21", "local_innovatreports"),
            get_string("time22", "local_innovatreports"),
            get_string("time23", "local_innovatreports")
        );

        // Initialize access inforamtion object.
        foreach ($times as $time) {
            $response->siteaccess[] = array(
                "name" => $time,
                "data" => $data
            );
        }

        return $response;
    }
}
