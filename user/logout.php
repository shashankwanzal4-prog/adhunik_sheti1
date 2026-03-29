<?php
/**
 * User Logout Handler
 * Destroys user session and redirects to home
 */

session_start();
session_destroy();
require_once $_SERVER['DOCUMENT_ROOT'] . (defined('BASE_URL') ? BASE_URL : '/') . 'includes/user_auth.php';

// Logout the user
logoutUser();

// Redirect to home page with success message
header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/') . 'index.php?logout=success');
exit;
