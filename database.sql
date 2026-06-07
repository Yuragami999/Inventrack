-- ============================================
-- Simple Inventory System - Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS inventory_db;
USE inventory_db;

-- ----------------------
-- Table: categories
-- ----------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default categories
INSERT INTO categories (category_name, description) VALUES
('Electronics', 'Electronic devices and accessories'),
('School Supplies', 'Stationery, notebooks, and school materials'),
('Food', 'Food items and consumables'),
('Clothing', 'Apparel and accessories'),
('Others', 'Miscellaneous items');

-- ----------------------
-- Table: users
-- ----------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    role ENUM('admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@inventory.com', 'admin');

-- ----------------------
-- Table: products
-- ----------------------
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample products
INSERT INTO products (product_name, category_id, quantity, price, description) VALUES
('Laptop ASUS VivoBook', 1, 15, 35999.00, 'Intel Core i5, 8GB RAM, 512GB SSD'),
('USB Flash Drive 32GB', 1, 50, 299.00, 'USB 3.0 Flash Drive'),
('Wireless Mouse', 1, 8, 799.00, 'Ergonomic wireless optical mouse'),
('Ballpen (Box)', 2, 100, 89.00, 'Blue ink ballpen, 12 pcs per box'),
('Notebook A4', 2, 75, 45.00, '80 leaves, ruled notebook'),
('Correction Tape', 2, 30, 35.00, 'White correction tape 5mm'),
('Instant Noodles (Pack)', 3, 200, 15.00, 'Assorted flavors'),
('Mineral Water 500ml', 3, 150, 20.00, 'Purified drinking water'),
('T-Shirt (Plain White)', 4, 5, 150.00, 'Cotton plain white t-shirt'),
('Folder (Long)', 2, 60, 25.00, 'Expanded plastic long folder'),
('Headphones Sony', 1, 3, 1500.00, 'Over-ear stereo headphones'),
('Chocolate Bar', 3, 80, 35.00, 'Dark chocolate 50g');
