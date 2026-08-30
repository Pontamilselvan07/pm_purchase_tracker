-- =========================================================
-- Purchase Tracker Database Schema
-- =========================================================
CREATE DATABASE IF NOT EXISTS purchase_tracker;
USE purchase_tracker;

-- =========================================================
-- USERS (admin + manager + customers)
-- =========================================================
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(150) NULL UNIQUE,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'customer') NOT NULL DEFAULT 'customer',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =========================================================
-- PRODUCTS
-- =========================================================
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    short_name VARCHAR(50) NULL,
    unit ENUM('kg', 'piece') NOT NULL DEFAULT 'kg',
    default_rate DECIMAL(10,2) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =========================================================
-- PURCHASES (purchase orders / checkout sessions)
-- =========================================================
CREATE TABLE purchases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    purchase_date DATE NOT NULL,
    purchase_time TIME NOT NULL,
    invoice_no INT UNSIGNED NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (updated_by) REFERENCES users(id),

    INDEX idx_purchase_customer_datetime (customer_id, purchase_date, purchase_time),
    INDEX idx_purchase_invoice (invoice_no)
);

-- =========================================================
-- PURCHASE ITEMS (individual product line items)
-- =========================================================
CREATE TABLE purchase_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),

    INDEX idx_item_purchase (purchase_id),
    INDEX idx_item_product (product_id)
);

-- =========================================================
-- INVOICES / SETTLEMENTS
-- =========================================================
CREATE TABLE invoices (
    invoice_no INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,

    previous_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
    current_amount DECIMAL(12,2) NOT NULL,
    total_due DECIMAL(12,2) NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
    balance_due DECIMAL(12,2) NOT NULL DEFAULT 0,

    pdf_path VARCHAR(255) NULL,
    rate_snapshot JSON NULL,

    payment_method ENUM('cash', 'upi', 'bank_transfer', 'other') NULL,
    payment_date DATE NULL,
    notes TEXT NULL,

    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),

    INDEX idx_invoice_customer_date (customer_id, from_date, to_date)
);

-- Now that invoices exists, add the FK from purchases
ALTER TABLE purchases
    ADD CONSTRAINT fk_purchase_invoice
    FOREIGN KEY (invoice_no) REFERENCES invoices(invoice_no);

-- =========================================================
-- PAYMENTS
-- =========================================================
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    invoice_no INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash', 'upi', 'bank_transfer', 'other') NULL,
    payment_date DATE NOT NULL,
    notes TEXT NULL,

    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (invoice_no) REFERENCES invoices(invoice_no),
    FOREIGN KEY (created_by) REFERENCES users(id),

    INDEX idx_payment_invoice (invoice_no),
    INDEX idx_payment_date (payment_date),
    INDEX idx_payment_created (created_at)
);

-- =========================================================
-- SEED DATA
-- =========================================================

-- Default admin user (username: admin, password: password)
INSERT INTO users (name, phone, username, password, role) VALUES
('Administrator', '0000000000', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
