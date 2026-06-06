<?php
require_once 'config/db.php';
requireLogin();
$logs = $conn->query("SELECT al.*,u.name,u.role FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 100");
$dot_colors = ['rfq'=>'#818cf8','quotation'=>'#a78bfa','approval'=>'#eab308','invoice'=>'#22c55e','auth'=>'#585872','vendor'=>'#22d3ee'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body>
<div class="app">
<?php include 'includes/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="menu-btn" onclick="openSidebar()"><i class="ti ti-menu-2"></i></button>
      <h1>Activity Logs</h1>
    </div>
  </div>
  <div class="content">
    <div class="card">
      <div class="card-title">Audit Trail <span class="badge badge-gray"><?= $logs->num_rows ?>+ entries</span></div>
      <div class="timeline">
      <?php if($logs->num_rows===0): ?>
        <div class="empty-state"><i class="ti ti-list-x"></i><p>No activity yet.</p></div>
      <?php endif; ?>
      <?php while($l=$logs->fetch_assoc()):
        $dc = $dot_colors[$l['module']] ?? '#585872'; ?>
      <div class="timeline-item">
        <div class="timeline-dot" style="background:<?= $dc ?>;box-shadow:0 0 6px <?= $dc ?>66"></div>
        <div style="flex:1;min-width:0">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
            <div style="font-size:13px;font-weight:600;color:var(--tx1)">
              <?= htmlspecialchars($l['action']) ?>
              <span style="font-weight:400;color:var(--tx3);font-size:12px">
                by <?= htmlspecialchars($l['name'] ?? 'System') ?>
                <?php if($l['role']): ?>
                <span class="badge badge-gray" style="font-size:10px;padding:1px 7px;margin-left:4px"><?= ucfirst(str_replace('_',' ',$l['role'])) ?></span>
                <?php endif; ?>
              </span>
            </div>
            <span style="font-size:11px;color:var(--tx3);white-space:nowrap"><?= date('d M Y, h:i A',strtotime($l['created_at'])) ?></span>
          </div>
          <div style="font-size:12px;color:var(--tx2);margin-top:2px"><?= htmlspecialchars($l['description']) ?></div>
          <span style="font-size:10px;background:var(--brand-bg);color:var(--brand-light);border:1px solid var(--brand-border);padding:1px 8px;border-radius:20px;display:inline-block;margin-top:5px;text-transform:uppercase;letter-spacing:0.5px"><?= ucfirst($l['module']) ?></span>
        </div>
      </div>
      <?php endwhile; ?>
      </div>
    </div>
  </div>
</div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
