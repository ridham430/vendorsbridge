<?php
require_once 'config/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $cn = trim($_POST['company_name'] ?? '');
    $cp = trim($_POST['contact_person'] ?? '');
    $em = trim($_POST['email'] ?? '');
    $ph = trim($_POST['phone'] ?? '');
    $ad = trim($_POST['address'] ?? '');
    $ci = trim($_POST['city'] ?? '');
    $st = trim($_POST['state'] ?? '');
    $gs = trim($_POST['gst_number'] ?? '');
    $ca = trim($_POST['category'] ?? '');
    $su = $_POST['status'] ?? 'active';
    $ra = floatval($_POST['rating'] ?? 0);

    if ($id) {
        $stmt = $conn->prepare("UPDATE vendors SET company_name=?,contact_person=?,email=?,phone=?,address=?,city=?,state=?,gst_number=?,category=?,status=?,rating=? WHERE id=?");
        $stmt->bind_param("ssssssssssdi",$cn,$cp,$em,$ph,$ad,$ci,$st,$gs,$ca,$su,$ra,$id);
        $stmt->execute();
        logActivity($conn,'Vendor Updated','Updated: '.$cn,'vendor',$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO vendors (company_name,contact_person,email,phone,address,city,state,gst_number,category,status,rating) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssssssd",$cn,$cp,$em,$ph,$ad,$ci,$st,$gs,$ca,$su,$ra);
        $stmt->execute();
        logActivity($conn,'Vendor Added','Added: '.$cn,'vendor',$conn->insert_id);
    }
    header('Location: vendors.php?success=1'); exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM vendors WHERE id=$id");
    header('Location: vendors.php?deleted=1'); exit;
}

