<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'local_security_awareness_email\task\send_monthly_email',
        'blocking'  => 0,
        'minute'    => '0',
        'hour'      => '3',
        'day'       => '1',
        'month'     => '*',
        'weekday'   => '*'
    ]
];
