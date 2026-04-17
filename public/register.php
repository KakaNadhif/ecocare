<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isUserLoggedIn()) redirect('/ecocare/public/dashboard.php');

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = sanitize($_POST['nama'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';
    $no_hp    = sanitize($_POST['no_hp'] ?? '');

    if (!$nama || !$email || !$password) {
        $error = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $conn = getConnection();
        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (nama,email,password,no_hp) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $nama, $email, $hash, $no_hp);
            if ($stmt->execute()) {
                $success = 'Akun berhasil dibuat! Silakan login.';
            } else {
                $error = 'Gagal mendaftarkan akun.';
            }
            $stmt->close();
        }
        $check->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar – EcoCare</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-left">
    <div class="login-left-logo">Eco<span>Care</span></div>
    <div class="login-illustration">
      <img src="../assets/img/bro.svg" alt="Ilustrasi EcoCare" style="width:100%;max-width:400px;height:auto;display:block;">
    </div>
    <div class="login-quote">"Satu langkah kecil untuk<br>bumi yang lebih hijau."</div>
  </div>
  
  <div class="login-right">
    <h1>Buat Akun</h1>
    <p>Daftar untuk mulai melaporkan masalah lingkungan.</p>

    <?php if ($error): ?><div class="alert alert-danger" data-auto-close>❌ <?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?> <a href="login.php" style="color:var(--primary);font-weight:700;">Login →</a></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nama Lengkap <span class="req">*</span></label>
          <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required value="<?= sanitize($_POST['nama']??'') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">No. HP</label>
          <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= sanitize($_POST['no_hp']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email <span class="req">*</span></label>
        <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required value="<?= sanitize($_POST['email']??'') ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password <span class="req">*</span></label>
          <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label">Konfirmasi Password <span class="req">*</span></label>
          <input type="password" name="konfirm" class="form-control" placeholder="Ulangi password" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:48px;font-size:0.95rem;margin-top:4px;">Daftar Sekarang</button>
    </form>
    <?php endif; ?>

    <p style="text-align:center;margin-top:20px;font-size:0.88rem;color:var(--text-muted);">
      Sudah punya akun? <a href="login.php" style="color:var(--primary);font-weight:600;">Masuk</a>
    </p>
    <p style="text-align:center;margin-top:8px;">
      <a href="../index.php" style="color:var(--text-muted);font-size:0.85rem;text-decoration:none;">← Kembali ke Beranda</a>
    </p>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