$search        = trim($_GET['search'] ?? '');
$cat_filter    = trim($_GET['category'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$where = "1=1";
if ($search)        $where .= " AND (company_name LIKE '%".$conn->real_escape_string($search)."%' OR contact_person LIKE '%".$conn->real_escape_string($search)."%')";
if ($cat_filter)    $where .= " AND category='".$conn->real_escape_string($cat_filter)."'";
if ($status_filter) $where .= " AND status='".$conn->real_escape_string($status_filter)."'";

$vendors = $conn->query("SELECT * FROM vendors WHERE $where ORDER BY company_name ASC");
$cats    = $conn->query("SELECT DISTINCT category FROM vendors WHERE category!='' ORDER BY category");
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
      <h1>Vendor Management</h1>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
      <!-- Notification Bell -->
      <div class="notif-wrapper">
        <button class="notif-btn" id="notifBtn" onclick="toggleNotifications()" title="Notifications">
          <i class="ti ti-bell"></i>
        </button>
      </div>
      <button class="btn btn-primary" onclick="openModal('vendorModal')"><i class="ti ti-plus"></i> Add Vendor</button>
    </div>
  </div>

  <div class="content">

    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><i class="ti ti-check"></i> Vendor saved!</div>
    <?php elseif(isset($_GET['deleted'])): ?>
    <div class="alert alert-danger"><i class="ti ti-trash"></i> Vendor deleted.</div>
    <?php endif; ?>

    <!-- Search bar -->
    <div class="card" style="margin-bottom:16px">
      <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="margin:0">
          <label>Search</label>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Company or contact..." style="width:220px;margin:0">
        </div>
        <div class="form-group" style="margin:0">
          <label>Category</label>
          <select name="category" style="width:160px;margin:0">
            <option value="">All Categories</option>
            <?php while($c=$cats->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($c['category']) ?>" <?= $cat_filter==$c['category']?'selected':'' ?>><?= htmlspecialchars($c['category']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0">
          <label>Status</label>
          <select name="status" style="width:140px;margin:0">
            <option value="">All Status</option>
            <option value="active"       <?= $status_filter=='active'?'selected':''       ?>>Active</option>
            <option value="inactive"     <?= $status_filter=='inactive'?'selected':''     ?>>Inactive</option>
            <option value="under_review" <?= $status_filter=='under_review'?'selected':'' ?>>Under Review</option>
          </select>
        </div>
        <div style="display:flex;gap:6px;align-self:flex-end">
          <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-search"></i> Search</button>
          <a href="vendors.php" class="btn btn-sm"><i class="ti ti-x"></i> Clear</a>
        </div>
      </form>
    </div>

    <!-- Vendors table -->
    <div class="card" style="padding:0;overflow:hidden">
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>Company</th>
              <th>Category</th>
              <th>GST Number</th>
              <th>Contact</th>
              <th>City</th>
              <th>Rating</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if($vendors->num_rows === 0): ?>
            <tr><td colspan="8">
              <div class="empty-state"><i class="ti ti-users"></i><p>No vendors found. Add your first vendor!</p></div>
            </td></tr>
            <?php endif; ?>
            <?php while($v = $vendors->fetch_assoc()):
              $stars = str_repeat('★', round($v['rating'])).str_repeat('☆', 5-round($v['rating']));
              $sc_map = ['active'=>'success','inactive'=>'danger','under_review'=>'warning'];
              $sc = $sc_map[$v['status']] ?? 'gray';
            ?>
            <tr>
              <td>
                <div style="font-weight:700;color:var(--tx1)"><?= htmlspecialchars($v['company_name']) ?></div>
                <div style="font-size:12px;color:var(--tx3);margin-top:2px"><?= htmlspecialchars($v['contact_person']) ?></div>
              </td>
              <td><span class="badge badge-primary"><?= htmlspecialchars($v['category']) ?></span></td>
              <td><code style="font-size:11px;color:var(--tx2);background:rgba(255,255,255,0.05);padding:2px 6px;border-radius:4px"><?= htmlspecialchars($v['gst_number']) ?></code></td>
              <td>
                <div style="font-size:13px;color:var(--tx1)"><?= htmlspecialchars($v['email']) ?></div>
                <div style="font-size:12px;color:var(--tx3);margin-top:2px"><?= htmlspecialchars($v['phone']) ?></div>
              </td>
              <td style="color:var(--tx2)"><?= htmlspecialchars($v['city']) ?>, <?= htmlspecialchars($v['state']) ?></td>
              <td>
                <div class="stars"><?= $stars ?></div>
                <div style="font-size:11px;color:var(--tx3);margin-top:2px"><?= $v['rating'] ?>/5</div>
              </td>
              <td><span class="badge badge-<?= $sc ?>"><?= ucfirst(str_replace('_',' ',$v['status'])) ?></span></td>
              <td>
                <div style="display:flex;gap:6px">
                  <button class="btn btn-sm btn-icon" onclick='editVendor(<?= json_encode($v) ?>)' title="Edit"><i class="ti ti-edit"></i></button>
                  <a href="vendors.php?delete=<?= $v['id'] ?>" class="btn btn-sm btn-icon btn-danger" onclick="return confirm('Delete this vendor?')" title="Delete"><i class="ti ti-trash"></i></a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->

<!-- Vendor Modal -->
<div class="modal-overlay" id="vendorModal" style="display:none">
  <div class="modal" style="width:580px">
    <div class="modal-header">
      <h3 class="modal-title" id="modal-heading">Add Vendor</h3>
      <button class="close-btn" onclick="closeModal('vendorModal')"><i class="ti ti-x"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="id" id="vendor-id" value="0">
      <div class="form-row">
        <div class="form-group"><label>Company Name *</label><input type="text" name="company_name" id="v_company" required placeholder="e.g. TRP INFOTECH"></div>
        <div class="form-group"><label>Contact Person</label><input type="text" name="contact_person" id="v_contact" placeholder="e.g. Raj Patel"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Email</label><input type="email" name="email" id="v_email" placeholder="vendor@company.com"></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" id="v_phone" placeholder="9876543210"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>City</label><input type="text" name="city" id="v_city" placeholder="Ahmedabad"></div>
        <div class="form-group"><label>State</label><input type="text" name="state" id="v_state" placeholder="Gujarat"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>GST Number</label><input type="text" name="gst_number" id="v_gst" placeholder="24AABCT3518Q1ZV"></div>
        <div class="form-group"><label>Category</label>
          <select name="category" id="v_cat">
            <option>IT & Tech</option><option>Raw Materials</option><option>Office Supplies</option><option>Logistics</option><option>Other</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label>Address</label><textarea name="address" id="v_addr" rows="2" placeholder="Full address..."></textarea></div>
      <div class="form-row">
        <div class="form-group"><label>Status</label>
          <select name="status" id="v_status">
            <option value="active">Active</option>
            <option value="under_review">Under Review</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="form-group"><label>Rating (0–5)</label><input type="number" name="rating" id="v_rating" min="0" max="5" step="0.1" value="0"></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;padding-top:16px;border-top:1px solid var(--b1)">
        <button type="button" class="btn" onclick="closeModal('vendorModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Save Vendor</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function editVendor(v) {
    document.getElementById('modal-heading').textContent = 'Edit Vendor';
    document.getElementById('vendor-id').value  = v.id;
    document.getElementById('v_company').value  = v.company_name  || '';
    document.getElementById('v_contact').value  = v.contact_person|| '';
    document.getElementById('v_email').value    = v.email         || '';
    document.getElementById('v_phone').value    = v.phone         || '';
    document.getElementById('v_city').value     = v.city          || '';
    document.getElementById('v_state').value    = v.state         || '';
    document.getElementById('v_gst').value      = v.gst_number    || '';
    document.getElementById('v_addr').value     = v.address       || '';
    document.getElementById('v_rating').value   = v.rating        || 0;
    document.getElementById('v_cat').value      = v.category      || '';
    document.getElementById('v_status').value   = v.status        || 'active';
    openModal('vendorModal');
}
</script>
</body>
</html>
