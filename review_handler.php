<?php
/**
 * Review Handler
 * Handles customer review submissions
 */

session_start();

// Include database configuration
require_once $_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/config/db.php';

// Initialize response
$response = [
    'success' => false,
    'message' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    // Validate required fields
    if (empty($name) || empty($rating) || empty($message)) {
        $_SESSION['review_error'] = 'Please fill all required fields';
        header('Location: ' . $_SERVER['HTTP_REFERER'] . '#reviews');
        exit;
    }
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $_SESSION['review_error'] = 'Rating must be between 1 and 5';
        header('Location: ' . $_SERVER['HTTP_REFERER'] . '#reviews');
        exit;
    }
    
    // Validate email if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['review_error'] = 'Invalid email address';
        header('Location: ' . $_SERVER['HTTP_REFERER'] . '#reviews');
        exit;
    }
    
    // Sanitize inputs
    $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    
    // Insert into database
    $db = new Database();
    $conn = $db->conn;
    
    $sql = "INSERT INTO reviews (name, email, rating, message, approved) 
            VALUES (?, ?, ?, ?, 1)";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param('ssds', $name, $email, $rating, $message);
        
        if ($stmt->execute()) {
            $_SESSION['review_success'] = 'Thank you! Your review has been submitted successfully.';
            $response['success'] = true;
            $response['message'] = 'Review submitted successfully!';
        } else {
            $_SESSION['review_error'] = 'Error submitting review. Please try again.';
            $response['message'] = 'Database error: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $_SESSION['review_error'] = 'Error preparing statement.';
        $response['message'] = 'Database error: ' . $conn->error;
    }
    
    // Redirect back to page
    header('Location: ' . $_SERVER['HTTP_REFERER'] . '#reviews');
    exit;
} else {
    $_SESSION['review_error'] = 'Invalid request method.';
    header('Location: index.php#reviews');
    exit;
}
?>
