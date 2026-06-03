<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback'  => '\local_email_on_enrolment\observer::user_enrolled',
        'priority'  => 9999,
    ],
];
