<?php
require_once '../config/db.php';
requireLogin();
header('Content-Type: application/json');
$uid = $_SESSION['user_id'];
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mark_read'])) {
    $id = intval($_POST['id']);
    if($id === 0) $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
    else $conn->query("UPDATE notifications SET is_read=1 WHERE id=$id AND user_id=$uid");
    echo json_encode(['ok'=>true]); exit;
}
// Create table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS notifications (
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
)");
$notifs = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 20");
$unread = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id=$uid AND is_read=0")->fetch_assoc()['c'];
$list = [];
while($n = $notifs->fetch_assoc()) $list[] = $n;
echo json_encode(['notifications'=>$list,'unread'=>intval($unread)]);
