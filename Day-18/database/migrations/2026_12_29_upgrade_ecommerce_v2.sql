USE shopverse;

ALTER TABLE users
    ADD COLUMN phone VARCHAR(40) NOT NULL DEFAULT '' AFTER role,
    ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '' AFTER phone,
    ADD COLUMN city VARCHAR(100) NOT NULL DEFAULT '' AFTER address,
    ADD COLUMN postal_code VARCHAR(40) NOT NULL DEFAULT '' AFTER city,
    ADD COLUMN country VARCHAR(100) NOT NULL DEFAULT '' AFTER postal_code;

ALTER TABLE products
    ADD COLUMN sku VARCHAR(64) NULL DEFAULT NULL AFTER id,
    ADD COLUMN compare_at_price DECIMAL(10, 2) NULL DEFAULT NULL AFTER price,
    ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER stock,
    ADD UNIQUE KEY uq_products_sku (sku);

ALTER TABLE orders
    ADD COLUMN order_number VARCHAR(32) NOT NULL DEFAULT '' AFTER id,
    ADD COLUMN subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER user_id,
    ADD COLUMN discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER subtotal,
    ADD COLUMN shipping_fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER discount_amount,
    ADD COLUMN coupon_code VARCHAR(40) NULL DEFAULT NULL AFTER total,
    ADD COLUMN payment_method ENUM('cod', 'card_demo', 'mobile_demo') NOT NULL DEFAULT 'cod' AFTER coupon_code,
    ADD COLUMN payment_status ENUM('unpaid', 'paid_demo', 'refunded') NOT NULL DEFAULT 'unpaid' AFTER payment_method,
    ADD COLUMN notes VARCHAR(500) NOT NULL DEFAULT '' AFTER country,
    ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE order_items
    ADD COLUMN product_name VARCHAR(180) NOT NULL DEFAULT '' AFTER product_id,
    ADD COLUMN product_image VARCHAR(1000) NOT NULL DEFAULT '' AFTER product_name;

CREATE TABLE IF NOT EXISTS coupons (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10, 2) NOT NULL,
    min_order_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    max_uses INT UNSIGNED NULL DEFAULT NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NULL DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL DEFAULT '',
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reviews_product_user (product_id, user_id),
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wishlists (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlists_user_product (user_id, product_id),
    CONSTRAINT fk_wishlists_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlists_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE orders
SET order_number = CONCAT('SV-', DATE_FORMAT(created_at, '%Y%m%d'), '-', LPAD(id, 4, '0')),
    subtotal = total,
    payment_status = CASE WHEN status = 'completed' THEN 'paid_demo' WHEN status = 'cancelled' THEN 'refunded' ELSE 'unpaid' END
WHERE order_number = '';

UPDATE order_items
JOIN products ON products.id = order_items.product_id
SET order_items.product_name = products.name,
    order_items.product_image = products.image_url
WHERE order_items.product_name = '';

UPDATE products SET sku = 'SV-ACC-001', compare_at_price = 54.00, is_featured = 1 WHERE name = 'Everyday Canvas Backpack' AND sku IS NULL;
UPDATE products SET sku = 'SV-ACC-002', compare_at_price = 95.00, is_featured = 1 WHERE name = 'Classic Analog Watch' AND sku IS NULL;
UPDATE products SET sku = 'SV-ELC-001', is_featured = 1 WHERE name = 'Wireless Headphones' AND sku IS NULL;
UPDATE products SET sku = 'SV-HOM-001' WHERE name = 'Minimal Ceramic Set' AND sku IS NULL;
UPDATE products SET sku = 'SV-FSH-001', compare_at_price = 72.00, is_featured = 1 WHERE name = 'Everyday Sneakers' AND sku IS NULL;
UPDATE products SET sku = 'SV-FSH-002' WHERE name = 'Classic Sunglasses' AND sku IS NULL;

INSERT INTO products (sku, name, description, price, compare_at_price, image_url, category, stock, is_featured)
SELECT demo.sku, demo.name, demo.description, demo.price, demo.compare_at_price, demo.image_url, demo.category, demo.stock, demo.is_featured
FROM (
    SELECT 'SV-ELC-002' AS sku, 'Compact Mechanical Keyboard' AS name, 'Tactile 75% wireless mechanical keyboard with hot-swappable switches and aluminum frame.' AS description, 89.00 AS price, 109.00 AS compare_at_price, 'uploads/products/mechanical-keyboard.jpg' AS image_url, 'Electronics' AS category, 14 AS stock, 1 AS is_featured
    UNION ALL SELECT 'SV-HOM-002', 'Woven Linen Throw Blanket', 'Soft stone-washed European flax linen throw blanket in warm sage and cream tones.', 48.00, NULL, 'uploads/products/linen-throw.jpg', 'Home', 11, 0
    UNION ALL SELECT 'SV-ACC-003', 'Insulated Travel Tumbler', 'Double-wall vacuum insulated stainless tumbler that keeps drinks hot or cold for 12 hours.', 26.00, 32.00, 'uploads/products/travel-tumbler.jpg', 'Accessories', 30, 0
    UNION ALL SELECT 'SV-ELC-003', 'Minimalist LED Desk Lamp', 'Adjustable warm-to-cool LED desk lamp with touch dimmer and USB-C charging port.', 54.00, NULL, 'uploads/products/desk-lamp.jpg', 'Electronics', 4, 0
) AS demo
WHERE NOT EXISTS (SELECT 1 FROM products WHERE products.sku = demo.sku);

INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_uses, is_active)
VALUES
    ('WELCOME10', '10% off orders of $30 or more', 'percent', 10.00, 30.00, 500, 1),
    ('SAVE15', '$15 off orders of $100 or more', 'fixed', 15.00, 100.00, 200, 1)
ON DUPLICATE KEY UPDATE code = VALUES(code);

INSERT IGNORE INTO reviews (product_id, user_id, rating, title, comment)
SELECT p.id, u.id, 5, 'Great everyday quality', 'Looks even better in person and arrived neatly packaged. Would happily buy again.'
FROM products p
JOIN users u ON u.email = 'customer@shopverse.test'
WHERE p.sku IN ('SV-ACC-001', 'SV-ELC-001', 'SV-FSH-002');
