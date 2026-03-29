<?php
/**
 * Quick Database Test
 * Run this to check database and products
 */

require_once __DIR__ . '/config.php';

echo "<h2>Database Check Results</h2>";

// 1. Check database connection
echo "<h3>1. Database Connection</h3>";
if (isset($db) && $db->conn) {
    echo "<p style='color:green'>✅ Database connected successfully</p>";
} else {
    echo "<p style='color:red'>❌ Database connection FAILED</p>";
    exit;
}

// 2. Check products table
echo "<h3>2. Products Table</h3>";
$result = $db->query("SHOW TABLES LIKE 'products'");
if ($result && $result->num_rows > 0) {
    echo "<p style='color:green'>✅ Products table exists</p>";
} else {
    echo "<p style='color:red'>❌ Products table NOT FOUND</p>";
    echo "<p>Run database_setup.sql in phpMyAdmin to create tables</p>";
    exit;
}

// 3. Check active products
echo "<h3>3. Active Products</h3>";
$result = $db->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
if ($result) {
    $row = $result->fetch_assoc();
    $count = $row['count'];
    if ($count > 0) {
        echo "<p style='color:green'>✅ Found $count active products</p>";
    } else {
        echo "<p style='color:orange'>⚠️ No active products found</p>";
        echo "<p>You need to add products or change status to 'active'</p>";
    }
} else {
    echo "<p style='color:red'>❌ Query failed: " . $db->conn->error . "</p>";
}

// 4. List sample products
echo "<h3>4. Sample Products (if any)</h3>";
$result = $db->query("SELECT id, name, status FROM products LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No products in database</p>";
}

echo "<hr><a href='index.php'>Go to Homepage</a>";
?>
