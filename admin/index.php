<?php
/**
 * Admin Index - Redirect to Dashboard
 */

// Include database configuration
require_once $_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/includes/admin_auth.php';

// Start session
session_start();

// Check if admin is logged in
requireAdminAuth();

// Redirect to dashboard
header('Location: dashboard.php');
exit;
?>


