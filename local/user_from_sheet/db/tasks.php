<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        // 'classname' => 'local_user_from_sheet\task\fetch_and_create_users',
        // 'blocking' => 0,
        // 'minute' => 'R',
        // 'hour' => '*',
        // 'day' => '*',
        // 'dayofweek' => '*',
        // 'month' => '*',

        'classname' => 'local_user_from_sheet\task\fetch_and_create_users',
        'blocking' => 0,
        'minute' => '0', // Dopehar 12:00 baje aur raat 12:00 baje
        'hour' => '0,12', // 0 = raat 12 baje, 12 = dopehar 12 baje
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
];
