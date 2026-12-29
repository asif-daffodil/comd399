CREATE DATABASE IF NOT EXISTS shopverse
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE shopverse;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    city VARCHAR(100) NOT NULL DEFAULT '',
    postal_code VARCHAR(40) NOT NULL DEFAULT '',
    country VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(64) NULL DEFAULT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    compare_at_price DECIMAL(10, 2) NULL DEFAULT NULL,
    image_url VARCHAR(1000) NOT NULL,
    category VARCHAR(80) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(32) NOT NULL DEFAULT '',
    user_id BIGINT UNSIGNED NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    shipping_fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10, 2) NOT NULL,
    coupon_code VARCHAR(40) NULL DEFAULT NULL,
    payment_method ENUM('cod', 'card_demo', 'mobile_demo') NOT NULL DEFAULT 'cod',
    payment_status ENUM('unpaid', 'paid_demo', 'refunded') NOT NULL DEFAULT 'unpaid',
    status ENUM('pending', 'processing', 'shipped', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    recipient_name VARCHAR(120) NOT NULL DEFAULT '',
    customer_email VARCHAR(190) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    city VARCHAR(100) NOT NULL DEFAULT '',
    postal_code VARCHAR(40) NOT NULL DEFAULT '',
    country VARCHAR(100) NOT NULL DEFAULT '',
    notes VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    product_name VARCHAR(180) NOT NULL DEFAULT '',
    product_image VARCHAR(1000) NOT NULL DEFAULT '',
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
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

INSERT INTO users (name, email, password, role)
VALUES
    ('Shopverse Admin', 'admin@shopverse.test', '$2y$12$8B72LJJoXyOXOerlmqpZL.tYxBB/HUct4bKQw68KSGFDNOaYdC.8C', 'admin'),
    ('Demo Customer', 'customer@shopverse.test', '$2y$12$59Mpm3tthkoB67pHEphlKeA60lr./3ty2uL9oko.wqJt1TE1KQJ3m', 'customer')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO products (sku, name, description, price, compare_at_price, image_url, category, stock, is_featured)
SELECT demo.sku, demo.name, demo.description, demo.price, demo.compare_at_price, demo.image_url, demo.category, demo.stock, demo.is_featured
FROM (
    SELECT 'SV-ACC-001' AS sku, 'Everyday Canvas Backpack' AS name, 'A durable everyday backpack with padded laptop sleeve, water-repellent canvas, and organized pockets.' AS description, 42.00 AS price, 54.00 AS compare_at_price, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85' AS image_url, 'Accessories' AS category, 18 AS stock, 1 AS is_featured
    UNION ALL SELECT 'SV-ACC-002', 'Classic Analog Watch', 'A clean, versatile stainless-steel watch with sapphire-coated glass made for daily wear.', 78.50, 95.00, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85', 'Accessories', 12, 1
    UNION ALL SELECT 'SV-ELC-001', 'Wireless Headphones', 'Comfortable over-ear acoustic headphones with 35-hour battery life and crisp balanced sound.', 64.99, NULL, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85', 'Electronics', 20, 1
    UNION ALL SELECT 'SV-HOM-001', 'Minimal Ceramic Set', 'A handcrafted matte ceramic mug and bowl set designed for calm mornings at home.', 34.00, NULL, 'https://images.unsplash.com/photo-1490312278390-ab64016e0aa9?auto=format&fit=crop&w=900&q=85', 'Home', 9, 0
    UNION ALL SELECT 'SV-FSH-001', 'Everyday Sneakers', 'Lightweight breathable sneakers with cushioned insoles and a supportive everyday sole.', 59.00, 72.00, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85', 'Fashion', 15, 1
    UNION ALL SELECT 'SV-FSH-002', 'Classic Sunglasses', 'Timeless acetate frames with polarized UV400-protective lenses for bright days.', 29.50, NULL, 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=900&q=85', 'Fashion', 25, 0
    UNION ALL SELECT 'SV-ELC-002', 'Compact Mechanical Keyboard', 'Tactile 75% wireless mechanical keyboard with hot-swappable switches and aluminum frame.', 89.00, 109.00, 'uploads/products/mechanical-keyboard.jpg', 'Electronics', 14, 1
    UNION ALL SELECT 'SV-HOM-002', 'Woven Linen Throw Blanket', 'Soft stone-washed European flax linen throw blanket in warm sage and cream tones.', 48.00, NULL, 'uploads/products/linen-throw.jpg', 'Home', 11, 0
    UNION ALL SELECT 'SV-ACC-003', 'Insulated Travel Tumbler', 'Double-wall vacuum insulated stainless tumbler that keeps drinks hot or cold for 12 hours.', 26.00, 32.00, 'uploads/products/travel-tumbler.jpg', 'Accessories', 30, 0
    UNION ALL SELECT 'SV-ELC-003', 'Minimalist LED Desk Lamp', 'Adjustable warm-to-cool LED desk lamp with touch dimmer and USB-C charging port.', 54.00, NULL, 'uploads/products/desk-lamp.jpg', 'Electronics', 4, 0
) AS demo
WHERE NOT EXISTS (SELECT 1 FROM products LIMIT 1);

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
