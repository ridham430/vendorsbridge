<?php
require_once 'config/db.php';
requireLogin();

if (isset($_GET['action']) && in_array($_GET['action'],['approve','reject']) && canApprove()) {
    $id     = intval($_GET['id']);
    $status = $_GET['action'] === 'approve' ? 'approved' : 'rejected';
    $uid    = $_SESSION['user_id'];
    $stmt   = $conn->prepare("UPDATE approvals SET status=?,approved_by=?,actioned_at=NOW() WHERE id=?");
    $stmt->bind_param("sii",$status,$uid,$id);
    $stmt->execute();

    if ($status === 'approved') {
        $appr = $conn->query("SELECT a.*,q.vendor_id,q.total_amount,q.rfq_id,q.id as qid FROM approvals a JOIN quotations q ON a.quotation_id=q.id WHERE a.id=$id")->fetch_assoc();
        if ($appr) {
            $po_num  = generateNumber('PO',$conn,'purchase_orders','po_number');
            $sub     = floatval($appr['total_amount']);
            $cgst    = round($sub*0.09,2);
            $sgst    = round($sub*0.09,2);
            $total   = $sub+$cgst+$sgst;
            $cuid    = $_SESSION['user_id'];
            $rfq_id  = intval($appr['rfq_id']);
            $quot_id = intval($appr['qid']);
            $vend_id = intval($appr['vendor_id']);
            $appr_id = intval($id);
            $stmt2   = $conn->prepare("INSERT INTO purchase_orders (po_number,rfq_id,quotation_id,vendor_id,approval_id,subtotal,cgst,sgst,total_amount,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,'generated',?)");
            $stmt2->bind_param("siiiiddddi",$po_num,$rfq_id,$quot_id,$vend_id,$appr_id,$sub,$cgst,$sgst,$total,$cuid);
            $stmt2->execute();
            $po_id   = $conn->insert_id;
            $inv_num = generateNumber('INV',$conn,'invoices','invoice_number');
            $po_int  = intval($po_id);
            $stmt3   = $conn->prepare("INSERT INTO invoices (invoice_number,po_id,vendor_id,subtotal,cgst,sgst,total_amount,status,created_by) VALUES (?,?,?,?,?,?,?,'generated',?)");
            $stmt3->bind_param("siiddddi",$inv_num,$po_int,$vend_id,$sub,$cgst,$sgst,$total,$cuid);
            $stmt3->execute();
            logActivity($conn,'PO Generated',"Auto-generated $po_num + $inv_num",'approval',$id);
        }
    }
    logActivity($conn,'Approval '.ucfirst($status),"Approval #$id ".strtolower($status),'approval',$id);
    header('Location: approvals.php?done=1&action='.$status); exit;
}

