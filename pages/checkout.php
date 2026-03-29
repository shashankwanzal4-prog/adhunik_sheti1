<?php
/**
 * Checkout Page - Step 2 of 3-Step Checkout Process
 * Collects customer information and order details
 */

// Enable output buffering to prevent headers already sent error
ob_start();

// Load unified configuration (handles: error reporting, database, session, paths)
require_once __DIR__ . '/../config.php';

// Include OTP configuration
require_once __DIR__ . '/../includes/config.php';

// Include user authentication
require_once INCLUDES_PATH . 'user_auth.php';

// Check if cart is empty - redirect BEFORE any output
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: ' . BASE_URL . 'pages/cart.php');
    ob_end_clean();
    exit;
}

// Get cart items and calculate total
$cart_items = [];
$total_amount = 0;

if (!empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $ids_string = implode(',', $product_ids);
    
    $result = $db->query("SELECT * FROM products WHERE id IN ($ids_string) AND status = 'active'");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $quantity = $_SESSION['cart'][$row['id']];
            $subtotal = $row['price'] * $quantity;
            $total_amount += $subtotal;
            
            $cart_items[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'price' => $row['price'],
                'image' => $row['image'],
                'quantity' => $quantity,
                'subtotal' => $subtotal
            ];
        }
    }
}

// Track OTP verification status, defaulting to session values
$session_phone_verified = isset($_SESSION['phone_verified']) && $_SESSION['phone_verified'] === true;
$session_verified_phone = str_replace([' ', '-', '(', ')'], '', $_SESSION['verified_phone'] ?? '');
$phone_verified = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $customer_phone_clean = str_replace([' ', '-', '(', ')'], '', $customer_phone);
    
    // Basic validation
    $errors = [];
    if (empty($customer_name)) $errors[] = 'Name is required';
    if (empty($customer_phone)) $errors[] = 'Phone number is required';
    if (empty($customer_address)) $errors[] = 'Address is required';
    if (empty($payment_method)) $errors[] = 'Payment method is required';
    
    // Check if phone is verified via OTP and matches submitted phone number
    $phone_verified = $session_phone_verified && $customer_phone_clean === $session_verified_phone;
    if (!$phone_verified) {
        $errors[] = 'Please verify your phone number with OTP before placing the order.';
    }
    
    if (empty($errors)) {
        // Generate order number
        $order_number = 'AKB' . date('Y') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Get user_id if logged in
        $user_id = null;
        if (isUserLoggedIn()) {
            $current_user = getCurrentUser();
            $user_id = $current_user['id'];
        }
        
        // Insert order into database
        $order_sql = "INSERT INTO orders (order_number, user_id, customer_name, customer_email, customer_phone, customer_address, total_amount, payment_method, notes) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($order_sql);
        $stmt->bind_param("sissssdss", $order_number, $user_id, $customer_name, $customer_email, $customer_phone, $customer_address, $total_amount, $payment_method, $notes);
        
        if ($stmt->execute()) {
            $order_id = $db->insert_id();
            
            // Insert order items and reduce stock
            foreach ($cart_items as $item) {
                // Insert order item
                $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal) 
                             VALUES (?, ?, ?, ?, ?, ?)";
                $item_stmt = $db->prepare($item_sql);
                $item_stmt->bind_param("isiddd", $order_id, $item['id'], $item['name'], $item['quantity'], $item['price'], $item['subtotal']);
                $item_stmt->execute();
                
                // Reduce product stock
                $update_stock_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?";
                $stock_stmt = $db->prepare($update_stock_sql);
                $stock_stmt->bind_param("isi", $item['quantity'], $item['id'], $item['quantity']);
                $stock_stmt->execute();
            }
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            // Redirect based on payment method
            if ($payment_method === 'online') {
                // Redirect to Razorpay payment page
                header("Location: payment_process.php?order_id=$order_id");
            } else {
                // Redirect to confirmation page for COD/Bank Transfer/UPI
                header("Location: confirmation.php?order_id=$order_id");
            }
            ob_end_clean();
            exit;
        } else {
            $errors[] = 'Failed to place order. Please try again.';
        }
    }
}

// Include payment configuration
require_once '../config/payment_config.php';

// Include header (after all PHP processing and redirects)
require_once '../includes/header.php';
?>

