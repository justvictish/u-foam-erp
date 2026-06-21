-- ============================================================
-- UMESON FOAM — PHASE 1 SCHEMA
-- Auth + Products + Cart + Checkout foundation
-- Import this whole file in phpMyAdmin (or via mysql CLI)
-- ============================================================

CREATE DATABASE IF NOT EXISTS umeson_foam_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE umeson_foam_db;

-- ============================================================
-- CUSTOMERS
-- ============================================================
CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  tier ENUM('Bronze','Silver','Gold','Platinum') DEFAULT 'Bronze',
  total_spent DECIMAL(12,2) DEFAULT 0.00,
  order_count INT UNSIGNED DEFAULT 0,
  is_blocked TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_customers_email (email)
);

-- ============================================================
-- CUSTOMER TIERS (reference table used to auto-assign tier)
-- ============================================================
CREATE TABLE customer_tiers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name ENUM('Bronze','Silver','Gold','Platinum') NOT NULL UNIQUE,
  min_spend DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_orders INT UNSIGNED DEFAULT 0,
  discount_percent DECIMAL(5,2) DEFAULT 0.00
);

INSERT INTO customer_tiers (name, min_spend, min_orders, discount_percent) VALUES
('Bronze',   0,      0,  0.00),
('Silver',   50000,  5,  3.00),
('Gold',     150000, 15, 5.00),
('Platinum', 500000, 50, 10.00);

-- ============================================================
-- CATEGORIES
-- ============================================================
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT,
  is_active TINYINT(1) DEFAULT 1
);

INSERT INTO categories (name, slug, description) VALUES
('Mattresses', 'mattresses', 'High-density and orthopaedic foam mattresses for every bed size.'),
('Sofa Cushions', 'sofa-cushions', 'Replacement and custom foam cushions for sofas and chairs.'),
('Pillows', 'pillows', 'Comfort and orthopaedic support pillows.'),
('Industrial Foam', 'industrial-foam', 'Bulk and industrial-grade foam sheets and blocks.');

-- ============================================================
-- PRODUCTS
-- ============================================================
CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  sku VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description TEXT,
  price DECIMAL(12,2) NOT NULL,
  stock_quantity INT DEFAULT 0,
  low_stock_threshold INT DEFAULT 10,
  foam_density VARCHAR(60),
  is_featured TINYINT(1) DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  sold_count INT UNSIGNED DEFAULT 0,
  image_url VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  FULLTEXT idx_products_search (name, description)
);

INSERT INTO products (category_id, sku, name, slug, description, price, stock_quantity, foam_density, is_featured, image_url) VALUES
(1, 'MAT-QN-HD45', 'Queen High-Density Mattress (45D)', 'queen-high-density-mattress-45d', 'Firm, durable 45-density foam mattress, queen size. Great support for back sleepers.', 65000.00, 25, '45D', 1, 'https://placehold.co/500x500/2c5f6b/ffffff?text=Queen+Mattress'),
(1, 'MAT-KG-OR40', 'King Orthopaedic Mattress (40D)', 'king-orthopaedic-mattress-40d', 'Medium-firm orthopaedic foam mattress designed for spinal alignment. King size.', 92000.00, 14, '40D', 1, 'https://placehold.co/500x500/2c5f6b/ffffff?text=King+Ortho+Mattress'),
(1, 'MAT-DB-35', 'Double Bed Foam Mattress (35D)', 'double-bed-foam-mattress-35d', 'Affordable everyday-comfort mattress, double bed size.', 48000.00, 30, '35D', 0, 'https://placehold.co/500x500/2c5f6b/ffffff?text=Double+Mattress'),
(2, 'SOF-CU-3PC', '3-Seater Sofa Cushion Set', '3-seater-sofa-cushion-set', 'Replacement high-resilience foam cushions for a standard 3-seater sofa.', 35000.00, 18, '32D', 1, 'https://placehold.co/500x500/b5603f/ffffff?text=Sofa+Cushions'),
(2, 'SOF-CU-ARM', 'Armchair Foam Cushion', 'armchair-foam-cushion', 'Single replacement cushion for armchairs and accent chairs.', 12000.00, 40, '30D', 0, 'https://placehold.co/500x500/b5603f/ffffff?text=Armchair+Cushion'),
(3, 'PIL-ORTHO-01', 'Orthopaedic Neck Support Pillow', 'orthopaedic-neck-support-pillow', 'Contoured foam pillow for neck and shoulder support.', 9500.00, 60, '50D', 1, 'https://placehold.co/500x500/d8a13a/ffffff?text=Ortho+Pillow'),
(3, 'PIL-STD-02', 'Standard Comfort Pillow', 'standard-comfort-pillow', 'Soft foam pillow for everyday sleep comfort.', 5500.00, 80, '25D', 0, 'https://placehold.co/500x500/d8a13a/ffffff?text=Comfort+Pillow'),
(4, 'IND-SHT-50', 'Industrial Foam Sheet 50mm', 'industrial-foam-sheet-50mm', 'Bulk foam sheet, 50mm thickness. Sold per unit, ideal for upholstery and packaging.', 18000.00, 50, '40D', 0, 'https://placehold.co/500x500/4a4a4a/ffffff?text=Foam+Sheet'),
(4, 'IND-BLK-100', 'Industrial Foam Block 100mm', 'industrial-foam-block-100mm', 'Heavy-duty foam block for industrial cutting and packaging use.', 27000.00, 22, '45D', 0, 'https://placehold.co/500x500/4a4a4a/ffffff?text=Foam+Block');

