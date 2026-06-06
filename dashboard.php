<?php
require_once 'config/db.php';
requireLogin();

$active_rfqs    = intval($conn->query("SELECT COUNT(*) as c FROM rfqs WHERE status IN ('open','draft')")->fetch_assoc()['c']);
$pending_appr   = intval($conn->query("SELECT COUNT(*) as c FROM approvals WHERE status='pending'")->fetch_assoc()['c']);
$total_pos      = intval($conn->query("SELECT COUNT(*) as c FROM purchase_orders")->fetch_assoc()['c']);
$total_spend    = floatval($conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM invoices")->fetch_assoc()['s']);
$total_vendors  = intval($conn->query("SELECT COUNT(*) as c FROM vendors WHERE status='active'")->fetch_assoc()['c']);
$recent_rfqs    = $conn->query("SELECT r.*,u.name as creator FROM rfqs r LEFT JOIN users u ON r.created_by=u.id ORDER BY r.created_at DESC LIMIT 6");
$approval_queue = $conn->query("SELECT a.*,r.title as rfq_title,v.company_name,q.total_amount FROM approvals a JOIN quotations q ON a.quotation_id=q.id JOIN rfqs r ON a.rfq_id=r.id JOIN vendors v ON q.vendor_id=v.id WHERE a.status='pending' LIMIT 4");
$recent_invoices= $conn->query("SELECT i.*,v.company_name FROM invoices i LEFT JOIN vendors v ON i.vendor_id=v.id ORDER BY i.created_at DESC LIMIT 5");
$logs           = $conn->query("SELECT al.*,u.name FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 8");
$dot_colors     = ['rfq'=>'#818cf8','quotation'=>'#a78bfa','approval'=>'#eab308','invoice'=>'#22c55e','auth'=>'#585872','vendor'=>'#22d3ee'];
$sc             = ['open'=>'info','closed'=>'gray','awarded'=>'success','draft'=>'warning','pending'=>'warning','approved'=>'success','rejected'=>'danger','generated'=>'primary','paid'=>'success','sent'=>'info'];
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

<!-- Page Loader -->
<div id="page-loader">
  <div class="loader-logo">VB</div>
  <div class="loader-bar"></div>
</div>

<div class="app">
<?php include 'includes/sidebar.php'; ?>
<div class="main">

  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="menu-btn" onclick="openSidebar()"><i class="ti ti-menu-2"></i></button>
      <h1>Dashboard</h1>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
      <span style="font-size:12px;color:var(--tx3)"><?=date('d M Y, D')?></span>
      <!-- Notification Bell -->
      <div class="notif-wrapper">
        <button class="notif-btn" id="notifBtn" onclick="toggleNotifications()" title="Notifications">
          <i class="ti ti-bell"></i>
        </button>
      </div>
      <?php if(in_array($_SESSION['role'],['procurement_officer','admin'])): ?>
      <a href="rfq.php?action=new" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> New RFQ</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="content">

    <!-- Quick Actions -->
    <div class="quick-actions">
      <a href="vendors.php" class="quick-card">
        <i class="ti ti-building-store" style="color:var(--cyan)"></i>
        <span class="quick-card-label">Manage Vendors</span>
      </a>
      <a href="rfq.php?action=new" class="quick-card">
        <i class="ti ti-file-plus" style="color:var(--brand-light)"></i>
        <span class="quick-card-label">Create RFQ</span>
      </a>
      <a href="compare.php" class="quick-card">
        <i class="ti ti-columns" style="color:var(--yellow)"></i>
        <span class="quick-card-label">Compare Quotes</span>
      </a>
      <a href="invoice.php" class="quick-card">
        <i class="ti ti-file-invoice" style="color:var(--green)"></i>
        <span class="quick-card-label">View Invoices</span>
      </a>
    </div>

    <!-- Metric Cards -->
    <div class="metrics">
      <div class="metric-card">
        <div class="metric-icon" style="background:rgba(91,94,244,0.15);color:#818cf8"><i class="ti ti-file-text"></i></div>
        <div class="metric-val" id="stat-rfqs" data-count="<?=$active_rfqs?>" style="color:#818cf8"><?=$active_rfqs?></div>
        <div class="metric-label">Active RFQs</div>
        <div class="metric-sub"><a href="rfq.php" style="color:var(--brand-light);text-decoration:none;font-weight:600;font-size:11px">View all →</a></div>
      </div>
      <div class="metric-card">
        <div class="metric-icon" style="background:rgba(234,179,8,0.15);color:#eab308"><i class="ti ti-clock-check"></i></div>
        <div class="metric-val" id="stat-appr" data-count="<?=$pending_appr?>" style="color:#eab308"><?=$pending_appr?></div>
        <div class="metric-label">Pending Approvals</div>
        <div class="metric-sub"><a href="approvals.php" style="color:#eab308;text-decoration:none;font-weight:600;font-size:11px">Review →</a></div>
      </div>
      <div class="metric-card">
        <div class="metric-icon" style="background:rgba(34,197,94,0.15);color:#22c55e"><i class="ti ti-shopping-cart"></i></div>
        <div class="metric-val" id="stat-pos" data-count="<?=$total_pos?>" style="color:#22c55e"><?=$total_pos?></div>
        <div class="metric-label">Purchase Orders</div>
        <div class="metric-sub"><a href="invoice.php" style="color:#22c55e;text-decoration:none;font-weight:600;font-size:11px">View all →</a></div>
      </div>
      <div class="metric-card">
        <div class="metric-icon" style="background:rgba(34,211,238,0.15);color:#22d3ee"><i class="ti ti-currency-rupee"></i></div>
        <div class="metric-val" style="color:#22d3ee">₹<?=number_format($total_spend/100000,1)?>L</div>
        <div class="metric-label">Total Spend</div>
        <div class="metric-sub" style="color:var(--tx3);font-size:11px"><?=$total_vendors?> active vendors</div>
      </div>
    </div>

    <div class="grid-2">
      <!-- Recent RFQs -->
      <div class="card">
        <div class="card-title">Recent RFQs <a href="rfq.php" class="btn btn-sm"><i class="ti ti-arrow-right"></i> All</a></div>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>RFQ #</th><th>Title</th><th>Status</th></tr></thead>
            <tbody>
            <?php if($recent_rfqs->num_rows===0): ?>
            <tr><td colspan="3"><div class="empty-state" style="padding:20px"><i class="ti ti-file-x"></i><p>No RFQs yet</p></div></td></tr>
            <?php endif; ?>
            <?php while($r=$recent_rfqs->fetch_assoc()): $c=$sc[$r['status']]?? 'gray'; ?>
            <tr>
              <td><a href="rfq.php?id=<?=$r['id']?>" style="color:var(--brand-light);font-weight:700;text-decoration:none"><?=htmlspecialchars($r['rfq_number'])?></a></td>
              <td style="color:var(--tx2);font-size:12px"><?=htmlspecialchars($r['title'])?></td>
              <td><span class="badge badge-<?=$c?>"><?=ucfirst($r['status'])?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Approval Queue or Invoices -->
      <?php if(canApprove()): ?>
      <div class="card">
        <div class="card-title">
          Approval Queue
          <?php if($pending_appr>0): ?><span class="badge badge-warning"><?=$pending_appr?> pending</span><?php endif; ?>
        </div>
        <?php if($approval_queue->num_rows===0): ?>
        <div class="empty-state" style="padding:28px"><i class="ti ti-checks"></i><p>All clear! No pending approvals.</p></div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px">
        <?php while($a=$approval_queue->fetch_assoc()): ?>
        <div style="padding:12px;background:rgba(234,179,8,0.06);border:1px solid rgba(234,179,8,0.2);border-radius:var(--r-sm)">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
            <div>
              <div style="font-size:13px;font-weight:700;color:var(--tx1)"><?=htmlspecialchars($a['rfq_title'])?></div>
              <div style="font-size:11px;color:var(--tx3);margin-top:2px"><?=htmlspecialchars($a['company_name'])?> · ₹<?=number_format($a['total_amount'],2)?></div>
            </div>
            <span class="badge badge-warning">Pending</span>
          </div>
          <div style="display:flex;gap:6px">
            <a href="approvals.php?action=approve&id=<?=$a['id']?>" class="btn btn-success btn-sm" onclick="return confirm('Approve and generate PO?')"><i class="ti ti-check"></i> Approve</a>
            <a href="approvals.php?action=reject&id=<?=$a['id']?>"  class="btn btn-danger btn-sm"  onclick="return confirm('Reject this request?')"><i class="ti ti-x"></i> Reject</a>
          </div>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <div class="card">
        <div class="card-title">Recent Invoices <a href="invoice.php" class="btn btn-sm">View all</a></div>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>Invoice #</th><th>Vendor</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php if($recent_invoices->num_rows===0): ?>
            <tr><td colspan="4"><div class="empty-state" style="padding:20px"><i class="ti ti-file-off"></i><p>No invoices yet</p></div></td></tr>
            <?php endif; ?>
            <?php while($inv=$recent_invoices->fetch_assoc()): $c=$sc[$inv['status']]?? 'gray'; ?>
            <tr>
              <td><a href="invoice.php?view=<?=$inv['id']?>" style="color:var(--brand-light);font-weight:700;text-decoration:none"><?=htmlspecialchars($inv['invoice_number'])?></a></td>
              <td style="font-size:12px;color:var(--tx2)"><?=htmlspecialchars($inv['company_name']??'—')?></td>
              <td style="font-weight:700">₹<?=number_format($inv['total_amount'],2)?></td>
              <td><span class="badge badge-<?=$c?>"><?=ucfirst($inv['status'])?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Activity Timeline -->
    <div class="card">
      <div class="card-title">Recent Activity <a href="activity.php" class="btn btn-sm">View all</a></div>
      <div class="timeline">
      <?php if($logs->num_rows===0): ?>
      <div class="empty-state" style="padding:20px"><i class="ti ti-list-x"></i><p>No activity yet</p></div>
      <?php endif; ?>
      <?php while($l=$logs->fetch_assoc()):
        $dc = $dot_colors[$l['module']] ?? '#585872'; ?>
      <div class="timeline-item">
        <div class="timeline-dot" style="background:<?=$dc?>;box-shadow:0 0 6px <?=$dc?>88"></div>
        <div style="flex:1;min-width:0">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
            <div style="font-size:13px;font-weight:600;color:var(--tx1)">
              <?=htmlspecialchars($l['action'])?>
              <span style="font-weight:400;color:var(--tx3);font-size:12px"> by <?=htmlspecialchars($l['name']??'System')?></span>
            </div>
            <span style="font-size:11px;color:var(--tx3);white-space:nowrap;flex-shrink:0"><?=date('d M, h:i A',strtotime($l['created_at']))?></span>
          </div>
          <div style="font-size:12px;color:var(--tx2);margin-top:2px"><?=htmlspecialchars($l['description'])?></div>
        </div>
      </div>
      <?php endwhile; ?>
      </div>
    </div>

  </div>
</div>
</div>
<script src="assets/js/main.js"></script>
<script>
// Show welcome toast on first visit
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        showToast('Welcome back!', '<?=htmlspecialchars($_SESSION['name'])?> · <?=ucfirst(str_replace('_',' ',$_SESSION['role']))?>', 'info', 3000);
    }, 1200);
});
</script>
</body>
</html>
