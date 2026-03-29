<?php
/**
 * User Dashboard
 * Shows user profile and order history
 */

// Load unified configuration (handles: error reporting, database, session, paths)
require_once __DIR__ . '/../config.php';

// Include user authentication
require_once INCLUDES_PATH . 'user_auth.php';

// Check if user is logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get current user data
$user = getCurrentUser();
$user_orders = getUserOrders($user['id'], 10);

// Get order statistics
$total_orders = count($user_orders);
$total_spent = 0;
foreach ($user_orders as $order) {
    $total_spent += $order['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Adhunik Krushi Bhandar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .sidebar {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: #666;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            margin-bottom: 0.5rem;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #2e7d32;
            color: white;
        }
        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .stats-card {
            text-align: center;
        }
        .stats-card i {
            font-size: 2rem;
            color: #2e7d32;
            margin-bottom: 0.5rem;
        }
        .stats-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2e7d32;
        }
        .stats-label {
            color: #999;
            font-size: 0.9rem;
        }
        .order-table {
            border-radius: 10px;
            overflow: hidden;
        }
        .order-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }
        .status-processing {
            background: #d4edda;
            color: #155724;
        }
        .status-shipped {
            background: #cce5ff;
            color: #004085;
        }
        .status-delivered {
            background: #d4edda;
            color: #155724;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <img src="../assets/images/logo.png" alt="Adhunik Krushi Bhandar" height="50">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../pages/products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pages/cart.php">Cart</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($user['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-home me-2"></i>Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container my-5">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="sidebar">
                    <div class="text-center mb-3">
                        <div style="width: 80px; height: 80px; background: #2e7d32; border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <h5 class="mt-3 mb-1"><?php echo htmlspecialchars($user['name']); ?></h5>
                        <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                    </div>
                    
                    <hr>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a>
                        <a class="nav-link" href="#orders">
                            <i class="fas fa-shopping-bag me-2"></i>My Orders
                        </a>
                        <a class="nav-link" href="#profile">
                            <i class="fas fa-user-cog me-2"></i>Profile Settings
                        </a>
                    </nav>
                    
                    <hr>
                    
                    <a href="logout.php" class="btn btn-outline-danger w-100">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <!-- Welcome Card -->
                <div class="dashboard-card">
                    <h4 class="mb-3">Welcome back, <?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>! 👋</h4>
                    <p class="text-muted mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        You can browse products without logging in anytime. Your account helps you track orders and manage your profile.
                    </p>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="stats-card">
                                <i class="fas fa-shopping-bag"></i>
                                <div class="stats-number"><?php echo $total_orders; ?></div>
                                <div class="stats-label">Total Orders</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="stats-card">
                                <i class="fas fa-rupiah"></i>
                                <div class="stats-number">₹<?php echo number_format($total_spent, 2); ?></div>
                                <div class="stats-label">Total Spent</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Section -->
                <div class="dashboard-card" id="orders">
                    <h5 class="mb-4">
                        <i class="fas fa-list me-2"></i>Recent Orders
                    </h5>
                    
                    <?php if (empty($user_orders)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-shopping-cart me-2"></i>
                            You haven't placed any orders yet. 
                            <a href="../pages/products.php" class="alert-link">Start shopping now!</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_orders as $order): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($order['order_number']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                                            </td>
                                            <td>
                                                <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="../pages/track_order.php?order_id=<?php echo urlencode($order['order_number']); ?>" 
                                                   class="btn btn-sm btn-outline-success">
                                                    Track
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Profile Section -->
                <div class="dashboard-card" id="profile">
                    <h5 class="mb-4">
                        <i class="fas fa-user-cog me-2"></i>Profile Information
                    </h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Full Name</label>
                                <p class="mb-0"><?php echo htmlspecialchars($user['name']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <p class="mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Phone</label>
                                <p class="mb-0"><?php echo !empty($user['phone']) ? htmlspecialchars($user['phone']) : 'Not provided'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2026 Adhunik Krushi Bhandar. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
