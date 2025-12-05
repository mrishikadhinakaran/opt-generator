<?php
require_once __DIR__ . '/functions.php';

// This script is intended to be run as a CRON job.
// It fetches the latest GitHub timeline and sends updates to registered users.

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.");
}

// Log the start of the cron job
$logFile = __DIR__ . '/cron.log';
file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] CRON job started.\n", FILE_APPEND);

// Send the GitHub updates 
sendGitHubUpdatesToSubscribers();

// Log end
file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] CRON job finished.\n", FILE_APPEND);

?>
