<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Render Test</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .test { border: 1px solid red; padding: 10px; margin: 10px 0; }
        .success { background-color: #90EE90; }
        .error { background-color: #FFB6C1; }
    </style>
</head>
<body>

<h1>🔍 Website Render Test</h1>

<div class="test success">
    <h3>1. PHP Works</h3>
    <p>Current PHP Version: <?php echo phpversion(); ?></p>
    <p>Timestamp: <?php echo date('Y-m-d H:i:s'); ?></p>
</div>

<div class="test">
    <h3>2. Database Connection</h3>
    <?php
    try {
        require_once dirname(__FILE__) . '/config/db.php';
        if ($db && $db->conn) {
            echo '<p class="success">✅ Database Connected</p>';
            
            $result = $db->query("SELECT COUNT(*) as count FROM products");
            if ($result) {
                $row = $result->fetch_assoc();
                echo '<p>Products in database: ' . $row['count'] . '</p>';
            }
        } else {
            echo '<p class="error">❌ Database connection failed</p>';
        }
    } catch (Exception $e) {
        echo '<p class="error">❌ Error: ' . $e->getMessage() . '</p>';
    }
    ?>
</div>

<div class="test">
    <h3>3. Header Include</h3>
    <?php
    $header_file = dirname(__FILE__) . '/includes/header.php';
    if (file_exists($header_file)) {
        echo '<p class="success">✅ header.php exists at: ' . $header_file . '</p>';
    } else {
        echo '<p class="error">❌ header.php NOT FOUND at: ' . $header_file . '</p>';
    }
    ?>
</div>

<div class="test">
    <h3>4. CSS File</h3>
    <?php
    $css_file = dirname(__FILE__) . '/assets/css/style.css';
    if (file_exists($css_file)) {
        $size = filesize($css_file);
        echo '<p class="success">✅ style.css exists (' . number_format($size) . ' bytes)</p>';
    } else {
        echo '<p class="error">❌ style.css NOT FOUND</p>';
    }
    ?>
</div>

<div class="test">
    <h3>5. Language Config</h3>
    <?php
    $lang_file = dirname(__FILE__) . '/config/language.php';
    if (file_exists($lang_file)) {
        echo '<p class="success">✅ language.php exists</p>';
        try {
            require_once $lang_file;
            if (function_exists('__')) {
                echo '<p class="success">✅ Translation function __() works</p>';
                echo '<p>Hero Title: ' . __('hero_title') . '</p>';
            } else {
                echo '<p class="error">❌ __() function not defined</p>';
            }
        } catch (Exception $e) {
            echo '<p class="error">❌ Error loading language: ' . $e->getMessage() . '</p>';
        }
    } else {
        echo '<p class="error">❌ language.php NOT FOUND</p>';
    }
    ?>
</div>

<hr>
<h2>Attempting to load actual homepage...</h2>
<p><strong>The page content below should appear normally:</strong></p>
<hr>

<?php
// Now include the actual header
require_once 'includes/header.php';
?>

<!-- Simple test content -->
<section style="padding: 20px; background: #f0f0f0;">
    <div style="max-width: 1200px; margin: 0 auto;">
        <h2>✅ HEADER LOADED</h2>
        <p>If you see this, the header.php included successfully!</p>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>

</body>
</html>
