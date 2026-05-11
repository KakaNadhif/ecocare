<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isAdminLoggedIn()) { redirect('/ecocare/admin/dashboard.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']??'');
    $password = $_POST['password']??'';
    if (!$username||!$password) { $error='Username dan password wajib diisi.'; }
    else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM admin WHERE username=? LIMIT 1");
        $stmt->bind_param('s',$username); $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close(); $conn->close();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']=$admin['id']; $_SESSION['admin_nama']=$admin['nama']; $_SESSION['admin_user']=$admin['username'];
            redirect('/ecocare/admin/dashboard.php');
        } else { $error='Username atau password salah.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body{background:var(--bg-gradient);display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;}
.login-box{background:white;border-radius:var(--radius);padding:40px;max-width:420px;width:100%;box-shadow:var(--shadow-lg);}
.login-top{text-align:center;margin-bottom:32px;}
.login-top .icon{width:64px;height:64px;background:var(--primary);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 14px;color:white;}
.login-top h1{font-size:1.5rem;font-weight:800;margin-bottom:4px;}
.login-top p{color:var(--text-secondary);font-size:0.88rem;}
</style>
</head>
<body>
<div class="login-box">
  <div class="login-top">
    <img src="../assets/img/shield.svg"  alt="Proses Tindak Lanjut" style="width: 64px;">
    <h1>EcoCare Admin</h1>
    <p>Panel Admin</p>
  </div>

  <?php if($error): ?><div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div><?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" placeholder="Username admin" required autofocus value="<?= sanitize($_POST['username']??'') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div style="position:relative;">
        <input type="password" name="password" id="pw" class="form-control" placeholder="Password" required style="padding-right:44px;">
        <button type="button" onclick="togglePw('pw')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;cursor:pointer;color:var(--text-muted);">👁</button>
      </div>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:46px;margin-top:4px;">Masuk ke Dashboard</button>
  </form>
  
  <p style="text-align:center;margin-top:16px;font-size:0.83rem;"><a href="../index.php" style="color:var(--text-muted);text-decoration:none;">Kembali ke Website</a></p>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
