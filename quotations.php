<?php
require_once 'config/db.php';
requireLogin();
$rfq_id = intval($_GET['rfq_id'] ?? 0);
$where  = $rfq_id ? "WHERE q.rfq_id=$rfq_id" : "";
$quotes = $conn->query("SELECT q.*,v.company_name,r.rfq_number,r.title FROM quotations q JOIN vendors v ON q.vendor_id=v.id JOIN rfqs r ON q.rfq_id=r.id $where ORDER BY q.submitted_at DESC");
$sc = ['submitted'=>'info','under_review'=>'warning','selected'=>'success','rejected'=>'danger'];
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
      <h1>Quotations</h1>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
      <a href="compare.php" class="btn btn-primary"><i class="ti ti-columns"></i> Compare Quotes</a>
    </div>
  </div>
  <div class="content">
    <div class="card" style="padding:0;overflow:hidden">
      <div style="padding:16px 20px;border-bottom:1px solid var(--b1)">
        <span style="font-size:13px;font-weight:700;color:var(--tx1)">All Quotations</span>
      </div>
      <div style="overflow-x:auto">
        <table>
          <thead><tr><th>RFQ</th><th>Vendor</th><th>Amount</th><th>Delivery</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php if($quotes->num_rows===0): ?>
          <tr><td colspan="7"><div class="empty-state"><i class="ti ti-receipt-off"></i><p>No quotations yet.</p></div></td></tr>
          <?php endif; ?>
          <?php while($q=$quotes->fetch_assoc()): $c=$sc[$q['status']]?? 'gray'; ?>
          <tr>
            <td>
              <div style="font-weight:700;color:var(--brand-light)"><?= htmlspecialchars($q['rfq_number']) ?></div>
              <div style="font-size:11px;color:var(--tx3)"><?= htmlspecialchars($q['title']) ?></div>
            </td>
            <td style="font-weight:600;color:var(--tx1)"><?= htmlspecialchars($q['company_name']) ?></td>
            <td style="font-weight:700;color:var(--tx1)">₹<?= number_format($q['total_amount'],2) ?></td>
            <td style="color:var(--tx2)"><?= $q['delivery_days'] ?> days</td>
            <td style="color:var(--tx3);font-size:12px"><?= date('d M Y',strtotime($q['submitted_at'])) ?></td>
            <td><span class="badge badge-<?= $c ?>"><?= ucfirst($q['status']) ?></span></td>
            <td><a href="compare.php?rfq_id=<?= $q['rfq_id'] ?>" class="btn btn-sm"><i class="ti ti-columns"></i> Compare</a></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
