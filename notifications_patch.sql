USE vendorbridge;
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    icon VARCHAR(50) DEFAULT 'ti-bell',
    link VARCHAR(200),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Demo notifications
INSERT INTO notifications (user_id, title, message, type, icon, link, is_read) VALUES
(3, 'New Quotation Received', 'TRP INFOTECH submitted a quote for RFQ-2026-002', 'success', 'ti-receipt', 'compare.php?rfq_id=5', 0),
(3, 'RFQ Deadline Approaching', 'RFQ-2026-001 deadline is tomorrow', 'warning', 'ti-clock', 'rfq.php', 0),
(2, 'Approval Required', 'PC Workstation Purchase needs your approval', 'danger', 'ti-checks', 'approvals.php', 0),
(2, 'PO Generated', 'PO-2026-004 auto-generated after approval', 'success', 'ti-file-check', 'invoice.php', 1),
(3, 'Vendor Added', 'New vendor TRP INFOTECH registered', 'info', 'ti-building-store', 'vendors.php', 1);
