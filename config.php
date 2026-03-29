<?php
/**
 * Project Configuration - Centralized Path Definitions
 * Include this at the start of every PHP file
 */

// Prevent multiple inclusions
if (defined('PROJECT_ROOT')) {
    return;
}

// ============================================
// ERROR REPORTING (Enable for debugging)
// ============================================
// Environment detection
$environment = 'localhost'; // 'localhost' or 'live'

if ($environment === 'localhost') {
    define('BASE_URL', '/Adhunik_Sheti/');
    define('FULL_URL', 'http://localhost/Adhunik_Sheti/');
    define('DEBUG_MODE', 1);
} else {
    define('BASE_URL', '/');
    define('FULL_URL', 'https://krushibhandar.com/');
    define('DEBUG_MODE', 0);
}

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ============================================
// PATH DEFINITIONS (Using __DIR__ for reliability)
// ============================================
// Project root directory (where this file is located)
define('PROJECT_ROOT', __DIR__);

// Key directory paths
define('CONFIG_PATH', PROJECT_ROOT . '/config/');
define('INCLUDES_PATH', PROJECT_ROOT . '/includes/');
define('PAGES_PATH', PROJECT_ROOT . '/pages/');
define('ASSETS_PATH', PROJECT_ROOT . '/assets/');
define('ADMIN_PATH', PROJECT_ROOT . '/admin/');
define('USER_PATH', PROJECT_ROOT . '/user/');

// ============================================
// DATABASE CONFIGURATION
// ============================================
try {
    require_once CONFIG_PATH . 'db.php';
} catch (Exception $e) {
    if (DEBUG_MODE) {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Service temporarily unavailable. Please try again later.");
    }
}

// ============================================
// LANGUAGE CONFIGURATION
// ============================================
require_once CONFIG_PATH . 'language.php';

// Fallback for translation function if language.php fails
if (!function_exists('__')) {
    function __($key) {
        return $key;
    }
}

// ============================================
// SESSION MANAGEMENT
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

?>
