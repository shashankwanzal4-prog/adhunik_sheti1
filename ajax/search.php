<?php
/**
 * Live Search API
 * Returns JSON with product suggestions for autocomplete
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Enable error reporting but return JSON errors
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Include database
require_once dirname(dirname(__FILE__)) . '/config/db.php';

// Get search query from AJAX request
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 8;

// Validate and sanitize input
if (empty($search) || strlen($search) < 2) {
    echo json_encode([
        'success' => false,
        'results' => [],
        'message' => 'Query too short'
    ]);
    exit;
}

// Prevent extremely long searches
if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

// Use prepared statement for security
$search_param = '%' . $search . '%';

try {
    // Prepare SQL query to search products
    $stmt = $db->prepare("
        SELECT 
            id,
            name,
            price,
            image,
            category,
            stock_quantity
        FROM products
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
            name ASC
        LIMIT ?
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $db->conn->error);
    }

    // Bind parameters
    $stmt->bind_param('sssiii', $search_param, $search_param, $search_param, $search_param, $search_param, $limit);

    // Execute query
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $products = [];

    // Fetch results
    while ($row = $result->fetch_assoc()) {
        // Only return products with stock
        if ($row['stock_quantity'] > 0) {
            $products[] = [
                'id' => intval($row['id']),
                'name' => htmlspecialchars($row['name']),
                'price' => floatval($row['price']),
                'category' => htmlspecialchars($row['category']),
                'image' => htmlspecialchars($row['image'] ?: 'product-placeholder.jpg'),
                'stock' => intval($row['stock_quantity'])
            ];
        }
    }

    $stmt->close();

    // Return successful response
    echo json_encode([
        'success' => true,
        'results' => $products,
        'count' => count($products),
        'query' => htmlspecialchars($search)
    ]);

} catch (Exception $e) {
    // Return error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'results' => [],
        'message' => 'Search error',
        'error' => $e->getMessage()
    ]);
}

exit;
