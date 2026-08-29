-- =========================================================
-- PAYMENTS TABLE
-- Stores individual payment records against invoices
-- =========================================================
CREATE TABLE IF NOT EXISTS payments (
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
