<?php
require_once 'config/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_rfq'])) {
    $rfq_num  = generateNumber('RFQ', $conn, 'rfqs', 'rfq_number');
    $title    = trim($_POST['title']);
    $cat      = trim($_POST['category']);
    $desc     = trim($_POST['description']);
    $deadline = $_POST['deadline'];
    $status   = 'open';
    $uid      = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO rfqs (rfq_number,title,category,description,deadline,status,created_by) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssi",$rfq_num,$title,$cat,$desc,$deadline,$status,$uid);
    $stmt->execute();
    $rfq_id = $conn->insert_id;
    if (!empty($_POST['items'])) {
        foreach ($_POST['items'] as $item) {
            if (!empty($item['name'])) {
                $stmt2 = $conn->prepare("INSERT INTO rfq_items (rfq_id,item_name,quantity,unit) VALUES (?,?,?,?)");
                $qty = floatval($item['qty']); $unit = trim($item['unit']);
                $stmt2->bind_param("isds",$rfq_id,$item['name'],$qty,$unit);
                $stmt2->execute();
            }
        }
    }
    if (!empty($_POST['vendors'])) {
        foreach ($_POST['vendors'] as $vid) {
            $v = intval($vid);
            $conn->query("INSERT INTO rfq_vendors (rfq_id,vendor_id) VALUES ($rfq_id,$v)");
        }
    }
    logActivity($conn,'RFQ Created',"Created $rfq_num: $title",'rfq',$rfq_id);
    header('Location: rfq.php?success=1'); exit;
}

if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM rfqs WHERE id=".intval($_GET['delete']));
    header('Location: rfq.php?deleted=1'); exit;
}

$view_rfq = null; $rfq_items = []; $rfq_vendors = [];
if (isset($_GET['id'])) {
    $view_rfq = $conn->query("SELECT * FROM rfqs WHERE id=".intval($_GET['id']))->fetch_assoc();
    if ($view_rfq) {
        $ri = $conn->query("SELECT * FROM rfq_items WHERE rfq_id={$view_rfq['id']}");
        while($r=$ri->fetch_assoc()) $rfq_items[] = $r;
        $rv = $conn->query("SELECT v.* FROM rfq_vendors rv JOIN vendors v ON rv.vendor_id=v.id WHERE rv.rfq_id={$view_rfq['id']}");
        while($r=$rv->fetch_assoc()) $rfq_vendors[] = $r;
    }
}

