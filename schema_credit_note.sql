-- ══════════════════════════════════════════════
-- SUCCESSWORKS — Sale Return/Credit Note Module
-- Run this in phpMyAdmin → SQL tab
-- ══════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS credit_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_id INT NOT NULL,
    party_id INT DEFAULT NULL,
    return_no VARCHAR(50) NOT NULL,
    invoice_number VARCHAR(50) DEFAULT NULL,   -- optional: original sale invoice being returned against
    invoice_date DATE DEFAULT NULL,
    return_date DATE NOT NULL,
    state_of_supply VARCHAR(60) DEFAULT NULL,
    phone_no VARCHAR(20) DEFAULT NULL,
    payment_type VARCHAR(80) DEFAULT 'Cash',
    subtotal DECIMAL(12,2) DEFAULT 0,
    discount_total DECIMAL(12,2) DEFAULT 0,
    tax_total DECIMAL(12,2) DEFAULT 0,
    round_off DECIMAL(8,2) DEFAULT 0,
    total_amount DECIMAL(12,2) DEFAULT 0,
    description TEXT DEFAULT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    document_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_company (company_id)
);

CREATE TABLE IF NOT EXISTS credit_note_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    credit_note_id INT NOT NULL,
    item_id INT DEFAULT NULL,
    item_name VARCHAR(150) NOT NULL,
    qty DECIMAL(12,2) DEFAULT 0,
    unit VARCHAR(30) DEFAULT 'NONE',
    price_per_unit DECIMAL(12,2) DEFAULT 0,
    price_tax_type VARCHAR(20) DEFAULT 'Without Tax',
    discount_percent DECIMAL(6,2) DEFAULT 0,
    discount_amount DECIMAL(12,2) DEFAULT 0,
    tax_rate VARCHAR(20) DEFAULT 'NONE',
    tax_amount DECIMAL(12,2) DEFAULT 0,
    row_amount DECIMAL(12,2) DEFAULT 0,
    FOREIGN KEY (credit_note_id) REFERENCES credit_notes(id) ON DELETE CASCADE
);