<!-- Checkout Page Header -->
<section class="bg-success text-white py-4">
    <div class="container">
        <div class="row align-items-center">
            <div class="col">
                <h1 class="mb-0">Checkout</h1>
                <p class="mb-0">Step 2 of 3: Review & Personalize</p>
            </div>
            <div class="col-auto">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="../index.php" class="text-white">Home</a></li>
                        <li class="breadcrumb-item"><a href="cart.php" class="text-white">Cart</a></li>
                        <li class="breadcrumb-item active text-white">Checkout</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<!-- Progress Steps -->
<section class="bg-light py-3">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="step-item completed">
                    <div class="step-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="step-text">
                        <small>Select Product</small>
                        <div>Completed</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-item active">
                    <div class="step-icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <div class="step-text">
                        <small>Review & Personalize</small>
                        <div>Current Step</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-item">
                    <div class="step-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="step-text">
                        <small>Pay & Confirm</small>
                        <div>Next</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Checkout Content -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Order Details -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Order Details</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item row align-items-center py-2 border-bottom">
                            <div class="col-md-2">
                                <img src="../assets/images/products/<?php echo $item['image'] ?: 'product-placeholder.jpg'; ?>" 
                                     class="img-fluid rounded" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <small class="text-muted">Quantity: <?php echo $item['quantity']; ?></small>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="fw-bold">₹<?php echo number_format($item['subtotal'], 2); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="mt-3 text-end">
                            <h5 class="text-success">Total: ₹<?php echo number_format($total_amount, 2); ?></h5>
                        </div>
                    </div>
                </div>
                
                <!-- Customer Information Form -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="customer_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                           value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="customer_phone" class="form-label">Phone Number *</label>
                                    <div class="input-group">
                                        <input type="tel" class="form-control" id="customer_phone" name="customer_phone" 
                                               value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>" 
                                               placeholder="10-digit mobile number" pattern="[0-9]{10}" required>
                                        <button class="btn btn-outline-success" type="button" id="send_otp_btn" onclick="sendOTP()">
                                            <i class="fas fa-paper-plane me-2"></i>Send OTP
                                        </button>
                                    </div>
                                    <div class="otp-verification-section mt-3" id="otp_section" style="display: none; border-left: 4px solid #4CAF50; padding-left: 15px;">
                                        <?php if (isTestMode()): ?>
                                        <div class="alert alert-warning mb-3" role="alert">
                                            <i class="fas fa-flask me-2"></i>
                                            <strong>Test Mode Enabled</strong> - OTP will be displayed on screen for development
                                        </div>
                                        <?php endif; ?>
                                        <div class="otp-inputs-group mb-2">
                                            <label for="otp_input" class="form-label small">Enter 6-digit OTP *</label>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <input type="text" class="form-control otp-input" id="otp_input" placeholder="000000" 
                                                       maxlength="6" pattern="[0-9]{6}" inputmode="numeric" style="width: 180px; padding: 10px; font-size: 16px; text-align: center; letter-spacing: 5px; font-weight: bold; border-radius: 10px;">
                                                <button class="btn btn-success" type="button" id="verify_otp_btn" onclick="verifyOTP()" style="padding: 10px 20px;">
                                                    <i class="fas fa-check me-2"></i>Verify
                                                </button>
                                            </div>
                                        </div>
                                        <div class="otp-status-message small mb-2" id="otp_message" style="display: none;"></div>
                                        <div class="otp-resend-group">
                                            <button class="btn btn-sm btn-link p-0" type="button" id="resend_otp_btn" onclick="resendOTP()" style="display: none;">
                                                <i class="fas fa-redo me-1"></i>Resend OTP <span id="resend_timer"></span>
                                            </button>
                                        </div>
                                        <div class="otp-verified-status" id="verified_status" style="display: none; color: #4CAF50;">
                                            <i class="fas fa-check-circle me-2"></i><strong>Phone verified successfully!</strong>
                                        </div>
                                    </div>
                                </div>
                                <!-- Hidden field for OTP verification status -->
                                <input type="hidden" id="phone_verified" name="phone_verified" value="0">
                                <div class="col-12">
                                    <label for="customer_email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="customer_email" name="customer_email" 
                                           value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>">
                                </div>
                                <div class="col-12">
                                    <label for="customer_address" class="form-label">Delivery Address *</label>
                                    <textarea class="form-control" id="customer_address" name="customer_address" rows="3" required><?php echo htmlspecialchars($_POST['customer_address'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="payment_method" class="form-label">Payment Method *</label>
                                    <select class="form-select" id="payment_method" name="payment_method" required onchange="showPaymentInstructions()">
                                        <option value="">Select Payment Method</option>
                                        <option value="online" <?php echo ($_POST['payment_method'] ?? '') === 'online' ? 'selected' : ''; ?>>💳 Online Payment (Card/UPI/NetBanking)</option>
                                        <option value="cash_on_delivery" <?php echo ($_POST['payment_method'] ?? '') === 'cash_on_delivery' ? 'selected' : ''; ?>>💵 Cash on Delivery</option>
                                        <option value="bank_transfer" <?php echo ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : ''; ?>>🏦 Bank Transfer</option>
                                        <option value="upi" <?php echo ($_POST['payment_method'] ?? '') === 'upi' ? 'selected' : ''; ?>>📱 UPI Payment (Manual)</option>
                                    </select>
                                    <small class="text-muted">Online payment is secure and instant</small>
                                </div>
                                
                                <!-- Payment Instructions -->
                                <div class="col-12" id="payment_instructions" style="display: none;">
                                    <div class="alert alert-info">
                                        <h6 class="fw-bold"><i class="fas fa-info-circle me-2"></i>Payment Instructions</h6>
                                        
                                        <!-- Bank Transfer Instructions -->
                                        <div id="bank_instructions" style="display: none;">
                                            <p class="mb-2">Please transfer the amount to the following bank account:</p>
                                            <table class="table table-sm table-borderless mb-0">
                                                <tr><td><strong>Bank Name:</strong></td><td><?php echo PAYMENT_CONFIG['bank_transfer']['bank_name']; ?></td></tr>
                                                <tr><td><strong>Account Name:</strong></td><td><?php echo PAYMENT_CONFIG['bank_transfer']['account_name']; ?></td></tr>
                                                <tr><td><strong>Account Number:</strong></td><td><?php echo PAYMENT_CONFIG['bank_transfer']['account_number']; ?></td></tr>
                                                <tr><td><strong>IFSC Code:</strong></td><td><?php echo PAYMENT_CONFIG['bank_transfer']['ifsc_code']; ?></td></tr>
                                                <tr><td><strong>Branch:</strong></td><td><?php echo PAYMENT_CONFIG['bank_transfer']['branch']; ?></td></tr>
                                            </table>
                                            <p class="small text-muted mt-2 mb-0">After payment, please share the screenshot/UTR number in the notes below or contact us at <?php echo PAYMENT_CONFIG['contact']['phone']; ?></p>
                                        </div>
                                        
                                        <!-- UPI Instructions -->
                                        <div id="upi_instructions" style="display: none;">
                                            <p class="mb-2">Scan QR code or use UPI ID to pay:</p>
                                            <div class="row align-items-center">
                                                <div class="col-md-4 text-center">
                                                    <div class="bg-white p-2 rounded border" style="width: 150px; height: 150px; display: flex; align-items: center; justify-content: center;">
                                                        <?php if (file_exists(PAYMENT_CONFIG['upi']['qr_code_path'])): ?>
                                                            <img src="<?php echo $base_path . PAYMENT_CONFIG['upi']['qr_code_path']; ?>" alt="UPI QR Code" style="max-width: 100%; max-height: 100%;">
                                                        <?php else: ?>
                                                            <div class="text-center">
                                                                <i class="fas fa-qrcode fa-4x text-success mb-2"></i>
                                                                <p class="small text-muted mb-0">UPI QR</p>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-8">
                                                    <p class="mb-1"><strong>UPI ID:</strong></p>
                                                    <p class="h5 text-success mb-2"><?php echo PAYMENT_CONFIG['upi']['upi_id']; ?></p>
                                                    <p class="mb-1"><strong>Amount:</strong> ₹<?php echo number_format($total_amount, 2); ?></p>
                                                    <p class="small text-muted">After payment, please share the UTR/Transaction ID in the notes below.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <label for="notes" class="form-label">Additional Notes / Payment Reference (Optional)</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="For UPI/Bank transfer: Enter transaction ID or UTR number"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex flex-wrap gap-2 justify-content-between">
                                        <a href="cart.php" class="btn btn-outline-secondary btn-mobile-full">
                                            <i class="fas fa-arrow-left me-2"></i>Back to Cart
                                        </a>
                                        <button type="submit" class="btn btn-success btn-lg btn-mobile-full" id="place_order_btn" <?php echo $phone_verified ? '' : 'disabled'; ?>>
                                            <i class="fas fa-check me-2"></i>Place Order
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>₹<?php echo number_format($total_amount / 1.18, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (18%):</span>
                            <span>₹<?php echo number_format($total_amount - ($total_amount / 1.18), 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Delivery:</span>
                            <span class="text-success">FREE</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <h5 class="mb-0">Total:</h5>
                            <h5 class="mb-0 text-success">₹<?php echo number_format($total_amount, 2); ?></h5>
                        </div>
                        
                        <!-- Delivery Info -->
                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Estimated Delivery:</strong> 3-5 business days
                        </div>
                        
                        <!-- Security Badge -->
                        <div class="text-center">
                            <div class="mb-2">
                                <i class="fas fa-shield-alt fa-2x text-success"></i>
                            </div>
                            <small class="text-muted">
                                Secure Checkout<br>
                                Your information is protected
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function showPaymentInstructions() {
    var paymentMethod = document.getElementById('payment_method').value;
    var instructionsDiv = document.getElementById('payment_instructions');
    var bankInstructions = document.getElementById('bank_instructions');
    var upiInstructions = document.getElementById('upi_instructions');
    
    if (paymentMethod === 'bank_transfer' || paymentMethod === 'upi') {
        instructionsDiv.style.display = 'block';
        
        if (paymentMethod === 'bank_transfer') {
            bankInstructions.style.display = 'block';
            upiInstructions.style.display = 'none';
        } else if (paymentMethod === 'upi') {
            bankInstructions.style.display = 'none';
            upiInstructions.style.display = 'block';
        }
    } else {
        // Hide instructions for online and COD
        instructionsDiv.style.display = 'none';
        bankInstructions.style.display = 'none';
        upiInstructions.style.display = 'none';
    }
}

// Run on page load to show instructions if a method is already selected
document.addEventListener('DOMContentLoaded', function() {
    showPaymentInstructions();

    const placeOrderBtn = document.getElementById('place_order_btn');

    if (<?php echo $phone_verified ? 'true' : 'false'; ?>) {
        const otpSection = document.getElementById('otp_section');
        const verifiedStatus = document.getElementById('verified_status');
        const otpInput = document.getElementById('otp_input');
        const otpInputsGroup = document.querySelector('.otp-inputs-group');
        const resendBtn = document.getElementById('resend_otp_btn');

        if (otpSection) otpSection.style.display = 'block';
        if (verifiedStatus) verifiedStatus.style.display = 'block';
        if (otpInput) otpInput.style.display = 'none';
        if (otpInputsGroup) otpInputsGroup.style.display = 'none';
        if (resendBtn) resendBtn.style.display = 'none';
        if (placeOrderBtn) placeOrderBtn.disabled = false;
    }
    
    // Handle OTP input auto-submit on 6 digits
    const otpInput = document.getElementById('otp_input');
    if (otpInput) {
        otpInput.addEventListener('input', function() {
            if (this.value.length === 6 && /^\d{6}$/.test(this.value)) {
                setTimeout(() => {
                    verifyOTP();
                }, 300);
            }
        });
    }
});

// ==================== OTP VERIFICATION FUNCTIONS ====================

/**
 * Send OTP to user's phone number
 */
function sendOTP() {
    const phoneInput = document.getElementById('customer_phone');
    const phone = phoneInput.value.trim();
    
    if (!phone) {
        showOTPError('Please enter a phone number');
        return false;
    }
    
    // Validate phone number (10 digits for India)
    const phoneRegex = /^[0-9]{10}$/;
    const cleanPhone = phone.replace(/[^0-9]/g, '');
    
    if (!phoneRegex.test(cleanPhone)) {
        showOTPError('Please enter a valid 10-digit phone number');
        return false;
    }
    
    // Disable button and show loading state
    const sendBtn = document.getElementById('send_otp_btn');
    const originalText = sendBtn.innerHTML;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
    
    console.log('Sending OTP request to:', '../ajax/send_otp.php');
    console.log('Phone:', cleanPhone);
    
    // Use XMLHttpRequest for better reliability
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../ajax/send_otp.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.timeout = 10000; // 10 second timeout
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            console.log('XHR completed. Status:', xhr.status);
            
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    console.log('Data received:', data);
                    console.log('data.success value:', data.success);
                    console.log('data.success type:', typeof data.success);
                    
                    if (data.success === true) {
                        console.log('Success path - showing OTP section');
                        // Show OTP input section
                        var otpSection = document.getElementById('otp_section');
                        otpSection.style.display = 'block';
                        otpSection.classList.add('active');
                        
                        // Show success message
                        if (data.test_mode && data.otp) {
                            // Test mode - show OTP
                            showOTPSuccess('Test OTP: ' + data.otp + ' (Test Mode)');
                        } else {
                            showOTPSuccess('OTP sent successfully! Check your phone.');
                        }
                        
                        // Focus on OTP input
                        setTimeout(function() {
                            document.getElementById('otp_input').focus();
                        }, 300);
                        
                        // Enable resend button after 30 seconds
                        startResendTimer();
                    } else {
                        console.log('Error path - data.success is not true');
                        showOTPError(data.message || 'Failed to send OTP');
                        sendBtn.disabled = false;
                        sendBtn.innerHTML = originalText;
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    showOTPError('Invalid response from server');
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = originalText;
                }
            } else {
                console.error('Server error:', xhr.status, xhr.statusText);
                showOTPError('Server error: ' + xhr.status);
                sendBtn.disabled = false;
                sendBtn.innerHTML = originalText;
            }
        }
    };
    
    xhr.onerror = function() {
        console.error('Network error');
        showOTPError('Network error. Please try again.');
        sendBtn.disabled = false;
        sendBtn.innerHTML = originalText;
    };
    
    xhr.ontimeout = function() {
        console.error('Request timeout');
        showOTPError('Request timed out. Please try again.');
        sendBtn.disabled = false;
        sendBtn.innerHTML = originalText;
    };
    
    var postData = 'action=send_otp&phone=' + encodeURIComponent(cleanPhone);
    console.log('Sending POST data:', postData);
    xhr.send(postData);
}

/**
 * Verify OTP entered by user
 */
function verifyOTP() {
    const otpInput = document.getElementById('otp_input');
    const otp = otpInput.value.trim();
    
    if (!otp || otp.length !== 6) {
        showOTPError('Please enter a 6-digit OTP');
        return false;
    }
    
    // Validate OTP is numeric
    if (!/^\d{6}$/.test(otp)) {
        showOTPError('OTP must contain only numbers');
        return false;
    }
    
    // Disable button and show loading state
    const verifyBtn = document.getElementById('verify_otp_btn');
    const originalText = verifyBtn.innerHTML;
    verifyBtn.disabled = true;
    verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';
    
    // Use XMLHttpRequest for better reliability
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../ajax/send_otp.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.timeout = 10000; // 10 second timeout
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            console.log('XHR completed. Status:', xhr.status);
            
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    console.log('Data received:', data);
                    
                    if (data.success && data.verified) {
                        // Hide OTP input section
                        var otpSection = document.getElementById('otp_section');
                        
                        // Show verified status
                        document.getElementById('verified_status').style.display = 'block';
                        document.getElementById('otp_input').style.display = 'none';
                        document.querySelector('.otp-inputs-group').style.display = 'none';
                        document.getElementById('resend_otp_btn').style.display = 'none';
                        
                        showOTPSuccess('✓ Phone verified successfully!');
                        
                        // Set verification flag
                        document.getElementById('phone_verified').value = '1';
                        
                        // Enable place order button
                        var placeOrderBtn = document.querySelector('button[type="submit"]');
                        if (placeOrderBtn) {
                            placeOrderBtn.disabled = false;
                        }
                    } else {
                        showOTPError(data.message || 'Invalid OTP. Please try again.');
                        verifyBtn.disabled = false;
                        verifyBtn.innerHTML = originalText;
                        otpInput.focus();
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    showOTPError('Invalid response from server');
                    verifyBtn.disabled = false;
                    verifyBtn.innerHTML = originalText;
                }
            } else {
                console.error('Server error:', xhr.status, xhr.statusText);
                showOTPError('Server error: ' + xhr.status);
                verifyBtn.disabled = false;
                verifyBtn.innerHTML = originalText;
            }
        }
    };
    
    xhr.onerror = function() {
        console.error('Network error');
        showOTPError('Network error. Please try again.');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = originalText;
    };
    
    xhr.ontimeout = function() {
        console.error('Request timeout');
        showOTPError('Request timed out. Please try again.');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = originalText;
    };
    
    var postData = 'action=verify_otp&otp=' + encodeURIComponent(otp);
    console.log('Sending POST data:', postData);
    xhr.send(postData);
}