$rfqs = $conn->query("SELECT r.*, u.name as creator, (SELECT COUNT(*) FROM quotations WHERE rfq_id=r.id) as quote_count FROM rfqs r LEFT JOIN users u ON r.created_by=u.id ORDER BY r.created_at DESC");
$vendors_list = $conn->query("SELECT id,company_name FROM vendors WHERE status='active' ORDER BY company_name");
$sc = ['open'=>'info','closed'=>'gray','awarded'=>'success','draft'=>'warning'];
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
      <h1>RFQ Management</h1>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
      <!-- Notification Bell -->
      <div class="notif-wrapper">
        <button class="notif-btn" id="notifBtn" onclick="toggleNotifications()" title="Notifications">
          <i class="ti ti-bell"></i>
        </button>
      </div>
      <button class="btn btn-primary" onclick="openModal('rfqModal')"><i class="ti ti-plus"></i> Create RFQ</button>
    </div>
  </div>

  <div class="content">

    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> RFQ created and vendors notified!</div>
    <?php elseif(isset($_GET['deleted'])): ?>
    <div class="alert alert-danger"><i class="ti ti-trash"></i> RFQ deleted.</div>
    <?php endif; ?>

    <?php if($view_rfq): ?>
    <!-- Single RFQ View -->
    <div class="card">
      <div class="card-title">
        <span><?= htmlspecialchars($view_rfq['rfq_number']) ?> — <?= htmlspecialchars($view_rfq['title']) ?></span>
        <a href="rfq.php" class="btn btn-sm"><i class="ti ti-arrow-left"></i> Back</a>
      </div>
      <div class="grid-2">
        <div>
          <p style="color:var(--tx2);margin-bottom:16px;font-size:13px"><?= htmlspecialchars($view_rfq['description']) ?></p>
          <div class="card" style="padding:0;overflow:hidden">
            <table>
              <thead><tr><th>Item</th><th>Quantity</th><th>Unit</th></tr></thead>
              <tbody>
              <?php foreach($rfq_items as $it): ?>
              <tr>
                <td style="font-weight:600"><?= htmlspecialchars($it['item_name']) ?></td>
                <td><?= $it['quantity'] ?></td>
                <td style="color:var(--tx2)"><?= htmlspecialchars($it['unit']) ?></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div>
          <div style="font-weight:700;font-size:13px;margin-bottom:12px;color:var(--tx1)">
            Assigned Vendors (<?= count($rfq_vendors) ?>)
          </div>
          <?php foreach($rfq_vendors as $vn): ?>
          <div style="padding:10px 14px;border:1px solid var(--b1);border-radius:var(--r-sm);margin-bottom:8px;display:flex;align-items:center;gap:10px;background:var(--bg-hover)">
            <div style="width:32px;height:32px;border-radius:var(--r-sm);background:var(--brand-bg);border:1px solid var(--brand-border);display:flex;align-items:center;justify-content:center">
              <i class="ti ti-building-store" style="font-size:15px;color:var(--brand-light)"></i>
            </div>
            <span style="font-size:13px;font-weight:600;color:var(--tx1)"><?= htmlspecialchars($vn['company_name']) ?></span>
          </div>
          <?php endforeach; ?>
          <div style="margin-top:16px">
            <a href="compare.php?rfq_id=<?= $view_rfq['id'] ?>" class="btn btn-primary btn-sm">
              <i class="ti ti-columns"></i> View Quotations
            </a>
          </div>
        </div>
      </div>
    </div>

    <?php else: ?>
    <!-- RFQ List -->
    <div class="card" style="padding:0;overflow:hidden">
      <div style="padding:16px 20px;border-bottom:1px solid var(--b1);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:13px;font-weight:700;color:var(--tx1)">All RFQs</span>
        <span style="font-size:12px;color:var(--tx3)"><?= $rfqs->num_rows ?> total</span>
      </div>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>RFQ Number</th>
              <th>Title</th>
              <th>Category</th>
              <th>Deadline</th>
              <th>Quotes</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if($rfqs->num_rows === 0): ?>
          <tr><td colspan="7">
            <div class="empty-state"><i class="ti ti-file-x"></i><p>No RFQs yet. Create your first RFQ!</p></div>
          </td></tr>
          <?php endif; ?>
          <?php while($r = $rfqs->fetch_assoc()):
            $c = $sc[$r['status']] ?? 'gray'; ?>
          <tr>
            <td>
              <a href="rfq.php?id=<?= $r['id'] ?>" style="color:var(--brand-light);font-weight:700;text-decoration:none">
                <?= htmlspecialchars($r['rfq_number']) ?>
              </a>
            </td>
            <td style="color:var(--tx1);font-weight:500"><?= htmlspecialchars($r['title']) ?></td>
            <td><span class="badge badge-primary"><?= htmlspecialchars($r['category']) ?></span></td>
            <td style="color:var(--tx2)"><?= date('d M Y', strtotime($r['deadline'])) ?></td>
            <td>
              <span class="badge badge-<?= $r['quote_count'] > 0 ? 'success' : 'gray' ?>">
                <?= $r['quote_count'] ?> quote<?= $r['quote_count'] != 1 ? 's' : '' ?>
              </span>
            </td>
            <td><span class="badge badge-<?= $c ?>"><?= ucfirst($r['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:6px">
                <a href="rfq.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-icon" title="View"><i class="ti ti-eye"></i></a>
                <a href="compare.php?rfq_id=<?= $r['id'] ?>" class="btn btn-sm btn-icon" title="Compare"><i class="ti ti-columns"></i></a>
                <a href="rfq.php?delete=<?= $r['id'] ?>" class="btn btn-sm btn-icon btn-danger" title="Delete" onclick="return confirm('Delete this RFQ?')"><i class="ti ti-trash"></i></a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>
</div>

<!-- Create RFQ Modal -->
<div class="modal-overlay" id="rfqModal" style="display:none">
  <div class="modal" style="width:620px">
    <div class="modal-header">
      <h3 class="modal-title">Create New RFQ</h3>
      <button class="close-btn" onclick="closeModal('rfqModal')"><i class="ti ti-x"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="create_rfq" value="1">
      <div class="form-row">
        <div class="form-group">
          <label>RFQ Title *</label>
          <input type="text" name="title" required placeholder="e.g. IT Equipment Q2 2024">
        </div>
        <div class="form-group">
          <label>Category</label>
          <select name="category">
            <option>IT & Tech</option><option>Raw Materials</option>
            <option>Office Supplies</option><option>Logistics</option><option>Other</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Deadline *</label>
          <input type="date" name="deadline" required min="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Assign Vendors</label>
          <select name="vendors[]" multiple style="height:90px">
            <?php $vendors_list->data_seek(0); while($v=$vendors_list->fetch_assoc()): ?>
            <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['company_name']) ?></option>
            <?php endwhile; ?>
          </select>
          <div style="font-size:11px;color:var(--tx3);margin-top:4px">Ctrl+Click for multiple</div>
        </div>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" rows="2" placeholder="Procurement details, brand preferences..."></textarea>
      </div>

      <div style="font-size:12px;font-weight:700;color:var(--tx2);text-transform:uppercase;letter-spacing:0.6px;margin-bottom:10px">Items / Products</div>
      <div class="card" style="padding:0;overflow:hidden;margin-bottom:12px">
        <table id="items-table">
          <thead><tr><th>Item Name</th><th>Qty</th><th>Unit</th><th style="width:40px"></th></tr></thead>
          <tbody>
            <tr>
              <td><input type="text" name="items[0][name]" placeholder="e.g. Laptop Core i7" required style="margin:0"></td>
              <td><input type="number" name="items[0][qty]" placeholder="1" min="0.01" step="0.01" style="width:72px;margin:0" value="1"></td>
              <td><input type="text" name="items[0][unit]" placeholder="Nos." style="width:72px;margin:0"></td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </div>
      <button type="button" class="btn btn-sm" onclick="addItemRow('items-table')" style="margin-bottom:16px">
        <i class="ti ti-plus"></i> Add Item
      </button>

      <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:16px;border-top:1px solid var(--b1)">
        <button type="button" class="btn" onclick="closeModal('rfqModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="ti ti-send"></i> Create & Notify Vendors</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/main.js"></script>
<?php if(isset($_GET['action']) && $_GET['action']==='new'): ?>
<script>openModal('rfqModal');</script>
<?php endif; ?>
</body>
</html>
