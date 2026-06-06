<?php
require_once 'config/db.php';
requireLogin();

// Handle quotation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quote'])) {
    $rfq_id = intval($_POST['rfq_id']);
    $vendor_id = intval($_POST['vendor_id']);
    $delivery = intval($_POST['delivery_days']);
    $notes = trim($_POST['notes']);
    $total = 0;
    $items_data = $_POST['items'] ?? [];
    foreach ($items_data as $it) { $total += floatval($it['price']) * floatval($it['qty']); }

    // Check existing
    $existing = $conn->query("SELECT id FROM quotations WHERE rfq_id=$rfq_id AND vendor_id=$vendor_id")->fetch_assoc();
    if ($existing) {
        $qid = $existing['id'];
        $conn->query("UPDATE quotations SET total_amount=$total, delivery_days=$delivery, notes='".($conn->real_escape_string($notes))."' WHERE id=$qid");
        $conn->query("DELETE FROM quotation_items WHERE quotation_id=$qid");
    } else {
        $stmt = $conn->prepare("INSERT INTO quotations (rfq_id,vendor_id,total_amount,delivery_days,notes,status) VALUES (?,?,?,?,?,'submitted')");
        $stmt->bind_param("iidis", $rfq_id, $vendor_id, $total, $delivery, $notes);
        $stmt->execute();
        $qid = $conn->insert_id;
    }
    foreach ($items_data as $it) {
        if (!empty($it['name'])) {
            $nm=$it['name']; $qty=floatval($it['qty']); $unit=$it['unit']; $price=floatval($it['price']); $tp=$qty*$price;
            $stmt2 = $conn->prepare("INSERT INTO quotation_items (quotation_id,item_name,quantity,unit,unit_price,total_price) VALUES (?,?,?,?,?,?)");
            $stmt2->bind_param("isdsdd", $qid, $nm, $qty, $unit, $price, $tp);
            $stmt2->execute();
        }
    }
    logActivity($conn, 'Quotation Submitted', "Quotation submitted for RFQ #$rfq_id — ₹".number_format($total,2), 'quotation', $qid);
    header('Location: compare.php?rfq_id='.$rfq_id.'&submitted=1'); exit;
}

// Select best vendor
if (isset($_GET['select'])) {
    $qid = intval($_GET['select']);
    $rfq_id = intval($_GET['rfq_id'] ?? 0);
    $conn->query("UPDATE quotations SET status='rejected' WHERE rfq_id=$rfq_id AND id != $qid");
    $conn->query("UPDATE quotations SET status='selected' WHERE id=$qid");
    // Create approval request
    $q = $conn->query("SELECT * FROM quotations WHERE id=$qid")->fetch_assoc();
    $existing_appr = $conn->query("SELECT id FROM approvals WHERE rfq_id=$rfq_id")->fetch_assoc();
    if (!$existing_appr) {
        $uid = $_SESSION['user_id'];
        $conn->query("INSERT INTO approvals (quotation_id,rfq_id,requested_by,status,remarks) VALUES ($qid,$rfq_id,$uid,'pending','Selected for best pricing and delivery')");
    }
    logActivity($conn, 'Vendor Selected', "Quotation #$qid selected, approval requested", 'quotation', $qid);
    header('Location: approvals.php?rfq_id='.$rfq_id.'&selected=1'); exit;
}

$rfq_id = intval($_GET['rfq_id'] ?? 0);
$rfqs = $conn->query("SELECT id, rfq_number, title FROM rfqs ORDER BY created_at DESC");

$rfq = null; $quotations = []; $rfq_items_list = [];
if ($rfq_id) {
    $rfq = $conn->query("SELECT * FROM rfqs WHERE id=$rfq_id")->fetch_assoc();
    $ri = $conn->query("SELECT * FROM rfq_items WHERE rfq_id=$rfq_id");
    while($r=$ri->fetch_assoc()) $rfq_items_list[] = $r;
    $qs = $conn->query("SELECT q.*, v.company_name, v.rating FROM quotations q JOIN vendors v ON q.vendor_id=v.id WHERE q.rfq_id=$rfq_id ORDER BY q.total_amount ASC");
    while($q=$qs->fetch_assoc()) {
        $items = [];
        $qi = $conn->query("SELECT * FROM quotation_items WHERE quotation_id={$q['id']}");
        while($i=$qi->fetch_assoc()) $items[] = $i;
        $q['items'] = $items;
        $quotations[] = $q;
    }
}

