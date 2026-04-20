-- Pharmacy Management System Database Schema
-- Enhanced with notifications, activity logs, and extended fields

CREATE DATABASE IF NOT EXISTS pharmacy_db;
USE pharmacy_db;

-- Users table with role-based access and theme preferences
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pharmacist') NOT NULL DEFAULT 'pharmacist',
    full_name VARCHAR(100),
    email VARCHAR(100),
    theme_preference ENUM('light', 'dark', 'auto') DEFAULT 'auto',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Medicines table with extended inventory fields
CREATE TABLE medicines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    manufacturer VARCHAR(100),
    barcode VARCHAR(50) UNIQUE,
    batch_number VARCHAR(50),
    price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT DEFAULT 10,
    manufacturing_date DATE,
    expiry_date DATE NOT NULL,
    image_path VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_category (category),
    INDEX idx_barcode (barcode),
    INDEX idx_quantity (quantity),
    INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sales table with transaction metadata
CREATE TABLE sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'card', 'insurance', 'other') DEFAULT 'cash',
    customer_name VARCHAR(100),
    served_by INT,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_sale_date (sale_date),
    INDEX idx_served_by (served_by),
    FOREIGN KEY (served_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sale items table with unit price snapshots
CREATE TABLE sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    medicine_id INT NOT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    INDEX idx_sale_id (sale_id),
    INDEX idx_medicine_id (medicine_id),
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications table for system alerts
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type ENUM('low_stock', 'expiry_warning', 'sales_milestone', 'system_alert') NOT NULL,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Activity logs for audit trail
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, role, full_name, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', 'admin@pharmacy.com');

-- Insert sample medicine categories and data for testing
INSERT INTO medicines (name, category, manufacturer, barcode, price, quantity, reorder_level, expiry_date, description) VALUES
('Paracetamol 500mg', 'Pain Relief', 'PharmaCorp', '1234567890123', 5.99, 150, 20, '2026-12-31', 'Effective pain and fever relief'),
('Amoxicillin 500mg', 'Antibiotics', 'MedLife', '1234567890124', 12.50, 80, 15, '2025-08-15', 'Broad spectrum antibiotic'),
('Ibuprofen 400mg', 'Pain Relief', 'HealthPlus', '1234567890125', 7.25, 5, 20, '2026-06-30', 'Anti-inflammatory medication'),
('Cetirizine 10mg', 'Antihistamines', 'AllerCare', '1234567890126', 8.99, 45, 15, '2025-03-20', 'Allergy relief medication'),
('Vitamin C 1000mg', 'Supplements', 'VitaBoost', '1234567890127', 15.00, 200, 30, '2027-01-15', 'Immune system support');
