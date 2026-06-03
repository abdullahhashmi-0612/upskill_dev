<?php
require_once(__DIR__ . '/../../config.php');
require_login();

$categoryid = required_param('categoryid', PARAM_INT);

$DB = $GLOBALS['DB'];
$courses = $DB->get_records('course', ['category' => $categoryid, 'visible' => 1], 'fullname ASC', 'id,fullname');

$result = [];
foreach ($courses as $c) {
    if ($c->id == SITEID) continue;
    $result[] = ['id' => $c->id, 'name' => format_string($c->fullname)];
}

echo json_encode($result);
die();