-- ============================================================
-- INVENTORY LOG
-- ============================================================
CREATE TABLE inventory (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  change_type ENUM('restock','sale','adjustment','return','damage') NOT NULL,
  quantity_change INT NOT NULL,
  quantity_after INT NOT NULL,
  reference_id INT UNSIGNED,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ============================================================
-- CART
-- ============================================================
CREATE TABLE cart (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_customer_product (customer_id, product_id),
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ============================================================
-- DELIVERY LOCATIONS (used to calculate delivery fee at checkout)
-- ============================================================
CREATE TABLE delivery_locations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  state VARCHAR(80) NOT NULL UNIQUE,
  delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  estimated_days INT UNSIGNED DEFAULT 3,
  is_active TINYINT(1) DEFAULT 1
);

INSERT INTO delivery_locations (state, delivery_fee, estimated_days) VALUES
('Lagos', 2500.00, 2),
('Ogun', 3500.00, 3),
('Oyo', 4000.00, 3),
('Abuja (FCT)', 5500.00, 4),
('Rivers', 6000.00, 5),
('Kano', 6500.00, 5),
('Enugu', 5000.00, 4),
('Anambra', 5000.00, 4),
('Kaduna', 6500.00, 5),
('Delta', 5500.00, 4);

-- ============================================================
-- ORDERS (core table — every checkout creates one row here)
-- ============================================================
CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(30) NOT NULL UNIQUE COMMENT 'e.g. UMS-ORD-2026-0001',
  customer_id INT UNSIGNED NOT NULL,

  billing_name VARCHAR(160) NOT NULL,
  billing_email VARCHAR(150) NOT NULL,
  billing_phone VARCHAR(20) NOT NULL,

  delivery_address TEXT NOT NULL,
  delivery_city VARCHAR(80),
  delivery_state VARCHAR(80) NOT NULL,

  subtotal DECIMAL(12,2) NOT NULL,
  delivery_fee DECIMAL(10,2) DEFAULT 0,
  tax_amount DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(12,2) NOT NULL,

  payment_method ENUM('cash_on_delivery','bank_transfer') DEFAULT 'cash_on_delivery',
  payment_status ENUM('pending','paid','failed') DEFAULT 'pending',

  status ENUM('pending','confirmed','processing','dispatched','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
  order_notes TEXT,
  estimated_delivery DATE,

  loyalty_points_earned INT DEFAULT 0,

  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  INDEX idx_orders_order_id (order_id),
  INDEX idx_orders_customer (customer_id)
);

-- ============================================================
-- ORDER ITEMS
-- ============================================================
CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- ============================================================
-- ORDER STATUS HISTORY (timeline)
-- ============================================================
CREATE TABLE order_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  status VARCHAR(50) NOT NULL,
  note TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ============================================================
-- SETTINGS
-- ============================================================
CREATE TABLE settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT
);

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Umeson Foam'),
('company_name', 'Umeson Nigeria Limited'),
('company_phone', '+234 800 000 0000'),
('company_email', 'info@umeson.com.ng'),
('tax_rate', '7.5'),
('points_per_naira', '1');
-- ============================================================
-- UMESON FOAM — ADMIN PANEL SCHEMA (Phase 2)
-- Multi-admin hierarchy with role-based permissions
-- Import this AFTER schema.sql, into the same umeson_foam_db database
-- ============================================================
USE umeson_foam_db;

-- ============================================================
-- ROLES
-- ============================================================
CREATE TABLE roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  label VARCHAR(80) NOT NULL,
  permissions JSON NOT NULL COMMENT 'JSON array of permission keys, or ["all"] for full access',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (name, label, permissions) VALUES
('super_admin',       'Super Admin',        '["all"]'),
('admin',             'Admin',              '["dashboard","products","orders","customers","inventory"]'),
('sales_manager',     'Sales Manager',      '["dashboard","orders","customers"]'),
('inventory_manager', 'Inventory Manager',  '["dashboard","inventory","products"]'),
('order_manager',     'Order Manager',      '["dashboard","orders"]'),
('staff',             'Staff',              '["dashboard","orders"]');

-- ============================================================
-- ADMINS
-- ============================================================
CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  last_login TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  INDEX idx_admins_email (email)
);

-- Default Super Admin account.
-- Email: admin@umeson.com.ng   Password: Admin@123
-- CHANGE THIS PASSWORD after your first login.
INSERT INTO admins (role_id, first_name, last_name, email, password_hash) VALUES
(1, 'Super', 'Admin', 'admin@umeson.com.ng', '$2y$10$LpG8Lh8AL0kdBisvpwtFJ.H8j57O4Osv9VKEg7eIttkZQOQvv4bCC');

-- ============================================================
-- ADMIN ACTIVITY LOGS
-- ============================================================
CREATE TABLE admin_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NOT NULL,
  action VARCHAR(100) NOT NULL,
  description TEXT,
  ip_address VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
  INDEX idx_admin_logs_admin (admin_id),
  INDEX idx_admin_logs_created (created_at)
);