$vendor_options = $conn->query("SELECT v.id, v.company_name FROM rfq_vendors rv JOIN vendors v ON rv.vendor_id=v.id WHERE rv.rfq_id=$rfq_id");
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
      <h1><i class="ti ti-columns" style="color:var(--brand)"></i> Quotation Comparison</h1>
    <div style="display:flex;gap:10px">
      <?php if($rfq_id): ?>
      <button class="btn" onclick="openModal('submitQuoteModal')"><i class="ti ti-plus"></i> Submit Quotation</button>
      <?php endif; ?>
    </div>
  </div><!-- /topbar -->
  <div class="content">

    <?php if(isset($_GET['submitted'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> Quotation submitted successfully!</div>
    <?php endif; ?>
    <?php if(isset($_GET['selected'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> Vendor selected! Approval request created.</div>
    <?php endif; ?>

    <div class="card">
      <form method="GET" style="display:flex;gap:10px;align-items:flex-end">
        <div><label>Select RFQ to Compare</label>
          <select name="rfq_id" style="width:320px" onchange="this.form.submit()">
            <option value="">— Select RFQ —</option>
            <?php while($r=$rfqs->fetch_assoc()): ?>
            <option value="<?= $r['id'] ?>" <?= $rfq_id==$r['id']?'selected':'' ?>><?= htmlspecialchars($r['rfq_number'].' — '.$r['title']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </form>
    </div>

    <?php if($rfq && count($quotations) > 0):
      $min_amt = min(array_column($quotations, 'total_amount'));
      $min_days = min(array_column($quotations, 'delivery_days'));
    ?>
    <div class="card">
      <div class="card-title">
        <?= htmlspecialchars($rfq['rfq_number']) ?> — <?= htmlspecialchars($rfq['title']) ?>
        <span class="badge badge-info"><?= count($quotations) ?> quotations received</span>
      </div>
      <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th style="min-width:160px">Parameter</th>
            <?php foreach($quotations as $q): ?>
            <th class="col-vendor">
              <div style="font-weight:600"><?= htmlspecialchars($q['company_name']) ?></div>
              <div class="stars"><?= str_repeat('★',round($q['rating'])) ?><?= str_repeat('☆',5-round($q['rating'])) ?></div>
              <?php if($q['status']==='selected'): ?>
              <span class="badge badge-success" style="margin-top:4px">✓ Selected</span>
              <?php elseif($q['status']==='rejected'): ?>
              <span class="badge badge-danger" style="margin-top:4px">Rejected</span>
              <?php endif; ?>
            </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach($rfq_items_list as $item): ?>
          <tr>
            <td style="color:var(--tx2)"><?= htmlspecialchars($item['item_name']) ?> (<?= $item['quantity'] ?> <?= $item['unit'] ?>)</td>
            <?php foreach($quotations as $q):
              $line = null;
              foreach($q['items'] as $qi) { if(stripos($qi['item_name'], $item['item_name']) !== false) { $line = $qi; break; } }
              $is_lowest = $line && $line['unit_price'] == min(array_map(function($qq) use ($item) {
                foreach($qq['items'] as $qi) { if(stripos($qi['item_name'],$item['item_name'])!==false) return $qi['unit_price']; } return PHP_INT_MAX;
              }, $quotations));
            ?>
            <td class="col-vendor <?= $is_lowest ? 'highlight-best' : '' ?>">
              <?php if($line): ?>
              ₹<?= number_format($line['unit_price'],2) ?>/<?= $line['unit'] ?><br>
              <small>Total: ₹<?= number_format($line['total_price'],2) ?></small>
              <?php if($is_lowest): ?> <span style="font-size:11px;color:var(--green)">✓ Lowest</span><?php endif; ?>
              <?php else: ?>–<?php endif; ?>
            </td>
            <?php endforeach; ?>
          </tr>
          <?php endforeach; ?>
          <tr style="background:var(--bg-2);font-weight:600">
            <td>Total Amount (excl. GST)</td>
            <?php foreach($quotations as $q): ?>
            <td class="col-vendor <?= $q['total_amount']==$min_amt?'highlight-best':'' ?>">
              ₹<?= number_format($q['total_amount'],2) ?>
              <?php if($q['total_amount']==$min_amt): ?><br><small style="color:var(--green)">✓ Best Price</small><?php endif; ?>
            </td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td style="color:var(--tx2)">Delivery Time</td>
            <?php foreach($quotations as $q): ?>
            <td class="col-vendor <?= $q['delivery_days']==$min_days?'highlight-best':'' ?>"><?= $q['delivery_days'] ?> days<?= $q['delivery_days']==$min_days?' ✓ Fastest':'' ?></td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td style="color:var(--tx2)">Notes</td>
            <?php foreach($quotations as $q): ?>
            <td class="col-vendor" style="font-size:12px"><?= htmlspecialchars($q['notes']) ?></td>
            <?php endforeach; ?>
          </tr>
          <?php if(in_array($_SESSION['role'],['admin','procurement_officer','manager'])): ?>
          <tr>
            <td></td>
            <?php foreach($quotations as $q): ?>
            <td class="col-vendor">
              <?php if($q['status'] !== 'selected' && $q['status'] !== 'rejected'): ?>
              <a href="compare.php?rfq_id=<?= $rfq_id ?>&select=<?= $q['id'] ?>" class="btn btn-primary btn-sm" onclick="return confirm('Select this vendor and send for approval?')">
                <i class="ti ti-check"></i> Select & Approve
              </a>
              <?php elseif($q['status']==='selected'): ?>
              <a href="approvals.php" class="btn btn-success btn-sm"><i class="ti ti-arrow-right"></i> Go to Approval</a>
              <?php endif; ?>
            </td>
            <?php endforeach; ?>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>

    <?php elseif($rfq): ?>
    <div class="card"><div class="empty-state"><i class="ti ti-receipt-off"></i><p>No quotations received yet for this RFQ.<br>Click "Submit Quotation" to add one.</p></div></div>
    <?php elseif($rfq_id): ?>
    <div class="card"><div class="empty-state"><i class="ti ti-file-x"></i><p>RFQ not found.</p></div></div>
    <?php endif; ?>

  </div>
</div>
</div>

<!-- Submit Quotation Modal -->
<?php if($rfq_id): ?>
<div class="modal-overlay" id="submitQuoteModal" style="display:none">
  <div class="modal" style="width:600px">
    <div class="modal-header">
      <h3 class="modal-title">Submit Quotation for <?= htmlspecialchars($rfq['rfq_number'] ?? '') ?></h3>
      <button class="close-btn" onclick="closeModal('submitQuoteModal')"><i class="ti ti-x"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="submit_quote" value="1">
      <input type="hidden" name="rfq_id" value="<?= $rfq_id ?>">
      <div class="form-row">
        <div class="form-group"><label>Vendor *</label>
          <select name="vendor_id" required>
            <option value="">Select vendor</option>
            <?php if($vendor_options) while($vo=$vendor_options->fetch_assoc()): ?>
            <option value="<?= $vo['id'] ?>"><?= htmlspecialchars($vo['company_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group"><label>Delivery Days *</label><input type="number" name="delivery_days" min="1" required placeholder="e.g. 7"></div>
      </div>

      <div style="font-weight:600;font-size:13px;margin-bottom:8px">Quoted Items</div>
      <table id="quote-items-table" style="margin-bottom:8px;font-size:13px">
        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Unit Price (₹)</th><th>Total</th><th></th></tr></thead>
        <tbody>
          <?php foreach($rfq_items_list as $i=>$it): ?>
          <tr>
            <td><input type="text" name="items[<?=$i?>][name]" value="<?= htmlspecialchars($it['item_name']) ?>" required></td>
            <td><input type="number" name="items[<?=$i?>][qty]" value="<?= $it['quantity'] ?>" step="0.01" style="width:70px" oninput="calcRow(this)"></td>
            <td><input type="text" name="items[<?=$i?>][unit]" value="<?= htmlspecialchars($it['unit']) ?>" style="width:70px"></td>
            <td><input type="number" name="items[<?=$i?>][price]" placeholder="0.00" step="0.01" style="width:100px" oninput="calcRow(this)"></td>
            <td class="row-total">₹0.00</td>
            <td></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button type="button" class="btn btn-sm" onclick="addQuoteItemRow('quote-items-table')"><i class="ti ti-plus"></i> Add Row</button>

      <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:8px;padding-top:12px;border-top:1px solid var(--b1)">
        <div style="font-size:13px;color:var(--tx2)">Subtotal: <span id="sub-total">₹0.00</span> | GST (18%): <span id="gst-amount">₹0.00</span> | <strong>Grand Total: <span id="grand-total">₹0.00</span></strong></div>
      </div>

      <div class="form-group" style="margin-top:12px"><label>Notes / Terms</label><textarea name="notes" rows="2" placeholder="Warranty, payment terms, special conditions..."></textarea></div>
      <div style="display:flex;justify-content:flex-end;gap:10px">
        <button type="button" class="btn" onclick="closeModal('submitQuoteModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="ti ti-send"></i> Submit Quotation</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script src="assets/js/main.js"></script>
</body>
</html>
