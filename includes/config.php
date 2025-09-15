<?php
// Only start a session if one isn't already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configure error logging (add this right after session_start)
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Error reporting - only show in development
if (getenv('ENVIRONMENT') === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    error_reporting(0);
}

// Define BASE_URL only if it's not already defined
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/expense-tracker/');
}

// Default currency
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
?>