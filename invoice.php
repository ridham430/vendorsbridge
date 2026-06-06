<?php
require_once 'config/db.php';
requireLogin();

// Mark invoice as paid/sent
if (isset($_GET['mark'])) {
    $id = intval($_GET['id']); $status = $_GET['mark'];
    if (in_array($status, ['sent','paid'])) {
        $conn->query("UPDATE invoices SET status='$status' WHERE id=$id");
        logActivity($conn, 'Invoice '.ucfirst($status), "Invoice #$id marked as $status", 'invoice', $id);
    }
    header('Location: invoice.php?done='.$status); exit;
}

// "Send email" simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $id = intval($_POST['invoice_id']);
    $conn->query("UPDATE invoices SET status='sent' WHERE id=$id");
    logActivity($conn, 'Invoice Emailed', "Invoice #$id sent via email to ".$_POST['email'], 'invoice', $id);
    header('Location: invoice.php?view='.$id.'&emailed=1'); exit;
}

// Fetch single invoice
$view = null; $po = null;
if (isset($_GET['view'])) {
    $id = intval($_GET['view']);
    $view = $conn->query("SELECT i.*, v.company_name, v.email as vendor_email, v.gst_number, v.city, v.state, u.name as creator FROM invoices i LEFT JOIN vendors v ON i.vendor_id=v.id LEFT JOIN users u ON i.created_by=u.id WHERE i.id=$id")->fetch_assoc();
    if ($view) {
        $po = $conn->query("SELECT po.*, r.rfq_number, r.title FROM purchase_orders po LEFT JOIN rfqs r ON po.rfq_id=r.id WHERE po.id={$view['po_id']}")->fetch_assoc();
        $po_items = $conn->query("SELECT qi.* FROM quotation_items qi JOIN purchase_orders po ON qi.quotation_id=po.quotation_id WHERE po.id={$po['id']}");
    }
}

