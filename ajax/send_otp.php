<?php
/**
 * OTP Handler - Send/Verify/Resend OTP via AJAX
 * Located at: /ajax/send_otp.php
 * 
 * Supports both TEST mode (for development) and LIVE mode (production)
 */

// Include configuration
require_once __DIR__ . '/../includes/config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header first
header('Content-Type: application/json; charset=utf-8');

// Prevent direct access - only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get action from POST
$action = $_POST['action'] ?? '';
$phone = $_POST['phone'] ?? '';

// Validate action
if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Action is required']);
    exit;
}

// Handle different OTP actions
switch ($action) {
    case 'send_otp':
    case 'resend_otp':
        handleSendOTP($phone);
        break;
    
    case 'verify_otp':
        $otp = $_POST['otp'] ?? '';
        handleVerifyOTP($otp);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
}

/**
 * Handle Send/Resend OTP Request
 * Supports both TEST and LIVE modes
 */
function handleSendOTP($phone) {
    global $otp_mode, $test_otp, $otp_expiry_minutes, $otp_log_file;
    
    // Validate phone number
    if (empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }
    
    // Clean phone number (remove non-numeric characters)
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    
    // Validate 10-digit Indian mobile number
    if (strlen($cleanPhone) !== 10 || !preg_match('/^[6-9][0-9]{9}$/', $cleanPhone)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number']);
        exit;
    }
    
    // Generate OTP based on mode
    if ($otp_mode === 'test') {
        // TEST MODE: Use fixed or random OTP
        if (!empty($test_otp)) {
            $otp = $test_otp;
        } else {
            $otp = sprintf('%06d', mt_rand(100000, 999999));
        }
        
        // Store OTP in session
        $_SESSION['otp'] = [
            'code' => $otp,
            'phone' => $cleanPhone,
            'created_at' => time(),
            'attempts' => 0,
            'verified' => false
        ];
        
        // Log OTP to file for debugging
        logOTPToFile($cleanPhone, $otp, 'TEST');
        
        // Return success with OTP visible (test mode only)
        echo json_encode([
            'success' => true,
            'message' => 'Test OTP generated successfully',
            'phone' => $cleanPhone,
            'test_mode' => true,
            'otp' => $otp, // Exposed only in test mode
            'note' => 'This is a test mode. OTP is visible for development.'
        ]);
        
    } else {
        // LIVE MODE: Generate random OTP and send via SMS
        $otp = sprintf('%06d', mt_rand(100000, 999999));
        
        // Store OTP in session
        $_SESSION['otp'] = [
            'code' => $otp,
            'phone' => $cleanPhone,
            'created_at' => time(),
            'attempts' => 0,
            'verified' => false
        ];
        
        // Send OTP via Fast2SMS API
        $sms_sent = sendOTPViaFast2SMS($cleanPhone, $otp);
        
        if ($sms_sent['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'OTP sent successfully! Check your phone.',
                'phone' => $cleanPhone,
                'test_mode' => false
                // Note: OTP is NOT exposed in live mode for security
            ]);
        } else {
            // Log error for debugging
            error_log('Fast2SMS Error: ' . $sms_sent['error']);
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to send OTP: ' . $sms_sent['error']
            ]);
        }
    }
    
    exit;
}

/**
 * Send SMS via Fast2SMS API using cURL
 * Only used in LIVE mode
 */
