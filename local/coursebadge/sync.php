<?php
// File: local/coursebadge/cli_create_badges.php
define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/coursebadge/locallib.php');

// Enable verbose debugging.
$CFG->debug = (E_ALL | E_STRICT);
$CFG->debugdisplay = 1;
$CFG->debugdeveloper = true;

echo "Starting CLI script to create badges for all courses...\n";
error_log("CLI script cli_create_badges.php started at " . date('Y-m-d H:i:s'));

try {
    // Call the function from locallib.php.
    echo "Calling create_badges_for_all_courses...\n";
    error_log("CLI: Initiating create_badges_for_all_courses");
    
    create_badges_for_all_courses();
    
    echo "Badge creation process completed successfully.\n";
    error_log("CLI: create_badges_for_all_courses completed at " . date('Y-m-d H:i:s'));
} catch (\Exception $e) {
    echo "Error during badge creation: {$e->getMessage()}\n";
    error_log("CLI: Error in create_badges_for_all_courses: {$e->getMessage()}");
}

echo "Script execution finished.\n";
error_log("CLI script cli_create_badges.php finished at " . date('Y-m-d H:i:s'));
?>