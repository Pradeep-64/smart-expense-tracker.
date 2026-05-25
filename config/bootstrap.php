<?php
/**
 * Application bootstrap — include at the top of every PHP entry point.
 * Enables errors, loads config, helpers, and session.
 */
if (defined('SET_BOOTSTRAP_LOADED')) {
    return;
}
define('SET_BOOTSTRAP_LOADED', true);

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
ini_set('log_errors', '1');

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/session.php';
