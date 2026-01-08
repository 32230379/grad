-- Update all products to use 'piece' as unit
UPDATE products SET unit = 'piece';

-- Verify the change
SELECT product_code, product_name, unit FROM products;

