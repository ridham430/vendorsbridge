<?php
$current = basename($_SERVER['PHP_SELF']);
$role    = $_SESSION['role'] ?? '';
$name    = $_SESSION['name'] ?? 'User';
$initials = '';
foreach (explode(' ',$name) as $w) $initials .= strtoupper($w[0]??'');
$initials = substr($initials,0,2);

// Auto-create notifications table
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

$uid   = $_SESSION['user_id'];
$pend  = intval($conn->query("SELECT COUNT(*) as c FROM approvals WHERE status='pending'")->fetch_assoc()['c']);
$unread = intval($conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id=$uid AND is_read=0")->fetch_assoc()['c']);
$rcolors = ['admin'=>'var(--red)','manager'=>'var(--yellow)','procurement_officer'=>'var(--brand-light)','vendor'=>'var(--green)'];
$rc = $rcolors[$role] ?? 'var(--brand-light)';
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<div class="sidebar" id="mainSidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">VB</div>
    <div>
      <h2>VendorBridge</h2>
      <span>Procurement ERP</span>
    </div>
  </div>
  <nav>
    <div class="nav-section-label">Overview</div>
    <a href="dashboard.php" class="nav-item <?=$current=='dashboard.php'?'active':''?>" onclick="closeSidebar()"><i class="ti ti-layout-dashboard"></i> Dashboard</a>
    <a href="vendors.php"   class="nav-item <?=$current=='vendors.php'  ?'active':''?>" onclick="closeSidebar()"><i class="ti ti-building-store"></i> Vendors</a>

    <?php if(in_array($role,['admin','procurement_officer','manager'])): ?>
    <div class="nav-section-label">Procurement</div>
    <a href="rfq.php"        class="nav-item <?=$current=='rfq.php'       ?'active':''?>" onclick="closeSidebar()"><i class="ti ti-file-plus"></i> RFQ Management</a>
    <a href="quotations.php" class="nav-item <?=$current=='quotations.php'?'active':''?>" onclick="closeSidebar()"><i class="ti ti-receipt"></i> Quotations</a>
    <a href="compare.php"    class="nav-item <?=$current=='compare.php'   ?'active':''?>" onclick="closeSidebar()"><i class="ti ti-columns"></i> Compare Quotes</a>
    <?php endif; ?>

    <?php if(in_array($role,['admin','manager'])): ?>
    <a href="approvals.php" class="nav-item <?=$current=='approvals.php'?'active':''?>" onclick="closeSidebar()">
      <i class="ti ti-checks"></i> Approvals
      <?php if($pend>0): ?><span class="nav-badge"><?=$pend?></span><?php endif; ?>
    </a>
    <?php endif; ?>

    <div class="nav-section-label">Finance</div>
    <a href="invoice.php" class="nav-item <?=$current=='invoice.php'?'active':''?>" onclick="closeSidebar()"><i class="ti ti-file-invoice"></i> PO &amp; Invoices</a>

    <div class="nav-section-label">System</div>
    <a href="activity.php" class="nav-item <?=$current=='activity.php'?'active':''?>" onclick="closeSidebar()"><i class="ti ti-list-details"></i> Activity Logs</a>
  </nav>

  <div class="sidebar-user">
    <div class="avatar"><?=$initials?></div>
    <div style="flex:1;min-width:0;overflow:hidden">
      <div class="user-name" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($name)?></div>
      <div class="user-role" style="color:<?=$rc?>"><?=ucfirst(str_replace('_',' ',$role))?></div>
    </div>
    <a href="logout.php" title="Logout"
       style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;border-radius:6px;background:rgba(255,255,255,0.04);border:1px solid var(--b1);color:var(--tx3);text-decoration:none;font-size:15px;transition:all 0.18s;flex-shrink:0"
       onmouseover="this.style.color='var(--red)';this.style.borderColor='rgba(244,63,94,0.3)'"
       onmouseout="this.style.color='var(--tx3)';this.style.borderColor='var(--b1)'">
      <i class="ti ti-logout"></i>
    </a>
  </div>
</div>

<!-- NOTIFICATION DROPDOWN (global) -->
<div class="notif-dropdown" id="notifDropdown">
  <div class="notif-header">
    <span class="notif-header-title">Notifications</span>
    <button class="notif-mark-all" onclick="markAllRead()">Mark all read</button>
  </div>
  <div class="notif-list" id="notifList">
    <div class="notif-empty"><i class="ti ti-bell-off"></i>Loading...</div>
  </div>
  <div class="notif-footer"><a href="activity.php">View all activity →</a></div>
</div>

<!-- TOAST CONTAINER -->
<div id="toast-container"></div>

<script>
// Set unread count on load
window._unreadCount = <?= $unread ?>;
document.addEventListener('DOMContentLoaded', () => {
    if (window._unreadCount > 0) {
        const btn = document.getElementById('notifBtn');
        if (btn) {
            btn.classList.add('has-unread');
            const b = document.createElement('span');
            b.id = 'notifBadge'; b.className = 'notif-badge';
            b.textContent = window._unreadCount > 9 ? '9+' : window._unreadCount;
            btn.appendChild(b);
        }
    }
});
</script>
