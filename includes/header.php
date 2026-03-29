<?php
/**
 * Header Component for Adhunik Krushi Bhandar
 * Contains navigation, cart, and common header elements
 */

// Load centralized configuration (includes error reporting, paths, database, language)
require_once __DIR__ . '/../config.php';

// Get cart item count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

// Get current language for display
$current_lang = $lang->getCurrentLanguage();
$current_lang_name = $lang->getLanguageName();

// Helper function to build language switch URL preserving existing parameters
function getLanguageUrl($lang_code) {
    $params = $_GET;
    $params['lang'] = $lang_code;
    return '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adhunik Krushi Bhandar - Empowering Farmers with Quality Agro Products</title>
    <meta name="description" content="Adhunik Krushi Bhandar - Your trusted partner for quality agricultural products, insecticides, fungicides, and farming solutions.">
    <meta name="keywords" content="agriculture, farming, insecticide, fungicide, PGR, organic farming, krushi bhandar">
    
    <!-- Google Fonts Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css"/>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=<?php echo time(); ?>">
    
    <!-- Fix: Force AOS elements to be visible if JS fails -->
    <style>
        [data-aos] {
            opacity: 1 !important;
            transform: none !important;
            visibility: visible !important;
        }
    </style>
    
    <!-- Premium Search Styles -->
    <style>
        /* Premium Search Bar Styling */
        .search-input-group {
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.1);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            overflow: hidden;
            background: #f8f9fa;
        }

        .search-input-group:focus-within {
            border-color: #2e7d32;
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.2);
            background: white;
        }

        .search-icon {
            padding-left: 15px;
            padding-right: 10px;
        }

        .search-input {
            border: none !important;
            background: transparent !important;
            padding: 10px 15px !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
        }

        .search-input::placeholder {
            color: #999;
            font-weight: 400;
        }
        
        /* Logo Styles */
        .site-logo {
            height: 65px;
            width: auto;
            object-fit: contain;
        }

        @media (max-width: 992px) {
            .site-logo { height: 50px; }
        }

        @media (max-width: 576px) {
            .site-logo { height: 40px; }
        }

        .navbar-brand {
            padding: 0;
            margin-right: 15px;
        }
        
        /* Responsive Search Bar */
        @media (max-width: 991px) {
            .search-input-group {
                width: 100%;
                margin: 0.5rem 0;
            }
            
            .search-form {
                width: 100%;
            }
        }
        
        /* Mobile Menu Improvements */
        @media (max-width: 991px) {
            .navbar-collapse {
                background: #fff;
                padding: 1rem;
                border-radius: 12px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            }
            
            .navbar-nav {
                text-align: center;
            }
            
            .nav-link {
                padding: 0.75rem 1rem;
                border-bottom: 1px solid #eee;
            }
        }

        .search-input:focus {
            box-shadow: none !important;
            outline: none;
        }

        /* Search Dropdown */
        .search-container {
            position: relative;
            width: 100%;
        }

        .search-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            margin-top: 8px;
            max-height: 500px;
            overflow-y: auto;
            z-index: 1050;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .search-results-list {
            padding: 8px 0;
        }

        .search-result-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .search-result-item:hover {
            background: #f0f7f0;
            padding-left: 20px;
        }

        .search-result-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background: #f5f5f5;
        }

        .search-result-content {
            flex: 1;
        }

        .search-result-name {
            font-weight: 600;
            color: #2e7d32;
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .search-result-category {
            font-size: 0.85rem;
            color: #999;
        }

        .search-result-price {
            font-weight: 700;
            color: #2e7d32;
            min-width: 70px;
            text-align: right;
        }

        /* Language Dropdown Visibility Fixes */
        .top-bar {
            position: relative;
            z-index: 1000;
            overflow: visible !important;
        }

        .dropdown-menu {
            z-index: 9999 !important;
            position: absolute !important;
        }

        .navbar {
            z-index: 999;
        }

        .container {
            overflow: visible !important;
        }

        /* Ensure dropdown shows above all elements */
        .dropdown {
            position: relative;
        }

        .dropdown-menu-end {
            right: 0 !important;
            left: auto !important;
        }

        .search-no-results {
            padding: 20px;
            text-align: center;
            color: #999;
        }

        .search-loading {
            padding: 15px;
            text-align: center;
            color: #999;
        }

        .search-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #2e7d32;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .search-container {
                max-width: 300px;
                margin: 0 auto;
            }

            .search-dropdown {
                max-height: 400px;
                width: 100vw;
                left: -15px;
                right: -15px;
                border-radius: 0 0 15px 15px;
                margin-top: 5px;
            }
        }
    </style>

    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
    <!-- Top Bar -->
    <div class="top-bar bg-success text-white py-2">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <small><i class="fas fa-phone me-2"></i> <a href="tel:+919272193939" class="text-white text-decoration-none">+91 9272193939</a></small>
                    <small class="ms-3"><i class="fas fa-envelope me-2"></i> <a href="mailto:Aadhunikshetitantra@gmail.com" class="text-white text-decoration-none">Aadhunikshetitantra@gmail.com</a></small>
                </div>
                <div class="col-md-6 text-end d-flex justify-content-end align-items-center gap-3">
                    <small class="d-none d-md-inline"><i class="fas fa-clock me-2"></i> Mon-Sat: 9AM-6PM | Sun: Closed</small>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light dropdown-toggle text-success fw-bold" type="button" id="topLangDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-globe me-1"></i><?php echo $current_lang == 'en' ? 'EN' : 'MR'; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="topLangDropdown">
                            <li><a class="dropdown-item <?php echo $current_lang == 'en' ? 'active' : ''; ?>" href="<?php echo getLanguageUrl('en'); ?>">English</a></li>
                            <li><a class="dropdown-item <?php echo $current_lang == 'mr' ? 'active' : ''; ?>" href="<?php echo getLanguageUrl('mr'); ?>">मराठी</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>index.php">
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" class="site-logo" alt="Adhunik Krushi Bhandar Logo">
            </a>
            
            <!-- Premium Search Bar -->
            <div class="flex-grow-1 mx-3" style="max-width: 400px;">
                <div class="search-container position-relative">
                    <div class="input-group search-input-group">
                        <span class="input-group-text search-icon" style="border: none; background: transparent;">
                            <i class="fas fa-search" style="color: #2e7d32;"></i>
                        </span>
                        <input 
                            type="text" 
                            class="form-control search-input" 
                            id="searchInput" 
                            placeholder="Search products..." 
                            autocomplete="off"
                            style="border-left: none; border-radius: 0 50px 50px 0;"
                        >
                    </div>
                    <!-- Search Dropdown Suggestions -->
                    <div class="search-dropdown" id="searchDropdown" style="display: none;">
                        <div class="search-results-list" id="searchResultsList"></div>
                    </div>
                </div>
            </div>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo BASE_URL; ?>index.php"><?php echo __('home'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>pages/products.php"><?php echo __('products'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>index.php#about"><?php echo __('about_us'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>index.php#contact"><?php echo __('contact'); ?></a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center">
                    <a href="<?php echo BASE_URL; ?>pages/cart.php" class="btn btn-outline-success position-relative me-3">
                        <i class="fas fa-shopping-cart"></i>
                        <?php echo __('cart'); ?>
                        <?php if ($cart_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- User Login/Dashboard Section -->
                    <?php 
                    require_once dirname(dirname(__FILE__)) . '/includes/user_auth.php';
                    if (isUserLoggedIn()):
                        $current_user = getCurrentUser();
                    ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-success dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($current_user['name']); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>user/dashboard.php">
                                    <i class="fas fa-home me-2"></i>My Dashboard
                                </a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/track_order.php">
                                    <i class="fas fa-box me-2"></i>Track Orders
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>user/logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>user/login.php" class="btn btn-outline-success me-2">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                        <a href="<?php echo BASE_URL; ?>user/register.php" class="btn btn-success">
                            <i class="fas fa-user-plus me-1"></i>Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