/**
 * Resend OTP with cooldown timer
 */
function resendOTP() {
    const phoneInput = document.getElementById('customer_phone');
    const phone = phoneInput.value.trim();
    const cleanPhone = phone.replace(/[^0-9]/g, '');
    
    const resendBtn = document.getElementById('resend_otp_btn');
    const originalText = resendBtn.innerHTML;
    resendBtn.disabled = true;
    
    // Use XMLHttpRequest for better reliability
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../ajax/send_otp.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.timeout = 10000; // 10 second timeout
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            console.log('Resend XHR completed. Status:', xhr.status);
            
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    console.log('Resend data received:', data);
                    
                    if (data.success === true) {
                        if (data.test_mode && data.otp) {
                            showOTPSuccess('Test OTP resent: ' + data.otp + ' (Test Mode)');
                        } else {
                            showOTPSuccess('OTP resent! Check your phone.');
                        }
                        
                        // Clear OTP input
                        document.getElementById('otp_input').value = '';
                        document.getElementById('otp_input').focus();
                        
                        // Restart timer
                        startResendTimer();
                    } else {
                        showOTPError(data.message || 'Failed to resend OTP');
                        resendBtn.disabled = false;
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    showOTPError('Invalid response from server');
                    resendBtn.disabled = false;
                }
            } else {
                console.error('Server error:', xhr.status, xhr.statusText);
                showOTPError('Server error: ' + xhr.status);
                resendBtn.disabled = false;
            }
        }
    };
    
    xhr.onerror = function() {
        console.error('Network error');
        showOTPError('Network error. Please try again.');
        resendBtn.disabled = false;
    };
    
    xhr.ontimeout = function() {
        console.error('Request timeout');
        showOTPError('Request timed out. Please try again.');
        resendBtn.disabled = false;
    };
    
    var postData = 'action=resend_otp&phone=' + encodeURIComponent(cleanPhone);
    console.log('Sending resend POST data:', postData);
    xhr.send(postData);
}

