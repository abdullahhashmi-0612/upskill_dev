<?php
require('../../config.php');
require_login();

// Require a category ID
$categoryid = required_param('categoryid', PARAM_INT);

// Get courses in this category
$courses = $DB->get_records('course', ['visible' => 1, 'category' => $categoryid]);

$result = [];
foreach ($courses as $c) {
    $result[$c->id] = format_string($c->fullname);
}

// Return JSON
echo json_encode($result);
exit;