$invoices = $conn->query("SELECT i.*, v.company_name FROM invoices i LEFT JOIN vendors v ON i.vendor_id=v.id ORDER BY i.created_at DESC");
$sc_inv = ['generated'=>'primary','sent'=>'info','paid'=>'success'];
$sc_po  = ['generated'=>'primary','sent'=>'info','delivered'=>'warning','completed'=>'success'];
$pos = $conn->query("SELECT po.*, v.company_name, r.rfq_number FROM purchase_orders po LEFT JOIN vendors v ON po.vendor_id=v.id LEFT JOIN rfqs r ON po.rfq_id=r.id ORDER BY po.created_at DESC");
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

  <?php if($view): ?>
  <!-- INVOICE VIEW -->
  <div class="topbar no-print">
    <h1><i class="ti ti-file-invoice" style="color:var(--brand)"></i> Invoice <?= htmlspecialchars($view['invoice_number']) ?></h1>
    <div style="display:flex;gap:8px">
      <a href="invoice.php" class="btn no-print"><i class="ti ti-arrow-left"></i> Back</a>
      <button class="btn no-print" onclick="window.print()"><i class="ti ti-printer"></i> Print</button>
      <a href="invoice.php?mark=paid&id=<?= $view['id'] ?>" class="btn btn-success no-print" onclick="return confirm('Mark as paid?')"><i class="ti ti-check"></i> Mark Paid</a>
      <button class="btn btn-primary no-print" onclick="openModal('emailModal')"><i class="ti ti-mail"></i> Send Email</button>
    </div>
  </div><!-- /topbar -->
  <div class="content">
    <?php if(isset($_GET['emailed'])): ?>
    <div class="alert alert-success no-print"><i class="ti ti-mail"></i> Invoice emailed to <?= htmlspecialchars($view['vendor_email']) ?> successfully!</div>
    <?php endif; ?>

    <div class="invoice-box">
      <div class="invoice-header">
        <div>
          <div style="font-size:24px;font-weight:700;color:var(--brand)">VendorBridge</div>
          <div style="color:var(--tx2);font-size:13px">Procurement & Vendor Management ERP</div>
          <div style="color:var(--tx3);font-size:12px;margin-top:4px">GSTIN: 24AABCV1234P1ZD</div>
        </div>
        <div style="text-align:right">
          <div class="invoice-number"><?= htmlspecialchars($view['invoice_number']) ?></div>
          <div style="color:var(--tx3);font-size:12px">PO: <?= htmlspecialchars($po['po_number'] ?? '—') ?></div>
          <div style="color:var(--tx3);font-size:12px"><?= htmlspecialchars($po['rfq_number'] ?? '') ?></div>
          <div style="margin-top:8px">
            <span class="badge badge-<?= $sc_inv[$view['status']] ?? 'gray' ?>"><?= ucfirst($view['status']) ?></span>
          </div>
          <div style="color:var(--tx3);font-size:12px;margin-top:4px">Date: <?= date('d M Y', strtotime($view['created_at'])) ?></div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px">
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--tx3);text-transform:uppercase;margin-bottom:6px">Bill To</div>
          <div style="font-weight:600">Acme Corporation Pvt. Ltd.</div>
          <div style="color:var(--tx2);font-size:13px">123, Business Park, Ahmedabad<br>Gujarat — 380 001<br>GSTIN: 24AACCA1234M1ZF</div>
        </div>
        <div>
          <div style="font-size:11px;font-weight:600;color:var(--tx3);text-transform:uppercase;margin-bottom:6px">Vendor</div>
          <div style="font-weight:600"><?= htmlspecialchars($view['company_name']) ?></div>
          <div style="color:var(--tx2);font-size:13px">
            <?= htmlspecialchars($view['city'] ?? '') ?>, <?= htmlspecialchars($view['state'] ?? '') ?><br>
            GSTIN: <?= htmlspecialchars($view['gst_number'] ?? '—') ?><br>
            <?= htmlspecialchars($view['vendor_email'] ?? '') ?>
          </div>
        </div>
      </div>

      <table style="margin-bottom:20px">
        <tr><th>#</th><th>Item Description</th><th style="text-align:right">Qty</th><th style="text-align:right">Unit</th><th style="text-align:right">Rate (₹)</th><th style="text-align:right">Amount (₹)</th></tr>
        <?php $i=1; if(isset($po_items)) while($item=$po_items->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= htmlspecialchars($item['item_name']) ?></td>
          <td style="text-align:right"><?= $item['quantity'] ?></td>
          <td style="text-align:right"><?= htmlspecialchars($item['unit']) ?></td>
          <td style="text-align:right"><?= number_format($item['unit_price'],2) ?></td>
          <td style="text-align:right"><?= number_format($item['total_price'],2) ?></td>
        </tr>
        <?php endwhile; ?>
      </table>

      <div style="display:flex;justify-content:flex-end">
        <div style="width:260px">
          <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--tx2);font-size:13px"><span>Subtotal</span><span>₹<?= number_format($view['subtotal'],2) ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--tx2);font-size:13px"><span>CGST @ 9%</span><span>₹<?= number_format($view['cgst'],2) ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:5px 0;color:var(--tx2);font-size:13px"><span>SGST @ 9%</span><span>₹<?= number_format($view['sgst'],2) ?></span></div>
          <div style="display:flex;justify-content:space-between;padding:10px 0;font-size:16px;font-weight:700;border-top:2px solid var(--b1);margin-top:4px">
            <span>Total Amount</span><span style="color:var(--brand)">₹<?= number_format($view['total_amount'],2) ?></span>
          </div>
        </div>
      </div>

      <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--b1);color:var(--tx3);font-size:12px">
        <strong>Terms:</strong> Payment due within 30 days. Thank you for your business.
      </div>
    </div>
  </div>

  <!-- Email Modal -->
  <div class="modal-overlay" id="emailModal" style="display:none">
    <div class="modal">
      <div class="modal-header"><h3 class="modal-title">Send Invoice via Email</h3><button class="close-btn" onclick="closeModal('emailModal')"><i class="ti ti-x"></i></button></div>
      <form method="POST">
        <input type="hidden" name="send_email" value="1">
        <input type="hidden" name="invoice_id" value="<?= $view['id'] ?>">
        <div class="form-group"><label>Recipient Email</label><input type="email" name="email" value="<?= htmlspecialchars($view['vendor_email'] ?? '') ?>" required></div>
        <div class="form-group"><label>CC</label><input type="email" name="cc" placeholder="accounts@company.com"></div>
        <div class="form-group"><label>Subject</label><input type="text" name="subject" value="Invoice <?= htmlspecialchars($view['invoice_number']) ?> from VendorBridge"></div>
        <div class="form-group"><label>Message</label><textarea name="message" rows="3">Dear Team,\n\nPlease find attached Invoice <?= htmlspecialchars($view['invoice_number']) ?> for ₹<?= number_format($view['total_amount'],2) ?>.\n\nRegards,\nVendorBridge Team</textarea></div>
        <div style="display:flex;justify-content:flex-end;gap:10px">
          <button type="button" class="btn" onclick="closeModal('emailModal')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="ti ti-send"></i> Send Invoice</button>
        </div>
      </form>
    </div>
  </div>

  <?php else: ?>
  <!-- INVOICES LIST -->
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="menu-btn" onclick="openSidebar()"><i class="ti ti-menu-2"></i></button>
      <h1><i class="ti ti-file-invoice" style="color:var(--brand)"></i> Purchase Orders & Invoices</h1>
  </div>
  <div class="content">
    <?php if(isset($_GET['done'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> Invoice marked as <?= htmlspecialchars($_GET['done']) ?>!</div>
    <?php endif; ?>

    <div class="grid-2">
      <div>
        <div class="card">
          <div class="card-title">Purchase Orders</div>
          <div class="table-wrap">
          <table>
            <tr><th>PO Number</th><th>Vendor</th><th>Amount</th><th>Status</th></tr>
            <?php if($pos->num_rows===0): ?>
            <tr><td colspan="4"><div class="empty-state" style="padding:20px"><i class="ti ti-receipt-off"></i><p>No POs yet. Approve a quotation to auto-generate.</p></div></td></tr>
            <?php endif; ?>
            <?php while($p=$pos->fetch_assoc()): $c=$sc_po[$p['status']]?? 'gray'; ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($p['po_number']) ?></td>
              <td><?= htmlspecialchars($p['company_name']) ?></td>
              <td>₹<?= number_format($p['total_amount'],2) ?></td>
              <td><span class="badge badge-<?= $c ?>"><?= ucfirst($p['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
          </table>
          </div>
        </div>
      </div>
      <div>
        <div class="card">
          <div class="card-title">Invoices</div>
          <div class="table-wrap">
          <table>
            <tr><th>Invoice #</th><th>Vendor</th><th>Total</th><th>Status</th><th></th></tr>
            <?php if($invoices->num_rows===0): ?>
            <tr><td colspan="5"><div class="empty-state" style="padding:20px"><i class="ti ti-file-off"></i><p>No invoices yet.</p></div></td></tr>
            <?php endif; ?>
            <?php while($inv=$invoices->fetch_assoc()): $c=$sc_inv[$inv['status']] ?? 'gray'; ?>
            <tr>
              <td style="font-weight:600"><a href="invoice.php?view=<?= $inv['id'] ?>" style="color:var(--brand)"><?= htmlspecialchars($inv['invoice_number']) ?></a></td>
              <td><?= htmlspecialchars($inv['company_name'] ?? '—') ?></td>
              <td>₹<?= number_format($inv['total_amount'],2) ?></td>
              <td><span class="badge badge-<?= $c ?>"><?= ucfirst($inv['status']) ?></span></td>
              <td>
                <div style="display:flex;gap:4px">
                  <a href="invoice.php?view=<?= $inv['id'] ?>" class="btn btn-sm" title="View"><i class="ti ti-eye"></i></a>
                  <a href="invoice.php?view=<?= $inv['id'] ?>" class="btn btn-sm" title="Print" onclick="setTimeout(()=>window.print(),500)"><i class="ti ti-printer"></i></a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
