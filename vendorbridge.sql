-- VendorBridge Database
-- Import this in phpMyAdmin: Create DB 'vendorbridge' then import this file

CREATE DATABASE IF NOT EXISTS vendorbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vendorbridge;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','manager','procurement_officer','vendor') NOT NULL DEFAULT 'procurement_officer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(150),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(80),
    state VARCHAR(80),
    gst_number VARCHAR(20),
    category VARCHAR(100),
    status ENUM('active','inactive','under_review') DEFAULT 'active',
    rating DECIMAL(2,1) DEFAULT 0,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE rfqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_number VARCHAR(30) UNIQUE NOT NULL,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(100),
    description TEXT,
    deadline DATE,
    status ENUM('draft','open','closed','awarded') DEFAULT 'open',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE rfq_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_id INT NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2),
    unit VARCHAR(50),
    description TEXT,
    FOREIGN KEY (rfq_id) REFERENCES rfqs(id) ON DELETE CASCADE
);

CREATE TABLE rfq_vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_id INT NOT NULL,
    vendor_id INT NOT NULL,
    invited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rfq_id) REFERENCES rfqs(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
);

CREATE TABLE quotations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_id INT NOT NULL,
    vendor_id INT NOT NULL,
    total_amount DECIMAL(12,2),
    delivery_days INT,
    validity_days INT DEFAULT 30,
    notes TEXT,
    status ENUM('submitted','under_review','selected','rejected') DEFAULT 'submitted',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rfq_id) REFERENCES rfqs(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
);

CREATE TABLE quotation_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT NOT NULL,
    item_name VARCHAR(200),
    quantity DECIMAL(10,2),
    unit VARCHAR(50),
    unit_price DECIMAL(10,2),
    total_price DECIMAL(12,2),
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE
);

CREATE TABLE approvals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT NOT NULL,
    rfq_id INT NOT NULL,
    requested_by INT,
    approved_by INT,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    remarks TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actioned_at TIMESTAMP NULL,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
    FOREIGN KEY (rfq_id) REFERENCES rfqs(id) ON DELETE CASCADE,
    FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_number VARCHAR(30) UNIQUE NOT NULL,
    rfq_id INT,
    quotation_id INT,
    vendor_id INT,
    approval_id INT,
    subtotal DECIMAL(12,2),
    cgst DECIMAL(10,2),
    sgst DECIMAL(10,2),
    total_amount DECIMAL(12,2),
    delivery_address TEXT,
    status ENUM('generated','sent','delivered','completed') DEFAULT 'generated',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rfq_id) REFERENCES rfqs(id) ON DELETE SET NULL,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE SET NULL,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(30) UNIQUE NOT NULL,
    po_id INT,
    vendor_id INT,
    subtotal DECIMAL(12,2),
    cgst DECIMAL(10,2),
    sgst DECIMAL(10,2),
    total_amount DECIMAL(12,2),
    status ENUM('generated','sent','paid') DEFAULT 'generated',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE SET NULL,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    description TEXT,
    module VARCHAR(50),
    reference_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Demo Data
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@vendorbridge.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Raj Manager', 'manager@vendorbridge.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager'),
('Priya Officer', 'officer@vendorbridge.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'procurement_officer'),
('TechSupply Co.', 'vendor@techsupply.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor');
-- Default password for all: "password"

INSERT INTO vendors (company_name, contact_person, email, phone, city, state, gst_number, category, status, rating, user_id) VALUES
('TechSupply Co.', 'Amit Shah', 'amit@techsupply.com', '9876543210', 'Mumbai', 'Maharashtra', '27AABCT3518Q1ZV', 'IT & Tech', 'active', 4.2, 4),
('GlobalParts Ltd.', 'Neha Gupta', 'neha@globalparts.in', '8765432109', 'Delhi', 'Delhi', '07AACFG2198P1ZK', 'Raw Materials', 'active', 4.8, NULL),
('SwiftVendors Pvt.', 'Kiran Patel', 'kiran@swiftvendors.com', '7654321098', 'Ahmedabad', 'Gujarat', '24AAICS4521R1ZH', 'Office Supplies', 'under_review', 3.6, NULL),
('PrimeStar Logistics', 'Suresh Mehta', 'suresh@primestar.in', '6543210987', 'Pune', 'Maharashtra', '27AAKCP1234M1ZL', 'Logistics', 'active', 4.1, NULL);

INSERT INTO rfqs (rfq_number, title, category, description, deadline, status, created_by) VALUES
('RFQ-2024-045', 'IT Equipment Procurement Q2', 'IT & Tech', 'Laptops, peripherals for office use', '2024-06-30', 'open', 3),
('RFQ-2024-044', 'Office Furniture & Supplies', 'Office Supplies', 'Chairs, desks, stationery', '2024-06-25', 'closed', 3),
('RFQ-2024-043', 'Raw Material Bulk Order', 'Raw Materials', 'Steel rods and bolts for Q3 production', '2024-07-10', 'open', 3);

INSERT INTO rfq_items (rfq_id, item_name, quantity, unit) VALUES
(1, 'Laptop Core i7', 15, 'Nos.'),
(1, 'Wireless Mouse', 20, 'Nos.'),
(1, 'USB-C Hub', 15, 'Nos.'),
(2, 'Office Chair', 10, 'Nos.'),
(2, 'Desk (5ft)', 5, 'Nos.');

INSERT INTO rfq_vendors (rfq_id, vendor_id) VALUES (1,1),(1,2),(1,3),(2,3),(2,4);

INSERT INTO quotations (rfq_id, vendor_id, total_amount, delivery_days, notes, status) VALUES
(1, 1, 128250.00, 7, 'Includes 1 year warranty', 'submitted'),
(1, 2, 120450.00, 5, 'Best price + 2yr warranty', 'selected'),
(1, 3, 135000.00, 10, 'Standard offer', 'submitted');

INSERT INTO quotation_items (quotation_id, item_name, quantity, unit, unit_price, total_price) VALUES
(2, 'Laptop Core i7', 15, 'Nos.', 7000.00, 105000.00),
(2, 'Wireless Mouse', 20, 'Nos.', 360.00, 7200.00),
(2, 'USB-C Hub', 15, 'Nos.', 550.00, 8250.00);

INSERT INTO approvals (quotation_id, rfq_id, requested_by, status, remarks) VALUES
(2, 1, 3, 'pending', 'Best pricing and delivery terms');

INSERT INTO activity_logs (user_id, action, description, module, reference_id) VALUES
(3, 'RFQ Created', 'Created RFQ-2024-045 for IT Equipment', 'rfq', 1),
(3, 'Vendor Invited', 'Invited 3 vendors for RFQ-2024-045', 'rfq', 1),
(4, 'Quotation Submitted', 'GlobalParts submitted quotation ₹1,20,450', 'quotation', 2),
(3, 'Approval Requested', 'Requested approval for GlobalParts quotation', 'approval', 1);
