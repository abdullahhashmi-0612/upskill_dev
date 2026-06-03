<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname'   => '\core\event\course_created',
        'callback'    => '\local_enable_selfenrol\event_observer::course_created',
        'includefile' => '/local/enable_selfenrol/classes/event_observer.php',
    ],
    [
        'eventname'   => '\core\event\course_restored',
        'callback'    => '\local_enable_selfenrol\event_observer::course_created',
        'includefile' => '/local/enable_selfenrol/classes/event_observer.php',
    ],
];
