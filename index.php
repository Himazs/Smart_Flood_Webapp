<?php
// Start session safely and prevent session fixation
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    session_regenerate_id(true); // Prevent session fixation
}

// Define base path for the project
define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Prevent direct access to this file
defined('BASE_PATH') or die('No direct script access allowed');

// Include configuration and authentication helper
$includePath = __DIR__ . '/includes/';
$configFile = $includePath . 'config.php';
$authFile = $includePath . 'auth.php';

if (!file_exists($configFile) || !file_exists($authFile)) {
    die('Error: Required configuration or authentication file is missing in includes/ directory.');
}

// Ensure no output before headers
ob_start();
require_once $configFile;
require_once $authFile;
ob_end_clean(); // Clear any accidental output from included files

// Helper function for secure redirects
function redirectTo($path) {
    $baseUrl = 'http://localhost/samrt-flood/'; // Corrected folder name
    header('Location: ' . $baseUrl . $path);
    exit();
}

// Enforce HTTPS (optional)
// if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
//     redirectTo('index.php');
// }

// Valid user types
$validUserTypes = ['admin', 'government'];

// Check if the user is logged in
if (isLoggedIn()) {
    $userType = $_SESSION['user_type'] ?? null;

    if (in_array($userType, $validUserTypes)) {
        switch ($userType) {
            case 'admin':
                redirectTo('admin/dashboard.php');
                break;
            case 'government':
                redirectTo('government/dashboard.php');
                break;
        }
    } else {
        error_log('Invalid or missing user_type for session: ' . session_id());
        redirectTo('login.php');
    }
} else {
    redirectTo('login.php');
}
?>