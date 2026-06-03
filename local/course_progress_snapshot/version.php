<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_course_progress_snapshot';
$plugin->version = 2025043000;
$plugin->requires = 2022041900; // Moodle 4.0+
$plugin->maturity = MATURITY_STABLE;
$plugin->release = '1.0';

$plugin->cron = 3600; // Adjust cron frequency if needed