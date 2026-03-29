-- Database Migration Script - Update localhost URLs to live domain
-- Run this script in your live database after deployment

-- Update products table image paths
UPDATE products 
SET image = REPLACE(image, '/Adhunik_Sheti/assets/images/products/', '/assets/images/products/')
WHERE image LIKE '%/Adhunik_Sheti/%';

-- Update any URL fields in orders table (if applicable)
UPDATE orders 
SET notes = REPLACE(notes, 'http://localhost/Adhunik_Sheti/', 'https://krushibhandar.com/')
WHERE notes LIKE '%localhost%';

-- Update contact form submissions (if URLs were stored)
UPDATE contacts 
SET message = REPLACE(message, 'http://localhost/Adhunik_Sheti/', 'https://krushibhandar.com/')
WHERE message LIKE '%localhost%';

-- Update any configuration or settings tables (if they exist)
-- UPDATE settings SET value = REPLACE(value, 'http://localhost/Adhunik_Sheti/', 'https://krushibhandar.com/') WHERE value LIKE '%localhost%';

-- Check for any remaining localhost references
SELECT 
    'products' as table_name, 
    'image' as column_name, 
    COUNT(*) as count 
FROM products 
WHERE image LIKE '%localhost%' 
UNION ALL
SELECT 
    'orders' as table_name, 
    'notes' as column_name, 
    COUNT(*) as count 
FROM orders 
WHERE notes LIKE '%localhost%'
UNION ALL
SELECT 
    'contacts' as table_name, 
    'message' as column_name, 
    COUNT(*) as count 
FROM contacts 
WHERE message LIKE '%localhost%';

-- Show updated records count
SELECT 'Migration completed!' as status;
