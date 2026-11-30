-- Ticket Management System — database schema
-- Usage:
--   mysql -u root -p -e "CREATE DATABASE ticket_app"
--   mysql -u root -p ticket_app < sql/schema.sql

-- Staff and admins who log in to this app.
-- Customers are NOT stored here; they come from the Customer API.
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tickets are stored locally.
-- customer_id is NOT a foreign key: customer data lives in another system
-- (Customer API), so only the ID is kept as a reference.
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id VARCHAR(64) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NULL,
    priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    status ENUM('open', 'progress', 'closed') NOT NULL DEFAULT 'open',
    assigned_to VARCHAR(100) NULL,
    resolution TEXT NULL,
    closed_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tickets_status (status),
    INDEX idx_tickets_priority (priority)
);