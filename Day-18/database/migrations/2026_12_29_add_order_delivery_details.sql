USE shopverse;

ALTER TABLE orders
    ADD COLUMN recipient_name VARCHAR(120) NOT NULL DEFAULT '' AFTER status,
    ADD COLUMN customer_email VARCHAR(190) NOT NULL DEFAULT '' AFTER recipient_name,
    ADD COLUMN phone VARCHAR(40) NOT NULL DEFAULT '' AFTER customer_email,
    ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '' AFTER phone,
    ADD COLUMN city VARCHAR(100) NOT NULL DEFAULT '' AFTER address,
    ADD COLUMN postal_code VARCHAR(40) NOT NULL DEFAULT '' AFTER city,
    ADD COLUMN country VARCHAR(100) NOT NULL DEFAULT '' AFTER postal_code;

UPDATE orders
JOIN users ON users.id = orders.user_id
SET orders.recipient_name = users.name,
    orders.customer_email = users.email
WHERE orders.recipient_name = '' OR orders.customer_email = '';
