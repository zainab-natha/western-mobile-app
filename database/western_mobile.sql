-- ============================================================
-- Smart Mobile Management System for Western Mobile Shop, Eravur
-- Database Schema
-- SEU/IS/21/MIT/084
-- ============================================================

CREATE DATABASE IF NOT EXISTS western_mobile_shop
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE western_mobile_shop;

-- ============================================================
-- STEP 1: Tables with NO foreign keys (create these first)
-- ============================================================

-- 1. USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    notify_new_order BOOLEAN DEFAULT TRUE,
    notify_low_stock BOOLEAN DEFAULT TRUE,
    notify_reviews BOOLEAN DEFAULT FALSE,
    notify_weekly_summary BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. BRANDS
CREATE TABLE brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    logo_url VARCHAR(255)
);

-- 3. CATEGORIES
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(100)
);

-- 4. COUPONS
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percent', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0,
    expires_at DATE,
    is_active BOOLEAN DEFAULT TRUE
);

-- 5. SHOP_SETTINGS (single-row table)
CREATE TABLE shop_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_name VARCHAR(150) NOT NULL DEFAULT 'Western Mobile Shop',
    contact_phone VARCHAR(20),
    contact_email VARCHAR(150),
    address TEXT,
    opening_time TIME,
    closing_time TIME,
    delivery_fee DECIMAL(10,2) DEFAULT 500.00,
    low_stock_threshold INT DEFAULT 5,
    allow_pickup BOOLEAN DEFAULT TRUE
);

-- 6. CONTACT_MESSAGES
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- STEP 2: Tables that depend on STEP 1 tables
-- ============================================================

-- 7. ADDRESSES (depends on users)
CREATE TABLE addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    street VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    district VARCHAR(100),
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 8. PRODUCTS (depends on brands, categories)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    sku VARCHAR(50) NOT NULL UNIQUE,
    brand_id INT,
    category_id INT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT DEFAULT 5,
    description TEXT,
    is_published BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 9. FEEDBACK (depends on users, nullable for guest feedback)
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- STEP 3: Tables that depend on STEP 2 tables (mainly products)
-- ============================================================

-- 10. PRODUCT_IMAGES (depends on products)
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- 11. PRODUCT_SPECIFICATIONS (depends on products)
CREATE TABLE product_specifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    spec_key VARCHAR(100) NOT NULL,
    spec_value VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- 12. CART_ITEMS (depends on users, products)
CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
);

-- 13. WISHLIST (depends on users, products)
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist_item (user_id, product_id)
);

-- 14. REVIEWS (depends on users, products)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 15. ACTIVITY_LOG (depends on users)
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- STEP 4: Order tables (depend on users, addresses, coupons, products)
-- ============================================================

-- 16. ORDERS
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    address_id INT,
    coupon_id INT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Card', 'Cash on Delivery', 'Bank Transfer') NOT NULL,
    delivery_method ENUM('Home Delivery', 'Store Pickup') NOT NULL DEFAULT 'Home Delivery',
    current_status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
);

-- 17. ORDER_ITEMS (depends on orders, products)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price_at_purchase DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- 18. ORDER_STATUS_HISTORY (depends on orders, users)
CREATE TABLE order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    changed_by INT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- Helpful indexes for common lookups
-- ============================================================
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_brand ON products(brand_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(current_status);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_reviews_product ON reviews(product_id);

-- ============================================================
-- Seed: default shop settings row (Settings page reads this)
-- ============================================================
INSERT INTO shop_settings (shop_name, contact_phone, contact_email, address, opening_time, closing_time, delivery_fee, low_stock_threshold, allow_pickup)
VALUES ('Western Mobile Shop', '065 222 5678', 'info@westernmobile.lk', 'No. 156, Main Street, Eravur, Batticaloa, Sri Lanka', '08:30:00', '20:00:00', 500.00, 5, TRUE);

-- ============================================================
-- Seed: sample coupons for testing checkout discounts
-- ============================================================
INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, expires_at, is_active) VALUES
('WELCOME10', 'percent', 10.00, 5000.00, '2026-12-31', TRUE),
('SAVE500', 'fixed', 500.00, 10000.00, '2026-12-31', TRUE);

-- ============================================================
-- Seed: default categories (matches the homepage category tiles)
-- ============================================================
INSERT INTO categories (name, slug, icon) VALUES
('Smartphones', 'smartphones', 'phone'),
('Accessories', 'accessories', 'accessory'),
('Earphones', 'earphones', 'headphones'),
('Chargers', 'chargers', 'bolt');

-- ============================================================
-- Seed: common brands — add more any time from Admin > Products
-- ============================================================
INSERT INTO brands (name) VALUES
('Samsung'), ('Apple'), ('Xiaomi'), ('Huawei'), ('OPPO'), ('Vivo'), ('Nokia');


-- ============================================================
-- Add UNIQUE constraint to prevent duplicate reviews
-- ============================================================
-- A customer can only review a product once
ALTER TABLE reviews ADD UNIQUE KEY unique_user_product_review (user_id, product_id);

-- ============================================================
-- Add reply field to contact_messages
-- ============================================================
ALTER TABLE contact_messages ADD COLUMN reply TEXT NULL AFTER message;
ALTER TABLE contact_messages ADD COLUMN replied_at TIMESTAMP NULL AFTER reply;

-- ============================================================
-- Add status to feedback table
-- ============================================================
ALTER TABLE feedback ADD COLUMN status ENUM('new', 'read', 'replied') DEFAULT 'new' AFTER message;
ALTER TABLE feedback ADD COLUMN reply TEXT NULL AFTER status;
ALTER TABLE feedback ADD COLUMN replied_at TIMESTAMP NULL AFTER reply;


-- Add status column to reviews table
ALTER TABLE `reviews` ADD COLUMN `status` ENUM('new', 'read') DEFAULT 'new' AFTER `comment`;