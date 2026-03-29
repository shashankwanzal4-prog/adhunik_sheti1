<?php
/**
 * User Authentication Helper Functions
 * Handles user registration, login, logout, and session management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once dirname(dirname(__FILE__)) . '/config/db.php';

/**
 * Check if user is logged in
 * @return bool True if user is logged in, false otherwise
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
}

/**
 * Get current logged-in user data
 * @return array|null User data if logged in, null otherwise
 */
function getCurrentUser() {
    if (!isUserLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'phone' => $_SESSION['user_phone'] ?? null,
    ];
}

/**
 * Register a new user
 * @param string $name User's full name
 * @param string $email User's email
 * @param string $password User's password
 * @param string $phone User's phone number (optional)
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function registerUser($name, $email, $password, $phone = '') {
    global $db;
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'message' => implode(', ', $errors),
            'user_id' => null
        ];
    }
    
    // Check if email already exists
    $email_escaped = $db->escape($email);
    $result = $db->query("SELECT id FROM users WHERE email = '$email_escaped'");
    
    if ($result && $result->num_rows > 0) {
        return [
            'success' => false,
            'message' => 'Email already registered. Please login or use a different email.',
            'user_id' => null
        ];
    }
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Prepare data for insertion
    $name = $db->escape($name);
    $phone = $db->escape($phone);
    
    // Insert user into database
    $sql = "INSERT INTO users (name, email, password, phone) VALUES ('$name', '$email_escaped', '$password_hash', '$phone')";
    
    if ($db->query($sql)) {
        $user_id = $db->insert_id();
        return [
            'success' => true,
            'message' => 'Registration successful! Please login.',
            'user_id' => $user_id
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Registration failed. Please try again.',
            'user_id' => null
        ];
    }
}

/**
 * Login user with email and password
 * @param string $email User's email
 * @param string $password User's password
 * @return array ['success' => bool, 'message' => string]
 */
function loginUser($email, $password) {
    global $db;
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        return [
            'success' => false,
            'message' => 'Email and password are required'
        ];
    }
    
    // Escape and query
    $email_escaped = $db->escape($email);
    $result = $db->query("SELECT * FROM users WHERE email = '$email_escaped'");
    
    if (!$result || $result->num_rows === 0) {
        return [
            'success' => false,
            'message' => 'Invalid email or password'
        ];
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Invalid email or password'
        ];
    }
    
    // Set session variables
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_phone'] = $user['phone'];
    
    return [
        'success' => true,
        'message' => 'Login successful!'
    ];
}

/**
 * Logout user
 * @return void
 */
function logoutUser() {
    // Unset all session variables
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    unset($_SESSION['user_email']);
    unset($_SESSION['user_phone']);
    
    // Destroy session
    session_destroy();
}

/**
 * Update user profile
 * @param int $user_id User ID
 * @param array $data User data to update
 * @return array ['success' => bool, 'message' => string]
 */
function updateUserProfile($user_id, $data) {
    global $db;
    
    $updates = [];
    
    if (!empty($data['name'])) {
        $updates[] = "name = '" . $db->escape($data['name']) . "'";
    }
    
    if (!empty($data['phone'])) {
        $updates[] = "phone = '" . $db->escape($data['phone']) . "'";
    }
    
    if (empty($updates)) {
        return [
            'success' => false,
            'message' => 'No data to update'
        ];
    }
    
    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = " . intval($user_id);
    
    if ($db->query($sql)) {
        // Update session variables
        if (!empty($data['name'])) {
            $_SESSION['user_name'] = $data['name'];
        }
        if (!empty($data['phone'])) {
            $_SESSION['user_phone'] = $data['phone'];
        }
        
        return [
            'success' => true,
            'message' => 'Profile updated successfully'
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Failed to update profile'
        ];
    }
}

/**
 * Change user password
 * @param int $user_id User ID
 * @param string $old_password Current password
 * @param string $new_password New password
 * @return array ['success' => bool, 'message' => string]
 */
function changeUserPassword($user_id, $old_password, $new_password) {
    global $db;
    
    // Get current password from database
    $result = $db->query("SELECT password FROM users WHERE id = " . intval($user_id));
    
    if (!$result || $result->num_rows === 0) {
        return [
            'success' => false,
            'message' => 'User not found'
        ];
    }
    
    $user = $result->fetch_assoc();
    
    // Verify old password
    if (!password_verify($old_password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Current password is incorrect'
        ];
    }
    
    // Validate new password
    if (empty($new_password) || strlen($new_password) < 6) {
        return [
            'success' => false,
            'message' => 'New password must be at least 6 characters'
        ];
    }
    
    // Hash new password and update
    $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
    $sql = "UPDATE users SET password = '$password_hash' WHERE id = " . intval($user_id);
    
    if ($db->query($sql)) {
        return [
            'success' => true,
            'message' => 'Password changed successfully'
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Failed to change password'
        ];
    }
}

/**
 * Get user by ID
 * @param int $user_id User ID
 * @return array|null User data or null if not found
 */
function getUserById($user_id) {
    global $db;
    
    $result = $db->query("SELECT id, name, email, phone, created_at FROM users WHERE id = " . intval($user_id));
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Get user's orders
 * @param int $user_id User ID
 * @param int $limit Number of orders to fetch
 * @return array Array of orders
 */
function getUserOrders($user_id, $limit = 10) {
    global $db;
    
    $result = $db->query("
        SELECT * FROM orders 
        WHERE user_id = " . intval($user_id) . "
        ORDER BY created_at DESC
        LIMIT " . intval($limit)
    );
    
    $orders = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    
    return $orders;
}
