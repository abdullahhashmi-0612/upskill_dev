<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'local_feedback_reminder\task\send_feedback_reminder',
        'blocking'  => 0,
        'minute'    => '0',
        'hour'      => '9',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '0', // Every Sunday at 9:00 AM
    ],
];
