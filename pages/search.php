<?php
/**
 * Search Results Page
 * Display all products matching search query
 */

// Load unified configuration (handles: error reporting, database, session, paths)
require_once __DIR__ . '/../config.php';

// Include header
require_once INCLUDES_PATH . 'header.php';

// Get search query
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Validate search query
if (empty($search) || strlen($search) < 2) {
    echo '<div class="alert alert-warning mt-4">Please enter a valid search query (at least 2 characters)</div>';
    require_once INCLUDES_PATH . 'footer.php';
    exit;
}

// Limit search length
if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

// Use prepared statement for security
$search_param = '%' . $search . '%';
$stmt = $db->prepare("
    SELECT * FROM products
    WHERE status = 'active'
    AND (
        name LIKE ?
        OR category LIKE ?
        OR description LIKE ?
    )
    ORDER BY 
        CASE 
            WHEN name LIKE ? THEN 1
            WHEN category LIKE ? THEN 2
            ELSE 3
        END,
        created_at DESC
");

if (!$stmt) {
    die("Prepare failed: " . $db->conn->error);
}

// Bind parameters
$stmt->bind_param('sssss', $search_param, $search_param, $search_param, $search_param, $search_param);

// Execute query
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

// Get all results
$result = $stmt->get_result();
$all_products = [];
while ($row = $result->fetch_assoc()) {
    $all_products[] = $row;
}
$stmt->close();

// Get total count and paginated results
$total_count = count($all_products);
$total_pages = ceil($total_count / $per_page);
$paginated_products = array_slice($all_products, $offset, $per_page);

?>

<!-- Search Results Header -->
<section class="bg-success text-white py-4">
    <div class="container">
        <h1 class="mb-2">
            <i class="fas fa-search me-2"></i>Search Results
        </h1>
        <p class="mb-0">
            Found <strong><?php echo $total_count; ?></strong> product(s) for 
            "<strong><?php echo htmlspecialchars($search); ?></strong>"
        </p>
    </div>
</section>

<!-- Results Content -->
<section class="py-5 bg-light min-vh-100">
    <div class="container">
        <?php if ($total_count > 0): ?>
            <!-- Filters and Sorting -->
            <div class="row mb-4 align-items-center">
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="text" class="form-control" name="q" placeholder="Refine search..." 
                               value="<?php echo htmlspecialchars($search); ?>" required>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="row g-4 mb-4">
                <?php foreach ($paginated_products as $product): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 product-card shadow-sm" style="transition: all 0.3s ease;">
                            <div class="product-image-wrapper" style="height: 200px; overflow: hidden; background: #f5f5f5;">
                                <img src="../assets/images/products/<?php echo htmlspecialchars($product['image'] ?: 'product-placeholder.jpg'); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     style="height: 100%; object-fit: cover;">
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title" style="color: #2e7d32;">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h5>
                                <p class="card-text text-muted small mb-2">
                                    <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category']); ?>
                                </p>
                                <p class="card-text mb-3 flex-grow-1">
                                    <?php echo substr(htmlspecialchars($product['description']), 0, 80); ?>...
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0" style="color: #2e7d32;">
                                        ₹<?php echo number_format($product['price'], 2); ?>
                                    </span>
                                    <span class="badge bg-success small">
                                        Stock: <?php echo $product['stock_quantity']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-top-0">
                                <a href="../pages/product_detail.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-success btn-sm w-100">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="d-flex justify-content-center">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=1">First</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                        <?php endif; ?>

                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $total_pages; ?>">Last</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <!-- No Results -->
            <div class="text-center py-5">
                <i class="fas fa-search" style="font-size: 4rem; color: #ccc;"></i>
                <h3 class="mt-3">No Products Found</h3>
                <p class="text-muted">
                    We couldn't find any products matching "<strong><?php echo htmlspecialchars($search); ?></strong>"
                </p>
                <p class="text-muted mb-3">Try searching with different keywords</p>
                <a href="../pages/products.php" class="btn btn-success btn-lg">
                    <i class="fas fa-arrow-left me-2"></i>Browse All Products
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
