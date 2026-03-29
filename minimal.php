<?php
/**
 * Minimal test - just header + footer
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config.php';
require_once INCLUDES_PATH . 'header.php';
?>

<div style="padding: 50px; text-align: center;">
    <h1>Test Content</h1>
    <p>If you see this, the header works fine.</p>
    <p>Products found: 
        <?php 
        $result = $db->query("SELECT COUNT(*) as c FROM products WHERE status='active'");
        echo $result ? $result->fetch_assoc()['c'] : 'error';
        ?>
    </p>
</div>

<?php
require_once INCLUDES_PATH . 'footer.php';
?>
