<?php
/**
 * Debug homepage step by step
 */

echo "<h1>Homepage Debug</h1>";

// Step 1: Error reporting
echo "<h2>Step 1: Error Reporting</h2>";
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
echo "<p>✅ Error reporting enabled</p>";

// Step 2: Load config
echo "<h2>Step 2: Load Config</h2>";
try {
    require_once __DIR__ . '/config.php';
    echo "<p>✅ Config loaded</p>";
    echo "<p>BASE_URL: " . BASE_URL . "</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>❌ Config failed: " . $e->getMessage() . "</p>";
    exit;
}

// Step 3: Load header
echo "<h2>Step 3: Load Header</h2>";
try {
    require_once INCLUDES_PATH . 'header.php';
    echo "<p>✅ Header loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>❌ Header failed: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    exit;
}

// Step 4: Check database
echo "<h2>Step 4: Database Check</h2>";
if (isset($db)) {
    echo "<p>✅ Database object exists</p>";
    $result = $db->query("SELECT COUNT(*) as c FROM products WHERE status='active'");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p>✅ Active products: " . $row['c'] . "</p>";
    } else {
        echo "<p style='color:red'>❌ Query failed: " . $db->conn->error . "</p>";
    }
} else {
    echo "<p style='color:red'>❌ Database object not found</p>";
}

// Step 5: Check if any output buffering issues
echo "<h2>Step 5: Output Status</h2>";
$level = ob_get_level();
echo "<p>Output buffer level: $level</p>";

// Step 6: Test loading main content
echo "<h2>Step 6: Load Main Content</h2>";
echo "<p>Attempting to show hero section...</p>";

// Manually output hero section
echo '<section style="background:green;padding:50px;color:white;">';
echo '<h1>Test Hero Section</h1>';
echo '<p>If you see this, content area works!</p>';
echo '</section>';

// Step 7: Load footer
echo "<h2>Step 7: Load Footer</h2>";
try {
    require_once INCLUDES_PATH . 'footer.php';
    echo "<p>✅ Footer loaded</p>";
} catch (Throwable $e) {
    echo "<p style='color:red'>❌ Footer failed: " . $e->getMessage() . "</p>";
}

echo "<hr><p><a href='index.php'>Go to actual homepage</a></p>";
?>
