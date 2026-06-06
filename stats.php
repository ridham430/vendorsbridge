<?php
require_once '../config/db.php';
requireLogin();
header('Content-Type: application/json');
echo json_encode([
    'active_rfqs'   => intval($conn->query("SELECT COUNT(*) as c FROM rfqs WHERE status IN ('open','draft')")->fetch_assoc()['c']),
    'pending_appr'  => intval($conn->query("SELECT COUNT(*) as c FROM approvals WHERE status='pending'")->fetch_assoc()['c']),
    'total_pos'     => intval($conn->query("SELECT COUNT(*) as c FROM purchase_orders")->fetch_assoc()['c']),
    'total_spend'   => floatval($conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM invoices")->fetch_assoc()['s']),
]);
