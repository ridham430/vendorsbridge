<?php
require_once 'config/db.php';
if (isLoggedIn()) {
    logActivity($conn, 'Logout', ($_SESSION['name'] ?? '') . ' logged out', 'auth');
}
session_destroy();
header('Location: index.php');
exit;