/**
 * Start resend timer (30 seconds cooldown)
 */
function startResendTimer() {
    const resendBtn = document.getElementById('resend_otp_btn');
    const timer = document.getElementById('resend_timer');
    let seconds = 30;
    
    resendBtn.style.display = 'inline';
    resendBtn.disabled = true;
    resendBtn.textContent = 'Resend OTP';
    
    const interval = setInterval(() => {
        seconds--;
        timer.textContent = `(${seconds}s)`;
        
        if (seconds <= 0) {
            clearInterval(interval);
            resendBtn.disabled = false;
            timer.textContent = '';
        }
    }, 1000);
}

/**
 * Show OTP success message
 */
function showOTPSuccess(message) {
    const messageDiv = document.getElementById('otp_message');
    messageDiv.className = 'otp-status-message success';
    messageDiv.innerHTML = `<i class="fas fa-check-circle"></i><span>${message}</span>`;
    messageDiv.style.display = 'flex';
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        messageDiv.style.display = 'none';
    }, 5000);
}

/**
 * Show OTP error message
 */
function showOTPError(message) {
    const messageDiv = document.getElementById('otp_message');
    messageDiv.className = 'otp-status-message error';
    messageDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i><span>${message}</span>`;
    messageDiv.style.display = 'flex';
}

</script>

<?php
// Include footer
require_once '../includes/footer.php';
?>
