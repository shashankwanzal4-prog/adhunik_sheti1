<?php
/**
 * Test Homepage with Error Display
 */

// Show all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Capture any output
ob_start();

try {
    require_once __DIR__ . '/config.php';
    echo "<p style='color:green'>✅ Config loaded</p>";
    
    require_once INCLUDES_PATH . 'header.php';
    echo "<p style='color:green'>✅ Header loaded</p>";
    
    // Test database query
    $result = $db->query("SELECT * FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 4");
    if ($result) {
        $count = $result->num_rows;
        echo "<p style='color:green'>✅ Found $count products</p>";
    } else {
        echo "<p style='color:red'>❌ Query failed: " . $db->conn->error . "</p>";
    }
    
    // Test __() function
    if (function_exists('__')) {
        $test = __('hero_title');
        echo "<p style='color:green'>✅ __() function works: '$test'</p>";
    } else {
        echo "<p style='color:red'>❌ __() function NOT FOUND</p>";
    }
    
} catch (Throwable $e) {
    echo "<p style='color:red'><strong>ERROR:</strong> " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
}

$output = ob_get_clean();
echo $output;

echo "<hr><a href='index.php'>Go to actual index.php</a>";
?>
