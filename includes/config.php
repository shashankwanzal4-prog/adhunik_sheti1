<?php
/**
 * Configuration file for OTP System
 * Location: /includes/config.php
 * 
 * OTP Mode Settings:
 * - 'test': Development mode, OTP displayed on screen, no SMS sent
 * - 'live': Production mode, SMS sent via Fast2SMS API
 */

// OTP Mode: 'test' or 'live'
$otp_mode = 'test'; // Change to 'live' for production

// Test Mode Settings
$test_otp = '123456'; // Fixed OTP for testing (or set to null for random)

// Fast2SMS API Configuration (for LIVE mode)
$fast2sms_api_key = 'YOUR_FAST2SMS_API_KEY_HERE'; // Replace with actual API key

// OTP Settings
$otp_expiry_minutes = 5;
$max_attempts = 5;

// Log file path (for test mode)
$otp_log_file = __DIR__ . '/../logs/otp_log.txt';

/**
 * Check if OTP mode is test
 * @return bool
 */
function isTestMode() {
    global $otp_mode;
    return $otp_mode === 'test';
}

/**
 * Check if OTP mode is live
 * @return bool
 */
function isLiveMode() {
    global $otp_mode;
    return $otp_mode === 'live';
}
