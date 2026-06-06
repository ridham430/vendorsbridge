<?php
require_once 'config/db.php';
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $stmt = $conn->prepare("SELECT id,name,email,password,role FROM users WHERE email=?");
        $stmt->bind_param("s",$email); $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($pass,$user['password'])) {
            $_SESSION['user_id']=$user['id']; $_SESSION['name']=$user['name'];
            $_SESSION['email']=$user['email']; $_SESSION['role']=$user['role'];
            logActivity($conn,'Login',$user['name'].' logged in','auth');
            header('Location: dashboard.php'); exit;
        } else { $error = 'Invalid email or password.'; }
    } else { $error = 'Please fill in all fields.'; }
}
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
<style>
.login-page { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:var(--bg); background-image:radial-gradient(ellipse 60% 50% at 10% 20%,rgba(91,94,244,0.12) 0%,transparent 55%),radial-gradient(ellipse 50% 40% at 90% 80%,rgba(34,211,238,0.07) 0%,transparent 55%); }
.login-inner { display:flex; gap:60px; align-items:center; max-width:920px; width:100%; }
.login-brand { flex:1; }
.login-brand-title { font-size:38px; font-weight:800; line-height:1.15; letter-spacing:-1.5px; color:var(--tx1); margin-bottom:14px; }
.login-brand-title span { color:var(--brand-light); }
.login-brand-desc { font-size:14px; color:var(--tx3); line-height:1.8; max-width:300px; margin-bottom:28px; }
.feat-item { display:flex; align-items:center; gap:10px; margin-bottom:12px; }
.feat-icon { width:32px; height:32px; border-radius:8px; background:var(--brand-bg); border:1px solid var(--brand-border); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.feat-icon i { font-size:15px; color:var(--brand-light); }
.feat-text { font-size:12px; font-weight:600; color:var(--tx2); }
.demo-item { display:flex; justify-content:space-between; align-items:center; padding:9px 12px; background:rgba(255,255,255,0.03); border:1px solid var(--b1); border-radius:var(--r-sm); cursor:pointer; transition:all 0.18s; margin-bottom:6px; }
.demo-item:hover { background:var(--brand-bg); border-color:var(--brand-border); transform:translateX(3px); }
.demo-role { font-size:12px; font-weight:700; display:flex; align-items:center; gap:6px; }
.demo-email-txt { font-size:11px; color:var(--tx3); }
.inp-wrap { position:relative; }
.inp-wrap .inp-icon { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--tx3); font-size:15px; pointer-events:none; }
.inp-wrap input { padding-left:36px !important; }
@media(max-width:760px){ .login-brand{display:none;} .login-inner{justify-content:center;} .login-card{width:100%;} }
</style>
</head>
<body>
<div class="login-page">
  <div class="login-inner">
    <!-- Brand side -->
    <div class="login-brand">
      <div class="login-brand-title">Smart<br>Procurement,<br><span>Zero Hassle.</span></div>
      <div class="login-brand-desc">Manage vendors, compare quotes, approve orders and generate invoices — all from one place.</div>
      <?php $feats=[['ti-building-store','Vendor Registry with GST'],['ti-columns','Side-by-side Quote Comparison'],['ti-checks','Role-Based Approval Workflow'],['ti-file-invoice','Auto PO + Invoice Generation'],['ti-list-details','Complete Audit Trail']]; foreach($feats as [$i,$t]): ?>
      <div class="feat-item">
        <div class="feat-icon"><i class="ti <?=$i?>"></i></div>
        <div class="feat-text"><?=$t?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <!-- Card -->
    <div class="login-card">
      <div class="login-logo">
        <div class="logo-icon">VB</div>
        <div><h1>VendorBridge</h1><span>Procurement ERP</span></div>
      </div>
      <?php if($error): ?>
      <div class="alert alert-danger"><i class="ti ti-alert-circle"></i><?=htmlspecialchars($error)?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label>Email Address</label>
          <div class="inp-wrap">
            <i class="ti ti-mail inp-icon"></i>
            <input type="email" name="email" placeholder="you@company.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required autofocus>
          </div>
        </div>
        <div class="form-group">
          <label>Password</label>
          <div class="inp-wrap">
            <i class="ti ti-lock inp-icon"></i>
            <input type="password" name="password" placeholder="Enter your password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:6px">
          <i class="ti ti-login"></i> Sign In
        </button>
      </form>
      <div style="margin-top:22px">
        <div style="font-size:10px;font-weight:700;color:var(--tx4);text-transform:uppercase;letter-spacing:1px;margin-bottom:10px">Demo Accounts · click to autofill</div>
        <?php $demos=[['🔴','Admin','admin@vendorbridge.com','var(--red)'],['🟡','Manager','manager@vendorbridge.com','var(--yellow)'],['🔵','Officer','officer@vendorbridge.com','var(--brand-light)'],['🟢','Vendor','vendor@techsupply.com','var(--green)']];
        foreach($demos as [$dot,$role,$email,$c]): ?>
        <div class="demo-item" onclick="document.querySelector('[name=email]').value='<?=$email?>';document.querySelector('[name=password]').value='password'">
          <div class="demo-role"><span><?=$dot?></span><span style="color:<?=$c?>"><?=$role?></span></div>
          <span class="demo-email-txt"><?=$email?></span>
        </div>
        <?php endforeach; ?>
        <div style="text-align:center;font-size:10px;color:var(--tx4);margin-top:8px">Password: <code>password</code></div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
