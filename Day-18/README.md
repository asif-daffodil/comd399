# Shopverse E-Commerce Store

Shopverse is a full-featured PHP 8 / MySQL e-commerce storefront and admin console with multi-criteria product search & filtering, customer accounts, wishlist, product reviews & ratings, promo/coupon codes, AJAX shopping cart, shipping & delivery checkout, order tracking, and multi-section admin analytics & fulfillment.

## Key Features

### Storefront & Customer Experience
- **Catalog Discovery (`index.php`, `product.php`)**: Keyword/SKU search, mobile search bar, category quick-pills, price range filters, sale/in-stock filters, sorting (featured, newest, price, top rated, A–Z), and pagination.
- **Product Detail & Reviews (`product.php`, `actions/review.php`)**: Sale compare-at discounts, SKU & low-stock indicators, quantity stepper, AJAX add-to-cart, related products, rating breakdown, and verified customer reviews.
- **Shopping Cart & Coupons (`cart.php`, `actions/cart.php`)**: Free-shipping progress indicator ($50 threshold, $5.99 flat shipping below $50), instant quantity controls, remove/clear actions, and promo code validation (`WELCOME10`, `SAVE15`).
- **Checkout & Receipts (`checkout.php`, `actions/checkout.php`, `order-success.php`)**: Auto-filled saved delivery address, delivery notes, demo payment options (Cash on Delivery, Card Demo, Mobile Wallet Demo), atomic stock & coupon redemption inside MySQL transactions, and printable order receipts.
- **Customer Portal (`orders.php`, `order-detail.php`, `wishlist.php`, `account.php`)**: Order history, 4-step tracking progress, self-service pending order cancellation (with stock restoration), saved wishlist, and profile/password management.

### Admin Portal (`admin/`)
- **Overview (`admin/index.php`)**: Net revenue (excluding cancelled orders), 14-day revenue bar chart, order status doughnut chart, low-stock watch alerts, top-selling products, and recent orders.
- **Products (`admin/products.php`)**: Full CRUD with SKU, compare-at price, featured flag, stock filters, and local JPG/PNG/WEBP image uploads (`uploads/products/`) or external image URLs.
- **Orders (`admin/orders.php`, `admin/order-invoice.php`)**: Status filters, expandable items/delivery details, printable packing slips, payment status management, and automatic inventory restoration on order cancellation.
- **Coupons (`admin/coupons.php`)**, **Customers (`admin/customers.php`)**, and **Reviews (`admin/reviews.php`)**.

## Run Locally

1. Start MySQL and import `database/setup.sql` (for a fresh install) using phpMyAdmin or the MySQL CLI.
   - If upgrading an earlier Shopverse database, run `database/migrations/2026_12_29_upgrade_ecommerce_v2.sql` once.
2. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` via environment variables or `config/database.php`.
3. From this project folder run `php -S 127.0.0.1:8000` and visit `http://127.0.0.1:8000/`.

## Demo Accounts

- **Admin**: `admin@shopverse.test` / `Admin123!` — sign in at `/admin/login.php`.
- **Customer**: `customer@shopverse.test` / `User123!` — sign in at `/login.php`.
- **Sample Coupons**: `WELCOME10` (10% off $30+) and `SAVE15` ($15 off $100+).

> Local demo only: change sample credentials before production deployment.