function sendOTPViaFast2SMS($phone, $otp) {
    global $fast2sms_api_key;
    
    // Check if API key is configured
    if (empty($fast2sms_api_key) || $fast2sms_api_key === 'YOUR_FAST2SMS_API_KEY_HERE') {
        error_log('ERROR: Fast2SMS API key not configured.');
        return ['success' => false, 'error' => 'SMS service not configured. Please contact admin.'];
    }
    
    // Prepare message
    $message = "Your OTP for Adhunik Sheti is: {$otp}. Valid for 5 minutes. Do not share this code.";
    
    // Fast2SMS API endpoint
    $url = 'https://www.fast2sms.com/dev/bulkV2';
    
    // Prepare POST fields
    $postFields = [
        'route' => 'q',
        'message' => $message,
        'language' => 'english',
        'flash' => 0,
        'numbers' => $phone
    ];
    
    // Initialize cURL
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => http_build_query($postFields),
        CURLOPT_HTTPHEADER => [
            'authorization: ' . $fast2sms_api_key,
            'Content-Type: => application/x-www-form-urlencoded',
            'cache-control: no-cache'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    
    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    
    // Close cURL
    curl_close($ch);
    
    // Check for cURL errors
    if ($curlError) {
        error_log('cURL Error: ' . $curlError);
        return ['success' => false, 'error' => 'Connection failed: ' . $curlError];
    }
    
    // Check HTTP status
    if ($httpCode !== 200) {
        error_log('HTTP Error: ' . $httpCode);
        return ['success' => false, 'error' => 'Server returned HTTP ' . $httpCode];
    }
    
    // Parse API response
    $apiResponse = json_decode($response, true);
    
    // Log response for debugging
    error_log('Fast2SMS Response: ' . $response);
    
    // Check API response
    if (isset($apiResponse['return']) && $apiResponse['return'] === true) {
        return ['success' => true, 'error' => null];
    } else {
        $errorMsg = isset($apiResponse['message']) ? $apiResponse['message'] : 'SMS API error';
        return ['success' => false, 'error' => $errorMsg];
    }
}

/**
 * Log OTP to file for test mode debugging
 */
function logOTPToFile($phone, $otp, $mode) {
    global $otp_log_file;
    
    // Create logs directory if it doesn't exist
    $logDir = dirname($otp_log_file);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] Mode: $mode | Phone: $phone | OTP: $otp\n";
    
    // Append to log file
    file_put_contents($otp_log_file, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Handle Verify OTP Request
 */
function handleVerifyOTP($entered_otp) {
    global $max_attempts, $otp_expiry_minutes;
    // Check if OTP exists in session
    if (!isset($_SESSION['otp'])) {
        echo json_encode([
            'success' => false, 
            'verified' => false,
            'message' => 'OTP expired or not found. Please request a new OTP.'
        ]);
        exit;
    }
    
    $stored_otp = $_SESSION['otp'];
    
    // Check if already verified
    if ($stored_otp['verified']) {
        echo json_encode([
            'success' => true,
            'verified' => true,
            'message' => 'Phone number already verified!'
        ]);
        exit;
    }
    
    // Check if OTP is expired
    if (time() - $stored_otp['created_at'] > ($otp_expiry_minutes * 60)) {
        unset($_SESSION['otp']);
        echo json_encode([
            'success' => false,
            'verified' => false,
            'message' => 'OTP has expired. Please request a new OTP.'
        ]);
        exit;
    }
    
    // Increment attempt counter
    $_SESSION['otp']['attempts']++;
    
    // Check max attempts
    if ($_SESSION['otp']['attempts'] > $max_attempts) {
        unset($_SESSION['otp']);
        echo json_encode([
            'success' => false,
            'verified' => false,
            'message' => 'Too many failed attempts. Please request a new OTP.'
        ]);
        exit;
    }
    
    // Verify OTP
    if ($entered_otp === $stored_otp['code']) {
        // Mark as verified
        $_SESSION['otp']['verified'] = true;
        
        // Store verified phone in session for checkout
        $_SESSION['verified_phone'] = $stored_otp['phone'];
        
        echo json_encode([
            'success' => true,
            'verified' => true,
            'message' => 'Phone number verified successfully!'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'verified' => false,
            'message' => 'Invalid OTP. Please try again. (' . $_SESSION['otp']['attempts'] . '/' . $max_attempts . ' attempts)'
        ]);
    }
    exit;
}