$status_f  = trim($_GET['status'] ?? '');
$where     = $status_f ? "WHERE a.status='".$conn->real_escape_string($status_f)."'" : "";
$approvals = $conn->query("SELECT a.*,r.title as rfq_title,r.rfq_number,v.company_name,q.total_amount,q.delivery_days,u1.name as req_name,u2.name as app_name FROM approvals a JOIN quotations q ON a.quotation_id=q.id JOIN rfqs r ON a.rfq_id=r.id JOIN vendors v ON q.vendor_id=v.id LEFT JOIN users u1 ON a.requested_by=u1.id LEFT JOIN users u2 ON a.approved_by=u2.id $where ORDER BY a.requested_at DESC");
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
      <h1>Approval Workflow</h1>
    </div>
  </div>

  <div class="content">

    <?php if(isset($_GET['done'])): ?>
    <div class="alert alert-<?= $_GET['action']==='approve'?'success':'danger' ?>">
      <i class="ti ti-<?= $_GET['action']==='approve'?'check':'x' ?>"></i>
      <?= $_GET['action']==='approve' ? '✅ Approved! PO & Invoice auto-generated.' : 'Rejected.' ?>
      <?php if($_GET['action']==='approve'): ?> <a href="invoice.php" style="color:inherit;font-weight:700;margin-left:6px">View Invoice →</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if(isset($_GET['selected'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> Vendor selected! Approval request created.</div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
      <?php foreach([''=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $val=>$label): ?>
      <a href="approvals.php?status=<?= $val ?>" class="filter-tab <?= $status_f===$val?'active':'' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <?php if($approvals->num_rows === 0): ?>
    <div class="card"><div class="empty-state"><i class="ti ti-checks"></i><p>No approval requests found.</p></div></div>
    <?php endif; ?>

    <?php while($a=$approvals->fetch_assoc()):
      $sc_map = ['pending'=>'warning','approved'=>'success','rejected'=>'danger'];
      $sc = $sc_map[$a['status']] ?? 'gray';
      $border_colors = ['pending'=>'var(--yellow)','approved'=>'var(--green)','rejected'=>'var(--red)'];
      $bc = $border_colors[$a['status']] ?? 'var(--b1)';
    ?>
    <div class="card" style="border-left:3px solid <?= $bc ?>;margin-bottom:14px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px">
        <div>
          <div style="font-size:15px;font-weight:700;color:var(--tx1)"><?= htmlspecialchars($a['rfq_title']) ?></div>
          <div style="font-size:12px;color:var(--tx3);margin-top:3px">
            <?= htmlspecialchars($a['rfq_number']) ?> · Vendor: <strong style="color:var(--tx2)"><?= htmlspecialchars($a['company_name']) ?></strong>
          </div>
        </div>
        <span class="badge badge-<?= $sc ?>" style="font-size:12px"><?= ucfirst($a['status']) ?></span>
      </div>

      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px">
        <div style="background:rgba(255,255,255,0.03);padding:12px 14px;border-radius:var(--r-sm);border:1px solid var(--b1)">
          <div style="font-size:10px;color:var(--tx3);text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px">Amount</div>
          <div style="font-size:16px;font-weight:800;color:var(--tx1)">₹<?= number_format($a['total_amount'],2) ?></div>
          <div style="font-size:11px;color:var(--tx3)">+18% GST → ₹<?= number_format($a['total_amount']*1.18,2) ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:12px 14px;border-radius:var(--r-sm);border:1px solid var(--b1)">
          <div style="font-size:10px;color:var(--tx3);text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px">Delivery</div>
          <div style="font-size:16px;font-weight:800;color:var(--tx1)"><?= $a['delivery_days'] ?> days</div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:12px 14px;border-radius:var(--r-sm);border:1px solid var(--b1)">
          <div style="font-size:10px;color:var(--tx3);text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px">Remarks</div>
          <div style="font-size:12px;color:var(--tx2)"><?= htmlspecialchars($a['remarks'] ?: '—') ?></div>
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
        <div style="font-size:11px;color:var(--tx3)">
          Requested by <strong style="color:var(--tx2)"><?= htmlspecialchars($a['req_name'] ?? '—') ?></strong>
          · <?= date('d M Y, h:i A',strtotime($a['requested_at'])) ?>
          <?php if($a['actioned_at']): ?>
          · <?= ucfirst($a['status']) ?> by <strong style="color:var(--tx2)"><?= htmlspecialchars($a['app_name'] ?? '—') ?></strong>
          on <?= date('d M Y',strtotime($a['actioned_at'])) ?>
          <?php endif; ?>
        </div>
        <?php if($a['status']==='pending' && canApprove()): ?>
        <div style="display:flex;gap:8px">
          <a href="approvals.php?action=approve&id=<?= $a['id'] ?>" class="btn btn-success" onclick="return confirm('Approve and auto-generate PO + Invoice?')">
            <i class="ti ti-check"></i> Approve & Generate PO
          </a>
          <a href="approvals.php?action=reject&id=<?= $a['id'] ?>" class="btn btn-danger" onclick="return confirm('Reject this request?')">
            <i class="ti ti-x"></i> Reject
          </a>
        </div>
        <?php elseif(!canApprove() && $a['status']==='pending'): ?>
        <span style="font-size:12px;color:var(--tx3);display:flex;align-items:center;gap:6px">
          <i class="ti ti-lock"></i> Only Manager/Admin can approve
        </span>
        <?php endif; ?>
      </div>
    </div>
    <?php endwhile; ?>

  </div>
</div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
