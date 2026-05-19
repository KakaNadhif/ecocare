<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$conn = getConnection();
$adminId = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM admin WHERE id=?");
$stmt->bind_param('i', $adminId); $stmt->execute();
$admin = $stmt->get_result()->fetch_assoc(); $stmt->close();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profil') {
        $nama  = sanitize($_POST['nama'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        if (!$nama) { $error = 'Nama wajib diisi.'; }
        else {
            $stmt = $conn->prepare("UPDATE admin SET nama=?,email=? WHERE id=?");
            $stmt->bind_param('ssi', $nama, $email, $adminId);
            if ($stmt->execute()) { $_SESSION['admin_nama']=$nama; $admin['nama']=$nama; $admin['email']=$email; $success='Profil berhasil diperbarui!'; }
            else { $error='Gagal memperbarui profil.'; }
            $stmt->close();
        }
    } elseif ($action === 'ganti_pw') {
        $old=$_POST['old_password']??''; $new=$_POST['new_password']??''; $conf=$_POST['confirm_password']??'';
        if (!password_verify($old, $admin['password'])) { $error='Password lama salah.'; }
        elseif (strlen($new) < 6) { $error='Password baru minimal 6 karakter.'; }
        elseif ($new !== $conf) { $error='Konfirmasi password tidak cocok.'; }
        else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET password=? WHERE id=?");
            $stmt->bind_param('si', $hash, $adminId);
            $stmt->execute() ? $success='Password berhasil diubah!' : $error='Gagal mengubah password.';
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Admin – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a href="../index.php" class="navbar-brand">Eco<span>Care</span></a>
  <ul class="nav-links"><li style="color:var(--text-secondary);font-size:.85rem;"><?= sanitize($_SESSION['admin_nama']) ?></li></ul>
  <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</nav>
<div class="admin-layout">
  <aside class="sidebar">
    <div style="padding:16px 20px 12px;"><div style="font-size:1rem;font-weight:700;color:white;">Dashboard Admin</div></div>
    <div class="sidebar-label">Menu</div>
    <a href="dashboard.php" class="active"><img src="../assets/img/home.svg">Dashboard</a>
    <a href="pengaduan.php"><img src="../assets/img/report.svg">Kelola Pengaduan</a>
    <a href="users.php"><img src="../assets/img/person.svg" width="23px">Data Pengguna</a>
    <a href="kategori.php"><img src="../assets/img/category.svg">Kelola Kategori</a>
    <a href="event.php"><img src="../assets/img/notif.svg">Event & Notifikasi</a>
    <div class="sidebar-label" style="margin-top:8px;">Akun</div>
    <a href="profil.php" class="active">Profil</a>
    <a href="logout.php" style="color:rgba(252,165,165,.8)">Logout</a>
  </aside>
  <main class="admin-content">
    <div style="margin-bottom:24px;">
      <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:4px;">Profil Admin</h1>
      <p style="color:var(--text-secondary);font-size:.88rem;">Kelola data akun administrator</p>
    </div>

    <?php if($success): ?><div class="alert alert-success" data-auto-close>✅ <?= $success ?></div><?php endif; ?>
    <?php if($error):   ?><div class="alert alert-danger"  data-auto-close>❌ <?= $error ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">
      <div class="card">
        <div class="card-header"><div class="card-title">Edit Profil</div></div>
        <div class="card-body">
          <div style="text-align:center;margin-bottom:22px;">
            <div style="width:72px;height:72px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;color:white;font-weight:800;margin:0 auto;">
              <?= strtoupper(substr($admin['nama'],0,1)) ?>
            </div>
            <div style="margin-top:10px;font-weight:700;"><?= sanitize($admin['nama']) ?></div>
            <div style="font-size:.82rem;color:var(--text-muted);">Administrator</div>
          </div>
          <form method="POST">
            <input type="hidden" name="action" value="update_profil">
            <div class="form-group">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" value="<?= sanitize($admin['username']) ?>" disabled style="background:var(--bg);color:var(--text-muted);">
              <p class="form-hint">Username tidak dapat diubah.</p>
            </div>
            <div class="form-group">
              <label class="form-label">Nama Lengkap <span class="req">*</span></label>
              <input type="text" name="nama" class="form-control" value="<?= sanitize($admin['nama']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= sanitize($admin['email']??'') ?>" disabled style="background:var(--bg);color:var(--text-muted);">
              <p class="form-hint">Email tidak dapat diubah.</p>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Simpan Profil</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Ganti Password</div></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="action" value="ganti_pw">
            <div class="form-group">
              <label class="form-label">Password Lama <span class="req">*</span></label>
              <input type="password" name="old_password" class="form-control" placeholder="Password saat ini" required>
            </div>
            <div class="form-group">
              <label class="form-label">Password Baru <span class="req">*</span></label>
              <input type="password" name="new_password" class="form-control" placeholder="Min. 6 karakter" required minlength="6">
            </div>
            <div class="form-group">
              <label class="form-label">Konfirmasi Password Baru <span class="req">*</span></label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
            </div>
            <div style="background:var(--mint);border-radius:var(--radius-sm);padding:12px 14px;margin-bottom:16px;font-size:.8rem;color:var(--primary-dark);">
              Gunakan kombinasi huruf, angka, dan simbol untuk keamanan lebih baik.
            </div>
            <button type="submit" class="btn btn-warning" style="width:100%;justify-content:center;color:white;">Ganti Password</button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
