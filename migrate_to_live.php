<?php
/**
 * Migration Script - Update all localhost references to live domain
 * Run this script once to update all hardcoded paths
 */

// Define old and new values
$old_domain = 'http://localhost/Adhunik_Sheti';
$new_domain = 'https://krushibhandar.com';

$old_path = '/Adhunik_Sheti/';
$new_path = '/';

// Files to update
$files_to_update = [
    'user/logout.php',
    'includes/admin_auth.php',
    'contact_handler.php',
    'contact_handler_new.php',
    'otp_handler.php',
    'review_handler.php',
    'debug.php',
    'full_test.php',
    // Add more files as needed
];

echo "Starting migration from localhost to live domain...\n\n";

foreach ($files_to_update as $file) {
    $filepath = __DIR__ . '/' . $file;
    
    if (file_exists($filepath)) {
        echo "Processing: $file\n";
        
        $content = file_get_contents($filepath);
        
        // Replace domain URLs
        $content = str_replace($old_domain, $new_domain, $content);
        
        // Replace paths
        $content = str_replace($old_path, $new_path, $content);
        
        // Replace $_SERVER['DOCUMENT_ROOT'] paths
        $content = str_replace($_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti', $_SERVER['DOCUMENT_ROOT'], $content);
        
        file_put_contents($filepath, $content);
        echo "  ✓ Updated\n";
    } else {
        echo "  ✗ File not found: $filepath\n";
    }
}

echo "\nMigration completed!\n";
echo "Remember to:\n";
echo "1. Update database URLs using SQL:\n";
echo "   UPDATE products SET image = REPLACE(image, '/Adhunik_Sheti/', '/');\n";
echo "   UPDATE orders SET ... (replace any localhost URLs)\n";
echo "2. Test all functionality\n";
echo "3. Remove this migration script\n";
?>
