<?php
/**
 * Unified Configuration File for Adhunik Krushi Bhandar
 * Include this file at the very top of every PHP page
 * Handles: Error reporting, Database, Session, Paths, Security
 */

// ============================================
// PREVENT MULTIPLE INCLUSIONS
// ============================================
if (defined('CONFIG_LOADED')) {
    return;
}
define('CONFIG_LOADED', true);

// ============================================
// ERROR REPORTING SETTINGS
// ============================================
// Change to false for production
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Custom error handler for better debugging
if (DEBUG_MODE) {
    set_error_handler(function($severity, $message, $file, $line) {
        echo "<div style='background:#ffebee;border:1px solid #f44336;padding:10px;margin:10px;border-radius:5px;font-family:monospace;'>
            <strong>ERROR:</strong> $message<br>
            <strong>File:</strong> $file<br>
            <strong>Line:</strong> $line
        </div>";
        return true;
    });
}

// ============================================
// PATH DEFINITIONS
// ============================================
define('PROJECT_ROOT', dirname(__DIR__));  // Parent of pages/ folder
define('CONFIG_PATH', PROJECT_ROOT . '/config/');
define('INCLUDES_PATH', PROJECT_ROOT . '/includes/');
define('PAGES_PATH', PROJECT_ROOT . '/pages/');
define('ASSETS_PATH', PROJECT_ROOT . '/assets/');
define('ADMIN_PATH', PROJECT_ROOT . '/admin/');
define('USER_PATH', PROJECT_ROOT . '/user/');

// ============================================
// URL & BASE PATH
// ============================================
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '/Adhunik_Sheti/';

// Auto-detect project folder
$project_folder = '/Adhunik_Sheti/';
if (strpos($script_name, 'Adhunik_Sheti') !== false) {
    $parts = explode('Adhunik_Sheti', $script_name);
    $project_folder = $parts[0] . 'Adhunik_Sheti/';
}

define('BASE_URL', $project_folder);
define('FULL_URL', $protocol . $host . $project_folder);

// ============================================
// SESSION MANAGEMENT
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// SECURITY HEADERS
// ============================================
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// ============================================
// DATABASE CONNECTION
// ============================================
try {
    // Check if db.php exists
    $db_file = CONFIG_PATH . 'db.php';
    if (!file_exists($db_file)) {
        throw new Exception("Database configuration file not found at: $db_file");
    }
    
    require_once $db_file;
    
    // Verify database connection
    if (!isset($db) || !$db->conn) {
        throw new Exception("Database connection failed - check config/db.php credentials");
    }
    
} catch (Exception $e) {
    if (DEBUG_MODE) {
        die("<div style='background:#ffebee;border:2px solid #f44336;padding:20px;margin:20px;border-radius:8px;'>
            <h3 style='color:#c62828;margin-top:0;'>Database Error</h3>
            <p><strong>Message:</strong> " . $e->getMessage() . "</p>
            <p><strong>Project Root:</strong> " . PROJECT_ROOT . "</p>
            <p><strong>Config Path:</strong> " . CONFIG_PATH . "</p>
            <hr>
            <p><strong>Quick Fixes:</strong></p>
            <ol>
                <li>Verify XAMPP MySQL is running</li>
                <li>Check database credentials in config/db.php</li>
                <li>Import database_setup.sql in phpMyAdmin</li>
            </ol>
        </div>");
    } else {
        die("Service temporarily unavailable. Please try again later.");
    }
}

// ============================================
// LANGUAGE CONFIGURATION
// ============================================
try {
    $lang_file = CONFIG_PATH . 'language.php';
    if (file_exists($lang_file)) {
        require_once $lang_file;
    }
} catch (Exception $e) {
    // Language is optional, don't die if it fails
    if (DEBUG_MODE) {
        echo "<!-- Language file error: " . $e->getMessage() . " -->\n";
    }
}

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Safe include with error handling
 */
function safe_include($file_path) {
    if (file_exists($file_path)) {
        include $file_path;
        return true;
    } else {
        if (DEBUG_MODE) {
            echo "<div style='background:#fff3e0;border:1px solid #ff9800;padding:10px;margin:10px;border-radius:5px;'>
                <strong>Warning:</strong> File not found: $file_path
            </div>";
        }
        return false;
    }
}

/**
 * Safe require with error handling
 */
function safe_require($file_path) {
    if (file_exists($file_path)) {
        require $file_path;
        return true;
    } else {
        if (DEBUG_MODE) {
            die("<div style='background:#ffebee;border:2px solid #f44336;padding:20px;margin:20px;border-radius:8px;'>
                <h3 style='color:#c62828;'>Required File Missing</h3>
                <p>File: $file_path</p>
            </div>");
        } else {
            die("Required component not found.");
        }
    }
}

/**
 * Build URL with base path
 */
function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

/**
 * Redirect with base URL
 */
function redirect($path) {
    header("Location: " . url($path));
    exit;
}

/**
 * Get cart count safely
 */
function get_cart_count() {
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        return array_sum($_SESSION['cart']);
    }
    return 0;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if admin is logged in
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// ============================================
// CART INITIALIZATION
// ============================================
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

?>
