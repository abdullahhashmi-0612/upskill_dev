<?php
$tasks = [
    [
        'classname' => 'local_update_profile_from_sheet\task\sync_from_google_sheet',
        'blocking'  => 0,
        'minute'    => '0',
        'hour'      => '2', // Daily at 2 AM
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '*'
    ]
];
