<?php
/**
 * OTP Handler for Phone Verification
 * Handles OTP generation, sending, and verification
 */

session_start();
ob_start();

header('Content-Type: application/json');

// Include database config
require_once $_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/config/db.php';

// Include OTP settings (provider, keys)
$otpConfigPath = $_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/config/otp_config.php';
$otpConfig = file_exists($otpConfigPath) ? include $otpConfigPath : [];

$response = ['success' => false, 'message' => ''];

// Action to perform
$action = $_POST['action'] ?? '';
$phone = isset($_POST['phone']) ? preg_replace('/[^0-9]/', '', $_POST['phone']) : '';

// Validate phone number (India - 10 digits)
if (!empty($phone) && strlen($phone) !== 10) {
    echo json_encode(['success' => false, 'message' => 'Invalid phone number. Please enter 10 digits.']);
    exit;
}

if ($action === 'send_otp') {
    // Generate 6-digit OTP
    $otp = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
    
    // Store OTP in session with timestamp (expires in 5 minutes)
    $_SESSION['otp'] = [
        'code' => $otp,
        'phone' => $phone,
        'created_at' => time(),
        'attempts' => 0,
        'verified' => false
    ];
    
    // Attempt to send OTP via SMS API
    $sms_sent = sendOTPViaSMS($phone, $otp);
    
    if ($sms_sent) {
        echo json_encode([
            'success' => true,
            'message' => 'OTP sent successfully!',
            'phone' => $phone
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send OTP. Please try again or contact support.'
        ]);
    }
    exit;
}

else if ($action === 'verify_otp') {
    // Get entered OTP
    $entered_otp = $_POST['otp'] ?? '';
    
    // Check if OTP exists in session
    if (!isset($_SESSION['otp'])) {
        echo json_encode(['success' => false, 'message' => 'No OTP request found. Please request a new OTP.']);
        exit;
    }
    
    $otp_data = $_SESSION['otp'];
    
    // Check if OTP has expired (5 minutes)
    if (time() - $otp_data['created_at'] > 300) {
        unset($_SESSION['otp']);
        echo json_encode(['success' => false, 'message' => 'OTP expired. Please request a new OTP.']);
        exit;
    }
    
    // Check attempt limit (max 5 attempts)
    if ($otp_data['attempts'] >= 5) {
        unset($_SESSION['otp']);
        echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts. Please request a new OTP.']);
        exit;
    }
    
    // Verify OTP
    if ($entered_otp === $otp_data['code']) {
        $_SESSION['otp']['verified'] = true;
        $_SESSION['phone_verified'] = true;
        $_SESSION['verified_phone'] = $otp_data['phone'];
        
        echo json_encode([
            'success' => true,
            'message' => 'Phone number verified successfully!',
            'verified' => true
        ]);
    } else {
        // Increment attempts
        $_SESSION['otp']['attempts']++;
        $remaining = 5 - $_SESSION['otp']['attempts'];
        
        echo json_encode([
            'success' => false,
            'message' => "Incorrect OTP. You have $remaining attempts left.",
            'attempts_left' => $remaining
        ]);
    }
    exit;
}

else if ($action === 'resend_otp') {
    // Check if user can resend (cooldown: 30 seconds)
    if (isset($_SESSION['otp']) && isset($_SESSION['otp']['resend_at'])) {
        if (time() < $_SESSION['otp']['resend_at']) {
            $wait_seconds = $_SESSION['otp']['resend_at'] - time();
            echo json_encode([
                'success' => false,
                'message' => "Please wait $wait_seconds seconds before resending OTP."
            ]);
            exit;
        }
    }
    
    // Generate new OTP
    $otp = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
    
    $_SESSION['otp'] = [
        'code' => $otp,
        'phone' => $_SESSION['otp']['phone'] ?? $phone,
        'created_at' => time(),
        'resend_at' => time() + 30,
        'attempts' => 0,
        'verified' => false
    ];
    
    // Send OTP
    $phone = $_SESSION['otp']['phone'];
    $sms_sent = sendOTPViaSMS($phone, $otp);
    
    if ($sms_sent || isDevelopmentMode()) {
        if (isDevelopmentMode()) {
            $_SESSION['otp']['dev_otp'] = $otp;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'OTP resent successfully!',
            'dev_otp' => isDevelopmentMode() ? $otp : null
        ]);
    } else {
        $_SESSION['otp']['dev_otp'] = $otp;
        echo json_encode([
            'success' => true,
            'message' => 'OTP resent!',
            'dev_otp' => $otp
        ]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
exit;


/**
 * Send OTP via Fast2SMS API
 */
function sendOTPViaSMS($phone, $otp) {
    global $otpConfig;
    if (isDevelopmentMode()) return false; // Don't send SMS in dev mode

    if (!isset($otpConfig['provider']) || $otpConfig['provider'] !== 'fast2sms') return false;
    $api_key = $otpConfig['fast2sms']['api_key'] ?? '';
    if (!$api_key) return false;

    $message = urlencode("Your OTP for Adhunik Sheti is $otp. Valid for 5 minutes. Do not share with anyone.");
    $url = "https://www.fast2sms.com/dev/bulkV2?authorization=$api_key&route=otp&sender_id=FSTSMS&message=$message&language=english&flash=0&numbers=$phone&variables_values=$otp";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "authorization: $api_key",
        "cache-control: no-cache"
    ]);
    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || !$response) return false;
    $json = json_decode($response, true);
    return isset($json['return']) && $json['return'] == true;
}

/**
 * Check if in development mode
 */
function isDevelopmentMode() {
    return strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
           strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false;
}
?>
